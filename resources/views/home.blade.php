<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Models\Setting::shopName() }} — {{ \App\Models\Setting::tagline() }}</title>
    <meta name="description" content="{{ \App\Models\Setting::shopName() }} — premium dry fruit shop management: POS, FIFO batch inventory, wastage, accounting and reports.">
    <link rel="icon" href="{{ \App\Models\Setting::logoUrl() ?? asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .fh-pattern{background-image:radial-gradient(circle at 1px 1px,rgba(255,255,255,.14) 1px,transparent 0);background-size:26px 26px}
        .fh-float{animation:fhFloat 6s ease-in-out infinite}
        .fh-float-slow{animation:fhFloat 9s ease-in-out infinite reverse}
        @keyframes fhFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-14px)}}
    </style>
</head>
<body class="font-sans bg-[#FBF6EA] text-[#1E293B] antialiased">

{{-- ================= Top navigation ================= --}}
<header class="fixed inset-x-0 top-0 z-50 bg-navy-900/95 backdrop-blur-md ring-1 ring-black/20">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <x-freshharvest-mark class="h-10 w-10" />
            <span class="leading-tight">
                <span class="block font-extrabold tracking-tight text-white">{{ \App\Models\Setting::shopName() }}</span>
                <span class="block text-xs font-medium text-accent-300">{{ \App\Models\Setting::tagline() }}</span>
            </span>
        </a>
        <nav class="hidden items-center gap-8 text-sm font-semibold text-navy-100 md:flex">
            <a href="#features" class="transition hover:text-accent-300">Features</a>
            <a href="#how" class="transition hover:text-accent-300">How It Works</a>
            <a href="#modules" class="transition hover:text-accent-300">Modules</a>
        </nav>
        <div class="flex items-center gap-2">
            @auth
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-brand-600 to-brand-700 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-brand-600/25 transition hover:shadow-xl hover:shadow-brand-600/30 hover:-translate-y-0.5">
                    <i data-lucide="layout-dashboard" class="h-4 w-4"></i> Dashboard
                </a>
            @else
                <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-brand-600 to-brand-700 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-brand-600/25 transition hover:shadow-xl hover:shadow-brand-600/30 hover:-translate-y-0.5">
                    <i data-lucide="log-in" class="h-4 w-4"></i> Staff Login
                </a>
            @endauth
        </div>
    </div>
</header>

