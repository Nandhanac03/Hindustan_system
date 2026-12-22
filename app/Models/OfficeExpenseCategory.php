<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficeExpenseCategory extends Model
{
    use HasFactory;

    protected $table = 'office_expense_categories';

    protected $fillable = [
        'category_code',
        'category_name',
        'chart_of_account_id',
        'description',
        'status',
    ];

    /**
     * Parent Chart of Account (COA) mapped to this category.
     */
    public function chartOfAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'chart_of_account_id');
    }
}
