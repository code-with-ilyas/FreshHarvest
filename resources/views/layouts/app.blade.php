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
    <body class="font-sans antialiased bg-[#FBF6EA] text-[#1E293B]">
        <div class="min-h-screen" x-data="{ sidebarOpen: false }">
            {{-- Mobile overlay --}}
            <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-navy-950/60 lg:hidden"></div>

            {{-- Sidebar --}}
            <aside class="fixed inset-y-0 left-0 z-40 flex h-[100dvh] w-64 flex-col overflow-hidden bg-[#2B1607] text-[#F7EBCB] shadow-[4px_0_24px_rgba(43,22,7,0.25)] transform transition-transform duration-200 lg:translate-x-0" data-fixed-sidebar data-sidebar-design1
                   :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 pt-4 pb-3">
                    <x-freshharvest-mark class="h-11 w-11" />
                    <span class="min-w-0">
                        <span class="block font-bold text-[15px] leading-tight truncate text-white">{{ \App\Models\Setting::shopName() }}</span>
                        <span class="block text-xs text-accent-300 truncate">{{ \App\Models\Setting::tagline() }}</span>
                    </span>
                </a>

                <nav class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 py-2 space-y-1 text-sm">
                    @can('dashboard.view')
                        <a href="{{ route('dashboard') }}"
                           class="flex h-10 items-center gap-3 px-3 rounded-xl whitespace-nowrap leading-none {{ request()->routeIs('dashboard') ? 'bg-[#C9962E] text-white font-semibold shadow-md shadow-black/25' : 'text-[#F3E3C2] hover:bg-white/5 hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v3a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10-3a1 1 0 011-1h4a1 1 0 011 1v7a1 1 0 01-1 1h-4a1 1 0 01-1-1v-7z"/></svg>
                            Dashboard
                        </a>
                    @endcan

                    @can('sales.create')
                        <a href="{{ route('admin.pos.index') }}"
                           class="flex h-10 items-center gap-3 px-3 rounded-xl whitespace-nowrap leading-none {{ request()->routeIs('admin.pos.*') ? 'bg-[#C9962E] text-white font-semibold shadow-md shadow-black/25' : 'text-[#F3E3C2] hover:bg-white/5 hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-5h15L21 9M3 9h18M3 9v10a1 1 0 001 1h16a1 1 0 001-1V9M9 13h6"/></svg>
                            POS Sale
                        </a>
                    @endcan
                    @can('sales.view')
                        <a href="{{ route('admin.sales.index') }}"
                           class="flex h-10 items-center gap-3 px-3 rounded-xl whitespace-nowrap leading-none {{ request()->routeIs('admin.sales.*') ? 'bg-[#C9962E] text-white font-semibold shadow-md shadow-black/25' : 'text-[#F3E3C2] hover:bg-white/5 hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h10v18l-2-1.5L13 21l-1-1.5L11 21l-2-1.5L7 21zM10 8h4m-4 4h4"/></svg>
                            Sales
                        </a>
                    @endcan

                    @can('products.view')
                        <a href="{{ route('admin.categories.index') }}"
                           class="flex h-10 items-center gap-3 px-3 rounded-xl whitespace-nowrap leading-none {{ request()->routeIs('admin.categories.*') ? 'bg-[#C9962E] text-white font-semibold shadow-md shadow-black/25' : 'text-[#F3E3C2] hover:bg-white/5 hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/></svg>
                            Categories
                        </a>
                        <a href="{{ route('admin.products.index') }}"
                           class="flex h-10 items-center gap-3 px-3 rounded-xl whitespace-nowrap leading-none {{ request()->routeIs('admin.products.*') ? 'bg-[#C9962E] text-white font-semibold shadow-md shadow-black/25' : 'text-[#F3E3C2] hover:bg-white/5 hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3c1 2 3 3 5 3-1 2-3 3-5 3-2 0-4-1-5-3 2 0 4-1 5-3zm0 6v3m0 0c-4 0-7 3-7 6.5C5 21 8 22 12 22s7-1 7-3.5C19 15 16 12 12 12z"/></svg>
                            Products
                        </a>
                    @endcan

                    @can('customers.view')
                        <a href="{{ route('admin.customers.index') }}"
                           class="flex h-10 items-center gap-3 px-3 rounded-xl whitespace-nowrap leading-none {{ request()->routeIs('admin.customers.*') ? 'bg-[#C9962E] text-white font-semibold shadow-md shadow-black/25' : 'text-[#F3E3C2] hover:bg-white/5 hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 015-3.87M12 12a4 4 0 100-8 4 4 0 000 8zm6-4a3 3 0 11-3-3"/></svg>
                            Customers
                        </a>
                    @endcan

                    @can('expenses.view')
                        <a href="{{ route('admin.expenses.index') }}"
                           class="flex h-10 items-center gap-3 px-3 rounded-xl whitespace-nowrap leading-none {{ request()->routeIs('admin.expenses.*') || request()->routeIs('admin.expense-categories.*') ? 'bg-[#C9962E] text-white font-semibold shadow-md shadow-black/25' : 'text-[#F3E3C2] hover:bg-white/5 hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m3.5-15.5c-.7-1-2-1.5-3.5-1.5-2 0-3.5 1.1-3.5 2.7 0 3.9 7 2 7 5.1 0 1.7-1.6 2.7-3.5 2.7-1.6 0-3-.7-3.7-1.8"/></svg>
                            Expenses
                        </a>
                    @endcan

                    @can('employees.view')
                        <a href="{{ route('admin.employees.index') }}"
                           class="flex h-10 items-center gap-3 px-3 rounded-xl whitespace-nowrap leading-none {{ request()->routeIs('admin.employees.*') ? 'bg-[#C9962E] text-white font-semibold shadow-md shadow-black/25' : 'text-[#F3E3C2] hover:bg-white/5 hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            Employees
                        </a>
                    @endcan

                    @can('users.view')
                        <a href="{{ route('admin.users.index') }}"
                           class="flex h-10 items-center gap-3 px-3 rounded-xl whitespace-nowrap leading-none {{ request()->routeIs('admin.users.*') ? 'bg-[#C9962E] text-white font-semibold shadow-md shadow-black/25' : 'text-[#F3E3C2] hover:bg-white/5 hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 015-3.87M12 12a4 4 0 100-8 4 4 0 000 8zm6-4a3 3 0 11-3-3"/></svg>
                            Users
                        </a>
                    @endcan

                    @can('reports.view')
                        <a href="{{ route('admin.reports.index') }}"
                           class="flex h-10 items-center gap-3 px-3 rounded-xl whitespace-nowrap leading-none {{ request()->routeIs('admin.reports.*') ? 'bg-[#C9962E] text-white font-semibold shadow-md shadow-black/25' : 'text-[#F3E3C2] hover:bg-white/5 hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 20V10m6 10V4m6 16v-7m4 7H2"/></svg>
                            Reports
                        </a>
                    @endcan

                    @can('settings.view')
                        <a href="{{ route('admin.settings.edit') }}"
                           class="flex h-10 items-center gap-3 px-3 rounded-xl whitespace-nowrap leading-none {{ request()->routeIs('admin.settings.*') ? 'bg-[#C9962E] text-white font-semibold shadow-md shadow-black/25' : 'text-[#F3E3C2] hover:bg-white/5 hover:text-white' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3a1.7 1.7 0 013.4 0 1.7 1.7 0 002.9 1.2 1.7 1.7 0 012.9 1.7 1.7 1.7 0 002.1 2.1 1.7 1.7 0 010 3.4 1.7 1.7 0 00-1.2 2.9 1.7 1.7 0 01-2.9 2.9 1.7 1.7 0 00-2.9 1.2 1.7 1.7 0 01-3.4 0 1.7 1.7 0 00-2.9-1.2 1.7 1.7 0 01-2.9-2.9 1.7 1.7 0 00-1.2-2.9 1.7 1.7 0 010-3.4 1.7 1.7 0 002.1-2.1 1.7 1.7 0 012.9-1.7 1.7 1.7 0 002.9-1.2z"/><circle cx="12" cy="12" r="3"/></svg>
                            Settings
                        </a>
                    @endcan
                </nav>

                {{-- Sidebar footer Design 2 — Dark Premium Bar --}}
                <div class="mx-3 mb-3 rounded-2xl border border-accent-500/40 bg-black/40 px-3.5 py-3.5" data-sidebar-footer>
                    <div class="flex items-center gap-2.5">
                        <span class="relative shrink-0">
                            <x-user-avatar :user="auth()->user()" class="h-10 w-10 text-sm ring-2 ring-accent-400" />
                            <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full bg-emerald-400 ring-2 ring-[#1d0f06]" aria-hidden="true"></span>
                        </span>
                        <span class="min-w-0 flex-1 leading-tight">
                            <span class="block truncate text-sm font-bold text-white">{{ auth()->user()->name }}</span>
                            <span class="mt-0.5 block truncate text-[11px] text-emerald-300">
                                {{ auth()->user()->getRoleNames()->first() ?? 'Staff' }} &bull; Online
                            </span>
                        </span>
                        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                            @csrf
                            <button type="submit"
                                    class="rounded-full bg-red-800 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-red-700 whitespace-nowrap">
                                Logout
                            </button>
                        </form>
                    </div>

                    <div class="mt-3 flex items-center justify-between gap-2 text-[11px] leading-none text-accent-200/90">
                        <a href="{{ route('profile.edit') }}"
                           class="font-semibold whitespace-nowrap hover:text-accent-300 {{ request()->routeIs('profile.*') ? 'text-accent-300' : '' }}">My Profile</a>
                        <span class="truncate whitespace-nowrap">{{ auth()->user()->phone ?: (\App\Models\Setting::get('shop_phone') ?: 'Phone not set') }}</span>
                        <span class="whitespace-nowrap">{{ now()->format(config('freshharvest.date_format')) }}</span>
                    </div>

                    <p class="mt-2.5 truncate text-[11px] leading-none text-accent-300/80">{{ \App\Models\Setting::shopName() }}</p>
                </div>
            </aside>

            {{-- Main column (sidebar fixed hai, page scroll se disturb nahi hota) --}}
            <div class="flex min-h-screen min-w-0 flex-col lg:ml-64">
                <header class="sticky top-0 z-20 bg-white border-b border-slate-200">
                    <div class="flex items-center gap-3 px-4 sm:px-6 py-3">
                        <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 -ml-2 rounded-md text-slate-600 hover:bg-slate-100" aria-label="Open menu">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                        </button>
                        <div class="min-w-0 flex-1">
                            @isset($header)
                                {{ $header }}
                            @endisset
                        </div>

                        {{-- Top-right profile dropdown — Design 1 Classic White --}}
                        <div class="relative shrink-0" x-data="{ open: false }" data-dropdown-design1>
                            @php
                                $dropdownRole = auth()->user()->getRoleNames()->first() ?? 'Staff';
                                $dropdownPhone = auth()->user()->phone ?: \App\Models\Setting::get('shop_phone');
                            @endphp
                            <button type="button" @click="open = !open" @click.outside="open = false"
                                    class="flex items-center gap-2.5 rounded-full bg-[#FBF3E4] py-1 pl-1 pr-3 ring-1 ring-[#EAD09E] transition hover:bg-[#F7EBCB]"
                                    aria-haspopup="true" :aria-expanded="open">
                                <span class="relative shrink-0">
                                    <x-user-avatar :user="auth()->user()" class="h-9 w-9 text-sm" />
                                    <span class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-white" aria-hidden="true"></span>
                                </span>
                                <span class="hidden text-left leading-tight sm:block">
                                    <span class="block max-w-[10rem] truncate whitespace-nowrap text-sm font-bold text-[#2B1607]">{{ auth()->user()->name }}</span>
                                    <span class="block whitespace-nowrap text-xs text-[#8A5A17]">{{ $dropdownRole }} &bull; Online</span>
                                </span>
                                <svg class="h-4 w-4 shrink-0 text-[#8A5A17]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" x-cloak x-transition
                                 class="absolute right-0 z-30 mt-2.5 w-[320px] max-w-[calc(100vw-2rem)] rounded-3xl bg-white p-2.5 shadow-2xl shadow-[#2B1607]/20 ring-1 ring-[#EAD09E]">
                                <div class="flex items-center gap-3 px-2.5 pb-3 pt-2">
                                    <span class="relative shrink-0">
                                        <x-user-avatar :user="auth()->user()" class="h-11 w-11 text-base" />
                                        <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full bg-emerald-500 ring-2 ring-white" aria-hidden="true"></span>
                                    </span>
                                    <span class="min-w-0 leading-tight">
                                        <span class="block truncate whitespace-nowrap font-extrabold text-[#2B1607]">{{ auth()->user()->name }}</span>
                                        <span class="mt-0.5 block truncate whitespace-nowrap text-xs text-slate-500">
                                            {{ $dropdownRole }}@if ($dropdownPhone) &bull; {{ $dropdownPhone }}@endif &bull; Online
                                        </span>
                                    </span>
                                </div>
                                <div class="border-t border-[#F5E6C8] pt-1.5">
                                    <a href="{{ route('profile.edit') }}" data-dropdown-link="profile"
                                       class="flex items-center gap-3 rounded-2xl px-2.5 py-2.5 text-sm font-bold text-[#2B1607] transition hover:bg-[#FBF3E4]">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FBF3E4] text-[#A9781F]">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        </span>
                                        <span class="flex-1 whitespace-nowrap">My Profile</span>
                                        <svg class="h-4 w-4 shrink-0 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/></svg>
                                    </a>
                                    @can('settings.view')
                                        <a href="{{ route('admin.settings.edit') }}" data-dropdown-link="settings"
                                           class="flex items-center gap-3 rounded-2xl px-2.5 py-2.5 text-sm font-bold text-[#2B1607] transition hover:bg-[#FBF3E4]">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FBF3E4] text-[#A9781F]">
                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3a1.7 1.7 0 013.4 0 1.7 1.7 0 002.9 1.2 1.7 1.7 0 012.9 1.7 1.7 1.7 0 002.1 2.1 1.7 1.7 0 010 3.4 1.7 1.7 0 00-1.2 2.9 1.7 1.7 0 01-2.9 2.9 1.7 1.7 0 00-2.9 1.2 1.7 1.7 0 01-3.4 0 1.7 1.7 0 00-2.9-1.2 1.7 1.7 0 01-2.9-2.9 1.7 1.7 0 00-1.2-2.9 1.7 1.7 0 010-3.4 1.7 1.7 0 002.1-2.1 1.7 1.7 0 012.9-1.7 1.7 1.7 0 002.9-1.2z"/><circle cx="12" cy="12" r="3"/></svg>
                                            </span>
                                            <span class="flex-1 whitespace-nowrap">Settings</span>
                                            <svg class="h-4 w-4 shrink-0 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/></svg>
                                        </a>
                                    @endcan
                                    <a href="{{ route('home') }}" data-dropdown-link="homepage"
                                       class="flex items-center gap-3 rounded-2xl px-2.5 py-2.5 text-sm font-bold text-[#2B1607] transition hover:bg-[#FBF3E4]">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FBF3E4] text-[#A9781F]">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 11.5L12 4l9 7.5M5.5 10v9.5h13V10M9.5 19.5v-5h5v5"/></svg>
                                        </span>
                                        <span class="flex-1 whitespace-nowrap">Homepage</span>
                                        <svg class="h-4 w-4 shrink-0 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/></svg>
                                    </a>
                                    @can('dashboard.view')
                                        <a href="{{ route('dashboard') }}" data-dropdown-link="dashboard"
                                           class="flex items-center gap-3 rounded-2xl px-2.5 py-2.5 text-sm font-bold text-[#2B1607] transition hover:bg-[#FBF3E4]">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FBF3E4] text-[#A9781F]">
                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v3a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10-3a1 1 0 011-1h4a1 1 0 011 1v7a1 1 0 01-1 1h-4a1 1 0 01-1-1v-7z"/></svg>
                                            </span>
                                            <span class="flex-1 whitespace-nowrap">Dashboard</span>
                                            <svg class="h-4 w-4 shrink-0 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/></svg>
                                        </a>
                                    @endcan
                                    @can('sales.create')
                                        <a href="{{ route('admin.pos.index') }}" data-dropdown-link="pos"
                                           class="flex items-center gap-3 rounded-2xl px-2.5 py-2.5 text-sm font-bold text-[#2B1607] transition hover:bg-[#FBF3E4]">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FBF3E4] text-[#A9781F]">
                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-5h15L21 9M3 9h18M3 9v10a1 1 0 001 1h16a1 1 0 001-1V9M9 13h6"/></svg>
                                            </span>
                                            <span class="flex-1 whitespace-nowrap">POS Sale</span>
                                            <svg class="h-4 w-4 shrink-0 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/></svg>
                                        </a>
                                    @endcan
                                </div>
                                <div class="mt-1.5 border-t border-[#F5E6C8] pt-1.5">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" data-dropdown-link="logout"
                                                class="flex w-full items-center gap-3 rounded-2xl px-2.5 py-2.5 text-left text-sm font-bold text-red-600 transition hover:bg-red-50">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v8m6.3-5.3a8 8 0 11-12.6 0"/></svg>
                                            </span>
                                            <span class="flex-1 whitespace-nowrap">Logout</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="flex-1 px-4 sm:px-6 py-6">
                    {{ $slot }}
                </main>

                <footer class="px-4 sm:px-6 py-4 border-t border-slate-200 bg-white text-xs text-slate-500 flex flex-wrap items-center justify-between gap-2">
                    <span>{{ \App\Models\Setting::get('footer_text') }}</span>
                    <span>{{ now()->format(config('freshharvest.date_format')) }} · {{ config('app.timezone') }}</span>
                </footer>
            </div>
        </div>

        {{-- Small success / error toasts (no big popups) --}}
        @if (session('success') || session('error'))
            <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3500)" x-transition
                 class="fixed bottom-5 right-5 z-50 max-w-sm rounded-lg px-4 py-3 text-sm font-medium shadow-lg {{ session('success') ? 'bg-brand-600 text-white' : 'bg-red-600 text-white' }}">
                {{ session('success') ?? session('error') }}
            </div>
        @endif
    </body>
</html>
