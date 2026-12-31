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

        $projectsMod = DB::table('erp_modules')->where('code', 'projects_config')->first();
        if (!$projectsMod) {
            $maxOrder = (int) (DB::table('erp_modules')->max('order') ?? 1);
            $projectsModId = DB::table('erp_modules')->insertGetId([
                'name' => 'Projects & Configuration',
                'code' => 'projects_config',
                'section' => 'Projects & Configuration',
                'icon' => 'building-office',
                'order' => $maxOrder + 1,
                'status' => 'active',
                'description' => 'Projects, units, partners, and marketing unit assignments',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $projectsModId = $projectsMod->id;
        }

        $actions = ['view', 'create', 'edit', 'delete'];
        $unitAssignSub = DB::table('erp_sub_modules')->where('code', 'employees.unit_assignments')->first();
        if ($unitAssignSub) {
            DB::table('erp_sub_modules')
                ->where('id', $unitAssignSub->id)
                ->update([
                    'erp_module_id' => $projectsModId,
                    'name' => 'Unit Assignment',
                    'route_name' => 'marketing-unit-assignments.index',
                    'actions' => json_encode($actions),
                    'order' => 4,
                    'status' => 'active',
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('erp_sub_modules')->insert([
                'erp_module_id' => $projectsModId,
                'name' => 'Unit Assignment',
                'code' => 'employees.unit_assignments',
                'route_name' => 'marketing-unit-assignments.index',
                'actions' => json_encode($actions),
                'description' => 'Assign available project units to internal marketing employees with commission rules',
                'order' => 4,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // If employees module now has no remaining sub-modules, mark it inactive so empty module card is hidden in permissions
        $empMod = DB::table('erp_modules')->where('code', 'employees')->first();
        if ($empMod) {
            $remainingCount = DB::table('erp_sub_modules')->where('erp_module_id', $empMod->id)->count();
            if ($remainingCount === 0) {
                DB::table('erp_modules')
                    ->where('id', $empMod->id)
                    ->update(['status' => 'inactive', 'updated_at' => $now]);
            }
        }

        if (Schema::hasTable('permissions')) {
            foreach ($actions as $act) {
                $permName = "employees.unit_assignments.{$act}";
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
        if (!Schema::hasTable('erp_modules') || !Schema::hasTable('erp_sub_modules')) {
            return;
        }

        $now = now();
        $empMod = DB::table('erp_modules')->where('code', 'employees')->first();
        if ($empMod) {
            DB::table('erp_modules')
                ->where('id', $empMod->id)
                ->update(['status' => 'active', 'updated_at' => $now]);

            DB::table('erp_sub_modules')
                ->where('code', 'employees.unit_assignments')
                ->update([
                    'erp_module_id' => $empMod->id,
                    'order' => 1,
                    'updated_at' => $now,
                ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
