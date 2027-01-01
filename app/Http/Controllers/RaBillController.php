<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\CompanyBankAccount;
use App\Models\Payee;
use App\Models\Project;
use App\Models\RaBill;
use App\Models\RaBillPayment;
use App\Models\Unit;
use App\Services\ChequeRealizationService;
use App\Services\PdfExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

use App\Models\ChartOfAccount;
use App\Models\Engineer;
use App\Models\JournalEntry;
use App\Models\JournalVoucher;
use App\Models\PaymentMode;
use App\Models\VoucherType;

class RaBillController extends Controller
{
    /**
     * Index redirect to main verification page.
     */
    public function index(): RedirectResponse
    {
        return redirect()->route('expenses.ra-bills.verification');
    }

    /**
     * Page 2: Dedicated RA Bill Verification & Inward Claims Page.
     */
    public function verification(): View
    {
        $data = $this->getCommonData();
        return view('expenses.ra-bills.verification', $data);
    }

    /**
     * Export filtered RA Bill Verification Register to PDF using mPDF.
     */
    public function exportVerificationPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $projectId = trim((string) ($filters['project_id'] ?? $request->input('project_id', '')));
        $project = ($projectId !== '' && $projectId !== 'all')
            ? Project::find($projectId)
            : null;

        $projectName = trim((string) ($filters['project_name'] ?? $project?->name ?? ''));
        if ($projectName === '') {
            $projectName = 'All Projects';
        }

        $bills = is_array($payload['bills'] ?? null) ? $payload['bills'] : null;
        $totals = is_array($payload['totals'] ?? null) ? $payload['totals'] : null;

        if ($bills === null) {
            $data = $this->getCommonData();
            $todayStart = \Carbon\Carbon::now('Asia/Kolkata')->startOfDay();
            $filtered = $data['raBills']->filter(function ($bill) use ($projectId, $request) {
                if ($projectId !== '' && $projectId !== 'all' && (string) $bill->project_id !== $projectId) {
                    return false;
                }
                if ($request->filled('contractor_id') && (string) $bill->contractor_id !== (string) $request->input('contractor_id')) {
                    return false;
                }
                if ($request->filled('status')) {
                    $st = $bill->verified_date ? 'verified' : 'submitted';
                    if ($st !== $request->input('status')) {
                        return false;
                    }
                }
                return true;
            });

            $bills = $filtered->map(function ($bill) use ($todayStart) {
                $gross = (float) $bill->gross_amount;
                $deduct = (float) $bill->correction_amount;
                $afterCorr = max(0, $gross - $deduct);
                $isCleared = ((float) $bill->balance_amount <= 0.001);
                $dueStart = $bill->due_date
                    ? \Carbon\Carbon::createFromFormat('Y-m-d', $bill->due_date->format('Y-m-d'), 'Asia/Kolkata')->startOfDay()
                    : null;
                $od = ($dueStart !== null && !$isCleared && $todayStart->gt($dueStart))
                    ? (int) $dueStart->diffInDays($todayStart)
                    : 0;
                $bankName = $bill->payments->map(fn($p) => $p->companyBankAccount?->bank_name)->filter()->unique()->values()->implode(', ') ?: '—';

                return [
                    'ra_bill_number' => (string) $bill->ra_bill_number,
                    'contractor_name' => strtoupper((string) ($bill->contractor_name ?: ($bill->contractor->name ?? 'General Contractor'))),
                    'project_name' => strtoupper((string) ($bill->project->name ?? '—')),
                    'submit_date' => $bill->submit_date ? $bill->submit_date->format('d-M-Y') : '—',
                    'gross_amount' => $gross,
                    'correction_amount' => $deduct,
                    'after_correction' => $afterCorr,
                    'additional_amount' => (float) $bill->additional_amount,
                    'net_approved_amount' => (float) $bill->net_approved_amount,
                    'due_date' => $bill->due_date ? $bill->due_date->format('d-M-Y') : '—',
                    'verified_date' => $bill->verified_date ? $bill->verified_date->format('d-M-Y') : '—',
                    'engineer_name' => $bill->engineer_name ?: ($bill->verified_date ? 'Site Engineer' : '—'),
                    'bank_name' => $bankName,
                    'status_label' => $bill->verified_date ? 'VERIFIED' : 'SUBMITTED',
                    'overdue_days' => $od,
                ];
            })->values()->all();
        }

        if ($totals === null) {
            $totals = [
                'gross' => collect($bills)->sum(fn($b) => (float) ($b['gross_amount'] ?? 0)),
                'deductions' => collect($bills)->sum(fn($b) => (float) ($b['correction_amount'] ?? 0)),
                'afterCorrection' => collect($bills)->sum(fn($b) => (float) ($b['after_correction'] ?? 0)),
                'additional' => collect($bills)->sum(fn($b) => (float) ($b['additional_amount'] ?? 0)),
                'net' => collect($bills)->sum(fn($b) => (float) ($b['net_approved_amount'] ?? 0)),
                'overdueCount' => collect($bills)->filter(fn($b) => (int) ($b['overdue_days'] ?? 0) > 0)->count(),
            ];
        }

