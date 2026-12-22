<?php

namespace App\Console\Commands;

use App\Services\DemoFillService;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * php artisan demo:fill
 *
 * Puts ~14 days of realistic test data into the software (products,
 * purchases, POS sales, wastage, expenses, employees) so dashboard,
 * reports and cashbook can be checked with live numbers. Refuses when
 * real trading exists; --force removes only demo-marked data first.
 */
class DemoFill extends Command
{
    protected $signature = 'demo:fill {--force : Remove existing demo data (listed first) and refill}';

    protected $description = 'Fill ~14 days of realistic demo trading data for testing';

    public function handle(DemoFillService $service): int
    {
        if (app()->environment('production') && ! $this->option('force')) {
            $this->error('Production environment: demo data is blocked. Use --force only on a demo install.');

            return self::FAILURE;
        }

        try {
            $counts = $service->fill((bool) $this->option('force'), fn ($msg) => $this->line($msg));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Demo data filled successfully:');
        foreach ($counts as $key => $value) {
            $this->line('  '.ucfirst($key).': '.$value);
        }
        $this->line('Open the dashboard — sales, profit, stock, cashbook and reports now have 14 days of data.');

        return self::SUCCESS;
    }
}
