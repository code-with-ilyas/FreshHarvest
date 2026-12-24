<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\ReportController;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseBatch;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Wastage;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * FreshHarvest Phase 2 dashboard.
 *
 * Every card, chart and list is calculated from the shop's real records.
 * Sales/purchases/POS screens arrive in later phases, so a fresh shop
 * honestly shows zeroes and empty states until those records exist.
 *
 * Profit convention (kept consistent to avoid double-counting):
 *  - Gross profit = sales.profit_amount (revenue less FIFO batch COGS).
 *  - Net profit   = gross profit - operating expenses - wastage cost.
 * Wastage is not also deducted inside COGS, and purchases are inventory,
 * not an expense, so neither is subtracted a second time here.
 */
class DashboardController extends Controller
{
    /** A remaining batch this old (or older) needs attention. */
    private const AGING_DAYS = 5;

    /** Warn this many days before a batch expiry date (expired included). */
    private const EXPIRY_WARNING_DAYS = 3;

    public function __invoke(): View
    {
        $today = CarbonImmutable::today();
        $shop = Setting::shop();

        $todaySales = $this->sumOn(Sale::query(), 'sale_date', $today, 'total_amount');
        $todayPurchases = $this->sumOn(Purchase::query(), 'purchase_date', $today, 'total_amount');
        $todayExpenses = $this->sumOn(Expense::query(), 'expense_date', $today, 'amount');
        $todayGrossProfit = $this->sumOn(Sale::query(), 'sale_date', $today, 'profit_amount');
        $todayWastage = $this->sumOn(Wastage::query(), 'wastage_date', $today, 'cost_amount');

        $lowStock = Product::query()
            ->where('is_active', true)
            ->whereColumn('current_stock', '<=', 'minimum_stock')
            ->orderByRaw('(current_stock - minimum_stock) asc')
            ->orderBy('name')
            ->limit(5)
            ->get();

        $agingBatches = PurchaseBatch::query()
            ->with('product')
            ->where('quantity_remaining', '>', 0)
            ->where(function (Builder $query) use ($today) {
                $query->whereDate('purchase_date', '<=', $today->subDays(self::AGING_DAYS))
                    ->orWhere(function (Builder $expiry) use ($today) {
                        $expiry->whereNotNull('expiry_date')
                            ->whereDate('expiry_date', '<=', $today->addDays(self::EXPIRY_WARNING_DAYS));
                    });
            })
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date')
            ->orderBy('purchase_date')
            ->limit(5)
            ->get()
            ->map(function (PurchaseBatch $batch) use ($today) {
                $batch->age_days = (int) $batch->purchase_date->diffInDays($today);
                $batch->days_to_expiry = $batch->expiry_date
                    ? (int) $today->diffInDays($batch->expiry_date, false)
                    : null;

                return $batch;
            });

        $monthStart = $today->startOfMonth();
        $monthEnd = $today->endOfMonth();
        $monthly = $this->monthlySeries($today);

        return view('dashboard', [
            'shop' => $shop,
            'profileComplete' => trim($shop['shop_phone']) !== '' && trim($shop['shop_address']) !== '',
            'kpis' => [
                'todaySales' => $todaySales,
                'yesterdaySales' => $this->sumOn(Sale::query(), 'sale_date', $today->subDay(), 'total_amount'),
                'todayInvoices' => Sale::query()->whereDate('sale_date', $today)->count(),
                'todayPurchases' => $todayPurchases,
                'todayExpenses' => $todayExpenses,
                'grossProfit' => $todayGrossProfit,
                'netProfit' => $todayGrossProfit - $todayExpenses - $todayWastage,
                'stockValue' => $this->stockValue(),
                // Only positive balances are money owed; an advance/credit
                // balance must not hide another party's receivable/payable.
                'receivables' => (float) Customer::query()->where('current_balance', '>', 0)->sum('current_balance'),
                'payables' => (float) Supplier::query()->where('current_balance', '>', 0)->sum('current_balance'),
            ],
            'todayWastage' => $todayWastage,
            'charts' => [
                'weeklySales' => $this->weeklySales($today),
                'monthlyRevenue' => $monthly,
                'profitLoss' => $monthly,
                'bestSelling' => $this->bestSelling(),
                'purchaseVsSales' => $monthly,
                'expenseCategories' => $this->expenseCategories($monthStart, $monthEnd),
            ],
            'categoryToday' => ReportController::categoryDailyData($today->toDateString()),
            'recentSales' => Sale::query()->with('customer')
                ->orderByDesc('sale_date')->orderByDesc('id')->limit(5)->get(),
            'recentPurchases' => Purchase::query()->with('supplier')
                ->orderByDesc('purchase_date')->orderByDesc('id')->limit(5)->get(),
            'lowStock' => $lowStock,
            'agingBatches' => $agingBatches,
            'recentPayments' => Payment::query()->with(['customer', 'supplier'])
                ->orderByDesc('payment_date')->orderByDesc('id')->limit(5)->get(),
            'wastageSummary' => $this->wastageSummary($today, $monthStart, $monthEnd),
            'topCustomers' => $this->topCustomers(),
            'topProducts' => $this->topProducts(),
        ]);
    }

