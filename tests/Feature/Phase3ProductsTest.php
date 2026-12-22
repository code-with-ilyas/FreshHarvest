<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DemoProductSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;

function productsAdmin(string $role = 'Admin'): User
{
    test()->seed(RolePermissionSeeder::class);
    $user = User::factory()->create(['is_active' => true]);
    $user->syncRoles([$role]);

    return $user;
}

test('category CRUD with live search and five per page', function () {
    $admin = productsAdmin();
    foreach (range(1, 6) as $i) {
        Category::create(['name' => "Cat {$i}", 'slug' => "cat-{$i}", 'is_active' => true]);
    }

    $this->actingAs($admin)->get('/admin/categories')->assertOk()->assertSee('Categories');
    expect($this->actingAs($admin)->get('/admin/categories')->viewData('categories')->count())->toBe(5);

    $this->actingAs($admin)->post('/admin/categories', ['name' => 'Citrus', 'is_active' => 1])
        ->assertRedirect(route('admin.categories.index'));
    $this->assertDatabaseHas('categories', ['name' => 'Citrus', 'slug' => 'citrus']);

    $citrus = Category::where('name', 'Citrus')->first();
    $this->actingAs($admin)->put("/admin/categories/{$citrus->id}", ['name' => 'Citrus Fruits', 'is_active' => 1])
        ->assertRedirect(route('admin.categories.index'));
    $this->assertDatabaseHas('categories', ['name' => 'Citrus Fruits']);

    $this->actingAs($admin)->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get('/admin/categories?search=citrus')->assertOk()
        ->assertJson(fn ($j) => $j->whereType('html', 'string')->etc());
});

test('product CRUD with prices, unit conversion and unique sku/barcode', function () {
    $admin = productsAdmin();
    $cat = Category::create(['name' => 'Fresh Fruits', 'slug' => 'fresh-fruits', 'is_active' => true]);

    $this->actingAs($admin)->post('/admin/products', [
        'category_id' => $cat->id, 'name' => 'Mango Crate', 'sku' => 'MNG-1', 'barcode' => '12345',
        'unit' => 'crate', 'unit_conversion_factor' => 10,
        'purchase_price' => 3200, 'selling_price' => 4500, 'wholesale_price' => 4000, 'retail_price' => 4500,
        'minimum_stock' => 2.5, 'is_active' => 1,
    ])->assertRedirect(route('admin.products.index'));

    $product = Product::where('sku', 'MNG-1')->first();
    expect($product)->not->toBeNull()
        ->and($product->toBaseQuantity(1.5))->toBe(15.0)
        ->and($product->baseUnit())->toBe('kg');

    // Duplicate SKU and barcode are rejected.
    $this->actingAs($admin)->post('/admin/products', ['name' => 'Copy', 'sku' => 'MNG-1', 'unit' => 'kg'])
        ->assertSessionHasErrors('sku');
    $this->actingAs($admin)->post('/admin/products', ['name' => 'Copy2', 'barcode' => '12345', 'unit' => 'kg'])
        ->assertSessionHasErrors('barcode');

    // Fractional minimum stock + update.
    $this->actingAs($admin)->put("/admin/products/{$product->id}", [
        'name' => 'Mango Crate', 'sku' => 'MNG-1', 'unit' => 'crate', 'unit_conversion_factor' => 10,
        'minimum_stock' => 0.250, 'is_active' => 1,
    ])->assertRedirect(route('admin.products.index'));
    expect((float) $product->fresh()->minimum_stock)->toBe(0.25);
});

test('product image upload, replace and remove', function () {
    $admin = productsAdmin();
    $this->actingAs($admin)->post('/admin/products', [
        'name' => 'Apple', 'unit' => 'kg', 'is_active' => 1,
        'image' => UploadedFile::fake()->image('apple.jpg'),
    ])->assertRedirect(route('admin.products.index'));

    $product = Product::where('name', 'Apple')->first();
    expect($product->image)->not->toBeNull()
        ->and(is_file(public_path($product->image)))->toBeTrue();
    $first = $product->image;

    $this->actingAs($admin)->put("/admin/products/{$product->id}", [
        'name' => 'Apple', 'unit' => 'kg', 'is_active' => 1,
        'image' => UploadedFile::fake()->image('apple2.png'),
    ]);
    expect($product->fresh()->image)->not->toBe($first)
        ->and(is_file(public_path($first)))->toBeFalse();

    $this->actingAs($admin)->put("/admin/products/{$product->id}", [
        'name' => 'Apple', 'unit' => 'kg', 'is_active' => 1, 'remove_image' => 1,
    ]);
    expect($product->fresh()->image)->toBeNull();
});

test('deactivate works and delete is blocked with stock or products', function () {
    $admin = productsAdmin();
    $cat = Category::create(['name' => 'Seasonal', 'slug' => 'seasonal', 'is_active' => true]);
    $product = Product::create(['category_id' => $cat->id, 'name' => 'Mango', 'unit' => 'kg', 'current_stock' => 5, 'is_active' => true]);

    $this->actingAs($admin)->patch("/admin/products/{$product->id}/toggle-active");
    expect($product->fresh()->is_active)->toBeFalse();

    // Stock exists: delete blocked, product stays.
    $this->actingAs($admin)->delete("/admin/products/{$product->id}")->assertSessionHas('error');
    $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);

    // Category with products: delete blocked.
    $this->actingAs($admin)->delete("/admin/categories/{$cat->id}")->assertSessionHas('error');
    $this->assertDatabaseHas('categories', ['id' => $cat->id, 'deleted_at' => null]);

    // Empty product can be soft deleted.
    $empty = Product::create(['name' => 'Empty Fruit', 'unit' => 'piece', 'is_active' => true]);
    $this->actingAs($admin)->delete("/admin/products/{$empty->id}")->assertSessionHas('success');
    $this->assertSoftDeleted('products', ['id' => $empty->id]);
});

test('cashier can view but not create or delete products', function () {
    $cashier = productsAdmin('Cashier');
    $this->actingAs($cashier)->get('/admin/products')->assertOk();
    $this->actingAs($cashier)->get('/admin/products/create')->assertForbidden();
    $this->actingAs($cashier)->post('/admin/products', ['name' => 'X', 'unit' => 'kg'])->assertForbidden();
    $product = Product::create(['name' => 'Apple', 'unit' => 'kg', 'is_active' => true]);
    $this->actingAs($cashier)->delete("/admin/products/{$product->id}")->assertForbidden();
});

test('demo product seeder is idempotent', function () {
    $this->seed(DemoProductSeeder::class);
    $this->seed(DemoProductSeeder::class);
    expect(Product::count())->toBe(8)
        ->and(Category::count())->toBe(3)
        ->and(Product::where('name', 'Banana')->first()->toBaseQuantity(2))->toBe(24.0);
});
