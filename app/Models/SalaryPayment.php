<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryPayment extends Model
{
    protected $fillable = [
        'employee_id',
        'type',
        'month',
        'basic_salary',
        'advance_amount',
        'deduction_amount',
        'net_paid',
        'payment_date',
        'method',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'basic_salary' => 'decimal:2',
            'advance_amount' => 'decimal:2',
            'deduction_amount' => 'decimal:2',
            'net_paid' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
