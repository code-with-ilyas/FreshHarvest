<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\PublicImage;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'phone',
        'email',
        'cnic',
        'designation',
        'joining_date',
        'salary',
        'address',
        'is_active',
        'photo',
    ];

    protected function casts(): array
    {
        return [
            'joining_date' => 'date',
            'salary' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function photoUrl(): ?string { return PublicImage::url($this->photo); }
    public function outstandingAdvance(): float {
        $adv = (float) $this->salaryPayments()->where('type','advance')->sum('advance_amount');
        $settled = (float) $this->salaryPayments()->where('type','salary')->sum('advance_amount');
        return round(max(0, $adv - $settled), 2);
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function salaryPayments()
    {
        return $this->hasMany(SalaryPayment::class);
    }
}
