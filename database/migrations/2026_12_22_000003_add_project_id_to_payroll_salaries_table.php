<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payroll_salaries') && !Schema::hasColumn('payroll_salaries', 'project_id')) {
            Schema::table('payroll_salaries', function (Blueprint $table) {
                $table->unsignedBigInteger('project_id')->nullable()->after('system_id');
                $table->index('project_id', 'ps_project_idx');
                $table->foreign('project_id', 'ps_project_fk')
                    ->references('id')
                    ->on('projects')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payroll_salaries') && Schema::hasColumn('payroll_salaries', 'project_id')) {
            Schema::table('payroll_salaries', function (Blueprint $table) {
                $table->dropForeign('ps_project_fk');
                $table->dropIndex('ps_project_idx');
                $table->dropColumn('project_id');
            });
        }
    }
};
