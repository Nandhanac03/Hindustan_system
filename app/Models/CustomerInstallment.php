<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class CustomerInstallment extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'installment_no',
        'label',
        'due_date',
        'amount',
        'paid_amount',
        'status',
        'schedule_type',
        'rescheduled_from_id',
    ];

    protected $casts = [
        'due_date' => 'date',
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function rescheduledFrom()
    {
        return $this->belongsTo(CustomerInstallment::class, 'rescheduled_from_id');
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status !== 'paid' && $this->due_date && $this->due_date->isPast();
    }

    public function getOverdueDaysAttribute(): int
    {
        $instAmount = (float) ($this->amount ?? 0);
        $instPaid = (float) ($this->paid_amount ?? 0);
        $isPaid = strtolower((string) ($this->status ?? '')) === 'paid'
            || round($instAmount - $instPaid, 2) <= 0.01;

        if ($isPaid || !$this->due_date) {
            return 0;
        }

        $today = Carbon::now('Asia/Kolkata')->startOfDay();
        $dueDate = Carbon::createFromFormat(
            'Y-m-d',
            Carbon::parse($this->due_date)->format('Y-m-d'),
            'Asia/Kolkata'
        )->startOfDay();

        return $today->gt($dueDate) ? (int) $dueDate->diffInDays($today) : 0;
    }

    public static function allocatePaymentStatusForSale($saleId)
    {
        $sale = \App\Models\Sale::find($saleId);
        if (!$sale) {
            return;
        }

        $totalPaid = round((float)\App\Models\Receipt::where('sale_id', $saleId)
            ->where(function ($q) {
                $q->whereNull('realization_status')
                  ->orWhereNotIn('realization_status', ['bounced', 'cancelled']);
            })
            ->sum('amount'), 2);
        $allocatedPayment = $totalPaid;
        
        $installments = self::where('sale_id', $saleId)
            ->orderBy('installment_no')
            ->get();

        $totalScheduled = $installments->isNotEmpty()
            ? round((float)$installments->sum('amount'), 2)
            : round((float)$sale->total_amount, 2);
        $effectiveTotal = max((float)$sale->total_amount, $totalScheduled);
        $sale->update([
            'remaining_balance' => max(0.0, round($effectiveTotal - $totalPaid, 2)),
        ]);

        foreach ($installments as $inst) {
            $instAmount = round((float)$inst->amount, 2);
            if (round($allocatedPayment - $instAmount, 2) >= -0.01) {
                $inst->update([
                    'paid_amount' => $instAmount,
                    'status' => 'paid'
                ]);
                $allocatedPayment = max(0, round($allocatedPayment - $instAmount, 2));
            } elseif (round($allocatedPayment, 2) > 0.01) {
                $inst->update([
                    'paid_amount' => $allocatedPayment,
                    'status' => 'partial'
                ]);
                $allocatedPayment = 0;
            } else {
                $status = ($inst->due_date && $inst->due_date->isPast()) ? 'overdue' : 'pending';
                $inst->update([
                    'paid_amount' => 0,
                    'status' => $status
                ]);
            }
        }
    }

    public function collectionReminders()
    {
        return $this->hasMany(CollectionReminder::class, 'installment_id');
    }
}
