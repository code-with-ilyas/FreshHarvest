<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Models\Setting::shopName() }} — {{ \App\Models\Setting::tagline() }}</title>
    <meta name="description" content="{{ \App\Models\Setting::shopName() }} — {{ \App\Models\Setting::tagline() }}. Premium Kaju, Pista, Badam aur Khajoor.">
    <link rel="icon" href="{{ \App\Models\Setting::logoUrl() ?? asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800|playfair-display:600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $shopName = \App\Models\Setting::shopName();
    $tagline = \App\Models\Setting::tagline();
    $phone = trim((string) \App\Models\Setting::get('shop_phone'));
    $address = trim((string) \App\Models\Setting::get('shop_address'));
    $footerText = trim((string) \App\Models\Setting::get('footer_text'));
    $categories = \App\Models\Category::query()->where('is_active', true)
        ->orderBy('sort_order')->orderBy('name')->get();
    $products = \App\Models\Product::query()->with('category')->where('is_active', true)
        ->orderBy('name')->limit(24)->get();
@endphp
<body class="font-sans bg-[#F8EED8] text-[#2B1607] antialiased" data-home-design5>
<div class="min-h-screen bg-[radial-gradient(ellipse_at_top_left,#FCF4E0_0%,#F8EED8_55%,#F3E2C2_100%)]">

    {{-- ================= Header ================= --}}
    <header class="mx-auto flex max-w-[1400px] items-center justify-between gap-4 px-4 py-4 sm:px-8">
        <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3">
            <img src="{{ \App\Models\Setting::logoUrl() }}" alt="{{ $shopName }}"
                 class="h-12 w-12 shrink-0 rounded-full object-cover ring-2 ring-[#C9962E]">
            <span class="min-w-0 leading-tight">
                <span class="block truncate whitespace-nowrap text-lg font-extrabold tracking-tight text-[#2B1607]">{{ $shopName }}</span>
                <span class="block truncate whitespace-nowrap text-[11px] font-semibold uppercase tracking-[0.28em] text-[#A9781F]">{{ $tagline }}</span>
            </span>
        </a>
        <nav class="flex shrink-0 items-center gap-5 text-sm font-bold text-[#2B1607] lg:gap-8">
            <a href="{{ route('home') }}" class="hidden whitespace-nowrap transition hover:text-[#A9781F] md:block">Home</a>
            <a href="#categories" class="hidden whitespace-nowrap transition hover:text-[#A9781F] md:block">Categories</a>
            <a href="#products" class="hidden whitespace-nowrap transition hover:text-[#A9781F] md:block">Products</a>
            <a href="#contact" class="hidden whitespace-nowrap transition hover:text-[#A9781F] md:block">Contact</a>
            @if ($phone !== '')
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"
                   class="hidden items-center gap-1.5 whitespace-nowrap text-[#8A5A17] transition hover:text-[#2B1607] sm:inline-flex">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h2.3a1 1 0 01.95.68l1.2 3.6a1 1 0 01-.27 1.06L7.6 9.9a13 13 0 006.5 6.5l1.56-1.58a1 1 0 011.06-.27l3.6 1.2A1 1 0 0121 16.7V19a2 2 0 01-2 2h-1C10.6 21 3 13.4 3 6V5z"/></svg>
                    {{ $phone }}
                </a>
            @endif
            @auth
                <a href="{{ route('dashboard') }}"
                   class="whitespace-nowrap rounded-full bg-[#C9962E] px-6 py-2.5 font-bold text-white shadow-md shadow-[#C9962E]/30 transition hover:bg-[#A9781F]">Dashboard</a>
            @else
                <a href="{{ route('login') }}"
                   class="whitespace-nowrap rounded-full bg-[#C9962E] px-7 py-2.5 font-bold text-white shadow-md shadow-[#C9962E]/30 transition hover:bg-[#A9781F]">Login</a>
            @endauth
        </nav>
    </header>

    {{-- ================= Hero — Design 5 Minimal Circle ================= --}}
    <main class="mx-auto max-w-[1400px] px-4 sm:px-8">
        <section class="grid items-center gap-10 pb-8 pt-4 lg:grid-cols-2 lg:gap-6 lg:pb-10 lg:pt-8">
            <div class="min-w-0">
                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-white/80 px-4 py-1.5 text-[11px] font-extrabold uppercase tracking-[0.18em] text-[#A9781F] ring-1 ring-[#EAD09E]">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.9 6.3 6.9.8-5.1 4.7 1.4 6.8L12 17.3 5.9 20.6l1.4-6.8L2.2 9.1l6.9-.8L12 2z"/></svg>
                    Fresh Stock Daily
                </span>
                <h1 class="mt-5 font-serif text-5xl font-bold leading-[1.08] text-[#2B1607] sm:text-6xl xl:text-7xl" style="font-family:'Playfair Display',Georgia,serif">
                    Dry Fruits<br>
                    jo <span class="text-[#C9962E]">dil khush</span><br>
                    kar dein
                </h1>
                <p class="mt-5 text-base leading-relaxed text-[#6E4510] sm:text-lg">
                    {{ $shopName }}@if ($address !== '') — {{ $address }}@endif.<br>
                    Premium Kaju, Pista, Badam aur Khajoor.
                </p>
                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="#products"
                       class="inline-flex items-center gap-2 whitespace-nowrap rounded-full bg-[#2B1607] px-7 py-3.5 font-bold text-[#F7EBCB] shadow-lg shadow-[#2B1607]/25 transition hover:-translate-y-0.5 hover:bg-[#3B2410]">
                        Products Dekhen
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/></svg>
                    </a>
                    @if ($phone !== '')
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"
                           class="inline-flex items-center gap-2 whitespace-nowrap rounded-full bg-white/60 px-7 py-3.5 font-bold text-[#8A5A17] ring-2 ring-[#C9962E] transition hover:bg-white">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h2.3a1 1 0 01.95.68l1.2 3.6a1 1 0 01-.27 1.06L7.6 9.9a13 13 0 006.5 6.5l1.56-1.58a1 1 0 011.06-.27l3.6 1.2A1 1 0 0121 16.7V19a2 2 0 01-2 2h-1C10.6 21 3 13.4 3 6V5z"/></svg>
                            {{ $phone }}
                        </a>
                    @endif
                </div>
                <div class="mt-7 flex flex-wrap gap-2.5">
                    @foreach (['Premium Quality', 'Fresh Stock', 'Best Rates'] as $chip)
                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-white/85 px-4 py-2 text-sm font-bold text-[#2B1607] ring-1 ring-[#EAD09E]">
                            <svg class="h-4 w-4 text-[#A9781F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            {{ $chip }}
                        </span>
                    @endforeach
                </div>
            </div>

            {{-- Bari gol Pista photo, chhoti gol photos sath --}}
            <div class="relative mx-auto w-full max-w-[520px]">
                <img src="{{ \App\Support\DryFruitPhotos::url('pista') }}" alt="Pista Pistachio"
                     class="aspect-square w-full rounded-full object-cover shadow-2xl shadow-[#8A5A17]/30 ring-[10px] ring-white">
                <img src="{{ \App\Support\DryFruitPhotos::url('khajoor') }}" alt="Khajoor Dates"
                     class="absolute -right-2 top-2 aspect-square w-[27%] rounded-full object-cover shadow-xl ring-[6px] ring-white sm:-right-4">
                <img src="{{ \App\Support\DryFruitPhotos::url('kaju') }}" alt="Kaju Cashew"
                     class="absolute -left-2 bottom-6 aspect-square w-[30%] rounded-full object-cover shadow-xl ring-[6px] ring-white sm:-left-6">
            </div>
        </section>

        {{-- ================= Categories (real records) ================= --}}
        @if ($categories->isNotEmpty())
            <section id="categories" class="flex flex-wrap items-center justify-center gap-2.5 pb-10">
                @foreach ($categories as $category)
                    <a href="#products"
                       class="whitespace-nowrap rounded-full bg-white/90 px-5 py-2 text-sm font-bold text-[#2B1607] ring-1 ring-[#EAD09E] transition hover:bg-[#2B1607] hover:text-[#F7EBCB]">{{ $category->name }}</a>
                @endforeach
            </section>
        @endif

        {{-- ================= Products (real records) ================= --}}
        @if ($products->isNotEmpty())
            <section id="products" class="pb-14">
                <h2 class="text-center font-serif text-3xl font-bold text-[#2B1607]" style="font-family:'Playfair Display',Georgia,serif">Hamare Products</h2>
                <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($products as $product)
                        <article class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-[#EAD09E]/70 transition hover:-translate-y-1 hover:shadow-xl">
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy"
                                 class="aspect-[4/3] w-full bg-[#FBF3E4] object-cover">
                            <div class="px-4 py-3.5">
                                <p class="truncate whitespace-nowrap font-extrabold text-[#2B1607]">{{ $product->name }}</p>
                                @if ($product->category)
                                    <p class="truncate whitespace-nowrap text-xs font-semibold text-[#A9781F]">{{ $product->category->name }}</p>
                                @endif
                                <p class="mt-1.5 whitespace-nowrap font-extrabold text-[#8A5A17]">
                                    Rs {{ number_format((float) $product->selling_price) }}<span class="text-xs font-semibold text-[#A9781F]"> / {{ strtoupper((string) $product->unit) }}</span>
                                </p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    {{-- ================= Footer bar ================= --}}
    <footer id="contact" class="bg-[#2B1607] text-[#F7EBCB]">
        <div class="mx-auto flex max-w-[1400px] flex-wrap items-center justify-center gap-x-10 gap-y-2 px-4 py-4 text-sm sm:px-8 lg:justify-between">
            <span class="whitespace-nowrap font-bold">{{ $footerText !== '' ? $footerText : $shopName.' — '.$tagline }}</span>
            @if ($address !== '')
                <span class="inline-flex items-center gap-1.5 whitespace-nowrap">
                    <svg class="h-4 w-4 text-[#C9962E]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-5.5-7-11a7 7 0 1114 0c0 5.5-7 11-7 11z"/><circle cx="12" cy="10" r="2.6"/></svg>
                    {{ $address }}
                </span>
            @endif
            @if ($phone !== '')
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="inline-flex items-center gap-1.5 whitespace-nowrap font-bold">
                    <svg class="h-4 w-4 text-[#C9962E]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h2.3a1 1 0 01.95.68l1.2 3.6a1 1 0 01-.27 1.06L7.6 9.9a13 13 0 006.5 6.5l1.56-1.58a1 1 0 011.06-.27l3.6 1.2A1 1 0 0121 16.7V19a2 2 0 01-2 2h-1C10.6 21 3 13.4 3 6V5z"/></svg>
                    {{ $phone }}
                </a>
            @endif
            <span class="hidden whitespace-nowrap text-[#E8C877] lg:block">Kaju &bull; Pista &bull; Badam &bull; Khajoor — Fresh &amp; Pure</span>
        </div>
    </footer>
</div>
</body>
</html>
