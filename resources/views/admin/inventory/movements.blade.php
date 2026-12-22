<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-lg text-navy-900 leading-tight">Stock Movements</h2>
            <p class="text-xs text-slate-500">Every stock in / out with running balance</p>
        </div>
    </x-slot>
    <div class="max-w-7xl mx-auto">
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
                <h3 class="font-bold text-navy-900 flex-1">Stock Movements</h3>
                <div class="relative">
                    <svg class="h-4 w-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M21 21l-4.3-4.3M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z"/></svg>
                    <input id="movements-search" type="search" value="{{ $search }}" placeholder="Search product, type, notes…"
                           class="w-64 max-w-full rounded-lg border-slate-300 pl-9 pr-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <span class="inline-flex flex-nowrap items-center gap-1.5 whitespace-nowrap">
                    <a href="{{ route('admin.inventory.index') }}" class="rounded-lg bg-white px-3.5 py-2 text-sm font-semibold text-navy-900 ring-1 ring-slate-300 hover:bg-slate-50">Current Stock</a>
                    <a href="{{ route('admin.inventory.batches') }}" class="rounded-lg bg-white px-3.5 py-2 text-sm font-semibold text-navy-900 ring-1 ring-slate-300 hover:bg-slate-50">Batches</a>
                </span>
            </div>
            <div id="movements-table">
                @include('admin.inventory._movements_table')
            </div>
        </section>
    </div>
    <script>
        (function () {
            const input = document.getElementById('movements-search');
            const target = document.getElementById('movements-table');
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
                    const url = new URL('{{ route('admin.inventory.movements') }}', window.location.origin);
                    if (input.value.trim() !== '') url.searchParams.set('search', input.value.trim());
                    load(url.toString());
                }, 300);
            });
            bindPagination();
        })();
    </script>
</x-app-layout>
