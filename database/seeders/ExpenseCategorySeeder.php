<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

/** Default expense categories (idempotent, safe in production). */
class ExpenseCategorySeeder extends Seeder
{
    public const CATEGORIES = [
        'Shop Rent', 'Electricity', 'Salaries', 'Transportation',
        'Loading Charges', 'Packaging', 'Maintenance', 'Other Expenses',
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $name) {
            ExpenseCategory::updateOrCreate(['name' => $name], ['is_active' => true]);
        }
    }
}
