<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unit conversion: how many base units one selling unit contains
 * (e.g. 1 crate = 10 kg, 1 dozen = 12 piece, 1 g = 0.001 kg).
 * Resumable: safe on partially migrated databases.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'unit_conversion_factor')) {
            Schema::table('products', function (Blueprint $table) {
                $table->decimal('unit_conversion_factor', 12, 4)->default(1)->after('unit');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'unit_conversion_factor')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('unit_conversion_factor');
            });
        }
    }
};
