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
        <section class="rounded-3xl bg-gradient-to-r from-navy-900 via-navy-800 to-brand-700 text-white px-6 sm:px-8 py-7 shadow-md ring-1 ring-brand-600/40 overflow-hidden relative">
            <div class="flex flex-wrap items-center justify-between gap-6 relative">
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-brand-200 whitespace-nowrap">Welcome back</p>
                    <h3 class="mt-1 text-2xl sm:text-3xl font-extrabold whitespace-nowrap truncate">{{ auth()->user()->name }}</h3>
                    <p class="mt-2 text-base font-bold text-white whitespace-nowrap truncate">{{ $shop['shop_name'] }}</p>
                    <p class="mt-1 text-sm text-brand-100 whitespace-nowrap truncate">Kaju &nbsp;&bull;&nbsp; Pista &nbsp;&bull;&nbsp; Badam &nbsp;&bull;&nbsp; Khajoor &nbsp;&mdash;&nbsp; Fresh &amp; Pure</p>
                    <div class="mt-4 flex flex-wrap items-center gap-2.5">
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-bold ring-1 ring-white/25 whitespace-nowrap">{{ now()->format('l, '.config('freshharvest.date_format')) }}</span>
                        <a href="{{ route('admin.reports.category-daily') }}" class="inline-flex items-center gap-2 rounded-full bg-brand-500 px-4 py-1.5 text-xs font-extrabold text-white shadow whitespace-nowrap hover:bg-brand-400"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 20V10m6 10V4m6 16v-7m4 7H2"/></svg>Daily Sale Report</a>
                    </div>
                </div>
                <div class="flex flex-col items-start sm:items-end gap-4 shrink-0">
                    <div class="flex items-start gap-3 sm:gap-4">
                        @foreach ([['kaju','Kaju'],['pista','Pista'],['badam','Badam'],['khajoor','Khajoor']] as [$fruit,$label])
                            <figure class="text-center">
                                <img src="{{ \App\Support\DryFruitPhotos::url($fruit) }}" alt="{{ $label }}" class="h-16 w-20 sm:h-[4.5rem] sm:w-24 rounded-2xl object-cover ring-2 ring-white/80 shadow-lg">
                                <figcaption class="mt-1.5 text-[11px] font-bold tracking-wide text-brand-50 whitespace-nowrap">{{ $label }}</figcaption>
                            </figure>
                        @endforeach
                    </div>
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-extrabold text-brand-800 shadow-md whitespace-nowrap transition hover:-translate-y-0.5 hover:shadow-lg">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 11l9-8 9 8v9a2 2 0 01-2 2h-4v-7h-6v7H5a2 2 0 01-2-2z"/></svg> Homepage
                    </a>
                </div>
            </div>
            @unless ($profileComplete)
                @can('settings.view')
                    <p class="mt-4 inline-flex flex-wrap items-center gap-2 rounded-lg bg-white/10 px-3 py-2 text-sm relative">
                        Shop phone/address are not set yet.
                        <a href="{{ route('admin.settings.edit') }}" class="font-semibold underline underline-offset-2">Complete the profile in Settings</a>
                    </p>
                @endcan
            @endunless
        </section>

        {{-- KPI cards (real aggregates) --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4" aria-label="Today summary">
            @foreach ([
                ['Today\'s Sales', $kpis['todaySales'], 'shopping-basket', 'Revenue recorded today'],
                ['Yesterday\'s Sales', $kpis['yesterdaySales'], 'history', 'Pichle din ki sale'],
                ['Today\'s Expenses', $kpis['todayExpenses'], 'wallet', 'Operating expenses today'],
                ['Today\'s Gross Profit', $kpis['grossProfit'], 'trending-up', 'Sales less batch cost'],
                ['Today\'s Net Profit', $kpis['netProfit'], 'circle-dollar-sign', 'After expenses & '.$rs($todayWastage).' wastage'],
                ['Today\'s Invoices', $kpis['todayInvoices'], 'receipt-text', 'Aaj ke total bill'],
                ['Total Receivables', $kpis['receivables'], 'hand-coins', 'Customer udhar outstanding'],
                ['Category Sale Report', $kpis['todaySales'], 'chart-column', 'Category-wise daily sale'],
            ] as [$label, $value, $icon, $hint])
                <div class="rounded-2xl bg-white ring-1 ring-slate-200 px-4 sm:px-5 py-5 shadow-sm hover:shadow transition">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                            <i data-lucide="{{ $icon }}" class="h-4 w-4"></i>
                        </span>
                    </div>
                    <p class="mt-2 text-xl sm:text-2xl font-bold break-words {{ $value < 0 ? 'text-red-600' : 'text-navy-900' }}">{{ $label === "Today's Invoices" ? number_format($value) : $rs($value) }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
                </div>
            @endforeach
        </section>

        {{-- Charts --}}
        
        {{-- Category-wise today sale (admin main focus) --}}
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center gap-3">
                <h3 class="font-bold text-navy-900 whitespace-nowrap flex-1">Today Category-wise Sale</h3>
                <span class="text-sm font-bold whitespace-nowrap">Yesterday: {{ $rs($kpis['yesterdaySales']) }}</span>
                <a href="{{ route('admin.reports.category-daily') }}" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-bold text-white whitespace-nowrap hover:bg-brand-700">Daily Sale Report</a>
                <a href="{{ route('admin.reports.category-daily.print') }}" target="_blank" class="rounded-lg bg-navy-900 px-4 py-2 text-sm font-bold text-white whitespace-nowrap">A4 Print</a>
            </div>
            @forelse($categoryToday['categories'] as $cat)
                <div class="px-5 py-3 flex items-center gap-3 border-b border-slate-50 last:border-0 text-sm">
                    <span class="font-bold text-brand-800 whitespace-nowrap truncate flex-1">{{ $cat['name'] }}</span>
                    <span class="text-slate-500 whitespace-nowrap">{{ $qty($cat['qty']) }} qty</span>
                    <span class="font-extrabold text-navy-900 whitespace-nowrap">{{ $rs($cat['amount']) }}</span>
                </div>
            @empty
                <p class="px-5 py-6 text-center text-sm text-slate-500">Aaj abhi koi sale nahi hui.</p>
            @endforelse
        </section>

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
                <h3 class="font-bold text-navy-900">Best Selling Dry Fruits</h3>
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
