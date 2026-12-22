<?php

use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseBatch;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DemoDashboardSeeder;
use Database\Seeders\DemoProductSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Artisan;

function purchasesAdmin(string $role = 'Admin'): User
{
    test()->seed(RolePermissionSeeder::class);
    $user = User::factory()->create(['is_active' => true]);
    $user->syncRoles([$role]);

    return $user;
}

function phase4Product(array $attrs = []): Product
{
    return Product::create(array_merge([
        'name' => 'Mango', 'sku' => 'MNG-'.uniqid(), 'unit' => 'crate',
        'unit_conversion_factor' => 10, 'purchase_price' => 3200,
        'selling_price' => 450, 'is_active' => true, 'current_stock' => 0,
    ], $attrs));
}

test('supplier CRUD, opening balance and live search five per page', function () {
    $admin = purchasesAdmin();
    foreach (range(1, 6) as $i) {
        Supplier::create(['name' => "Supplier {$i}", 'phone' => "0300-{$i}", 'is_active' => true]);
    }
    expect($this->actingAs($admin)->get('/admin/suppliers')->assertOk()
        ->viewData('suppliers')->count())->toBe(5);

    $this->actingAs($admin)->post('/admin/suppliers', [
        'name' => 'Mandi Supplier', 'phone' => '0300-999', 'opening_balance' => 5000, 'is_active' => 1,
    ])->assertRedirect(route('admin.suppliers.index'));
    $supplier = Supplier::where('name', 'Mandi Supplier')->first();
    expect((float) $supplier->current_balance)->toBe(5000.0);

    // Opening balance edit shifts current balance by the delta.
    $this->actingAs($admin)->put("/admin/suppliers/{$supplier->id}", [
        'name' => 'Mandi Supplier', 'opening_balance' => 6500, 'is_active' => 1,
    ])->assertRedirect(route('admin.suppliers.index'));
    expect((float) $supplier->fresh()->current_balance)->toBe(6500.0);

    $this->actingAs($admin)->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get('/admin/suppliers?search=mandi')->assertOk()
        ->assertJson(fn ($j) => $j->whereType('html', 'string')->etc());
});

test('purchase math: landed cost into FIFO batch, stock and supplier due', function () {
    $admin = purchasesAdmin();
    $supplier = Supplier::create(['name' => 'Mandi', 'opening_balance' => 1000, 'current_balance' => 1000, 'is_active' => true]);
    $mango = phase4Product(); // crate = 10 kg
    $apple = phase4Product(['name' => 'Apple', 'unit' => 'kg', 'unit_conversion_factor' => 1, 'purchase_price' => 240]);

    // Mango 2 crates @3200 = 6400 (20 kg), Apple 10 kg @240 = 2400. Subtotal 8800.
    // Transport 800 + loading 200 - discount 100 = extra 900. Total 9700. Paid 7000, due 2700.
    $this->actingAs($admin)->post('/admin/purchases', [
        'supplier_id' => $supplier->id,
        'purchase_date' => now()->toDateString(),
        'items' => [
            ['product_id' => $mango->id, 'quantity' => 2, 'unit' => 'crate', 'rate' => 3200],
            ['product_id' => $apple->id, 'quantity' => 10, 'unit' => 'kg', 'rate' => 240],
        ],
        'transport_cost' => 800, 'loading_cost' => 200, 'discount' => 100, 'tax_amount' => 0,
        'paid_amount' => 7000, 'payment_method' => 'cash',
    ])->assertRedirect();

    $purchase = Purchase::first();
    expect($purchase->invoice_no)->toStartWith('PUR-')
        ->and((float) $purchase->subtotal)->toBe(8800.0)
        ->and((float) $purchase->total_amount)->toBe(9700.0)
        ->and((float) $purchase->due_amount)->toBe(2700.0)
        ->and((float) $supplier->fresh()->current_balance)->toBe(3700.0) // 1000 opening + 2700 due
        ->and((float) $mango->fresh()->current_stock)->toBe(20.0)       // base kg
        ->and((float) $apple->fresh()->current_stock)->toBe(10.0);

    // Landed: mango share 900*6400/8800=654.55 -> (6400+654.55)/20 = 352.7275/kg
    $mangoBatch = PurchaseBatch::where('product_id', $mango->id)->first();
    expect((float) $mangoBatch->quantity_remaining)->toBe(20.0)
        ->and((float) $mangoBatch->unit_cost)->toBe(352.7275);
    // Apple share 245.45 -> (2400+245.45)/10 = 264.545
    expect((float) PurchaseBatch::where('product_id', $apple->id)->first()->unit_cost)->toBe(264.545);

    expect(StockMovement::where('type', 'purchase')->count())->toBe(2)
        ->and(Payment::where('type', 'supplier_payment')->where('amount', 7000)->exists())->toBeTrue();

    // Detail + print load.
    $this->actingAs($admin)->get("/admin/purchases/{$purchase->id}")->assertOk()->assertSee($purchase->invoice_no);
    $this->actingAs($admin)->get("/admin/purchases/{$purchase->id}/print")->assertOk()->assertSee('Purchase Invoice');
});

