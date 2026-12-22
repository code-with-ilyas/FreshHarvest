<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;

/**
 * Remove duplicate demo fruits created when both demo seeders ran
 * (DEMO-APPLE from DemoDashboardSeeder + FRUIT-APPLE from
 * DemoProductSeeder). List-first: dry run by default; --force deletes
 * only duplicates that have no stock and no history. Real products
 * are never touched.
 */
class CleanupDemoDuplicates extends Command
{
    protected $signature = 'demo:cleanup-duplicates {--force : Actually delete the listed duplicates}';

    protected $description = 'List (or with --force delete) duplicate demo products with no stock/history';

    public function handle(): int
    {
        $duplicates = collect();

        Product::query()
            ->where(fn ($q) => $q->where('sku', 'like', 'FRUIT-%')->orWhere('sku', 'like', 'DEMO-%'))
            ->orderBy('id')
            ->get()
            ->groupBy(fn ($p) => strtolower(trim($p->name)))
            ->each(function ($group) use ($duplicates) {
                if ($group->count() < 2) {
                    return;
                }
                // Keep the one with stock/history (or the first); list the rest.
                $keep = $group->first(fn ($p) => $this->hasStockOrHistory($p)) ?? $group->first();
                foreach ($group as $product) {
                    if ($product->id !== $keep->id && ! $this->hasStockOrHistory($product)) {
                        $duplicates->push($product);
                    }
                }
            });

        if ($duplicates->isEmpty()) {
            $this->info('No duplicate demo products found. Nothing to clean.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Name', 'SKU', 'Stock'],
            $duplicates->map(fn ($p) => [$p->id, $p->name, $p->sku, $p->current_stock])->all()
        );

        if (! $this->option('force')) {
            $this->warn('Dry run only — nothing deleted. Run with --force to delete these duplicates.');

            return self::SUCCESS;
        }

        foreach ($duplicates as $product) {
            $product->delete();
        }
        $this->info("Deleted {$duplicates->count()} duplicate demo product(s).");

        return self::SUCCESS;
    }

    private function hasStockOrHistory(Product $product): bool
    {
        return (float) $product->current_stock > 0
            || $product->saleItems()->exists()
            || $product->purchaseItems()->exists()
            || $product->batches()->exists()
            || $product->stockMovements()->exists()
            || $product->wastages()->exists();
    }
}
