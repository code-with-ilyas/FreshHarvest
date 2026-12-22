<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseBatch;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Supplier;
use App\Models\Wastage;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sample trading records for local/demo use ONLY.
 *
 * DatabaseSeeder calls this only when SEED_DEMO=true outside production.
 * It is idempotent: if its demo invoices already exist, it does nothing,
 * so rerunning db:seed never duplicates the sample shop.
 */
class DemoDashboardSeeder extends Seeder
{
    public function run(): void
    {
        if (Sale::query()->where('invoice_no', 'DEMO-SALE-001')->exists()) {
            return;
        }

        DB::transaction(function () {
            $today = CarbonImmutable::today();

            $category = Category::updateOrCreate(
                ['slug' => 'fresh-fruits'],
                ['name' => 'Fresh Fruits', 'is_active' => true]
            );

            $productData = [
                // name, sku, purchase, selling, stock, minimum
                ['Apple', 'DEMO-APPLE', 240, 360, 18, 25],
                ['Banana', 'DEMO-BANANA', 110, 180, 42, 20],
                ['Mango', 'DEMO-MANGO', 320, 520, 8, 15],
                ['Orange', 'DEMO-ORANGE', 160, 260, 65, 25],
                ['Grapes', 'DEMO-GRAPES', 280, 450, 12, 10],
            ];

            $products = collect($productData)->mapWithKeys(function (array $row) use ($category) {
                [$name, $sku, $purchasePrice, $sellingPrice, $stock, $minimum] = $row;
                $product = Product::updateOrCreate(
                    ['sku' => $sku],
                    [
                        'category_id' => $category->id,
                        'name' => $name,
                        'unit' => 'kg',
                        'purchase_price' => $purchasePrice,
                        'selling_price' => $sellingPrice,
                        'retail_price' => $sellingPrice,
                        'wholesale_price' => round($sellingPrice * 0.88, 2),
                        'current_stock' => $stock,
                        'minimum_stock' => $minimum,
                        'is_active' => true,
                    ]
                );

                return [$name => $product];
            });

            $supplier = Supplier::updateOrCreate(
                ['phone' => '0300-1111111'],
                ['name' => 'Demo Fruit Mandi Supplier', 'current_balance' => 18500, 'is_active' => true]
            );
            $secondSupplier = Supplier::updateOrCreate(
                ['phone' => '0300-2222222'],
                ['name' => 'Demo Orchard Supplier', 'current_balance' => 7200, 'is_active' => true]
            );

            $customers = collect([
                ['Demo Cafe Customer', '0321-1111111', 12500],
                ['Demo Juice Bar', '0321-2222222', 8400],
                ['Demo Hotel Kitchen', '0321-3333333', 0],
            ])->map(fn (array $row) => Customer::updateOrCreate(
                ['phone' => $row[1]],
                ['name' => $row[0], 'current_balance' => $row[2], 'credit_limit' => 50000, 'is_active' => true]
            ));

            // Weekly purchases across the last six months, plus one today.
            $purchaseDates = collect();
            for ($date = $today->startOfMonth()->subMonths(5)->addDays(4); $date->lt($today); $date = $date->addDays(7)) {
                $purchaseDates->push($date);
            }
            $purchaseDates->push($today);

            foreach ($purchaseDates as $index => $date) {
                $product = $products->values()[$index % $products->count()];
                $quantity = 45 + (($index % 5) * 5);
                $rate = (float) $product->purchase_price;
                $subtotal = $quantity * $rate;
                $transport = 1200;
                $total = $subtotal + $transport;
                $paid = $index === $purchaseDates->count() - 1 ? max(0, $total - 8900) : $total;

                $purchase = Purchase::create([
                    'supplier_id' => $index % 2 ? $secondSupplier->id : $supplier->id,
                    'invoice_no' => sprintf('DEMO-PUR-%03d', $index + 1),
                    'purchase_date' => $date,
                    'subtotal' => $subtotal,
                    'transport_cost' => $transport,
                    'total_amount' => $total,
                    'paid_amount' => max(0, $paid),
                    'due_amount' => max(0, $total - max(0, $paid)),
                    'status' => 'completed',
                    'notes' => 'Sample demo purchase',
                ]);

                $item = PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'rate' => $rate,
                    'total' => $subtotal,
                ]);

                // Remaining batch quantities match each product's stock.
                if ($index >= $purchaseDates->count() - 2) {
                    // Fresh batches are added below in one consistent set.
                    continue;
                }
                PurchaseBatch::create([
                    'product_id' => $product->id,
                    'purchase_item_id' => $item->id,
                    'supplier_id' => $purchase->supplier_id,
                    'batch_no' => sprintf('DEMO-BATCH-%03d', $index + 1),
                    'purchase_date' => $date,
                    'expiry_date' => $date->addDays(10),
                    'quantity_in' => $quantity,
                    'quantity_remaining' => 0,
                    'unit_cost' => $rate + ($transport / $quantity),
                ]);
            }

            // Current remaining batches: two deliberately need attention
            // (aging Apple, Mango expiring tomorrow) for the alert cards.
            $batchData = [
                ['Apple', 6, 18, 252, 2],
                ['Banana', 1, 42, 116, 6],
                ['Mango', 4, 8, 338, 1],
                ['Orange', 0, 65, 166, 9],
                ['Grapes', 2, 12, 294, 5],
            ];
            foreach ($batchData as $index => [$name, $age, $remaining, $unitCost, $expiryInDays]) {
                $product = $products[$name];
                PurchaseBatch::create([
                    'product_id' => $product->id,
                    'supplier_id' => $supplier->id,
                    'batch_no' => 'DEMO-CURRENT-'.($index + 1),
                    'purchase_date' => $today->subDays($age),
                    'expiry_date' => $today->addDays($expiryInDays),
                    'quantity_in' => $remaining + 20,
                    'quantity_remaining' => $remaining,
                    'unit_cost' => $unitCost,
                ]);
            }

            // One sample sale per day for six months so weekly/monthly
            // charts and profit analysis look like a real trading shop.
            $saleDates = collect();
            for ($date = $today->startOfMonth()->subMonths(5); $date->lte($today); $date = $date->addDay()) {
                $saleDates->push($date);
            }

            foreach ($saleDates as $index => $date) {
                $first = $products->values()[$index % $products->count()];
                $second = $products->values()[($index + 2) % $products->count()];
                $items = [
                    [$first, 6.5 + ($index % 7), (float) $first->selling_price, (float) $first->purchase_price],
                    [$second, 3.25 + ($index % 4), (float) $second->selling_price, (float) $second->purchase_price],
                ];
                $total = collect($items)->sum(fn (array $item) => $item[1] * $item[2]);
                $profit = collect($items)->sum(fn (array $item) => $item[1] * ($item[2] - $item[3]));
                $due = $index === $saleDates->count() - 1 ? 2500 : 0;

                $sale = Sale::create([
                    'customer_id' => $customers[$index % $customers->count()]->id,
                    'invoice_no' => sprintf('DEMO-SALE-%03d', $index + 1),
                    'sale_date' => $date->setTime(11, 30),
                    'subtotal' => $total,
                    'total_amount' => $total,
                    'paid_amount' => $total - $due,
                    'due_amount' => $due,
                    'profit_amount' => $profit,
                    'payment_method' => $due > 0 ? 'credit' : 'cash',
                    'status' => 'completed',
                    'notes' => 'Sample demo sale',
                ]);

                foreach ($items as [$product, $quantity, $rate, $costRate]) {
                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'rate' => $rate,
                        'cost_rate' => $costRate,
                        'total' => $quantity * $rate,
                        'profit' => $quantity * ($rate - $costRate),
                    ]);
                }
            }

            $expenseCategories = collect(['Shop Rent', 'Electricity', 'Transportation', 'Packaging'])
                ->mapWithKeys(fn (string $name) => [
                    $name => ExpenseCategory::updateOrCreate(['name' => $name], ['is_active' => true]),
                ]);

            foreach (range(5, 0) as $monthsAgo) {
                $date = $monthsAgo === 0 ? $today->startOfMonth() : $today->startOfMonth()->subMonths($monthsAgo)->addDays(6);
                Expense::create([
                    'expense_category_id' => $expenseCategories['Shop Rent']->id,
                    'title' => 'Sample shop rent',
                    'amount' => 25000,
                    'expense_date' => $date,
                    'payment_method' => 'bank',
                ]);
                Expense::create([
                    'expense_category_id' => $expenseCategories['Electricity']->id,
                    'title' => 'Sample electricity bill',
                    'amount' => 6500 + ($monthsAgo * 250),
                    'expense_date' => $date,
                    'payment_method' => 'cash',
                ]);
            }
            Expense::create([
                'expense_category_id' => $expenseCategories['Transportation']->id,
                'title' => 'Sample mandi transport',
                'amount' => 800,
                'expense_date' => $today,
                'payment_method' => 'cash',
            ]);
            Expense::create([
                'expense_category_id' => $expenseCategories['Packaging']->id,
                'title' => 'Sample packaging',
                'amount' => 450,
                'expense_date' => $today,
                'payment_method' => 'jazzcash',
            ]);

            Wastage::create([
                'product_id' => $products['Mango']->id,
                'quantity' => 1.5,
                'reason' => 'rotten',
                'cost_amount' => 507,
                'wastage_date' => $today,
                'notes' => 'Sample demo wastage',
            ]);
            Wastage::create([
                'product_id' => $products['Banana']->id,
                'quantity' => 2.25,
                'reason' => 'damaged',
                'cost_amount' => 261,
                'wastage_date' => $today->subDays(2)->max($today->startOfMonth()),
                'notes' => 'Sample demo wastage',
            ]);

            Payment::create([
                'customer_id' => $customers[0]->id,
                'type' => 'customer_receipt',
                'amount' => 5000,
                'payment_date' => $today,
                'method' => 'jazzcash',
                'reference' => 'DEMO-PAY-001',
            ]);
            Payment::create([
                'supplier_id' => $supplier->id,
                'type' => 'supplier_payment',
                'amount' => 10000,
                'payment_date' => $today->subDay(),
                'method' => 'bank',
                'reference' => 'DEMO-PAY-002',
            ]);
            Payment::create([
                'customer_id' => $customers[1]->id,
                'type' => 'customer_receipt',
                'amount' => 3400,
                'payment_date' => $today->subDays(2),
                'method' => 'cash',
                'reference' => 'DEMO-PAY-003',
            ]);
        });
    }
}
