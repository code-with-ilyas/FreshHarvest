<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-lg text-navy-900 leading-tight">Inventory</h2>
            <p class="text-xs text-slate-500">Current stock, FIFO batches and stock value</p>
        </div>
    </x-slot>
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Stock Value</p>
                <p class="mt-1 text-2xl font-bold text-brand-700">Rs {{ number_format($summary['stockValue'], 2) }}</p>
                <p class="text-xs text-slate-500">FIFO landed cost</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Active Batches</p>
                <p class="mt-1 text-2xl font-bold text-navy-900">{{ $summary['activeBatches'] }}</p>
                <p class="text-xs text-slate-500">With stock remaining</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Low Stock</p>
                <p class="mt-1 text-2xl font-bold {{ $summary['lowStock'] ? 'text-red-600' : 'text-navy-900' }}">{{ $summary['lowStock'] }}</p>
                <p class="text-xs text-slate-500">Products at / below minimum</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Aging Batches</p>
                <p class="mt-1 text-2xl font-bold {{ $summary['agingBatches'] ? 'text-amber-600' : 'text-navy-900' }}">{{ $summary['agingBatches'] }}</p>
                <p class="text-xs text-slate-500">5+ days old, still in stock</p>
            </div>
        </div>

        @if ($lowStockAlerts->isNotEmpty() || $agingAlerts->isNotEmpty())
            <div class="grid lg:grid-cols-2 gap-4">
                @if ($lowStockAlerts->isNotEmpty())
                    <section class="rounded-2xl bg-red-50 ring-1 ring-red-200 p-5">
                        <h3 class="font-bold text-red-700">Low Stock Alerts</h3>
                        <ul class="mt-2 space-y-1.5 text-sm text-red-800">
                            @foreach ($lowStockAlerts as $alert)
                                <li class="flex justify-between gap-3"><span>{{ $alert->name }}</span><span class="font-semibold whitespace-nowrap">{{ rtrim(rtrim(number_format((float) $alert->current_stock, 3), '0'), '.') }} / min {{ rtrim(rtrim(number_format((float) $alert->minimum_stock, 3), '0'), '.') }} {{ strtoupper($alert->baseUnit()) }}</span></li>
                            @endforeach
                        </ul>
                    </section>
                @endif
                @if ($agingAlerts->isNotEmpty())
                    <section class="rounded-2xl bg-amber-50 ring-1 ring-amber-200 p-5">
                        <h3 class="font-bold text-amber-700">Aging / Expiring Stock</h3>
                        <ul class="mt-2 space-y-1.5 text-sm text-amber-900">
                            @foreach ($agingAlerts as $batch)
                                <li class="flex justify-between gap-3">
                                    <span>{{ $batch->product?->name }} · {{ $batch->batch_no }}</span>
                                    <span class="font-semibold whitespace-nowrap">{{ (int) $batch->purchase_date->diffInDays(now()) }} days old{{ $batch->expiry_date ? ' · exp '.$batch->expiry_date->format('d-m-Y') : '' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        @endif

        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
                <h3 class="font-bold text-navy-900 flex-1">Current Stock</h3>
                <div class="relative">
                    <svg class="h-4 w-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M21 21l-4.3-4.3M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z"/></svg>
                    <input id="stock-search" type="search" value="{{ $search }}" placeholder="Search product, SKU, barcode…"
                           class="w-64 max-w-full rounded-lg border-slate-300 pl-9 pr-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <span class="inline-flex flex-nowrap items-center gap-1.5 whitespace-nowrap">
                    <a href="{{ route('admin.inventory.batches') }}" class="rounded-lg bg-white px-3.5 py-2 text-sm font-semibold text-navy-900 ring-1 ring-slate-300 hover:bg-slate-50">Batches</a>
                    <a href="{{ route('admin.inventory.movements') }}" class="rounded-lg bg-white px-3.5 py-2 text-sm font-semibold text-navy-900 ring-1 ring-slate-300 hover:bg-slate-50">Movements</a>
                    @can('inventory.update')
                        <a href="{{ route('admin.inventory.adjust') }}" class="rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-brand-700">Adjust / Count</a>
                    @endcan
                </span>
            </div>
            <div id="stock-table">
                @include('admin.inventory._stock_table')
            </div>
        </section>
    </div>
    <script>
        (function () {
            const input = document.getElementById('stock-search');
            const target = document.getElementById('stock-table');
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
                    const url = new URL('{{ route('admin.inventory.index') }}', window.location.origin);
                    if (input.value.trim() !== '') url.searchParams.set('search', input.value.trim());
                    load(url.toString());
                }, 300);
            });
            bindPagination();
        })();
    </script>
</x-app-layout>
