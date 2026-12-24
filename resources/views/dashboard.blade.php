<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-bold text-lg text-navy-900 leading-tight whitespace-nowrap">Dashboard</h2>
        </div>
    </x-slot>

    @php
        $rs = fn ($v) => 'Rs '.number_format((float) $v, 2);
        $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.') ?: '0';
        $weeklyMax = max(1, collect($charts['weeklySales'])->max('sales'));
        $categoryMax = max(1, collect($categoryToday['categories'])->max('amount'));
        $saleChange = $kpis['yesterdaySales'] > 0 ? round((($kpis['todaySales'] - $kpis['yesterdaySales']) / $kpis['yesterdaySales']) * 100) : null;
    @endphp

    <div class="max-w-7xl mx-auto space-y-4" data-dashboard-clean>
        <div class="min-w-0">
            <h3 class="text-2xl sm:text-[28px] font-extrabold text-[#241305] whitespace-nowrap truncate">Dashboard &mdash; Welcome back, {{ auth()->user()->name }}</h3>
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
                            <img src="{{ \App\Support\DryFruitPhotos::url($fruit) }}" alt="" aria-hidden="true" class="h-12 w-14 sm:h-14 sm:w-16 rounded-xl object-cover">
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4" aria-label="Today summary">
            <div class="rounded-2xl bg-white ring-1 ring-[#EADFC6] px-5 py-4 shadow-sm">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#8A6D3B] whitespace-nowrap">Today Sale</p>
                <p class="mt-1.5 text-2xl sm:text-[28px] font-extrabold text-[#241305] whitespace-nowrap">{{ $rs($kpis['todaySales']) }}</p>
                <p class="mt-1 text-xs font-bold {{ $saleChange !== null && $saleChange < 0 ? 'text-red-600' : 'text-[#8A5A00]' }} whitespace-nowrap">
                    @if ($saleChange === null) Aaj ki sale @else {{ $saleChange >= 0 ? '▲' : '▼' }} {{ abs($saleChange) }}% kal se {{ $saleChange >= 0 ? 'zyada' : 'kam' }} @endif
                </p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-[#EADFC6] px-5 py-4 shadow-sm">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#8A6D3B] whitespace-nowrap">Yesterday Sale</p>
                <p class="mt-1.5 text-2xl sm:text-[28px] font-extrabold text-[#241305] whitespace-nowrap">{{ $rs($kpis['yesterdaySales']) }}</p>
                <p class="mt-1 text-xs font-bold text-[#8A5A00] whitespace-nowrap">Kal ka total</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-[#EADFC6] px-5 py-4 shadow-sm">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#8A6D3B] whitespace-nowrap">Expenses (Today)</p>
                <p class="mt-1.5 text-2xl sm:text-[28px] font-extrabold text-[#241305] whitespace-nowrap">{{ $rs($kpis['todayExpenses']) }}</p>
                <p class="mt-1 text-xs font-bold text-red-600 whitespace-nowrap">▼ Aaj ke kharche</p>
            </div>
            <div class="rounded-2xl bg-white ring-1 ring-[#EADFC6] px-5 py-4 shadow-sm">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#8A6D3B] whitespace-nowrap">Profit (Today)</p>
                <p class="mt-1.5 text-2xl sm:text-[28px] font-extrabold {{ $kpis['netProfit'] < 0 ? 'text-red-600' : 'text-[#241305]' }} whitespace-nowrap">{{ $rs($kpis['netProfit']) }}</p>
                <p class="mt-1 text-xs font-bold text-[#8A5A00] whitespace-nowrap">▲ Munafa</p>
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

        {{-- Sirf sidebar links ka real data --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4" aria-label="Shop summary">
            @foreach ([
                ['Categories', $counts['categories'], route('admin.categories.index'), 'products.view'],
                ['Products', $counts['products'], route('admin.products.index'), 'products.view'],
                ['Customers', $counts['customers'], route('admin.customers.index'), 'customers.view'],
                ['Employees', $counts['employees'], route('admin.employees.index'), 'employees.view'],
                ['Users', $counts['users'], route('admin.users.index'), 'users.view'],
                ['Today Invoices', $kpis['todayInvoices'], route('admin.sales.index'), 'sales.view'],
                ['Customer Udhar', $rs($kpis['receivables']), route('admin.customers.index'), 'customers.view'],
                ['Reports', 'Daily Sale', route('admin.reports.index'), 'reports.view'],
            ] as [$label, $value, $url, $permission])
                @can($permission)
                <a href="{{ $url }}" class="rounded-2xl bg-white ring-1 ring-[#EADFC6] px-5 py-4 shadow-sm hover:ring-[#C9962E]">
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#8A6D3B] whitespace-nowrap">{{ $label }}</p>
                    <p class="mt-1.5 text-xl font-extrabold text-[#241305] whitespace-nowrap truncate">{{ $value }}</p>
                </a>
                @endcan
            @endforeach
        </section>

        <section class="rounded-2xl bg-white ring-1 ring-[#EADFC6] shadow-sm overflow-hidden">
            <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-[#F1E4C3]">
                <h3 class="font-extrabold text-[#241305] whitespace-nowrap">Recent Sales</h3>
                <a href="{{ route('admin.sales.index') }}" class="text-xs font-extrabold text-[#8A5A00] whitespace-nowrap">All Sales</a>
            </div>
            @forelse ($recentSales as $sale)
                <div class="px-5 py-3 flex items-center justify-between gap-3 text-sm border-b border-[#FBF3DE] last:border-0">
                    <span class="min-w-0">
                        <span class="block font-semibold text-[#241305] truncate">{{ $sale->invoice_no }}</span>
                        <span class="block text-xs text-[#8A6D3B] truncate">{{ $sale->customer?->name ?? 'Walk-in' }} · {{ $sale->sale_date->format(config('freshharvest.date_format')) }}</span>
                    </span>
                    <span class="text-right shrink-0">
                        <span class="block font-extrabold text-[#8A5A00]">{{ $rs($sale->total_amount) }}</span>
                        @if ((float) $sale->due_amount > 0)<span class="text-xs font-bold text-red-600">Due {{ $rs($sale->due_amount) }}</span>@endif
                    </span>
                </div>
            @empty
                <p class="px-5 py-6 text-sm text-[#8A6D3B] text-center">No sales recorded yet.</p>
            @endforelse
        </section>
    </div>

</x-app-layout>
