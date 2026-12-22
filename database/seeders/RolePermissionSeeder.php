<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * FreshHarvest roles & granular permissions (idempotent).
 * Modules add routes phase by phase; permissions exist from day one so
 * role assignment never needs rework.
 */
class RolePermissionSeeder extends Seeder
{
    public const PERMISSIONS = [
        'dashboard.view',
        'sales.view', 'sales.create', 'sales.update', 'sales.delete',
        'purchases.view', 'purchases.create', 'purchases.update', 'purchases.delete',
        'products.view', 'products.create', 'products.update', 'products.delete',
        'inventory.view', 'inventory.update',
        'wastage.view', 'wastage.create', 'wastage.update', 'wastage.delete',
        'customers.view', 'customers.create', 'customers.update', 'customers.delete',
        'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete',
        'expenses.view', 'expenses.create', 'expenses.update', 'expenses.delete',
        'payments.view', 'payments.create', 'payments.update', 'payments.delete',
        'employees.view', 'employees.create', 'employees.update', 'employees.delete',
        'reports.view', 'reports.export',
        'users.view', 'users.create', 'users.update', 'users.delete',
        'settings.view', 'settings.update',
    ];

    public const ROLES = [
        'Super Admin' => self::PERMISSIONS,
        'Admin' => self::PERMISSIONS,
        'Manager' => [
            'dashboard.view',
            'sales.view', 'sales.create', 'sales.update',
            'purchases.view', 'purchases.create', 'purchases.update',
            'products.view', 'products.create', 'products.update',
            'inventory.view', 'inventory.update',
            'wastage.view', 'wastage.create', 'wastage.update',
            'customers.view', 'customers.create', 'customers.update',
            'suppliers.view', 'suppliers.create', 'suppliers.update',
            'expenses.view', 'expenses.create', 'expenses.update',
            'payments.view', 'payments.create', 'payments.update',
            'employees.view', 'employees.create', 'employees.update',
            'reports.view', 'reports.export',
            'users.view', 'settings.view',
        ],
        'Cashier' => [
            'dashboard.view',
            'sales.view', 'sales.create',
            'products.view', 'inventory.view',
            'customers.view', 'customers.create',
            'payments.view', 'payments.create',
        ],
        'Stock Manager' => [
            'dashboard.view',
            'products.view', 'products.create', 'products.update',
            'inventory.view', 'inventory.update',
            'purchases.view', 'purchases.create', 'purchases.update',
            'wastage.view', 'wastage.create', 'wastage.update',
            'suppliers.view', 'reports.view',
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::updateOrCreate(
                ['name' => $permission, 'guard_name' => 'web'],
                ['name' => $permission, 'guard_name' => 'web'],
            );
        }

        foreach (self::ROLES as $roleName => $permissions) {
            $role = Role::updateOrCreate(
                ['name' => $roleName, 'guard_name' => 'web'],
                ['name' => $roleName, 'guard_name' => 'web'],
            );
            $role->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
