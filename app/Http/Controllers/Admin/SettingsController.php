<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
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
        ]);

        foreach (['shop_name', 'shop_tagline', 'shop_phone', 'shop_email', 'shop_address',
            'currency', 'invoice_prefix', 'receipt_footer', 'footer_text'] as $key) {
            Setting::set($key, trim($validated[$key] ?? ''));
        }

        if ($request->hasFile('logo')) {
            $oldLogo = Setting::get('shop_logo');
            $path = PublicImage::store($request->file('logo'), 'branding', 'shop-logo', 'logo');
            Setting::set('shop_logo', $path);
            PublicImage::delete($oldLogo);
        } elseif ($request->boolean('remove_logo')) {
            PublicImage::delete(Setting::get('shop_logo'));
            Setting::set('shop_logo', '');
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Settings saved.');
    }
}
