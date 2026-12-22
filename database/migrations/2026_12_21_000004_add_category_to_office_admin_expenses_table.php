<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('office_admin_expenses') && !Schema::hasColumn('office_admin_expenses', 'office_expense_category_id')) {
            Schema::table('office_admin_expenses', function (Blueprint $table) {
                $table->unsignedBigInteger('office_expense_category_id')->nullable()->after('system_id');
                $table->index('office_expense_category_id', 'oae_cat_idx');
                $table->foreign('office_expense_category_id', 'oae_cat_fk')
                    ->references('id')
                    ->on('office_expense_categories')
                    ->nullOnDelete();
            });

            // Link legacy "OFFICE RENT" entries to the "Office Rent" category if present
            if (Schema::hasTable('office_expense_categories')) {
                $officeRentCat = DB::table('office_expense_categories')
                    ->whereRaw('LOWER(TRIM(category_name)) = ?', ['office rent'])
                    ->first();
                if ($officeRentCat) {
                    DB::table('office_admin_expenses')
                        ->whereNull('office_expense_category_id')
                        ->whereRaw('LOWER(TRIM(COALESCE(remarks, ""))) = ?', ['office rent'])
                        ->update(['office_expense_category_id' => $officeRentCat->id]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('office_admin_expenses') && Schema::hasColumn('office_admin_expenses', 'office_expense_category_id')) {
            Schema::table('office_admin_expenses', function (Blueprint $table) {
                $table->dropForeign('oae_cat_fk');
                $table->dropIndex('oae_cat_idx');
                $table->dropColumn('office_expense_category_id');
            });
        }
    }
};
