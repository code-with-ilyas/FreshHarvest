<div class="overflow-x-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><th class="px-4 py-3 font-semibold">S.No</th>
                <th class="px-6 py-3 font-semibold">Product</th>
                <th class="px-6 py-3 font-semibold hidden md:table-cell">Category</th>
                <th class="px-6 py-3 font-semibold">Current Stock</th>
                <th class="px-6 py-3 font-semibold hidden sm:table-cell">Minimum</th>
                <th class="px-6 py-3 font-semibold">Stock Value</th>
                <th class="px-6 py-3 font-semibold text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($products as $product)
                <tr class="hover:bg-slate-50"><td class="px-4 py-3 font-semibold text-slate-500 whitespace-nowrap">{{ $loop->iteration + ($products->firstItem() ? $products->firstItem() - 1 : 0) }}</td>
                    <td class="px-6 py-3.5">
                        <span class="flex items-center gap-3">
                            @if ($product->imageUrl())
                                <img src="{{ $product->imageUrl() }}" alt="" class="h-10 w-10 rounded-lg object-cover ring-1 ring-slate-200">
                            @else
                                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-50 text-brand-700 font-bold ring-1 ring-brand-100">{{ strtoupper(substr($product->name, 0, 1)) }}</span>
                            @endif
                            <span class="min-w-0">
                                <span class="block font-semibold text-slate-800">{{ $product->name }}</span>
                                <span class="block text-xs text-slate-500">{{ $product->sku ?? $product->unitLabel() }}</span>
                            </span>
                        </span>
                    </td>
                    <td class="px-6 py-3.5 hidden md:table-cell text-slate-600">{{ $product->category?->name ?? '—' }}</td>
                    <td class="px-6 py-3.5 whitespace-nowrap">
                        <span class="{{ $product->isLowStock() ? 'font-bold text-red-600' : 'font-semibold text-slate-800' }}">{{ rtrim(rtrim(number_format((float) $product->current_stock, 3), '0'), '.') }} {{ strtoupper($product->baseUnit()) }}</span>
                        @if ($product->isLowStock())<span class="block text-xs text-red-500">Low stock</span>@endif
                        @if (abs((float) $product->batch_remaining - (float) $product->current_stock) > 0.0005)
                            <span class="block text-xs text-amber-600">Batches: {{ rtrim(rtrim(number_format((float) $product->batch_remaining, 3), '0'), '.') }}</span>
                        @endif
                    </td>
                    <td class="px-6 py-3.5 hidden sm:table-cell text-slate-600 whitespace-nowrap">{{ rtrim(rtrim(number_format((float) $product->minimum_stock, 3), '0'), '.') }} {{ strtoupper($product->baseUnit()) }}</td>
                    <td class="px-6 py-3.5 font-semibold text-slate-800 whitespace-nowrap">Rs {{ number_format((float) $product->stock_value, 2) }}</td>
                    <td class="px-6 py-3.5 text-right">
                        <span class="inline-flex flex-nowrap items-center gap-1.5 whitespace-nowrap">
                            <a href="{{ route('admin.inventory.ledger', $product) }}" class="rounded-lg bg-navy-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-navy-700">Ledger</a>
                            @can('inventory.update')
                                <a href="{{ route('admin.inventory.adjust', ['product' => $product->id]) }}" class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-50">Adjust</a>
                            @endcan
                            @can('wastage.create')
                                <a href="{{ route('admin.wastage.create', ['product' => $product->id]) }}" class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-red-600 ring-1 ring-red-200 hover:bg-red-50">Wastage</a>
                            @endcan
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-6 py-10 text-center text-slate-500">No products found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($products->hasPages())
    <div class="px-6 py-4 border-t border-slate-100 pagination">{{ $products->links() }}</div>
@endif
