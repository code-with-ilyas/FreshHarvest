<?php

use App\Models\CashReconciliation;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\ExpenseCategorySeeder;
use Database\Seeders\RolePermissionSeeder;

function accountingUser(string $role = 'Manager'): User
{
    test()->seed(RolePermissionSeeder::class);
    $user = User::factory()->create(['is_active' => true]);
    $user->syncRoles([$role]);

    return $user;
}

test('expense categories seed defaults and CRUD with delete block', function () {
    $manager = accountingUser();
    $this->seed(ExpenseCategorySeeder::class);
    $this->seed(ExpenseCategorySeeder::class); // idempotent
    expect(ExpenseCategory::count())->toBe(8)
        ->and(ExpenseCategory::where('name', 'Shop Rent')->exists())->toBeTrue();

    $this->actingAs($manager)->post('/admin/expense-categories', ['name' => 'Generator Fuel'])
        ->assertSessionHas('success');
    $fuel = ExpenseCategory::where('name', 'Generator Fuel')->firstOrFail();

    $rent = ExpenseCategory::where('name', 'Shop Rent')->firstOrFail();
    $this->actingAs($manager)->post('/admin/expenses', [
        'expense_category_id' => $rent->id, 'title' => 'Monthly rent',
        'amount' => 30000, 'expense_date' => today()->toDateString(), 'payment_method' => 'cash',
    ])->assertRedirect('/admin/expenses');

    // Category with expenses cannot be deleted (Super Admin has delete).
    $admin = accountingUser('Super Admin');
    $this->actingAs($admin)->delete("/admin/expense-categories/{$rent->id}")
        ->assertSessionHas('error');
    expect(ExpenseCategory::find($rent->id))->not->toBeNull();

    $this->actingAs($manager)->patch("/admin/expense-categories/{$fuel->id}/toggle-active")
        ->assertSessionHas('success');
    expect($fuel->fresh()->is_active)->toBeFalse();
});

