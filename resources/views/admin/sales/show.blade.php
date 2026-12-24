<x-app-layout>
    <x-slot name="header"><div>
        <h2 class="font-bold text-lg text-navy-900 leading-tight">Sale {{ $sale->invoice_no }}</h2>
        <p class="text-xs text-slate-500">{{ $sale->sale_date->format(config('freshharvest.date_format').' h:i A') }} · {{ $sale->customer?->name ?? 'Walk-in Customer' }} · {{ ucfirst($sale->price_type) }}</p>
    </div></x-slot>
    <div class="max-w-5xl mx-auto space-y-4">
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center gap-2">
                <h3 class="font-bold text-navy-900 flex-1">Items</h3>
                <a href="{{ route('admin.sales.print', $sale) }}" target="_blank" class="rounded-lg bg-navy-900 px-3 py-2 text-xs font-bold text-white whitespace-nowrap">Thermal Receipt</a>
                <a href="{{ route('admin.sales.print', $sale) }}?format=a4" target="_blank" class="rounded-lg ring-1 ring-slate-300 px-3 py-2 text-xs font-bold whitespace-nowrap">A4 Invoice</a>
                <a href="{{ route('admin.sales.index') }}" class="rounded-lg ring-1 ring-slate-300 px-3 py-2 text-xs font-bold whitespace-nowrap">Back</a>
            </div>
            <div class="overflow-x-hidden"><table class="min-w-full text-sm">
                <thead><tr class="text-left text-xs uppercase tracking-wide text-slate-500 border-b border-slate-100">
                    <th class="px-6 py-3">Fruit</th><th class="px-3 py-3">Batch</th><th class="px-3 py-3 text-right">Qty</th>
                    <th class="px-3 py-3 text-right">Rate</th><th class="px-3 py-3 text-right">Total</th><th class="px-3 py-3 text-right">Profit</th><th class="px-6 py-3 text-right">Returned</th>
                </tr></thead>
                <tbody>
                @foreach ($sale->items as $item)
                    <tr class="border-b border-slate-50">
                        <td class="px-6 py-3 font-semibold whitespace-nowrap">{{ $item->product->name }}</td>
                        <td class="px-3 py-3 whitespace-nowrap">{{ $item->batch?->batch_no ?? '—' }}</td>
                        <td class="px-3 py-3 text-right whitespace-nowrap">{{ rtrim(rtrim(number_format($item->quantity, 3), '0'), '.') }} {{ strtoupper($item->product->baseUnit()) }}</td>
                        <td class="px-3 py-3 text-right whitespace-nowrap">Rs {{ number_format($item->rate, 2) }}</td>
                        <td class="px-3 py-3 text-right font-semibold whitespace-nowrap">Rs {{ number_format($item->total, 2) }}</td>
                        <td class="px-3 py-3 text-right whitespace-nowrap">Rs {{ number_format($item->profit, 2) }}</td>
                        <td class="px-6 py-3 text-right whitespace-nowrap">{{ rtrim(rtrim(number_format($item->returned_quantity, 3), '0'), '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="px-6 py-4 grid sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="font-bold text-navy-900 mb-1">Payments</p>
                    @forelse ($payments as $payment)
                        <p class="flex justify-between max-w-xs"><span class="capitalize">{{ $payment->method }} {{ $payment->type === 'customer_refund' ? '(refund)' : '' }}</span><b>Rs {{ number_format($payment->amount, 2) }}</b></p>
                    @empty <p class="text-slate-500">No payment — full credit.</p> @endforelse
                </div>
                <div class="space-y-1 sm:text-right">
                    <p>Subtotal: <b>Rs {{ number_format($sale->subtotal, 2) }}</b></p>
                    <p>Discount: <b>Rs {{ number_format($sale->discount, 2) }}</b></p>
                    <p class="text-base">Grand Total: <b class="text-brand-700">Rs {{ number_format($sale->total_amount, 2) }}</b></p>
                    <p>Paid: <b>Rs {{ number_format($sale->paid_amount, 2) }}</b> · Due: <b class="{{ $sale->due_amount > 0 ? 'text-red-600' : '' }}">Rs {{ number_format($sale->due_amount, 2) }}</b></p>
                    <p>Profit: <b>Rs {{ number_format($sale->profit_amount, 2) }}</b>@if ($sale->returned_amount > 0) · Returned: <b>Rs {{ number_format($sale->returned_amount, 2) }}</b>@endif</p>
                </div>
            </div>
        </section>

        @can('sales.update')
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6">
            <h3 class="font-bold text-navy-900">Sale Return</h3>
            <p class="text-xs text-slate-500 mb-4">Returned fruit wapas usi batch mein jayega. Due pehle kam hoga, baqi refund record hoga.</p>
            <form method="POST" action="{{ route('admin.sales.returns.store', $sale) }}" class="space-y-3">
                @csrf
                @foreach ($sale->items as $i => $item)
                    @php $returnable = (float) $item->quantity - (float) $item->returned_quantity; @endphp
                    @if ($returnable > 0)
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="flex-1 min-w-40 text-sm font-semibold">{{ $item->product->name }} <span class="text-slate-400 font-normal">(max {{ rtrim(rtrim(number_format($returnable, 3), '0'), '.') }} {{ strtoupper($item->product->baseUnit()) }})</span></span>
                        <input type="hidden" name="items[{{ $i }}][sale_item_id]" value="{{ $item->id }}">
                        <input type="number" name="items[{{ $i }}][quantity]" min="0" max="{{ $returnable }}" step="0.001" value="0"
                               class="w-32 rounded-lg border-slate-300 text-sm text-right focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    @endif
                @endforeach
                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <select name="refund_method" class="rounded-lg border-slate-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="cash">Cash refund</option><option value="bank">Bank</option>
                        <option value="jazzcash">JazzCash</option><option value="easypaisa">Easypaisa</option>
                    </select>
                    <button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-700 whitespace-nowrap">Record Return</button>
                </div>
                <p class="text-xs text-slate-400">Sirf jin items ki quantity 0 se zyada hogi, wohi return honge.</p>
            </form>
        </section>
        @endcan
    </div>
</x-app-layout>
