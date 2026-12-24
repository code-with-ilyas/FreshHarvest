<div class="overflow-x-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><th class="px-4 py-3 font-semibold">S.No</th>
                <th class="px-6 py-3 font-semibold">Supplier</th>
                <th class="px-6 py-3 font-semibold hidden md:table-cell">Phone</th>
                <th class="px-6 py-3 font-semibold">Balance Payable</th>
                <th class="px-6 py-3 font-semibold hidden sm:table-cell">Status</th>
                <th class="px-6 py-3 font-semibold text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($suppliers as $supplier)
                <tr class="hover:bg-slate-50"><td class="px-4 py-3 font-semibold text-slate-500 whitespace-nowrap">{{ $loop->iteration + ($suppliers->firstItem() ? $suppliers->firstItem() - 1 : 0) }}</td>
                    <td class="px-6 py-3.5">
                        <a href="{{ route('admin.suppliers.show', $supplier) }}" class="font-semibold text-navy-900 hover:text-brand-700">{{ $supplier->name }}</a>
                        @if ($supplier->contact_person)<span class="block text-xs text-slate-500">{{ $supplier->contact_person }}</span>@endif
                    </td>
                    <td class="px-6 py-3.5 hidden md:table-cell text-slate-600 whitespace-nowrap">{{ $supplier->phone ?? '—' }}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap">
                        @if ((float) $supplier->current_balance > 0)
                            <span class="font-bold text-red-600">Rs {{ number_format((float) $supplier->current_balance, 2) }}</span>
                        @elseif ((float) $supplier->current_balance < 0)
                            <span class="font-bold text-brand-700">Rs {{ number_format(abs((float) $supplier->current_balance), 2) }} advance</span>
                        @else
                            <span class="text-slate-500">Rs 0.00</span>
                        @endif
                    </td>
                    <td class="px-6 py-3.5 hidden sm:table-cell">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $supplier->is_active ? 'bg-brand-50 text-brand-700 ring-brand-200' : 'bg-red-50 text-red-600 ring-red-200' }}">{{ $supplier->is_active ? 'Active' : 'Inactive' }}</span>
                    </td>
                    <td class="px-6 py-3.5 text-right">
                        <span class="inline-flex flex-nowrap items-center gap-1.5 whitespace-nowrap">
                            <a href="{{ route('admin.suppliers.show', $supplier) }}" class="rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">View</a>
                            @can('suppliers.update')
                                <a href="{{ route('admin.suppliers.edit', $supplier) }}" class="rounded-lg bg-navy-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-navy-700">Edit</a>
                                <form method="POST" action="{{ route('admin.suppliers.toggle-active', $supplier) }}" class="inline">@csrf @method('PATCH')
                                    <button class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold ring-1 {{ $supplier->is_active ? 'text-amber-600 ring-amber-200 hover:bg-amber-50' : 'text-brand-700 ring-brand-200 hover:bg-brand-50' }}">{{ $supplier->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                            @endcan
                            @can('suppliers.delete')
                                <form method="POST" action="{{ route('admin.suppliers.destroy', $supplier) }}" class="inline" onsubmit="return confirm('Delete this supplier?')">@csrf @method('DELETE')
                                    <button class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-red-600 ring-1 ring-red-200 hover:bg-red-50">Delete</button>
                                </form>
                            @endcan
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-6 py-10 text-center text-slate-500">No suppliers found. Add your first supplier.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($suppliers->hasPages())
    <div class="px-6 py-4 border-t border-slate-100 pagination">{{ $suppliers->links() }}</div>
@endif
