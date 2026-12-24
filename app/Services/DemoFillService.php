<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseBatch;
use App\Models\PurchaseItem;
use App\Models\SalaryPayment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Wastage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Fills the shop with ~14 days of realistic, reconciled demo trading
 * (php artisan demo:fill) so every screen can be tested with live-looking
 * numbers. Purchases create FIFO batches with landed cost, sales consume
 * them through StockService (exact COGS/profit), balances, ledger, cashbook
 * and dashboard all reconcile because the same rules as the controllers
 * are applied — only the dates are spread over the past two weeks.
 *
 * Safety: refuses when real (non-demo) trading exists. Demo records are
 * marked (invoice prefix DEMO-FILL-, notes DEMO-FILL, SKU DEMO-FILL-).
 * --force first lists, then removes ONLY demo-marked data and refills.
 */
class DemoFillService
{
    public const MARKER = 'DEMO-FILL';

    public function __construct(private StockService $stock) {}

    /** @return array<string,int> counts of existing demo / real trading */
    public function existingState(): array
    {
        $fillSales = Sale::withTrashed()->where('invoice_no', 'like', self::MARKER.'%')->count();
        $demoSales = Sale::withTrashed()->where('invoice_no', 'like', 'DEMO%')->count();
        $fillPurchases = Purchase::withTrashed()->where('invoice_no', 'like', self::MARKER.'%')->count();
        $demoPurchases = Purchase::withTrashed()->where('invoice_no', 'like', 'DEMO%')->count();

        return [
            'fill_sales' => $fillSales,
            'fill_purchases' => $fillPurchases,
            'demo_sales' => $demoSales,
            'demo_purchases' => $demoPurchases,
            'real_sales' => Sale::withTrashed()->count() - $demoSales,
            'real_purchases' => Purchase::withTrashed()->count() - $demoPurchases,
        ];
    }

