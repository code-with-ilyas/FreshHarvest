<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>POS — {{ \App\Models\Setting::shopName() }}</title>
    <link rel="icon" href="{{ \App\Models\Setting::logoUrl() ?? asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important} input[type=number]::-webkit-inner-spin-button{opacity:1}</style>
</head>
<body class="font-sans antialiased bg-[#FBF6EA] text-[#1E293B]">
<div x-data="pos()" x-init="init()" class="min-h-screen lg:h-dvh lg:overflow-hidden flex flex-col">
    {{-- Top bar (sidebar hidden on POS only) --}}
    <header class="sticky top-0 z-20 bg-navy-900 text-white">
        <div class="flex items-center gap-3 px-4 py-2.5">
            <x-freshharvest-mark class="h-8 w-8 shrink-0" />
            <p class="font-bold truncate whitespace-nowrap">{{ \App\Models\Setting::shopName() }}</p>
            <span class="hidden md:inline rounded-full bg-accent-500 text-navy-950 px-3 py-1 text-xs font-extrabold whitespace-nowrap">POS — Invoice Style</span>
            <div class="flex-1"></div>
            <a href="{{ route('admin.sales.index') }}" class="inline-flex h-10 items-center gap-2 rounded-xl bg-white/10 px-4 text-sm font-extrabold text-white ring-1 ring-white/25 shadow-sm transition hover:bg-white/20 hover:-translate-y-px whitespace-nowrap">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h10v18l-2-1.5L13 21l-1-1.5L11 21l-2-1.5L7 21zM10 8h4m-4 4h4"/></svg>
                Sales
            </a>
            <a href="{{ route('dashboard') }}" class="inline-flex h-10 items-center gap-2 rounded-xl bg-accent-500 px-4 text-sm font-extrabold text-navy-950 shadow-md ring-1 ring-accent-300 transition hover:bg-accent-400 hover:-translate-y-px whitespace-nowrap">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v3a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10-3a1 1 0 011-1h4a1 1 0 011 1v7a1 1 0 01-1 1h-4a1 1 0 01-1-1v-7z"/></svg>
                Dashboard
            </a>
        </div>
    </header>

    <main class="flex-1 grid gap-4 p-4 lg:grid-cols-[320px_minmax(0,1fr)_300px] lg:min-h-0 lg:overflow-hidden items-stretch">
        {{-- Products (left) --}}
        <section class="min-w-0 flex flex-col lg:min-h-0 order-2 lg:order-1">
            <div class="flex items-center gap-2">
                <h2 class="font-extrabold text-navy-900 flex-1">Products</h2>
                <div class="flex rounded-lg overflow-hidden ring-1 ring-slate-300 bg-white text-xs font-semibold">
                    <button type="button" @click="priceType='retail'; refreshRates()" :class="priceType==='retail' ? 'bg-brand-600 text-white' : 'text-slate-600'" class="px-3 py-1.5 whitespace-nowrap">Retail</button>
                    <button type="button" @click="priceType='wholesale'; refreshRates()" :class="priceType==='wholesale' ? 'bg-brand-600 text-white' : 'text-slate-600'" class="px-3 py-1.5 whitespace-nowrap">Wholesale</button>
                </div>
            </div>
            <input x-model="search" @keydown.enter.prevent="barcodeEnter()" type="search" placeholder="Search dry fruit, SKU or barcode + Enter…"
                   class="mt-2 w-full rounded-xl border-slate-300 py-2.5 text-sm focus:border-brand-500 focus:ring-brand-500">
            {{-- Category searchable dropdown --}}
            <div class="relative py-2" @click.outside="categoryOpen=false">
                <input x-model="categorySearch" @focus="categoryOpen=true" @input="categoryOpen=true"
                       @keydown.enter.prevent="pickFirstCategory()" @keydown.escape="categoryOpen=false"
                       type="search" placeholder="All Categories — search category…"
                       class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-3 pr-9 text-sm font-semibold focus:border-brand-500 focus:ring-brand-500">
                <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs">▼</span>
                <div x-show="categoryOpen" x-cloak class="absolute left-0 right-0 top-full z-30 mt-1 max-h-56 overflow-y-auto rounded-xl bg-white shadow-xl ring-1 ring-slate-200 py-1">
                    <button type="button" @click="selectCategory(null)" class="w-full px-3 py-2 text-left text-sm font-semibold hover:bg-brand-50" :class="!categoryId ? 'text-brand-800 bg-brand-50' : ''">All Categories</button>
                    <template x-for="cat in filteredCategories" :key="cat.id">
                        <button type="button" @click="selectCategory(cat)" class="w-full px-3 py-2 text-left text-sm hover:bg-brand-50" :class="categoryId===cat.id ? 'font-bold text-brand-800 bg-brand-50' : ''" x-text="cat.name"></button>
                    </template>
                    <p x-show="filteredCategories.length===0" class="px-3 py-2 text-sm text-slate-500">No category found.</p>
                </div>
            </div>
            <div class="grid grid-cols-3 lg:grid-cols-2 gap-2.5 lg:overflow-y-auto lg:min-h-0 pr-0.5 pb-1">
                <template x-for="p in filtered" :key="p.id">
                    <div class="rounded-xl bg-white ring-1 ring-slate-200 shadow-sm p-2 text-center">
                        <div class="h-14 rounded-lg overflow-hidden bg-brand-50">
                            <template x-if="p.image"><img :src="p.image" alt="" class="h-full w-full object-cover"></template>
                            <template x-if="!p.image"><img src="{{ \App\Support\DryFruitPhotos::url('badam') }}" alt="" class="h-full w-full object-cover"></template>
                        </div>
                        <p class="mt-1.5 font-bold text-xs leading-tight truncate" x-text="p.name"></p>
                        <p class="text-[11px] leading-tight text-slate-500 truncate">Rs <span x-text="fmt(rate(p))"></span>/<span x-text="p.base_unit"></span></p>
                        <button type="button" @click="add(p)" class="mt-1.5 w-full rounded-lg bg-brand-600 py-1.5 text-xs font-extrabold text-white hover:bg-brand-700">Add</button>
                    </div>
                </template>
            </div>
            <p x-show="filtered.length===0" class="text-center text-slate-500 py-8">No item found.</p>
        </section>

        {{-- Current Sale invoice (center) --}}
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm flex flex-col lg:min-h-0 overflow-hidden order-1 lg:order-2">
            <div class="px-4 pt-3 grid grid-cols-1 sm:grid-cols-2 gap-2">
                {{-- Searchable customer select (Walk-in default) --}}
                <div class="relative min-w-0" @click.outside="customerOpen=false">
                    <div class="flex">
                        <input x-model="customerSearch" @focus="customerOpen=true" @input="customerOpen=true"
                               @keydown.enter.prevent="pickFirstCustomer()" @keydown.escape="customerOpen=false"
                               type="search" placeholder="Walk-in — search customer…"
                               class="flex-1 min-w-0 rounded-l-lg rounded-r-none border-slate-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                        <button type="button" @click="showCustomer=true" title="Add customer" class="rounded-r-lg bg-accent-500 text-navy-950 px-3 text-sm font-extrabold whitespace-nowrap hover:bg-accent-400 shrink-0">+ Add</button>
                    </div>
                    <div x-show="customerOpen" x-cloak class="absolute left-0 right-0 top-full z-30 mt-1 max-h-56 overflow-y-auto rounded-xl bg-white shadow-xl ring-1 ring-slate-200 py-1">
                        <button type="button" @click="selectCustomer(null)" class="w-full px-3 py-2 text-left text-sm font-semibold hover:bg-brand-50" :class="!customerId ? 'text-brand-800 bg-brand-50' : ''">Walk-in Customer</button>
                        <template x-for="c in filteredCustomers" :key="c.id">
                            <button type="button" @click="selectCustomer(c)" class="w-full px-3 py-2 text-left text-sm hover:bg-brand-50 truncate" :class="customerId===c.id ? 'font-bold text-brand-800 bg-brand-50' : ''"
                                    x-text="c.name + (c.phone ? ' · '+c.phone : '') + (c.current_balance>0 ? ' · Due Rs '+fmt(c.current_balance) : '')"></button>
                        </template>
                        <p x-show="filteredCustomers.length===0" class="px-3 py-2 text-sm text-slate-500">No customer found.</p>
                    </div>
                </div>
                {{-- Searchable product select: type, list, select = add to cart --}}
                <div class="relative min-w-0" @click.outside="productOpen=false">
                    <div class="flex gap-1.5">
                        <input x-model="productSearch" @focus="productOpen=true" @input="productOpen=true"
                               @keydown.enter.prevent="pickFirstProduct()" @keydown.escape="productOpen=false"
                               type="search" placeholder="Select product — search…"
                               class="flex-1 min-w-0 rounded-lg border-slate-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                        <button type="button" @click="clearCart()" title="Clear cart" class="rounded-lg ring-1 ring-red-200 px-2.5 text-xs font-bold text-red-600 hover:bg-red-50 whitespace-nowrap shrink-0 inline-flex items-center gap-1"><svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.87 12.14A2 2 0 0116.14 21H7.86a2 2 0 01-2-1.86L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16"/></svg>Clear</button>
                    </div>
                    <div x-show="productOpen" x-cloak class="absolute left-0 right-0 top-full z-30 mt-1 max-h-64 overflow-y-auto rounded-xl bg-white shadow-xl ring-1 ring-slate-200 py-1">
                        <template x-for="p in filteredProducts" :key="p.id">
                            <button type="button" @click="selectProduct(p)" class="w-full px-3 py-2 text-left text-sm hover:bg-brand-50 flex items-center gap-2">
                                <span class="flex-1 min-w-0 truncate font-semibold" x-text="p.name"></span>
                                <span class="shrink-0 text-xs text-slate-500 whitespace-nowrap">Rs <span x-text="fmt(rate(p))"></span>/<span x-text="p.base_unit"></span></span>
                            </button>
                        </template>
                        <p x-show="filteredProducts.length===0" class="px-3 py-2 text-sm text-slate-500">No product found.</p>
                    </div>
                </div>
            </div>

            {{-- 12 cart items clear, one line each, no early scroll --}}
            <div class="px-3 py-2 flex-1 lg:min-h-0 lg:overflow-y-auto">
                <p x-show="cart.length===0" class="text-sm text-slate-500 text-center py-10">Tap an item to add it here.</p>
                <template x-for="(item, i) in cart" :key="item.id">
                    <div class="flex items-center gap-2 border-b border-slate-100 py-[5px]">
                        <span class="h-6 w-6 shrink-0 rounded-full bg-brand-50 text-brand-800 text-[11px] font-extrabold flex items-center justify-center" x-text="i+1"></span>
                        <p class="font-semibold text-sm flex-1 min-w-0 truncate" x-text="item.name"></p>
                        <div class="flex items-center gap-1 shrink-0 rounded-full bg-slate-50 ring-1 ring-slate-100 px-1 py-0.5">
                            <button type="button" @click="setQty(item, item.qty-0.25)" class="px-1.5 font-extrabold text-slate-600" aria-label="Decrease">−</button>
                            <input type="number" step="0.001" min="0.001" x-model.number="item.qty" @change="setQty(item, item.qty)"
                                   class="w-14 border-0 bg-transparent p-0 text-center text-sm font-semibold focus:ring-0">
                            <span class="text-[11px] font-bold text-slate-500 uppercase" x-text="item.base_unit"></span>
                            <button type="button" @click="setQty(item, item.qty+0.25)" class="px-1.5 font-extrabold text-slate-600" aria-label="Increase">+</button>
                        </div>
                        <p class="w-24 shrink-0 text-right font-extrabold text-sm whitespace-nowrap">Rs <span x-text="fmt(item.qty*item.rate)"></span></p>
                        <button type="button" @click="cart.splice(i,1)" aria-label="Delete item" title="Delete item"
                                class="shrink-0 rounded-md p-1.5 text-red-600 hover:bg-red-50">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4.5 w-4.5 h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </template>
            </div>

        </section>

        {{-- Today + payment (right) — Design 1 Classic Gold Panel --}}
        <aside class="order-3 lg:min-h-0">
            <div class="rounded-2xl bg-[#FFFDF7] ring-1 ring-amber-300 shadow-sm p-3.5 flex flex-col gap-2.5 lg:h-full lg:overflow-y-auto">
                <h2 class="text-lg font-extrabold text-[#3B2314] whitespace-nowrap">Today</h2>
                <div class="grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-xl bg-[#FAF0D7] ring-1 ring-amber-200 px-1 py-2 min-w-0"><p class="text-[11px] text-slate-600 whitespace-nowrap">Today Sale</p><p class="font-extrabold text-[#3B2314] text-[13px] whitespace-nowrap truncate">Rs {{ number_format((float) $todaySale, 0) }}</p></div>
                    <div class="rounded-xl bg-[#FAF0D7] ring-1 ring-amber-200 px-1 py-2"><p class="text-[11px] text-slate-600 whitespace-nowrap">Invoices</p><p class="font-extrabold text-[#3B2314]">{{ $todayInvoices }}</p></div>
                    <div class="rounded-xl bg-[#FAF0D7] ring-1 ring-amber-200 px-1 py-2"><p class="text-[11px] text-slate-600 whitespace-nowrap">Walk-in</p><p class="font-extrabold text-[#3B2314]">{{ $todayWalkIn }}</p></div>
                </div>
                <h3 class="font-extrabold text-[#3B2314] mt-1">Payment</h3>
                <div class="flex justify-between text-sm border-b border-amber-100 pb-2"><span>Subtotal</span><b>Rs <span x-text="fmt(subtotal)"></span></b></div>
                <div class="flex items-center justify-between gap-3 text-sm border-b border-amber-100 pb-2">
                    <label>Discount (Rs)</label>
                    <input type="number" min="0" step="0.01" x-model.number="discount" class="w-24 rounded-lg border-amber-300 py-1.5 text-sm text-right focus:border-brand-500 focus:ring-brand-500">
                </div>
                <template x-for="(pay, i) in payments" :key="i">
                    <div class="flex gap-1.5">
                        <select x-model="pay.method" class="rounded-lg border-amber-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                            <option value="cash">Cash</option><option value="bank">Bank</option>
                            <option value="jazzcash">JazzCash</option><option value="easypaisa">Easypaisa</option>
                        </select>
                        <input type="number" min="0" step="0.01" x-model.number="pay.amount" placeholder="Received"
                               class="flex-1 min-w-0 rounded-lg border-amber-300 py-1.5 text-sm text-right focus:border-brand-500 focus:ring-brand-500">
                        <button type="button" x-show="payments.length>1" @click="payments.splice(i,1)" aria-label="Delete payment" class="rounded-md p-1.5 text-red-600 hover:bg-red-50">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </template>
                <div class="flex justify-between border-b border-amber-100 pb-2"><button type="button" @click="payments.push({method:'cash',amount:''})" class="text-sm font-semibold hover:underline whitespace-nowrap">+ Split payment</button><span class="text-sm font-bold text-amber-700">Add</span></div>
                <div class="flex justify-between items-center border-b border-amber-100 pb-2"><span class="font-bold">Total</span><b class="text-lg text-[#3B2314] whitespace-nowrap">Rs <span x-text="fmt(total)"></span></b></div>
                <div class="grid grid-cols-3 gap-1.5 text-center">
                    <div class="rounded-xl bg-green-700 py-2 text-white min-w-0"><p class="text-[10px] font-bold">RECEIVED</p><p class="text-xs font-extrabold whitespace-nowrap truncate">Rs <span x-text="fmt(received)"></span></p></div>
                    <div class="rounded-xl bg-red-700 py-2 text-white min-w-0"><p class="text-[10px] font-bold">DUE</p><p class="text-xs font-extrabold whitespace-nowrap truncate">Rs <span x-text="fmt(due)"></span></p></div>
                    <div class="rounded-xl bg-blue-700 py-2 text-white min-w-0"><p class="text-[10px] font-bold">CHANGE</p><p class="text-xs font-extrabold whitespace-nowrap truncate">Rs <span x-text="fmt(change)"></span></p></div>
                </div>
                <p x-show="due>0 && received>0 && !customerId" class="text-xs font-semibold text-red-600">Credit (udhar) ke liye customer select karen.</p>
                <div class="grid grid-cols-3 gap-1.5 mt-auto">
                    <button type="button" @click="complete()" :disabled="busy || cart.length===0" class="rounded-xl bg-green-700 py-2.5 px-1 text-xs font-extrabold text-white hover:bg-green-800 disabled:opacity-50 whitespace-nowrap"><span x-text="busy ? 'Saving…' : 'Complete'"></span></button>
                    <button type="button" @click="complete('thermal')" :disabled="busy || cart.length===0" class="rounded-xl bg-amber-600 py-2.5 px-1 text-xs font-extrabold text-white hover:bg-amber-700 disabled:opacity-50 whitespace-nowrap">Thermal Print</button>
                    <button type="button" @click="complete('a4')" :disabled="busy || cart.length===0" class="rounded-xl bg-[#3B2314] py-2.5 px-1 text-xs font-extrabold text-white hover:bg-[#54331D] disabled:opacity-50 whitespace-nowrap">A4 Print</button>
                </div>
            </div>
        </aside>
    </main>

    {{-- Quick customer --}}
    <div x-show="showCustomer" x-cloak class="fixed inset-0 z-40 bg-navy-950/60 flex items-center justify-center p-4" @click.self="showCustomer=false">
        <div class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl">
            <h3 class="font-bold text-navy-900 mb-3">Add Customer</h3>
            <label class="block text-sm font-semibold mb-1">Name</label>
            <input x-model="newCustomer.name" class="w-full rounded-lg border-slate-300 text-sm mb-3 focus:border-brand-500 focus:ring-brand-500">
            <label class="block text-sm font-semibold mb-1">Phone</label>
            <input x-model="newCustomer.phone" class="w-full rounded-lg border-slate-300 text-sm mb-3 focus:border-brand-500 focus:ring-brand-500">
            <label class="block text-sm font-semibold mb-1">Opening Udhar (Rs)</label>
            <input type="number" min="0" step="0.01" x-model.number="newCustomer.opening_balance" class="w-full rounded-lg border-slate-300 text-sm mb-4 focus:border-brand-500 focus:ring-brand-500">
            <div class="flex gap-2">
                <button type="button" @click="showCustomer=false" class="flex-1 rounded-lg ring-1 ring-slate-300 py-2.5 text-sm font-semibold">Cancel</button>
                <button type="button" @click="saveCustomer()" class="flex-1 rounded-lg bg-brand-600 py-2.5 text-sm font-bold text-white hover:bg-brand-700">Save Customer</button>
            </div>
        </div>
    </div>

    <div x-show="toast" x-cloak x-transition class="fixed bottom-5 right-5 z-50 max-w-sm rounded-lg px-4 py-3 text-sm font-medium shadow-lg text-white" :class="toastError ? 'bg-red-600' : 'bg-brand-600'" x-text="toast"></div>
