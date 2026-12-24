<x-app-layout>
    <x-slot name="header"><div>
        <h2 class="font-bold text-lg text-navy-900 leading-tight">{{ $customer->name }}</h2>
        <p class="text-xs text-slate-500">Customer ledger — sales, returns and payments</p>
    </div></x-slot>
    <div class="max-w-7xl mx-auto space-y-4">
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                <div><p class="text-xs uppercase tracking-wide text-slate-500">Phone</p><p class="mt-1 font-semibold text-slate-800">{{ $customer->phone ?? '—' }}</p></div>
                <div><p class="text-xs uppercase tracking-wide text-slate-500">Credit Limit</p><p class="mt-1 font-semibold text-slate-800">{{ (float) $customer->credit_limit > 0 ? 'Rs '.number_format((float) $customer->credit_limit, 2) : 'No limit' }}</p></div>
                <div><p class="text-xs uppercase tracking-wide text-slate-500">Opening Balance</p><p class="mt-1 font-semibold text-slate-800">Rs {{ number_format((float) $customer->opening_balance, 2) }}</p></div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-500">Balance (Udhar)</p>
                    @if ((float) $customer->current_balance > 0)
                        <p class="mt-1 text-xl font-bold text-red-600">Rs {{ number_format((float) $customer->current_balance, 2) }}</p>
                    @elseif ((float) $customer->current_balance < 0)
                        <p class="mt-1 text-xl font-bold text-brand-700">Rs {{ number_format(abs((float) $customer->current_balance), 2) }} <span class="text-xs">advance</span></p>
                    @else
                        <p class="mt-1 text-xl font-bold text-slate-700">Rs 0.00</p>
                    @endif
                </div>
            </div>
            @if ($customer->address)<p class="mt-4 text-sm text-slate-500">{{ $customer->address }}</p>@endif
            <div class="mt-4 flex flex-nowrap items-center gap-2 overflow-x-hidden">
                <a href="{{ route('admin.customers.statement', $customer) }}" target="_blank" class="rounded-lg bg-navy-900 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-700 whitespace-nowrap">Print Statement</a>
                @if ($whatsappUrl)
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">WhatsApp Balance</a>
                @endif
                @can('customers.update')
                    <a href="{{ route('admin.customers.edit', $customer) }}" class="rounded-lg bg-white px-4 py-2 text-sm font-semibold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50 whitespace-nowrap">Edit Customer</a>
                @endcan
            </div>
        </section>

        @can('payments.create')
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6">
            <h3 class="font-bold text-navy-900">Receive Payment</h3>
            <p class="text-xs text-slate-500 mt-0.5">Balance se zyada payment block ho gi (advance yahan record nahi hota).</p>
            <form method="POST" action="{{ route('admin.customers.payments.store', $customer) }}" class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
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
                    <button class="w-full rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">Receive Payment</button>
                </div>
            </form>
        </section>
        @endcan

        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
                <h3 class="font-bold text-navy-900 flex-1">Ledger</h3>
                @if (abs($ledgerBalance - (float) $customer->current_balance) < 0.005)
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold bg-brand-50 text-brand-700 ring-1 ring-brand-200">✓ Ledger matches balance</span>
                @endif
            </div>
            <div class="overflow-x-hidden"><table class="w-full text-sm">
                <thead><tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-6 py-3 font-semibold">Date</th>
                    <th class="px-6 py-3 font-semibold">Detail</th>
                    <th class="px-6 py-3 font-semibold text-right">Debit (Udhar +)</th>
                    <th class="px-6 py-3 font-semibold text-right">Credit (Payment −)</th>
                    <th class="px-6 py-3 font-semibold text-right">Balance</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($ledger as $entry)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-3 whitespace-nowrap text-slate-600">{{ \Illuminate\Support\Carbon::parse($entry['date'])->format(config('freshharvest.date_format')) }}</td>
                            <td class="px-6 py-3 font-medium text-slate-800">{{ $entry['label'] }}
                                @if ($entry['reference'] && ! str_contains($entry['label'], $entry['reference']))
                                    <span class="block text-xs text-slate-500">{{ $entry['reference'] }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-right whitespace-nowrap {{ $entry['debit'] > 0 ? 'font-semibold text-red-600' : 'text-slate-400' }}">{{ $entry['debit'] > 0 ? 'Rs '.number_format($entry['debit'], 2) : '—' }}</td>
                            <td class="px-6 py-3 text-right whitespace-nowrap {{ $entry['credit'] > 0 ? 'font-semibold text-brand-700' : 'text-slate-400' }}">{{ $entry['credit'] > 0 ? 'Rs '.number_format($entry['credit'], 2) : '—' }}</td>
                            <td class="px-6 py-3 text-right whitespace-nowrap font-bold text-navy-900">Rs {{ number_format($entry['balance'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">No ledger entries yet.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            @if ($ledger->hasPages())<div class="px-6 py-4 border-t border-slate-100">{{ $ledger->links() }}</div>@endif
        </section>

        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
            <h3 class="px-6 py-4 font-bold text-navy-900 border-b border-slate-100">Purchase History (Sales)</h3>
            <div class="overflow-x-hidden"><table class="w-full text-sm">
                <thead><tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-6 py-3 font-semibold">Invoice</th><th class="px-6 py-3 font-semibold">Total</th>
                    <th class="px-6 py-3 font-semibold">Paid</th><th class="px-6 py-3 font-semibold">Due</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($sales as $sale)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-3"><a class="font-semibold text-navy-900 hover:text-brand-700" href="{{ route('admin.sales.show', $sale) }}">{{ $sale->invoice_no }}</a>
                                <span class="block text-xs text-slate-500">{{ $sale->sale_date->format(config('freshharvest.date_format')) }}</span></td>
                            <td class="px-6 py-3 whitespace-nowrap">Rs {{ number_format((float) $sale->total_amount, 2) }}</td>
                            <td class="px-6 py-3 whitespace-nowrap text-brand-700">Rs {{ number_format((float) $sale->paid_amount, 2) }}</td>
                            <td class="px-6 py-3 whitespace-nowrap {{ (float) $sale->due_amount > 0 ? 'font-bold text-red-600' : 'text-slate-500' }}">Rs {{ number_format((float) $sale->due_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-8 text-center text-slate-500">No sales yet.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            @if ($sales->hasPages())<div class="px-6 py-4 border-t border-slate-100">{{ $sales->links() }}</div>@endif
        </section>
    </div>
</x-app-layout>