    public function fill(bool $force, callable $line): array
    {
        $state = $this->existingState();
        if ($state['real_sales'] > 0 || $state['real_purchases'] > 0) {
            throw new RuntimeException(
                "Real trading data exists ({$state['real_sales']} sales, {$state['real_purchases']} purchases). "
                .'demo:fill will not touch a live shop. '
                .'Dry-fruit catalogue chahiye to chalain: php artisan shop:dry-fruits (pehle list, phir --force) — sales/customers mehfooz rahenge.'
            );
        }
        if (($state['fill_sales'] > 0 || $state['fill_purchases'] > 0) && ! $force) {
            throw new RuntimeException(
                "Demo data already present ({$state['fill_sales']} sales, {$state['fill_purchases']} purchases). "
                .'Run with --force to remove demo data and refill.'
            );
        }
        // Legacy demo-seeder data (DEMO-SALE-001 etc.) is demo too: it is
        // listed and replaced automatically so a plain demo:fill just works
        // on an install that ran db:seed with SEED_DEMO=true.
        $legacyOnly = $state['fill_sales'] === 0 && $state['fill_purchases'] === 0
            && ($state['demo_sales'] > 0 || $state['demo_purchases'] > 0);

        return DB::transaction(function () use ($force, $legacyOnly, $line) {
            if ($force || $legacyOnly) {
                $removed = $this->clearDemo($line);
                $line("Removed demo data: {$removed}");
            }

            mt_srand(20261222);
            $user = User::query()->orderBy('id')->first()
                ?? User::create([
                    'name' => 'Demo Owner', 'email' => 'owner@freshharvest.local',
                    'password' => bcrypt('password'), 'is_active' => true,
                ]);
            $today = CarbonImmutable::today();

            [$categories, $products] = $this->masterData();
            $suppliers = $this->suppliers();
            $customers = $this->customers();
            $employees = $this->employees($today);
            if ((float) (Setting::get('cash_opening_balance', '0') ?: 0) <= 0) {
                Setting::set('cash_opening_balance', '25000');
            }

            $counts = ['purchases' => 0, 'sales' => 0, 'wastages' => 0, 'expenses' => 0, 'payments' => 0];

            // Purchases on day -13, -10, -7, -4, -1 and today.
            foreach ([13, 10, 7, 4, 1, 0] as $i => $daysAgo) {
                $date = $today->subDays($daysAgo);
                $lines = [];
                foreach ($products as $p) {
                    // Big opening purchase, then top-ups.
                    $qty = $i === 0 ? $this->qtyFor($p, 70, 110) : $this->qtyFor($p, 12, 28);
                    $rate = round((float) $p->purchase_price * (0.94 + mt_rand(0, 12) / 100), 2);
                    $lines[] = ['product' => $p, 'quantity' => $qty, 'rate' => $rate];
                }
                $this->purchase($suppliers[$i % count($suppliers)], $lines, $date, $user, $i);
                $counts['purchases']++;
            }

            // Sales every day for 14 days.
            $methods = ['cash', 'cash', 'cash', 'jazzcash', 'easypaisa', 'bank'];
            for ($daysAgo = 13; $daysAgo >= 0; $daysAgo--) {
                $date = $today->subDays($daysAgo);
                $saleCount = $daysAgo === 0 ? 7 : mt_rand(4, 6);
                for ($s = 0; $s < $saleCount; $s++) {
                    $items = [];
                    $pool = $products;
                    shuffle($pool);
                    foreach (array_slice($pool, 0, mt_rand(1, 3)) as $p) {
                        $items[] = ['product' => $p, 'quantity' => $this->saleQty($p)];
                    }
                    $customer = mt_rand(1, 100) <= 45 ? $customers[mt_rand(0, count($customers) - 1)] : null;
                    $this->sale($items, $customer, $date->setTime(mt_rand(9, 20), mt_rand(0, 59)), $user, $methods, $counts);
                    $counts['sales']++;
                }

                // Daily-ish expenses.
                if ($daysAgo % 2 === 0) {
                    $this->expense($date, $user);
                    $counts['expenses']++;
                }
                // Wastage a few times.
                if (in_array($daysAgo, [11, 8, 5, 2, 0], true)) {
                    $p = $products[mt_rand(0, count($products) - 1)];
                    $this->stock->recordWastage($p->id, $this->saleQty($p), ['rotten', 'damaged', 'unsold'][mt_rand(0, 2)],
                        self::MARKER, $date->toDateString(), null, $user->id);
                    Wastage::where('notes', self::MARKER)->update(['created_at' => $date, 'updated_at' => $date]);
                    StockMovement::where('type', 'wastage')->where('notes', 'like', '%'.self::MARKER.'%')
                        ->update(['movement_date' => $date]);
                    $counts['wastages']++;
                }
            }

            // Customer + supplier payments during the period.
            foreach ($customers as $i => $customer) {
                $customer->refresh();
                $pay = round(min((float) $customer->current_balance * 0.6, mt_rand(2000, 9000)), 2);
                if ($pay > 0) {
                    $this->customerPayment($customer, $pay, $today->subDays(mt_rand(0, 5)), $user);
                    $counts['payments']++;
                }
            }
            foreach ($suppliers as $supplier) {
                $supplier->refresh();
                $pay = round(min((float) $supplier->current_balance * 0.55, mt_rand(15000, 45000)), 2);
                if ($pay > 0) {
                    Payment::create([
                        'supplier_id' => $supplier->id, 'type' => 'supplier_payment', 'amount' => $pay,
                        'payment_date' => $today->subDays(mt_rand(0, 4))->toDateString(),
                        'method' => ['cash', 'bank'][mt_rand(0, 1)], 'reference' => self::MARKER,
                        'notes' => self::MARKER, 'created_by' => $user->id,
                    ]);
                    $supplier->update(['current_balance' => round((float) $supplier->current_balance - $pay, 2)]);
                    $counts['payments']++;
                }
            }

            $this->attendanceAndSalaries($employees, $today);

            $counts['products'] = count($products);
            $counts['customers'] = count($customers);
            $counts['suppliers'] = count($suppliers);
            $counts['employees'] = count($employees);

            return $counts;
        });
    }