</div>

<script>
function pos() {
    return {
        products: @json($productsJson),
        customers: @json($customers),
        categories: @json($categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values()),
        search: '', categoryId: null, priceType: 'retail',
        categorySearch: '', categoryOpen: false,
        customerSearch: '', customerOpen: false,
        productSearch: '', productOpen: false,
        cart: [], customerId: '', discount: 0,
        payments: [{ method: 'cash', amount: '' }],
        busy: false, toast: '', toastError: false,
        showCustomer: false, newCustomer: { name: '', phone: '', opening_balance: 0 },
        init() {},
        get filtered() {
            const q = this.search.trim().toLowerCase();
            return this.products.filter(p =>
                (!this.categoryId || p.category_id === this.categoryId) &&
                (!q || p.name.toLowerCase().includes(q) || (p.sku||'').toLowerCase().includes(q) || (p.barcode||'').toLowerCase().includes(q)));
        },
        get filteredCategories() {
            const q = this.categorySearch.trim().toLowerCase();
            if (!q || q === 'all categories') return this.categories;
            return this.categories.filter(c => c.name.toLowerCase().includes(q));
        },
        selectCategory(cat) {
            this.categoryId = cat ? cat.id : null;
            this.categorySearch = cat ? cat.name : '';
            this.categoryOpen = false;
        },
        pickFirstCategory() { this.selectCategory(this.filteredCategories[0] || null); },
        get filteredCustomers() {
            const q = this.customerSearch.trim().toLowerCase();
            if (!q) return this.customers;
            return this.customers.filter(c => c.name.toLowerCase().includes(q) || (c.phone||'').includes(q));
        },
        selectCustomer(c) {
            this.customerId = c ? c.id : '';
            this.customerSearch = c ? c.name : '';
            this.customerOpen = false;
        },
        pickFirstCustomer() { const c = this.filteredCustomers[0]; if (c) this.selectCustomer(c); },
        get filteredProducts() {
            const q = this.productSearch.trim().toLowerCase();
            return this.products.filter(p => !q || p.name.toLowerCase().includes(q) || (p.sku||'').toLowerCase().includes(q) || (p.barcode||'').toLowerCase().includes(q));
        },
        selectProduct(p) { this.add(p); this.productSearch = ''; this.productOpen = false; },
        pickFirstProduct() { const p = this.filteredProducts[0]; if (p) this.selectProduct(p); },
        rate(p) { return this.priceType === 'wholesale' ? p.wholesale_rate : p.retail_rate; },
        refreshRates() { this.cart.forEach(i => { const p = this.products.find(x => x.id === i.id); if (p) i.rate = this.rate(p); }); },
        add(p) {
            const found = this.cart.find(i => i.id === p.id);
            if (found) { this.setQty(found, found.qty + 1); return; }
            this.cart.push({ id: p.id, name: p.name, base_unit: p.base_unit, stock: p.stock, qty: 1, rate: this.rate(p) });
        },
        setQty(item, qty) {
            qty = Math.round((parseFloat(qty) || 0) * 1000) / 1000;
            if (qty <= 0) { this.cart = this.cart.filter(i => i.id !== item.id); return; }
            item.qty = qty;
        },
        clearCart() { this.cart = []; this.discount = 0; this.payments = [{ method: 'cash', amount: '' }]; },
        get subtotal() { return Math.round(this.cart.reduce((s, i) => s + i.qty * i.rate, 0) * 100) / 100; },
        get total() { return Math.max(0, Math.round((this.subtotal - (parseFloat(this.discount) || 0)) * 100) / 100); },
        get received() { return Math.round(this.payments.reduce((s, p) => s + (parseFloat(p.amount) || 0), 0) * 100) / 100; },
        get due() { return Math.max(0, Math.round((this.total - this.received) * 100) / 100); },
        get change() { return Math.max(0, Math.round((this.received - this.total) * 100) / 100); },
        fmt(v) { return (parseFloat(v) || 0).toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        fmtQty(v) { return (parseFloat(v) || 0).toLocaleString('en-PK', { maximumFractionDigits: 3 }); },
        showToast(msg, error = false) { this.toast = msg; this.toastError = error; setTimeout(() => this.toast = '', 3500); },
        async barcodeEnter() {
            const code = this.search.trim();
            if (!code) return;
            const local = this.products.find(p => p.barcode === code || p.sku === code);
            if (local) { this.add(local); this.search = ''; return; }
            try {
                const r = await fetch('{{ url('/admin/pos/barcode') }}/' + encodeURIComponent(code), { headers: { 'Accept': 'application/json' } });
                const data = await r.json();
                if (!r.ok) return this.showToast(data.message || 'Barcode not found.', true);
                this.add(data.product); this.search = '';
            } catch (e) { this.showToast('Barcode lookup failed.', true); }
        },
        async saveCustomer() {
            if (!this.newCustomer.name.trim()) return this.showToast('Customer name likhen.', true);
            try {
                const r = await fetch('{{ route('admin.pos.customers.store') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify(this.newCustomer),
                });
                const data = await r.json();
                if (!r.ok) return this.showToast(data.message || 'Customer save nahi hua.', true);
                this.customers.push(data.customer);
                this.customerId = data.customer.id; this.customerSearch = data.customer.name;
                this.showCustomer = false;
                this.newCustomer = { name: '', phone: '', opening_balance: 0 };
                this.showToast('Customer add ho gaya.');
            } catch (e) { this.showToast('Customer save nahi hua.', true); }
        },
        async complete(printFormat = null) {
            if (!this.customerId && this.received <= 0) this.payments = [{ method: 'cash', amount: this.total }];
            if (this.due > 0 && !this.customerId) return this.showToast('Credit (udhar) ke liye customer select karen, ya poori payment likhen.', true);
            this.busy = true;
            try {
                const r = await fetch('{{ route('admin.pos.store') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({
                        customer_id: this.customerId || null,
                        price_type: this.priceType,
                        discount: parseFloat(this.discount) || 0,
                        items: this.cart.map(i => ({ product_id: i.id, quantity: i.qty, rate: i.rate })),
                        payments: this.payments.filter(p => parseFloat(p.amount) > 0).map(p => ({ method: p.method, amount: parseFloat(p.amount) })),
                    }),
                });
                const data = await r.json();
                if (!r.ok) {
                    const msg = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Sale save nahi hui.');
                    return this.showToast(msg, true);
                }
                const sale = data.sale;
                this.clearCart(); this.customerId = ''; this.customerSearch = ''; this.productSearch = '';
                this.showToast('Sale completed — ' + sale.invoice_no);
                if (printFormat) {
                    window.open(sale.print_url + '?format=' + printFormat, '_blank', printFormat === 'thermal' ? 'width=380,height=640' : 'width=900,height=700');
                }
            } catch (e) { this.showToast('Sale save nahi hui.', true); }
            finally { this.busy = false; }
        },
    };
}
</script>
</body>
</html>
