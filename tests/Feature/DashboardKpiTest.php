<?php

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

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
