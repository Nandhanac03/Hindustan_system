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

        $acctMod = DB::table('erp_modules')->where('code', 'accounting_reports')->first();
        if (!$acctMod) {
            $maxOrder = (int) (DB::table('erp_modules')->max('order') ?? 12);
            $acctModId = DB::table('erp_modules')->insertGetId([
                'name' => 'Accounting Reports',
                'code' => 'accounting_reports',
                'section' => 'Finance & Analytics',
                'icon' => 'chart-bar',
                'order' => $maxOrder + 1,
                'status' => 'active',
                'description' => 'Accounting masters, financial statements, GST report, and commission report',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $acctModId = $acctMod->id;
        }

        $actions = ['view', 'excel', 'pdf'];
        $existingSub = DB::table('erp_sub_modules')->where('code', 'reports.commission')->first();
        if ($existingSub) {
            DB::table('erp_sub_modules')
                ->where('id', $existingSub->id)
                ->update([
                    'erp_module_id' => $acctModId,
                    'name' => 'Commission Report',
                    'route_name' => 'staff-commission-report.index',
                    'actions' => json_encode($actions),
                    'description' => 'Staff-wise unit assignment, realized commission earned, payroll payouts, and pending commission balance report',
                    'order' => 7,
                    'status' => 'active',
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('erp_sub_modules')->insert([
                'erp_module_id' => $acctModId,
                'name' => 'Commission Report',
                'code' => 'reports.commission',
                'route_name' => 'staff-commission-report.index',
                'actions' => json_encode($actions),
                'description' => 'Staff-wise unit assignment, realized commission earned, payroll payouts, and pending commission balance report',
                'order' => 7,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (Schema::hasTable('permissions')) {
            $permIds = [];
            foreach ($actions as $act) {
                $permName = "reports.commission.{$act}";
                $perm = DB::table('permissions')
                    ->where('name', $permName)
                    ->where('guard_name', 'web')
                    ->first();
                if ($perm) {
                    $permIds[] = $perm->id;
                } else {
                    $permIds[] = DB::table('permissions')->insertGetId([
                        'name' => $permName,
                        'guard_name' => 'web',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            if (Schema::hasTable('role_has_permissions')) {
                $legacyPermIds = DB::table('permissions')
                    ->whereIn('name', ['employees.unit_assignments.view', 'payroll.salary_report.view'])
                    ->pluck('id');

                if ($legacyPermIds->isNotEmpty()) {
                    $roleIds = DB::table('role_has_permissions')
                        ->whereIn('permission_id', $legacyPermIds)
                        ->distinct()
                        ->pluck('role_id');

                    foreach ($roleIds as $roleId) {
                        foreach ($permIds as $pid) {
                            $exists = DB::table('role_has_permissions')
                                ->where('role_id', $roleId)
                                ->where('permission_id', $pid)
                                ->exists();
                            if (!$exists) {
                                DB::table('role_has_permissions')->insert([
                                    'role_id' => $roleId,
                                    'permission_id' => $pid,
                                ]);
                            }
                        }
                    }
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (Schema::hasTable('erp_sub_modules')) {
            DB::table('erp_sub_modules')->where('code', 'reports.commission')->delete();
        }
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')
                ->whereIn('name', ['reports.commission.view', 'reports.commission.excel', 'reports.commission.pdf'])
                ->delete();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
