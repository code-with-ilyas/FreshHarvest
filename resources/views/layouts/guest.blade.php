<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ \App\Models\Setting::shopName() }} — {{ \App\Models\Setting::tagline() }}</title>
        <link rel="icon" href="{{ \App\Models\Setting::logoUrl() ?? asset('favicon.svg') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            .fh-pattern{background-image:radial-gradient(circle at 1px 1px,rgba(255,255,255,.14) 1px,transparent 0);background-size:26px 26px}
            .fh-float{animation:fhFloat 7s ease-in-out infinite}
            @keyframes fhFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}
        </style>
    </head>
    <body class="font-sans text-[#1E293B] antialiased">
        <div class="flex min-h-screen">
            {{-- Brand panel --}}
            <div class="relative hidden overflow-hidden bg-gradient-to-br from-navy-950 via-navy-800 to-brand-600 text-white lg:flex lg:w-[52%] lg:flex-col lg:justify-between lg:p-12 xl:p-16">
                <div class="fh-pattern absolute inset-0"></div>
                <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-accent-500/25 blur-3xl"></div>
                <div class="absolute -bottom-32 -left-24 h-80 w-80 rounded-full bg-brand-400/20 blur-3xl"></div>

                <div class="fh-float absolute right-[14%] top-[24%] rounded-2xl bg-white/10 p-3 ring-1 ring-white/20 backdrop-blur"><i data-lucide="apple" class="h-8 w-8 text-accent-300"></i></div>
                <div class="fh-float absolute bottom-[30%] right-[30%] rounded-2xl bg-white/10 p-3 ring-1 ring-white/20 backdrop-blur" style="animation-delay:2s"><i data-lucide="citrus" class="h-7 w-7 text-amber-300"></i></div>
                <div class="fh-float absolute left-[46%] top-[16%] rounded-2xl bg-white/10 p-3 ring-1 ring-white/20 backdrop-blur" style="animation-delay:3.5s"><i data-lucide="grape" class="h-7 w-7 text-fuchsia-300"></i></div>

                <a href="{{ route('home') }}" class="relative flex items-center gap-3">
                    <x-freshharvest-mark class="h-12 w-12" />
                    <span class="leading-tight">
                        <span class="block text-lg font-extrabold tracking-tight">{{ \App\Models\Setting::shopName() }}</span>
                        <span class="block text-sm font-medium text-accent-300">{{ \App\Models\Setting::tagline() }}</span>
                    </span>
                </a>

                <div class="relative">
                    <h1 class="text-4xl font-extrabold leading-[1.12] tracking-tight xl:text-5xl">
                        Fresh fruit.<br>Clear billing.<br>
                        <span class="bg-gradient-to-r from-accent-300 to-lime-200 bg-clip-text text-transparent">Honest stock.</span>
                    </h1>
                    <p class="mt-5 max-w-md leading-relaxed text-emerald-50/90">
                        Staff sign-in for the {{ \App\Models\Setting::shopName() }} fruit shop system.
                        Accounts are created by the administrator — there is no public registration.
                    </p>
                    <ul class="mt-8 space-y-3 text-sm font-semibold text-emerald-50/95">
                        <li class="flex items-center gap-3"><span class="rounded-lg bg-white/10 p-1.5 ring-1 ring-white/20"><i data-lucide="scale" class="h-4 w-4 text-accent-300"></i></span> Exact decimal KG billing</li>
                        <li class="flex items-center gap-3"><span class="rounded-lg bg-white/10 p-1.5 ring-1 ring-white/20"><i data-lucide="layers" class="h-4 w-4 text-accent-300"></i></span> FIFO batch inventory</li>
                        <li class="flex items-center gap-3"><span class="rounded-lg bg-white/10 p-1.5 ring-1 ring-white/20"><i data-lucide="shield-check" class="h-4 w-4 text-accent-300"></i></span> Role-based staff access</li>
                    </ul>
                </div>

                <p class="relative text-sm text-emerald-50/70">
                    @if (\App\Models\Setting::get('shop_address'))
                        <span class="block">{{ \App\Models\Setting::get('shop_address') }}</span>
                    @endif
                    @if (\App\Models\Setting::get('shop_phone'))
                        <span class="mt-1 block">{{ \App\Models\Setting::get('shop_phone') }}</span>
                    @endif
                    <span class="mt-2 block text-emerald-50/50">{{ \App\Models\Setting::get('footer_text') }}</span>
                </p>
            </div>

            {{-- Form panel --}}
            <div class="relative flex flex-1 flex-col justify-center overflow-hidden bg-gradient-to-br from-brand-50 via-[#F8FAFC] to-accent-50 px-4 py-10 sm:px-6">
                <div class="absolute -right-24 top-0 h-64 w-64 rounded-full bg-brand-200/40 blur-3xl lg:hidden"></div>
                <div class="relative mx-auto w-full max-w-md">
                    <a href="{{ route('home') }}" class="mb-8 flex items-center justify-center gap-3 lg:hidden">
                        <x-freshharvest-mark class="h-12 w-12" />
                        <span class="leading-tight">
                            <span class="block text-lg font-extrabold tracking-tight text-navy-950">{{ \App\Models\Setting::shopName() }}</span>
                            <span class="block text-xs font-semibold text-brand-600">{{ \App\Models\Setting::tagline() }}</span>
                        </span>
                    </a>
                    <div class="rounded-[1.75rem] bg-white/95 px-6 py-9 shadow-2xl shadow-brand-900/10 ring-1 ring-slate-200/80 backdrop-blur sm:px-9">
                        {{ $slot }}
                    </div>
                    <p class="mt-6 text-center text-sm text-slate-400">
                        <a href="{{ route('home') }}" class="font-semibold text-brand-700 transition hover:text-brand-800 hover:underline hover:underline-offset-4">&larr; Back to home</a>
                    </p>
                </div>
            </div>
        </div>
    </body>
</html>
