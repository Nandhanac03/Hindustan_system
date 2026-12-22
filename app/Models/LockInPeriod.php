<?php

declare(strict_types=1);

namespace App\Models;

use App\Exceptions\LockInPeriodException;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class LockInPeriod extends Model
{
    protected $table = 'lock_in_periods';

    protected $fillable = [
        'lock_type',
        'lock_from_date',
        'reason',
        'is_active',
        'locked_by',
        'locked_at',
        'unlocked_by',
        'unlocked_at',
        'unlock_reason',
    ];

    protected $casts = [
        'lock_from_date' => 'date',
        'is_active'      => 'boolean',
        'locked_at'      => 'datetime',
        'unlocked_at'    => 'datetime',
    ];

    /**
     * Allow programmatic tests (running in CLI) to opt into guard enforcement.
     */
    public static bool $enforceInConsole = false;

    protected static bool $bypassed = false;

    public function lockedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function unlockedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'unlocked_by');
    }

    public function unlockRequests(): HasMany
    {
        return $this->hasMany(LockInUnlockRequest::class, 'lock_in_period_id')->latest();
    }

    public static function currentActive(): ?self
    {
        try {
            if (!Schema::hasTable('lock_in_periods')) {
                return null;
            }

            return static::with(['lockedByUser', 'unlockedByUser'])
                ->where('is_active', true)
                ->latest('id')
                ->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function withoutEnforcement(callable $callback): mixed
    {
        $prev = static::$bypassed;
        static::$bypassed = true;
        try {
            return $callback();
        } finally {
            static::$bypassed = $prev;
        }
    }

    /**
     * Determine whether a transaction date falls inside the active Lock In Period.
     * Any date ON OR BEFORE lock_from_date (<= lock_from_date) is locked.
     */
    public function coversDate(mixed $date): bool
    {
        if (!$this->is_active || !$this->lock_from_date || $date === null || $date === '') {
            return false;
        }

        try {
            $txDate = Carbon::parse($date)->startOfDay();
            $lockDate = Carbon::parse($this->lock_from_date)->startOfDay();
            return $txDate->lte($lockDate);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Check whether a given date (or global structural lock) is blocked right now.
     */
    public static function isDateLocked(mixed $date = null, string $scope = 'financial'): bool
    {
        $activeLock = static::currentActive();
        if (!$activeLock) {
            return false;
        }

        if ($scope === 'all' && $activeLock->lock_type !== 'all') {
            return false;
        }

        if ($date === null || $date === '') {
            return $scope === 'all';
        }

        return $activeLock->coversDate($date);
    }

    /**
     * Guard controller / service actions explicitly before starting DB transactions.
     */
    public static function assertDateUnlocked(mixed $date, string $label = 'Transaction', string $scope = 'financial'): void
    {
        if (static::$bypassed) {
            return;
        }
        if (app()->runningInConsole() && !static::$enforceInConsole) {
            return;
        }

        $activeLock = static::currentActive();
        if (!$activeLock) {
            return;
        }

        if ($scope === 'all' && $activeLock->lock_type !== 'all') {
            return;
        }

        if ($date !== null && $date !== '' && $activeLock->coversDate($date)) {
            $lockDateFormatted = Carbon::parse($activeLock->lock_from_date)->format('d-m-Y');
            $txDateFormatted = Carbon::parse($date)->format('d-m-Y');
            $typeLabel = $activeLock->lock_type === 'all' ? 'All Transactions Lock' : 'Financial Lock';
            throw new LockInPeriodException(
                "Lock In Period Active ({$typeLabel} on or before {$lockDateFormatted}): Cannot modify {$label} dated {$txDateFormatted}. Super Admin approval is required to unlock.",
                $activeLock->lock_type,
                $lockDateFormatted,
                $txDateFormatted
            );
        }
    }

    /**
     * Expose lightweight active lock payload for Blade & Alpine views.
     */
    public static function jsConfig(): array
    {
        $activeLock = static::currentActive();
        if (!$activeLock || !$activeLock->lock_from_date) {
            return [
                'active'            => false,
                'lock_type'         => null,
                'lock_from_date'    => null,
                'lock_from_display' => null,
                'reason'            => null,
            ];
        }

        return [
            'active'            => true,
            'lock_type'         => $activeLock->lock_type,
            'lock_type_label'   => $activeLock->lock_type === 'all' ? 'All Transactions Lock' : 'Financial Lock',
            'lock_from_date'    => Carbon::parse($activeLock->lock_from_date)->format('Y-m-d'),
            'lock_from_display' => Carbon::parse($activeLock->lock_from_date)->format('d-m-Y'),
            'reason'            => $activeLock->reason ?? '',
        ];
    }

    /**
     * Global Eloquent saving/deleting guard called from AppServiceProvider.
     */
    public static function checkModelMutation(Model $model, string $eventName): void
    {
        if (static::$bypassed) {
            return;
        }
        if (app()->runningInConsole() && !static::$enforceInConsole) {
            return;
        }
        if ($model instanceof self || $model instanceof LockInUnlockRequest || $model instanceof ActivityLog) {
            return;
        }

        $activeLock = static::currentActive();
        if (!$activeLock) {
            return;
        }

        $modelClass = get_class($model);

        // Transactional & financial models guarded across both 'financial' and 'all' locks
        $transactionalMap = [
            Sale::class                 => ['Sale', fn($m, $orig) => $orig ? ($m->getOriginal('sale_date') ?? $m->getOriginal('agreement_date') ?? $m->getOriginal('created_at')) : ($m->sale_date ?? $m->agreement_date ?? $m->created_at)],
            Booking::class              => ['Booking', fn($m, $orig) => ($orig ? ($m->getOriginal('agreement_date') ?? $m->getOriginal('registration_date') ?? $m->getOriginal('created_at')) : ($m->agreement_date ?? $m->registration_date ?? $m->created_at))],
            JournalVoucher::class       => ['Journal Voucher', fn($m, $orig) => $orig ? $m->getOriginal('voucher_date') : $m->voucher_date],
            Voucher::class              => ['Voucher', fn($m, $orig) => $orig ? $m->getOriginal('date') : $m->date],
            Receipt::class              => ['Customer Receipt', fn($m, $orig) => $orig ? $m->getOriginal('receipt_date') : $m->receipt_date],
            ReceiptStore::class         => ['Customer Receipt Entry', fn($m, $orig) => ($orig ? ($m->getOriginal('receipt_date') ?? $m->getOriginal('created_at')) : ($m->receipt_date ?? $m->created_at))],
            Payment::class              => ['Payment', fn($m, $orig) => $orig ? $m->getOriginal('payment_date') : $m->payment_date],
            PartnerAllocation::class    => ['Partner Allocation', fn($m, $orig) => ($orig ? ($m->getOriginal('date') ?? $m->getOriginal('created_at')) : ($m->date ?? $m->created_at))],
            PartnerContribution::class  => ['Partner Contribution', fn($m, $orig) => $orig ? $m->getOriginal('contribution_date') : $m->contribution_date],
            PettyCashTransaction::class => ['Petty Cash Transaction', fn($m, $orig) => $orig ? $m->getOriginal('transaction_date') : $m->transaction_date],
            SiteExpense::class          => ['Site Expense', fn($m, $orig) => $orig ? $m->getOriginal('voucher_date') : $m->voucher_date],
            SiteExpensePayment::class   => ['Site Expense Payment', fn($m, $orig) => $orig ? $m->getOriginal('payment_date') : $m->payment_date],
            RaBill::class               => ['RA Bill', fn($m, $orig) => ($orig ? ($m->getOriginal('verified_date') ?? $m->getOriginal('submit_date')) : ($m->verified_date ?? $m->submit_date))],
            RaBillPayment::class        => ['RA Bill Payment', fn($m, $orig) => $orig ? $m->getOriginal('payment_date') : $m->payment_date],
            OfficeAdminExpense::class => ['Office & Admin Expense', fn($m, $orig) => ($orig ? ($m->getOriginal('payment_date') ?? $m->getOriginal('voucher_date')) : ($m->payment_date ?? $m->voucher_date))],
            Loan::class                 => ['Bank Loan', fn($m, $orig) => ($orig ? ($m->getOriginal('start_date') ?? $m->getOriginal('created_at')) : ($m->start_date ?? $m->created_at))],
            LoanDisbursal::class        => ['Loan Disbursal', fn($m, $orig) => $orig ? $m->getOriginal('disbursal_date') : $m->disbursal_date],
            LoanPrepayment::class       => ['Loan Prepayment', fn($m, $orig) => ($orig ? ($m->getOriginal('prepayment_date') ?? $m->getOriginal('created_at')) : ($m->prepayment_date ?? $m->created_at))],
            LoanInterestLog::class      => ['Loan Interest Log', fn($m, $orig) => $orig ? $m->getOriginal('created_at') : ($m->created_at ?? now())],
            LedgerEntry::class          => ['Ledger Entry', fn($m, $orig) => ($orig ? ($m->getOriginal('date') ?? $m->getOriginal('created_at')) : ($m->date ?? $m->created_at))],
            PayrollSalary::class        => ['Payroll Salary', fn($m, $orig) => ($orig ? ($m->getOriginal('payment_date') ?? $m->getOriginal('created_at')) : ($m->payment_date ?? $m->created_at))],
        ];

        $label = null;
        $datesToCheck = [];

        if (isset($transactionalMap[$modelClass])) {
            [$label, $resolver] = $transactionalMap[$modelClass];
            $datesToCheck[] = $resolver($model, false);
            if ($model->exists) {
                $datesToCheck[] = $resolver($model, true);
            }
        } elseif ($model instanceof JournalEntry) {
            $label = 'Journal Entry';
            $jv = $model->voucher_id ? JournalVoucher::find($model->voucher_id) : null;
            if ($jv) {
                $datesToCheck[] = $jv->voucher_date;
            }
        } elseif ($model instanceof VoucherLine) {
            $label = 'Voucher Line';
            $v = $model->voucher_id ? Voucher::find($model->voucher_id) : null;
            if ($v) {
                $datesToCheck[] = $v->date;
            }
        } elseif ($model instanceof SaleUnit || $model instanceof SaleExtraWork) {
            $label = $model instanceof SaleUnit ? 'Sale Unit' : 'Sale Extra Work';
            $sale = $model->sale_id ? Sale::find($model->sale_id) : null;
            if ($sale) {
                $datesToCheck[] = $sale->sale_date ?? $sale->agreement_date ?? $sale->created_at;
            }
        } elseif ($model instanceof SaleStatusLog && str_contains($eventName, 'deleting')) {
            $label = 'Sale Status Log';
            $sale = $model->sale_id ? Sale::find($model->sale_id) : null;
            if ($sale) {
                $datesToCheck[] = $sale->sale_date ?? $sale->agreement_date ?? $sale->created_at;
            }
        } elseif ($model instanceof ReceiptRealizationLog) {
            $label = 'Cheque Realization Log';
            $rec = $model->receipt_id ? Receipt::find($model->receipt_id) : null;
            if ($rec) {
                $datesToCheck[] = $rec->receipt_date;
            }
        } elseif ($model instanceof Brokerage) {
            $label = 'Brokerage Entry';
            $sale = $model->sale_id ? Sale::find($model->sale_id) : null;
            $datesToCheck[] = $sale ? ($sale->sale_date ?? $sale->created_at) : ($model->created_at ?? now());
        } elseif ($model instanceof CommissionEntry) {
            $label = 'Commission Entry';
            $datesToCheck[] = $model->triggered_at ?? $model->created_at ?? now();
        } elseif ($model instanceof EmiSchedule) {
            $paidChanged = $model->isDirty('status') || $model->isDirty('paid_date') || $model->isDirty('amount_paid') || str_contains($eventName, 'deleting');
            if ($paidChanged) {
                $label = 'EMI Collection';
                $datesToCheck[] = $model->paid_date ?? $model->due_date;
                if ($model->exists) {
                    $datesToCheck[] = $model->getOriginal('paid_date') ?? $model->getOriginal('due_date');
                }
            }
        } elseif ($model instanceof CustomerInstallment) {
            $changed = $model->isDirty('amount') || $model->isDirty('due_date') || str_contains($eventName, 'deleting');
            if ($changed) {
                $label = 'Customer Installment';
                $sale = $model->sale_id ? Sale::find($model->sale_id) : null;
                if ($sale) {
                    $datesToCheck[] = $sale->sale_date ?? $sale->agreement_date;
                }
            }
        } elseif ($activeLock->lock_type === 'all') {
            $structuralLock = match (true) {
                $model instanceof ChartOfAccount    => 'Chart of Accounts',
                $model instanceof AccountingSetting => 'Opening Balance / Accounting Settings',
                $model instanceof PartnerShare      => 'Partner Share Allocation',
                $model instanceof UnitRateLog       => 'Unit Rate Revision',
                $model instanceof CompanyBankAccount && (
                    !$model->exists ||
                    str_contains($eventName, 'deleting') ||
                    $model->isDirty('opening_balance') ||
                    $model->isDirty('status') ||
                    $model->isDirty('account_number')
                ) => 'Company Bank Account Master',
                default => null,
            };

            if ($structuralLock !== null) {
                $lockDateFormatted = Carbon::parse($activeLock->lock_from_date)->format('d-m-Y');
                throw new LockInPeriodException(
                    "Lock In Period Active (All Transactions Lock up to {$lockDateFormatted}): {$structuralLock} changes are restricted until unlocked with Super Admin approval.",
                    $activeLock->lock_type,
                    $lockDateFormatted
                );
            }
        }

        if ($label === null) {
            return;
        }

        foreach ($datesToCheck as $candidateDate) {
            if ($activeLock->coversDate($candidateDate)) {
                $lockDateFormatted = Carbon::parse($activeLock->lock_from_date)->format('d-m-Y');
                $txDateFormatted = Carbon::parse($candidateDate)->format('d-m-Y');
                $typeLabel = $activeLock->lock_type === 'all' ? 'All Transactions Lock' : 'Financial Lock';
                throw new LockInPeriodException(
                    "Lock In Period Active ({$typeLabel} on or before {$lockDateFormatted}): Cannot modify {$label} dated {$txDateFormatted}. Super Admin approval is required to unlock.",
                    $activeLock->lock_type,
                    $lockDateFormatted,
                    $txDateFormatted
                );
            }
        }
    }
}