        $projSlug = preg_replace('/[^A-Za-z0-9]+/', '_', $projectName);
        $projSlug = trim((string) $projSlug, '_') ?: 'All_Projects';
        $filename = "{$projSlug}_RA_Bills_Verification_Report_" . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.ra_bills_verification', [
            'bills' => $bills,
            'totals' => $totals,
            'project' => $project,
            'projectName' => $projectName,
            'reportTitle' => 'RA BILL VERIFICATION REGISTER',
        ], $filename, [
            'format' => 'A4-L',
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 34,
            'margin_bottom' => 13,
            'download' => $request->boolean('download'),
        ]);
    }

    /**
     * Page 3: Dedicated Contractor Payment Release Page.
     */
    public function paymentRelease(): View
    {
        $data = $this->getCommonData();
        return view('expenses.ra-bills.payment-release', $data);
    }

    /**
     * Export filtered Contractor Payment Release Register to PDF using mPDF.
     */
    public function exportPaymentReleasePdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $projectId = trim((string) ($filters['project_id'] ?? $request->input('project_id', '')));
        $project = ($projectId !== '' && $projectId !== 'all')
            ? Project::find($projectId)
            : null;

        $projectName = trim((string) ($filters['project_name'] ?? $project?->name ?? ''));
        if ($projectName === '') {
            $projectName = 'All Projects';
        }

        $selectedContractor = trim((string) ($filters['contractor_name'] ?? 'All Contractors'));
        $isContractorFiltered = (bool) ($filters['is_contractor_filtered'] ?? ($selectedContractor !== '' && $selectedContractor !== 'All Contractors'));

        $rows = is_array($payload['rows'] ?? null) ? $payload['rows'] : null;
        $totals = is_array($payload['totals'] ?? null) ? $payload['totals'] : null;

        if ($rows === null) {
            $data = $this->getCommonData();
            $todayStart = \Carbon\Carbon::now('Asia/Kolkata')->startOfDay();
            $contractorId = trim((string) ($filters['contractor_id'] ?? $request->input('contractor_id', '')));
            $statusFilter = trim((string) ($filters['status'] ?? $request->input('status', '')));

            $filtered = ($data['raBills'] ?? collect())->filter(function ($bill) use ($projectId, $contractorId, $statusFilter) {
                if ($projectId !== '' && $projectId !== 'all' && (string) $bill->project_id !== $projectId) {
                    return false;
                }
                if ($contractorId !== '' && (string) $bill->contractor_id !== $contractorId) {
                    return false;
                }
                if ($statusFilter !== '') {
                    $isVerified = !empty($bill->verified_date);
                    $isCleared = ((float) $bill->balance_amount <= 0.001);
                    $isPartial = ($isVerified && !$isCleared && (float) $bill->paid_amount > 0);
                    $statusKey = !$isVerified ? 'unverified' : ($isCleared ? 'cleared' : ($isPartial ? 'partial' : 'pending'));
                    if ($statusKey !== $statusFilter) {
                        return false;
                    }
                }
                return true;
            })->values();

            $rows = [];
            $totalGross = 0.0;
            $totalCorrection = 0.0;
            $totalNet = 0.0;
            $totalPaid = 0.0;
            $totalBal = 0.0;
            $overdueCount = 0;

            foreach ($filtered as $idx => $bill) {
                $gross = (float) $bill->gross_amount;
                $correction = (float) $bill->correction_amount;
                $net = (float) $bill->net_approved_amount;
                $paid = (float) $bill->paid_amount;
                $bal = (float) $bill->balance_amount;

                $isCleared = ($bal <= 0.001);
                $dueStart = $bill->due_date
                    ? \Carbon\Carbon::createFromFormat('Y-m-d', $bill->due_date->format('Y-m-d'), 'Asia/Kolkata')->startOfDay()
                    : null;
                $od = ($dueStart !== null && !$isCleared && $todayStart->gt($dueStart))
                    ? (int) $dueStart->diffInDays($todayStart)
                    : 0;

                $totalGross += $gross;
                $totalCorrection += $correction;
                $totalNet += $net;
                $totalPaid += $paid;
                $totalBal += $bal;
                if ($od > 0) {
                    $overdueCount++;
                }

                $payments = $bill->payments->values();
                $defaultStatus = !$bill->verified_date
                    ? 'Pending Verify'
                    : ($isCleared ? 'Cleared' : ($paid > 0 ? 'Partially Paid' : 'Pending Release'));

                $runningPaid = 0.0;
                $firstDate = '—';
                $firstChq = '—';
                $firstPaid = 0.0;
                $firstBal = $bal;
                $firstStatus = $defaultStatus;

                if ($payments->isNotEmpty()) {
                    $p0 = $payments->first();
                    $firstDate = $p0->payment_date ? $p0->payment_date->format('d-M-Y') : '—';
                    $firstChq = $p0->reference_no ?: '—';
                    $firstPaid = (float) $p0->paid_amount;
                    $runningPaid += $firstPaid;
                    $firstBal = max(0.0, round($net - $runningPaid, 2));
                    if ($payments->count() === 1 && abs($firstBal - $bal) < 0.05) {
                        $firstBal = $bal;
                    }
                    $firstStatus = $firstBal <= 0.001 ? 'Cleared' : ($runningPaid > 0 ? 'Partially Paid' : $defaultStatus);
                }

                $rows[] = [
                    '_isSubRow' => false,
                    'sl' => (string) ($idx + 1),
                    'bill_no' => (string) $bill->ra_bill_number,
                    'contractor' => strtoupper((string) ($bill->contractor_name ?: ($bill->contractor->name ?? 'General Contractor'))),
                    'submit_date' => $bill->submit_date ? $bill->submit_date->format('d-M-Y') : '—',
                    'gross' => $gross,
                    'verified_date' => $bill->verified_date ? $bill->verified_date->format('d-M-Y') : '—',
                    'correction' => $correction,
                    'after_corr' => $net,
                    'due_date' => $bill->due_date ? $bill->due_date->format('d-M-Y') : '—',
                    'cheque_date' => $firstDate,
                    'cheque_no' => $firstChq,
                    'paid' => $firstPaid,
                    'balance' => $firstBal,
                    'status' => $firstStatus,
                    'overdue' => $od,
                ];

                if ($payments->count() > 1) {
                    for ($pIdx = 1; $pIdx < $payments->count(); $pIdx++) {
                        $pay = $payments->get($pIdx);
                        $subPaid = (float) $pay->paid_amount;
                        $runningPaid += $subPaid;
                        $subBal = max(0.0, round($net - $runningPaid, 2));
                        if ($pIdx === $payments->count() - 1 && abs($subBal - $bal) < 0.05) {
                            $subBal = $bal;
                        }
                        $subStatus = $subBal <= 0.001 ? 'Cleared' : ($runningPaid > 0 ? 'Partially Paid' : 'Pending Release');

                        $rows[] = [
                            '_isSubRow' => true,
                            'sl' => '',
                            'bill_no' => '',
                            'contractor' => '',
                            'submit_date' => '',
                            'gross' => 0,
                            'verified_date' => '',
                            'correction' => 0,
                            'after_corr' => 0,
                            'due_date' => '',
                            'cheque_date' => $pay->payment_date ? $pay->payment_date->format('d-M-Y') : '—',
                            'cheque_no' => $pay->reference_no ?: '—',
                            'paid' => $subPaid,
                            'balance' => $subBal,
                            'status' => $subStatus,
                            'overdue' => null,
                        ];
                    }
                }
            }

            $totals = [
                'totalGross' => $totalGross,
                'totalCorrection' => $totalCorrection,
                'totalNet' => $totalNet,
                'totalPaid' => $totalPaid,
                'totalBal' => $totalBal,
                'overdueCount' => $overdueCount,
            ];
        }

        if ($totals === null) {
            $mainRows = collect($rows)->filter(fn($r) => empty($r['_isSubRow']));
            $totals = [
                'totalGross' => $mainRows->sum(fn($r) => (float) ($r['gross'] ?? 0)),
                'totalCorrection' => $mainRows->sum(fn($r) => (float) ($r['correction'] ?? 0)),
                'totalNet' => $mainRows->sum(fn($r) => (float) ($r['after_corr'] ?? 0)),
                'totalPaid' => collect($rows)->sum(fn($r) => (float) ($r['paid'] ?? 0)),
                'totalBal' => $mainRows->sum(fn($r) => (float) ($r['balance'] ?? 0)),
                'overdueCount' => $mainRows->filter(fn($r) => (int) ($r['overdue'] ?? 0) > 0)->count(),
            ];
        }

        $reportTitle = $isContractorFiltered
            ? strtoupper($selectedContractor) . ' - CONTRACTOR PAYMENT RELEASE STATEMENT'
            : 'CONTRACTOR PAYMENT RELEASE REGISTER';

        if ($isContractorFiltered) {
            $slugBase = preg_replace('/[^A-Za-z0-9]+/', '_', $selectedContractor) . '_Payment_Release_Register';
        } elseif ($projectName !== 'All Projects') {
            $slugBase = preg_replace('/[^A-Za-z0-9]+/', '_', $projectName) . '_Payment_Release_Register';
        } else {
            $slugBase = 'Contractor_Payment_Release_Register';
        }
        $slugBase = trim((string) $slugBase, '_') ?: 'Contractor_Payment_Release_Register';
        $filename = "{$slugBase}_" . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.ra_bills_payment_release', [
            'rows' => $rows,
            'totals' => $totals,
            'project' => $project,
            'projectName' => $projectName,
            'reportTitle' => $reportTitle,
        ], $filename, [
            'format' => 'A4-L',
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 34,
            'margin_bottom' => 13,
            'download' => $request->boolean('download'),
        ]);
    }

    /**
     * Page 4: Dedicated Contractor Ledger View Page.
     */
    public function ledger(): View
    {
        $data = $this->getCommonData();
        return view('expenses.ra-bills.ledger', $data);
    }

    /**
     * Export filtered Contractor Account Statement Ledger to PDF using mPDF.
     */
    public function exportLedgerPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $projectId = trim((string) ($filters['project_id'] ?? $request->input('project_id', '')));
        $project = ($projectId !== '' && $projectId !== 'all')
            ? Project::find($projectId)
            : null;

        $projectName = trim((string) ($filters['project_name'] ?? $project?->name ?? ''));
        if ($projectName === '') {
            $projectName = 'All Projects';
        }

        $contractorTitle = trim((string) ($filters['contractor_name'] ?? 'All Contractors'));
        $isContractorFiltered = (bool) ($filters['is_contractor_filtered'] ?? ($contractorTitle !== '' && $contractorTitle !== 'All Contractors'));

        $rows = is_array($payload['rows'] ?? null) ? $payload['rows'] : null;
        $totals = is_array($payload['totals'] ?? null) ? $payload['totals'] : null;

        if ($rows === null) {
            $data = $this->getCommonData();
            $contractorId = trim((string) ($filters['contractor_id'] ?? $request->input('contractor_id', '')));
            $txType = trim((string) ($filters['type'] ?? $request->input('type', '')));
            $entries = ($data['allLedgerEntries'] ?? collect())->filter(function ($e) use ($projectId, $contractorId, $txType) {
                if ($projectId !== '' && $projectId !== 'all' && (string) ($e['project_id'] ?? '') !== $projectId) {
                    return false;
                }
                if ($contractorId !== '' && (string) ($e['contractor_id'] ?? '') !== $contractorId) {
                    return false;
                }
                if ($txType !== '' && ($e['type'] ?? '') !== $txType) {
                    return false;
                }
                return true;
            });

            $running = 0.0;
            $rows = [];
            foreach ($entries as $entry) {
                $debit = (float) ($entry['net_approved'] ?? 0);
                $credit = (float) ($entry['paid_amount'] ?? 0);
                $running += ($debit - $credit);

                $engName = trim((string) ($entry['engineer_name'] ?? ''));
                if ($engName !== '' && preg_match('/^([^(]+)/', $engName, $m)) {
                    $engName = trim($m[1]);
                } elseif (($entry['type'] ?? '') === 'CLAIM' && ($entry['status'] ?? '') === 'Verified') {
                    $engName = 'Site Engineer';
                }

                $rows[] = [
                    'date' => (string) ($entry['date_formatted'] ?: ($entry['date'] ?: '—')),
                    'contractor' => (string) ($entry['contractor_name'] ?? '—'),
                    'type' => ($entry['type'] ?? '') === 'CLAIM' ? 'Verified Claim' : 'Payment Released',
                    'ref' => (string) ($entry['ref_no'] ?? '—'),
                    'verified_engineer' => $engName ?: '—',
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance' => $running,
                ];
            }
        }

        if ($totals === null) {
            $sumDebit = collect($rows)->sum(fn($r) => (float) ($r['debit'] ?? 0));
            $sumCredit = collect($rows)->sum(fn($r) => (float) ($r['credit'] ?? 0));
            $totals = [
                'debit' => $sumDebit,
                'credit' => $sumCredit,
                'balance' => $sumDebit - $sumCredit,
            ];
        }

        $reportTitle = $isContractorFiltered
            ? strtoupper($contractorTitle) . ' - CONTRACTOR STATEMENT LEDGER'
            : 'CONTRACTOR LEDGER REPORT';

        if ($isContractorFiltered) {
            $slugBase = preg_replace('/[^A-Za-z0-9]+/', '_', $contractorTitle) . '_Ledger_Report';
        } elseif ($projectName !== 'All Projects') {
            $slugBase = preg_replace('/[^A-Za-z0-9]+/', '_', $projectName) . '_Contractor_Ledger_Report';
        } else {
            $slugBase = 'Contractor_Ledger_Report';
        }
        $slugBase = trim((string) $slugBase, '_') ?: 'Contractor_Ledger_Report';
        $filename = "{$slugBase}_" . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.ra_bills_ledger', [
            'rows' => $rows,
            'totals' => $totals,
            'project' => $project,
            'projectName' => $projectName,
            'reportTitle' => $reportTitle,
        ], $filename, [
            'format' => 'A4-L',
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 34,
            'margin_bottom' => 13,
            'download' => $request->boolean('download'),
        ]);
    }

    /**
     * Helper method to retrieve common data models and aggregations.
     */
    private function getCommonData(): array
    {
        $systemId = Auth::user()->system_id ?? 1;

        $raBills = RaBill::with([
            'contractor',
            'project',
            'unit',
            'payments' => function ($query) {
                $query->orderBy('payment_date', 'asc')->orderBy('id', 'asc')->with(['companyBankAccount', 'voucher']);
            }
        ])
            ->where('system_id', $systemId)
            ->orderBy('id', 'desc')
            ->get()
            ->each(function ($bill) {
                $bill->setAttribute('verification_lock', $this->getVerificationEditRestriction($bill));
            });

        $contractors = Payee::where('system_id', $systemId)
            ->whereIn('type', ['Contractor', 'Supplier'])
            ->with('linkedAccount')
            ->orderBy('name')
            ->get();

        $projects = Project::where('system_id', $systemId)
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);
        if ($projects->isEmpty()) {
            $projects = Project::orderBy('name')->get(['id', 'name', 'is_active']);
        }
        $activeProject = $projects->firstWhere('is_active', true) ?? $projects->first();
        $defaultProjectId = (string) ($activeProject?->id ?? '');

        $units = Unit::orderBy('door_no')->get(['id', 'door_no', 'project_id']);

        $engineers = Engineer::where('is_active', true)->orderBy('name')->get();
        if ($engineers->isEmpty()) {
            Engineer::firstOrCreate(['engineer_code' => 'ENG-001'], ['name' => 'Rahul Accountant', 'designation' => 'Site Engineer', 'is_active' => true]);
            Engineer::firstOrCreate(['engineer_code' => 'ENG-002'], ['name' => 'Anand Kumar', 'designation' => 'Senior Project Engineer', 'is_active' => true]);
            Engineer::firstOrCreate(['engineer_code' => 'ENG-003'], ['name' => 'Suresh Nair', 'designation' => 'Civil Engineer', 'is_active' => true]);
            $engineers = Engineer::where('is_active', true)->orderBy('name')->get();
        }

        $companyBankAccounts = CompanyBankAccount::where('status', 'active')
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        // Payment Modes from PaymentMode Master
        $paymentModes = PaymentMode::where('system_id', $systemId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        if ($paymentModes->isEmpty()) {
            $paymentModes = PaymentMode::where('status', 'active')->orderBy('name')->get();
        }

        if ($paymentModes->isEmpty()) {
            $paymentModes = collect([
                (object) ['code' => 'NEFT', 'name' => 'NEFT Transfer'],
                (object) ['code' => 'RTGS', 'name' => 'RTGS Transfer'],
                (object) ['code' => 'Cheque', 'name' => 'Cheque'],
                (object) ['code' => 'UPI', 'name' => 'UPI / Net Banking'],
                (object) ['code' => 'Cash', 'name' => 'Cash'],
            ]);
        }

        // Calculate KPI summaries
        $totalGross = $raBills->sum('gross_amount');
        $totalCorrections = $raBills->sum('correction_amount');
        $totalNetApproved = $raBills->sum('net_approved_amount');
        $totalPaid = $raBills->sum('paid_amount');
        $totalBalance = $raBills->sum('balance_amount');

        // Section 2: Contractor Master & Ledger Aggregations
        $contractorLedgerSummaries = $contractors->map(function ($c) use ($raBills) {
            $cBills = $raBills->filter(fn($b) => $b->contractor_id == $c->id);
            return [
                'id'                 => $c->id,
                'name'               => $c->name,
                'type'               => $c->type,
                'phone'              => $c->phone,
                'email'              => $c->email,
                'gstin'              => $c->gstin,
                'pan'                => $c->pan,
                'address'            => $c->address,
                'account_code'       => $c->linkedAccount?->code ?? 'N/A',
                'total_gross'        => (float) $cBills->sum('gross_amount'),
                'total_corrections'  => (float) $cBills->sum('correction_amount'),
                'total_net_approved' => (float) $cBills->sum('net_approved_amount'),
                'total_paid'         => (float) $cBills->sum('paid_amount'),
                'total_balance'      => (float) $cBills->sum('balance_amount'),
                'bills_count'        => $cBills->count(),
            ];
        });

        // Look up or initialize Journal Vouchers for these RA Bills
        $raVoucherType = VoucherType::firstOrCreate(
            ['code' => 'CONTRACTOR_RA_BILL'],
            [
                'name'        => 'Contractor RA Bill Voucher',
                'prefix'      => 'JV-RA',
                'description' => 'Generated on site engineer verified RA bill',
                'is_active'   => true,
            ]
        );

        $journalVouchersByRaId = JournalVoucher::where('voucher_type_id', $raVoucherType->id)
            ->whereIn('reference_id', $raBills->pluck('id'))
            ->get()
            ->keyBy('reference_id');

        // Auto-sync any existing verified bills that don't have a journal voucher yet
        $hasNewSync = false;
        foreach ($raBills as $bill) {
            if (!empty($bill->verified_date) && (float) $bill->net_approved_amount > 0 && !$journalVouchersByRaId->has($bill->id)) {
                $this->recordRaBillJournalVoucher($bill);
                $hasNewSync = true;
            }
        }

        if ($hasNewSync) {
            $journalVouchersByRaId = JournalVoucher::where('voucher_type_id', $raVoucherType->id)
                ->whereIn('reference_id', $raBills->pluck('id'))
                ->get()
                ->keyBy('reference_id');
        }

        // Look up or initialize Contractor Payment Journal Vouchers
        $cpVoucherType = VoucherType::firstOrCreate(
            ['code' => 'CONTRACTOR_PAYMENT'],
            [
                'name'        => 'Contractor Payment Release',
                'prefix'      => 'JV-CP',
                'description' => 'Generated on contractor payment disbursement',
                'is_active'   => true,
            ]
        );

        $paymentJvsByPayId = JournalVoucher::where('voucher_type_id', $cpVoucherType->id)
            ->whereIn('reference_id', $raBills->flatMap->payments->pluck('id'))
            ->get()
            ->keyBy('reference_id');

        // Auto-sync any existing disbursements that don't have a journal voucher yet
        $hasNewPaySync = false;
        foreach ($raBills as $bill) {
            foreach ($bill->payments as $pay) {
                if ((float) $pay->paid_amount > 0 && !$paymentJvsByPayId->has($pay->id)) {
                    $this->recordContractorPaymentJournalVoucher($bill, $pay, [
                        'company_bank_account_id' => $pay->company_bank_account_id,
                        'reference_no'            => $pay->reference_no,
                    ]);
                    $hasNewPaySync = true;
                }
            }
        }

        if ($hasNewPaySync) {
            $paymentJvsByPayId = JournalVoucher::where('voucher_type_id', $cpVoucherType->id)
                ->whereIn('reference_id', $raBills->flatMap->payments->pluck('id'))
                ->get()
                ->keyBy('reference_id');
        }

        // Detailed Ledger Statement Entries (Claims & Payment Releases)
        $allLedgerEntries = collect();
        foreach ($raBills as $bill) {
            $cName = $bill->contractor?->name ?: ($bill->contractor_name ?? 'Contractor');
            $pName = $bill->project?->name ?? 'Site Project';
            $uName = $bill->unit_name ?: ($bill->unit?->door_no ?? '');

            // 1. Verified RA Bill Claim (Accrued Credit)
            $jv = $journalVouchersByRaId->get($bill->id);
            $claimDate = $bill->verified_date ?: ($bill->submit_date ?: $bill->created_at);
            
            $allLedgerEntries->push([
                'type'              => 'CLAIM',
                'date'              => $claimDate ? $claimDate->format('Y-m-d') : null,
                'date_formatted'    => $claimDate ? $claimDate->format('d/m/Y') : '',
                'contractor_id'     => $bill->contractor_id,
                'contractor_name'   => $cName,
                'project_id'        => $bill->project_id,
                'project_name'      => $pName,
                'unit_name'         => $uName,
                'ra_bill_id'        => $bill->id,
                'ra_bill_number'    => $bill->ra_bill_number,
                'engineer_name'     => $bill->engineer_name ?? '',
                'particulars'       => "RA Bill #{$bill->ra_bill_number} Verification Sign-off" . ($bill->engineer_name ? " (By: {$bill->engineer_name})" : ''),
                'gross_amount'      => (float) $bill->gross_amount,
                'correction_amount' => (float) $bill->correction_amount,
                'net_approved'      => (float) $bill->net_approved_amount,
                'paid_amount'       => 0.00,
                'status'            => $bill->verified_date ? 'Verified' : 'Submitted',
                'voucher_id'        => $jv?->id,
                'jv_id'             => $jv?->id,
                'ref_no'            => $jv ? $jv->voucher_no : "RA-{$bill->ra_bill_number}",
            ]);

            // 2. Disbursed Payment Release (Payment Debit)
            foreach ($bill->payments as $pay) {
                $bankName = $pay->companyBankAccount?->bank_name ?? 'Bank';
                $payJv = $paymentJvsByPayId->get($pay->id);
                $allLedgerEntries->push([
                    'type'              => 'DISBURSEMENT',
                    'date'              => $pay->payment_date ? $pay->payment_date->format('Y-m-d') : null,
                    'date_formatted'    => $pay->payment_date ? $pay->payment_date->format('d/m/Y') : '',
                    'contractor_id'     => $bill->contractor_id,
                    'contractor_name'   => $cName,
                    'project_id'        => $bill->project_id,
                    'project_name'      => $pName,
                    'unit_name'         => $uName,
                    'ra_bill_id'        => $bill->id,
                    'ra_bill_number'    => $bill->ra_bill_number,
                    'engineer_name'     => $bill->engineer_name ?? '',
                    'particulars'       => "Payment Released for RA Bill #{$bill->ra_bill_number} via {$bankName} ({$pay->payment_mode})",
                    'gross_amount'      => 0.00,
                    'correction_amount' => 0.00,
                    'net_approved'      => 0.00,
                    'paid_amount'       => (float) $pay->paid_amount,
                    'status'            => 'Disbursed',
                    'payment_id'        => $pay->id,
                    'voucher_id'        => $pay->voucher_id,
                    'jv_id'             => $payJv?->id,
                    'ref_no'            => $payJv ? $payJv->voucher_no : ($pay->reference_no ?: "PAY-{$pay->id}"),
                ]);
            }
        }

        // Sort ledger entries chronologically (Claims before Disbursements on the same day)
        $allLedgerEntries = $allLedgerEntries->sortBy(function ($entry) {
            $typeSort = $entry['type'] === 'CLAIM' ? 1 : 2;
            return $entry['date'] . '-' . $typeSort . '-' . str_pad((string)($entry['ra_bill_id'] ?? 0), 10, '0', STR_PAD_LEFT) . '-' . str_pad((string)($entry['payment_id'] ?? 0), 10, '0', STR_PAD_LEFT);
        })->values();

        $existingReferenceNos = $this->getExistingReferenceNos();

        return compact(
            'raBills',
            'contractors',
            'projects',
            'defaultProjectId',
            'units',
            'engineers',
            'companyBankAccounts',
            'totalGross',
            'totalCorrections',
            'totalNetApproved',
            'totalPaid',
            'totalBalance',
            'contractorLedgerSummaries',
            'allLedgerEntries',
            'paymentModes',
            'existingReferenceNos'
        );
    }

    private function getExistingReferenceNos(): array
    {
        $refs = [];

        $raRefs = RaBillPayment::whereNotNull('reference_no')
            ->where('reference_no', '!=', '')
            ->pluck('reference_no');
        foreach ($raRefs as $r) {
            $t = trim((string) $r);
            if ($t !== '') {
                $norm = strtolower($t);
                $refs[$norm] = $norm;
            }
        }

        $receiptRefs = DB::table('receipts')
            ->whereNotNull('reference_no')
            ->where('reference_no', '!=', '')
            ->pluck('reference_no');
        foreach ($receiptRefs as $r) {
            $t = trim((string) $r);
            if ($t !== '') {
                $norm = strtolower($t);
                $refs[$norm] = $norm;
            }
        }

        $voucherRefs = DB::table('vouchers')
            ->where('status', 'Posted')
            ->whereNotNull('reference_no')
            ->pluck('reference_no');
        foreach ($voucherRefs as $vRef) {
            $raw = trim((string) $vRef);
            if ($raw === '') {
                continue;
            }
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $inner = trim((string) ($decoded['reference_no'] ?? ''));
                if ($inner !== '') {
                    $norm = strtolower($inner);
                    $refs[$norm] = $norm;
                }
            } else {
                $norm = strtolower($raw);
                $refs[$norm] = $norm;
            }
        }

        return array_values($refs);
    }

    private function isDuplicateReferenceNo(string $referenceNo): bool
    {
        $trimmed = trim($referenceNo);
        if ($trimmed === '') {
            return false;
        }
        return in_array(strtolower($trimmed), $this->getExistingReferenceNos(), true);
    }

    /**
     * Step 2.1 / 3.1: Log new Contractor Inward RA Bill.
     */
    public function store(Request $request): RedirectResponse
    {
        $systemId = Auth::user()->system_id ?? 1;

        $validated = $request->validate([
            'ra_bill_number' => [
                'required',
                'string',
                Rule::unique('ra_bills', 'ra_bill_number')->where('system_id', $systemId),
            ],
            'contractor_id'     => ['required', 'exists:payees,id'],
            'contractor_name'   => ['nullable', 'string', 'max:255'],
            'project_id'        => ['required', 'exists:projects,id'],
            'unit_id'           => ['nullable', 'exists:hindustan_units,id'],
            'submit_date'       => ['required', 'date'],
            'gross_amount'      => ['required', 'numeric', 'min:0.01'],
            'due_date'          => ['nullable', 'date'],
            'remarks'           => ['nullable', 'string', 'max:500'],
        ], [
            'ra_bill_number.required' => 'The RA Bill Number field is required.',
            'ra_bill_number.unique'   => 'This RA Bill Number already exists for your company.',
            'contractor_id.required'  => 'The Contractor field is required.',
            'project_id.required'     => 'The Site Project field is required.',
            'unit_id.required'        => 'The Unit field is required.',
            'submit_date.required'    => 'The Submit Date field is required.',
            'gross_amount.required'   => 'The Gross Amount field is required.',
        ]);

        $gross = (float) $validated['gross_amount'];

        $contractorName = $validated['contractor_name'] ?? null;
        if (!empty($validated['contractor_id']) && empty($contractorName)) {
            $contractorName = Payee::find($validated['contractor_id'])?->name;
        }

        $unitName = null;
        if (!empty($validated['unit_id'])) {
            $unitName = Unit::find($validated['unit_id'])?->door_no;
        }

        $raBill = RaBill::create([
            'system_id'             => $systemId,
            'ra_bill_number'        => $validated['ra_bill_number'],
            'contractor_id'         => $validated['contractor_id'] ?? null,
            'contractor_name'       => $contractorName,
            'project_id'            => $validated['project_id'] ?? null,
            'unit_id'               => $validated['unit_id'] ?? null,
            'unit_name'             => $unitName,
            'submit_date'           => $validated['submit_date'],
            'gross_amount'          => $gross,
            'additional_amount'     => 0.00,
            'additional_percentage' => 0.00,
            'verified_date'         => null,
            'engineer_name'         => null,
            'correction_amount'     => 0.00,
            'net_approved_amount'   => $gross,
            'due_date'              => $validated['due_date'] ?? null,
            'paid_amount'           => 0.00,
            'balance_amount'        => $gross,
            'status'                => 'submitted',
            'remarks'               => $validated['remarks'] ?? null,
            'created_by'            => Auth::id(),
        ]);

        return redirect()->route('expenses.ra-bills.verification')
            ->with('success', "✅ Contractor RA Bill #{$validated['ra_bill_number']} logged successfully!");
    }

    /**
     * Step 2.2 / 3.2: Site Engineer Verification & Corrections / Additional Work Sign-Off.
     */
    public function verify(Request $request, int $id): RedirectResponse
    {
        $raBill = RaBill::with(['contractor', 'payments'])->findOrFail($id);
        $restriction = $this->getVerificationEditRestriction($raBill);

        if ($restriction['is_restricted']) {
            if ($this->detectLockedVerificationFieldChanges($raBill, $request->all())) {
                return redirect()->back()
                    ->withErrors(['verify_lock' => $restriction['message']])
                    ->with('error', $restriction['message'])
                    ->withInput();
            }

            $remarksValidated = $request->validate([
                'remarks' => ['nullable', 'string', 'max:500'],
            ]);

            $raBill->update([
                'remarks' => $remarksValidated['remarks'] ?? null,
            ]);

            return redirect()->back()
                ->with('success', "✅ Verification remarks updated for RA Bill #{$raBill->ra_bill_number}.");
        }

        $gross = (float) $raBill->gross_amount;

        $validated = $request->validate([
            'verified_date'          => ['required', 'date'],
            'engineer_id'            => ['required', 'exists:engineers,id'],
            'engineer_name'          => ['nullable', 'string', 'max:255'],
            'correction_amount'      => ['required', 'numeric', 'min:0', 'max:' . $gross],
            'additional_percentage'  => ['nullable', 'numeric', 'min:0'],
            'additional_amount'      => ['nullable', 'numeric', 'min:0'],
            'due_date'               => ['nullable', 'date'],
            'remarks'                => ['nullable', 'string', 'max:500'],
        ], [
            'correction_amount.max' => 'Correction cannot exceed the RA Bill Gross Amount of ₹'
                . number_format($gross, 2) . '.',
        ]);

        $engineerName = $validated['engineer_name'] ?? null;
        if (!empty($validated['engineer_id'])) {
            $eng = Engineer::find($validated['engineer_id']);
            if ($eng) {
                $engineerName = $eng->name . ($eng->designation ? " ({$eng->designation})" : '');
            }
        }
        if (empty($engineerName)) {
            $engineerName = 'Site Engineer';
        }

        DB::transaction(function () use ($raBill, $validated, $engineerName, $gross) {
            $correction = (float) $validated['correction_amount'];
            $afterCorrection = max(0.00, $gross - $correction);

            $additionalPercent = isset($validated['additional_percentage']) && $validated['additional_percentage'] !== ''
                ? (float) $validated['additional_percentage']
                : null;
            $additionalAmount = isset($validated['additional_amount']) && $validated['additional_amount'] !== ''
                ? (float) $validated['additional_amount']
                : null;

            // Calculate Additional Work with respect to After-Correction Amount
            if ($additionalPercent !== null && $additionalPercent > 0 && $afterCorrection > 0 && ($additionalAmount === null || $additionalAmount <= 0)) {
                $additionalAmount = round(($afterCorrection * $additionalPercent) / 100, 2);
            } elseif ($additionalAmount !== null && $additionalAmount > 0 && $afterCorrection > 0 && ($additionalPercent === null || $additionalPercent <= 0)) {
                $additionalPercent = round(($additionalAmount / $afterCorrection) * 100, 2);
            } elseif ($additionalPercent !== null && $additionalPercent > 0 && $afterCorrection > 0 && $additionalAmount !== null && $additionalAmount > 0) {
                $additionalAmount = round(($afterCorrection * $additionalPercent) / 100, 2);
            } else {
                $additionalAmount = 0.00;
                $additionalPercent = 0.00;
            }

            $netApproved = max(0.00, $afterCorrection + $additionalAmount);
            $paid = (float) $raBill->paid_amount;
            $balance = max(0.00, $netApproved - $paid);

            $status = 'pending';
            if ($paid >= $netApproved && $netApproved > 0) {
                $status = 'cleared';
            } elseif ($paid > 0) {
                $status = 'partially_paid';
            }

            $raBill->update([
                'verified_date'         => $validated['verified_date'],
                'engineer_name'         => $engineerName,
                'correction_amount'     => $correction,
                'additional_amount'     => $additionalAmount,
                'additional_percentage' => $additionalPercent,
                'net_approved_amount'   => $netApproved,
                'due_date'              => $validated['due_date'] ?? $raBill->due_date,
                'balance_amount'        => $balance,
                'status'                => $status,
                'remarks'               => $validated['remarks'] ?? $raBill->remarks,
            ]);

            // Create or update double-entry accounting postings in journal_vouchers & journal_entries
            $this->recordRaBillJournalVoucher($raBill);
        });

        return redirect()->back()
            ->with('success', "✅ Site Engineer Verification & Corrections applied for RA Bill #{$raBill->ra_bill_number}!");
    }

    /**
     * Step 2.4 & 3.5: Disburse Staggered Payment & Generate Payment Voucher.
     */
    public function disburse(Request $request, int $id): RedirectResponse
    {
        $raBill = RaBill::findOrFail($id);

        if (!$raBill->verified_date) {
            return redirect()->back()->with('error', '⚠️ Payment disbursement can only be processed after Site Engineer Verification Sign-Off.');
        }

        if ((float) $raBill->balance_amount <= 0.00) {
            return redirect()->back()->with('error', '⚠️ This RA Bill is already fully cleared. No further disbursement is allowed.');
        }

        $validated = $request->validate([
            'payment_date'            => ['required', 'date'],
            'paid_amount'             => ['required', 'numeric', 'min:0.01', 'max:' . (float) $raBill->balance_amount],
            'payment_mode'            => ['required', 'string'],
            'company_bank_account_id' => ['required', 'exists:company_bank_accounts,id'],
            'reference_no'            => ['required', 'string', 'max:100'],
            'remarks'                 => ['nullable', 'string', 'max:500'],
            'is_historical'           => ['nullable', 'boolean'],
        ]);

        $trimmedRef = trim((string) ($validated['reference_no'] ?? ''));
        if ($trimmedRef !== '' && $this->isDuplicateReferenceNo($trimmedRef)) {
            return redirect()->back()
                ->with('error', 'This reference number already exists.')
                ->withErrors(['reference_no' => 'This reference number already exists.'])
                ->withInput();
        }

        $service = app(ChequeRealizationService::class);

        try {
            $voucher = DB::transaction(function () use ($raBill, $validated, $service, $request) {
                $contractorName = $raBill->contractor_name ?: ($raBill->contractor?->name ?? 'Contractor');

                $voucher = $service->recordPayment([
                    'company_bank_account_id' => (int) $validated['company_bank_account_id'],
                    'payee_id'                => $raBill->contractor_id,
                    'payee_name'              => $contractorName,
                    'amount'                  => (float) $validated['paid_amount'],
                    'payment_date'            => $validated['payment_date'],
                    'payment_mode'            => $validated['payment_mode'],
                    'reference_no'            => $validated['reference_no'] ?? null,
                    'purpose'                 => 'contractor_payment',
                    'narration'               => "Staggered RA Bill Disbursement for #{$raBill->ra_bill_number} ({$contractorName})",
                    'created_by'              => Auth::id(),
                    'system_id'               => Auth::user()->system_id ?? 1,
                    'is_historical'           => $request->boolean('is_historical'),
                ]);

                $payment = RaBillPayment::create([
                    'system_id'               => Auth::user()->system_id ?? 1,
                    'ra_bill_id'              => $raBill->id,
                    'payment_date'            => $validated['payment_date'],
                    'paid_amount'             => (float) $validated['paid_amount'],
                    'payment_mode'            => $validated['payment_mode'],
                    'company_bank_account_id' => (int) $validated['company_bank_account_id'],
                    'reference_no'            => $validated['reference_no'] ?? null,
                    'voucher_id'              => $voucher->id,
                    'status'                  => 'paid',
                    'is_historical'           => $request->boolean('is_historical'),
                    'remarks'                 => $validated['remarks'] ?? null,
                    'created_by'              => Auth::id(),
                ]);

                // Create double-entry accounting posting in journal_vouchers & journal_entries
                $this->recordContractorPaymentJournalVoucher($raBill, $payment, $validated);

                $raBill->recalculateBalances();

                return $voucher;
            });

            $bank = CompanyBankAccount::find($validated['company_bank_account_id'])?->bank_name ?? 'Bank';
            $formattedAmount = number_format((float) $validated['paid_amount'], 2);

            return redirect()->route('vouchers.payment-voucher-print', $voucher->id)
                ->with('success', "✅ Staggered Disbursement of ₹{$formattedAmount} released via {$bank}! Payment Voucher #{$voucher->voucher_number} generated.");
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Delete an RA bill record if in pending state.
     */
    public function destroy(int $id): RedirectResponse
    {
        $raBill = RaBill::findOrFail($id);

        if ($raBill->paid_amount > 0) {
            return redirect()->back()->with('error', 'Cannot delete an RA Bill with logged payment disbursements.');
        }

        $raBill->delete();

        return redirect()->back()
            ->with('success', 'RA Bill deleted successfully.');
    }

    /**
     * Store a new Contractor Master record with auto-linked liability ledger account.
     */
    public function storeContractor(Request $request): RedirectResponse
    {
        $systemId = Auth::user()->system_id ?? 1;

        $request->validate([
            'name'    => 'required|string|max:191|unique:payees,name,NULL,id,system_id,' . $systemId . ',type,Contractor',
            'phone'   => 'nullable|string|max:50',
            'email'   => 'nullable|email|max:191',
            'gstin'   => 'nullable|string|size:15|alpha_num',
            'pan'     => 'nullable|string|max:100',
            'address' => 'nullable|string',
        ], [
            'name.required' => 'Contractor Name is required.',
            'name.unique'   => 'A Contractor or Payee with this name already exists.',
        ]);

        DB::transaction(function () use ($request, $systemId) {
            $baseCode = 'SUP-ACC-';
            $existingCodes = Account::where('system_id', $systemId)
                ->where('code', 'like', $baseCode . '%')
                ->pluck('code');

            $maxId = 0;
            foreach ($existingCodes as $code) {
                $idPart = (int) str_replace($baseCode, '', $code);
                if ($idPart > $maxId) {
                    $maxId = $idPart;
                }
            }
            $nextId = $maxId + 1;
            $accountCode = $baseCode . str_pad((string)$nextId, 4, '0', STR_PAD_LEFT);

            $account = Account::create([
                'system_id' => $systemId,
                'code'      => $accountCode,
                'name'      => $request->name . ' (Payable)',
                'type'      => 'Liability',
                'is_active' => true,
            ]);

            Payee::create([
                'system_id'         => $systemId,
                'type'              => 'Contractor',
                'name'              => $request->name,
                'phone'             => $request->phone,
                'email'             => $request->email,
                'gstin'             => $request->gstin,
                'pan'               => $request->pan,
                'address'           => $request->address,
                'linked_account_id' => $account->id,
            ]);
        });

        return redirect()->back()
            ->with('success', '✅ Contractor registered successfully and ledger account created!');
    }

    /**
     * Create or update double-entry accounting postings in journal_vouchers & journal_entries
     * for verified Contractor RA Bills (following the pattern in SalesController).
     */
    protected function recordRaBillJournalVoucher(RaBill $raBill): void
    {
        $netApproved = (float) $raBill->net_approved_amount;
        if ($netApproved <= 0.00) {
            return;
        }

        try {
            // 1. Ensure required Chart of Accounts exist
            $requiredAccounts = [
                '4002' => ['name' => 'Contractor Work Expenses', 'type' => 'EXPENSE'],
                '2002' => ['name' => 'Contractor Payable',      'type' => 'LIABILITY'],
            ];

            foreach ($requiredAccounts as $accCode => $accInfo) {
                ChartOfAccount::firstOrCreate(
                    ['account_code' => $accCode],
                    [
                        'account_name' => $accInfo['name'],
                        'account_type' => $accInfo['type'],
                        'is_active'    => true,
                    ]
                );
            }

            // 2. Ensure VoucherType exists (Code: CONTRACTOR_RA_BILL, ID: 6, Prefix: JV-RA)
            $voucherType = VoucherType::firstOrCreate(
                ['code' => 'CONTRACTOR_RA_BILL'],
                [
                    'name'        => 'Contractor RA Bill Voucher',
                    'prefix'      => 'JV-RA',
                    'description' => 'Generated on site engineer verified RA bill',
                    'is_active'   => true,
                ]
            );

            $contractorName = $raBill->contractor_name ?: ($raBill->contractor?->name ?? 'Contractor');
            $engName = $raBill->engineer_name ? " (Verified by: {$raBill->engineer_name})" : '';
            $narration = "Verified RA Bill #{$raBill->ra_bill_number} - {$contractorName}{$engName}";
            $date = $raBill->verified_date ? $raBill->verified_date->format('Y-m-d') : date('Y-m-d');
            $year = $raBill->verified_date ? $raBill->verified_date->format('Y') : date('Y');

            // 3. Resolve unique voucher number
            $existingVoucher = JournalVoucher::where('voucher_type_id', $voucherType->id)
                ->where('reference_id', $raBill->id)
                ->first();

            if ($existingVoucher) {
                $voucherNo = $existingVoucher->voucher_no;
            } else {
                $baseVoucherNo = 'JV-RA-' . $year . '-' . str_pad((string) $raBill->id, 4, '0', STR_PAD_LEFT);
                $voucherNo = $baseVoucherNo;
                $suffix = 1;
                while (JournalVoucher::where('voucher_no', $voucherNo)->exists()) {
                    $voucherNo = $baseVoucherNo . '-' . $suffix;
                    $suffix++;
                }
            }

            // 4. Create or update Journal Voucher header
            $journalVoucher = JournalVoucher::updateOrCreate(
                [
                    'voucher_type_id' => $voucherType->id,
                    'reference_id'    => $raBill->id,
                ],
                [
                    'voucher_no'   => $voucherNo,
                    'voucher_date' => $date,
                    'narration'    => $narration,
                    'is_active'    => true,
                ]
            );

            // 5. Clear previous entries for this voucher (avoids duplicates on re-verification)
            JournalEntry::where('voucher_id', $journalVoucher->id)->delete();

            $contractorId = $raBill->contractor_id ?: ($raBill->contractor?->id ?? null);

            // 6. Debit: Contractor Work Expenses (Expense increases)
            JournalEntry::create([
                'voucher_id'     => $journalVoucher->id,
                'account_id'     => '4002',
                'entity_type'    => 'CONTRACTOR',
                'entity_id'      => $contractorId,
                'debit_amount'   => $netApproved,
                'credit_amount'  => 0.00,
                'line_narration' => "Contractor Work Expenses ({$contractorName} - RA #{$raBill->ra_bill_number})",
            ]);

            // 7. Credit: Contractor Payables (Liability increases)
            JournalEntry::create([
                'voucher_id'     => $journalVoucher->id,
                'account_id'     => '2002',
                'entity_type'    => 'CONTRACTOR',
                'entity_id'      => $contractorId,
                'debit_amount'   => 0.00,
                'credit_amount'  => $netApproved,
                'line_narration' => "Contractor Payables Liability ({$contractorName} - RA #{$raBill->ra_bill_number})",
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Journal Voucher Creation Error on RA Bill #' . $raBill->id . ': ' . $e->getMessage());
        }
    }

    /**
     * Create double-entry accounting postings in journal_vouchers & journal_entries
     * for Contractor Payment Release (debits Contractor Payables, credits Bank Account).
     */
    protected function recordContractorPaymentJournalVoucher(RaBill $raBill, RaBillPayment $payment, array $validated): void
    {
        $paidAmount = (float) $payment->paid_amount;
        if ($paidAmount <= 0.00) {
            return;
        }

        try {
            // 1. Ensure required Chart of Accounts exist
            $bankModel = !empty($validated['company_bank_account_id'])
                ? CompanyBankAccount::find($validated['company_bank_account_id'])
                : null;
            $bankName = $bankModel?->bank_name ?? 'Bank Account';
            $allBankNames = CompanyBankAccount::pluck('bank_name')->filter()->unique()->implode(' / ');
            $bankAccountName = 'Bank Balances (' . ($allBankNames ?: 'Karnataka Bank / HDFC Escrow') . ')';
            $requiredAccounts = [
                '2002' => ['name' => 'Contractor Payables', 'type' => 'LIABILITY'],
                '1001' => ['name' => 'Bank Balances', 'type' => 'ASSET']
            ];

            foreach ($requiredAccounts as $accCode => $accInfo) {
                ChartOfAccount::firstOrCreate(
                    ['account_code' => $accCode],
                    [
                        'account_name' => $accInfo['name'],
                        'account_type' => $accInfo['type'],
                        'is_active'    => true,
                    ]
                );
            }

            // 2. Ensure VoucherType exists (Code: CONTRACTOR_PAYMENT, Prefix: JV-CP)
            $voucherType = VoucherType::firstOrCreate(
                ['code' => 'CONTRACTOR_PAYMENT'],
                [
                    'name'        => 'Contractor Payment Release',
                    'prefix'      => 'JV-CP',
                    'description' => 'Generated on contractor payment disbursement',
                    'is_active'   => true,
                ]
            );

            $contractorName = $raBill->contractor_name ?: ($raBill->contractor?->name ?? 'Contractor');
            $date = $payment->payment_date ? \Carbon\Carbon::parse($payment->payment_date)->format('Y-m-d') : date('Y-m-d');
            $year = date('Y', strtotime($date));

            // 3. Resolve unique voucher number
            $existingVoucher = JournalVoucher::where('voucher_type_id', $voucherType->id)
                ->where('reference_id', $payment->id)
                ->first();

            if ($existingVoucher) {
                $voucherNo = $existingVoucher->voucher_no;
            } else {
                $baseVoucherNo = 'JV-CP-' . $year . '-' . str_pad((string) $payment->id, 4, '0', STR_PAD_LEFT);
                $voucherNo = $baseVoucherNo;
                $suffix = 1;
                while (JournalVoucher::where('voucher_no', $voucherNo)->exists()) {
                    $voucherNo = $baseVoucherNo . '-' . $suffix;
                    $suffix++;
                }
            }

            // 4. Create or update Journal Voucher header
            $journalVoucher = JournalVoucher::updateOrCreate(
                [
                    'voucher_type_id' => $voucherType->id,
                    'reference_id'    => $payment->id,
                ],
                [
                    'voucher_no'   => $voucherNo,
                    'voucher_date' => $date,
                    'narration'    => "Contractor Payment Release for RA Bill #{$raBill->ra_bill_number} to {$contractorName} via {$bankName}",
                    'is_active'    => true,
                ]
            );

            // 5. Clear previous entries for this voucher (avoids duplicates)
            JournalEntry::where('voucher_id', $journalVoucher->id)->delete();

            $contractorId = $raBill->contractor_id ?: ($raBill->contractor?->id ?? null);
            $bankAccountId = $validated['company_bank_account_id'] ?? $bankModel?->id ?? null;

            // 6. Debit: Contractor Payables (Liability Clears)
            JournalEntry::create([
                'voucher_id'     => $journalVoucher->id,
                'account_id'     => '2002',
                'entity_type'    => 'CONTRACTOR',
                'entity_id'      => $contractorId,
                'debit_amount'   => $paidAmount,
                'credit_amount'  => 0.00,
                'line_narration' => "Contractor Payables Cleared ({$contractorName} - RA #{$raBill->ra_bill_number})",
            ]);

            // 7. Credit: Bank Account (Asset Decreases)
            JournalEntry::create([
                'voucher_id'     => $journalVoucher->id,
                'account_id'     => '1001',
                'entity_type'    => 'BANK',
                'entity_id'      => $bankAccountId,
                'debit_amount'   => 0.00,
                'credit_amount'  => $paidAmount,
                'line_narration' => "Payment Disbursed via {$bankName} (Ref: " . ($validated['reference_no'] ?? 'N/A') . ")",
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Journal Voucher Creation Error on RA Payment #' . $payment->id . ': ' . $e->getMessage());
        }
    }

    private function getVerificationEditRestriction(RaBill $raBill): array
    {
        $raBill->loadMissing(['contractor', 'payments']);

        $isVerified = !empty($raBill->verified_date);
        $paymentsCount = $raBill->payments->count();
        $paidAmount = round((float) $raBill->paid_amount, 2);
        $hasPayments = $paymentsCount > 0 || $paidAmount > 0;
        $isRestricted = $isVerified || $hasPayments;

        $contractorName = $raBill->contractor?->name ?: ($raBill->contractor_name ?: 'Contractor');
        $billLabel = "RA Bill #{$raBill->ra_bill_number} ({$contractorName})";

        $reasons = [];
        if ($isVerified) {
            $verDateStr = $raBill->verified_date ? $raBill->verified_date->format('d/m/Y') : '';
            $reasons[] = 'verification sign-off has already been completed' . ($verDateStr !== '' ? " on {$verDateStr}" : '') . ' and moved to Contractor Payout';
        }
        if ($hasPayments) {
            $reasons[] = 'payment disbursement has already proceeded (₹' . number_format($paidAmount, 2)
                . ($paymentsCount > 0 ? " across {$paymentsCount} payment" . ($paymentsCount === 1 ? '' : 's') : '') . ')';
        }

        $message = $isRestricted
            ? "Verification amounts, dates, engineer, and deductions cannot be edited for {$billLabel} because " . implode(' and ', $reasons) . '. Only Verification Remarks can be edited.'
            : null;

        return [
            'is_restricted'  => $isRestricted,
            'is_verified'    => $isVerified,
            'has_payments'   => $hasPayments,
            'payments_count' => $paymentsCount,
            'paid_amount'    => $paidAmount,
            'bill_label'     => $billLabel,
            'message'        => $message,
        ];
    }

    private function detectLockedVerificationFieldChanges(RaBill $raBill, array $payload): bool
    {
        if (array_key_exists('verified_date', $payload)) {
            $existing = $raBill->verified_date ? $raBill->verified_date->format('Y-m-d') : '';
            $submitted = !empty($payload['verified_date'])
                ? \Carbon\Carbon::parse($payload['verified_date'])->format('Y-m-d')
                : '';
            if ($existing !== $submitted) {
                return true;
            }
        }

        if (array_key_exists('due_date', $payload)) {
            $existing = $raBill->due_date ? $raBill->due_date->format('Y-m-d') : '';
            $submitted = !empty($payload['due_date'])
                ? \Carbon\Carbon::parse($payload['due_date'])->format('Y-m-d')
                : '';
            if ($existing !== $submitted) {
                return true;
            }
        }

        if (!empty($payload['engineer_id'])) {
            $eng = Engineer::find($payload['engineer_id']);
            if ($eng) {
                $submittedName = $eng->name . ($eng->designation ? " ({$eng->designation})" : '');
                if (trim((string) ($raBill->engineer_name ?? '')) !== trim($submittedName)) {
                    return true;
                }
            } else {
                return true;
            }
        }

        if (array_key_exists('correction_amount', $payload) && $payload['correction_amount'] !== '' && $payload['correction_amount'] !== null) {
            if (abs((float) $raBill->correction_amount - (float) $payload['correction_amount']) > 0.01) {
                return true;
            }
        }

        if (array_key_exists('additional_percentage', $payload) && $payload['additional_percentage'] !== '' && $payload['additional_percentage'] !== null) {
            if (abs((float) ($raBill->additional_percentage ?? 0) - (float) $payload['additional_percentage']) > 0.01) {
                return true;
            }
        }

        if (array_key_exists('additional_amount', $payload) && $payload['additional_amount'] !== '' && $payload['additional_amount'] !== null) {
            if (abs((float) ($raBill->additional_amount ?? 0) - (float) $payload['additional_amount']) > 0.01) {
                return true;
            }
        }

        return false;
    }
}