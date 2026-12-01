<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('chart_of_accounts')) {
            Schema::table('chart_of_accounts', function (Blueprint $table) {
                if (!Schema::hasColumn('chart_of_accounts', 'is_historical')) {
                    $table->boolean('is_historical')->default(false)->after('is_active');
                }
                if (!Schema::hasColumn('chart_of_accounts', 'is_editable')) {
                    $table->boolean('is_editable')->default(true)->after('is_historical');
                }
            });
        }

        if (Schema::hasTable('journal_vouchers')) {
            Schema::table('journal_vouchers', function (Blueprint $table) {
                if (!Schema::hasColumn('journal_vouchers', 'is_historical')) {
                    $table->boolean('is_historical')->default(false)->after('status');
                }
                if (!Schema::hasColumn('journal_vouchers', 'is_editable')) {
                    $table->boolean('is_editable')->default(true)->after('is_historical');
                }
            });
        }

        if (Schema::hasTable('journal_entries')) {
            Schema::table('journal_entries', function (Blueprint $table) {
                if (!Schema::hasColumn('journal_entries', 'is_historical')) {
                    $table->boolean('is_historical')->default(false)->after('entity_id');
                }
                if (!Schema::hasColumn('journal_entries', 'is_editable')) {
                    $table->boolean('is_editable')->default(true)->after('is_historical');
                }
            });
        }

        if (Schema::hasTable('vouchers')) {
            Schema::table('vouchers', function (Blueprint $table) {
                if (!Schema::hasColumn('vouchers', 'is_historical')) {
                    $table->boolean('is_historical')->default(false)->after('status');
                }
                if (!Schema::hasColumn('vouchers', 'is_editable')) {
                    $table->boolean('is_editable')->default(true)->after('is_historical');
                }
            });
        }

        if (Schema::hasTable('voucher_lines')) {
            Schema::table('voucher_lines', function (Blueprint $table) {
                if (!Schema::hasColumn('voucher_lines', 'is_historical')) {
                    $table->boolean('is_historical')->default(false)->after('line_narration');
                }
                if (!Schema::hasColumn('voucher_lines', 'is_editable')) {
                    $table->boolean('is_editable')->default(true)->after('is_historical');
                }
            });
        }

        if (Schema::hasTable('accounts')) {
            Schema::table('accounts', function (Blueprint $table) {
                if (!Schema::hasColumn('accounts', 'is_historical')) {
                    $table->boolean('is_historical')->default(false)->after('is_active');
                }
                if (!Schema::hasColumn('accounts', 'is_editable')) {
                    $table->boolean('is_editable')->default(true)->after('is_historical');
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['chart_of_accounts', 'journal_entries', 'voucher_lines', 'accounts'] as $tbl) {
            if (Schema::hasTable($tbl)) {
                Schema::table($tbl, function (Blueprint $table) use ($tbl) {
                    if (Schema::hasColumn($tbl, 'is_editable')) {
                        $table->dropColumn('is_editable');
                    }
                    if (Schema::hasColumn($tbl, 'is_historical')) {
                        $table->dropColumn('is_historical');
                    }
                });
            }
        }

        foreach (['journal_vouchers', 'vouchers'] as $tbl) {
            if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'is_editable')) {
                Schema::table($tbl, function (Blueprint $table) {
                    $table->dropColumn('is_editable');
                });
            }
        }
    }
};
