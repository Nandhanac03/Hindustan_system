<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('erp_modules') || !Schema::hasTable('erp_sub_modules')) {
            return;
        }

        $now = now();
        $maxOrder = (int) (DB::table('erp_modules')->max('order') ?? 19);

        $existingMod = DB::table('erp_modules')->where('code', 'lock_in_period')->first();
        if ($existingMod) {
            $moduleId = $existingMod->id;
            DB::table('erp_modules')->where('id', $moduleId)->update([
                'name'        => 'Lock In Period',
                'section'     => 'Administration',
                'icon'        => 'lock-closed',
                'description' => 'System-wide financial & transaction lock-in period with Super Admin unlock approval',
                'status'      => 'active',
                'updated_at'  => $now,
            ]);
        } else {
            $moduleId = DB::table('erp_modules')->insertGetId([
                'name'        => 'Lock In Period',
                'code'        => 'lock_in_period',
                'section'     => 'Administration',
                'icon'        => 'lock-closed',
                'description' => 'System-wide financial & transaction lock-in period with Super Admin unlock approval',
                'order'       => max($maxOrder + 1, 20),
                'status'      => 'active',
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        $actions = ['view', 'create', 'edit'];
        $existingSub = DB::table('erp_sub_modules')->where('code', 'lock-in-period.manage')->first();
        if ($existingSub) {
            DB::table('erp_sub_modules')->where('id', $existingSub->id)->update([
                'erp_module_id' => $moduleId,
                'name'          => 'Lock In Period',
                'route_name'    => 'admin.lock-in-period.*',
                'actions'       => json_encode($actions),
                'description'   => 'Configure financial lock-in periods and approve unlock requests (Super Admin controlled)',
                'order'         => 1,
                'status'        => 'active',
                'updated_at'    => $now,
            ]);
        } else {
            DB::table('erp_sub_modules')->insert([
                'erp_module_id' => $moduleId,
                'name'          => 'Lock In Period',
                'code'          => 'lock-in-period.manage',
                'route_name'    => 'admin.lock-in-period.*',
                'actions'       => json_encode($actions),
                'description'   => 'Configure financial lock-in periods and approve unlock requests (Super Admin controlled)',
                'order'         => 1,
                'status'        => 'active',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $createdPermissions = [];
            foreach ($actions as $action) {
                $permName = "lock-in-period.manage.{$action}";
                $createdPermissions[] = Permission::firstOrCreate([
                    'name'       => $permName,
                    'guard_name' => 'web',
                ]);
            }

            $superAdminRole = Role::where('name', 'Super Admin')->where('guard_name', 'web')->first();
            if ($superAdminRole) {
                $superAdminRole->givePermissionTo($createdPermissions);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('erp_sub_modules')) {
            $adminMod = DB::table('erp_modules')->where('code', 'admin_users_roles')->first();
            if ($adminMod) {
                DB::table('erp_sub_modules')
                    ->where('code', 'lock-in-period.manage')
                    ->update(['erp_module_id' => $adminMod->id, 'order' => 99]);
            }
        }

        if (Schema::hasTable('erp_modules')) {
            DB::table('erp_modules')->where('code', 'lock_in_period')->delete();
        }
    }
};
