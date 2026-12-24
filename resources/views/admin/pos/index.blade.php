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
<div x-data="pos()" x-init="init()" class="min-h-screen flex flex-col">
    {{-- Top bar (sidebar hidden on POS only) --}}
    <header class="sticky top-0 z-20 bg-navy-900 text-white">
        <div class="flex items-center gap-3 px-4 sm:px-6 py-3">
            <x-freshharvest-mark class="h-9 w-9 shrink-0" />
            <div class="min-w-0 flex-1 leading-tight">
                <p class="font-bold truncate">{{ \App\Models\Setting::shopName() }} <span class="text-accent-300">POS</span></p>
                <p class="text-xs text-navy-200 truncate">{{ auth()->user()->name }} · {{ now()->format(config('freshharvest.date_format')) }}</p>
            </div>
            <a href="{{ route('admin.sales.index') }}" class="rounded-lg bg-white/10 px-3 py-2 text-sm font-semibold hover:bg-white/20 whitespace-nowrap">Sales</a>
            <a href="{{ route('dashboard') }}" class="rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold hover:bg-brand-700 whitespace-nowrap">Dashboard</a>
        </div>
    </header>

    <main class="flex-1 grid lg:grid-cols-[1fr_26rem] gap-4 p-4 sm:p-6 items-start">
        {{-- Products --}}
        <section class="min-w-0">
            <div class="flex flex-wrap gap-2 mb-3">
                <div class="relative flex-1 min-w-56">
                    <input x-model="search" @keydown.enter.prevent="barcodeEnter()" type="search"
                           placeholder="Search dry fruit, SKU or scan barcode + Enter…"
                           class="w-full rounded-xl border-slate-300 pl-4 pr-3 py-3 text-base shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div class="flex rounded-xl overflow-hidden ring-1 ring-slate-300 bg-white text-sm font-semibold">
                    <button type="button" @click="priceType='retail'; refreshRates()" :class="priceType==='retail' ? 'bg-brand-600 text-white' : 'text-slate-600'" class="px-4 py-2 whitespace-nowrap">Retail</button>
                    <button type="button" @click="priceType='wholesale'; refreshRates()" :class="priceType==='wholesale' ? 'bg-brand-600 text-white' : 'text-slate-600'" class="px-4 py-2 whitespace-nowrap">Wholesale</button>
                </div>
            </div>
            <div class="flex gap-2 overflow-x-auto pb-2 mb-2">
                <button type="button" @click="categoryId=null" :class="!categoryId ? 'bg-brand-600 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200'" class="rounded-full px-4 py-1.5 text-sm font-semibold whitespace-nowrap">All</button>
                @foreach ($categories as $category)
                    <button type="button" @click="categoryId={{ $category->id }}" :class="categoryId==={{ $category->id }} ? 'bg-brand-600 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200'" class="rounded-full px-4 py-1.5 text-sm font-semibold whitespace-nowrap">{{ $category->name }}</button>
                @endforeach
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
                <template x-for="p in filtered" :key="p.id">
                    <button type="button" @click="add(p)" :disabled="p.stock<=0"
                            class="text-left rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden hover:ring-brand-500 hover:shadow transition disabled:opacity-50">
                        <div class="h-24 bg-brand-50 flex items-center justify-center overflow-hidden">
                            <template x-if="p.image"><img :src="p.image" alt="" class="h-full w-full object-contain bg-[#FBF3E4]"></template>
                            <template x-if="!p.image"><img src="{{ asset('images/dry-fruits/badam.svg') }}" alt="" class="h-full w-full object-contain bg-[#FBF3E4]"></template>
                        </div>
                        <div class="p-3">
                            <p class="font-bold text-sm truncate" x-text="p.name"></p>
                            <p class="text-xs text-slate-500" x-text="(p.category||'') + ' · Stock ' + fmtQty(p.stock) + ' ' + p.base_unit"></p>
                            <p class="mt-1 font-extrabold text-brand-700">Rs <span x-text="fmt(rate(p))"></span><span class="text-xs font-semibold text-slate-500" x-text="' / '+p.base_unit"></span></p>
                        </div>
                    </button>
                </template>
            </div>
            <p x-show="filtered.length===0" class="text-center text-slate-500 py-10">No item found.</p>
        </section>

        {{-- Cart --}}
        <aside class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm lg:sticky lg:top-20 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-100 flex items-center gap-2">
                <h2 class="font-bold text-navy-900 flex-1">Cart <span class="text-slate-400 font-semibold" x-text="'('+cart.length+')'"></span></h2>
                <button type="button" x-show="cart.length" @click="clearCart()" class="text-xs font-semibold text-red-600 hover:underline whitespace-nowrap">Clear</button>
            </div>
            <div class="px-4 pt-3 flex gap-2">
                <select x-model="customerId" class="flex-1 min-w-0 rounded-lg border-slate-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Walk-in Customer</option>
                    <template x-for="c in customers" :key="c.id">
                        <option :value="c.id" x-text="c.name + (c.phone ? ' · '+c.phone : '') + (c.current_balance>0 ? ' · Due Rs '+fmt(c.current_balance) : '')"></option>
                    </template>
                </select>
                <button type="button" @click="showCustomer=true" class="rounded-lg bg-brand-50 text-brand-700 px-3 text-sm font-bold whitespace-nowrap hover:bg-brand-100">+ Customer</button>
            </div>

            {{-- At least 10 cart items visible on desktop --}}
            <div class="px-4 py-3 space-y-2 max-h-[26rem] overflow-y-auto">
                <p x-show="cart.length===0" class="text-sm text-slate-500 text-center py-6">Tap an item to add it here.</p>
                <template x-for="(item, i) in cart" :key="item.id">
                    <div class="rounded-xl bg-slate-50 ring-1 ring-slate-100 px-3 py-2">
                        <div class="flex items-center gap-2">
                            <p class="font-semibold text-sm flex-1 min-w-0 truncate" x-text="item.name"></p>
                            <span class="text-xs text-slate-500 whitespace-nowrap" x-text="'Rs '+fmt(item.rate)+' / '+item.base_unit"></span>
                            <p class="font-bold text-sm whitespace-nowrap">Rs <span x-text="fmt(item.qty*item.rate)"></span></p>
                            <button type="button" @click="cart.splice(i,1)" class="text-red-500 font-bold px-1" aria-label="Remove">×</button>
                        </div>
                        <div class="mt-1.5 flex items-center gap-1.5">
                            <button type="button" @click="setQty(item, item.qty-0.25)" class="rounded-md bg-white ring-1 ring-slate-200 px-2 py-1 text-sm font-bold">−</button>
                            <input type="number" step="0.001" min="0.001" x-model.number="item.qty" @change="setQty(item, item.qty)"
                                   class="w-24 rounded-md border-slate-300 py-1 text-sm text-center focus:border-brand-500 focus:ring-brand-500">
                            <span class="text-xs font-semibold text-slate-500" x-text="item.base_unit"></span>
                            <button type="button" @click="setQty(item, item.qty+0.25)" class="rounded-md bg-white ring-1 ring-slate-200 px-2 py-1 text-sm font-bold">+</button>
                            <template x-for="q in [0.25,0.5,1]" :key="q">
                                <button type="button" @click="setQty(item,q)" class="rounded-md bg-brand-50 text-brand-700 px-2 py-1 text-xs font-bold" x-text="q"></button>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <div class="border-t border-slate-100 px-4 py-3 space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-slate-500">Subtotal</span><b>Rs <span x-text="fmt(subtotal)"></span></b></div>
                <div class="flex items-center justify-between gap-3">
                    <label class="text-slate-500">Discount (Rs)</label>
                    <input type="number" min="0" step="0.01" x-model.number="discount" class="w-28 rounded-lg border-slate-300 py-1.5 text-sm text-right focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div class="flex justify-between text-lg font-extrabold text-navy-900 border-t border-dashed border-slate-200 pt-2">
                    <span>Grand Total</span><span>Rs <span x-text="fmt(total)"></span></span>
                </div>

                <template x-for="(pay, i) in payments" :key="i">
                    <div class="flex gap-2">
                        <select x-model="pay.method" class="rounded-lg border-slate-300 text-sm focus:border-brand-500 focus:ring-brand-500">
                            <option value="cash">Cash</option><option value="bank">Bank</option>
                            <option value="jazzcash">JazzCash</option><option value="easypaisa">Easypaisa</option>
                        </select>
                        <input type="number" min="0" step="0.01" x-model.number="pay.amount" placeholder="Received"
                               class="flex-1 min-w-0 rounded-lg border-slate-300 py-1.5 text-sm text-right focus:border-brand-500 focus:ring-brand-500">
                        <button type="button" x-show="payments.length>1" @click="payments.splice(i,1)" class="text-red-500 font-bold px-1">×</button>
                    </div>
                </template>
                <button type="button" @click="payments.push({method:'cash',amount:''})" class="text-xs font-bold text-brand-700 hover:underline">+ Split payment</button>

                <div class="grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-xl bg-brand-50 py-2"><p class="text-[11px] font-bold text-brand-700">RECEIVED</p><p class="font-extrabold text-brand-800">Rs <span x-text="fmt(received)"></span></p></div>
                    <div class="rounded-xl py-2" :class="due>0 ? 'bg-red-50' : 'bg-slate-50'"><p class="text-[11px] font-bold" :class="due>0 ? 'text-red-600' : 'text-slate-500'">DUE</p><p class="font-extrabold" :class="due>0 ? 'text-red-700' : 'text-slate-700'">Rs <span x-text="fmt(due)"></span></p></div>
                    <div class="rounded-xl bg-amber-50 py-2"><p class="text-[11px] font-bold text-amber-700">CHANGE</p><p class="font-extrabold text-amber-800">Rs <span x-text="fmt(change)"></span></p></div>
                </div>
                <p x-show="due>0 && !customerId" class="text-xs font-semibold text-red-600">Credit (udhar) ke liye customer select karen.</p>
                <button type="button" @click="complete()" :disabled="busy || cart.length===0"
                        class="w-full rounded-xl bg-brand-600 py-3.5 text-base font-extrabold text-white hover:bg-brand-700 disabled:opacity-50">
                    <span x-text="busy ? 'Saving…' : 'Complete Sale'"></span>
                </button>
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

    {{-- Invoice dialog (in-page, returns to POS) --}}
    <div x-show="invoice" x-cloak class="fixed inset-0 z-40 bg-navy-950/60 flex items-center justify-center p-4">
        <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl text-center" x-show="invoice">
            <div class="mx-auto mb-3 h-12 w-12 rounded-full bg-brand-50 flex items-center justify-center text-brand-600 text-2xl font-extrabold">✓</div>
            <h3 class="font-extrabold text-navy-900">Sale Completed</h3>
            <p class="text-sm text-slate-500" x-text="invoice?.invoice_no"></p>
            <div class="my-4 space-y-1 text-sm text-left">
                <div class="flex justify-between"><span class="text-slate-500">Total</span><b>Rs <span x-text="fmt(invoice?.total_amount||0)"></span></b></div>
                <div class="flex justify-between"><span class="text-slate-500">Received</span><b class="text-brand-700">Rs <span x-text="fmt(invoice?.received_amount||0)"></span></b></div>
                <div class="flex justify-between" x-show="(invoice?.due_amount||0)>0"><span class="text-slate-500">Due</span><b class="text-red-600">Rs <span x-text="fmt(invoice?.due_amount||0)"></span></b></div>
                <div class="flex justify-between" x-show="(invoice?.change_amount||0)>0"><span class="text-slate-500">Change</span><b class="text-amber-700">Rs <span x-text="fmt(invoice?.change_amount||0)"></span></b></div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" @click="printInvoice('thermal')" class="rounded-lg bg-navy-900 py-2.5 text-sm font-bold text-white">Print Receipt</button>
                <button type="button" @click="printInvoice('a4')" class="rounded-lg ring-1 ring-slate-300 py-2.5 text-sm font-bold">A4 Invoice</button>
            </div>
            <button type="button" @click="invoice=null" class="mt-2 w-full rounded-lg bg-brand-600 py-3 text-sm font-extrabold text-white hover:bg-brand-700">New Sale</button>
        </div>
    </div>

    <div x-show="toast" x-cloak x-transition class="fixed bottom-5 right-5 z-50 max-w-sm rounded-lg px-4 py-3 text-sm font-medium shadow-lg text-white" :class="toastError ? 'bg-red-600' : 'bg-brand-600'" x-text="toast"></div>
