<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\PurchaseBatch;
use App\Models\StockMovement;
use App\Services\StockService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Phase 5 inventory: current stock at FIFO landed cost, batches with age,
 * stock adjustment, physical counting, movement history, product ledger.
 * Quantities are in each product's base unit (kg / piece).
 */
class InventoryController extends Controller
{
    public const AGING_DAYS = 5;

    public function __construct(private StockService $stock) {}

    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $products = Product::query()
            ->with('category')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('sku', 'like', "%{$search}%")
                ->orWhere('barcode', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(100)->withQueryString();

        $products->getCollection()->transform(function (Product $product) {
            $product->stock_value = StockService::stockValueFor($product);
            $product->batch_remaining = round((float) $product->batches()->sum('quantity_remaining'), 3);

            return $product;
        });

        if ($request->ajax()) {
            return response()->json(['html' => view('admin.inventory._stock_table', compact('products'))->render()]);
        }

        $today = CarbonImmutable::today();

        return view('admin.inventory.index', [
            'products' => $products,
            'search' => $search,
            'summary' => [
                'stockValue' => round(Product::where('is_active', true)->get()
                    ->sum(fn (Product $p) => StockService::stockValueFor($p)), 2),
                'lowStock' => Product::where('is_active', true)
                    ->where('minimum_stock', '>', 0)
                    ->whereColumn('current_stock', '<=', 'minimum_stock')->count(),
                'agingBatches' => PurchaseBatch::where('quantity_remaining', '>', 0)
                    ->whereDate('purchase_date', '<=', $today->subDays(self::AGING_DAYS))->count(),
                'activeBatches' => PurchaseBatch::where('quantity_remaining', '>', 0)->count(),
            ],
            'lowStockAlerts' => Product::where('is_active', true)
                ->where('minimum_stock', '>', 0)
                ->whereColumn('current_stock', '<=', 'minimum_stock')
                ->orderByRaw('(current_stock - minimum_stock) asc')->limit(5)->get(),
            'agingAlerts' => PurchaseBatch::with('product')
                ->where('quantity_remaining', '>', 0)
                ->where(fn ($q) => $q
                    ->whereDate('purchase_date', '<=', $today->subDays(self::AGING_DAYS))
                    ->orWhere(fn ($e) => $e->whereNotNull('expiry_date')
                        ->whereDate('expiry_date', '<=', $today->addDays(3))))
                ->orderBy('purchase_date')->limit(5)->get(),
        ]);
    }

    public function batches(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $batches = PurchaseBatch::query()
            ->with(['product', 'supplier'])
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('batch_no', 'like', "%{$search}%")
                ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%"))
                ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$search}%"))))
            ->orderByDesc('purchase_date')->orderByDesc('id')
            ->paginate(100)->withQueryString();

        if ($request->ajax()) {
            return response()->json(['html' => view('admin.inventory._batches_table', compact('batches'))->render()]);
        }

        return view('admin.inventory.batches', compact('batches', 'search'));
    }

    public function movements(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $movements = StockMovement::query()
            ->with(['product', 'batch', 'creator'])
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('type', 'like', "%{$search}%")
                ->orWhere('notes', 'like', "%{$search}%")
                ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%"))))
            ->latest('movement_date')->latest('id')
            ->paginate(100)->withQueryString();

        if ($request->ajax()) {
            return response()->json(['html' => view('admin.inventory._movements_table', compact('movements'))->render()]);
        }

        return view('admin.inventory.movements', compact('movements', 'search'));
    }

    /** Product-wise ledger: opening + movements, ending at current stock. */
    public function ledger(Product $product): View
    {
        $movements = $product->stockMovements()
            ->with(['batch', 'creator'])
            ->orderBy('movement_date')->orderBy('id')
            ->get();

        $opening = round((float) $product->current_stock - (float) $movements->sum('quantity'), 3);
        $running = $opening;
        $rows = $movements->map(function (StockMovement $movement) use (&$running) {
            $running = round($running + (float) $movement->quantity, 3);
            $movement->running_balance = $running;

            return $movement;
        });

        return view('admin.inventory.ledger', [
            'product' => $product,
            'rows' => $rows->reverse()->values(),
            'opening' => $opening,
            'closing' => $running,
            'stockValue' => StockService::stockValueFor($product),
            'batches' => $product->batches()->where('quantity_remaining', '>', 0)
                ->orderBy('purchase_date')->orderBy('id')->get(),
        ]);
    }

    public function adjustForm(): View
    {
        return view('admin.inventory.adjust', $this->formData());
    }

    public function storeAdjustment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'direction' => ['required', 'in:in,out'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'purchase_batch_id' => ['nullable', 'exists:purchase_batches,id'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $signed = $data['direction'] === 'in' ? (float) $data['quantity'] : -(float) $data['quantity'];
        $result = $this->stock->adjust(
            (int) $data['product_id'], $signed, 'adjustment', $data['reason'],
            $data['purchase_batch_id'] ?? null, $request->user()->id,
        );

        $product = $result['product'];

        return redirect()->route('admin.inventory.ledger', $product)
            ->with('success', "Stock adjusted. {$product->name} now {$product->current_stock} ".strtoupper($product->baseUnit()).'.');
    }

    public function storeCount(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'counted_quantity' => ['required', 'numeric', 'min:0'],
            'purchase_batch_id' => ['nullable', 'exists:purchase_batches,id'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->stock->count(
            (int) $data['product_id'], (float) $data['counted_quantity'],
            ($data['reason'] ?? null) ?: 'Physical stock count',
            $data['purchase_batch_id'] ?? null, $request->user()->id,
        );

        $product = $result['product'];
        $variance = $result['variance'];
        $message = $variance == 0
            ? "Count matched system stock for {$product->name}."
            : "Count saved. Variance {$variance} ".strtoupper($product->baseUnit())
                ."; {$product->name} now {$product->current_stock} ".strtoupper($product->baseUnit()).'.';

        return redirect()->route('admin.inventory.ledger', $product)->with('success', $message);
    }

    private function formData(): array
    {
        $products = Product::where('is_active', true)->orderBy('name')->get();
        $batches = PurchaseBatch::where('quantity_remaining', '>', 0)
            ->orderBy('purchase_date')->orderBy('id')->get();

        return [
            'products' => $products,
            'batches' => $batches,
            'productsJson' => $products->map(fn (Product $p) => [
                'id' => $p->id, 'name' => $p->name, 'base' => strtoupper($p->baseUnit()),
                'stock' => (float) $p->current_stock,
            ])->values(),
            'batchesJson' => $batches->map(fn (PurchaseBatch $b) => [
                'id' => $b->id, 'product_id' => $b->product_id, 'batch_no' => $b->batch_no,
                'remaining' => (float) $b->quantity_remaining,
                'purchase_date' => $b->purchase_date->format('d-m-Y'),
            ])->values(),
        ];
    }
}
