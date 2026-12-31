<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payroll_salaries')) {
            Schema::table('payroll_salaries', function (Blueprint $table) {
                if (!Schema::hasColumn('payroll_salaries', 'include_sales_commission')) {
                    $table->boolean('include_sales_commission')->default(false)->after('overtime_pay');
                }
                if (!Schema::hasColumn('payroll_salaries', 'sales_commission')) {
                    $table->decimal('sales_commission', 12, 2)->default(0)->after('include_sales_commission');
                }
            });
        }

        if (!Schema::hasTable('payroll_salary_commissions')) {
            Schema::create('payroll_salary_commissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('payroll_salary_id');
                $table->unsignedBigInteger('sale_id');
                $table->unsignedBigInteger('sale_unit_id');
                $table->unsignedBigInteger('unit_id');
                $table->unsignedBigInteger('employee_id');
                $table->decimal('realized_amount', 14, 2)->default(0);
                $table->string('commission_type', 20)->default('percentage');
                $table->decimal('commission_rate', 12, 2)->default(0);
                $table->decimal('eligible_amount', 14, 2)->default(0);
                $table->decimal('previously_paid_amount', 14, 2)->default(0);
                $table->decimal('payout_percentage', 6, 2)->default(100);
                $table->decimal('paid_amount', 14, 2)->default(0);
                $table->decimal('balance_after', 14, 2)->default(0);
                $table->string('status', 30)->default('included'); // included | paid
                $table->timestamps();

                $table->index(['employee_id', 'sale_unit_id'], 'psc_emp_su_idx');
                $table->index('payroll_salary_id', 'psc_salary_idx');

                $table->foreign('payroll_salary_id', 'psc_salary_fk')
                    ->references('id')->on('payroll_salaries')->cascadeOnDelete();
                $table->foreign('sale_id', 'psc_sale_fk')
                    ->references('id')->on('sales')->cascadeOnDelete();
                $table->foreign('sale_unit_id', 'psc_su_fk')
                    ->references('id')->on('sale_units')->cascadeOnDelete();
                $table->foreign('unit_id', 'psc_unit_fk')
                    ->references('id')->on('hindustan_units')->cascadeOnDelete();
                $table->foreign('employee_id', 'psc_emp_fk')
                    ->references('id')->on('employees')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_salary_commissions');

        if (Schema::hasTable('payroll_salaries')) {
            Schema::table('payroll_salaries', function (Blueprint $table) {
                $cols = array_filter([
                    'include_sales_commission',
                    'sales_commission',
                ], fn ($col) => Schema::hasColumn('payroll_salaries', $col));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
