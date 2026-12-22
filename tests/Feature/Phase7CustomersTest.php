<?php

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

function customerUser(string $role = 'Manager'): User
{
    test()->seed(RolePermissionSeeder::class);
    $user = User::factory()->create(['is_active' => true]);
    $user->syncRoles([$role]);

    return $user;
}

test('customer CRUD with opening balance, credit limit, search and receivable total', function () {
    $manager = customerUser();

    $this->actingAs($manager)->post('/admin/customers', [
        'name' => 'Ahmed Raza', 'phone' => '0300-1234567', 'address' => 'Main Bazaar',
        'opening_balance' => 2500, 'credit_limit' => 10000, 'is_active' => 1,
    ])->assertRedirect('/admin/customers');

    $customer = Customer::where('name', 'Ahmed Raza')->firstOrFail();
    expect((float) $customer->current_balance)->toBe(2500.0)
        ->and((float) $customer->credit_limit)->toBe(10000.0);

    $this->actingAs($manager)->get('/admin/customers')->assertOk()
        ->assertSee('Ahmed Raza')->assertSee('Total Receivable')
        ->assertSee('Rs 2,500.00');
    $this->actingAs($manager)->getJson('/admin/customers?search=Ahmed', ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()->assertSee('Ahmed Raza', false);
    $this->actingAs($manager)->getJson('/admin/customers?search=nomatch', ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()->assertSee('No customers found', false);

    // Opening balance edit shifts current balance by the same delta.
    $this->actingAs($manager)->put("/admin/customers/{$customer->id}", [
        'name' => 'Ahmed Raza', 'phone' => '0300-1234567',
        'opening_balance' => 3000, 'credit_limit' => 10000, 'is_active' => 1,
    ])->assertRedirect('/admin/customers');
    expect((float) $customer->fresh()->current_balance)->toBe(3000.0);

    // Delete blocked while a balance exists; deactivate instead.
    // (Manager has no customers.delete, so use Super Admin.)
    $admin = customerUser('Super Admin');
    $this->actingAs($admin)->delete("/admin/customers/{$customer->id}")
        ->assertSessionHas('error');
    expect(Customer::find($customer->id))->not->toBeNull();

    $this->actingAs($manager)->patch("/admin/customers/{$customer->id}/toggle-active")
        ->assertSessionHas('success');
    expect($customer->fresh()->is_active)->toBeFalse();

    // Clean customer (no history, no balance) can be deleted by Super Admin.
    $clean = Customer::create(['name' => 'Clean', 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true]);
    $this->actingAs($admin)->delete("/admin/customers/{$clean->id}")->assertSessionHas('success');
    expect(Customer::find($clean->id))->toBeNull();
});

test('receive payment reduces balance and overpayment is blocked', function () {
    $cashier = customerUser('Cashier');
    $customer = Customer::create([
        'name' => 'Bilal', 'phone' => '0321-7654321',
        'opening_balance' => 4000, 'current_balance' => 4000, 'is_active' => true,
    ]);

    $this->actingAs($cashier)->post("/admin/customers/{$customer->id}/payments", [
        'amount' => 1500, 'payment_date' => now()->toDateString(), 'method' => 'jazzcash',
        'reference' => 'JC-123',
    ])->assertSessionHas('success');
    expect((float) $customer->fresh()->current_balance)->toBe(2500.0);
    $this->assertDatabaseHas('payments', [
        'customer_id' => $customer->id, 'type' => 'customer_payment',
        'amount' => 1500, 'method' => 'jazzcash',
    ]);

    // More than the balance: blocked, balance unchanged, no payment row.
    $this->actingAs($cashier)->post("/admin/customers/{$customer->id}/payments", [
        'amount' => 2500.01, 'payment_date' => now()->toDateString(), 'method' => 'cash',
    ])->assertSessionHas('error');
    expect((float) $customer->fresh()->current_balance)->toBe(2500.0)
        ->and(Payment::where('customer_id', $customer->id)->count())->toBe(1);

    // Exact balance payment clears the udhar.
    $this->actingAs($cashier)->post("/admin/customers/{$customer->id}/payments", [
        'amount' => 2500, 'payment_date' => now()->toDateString(), 'method' => 'bank',
    ])->assertSessionHas('success');
    expect((float) $customer->fresh()->current_balance)->toBe(0.0);
});

test('ledger running balance reconciles sales, returns, receipts, refunds and payments', function () {
    $manager = customerUser();
    $customer = Customer::create([
        'name' => 'Chaudhry', 'phone' => '0301-1112233',
        'opening_balance' => 1000, 'current_balance' => 2000, 'is_active' => true,
    ]);

    // Sale 5,000, paid 2,000 at POS, due 3,000; return 500 reduces due.
    $sale = Sale::create([
        'customer_id' => $customer->id, 'invoice_no' => 'INV-TEST-1',
        'sale_date' => now()->subDays(2), 'subtotal' => 5000, 'total_amount' => 5000,
        'paid_amount' => 2000, 'due_amount' => 2500, 'returned_amount' => 500,
        'status' => 'partial_return',
    ]);
    Payment::create([
        'customer_id' => $customer->id, 'type' => 'customer_receipt', 'amount' => 2000,
        'payment_date' => now()->subDays(2)->toDateString(), 'method' => 'cash',
        'reference' => 'INV-TEST-1',
    ]);
    // Ledger payment 1,500. Balance: 1000 + 5000 - 500 - 2000 - 1500 = 2000.
    Payment::create([
        'customer_id' => $customer->id, 'type' => 'customer_payment', 'amount' => 1500,
        'payment_date' => now()->subDay()->toDateString(), 'method' => 'easypaisa',
    ]);

    $this->actingAs($manager)->get("/admin/customers/{$customer->id}")->assertOk()
        ->assertSee('Opening Balance')
        ->assertSee('Sale INV-TEST-1')
        ->assertSee('Sale return INV-TEST-1')
        ->assertSee('Ledger matches balance')
        ->assertSee('Rs 2,000.00')
        ->assertSee('wa.me/923011112233', false);

    $this->actingAs($manager)->get("/admin/customers/{$customer->id}/statement")->assertOk()
        ->assertSee('Customer Statement')
        ->assertSee('Chaudhry')
        ->assertSee('Total Debit')
        ->assertSee('Rs 2,000.00');
});

test('refund ledger entry keeps balance at zero after fully paid sale return', function () {
    $manager = customerUser();
    $customer = Customer::create([
        'name' => 'Danish', 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true,
    ]);
    Sale::create([
        'customer_id' => $customer->id, 'invoice_no' => 'INV-TEST-2',
        'sale_date' => now()->subDay(), 'subtotal' => 1000, 'total_amount' => 1000,
        'paid_amount' => 1000, 'due_amount' => 0, 'returned_amount' => 300,
        'status' => 'partial_return',
    ]);
    Payment::create([
        'customer_id' => $customer->id, 'type' => 'customer_receipt', 'amount' => 1000,
        'payment_date' => now()->subDay()->toDateString(), 'method' => 'cash', 'reference' => 'INV-TEST-2',
    ]);
    Payment::create([
        'customer_id' => $customer->id, 'type' => 'customer_refund', 'amount' => 300,
        'payment_date' => now()->toDateString(), 'method' => 'cash', 'reference' => 'INV-TEST-2',
    ]);

    $this->actingAs($manager)->get("/admin/customers/{$customer->id}")->assertOk()
        ->assertSee('Refund paid to customer')
        ->assertSee('Ledger matches balance');
});

test('customer permissions: stock manager blocked, cashier can view and receive but not edit or delete', function () {
    $customer = Customer::create([
        'name' => 'Ehsan', 'opening_balance' => 500, 'current_balance' => 500, 'is_active' => true,
    ]);

    $stock = customerUser('Stock Manager');
    $this->actingAs($stock)->get('/admin/customers')->assertForbidden();
    $this->actingAs($stock)->get("/admin/customers/{$customer->id}")->assertForbidden();
    $this->actingAs($stock)->post("/admin/customers/{$customer->id}/payments", [
        'amount' => 100, 'payment_date' => now()->toDateString(), 'method' => 'cash',
    ])->assertForbidden();

    $cashier = customerUser('Cashier');
    $this->actingAs($cashier)->get('/admin/customers')->assertOk()->assertSee('Ehsan');
    $this->actingAs($cashier)->get("/admin/customers/{$customer->id}")->assertOk()->assertSee('Receive Payment');
    $this->actingAs($cashier)->get("/admin/customers/{$customer->id}/edit")->assertForbidden();
    $this->actingAs($cashier)->delete("/admin/customers/{$customer->id}")->assertForbidden();
});
