<x-app-layout>
    <x-slot name="header"><div>
        <h2 class="font-bold text-lg text-navy-900 leading-tight">{{ $supplier->name }}</h2>
        <p class="text-xs text-slate-500">Supplier ledger — purchases and payments</p>
    </div></x-slot>
    <div class="max-w-7xl mx-auto space-y-4">
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                <div><p class="text-xs uppercase tracking-wide text-slate-500">Phone</p><p class="mt-1 font-semibold text-slate-800">{{ $supplier->phone ?? '—' }}</p></div>
                <div><p class="text-xs uppercase tracking-wide text-slate-500">Contact Person</p><p class="mt-1 font-semibold text-slate-800">{{ $supplier->contact_person ?? '—' }}</p></div>
                <div><p class="text-xs uppercase tracking-wide text-slate-500">Opening Balance</p><p class="mt-1 font-semibold text-slate-800">Rs {{ number_format((float) $supplier->opening_balance, 2) }}</p></div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-500">Balance Payable</p>
                    @if ((float) $supplier->current_balance > 0)
                        <p class="mt-1 text-xl font-bold text-red-600">Rs {{ number_format((float) $supplier->current_balance, 2) }}</p>
                    @elseif ((float) $supplier->current_balance < 0)
                        <p class="mt-1 text-xl font-bold text-brand-700">Rs {{ number_format(abs((float) $supplier->current_balance), 2) }} <span class="text-xs">advance</span></p>
                    @else
                        <p class="mt-1 text-xl font-bold text-slate-700">Rs 0.00</p>
                    @endif
                </div>
            </div>
            @if ($supplier->address)<p class="mt-4 text-sm text-slate-500">{{ $supplier->address }}</p>@endif
        </section>

        @can('suppliers.update')
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6">
            <h3 class="font-bold text-navy-900">Pay Supplier</h3>
            <p class="text-xs text-slate-500 mt-0.5">Balance se zyada payment block ho gi.</p>
            <form method="POST" action="{{ route('admin.suppliers.payments.store', $supplier) }}" class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700">Amount (Rs) *</label>
                    <input type="number" step="0.01" min="0.01" name="amount" required value="{{ old('amount') }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('amount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Date *</label>
                    <input type="date" name="payment_date" required value="{{ old('payment_date', now()->toDateString()) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Method *</label>
                    <select name="method" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="cash">Cash</option><option value="bank">Bank</option>
                        <option value="jazzcash">JazzCash</option><option value="easypaisa">Easypaisa</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Reference</label>
                    <input type="text" name="reference" value="{{ old('reference') }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div class="flex items-end">
                    <button class="w-full rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">Record Payment</button>
                </div>
            </form>
        </section>
        @endcan

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                <h3 class="px-6 py-4 font-bold text-navy-900 border-b border-slate-100">Purchases</h3>
                <div class="overflow-x-hidden"><table class="w-full text-sm">
                    <thead><tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <th class="px-6 py-3 font-semibold">Invoice</th><th class="px-6 py-3 font-semibold">Total</th><th class="px-6 py-3 font-semibold">Due</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($purchases as $purchase)
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-3"><a class="font-semibold text-navy-900 hover:text-brand-700" href="{{ route('admin.purchases.show', $purchase) }}">{{ $purchase->invoice_no }}</a>
                                    <span class="block text-xs text-slate-500">{{ $purchase->purchase_date->format(config('freshharvest.date_format')) }}</span></td>
                                <td class="px-6 py-3 whitespace-nowrap">Rs {{ number_format((float) $purchase->total_amount, 2) }}</td>
                                <td class="px-6 py-3 whitespace-nowrap {{ (float) $purchase->due_amount > 0 ? 'font-bold text-red-600' : 'text-slate-500' }}">Rs {{ number_format((float) $purchase->due_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-6 py-8 text-center text-slate-500">No purchases yet.</td></tr>
                        @endforelse
                    </tbody>
                </table></div>
                @if ($purchases->hasPages())<div class="px-6 py-4 border-t border-slate-100">{{ $purchases->links() }}</div>@endif
            </section>

            <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                <h3 class="px-6 py-4 font-bold text-navy-900 border-b border-slate-100">Payments</h3>
                <div class="overflow-x-hidden"><table class="w-full text-sm">
                    <thead><tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <th class="px-6 py-3 font-semibold">Date</th><th class="px-6 py-3 font-semibold">Method</th><th class="px-6 py-3 font-semibold">Amount</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($payments as $payment)
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-3 whitespace-nowrap">{{ $payment->payment_date->format(config('freshharvest.date_format')) }}
                                    @if ($payment->reference)<span class="block text-xs text-slate-500">{{ $payment->reference }}</span>@endif</td>
                                <td class="px-6 py-3 capitalize">{{ $payment->method }}</td>
                                <td class="px-6 py-3 font-semibold text-brand-700 whitespace-nowrap">Rs {{ number_format((float) $payment->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-6 py-8 text-center text-slate-500">No payments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table></div>
                @if ($payments->hasPages())<div class="px-6 py-4 border-t border-slate-100">{{ $payments->links() }}</div>@endif
            </section>
        </div>
    </div>
</x-app-layout>
