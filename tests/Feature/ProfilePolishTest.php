<?php

use App\Models\Setting;
use App\Models\User;
use App\Support\PublicImage;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

test('profile page shows role badge, phone and photo upload', function () {
    $this->seed(RolePermissionSeeder::class);
    $user = User::factory()->create(['phone' => '0300-1112223', 'is_active' => true]);
    $user->syncRoles(['Manager']);

    $this->actingAs($user)->get('/profile')
        ->assertOk()
        ->assertSee('My Profile')
        ->assertSee('Manager')
        ->assertSee('0300-1112223')
        ->assertSee('Profile Photo')
        ->assertSee($user->initials())
        ->assertSee('data-profile-design5', false)
        ->assertSee('Personal Information')
        ->assertSee('Change Password')
        ->assertSee('Save Changes')
        ->assertSee('Change Photo');
});

test('first photo upload works, shows in top bar, replace and remove work', function () {
    $user = User::factory()->create(['is_active' => true]);

    // First upload (no photo yet).
    $this->actingAs($user)
        ->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '0300-9998887',
            'photo' => UploadedFile::fake()->image('me.png', 200, 200),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();
    expect($user->phone)->toBe('0300-9998887')
        ->and($user->avatar_path)->not->toBeNull()
        ->and($user->avatarUrl())->not->toBeNull();

    // Avatar appears in the layout top bar on the dashboard.
    $this->actingAs($user)->get('/profile')->assertSee($user->avatarUrl(), false);

    // Replace: old file is deleted.
    $oldPath = $user->avatar_path;
    $this->actingAs($user)
        ->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'photo' => UploadedFile::fake()->image('new.jpg', 200, 200),
        ])
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->avatar_path)->not->toBe($oldPath)
        ->and(is_file(public_path($oldPath)))->toBeFalse();

    // Remove: back to initials fallback.
    $lastPath = $user->avatar_path;
    $this->actingAs($user)
        ->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'remove_photo' => '1',
        ])
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->avatar_path)->toBeNull()
        ->and($user->avatarUrl())->toBeNull()
        ->and(is_file(public_path($lastPath)))->toBeFalse();
});

test('invalid photo type is rejected with a friendly error', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'photo' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrors('photo');
});

test('password can be changed from the profile page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/profile')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    expect(Hash::check('new-secret-password', $user->fresh()->password))->toBeTrue();
});

test('last login time is recorded on login', function () {
    $user = User::factory()->create(['is_active' => true]);
    expect($user->last_login_at)->toBeNull();

    $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    expect($user->fresh()->last_login_at)->not->toBeNull();
});

test('client set shop name and logo reflect on home, login and settings', function () {
    $this->seed(RolePermissionSeeder::class);
    $admin = User::factory()->create(['is_active' => true]);
    $admin->syncRoles(['Admin']);

    $this->actingAs($admin)
        ->put('/admin/settings', [
            'shop_name' => 'Ilyas Fruit Point',
            'shop_tagline' => 'Fresh Daily',
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.settings.edit'));

    $logoUrl = Setting::logoUrl();
    expect(Setting::shopName())->toBe('Ilyas Fruit Point')
        ->and($logoUrl)->not->toBeNull();

    $this->get('/')->assertOk()->assertSee('Ilyas Fruit Point')->assertSee($logoUrl, false);
    $this->post('/logout');
    $this->get('/login')->assertOk()->assertSee('Ilyas Fruit Point')->assertSee($logoUrl, false);

    PublicImage::delete(Setting::get('shop_logo'));
});
