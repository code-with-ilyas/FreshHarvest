<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Default shop settings. Idempotent and non-destructive: defaults are
 * only created when the key is missing, so re-seeding never overwrites
 * details the admin already entered on the Settings page.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Setting::DEFAULTS as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
