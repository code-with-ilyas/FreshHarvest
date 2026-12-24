<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Phase 6: POS + Sales. Quantities/rates are per BASE unit (kg/piece);
 * product prices are per selling unit, converted by unit factor.
 * Server totals only; FIFO COGS via StockService; oversell blocked.
 */
class SalesController extends Controller
{
    public function pos(): View
    {
        $products = Product::with('category')->where('is_active', true)->orderBy('name')->get();

        $today = Sale::whereDate('sale_date', today());

        return view('admin.pos.index', [
            'todaySale' => (clone $today)->sum('total_amount'),
            'todayInvoices' => (clone $today)->count(),
            'todayWalkIn' => (clone $today)->whereNull('customer_id')->count(),
            'productsJson' => $products->map(fn ($p) => $this->productPayload($p))->values(),
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone', 'current_balance']),
        ]);
    }

    public function barcode(string $code): JsonResponse
    {
        $product = Product::with('category')->where('is_active', true)
            ->where(fn ($q) => $q->where('barcode', $code)->orWhere('sku', $code))->first();
        if (! $product) {
            return response()->json(['message' => 'No product found for barcode '.$code], 404);
        }

        return response()->json(['product' => $this->productPayload($product)]);
    }

    public function quickCustomer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
        ]);
        $opening = round((float) ($data['opening_balance'] ?? 0), 2);
        $customer = Customer::create([
            'name' => $data['name'], 'phone' => $data['phone'] ?? null,
            'opening_balance' => $opening, 'current_balance' => $opening, 'is_active' => true,
        ]);

        return response()->json(['customer' => $customer->only(['id', 'name', 'phone', 'current_balance'])], 201);
    }

    public function store(Request $request, StockService $stock): JsonResponse
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'price_type' => ['required', 'in:retail,wholesale'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.rate' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'payments' => ['nullable', 'array'],
            'payments.*.method' => ['required_with:payments', 'in:cash,bank,jazzcash,easypaisa'],
            'payments.*.amount' => ['required_with:payments', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $sale = DB::transaction(function () use ($data, $request, $stock) {
            // Merge duplicate product lines, lock in id order.
            $merged = [];
            foreach ($data['items'] as $row) {
                $id = (int) $row['product_id'];
                $merged[$id]['quantity'] = round(($merged[$id]['quantity'] ?? 0) + (float) $row['quantity'], 3);
                if (isset($row['rate'])) {
                    $merged[$id]['rate'] = round((float) $row['rate'], 2);
                }
            }
            ksort($merged);

            $lines = [];
            $subtotal = 0.0;
            foreach ($merged as $productId => $row) {
                $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();
                if (! $product->is_active) {
                    throw ValidationException::withMessages(['items' => $product->name.' is inactive.']);
                }
                $factor = (float) ($product->unit_conversion_factor ?: 1);
                $unitPrice = $data['price_type'] === 'wholesale'
                    ? (float) ($product->wholesale_price ?: $product->selling_price)
                    : (float) ($product->retail_price ?: $product->selling_price);
                $rate = $row['rate'] ?? round($unitPrice / $factor, 2);
                $lineTotal = round($row['quantity'] * $rate, 2);
                $subtotal = round($subtotal + $lineTotal, 2);
                $lines[] = ['product' => $product, 'quantity' => $row['quantity'], 'rate' => $rate, 'total' => $lineTotal];
            }

            $discount = round((float) ($data['discount'] ?? 0), 2);
            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount' => 'Discount cannot exceed subtotal.']);
            }
            $total = round($subtotal - $discount, 2);

            $payments = collect($data['payments'] ?? [])
                ->map(fn ($p) => ['method' => $p['method'], 'amount' => round((float) $p['amount'], 2)])
                ->filter(fn ($p) => $p['amount'] > 0)->values();
            // Walk-in: customer select karna lazmi nahi. Koi customer aur
            // koi payment na ho to poori rakam cash received samjhi jati hai,
            // taake order Walk-in mein direct save ho jaye.
            if (empty($data['customer_id']) && $payments->isEmpty() && $total > 0) {
                $payments = collect([['method' => 'cash', 'amount' => $total]]);
            }
            $received = round($payments->sum('amount'), 2);
            $paid = min($received, $total);
            $due = round($total - $paid, 2);
            $change = round($received - $paid, 2);

            $customer = null;
            if (! empty($data['customer_id'])) {
                $customer = Customer::whereKey($data['customer_id'])->lockForUpdate()->firstOrFail();
            }
            if ($due > 0 && ! $customer) {
                throw ValidationException::withMessages([
                    'customer_id' => 'Select a customer for credit (udhar) sale, or collect full payment.',
                ]);
            }
            if ($customer && (float) $customer->credit_limit > 0
                && (float) $customer->current_balance + $due > (float) $customer->credit_limit + 0.005) {
                throw ValidationException::withMessages([
                    'customer_id' => 'Credit limit exceeded for '.$customer->name.'.',
                ]);
            }

            $prefix = Setting::get('invoice_prefix') ?: 'INV-';
            $invoiceNo = $prefix.now()->format('Ymd').'-'.str_pad((string) (Sale::withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT);
            while (Sale::withTrashed()->where('invoice_no', $invoiceNo)->exists()) {
                $invoiceNo .= 'R';
            }

            $sale = Sale::create([
                'customer_id' => $customer?->id,
                'invoice_no' => $invoiceNo,
                'sale_date' => now(),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax_amount' => 0,
                'total_amount' => $total,
                'paid_amount' => $paid,
                'due_amount' => $due,
                'profit_amount' => 0,
                'payment_method' => $due >= $total && $total > 0 ? 'credit'
                    : ($payments->count() > 1 ? 'split' : ($payments->first()['method'] ?? 'cash')),
                'price_type' => $data['price_type'],
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $totalCogs = 0.0;
            foreach ($lines as $line) {
                $allocations = $stock->sell($line['product'], $line['quantity'], $sale->id, $invoiceNo, $request->user()->id);
                $discountShare = $subtotal > 0 ? round($discount * $line['total'] / $subtotal, 2) : 0;
                foreach ($allocations as $alloc) {
                    $itemTotal = round($alloc['quantity'] * $line['rate'], 2);
                    $share = $line['total'] > 0 ? round($discountShare * $itemTotal / $line['total'], 2) : 0;
                    $totalCogs = round($totalCogs + $alloc['cogs'], 2);
                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $line['product']->id,
                        'purchase_batch_id' => $alloc['batch']?->id,
                        'quantity' => $alloc['quantity'],
                        'rate' => $line['rate'],
                        'cost_rate' => $alloc['unit_cost'],
                        'total' => $itemTotal,
                        'profit' => round($itemTotal - $share - $alloc['cogs'], 2),
                    ]);
                }
            }
            $sale->update(['profit_amount' => round($total - $totalCogs, 2)]);

            $leftToRecord = $paid;
            foreach ($payments as $payment) {
                if ($leftToRecord <= 0) {
                    break;
                }
                $amount = min($payment['amount'], $leftToRecord);
                Payment::create([
                    'customer_id' => $customer?->id,
                    'type' => 'customer_receipt',
                    'amount' => $amount,
                    'payment_date' => now()->toDateString(),
                    'method' => $payment['method'],
                    'reference' => $invoiceNo,
                    'created_by' => $request->user()->id,
                ]);
                $leftToRecord = round($leftToRecord - $amount, 2);
            }

            if ($customer && $due > 0) {
                $customer->update(['current_balance' => round((float) $customer->current_balance + $due, 2)]);
            }

            $sale->setAttribute('change_amount', $change);
            $sale->setAttribute('received_amount', $received);

            return $sale;
        });

        return response()->json([
            'message' => 'Sale completed.',
            'sale' => [
                'id' => $sale->id, 'invoice_no' => $sale->invoice_no,
                'total_amount' => (float) $sale->total_amount,
                'paid_amount' => (float) $sale->paid_amount,
                'due_amount' => (float) $sale->due_amount,
                'received_amount' => (float) $sale->received_amount,
                'change_amount' => (float) $sale->change_amount,
                'profit_amount' => (float) $sale->profit_amount,
                'print_url' => route('admin.sales.print', $sale),
                'show_url' => route('admin.sales.show', $sale),
            ],
        ], 201);
    }

    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $sales = Sale::with('customer')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('invoice_no', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%"))))
            ->latest('sale_date')->latest('id')->paginate(100)->withQueryString();

        if ($request->ajax()) {
            return response()->json(['html' => view('admin.sales._table', compact('sales'))->render()]);
        }

        return view('admin.sales.index', compact('sales', 'search'));
    }

    public function show(Sale $sale): View
    {
        $sale->load(['customer', 'items.product', 'items.batch', 'creator']);
        $payments = Payment::where('reference', $sale->invoice_no)->orderBy('id')->get();

        return view('admin.sales.show', compact('sale', 'payments'));
    }

    public function print(Request $request, Sale $sale): View
    {
        $sale->load(['customer', 'items.product', 'creator']);
        $payments = Payment::where('reference', $sale->invoice_no)->orderBy('id')->get();
        $format = $request->query('format') === 'a4' ? 'a4' : 'thermal';

        return view('admin.sales.print-'.$format, compact('sale', 'payments'));
    }

    public function storeReturn(Request $request, Sale $sale, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.sale_item_id' => ['required', 'exists:sale_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'],
            'refund_method' => ['nullable', 'in:cash,bank,jazzcash,easypaisa'],
        ]);

        $data['items'] = array_values(array_filter($data['items'], fn ($r) => (float) $r['quantity'] > 0));
        if ($data['items'] === []) {
            throw ValidationException::withMessages(['items' => 'Return quantity likhen.']);
        }

        DB::transaction(function () use ($data, $sale, $request, $stock) {
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $returnAmount = 0.0;
            $returnProfit = 0.0;

            foreach ($data['items'] as $row) {
                $item = SaleItem::whereKey($row['sale_item_id'])->where('sale_id', $sale->id)
                    ->lockForUpdate()->first();
                if (! $item) {
                    throw ValidationException::withMessages(['items' => 'Item does not belong to this sale.']);
                }
                $qty = round((float) $row['quantity'], 3);
                $returnable = round((float) $item->quantity - (float) $item->returned_quantity, 3);
                if ($qty > $returnable + 0.0005) {
                    throw ValidationException::withMessages([
                        'items' => 'Return quantity exceeds sold quantity for '.$item->product->name.'.',
                    ]);
                }
                $product = Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();
                $stock->returnSaleStock($product, $item->batch, $qty, (float) $item->cost_rate,
                    $sale->id, $sale->invoice_no, $request->user()->id);
                $item->update(['returned_quantity' => round((float) $item->returned_quantity + $qty, 3)]);
                $amount = round($qty * (float) $item->rate, 2);
                $returnAmount = round($returnAmount + $amount, 2);
                $returnProfit = round($returnProfit + ($amount - round($qty * (float) $item->cost_rate, 2)), 2);
            }

            // Due is reduced first; the rest is refunded to the customer.
            $dueReduction = min($returnAmount, (float) $sale->due_amount);
            $refund = round($returnAmount - $dueReduction, 2);
            $returnedTotal = round((float) $sale->returned_amount + $returnAmount, 2);
            $sale->update([
                'returned_amount' => $returnedTotal,
                'due_amount' => round((float) $sale->due_amount - $dueReduction, 2),
                'profit_amount' => round((float) $sale->profit_amount - $returnProfit, 2),
                'status' => $returnedTotal >= (float) $sale->subtotal - 0.005 ? 'returned' : 'partial_return',
            ]);

            if ($sale->customer_id && $dueReduction > 0) {
                $customer = Customer::whereKey($sale->customer_id)->lockForUpdate()->first();
                $customer?->update(['current_balance' => round((float) $customer->current_balance - $dueReduction, 2)]);
            }
            if ($refund > 0) {
                Payment::create([
                    'customer_id' => $sale->customer_id,
                    'type' => 'customer_refund',
                    'amount' => $refund,
                    'payment_date' => now()->toDateString(),
                    'method' => $data['refund_method'] ?? 'cash',
                    'reference' => $sale->invoice_no,
                    'notes' => 'Sale return refund',
                    'created_by' => $request->user()->id,
                ]);
            }
        });

        return back()->with('success', 'Sale return recorded.');
    }

    private function productPayload(Product $p): array
    {
        $factor = (float) ($p->unit_conversion_factor ?: 1);

        return [
            'id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'barcode' => $p->barcode,
            'category_id' => $p->category_id, 'category' => $p->category?->name,
            'image' => $p->imageUrl(), 'base_unit' => strtoupper($p->baseUnit()),
            'stock' => (float) $p->current_stock,
            'retail_rate' => round((float) ($p->retail_price ?: $p->selling_price) / $factor, 2),
            'wholesale_rate' => round((float) ($p->wholesale_price ?: $p->selling_price) / $factor, 2),
        ];
    }
}
