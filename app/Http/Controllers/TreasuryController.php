<?php

namespace App\Http\Controllers;

use App\Models\CompanyBankAccount;
use App\Models\Receipt;
use App\Services\PdfExportService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\Paginator;

class TreasuryController extends Controller
{
    /**
     * Show the treasury dashboard.
     */
    public function exportPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $projectId = trim((string) ($payload['project_id'] ?? $request->input('project_id', '')));
        $project = ($projectId !== '' && $projectId !== 'all')
            ? \App\Models\Project::find($projectId)
            : null;

        $selectedProj = (string) ($payload['selectedProj'] ?? $project?->name ?? 'All Projects');
        $selectedBankLabel = (string) ($payload['selectedBankLabel'] ?? 'All Bank Accounts');
        $selectedContractor = (string) ($payload['selectedContractor'] ?? 'All Contractors');
        $selectedVendor = (string) ($payload['selectedVendor'] ?? 'All Vendors');

        $directoryRows = is_array($payload['directoryRows'] ?? null) ? $payload['directoryRows'] : [];
        $directoryTotals = is_array($payload['directoryTotals'] ?? null) ? $payload['directoryTotals'] : [];
        $txnRows = is_array($payload['txnRows'] ?? null) ? $payload['txnRows'] : [];
        $txnTotals = is_array($payload['txnTotals'] ?? null) ? $payload['txnTotals'] : [];

        $reportTitle = $selectedBankLabel !== 'All Bank Accounts'
            ? strtoupper($selectedBankLabel) . ' - TREASURY & BANK STATEMENT'
            : 'TREASURY & BANK STATEMENT';

        $filterParts = [
            'Bank: ' . $selectedBankLabel,
            'Contractor: ' . $selectedContractor,
            'Vendor: ' . $selectedVendor,
            'Accounts: ' . count($directoryRows),
            'Entries: ' . count($txnRows),
        ];

