<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseBatch;
use App\Models\PurchaseItem;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Purchases (Phase 4): multi-line purchase invoice with unit conversion,
 * landed cost (transport + loading + tax - discount) distributed into
 * FIFO purchase batches, stock increase, supplier balance, print, return.
 *
 * Stock and batch quantities are kept in each product's BASE unit
 * (kg / piece). A line may be entered in the product unit (crate, dozen…)
 * or its base unit; rate is per entered unit.
 */
class PurchaseController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $purchases = Purchase::query()
            ->with('supplier')
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%"));
            }))
            ->latest('purchase_date')->latest('id')
            ->paginate(100)->withQueryString();

        if ($request->ajax()) {
            return response()->json(['html' => view('admin.purchases._table', compact('purchases'))->render()]);
        }

        return view('admin.purchases.index', compact('purchases', 'search'));
    }

    public function create(): View
    {
        $products = Product::where('is_active', true)->orderBy('name')->get();

        return view('admin.purchases.form', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'products' => $products,
            'productsJson' => $products->map(fn ($p) => [
                'id' => $p->id, 'name' => $p->name, 'unit' => $p->unit,
                'base' => $p->baseUnit(), 'factor' => (float) $p->unit_conversion_factor,
                'price' => (float) $p->purchase_price,
            ])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit' => ['required', 'string', 'max:20'],
            'items.*.rate' => ['required', 'numeric', 'min:0'],
            'transport_cost' => ['nullable', 'numeric', 'min:0'],
            'loading_cost' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:cash,bank,jazzcash,easypaisa,credit'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $purchase = DB::transaction(function () use ($data, $request) {
            $supplier = Supplier::whereKey($data['supplier_id'])->lockForUpdate()->firstOrFail();

            // Resolve lines server-side; frontend totals are never trusted.
            $lines = [];
            $subtotal = 0.0;
            foreach ($data['items'] as $row) {
                $product = Product::whereKey($row['product_id'])->lockForUpdate()->firstOrFail();
                $unit = strtolower((string) $row['unit']);
                if (! in_array($unit, [$product->unit, $product->baseUnit()], true)) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->name} can be purchased in ".strtoupper($product->unit)
                            .' or '.strtoupper($product->baseUnit()).' only.',
                    ]);
                }
                $qty = round((float) $row['quantity'], 3);
                $rate = round((float) $row['rate'], 2);
                $baseQty = $unit === $product->unit
                    ? $product->toBaseQuantity($qty)
                    : $qty;
                $lineTotal = round($qty * $rate, 2);
                $subtotal += $lineTotal;
                $lines[] = compact('product', 'qty', 'unit', 'rate', 'baseQty', 'lineTotal');
            }
            $subtotal = round($subtotal, 2);

            $transport = round((float) ($data['transport_cost'] ?? 0), 2);
            $loading = round((float) ($data['loading_cost'] ?? 0), 2);
            $discount = round((float) ($data['discount'] ?? 0), 2);
            $tax = round((float) ($data['tax_amount'] ?? 0), 2);
            $total = round($subtotal + $transport + $loading + $tax - $discount, 2);
            if ($total < 0) {
                throw ValidationException::withMessages(['discount' => 'Discount cannot exceed the purchase total.']);
            }
            $paid = round((float) ($data['paid_amount'] ?? 0), 2);
            if ($paid > $total + 0.004) {
                throw ValidationException::withMessages(['paid_amount' => 'Paid amount cannot exceed the purchase total.']);
            }
            $due = round($total - $paid, 2);

            $purchase = Purchase::create([
                'supplier_id' => $supplier->id,
                'invoice_no' => $this->nextInvoiceNo(),
                'purchase_date' => $data['purchase_date'],
                'subtotal' => $subtotal,
                'transport_cost' => $transport,
                'loading_cost' => $loading,
                'discount' => $discount,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'paid_amount' => $paid,
                'due_amount' => $due,
                'payment_method' => $data['payment_method'],
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            // Landed extra cost spread over lines by value share.
            $extra = $transport + $loading + $tax - $discount;
            foreach ($lines as $line) {
                $share = $subtotal > 0 ? round($extra * ($line['lineTotal'] / $subtotal), 2) : 0.0;
                $landedTotal = round($line['lineTotal'] + $share, 2);
                $landedUnitCost = $line['baseQty'] > 0 ? round($landedTotal / $line['baseQty'], 4) : 0.0;

                $item = PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $line['product']->id,
                    'quantity' => $line['qty'],
                    'unit' => $line['unit'],
                    'base_quantity' => $line['baseQty'],
                    'landed_unit_cost' => $landedUnitCost,
                    'rate' => $line['rate'],
                    'total' => $line['lineTotal'],
                ]);

                $batch = PurchaseBatch::create([
                    'product_id' => $line['product']->id,
                    'purchase_item_id' => $item->id,
                    'supplier_id' => $supplier->id,
                    'batch_no' => $purchase->invoice_no.'-'.$item->id,
                    'purchase_date' => $data['purchase_date'],
                    'quantity_in' => $line['baseQty'],
                    'quantity_remaining' => $line['baseQty'],
                    'unit_cost' => $landedUnitCost,
                ]);

                $product = $line['product'];
                $product->update(['current_stock' => round((float) $product->current_stock + $line['baseQty'], 3)]);

                StockMovement::create([
                    'product_id' => $product->id,
                    'purchase_batch_id' => $batch->id,
                    'type' => 'purchase',
                    'quantity' => $line['baseQty'],
                    'balance_after' => $product->current_stock,
                    'unit_cost' => $landedUnitCost,
                    'reference_type' => Purchase::class,
                    'reference_id' => $purchase->id,
                    'movement_date' => now(),
                    'created_by' => $request->user()->id,
                ]);
            }

            if ($due > 0) {
                $supplier->update(['current_balance' => round((float) $supplier->current_balance + $due, 2)]);
            }
            if ($paid > 0 && $data['payment_method'] !== 'credit') {
                Payment::create([
                    'supplier_id' => $supplier->id,
                    'type' => 'supplier_payment',
                    'amount' => $paid,
                    'payment_date' => $data['purchase_date'],
                    'method' => $data['payment_method'],
                    'reference' => $purchase->invoice_no,
                    'notes' => 'Paid at purchase',
                    'created_by' => $request->user()->id,
                ]);
            }

            return $purchase;
        });

        return redirect()->route('admin.purchases.show', $purchase)
            ->with('success', "Purchase {$purchase->invoice_no} saved. Stock and supplier balance updated.");
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['supplier', 'items.product', 'creator']);

        return view('admin.purchases.show', compact('purchase'));
    }

    public function print(Purchase $purchase): View
    {
        $purchase->load(['supplier', 'items.product', 'creator']);

        return view('admin.purchases.print', [
            'purchase' => $purchase,
            'shopName' => Setting::shopName(),
            'logoUrl' => Setting::logoUrl(),
        ]);
    }

    /**
     * Purchase return: give stock back to the supplier.
     * Reverses batch remaining, product stock and supplier balance at
     * landed cost. Blocked when the batch stock is already sold/used.
     */
    public function storeReturn(Request $request, Purchase $purchase): RedirectResponse
    {
        $data = $request->validate([
            'returns' => ['required', 'array', 'min:1'],
            'returns.*.item_id' => ['required', 'integer'],
            'returns.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $error = DB::transaction(function () use ($data, $purchase, $request) {
            $locked = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            $supplier = Supplier::whereKey($locked->supplier_id)->lockForUpdate()->firstOrFail();
            $totalReturnValue = 0.0;
            $any = false;

            foreach ($data['returns'] as $row) {
                $qty = round((float) ($row['quantity'] ?? 0), 3);
                if ($qty <= 0) {
                    continue;
                }
                $item = PurchaseItem::whereKey($row['item_id'])
                    ->where('purchase_id', $locked->id)->lockForUpdate()->first();
                if (! $item) {
                    return 'One return line does not belong to this purchase.';
                }
                $alreadyReturned = (float) $item->returned_quantity;
                if ($alreadyReturned + $qty > (float) $item->quantity + 0.0005) {
                    return "Return quantity for {$item->product->name} exceeds the purchased quantity.";
                }

                $factor = (float) $item->quantity > 0
                    ? (float) $item->base_quantity / (float) $item->quantity : 1;
                $baseQty = round($qty * $factor, 3);

                $batch = PurchaseBatch::where('purchase_item_id', $item->id)->lockForUpdate()->first();
                if (! $batch || (float) $batch->quantity_remaining + 0.0005 < $baseQty) {
                    return "Stock of {$item->product->name} from this purchase is already sold or used. Return blocked.";
                }

                $product = Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                $value = round($baseQty * (float) $item->landed_unit_cost, 2);

                $batch->update(['quantity_remaining' => round((float) $batch->quantity_remaining - $baseQty, 3)]);
                $item->update(['returned_quantity' => round($alreadyReturned + $qty, 3)]);
                $product->update(['current_stock' => round((float) $product->current_stock - $baseQty, 3)]);

                StockMovement::create([
                    'product_id' => $product->id,
                    'purchase_batch_id' => $batch->id,
                    'type' => 'purchase_return',
                    'quantity' => -$baseQty,
                    'balance_after' => $product->current_stock,
                    'unit_cost' => $item->landed_unit_cost,
                    'reference_type' => Purchase::class,
                    'reference_id' => $locked->id,
                    'movement_date' => now(),
                    'notes' => $data['reason'] ?? null,
                    'created_by' => $request->user()->id,
                ]);

                $totalReturnValue += $value;
                $any = true;
            }

            if (! $any) {
                return 'Enter a return quantity for at least one item.';
            }

            $totalReturnValue = round($totalReturnValue, 2);
            $supplier->update(['current_balance' => round((float) $supplier->current_balance - $totalReturnValue, 2)]);

            $items = $locked->items()->get();
            $fullyReturned = $items->every(fn ($i) => (float) $i->returned_quantity + 0.0005 >= (float) $i->quantity);
            $locked->update([
                'returned_amount' => round((float) $locked->returned_amount + $totalReturnValue, 2),
                'due_amount' => round(max(0, (float) $locked->due_amount - $totalReturnValue), 2),
                'status' => $fullyReturned ? 'returned' : 'partial_return',
            ]);

            return null;
        });

        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        return back()->with('success', 'Purchase return recorded. Stock and supplier balance updated.');
    }

    private function nextInvoiceNo(): string
    {
        $prefix = 'PUR-';
        $next = (int) Purchase::withTrashed()->max('id') + 1;
        do {
            $invoice = $prefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            $next++;
        } while (Purchase::withTrashed()->where('invoice_no', $invoice)->exists());

        return $invoice;
    }
}
