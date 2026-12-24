<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-lg text-navy-900 leading-tight">Settings</h2>
            <p class="text-xs text-slate-500">Shop profile shown across the system</p>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
            @csrf
            @method('PUT')

            <div class="px-6 py-4 border-b border-slate-100">
                <h3 class="font-bold text-navy-900">Shop Profile</h3>
                <p class="text-sm text-slate-500">Set your shop name and logo here yourself — they appear in the sidebar, home page, login page, footer and browser tab icon.</p>
            </div>

            <div class="px-6 py-6 space-y-5">
                <div class="flex items-center gap-4 rounded-xl bg-navy-900 px-5 py-4 text-white">
                    <span id="logo-preview-wrap"><x-freshharvest-mark class="h-14 w-14" /></span>
                    <div class="min-w-0">
                        <p id="shop-name-preview" class="font-bold truncate">{{ $shop['shop_name'] }}</p>
                        <p id="shop-tagline-preview" class="text-sm text-accent-300 truncate">{{ $shop['shop_tagline'] }}</p>
                        <p class="text-xs text-navy-200">{{ $logoUrl ? 'Logo is set — upload a new one to replace it' : 'No logo yet — the leaf mark is shown' }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <x-input-label for="shop_name" value="Shop Name" />
                        <x-text-input id="shop_name" name="shop_name" type="text" class="mt-1 block w-full" :value="old('shop_name', $shop['shop_name'])" required />
                        <x-input-error class="mt-2" :messages="$errors->get('shop_name')" />
                    </div>
                    <div>
                        <x-input-label for="shop_tagline" value="Tagline" />
                        <x-text-input id="shop_tagline" name="shop_tagline" type="text" class="mt-1 block w-full" :value="old('shop_tagline', $shop['shop_tagline'])" placeholder="Kaju, Pista, Badam — Fresh & Pure" />
                        <x-input-error class="mt-2" :messages="$errors->get('shop_tagline')" />
                    </div>
                    <div>
                        <x-input-label for="shop_phone" value="Phone" />
                        <x-text-input id="shop_phone" name="shop_phone" type="text" class="mt-1 block w-full" :value="old('shop_phone', $shop['shop_phone'])" placeholder="03xx-xxxxxxx" />
                        <x-input-error class="mt-2" :messages="$errors->get('shop_phone')" />
                    </div>
                    <div>
                        <x-input-label for="shop_email" value="Email" />
                        <x-text-input id="shop_email" name="shop_email" type="email" class="mt-1 block w-full" :value="old('shop_email', $shop['shop_email'])" placeholder="shop@example.com" />
                        <x-input-error class="mt-2" :messages="$errors->get('shop_email')" />
                    </div>
                </div>

                <div>
                    <x-input-label for="shop_address" value="Address" />
                    <textarea id="shop_address" name="shop_address" rows="3"
                              class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                              placeholder="Shop address">{{ old('shop_address', $shop['shop_address']) }}</textarea>
                    <x-input-error class="mt-2" :messages="$errors->get('shop_address')" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <div>
                        <x-input-label for="currency" value="Currency" />
                        <x-text-input id="currency" name="currency" type="text" class="mt-1 block w-full" :value="old('currency', $shop['currency'])" placeholder="PKR" />
                        <x-input-error class="mt-2" :messages="$errors->get('currency')" />
                    </div>
                    <div>
                        <x-input-label for="invoice_prefix" value="Invoice Prefix" />
                        <x-text-input id="invoice_prefix" name="invoice_prefix" type="text" class="mt-1 block w-full" :value="old('invoice_prefix', $shop['invoice_prefix'])" placeholder="INV-" />
                        <x-input-error class="mt-2" :messages="$errors->get('invoice_prefix')" />
                    </div>
                    <div>
                        <x-input-label for="receipt_footer" value="Receipt Footer" />
                        <x-text-input id="receipt_footer" name="receipt_footer" type="text" class="mt-1 block w-full" :value="old('receipt_footer', $shop['receipt_footer'])" />
                        <x-input-error class="mt-2" :messages="$errors->get('receipt_footer')" />
                    </div>
                </div>

                <div>
                    <x-input-label for="footer_text" value="Footer Text" />
                    <x-text-input id="footer_text" name="footer_text" type="text" class="mt-1 block w-full" :value="old('footer_text', $shop['footer_text'])" />
                    <x-input-error class="mt-2" :messages="$errors->get('footer_text')" />
                </div>

                <div>
                    <x-input-label for="logo" value="Shop Logo" />
                    <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp,image/svg+xml"
                           class="mt-1 block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                    <p class="mt-1 text-xs text-slate-500">PNG, JPG, WEBP or SVG, up to 5 MB. A square logo looks best.</p>
                    <x-input-error class="mt-2" :messages="$errors->get('logo')" />

                    @if ($logoUrl)
                        <label class="mt-3 inline-flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            Remove current logo
                        </label>
                    @endif
                </div>

                <div class="sm:col-span-2 border-t border-slate-100 pt-4">
                    <h4 class="font-bold text-navy-900">Tax, Payment Methods, Printer & Backup</h4>
                </div>
                <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                    <input type="checkbox" name="tax_enabled" value="1" @checked(($shop['tax_enabled'] ?? '0') === '1') class="rounded border-slate-300 text-brand-600"> Enable Tax
                </label>
                <div>
                    <x-input-label for="tax_percent" value="Tax Percent (%)" />
                    <input id="tax_percent" name="tax_percent" type="number" step="0.01" min="0" max="100" value="{{ old('tax_percent', $shop['tax_percent'] ?? '0') }}" class="mt-1 block w-full rounded-lg border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div class="sm:col-span-2">
                    <p class="text-sm font-semibold text-slate-700 mb-2">Payment Methods Accepted</p>
                    <div class="flex flex-wrap gap-4">
                    @foreach(['pay_cash'=>'Cash','pay_bank'=>'Bank','pay_jazzcash'=>'JazzCash','pay_easypaisa'=>'Easypaisa'] as $key=>$label)
                        <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="{{ $key }}" value="1" @checked(($shop[$key] ?? '1') === '1') class="rounded border-slate-300 text-brand-600"> {{ $label }}</label>
                    @endforeach
                    </div>
                </div>
                <div>
                    <x-input-label for="printer_thermal_width" value="Thermal Printer Width" />
                    <select id="printer_thermal_width" name="printer_thermal_width" class="mt-1 block w-full rounded-lg border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="58" @selected(($shop['printer_thermal_width'] ?? '80') === '58')>58mm</option>
                        <option value="80" @selected(($shop['printer_thermal_width'] ?? '80') === '80')>80mm</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="backup_keep_days" value="Keep Safety Backups (days)" />
                    <input id="backup_keep_days" name="backup_keep_days" type="number" min="1" max="90" value="{{ old('backup_keep_days', $shop['backup_keep_days'] ?? '7') }}" class="mt-1 block w-full rounded-lg border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end">
                <x-primary-button>Save Settings</x-primary-button>
            </div>
        </form>


        @role('Super Admin')
        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-6 py-5 space-y-4">
            <div>
                <h3 class="font-bold text-navy-900">Database Backup & Restore</h3>
                <p class="text-sm text-slate-500">Download a full JSON backup of the database. Restore replaces current data — a safety backup is saved on the server first.</p>
            </div>
            <a href="{{ route('admin.backup.download') }}" class="inline-flex rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 whitespace-nowrap">Download Backup</a>
            <form method="POST" action="{{ route('admin.backup.restore') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end border-t border-slate-100 pt-4"
                  onsubmit="return confirm('Restore will REPLACE current data. Continue?')">
                @csrf
                <div><label class="text-sm font-semibold text-slate-700">Backup File (.json)</label>
                    <input type="file" name="backup_file" accept=".json,application/json" required class="mt-1 w-full text-sm"></div>
                <div><label class="text-sm font-semibold text-slate-700">Type RESTORE to confirm</label>
                    <input name="confirm" required class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm"></div>
                <div><label class="text-sm font-semibold text-slate-700">Your Password</label>
                    <input type="password" name="password" required class="mt-1 w-full rounded-lg border-slate-300 px-3 py-2 text-sm"></div>
                <button class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white whitespace-nowrap">Restore Database</button>
            </form>
        </section>
        @endrole

        <section class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm px-6 py-5">
            <h3 class="font-bold text-navy-900">System Conventions</h3>
            <dl class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div>
                    <dt class="text-slate-500">Timezone</dt>
                    <dd class="font-semibold text-slate-800">{{ config('app.timezone') }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Currency</dt>
                    <dd class="font-semibold text-slate-800">{{ $shop['currency'] ?: config('freshharvest.currency') }} ({{ config('freshharvest.currency_symbol') }})</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Date Format</dt>
                    <dd class="font-semibold text-slate-800">DD-MM-YYYY</dd>
                </div>
            </dl>
        </section>
    </div>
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