{{-- ================= Hero ================= --}}
<section class="relative overflow-hidden bg-gradient-to-br from-navy-950 via-navy-800 to-brand-600 pt-16 text-white">
    <div class="fh-pattern absolute inset-0"></div>
    <div class="absolute -right-32 -top-32 h-96 w-96 rounded-full bg-accent-500/25 blur-3xl"></div>
    <div class="absolute -left-40 bottom-0 h-96 w-96 rounded-full bg-brand-400/20 blur-3xl"></div>

    {{-- floating fruit chips --}}
    <div class="fh-float absolute left-[6%] top-32 hidden rounded-2xl bg-white/10 p-3 ring-1 ring-white/20 backdrop-blur lg:block"><img src="{{ \App\Support\DryFruitPhotos::url('kaju') }}" alt="" class="h-10 w-12 rounded-lg object-cover"></div>
    <div class="fh-float-slow absolute right-[8%] top-40 hidden rounded-2xl bg-white/10 p-3 ring-1 ring-white/20 backdrop-blur lg:block"><img src="{{ \App\Support\DryFruitPhotos::url('pista') }}" alt="" class="h-10 w-12 rounded-lg object-cover"></div>
    <div class="fh-float absolute bottom-40 left-[12%] hidden rounded-2xl bg-white/10 p-3 ring-1 ring-white/20 backdrop-blur lg:block" style="animation-delay:1.5s"><img src="{{ \App\Support\DryFruitPhotos::url('badam') }}" alt="" class="h-10 w-12 rounded-lg object-cover"></div>

    <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-4 pb-24 pt-16 sm:px-6 lg:grid-cols-2 lg:px-8 lg:pb-32 lg:pt-24">
        <div>
            <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-xs font-bold uppercase tracking-widest text-accent-300 ring-1 ring-white/20">
                <i data-lucide="nut" class="h-3.5 w-3.5"></i> Premium Quality Dry Fruits
            </span>
            <h1 class="mt-6 whitespace-nowrap font-extrabold leading-tight tracking-tight text-[clamp(1rem,2.1vw,1.95rem)]">Kaju, Pista, Badam <span class="bg-gradient-to-r from-accent-300 via-accent-200 to-accent-400 bg-clip-text text-transparent">— Fresh &amp; Pure</span></h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-brand-50/90">
                POS billing by exact weight, FIFO batch stock, wastage control and honest profit —
                one beautiful system built only for dry fruit shops.
            </p>
            <div class="mt-9 flex flex-wrap items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 rounded-2xl bg-white px-6 py-3.5 font-bold text-brand-800 shadow-xl transition hover:-translate-y-0.5 hover:shadow-2xl">
                        Open Dashboard <i data-lucide="arrow-right" class="h-5 w-5"></i>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-2xl bg-white px-6 py-3.5 font-bold text-brand-800 shadow-xl transition hover:-translate-y-0.5 hover:shadow-2xl">
                        Staff Login <i data-lucide="arrow-right" class="h-5 w-5"></i>
                    </a>
                @endauth
                <a href="#features" class="inline-flex items-center gap-2 rounded-2xl bg-white/10 px-6 py-3.5 font-bold text-white ring-1 ring-white/30 backdrop-blur transition hover:bg-white/20">
                    Explore Features
                </a>
            </div>
            <div class="mt-10 flex flex-wrap gap-x-8 gap-y-3 text-sm font-semibold text-brand-50/90">
                <span class="inline-flex items-center gap-2"><i data-lucide="scale" class="h-4 w-4 text-accent-300"></i> Decimal KG billing</span>
                <span class="inline-flex items-center gap-2"><i data-lucide="layers" class="h-4 w-4 text-accent-300"></i> FIFO batches</span>
                <span class="inline-flex items-center gap-2"><i data-lucide="printer" class="h-4 w-4 text-accent-300"></i> Thermal receipts</span>
            </div>
        </div>

        {{-- Illustrative app preview --}}
        <div class="relative">
            <div class="absolute -inset-6 rounded-[2rem] bg-accent-500/20 blur-2xl"></div>
            <div class="relative rounded-3xl bg-white p-5 text-slate-800 shadow-2xl sm:p-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <x-freshharvest-mark class="h-9 w-9" />
                        <div class="leading-tight">
                            <p class="text-sm font-extrabold text-white">{{ \App\Models\Setting::shopName() }} POS</p>
                            <p class="text-xs text-slate-400">Sample screen</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-bold text-brand-700 ring-1 ring-brand-100">Counter Open</span>
                </div>
                <div class="mt-5 space-y-2.5">
                    @foreach ([['kaju', 'Kaju Cashew', '2.500 KG'], ['pista', 'Pista Pistachio', '1.750 KG'], ['badam', 'Badam Almond', '0.500 KG'], ['khajoor', 'Khajoor Dates', '2 KG']] as [$fruit, $name, $qty])
                        <div class="flex items-center justify-between rounded-2xl bg-slate-50 px-4 py-3 ring-1 ring-slate-100 transition hover:bg-brand-50/60">
                            <span class="flex items-center gap-3">
                                <img src="{{ \App\Support\DryFruitPhotos::url($fruit) }}" alt="{{ $name }}" class="h-11 w-14 rounded-xl object-cover ring-1 ring-slate-200">
                                <span class="text-sm font-bold text-slate-700">{{ $name }}</span>
                            </span>
                            <span class="rounded-lg bg-white px-2.5 py-1 text-sm font-extrabold text-brand-700 ring-1 ring-slate-200">{{ $qty }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-5 grid grid-cols-3 gap-2.5 text-center">
                    <div class="rounded-2xl bg-brand-600 px-2 py-3 text-white"><i data-lucide="banknote" class="mx-auto h-5 w-5"></i><p class="mt-1 text-xs font-bold">Cash</p></div>
                    <div class="rounded-2xl bg-slate-100 px-2 py-3 text-slate-600"><i data-lucide="smartphone" class="mx-auto h-5 w-5"></i><p class="mt-1 text-xs font-bold">JazzCash</p></div>
                    <div class="rounded-2xl bg-slate-100 px-2 py-3 text-slate-600"><i data-lucide="hand-coins" class="mx-auto h-5 w-5"></i><p class="mt-1 text-xs font-bold">Udhar</p></div>
                </div>
            </div>
            <div class="fh-float absolute -bottom-6 -left-4 hidden items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-xl ring-1 ring-slate-100 sm:flex">
                <span class="rounded-xl bg-accent-50 p-2 text-accent-600"><i data-lucide="trending-up" class="h-5 w-5"></i></span>
                <span class="leading-tight"><span class="block text-sm font-extrabold text-navy-900">Honest Profit</span><span class="block text-xs text-slate-400">COGS + wastage counted once</span></span>
            </div>
        </div>
    </div>
    <svg class="relative block w-full text-[#FBF6EA]" viewBox="0 0 1440 70" preserveAspectRatio="none" fill="currentColor"><path d="M0,40 C360,90 1080,-10 1440,40 L1440,70 L0,70 Z"/></svg>
</section>

{{-- ================= Fruit gallery ================= --}}
<section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8" aria-label="Dry fruits">
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ([['kaju','Kaju Cashew'],['pista','Pista Pistachio'],['badam','Badam Almond'],['akhrot','Akhrot Walnut'],['kishmish','Kishmish Raisin'],['khajoor','Khajoor Dates']] as [$fruit,$label])
            <figure class="group overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-slate-200/70 transition hover:-translate-y-1 hover:shadow-xl">
                <img src="{{ \App\Support\DryFruitPhotos::url($fruit) }}" alt="{{ $label }}" class="aspect-[4/3] w-full object-contain bg-[#FBF3E4] transition duration-300 group-hover:scale-105" loading="lazy">
                <figcaption class="px-4 py-3 text-center text-sm font-extrabold text-navy-950">{{ $label }}</figcaption>
            </figure>
        @endforeach
    </div>
</section>

{{-- ================= Features ================= --}}
<section id="features" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-2xl text-center">
        <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-brand-600">Everything a dry fruit shop needs</p>
        <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-navy-950 sm:text-4xl">Built for premium dry fruit stock,<br class="hidden sm:block"> priced by weight.</h2>
        <p class="mt-4 text-slate-500">Dry fruit is not general store stock. {{ \App\Models\Setting::shopName() }} tracks every batch, every gram and every rupee of wastage.</p>
    </div>

    <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ([
            ['shopping-basket', 'Fast POS Billing', 'Search, barcode and category grid with exact decimal quantities — 0.250 KG, 1.750 KG — split payments, credit sales and thermal receipts.', 'from-brand-600 to-brand-700'],
            ['layers', 'FIFO Batch Inventory', 'Every purchase is a batch with its own landed cost. Sales consume the oldest batch first, so stock value and profit stay true.', 'from-brand-500 to-brand-600'],
            ['recycle', 'Wastage Control', 'Damaged and unsold dry fruit recorded against its batch. Stock drops and the loss hits profit exactly once — never twice.', 'from-accent-500 to-accent-600'],
            ['wallet', 'Accounting & Cashbook', 'Daily cash in/out, expenses, customer udhar and supplier payables with full ledgers and statements.', 'from-teal-500 to-brand-600'],
            ['bar-chart-3', 'Reports & Analytics', 'Daily to annual sales, profit & loss, stock valuation, best and slow selling dry fruits — PDF, Excel and print.', 'from-brand-700 to-navy-800'],
            ['shield-check', 'Roles & Permissions', 'Super Admin, Owner, Manager, Cashier and Stock Manager — each sees only their work, with an activity log.', 'from-navy-700 to-navy-900'],
        ] as [$icon, $title, $text, $gradient])
            <article class="group rounded-3xl bg-white p-7 shadow-sm ring-1 ring-slate-200/70 transition duration-300 hover:-translate-y-1.5 hover:shadow-xl hover:shadow-brand-600/10">
                <span class="inline-flex rounded-2xl bg-gradient-to-br {{ $gradient }} p-3.5 text-white shadow-lg transition group-hover:scale-110">
                    <i data-lucide="{{ $icon }}" class="h-6 w-6"></i>
                </span>
                <h3 class="mt-5 text-lg font-extrabold text-navy-950">{{ $title }}</h3>
                <p class="mt-2 leading-relaxed text-slate-500">{{ $text }}</p>
            </article>
        @endforeach
    </div>
</section>

{{-- ================= How it works ================= --}}
<section id="how" class="bg-white py-20 ring-1 ring-slate-100">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-xs font-extrabold uppercase tracking-[0.2em] text-brand-600">How it works</p>
            <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-navy-950 sm:text-4xl">From mandi to counter in three steps</h2>
        </div>
        <div class="relative mt-14 grid gap-10 md:grid-cols-3">
            <div class="absolute left-0 right-0 top-8 hidden border-t-2 border-dashed border-brand-100 md:block"></div>
            @foreach ([
                ['truck', '1 · Purchase', 'Buy from any supplier at their price. Transport and loading charges fold into the batch cost automatically.'],
                ['scale', '2 · Sell by Weight', 'POS bills exact KG quantities, deducts the oldest batch first and prints a clean thermal receipt.'],
                ['trending-up', '3 · Know Your Profit', 'Dashboard shows sales, COGS, wastage and expenses — gross and net profit from real records, every day.'],
            ] as [$icon, $title, $text])
                <div class="relative text-center">
                    <span class="relative z-10 mx-auto inline-flex rounded-3xl bg-gradient-to-br from-brand-600 to-accent-500 p-4 text-white shadow-xl shadow-brand-600/25 ring-8 ring-white">
                        <i data-lucide="{{ $icon }}" class="h-7 w-7"></i>
                    </span>
                    <h3 class="mt-5 text-lg font-extrabold text-navy-950">{{ $title }}</h3>
                    <p class="mx-auto mt-2 max-w-sm leading-relaxed text-slate-500">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ================= Modules strip + CTA ================= --}}
