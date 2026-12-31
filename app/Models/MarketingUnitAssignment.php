<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingUnitAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'system_id',
        'project_id',
        'unit_id',
        'employee_id',
        'commission_type',
        'commission_rate',
        'remarks',
        'assigned_by',
    ];

    protected $casts = [
        'project_id' => 'integer',
        'unit_id' => 'integer',
        'employee_id' => 'integer',
        'commission_rate' => 'float',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function assignedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
