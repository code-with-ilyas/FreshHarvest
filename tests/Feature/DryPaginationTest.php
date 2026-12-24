<?php
use App\Models\{Category, Product, User};
use Database\Seeders\RolePermissionSeeder;

test('list pages show max 100 records with pagination and no horizontal scroll', function () {
    test()->seed(RolePermissionSeeder::class);
    $admin = User::factory()->create(['is_active' => true]);
    $admin->syncRoles(['Super Admin']);
    $cat = Category::create(['name' => 'Nuts', 'slug' => 'nuts', 'is_active' => true]);
    for ($i = 1; $i <= 105; $i++) {
        Product::create(['category_id' => $cat->id, 'name' => 'Dry Item ' . str_pad($i, 3, '0', STR_PAD_LEFT), 'sku' => 'DRY-' . $i,
            'unit' => 'kg', 'unit_conversion_factor' => 1, 'selling_price' => 1000,
            'retail_price' => 1000, 'is_active' => true, 'current_stock' => 0]);
    }

    $html = $this->actingAs($admin)->get('/admin/products')->assertOk()
        ->assertSee('Dry Item 001')->assertDontSee('Dry Item 105')
        ->assertSee('page=2', false)->getContent();
    expect($html)->not->toContain('overflow-x-auto');
    $this->actingAs($admin)->get('/admin/products?page=2')->assertOk()->assertSee('Dry Item 105');

    // Every controller paginates at 100, never 5.
    $code = '';
    foreach (glob(app_path('Http/Controllers/Admin/*.php')) as $file) {
        $code .= file_get_contents($file);
    }
    expect($code)->toContain('paginate(100')->not->toContain('paginate(5');
    expect(file_get_contents(resource_path('css/app.css')))->toContain('overflow-x:hidden');
});
