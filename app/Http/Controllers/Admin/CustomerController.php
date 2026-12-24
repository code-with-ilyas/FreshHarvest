<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Customers (Phase 7): profile, opening/current balance, ledger, payments.
 * Balance rule: current = opening + sale totals - returns - receipts
 * - ledger payments + refunds. A payment larger than the balance is
 * blocked (no silent advance), same rule as suppliers.
 */
class CustomerController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $customers = Customer::query()
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate(100)->withQueryString();

        $totalReceivable = (float) Customer::where('current_balance', '>', 0)->sum('current_balance');

        if ($request->ajax()) {
            return response()->json(['html' => view('admin.customers._table', compact('customers'))->render()]);
        }

        return view('admin.customers.index', compact('customers', 'search', 'totalReceivable'));
    }

    public function create(): View
    {
        return view('admin.customers.form', ['customer' => new Customer(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['current_balance'] = $data['opening_balance'];
        Customer::create($data);

        return redirect()->route('admin.customers.index')->with('success', 'Customer created.');
    }

    public function show(Request $request, Customer $customer): View
    {
        $entries = $this->ledgerEntries($customer);
        $page = max(1, (int) $request->query('ledger_page', 1));
        $ledger = new LengthAwarePaginator(
            $entries->forPage($page, 5)->values(),
            $entries->count(),
            5,
            $page,
            ['path' => $request->url(), 'pageName' => 'ledger_page'],
        );
        $ledger->withQueryString();

        $sales = $customer->sales()->latest('sale_date')->latest('id')
            ->paginate(100, ['*'], 'sales_page')->withQueryString();

        $ledgerBalance = $entries->isEmpty() ? 0.0 : (float) $entries->last()['balance'];
        $whatsappUrl = $this->whatsappUrl($customer);

        return view('admin.customers.show', compact('customer', 'ledger', 'sales', 'ledgerBalance', 'whatsappUrl'));
    }

    public function statement(Customer $customer): View
    {
        $entries = $this->ledgerEntries($customer);

        return view('admin.customers.statement', [
            'customer' => $customer,
            'entries' => $entries,
            'totalDebit' => round((float) $entries->sum('debit'), 2),
            'totalCredit' => round((float) $entries->sum('credit'), 2),
            'shopName' => Setting::shopName(),
            'logoUrl' => Setting::logoUrl(),
            'whatsappUrl' => $this->whatsappUrl($customer),
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('admin.customers.form', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $this->validated($request);
        // Opening balance change shifts current balance by the same delta,
        // so sale/payment history stays reconciled.
        $delta = round((float) $data['opening_balance'] - (float) $customer->opening_balance, 2);
        $data['current_balance'] = round((float) $customer->current_balance + $delta, 2);
        $customer->update($data);

        return redirect()->route('admin.customers.index')->with('success', 'Customer updated.');
    }

    public function toggleActive(Customer $customer): RedirectResponse
    {
        $customer->update(['is_active' => ! $customer->is_active]);

        return back()->with('success', $customer->is_active ? 'Customer activated.' : 'Customer deactivated.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->sales()->exists() || $customer->payments()->exists()
            || abs((float) $customer->current_balance) > 0.004) {
            return back()->with('error', 'This customer has sales, payments or a balance. Deactivate instead of deleting.');
        }

        $customer->delete();

        return back()->with('success', 'Customer deleted.');
    }

    public function storePayment(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'method' => ['required', 'in:cash,bank,jazzcash,easypaisa'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $amount = round((float) $data['amount'], 2);

        $error = DB::transaction(function () use ($customer, $data, $amount, $request) {
            $locked = Customer::whereKey($customer->id)->lockForUpdate()->first();

            if ($amount > (float) $locked->current_balance + 0.004) {
                return 'Payment is more than the customer balance (Rs '
                    .number_format((float) $locked->current_balance, 2).'). Overpayment blocked — advance is not recorded here.';
            }

            Payment::create([
                'customer_id' => $locked->id,
                'type' => 'customer_payment',
                'amount' => $amount,
                'payment_date' => $data['payment_date'],
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $locked->update(['current_balance' => round((float) $locked->current_balance - $amount, 2)]);

            return null;
        });

        if ($error) {
            return back()->withInput()->with('error', $error);
        }

        return back()->with('success', 'Payment received. Customer balance updated.');
    }

    /**
     * Chronological ledger with running balance. Sale totals are debits,
     * returns/receipts/payments are credits, refunds are debits — the final
     * running balance reconciles with customers.current_balance.
     */
    private function ledgerEntries(Customer $customer)
    {
        $entries = collect();

        if (abs((float) $customer->opening_balance) > 0.004) {
            $entries->push([
                'date' => $customer->created_at ?? now(),
                'label' => 'Opening Balance (purana udhar)',
                'reference' => null,
                'debit' => round((float) $customer->opening_balance, 2),
                'credit' => 0.0,
                'sort' => 0,
                'id' => 0,
                'first' => true,
            ]);
        }

        foreach ($customer->sales()->orderBy('sale_date')->orderBy('id')->get() as $sale) {
            $entries->push([
                'date' => $sale->sale_date,
                'label' => 'Sale '.$sale->invoice_no,
                'reference' => $sale->invoice_no,
                'debit' => round((float) $sale->total_amount, 2),
                'credit' => 0.0,
                'sort' => 1,
                'id' => $sale->id,
            ]);

            if ((float) $sale->returned_amount > 0.004) {
                $entries->push([
                    'date' => $sale->updated_at ?? $sale->sale_date,
                    'label' => 'Sale return '.$sale->invoice_no,
                    'reference' => $sale->invoice_no,
                    'debit' => 0.0,
                    'credit' => round((float) $sale->returned_amount, 2),
                    'sort' => 2,
                    'id' => $sale->id,
                ]);
            }
        }

        $labels = [
            'customer_receipt' => 'Payment received at sale',
            'customer_payment' => 'Payment received',
            'customer_refund' => 'Refund paid to customer',
        ];

        foreach ($customer->payments()->orderBy('payment_date')->orderBy('id')->get() as $payment) {
            $isRefund = $payment->type === 'customer_refund';
            $entries->push([
                'date' => Carbon::parse($payment->payment_date)->setTimeFrom($payment->created_at ?? now()),
                'label' => ($labels[$payment->type] ?? 'Payment').' ('.ucfirst($payment->method).')',
                'reference' => $payment->reference,
                'debit' => $isRefund ? round((float) $payment->amount, 2) : 0.0,
                'credit' => $isRefund ? 0.0 : round((float) $payment->amount, 2),
                'sort' => 3,
                'id' => $payment->id,
            ]);
        }

        $balance = 0.0;

        return $entries
            ->sortBy(fn ($e) => [($e['first'] ?? false) ? 0 : 1, Carbon::parse($e['date'])->timestamp, $e['sort'], $e['id']])
            ->values()
            ->map(function ($e) use (&$balance) {
                $balance = round($balance + $e['debit'] - $e['credit'], 2);
                $e['balance'] = $balance;

                return $e;
            });
    }

    private function whatsappUrl(Customer $customer): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $customer->phone);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '92'.substr($digits, 1);
        }

        $balance = (float) $customer->current_balance;
        $text = 'Assalam-o-Alaikum '.$customer->name.', '.Setting::shopName()
            .' ki taraf se aap ka balance Rs '.number_format($balance, 2)
            .' hai ('.now()->format(config('freshharvest.date_format')).'). Shukriya.';

        return 'https://wa.me/'.$digits.'?text='.urlencode($text);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['opening_balance'] = round((float) ($data['opening_balance'] ?? 0), 2);
        // 0 means no credit limit (POS checks limit only when > 0).
        $data['credit_limit'] = round((float) ($data['credit_limit'] ?? 0), 2);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
