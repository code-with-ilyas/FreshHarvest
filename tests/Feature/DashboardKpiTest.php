<?php

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\PurchaseBatch;
use App\Models\SaleItem;
use App\Models\Wastage;
use Database\Seeders\DemoDashboardSeeder;


test('dashboard kpis come from real records', function () {
    test()->seed(RolePermissionSeeder::class);
    $admin = User::factory()->create(['is_active' => true]);
    $admin->syncRoles(['Admin']);

    Product::create(['name' => 'Apple', 'unit' => 'kg', 'purchase_price' => 200, 'current_stock' => 10, 'minimum_stock' => 20]);
    Customer::create(['name' => 'Cafe', 'current_balance' => 5000]);
    Supplier::create(['name' => 'Supplier', 'current_balance' => 8000]);
    Sale::create(['invoice_no' => 'INV-9', 'sale_date' => now(), 'total_amount' => 3000, 'profit_amount' => 900]);
    Expense::create(['title' => 'Rent', 'amount' => 400, 'expense_date' => today()]);

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertSee('Rs 3,000.00')   // today's sales
        ->assertSee('Rs 500.00')     // net profit 900 - 400
        ->assertSee('Rs 2,000.00')   // stock value 10 x 200
        ->assertSee('Rs 5,000.00')   // receivables
        ->assertSee('Rs 8,000.00')   // payables
        ->assertSee('Apple');        // low stock alert
});

function dashboardAdmin(): User
{
    test()->seed(RolePermissionSeeder::class);
    $admin = User::factory()->create(['is_active' => true]);
    $admin->syncRoles(['Admin']);

    return $admin;
}

test('phase 2 dashboard calculates every kpi chart and section from real records', function () {
    $admin = dashboardAdmin();

    $apple = Product::create([
        'name' => 'Apple', 'unit' => 'kg', 'purchase_price' => 200,
        'selling_price' => 400, 'current_stock' => 10, 'minimum_stock' => 20,
    ]);
    PurchaseBatch::create([
        'product_id' => $apple->id,
        'batch_no' => 'B-OLD',
        'purchase_date' => today()->subDays(6),
        'expiry_date' => today()->addDay(),
        'quantity_in' => 20,
        'quantity_remaining' => 4,
        'unit_cost' => 300,
    ]);

    $customer = Customer::create(['name' => 'Cafe Customer', 'current_balance' => 5000]);
    Customer::create(['name' => 'Advance Customer', 'current_balance' => -1000]);
    $supplier = Supplier::create(['name' => 'Mandi Supplier', 'current_balance' => 8000]);
    Supplier::create(['name' => 'Advance Supplier', 'current_balance' => -2000]);

    $sale = Sale::create([
        'customer_id' => $customer->id,
        'invoice_no' => 'INV-P2',
        'sale_date' => now(),
        'total_amount' => 3000,
        'paid_amount' => 2000,
        'due_amount' => 1000,
        'profit_amount' => 900,
    ]);
    SaleItem::create([
        'sale_id' => $sale->id,
        'product_id' => $apple->id,
        'quantity' => 2.5,
        'rate' => 400,
        'cost_rate' => 280,
        'total' => 1000,
        'profit' => 300,
    ]);
    Purchase::create([
        'supplier_id' => $supplier->id,
        'invoice_no' => 'PUR-P2',
        'purchase_date' => today(),
        'total_amount' => 6000,
        'paid_amount' => 4000,
        'due_amount' => 2000,
    ]);

    $rent = ExpenseCategory::create(['name' => 'Shop Rent']);
    Expense::create([
        'expense_category_id' => $rent->id,
        'title' => 'Rent',
        'amount' => 400,
        'expense_date' => today(),
    ]);
    Wastage::create([
        'product_id' => $apple->id,
        'quantity' => 0.5,
        'reason' => 'rotten',
        'cost_amount' => 100,
        'wastage_date' => today(),
    ]);
    Payment::create([
        'customer_id' => $customer->id,
        'type' => 'customer_receipt',
        'amount' => 700,
        'payment_date' => today(),
        'method' => 'jazzcash',
    ]);

    $response = $this->actingAs($admin)->get('/dashboard');

    $response->assertOk()
        ->assertSee('Rs 3,000.00')  // today's sales
        ->assertSee('Rs 6,000.00')  // today's purchases
        ->assertSee('Rs 900.00')    // gross profit
        ->assertSee('Rs 400.00')    // net: 900 - 400 expense - 100 wastage
        ->assertSee('Rs 1,200.00')  // batch stock value: 4 x 300 landed cost
        ->assertSee('Rs 5,000.00')  // receivables ignore advance balance
        ->assertSee('Rs 8,000.00')  // payables ignore advance balance
        ->assertSee('Weekly Sales Overview')
        ->assertSee('Monthly Revenue')
        ->assertSee('Profit &amp; Loss Analysis', false)
        ->assertSee('Best Selling Fruits')
        ->assertSee('Purchase vs Sales')
        ->assertSee('Expense Categories')
        ->assertSee('Low Stock Alerts')
        ->assertSee('Expiring / Aging Stock Alerts')
        ->assertSee('B-OLD')
        ->assertSee('Recent Payments')
        ->assertSee('Wastage Summary')
        ->assertSee('Rotten')
        ->assertSee('Top Customers')
        ->assertSee('Top Selling Products')
        ->assertSee('2.5 kg sold');

    $charts = $response->viewData('charts');
    expect(collect($charts['weeklySales'])->last()['sales'])->toBe(3000.0)
        ->and(collect($charts['monthlyRevenue'])->last()['revenue'])->toBe(3000.0)
        ->and(collect($charts['purchaseVsSales'])->last()['purchases'])->toBe(6000.0)
        ->and(collect($charts['profitLoss'])->last()['grossProfit'])->toBe(900.0)
        ->and(collect($charts['profitLoss'])->last()['expenses'])->toBe(500.0)
        ->and(collect($charts['profitLoss'])->last()['netProfit'])->toBe(400.0)
        ->and($charts['bestSelling'][0]['qty'])->toBe(2.5)
        ->and($charts['expenseCategories'][0])->toBe(['name' => 'Shop Rent', 'total' => 400.0]);
});

