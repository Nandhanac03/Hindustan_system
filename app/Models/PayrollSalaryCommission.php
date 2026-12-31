<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollSalaryCommission extends Model
{
    protected $fillable = [
        'payroll_salary_id',
        'sale_id',
        'sale_unit_id',
        'unit_id',
        'employee_id',
        'realized_amount',
        'commission_type',
        'commission_rate',
        'eligible_amount',
        'previously_paid_amount',
        'payout_percentage',
        'paid_amount',
        'balance_after',
        'status',
    ];

    protected $casts = [
        'realized_amount' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'eligible_amount' => 'decimal:2',
        'previously_paid_amount' => 'decimal:2',
        'payout_percentage' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public function payrollSalary(): BelongsTo
    {
        return $this->belongsTo(PayrollSalary::class, 'payroll_salary_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function saleUnit(): BelongsTo
    {
        return $this->belongsTo(SaleUnit::class, 'sale_unit_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
