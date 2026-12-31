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
            ->where('code', 'loans.reports')
            ->update([
                'name' => 'Loan Summary',
                'updated_at' => $now,
            ]);

        if (Schema::hasTable('permissions')) {
            foreach (['view', 'excel', 'pdf'] as $act) {
                $permName = "loans.reports.{$act}";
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

        DB::table('erp_sub_modules')
            ->where('code', 'loans.reports')
            ->update([
                'name' => 'Loan Outstanding Summary',
                'updated_at' => now(),
            ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
