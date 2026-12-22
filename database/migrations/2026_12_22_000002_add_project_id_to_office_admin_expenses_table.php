<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('office_admin_expenses') && !Schema::hasColumn('office_admin_expenses', 'project_id')) {
            Schema::table('office_admin_expenses', function (Blueprint $table) {
                $table->unsignedBigInteger('project_id')->nullable()->after('system_id');
                $table->index('project_id', 'oae_project_idx');
                $table->foreign('project_id', 'oae_project_fk')
                    ->references('id')
                    ->on('projects')
                    ->nullOnDelete();
            });

            if (Schema::hasTable('office_locations')) {
                $locations = DB::table('office_locations')
                    ->whereNotNull('project_id')
                    ->get(['location_name', 'project_id']);

                foreach ($locations as $loc) {
                    DB::table('office_admin_expenses')
                        ->whereNull('project_id')
                        ->whereRaw('LOWER(TRIM(office_location)) = ?', [strtolower(trim((string) $loc->location_name))])
                        ->update(['project_id' => $loc->project_id]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('office_admin_expenses') && Schema::hasColumn('office_admin_expenses', 'project_id')) {
            Schema::table('office_admin_expenses', function (Blueprint $table) {
                $table->dropForeign('oae_project_fk');
                $table->dropIndex('oae_project_idx');
                $table->dropColumn('project_id');
            });
        }
    }
};