    private function sumOn(Builder $query, string $dateColumn, CarbonImmutable $date, string $amountColumn): float
    {
        return (float) $query->whereDate($dateColumn, $date)->sum($amountColumn);
    }

    /**
     * Value stock at remaining FIFO batch landed cost. Before purchase
     * batches exist (or for opening stock entered only on the product),
     * fall back to product stock x purchase price.
     */
    private function stockValue(): float
    {
        $batchValue = (float) PurchaseBatch::query()
            ->where('quantity_remaining', '>', 0)
            ->selectRaw('COALESCE(SUM(quantity_remaining * unit_cost), 0) as v')
            ->value('v');

        if ($batchValue > 0) {
            return $batchValue;
        }

        return (float) Product::query()
            ->where('is_active', true)
            ->selectRaw('COALESCE(SUM(current_stock * purchase_price), 0) as v')
            ->value('v');
    }

    /** Last seven calendar days, oldest first, zeroes included. */
    private function weeklySales(CarbonImmutable $today): Collection
    {
        $from = $today->subDays(6);
        $sales = $this->dailyTotals(Sale::query(), 'sale_date', 'total_amount', $from, $today);

        return collect(range(6, 0))->map(function (int $daysAgo) use ($today, $sales) {
            $date = $today->subDays($daysAgo);

            return [
                'label' => $date->format('D d M'),
                'sales' => (float) ($sales[$date->toDateString()] ?? 0),
            ];
        });
    }

    /**
     * Last six calendar months. One series feeds Monthly Revenue,
     * Profit & Loss and Purchase vs Sales so all three charts agree.
     */
    private function monthlySeries(CarbonImmutable $today): Collection
    {
        $from = $today->startOfMonth()->subMonths(5);
        $to = $today->endOfMonth();

        $sales = $this->dailyTotals(Sale::query(), 'sale_date', 'total_amount', $from, $to);
        $purchases = $this->dailyTotals(Purchase::query(), 'purchase_date', 'total_amount', $from, $to);
        $grossProfit = $this->dailyTotals(Sale::query(), 'sale_date', 'profit_amount', $from, $to);
        $expenses = $this->dailyTotals(Expense::query(), 'expense_date', 'amount', $from, $to);
        $wastage = $this->dailyTotals(Wastage::query(), 'wastage_date', 'cost_amount', $from, $to);

        return collect(range(5, 0))->map(function (int $monthsAgo) use ($today, $sales, $purchases, $grossProfit, $expenses, $wastage) {
            $month = $today->startOfMonth()->subMonths($monthsAgo);
            $key = $month->format('Y-m');
            $gross = $this->monthTotal($grossProfit, $key);
            $operating = $this->monthTotal($expenses, $key) + $this->monthTotal($wastage, $key);

            return [
                'label' => $month->format('M Y'),
                'revenue' => $this->monthTotal($sales, $key),
                'purchases' => $this->monthTotal($purchases, $key),
                'grossProfit' => $gross,
                'expenses' => $operating,
                'netProfit' => $gross - $operating,
            ];
        });
    }

