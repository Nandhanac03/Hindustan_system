<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LockInUnlockRequest extends Model
{
    protected $table = 'lock_in_unlock_requests';

    protected $fillable = [
        'lock_in_period_id',
        'requested_by',
        'request_reason',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_remarks',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function lockInPeriod(): BelongsTo
    {
        return $this->belongsTo(LockInPeriod::class, 'lock_in_period_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
