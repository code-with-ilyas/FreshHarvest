<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-lg text-navy-900 leading-tight">Daily Cashbook</h2>
            <p class="text-xs text-slate-500">Cash in, cash out and closing cash — bank/JazzCash/Easypaisa shown separately</p>
        </div>
    </x-slot>
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center gap-3">
            <label class="text-sm font-semibold text-slate-700">Date</label>
            <input id="cashbook-date" type="date" value="{{ $book['date'] }}"
                   class="rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm">
            <a href="{{ route('admin.cashbook.index', ['date' => \Illuminate\Support\Carbon::parse($book['date'])->subDay()->toDateString()]) }}"
               class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-white whitespace-nowrap">← Previous Day</a>
            <a href="{{ route('admin.cashbook.index', ['date' => today()->toDateString()]) }}"
               class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-white whitespace-nowrap">Today</a>
            <span class="flex-1"></span>
            <a href="{{ route('admin.cashbook.print', ['date' => $book['date']]) }}" target="_blank"
               class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">Print Cashbook</a>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Opening Cash</p>
                <p class="mt-1 text-2xl font-bold text-navy-900">Rs {{ number_format($book['opening'], 2) }}</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Cash In</p>
                <p class="mt-1 text-2xl font-bold text-emerald-600">Rs {{ number_format($book['cashIn'], 2) }}</p>
                <p class="text-xs text-slate-500">Cash sales + customer cash payments</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Cash Out</p>
                <p class="mt-1 text-2xl font-bold text-red-600">Rs {{ number_format($book['cashOut'], 2) }}</p>
                <p class="text-xs text-slate-500">Supplier cash + expenses + refunds</p>
            </div>
            <div class="rounded-2xl bg-brand-600 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-100">Closing Cash</p>
                <p class="mt-1 text-2xl font-bold text-white">Rs {{ number_format($book['closing'], 2) }}</p>
            </div>
        </div>

        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h3 class="font-bold text-navy-900">Cash Entries — {{ \Illuminate\Support\Carbon::parse($book['date'])->format('d-m-Y') }}</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="px-6 py-3 font-semibold">Detail</th>
                            <th class="px-6 py-3 font-semibold hidden md:table-cell">Reference</th>
                            <th class="px-6 py-3 font-semibold text-right">Cash In</th>
                            <th class="px-6 py-3 font-semibold text-right">Cash Out</th>
                            <th class="px-6 py-3 font-semibold text-right">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr class="bg-slate-50/60">
                            <td class="px-6 py-3.5 font-semibold text-slate-700">Opening cash</td>
                            <td class="px-6 py-3.5 hidden md:table-cell text-slate-400">—</td>
                            <td class="px-6 py-3.5 text-right text-slate-400">—</td>
                            <td class="px-6 py-3.5 text-right text-slate-400">—</td>
                            <td class="px-6 py-3.5 text-right font-bold text-navy-900 whitespace-nowrap">Rs {{ number_format($book['opening'], 2) }}</td>
                        </tr>
                        @forelse ($book['entries'] as $entry)
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-3.5 text-slate-800">{{ $entry['label'] }}</td>
                                <td class="px-6 py-3.5 hidden md:table-cell text-slate-500 whitespace-nowrap">{{ $entry['reference'] ?? '—' }}</td>
                                <td class="px-6 py-3.5 text-right whitespace-nowrap {{ $entry['in'] > 0 ? 'font-bold text-emerald-600' : 'text-slate-400' }}">{{ $entry['in'] > 0 ? 'Rs '.number_format($entry['in'], 2) : '—' }}</td>
                                <td class="px-6 py-3.5 text-right whitespace-nowrap {{ $entry['out'] > 0 ? 'font-bold text-red-600' : 'text-slate-400' }}">{{ $entry['out'] > 0 ? 'Rs '.number_format($entry['out'], 2) : '—' }}</td>
                                <td class="px-6 py-3.5 text-right font-bold text-navy-900 whitespace-nowrap">Rs {{ number_format($entry['balance'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">No cash entries on this date.</td></tr>
                        @endforelse
                        <tr class="bg-emerald-50">
                            <td class="px-6 py-3.5 font-bold text-navy-900">Closing cash</td>
                            <td class="px-6 py-3.5 hidden md:table-cell"></td>
                            <td class="px-6 py-3.5 text-right font-bold text-emerald-700 whitespace-nowrap">Rs {{ number_format($book['cashIn'], 2) }}</td>
                            <td class="px-6 py-3.5 text-right font-bold text-red-600 whitespace-nowrap">Rs {{ number_format($book['cashOut'], 2) }}</td>
                            <td class="px-6 py-3.5 text-right font-bold text-brand-700 whitespace-nowrap">Rs {{ number_format($book['closing'], 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-slate-100 flex flex-wrap gap-x-6 gap-y-1 text-xs text-slate-500">
                @foreach ($book['otherMethods'] as $method => $totals)
                    <span><b class="text-slate-700">{{ ucfirst($method) }}:</b> In Rs {{ number_format($totals['in'], 2) }} · Out Rs {{ number_format($totals['out'], 2) }}</span>
                @endforeach
            </div>
        </section>

        <div class="grid lg:grid-cols-2 gap-6">
            <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6">
                <h3 class="font-bold text-navy-900">Cash Reconciliation</h3>
                <p class="text-xs text-slate-500 mt-0.5">Count the cash in hand and compare with system closing cash.</p>
                @if ($reconciliation)
                    <div class="mt-4 rounded-xl {{ abs((float) $reconciliation->difference) < 0.005 ? 'bg-emerald-50 ring-emerald-200' : 'bg-red-50 ring-red-200' }} ring-1 px-4 py-3 text-sm">
                        <p class="flex justify-between"><span>System closing</span><b>Rs {{ number_format((float) $reconciliation->system_closing, 2) }}</b></p>
                        <p class="flex justify-between"><span>Counted cash</span><b>Rs {{ number_format((float) $reconciliation->counted_cash, 2) }}</b></p>
                        <p class="flex justify-between font-bold {{ abs((float) $reconciliation->difference) < 0.005 ? 'text-emerald-700' : 'text-red-600' }}">
                            <span>{{ abs((float) $reconciliation->difference) < 0.005 ? '✓ Cash matched' : 'Difference' }}</span>
                            <span>Rs {{ number_format((float) $reconciliation->difference, 2) }}</span>
                        </p>
                        @if ($reconciliation->notes)<p class="text-xs text-slate-500 mt-1">{{ $reconciliation->notes }}</p>@endif
                    </div>
                @endif
                @can('expenses.update')
                    <form method="POST" action="{{ route('admin.cashbook.reconciliation.store') }}" class="mt-4 flex flex-wrap items-end gap-3">
                        @csrf
                        <input type="hidden" name="date" value="{{ $book['date'] }}">
                        <div class="flex-1 min-w-40">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Counted Cash (Rs)</label>
                            <input name="counted_cash" type="number" step="0.01" min="0" required value="{{ old('counted_cash', $reconciliation?->counted_cash) }}"
                                   class="w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm">
                        </div>
                        <div class="flex-1 min-w-40">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Notes</label>
                            <input name="notes" value="{{ old('notes', $reconciliation?->notes) }}" placeholder="Optional"
                                   class="w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm">
                        </div>
                        <button class="rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">Save Count</button>
                    </form>
                @endcan
            </section>

            <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6">
                <h3 class="font-bold text-navy-900">Opening Cash Balance</h3>
                <p class="text-xs text-slate-500 mt-0.5">Cash in hand before the first recorded day. Daily opening is then carried forward automatically.</p>
                @can('expenses.update')
                    <form method="POST" action="{{ route('admin.cashbook.opening.update') }}" class="mt-4 flex flex-wrap items-end gap-3">
                        @csrf
                        <input type="hidden" name="date" value="{{ $book['date'] }}">
                        <div class="flex-1 min-w-40">
                            <label class="block text-sm font-semibold text-slate-700 mb-1.5">Opening Balance (Rs)</label>
                            <input name="cash_opening_balance" type="number" step="0.01" min="0" required value="{{ old('cash_opening_balance', $book['openingBase']) }}"
                                   class="w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm">
                        </div>
                        <button class="rounded-lg bg-navy-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-700 whitespace-nowrap">Save Opening</button>
                    </form>
                @else
                    <p class="mt-3 text-sm text-slate-600">Opening balance: <b>Rs {{ number_format($book['openingBase'], 2) }}</b></p>
                @endcan
            </section>
        </div>
    </div>
    <script>
        document.getElementById('cashbook-date').addEventListener('change', function () {
            if (this.value) window.location.href = '{{ route('admin.cashbook.index') }}?date=' + this.value;
        });
    </script>
</x-app-layout>
