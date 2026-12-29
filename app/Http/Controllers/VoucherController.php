<?php
 
declare(strict_types=1);
 
namespace App\Http\Controllers;
 
use App\Models\Account;
use App\Models\Broker;
use App\Models\Brokerage;
use App\Models\CompanyBankAccount;
use App\Models\Customer;
use App\Models\PaymentMode;
use App\Models\Payee;
use App\Models\Receipt;
use App\Models\Voucher;
use App\Models\VoucherType;
use App\Models\VoucherLine;
use App\Models\LedgerEntry;
use App\Models\JournalVoucher;
use App\Models\JournalEntry;
use App\Models\ChartOfAccount;
use App\Models\Project;
use App\Models\Sale;
use App\Models\PartnerAllocation;
use App\Models\Unit;
use App\Services\ChequeRealizationService;
use App\Services\PdfExportService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
 
class VoucherController extends Controller
{
    public function approvalsIndex()
    {
        $systemId = auth()->user()->system_id ?? 1;
        
        $pendingVouchers = Voucher::with(['lines.account', 'creator'])
            ->where('system_id', $systemId)
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->get();
            
        return view('vouchers.approvals', compact('pendingVouchers'));
    }
    
    public function approveVoucher($id)
    {
        $systemId = auth()->user()->system_id ?? 1;
        $voucher = Voucher::with('lines')->where('system_id', $systemId)->findOrFail($id);
        
        if ($voucher->status === 'pending') {
            DB::transaction(function () use ($voucher, $systemId) {
                $voucher->update(['status' => 'approved']);
                
                foreach ($voucher->lines as $line) {
                    LedgerEntry::create([
                        'system_id' => $systemId,
                        'account_id' => $line->account_id,
                        'voucher_id' => $voucher->id,
                        'voucher_line_id' => $line->id,
                        'date' => $voucher->date,
                        'debit' => $line->debit,
                        'credit' => $line->credit,
                        'running_balance' => 0.00,
                    ]);
                }
            });
            return redirect()->route('vouchers.approvals')->with('status', "Voucher {$voucher->voucher_number} approved successfully.");
        }
        
        return redirect()->route('vouchers.approvals')->with('error', 'Voucher is already approved or rejected.');
    }
    public function fetchSourceDetails(Request $request)
    {
        $type = $request->query('source_type');
        $id = $request->query('source_id');
        $systemId = auth()->user()->system_id ?? 1;

        if (!$type || !$id) {
            return response()->json(['error' => 'Missing source parameters'], 400);
        }

        if ($type === 'bill') {
            $bill = DB::table('bills')->where('id', $id)->first();
            if (!$bill) return response()->json(['error' => 'Bill not found'], 404);
            
            // Debit: Accounts Payable (Liability)
            $debitAcc = Account::where('system_id', $systemId)
                               ->where('type', 'Liability')
                               ->where(function($q) {
                                   $q->where('name', 'LIKE', '%Payable%')
                                     ->orWhere('name', 'LIKE', '%Supplier%')
                                     ->orWhere('name', 'LIKE', '%Vendor%');
                               })
                               ->first();
            if (!$debitAcc) {
                $debitAcc = Account::where('system_id', $systemId)->where('type', 'Liability')->first();
            }
            
            return response()->json([
                'amount' => (float)($bill->final_amount ?? 0) - (float)($bill->paid_amount ?? 0),
                'narration' => "Payment against Vendor Bill #{$bill->bill_number}",
                'debit_account_id' => $debitAcc ? $debitAcc->id : null,
                'credit_account_id' => null, // Let user select bank
                'payee_id' => $bill->payee_id ?? null,
            ]);
        }
        
        if ($type === 'brokerage') {
            $brokerage = \App\Models\Brokerage::find($id);
            if (!$brokerage) return response()->json(['error' => 'Brokerage not found'], 404);
            
            $debitAcc = Account::where('system_id', $systemId)->where('type', 'Expense')->where('name', 'LIKE', '%Broker%')->first();
            if (!$debitAcc) {
                $debitAcc = Account::where('system_id', $systemId)->where('type', 'Expense')->first();
            }
            
            return response()->json([
                'amount' => $brokerage->commission_amount - ($brokerage->paid_amount ?? 0),
                'narration' => "Commission payout for Brokerage #{$brokerage->id}",
                'debit_account_id' => $debitAcc ? $debitAcc->id : null,
                'credit_account_id' => null,
                'payee_id' => $brokerage->broker_id ?? null,
            ]);
        }
        
        if ($type === 'emi') {
            $installment = \App\Models\CustomerInstallment::with('sale.customer')->find($id);
            if (!$installment) return response()->json(['error' => 'EMI not found'], 404);
            
            // Debit: Bank/Cash (Asset), Credit: Customer Receivable (Liability)
            $customerAcc = Account::firstOrCreate(
                ['system_id' => $systemId, 'code' => 'CUST-REC-' . $installment->sale->customer_id],
                ['name' => $installment->sale->customer->name . ' (Receivable)', 'type' => 'Liability', 'is_active' => true]
            );
            $debitAcc = Account::where('system_id', $systemId)->where('type', 'Asset')->first();
            
            return response()->json([
                'amount' => $installment->amount - ($installment->paid_amount ?? 0),
                'narration' => "EMI Collection for Sale #{$installment->sale->sale_number} - Installment {$installment->installment_no}",
                'debit_account_id' => $debitAcc ? $debitAcc->id : null,
                'credit_account_id' => $customerAcc->id,
            ]);
        }
        
        if ($type === 'loan') {
            $loan = \App\Models\Loan::find($id);
            if (!$loan) return response()->json(['error' => 'Loan not found'], 404);
            
            // Debit: Loan Payable (Liability), Credit: Bank (Asset)
            $loanAcc = Account::where('system_id', $systemId)->where('id', $loan->ledger_account_id)->first();
            $creditAcc = Account::where('system_id', $systemId)->where('type', 'Asset')->first();
            
            return response()->json([
                'amount' => $loan->base_emi,
                'narration' => "Bank Loan EMI Payment for {$loan->lender_name}",
                'debit_account_id' => $loanAcc ? $loanAcc->id : null,
                'credit_account_id' => $creditAcc ? $creditAcc->id : null,
            ]);
        }

        return response()->json(['error' => 'Invalid source type'], 400);
    }

    public function createReceipt()
    {
        $user = Auth::user();
        $systemId = $user->system_id;
        $this->ensureDefaultAccounts($systemId);
 
        $accounts = Account::where('system_id', $systemId)->where('is_active', true)->get();
        
        $assetAccounts = $accounts->filter(fn($acc) => strtolower($acc->type) === 'asset');
        
        // Load customer profiles and map to ledgers
        $customers = Customer::all();
        foreach ($customers as $customer) {
            $customerAcc = Account::firstOrCreate(
                ['system_id' => $systemId, 'code' => 'CUST-REC-' . $customer->id],
                ['name' => $customer->name . ' (Receivable)', 'type' => 'Liability', 'is_active' => true]
            );
            $customer->ledger_account_id = $customerAcc->id;
        }
        
        $creditAccounts = $accounts->filter(fn($acc) => in_array(strtolower($acc->type), ['liability', 'income', 'equity']));
 
        // Generate voucher number
        $currentYear = date('Y');
        $lastVoucher = Voucher::where('system_id', $systemId)
            ->where('type', 'Receipt')
            ->where('voucher_number', 'LIKE', "RC-{$currentYear}-%")
            ->where('voucher_number', 'NOT LIKE', '%.%')
            ->where('voucher_number', 'NOT LIKE', '%E%')
            ->orderBy('id', 'desc')
            ->first();
        
        $nextNum = 1;
        if ($lastVoucher) {
            $parts = explode('-', $lastVoucher->voucher_number);
            $lastSegment = end($parts);
            if (is_numeric($lastSegment)) {
                $nextNum = (int)$lastSegment + 1;
            }
        }
        $voucherNumber = 'RC-' . $currentYear . '-' . str_pad((string)$nextNum, 5, '0', STR_PAD_LEFT);
        $projects = Project::all();
 
        // 1. Fetch Partners
        $partners = Payee::where('system_id', $systemId)
            ->where('type', 'Partner')
            ->orderBy('name')
            ->get();
 
        // 2. Fetch Pending Supplier Bills
        $pendingBills = DB::table('bills')
            ->join('payees', 'bills.payee_id', '=', 'payees.id')
            ->where('bills.system_id', $systemId)
            ->whereIn('bills.status', ['approved_unpaid', 'partially_paid'])
            ->select('bills.id', 'bills.bill_number', 'bills.final_amount', 'payees.name as supplier_name')
            ->orderBy('bills.bill_number')
            ->get();
 
        // 3. Fetch Pending Cancelled Sales with refund payable
        $postedVouchers = DB::table('vouchers')
            ->where('type', 'Receipt')
            ->where('status', 'Posted')
            ->whereNotNull('reference_no')
            ->get(['reference_no']);

        $refundsPaidBySale = [];
        foreach ($postedVouchers as $v) {
            $refData = json_decode($v->reference_no, true);
            if (!empty($refData['allocations']) && is_array($refData['allocations'])) {
                foreach ($refData['allocations'] as $alloc) {
                    if (($alloc['type'] ?? '') === 'refund' && !empty($alloc['target_id'])) {
                        $sId = (int)$alloc['target_id'];
                        $amt = (float)($alloc['amount'] ?? 0);
                        $refundsPaidBySale[$sId] = ($refundsPaidBySale[$sId] ?? 0.0) + $amt;
                    }
                }
            }
        }

        $projectIds = Project::where('system_id', $systemId)->pluck('id');
        $cancelledSales = Sale::where('status', 'cancelled')
            ->where(function($q) use ($projectIds) {
                $q->whereIn('project_id', $projectIds)
                  ->orWhereNull('project_id');
            })
            ->with(['customer', 'unit'])
            ->get()
            ->map(function ($sale) use ($refundsPaidBySale) {
                $customerIntake = (float)$sale->receipts->filter(fn($r) => !$r->partner_id)->sum('amount');
                $cancellationFee = (float)($sale->cancellation_fee ?? 0.00);
                $totalRefundDue = max(0.00, $customerIntake - $cancellationFee);

                $alreadyPaid = $refundsPaidBySale[$sale->id] ?? 0.00;
                $remainingRefund = max(0.00, round($totalRefundDue - $alreadyPaid, 2));

                $sale->remaining_refund = $remainingRefund;
                return $sale;
            })
            ->filter(fn($sale) => $sale->remaining_refund > 0.001)
            ->values();

        // Load recent receipts (source transactions) — unallocated ones show first
        $allocatedReceiptIds = DB::table('vouchers')
            ->where('type', 'Receipt')
            ->whereNotNull('reference_no')
            ->get('reference_no')
            ->map(fn($v) => json_decode($v->reference_no, true)['source_receipt_id'] ?? null)
            ->filter()
            ->values();

        $customerAccountMap = $customers->pluck('ledger_account_id', 'id')->toArray();
        $cashAccountId = Account::where('system_id', $systemId)->where('code', 'CASH-HAND')->value('id');
        $bankAccountId = Account::where('system_id', $systemId)->where('code', 'BANK-KAR-213')->value('id');

        $recentReceipts = Receipt::with(['customer', 'sale.project', 'sale.unit'])
            ->whereNull('partner_id')  // raw intake receipts, not partner-split sub-receipts
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(100)
            ->get()
            ->map(function ($r) use ($allocatedReceiptIds, $customerAccountMap, $cashAccountId, $bankAccountId) {
                $isAllocated = $allocatedReceiptIds->contains($r->id);
                $ref = $r->reference_no ?? 'REC-' . str_pad((string)$r->id, 5, '0', STR_PAD_LEFT);
                $statusStr = $isAllocated ? '🟢 Allocated' : '🔴 Unallocated';
                return [
                    'id'                         => $r->id,
                    'label'                      => ($ref) . ' — ' . ($r->customer?->name ?? 'Unknown') . ' — ₹' . number_format((float)$r->amount, 2) . ' [' . $statusStr . ']',
                    'ref'                        => $ref,
                    'amount'                     => (float)$r->amount,
                    'date'                       => $r->receipt_date?->format('Y-m-d'),
                    'customer_name'              => $r->customer?->name ?? '—',
                    'customer_id'                => $r->customer_id,
                    'customer_ledger_account_id' => $customerAccountMap[$r->customer_id] ?? null,
                    'payment_mode'               => $r->payment_mode,
                    'project_id'                 => $r->project_id,
                    'project_name'               => $r->sale?->project?->name ?? '—',
                    'unit_id'                    => $r->unit_id,
                    'unit_name'                  => $r->sale?->unit?->door_no ?? '—',
                    'sale_number'                => $r->sale?->sale_number ?? '—',
                    'is_allocated'               => $isAllocated,
                    'resolved_destination_account_id' => (strtolower($r->payment_mode ?? '') === 'cash') ? $cashAccountId : $bankAccountId,
                ];
            });
 
        return view('vouchers.receipt', compact(
            'assetAccounts', 'creditAccounts', 'customers', 'voucherNumber', 
            'projects', 'partners', 'pendingBills', 'cancelledSales', 'recentReceipts'
        ));
    }
 
    public function getProjectUnits(int $projectId)
    {
        $units = Unit::where('project_id', $projectId)
            ->where('is_active', true)
            ->orderBy('door_no')
            ->get(['id', 'door_no', 'status']);
        return response()->json($units);
    }

