<x-app-layout>
    <x-slot name="header"><div>
        <h2 class="font-bold text-lg text-navy-900 leading-tight">{{ $category->exists ? 'Edit Category' : 'Add Category' }}</h2>
        <p class="text-xs text-slate-500">Fruit category details</p>
    </div></x-slot>
    <div class="max-w-3xl mx-auto">
        <form method="POST" enctype="multipart/form-data" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
              class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6 space-y-5">
            @csrf
            @if ($category->exists) @method('PUT') @endif
            <div>
                <label class="block text-sm font-medium text-slate-700">Name *</label>
                <input name="name" value="{{ old('name', $category->name) }}" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Description</label>
                <textarea name="description" rows="3" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('description', $category->description) }}</textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Sort Order</label>
                    <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Image</label>
                    <input type="file" name="image" accept="image/*" class="mt-1 block w-full text-sm text-slate-600">
                    @error('image')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    @if ($category->imageUrl())
                        <span class="mt-2 flex items-center gap-3">
                            <img src="{{ $category->imageUrl() }}" class="h-12 w-12 rounded-lg object-cover ring-1 ring-slate-200" alt="">
                            <label class="inline-flex items-center gap-2 text-sm text-red-600"><input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300 text-red-600 focus:ring-red-500"> Remove image</label>
                        </span>
                    @endif
                </div>
            </div>
            <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"> Active
            </label>
            <div class="flex flex-nowrap gap-2 pt-2">
                <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">{{ $category->exists ? 'Update Category' : 'Save Category' }}</button>
                <a href="{{ route('admin.categories.index') }}" class="rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50 whitespace-nowrap">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
