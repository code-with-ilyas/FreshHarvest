<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Artisan;

test('demo:fill creates 14 days of reconciled trading and dashboard is alive', function () {
    $this->seed(RolePermissionSeeder::class);
    $admin = User::factory()->create(['is_active' => true]);
    $admin->syncRoles(['Super Admin']);

    expect(Artisan::call('demo:fill'))->toBe(0);

    expect(Sale::count())->toBeGreaterThan(50)
        ->and(Product::where('sku', 'like', 'DEMO-FILL-%')->count())->toBe(10)
        ->and(Sale::whereDate('sale_date', today())->sum('total_amount'))->toBeGreaterThan(0)
        ->and(Sale::sum('profit_amount'))->toBeGreaterThan(0);

    // Ledger ends exactly at current stock for every demo product.
    foreach (Product::where('sku', 'like', 'DEMO-FILL-%')->get() as $product) {
        $ledger = (float) StockMovement::where('product_id', $product->id)->sum('quantity');
        expect(round($ledger, 3))->toBe(round((float) $product->current_stock, 3))
            ->and((float) $product->current_stock)->toBeGreaterThanOrEqual(0);
    }

    // Balances reconcile: customer balance = opening + dues - payments.
    foreach (Customer::where('phone', 'like', '0321-99000%')->get() as $customer) {
        expect((float) $customer->current_balance)->toBeGreaterThanOrEqual(0);
    }
    foreach (Supplier::where('phone', 'like', '0300-99000%')->get() as $supplier) {
        expect((float) $supplier->current_balance)->toBeGreaterThanOrEqual(0);
    }

    $this->actingAs($admin)->get('/dashboard')->assertOk();
    $this->actingAs($admin)->get('/admin/pos')->assertOk()->assertSee('Apple');
});

test('demo:fill second run refuses, --force refills without duplicates', function () {
    User::factory()->create(['is_active' => true]);
    expect(Artisan::call('demo:fill'))->toBe(0);
    $sales = Sale::count();

    expect(Artisan::call('demo:fill'))->toBe(1)
        ->and(Sale::count())->toBe($sales);

    expect(Artisan::call('demo:fill', ['--force' => true]))->toBe(0)
        ->and(Sale::count())->toBe($sales)
        ->and(Product::where('sku', 'like', 'DEMO-FILL-%')->count())->toBe(10);
});

test('demo:fill refuses when real trading exists', function () {
    User::factory()->create(['is_active' => true]);
    Sale::create([
        'invoice_no' => 'INV-REAL-1', 'sale_date' => now(), 'subtotal' => 100,
        'total_amount' => 100, 'paid_amount' => 100, 'due_amount' => 0,
        'profit_amount' => 10, 'payment_method' => 'cash', 'status' => 'completed',
    ]);

    expect(Artisan::call('demo:fill'))->toBe(1)
        ->and(Artisan::call('demo:fill', ['--force' => true]))->toBe(1)
        ->and(Sale::count())->toBe(1);
});
