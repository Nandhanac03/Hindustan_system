<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('office_admin_expenses')) {
            Schema::table('office_admin_expenses', function (Blueprint $table) {
                $table->string('landlord_name', 150)->nullable()->change();
                $table->unsignedTinyInteger('rent_month')->nullable()->change();
                $table->unsignedSmallInteger('rent_year')->nullable()->change();
                $table->string('rent_period_label', 60)->nullable()->change();

                if (!Schema::hasColumn('office_admin_expenses', 'gst_rate')) {
                    $table->decimal('gst_rate', 5, 2)->default(0)->after('gross_rent_amount');
                }
                if (!Schema::hasColumn('office_admin_expenses', 'gst_amount')) {
                    $table->decimal('gst_amount', 15, 2)->default(0)->after('gst_rate');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('office_admin_expenses')) {
            Schema::table('office_admin_expenses', function (Blueprint $table) {
                if (Schema::hasColumn('office_admin_expenses', 'gst_amount')) {
                    $table->dropColumn('gst_amount');
                }
                if (Schema::hasColumn('office_admin_expenses', 'gst_rate')) {
                    $table->dropColumn('gst_rate');
                }
            });
        }
    }
};
