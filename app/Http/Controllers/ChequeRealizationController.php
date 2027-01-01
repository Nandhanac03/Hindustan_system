<?php

namespace App\Http\Controllers;

use App\Models\Cheque;
use App\Models\ChequeReplacementLog;
use App\Models\Receipt;
use App\Models\CompanyBankAccount;
use App\Models\PaymentMode;
use App\Services\ChequeRealizationService;
use App\Services\PdfExportService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ChequeRealizationController extends Controller
{
    public function __construct(
        private readonly ChequeRealizationService $realizationService
    ) {}

    /**
     * Show all instruments awaiting bank clearance.
     */
    public function realizationQueue(Request $request): View
    {
        Receipt::with(['bank', 'sale'])
            ->whereIn('realization_status', ['pending', 'cheque_in_hand', 'deposited', 'in_clearing', 'bounced', 'cancelled'])
            ->get()
            ->each(fn($r) => Cheque::ensureForReceipt($r));

        $chequeQuery = Cheque::with([
            'receipt.companyBankAccount',
            'receipt.customer.sales.project',
            'receipt.project',
            'receipt.sale.project',
            'receipt.unit',
            'receipt.bank',
            'receipt.realizedBy',
            'receipt.realizationLogs.changedBy',
            'milestone',
            'replacedByCheque',
            'replacesCheque',
            'companyBankAccount',
            'realizedByUser',
        ])
            ->whereIn('status', [
                Cheque::STATUS_PENDING,
                Cheque::STATUS_PDC,
                Cheque::STATUS_BOUNCED,
                Cheque::STATUS_REPLACED,
                Cheque::STATUS_CANCELLED,
            ])
            ->latest('id');

        if ($request->filled('date_from')) {
            $chequeQuery->whereHas('receipt', fn($q) => $q->whereDate('receipt_date', '>=', $request->date_from));
        }
        if ($request->filled('date_to')) {
            $chequeQuery->whereHas('receipt', fn($q) => $q->whereDate('receipt_date', '<=', $request->date_to));
        }
        if (!$request->filled('date_from') && !$request->filled('date_to') && $request->filled('financial_year') && $request->financial_year !== 'All' && $request->financial_year !== 'Custom') {
            $parts = explode('-', $request->financial_year);
            if (count($parts) === 2) {
                $startYear = (int)$parts[0];
                $endYear = strlen($parts[1]) === 2 ? ((int)substr((string)$startYear, 0, 2) * 100 + (int)$parts[1]) : (int)$parts[1];
                $chequeQuery->whereHas('receipt', fn($q) => $q->whereBetween('receipt_date', ["{$startYear}-04-01", "{$endYear}-03-31"]));
            }
        }

        $pendingReceipts = Receipt::with(['companyBankAccount', 'customer.sales.project', 'project', 'sale.project', 'unit', 'bank'])
            ->whereIn('realization_status', ['pending', 'cheque_in_hand', 'deposited', 'in_clearing', 'bounced', 'cancelled'])
            ->latest('receipt_date')
            ->paginate(25)
            ->withQueryString();

        $companyBankAccounts = CompanyBankAccount::orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        $totalPendingCount  = Receipt::whereIn('realization_status', ['pending', 'cheque_in_hand', 'deposited', 'in_clearing'])->count();
        $totalPendingAmount = (float) Receipt::whereIn('realization_status', ['pending', 'cheque_in_hand', 'deposited', 'in_clearing'])->sum('amount');

        $inProgressCount    = Receipt::whereIn('realization_status', ['cheque_in_hand', 'deposited', 'in_clearing'])->count();
        $inProgressAmount   = (float) Receipt::whereIn('realization_status', ['cheque_in_hand', 'deposited', 'in_clearing'])->sum('amount');

        $realizedCount       = Receipt::where('realization_status', 'realized')->count();
        $grossRealizedAmount = (float) Receipt::where('realization_status', 'realized')->sum('amount');
        $totalRefundsPaid    = $this->getTotalCustomerRefunds();
        $realizedAmount      = max(0.00, $grossRealizedAmount - $totalRefundsPaid);

        $bouncedCount       = Receipt::where('realization_status', 'bounced')->count();
        $bouncedAmount      = (float) Receipt::where('realization_status', 'bounced')->sum('amount');

        $projects = \App\Models\Project::orderBy('name')->get(['id', 'name', 'is_active']);
        $activeProject = $projects->firstWhere('is_active', true) ?? $projects->first();
        $defaultProjectId = $request->has('project_id')
            ? (string) $request->input('project_id', '')
            : (string) ($activeProject?->id ?? '');

        $allKpiReceipts = Receipt::with(['sale:id,project_id', 'unit:id,project_id', 'customer.sales:id,customer_id,project_id'])
            ->get(['id', 'sale_id', 'unit_id', 'customer_id', 'project_id', 'realization_status', 'amount'])
            ->map(fn($rec) => [
                'project_id'         => $rec->project_id ?? $rec->sale?->project_id ?? $rec->unit?->project_id ?? $rec->customer?->sales?->first()?->project_id,
                'realization_status' => $rec->realization_status,
                'amount'             => (float) $rec->amount,
            ]);

        $customers = \App\Models\Customer::orderBy('name')->get(['id', 'name']);
        $chequeStatuses = \App\Models\ChequeStatus::where('is_active', 1)->get();
        $paymentModes = PaymentMode::where('status', 'active')->orderBy('name')->get();
        $banks = \App\Models\Bank::where('status', 'active')->orderBy('bank_name')->get();

        $chequeStatusesMap = $this->buildChequeStatusesMap($chequeStatuses);

        $allCheques = $chequeQuery->get();
        $allReceiptsFormatted = $this->formatCheques($allCheques, $chequeStatusesMap);
        $existingBankReferences = $this->getExistingBankReferenceEntries();

        return view('cheque-realization.queue', compact(
            'pendingReceipts',
            'allReceiptsFormatted',
            'companyBankAccounts',
            'totalPendingAmount',
            'totalPendingCount',
            'inProgressCount',
            'inProgressAmount',
            'realizedCount',
            'realizedAmount',
            'grossRealizedAmount',
            'totalRefundsPaid',
            'bouncedCount',
            'bouncedAmount',
            'projects',
            'defaultProjectId',
            'allKpiReceipts',
            'customers',
            'chequeStatuses',
            'paymentModes',
            'banks',
            'existingBankReferences'
        ));
    }

    /**
     * Show realized instruments.
     */
    public function realizedReceipts(Request $request): View
    {
        $query = Receipt::with([
            'companyBankAccount',
            'customer.sales.project',
            'project',
            'sale.project',
            'unit',
            'bank',
            'realizedBy',
            'realizationLogs.changedBy',
            'cheques.milestone',
            'cheques.replacedByCheque',
            'cheques.replacesCheque',
            'chequeReplacementLogs.performedBy',
        ])
            ->where('realization_status', 'realized')
            ->latest('receipt_date');

        $this->applyDateAndFyFilters($query, $request);

        $pendingReceipts = (clone $query)->paginate(25)->withQueryString();

        $companyBankAccounts = CompanyBankAccount::orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        $totalPendingCount  = Receipt::whereIn('realization_status', ['pending', 'cheque_in_hand', 'deposited', 'in_clearing'])->count();
        $totalPendingAmount = (float) Receipt::whereIn('realization_status', ['pending', 'cheque_in_hand', 'deposited', 'in_clearing'])->sum('amount');

        $inProgressCount    = Receipt::whereIn('realization_status', ['cheque_in_hand', 'deposited', 'in_clearing'])->count();
        $inProgressAmount   = (float) Receipt::whereIn('realization_status', ['cheque_in_hand', 'deposited', 'in_clearing'])->sum('amount');

        $realizedCount       = Receipt::where('realization_status', 'realized')->count();
        $grossRealizedAmount = (float) Receipt::where('realization_status', 'realized')->sum('amount');
        $totalRefundsPaid    = $this->getTotalCustomerRefunds();
        $realizedAmount      = max(0.00, $grossRealizedAmount - $totalRefundsPaid);

        $bouncedCount       = Receipt::where('realization_status', 'bounced')->count();
        $bouncedAmount      = (float) Receipt::where('realization_status', 'bounced')->sum('amount');

        $projects = \App\Models\Project::orderBy('name')->get(['id', 'name', 'is_active']);
        $activeProject = $projects->firstWhere('is_active', true) ?? $projects->first();
        $defaultProjectId = $request->has('project_id')
            ? (string) $request->input('project_id', '')
            : (string) ($activeProject?->id ?? '');

        $allKpiReceipts = Receipt::with(['sale:id,project_id', 'unit:id,project_id', 'customer.sales:id,customer_id,project_id'])
            ->get(['id', 'sale_id', 'unit_id', 'customer_id', 'project_id', 'realization_status', 'amount'])
            ->map(fn($rec) => [
                'project_id'         => $rec->project_id ?? $rec->sale?->project_id ?? $rec->unit?->project_id ?? $rec->customer?->sales?->first()?->project_id,
                'realization_status' => $rec->realization_status,
                'amount'             => (float) $rec->amount,
            ]);

        $customers = \App\Models\Customer::orderBy('name')->get(['id', 'name']);
        $chequeStatuses = \App\Models\ChequeStatus::where('is_active', 1)->get();
        $paymentModes = PaymentMode::where('status', 'active')->orderBy('name')->get();
        $banks = \App\Models\Bank::where('status', 'active')->orderBy('bank_name')->get();

        $chequeStatusesMap = $this->buildChequeStatusesMap($chequeStatuses);

        $allReceipts = $query->get();
        $allReceiptsFormatted = $this->formatReceipts($allReceipts, $chequeStatusesMap);
        $existingBankReferences = $this->getExistingBankReferenceEntries();

        return view('cheque-realization.queue', compact(
            'pendingReceipts',
            'allReceiptsFormatted',
            'companyBankAccounts',
            'totalPendingAmount',
            'totalPendingCount',
            'inProgressCount',
            'inProgressAmount',
            'realizedCount',
            'realizedAmount',
            'grossRealizedAmount',
            'totalRefundsPaid',
            'bouncedCount',
            'bouncedAmount',
            'projects',
            'defaultProjectId',
            'allKpiReceipts',
            'customers',
            'chequeStatuses',
            'paymentModes',
            'banks',
            'existingBankReferences'
        ));
    }

    /**
     * Collect normalized bank/payment reference numbers mapped to owning receipt IDs.
     */
    private function getExistingBankReferenceEntries(): array
    {
        $map = [];
        $addEntry = function (?string $ref, int $ownerReceiptId) use (&$map): void {
            $trimmed = trim((string) $ref);
            if ($trimmed === '') {
                return;
            }
            $norm = strtolower($trimmed);
            if (!isset($map[$norm])) {
                $map[$norm] = [];
            }
            if (!in_array($ownerReceiptId, $map[$norm], true)) {
                $map[$norm][] = $ownerReceiptId;
            }
        };

        $receipts = DB::table('receipts')->get(['id', 'reference_no', 'remarks']);
        foreach ($receipts as $r) {
            if (!empty($r->reference_no)) {
                $addEntry((string) $r->reference_no, (int) $r->id);
            }
            if (!empty($r->remarks) && preg_match_all('/\(Bank Ref:\s*([^)]+)\)/i', (string) $r->remarks, $matches)) {
                foreach ($matches[1] as $mRef) {
                    $addEntry((string) $mRef, (int) $r->id);
                }
            }
        }

        if (Schema::hasTable('cheque_realization_logs')) {
            $logs = DB::table('cheque_realization_logs')
                ->whereNotNull('remarks')
                ->get(['receipt_id', 'remarks']);
            foreach ($logs as $log) {
                if (preg_match_all('/\(Bank Ref:\s*([^)]+)\)/i', (string) $log->remarks, $matches)) {
                    foreach ($matches[1] as $mRef) {
                        $addEntry((string) $mRef, (int) ($log->receipt_id ?? 0));
                    }
                }
            }
        }

        $vouchers = DB::table('vouchers')
            ->where('status', 'Posted')
            ->whereNotNull('reference_no')
            ->pluck('reference_no');
        foreach ($vouchers as $vRef) {
            $raw = trim((string) $vRef);
            if ($raw === '') {
                continue;
            }
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $inner = trim((string) ($decoded['reference_no'] ?? ''));
                $sourceReceiptId = (int) ($decoded['source_receipt_id'] ?? 0);
                if ($inner !== '') {
                    $addEntry($inner, $sourceReceiptId);
                }
            } else {
                $addEntry($raw, 0);
            }
        }

        return $map;
    }

    private function isDuplicateBankReferenceNo(string $bankRefNo, int $currentReceiptId): bool
    {
        $trimmed = trim($bankRefNo);
        if ($trimmed === '') {
            return false;
        }
        $norm = strtolower($trimmed);
        $entries = $this->getExistingBankReferenceEntries();
        if (empty($entries[$norm])) {
            return false;
        }
        foreach ($entries[$norm] as $ownerId) {
            if ((int) $ownerId !== $currentReceiptId) {
                return true;
            }
        }
        return false;
    }

    /**
     * Get total customer refunds paid out on cancelled or returned sales.
     */
    private function getTotalCustomerRefunds(): float
    {
        $postedRefundVouchers = \Illuminate\Support\Facades\DB::table('vouchers')
            ->whereIn('type', ['Receipt', 'Payment'])
            ->where('status', 'Posted')
            ->whereNotNull('reference_no')
            ->get(['id', 'reference_no']);

        $totalRefundsPaid = 0.0;
        foreach ($postedRefundVouchers as $v) {
            $refData = json_decode($v->reference_no, true);
            if (!empty($refData['allocations']) && is_array($refData['allocations'])) {
                foreach ($refData['allocations'] as $alloc) {
                    if (($alloc['type'] ?? '') === 'refund' && !empty($alloc['target_id'])) {
                        $totalRefundsPaid += (float)($alloc['amount'] ?? 0);
                    }
                }
            }
        }
        return $totalRefundsPaid;
    }

    /**
     * Apply Financial Year and custom date range filters to Receipt queries.
     */
    private function applyDateAndFyFilters($query, Request $request): void
    {
        if ($request->filled('date_from')) {
            $query->whereDate('receipt_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('receipt_date', '<=', $request->date_to);
        }
        if (!$request->filled('date_from') && !$request->filled('date_to') && $request->filled('financial_year') && $request->financial_year !== 'All' && $request->financial_year !== 'Custom') {
            $parts = explode('-', $request->financial_year);
            if (count($parts) === 2) {
                $startYear = (int)$parts[0];
                $endYear = strlen($parts[1]) === 2 ? ((int)substr((string)$startYear, 0, 2) * 100 + (int)$parts[1]) : (int)$parts[1];
                $query->whereBetween('receipt_date', ["{$startYear}-04-01", "{$endYear}-03-31"]);
            }
        }
    }

    /**
     * Map cheque statuses with respective badge CSS classes.
     */
    private function buildChequeStatusesMap($chequeStatuses): array
    {
        $map = [];
        foreach ($chequeStatuses as $cs) {
            $key = strtolower(str_replace(' ', '_', trim($cs->name)));
            $color = strtolower($cs->color_code ?? 'slate-500');
            $badgeClasses = match(true) {
                str_contains($color, 'emerald') || str_contains($color, 'green') => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                str_contains($color, 'amber') || str_contains($color, 'orange') || str_contains($color, 'yellow') => 'bg-amber-50 text-amber-800 border-amber-300',
                str_contains($color, 'blue') => 'bg-blue-50 text-blue-800 border-blue-300',
                str_contains($color, 'rose') || str_contains($color, 'red') => 'bg-rose-50 text-rose-800 border-rose-300',
                str_contains($color, 'purple') || str_contains($color, 'violet') => 'bg-purple-50 text-purple-800 border-purple-300',
                default => 'bg-slate-100 text-slate-700 border-slate-300',
            };
            $map[$key] = [
                'name' => strtoupper($cs->name),
                'badge_classes' => $badgeClasses,
            ];
        }
        return $map;
    }

    /**
     * Format receipts into comprehensive payload for Alpine.js table and detail modals.
     */
    private function formatReceipts($receipts, array $chequeStatusesMap): array
    {
        $icons = [
            'pending'        => '⏳',
            'cheque_in_hand' => '🖐',
            'deposited'      => '🏦',
            'in_clearing'    => '🔄',
            'realized'       => '✅',
            'bounced'        => '❌',
            'cancelled'      => '🚫',
        ];

        return $receipts->map(function($r) use ($chequeStatusesMap, $icons) {
            $bankName = $r->companyBankAccount?->bank_name;
            $accNo    = $r->companyBankAccount?->account_number;
            $accTitle = $r->companyBankAccount?->account_name;
            $branch   = $r->companyBankAccount?->branch_name;
            $custBank = $r->drawee_bank ?: ($r->bank?->bank_name ?: null);
            $rst      = strtolower($r->realization_status ?? 'pending');
            $rstMaster = $chequeStatusesMap[$rst] ?? null;
            $badgeClasses = $rstMaster ? $rstMaster['badge_classes'] : match($rst) {
                'realized' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                'cheque_in_hand' => 'bg-amber-50 text-amber-800 border-amber-300',
                'deposited' => 'bg-blue-50 text-blue-800 border-blue-300',
                'in_clearing' => 'bg-sky-50 text-sky-800 border-sky-300',
                'bounced' => 'bg-rose-50 text-rose-800 border-rose-300',
                default => 'bg-slate-100 text-slate-700 border-slate-300'
            };
            $statusName = $rstMaster ? $rstMaster['name'] : strtoupper(str_replace('_', ' ', $rst));

            $latestLog = $r->realizationLogs->first();
            $remarksText = $latestLog?->remarks ?? ($r->remarks ?? '');
            $bankRef = '';
            foreach ($r->realizationLogs as $l) {
                if ($l->remarks && preg_match('/\(Bank Ref:\s*(.*?)\)/', $l->remarks, $matches)) {
                    $bankRef = $matches[1];
                    break;
                }
            }
            if (!$bankRef && $r->remarks && preg_match('/\(Bank Ref:\s*(.*?)\)/', $r->remarks, $matches)) {
                $bankRef = $matches[1];
            }

            $cleanRemarks = $remarksText;
            if ($cleanRemarks && preg_match('/\(Bank Ref:\s*(.*?)\)/', $cleanRemarks, $matches)) {
                $cleanRemarks = trim(str_replace($matches[0], '', $cleanRemarks));
            }

            $logs = $r->realizationLogs->map(function ($log) {
                $logRem = $log->remarks ?? '';
                $logRef = '';
                if ($logRem && preg_match('/\(Bank Ref:\s*(.*?)\)/', $logRem, $m)) {
                    $logRef = $m[1];
                    $logRem = trim(str_replace($m[0], '', $logRem));
                }
                return [
                    'id'             => $log->id,
                    'old_status'     => $log->old_status_label ?? $log->old_status ?? '—',
                    'new_status'     => $log->new_status_label ?? $log->new_status ?? '—',
                    'is_replacement' => str_starts_with(trim($logRem), 'Replaced '),
                    'remarks'        => $logRem ?: '—',
                    'bank_ref'       => $logRef,
                    'user_name'      => $log->changedBy?->name ?? 'System',
                    'date_formatted' => $log->created_at?->format('d M Y, h:i A') ?? '—',
                ];
            })->values()->all();

            if (empty($logs) && ($r->realization_status ?? 'pending') !== 'pending') {
                $logs[] = [
                    'id'             => 'init-' . $r->id,
                    'old_status'     => '⏳ Pending',
                    'new_status'     => ($icons[$r->realization_status] ?? '•') . ' ' . $statusName,
                    'is_replacement' => str_starts_with(trim((string)($cleanRemarks ?: $r->remarks)), 'Replaced '),
                    'remarks'        => $cleanRemarks ?: ($r->remarks ?: 'Status updated to ' . $statusName),
                    'bank_ref'       => $bankRef,
                    'user_name'      => $r->realizedBy?->name ?? 'Admin',
                    'date_formatted' => ($r->realized_at ?? $r->updated_at ?? $r->created_at)?->format('d M Y, h:i A') ?? '—',
                ];
            }

            $isTerminal = in_array($r->realization_status, ['bounced', 'cancelled']);
            $reopenedEmiId = null;
            $reopenedEmiLabel = null;
            $reopenedEmiDueDate = null;
            $saleId = $r->sale_id;

            if ($isTerminal) {
                $sale = $this->realizationService->resolveSaleForReceipt($r);
                if ($sale) {
                    $saleId = $sale->id;
                    \App\Models\CustomerInstallment::allocatePaymentStatusForSale($sale->id);
                    $reopenedInst = \App\Models\CustomerInstallment::where('sale_id', $sale->id)
                        ->whereIn('status', ['pending', 'partial', 'overdue'])
                        ->orderBy('installment_no')
                        ->orderBy('id')
                        ->first();
                    if ($reopenedInst) {
                        $reopenedEmiId = $reopenedInst->id;
                        $reopenedEmiLabel = $reopenedInst->label;
                        $reopenedEmiDueDate = $reopenedInst->due_date?->format('Y-m-d');
                    }
                }
            }

            return [
                'id'                          => $r->id,
                'cheque_id'                   => $r->activeCheque?->id ?? $r->cheques->last()?->id,
                'receipt_id'                  => $r->id,
                'milestone_id'                => $r->activeCheque?->milestone_id ?? $r->cheques->last()?->milestone_id,
                'milestone_label'             => $r->activeCheque?->milestone?->label ?? $r->cheques->last()?->milestone?->label,
                'sale_id'                     => $saleId,
                'receipt_no'                  => $r->receipt_no ?? ('RV/2025-26/' . str_pad((string)$r->id, 6, '0', STR_PAD_LEFT)),
                'ref'                         => $r->activeCheque?->cheque_no ?? ($r->reference_no ?: ('REC-' . str_pad((string)$r->id, 5, '0', STR_PAD_LEFT))),
                'cheque_no'                   => $r->activeCheque?->cheque_no ?? $r->reference_no,
                'date'                        => $r->receipt_date?->format('Y-m-d'),
                'date_formatted'              => $r->receipt_date?->format('d M Y') ?? '—',
                'customer_id'                 => $r->customer_id,
                'customer_name'               => $r->customer?->name ?? '—',
                'customer_phone'              => $r->customer?->phone ?? '—',
                'customer_email'              => $r->customer?->email ?? '—',
                'customer_address'            => $r->customer?->address ?? '—',
                'project_id'                  => $r->project_id ?? $r->sale?->project_id ?? $r->unit?->project_id ?? $r->customer?->sales?->first()?->project_id,
                'project_name'                => $r->project?->name ?? $r->sale?->project?->name ?? $r->customer?->sales?->first()?->project?->name ?? '—',
                'unit_number'                 => $r->unit?->unit_number ?? ($r->unit?->door_no ?? '—'),
                'company_bank_account_id'     => $r->company_bank_account_id,
                'company_bank_account_name'   => $bankName,
                'company_bank_account_number' => $accNo,
                'company_bank_account_title'  => $accTitle,
                'company_bank_branch'         => $branch,
                'customer_bank'               => $r->activeCheque?->bank_name ?: $custBank,
                'drawee_bank'                 => ($r->activeCheque?->bank_name ?: $custBank) ?: '—',
                'cheque_date'                 => ($r->activeCheque?->cheque_date ?? $r->cheque_date)?->format('Y-m-d'),
                'cheque_date_formatted'       => ($r->activeCheque?->cheque_date ?? $r->cheque_date)?->format('d M Y') ?? '—',
                'amount'                      => (float)$r->amount,
                'payment_mode'                => $r->payment_mode ?: 'Cheque',
                'realization_status'          => $r->realization_status ?? 'pending',
                'cheque_status'               => strtoupper((string) ($r->activeCheque?->status ?? ($rst === 'realized' ? 'CLEARED' : $rst))),
                'status_display_name'         => $rst === 'realized' ? 'CLEARED' : $statusName,
                'status_badge_classes'        => $badgeClasses,
                'status_icon'                 => $icons[$r->realization_status] ?? '•',
                'remarks'                     => $cleanRemarks ?: ($r->remarks ?: '—'),
                'remarksText'                 => $remarksText,
                'bank_reference_no'           => $bankRef,
                'realized_at'                 => $r->realized_at?->format('d M Y, h:i A') ?? null,
                'realized_by'                 => $r->realizedBy?->name ?? null,
                'is_terminal'                 => $isTerminal,
                'is_cleared'                  => $rst === 'realized',
                'is_replaced'                 => false,
                'is_replaceable'              => in_array(strtoupper((string) ($r->activeCheque?->status ?? '')), Cheque::REPLACEABLE_STATUSES, true),
                'replaces_cheque_id'          => $r->activeCheque?->replaces_cheque_id,
                'replaces_cheque_no'          => $r->activeCheque?->replacesCheque?->cheque_no,
                'replaced_by_cheque_id'       => null,
                'replaced_by_cheque_no'       => null,
                'replacement_chain'           => $r->getReplacementHistoryChain(),
                'reopened_emi_id'             => $reopenedEmiId,
                'reopened_emi_label'          => $reopenedEmiLabel,
                'reopened_emi_due_date'       => $reopenedEmiDueDate,
                'logs'                        => $logs,
            ];
        })->values()->all();
    }

    private function formatCheques($cheques, array $chequeStatusesMap): array
    {
        $icons = [
            'PENDING'   => '⏳',
            'PDC'       => '🗓',
            'BOUNCED'   => '❌',
            'REPLACED'  => '🔁',
            'CLEARED'   => '✅',
            'CANCELLED' => '🚫',
        ];

        $logsByReceiptId = ChequeReplacementLog::with('performedBy')
            ->whereIn('receipt_id', $cheques->pluck('receipt_id')->unique()->filter())
            ->orderByDesc('id')
            ->get()
            ->groupBy('receipt_id');

        $chainsByReceiptId = [];

        return $cheques->map(function (Cheque $cheque) use ($chequeStatusesMap, $icons, $logsByReceiptId, &$chainsByReceiptId) {
            $r = $cheque->receipt;
            $bankAcc = $cheque->companyBankAccount ?? $r?->companyBankAccount;
            $bankName = $bankAcc?->bank_name;
            $accNo    = $bankAcc?->account_number;
            $accTitle = $bankAcc?->account_name;
            $branch   = $bankAcc?->branch_name;
            $custBank = $cheque->bank_name ?: ($r?->drawee_bank ?: ($r?->bank?->bank_name ?: null));

            $chqStatus = strtoupper((string) ($cheque->status ?: 'PENDING'));
            $rst = strtolower((string) ($r?->realization_status ?? 'pending'));

            $badgeClasses = match ($chqStatus) {
                Cheque::STATUS_CLEARED   => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                Cheque::STATUS_PDC       => 'bg-indigo-50 text-indigo-800 border-indigo-300',
                Cheque::STATUS_BOUNCED   => 'bg-rose-50 text-rose-800 border-rose-300',
                Cheque::STATUS_REPLACED  => 'bg-purple-50 text-purple-800 border-purple-300',
                Cheque::STATUS_CANCELLED => 'bg-slate-100 text-slate-600 border-slate-300',
                default => ($chequeStatusesMap[$rst]['badge_classes'] ?? 'bg-amber-50 text-amber-800 border-amber-300'),
            };

            $statusDisplay = match ($chqStatus) {
                Cheque::STATUS_PENDING  => (in_array($rst, ['cheque_in_hand', 'deposited', 'in_clearing'], true)
                    ? ($chequeStatusesMap[$rst]['name'] ?? strtoupper(str_replace('_', ' ', $rst)))
                    : 'PENDING'),
                default => $chqStatus,
            };

            $logs = $r ? $r->realizationLogs->map(function ($log) {
                $logRem = $log->remarks ?? '';
                $logRef = '';
                if ($logRem && preg_match('/\(Bank Ref:\s*(.*?)\)/', $logRem, $m)) {
                    $logRef = $m[1];
                    $logRem = trim(str_replace($m[0], '', $logRem));
                }
                return [
                    'id'             => $log->id,
                    'old_status'     => $log->old_status_label ?? $log->old_status ?? '—',
                    'new_status'     => $log->new_status_label ?? $log->new_status ?? '—',
                    'is_replacement' => str_starts_with(trim($logRem), 'Replaced '),
                    'remarks'        => $logRem ?: '—',
                    'bank_ref'       => $logRef,
                    'user_name'      => $log->changedBy?->name ?? 'System',
                    'date_formatted' => $log->created_at?->format('d M Y, h:i A') ?? '—',
                ];
            })->values()->all() : [];

            if (!isset($chainsByReceiptId[$cheque->receipt_id])) {
                $chainsByReceiptId[$cheque->receipt_id] = $cheque->getReplacementChain();
            }

            $repLogs = ($logsByReceiptId->get($cheque->receipt_id) ?? collect())->map(function (ChequeReplacementLog $rl) {
                return [
                    'id'               => $rl->id,
                    'old_cheque_no'    => $rl->old_cheque_no,
                    'old_bank_name'    => $rl->old_bank_name ?: '—',
                    'old_cheque_date'  => $rl->old_cheque_date?->format('d M Y') ?? '—',
                    'old_status'       => $rl->old_status,
                    'new_cheque_no'    => $rl->new_cheque_no,
                    'new_bank_name'    => $rl->new_bank_name ?: '—',
                    'new_cheque_date'  => $rl->new_cheque_date?->format('d M Y') ?? '—',
                    'new_status'       => $rl->new_status,
                    'replacement_date' => $rl->replacement_date?->format('d M Y') ?? '—',
                    'reason'           => $rl->reason,
                    'performed_by'     => $rl->performedBy?->name ?? 'System',
                    'logged_at'        => $rl->created_at?->format('d M Y, h:i A') ?? '—',
                ];
            })->values()->all();

            $isTerminal = in_array($chqStatus, [Cheque::STATUS_BOUNCED, Cheque::STATUS_CANCELLED, Cheque::STATUS_REPLACED], true);

            return [
                'id'                          => $cheque->id,
                'cheque_id'                   => $cheque->id,
                'receipt_id'                  => $cheque->receipt_id,
                'milestone_id'                => $cheque->milestone_id,
                'milestone_label'             => $cheque->milestone?->label,
                'sale_id'                     => $cheque->sale_id ?? $r?->sale_id,
                'receipt_no'                  => $r?->receipt_no ?? ('RV/2025-26/' . str_pad((string)$cheque->receipt_id, 6, '0', STR_PAD_LEFT)),
                'ref'                         => $cheque->cheque_no,
                'cheque_no'                   => $cheque->cheque_no,
                'date'                        => $r?->receipt_date?->format('Y-m-d'),
                'date_formatted'              => $cheque->cheque_date?->format('d M Y') ?? ($r?->receipt_date?->format('d M Y') ?? '—'),
                'receipt_date'                => $r?->receipt_date?->format('Y-m-d'),
                'customer_id'                 => $cheque->customer_id ?? $r?->customer_id,
                'customer_name'               => $r?->customer?->name ?? '—',
                'customer_phone'              => $r?->customer?->phone ?? '—',
                'customer_email'              => $r?->customer?->email ?? '—',
                'customer_address'            => $r?->customer?->address ?? '—',
                'project_id'                  => $cheque->project_id ?? $r?->project_id ?? $r?->sale?->project_id ?? $r?->unit?->project_id ?? $r?->customer?->sales?->first()?->project_id,
                'project_name'                => $r?->project?->name ?? $r?->sale?->project?->name ?? $r?->customer?->sales?->first()?->project?->name ?? '—',
                'unit_number'                 => $r?->unit?->unit_number ?? ($r?->unit?->door_no ?? '—'),
                'company_bank_account_id'     => $cheque->company_bank_account_id ?? $r?->company_bank_account_id,
                'company_bank_account_name'   => $bankName,
                'company_bank_account_number' => $accNo,
                'company_bank_account_title'  => $accTitle,
                'company_bank_branch'         => $branch,
                'customer_bank'               => $custBank,
                'drawee_bank'                 => $custBank ?: '—',
                'cheque_date'                 => $cheque->cheque_date?->format('Y-m-d'),
                'cheque_date_formatted'       => $cheque->cheque_date?->format('d M Y') ?? '—',
                'amount'                      => (float)$cheque->amount,
                'payment_mode'                => $r?->payment_mode ?: 'Cheque',
                'realization_status'          => $chqStatus === Cheque::STATUS_PDC ? 'pdc' : strtolower($chqStatus),
                'cheque_status'               => $chqStatus,
                'status_display_name'         => $statusDisplay,
                'status_badge_classes'        => $badgeClasses,
                'status_icon'                 => $icons[$chqStatus] ?? '•',
                'remarks'                     => $cheque->replacement_reason ?: ($cheque->remarks ?: ($r?->remarks ?: '—')),
                'remarksText'                 => $cheque->remarks ?: ($r?->remarks ?? ''),
                'bank_reference_no'           => '',
                'realized_at'                 => $cheque->realized_at?->format('d M Y, h:i A') ?? $r?->realized_at?->format('d M Y, h:i A'),
                'realized_by'                 => $cheque->realizedByUser?->name ?? $r?->realizedBy?->name,
                'is_terminal'                 => $isTerminal,
                'is_cleared'                  => $cheque->isCleared(),
                'is_replaced'                 => $cheque->isReplaced(),
                'is_replaceable'              => $cheque->isReplaceable(),
                'replaces_cheque_id'          => $cheque->replaces_cheque_id,
                'replaces_cheque_no'          => $cheque->replacesCheque?->cheque_no,
                'replaced_by_cheque_id'       => $cheque->replaced_by_cheque_id,
                'replaced_by_cheque_no'       => $cheque->replacedByCheque?->cheque_no,
                'replacement_date'            => $cheque->replacement_date?->format('d M Y'),
                'replacement_reason'          => $cheque->replacement_reason,
                'replacement_chain'           => $chainsByReceiptId[$cheque->receipt_id],
                'replacement_logs'            => $repLogs,
                'reopened_emi_id'             => $cheque->milestone_id,
                'reopened_emi_label'          => $cheque->milestone?->label,
                'reopened_emi_due_date'       => $cheque->milestone?->due_date?->format('Y-m-d'),
                'logs'                        => $logs,
            ];
        })->values()->all();
    }

    private function resolveChequeAndReceipt(int $id): array
    {
        $cheque = Cheque::with('receipt')->find($id);
        if ($cheque && $cheque->receipt) {
            return [$cheque, $cheque->receipt];
        }

        $receipt = Receipt::findOrFail($id);
        $cheque = Cheque::ensureForReceipt($receipt);
        return [$cheque, $receipt];
    }

    /**
     * Show realization process details screen.
     */
    public function showRealizationProcess(Request $request, int $id): View
    {
        [$cheque, $receipt] = $this->resolveChequeAndReceipt($id);

        $trimmedBankRef = trim((string) ($validated['bank_reference_no'] ?? ''));
        if ($trimmedBankRef !== '' && $this->isDuplicateBankReferenceNo($trimmedBankRef, (int) $receipt->id)) {
            return redirect()->back()
                ->with('error', 'This reference number already exists.')
                ->withErrors(['bank_reference_no' => 'This reference number already exists.'])
                ->withInput();
        }
        $receipt->load(['companyBankAccount', 'customer', 'project', 'bank', 'realizationLogs.changedBy', 'cheques.milestone', 'chequeReplacementLogs.performedBy']);

        $companyBankAccounts = CompanyBankAccount::orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        $chequeStatuses = \App\Models\ChequeStatus::where('is_active', 1)->get();
        $replacementChain = $receipt->getReplacementHistoryChain();
        $replacementLogs = $receipt->chequeReplacementLogs;

        return view('cheque-realization.detail', compact('receipt', 'cheque', 'companyBankAccounts', 'chequeStatuses', 'replacementChain', 'replacementLogs'));
    }

    /**
     * Mark as Realized
     */
    public function realize(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'company_bank_account_id' => ['required', 'exists:company_bank_accounts,id'],
            'realization_date' => ['required', 'date'],
            'bank_reference_no' => ['required', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        [$cheque, $receipt] = $this->resolveChequeAndReceipt($id);

        $trimmedBankRef = trim((string) ($validated['bank_reference_no'] ?? ''));
        if ($trimmedBankRef !== '' && $this->isDuplicateBankReferenceNo($trimmedBankRef, (int) $receipt->id)) {
            return redirect()->back()
                ->with('error', 'This reference number already exists.')
                ->withErrors(['bank_reference_no' => 'This reference number already exists.'])
                ->withInput();
        }

        // Validation: Check if there are older pending cheques for the same customer
        $olderPendingCheque = Receipt::where('customer_id', $receipt->customer_id)
            ->where('id', '!=', $receipt->id)
            ->whereIn('realization_status', ['pending', 'cheque_in_hand', 'deposited', 'in_clearing'])
            ->where(function ($query) use ($receipt) {
                $query->where('receipt_date', '<', $receipt->receipt_date)
                      ->orWhere(function ($q) use ($receipt) {
                          $q->whereDate('receipt_date', $receipt->receipt_date)
                            ->where('id', '<', $receipt->id);
                      });
            })
            ->exists();

        if ($olderPendingCheque) {
            return redirect()->back()->with('error', "You must realize older pending cheques for this customer first.");
        }

        try {
            $this->realizationService->realize($receipt, [
                'realized_by' => auth()->id(),
                'remarks'     => $validated['remarks'] ?? null,
                'company_bank_account_id' => $validated['company_bank_account_id'],
                'realization_date' => $validated['realization_date'],
                'bank_reference_no' => $validated['bank_reference_no'] ?? null,
            ], $cheque);

            $bankName = CompanyBankAccount::find($validated['company_bank_account_id'])?->bank_name
                ?? $receipt->companyBankAccount?->bank_name
                ?? 'Company Bank Account';
            $amount   = number_format((float) $receipt->amount, 2);
            $chqLabel = $cheque ? "Cheque #{$cheque->cheque_no}" : "Receipt #{$receipt->id}";

            return redirect()->route('treasury.dashboard')->with(
                'success',
                "✅ {$chqLabel} Cleared & Realized! ₹{$amount} credited to {$bankName} (1001 Bank Balances)."
            );
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Mark as Bounced
     */
    public function markBounced(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'realization_date' => ['nullable', 'date'],
            'remarks'          => ['required', 'string', 'max:500'],
            'penalty_amount'   => ['nullable', 'numeric', 'min:0'],
        ], [
            'remarks.required' => 'Please enter the reason for cheque bounce.',
        ]);

        [$cheque, $receipt] = $this->resolveChequeAndReceipt($id);

        $trimmedBankRef = trim((string) ($validated['bank_reference_no'] ?? ''));
        if ($trimmedBankRef !== '' && $this->isDuplicateBankReferenceNo($trimmedBankRef, (int) $receipt->id)) {
            return redirect()->back()
                ->with('error', 'This reference number already exists.')
                ->withErrors(['bank_reference_no' => 'This reference number already exists.'])
                ->withInput();
        }

        try {
            $this->realizationService->markBounced($receipt, [
                'changed_by'       => auth()->id(),
                'realization_date' => $validated['realization_date'] ?? now()->toDateString(),
                'remarks'          => $validated['remarks'],
                'penalty_amount'   => $validated['penalty_amount'] ?? 0,
            ], $cheque);

            $chqLabel = $cheque ? "Cheque #{$cheque->cheque_no}" : "Receipt #{$receipt->id}";

            return redirect()->route('cheque-realization.queue')->with(
                'success',
                "❌ {$chqLabel} marked as Bounced. Existing milestone/EMI reopened — use Replace Cheque to record the replacement instrument."
            );
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Advance Status (e.g. to deposited or cancelled)
     */
    public function advanceStatus(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'new_status'              => ['required', 'in:pending,cheque_in_hand,deposited,in_clearing,cancelled'],
            'realization_date'        => ['nullable', 'date'],
            'remarks'                 => ['nullable', 'string', 'max:500'],
            'penalty_amount'          => ['nullable', 'numeric', 'min:0'],
            'company_bank_account_id' => ['nullable', 'exists:company_bank_accounts,id'],
            'bank_reference_no'       => ['nullable', 'string', 'max:255'],
        ]);

        [, $receipt] = $this->resolveChequeAndReceipt($id);

        if (!in_array($validated['new_status'], ['cancelled'], true)) {
            $trimmedBankRef = trim((string) ($validated['bank_reference_no'] ?? ''));
            if ($trimmedBankRef !== '' && $this->isDuplicateBankReferenceNo($trimmedBankRef, (int) $receipt->id)) {
                return redirect()->back()
                    ->with('error', 'This reference number already exists.')
                    ->withErrors(['bank_reference_no' => 'This reference number already exists.'])
                    ->withInput();
            }
        }

        try {
            $this->realizationService->advanceStatus($receipt, $validated['new_status'], [
                'changed_by'              => auth()->id(),
                'realization_date'        => $validated['realization_date'] ?? now()->toDateString(),
                'remarks'                 => $validated['remarks'] ?? null,
                'penalty_amount'          => $validated['penalty_amount'] ?? 0,
                'company_bank_account_id' => $validated['company_bank_account_id'] ?? null,
                'bank_reference_no'       => $validated['bank_reference_no'] ?? null,
            ]);

            $label = Receipt::STATUSES[$validated['new_status']] ?? $validated['new_status'];
            $msg = $validated['new_status'] === 'cancelled'
                ? "🚫 Receipt #{$receipt->id} marked as Cancelled. Existing EMI installment due re-opened and Customer Receivable updated."
                : "Receipt #{$receipt->id} updated to: {$label}";

            return redirect()->route('cheque-realization.queue')->with('success', $msg);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Replace a PENDING / PDC / BOUNCED Cheque with a new Cheque linked to the same Receipt & Milestone.
     */
    public function replaceInstrument(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'new_cheque_no'           => ['required', 'string', 'max:100'],
            'new_bank_name'           => ['required', 'string', 'max:150'],
            'new_cheque_date'         => ['required', 'date'],
            'replacement_date'        => ['required', 'date'],
            'reason'                  => ['required', 'string', 'max:500'],
            'new_status'              => ['nullable', 'in:PENDING,PDC'],
            'company_bank_account_id' => ['nullable', 'exists:company_bank_accounts,id'],
            'installment_id'          => ['nullable', 'integer'],
        ], [
            'new_cheque_no.required'    => 'Please enter the New Cheque No.',
            'new_bank_name.required'    => 'Please enter the New Bank Name.',
            'new_cheque_date.required'  => 'Please select the New Cheque Date.',
            'replacement_date.required' => 'Please select the Replacement Date.',
            'reason.required'           => 'Please enter Reason / Remarks for replacing the cheque.',
        ]);

        [$oldCheque, ] = $this->resolveChequeAndReceipt($id);
        if (!$oldCheque) {
            return redirect()->back()->with('error', 'Cheque record not found for replacement.');
        }

        try {
            $newCheque = $this->realizationService->replaceCheque($oldCheque, array_merge($validated, [
                'changed_by' => auth()->id(),
            ]));

            return redirect()->route('cheque-realization.queue')->with(
                'success',
                "🔄 Cheque #{$oldCheque->cheque_no} marked REPLACED and new {$newCheque->status} Cheque #{$newCheque->cheque_no} created on Receipt #{$newCheque->receipt_id} (no duplicate receipt created)."
            );
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Export the filtered Cheque Clearance Queue or Realized Instruments register as mPDF.
     */
    public function exportPdf(Request $request, PdfExportService $pdf): Response
    {
        $scope = (string) $request->input('scope', 'queue');
        $isRealized = ($scope === 'realized');

        $chequeStatuses = \App\Models\ChequeStatus::where('is_active', 1)->get();
        $chequeStatusesMap = $this->buildChequeStatusesMap($chequeStatuses);

        if ($isRealized) {
            $query = Receipt::with([
                'companyBankAccount',
                'customer.sales.project',
                'project',
                'sale.project',
                'unit',
                'bank',
                'realizedBy',
                'realizationLogs.changedBy',
                'cheques.milestone',
                'cheques.replacedByCheque',
                'cheques.replacesCheque',
                'chequeReplacementLogs.performedBy',
            ])
                ->where('realization_status', 'realized')
                ->latest('receipt_date');

            $this->applyDateAndFyFilters($query, $request);
            $formatted = $this->formatReceipts($query->get(), $chequeStatusesMap);
        } else {
            Receipt::with(['bank', 'sale'])
                ->whereIn('realization_status', ['pending', 'cheque_in_hand', 'deposited', 'in_clearing', 'bounced', 'cancelled'])
                ->get()
                ->each(fn($r) => Cheque::ensureForReceipt($r));

            $chequeQuery = Cheque::with([
                'receipt.companyBankAccount',
                'receipt.customer.sales.project',
                'receipt.project',
                'receipt.sale.project',
                'receipt.unit',
                'receipt.bank',
                'receipt.realizedBy',
                'receipt.realizationLogs.changedBy',
                'milestone',
                'replacedByCheque',
                'replacesCheque',
                'companyBankAccount',
                'realizedByUser',
            ])
                ->whereIn('status', [
                    Cheque::STATUS_PENDING,
                    Cheque::STATUS_PDC,
                    Cheque::STATUS_BOUNCED,
                    Cheque::STATUS_REPLACED,
                    Cheque::STATUS_CANCELLED,
                ])
                ->latest('id');

            if ($request->filled('date_from')) {
                $chequeQuery->whereHas('receipt', fn($q) => $q->whereDate('receipt_date', '>=', $request->date_from));
            }
            if ($request->filled('date_to')) {
                $chequeQuery->whereHas('receipt', fn($q) => $q->whereDate('receipt_date', '<=', $request->date_to));
            }
            if (!$request->filled('date_from') && !$request->filled('date_to') && $request->filled('financial_year') && $request->financial_year !== 'All' && $request->financial_year !== 'Custom') {
                $parts = explode('-', (string) $request->financial_year);
                if (count($parts) === 2) {
                    $startYear = (int) $parts[0];
                    $endYear = strlen($parts[1]) === 2 ? ((int) substr((string) $startYear, 0, 2) * 100 + (int) $parts[1]) : (int) $parts[1];
                    $chequeQuery->whereHas('receipt', fn($q) => $q->whereBetween('receipt_date', ["{$startYear}-04-01", "{$endYear}-03-31"]));
                }
            }

            $formatted = $this->formatCheques($chequeQuery->get(), $chequeStatusesMap);
        }

        $projectFilter = $request->filled('project_id') ? (string) $request->input('project_id') : '';
        $customerFilter = $request->filled('customer_id') ? (string) $request->input('customer_id') : '';
        $bankFilter = $request->filled('company_bank_account_id') ? (string) $request->input('company_bank_account_id') : '';
        $statusFilter = $request->filled('status') ? (string) $request->input('status') : '';
        $modeFilter = $request->filled('payment_mode') ? (string) $request->input('payment_mode') : '';
        $dateFrom = $request->filled('date_from') ? (string) $request->input('date_from') : '';
        $dateTo = $request->filled('date_to') ? (string) $request->input('date_to') : '';

        $rows = array_values(array_filter($formatted, function (array $r) use (
            $projectFilter, $customerFilter, $bankFilter, $statusFilter, $modeFilter, $dateFrom, $dateTo
        ) {
            if ($projectFilter !== '' && (string) ($r['project_id'] ?? '') !== $projectFilter) {
                return false;
            }
            if ($customerFilter !== '' && (string) ($r['customer_id'] ?? '') !== $customerFilter) {
                return false;
            }
            if ($bankFilter !== '' && (string) ($r['company_bank_account_id'] ?? '') !== $bankFilter) {
                return false;
            }
            if ($statusFilter !== '' && ($r['realization_status'] ?? '') !== $statusFilter) {
                return false;
            }
            if ($modeFilter !== '' && ($r['payment_mode'] ?? '') !== $modeFilter) {
                return false;
            }
            if ($dateFrom !== '' && !empty($r['date']) && $r['date'] < $dateFrom) {
                return false;
            }
            if ($dateTo !== '' && !empty($r['date']) && $r['date'] > $dateTo) {
                return false;
            }
            return true;
        }));

        $allKpiReceipts = Receipt::with(['sale:id,project_id', 'unit:id,project_id', 'customer.sales:id,customer_id,project_id'])
            ->get(['id', 'sale_id', 'unit_id', 'customer_id', 'project_id', 'realization_status', 'amount'])
            ->map(fn($rec) => [
                'project_id'         => $rec->project_id ?? $rec->sale?->project_id ?? $rec->unit?->project_id ?? $rec->customer?->sales?->first()?->project_id,
                'realization_status' => strtolower((string) ($rec->realization_status ?? '')),
                'amount'             => (float) $rec->amount,
            ]);

        if ($projectFilter !== '') {
            $allKpiReceipts = $allKpiReceipts->filter(fn($rec) => (string) ($rec['project_id'] ?? '') === $projectFilter);
        }

        $pendingStatuses = ['pending', 'cheque_in_hand', 'deposited', 'in_clearing'];
        $inProgressStatuses = ['cheque_in_hand', 'deposited', 'in_clearing'];

        $pendingItems = $allKpiReceipts->filter(fn($rec) => in_array($rec['realization_status'], $pendingStatuses, true));
        $inProgressItems = $allKpiReceipts->filter(fn($rec) => in_array($rec['realization_status'], $inProgressStatuses, true));
        $realizedItems = $allKpiReceipts->filter(fn($rec) => $rec['realization_status'] === 'realized');
        $bouncedItems = $allKpiReceipts->filter(fn($rec) => $rec['realization_status'] === 'bounced');

        $grossRealized = (float) $realizedItems->sum('amount');
        $refundDeduct = $projectFilter === '' ? $this->getTotalCustomerRefunds() : 0.0;

        $kpis = [
            'pending_count'      => $pendingItems->count(),
            'pending_amount'     => (float) $pendingItems->sum('amount'),
            'in_progress_count'  => $inProgressItems->count(),
            'in_progress_amount' => (float) $inProgressItems->sum('amount'),
            'realized_count'     => $realizedItems->count(),
            'realized_amount'    => max(0.0, $grossRealized - $refundDeduct),
            'bounced_count'      => $bouncedItems->count(),
            'bounced_amount'     => (float) $bouncedItems->sum('amount'),
        ];

        $totalAmount = array_reduce($rows, fn(float $carry, array $r) => $carry + (float) ($r['amount'] ?? 0), 0.0);
        $project = $projectFilter !== '' ? \App\Models\Project::find($projectFilter) : null;
        $reportTitle = $isRealized ? 'REALIZED INSTRUMENTS REGISTER' : 'CHEQUE CLEARANCE QUEUE REGISTER';
        $filename = ($isRealized ? 'Realized_Instruments_' : 'Cheque_Clearance_Queue_') . date('Y_m_d') . '.pdf';

        return $pdf->streamView(
            'pdf.cheque_realization_register',
            [
                'rows'        => $rows,
                'kpis'        => $kpis,
                'totalAmount' => $totalAmount,
                'project'     => $project,
                'reportTitle' => $reportTitle,
            ],
            $filename,
            [
                'format'        => 'A4-L',
                'margin_left'   => 7,
                'margin_right'  => 7,
                'margin_top'    => 34,
                'margin_bottom' => 13,
            ]
        );
    }
}
