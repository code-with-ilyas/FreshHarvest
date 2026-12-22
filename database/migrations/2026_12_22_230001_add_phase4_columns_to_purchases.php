<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4: purchase line unit conversion + returns tracking.
 * Resumable: each column added only when missing, data preserved.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchase_items')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                if (! Schema::hasColumn('purchase_items', 'unit')) {
                    $table->string('unit', 20)->default('kg')->after('quantity');
                }
                if (! Schema::hasColumn('purchase_items', 'base_quantity')) {
                    $table->decimal('base_quantity', 12, 3)->default(0)->after('unit');
                }
                if (! Schema::hasColumn('purchase_items', 'returned_quantity')) {
                    $table->decimal('returned_quantity', 12, 3)->default(0)->after('base_quantity');
                }
                if (! Schema::hasColumn('purchase_items', 'landed_unit_cost')) {
                    $table->decimal('landed_unit_cost', 12, 4)->default(0)->after('returned_quantity');
                }
            });
        }

        if (Schema::hasTable('purchases')) {
            Schema::table('purchases', function (Blueprint $table) {
                if (! Schema::hasColumn('purchases', 'payment_method')) {
                    $table->string('payment_method', 30)->default('cash')->after('due_amount');
                }
                if (! Schema::hasColumn('purchases', 'returned_amount')) {
                    $table->decimal('returned_amount', 12, 2)->default(0)->after('payment_method');
                }
            });
        }
    }

    public function down(): void
    {
        // Columns are kept on rollback to protect purchase history.
    }
};