</div>

<script>
function pos() {
    return {
        products: @json($productsJson),
        customers: @json($customers),
        search: '', categoryId: null, priceType: 'retail',
        cart: [], customerId: '', discount: 0,
        payments: [{ method: 'cash', amount: '' }],
        busy: false, invoice: null, toast: '', toastError: false,
        showCustomer: false, newCustomer: { name: '', phone: '', opening_balance: 0 },
        init() {},
        get filtered() {
            const q = this.search.trim().toLowerCase();
            return this.products.filter(p =>
                (!this.categoryId || p.category_id === this.categoryId) &&
                (!q || p.name.toLowerCase().includes(q) || (p.sku||'').toLowerCase().includes(q) || (p.barcode||'').toLowerCase().includes(q)));
        },
        rate(p) { return this.priceType === 'wholesale' ? p.wholesale_rate : p.retail_rate; },
        refreshRates() { this.cart.forEach(i => { const p = this.products.find(x => x.id === i.id); if (p) i.rate = this.rate(p); }); },
        add(p) {
            const found = this.cart.find(i => i.id === p.id);
            if (found) { this.setQty(found, found.qty + 1); return; }
            if (p.stock <= 0) return this.showToast(p.name + ' out of stock hai.', true);
            this.cart.push({ id: p.id, name: p.name, base_unit: p.base_unit, stock: p.stock, qty: Math.min(1, p.stock), rate: this.rate(p) });
        },
        setQty(item, qty) {
            qty = Math.round((parseFloat(qty) || 0) * 1000) / 1000;
            if (qty <= 0) { this.cart = this.cart.filter(i => i.id !== item.id); return; }
            if (qty > item.stock) { qty = item.stock; this.showToast('Sirf ' + this.fmtQty(item.stock) + ' ' + item.base_unit + ' stock hai.', true); }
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
                this.customerId = data.customer.id;
                this.showCustomer = false;
                this.newCustomer = { name: '', phone: '', opening_balance: 0 };
                this.showToast('Customer add ho gaya.');
            } catch (e) { this.showToast('Customer save nahi hua.', true); }
        },
        async complete() {
            if (this.due > 0 && !this.customerId) return this.showToast('Credit (udhar) ke liye customer select karen.', true);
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
                this.cart.forEach(i => { const p = this.products.find(x => x.id === i.id); if (p) p.stock = Math.round((p.stock - i.qty) * 1000) / 1000; });
                this.invoice = data.sale;
                this.clearCart(); this.customerId = '';
                this.showToast('Sale completed — ' + data.sale.invoice_no);
            } catch (e) { this.showToast('Sale save nahi hui.', true); }
            finally { this.busy = false; }
        },
        printInvoice(format) {
            if (!this.invoice) return;
            window.open(this.invoice.print_url + '?format=' + format, '_blank', format === 'thermal' ? 'width=380,height=640' : 'width=900,height=700');
        },
    };
}
</script>
</body>
</html>
