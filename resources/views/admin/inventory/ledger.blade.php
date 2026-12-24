<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-lg text-navy-900 leading-tight">{{ $product->name }} — Stock Ledger</h2>
            <p class="text-xs text-slate-500">Opening + movements = current stock</p>
        </div>
    </x-slot>
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Current Stock</p>
                <p class="mt-1 text-2xl font-bold {{ $product->isLowStock() ? 'text-red-600' : 'text-navy-900' }}">{{ rtrim(rtrim(number_format((float) $product->current_stock, 3), '0'), '.') }} {{ strtoupper($product->baseUnit()) }}</p>
                @if ($product->isLowStock())<p class="text-xs text-red-500">Low stock (min {{ rtrim(rtrim(number_format((float) $product->minimum_stock, 3), '0'), '.') }})</p>@endif
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Stock Value</p>
                <p class="mt-1 text-2xl font-bold text-brand-700">Rs {{ number_format($stockValue, 2) }}</p>
                <p class="text-xs text-slate-500">FIFO landed cost</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Opening Balance</p>
                <p class="mt-1 text-2xl font-bold text-navy-900">{{ rtrim(rtrim(number_format($opening, 3), '0'), '.') }} {{ strtoupper($product->baseUnit()) }}</p>
                <p class="text-xs text-slate-500">Before recorded movements</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ledger Closing</p>
                <p class="mt-1 text-2xl font-bold {{ abs($closing - (float) $product->current_stock) < 0.0005 ? 'text-brand-700' : 'text-red-600' }}">{{ rtrim(rtrim(number_format($closing, 3), '0'), '.') }} {{ strtoupper($product->baseUnit()) }}</p>
                <p class="text-xs text-slate-500">{{ abs($closing - (float) $product->current_stock) < 0.0005 ? '✓ Matches current stock' : 'Does not match stock' }}</p>
            </div>
        </div>

        @if ($batches->isNotEmpty())
            <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100"><h3 class="font-bold text-navy-900">Remaining Batches (FIFO order)</h3></div>
                <div class="overflow-x-hidden">
                    <table class="w-full text-sm">
                        <thead><tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="px-6 py-3 font-semibold">Batch</th><th class="px-6 py-3 font-semibold">Purchase Date</th>
                            <th class="px-6 py-3 font-semibold">Age</th><th class="px-6 py-3 font-semibold">Remaining</th>
                            <th class="px-6 py-3 font-semibold">Landed Cost</th><th class="px-6 py-3 font-semibold">Value</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($batches as $batch)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-3 font-semibold text-slate-800 whitespace-nowrap">{{ $batch->batch_no ?? '#'.$batch->id }}</td>
                                    <td class="px-6 py-3 text-slate-600 whitespace-nowrap">{{ $batch->purchase_date->format('d-m-Y') }}</td>
                                    <td class="px-6 py-3 whitespace-nowrap {{ (int) $batch->purchase_date->diffInDays(now()) >= 5 ? 'font-bold text-amber-600' : 'text-slate-600' }}">{{ (int) $batch->purchase_date->diffInDays(now()) }} days</td>
                                    <td class="px-6 py-3 font-semibold text-slate-800 whitespace-nowrap">{{ rtrim(rtrim(number_format((float) $batch->quantity_remaining, 3), '0'), '.') }} {{ strtoupper($product->baseUnit()) }}</td>
                                    <td class="px-6 py-3 text-slate-600 whitespace-nowrap">Rs {{ number_format((float) $batch->unit_cost, 2) }}</td>
                                    <td class="px-6 py-3 font-semibold text-slate-800 whitespace-nowrap">Rs {{ number_format((float) $batch->quantity_remaining * (float) $batch->unit_cost, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
                <h3 class="font-bold text-navy-900 flex-1">Movements</h3>
                <span class="inline-flex flex-nowrap items-center gap-1.5 whitespace-nowrap">
                    <a href="{{ route('admin.inventory.index') }}" class="rounded-lg bg-white px-3.5 py-2 text-sm font-semibold text-navy-900 ring-1 ring-slate-300 hover:bg-slate-50">Current Stock</a>
                    @can('inventory.update')
                        <a href="{{ route('admin.inventory.adjust', ['product' => $product->id]) }}" class="rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-brand-700">Adjust / Count</a>
                    @endcan
                </span>
            </div>
            <div class="overflow-x-hidden">
                <table class="w-full text-sm">
                    <thead><tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <th class="px-6 py-3 font-semibold">Date</th><th class="px-6 py-3 font-semibold">Type</th>
                        <th class="px-6 py-3 font-semibold hidden md:table-cell">Batch</th><th class="px-6 py-3 font-semibold">In</th>
                        <th class="px-6 py-3 font-semibold">Out</th><th class="px-6 py-3 font-semibold">Balance</th>
                        <th class="px-6 py-3 font-semibold hidden lg:table-cell">Notes</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rows as $movement)
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-3 text-slate-600 whitespace-nowrap">{{ $movement->movement_date->format('d-m-Y H:i') }}</td>
                                <td class="px-6 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 bg-brand-50 text-brand-700 ring-brand-200 whitespace-nowrap">{{ ucwords(str_replace('_', ' ', $movement->type)) }}</span></td>
                                <td class="px-6 py-3 hidden md:table-cell text-slate-600 whitespace-nowrap">{{ $movement->batch?->batch_no ?? '—' }}</td>
                                <td class="px-6 py-3 whitespace-nowrap text-brand-700 font-semibold">{{ (float) $movement->quantity > 0 ? rtrim(rtrim(number_format((float) $movement->quantity, 3), '0'), '.') : '—' }}</td>
                                <td class="px-6 py-3 whitespace-nowrap text-red-600 font-semibold">{{ (float) $movement->quantity < 0 ? rtrim(rtrim(number_format(abs((float) $movement->quantity), 3), '0'), '.') : '—' }}</td>
                                <td class="px-6 py-3 whitespace-nowrap font-semibold text-slate-800">{{ rtrim(rtrim(number_format($movement->running_balance, 3), '0'), '.') }} {{ strtoupper($product->baseUnit()) }}</td>
                                <td class="px-6 py-3 hidden lg:table-cell text-slate-500">{{ $movement->notes ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-10 text-center text-slate-500">No movements recorded yet. Opening balance is the current stock.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
