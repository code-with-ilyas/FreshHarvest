<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Production seed: roles/permissions, default settings, and exactly one
 * Super Admin (from .env). Demo staff and sample dashboard records are
 * created ONLY when SEED_DEMO=true and the environment is not production.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SettingsSeeder::class,
            SuperAdminSeeder::class,
            ExpenseCategorySeeder::class,
        ]);

        if (filter_var(env('SEED_DEMO', false), FILTER_VALIDATE_BOOLEAN)
            && ! app()->environment('production')) {
            $this->call([
                DemoUserSeeder::class,
                DemoDashboardSeeder::class,
                DemoProductSeeder::class,
            ]);
        }
    }
}
