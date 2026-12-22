<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-lg text-navy-900 leading-tight">Stock Adjustment & Counting</h2>
            <p class="text-xs text-slate-500">Quantities in base unit (KG / Piece). Stock out uses oldest batch first (FIFO).</p>
        </div>
    </x-slot>
    <div class="max-w-7xl mx-auto grid lg:grid-cols-2 gap-6 items-start">
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6">
            <h3 class="font-bold text-navy-900">Stock Adjustment</h3>
            <p class="text-xs text-slate-500 mt-0.5">Add or remove stock with a reason.</p>
            <form method="POST" action="{{ route('admin.inventory.adjust.store') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-slate-700">Product</label>
                    <select name="product_id" id="adjust-product" required class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">Select product…</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected(old('product_id', request('product')) == $product->id)>{{ $product->name }} — {{ rtrim(rtrim(number_format((float) $product->current_stock, 3), '0'), '.') }} {{ strtoupper($product->baseUnit()) }} in stock</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('product_id')" class="mt-1" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700">Direction</label>
                        <select name="direction" required class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            <option value="in" @selected(old('direction') === 'in')>Stock In (+)</option>
                            <option value="out" @selected(old('direction') === 'out')>Stock Out (−)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700">Quantity <span class="adjust-unit text-slate-400"></span></label>
                        <input type="number" name="quantity" step="0.001" min="0.001" required value="{{ old('quantity') }}" placeholder="0.000"
                               class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <x-input-error :messages="$errors->get('quantity')" class="mt-1" />
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700">Batch <span class="font-normal text-slate-400">(optional — empty = FIFO / new batch)</span></label>
                    <select name="purchase_batch_id" id="adjust-batch" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">Auto (oldest batch first)</option>
                    </select>
                    <x-input-error :messages="$errors->get('purchase_batch_id')" class="mt-1" />
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700">Reason</label>
                    <input type="text" name="reason" required maxlength="500" value="{{ old('reason') }}" placeholder="e.g. Opening stock, damaged in transit, found extra crate"
                           class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <x-input-error :messages="$errors->get('reason')" class="mt-1" />
                </div>
                <div class="flex flex-nowrap items-center gap-2 whitespace-nowrap">
                    <button class="rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Save Adjustment</button>
                    <a href="{{ route('admin.inventory.index') }}" class="rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">Cancel</a>
                </div>
            </form>
        </section>

        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6">
            <h3 class="font-bold text-navy-900">Physical Stock Counting</h3>
            <p class="text-xs text-slate-500 mt-0.5">Enter the counted quantity — variance is adjusted automatically.</p>
            <form method="POST" action="{{ route('admin.inventory.count.store') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-slate-700">Product</label>
                    <select name="product_id" id="count-product" required class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">Select product…</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected(old('product_id', request('product')) == $product->id)>{{ $product->name }} — system {{ rtrim(rtrim(number_format((float) $product->current_stock, 3), '0'), '.') }} {{ strtoupper($product->baseUnit()) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700">Counted Quantity <span class="count-unit text-slate-400"></span></label>
                    <input type="number" name="counted_quantity" step="0.001" min="0" required value="{{ old('counted_quantity') }}" placeholder="0.000"
                           class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <x-input-error :messages="$errors->get('counted_quantity')" class="mt-1" />
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700">Batch <span class="font-normal text-slate-400">(optional — empty = FIFO / new batch)</span></label>
                    <select name="purchase_batch_id" id="count-batch" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">Auto (oldest batch first)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700">Note <span class="font-normal text-slate-400">(optional)</span></label>
                    <input type="text" name="reason" maxlength="500" placeholder="e.g. Weekly physical count"
                           class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div class="flex flex-nowrap items-center gap-2 whitespace-nowrap">
                    <button class="rounded-lg bg-navy-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-700">Save Count</button>
                    <a href="{{ route('admin.inventory.index') }}" class="rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">Cancel</a>
                </div>
            </form>
        </section>
    </div>
    <script>
        (function () {
            const products = @json($productsJson);
            const batches = @json($batchesJson);
            function wire(productId, batchId, unitClass) {
                const productSelect = document.getElementById(productId);
                const batchSelect = document.getElementById(batchId);
                const unit = document.querySelector('.' + unitClass);
                function refresh() {
                    const product = products.find(p => String(p.id) === productSelect.value);
                    if (unit) unit.textContent = product ? '(' + product.base + ')' : '';
                    batchSelect.innerHTML = '<option value="">Auto (oldest batch first)</option>';
                    batches.filter(b => String(b.product_id) === productSelect.value).forEach(b => {
                        const option = document.createElement('option');
                        option.value = b.id;
                        option.textContent = b.batch_no + ' — ' + b.remaining + ' remaining (' + b.purchase_date + ')';
                        batchSelect.appendChild(option);
                    });
                }
                productSelect.addEventListener('change', refresh);
                refresh();
            }
            wire('adjust-product', 'adjust-batch', 'adjust-unit');
            wire('count-product', 'count-batch', 'count-unit');
        })();
    </script>
</x-app-layout>