    public function receiptTargets(Request $request)
    {
        $user     = Auth::user();
        $systemId = $user->system_id;
        $projectId = $request->project_id;

        // Fetch all partners directly from the payees table and format with account code
        $partners = Payee::where('system_id', $systemId)
            ->where('type', 'Partner')
            ->with(['linkedAccount:id,code'])
            ->orderBy('name')
            ->get()
            ->map(function ($p) {
                $code = $p->linkedAccount->code ?? 'N/A';
                return [
                    'id'   => $p->id,
                    'name' => $p->name . " (A/C: " . $code . ")",
                ];
            });

        $prefix = DB::getTablePrefix();
        $pendingBills = DB::table('bills')
            ->join('payees', 'bills.payee_id', '=', 'payees.id')
            ->where('bills.system_id', $systemId)
            ->whereIn('bills.status', ['approved_unpaid', 'partially_paid'])
            ->when($projectId, fn($q) => $q->where('bills.project_id', $projectId))
            ->select(
                'bills.id',
                'bills.bill_number',
                'bills.final_amount',
                'payees.name as supplier_name',
                DB::raw("{$prefix}bills.final_amount - COALESCE((SELECT SUM(bp.amount) FROM {$prefix}bill_payments bp WHERE bp.bill_id = {$prefix}bills.id), 0) as balance")
            )
            ->orderBy('bills.bill_number')
            ->get();

        // Filter pending cancelled sales by project or system
        $postedVouchers = DB::table('vouchers')
            ->where('type', 'Receipt')
            ->where('status', 'Posted')
            ->whereNotNull('reference_no')
            ->get(['reference_no']);

        $refundsPaidBySale = [];
        foreach ($postedVouchers as $v) {
            $refData = json_decode($v->reference_no, true);
            if (!empty($refData['allocations']) && is_array($refData['allocations'])) {
                foreach ($refData['allocations'] as $alloc) {
                    if (($alloc['type'] ?? '') === 'refund' && !empty($alloc['target_id'])) {
                        $sId = (int)$alloc['target_id'];
                        $amt = (float)($alloc['amount'] ?? 0);
                        $refundsPaidBySale[$sId] = ($refundsPaidBySale[$sId] ?? 0.0) + $amt;
                    }
                }
            }
        }

        $projectIds = Project::where('system_id', $systemId)->pluck('id');
        $cancelledSales = Sale::where('status', 'cancelled')
            ->when($projectId, function ($q) use ($projectId) {
                $q->where(function ($sub) use ($projectId) {
                    $sub->where('project_id', $projectId)
                        ->orWhereNull('project_id');
                });
            }, function ($q) use ($projectIds) {
                $q->where(function ($sub) use ($projectIds) {
                    $sub->whereIn('project_id', $projectIds)
                        ->orWhereNull('project_id');
                });
            })
            ->with(['customer', 'unit'])
            ->get()
            ->map(function ($sale) use ($refundsPaidBySale) {
                $customerIntake = (float)$sale->receipts->filter(fn($r) => !$r->partner_id)->sum('amount');
                $cancellationFee = (float)($sale->cancellation_fee ?? 0.00);
                $totalRefundDue = max(0.00, $customerIntake - $cancellationFee);

                $alreadyPaid = $refundsPaidBySale[$sale->id] ?? 0.00;
                $remainingRefund = max(0.00, round($totalRefundDue - $alreadyPaid, 2));

                $customerName = $sale->customer->name ?? ('Customer #' . $sale->customer_id);
                $unitCode = $sale->unit->door_no ?? ($sale->unit->unit_number ?? 'Unit');

                return [
                    'id'        => $sale->id,
                    'label'     => $customerName . ' — ' . $sale->sale_number . ' (' . $unitCode . ') [Refund Bal: ₹' . number_format($remainingRefund, 2) . ']',
                    'remaining' => $remainingRefund,
                ];
            })
            ->filter(fn($s) => $s['remaining'] > 0.001)
            ->values();

        $defaultShares = [];
        if ($projectId) {
            $defaultShares = DB::table('partner_shares')
                ->where('system_id', $systemId)
                ->where('project_id', $projectId)
                ->get(['partner_id', 'share_pct'])
                ->map(fn($sh) => [
                    'partner_id' => $sh->partner_id,
                    'share_pct'  => (float)$sh->share_pct,
                ]);
        }

        // Fetch brokers with pending/payable commission dues
        $pendingBrokers = Broker::where('system_id', $systemId)
            ->with(['brokerages' => function ($q) {
                $q->whereIn('status', ['payable', 'pending', 'partial']);
            }, 'linkedAccount:id,code'])
            ->get()
            ->map(function ($broker) {
                $pendingAmount = $broker->brokerages->sum(fn($b) => (float)$b->commission_amount - (float)$b->paid_amount);
                if ($pendingAmount <= 0.001) return null;
                $code = $broker->linkedAccount->code ?? 'N/A';
                return [
                    'id'              => $broker->id,
                    'name'            => $broker->name . " (A/C: {$code}) — Pending: ₹" . number_format($pendingAmount, 2),
                    'linked_account_id' => $broker->linked_account_id,
                    'pending_amount'  => round($pendingAmount, 2),
                ];
            })
            ->filter()
            ->values();

        return response()->json([
            'partners'        => $partners,
            'pending_bills'   => $pendingBills,
            'cancelled_sales' => $cancelledSales,
            'default_shares'  => $defaultShares,
            'pending_brokers' => $pendingBrokers,
        ]);
    }
 
