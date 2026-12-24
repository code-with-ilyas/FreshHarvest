<div class="overflow-x-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><th class="px-4 py-3 font-semibold">S.No</th>
                <th class="px-6 py-3 font-semibold">Category</th>
                <th class="px-6 py-3 font-semibold">Products</th>
                <th class="px-6 py-3 font-semibold hidden sm:table-cell">Status</th>
                <th class="px-6 py-3 font-semibold text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($categories as $category)
                <tr class="hover:bg-slate-50"><td class="px-4 py-3 font-semibold text-slate-500 whitespace-nowrap">{{ $loop->iteration + ($categories->firstItem() ? $categories->firstItem() - 1 : 0) }}</td>
                    <td class="px-6 py-3.5">
                        <span class="flex items-center gap-3">
                            @if ($category->imageUrl())
                                <img src="{{ $category->imageUrl() }}" alt="" class="h-10 w-10 rounded-lg object-cover ring-1 ring-slate-200">
                            @else
                                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-50 text-brand-700 font-bold ring-1 ring-brand-100">{{ strtoupper(substr($category->name, 0, 1)) }}</span>
                            @endif
                            <span class="min-w-0">
                                <span class="block font-semibold text-slate-800">{{ $category->name }}</span>
                                @if ($category->description)<span class="block text-xs text-slate-500 truncate max-w-xs">{{ $category->description }}</span>@endif
                            </span>
                        </span>
                    </td>
                    <td class="px-6 py-3.5 text-slate-600">{{ $category->products_count }}</td>
                    <td class="px-6 py-3.5 hidden sm:table-cell">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $category->is_active ? 'bg-brand-50 text-brand-700 ring-brand-200' : 'bg-red-50 text-red-600 ring-red-200' }}">{{ $category->is_active ? 'Active' : 'Inactive' }}</span>
                    </td>
                    <td class="px-6 py-3.5 text-right">
                        <span class="inline-flex flex-nowrap items-center gap-1.5 whitespace-nowrap">
                            @can('products.update')
                                <a href="{{ route('admin.categories.edit', $category) }}" class="rounded-lg bg-navy-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-navy-700">Edit</a>
                                <form method="POST" action="{{ route('admin.categories.toggle-active', $category) }}" class="inline">@csrf @method('PATCH')
                                    <button class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold ring-1 {{ $category->is_active ? 'text-amber-600 ring-amber-200 hover:bg-amber-50' : 'text-brand-700 ring-brand-200 hover:bg-brand-50' }}">{{ $category->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                            @endcan
                            @can('products.delete')
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Delete this category?')">@csrf @method('DELETE')
                                    <button class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-red-600 ring-1 ring-red-200 hover:bg-red-50">Delete</button>
                                </form>
                            @endcan
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">No categories found. Add your first category.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($categories->hasPages())
    <div class="px-6 py-4 border-t border-slate-100 pagination">{{ $categories->links() }}</div>
@endif
