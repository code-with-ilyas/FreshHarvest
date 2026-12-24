<?php

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\PurchaseBatch;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

function posUser(string $role = 'Cashier'): User
{
    test()->seed(RolePermissionSeeder::class);
    $user = User::factory()->create(['is_active' => true]);
    $user->syncRoles([$role]);

    return $user;
}

function posProduct(array $attrs = []): Product
{
    return Product::create(array_merge([
        'name' => 'Mango', 'sku' => 'MNG-'.uniqid(), 'barcode' => '890'.random_int(100000, 999999),
        'unit' => 'kg', 'unit_conversion_factor' => 1, 'purchase_price' => 300,
        'selling_price' => 500, 'retail_price' => 500, 'wholesale_price' => 420,
        'is_active' => true, 'current_stock' => 0, 'minimum_stock' => 2,
    ], $attrs));
}

function posBatch(Product $p, float $qty, float $cost, int $ageDays): PurchaseBatch
{
    return PurchaseBatch::create([
        'product_id' => $p->id, 'batch_no' => 'B-'.uniqid(),
        'purchase_date' => now()->subDays($ageDays)->toDateString(),
        'quantity_in' => $qty, 'quantity_remaining' => $qty, 'unit_cost' => $cost,
    ]);
}

test('pos page loads for cashier and barcode lookup works', function () {
    $cashier = posUser();
    $mango = posProduct(['current_stock' => 10, 'barcode' => '890123456']);
    posBatch($mango, 10, 300, 2);

    $this->actingAs($cashier)->get('/admin/pos')->assertOk()
        ->assertSee('Complete')->assertSee('Thermal Print')->assertSee('A4 Print')->assertDontSee('Sale Completed')->assertSee('Mango');
    $this->actingAs($cashier)->getJson('/admin/pos/barcode/890123456')->assertOk()
        ->assertJsonPath('product.name', 'Mango')
        ->assertJsonPath('product.retail_rate', 500);
    $this->actingAs($cashier)->getJson('/admin/pos/barcode/nope')->assertNotFound();
});

test('decimal kg sale consumes FIFO batches with exact COGS and profit', function () {
    $cashier = posUser();
    $mango = posProduct(['current_stock' => 3]);
    $old = posBatch($mango, 1, 300, 5);
    $new = posBatch($mango, 2, 320, 1);

    // 1.750 KG @ retail 500 = 875; COGS = 1x300 + 0.75x320 = 540; profit 335.
    $this->actingAs($cashier)->postJson('/admin/pos/sales', [
        'price_type' => 'retail',
        'items' => [['product_id' => $mango->id, 'quantity' => 1.75]],
        'payments' => [['method' => 'cash', 'amount' => 1000]],
    ])->assertCreated()
        ->assertJsonPath('sale.total_amount', 875)
        ->assertJsonPath('sale.paid_amount', 875)
        ->assertJsonPath('sale.change_amount', 125)
        ->assertJsonPath('sale.profit_amount', 335);

    expect((float) $mango->fresh()->current_stock)->toBe(1.25)
        ->and((float) $old->fresh()->quantity_remaining)->toBe(0.0)
        ->and((float) $new->fresh()->quantity_remaining)->toBe(1.25)
        ->and(Sale::first()->items)->toHaveCount(2)
        ->and(StockMovement::where('type', 'sale')->count())->toBe(2)
        ->and(Payment::where('type', 'customer_receipt')->sum('amount'))->toEqual(875);
});

test('sale without stock entry succeeds and stock never goes negative', function () {
    $cashier = posUser();
    $mango = posProduct(['current_stock' => 0]);

    // Dry Fruit Shop: stock entry nahi hoti, zero stock par bhi sale ho jati hai.
    $this->actingAs($cashier)->postJson('/admin/pos/sales', [
        'price_type' => 'retail',
        'items' => [['product_id' => $mango->id, 'quantity' => 2.5]],
        'payments' => [['method' => 'cash', 'amount' => 2000]],
    ])->assertCreated()->assertJsonPath('sale.total_amount', 1250);

    expect((float) $mango->fresh()->current_stock)->toBe(0.0)
        ->and(Sale::count())->toBe(1);
});

