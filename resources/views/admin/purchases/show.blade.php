<x-app-layout>
    <x-slot name="header"><div>
        <h2 class="font-bold text-lg text-navy-900 leading-tight">Purchase {{ $purchase->invoice_no }}</h2>
        <p class="text-xs text-slate-500">{{ $purchase->supplier?->name }} · {{ $purchase->purchase_date->format(config('freshharvest.date_format')) }} · {{ ucfirst(str_replace('_', ' ', $purchase->status)) }}</p>
    </div></x-slot>
    <div class="max-w-6xl mx-auto space-y-4">
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
                <h3 class="font-bold text-navy-900 flex-1">Purchase Detail</h3>
                <span class="inline-flex flex-nowrap items-center gap-1.5 whitespace-nowrap">
                    <a href="{{ route('admin.purchases.print', $purchase) }}" target="_blank" class="rounded-lg bg-navy-900 px-3.5 py-2 text-sm font-semibold text-white hover:bg-navy-700">Print Invoice</a>
                    <a href="{{ route('admin.purchases.index') }}" class="rounded-lg bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50">Back</a>
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-[760px]">
                    <thead>
                        <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="px-6 py-3 font-semibold">Fruit</th>
                            <th class="px-6 py-3 font-semibold">Quantity</th>
                            <th class="px-6 py-3 font-semibold">Stock Added</th>
                            <th class="px-6 py-3 font-semibold">Rate</th>
                            <th class="px-6 py-3 font-semibold">Landed Cost</th>
                            <th class="px-6 py-3 font-semibold text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($purchase->items as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-3.5 font-semibold text-slate-800">{{ $item->product?->name }}
                                    @if ((float) $item->returned_quantity > 0)
                                        <span class="block text-xs font-normal text-amber-600">Returned: {{ rtrim(rtrim(number_format((float) $item->returned_quantity, 3), '0'), '.') }} {{ strtoupper($item->unit ?? '') }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap">{{ rtrim(rtrim(number_format((float) $item->quantity, 3), '0'), '.') }} {{ strtoupper($item->unit ?? $item->product?->unit ?? '') }}</td>
                                <td class="px-6 py-3.5 whitespace-nowrap text-brand-700 font-semibold">{{ rtrim(rtrim(number_format((float) $item->base_quantity > 0 ? (float) $item->base_quantity : (float) $item->quantity, 3), '0'), '.') }} {{ strtoupper($item->product?->baseUnit() ?? '') }}</td>
                                <td class="px-6 py-3.5 whitespace-nowrap">Rs {{ number_format((float) $item->rate, 2) }}</td>
                                <td class="px-6 py-3.5 whitespace-nowrap">Rs {{ number_format((float) $item->landed_unit_cost > 0 ? (float) $item->landed_unit_cost : ((float) $item->quantity > 0 ? (float) $item->total / (float) $item->quantity : 0), 2) }} / {{ strtoupper($item->product?->baseUnit() ?? '') }}</td>
                                <td class="px-6 py-3.5 text-right font-semibold whitespace-nowrap">Rs {{ number_format((float) $item->total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-5 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div class="text-sm text-slate-600 space-y-1">
                    <p><span class="font-semibold text-slate-800">Supplier:</span> {{ $purchase->supplier?->name }} {{ $purchase->supplier?->phone ? '· '.$purchase->supplier->phone : '' }}</p>
                    <p><span class="font-semibold text-slate-800">Payment:</span> {{ ucfirst($purchase->payment_method ?? 'cash') }}</p>
                    @if ($purchase->notes)<p><span class="font-semibold text-slate-800">Notes:</span> {{ $purchase->notes }}</p>@endif
                    @if ((float) $purchase->returned_amount > 0)<p class="text-amber-600 font-semibold">Returned value: Rs {{ number_format((float) $purchase->returned_amount, 2) }}</p>@endif
                </div>
                <div class="text-sm space-y-1.5 sm:text-right">
                    <p class="flex justify-between sm:justify-end gap-8"><span class="text-slate-500">Subtotal</span><span class="font-semibold">Rs {{ number_format((float) $purchase->subtotal, 2) }}</span></p>
                    <p class="flex justify-between sm:justify-end gap-8"><span class="text-slate-500">Transport</span><span>Rs {{ number_format((float) $purchase->transport_cost, 2) }}</span></p>
                    <p class="flex justify-between sm:justify-end gap-8"><span class="text-slate-500">Loading</span><span>Rs {{ number_format((float) $purchase->loading_cost, 2) }}</span></p>
                    <p class="flex justify-between sm:justify-end gap-8"><span class="text-slate-500">Tax</span><span>Rs {{ number_format((float) $purchase->tax_amount, 2) }}</span></p>
                    <p class="flex justify-between sm:justify-end gap-8"><span class="text-slate-500">Discount</span><span>− Rs {{ number_format((float) $purchase->discount, 2) }}</span></p>
                    <p class="flex justify-between sm:justify-end gap-8 border-t border-slate-100 pt-2 text-base"><span class="font-bold text-navy-900">Grand Total</span><span class="font-bold text-navy-900">Rs {{ number_format((float) $purchase->total_amount, 2) }}</span></p>
                    <p class="flex justify-between sm:justify-end gap-8"><span class="text-slate-500">Paid</span><span class="font-semibold text-brand-700">Rs {{ number_format((float) $purchase->paid_amount, 2) }}</span></p>
                    <p class="flex justify-between sm:justify-end gap-8"><span class="font-semibold">Due (Baqaya)</span><span class="text-lg font-bold {{ (float) $purchase->due_amount > 0 ? 'text-red-600' : 'text-slate-500' }}">Rs {{ number_format((float) $purchase->due_amount, 2) }}</span></p>
                </div>
            </div>
        </section>

        @can('purchases.update')
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6">
            <h3 class="font-bold text-navy-900">Purchase Return</h3>
            <p class="text-xs text-slate-500 mt-0.5">Supplier ko maal wapas — stock aur balance khud kam ho jayega. Jo stock bik chuka hai woh return nahi hoga.</p>
            <form method="POST" action="{{ route('admin.purchases.returns.store', $purchase) }}" class="mt-4 space-y-3">
                @csrf
                @foreach ($purchase->items as $i => $item)
                    <div class="flex flex-wrap items-center gap-3 text-sm">
                        <input type="hidden" name="returns[{{ $i }}][item_id]" value="{{ $item->id }}">
                        <span class="font-semibold text-slate-800 w-44">{{ $item->product?->name }}</span>
                        <span class="text-slate-500">Bought {{ rtrim(rtrim(number_format((float) $item->quantity, 3), '0'), '.') }} {{ strtoupper($item->unit ?? '') }}@if ((float) $item->returned_quantity > 0), returned {{ rtrim(rtrim(number_format((float) $item->returned_quantity, 3), '0'), '.') }}@endif</span>
                        <input type="number" step="0.001" min="0" name="returns[{{ $i }}][quantity]" placeholder="Return qty"
                               class="w-36 rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <span class="text-slate-500">{{ strtoupper($item->unit ?? '') }}</span>
                    </div>
                @endforeach
                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <input type="text" name="reason" placeholder="Reason (optional)" class="w-72 max-w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <button class="rounded-lg bg-amber-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-amber-600 whitespace-nowrap">Record Return</button>
                </div>
            </form>
        </section>
        @endcan
    </div>
</x-app-layout>
