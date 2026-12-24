<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\Artisan;

function dryConvertFixture(): array
{
    $cat = Category::create(['name' => 'Fresh Fruits', 'slug' => 'fresh-fruits', 'is_active' => true]);
    $apple = Product::create(['category_id' => $cat->id, 'name' => 'Apple', 'sku' => 'FRUIT-APPLE',
        'unit' => 'kg', 'selling_price' => 300, 'retail_price' => 300, 'is_active' => true]);
    $mango = Product::create(['category_id' => $cat->id, 'name' => 'Mango', 'sku' => 'FRUIT-MANGO',
        'unit' => 'kg', 'selling_price' => 500, 'retail_price' => 500, 'is_active' => true]);
    $customer = Customer::create(['name' => 'Test Customer', 'phone' => '0300-1111111', 'is_active' => true]);
    $sale = Sale::create(['customer_id' => $customer->id, 'invoice_no' => 'INV-TEST-1',
        'sale_date' => now(), 'subtotal' => 300, 'total_amount' => 300, 'paid_amount' => 300,
        'due_amount' => 0, 'payment_method' => 'cash', 'status' => 'completed']);
    SaleItem::create(['sale_id' => $sale->id, 'product_id' => $apple->id,
        'quantity' => 1, 'rate' => 300, 'total' => 300]);

    return [$cat, $apple, $mango, $customer, $sale];
}

test('shop:dry-fruits dry run lists and changes nothing', function () {
    dryConvertFixture();

    expect(Artisan::call('shop:dry-fruits'))->toBe(0)
        ->and(Artisan::output())->toContain('Dry run only')
        ->and(Product::count())->toBe(2)
        ->and(Category::where('slug', 'kaju-pista')->exists())->toBeFalse();
});

test('shop:dry-fruits --force converts catalogue, keeps sales and customers', function () {
    [, $apple, $mango, $customer, $sale] = dryConvertFixture();

    expect(Artisan::call('shop:dry-fruits', ['--force' => true]))->toBe(0);

    // 10 dry products active with prices + real-photo fallback by name.
    $dry = Product::where('is_active', true)->get();
    expect($dry)->toHaveCount(10)
        ->and($dry->pluck('name'))->toContain('Kaju', 'Pista', 'Badam', 'Khajoor')
        ->and((float) $dry->firstWhere('name', 'Kaju')->selling_price)->toBe(3400.0)
        ->and($dry->firstWhere('name', 'Kaju')->imageUrl())->toStartWith('data:image/jpeg');

    // Fruit used in a sale: kept but deactivated. Unused fruit: removed.
    expect(Product::find($apple->id)->is_active)->toBeFalse()
        ->and(Product::find($mango->id))->toBeNull()
        ->and(Product::withTrashed()->find($mango->id))->not->toBeNull();

    // Sales + customers untouched, history still resolves.
    expect(Sale::count())->toBe(1)
        ->and(Customer::count())->toBe(1)
        ->and(SaleItem::first()->product->name)->toBe('Apple');

    // Idempotent: second run creates no duplicates.
    expect(Artisan::call('shop:dry-fruits', ['--force' => true]))->toBe(0)
        ->and(Product::where('is_active', true)->count())->toBe(10)
        ->and(Sale::count())->toBe(1);
});

test('demo:fill refusal suggests shop:dry-fruits when real sales exist', function () {
    dryConvertFixture();

    expect(Artisan::call('demo:fill'))->toBe(1)
        ->and(Artisan::output())->toContain('shop:dry-fruits');
});
