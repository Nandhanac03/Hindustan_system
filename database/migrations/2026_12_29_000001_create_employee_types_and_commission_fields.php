<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('employee_types')) {
            Schema::create('employee_types', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 100);
                $table->boolean('is_commission_eligible')->default(false);
                $table->string('status', 20)->default('active');
                $table->timestamps();
            });
        }

        $now = now();
        $defaults = [
            [
                'code' => 'marketing',
                'name' => 'Marketing',
                'is_commission_eligible' => true,
                'status' => 'active',
            ],
            [
                'code' => 'office_staff',
                'name' => 'Office Staff',
                'is_commission_eligible' => false,
                'status' => 'active',
            ],
        ];

        foreach ($defaults as $row) {
            $exists = DB::table('employee_types')->where('code', $row['code'])->exists();
            if (!$exists) {
                DB::table('employee_types')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        if (Schema::hasTable('employees')) {
            Schema::table('employees', function (Blueprint $table) {
                if (!Schema::hasColumn('employees', 'employee_type_id')) {
                    $table->unsignedBigInteger('employee_type_id')->nullable()->after('designation');
                    $table->index('employee_type_id', 'employees_type_id_idx');
                    $table->foreign('employee_type_id', 'employees_type_id_fk')
                        ->references('id')
                        ->on('employee_types')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('employees', 'commission_type')) {
                    $table->string('commission_type', 20)->default('percentage')->nullable()->after('employee_type_id');
                }
                if (!Schema::hasColumn('employees', 'commission_rate')) {
                    $table->decimal('commission_rate', 12, 2)->nullable()->after('commission_type');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employees')) {
            Schema::table('employees', function (Blueprint $table) {
                if (Schema::hasColumn('employees', 'employee_type_id')) {
                    $table->dropForeign('employees_type_id_fk');
                    $table->dropIndex('employees_type_id_idx');
                    $table->dropColumn('employee_type_id');
                }
                if (Schema::hasColumn('employees', 'commission_type')) {
                    $table->dropColumn('commission_type');
                }
                if (Schema::hasColumn('employees', 'commission_rate')) {
                    $table->dropColumn('commission_rate');
                }
            });
        }

        Schema::dropIfExists('employee_types');
    }
};
