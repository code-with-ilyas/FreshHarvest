<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <th class="px-6 py-3 font-semibold">Date</th>
                <th class="px-6 py-3 font-semibold">Expense</th>
                <th class="px-6 py-3 font-semibold hidden md:table-cell">Category</th>
                <th class="px-6 py-3 font-semibold hidden md:table-cell">Method</th>
                <th class="px-6 py-3 font-semibold text-right">Amount</th>
                <th class="px-6 py-3 font-semibold text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($expenses as $expense)
                <tr class="hover:bg-slate-50">
                    <td class="px-6 py-3.5 text-slate-600 whitespace-nowrap">{{ $expense->expense_date->format('d-m-Y') }}</td>
                    <td class="px-6 py-3.5">
                        <span class="font-semibold text-slate-800">{{ $expense->title }}</span>
                        @if ($expense->notes)<span class="block text-xs text-slate-500">{{ $expense->notes }}</span>@endif
                    </td>
                    <td class="px-6 py-3.5 hidden md:table-cell"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 bg-emerald-50 text-emerald-700 ring-emerald-200 whitespace-nowrap">{{ $expense->category?->name ?? '—' }}</span></td>
                    <td class="px-6 py-3.5 hidden md:table-cell text-slate-600 whitespace-nowrap">{{ ucfirst($expense->payment_method) }}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap text-right font-bold text-red-600">Rs {{ number_format((float) $expense->amount, 2) }}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-1.5 flex-nowrap">
                            @can('expenses.update')
                                <a href="{{ route('admin.expenses.edit', $expense) }}" class="rounded-lg bg-navy-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-navy-700 whitespace-nowrap">Edit</a>
                            @endcan
                            @can('expenses.delete')
                                <form method="POST" action="{{ route('admin.expenses.destroy', $expense) }}" onsubmit="return confirm('Delete this expense?')">
                                    @csrf @method('DELETE')
                                    <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 whitespace-nowrap">Delete</button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-6 py-10 text-center text-slate-500">No expenses found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($expenses->hasPages())
    <div class="px-6 py-4 border-t border-slate-100 pagination">{{ $expenses->links() }}</div>
@endif
