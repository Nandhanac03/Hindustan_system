<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use App\Models\CompanyBankAccount;
use App\Models\PaymentMode;
use App\Services\ChequeRealizationService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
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
        $query = Receipt::with(['companyBankAccount', 'customer.sales.project', 'project', 'sale.project', 'unit', 'bank', 'realizedBy', 'realizationLogs.changedBy'])
            ->whereIn('realization_status', ['pending', 'cheque_in_hand', 'deposited', 'in_clearing', 'bounced', 'cancelled'])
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
            'banks'
        ));
    }

    /**
     * Show realized instruments.
     */
    public function realizedReceipts(Request $request): View
    {
        $query = Receipt::with(['companyBankAccount', 'customer.sales.project', 'project', 'sale.project', 'unit', 'bank', 'realizedBy', 'realizationLogs.changedBy'])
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
            'banks'
        ));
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
                'sale_id'                     => $saleId,
                'receipt_no'                  => $r->receipt_no ?? ('RV/2025-26/' . str_pad((string)$r->id, 6, '0', STR_PAD_LEFT)),
                'ref'                         => $r->reference_no ?: ('REC-' . str_pad((string)$r->id, 5, '0', STR_PAD_LEFT)),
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
                'customer_bank'               => $custBank,
                'drawee_bank'                 => $custBank ?: '—',
                'cheque_date'                 => $r->cheque_date?->format('Y-m-d'),
                'cheque_date_formatted'       => $r->cheque_date?->format('d M Y') ?? '—',
                'amount'                      => (float)$r->amount,
                'payment_mode'                => $r->payment_mode ?: 'Cheque',
                'realization_status'          => $r->realization_status ?? 'pending',
                'status_display_name'         => $statusName,
                'status_badge_classes'        => $badgeClasses,
                'status_icon'                 => $icons[$r->realization_status] ?? '•',
                'remarks'                     => $cleanRemarks ?: ($r->remarks ?: '—'),
                'remarksText'                 => $remarksText,
                'bank_reference_no'           => $bankRef,
                'realized_at'                 => $r->realized_at?->format('d M Y, h:i A') ?? null,
                'realized_by'                 => $r->realizedBy?->name ?? null,
                'is_terminal'                 => $isTerminal,
                'reopened_emi_id'             => $reopenedEmiId,
                'reopened_emi_label'          => $reopenedEmiLabel,
                'reopened_emi_due_date'       => $reopenedEmiDueDate,
                'logs'                        => $logs,
            ];
        })->values()->all();
    }

    /**
     * Show realization process details screen.
     */
    public function showRealizationProcess(Request $request, int $id): View
    {
        $receipt = Receipt::with(['companyBankAccount', 'customer', 'project', 'bank'])
            ->findOrFail($id);

        $companyBankAccounts = CompanyBankAccount::orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        $chequeStatuses = \App\Models\ChequeStatus::where('is_active', 1)->get();

        return view('cheque-realization.detail', compact('receipt', 'companyBankAccounts', 'chequeStatuses'));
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

        $receipt = Receipt::findOrFail($id);

        // Validation: Check if there are older pending cheques for the same customer
        $olderPendingCheque = Receipt::where('customer_id', $receipt->customer_id)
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
            ]);

            $bankName = $receipt->companyBankAccount?->bank_name ?? 'Company Bank Account';
            $amount   = number_format((float) $receipt->amount, 2);

            return redirect()->route('treasury.dashboard')->with(
                'success',
                "✅ Receipt #{$id} Realized! ₹{$amount} credited to {$bankName}. Treasury balance updated."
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

        $receipt = Receipt::findOrFail($id);

        try {
            $this->realizationService->markBounced($receipt, [
                'changed_by'       => auth()->id(),
                'realization_date' => $validated['realization_date'] ?? now()->toDateString(),
                'remarks'          => $validated['remarks'],
                'penalty_amount'   => $validated['penalty_amount'] ?? 0,
            ]);

            return redirect()->route('cheque-realization.queue')->with(
                'success',
                "❌ Receipt #{$id} marked as Bounced. Existing EMI installment due re-opened and Customer Receivable updated."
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

        $receipt = Receipt::findOrFail($id);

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
                ? "🚫 Receipt #{$id} marked as Cancelled. Existing EMI installment due re-opened and Customer Receivable updated."
                : "Receipt #{$id} updated to: {$label}";

            return redirect()->route('cheque-realization.queue')->with('success', $msg);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Replace a Bounced / Cancelled Cheque with a New Cheque / Payment & Update the Existing EMI Record
     */
    public function replaceInstrument(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'reference_no'            => ['required', 'string', 'max:100'],
            'new_due_date'            => ['required', 'date'],
            'receipt_date'            => ['nullable', 'date'],
            'payment_mode'            => ['required', 'string', 'max:100'],
            'penalty_amount'          => ['nullable', 'numeric', 'min:0'],
            'amount'                  => ['nullable', 'numeric', 'min:0.01'],
            'drawee_bank'             => ['nullable', 'string', 'max:150'],
            'company_bank_account_id' => ['nullable', 'exists:company_bank_accounts,id'],
            'installment_id'          => ['nullable', 'integer'],
            'remarks'                 => ['nullable', 'string', 'max:500'],
        ], [
            'reference_no.required' => 'Please enter the new Cheque / Reference No.',
            'new_due_date.required' => 'Please select the new EMI Due Date / Cheque Date.',
        ]);

        $receipt = Receipt::findOrFail($id);

        try {
            $updated = $this->realizationService->replaceInstrument($receipt, array_merge($validated, [
                'changed_by' => auth()->id(),
            ]));

            $penalty = (float)($validated['penalty_amount'] ?? 0);
            $penaltyMsg = $penalty > 0 ? " (including ₹" . number_format($penalty, 2) . " bank penalty/bounce charges applied to account)" : "";

            return redirect()->route('cheque-realization.queue')->with(
                'success',
                "🔄 Replacement instrument #{$updated->reference_no} recorded{$penaltyMsg}. Existing EMI updated with new due date and re-queued for clearance."
            );
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
