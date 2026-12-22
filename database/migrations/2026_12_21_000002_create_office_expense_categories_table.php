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
        if (!Schema::hasTable('office_expense_categories')) {
            Schema::create('office_expense_categories', function (Blueprint $table) {
                $table->id();
                $table->string('category_code', 50)->nullable();
                $table->string('category_name', 255);
                $table->unsignedBigInteger('chart_of_account_id')->nullable();
                $table->text('description')->nullable();
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->index('status', 'oec_status_idx');
                $table->index('chart_of_account_id', 'oec_coa_idx');
                $table->foreign('chart_of_account_id', 'oec_coa_fk')
                    ->references('id')
                    ->on('chart_of_accounts')
                    ->nullOnDelete();
            });
        }

        $now = now();

        // Ensure parent ERP Module exists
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

        // Order Office Expense Category first (1) and Office & Admin Expenses second (2)
        DB::table('erp_sub_modules')
            ->where('code', 'office_admin_expenses.manage')
            ->update([
                'order' => 2,
                'updated_at' => $now,
            ]);

        $actions = ['view', 'create', 'edit', 'delete'];
        $existingSub = DB::table('erp_sub_modules')->where('code', 'office_admin_expenses.categories')->first();
        if ($existingSub) {
            DB::table('erp_sub_modules')
                ->where('id', $existingSub->id)
                ->update([
                    'erp_module_id' => $moduleId,
                    'name' => 'Office Expense Category',
                    'route_name' => 'office-expense-categories.index',
                    'actions' => json_encode($actions),
                    'description' => 'Manage office & admin expense categories and parent COA mappings',
                    'order' => 1,
                    'status' => 'active',
                    'updated_at' => $now,
                ]);
        } else {
            DB::table('erp_sub_modules')->insert([
                'erp_module_id' => $moduleId,
                'name' => 'Office Expense Category',
                'code' => 'office_admin_expenses.categories',
                'route_name' => 'office-expense-categories.index',
                'actions' => json_encode($actions),
                'description' => 'Manage office & admin expense categories and parent COA mappings',
                'order' => 1,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($actions as $action) {
            $permName = "office_admin_expenses.categories.{$action}";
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

        DB::table('erp_sub_modules')->where('code', 'office_admin_expenses.categories')->delete();
        DB::table('erp_sub_modules')->where('code', 'office_admin_expenses.manage')->update([
            'order' => 1,
            'updated_at' => $now,
        ]);

        foreach (['view', 'create', 'edit', 'delete'] as $action) {
            DB::table('permissions')
                ->where('name', "office_admin_expenses.categories.{$action}")
                ->where('guard_name', 'web')
                ->delete();
        }

        Schema::dropIfExists('office_expense_categories');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
