<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('erp_modules') || !Schema::hasTable('erp_sub_modules')) {
            return;
        }

        $now = now();

        // Ensure Payroll module exists in erp_modules
        $payrollMod = DB::table('erp_modules')->where('code', 'payroll')->first();
        if (!$payrollMod) {
            $maxOrder = (int) (DB::table('erp_modules')->max('order') ?? 17);
            $payrollModId = DB::table('erp_modules')->insertGetId([
                'name' => 'Payroll',
                'code' => 'payroll',
                'section' => 'Human Capital',
                'icon' => 'banknotes',
                'order' => $maxOrder + 1,
                'status' => 'active',
                'description' => 'Employees, financial periods, leave quotas, salary heads, monthly salary processing, and salary reports',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $payrollModId = $payrollMod->id;
            DB::table('erp_modules')->where('id', $payrollModId)->update([
                'section' => 'Human Capital',
                'status' => 'active',
                'updated_at' => $now,
            ]);
        }

        // Shift existing Payroll sub-modules down so Employees sits as #1
        $payrollOrderMap = [
            'payroll.financial_period' => 2,
            'payroll.leave_quota' => 3,
            'payroll.salary_head' => 4,
            'payroll.salary' => 5,
            'payroll.salary_report' => 6,
            'payroll.components' => 7,
        ];
        foreach ($payrollOrderMap as $code => $order) {
            DB::table('erp_sub_modules')
                ->where('code', $code)
                ->update(['order' => $order, 'updated_at' => $now]);
        }

        // Move Employees sub-module (employees.manage) under Payroll module
        $empActions = ['view', 'create', 'edit', 'delete', 'excel', 'pdf'];
        $empSub = DB::table('erp_sub_modules')->where('code', 'employees.manage')->first();
        if ($empSub) {
            DB::table('erp_sub_modules')
                ->where('id', $empSub->id)
                ->update([
                    'erp_module_id' => $payrollModId,
                    'name' => 'Employees',
                    'route_name' => 'employees.index',
                    'actions' => json_encode($empActions),
                    'order' => 1,
                    'status' => 'active',
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('erp_sub_modules')->insert([
                'erp_module_id' => $payrollModId,
                'name' => 'Employees',
                'code' => 'employees.manage',
                'route_name' => 'employees.index',
                'actions' => json_encode($empActions),
                'description' => 'Employee directory, HR profiles, attendance, salary, payroll, documents, and assets',
                'order' => 1,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Ensure all employees.manage permissions exist in permissions table
        if (Schema::hasTable('permissions')) {
            foreach ($empActions as $act) {
                $permName = "employees.manage.{$act}";
                if (!DB::table('permissions')->where('name', $permName)->where('guard_name', 'web')->exists()) {
                    DB::table('permissions')->insert([
                        'name' => $permName,
                        'guard_name' => 'web',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // Keep Unit Assignment ordered #1 under employees module if present
        DB::table('erp_sub_modules')
            ->where('code', 'employees.unit_assignments')
            ->update(['order' => 1, 'updated_at' => $now]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (!Schema::hasTable('erp_modules') || !Schema::hasTable('erp_sub_modules')) {
            return;
        }

        $now = now();
        $empMod = DB::table('erp_modules')->where('code', 'employees')->first();
        if ($empMod) {
            DB::table('erp_sub_modules')
                ->where('code', 'employees.manage')
                ->update([
                    'erp_module_id' => $empMod->id,
                    'order' => 1,
                    'updated_at' => $now,
                ]);
            DB::table('erp_sub_modules')
                ->where('code', 'employees.unit_assignments')
                ->update(['order' => 2, 'updated_at' => $now]);
        }

        $origOrders = [
            'payroll.financial_period' => 1,
            'payroll.leave_quota' => 2,
            'payroll.salary_head' => 3,
            'payroll.salary' => 4,
            'payroll.salary_report' => 5,
            'payroll.components' => 6,
        ];
        foreach ($origOrders as $code => $order) {
            DB::table('erp_sub_modules')
                ->where('code', $code)
                ->update(['order' => $order, 'updated_at' => $now]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
