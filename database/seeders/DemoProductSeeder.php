<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo categories + fruits. Idempotent (updateOrCreate by slug/SKU);
 * only called when SEED_DEMO=true and not production.
 */
class DemoProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [];
        foreach (['Fresh Fruits', 'Citrus', 'Seasonal'] as $i => $name) {
            $categories[$name] = Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'sort_order' => $i + 1, 'is_active' => true],
            );
        }

        $fruits = [
            // name, category, unit, factor, purchase, selling, wholesale, retail, min stock
            ['Apple', 'Fresh Fruits', 'kg', 1, 280, 380, 340, 380, 20],
            ['Banana', 'Fresh Fruits', 'dozen', 12, 140, 220, 190, 220, 15],
            ['Mango', 'Seasonal', 'kg', 1, 320, 450, 400, 450, 25],
            ['Orange', 'Citrus', 'kg', 1, 160, 240, 210, 240, 20],
            ['Grapes', 'Fresh Fruits', 'kg', 1, 380, 520, 470, 520, 10],
            ['Watermelon', 'Seasonal', 'piece', 1, 450, 700, 600, 700, 8],
            ['Strawberry', 'Seasonal', 'box', 0.5, 260, 400, 350, 400, 10],
            ['Pomegranate', 'Fresh Fruits', 'kg', 1, 420, 580, 520, 580, 12],
        ];

        foreach ($fruits as [$name, $cat, $unit, $factor, $buy, $sell, $wholesale, $retail, $min]) {
            // DemoDashboardSeeder may already have created this fruit
            // (DEMO-* SKU). Never create a second product with the same
            // name — that was the duplicate-demo-fruits bug.
            if (Product::whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
                continue;
            }
            Product::updateOrCreate(
                ['sku' => 'FRUIT-'.strtoupper(Str::slug($name))],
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
