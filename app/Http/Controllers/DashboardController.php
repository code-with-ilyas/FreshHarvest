<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Wastage;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * FreshHarvest dashboard — every figure is a real database aggregate.
 * On a fresh install the cards honestly show zero; nothing is invented.
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = today();
        $shop = Setting::shop();

        $todaySales = (float) Sale::whereDate('sale_date', $today)->sum('total_amount');
        $todayPurchases = (float) Purchase::whereDate('purchase_date', $today)->sum('total_amount');
        $todayExpenses = (float) Expense::whereDate('expense_date', $today)->sum('amount');
        $todayProfit = (float) Sale::whereDate('sale_date', $today)->sum('profit_amount');
        $todayWastage = (float) Wastage::whereDate('wastage_date', $today)->sum('cost_amount');

        // Stock value at purchase price; receivables/payables from balances.
        $stockValue = (float) Product::query()
            ->selectRaw('COALESCE(SUM(current_stock * purchase_price), 0) as v')->value('v');
        $receivables = (float) Customer::sum('current_balance');
        $payables = (float) Supplier::sum('current_balance');

        // Weekly sales (last 7 days) for the chart.
        $weekly = collect(range(6, 0))->map(function ($daysAgo) {
            $date = today()->subDays($daysAgo);

            return [
                'label' => $date->format('D'),
                'sales' => (float) Sale::whereDate('sale_date', $date)->sum('total_amount'),
                'purchases' => (float) Purchase::whereDate('purchase_date', $date)->sum('total_amount'),
            ];
        });

        $bestSelling = SaleItem::query()
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->select('products.name', DB::raw('SUM(sale_items.quantity) as qty'))
            ->groupBy('products.name')->orderByDesc('qty')->limit(5)->get();

        $expenseByCategory = Expense::query()
            ->leftJoin('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
            ->select(DB::raw("COALESCE(expense_categories.name, 'Other') as name"), DB::raw('SUM(expenses.amount) as total'))
            ->groupBy('name')->orderByDesc('total')->limit(6)->get();

        return view('dashboard', [
            'shop' => $shop,
            'profileComplete' => trim($shop['shop_phone']) !== '' && trim($shop['shop_address']) !== '',
            'kpis' => [
                'todaySales' => $todaySales,
                'todayPurchases' => $todayPurchases,
                'todayExpenses' => $todayExpenses,
                'grossProfit' => $todayProfit,
                'netProfit' => $todayProfit - $todayExpenses - $todayWastage,
                'stockValue' => $stockValue,
                'receivables' => $receivables,
                'payables' => $payables,
            ],
            'weekly' => $weekly,
            'bestSelling' => $bestSelling,
            'expenseByCategory' => $expenseByCategory,
            'recentSales' => Sale::with('customer')->latest('sale_date')->limit(5)->get(),
            'recentPurchases' => Purchase::with('supplier')->latest('purchase_date')->limit(5)->get(),
            'lowStock' => Product::where('is_active', true)
                ->whereColumn('current_stock', '<=', 'minimum_stock')
                ->orderBy('current_stock')->limit(5)->get(),
            'wastageThisMonth' => (float) Wastage::whereMonth('wastage_date', $today->month)
                ->whereYear('wastage_date', $today->year)->sum('cost_amount'),
            'topCustomers' => Customer::orderByDesc('current_balance')->limit(5)->get(),
        ]);
    }
}
