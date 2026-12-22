<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchase_batches')) {
            return;
        }

        Schema::create('purchase_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('batch_no')->nullable();
            $table->date('purchase_date');
            $table->date('expiry_date')->nullable();
            $table->decimal('quantity_in', 12, 3)->default(0);
            $table->decimal('quantity_remaining', 12, 3)->default(0);
            $table->decimal('unit_cost', 12, 4)->default(0); // landed cost per unit
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_batches');
    }
};
