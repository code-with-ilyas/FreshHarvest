<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sales') && ! Schema::hasColumn('sales', 'returned_amount')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->decimal('returned_amount', 12, 2)->default(0);
                $table->string('price_type', 20)->default('retail');
            });
        }
        if (Schema::hasTable('sale_items') && ! Schema::hasColumn('sale_items', 'returned_quantity')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->decimal('returned_quantity', 12, 3)->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sales') && Schema::hasColumn('sales', 'returned_amount')) {
            Schema::table('sales', fn (Blueprint $t) => $t->dropColumn(['returned_amount', 'price_type']));
        }
        if (Schema::hasTable('sale_items') && Schema::hasColumn('sale_items', 'returned_quantity')) {
            Schema::table('sale_items', fn (Blueprint $t) => $t->dropColumn('returned_quantity'));
        }
    }
};
