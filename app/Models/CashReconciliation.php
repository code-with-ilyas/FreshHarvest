<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashReconciliation extends Model
{
    protected $fillable = [
        'reconciliation_date', 'system_closing', 'counted_cash', 'difference', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'reconciliation_date' => 'date',
            'system_closing' => 'decimal:2',
            'counted_cash' => 'decimal:2',
            'difference' => 'decimal:2',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
