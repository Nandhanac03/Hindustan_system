<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('erp_sub_modules')) {
            return;
        }

        $now = now();

        DB::table('erp_sub_modules')
            ->where('code', 'payroll.salary')
            ->update([
                'name' => 'Process Salary',
                'updated_at' => $now,
            ]);

        DB::table('erp_sub_modules')
            ->where('code', 'payroll.leave_quota')
            ->update([
                'name' => 'Monthly Leaves',
                'updated_at' => $now,
            ]);

        if (Schema::hasTable('permissions')) {
            foreach (['view', 'create', 'edit', 'delete', 'excel', 'pdf'] as $act) {
                $permName = "payroll.salary.{$act}";
                if (!DB::table('permissions')->where('name', $permName)->where('guard_name', 'web')->exists()) {
                    DB::table('permissions')->insert([
                        'name' => $permName,
                        'guard_name' => 'web',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            foreach (['view', 'create', 'edit', 'delete'] as $act) {
                $permName = "payroll.leave_quota.{$act}";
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

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (!Schema::hasTable('erp_sub_modules')) {
            return;
        }

        $now = now();

        DB::table('erp_sub_modules')
            ->where('code', 'payroll.salary')
            ->update([
                'name' => 'Salary',
                'updated_at' => $now,
            ]);

        DB::table('erp_sub_modules')
            ->where('code', 'payroll.leave_quota')
            ->update([
                'name' => 'Leave Quota',
                'updated_at' => $now,
            ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
