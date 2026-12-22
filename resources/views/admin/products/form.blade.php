<x-app-layout>
    <x-slot name="header"><div>
        <h2 class="font-bold text-lg text-navy-900 leading-tight">{{ $product->exists ? 'Edit Product' : 'Add Product' }}</h2>
        <p class="text-xs text-slate-500">Fruit details, prices and unit</p>
    </div></x-slot>
    <div class="max-w-4xl mx-auto">
        <form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
              class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6 space-y-5">
            @csrf
            @if ($product->exists) @method('PUT') @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Fruit Name *</label>
                    <input type="text" name="name" required value="{{ old('name', $product->name) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Category</label>
                    <select name="category_id" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">— No category —</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id) == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">SKU</label>
                    <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('sku')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Barcode</label>
                    <input type="text" name="barcode" value="{{ old('barcode', $product->barcode) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('barcode')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Unit *</label>
                    <select name="unit" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        @foreach (\App\Models\Product::UNIT_LABELS as $value => $label)
                            <option value="{{ $value }}" @selected(old('unit', $product->unit) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Conversion Factor (1 unit = ? base units)</label>
                    <input type="number" step="0.0001" min="0.0001" name="unit_conversion_factor" value="{{ old('unit_conversion_factor', $product->unit_conversion_factor ?? 1) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <p class="mt-1 text-xs text-slate-500">Example: 1 Crate = 10 KG, 1 Dozen = 12 Piece, 1 Gram = 0.001 KG. Keep 1 for KG/Piece.</p>
                    @error('unit_conversion_factor')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Purchase Price (Rs)</label>
                    <input type="number" name="purchase_price" step="0.01" value="{{ old('purchase_price', $product->purchase_price) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('purchase_price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Selling Price (Rs)</label>
                    <input type="number" name="selling_price" step="0.01" value="{{ old('selling_price', $product->selling_price) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('selling_price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Wholesale Price (Rs)</label>
                    <input type="number" name="wholesale_price" step="0.01" value="{{ old('wholesale_price', $product->wholesale_price) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('wholesale_price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Retail Price (Rs)</label>
                    <input type="number" name="retail_price" step="0.01" value="{{ old('retail_price', $product->retail_price) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('retail_price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Minimum Stock (low-stock alert)</label>
                    <input type="number" name="minimum_stock" step="0.001" value="{{ old('minimum_stock', $product->minimum_stock) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('minimum_stock')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Product Image</label>
                    <input type="file" name="image" accept="image/*" class="mt-1 block w-full text-sm text-slate-600">
                    @error('image')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    @if ($product->imageUrl())
                        <span class="mt-2 flex items-center gap-3">
                            <img src="{{ $product->imageUrl() }}" class="h-12 w-12 rounded-lg object-cover ring-1 ring-slate-200" alt="">
                            <label class="inline-flex items-center gap-2 text-sm text-red-600"><input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300 text-red-600 focus:ring-red-500"> Remove image</label>
                        </span>
                    @endif
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Description</label>
                <textarea name="description" rows="3" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('description', $product->description) }}</textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"> Active
            </label>
            <div class="flex flex-nowrap gap-2 pt-2">
                <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">{{ $product->exists ? 'Update Product' : 'Save Product' }}</button>
                <a href="{{ route('admin.products.index') }}" class="rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50 whitespace-nowrap">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
