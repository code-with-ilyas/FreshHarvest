<div class="overflow-x-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><th class="px-4 py-3 font-semibold">S.No</th>
                <th class="px-6 py-3 font-semibold">Customer</th>
                <th class="px-6 py-3 font-semibold hidden md:table-cell">Phone</th>
                <th class="px-6 py-3 font-semibold">Balance (Udhar)</th>
                <th class="px-6 py-3 font-semibold hidden lg:table-cell">Credit Limit</th>
                <th class="px-6 py-3 font-semibold hidden sm:table-cell">Status</th>
                <th class="px-6 py-3 font-semibold text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($customers as $customer)
                <tr class="hover:bg-slate-50"><td class="px-4 py-3 font-semibold text-slate-500 whitespace-nowrap">{{ $loop->iteration + ($customers->firstItem() ? $customers->firstItem() - 1 : 0) }}</td>
                    <td class="px-6 py-3.5">
                        <a href="{{ route('admin.customers.show', $customer) }}" class="font-semibold text-navy-900 hover:text-brand-700">{{ $customer->name }}</a>
                        @if ($customer->email)<span class="block text-xs text-slate-500">{{ $customer->email }}</span>@endif
                    </td>
                    <td class="px-6 py-3.5 hidden md:table-cell text-slate-600 whitespace-nowrap">{{ $customer->phone ?? '—' }}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap">
                        @if ((float) $customer->current_balance > 0)
                            <span class="font-bold text-red-600">Rs {{ number_format((float) $customer->current_balance, 2) }}</span>
                        @elseif ((float) $customer->current_balance < 0)
                            <span class="font-bold text-brand-700">Rs {{ number_format(abs((float) $customer->current_balance), 2) }} advance</span>
                        @else
                            <span class="text-slate-500">Rs 0.00</span>
                        @endif
                    </td>
                    <td class="px-6 py-3.5 hidden lg:table-cell text-slate-600 whitespace-nowrap">{{ (float) $customer->credit_limit > 0 ? 'Rs '.number_format((float) $customer->credit_limit, 2) : 'No limit' }}</td>
                    <td class="px-6 py-3.5 hidden sm:table-cell">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $customer->is_active ? 'bg-brand-50 text-brand-700 ring-brand-200' : 'bg-red-50 text-red-600 ring-red-200' }}">{{ $customer->is_active ? 'Active' : 'Inactive' }}</span>
                    </td>
                    <td class="px-6 py-3.5 text-right">
                        <span class="inline-flex flex-nowrap items-center gap-1.5 whitespace-nowrap">
                            <a href="{{ route('admin.customers.show', $customer) }}" class="rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-700">Ledger</a>
                            @can('customers.update')
                                <a href="{{ route('admin.customers.edit', $customer) }}" class="rounded-lg bg-navy-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-navy-700">Edit</a>
                                <form method="POST" action="{{ route('admin.customers.toggle-active', $customer) }}" class="inline">@csrf @method('PATCH')
                                    <button class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold ring-1 {{ $customer->is_active ? 'text-amber-600 ring-amber-200 hover:bg-amber-50' : 'text-brand-700 ring-brand-200 hover:bg-brand-50' }}">{{ $customer->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                            @endcan
                            @can('customers.delete')
                                <form method="POST" action="{{ route('admin.customers.destroy', $customer) }}" class="inline" onsubmit="return confirm('Delete this customer?')">@csrf @method('DELETE')
                                    <button class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-red-600 ring-1 ring-red-200 hover:bg-red-50">Delete</button>
                                </form>
                            @endcan
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-6 py-10 text-center text-slate-500">No customers found. Add your first customer.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($customers->hasPages())
    <div class="px-6 py-4 border-t border-slate-100 pagination">{{ $customers->links() }}</div>
@endif
