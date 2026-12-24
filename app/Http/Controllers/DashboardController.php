<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\ReportController;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Wastage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Dry Fruit dashboard: sirf sidebar links ka real data, extra sections nahi. */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = CarbonImmutable::today();
        $shop = Setting::shop();
        $todayExpenses = $this->sumOn(Expense::query(), 'expense_date', $today, 'amount');
        $todayGrossProfit = $this->sumOn(Sale::query(), 'sale_date', $today, 'profit_amount');
        $todayWastage = $this->sumOn(Wastage::query(), 'wastage_date', $today, 'cost_amount');

        return view('dashboard', [
            'shop' => $shop,
            'profileComplete' => trim($shop['shop_phone']) !== '' && trim($shop['shop_address']) !== '',
            'kpis' => [
                'todaySales' => $this->sumOn(Sale::query(), 'sale_date', $today, 'total_amount'),
                'yesterdaySales' => $this->sumOn(Sale::query(), 'sale_date', $today->subDay(), 'total_amount'),
                'todayInvoices' => Sale::query()->whereDate('sale_date', $today)->count(),
                'todayExpenses' => $todayExpenses,
                'grossProfit' => $todayGrossProfit,
                'netProfit' => $todayGrossProfit - $todayExpenses - $todayWastage,
                'receivables' => (float) Customer::query()->where('current_balance', '>', 0)->sum('current_balance'),
            ],
            'counts' => [
                'categories' => Category::query()->where('is_active', true)->count(),
                'products' => Product::query()->where('is_active', true)->count(),
                'customers' => Customer::query()->count(),
                'employees' => Employee::query()->count(),
                'users' => User::query()->where('is_active', true)->count(),
            ],
            'charts' => ['weeklySales' => $this->weeklySales($today)],
            'categoryToday' => ReportController::categoryDailyData($today->toDateString()),
            'recentSales' => Sale::query()->with('customer')
                ->orderByDesc('sale_date')->orderByDesc('id')->limit(5)->get(),
        ]);
    }

    private function sumOn(Builder $query, string $dateColumn, CarbonImmutable $date, string $amountColumn): float
    {
        return (float) $query->whereDate($dateColumn, $date)->sum($amountColumn);
    }

    private function weeklySales(CarbonImmutable $today): Collection
    {
        $from = $today->subDays(6);
        $sales = Sale::query()
            ->whereBetween(DB::raw('DATE(sale_date)'), [$from->toDateString(), $today->toDateString()])
            ->selectRaw('DATE(sale_date) as day, COALESCE(SUM(total_amount), 0) as total')
            ->groupBy('day')->pluck('total', 'day');

        return collect(range(6, 0))->map(function (int $daysAgo) use ($today, $sales) {
            $date = $today->subDays($daysAgo);
            return ['label' => $date->format('D d M'), 'sales' => (float) ($sales[$date->toDateString()] ?? 0)];
        });
    }
}