    private function qtyFor(Product $p, int $min, int $max): float
    {
        return $p->unit === 'dozen' ? (float) mt_rand(8, 16) : (float) mt_rand($min, $max);
    }

    private function saleQty(Product $p): float
    {
        if ($p->unit === 'dozen') {
            return (float) mt_rand(12, 60); // pieces (base unit)
        }
        if ($p->unit === 'piece') {
            return (float) mt_rand(1, 4);
        }

        return [0.25, 0.5, 0.75, 1, 1.5, 1.75, 2, 2.5, 3, 5][mt_rand(0, 9)];
    }

    private function masterData(): array
    {
        $cats = [];
        foreach ([['Kaju Pista', 'kaju-pista'], ['Badam Akhrot', 'badam-akhrot'], ['Khajoor Kishmish', 'khajoor-kishmish']] as [$name, $slug]) {
            $cats[$slug] = Category::updateOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);
        }
        // name, cat, unit, factor, purchase, retail
        $rows = [
            ['Kaju', 'kaju-pista', 'kg', 1, 2600, 3400],
            ['Pista', 'kaju-pista', 'kg', 1, 3200, 4200],
            ['Badam', 'badam-akhrot', 'kg', 1, 2200, 3000],
            ['Akhrot', 'badam-akhrot', 'kg', 1, 1400, 2000],
            ['Kishmish', 'khajoor-kishmish', 'kg', 1, 700, 1000],
            ['Khajoor', 'khajoor-kishmish', 'kg', 1, 600, 900],
            ['Anjeer', 'khajoor-kishmish', 'kg', 1, 1800, 2600],
            ['Chilgoza', 'kaju-pista', 'kg', 1, 6000, 8000],
            ['Moongphali', 'badam-akhrot', 'kg', 1, 500, 750],
            ['Mix Dry Fruit', 'kaju-pista', 'kg', 1, 2400, 3300],
        ];
        $products = [];
        foreach ($rows as $i => [$name, $cat, $unit, $factor, $buy, $sell]) {
            $products[] = Product::updateOrCreate(
                ['sku' => self::MARKER.'-'.strtoupper($name)],
                [
                    'category_id' => $cats[$cat]->id, 'name' => $name,
                    'barcode' => '890'.str_pad((string) (100000 + $i), 6, '0', STR_PAD_LEFT),
                    'unit' => $unit, 'unit_conversion_factor' => $factor,
                    'purchase_price' => $buy, 'selling_price' => $sell, 'retail_price' => $sell,
                    'wholesale_price' => round($sell * 0.88, 2),
                    'minimum_stock' => 5,
                    'description' => self::MARKER, 'is_active' => true,
                ]
            );
        }

