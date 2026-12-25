<?php

use App\Models\Setting;
use App\Models\User;
use App\Support\PublicImage;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;

function settingsAdmin(): User
{
    test()->seed(RolePermissionSeeder::class);

    $user = User::factory()->create(['is_active' => true]);
    $user->syncRoles(['Admin']);

    return $user;
}

test('admin can update settings and the new name reflects everywhere', function () {
    $admin = settingsAdmin();

    $this->actingAs($admin)
        ->put('/admin/settings', [
            'shop_name' => 'FreshHarvest Main Branch',
            'shop_phone' => '0300-1234567',
            'shop_email' => 'main@freshharvest.pk',
            'shop_address' => 'Main Bazaar Road',
        ])
        ->assertRedirect(route('admin.settings.edit'))
        ->assertSessionHas('success');

    expect(Setting::shopName())->toBe('FreshHarvest Main Branch')
        ->and(Setting::get('shop_phone'))->toBe('0300-1234567');

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertSee('FreshHarvest Main Branch');

    $this->post('/logout');
    $this->get('/login')->assertOk()->assertSee('FreshHarvest Main Branch');
});

test('settings page shows design 5 minimal rows with every real field', function () {
    $admin = settingsAdmin();

    $response = $this->actingAs($admin)->get('/admin/settings')->assertOk()
        ->assertSee('data-settings-design5', false)
        ->assertSee('Shop Profile')
        ->assertSee('Tax, Payment Methods, Printer & Backup')
        ->assertSee('System Conventions')
        ->assertSee('Save Settings')
        ->assertDontSee('Database Backup & Restore')
        ->assertDontSee('Download Backup');

    foreach (['shop_name', 'shop_tagline', 'shop_phone', 'shop_email', 'shop_address',
        'currency', 'invoice_prefix', 'receipt_footer', 'footer_text', 'logo',
        'tax_enabled', 'tax_percent', 'pay_cash', 'pay_bank', 'pay_jazzcash',
        'pay_easypaisa', 'printer_thermal_width'] as $field) {
        $response->assertSee('name="'.$field.'"', false);
    }
});

test('settings validation rejects a bad email and an empty name', function () {
    $admin = settingsAdmin();

    $this->actingAs($admin)
        ->put('/admin/settings', [
            'shop_name' => '',
            'shop_email' => 'not-an-email',
        ])
        ->assertSessionHasErrors(['shop_name', 'shop_email']);
});

test('first logo upload works and the logo shows in branding', function () {
    $admin = settingsAdmin();

    // First upload (no logo set yet) — the exact case that must not crash.
    $this->actingAs($admin)
        ->put('/admin/settings', [
            'shop_name' => 'FreshHarvest',
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])
        ->assertRedirect(route('admin.settings.edit'))
        ->assertSessionHas('success');

    $logoPath = Setting::get('shop_logo');
    expect($logoPath)->toStartWith('uploads/branding/')
        ->and(PublicImage::url($logoPath))->not->toBeNull()
        ->and(is_file(public_path($logoPath)))->toBeTrue();

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertSee($logoPath, false);

    // Replacing the logo removes the old file.
    $this->actingAs($admin)
        ->put('/admin/settings', [
            'shop_name' => 'FreshHarvest',
            'logo' => UploadedFile::fake()->image('logo2.png', 200, 200),
        ])
        ->assertSessionHas('success');

    expect(is_file(public_path($logoPath)))->toBeFalse()
        ->and(PublicImage::url(Setting::get('shop_logo')))->not->toBeNull();

    // Cleanup: remove logo through the form.
    $this->actingAs($admin)
        ->put('/admin/settings', [
            'shop_name' => 'FreshHarvest',
            'remove_logo' => '1',
        ])
        ->assertSessionHas('success');

    expect(Setting::logoUrl())->toContain('dry-fruit-logo.svg');
});

test('invalid logo file is rejected with a validation error', function () {
    $admin = settingsAdmin();

    $this->actingAs($admin)
        ->put('/admin/settings', [
            'shop_name' => 'FreshHarvest',
            'logo' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ])
        ->assertSessionHasErrors('logo');
});