test('expense CRUD with totals and live search', function () {
    $manager = accountingUser();
    $this->seed(ExpenseCategorySeeder::class);
    $electricity = ExpenseCategory::where('name', 'Electricity')->firstOrFail();

    $this->actingAs($manager)->post('/admin/expenses', [
        'expense_category_id' => $electricity->id, 'title' => 'WAPDA bill',
        'amount' => 8500, 'expense_date' => today()->toDateString(),
        'payment_method' => 'bank', 'notes' => 'June bill',
    ])->assertRedirect('/admin/expenses');

    $expense = Expense::firstOrFail();
    $this->actingAs($manager)->get('/admin/expenses')->assertOk()
        ->assertSee('WAPDA bill')->assertSee('Expenses')->assertSee('Rs 8,500.00');
    $this->actingAs($manager)->getJson('/admin/expenses?search=WAPDA', ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()->assertSee('WAPDA bill', false);
    $this->actingAs($manager)->getJson('/admin/expenses?search=nomatch', ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()->assertSee('No expenses found', false);

    $this->actingAs($manager)->put("/admin/expenses/{$expense->id}", [
        'expense_category_id' => $electricity->id, 'title' => 'WAPDA bill corrected',
        'amount' => 8200, 'expense_date' => today()->toDateString(), 'payment_method' => 'cash',
    ])->assertRedirect('/admin/expenses');
    expect((float) $expense->fresh()->amount)->toBe(8200.0)
        ->and($expense->fresh()->payment_method)->toBe('cash');
});

test('cashbook math exact: opening carried, split legs, no double counting', function () {
    $manager = accountingUser();
    $this->seed(ExpenseCategorySeeder::class);
    Setting::set('cash_opening_balance', '10000');
    $customer = Customer::create(['name' => 'Ahmed', 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true]);
    $supplier = Supplier::create(['name' => 'Mandi Supplier', 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true]);
    $yesterday = today()->subDay()->toDateString();
    $today = today()->toDateString();

    // Yesterday: cash sale 5,000 in, cash expense 1,000 out → opening today 14,000.
    Payment::create(['type' => 'customer_receipt', 'amount' => 5000, 'payment_date' => $yesterday, 'method' => 'cash', 'reference' => 'INV-1']);
    Expense::create(['expense_category_id' => ExpenseCategory::first()->id, 'title' => 'Loading', 'amount' => 1000, 'expense_date' => $yesterday, 'payment_method' => 'cash']);

    // Today: split sale cash 3,000 + jazzcash 2,000 (only cash leg counts),
    // ledger customer cash payment 1,500, supplier cash payment 4,000,
    // refund cash 500, cash expense 700, bank expense 9,999 (not cash).
    Payment::create(['customer_id' => $customer->id, 'type' => 'customer_receipt', 'amount' => 3000, 'payment_date' => $today, 'method' => 'cash', 'reference' => 'INV-2']);
    Payment::create(['customer_id' => $customer->id, 'type' => 'customer_receipt', 'amount' => 2000, 'payment_date' => $today, 'method' => 'jazzcash', 'reference' => 'INV-2']);
    Payment::create(['customer_id' => $customer->id, 'type' => 'customer_payment', 'amount' => 1500, 'payment_date' => $today, 'method' => 'cash']);
    Payment::create(['supplier_id' => $supplier->id, 'type' => 'supplier_payment', 'amount' => 4000, 'payment_date' => $today, 'method' => 'cash', 'reference' => 'PUR-1']);
    Payment::create(['customer_id' => $customer->id, 'type' => 'customer_refund', 'amount' => 500, 'payment_date' => $today, 'method' => 'cash']);
    Expense::create(['expense_category_id' => ExpenseCategory::first()->id, 'title' => 'Packaging', 'amount' => 700, 'expense_date' => $today, 'payment_method' => 'cash']);
    Expense::create(['expense_category_id' => ExpenseCategory::first()->id, 'title' => 'Rent bank', 'amount' => 9999, 'expense_date' => $today, 'payment_method' => 'bank']);

    // Opening 14,000 + in 4,500 − out 5,200 = closing 13,300.
    $this->actingAs($manager)->get("/admin/cashbook?date={$today}")->assertOk()
        ->assertSee('Opening Cash')->assertSee('Rs 14,000.00')
        ->assertSee('Rs 4,500.00')->assertSee('Rs 5,200.00')
        ->assertSee('Closing Cash')->assertSee('Rs 13,300.00')
        ->assertSee('Jazzcash');
    $this->actingAs($manager)->get("/admin/cashbook/print?date={$today}")->assertOk()
        ->assertSee('Daily Cashbook')->assertSee('13,300.00');
});

test('reconciliation difference and opening balance save', function () {
    $manager = accountingUser();
    Setting::set('cash_opening_balance', '5000');
    Payment::create(['type' => 'customer_receipt', 'amount' => 2000, 'payment_date' => today()->toDateString(), 'method' => 'cash']);
    // System closing = 7,000. Counted 6,850 → difference −150.
    $this->actingAs($manager)->post('/admin/cashbook/reconciliation', [
        'date' => today()->toDateString(), 'counted_cash' => 6850, 'notes' => 'Short',
    ])->assertSessionHas('success');

    $recon = CashReconciliation::firstOrFail();
    expect((float) $recon->system_closing)->toBe(7000.0)
        ->and((float) $recon->difference)->toBe(-150.0);

    $this->actingAs($manager)->get('/admin/cashbook')->assertOk()
        ->assertSee('Difference')->assertSee('Rs -150.00');

    // Exact count matches.
    $this->actingAs($manager)->post('/admin/cashbook/reconciliation', [
        'date' => today()->toDateString(), 'counted_cash' => 7000,
    ])->assertSessionHas('success');
    expect(CashReconciliation::count())->toBe(1)
        ->and((float) CashReconciliation::first()->difference)->toBe(0.0);
    $this->actingAs($manager)->get('/admin/cashbook')->assertOk()->assertSee('Cash matched');

    $this->actingAs($manager)->post('/admin/cashbook/opening', [
        'date' => today()->toDateString(), 'cash_opening_balance' => 6000,
    ])->assertSessionHas('success');
    expect(Setting::get('cash_opening_balance'))->toBe('6000');
});

test('permission gates: cashier cannot see expenses or cashbook, stock manager cashbook only', function () {
    $cashier = accountingUser('Cashier');
    $this->actingAs($cashier)->get('/admin/expenses')->assertForbidden();
    $this->actingAs($cashier)->get('/admin/cashbook')->assertForbidden();

    $stock = accountingUser('Stock Manager'); // reports.view but no expenses.*
    $this->actingAs($stock)->get('/admin/cashbook')->assertOk();
    $this->actingAs($stock)->get('/admin/expenses')->assertForbidden();
    $this->actingAs($stock)->post('/admin/cashbook/reconciliation', [
        'date' => today()->toDateString(), 'counted_cash' => 0,
    ])->assertForbidden();
});
