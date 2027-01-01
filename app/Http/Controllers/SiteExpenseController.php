<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SiteExpense;
use App\Models\Project;
use App\Models\Floor;
use App\Models\Payee;
use App\Models\ChartOfAccount;
use App\Models\CompanyBankAccount;
use App\Models\Loan;
use App\Models\Document;
use App\Models\Voucher;
use App\Models\VoucherLine;
use App\Models\Account;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\SiteExpensePayment;
use App\Models\PaymentMode;
use App\Models\Vendor;
use App\Models\JournalVoucher;
use App\Models\JournalEntry;
use App\Models\VoucherType;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

use App\Models\SiteExpenseCategory;
use App\Services\PdfExportService;
use Symfony\Component\HttpFoundation\Response;

class SiteExpenseController extends Controller
{
    /**
     * Get Expense Categories - Loaded dynamically only from Site Expense Category Master
     */
    protected function getExpenseCategories(): array
    {
        $categories = [];

        try {
            if (!Schema::hasTable('site_expense_categories')) {
                Schema::create('site_expense_categories', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->id();
                    $table->string('category_code', 50)->nullable();
                    $table->string('category_name', 255);
                    $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                    $table->text('description')->nullable();
                    $table->string('status', 20)->default('active');
                    $table->timestamps();
                });
            }

            // Fetch dynamic active categories from Site Expense Category master ordered by code
            $customCats = SiteExpenseCategory::where('status', 'active')
                ->orderByRaw('CASE WHEN category_code IS NULL OR category_code = "" THEN 1 ELSE 0 END, category_code ASC, id ASC')
                ->get();

            foreach ($customCats as $cc) {
                $code = !empty($cc->category_code) ? $cc->category_code : ('SEC-' . $cc->id);
                $categories[$code] = $cc->category_name;
            }
        } catch (\Exception $e) {
            // Silently fallback if table operations fail
        }

