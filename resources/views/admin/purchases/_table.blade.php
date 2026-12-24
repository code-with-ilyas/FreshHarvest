<div class="overflow-x-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><th class="px-4 py-3 font-semibold">S.No</th>
                <th class="px-6 py-3 font-semibold">Invoice</th>
                <th class="px-6 py-3 font-semibold hidden md:table-cell">Supplier</th>
                <th class="px-6 py-3 font-semibold">Total</th>
                <th class="px-6 py-3 font-semibold hidden sm:table-cell">Paid</th>
                <th class="px-6 py-3 font-semibold">Due</th>
                <th class="px-6 py-3 font-semibold hidden lg:table-cell">Status</th>
                <th class="px-6 py-3 font-semibold text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($purchases as $purchase)
                <tr class="hover:bg-slate-50"><td class="px-4 py-3 font-semibold text-slate-500 whitespace-nowrap">{{ $loop->iteration + ($purchases->firstItem() ? $purchases->firstItem() - 1 : 0) }}</td>
                    <td class="px-6 py-3.5">
                        <a href="{{ route('admin.purchases.show', $purchase) }}" class="font-semibold text-navy-900 hover:text-brand-700">{{ $purchase->invoice_no }}</a>
                        <span class="block text-xs text-slate-500">{{ $purchase->purchase_date->format(config('freshharvest.date_format')) }}</span>
                    </td>
                    <td class="px-6 py-3.5 hidden md:table-cell text-slate-600">{{ $purchase->supplier?->name ?? '—' }}</td>
                    <td class="px-6 py-3.5 font-semibold text-slate-800 whitespace-nowrap">Rs {{ number_format((float) $purchase->total_amount, 2) }}</td>
                    <td class="px-6 py-3.5 hidden sm:table-cell text-brand-700 whitespace-nowrap">Rs {{ number_format((float) $purchase->paid_amount, 2) }}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap {{ (float) $purchase->due_amount > 0 ? 'font-bold text-red-600' : 'text-slate-500' }}">Rs {{ number_format((float) $purchase->due_amount, 2) }}</td>
                    <td class="px-6 py-3.5 hidden lg:table-cell">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $purchase->status === 'completed' ? 'bg-brand-50 text-brand-700 ring-brand-200' : 'bg-amber-50 text-amber-700 ring-amber-200' }}">{{ ucfirst(str_replace('_', ' ', $purchase->status)) }}</span>
                    </td>
                    <td class="px-6 py-3.5 text-right">
                        <span class="inline-flex flex-nowrap items-center gap-1.5 whitespace-nowrap">
                            <a href="{{ route('admin.purchases.show', $purchase) }}" class="rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">View</a>
                            <a href="{{ route('admin.purchases.print', $purchase) }}" target="_blank" class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50">Print</a>
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-6 py-10 text-center text-slate-500">No purchases found. Record your first purchase.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($purchases->hasPages())
    <div class="px-6 py-4 border-t border-slate-100 pagination">{{ $purchases->links() }}</div>
@endif
