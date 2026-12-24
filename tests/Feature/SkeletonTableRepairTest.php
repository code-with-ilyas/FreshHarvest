<?php

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Wastage;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Regression: user database held bare skeleton tables (id + timestamps
 * from `make:model -m`) before FreshHarvest was pulled, so create-table
 * migrations were skipped and login died on
 * "Unknown column 'total_amount' in 'sales'".
 */
test('repair migration adds missing columns to bare skeleton tables and dashboard loads', function () {
    $bare = ['categories', 'products', 'suppliers', 'customers', 'purchases',
        'purchase_items', 'sales', 'sale_items', 'expenses', 'stock_movements',
        'wastages', 'payments'];

    Schema::disableForeignKeyConstraints();
    foreach ($bare as $table) {
        Schema::dropIfExists($table);
        Schema::create($table, function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->timestamps();
        });
    }
    Schema::enableForeignKeyConstraints();

    $repair = require database_path('migrations/2026_12_22_200001_repair_skeleton_tables_add_missing_columns.php');
    $repair->up();

    foreach (['total_amount', 'profit_amount', 'sale_date', 'deleted_at'] as $column) {
        expect(Schema::hasColumn('sales', $column))->toBeTrue("sales.{$column}");
    }
    foreach (['total_amount', 'purchase_date', 'supplier_id'] as $column) {
        expect(Schema::hasColumn('purchases', $column))->toBeTrue("purchases.{$column}");
    }
    expect(Schema::hasColumn('expenses', 'amount'))->toBeTrue()
        ->and(Schema::hasColumn('wastages', 'cost_amount'))->toBeTrue()
        ->and(Schema::hasColumn('products', 'current_stock'))->toBeTrue()
        ->and(Schema::hasColumn('customers', 'current_balance'))->toBeTrue()
        ->and(Schema::hasColumn('suppliers', 'current_balance'))->toBeTrue()
        ->and(Schema::hasColumn('payments', 'amount'))->toBeTrue();

    // Real rows in every repaired table, then dashboard + home must load.
    test()->seed(RolePermissionSeeder::class);
    $admin = User::factory()->create(['is_active' => true]);
    $admin->syncRoles(['Admin']);

    $product = Product::create(['name' => 'Mango', 'unit' => 'kg', 'purchase_price' => 300, 'current_stock' => 5, 'minimum_stock' => 10]);
    $customer = Customer::create(['name' => 'Cafe', 'current_balance' => 1500]);
    $supplier = Supplier::create(['name' => 'Bagh Supplier', 'current_balance' => 4000]);
    Purchase::create(['supplier_id' => $supplier->id, 'invoice_no' => 'PUR-1', 'purchase_date' => today(), 'total_amount' => 6000]);
    Sale::create(['customer_id' => $customer->id, 'invoice_no' => 'INV-1', 'sale_date' => now(), 'total_amount' => 2500, 'profit_amount' => 800]);
    Expense::create(['title' => 'Transport', 'amount' => 200, 'expense_date' => today()]);
    Wastage::create(['product_id' => $product->id, 'quantity' => 0.5, 'reason' => 'rotten', 'cost_amount' => 150, 'wastage_date' => today()]);
    Payment::create(['customer_id' => $customer->id, 'type' => 'customer_receipt', 'amount' => 1000, 'payment_date' => today()]);

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertSee('Rs 2,500.00')   // today's sales
        ->assertDontSee('Rs 6,000.00') // purchases dashboard par nahi
        ->assertSee('Rs 450.00');    // net profit 800 - 200 - 150

    $this->get('/')->assertOk();
});

test('repair migration is a no-op on a fresh database', function () {
    $repair = require database_path('migrations/2026_12_22_200001_repair_skeleton_tables_add_missing_columns.php');
    $repair->up();
    $repair->up();

    expect(Schema::hasColumn('sales', 'total_amount'))->toBeTrue();
});
