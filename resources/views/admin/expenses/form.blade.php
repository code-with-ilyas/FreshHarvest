<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-lg text-navy-900 leading-tight">{{ $expense->exists ? 'Edit Expense' : 'Add Expense' }}</h2>
            <p class="text-xs text-slate-500">Cash expenses appear in the Daily Cashbook automatically</p>
        </div>
    </x-slot>
    <div class="max-w-3xl mx-auto">
        <form method="POST" action="{{ $expense->exists ? route('admin.expenses.update', $expense) : route('admin.expenses.store') }}"
              class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6 space-y-5">
            @csrf
            @if ($expense->exists) @method('PUT') @endif
            <div class="grid sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Category *</label>
                    <select name="expense_category_id" required class="w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm">
                        <option value="">Select category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('expense_category_id', $expense->expense_category_id) == $category->id)>{{ $category->name }}{{ $category->is_active ? '' : ' (inactive)' }}</option>
                        @endforeach
                    </select>
                    @error('expense_category_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Title *</label>
                    <input name="title" value="{{ old('title', $expense->title) }}" required placeholder="e.g. March shop rent"
                           class="w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm">
                    @error('title')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Amount (Rs) *</label>
                    <input name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount', $expense->amount) }}" required
                           class="w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm">
                    @error('amount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Date *</label>
                    <input name="expense_date" type="date" value="{{ old('expense_date', $expense->expense_date?->format('Y-m-d')) }}" required
                           class="w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm">
                    @error('expense_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Payment Method *</label>
                    <select name="payment_method" required class="w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm">
                        @foreach (['cash' => 'Cash', 'bank' => 'Bank', 'jazzcash' => 'JazzCash', 'easypaisa' => 'Easypaisa'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('payment_method', $expense->payment_method) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('payment_method')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Notes</label>
                    <input name="notes" value="{{ old('notes', $expense->notes) }}" placeholder="Optional"
                           class="w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm">
                </div>
            </div>
            <div class="flex items-center gap-3 flex-nowrap">
                <button class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">{{ $expense->exists ? 'Update Expense' : 'Save Expense' }}</button>
                <a href="{{ route('admin.expenses.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
