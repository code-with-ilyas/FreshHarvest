<div class="overflow-x-auto">
<table class="min-w-full text-sm">
    <thead><tr class="text-left text-xs uppercase tracking-wide text-slate-500 border-b border-slate-100">
        <th class="px-4 py-3">S.No</th><th class="px-3 py-3">Invoice</th><th class="px-3 py-3">Customer</th><th class="px-3 py-3">Date</th>
        <th class="px-3 py-3 text-right">Total</th><th class="px-3 py-3 text-right">Paid</th><th class="px-3 py-3 text-right">Due</th>
        <th class="px-3 py-3 text-right">Profit</th><th class="px-3 py-3">Status</th><th class="px-6 py-3 text-right">Actions</th>
    </tr></thead>
    <tbody>
    @forelse ($sales as $sale)
        <tr class="border-b border-slate-50 hover:bg-slate-50">
            <td class="px-4 py-3 font-semibold text-slate-500">{{ $loop->iteration + ($sales->firstItem() ? $sales->firstItem() - 1 : 0) }}</td>
            <td class="px-3 py-3 font-semibold text-navy-900 whitespace-nowrap">{{ $sale->invoice_no }}</td>
            <td class="px-3 py-3 whitespace-nowrap">{{ $sale->customer?->name ?? 'Walk-in' }}</td>
            <td class="px-3 py-3 whitespace-nowrap">{{ $sale->sale_date->format(config('freshharvest.date_format')) }}</td>
            <td class="px-3 py-3 text-right font-semibold whitespace-nowrap">Rs {{ number_format($sale->total_amount, 2) }}</td>
            <td class="px-3 py-3 text-right whitespace-nowrap">Rs {{ number_format($sale->paid_amount, 2) }}</td>
            <td class="px-3 py-3 text-right whitespace-nowrap {{ $sale->due_amount > 0 ? 'font-bold text-red-600' : '' }}">Rs {{ number_format($sale->due_amount, 2) }}</td>
            <td class="px-3 py-3 text-right whitespace-nowrap">Rs {{ number_format($sale->profit_amount, 2) }}</td>
            <td class="px-3 py-3 whitespace-nowrap"><span class="rounded-full bg-brand-50 text-brand-700 px-2.5 py-1 text-xs font-bold">{{ ucfirst(str_replace('_', ' ', $sale->status)) }}</span></td>
            <td class="px-6 py-3"><div class="flex justify-end gap-1.5 whitespace-nowrap">
                <a href="{{ route('admin.sales.show', $sale) }}" class="rounded-lg bg-navy-900 px-3 py-1.5 text-xs font-bold text-white">View</a>
                <a href="{{ route('admin.sales.print', $sale) }}?format=thermal" target="_blank" class="rounded-lg bg-navy-900 px-3 py-1.5 text-xs font-bold text-white whitespace-nowrap">Thermal Print</a>
                <a href="{{ route('admin.sales.print', $sale) }}?format=a4" target="_blank" class="rounded-lg ring-1 ring-slate-300 px-3 py-1.5 text-xs font-bold whitespace-nowrap">A4 Print</a>
            </div></td>
        </tr>
    @empty
        <tr><td colspan="10" class="px-6 py-10 text-center text-slate-500">No sales yet. POS se pehli sale karen.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="px-6 py-3">{{ $sales->links() }}</div>
