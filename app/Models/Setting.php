<?php

namespace App\Models;

use App\Support\PublicImage;
use Illuminate\Database\Eloquent\Model;

/**
 * Key-value shop settings (name, tagline, contact, logo, invoice options).
 * Branding everywhere reads through here, never a hardcoded string.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'shop_name' => 'Dry Fruit Shop',
        'shop_tagline' => 'Kaju, Pista, Badam — Fresh & Pure',
        'shop_phone' => '',
        'shop_email' => '',
        'shop_address' => '',
        'shop_logo' => '',
        'currency' => 'PKR',
        'invoice_prefix' => 'INV-',
        'receipt_footer' => 'Thank you for shopping with us!',
        'footer_text' => 'Dry Fruit Shop — Kaju, Pista, Badam — Fresh & Pure',
        'tax_enabled' => '0',
        'tax_percent' => '0',
        'pay_cash' => '1',
        'pay_bank' => '1',
        'pay_jazzcash' => '1',
        'pay_easypaisa' => '1',
        'printer_thermal_width' => '80',
        'backup_keep_days' => '7',
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = static::query()->where('key', $key)->value('value');

        return $value ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function set(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** Shop profile for branding/forms, defaults merged in. */
    public static function shop(): array
    {
        $stored = static::query()->pluck('value', 'key')->all();

        return array_merge(self::DEFAULTS, array_filter($stored, fn ($v) => $v !== null));
    }

    public static function shopName(): string
    {
        $name = trim((string) static::get('shop_name'));

        return $name !== '' ? $name : self::DEFAULTS['shop_name'];
    }

    public static function tagline(): string
    {
        $tagline = trim((string) static::get('shop_tagline'));

        return $tagline !== '' ? $tagline : self::DEFAULTS['shop_tagline'];
    }

    public static function logoUrl(): ?string
    {
        return PublicImage::url(static::get('shop_logo')) ?? asset('images/dry-fruit-logo.svg');
    }
}
