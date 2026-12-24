<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'sku',
        'barcode',
        'image',
        'unit',
        'unit_conversion_factor',
        'purchase_price',
        'selling_price',
        'wholesale_price',
        'retail_price',
        'current_stock',
        'minimum_stock',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'wholesale_price' => 'decimal:2',
            'retail_price' => 'decimal:2',
            'current_stock' => 'decimal:3',
            'minimum_stock' => 'decimal:3',
            'is_active' => 'boolean',
            'unit_conversion_factor' => 'decimal:4',
        ];
    }

    public const UNITS = ['kg', 'g', 'piece', 'dozen', 'box', 'crate'];

    public const UNIT_LABELS = [
        'kg' => 'Kilogram (KG)', 'g' => 'Gram (G)', 'piece' => 'Piece',
        'dozen' => 'Dozen', 'box' => 'Box', 'crate' => 'Crate',
    ];

    /** Base unit each selling unit converts into. */
    public const BASE_UNITS = [
        'kg' => 'kg', 'g' => 'kg', 'piece' => 'piece',
        'dozen' => 'piece', 'box' => 'kg', 'crate' => 'kg',
    ];

    public function unitLabel(): string
    {
        return self::UNIT_LABELS[$this->unit] ?? strtoupper((string) $this->unit);
    }

    public function baseUnit(): string
    {
        return self::BASE_UNITS[$this->unit] ?? (string) $this->unit;
    }

    /** Convert a quantity in selling units to base units (fractional-safe). */
    public function toBaseQuantity(float|string $quantity): float
    {
        return round((float) $quantity * (float) ($this->unit_conversion_factor ?: 1), 3);
    }

    public function imageUrl(): ?string
    {
        $url = \App\Support\PublicImage::url($this->image);
        if ($url) {
            return $url;
        }
        // Real dry-fruit photo fallback by product name (local, no hotlink).
        $name = strtolower((string) $this->name);
        $map = [
            'kaju' => 'kaju.jpg', 'cashew' => 'kaju.jpg',
            'pista' => 'pista.jpg', 'pistachio' => 'pista.jpg',
            'badam' => 'badam.jpg', 'almond' => 'badam.jpg',
            'akhrot' => 'akhrot.jpg', 'walnut' => 'akhrot.jpg',
            'kishmish' => 'kishmish.jpg', 'raisin' => 'kishmish.jpg',
            'khajoor' => 'khajoor.jpg', 'date' => 'khajoor.jpg',
            'anjeer' => 'anjeer.jpg', 'fig' => 'anjeer.jpg',
            'chilgoza' => 'chilgoza.jpg', 'pine' => 'chilgoza.jpg',
            'moongphali' => 'moongphali.jpg', 'peanut' => 'moongphali.jpg',
        ];
        foreach ($map as $key => $file) {
            if (str_contains($name, $key)) {
                return \App\Support\DryFruitPhotos::url(str_replace('.jpg', '', $file));
            }
        }
        return \App\Support\DryFruitPhotos::url('mix');
    }

    public function isLowStock(): bool
    {
        return (float) $this->minimum_stock > 0
            && (float) $this->current_stock <= (float) $this->minimum_stock;
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function purchaseItems()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function batches()
    {
        return $this->hasMany(PurchaseBatch::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function wastages()
    {
        return $this->hasMany(Wastage::class);
    }
}
