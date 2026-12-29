<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\EmiSchedule;
use App\Models\LoanPrepayment;
use App\Models\LoanInterestLog;
use App\Models\Project;
use App\Models\Account;
use App\Services\PdfExportService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class LoanController extends Controller
{
    public function index(Request $request): View
    {
        $projects = Project::orderBy('name')->get();
        
        $loans = Loan::with(['project', 'ledgerAccount', 'interestAccount', 'prepayments'])
            ->latest()
            ->get();
        
        // Calculate dynamic sums and fetch next pending EMI for the table row listings
        $today = now()->startOfDay();
        foreach ($loans as $loan) {
            $paidSchedules = EmiSchedule::where('loan_id', $loan->id)->where('status', 'Paid')->get();
            $loan->paid_principal_to_date = $paidSchedules->sum('principal_component');
            $loan->cumulative_interest_paid = $paidSchedules->sum('interest_component');
            $loan->paid_emis_count = $paidSchedules->count();
            $loan->total_emis_count = EmiSchedule::where('loan_id', $loan->id)->count();
            
            // Next unpaid EMI for quick pay
            $loan->next_emi = EmiSchedule::where('loan_id', $loan->id)
                ->where('status', '!=', 'Paid')
                ->orderBy('installment_no')
                ->first();
        }
        
        $today = now()->startOfDay();
        $endOfMonth = now()->endOfMonth();

        // Overdue EMIs (due before today, not paid)
        $overdueEmis = EmiSchedule::whereHas('loan', function ($q) {
                $q->where('status', 'Active');
            })
            ->where('status', '!=', 'Paid')
            ->where('due_date', '<', $today)
            ->get();
        $overdueCount = $overdueEmis->count();
        $overdueAmount = $overdueEmis->sum(function ($inst) {
            return max(0, (float)$inst->emi_amount - (float)$inst->amount_paid);
        });

        // Due this month EMIs (due between today and end of month, not paid)
        $dueThisMonthEmis = EmiSchedule::whereHas('loan', function ($q) {
                $q->where('status', 'Active');
            })
            ->where('status', '!=', 'Paid')
            ->whereBetween('due_date', [$today, $endOfMonth])
            ->get();
        $dueThisMonthCount = $dueThisMonthEmis->count();
        $dueThisMonthAmount = $dueThisMonthEmis->sum(function ($inst) {
            return max(0, (float)$inst->emi_amount - (float)$inst->amount_paid);
        });

        $totalPendingCount = $overdueCount + $dueThisMonthCount;
        $totalPendingAmount = $overdueAmount + $dueThisMonthAmount;

        // Global stats for KPI metrics cards
        $activeLoansCount = Loan::where('status', 'Active')->count();
        $totalLoansCount = Loan::count();
        $totalOutstanding = Loan::sum('outstanding_balance');
        $totalLoansAmount = Loan::sum('principal_amount');
        $allPaidSchedules = EmiSchedule::where('status', 'Paid')->get();
        $totalPaidPrincipal = $allPaidSchedules->sum('principal_component');
        $totalPaidInterest = $allPaidSchedules->sum('interest_component');
        
        $accounts = Account::orderBy('name')->get();
        $assetAccounts = Account::where('type', 'Asset')->where('is_active', true)->orderBy('name')->get();
        $companyBankAccounts = \App\Models\CompanyBankAccount::where('status', 'active')->orderByDesc('is_default')->orderBy('bank_name')->get();
        $paymentModes = \App\Models\PaymentMode::where('status', 'active')
            ->orderByRaw("CASE WHEN code = 'BANK_TRANSFER' OR name LIKE '%Bank Transfer%' THEN 0 ELSE 1 END, id ASC")
            ->get();
        $banks = \App\Models\Bank::where('status', 'active')->orderBy('bank_name')->get();
        $interestLogs = LoanInterestLog::with('loan')->latest()->get();

        return view('loans.index', compact(
            'loans',
            'projects',
            'accounts',
            'banks',
            'assetAccounts',
            'companyBankAccounts',
            'paymentModes',
            'overdueCount',
            'overdueAmount',
            'dueThisMonthCount',
            'dueThisMonthAmount',
            'totalPendingCount',
            'totalPendingAmount',
            'activeLoansCount',
            'totalLoansCount',
            'totalLoansAmount',
            'totalOutstanding',
            'totalPaidPrincipal',
            'totalPaidInterest',
            'interestLogs'
        ));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'loan_account_no' => ['required', 'string', 'max:50'],
            'lender_name' => ['required', 'string', 'max:255'],
            'principal_amount' => ['required', 'numeric', 'min:1'],
            'interest_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'interest_period' => ['nullable', 'in:annual,monthly'],
            'tenure_months' => ['required', 'integer', 'min:1', 'max:600'],
            'start_date' => ['required', 'date'],
            'schedule_type' => ['required', 'in:reducing_balance,flat'],
            'ledger_account_id' => ['nullable', 'exists:accounts,id'],
            'interest_account_id' => ['nullable', 'exists:accounts,id'],
        ]);

        $loan = null;

        DB::transaction(function () use ($validated, &$loan, $request) {
            $systemId = Auth::user()->system_id ?? 1;

            if (empty($validated['ledger_account_id'])) {
                // Automatically create a ledger liability account for the loan
                $loanAcc = Account::create([
                    'system_id' => $systemId,
                    'name' => 'Loan Account - ' . $validated['lender_name'] . ' (' . $validated['loan_account_no'] . ')',
                    'code' => 'LOAN-' . strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $validated['loan_account_no'])),
                    'type' => 'liability',
                    'is_active' => true,
                ]);
                $validated['ledger_account_id'] = $loanAcc->id;
            }

            if (empty($validated['interest_account_id'])) {
                // Find or create a generic Interest Expense account
                $interestAcc = Account::firstOrCreate(
                    [
                        'system_id' => $systemId,
                        'name' => 'Bank Loan Interest Expense',
                        'type' => 'expense',
                    ],
                    [
                        'code' => 'EXP-LOAN-INT',
                        'is_active' => true,
                    ]
                );
                $validated['interest_account_id'] = $interestAcc->id;
            }

            $principal = (float)$validated['principal_amount'];
            $rate = (float)$validated['interest_rate'];
            $tenure = (int)$validated['tenure_months'];
            $scheduleType = $validated['schedule_type'];
            $startDate = \Carbon\Carbon::parse($validated['start_date']);
            
            $period = $request->input('interest_period', 'annual');
            if ($period === 'monthly') {
                $annualRate = $rate * 12;
                $r = $rate / 100;
            } else {
                $annualRate = $rate;
                $r = $rate / 12 / 100;
            }

            $validated['interest_rate'] = $annualRate;
            $validated['outstanding_balance'] = $principal;
            $validated['system_id'] = $systemId;
            $validated['status'] = 'Active';

            $loan = Loan::create($validated);

            $emi = 0.0;
            if ($scheduleType === 'reducing_balance') {
                if ($r > 0) {
                    $emi = $principal * ($r * pow(1 + $r, $tenure)) / (pow(1 + $r, $tenure) - 1);
                } else {
                    $emi = $principal / $tenure;
                }
            } else {
                $emi = ($principal / $tenure) + ($principal * $r);
            }

            // Generate Repayment Schedule
            $tempPrincipal = $principal;
            for ($i = 1; $i <= $tenure; $i++) {
                $dueDate = $startDate->copy()->addMonths($i);

                if ($scheduleType === 'reducing_balance') {
                    $interestComp = $tempPrincipal * $r;
                    $principalComp = $emi - $interestComp;

                    if ($i === $tenure) {
                        $principalComp = $tempPrincipal;
                        $emi = $principalComp + $interestComp;
                    }
                    $tempPrincipal -= $principalComp;
                } else {
                    // Flat Rate
                    $principalComp = $principal / $tenure;
                    $interestComp = $principal * $r;
                }

                EmiSchedule::create([
                    'system_id' => $loan->system_id,
                    'loan_id' => $loan->id,
                    'installment_no' => $i,
                    'due_date' => $dueDate,
                    'emi_amount' => $emi,
                    'principal_component' => $principalComp,
                    'interest_component' => $interestComp,
                    'amount_paid' => 0.00,
                    'status' => 'Due',
                ]);
            }
        });

        return response()->json(['success' => true, 'loan' => $loan]);
    }

    public function showSchedule(Loan $loan): View
    {
        // Reconcile historical overpayments (where amount_paid > emi_amount from earlier payments)
        DB::transaction(function () use ($loan) {
            $overpaidInstallments = EmiSchedule::where('loan_id', $loan->id)
                ->whereRaw('amount_paid > emi_amount + 0.01')
                ->orderBy('installment_no')
                ->get();

            foreach ($overpaidInstallments as $inst) {
                $emiDue = (float)$inst->emi_amount;
                $excess = (float)$inst->amount_paid - $emiDue;

                $inst->amount_paid = $emiDue;
                $inst->status      = 'Paid';
                $inst->save();

                if ($excess > 0.01) {
                    $nextInstallments = EmiSchedule::where('loan_id', $loan->id)
                        ->where('status', '!=', 'Paid')
                        ->where('installment_no', '>', $inst->installment_no)
                        ->orderBy('installment_no')
                        ->get();

                    foreach ($nextInstallments as $next) {
                        if ($excess <= 0.01) break;

                        $nextEmi      = (float)$next->emi_amount;
                        $nextPrevPaid = (float)$next->amount_paid;
                        $nextBalance  = $nextEmi - $nextPrevPaid;

                        if ($excess >= $nextBalance) {
                            $next->amount_paid = $nextEmi;
                            $next->paid_date   = $inst->paid_date ?? now();
                            $next->status      = 'Paid';
                            $loan->decrement('outstanding_balance', $next->principal_component);
                            $excess -= $nextBalance;
                        } else {
                            $next->amount_paid = $nextPrevPaid + $excess;
                            $next->paid_date   = $inst->paid_date ?? now();
                            $next->status      = 'Due';
                            $excess = 0;
                        }
                        $next->save();
                    }
                }
            }

            // Auto-heal schedule if unpaid installments' principal sum deviates from current outstanding balance
            if ($loan->status === 'Active') {
                $unpaidSchedules = EmiSchedule::where('loan_id', $loan->id)
                    ->where('status', '!=', 'Paid')
                    ->get();

                if ($unpaidSchedules->isNotEmpty()) {
                    $sumUnpaidPrincipal = $unpaidSchedules->sum('principal_component');
                    $currOutstanding = (float)$loan->outstanding_balance;

                    if (abs($sumUnpaidPrincipal - $currOutstanding) > 0.50) {
                        $this->reamortizeUnpaidInstallments($loan);
                    }
                }
            }
        });

        $loan->load(['project', 'ledgerAccount', 'interestAccount', 'emiSchedules', 'prepayments']);
        $assetAccounts = \App\Models\Account::where('type', 'Asset')->where('is_active', true)->get();
        $companyBankAccounts = \App\Models\CompanyBankAccount::where('status', 'active')->orderByDesc('is_default')->orderBy('bank_name')->get();
        $paymentModes = \App\Models\PaymentMode::where('status', 'active')
            ->orderByRaw("CASE WHEN code = 'BANK_TRANSFER' OR name LIKE '%Bank Transfer%' THEN 0 ELSE 1 END, id ASC")
            ->get();
        return view('loans.schedule', compact('loan', 'assetAccounts', 'companyBankAccounts', 'paymentModes'));
    }

    public function exportSchedulePdf(Loan $loan, Request $request, PdfExportService $pdf): Response
    {
        $loan->load([
            'project',
            'emiSchedules' => fn ($q) => $q->orderBy('installment_no'),
            'prepayments' => fn ($q) => $q->orderByDesc('prepayment_date'),
        ]);

        $schedules = $loan->emiSchedules;
        $totalPrincipal = (float) $schedules->sum('principal_component');
        $totalInterest = (float) $schedules->sum('interest_component');
        $totalEmi = (float) $schedules->sum('emi_amount');
        $totalPaid = (float) $schedules->sum('amount_paid');
        $totalBalance = (float) $schedules->sum(fn ($inst) => max(0.0, (float) $inst->emi_amount - (float) $inst->amount_paid));

        $safeAcc = preg_replace('/[^A-Za-z0-9_\-]+/', '_', trim((string) $loan->loan_account_no)) ?: (string) $loan->id;
        $filename = 'Loan_' . $safeAcc . '_Repayment_Schedule_' . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView(
            'pdf.loan_repayment_schedule',
            [
                'loan' => $loan,
                'schedules' => $schedules,
                'prepayments' => $loan->prepayments,
                'totalPrincipal' => $totalPrincipal,
                'totalInterest' => $totalInterest,
                'totalEmi' => $totalEmi,
                'totalPaid' => $totalPaid,
                'totalBalance' => $totalBalance,
                'project' => $loan->project,
                'projectName' => $loan->project?->name ?? 'All Projects',
                'reportTitle' => 'LOAN REPAYMENT SCHEDULE',
            ],
            $filename,
            [
                'format' => 'A4-L',
                'margin_left' => 7,
                'margin_right' => 7,
                'margin_top' => 34,
                'margin_bottom' => 13,
                'download' => $request->boolean('download'),
            ]
        );
    }

    /**
     * Re-amortize all unpaid installments smoothly to ensure sum of principal equals current loan outstanding balance.
     */
    public function reamortizeUnpaidInstallments(Loan $loan, ?float $customRate = null): void
    {
        $unpaidInstallments = $loan->emiSchedules()
            ->where('status', '!=', 'Paid')
            ->orderBy('installment_no', 'asc')
            ->get();

        if ($unpaidInstallments->isEmpty()) {
            return;
        }

        $remainingPrincipal = (float)$loan->outstanding_balance;
        $k = $unpaidInstallments->count();
        $rate = $customRate !== null ? $customRate : (float)$loan->interest_rate;
        $r = ($rate / 12) / 100;
        $isReducing = $loan->schedule_type === 'reducing_balance';

        if ($isReducing) {
            if ($r > 0 && $k > 0) {
                $newEmi = $remainingPrincipal * ($r * pow(1 + $r, $k)) / (pow(1 + $r, $k) - 1);
            } else {
                $newEmi = $k > 0 ? $remainingPrincipal / $k : 0;
            }

            $tempPrincipal = $remainingPrincipal;
            foreach ($unpaidInstallments as $idx => $inst) {
                $interestComp = round($tempPrincipal * $r, 2);
                $principalComp = round($newEmi - $interestComp, 2);

                if ($idx === $k - 1 || $tempPrincipal <= $principalComp) {
                    $principalComp = round($tempPrincipal, 2);
                    $emi = round($principalComp + $interestComp, 2);
                    $tempPrincipal = 0;
                } else {
                    $emi = round($newEmi, 2);
                    $tempPrincipal = round($tempPrincipal - $principalComp, 2);
                }

                $inst->update([
                    'emi_amount'          => $emi,
                    'principal_component' => $principalComp,
                    'interest_component'  => $interestComp,
                ]);
            }
        } else {
            // Flat / Fixed Monthly Principal rate
            $tenure = (int)$loan->tenure_months;
            $fixedPrincipalComp = $tenure > 0 ? round((float)$loan->principal_amount / $tenure, 2) : round($remainingPrincipal / max(1, $k), 2);
            $interestComp = round((float)$loan->principal_amount * $r, 2);
            $emi = round($fixedPrincipalComp + $interestComp, 2);

            foreach ($unpaidInstallments as $idx => $inst) {
                $inst->update([
                    'emi_amount'          => $emi,
                    'principal_component' => $fixedPrincipalComp,
                    'interest_component'  => $interestComp,
                ]);
            }
        }
    }

    public function payEmi(Request $request, Loan $loan, EmiSchedule $installment): JsonResponse
    {
        $validated = $request->validate([
            'amount'              => ['nullable', 'numeric', 'min:0.01'],
            'paid_date'           => ['required', 'date'],
            'bank_account_id'     => ['required'],
            'other_charges'       => ['nullable', 'numeric', 'min:0'],
            'principal_amount'    => ['required', 'numeric', 'min:0'],
            'interest_rate'       => ['nullable', 'numeric', 'min:0'],
            'interest_amount'     => ['required', 'numeric', 'min:0'],
            'update_future_rate'  => ['nullable', 'boolean'],
            'reference_no'        => ['nullable', 'string', 'max:100'],
            'payment_mode'        => ['nullable', 'string', 'max:50'],
            'remarks'             => ['nullable', 'string'],
        ]);

        $principalAmount  = (float)$validated['principal_amount'];
        $interestAmount   = (float)$validated['interest_amount'];
        $otherCharges     = (float)($validated['other_charges'] ?? 0);
        $amount           = round($principalAmount + $interestAmount, 2);
        $paidDate         = $validated['paid_date'];
        $bankAccountId    = $validated['bank_account_id'];
        $updateFutureRate = filter_var($request->input('update_future_rate', false), FILTER_VALIDATE_BOOLEAN);

        if ($installment->loan_id !== $loan->id) {
            return response()->json(['error' => 'Invalid installment for this loan.'], 400);
        }

        $newInterestRate = isset($validated['interest_rate']) && $validated['interest_rate'] !== ''
            ? (float)$validated['interest_rate']
            : null;

        $updatedBalance = null;

        DB::transaction(function () use ($loan, $installment, $paidDate, $bankAccountId, $otherCharges, $amount, $principalAmount, $interestAmount, $newInterestRate, $updateFutureRate, &$updatedBalance) {
            $systemId = Auth::user()->system_id ?? 1;

            $installment->principal_component = $principalAmount;
            $installment->interest_component  = $interestAmount;
            $installment->emi_amount          = $amount;
            $installment->amount_paid         = $amount;
            $installment->paid_date           = $paidDate;
            $installment->status              = 'Paid';

            if ($installment->getOriginal('status') !== 'Paid') {
                $loan->decrement('outstanding_balance', $principalAmount);
            }
            $installment->save();

            $loan->refresh();
            if ((float)$loan->outstanding_balance <= 0.01) {
                $loan->update(['status' => 'Closed', 'outstanding_balance' => 0]);
            }

            // Update loan interest rate and future installments' interest if rate was revised in latest EMI
            $oldRate = (float)$loan->interest_rate;
            $rateChanged = ($newInterestRate !== null && abs($newInterestRate - $oldRate) > 0.001);

            if ($rateChanged) {
                \App\Models\LoanInterestLog::create([
                    'loan_id'           => $loan->id,
                    'old_interest_rate' => $oldRate,
                    'new_interest_rate' => $newInterestRate,
                    'interest_period'   => 'annual',
                    'reason'            => "Interest rate updated from {$oldRate}% to {$newInterestRate}% during Installment #{$installment->installment_no} payment",
                ]);

                $loan->update(['interest_rate' => $newInterestRate]);
                $this->reamortizeUnpaidInstallments($loan, $newInterestRate);
            }

            $totalCredit = $amount + $otherCharges;
            $totalDebitInterest = $interestAmount + $otherCharges;

            // Resolve Company Bank Account & Ledger Account
            $companyBank = \App\Models\CompanyBankAccount::find($bankAccountId);
            if ($companyBank) {
                $companyBank->decrement('current_balance', $totalCredit);
                $updatedBalance = (float)$companyBank->fresh()->current_balance;

                $payingAccount = \App\Models\Account::where('type', 'Asset')
                    ->where(function ($q) use ($companyBank) {
                        $q->where('name', 'LIKE', '%' . $companyBank->bank_name . '%')
                          ->orWhere('name', 'LIKE', '%' . $companyBank->account_name . '%')
                          ->orWhere('code', 'LIKE', '%' . $companyBank->account_number . '%');
                    })
                    ->first() ?? \App\Models\Account::where('type', 'Asset')->first();
                $voucherBankAccountId = $payingAccount?->id ?? 1;
            } else {
                $payingAccount = \App\Models\Account::find($bankAccountId);
                $voucherBankAccountId = $payingAccount?->id ?? 1;
            }

            // Chart of Accounts (COA) Codes & Account Mapping
            $loanAccCode = ($loan->loan_account_no == '2210' || str_contains(strtolower($loan->lender_name ?? ''), 'land')) ? '2210' : '2201';
            $loanAccName = ($loanAccCode == '2210') 
                ? 'Bank Land Acquisition Loan Accounts' 
                : 'Bank Construction Loans / Project Credit Limits';

            // 1. Ensure ChartOfAccount entries exist in chart_of_accounts table
            \App\Models\ChartOfAccount::firstOrCreate(
                ['account_code' => '1001'],
                ['account_name' => 'Bank Balances', 'account_type' => 'ASSET', 'is_active' => true]
            );
            \App\Models\ChartOfAccount::firstOrCreate(
                ['account_code' => $loanAccCode],
                ['account_name' => $loanAccName, 'account_type' => 'LIABILITY', 'is_active' => true]
            );
            \App\Models\ChartOfAccount::firstOrCreate(
                ['account_code' => '2202'],
                ['account_name' => 'Bank Loan Interest', 'account_type' => 'EXPENSE', 'is_active' => true]
            );

            // 2. Ensure Account entries exist for integer foreign keys
            $accBank = \App\Models\Account::firstOrCreate(
                ['system_id' => $systemId, 'code' => '1001'],
                ['name' => 'Bank Balances (Karnataka Bank)', 'type' => 'Asset', 'is_active' => true]
            );
            $accLoan = \App\Models\Account::firstOrCreate(
                ['system_id' => $systemId, 'code' => $loanAccCode],
                ['name' => $loanAccName, 'type' => 'Liability', 'is_active' => true]
            );
            // $accInterest = \App\Models\Account::firstOrCreate(
            //     ['system_id' => $systemId, 'code' => '5001'],
            //     ['name' => 'Bank Loan Interest Expense', 'type' => 'Expense', 'is_active' => true]
            // );

            // Ensure loan has ledger_account_id linked
            if (!$loan->ledger_account_id) {
                $loan->update([
                    'ledger_account_id' => $accLoan->id,
                ]);
            }

            // 3. Double-Entry Accounting Postings (journal_vouchers & journal_entries)
            $voucherType = \App\Models\VoucherType::firstOrCreate(
                ['code' => 'LOAN_EMI_PAYMENT'],
                [
                    'name'        => 'Bank Loan EMI Payment Voucher',
                    'prefix'      => 'JV-EMI',
                    'description' => 'Generated on Bank Loan EMI / Interest repayment',
                    'is_active'   => true,
                ]
            );

            $jvNo = 'JV-EMI-' . date('Y') . '-' . str_pad((string)$installment->id, 5, '0', STR_PAD_LEFT);
            $counter = 1;
            while (\App\Models\JournalVoucher::where('voucher_no', $jvNo)->exists()) {
                $jvNo = 'JV-EMI-' . date('Y') . '-' . str_pad((string)$installment->id, 5, '0', STR_PAD_LEFT) . '-' . $counter;
                $counter++;
            }

            $journalVoucher = \App\Models\JournalVoucher::create([
                'voucher_no'      => $jvNo,
                'voucher_type_id' => $voucherType->id,
                'voucher_date'    => $paidDate,
                'reference_id'    => $loan->id,
                'narration'       => 'Bank Loan EMI Payment Inst #' . $installment->installment_no . ' (' . $loan->lender_name . ')',
                'is_active'       => true,
            ]);

            // Journal Entry 1: Debit Loan Principal Liability Account (Code 2201 or 2210)
            if ($principalAmount > 0) {
                \App\Models\JournalEntry::create([
                    'voucher_id'     => $journalVoucher->id,
                    'account_id'     => $loanAccCode,
                    'debit_amount'   => $principalAmount,
                    'credit_amount'  => 0.00,
                    'entity_type'    => 'LOAN',
                    'entity_id'      => $loan->id,
                    'line_narration' => 'Principal Repayment - ' . $loanAccName . ' (' . $loan->loan_account_no . ')',
                ]);
            }

            // Journal Entry 2: Debit Interest Expense Account (Code 2201)
            if ($totalDebitInterest > 0) {
                \App\Models\JournalEntry::create([
                    'voucher_id'     => $journalVoucher->id,
                    'account_id'     => '2202',
                    'debit_amount'   => $totalDebitInterest,
                    'credit_amount'  => 0.00,
                    'entity_type'    => 'LOAN',
                    'entity_id'      => $loan->id,
                    'line_narration' => 'Loan Interest Expense & Charges - Inst #' . $installment->installment_no,
                ]);
            }

            // Journal Entry 3: Credit Bank Account (Code 1001)
            \App\Models\JournalEntry::create([
                'voucher_id'     => $journalVoucher->id,
                'account_id'     => '1001',
                'debit_amount'   => 0.00,
                'credit_amount'  => $totalCredit,
                'entity_type'    => 'BANK',
                'entity_id'      => $companyBank?->id ?? $bankAccountId,
                'line_narration' => ($companyBank ? $companyBank->bank_name : 'Bank Account') . ' EMI Outflow',
            ]);

            // Create Payment Voucher (Vouchers & VoucherLines & LedgerEntries)
            $voucherNumber = 'PAY-LOAN-' . $loan->id . '-' . time();
            $voucherData = [
                'system_id'      => $systemId,
                'voucher_number' => $voucherNumber,
                'type'           => 'Payment',
                'date'           => $paidDate,
                'narration'      => 'Bank Loan EMI Payment - Inst #' . $installment->installment_no . ' (Principal: ₹' . number_format($principalAmount, 2) . ', Interest: ₹' . number_format($interestAmount, 2) . ') - ' . $loan->lender_name,
                'status'         => 'Posted',
                'created_by'     => Auth::id() ?? 1,
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('vouchers', 'company_bank_account_id')) {
                $voucherData['company_bank_account_id'] = $companyBank?->id;
            }
            $voucher = \App\Models\Voucher::create($voucherData);

            // 1. Credit Bank Account Line (Full Outflow)
            $bankLine = \App\Models\VoucherLine::create([
                'voucher_id'     => $voucher->id,
                'account_id'     => $voucherBankAccountId,
                'debit'          => 0.00,
                'credit'         => $totalCredit,
                'line_narration' => 'Paid Loan EMI - Inst #' . $installment->installment_no . ' (Principal: ₹' . number_format($principalAmount, 2) . ' + Interest: ₹' . number_format($interestAmount, 2) . ')',
            ]);

            \App\Models\LedgerEntry::create([
                'system_id'       => $systemId,
                'account_id'      => $voucherBankAccountId,
                'voucher_id'      => $voucher->id,
                'voucher_line_id' => $bankLine->id,
                'date'            => $paidDate,
                'debit'           => 0.00,
                'credit'          => $totalCredit,
                'running_balance' => 0.00,
            ]);

            // 2. Debit Loan Principal Liability Account (Principal Only)
            $targetLedgerAccId = $loan->ledger_account_id ?: $accLoan->id;
            if ($principalAmount > 0) {
                $principalLine = \App\Models\VoucherLine::create([
                    'voucher_id'     => $voucher->id,
                    'account_id'     => $targetLedgerAccId,
                    'debit'          => $principalAmount,
                    'credit'         => 0.00,
                    'line_narration' => 'Loan Principal Repayment - Inst #' . $installment->installment_no . ' (' . $loan->loan_account_no . ')',
                ]);

                \App\Models\LedgerEntry::create([
                    'system_id'       => $systemId,
                    'account_id'      => $targetLedgerAccId,
                    'voucher_id'      => $voucher->id,
                    'voucher_line_id' => $principalLine->id,
                    'date'            => $paidDate,
                    'debit'           => $principalAmount,
                    'credit'          => 0.00,
                    'running_balance' => 0.00,
                ]);
            }

            // 3. Debit Interest Expense Account (Interest + Other Charges Only)
            $targetInterestAccId = $loan->interest_account_id ?: $accInterest->id;
            if ($totalDebitInterest > 0) {
                $interestLine = \App\Models\VoucherLine::create([
                    'voucher_id'     => $voucher->id,
                    'account_id'     => $targetInterestAccId,
                    'debit'          => $totalDebitInterest,
                    'credit'         => 0.00,
                    'line_narration' => 'Loan Interest Expense - Inst #' . $installment->installment_no . ($otherCharges > 0 ? ' (incl. ₹' . number_format($otherCharges, 2) . ' charges)' : '') . ' (' . $loan->loan_account_no . ')',
                ]);

                \App\Models\LedgerEntry::create([
                    'system_id'       => $systemId,
                    'account_id'      => $targetInterestAccId,
                    'voucher_id'      => $voucher->id,
                    'voucher_line_id' => $interestLine->id,
                    'date'            => $paidDate,
                    'debit'           => $totalDebitInterest,
                    'credit'          => 0.00,
                    'running_balance' => 0.00,
                ]);
            }
        });

        return response()->json(['success' => true]);
    }

    public function prepay(Request $request, Loan $loan): JsonResponse
    {
        $validated = $request->validate([
            'action_type' => ['required', 'in:prepayment,foreclosure'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'prepayment_charges' => ['nullable', 'numeric', 'min:0'],
            'interest_adjustment' => ['nullable', 'numeric'],
            'bank_account_id' => ['required'],
            'prepayment_date' => ['required', 'date'],
            'reschedule_option' => ['nullable', 'required_if:action_type,prepayment', 'in:reduce_emi,reduce_tenure'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string'],
        ]);

        $actionType = $validated['action_type'];
        $amount = (float)$validated['amount'];
        $charges = (float)($validated['prepayment_charges'] ?? 0);
        $interestAdjustment = (float)($validated['interest_adjustment'] ?? 0);
        $bankAccountId = $validated['bank_account_id'];
        $prepaymentDate = $validated['prepayment_date'];
        $rescheduleOption = $validated['reschedule_option'] ?? 'reduce_emi';

        if ($actionType === 'foreclosure') {
            $amount = (float)$loan->outstanding_balance;
        }

        if ($amount > (float)$loan->outstanding_balance + 0.01) {
            return response()->json(['error' => 'Payoff amount exceeds outstanding balance.'], 422);
        }

        $hasOverdue = $loan->emiSchedules()
            ->where('status', '!=', 'Paid')
            ->where('due_date', '<', now()->startOfDay())
            ->exists();

        if ($hasOverdue && $actionType === 'prepayment') {
            return response()->json(['error' => 'Prepayment cannot be processed while there are overdue installments. Please clear all overdue payments first.'], 422);
        }

        $updatedBalance = null;

        DB::transaction(function () use ($loan, $amount, $charges, $interestAdjustment, $bankAccountId, $prepaymentDate, $rescheduleOption, $actionType, &$updatedBalance) {
            $systemId = Auth::user()->system_id ?? 1;
            $prevOutstanding = (float)$loan->outstanding_balance;
            
            $loan->decrement('outstanding_balance', $amount);
            $newOutstanding = (float)$loan->outstanding_balance;

            // Log the Prepayment/Reschedule/Foreclosure
            LoanPrepayment::create([
                'loan_id' => $loan->id,
                'prepayment_amount' => $amount,
                'prepayment_date' => $prepaymentDate,
                'reschedule_option' => $actionType === 'foreclosure' ? 'foreclosure' : $rescheduleOption,
                'previous_outstanding' => $prevOutstanding,
                'new_outstanding' => $newOutstanding,
            ]);

            $totalCredit = $amount + $charges + $interestAdjustment;

            // Resolve Company Bank Account & Ledger Account
            $companyBank = \App\Models\CompanyBankAccount::find($bankAccountId);
            if ($companyBank) {
                $companyBank->decrement('current_balance', $totalCredit);
                $updatedBalance = (float)$companyBank->fresh()->current_balance;

                $payingAccount = \App\Models\Account::where('type', 'Asset')
                    ->where(function ($q) use ($companyBank) {
                        $q->where('name', 'LIKE', '%' . $companyBank->bank_name . '%')
                          ->orWhere('name', 'LIKE', '%' . $companyBank->account_name . '%')
                          ->orWhere('code', 'LIKE', '%' . $companyBank->account_number . '%');
                    })
                    ->first() ?? \App\Models\Account::where('type', 'Asset')->first();
                $voucherBankAccountId = $payingAccount?->id ?? 1;
            } else {
                $payingAccount = \App\Models\Account::find($bankAccountId);
                $voucherBankAccountId = $payingAccount?->id ?? 1;
            }

            // Create Payment Voucher
            $voucherNumber = 'PAY-LOAN-PAYOFF-' . $loan->id . '-' . time();
            $voucherType = $actionType === 'foreclosure' ? 'Foreclosure' : 'Prepayment';
            $voucherData = [
                'system_id'      => $systemId,
                'voucher_number' => $voucherNumber,
                'type'           => 'Payment',
                'date'           => $prepaymentDate,
                'narration'      => 'Bank Loan ' . $voucherType . ' - ' . $loan->lender_name . ' (' . $loan->loan_account_no . ')',
                'status'         => 'Posted',
                'created_by'     => Auth::id() ?? 1,
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('vouchers', 'company_bank_account_id')) {
                $voucherData['company_bank_account_id'] = $companyBank?->id;
            }
            $voucher = \App\Models\Voucher::create($voucherData);

            // Credit Bank Account
            $bankLine = \App\Models\VoucherLine::create([
                'voucher_id' => $voucher->id,
                'account_id' => $voucherBankAccountId,
                'debit' => 0.00,
                'credit' => $totalCredit,
                'line_narration' => $voucherType . ' Payment Release',
            ]);

            \App\Models\LedgerEntry::create([
                'system_id' => $systemId,
                'account_id' => $voucherBankAccountId,
                'voucher_id' => $voucher->id,
                'voucher_line_id' => $bankLine->id,
                'date' => $prepaymentDate,
                'debit' => 0.00,
                'credit' => $totalCredit,
                'running_balance' => 0.00,
            ]);

            // Debit Loan Principal Account
            if ($loan->ledger_account_id) {
                $principalLine = \App\Models\VoucherLine::create([
                    'voucher_id' => $voucher->id,
                    'account_id' => $loan->ledger_account_id,
                    'debit' => $amount,
                    'credit' => 0.00,
                    'line_narration' => $voucherType . ' Principal Component',
                ]);

                \App\Models\LedgerEntry::create([
                    'system_id' => $systemId,
                    'account_id' => $loan->ledger_account_id,
                    'voucher_id' => $voucher->id,
                    'voucher_line_id' => $principalLine->id,
                    'date' => $prepaymentDate,
                    'debit' => $amount,
                    'credit' => 0.00,
                    'running_balance' => 0.00,
                ]);
            }

            // Debit Interest/Charges Account
            $extraExpense = $charges + $interestAdjustment;
            if ($loan->interest_account_id && abs($extraExpense) > 0.01) {
                $debitVal = $extraExpense > 0 ? $extraExpense : 0;
                $creditVal = $extraExpense < 0 ? abs($extraExpense) : 0;

                $interestLine = \App\Models\VoucherLine::create([
                    'voucher_id' => $voucher->id,
                    'account_id' => $loan->interest_account_id,
                    'debit' => $debitVal,
                    'credit' => $creditVal,
                    'line_narration' => $voucherType . ' Charges/Adjustments',
                ]);

                \App\Models\LedgerEntry::create([
                    'system_id' => $systemId,
                    'account_id' => $loan->interest_account_id,
                    'voucher_id' => $voucher->id,
                    'voucher_line_id' => $interestLine->id,
                    'date' => $prepaymentDate,
                    'debit' => $debitVal,
                    'credit' => $creditVal,
                    'running_balance' => 0.00,
                ]);
            }

            if ($actionType === 'foreclosure') {
                // Mark all unpaid installments as Paid (since they are foreclosed)
                $loan->emiSchedules()->where('status', '!=', 'Paid')->update(['status' => 'Paid', 'amount_paid' => DB::raw('emi_amount')]);
                $loan->update(['status' => 'Closed', 'outstanding_balance' => 0]);
                return;
            }

            $unpaidInstallments = $loan->emiSchedules()->where('status', '!=', 'Paid')->get();

            if ($unpaidInstallments->isEmpty()) {
                if ($newOutstanding <= 0.01) {
                    $loan->update(['status' => 'Closed']);
                }
                return;
            }

            $remainingPrincipal = $newOutstanding;
            $rate = (float)$loan->interest_rate;
            $r = $rate / 12 / 100;
            $k = $unpaidInstallments->count();
            $isReducing = $loan->schedule_type === 'reducing_balance';

            if ($rescheduleOption === 'reduce_emi') {
                if ($isReducing) {
                    if ($r > 0) {
                        $newEmi = $remainingPrincipal * ($r * pow(1 + $r, $k)) / (pow(1 + $r, $k) - 1);
                    } else {
                        $newEmi = $remainingPrincipal / $k;
                    }

                    $tempPrincipal = $remainingPrincipal;
                    foreach ($unpaidInstallments as $idx => $inst) {
                        $interestComp = $tempPrincipal * $r;
                        $principalComp = $newEmi - $interestComp;

                        if ($idx === $k - 1) {
                            $principalComp = $tempPrincipal;
                            $newEmi = $principalComp + $interestComp;
                        }

                        $inst->update([
                            'emi_amount' => $newEmi,
                            'principal_component' => $principalComp,
                            'interest_component' => $interestComp,
                        ]);

                        $tempPrincipal -= $principalComp;
                    }
                } else {
                    $newPrincipalComp = $remainingPrincipal / $k;
                    $newInterestComp = $remainingPrincipal * $r;
                    $newEmi = $newPrincipalComp + $newInterestComp;

                    foreach ($unpaidInstallments as $inst) {
                        $inst->update([
                            'emi_amount' => $newEmi,
                            'principal_component' => $newPrincipalComp,
                            'interest_component' => $newInterestComp,
                        ]);
                    }
                }
            } else {
                // Reduce Tenure
                $tempPrincipal = $remainingPrincipal;
                foreach ($unpaidInstallments as $inst) {
                    if ($tempPrincipal <= 0) {
                        $inst->delete();
                        continue;
                    }

                    if ($isReducing) {
                        $interestComp = $tempPrincipal * $r;
                        $constantEmi = (float)$inst->emi_amount;
                        $principalComp = $constantEmi - $interestComp;

                        if ($tempPrincipal <= $principalComp) {
                            $principalComp = $tempPrincipal;
                            $emi = $principalComp + $interestComp;
                            $tempPrincipal = 0;
                        } else {
                            $emi = $constantEmi;
                            $tempPrincipal -= $principalComp;
                        }
                    } else {
                        $principalComp = (float)$inst->principal_component;
                        $interestComp = (float)$inst->interest_component;

                        if ($tempPrincipal <= $principalComp) {
                            $principalComp = $tempPrincipal;
                            $emi = $principalComp + $interestComp;
                            $tempPrincipal = 0;
                        } else {
                            $emi = (float)$inst->emi_amount;
                            $tempPrincipal -= $principalComp;
                        }
                    }

                    $inst->update([
                        'emi_amount' => $emi,
                        'principal_component' => $principalComp,
                        'interest_component' => $interestComp,
                    ]);
                }
            }
        });

        return response()->json(['success' => true]);
    }

    public function reports(Request $request): View
    {
        $projects = Project::orderBy('name')->get();
        $selectedProjectId = $request->project_id;

        $loansQuery = Loan::with('project');
        if ($selectedProjectId) {
            $loansQuery->where('project_id', $selectedProjectId);
        }
        $loans = $loansQuery->get();

        // Metrics calculations
        $totalOutstanding = 0.0;
        $totalPaidPrincipal = 0.0;
        $totalInterestPaid = 0.0;
        $totalLoansAmount = 0.0;

        foreach ($loans as $loan) {
            $totalLoansAmount += (float)$loan->principal_amount;
            $totalOutstanding += (float)$loan->outstanding_balance;
            
            $paidSchedules = EmiSchedule::where('loan_id', $loan->id)->where('status', 'Paid')->get();
            $totalPaidPrincipal += $paidSchedules->sum('principal_component');
            $totalInterestPaid += $paidSchedules->sum('interest_component');
        }

        // EMIs due today and this month
        $today = \Carbon\Carbon::today()->toDateString();
        $startOfMonth = \Carbon\Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = \Carbon\Carbon::now()->endOfMonth()->toDateString();

        $emiDueQuery = EmiSchedule::with('loan.project')->where('status', '!=', 'Paid');
        if ($selectedProjectId) {
            $emiDueQuery->whereHas('loan', function ($q) use ($selectedProjectId) {
                $q->where('project_id', $selectedProjectId);
            });
        }

        $emiDueToday = (clone $emiDueQuery)->where('due_date', $today)->get();
        $emiDueThisMonth = (clone $emiDueQuery)->whereBetween('due_date', [$startOfMonth, $endOfMonth])->get();

        // Loan EMI Payment History (50 records per page)
        $emiPaymentHistoryQuery = EmiSchedule::with('loan.project')
            ->where(function ($q) {
                $q->where('status', 'Paid')
                  ->orWhere('amount_paid', '>', 0)
                  ->orWhereNotNull('paid_date');
            });

        if ($selectedProjectId) {
            $emiPaymentHistoryQuery->whereHas('loan', function ($q) use ($selectedProjectId) {
                $q->where('project_id', $selectedProjectId);
            });
        }

        $emiPaymentHistory = (clone $emiPaymentHistoryQuery)
            ->orderByRaw('COALESCE(paid_date, due_date) DESC')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $allEmiPaymentHistory = (clone $emiPaymentHistoryQuery)
            ->orderByRaw('COALESCE(paid_date, due_date) DESC')
            ->orderByDesc('id')
            ->get();

        $banks = \App\Models\Bank::where('status', 'active')->orderBy('bank_name')->get();

        return view('loans.reports', compact(
            'projects',
            'banks',
            'selectedProjectId',
            'loans',
            'totalLoansAmount',
            'totalOutstanding',
            'totalPaidPrincipal',
            'totalInterestPaid',
            'emiDueToday',
            'emiDueThisMonth',
            'emiPaymentHistory',
            'allEmiPaymentHistory'
        ));
    }

    public function exportReportsPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $projectId = array_key_exists('project_id', $payload)
            ? trim((string) ($payload['project_id'] ?? ''))
            : trim((string) $request->input('project_id', ''));
        $lenderName = trim((string) ($payload['lender_name'] ?? $request->input('lender_name', '')));
        $financialYear = trim((string) ($payload['financial_year'] ?? $request->input('financial_year', 'All')));
        $statusFilter = trim((string) ($payload['status'] ?? $request->input('status', '')));
        $search = strtolower(trim((string) ($payload['search'] ?? $request->input('search', ''))));

        $loansQuery = Loan::with('project')->orderBy('lender_name')->orderBy('loan_account_no');
        if ($projectId !== '' && $projectId !== 'all') {
            $loansQuery->where('project_id', (int) $projectId);
        }
        if ($lenderName !== '') {
            $loansQuery->whereRaw('LOWER(lender_name) = ?', [strtolower($lenderName)]);
        }
        $loans = $loansQuery->get();

        $totalOutstanding = 0.0;
        $totalPaidPrincipal = 0.0;
        $totalInterestPaid = 0.0;
        $totalLoansAmount = 0.0;

        $paidByLoan = EmiSchedule::whereIn('loan_id', $loans->pluck('id')->all())
            ->where('status', 'Paid')
            ->selectRaw('loan_id, SUM(principal_component) as sum_princ, SUM(interest_component) as sum_int')
            ->groupBy('loan_id')
            ->get()
            ->keyBy('loan_id');

        foreach ($loans as $loan) {
            $principal = (float) $loan->principal_amount;
            $outstanding = (float) $loan->outstanding_balance;
            $totalLoansAmount += $principal;
            $totalOutstanding += $outstanding;

            $agg = $paidByLoan->get($loan->id);
            $paidPrincipal = $agg ? (float) $agg->sum_princ : max(0.0, $principal - $outstanding);
            $interestPaid = $agg ? (float) $agg->sum_int : 0.0;

            $loan->pdf_paid_principal = $paidPrincipal;
            $totalPaidPrincipal += $paidPrincipal;
            $totalInterestPaid += $interestPaid;
        }

        $today = \Carbon\Carbon::today()->toDateString();
        $startOfMonth = \Carbon\Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = \Carbon\Carbon::now()->endOfMonth()->toDateString();

        $emiDueQuery = EmiSchedule::with('loan.project')->where('status', '!=', 'Paid');
        if ($projectId !== '' && $projectId !== 'all') {
            $emiDueQuery->whereHas('loan', fn ($q) => $q->where('project_id', (int) $projectId));
        }
        if ($lenderName !== '') {
            $emiDueQuery->whereHas('loan', fn ($q) => $q->whereRaw('LOWER(lender_name) = ?', [strtolower($lenderName)]));
        }

        $emiDueToday = (clone $emiDueQuery)->where('due_date', $today)->get();
        $emiDueThisMonth = (clone $emiDueQuery)->whereBetween('due_date', [$startOfMonth, $endOfMonth])->get();

        $historyQuery = EmiSchedule::with('loan.project')
            ->where(function ($q) {
                $q->where('status', 'Paid')
                    ->orWhere('amount_paid', '>', 0)
                    ->orWhereNotNull('paid_date');
            })
            ->orderByRaw('COALESCE(paid_date, due_date) DESC')
            ->orderByDesc('id');

        if ($projectId !== '' && $projectId !== 'all') {
            $historyQuery->whereHas('loan', fn ($q) => $q->where('project_id', (int) $projectId));
        }
        if ($lenderName !== '') {
            $historyQuery->whereHas('loan', fn ($q) => $q->whereRaw('LOWER(lender_name) = ?', [strtolower($lenderName)]));
        }

        $historyRows = $historyQuery->get()->filter(function ($p) use ($search, $financialYear, $statusFilter) {
            if ($search !== '') {
                $acc = strtolower((string) ($p->loan?->loan_account_no ?? ''));
                $proj = strtolower((string) ($p->loan?->project?->name ?? ''));
                $bank = strtolower((string) ($p->loan?->lender_name ?? ''));
                $inst = strtolower('inst #' . (string) $p->installment_no);
                if (
                    !str_contains($acc, $search)
                    && !str_contains($proj, $search)
                    && !str_contains($bank, $search)
                    && !str_contains($inst, $search)
                ) {
                    return false;
                }
            }

            if ($financialYear !== '' && $financialYear !== 'All') {
                $fyClean = str_replace('FY ', '', $financialYear);
                $parts = explode('-', $fyClean);
                if (count($parts) === 2 && is_numeric($parts[0])) {
                    $startYear = (int) $parts[0];
                    $fyFrom = sprintf('%04d-04-01', $startYear);
                    $fyTo = sprintf('%04d-03-31', $startYear + 1);
                    $rawDate = $p->paid_date
                        ? \Carbon\Carbon::parse($p->paid_date)->format('Y-m-d')
                        : ($p->due_date ? \Carbon\Carbon::parse($p->due_date)->format('Y-m-d') : ($p->updated_at ? $p->updated_at->format('Y-m-d') : ''));
                    if ($rawDate === '' || $rawDate < $fyFrom || $rawDate > $fyTo) {
                        return false;
                    }
                }
            }

            if ($statusFilter !== '' && ($p->status ?? 'Paid') !== $statusFilter) {
                return false;
            }

            return true;
        })->values();

        $project = ($projectId !== '' && $projectId !== 'all')
            ? Project::find((int) $projectId)
            : null;
        $projectName = $project?->name ?? 'All Projects';

        $fyLabel = ($financialYear === '' || $financialYear === 'All')
            ? 'All Financial Years'
            : (str_starts_with($financialYear, 'FY ') ? $financialYear : 'FY ' . $financialYear);

        $slugPrefix = $project
            ? trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', trim($project->name)), '_')
            : 'All_Projects';
        $filename = ($slugPrefix ?: 'All_Projects') . '_Loan_Analytics_Report_' . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView(
            'pdf.loans_reports',
            [
                'project' => $project,
                'projectName' => $projectName,
                'reportTitle' => 'LOAN OUTSTANDING & REPAYMENT SUMMARY',
                'lenderFilter' => $lenderName !== '' ? $lenderName : 'All Lending Banks',
                'fyLabel' => $fyLabel,
                'statusFilter' => $statusFilter !== '' ? $statusFilter : 'All Statuses',
                'loans' => $loans,
                'totalLoansAmount' => $totalLoansAmount,
                'totalPaidPrincipal' => $totalPaidPrincipal,
                'totalOutstanding' => $totalOutstanding,
                'totalInterestPaid' => $totalInterestPaid,
                'emiDueToday' => $emiDueToday,
                'emiDueThisMonth' => $emiDueThisMonth,
                'paymentHistory' => $historyRows,
            ],
            $filename,
            [
                'format' => 'A4-L',
                'margin_left' => 7,
                'margin_right' => 7,
                'margin_top' => 34,
                'margin_bottom' => 13,
                'download' => $request->boolean('download'),
            ]
        );
    }

    public function updateInterest(Request $request, Loan $loan): JsonResponse
    {
        $validated = $request->validate([
            'interest_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'interest_period' => ['nullable', 'in:annual,monthly'],
        ]);

        $rate = (float)$validated['interest_rate'];
        $period = $request->input('interest_period', 'annual');
        
        if ($period === 'monthly') {
            $annualRate = $rate * 12;
            $r = $rate / 100;
        } else {
            $annualRate = $rate;
            $r = $rate / 12 / 100;
        }

        DB::transaction(function () use ($loan, $annualRate, $period) {
            $oldRate = (float)$loan->interest_rate;

            LoanInterestLog::create([
                'loan_id' => $loan->id,
                'old_interest_rate' => $oldRate,
                'new_interest_rate' => $annualRate,
                'interest_period' => $period,
                'reason' => 'Interest rate updated via Bank Loan Repayment module',
            ]);

            $loan->update(['interest_rate' => $annualRate]);
            $this->reamortizeUnpaidInstallments($loan, $annualRate);
        });

        return response()->json(['success' => true]);
    }
}