        return $categories;
    }

    /**
     * Generate Next Sequential Voucher Number (EXP-2026-XXXX)
     */
    protected function generateVoucherNumber(): string
    {
        $year = Carbon::now()->format('Y');
        $prefix = "EXP-{$year}-";

        $latest = SiteExpense::where('voucher_number', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->first();

        if ($latest) {
            $lastNum = (int) substr($latest->voucher_number, strlen($prefix));
            $nextNum = $lastNum + 1;
        } else {
            $nextNum = 1;
        }

        return $prefix . str_pad((string)$nextNum, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Display listing and dashboard of site expenses
     */
    public function index(Request $request): View
    {
        $siteExpenses = SiteExpense::with([
            'project', 'floor', 'payee', 'vendor', 'companyBankAccount', 'loan', 'creator',
            'payments' => fn($q) => $q->orderByDesc('id')
        ])
            ->orderByDesc('voucher_date')
            ->orderByDesc('id')
            ->get();

        $statusTab = $request->query('status', 'all');

        // Calculate Summary Dashboard Metrics
        $allQuery = SiteExpense::query();
        if ($request->filled('project_id')) {
            $allQuery->where('project_id', $request->project_id);
        }

        $tabCounts = [
            'all'      => (clone $allQuery)->count(),
            'draft'    => (clone $allQuery)->where('status', 'Draft')->count(),
            'pending'  => (clone $allQuery)->where('status', 'Pending')->count(),
            'approved' => (clone $allQuery)->where('status', 'Approved')->count(),
            'rejected' => (clone $allQuery)->where('status', 'Rejected')->count(),
            'posted'   => (clone $allQuery)->where('status', 'Approved')->count(),
        ];

        $totalCount            = (clone $allQuery)->count();
        $totalAmount           = (float) (clone $allQuery)->sum('net_amount');

        $approvedAmount        = (float) (clone $allQuery)->where('status', 'Approved')->sum('net_amount');
        $readyCount            = (clone $allQuery)->where('status', 'Approved')->where('balance_amount', '>', 0)->count();

        $pendingAmount         = (float) (clone $allQuery)->where('status', 'Pending')->sum('net_amount');

        $thisMonthExpenses     = (float) (clone $allQuery)->whereMonth('voucher_date', now()->month)->whereYear('voucher_date', now()->year)->sum('net_amount');

        $budgetTotal = 7800000;
        $budgetUtilizationPct = $totalAmount > 0 ? round(($totalAmount / $budgetTotal) * 100, 1) : 0;

        $unpostedAmount        = (float) (clone $allQuery)->where('status', 'Rejected')->sum('net_amount');
        $unpostedPct           = $totalAmount > 0 ? round(($unpostedAmount / $totalAmount) * 100, 1) : 0;

        $registeredPayeeAmount = (float) (clone $allQuery)->where('payee_type', 'registered')->sum('net_amount');
        $oneTimePayeeAmount    = (float) (clone $allQuery)->where('payee_type', 'one_time')->sum('net_amount');
        $bankSourceAmount      = (float) (clone $allQuery)->where('payment_source_type', 'bank')->sum('net_amount');
        $loanSourceAmount      = (float) (clone $allQuery)->where('payment_source_type', 'loan')->sum('net_amount');

        // Form dependencies
        $projects          = Project::orderBy('name')->get();
        $floors            = Floor::with('project')->orderBy('floor_number')->get();
        $payees            = Payee::orderBy('name')->get();
        $vendors           = Vendor::where('is_active', true)->orderBy('name')->get();
        $bankAccounts      = CompanyBankAccount::orderBy('bank_name')->get();
        $loans             = Loan::orderBy('lender_name')->get();
        $expenseCategories = $this->getExpenseCategories();
        $autoVoucherNumber = $this->generateVoucherNumber();
        $paymentModes      = PaymentMode::where('status', 'active')->orderBy('name')->get();
        if ($paymentModes->isEmpty()) {
            $paymentModes = collect(['Cheque', 'RTGS', 'NEFT', 'IMPS', 'UPI', 'Cash', 'Net Banking']);
        }

        return view('expenses.site-expenses.index', compact(
            'siteExpenses',
            'projects',
            'floors',
            'payees',
            'vendors',
            'bankAccounts',
            'loans',
            'expenseCategories',
            'autoVoucherNumber',
            'paymentModes',
            'readyCount',
            'totalCount',
            'totalAmount',
            'approvedAmount',
            'pendingAmount',
            'thisMonthExpenses',
            'budgetTotal',
            'budgetUtilizationPct',
            'unpostedAmount',
            'unpostedPct',
            'registeredPayeeAmount',
            'oneTimePayeeAmount',
            'bankSourceAmount',
            'loanSourceAmount',
            'statusTab',
            'tabCounts'
        ));
    }

    /**
     * Export filtered Site Expenses Register as an mPDF report.
     */
    public function exportPdf(Request $request, PdfExportService $pdf): Response
    {
        $projects          = Project::orderBy('name')->get();
        $expenseCategories = $this->getExpenseCategories();

        if ($request->has('project_id')) {
            $projectId = $request->filled('project_id') ? (string) $request->input('project_id') : '';
        } else {
            $projectId = (string) (($projects->firstWhere('is_active', true) ?? $projects->first())?->id ?? '');
        }

        $financialYear = (string) $request->input('financial_year', 'All');
        $fyFrom = null;
        $fyTo = null;
        if ($financialYear && $financialYear !== 'All') {
            if (preg_match('/^(\d{4})-(\d{2,4})$/', $financialYear, $matches)) {
                $startYr = (int) $matches[1];
                $endYr = strlen($matches[2]) === 2
                    ? (int) (substr((string) $startYr, 0, 2) . $matches[2])
                    : (int) $matches[2];
                $fyFrom = sprintf('%04d-04-01', $startYr);
                $fyTo   = sprintf('%04d-03-31', $endYr);
            }
        }

        $categoryCode  = trim((string) $request->input('category_code', ''));
        $expectedCat   = ($categoryCode !== '' && isset($expenseCategories[$categoryCode]))
            ? strtolower(trim((string) $expenseCategories[$categoryCode]))
            : '';
        $paymentSource = trim((string) $request->input('payment_source', ''));
        $paymentMode   = strtolower(trim((string) $request->input('payment_mode', '')));
        $statusTab     = strtolower(trim((string) $request->input('status', 'all')));
        $search        = strtolower(trim((string) $request->input('search', '')));

        $allExpenses = SiteExpense::with([
            'project', 'floor', 'payee', 'vendor', 'companyBankAccount', 'loan', 'creator'
        ])
            ->orderByDesc('voucher_date')
            ->orderByDesc('id')
            ->get();

        $filtered = $allExpenses->filter(function (SiteExpense $exp) use (
            $projectId,
            $fyFrom,
            $fyTo,
            $categoryCode,
            $expectedCat,
            $paymentSource,
            $paymentMode,
            $statusTab,
            $search
        ) {
            $s = strtolower((string) ($exp->status ?? ''));
            if ($statusTab === 'draft' && $s !== 'draft') {
                return false;
            }
            if ($statusTab === 'pending' && $s !== 'pending') {
                return false;
            }
            if (($statusTab === 'approved' || $statusTab === 'posted') && !in_array($s, ['approved', 'posted'], true)) {
                return false;
            }
            if ($statusTab === 'rejected' && $s !== 'rejected') {
                return false;
            }

            $rawDate = $exp->voucher_date ? Carbon::parse($exp->voucher_date)->format('Y-m-d') : '';
            if ($fyFrom && $fyTo && (!$rawDate || $rawDate < $fyFrom || $rawDate > $fyTo)) {
                return false;
            }

            if ($projectId !== '' && (string) $exp->project_id !== $projectId) {
                return false;
            }

            if ($categoryCode !== '') {
                $matchesCode = (string) ($exp->expense_category_code ?? '') === $categoryCode;
                $matchesName = $expectedCat !== '' && str_contains(strtolower((string) ($exp->expense_category_name ?? '')), $expectedCat);
                if (!$matchesCode && !$matchesName) {
                    return false;
                }
            }

            if ($paymentSource !== '' && (string) $exp->company_bank_account_id !== $paymentSource) {
                return false;
            }

            if ($paymentMode !== '' && strtolower((string) ($exp->payment_mode ?? '')) !== $paymentMode) {
                return false;
            }

            if ($search !== '') {
                $searchBlob = strtolower(
                    ($exp->voucher_number ?? '') . ' ' .
                    ($exp->payee_display_name ?? '') . ' ' .
                    ($exp->project?->name ?? '') . ' ' .
                    ($exp->expense_category_name ?? '') . ' ' .
                    ($exp->transaction_reference_no ?? '') . ' ' .
                    ($exp->payment_source_display_name ?? '')
                );
                if (!str_contains($searchBlob, $search)) {
                    return false;
                }
            }

            return true;
        })->values();

        $totalAmount    = (float) $filtered->sum('net_amount');
        $approvedAmount = (float) $filtered->filter(fn($e) => in_array(strtolower((string) $e->status), ['approved', 'posted'], true))->sum('net_amount');
        $pendingAmount  = (float) $filtered->filter(fn($e) => strtolower((string) $e->status) === 'pending')->sum('net_amount');
        $unpostedAmount = (float) $filtered->filter(fn($e) => strtolower((string) $e->status) === 'rejected')->sum('net_amount');

        $project = $projectId !== '' ? $projects->firstWhere('id', (int) $projectId) : null;
        $projectName = $project?->name ?? 'All Projects';

        $slugPrefix = $project
            ? trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', trim($project->name)), '_')
            : 'All_Projects';
        $filename = $slugPrefix . '_Site_Expenses_Register_' . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView(
            'pdf.site_expenses_register',
            [
                'rows'           => $filtered,
                'totalAmount'    => $totalAmount,
                'approvedAmount' => $approvedAmount,
                'pendingAmount'  => $pendingAmount,
                'unpostedAmount' => $unpostedAmount,
                'project'        => $project,
                'projectName'    => $projectName,
                'reportTitle'    => 'SITE EXPENSES REGISTER',
            ],
            $filename,
            [
                'format'        => 'A4-L',
                'margin_left'   => 7,
                'margin_right'  => 7,
                'margin_top'    => 34,
                'margin_bottom' => 13,
                'download'      => $request->boolean('download'),
            ]
        );
    }

    /**
     * Show Interactive Workflow View (Redirects to main Site Expenses Register)
     */
    public function workflow(Request $request): RedirectResponse
    {
        return redirect()->route('site-expenses.index');
    }

    /**
     * Show form for creating a new site expense (Redirects to Modal Popup on Index)
     */
    public function create(Request $request): RedirectResponse
    {
        return redirect()->route('site-expenses.index', ['create' => 1]);
    }

    /**
     * Store newly created site expense in database
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id'               => 'required|exists:projects,id',
            'tower_block_tag'          => 'nullable|string|max:100',
            'floor_id'                 => 'nullable|exists:floors,id',
            'voucher_date'             => 'required|date',
            'payee_type'               => 'required|in:registered,one_time',
            'vendor_id'                => 'required_if:payee_type,registered|nullable|exists:vendors,id',
            'payee_id'                 => 'nullable|exists:payees,id',
            'casual_payee_name'        => 'required_if:payee_type,one_time|nullable|string|max:255',
            'expense_category_code'    => 'required|string',
            'gross_amount'             => 'required|numeric|min:0.01',
            'gst_rate'                 => 'nullable|numeric|min:0|max:100',
            'cgst_amount'              => 'nullable|numeric|min:0',
            'sgst_amount'              => 'nullable|numeric|min:0',
            'igst_amount'              => 'nullable|numeric|min:0',
            'net_amount'               => 'required|numeric|min:0.01',
            'payment_source_type'      => 'nullable|in:bank,loan',
            'company_bank_account_id'  => 'nullable|exists:company_bank_accounts,id',
            'loan_id'                  => 'nullable|exists:loans,id',
            'transaction_reference_no' => 'required|string|max:100',
            'narration'                => 'nullable|string|max:1000',
            'attachment'               => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'submit_action'            => 'nullable|string|in:draft,submit',
        ]);

        $categories = $this->getExpenseCategories();
        $categoryCode = $validated['expense_category_code'];
        $categoryName = $categories[$categoryCode] ?? 'General Site Expense';

        $gross = (float) $validated['gross_amount'];
        $net   = (float) $validated['net_amount'];
        $gstRate = isset($validated['gst_rate']) ? (float)$validated['gst_rate'] : (float)$request->input('gst_rate', 0);
        if ($gstRate <= 0 && $gross > 0 && $net > $gross) {
            $gstRate = round((($net - $gross) / $gross) * 100, 2);
        }

        // Calculate tax totals
        $cgst = (float) ($validated['cgst_amount'] ?? 0);
        $sgst = (float) ($validated['sgst_amount'] ?? 0);
        $igst = (float) ($validated['igst_amount'] ?? 0);
        $totalGst = $cgst + $sgst + $igst;
        if ($totalGst <= 0 && $net > $gross) {
            $totalGst = round($net - $gross, 2);
            $cgst = round($totalGst / 2, 2);
            $sgst = round($totalGst / 2, 2);
        }

        // STEP 1: Site staff entry creates a Pending voucher (or Draft if saved as draft)
        $status = ($request->submit_action === 'draft') ? 'Draft' : 'Pending';

        // Handle File Attachment
        $attachmentPath = null;
        if ($request->hasFile('attachment') && $request->file('attachment')->isValid()) {
            $file = $request->file('attachment');
            $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $attachmentPath = $file->storeAs('site_expenses', $fileName, 'public');
        }

        DB::beginTransaction();
        try {
            $voucherNumber = $this->generateVoucherNumber();

            // Find linked chart of account via SiteExpenseCategory master or sensible default
            // SEC-{id} codes are PHP-generated; category_code column is NULL in DB, so look up by id
            $chartOfAccount = null;
            if (class_exists(SiteExpenseCategory::class)) {
                $sec = null;
                if (str_starts_with($categoryCode, 'SEC-')) {
                    $secId = (int) substr($categoryCode, 4);
                    if ($secId > 0) {
                        $sec = SiteExpenseCategory::find($secId);
                    }
                }
                if (!$sec) {
                    $sec = SiteExpenseCategory::where('category_code', $categoryCode)->first();
                }
                $chartOfAccount = $sec?->chartOfAccount;
            }
            if (!$chartOfAccount && $categoryCode !== '4001') {
                $chartOfAccount = ChartOfAccount::where('account_code', $categoryCode)->where('account_type', 'like', '%EXPENSE%')->first();
            }
            if (!$chartOfAccount || (string)$chartOfAccount->account_code === '4001') {
                // Default to Construction Material Expenses (4005) or Site Office & Administrative (4003)
                $chartOfAccount = ChartOfAccount::where('account_code', '4005')->first() 
                    ?: ChartOfAccount::where('account_code', '4003')->first();
            }

            $paymentSourceType = $validated['payment_source_type'] ?? 'bank';

            $siteExpense = SiteExpense::create([
                'system_id'                => Auth::user()->system_id ?? 1,
                'voucher_number'           => $voucherNumber,
                'project_id'               => $validated['project_id'],
                'floor_id'                 => $validated['floor_id'] ?? null,
                'tower_block_tag'          => $validated['tower_block_tag'] ?? null,
                'voucher_date'             => $validated['voucher_date'],
                'payee_type'               => $validated['payee_type'],
                'vendor_id'                => $validated['payee_type'] === 'registered' ? ($validated['vendor_id'] ?? null) : null,
                'payee_id'                 => $validated['payee_type'] === 'registered' ? ($validated['payee_id'] ?? null) : null,
                'casual_payee_name'        => $validated['payee_type'] === 'one_time' ? $validated['casual_payee_name'] : null,
                'chart_of_account_id'      => $chartOfAccount?->id,
                'expense_category_code'    => $categoryCode,
                'expense_category_name'    => $categoryName,
                'gross_amount'             => $gross,
                'gst_rate'                 => $gstRate,
                'cgst_amount'              => $cgst,
                'sgst_amount'              => $sgst,
                'igst_amount'              => $igst,
                'total_gst_amount'         => $totalGst,
                'net_amount'               => $net,
                'payment_source_type'      => $paymentSourceType,
                'company_bank_account_id'  => $paymentSourceType === 'bank' ? ($validated['company_bank_account_id'] ?? null) : null,
                'loan_id'                  => $paymentSourceType === 'loan' ? ($validated['loan_id'] ?? null) : null,
                'transaction_reference_no' => $validated['transaction_reference_no'],
                'narration'                => $validated['narration'] ?? null,
                'attachment_path'          => $attachmentPath,
                'created_by'               => Auth::id(),
                'status'                   => $status,
                'paid_amount'              => 0.00,
                'balance_amount'           => $net,
                'payment_status'           => 'unpaid',
            ]);

            // 3. DMS Document Store Integration
            if ($attachmentPath) {
                try {
                    Document::create([
                        'system_id'            => Auth::user()->system_id ?? 1,
                        'documentable_type'    => SiteExpense::class,
                        'documentable_id'      => $siteExpense->id,
                        'category'             => 'Vendor & Operations',
                        'document_type'        => 'Site Expense Invoice / Receipt',
                        'title'                => "Receipt {$voucherNumber} - {$categoryName}",
                        'description'          => "Site Expense Recorded for {$siteExpense->payee_display_name}",
                        'file_path'            => $attachmentPath,
                        'file_name'            => basename($attachmentPath),
                        'file_size'            => Storage::disk('public')->exists($attachmentPath) ? Storage::disk('public')->size($attachmentPath) : 0,
                        'mime_type'            => Storage::disk('public')->exists($attachmentPath) ? Storage::disk('public')->mimeType($attachmentPath) : 'application/pdf',
                        'uploaded_by'          => Auth::id(),
                        'reference_project_id' => $validated['project_id'],
                    ]);
                } catch (\Exception $e) {}
            }

            // 4. Double-Entry Accounting Ledger Posting (Scenario A: Credit Purchase)
            if ($status === 'Approved') {
                $this->recordSiteExpenseJournalVoucher($siteExpense);
            }

            DB::commit();

            $msg = ($status === 'Draft') 
                ? "Draft Expense {$voucherNumber} saved successfully." 
                : "Site Expense Voucher {$voucherNumber} of ₹" . number_format($net, 2) . " registered and posted to Control Account 2001 (Sundry Creditors)!";

            return redirect()->route('site-expenses.index')->with('success', $msg);
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to save Site Expense: ' . $e->getMessage());
        }
    }

    /**
     * Update existing site expense in database
     */
    public function update(Request $request, SiteExpense $siteExpense): RedirectResponse
    {
        $validated = $request->validate([
            'project_id'               => 'required|exists:projects,id',
            'tower_block_tag'          => 'nullable|string|max:100',
            'floor_id'                 => 'nullable|exists:floors,id',
            'voucher_date'             => 'required|date',
            'payee_type'               => 'required|in:registered,one_time',
            'vendor_id'                => 'required_if:payee_type,registered|nullable|exists:vendors,id',
            'payee_id'                 => 'nullable|exists:payees,id',
            'casual_payee_name'        => 'required_if:payee_type,one_time|nullable|string|max:255',
            'expense_category_code'    => 'required|string',
            'gross_amount'             => 'required|numeric|min:0.01',
            'gst_rate'                 => 'nullable|numeric|min:0|max:100',
            'cgst_amount'              => 'nullable|numeric|min:0',
            'sgst_amount'              => 'nullable|numeric|min:0',
            'igst_amount'              => 'nullable|numeric|min:0',
            'net_amount'               => 'required|numeric|min:0.01',
            'payment_source_type'      => 'nullable|in:bank,loan',
            'company_bank_account_id'  => 'nullable|exists:company_bank_accounts,id',
            'loan_id'                  => 'nullable|exists:loans,id',
            'transaction_reference_no' => 'required|string|max:100',
            'narration'                => 'nullable|string|max:1000',
            'attachment'               => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'submit_action'            => 'nullable|string|in:draft,submit',
        ]);

        $categories = $this->getExpenseCategories();
        $categoryCode = $validated['expense_category_code'];
        $categoryName = $categories[$categoryCode] ?? 'General Site Expense';

        $gross = (float) $validated['gross_amount'];
        $net   = (float) $validated['net_amount'];
        $gstRate = isset($validated['gst_rate']) ? (float)$validated['gst_rate'] : (float)$request->input('gst_rate', 0);
        if ($gstRate <= 0 && $gross > 0 && $net > $gross) {
            $gstRate = round((($net - $gross) / $gross) * 100, 2);
        }

        // Calculate tax totals
        $cgst = (float) ($validated['cgst_amount'] ?? 0);
        $sgst = (float) ($validated['sgst_amount'] ?? 0);
        $igst = (float) ($validated['igst_amount'] ?? 0);
        $totalGst = $cgst + $sgst + $igst;
        if ($totalGst <= 0 && $net > $gross) {
            $totalGst = round($net - $gross, 2);
            $cgst = round($totalGst / 2, 2);
            $sgst = round($totalGst / 2, 2);
        }

        $status = ($request->submit_action === 'draft') 
            ? 'Draft' 
            : ($siteExpense->status === 'Approved' ? 'Approved' : 'Pending');

        // Handle File Attachment if newly uploaded
        $attachmentPath = $siteExpense->attachment_path;
        if ($request->hasFile('attachment') && $request->file('attachment')->isValid()) {
            $file = $request->file('attachment');
            $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $attachmentPath = $file->storeAs('site_expenses', $fileName, 'public');
        }

        DB::beginTransaction();
        try {
            // Find linked chart of account via SiteExpenseCategory master or sensible default (update)
            // SEC-{id} codes are PHP-generated; category_code column is NULL in DB, so look up by id
            $chartOfAccount = null;
            if (class_exists(SiteExpenseCategory::class)) {
                $sec = null;
                if (str_starts_with($categoryCode, 'SEC-')) {
                    $secId = (int) substr($categoryCode, 4);
                    if ($secId > 0) {
                        $sec = SiteExpenseCategory::find($secId);
                    }
                }
                if (!$sec) {
                    $sec = SiteExpenseCategory::where('category_code', $categoryCode)->first();
                }
                $chartOfAccount = $sec?->chartOfAccount;
            }
            if (!$chartOfAccount && $categoryCode !== '4001') {
                $chartOfAccount = ChartOfAccount::where('account_code', $categoryCode)->where('account_type', 'like', '%EXPENSE%')->first();
            }
            if (!$chartOfAccount || (string)$chartOfAccount->account_code === '4001') {
                // Default to Construction Material Expenses (4005) or Site Office & Administrative (4003)
                $chartOfAccount = ChartOfAccount::where('account_code', '4005')->first() 
                    ?: ChartOfAccount::where('account_code', '4003')->first();
            }

            $paymentSourceType = $validated['payment_source_type'] ?? 'bank';

            $siteExpense->update([
                'project_id'               => $validated['project_id'],
                'floor_id'                 => $validated['floor_id'] ?? null,
                'tower_block_tag'          => $validated['tower_block_tag'] ?? null,
                'voucher_date'             => $validated['voucher_date'],
                'payee_type'               => $validated['payee_type'],
                'vendor_id'                => $validated['payee_type'] === 'registered' ? ($validated['vendor_id'] ?? null) : null,
                'payee_id'                 => $validated['payee_type'] === 'registered' ? ($validated['payee_id'] ?? null) : null,
                'casual_payee_name'        => $validated['payee_type'] === 'one_time' ? $validated['casual_payee_name'] : null,
                'chart_of_account_id'      => $chartOfAccount?->id,
                'expense_category_code'    => $categoryCode,
                'expense_category_name'    => $categoryName,
                'gross_amount'             => $gross,
                'gst_rate'                 => $gstRate,
                'cgst_amount'              => $cgst,
                'sgst_amount'              => $sgst,
                'igst_amount'              => $igst,
                'total_gst_amount'         => $totalGst,
                'net_amount'               => $net,
                'balance_amount'           => max(0, $net - (float)$siteExpense->paid_amount),
                'payment_source_type'      => $paymentSourceType,
                'company_bank_account_id'  => $paymentSourceType === 'bank' ? ($validated['company_bank_account_id'] ?? null) : null,
                'loan_id'                  => $paymentSourceType === 'loan' ? ($validated['loan_id'] ?? null) : null,
                'transaction_reference_no' => $validated['transaction_reference_no'],
                'narration'                => $validated['narration'] ?? null,
                'attachment_path'          => $attachmentPath,
                'status'                   => $status,
            ]);

            // Double-Entry Accounting Ledger Posting Sync
            if ($status === 'Approved') {
                $this->recordSiteExpenseJournalVoucher($siteExpense);
            } else {
                $this->revertSiteExpenseJournalVoucher($siteExpense);
            }

            DB::commit();

            return redirect()->route('site-expenses.index')
                ->with('success', "Site Expense Voucher {$siteExpense->voucher_number} updated successfully!");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to update Site Expense: ' . $e->getMessage());
        }
    }

    /**
     * Approve Site Expense Voucher (Step 2 of 3)
     * Confirms the liability and makes it ready for Treasury disbursement in Payment Release
     */
    public function approve(SiteExpense $siteExpense): RedirectResponse
    {
        if ($siteExpense->status === 'Approved') {
            return redirect()->back()->with('info', "Voucher {$siteExpense->voucher_number} is already approved.");
        }

        DB::beginTransaction();
        try {
            // STEP 2: Approval confirms liability. Bank deduction happens in Step 3 (Disbursement desk).
            $siteExpense->update([
                'status' => 'Approved',
            ]);

            // Post double-entry accounting records (Debit Expense, Credit Control Account 2001 Sundry Creditors)
            $this->recordSiteExpenseJournalVoucher($siteExpense);

            DB::commit();

            return redirect()->route('site-expenses.index')
                ->with('success', "Voucher {$siteExpense->voucher_number} approved! Liability posted to Control Account 2001 (Sundry Creditors) and forwarded to Payment Release desk.");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to approve voucher: ' . $e->getMessage());
        }
    }

    /**
     * Reject / Send Back Site Expense Voucher
     */
    public function reject(SiteExpense $siteExpense): RedirectResponse
    {
        DB::beginTransaction();
        try {
            $siteExpense->update(['status' => 'Rejected']);
            $this->revertSiteExpenseJournalVoucher($siteExpense);
            DB::commit();
            return redirect()->route('site-expenses.index')
                ->with('info', "Voucher {$siteExpense->voucher_number} sent back / rejected.");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to reject voucher: ' . $e->getMessage());
        }
    }

    /**
     * Display details of a specific site expense
     */
    public function show(SiteExpense $siteExpense): View
    {
        $siteExpense->load(['project', 'floor', 'payee', 'vendor', 'companyBankAccount', 'loan', 'creator', 'documents']);
        return view('expenses.site-expenses.show', compact('siteExpense'));
    }

    /**
     * Delete site expense record and reverse balances
     */
    public function destroy(SiteExpense $siteExpense): RedirectResponse
    {
        DB::beginTransaction();
        try {
            if ($siteExpense->status === 'Approved' && (float)$siteExpense->paid_amount > 0) {
                // Revert any disbursements already paid
                foreach ($siteExpense->payments as $payment) {
                    if (!$payment->is_historical) {
                        if ($payment->payment_source_type === 'bank' && $payment->company_bank_account_id) {
                            $bankAccount = CompanyBankAccount::find($payment->company_bank_account_id);
                            if ($bankAccount) {
                                $bankAccount->increment('current_balance', (float)$payment->paid_amount);
                            }
                        } elseif ($payment->payment_source_type === 'loan' && $payment->loan_id) {
                            $loan = Loan::find($payment->loan_id);
                            if ($loan) {
                                $loan->decrement('outstanding_balance', (float)$payment->paid_amount);
                            }
                        }
                    }
                }
            }

            $this->revertSiteExpenseJournalVoucher($siteExpense);

            if ($siteExpense->attachment_path && Storage::disk('public')->exists($siteExpense->attachment_path)) {
                Storage::disk('public')->delete($siteExpense->attachment_path);
            }

            $voucherNo = $siteExpense->voucher_number;
            $siteExpense->delete();

            DB::commit();

            return redirect()->route('site-expenses.index')
                ->with('success', "Site Expense Voucher {$voucherNo} has been deleted.");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('site-expenses.index')
                ->with('error', 'Failed to delete Site Expense: ' . $e->getMessage());
        }
    }

    /**
     * Build shared filtered dataset for the Payment Release view and mPDF export.
     */
    protected function buildPaymentReleaseData(Request $request): array
    {
        $query = SiteExpense::with([
            'project',
            'floor',
            'payee',
            'vendor',
            'companyBankAccount',
            'loan',
            'creator',
            'payments' => function ($q) {
                $q->orderBy('payment_date', 'asc')->with(['companyBankAccount', 'loan']);
            }
        ])
        ->where('status', 'Approved')
        ->orderByDesc('voucher_date')
        ->orderByDesc('id');

        $projects = Project::orderBy('name')->get();
        $vendors = Vendor::where('is_active', true)->orderBy('name')->get();
        $expenseCategories = $this->getExpenseCategories();
        $defaultProjectId = ($projects->firstWhere('is_active', true) ?? $projects->first())?->id ?? null;
        $selectedProjectId = $request->has('project_id') ? $request->project_id : $defaultProjectId;
        $financialYear = $request->input('financial_year', 'All');
        $fyFrom = null;
        $fyTo = null;
        if ($financialYear && $financialYear !== 'All') {
            $fyClean = str_replace('FY ', '', (string) $financialYear);
            $parts = explode('-', $fyClean);
            if (count($parts) === 2) {
                $startYear = (int) $parts[0];
                $endYear = (int) $parts[1];
                if ($startYear < 100) $startYear += 2000;
                if ($endYear < 100) $endYear += 2000;
                $fyFrom = sprintf('%04d-04-01', $startYear);
                $fyTo = sprintf('%04d-03-31', $endYear);
            }
        }

        if (!empty($selectedProjectId)) {
            $query->where('project_id', $selectedProjectId);
        }

        if ($fyFrom && $fyTo) {
            $query->whereDate('voucher_date', '>=', $fyFrom)
                  ->whereDate('voucher_date', '<=', $fyTo);
        }

        if ($request->filled('vendor_id')) {
            $query->where('vendor_id', $request->vendor_id);
        }

        if ($request->filled('category_code')) {
            $query->where('expense_category_code', $request->category_code);
        }

        if ($request->filled('payment_status')) {
            if ($request->payment_status === 'unpaid') {
                $query->where('balance_amount', '>', 0)->where('paid_amount', 0);
            } elseif ($request->payment_status === 'partially_paid') {
                $query->where('balance_amount', '>', 0)->where('paid_amount', '>', 0);
            } elseif ($request->payment_status === 'paid') {
                $query->where('balance_amount', '<=', 0);
            } elseif ($request->payment_status === 'pending_disbursement') {
                $query->where('balance_amount', '>', 0);
            }
        }

        if ($request->filled('search')) {
            $s = '%' . trim((string) $request->search) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('voucher_number', 'like', $s)
                  ->orWhere('casual_payee_name', 'like', $s)
                  ->orWhere('expense_category_name', 'like', $s)
                  ->orWhere('transaction_reference_no', 'like', $s)
                  ->orWhereHas('payee', fn($pq) => $pq->where('name', 'like', $s))
                  ->orWhereHas('vendor', fn($vq) => $vq->where('name', 'like', $s));
            });
        }

        $siteExpenses = $query->paginate(20)->withQueryString();

        $exportExpenses = (clone $query)->get()->map(function ($exp) {
            $bal = (float) $exp->balance_amount;
            $net = (float) $exp->net_amount;
            $paid = (float) $exp->paid_amount;
            $isCleared = ($bal <= 0.001);

            $payments = $exp->payments->map(function ($pay, $idx) {
                $bankOrLoan = $pay->companyBankAccount 
                    ? ($pay->companyBankAccount->bank_name . ($pay->companyBankAccount->account_number ? ' (A/C: ' . $pay->companyBankAccount->account_number . ')' : ''))
                    : ($pay->loan 
                        ? ($pay->loan->lender_name . ($pay->loan->account_number ? ' (A/C: ' . $pay->loan->account_number . ')' : ''))
                        : 'Corporate Bank Account');

                $modeRaw = $pay->payment_mode ?? 'Bank Transfer';
                $modeLabel = str_replace('_', ' ', ucwords(strtolower($modeRaw), '_'));
                $modeWithRef = $modeLabel . ($pay->reference_no ? ' ' . $pay->reference_no : '');

                return [
                    'installment_no' => 'Part ' . ($idx + 1),
                    'payment_date' => $pay->payment_date ? \Carbon\Carbon::parse($pay->payment_date)->format('d/m/Y') : '—',
                    'bank_loan_account' => $bankOrLoan,
                    'payment_mode_ref' => $modeWithRef,
                    'remarks' => $pay->remarks ?: '—',
                    'paid_amount' => (float) $pay->paid_amount,
                ];
            })->values()->all();

            return [
                'id' => $exp->id,
                'voucher_number' => $exp->voucher_number,
                'voucher_date' => $exp->voucher_date ? \Carbon\Carbon::parse($exp->voucher_date)->format('d-M-Y') : '',
                'project_name' => $exp->project->name ?? 'Global Project',
                'floor_name' => $exp->floor->name ?? ($exp->tower_block_tag ?: 'General Site'),
                'expense_category_name' => $exp->expense_category_name ?? '',
                'payee_display_name' => $exp->payee_display_name,
                'gross_amount' => (float) $exp->gross_amount,
                'net_amount' => $net,
                'paid_amount' => $paid,
                'balance_amount' => $bal,
                'status' => $isCleared ? 'Cleared' : ($paid > 0 ? 'Partially Paid' : 'Pending Release'),
                'payment_source_name' => $exp->payment_source_display_name,
                'transaction_reference_no' => $exp->transaction_reference_no ?? '',
                'narration' => $exp->narration ?? '',
                'payments' => $payments,
            ];
        })->values();

        // Summary KPI Calculations
        $allApproved = SiteExpense::where('status', 'Approved');
        if (!empty($selectedProjectId)) {
            $allApproved->where('project_id', $selectedProjectId);
        }
        if ($fyFrom && $fyTo) {
            $allApproved->whereDate('voucher_date', '>=', $fyFrom)
                        ->whereDate('voucher_date', '<=', $fyTo);
        }
        if ($request->filled('vendor_id')) {
            $allApproved->where('vendor_id', $request->vendor_id);
        }
        if ($request->filled('category_code')) {
            $allApproved->where('expense_category_code', $request->category_code);
        }

        $totalApproved = (float) (clone $allApproved)->sum('net_amount');
        $totalPaid     = (float) (clone $allApproved)->sum('paid_amount');
        $totalBalance  = (float) (clone $allApproved)->sum('balance_amount');
        $readyCount    = (clone $allApproved)->where('balance_amount', '>', 0)->count();

        $payeeBalances = (clone $allApproved)->get()->groupBy(function($item) {
            if ($item->vendor_id) return 'v_' . $item->vendor_id;
            if ($item->payee_id) return 'p_' . $item->payee_id;
            return 'c_' . ($item->casual_payee_name ?? 'other');
        })->map(fn($group) => (float) $group->sum('balance_amount'));

        $existingReferenceNos = $this->getExistingReferenceNos();

        $companyBankAccounts = CompanyBankAccount::where('status', 'active')
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();
        $payees = Payee::orderBy('name')->get();
        $loans = Loan::orderBy('lender_name')->get();
        $paymentModes = PaymentMode::where('status', 'active')->orderBy('name')->get();
        if ($paymentModes->isEmpty()) {
            $paymentModes = collect([
                (object) ['code' => 'NEFT', 'name' => 'NEFT / RTGS Transfer'],
                (object) ['code' => 'Cheque', 'name' => 'Cheque'],
                (object) ['code' => 'UPI', 'name' => 'UPI / Net Banking'],
                (object) ['code' => 'Cash', 'name' => 'Cash'],
            ]);
        }

        return compact(
            'siteExpenses',
            'exportExpenses',
            'projects',
            'defaultProjectId',
            'selectedProjectId',
            'vendors',
            'payees',
            'expenseCategories',
            'companyBankAccounts',
            'loans',
            'paymentModes',
            'totalApproved',
            'totalPaid',
            'totalBalance',
            'readyCount',
            'payeeBalances',
            'financialYear',
            'existingReferenceNos'
        );
    }

    private function getExistingReferenceNos(): array
    {
        $refs = [];

        $sitePayRefs = SiteExpensePayment::whereNotNull('reference_no')
            ->where('reference_no', '!=', '')
            ->pluck('reference_no');
        foreach ($sitePayRefs as $r) {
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
     * Treasury Desk: Site Expense Payment Release & Disbursement Register
     */
    public function paymentRelease(Request $request): View
    {
        return view('expenses.site-expenses.payment-release', $this->buildPaymentReleaseData($request));
    }

    /**
     * Export filtered Site Expense Payment Release Register as an mPDF document.
     */
    public function exportPaymentReleasePdf(Request $request, PdfExportService $pdf): Response
    {
        $data = $this->buildPaymentReleaseData($request);
        $exportExpenses = $data['exportExpenses'];

        $totalNet  = (float) $exportExpenses->sum('net_amount');
        $totalPaid = (float) $exportExpenses->sum('paid_amount');
        $totalBal  = (float) $exportExpenses->sum('balance_amount');
        $readyCount = (int) $exportExpenses->filter(fn($e) => (float) ($e['balance_amount'] ?? 0) > 0.001)->count();

        $project = !empty($data['selectedProjectId'])
            ? $data['projects']->firstWhere('id', (int) $data['selectedProjectId'])
            : null;
        $projectName = $project?->name ?? 'All Projects';

        $slugPrefix = $project
            ? trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', trim($project->name)), '_')
            : 'All_Projects';
        $filename = $slugPrefix . '_Site_Expense_Payment_Release_' . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView(
            'pdf.site_expense_payment_release',
            [
                'entries'       => $exportExpenses,
                'totalApproved' => $totalNet,
                'totalPaid'     => $totalPaid,
                'totalBalance'  => $totalBal,
                'readyCount'    => $readyCount,
                'project'       => $project,
                'projectName'   => $projectName,
                'reportTitle'   => 'SITE EXPENSE PAYMENT RELEASE REGISTER',
            ],
            $filename,
            [
                'format'        => 'A4-L',
                'margin_left'   => 7,
                'margin_right'  => 7,
                'margin_top'    => 34,
                'margin_bottom' => 13,
                'download'      => $request->boolean('download'),
            ]
        );
    }

    /**
     * Process Payment Release / Disbursement for a Site Expense
     */
    public function disburse(Request $request, $id): RedirectResponse
    {
        $siteExpense = SiteExpense::findOrFail($id);

        $balance = (float) $siteExpense->balance_amount;
        if ($balance <= 0) {
            return redirect()->back()->with('error', 'This site expense is already fully paid and disbursed.');
        }

        $validated = $request->validate([
            'payment_date'            => 'required|date',
            'paid_amount'             => 'required|numeric|min:0.01|max:' . $balance,
            'payment_source_type'     => 'required|in:bank,loan',
            'company_bank_account_id' => 'required_if:payment_source_type,bank|nullable|exists:company_bank_accounts,id',
            'loan_id'                 => 'required_if:payment_source_type,loan|nullable|exists:loans,id',
            'payment_mode'            => 'required|string|max:50',
            'reference_no'            => 'nullable|string|max:100',
            'remarks'                 => 'nullable|string|max:1000',
            'is_historical'           => 'nullable|boolean',
        ], [
            'paid_amount.max' => 'The disbursement amount cannot exceed the outstanding balance of ₹' . number_format($balance, 2),
        ]);

        $paidAmount = (float) $validated['paid_amount'];
        $isHistorical = $request->boolean('is_historical');

        if (!empty($validated['reference_no']) && $this->isDuplicateReferenceNo($validated['reference_no'])) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['reference_no' => 'This reference number already exists.'])
                ->with('error', 'This reference number already exists.');
        }

        DB::beginTransaction();
        try {
            $systemId = Auth::user()->system_id ?? 1;

            // 1. Create Payment Voucher in Double-Entry Engine if table exists
            $voucher = null;
            if (Schema::hasTable('vouchers')) {
                $voucher = Voucher::create([
                    'system_id'      => $systemId,
                    'voucher_number' => 'PV-SITE-' . time(),
                    'type'           => 'Payment',
                    'date'           => $validated['payment_date'],
                    'status'         => 'Posted',
                    'narration'      => ($validated['remarks'] ?? "Site Expense Payment Release for #{$siteExpense->voucher_number} - {$siteExpense->expense_category_name}") . ($isHistorical ? ' [Historical]' : ''),
                    'reference_no'   => $validated['reference_no'] ?? null,
                    'created_by'     => Auth::id() ?? 1,
                ]);
            }

            // 2. Record disbursement payment
            $payment = SiteExpensePayment::create([
                'system_id'               => $systemId,
                'site_expense_id'         => $siteExpense->id,
                'payment_date'            => $validated['payment_date'],
                'paid_amount'             => $paidAmount,
                'payment_mode'            => $validated['payment_mode'],
                'payment_source_type'     => $validated['payment_source_type'],
                'company_bank_account_id' => $validated['payment_source_type'] === 'bank' ? $validated['company_bank_account_id'] : null,
                'loan_id'                 => $validated['payment_source_type'] === 'loan' ? $validated['loan_id'] : null,
                'reference_no'            => $validated['reference_no'] ?? null,
                'voucher_id'              => $voucher?->id,
                'status'                  => 'paid',
                'is_historical'           => $isHistorical,
                'remarks'                 => $validated['remarks'] ?? null,
                'created_by'              => Auth::id(),
            ]);

            // 3. Balance deduction from bank / loan (skip for historical entries)
            if ($isHistorical) {
                // Historical: keep balances unchanged
            } elseif ($validated['payment_source_type'] === 'bank' && !empty($validated['company_bank_account_id'])) {
                $bankAccount = CompanyBankAccount::find($validated['company_bank_account_id']);
                if ($bankAccount) {
                    $bankAccount->decrement('current_balance', $paidAmount);
                }
            } elseif ($validated['payment_source_type'] === 'loan' && !empty($validated['loan_id'])) {
                $loan = Loan::find($validated['loan_id']);
                if ($loan) {
                    $loan->increment('outstanding_balance', $paidAmount);
                }
            }

            // 4. Update site expense balance and status
            $siteExpense->recalculateBalances();

            // 5. Post Payment Release to Double-Entry Accounting Ledger (Debit 2001 Sundry Creditors, Credit 1001 Bank)
            $this->recordSiteExpensePaymentJournalVoucher($siteExpense, $payment, $validated);

            DB::commit();

            $formattedPaid = number_format($paidAmount, 2);
            if ($voucher) {
                return redirect()->route('vouchers.payment-voucher-print', $voucher->id)
                    ->with('success', "Disbursement of ₹{$formattedPaid} released successfully for Site Expense #{$siteExpense->voucher_number}!");
            }
            return redirect()->back()
                ->with('success', "Disbursement of ₹{$formattedPaid} released successfully for Site Expense #{$siteExpense->voucher_number}!");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Disbursement release failed: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Post Scenario A: Credit Purchase to Double-Entry Accounting Ledger
     * Debit: Expense Account (e.g. 4005 - Construction Material Expenses)
     * Credit: Control Account 2001 - Sundry Creditors (Sub-ledger: entity_type = Vendor, entity_id = Vendor_ID)
     */
    protected function recordSiteExpenseJournalVoucher(SiteExpense $siteExpense): void
    {
        if ($siteExpense->status !== 'Approved') {
            $this->revertSiteExpenseJournalVoucher($siteExpense);
            return;
        }

        $netAmount = (float) $siteExpense->net_amount;
        if ($netAmount <= 0) {
            return;
        }

        try {
            $systemId = Auth::user()->system_id ?? 1;

            // 1. Determine Expense Account Code (4005 default or mapped category COA)
            $expenseAccCode = null;
            if ($siteExpense->chart_of_account_id) {
                $coa = ChartOfAccount::find($siteExpense->chart_of_account_id);
                if ($coa && in_array((string)$coa->account_code, ['4002', '4003', '4004', '4005'])) {
                    $expenseAccCode = (string)$coa->account_code;
                }
            }
            if (!$expenseAccCode) {
                $categoryCode = (string)$siteExpense->expense_category_code;
                if (in_array($categoryCode, ['4002', '4003', '4004', '4005'])) {
                    $expenseAccCode = $categoryCode;
                }
            }
            if (!$expenseAccCode) {
                $expenseAccCode = '4005'; // Default Construction Material Expenses
            }

            $requiredAccounts = [
                $expenseAccCode => ['name' => $siteExpense->expense_category_name ?: 'Construction Material Expenses', 'type' => 'EXPENSE'],
                '2001'          => ['name' => 'Sundry Creditors (Material & Service Vendors)', 'type' => 'LIABILITY'],
                '1001'          => ['name' => 'Bank Balances', 'type' => 'ASSET'],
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

            // 2. Ensure VoucherType exists (Code: SITE_EXPENSE_BILL, Prefix: JV-SE)
            $voucherType = VoucherType::firstOrCreate(
                ['code' => 'SITE_EXPENSE_BILL'],
                [
                    'name'        => 'Site Expense Bill Voucher',
                    'prefix'      => 'JV-SE',
                    'description' => 'Generated on site expense verification/approval (Credit Purchase to Sundry Creditors)',
                    'is_active'   => true,
                ]
            );

            $payeeName = $siteExpense->payee_display_name;
            $date = $siteExpense->voucher_date ? Carbon::parse($siteExpense->voucher_date)->format('Y-m-d') : date('Y-m-d');
            $year = date('Y', strtotime($date));

            // 3. Resolve unique voucher number
            $existingVoucher = JournalVoucher::where('voucher_type_id', $voucherType->id)
                ->where('reference_id', $siteExpense->id)
                ->first();

            if ($existingVoucher) {
                $voucherNo = $existingVoucher->voucher_no;
            } else {
                $baseVoucherNo = 'JV-SE-' . $year . '-' . str_pad((string) $siteExpense->id, 4, '0', STR_PAD_LEFT);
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
                    'reference_id'    => $siteExpense->id,
                ],
                [
                    'voucher_no'   => $voucherNo,
                    'voucher_date' => $date,
                    'reference_no' => $siteExpense->transaction_reference_no,
                    'narration'    => "Site Expense Bill #{$siteExpense->voucher_number} - Ref #{$siteExpense->transaction_reference_no} ({$payeeName}) - {$siteExpense->expense_category_name}",
                    'status'       => 'Posted',
                    'is_active'    => true,
                ]
            );

            // 5. Clear previous entries for this voucher (avoids duplicates)
            JournalEntry::where('voucher_id', $journalVoucher->id)->delete();

            $entityType = ($siteExpense->payee_type === 'registered' && $siteExpense->vendor_id) ? 'VENDOR' : 'PAYEE';
            $entityId = $siteExpense->vendor_id ?: $siteExpense->payee_id;

            // 6. Debit: Expense Account (4005 - Construction Material Expenses)
            JournalEntry::create([
                'voucher_id'     => $journalVoucher->id,
                'account_id'     => $expenseAccCode,
                'entity_type'    => $entityType,
                'entity_id'      => $entityId,
                'debit_amount'   => $netAmount,
                'credit_amount'  => 0.00,
                'line_narration' => "Debit: Expense Account ({$siteExpense->expense_category_name} - Ref: {$siteExpense->transaction_reference_no})",
            ]);

            // 7. Credit: Control Account 2001 - Sundry Creditors (Sub-ledger: entity_type = Vendor, entity_id = Vendor_ID)
            JournalEntry::create([
                'voucher_id'     => $journalVoucher->id,
                'account_id'     => '2001',
                'entity_type'    => $entityType,
                'entity_id'      => $entityId,
                'debit_amount'   => 0.00,
                'credit_amount'  => $netAmount,
                'line_narration' => "Credit: Control Account 2001 - Sundry Creditors ({$payeeName} - Ref: {$siteExpense->transaction_reference_no})",
            ]);

            // 8. Secondary Double-Entry Posting for Entity Sub-Ledger (Voucher, VoucherLine, LedgerEntry)
            if ($siteExpense->vendor && $siteExpense->vendor->linked_account_id) {
                $expenseAccount = Account::where('system_id', $systemId)
                    ->where(function($q) {
                        $q->where('code', 'EXP-SITE')->orWhere('code', '4005')->orWhere('name', 'like', '%Site Expense%');
                    })
                    ->first();

                if (!$expenseAccount) {
                    $expenseAccount = Account::create([
                        'system_id' => $systemId,
                        'code'      => 'EXP-SITE',
                        'name'      => 'Site Expenses',
                        'type'      => 'Expense',
                        'is_active' => true,
                    ]);
                }

                $primaryVoucher = Voucher::updateOrCreate(
                    [
                        'voucher_number' => 'BILL-' . $siteExpense->voucher_number,
                    ],
                    [
                        'system_id'    => $systemId,
                        'type'         => 'Purchase',
                        'date'         => $date,
                        'narration'    => "Bill {$siteExpense->transaction_reference_no} for Vendor {$payeeName}",
                        'reference_no' => $siteExpense->transaction_reference_no,
                        'status'       => 'Posted',
                        'created_by'   => Auth::id() ?? 1,
                    ]
                );

                // Clear previous lines
                $prevLines = VoucherLine::where('voucher_id', $primaryVoucher->id)->pluck('id');
                LedgerEntry::whereIn('voucher_line_id', $prevLines)->delete();
                VoucherLine::where('voucher_id', $primaryVoucher->id)->delete();

                // Debit Site Expense Account
                $debitLine = VoucherLine::create([
                    'voucher_id'     => $primaryVoucher->id,
                    'account_id'     => $expenseAccount->id,
                    'debit'          => $netAmount,
                    'credit'         => 0.00,
                    'line_narration' => "Debit: Site Expenses for Ref #{$siteExpense->transaction_reference_no}",
                ]);

                LedgerEntry::create([
                    'system_id'       => $systemId,
                    'account_id'      => $expenseAccount->id,
                    'voucher_id'      => $primaryVoucher->id,
                    'voucher_line_id' => $debitLine->id,
                    'date'            => $date,
                    'debit'           => $netAmount,
                    'credit'          => 0.00,
                    'running_balance' => 0.00,
                ]);

                // Credit Vendor's Linked Payable Account
                $creditLine = VoucherLine::create([
                    'voucher_id'     => $primaryVoucher->id,
                    'account_id'     => $siteExpense->vendor->linked_account_id,
                    'debit'          => 0.00,
                    'credit'         => $netAmount,
                    'line_narration' => "Credit: Vendor Payable for Ref #{$siteExpense->transaction_reference_no}",
                ]);

                LedgerEntry::create([
                    'system_id'       => $systemId,
                    'account_id'      => $siteExpense->vendor->linked_account_id,
                    'voucher_id'      => $primaryVoucher->id,
                    'voucher_line_id' => $creditLine->id,
                    'date'            => $date,
                    'debit'           => 0.00,
                    'credit'          => $netAmount,
                    'running_balance' => 0.00,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Journal Voucher Creation Error on Site Expense #' . $siteExpense->id . ': ' . $e->getMessage());
        }
    }

    /**
     * Post Payment Release to Double-Entry Accounting Ledger
     * Debit: Control Account 2001 - Sundry Creditors (Sub-ledger: entity_id = Vendor_ID) — Decreases liability owed
     * Credit: Bank Account (1001) / Loan (2201)
     */
    protected function recordSiteExpensePaymentJournalVoucher(SiteExpense $siteExpense, SiteExpensePayment $payment, array $validated): void
    {
        $paidAmount = (float) $payment->paid_amount;
        if ($paidAmount <= 0.00) {
            return;
        }

        try {
            $systemId = Auth::user()->system_id ?? 1;

            $bankModel = !empty($validated['company_bank_account_id'])
                ? CompanyBankAccount::find($validated['company_bank_account_id'])
                : null;
            $bankName = $bankModel?->bank_name ?? 'Bank Balances';

            $requiredAccounts = [
                '2001' => ['name' => 'Sundry Creditors (Material & Service Vendors)', 'type' => 'LIABILITY'],
                '1001' => ['name' => 'Bank Balances', 'type' => 'ASSET'],
                '2201' => ['name' => 'Bank Construction Loans / Project Credit Limits', 'type' => 'LIABILITY'],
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

            // Ensure VoucherType exists (Code: SITE_EXPENSE_PAYMENT, Prefix: JV-SEP)
            $voucherType = VoucherType::firstOrCreate(
                ['code' => 'SITE_EXPENSE_PAYMENT'],
                [
                    'name'        => 'Site Expense Payment Release',
                    'prefix'      => 'JV-SEP',
                    'description' => 'Generated on site expense payment disbursement (Debits Sundry Creditors, Credits Bank)',
                    'is_active'   => true,
                ]
            );

            $payeeName = $siteExpense->payee_display_name;
            $date = $payment->payment_date ? Carbon::parse($payment->payment_date)->format('Y-m-d') : date('Y-m-d');
            $year = date('Y', strtotime($date));

            // Resolve unique voucher number
            $existingVoucher = JournalVoucher::where('voucher_type_id', $voucherType->id)
                ->where('reference_id', $payment->id)
                ->first();

            if ($existingVoucher) {
                $voucherNo = $existingVoucher->voucher_no;
            } else {
                $baseVoucherNo = 'JV-SEP-' . $year . '-' . str_pad((string) $payment->id, 4, '0', STR_PAD_LEFT);
                $voucherNo = $baseVoucherNo;
                $suffix = 1;
                while (JournalVoucher::where('voucher_no', $voucherNo)->exists()) {
                    $voucherNo = $baseVoucherNo . '-' . $suffix;
                    $suffix++;
                }
            }

            // Create or update Journal Voucher header
            $journalVoucher = JournalVoucher::updateOrCreate(
                [
                    'voucher_type_id' => $voucherType->id,
                    'reference_id'    => $payment->id,
                ],
                [
                    'voucher_no'   => $voucherNo,
                    'voucher_date' => $date,
                    'reference_no' => $validated['reference_no'] ?? $siteExpense->transaction_reference_no,
                    'narration'    => "Site Expense Payment Release for Voucher #{$siteExpense->voucher_number} (Ref: {$siteExpense->transaction_reference_no}) to {$payeeName} via {$bankName}",
                    'status'       => 'Posted',
                    'is_active'    => true,
                ]
            );

            // Clear previous entries for this voucher (avoids duplicates)
            JournalEntry::where('voucher_id', $journalVoucher->id)->delete();

            $entityType = ($siteExpense->payee_type === 'registered' && $siteExpense->vendor_id) ? 'VENDOR' : 'PAYEE';
            $entityId = $siteExpense->vendor_id ?: $siteExpense->payee_id;
            $bankAccountId = $validated['company_bank_account_id'] ?? $bankModel?->id ?? null;

            // 1. Debit: Control Account 2001 - Sundry Creditors (Sub-ledger: entity_id = Vendor_ID) — Decreases liability owed
            JournalEntry::create([
                'voucher_id'     => $journalVoucher->id,
                'account_id'     => '2001',
                'entity_type'    => $entityType,
                'entity_id'      => $entityId,
                'debit_amount'   => $paidAmount,
                'credit_amount'  => 0.00,
                'line_narration' => "Debit: Control Account 2001 - Sundry Creditors Cleared ({$payeeName} - Ref: {$siteExpense->transaction_reference_no})",
            ]);

            // 2. Credit: Bank Account (1001) / Loan (2201)
            $isLoan = ($validated['payment_source_type'] ?? 'bank') === 'loan';
            $creditAccId = $isLoan ? '2201' : '1001';
            $creditEntityType = $isLoan ? 'LOAN' : 'BANK';
            $creditEntityId = $isLoan ? ($validated['loan_id'] ?? null) : $bankAccountId;

            JournalEntry::create([
                'voucher_id'     => $journalVoucher->id,
                'account_id'     => $creditAccId,
                'entity_type'    => $creditEntityType,
                'entity_id'      => $creditEntityId,
                'debit_amount'   => 0.00,
                'credit_amount'  => $paidAmount,
                'line_narration' => "Credit: Bank Account (1001) Payment Disbursed via {$bankName} (Ref: " . ($validated['reference_no'] ?? 'N/A') . ")",
            ]);

            // 3. Secondary Double-Entry Posting for Entity Sub-Ledger (Voucher, VoucherLine, LedgerEntry)
            if ($siteExpense->vendor && $siteExpense->vendor->linked_account_id && $payment->voucher_id) {
                $disburseVoucher = Voucher::find($payment->voucher_id);
                if ($disburseVoucher) {
                    $bankAccountModel = $bankModel ? Account::where('system_id', $systemId)
                        ->where(function($q) use ($bankModel) {
                            $q->where('code', 'like', 'BANK-' . $bankModel->id)
                              ->orWhere('name', 'like', '%' . $bankModel->bank_name . '%');
                        })->first() : null;

                    if (!$bankAccountModel) {
                        $bankAccountModel = Account::where('system_id', $systemId)->where('type', 'Asset')->first();
                    }

                    if ($bankAccountModel) {
                        $prevLines = VoucherLine::where('voucher_id', $disburseVoucher->id)->pluck('id');
                        LedgerEntry::whereIn('voucher_line_id', $prevLines)->delete();
                        VoucherLine::where('voucher_id', $disburseVoucher->id)->delete();

                        // Debit Vendor Payable
                        $debitLine = VoucherLine::create([
                            'voucher_id'     => $disburseVoucher->id,
                            'account_id'     => $siteExpense->vendor->linked_account_id,
                            'debit'          => $paidAmount,
                            'credit'         => 0.00,
                            'line_narration' => "Debit: Vendor Payable Cleared ({$payeeName})",
                        ]);

                        LedgerEntry::create([
                            'system_id'       => $systemId,
                            'account_id'      => $siteExpense->vendor->linked_account_id,
                            'voucher_id'      => $disburseVoucher->id,
                            'voucher_line_id' => $debitLine->id,
                            'date'            => $date,
                            'debit'           => $paidAmount,
                            'credit'          => 0.00,
                            'running_balance' => 0.00,
                        ]);

                        // Credit Bank Account
                        $creditLine = VoucherLine::create([
                            'voucher_id'     => $disburseVoucher->id,
                            'account_id'     => $bankAccountModel->id,
                            'debit'          => 0.00,
                            'credit'         => $paidAmount,
                            'line_narration' => "Credit: Disbursed via {$bankName}",
                        ]);

                        LedgerEntry::create([
                            'system_id'       => $systemId,
                            'account_id'      => $bankAccountModel->id,
                            'voucher_id'      => $disburseVoucher->id,
                            'voucher_line_id' => $creditLine->id,
                            'date'            => $date,
                            'debit'           => 0.00,
                            'credit'          => $paidAmount,
                            'running_balance' => 0.00,
                        ]);
                    }
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Journal Voucher Creation Error on Site Expense Payment #' . $payment->id . ': ' . $e->getMessage());
        }
    }

    /**
     * Revert / Delete Journal Voucher entries when a site expense is rejected or deleted
     */
    protected function revertSiteExpenseJournalVoucher(SiteExpense $siteExpense): void
    {
        try {
            // 1. Revert bill journal voucher
            $billVoucherType = VoucherType::where('code', 'SITE_EXPENSE_BILL')->first();
            if ($billVoucherType) {
                $jvs = JournalVoucher::where('voucher_type_id', $billVoucherType->id)
                    ->where('reference_id', $siteExpense->id)
                    ->get();
                foreach ($jvs as $jv) {
                    JournalEntry::where('voucher_id', $jv->id)->delete();
                    $jv->delete();
                }
            }

            // 2. Revert bill voucher and lines
            $billVoucher = Voucher::where('voucher_number', 'BILL-' . $siteExpense->voucher_number)->first();
            if ($billVoucher) {
                $lines = VoucherLine::where('voucher_id', $billVoucher->id)->pluck('id');
                LedgerEntry::whereIn('voucher_line_id', $lines)->delete();
                VoucherLine::where('voucher_id', $billVoucher->id)->delete();
                $billVoucher->delete();
            }

            // 3. Revert payment journal vouchers if any
            $paymentIds = SiteExpensePayment::where('site_expense_id', $siteExpense->id)->pluck('id');
            if ($paymentIds->isNotEmpty()) {
                $paymentVoucherType = VoucherType::where('code', 'SITE_EXPENSE_PAYMENT')->first();
                if ($paymentVoucherType) {
                    $pJvs = JournalVoucher::where('voucher_type_id', $paymentVoucherType->id)
                        ->whereIn('reference_id', $paymentIds)
                        ->get();
                    foreach ($pJvs as $pjv) {
                        JournalEntry::where('voucher_id', $pjv->id)->delete();
                        $pjv->delete();
                    }
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error reverting Journal Voucher on Site Expense #' . $siteExpense->id . ': ' . $e->getMessage());
        }
    }
}
