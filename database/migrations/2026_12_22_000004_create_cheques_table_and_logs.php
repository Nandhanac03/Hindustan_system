<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cheques')) {
            Schema::create('cheques', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('receipt_id')->index();
                $table->unsignedBigInteger('milestone_id')->nullable()->index();
                $table->unsignedBigInteger('sale_id')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->unsignedBigInteger('project_id')->nullable()->index();
                $table->string('cheque_no', 100);
                $table->string('bank_name', 150)->nullable();
                $table->unsignedBigInteger('company_bank_account_id')->nullable()->index();
                $table->date('cheque_date')->nullable();
                $table->decimal('amount', 15, 2)->default(0.00);
                $table->string('status', 30)->default('PENDING')->index();
                $table->unsignedBigInteger('replaced_by_cheque_id')->nullable()->index();
                $table->unsignedBigInteger('replaces_cheque_id')->nullable()->index();
                $table->date('replacement_date')->nullable();
                $table->string('replacement_reason', 500)->nullable();
                $table->timestamp('realized_at')->nullable();
                $table->unsignedBigInteger('realized_by')->nullable();
                $table->text('remarks')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('receipt_id', 'chq_receipt_fk')
                    ->references('id')->on('receipts')
                    ->cascadeOnDelete();
                $table->foreign('milestone_id', 'chq_milestone_fk')
                    ->references('id')->on('customer_installments')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasTable('cheque_replacement_logs')) {
            Schema::create('cheque_replacement_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('receipt_id')->index();
                $table->unsignedBigInteger('milestone_id')->nullable()->index();
                $table->unsignedBigInteger('old_cheque_id')->nullable()->index();
                $table->unsignedBigInteger('new_cheque_id')->nullable()->index();
                $table->string('old_cheque_no', 100);
                $table->string('old_bank_name', 150)->nullable();
                $table->date('old_cheque_date')->nullable();
                $table->string('old_status', 30);
                $table->string('new_cheque_no', 100);
                $table->string('new_bank_name', 150)->nullable();
                $table->date('new_cheque_date')->nullable();
                $table->string('new_status', 30);
                $table->date('replacement_date');
                $table->string('reason', 500);
                $table->unsignedBigInteger('performed_by')->nullable();
                $table->timestamps();

                $table->foreign('receipt_id', 'crl_receipt_fk')
                    ->references('id')->on('receipts')
                    ->cascadeOnDelete();
            });
        }

        // Backfill initial cheque records for existing cheque / deferred / queue receipts
        if (Schema::hasTable('receipts') && Schema::hasTable('cheques')) {
            $today = now()->toDateString();
            $receipts = DB::table('receipts')->orderBy('id')->get();
            foreach ($receipts as $r) {
                $mode = strtolower(trim((string) ($r->payment_mode ?? '')));
                $rst = strtolower(trim((string) ($r->realization_status ?? 'pending')));
                $isDeferredMode = in_array($mode, ['cheque', 'dd', 'demand draft (dd)'], true);
                $isAwaitingQueue = in_array($rst, ['pending', 'cheque_in_hand', 'deposited', 'in_clearing', 'bounced', 'cancelled'], true);

                if (!$isDeferredMode && !$isAwaitingQueue && empty($r->cheque_date)) {
                    continue;
                }

                $alreadyExists = DB::table('cheques')->where('receipt_id', $r->id)->exists();
                if ($alreadyExists) {
                    continue;
                }

                $chqDate = $r->cheque_date ?: ($r->receipt_date ?: null);
                $status = match ($rst) {
                    'realized' => 'CLEARED',
                    'bounced' => 'BOUNCED',
                    'cancelled' => 'CANCELLED',
                    default => ($chqDate && (string) $chqDate > $today) ? 'PDC' : 'PENDING',
                };

                $bankName = $r->drawee_bank;
                if (empty($bankName) && !empty($r->bank_id) && Schema::hasTable('banks')) {
                    $bankName = DB::table('banks')->where('id', $r->bank_id)->value('bank_name');
                }

                $milestoneId = null;
                if (!empty($r->sale_id) && Schema::hasTable('customer_installments')) {
                    $milestoneId = DB::table('customer_installments')
                        ->where('sale_id', $r->sale_id)
                        ->orderByRaw("CASE WHEN status IN ('pending','partial','overdue') THEN 0 ELSE 1 END")
                        ->orderBy('installment_no')
                        ->value('id');
                }

                DB::table('cheques')->insert([
                    'receipt_id'              => $r->id,
                    'milestone_id'            => $milestoneId,
                    'sale_id'                 => $r->sale_id,
                    'customer_id'             => $r->customer_id,
                    'project_id'              => $r->project_id,
                    'cheque_no'               => !empty($r->reference_no) ? $r->reference_no : ('REC-' . $r->id),
                    'bank_name'               => $bankName,
                    'company_bank_account_id' => $r->company_bank_account_id,
                    'cheque_date'             => $chqDate,
                    'amount'                  => $r->amount ?? 0.00,
                    'status'                  => $status,
                    'realized_at'             => $r->realized_at,
                    'realized_by'             => $r->realized_by,
                    'remarks'                 => $r->remarks,
                    'created_by'              => $r->created_by,
                    'created_at'              => $r->created_at ?? now(),
                    'updated_at'              => $r->updated_at ?? now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cheque_replacement_logs');
        Schema::dropIfExists('cheques');
    }
};
