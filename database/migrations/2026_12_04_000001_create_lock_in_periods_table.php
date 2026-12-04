<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lock_in_periods')) {
            Schema::create('lock_in_periods', function (Blueprint $table) {
                $table->id();
                $table->string('lock_type', 30)->default('financial'); // 'financial' | 'all'
                $table->date('lock_from_date');
                $table->text('reason')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedBigInteger('locked_by')->nullable();
                $table->timestamp('locked_at')->nullable();
                $table->unsignedBigInteger('unlocked_by')->nullable();
                $table->timestamp('unlocked_at')->nullable();
                $table->text('unlock_reason')->nullable();
                $table->timestamps();

                $table->foreign('locked_by', 'fk_lip_locked_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('unlocked_by', 'fk_lip_unlocked_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('lock_in_unlock_requests')) {
            Schema::create('lock_in_unlock_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('lock_in_period_id');
                $table->unsignedBigInteger('requested_by');
                $table->text('request_reason');
                $table->string('status', 20)->default('pending')->index(); // 'pending' | 'approved' | 'rejected'
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_remarks')->nullable();
                $table->timestamps();

                $table->foreign('lock_in_period_id', 'fk_liur_period_id')->references('id')->on('lock_in_periods')->cascadeOnDelete();
                $table->foreign('requested_by', 'fk_liur_requested_by')->references('id')->on('users')->cascadeOnDelete();
                $table->foreign('reviewed_by', 'fk_liur_reviewed_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        // Register Lock In Period under Administration (admin_users_roles) module if table exists
        if (Schema::hasTable('erp_modules') && Schema::hasTable('erp_sub_modules')) {
            $adminMod = DB::table('erp_modules')->where('code', 'admin_users_roles')->first();
            if ($adminMod) {
                $exists = DB::table('erp_sub_modules')->where('code', 'lock-in-period.manage')->exists();
                if (!$exists) {
                    DB::table('erp_sub_modules')->insert([
                        'erp_module_id' => $adminMod->id,
                        'name'          => 'Lock In Period',
                        'code'          => 'lock-in-period.manage',
                        'route_name'    => 'admin.lock-in-period.*',
                        'actions'       => json_encode(['view', 'create', 'edit']),
                        'status'        => 'active',
                        'order'         => 99,
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('erp_sub_modules')) {
            DB::table('erp_sub_modules')->where('code', 'lock-in-period.manage')->delete();
        }
        Schema::dropIfExists('lock_in_unlock_requests');
        Schema::dropIfExists('lock_in_periods');
    }
};
