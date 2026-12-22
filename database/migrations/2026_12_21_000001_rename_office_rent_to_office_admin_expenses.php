<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('office_rents') && !Schema::hasTable('office_admin_expenses')) {
            Schema::rename('office_rents', 'office_admin_expenses');
        }

        $now = now();

        DB::table('erp_modules')
            ->where('code', 'office_rent')
            ->update([
                'name' => 'Office & Admin Expenses',
                'code' => 'office_admin_expenses',
                'description' => 'Office & admin expense booking and bank disbursement',
                'updated_at' => $now,
            ]);

        DB::table('erp_sub_modules')
            ->where('code', 'office_rent.manage')
            ->update([
                'name' => 'Office & Admin Expenses',
                'code' => 'office_admin_expenses.manage',
                'route_name' => 'office-admin-expenses.index',
                'description' => 'Manage office & admin expenses and payments',
                'updated_at' => $now,
            ]);

        $actions = ['view', 'create', 'edit', 'delete', 'excel'];
        foreach ($actions as $action) {
            $oldName = "office_rent.manage.{$action}";
            $newName = "office_admin_expenses.manage.{$action}";

            $newExists = DB::table('permissions')->where('name', $newName)->where('guard_name', 'web')->exists();
            $oldPerm = DB::table('permissions')->where('name', $oldName)->where('guard_name', 'web')->first();

            if ($oldPerm && !$newExists) {
                DB::table('permissions')
                    ->where('id', $oldPerm->id)
                    ->update(['name' => $newName, 'updated_at' => $now]);
            } elseif (!$newExists) {
                DB::table('permissions')->insert([
                    'name' => $newName,
                    'guard_name' => 'web',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        DB::table('chart_of_accounts')
            ->where('account_code', '4106')
            ->update([
                'account_name' => 'Office & Admin Expenses',
                'updated_at' => $now,
            ]);

        DB::table('voucher_types')
            ->where('code', 'OFFICE_RENT')
            ->update([
                'name' => 'Office & Admin Expense Entry',
                'description' => 'Generated on office & admin expense booking and payment',
                'updated_at' => $now,
            ]);

        DB::table('voucher_types')
            ->where('code', 'OFFICE_RENT_PAYMENT')
            ->update([
                'name' => 'Office & Admin Expense Payment',
                'description' => 'Generated on settling unpaid office & admin expense payable',
                'updated_at' => $now,
            ]);

        DB::table('journal_entries')
            ->where('entity_type', 'OFFICE_RENT')
            ->update(['entity_type' => 'OFFICE_ADMIN_EXPENSE', 'updated_at' => $now]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (Schema::hasTable('office_admin_expenses') && !Schema::hasTable('office_rents')) {
            Schema::rename('office_admin_expenses', 'office_rents');
        }

        $now = now();

        DB::table('erp_modules')
            ->where('code', 'office_admin_expenses')
            ->update([
                'name' => 'Office Rent',
                'code' => 'office_rent',
                'description' => 'Office rent booking, TDS deduction, and bank disbursement',
                'updated_at' => $now,
            ]);

        DB::table('erp_sub_modules')
            ->where('code', 'office_admin_expenses.manage')
            ->update([
                'name' => 'Office Rent',
                'code' => 'office_rent.manage',
                'route_name' => 'office-rent.index',
                'description' => 'Manage office rent entries, TDS deductions, and landlord payments',
                'updated_at' => $now,
            ]);

        foreach (['view', 'create', 'edit', 'delete', 'excel'] as $action) {
            $oldName = "office_rent.manage.{$action}";
            $newName = "office_admin_expenses.manage.{$action}";
            if (!DB::table('permissions')->where('name', $oldName)->where('guard_name', 'web')->exists()) {
                DB::table('permissions')
                    ->where('name', $newName)
                    ->where('guard_name', 'web')
                    ->update(['name' => $oldName, 'updated_at' => $now]);
            }
        }

        DB::table('chart_of_accounts')
            ->where('account_code', '4106')
            ->update(['account_name' => 'Office Rent & Maintenance', 'updated_at' => $now]);

        DB::table('journal_entries')
            ->where('entity_type', 'OFFICE_ADMIN_EXPENSE')
            ->update(['entity_type' => 'OFFICE_RENT', 'updated_at' => $now]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
