<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\CompanyBankAccount;
use App\Models\JournalEntry;
use App\Models\JournalVoucher;
use App\Models\OfficeAdminExpense;
use App\Models\OfficeExpenseCategory;
use App\Models\OfficeLocation;
use App\Models\Project;
use App\Models\VoucherType;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OfficeAdminExpenseController extends Controller
{
    private function resolveSystemId(): int
    {
        $user = Auth::user();
        return (int) ($user?->system_id ?: 1);
    }

    private function scopeBySystem($query)
    {
        $user = Auth::user();
        if ($user && !$user->hasMultiSystemAccess() && $user->system_id) {
            $query->where('system_id', $user->system_id);
        }
        return $query;
    }

    private function buildFilteredQuery(Request $request)
    {
        $statusFilter = $request->query('status', 'all');
        $yearFilter = $request->query('year', 'all');
        $locationFilter = $request->query('location', 'all');
        $projectFilter = $request->query('project_id', 'all');

        $query = $this->scopeBySystem(OfficeAdminExpense::with(['project', 'category.chartOfAccount', 'companyBankAccount', 'journalVoucher', 'paymentVoucher']));

        if ($projectFilter !== 'all' && $projectFilter !== '' && is_numeric($projectFilter)) {
            $query->where('project_id', (int) $projectFilter);
        }
        if ($statusFilter !== 'all' && in_array($statusFilter, ['Paid', 'Unpaid'], true)) {
            $query->where('payment_status', $statusFilter);
        }
        if ($yearFilter !== 'all' && is_numeric($yearFilter)) {
            $yr = (int) $yearFilter;
            $query->where(function ($q) use ($yr) {
                $q->where('rent_year', $yr)
                    ->orWhere(function ($sq) use ($yr) {
                        $sq->whereNull('rent_year')->whereYear('voucher_date', $yr);
                    });
            });
        }
        if ($locationFilter !== 'all' && $locationFilter !== '') {
            $query->where('office_location', $locationFilter);
        }

        return $query;
    }

    public function index(Request $request): View
    {
        $statusFilter = $request->query('status', 'all');
        $yearFilter = $request->query('year', 'all');
        $locationFilter = $request->query('location', 'all');

        $projects = Project::orderByDesc('is_active')->orderBy('name')->get();
        $defaultProjectId = Project::where('is_active', true)->value('id') ?? ($projects->first()?->id);

        $rents = $this->buildFilteredQuery($request)
            ->orderByDesc('voucher_date')
            ->orderByDesc('id')
            ->get();

        $totalGross = (float) $rents->sum('net_payable_amount');
        $totalPaid = (float) $rents->where('payment_status', 'Paid')->sum('net_payable_amount');
        $totalUnpaid = (float) $rents->where('payment_status', 'Unpaid')->sum('net_payable_amount');

        $bankAccounts = CompanyBankAccount::where('status', 'active')
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        $officeCategories = Schema::hasTable('office_expense_categories')
            ? OfficeExpenseCategory::with('chartOfAccount')->where('status', 'active')->orderBy('category_name')->get()
            : collect();

        $officeLocations = Schema::hasTable('office_locations')
            ? OfficeLocation::with('project')->where('status', 'active')->orderBy('location_name')->get()
            : collect();

        $locations = $officeLocations->pluck('location_name')
            ->merge(
                $this->scopeBySystem(OfficeAdminExpense::query())
                    ->distinct()
                    ->pluck('office_location')
            )
            ->filter()
            ->unique()
            ->values();

        $years = $this->scopeBySystem(OfficeAdminExpense::query())
            ->get(['rent_year', 'voucher_date'])
            ->map(fn($r) => (int) ($r->rent_year ?: ($r->voucher_date ? $r->voucher_date->format('Y') : 0)))
            ->filter(fn($y) => $y > 0)
            ->unique()
            ->sortDesc()
            ->values();

        $existingReferenceNos = $this->getExistingReferenceNos();

        return view('office-admin-expenses.index', compact(
            'rents',
            'projects',
            'defaultProjectId',
            'bankAccounts',
            'officeCategories',
            'officeLocations',
            'locations',
            'years',
            'statusFilter',
            'yearFilter',
            'locationFilter',
            'totalGross',
            'totalPaid',
            'totalUnpaid',
            'existingReferenceNos'
        ));
    }

    private function getExistingReferenceNos(): array
    {
        $refs = [];

        $oaeRefs = OfficeAdminExpense::whereNotNull('payment_reference')
            ->where('payment_reference', '!=', '')
            ->pluck('payment_reference');
        foreach ($oaeRefs as $r) {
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

        $raRefs = DB::table('ra_bill_payments')
            ->whereNotNull('reference_no')
            ->where('reference_no', '!=', '')
            ->pluck('reference_no');
        foreach ($raRefs as $r) {
            $t = trim((string) $r);
            if ($t !== '') {
                $norm = strtolower($t);
                $refs[$norm] = $norm;
            }
        }

        $sitePayRefs = DB::table('site_expense_payments')
            ->whereNotNull('reference_no')
            ->where('reference_no', '!=', '')
            ->pluck('reference_no');
        foreach ($sitePayRefs as $r) {
            $t = trim((string) $r);
            if ($t !== '') {
                $norm = strtolower($t);
                $refs[$norm] = $norm;
            }
        }

        $pcRefs = DB::table('partner_contributions')
            ->whereNotNull('reference_no')
            ->where('reference_no', '!=', '')
            ->pluck('reference_no');
        foreach ($pcRefs as $r) {
            $t = trim((string) $r);
            if ($t !== '') {
                $norm = strtolower($t);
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

    public function exportExcel(Request $request): StreamedResponse
    {
        $rents = $this->buildFilteredQuery($request)
            ->orderByDesc('voucher_date')
            ->orderByDesc('id')
            ->get();

        $fileName = 'office-admin-expenses-report-' . date('Y-m-d') . '.xls';

        return response()->streamDownload(function () use ($rents) {
            echo '<html><head><meta charset="UTF-8"><style>'
                . 'table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 12px; }'
                . 'th { background-color: #2a2415; color: #ffffff; font-weight: bold; padding: 8px; border: 1px solid #cbd5e1; text-align: left; }'
                . 'td { padding: 7px 8px; border: 1px solid #cbd5e1; }'
                . '.num { text-align: right; mso-number-format:"\#\,\#\#0\.00"; }'
                . '.tot { background-color: #f8fafc; font-weight: bold; }'
                . '</style></head><body>';
            echo '<table><thead><tr>'
                . '<th>#</th>'
                . '<th>Voucher Date</th>'
                . '<th>Voucher No</th>'
                . '<th>Project</th>'
                . '<th>Category</th>'
                . '<th>Office Location</th>'
                . '<th>Payee / Landlord</th>'
                . '<th>Expense Period</th>'
                . '<th>Expense Amount (INR)</th>'
                . '<th>Status</th>'
                . '<th>Company Bank</th>'
                . '<th>Payment Date</th>'
                . '<th>Reference No</th>'
                . '<th>Remarks</th>'
                . '</tr></thead><tbody>';

            $sumRent = 0.0;

            foreach ($rents as $idx => $r) {
                $amount = (float) ($r->net_payable_amount ?? $r->gross_rent_amount ?? 0);
                $sumRent += $amount;

                echo '<tr>'
                    . '<td>' . ($idx + 1) . '</td>'
                    . '<td>' . e($r->voucher_date ? $r->voucher_date->format('d/m/Y') : '') . '</td>'
                    . '<td>' . e($r->journalVoucher?->voucher_no ?? '') . '</td>'
                    . '<td>' . e($r->project?->name ?? '—') . '</td>'
                    . '<td>' . e($r->category?->category_name ?? '') . '</td>'
                    . '<td>' . e($r->office_location) . '</td>'
                    . '<td>' . e($r->landlord_name ?: '—') . '</td>'
                    . '<td>' . e($r->rent_period_label ?: '—') . '</td>'
                    . '<td class="num">' . number_format($amount, 2, '.', '') . '</td>'
                    . '<td>' . e($r->payment_status) . '</td>'
                    . '<td>' . e($r->companyBankAccount ? ($r->companyBankAccount->bank_name . ($r->companyBankAccount->account_number ? ' (' . $r->companyBankAccount->account_number . ')' : '')) : '') . '</td>'
                    . '<td>' . e($r->payment_date ? $r->payment_date->format('d/m/Y') : '') . '</td>'
                    . '<td>' . e($r->payment_reference ?? '') . '</td>'
                    . '<td>' . e($r->remarks ?? '') . '</td>'
                    . '</tr>';
            }

            echo '<tr class="tot">'
                . '<td colspan="8" style="text-align:right;">TOTAL</td>'
                . '<td class="num">' . number_format($sumRent, 2, '.', '') . '</td>'
                . '<td colspan="5"></td>'
                . '</tr>';
            echo '</tbody></table></body></html>';
        }, $fileName, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->input('office_expense_category_id') === '') {
            $request->merge(['office_expense_category_id' => null]);
        }
        if ($request->input('gst_rate') === '') {
            $request->merge(['gst_rate' => null]);
        }

        $category = $request->input('office_expense_category_id')
            ? OfficeExpenseCategory::with('chartOfAccount')->find((int) $request->input('office_expense_category_id'))
            : null;
        $isOfficeRent = $category && str_contains(strtolower((string) $category->category_name), 'office rent');

        $data = $request->validate([
            'office_expense_category_id' => 'required|exists:office_expense_categories,id',
            'office_location' => 'required|string|max:150',
            'landlord_name' => ($isOfficeRent ? 'required' : 'nullable') . '|string|max:150',
            'rent_month' => ($isOfficeRent ? 'required' : 'nullable') . '|integer|min:1|max:12',
            'rent_year' => ($isOfficeRent ? 'required' : 'nullable') . '|integer|min:2000|max:2100',
            'gross_rent_amount' => 'required|numeric|min:0.01',
            'gst_rate' => 'nullable|numeric|min:0|max:100',
            'payment_status' => 'required|in:Paid,Unpaid',
            'company_bank_account_id' => 'required_if:payment_status,Paid|nullable|exists:company_bank_accounts,id',
            'payment_reference' => 'nullable|string|max:100',
            'voucher_date' => 'required|date',
            'remarks' => 'nullable|string|max:255',
        ]);

        $gross = round((float) $data['gross_rent_amount'], 2);
        $gstRate = !$isOfficeRent ? round((float) ($data['gst_rate'] ?? 0), 2) : 0.00;
        $gstAmount = (!$isOfficeRent && $gstRate > 0) ? round($gross * ($gstRate / 100), 2) : 0.00;
        $tds = 0.00;
        $netPayable = round($gross + $gstAmount, 2);

        $month = $isOfficeRent && !empty($data['rent_month']) ? (int) $data['rent_month'] : null;
        $year = $isOfficeRent && !empty($data['rent_year']) ? (int) $data['rent_year'] : null;
        $periodLabel = ($month && $year) ? Carbon::createFromDate($year, $month, 1)->format('F Y') : null;
        $landlordName = $isOfficeRent && !empty($data['landlord_name']) ? trim((string) $data['landlord_name']) : null;
        $voucherDate = Carbon::parse($data['voucher_date'])->format('Y-m-d');
        $isPaid = $data['payment_status'] === 'Paid';
        $refNo = !empty($data['payment_reference']) ? trim((string) $data['payment_reference']) : null;
        if ($isPaid && $refNo !== null && $this->isDuplicateReferenceNo($refNo)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['payment_reference' => 'This reference number already exists.'])
                ->with('error', 'This reference number already exists.');
        }
        $expenseCoaCode = $category?->chartOfAccount?->account_code ?: '4003';
        $expenseCoaName = $category?->chartOfAccount?->account_name ?: 'Site Office & Administrative';
        $categoryLabel = $category?->category_name ?: 'Office & Admin Expense';

        try {
            DB::transaction(function () use ($data, $gross, $gstRate, $gstAmount, $tds, $netPayable, $month, $year, $periodLabel, $landlordName, $voucherDate, $isPaid, $refNo, $category, $expenseCoaCode, $expenseCoaName, $categoryLabel) {
                $bankAccount = null;
                if ($isPaid) {
                    $bankAccount = CompanyBankAccount::lockForUpdate()->findOrFail((int) $data['company_bank_account_id']);
                    if ((float) $bankAccount->current_balance < $netPayable) {
                        throw new \RuntimeException(
                            "Insufficient balance in {$bankAccount->bank_name}. Available: ₹" . number_format((float) $bankAccount->current_balance, 2)
                        );
                    }
                    $bankAccount->decrement('current_balance', $netPayable);
                }

                $this->ensureChartOfAccounts();

                $voucherType = VoucherType::firstOrCreate(
                    ['code' => 'OFFICE_RENT'],
                    [
                        'name' => 'Office & Admin Expense Entry',
                        'prefix' => 'JV-RENT',
                        'description' => 'Generated on office & admin expense booking and payment',
                        'is_active' => true,
                    ]
                );

                $officeLocRecord = Schema::hasTable('office_locations')
                    ? OfficeLocation::whereRaw('LOWER(TRIM(location_name)) = ?', [strtolower(trim((string) $data['office_location']))])->first()
                    : null;

                $expense = OfficeAdminExpense::create([
                    'system_id' => $this->resolveSystemId(),
                    'project_id' => $officeLocRecord?->project_id,
                    'office_expense_category_id' => $category?->id,
                    'office_location' => trim($data['office_location']),
                    'landlord_name' => $landlordName,
                    'rent_month' => $month,
                    'rent_year' => $year,
                    'rent_period_label' => $periodLabel,
                    'gross_rent_amount' => $gross,
                    'gst_rate' => $gstRate,
                    'gst_amount' => $gstAmount,
                    'tds_amount' => $tds,
                    'net_payable_amount' => $netPayable,
                    'payment_status' => $data['payment_status'],
                    'company_bank_account_id' => $bankAccount?->id,
                    'payment_reference' => $refNo,
                    'voucher_date' => $voucherDate,
                    'payment_date' => $isPaid ? $voucherDate : null,
                    'remarks' => $data['remarks'] ?? null,
                    'created_by' => Auth::id(),
                ]);

                $voucherNo = $this->generateUniqueVoucherNo('JV-OAE-' . date('Y', strtotime($voucherDate)) . '-' . str_pad((string) $expense->id, 4, '0', STR_PAD_LEFT));
                $bankLabel = $bankAccount
                    ? trim(($bankAccount->account_name ? $bankAccount->account_name . ' - ' : '') . $bankAccount->bank_name . ($bankAccount->account_number ? ' (A/C ' . $bankAccount->account_number . ')' : ''))
                    : null;

                $periodSuffix = $periodLabel ? " for {$periodLabel}" : '';
                $payeeSuffix = $landlordName ? " - Payee: {$landlordName}" : '';
                $gstSuffix = $gstAmount > 0 ? " (Incl. GST {$gstRate}% ₹" . number_format($gstAmount, 2) . ")" : '';

                $narration = "{$categoryLabel} ({$expense->office_location}){$periodSuffix}{$payeeSuffix}{$gstSuffix}"
                    . ($isPaid && $bankLabel ? " | Paid from {$bankLabel}" : ' | Booked as Unpaid Payable');

                $journalVoucher = JournalVoucher::create([
                    'voucher_no' => $voucherNo,
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date' => $voucherDate,
                    'reference_id' => $expense->id,
                    'narration' => $narration,
                    'is_active' => true,
                ]);

                // 1. Debit: Mapped Expense Category COA (or 4003 fallback)
                JournalEntry::create([
                    'voucher_id' => $journalVoucher->id,
                    'account_id' => $expenseCoaCode,
                    'entity_type' => 'OFFICE_ADMIN_EXPENSE',
                    'entity_id' => $expense->id,
                    'debit_amount' => $netPayable,
                    'credit_amount' => 0.00,
                    'line_narration' => "{$categoryLabel} ({$expenseCoaName}) - {$expense->office_location}{$periodSuffix}{$payeeSuffix}{$gstSuffix}",
                ]);

                // 2. Credit: 1001 - Bank Balances (if Paid) OR 2010 - Provisions & Outstanding Payables (if Unpaid)
                if ($netPayable > 0) {
                    $creditTargetLabel = $landlordName ?: $categoryLabel;
                    if ($isPaid && $bankAccount) {
                        JournalEntry::create([
                            'voucher_id' => $journalVoucher->id,
                            'account_id' => '1001',
                            'entity_type' => 'BANK',
                            'entity_id' => $bankAccount->id,
                            'debit_amount' => 0.00,
                            'credit_amount' => $netPayable,
                            'line_narration' => "Office & Admin Expense paid for {$creditTargetLabel} ({$expense->office_location}) from {$bankLabel}" . ($refNo ? " (Ref: {$refNo})" : ''),
                        ]);
                    } else {
                        JournalEntry::create([
                            'voucher_id' => $journalVoucher->id,
                            'account_id' => '2010',
                            'entity_type' => 'OFFICE_ADMIN_EXPENSE',
                            'entity_id' => $expense->id,
                            'debit_amount' => 0.00,
                            'credit_amount' => $netPayable,
                            'line_narration' => "Provisions & Outstanding Payables - {$creditTargetLabel} ({$expense->office_location}){$periodSuffix}",
                        ]);
                    }
                }

                $expense->update(['journal_voucher_id' => $journalVoucher->id]);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['company_bank_account_id' => $e->getMessage()])->withInput();
        }

        return redirect()->route('office-admin-expenses.index')->with('status', 'Office & admin expense entry recorded and accounting voucher posted.');
    }

    public function pay(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'company_bank_account_id' => 'required|exists:company_bank_accounts,id',
            'payment_date' => 'required|date',
            'payment_reference' => 'nullable|string|max:100',
            'remarks' => 'nullable|string|max:255',
        ]);

        $expense = $this->scopeBySystem(OfficeAdminExpense::query())->findOrFail($id);
        if ($expense->payment_status === 'Paid') {
            return back()->withErrors(['payment' => 'This office & admin expense entry is already paid.']);
        }

        $netPayable = (float) $expense->net_payable_amount;
        if ($netPayable <= 0) {
            return back()->withErrors(['payment' => 'Net payable amount must be greater than zero.']);
        }

        $payDate = Carbon::parse($data['payment_date'])->format('Y-m-d');
        $refNo = !empty($data['payment_reference']) ? trim((string) $data['payment_reference']) : null;
        if ($refNo !== null && $this->isDuplicateReferenceNo($refNo)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['payment_reference' => 'This reference number already exists.'])
                ->with('error', 'This reference number already exists.');
        }

        try {
            DB::transaction(function () use ($expense, $data, $netPayable, $payDate, $refNo) {
                $bankAccount = CompanyBankAccount::lockForUpdate()->findOrFail((int) $data['company_bank_account_id']);
                if ((float) $bankAccount->current_balance < $netPayable) {
                    throw new \RuntimeException(
                        "Insufficient balance in {$bankAccount->bank_name}. Available: ₹" . number_format((float) $bankAccount->current_balance, 2)
                    );
                }
                $bankAccount->decrement('current_balance', $netPayable);

                $this->ensureChartOfAccounts();

                $voucherType = VoucherType::firstOrCreate(
                    ['code' => 'OFFICE_RENT_PAYMENT'],
                    [
                        'name' => 'Office & Admin Expense Payment',
                        'prefix' => 'JV-RENTP',
                        'description' => 'Generated on settling unpaid office & admin expense payable',
                        'is_active' => true,
                    ]
                );

                $voucherNo = $this->generateUniqueVoucherNo('JV-OAEP-' . date('Y', strtotime($payDate)) . '-' . str_pad((string) $expense->id, 4, '0', STR_PAD_LEFT));
                $bankLabel = trim(($bankAccount->account_name ? $bankAccount->account_name . ' - ' : '') . $bankAccount->bank_name . ($bankAccount->account_number ? ' (A/C ' . $bankAccount->account_number . ')' : ''));

                $paymentVoucher = JournalVoucher::create([
                    'voucher_no' => $voucherNo,
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date' => $payDate,
                    'reference_id' => $expense->id,
                    'narration' => "Office & Admin Expense Payable settled for {$expense->office_location} ({$expense->rent_period_label}) to {$expense->landlord_name} via {$bankLabel}",
                    'is_active' => true,
                ]);

                // Debit: 2010 - Provisions & Outstanding Payables
                JournalEntry::create([
                    'voucher_id' => $paymentVoucher->id,
                    'account_id' => '2010',
                    'entity_type' => 'OFFICE_ADMIN_EXPENSE',
                    'entity_id' => $expense->id,
                    'debit_amount' => $netPayable,
                    'credit_amount' => 0.00,
                    'line_narration' => "Provisions & Outstanding Payables cleared for {$expense->landlord_name} ({$expense->office_location}) - {$expense->rent_period_label}",
                ]);

                // Credit: 1001 - Bank Balances
                JournalEntry::create([
                    'voucher_id' => $paymentVoucher->id,
                    'account_id' => '1001',
                    'entity_type' => 'BANK',
                    'entity_id' => $bankAccount->id,
                    'debit_amount' => 0.00,
                    'credit_amount' => $netPayable,
                    'line_narration' => "Office & Admin Expense paid to {$expense->landlord_name} ({$expense->office_location}) from {$bankLabel}" . ($refNo ? " (Ref: {$refNo})" : ''),
                ]);

                $expense->update([
                    'payment_status' => 'Paid',
                    'company_bank_account_id' => $bankAccount->id,
                    'payment_reference' => $refNo ?: $expense->payment_reference,
                    'payment_date' => $payDate,
                    'payment_voucher_id' => $paymentVoucher->id,
                    'remarks' => $data['remarks'] ?? $expense->remarks,
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['company_bank_account_id' => $e->getMessage()])->withInput();
        }

        return redirect()->route('office-admin-expenses.index')->with('status', 'Office & admin expense paid via bank account and accounting voucher posted.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $expense = $this->scopeBySystem(OfficeAdminExpense::query())->findOrFail($id);

        DB::transaction(function () use ($expense) {
            if ($expense->payment_status === 'Paid' && $expense->company_bank_account_id && (float) $expense->net_payable_amount > 0) {
                $bank = CompanyBankAccount::lockForUpdate()->find($expense->company_bank_account_id);
                $bank?->increment('current_balance', (float) $expense->net_payable_amount);
            }

            foreach (array_filter([$expense->journal_voucher_id, $expense->payment_voucher_id]) as $voucherId) {
                JournalEntry::where('voucher_id', $voucherId)->delete();
                JournalVoucher::where('id', $voucherId)->delete();
            }

            $expense->delete();
        });

        return redirect()->route('office-admin-expenses.index')->with('status', 'Office & admin expense entry deleted and linked accounting entries reversed.');
    }

    private function ensureChartOfAccounts(): void
    {
        $requiredAccounts = [
            '1001' => ['name' => 'Bank Balances', 'type' => 'ASSET'],
            '4106' => ['name' => 'Office & Admin Expenses', 'type' => 'EXPENSE'],
            '2010' => ['name' => 'Provisions & Outstanding Payables', 'type' => 'LIABILITY'],
        ];
        foreach ($requiredAccounts as $accCode => $accInfo) {
            ChartOfAccount::firstOrCreate(
                ['account_code' => $accCode],
                [
                    'account_name' => $accInfo['name'],
                    'account_type' => $accInfo['type'],
                    'is_active' => true,
                ]
            );
        }
    }

    private function generateUniqueVoucherNo(string $base): string
    {
        $voucherNo = $base;
        $suffix = 1;
        while (JournalVoucher::where('voucher_no', $voucherNo)->exists()) {
            $voucherNo = $base . '-' . $suffix;
            $suffix++;
        }
        return $voucherNo;
    }
}
