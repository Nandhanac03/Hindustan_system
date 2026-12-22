<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Legacy alias preserved for backwards compatibility after renaming
 * office_rents to office_admin_expenses.
 */
class OfficeRent extends OfficeAdminExpense
{
    protected $table = 'office_admin_expenses';
}
