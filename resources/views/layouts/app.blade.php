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
        <div class="min-h-screen flex" x-data="{ sidebarOpen: false }">
            {{-- Mobile overlay --}}
            <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-navy-950/60 lg:hidden"></div>

            {{-- Sidebar --}}
            <aside class="fixed inset-y-0 left-0 z-40 w-64 bg-navy-900 text-white flex flex-col transform transition-transform duration-200 lg:static lg:translate-x-0"
                   :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-5 py-5 border-b border-white/10">
                    <x-freshharvest-mark class="h-11 w-11" />
                    <span class="min-w-0">
                        <span class="block font-bold text-base leading-tight truncate">{{ \App\Models\Setting::shopName() }}</span>
                        <span class="block text-xs text-accent-300 truncate">{{ \App\Models\Setting::tagline() }}</span>
                    </span>
                </a>

                <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                    @can('dashboard.view')
                        <a href="{{ route('dashboard') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('dashboard') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v3a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10-3a1 1 0 011-1h4a1 1 0 011 1v7a1 1 0 01-1 1h-4a1 1 0 01-1-1v-7z"/></svg>
                            Dashboard
                        </a>
                    @endcan
                    <a href="{{ route('home') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap text-navy-100 hover:bg-white/10">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 11.5L12 4l9 7.5M5.5 10v9.5h13V10M9.5 19.5v-5h5v5"/></svg>
                        Homepage
                    </a>

                    @can('products.view')
                        <a href="{{ route('admin.categories.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.categories.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/></svg>
                            Categories
                        </a>
                        <a href="{{ route('admin.products.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.products.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3c1 2 3 3 5 3-1 2-3 3-5 3-2 0-4-1-5-3 2 0 4-1 5-3zm0 6v3m0 0c-4 0-7 3-7 6.5C5 21 8 22 12 22s7-1 7-3.5C19 15 16 12 12 12z"/></svg>
                            Products
                        </a>
                    @endcan

                    @can('suppliers.view')
                        <a href="{{ route('admin.suppliers.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.suppliers.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h11v10H3zM14 10h4l3 3v4h-7z"/><circle cx="7" cy="19" r="1.6"/><circle cx="17" cy="19" r="1.6"/></svg>
                            Suppliers
                        </a>
                    @endcan

                    @can('purchases.view')
                        <a href="{{ route('admin.purchases.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.purchases.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h15l-1.5 9h-12zM6 7L5 3H2"/><circle cx="9" cy="20" r="1.6"/><circle cx="17" cy="20" r="1.6"/></svg>
                            Purchases
                        </a>
                    @endcan


                    @can('sales.create')
                        <a href="{{ route('admin.pos.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.pos.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-5h15L21 9M3 9h18M3 9v10a1 1 0 001 1h16a1 1 0 001-1V9M9 13h6"/></svg>
                            POS
                        </a>
                    @endcan
                    @can('sales.view')
                        <a href="{{ route('admin.sales.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.sales.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h10v18l-2-1.5L13 21l-1-1.5L11 21l-2-1.5L7 21zM10 8h4m-4 4h4"/></svg>
                            Sales
                        </a>
                    @endcan

                    @can('customers.view')
                        <a href="{{ route('admin.customers.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.customers.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 015-3.87M12 12a4 4 0 100-8 4 4 0 000 8zm6-4a3 3 0 11-3-3"/></svg>
                            Customers
                        </a>
                    @endcan

                    @can('inventory.view')
                        <a href="{{ route('admin.inventory.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.inventory.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l9-5 9 5v8l-9 5-9-5V8zM3 8l9 5 9-5M12 13v8"/></svg>
                            Inventory
                        </a>
                    @endcan

                    @can('wastage.view')
                        <a href="{{ route('admin.wastage.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.wastage.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M9 7V5a1 1 0 011-1h4a1 1 0 011 1v2m3 0l-.8 12.2A2 2 0 0115.2 21H8.8a2 2 0 01-2-1.8L6 7"/></svg>
                            Wastage
                        </a>
                    @endcan

                    @can('expenses.view')
                        <a href="{{ route('admin.expenses.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.expenses.*') || request()->routeIs('admin.expense-categories.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m3.5-15.5c-.7-1-2-1.5-3.5-1.5-2 0-3.5 1.1-3.5 2.7 0 3.9 7 2 7 5.1 0 1.7-1.6 2.7-3.5 2.7-1.6 0-3-.7-3.7-1.8"/></svg>
                            Expenses
                        </a>
                    @endcan

                    @can('reports.view')
                        <a href="{{ route('admin.cashbook.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.cashbook.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h5"/></svg>
                            Cashbook
                        </a>
                    @endcan

                    @can('reports.view')
                        <a href="{{ route('admin.reports.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.reports.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 20V10m6 10V4m6 16v-7m4 7H2"/></svg>
                            Reports
                        </a>
                    @endcan

                    @can('employees.view')
                        <a href="{{ route('admin.employees.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.employees.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            Employees
                        </a>
                    @endcan

                    @can('users.view')
                        <a href="{{ route('admin.users.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.users.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 015-3.87M12 12a4 4 0 100-8 4 4 0 000 8zm6-4a3 3 0 11-3-3"/></svg>
                            Users
                        </a>
                    @endcan

                    @can('settings.view')
                        <a href="{{ route('admin.activity.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.activity.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Activity Log
                        </a>
                    @endcan

                    @can('settings.view')
                        <a href="{{ route('admin.settings.edit') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-lg whitespace-nowrap {{ request()->routeIs('admin.settings.*') ? 'bg-brand-600 text-white font-semibold' : 'text-navy-100 hover:bg-white/10' }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3a1.7 1.7 0 013.4 0 1.7 1.7 0 002.9 1.2 1.7 1.7 0 012.9 1.7 1.7 1.7 0 002.1 2.1 1.7 1.7 0 010 3.4 1.7 1.7 0 00-1.2 2.9 1.7 1.7 0 01-2.9 2.9 1.7 1.7 0 00-2.9 1.2 1.7 1.7 0 01-3.4 0 1.7 1.7 0 00-2.9-1.2 1.7 1.7 0 01-2.9-2.9 1.7 1.7 0 00-1.2-2.9 1.7 1.7 0 010-3.4 1.7 1.7 0 002.1-2.1 1.7 1.7 0 012.9-1.7 1.7 1.7 0 002.9-1.2z"/><circle cx="12" cy="12" r="3"/></svg>
                            Settings
                        </a>
                    @endcan
                </nav>

                <a href="{{ route('profile.edit') }}"
                   class="flex items-center gap-3 px-5 py-3 border-t border-white/10 hover:bg-white/10 {{ request()->routeIs('profile.*') ? 'bg-white/10' : '' }}">
                    <x-user-avatar :user="auth()->user()" class="h-9 w-9 text-xs" />
                    <span class="min-w-0 leading-tight">
                        <span class="block text-sm font-semibold truncate">{{ auth()->user()->name }}</span>
                        <span class="block text-xs text-navy-200">My Profile</span>
                    </span>
                </a>

                <div class="px-5 py-4 border-t border-white/10 text-xs text-navy-200">
                    <p class="truncate">{{ \App\Models\Setting::get('shop_phone') ?: 'Phone not set' }}</p>
                    <p class="mt-0.5">{{ now()->format(config('freshharvest.date_format')) }}</p>
                </div>
            </aside>

            {{-- Main column --}}
            <div class="flex-1 min-w-0 flex flex-col">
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

                        <div class="relative" x-data="{ open: false }">
                            <button type="button" @click="open = !open" @click.outside="open = false"
                                    class="flex items-center gap-2.5 rounded-full pl-1 pr-3 py-1 hover:bg-slate-100">
                                <x-user-avatar :user="auth()->user()" class="h-9 w-9 text-sm" />
                                <span class="hidden sm:block text-left leading-tight">
                                    <span class="block text-sm font-semibold text-slate-800 truncate max-w-[10rem]">{{ auth()->user()->name }}</span>
                                    <span class="block text-xs text-slate-500">{{ auth()->user()->getRoleNames()->first() ?? 'Staff' }}</span>
                                </span>
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-60 rounded-xl bg-white shadow-lg ring-1 ring-slate-200 py-1.5 z-30">
                                <div class="flex items-center gap-3 px-4 py-3 border-b border-slate-100">
                                    <x-user-avatar :user="auth()->user()" class="h-10 w-10 text-sm" />
                                    <span class="min-w-0 leading-tight">
                                        <span class="block text-sm font-semibold text-slate-800 truncate">{{ auth()->user()->name }}</span>
                                        <span class="block text-xs text-slate-500 truncate">{{ auth()->user()->email }}</span>
                                    </span>
                                </div>
                                <a href="{{ route('dashboard') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Dashboard</a>
                                <a href="{{ route('home') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Homepage</a>
                                <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Profile</a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Log Out</button>
                                </form>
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
