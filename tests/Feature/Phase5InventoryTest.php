<?php

use App\Models\Product;
use App\Models\PurchaseBatch;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Wastage;
use Database\Seeders\RolePermissionSeeder;

function inventoryAdmin(string $role = 'Admin'): User
{
    test()->seed(RolePermissionSeeder::class);
    $user = User::factory()->create(['is_active' => true]);
    $user->syncRoles([$role]);

    return $user;
}

function phase5Product(array $attrs = []): Product
{
    return Product::create(array_merge([
        'name' => 'Apple', 'sku' => 'APL-'.uniqid(), 'unit' => 'kg',
        'unit_conversion_factor' => 1, 'purchase_price' => 240,
        'selling_price' => 360, 'is_active' => true, 'current_stock' => 0,
        'minimum_stock' => 5,
    ], $attrs));
}

function phase5Batch(Product $product, float $remaining, float $unitCost, int $ageDays, ?string $batchNo = null): PurchaseBatch
{
    return PurchaseBatch::create([
        'product_id' => $product->id,
        'batch_no' => $batchNo ?? 'B-'.uniqid(),
        'purchase_date' => now()->subDays($ageDays)->toDateString(),
        'quantity_in' => $remaining,
        'quantity_remaining' => $remaining,
        'unit_cost' => $unitCost,
    ]);
}

test('inventory pages load with stock value, batches, movements and alerts', function () {
    $admin = inventoryAdmin();
    $apple = phase5Product(['current_stock' => 3]); // below minimum 5
    phase5Batch($apple, 3, 250, 7, 'OLD-BATCH');   // aging
    phase5Batch($apple, 0, 240, 1, 'EMPTY-BATCH');

    $this->actingAs($admin)->get('/admin/inventory')->assertOk()
        ->assertSee('Current Stock')->assertSee('Low Stock Alerts')
        ->assertSee('Aging / Expiring Stock')->assertSee('Rs 750.00');
    $this->actingAs($admin)->get('/admin/inventory/batches')->assertOk()
        ->assertSee('OLD-BATCH')->assertSee('7 days');
    $this->actingAs($admin)->get('/admin/inventory/movements')->assertOk()
        ->assertSee('Stock Movements');
    $this->actingAs($admin)->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get('/admin/inventory?search=app')->assertOk()
        ->assertJson(fn ($j) => $j->whereType('html', 'string')->etc());
});

test('stock adjustment in creates batch and out consumes FIFO oldest first', function () {
    $admin = inventoryAdmin();
    $apple = phase5Product(['current_stock' => 15]);
    $old = phase5Batch($apple, 10, 200, 6, 'OLD');
    $new = phase5Batch($apple, 5, 300, 1, 'NEW');

    // Out 12 kg: 10 from OLD @200 + 2 from NEW @300.
    $this->actingAs($admin)->post('/admin/inventory/adjust', [
        'product_id' => $apple->id, 'direction' => 'out', 'quantity' => 12,
        'reason' => 'Damaged in transit',
    ])->assertRedirect(route('admin.inventory.ledger', $apple));

    expect((float) $apple->fresh()->current_stock)->toBe(3.0)
        ->and((float) $old->fresh()->quantity_remaining)->toBe(0.0)
        ->and((float) $new->fresh()->quantity_remaining)->toBe(3.0)
        ->and(StockMovement::where('type', 'adjustment')->count())->toBe(2)
        ->and((float) StockMovement::latest('id')->first()->balance_after)->toBe(3.0);

    // In 4.5 kg with no batch: new adjustment batch at purchase cost.
    $this->actingAs($admin)->post('/admin/inventory/adjust', [
        'product_id' => $apple->id, 'direction' => 'in', 'quantity' => 4.5,
        'reason' => 'Found extra stock',
    ])->assertSessionHas('success');
    expect((float) $apple->fresh()->current_stock)->toBe(7.5)
        ->and(PurchaseBatch::where('batch_no', 'like', 'ADJ-%')->where('quantity_remaining', 4.5)->exists())->toBeTrue();
});

