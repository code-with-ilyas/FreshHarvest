<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\ActivityLogger;
use App\Support\PublicImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Shop settings (name, tagline, contact, logo, invoice options).
 * Branding everywhere (sidebar, login, footer, titles) reads from here.
 */
class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'shop' => Setting::shop(),
            'logoUrl' => Setting::logoUrl(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'max:120'],
            'shop_tagline' => ['nullable', 'string', 'max:160'],
            'shop_phone' => ['nullable', 'string', 'max:30'],
            'shop_email' => ['nullable', 'email', 'max:120'],
            'shop_address' => ['nullable', 'string', 'max:500'],
            'currency' => ['nullable', 'string', 'max:10'],
            'invoice_prefix' => ['nullable', 'string', 'max:20'],
            'receipt_footer' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:5120'],
            'remove_logo' => ['nullable', 'boolean'],
            'tax_enabled' => ['nullable', 'boolean'],
            'tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pay_cash' => ['nullable', 'boolean'],
            'pay_bank' => ['nullable', 'boolean'],
            'pay_jazzcash' => ['nullable', 'boolean'],
            'pay_easypaisa' => ['nullable', 'boolean'],
            'printer_thermal_width' => ['nullable', 'in:58,80'],
            'backup_keep_days' => ['nullable', 'integer', 'min:1', 'max:90'],
        ]);

        foreach (['shop_name', 'shop_tagline', 'shop_phone', 'shop_email', 'shop_address',
            'currency', 'invoice_prefix', 'receipt_footer', 'footer_text'] as $key) {
            Setting::set($key, trim($validated[$key] ?? ''));
        }

        foreach (['tax_enabled','pay_cash','pay_bank','pay_jazzcash','pay_easypaisa'] as $key) {
            Setting::set($key, $request->boolean($key) ? '1' : '0');
        }
        Setting::set('tax_percent', (string) ($validated['tax_percent'] ?? '0'));
        Setting::set('printer_thermal_width', (string) ($validated['printer_thermal_width'] ?? '80'));
        Setting::set('backup_keep_days', (string) ($validated['backup_keep_days'] ?? '7'));

        if ($request->hasFile('logo')) {
            $oldLogo = Setting::get('shop_logo');
            $path = PublicImage::store($request->file('logo'), 'branding', 'shop-logo', 'logo');
            Setting::set('shop_logo', $path);
            PublicImage::delete($oldLogo);
        } elseif ($request->boolean('remove_logo')) {
            PublicImage::delete(Setting::get('shop_logo'));
            Setting::set('shop_logo', '');
        }

        ActivityLogger::log('settings.updated', 'Shop settings updated.');

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Settings saved.');
    }
}
