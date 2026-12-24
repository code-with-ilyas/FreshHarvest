<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo categories + dry fruits. Idempotent (updateOrCreate by slug/SKU);
 * only called when SEED_DEMO=true and not production.
 */
class DemoProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [];
        foreach (['Kaju Pista', 'Badam Akhrot', 'Khajoor Kishmish'] as $i => $name) {
            $categories[$name] = Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'sort_order' => $i + 1, 'is_active' => true],
            );
        }

        $fruits = [
            // name, category, unit, factor, purchase, selling, wholesale, retail, min stock
            ['Kaju', 'Kaju Pista', 'kg', 1, 2600, 3400, 3100, 3400, 5],
            ['Pista', 'Kaju Pista', 'kg', 1, 3200, 4200, 3800, 4200, 5],
            ['Badam', 'Badam Akhrot', 'kg', 1, 2200, 3000, 2700, 3000, 5],
            ['Akhrot', 'Badam Akhrot', 'kg', 1, 1400, 2000, 1800, 2000, 5],
            ['Kishmish', 'Khajoor Kishmish', 'kg', 1, 700, 1000, 900, 1000, 5],
            ['Khajoor', 'Khajoor Kishmish', 'kg', 1, 600, 900, 800, 900, 5],
            ['Anjeer', 'Khajoor Kishmish', 'kg', 1, 1800, 2600, 2300, 2600, 3],
            ['Mix Dry Fruit', 'Kaju Pista', 'kg', 1, 2400, 3300, 3000, 3300, 5],
        ];

        foreach ($fruits as [$name, $cat, $unit, $factor, $buy, $sell, $wholesale, $retail, $min]) {
            // DemoDashboardSeeder may already have created this fruit
            // (DEMO-* SKU). Never create a second product with the same
            // name — that was the duplicate-demo-products bug.
            if (Product::whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
                continue;
            }
            Product::updateOrCreate(
                ['sku' => 'DRY-'.strtoupper(Str::slug($name))],
                [
                    'category_id' => $categories[$cat]->id,
                    'name' => $name,
                    'unit' => $unit,
                    'unit_conversion_factor' => $factor,
                    'purchase_price' => $buy,
                    'selling_price' => $sell,
                    'wholesale_price' => $wholesale,
                    'retail_price' => $retail,
                    'minimum_stock' => $min,
                    'is_active' => true,
                ],
            );
        }
    }
}
