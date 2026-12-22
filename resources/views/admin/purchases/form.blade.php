<x-app-layout>
    <x-slot name="header"><div>
        <h2 class="font-bold text-lg text-navy-900 leading-tight">New Purchase</h2>
        <p class="text-xs text-slate-500">Multi-fruit purchase with landed cost and FIFO batches</p>
    </div></x-slot>
    <div class="max-w-6xl mx-auto">
        <form method="POST" action="{{ route('admin.purchases.store') }}"
              class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm p-6 space-y-5">
            @csrf
            @if ($errors->any())
                <div class="rounded-lg bg-red-50 ring-1 ring-red-200 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Supplier *</label>
                    <select name="supplier_id" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">— Select supplier —</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>
                                {{ $supplier->name }} (Balance Rs {{ number_format((float) $supplier->current_balance, 2) }})
                            </option>
                        @endforeach
                    </select>
                    @error('supplier_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Purchase Date *</label>
                    <input type="date" name="purchase_date" required value="{{ old('purchase_date', now()->toDateString()) }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Payment Method *</label>
                    <select name="payment_method" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="cash">Cash</option><option value="bank">Bank</option>
                        <option value="jazzcash">JazzCash</option><option value="easypaisa">Easypaisa</option>
                        <option value="credit">Credit (full udhar)</option>
                    </select>
                </div>
            </div>

            <div>
                <div class="flex items-center gap-3">
                    <h3 class="font-bold text-navy-900 flex-1">Fruits</h3>
                    <button type="button" id="add-line" class="inline-flex items-center gap-1.5 rounded-lg bg-navy-900 px-3.5 py-2 text-sm font-semibold text-white hover:bg-navy-700 whitespace-nowrap">+ Add Fruit</button>
                </div>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full text-sm min-w-[720px]">
                        <thead>
                            <tr class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="px-3 py-2.5 font-semibold">Fruit</th>
                                <th class="px-3 py-2.5 font-semibold w-32">Quantity</th>
                                <th class="px-3 py-2.5 font-semibold w-32">Unit</th>
                                <th class="px-3 py-2.5 font-semibold w-36">Rate (Rs)</th>
                                <th class="px-3 py-2.5 font-semibold w-36 text-right">Line Total</th>
                                <th class="px-3 py-2.5 w-12"></th>
                            </tr>
                        </thead>
                        <tbody id="lines" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
                <p class="mt-2 text-xs text-slate-500">Quantity crate/dozen mein bhi de sakte hain — stock base unit (KG/Piece) mein khud convert ho jayega.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Transport Cost (Rs)</label>
                        <input type="number" step="0.01" min="0" name="transport_cost" value="{{ old('transport_cost', 0) }}" data-total class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Loading / Unloading (Rs)</label>
                        <input type="number" step="0.01" min="0" name="loading_cost" value="{{ old('loading_cost', 0) }}" data-total class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Discount (Rs)</label>
                        <input type="number" step="0.01" min="0" name="discount" value="{{ old('discount', 0) }}" data-total class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Tax (Rs)</label>
                        <input type="number" step="0.01" min="0" name="tax_amount" value="{{ old('tax_amount', 0) }}" data-total class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-slate-700">Notes</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                </div>

                <div class="rounded-xl bg-navy-900 text-white p-5 space-y-2.5 text-sm">
                    <div class="flex justify-between"><span class="text-navy-100">Subtotal</span><span id="sum-subtotal" class="font-semibold">Rs 0.00</span></div>
                    <div class="flex justify-between"><span class="text-navy-100">Transport + Loading + Tax − Discount</span><span id="sum-extra" class="font-semibold">Rs 0.00</span></div>
                    <div class="flex justify-between border-t border-white/15 pt-2.5 text-base"><span class="font-semibold">Grand Total</span><span id="sum-total" class="font-bold">Rs 0.00</span></div>
                    <div>
                        <label class="block text-navy-100">Paid Amount (Rs)</label>
                        <input type="number" step="0.01" min="0" name="paid_amount" value="{{ old('paid_amount', 0) }}" data-total
                               class="mt-1 block w-full rounded-lg border-white/20 bg-white/10 text-white text-base font-semibold shadow-sm focus:border-accent-300 focus:ring-accent-300">
                    </div>
                    <div class="flex justify-between items-center rounded-lg bg-white/10 px-3 py-2.5">
                        <span class="font-semibold">Due (Baqaya)</span>
                        <span id="sum-due" class="text-xl font-bold text-accent-300">Rs 0.00</span>
                    </div>
                    <p class="text-xs text-navy-200">Due supplier balance mein add ho jayega. Transport/loading asal cost (landed) mein shamil hoga.</p>
                </div>
            </div>

            <div class="flex flex-nowrap items-center gap-2">
                <button class="rounded-lg bg-brand-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">Save Purchase</button>
                <a href="{{ route('admin.purchases.index') }}" class="rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50 whitespace-nowrap">Cancel</a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            const products = @json($productsJson);
            const linesEl = document.getElementById('lines');
            let index = 0;
            const money = n => 'Rs ' + n.toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const num = el => parseFloat(el?.value) || 0;

            function productOptions(selected) {
                return '<option value="">— Select fruit —</option>' + products.map(p =>
                    `<option value="${p.id}" ${p.id == selected ? 'selected' : ''}>${p.name}</option>`).join('');
            }

            function addLine() {
                const i = index++;
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="px-3 py-2.5"><select name="items[${i}][product_id]" required class="line-product block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">${productOptions()}</select></td>
                    <td class="px-3 py-2.5"><input type="number" step="0.001" min="0.001" name="items[${i}][quantity]" required value="1" class="line-qty block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"></td>
                    <td class="px-3 py-2.5"><select name="items[${i}][unit]" class="line-unit block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"></select></td>
                    <td class="px-3 py-2.5"><input type="number" step="0.01" min="0" name="items[${i}][rate]" required value="0" class="line-rate block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500"></td>
                    <td class="px-3 py-2.5 text-right font-semibold text-slate-800 line-total whitespace-nowrap">Rs 0.00</td>
                    <td class="px-3 py-2.5 text-right"><button type="button" class="line-remove rounded-lg bg-white px-2.5 py-1.5 text-xs font-semibold text-red-600 ring-1 ring-red-200 hover:bg-red-50">✕</button></td>`;
                linesEl.appendChild(tr);

                const productSel = tr.querySelector('.line-product');
                const unitSel = tr.querySelector('.line-unit');
                const rateInput = tr.querySelector('.line-rate');

                function syncProduct() {
                    const p = products.find(x => x.id == productSel.value);
                    if (!p) { unitSel.innerHTML = ''; recalc(); return; }
                    const units = [...new Set([p.unit, p.base])];
                    unitSel.innerHTML = units.map(u => `<option value="${u}">${u.toUpperCase()}</option>`).join('');
                    if (parseFloat(rateInput.value) === 0) rateInput.value = p.price;
                    recalc();
                }
                productSel.addEventListener('change', syncProduct);
                tr.querySelector('.line-qty').addEventListener('input', recalc);
                rateInput.addEventListener('input', recalc);
                tr.querySelector('.line-remove').addEventListener('click', () => {
                    if (linesEl.children.length > 1) tr.remove();
                    recalc();
                });
                syncProduct();
            }

            function recalc() {
                let subtotal = 0;
                linesEl.querySelectorAll('tr').forEach(tr => {
                    const total = num(tr.querySelector('.line-qty')) * num(tr.querySelector('.line-rate'));
                    subtotal += total;
                    tr.querySelector('.line-total').textContent = money(total);
                });
                const extra = num(document.querySelector('[name=transport_cost]'))
                    + num(document.querySelector('[name=loading_cost]'))
                    + num(document.querySelector('[name=tax_amount]'))
                    - num(document.querySelector('[name=discount]'));
                const total = subtotal + extra;
                const paid = num(document.querySelector('[name=paid_amount]'));
                document.getElementById('sum-subtotal').textContent = money(subtotal);
                document.getElementById('sum-extra').textContent = money(extra);
                document.getElementById('sum-total').textContent = money(total);
                document.getElementById('sum-due').textContent = money(Math.max(0, total - paid));
            }

            document.querySelectorAll('[data-total]').forEach(el => el.addEventListener('input', recalc));
            document.getElementById('add-line').addEventListener('click', addLine);
            addLine();
            recalc();
        })();
    </script>
</x-app-layout>
