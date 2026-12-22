<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-lg text-navy-900 leading-tight">Expenses</h2>
            <p class="text-xs text-slate-500">Shop rent, electricity, salaries and daily costs</p>
        </div>
    </x-slot>
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Today's Expenses</p>
                <p class="mt-1 text-2xl font-bold text-red-600">Rs {{ number_format($summary['today'], 2) }}</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">This Month</p>
                <p class="mt-1 text-2xl font-bold text-red-600">Rs {{ number_format($summary['month'], 2) }}</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Month Cash Expenses</p>
                <p class="mt-1 text-2xl font-bold text-navy-900">Rs {{ number_format($summary['monthCash'], 2) }}</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Top Categories (Month)</p>
                @forelse ($summary['byCategory'] as $row)
                    <p class="text-xs text-slate-600 flex justify-between gap-2"><span class="truncate">{{ $row->name ?? 'General' }}</span><b class="whitespace-nowrap">Rs {{ number_format((float) $row->total, 0) }}</b></p>
                @empty
                    <p class="mt-1 text-sm text-slate-500">No expenses this month.</p>
                @endforelse
            </div>
        </div>

        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
                <h3 class="font-bold text-navy-900 flex-1">Expense Records</h3>
                <div class="relative">
                    <svg class="h-4 w-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M21 21l-4.3-4.3M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z"/></svg>
                    <input id="expense-search" type="search" value="{{ $search }}" placeholder="Search title, category, notes…"
                           class="w-64 max-w-full rounded-lg border-slate-300 pl-9 pr-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <a href="{{ route('admin.expense-categories.index') }}" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap">Categories</a>
                @can('expenses.create')
                    <a href="{{ route('admin.expenses.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                        Add Expense
                    </a>
                @endcan
            </div>
            <div id="expense-table">@include('admin.expenses._table')</div>
        </section>
    </div>
    <script>
        (function () {
            const input = document.getElementById('expense-search');
            const target = document.getElementById('expense-table');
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
                    const url = new URL('{{ route('admin.expenses.index') }}', window.location.origin);
                    if (input.value.trim() !== '') url.searchParams.set('search', input.value.trim());
                    load(url.toString());
                }, 300);
            });
            bindPagination();
        })();
    </script>
</x-app-layout>
