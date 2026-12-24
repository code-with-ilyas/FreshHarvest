<div class="overflow-x-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><th class="px-4 py-3 font-semibold">S.No</th>
                <th class="px-6 py-3 font-semibold">Date</th>
                <th class="px-6 py-3 font-semibold">Product</th>
                <th class="px-6 py-3 font-semibold">Reason</th>
                <th class="px-6 py-3 font-semibold hidden md:table-cell">Batch</th>
                <th class="px-6 py-3 font-semibold">Quantity</th>
                <th class="px-6 py-3 font-semibold">Cost</th>
                <th class="px-6 py-3 font-semibold hidden lg:table-cell">Notes</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($wastages as $wastage)
                <tr class="hover:bg-slate-50"><td class="px-4 py-3 font-semibold text-slate-500 whitespace-nowrap">{{ $loop->iteration + ($wastages->firstItem() ? $wastages->firstItem() - 1 : 0) }}</td>
                    <td class="px-6 py-3.5 text-slate-600 whitespace-nowrap">{{ $wastage->wastage_date->format('d-m-Y') }}</td>
                    <td class="px-6 py-3.5 font-semibold text-slate-800">{{ $wastage->product?->name ?? '—' }}</td>
                    <td class="px-6 py-3.5"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 bg-red-50 text-red-600 ring-red-200 whitespace-nowrap">{{ ucfirst($wastage->reason) }}</span></td>
                    <td class="px-6 py-3.5 hidden md:table-cell text-slate-600 whitespace-nowrap">{{ $wastage->batch?->batch_no ?? '—' }}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap font-semibold text-slate-800">{{ rtrim(rtrim(number_format((float) $wastage->quantity, 3), '0'), '.') }} {{ strtoupper($wastage->product?->baseUnit() ?? '') }}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap font-semibold text-red-600">Rs {{ number_format((float) $wastage->cost_amount, 2) }}</td>
                    <td class="px-6 py-3.5 hidden lg:table-cell text-slate-500">{{ $wastage->notes ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-6 py-10 text-center text-slate-500">No wastage recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($wastages->hasPages())
    <div class="px-6 py-4 border-t border-slate-100 pagination">{{ $wastages->links() }}</div>
@endif
