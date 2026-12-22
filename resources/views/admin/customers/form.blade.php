<x-app-layout>
    <x-slot name="header"><div>
        <h2 class="font-bold text-lg text-navy-900 leading-tight">{{ $customer->exists ? 'Edit Customer' : 'Add Customer' }}</h2>
        <p class="text-xs text-slate-500">Customer profile, opening udhar and credit limit</p>
    </div></x-slot>
    <div class="max-w-4xl mx-auto">
        <form method="POST" action="{{ $customer->exists ? route('admin.customers.update', $customer) : route('admin.customers.store') }}"
              class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6 space-y-5">
            @csrf
            @if ($customer->exists) @method('PUT') @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Customer Name *</label>
                    <input type="text" name="name" required value="{{ old('name', $customer->name) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Phone (WhatsApp)</label>
                    <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}" placeholder="03xx-xxxxxxx" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Email</label>
                    <input type="email" name="email" value="{{ old('email', $customer->email) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Credit Limit (Rs)</label>
                    <input type="number" step="0.01" min="0" name="credit_limit" value="{{ old('credit_limit', $customer->credit_limit ?? 0) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <p class="mt-1 text-xs text-slate-500">0 = no limit. Limit se zyada udhar POS par block hoga.</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700">Address</label>
                    <textarea name="address" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('address', $customer->address) }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Opening Balance (Rs udhar)</label>
                    <input type="number" step="0.01" min="0" name="opening_balance" value="{{ old('opening_balance', $customer->opening_balance ?? 0) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <p class="mt-1 text-xs text-slate-500">Purana udhar jo customer ne dena hai.</p>
                </div>
                <div class="flex items-end pb-1">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $customer->is_active)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Active customer
                    </label>
                </div>
            </div>
            <div class="flex flex-nowrap items-center gap-2 pt-1">
                <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">{{ $customer->exists ? 'Update Customer' : 'Save Customer' }}</button>
                <a href="{{ route('admin.customers.index') }}" class="rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50 whitespace-nowrap">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
