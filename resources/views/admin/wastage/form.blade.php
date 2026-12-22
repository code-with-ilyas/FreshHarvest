<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-lg text-navy-900 leading-tight">Record Wastage</h2>
            <p class="text-xs text-slate-500">Quantity in base unit (KG / Piece). Oldest batch is used first (FIFO) unless you pick a batch.</p>
        </div>
    </x-slot>
    <div class="max-w-3xl mx-auto">
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6">
            <form method="POST" action="{{ route('admin.wastage.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-slate-700">Product</label>
                    <select name="product_id" id="wastage-product" required class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">Select product…</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected(old('product_id', request('product')) == $product->id)>{{ $product->name }} — {{ rtrim(rtrim(number_format((float) $product->current_stock, 3), '0'), '.') }} {{ strtoupper($product->baseUnit()) }} in stock</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('product_id')" class="mt-1" />
                </div>
                <div class="grid sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700">Quantity <span class="wastage-unit text-slate-400"></span></label>
                        <input type="number" name="quantity" step="0.001" min="0.001" required value="{{ old('quantity') }}" placeholder="0.000"
                               class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <x-input-error :messages="$errors->get('quantity')" class="mt-1" />
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700">Reason</label>
                        <select name="reason" required class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            @foreach ($reasons as $reason)
                                <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ ucfirst($reason) }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('reason')" class="mt-1" />
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700">Date</label>
                        <input type="date" name="wastage_date" required max="{{ now()->toDateString() }}" value="{{ old('wastage_date', now()->toDateString()) }}"
                               class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <x-input-error :messages="$errors->get('wastage_date')" class="mt-1" />
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700">Batch <span class="font-normal text-slate-400">(optional — empty = oldest batch first)</span></label>
                    <select name="purchase_batch_id" id="wastage-batch" class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">Auto FIFO (oldest batch first)</option>
                    </select>
                    <x-input-error :messages="$errors->get('purchase_batch_id')" class="mt-1" />
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700">Notes <span class="font-normal text-slate-400">(optional)</span></label>
                    <textarea name="notes" rows="2" maxlength="1000" placeholder="e.g. Heat damage, unsold after 3 days"
                              class="mt-1 w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('notes') }}</textarea>
                </div>
                <div class="flex flex-nowrap items-center gap-2 whitespace-nowrap">
                    <button class="rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Save Wastage</button>
                    <a href="{{ route('admin.wastage.index') }}" class="rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">Cancel</a>
                </div>
            </form>
        </section>
    </div>
    <script>
        (function () {
            const products = @json($productsJson);
            const batches = @json($batchesJson);
            const productSelect = document.getElementById('wastage-product');
            const batchSelect = document.getElementById('wastage-batch');
            const unit = document.querySelector('.wastage-unit');
            function refresh() {
                const product = products.find(p => String(p.id) === productSelect.value);
                if (unit) unit.textContent = product ? '(' + product.base + ')' : '';
                batchSelect.innerHTML = '<option value="">Auto FIFO (oldest batch first)</option>';
                batches.filter(b => String(b.product_id) === productSelect.value).forEach(b => {
                    const option = document.createElement('option');
                    option.value = b.id;
                    option.textContent = b.batch_no + ' — ' + b.remaining + ' remaining (' + b.purchase_date + ')';
                    batchSelect.appendChild(option);
                });
            }
            productSelect.addEventListener('change', refresh);
            refresh();
        })();
    </script>
</x-app-layout>