test('dashboard alert cards stay hidden when stock is healthy', function () {
    $admin = dashboardAdmin();
    $orange = Product::create([
        'name' => 'Orange', 'unit' => 'kg', 'purchase_price' => 160,
        'current_stock' => 50, 'minimum_stock' => 10,
    ]);
    PurchaseBatch::create([
        'product_id' => $orange->id,
        'purchase_date' => today(),
        'expiry_date' => today()->addDays(7),
        'quantity_in' => 50,
        'quantity_remaining' => 50,
        'unit_cost' => 160,
    ]);

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertDontSee('Low Stock Alerts')
        ->assertDontSee('Expiring / Aging Stock Alerts')
        ->assertSee('No sales recorded yet.')
        ->assertSee('No payments recorded yet.');
});

test('dashboard requires dashboard view permission', function () {
    test()->seed(RolePermissionSeeder::class);
    $user = User::factory()->create(['is_active' => true]);

    $this->actingAs($user)->get('/dashboard')->assertForbidden();
});

test('demo dashboard seeder is idempotent and fills real dashboard records', function () {
    $admin = dashboardAdmin();

    test()->seed(DemoDashboardSeeder::class);
    $counts = [
        Product::count(), Sale::count(), Purchase::count(), PurchaseBatch::count(),
        Expense::count(), Wastage::count(), Payment::count(),
    ];

    test()->seed(DemoDashboardSeeder::class);

    expect([Product::count(), Sale::count(), Purchase::count(), PurchaseBatch::count(), Expense::count(), Wastage::count(), Payment::count()])
        ->toBe($counts)
        ->and(Sale::whereDate('sale_date', today())->exists())->toBeTrue()
        ->and(Purchase::whereDate('purchase_date', today())->exists())->toBeTrue();

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertSee('Demo Cafe Customer')
        ->assertSee('Low Stock Alerts')
        ->assertSee('Expiring / Aging Stock Alerts');
});
