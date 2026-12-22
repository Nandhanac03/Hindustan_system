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
        if (!Schema::hasTable('office_locations')) {
            Schema::create('office_locations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id')->nullable();
                $table->string('location_name', 150);
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->index('project_id', 'ol_project_idx');
                $table->index('status', 'ol_status_idx');
                $table->foreign('project_id', 'ol_project_fk')
                    ->references('id')
                    ->on('projects')
                    ->nullOnDelete();
            });
        }

        $now = now();

        // Seed existing office_location values from office_admin_expenses so existing entries appear in master
        if (Schema::hasTable('office_admin_expenses')) {
            $existingLocations = DB::table('office_admin_expenses')
                ->whereNotNull('office_location')
                ->where('office_location', '!=', '')
                ->distinct()
                ->pluck('office_location');

            foreach ($existingLocations as $locName) {
                $trimmed = trim((string) $locName);
                if ($trimmed !== '' && !DB::table('office_locations')->where('location_name', $trimmed)->exists()) {
                    DB::table('office_locations')->insert([
                        'project_id' => null,
                        'location_name' => $trimmed,
                        'status' => 'active',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // Register Office Location sub-module under Office & Admin Expenses
        $module = DB::table('erp_modules')->where('code', 'office_admin_expenses')->first();
        if (!$module) {
            $moduleId = DB::table('erp_modules')->insertGetId([
                'name' => 'Office & Admin Expenses',
                'code' => 'office_admin_expenses',
                'section' => 'Finance & Analytics',
                'icon' => 'building-office-2',
                'description' => 'Office & admin expense booking and bank disbursement',
                'order' => 19,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $moduleId = $module->id;
        }

        DB::table('erp_sub_modules')
            ->where('code', 'office_admin_expenses.categories')
            ->update(['order' => 1, 'updated_at' => $now]);

        DB::table('erp_sub_modules')
            ->where('code', 'office_admin_expenses.manage')
            ->update(['order' => 3, 'updated_at' => $now]);

        $actions = ['view', 'create', 'edit', 'delete'];
        $existingSub = DB::table('erp_sub_modules')->where('code', 'office_admin_expenses.locations')->first();
        if ($existingSub) {
            DB::table('erp_sub_modules')
                ->where('id', $existingSub->id)
                ->update([
                    'erp_module_id' => $moduleId,
                    'name' => 'Office Location',
                    'route_name' => 'office-locations.index',
                    'actions' => json_encode($actions),
                    'description' => 'Manage office locations and project associations',
                    'order' => 2,
                    'status' => 'active',
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('erp_sub_modules')->insert([
                'erp_module_id' => $moduleId,
                'name' => 'Office Location',
                'code' => 'office_admin_expenses.locations',
                'route_name' => 'office-locations.index',
                'actions' => json_encode($actions),
                'description' => 'Manage office locations and project associations',
                'order' => 2,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($actions as $action) {
            $permName = "office_admin_expenses.locations.{$action}";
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
        $now = now();

        DB::table('erp_sub_modules')->where('code', 'office_admin_expenses.locations')->delete();
        DB::table('erp_sub_modules')->where('code', 'office_admin_expenses.manage')->update([
            'order' => 2,
            'updated_at' => $now,
        ]);

        foreach (['view', 'create', 'edit', 'delete'] as $action) {
            DB::table('permissions')
                ->where('name', "office_admin_expenses.locations.{$action}")
                ->where('guard_name', 'web')
                ->delete();
        }

        Schema::dropIfExists('office_locations');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