test('adjustment and wastage beyond available stock or batch are blocked', function () {
    $admin = inventoryAdmin();
    $apple = phase5Product(['current_stock' => 5]);
    $batch = phase5Batch($apple, 5, 200, 2, 'ONLY');

    $this->actingAs($admin)->post('/admin/inventory/adjust', [
        'product_id' => $apple->id, 'direction' => 'out', 'quantity' => 6, 'reason' => 'Too much',
    ])->assertSessionHasErrors('quantity');

    $this->actingAs($admin)->post('/admin/wastage', [
        'product_id' => $apple->id, 'quantity' => 5.001, 'reason' => 'rotten',
        'wastage_date' => now()->toDateString(),
    ])->assertSessionHasErrors('quantity');

    // Batch-specific block: batch has 5, ask 5 from a smaller second product batch scenario.
    $mango = phase5Product(['name' => 'Mango', 'current_stock' => 10]);
    $small = phase5Batch($mango, 2, 300, 1, 'SMALL');
    phase5Batch($mango, 8, 320, 0, 'BIG');
    $this->actingAs($admin)->post('/admin/wastage', [
        'product_id' => $mango->id, 'quantity' => 3, 'reason' => 'damaged',
        'purchase_batch_id' => $small->id, 'wastage_date' => now()->toDateString(),
    ])->assertSessionHasErrors('quantity');

    expect((float) $apple->fresh()->current_stock)->toBe(5.0)
        ->and((float) $batch->fresh()->quantity_remaining)->toBe(5.0)
        ->and(Wastage::count())->toBe(0);
});

test('physical counting adjusts variance both ways and records zero variance', function () {
    $admin = inventoryAdmin();
    $apple = phase5Product(['current_stock' => 20]);
    phase5Batch($apple, 20, 200, 3, 'COUNT-BATCH');

    // Counted 17.5: variance -2.5 FIFO out.
    $this->actingAs($admin)->post('/admin/inventory/count', [
        'product_id' => $apple->id, 'counted_quantity' => 17.5, 'reason' => 'Weekly count',
    ])->assertSessionHas('success');
    expect((float) $apple->fresh()->current_stock)->toBe(17.5)
        ->and((float) PurchaseBatch::first()->quantity_remaining)->toBe(17.5)
        ->and(StockMovement::where('type', 'stock_count')->where('quantity', -2.5)->exists())->toBeTrue();

    // Counted 19: variance +1.5 into a new batch.
    $this->actingAs($admin)->post('/admin/inventory/count', [
        'product_id' => $apple->id, 'counted_quantity' => 19,
    ])->assertSessionHas('success');
    expect((float) $apple->fresh()->current_stock)->toBe(19.0);

    // Exact count: audit movement with zero quantity, stock unchanged.
    $this->actingAs($admin)->post('/admin/inventory/count', [
        'product_id' => $apple->id, 'counted_quantity' => 19,
    ])->assertSessionHas('success');
    expect((float) $apple->fresh()->current_stock)->toBe(19.0)
        ->and(StockMovement::where('type', 'stock_count')->where('quantity', 0)->exists())->toBeTrue();
});

test('wastage consumes FIFO, costs at landed batch cost, reduces stock once', function () {
    $admin = inventoryAdmin();
    $apple = phase5Product(['current_stock' => 15]);
    $old = phase5Batch($apple, 10, 200, 6, 'OLD');
    $new = phase5Batch($apple, 5, 300, 1, 'NEW');

    // Waste 12 kg rotten: 10 @200 + 2 @300 = Rs 2,600.
    $this->actingAs($admin)->post('/admin/wastage', [
        'product_id' => $apple->id, 'quantity' => 12, 'reason' => 'rotten',
        'wastage_date' => now()->toDateString(), 'notes' => 'Heat damage',
    ])->assertRedirect(route('admin.wastage.index'))->assertSessionHas('success');

    expect((float) $apple->fresh()->current_stock)->toBe(3.0)
        ->and((float) $old->fresh()->quantity_remaining)->toBe(0.0)
        ->and((float) $new->fresh()->quantity_remaining)->toBe(3.0)
        ->and(Wastage::count())->toBe(2) // one record per batch, exact batch reference
        ->and((float) Wastage::sum('cost_amount'))->toBe(2600.0)
        ->and((float) Wastage::sum('quantity'))->toBe(12.0)
        ->and(StockMovement::where('type', 'wastage')->count())->toBe(2)
        ->and((float) StockMovement::where('type', 'wastage')->sum('quantity'))->toBe(-12.0);

    // Dashboard counts today's wastage once in net profit (no sales/expenses).
    $this->actingAs($admin)->get('/dashboard')->assertOk()
        ->assertViewHas('kpis', fn ($kpis) => $kpis['netProfit'] === -2600.0);

    $this->actingAs($admin)->get('/admin/wastage')->assertOk()
        ->assertSee('Wastage Records')->assertSee('Rotten');
    $this->actingAs($admin)->get('/admin/wastage/create')->assertOk()->assertSee('Record Wastage');
});

