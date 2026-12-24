<?php

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SuperAdminSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function setSuperAdminEnv(array $values): void
{
    foreach ($values as $key => $value) {
        if ($value === null) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        } else {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

test('production seed creates exactly one super admin, roles and no demo users', function () {
    setSuperAdminEnv([
        'SUPER_ADMIN_NAME' => 'Harvest Admin',
        'SUPER_ADMIN_EMAIL' => 'admin@freshharvest.local',
        'SUPER_ADMIN_PASSWORD' => 'StrongPass@2026',
    ]);

    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(1)
        ->and(User::first()->email)->toBe('admin@freshharvest.local')
        ->and(User::first()->hasRole('Super Admin'))->toBeTrue()
        ->and(Role::count())->toBe(5)
        ->and(Permission::count())->toBe(count(RolePermissionSeeder::PERMISSIONS))
        ->and(Setting::shopName())->toBe('Dry Fruit Shop');
});

test('seeder rerun is idempotent and updates the admin on env change', function () {
    setSuperAdminEnv([
        'SUPER_ADMIN_EMAIL' => 'first@freshharvest.local',
        'SUPER_ADMIN_PASSWORD' => 'StrongPass@2026',
        'SUPER_ADMIN_NAME' => 'First Admin',
    ]);
    $this->seed(DatabaseSeeder::class);

    setSuperAdminEnv([
        'SUPER_ADMIN_EMAIL' => 'renamed@freshharvest.local',
        'SUPER_ADMIN_NAME' => 'Renamed Admin',
    ]);
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(1)
        ->and(User::first()->email)->toBe('renamed@freshharvest.local')
        ->and(User::first()->name)->toBe('Renamed Admin')
        ->and(Role::count())->toBe(5)
        ->and(Permission::count())->toBe(count(RolePermissionSeeder::PERMISSIONS))
        ->and(Setting::count())->toBe(count(Setting::DEFAULTS));
});

test('super admin is not seeded when the password is empty', function () {
    setSuperAdminEnv([
        'SUPER_ADMIN_EMAIL' => 'admin@freshharvest.local',
        'SUPER_ADMIN_PASSWORD' => '',
    ]);

    $this->seed(RolePermissionSeeder::class);
    $this->seed(SuperAdminSeeder::class);

    expect(User::count())->toBe(0)
        ->and(Role::count())->toBe(5);
});

test('settings seeder never overwrites admin edits on rerun', function () {
    $this->seed(DatabaseSeeder::class);
    Setting::set('shop_name', 'My Own Fruit Shop');

    $this->seed(DatabaseSeeder::class);

    expect(Setting::shopName())->toBe('My Own Fruit Shop');
});

test('foundation roles carry the expected permissions', function () {
    $this->seed(RolePermissionSeeder::class);

    expect(Role::findByName('Admin')->hasPermissionTo('settings.update'))->toBeTrue()
        ->and(Role::findByName('Admin')->hasPermissionTo('users.create'))->toBeTrue()
        ->and(Role::findByName('Cashier')->hasPermissionTo('settings.view'))->toBeFalse()
        ->and(Role::findByName('Cashier')->hasPermissionTo('dashboard.view'))->toBeTrue()
        ->and(Role::findByName('Cashier')->hasPermissionTo('users.view'))->toBeFalse()
        ->and(Role::findByName('Manager')->hasPermissionTo('reports.view'))->toBeTrue()
        ->and(Role::findByName('Stock Manager')->hasPermissionTo('inventory.update'))->toBeTrue()
        ->and(Role::findByName('Stock Manager')->hasPermissionTo('sales.create'))->toBeFalse();
});

test('demo staff seed only when SEED_DEMO is true outside production', function () {
    setSuperAdminEnv([
        'SUPER_ADMIN_EMAIL' => 'admin@freshharvest.local',
        'SUPER_ADMIN_PASSWORD' => 'StrongPass@2026',
        'SEED_DEMO' => 'true',
    ]);

    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(5)
        ->and(User::where('email', 'cashier@freshharvest.local')->first()->hasRole('Cashier'))->toBeTrue();

    setSuperAdminEnv(['SEED_DEMO' => 'false']);
});