    public function storeReceipt(Request $request)
    {
        $user = Auth::user();
        $systemId = $user->system_id;
 
        $request->validate([
            'voucher_number' => 'required|string',
            'date' => 'required|date',
            'destination_account_id' => 'required|exists:accounts,id',
            'credit_account_id' => 'required|exists:accounts,id',
            'amount' => 'required|numeric|min:0.01',
            'gst_behavior' => 'required|in:inclusive,exclusive',
            'narration' => 'nullable|string',
            'project_id' => 'nullable|integer',
            'payment_mode' => 'nullable|string',
            'gst_rate' => 'nullable|numeric',
            
            // Split details
            'split_active' => 'nullable',
            'allocations' => 'nullable|string',
            'source_receipt_id' => 'nullable|integer',
        ]);
 
        $voucher = DB::transaction(function () use ($request, $systemId, $user) {
            $baseAmount = (float)$request->amount;
            $gstBehavior = $request->gst_behavior;
            $gstPct = (float)($request->gst_rate ?? 5.0);
            $gstRate = $gstPct / 100.0;
            $halfGstRate = $gstRate / 2.0;
            
            // Calculate output CGST and SGST split
            $cgst = 0.0;
            $sgst = 0.0;
            $totalAmount = $baseAmount;
 
            if ($gstBehavior === 'inclusive') {
                $base = round($baseAmount / (1 + $gstRate), 2);
                $cgst = round($base * $halfGstRate, 2);
                $sgst = round($base * $halfGstRate, 2);
                $partyCredit = $totalAmount - ($cgst + $sgst);
            } else {
                $cgst = round($baseAmount * $halfGstRate, 2);
                $sgst = round($baseAmount * $halfGstRate, 2);
                $totalAmount = $baseAmount + $cgst + $sgst;
                $partyCredit = $baseAmount;
            }
 
            // Create reference metadata json
            $referenceNo = json_encode([
                'project_id' => $request->project_id,
                'payment_mode' => $request->payment_mode,
                'gst_rate' => $gstPct,
                'split_active' => (bool)$request->split_active,
                'source_receipt_id' => $request->source_receipt_id ? (int)$request->source_receipt_id : null,
                'allocations' => $request->allocations ? json_decode($request->allocations, true) : [],
            ]);
 
            // Create Voucher
            $voucher = Voucher::create([
                'system_id' => $systemId,
                'voucher_number' => $request->voucher_number,
                'type' => 'Receipt',
                'date' => $request->date,
                'narration' => $request->narration,
                'created_by' => $user->id,
                'status' => 'Posted',
                'reference_no' => $referenceNo,
            ]);
 
            // 1. Debit the Destination Account (Bank/Cash)
            $debitLine = VoucherLine::create([
                'voucher_id' => $voucher->id,
                'account_id' => $request->destination_account_id,
                'debit' => $totalAmount,
                'credit' => 0.00,
                'line_narration' => 'Debit to Destination Account',
            ]);
 
            LedgerEntry::create([
                'system_id' => $systemId,
                'account_id' => $request->destination_account_id,
                'voucher_id' => $voucher->id,
                'voucher_line_id' => $debitLine->id,
                'date' => $request->date,
                'debit' => $totalAmount,
                'credit' => 0.00,
                'running_balance' => 0.00,
            ]);
 
            // 2. Credit the Party Account (Customer)
            $creditLine = VoucherLine::create([
                'voucher_id' => $voucher->id,
                'account_id' => $request->credit_account_id,
                'debit' => 0.00,
                'credit' => $partyCredit,
                'line_narration' => 'Credit to Customer Ledger',
            ]);
 
            LedgerEntry::create([
                'system_id' => $systemId,
                'account_id' => $request->credit_account_id,
                'voucher_id' => $voucher->id,
                'voucher_line_id' => $creditLine->id,
                'date' => $request->date,
                'debit' => 0.00,
                'credit' => $partyCredit,
                'running_balance' => 0.00,
            ]);
 
            // 3. Tax Credits (Output CGST and Output SGST)
            if ($cgst > 0 || $sgst > 0) {
                $cgstAccount = Account::firstOrCreate(
                    ['system_id' => $systemId, 'code' => 'TAX-CGST-OUT'],
                    ['name' => 'Output CGST Account', 'type' => 'Liability', 'is_active' => true]
                );
                $sgstAccount = Account::firstOrCreate(
                    ['system_id' => $systemId, 'code' => 'TAX-SGST-OUT'],
                    ['name' => 'Output SGST Account', 'type' => 'Liability', 'is_active' => true]
                );
 
                $cgstLine = VoucherLine::create([
                    'voucher_id' => $voucher->id,
                    'account_id' => $cgstAccount->id,
                    'debit' => 0.00,
                    'credit' => $cgst,
                    'line_narration' => 'Output CGST ' . ($gstPct / 2) . '%',
                ]);
 
                LedgerEntry::create([
                    'system_id' => $systemId,
                    'account_id' => $cgstAccount->id,
                    'voucher_id' => $voucher->id,
                    'voucher_line_id' => $cgstLine->id,
                    'date' => $request->date,
                    'debit' => 0.00,
                    'credit' => $cgst,
                    'running_balance' => 0.00,
                ]);
 
                $sgstLine = VoucherLine::create([
                    'voucher_id' => $voucher->id,
                    'account_id' => $sgstAccount->id,
                    'debit' => 0.00,
                    'credit' => $sgst,
                    'line_narration' => 'Output SGST ' . ($gstPct / 2) . '%',
                ]);
 
                LedgerEntry::create([
                    'system_id' => $systemId,
                    'account_id' => $sgstAccount->id,
                    'voucher_id' => $voucher->id,
                    'voucher_line_id' => $sgstLine->id,
                    'date' => $request->date,
                    'debit' => 0.00,
                    'credit' => $sgst,
                    'running_balance' => 0.00,
                ]);
            }
 
            // 4. Process split if active
            if ($request->split_active && $request->filled('allocations')) {
                $allocations = json_decode($request->input('allocations'), true) ?? [];
                
                $sumAllocations = 0.0;
                foreach ($allocations as $alloc) {
                    $sumAllocations += (float)($alloc['amount'] ?? 0.0);
                }
 
                // Check balance
                if (abs($sumAllocations - $totalAmount) > 0.01) {
                    throw new \Exception('Total allocated amount (₹' . number_format($sumAllocations, 2) . ') does not match the total receipt amount (₹' . number_format($totalAmount, 2) . ').');
                }
 
                foreach ($allocations as $alloc) {
                    $amount = (float)($alloc['amount'] ?? 0.0);
                    if ($amount <= 0) continue;
 
                    $type = $alloc['type'] ?? '';
                    $targetId = $alloc['target_id'] ?? null;
                    $remarks = $alloc['remarks'] ?? '';
 
                    if ($type === 'partner') {
                        $partner = Payee::where('type', 'Partner')->findOrFail($targetId);
 
                        // Insert partner allocation tracking record
                        PartnerAllocation::create([
                            'system_id' => $systemId,
                            'partner_id' => $partner->id,
                            'project_id' => $request->project_id ? (int)$request->project_id : 1,
                            'allocated_amount' => $amount,
                            'date' => $request->date,
                            'voucher_id' => $voucher->id,
                            'payment_id' => null,
                        ]);
 
                        // Ledger entries: Debit Partner's Account and Credit Cash/Bank
                        $partnerLine = VoucherLine::create([
                            'voucher_id' => $voucher->id,
                            'account_id' => $partner->linked_account_id,
                            'debit' => $amount,
                            'credit' => 0.00,
                            'line_narration' => 'Partner payout share drawings: ' . $partner->name . ($remarks ? ' (' . $remarks . ')' : ''),
                        ]);
 
                        LedgerEntry::create([
                            'system_id' => $systemId,
                            'account_id' => $partner->linked_account_id,
                            'voucher_id' => $voucher->id,
                            'voucher_line_id' => $partnerLine->id,
                            'date' => $request->date,
                            'debit' => $amount,
                            'credit' => 0.00,
                            'running_balance' => 0.00,
                        ]);
 
                        $bankCreditLine = VoucherLine::create([
                            'voucher_id' => $voucher->id,
                            'account_id' => $request->destination_account_id,
                            'debit' => 0.00,
                            'credit' => $amount,
                            'line_narration' => 'Credit bank for Partner share drawings allocation',
                        ]);
 
                        LedgerEntry::create([
                            'system_id' => $systemId,
                            'account_id' => $request->destination_account_id,
                            'voucher_id' => $voucher->id,
                            'voucher_line_id' => $bankCreditLine->id,
                            'date' => $request->date,
                            'debit' => 0.00,
                            'credit' => $amount,
                            'running_balance' => 0.00,
                        ]);
                    }
                    elseif ($type === 'supplier') {
                        $bill = DB::table('bills')->where('id', $targetId)->first();
                        if (!$bill) {
                            throw new \Exception('Selected bill not found.');
                        }
 
                        $supplierPayee = Payee::findOrFail($bill->payee_id);
 
                        // Insert bill payment record
                        DB::table('bill_payments')->insert([
                            'system_id' => $systemId,
                            'bill_id' => $bill->id,
                            'payee_id' => $bill->payee_id,
                            'amount' => $amount,
                            'date' => $request->date,
                            'voucher_id' => $voucher->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
 
                        // Calculate total paid on this bill so far
                        $totalBillPaid = DB::table('bill_payments')->where('bill_id', $bill->id)->sum('amount');
                        $newStatus = ($totalBillPaid >= $bill->final_amount) ? 'paid' : 'partially_paid';
 
                        DB::table('bills')->where('id', $bill->id)->update([
                            'status' => $newStatus,
                            'updated_at' => now(),
                        ]);
 
                        // Ledger entries: Debit Supplier's Account (reducing liability) and Credit Cash/Bank
                        $supplierLine = VoucherLine::create([
                            'voucher_id' => $voucher->id,
                            'account_id' => $supplierPayee->linked_account_id,
                            'debit' => $amount,
                            'credit' => 0.00,
                            'line_narration' => 'Debit Supplier ledger for bill #' . $bill->bill_number . ($remarks ? ' (' . $remarks . ')' : ''),
                        ]);
 
                        LedgerEntry::create([
                            'system_id' => $systemId,
                            'account_id' => $supplierPayee->linked_account_id,
                            'voucher_id' => $voucher->id,
                            'voucher_line_id' => $supplierLine->id,
                            'date' => $request->date,
                            'debit' => $amount,
                            'credit' => 0.00,
                            'running_balance' => 0.00,
                        ]);
 
                        $bankCreditLine = VoucherLine::create([
                            'voucher_id' => $voucher->id,
                            'account_id' => $request->destination_account_id,
                            'debit' => 0.00,
                            'credit' => $amount,
                            'line_narration' => 'Credit bank for supplier bill payment',
                        ]);
 
                        LedgerEntry::create([
                            'system_id' => $systemId,
                            'account_id' => $request->destination_account_id,
                            'voucher_id' => $voucher->id,
                            'voucher_line_id' => $bankCreditLine->id,
                            'date' => $request->date,
                            'debit' => 0.00,
                            'credit' => $amount,
                            'running_balance' => 0.00,
                        ]);
                    }
                    elseif ($type === 'refund') {
                        $sale = Sale::findOrFail($targetId);
 
                        $customerAccCode = 'CUST-REC-' . $sale->customer_id;
                        $customerAcc = Account::where('system_id', $systemId)->where('code', $customerAccCode)->first();
 
                        if ($customerAcc) {
                            // Ledger entries: Debit Customer's Account (reducing credit/receivable) and Credit Cash/Bank
                            $custRefundLine = VoucherLine::create([
                                'voucher_id' => $voucher->id,
                                'account_id' => $customerAcc->id,
                                'debit' => $amount,
                                'credit' => 0.00,
                                'line_narration' => 'Debit customer ledger for cancellation refund on unit ' . ($sale->unit?->door_no ?? '') . ($remarks ? ' (' . $remarks . ')' : ''),
                            ]);
 
                            LedgerEntry::create([
                                'system_id' => $systemId,
                                'account_id' => $customerAcc->id,
                                'voucher_id' => $voucher->id,
                                'voucher_line_id' => $custRefundLine->id,
                                'date' => $request->date,
                                'debit' => $amount,
                                'credit' => 0.00,
                                'running_balance' => 0.00,
                            ]);
 
                            $bankCreditLine = VoucherLine::create([
                                'voucher_id' => $voucher->id,
                                'account_id' => $request->destination_account_id,
                                'debit' => 0.00,
                                'credit' => $amount,
                                'line_narration' => 'Credit bank for customer cancellation refund',
                            ]);
 
                            LedgerEntry::create([
                                'system_id' => $systemId,
                                'account_id' => $request->destination_account_id,
                                'voucher_id' => $voucher->id,
                                'voucher_line_id' => $bankCreditLine->id,
                                'date' => $request->date,
                                'debit' => 0.00,
                                'credit' => $amount,
                                'running_balance' => 0.00,
                            ]);
                        }
                    }
                    elseif ($type === 'general') {
                        // Transfer to general fund (Debit General Fund Account, Credit Bank)
                        $gfAccount = Account::findOrFail($targetId);
 
                        $gfLine = VoucherLine::create([
                            'voucher_id' => $voucher->id,
                            'account_id' => $gfAccount->id,
                            'debit' => $amount,
                            'credit' => 0.00,
                            'line_narration' => 'Transfer to General Fund: ' . $gfAccount->name . ($remarks ? ' (' . $remarks . ')' : ''),
                        ]);
 
                        LedgerEntry::create([
                            'system_id' => $systemId,
                            'account_id' => $gfAccount->id,
                            'voucher_id' => $voucher->id,
                            'voucher_line_id' => $gfLine->id,
                            'date' => $request->date,
                            'debit' => $amount,
                            'credit' => 0.00,
                            'running_balance' => 0.00,
                        ]);
 
                        $bankCreditLine = VoucherLine::create([
                            'voucher_id' => $voucher->id,
                            'account_id' => $request->destination_account_id,
                            'debit' => 0.00,
                            'credit' => $amount,
                            'line_narration' => 'Credit bank for general fund transfer',
                        ]);
 
                        LedgerEntry::create([
                            'system_id' => $systemId,
                            'account_id' => $request->destination_account_id,
                            'voucher_id' => $voucher->id,
                            'voucher_line_id' => $bankCreditLine->id,
                            'date' => $request->date,
                            'debit' => 0.00,
                            'credit' => $amount,
                            'running_balance' => 0.00,
                        ]);
                    }
                    elseif ($type === 'broker') {
                        // ── BROKER COMMISSION CASH PAYOUT ──────────────────────────
                        // Loads the broker, distributes payment FIFO across pending entries,
                        // updates paid_amount + status → partial/paid, posts double-entry ledger.

                        $broker = Broker::where('system_id', $systemId)->findOrFail($targetId);

                        // Load all pending/partial/payable brokerage entries ordered oldest first
                        $brokerageEntries = Brokerage::where('broker_id', $broker->id)
                            ->whereIn('status', ['pending', 'payable', 'partial'])
                            ->orderBy('id', 'asc')
                            ->get();

                        $remainingPayout = $amount;

                        foreach ($brokerageEntries as $entry) {
                            if ($remainingPayout <= 0.001) break;

                            $entryBalance = round((float)$entry->commission_amount - (float)$entry->paid_amount, 2);
                            if ($entryBalance <= 0.001) continue;

                            $payForEntry = min($remainingPayout, $entryBalance);
                            $newPaid = round((float)$entry->paid_amount + $payForEntry, 2);
                            $fullyPaid = ($newPaid >= (float)$entry->commission_amount - 0.01);

                            $entry->update([
                                'paid_amount' => $newPaid,
                                'status'      => $fullyPaid ? 'paid' : 'partial',
                            ]);

                            $remainingPayout = round($remainingPayout - $payForEntry, 2);
                        }

                        // Double-entry: Debit Broker's Commission Payable Account (reduces liability),
                        //               Credit Bank/Cash Account
                        $brokerLine = VoucherLine::create([
                            'voucher_id'     => $voucher->id,
                            'account_id'     => $broker->linked_account_id,
                            'debit'          => $amount,
                            'credit'         => 0.00,
                            'line_narration' => 'Broker commission payout: ' . $broker->name . ($remarks ? ' (' . $remarks . ')' : ''),
                        ]);

                        LedgerEntry::create([
                            'system_id'        => $systemId,
                            'account_id'       => $broker->linked_account_id,
                            'voucher_id'       => $voucher->id,
                            'voucher_line_id'  => $brokerLine->id,
                            'date'             => $request->date,
                            'debit'            => $amount,
                            'credit'           => 0.00,
                            'running_balance'  => 0.00,
                        ]);

                        $bankCreditLine = VoucherLine::create([
                            'voucher_id'     => $voucher->id,
                            'account_id'     => $request->destination_account_id,
                            'debit'          => 0.00,
                            'credit'         => $amount,
                            'line_narration' => 'Credit bank/cash for broker commission payout: ' . $broker->name,
                        ]);

                        LedgerEntry::create([
                            'system_id'        => $systemId,
                            'account_id'       => $request->destination_account_id,
                            'voucher_id'       => $voucher->id,
                            'voucher_line_id'  => $bankCreditLine->id,
                            'date'             => $request->date,
                            'debit'            => 0.00,
                            'credit'           => $amount,
                            'running_balance'  => 0.00,
                        ]);
                    }
                }
            }

            return $voucher;
        });
 
        return redirect()->route('vouchers.receipt.posted', ['id' => $voucher->id]);
    }
 
    public function receiptPosted(int $id)
    {
        $user     = Auth::user();
        $systemId = $user->system_id;

        $voucher = Voucher::where('system_id', $systemId)
            ->where('type', 'Receipt')
            ->with(['lines' => function ($q) {
                $q->with('account');
            }])
            ->findOrFail($id);

        $meta = json_decode($voucher->reference_no ?? '{}', true) ?? [];

        $splitRows = $voucher->lines->map(function ($line) {
            return [
                'narration' => $line->line_narration,
                'debit'     => (float)$line->debit,
                'credit'    => (float)$line->credit,
                'account'   => $line->account?->name ?? 'N/A',
            ];
        });

        $totalIn  = $splitRows->sum('debit');
        $totalOut = $splitRows->sum('credit');

        return view('vouchers.receipt_posted', compact('voucher', 'meta', 'splitRows', 'totalIn', 'totalOut'));
    }

    /**
     * Receipt Allocated to Others — dedicated listing page.
     * Shows all receipts that have already been allocated (posted as vouchers).
     */
    /**
     * Receipt Allocated to Others — dedicated listing page.
     * Shows all receipts that have already been allocated (posted as vouchers).
     */
    public function allocatedReceipts()
    {
        $payload = $this->getAllocateToOthersPayload('register');
        return view('vouchers.allocated_receipts', $payload);
    }

    /**
     * Allocate to Others Workspace — 3-step allocation workspace.
     * Mirrors the existing Receipt Allocation workspace (createReceipt) but
     * branded for "Allocate to Others" and uses route receipts.allocate-to-others.
     */
    public function allocateToOthersWorkspace()
    {
        $payload = $this->getAllocateToOthersPayload('workspace');
        return view('vouchers.allocate_to_others', $payload);
    }

    private function getAllocateToOthersPayload(string $defaultTab = 'workspace'): array
    {
        $user     = Auth::user();
        $systemId = $user->system_id;
        $this->ensureDefaultAccounts($systemId);

        $accounts      = Account::where('system_id', $systemId)->where('is_active', true)->get();
        $assetAccounts = $accounts->filter(fn($acc) => strtolower($acc->type) === 'asset');

        // Load customer profiles and map to ledgers
        $customers = Customer::all();
        foreach ($customers as $customer) {
            $customerAcc = Account::firstOrCreate(
                ['system_id' => $systemId, 'code' => 'CUST-REC-' . $customer->id],
                ['name' => $customer->name . ' (Receivable)', 'type' => 'Liability', 'is_active' => true]
            );
            $customer->ledger_account_id = $customerAcc->id;
        }

        $creditAccounts = $accounts->filter(fn($acc) => in_array(strtolower($acc->type), ['liability', 'income', 'equity']));

        // Generate voucher number with AO- prefix for Allocate to Others
        $currentYear = date('Y');
        $lastVoucher = Voucher::where('system_id', $systemId)
            ->where('type', 'Receipt')
            ->where('voucher_number', 'LIKE', "AO-{$currentYear}-%")
            ->orderBy('id', 'desc')
            ->first();

        $nextNum = 1;
        if ($lastVoucher) {
            $parts       = explode('-', $lastVoucher->voucher_number);
            $lastSegment = end($parts);
            if (is_numeric($lastSegment)) {
                $nextNum = (int)$lastSegment + 1;
            }
        }
        $voucherNumber = 'AO-' . $currentYear . '-' . str_pad((string)$nextNum, 5, '0', STR_PAD_LEFT);

        $projects = Project::orderBy('name')->get();
        $partners = Payee::where('system_id', $systemId)->where('type', 'Partner')->orderBy('name')->get();

        $pendingBills = DB::table('bills')
            ->join('payees', 'bills.payee_id', '=', 'payees.id')
            ->where('bills.system_id', $systemId)
            ->whereIn('bills.status', ['approved_unpaid', 'partially_paid'])
            ->select('bills.id', 'bills.bill_number', 'bills.final_amount', 'payees.name as supplier_name')
            ->orderBy('bills.bill_number')
            ->get();

        // Fetch cancelled sales with refund due
        $postedVouchers   = DB::table('vouchers')->where('type', 'Receipt')->where('status', 'Posted')->whereNotNull('reference_no')->get(['reference_no']);
        $refundsPaidBySale = [];
        foreach ($postedVouchers as $v) {
            $refData = json_decode($v->reference_no, true);
            if (!empty($refData['allocations']) && is_array($refData['allocations'])) {
                foreach ($refData['allocations'] as $alloc) {
                    if (($alloc['type'] ?? '') === 'refund' && !empty($alloc['target_id'])) {
                        $sId = (int)$alloc['target_id'];
                        $refundsPaidBySale[$sId] = ($refundsPaidBySale[$sId] ?? 0.0) + (float)($alloc['amount'] ?? 0);
                    }
                }
            }
        }

        $projectIds     = Project::where('system_id', $systemId)->pluck('id');
        $cancelledSales = Sale::where('status', 'cancelled')
            ->where(function ($q) use ($projectIds) {
                $q->whereIn('project_id', $projectIds)->orWhereNull('project_id');
            })
            ->with(['customer', 'unit'])
            ->get()
            ->map(function ($sale) use ($refundsPaidBySale) {
                $customerIntake  = (float)$sale->receipts->filter(fn($r) => !$r->partner_id)->sum('amount');
                $cancellationFee = (float)($sale->cancellation_fee ?? 0.00);
                $totalRefundDue  = max(0.00, $customerIntake - $cancellationFee);
                $alreadyPaid     = $refundsPaidBySale[$sale->id] ?? 0.00;
                $remainingRefund = max(0.00, round($totalRefundDue - $alreadyPaid, 2));
                $sale->remaining_refund = $remainingRefund;
                return $sale;
            })
            ->filter(fn($sale) => $sale->remaining_refund > 0.001)
            ->values();

        // Load recent receipts (same as createReceipt)
        $allocatedReceiptIds = DB::table('vouchers')
            ->where('type', 'Receipt')
            ->whereNotNull('reference_no')
            ->get('reference_no')
            ->map(fn($v) => json_decode($v->reference_no, true)['source_receipt_id'] ?? null)
            ->filter()
            ->values();

        $customerAccountMap = $customers->pluck('ledger_account_id', 'id')->toArray();
        $cashAccountId      = Account::where('system_id', $systemId)->where('code', 'CASH-HAND')->value('id');
        $bankAccountId      = Account::where('system_id', $systemId)->where('code', 'BANK-KAR-213')->value('id');

        $recentReceipts = Receipt::with(['customer', 'sale.project', 'sale.unit', 'companyBankAccount'])
            ->whereNull('partner_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(100)
            ->get()
            ->map(function ($r) use ($allocatedReceiptIds, $customerAccountMap, $cashAccountId, $bankAccountId) {
                $isAllocated = $allocatedReceiptIds->contains($r->id);
                $ref         = $r->reference_no ?? 'REC-' . str_pad((string)$r->id, 5, '0', STR_PAD_LEFT);
                $bankName    = $r->companyBankAccount?->bank_name ?: 'General Account';
                $accNo       = $r->companyBankAccount?->account_number;
                return [
                    'id'                              => $r->id,
                    'label'                           => $ref . ' — ' . ($r->customer?->name ?? 'Unknown') . ' — ₹' . number_format((float)$r->amount, 2) . ' [' . ($isAllocated ? '🟢 Allocated' : '🔴 Unallocated') . ']',
                    'ref'                             => $ref,
                    'amount'                          => (float)$r->amount,
                    'date'                            => $r->receipt_date?->format('Y-m-d'),
                    'customer_name'                   => $r->customer?->name ?? '—',
                    'customer_id'                     => $r->customer_id,
                    'company_bank_account_name'       => $bankName,
                    'company_bank_account_number'     => $accNo,
                    'customer_ledger_account_id'      => $customerAccountMap[$r->customer_id] ?? null,
                    'payment_mode'                    => $r->payment_mode,
                    'project_id'                      => $r->project_id,
                    'project_name'                    => $r->sale?->project?->name ?? '—',
                    'unit_id'                         => $r->unit_id,
                    'unit_name'                       => $r->sale?->unit?->door_no ?? '—',
                    'sale_number'                     => $r->sale?->sale_number ?? '—',
                    'is_allocated'                    => $isAllocated,
                    'resolved_destination_account_id' => (strtolower($r->payment_mode ?? '') === 'cash') ? $cashAccountId : $bankAccountId,
                ];
            });

        // Load allocated receipts register list
        $allocatedRegisterReceipts = Receipt::with(['customer', 'sale.project', 'sale.unit', 'companyBankAccount'])
            ->whereNull('partner_id')
            ->whereIn('id', $allocatedReceiptIds->toArray())
            ->orderByDesc('receipt_date')
            ->orderByDesc('id')
            ->get()
            ->map(function ($r) {
                $ref      = $r->reference_no ?? 'REC-' . str_pad((string)$r->id, 5, '0', STR_PAD_LEFT);
                $bankName = $r->companyBankAccount?->bank_name ?: 'General Account';
                $accNo    = $r->companyBankAccount?->account_number;
                return [
                    'id'                          => $r->id,
                    'ref'                         => $ref,
                    'amount'                      => (float)$r->amount,
                    'date'                        => $r->receipt_date?->format('Y-m-d'),
                    'customer_name'               => $r->customer?->name ?? '—',
                    'payment_mode'                => $r->payment_mode,
                    'company_bank_account_name'   => $bankName,
                    'company_bank_account_number' => $accNo,
                    'project_name'                => $r->sale?->project?->name ?? '—',
                    'unit_name'                   => $r->sale?->unit?->door_no ?? '—',
                    'sale_number'                 => $r->sale?->sale_number ?? '—',
                ];
            });

        $totalAllocated       = $allocatedRegisterReceipts->count();
        $totalAllocatedAmount = $allocatedRegisterReceipts->sum('amount');
        $receipts             = $allocatedRegisterReceipts;
        $defaultProject       = $projects->count() === 1
            ? $projects->first()
            : $projects->firstWhere('is_default', true) ?? $projects->first();

        return compact(
            'assetAccounts', 'creditAccounts', 'customers', 'voucherNumber',
            'projects', 'partners', 'pendingBills', 'cancelledSales', 'recentReceipts',
            'allocatedRegisterReceipts', 'receipts', 'totalAllocated', 'totalAllocatedAmount', 'defaultProject', 'defaultTab'
        );
    }

    /**
     * Store an "Allocate to Others" voucher.
     * The accounting logic is identical to storeReceipt — we forward the request
     * to that method and intercept the redirect to point to our own posted page.
     */
    public function storeAllocateToOthers(Request $request)
    {
        $request->validate([
            'voucher_number'         => 'required|string',
            'date'                   => 'required|date',
            'destination_account_id' => 'required|exists:accounts,id',
            'credit_account_id'      => 'required|exists:accounts,id',
            'amount'                 => 'required|numeric|min:0.01',
            'gst_behavior'           => 'required|in:inclusive,exclusive',
            'narration'              => 'nullable|string',
            'project_id'             => 'nullable|integer',
            'payment_mode'           => 'nullable|string',
            'gst_rate'               => 'nullable|numeric',
            'split_active'           => 'nullable',
            'allocations'            => 'nullable|string',
            'source_receipt_id'      => 'nullable|integer',
        ]);

        // Capture the response from storeReceipt, extract voucher id from the redirect URL
        $storeResponse = $this->storeReceipt($request);

        // storeReceipt redirects to vouchers.receipt.posted/{id} — extract the id
        $targetUrl = $storeResponse->getTargetUrl();
        $parts     = explode('/', rtrim($targetUrl, '/'));
        // The URL is: /vouchers/receipt/{id}/posted — id is 3rd from end
        $voucherId = null;
        foreach ($parts as $i => $part) {
            if ($part === 'posted' && isset($parts[$i - 1]) && is_numeric($parts[$i - 1])) {
                $voucherId = (int)$parts[$i - 1];
                break;
            }
        }

        if ($voucherId) {
            return redirect()->route('receipts.allocate-to-others.posted', ['id' => $voucherId]);
        }

        // Fallback: return original redirect if id extraction failed
        return $storeResponse;
    }

    /**
     * Posted confirmation for Allocate to Others.
     */
    public function allocateToOthersPosted(int $id)
    {
        $user     = Auth::user();
        $systemId = $user->system_id;

        $voucher = Voucher::where('system_id', $systemId)
            ->where('type', 'Receipt')
            ->with(['lines' => function ($q) { $q->with('account'); }])
            ->findOrFail($id);

        $meta     = json_decode($voucher->reference_no ?? '{}', true) ?? [];
        $splitRows = $voucher->lines->map(function ($line) {
            return [
                'narration' => $line->line_narration,
                'debit'     => (float)$line->debit,
                'credit'    => (float)$line->credit,
                'account'   => $line->account?->name ?? 'N/A',
            ];
        });

        $totalIn  = $splitRows->sum('debit');
        $totalOut = $splitRows->sum('credit');

        return view('vouchers.receipt_posted', compact('voucher', 'meta', 'splitRows', 'totalIn', 'totalOut'));
    }


    public function createPayment()
    {
        $user = Auth::user();
        $systemId = $user->system_id;
        $this->ensureDefaultAccounts($systemId);

        $accounts = Account::where('system_id', $systemId)->where('is_active', true)->get();
        
        $debitAccounts = $accounts->filter(fn($acc) => in_array(strtolower($acc->type), ['expense', 'liability', 'asset']));
        $creditAccounts = $accounts->filter(fn($acc) => strtolower($acc->type) === 'asset' && $acc->code !== 'BANK-KAR-213');

        // Generate voucher number
        $currentYear = date('Y');
        $lastVoucher = Voucher::where('system_id', $systemId)
            ->where('type', 'Payment')
            ->where('voucher_number', 'LIKE', "PV-{$currentYear}-%")
            ->where('voucher_number', 'NOT LIKE', '%.%')
            ->where('voucher_number', 'NOT LIKE', '%E%')
            ->orderBy('id', 'desc')
            ->first();
        
        $nextNum = 1;
        if ($lastVoucher) {
            $parts = explode('-', $lastVoucher->voucher_number);
            $lastSegment = end($parts);
            if (is_numeric($lastSegment)) {
                $nextNum = (int)$lastSegment + 1;
            }
        }
        $voucherNumber = 'PV-' . $currentYear . '-' . str_pad((string)$nextNum, 5, '0', STR_PAD_LEFT);
        $payees = Payee::all();
        $projects = Project::where('system_id', $systemId)->get();
        if ($projects->isEmpty()) {
            $projects = Project::all();
        }
        
        $pendingBills = DB::table('bills')
            ->join('payees', 'bills.payee_id', '=', 'payees.id')
            ->where('bills.system_id', $systemId)
            ->whereIn('bills.status', ['approved_unpaid', 'partially_paid'])
            ->select('bills.id', 'bills.bill_number', 'bills.final_amount', 'payees.name as supplier_name')
            ->orderBy('bills.bill_number')
            ->get();
            
        $pendingLoans = \App\Models\Loan::where('system_id', $systemId)
            ->where('status', 'active')
            ->get();
            
        $pendingBrokerages = \App\Models\Brokerage::with('broker')
            ->where('status', 'unpaid')
            ->get();

        return view('vouchers.payment', compact('projects', 'debitAccounts', 'creditAccounts', 'voucherNumber', 'payees', 'pendingBills', 'pendingLoans', 'pendingBrokerages'));
    }

    public function storePayment(Request $request)
    {
        $user = Auth::user();
        $systemId = $user->system_id;

        $request->validate([
            'voucher_number' => 'required|string',
            'date' => 'required|date',
            'debit_account_id' => 'required|exists:accounts,id',
            'credit_account_id' => 'required|exists:accounts,id',
            'amount' => 'required|numeric|min:0.01',
            'narration' => 'nullable|string',
            'payee_id' => 'nullable|integer',
            'gst_rate' => 'nullable|numeric',
            'tds_rate' => 'nullable|numeric',
        ]);

        DB::transaction(function () use ($request, $systemId, $user) {
            $baseAmount = (float)$request->amount;
            $gstPct = (float)($request->gst_rate ?? 0.0);
            $tdsPct = (float)($request->tds_rate ?? 0.0);

            $gstAmount = round($baseAmount * ($gstPct / 100.0), 2);
            $tdsAmount = round($baseAmount * ($tdsPct / 100.0), 2);
            $cgstVal = round($gstAmount / 2.0, 2);
            $sgstVal = round($gstAmount / 2.0, 2);
            $gstAmount = $cgstVal + $sgstVal;
            $netPaid = $baseAmount + $gstAmount - $tdsAmount;

            $meta = [
                'payee_id' => $request->payee_id,
                'gst_rate' => $gstPct,
                'tds_rate' => $tdsPct,
            ];
            $referenceNo = json_encode($meta);
            
            // -----------------------------------------------------------------
            // APPROVAL WORKFLOW: High-Value Vouchers
            // -----------------------------------------------------------------
            $requiresApproval = $netPaid >= 50000;
            $status = $requiresApproval ? 'pending' : 'approved';

            // Create Voucher
            $voucher = Voucher::create([
                'system_id' => $systemId,
                'voucher_number' => $request->voucher_number,
                'type' => 'Payment',
                'date' => $request->date,
                'narration' => $request->narration,
                'created_by' => $user->id,
                'status' => $status,
                'reference_no' => $referenceNo,
            ]);

            // 1. Debit the Expense Account (Base Amount)
            $debitLine = VoucherLine::create([
                'voucher_id' => $voucher->id,
                'account_id' => $request->debit_account_id,
                'debit' => $baseAmount,
                'credit' => 0.00,
                'line_narration' => 'Debit Expense Ledger',
            ]);

            if (!$requiresApproval) {
                LedgerEntry::create([
                    'system_id' => $systemId,
                    'account_id' => $request->debit_account_id,
                    'voucher_id' => $voucher->id,
                    'voucher_line_id' => $debitLine->id,
                    'date' => $request->date,
                    'debit' => $baseAmount,
                    'credit' => 0.00,
                    'running_balance' => 0.00,
                ]);
            }

            // 2. Debit Input GST (if applicable)
            if ($gstAmount > 0) {
                $cgstAccount = Account::firstOrCreate(
                    ['system_id' => $systemId, 'code' => 'TAX-CGST-IN'],
                    ['name' => 'Input CGST Account', 'type' => 'Asset', 'is_active' => true]
                );
                $sgstAccount = Account::firstOrCreate(
                    ['system_id' => $systemId, 'code' => 'TAX-SGST-IN'],
                    ['name' => 'Input SGST Account', 'type' => 'Asset', 'is_active' => true]
                );

                $cgstLine = VoucherLine::create([
                    'voucher_id' => $voucher->id,
                    'account_id' => $cgstAccount->id,
                    'debit' => $cgstVal,
                    'credit' => 0.00,
                    'line_narration' => 'Input CGST Split',
                ]);
                LedgerEntry::create([
                    'system_id' => $systemId,
                    'account_id' => $cgstAccount->id,
                    'voucher_id' => $voucher->id,
                    'voucher_line_id' => $cgstLine->id,
                    'date' => $request->date,
                    'debit' => $cgstVal,
                    'credit' => 0.00,
                    'running_balance' => 0.00,
                ]);

                $sgstLine = VoucherLine::create([
                    'voucher_id' => $voucher->id,
                    'account_id' => $sgstAccount->id,
                    'debit' => $sgstVal,
                    'credit' => 0.00,
                    'line_narration' => 'Input SGST Split',
                ]);
                LedgerEntry::create([
                    'system_id' => $systemId,
                    'account_id' => $sgstAccount->id,
                    'voucher_id' => $voucher->id,
                    'voucher_line_id' => $sgstLine->id,
                    'date' => $request->date,
                    'debit' => $sgstVal,
                    'credit' => 0.00,
                    'running_balance' => 0.00,
                ]);
            }

            // 3. Credit TDS Payable (if applicable)
            if ($tdsAmount > 0) {
                $tdsAccount = Account::firstOrCreate(
                    ['system_id' => $systemId, 'code' => 'TAX-TDS-PAY'],
                    ['name' => 'TDS Payable Account', 'type' => 'Liability', 'is_active' => true]
                );

                $tdsLine = VoucherLine::create([
                    'voucher_id' => $voucher->id,
                    'account_id' => $tdsAccount->id,
                    'debit' => 0.00,
                    'credit' => $tdsAmount,
                    'line_narration' => 'TDS Deduction Credit',
                ]);
                if (!$requiresApproval) {
                    LedgerEntry::create([
                        'system_id' => $systemId,
                        'account_id' => $tdsAccount->id,
                        'voucher_id' => $voucher->id,
                        'voucher_line_id' => $tdsLine->id,
                        'date' => $request->date,
                        'debit' => 0.00,
                        'credit' => $tdsAmount,
                        'running_balance' => 0.00,
                    ]);
                }
            }

            // 4. Credit the Source Account (Bank/Cash) (Net Paid Amount)
            $creditLine = VoucherLine::create([
                'voucher_id' => $voucher->id,
                'account_id' => $request->credit_account_id,
                'debit' => 0.00,
                'credit' => $netPaid,
                'line_narration' => 'Credit Bank/Cash',
            ]);

            if (!$requiresApproval) {
                LedgerEntry::create([
                    'system_id' => $systemId,
                    'account_id' => $request->credit_account_id,
                    'voucher_id' => $voucher->id,
                    'voucher_line_id' => $creditLine->id,
                    'date' => $request->date,
                    'debit' => 0.00,
                    'credit' => $netPaid,
                    'running_balance' => 0.00,
                ]);
            }
        });

        return redirect()->route('vouchers.ledger.index')->with('status', 'Payment Voucher created successfully.');
    }

    public function createContra()
    {
        $user = Auth::user();
        $systemId = $user->system_id;
        $this->ensureDefaultAccounts($systemId);

        // 1. Asset Accounts Master (Cash & Bank Ledgers)
        $assetAccounts = Account::where('system_id', $systemId)
            ->where('type', 'Asset')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        if ($assetAccounts->isEmpty()) {
            $assetAccounts = Account::where('type', 'Asset')->orderBy('name')->get();
        }

        // Calculate real-time balance for each account
        foreach ($assetAccounts as $acc) {
            $debits = LedgerEntry::where('system_id', $systemId)->where('account_id', $acc->id)->sum('debit');
            $credits = LedgerEntry::where('system_id', $systemId)->where('account_id', $acc->id)->sum('credit');
            $acc->current_balance = round((float)$debits - (float)$credits, 2);
        }

        // 2. Projects Master
        $projects = Project::where('system_id', $systemId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        if ($projects->isEmpty()) {
            $projects = Project::where('is_active', true)->orderBy('name')->get();
            if ($projects->isEmpty()) {
                $projects = Project::all();
            }
        }

        // 3. Payment Modes Master
        $paymentModes = PaymentMode::where('system_id', $systemId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        if ($paymentModes->isEmpty()) {
            $paymentModes = PaymentMode::where('status', 'active')->orderBy('name')->get();
        }

        if ($paymentModes->isEmpty()) {
            $paymentModes = collect([
                (object)['id' => 1, 'name' => 'Cheque', 'code' => 'CHEQUE'],
                (object)['id' => 2, 'name' => 'NEFT / RTGS / Online', 'code' => 'ONLINE'],
                (object)['id' => 3, 'name' => 'Cash Transfer', 'code' => 'CASH'],
                (object)['id' => 4, 'name' => 'Internal Direct Transfer', 'code' => 'INTERNAL'],
            ]);
        }

        // Generate voucher number (JV-CONTRA-YYYY-XXXX)
        $currentYear = date('Y');
        $lastVoucher = Voucher::where('system_id', $systemId)
            ->where('type', 'Contra')
            ->where('voucher_number', 'LIKE', "JV-CONTRA-{$currentYear}-%")
            ->orderBy('id', 'desc')
            ->first();

        if (!$lastVoucher) {
            $lastVoucher = Voucher::where('system_id', $systemId)
                ->where('type', 'Contra')
                ->where('voucher_number', 'LIKE', "CN-{$currentYear}-%")
                ->orderBy('id', 'desc')
                ->first();
        }
        
        $nextNum = 1;
        if ($lastVoucher) {
            $parts = explode('-', $lastVoucher->voucher_number);
            $lastSegment = end($parts);
            if (is_numeric($lastSegment)) {
                $nextNum = (int)$lastSegment + 1;
            }
        }
        $voucherNumber = 'JV-CONTRA-' . $currentYear . '-' . str_pad((string)$nextNum, 4, '0', STR_PAD_LEFT);

        // Fetch Company Bank Accounts Master
        $companyBankAccounts = CompanyBankAccount::where(function($q) {
            $q->where('status', 'active')->orWhere('status', 'Active')->orWhereNull('status');
        })->orderByDesc('is_default')->orderBy('bank_name')->get();

        $linkedChartAccountIds = [];
        foreach ($companyBankAccounts as $cBank) {
            $accName = $cBank->bank_name . ($cBank->account_number ? ' - A/c ' . substr($cBank->account_number, -4) : '');
            $existingAcc = Account::where('system_id', $systemId)
                ->where('type', 'Asset')
                ->where(function($q) use ($cBank) {
                    $q->where('name', 'LIKE', '%' . $cBank->bank_name . '%');
                })->first();

            if (!$existingAcc) {
                $existingAcc = Account::create([
                    'system_id' => $systemId,
                    'name' => $accName,
                    'type' => 'Asset',
                    'code' => '10' . rand(10, 99),
                    'is_active' => true,
                ]);
            }
            $cBank->chart_account_id = $existingAcc->id;
            $linkedChartAccountIds[] = $existingAcc->id;
            $cBank->calculated_balance = round((float)($cBank->current_balance ?? 0), 2);
        }

        $filterProjects = Project::where('system_id', $systemId)
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);
        if ($filterProjects->isEmpty()) {
            $filterProjects = Project::orderBy('name')->get(['id', 'name', 'is_active']);
        }
        $filterProjectIds = $filterProjects->pluck('id')->filter()->values()->all();

        // Load Contra vouchers (include vouchers tagged with system_id matching a project in this system)
        $recentContras = Voucher::where('type', 'Contra')
            ->where(function ($q) use ($systemId, $filterProjectIds) {
                $q->where('system_id', $systemId);
                if (!empty($filterProjectIds)) {
                    $q->orWhereIn('system_id', $filterProjectIds);
                }
            })
            ->with(['lines.account'])
            ->orderBy('id', 'desc')
            ->get();

        $partnerAllocsByVoucherId = \App\Models\PartnerAllocation::with('project')
            ->whereNotNull('voucher_id')
            ->get()
            ->keyBy('voucher_id');

        $pettyCashByVoucherId = \App\Models\PettyCashTransaction::with('pettyCashBox.project')
            ->whereNotNull('voucher_id')
            ->get()
            ->keyBy('voucher_id');

        $pettyCashByVoucherNo = \App\Models\PettyCashTransaction::with('pettyCashBox.project')
            ->whereNotNull('voucher_number')
            ->get()
            ->keyBy('voucher_number');

        $pettyCashBoxesByName = \App\Models\PettyCashBox::with('project')
            ->get()
            ->keyBy(fn($b) => strtolower(trim((string) $b->box_name)));

        $brokersByAccountId = \App\Models\Broker::with('brokerages.sale.project')
            ->whereNotNull('linked_account_id')
            ->get()
            ->keyBy('linked_account_id');

        foreach ($recentContras as $contraItem) {
            $cProjId = null;
            $cProjName = '';

            // 1. PettyCashTransaction link (by voucher_id or voucher_number)
            $pct = $pettyCashByVoucherId->get($contraItem->id)
                ?? ($contraItem->voucher_number ? $pettyCashByVoucherNo->get($contraItem->voucher_number) : null);
            if ($pct && $pct->pettyCashBox?->project_id) {
                $cProjId = $pct->pettyCashBox->project_id;
                $cProjName = $pct->pettyCashBox->project?->name ?? '';
            }

            // 2. PartnerAllocation link
            if (!$cProjId) {
                $pa = $partnerAllocsByVoucherId->get($contraItem->id);
                if ($pa && $pa->project_id) {
                    $cProjId = $pa->project_id;
                    $cProjName = $pa->project?->name ?? '';
                }
            }

            // 3. Broker linked account -> Brokerage sale project
            if (!$cProjId) {
                foreach ($contraItem->lines as $line) {
                    $broker = $line->account_id ? $brokersByAccountId->get($line->account_id) : null;
                    if ($broker) {
                        $sale = $broker->brokerages->first(fn($br) => $br->sale && $br->sale->project_id)?->sale;
                        if ($sale && $sale->project_id) {
                            $cProjId = $sale->project_id;
                            $cProjName = $sale->project?->name ?? '';
                            break;
                        }
                    }
                }
            }

            // 4. PettyCashBox matched by voucher line account name
            if (!$cProjId) {
                foreach ($contraItem->lines as $line) {
                    $accNameKey = strtolower(trim((string) ($line->account?->name ?? '')));
                    $box = $accNameKey !== '' ? $pettyCashBoxesByName->get($accNameKey) : null;
                    if ($box && $box->project_id) {
                        $cProjId = $box->project_id;
                        $cProjName = $box->project?->name ?? '';
                        break;
                    }
                }
            }

            // 5. JSON reference_no project_id
            if (!$cProjId && $contraItem->reference_no) {
                $trimmedRef = trim((string) $contraItem->reference_no);
                if (str_starts_with($trimmedRef, '{') || str_starts_with($trimmedRef, '[')) {
                    $decodedRef = json_decode($trimmedRef, true);
                    if (is_array($decodedRef) && !empty($decodedRef['project_id'])) {
                        $cProjId = $decodedRef['project_id'];
                        $matchedProj = $filterProjects->firstWhere('id', (int) $cProjId);
                        if ($matchedProj) {
                            $cProjName = $matchedProj->name;
                        }
                    }
                }
            }

            // 6. Narration / line narration project name match
            if (!$cProjId) {
                $narrationText = trim((string) ($contraItem->narration ?? '')) . ' ' . $contraItem->lines->pluck('line_narration')->filter()->implode(' ');
                if (trim($narrationText) !== '') {
                    foreach ($filterProjects as $fp) {
                        if ($fp->name && stripos($narrationText, $fp->name) !== false) {
                            $cProjId = $fp->id;
                            $cProjName = $fp->name;
                            break;
                        }
                    }
                }
            }

            // 7. PCON-* petty cash contra fallback: PettyCashController stores project_id in system_id
            if (!$cProjId && $contraItem->voucher_number && str_starts_with(strtoupper((string) $contraItem->voucher_number), 'PCON-')) {
                $debitAccSysId = $contraItem->lines->firstWhere('debit', '>', 0)?->account?->system_id;
                $candidateProjId = $debitAccSysId ?: $contraItem->system_id;
                $matchedProj = $candidateProjId ? $filterProjects->firstWhere('id', (int) $candidateProjId) : null;
                if ($matchedProj) {
                    $cProjId = $matchedProj->id;
                    $cProjName = $matchedProj->name;
                }
            }

            if ($cProjId && !$cProjName) {
                $cProjName = $filterProjects->firstWhere('id', (int) $cProjId)?->name ?? '';
            }

            $contraItem->resolved_project_id = $cProjId ? (string) $cProjId : '';
            $contraItem->resolved_project_name = $cProjName ?: '—';
        }

        return view('vouchers.contra', compact('assetAccounts', 'companyBankAccounts', 'projects', 'filterProjects', 'paymentModes', 'voucherNumber', 'recentContras'));
    }

    public function storeContra(Request $request)
    {
        $user = Auth::user();
        $systemId = $user->system_id;

        $request->validate([
            'voucher_number' => 'nullable|string',
            'date' => 'required|date',
            'destination_account_id' => 'required',
            'credit_account_id' => 'required',
            'amount' => 'required|numeric|min:0.01',
            'narration' => 'nullable|string',
        ]);

        // Auto-generate voucher number server-side if not provided by the form
        $voucherNumber = $request->voucher_number;
        if (!$voucherNumber) {
            $currentYear = date('Y');
            $lastVoucher = Voucher::where('system_id', $systemId)
                ->where('type', 'Contra')
                ->where('voucher_number', 'LIKE', "JV-CONTRA-{$currentYear}-%")
                ->orderBy('id', 'desc')
                ->first();
            $nextNum = 1;
            if ($lastVoucher) {
                $parts = explode('-', $lastVoucher->voucher_number);
                $lastSeg = end($parts);
                if (is_numeric($lastSeg)) {
                    $nextNum = (int)$lastSeg + 1;
                }
            }
            $voucherNumber = 'JV-CONTRA-' . $currentYear . '-' . str_pad((string)$nextNum, 4, '0', STR_PAD_LEFT);
        }

        // Merge the (possibly auto-generated) voucher number back into the request
        $request->merge(['voucher_number' => $voucherNumber]);

        $creditBankId = $request->credit_bank_id;
        $destBankId = $request->destination_bank_id;

        $creditCompanyBank = $creditBankId ? CompanyBankAccount::find($creditBankId) : null;
        $destCompanyBank = $destBankId ? CompanyBankAccount::find($destBankId) : null;

        if (!$creditCompanyBank && $request->credit_account_id) {
            $creditCompanyBank = CompanyBankAccount::find($request->credit_account_id);
        }
        if (!$destCompanyBank && $request->destination_account_id) {
            $destCompanyBank = CompanyBankAccount::find($request->destination_account_id);
        }

        // Resolve credit chart account
        $creditAcc = Account::find($request->credit_account_id);
        if (!$creditAcc && $creditCompanyBank) {
            $accName = $creditCompanyBank->bank_name . ($creditCompanyBank->account_number ? ' - A/c ' . substr($creditCompanyBank->account_number, -4) : '');
            $creditAcc = Account::firstOrCreate(
                ['system_id' => $systemId, 'name' => $accName],
                ['type' => 'Asset', 'code' => '10' . rand(10, 99), 'is_active' => true]
            );
        }

        // Resolve destination chart account
        $destAcc = Account::find($request->destination_account_id);
        if (!$destAcc && $destCompanyBank) {
            $accName = $destCompanyBank->bank_name . ($destCompanyBank->account_number ? ' - A/c ' . substr($destCompanyBank->account_number, -4) : '');
            $destAcc = Account::firstOrCreate(
                ['system_id' => $systemId, 'name' => $accName],
                ['type' => 'Asset', 'code' => '10' . rand(10, 99), 'is_active' => true]
            );
        }

        if (!$destAcc || !$creditAcc) {
            return back()->withErrors(['accounts' => 'Could not resolve source or destination bank accounts.']);
        }

        if (strtolower($destAcc->type) !== 'asset' || strtolower($creditAcc->type) !== 'asset') {
            return back()->withErrors(['accounts' => 'Contra transactions must involve only cash or bank asset accounts.']);
        }

        DB::transaction(function () use ($request, $systemId, $user, $destAcc, $creditAcc, $creditCompanyBank, $destCompanyBank) {
            $amount = (float)$request->amount;

            // Create Voucher
            $voucher = Voucher::create([
                'system_id' => $systemId,
                'company_bank_account_id' => $creditCompanyBank ? $creditCompanyBank->id : null,
                'voucher_number' => $request->voucher_number,
                'type' => 'Contra',
                'date' => $request->date,
                'narration' => $request->narration,
                'created_by' => $user->id,
                'status' => 'Posted',
                'reference_no' => $request->reference_no ?? null,
            ]);

            // 1. Debit the Destination Account
            $debitLine = VoucherLine::create([
                'voucher_id' => $voucher->id,
                'account_id' => $destAcc->id,
                'debit' => $amount,
                'credit' => 0.00,
                'line_narration' => 'Debit to Destination Account (' . ($destCompanyBank ? $destCompanyBank->bank_name : $destAcc->name) . ')',
            ]);

            // 2. Credit the Source Account
            $creditLine = VoucherLine::create([
                'voucher_id' => $voucher->id,
                'account_id' => $creditAcc->id,
                'debit' => 0.00,
                'credit' => $amount,
                'line_narration' => 'Credit to Source Account (' . ($creditCompanyBank ? $creditCompanyBank->bank_name : $creditAcc->name) . ')',
            ]);

            LedgerEntry::create([
                'system_id' => $systemId,
                'account_id' => $destAcc->id,
                'voucher_id' => $voucher->id,
                'voucher_line_id' => $debitLine->id,
                'date' => $request->date,
                'debit' => $amount,
                'credit' => 0.00,
                'running_balance' => 0.00,
            ]);

            LedgerEntry::create([
                'system_id' => $systemId,
                'account_id' => $creditAcc->id,
                'voucher_id' => $voucher->id,
                'voucher_line_id' => $creditLine->id,
                'date' => $request->date,
                'debit' => 0.00,
                'credit' => $amount,
                'running_balance' => 0.00,
            ]);

            // Update real-world Company Bank Account balances
            if ($creditCompanyBank) {
                $creditCompanyBank->decrement('current_balance', $amount);
            }
            if ($destCompanyBank) {
                $destCompanyBank->increment('current_balance', $amount);
            }

            // Create Double Entry Accounting Postings in journal_vouchers & journal_entries
            try {
                $allBankNames = CompanyBankAccount::pluck('bank_name')->filter()->unique()->implode(' / ');
                $bankAccountName = 'Bank Balances (' . ($allBankNames ?: 'Karnataka Bank / HDFC Escrow') . ')';
                $requiredAccounts = [
                    '1002' => ['name' => 'Petty Cash Box', 'type' => 'ASSET'],
                    '1001' => ['name' => $bankAccountName, 'type' => 'ASSET']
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

                $voucherType = VoucherType::firstOrCreate(
                    ['code' => 'PETTY_CASH_CONTRA'],
                    [
                        'id'          => 9,
                        'name'        => 'Petty Cash Contra Transfer',
                        'prefix'      => 'JV-PC',
                        'description' => 'Generated on bank cash withdrawal to petty cash box',
                        'is_active'   => true,
                    ]
                );

                $journalVoucher = JournalVoucher::create([
                    'voucher_no'      => 'JV-PC-' . date('Y') . '-' . str_pad((string)rand(1, 9999), 4, '0', STR_PAD_LEFT),
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => $request->date,
                    'reference_id'    => $voucher->id,
                    'narration'       => $request->narration ?? 'Cash withdrawal for site petty cash box',
                    'is_active'       => true,
                ]);

                // 1. Petty Cash Box (Debit 1002: Cash Asset Increases)
                JournalEntry::create([
                    'voucher_id'     => $journalVoucher->id,
                    'account_id'     => '1002',
                    'debit_amount'   => $amount,
                    'credit_amount'  => 0.00,
                    'line_narration' => 'Petty Cash Box (Cash Asset Increases)',
                ]);

                // 2. Bank Account (Credit 1001: Bank Asset Decreases)
                JournalEntry::create([
                    'voucher_id'     => $journalVoucher->id,
                    'account_id'     => '1001',
                    'debit_amount'   => 0.00,
                    'credit_amount'  => $amount,
                    'line_narration' => ($creditAcc ? $creditAcc->name : 'Karnataka Bank') . ' (Bank Asset Decreases)',
                ]);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Journal Voucher Creation Error on Contra Voucher #' . $voucher->id . ': ' . $e->getMessage());
            }
        });

        return redirect()->route('vouchers.contra.create')->with('status', 'Contra Voucher ' . $request->voucher_number . ' posted successfully.');
    }

    public function exportContraExcel(Request $request)
    {
        $user = Auth::user();
        $systemId = $user ? $user->system_id : null;

        $query = Voucher::where('type', 'Contra')->with(['lines.account']);
        if ($systemId) {
            $query->where('system_id', $systemId);
        }

        if ($request->filled('bank')) {
            $bankName = $request->bank;
            $query->whereHas('lines.account', function ($q) use ($bankName) {
                $q->where('name', 'like', '%' . $bankName . '%');
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('voucher_number', 'like', '%' . $search . '%')
                  ->orWhere('reference_no', 'like', '%' . $search . '%')
                  ->orWhere('narration', 'like', '%' . $search . '%');
            });
        }

        $vouchers = $query->latest('date')->get();

        $filename = 'Contra_Vouchers_Directory_' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($vouchers) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // Write UTF-8 BOM

            fputcsv($file, ['TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD.']);
            fputcsv($file, ['INTERNAL CONTRA TRANSFERS DIRECTORY - GENERATED ON ' . date('d-M-Y')]);
            fputcsv($file, []); // Blank line
            fputcsv($file, ['SL NO', 'VOUCHER NO.', 'DATE', 'FROM ACCOUNT (SOURCE)', 'TO ACCOUNT (DESTINATION)', 'MODE / REF NO.', 'TRANSFER AMOUNT (RS)', 'REMARKS / NARRATION']);

            foreach ($vouchers as $index => $v) {
                $creditLine = $v->lines->firstWhere('credit', '>', 0);
                $debitLine = $v->lines->firstWhere('debit', '>', 0);
                $transferAmt = $debitLine?->debit ?? $creditLine?->credit ?? 0;
                $fromName = $creditLine?->account?->name ?? '—';
                $toName = $debitLine?->account?->name ?? '—';

                fputcsv($file, [
                    $index + 1,
                    $v->voucher_number,
                    \Carbon\Carbon::parse($v->date)->format('d-M-Y'),
                    $fromName,
                    $toName,
                    $v->reference_no ?? 'RTGS / UTR8821',
                    number_format((float)$transferAmt, 2, '.', ''),
                    $v->narration ?? ''
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportContraPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $projectId = trim((string) ($payload['project_id'] ?? $request->input('project_id', '')));
        $project = ($projectId !== '' && $projectId !== 'all')
            ? Project::find($projectId)
            : null;
        $projectName = $project?->name ?? 'All Projects';

        $rows = [];
        if (isset($payload['rows']) && is_array($payload['rows'])) {
            foreach ($payload['rows'] as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $rows[] = [
                    'voucher_number' => (string) ($row['voucher_number'] ?? '—'),
                    'date' => (string) ($row['date'] ?? '—'),
                    'from_account' => (string) ($row['from_account'] ?? '—'),
                    'to_account' => (string) ($row['to_account'] ?? '—'),
                    'reference_no' => (string) ($row['reference_no'] ?? '—'),
                    'narration' => (string) ($row['narration'] ?? '—'),
                    'amount' => (float) ($row['amount'] ?? 0),
                ];
            }
        } else {
            $user = Auth::user();
            $systemId = $user?->system_id;
            $query = Voucher::where('type', 'Contra')->with(['lines.account']);
            if ($systemId) {
                $query->where('system_id', $systemId);
            }
            if ($request->filled('bank')) {
                $bankName = (string) $request->input('bank');
                $query->whereHas('lines.account', function ($q) use ($bankName) {
                    $q->where('name', 'like', '%' . $bankName . '%');
                });
            }
            if ($request->filled('search')) {
                $search = (string) $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('voucher_number', 'like', '%' . $search . '%')
                        ->orWhere('reference_no', 'like', '%' . $search . '%')
                        ->orWhere('narration', 'like', '%' . $search . '%');
                });
            }
            $vouchers = $query->orderBy('id', 'desc')->get();
            foreach ($vouchers as $v) {
                $creditLine = $v->lines->firstWhere('credit', '>', 0);
                $debitLine = $v->lines->firstWhere('debit', '>', 0);
                $transferAmt = (float) ($debitLine?->debit ?? $creditLine?->credit ?? 0);
                $rows[] = [
                    'voucher_number' => (string) $v->voucher_number,
                    'date' => $v->date ? \Carbon\Carbon::parse($v->date)->format('d-M-Y') : '—',
                    'from_account' => (string) ($creditLine?->account?->name ?? '—'),
                    'to_account' => (string) ($debitLine?->account?->name ?? '—'),
                    'reference_no' => (string) ($v->reference_no ?? '—'),
                    'narration' => (string) ($v->narration ?? '—'),
                    'amount' => $transferAmt,
                ];
            }
        }

        $totalAmount = array_sum(array_map(fn (array $r): float => (float) ($r['amount'] ?? 0), $rows));
        $slugPrefix = $project
            ? trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', trim($project->name)), '_')
            : 'All_Projects';
        $filename = ($slugPrefix ?: 'All_Projects') . '_Contra_Vouchers_Register_' . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView(
            'pdf.contra_register',
            [
                'rows' => $rows,
                'totalAmount' => $totalAmount,
                'project' => $project,
                'projectName' => $projectName,
                'reportTitle' => 'INTERNAL CONTRA TRANSFERS REGISTER',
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

    public function createJournal()
    {
        $user = Auth::user();
        $systemId = $user->system_id;
        $this->ensureDefaultAccounts($systemId);

        $accounts = Account::where('system_id', $systemId)->where('is_active', true)->get();

        // Generate voucher number
        $currentYear = date('Y');
        $lastVoucher = Voucher::where('system_id', $systemId)
            ->where('type', 'Journal')
            ->where('voucher_number', 'LIKE', "JV-{$currentYear}-%")
            ->where('voucher_number', 'NOT LIKE', '%.%')
            ->where('voucher_number', 'NOT LIKE', '%E%')
            ->orderBy('id', 'desc')
            ->first();
        
        $nextNum = 1;
        if ($lastVoucher) {
            $parts = explode('-', $lastVoucher->voucher_number);
            $lastSegment = end($parts);
            if (is_numeric($lastSegment)) {
                $nextNum = (int)$lastSegment + 1;
            }
        }
        $voucherNumber = 'JV-' . $currentYear . '-' . str_pad((string)$nextNum, 5, '0', STR_PAD_LEFT);

        return view('vouchers.journal', compact('accounts', 'voucherNumber'));
    }

    public function storeJournal(Request $request)
    {
        $user = Auth::user();
        $systemId = $user->system_id;

        $request->validate([
            'voucher_number' => 'required|string',
            'date' => 'required|date',
            'narration' => 'nullable|string',
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'required|exists:accounts,id',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
            'lines.*.line_narration' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $systemId, $user) {
            // Validate debits and credits match
            $totalDebit = 0.0;
            $totalCredit = 0.0;
            foreach ($request->lines as $line) {
                $totalDebit += (float)($line['debit'] ?? 0.0);
                $totalCredit += (float)($line['credit'] ?? 0.0);
            }

            if (abs($totalDebit - $totalCredit) > 0.001) {
                throw new \Exception('Journal entries must be balanced (Total Debits must equal Total Credits).');
            }

            // Create Voucher
            $voucher = Voucher::create([
                'system_id' => $systemId,
                'voucher_number' => $request->voucher_number,
                'type' => 'Journal',
                'date' => $request->date,
                'narration' => $request->narration,
                'created_by' => $user->id,
                'status' => 'Posted',
            ]);

            foreach ($request->lines as $line) {
                $debit = (float)($line['debit'] ?? 0.0);
                $credit = (float)($line['credit'] ?? 0.0);
                
                if ($debit == 0.0 && $credit == 0.0) {
                    continue; // Skip empty lines
                }

                $vl = VoucherLine::create([
                    'voucher_id' => $voucher->id,
                    'account_id' => $line['account_id'],
                    'debit' => $debit,
                    'credit' => $credit,
                    'line_narration' => $line['line_narration'] ?? 'Journal Line Item',
                ]);

                LedgerEntry::create([
                    'system_id' => $systemId,
                    'account_id' => $line['account_id'],
                    'voucher_id' => $voucher->id,
                    'voucher_line_id' => $vl->id,
                    'date' => $request->date,
                    'debit' => $debit,
                    'credit' => $credit,
                    'running_balance' => 0.00,
                ]);
            }
        });

        return redirect()->route('vouchers.ledger.index')->with('status', 'Journal Voucher posted successfully.');
    }

    public function createSalesPurchase()
    {
        $user = Auth::user();
        $systemId = $user->system_id;
        $this->ensureDefaultAccounts($systemId);

        $accounts = Account::where('system_id', $systemId)->where('is_active', true)->get();
        
        // Ensure customers have ledger accounts
        $customers = Customer::all();
        foreach ($customers as $customer) {
            $customerAcc = Account::firstOrCreate(
                ['system_id' => $systemId, 'code' => 'CUST-REC-' . $customer->id],
                ['name' => $customer->name . ' (Receivable)', 'type' => 'Liability', 'is_active' => true]
            );
            $customer->ledger_account_id = $customerAcc->id;
        }

        // Generate unique sales & purchase voucher numbers
        $currentYear = date('Y');
        
        $getUniqueVoucherNumber = function($prefix) use ($systemId, $currentYear) {
            $maxNum = 0;
            $vouchers = Voucher::where('system_id', $systemId)
                ->where('voucher_number', 'LIKE', "{$prefix}%")
                ->get();

            foreach ($vouchers as $v) {
                $parts = explode('-', $v->voucher_number);
                $last = end($parts);
                if (is_numeric($last) && (int)$last > $maxNum) {
                    $maxNum = (int)$last;
                }
            }
            return $prefix . '-' . $currentYear . '-' . str_pad((string)($maxNum + 1), 5, '0', STR_PAD_LEFT);
        };

        $voucherNumber = $getUniqueVoucherNumber('SL');
        $purchaseVoucherNumber = $getUniqueVoucherNumber('PR');

        return view('vouchers.sales_purchase', compact('accounts', 'customers', 'voucherNumber', 'purchaseVoucherNumber'));
    }

    public function storeSalesPurchase(Request $request)
    {
        $user = Auth::user();
        $systemId = $user->system_id;

        $request->validate([
            'voucher_number' => 'required|string',
            'date' => 'required|date',
            'transaction_type' => 'required|in:sales,purchase',
            'debit_account_id' => 'required|exists:accounts,id',
            'credit_account_id' => 'required|exists:accounts,id',
            'amount' => 'required|numeric|min:0.01',
            'gst_behavior' => 'nullable|in:inclusive,exclusive',
            'gst_rate' => 'nullable|numeric',
            'narration' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $systemId, $user) {
            $baseAmount = (float)$request->amount;
            $gstBehavior = $request->gst_behavior ?? 'inclusive';
            $gstPct = (float)($request->gst_rate ?? 5.0);
            $type = ucfirst($request->transaction_type);

            $cgst = 0.0;
            $sgst = 0.0;
            $totalAmount = $baseAmount;

            if ($gstBehavior === 'inclusive' && $gstPct > 0) {
                $base = $baseAmount / (1 + ($gstPct / 100.0));
                $cgst = round(($baseAmount - $base) / 2.0, 2);
                $sgst = round(($baseAmount - $base) / 2.0, 2);
                $debitVal = $baseAmount;
                $creditVal = round($base, 2);
            } elseif ($gstBehavior === 'exclusive' && $gstPct > 0) {
                $totalTax = round($baseAmount * ($gstPct / 100.0), 2);
                $cgst = round($totalTax / 2.0, 2);
                $sgst = round($totalTax / 2.0, 2);
                $totalAmount = $baseAmount + $cgst + $sgst;
                $debitVal = $totalAmount;
                $creditVal = $baseAmount;
            } else {
                $debitVal = $baseAmount;
                $creditVal = $baseAmount;
            }

            // Auto-resolve duplicate voucher number collisions
            $finalVoucherNumber = $request->voucher_number;
            $exists = Voucher::where('system_id', $systemId)
                ->where('voucher_number', $finalVoucherNumber)
                ->exists();

            if ($exists) {
                $prefix = ($request->transaction_type === 'sales') ? 'SL' : 'PR';
                $currentYear = date('Y');
                $maxNum = 0;
                $existingVouchers = Voucher::where('system_id', $systemId)
                    ->where('voucher_number', 'LIKE', "{$prefix}%")
                    ->get();
                foreach ($existingVouchers as $v) {
                    $parts = explode('-', $v->voucher_number);
                    $last = end($parts);
                    if (is_numeric($last) && (int)$last > $maxNum) {
                        $maxNum = (int)$last;
                    }
                }
                $finalVoucherNumber = $prefix . '-' . $currentYear . '-' . str_pad((string)($maxNum + 1), 5, '0', STR_PAD_LEFT);
            }

            // Create Voucher
            $voucher = Voucher::create([
                'system_id' => $systemId,
                'voucher_number' => $finalVoucherNumber,
                'type' => $type,
                'date' => $request->date,
                'narration' => $request->narration,
                'created_by' => $user->id,
                'status' => 'Posted',
                'reference_no' => $request->reference_no ?? null,
            ]);

            // 1. Debit Line
            $debitLine = VoucherLine::create([
                'voucher_id' => $voucher->id,
                'account_id' => $request->debit_account_id,
                'debit' => $debitVal,
                'credit' => 0.00,
                'line_narration' => 'Debit Account',
            ]);

            LedgerEntry::create([
                'system_id' => $systemId,
                'account_id' => $request->debit_account_id,
                'voucher_id' => $voucher->id,
                'voucher_line_id' => $debitLine->id,
                'date' => $request->date,
                'debit' => $debitVal,
                'credit' => 0.00,
                'running_balance' => 0.00,
            ]);

            // 2. Credit Line
            $creditLine = VoucherLine::create([
                'voucher_id' => $voucher->id,
                'account_id' => $request->credit_account_id,
                'debit' => 0.00,
                'credit' => $creditVal,
                'line_narration' => 'Credit Account',
            ]);

            LedgerEntry::create([
                'system_id' => $systemId,
                'account_id' => $request->credit_account_id,
                'voucher_id' => $voucher->id,
                'voucher_line_id' => $creditLine->id,
                'date' => $request->date,
                'debit' => 0.00,
                'credit' => $creditVal,
                'running_balance' => 0.00,
            ]);

            // 3. Taxes
            if ($cgst > 0 || $sgst > 0) {
                $taxCodePrefix = ($type === 'Sales') ? 'TAX-CGST-OUT' : 'TAX-CGST-IN';
                $taxNamePrefix = ($type === 'Sales') ? 'Output' : 'Input';
                
                $cgstAccount = Account::firstOrCreate(
                    ['system_id' => $systemId, 'code' => $taxCodePrefix],
                    ['name' => $taxNamePrefix . ' CGST Account', 'type' => ($type === 'Sales') ? 'Liability' : 'Asset', 'is_active' => true]
                );
                
                $sgstAccount = Account::firstOrCreate(
                    ['system_id' => $systemId, 'code' => str_replace('CGST', 'SGST', $taxCodePrefix)],
                    ['name' => $taxNamePrefix . ' SGST Account', 'type' => ($type === 'Sales') ? 'Liability' : 'Asset', 'is_active' => true]
                );

                $cgstDeb = ($type === 'Sales') ? 0.00 : $cgst;
                $cgstCred = ($type === 'Sales') ? $cgst : 0.00;
                $sgstDeb = ($type === 'Sales') ? 0.00 : $sgst;
                $sgstCred = ($type === 'Sales') ? $sgst : 0.00;

                $cgstLine = VoucherLine::create([
                    'voucher_id' => $voucher->id,
                    'account_id' => $cgstAccount->id,
                    'debit' => $cgstDeb,
                    'credit' => $cgstCred,
                    'line_narration' => $taxNamePrefix . ' CGST 2.5%',
                ]);

                LedgerEntry::create([
                    'system_id' => $systemId,
                    'account_id' => $cgstAccount->id,
                    'voucher_id' => $voucher->id,
                    'voucher_line_id' => $cgstLine->id,
                    'date' => $request->date,
                    'debit' => $cgstDeb,
                    'credit' => $cgstCred,
                    'running_balance' => 0.00,
                ]);

                $sgstLine = VoucherLine::create([
                    'voucher_id' => $voucher->id,
                    'account_id' => $sgstAccount->id,
                    'debit' => $sgstDeb,
                    'credit' => $sgstCred,
                    'line_narration' => $taxNamePrefix . ' SGST 2.5%',
                ]);

                LedgerEntry::create([
                    'system_id' => $systemId,
                    'account_id' => $sgstAccount->id,
                    'voucher_id' => $voucher->id,
                    'voucher_line_id' => $sgstLine->id,
                    'date' => $request->date,
                    'debit' => $sgstDeb,
                    'credit' => $sgstCred,
                    'running_balance' => 0.00,
                ]);
            }
        });

        return redirect()->route('vouchers.ledger.index')->with('status', ($request->transaction_type === 'sales' ? 'Sales Invoice' : 'Purchase Voucher') . ' posted successfully.');
    }

    public function ledgerIndex(Request $request)
    {
        $user = Auth::user();
        $systemId = $user->system_id;
        $this->ensureDefaultAccounts($systemId);

        $accounts = Account::where('system_id', $systemId)->where('is_active', true)->get();
        $selectedAccount = $request->query('account_id');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $selectedVoucherType = $request->query('voucher_type');
        $voucherId = $request->query('voucher_id');

        $prefix = DB::getTablePrefix();
        $ledgerTable = (new LedgerEntry)->getTable();
        $accountTable = (new Account)->getTable();

        $query = LedgerEntry::with(['voucher', 'account', 'voucherLine'])->where("{$ledgerTable}.system_id", $systemId);

        if ($voucherId) {
            $query->where("{$ledgerTable}.voucher_id", $voucherId);
        }
        if ($selectedAccount) {
            $query->where("{$ledgerTable}.account_id", $selectedAccount);
        }
        if ($startDate) {
            $query->where("{$ledgerTable}.date", '>=', $startDate);
        }
        if ($endDate) {
            $query->where("{$ledgerTable}.date", '<=', $endDate);
        }
        if ($selectedVoucherType) {
            $query->whereHas('voucher', function($q) use ($selectedVoucherType) {
                $q->where('type', $selectedVoucherType);
            });
        }

        $totalQuery = clone $query;
        $grandTotalDebit = (float)$totalQuery->sum("{$ledgerTable}.debit");
        $grandTotalCredit = (float)$totalQuery->sum("{$ledgerTable}.credit");

        $entries = $query->orderBy("{$ledgerTable}.date", 'asc')->orderBy("{$ledgerTable}.id", 'asc')->paginate(50)->withQueryString();

        $balance = 0.00;
        if ($entries->currentPage() > 1) {
            $firstEntry = $entries->first();
            if ($firstEntry) {
                $priorQuery = clone $totalQuery;
                $priorQuery->where(function($q) use ($firstEntry, $ledgerTable) {
                    $q->where("{$ledgerTable}.date", '<', $firstEntry->date)
                      ->orWhere(function($sub) use ($firstEntry, $ledgerTable) {
                          $sub->where("{$ledgerTable}.date", '=', $firstEntry->date)
                              ->where("{$ledgerTable}.id", '<', $firstEntry->id);
                      });
                });

                $priorSums = $priorQuery
                    ->leftJoin($accountTable, "{$ledgerTable}.account_id", '=', "{$accountTable}.id")
                    ->select("{$accountTable}.type", DB::raw("SUM({$prefix}{$ledgerTable}.debit) as total_debit"), DB::raw("SUM({$prefix}{$ledgerTable}.credit) as total_credit"))
                    ->groupBy("{$accountTable}.type")
                    ->get();

                foreach ($priorSums as $sum) {
                    $type = strtolower($sum->type ?? 'asset');
                    if (in_array($type, ['asset', 'expense'])) {
                        $balance += (float)$sum->total_debit - (float)$sum->total_credit;
                    } else {
                        $balance += (float)$sum->total_credit - (float)$sum->total_debit;
                    }
                }
            }
        }

        foreach ($entries as $entry) {
            $type = strtolower($entry->account->type ?? 'asset');
            if (in_array($type, ['asset', 'expense'])) {
                $balance += (float)$entry->debit - (float)$entry->credit;
            } else {
                $balance += (float)$entry->credit - (float)$entry->debit;
            }
            $entry->running_balance = $balance;
        }

        // Fetch real data: latest voucher numbers for the Workflow Guide table
        $latestReceipt = Voucher::where('system_id', $systemId)->where('type', 'Receipt')->latest('id')->value('voucher_number') ?? 'RV-XXXX-XXXX';
        $latestPurchase = Voucher::where('system_id', $systemId)->where('type', 'Purchase')->latest('id')->value('voucher_number') ?? 'PV-XXXX-XXXX';
        $latestPayment = Voucher::where('system_id', $systemId)->where('type', 'Payment')->latest('id')->value('voucher_number') ?? 'PV-XXXX-XXXX';
        $latestJournal = Voucher::where('system_id', $systemId)->where('type', 'Journal')->latest('id')->value('voucher_number') ?? 'JV-XXXX-XXXX';
        
        // Calculate category totals (Total Debit for each voucher type)
        $categoryTotalsQuery = DB::table('voucher_lines')
            ->join('vouchers', 'voucher_lines.voucher_id', '=', 'vouchers.id')
            ->where('vouchers.system_id', $systemId)
            ->where('vouchers.status', '!=', 'pending')
            ->groupBy('vouchers.type')
            ->select('vouchers.type', DB::raw('SUM(debit) as total'))
            ->get();
            
        $categoryTotals = [];
        foreach ($categoryTotalsQuery as $row) {
            $categoryTotals[$row->type] = $row->total;
        }

        return view('vouchers.ledger_directory', compact(
            'accounts', 'entries', 'selectedAccount', 'startDate', 'endDate', 'selectedVoucherType', 'categoryTotals',
            'latestReceipt', 'latestPurchase', 'latestPayment', 'latestJournal', 'grandTotalDebit', 'grandTotalCredit'
        ));
    }

    protected function ensureDefaultAccounts($systemId)
    {
        $defaults = [
            [
                'code' => 'BANK-KAR-213',
                'name' => 'Karnataka Bank 213 Account',
                'type' => 'Asset',
            ],
            [
                'code' => 'CASH-HAND',
                'name' => 'Cash-in-Hand',
                'type' => 'Asset',
            ],
            [
                'code' => 'EXP-ADV',
                'name' => 'Advertisement Expense Payable',
                'type' => 'Expense',
            ],
            [
                'code' => 'EXP-SITE',
                'name' => 'Site Expenses',
                'type' => 'Expense',
            ],
            [
                'code' => 'EXP-SAL',
                'name' => 'Salary Payable',
                'type' => 'Expense',
            ],
            [
                'code' => 'INC-SALES',
                'name' => 'Flat Sales Revenue',
                'type' => 'Income',
            ],
        ];

        foreach ($defaults as $item) {
            Account::firstOrCreate(
                ['system_id' => $systemId, 'code' => $item['code']],
                ['name' => $item['name'], 'type' => $item['type'], 'is_active' => true]
            );
        }

        // Seed corporate banks if empty
        if (\App\Models\Bank::count() === 0) {
            \App\Models\Bank::create(['bank_name' => 'Federal', 'ifsc_code' => 'FB53767668676', 'status' => 'active']);
            \App\Models\Bank::create(['bank_name' => 'ICICI Bank', 'ifsc_code' => 'ICICI2333444', 'status' => 'active']);
            \App\Models\Bank::create(['bank_name' => 'SBI', 'ifsc_code' => 'SBIN0001234', 'status' => 'active']);
        }

        // Synchronize active corporate banks as asset ledger accounts
        $corporateBanks = \App\Models\Bank::where('status', 'active')->get();
        foreach ($corporateBanks as $cb) {
            $code = 'BANK-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $cb->bank_name), 0, 8)) . '-' . $cb->id;
            Account::firstOrCreate(
                ['system_id' => $systemId, 'code' => $code],
                ['name' => $cb->bank_name . ' Account', 'type' => 'Asset', 'is_active' => true]
            );
        }

        // Auto-post and backfill any vouchers stuck in 'pending' status or missing ledger entries
        $unpostedVouchers = Voucher::where('system_id', $systemId)
            ->with('lines')
            ->get();

        foreach ($unpostedVouchers as $v) {
            if ($v->status === 'pending') {
                $v->update(['status' => 'Posted']);
            }
            foreach ($v->lines as $line) {
                $entryExists = LedgerEntry::where('voucher_id', $v->id)
                    ->where('voucher_line_id', $line->id)
                    ->exists();

                if (!$entryExists) {
                    LedgerEntry::create([
                        'system_id' => $systemId,
                        'account_id' => $line->account_id,
                        'voucher_id' => $v->id,
                        'voucher_line_id' => $line->id,
                        'date' => $v->date,
                        'debit' => $line->debit,
                        'credit' => $line->credit,
                        'running_balance' => 0.00,
                    ]);
                }
            }
        }
    }

    // ─── CASH BOOK ────────────────────────────────────────────────────────────
    public function cashBook(Request $request)
    {
        $user      = Auth::user();
        $systemId  = $user->system_id;
        $this->ensureDefaultAccounts($systemId);

        // Resolve the Cash-in-Hand account
        $cashAccount = Account::where('system_id', $systemId)
            ->where('code', 'CASH-HAND')
            ->first();

        $startDate = $request->query('start_date');
        $endDate   = $request->query('end_date');

        // Calculate dynamic opening balance for entries before start_date
        $openingBalance = 0.00;
        if ($startDate && $cashAccount) {
            $prevDebit = (float)LedgerEntry::where('system_id', $systemId)
                ->where('account_id', $cashAccount->id)
                ->where('date', '<', $startDate)
                ->sum('debit');

            $prevCredit = (float)LedgerEntry::where('system_id', $systemId)
                ->where('account_id', $cashAccount->id)
                ->where('date', '<', $startDate)
                ->sum('credit');

            $openingBalance = $prevDebit - $prevCredit;
        }

        $query = LedgerEntry::with(['voucher', 'account', 'voucherLine'])
            ->where('system_id', $systemId)
            ->when($cashAccount, fn($q) => $q->where('account_id', $cashAccount->id))
            ->when($startDate,  fn($q) => $q->where('date', '>=', $startDate))
            ->when($endDate,    fn($q) => $q->where('date', '<=', $endDate));

        $entries = $query->orderBy('date', 'asc')->orderBy('id', 'asc')->get();

        $balance = $openingBalance;
        $totalDebit  = 0.00;
        $totalCredit = 0.00;
        foreach ($entries as $entry) {
            $totalDebit  += (float)$entry->debit;
            $totalCredit += (float)$entry->credit;
            $balance     += (float)$entry->debit - (float)$entry->credit;
            $entry->running_balance = $balance;
        }

        return view('vouchers.cash_book', compact(
            'entries', 'cashAccount', 'startDate', 'endDate',
            'totalDebit', 'totalCredit', 'balance', 'openingBalance'
        ));
    }

    // ─── BANK BOOK ────────────────────────────────────────────────────────────
    public function bankBook(Request $request)
    {
        $user     = Auth::user();
        $systemId = $user->system_id;
        $this->ensureDefaultAccounts($systemId);

        // All bank-type asset accounts (code starts with BANK-)
        $bankAccounts = Account::where('system_id', $systemId)
            ->where('is_active', true)
            ->where('type', 'Asset')
            ->where('code', 'like', 'BANK-%')
            ->get();

        $selectedBankId = $request->query('bank_account_id', optional($bankAccounts->first())->id);
        $selectedBank   = $bankAccounts->firstWhere('id', $selectedBankId);
        $startDate      = $request->query('start_date');
        $endDate        = $request->query('end_date');

        // Calculate dynamic opening balance for entries before start_date
        $openingBalance = 0.00;
        if ($startDate && $selectedBankId) {
            $prevDebit = (float)LedgerEntry::where('system_id', $systemId)
                ->where('account_id', $selectedBankId)
                ->where('date', '<', $startDate)
                ->sum('debit');

            $prevCredit = (float)LedgerEntry::where('system_id', $systemId)
                ->where('account_id', $selectedBankId)
                ->where('date', '<', $startDate)
                ->sum('credit');

            $openingBalance = $prevDebit - $prevCredit;
        }

        $query = LedgerEntry::with(['voucher', 'account', 'voucherLine.account'])
            ->where('system_id', $systemId)
            ->when($selectedBankId, fn($q) => $q->where('account_id', $selectedBankId))
            ->when($startDate,      fn($q) => $q->where('date', '>=', $startDate))
            ->when($endDate,        fn($q) => $q->where('date', '<=', $endDate));

        $entries = $query->orderBy('date', 'asc')->orderBy('id', 'asc')->get();

        $balance     = $openingBalance;
        $totalDebit  = 0.00;
        $totalCredit = 0.00;
        foreach ($entries as $entry) {
            $totalDebit  += (float)$entry->debit;
            $totalCredit += (float)$entry->credit;
            $balance     += (float)$entry->debit - (float)$entry->credit;
            $entry->running_balance = $balance;

            // Attach all sibling lines from the same voucher for expandable breakdown
            $entry->siblingLines = $entry->voucher
                ? $entry->voucher->lines()->with('account')->get()
                : collect();
        }

        return view('vouchers.bank_book', compact(
            'entries', 'bankAccounts', 'selectedBank', 'selectedBankId',
            'startDate', 'endDate', 'totalDebit', 'totalCredit', 'balance', 'openingBalance'
        ));
    }

    // ─── ENTITY SUB-LEDGER ────────────────────────────────────────────────────
    public function entityLedger(Request $request)
    {
        $user     = Auth::user();
        $systemId = $user->system_id;
        $this->ensureDefaultAccounts($systemId);

        $accounts       = Account::where('system_id', $systemId)->where('is_active', true)->get();
        $selectedId     = $request->query('account_id');
        $selectedAccount = $selectedId ? $accounts->firstWhere('id', $selectedId) : null;
        $startDate      = $request->query('start_date');
        $endDate        = $request->query('end_date');

        $entries = collect();
        $openingBalance = 0.00;
        $balance = 0.00;
        $totalDebit  = 0.00;
        $totalCredit = 0.00;

        if ($selectedId) {
            // Calculate dynamic opening balance for entries before start_date
            if ($startDate && $selectedAccount) {
                $prevDebit = (float)LedgerEntry::where('system_id', $systemId)
                    ->where('account_id', $selectedId)
                    ->where('date', '<', $startDate)
                    ->sum('debit');

                $prevCredit = (float)LedgerEntry::where('system_id', $systemId)
                    ->where('account_id', $selectedId)
                    ->where('date', '<', $startDate)
                    ->sum('credit');

                $type = strtolower($selectedAccount->type ?? 'asset');
                if (in_array($type, ['asset', 'expense'])) {
                    $openingBalance = $prevDebit - $prevCredit;
                } else {
                    $openingBalance = $prevCredit - $prevDebit;
                }
            }

            $query = LedgerEntry::with(['voucher', 'account', 'voucherLine'])
                ->where('system_id', $systemId)
                ->where('account_id', $selectedId)
                ->when($startDate, fn($q) => $q->where('date', '>=', $startDate))
                ->when($endDate,   fn($q) => $q->where('date', '<=', $endDate));

            $entries = $query->orderBy('date', 'asc')->orderBy('id', 'asc')->get();

            $balance = $openingBalance;
            foreach ($entries as $entry) {
                $totalDebit  += (float)$entry->debit;
                $totalCredit += (float)$entry->credit;
                $type = strtolower($entry->account->type ?? 'asset');
                if (in_array($type, ['asset', 'expense'])) {
                    $balance += (float)$entry->debit - (float)$entry->credit;
                } else {
                    $balance += (float)$entry->credit - (float)$entry->debit;
                }
                $entry->running_balance = $balance;
            }
        }

        return view('vouchers.entity_ledger', compact(
            'accounts', 'selectedAccount', 'selectedId',
            'entries', 'startDate', 'endDate',
            'totalDebit', 'totalCredit', 'balance', 'openingBalance'
        ));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // STEP 5.5 + 5.6 — Treasury Payment & Payment Voucher Generation
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Show the Treasury Disbursement form.
     */
    public function treasuryPaymentIndex(): \Illuminate\View\View
    {
        $companyBankAccounts = CompanyBankAccount::where('status', 'active')
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        $payees = Payee::orderBy('name')->get(['id', 'name', 'type']);

        $paymentModes = class_exists(PaymentMode::class)
            ? PaymentMode::where('status', 'active')->orderBy('name')->get(['id', 'name', 'code'])
            : collect([]);

        $purposes = [
            'supplier_payment' => '🏗️ Supplier Payment',
            'customer_refund'  => '🔄 Customer Refund',
            'site_expense'     => '🧱 Site Expense',
            'other'            => '📋 Other',
        ];

        return view('vouchers.treasury-payment', compact(
            'companyBankAccounts', 'payees', 'paymentModes', 'purposes'
        ));
    }

    /**
     * Step 5.5: Process outward treasury payment.
     * Step 5.6: Generate official Payment Voucher for the payee.
     */
    public function treasuryPayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_bank_account_id' => ['required', 'exists:company_bank_accounts,id'],
            'payee_id'                => ['nullable', 'exists:payees,id'],
            'payee_name'              => ['nullable', 'string', 'max:255'],
            'amount'                  => ['required', 'numeric', 'min:0.01'],
            'payment_date'            => ['required', 'date'],
            'payment_mode'            => ['required', 'string'],
            'reference_no'            => ['nullable', 'string', 'max:100'],
            'purpose'                 => ['required', 'in:supplier_payment,customer_refund,site_expense,other'],
            'narration'               => ['nullable', 'string', 'max:500'],
        ]);

        $service = app(ChequeRealizationService::class);

        try {
            $voucher = $service->recordPayment(array_merge($validated, [
                'created_by' => auth()->id(),
                'system_id'  => auth()->user()->system_id ?? 1,
            ]));

            $bankName = CompanyBankAccount::find($validated['company_bank_account_id'])?->bank_name ?? 'Bank';
            $amount   = number_format((float) $validated['amount'], 2);

            return redirect()->route('vouchers.payment-voucher-print', $voucher->id)
                ->with('success', "✅ Payment Voucher {$voucher->voucher_number} generated! ₹{$amount} debited from {$bankName}.");
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Step 5.6: Display printable Payment Voucher.
     */
    public function printPaymentVoucher(int $id): \Illuminate\View\View
    {
        $type = request('type');
        $voucher = null;
        $raBillPayment = null;
        $siteExpensePayment = null;
        $billReference = null;
        $payeeName = null;
        $projectName = null;
        $projectLocation = null;
        $categoryName = null;
        $bankName = null;
        $bankAccountNo = null;
        $paymentMode = null;

        // 1. Explicit Journal Voucher requested (e.g. from Contractor Ledger Claim Voucher)
        if (($type === 'jv' || $type === 'journal_voucher') && class_exists(\App\Models\JournalVoucher::class)) {
            $jv = \App\Models\JournalVoucher::with('entries.account')->find($id);
            if ($jv) {
                $bill = null;
                if ($jv->reference_id && class_exists(\App\Models\RaBill::class)) {
                    $bill = \App\Models\RaBill::with(['contractor', 'project'])->find($jv->reference_id);
                }
                $billReference = $bill ? '#' . $bill->ra_bill_number : $jv->voucher_no;
                $payeeName = $bill?->contractor_name ?: ($bill?->contractor?->name ?? 'Contractor');
                $projectName = $bill?->project?->name;
                $projectLocation = $bill?->project?->location ?: ($bill?->project?->city ?? null);
                $categoryName = 'Contractor RA Bill Verification & Claim';
                $paymentMode = 'Liability Journal Accrual';
                $amount = (float)($jv->total_debit ?: ($bill?->net_approved_amount ?: $bill?->gross_amount));

                $voucher = new Voucher([
                    'voucher_number' => $jv->voucher_no,
                    'voucher_date'   => $jv->voucher_date ? \Carbon\Carbon::parse($jv->voucher_date) : now(),
                    'narration'      => $jv->narration ?: "Verified RA Bill {$billReference} - {$payeeName}",
                ]);
                $voucher->id = $jv->id;
                $voucher->amount = $amount;
                $voucher->date = $voucher->voucher_date;
                $voucher->reference_no = $jv->voucher_no;

                $line = new \App\Models\VoucherLine();
                $line->debit = $amount;
                $line->credit = 0.00;
                $line->particulars = $categoryName;
                $voucher->setRelation('lines', collect([$line]));
            }
        }

        // 2. Explicit RA Bill requested
        if (!$voucher && ($type === 'ra_bill' || $type === 'claim') && class_exists(\App\Models\RaBill::class)) {
            $bill = \App\Models\RaBill::with(['contractor', 'project'])->find($id);
            if ($bill) {
                $billReference = '#' . $bill->ra_bill_number;
                $payeeName = $bill->contractor_name ?: ($bill->contractor?->name ?? 'Contractor');
                $projectName = $bill->project?->name;
                $projectLocation = $bill->project?->location ?: ($bill->project?->city ?? null);
                $categoryName = 'Contractor RA Bill Claim';
                $paymentMode = 'Progress Claim Inward';
                $amount = (float)($bill->net_approved_amount > 0 ? $bill->net_approved_amount : $bill->gross_amount);

                $voucher = new Voucher([
                    'voucher_number' => "RA-{$bill->ra_bill_number}",
                    'voucher_date'   => $bill->verified_date ?: ($bill->submit_date ?: now()),
                    'narration'      => "RA Bill Claim #{$bill->ra_bill_number} ({$payeeName})",
                ]);
                $voucher->id = $bill->id;
                $voucher->amount = $amount;
                $voucher->date = $voucher->voucher_date;
                $voucher->reference_no = "RA-{$bill->ra_bill_number}";

                $line = new \App\Models\VoucherLine();
                $line->debit = $amount;
                $line->credit = 0.00;
                $line->particulars = $categoryName;
                $voucher->setRelation('lines', collect([$line]));
            }
        }

        // 3. Explicit RA Payment requested
        if (!$voucher && $type === 'ra_payment' && class_exists(\App\Models\RaBillPayment::class)) {
            $raPayment = \App\Models\RaBillPayment::with(['raBill.contractor', 'raBill.project', 'companyBankAccount'])->find($id);
            if ($raPayment) {
                if ($raPayment->voucher_id) {
                    $voucher = Voucher::with(['lines.account', 'creator'])->find($raPayment->voucher_id);
                }
                if (!$voucher) {
                    $voucher = new Voucher([
                        'voucher_number' => $raPayment->reference_no ?: "PAY-{$raPayment->id}",
                        'voucher_date'   => $raPayment->payment_date ?: now(),
                        'amount'         => $raPayment->paid_amount,
                        'narration'      => "Payment Release for RA Bill #" . ($raPayment->raBill?->ra_bill_number ?? '') . " (" . ($raPayment->raBill?->contractor_name ?: ($raPayment->raBill?->contractor?->name ?? 'Contractor')) . ")",
                    ]);
                    $voucher->id = $raPayment->id;
                    $voucher->date = $voucher->voucher_date;
                    $voucher->reference_no = $raPayment->reference_no ?: "PAY-{$raPayment->id}";
                    $voucher->setRelation('lines', collect());
                }
                $raBillPayment = $raPayment;
            }
        }

        // 4. Standard Voucher lookup
        if (!$voucher) {
            $voucher = Voucher::with(['lines.account', 'creator'])->find($id);
        }

        // 5. Fallback 1: If not found by voucher_id, check if $id was passed as a RaBillPayment ID
        if (!$voucher && class_exists(\App\Models\RaBillPayment::class)) {
            $raPayment = \App\Models\RaBillPayment::with(['raBill.contractor', 'raBill.project', 'companyBankAccount'])->find($id);
            if (!$raPayment) {
                $raPayment = \App\Models\RaBillPayment::with(['raBill.contractor', 'raBill.project', 'companyBankAccount'])->where('voucher_id', $id)->first();
            }
            if ($raPayment) {
                if ($raPayment->voucher_id) {
                    $voucher = Voucher::with(['lines.account', 'creator'])->find($raPayment->voucher_id);
                }
                if (!$voucher) {
                    $voucher = new Voucher([
                        'voucher_number' => $raPayment->reference_no ?: "PAY-{$raPayment->id}",
                        'voucher_date'   => $raPayment->payment_date ?: now(),
                        'amount'         => $raPayment->paid_amount,
                        'narration'      => "Payment Release for RA Bill #" . ($raPayment->raBill?->ra_bill_number ?? '') . " (" . ($raPayment->raBill?->contractor_name ?: ($raPayment->raBill?->contractor?->name ?? 'Contractor')) . ")",
                    ]);
                    $voucher->id = $raPayment->id;
                    $voucher->date = $voucher->voucher_date;
                    $voucher->reference_no = $raPayment->reference_no ?: "PAY-{$raPayment->id}";
                    $voucher->setRelation('lines', collect());
                }
                $raBillPayment = $raPayment;
            }
        }

        // Fallback 2: Check if $id was passed as a SiteExpensePayment ID
        if (!$voucher && class_exists(\App\Models\SiteExpensePayment::class)) {
            $sitePayment = \App\Models\SiteExpensePayment::find($id);
            if ($sitePayment && $sitePayment->voucher_id) {
                $voucher = Voucher::with(['lines.account', 'creator'])->find($sitePayment->voucher_id);
            }
        }

        // Fallback 3: Check if $id is a JournalVoucher ID
        if (!$voucher && class_exists(\App\Models\JournalVoucher::class)) {
            $jv = \App\Models\JournalVoucher::with('entries.account')->find($id);
            if ($jv) {
                $bill = null;
                if ($jv->reference_id && class_exists(\App\Models\RaBill::class)) {
                    $bill = \App\Models\RaBill::with(['contractor', 'project'])->find($jv->reference_id);
                }
                $billReference = $bill ? '#' . $bill->ra_bill_number : $jv->voucher_no;
                $payeeName = $bill?->contractor_name ?: ($bill?->contractor?->name ?? null);
                $projectName = $bill?->project?->name;
                $projectLocation = $bill?->project?->location ?: ($bill?->project?->city ?? null);
                $categoryName = 'Contractor RA Bill Verification';
                $paymentMode = 'Liability Journal Accrual';
                $amount = (float)($jv->total_debit ?: ($bill?->net_approved_amount ?: $bill?->gross_amount));

                $voucher = new Voucher([
                    'voucher_number' => $jv->voucher_no,
                    'voucher_date'   => $jv->voucher_date ? \Carbon\Carbon::parse($jv->voucher_date) : now(),
                    'narration'      => $jv->narration ?: "Verified RA Bill {$billReference}",
                ]);
                $voucher->id = $jv->id;
                $voucher->amount = $amount;
                $voucher->date = $voucher->voucher_date;
                $voucher->reference_no = $jv->voucher_no;

                $line = new \App\Models\VoucherLine();
                $line->debit = $amount;
                $line->credit = 0.00;
                $line->particulars = $categoryName;
                $voucher->setRelation('lines', collect([$line]));
            }
        }

        // Fallback 4: Check if $id is an RaBill ID
        if (!$voucher && class_exists(\App\Models\RaBill::class)) {
            $bill = \App\Models\RaBill::with(['contractor', 'project'])->find($id);
            if ($bill) {
                $billReference = '#' . $bill->ra_bill_number;
                $payeeName = $bill->contractor_name ?: ($bill->contractor?->name ?? null);
                $projectName = $bill->project?->name;
                $projectLocation = $bill->project?->location ?: ($bill->project?->city ?? null);
                $categoryName = 'Contractor RA Bill Claim';
                $paymentMode = 'Progress Claim Inward';
                $amount = (float)($bill->net_approved_amount > 0 ? $bill->net_approved_amount : $bill->gross_amount);

                $voucher = new Voucher([
                    'voucher_number' => "RA-{$bill->ra_bill_number}",
                    'voucher_date'   => $bill->verified_date ?: ($bill->submit_date ?: now()),
                    'narration'      => "RA Bill Claim #{$bill->ra_bill_number} (" . ($bill->contractor_name ?: ($bill->contractor?->name ?? 'Contractor')) . ")",
                ]);
                $voucher->id = $bill->id;
                $voucher->amount = $amount;
                $voucher->date = $voucher->voucher_date;
                $voucher->reference_no = "RA-{$bill->ra_bill_number}";

                $line = new \App\Models\VoucherLine();
                $line->debit = $amount;
                $line->credit = 0.00;
                $line->particulars = $categoryName;
                $voucher->setRelation('lines', collect([$line]));
            }
        }

        if (!$voucher) {
            abort(404, "Payment Voucher #{$id} was not found in the system.");
        }

        if (!$raBillPayment && class_exists(\App\Models\RaBillPayment::class)) {
            $raBillPayment = \App\Models\RaBillPayment::with(['raBill.contractor', 'raBill.project', 'companyBankAccount'])->where('voucher_id', $voucher->id)->first();
        }

        $siteExpensePayment = (!$raBillPayment && class_exists(\App\Models\SiteExpensePayment::class))
            ? \App\Models\SiteExpensePayment::with(['siteExpense.vendor', 'siteExpense.project', 'companyBankAccount'])->where('voucher_id', $voucher->id)->first()
            : null;

        $commissionEntry = (!$raBillPayment && !$siteExpensePayment && class_exists(\App\Models\CommissionEntry::class))
            ? \App\Models\CommissionEntry::with('agent')->where('voucher_id', $voucher->id)->first()
            : null;

        if (!$payeeName) {
            if ($raBillPayment) {
                $payeeName = $raBillPayment->raBill?->contractor_name ?: ($raBillPayment->raBill?->contractor?->name ?? null);
            } elseif ($siteExpensePayment) {
                $expense = $siteExpensePayment->siteExpense;
                $payeeName = $expense?->payee_display_name ?: ($expense?->casual_payee_name ?: ($expense?->expense_category_name ?? null));
            } elseif ($commissionEntry) {
                $payeeName = $commissionEntry->agent?->name ?? 'Agent Commission';
            }
        }

        if (!$paymentMode) {
            if ($raBillPayment) {
                $paymentMode = $raBillPayment->payment_mode ? ucwords(str_replace('_', ' ', $raBillPayment->payment_mode)) : null;
            } elseif ($siteExpensePayment) {
                $paymentMode = $siteExpensePayment->payment_mode ? ucwords(str_replace('_', ' ', $siteExpensePayment->payment_mode)) : null;
            } elseif ($commissionEntry) {
                $paymentMode = 'Bank Transfer';
            }
        }

        if (!$billReference) {
            if ($raBillPayment) {
                $billReference = $raBillPayment->raBill ? '#' . $raBillPayment->raBill->ra_bill_number : null;
            } elseif ($siteExpensePayment) {
                $expense = $siteExpensePayment->siteExpense;
                $billReference = $expense ? '#' . $expense->voucher_number : null;
            }
        }

        // If payeeName is still not found, try extracting from narration e.g. "for #RA-000001 (Luxstruct Builders PVT LTD)"
        if (!$payeeName && $voucher->narration) {
            if (preg_match('/\(([^)]+)\)/', $voucher->narration, $matches)) {
                $payeeName = trim($matches[1]);
            }
        }

        // Fallback to the debit account name (which represents the vendor / payee / expense head)
        if (!$payeeName) {
            $debitLine = $voucher->lines->firstWhere('debit', '>', 0);
            $payeeName = $debitLine?->account?->name ?? 'Beneficiary / Payee';
        }

        $bankName = $raBillPayment?->companyBankAccount?->bank_name
            ?: ($siteExpensePayment?->companyBankAccount?->bank_name
                ?: ($siteExpensePayment?->loan?->lender_name ?? $bankName));

        $bankAccountNo = $raBillPayment?->companyBankAccount?->account_number
            ?: ($siteExpensePayment?->companyBankAccount?->account_number
                ?: ($siteExpensePayment?->loan?->account_number ?? $bankAccountNo));

        if (!$projectName) {
            $project = $raBillPayment?->raBill?->project
                ?: ($siteExpensePayment?->siteExpense?->project ?? null);
            $projectName = $project?->name;
            $projectLocation = $project?->location ?: ($project?->city ?? null);
        }

        if (!$categoryName) {
            $categoryName = $siteExpensePayment?->siteExpense?->expense_category_name
                ?: ($raBillPayment ? 'Contractor RA Bill Progress Settlement' : null);
        }

        return view('vouchers.payment-voucher-print', compact(
            'voucher',
            'raBillPayment',
            'siteExpensePayment',
            'payeeName',
            'paymentMode',
            'billReference',
            'bankName',
            'bankAccountNo',
            'projectName',
            'projectLocation',
            'categoryName'
        ));
    }
}

