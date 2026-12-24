<div class="overflow-x-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><th class="px-4 py-3 font-semibold">S.No</th>
                <th class="px-6 py-3 font-semibold">Date</th>
                <th class="px-6 py-3 font-semibold">Product</th>
                <th class="px-6 py-3 font-semibold">Type</th>
                <th class="px-6 py-3 font-semibold hidden md:table-cell">Batch</th>
                <th class="px-6 py-3 font-semibold">Quantity</th>
                <th class="px-6 py-3 font-semibold">Balance After</th>
                <th class="px-6 py-3 font-semibold hidden lg:table-cell">Notes</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($movements as $movement)
                <tr class="hover:bg-slate-50"><td class="px-4 py-3 font-semibold text-slate-500 whitespace-nowrap">{{ $loop->iteration + ($movements->firstItem() ? $movements->firstItem() - 1 : 0) }}</td>
                    <td class="px-6 py-3.5 text-slate-600 whitespace-nowrap">{{ $movement->movement_date->format('d-m-Y H:i') }}</td>
                    <td class="px-6 py-3.5 font-semibold text-slate-800">{{ $movement->product?->name ?? '—' }}</td>
                    <td class="px-6 py-3.5"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 bg-brand-50 text-brand-700 ring-brand-200 whitespace-nowrap">{{ ucwords(str_replace('_', ' ', $movement->type)) }}</span></td>
                    <td class="px-6 py-3.5 hidden md:table-cell text-slate-600 whitespace-nowrap">{{ $movement->batch?->batch_no ?? '—' }}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap font-semibold {{ (float) $movement->quantity < 0 ? 'text-red-600' : 'text-brand-700' }}">{{ (float) $movement->quantity > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format((float) $movement->quantity, 3), '0'), '.') }} {{ strtoupper($movement->product?->baseUnit() ?? '') }}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap text-slate-700">{{ rtrim(rtrim(number_format((float) $movement->balance_after, 3), '0'), '.') }} {{ strtoupper($movement->product?->baseUnit() ?? '') }}</td>
                    <td class="px-6 py-3.5 hidden lg:table-cell text-slate-500">{{ $movement->notes ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-6 py-10 text-center text-slate-500">No stock movements yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($movements->hasPages())
    <div class="px-6 py-4 border-t border-slate-100 pagination">{{ $movements->links() }}</div>
@endif
