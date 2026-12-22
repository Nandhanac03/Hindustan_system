<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Cheque extends Model
{
    public const STATUS_PENDING   = 'PENDING';
    public const STATUS_PDC       = 'PDC';
    public const STATUS_BOUNCED   = 'BOUNCED';
    public const STATUS_CLEARED   = 'CLEARED';
    public const STATUS_REPLACED  = 'REPLACED';
    public const STATUS_CANCELLED = 'CANCELLED';

    public const REPLACEABLE_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PDC,
        self::STATUS_BOUNCED,
    ];

    protected $table = 'cheques';

    protected $fillable = [
        'receipt_id',
        'milestone_id',
        'sale_id',
        'customer_id',
        'project_id',
        'cheque_no',
        'bank_name',
        'company_bank_account_id',
        'cheque_date',
        'amount',
        'status',
        'replaced_by_cheque_id',
        'replaces_cheque_id',
        'replacement_date',
        'replacement_reason',
        'realized_at',
        'realized_by',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'cheque_date'      => 'date',
        'replacement_date' => 'date',
        'realized_at'      => 'datetime',
        'amount'           => 'decimal:2',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class, 'receipt_id');
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(CustomerInstallment::class, 'milestone_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function companyBankAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyBankAccount::class, 'company_bank_account_id');
    }

    public function replacedByCheque(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_cheque_id');
    }

    public function replacesCheque(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_cheque_id');
    }

    public function realizedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'realized_by');
    }

    public function isReplaceable(): bool
    {
        return in_array(strtoupper((string) $this->status), self::REPLACEABLE_STATUSES, true);
    }

    public function isCleared(): bool
    {
        return strtoupper((string) $this->status) === self::STATUS_CLEARED;
    }

    public function isReplaced(): bool
    {
        return strtoupper((string) $this->status) === self::STATUS_REPLACED;
    }

    /**
     * Resolve or create an initial Cheque record for an eligible Receipt.
     */
    public static function ensureForReceipt(Receipt $receipt, ?int $milestoneId = null): ?self
    {
        $existing = self::where('receipt_id', $receipt->id)
            ->orderByDesc('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $mode = strtolower(trim((string) ($receipt->payment_mode ?? '')));
        $rst = strtolower(trim((string) ($receipt->realization_status ?? 'pending')));
        $isDeferred = in_array($mode, ['cheque', 'dd', 'demand draft (dd)'], true);
        $isAwaiting = in_array($rst, ['pending', 'cheque_in_hand', 'deposited', 'in_clearing', 'bounced', 'cancelled'], true);

        if (!$isDeferred && !$isAwaiting && empty($receipt->cheque_date)) {
            return null;
        }

        $chqDate = $receipt->cheque_date
            ? $receipt->cheque_date->toDateString()
            : ($receipt->receipt_date ? $receipt->receipt_date->toDateString() : now()->toDateString());

        $status = match ($rst) {
            'realized'  => self::STATUS_CLEARED,
            'bounced'   => self::STATUS_BOUNCED,
            'cancelled' => self::STATUS_CANCELLED,
            default     => ($chqDate > now()->toDateString()) ? self::STATUS_PDC : self::STATUS_PENDING,
        };

        if ($milestoneId === null && $receipt->sale_id) {
            $milestoneId = CustomerInstallment::where('sale_id', $receipt->sale_id)
                ->orderByRaw("CASE WHEN status IN ('pending','partial','overdue') THEN 0 ELSE 1 END")
                ->orderBy('installment_no')
                ->value('id');
        }

        $bankName = $receipt->drawee_bank ?: ($receipt->bank?->bank_name ?: null);

        return self::create([
            'receipt_id'              => $receipt->id,
            'milestone_id'            => $milestoneId,
            'sale_id'                 => $receipt->sale_id,
            'customer_id'             => $receipt->customer_id,
            'project_id'              => $receipt->project_id,
            'cheque_no'               => !empty($receipt->reference_no) ? $receipt->reference_no : ('REC-' . $receipt->id),
            'bank_name'               => $bankName,
            'company_bank_account_id' => $receipt->company_bank_account_id,
            'cheque_date'             => $chqDate,
            'amount'                  => (float) $receipt->amount,
            'status'                  => $status,
            'realized_at'             => $receipt->realized_at,
            'realized_by'             => $receipt->realized_by,
            'remarks'                 => $receipt->remarks,
            'created_by'              => $receipt->created_by,
        ]);
    }

    /**
     * Return ordered replacement chain (oldest ancestor -> newest active cheque)
     * sharing the same receipt_id / replacement links.
     */
    public function getReplacementChain(): array
    {
        $cheques = self::with(['replacedByCheque', 'replacesCheque', 'milestone'])
            ->where('receipt_id', $this->receipt_id)
            ->orderBy('id')
            ->get();

        if ($cheques->isEmpty()) {
            return [];
        }

        return $cheques->map(function (self $c, int $idx) {
            return [
                'id'                      => $c->id,
                'step'                    => $idx + 1,
                'cheque_no'               => $c->cheque_no,
                'bank_name'               => $c->bank_name ?: '—',
                'cheque_date'             => $c->cheque_date?->format('Y-m-d'),
                'cheque_date_formatted'   => $c->cheque_date?->format('d M Y') ?? '—',
                'amount'                  => (float) $c->amount,
                'status'                  => strtoupper((string) $c->status),
                'milestone_id'            => $c->milestone_id,
                'milestone_label'         => $c->milestone?->label,
                'replaces_cheque_id'      => $c->replaces_cheque_id,
                'replaced_by_cheque_id'   => $c->replaced_by_cheque_id,
                'replacement_date'        => $c->replacement_date?->format('d M Y'),
                'replacement_reason'      => $c->replacement_reason,
                'realized_at'             => $c->realized_at?->format('d M Y, h:i A'),
                'is_current'              => $c->id === $this->id,
            ];
        })->values()->all();
    }

    /**
     * Return structured replacement logs for this cheque's receipt.
     */
    public function getReplacementLogs(): Collection
    {
        return ChequeReplacementLog::with('performedBy')
            ->where('receipt_id', $this->receipt_id)
            ->orderByDesc('id')
            ->get();
    }
}
