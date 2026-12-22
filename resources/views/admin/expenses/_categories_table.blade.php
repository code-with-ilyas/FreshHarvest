<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <th class="px-6 py-3 font-semibold">Category</th>
                <th class="px-6 py-3 font-semibold hidden md:table-cell">Expenses</th>
                <th class="px-6 py-3 font-semibold">Status</th>
                <th class="px-6 py-3 font-semibold text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($categories as $category)
                <tr class="hover:bg-slate-50">
                    <td class="px-6 py-3.5">
                        <span class="font-semibold text-slate-800">{{ $category->name }}</span>
                        @if ($category->description)<span class="block text-xs text-slate-500">{{ $category->description }}</span>@endif
                    </td>
                    <td class="px-6 py-3.5 hidden md:table-cell text-slate-600">{{ $category->expenses_count }}</td>
                    <td class="px-6 py-3.5">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 whitespace-nowrap {{ $category->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-500 ring-slate-200' }}">{{ $category->is_active ? 'Active' : 'Inactive' }}</span>
                    </td>
                    <td class="px-6 py-3.5 whitespace-nowrap text-right">
                        <div class="inline-flex items-center gap-1.5 flex-nowrap">
                            @can('expenses.update')
                                <form method="POST" action="{{ route('admin.expense-categories.toggle-active', $category) }}">
                                    @csrf @method('PATCH')
                                    <button class="rounded-lg px-3 py-1.5 text-xs font-semibold whitespace-nowrap {{ $category->is_active ? 'bg-amber-100 text-amber-700 hover:bg-amber-200' : 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' }}">{{ $category->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                            @endcan
                            @can('expenses.delete')
                                <form method="POST" action="{{ route('admin.expense-categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                                    @csrf @method('DELETE')
                                    <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 whitespace-nowrap">Delete</button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-6 py-10 text-center text-slate-500">No expense categories found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($categories->hasPages())
    <div class="px-6 py-4 border-t border-slate-100 pagination">{{ $categories->links() }}</div>
@endif
