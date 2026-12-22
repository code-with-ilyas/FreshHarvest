<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseBatch;
use App\Models\Sale;
use App\Models\Supplier;
use Illuminate\Support\Facades\Schema;

test('phase 1 tables exist', function () {
    foreach (['categories', 'products', 'suppliers', 'customers', 'purchases', 'purchase_items',
        'purchase_batches', 'sales', 'sale_items', 'expense_categories', 'expenses',
        'stock_movements', 'wastages', 'payments', 'employees', 'attendances',
        'salary_payments', 'settings', 'activity_logs'] as $table) {
        expect(Schema::hasTable($table))->toBeTrue("missing table {$table}");
    }
});

test('fractional kilogram quantities and decimal money stay exact', function () {
    $category = Category::create(['name' => 'Citrus', 'slug' => 'citrus']);
    $product = Product::create([
        'category_id' => $category->id, 'name' => 'Orange', 'unit' => 'kg',
        'purchase_price' => 180.50, 'selling_price' => 250.00,
        'current_stock' => 12.750, 'minimum_stock' => 5,
    ]);

    expect($product->fresh()->current_stock)->toBe('12.750')
        ->and($product->category->name)->toBe('Citrus')
        ->and($category->products)->toHaveCount(1);
});

test('purchase batch and sale relationships work', function () {
    $supplier = Supplier::create(['name' => 'Punjab Fruits']);
    $customer = Customer::create(['name' => 'Hotel Pearl']);
    $product = Product::create(['name' => 'Mango', 'unit' => 'kg', 'current_stock' => 100]);
    $purchase = Purchase::create([
        'supplier_id' => $supplier->id, 'invoice_no' => 'PUR-1',
        'purchase_date' => today(), 'total_amount' => 20000,
    ]);
    $item = $purchase->items()->create(['product_id' => $product->id, 'quantity' => 100, 'rate' => 200, 'total' => 20000]);
    $batch = PurchaseBatch::create([
        'product_id' => $product->id, 'purchase_item_id' => $item->id, 'supplier_id' => $supplier->id,
        'purchase_date' => today(), 'quantity_in' => 100, 'quantity_remaining' => 100, 'unit_cost' => 205.5,
    ]);
    $sale = Sale::create([
        'customer_id' => $customer->id, 'invoice_no' => 'INV-1', 'sale_date' => now(), 'total_amount' => 750,
    ]);
    $sale->items()->create([
        'product_id' => $product->id, 'purchase_batch_id' => $batch->id,
        'quantity' => 2.5, 'rate' => 300, 'cost_rate' => 205.5, 'total' => 750, 'profit' => 236.25,
    ]);

    expect($purchase->items)->toHaveCount(1)
        ->and($sale->items->first()->batch->id)->toBe($batch->id)
        ->and($supplier->purchases)->toHaveCount(1)
        ->and($customer->sales)->toHaveCount(1);
});
