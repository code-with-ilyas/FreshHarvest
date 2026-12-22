<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

function usersAdmin(): User
{
    test()->seed(RolePermissionSeeder::class);

    $user = User::factory()->create(['is_active' => true]);
    $user->syncRoles(['Admin']);

    return $user;
}

test('admin sees the users list with five per page', function () {
    $admin = usersAdmin();
    User::factory()->count(6)->create();

    $response = $this->actingAs($admin)->get('/admin/users');

    $response->assertOk()->assertSee('Staff Accounts');
    expect($response->viewData('users')->count())->toBe(5)
        ->and($response->viewData('users')->total())->toBe(7);
});

test('users live search filters by name and email', function () {
    $admin = usersAdmin();
    User::factory()->create(['name' => 'Bilal Cashier', 'email' => 'bilal@freshharvest.local']);
    User::factory()->create(['name' => 'Other Person', 'email' => 'other@city.local']);

    $this->actingAs($admin)
        ->get('/admin/users?search=bilal')
        ->assertOk()
        ->assertSee('Bilal Cashier')
        ->assertDontSee('Other Person');

    // AJAX live-search endpoint returns the refreshed table partial.
    $this->actingAs($admin)
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get('/admin/users?search=other@city')
        ->assertOk()
        ->assertJson(fn ($json) => $json->whereType('html', 'string')->etc());
});

test('admin can create a staff user with a role', function () {
    $admin = usersAdmin();

    $this->actingAs($admin)
        ->post('/admin/users', [
            'name' => 'New Cashier',
            'email' => 'cashier@city.local',
            'password' => 'Cashier@2026',
            'password_confirmation' => 'Cashier@2026',
            'role' => 'Cashier',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('success');

    $created = User::where('email', 'cashier@city.local')->first();
    expect($created)->not->toBeNull()
        ->and($created->hasRole('Cashier'))->toBeTrue()
        ->and($created->is_active)->toBeTrue();
});

test('admin can deactivate and reactivate a user but not themselves', function () {
    $admin = usersAdmin();
    $cashier = User::factory()->create(['is_active' => true]);
    $cashier->syncRoles(['Cashier']);

    $this->actingAs($admin)
        ->patch("/admin/users/{$cashier->id}/toggle-active")
        ->assertSessionHas('success');
    expect($cashier->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->patch("/admin/users/{$cashier->id}/toggle-active")
        ->assertSessionHas('success');
    expect($cashier->fresh()->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->patch("/admin/users/{$admin->id}/toggle-active")
        ->assertSessionHas('error');
    expect($admin->fresh()->is_active)->toBeTrue();
});

test('the last active super admin cannot be deactivated', function () {
    test()->seed(RolePermissionSeeder::class);

    $superAdmin = User::factory()->create(['is_active' => true]);
    $superAdmin->syncRoles(['Super Admin']);

    $admin = usersAdmin();

    $this->actingAs($admin)
        ->patch("/admin/users/{$superAdmin->id}/toggle-active")
        ->assertSessionHas('error');

    expect($superAdmin->fresh()->is_active)->toBeTrue();
});
