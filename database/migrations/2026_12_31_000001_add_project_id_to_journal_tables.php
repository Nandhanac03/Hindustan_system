<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('journal_vouchers') && !Schema::hasColumn('journal_vouchers', 'project_id')) {
            Schema::table('journal_vouchers', function (Blueprint $table) {
                $table->unsignedBigInteger('project_id')->nullable()->after('voucher_type_id');
                $table->index('project_id', 'jv_project_idx');
                $table->foreign('project_id', 'jv_project_fk')
                    ->references('id')->on('projects')->nullOnDelete();
            });
        }

        if (Schema::hasTable('journal_entries') && !Schema::hasColumn('journal_entries', 'project_id')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                $table->unsignedBigInteger('project_id')->nullable()->after('account_id');
                $table->index('project_id', 'je_project_idx');
                $table->foreign('project_id', 'je_project_fk')
                    ->references('id')->on('projects')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('journal_entries') && Schema::hasColumn('journal_entries', 'project_id')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                $table->dropForeign('je_project_fk');
                $table->dropIndex('je_project_idx');
                $table->dropColumn('project_id');
            });
        }

        if (Schema::hasTable('journal_vouchers') && Schema::hasColumn('journal_vouchers', 'project_id')) {
            Schema::table('journal_vouchers', function (Blueprint $table) {
                $table->dropForeign('jv_project_fk');
                $table->dropIndex('jv_project_idx');
                $table->dropColumn('project_id');
            });
        }
    }
};
