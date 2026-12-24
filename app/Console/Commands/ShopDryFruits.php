<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * php artisan shop:dry-fruits           (list only — dry run, nothing changes)
 * php artisan shop:dry-fruits --force   (convert shop data to dry fruits)
 *
 * For a shop that already has a few real/test sales, where demo:fill
 * rightly refuses to touch live data. This converts ONLY the catalogue:
 * dry-fruit categories/products (real photos via the name-based photo
 * fallback, prices included) are created/activated, old fruit products
 * are removed when unused, and fruit products that appear in existing
 * sales/purchases are kept but deactivated so history stays intact.
 * Sales and customers are never deleted or changed.
 */
class ShopDryFruits extends Command
{
    protected $signature = 'shop:dry-fruits {--force : Apply the conversion (default is list-only dry run)}';

    protected $description = 'Convert shop catalogue to dry fruits (list-first; sales/customers untouched)';

    /** slug => category name */
    private const CATEGORIES = [
        'kaju-pista' => 'Kaju Pista',
        'badam-akhrot' => 'Badam Akhrot',
        'khajoor-kishmish' => 'Khajoor Kishmish',
    ];

    /** name, category slug, purchase price, selling price (per KG) */
    private const PRODUCTS = [
        ['Kaju', 'kaju-pista', 2600, 3400],
        ['Pista', 'kaju-pista', 3200, 4200],
        ['Badam', 'badam-akhrot', 2200, 3000],
        ['Akhrot', 'badam-akhrot', 1400, 2000],
        ['Kishmish', 'khajoor-kishmish', 700, 1000],
        ['Khajoor', 'khajoor-kishmish', 600, 900],
        ['Anjeer', 'khajoor-kishmish', 1800, 2600],
        ['Chilgoza', 'kaju-pista', 6000, 8000],
        ['Moongphali', 'badam-akhrot', 500, 750],
        ['Mix Dry Fruit', 'kaju-pista', 2400, 3300],
    ];

    public function handle(): int
    {
        $dryNames = array_map(fn ($r) => Str::lower($r[0]), self::PRODUCTS);
        $oldProducts = Product::query()
            ->whereNotIn(DB::raw('LOWER(name)'), $dryNames)
            ->orderBy('name')->get();
        $usedIds = SaleItem::query()->distinct()->pluck('product_id')
            ->merge(PurchaseItem::query()->distinct()->pluck('product_id'))
            ->unique()->all();
        [$keepInactive, $remove] = $oldProducts->partition(
            fn (Product $p) => in_array($p->id, $usedIds, true)
        );

        $this->info('Current shop data:');
        $this->line('  Categories: '.Category::count().' ('.Category::orderBy('name')->pluck('name')->implode(', ').')');
        $this->line('  Products: '.Product::count().' total, '.Product::where('is_active', true)->count().' active');
        $this->line('  Sales: '.Sale::count().' (never deleted/changed)');
        $this->line('  Customers: '.Customer::count().' (never deleted/changed)');
        $this->newLine();
        $this->info('Conversion plan:');
        $this->line('  Dry categories: '.implode(', ', self::CATEGORIES));
        $this->line('  Dry products ('.count(self::PRODUCTS).'): '
            .implode(', ', array_map(fn ($r) => "{$r[0]} Rs {$r[3]}/KG", self::PRODUCTS)));
        $this->line('  Old products to REMOVE (not used in any sale/purchase): '
            .($remove->isEmpty() ? 'none' : $remove->pluck('name')->implode(', ')));
        $this->line('  Old products to DEACTIVATE but keep (used in sales/purchases, history intact): '
            .($keepInactive->isEmpty() ? 'none' : $keepInactive->pluck('name')->implode(', ')));

        if (! $this->option('force')) {
            $this->newLine();
            $this->warn('Dry run only — nothing changed. Run: php artisan shop:dry-fruits --force');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($remove, $keepInactive) {
            $cats = [];
            foreach (self::CATEGORIES as $slug => $name) {
                $cats[$slug] = Category::updateOrCreate(
                    ['slug' => $slug],
                    ['name' => $name, 'is_active' => true]
                );
            }
            foreach (self::PRODUCTS as $i => [$name, $slug, $buy, $sell]) {
                // Reuse a same-named product the shop already entered
                // instead of creating a duplicate.
                $product = Product::whereRaw('LOWER(name) = ?', [Str::lower($name)])->first()
                    ?? new Product;
                $product->fill([
                    'category_id' => $cats[$slug]->id,
                    'name' => $name,
                    'sku' => $product->sku ?: 'DRY-'.Str::upper(Str::slug($name)),
                    'barcode' => $product->barcode
                        ?: '890'.str_pad((string) (200000 + $i), 6, '0', STR_PAD_LEFT),
                    'unit' => 'kg', 'unit_conversion_factor' => 1,
                    'purchase_price' => $buy, 'selling_price' => $sell,
                    'retail_price' => $sell, 'wholesale_price' => round($sell * 0.88, 2),
                    'minimum_stock' => 0, 'is_active' => true,
                ])->save();
            }
            foreach ($keepInactive as $product) {
                $product->update(['is_active' => false]);
            }
            foreach ($remove as $product) {
                $product->delete(); // soft delete — recoverable, no history uses it
            }
            // Old categories left with no active products: deactivate, keep record.
            Category::whereNotIn('slug', array_keys(self::CATEGORIES))
                ->whereDoesntHave('products', fn ($q) => $q->where('is_active', true))
                ->update(['is_active' => false]);
        });

        $this->newLine();
        $this->info('Done — shop catalogue is now dry fruits.');
        $this->line('  Active products: '.Product::where('is_active', true)->count()
            .' | Sales kept: '.Sale::count().' | Customers kept: '.Customer::count());
        $this->line('  POS par dry fruits real photos ke sath ayenge. Prices Products page se badal sakte hain.');

        return self::SUCCESS;
    }
}
