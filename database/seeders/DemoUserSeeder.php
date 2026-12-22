<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Local demo staff accounts — ONLY runs when SEED_DEMO=true outside
 * production (guarded in DatabaseSeeder). Password: password
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $demo = [
            ['Admin', 'owner@freshharvest.local', 'Admin'],
            ['Manager', 'manager@freshharvest.local', 'Manager'],
            ['Cashier', 'cashier@freshharvest.local', 'Cashier'],
            ['Stock Manager', 'stock@freshharvest.local', 'Stock Manager'],
        ];

        foreach ($demo as [$name, $email, $role]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make('password'), 'is_active' => true],
            );
            $user->email_verified_at ??= now();
            $user->save();
            $user->syncRoles([$role]);
        }
    }
}
