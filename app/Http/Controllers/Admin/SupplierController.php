<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Suppliers (Phase 4): profile, opening/current balance, payments.
 * Balance rule: current = opening + purchase dues - payments - returns.
 * A payment larger than the balance is blocked (never negative by payment).
 */
class SupplierController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $suppliers = Supplier::query()
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate(100)->withQueryString();

        $totalPayable = (float) Supplier::sum('current_balance');

        if ($request->ajax()) {
            return response()->json(['html' => view('admin.suppliers._table', compact('suppliers'))->render()]);
        }

        return view('admin.suppliers.index', compact('suppliers', 'search', 'totalPayable'));
    }

    public function create(): View
    {
        return view('admin.suppliers.form', ['supplier' => new Supplier(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['current_balance'] = $data['opening_balance'];
        Supplier::create($data);

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier created.');
    }

    public function show(Supplier $supplier): View
    {
        $purchases = $supplier->purchases()->latest('purchase_date')->latest('id')->paginate(100, ['*'], 'purchases_page');
        $payments = $supplier->payments()->where('type', 'supplier_payment')
            ->latest('payment_date')->latest('id')->paginate(100, ['*'], 'payments_page');

        return view('admin.suppliers.show', compact('supplier', 'purchases', 'payments'));
    }

    public function edit(Supplier $supplier): View
    {
        return view('admin.suppliers.form', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $this->validated($request);
        // Opening balance change shifts current balance by the same delta,
        // so purchase/payment history stays reconciled.
        $delta = round((float) $data['opening_balance'] - (float) $supplier->opening_balance, 2);
        $data['current_balance'] = round((float) $supplier->current_balance + $delta, 2);
        $supplier->update($data);

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier updated.');
    }

    public function toggleActive(Supplier $supplier): RedirectResponse
    {
        $supplier->update(['is_active' => ! $supplier->is_active]);

        return back()->with('success', $supplier->is_active ? 'Supplier activated.' : 'Supplier deactivated.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists() || $supplier->payments()->exists()
            || abs((float) $supplier->current_balance) > 0.004) {
            return back()->with('error', 'This supplier has purchases, payments or a balance. Deactivate instead of deleting.');
        }

        $supplier->delete();

        return back()->with('success', 'Supplier deleted.');
    }

    public function storePayment(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'method' => ['required', 'in:cash,bank,jazzcash,easypaisa'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $amount = round((float) $data['amount'], 2);

        $error = DB::transaction(function () use ($supplier, $data, $amount, $request) {
            $locked = Supplier::whereKey($supplier->id)->lockForUpdate()->first();

            if ($amount > (float) $locked->current_balance + 0.004) {
                return 'Payment is more than the supplier balance (Rs '
                    .number_format((float) $locked->current_balance, 2).'). Overpayment blocked.';
            }

            Payment::create([
                'supplier_id' => $locked->id,
                'type' => 'supplier_payment',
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

        return back()->with('success', 'Supplier payment recorded.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['opening_balance'] = round((float) ($data['opening_balance'] ?? 0), 2);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