<section id="modules" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-center gap-2.5">
        @foreach (['Products & Categories', 'Purchases', 'POS & Sales', 'Inventory', 'Wastage', 'Customers', 'Suppliers', 'Expenses', 'Employees', 'Reports', 'Settings'] as $module)
            <span class="rounded-full bg-white px-4 py-2 text-sm font-bold text-slate-600 ring-1 ring-slate-200 transition hover:bg-brand-50 hover:text-brand-700 hover:ring-brand-200">{{ $module }}</span>
        @endforeach
    </div>

    <div class="relative mt-16 overflow-hidden rounded-[2rem] bg-gradient-to-br from-navy-900 via-brand-700 to-brand-600 px-6 py-14 text-center text-white shadow-2xl shadow-brand-700/30 sm:px-12">
        <div class="fh-pattern absolute inset-0"></div>
        <div class="relative">
            <x-freshharvest-mark class="mx-auto h-14 w-14" />
            <h2 class="mt-6 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ \App\Models\Setting::tagline() }}</h2>
            <p class="mx-auto mt-3 max-w-xl text-brand-50/90">Staff accounts are created by the administrator. Sign in to open your shop dashboard.</p>
            @auth
                <a href="{{ route('dashboard') }}" class="mt-8 inline-flex items-center gap-2 rounded-2xl bg-white px-7 py-3.5 font-bold text-brand-800 shadow-xl transition hover:-translate-y-0.5 hover:shadow-2xl">
                    Open Dashboard <i data-lucide="arrow-right" class="h-5 w-5"></i>
                </a>
            @else
                <a href="{{ route('login') }}" class="mt-8 inline-flex items-center gap-2 rounded-2xl bg-white px-7 py-3.5 font-bold text-brand-800 shadow-xl transition hover:-translate-y-0.5 hover:shadow-2xl">
                    Staff Login <i data-lucide="arrow-right" class="h-5 w-5"></i>
                </a>
            @endauth
        </div>
    </div>
</section>

{{-- ================= Footer ================= --}}
<footer class="bg-navy-950 text-brand-50/80">
    <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-6 px-4 py-12 sm:px-6 md:flex-row lg:px-8">
        <div class="flex items-center gap-3">
            <x-freshharvest-mark class="h-10 w-10" />
            <span class="leading-tight">
                <span class="block font-extrabold text-white">{{ \App\Models\Setting::shopName() }}</span>
                <span class="block text-xs">{{ \App\Models\Setting::tagline() }}</span>
            </span>
        </div>
        <div class="text-center text-sm md:text-right">
            @if (\App\Models\Setting::get('shop_address'))
                <p>{{ \App\Models\Setting::get('shop_address') }}</p>
            @endif
            @if (\App\Models\Setting::get('shop_phone'))
                <p class="mt-1">{{ \App\Models\Setting::get('shop_phone') }}</p>
            @endif
            <p class="mt-2 text-brand-50/50">{{ \App\Models\Setting::get('footer_text') }}</p>
        </div>
    </div>
</footer>

</body>
</html>