test('purchase rejects overpaid total and wrong unit', function () {
    $admin = purchasesAdmin();
    $supplier = Supplier::create(['name' => 'Mandi', 'is_active' => true]);
    $mango = phase4Product();

    $this->actingAs($admin)->post('/admin/purchases', [
        'supplier_id' => $supplier->id, 'purchase_date' => now()->toDateString(),
        'items' => [['product_id' => $mango->id, 'quantity' => 1, 'unit' => 'crate', 'rate' => 1000]],
        'paid_amount' => 2000, 'payment_method' => 'cash',
    ])->assertSessionHasErrors('paid_amount');
    expect(Purchase::count())->toBe(0);

    $this->actingAs($admin)->post('/admin/purchases', [
        'supplier_id' => $supplier->id, 'purchase_date' => now()->toDateString(),
        'items' => [['product_id' => $mango->id, 'quantity' => 1, 'unit' => 'dozen', 'rate' => 1000]],
        'paid_amount' => 0, 'payment_method' => 'credit',
    ])->assertSessionHasErrors('items');
    expect(Purchase::count())->toBe(0);
});

test('supplier payment reduces balance and overpayment is blocked', function () {
    $admin = purchasesAdmin();
    $supplier = Supplier::create(['name' => 'Mandi', 'opening_balance' => 3000, 'current_balance' => 3000, 'is_active' => true]);

    $this->actingAs($admin)->post("/admin/suppliers/{$supplier->id}/payments", [
        'amount' => 4000, 'payment_date' => now()->toDateString(), 'method' => 'cash',
    ])->assertSessionHas('error');
    expect((float) $supplier->fresh()->current_balance)->toBe(3000.0)
        ->and(Payment::count())->toBe(0);

    $this->actingAs($admin)->post("/admin/suppliers/{$supplier->id}/payments", [
        'amount' => 3000, 'payment_date' => now()->toDateString(), 'method' => 'jazzcash',
    ])->assertSessionHas('success');
    expect((float) $supplier->fresh()->current_balance)->toBe(0.0);
});

