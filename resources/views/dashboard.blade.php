<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-lg text-navy-900 leading-tight">Dashboard</h2>
            <p class="text-xs text-slate-500">{{ now()->format(config('freshharvest.datetime_format')) }}</p>
        </div>
    </x-slot>

    @php
        $rs = fn ($v) => 'Rs '.number_format((float) $v, 2);
        $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.') ?: '0';
        $hasWeekly = collect($charts['weeklySales'])->sum('sales') > 0;
        $hasMonthly = collect($charts['monthlyRevenue'])->sum('revenue') > 0;
        $hasProfitLoss = collect($charts['profitLoss'])->contains(fn ($m) => $m['grossProfit'] != 0 || $m['expenses'] != 0);
        $hasPurchaseVsSales = collect($charts['purchaseVsSales'])->contains(fn ($m) => $m['revenue'] > 0 || $m['purchases'] > 0);
    @endphp

    <div class="max-w-7xl mx-auto space-y-5">
        <section class="rounded-2xl bg-gradient-to-r from-navy-800 via-brand-700 to-brand-600 text-white px-5 sm:px-6 py-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <h3 class="text-xl font-bold">Welcome, {{ auth()->user()->name }}</h3>
                    <p class="mt-1 text-sm text-brand-100">
                        {{ $shop['shop_name'] }} — {{ \App\Models\Setting::tagline() }}.
                        Every figure below comes from real records; a fresh shop honestly shows zero.
                    </p>
                </div>
                <div class="flex flex-col items-start sm:items-end gap-3">
                    <span class="rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold ring-1 ring-white/20">
                        {{ now()->format('l, '.config('freshharvest.date_format')) }}
                    </span>
                    <div class="flex items-center gap-2">
                        <span class="flex -space-x-3">
                            @foreach (['kaju','pista','badam','khajoor'] as $fruit)
                                <img src="{{ asset('images/dry-fruits/'.$fruit.'.svg') }}" alt="{{ ucfirst($fruit) }}" class="h-11 w-14 rounded-xl object-cover ring-2 ring-white/70 shadow">
                            @endforeach
                        </span>
                        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-brand-800 shadow transition hover:-translate-y-0.5">
                            <i data-lucide="home" class="h-4 w-4"></i> Homepage
                        </a>
                    </div>
                </div>
            </div>
            @unless ($profileComplete)
                @can('settings.view')
                    <p class="mt-3 inline-flex flex-wrap items-center gap-2 rounded-lg bg-white/10 px-3 py-2 text-sm">
                        Shop phone/address are not set yet.
                        <a href="{{ route('admin.settings.edit') }}" class="font-semibold underline underline-offset-2">Complete the profile in Settings</a>
                    </p>
                @endcan
            @endunless
        </section>

        {{-- Alerts appear only when something actually needs attention. --}}
        @if ($lowStock->isNotEmpty() || $agingBatches->isNotEmpty())
            <section class="grid grid-cols-1 lg:grid-cols-2 gap-4" aria-label="Stock alerts">
                @if ($lowStock->isNotEmpty())
                    <div class="rounded-2xl bg-amber-50 ring-1 ring-amber-200 shadow-sm overflow-hidden">
                        <h3 class="px-5 py-4 font-bold text-amber-900 border-b border-amber-100 flex items-center gap-2">
                            <i data-lucide="package" class="h-5 w-5"></i> Low Stock Alerts
                        </h3>
                        @foreach ($lowStock as $product)
                            <div class="px-5 py-3 flex items-center justify-between gap-3 text-sm border-b border-amber-100/70 last:border-0">
                                <span class="min-w-0">
                                    <span class="block font-semibold text-slate-800 truncate">{{ $product->name }}</span>
                                    <span class="text-xs text-slate-500">Minimum {{ $qty($product->minimum_stock) }} {{ $product->unit }}</span>
                                </span>
                                <span class="rounded-full bg-white text-amber-800 ring-1 ring-amber-300 px-2.5 py-1 text-xs font-bold whitespace-nowrap">
                                    {{ $qty($product->current_stock) }} {{ $product->unit }} left
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($agingBatches->isNotEmpty())
                    <div class="rounded-2xl bg-red-50 ring-1 ring-red-200 shadow-sm overflow-hidden">
                        <h3 class="px-5 py-4 font-bold text-red-900 border-b border-red-100 flex items-center gap-2">
                            <i data-lucide="layers" class="h-5 w-5"></i> Expiring / Aging Stock Alerts
                        </h3>
                        @foreach ($agingBatches as $batch)
                            <div class="px-5 py-3 flex items-center justify-between gap-3 text-sm border-b border-red-100/70 last:border-0">
                                <span class="min-w-0">
                                    <span class="block font-semibold text-slate-800 truncate">
                                        {{ $batch->product?->name ?? 'Product' }}
                                        @if ($batch->batch_no)<span class="text-xs font-medium text-slate-500">· {{ $batch->batch_no }}</span>@endif
                                    </span>
                                    <span class="text-xs text-slate-500">
                                        Bought {{ $batch->purchase_date->format(config('freshharvest.date_format')) }} · {{ $batch->age_days }} days old
                                        @if ($batch->expiry_date)
                                            · {{ $batch->days_to_expiry < 0 ? 'Expired '.abs($batch->days_to_expiry).' days ago' : ($batch->days_to_expiry === 0 ? 'Expires today' : 'Expires in '.$batch->days_to_expiry.' '.\Illuminate\Support\Str::plural('day', $batch->days_to_expiry)) }}
                                        @endif
                                    </span>
                                </span>
                                <span class="rounded-full bg-white text-red-700 ring-1 ring-red-300 px-2.5 py-1 text-xs font-bold whitespace-nowrap">
                                    {{ $qty($batch->quantity_remaining) }} {{ $batch->product?->unit }} left
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- KPI cards (real aggregates) --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4" aria-label="Today summary">
            @foreach ([
                ['Today\'s Sales', $kpis['todaySales'], 'shopping-basket', 'Revenue recorded today'],
                ['Today\'s Purchases', $kpis['todayPurchases'], 'truck', 'Stock bought today'],
                ['Today\'s Expenses', $kpis['todayExpenses'], 'wallet', 'Operating expenses today'],
                ['Today\'s Gross Profit', $kpis['grossProfit'], 'trending-up', 'Sales less batch cost'],
                ['Today\'s Net Profit', $kpis['netProfit'], 'circle-dollar-sign', 'After expenses & '.$rs($todayWastage).' wastage'],
                ['Total Stock Value', $kpis['stockValue'], 'package', 'Remaining stock at cost'],
                ['Total Receivables', $kpis['receivables'], 'hand-coins', 'Customer udhar outstanding'],
                ['Total Payables', $kpis['payables'], 'receipt-text', 'Supplier balance outstanding'],
            ] as [$label, $value, $icon, $hint])
                <div class="rounded-2xl bg-white ring-1 ring-slate-200 px-4 sm:px-5 py-5 shadow-sm hover:shadow transition">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                            <i data-lucide="{{ $icon }}" class="h-4 w-4"></i>
                        </span>
                    </div>
                    <p class="mt-2 text-xl sm:text-2xl font-bold break-words {{ $value < 0 ? 'text-red-600' : 'text-navy-900' }}">{{ $rs($value) }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
                </div>
            @endforeach
        </section>

        {{-- Charts --}}
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="lg:col-span-2 rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-5 py-5">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-bold text-navy-900">Weekly Sales Overview</h3>
                    <span class="text-xs font-medium text-slate-500">Last 7 days</span>
                </div>
                @if ($hasWeekly)
                    <div class="mt-3 h-56"><canvas id="weeklySalesChart"></canvas></div>
                @else
                    <p class="mt-10 text-sm text-slate-500 text-center">No sales in the last 7 days yet.</p>
                @endif
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-5 py-5">
                <h3 class="font-bold text-navy-900">Best Selling Fruits</h3>
                @if ($charts['bestSelling']->isEmpty())
                    <p class="mt-10 text-sm text-slate-500 text-center">No sales yet — best sellers will appear here.</p>
                @else
                    <div class="mt-3 h-56"><canvas id="bestSellingChart"></canvas></div>
                @endif
            </div>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-5 py-5">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-bold text-navy-900">Monthly Revenue</h3>
                    <span class="text-xs font-medium text-slate-500">Last 6 months</span>
                </div>
                @if ($hasMonthly)
                    <div class="mt-3 h-56"><canvas id="monthlyRevenueChart"></canvas></div>
                @else
                    <p class="mt-10 text-sm text-slate-500 text-center">No revenue recorded in the last 6 months yet.</p>
                @endif
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-5 py-5">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-bold text-navy-900">Profit &amp; Loss Analysis</h3>
                    <span class="text-xs font-medium text-slate-500">Last 6 months</span>
                </div>
                @if ($hasProfitLoss)
                    <div class="mt-3 h-56"><canvas id="profitLossChart"></canvas></div>
                @else
                    <p class="mt-10 text-sm text-slate-500 text-center">No profit, expense or wastage records yet.</p>
                @endif
            </div>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="lg:col-span-2 rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-5 py-5">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-bold text-navy-900">Purchase vs Sales</h3>
                    <span class="text-xs font-medium text-slate-500">Last 6 months</span>
                </div>
                @if ($hasPurchaseVsSales)
                    <div class="mt-3 h-56"><canvas id="purchaseVsSalesChart"></canvas></div>
                @else
                    <p class="mt-10 text-sm text-slate-500 text-center">No purchases or sales recorded yet.</p>
                @endif
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-5 py-5">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-bold text-navy-900">Expense Categories</h3>
                    <span class="text-xs font-medium text-slate-500">This month</span>
                </div>
                @if ($charts['expenseCategories']->isEmpty())
                    <p class="mt-10 text-sm text-slate-500 text-center">No expenses recorded this month.</p>
                @else
                    <div class="mt-3 h-56"><canvas id="expenseCategoriesChart"></canvas></div>
                @endif
            </div>
        </section>

        {{-- Recent activity --}}
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                <h3 class="px-5 py-4 font-bold text-navy-900 border-b border-slate-100">Recent Sales</h3>
                @forelse ($recentSales as $sale)
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-sm border-b border-slate-50 last:border-0">
                        <span class="min-w-0">
                            <span class="block font-semibold text-slate-800 truncate">{{ $sale->invoice_no }}</span>
                            <span class="block text-xs text-slate-500 truncate">{{ $sale->customer?->name ?? 'Walk-in' }} · {{ $sale->sale_date->format(config('freshharvest.date_format')) }}</span>
                        </span>
                        <span class="text-right shrink-0">
                            <span class="block font-bold text-brand-700">{{ $rs($sale->total_amount) }}</span>
                            @if ((float) $sale->due_amount > 0)<span class="text-xs font-medium text-amber-700">Due {{ $rs($sale->due_amount) }}</span>@endif
                        </span>
                    </div>
                @empty
                    <p class="px-5 py-6 text-sm text-slate-500 text-center">No sales recorded yet.</p>
                @endforelse
            </div>

            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                <h3 class="px-5 py-4 font-bold text-navy-900 border-b border-slate-100">Recent Purchases</h3>
                @forelse ($recentPurchases as $purchase)
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-sm border-b border-slate-50 last:border-0">
                        <span class="min-w-0">
                            <span class="block font-semibold text-slate-800 truncate">{{ $purchase->invoice_no }}</span>
                            <span class="block text-xs text-slate-500 truncate">{{ $purchase->supplier?->name }} · {{ $purchase->purchase_date->format(config('freshharvest.date_format')) }}</span>
                        </span>
                        <span class="text-right shrink-0">
                            <span class="block font-bold text-navy-800">{{ $rs($purchase->total_amount) }}</span>
                            @if ((float) $purchase->due_amount > 0)<span class="text-xs font-medium text-amber-700">Due {{ $rs($purchase->due_amount) }}</span>@endif
                        </span>
                    </div>
                @empty
                    <p class="px-5 py-6 text-sm text-slate-500 text-center">No purchases recorded yet.</p>
                @endforelse
            </div>

            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                <h3 class="px-5 py-4 font-bold text-navy-900 border-b border-slate-100">Recent Payments</h3>
                @forelse ($recentPayments as $payment)
                    @php($isReceipt = $payment->type === 'customer_receipt')
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-sm border-b border-slate-50 last:border-0">
                        <span class="min-w-0">
                            <span class="block font-semibold text-slate-800 truncate">
                                {{ $isReceipt ? ($payment->customer?->name ?? 'Customer') : ($payment->supplier?->name ?? 'Supplier') }}
                            </span>
                            <span class="block text-xs text-slate-500 truncate">
                                {{ $isReceipt ? 'Received' : 'Paid' }} · {{ ucfirst(str_replace('_', ' ', $payment->method)) }} · {{ $payment->payment_date->format(config('freshharvest.date_format')) }}
                            </span>
                        </span>
                        <span class="font-bold shrink-0 {{ $isReceipt ? 'text-brand-700' : 'text-red-600' }}">
                            {{ $isReceipt ? '+' : '-' }} {{ $rs($payment->amount) }}
                        </span>
                    </div>
                @empty
                    <p class="px-5 py-6 text-sm text-slate-500 text-center">No payments recorded yet.</p>
                @endforelse
            </div>
        </section>

        {{-- Wastage + leaders --}}
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                <h3 class="px-5 py-4 font-bold text-navy-900 border-b border-slate-100 flex items-center gap-2">
                    <i data-lucide="recycle" class="h-5 w-5 text-brand-700"></i> Wastage Summary
                </h3>
                <div class="grid grid-cols-2 divide-x divide-slate-100 border-b border-slate-100 text-center">
                    <div class="px-3 py-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Today</p>
                        <p class="mt-1 font-bold text-red-600">{{ $rs($wastageSummary['todayCost']) }}</p>
                    </div>
                    <div class="px-3 py-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">This Month</p>
                        <p class="mt-1 font-bold text-red-600">{{ $rs($wastageSummary['monthCost']) }}</p>
                    </div>
                </div>
                @forelse ($wastageSummary['byReason'] as $row)
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-sm border-b border-slate-50 last:border-0">
                        <span class="font-semibold text-slate-800">{{ ucfirst($row->reason) }}</span>
                        <span class="text-right">
                            <span class="block font-bold text-slate-800">{{ $rs($row->total) }}</span>
                            <span class="text-xs text-slate-500">{{ $qty($row->qty) }} wasted</span>
                        </span>
                    </div>
                @empty
                    <p class="px-5 py-6 text-sm text-slate-500 text-center">No wastage recorded this month.</p>
                @endforelse
                <div class="px-5 py-3 bg-slate-50 text-xs text-slate-500">
                    {{ $wastageSummary['monthEntries'] }} {{ \Illuminate\Support\Str::plural('entry', $wastageSummary['monthEntries']) }} this month · counted once in net profit
                </div>
            </div>

            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                <h3 class="px-5 py-4 font-bold text-navy-900 border-b border-slate-100">Top Customers</h3>
                @forelse ($topCustomers as $customer)
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-sm border-b border-slate-50 last:border-0">
                        <span class="min-w-0">
                            <span class="block font-semibold text-slate-800 truncate">{{ $customer->name }}</span>
                            <span class="text-xs text-slate-500">{{ $customer->sales_count }} {{ \Illuminate\Support\Str::plural('sale', $customer->sales_count) }}</span>
                        </span>
                        <span class="text-right shrink-0">
                            <span class="block font-bold text-brand-700">{{ $rs($customer->total_sales) }}</span>
                            @if ((float) $customer->current_balance > 0)
                                <span class="text-xs font-medium text-amber-700">Udhar {{ $rs($customer->current_balance) }}</span>
                            @endif
                        </span>
                    </div>
                @empty
                    <p class="px-5 py-6 text-sm text-slate-500 text-center">No customers recorded yet.</p>
                @endforelse
            </div>

            <div class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                <h3 class="px-5 py-4 font-bold text-navy-900 border-b border-slate-100">Top Selling Products</h3>
                @forelse ($topProducts as $product)
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-sm border-b border-slate-50 last:border-0">
                        <span class="min-w-0">
                            <span class="block font-semibold text-slate-800 truncate">{{ $product->name }}</span>
                            <span class="text-xs text-slate-500">{{ $qty($product->qty) }} {{ $product->unit }} sold</span>
                        </span>
                        <span class="text-right shrink-0">
                            <span class="block font-bold text-brand-700">{{ $rs($product->revenue) }}</span>
                            <span class="text-xs font-medium {{ (float) $product->profit < 0 ? 'text-red-600' : 'text-slate-500' }}">Profit {{ $rs($product->profit) }}</span>
                        </span>
                    </div>
                @empty
                    <p class="px-5 py-6 text-sm text-slate-500 text-center">No product sales recorded yet.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-5 sm:px-6 py-5">
            <h3 class="font-bold text-navy-900">Modules</h3>
            <p class="mt-1 text-sm text-slate-500">Dashboard is complete and reads the real database. Fruit modules are added phase by phase; their records will appear here automatically.</p>
            <div class="mt-4 flex flex-wrap gap-2 text-xs font-medium text-slate-500">
                @foreach (['Products', 'Purchases', 'Inventory & Batches', 'POS', 'Wastage', 'Customers', 'Accounting', 'Employees', 'Reports'] as $module)
                    <span class="rounded-full bg-brand-50 text-brand-800 ring-1 ring-brand-100 px-2.5 py-1">{{ $module }} — coming</span>
                @endforeach
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.Chart) return;

            const colors = ['#15803D', '#84CC16', '#166534', '#4ade80', '#a3e635', '#f59e0b'];
            const money = value => 'Rs ' + Number(value).toLocaleString('en-PK');
            const baseOptions = {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } },
                    tooltip: { callbacks: { label: context => ` ${context.dataset.label}: ${money(context.parsed.y ?? context.parsed)}` } },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true } },
                    y: { beginAtZero: true, ticks: { callback: value => money(value) }, grid: { color: '#e2e8f0' } },
                },
            };
            const make = (id, config) => {
                const element = document.getElementById(id);
                if (element) new Chart(element, config);
            };

            const weekly = @json($charts['weeklySales']);
            make('weeklySalesChart', {
                type: 'line',
                data: { labels: weekly.map(d => d.label), datasets: [{
                    label: 'Sales', data: weekly.map(d => d.sales), borderColor: '#15803D',
                    backgroundColor: 'rgba(132, 204, 22, 0.18)', fill: true, tension: 0.35,
                    pointBackgroundColor: '#15803D', pointRadius: 3,
                }] },
                options: baseOptions,
            });

            const monthly = @json($charts['monthlyRevenue']);
            make('monthlyRevenueChart', {
                type: 'bar',
                data: { labels: monthly.map(d => d.label), datasets: [{
                    label: 'Revenue', data: monthly.map(d => d.revenue), backgroundColor: '#15803D', borderRadius: 6,
                }] },
                options: baseOptions,
            });

            const profitLoss = @json($charts['profitLoss']);
            make('profitLossChart', {
                type: 'bar',
                data: { labels: profitLoss.map(d => d.label), datasets: [
                    { label: 'Gross Profit', data: profitLoss.map(d => d.grossProfit), backgroundColor: '#15803D', borderRadius: 6 },
                    { label: 'Expenses + Wastage', data: profitLoss.map(d => d.expenses), backgroundColor: '#f59e0b', borderRadius: 6 },
                    { label: 'Net Profit', data: profitLoss.map(d => d.netProfit), type: 'line', borderColor: '#166534', backgroundColor: '#166534', tension: 0.3 },
                ] },
                options: { ...baseOptions, scales: { ...baseOptions.scales, y: { ...baseOptions.scales.y, beginAtZero: false } } },
            });

            const purchaseVsSales = @json($charts['purchaseVsSales']);
            make('purchaseVsSalesChart', {
                type: 'bar',
                data: { labels: purchaseVsSales.map(d => d.label), datasets: [
                    { label: 'Sales', data: purchaseVsSales.map(d => d.revenue), backgroundColor: '#15803D', borderRadius: 6 },
                    { label: 'Purchases', data: purchaseVsSales.map(d => d.purchases), backgroundColor: '#84CC16', borderRadius: 6 },
                ] },
                options: baseOptions,
            });

            const best = @json($charts['bestSelling']);
            make('bestSellingChart', {
                type: 'doughnut',
                data: { labels: best.map(d => `${d.name} (${d.unit})`), datasets: [{ data: best.map(d => d.qty), backgroundColor: colors }] },
                options: {
                    responsive: true, maintainAspectRatio: false, animation: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } },
                        tooltip: { callbacks: { label: context => ` ${context.label}: ${context.parsed}` } },
                    },
                },
            });

            const expenses = @json($charts['expenseCategories']);
            make('expenseCategoriesChart', {
                type: 'doughnut',
                data: { labels: expenses.map(d => d.name), datasets: [{ data: expenses.map(d => d.total), backgroundColor: colors }] },
                options: {
                    responsive: true, maintainAspectRatio: false, animation: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } },
                        tooltip: { callbacks: { label: context => ` ${context.label}: ${money(context.parsed)}` } },
                    },
                },
            });
        });
    </script>
</x-app-layout>
