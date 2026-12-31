<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('marketing_unit_assignments')) {
            Schema::create('marketing_unit_assignments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('system_id')->nullable();
                $table->unsignedBigInteger('project_id');
                $table->unsignedBigInteger('unit_id');
                $table->unsignedBigInteger('employee_id');
                $table->string('commission_type', 20)->default('percentage'); // percentage | fixed
                $table->decimal('commission_rate', 12, 2)->default(0);
                $table->string('remarks', 500)->nullable();
                $table->unsignedBigInteger('assigned_by')->nullable();
                $table->timestamps();

                $table->unique(['unit_id', 'employee_id'], 'mua_unit_emp_uq');
                $table->index(['project_id', 'employee_id'], 'mua_proj_emp_idx');

                $table->foreign('project_id', 'mua_project_fk')
                    ->references('id')->on('projects')->cascadeOnDelete();
                $table->foreign('unit_id', 'mua_unit_fk')
                    ->references('id')->on('hindustan_units')->cascadeOnDelete();
                $table->foreign('employee_id', 'mua_employee_fk')
                    ->references('id')->on('employees')->cascadeOnDelete();
            });
        }

        $now = now();
        $module = DB::table('erp_modules')->where('code', 'employees')->first();
        if (!$module) {
            $moduleId = DB::table('erp_modules')->insertGetId([
                'name' => 'Employees',
                'code' => 'employees',
                'section' => 'Human Capital',
                'icon' => 'users',
                'description' => 'Employee master and marketing unit assignments',
                'order' => 17,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $moduleId = $module->id;
        }

        $actions = ['view', 'create', 'edit', 'delete'];
        $existingSub = DB::table('erp_sub_modules')->where('code', 'employees.unit_assignments')->first();
        if ($existingSub) {
            DB::table('erp_sub_modules')
                ->where('id', $existingSub->id)
                ->update([
                    'erp_module_id' => $moduleId,
                    'name' => 'Unit Assignment',
                    'route_name' => 'marketing-unit-assignments.index',
                    'actions' => json_encode($actions),
                    'description' => 'Assign available project units to internal marketing employees with commission rules',
                    'order' => 2,
                    'status' => 'active',
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('erp_sub_modules')->insert([
                'erp_module_id' => $moduleId,
                'name' => 'Unit Assignment',
                'code' => 'employees.unit_assignments',
                'route_name' => 'marketing-unit-assignments.index',
                'actions' => json_encode($actions),
                'description' => 'Assign available project units to internal marketing employees with commission rules',
                'order' => 2,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($actions as $action) {
            $permName = "employees.unit_assignments.{$action}";
            if (!DB::table('permissions')->where('name', $permName)->where('guard_name', 'web')->exists()) {
                DB::table('permissions')->insert([
                    'name' => $permName,
                    'guard_name' => 'web',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('erp_sub_modules')->where('code', 'employees.unit_assignments')->delete();

        foreach (['view', 'create', 'edit', 'delete'] as $action) {
            DB::table('permissions')
                ->where('name', "employees.unit_assignments.{$action}")
                ->where('guard_name', 'web')
                ->delete();
        }

        Schema::dropIfExists('marketing_unit_assignments');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
