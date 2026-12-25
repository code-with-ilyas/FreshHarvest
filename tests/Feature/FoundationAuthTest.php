<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Route;

function foundationUser(string $role): User
{
    test()->seed(RolePermissionSeeder::class);

    $user = User::factory()->create(['is_active' => true]);
    $user->syncRoles([$role]);

    return $user;
}

test('guests are redirected from the dashboard to login', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

test('root is the public home page for guests and staff', function () {
    $this->get('/')->assertOk()->assertSee('data-home-design5', false)->assertSee('>Login<', false);

    $this->actingAs(foundationUser('Cashier'))
        ->get('/')
        ->assertOk()
        ->assertSee('Dashboard');
});

test('public registration is closed', function () {
    expect(Route::has('register'))->toBeFalse();

    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Walk In',
        'email' => 'walkin@example.com',
        'password' => 'Password@123',
        'password_confirmation' => 'Password@123',
    ])->assertNotFound();

    expect(User::count())->toBe(0);
});

test('super admin can log in and open the dashboard', function () {
    $admin = foundationUser('Super Admin');

    $this->post('/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    $this->get('/dashboard')
        ->assertOk()
        ->assertSee('Dry Fruit Shop')
        ->assertSee('Kaju, Pista, Badam — Fresh & Pure');
});

test('dashboard shows honest zero kpis on a fresh shop', function () {
    $admin = foundationUser('Super Admin');

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertSee('Today Sale')
        ->assertSee('Yesterday Sale')
        ->assertSee('Rs 0.00')
        ->assertSee('No sales recorded yet.');
});

test('inactive users cannot log in', function () {
    $user = foundationUser('Cashier');
    $user->update(['is_active' => false]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('cashier and stock manager cannot open settings or users', function () {
    foreach (['Cashier', 'Stock Manager'] as $role) {
        $user = foundationUser($role);

        $this->actingAs($user)->get('/admin/settings')->assertForbidden();
        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->get('/dashboard')->assertOk();
    }
});

test('sidebar only shows links the user may open', function () {
    $cashier = foundationUser('Cashier');

    $this->actingAs($cashier)->get('/dashboard')
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertDontSee('admin/settings')
        ->assertDontSee('admin/users');

    $admin = foundationUser('Admin');

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertSee('admin/settings')
        ->assertSee('admin/users');
});
