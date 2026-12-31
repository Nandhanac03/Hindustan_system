<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sale extends Model
{
    use HasFactory;

    protected $table = 'sales';

    protected $fillable = [
        'system_id',
        'project_id',
        'unit_id',
        'customer_id',
        'broker_id',
        'marketing_employee_id',
        'marketing_commission_type',
        'marketing_commission_rate',
        'marketing_commission_amount',
        'marketing_commission_locked',
        'marketing_commission_locked_at',
        'bank_id',
        'initial_payment',
        'payment_mode',
        'reference_no',
        'agreement_date',
        'registration_date',
        'sale_number',
        'sale_date',
        'rate_per_sqft',
        'sale_amount',
        'gst_type',
        'gst_percentage',
        'gst_amount',
        'base_amount',
        'total_amount',
        'final_discount',
        'payment_plan',
        'emi_type',
        'emi_installment_count',
        'emi_frequency',
        'first_installment_date',
        'remaining_balance',
        'status',
        'notes',
        'cancellation_reason',
        'cancellation_fee',
        'additional_refund_amount',
        'refund_amount',
        'is_locked',
        'locked_by',
        'locked_at',
    ];

    protected $casts = [
        'rate_per_sqft'            => 'decimal:2',
        'sale_amount'              => 'decimal:2',
        'gst_percentage'           => 'decimal:2',
        'gst_amount'               => 'decimal:2',
        'base_amount'              => 'decimal:2',
        'total_amount'             => 'decimal:2',
        'final_discount'           => 'decimal:2',
        'remaining_balance'        => 'decimal:2',
        'cancellation_fee'         => 'decimal:2',
        'additional_refund_amount' => 'decimal:2',
        'refund_amount'            => 'decimal:2',
        'sale_date'         => 'date',
        'agreement_date'    => 'date',
        'registration_date' => 'date',
        'is_locked'         => 'boolean',
        'locked_at'         => 'datetime',
        'marketing_commission_rate'      => 'decimal:2',
        'marketing_commission_amount'    => 'decimal:2',
        'marketing_commission_locked'    => 'boolean',
        'marketing_commission_locked_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(Broker::class);
    }

    public function marketingEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'marketing_employee_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function saleUnits(): HasMany
    {
        return $this->hasMany(SaleUnit::class, 'sale_id');
    }

    public function extraWorks(): HasMany
    {
        return $this->hasMany(SaleExtraWork::class, 'sale_id');
    }

    public function getComputedSaleAmountAttribute(): float
    {
        return (float) $this->saleUnits->sum('base_amount');
    }

    public function getComputedGstAmountAttribute(): float
    {
        return (float) $this->saleUnits->sum('gst_amount');
    }

    public function getComputedTotalAmountAttribute(): float
    {
        return (float) $this->saleUnits->sum('line_total');
    }

    public function getComputedBrokerageAmountAttribute(): float
    {
        return (float) $this->saleUnits->sum('brokerage_amount');
    }

    /**
     * Overdue days count based on unpaid past-due installments (or due/agreement date for lump-sum sales).
     */
    public function getOverdueDaysAttribute(): int
    {
        if (strtolower((string) ($this->status ?? 'active')) !== 'active') {
            return 0;
        }

        if ((float) ($this->remaining_balance ?? 0) <= 0.01) {
            return 0;
        }

        $today = \Carbon\Carbon::now('Asia/Kolkata')->startOfDay();
        $installments = $this->relationLoaded('customerInstallments')
            ? $this->customerInstallments
            : $this->customerInstallments()->get();

        if ($installments->isNotEmpty()) {
            return (int) ($installments->max('overdue_days') ?? 0);
        }

        $dueRef = $this->first_installment_date ?? $this->agreement_date ?? $this->sale_date;
        if ($dueRef) {
            $refDueDate = \Carbon\Carbon::createFromFormat(
                'Y-m-d',
                \Carbon\Carbon::parse($dueRef)->format('Y-m-d'),
                'Asia/Kolkata'
            )->startOfDay();

            if ($today->gt($refDueDate)) {
                return (int) $refDueDate->diffInDays($today);
            }
        }

        return 0;
    }
    
    public function getTransferredEquityAttribute(): float
    {
        if ($this->status !== 'exchanged') {
            return 0.00;
        }
        $log = $this->statusLogs->first(fn($l) => $l->event_type === 'exchanged');
        if ($log && isset($log->snapshot_data['old_sale']['total_paid'])) {
            return (float)$log->snapshot_data['old_sale']['total_paid'];
        }
        return (float)($this->refund_amount ?? 0.00);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class, 'sale_id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(SaleStatusLog::class, 'sale_id')->latest();
    }

    public function emiSchedules(): HasMany
    {
        return $this->hasMany(EmiSchedule::class, 'sale_id')->orderBy('installment_no');
    }

    public function customerInstallments(): HasMany
    {
        return $this->hasMany(CustomerInstallment::class, 'sale_id')->orderBy('installment_no');
    }

    public function brokerage(): HasOne
    {
        return $this->hasOne(Brokerage::class, 'sale_id');
    }
}