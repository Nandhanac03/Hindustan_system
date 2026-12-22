<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChequeReplacementLog extends Model
{
    protected $table = 'cheque_replacement_logs';

    protected $fillable = [
        'receipt_id',
        'milestone_id',
        'old_cheque_id',
        'new_cheque_id',
        'old_cheque_no',
        'old_bank_name',
        'old_cheque_date',
        'old_status',
        'new_cheque_no',
        'new_bank_name',
        'new_cheque_date',
        'new_status',
        'replacement_date',
        'reason',
        'performed_by',
    ];

    protected $casts = [
        'old_cheque_date'  => 'date',
        'new_cheque_date'  => 'date',
        'replacement_date' => 'date',
    ];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class, 'receipt_id');
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(CustomerInstallment::class, 'milestone_id');
    }

    public function oldCheque(): BelongsTo
    {
        return $this->belongsTo(Cheque::class, 'old_cheque_id');
    }

    public function newCheque(): BelongsTo
    {
        return $this->belongsTo(Cheque::class, 'new_cheque_id');
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
