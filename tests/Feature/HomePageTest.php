<?php

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

test('guest sees home design 5 minimal circle with brand and login', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('data-home-design5', false)
        ->assertSee('Dry Fruit Shop')
        ->assertSee('Dry Fruits')
        ->assertSee('dil khush')
        ->assertSee('Products Dekhen')
        ->assertSee('Fresh Stock Daily')
        ->assertSee('Login')
        ->assertSee(route('login'))
        ->assertDontSee('Dashboard');
});

test('home page uses shop name and tagline from settings', function () {
    Setting::set('shop_name', 'Al-Noor Fruits');
    Setting::set('shop_tagline', 'Fresh Daily, Honest Prices');

    $this->get('/')
        ->assertOk()
        ->assertSee('Al-Noor Fruits')
        ->assertSee('Fresh Daily, Honest Prices');
});

test('authenticated user sees dashboard link on home page', function () {
    $this->seed(RolePermissionSeeder::class);
    $user = User::factory()->create(['is_active' => true]);
    $user->syncRoles(['Cashier']);

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertSee(route('dashboard'))
        ->assertDontSee('>Login<', false);
});

test('login page loads with redesigned form', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Welcome Back')
        ->assertSee('dry-login-design2', false)
        ->assertSee('overflow:hidden', false)
        ->assertSee('data:image/jpeg;base64,', false)
        ->assertSee('Kaju')
        ->assertSee('Remember me')
        ->assertSee('Forgot password?')
        ->assertSee('home-icon', false)
        ->assertSee('aria-label="Homepage"', false)
        ->assertDontSee('Login karen')
        ->assertDontSee('home-link', false)
        ->assertSee(route('home'));
});

test('home page shows local dry fruit images and dashboard links back to homepage', function () {
    foreach (['kaju','pista','badam','akhrot','kishmish','khajoor'] as $fruit) {
        expect(\App\Support\DryFruitPhotos::url($fruit))->toStartWith('data:image/jpeg;base64,');
    }
    $this->get('/')->assertOk()->assertSee('data:image/jpeg;base64,', false)->assertSee('Pista Pistachio')->assertSee('Khajoor Dates')->assertSee('Kaju Cashew');

    $this->seed(RolePermissionSeeder::class);
    $user = User::factory()->create(['is_active' => true]);
    $user->syncRoles(['Cashier']);
    $this->actingAs($user)->get('/dashboard')->assertOk()
        ->assertSee('Homepage')->assertSee(route('home'));
});

test('settings shop name still wins over Dry Fruit Shop default', function () {
    Setting::set('shop_name', 'Dry Fruit Shop');
    expect(Setting::shopName())->toBe('Dry Fruit Shop');
    Setting::set('shop_name', 'My Own Shop');
    $this->get('/')->assertOk()->assertSee('My Own Shop');
});

test('home design 5 shows settings phone address and only real categories and products', function () {
    Setting::set('shop_name', 'Khattak Brothers');
    Setting::set('shop_tagline', 'Dry Fruit Shop');
    Setting::set('shop_phone', '0300 5998277');
    Setting::set('shop_address', 'Ashraf Road Peshawar');
    Setting::set('footer_text', 'Khattak Brothers — Dry Fruit Shop');
    $cat = \App\Models\Category::create(['name' => 'Kaju', 'slug' => 'kaju-home', 'is_active' => true]);
    \App\Models\Category::create(['name' => 'Band Category', 'slug' => 'band-home', 'is_active' => false]);
    \App\Models\Product::create(['category_id' => $cat->id, 'name' => 'Kaju Premium', 'sku' => 'KAJU-HOME', 'unit' => 'kg', 'unit_conversion_factor' => 1, 'selling_price' => 3400, 'retail_price' => 3400, 'is_active' => true, 'current_stock' => 0]);

    $this->get('/')->assertOk()
        ->assertSee('Khattak Brothers')
        ->assertSee('0300 5998277')
        ->assertSee('Ashraf Road Peshawar')
        ->assertSee('Kaju Premium')
        ->assertDontSee('Band Category');
});

test('dropdown design 1 classic white icon links with permissions and sidebar has no homepage or settings', function () {
    $this->seed(RolePermissionSeeder::class);
    $admin = User::factory()->create(['is_active' => true, 'name' => 'Super Admin', 'phone' => '0300 5998277']);
    $admin->syncRoles(['Super Admin']);

    $html = $this->actingAs($admin)->get('/dashboard')->assertOk()
        ->assertSee('data-dropdown-design1', false)
        ->assertSee('Super Admin')
        ->assertSee('Online')
        ->getContent();
    foreach (['profile', 'settings', 'homepage', 'dashboard', 'pos', 'logout'] as $link) {
        expect($html)->toContain('data-dropdown-link="'.$link.'"');
    }
    foreach (['My Profile', 'Settings', 'Homepage', 'Dashboard', 'POS Sale', 'Logout'] as $label) {
        expect($html)->toContain($label);
    }
    // Sidebar nav mein Homepage aur Settings nahi, dono dropdown mein hain.
    preg_match('/<nav[^>]*>(.*?)<\/nav>/s', $html, $navMatch);
    expect($navMatch[1])->not->toContain('Homepage')->not->toContain('Settings');

    // Cashier ko Settings link nahi dikhta (permission nahi), baaki links icons ke sath.
    $cashier = User::factory()->create(['is_active' => true]);
    $cashier->syncRoles(['Cashier']);
    $cashierHtml = $this->actingAs($cashier)->get('/dashboard')->assertOk()->getContent();
    expect($cashierHtml)->toContain('data-dropdown-link="profile"')
        ->toContain('data-dropdown-link="homepage"')
        ->not->toContain('data-dropdown-link="settings"');
});
