<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-bold text-lg text-navy-900 leading-tight whitespace-nowrap">Dashboard</h2>
            <span class="hidden sm:inline-flex rounded-full bg-[#3A1D08] px-4 py-1.5 text-xs font-extrabold text-[#E8B84B] whitespace-nowrap">Design 1 — Classic Gold</span>
        </div>
    </x-slot>

    @php
        $rs = fn ($v) => 'Rs '.number_format((float) $v, 2);
        $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.') ?: '0';
        $hasWeekly = collect($charts['weeklySales'])->sum('sales') > 0;
        $weeklyMax = max(1, collect($charts['weeklySales'])->max('sales'));
        $categoryMax = max(1, collect($categoryToday['categories'])->max('amount'));
        $saleChange = $kpis['yesterdaySales'] > 0 ? round((($kpis['todaySales'] - $kpis['yesterdaySales']) / $kpis['yesterdaySales']) * 100) : null;
        $hasMonthly = collect($charts['monthlyRevenue'])->sum('revenue') > 0;
        $hasProfitLoss = collect($charts['profitLoss'])->contains(fn ($m) => $m['grossProfit'] != 0 || $m['expenses'] != 0);
        $hasPurchaseVsSales = collect($charts['purchaseVsSales'])->contains(fn ($m) => $m['revenue'] > 0 || $m['purchases'] > 0);
    @endphp

    <div class="max-w-7xl mx-auto space-y-4" data-dashboard-design1>
        <div class="min-w-0">
            <h3 class="text-2xl sm:text-[28px] font-extrabold text-[#241305] whitespace-nowrap truncate">Welcome back, {{ auth()->user()->name }}</h3>
            <p class="mt-0.5 text-sm text-[#8A6D3B] whitespace-nowrap truncate">{{ $shop['shop_name'] }} &bull; {{ now()->format('l, '.config('freshharvest.date_format')) }}</p>
        </div>

        <section class="rounded-[22px] bg-[#3A1D08] text-white px-5 sm:px-7 py-5 shadow-md overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-5">
                <div class="min-w-0 flex-1">
                    <h4 class="text-base xl:text-[20px] font-extrabold whitespace-nowrap truncate">Kaju &bull; Pista &bull; Badam &bull; Khajoor &mdash; Fresh &amp; Pure</h4>
                    <p class="mt-1 text-sm text-[#E8D9B8] whitespace-nowrap truncate">Premium dry fruits, daily fresh sale report ready hai</p>
                    @unless ($profileComplete)
                        @can('settings.view')
                            <p class="mt-3 inline-flex flex-wrap items-center gap-2 rounded-lg bg-white/10 px-3 py-2 text-sm">
                                Shop phone/address are not set yet.
                                <a href="{{ route('admin.settings.edit') }}" class="font-semibold underline underline-offset-2">Complete the profile in Settings</a>
                            </p>
                        @endcan
                    @endunless
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    @foreach ([['kaju','Kaju'],['pista','Pista'],['badam','Badam'],['khajoor','Khajoor']] as [$fruit,$label])
                        <figure class="text-center rounded-2xl bg-[#FFF8E8] p-1.5 pb-1 shadow">
                            <img src="{{ \App\Support\DryFruitPhotos::url($fruit) }}" alt="{{ $label }}" class="h-12 w-14 sm:h-14 sm:w-16 rounded-xl object-cover">
                            <figcaption class="mt-1 text-[11px] font-extrabold text-[#3A1D08] whitespace-nowrap">{{ $label }}</figcaption>
                        </figure>
                    @endforeach
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-xl bg-[#C9962E] px-5 py-3 text-sm font-extrabold text-white shadow whitespace-nowrap hover:bg-[#B8860B]">Homepage <span aria-hidden="true">&rarr;</span></a>
                </div>
            </div>
        </section>

        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4" aria-label="Today summary">
            <div class="rounded-2xl bg-white ring-1 ring-[#EADFC6] px-5 py-4 shadow-sm">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#8A6D3B] whitespace-nowrap">Today Sale</p>
                <p class="mt-1.5 text-2xl sm:text-[28px] font-extrabold text-[#241305] whitespace-nowrap">{{ $rs($kpis['todaySales']) }}</p>
                <p class="mt-1 text-xs font-bold {{ $saleChange !== null && $saleChange < 0 ? 'text-red-600' : 'text-emerald-600' }} whitespace-nowrap">
                    @if ($saleChange === null) Aaj ki sale @else {{ $saleChange >= 0 ? '▲' : '▼' }} {{ abs($saleChange) }}% kal se {{ $saleChange >= 0 ? 'zyada' : 'kam' }} @endif
                </p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-[#EADFC6] px-5 py-4 shadow-sm">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#8A6D3B] whitespace-nowrap">Yesterday Sale</p>
                <p class="mt-1.5 text-2xl sm:text-[28px] font-extrabold text-[#241305] whitespace-nowrap">{{ $rs($kpis['yesterdaySales']) }}</p>
                <p class="mt-1 text-xs font-bold text-emerald-600 whitespace-nowrap">Kal ka total</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-[#EADFC6] px-5 py-4 shadow-sm">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#8A6D3B] whitespace-nowrap">Expenses (Today)</p>
                <p class="mt-1.5 text-2xl sm:text-[28px] font-extrabold text-[#241305] whitespace-nowrap">{{ $rs($kpis['todayExpenses']) }}</p>
                <p class="mt-1 text-xs font-bold text-red-600 whitespace-nowrap">▼ Aaj ke kharche</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-[#EADFC6] px-5 py-4 shadow-sm">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#8A6D3B] whitespace-nowrap">Profit (Today)</p>
                <p class="mt-1.5 text-2xl sm:text-[28px] font-extrabold {{ $kpis['netProfit'] < 0 ? 'text-red-600' : 'text-[#241305]' }} whitespace-nowrap">{{ $rs($kpis['netProfit']) }}</p>
                <p class="mt-1 text-xs font-bold text-emerald-600 whitespace-nowrap">▲ Munafa</p>
            </div>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-5 gap-4">
            <div class="lg:col-span-3 rounded-2xl bg-white ring-1 ring-[#EADFC6] shadow-sm px-5 py-4">
                <h3 class="font-extrabold text-[#241305] whitespace-nowrap">Last 7 Days Sale</h3>
                <p class="text-xs text-[#8A6D3B] whitespace-nowrap">Rozana sale — asal records se</p>
                <div class="mt-4 flex h-44 items-end gap-2 sm:gap-3" role="img" aria-label="Last 7 days sale chart">
                    @foreach ($charts['weeklySales'] as $day)
                        <div class="flex min-w-0 flex-1 flex-col items-center justify-end gap-1.5 h-full">
                            <span class="text-[11px] font-extrabold text-[#6B4A12] whitespace-nowrap">{{ $day['sales'] >= 1000 ? round($day['sales'] / 1000).'k' : $rs($day['sales']) }}</span>
                            <div class="w-full max-w-16 rounded-t-lg bg-gradient-to-t from-[#B8860B] to-[#E3B341]" style="height: {{ max(3, round(($day['sales'] / $weeklyMax) * 118)) }}px"></div>
                            <span class="text-[11px] font-semibold text-[#8A6D3B] whitespace-nowrap">{{ $loop->last ? 'Today' : \Illuminate\Support\Str::before($day['label'], ' ') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-2 rounded-2xl bg-white ring-1 ring-[#EADFC6] shadow-sm px-5 py-4">
                <h3 class="font-extrabold text-[#241305] whitespace-nowrap">Today Category-wise Sale</h3>
                <p class="text-xs text-[#8A6D3B] whitespace-nowrap">Aaj ki sale category ke hisaab se</p>
                <div class="mt-4 space-y-4">
                    @forelse ($categoryToday['categories'] as $cat)
                        <div>
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="font-bold text-[#3A1D08] whitespace-nowrap truncate">{{ $cat['name'] }}</span>
                                <span class="font-extrabold text-[#241305] whitespace-nowrap">{{ $rs($cat['amount']) }}</span>
                            </div>
                            <div class="mt-1.5 h-2 rounded-full bg-[#F1E4C3] overflow-hidden">
                                <div class="h-full rounded-full bg-[#C9962E]" style="width: {{ max(2, round(($cat['amount'] / $categoryMax) * 100)) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-slate-500">Aaj abhi koi sale nahi hui.</p>
                    @endforelse
                </div>
                <div class="mt-5 flex items-center justify-between gap-3">
                    <a href="{{ route('admin.reports.category-daily') }}" class="rounded-full bg-[#FBF0D2] px-4 py-1.5 text-xs font-extrabold text-[#8A5A00] whitespace-nowrap hover:bg-[#F5E2AE]">Daily Sale Report</a>
                    <a href="{{ route('admin.reports.category-daily.print') }}" target="_blank" class="rounded-full bg-[#FBF0D2] px-4 py-1.5 text-xs font-extrabold text-[#8A5A00] whitespace-nowrap hover:bg-[#F5E2AE]">A4 Print</a>
                </div>
            </div>
        </section>

        {{-- Baqi real sections neeche --}}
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