test('purchase return reverses batch, stock and balance; sold stock blocked', function () {
    $admin = purchasesAdmin();
    $supplier = Supplier::create(['name' => 'Mandi', 'is_active' => true]);
    $apple = phase4Product(['name' => 'Apple', 'unit' => 'kg', 'unit_conversion_factor' => 1]);

    $this->actingAs($admin)->post('/admin/purchases', [
        'supplier_id' => $supplier->id, 'purchase_date' => now()->toDateString(),
        'items' => [['product_id' => $apple->id, 'quantity' => 10, 'unit' => 'kg', 'rate' => 200]],
        'transport_cost' => 100, 'paid_amount' => 0, 'payment_method' => 'credit',
    ])->assertRedirect();
    // Total 2100 due, landed 210/kg.
    $purchase = Purchase::first();
    $item = $purchase->items->first();
    expect((float) $supplier->fresh()->current_balance)->toBe(2100.0);

    // Return 4 kg -> value 840, stock 6, balance 1260, due 1260.
    $this->actingAs($admin)->post("/admin/purchases/{$purchase->id}/returns", [
        'returns' => [['item_id' => $item->id, 'quantity' => 4]], 'reason' => 'Damaged',
    ])->assertSessionHas('success');
    expect((float) $apple->fresh()->current_stock)->toBe(6.0)
        ->and((float) PurchaseBatch::first()->quantity_remaining)->toBe(6.0)
        ->and((float) $supplier->fresh()->current_balance)->toBe(1260.0)
        ->and((float) $purchase->fresh()->due_amount)->toBe(1260.0)
        ->and($purchase->fresh()->status)->toBe('partial_return')
        ->and(StockMovement::where('type', 'purchase_return')->exists())->toBeTrue();

    // Simulate sale of remaining stock, then return must block.
    PurchaseBatch::query()->update(['quantity_remaining' => 1]);
    $this->actingAs($admin)->post("/admin/purchases/{$purchase->id}/returns", [
        'returns' => [['item_id' => $item->id, 'quantity' => 3]],
    ])->assertSessionHas('error');
    expect((float) $supplier->fresh()->current_balance)->toBe(1260.0);

    // Return more than purchased also blocks.
    $this->actingAs($admin)->post("/admin/purchases/{$purchase->id}/returns", [
        'returns' => [['item_id' => $item->id, 'quantity' => 7]],
    ])->assertSessionHas('error');
});

test('cashier cannot create purchases or suppliers', function () {
    $cashier = purchasesAdmin('Cashier');
    $this->actingAs($cashier)->get('/admin/purchases/create')->assertForbidden();
    $this->actingAs($cashier)->post('/admin/suppliers', ['name' => 'X'])->assertForbidden();
});

test('demo seeders together create no duplicate fruits', function () {
    $this->seed(DemoDashboardSeeder::class);
    $this->seed(DemoProductSeeder::class);
    $this->seed(DemoProductSeeder::class);

    $names = Product::pluck('name')->map(fn ($n) => strtolower($n));
    expect($names->count())->toBe($names->unique()->count())
        ->and(Product::where('name', 'Apple')->count())->toBe(1)
        ->and(Product::where('name', 'Watermelon')->count())->toBe(1);
});

test('cleanup command lists duplicates dry-run and deletes only with force', function () {
    $keep = phase4Product(['name' => 'Apple', 'sku' => 'DEMO-APPLE', 'unit' => 'kg', 'unit_conversion_factor' => 1, 'current_stock' => 18]);
    $dupe = phase4Product(['name' => 'Apple', 'sku' => 'FRUIT-APPLE', 'unit' => 'kg', 'unit_conversion_factor' => 1]);
    $real = phase4Product(['name' => 'Apple Premium', 'sku' => 'REAL-1', 'unit' => 'kg', 'unit_conversion_factor' => 1]);

    Artisan::call('demo:cleanup-duplicates');
    expect(Product::find($dupe->id))->not->toBeNull(); // dry run deletes nothing

    Artisan::call('demo:cleanup-duplicates', ['--force' => true]);
    expect(Product::find($dupe->id))->toBeNull()
        ->and(Product::find($keep->id))->not->toBeNull()
        ->and(Product::find($real->id))->not->toBeNull();
});

test('purchase form, suppliers and purchases pages load', function () {
    $admin = purchasesAdmin();
    phase4Product();
    Supplier::create(['name' => 'Mandi', 'is_active' => true]);
    $this->actingAs($admin)->get('/admin/purchases/create')->assertOk()->assertSee('New Purchase');
    $this->actingAs($admin)->get('/admin/suppliers')->assertOk()->assertSee('Mandi');
    $this->actingAs($admin)->get('/admin/purchases')->assertOk()->assertSee('Purchases');
});
