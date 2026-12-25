<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <h2 class="font-extrabold text-lg text-[#2B1607] leading-tight whitespace-nowrap">Settings</h2>
            <p class="truncate text-xs text-slate-500">Shop Profile — Set your shop name and logo here yourself — they appear in the sidebar, home page, login page, footer and browser tab icon.</p>
        </div>
    </x-slot>

    @php
        $inputClass = 'block h-9 w-full rounded-xl border-[#E7D9B8] bg-[#FFFDF7] px-3.5 text-sm text-slate-800 shadow-sm focus:border-[#C9962E] focus:ring-[#C9962E]';
        $rowLabelClass = 'text-[13px] font-bold text-[#2B1607] whitespace-nowrap';
        $hasLogo = trim((string) ($shop['shop_logo'] ?? '')) !== '';
    @endphp

    {{-- Settings Design 5 — Minimal Rows (no-scroll desktop) --}}
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="-my-3" data-settings-design5>
        @csrf
        @method('PUT')

        {{-- Slim header card --}}
        <section class="flex flex-wrap items-center gap-4 rounded-3xl bg-[#FFFDF7] px-6 py-2.5 shadow-sm ring-1 ring-[#E7D9B8]">
            <span id="logo-preview-wrap" class="shrink-0">
                <x-freshharvest-mark class="h-14 w-14" />
            </span>
            <div class="min-w-0 flex-1 leading-tight">
                <p id="shop-name-preview" class="truncate text-lg font-extrabold text-[#2B1607]">{{ $shop['shop_name'] }}</p>
                <p id="shop-tagline-preview" class="truncate text-sm text-slate-500">{{ $shop['shop_tagline'] }}</p>
                @if ($hasLogo)
                    <p class="mt-0.5 truncate text-xs font-semibold text-emerald-600">&#10003; Logo is set — upload a new one to replace it</p>
                @else
                    <p class="mt-0.5 truncate text-xs font-semibold text-slate-500">No logo yet — upload one to set it</p>
                @endif
            </div>
            <button type="submit"
                    class="inline-flex h-11 w-full shrink-0 items-center justify-center gap-2 rounded-xl sm:w-auto bg-gradient-to-r from-[#B9821F] to-[#D9A83C] px-6 text-sm font-bold text-white shadow-sm transition hover:brightness-105 whitespace-nowrap">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3h11l3 3v15H5zM8 3v5h7V3M8 21v-7h8v7"/></svg>
                Save Settings
            </button>
        </section>

        <div class="mt-3 grid grid-cols-1 gap-3 lg:grid-cols-12">
            {{-- Shop Profile — minimal rows --}}
            <section class="rounded-3xl bg-[#FFFDF7] px-6 py-3 shadow-sm ring-1 ring-[#E7D9B8] lg:col-span-7">
                <h3 class="font-extrabold text-[#2B1607] whitespace-nowrap">Shop Profile</h3>

                <div class="mt-2 space-y-1.5">
                    <div class="grid items-center gap-1.5 sm:grid-cols-[178px_1fr] sm:gap-3">
                        <label for="shop_name" class="{{ $rowLabelClass }}">Shop Name</label>
                        <div>
                            <input id="shop_name" name="shop_name" type="text" value="{{ old('shop_name', $shop['shop_name']) }}" required class="{{ $inputClass }}">
                            <x-input-error class="mt-1" :messages="$errors->get('shop_name')" />
                        </div>
                    </div>

                    <div class="grid items-center gap-1.5 sm:grid-cols-[178px_1fr] sm:gap-3">
                        <label for="shop_tagline" class="{{ $rowLabelClass }}">Tagline</label>
                        <div>
                            <input id="shop_tagline" name="shop_tagline" type="text" value="{{ old('shop_tagline', $shop['shop_tagline']) }}" placeholder="Kaju, Pista, Badam — Fresh & Pure" class="{{ $inputClass }}">
                            <x-input-error class="mt-1" :messages="$errors->get('shop_tagline')" />
                        </div>
                    </div>

                    <div class="grid items-center gap-1.5 sm:grid-cols-[178px_1fr] sm:gap-3">
                        <label for="shop_phone" class="{{ $rowLabelClass }}">Phone</label>
                        <div>
                            <input id="shop_phone" name="shop_phone" type="text" value="{{ old('shop_phone', $shop['shop_phone']) }}" placeholder="03xx-xxxxxxx" class="{{ $inputClass }}">
                            <x-input-error class="mt-1" :messages="$errors->get('shop_phone')" />
                        </div>
                    </div>

                    <div class="grid items-center gap-1.5 sm:grid-cols-[178px_1fr] sm:gap-3">
                        <label for="shop_email" class="{{ $rowLabelClass }}">Email</label>
                        <div>
                            <input id="shop_email" name="shop_email" type="email" value="{{ old('shop_email', $shop['shop_email']) }}" placeholder="shop@example.com" class="{{ $inputClass }}">
                            <x-input-error class="mt-1" :messages="$errors->get('shop_email')" />
                        </div>
                    </div>

                    <div class="grid items-center gap-1.5 sm:grid-cols-[178px_1fr] sm:gap-3">
                        <label for="shop_address" class="{{ $rowLabelClass }}">Address</label>
                        <div>
                            <input id="shop_address" name="shop_address" type="text" value="{{ old('shop_address', $shop['shop_address']) }}" placeholder="Shop address" class="{{ $inputClass }}">
                            <x-input-error class="mt-1" :messages="$errors->get('shop_address')" />
                        </div>
                    </div>

                    <div class="grid items-center gap-1.5 sm:grid-cols-[178px_1fr] sm:gap-3">
                        <span class="{{ $rowLabelClass }}">Currency / Invoice Prefix</span>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label for="currency" class="sr-only">Currency</label>
                                <input id="currency" name="currency" type="text" value="{{ old('currency', $shop['currency']) }}" placeholder="PKR" class="{{ $inputClass }}">
                                <x-input-error class="mt-1" :messages="$errors->get('currency')" />
                            </div>
                            <div>
                                <label for="invoice_prefix" class="sr-only">Invoice Prefix</label>
                                <input id="invoice_prefix" name="invoice_prefix" type="text" value="{{ old('invoice_prefix', $shop['invoice_prefix']) }}" placeholder="INV-" class="{{ $inputClass }}">
                                <x-input-error class="mt-1" :messages="$errors->get('invoice_prefix')" />
                            </div>
                        </div>
                    </div>

                    <div class="grid items-center gap-1.5 sm:grid-cols-[178px_1fr] sm:gap-3">
                        <label for="receipt_footer" class="{{ $rowLabelClass }}">Receipt Footer</label>
                        <div>
                            <input id="receipt_footer" name="receipt_footer" type="text" value="{{ old('receipt_footer', $shop['receipt_footer']) }}" class="{{ $inputClass }}">
                            <x-input-error class="mt-1" :messages="$errors->get('receipt_footer')" />
                        </div>
                    </div>

                    <div class="grid items-center gap-1.5 sm:grid-cols-[178px_1fr] sm:gap-3">
                        <label for="footer_text" class="{{ $rowLabelClass }}">Footer Text</label>
                        <div>
                            <input id="footer_text" name="footer_text" type="text" value="{{ old('footer_text', $shop['footer_text']) }}" class="{{ $inputClass }}">
                            <x-input-error class="mt-1" :messages="$errors->get('footer_text')" />
                        </div>
                    </div>
                </div>
            </section>

            <div class="flex flex-col gap-3 lg:col-span-5">
                {{-- Tax, Payment Methods, Printer & Backup --}}
                <section class="rounded-3xl bg-[#FFFDF7] px-6 py-3 shadow-sm ring-1 ring-[#E7D9B8]">
                    <h3 class="text-sm font-extrabold text-[#2B1607] whitespace-nowrap sm:text-base">Tax, Payment Methods, Printer &amp; Backup</h3>

                    <div class="mt-2 flex items-end justify-between gap-4">
                        <label class="flex cursor-pointer items-center gap-2.5 text-sm font-bold text-[#2B1607] whitespace-nowrap">
                            <input type="checkbox" name="tax_enabled" value="1" @checked(old('tax_enabled', ($shop['tax_enabled'] ?? '0') === '1')) class="peer sr-only">
                            <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-[#C9962E] peer-checked:after:translate-x-5"></span>
                            Enable Tax
                        </label>
                        <div class="w-28 shrink-0">
                            <label for="tax_percent" class="block text-[11px] font-bold text-slate-500 whitespace-nowrap">Tax Percent (%)</label>
                            <input id="tax_percent" name="tax_percent" type="number" step="0.01" min="0" max="100" value="{{ old('tax_percent', $shop['tax_percent'] ?? '0') }}" class="mt-1 {{ $inputClass }}">
                        </div>
                    </div>

                    <p class="mt-2 text-[11px] font-bold text-slate-500 whitespace-nowrap">Payment Methods Accepted</p>
                    <div class="mt-1.5 flex flex-wrap gap-2">
                        @foreach (['pay_cash' => 'Cash', 'pay_bank' => 'Bank', 'pay_jazzcash' => 'JazzCash', 'pay_easypaisa' => 'Easypaisa'] as $key => $label)
                            <label class="cursor-pointer whitespace-nowrap">
                                <input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, ($shop[$key] ?? '1') === '1')) class="peer sr-only">
                                <span class="inline-flex h-7 items-center rounded-full bg-white px-3.5 text-xs font-bold text-slate-500 ring-1 ring-[#E7D9B8] transition peer-checked:bg-gradient-to-r peer-checked:from-[#B9821F] peer-checked:to-[#D9A83C] peer-checked:text-white peer-checked:ring-transparent">&#10003; {{ $label }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div class="mt-2">
                        <label for="printer_thermal_width" class="block text-[11px] font-bold text-slate-500 whitespace-nowrap">Thermal Printer Width</label>
                        <select id="printer_thermal_width" name="printer_thermal_width" class="mt-1 {{ $inputClass }}">
                            <option value="58" @selected(old('printer_thermal_width', $shop['printer_thermal_width'] ?? '80') === '58')>58mm</option>
                            <option value="80" @selected(old('printer_thermal_width', $shop['printer_thermal_width'] ?? '80') === '80')>80mm</option>
                        </select>
                    </div>
                </section>

                {{-- System Conventions --}}
                <section class="rounded-3xl bg-[#FFFDF7] px-6 py-3 shadow-sm ring-1 ring-[#E7D9B8]">
                    <h3 class="font-extrabold text-[#2B1607] whitespace-nowrap">System Conventions</h3>
                    <dl class="mt-2 grid grid-cols-3 gap-3">
                        <div>
                            <dt class="text-[11px] font-bold text-slate-500 whitespace-nowrap">Timezone</dt>
                            <dd class="mt-1 flex h-9 items-center truncate rounded-xl border border-[#E7D9B8] bg-[#FFFDF7] px-3.5 text-sm font-semibold text-slate-800">{{ config('app.timezone') }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-bold text-slate-500 whitespace-nowrap">Currency</dt>
                            <dd class="mt-1 flex h-9 items-center truncate rounded-xl border border-[#E7D9B8] bg-[#FFFDF7] px-3.5 text-sm font-semibold text-slate-800">{{ $shop['currency'] ?: config('freshharvest.currency') }} ({{ config('freshharvest.currency_symbol') }})</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-bold text-slate-500 whitespace-nowrap">Date Format</dt>
                            <dd class="mt-1 flex h-9 items-center truncate rounded-xl border border-[#E7D9B8] bg-[#FFFDF7] px-3.5 text-sm font-semibold text-slate-800">DD-MM-YYYY</dd>
                        </div>
                    </dl>
                </section>

                {{-- Shop Logo --}}
                <section class="rounded-3xl bg-[#FFFDF7] px-6 py-3 shadow-sm ring-1 ring-[#E7D9B8]">
                    <label for="logo" class="block text-sm font-extrabold text-[#2B1607] whitespace-nowrap">Shop Logo</label>
                    <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml"
                           class="mt-1.5 block h-9 w-full cursor-pointer rounded-xl border border-[#E7D9B8] bg-[#FFFDF7] text-sm text-slate-600 shadow-sm file:mr-3 file:h-full file:border-0 file:bg-[#F7EBCB] file:px-4 file:text-sm file:font-bold file:text-[#8A5A12] hover:file:bg-[#F0DDA8]">
                    <p class="mt-1 truncate text-xs text-slate-500">PNG, JPG, WEBP or SVG, up to 5 MB. A square logo looks best.</p>
                    <x-input-error class="mt-1" :messages="$errors->get('logo')" />

                    @if ($hasLogo)
                        <label class="mt-1.5 inline-flex cursor-pointer items-center gap-2 rounded-full px-3.5 py-1 text-xs font-bold text-red-700 ring-1 ring-red-300 transition hover:bg-red-50 whitespace-nowrap">
                            <input type="checkbox" name="remove_logo" value="1" class="rounded border-red-300 text-red-600 focus:ring-red-500">
                            Remove current logo
                        </label>
                    @endif
                </section>
            </div>
        </div>
    </form>

    <script>
        // Live preview: shop name, tagline and logo update as the client types/picks.
        const nameInput = document.getElementById('shop_name');
        const taglineInput = document.getElementById('shop_tagline');
        nameInput?.addEventListener('input', () => {
            document.getElementById('shop-name-preview').textContent = nameInput.value.trim() || 'Dry Fruit Shop';
        });
        taglineInput?.addEventListener('input', () => {
            document.getElementById('shop-tagline-preview').textContent = taglineInput.value.trim();
        });
        document.getElementById('logo')?.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;
            document.getElementById('logo-preview-wrap').innerHTML =
                '<img src="' + URL.createObjectURL(file) + '" alt="Logo preview" class="h-14 w-14 rounded-lg object-contain bg-white">';
        });
    </script>
</x-app-layout>
