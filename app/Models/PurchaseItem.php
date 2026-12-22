<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    protected $fillable = [
        'purchase_id',
        'product_id',
        'quantity',
        'unit',
        'base_quantity',
        'returned_quantity',
        'landed_unit_cost',
        'rate',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'base_quantity' => 'decimal:3',
            'returned_quantity' => 'decimal:3',
            'landed_unit_cost' => 'decimal:4',
            'rate' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function batches()
    {
        return $this->hasMany(PurchaseBatch::class);
    }
}