        $baseFilename = (string) ($payload['baseFilename'] ?? 'Treasury_Bank_Statement');
        $filename = $baseFilename . '_' . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.treasury_statement', [
            'directoryRows' => $directoryRows,
            'directoryTotals' => $directoryTotals,
            'txnRows' => $txnRows,
            'txnTotals' => $txnTotals,
            'project' => $project,
            'projectName' => $selectedProj,
            'reportTitle' => $reportTitle,
            'filterSummary' => implode('  |  ', $filterParts),
        ], $filename, [
            'format' => 'A4-L',
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 34,
            'margin_bottom' => 13,
            'download' => $request->boolean('download'),
        ]);
    }

 public function dashboard(Request $request): View|JsonResponse
    {
        $projects = \App\Models\Project::orderBy('name')->get(['id', 'name', 'is_active']);
        $contractors = \App\Models\Payee::where('type', 'Contractor')->orderBy('name')->get(['id', 'name']);
        $vendors = \App\Models\Vendor::orderBy('name')->get(['id', 'name']);

        $defaultProject = $projects->firstWhere('is_active', true) ?? $projects->first();
        $defaultProjectId = $defaultProject ? (string) $defaultProject->id : '';

        $rawProjectId = $request->has('project_id')
            ? (string) $request->query('project_id', '')
            : $defaultProjectId;
        $selectedProjectId = ($rawProjectId === 'all') ? '' : $rawProjectId;

        $selectedContractorId  = trim((string) $request->query('contractor_id', ''));
        $selectedVendorId      = trim((string) $request->query('vendor_id', ''));
        $selectedBankAccountId = trim((string) $request->query('bank_account_id', ''));
        $hasPartyFilter        = ($selectedContractorId !== '' || $selectedVendorId !== '');

        $matchesProject = function (?int $pid) use ($selectedProjectId): bool {
            if ($selectedProjectId === '') {
                return true;
            }
            return $pid !== null && (string) $pid === (string) $selectedProjectId;
        };

        $resolveReceiptProjectId = function (Receipt $r): ?int {
            return $r->project_id
                ?? $r->sale?->project_id
                ?? $r->sale?->unit?->project_id
                ?? $r->unit?->project_id
                ?? $r->customer?->sales?->first()?->project_id;
        };

        $bankAccounts = CompanyBankAccount::orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        $totalBalance = (float) $bankAccounts->sum('current_balance');
        $availableBalance = (float) $bankAccounts->where('status', '!=', 'inactive')->sum('current_balance');
        if ($availableBalance <= 0) {
            $availableBalance = $totalBalance;
        }

        $pendingStatuses = ['pending', 'cheque_in_hand', 'deposited', 'in_clearing'];

        $allScopedReceiptsRaw = Receipt::with(['customer.sales.unit', 'sale.unit', 'unit', 'companyBankAccount', 'realizationLogs'])
            ->get();

        $scopedReceipts = $selectedProjectId !== ''
            ? $allScopedReceiptsRaw->filter(fn (Receipt $r) => $matchesProject($resolveReceiptProjectId($r)))->values()
            : $allScopedReceiptsRaw;

        if ($selectedBankAccountId !== '') {
            $scopedReceipts = $scopedReceipts
                ->filter(fn (Receipt $r) => (string) $r->company_bank_account_id === (string) $selectedBankAccountId)
                ->values();
        }

        $refundsByBank    = $this->getCustomerRefundsByBankAccount($selectedProjectId);
        $totalRefundsPaid = $selectedBankAccountId !== ''
            ? (float) ($refundsByBank[$selectedBankAccountId] ?? $refundsByBank[(int) $selectedBankAccountId] ?? 0.0)
            : $this->getTotalCustomerRefunds($selectedProjectId);

        $allPartnerContributionsQuery = \App\Models\PartnerContribution::with(['partner', 'project', 'companyBankAccount', 'paymentMode'])
            ->whereNotNull('company_bank_account_id')
            ->where(function ($q) {
                $q->where('is_historical', false)->orWhereNull('is_historical');
            })
            ->when($selectedProjectId !== '', function ($q) use ($selectedProjectId) {
                $q->where('project_id', $selectedProjectId);
            })
            ->when($selectedBankAccountId !== '', function ($q) use ($selectedBankAccountId) {
                $q->where('company_bank_account_id', $selectedBankAccountId);
            })
            ->orderByDesc('contribution_date')
            ->orderByDesc('id')
            ->get();

        // Pending Instruments Pipeline (Waiting for Realization)
        $pendingReceipts    = $scopedReceipts->whereIn('realization_status', $pendingStatuses);
        $totalPendingCount  = $pendingReceipts->count();
        $totalPendingAmount = (float) $pendingReceipts->sum('amount');

        // Realized Metrics
        $realizedReceipts    = $scopedReceipts->where('realization_status', 'realized');
        $totalRealizedCount  = $realizedReceipts->count();
        $grossRealizedAmount = (float) $realizedReceipts->sum('amount');
        $totalRealizedAmount = max(0.00, $grossRealizedAmount - $totalRefundsPaid);

        // Today's Realized
        $todayRealizedReceipts = $realizedReceipts->filter(fn (Receipt $r) => $r->realized_at && Carbon::parse($r->realized_at)->isToday());
        $todayRealizedCount    = $todayRealizedReceipts->count();
        $todayRealizedAmount   = (float) $todayRealizedReceipts->sum('amount');

        // Bounced / Attention Required
        $bouncedReceipts = $scopedReceipts->where('realization_status', 'bounced');
        $bouncedCount    = $bouncedReceipts->count();
        $bouncedAmount   = (float) $bouncedReceipts->sum('amount');

        // Populate per-bank metrics (Receipts + Partner Contributions)
        foreach ($bankAccounts as $account) {
            $bankRealized = $realizedReceipts->where('company_bank_account_id', $account->id);
            $rcptCount = $bankRealized->count();
            $rcptSum   = (float) $bankRealized->sum('amount');

            $bankPc  = $allPartnerContributionsQuery->where('company_bank_account_id', $account->id);
            $pcCount = $bankPc->count();
            $pcSum   = (float) $bankPc->sum('amount');

            $bankRefund = (float) ($refundsByBank[$account->id] ?? 0.0);
            $account->refund_sum = $bankRefund;
            $account->realized_count = $rcptCount + $pcCount;
            $account->gross_realized_sum = $rcptSum + $pcSum;
            $account->realized_sum = max(0.00, ($rcptSum + $pcSum) - $bankRefund);

            $bankPending = $pendingReceipts->where('company_bank_account_id', $account->id);
            $account->pending_count = $bankPending->count();
            $account->pending_sum   = (float) $bankPending->sum('amount');
        }

        // Fetch recent transactions (Credits: Realized Receipts & Partner Contributions, Debits: RA Bill & Site Expense Payments)
        $recentTransactions = [];
        $allRecentTxns = [];

        $allReceipts = $realizedReceipts
            ->sortByDesc(function (Receipt $r) {
                $dt = $r->realized_at ? Carbon::parse($r->realized_at)->timestamp : 0;
                return [$dt, $r->id];
            })
            ->values();

        foreach ($allReceipts as $receipt) {
            $acc = $receipt->companyBankAccount;
            $realizedAt = $receipt->realized_at ? Carbon::parse($receipt->realized_at) : ($receipt->receipt_date ? Carbon::parse($receipt->receipt_date) : null);
            
            $log = $receipt->realizationLogs->first();
            $bankRef = $log?->bank_reference_no ?? $receipt->reference_no;

            $txn = [
                'id' => 'rcpt_' . $receipt->id,
                'date' => $realizedAt ? $realizedAt->format('d/m/Y') : '—',
                'raw_date' => $realizedAt ? $realizedAt->timestamp : 0,
                'datetime_formatted' => $realizedAt ? $realizedAt->format('d M Y, h:i A') : '—',
                'voucher_no' => $receipt->receipt_no ?? ('RV/2025-26/' . str_pad((string)$receipt->id, 6, '0', STR_PAD_LEFT)),
                'customer_name' => $receipt->customer?->name ?? 'Direct Customer',
                'customer_phone' => $receipt->customer?->phone ?? '',
                'narration' => 'Realized from ' . ($receipt->customer?->name ?? 'Customer') . ' (' . ($receipt->payment_mode ?? 'Instrument') . ' ' . ($receipt->reference_no ?? '') . ')',
                'payment_mode' => $receipt->payment_mode ?: 'Cheque',
                'cheque_no' => $receipt->reference_no ?: '—',
                'drawee_bank' => $receipt->drawee_bank ?: '—',
                'bank_ref_no' => $bankRef ?: '—',
                'bank_name' => $acc?->bank_name ?? 'Treasury',
                'bank_account_id' => $receipt->company_bank_account_id,
                'type' => 'Credit',
                'amount' => (float)$receipt->amount,
                'balance' => (float)($acc?->current_balance ?? 0),
                'remarks' => $receipt->remarks ?: ($log?->remarks ?? '')
            ];

            $allRecentTxns[] = $txn;
            if ($receipt->company_bank_account_id) {
                $recentTransactions[$receipt->company_bank_account_id][] = $txn;
            }
        }

        // Inward Credit: Partner Contributions
        $allPartnerContributions = $allPartnerContributionsQuery;

        foreach ($allPartnerContributions as $pc) {
            $acc = $pc->companyBankAccount;
            $cDate = $pc->contribution_date ? Carbon::parse($pc->contribution_date) : Carbon::parse($pc->created_at);
            $partnerName = $pc->partner?->name ?? 'Partner';
            $projectName = $pc->project?->name ? (' - ' . $pc->project->name) : '';

            $pcTxn = [
                'id' => 'pc_' . $pc->id,
                'date' => $cDate ? $cDate->format('d/m/Y') : '—',
                'raw_date' => $cDate ? $cDate->timestamp : 0,
                'datetime_formatted' => $cDate ? $cDate->format('d M Y') : '—',
                'voucher_no' => 'PRTC/' . str_pad((string)$pc->id, 5, '0', STR_PAD_LEFT),
                'customer_name' => $partnerName . ' (Partner Contribution' . $projectName . ')',
                'customer_phone' => '',
                'narration' => 'Partner Contribution from ' . $partnerName . ($pc->project?->name ? (' (' . $pc->project->name . ')') : ''),
                'payment_mode' => $pc->paymentMode?->name ?? 'Bank Transfer',
                'cheque_no' => $pc->reference_no ?: '—',
                'drawee_bank' => '—',
                'bank_ref_no' => $pc->reference_no ?: '—',
                'bank_name' => $acc?->bank_name ?? 'Treasury',
                'bank_account_id' => $pc->company_bank_account_id,
                'type' => 'Credit',
                'amount' => (float)$pc->amount,
                'balance' => (float)($acc?->current_balance ?? 0),
                'remarks' => $pc->remarks ?: ('Partner Contribution from ' . $partnerName)
            ];

            $allRecentTxns[] = $pcTxn;
            if ($pc->company_bank_account_id) {
                $recentTransactions[$pc->company_bank_account_id][] = $pcTxn;
            }
        }

        // Outward Debits: RA Bill Payments
        $allRaPayments = \App\Models\RaBillPayment::with(['raBill.contractor', 'companyBankAccount', 'voucher'])
            ->where(function ($q) {
                $q->where('is_historical', false)->orWhereNull('is_historical');
            })
            ->whereNotNull('company_bank_account_id')
            ->when($selectedProjectId !== '', function ($q) use ($selectedProjectId) {
                $q->whereHas('raBill', fn($rq) => $rq->where('project_id', $selectedProjectId));
            })
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        foreach ($allRaPayments as $raPay) {
            $acc = $raPay->companyBankAccount;
            $payDate = $raPay->payment_date ? Carbon::parse($raPay->payment_date) : null;
            $contractorName = $raPay->raBill?->contractor?->name ?? 'Contractor';
            $vNo = $raPay->voucher?->voucher_number ?? ('PAY/' . str_pad((string)$raPay->id, 5, '0', STR_PAD_LEFT));

            $debitTxn = [
                'id' => 'ra_' . $raPay->id,
                'contractor_id' => $raPay->raBill?->contractor_id,
                'date' => $payDate ? $payDate->format('d/m/Y') : '—',
                'raw_date' => $payDate ? $payDate->timestamp : 0,
                'datetime_formatted' => $payDate ? $payDate->format('d M Y') : '—',
                'voucher_no' => $vNo,
                'customer_name' => $contractorName . ' (RA Bill #' . ($raPay->raBill?->ra_bill_number ?: ($raPay->ra_bill_id ?? '')) . ')',
                'customer_phone' => '',
                'narration' => $raPay->voucher?->narration ?: ('Payment to ' . $contractorName . ' (RA Bill)'),
                'payment_mode' => str_replace('_', ' ', $raPay->payment_mode ?: 'Bank Transfer'),
                'cheque_no' => $raPay->reference_no ?: '—',
                'drawee_bank' => '—',
                'bank_ref_no' => $raPay->reference_no ?: '—',
                'bank_name' => $acc?->bank_name ?? 'Treasury',
                'bank_account_id' => $raPay->company_bank_account_id,
                'type' => 'Debit',
                'amount' => (float)$raPay->paid_amount,
                'balance' => (float)($acc?->current_balance ?? 0),
                'remarks' => $raPay->remarks ?: 'RA Bill Payment'
            ];

            $allRecentTxns[] = $debitTxn;
            if ($raPay->company_bank_account_id) {
                $recentTransactions[$raPay->company_bank_account_id][] = $debitTxn;
            }
        }

        // Outward Debits: Site Expense Payments
        $allSiteExpenses = \App\Models\SiteExpensePayment::with(['companyBankAccount', 'siteExpense.vendor', 'siteExpense.payee', 'voucher'])
            ->whereNotNull('company_bank_account_id')
            ->where(function ($q) {
                $q->where('is_historical', false)->orWhereNull('is_historical');
            })
            ->when($selectedProjectId !== '', function ($q) use ($selectedProjectId) {
                $q->whereHas('siteExpense', fn($sq) => $sq->where('project_id', $selectedProjectId));
            })
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        foreach ($allSiteExpenses as $sep) {
            $acc = $sep->companyBankAccount;
            $payDate = $sep->payment_date ? Carbon::parse($sep->payment_date) : null;
            $payeeName = $sep->siteExpense?->vendor?->name
                ?: ($sep->siteExpense?->payee?->name
                ?: ($sep->siteExpense?->casual_payee_name ?: 'Site Expense'));
            $sepVno = $sep->voucher?->voucher_number ?? ($sep->siteExpense?->voucher_number ?? ('EXP/' . str_pad((string)$sep->id, 5, '0', STR_PAD_LEFT)));

            $sepTxn = [
                'id' => 'sep_' . $sep->id,
                'vendor_id' => $sep->siteExpense?->vendor_id,
                'contractor_id' => $sep->siteExpense?->payee_id,
                'date' => $payDate ? $payDate->format('d/m/Y') : '—',
                'raw_date' => $payDate ? $payDate->timestamp : 0,
                'datetime_formatted' => $payDate ? $payDate->format('d M Y') : '—',
                'voucher_no' => $sepVno,
                'customer_name' => $payeeName . ' (Site Expense)',
                'customer_phone' => '',
                'narration' => $sep->siteExpense?->narration ?: ('Site Expense Payment to ' . $payeeName),
                'payment_mode' => str_replace('_', ' ', $sep->payment_mode ?: 'Bank Transfer'),
                'cheque_no' => $sep->reference_no ?: '—',
                'drawee_bank' => '—',
                'bank_ref_no' => $sep->reference_no ?: '—',
                'bank_name' => $acc?->bank_name ?? 'Treasury',
                'bank_account_id' => $sep->company_bank_account_id,
                'type' => 'Debit',
                'amount' => (float)$sep->paid_amount,
                'balance' => (float)($acc?->current_balance ?? 0),
                'remarks' => $sep->remarks ?: 'Site Expense Payment'
            ];

            $allRecentTxns[] = $sepTxn;
            if ($sep->company_bank_account_id) {
                $recentTransactions[$sep->company_bank_account_id][] = $sepTxn;
            }
        }

        // Helper maps to resolve project_id on Contra and Payment vouchers
        $saleProjectMap = \App\Models\Sale::pluck('project_id', 'id')->all();
        $partnerAllocProjMap = \App\Models\PartnerAllocation::whereNotNull('voucher_id')->pluck('project_id', 'voucher_id')->all();
        $pettyBoxProjByVoucher = DB::table('petty_cash_transactions')
            ->join('petty_cash_boxes', 'petty_cash_transactions.petty_cash_box_id', '=', 'petty_cash_boxes.id')
            ->whereNotNull('petty_cash_transactions.voucher_id')
            ->pluck('petty_cash_boxes.project_id', 'petty_cash_transactions.voucher_id')
            ->all();
        $brokerageProjByBroker = \App\Models\Brokerage::with('sale')
            ->get()
            ->groupBy('broker_id')
            ->map(function ($rows) {
                $paid = $rows->first(fn($b) => (float)$b->paid_amount > 0 && $b->sale?->project_id);
                return ($paid ?? $rows->first(fn($b) => $b->sale?->project_id))?->sale?->project_id;
            })
            ->all();

        $resolveVoucherProjectId = function ($v, ?array $refData = null) use ($projects, $saleProjectMap, $partnerAllocProjMap, $pettyBoxProjByVoucher, $brokerageProjByBroker): ?int {
            if (isset($partnerAllocProjMap[$v->id])) {
                return (int) $partnerAllocProjMap[$v->id];
            }
            if (isset($pettyBoxProjByVoucher[$v->id])) {
                return (int) $pettyBoxProjByVoucher[$v->id];
            }
            if ($refData && !empty($refData['allocations']) && is_array($refData['allocations'])) {
                foreach ($refData['allocations'] as $alloc) {
                    if (!empty($alloc['target_id']) && isset($saleProjectMap[(int)$alloc['target_id']])) {
                        return (int) $saleProjectMap[(int)$alloc['target_id']];
                    }
                }
            }
            if (preg_match('/^pv-broker-(\d+)/i', $v->voucher_number ?? '', $bm)) {
                $bId = (int) $bm[1];
                if (isset($brokerageProjByBroker[$bId])) {
                    return (int) $brokerageProjByBroker[$bId];
                }
            }
            if ($v->narration) {
                foreach ($projects as $projItem) {
                    if ($projItem->name && stripos($v->narration, $projItem->name) !== false) {
                        return (int) $projItem->id;
                    }
                }
            }
            return null;
        };

        // Contra Vouchers: Bank Cash Withdrawals & Bank-to-Bank Transfers
        $allContraVouchers = \App\Models\Voucher::where('type', 'Contra')
            ->with(['lines.account'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        // Helper to match a chart of account or bank id to a CompanyBankAccount
        $resolveBank = function ($bankId, $chartAcc) use ($bankAccounts) {
            if ($bankId) {
                $found = $bankAccounts->firstWhere('id', $bankId);
                if ($found) return $found;
            }
            if ($chartAcc) {
                $accName = strtolower($chartAcc->name ?? '');
                foreach ($bankAccounts as $ba) {
                    $bName = strtolower($ba->bank_name ?? '');
                    if ($bName && (str_contains($accName, $bName) || str_contains($bName, $accName))) {
                        return $ba;
                    }
                    if ($ba->account_number && str_contains($accName, (string)$ba->account_number)) {
                        return $ba;
                    }
                }
            }
            return null;
        };

        foreach ($allContraVouchers as $cv) {
            if ($selectedProjectId !== '') {
                $cvRef = null;
                if ($cv->reference_no && (str_starts_with(trim($cv->reference_no), '{') || str_starts_with(trim($cv->reference_no), '['))) {
                    $cvRef = json_decode(trim($cv->reference_no), true);
                }
                if (!$matchesProject($resolveVoucherProjectId($cv, is_array($cvRef) ? $cvRef : null))) {
                    continue;
                }
            }
            $cvDate = $cv->date ? Carbon::parse($cv->date) : Carbon::parse($cv->created_at);
            $creditLine = $cv->lines->firstWhere('credit', '>', 0);
            $debitLine = $cv->lines->firstWhere('debit', '>', 0);

            $amount = (float)($creditLine?->credit ?? $debitLine?->debit ?? 0);
            if ($amount <= 0) continue;

            $sourceBank = $resolveBank($cv->company_bank_account_id, $creditLine?->account);
            $destBank = $resolveBank(null, $debitLine?->account);

            $narrationLower = strtolower($cv->narration ?? '');
            $isBankTransfer = $destBank || str_contains($narrationLower, 'bank transfer') || str_contains($narrationLower, 'inter-bank') || str_contains($narrationLower, 'internal transfer');

            // 1. Source Account Record (Debit / Outflow from Source Bank)
            if ($sourceBank) {
                $sourceTitle = $destBank 
                    ? 'Transfer to ' . $destBank->bank_name . ' (Contra Transfer)' 
                    : ($isBankTransfer ? 'Internal Contra Bank Transfer' : 'Petty Cash Box (Bank Cash Withdrawal)');

                $sourceNarration = $cv->narration 
                    ?: ($destBank ? 'Internal Bank Transfer to ' . $destBank->bank_name : 'Cash Withdrawal from Bank into Petty Cash Box');

                $contraSourceTxn = [
                    'id' => 'contra_out_' . $cv->id,
                    'date' => $cvDate ? $cvDate->format('d/m/Y') : '—',
                    'raw_date' => $cvDate ? $cvDate->timestamp : 0,
                    'datetime_formatted' => $cvDate ? $cvDate->format('d M Y') : '—',
                    'voucher_no' => $cv->voucher_number,
                    'customer_name' => $sourceTitle,
                    'customer_phone' => '',
                    'narration' => $sourceNarration,
                    'payment_mode' => 'CONTRA',
                    'cheque_no' => $cv->reference_no ?: '—',
                    'drawee_bank' => '—',
                    'bank_ref_no' => $cv->reference_no ?: $cv->voucher_number,
                    'bank_name' => $sourceBank->bank_name,
                    'bank_account_id' => $sourceBank->id,
                    'type' => 'Debit',
                    'amount' => $amount,
                    'balance' => (float)($sourceBank->current_balance ?? 0),
                    'remarks' => $cv->narration ?: $sourceTitle
                ];

                $allRecentTxns[] = $contraSourceTxn;
                $recentTransactions[$sourceBank->id][] = $contraSourceTxn;
            }

            // 2. Destination Account Record (Credit / Inflow to Destination Bank for inter-bank transfers)
            if ($destBank && (!$sourceBank || $destBank->id !== $sourceBank->id)) {
                $destTitle = $sourceBank 
                    ? 'Transfer from ' . $sourceBank->bank_name . ' (Contra Receipt)' 
                    : 'Internal Contra Bank Receipt';

                $destNarration = $cv->narration 
                    ?: ($sourceBank ? 'Internal Bank Transfer received from ' . $sourceBank->bank_name : 'Internal Contra Transfer Inflow');

                $contraDestTxn = [
                    'id' => 'contra_in_' . $cv->id,
                    'date' => $cvDate ? $cvDate->format('d/m/Y') : '—',
                    'raw_date' => $cvDate ? $cvDate->timestamp : 0,
                    'datetime_formatted' => $cvDate ? $cvDate->format('d M Y') : '—',
                    'voucher_no' => $cv->voucher_number,
                    'customer_name' => $destTitle,
                    'customer_phone' => '',
                    'narration' => $destNarration,
                    'payment_mode' => 'CONTRA',
                    'cheque_no' => $cv->reference_no ?: '—',
                    'drawee_bank' => '—',
                    'bank_ref_no' => $cv->reference_no ?: $cv->voucher_number,
                    'bank_name' => $destBank->bank_name,
                    'bank_account_id' => $destBank->id,
                    'type' => 'Credit',
                    'amount' => $amount,
                    'balance' => (float)($destBank->current_balance ?? 0),
                    'remarks' => $cv->narration ?: $destTitle
                ];

                $allRecentTxns[] = $contraDestTxn;
                $recentTransactions[$destBank->id][] = $contraDestTxn;
            }
        }

        // Outward Debits: Payment Vouchers (Bank Loan EMIs, Prepayments, Broker Commission, Partner Distributions, Customer Refunds, etc.)
        $excludedDashboardVoucherIds = array_filter(array_merge(
            $allRaPayments->pluck('voucher_id')->filter()->all(),
            $allSiteExpenses->pluck('voucher_id')->filter()->all()
        ));

        $partnerAllocBankMap = \App\Models\PartnerAllocation::whereNotNull('voucher_id')->pluck('company_bank_account_id', 'voucher_id')->all();
        $allPaymentVouchers = \App\Models\Voucher::where('type', 'Payment')
            ->where('narration', 'not like', '%[Historical]%')
            ->when(!empty($excludedDashboardVoucherIds), function ($q) use ($excludedDashboardVoucherIds) {
                $q->whereNotIn('id', $excludedDashboardVoucherIds);
            })
            ->where(function ($q) use ($partnerAllocBankMap) {
                $q->whereNotNull('company_bank_account_id')
                  ->orWhere('voucher_number', 'LIKE', 'PY-REF-%')
                  ->orWhere('voucher_number', 'LIKE', 'PY-PTR-%')
                  ->orWhere('narration', 'LIKE', '%Customer Refund%')
                  ->when(!empty($partnerAllocBankMap), fn($sub) => $sub->orWhereIn('id', array_keys($partnerAllocBankMap)));
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        foreach ($allPaymentVouchers as $pv) {
            $bankAccId = $pv->company_bank_account_id;
            $refData = null;
            $chequeNo = '—';

            if ($pv->reference_no) {
                $trimmedRef = trim($pv->reference_no);
                if (str_starts_with($trimmedRef, '{') || str_starts_with($trimmedRef, '[')) {
                    $refData = json_decode($trimmedRef, true);
                    if (is_array($refData)) {
                        if (!empty($refData['reference_no'])) {
                            $chequeNo = $refData['reference_no'];
                        } elseif (!empty($refData['cheque_no'])) {
                            $chequeNo = $refData['cheque_no'];
                        }
                    }
                } else {
                    $chequeNo = $pv->reference_no;
                }
            }

            if ($selectedProjectId !== '' && !$matchesProject($resolveVoucherProjectId($pv, is_array($refData) ? $refData : null))) {
                continue;
            }

            if (!$bankAccId && is_array($refData) && !empty($refData['company_bank_account_id'])) {
                $bankAccId = (int) $refData['company_bank_account_id'];
            }
            if (!$bankAccId && isset($partnerAllocBankMap[$pv->id])) {
                $bankAccId = (int) $partnerAllocBankMap[$pv->id];
            }

            $acc = $bankAccounts->firstWhere('id', $bankAccId);
            $pvDate = $pv->date ? Carbon::parse($pv->date) : Carbon::parse($pv->created_at);

            $amount = (float)(\App\Models\VoucherLine::where('voucher_id', $pv->id)->where('credit', '>', 0)->value('credit')
                     ?? \App\Models\VoucherLine::where('voucher_id', $pv->id)->sum('debit'));

            if ($amount <= 0 && is_array($refData) && isset($refData['allocations'][0]['amount'])) {
                $amount = (float) $refData['allocations'][0]['amount'];
            }

            $narrationLower = strtolower($pv->narration ?? '');
            $vNoLower = strtolower($pv->voucher_number ?? '');

            // Dynamically classify the payment voucher
            if (str_starts_with($vNoLower, 'py-ref-') || str_contains($narrationLower, 'customer refund') || str_contains($narrationLower, 'booking cancellation refund')) {
                $customerName = 'Customer Refund Payout';
                $paymentMode = (is_array($refData) && !empty($refData['payment_mode'])) 
                    ? strtoupper(explode(' (', $refData['payment_mode'])[0]) 
                    : 'BANK TRANSFER';
            } elseif (str_starts_with($vNoLower, 'pay-loan-payoff-') || str_contains($narrationLower, 'prepayment') || str_contains($narrationLower, 'foreclosure')) {
                $customerName = str_contains($narrationLower, 'foreclosure') ? 'Bank Loan Foreclosure' : 'Bank Loan Prepayment';
                $paymentMode = 'BANK TRANSFER';
            } elseif (str_starts_with($vNoLower, 'pay-loan-') || str_contains($narrationLower, 'bank loan') || str_contains($narrationLower, 'loan emi')) {
                $customerName = 'Bank Loan EMI Repayment';
                $paymentMode = 'BANK TRANSFER';
            } elseif (str_starts_with($vNoLower, 'pv-broker-') || str_contains($narrationLower, 'broker')) {
                $customerName = 'Broker Commission Payout';
                $paymentMode = 'BANK TRANSFER';
            } elseif (str_starts_with($vNoLower, 'py-ptr-') || str_starts_with($vNoLower, 'pv-partner-') || str_contains($narrationLower, 'partner') || str_contains($narrationLower, 'allocation')) {
                $customerName = 'Partner Profit Distribution';
                $paymentMode = 'BANK TRANSFER';
            } else {
                $customerName = $pv->narration ? \Illuminate\Support\Str::limit($pv->narration, 45) : 'Payment Voucher';
                $paymentMode = 'BANK TRANSFER';
            }

            $paymentTxn = [
                'id' => 'payment_v_' . $pv->id,
                'date' => $pvDate ? $pvDate->format('d/m/Y') : '—',
                'raw_date' => $pvDate ? $pvDate->timestamp : 0,
                'datetime_formatted' => $pvDate ? $pvDate->format('d M Y') : '—',
                'voucher_no' => $pv->voucher_number,
                'customer_name' => $customerName,
                'customer_phone' => '',
                'narration' => $pv->narration ?: $customerName,
                'payment_mode' => $paymentMode,
                'cheque_no' => $chequeNo,
                'drawee_bank' => '—',
                'bank_ref_no' => $pv->voucher_number,
                'bank_name' => $acc?->bank_name ?? 'Treasury',
                'bank_account_id' => $bankAccId,
                'type' => 'Debit',
                'amount' => $amount,
                'balance' => (float)($acc?->current_balance ?? 0),
                'remarks' => $pv->narration ?: $customerName
            ];

            $allRecentTxns[] = $paymentTxn;
            if ($bankAccId) {
                $recentTransactions[$bankAccId][] = $paymentTxn;
            }
        }

        // Outward Debits: Paid Office & Admin Expenses (where payment was made from a company bank account without a Payment voucher)
        $paidOfficeRents = \App\Models\OfficeAdminExpense::where('payment_status', 'Paid')
            ->whereNotNull('company_bank_account_id')
            ->when($allPaymentVouchers->isNotEmpty(), function ($q) use ($allPaymentVouchers) {
                $pvIds = $allPaymentVouchers->pluck('id')->all();
                $q->where(function ($sub) use ($pvIds) {
                    $sub->whereNull('payment_voucher_id')->orWhereNotIn('payment_voucher_id', $pvIds);
                });
            })
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        foreach ($paidOfficeRents as $rent) {
            $acc = $bankAccounts->firstWhere('id', $rent->company_bank_account_id);
            if ($selectedProjectId !== '') {
                $rentProjId = $rent->project_id ? (int) $rent->project_id : null;
                if (!$rentProjId) {
                    $rentText = trim(($rent->office_location ?? '') . ' ' . ($rent->remarks ?? ''));
                    foreach ($projects as $projItem) {
                        if ($projItem->name && stripos($rentText, $projItem->name) !== false) {
                            $rentProjId = (int) $projItem->id;
                            break;
                        }
                    }
                }
                if (!$rentProjId && $acc && $acc->account_name) {
                    foreach ($projects as $projItem) {
                        if ($projItem->name && stripos($acc->account_name, $projItem->name) !== false) {
                            $rentProjId = (int) $projItem->id;
                            break;
                        }
                    }
                }
                if (!$matchesProject($rentProjId)) {
                    continue;
                }
            }

            $rentAmt = (float) ($rent->net_payable_amount ?? $rent->gross_rent_amount ?? 0);
            if ($rentAmt <= 0) continue;

            $rentDate = $rent->payment_date ? Carbon::parse($rent->payment_date) : ($rent->voucher_date ? Carbon::parse($rent->voucher_date) : Carbon::parse($rent->created_at));
            $rentTxn = [
                'id' => 'rent_' . $rent->id,
                'date' => $rentDate ? $rentDate->format('d/m/Y') : '—',
                'raw_date' => $rentDate ? $rentDate->timestamp : 0,
                'datetime_formatted' => $rentDate ? $rentDate->format('d M Y') : '—',
                'voucher_no' => 'RENT/' . str_pad((string)$rent->id, 5, '0', STR_PAD_LEFT),
                'customer_name' => ($rent->landlord_name ?: 'Payee') . ' (Office & Admin Expense - ' . ($rent->rent_period_label ?: ($rent->office_location ?: 'Office')) . ')',
                'customer_phone' => '',
                'narration' => 'Office & Admin Expense paid to ' . ($rent->landlord_name ?: 'Payee') . ($rent->rent_period_label ? ' (' . $rent->rent_period_label . ')' : ''),
                'payment_mode' => 'BANK TRANSFER',
                'cheque_no' => $rent->payment_reference ?: '—',
                'drawee_bank' => '—',
                'bank_ref_no' => $rent->payment_reference ?: ('RENT/' . str_pad((string)$rent->id, 5, '0', STR_PAD_LEFT)),
                'bank_name' => $acc?->bank_name ?? 'Treasury',
                'bank_account_id' => $rent->company_bank_account_id,
                'type' => 'Debit',
                'amount' => $rentAmt,
                'balance' => (float)($acc?->current_balance ?? 0),
                'remarks' => $rent->remarks ?: 'Office & Admin Expense Payment'
            ];

            $allRecentTxns[] = $rentTxn;
            if ($rent->company_bank_account_id) {
                $recentTransactions[$rent->company_bank_account_id][] = $rentTxn;
            }
        }

        // Outward Debits: Paid Payroll Salaries (paid via company bank account)
        $paidSalaries = \App\Models\PayrollSalary::with(['employee', 'project', 'salaryHead', 'journalVoucher'])
            ->where('status', 'Paid')
            ->whereNotNull('company_bank_account_id')
            ->where('net_salary', '>', 0)
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        foreach ($paidSalaries as $sal) {
            $acc = $bankAccounts->firstWhere('id', $sal->company_bank_account_id);
            $salProjId = $sal->project_id ?: ($sal->journalVoucher?->project_id ?: null);
            if ($selectedProjectId !== '' && !$matchesProject($salProjId)) {
                continue;
            }

            $salAmt = (float) ($sal->net_salary ?? 0);
            if ($salAmt <= 0) continue;

            $salDate = $sal->payment_date ? Carbon::parse($sal->payment_date) : Carbon::parse($sal->created_at);
            $empName = $sal->employee?->name ?? 'Employee';
            $empCode = $sal->employee?->employee_id ?? ($sal->employee_id ? ('EMP-' . $sal->employee_id) : '');
            $periodLabel = $sal->salaryHead?->name ?: ($sal->payroll_month ?: 'Salary');
            $vNo = $sal->journalVoucher?->voucher_no ?: ('SAL/' . str_pad((string)$sal->id, 5, '0', STR_PAD_LEFT));
            $modeLabel = $sal->payment_mode ? strtoupper(explode(' (', (string)$sal->payment_mode)[0]) : 'BANK TRANSFER';

            $salTxn = [
                'id' => 'salary_' . $sal->id,
                'date' => $salDate ? $salDate->format('d/m/Y') : '—',
                'raw_date' => $salDate ? $salDate->timestamp : 0,
                'datetime_formatted' => $salDate ? $salDate->format('d M Y') : '—',
                'voucher_no' => $vNo,
                'customer_name' => $empName . ($empCode ? ' (' . $empCode . ' - ' . $periodLabel . ')' : ' (Salary - ' . $periodLabel . ')'),
                'customer_phone' => '',
                'narration' => 'Salary paid to ' . $empName . ($empCode ? ' (' . $empCode . ')' : '') . ' for ' . $periodLabel,
                'payment_mode' => $modeLabel,
                'cheque_no' => $sal->payment_reference ?: '—',
                'drawee_bank' => '—',
                'bank_ref_no' => $sal->payment_reference ?: $vNo,
                'bank_name' => $acc?->bank_name ?? 'Treasury',
                'bank_account_id' => $sal->company_bank_account_id,
                'type' => 'Debit',
                'amount' => $salAmt,
                'balance' => (float)($acc?->current_balance ?? 0),
                'remarks' => $sal->remarks ?: ('Staff Salary (' . $periodLabel . ')'),
            ];

            $allRecentTxns[] = $salTxn;
            if ($sal->company_bank_account_id) {
                $recentTransactions[$sal->company_bank_account_id][] = $salTxn;
            }
        }

        // Ensure all bank accounts have an array entry and sort by date descending
        foreach ($bankAccounts as $account) {
            if (!isset($recentTransactions[$account->id])) {
                $recentTransactions[$account->id] = [];
            } else {
                usort($recentTransactions[$account->id], fn($a, $b) => ($b['raw_date'] <=> $a['raw_date']));
            }
        }
        usort($allRecentTxns, fn($a, $b) => ($b['raw_date'] <=> $a['raw_date']));

        // Compute true project-level bank balances BEFORE applying Contractor/Vendor filter
        // so Total Bank Balance & per-bank Current Balance always show the corresponding project's balance.
        foreach ($bankAccounts as $account) {
            $acctTxns = $recentTransactions[$account->id] ?? [];
            $acctCreditSum = 0.0;
            $acctDebitSum = 0.0;
            foreach ($acctTxns as $t) {
                if (($t['type'] ?? '') === 'Credit') {
                    $acctCreditSum += (float)($t['amount'] ?? 0);
                } elseif (($t['type'] ?? '') === 'Debit') {
                    $acctDebitSum += (float)($t['amount'] ?? 0);
                }
            }
            $account->project_balance = (float) ($acctCreditSum - $acctDebitSum);
            $account->display_balance = ($selectedProjectId !== '')
                ? $account->project_balance
                : (float) $account->current_balance;
        }

        $scopedBanks = ($selectedBankAccountId !== '')
            ? $bankAccounts->filter(fn ($a) => (string) $a->id === (string) $selectedBankAccountId)
            : $bankAccounts;

        if ($selectedProjectId !== '') {
            $totalBalance = (float) $scopedBanks->sum('display_balance');
            $availableBalance = $totalBalance;
            $displayAccountsCount = $scopedBanks->filter(fn ($a) => count($recentTransactions[$a->id] ?? []) > 0 || ($a->pending_count ?? 0) > 0)->count();
        } else {
            $totalBalance = (float) $scopedBanks->sum('display_balance');
            $availableBalance = $totalBalance;
            $displayAccountsCount = $scopedBanks->count();
        }

        $projectNetBalance = (float) $scopedBanks->sum('project_balance');

        if ($selectedBankAccountId !== '') {
            $allRecentTxns = array_values(array_filter(
                $allRecentTxns,
                fn (array $txn) => (string) ($txn['bank_account_id'] ?? '') === (string) $selectedBankAccountId
            ));
        }

        // Now apply Contractor / Vendor party filter ONLY to transactions & debit/realized activity
        if ($hasPartyFilter) {
            $matchesParty = function (array $txn) use ($selectedContractorId, $selectedVendorId): bool {
                $cMatch = ($selectedContractorId !== '' && (string) ($txn['contractor_id'] ?? '') === (string) $selectedContractorId);
                $vMatch = ($selectedVendorId !== '' && (string) ($txn['vendor_id'] ?? '') === (string) $selectedVendorId);
                return $cMatch || $vMatch;
            };

            $allRecentTxns = array_values(array_filter($allRecentTxns, $matchesParty));
            foreach ($bankAccounts as $account) {
                $recentTransactions[$account->id] = array_values(array_filter($recentTransactions[$account->id] ?? [], $matchesParty));
                $account->realized_count = 0;
                $account->gross_realized_sum = 0.0;
                $account->realized_sum = 0.0;
                $account->refund_sum = 0.0;
                $account->pending_count = 0;
                $account->pending_sum = 0.0;
            }

            $totalPendingCount = 0;
            $totalPendingAmount = 0.0;
            $totalRealizedCount = 0;
            $grossRealizedAmount = 0.0;
            $totalRefundsPaid = 0.0;
            $totalRealizedAmount = 0.0;
            $todayRealizedCount = 0;
            $todayRealizedAmount = 0.0;
            $bouncedCount = 0;
            $bouncedAmount = 0.0;
        }

        // Aggregate Bank Account Debit Metrics (from current filtered transactions)
        $todayStart = Carbon::today()->timestamp;
        $todayEnd = Carbon::tomorrow()->timestamp - 1;
        $totalDebitAmount = 0.0;
        $totalDebitCount = 0;
        $todayDebitAmount = 0.0;
        $todayDebitCount = 0;

        foreach ($allRecentTxns as $txn) {
            if (($txn['type'] ?? '') === 'Debit') {
                $amt = (float)($txn['amount'] ?? 0);
                $totalDebitAmount += $amt;
                $totalDebitCount++;

                if (!empty($txn['raw_date']) && $txn['raw_date'] >= $todayStart && $txn['raw_date'] <= $todayEnd) {
                    $todayDebitAmount += $amt;
                    $todayDebitCount++;
                }
            }
        }

        // Compute credit & debit totals per individual bank account for statements
        foreach ($bankAccounts as $account) {
            $acctTxns = $recentTransactions[$account->id] ?? [];
            $acctCreditSum = 0.0;
            $acctDebitSum = 0.0;
            $acctDebitCount = 0;
            foreach ($acctTxns as $t) {
                if (($t['type'] ?? '') === 'Credit') {
                    $acctCreditSum += (float)($t['amount'] ?? 0);
                } elseif (($t['type'] ?? '') === 'Debit') {
                    $acctDebitSum += (float)($t['amount'] ?? 0);
                    $acctDebitCount++;
                }
            }
            $account->credit_sum = $acctCreditSum;
            $account->debit_sum = $acctDebitSum;
            $account->debit_count = $acctDebitCount;
        }

        $accountsMetrics = [];
        foreach ($bankAccounts as $account) {
            $accountsMetrics[(string) $account->id] = [
                'realized_count'     => (int) $account->realized_count,
                'gross_realized_sum' => (float) $account->gross_realized_sum,
                'realized_sum'       => (float) $account->realized_sum,
                'refund_sum'         => (float) $account->refund_sum,
                'pending_count'      => (int) $account->pending_count,
                'pending_sum'        => (float) $account->pending_sum,
                'debit_sum'          => (float) $account->debit_sum,
                'debit_count'        => (int) $account->debit_count,
                'display_balance'    => (float) $account->display_balance,
            ];
        }

        $dashboardPayload = [
            'selectedProjectId'     => $selectedProjectId,
            'selectedContractorId'  => $selectedContractorId,
            'selectedVendorId'      => $selectedVendorId,
            'selectedBankAccountId' => $selectedBankAccountId,
            'hasPartyFilter'       => $hasPartyFilter,
            'displayAccountsCount' => $displayAccountsCount,
            'totalBalance'         => $totalBalance,
            'totalDebitAmount'     => $totalDebitAmount,
            'totalDebitCount'      => $totalDebitCount,
            'todayDebitAmount'     => $todayDebitAmount,
            'todayDebitCount'      => $todayDebitCount,
            'totalPendingCount'    => $totalPendingCount,
            'totalPendingAmount'   => $totalPendingAmount,
            'totalRealizedCount'   => $totalRealizedCount,
            'grossRealizedAmount'  => $grossRealizedAmount,
            'totalRefundsPaid'     => $totalRefundsPaid,
            'totalRealizedAmount'  => $totalRealizedAmount,
            'todayRealizedCount'   => $todayRealizedCount,
            'todayRealizedAmount'  => $todayRealizedAmount,
            'accountsMetrics'      => $accountsMetrics,
            'recentTransactions'   => $recentTransactions,
        ];

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($dashboardPayload);
        }

        return view('treasury.dashboard', compact(
            'projects',
            'contractors',
            'vendors',
            'defaultProjectId',
            'selectedProjectId',
            'selectedContractorId',
            'selectedVendorId',
            'selectedBankAccountId',
            'hasPartyFilter',
            'displayAccountsCount',
            'projectNetBalance',
            'dashboardPayload',
            'bankAccounts',
            'totalBalance',
            'availableBalance',
            'totalDebitAmount',
            'totalDebitCount',
            'todayDebitAmount',
            'todayDebitCount',
            'totalPendingCount',
            'totalPendingAmount',
            'totalRealizedCount',
            'grossRealizedAmount',
            'totalRefundsPaid',
            'totalRealizedAmount',
            'todayRealizedCount',
            'todayRealizedAmount',
            'bouncedCount',
            'bouncedAmount',
            'recentTransactions',
            'allRecentTxns'
        ));
    }

    /**
     * Treasury Report: Comprehensive Cash Inflow and Outflow Statement across Company Bank Accounts
     */
    public function exportReportPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $projectId = trim((string) ($filters['project_id'] ?? $request->input('project_id', '')));
        $project = ($projectId !== '' && $projectId !== 'all')
            ? \App\Models\Project::find($projectId)
            : null;

        $projectName = (string) ($filters['project_name'] ?? $project?->name ?? 'All Projects');
        if ($projectName === '— All Projects —' || $projectName === '') {
            $projectName = 'All Projects';
        }

        $filterParts = [];
        if (!empty($filters['bank_name']) && $filters['bank_name'] !== 'all company accounts') {
            $filterParts[] = 'Bank: ' . $filters['bank_name'];
        } else {
            $filterParts[] = 'Bank: All Accounts';
        }
        if (!empty($filters['flow_type']) && $filters['flow_type'] !== 'all') {
            $filterParts[] = 'Flow: ' . ucfirst((string) $filters['flow_type']);
        }
        if (!empty($filters['contractor_name']) && $filters['contractor_name'] !== '— All Contractors —') {
            $filterParts[] = 'Contractor: ' . $filters['contractor_name'];
        }
        if (!empty($filters['vendor_name']) && $filters['vendor_name'] !== '— All Vendors —') {
            $filterParts[] = 'Vendor: ' . $filters['vendor_name'];
        }
        if (!empty($filters['period_label'])) {
            $filterParts[] = 'Period: ' . $filters['period_label'];
        }

        $txns = is_array($payload['transactions'] ?? null) ? $payload['transactions'] : [];
        $totals = is_array($payload['totals'] ?? null) ? $payload['totals'] : [];
        $inCats = is_array($payload['inflowCategories'] ?? null) ? $payload['inflowCategories'] : [];
        $outCats = is_array($payload['outflowCategories'] ?? null) ? $payload['outflowCategories'] : [];

        $filterParts[] = 'Transactions: ' . count($txns);

        $projSlug = preg_replace('/[^A-Za-z0-9]+/', '_', $projectName);
        $projSlug = trim((string) $projSlug, '_') ?: 'All_Projects';
        $filename = "{$projSlug}_Treasury_Cash_Flow_Report_" . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.treasury_cashflow_report', [
            'transactions' => $txns,
            'totals' => $totals,
            'inflowCategories' => $inCats,
            'outflowCategories' => $outCats,
            'project' => $project,
            'projectName' => $projectName,
            'reportTitle' => 'TREASURY CASH FLOW REPORT',
            'filterSummary' => implode('  |  ', $filterParts),
        ], $filename, [
            'format' => 'A4-L',
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 34,
            'margin_bottom' => 13,
            'download' => $request->boolean('download'),
        ]);
    }

    public function report(Request $request): View
    {
        $projects = \App\Models\Project::orderBy('name')
            ->get(['id', 'name', 'is_active']);
        $contractors = \App\Models\Payee::where('type', 'Contractor')->orderBy('name')->get(['id', 'name', 'linked_account_id']);
        $vendors = \App\Models\Vendor::orderBy('name')->get(['id', 'name', 'linked_account_id']);
        $contractorByLinkedAcc = $contractors->whereNotNull('linked_account_id')->keyBy('linked_account_id');
        $vendorByLinkedAcc = $vendors->whereNotNull('linked_account_id')->keyBy('linked_account_id');

        $defaultProject = $projects->firstWhere('is_active', true) ?? $projects->first();
        $defaultProjectId = $defaultProject ? (string) $defaultProject->id : '';

        $rawProjectId = $request->has('project_id')
            ? (string) $request->query('project_id', '')
            : $defaultProjectId;
        $selectedProjectId = ($rawProjectId === 'all') ? '' : $rawProjectId;

        $selectedContractorId = trim((string) $request->query('contractor_id', ''));
        $selectedVendorId = trim((string) $request->query('vendor_id', ''));

        $bankAccounts = CompanyBankAccount::orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        $selectedBankId = $request->query('bank_account_id', 'all');
        $flowType = $request->query('flow_type', 'all');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $financialYear = $request->query('financial_year', $request->query('fy', 'All'));
        if ($financialYear && $financialYear !== 'All' && !$dateFrom && !$dateTo) {
            if (preg_match('/(\d{4})-(\d{2,4})/', $financialYear, $m)) {
                $startYear = (int)$m[1];
                $dateFrom = "{$startYear}-04-01";
                $endYear = $startYear + 1;
                $dateTo = "{$endYear}-03-31";
            }
        }
        $search = trim((string)$request->query('search', ''));

        // All collected transactions
        $allTransactions = [];

        // 1. INFLOW: Realized Customer Receipts
        $receipts = Receipt::with(['customer.sales.unit', 'customer.sales.project', 'sale.unit', 'sale.project', 'unit.project', 'project', 'companyBankAccount', 'realizationLogs'])
            ->where('realization_status', 'realized')
            ->whereNotNull('company_bank_account_id')
            ->get();

        foreach ($receipts as $receipt) {
            $acc = $receipt->companyBankAccount;
            $realizedAt = $receipt->realized_at ? Carbon::parse($receipt->realized_at) : ($receipt->receipt_date ? Carbon::parse($receipt->receipt_date) : Carbon::parse($receipt->created_at));
            $log = $receipt->realizationLogs->first();
            $bankRef = $log?->bank_reference_no ?? $receipt->reference_no;
            $rcptProject = $receipt->project
                ?? $receipt->sale?->project
                ?? $receipt->sale?->unit?->project
                ?? $receipt->unit?->project
                ?? $receipt->customer?->sales?->first()?->project
                ?? $receipt->customer?->sales?->first()?->unit?->project;
            $rcptProjectId = $receipt->project_id
                ?? $receipt->sale?->project_id
                ?? $receipt->sale?->unit?->project_id
                ?? $receipt->unit?->project_id
                ?? $rcptProject?->id;

            $allTransactions[] = [
                'id'                 => 'rcpt_' . $receipt->id,
                'raw_timestamp'      => $realizedAt->timestamp,
                'date'               => $realizedAt->format('Y-m-d'),
                'date_formatted'     => $realizedAt->format('d M Y'),
                'datetime_formatted' => $realizedAt->format('d M Y, h:i A'),
                'project_id'         => $rcptProjectId,
                'project_name'       => $rcptProject?->name ?? '',
                'bank_account_id'    => $receipt->company_bank_account_id,
                'bank_name'          => $acc?->bank_name ?? 'Treasury Bank',
                'account_number'     => $acc?->account_number ?? '',
                'flow_type'          => 'inflow',
                'category'           => 'Customer Collection',
                'voucher_no'         => $receipt->receipt_no ?? ('RV/2025-26/' . str_pad((string)$receipt->id, 6, '0', STR_PAD_LEFT)),
                'counterparty'       => $receipt->customer?->name ?? 'Direct Customer',
                'payment_mode'       => $receipt->payment_mode ?: 'Cheque / Bank',
                'reference_no'       => $bankRef ?: '—',
                'narration'          => 'Customer realization: ' . ($receipt->customer?->name ?? 'Customer') . ' (' . ($receipt->payment_mode ?? 'Instrument') . ')',
                'inflow_amount'      => (float) $receipt->amount,
                'outflow_amount'     => 0.00,
                'contractor_id'      => null,
                'contractor_name'    => '',
                'vendor_id'          => null,
                'vendor_name'        => '',
            ];
        }

        // 1b. INFLOW: Partner Contributions
        $partnerContributions = \App\Models\PartnerContribution::with(['partner', 'project', 'companyBankAccount', 'paymentMode'])
            ->whereNotNull('company_bank_account_id')
            ->where(function ($q) {
                $q->where('is_historical', false)->orWhereNull('is_historical');
            })
            ->get();

        foreach ($partnerContributions as $pc) {
            $acc = $pc->companyBankAccount;
            $cDate = $pc->contribution_date ? Carbon::parse($pc->contribution_date) : Carbon::parse($pc->created_at);
            $partnerName = $pc->partner?->name ?? 'Partner';
            $projectName = $pc->project?->name ? (' - ' . $pc->project->name) : '';

            $allTransactions[] = [
                'id'                 => 'pc_' . $pc->id,
                'voucher_id'         => null,
                'raw_timestamp'      => $cDate->timestamp,
                'date'               => $cDate->format('Y-m-d'),
                'date_formatted'     => $cDate->format('d M Y'),
                'datetime_formatted' => $cDate->format('d M Y'),
                'project_id'         => $pc->project_id,
                'project_name'       => $pc->project?->name ?? '',
                'bank_account_id'    => $pc->company_bank_account_id,
                'bank_name'          => $acc?->bank_name ?? 'Treasury Bank',
                'account_number'     => $acc?->account_number ?? '',
                'flow_type'          => 'inflow',
                'category'           => 'Partner Contribution',
                'voucher_no'         => 'PRTC/' . str_pad((string)$pc->id, 5, '0', STR_PAD_LEFT),
                'counterparty'       => $partnerName . ' (Partner Contribution' . $projectName . ')',
                'payment_mode'       => $pc->paymentMode?->name ?? 'Bank Transfer',
                'reference_no'       => $pc->reference_no ?: '—',
                'narration'          => $pc->remarks ?: ('Partner Contribution from ' . $partnerName . ($pc->project?->name ? (' (' . $pc->project->name . ')') : '')),
                'inflow_amount'      => (float) $pc->amount,
                'outflow_amount'     => 0.00,
                'contractor_id'      => null,
                'contractor_name'    => '',
                'vendor_id'          => null,
                'vendor_name'        => '',
            ];
        }

        // 2. OUTFLOW: Contractor RA Bill Payments
        $raPayments = \App\Models\RaBillPayment::with(['raBill.contractor', 'raBill.project', 'companyBankAccount', 'voucher'])
            ->whereNotNull('company_bank_account_id')
            ->where(function ($q) {
                $q->where('is_historical', false)->orWhereNull('is_historical');
            })
            ->get();

        foreach ($raPayments as $raPay) {
            $acc = $raPay->companyBankAccount;
            $payDate = $raPay->payment_date ? Carbon::parse($raPay->payment_date) : Carbon::parse($raPay->created_at);
            $contractorName = $raPay->raBill?->contractor?->name ?? ($raPay->raBill?->contractor_name ?: 'Contractor');
            $vNo = $raPay->voucher?->voucher_number ?? ('PAY/' . str_pad((string)$raPay->id, 5, '0', STR_PAD_LEFT));
            $billNum = $raPay->raBill?->ra_bill_number ?: $raPay->ra_bill_id;

            $allTransactions[] = [
                'id'                 => 'ra_' . $raPay->id,
                'voucher_id'         => $raPay->voucher_id,
                'raw_timestamp'      => $payDate->timestamp,
                'date'               => $payDate->format('Y-m-d'),
                'date_formatted'     => $payDate->format('d M Y'),
                'datetime_formatted' => $payDate->format('d M Y'),
                'project_id'         => $raPay->raBill?->project_id,
                'project_name'       => $raPay->raBill?->project?->name ?? '',
                'bank_account_id'    => $raPay->company_bank_account_id,
                'bank_name'          => $acc?->bank_name ?? 'Treasury Bank',
                'account_number'     => $acc?->account_number ?? '',
                'flow_type'          => 'outflow',
                'category'           => 'Contractor RA Claim',
                'voucher_no'         => $vNo,
                'counterparty'       => $contractorName,
                'payment_mode'       => str_replace('_', ' ', $raPay->payment_mode ?: 'Bank Transfer'),
                'reference_no'       => $raPay->reference_no ?: '—',
                'narration'          => $raPay->voucher?->narration ?: ('Payment to ' . $contractorName . ' (RA Bill #' . $billNum . ')'),
                'inflow_amount'      => 0.00,
                'outflow_amount'     => (float) $raPay->paid_amount,
                'contractor_id'      => $raPay->raBill?->contractor_id,
                'contractor_name'    => $contractorName,
                'vendor_id'          => null,
                'vendor_name'        => '',
            ];
        }

        // 3. OUTFLOW: Site Expense Payments
        $sepPayments = \App\Models\SiteExpensePayment::with(['companyBankAccount', 'siteExpense.vendor', 'siteExpense.payee', 'siteExpense.project', 'voucher'])
            ->whereNotNull('company_bank_account_id')
            ->where(function ($q) {
                $q->where('is_historical', false)->orWhereNull('is_historical');
            })
            ->get();

        foreach ($sepPayments as $sep) {
            $acc = $sep->companyBankAccount;
            $payDate = $sep->payment_date ? Carbon::parse($sep->payment_date) : Carbon::parse($sep->created_at);
            $vNo = $sep->voucher?->voucher_number ?? ($sep->siteExpense?->voucher_number ?? ('EXP/' . str_pad((string)$sep->id, 5, '0', STR_PAD_LEFT)));
            $payeeName = $sep->siteExpense?->casual_payee_name ?: ($sep->siteExpense?->vendor?->name ?: ($sep->siteExpense?->payee?->name ?: 'Site Expense Payee'));

            $allTransactions[] = [
                'id'                 => 'sep_' . $sep->id,
                'voucher_id'         => $sep->voucher_id,
                'raw_timestamp'      => $payDate->timestamp,
                'date'               => $payDate->format('Y-m-d'),
                'date_formatted'     => $payDate->format('d M Y'),
                'datetime_formatted' => $payDate->format('d M Y'),
                'project_id'         => $sep->siteExpense?->project_id,
                'project_name'       => $sep->siteExpense?->project?->name ?? '',
                'bank_account_id'    => $sep->company_bank_account_id,
                'bank_name'          => $acc?->bank_name ?? 'Treasury Bank',
                'account_number'     => $acc?->account_number ?? '',
                'flow_type'          => 'outflow',
                'category'           => 'Site Expense',
                'voucher_no'         => $vNo,
                'counterparty'       => $payeeName,
                'payment_mode'       => str_replace('_', ' ', $sep->payment_mode ?: 'Bank Transfer'),
                'reference_no'       => $sep->reference_no ?: '—',
                'narration'          => $sep->remarks ?: ($sep->siteExpense?->narration ?: 'Site Expense Payment'),
                'inflow_amount'      => 0.00,
                'outflow_amount'     => (float) $sep->paid_amount,
                'contractor_id'      => $sep->siteExpense?->payee_id,
                'contractor_name'    => $sep->siteExpense?->payee?->name ?? '',
                'vendor_id'          => $sep->siteExpense?->vendor_id,
                'vendor_name'        => $sep->siteExpense?->vendor?->name ?? '',
            ];
        }

        // 4. OUTFLOW: Direct Site Expenses with payment_source_type = 'bank' (exclude ones already accounted for in SiteExpensePayment)
        $paidSiteExpenseIds = $sepPayments->pluck('site_expense_id')->filter()->all();
        $directSiteExpenses = \App\Models\SiteExpense::with(['project', 'vendor', 'payee'])
            ->where('payment_source_type', 'bank')
            ->whereNotNull('company_bank_account_id')
            ->where('paid_amount', '>', 0)
            ->when(!empty($paidSiteExpenseIds), function ($q) use ($paidSiteExpenseIds) {
                $q->whereNotIn('id', $paidSiteExpenseIds);
            })
            ->get();

        foreach ($directSiteExpenses as $dse) {
            $acc = $bankAccounts->firstWhere('id', $dse->company_bank_account_id);
            $payDate = $dse->voucher_date ? Carbon::parse($dse->voucher_date) : Carbon::parse($dse->created_at);
            $payeeName = $dse->casual_payee_name ?: ($dse->vendor?->name ?: ($dse->payee?->name ?? 'Site Vendor'));

            $allTransactions[] = [
                'id'                 => 'dse_' . $dse->id,
                'voucher_id'         => null,
                'raw_timestamp'      => $payDate->timestamp,
                'date'               => $payDate->format('Y-m-d'),
                'date_formatted'     => $payDate->format('d M Y'),
                'datetime_formatted' => $payDate->format('d M Y'),
                'project_id'         => $dse->project_id,
                'project_name'       => $dse->project?->name ?? '',
                'bank_account_id'    => $dse->company_bank_account_id,
                'bank_name'          => $acc?->bank_name ?? 'Treasury Bank',
                'account_number'     => $acc?->account_number ?? '',
                'flow_type'          => 'outflow',
                'category'           => 'Direct Site Expense',
                'voucher_no'         => $dse->voucher_number ?? ('EXP-' . $dse->id),
                'counterparty'       => $payeeName,
                'payment_mode'       => 'Bank Payment',
                'reference_no'       => $dse->transaction_reference_no ?: '—',
                'narration'          => ($dse->expense_category_name ?? 'Site Expense') . ($dse->narration ? ' — ' . $dse->narration : ''),
                'inflow_amount'      => 0.00,
                'outflow_amount'     => (float) $dse->paid_amount,
                'contractor_id'      => $dse->payee_id,
                'contractor_name'    => $dse->payee?->name ?? '',
                'vendor_id'          => $dse->vendor_id,
                'vendor_name'        => $dse->vendor?->name ?? '',
            ];
        }

        // Helper to match a chart of account or bank id to a CompanyBankAccount
        $resolveBank = function ($bankId, $chartAcc) use ($bankAccounts) {
            if ($bankId) {
                $found = $bankAccounts->firstWhere('id', $bankId);
                if ($found) return $found;
            }
            if ($chartAcc) {
                $accName = strtolower($chartAcc->name ?? '');
                foreach ($bankAccounts as $ba) {
                    $bName = strtolower($ba->bank_name ?? '');
                    if ($bName && (str_contains($accName, $bName) || str_contains($bName, $accName))) {
                        return $ba;
                    }
                    if ($ba->account_number && str_contains($accName, (string)$ba->account_number)) {
                        return $ba;
                    }
                }
            }
            return null;
        };

        // 5. OUTFLOW / CONTRA: Payment and Contra Vouchers
        $excludedVoucherIds = array_filter(array_merge(
            $raPayments->pluck('voucher_id')->filter()->all(),
            $sepPayments->pluck('voucher_id')->filter()->all()
        ));

        $partnerAllocsByVoucherId = \App\Models\PartnerAllocation::with('project')
            ->whereNotNull('voucher_id')
            ->get()
            ->keyBy('voucher_id');

        $vouchers = \App\Models\Voucher::whereIn('type', ['Payment', 'Contra'])->with(['lines.account'])->get();
        foreach ($vouchers as $v) {
            $date = $v->date ? Carbon::parse($v->date) : Carbon::parse($v->created_at);
            $creditLine = $v->lines->firstWhere('credit', '>', 0);
            $debitLine = $v->lines->firstWhere('debit', '>', 0);
            $amount = (float)($creditLine?->credit ?? $debitLine?->debit ?? 0);
            if ($amount <= 0) continue;

            $voucherProject = $partnerAllocsByVoucherId->get($v->id)?->project;
            $voucherProjectId = $partnerAllocsByVoucherId->get($v->id)?->project_id;
            if (!$voucherProjectId && $v->narration) {
                foreach ($projects as $projItem) {
                    if ($projItem->name && stripos($v->narration, $projItem->name) !== false) {
                        $voucherProject = $projItem;
                        $voucherProjectId = $projItem->id;
                        break;
                    }
                }
            }

            if ($v->type === 'Contra') {
                $sourceBank = $resolveBank($v->company_bank_account_id, $creditLine?->account);
                $destBank = $resolveBank(null, $debitLine?->account);
                $narrationLower = strtolower($v->narration ?? '');
                $isBankTransfer = $destBank || str_contains($narrationLower, 'bank transfer') || str_contains($narrationLower, 'inter-bank') || str_contains($narrationLower, 'internal transfer');

                $cleanContraRef = $v->reference_no;
                if ($cleanContraRef) {
                    $trimmedRef = trim($cleanContraRef);
                    if (str_starts_with($trimmedRef, '{') || str_starts_with($trimmedRef, '[')) {
                        $decoded = json_decode($trimmedRef, true);
                        $cleanContraRef = is_array($decoded) ? (!empty($decoded['reference_no']) ? $decoded['reference_no'] : null) : null;
                    }
                }
                if (!$cleanContraRef || $cleanContraRef === $v->voucher_number) {
                    $cleanContraRef = '—';
                }

                // Source Bank Outflow
                if ($sourceBank) {
                    $category = $destBank ? 'Contra Bank Transfer' : 'Contra Cash Withdrawal';
                    $counterparty = $destBank ? $destBank->bank_name : 'Petty Cash Box';
                    $allTransactions[] = [
                        'id'                 => 'vch_out_' . $v->id,
                        'voucher_id'         => $v->id,
                        'raw_timestamp'      => $date->timestamp,
                        'date'               => $date->format('Y-m-d'),
                        'date_formatted'     => $date->format('d M Y'),
                        'datetime_formatted' => $date->format('d M Y'),
                        'project_id'         => $voucherProjectId,
                        'project_name'       => $voucherProject?->name ?? '',
                        'bank_account_id'    => $sourceBank->id,
                        'bank_name'          => $sourceBank->bank_name,
                        'account_number'     => $sourceBank->account_number ?? '',
                        'flow_type'          => 'outflow',
                        'category'           => $category,
                        'voucher_no'         => $v->voucher_number,
                        'counterparty'       => $counterparty,
                        'payment_mode'       => 'Contra Transfer',
                        'reference_no'       => $cleanContraRef,
                        'narration'          => $v->narration ?: ($destBank ? 'Transfer to ' . $destBank->bank_name : 'Cash Withdrawal'),
                        'inflow_amount'      => 0.00,
                        'outflow_amount'     => $amount,
                        'contractor_id'      => null,
                        'contractor_name'    => '',
                        'vendor_id'          => null,
                        'vendor_name'        => '',
                    ];
                }

                // Destination Bank Inflow (if inter-bank transfer)
                if ($destBank && (!$sourceBank || $destBank->id !== $sourceBank->id)) {
                    $allTransactions[] = [
                        'id'                 => 'vch_in_' . $v->id,
                        'voucher_id'         => $v->id,
                        'raw_timestamp'      => $date->timestamp,
                        'date'               => $date->format('Y-m-d'),
                        'date_formatted'     => $date->format('d M Y'),
                        'datetime_formatted' => $date->format('d M Y'),
                        'project_id'         => $voucherProjectId,
                        'project_name'       => $voucherProject?->name ?? '',
                        'bank_account_id'    => $destBank->id,
                        'bank_name'          => $destBank->bank_name,
                        'account_number'     => $destBank->account_number ?? '',
                        'flow_type'          => 'inflow',
                        'category'           => 'Contra Bank Receipt',
                        'voucher_no'         => $v->voucher_number,
                        'counterparty'       => $sourceBank ? $sourceBank->bank_name : 'Internal Contra Transfer',
                        'payment_mode'       => 'Contra Transfer',
                        'reference_no'       => $cleanContraRef,
                        'narration'          => $v->narration ?: ($sourceBank ? 'Transfer received from ' . $sourceBank->bank_name : 'Contra Inflow'),
                        'inflow_amount'      => $amount,
                        'outflow_amount'     => 0.00,
                        'contractor_id'      => null,
                        'contractor_name'    => '',
                        'vendor_id'          => null,
                        'vendor_name'        => '',
                    ];
                }
                continue;
            }

            // Exclude payment vouchers that are already recorded via RA Bill payments or Site Expenses
            if (in_array($v->id, $excludedVoucherIds)) {
                continue;
            }

            $vNo = strtolower($v->voucher_number ?? '');
            $narr = strtolower($v->narration ?? '');

            // Fallback exclusion for any unlinked RA bill disbursements or Site Expense releases
            if (str_starts_with($vNo, 'pv-site-') || str_contains($narr, 'staggered ra bill disbursement') || str_contains($narr, 'site expense payment release')) {
                continue;
            }

            // Payment Vouchers (Outflow)
            $bankId = $v->company_bank_account_id;
            if (!$bankId) {
                $narrRaw = $v->narration ?? '';
                foreach ($bankAccounts as $ba) {
                    if (str_contains($narrRaw, $ba->bank_name) || ($ba->account_number && str_contains($narrRaw, $ba->account_number))) {
                        $bankId = $ba->id;
                        break;
                    }
                }
                if (!$bankId) {
                    $bankId = $bankAccounts->first()?->id ?? 1;
                }
            }
            $acc = $bankAccounts->firstWhere('id', $bankId);

            $category = 'Bank Payment Voucher';
            $counterparty = 'Payment Recipient';

            if (str_starts_with($vNo, 'py-ref-') || str_contains($narr, 'refund') || str_contains($narr, 'cancellation')) {
                $category = 'Customer Refund';
                $counterparty = 'Customer';
            } elseif (str_starts_with($vNo, 'py-ptr-') || str_contains($narr, 'partner')) {
                $category = 'Partner Profit Drawing';
                $counterparty = 'Equity Partner';
            } elseif (str_starts_with($vNo, 'pv-broker-') || str_contains($narr, 'broker')) {
                $category = 'Broker Commission';
                $counterparty = 'Sales Broker';
            } elseif (str_starts_with($vNo, 'pay-loan-') || str_contains($narr, 'loan') || str_contains($narr, 'emi')) {
                $category = 'Bank Loan Repayment';
                $counterparty = 'Lending Bank';
            }

            if ($v->narration && strlen($v->narration) > 5) {
                $counterparty = \Illuminate\Support\Str::limit($v->narration, 35);
            }

            $cleanRef = $v->reference_no;
            $payMode = 'Bank Voucher';
            if ($cleanRef) {
                $trimmedRef = trim($cleanRef);
                if (str_starts_with($trimmedRef, '{') || str_starts_with($trimmedRef, '[')) {
                    $decoded = json_decode($trimmedRef, true);
                    if (is_array($decoded)) {
                        $cleanRef = !empty($decoded['reference_no']) ? $decoded['reference_no'] : (!empty($decoded['cheque_no']) ? $decoded['cheque_no'] : (!empty($decoded['utr_no']) ? $decoded['utr_no'] : null));
                        if (!empty($decoded['payment_mode'])) {
                            $payMode = $decoded['payment_mode'];
                        }
                    } else {
                        $cleanRef = null;
                    }
                }
            }
            if (!$cleanRef || $cleanRef === $v->voucher_number) {
                $cleanRef = '—';
            }

            $vContractor = $debitLine ? $contractorByLinkedAcc->get($debitLine->account_id) : null;
            $vVendor = $debitLine ? $vendorByLinkedAcc->get($debitLine->account_id) : null;

            $allTransactions[] = [
                'id'                 => 'vch_' . $v->id,
                'voucher_id'         => $v->id,
                'raw_timestamp'      => $date->timestamp,
                'date'               => $date->format('Y-m-d'),
                'date_formatted'     => $date->format('d M Y'),
                'datetime_formatted' => $date->format('d M Y'),
                'project_id'         => $voucherProjectId,
                'project_name'       => $voucherProject?->name ?? '',
                'bank_account_id'    => $bankId,
                'bank_name'          => $acc?->bank_name ?? 'Treasury Bank',
                'account_number'     => $acc?->account_number ?? '',
                'flow_type'          => 'outflow',
                'category'           => $category,
                'voucher_no'         => $v->voucher_number,
                'counterparty'       => $counterparty,
                'payment_mode'       => $payMode,
                'reference_no'       => $cleanRef,
                'narration'          => $v->narration ?: $category,
                'inflow_amount'      => 0.00,
                'outflow_amount'     => $amount,
                'contractor_id'      => $vContractor?->id,
                'contractor_name'    => $vContractor?->name ?? '',
                'vendor_id'          => $vVendor?->id,
                'vendor_name'        => $vVendor?->name ?? '',
            ];
        }

        // 6. OUTFLOW: Paid Payroll Salaries (paid via company bank account)
        $paidSalariesReport = \App\Models\PayrollSalary::with(['employee', 'project', 'salaryHead', 'journalVoucher'])
            ->where('status', 'Paid')
            ->whereNotNull('company_bank_account_id')
            ->where('net_salary', '>', 0)
            ->get();

        foreach ($paidSalariesReport as $sal) {
            $acc = $bankAccounts->firstWhere('id', $sal->company_bank_account_id);
            $salDate = $sal->payment_date ? Carbon::parse($sal->payment_date) : Carbon::parse($sal->created_at);
            $salProjId = $sal->project_id ?: ($sal->journalVoucher?->project_id ?: null);
            $salProject = $sal->project ?: ($salProjId ? $projects->firstWhere('id', (int) $salProjId) : null);
            $empName = $sal->employee?->name ?? 'Employee';
            $empCode = $sal->employee?->employee_id ?? ($sal->employee_id ? ('EMP-' . $sal->employee_id) : '');
            $periodLabel = $sal->salaryHead?->name ?: ($sal->payroll_month ?: 'Salary');
            $vNo = $sal->journalVoucher?->voucher_no ?: ('SAL/' . str_pad((string)$sal->id, 5, '0', STR_PAD_LEFT));
            $salAmt = (float) ($sal->net_salary ?? 0);
            if ($salAmt <= 0) continue;

            $allTransactions[] = [
                'id'                 => 'salary_' . $sal->id,
                'voucher_id'         => null,
                'raw_timestamp'      => $salDate->timestamp,
                'date'               => $salDate->format('Y-m-d'),
                'date_formatted'     => $salDate->format('d M Y'),
                'datetime_formatted' => $salDate->format('d M Y'),
                'project_id'         => $salProjId,
                'project_name'       => $salProject?->name ?? '',
                'bank_account_id'    => $sal->company_bank_account_id,
                'bank_name'          => $acc?->bank_name ?? 'Treasury Bank',
                'account_number'     => $acc?->account_number ?? '',
                'flow_type'          => 'outflow',
                'category'           => 'Staff Salary & Payroll',
                'voucher_no'         => $vNo,
                'counterparty'       => $empName . ($empCode ? ' (' . $empCode . ')' : ''),
                'payment_mode'       => $sal->payment_mode ?: 'Bank Transfer',
                'reference_no'       => $sal->payment_reference ?: '—',
                'narration'          => 'Salary paid to ' . $empName . ($empCode ? ' (' . $empCode . ')' : '') . ' for ' . $periodLabel . ($sal->remarks ? ' — ' . $sal->remarks : ''),
                'inflow_amount'      => 0.00,
                'outflow_amount'     => $salAmt,
                'contractor_id'      => null,
                'contractor_name'    => '',
                'vendor_id'          => null,
                'vendor_name'        => '',
            ];
        }

        // Sort all chronologically for running balance computation
        usort($allTransactions, fn($a, $b) => ($a['raw_timestamp'] <=> $b['raw_timestamp']));

        // Compute running balance per bank account
        $runningBalances = [];
        foreach ($bankAccounts as $ba) {
            $runningBalances[$ba->id] = (float) $ba->opening_balance;
        }

        foreach ($allTransactions as &$txn) {
            $bId = $txn['bank_account_id'];
            if (!isset($runningBalances[$bId])) {
                $runningBalances[$bId] = 0.0;
            }
            if ($txn['flow_type'] === 'inflow') {
                $runningBalances[$bId] += $txn['inflow_amount'];
            } else {
                $runningBalances[$bId] -= $txn['outflow_amount'];
            }
            $txn['running_balance'] = $runningBalances[$bId];
        }
        unset($txn);

        // Filter transactions based on request criteria
        $selectedProjectObj = $selectedProjectId ? $projects->firstWhere('id', (int) $selectedProjectId) : null;
        $selectedProjectName = $selectedProjectObj ? strtolower(trim((string) $selectedProjectObj->name)) : '';

        $filteredTransactions = array_filter($allTransactions, function ($txn) use ($selectedProjectId, $selectedProjectName, $selectedContractorId, $selectedVendorId, $selectedBankId, $flowType, $dateFrom, $dateTo, $search) {
            if ($selectedProjectId && $selectedProjectId !== 'all') {
                $tProjId = $txn['project_id'] ?? null;
                if ($tProjId !== null && $tProjId !== '') {
                    if ((string) $tProjId !== (string) $selectedProjectId) {
                        return false;
                    }
                } elseif ($selectedProjectName === '' || strtolower(trim((string) ($txn['project_name'] ?? ''))) !== $selectedProjectName) {
                    return false;
                }
            }
            if ($selectedContractorId !== '' || $selectedVendorId !== '') {
                $cMatch = ($selectedContractorId !== '' && (string) ($txn['contractor_id'] ?? '') === $selectedContractorId);
                $vMatch = ($selectedVendorId !== '' && (string) ($txn['vendor_id'] ?? '') === $selectedVendorId);
                if (!$cMatch && !$vMatch) {
                    return false;
                }
            }
            if ($selectedBankId && $selectedBankId !== 'all' && (string)$txn['bank_account_id'] !== (string)$selectedBankId) {
                return false;
            }
            if ($flowType && $flowType !== 'all' && $txn['flow_type'] !== $flowType) {
                return false;
            }
            if ($dateFrom && $txn['date'] < $dateFrom) {
                return false;
            }
            if ($dateTo && $txn['date'] > $dateTo) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower(
                    ($txn['voucher_no'] ?? '') . ' ' .
                    ($txn['counterparty'] ?? '') . ' ' .
                    ($txn['contractor_name'] ?? '') . ' ' .
                    ($txn['vendor_name'] ?? '') . ' ' .
                    ($txn['project_name'] ?? '') . ' ' .
                    ($txn['narration'] ?? '') . ' ' .
                    ($txn['reference_no'] ?? '') . ' ' .
                    ($txn['category'] ?? '') . ' ' .
                    ($txn['bank_name'] ?? '') . ' ' .
                    ($txn['payment_mode'] ?? '')
                );
                if (!str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }
            return true;
        });

        // Sort descending (latest transaction first) for report display
        usort($filteredTransactions, fn($a, $b) => ($b['raw_timestamp'] <=> $a['raw_timestamp']));

        // Aggregates & KPIs
        $totalInflow = array_sum(array_column($filteredTransactions, 'inflow_amount'));
        $totalOutflow = array_sum(array_column($filteredTransactions, 'outflow_amount'));
        $netCashFlow = $totalInflow - $totalOutflow;

        $inflowCount = count(array_filter($filteredTransactions, fn($t) => $t['flow_type'] === 'inflow'));
        $outflowCount = count(array_filter($filteredTransactions, fn($t) => $t['flow_type'] === 'outflow'));

        // Target bank opening & closing balance
        if ($selectedBankId && $selectedBankId !== 'all') {
            $activeBank = $bankAccounts->firstWhere('id', $selectedBankId);
            $totalOpeningBalance = (float)($activeBank?->opening_balance ?? 0);
            $totalCurrentBalance = (float)($activeBank?->current_balance ?? 0);
        } else {
            $totalOpeningBalance = (float)$bankAccounts->sum('opening_balance');
            $totalCurrentBalance = (float)$bankAccounts->sum('current_balance');
        }

        // Category breakdown
        $inflowCategories = [];
        $outflowCategories = [];
        foreach ($filteredTransactions as $t) {
            $cat = $t['category'];
            if ($t['flow_type'] === 'inflow') {
                $inflowCategories[$cat] = ($inflowCategories[$cat] ?? 0) + $t['inflow_amount'];
            } else {
                $outflowCategories[$cat] = ($outflowCategories[$cat] ?? 0) + $t['outflow_amount'];
            }
        }
        arsort($inflowCategories);
        arsort($outflowCategories);

        // Paginate filtered transactions (default 15 per page to eliminate endless scrolling)
        $perPage = (int)$request->query('per_page', 15);
        if ($perPage <= 0) $perPage = 15;
        $currentPage = Paginator::resolveCurrentPage() ?: 1;
        $currentItems = array_slice($filteredTransactions, ($currentPage - 1) * $perPage, $perPage);
        $paginatedTransactions = new LengthAwarePaginator(
            $currentItems,
            count($filteredTransactions),
            $perPage,
            $currentPage,
            ['path' => Paginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        usort($allTransactions, fn($a, $b) => ($b['raw_timestamp'] <=> $a['raw_timestamp']));

        return view('treasury.report', compact(
            'projects',
            'contractors',
            'vendors',
            'defaultProjectId',
            'selectedProjectId',
            'selectedContractorId',
            'selectedVendorId',
            'bankAccounts',
            'allTransactions',
            'selectedBankId',
            'flowType',
            'financialYear',
            'dateFrom',
            'dateTo',
            'search',
            'filteredTransactions',
            'paginatedTransactions',
            'perPage',
            'totalOpeningBalance',
            'totalInflow',
            'totalOutflow',
            'netCashFlow',
            'totalCurrentBalance',
            'inflowCount',
            'outflowCount',
            'inflowCategories',
            'outflowCategories'
        ));
    }

    /**
     * Get total customer refunds paid out from posted vouchers.
     */
    private function getTotalCustomerRefunds(?string $projectId = null): float
    {
        $saleIds = ($projectId !== null && $projectId !== '')
            ? \App\Models\Sale::where('project_id', $projectId)->pluck('id')->all()
            : null;

        $postedRefundVouchers = DB::table('vouchers')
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
                        if ($saleIds !== null && !in_array((int)$alloc['target_id'], $saleIds, true)) {
                            continue;
                        }
                        $totalRefundsPaid += (float)($alloc['amount'] ?? 0);
                    }
                }
            }
        }
        return $totalRefundsPaid;
    }

    /**
     * Get customer refunds broken down by company bank account ID.
     */
    private function getCustomerRefundsByBankAccount(?string $projectId = null): array
    {
        $saleIds = ($projectId !== null && $projectId !== '')
            ? \App\Models\Sale::where('project_id', $projectId)->pluck('id')->all()
            : null;

        $postedRefundVouchers = DB::table('vouchers')
            ->whereIn('type', ['Receipt', 'Payment'])
            ->where('status', 'Posted')
            ->whereNotNull('reference_no')
            ->get(['id', 'company_bank_account_id', 'reference_no']);

        $refundsByBank = [];
        foreach ($postedRefundVouchers as $v) {
            $refData = json_decode($v->reference_no, true);
            if (!empty($refData['allocations']) && is_array($refData['allocations'])) {
                foreach ($refData['allocations'] as $alloc) {
                    if (($alloc['type'] ?? '') === 'refund' && !empty($alloc['target_id'])) {
                        if ($saleIds !== null && !in_array((int)$alloc['target_id'], $saleIds, true)) {
                            continue;
                        }
                        $amount = (float)($alloc['amount'] ?? 0);
                        $bankId = $v->company_bank_account_id ?: ($refData['company_bank_account_id'] ?? null);
                        if (!$bankId) {
                            // Check if company_bank_accounts has chart_of_account_id before attempting join
                            if (\Illuminate\Support\Facades\Schema::hasColumn('company_bank_accounts', 'chart_of_account_id')) {
                                $bankId = DB::table('voucher_lines')
                                    ->join('company_bank_accounts', 'voucher_lines.account_id', '=', 'company_bank_accounts.chart_of_account_id')
                                    ->where('voucher_lines.voucher_id', $v->id)
                                    ->where('voucher_lines.credit', '>', 0)
                                    ->value('company_bank_accounts.id');
                            }
                        }
                        if (!$bankId) {
                            // Fallback: match bank account by credit line account name or code, or default to first bank account
                            $creditAccount = DB::table('voucher_lines')
                                ->join('accounts', 'voucher_lines.account_id', '=', 'accounts.id')
                                ->where('voucher_lines.voucher_id', $v->id)
                                ->where('voucher_lines.credit', '>', 0)
                                ->select('accounts.name', 'accounts.code')
                                ->first();

                            if ($creditAccount) {
                                $matchedBank = DB::table('company_bank_accounts')
                                    ->where(function ($q) use ($creditAccount) {
                                        $q->where('bank_name', 'like', '%' . $creditAccount->name . '%')
                                          ->orWhere('account_name', 'like', '%' . $creditAccount->name . '%');
                                    })
                                    ->value('id');
                                $bankId = $matchedBank ?: DB::table('company_bank_accounts')->orderBy('id')->value('id');
                            } else {
                                $bankId = DB::table('company_bank_accounts')->orderBy('id')->value('id');
                            }
                        }
                        if ($bankId) {
                            $refundsByBank[$bankId] = ($refundsByBank[$bankId] ?? 0.0) + $amount;
                        }
                    }
                }
            }
        }
        return $refundsByBank;
    }
}

