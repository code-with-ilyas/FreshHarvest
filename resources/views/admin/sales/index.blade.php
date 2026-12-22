<x-app-layout>
    <x-slot name="header"><div>
        <h2 class="font-bold text-lg text-navy-900 leading-tight">Sales</h2>
        <p class="text-xs text-slate-500">POS sales, dues and profit</p>
    </div></x-slot>
    <div class="max-w-7xl mx-auto">
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
                <h3 class="font-bold text-navy-900 flex-1">Sales</h3>
                <input id="sale-search" type="search" value="{{ $search }}" placeholder="Search invoice or customer…"
                       class="w-64 max-w-full rounded-lg border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                @can('sales.create')
                    <a href="{{ route('admin.pos.index') }}" class="rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">Open POS</a>
                @endcan
            </div>
            <div id="sales-table">@include('admin.sales._table')</div>
        </section>
    </div>
    <script>
        (function () {
            const input = document.getElementById('sale-search');
            const target = document.getElementById('sales-table');
            let timer = null;
            function load(url) {
                fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(r => r.json()).then(data => { target.innerHTML = data.html; bindPagination(); }).catch(() => {});
            }
            function bindPagination() {
                target.querySelectorAll('nav a[href]').forEach(a => a.addEventListener('click', function (e) { e.preventDefault(); load(this.href); }));
            }
            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    const url = new URL('{{ route('admin.sales.index') }}', window.location.origin);
                    if (input.value.trim() !== '') url.searchParams.set('search', input.value.trim());
                    load(url.toString());
                }, 300);
            });
            bindPagination();
        })();
    </script>
</x-app-layout>
