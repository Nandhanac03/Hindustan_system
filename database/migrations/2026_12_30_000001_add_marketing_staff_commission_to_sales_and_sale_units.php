<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sales')) {
            Schema::table('sales', function (Blueprint $table) {
                if (!Schema::hasColumn('sales', 'marketing_employee_id')) {
                    $table->unsignedBigInteger('marketing_employee_id')->nullable()->after('broker_id');
                    $table->index('marketing_employee_id', 'sales_mkt_emp_idx');
                    $table->foreign('marketing_employee_id', 'sales_mkt_emp_fk')
                        ->references('id')->on('employees')->nullOnDelete();
                }
                if (!Schema::hasColumn('sales', 'marketing_commission_type')) {
                    $table->string('marketing_commission_type', 20)->nullable()->after('marketing_employee_id');
                }
                if (!Schema::hasColumn('sales', 'marketing_commission_rate')) {
                    $table->decimal('marketing_commission_rate', 12, 2)->nullable()->after('marketing_commission_type');
                }
                if (!Schema::hasColumn('sales', 'marketing_commission_amount')) {
                    $table->decimal('marketing_commission_amount', 14, 2)->default(0)->after('marketing_commission_rate');
                }
                if (!Schema::hasColumn('sales', 'marketing_commission_locked')) {
                    $table->boolean('marketing_commission_locked')->default(false)->after('marketing_commission_amount');
                }
                if (!Schema::hasColumn('sales', 'marketing_commission_locked_at')) {
                    $table->timestamp('marketing_commission_locked_at')->nullable()->after('marketing_commission_locked');
                }
            });
        }

        if (Schema::hasTable('sale_units')) {
            Schema::table('sale_units', function (Blueprint $table) {
                if (!Schema::hasColumn('sale_units', 'marketing_employee_id')) {
                    $table->unsignedBigInteger('marketing_employee_id')->nullable()->after('brokerage_amount');
                    $table->index('marketing_employee_id', 'su_mkt_emp_idx');
                    $table->foreign('marketing_employee_id', 'su_mkt_emp_fk')
                        ->references('id')->on('employees')->nullOnDelete();
                }
                if (!Schema::hasColumn('sale_units', 'marketing_commission_type')) {
                    $table->string('marketing_commission_type', 20)->nullable()->after('marketing_employee_id');
                }
                if (!Schema::hasColumn('sale_units', 'marketing_commission_rate')) {
                    $table->decimal('marketing_commission_rate', 12, 2)->nullable()->after('marketing_commission_type');
                }
                if (!Schema::hasColumn('sale_units', 'marketing_commission_amount')) {
                    $table->decimal('marketing_commission_amount', 14, 2)->default(0)->after('marketing_commission_rate');
                }
                if (!Schema::hasColumn('sale_units', 'marketing_commission_locked')) {
                    $table->boolean('marketing_commission_locked')->default(false)->after('marketing_commission_amount');
                }
                if (!Schema::hasColumn('sale_units', 'marketing_commission_locked_at')) {
                    $table->timestamp('marketing_commission_locked_at')->nullable()->after('marketing_commission_locked');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sale_units')) {
            Schema::table('sale_units', function (Blueprint $table) {
                if (Schema::hasColumn('sale_units', 'marketing_employee_id')) {
                    $table->dropForeign('su_mkt_emp_fk');
                    $table->dropIndex('su_mkt_emp_idx');
                }
                $cols = array_filter([
                    'marketing_employee_id',
                    'marketing_commission_type',
                    'marketing_commission_rate',
                    'marketing_commission_amount',
                    'marketing_commission_locked',
                    'marketing_commission_locked_at',
                ], fn ($col) => Schema::hasColumn('sale_units', $col));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('sales')) {
            Schema::table('sales', function (Blueprint $table) {
                if (Schema::hasColumn('sales', 'marketing_employee_id')) {
                    $table->dropForeign('sales_mkt_emp_fk');
                    $table->dropIndex('sales_mkt_emp_idx');
                }
                $cols = array_filter([
                    'marketing_employee_id',
                    'marketing_commission_type',
                    'marketing_commission_rate',
                    'marketing_commission_amount',
                    'marketing_commission_locked',
                    'marketing_commission_locked_at',
                ], fn ($col) => Schema::hasColumn('sales', $col));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
