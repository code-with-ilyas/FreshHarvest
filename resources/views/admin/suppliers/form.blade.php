<x-app-layout>
    <x-slot name="header"><div>
        <h2 class="font-bold text-lg text-navy-900 leading-tight">{{ $supplier->exists ? 'Edit Supplier' : 'Add Supplier' }}</h2>
        <p class="text-xs text-slate-500">Supplier profile and opening balance</p>
    </div></x-slot>
    <div class="max-w-4xl mx-auto">
        <form method="POST" action="{{ $supplier->exists ? route('admin.suppliers.update', $supplier) : route('admin.suppliers.store') }}"
              class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6 space-y-5">
            @csrf
            @if ($supplier->exists) @method('PUT') @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Supplier Name *</label>
                    <input type="text" name="name" required value="{{ old('name', $supplier->name) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Contact Person</label>
                    <input type="text" name="contact_person" value="{{ old('contact_person', $supplier->contact_person) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $supplier->phone) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Email</label>
                    <input type="email" name="email" value="{{ old('email', $supplier->email) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700">Address</label>
                    <textarea name="address" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('address', $supplier->address) }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Opening Balance (Rs payable)</label>
                    <input type="number" step="0.01" min="0" name="opening_balance" value="{{ old('opening_balance', $supplier->opening_balance ?? 0) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <p class="mt-1 text-xs text-slate-500">Purana baqaya jo supplier ko dena hai.</p>
                </div>
                <div class="flex items-end pb-1">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $supplier->is_active)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Active supplier
                    </label>
                </div>
            </div>
            <div class="flex flex-nowrap items-center gap-2 pt-1">
                <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">{{ $supplier->exists ? 'Update Supplier' : 'Save Supplier' }}</button>
                <a href="{{ route('admin.suppliers.index') }}" class="rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50 whitespace-nowrap">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
