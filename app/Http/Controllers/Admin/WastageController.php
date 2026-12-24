<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\PurchaseBatch;
use App\Models\Wastage;
use App\Services\StockService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Phase 5 wastage: rotten / damaged / unsold fruit. Cost is taken from
 * the consumed FIFO batch landed cost and recorded once, so net profit
 * (gross - expenses - wastage) never double-counts the loss.
 */
class WastageController extends Controller
{
    public const REASONS = ['rotten', 'damaged', 'unsold', 'expired', 'other'];

    public function __construct(private StockService $stock) {}

    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $wastages = Wastage::query()
            ->with(['product', 'batch', 'creator'])
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('reason', 'like', "%{$search}%")
                ->orWhere('notes', 'like', "%{$search}%")
                ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%"))))
            ->latest('wastage_date')->latest('id')
            ->paginate(100)->withQueryString();

        if ($request->ajax()) {
            return response()->json(['html' => view('admin.wastage._table', compact('wastages'))->render()]);
        }

        $today = CarbonImmutable::today();
        $month = Wastage::whereBetween('wastage_date', [$today->startOfMonth()->toDateString(), $today->endOfMonth()->toDateString()]);

        return view('admin.wastage.index', [
            'wastages' => $wastages,
            'search' => $search,
            'summary' => [
                'todayCost' => (float) Wastage::whereDate('wastage_date', $today)->sum('cost_amount'),
                'monthCost' => (float) (clone $month)->sum('cost_amount'),
                'monthQuantity' => (float) (clone $month)->sum('quantity'),
                'monthEntries' => (int) (clone $month)->count(),
                'byReason' => (clone $month)
                    ->selectRaw('reason, SUM(cost_amount) as total, SUM(quantity) as qty')
                    ->groupBy('reason')->orderByDesc('total')->get(),
            ],
        ]);
    }

    public function create(): View
    {
        $products = Product::where('is_active', true)->orderBy('name')->get();
        $batches = PurchaseBatch::where('quantity_remaining', '>', 0)
            ->orderBy('purchase_date')->orderBy('id')->get();

        return view('admin.wastage.form', [
            'products' => $products,
            'reasons' => self::REASONS,
            'productsJson' => $products->map(fn (Product $p) => [
                'id' => $p->id, 'name' => $p->name, 'base' => strtoupper($p->baseUnit()),
                'stock' => (float) $p->current_stock,
            ])->values(),
            'batchesJson' => $batches->map(fn (PurchaseBatch $b) => [
                'id' => $b->id, 'product_id' => $b->product_id, 'batch_no' => $b->batch_no,
                'remaining' => (float) $b->quantity_remaining,
                'purchase_date' => $b->purchase_date->format('d-m-Y'),
            ])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'reason' => ['required', 'in:'.implode(',', self::REASONS)],
            'purchase_batch_id' => ['nullable', 'exists:purchase_batches,id'],
            'wastage_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $result = $this->stock->recordWastage(
            (int) $data['product_id'], (float) $data['quantity'], $data['reason'],
            $data['notes'] ?? null, $data['wastage_date'],
            $data['purchase_batch_id'] ?? null, $request->user()->id,
        );

        $product = $result['product'];

        return redirect()->route('admin.wastage.index')
            ->with('success', "Wastage saved: {$result['quantity']} ".strtoupper($product->baseUnit())
                ." {$product->name}, cost Rs ".number_format($result['cost'], 2).'. Stock updated.');
    }
}
