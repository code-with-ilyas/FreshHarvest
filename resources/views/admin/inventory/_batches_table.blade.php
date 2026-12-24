<div class="overflow-x-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <th class="px-4 py-3 font-semibold">S.No</th>
                <th class="px-6 py-3 font-semibold">Batch</th>
                <th class="px-6 py-3 font-semibold">Product</th>
                <th class="px-6 py-3 font-semibold hidden md:table-cell">Supplier</th>
                <th class="px-6 py-3 font-semibold">Purchase Date</th>
                <th class="px-6 py-3 font-semibold hidden sm:table-cell">Age</th>
                <th class="px-6 py-3 font-semibold">Remaining</th>
                <th class="px-6 py-3 font-semibold hidden lg:table-cell">Landed Cost</th>
                <th class="px-6 py-3 font-semibold">Value</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($batches as $batch)
                @php $age = (int) $batch->purchase_date->diffInDays(now()); @endphp
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3.5 font-semibold text-slate-500">{{ $loop->iteration + ($batches->firstItem() ? $batches->firstItem() - 1 : 0) }}</td>
                    <td class="px-6 py-3.5 font-semibold text-slate-800 whitespace-nowrap">{{ $batch->batch_no ?? '#'.$batch->id }}</td>
                    <td class="px-6 py-3.5 text-slate-700">{{ $batch->product?->name ?? '—' }}</td>
                    <td class="px-6 py-3.5 hidden md:table-cell text-slate-600">{{ $batch->supplier?->name ?? '—' }}</td>
                    <td class="px-6 py-3.5 text-slate-600 whitespace-nowrap">{{ $batch->purchase_date->format('d-m-Y') }}@if ($batch->expiry_date)<span class="block text-xs {{ $batch->expiry_date->isPast() ? 'text-red-600 font-semibold' : 'text-slate-500' }}">Exp {{ $batch->expiry_date->format('d-m-Y') }}</span>@endif</td>
                    <td class="px-6 py-3.5 hidden sm:table-cell whitespace-nowrap"><span class="{{ $age >= 5 && (float) $batch->quantity_remaining > 0 ? 'font-bold text-amber-600' : 'text-slate-600' }}">{{ $age }} days</span></td>
                    <td class="px-6 py-3.5 whitespace-nowrap font-semibold text-slate-800">{{ rtrim(rtrim(number_format((float) $batch->quantity_remaining, 3), '0'), '.') }} {{ strtoupper($batch->product?->baseUnit() ?? '') }}<span class="block text-xs font-normal text-slate-500">of {{ rtrim(rtrim(number_format((float) $batch->quantity_in, 3), '0'), '.') }}</span></td>
                    <td class="px-6 py-3.5 hidden lg:table-cell text-slate-600 whitespace-nowrap">Rs {{ number_format((float) $batch->unit_cost, 2) }}</td>
                    <td class="px-6 py-3.5 font-semibold text-slate-800 whitespace-nowrap">Rs {{ number_format((float) $batch->quantity_remaining * (float) $batch->unit_cost, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="px-6 py-10 text-center text-slate-500">No batches found. Batches are created by purchases.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($batches->hasPages())
    <div class="px-6 py-4 border-t border-slate-100 pagination">{{ $batches->links() }}</div>
@endif
