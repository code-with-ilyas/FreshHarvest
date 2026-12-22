<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ \App\Models\Setting::shopName() }}</title>
        <link rel="icon" href="{{ \App\Models\Setting::logoUrl() ?? asset('favicon.svg') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-800 antialiased">
        <div class="min-h-screen flex">
            {{-- Brand panel --}}
            <div class="hidden lg:flex lg:w-1/2 bg-navy-900 text-white flex-col justify-between p-12">
                <div class="flex items-center gap-3">
                    <x-freshharvest-mark class="h-12 w-12" />
                    <div>
                        <p class="font-bold text-lg leading-tight">{{ \App\Models\Setting::shopName() }}</p>
                        <p class="text-sm text-navy-200">{{ \App\Models\Setting::tagline() }}</p>
                    </div>
                </div>
                <div>
                    <h1 class="text-3xl font-bold leading-snug">Fresh fruit.<br>Clear billing.<br>Honest stock.</h1>
                    <p class="mt-4 text-navy-200 max-w-md">Staff sign-in for the FreshHarvest fruit shop system. Accounts are created by the administrator — there is no public registration.</p>
                </div>
                <p class="text-sm text-navy-300">
                    {{ \App\Models\Setting::get('shop_address') ?: '' }}
                    @if (\App\Models\Setting::get('shop_phone'))
                        <span class="block mt-1">{{ \App\Models\Setting::get('shop_phone') }}</span>
                    @endif
                </p>
            </div>

            {{-- Form panel --}}
            <div class="flex-1 flex flex-col justify-center px-6 py-10 bg-slate-50">
                <div class="w-full max-w-md mx-auto">
                    <div class="lg:hidden flex items-center gap-3 mb-8">
                        <x-freshharvest-mark class="h-11 w-11" />
                        <div>
                            <p class="font-bold leading-tight">{{ \App\Models\Setting::shopName() }}</p>
                            <p class="text-xs text-slate-500">{{ \App\Models\Setting::tagline() }}</p>
                        </div>
                    </div>
                    <div class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 px-6 py-8">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