test('split payment, discount and credit balance are recorded', function () {
    $cashier = posUser();
    $mango = posProduct(['current_stock' => 10]);
    posBatch($mango, 10, 300, 1);
    $customer = Customer::create(['name' => 'Ali', 'phone' => '0300', 'current_balance' => 200, 'is_active' => true]);

    // 2 KG wholesale 420 = 840 - 40 discount = 800. Paid 300 cash + 200 jazzcash, due 300.
    $this->actingAs($cashier)->postJson('/admin/pos/sales', [
        'customer_id' => $customer->id,
        'price_type' => 'wholesale',
        'discount' => 40,
        'items' => [['product_id' => $mango->id, 'quantity' => 2]],
        'payments' => [
            ['method' => 'cash', 'amount' => 300],
            ['method' => 'jazzcash', 'amount' => 200],
        ],
    ])->assertCreated()
        ->assertJsonPath('sale.total_amount', 800)
        ->assertJsonPath('sale.paid_amount', 500)
        ->assertJsonPath('sale.due_amount', 300)
        ->assertJsonPath('sale.profit_amount', 200); // 800 - 2x300 COGS

    expect((float) $customer->fresh()->current_balance)->toBe(500.0)
        ->and(Sale::first()->payment_method)->toBe('split')
        ->and(Payment::where('type', 'customer_receipt')->count())->toBe(2);

    // Walk-in credit is blocked.
    $this->actingAs($cashier)->postJson('/admin/pos/sales', [
        'price_type' => 'retail',
        'items' => [['product_id' => $mango->id, 'quantity' => 1]],
        'payments' => [['method' => 'cash', 'amount' => 100]],
    ])->assertUnprocessable();
});

test('quick customer add and sale return restocks batch and reduces due', function () {
    $admin = posUser('Admin');
    $mango = posProduct(['current_stock' => 5]);
    $batch = posBatch($mango, 5, 300, 1);

    $this->actingAs($admin)->postJson('/admin/pos/customers', [
        'name' => 'Bilal', 'phone' => '0321', 'opening_balance' => 100,
    ])->assertCreated()->assertJsonPath('customer.name', 'Bilal');
    $customer = Customer::where('name', 'Bilal')->first();

    $this->actingAs($admin)->postJson('/admin/pos/sales', [
        'customer_id' => $customer->id, 'price_type' => 'retail',
        'items' => [['product_id' => $mango->id, 'quantity' => 2]],
        'payments' => [['method' => 'cash', 'amount' => 400]],
    ])->assertCreated();
    $sale = Sale::first(); // total 1000, due 600, balance 700
    expect((float) $customer->fresh()->current_balance)->toBe(700.0);

    // Return 0.5 KG = Rs 250, due 600 -> 350, balance 700 -> 450.
    $item = $sale->items->first();
    $this->actingAs($admin)->post("/admin/sales/{$sale->id}/returns", [
        'items' => [['sale_item_id' => $item->id, 'quantity' => 0.5]],
        'refund_method' => 'cash',
    ])->assertRedirect()->assertSessionHas('success');

    expect((float) $mango->fresh()->current_stock)->toBe(3.5)
        ->and((float) $batch->fresh()->quantity_remaining)->toBe(3.5)
        ->and((float) $sale->fresh()->due_amount)->toBe(350.0)
        ->and((float) $customer->fresh()->current_balance)->toBe(450.0)
        ->and($sale->fresh()->status)->toBe('partial_return');

    $this->actingAs($admin)->get('/admin/sales')->assertOk()->assertSee($sale->invoice_no);
    $this->actingAs($admin)->get("/admin/sales/{$sale->id}")->assertOk()->assertSee('Sale Return');
    $this->actingAs($admin)->get("/admin/sales/{$sale->id}/print")->assertOk()->assertSee($sale->invoice_no);
    $this->actingAs($admin)->get("/admin/sales/{$sale->id}/print?format=a4")->assertOk()->assertSee('Grand Total');
});

test('stock manager cannot sell without sales permission', function () {
    $stockManager = posUser('Stock Manager');
    $mango = posProduct(['current_stock' => 5]);
    posBatch($mango, 5, 300, 1);

    $this->actingAs($stockManager)->get('/admin/pos')->assertForbidden();
    $this->actingAs($stockManager)->postJson('/admin/pos/sales', [
        'price_type' => 'retail',
        'items' => [['product_id' => $mango->id, 'quantity' => 1]],
        'payments' => [['method' => 'cash', 'amount' => 500]],
    ])->assertForbidden();
});