        return [$cats, $products];
    }

    private function suppliers(): array
    {
        $out = [];
        foreach ([
            ['Al-Madina Dry Fruit Mandi', 'Haji Sahab', '0300-9900001'],
            ['Khattak Dry Fruit Wholesale', 'Imran Bhai', '0300-9900002'],
            ['City Dry Fruit Traders', 'Shahid', '0300-9900003'],
        ] as [$name, $person, $phone]) {
            $out[] = Supplier::updateOrCreate(['phone' => $phone], [
                'name' => $name, 'contact_person' => $person, 'address' => 'Dry Fruit Mandi',
                'opening_balance' => 0, 'is_active' => true,
            ]);
        }

        return $out;
    }

    private function customers(): array
    {
        $out = [];
        foreach ([
            ['Ahmed Raza', '0321-9900001', 5000], ['Bilal Hussain', '0321-9900002', 0],
            ['Usman Ghani', '0321-9900003', 8000], ['Hotel Pearl', '0321-9900004', 0],
            ['Fatima Noor', '0321-9900005', 3000],
        ] as [$name, $phone, $opening]) {
            $c = Customer::updateOrCreate(['phone' => $phone], [
                'name' => $name, 'address' => 'Demo Town', 'opening_balance' => $opening,
                'credit_limit' => 100000, 'is_active' => true,
            ]);
            if ((float) $c->current_balance === 0.0 && $opening > 0) {
                $c->update(['current_balance' => $opening]);
            }
            $out[] = $c;
        }

        return $out;
    }

    private function employees(CarbonImmutable $today): array
    {
        $out = [];
        foreach ([
            ['Ali Cashier', 'Cashier', 45000], ['Hassan Stock', 'Stock Manager', 50000],
            ['Kamran Helper', 'Helper', 35000], ['Naveed Driver', 'Driver', 40000],
        ] as $i => [$name, $role, $salary]) {
            $out[] = Employee::updateOrCreate(['phone' => '0333-990000'.($i + 1)], [
                'name' => $name, 'designation' => $role, 'salary' => $salary,
                'joining_date' => $today->subMonths(6)->toDateString(), 'is_active' => true,
            ]);
        }

        return $out;
    }

    private function purchase(Supplier $supplier, array $lines, CarbonImmutable $date, User $user, int $seq): void
    {
        $supplier = Supplier::whereKey($supplier->id)->lockForUpdate()->firstOrFail();
        $subtotal = 0.0;
        $resolved = [];
        foreach ($lines as $row) {
            $p = Product::whereKey($row['product']->id)->lockForUpdate()->firstOrFail();
            $baseQty = $p->toBaseQuantity($row['quantity']);
            $lineTotal = round($row['quantity'] * $row['rate'], 2);
            $subtotal = round($subtotal + $lineTotal, 2);
            $resolved[] = compact('p', 'baseQty', 'lineTotal') + $row;
        }
        $transport = mt_rand(1500, 4000);
        $loading = mt_rand(500, 1500);
        $total = round($subtotal + $transport + $loading, 2);
        $paid = round($total * [0.5, 0.7, 1.0, 0.4][mt_rand(0, 3)], 2);
        $due = round($total - $paid, 2);
        $invoice = self::MARKER.'-PUR-'.str_pad((string) ($seq + 1), 3, '0', STR_PAD_LEFT);

        $purchase = Purchase::create([
            'supplier_id' => $supplier->id, 'invoice_no' => $invoice,
            'purchase_date' => $date->toDateString(), 'subtotal' => $subtotal,
            'transport_cost' => $transport, 'loading_cost' => $loading, 'discount' => 0, 'tax_amount' => 0,
            'total_amount' => $total, 'paid_amount' => $paid, 'due_amount' => $due,
            'payment_method' => 'cash', 'status' => 'completed', 'notes' => self::MARKER,
            'created_by' => $user->id, 'created_at' => $date, 'updated_at' => $date,
        ]);
        $extra = $transport + $loading;
        foreach ($resolved as $line) {
            $share = $subtotal > 0 ? round($extra * ($line['lineTotal'] / $subtotal), 2) : 0;
            $landed = $line['baseQty'] > 0 ? round(($line['lineTotal'] + $share) / $line['baseQty'], 4) : 0;
            $item = PurchaseItem::create([
                'purchase_id' => $purchase->id, 'product_id' => $line['p']->id,
                'quantity' => $line['quantity'], 'unit' => $line['p']->unit,
                'base_quantity' => $line['baseQty'], 'landed_unit_cost' => $landed,
                'rate' => $line['rate'], 'total' => $line['lineTotal'],
            ]);
            $batch = PurchaseBatch::create([
                'product_id' => $line['p']->id, 'purchase_item_id' => $item->id, 'supplier_id' => $supplier->id,
                'batch_no' => $invoice.'-'.$item->id, 'purchase_date' => $date->toDateString(),
                'quantity_in' => $line['baseQty'], 'quantity_remaining' => $line['baseQty'], 'unit_cost' => $landed,
            ]);
            $line['p']->update(['current_stock' => round((float) $line['p']->current_stock + $line['baseQty'], 3)]);
            StockMovement::create([
                'product_id' => $line['p']->id, 'purchase_batch_id' => $batch->id, 'type' => 'purchase',
                'quantity' => $line['baseQty'], 'balance_after' => $line['p']->current_stock,
                'unit_cost' => $landed, 'reference_type' => Purchase::class, 'reference_id' => $purchase->id,
                'movement_date' => $date, 'notes' => self::MARKER, 'created_by' => $user->id,
            ]);
        }
        if ($due > 0) {
            $supplier->update(['current_balance' => round((float) $supplier->current_balance + $due, 2)]);
        }
        if ($paid > 0) {
            Payment::create([
                'supplier_id' => $supplier->id, 'type' => 'supplier_payment', 'amount' => $paid,
                'payment_date' => $date->toDateString(), 'method' => 'cash', 'reference' => $invoice,
                'notes' => self::MARKER, 'created_by' => $user->id,
            ]);
        }
    }

    private function sale(array $items, ?Customer $customer, CarbonImmutable $at, User $user, array $methods, array &$counts): void
    {
        $lines = [];
        $subtotal = 0.0;
        foreach ($items as $row) {
            $p = Product::whereKey($row['product']->id)->lockForUpdate()->firstOrFail();
            $qty = min($row['quantity'], (float) $p->current_stock);
            if ($qty <= 0) {
                continue;
            }
            $factor = (float) ($p->unit_conversion_factor ?: 1);
            $rate = round(((float) ($p->retail_price ?: $p->selling_price)) / $factor, 2);
            $total = round($qty * $rate, 2);
            $subtotal = round($subtotal + $total, 2);
            $lines[] = ['product' => $p, 'quantity' => $qty, 'rate' => $rate, 'total' => $total];
        }
        if (! $lines) {
            return;
        }
        $discount = mt_rand(1, 100) <= 20 ? round($subtotal * 0.05, 2) : 0.0;
        $total = round($subtotal - $discount, 2);

        // Payment pattern: full, split, or partial credit (customer only).
        $payments = [];
        $roll = mt_rand(1, 100);
        if ($customer && $roll <= 30) {
            $paidPart = round($total * [0, 0.5, 0.7][mt_rand(0, 2)], 2);
            if ($paidPart > 0) {
                $payments[] = ['method' => 'cash', 'amount' => $paidPart];
            }
        } elseif ($roll <= 50) {
            $first = round($total * 0.6, 2);
            $payments[] = ['method' => 'cash', 'amount' => $first];
            $payments[] = ['method' => 'jazzcash', 'amount' => round($total - $first, 2)];
        } else {
            $payments[] = ['method' => $methods[mt_rand(0, count($methods) - 1)], 'amount' => $total];
        }
        $paid = round(collect($payments)->sum('amount'), 2);
        $due = round($total - $paid, 2);
        if ($due > 0 && ! $customer) {
            $payments = [['method' => 'cash', 'amount' => $total]];
            $paid = $total;
            $due = 0.0;
        }

        $invoice = self::MARKER.'-'.str_pad((string) (Sale::withTrashed()->count() + 1), 5, '0', STR_PAD_LEFT);
        $sale = Sale::create([
            'customer_id' => $customer?->id, 'invoice_no' => $invoice, 'sale_date' => $at,
            'subtotal' => $subtotal, 'discount' => $discount, 'tax_amount' => 0,
            'total_amount' => $total, 'paid_amount' => $paid, 'due_amount' => $due, 'profit_amount' => 0,
            'payment_method' => $due >= $total && $total > 0 ? 'credit'
                : (count($payments) > 1 ? 'split' : ($payments[0]['method'] ?? 'cash')),
            'price_type' => 'retail', 'status' => 'completed', 'notes' => self::MARKER,
            'created_by' => $user->id, 'created_at' => $at, 'updated_at' => $at,
        ]);
        $cogs = 0.0;
        foreach ($lines as $line) {
            foreach ($this->stock->sell($line['product'], $line['quantity'], $sale->id, $invoice, $user->id) as $alloc) {
                $itemTotal = round($alloc['quantity'] * $line['rate'], 2);
                $share = $subtotal > 0 ? round($discount * $itemTotal / $subtotal, 2) : 0;
                $cogs = round($cogs + $alloc['cogs'], 2);
                SaleItem::create([
                    'sale_id' => $sale->id, 'product_id' => $line['product']->id,
                    'purchase_batch_id' => $alloc['batch']?->id, 'quantity' => $alloc['quantity'],
                    'rate' => $line['rate'], 'cost_rate' => $alloc['unit_cost'], 'total' => $itemTotal,
                    'profit' => round($itemTotal - $share - $alloc['cogs'], 2),
                ]);
            }
        }
        StockMovement::where('reference_type', Sale::class)->where('reference_id', $sale->id)
            ->update(['movement_date' => $at]);
        $sale->update(['profit_amount' => round($total - $cogs, 2)]);
        foreach ($payments as $pay) {
            Payment::create([
                'customer_id' => $customer?->id, 'type' => 'customer_receipt', 'amount' => $pay['amount'],
                'payment_date' => $at->toDateString(), 'method' => $pay['method'], 'reference' => $invoice,
                'notes' => self::MARKER, 'created_by' => $user->id,
            ]);
            $counts['payments']++;
        }
        if ($customer && $due > 0) {
            $customer->refresh();
            $customer->update(['current_balance' => round((float) $customer->current_balance + $due, 2)]);
        }
    }

    private function customerPayment(Customer $customer, float $amount, CarbonImmutable $date, User $user): void
    {
        Payment::create([
            'customer_id' => $customer->id, 'type' => 'customer_payment', 'amount' => $amount,
            'payment_date' => $date->toDateString(), 'method' => ['cash', 'jazzcash', 'bank'][mt_rand(0, 2)],
            'reference' => self::MARKER, 'notes' => self::MARKER, 'created_by' => $user->id,
        ]);
        $customer->update(['current_balance' => round((float) $customer->current_balance - $amount, 2)]);
    }

    private function expense(CarbonImmutable $date, User $user): void
    {
        $rows = [
            ['Transportation', 'Mandi transport', 1500, 3500], ['Packaging', 'Bags and crates', 600, 1800],
            ['Loading Charges', 'Loading labour', 800, 2000], ['Electricity', 'Electricity bill', 4000, 9000],
            ['Other Expenses', 'Shop supplies', 300, 1200], ['Maintenance', 'Fridge service', 2000, 5000],
        ];
        [$catName, $title, $min, $max] = $rows[mt_rand(0, count($rows) - 1)];
        $cat = ExpenseCategory::firstOrCreate(['name' => $catName], ['is_active' => true]);
        Expense::create([
            'expense_category_id' => $cat->id, 'title' => $title.' ('.self::MARKER.')',
            'amount' => mt_rand($min, $max), 'expense_date' => $date->toDateString(),
            'payment_method' => 'cash', 'notes' => self::MARKER, 'created_by' => $user->id,
        ]);
    }

    private function attendanceAndSalaries(array $employees, CarbonImmutable $today): void
    {
        foreach ($employees as $emp) {
            for ($d = 13; $d >= 0; $d--) {
                $date = $today->subDays($d);
                Attendance::updateOrCreate(
                    ['employee_id' => $emp->id, 'attendance_date' => $date->toDateString()],
                    ['status' => mt_rand(1, 100) <= 88 ? 'present' : ['absent', 'half_day', 'leave'][mt_rand(0, 2)],
                        'check_in' => '09:00', 'check_out' => '21:00']
                );
            }
            $advance = [0, 5000, 8000, 0][mt_rand(0, 3)];
            if ($advance > 0) {
                SalaryPayment::create([
                    'employee_id' => $emp->id, 'type' => 'advance', 'month' => $today->format('Y-m'),
                    'basic_salary' => $emp->salary, 'advance_amount' => $advance, 'deduction_amount' => 0,
                    'net_paid' => $advance, 'payment_date' => $today->subDays(6)->toDateString(),
                    'payment_method' => 'cash', 'notes' => self::MARKER,
                ]);
            }
            $prevAdvance = mt_rand(0, 1) ? 5000 : 0;
            SalaryPayment::create([
                'employee_id' => $emp->id, 'type' => 'salary', 'month' => $today->subMonth()->format('Y-m'),
                'basic_salary' => $emp->salary, 'advance_amount' => $prevAdvance, 'deduction_amount' => 0,
                'net_paid' => (float) $emp->salary - $prevAdvance,
                'payment_date' => $today->subDays(12)->toDateString(),
                'payment_method' => 'cash', 'notes' => self::MARKER,
            ]);
        }
    }

    /** Remove only demo-marked data (caller proved no real trading). */
    private function clearDemo(callable $line): string
    {
        $counts = [
            'sales' => Sale::withTrashed()->where('invoice_no', 'like', 'DEMO%')->count(),
            'purchases' => Purchase::withTrashed()->where('invoice_no', 'like', 'DEMO%')->count(),
            'payments' => Payment::where('notes', self::MARKER)->orWhere('reference', 'like', 'DEMO%')->count(),
            'wastages' => Wastage::where('notes', self::MARKER)->count(),
            'expenses' => Expense::where('notes', self::MARKER)->count(),
        ];
        $line('Demo data found: '.json_encode($counts));

        $saleIds = Sale::withTrashed()->where('invoice_no', 'like', 'DEMO%')->pluck('id');
        SaleItem::whereIn('sale_id', $saleIds)->delete();
        StockMovement::where('reference_type', Sale::class)->whereIn('reference_id', $saleIds)->delete();
        Sale::withTrashed()->whereIn('id', $saleIds)->forceDelete();

        $purchaseIds = Purchase::withTrashed()->where('invoice_no', 'like', 'DEMO%')->pluck('id');
        PurchaseBatch::whereIn('purchase_item_id', PurchaseItem::whereIn('purchase_id', $purchaseIds)->pluck('id'))->delete();
        PurchaseItem::whereIn('purchase_id', $purchaseIds)->delete();
        StockMovement::where('reference_type', Purchase::class)->whereIn('reference_id', $purchaseIds)->delete();
        Purchase::withTrashed()->whereIn('id', $purchaseIds)->forceDelete();

        Wastage::where('notes', self::MARKER)->orWhere('notes', 'like', 'Sample demo%')->delete();
        StockMovement::where('type', 'wastage')->where('notes', 'like', '%'.self::MARKER.'%')->delete();
        Expense::where('notes', self::MARKER)->orWhere('title', 'like', 'Sample %')->delete();
        PurchaseBatch::where('batch_no', 'like', 'DEMO%')->delete();
        Payment::where('notes', self::MARKER)->orWhere('reference', 'like', 'DEMO%')->delete();
        SalaryPayment::where('notes', self::MARKER)->delete();
        Attendance::whereIn('employee_id', Employee::where('phone', 'like', '0333-99000%')->pluck('id'))->delete();

        // Reset demo master balances/stock; keep master rows for refill.
        Product::where('sku', 'like', 'DEMO%')->update(['current_stock' => 0]);
        Customer::where('phone', 'like', '0321-99000%')->each(fn ($c) => $c->update(['current_balance' => $c->opening_balance]));
        Supplier::where('phone', 'like', '0300-99000%')->update(['current_balance' => 0]);
        // Old demo seeder leftovers (DEMO-APPLE, FRUIT-APPLE etc.): trading
        // is cleared above, so remove them to avoid duplicate dry fruit names.
        $legacy = Product::where(fn ($q) => $q->where('sku', 'like', 'DEMO-%')->orWhere('sku', 'like', 'FRUIT-%')->orWhere('sku', 'like', 'DRY-%'))
            ->where('sku', 'not like', self::MARKER.'%')->get();
        foreach ($legacy as $product) {
            SaleItem::where('product_id', $product->id)->delete();
            PurchaseItem::where('product_id', $product->id)->delete();
            Wastage::withTrashed()->where('product_id', $product->id)->forceDelete();
            StockMovement::where('product_id', $product->id)->delete();
            PurchaseBatch::where('product_id', $product->id)->delete();
            $product->forceDelete();
        }

        return json_encode($counts);
    }
}
