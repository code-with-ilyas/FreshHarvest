<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-lg text-navy-900 leading-tight">Expense Categories</h2>
            <p class="text-xs text-slate-500">Rent, electricity, salaries, transport and more</p>
        </div>
    </x-slot>
    <div class="max-w-7xl mx-auto space-y-6">
        @can('expenses.create')
            <form method="POST" action="{{ route('admin.expense-categories.store') }}"
                  class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5 flex flex-wrap items-end gap-3">
                @csrf
                <div class="flex-1 min-w-52">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">New Category *</label>
                    <input name="name" required placeholder="e.g. Generator Fuel" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm">
                    @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="flex-1 min-w-52">
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Description</label>
                    <input name="description" placeholder="Optional" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm">
                </div>
                <button class="rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">Add Category</button>
            </form>
        @endcan

        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
                <h3 class="font-bold text-navy-900 flex-1">Categories</h3>
                <input id="category-search" type="search" value="{{ $search }}" placeholder="Search categories…"
                       class="w-64 max-w-full rounded-lg border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <a href="{{ route('admin.expenses.index') }}" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap">Back to Expenses</a>
            </div>
            <div id="category-table">@include('admin.expenses._categories_table')</div>
        </section>
    </div>
    <script>
        (function () {
            const input = document.getElementById('category-search');
            const target = document.getElementById('category-table');
            let timer = null;
            function load(url) {
                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(r => r.json()).then(data => { target.innerHTML = data.html; bindPagination(); }).catch(() => {});
            }
            function bindPagination() {
                target.querySelectorAll('.pagination a[href], nav a[href]').forEach(a => {
                    a.addEventListener('click', function (e) { e.preventDefault(); load(this.href); });
                });
            }
            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    const url = new URL('{{ route('admin.expense-categories.index') }}', window.location.origin);
                    if (input.value.trim() !== '') url.searchParams.set('search', input.value.trim());
                    load(url.toString());
                }, 300);
            });
            bindPagination();
        })();
    </script>
</x-app-layout>
