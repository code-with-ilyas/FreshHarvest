<?php

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

test('guest sees premium home page with brand and features', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Dry Fruit Shop')
        ->assertSee('Kaju, Pista, Badam')
        ->assertSee('Staff Login')
        ->assertSee('FIFO Batch Inventory')
        ->assertSee('Wastage Control')
        ->assertDontSee('Open Dashboard');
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
        ->assertDontSee('Staff Login');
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
    $this->get('/')->assertOk()->assertSee('data:image/jpeg;base64,', false)->assertSee('Khajoor Dates');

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
