<div class="overflow-x-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><th class="px-4 py-3 font-semibold">S.No</th>
                <th class="px-6 py-3 font-semibold">Product</th>
                <th class="px-6 py-3 font-semibold hidden md:table-cell">Category</th>
                <th class="px-6 py-3 font-semibold hidden lg:table-cell">Purchase</th>
                <th class="px-6 py-3 font-semibold">Selling</th>
                <th class="px-6 py-3 font-semibold">Stock</th>
                <th class="px-6 py-3 font-semibold hidden sm:table-cell">Status</th>
                <th class="px-6 py-3 font-semibold text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($products as $product)
                <tr class="hover:bg-slate-50"><td class="px-4 py-3 font-semibold text-slate-500 whitespace-nowrap">{{ $loop->iteration + ($products->firstItem() ? $products->firstItem() - 1 : 0) }}</td>
                    <td class="px-6 py-3.5">
                        <span class="flex items-center gap-3">
                            @if ($product->imageUrl())
                                <img src="{{ $product->imageUrl() }}" alt="" class="h-10 w-10 rounded-lg object-contain bg-[#FBF3E4] ring-1 ring-slate-200">
                            @else
                                <img src="{{ \App\Support\DryFruitPhotos::url('kaju') }}" alt="" class="h-10 w-12 rounded-lg object-contain bg-[#FBF3E4] ring-1 ring-slate-200">
                            @endif
                            <span class="min-w-0">
                                <span class="block font-semibold text-slate-800">{{ $product->name }}</span>
                                <span class="block text-xs text-slate-500">{{ $product->sku ?? $product->barcode ?? $product->unitLabel() }}</span>
                            </span>
                        </span>
                    </td>
                    <td class="px-6 py-3.5 hidden md:table-cell text-slate-600">{{ $product->category?->name ?? '—' }}</td>
                    <td class="px-6 py-3.5 hidden lg:table-cell text-slate-600 whitespace-nowrap">Rs {{ number_format((float) $product->purchase_price, 2) }}</td>
                    <td class="px-6 py-3.5 font-semibold text-slate-800 whitespace-nowrap">Rs {{ number_format((float) $product->selling_price, 2) }} <span class="text-xs font-normal text-slate-500">/ {{ strtoupper($product->unit) }}</span></td>
                    <td class="px-6 py-3.5 whitespace-nowrap">
                        <span class="{{ $product->isLowStock() ? 'font-bold text-red-600' : 'text-slate-600' }}">{{ rtrim(rtrim(number_format((float) $product->current_stock, 3), '0'), '.') }} {{ strtoupper($product->unit) }}</span>
                        @if ($product->isLowStock())<span class="block text-xs text-red-500">Low stock</span>@endif
                    </td>
                    <td class="px-6 py-3.5 hidden sm:table-cell">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $product->is_active ? 'bg-brand-50 text-brand-700 ring-brand-200' : 'bg-red-50 text-red-600 ring-red-200' }}">{{ $product->is_active ? 'Active' : 'Inactive' }}</span>
                    </td>
                    <td class="px-6 py-3.5 text-right">
                        <span class="inline-flex flex-nowrap items-center gap-1.5 whitespace-nowrap">
                            @can('products.update')
                                <a href="{{ route('admin.products.edit', $product) }}" class="rounded-lg bg-navy-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-navy-700">Edit</a>
                                <form method="POST" action="{{ route('admin.products.toggle-active', $product) }}" class="inline">@csrf @method('PATCH')
                                    <button class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold ring-1 {{ $product->is_active ? 'text-amber-600 ring-amber-200 hover:bg-amber-50' : 'text-brand-700 ring-brand-200 hover:bg-brand-50' }}">{{ $product->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                            @endcan
                            @can('products.delete')
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="inline" onsubmit="return confirm('Delete this product?')">@csrf @method('DELETE')
                                    <button class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-red-600 ring-1 ring-red-200 hover:bg-red-50">Delete</button>
                                </form>
                            @endcan
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-6 py-10 text-center text-slate-500">No products found. Add your first fruit.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($products->hasPages())
    <div class="px-6 py-4 border-t border-slate-100 pagination">{{ $products->links() }}</div>
@endif
