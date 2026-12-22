<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stock_movements')) {
            return;
        }

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30); // purchase, sale, wastage, adjustment, return, transfer
            $table->decimal('quantity', 12, 3); // signed: + in, - out
            $table->decimal('balance_after', 12, 3)->default(0);
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->nullableMorphs('reference');
            $table->dateTime('movement_date');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