test('wastage with chosen batch uses only that batch cost', function () {
    $admin = inventoryAdmin();
    $apple = phase5Product(['current_stock' => 10]);
    $old = phase5Batch($apple, 5, 200, 6, 'OLD');
    $new = phase5Batch($apple, 5, 300, 1, 'NEW');

    $this->actingAs($admin)->post('/admin/wastage', [
        'product_id' => $apple->id, 'quantity' => 2, 'reason' => 'unsold',
        'purchase_batch_id' => $new->id, 'wastage_date' => now()->toDateString(),
    ])->assertSessionHas('success');

    expect(Wastage::count())->toBe(1)
        ->and((float) Wastage::first()->cost_amount)->toBe(600.0)
        ->and((float) $old->fresh()->quantity_remaining)->toBe(5.0)
        ->and((float) $new->fresh()->quantity_remaining)->toBe(3.0)
        ->and((float) $apple->fresh()->current_stock)->toBe(8.0);
});

test('product ledger opening plus movements equals current stock', function () {
    $admin = inventoryAdmin();
    // Opening stock 8 with no movements/batches (pre-Phase-5 style record).
    $apple = phase5Product(['current_stock' => 8]);

    $this->actingAs($admin)->post('/admin/inventory/adjust', [
        'product_id' => $apple->id, 'direction' => 'in', 'quantity' => 2, 'reason' => 'Opening correction',
    ]);
    $this->actingAs($admin)->post('/admin/wastage', [
        'product_id' => $apple->id, 'quantity' => 3, 'reason' => 'damaged',
        'wastage_date' => now()->toDateString(),
    ]);

    // Stock 8 + 2 - 3 = 7. Wastage FIFO: 2 from ADJ batch + 1 unbatched opening.
    expect((float) $apple->fresh()->current_stock)->toBe(7.0);

    $response = $this->actingAs($admin)->get("/admin/inventory/products/{$apple->id}/ledger")
        ->assertOk()->assertSee('Matches current stock');
    expect($response->viewData('opening'))->toBe(8.0)
        ->and($response->viewData('closing'))->toBe(7.0);
});

test('cashier can view inventory but cannot adjust, count or record wastage', function () {
    $cashier = inventoryAdmin('Cashier');
    $apple = phase5Product(['current_stock' => 5]);
    phase5Batch($apple, 5, 200, 1);

    $this->actingAs($cashier)->get('/admin/inventory')->assertOk();
    $this->actingAs($cashier)->get('/admin/inventory/adjust')->assertForbidden();
    $this->actingAs($cashier)->post('/admin/inventory/adjust', [
        'product_id' => $apple->id, 'direction' => 'out', 'quantity' => 1, 'reason' => 'X',
    ])->assertForbidden();
    $this->actingAs($cashier)->post('/admin/inventory/count', [
        'product_id' => $apple->id, 'counted_quantity' => 4,
    ])->assertForbidden();
    $this->actingAs($cashier)->get('/admin/wastage')->assertForbidden();
    $this->actingAs($cashier)->post('/admin/wastage', [
        'product_id' => $apple->id, 'quantity' => 1, 'reason' => 'rotten',
        'wastage_date' => now()->toDateString(),
    ])->assertForbidden();

    expect((float) $apple->fresh()->current_stock)->toBe(5.0)->and(Wastage::count())->toBe(0);
});

test('stock manager can adjust and record wastage', function () {
    $manager = inventoryAdmin('Stock Manager');
    $apple = phase5Product(['current_stock' => 5]);
    phase5Batch($apple, 5, 200, 1);

    $this->actingAs($manager)->get('/admin/inventory/adjust')->assertOk();
    $this->actingAs($manager)->post('/admin/wastage', [
        'product_id' => $apple->id, 'quantity' => 1, 'reason' => 'expired',
        'wastage_date' => now()->toDateString(),
    ])->assertSessionHas('success');
    expect((float) $apple->fresh()->current_stock)->toBe(4.0);
});