    /** Daily totals keyed by Y-m-d; DATE() works on MySQL and SQLite. */
    private function dailyTotals(Builder $query, string $dateColumn, string $amountColumn, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $query
            ->whereBetween(DB::raw("DATE({$dateColumn})"), [$from->toDateString(), $to->toDateString()])
            ->selectRaw("DATE({$dateColumn}) as day, COALESCE(SUM({$amountColumn}), 0) as total")
            ->groupBy('day')
            ->pluck('total', 'day')
            ->map(fn ($value) => (float) $value)
            ->all();
    }

    private function monthTotal(array $dailyTotals, string $month): float
    {
        $total = 0.0;
        foreach ($dailyTotals as $day => $amount) {
            if (str_starts_with((string) $day, $month)) {
                $total += (float) $amount;
            }
        }

        return $total;
    }

    private function bestSelling(): Collection
    {
        return SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->whereNull('sales.deleted_at')->where('products.is_active', true)->whereNull('products.deleted_at')
            ->select('products.name', 'products.unit', DB::raw('SUM(sale_items.quantity) as qty'))
            ->groupBy('products.id', 'products.name', 'products.unit')
            ->orderByDesc('qty')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->name,
                'unit' => $row->unit,
                'qty' => (float) $row->qty,
            ]);
    }

    private function expenseCategories(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Expense::query()
            ->leftJoin('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
            ->whereBetween('expenses.expense_date', [$from->toDateString(), $to->toDateString()])
            ->select(
                DB::raw("COALESCE(expense_categories.name, 'Other') as name"),
                DB::raw('SUM(expenses.amount) as total')
            )
            ->groupBy('name')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'total' => (float) $row->total]);
    }

    private function wastageSummary(CarbonImmutable $today, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $month = Wastage::query()->whereBetween('wastage_date', [$from->toDateString(), $to->toDateString()]);

        return [
            'todayCost' => $this->sumOn(Wastage::query(), 'wastage_date', $today, 'cost_amount'),
            'monthCost' => (float) (clone $month)->sum('cost_amount'),
            'monthQuantity' => (float) (clone $month)->sum('quantity'),
            'monthEntries' => (int) (clone $month)->count(),
            'byReason' => (clone $month)
                ->select('reason', DB::raw('SUM(cost_amount) as total'), DB::raw('SUM(quantity) as qty'))
                ->groupBy('reason')
                ->orderByDesc('total')
                ->limit(5)
                ->get(),
            'recent' => Wastage::query()->with('product')
                ->orderByDesc('wastage_date')->orderByDesc('id')->limit(5)->get(),
        ];
    }

    private function topCustomers(): Collection
    {
        return Customer::query()
            ->leftJoin('sales', function ($join) {
                $join->on('sales.customer_id', '=', 'customers.id')
                    ->whereNull('sales.deleted_at');
            })
            ->select(
                'customers.id',
                'customers.name',
                'customers.current_balance',
                DB::raw('COALESCE(SUM(sales.total_amount), 0) as total_sales'),
                DB::raw('COUNT(sales.id) as sales_count')
            )
            ->groupBy('customers.id', 'customers.name', 'customers.current_balance')
            ->orderByDesc('total_sales')
            ->orderByDesc('customers.current_balance')
            ->limit(5)
            ->get();
    }

    private function topProducts(): Collection
    {
        return SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->whereNull('sales.deleted_at')->where('products.is_active', true)->whereNull('products.deleted_at')
            ->select(
                'products.name',
                'products.unit',
                DB::raw('SUM(sale_items.quantity) as qty'),
                DB::raw('SUM(sale_items.total) as revenue'),
                DB::raw('SUM(sale_items.profit) as profit')
            )
            ->groupBy('products.id', 'products.name', 'products.unit')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();
    }
}
