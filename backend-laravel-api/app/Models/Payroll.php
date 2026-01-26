<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'payroll_number',
        'period_start',
        'period_end',
        'basic_salary',
        'allowances',
        'deductions',
        'overtime_pay',
        'bonus',
        'tax',
        'insurance',
        'net_salary',
        'status',
        'payment_date',
        'notes',
        'approved_by',
        'approved_at'
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'payment_date' => 'date',
        'basic_salary' => 'decimal:2',
        'allowances' => 'decimal:2',
        'deductions' => 'decimal:2',
        'overtime_pay' => 'decimal:2',
        'bonus' => 'decimal:2',
        'tax' => 'decimal:2',
        'insurance' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Accessor for formatted period
    public function getPeriodFormattedAttribute()
    {
        return $this->period_start->format('d M Y') . ' - ' . $this->period_end->format('d M Y');
    }

    // Accessor for formatted net salary
    public function getNetSalaryFormattedAttribute()
    {
        return 'Rp ' . number_format($this->net_salary, 0, ',', '.');
    }

    // Calculate total income
    public function getTotalIncomeAttribute()
    {
        return $this->basic_salary + $this->allowances + $this->overtime_pay + $this->bonus;
    }

    // Calculate total deductions
    public function getTotalDeductionsAttribute()
    {
        return $this->deductions + $this->tax + $this->insurance;
    }
}
