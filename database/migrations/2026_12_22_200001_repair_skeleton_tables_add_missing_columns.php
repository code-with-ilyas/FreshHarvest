<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Self-healing repair: if the shop database already contained bare
 * skeleton tables (id + timestamps only, e.g. from `make:model -m`
 * before FreshHarvest was pulled), the create-table migrations were
 * skipped by their hasTable guard and the real columns never arrived
 * (dashboard died on "Unknown column total_amount").
 *
 * This migration adds every missing column to every FreshHarvest
 * table. On a fresh database it is a no-op. Existing data is kept;
 * added columns are nullable or carry the schema default.
 */
return new class extends Migration
{
    /** table => column => [type, length/precision, scale, default] */
    private array $columns = [
        'categories' => [
            'name' => ['string', null, null, ''], 'slug' => ['string', null, null, null],
            'image' => ['string', null, null, null], 'description' => ['text', null, null, null],
            'sort_order' => ['unsignedInteger', null, null, 0], 'is_active' => ['boolean', null, null, true],
            'deleted_at' => ['timestamp', null, null, null],
        ],
        'products' => [
            'category_id' => ['unsignedBigInteger', null, null, null], 'name' => ['string', null, null, ''],
            'sku' => ['string', null, null, null], 'barcode' => ['string', null, null, null],
            'image' => ['string', null, null, null], 'unit' => ['string', 20, null, 'kg'],
            'purchase_price' => ['decimal', 12, 2, 0], 'selling_price' => ['decimal', 12, 2, 0],
            'wholesale_price' => ['decimal', 12, 2, 0], 'retail_price' => ['decimal', 12, 2, 0],
            'current_stock' => ['decimal', 12, 3, 0], 'minimum_stock' => ['decimal', 12, 3, 0],
            'description' => ['text', null, null, null], 'is_active' => ['boolean', null, null, true],
            'deleted_at' => ['timestamp', null, null, null],
        ],
        'suppliers' => [
            'name' => ['string', null, null, ''], 'contact_person' => ['string', null, null, null],
            'phone' => ['string', null, null, null], 'email' => ['string', null, null, null],
            'address' => ['text', null, null, null], 'opening_balance' => ['decimal', 12, 2, 0],
            'current_balance' => ['decimal', 12, 2, 0], 'is_active' => ['boolean', null, null, true],
            'deleted_at' => ['timestamp', null, null, null],
        ],
        'customers' => [
            'name' => ['string', null, null, ''], 'phone' => ['string', null, null, null],
            'email' => ['string', null, null, null], 'address' => ['text', null, null, null],
            'opening_balance' => ['decimal', 12, 2, 0], 'current_balance' => ['decimal', 12, 2, 0],
            'credit_limit' => ['decimal', 12, 2, 0], 'is_active' => ['boolean', null, null, true],
            'deleted_at' => ['timestamp', null, null, null],
        ],
        'purchases' => [
            'supplier_id' => ['unsignedBigInteger', null, null, null], 'invoice_no' => ['string', null, null, null],
            'purchase_date' => ['date', null, null, null], 'subtotal' => ['decimal', 12, 2, 0],
            'transport_cost' => ['decimal', 12, 2, 0], 'loading_cost' => ['decimal', 12, 2, 0],
            'discount' => ['decimal', 12, 2, 0], 'tax_amount' => ['decimal', 12, 2, 0],
            'total_amount' => ['decimal', 12, 2, 0], 'paid_amount' => ['decimal', 12, 2, 0],
            'due_amount' => ['decimal', 12, 2, 0], 'status' => ['string', 30, null, 'completed'],
            'notes' => ['text', null, null, null], 'created_by' => ['unsignedBigInteger', null, null, null],
            'deleted_at' => ['timestamp', null, null, null],
        ],
        'purchase_items' => [
            'purchase_id' => ['unsignedBigInteger', null, null, null], 'product_id' => ['unsignedBigInteger', null, null, null],
            'quantity' => ['decimal', 12, 3, 0], 'rate' => ['decimal', 12, 2, 0], 'total' => ['decimal', 12, 2, 0],
        ],
        'purchase_batches' => [
            'product_id' => ['unsignedBigInteger', null, null, null], 'purchase_item_id' => ['unsignedBigInteger', null, null, null],
            'supplier_id' => ['unsignedBigInteger', null, null, null], 'batch_no' => ['string', null, null, null],
            'purchase_date' => ['date', null, null, null], 'expiry_date' => ['date', null, null, null],
            'quantity_in' => ['decimal', 12, 3, 0], 'quantity_remaining' => ['decimal', 12, 3, 0],
            'unit_cost' => ['decimal', 12, 4, 0],
        ],
        'sales' => [
            'customer_id' => ['unsignedBigInteger', null, null, null], 'invoice_no' => ['string', null, null, null],
            'sale_date' => ['dateTime', null, null, null], 'subtotal' => ['decimal', 12, 2, 0],
            'discount' => ['decimal', 12, 2, 0], 'tax_amount' => ['decimal', 12, 2, 0],
            'total_amount' => ['decimal', 12, 2, 0], 'paid_amount' => ['decimal', 12, 2, 0],
            'due_amount' => ['decimal', 12, 2, 0], 'profit_amount' => ['decimal', 12, 2, 0],
            'payment_method' => ['string', 30, null, 'cash'], 'status' => ['string', 30, null, 'completed'],
            'notes' => ['text', null, null, null], 'created_by' => ['unsignedBigInteger', null, null, null],
            'deleted_at' => ['timestamp', null, null, null],
        ],
        'sale_items' => [
            'sale_id' => ['unsignedBigInteger', null, null, null], 'product_id' => ['unsignedBigInteger', null, null, null],
            'purchase_batch_id' => ['unsignedBigInteger', null, null, null], 'quantity' => ['decimal', 12, 3, 0],
            'rate' => ['decimal', 12, 2, 0], 'cost_rate' => ['decimal', 12, 4, 0],
            'total' => ['decimal', 12, 2, 0], 'profit' => ['decimal', 12, 2, 0],
        ],
        'expense_categories' => [
            'name' => ['string', null, null, ''], 'description' => ['text', null, null, null],
            'is_active' => ['boolean', null, null, true],
        ],
        'expenses' => [
            'expense_category_id' => ['unsignedBigInteger', null, null, null], 'title' => ['string', null, null, ''],
            'amount' => ['decimal', 12, 2, 0], 'expense_date' => ['date', null, null, null],
            'payment_method' => ['string', 30, null, 'cash'], 'notes' => ['text', null, null, null],
            'created_by' => ['unsignedBigInteger', null, null, null], 'deleted_at' => ['timestamp', null, null, null],
        ],
        'stock_movements' => [
            'product_id' => ['unsignedBigInteger', null, null, null], 'purchase_batch_id' => ['unsignedBigInteger', null, null, null],
            'type' => ['string', 30, null, 'adjustment'], 'quantity' => ['decimal', 12, 3, 0],
            'balance_after' => ['decimal', 12, 3, 0], 'unit_cost' => ['decimal', 12, 4, 0],
            'reference_type' => ['string', null, null, null], 'reference_id' => ['unsignedBigInteger', null, null, null],
            'movement_date' => ['dateTime', null, null, null], 'notes' => ['text', null, null, null],
            'created_by' => ['unsignedBigInteger', null, null, null],
        ],
        'wastages' => [
            'product_id' => ['unsignedBigInteger', null, null, null], 'purchase_batch_id' => ['unsignedBigInteger', null, null, null],
            'quantity' => ['decimal', 12, 3, 0], 'reason' => ['string', 50, null, 'other'],
            'cost_amount' => ['decimal', 12, 2, 0], 'wastage_date' => ['date', null, null, null],
            'notes' => ['text', null, null, null], 'created_by' => ['unsignedBigInteger', null, null, null],
            'deleted_at' => ['timestamp', null, null, null],
        ],
        'payments' => [
            'customer_id' => ['unsignedBigInteger', null, null, null], 'supplier_id' => ['unsignedBigInteger', null, null, null],
            'type' => ['string', 30, null, 'customer_receipt'], 'amount' => ['decimal', 12, 2, 0],
            'payment_date' => ['date', null, null, null], 'method' => ['string', 30, null, 'cash'],
            'reference' => ['string', null, null, null], 'notes' => ['text', null, null, null],
            'created_by' => ['unsignedBigInteger', null, null, null], 'deleted_at' => ['timestamp', null, null, null],
        ],
        'employees' => [
            'user_id' => ['unsignedBigInteger', null, null, null], 'name' => ['string', null, null, ''],
            'phone' => ['string', null, null, null], 'email' => ['string', null, null, null],
            'cnic' => ['string', 20, null, null], 'designation' => ['string', null, null, null],
            'joining_date' => ['date', null, null, null], 'salary' => ['decimal', 12, 2, 0],
            'address' => ['text', null, null, null], 'is_active' => ['boolean', null, null, true],
            'deleted_at' => ['timestamp', null, null, null],
        ],
        'attendances' => [
            'employee_id' => ['unsignedBigInteger', null, null, null], 'attendance_date' => ['date', null, null, null],
            'status' => ['string', 20, null, 'present'], 'check_in' => ['time', null, null, null],
            'check_out' => ['time', null, null, null], 'notes' => ['text', null, null, null],
        ],
        'salary_payments' => [
            'employee_id' => ['unsignedBigInteger', null, null, null], 'month' => ['string', 7, null, null],
            'basic_salary' => ['decimal', 12, 2, 0], 'advance_amount' => ['decimal', 12, 2, 0],
            'deduction_amount' => ['decimal', 12, 2, 0], 'net_paid' => ['decimal', 12, 2, 0],
            'payment_date' => ['date', null, null, null], 'method' => ['string', 30, null, 'cash'],
            'notes' => ['text', null, null, null], 'created_by' => ['unsignedBigInteger', null, null, null],
        ],
        'activity_logs' => [
            'user_id' => ['unsignedBigInteger', null, null, null], 'action' => ['string', 80, null, ''],
            'subject_type' => ['string', null, null, null], 'subject_id' => ['unsignedBigInteger', null, null, null],
            'description' => ['string', null, null, null], 'properties' => ['json', null, null, null],
            'ip_address' => ['string', 45, null, null],
        ],
        'settings' => [
            'key' => ['string', null, null, ''], 'value' => ['text', null, null, null],
        ],
        'users' => [
            'is_active' => ['boolean', null, null, true],
        ],
    ];

    public function up(): void
    {
        foreach ($this->columns as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $missing = array_filter(
                $columns,
                fn ($definition, $column) => ! Schema::hasColumn($table, $column),
                ARRAY_FILTER_USE_BOTH
            );

            if ($missing === []) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($missing) {
                foreach ($missing as $column => [$type, $length, $scale, $default]) {
                    $args = array_filter([$column, $length, $scale], fn ($v) => $v !== null);
                    $definition = $blueprint->{$type}(...$args);

                    if ($default === null) {
                        $definition->nullable();
                    } else {
                        $definition->default($default);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        // Repair only: never drop columns that may hold shop data.
    }
};
