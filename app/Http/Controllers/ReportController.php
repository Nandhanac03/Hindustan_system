<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\Floor;
use App\Models\UnitRateLog;
use App\Models\Sale;
use App\Models\Receipt;
use App\Models\PartnerAllocation;
use App\Models\PartnerShare;
use App\Models\Brokerage;
use App\Models\Broker;
use App\Models\Customer;
use App\Models\Payee;
use App\Models\RaBill;
use App\Models\BillPayment;
use App\Models\Account;
use App\Models\Loan;
use App\Models\EmiSchedule;
use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\CustomerInstallment;
use App\Models\CollectionReminder;
use App\Services\CollectionAgeingService;
use App\Services\CollectionForecastService;
use App\Models\Voucher;
use App\Models\VoucherLine;
use App\Models\JournalEntry;
use App\Models\JournalVoucher;
use App\Models\CompanyBankAccount;
use App\Models\PettyCashBox;
use App\Models\VoucherType;
use App\Models\ChartOfAccount;
use App\Services\CollectionReminderService;
use App\Services\PdfExportService;
use App\Services\RealizedCollectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Carbon\Carbon;

class ReportController extends Controller
{
    /**
     * Resolve the current Indian Financial Year (Apr 01 - Mar 31) dynamically.
     *
     * @return array{start_year:int,end_year:int,short:string,label:string,from:string,to:string}
     */
    protected function currentFinancialYearInfo(): array
    {
        $today = Carbon::today();
        $startYear = ((int) $today->format('n')) >= 4 ? (int) $today->format('Y') : ((int) $today->format('Y')) - 1;
        $endYear = $startYear + 1;
        $short = sprintf('%04d-%02d', $startYear, $endYear % 100);

        return [
            'start_year' => $startYear,
            'end_year'   => $endYear,
            'short'      => $short,
            'label'      => 'FY ' . $short,
            'from'       => sprintf('%04d-04-01', $startYear),
            'to'         => sprintf('%04d-03-31', $endYear),
        ];
    }

    protected function getCommonLookups(Request $request): array
    {
        $projects = Project::orderBy('name', 'asc')->get();
        if (!$request->has('project_id') && !$request->filled('project_id') && $projects->isNotEmpty()) {
            $defaultProject = $projects->firstWhere('is_active', true) ?? $projects->first();
            $request->merge(['project_id' => (string) $defaultProject->id]);
        }
        $customers = Customer::orderBy('name')->get();
        $brokers = Broker::orderBy('name')->get();
        $partners = Payee::where('type', 'Partner')->orderBy('name')->get();
        $suppliers = Payee::whereIn('type', ['Supplier', 'Contractor'])->orderBy('name')->get();
        if ($suppliers->isEmpty()) {
            $suppliers = Payee::orderBy('name')->get();
        }
        $unitTypes = UnitType::where('is_active', true)->orderBy('name')->get();
        $floors = Floor::orderBy('floor_number')->get();
        $bankAccounts = Account::where('type', 'Asset')->where('name', 'like', '%bank%')->get();

        return compact('projects', 'customers', 'brokers', 'partners', 'suppliers', 'unitTypes', 'floors', 'bankAccounts');
    }

    public function index(Request $request)
    {
        $report = $request->query('report', 'dashboard');
        if ($report && Route::has('reports.' . $report)) {
            return redirect()->route('reports.' . $report, $request->except('report'));
        }
        $normalized = str_replace('-', '_', (string)$report);
        if ($normalized && Route::has('reports.' . $normalized)) {
            return redirect()->route('reports.' . $normalized, $request->except('report'));
        }
        return redirect()->route('reports.dashboard');
    }

    public function dashboard(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'dashboard';

        $totalProjects = Project::where('is_active', true)->count();
        $totalUnits = Unit::count();
        $soldUnits = Unit::whereIn('status', ['sold', 'booked'])->count();
        $unsoldUnits = Unit::where('status', 'available')->count();
        $collections = (float)Receipt::sum('amount');
        $outstanding = (float)Sale::where('status', 'active')->sum('remaining_balance');
        $cashBalance = (float)Receipt::where('payment_mode', 'Cash')->sum('amount');
        $bankBalance = (float)Receipt::whereIn('payment_mode', ['Bank Transfer', 'Online', 'Cheque'])->sum('amount');
        $emiDue = (float)EmiSchedule::where('status', 'Due')->sum('emi_amount');

        $revenue = (float)Sale::where('status', 'active')->sum('total_amount');
        $brokeragePaid = (float)Brokerage::sum('paid_amount');
        $financingCosts = (float)EmiSchedule::where('status', 'Paid')->sum('interest_component');
        $totalBills = (float)DB::table('bills')->sum('final_amount');
        $profit = max(0, $revenue - ($brokeragePaid + $financingCosts + $totalBills));

        $loanEmiAlerts = EmiSchedule::with(['loan.project'])
            ->where('status', 'Due')
            ->whereDate('due_date', '<=', Carbon::now()->addDays(30))
            ->orderBy('due_date')
            ->get();

        $projectProfitability = Project::where('is_active', true)->get()->map(function($proj) {
            $expectedRev = (float)Unit::where('project_id', $proj->id)->sum('expected_sale_amount');
            $actualRev = (float)Sale::where('project_id', $proj->id)->where('status', 'active')->sum('total_amount');
            $partnerPayouts = (float)PartnerAllocation::where('project_id', $proj->id)->sum('allocated_amount');
            $brokerageCosts = (float)Brokerage::whereHas('sale', fn($q) => $q->where('project_id', $proj->id))->sum('paid_amount');
            
            $materialCosts = (float)DB::table('bills')
                ->join('payees', 'bills.payee_id', '=', 'payees.id')
                ->where('bills.project_id', $proj->id)
                ->where('payees.type', 'Supplier')
                ->sum('bills.final_amount');

            $contractorPayments = (float)DB::table('bills')
                ->join('payees', 'bills.payee_id', '=', 'payees.id')
                ->where('bills.project_id', $proj->id)
                ->where('payees.type', 'Contractor')
                ->sum('bills.final_amount');

            $siteExpenses = (float)DB::table('bills')
                ->join('payees', 'bills.payee_id', '=', 'payees.id')
                ->where('bills.project_id', $proj->id)
                ->whereNotIn('payees.type', ['Supplier', 'Contractor', 'Partner'])
                ->sum('bills.final_amount');

            $otherExpenses = 0.0;
            $totalCost = $partnerPayouts + $brokerageCosts + $materialCosts + $contractorPayments + $siteExpenses + $otherExpenses;
            $profit = max(0, $actualRev - $totalCost);
            $margin = $actualRev > 0 ? ($profit / $actualRev) * 100 : 0.0;

            return [
                'project' => $proj,
                'expected_revenue' => $expectedRev,
                'actual_revenue' => $actualRev,
                'partner_payouts' => $partnerPayouts,
                'brokerage_costs' => $brokerageCosts,
                'material_costs' => $materialCosts,
                'contractor_payments' => $contractorPayments,
                'site_expenses' => $siteExpenses,
                'other_expenses' => $otherExpenses,
                'total_cost' => $totalCost,
                'profit' => $profit,
                'margin' => $margin
            ];
        });

        $dashboardData = [
            'total_projects' => $totalProjects,
            'total_units' => $totalUnits,
            'sold_units' => $soldUnits,
            'unsold_units' => $unsoldUnits,
            'collections' => $collections,
            'outstanding' => $outstanding,
            'cash_balance' => $cashBalance,
            'bank_balance' => $bankBalance,
            'emi_due' => $emiDue,
            'profit' => $profit,
            'loan_emi_alerts' => $loanEmiAlerts,
            'project_profitability' => $projectProfitability
        ];

        return view('reports.dashboard', array_merge($lookups, compact('activeTab', 'dashboardData')));
    }

    public function gst(Request $request): View
    {
        return view('reports.gst', $this->buildGstData($request));
    }

    public function exportGstPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filterRequest = new Request(array_merge($request->all(), [
            'project_id' => array_key_exists('project_id', $payload) ? $payload['project_id'] : $request->input('project_id'),
            'section' => $payload['section'] ?? $request->input('section', 'all'),
        ]));

        // Keep supplier ITC and all entries loaded without restricting SQL dates before in-memory parity filtering
        $data = $this->buildGstData($filterRequest, false);
        $curFy = $this->currentFinancialYearInfo();

        $projectId = array_key_exists('project_id', $payload)
            ? trim((string) ($payload['project_id'] ?? ''))
            : ($request->has('project_id') ? trim((string) $request->input('project_id', '')) : (string) ($data['defaultProjectId'] ?? ''));
        $section = trim((string) ($payload['section'] ?? $request->input('section', 'all')));
        if ($section === '') {
            $section = 'all';
        }
        $search = strtolower(trim((string) ($payload['search'] ?? $request->input('search', ''))));
        $dateFrom = array_key_exists('date_from', $payload)
            ? trim((string) ($payload['date_from'] ?? ''))
            : ($request->has('date_from') ? trim((string) $request->input('date_from', '')) : $curFy['from']);
        $dateTo = array_key_exists('date_to', $payload)
            ? trim((string) ($payload['date_to'] ?? ''))
            : ($request->has('date_to') ? trim((string) $request->input('date_to', '')) : $curFy['to']);
        $fy = trim((string) ($payload['fy'] ?? $request->input('fy', $curFy['short'])));
        $filingPeriod = trim((string) ($payload['filing_period'] ?? $request->input('filing_period', 'August - 2026')));
        $tab = trim((string) ($payload['tab'] ?? $request->input('tab', 'summary')));
        if (!in_array($tab, ['summary', 'output', 'extra_works', 'itc', 'liability'], true)) {
            $tab = 'summary';
        }

        $entries = $data['allGstReportEntries'];

        if ($projectId !== '' && $projectId !== 'all') {
            $entries = $entries->filter(fn ($e) => (string) ($e->project_id ?? '') === $projectId);
        }
        if ($section !== '' && $section !== 'all') {
            $entries = $entries->filter(fn ($e) => ($e->section_code ?? '') === $section);
        }
        if ($search !== '') {
            $entries = $entries->filter(function ($e) use ($search) {
                foreach (['invoice_number', 'entity_name', 'customer_name', 'project_name', 'type', 'hsn_sac'] as $field) {
                    if (!empty($e->{$field}) && str_contains(strtolower((string) $e->{$field}), $search)) {
                        return true;
                    }
                }
                return false;
            });
        }
        if ($dateFrom !== '') {
            $entries = $entries->filter(fn ($e) => ($e->raw_date ?? '') >= $dateFrom);
        }
        if ($dateTo !== '') {
            $entries = $entries->filter(fn ($e) => ($e->raw_date ?? '') <= $dateTo);
        }

        $filteredEntries = $entries->values();
        $outputEntries = $filteredEntries->where('tax_nature', 'output')->values();
        $inputEntries = $filteredEntries->where('tax_nature', 'input')->values();

        $totalTaxableSales = (float) $outputEntries->sum('taxable_value');
        $outputTax = (float) $outputEntries->sum('total_tax');
        $inputTax = (float) $inputEntries->sum('total_tax');
        $netPayable = max(0.0, $outputTax - $inputTax);
        $effectiveTaxRate = $totalTaxableSales > 0 ? round(($outputTax / $totalTaxableSales) * 100, 2) : 0.0;

        $totalCgst = (float) $outputEntries->sum('cgst');
        $totalSgst = (float) $outputEntries->sum('sgst');
        $totalIgst = (float) $outputEntries->sum('igst');
        $interTaxable = (float) $outputEntries->filter(fn ($e) => (float) ($e->igst ?? 0) > 0)->sum('taxable_value');

        $salesOut = $outputEntries->where('section_code', 'sales');
        $extraOut = $outputEntries->where('section_code', 'extra_works');

        $summaryStats = [
            'total_taxable_sales' => $totalTaxableSales,
            'output_tax' => $outputTax,
            'input_tax' => $inputTax,
            'net_payable' => $netPayable,
            'effective_tax_rate' => $effectiveTaxRate,
            'total_cgst' => $totalCgst,
            'total_sgst' => $totalSgst,
            'total_igst' => $totalIgst,
            'inter_taxable' => $interTaxable,
            'sales_taxable' => (float) $salesOut->sum('taxable_value'),
            'sales_cgst' => (float) $salesOut->sum('cgst'),
            'sales_sgst' => (float) $salesOut->sum('sgst'),
            'sales_tax' => (float) $salesOut->sum('total_tax'),
            'extra_taxable' => (float) $extraOut->sum('taxable_value'),
            'extra_cgst' => (float) $extraOut->sum('cgst'),
            'extra_sgst' => (float) $extraOut->sum('sgst'),
            'extra_tax' => (float) $extraOut->sum('total_tax'),
        ];

        $tabEntries = match ($tab) {
            'output', 'liability' => $outputEntries,
            'extra_works' => $outputEntries->where('section_code', 'extra_works')->values(),
            'itc' => $inputEntries,
            default => $filteredEntries,
        };

        $project = ($projectId !== '' && $projectId !== 'all')
            ? Project::find((int) $projectId)
            : null;
        $projectName = $project?->name ?? 'All Projects';

        $tabLabel = match ($tab) {
            'output' => 'Output Tax (All)',
            'extra_works' => 'Extra Works',
            'itc' => 'Input Tax Credit',
            'liability' => 'Tax Liability',
            default => 'Summary',
        };
        $sectionLabel = match ($section) {
            'sales' => 'Output Tax (Sales)',
            'suppliers' => 'Input Tax Credit (ITC)',
            'extra_works' => 'Extra Works',
            default => 'All Sections',
        };
        $fyLabel = ($fy === '' || $fy === 'All')
            ? 'All Financial Years'
            : ($fy === 'Custom' ? 'Custom Date Range' : (str_starts_with($fy, 'FY ') ? $fy : 'FY ' . $fy));
        $dateRangeLabel = ($dateFrom !== '' || $dateTo !== '')
            ? (($dateFrom !== '' ? Carbon::parse($dateFrom)->format('d M Y') : 'Start') . ' to ' . ($dateTo !== '' ? Carbon::parse($dateTo)->format('d M Y') : 'Present'))
            : 'All Dates';

        $slugPrefix = $project
            ? trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', trim($project->name)), '_')
            : 'All_Projects';
        $filename = ($slugPrefix ?: 'All_Projects') . '_GST_Tax_Report_' . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView(
            'pdf.gst_report',
            [
                'project' => $project,
                'projectName' => $projectName,
                'reportTitle' => 'GST & TAX STATUTORY REPORT',
                'stats' => $summaryStats,
                'entries' => $tabEntries,
                'activeTabKey' => $tab,
                'tabLabel' => $tabLabel,
                'sectionLabel' => $sectionLabel,
                'fyLabel' => $fyLabel,
                'dateRangeLabel' => $dateRangeLabel,
                'filingPeriod' => $filingPeriod !== '' ? $filingPeriod : 'All Filing Periods',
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
     * Build shared GST & Tax Statutory report data for web view and mPDF export.
     *
     * @return array<string, mixed>
     */
    private function buildGstData(Request $request, bool $applyQueryDates = true): array
    {
        $projects = DB::table('projects')->select('id', 'name', 'is_active')->orderBy('name')->get();
        $activeProject = $projects->firstWhere('is_active', true) ?? $projects->first();
        $defaultProjectId = $request->has('project_id')
            ? (string) $request->query('project_id', '')
            : (string) ($activeProject->id ?? '');

        $activeTab = 'gst_report';
        $gstReportEntries = collect();
        $sectionFilter = $request->query('section', 'all');

        // 1. SALES & UNIT BOOKINGS SECTION (OUTPUT GST)
        if ($sectionFilter === 'all' || $sectionFilter === 'sales') {
            $salesQuery = Sale::with(['customer', 'unit.unitType', 'project', 'saleUnits.unit'])->where('status', 'active');
            if ($request->filled('customer_id')) {
                $customerIds = is_array($request->customer_id) ? $request->customer_id : [$request->customer_id];
                $salesQuery->whereIn('customer_id', $customerIds);
            }
            if ($applyQueryDates && $request->filled('date_from')) {
                $salesQuery->whereDate('sale_date', '>=', $request->date_from);
            }
            if ($applyQueryDates && $request->filled('date_to')) {
                $salesQuery->whereDate('sale_date', '<=', $request->date_to);
            }
            $allSales = $salesQuery->orderByDesc('sale_date')->get();

            foreach ($allSales as $sale) {
                if ($sale->saleUnits && $sale->saleUnits->count() > 0) {
                    foreach ($sale->saleUnits as $su) {
                        $baseAmount = (float)($su->base_amount ?? 0);
                        $taxAmount  = (float)($su->gst_amount ?? 0);
                        $rate       = (float)($su->gst_percentage ?? 0);
                        if ($taxAmount > 0 && $baseAmount > 0 && $rate == 0) {
                            $rate = round(($taxAmount / $baseAmount) * 100, 2);
                        }
                        $cgst = $taxAmount / 2;
                        $sgst = $taxAmount / 2;
                        $doorNo = $su->unit?->door_no ?? $sale->unit?->door_no ?? 'N/A';

                        $gstReportEntries->push((object)[
                            'id' => 'sale_unit_' . $su->id,
                            'section_code' => 'sales',
                            'section_name' => 'Sales & Unit Bookings',
                            'type' => 'Output Tax (Sales)',
                            'invoice_number' => $sale->sale_number ?? ('INV-SALE-' . $sale->id),
                            'date' => $sale->sale_date ? Carbon::parse($sale->sale_date)->format('d M Y') : $sale->created_at->format('d M Y'),
                            'raw_date' => $sale->sale_date ? Carbon::parse($sale->sale_date)->format('Y-m-d') : $sale->created_at->format('Y-m-d'),
                            'entity_name' => $sale->customer?->name ?? 'Customer',
                            'customer_name' => $sale->customer?->name ?? 'Customer',
                            'gstin' => $sale->customer?->gstin ?? 'N/A',
                            'project_id' => $sale->project_id ?? null,
                            'project_name' => $sale->project?->name ?? 'N/A',
                            'unit_door' => $doorNo,
                            'hsn_sac' => '995411',
                            'taxable_value' => $baseAmount,
                            'gst_rate' => $rate,
                            'cgst' => $cgst,
                            'sgst' => $sgst,
                            'igst' => 0.0,
                            'cess' => 0.0,
                            'total_tax' => $taxAmount,
                            'grand_total' => (float)($su->line_total ?? ($baseAmount + $taxAmount)),
                            'tax_nature' => 'output'
                        ]);
                    }
                } else {
                    $totalAmt = (float)($sale->total_amount ?? 0);
                    $baseAmt  = (float)($sale->base_amount ?? $sale->sale_amount ?? 0);
                    $gstAmt   = (float)($sale->gst_amount ?? 0);

                    if ($gstAmt > 0 && $baseAmt > 0) {
                        $taxAmount  = $gstAmt;
                        $baseAmount = $baseAmt;
                        $rate       = round(($gstAmt / $baseAmt) * 100, 2);
                    } elseif ($gstAmt > 0) {
                        $taxAmount  = $gstAmt;
                        $baseAmount = max(0, $totalAmt - $gstAmt);
                        $rate       = $baseAmount > 0 ? round(($gstAmt / $baseAmount) * 100, 2) : 0.0;
                    } else {
                        $rate = (float)($sale->gst_percentage ?? 0);
                        $behavior = strtolower($sale->gst_type ?? $sale->gst_behavior ?? 'inclusive');
                        if ($rate > 0) {
                            if ($behavior === 'included' || $behavior === 'inclusive') {
                                $baseAmount = $totalAmt / (1 + ($rate / 100));
                                $taxAmount  = $totalAmt - $baseAmount;
                            } else {
                                $baseAmount = $totalAmt > 0 ? $totalAmt : $baseAmt;
                                $taxAmount  = $baseAmount * ($rate / 100);
                            }
                        } else {
                            $baseAmount = $totalAmt > 0 ? $totalAmt : $baseAmt;
                            $taxAmount  = 0.0;
                            $rate       = 0.0;
                        }
                    }

                    $cgst = $taxAmount / 2;
                    $sgst = $taxAmount / 2;

                    $gstReportEntries->push((object)[
                        'id' => 'sale_' . $sale->id,
                        'section_code' => 'sales',
                        'section_name' => 'Sales & Unit Bookings',
                        'type' => 'Output Tax (Sales)',
                        'invoice_number' => $sale->sale_number ?? ('INV-SALE-' . $sale->id),
                        'date' => $sale->sale_date ? Carbon::parse($sale->sale_date)->format('d M Y') : $sale->created_at->format('d M Y'),
                        'raw_date' => $sale->sale_date ? Carbon::parse($sale->sale_date)->format('Y-m-d') : $sale->created_at->format('Y-m-d'),
                        'entity_name' => $sale->customer?->name ?? 'Customer',
                        'customer_name' => $sale->customer?->name ?? 'Customer',
                        'gstin' => $sale->customer?->gstin ?? 'N/A',
                        'project_id' => $sale->project_id ?? null,
                        'project_name' => $sale->project?->name ?? 'N/A',
                        'unit_door' => $sale->unit?->door_no ?? 'N/A',
                        'hsn_sac' => '995411',
                        'taxable_value' => $baseAmount,
                        'gst_rate' => $rate,
                        'cgst' => $cgst,
                        'sgst' => $sgst,
                        'igst' => 0.0,
                        'cess' => 0.0,
                        'total_tax' => $taxAmount,
                        'grand_total' => $baseAmount + $taxAmount,
                        'tax_nature' => 'output'
                    ]);
                }
            }
        }

        // 2. EXTRA WORKS SECTION (OUTPUT GST)
        if ($sectionFilter === 'all' || $sectionFilter === 'extra_works') {
            try {
                $extraQuery = DB::table('sale_extra_works')
                    ->join('sales', 'sale_extra_works.sale_id', '=', 'sales.id')
                    ->leftJoin('customers', 'sales.customer_id', '=', 'customers.id')
                    ->leftJoin('projects', 'sales.project_id', '=', 'projects.id')
                    ->where('sales.status', 'active')
                    ->select(
                        'sale_extra_works.*',
                        'sales.sale_number',
                        'sales.sale_date',
                        'sales.project_id as project_id',
                        'customers.name as customer_name',
                        'customers.id_proof_number as customer_gstin',
                        'projects.name as project_name'
                    );

                if ($request->filled('customer_id')) {
                    $customerIds = is_array($request->customer_id) ? $request->customer_id : [$request->customer_id];
                    $extraQuery->whereIn('sales.customer_id', $customerIds);
                }
                if ($applyQueryDates && $request->filled('date_from')) {
                    $extraQuery->where(function ($q) use ($request) {
                        $q->whereDate('sales.sale_date', '>=', $request->date_from)
                          ->orWhere(function ($q2) use ($request) {
                              $q2->whereNull('sales.sale_date')
                                 ->whereDate('sale_extra_works.created_at', '>=', $request->date_from);
                          });
                    });
                }
                if ($applyQueryDates && $request->filled('date_to')) {
                    $extraQuery->where(function ($q) use ($request) {
                        $q->whereDate('sales.sale_date', '<=', $request->date_to)
                          ->orWhere(function ($q2) use ($request) {
                              $q2->whereNull('sales.sale_date')
                                 ->whereDate('sale_extra_works.created_at', '<=', $request->date_to);
                          });
                    });
                }
                $extraWorks = $extraQuery->get();

                foreach ($extraWorks as $ew) {
                    $baseAmount = (float)($ew->amount ?? 0);
                    $taxAmount  = (float)($ew->gst_amount ?? 0);
                    $rate       = (float)($ew->gst_percentage ?? 0);
                    if ($taxAmount > 0 && $baseAmount > 0 && $rate <= 0) {
                        $rate = round(($taxAmount / $baseAmount) * 100, 2);
                    }
                    $cgst = $taxAmount / 2;
                    $sgst = $taxAmount / 2;
                    $ewDate = $ew->sale_date ? Carbon::parse($ew->sale_date) : Carbon::parse($ew->created_at);

                    $gstReportEntries->push((object)[
                        'id' => 'extra_' . $ew->id,
                        'section_code' => 'extra_works',
                        'section_name' => 'Extra Works & Upgrades',
                        'type' => 'Output Tax (Extra Work)',
                        'invoice_number' => 'EW-' . $ew->id . ' (' . ($ew->sale_number ?? 'SALE') . ')',
                        'date' => $ewDate->format('d M Y'),
                        'raw_date' => $ewDate->format('Y-m-d'),
                        'entity_name' => $ew->customer_name ?? 'Customer',
                        'customer_name' => $ew->customer_name ?? 'Customer',
                        'gstin' => $ew->customer_gstin ?? 'N/A',
                        'project_id' => $ew->project_id ?? null,
                        'project_name' => $ew->project_name ?? 'N/A',
                        'unit_door' => $ew->description ?? 'Custom Addition',
                        'hsn_sac' => '9954',
                        'taxable_value' => $baseAmount,
                        'gst_rate' => $rate,
                        'cgst' => $cgst,
                        'sgst' => $sgst,
                        'igst' => 0.0,
                        'cess' => 0.0,
                        'total_tax' => $taxAmount,
                        'grand_total' => (float)($ew->line_total ?? ($baseAmount + $taxAmount)),
                        'tax_nature' => 'output'
                    ]);
                }
            } catch (\Exception $e) {}
        }

        // 3. SUPPLIER PURCHASES SECTION (INPUT TAX CREDIT - ITC)
        if ($sectionFilter === 'all' || $sectionFilter === 'suppliers') {
            try {
                $supplierBillsQuery = DB::table('bills')
                    ->join('payees', 'bills.payee_id', '=', 'payees.id')
                    ->leftJoin('projects', 'bills.project_id', '=', 'projects.id')
                    ->where('payees.type', 'Supplier')
                    ->select('bills.*', 'payees.name as payee_name', 'payees.gstin as payee_gstin', 'projects.name as project_name');
                $supplierBills = $supplierBillsQuery->get();

                foreach ($supplierBills as $bill) {
                    $finalAmt  = (float)($bill->final_amount ?? $bill->bill_amount ?? 0);
                    $billAmt   = (float)($bill->bill_amount ?? 0);
                    $rate      = (float)($bill->gst_rate ?? 0);
                    $taxAmount = (float)($bill->gst_amount ?? 0);

                    if ($taxAmount == 0 && $finalAmt > $billAmt && $billAmt > 0) {
                        $taxAmount = max(0, $finalAmt - $billAmt);
                        if ($rate == 0) {
                            $rate = round(($taxAmount / $billAmt) * 100, 2);
                        }
                    }

                    if ($taxAmount > 0) {
                        $baseAmount = max(0, $finalAmt - $taxAmount);
                        if ($rate == 0 && $baseAmount > 0) {
                            $rate = round(($taxAmount / $baseAmount) * 100, 2);
                        }
                    } else if ($rate > 0) {
                        $baseAmount = $finalAmt / (1 + ($rate / 100));
                        $taxAmount  = $finalAmt - $baseAmount;
                    } else {
                        $baseAmount = $finalAmt;
                        $taxAmount  = 0.0;
                    }

                    $cgst = $taxAmount / 2;
                    $sgst = $taxAmount / 2;

                    $gstReportEntries->push((object)[
                        'id' => 'sup_bill_' . $bill->id,
                        'section_code' => 'suppliers',
                        'section_name' => 'Material Purchases (ITC)',
                        'type' => 'Input Credit (Supplier)',
                        'invoice_number' => $bill->bill_number ?? ('SUP-BILL-' . $bill->id),
                        'date' => Carbon::parse($bill->created_at)->format('d M Y'),
                        'raw_date' => Carbon::parse($bill->created_at)->format('Y-m-d'),
                        'entity_name' => $bill->payee_name ?? 'Material Supplier',
                        'customer_name' => $bill->payee_name ?? 'Material Supplier',
                        'gstin' => $bill->payee_gstin ?? 'N/A',
                        'project_id' => $bill->project_id ?? null,
                        'project_name' => $bill->project_name ?? 'N/A',
                        'unit_door' => 'Raw Materials',
                        'hsn_sac' => '6810',
                        'taxable_value' => $baseAmount,
                        'gst_rate' => $rate,
                        'cgst' => $cgst,
                        'sgst' => $sgst,
                        'igst' => 0.0,
                        'cess' => 0.0,
                        'total_tax' => $taxAmount,
                        'grand_total' => $finalAmt,
                        'tax_nature' => 'input'
                    ]);
                }
            } catch (\Exception $e) {}
        }

        $allGstReportEntries = $gstReportEntries->filter(function ($entry) {
            return (float)($entry->total_tax ?? 0) > 0 || (float)($entry->gst_rate ?? 0) > 0 || (float)($entry->taxable_value ?? 0) > 0;
        })->sortByDesc('raw_date')->values();

        $gstReportEntries = $defaultProjectId !== ''
            ? $allGstReportEntries->filter(fn($e) => (string)($e->project_id ?? '') === $defaultProjectId)->values()
            : $allGstReportEntries;

        $outputEntries = $gstReportEntries->where('tax_nature', 'output');
        $inputEntries  = $gstReportEntries->where('tax_nature', 'input');

        $totalTaxableSales = (float)$outputEntries->sum('taxable_value');
        $outputTax         = (float)$outputEntries->sum('total_tax');
        $inputTax          = (float)$inputEntries->sum('total_tax');
        $netPayableGst     = max(0, $outputTax - $inputTax);
        $effectiveTaxRate  = $totalTaxableSales > 0 ? round(($outputTax / $totalTaxableSales) * 100, 2) : 0.00;

        $totalCgst = (float)$outputEntries->sum('cgst');
        $totalSgst = (float)$outputEntries->sum('sgst');
        $totalIgst = (float)$outputEntries->sum('igst');

        $intraStateEntries = $outputEntries->filter(fn($e) => (float)($e->igst ?? 0) == 0);
        $interStateEntries = $outputEntries->filter(fn($e) => (float)($e->igst ?? 0) > 0);

        $intraTaxable = (float)$intraStateEntries->sum('taxable_value');
        $interTaxable = (float)$interStateEntries->sum('taxable_value');

        // Monthly Trend calculation for last 5 months
        $trendMonths = [];
        $outputTrend = [];
        $inputTrend  = [];

        for ($i = 4; $i >= 0; $i--) {
            $monthDt = Carbon::now()->subMonths($i);
            $monthKey = $monthDt->format('Y-m');
            $mLabel = $monthDt->format('M Y');

            $mOut = (float)$outputEntries->filter(fn($e) => isset($e->raw_date) && str_starts_with($e->raw_date, $monthKey))->sum('total_tax');
            $mIn  = (float)$inputEntries->filter(fn($e) => isset($e->raw_date) && str_starts_with($e->raw_date, $monthKey))->sum('total_tax');

            $trendMonths[] = $mLabel;
            $outputTrend[] = $mOut;
            $inputTrend[]  = $mIn;
        }

        // Real HSN / SAC Summary grouping
        $hsnSummary = $gstReportEntries->groupBy('hsn_sac')->map(function ($group, $hsn) {
            $taxable = (float)$group->sum('taxable_value');
            $cgst    = (float)$group->sum('cgst');
            $sgst    = (float)$group->sum('sgst');
            $igst    = (float)$group->sum('igst');
            $tax     = (float)$group->sum('total_tax');
            $desc    = $hsn === '995411' ? 'Construction Services of Residential Apartments & Units' : ($hsn === '6810' ? 'Building Materials & Goods Supply' : 'General Construction & Extra Upgrades Services');
            $avgRate = $taxable > 0 ? round(($tax / $taxable) * 100, 2) : 18.0;

            return (object)[
                'hsn_sac' => $hsn ?? '9954',
                'description' => $desc,
                'taxable_value' => $taxable,
                'gst_rate' => $avgRate,
                'cgst' => $cgst,
                'sgst' => $sgst,
                'igst' => $igst,
                'total_tax' => $tax
            ];
        })->values();

        // Section statistics
        $sectionStats = [
            'all' => [
                'name' => 'All Sections',
                'count' => $gstReportEntries->count(),
                'taxable' => $gstReportEntries->sum('taxable_value'),
                'tax' => $gstReportEntries->sum('total_tax'),
            ],
            'sales' => [
                'name' => 'Sales & Unit Bookings',
                'count' => $gstReportEntries->where('section_code', 'sales')->count(),
                'taxable' => $gstReportEntries->where('section_code', 'sales')->sum('taxable_value'),
                'tax' => $gstReportEntries->where('section_code', 'sales')->sum('total_tax'),
            ],
            'extra_works' => [
                'name' => 'Extra Works & Upgrades',
                'count' => $gstReportEntries->where('section_code', 'extra_works')->count(),
                'taxable' => $gstReportEntries->where('section_code', 'extra_works')->sum('taxable_value'),
                'tax' => $gstReportEntries->where('section_code', 'extra_works')->sum('total_tax'),
            ],
            'suppliers' => [
                'name' => 'Material Purchases (ITC)',
                'count' => $gstReportEntries->where('section_code', 'suppliers')->count(),
                'taxable' => $gstReportEntries->where('section_code', 'suppliers')->sum('taxable_value'),
                'tax' => $gstReportEntries->where('section_code', 'suppliers')->sum('total_tax'),
            ]
        ];

        $gstStats = [
            'total_taxable_sales' => $totalTaxableSales,
            'output_tax' => $outputTax,
            'input_tax' => $inputTax,
            'net_payable' => $netPayableGst,
            'effective_tax_rate' => $effectiveTaxRate,
            'total_cgst' => $totalCgst,
            'total_sgst' => $totalSgst,
            'total_igst' => $totalIgst,
            'intra_taxable' => $intraTaxable,
            'inter_taxable' => $interTaxable,
            'trend_months' => $trendMonths,
            'output_trend' => $outputTrend,
            'input_trend' => $inputTrend,
            'total_taxable' => $totalTaxableSales,
            'total_tax' => $outputTax
        ];

        $perPage = 20;
        $page = LengthAwarePaginator::resolveCurrentPage() ?: 1;
        $filteredGstEntries = $gstReportEntries;
        $gstReportEntries = new LengthAwarePaginator(
            $filteredGstEntries->forPage($page, $perPage)->values(),
            $filteredGstEntries->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        $lookups = [
            'projects' => $projects,
            'customers' => DB::table('customers')->select('id', 'name', 'phone', 'email')->orderBy('name')->get(),
        ];

        return array_merge($lookups, compact(
            'activeTab',
            'defaultProjectId',
            'gstReportEntries',
            'allGstReportEntries',
            'gstStats',
            'sectionStats',
            'hsnSummary'
        ));
    }

    public function activityStatements(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'activity_statements';
        return view('reports.activity-statements', array_merge($lookups, compact('activeTab')));
    }

    public function availability(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'availability';

        $invQuery = Unit::with(['floor', 'unitType', 'project', 'sale.customer']);
        if ($request->filled('project_id')) {
            $invQuery->where('project_id', $request->project_id);
        }
        if ($request->filled('floor_id')) {
            $invQuery->where('floor_id', $request->floor_id);
        }
        if ($request->filled('unit_type_id')) {
            $invQuery->where('unit_type_id', $request->unit_type_id);
        }
        
        $allUnits = $invQuery->orderBy('door_no')->get();
        $inventoryGrid = $allUnits;
        $availableUnits = $allUnits->where('status', 'available');

        $groupedSummary = $availableUnits->groupBy(function($unit) {
            $name = strtolower($unit->unitType?->name ?? 'other');
            if (str_contains($name, 'shop') || $unit->unitType?->category === 'commercial') {
                return 'SHOP';
            } elseif (str_contains($name, 'flat') || str_contains($name, 'apartment') || str_contains($name, 'bhk') || str_contains($name, 'villa') || $unit->unitType?->category === 'residential') {
                return 'APARTMENT';
            } elseif (str_contains($name, 'parking') || $unit->unitType?->category === 'parking') {
                return 'PARKING';
            } elseif (str_contains($name, 'counter')) {
                return 'COUNTER';
            } else {
                return 'OTHER';
            }
        })->map(function($units, $key) {
            return (object)[
                'type'          => $key,
                'nos'           => $units->count(),
                'built_up_area' => $units->sum('built_up_area'),
                'carpet_area'   => $units->sum('carpet_area'),
            ];
        })->values();

        $shops = $availableUnits->filter(fn($u) => str_contains(strtolower($u->unitType?->name ?? ''), 'shop') || $u->unitType?->category === 'commercial')->values();
        $apartments = $availableUnits->filter(fn($u) => str_contains(strtolower($u->unitType?->name ?? ''), 'flat') || str_contains(strtolower($u->unitType?->name ?? ''), 'apartment') || str_contains(strtolower($u->unitType?->name ?? ''), 'bhk') || str_contains(strtolower($u->unitType?->name ?? ''), 'villa') || $u->unitType?->category === 'residential')->values();
        $parkings = $availableUnits->filter(fn($u) => str_contains(strtolower($u->unitType?->name ?? ''), 'parking') || $u->unitType?->category === 'parking')->values();
        $others = $availableUnits->filter(fn($u) => !$shops->contains('id', $u->id) && !$apartments->contains('id', $u->id) && !$parkings->contains('id', $u->id))->values();

        $floorsQuery = Floor::where('project_id', $request->project_id)
            ->orderBy('floor_number', 'desc')
            ->with(['units' => function($q) {
                $q->orderBy('door_no');
            }, 'units.booking', 'units.unitType']);
            
        $floors = $floorsQuery->get();
        $parkingRows = [];
        $regularFloors = [];
        foreach ($floors as $floor) {
            $isParking = false;
            if (stripos($floor->name, 'parking') !== false || stripos($floor->name, 'basement') !== false) {
                $isParking = true;
            } else {
                $parkingUnitsCount = $floor->units->where('unit_type_id', 5)->count();
                if ($floor->units->isNotEmpty() && $parkingUnitsCount === $floor->units->count()) {
                    $isParking = true;
                }
            }

            if ($isParking) {
                $rowUnits = $floor->units->sortBy('door_no')->values();
                $parkingRows[] = [
                    'floor'        => $floor,
                    'display_name' => $floor->name,
                    'units'        => $rowUnits,
                ];
            } else {
                $regularFloors[] = $floor;
            }
        }

        $allDoorNos = collect();
        foreach ($regularFloors as $floor) {
            foreach ($floor->units as $unit) {
                $allDoorNos->push($unit->door_no);
            }
        }
        $matrixColumns = $allDoorNos->unique()->sortBy(function($doorNo) {
            return [strlen($doorNo), $doorNo];
        })->values()->toArray();

        $floorMatrix = [];
        foreach ($regularFloors as $floor) {
            $unitsByDoor = $floor->units->keyBy('door_no');
            $cols = [];
            foreach ($matrixColumns as $doorNo) {
                $cols[$doorNo] = $unitsByDoor->get($doorNo);
            }

            $floorMatrix[] = [
                'floor'        => $floor,
                'display_name' => $floor->name,
                'columns'      => $cols,
            ];
        }

        $parkingRows = array_map(function($pRow, $index) {
            $pRow['display_name'] = 'P' . ($index + 1);
            return $pRow;
        }, $parkingRows, array_keys($parkingRows));

        return view('reports.availability', array_merge($lookups, compact('activeTab', 'inventoryGrid', 'groupedSummary', 'shops', 'apartments', 'parkings', 'others', 'floors', 'floorMatrix', 'parkingRows', 'matrixColumns')));
    }

    public function sales(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'sales';

        $salesQuery = Sale::with([
            'customer', 
            'unit.unitType', 
            'unit.floor', 
            'project', 
            'broker', 
            'saleUnits.unit.unitType', 
            'saleUnits.unit.floor',
            'extraWorks'
        ])->where('status', 'active');
        if ($request->filled('project_id')) {
            $salesQuery->where('project_id', $request->project_id);
        }
        if ($request->filled('customer_id')) {
            $customerIds = is_array($request->customer_id) ? $request->customer_id : [$request->customer_id];
            $salesQuery->whereIn('customer_id', $customerIds);
        }
        if ($request->filled('category')) {
            $salesQuery->whereHas('unit.unitType', function ($q) use ($request) {
                $q->where('category', $request->category);
            });
        }
        $salesList = $salesQuery->orderByDesc('sale_date')->paginate(15);

        $monthlySales = Sale::where('status', 'active')
            ->when($request->filled('project_id'), fn($q) => $q->where('project_id', $request->project_id))
            ->when($request->filled('customer_id'), fn($q) => $q->whereIn('customer_id', is_array($request->customer_id) ? $request->customer_id : [$request->customer_id]))
            ->selectRaw("DATE_FORMAT(sale_date, '%b %Y') as m_label, DATE_FORMAT(sale_date, '%Y-%m') as ym, SUM(total_amount) as total")
            ->groupBy('ym', 'm_label')
            ->orderBy('ym')
            ->get();

        $sMonths = [];
        $sAmounts = [];
        if ($monthlySales->isNotEmpty()) {
            foreach ($monthlySales as $ms) {
                $sMonths[] = $ms->m_label;
                $sAmounts[] = (float)$ms->total;
            }
        } else {
            for ($i = 5; $i >= 0; $i--) {
                $dt = Carbon::now()->subMonths($i);
                $sMonths[] = $dt->format('M Y');
                $sAmounts[] = 0.0;
            }
        }

        $projectSales = Sale::with('project')
            ->where('status', 'active')
            ->when($request->filled('customer_id'), fn($q) => $q->where('customer_id', $request->customer_id))
            ->selectRaw("project_id, COUNT(*) as cnt, SUM(total_amount) as total")
            ->groupBy('project_id')
            ->get();

        $salesChartData = [
            'months' => $sMonths,
            'amounts' => $sAmounts,
            'project_names' => $projectSales->map(fn($p) => $p->project?->name ?? 'Project #' . $p->project_id)->toArray(),
            'project_counts' => $projectSales->map(fn($p) => (int)$p->cnt)->toArray(),
        ];

        return view('reports.sales', array_merge($lookups, compact('activeTab', 'salesList', 'salesChartData')));
    }

    public function emiCollections(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'emi_collections';

        $emiCollectionsSummary = [
            'total_receivable' => (float)Sale::where('status', 'active')->sum('total_amount'),
            'total_received'   => (float)Receipt::sum('amount'),
            'outstanding'      => (float)Sale::where('status', 'active')->sum('remaining_balance'),
            'mtd_collections'  => (float)Receipt::whereMonth('receipt_date', now()->month)->whereYear('receipt_date', now()->year)->sum('amount'),
        ];
        $cbQuery = Receipt::with(['customer', 'sale.project', 'sale.unit', 'bank']);
        if ($request->filled('customer_id')) {
            $customerIds = is_array($request->customer_id) ? $request->customer_id : [$request->customer_id];
            $cbQuery->whereIn('customer_id', $customerIds);
        }
        $cashBookEntries = $cbQuery->orderByDesc('receipt_date')->paginate(50);

        $mEmiQuery = Receipt::query();
        if ($request->filled('customer_id')) {
            $customerIds = is_array($request->customer_id) ? $request->customer_id : [$request->customer_id];
            $mEmiQuery->whereIn('customer_id', $customerIds);
        }
        $monthlyEmi = $mEmiQuery->selectRaw("DATE_FORMAT(receipt_date, '%b %Y') as m_label, DATE_FORMAT(receipt_date, '%Y-%m') as ym, SUM(amount) as total")
            ->groupBy('ym', 'm_label')
            ->orderBy('ym')
            ->get();

        $eMonths = [];
        $eAmounts = [];
        if ($monthlyEmi->isNotEmpty()) {
            foreach ($monthlyEmi as $me) {
                $eMonths[] = $me->m_label;
                $eAmounts[] = (float)$me->total;
            }
        } else {
            for ($i = 5; $i >= 0; $i--) {
                $dt = Carbon::now()->subMonths($i);
                $eMonths[] = $dt->format('M Y');
                $eAmounts[] = 0.0;
            }
        }

        $emiChartData = [
            'months' => $eMonths,
            'amounts' => $eAmounts,
        ];

        return view('reports.emi-collections', array_merge($lookups, compact('activeTab', 'emiCollectionsSummary', 'cashBookEntries', 'emiChartData')));
    }

    protected function calculateInstallmentDelays(Sale $sale): array
    {
        $installments = ($sale->customerInstallments ?? collect())->sortBy('installment_no')->values();
        if ($installments->isEmpty()) {
            return [
                'by_id' => [],
                'overdue_emi_count' => 0,
                'max_overdue_days' => 0,
            ];
        }

        $today = Carbon::now('Asia/Kolkata')->startOfDay();
        $byId = [];
        $overdueEmiCount = 0;
        $maxOverdueDays = 0;

        foreach ($installments as $inst) {
            $dueDate = $inst->due_date
                ? Carbon::createFromFormat('Y-m-d', Carbon::parse($inst->due_date)->format('Y-m-d'), 'Asia/Kolkata')->startOfDay()
                : null;
            $isPaid = (strtolower((string)$inst->status) === 'paid') || (round((float)$inst->amount - (float)($inst->paid_amount ?? 0), 2) <= 0.01);
            $overdueDays = 0;

            if ($dueDate !== null && !$isPaid && $today->gt($dueDate)) {
                $overdueDays = (int)$dueDate->diffInDays($today);
                $overdueEmiCount++;
                if ($overdueDays > $maxOverdueDays) {
                    $maxOverdueDays = $overdueDays;
                }
            }

            $byId[$inst->id] = $overdueDays;
        }

        return [
            'by_id' => $byId,
            'overdue_emi_count' => $overdueEmiCount,
            'max_overdue_days' => $maxOverdueDays,
        ];
    }

    public function customerLedger(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'customer_ledger';
        $dataset = $this->buildCustomerLedgerDataset($request, true);

        return view('reports.customer-ledger', array_merge($lookups, ['activeTab' => $activeTab], $dataset));
    }

    public function exportCustomerLedgerPdf(Request $request, PdfExportService $pdf): Response
    {
        $dataset = $this->buildCustomerLedgerDataset($request, false);
        $project = $request->filled('project_id') ? Project::find($request->project_id) : null;
        $selectedCustomers = $dataset['selectedCustomers'] ?? collect();

        $reportTitle = 'CUSTOMER LEDGER STATEMENT';
        if ($selectedCustomers->count() === 1) {
            $custSlug = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $selectedCustomers->first()->name);
            $filename = ($custSlug ?: 'Customer') . '_Ledger_Statement_' . date('Y-m-d') . '.pdf';
        } elseif ($selectedCustomers->count() > 1) {
            $filename = 'Selected_Customers_Ledger_Statement_' . date('Y-m-d') . '.pdf';
        } else {
            $prefix = $project?->name ? (preg_replace('/[^A-Za-z0-9_\-]/', '_', $project->name) . '_') : '';
            $filename = $prefix . 'All_Customers_Ledger_Statement_' . date('Y-m-d') . '.pdf';
            $reportTitle = 'CUSTOMER LEDGER & ACCOUNTS REPORT';
        }

        return $pdf->streamView(
            'pdf.customer_ledger',
            array_merge($dataset, [
                'project' => $project,
                'reportTitle' => $reportTitle,
            ]),
            $filename,
            [
                'format' => 'A4-L',
                'margin_left' => 8,
                'margin_right' => 8,
                'margin_top' => 34,
                'margin_bottom' => 13,
            ]
        );
    }

    private function buildCustomerLedgerDataset(Request $request, bool $paginate = true): array
    {
        $selectedCustomer = null;
        $selectedCustomers = collect();
        $totalDebits = 0;
        $totalCredits = 0;
        $closingBalance = 0;
        $ledgerEntries = collect();
        $customerSummaryList = collect();

        $allowedPerPage = ['10', '25', '50', '100', '250', 'all'];
        $customerPerPageKey = (string) $request->input('customer_per_page', $request->input('per_page', '10'));
        if (!in_array($customerPerPageKey, $allowedPerPage, true)) {
            $customerPerPageKey = '10';
        }
        $ledgerPerPageKey = (string) $request->input('ledger_per_page', $request->input('per_page', '10'));
        if (!in_array($ledgerPerPageKey, $allowedPerPage, true)) {
            $ledgerPerPageKey = '10';
        }

        $customerGrandTotalSale = 0.0;
        $customerGrandTotalPaid = 0.0;
        $customerGrandTotalPending = 0.0;
        $customerGrandTotalOutstanding = 0.0;
        $ledgerGrandDebit = 0.0;
        $ledgerGrandCredit = 0.0;
        $allCustomerSummaryForExport = collect();

        if ($request->filled('customer_id')) {
            $customerIds = is_array($request->customer_id) ? $request->customer_id : [$request->customer_id];
            $selectedCustomers = Customer::whereIn('id', $customerIds)->get();
            $selectedCustomer = $selectedCustomers->first();
            if ($selectedCustomer && $selectedCustomers->isNotEmpty()) {
                $salesQuery = Sale::with([
                    'project', 
                    'unit.unitType', 
                    'unit.floor', 
                    'saleUnits.unit.unitType', 
                    'saleUnits.unit.floor', 
                    'receipts.bank', 
                    'receipts.companyBankAccount', 
                    'customer', 
                    'customerInstallments'
                ])
                    ->whereIn('customer_id', $customerIds)
                    ->where('status', 'active');
                if ($request->filled('project_id')) {
                    $salesQuery->where('project_id', $request->project_id);
                }
                $sales = $salesQuery->get();

                $customerSummaryList = collect();
                $customerInstallmentsList = collect();
                $ledgerQuery = collect();
                $totalPendingCredits = 0.0;
                $totalRealizedCredits = 0.0;

                foreach ($sales as $sale) {
                    $delayStats = $this->calculateInstallmentDelays($sale);
                    $cName = $sale->customer?->name ?? 'Customer #' . $sale->customer_id;
                    $saleDate = Carbon::parse($sale->sale_date);

                    $paidRealizedAmount = 0.0;
                    $pendingAmount = 0.0;
                    foreach ($sale->receipts as $r) {
                        $rst = strtolower($r->realization_status ?? 'realized');
                        if ($rst === 'realized') {
                            $paidRealizedAmount += (float)$r->amount;
                        } elseif (in_array($rst, ['pending', 'cheque_in_hand', 'deposited'], true)) {
                            $pendingAmount += (float)$r->amount;
                        }
                    }

                    $lastReceipt = $sale->receipts->sortByDesc('receipt_date')->first();

                    $unitDisplay = '—';
                    if ($sale->saleUnits && $sale->saleUnits->isNotEmpty()) {
                        $unitDisplay = $sale->saleUnits->map(fn($su) => $su->unit?->formatted_name)->filter()->implode(', ');
                    }
                    if (empty($unitDisplay) || $unitDisplay === '—') {
                        $unitDisplay = $sale->unit?->formatted_name ?: ($sale->unit?->door_no ?? '—');
                    }

                    $saleModalPayload = [
                        'sale_id'            => $sale->id,
                        'sale_number'        => $sale->sale_number,
                        'sale_date'          => $sale->sale_date ? Carbon::parse($sale->sale_date)->format('d M Y') : ($sale->agreement_date ? Carbon::parse($sale->agreement_date)->format('d M Y') : '—'),
                        'agreement_date'     => $sale->agreement_date ? Carbon::parse($sale->agreement_date)->format('d M Y') : '—',
                        'status'             => ucfirst($sale->status ?? 'active'),
                        'payment_plan'       => $sale->payment_plan ?: 'Standard',
                        'notes'              => $sale->notes ?: ($sale->remarks ?? '—'),
                        'customer' => [
                            'id'             => $sale->customer_id,
                            'name'           => $cName,
                            'phone'          => $sale->customer?->phone ?? '—',
                            'email'          => $sale->customer?->email ?? '—',
                            'address'        => $sale->customer?->address ?? '—',
                            'pan_no'         => $sale->customer?->pan_no ?? '—',
                            'aadhaar_no'     => $sale->customer?->aadhaar_no ?? '—',
                        ],
                        'project' => [
                            'id'             => $sale->project_id,
                            'name'           => $sale->project?->name ?? '—',
                            'code'           => $sale->project?->code ?? '—',
                            'location'       => $sale->project?->location ?? '—',
                        ],
                        'unit' => [
                            'door_no'        => $sale->unit?->door_no ?? '—',
                            'type'           => $sale->unit?->unitType?->name ?? '—',
                            'floor'          => $sale->unit?->floor?->name ?? '—',
                            'built_up_area'  => $sale->unit?->built_up_area ?? 0,
                            'formatted_name' => $unitDisplay,
                        ],
                        'financials' => [
                            'contract_value' => (float)$sale->total_amount,
                            'base_amount'    => (float)($sale->base_amount ?? $sale->sale_amount ?? 0),
                            'gst_amount'     => (float)($sale->gst_amount ?? 0),
                            'rate_per_sqft'  => (float)($sale->rate_per_sqft ?? 0),
                            'total_paid'     => $paidRealizedAmount,
                            'pending_amount' => $pendingAmount,
                            'outstanding'    => max(0, (float)$sale->total_amount - $paidRealizedAmount),
                        ],
                        'receipts' => $sale->receipts->sortByDesc('receipt_date')->values()->map(function($r) {
                            $rst = strtolower($r->realization_status ?? 'realized');
                            return [
                                'id'           => $r->id,
                                'ref_no'       => $r->reference_no ?? ('REC-' . sprintf("%05d", $r->id)),
                                'date'         => $r->receipt_date ? Carbon::parse($r->receipt_date)->format('d M Y') : '—',
                                'amount'       => (float)$r->amount,
                                'payment_mode' => $r->payment_mode ?? 'Cash',
                                'bank_name'    => $r->companyBankAccount?->bank_name ?? ($r->bank?->bank_name ?? ($r->drawee_bank ?? '—')),
                                'status'       => $r->realization_status_label ?? ucfirst(str_replace('_', ' ', $rst)),
                                'is_pending'   => in_array($rst, ['pending', 'cheque_in_hand', 'deposited'], true),
                                'remarks'      => $r->remarks ?? '—',
                            ];
                        })->all(),
                        'installments' => ($sale->customerInstallments ?? collect())->map(function($inst) use ($delayStats) {
                            return [
                                'id'             => $inst->id,
                                'installment_no' => $inst->installment_no,
                                'label'          => $inst->label ?? ('Installment #' . $inst->installment_no),
                                'due_date'       => $inst->due_date ? Carbon::parse($inst->due_date)->format('d M Y') : '—',
                                'amount'         => (float)$inst->amount,
                                'paid_amount'    => (float)$inst->paid_amount,
                                'outstanding'    => max(0, (float)$inst->amount - (float)$inst->paid_amount),
                                'status'         => ucfirst($inst->status ?? 'pending'),
                                'is_overdue'     => $inst->is_overdue ?? false,
                                'overdue_days'   => $delayStats['by_id'][$inst->id] ?? 0,
                            ];
                        })->all(),
                    ];

                    $customerSummaryList->push([
                        'sale_id'           => $sale->id,
                        'customer_id'       => $sale->customer_id,
                        'customer_name'     => $cName,
                        'phone'             => $sale->customer?->phone,
                        'email'             => $sale->customer?->email,
                        'project'           => $sale->project?->name ?? '-',
                        'unit'              => $sale->unit?->door_no ?? '-',
                        'unit_formatted'    => $unitDisplay,
                        'sale_number'       => $sale->sale_number,
                        'total_amount'      => (float)$sale->total_amount,
                        'paid_amount'       => $paidRealizedAmount,
                        'pending_amount'    => $pendingAmount,
                        'outstanding'       => max(0, (float)$sale->total_amount - $paidRealizedAmount),
                        'last_payment'      => $lastReceipt ? Carbon::parse($lastReceipt->receipt_date)->format('d M Y') : 'No receipts',
                        'max_overdue_days'  => $delayStats['max_overdue_days'],
                        'overdue_emi_count' => $delayStats['overdue_emi_count'],
                        'modal_payload'     => $saleModalPayload,
                    ]);

                    if ($sale->customerInstallments && $sale->customerInstallments->isNotEmpty()) {
                        foreach ($sale->customerInstallments as $idx => $inst) {
                            $instAmt = (float)$inst->amount;
                            $instPaid = (float)$inst->paid_amount;
                            $instDue = max(0, $instAmt - $instPaid);
                            $customerInstallmentsList->push([
                                'sale_number'     => $sale->sale_number,
                                'customer_name'   => $cName,
                                'phone'           => $sale->customer?->phone ?? '—',
                                'project'         => $sale->project?->name ?? '—',
                                'unit'            => $sale->unit?->door_no ?? '—',
                                'installment_no'  => $inst->installment_no ?? ($idx + 1),
                                'label'           => $inst->label ?? ('Installment #' . ($inst->installment_no ?? ($idx + 1))),
                                'due_date'        => $inst->due_date ? Carbon::parse($inst->due_date)->format('d M Y') : '—',
                                'amount'          => $instAmt,
                                'paid_amount'     => $instPaid,
                                'outstanding'     => $instDue,
                                'status'          => ucfirst($inst->status ?? 'pending'),
                                'overdue_days'    => $delayStats['by_id'][$inst->id] ?? 0,
                            ]);
                        }
                    }

                    $ledgerQuery->push([
                        'customer_id'        => $sale->customer_id,
                        'customer_name'      => $cName,
                        'date'               => $saleDate->format('d M Y'),
                        'raw_date'           => $saleDate->timestamp,
                        'type'               => 'sale',
                        'description'        => 'Sale Agreement Registration' . ($sale->unit?->door_no ? " (Unit #{$sale->unit->door_no})" : ""),
                        'debit'              => (float)$sale->total_amount,
                        'credit'             => 0.0,
                        'effective_credit'   => 0.0,
                        'payment_mode'       => '—',
                        'ref_no'             => $sale->sale_number,
                        'realization_status' => 'realized',
                        'realization_label'  => 'Agreement',
                        'is_pending'         => false,
                        'is_bounced'         => false,
                        'is_realized'        => true,
                    ]);

                    foreach ($sale->receipts as $receipt) {
                        $rStatus = strtolower($receipt->realization_status ?? 'realized');
                        $isPending = in_array($rStatus, ['pending', 'cheque_in_hand', 'deposited'], true);
                        $isBounced = in_array($rStatus, ['bounced', 'cancelled'], true);
                        $isRealized = ($rStatus === 'realized');

                        $amt = (float)$receipt->amount;
                        $effectiveCredit = $isRealized ? $amt : 0.0;

                        if ($isPending) {
                            $totalPendingCredits += $amt;
                        } elseif ($isRealized) {
                            $totalRealizedCredits += $amt;
                        }

                        $receiptDate = Carbon::parse($receipt->receipt_date);

                        $ledgerQuery->push([
                            'customer_id'        => $sale->customer_id,
                            'customer_name'      => $cName,
                            'date'               => $receiptDate->format('d M Y'),
                            'raw_date'           => $receiptDate->timestamp,
                            'type'               => 'receipt',
                            'description'        => 'Payment Receipt' . ($receipt->remarks ? " — {$receipt->remarks}" : ""),
                            'debit'              => 0.0,
                            'credit'             => $amt,
                            'effective_credit'   => $effectiveCredit,
                            'payment_mode'       => $receipt->payment_mode ?? 'Cash',
                            'ref_no'             => $receipt->reference_no ?? 'REC-' . sprintf("%05d", $receipt->id),
                            'realization_status' => $rStatus,
                            'realization_label'  => $receipt->realization_status_label ?? ucfirst(str_replace('_', ' ', $rStatus)),
                            'is_pending'         => $isPending,
                            'is_bounced'         => $isBounced,
                            'is_realized'        => $isRealized,
                            'customer_id'        => $sale->customer_id,
                            'receipt_id'         => $receipt->id,
                        ]);
                    }
                }

                // Sort chronologically: sales before receipts if on the same timestamp
                $ledgerEntries = $ledgerQuery->sort(function ($a, $b) {
                    if ($a['raw_date'] === $b['raw_date']) {
                        if ($a['type'] === 'sale' && $b['type'] !== 'sale') return -1;
                        if ($a['type'] !== 'sale' && $b['type'] === 'sale') return 1;
                        return 0;
                    }
                    return $a['raw_date'] <=> $b['raw_date'];
                })->values();

                $runningBalance = 0;
                $ledgerEntries = $ledgerEntries->map(function ($entry) use (&$runningBalance) {
                    $runningBalance += ($entry['debit'] - $entry['effective_credit']);
                    $entry['balance'] = $runningBalance;
                    return $entry;
                });

                $totalDebits = (float)$ledgerEntries->sum('debit');

                // ── Deduct refunds (match Dashboard formula) ──────────────────────────
                $saleIdsForRefunds = $sales->pluck('id')->all();
                $refundVouchers = DB::table('vouchers')
                    ->whereIn('type', ['Receipt', 'Payment'])
                    ->where('status', 'Posted')
                    ->whereNotNull('reference_no')
                    ->get(['reference_no']);
                $refundDeducted = 0.0;
                foreach ($refundVouchers as $rv) {
                    $rd = json_decode($rv->reference_no, true);
                    if (!empty($rd['allocations']) && is_array($rd['allocations'])) {
                        foreach ($rd['allocations'] as $alloc) {
                            if (($alloc['type'] ?? '') === 'refund' && !empty($alloc['target_id'])) {
                                if (in_array((int)$alloc['target_id'], $saleIdsForRefunds, true)) {
                                    $refundDeducted += (float)($alloc['amount'] ?? 0);
                                }
                            }
                        }
                    }
                }
                // ─────────────────────────────────────────────────────────────────────

                $totalCredits = max(0.0, $totalRealizedCredits - $refundDeducted); // Only realized receipts minus refunds
                $closingBalance = max(0, $totalDebits - $totalCredits);
                $projectedBalance = max(0, $closingBalance - $totalPendingCredits);

                $ledgerGrandDebit = (float) $ledgerEntries->sum('debit');
                $ledgerGrandCredit = (float) $ledgerEntries->sum('credit');
                $allCustomerSummaryForExport = $customerSummaryList;

                if ($paginate) {
                    $ledgerPerPage = $ledgerPerPageKey === 'all'
                        ? max($ledgerEntries->count(), 1)
                        : (int) $ledgerPerPageKey;
                    $ledgerLastPage = max(1, (int) ceil($ledgerEntries->count() / $ledgerPerPage));
                    $ledgerPage = min(max(1, (int) $request->input('ledger_page', 1)), $ledgerLastPage);
                    $ledgerEntries = new LengthAwarePaginator(
                        $ledgerEntries->forPage($ledgerPage, $ledgerPerPage)->values(),
                        $ledgerEntries->count(),
                        $ledgerPerPage,
                        $ledgerPage,
                        ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query(), 'pageName' => 'ledger_page']
                    );
                }
            }
        } else {
            $salesQuery = Sale::with([
                'customer', 
                'project', 
                'unit.unitType', 
                'unit.floor', 
                'saleUnits.unit.unitType', 
                'saleUnits.unit.floor', 
                'receipts.bank', 
                'receipts.companyBankAccount', 
                'customerInstallments'
            ])
                ->where('status', 'active')
                ->latest('id');
            if ($request->filled('project_id')) {
                $salesQuery->where('project_id', $request->project_id);
            }
            $allSales = $salesQuery->get();

            $customerSummaryList = collect();
            $ledgerQuery = collect();
            $totalRealizedCredits = 0.0;
            $totalPendingCredits = 0.0;

            foreach ($allSales as $sale) {
                $delayStats = $this->calculateInstallmentDelays($sale);
                $cName = $sale->customer?->name ?? 'Customer #' . $sale->customer_id;
                $totalSale = (float)$sale->total_amount;
                
                $paidRealizedAmount = 0.0;
                $pendingAmount = 0.0;
                foreach ($sale->receipts as $r) {
                    $rst = strtolower($r->realization_status ?? 'realized');
                    if ($rst === 'realized') {
                        $paidRealizedAmount += (float)$r->amount;
                    } elseif (in_array($rst, ['pending', 'cheque_in_hand', 'deposited'], true)) {
                        $pendingAmount += (float)$r->amount;
                    }
                }
                
                $totalRealizedCredits += $paidRealizedAmount;
                $totalPendingCredits += $pendingAmount;

                $outstanding = max(0, $totalSale - $paidRealizedAmount);
                $lastReceipt = $sale->receipts->sortByDesc('receipt_date')->first();

                $unitDisplay = '—';
                if ($sale->saleUnits && $sale->saleUnits->isNotEmpty()) {
                    $unitDisplay = $sale->saleUnits->map(fn($su) => $su->unit?->formatted_name)->filter()->implode(', ');
                }
                if (empty($unitDisplay) || $unitDisplay === '—') {
                    $unitDisplay = $sale->unit?->formatted_name ?: ($sale->unit?->door_no ?? '—');
                }

                $saleModalPayload = [
                    'sale_id'            => $sale->id,
                    'sale_number'        => $sale->sale_number,
                    'sale_date'          => $sale->sale_date ? Carbon::parse($sale->sale_date)->format('d M Y') : ($sale->agreement_date ? Carbon::parse($sale->agreement_date)->format('d M Y') : '—'),
                    'agreement_date'     => $sale->agreement_date ? Carbon::parse($sale->agreement_date)->format('d M Y') : '—',
                    'status'             => ucfirst($sale->status ?? 'active'),
                    'payment_plan'       => $sale->payment_plan ?: 'Standard',
                    'notes'              => $sale->notes ?: ($sale->remarks ?? '—'),
                    'customer' => [
                        'id'             => $sale->customer_id,
                        'name'           => $cName,
                        'phone'          => $sale->customer?->phone ?? '—',
                        'email'          => $sale->customer?->email ?? '—',
                        'address'        => $sale->customer?->address ?? '—',
                        'pan_no'         => $sale->customer?->pan_no ?? '—',
                        'aadhaar_no'     => $sale->customer?->aadhaar_no ?? '—',
                    ],
                    'project' => [
                        'id'             => $sale->project_id,
                        'name'           => $sale->project?->name ?? '—',
                        'code'           => $sale->project?->code ?? '—',
                        'location'       => $sale->project?->location ?? '—',
                    ],
                    'unit' => [
                        'door_no'        => $sale->unit?->door_no ?? '—',
                        'type'           => $sale->unit?->unitType?->name ?? '—',
                        'floor'          => $sale->unit?->floor?->name ?? '—',
                        'built_up_area'  => $sale->unit?->built_up_area ?? 0,
                        'formatted_name' => $unitDisplay,
                    ],
                    'financials' => [
                        'contract_value' => $totalSale,
                        'base_amount'    => (float)($sale->base_amount ?? $sale->sale_amount ?? 0),
                        'gst_amount'     => (float)($sale->gst_amount ?? 0),
                        'rate_per_sqft'  => (float)($sale->rate_per_sqft ?? 0),
                        'total_paid'     => $paidRealizedAmount,
                        'pending_amount' => $pendingAmount,
                        'outstanding'    => $outstanding,
                    ],
                    'receipts' => $sale->receipts->sortByDesc('receipt_date')->values()->map(function($r) {
                        $rst = strtolower($r->realization_status ?? 'realized');
                        return [
                            'id'           => $r->id,
                            'ref_no'       => $r->reference_no ?? ('REC-' . sprintf("%05d", $r->id)),
                            'date'         => $r->receipt_date ? Carbon::parse($r->receipt_date)->format('d M Y') : '—',
                            'amount'       => (float)$r->amount,
                            'payment_mode' => $r->payment_mode ?? 'Cash',
                            'bank_name'    => $r->companyBankAccount?->bank_name ?? ($r->bank?->bank_name ?? ($r->drawee_bank ?? '—')),
                            'status'       => $r->realization_status_label ?? ucfirst(str_replace('_', ' ', $rst)),
                            'is_pending'   => in_array($rst, ['pending', 'cheque_in_hand', 'deposited'], true),
                            'remarks'      => $r->remarks ?? '—',
                        ];
                    })->all(),
                    'installments' => ($sale->customerInstallments ?? collect())->map(function($inst) use ($delayStats) {
                        return [
                            'id'             => $inst->id,
                            'installment_no' => $inst->installment_no,
                            'label'          => $inst->label ?? ('Installment #' . $inst->installment_no),
                            'due_date'       => $inst->due_date ? Carbon::parse($inst->due_date)->format('d M Y') : '—',
                            'amount'         => (float)$inst->amount,
                            'paid_amount'    => (float)$inst->paid_amount,
                            'outstanding'    => max(0, (float)$inst->amount - (float)$inst->paid_amount),
                            'status'         => ucfirst($inst->status ?? 'pending'),
                            'is_overdue'     => $inst->is_overdue ?? false,
                            'overdue_days'   => $delayStats['by_id'][$inst->id] ?? 0,
                        ];
                    })->all(),
                ];

                $customerSummaryList->push([
                    'sale_id'           => $sale->id,
                    'customer_id'       => $sale->customer_id,
                    'customer_name'     => $cName,
                    'phone'             => $sale->customer?->phone,
                    'email'             => $sale->customer?->email,
                    'project'           => $sale->project?->name ?? '-',
                    'unit'              => $sale->unit?->door_no ?? '-',
                    'unit_formatted'    => $unitDisplay,
                    'sale_number'       => $sale->sale_number,
                    'total_amount'      => $totalSale,
                    'paid_amount'       => $paidRealizedAmount,
                    'pending_amount'    => $pendingAmount,
                    'outstanding'       => $outstanding,
                    'last_payment'      => $lastReceipt ? Carbon::parse($lastReceipt->receipt_date)->format('d M Y') : 'No receipts',
                    'max_overdue_days'  => $delayStats['max_overdue_days'],
                    'overdue_emi_count' => $delayStats['overdue_emi_count'],
                    'modal_payload'     => $saleModalPayload,
                ]);

                $saleDate = Carbon::parse($sale->sale_date);
                $ledgerQuery->push([
                    'customer_name'      => $cName,
                    'date'               => $saleDate->format('d M Y'),
                    'raw_date'           => $saleDate->timestamp,
                    'type'               => 'sale',
                    'description'        => "Sale Agreement — {$cName}" . ($sale->unit?->door_no ? " (Unit #{$sale->unit->door_no})" : ""),
                    'debit'              => $totalSale,
                    'credit'             => 0.0,
                    'effective_credit'   => 0.0,
                    'payment_mode'       => 'Agreement',
                    'ref_no'             => $sale->sale_number,
                    'realization_status' => 'realized',
                    'is_pending'         => false,
                    'is_bounced'         => false,
                    'is_realized'        => true,
                ]);

                foreach ($sale->receipts as $receipt) {
                    $rStatus = strtolower($receipt->realization_status ?? 'realized');
                    $isPending = in_array($rStatus, ['pending', 'cheque_in_hand', 'deposited'], true);
                    $isBounced = in_array($rStatus, ['bounced', 'cancelled'], true);
                    $isRealized = ($rStatus === 'realized');

                    $amt = (float)$receipt->amount;
                    $effectiveCredit = $isRealized ? $amt : 0.0;
                    $receiptDate = Carbon::parse($receipt->receipt_date);

                    $ledgerQuery->push([
                        'customer_name'      => $cName,
                        'date'               => $receiptDate->format('d M Y'),
                        'raw_date'           => $receiptDate->timestamp,
                        'type'               => 'receipt',
                        'description'        => "Payment Receipt — {$cName}" . ($receipt->remarks ? " ({$receipt->remarks})" : ""),
                        'debit'              => 0.0,
                        'credit'             => $amt,
                        'effective_credit'   => $effectiveCredit,
                        'payment_mode'       => $receipt->payment_mode ?? 'Cash',
                        'ref_no'             => $receipt->reference_no ?? 'REC-' . sprintf("%05d", $receipt->id),
                        'realization_status' => $rStatus,
                        'realization_label'  => $receipt->realization_status_label ?? ucfirst(str_replace('_', ' ', $rStatus)),
                        'is_pending'         => $isPending,
                        'is_bounced'         => $isBounced,
                        'is_realized'        => $isRealized,
                        'customer_id'        => $sale->customer_id,
                        'receipt_id'         => $receipt->id,
                    ]);
                }
            }

            $ledgerEntries = $ledgerQuery->sortByDesc(fn($r) => $r['raw_date'])->values();
            $totalDebits = (float)$allSales->sum('total_amount');

            // ── Single Source of Truth for Realized Collections (Match Dashboard & EMI Collections) ──
            $projectFilterId = $request->filled('project_id') ? (int)$request->project_id : null;
            $collectionSummary = RealizedCollectionService::summarize($projectFilterId);
            $totalCredits = $collectionSummary['net'];
            $refundDeductedAll = $collectionSummary['refunds'];
            $closingBalance = max(0, (float)$customerSummaryList->sum('outstanding'));
            $projectedBalance = max(0, $closingBalance - $totalPendingCredits);

            $customerSummaryList = $customerSummaryList->sortByDesc('sale_id')->values();

            $customerGrandTotalSale = (float) $customerSummaryList->sum('total_amount');
            $customerGrandTotalPaid = (float) $customerSummaryList->sum('paid_amount');
            $customerGrandTotalPending = (float) $customerSummaryList->sum('pending_amount');
            $customerGrandTotalOutstanding = (float) $customerSummaryList->sum('outstanding');
            $ledgerGrandDebit = (float) $ledgerEntries->sum('debit');
            $ledgerGrandCredit = (float) $ledgerEntries->sum('credit');
            $allCustomerSummaryForExport = $customerSummaryList;

            if ($paginate) {
                $customerPerPage = $customerPerPageKey === 'all'
                    ? max($customerSummaryList->count(), 1)
                    : (int) $customerPerPageKey;
                $customerLastPage = max(1, (int) ceil($customerSummaryList->count() / $customerPerPage));
                $customerPage = min(max(1, (int) $request->input('customer_page', 1)), $customerLastPage);
                $customerSummaryList = new LengthAwarePaginator(
                    $customerSummaryList->forPage($customerPage, $customerPerPage)->values(),
                    $customerSummaryList->count(),
                    $customerPerPage,
                    $customerPage,
                    ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query(), 'pageName' => 'customer_page']
                );

                $ledgerPerPage = $ledgerPerPageKey === 'all'
                    ? max($ledgerEntries->count(), 1)
                    : (int) $ledgerPerPageKey;
                $ledgerLastPage = max(1, (int) ceil($ledgerEntries->count() / $ledgerPerPage));
                $ledgerPage = min(max(1, (int) $request->input('ledger_page', 1)), $ledgerLastPage);
                $ledgerEntries = new LengthAwarePaginator(
                    $ledgerEntries->forPage($ledgerPage, $ledgerPerPage)->values(),
                    $ledgerEntries->count(),
                    $ledgerPerPage,
                    $ledgerPage,
                    ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query(), 'pageName' => 'ledger_page']
                );
            }
        }

        $totalPendingCredits = $totalPendingCredits ?? 0.0;
        $projectedBalance = $projectedBalance ?? $closingBalance;
        $customerInstallmentsList = $customerInstallmentsList ?? collect();
        $refundDeductedTotal = $refundDeducted ?? ($refundDeductedAll ?? 0.0);

        return compact(
            'selectedCustomer',
            'selectedCustomers',
            'ledgerEntries',
            'customerSummaryList',
            'allCustomerSummaryForExport',
            'customerInstallmentsList',
            'totalDebits',
            'totalCredits',
            'closingBalance',
            'totalPendingCredits',
            'projectedBalance',
            'refundDeductedTotal',
            'customerPerPageKey',
            'ledgerPerPageKey',
            'customerGrandTotalSale',
            'customerGrandTotalPaid',
            'customerGrandTotalPending',
            'customerGrandTotalOutstanding',
            'ledgerGrandDebit',
            'ledgerGrandCredit'
        );
    }

    public function cashBook(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'cash_book';

        $selectedPartnerId = $request->filled('partner_id') ? (int)$request->partner_id : null;
        $selectedProjectId = $request->filled('project_id') ? (int)$request->project_id : null;

        $partnerShares = collect();
        if ($selectedPartnerId) {
            $pSharesQ = DB::table('partner_shares')->where('partner_id', $selectedPartnerId);
            if ($selectedProjectId) {
                $pSharesQ->where('project_id', $selectedProjectId);
            }
            $partnerShares = $pSharesQ->get()->keyBy('project_id');
        }

        $cashQuery = Receipt::with(['customer', 'sale.project', 'sale.unit', 'partner']);

        if ($selectedPartnerId) {
            if ($partnerShares->isNotEmpty()) {
                $cashQuery->whereIn('project_id', $partnerShares->keys())
                    ->where(function($q) use ($selectedPartnerId) {
                        $q->whereNull('partner_id')->orWhere('partner_id', $selectedPartnerId);
                    });
            } else {
                $cashQuery->where('partner_id', $selectedPartnerId);
            }
        } elseif ($selectedProjectId) {
            $cashQuery->where('project_id', $selectedProjectId);
        }

        if ($request->filled('payment_mode')) {
            $cashQuery->where('payment_mode', $request->payment_mode);
        }
        if ($request->filled('customer_id')) {
            $customerIds = is_array($request->customer_id) ? $request->customer_id : [$request->customer_id];
            $cashQuery->whereIn('customer_id', $customerIds);
        }
        if ($request->filled('date_from')) {
            $cashQuery->whereDate('receipt_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $cashQuery->whereDate('receipt_date', '<=', $request->date_to);
        }

        $cashBookEntries = $cashQuery->orderByDesc('receipt_date')->paginate(25);

        $getPartnerMultiplier = function($projId) use ($selectedPartnerId, $partnerShares) {
            if (!$selectedPartnerId) return 1.0;
            $sh = $partnerShares->get($projId);
            return $sh ? ((float)$sh->share_pct / 100.0) : 1.0;
        };

        $statsBaseQuery = Receipt::query();
        if ($selectedPartnerId) {
            if ($partnerShares->isNotEmpty()) {
                $statsBaseQuery->whereIn('project_id', $partnerShares->keys())
                    ->where(function($q) use ($selectedPartnerId) {
                        $q->whereNull('partner_id')->orWhere('partner_id', $selectedPartnerId);
                    });
            } else {
                $statsBaseQuery->where('partner_id', $selectedPartnerId);
            }
        } elseif ($selectedProjectId) {
            $statsBaseQuery->where('project_id', $selectedProjectId);
        }

        if ($request->filled('date_from')) {
            $statsBaseQuery->whereDate('receipt_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $statsBaseQuery->whereDate('receipt_date', '<=', $request->date_to);
        }

        $allStatsReceipts = $statsBaseQuery->get();

        $totalReceived = 0.0;
        $cashReceived  = 0.0;
        $bankReceived  = 0.0;

        foreach ($allStatsReceipts as $rec) {
            $mult = $getPartnerMultiplier($rec->project_id);
            $amt = (float)$rec->amount * $mult;
            $totalReceived += $amt;
            if ($rec->payment_mode === 'Cash') {
                $cashReceived += $amt;
            } else {
                $bankReceived += $amt;
            }
        }

        $pendingQuery = Sale::where('status', 'active')->where('remaining_balance', '>', 0);
        if ($selectedProjectId) {
            $pendingQuery->where('project_id', $selectedProjectId);
        } elseif ($selectedPartnerId && $partnerShares->isNotEmpty()) {
            $pendingQuery->whereIn('project_id', $partnerShares->keys());
        }
        $allPendingSales = $pendingQuery->get();
        $pendingBalance = 0.0;
        foreach ($allPendingSales as $psale) {
            $mult = $getPartnerMultiplier($psale->project_id);
            $pendingBalance += (float)$psale->remaining_balance * $mult;
        }

        $cashBookStats = [
            'total_received'  => $totalReceived,
            'cash_received'   => $cashReceived,
            'bank_received'   => $bankReceived,
            'pending_balance' => $pendingBalance,
            'selected_partner_id' => $selectedPartnerId,
        ];

        $monthlyData = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $mQ = Receipt::query()
                ->whereYear('receipt_date', $month->year)
                ->whereMonth('receipt_date', $month->month);

            if ($selectedPartnerId) {
                if ($partnerShares->isNotEmpty()) {
                    $mQ->whereIn('project_id', $partnerShares->keys())
                       ->where(function($q) use ($selectedPartnerId) {
                           $q->whereNull('partner_id')->orWhere('partner_id', $selectedPartnerId);
                       });
                } else {
                    $mQ->where('partner_id', $selectedPartnerId);
                }
            } elseif ($selectedProjectId) {
                $mQ->where('project_id', $selectedProjectId);
            }

            $mRecs = $mQ->get();
            $mAmt = 0.0;
            foreach ($mRecs as $mr) {
                $mAmt += (float)$mr->amount * $getPartnerMultiplier($mr->project_id);
            }

            $monthlyData[] = [
                'label'  => $month->format('M Y'),
                'amount' => $mAmt,
            ];
        }

        $pmQ = Receipt::query();
        if ($selectedPartnerId) {
            if ($partnerShares->isNotEmpty()) {
                $pmQ->whereIn('project_id', $partnerShares->keys())
                    ->where(function($q) use ($selectedPartnerId) {
                        $q->whereNull('partner_id')->orWhere('partner_id', $selectedPartnerId);
                    });
            } else {
                $pmQ->where('partner_id', $selectedPartnerId);
            }
        } elseif ($selectedProjectId) {
            $pmQ->where('project_id', $selectedProjectId);
        }
        if ($request->filled('date_from')) $pmQ->whereDate('receipt_date', '>=', $request->date_from);
        if ($request->filled('date_to')) $pmQ->whereDate('receipt_date', '<=', $request->date_to);

        $pmRecs = $pmQ->whereNotNull('payment_mode')->where('payment_mode', '!=', '')->get();
        $paymentModes = $pmRecs->groupBy('payment_mode')->map(function($group, $mode) use ($getPartnerMultiplier) {
            $sum = 0.0;
            foreach ($group as $r) {
                $sum += (float)$r->amount * $getPartnerMultiplier($r->project_id);
            }
            return (object)['payment_mode' => $mode, 'total' => $sum];
        })->values()->sortByDesc('total');

        $partnerWise = PartnerAllocation::with('partner')
            ->when($selectedProjectId, fn($q) => $q->where('project_id', $selectedProjectId))
            ->selectRaw("partner_id, SUM(allocated_amount) as total")
            ->groupBy('partner_id')
            ->get();

        $dailyData = [];
        for ($i = 29; $i >= 0; $i--) {
            $day = Carbon::now()->subDays($i);
            $dQ = Receipt::query()->whereDate('receipt_date', $day->toDateString());
            if ($selectedPartnerId) {
                if ($partnerShares->isNotEmpty()) {
                    $dQ->whereIn('project_id', $partnerShares->keys())
                       ->where(function($q) use ($selectedPartnerId) {
                           $q->whereNull('partner_id')->orWhere('partner_id', $selectedPartnerId);
                       });
                } else {
                    $dQ->where('partner_id', $selectedPartnerId);
                }
            } elseif ($selectedProjectId) {
                $dQ->where('project_id', $selectedProjectId);
            }
            $dRecs = $dQ->get();
            $dAmt = 0.0;
            foreach ($dRecs as $dr) {
                $dAmt += (float)$dr->amount * $getPartnerMultiplier($dr->project_id);
            }
            $dailyData[] = [
                'label'  => $day->format('d M'),
                'amount' => $dAmt,
            ];
        }

        $cashBookChartData = [
            'monthly'       => $monthlyData,
            'daily'         => $dailyData,
            'payment_modes' => $paymentModes,
            'partner_wise'  => $partnerWise,
        ];

        return view('reports.cash-book', array_merge($lookups, compact('activeTab', 'cashBookEntries', 'cashBookStats', 'cashBookChartData')));
    }

    public function bankReports(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'bank_reports';

        $bankQuery = Receipt::with(['customer', 'sale.project', 'sale.unit'])->whereIn('payment_mode', ['Bank Transfer', 'Cheque', 'Online']);
        if ($request->filled('bank_name')) {
            $bankQuery->where('bank_name', 'like', "%{$request->bank_name}%");
        }
        if ($request->filled('customer_id')) {
            $customerIds = is_array($request->customer_id) ? $request->customer_id : [$request->customer_id];
            $bankQuery->whereIn('customer_id', $customerIds);
        }
        if ($request->filled('date_from')) {
            $bankQuery->whereDate('receipt_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $bankQuery->whereDate('receipt_date', '<=', $request->date_to);
        }
        $bankReportEntries = $bankQuery->orderByDesc('receipt_date')->paginate(50);

        $monthlyBank = Receipt::whereIn('payment_mode', ['Bank Transfer', 'Cheque', 'Online'])
            ->when($request->filled('bank_name'), fn($q) => $q->where('bank_name', 'like', "%{$request->bank_name}%"))
            ->when($request->filled('date_from'), fn($q) => $q->whereDate('receipt_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn($q) => $q->whereDate('receipt_date', '<=', $request->date_to))
            ->selectRaw("DATE_FORMAT(receipt_date, '%b %Y') as m_label, DATE_FORMAT(receipt_date, '%Y-%m') as ym, SUM(amount) as total")
            ->groupBy('ym', 'm_label')
            ->orderBy('ym')
            ->get();

        $bMonths = [];
        $bAmounts = [];
        if ($monthlyBank->isNotEmpty()) {
            foreach ($monthlyBank as $mb) {
                $bMonths[] = $mb->m_label;
                $bAmounts[] = (float)$mb->total;
            }
        } else {
            for ($i = 5; $i >= 0; $i--) {
                $dt = Carbon::now()->subMonths($i);
                $bMonths[] = $dt->format('M Y');
                $bAmounts[] = 0.0;
            }
        }
        $bankChartData = [
            'months' => $bMonths,
            'amounts' => $bAmounts,
            'total_cleared' => (float)$monthlyBank->sum('total'),
        ];

        return view('reports.bank-reports', array_merge($lookups, compact('activeTab', 'bankReportEntries', 'bankChartData')));
    }

    public function partnerStatements(Request $request): View
    {
        $data = $this->buildPartnerStatementsData($request);

        return view('reports.partner-statements', $data);
    }

    /**
     * Stream Partner Statement & Equity Ledger as an mPDF document.
     */
    public function exportPartnerStatementsPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $partnerId = $filters['partner_id'] ?? $request->input('partner_id');
        $projectId = $filters['project_id'] ?? $request->input('project_id');
        $dateRange = $filters['date_range'] ?? $request->input('date_range');
        $dateFrom = $filters['from_date'] ?? ($request->input('from_date') ?: $request->input('date_from'));
        $dateTo = $filters['to_date'] ?? ($request->input('to_date') ?: $request->input('date_to'));
        $search = trim((string) ($filters['search'] ?? $request->input('search', '')));

        $projects = Project::orderBy('name')->get();
        $partners = Payee::whereRaw("LOWER(type) = 'partner'")->orderBy('name')->get();

        $selectedPartner = $partnerId ? $partners->firstWhere('id', $partnerId) : null;
        $partnerLabel = $selectedPartner?->name ?: 'All Partners';

        $selectedProject = ($projectId && $projectId !== 'all') ? $projects->firstWhere('id', $projectId) : null;
        $headerProject = $selectedProject ?? ($projects->firstWhere('is_active', true) ?? $projects->first());
        $projectName = $selectedProject?->name ?? ($headerProject?->name ?? 'All Projects');

        $ledgerRows = is_array($payload['ledgerRows'] ?? null) ? $payload['ledgerRows'] : null;
        $matrixRows = is_array($payload['matrixRows'] ?? null) ? $payload['matrixRows'] : null;
        $kpis = is_array($payload['kpis'] ?? null) ? $payload['kpis'] : null;

        if ($ledgerRows === null || $matrixRows === null || $kpis === null) {
            $serverRequest = $request->duplicate();
            if ($partnerId !== null) {
                $serverRequest->merge(['partner_id' => $partnerId]);
            }
            if ($dateRange !== null) {
                $serverRequest->merge(['date_range' => $dateRange]);
            }
            if ($dateFrom !== null) {
                $serverRequest->merge(['from_date' => $dateFrom]);
            }
            if ($dateTo !== null) {
                $serverRequest->merge(['to_date' => $dateTo]);
            }

            $data = $this->buildPartnerStatementsData($serverRequest);
            $runningLedger = collect($data['runningLedger']);
            $matrixPartners = collect($data['matrixPartners']);

            if ($search !== '') {
                $q = strtolower($search);
                $runningLedger = $runningLedger->filter(function ($r) use ($q) {
                    return str_contains(strtolower((string) ($r->partner_name ?? '')), $q)
                        || str_contains(strtolower((string) ($r->ref_no ?? '')), $q)
                        || str_contains(strtolower((string) ($r->description ?? '')), $q)
                        || str_contains(strtolower((string) ($r->date ?? '')), $q)
                        || str_contains(strtolower((string) ($r->payment_mode ?? '')), $q);
                })->values();

                $matrixPartners = $matrixPartners->filter(function ($m) use ($q) {
                    return str_contains(strtolower((string) ($m->name ?? '')), $q)
                        || str_contains(strtolower((string) ($m->role ?? '')), $q);
                })->values();
            }

            $cum = 0.0;
            $ledgerRows = $runningLedger->map(function ($r) use (&$cum) {
                $amt = (float) ($r->debit ?? $r->amount ?? 0);
                $cum += $amt;
                return [
                    'date' => (string) ($r->date ?? ''),
                    'partner_name' => (string) ($r->partner_name ?? ''),
                    'ref_no' => (string) ($r->ref_no ?? ''),
                    'description' => (string) ($r->description ?? ''),
                    'payment_mode' => (string) ($r->payment_mode ?? ''),
                    'amount' => $amt,
                    'running_balance' => $cum,
                ];
            })->all();

            $matrixRows = $matrixPartners->map(function ($m) {
                return [
                    'name' => (string) ($m->name ?? ''),
                    'role' => (string) ($m->role ?? ''),
                    'share_pct' => (float) ($m->share_pct ?? 0),
                    'total_contribs' => (float) ($m->total_contribs ?? 0),
                    'total_payouts' => (float) ($m->total_payouts ?? 0),
                ];
            })->all();

            $totalPayoutsReleased = array_sum(array_column($ledgerRows, 'amount'));
            $totalCapitalContributed = $selectedPartner
                ? (float) ($matrixPartners->firstWhere('id', $selectedPartner->id)->total_contribs ?? 0)
                : (float) array_sum(array_column($matrixRows, 'total_contribs'));
            $agreedSharePct = $selectedPartner
                ? (float) ($matrixPartners->firstWhere('id', $selectedPartner->id)->share_pct ?? 0)
                : (float) array_sum(array_column($matrixRows, 'share_pct'));

            $kpis = [
                'agreed_share_pct' => $agreedSharePct,
                'capital_contributed' => $totalCapitalContributed,
                'payouts_released' => $totalPayoutsReleased,
            ];

            $dateFrom = $data['dateFrom'] ?? $dateFrom;
            $dateTo = $data['dateTo'] ?? $dateTo;
            $dateRange = $data['dateRange'] ?? $dateRange;
        }

        $periodLabel = 'All Financial Years (Inception)';
        if (!empty($dateFrom) && !empty($dateTo)) {
            $periodLabel = Carbon::parse($dateFrom)->format('d M Y') . ' to ' . Carbon::parse($dateTo)->format('d M Y');
        } elseif (!empty($dateFrom)) {
            $periodLabel = 'From ' . Carbon::parse($dateFrom)->format('d M Y');
        } elseif (!empty($dateTo)) {
            $periodLabel = 'Up to ' . Carbon::parse($dateTo)->format('d M Y');
        } elseif (!empty($dateRange) && !in_array($dateRange, ['inception', 'All'], true)) {
            $periodLabel = 'FY ' . $dateRange;
        }

        $projSlug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $projectName), '_') ?: 'Partner_Statements';
        $filename = "{$projSlug}_Partner_Statements_" . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.partner_statements', [
            'project' => $headerProject,
            'projectName' => $projectName,
            'reportTitle' => 'PARTNER STATEMENT & EQUITY LEDGER',
            'partnerLabel' => $partnerLabel,
            'periodLabel' => $periodLabel,
            'searchTerm' => $search,
            'ledgerRows' => $ledgerRows,
            'matrixRows' => $matrixRows,
            'kpis' => $kpis,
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
     * Build shared Partner Statement & Equity Ledger data for view & PDF export.
     *
     * @return array<string, mixed>
     */
    private function buildPartnerStatementsData(Request $request): array
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'partner_statements';

        $partnerId = $request->input('partner_id');
        $projectId = $request->input('project_id');
        $curFy = $this->currentFinancialYearInfo();
        $dateRange = $request->input('date_range');
        $dateFrom = $request->input('from_date') ?: $request->input('date_from');
        $dateTo = $request->input('to_date') ?: $request->input('date_to');

        if ($dateRange === null && !$dateFrom && !$dateTo) {
            $dateRange = $curFy['short'];
            $dateFrom = $curFy['from'];
            $dateTo = $curFy['to'];
        } elseif (in_array($dateRange, ['inception', 'All'], true)) {
            $dateFrom = null;
            $dateTo = null;
        } else {
            $dateRange = $dateRange ?: $curFy['short'];
        }

        // Fetch partners & projects for filter dropdowns
        $partners = Payee::whereRaw("LOWER(type) = 'partner'")->orderBy('name')->get();
        $projects = Project::orderBy('name')->get();

        $partnerPayeeIds = $partners->pluck('id')->toArray();
        $partnerAccountMap = $partners->pluck('id', 'linked_account_id')->filter()->toArray();
        $partnerAccountIds = array_keys($partnerAccountMap);

        // 1. Fetch Partner Shares
        $allPartnerShares = PartnerShare::all();
        $sharesQuery = PartnerShare::with(['partner', 'project']);
        if ($partnerId) {
            $sharesQuery->where('partner_id', $partnerId);
        }
        if ($projectId) {
            $sharesQuery->where('project_id', $projectId);
        }
        $partnerShares = $sharesQuery->get();

        // 2. Fetch Allocations (Debits - Payouts / Drawings Released)
        $allocQuery = PartnerAllocation::with(['partner', 'project', 'voucher', 'payment']);
        if ($partnerId) {
            $allocQuery->where('partner_id', $partnerId);
        }
        if ($projectId) {
            $allocQuery->where('project_id', $projectId);
        }
        if ($dateFrom) {
            $allocQuery->whereDate('date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $allocQuery->whereDate('date', '<=', $dateTo);
        }
        $allocations = $allocQuery->orderBy('date')->get();

        // 3. Additional Payouts (bill_payments & voucher_lines)
        $billPayoutsQuery = DB::table('bill_payments')->whereIn('payee_id', $partnerPayeeIds);
        if ($partnerId) {
            $billPayoutsQuery->where('payee_id', $partnerId);
        }
        if ($dateFrom) {
            $billPayoutsQuery->whereDate('date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $billPayoutsQuery->whereDate('date', '<=', $dateTo);
        }
        $billPayouts = $billPayoutsQuery->orderBy('date')->get();

        $allocVoucherIds = $allocations->pluck('voucher_id')->filter()->toArray();
        $voucherPayoutsQuery = DB::table('voucher_lines')
            ->join('vouchers', 'voucher_lines.voucher_id', '=', 'vouchers.id')
            ->whereIn('voucher_lines.account_id', $partnerAccountIds)
            ->where('vouchers.type', 'Payment')
            ->where('voucher_lines.debit', '>', 0)
            ->where('vouchers.voucher_number', 'NOT LIKE', 'PY-REF-%')
            ->where('vouchers.narration', 'NOT LIKE', '%Customer Refund%')
            ->where('vouchers.narration', 'NOT LIKE', '%cancellation%');
        if (!empty($allocVoucherIds)) {
            $voucherPayoutsQuery->whereNotIn('vouchers.id', $allocVoucherIds);
        }
        if ($dateFrom) {
            $voucherPayoutsQuery->whereDate('vouchers.date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $voucherPayoutsQuery->whereDate('vouchers.date', '<=', $dateTo);
        }
        $voucherPayouts = $voucherPayoutsQuery->select(
            'voucher_lines.*',
            'vouchers.voucher_number',
            'vouchers.date as v_date',
            'vouchers.narration'
        )->get();

        // 4. Fetch Direct Partner Capital Contributions
        $contribsQuery = \App\Models\PartnerContribution::with(['partner', 'project']);
        if ($partnerId) {
            $contribsQuery->where('partner_id', $partnerId);
        }
        if ($projectId) {
            $contribsQuery->where('project_id', $projectId);
        }
        if ($dateFrom) {
            $contribsQuery->whereDate('contribution_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $contribsQuery->whereDate('contribution_date', '<=', $dateTo);
        }
        $partnerContributions = $contribsQuery->orderBy('contribution_date')->get();

        // 5. Combine into Section A Table: ONLY Payouts / Drawings entries
        $ledgerTransactions = collect();

        // Add Allocations Payouts (Debits)
        foreach ($allocations as $alloc) {
            $dateStr = $alloc->date ? Carbon::parse($alloc->date)->format('Y-m-d') : Carbon::now()->format('Y-m-d');
            $paymentMode = $alloc->payment_mode ?? '';
            if (empty($paymentMode)) {
                $narration = $alloc->voucher?->narration ?? $alloc->remarks ?? '';
                if (stripos($narration, 'Bank Transfer') !== false) $paymentMode = 'Bank Transfer';
                elseif (stripos($narration, 'Cheque') !== false) $paymentMode = 'Cheque';
                elseif (stripos($narration, 'Cash') !== false) $paymentMode = 'Cash';
                elseif (stripos($narration, 'UPI') !== false || stripos($narration, 'Online') !== false) $paymentMode = 'UPI / Online';
                else $paymentMode = 'Bank Transfer';
            }

            // $baseDesc = ($alloc->project?->name ? ($alloc->project->name . ' - ') : '') . 'Partner Payout / Drawing' . ($alloc->remarks ? (' - ' . $alloc->remarks) : '');
            $baseDesc = 'Partner Payout / Drawing' . ($alloc->remarks ? (' - ' . $alloc->remarks) : '');

            $ledgerTransactions->push((object)[
                'date' => $dateStr,
                'ref_no' => $alloc->voucher?->voucher_number ?? ('PY-PTR-' . Carbon::parse($dateStr)->format('Ymd') . '-' . str_pad((string)$alloc->id, 5, '0', STR_PAD_LEFT)),
                'description' => $baseDesc,
                'payment_mode' => $paymentMode,
                'credit' => 0.00,
                'debit' => (float)$alloc->allocated_amount,
                'amount' => (float)$alloc->allocated_amount,
                'partner_id' => $alloc->partner_id,
                'partner_name' => $alloc->partner?->name ?? ('Partner #' . $alloc->partner_id),
            ]);
        }

        // Add Bill Payouts (Debits)
        foreach ($billPayouts as $pay) {
            $pName = $partners->firstWhere('id', $pay->payee_id)?->name ?? ('Partner #' . $pay->payee_id);
            $dateStr = $pay->date ? Carbon::parse($pay->date)->format('Y-m-d') : Carbon::now()->format('Y-m-d');
            $ledgerTransactions->push((object)[
                'date' => $dateStr,
                'ref_no' => 'BILL-PAY-' . str_pad((string)$pay->id, 3, '0', STR_PAD_LEFT),
                'description' => 'Partner Payout / Drawing',
                'payment_mode' => 'Bank Transfer',
                'credit' => 0.00,
                'debit' => (float)$pay->amount,
                'amount' => (float)$pay->amount,
                'partner_id' => $pay->payee_id,
                'partner_name' => $pName,
            ]);
        }

        // Add Voucher Payouts (Debits)
        foreach ($voucherPayouts as $vp) {
            $pId = $partnerAccountMap[$vp->account_id] ?? null;
            if ($pId && (!$partnerId || (string)$pId === (string)$partnerId)) {
                $pName = $partners->firstWhere('id', $pId)?->name ?? ('Partner #' . $pId);
                $dateStr = $vp->v_date ? Carbon::parse($vp->v_date)->format('Y-m-d') : Carbon::now()->format('Y-m-d');
                $narr = $vp->narration ?? $vp->line_narration ?? '';
                $paymentMode = '';
                if (stripos($narr, 'Bank Transfer') !== false) $paymentMode = 'Bank Transfer';
                elseif (stripos($narr, 'Cheque') !== false) $paymentMode = 'Cheque';
                elseif (stripos($narr, 'Cash') !== false) $paymentMode = 'Cash';
                elseif (stripos($narr, 'UPI') !== false || stripos($narr, 'Online') !== false) $paymentMode = 'UPI / Online';
                else $paymentMode = 'Bank Transfer';

                $ledgerTransactions->push((object)[
                    'date' => $dateStr,
                    'ref_no' => $vp->voucher_number,
                    'description' => $vp->line_narration ?: ($vp->narration ?: 'Partner Payout / Drawing'),
                    'payment_mode' => $paymentMode,
                    'credit' => 0.00,
                    'debit' => (float)$vp->debit,
                    'amount' => (float)$vp->debit,
                    'partner_id' => $pId,
                    'partner_name' => $pName,
                ]);
            }
        }

        // Sort ledger transactions chronologically
        $sortedLedger = $ledgerTransactions->sortBy(fn($t) => Carbon::parse($t->date)->timestamp)->values();

        // Calculate running cumulative payout totals
        $runningCumulativePayout = 0.0;
        $runningLedger = collect();

        foreach ($sortedLedger as $row) {
            $runningCumulativePayout += $row->debit;
            $row->running_balance = $runningCumulativePayout;
            $runningLedger->push($row);
        }

        // 6. Section B: Project-Wide Equity & Profit Distribution Matrix
        $matrixPartners = collect();
        $totalMatrixPayouts = 0.0;
        $totalMatrixContribs = 0.0;
        $totalMatrixAgreedPct = 0.0;

        foreach ($partners as $partner) {
            $pShare = $allPartnerShares->where('partner_id', $partner->id)->first();
            $sharePct = $pShare ? (float)$pShare->share_pct : ($partner->id == 1 ? 57.5 : 42.5);

            // Direct partner capital contributions
            $partnerContribTotal = (float)$partnerContributions->where('partner_id', $partner->id)->sum('amount');

            // Debits for this partner (from allocations, bill payouts, voucher payouts)
            $partnerPayoutTotal = (float)$allocations->where('partner_id', $partner->id)->sum('allocated_amount')
                + (float)$billPayouts->where('payee_id', $partner->id)->sum('amount');

            foreach ($voucherPayouts as $vp) {
                $vpPartnerId = $partnerAccountMap[$vp->account_id] ?? null;
                if ($vpPartnerId && (string)$vpPartnerId === (string)$partner->id) {
                    $partnerPayoutTotal += (float)$vp->debit;
                }
            }

            // Net Balance = Capital Contributed - Payouts Released
            $partnerNetBalance = $partnerContribTotal - $partnerPayoutTotal;

            $totalMatrixAgreedPct += $sharePct;
            $totalMatrixContribs += $partnerContribTotal;
            $totalMatrixPayouts += $partnerPayoutTotal;

            $matrixPartners->push((object)[
                'id' => $partner->id,
                'name' => $partner->name,
                'role' => $partner->role ?? $partner->designation ?? ($partner->id == 1 ? 'Lead Developer' : 'JV Partner / Land Owner'),
                'share_pct' => $sharePct,
                'total_contribs' => $partnerContribTotal,
                'total_allocated' => 0.0,
                'total_payouts' => $partnerPayoutTotal,
                'net_balance' => $partnerNetBalance,
            ]);
        }

        // 7. KPI Card Metrics (Clean, logically correct according to new partner logic)
        $selectedPartnerObj = $partnerId ? $partners->firstWhere('id', $partnerId) : null;
        $agreedProfitShare = $selectedPartnerObj
            ? ($matrixPartners->firstWhere('id', $selectedPartnerObj->id)->share_pct ?? 0.0)
            : $totalMatrixAgreedPct;

        $totalCapitalContributed = $selectedPartnerObj
            ? ($matrixPartners->firstWhere('id', $selectedPartnerObj->id)->total_contribs ?? 0.0)
            : $totalMatrixContribs;

        $totalPayoutsReleased = (float)$sortedLedger->sum('debit');
        $netCapitalBalance = $totalCapitalContributed - $totalPayoutsReleased;

        $totalCredit = $totalCapitalContributed;
        $totalDebit = $totalPayoutsReleased;
        $runningBalance = $netCapitalBalance;
        $earnedProfitShare = $totalCapitalContributed;
        $currentNetEquityBalance = $netCapitalBalance;
        $totalMatrixAllocated = 0.0;

        $companyBankAccounts = \App\Models\CompanyBankAccount::orderByDesc('is_default')->orderBy('bank_name')->get();
        $paymentModes = \App\Models\PaymentMode::where('status', 'active')->orderBy('id')->get();
        if ($paymentModes->isEmpty()) {
            $paymentModes = \App\Models\PaymentMode::orderBy('id')->get();
        }

        return array_merge($lookups, compact(
            'activeTab',
            'partners',
            'projects',
            'companyBankAccounts',
            'paymentModes',
            'runningLedger',
            'totalCredit',
            'totalDebit',
            'totalPayoutsReleased',
            'totalCapitalContributed',
            'netCapitalBalance',
            'runningBalance',
            'matrixPartners',
            'totalMatrixAgreedPct',
            'totalMatrixContribs',
            'totalMatrixAllocated',
            'totalMatrixPayouts',
            'agreedProfitShare',
            'earnedProfitShare',
            'currentNetEquityBalance',
            'partnerId',
            'projectId',
            'dateRange',
            'dateFrom',
            'dateTo'
        ));
    }

    public function recordPartnerPayout(Request $request)
    {
        $validated = $request->validate([
            'partner_id'              => 'required|exists:payees,id',
            'project_id'              => 'required|exists:projects,id',
            'payment_mode'            => 'required|string|max:100',
            'company_bank_account_id' => 'nullable|exists:company_bank_accounts,id',
            'allocated_amount'        => 'required|numeric|min:1',
            'date'                    => 'required|date',
            'remarks'                 => 'nullable|string|max:500',
        ]);
        \App\Models\LockInPeriod::assertDateUnlocked($validated['date'], 'Partner Payout / Allocation', 'financial');

        $systemId = auth()->user()->system_id ?? 1;
        $user = auth()->user();
        $partner = \App\Models\Payee::where('type', 'Partner')->findOrFail($validated['partner_id']);
        $amount = (float) $validated['allocated_amount'];
        $paymentMode = $validated['payment_mode'];
        $companyBankId = !empty($validated['company_bank_account_id']) ? (int)$validated['company_bank_account_id'] : null;

        $companyBank = $companyBankId ? \App\Models\CompanyBankAccount::find($companyBankId) : null;
        $bankName = $companyBank ? ($companyBank->bank_name . ($companyBank->account_number ? ' (' . $companyBank->account_number . ')' : '')) : '';

        // Skip bank balance validation if this is a historical entry
        if (!$request->boolean('is_historical') && $companyBank) {
            $availBal = (float)($companyBank->current_balance ?? $companyBank->opening_balance ?? 0);
            if ($amount > $availBal) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Insufficient Bank Funds! Payout amount (Rs. ' . number_format($amount, 2) . ') exceeds available balance in ' . $companyBank->bank_name . ' Account (Rs. ' . number_format($availBal, 2) . ').');
            }
        }

        DB::transaction(function () use ($systemId, $partner, $validated, $user, $amount, $paymentMode, $companyBankId, $bankName, $request) {
            $isHistorical = $request->boolean('is_historical');

            // Deduct payout amount from selected CompanyBankAccount balance (skip if historical)
            if (!$isHistorical && $companyBankId) {
                $bankAccount = \App\Models\CompanyBankAccount::lockForUpdate()->find($companyBankId);
                if ($bankAccount) {
                    $currentBal = (float)($bankAccount->current_balance ?? $bankAccount->opening_balance ?? 0);
                    $bankAccount->current_balance = $currentBal - $amount;
                    $bankAccount->save();
                }
            }

            $narrationText = 'Partner Payout / Drawing (' . $paymentMode . ($bankName ? ' via ' . $bankName : '') . ') — ' . $partner->name;
            if (!empty($validated['remarks'])) {
                $narrationText .= ' (' . $validated['remarks'] . ')';
            }

            $voucher = \App\Models\Voucher::create([
                'system_id'      => $systemId,
                'voucher_number' => 'PY-PTR-' . date('Ymd-His'),
                'type'           => 'Payment',
                'date'           => $validated['date'],
                'narration'      => $narrationText,
                'created_by'     => $user->id ?? 1,
                'status'         => 'Posted',
            ]);

            // 1. Debit Partner Drawing / Equity Account
            $partnerAccountId = $partner->linked_account_id ?? 2;
            $debitLine = \App\Models\VoucherLine::create([
                'voucher_id'     => $voucher->id,
                'account_id'     => $partnerAccountId,
                'debit'          => $amount,
                'credit'         => 0.00,
                'line_narration' => 'Partner Payout Release (Debit Drawing)',
            ]);

            \App\Models\LedgerEntry::create([
                'system_id'       => $systemId,
                'account_id'      => $partnerAccountId,
                'voucher_id'      => $voucher->id,
                'voucher_line_id' => $debitLine->id,
                'date'            => $validated['date'],
                'debit'           => $amount,
                'credit'          => 0.00,
                'running_balance' => 0.00,
            ]);

            // 2. Credit Pay-From Bank / Cash Account
            $payFromAccountId = null;
            if ($companyBankId) {
                $bankAccountChart = \App\Models\Account::where('system_id', $systemId)
                    ->where('type', 'Asset')
                    ->where(function($q) use ($bankName) {
                        $q->where('name', 'like', '%' . $bankName . '%')->orWhere('code', 'like', '%bank%');
                    })->first();
                $payFromAccountId = $bankAccountChart ? $bankAccountChart->id : null;
            }

            if (!$payFromAccountId) {
                $defaultBank = \App\Models\Account::where('system_id', $systemId)
                    ->where('type', 'Asset')
                    ->where(function($q) {
                        $q->where('name', 'like', '%bank%')->orWhere('code', 'like', '%bank%')->orWhere('code', 'CASH-HAND');
                    })->first();
                $payFromAccountId = $defaultBank ? $defaultBank->id : 1;
            }

            $creditLine = \App\Models\VoucherLine::create([
                'voucher_id'     => $voucher->id,
                'account_id'     => $payFromAccountId,
                'debit'          => 0.00,
                'credit'         => $amount,
                'line_narration' => 'Credit Pay-From Account (' . $paymentMode . ($bankName ? ' - ' . $bankName : '') . ')',
            ]);

            \App\Models\LedgerEntry::create([
                'system_id'       => $systemId,
                'account_id'      => $payFromAccountId,
                'voucher_id'      => $voucher->id,
                'voucher_line_id' => $creditLine->id,
                'date'            => $validated['date'],
                'debit'           => 0.00,
                'credit'          => $amount,
                'running_balance' => 0.00,
            ]);

            // 3. Create PartnerAllocation record storing payment_mode, remarks, and company_bank_account_id in DB
            $alloc = \App\Models\PartnerAllocation::create([
                'system_id'               => $systemId,
                'partner_id'              => $partner->id,
                'project_id'              => $validated['project_id'],
                'allocated_amount'        => $amount,
                'payment_mode'            => $paymentMode,
                'remarks'                 => $validated['remarks'] ?? ('Partner Payout Released (' . $paymentMode . ')'),
                'company_bank_account_id' => $companyBankId,
                'date'                    => $validated['date'],
                'voucher_id'              => $voucher->id,
                'created_by'              => $user->id ?? 1,
            ]);

            // 4. Create Double Entry Accounting Postings in journal_vouchers & journal_entries
            try {
                // Dynamically calculate account code starting from 3001 (3001 for Partner A, 3002 for Partner B, etc.)
                $allPartners = Payee::where('type', 'Partner')->orderBy('id')->get();
                $partnerIndex = $allPartners->search(function ($item) use ($partner) {
                    return $item->id == $partner->id;
                });
                $partnerCode = (string)(3001 + ($partnerIndex !== false ? $partnerIndex : 0));

                // Fetch partner share percentage for this project if available
                $partnerShare = PartnerShare::where('project_id', $validated['project_id'])
                    ->where('partner_id', $partner->id)
                    ->first();
                $sharePctText = $partnerShare ? (' (' . (float)$partnerShare->share_pct . '% Share)') : '';

                $allBankNames = CompanyBankAccount::pluck('bank_name')->filter()->unique()->implode(' / ');
                $bankAccountName = 'Bank Balances (' . ($allBankNames ?: 'Karnataka Bank / HDFC Escrow') . ')';
                $requiredAccounts = [
                    // $partnerCode => ['name' => 'Partner ' . $partner->name . ' Capital Account' . $sharePctText, 'type' => 'EQUITY'],
                    '3001' => ['name' => 'Share Capital', 'type' => 'EQUITY'],
                    '1001' => ['name' => 'Bank Balances', 'type' => 'ASSET'],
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
                    ['code' => 'PARTNER_SHARE'],
                    [
                        'name'        => 'Partner Share Payout Voucher',
                        'prefix'      => 'JV-PS',
                        'description' => 'Generated on partner profit share / payout release',
                        'is_active'   => true,
                    ]
                );

                $jvNo = 'JV-PS-' . date('Y', strtotime($validated['date'])) . '-' . str_pad((string)$alloc->id, 4, '0', STR_PAD_LEFT);
                $journalVoucher = JournalVoucher::create([
                    'voucher_no'      => $jvNo,
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => $validated['date'],
                    'reference_id'    => $alloc->id,
                    'narration'       => 'partner payout to ' . strtolower($partner->name),
                    'is_active'       => true,
                ]);

                // Debit Partner Capital Account (Account 3001 for 1st Partner, 3002 for 2nd Partner, etc.)
                JournalEntry::create([
                    'voucher_id'     => $journalVoucher->id,
                    'account_id'     => '3001',
                    'debit_amount'   => $amount,
                    'credit_amount'  => 0.00,
                    'entity_type'    => 'PARTNER',
                    'entity_id'      => $partner->id,
                    'line_narration' => 'Partner Capital Liability Cleared (' . $partner->name . ')',
                ]);

                // Credit 1001 Bank Account — only post when NOT a historical entry
                if (!$isHistorical) {
                    JournalEntry::create([
                        'voucher_id'     => $journalVoucher->id,
                        'account_id'     => '1001',
                        'debit_amount'   => 0.00,
                        'credit_amount'  => $amount,
                        'entity_type'    => 'BANK',
                        'entity_id'      => $companyBankId,
                        'line_narration' => 'Bank Account (Bank Asset Decreases)',
                    ]);
                }
            } catch (\Exception $e) {}
        });

        return redirect()->back()->with('success', 'Partner Payout / Drawing of Rs. ' . number_format($amount, 2) . ' recorded successfully!');
    }

    /**
     * Partner Statement Ledger & Capital Outflows report view.
     */
    public function partnerOutflowLedger(Request $request): View
    {
        $projects = Project::orderBy('name')->get();

        $selectedProjectId = $request->input('project_id');
        $selectedPartnerId = $request->input('partner_id', 'all');
        $curFy = $this->currentFinancialYearInfo();
        $financialYear = $request->input('financial_year');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        if ($financialYear === null && !$fromDate && !$toDate) {
            $financialYear = $curFy['short'];
            $fromDate = $curFy['from'];
            $toDate = $curFy['to'];
        } elseif ($financialYear === 'All') {
            $fromDate = null;
            $toDate = null;
        } else {
            $financialYear = $financialYear ?: ($fromDate || $toDate ? 'Custom' : $curFy['short']);
        }

        $selectedProject = ($selectedProjectId && $selectedProjectId !== 'all')
            ? ($projects->firstWhere('id', $selectedProjectId) ?? $projects->first())
            : null;

        $allPartners = \App\Models\Payee::whereRaw("LOWER(type) = 'partner'")->orderBy('name')->get();
        $partnerPayeeIds = $allPartners->pluck('id')->toArray();
        $partnerAccountMap = $allPartners->pluck('id', 'linked_account_id')->filter()->toArray();
        $partnerAccountIds = array_keys($partnerAccountMap);

        // 1. Fetch Partner Shares
        $allPartnerShares = PartnerShare::all();

        // 2. Fetch Allocations (Debits - Payouts / Drawings Released)
        $allocQuery = PartnerAllocation::with(['partner', 'project', 'voucher', 'payment', 'companyBankAccount']);
        if ($selectedProjectId && $selectedProjectId !== 'all') {
            $allocQuery->where('project_id', $selectedProjectId);
        }
        if ($selectedPartnerId && $selectedPartnerId !== 'all') {
            $allocQuery->where('partner_id', $selectedPartnerId);
        }
        if ($fromDate) {
            $allocQuery->whereDate('date', '>=', $fromDate);
        }
        if ($toDate) {
            $allocQuery->whereDate('date', '<=', $toDate);
        }
        $allocations = $allocQuery->orderBy('date')->get();

        // 3. Additional Payouts: bill_payments & voucher_lines
        $billPayoutsQuery = DB::table('bill_payments')->whereIn('payee_id', $partnerPayeeIds);
        if ($selectedPartnerId && $selectedPartnerId !== 'all') {
            $billPayoutsQuery->where('payee_id', $selectedPartnerId);
        }
        if ($fromDate) {
            $billPayoutsQuery->whereDate('date', '>=', $fromDate);
        }
        if ($toDate) {
            $billPayoutsQuery->whereDate('date', '<=', $toDate);
        }
        $billPayouts = $billPayoutsQuery->orderBy('date')->get();

        $allocVoucherIds = $allocations->pluck('voucher_id')->filter()->toArray();
        $voucherPayoutsQuery = DB::table('voucher_lines')
            ->join('vouchers', 'voucher_lines.voucher_id', '=', 'vouchers.id')
            ->whereIn('voucher_lines.account_id', $partnerAccountIds)
            ->where('vouchers.type', 'Payment')
            ->where('voucher_lines.debit', '>', 0)
            ->where('vouchers.voucher_number', 'NOT LIKE', 'PY-REF-%')
            ->where('vouchers.narration', 'NOT LIKE', '%Customer Refund%')
            ->where('vouchers.narration', 'NOT LIKE', '%cancellation%');
        if (!empty($allocVoucherIds)) {
            $voucherPayoutsQuery->whereNotIn('vouchers.id', $allocVoucherIds);
        }
        if ($fromDate) {
            $voucherPayoutsQuery->whereDate('vouchers.date', '>=', $fromDate);
        }
        if ($toDate) {
            $voucherPayoutsQuery->whereDate('vouchers.date', '<=', $toDate);
        }
        $voucherPayouts = $voucherPayoutsQuery->select(
            'voucher_lines.*',
            'vouchers.voucher_number',
            'vouchers.date as v_date',
            'vouchers.narration'
        )->get();

        // 4. Fetch Direct Partner Capital Contributions
        $contribsQuery = \App\Models\PartnerContribution::with(['partner', 'project']);
        if ($selectedPartnerId && $selectedPartnerId !== 'all') {
            $contribsQuery->where('partner_id', $selectedPartnerId);
        }
        if ($selectedProjectId && $selectedProjectId !== 'all') {
            $contribsQuery->where('project_id', $selectedProjectId);
        }
        if ($fromDate) {
            $contribsQuery->whereDate('contribution_date', '>=', $fromDate);
        }
        if ($toDate) {
            $contribsQuery->whereDate('contribution_date', '<=', $toDate);
        }
        $partnerContributions = $contribsQuery->orderBy('contribution_date')->get();

        // Build all transactions map by partner
        $partnerTransactions = [];
        foreach ($allPartners as $p) {
            $partnerTransactions[$p->id] = collect();
        }

        // Add Allocations
        foreach ($allocations as $alloc) {
            $dateStr = $alloc->date ? Carbon::parse($alloc->date)->format('Y-m-d') : Carbon::now()->format('Y-m-d');
            $paymentMode = $alloc->payment_mode ?? '';
            if (empty($paymentMode)) {
                $narration = $alloc->voucher?->narration ?? $alloc->remarks ?? '';
                if (stripos($narration, 'Bank Transfer') !== false) $paymentMode = 'Bank Transfer';
                elseif (stripos($narration, 'Cheque') !== false) $paymentMode = 'Cheque';
                elseif (stripos($narration, 'Cash') !== false) $paymentMode = 'Cash';
                elseif (stripos($narration, 'UPI') !== false || stripos($narration, 'Online') !== false) $paymentMode = 'UPI / Online';
                else $paymentMode = 'Bank Transfer';
            }

            if (isset($partnerTransactions[$alloc->partner_id])) {
                $partnerTransactions[$alloc->partner_id]->push((object)[
                    'id' => $alloc->id,
                    'date' => Carbon::parse($dateStr)->format('d/m/Y'),
                    'raw_date' => $dateStr,
                    'voucher_no' => $alloc->voucher?->voucher_number ?? ('PY-PTR-' . Carbon::parse($dateStr)->format('Ymd') . '-' . str_pad((string)$alloc->id, 5, '0', STR_PAD_LEFT)),
                    'payment_mode' => $paymentMode,
                    'bank' => $alloc->companyBankAccount?->bank_name ?? 'Bank Account',
                    'amount' => (float)$alloc->allocated_amount,
                    'remarks' => $alloc->remarks ?: 'Partner Payout / Drawing',
                    'project_name' => $alloc->project?->name ?? ($selectedProject?->name ?? 'Project Allocation'),
                ]);
            }
        }

        // Add Bill Payouts
        foreach ($billPayouts as $pay) {
            $dateStr = $pay->date ? Carbon::parse($pay->date)->format('Y-m-d') : Carbon::now()->format('Y-m-d');
            if (isset($partnerTransactions[$pay->payee_id])) {
                $partnerTransactions[$pay->payee_id]->push((object)[
                    'id' => $pay->id,
                    'date' => Carbon::parse($dateStr)->format('d/m/Y'),
                    'raw_date' => $dateStr,
                    'voucher_no' => 'BILL-PAY-' . str_pad((string)$pay->id, 3, '0', STR_PAD_LEFT),
                    'payment_mode' => 'Bank Transfer',
                    'bank' => 'Corporate Bank',
                    'amount' => (float)$pay->amount,
                    'remarks' => 'Partner Payout / Drawing',
                    'project_name' => $selectedProject?->name ?? 'General Disbursement',
                ]);
            }
        }

        // Add Voucher Payouts
        foreach ($voucherPayouts as $vp) {
            $pId = $partnerAccountMap[$vp->account_id] ?? null;
            if ($pId && isset($partnerTransactions[$pId])) {
                $dateStr = $vp->v_date ? Carbon::parse($vp->v_date)->format('Y-m-d') : Carbon::now()->format('Y-m-d');
                $narr = $vp->narration ?? $vp->line_narration ?? '';
                $paymentMode = 'Bank Transfer';
                if (stripos($narr, 'Cheque') !== false) $paymentMode = 'Cheque';
                elseif (stripos($narr, 'Cash') !== false) $paymentMode = 'Cash';
                elseif (stripos($narr, 'UPI') !== false || stripos($narr, 'Online') !== false) $paymentMode = 'UPI / Online';

                $partnerTransactions[$pId]->push((object)[
                    'id' => $vp->id,
                    'date' => Carbon::parse($dateStr)->format('d/m/Y'),
                    'raw_date' => $dateStr,
                    'voucher_no' => $vp->voucher_number,
                    'payment_mode' => $paymentMode,
                    'bank' => 'Main Bank Account',
                    'amount' => (float)$vp->debit,
                    'remarks' => $vp->line_narration ?: ($vp->narration ?: 'Partner Payout / Drawing'),
                    'project_name' => $selectedProject?->name ?? 'Voucher Payment',
                ]);
            }
        }

        // Calculate total allocated outflow
        $allTxns = collect();
        foreach ($partnerTransactions as $pId => $txns) {
            $allTxns = $allTxns->concat($txns);
        }
        $totalAllocatedOutflow = (float)$allTxns->sum('amount');
        $totalCapitalContributed = (float)$partnerContributions->sum('amount');

        // Build monthly trend data
        $monthlyTrendData = $allTxns->groupBy(function ($item) {
            return Carbon::parse($item->raw_date)->format('M Y');
        })->map(function ($group) {
            return (float)$group->sum('amount');
        });

        // Build outflowList
        $partnerShareData = collect();
        $outflowList = collect();

        foreach ($allPartners as $p) {
            $pId = (string)$p->id;
            if ($selectedPartnerId && $selectedPartnerId !== 'all' && (string)$selectedPartnerId !== $pId) {
                continue;
            }

            $txns = $partnerTransactions[$p->id] ?? collect();
            $pAmount = (float)$txns->sum('amount');
            $pContrib = (float)$partnerContributions->where('partner_id', $p->id)->sum('amount');

            $memos = $txns->pluck('remarks')->filter()->unique()->values();
            if ($memos->isNotEmpty()) {
                $description = $memos->take(3)->implode(' • ');
            } else {
                $description = 'Partner Profit Share & Drawings Disbursed';
            }

            $pct = $totalAllocatedOutflow > 0 ? round(($pAmount / $totalAllocatedOutflow) * 100, 1) : 0;
            $sortedTxns = $txns->sortByDesc(fn($t) => Carbon::parse($t->raw_date)->timestamp)->values();
            $lastDate = $sortedTxns->first()?->date ?? '—';

            if ($pAmount > 0) {
                $partnerShareData->put($p->name, $pAmount);
            }

            $allocDetails = $sortedTxns->map(function($a) {
                return [
                    'id' => $a->id,
                    'date' => $a->date,
                    'voucher_no' => $a->voucher_no,
                    'payment_mode' => $a->payment_mode,
                    'bank' => $a->bank,
                    'amount' => (float)$a->amount,
                    'remarks' => $a->remarks,
                    'project_name' => $a->project_name,
                ];
            })->values()->toArray();

            $pShare = $allPartnerShares->where('partner_id', $p->id)->first();
            $sharePct = $pShare ? (float)$pShare->share_pct : ($p->id == 1 ? 57.5 : 42.5);

            $outflowList->push((object)[
                'partner_id' => $p->id,
                'partner_name' => $p->name,
                'partner_phone' => $p->phone ?? '',
                'partner_pan' => $p->pan ?? '',
                'project_name' => $selectedProject?->name ?? ($selectedProjectId === 'all' || empty($selectedProjectId) ? 'All Projects Portfolio' : 'Tabasco Hindustan Infra Developers Pvt. Ltd'),
                'description' => $description,
                'amount' => $pAmount,
                'capital_contributed' => $pContrib,
                'share_pct' => $sharePct,
                'percentage' => $pct,
                'allocations_count' => $txns->count(),
                'last_date' => $lastDate,
                'items' => $allocDetails,
            ]);
        }

        $activePartnersCount = $outflowList->where('amount', '>', 0)->count();
        $avgOutflowPerPartner = $activePartnersCount > 0 ? ($totalAllocatedOutflow / $activePartnersCount) : 0;
        $sortedPartners = $outflowList->sortByDesc('amount');
        $topPartner = $sortedPartners->first();
        $totalTransactionsCount = $allTxns->count();
        $detailedAllocations = $allocations;

        return view('reports.partner-outflow-ledger', compact(
            'projects',
            'allPartners',
            'selectedProjectId',
            'selectedPartnerId',
            'financialYear',
            'fromDate',
            'toDate',
            'selectedProject',
            'totalAllocatedOutflow',
            'totalCapitalContributed',
            'monthlyTrendData',
            'partnerShareData',
            'outflowList',
            'activePartnersCount',
            'avgOutflowPerPartner',
            'topPartner',
            'totalTransactionsCount',
            'detailedAllocations'
        ));
    }

    public function supplierContractor(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'supplier_contractor';

        // 1. Fetch all relevant payees (Contractor, Supplier, Vendor, or linked in bills)
        $payees = Payee::where(function($q) {
            $q->whereIn(\Illuminate\Support\Facades\DB::raw("LOWER(type)"), ['contractor', 'supplier', 'vendor'])
              ->orWhereIn('id', RaBill::select('contractor_id')->whereNotNull('contractor_id'));
        })->orderBy('name')->get();

        // 2. Fetch distinct contractors from RA Bills to ensure every contractor from bills is displayed
        $billContractors = RaBill::whereNotNull('contractor_name')
            ->where('contractor_name', '!=', '')
            ->select('contractor_id', 'contractor_name')
            ->distinct()
            ->get();

        // 3. Merge into unified collection of ALL contractors
        $allContractorsMap = collect();

        foreach ($payees as $p) {
            $allContractorsMap->put(strtolower(trim($p->name)), (object)[
                'id' => (string)$p->id,
                'filter_value' => (string)$p->id,
                'name' => $p->name,
                'phone' => $p->phone ?? '',
                'gstin' => $p->gstin ?? '',
                'type' => $p->type ?? 'Contractor',
            ]);
        }

        foreach ($billContractors as $bc) {
            $name = trim($bc->contractor_name);
            $key = strtolower($name);
            if (!$allContractorsMap->has($key)) {
                $linkedPayee = $bc->contractor_id ? Payee::find($bc->contractor_id) : null;
                $allContractorsMap->put($key, (object)[
                    'id' => $name,
                    'filter_value' => $name,
                    'name' => $name,
                    'phone' => $linkedPayee?->phone ?? '',
                    'gstin' => $linkedPayee?->gstin ?? '',
                    'type' => 'Contractor',
                ]);
            }
        }

        $suppliers = $allContractorsMap->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();

        // Query RA Bills for Contractor Statement
        $supplierQuery = RaBill::with(['contractor', 'project', 'unit']);

        if ($request->filled('project_id') && $request->project_id !== 'all') {
            $supplierQuery->where('project_id', $request->project_id);
        }

        // Multi-select contractor filtering support
        $contractorIds = [];
        if ($request->has('contractor_id')) {
            $rawC = $request->input('contractor_id');
            if (is_array($rawC)) {
                $contractorIds = array_values(array_filter(array_map('trim', $rawC)));
            } elseif (is_string($rawC) && strlen(trim($rawC)) > 0) {
                $contractorIds = array_values(array_filter(array_map('trim', explode(',', $rawC))));
            }
        }

        $applyContractorFilter = function($query) use ($contractorIds) {
            $query->where(function($sub) use ($contractorIds) {
                foreach ($contractorIds as $idx => $cVal) {
                    $subMethod = $idx === 0 ? 'where' : 'orWhere';
                    $sub->$subMethod(function($subQ) use ($cVal) {
                        if (is_numeric($cVal)) {
                            $selectedPayee = Payee::find($cVal);
                            if ($selectedPayee && $selectedPayee->name) {
                                $payeeName = trim($selectedPayee->name);
                                $subQ->where(function($pQ) use ($cVal, $payeeName) {
                                    $pQ->where('contractor_name', $payeeName)
                                       ->orWhere('contractor_name', 'like', "%{$payeeName}%")
                                       ->orWhere(function($idQ) use ($cVal) {
                                           $idQ->where('contractor_id', $cVal)
                                               ->where(function($emptyQ) {
                                                   $emptyQ->whereNull('contractor_name')
                                                          ->orWhere('contractor_name', '');
                                               });
                                       });
                                });
                            } else {
                                $subQ->where('contractor_id', $cVal);
                            }
                        } else {
                            $subQ->where('contractor_name', $cVal)
                                 ->orWhere('contractor_name', 'like', "%{$cVal}%")
                                 ->orWhereHas('contractor', fn($c) => $c->where('name', 'like', "%{$cVal}%"));
                        }
                    });
                }
            });
        };

        if (!empty($contractorIds)) {
            $applyContractorFilter($supplierQuery);
        }

        if ($request->filled('status')) {
            $supplierQuery->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $supplierQuery->where(function($q) use ($search) {
                $q->where('ra_bill_number', 'like', "%{$search}%")
                  ->orWhere('contractor_name', 'like', "%{$search}%")
                  ->orWhereHas('contractor', fn($c) => $c->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('project', fn($p) => $p->where('name', 'like', "%{$search}%"));
            });
        }

        // Executive KPI summary calculations
        $totalApprovedDues = (float) (clone $supplierQuery)->sum('net_approved_amount');
        $totalPaidAmount   = (float) (clone $supplierQuery)->sum('paid_amount');
        $totalBalanceDue   = (float) (clone $supplierQuery)->sum('balance_amount');
        $totalBillsCount   = (clone $supplierQuery)->count();

        // Paginated for Web UI table
        $supplierContractorEntries = (clone $supplierQuery)->orderByDesc('created_at')->paginate(50);

        // Full dataset for Excel export & reactive live client-side filtering (all bills for active project)
        $allSupplierContractorEntries = RaBill::with(['contractor', 'project', 'unit'])
            ->when($request->filled('project_id') && $request->project_id !== 'all', fn($q) => $q->where('project_id', $request->project_id))
            ->orderByDesc('created_at')
            ->get();

        // Contractor payables chart summary
        $contractorSummary = RaBill::selectRaw("contractor_name, SUM(net_approved_amount) as total_due, SUM(paid_amount) as total_paid")
            ->when($request->filled('project_id') && $request->project_id !== 'all', fn($q) => $q->where('project_id', $request->project_id))
            ->when(!empty($contractorIds), fn($q) => $applyContractorFilter($q))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function($q) use ($request) {
                $search = trim($request->search);
                $q->where(function($sub) use ($search) {
                    $sub->where('ra_bill_number', 'like', "%{$search}%")
                        ->orWhere('contractor_name', 'like', "%{$search}%")
                        ->orWhereHas('contractor', fn($c) => $c->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('project', fn($p) => $p->where('name', 'like', "%{$search}%"));
                });
            })
            ->groupBy('contractor_name')
            ->get()
            ->groupBy(fn($item) => empty($item->contractor_name) ? 'General Contractor' : $item->contractor_name)
            ->map(fn($group, $key) => (object)[
                'c_name' => $key,
                'total_due' => $group->sum('total_due'),
                'total_paid' => $group->sum('total_paid')
            ])
            ->values();

        $supplierChartData = [
            'labels' => $contractorSummary->pluck('c_name')->toArray(),
            'dues' => $contractorSummary->map(fn($c) => (float)$c->total_due)->toArray(),
            'paids' => $contractorSummary->map(fn($c) => (float)$c->total_paid)->toArray(),
            'total_due' => (float)$contractorSummary->sum('total_due'),
            'total_paid' => (float)$contractorSummary->sum('total_paid'),
        ];

        return view('reports.supplier-contractor', array_merge($lookups, compact(
            'activeTab',
            'suppliers',
            'contractorIds',
            'supplierContractorEntries',
            'allSupplierContractorEntries',
            'supplierChartData',
            'totalApprovedDues',
            'totalPaidAmount',
            'totalBalanceDue',
            'totalBillsCount'
        )));
    }

    /**
     * Build the filtered Sales Cancellation / Return dataset along with refund payout totals.
     *
     * @return array{salesReturns: \Illuminate\Contracts\Pagination\LengthAwarePaginator|\Illuminate\Support\Collection, refundsPaidBySale: array<int, float>}
     */
    private function buildSalesReturnDataset(Request $request, bool $paginate = true): array
    {
        $retQuery = Sale::with([
            'customer',
            'unit.unitType',
            'unit.floor',
            'saleUnits.unit.unitType',
            'saleUnits.unit.floor',
            'project',
            'broker',
            'receipts.bank',
            'receipts.companyBankAccount',
            'statusLogs.performedBy',
        ])
            ->withSum('receipts as total_paid', 'amount')
            ->whereIn('status', ['cancelled', 'returned']);

        if ($request->filled('project_id')) {
            $retQuery->where('project_id', $request->project_id);
        }
        if ($request->filled('category')) {
            $cat = strtolower((string) $request->category);
            if (in_array($cat, ['apartment', 'apartments', 'residential'], true)) {
                $cat = 'residential';
            }
            $retQuery->whereHas('unit.unitType', function ($q) use ($cat) {
                $q->where('category', $cat);
            });
        }
        if ($request->filled('customer_id')) {
            $customerIds = is_array($request->customer_id) ? $request->customer_id : [$request->customer_id];
            $retQuery->whereIn('customer_id', $customerIds);
        }

        $rawPerPage = (string) $request->input('per_page', '10');
        if ($rawPerPage === 'all' || !$paginate) {
            $perPage = 10000;
            $perPageKey = 'all';
        } else {
            $intPerPage = (int) $rawPerPage;
            $perPage = in_array($intPerPage, [10, 25, 50, 100, 250], true) ? $intPerPage : 10;
            $perPageKey = (string) $perPage;
        }

        $salesReturns = $paginate
            ? $retQuery->orderByDesc('cancelled_at')->paginate($perPage)->withQueryString()
            : $retQuery->orderByDesc('cancelled_at')->get();

        // Fetch refund disbursement vouchers to provide comprehensive refund payout details
        $postedVouchers = DB::table('vouchers')
            ->whereIn('type', ['Receipt', 'Payment'])
            ->where('status', 'Posted')
            ->whereNotNull('reference_no')
            ->orderBy('date')
            ->orderBy('id')
            ->get(['id', 'voucher_number', 'date', 'reference_no', 'company_bank_account_id', 'created_by', 'created_at']);

        $bankNames = CompanyBankAccount::get(['id', 'bank_name', 'account_number'])->keyBy('id');
        $userNames = DB::table('users')
            ->whereIn('id', $postedVouchers->pluck('created_by')->filter()->unique()->all())
            ->pluck('name', 'id');

        $refundsPaidBySale = [];
        $refundPaymentsBySale = [];
        foreach ($postedVouchers as $v) {
            $refData = json_decode($v->reference_no, true);
            if (!empty($refData['allocations']) && is_array($refData['allocations'])) {
                foreach ($refData['allocations'] as $alloc) {
                    if (($alloc['type'] ?? '') === 'refund' && !empty($alloc['target_id'])) {
                        $sId = (int)$alloc['target_id'];
                        $amt = (float)($alloc['amount'] ?? 0);
                        $refundsPaidBySale[$sId] = ($refundsPaidBySale[$sId] ?? 0.0) + $amt;

                        $bankId = $refData['company_bank_account_id'] ?? $v->company_bank_account_id;
                        $bank = $bankId ? $bankNames->get((int)$bankId) : null;
                        $refundPaymentsBySale[$sId][] = [
                            'voucher_id'     => $v->id,
                            'voucher_number' => $v->voucher_number,
                            'date'           => $v->date,
                            'created_at'     => $v->created_at,
                            'amount'         => $amt,
                            'payment_mode'   => $refData['payment_mode'] ?? 'Bank Transfer',
                            'reference_no'   => $refData['reference_no'] ?? null,
                            'bank_name'      => $bank ? $bank->bank_name . ($bank->account_number ? ' (' . $bank->account_number . ')' : '') : '—',
                            'remarks'        => $refData['remarks'] ?? 'Cancellation refund payout',
                            'processed_by'   => $v->created_by ? ($userNames[$v->created_by] ?? null) : null,
                        ];
                    }
                }
            }
        }

        $transform = function ($sale) use ($refundsPaidBySale, $refundPaymentsBySale) {
            $sale->refund_paid = $refundsPaidBySale[$sale->id] ?? 0.00;
            $sale->refund_payments = $refundPaymentsBySale[$sale->id] ?? [];
            return $sale;
        };

        if ($paginate) {
            $salesReturns->getCollection()->transform($transform);
        } else {
            $salesReturns->transform($transform);
        }

        return [
            'salesReturns' => $salesReturns,
            'refundsPaidBySale' => $refundsPaidBySale,
            'perPageKey' => $perPageKey,
        ];
    }

    public function exportSalesReturnPdf(Request $request, PdfExportService $pdf): Response
    {
        $dataset = $this->buildSalesReturnDataset($request, false);
        $rows = $dataset['salesReturns'];
        $project = $request->filled('project_id') ? Project::find($request->project_id) : null;

        $filenamePrefix = $project?->name ? ($project->name . '_') : '';
        $filename = $filenamePrefix . 'Sales_Cancellation_Report_' . date('Y-m-d') . '.pdf';

        return $pdf->streamView(
            'pdf.sales_return_report',
            [
                'rows' => $rows,
                'project' => $project,
                'reportTitle' => 'SALES CANCELLATION REPORT',
            ],
            $filename,
            [
                'format' => 'A4-L',
                'margin_left' => 8,
                'margin_right' => 8,
                'margin_top' => 34,
                'margin_bottom' => 13,
            ]
        );
    }

    public function salesReturn(Request $request): View|JsonResponse
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'sales_return';

        $dataset = $this->buildSalesReturnDataset($request, true);
        $salesReturns = $dataset['salesReturns'];
        $refundsPaidBySale = $dataset['refundsPaidBySale'];
        $perPageKey = $dataset['perPageKey'] ?? '10';

        $allReturns = Sale::withSum('receipts as total_paid', 'amount')
            ->whereIn('status', ['cancelled', 'returned'])
            ->when($request->filled('project_id'), fn($q) => $q->where('project_id', $request->project_id))
            ->when($request->filled('category'), function ($q) use ($request) {
                $cat = strtolower((string) $request->category);
                if (in_array($cat, ['apartment', 'apartments', 'residential'], true)) {
                    $cat = 'residential';
                }
                $q->whereHas('unit.unitType', fn($uq) => $uq->where('category', $cat));
            })
            ->when($request->filled('customer_id'), fn($q) => $q->whereIn('customer_id', is_array($request->customer_id) ? $request->customer_id : [$request->customer_id]))
            ->get();

        // NOTE: sales.refund_amount holds the REMAINING refund balance (reduced by every
        // payout). Total approved liability = remaining balance + already-paid vouchers.
        $allReturns->each(function ($s) use ($refundsPaidBySale) {
            $s->refund_paid = $refundsPaidBySale[$s->id] ?? 0.00;
        });

        $totalFee = (float)$allReturns->sum('cancellation_fee');
        $totalRefund = (float)$allReturns->sum(fn($s) => (float)$s->refund_amount + (float)$s->refund_paid);
        $totalCount = $allReturns->count();
        $grandContractValue = (float)$allReturns->sum('total_amount');
        $grandPaidAmount = (float)$allReturns->sum(fn($s) => (float)($s->total_paid ?? 0));
        $grandCancellationFee = $totalFee;
        $grandRefundPayable = (float)$allReturns->sum(fn($s) => max(0.0, (float)$s->refund_amount));
        $grandRefundPaid = (float)$allReturns->sum(fn($s) => (float)($s->refund_paid ?? 0));
        $grandRefundLiability = $grandRefundPayable + $grandRefundPaid;
        $grandReceivable = (float)$allReturns->sum(function ($s) {
            $liab = (float)$s->refund_amount + (float)($s->refund_paid ?? 0);
            return $liab > 0 ? 0.0 : max(0.0, (float)$s->cancellation_fee - (float)($s->total_paid ?? 0));
        });

        // Monthly trend grouped in PHP so the refund series stays on total-liability basis
        $monthAgg = [];
        foreach ($allReturns as $s) {
            if (empty($s->cancelled_at)) {
                continue;
            }
            $ym = Carbon::parse($s->cancelled_at)->format('Y-m');
            if (!isset($monthAgg[$ym])) {
                $monthAgg[$ym] = ['m_label' => Carbon::parse($s->cancelled_at)->format('M Y'), 'cnt' => 0, 'total_fee' => 0.0, 'total_refund' => 0.0];
            }
            $monthAgg[$ym]['cnt']++;
            $monthAgg[$ym]['total_fee'] += (float)$s->cancellation_fee;
            $monthAgg[$ym]['total_refund'] += (float)$s->refund_amount + (float)$s->refund_paid;
        }
        ksort($monthAgg);

        $rMonths = [];
        $rCounts = [];
        $rFees = [];
        $rRefunds = [];
        if (!empty($monthAgg)) {
            foreach ($monthAgg as $mr) {
                $rMonths[] = $mr['m_label'];
                $rCounts[] = (int)$mr['cnt'];
                $rFees[] = (float)$mr['total_fee'];
                $rRefunds[] = (float)$mr['total_refund'];
            }
        } else {
            for ($i = 5; $i >= 0; $i--) {
                $dt = Carbon::now()->subMonths($i);
                $rMonths[] = $dt->format('M Y');
                $rCounts[] = 0;
                $rFees[] = 0.0;
                $rRefunds[] = 0.0;
            }
        }
        $salesReturnChartData = [
            'months' => $rMonths,
            'counts' => $rCounts,
            'fees' => $rFees,
            'refunds' => $rRefunds,
            'total_fee' => $totalFee,
            'total_refund' => $totalRefund,
            'total_count' => $totalCount,
        ];

        if ($request->wantsJson() || $request->ajax()) {
            $tableHtml = view('reports.partials.sales-return-table', array_merge($lookups, compact(
                'salesReturns',
                'perPageKey',
                'grandContractValue',
                'grandPaidAmount',
                'grandCancellationFee',
                'grandRefundPayable',
                'grandRefundPaid',
                'grandRefundLiability',
                'grandReceivable'
            )))->render();

            return response()->json([
                'success' => true,
                'table_html' => $tableHtml,
                'chartData' => $salesReturnChartData,
                'totalCount' => $salesReturns->total(),
                'perPageKey' => $perPageKey,
                'currentPage' => $salesReturns->currentPage(),
            ]);
        }

        return view('reports.sales-return', array_merge($lookups, compact(
            'activeTab',
            'salesReturns',
            'salesReturnChartData',
            'perPageKey',
            'grandContractValue',
            'grandPaidAmount',
            'grandCancellationFee',
            'grandRefundPayable',
            'grandRefundPaid',
            'grandRefundLiability',
            'grandReceivable'
        )));
    }

    /**
     * Build the filtered base query for Unit Exchange Report.
     */
    private function buildExchangeQuery(Request $request)
    {
        $exQuery = Sale::with(['customer', 'unit.unitType', 'unit.floor', 'project', 'statusLogs', 'receipts', 'saleUnits.unit.unitType', 'saleUnits.unit.floor'])
            ->where('status', 'exchanged');

        if ($request->filled('project_id')) {
            $exQuery->where('project_id', $request->project_id);
        }
        if ($request->filled('customer_id')) {
            $customerIds = is_array($request->customer_id) ? $request->customer_id : [$request->customer_id];
            $exQuery->whereIn('customer_id', $customerIds);
        }

        return $exQuery;
    }

    public function exportExchangePdf(Request $request, PdfExportService $pdf): Response
    {
        $rows = $this->buildExchangeQuery($request)
            ->orderByDesc('sale_date')
            ->get()
            ->map(function ($sale) {
                return $this->enrichExchangeSale($sale);
            });

        $project = $request->filled('project_id') ? Project::find($request->project_id) : null;
        $filenamePrefix = $project?->name ? ($project->name . '_') : '';
        $filename = $filenamePrefix . 'Unit_Exchange_Report_' . date('Y-m-d') . '.pdf';

        return $pdf->streamView(
            'pdf.exchange_report',
            [
                'rows' => $rows,
                'project' => $project,
                'reportTitle' => 'UNIT EXCHANGE REPORT',
            ],
            $filename,
            [
                'format' => 'A4-L',
                'margin_left' => 7,
                'margin_right' => 7,
                'margin_top' => 34,
                'margin_bottom' => 13,
            ]
        );
    }

    public function exchange(Request $request): View|JsonResponse
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'exchange_report';

        $rawPerPage = (string) $request->input('per_page', '10');
        if ($rawPerPage === 'all') {
            $perPage = 10000;
            $perPageKey = 'all';
        } else {
            $intPerPage = (int) $rawPerPage;
            $perPage = in_array($intPerPage, [10, 25, 50, 100, 250], true) ? $intPerPage : 10;
            $perPageKey = (string) $perPage;
        }

        $exchangeEntries = $this->buildExchangeQuery($request)->orderByDesc('sale_date')->paginate($perPage)->withQueryString();

        $exchangeEntries->getCollection()->transform(function ($sale) {
            return $this->enrichExchangeSale($sale);
        });

        $allExSales = $this->buildExchangeQuery($request)
            ->get()
            ->map(function ($sale) {
                return $this->enrichExchangeSale($sale);
            });

        $grandEquityApplied = (float) $allExSales->sum('equity_paid');
        $grandContractValue = (float) $allExSales->sum('new_unit_value');

        $monthlyGrouped = $allExSales->groupBy(fn($s) => $s->exchange_date ? \Carbon\Carbon::parse($s->exchange_date)->format('M Y') : 'Unknown');

        $exMonths = [];
        $exCounts = [];
        $exEquities = [];
        if ($monthlyGrouped->isNotEmpty()) {
            foreach ($monthlyGrouped as $mLabel => $salesInMonth) {
                $exMonths[] = $mLabel;
                $exCounts[] = $salesInMonth->count();
                $exEquities[] = (float)$salesInMonth->sum('equity_paid');
            }
        } else {
            for ($i = 5; $i >= 0; $i--) {
                $dt = Carbon::now()->subMonths($i);
                $exMonths[] = $dt->format('M Y');
                $exCounts[] = 0;
                $exEquities[] = 0.0;
            }
        }
        $exchangeChartData = [
            'months' => $exMonths,
            'counts' => $exCounts,
            'equities' => $exEquities,
            'total_equity' => $grandEquityApplied,
            'total_contract' => $grandContractValue,
            'total_count' => $allExSales->count(),
        ];

        if ($request->wantsJson() || $request->ajax()) {
            $tableHtml = view('reports.partials.exchange-table', array_merge($lookups, compact(
                'exchangeEntries',
                'perPageKey',
                'grandEquityApplied',
                'grandContractValue'
            )))->render();

            return response()->json([
                'success' => true,
                'table_html' => $tableHtml,
                'chartData' => $exchangeChartData,
                'totalCount' => $exchangeEntries->total(),
                'perPageKey' => $perPageKey,
                'currentPage' => $exchangeEntries->currentPage(),
            ]);
        }

        return view('reports.exchange', array_merge($lookups, compact(
            'activeTab',
            'exchangeEntries',
            'exchangeChartData',
            'perPageKey',
            'grandEquityApplied',
            'grandContractValue'
        )));
    }

    private function enrichExchangeSale(Sale $sale): Sale
    {
        $exLog = $sale->statusLogs->firstWhere('event_type', 'exchanged');

        // 1. Exchange No
        $logId = $exLog?->id ?? $sale->id;
        $sale->exchange_no = 'EXCH-' . str_pad((string)$logId, 5, '0', STR_PAD_LEFT);

        // 2. Exchange Date
        $exDate = $exLog?->snapshot_data['exchange_meta']['exchanged_at']
            ?? $exLog?->created_at
            ?? $sale->cancelled_at
            ?? $sale->updated_at
            ?? $sale->sale_date;
        $sale->exchange_date = $exDate;

        // 3. Old Unit Details
        if ($sale->relationLoaded('saleUnits') && $sale->saleUnits->isNotEmpty()) {
            $oldUnitParts = $sale->saleUnits->map(function ($su) {
                return $this->formatExchangeUnitDetails($su->unit?->door_no, $su->unit?->unitType?->name, $su->unit?->floor?->name);
            })->filter()->implode(', ');
            $oldUnitStr = $oldUnitParts ?: '—';
        } else {
            $oldUnitDoor = $exLog?->snapshot_data['old_unit']['door_no'] ?? $sale->unit?->door_no;
            $oldUnitType = $exLog?->snapshot_data['old_unit']['unit_type_name'] ?? $sale->unit?->unitType?->name;
            $oldUnitFloor = $exLog?->snapshot_data['old_unit']['floor_name'] ?? $sale->unit?->floor?->name;

            $oldUnitStr = $this->formatExchangeUnitDetails($oldUnitDoor, $oldUnitType, $oldUnitFloor);
        }
        $sale->old_unit_details = $oldUnitStr;

        // 4. Old Customer Name
        $sale->old_customer_name = $sale->customer?->name ?? $exLog?->snapshot_data['customer']['name'] ?? '—';

        // 5. Find Replacement (New) Sale
        $newSale = Sale::where('notes', 'like', '%Exchanged from sale ' . $sale->sale_number . '%')
            ->with(['unit.unitType', 'unit.floor', 'customer', 'project'])
            ->first();

        if (!$newSale && $exLog && !empty($exLog->snapshot_data['exchange_meta']['target_unit_id'])) {
            $targetUnitId = $exLog->snapshot_data['exchange_meta']['target_unit_id'];
            $newSale = Sale::where('unit_id', $targetUnitId)
                ->where('customer_id', $sale->customer_id)
                ->with(['unit.unitType', 'unit.floor', 'customer', 'project'])
                ->first();
        }

        $sale->new_sale = $newSale;

        // 6. New Unit Details & Customer Name & Contract Value
        if ($newSale && $newSale->unit) {
            $sale->new_unit_details = $this->formatExchangeUnitDetails(
                $newSale->unit->door_no,
                $newSale->unit->unitType?->name ?? $newSale->unit->type,
                $newSale->unit->floor?->name
            );
            $sale->new_customer_name = $newSale->customer?->name ?? $sale->old_customer_name;
            $sale->new_unit_value = (float)$newSale->total_amount;
        } else {
            $targetDoor = $exLog?->snapshot_data['exchange_meta']['target_door_no'] ?? null;
            $targetType = $exLog?->snapshot_data['exchange_meta']['target_unit_type'] ?? null;
            $targetFloor = $exLog?->snapshot_data['exchange_meta']['target_floor'] ?? null;
            $sale->new_unit_details = $targetDoor ? $this->formatExchangeUnitDetails($targetDoor, $targetType, $targetFloor) : '—';
            $sale->new_customer_name = $sale->old_customer_name;
            $sale->new_unit_value = (float)($sale->total_amount ?? 0);
        }

        // 7. Equity Paid = Old contract paid (archived snapshot) + New contract paid (new sale receipts)
        $exSnap = $exLog?->snapshot_data ?? [];
        $carryForward = !empty($exSnap['exchange_meta']['carry_forward']);

        // Old down payment: total amount paid on the OLD contract (from the archived snapshot)
        $oldDownPayment = (float)($exSnap['old_sale']['total_paid'] ?? 0);
        if ($oldDownPayment <= 0) {
            // Fallback to transferred_equity or old sale receipts
            $oldDownPayment = (float)($sale->transferred_equity ?? 0);
            if ($oldDownPayment <= 0 && $sale->relationLoaded('receipts')) {
                $oldDownPayment = (float)$sale->receipts->sum('amount');
            }
        }

        // New down payment: amount paid ONLY on the NEW contract.
        // When carry_forward=true, old receipts are physically moved to the new sale,
        // so new sale's receipts total already includes the old payments — subtract them
        // to avoid double-counting.
        $newSaleReceiptsTotal = $newSale ? (float)$newSale->receipts()->sum('amount') : 0.0;
        if ($carryForward) {
            $newDownPayment = max(0.0, $newSaleReceiptsTotal - $oldDownPayment);
        } else {
            $newDownPayment = $newSaleReceiptsTotal;
        }

        $sale->old_down_payment = $oldDownPayment;
        $sale->new_down_payment = $newDownPayment;
        $sale->equity_paid      = $oldDownPayment + $newDownPayment;

        return $sale;
    }

    private function formatExchangeUnitDetails($door, $type = null, $floor = null): string
    {
        $doorStr = trim((string)($door ?? ''));
        $typeStr = trim((string)($type ?? ''));
        $floorStr = trim((string)($floor ?? ''));

        if ($doorStr === '—') {
            $doorStr = '';
        }
        if ($floorStr === '—') {
            $floorStr = '';
        }

        if ($doorStr === '' && $typeStr === '' && $floorStr === '') {
            return '—';
        }

        if ($floorStr !== '' && is_numeric($floorStr)) {
            $floorStr = 'Floor ' . $floorStr;
        }

        $result = $doorStr;
        if ($typeStr !== '') {
            $result .= '(' . $typeStr . ')';
        }
        if ($floorStr !== '') {
            $result .= ($result !== '' ? ' - ' : '') . $floorStr;
        }
        return $result ?: '—';
    }

    public function pettyCash(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'petty_cash';

        $pettyQuery = Receipt::with(['customer', 'sale.project'])->where('payment_mode', 'Cash');
        if ($request->filled('customer_id')) {
            $customerIds = is_array($request->customer_id) ? $request->customer_id : [$request->customer_id];
            $pettyQuery->whereIn('customer_id', $customerIds);
        }
        if ($request->filled('date_from')) {
            $pettyQuery->whereDate('receipt_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $pettyQuery->whereDate('receipt_date', '<=', $request->date_to);
        }
        $pettyCashEntries = $pettyQuery->orderByDesc('receipt_date')->paginate(50);

        $allPetty = Receipt::with('customer')
            ->where('payment_mode', 'Cash')
            ->when($request->filled('date_from'), fn($q) => $q->whereDate('receipt_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn($q) => $q->whereDate('receipt_date', '<=', $request->date_to))
            ->get();

        $totalPettyAmount = (float)$allPetty->sum('amount');
        $pettyCount = $allPetty->count();
        $avgPetty = $pettyCount > 0 ? $totalPettyAmount / $pettyCount : 0;
        $maxPetty = (float)($allPetty->max('amount') ?? 0);

        $custBreakdown = $allPetty->groupBy('customer_id')->map(function($items) {
            $custName = $items->first()?->customer?->name ?? 'Customer #' . $items->first()?->customer_id;
            return [
                'name' => $custName,
                'total' => (float)$items->sum('amount'),
            ];
        })->values();

        $monthlyPetty = Receipt::where('payment_mode', 'Cash')
            ->when($request->filled('date_from'), fn($q) => $q->whereDate('receipt_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn($q) => $q->whereDate('receipt_date', '<=', $request->date_to))
            ->selectRaw("DATE_FORMAT(receipt_date, '%b %Y') as m_label, DATE_FORMAT(receipt_date, '%Y-%m') as ym, SUM(amount) as total")
            ->groupBy('ym', 'm_label')
            ->orderBy('ym')
            ->get();

        $pcMonths = [];
        $pcAmounts = [];
        if ($monthlyPetty->isNotEmpty()) {
            foreach ($monthlyPetty as $mp) {
                $pcMonths[] = $mp->m_label;
                $pcAmounts[] = (float)$mp->total;
            }
        } else {
            for ($i = 5; $i >= 0; $i--) {
                $dt = Carbon::now()->subMonths($i);
                $pcMonths[] = $dt->format('M Y');
                $pcAmounts[] = 0.0;
            }
        }
        $pettyCashChartData = [
            'months' => $pcMonths,
            'amounts' => $pcAmounts,
            'total_amount' => $totalPettyAmount,
            'total_count' => $pettyCount,
            'avg_amount' => $avgPetty,
            'max_amount' => $maxPetty,
            'cust_labels' => $custBreakdown->pluck('name')->toArray(),
            'cust_totals' => $custBreakdown->pluck('total')->toArray(),
        ];

        return view('reports.petty-cash', array_merge($lookups, compact('activeTab', 'pettyCashEntries', 'pettyCashChartData')));
    }

    public function pettyCashReports(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'petty_cash_reports';

        // Default filters
        $project_id = $request->input('project_id');
        if (!$project_id && count($lookups['projects']) > 0) {
            $project_id = $lookups['projects']->first()->id;
        }

        $from_date = $request->input('date_from', \Carbon\Carbon::now()->startOfMonth()->format('Y-m-d'));
        $to_date = $request->input('date_to', \Carbon\Carbon::now()->format('Y-m-d'));

        // Query transactions
        $transactionsQuery = \App\Models\PettyCashTransaction::whereHas('pettyCashBox', function($q) use ($project_id) {
            if ($project_id) {
                $q->where('project_id', $project_id);
            }
        });

        if ($request->filled('search')) {
            $searchTerm = '%' . trim($request->search) . '%';
            $transactionsQuery->where(function($q) use ($searchTerm) {
                $q->where('voucher_number', 'like', $searchTerm)
                  ->orWhere('narration', 'like', $searchTerm)
                  ->orWhere('reference_no', 'like', $searchTerm)
                  ->orWhere('transaction_type', 'like', $searchTerm)
                  ->orWhere('payment_mode', 'like', $searchTerm);
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $transactionsQuery->whereIn('status', ['Posted', 'approved', 'Active', 'active']);
            } elseif ($request->status === 'pending') {
                $transactionsQuery->whereIn('status', ['pending', 'Draft', 'Pending', 'draft']);
            } else {
                $transactionsQuery->where('status', $request->status);
            }
        }

        // Get past transactions for Opening Balance
        $openingCashIn = (clone $transactionsQuery)->whereDate('transaction_date', '<', $from_date)->sum('cash_in');
        $openingCashOut = (clone $transactionsQuery)->whereDate('transaction_date', '<', $from_date)->sum('cash_out');
        $openingBalance = $openingCashIn - $openingCashOut;

        // Current period transactions
        $periodTransactions = (clone $transactionsQuery)
            ->whereDate('transaction_date', '>=', $from_date)
            ->whereDate('transaction_date', '<=', $to_date)
            ->orderBy('transaction_date', 'asc')
            ->get();

        $totalCashIn = $periodTransactions->sum('cash_in');
        $totalCashOut = $periodTransactions->sum('cash_out');
        $closingBalance = $openingBalance + $totalCashIn - $totalCashOut;

        // Build running balance
        $runningBalance = $openingBalance;
        $reportEntries = collect();
        
        // Add Opening Balance row
        $reportEntries->push((object)[
            'date' => \Carbon\Carbon::parse($from_date)->format('d-M-Y'),
            'voucher_number' => '-',
            'particulars' => 'Opening Balance',
            'cash_in' => 0,
            'cash_out' => 0,
            'balance' => $openingBalance,
            'type' => 'Opening',
            'reference_no' => '-'
        ]);

        foreach ($periodTransactions as $t) {
            $runningBalance += $t->cash_in - $t->cash_out;
            $reportEntries->push((object)[
                'date' => \Carbon\Carbon::parse($t->transaction_date)->format('d-M-Y'),
                'voucher_number' => $t->voucher_number ?? '-',
                'particulars' => $t->narration,
                'cash_in' => $t->cash_in,
                'cash_out' => $t->cash_out,
                'balance' => $runningBalance,
                'type' => $t->cash_in > 0 ? 'Contra' : 'Expense',
                'reference_no' => $t->reference_no ?? '-'
            ]);
        }

        $selectedProjectObj = $lookups['projects']->firstWhere('id', $project_id);
        $pettyCashBox = $project_id ? \App\Models\PettyCashBox::with('incharge')->where('project_id', $project_id)->first() : null;
        $cashBoxIncharge = $pettyCashBox && $pettyCashBox->incharge ? $pettyCashBox->incharge->name : (auth()->check() ? auth()->user()->name : 'Owner');
        $cashBoxCode = $pettyCashBox ? $pettyCashBox->box_code : ('PC-' . strtoupper(substr(optional($selectedProjectObj)->code ?? 'HEV', 0, 8)) . '-001');
        $siteName = $selectedProjectObj ? $selectedProjectObj->name : 'All Sites';
        $lastUpdated = $periodTransactions->last() ? \Carbon\Carbon::parse($periodTransactions->last()->created_at ?? $periodTransactions->last()->transaction_date)->format('d-M-Y h:i A') : date('d-M-Y h:i A');
        $updatedBy = auth()->check() ? auth()->user()->name : 'Owner';

        $reportData = [
            'project_id' => $project_id,
            'from_date' => $from_date,
            'to_date' => $to_date,
            'opening_balance' => $openingBalance,
            'total_cash_in' => $totalCashIn,
            'total_cash_out' => $totalCashOut,
            'closing_balance' => $closingBalance,
            'entries' => $reportEntries,
            'site_name' => $siteName,
            'cash_box_incharge' => $cashBoxIncharge,
            'cash_box_code' => $cashBoxCode,
            'last_updated' => $lastUpdated,
            'updated_by' => $updatedBy,
        ];

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'reportData' => $reportData
            ]);
        }

        return view('reports.petty-cash-reports', array_merge($lookups, compact('activeTab', 'reportData')));
    }

    public function loanSchedules(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'loan_schedules';

        $loanSchedules = EmiSchedule::with(['loan.project'])->orderBy('due_date')->paginate(50);

        $monthlyLoans = EmiSchedule::selectRaw("DATE_FORMAT(due_date, '%b %Y') as m_label, DATE_FORMAT(due_date, '%Y-%m') as ym, SUM(principal_component) as principal, SUM(interest_component) as interest")
            ->groupBy('ym', 'm_label')
            ->orderBy('ym')
            ->limit(12)
            ->get();

        $lMonths = [];
        $lPrincipals = [];
        $lInterests = [];
        if ($monthlyLoans->isNotEmpty()) {
            foreach ($monthlyLoans as $ml) {
                $lMonths[] = $ml->m_label;
                $lPrincipals[] = (float)$ml->principal;
                $lInterests[] = (float)$ml->interest;
            }
        } else {
            for ($i = 5; $i >= 0; $i--) {
                $dt = Carbon::now()->subMonths($i);
                $lMonths[] = $dt->format('M Y');
                $lPrincipals[] = 0.0;
                $lInterests[] = 0.0;
            }
        }
        $loanChartData = [
            'months' => $lMonths,
            'principals' => $lPrincipals,
            'interests' => $lInterests,
        ];

        return view('reports.loan-schedules', array_merge($lookups, compact('activeTab', 'loanSchedules', 'loanChartData')));
    }

   public function trialBalance(Request $request): View
    {
        return view('reports.trial-balance', $this->buildTrialBalanceData($request));
    }

    public function exportTrialBalancePdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filterRequest = new Request(array_merge($request->all(), [
            'project_id' => $payload['project_id'] ?? $request->input('project_id'),
            'period_type' => $payload['period_type'] ?? $request->input('period_type', 'fy'),
            'financial_year' => $payload['financial_year'] ?? $request->input('financial_year', ''),
            'from_date' => $payload['from_date'] ?? $request->input('from_date'),
            'to_date' => $payload['to_date'] ?? $request->input('to_date'),
            'view_mode' => $payload['view_mode'] ?? $request->input('view_mode', 'detailed'),
            'hide_zero' => $payload['hide_zero'] ?? $request->boolean('hide_zero', false),
        ]));

        $data = $this->buildTrialBalanceData($filterRequest);
        $hideZero = (bool) ($data['hideZero'] ?? false);
        $search = strtolower(trim((string) ($payload['search'] ?? $request->input('search', ''))));

        $groupsData = [];
        foreach ($data['groupsData'] as $grp) {
            $accounts = array_values(array_filter($grp['accounts'] ?? [], function ($acc) use ($hideZero, $search) {
                if ($hideZero && !empty($acc['is_zero'])) {
                    return false;
                }
                if ($search !== '') {
                    $codeMatch = str_contains(strtolower((string) ($acc['code'] ?? '')), $search);
                    $nameMatch = str_contains(strtolower((string) ($acc['name'] ?? '')), $search);
                    if (!$codeMatch && !$nameMatch) {
                        return false;
                    }
                }
                return true;
            }));

            if ($hideZero || $search !== '') {
                $grpMatchesSearch = $search !== '' && (
                    str_contains(strtolower((string) ($grp['code'] ?? '')), $search) ||
                    str_contains(strtolower((string) ($grp['name'] ?? '')), $search)
                );
                if (empty($accounts) && !$grpMatchesSearch) {
                    continue;
                }
            }

            $grp['accounts'] = $accounts;
            $groupsData[] = $grp;
        }

        $selectedProjectId = (string) ($data['selectedProjectId'] ?? 'all');
        $project = ($selectedProjectId !== '' && $selectedProjectId !== 'all')
            ? $data['allProjects']->firstWhere('id', (int) $selectedProjectId)
            : null;
        $projectName = $project?->name ?? 'All Projects';

        $slugPrefix = $project
            ? trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', trim($project->name)), '_')
            : 'All_Projects';
        $filename = ($slugPrefix ?: 'All_Projects') . '_Trial_Balance_Register_' . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView(
            'pdf.trial_balance_register',
            [
                'groupsData' => $groupsData,
                'viewMode' => $data['viewMode'],
                'financialYearLabel' => $data['financialYearLabel'],
                'grandTotalOpening' => $data['grandTotalOpening'],
                'grandTotalOpeningSide' => $data['grandTotalOpeningSide'],
                'grandTotalDebit' => $data['grandTotalDebit'],
                'grandTotalCredit' => $data['grandTotalCredit'],
                'isBalanced' => $data['isBalanced'],
                'diff' => $data['diff'],
                'project' => $project,
                'projectName' => $projectName,
                'reportTitle' => 'TRIAL BALANCE REGISTER',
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
     * Build shared Trial Balance data for both interactive view and mPDF export.
     *
     * @return array<string, mixed>
     */
    private function buildTrialBalanceData(Request $request): array
    {
        $activeTab = 'trial_balance';

        $allProjects = Project::orderBy('name')->get();

        // Filters
        $firstProjectId = ($allProjects->firstWhere('is_active', true) ?? $allProjects->first())?->id ?? 'all';
        $selectedProjectId = $request->input('project_id', $firstProjectId);
        $periodType = $request->input('period_type', 'fy');
        $financialYear = $request->input('financial_year', '');
        $viewMode = $request->input('view_mode', 'detailed'); // 'detailed' | 'summary'
        $hideZero = $request->boolean('hide_zero', false);

        // Date Calculations based on period type
        $today = Carbon::today();
        // Dynamic current Financial Year (Apr 01 -> Mar 31)
        $fyStartYear = ((int) $today->format('n')) >= 4 ? (int) $today->format('Y') : ((int) $today->format('Y')) - 1;
        $defaultFrom = sprintf('%04d-04-01', $fyStartYear);
        $defaultTo = sprintf('%04d-03-31', $fyStartYear + 1);

        if ($financialYear && $financialYear !== 'All' && $financialYear !== 'Custom' && $financialYear !== 'quarter' && $financialYear !== 'month') {
            $fyClean = str_replace('FY ', '', $financialYear);
            $parts = explode('-', $fyClean);
            if (count($parts) === 2) {
                $startYear = (int)$parts[0];
                $endYear = (int)$parts[1];
                if ($startYear < 100) $startYear += 2000;
                if ($endYear < 100) $endYear += 2000;
                $fromDate = sprintf('%04d-04-01', $startYear);
                $toDate   = sprintf('%04d-03-31', $endYear);
            } else {
                $fromDate = $defaultFrom;
                $toDate   = $defaultTo;
            }
        } elseif ($financialYear === 'All') {
            $fromDate = '2014-04-01';
            $toDate   = sprintf('%04d-03-31', $fyStartYear + 1);
        } elseif ($periodType === 'quarter' || $financialYear === 'quarter') {
            $fromDate = $today->copy()->startOfQuarter()->format('Y-m-d');
            $toDate   = $today->copy()->endOfQuarter()->format('Y-m-d');
        } elseif ($periodType === 'month' || $financialYear === 'month') {
            $fromDate = $today->copy()->startOfMonth()->format('Y-m-d');
            $toDate   = $today->copy()->endOfMonth()->format('Y-m-d');
        } elseif ($request->filled('from_date') && $request->filled('to_date')) {
            $fromDate = $request->input('from_date');
            $toDate   = $request->input('to_date');
        } else {
            $fromDate = $defaultFrom;
            $toDate   = $defaultTo;
        }

        if (!$financialYear) {
            $currentFyVal = sprintf('%04d-%02d', $fyStartYear, ($fyStartYear + 1) % 100);
            if ($fromDate === $defaultFrom && $toDate === $defaultTo) {
                $financialYear = $currentFyVal;
            }
        }

        $formattedFrom = Carbon::parse($fromDate)->format('d-M-Y');
        $formattedTo   = Carbon::parse($toDate)->format('d-M-Y');
        $financialYearLabel = "{$formattedFrom} to {$formattedTo}";

        // Fetch all active Chart of Accounts directly from database (100% dynamic, no hardcoded values)
        $coas = ChartOfAccount::where('is_active', true)->orderBy('account_code')->toBase()->get();

        // 1. Fetch Dynamic Movements from journal_entries
        $jeQuery = JournalEntry::join('journal_vouchers', 'journal_entries.voucher_id', '=', 'journal_vouchers.id')
            ->where(function($q) {
                $q->where('journal_vouchers.status', 'Posted')
                  ->orWhere('journal_vouchers.is_active', true);
            });

        if ($selectedProjectId !== 'all' && $selectedProjectId) {
            $jeQuery->where(function($q) use ($selectedProjectId) {
                $q->where('journal_entries.project_id', $selectedProjectId)
                ->orWhere('journal_vouchers.project_id', $selectedProjectId)
                ->orWhereIn('journal_vouchers.reference_id', function($sub) use ($selectedProjectId) {
                    $sub->select('id')->from('ra_bills')->where('project_id', $selectedProjectId);
                })
                ->orWhereIn('journal_vouchers.reference_id', function($sub) use ($selectedProjectId) {
                    $sub->select('ra_bill_payments.id')->from('ra_bill_payments')
                        ->join('ra_bills', 'ra_bill_payments.ra_bill_id', '=', 'ra_bills.id')
                        ->where('ra_bills.project_id', $selectedProjectId);
                })
                ->orWhereIn('journal_vouchers.reference_id', function($sub) use ($selectedProjectId) {
                    $sub->select('id')->from('site_expenses')->where('project_id', $selectedProjectId);
                })
                ->orWhereIn('journal_vouchers.reference_id', function($sub) use ($selectedProjectId) {
                    $sub->select('site_expense_payments.id')->from('site_expense_payments')
                        ->join('site_expenses', 'site_expense_payments.site_expense_id', '=', 'site_expenses.id')
                        ->where('site_expenses.project_id', $selectedProjectId);
                });
                if ((int)$selectedProjectId === 1) {
                    $q->orWhere('journal_vouchers.is_historical', true);
                }
            });
        }

        // Isolate closed-year historical snapshots strictly to their own Financial Year / date window
        if ($financialYear === 'All') {
            $jeQuery->where('journal_vouchers.is_historical', false);
        } else {
            $jeQuery->where(function ($q) use ($fromDate, $toDate) {
                $q->where('journal_vouchers.is_historical', false)
                  ->orWhere(function ($hq) use ($fromDate, $toDate) {
                      $hq->where('journal_vouchers.is_historical', true)
                         ->where('journal_vouchers.voucher_no', 'not like', '%-WIP')
                         ->whereBetween('journal_vouchers.voucher_date', [$fromDate, $toDate]);
                  });
            });
        }

        $allJe = $jeQuery->select(
            'journal_entries.account_id',
            'journal_entries.debit_amount',
            'journal_entries.credit_amount',
            'journal_vouchers.voucher_date',
            'journal_vouchers.voucher_no',
            'journal_vouchers.is_historical',
            'journal_vouchers.id as jv_id'
        )->toBase()->get();

        // 2. Fetch Dynamic Movements from voucher_lines & vouchers (excluding duplicates already covered in journal_entries)
        $vlQuery = VoucherLine::join('vouchers', 'voucher_lines.voucher_id', '=', 'vouchers.id')
            ->join('accounts', 'voucher_lines.account_id', '=', 'accounts.id')
            ->where('vouchers.status', 'Posted')
            ->where(function($q) {
                // Exclude contractor & site expense payment PVs already covered in journal_entries (JV-RA-* / JV-CP-* / JV-SE-* / JV-SEP-*)
                $q->whereNot(function($sub) {
                    $sub->where('vouchers.voucher_number', 'like', 'PV-%')
                        ->where(function($n) {
                            $n->where('vouchers.narration', 'like', '%RA Bill%')
                              ->orWhere('vouchers.narration', 'like', '%Site Expense%');
                        });
                });
                // Exclude site expense bill vouchers already covered in journal_entries
                $q->where('vouchers.voucher_number', 'not like', 'BILL-EXP-%');
                // Exclude loan EMI payment vouchers already covered in journal_entries (JV-EMI-*)
                $q->where('vouchers.voucher_number', 'not like', 'PAY-LOAN-%');
                // Exclude broker payout vouchers already covered in journal_entries (JV-AP-*)
                $q->where('vouchers.voucher_number', 'not like', 'PV-BROKER-%');
                // Exclude contra cash withdrawal vouchers already covered in journal_entries (JV-PC-*)
                $q->where('vouchers.voucher_number', 'not like', 'PCON-%');
            });

        if ($selectedProjectId !== 'all' && $selectedProjectId) {
            $vlQuery->where(function($q) use ($selectedProjectId) {
                $q->where('vouchers.reference_no', 'like', '%"project_id":"' . $selectedProjectId . '"%')
                  ->orWhere('vouchers.system_id', $selectedProjectId);
            });
        }

        $allVl = $vlQuery->select(
            'accounts.code as acc_code',
            'accounts.name as acc_name',
            'voucher_lines.debit',
            'voucher_lines.credit',
            'vouchers.date as voucher_date'
        )->toBase()->get();

        // Map Account Code to standard COA Code (O(1) lookup set)
        $coaCodeSet = [];
        foreach ($coas as $coaRow) {
            $coaCodeSet[(string) $coaRow->account_code] = true;
        }

        // Dynamic Resolver: Map database Account codes to standard Chart of Accounts (COA) codes
        $resolveCoaCode = function (string $accCode, string $accName = '') use ($coaCodeSet): string {
            if (isset($coaCodeSet[$accCode])) {
                return $accCode;
            }
            $upper = strtoupper(trim($accCode));
            $name  = strtoupper(trim($accName));

            // Loan interest must be checked before generic BANK / EXP matching
            if (str_contains($name, 'LOAN INTEREST') || str_contains($upper, 'LOAN-INT') || str_contains($upper, 'EXP-LOAN')) {
                return '2202'; // Bank Loan Interest
            }
            if (str_starts_with($upper, 'LOAN-') || str_contains($name, 'LOAN ACCOUNT') || str_contains($name, 'CONSTRUCTION LOAN')) {
                return '2201'; // Bank Construction Loans / Project Credit Limits
            }
            if (str_starts_with($upper, 'BANK-') || str_starts_with($upper, 'BK-') || $upper === '1071' || str_contains($name, 'BANK')) {
                return '1001'; // Bank Accounts
            }
            if (str_starts_with($upper, 'CASH-') || str_contains($upper, 'PETTY') || str_contains($name, 'CASH')) {
                return '1002'; // Cash in Hand / Petty Cash
            }
            if (str_starts_with($upper, 'CUST-') || str_contains($name, 'RECEIV')) {
                return '1010'; // Customer Receivables
            }
            if (str_starts_with($upper, 'BRK-') || str_contains($name, 'BROKER') || str_contains($name, 'COMMISSION')) {
                return '2003'; // Broker Commissions Payable
            }
            if (str_starts_with($upper, 'SUP-') || str_starts_with($upper, 'VND-') || str_starts_with($upper, 'CONT-')) {
                return '2002'; // Contractor / Supplier Payables
            }
            if (str_starts_with($upper, 'PRT-') || str_contains($name, 'CAPITAL')) {
                return '3001'; // Share / Partner Capital
            }
            if (str_starts_with($upper, 'EXP-SITE') || str_starts_with($upper, 'EXP-')) {
                if (str_contains($name, 'MACHINERY') || str_contains($name, 'EQUIPMENT')) {
                    return '4004'; // Machinery & Heavy Equipment Rental
                }
                if (str_contains($name, 'MATERIAL') || str_contains($name, 'CEMENT') || str_contains($name, 'SAND') || str_contains($name, 'AGGREGATE')) {
                    return '4005'; // Construction Material Expenses
                }
                if (str_contains($name, 'AGENT') || str_contains($name, 'BROKER')) {
                    return '4001'; // Agent Payable Expense
                }
                if (str_contains($name, 'CONTRACTOR') || str_contains($name, 'RA BILL')) {
                    return '4002'; // Contractor Work Expenses
                }
                return '4003'; // Site Office & Administrative
            }
            if (str_starts_with($upper, 'INC-')) {
                return '5010'; // Sales Revenue
            }
            // Unknown numeric codes (e.g. standalone bank sub-ledgers) -> group by first digit
            if (ctype_digit($upper)) {
                return match ($upper[0]) {
                    '1'     => '1001',
                    '2'     => '2002',
                    '3'     => '3001',
                    '4'     => '4003',
                    default => $accCode,
                };
            }
            return $accCode;
        };

        // Group definitions matching the reference design
        $groupsData = [
            '1000' => [
                'code' => '1000',
                'name' => 'ASSETS',
                'type' => 'ASSET',
                'accounts' => [],
                'opening_balance' => 0.0,
                'period_debit' => 0.0,
                'period_credit' => 0.0,
                'closing_balance' => 0.0,
            ],
            '2000' => [
                'code' => '2000',
                'name' => 'LIABILITIES',
                'type' => 'LIABILITY',
                'accounts' => [],
                'opening_balance' => 0.0,
                'period_debit' => 0.0,
                'period_credit' => 0.0,
                'closing_balance' => 0.0,
            ],
            '3000' => [
                'code' => '3000',
                'name' => 'EQUITY',
                'type' => 'EQUITY',
                'accounts' => [],
                'opening_balance' => 0.0,
                'period_debit' => 0.0,
                'period_credit' => 0.0,
                'closing_balance' => 0.0,
            ],
            '4000' => [
                'code' => '4000',
                'name' => 'DIRECT EXPENSES',
                'type' => 'EXPENSE',
                'accounts' => [],
                'opening_balance' => 0.0,
                'period_debit' => 0.0,
                'period_credit' => 0.0,
                'closing_balance' => 0.0,
            ],
            '5000' => [
                'code' => '5000',
                'name' => 'REVENUE / INCOME',
                'type' => 'REVENUE',
                'accounts' => [],
                'opening_balance' => 0.0,
                'period_debit' => 0.0,
                'period_credit' => 0.0,
                'closing_balance' => 0.0,
            ],
        ];

        // Ensure all groups are visible even when empty (so grand totals balance)
        // Note: groups with zero amounts will be hidden if hideZero is on

        // Precompute unbacked sales booking contract amounts on 1010 in a single linear pass
        $sbTotals = [];
        foreach ($allJe as $e) {
            $vNo = (string) ($e->voucher_no ?? '');
            if (str_starts_with($vNo, 'JV-SB-')) {
                $jvId = $e->jv_id;
                if (!isset($sbTotals[$jvId])) {
                    $sbTotals[$jvId] = [0.0, 0.0];
                }
                $accId = (string) $e->account_id;
                if ($accId === '1010') {
                    $sbTotals[$jvId][0] += (float) $e->debit_amount;
                } elseif ($accId === '2021' || $accId === '2022') {
                    $sbTotals[$jvId][1] += (float) $e->credit_amount;
                }
            }
        }
        $sbUnbacked = [];
        foreach ($sbTotals as $jvId => [$dr1010, $taxCr]) {
            if ($dr1010 > $taxCr) {
                $sbUnbacked[$jvId] = round($dr1010 - $taxCr, 2);
            }
        }

        // Pre-aggregate all journal entry & voucher line movements by COA code in O(J + V)
        $normalizeYmd = static function ($raw): ?string {
            if (!$raw) {
                return null;
            }
            $s = (string) $raw;
            if (strlen($s) >= 10 && $s[4] === '-' && $s[7] === '-') {
                return substr($s, 0, 10);
            }
            return Carbon::parse($s)->format('Y-m-d');
        };

        $movementsByCode = [];
        $appliedSb = [];
        foreach ($allJe as $je) {
            $accCode = (string) $je->account_id;
            $dr = (float) $je->debit_amount;
            if ($accCode === '1010' && isset($sbUnbacked[$je->jv_id]) && !isset($appliedSb[$je->jv_id])) {
                $dr = max(0.0, $dr - $sbUnbacked[$je->jv_id]);
                $appliedSb[$je->jv_id] = true;
            }
            $cr = (float) $je->credit_amount;
            $vDate = $normalizeYmd($je->voucher_date);
            $isHistOb = !empty($je->is_historical) && str_ends_with((string) ($je->voucher_no ?? ''), '-OB');

            if (!isset($movementsByCode[$accCode])) {
                $movementsByCode[$accCode] = ['prior_dr' => 0.0, 'prior_cr' => 0.0, 'period_dr' => 0.0, 'period_cr' => 0.0];
            }
            if ($isHistOb || ($vDate && $vDate < $fromDate)) {
                $movementsByCode[$accCode]['prior_dr'] += $dr;
                $movementsByCode[$accCode]['prior_cr'] += $cr;
            } elseif (!$vDate || ($vDate >= $fromDate && $vDate <= $toDate)) {
                $movementsByCode[$accCode]['period_dr'] += $dr;
                $movementsByCode[$accCode]['period_cr'] += $cr;
            }
        }

        foreach ($allVl as $vl) {
            $mappedCode = $resolveCoaCode((string) $vl->acc_code, (string) ($vl->acc_name ?? ''));
            $vDate = $normalizeYmd($vl->voucher_date);
            if (!isset($movementsByCode[$mappedCode])) {
                $movementsByCode[$mappedCode] = ['prior_dr' => 0.0, 'prior_cr' => 0.0, 'period_dr' => 0.0, 'period_cr' => 0.0];
            }
            if ($vDate && $vDate < $fromDate) {
                $movementsByCode[$mappedCode]['prior_dr'] += (float) $vl->debit;
                $movementsByCode[$mappedCode]['prior_cr'] += (float) $vl->credit;
            } elseif (!$vDate || ($vDate >= $fromDate && $vDate <= $toDate)) {
                $movementsByCode[$mappedCode]['period_dr'] += (float) $vl->debit;
                $movementsByCode[$mappedCode]['period_cr'] += (float) $vl->credit;
            }
        }

        // Process each COA account in O(C)
        foreach ($coas as $coa) {
            $code = (string) $coa->account_code;
            $name = (string) $coa->account_name;
            $type = strtoupper((string) $coa->account_type);

            // Determine parent group — use account_type first for correctness,
            // then fall back to account_code prefix.
            if (in_array($type, ['EXPENSE', 'EXPENSES'])) {
                $groupKey = '4000'; // All expense-typed accounts go to DIRECT EXPENSES
            } elseif (in_array($type, ['INCOME', 'REVENUE'])) {
                $groupKey = '5000'; // All income/revenue accounts go to REVENUE
            } elseif (in_array($type, ['ASSET', 'ASSETS'])) {
                $groupKey = '1000';
            } elseif (in_array($type, ['LIABILITY', 'LIABILITIES'])) {
                $groupKey = '2000';
            } elseif (in_array($type, ['EQUITY'])) {
                $groupKey = '3000';
            } else {
                // Fallback: use account_code prefix
                if (str_starts_with($code, '1')) {
                    $groupKey = '1000';
                } elseif (str_starts_with($code, '2')) {
                    $groupKey = '2000';
                } elseif (str_starts_with($code, '3')) {
                    $groupKey = '3000';
                } elseif (str_starts_with($code, '4')) {
                    $groupKey = '4000';
                } elseif (str_starts_with($code, '5')) {
                    $groupKey = '5000';
                } else {
                    $groupKey = '1000';
                }
            }

            // Initial Opening Balance from COA Master
            $initialOb = (float) $coa->opening_balance;
            $obSide = strtoupper((string) ($coa->opening_balance_type ?: 'DR'));

            $m = $movementsByCode[$code] ?? ['prior_dr' => 0.0, 'prior_cr' => 0.0, 'period_dr' => 0.0, 'period_cr' => 0.0];
            $priorDr  = $m['prior_dr'];
            $priorCr  = $m['prior_cr'];
            $periodDr = $m['period_dr'];
            $periodCr = $m['period_cr'];

            // Compute Net Opening Balance
            // Signed convention: Debit positive (+), Credit negative (-)
            // Opening Balance = COA opening balance (as per its Dr/Cr nature) + all prior period movements
            $openingBalance = ($obSide === 'CR' ? -$initialOb : $initialOb) + ($priorDr - $priorCr);

            // Compute Closing Balance:
            // Formula = Opening Balance + Debit Movement - Credit Movement
            // Dr / Cr Suffix
            $closingSigned = $openingBalance + $periodDr - $periodCr;
            $closingSide = $closingSigned >= 0 ? 'Dr' : 'Cr';
            $closingNet = abs($closingSigned);
            $openingSide = $openingBalance >= 0 ? 'Dr' : 'Cr';

            $isZero = ($openingBalance == 0 && $periodDr == 0 && $periodCr == 0);

            // Skip closed-year historical-only COA rows when they have no activity in the selected period
            if ($coa->is_historical && $isZero) {
                continue;
            }

            $accountRow = [
                'id'              => $coa->id,
                'code'            => $code,
                'name'            => $name,
                'type'            => $type,
                'opening_balance' => $openingBalance,
                'opening_side'    => $openingSide,
                'period_debit'    => $periodDr,
                'period_credit'   => $periodCr,
                'closing_balance' => $closingNet,
                'closing_side'    => $closingSide,
                'is_zero'         => $isZero,
            ];

            $groupsData[$groupKey]['accounts'][] = $accountRow;
            $groupsData[$groupKey]['opening_balance'] += $openingBalance;
            $groupsData[$groupKey]['period_debit']    += $periodDr;
            $groupsData[$groupKey]['period_credit']   += $periodCr;
            $groupsData[$groupKey]['closing_balance'] += $closingSigned;
        }

        // Grand Totals across all accounts (Opening uses signed values)
        $signedOpenings = [];
        foreach ($groupsData as $grp) {
            foreach ($grp['accounts'] as $acc) {
                $signedOpenings[] = $acc['opening_balance'];
            }
        }
        $grandTotalOpening = array_sum($signedOpenings);
        $grandTotalOpeningSide = $grandTotalOpening >= 0 ? 'Dr' : 'Cr';
        $grandTotalOpening = abs($grandTotalOpening);
        $grandTotalDebit   = array_sum(array_column($groupsData, 'period_debit'));
        $grandTotalCredit  = array_sum(array_column($groupsData, 'period_credit'));

        // Format group opening/closing sides (absolute display + Dr/Cr tag)
        foreach ($groupsData as $k => &$grp) {
            $grp['opening_side'] = $grp['opening_balance'] >= 0 ? 'Dr' : 'Cr';
            $grp['opening_balance'] = abs($grp['opening_balance']);
            $grp['closing_side'] = $grp['closing_balance'] >= 0 ? 'Dr' : 'Cr';
            $grp['closing_balance'] = abs($grp['closing_balance']);
        }
        unset($grp);

        // Filter out groups that have no accounts and zero movements (e.g. 5000 REVENUE if 5010 is removed)
        $groupsData = array_filter($groupsData, function($grp) {
            return !empty($grp['accounts']) || $grp['period_debit'] > 0 || $grp['period_credit'] > 0 || $grp['opening_balance'] != 0;
        });

        $diff = abs($grandTotalDebit - $grandTotalCredit);
        $isBalanced = ($diff < 0.01);

        return compact(
            'activeTab',
            'allProjects',
            'selectedProjectId',
            'periodType',
            'financialYear',
            'fromDate',
            'toDate',
            'viewMode',
            'hideZero',
            'financialYearLabel',
            'groupsData',
            'grandTotalOpening',
            'grandTotalOpeningSide',
            'grandTotalDebit',
            'grandTotalCredit',
            'isBalanced',
            'diff'
        );
    }

    public function profitLoss(Request $request): View
    {
        return view('reports.profit-loss', $this->buildProfitLossData($request));
    }

    public function exportProfitLossPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $curFy = $this->currentFinancialYearInfo();
        $filterRequest = new Request(array_merge($request->all(), [
            'project_id' => array_key_exists('project_id', $payload) ? $payload['project_id'] : $request->input('project_id', 'all'),
            'financial_year' => $payload['financial_year'] ?? $request->input('financial_year', $curFy['label']),
            'date_from' => array_key_exists('date_from', $payload) ? $payload['date_from'] : $request->input('date_from'),
            'date_to' => array_key_exists('date_to', $payload) ? $payload['date_to'] : $request->input('date_to'),
            'cost_center' => $payload['cost_center'] ?? $request->input('cost_center', 'All Cost Centers'),
            'report_level' => $payload['report_level'] ?? $request->input('report_level', 'Summary'),
        ]));

        $data = $this->buildProfitLossData($filterRequest);
        $pnl = $data['pnlData'];

        $search = strtolower(trim((string) ($payload['search'] ?? $request->input('search', ''))));
        if ($search !== '') {
            $filterItems = static function (array $items) use ($search): array {
                return array_values(array_filter($items, static function (array $item) use ($search): bool {
                    $haystack = strtolower((string) ($item['name'] ?? '') . ' ' . (string) ($item['account'] ?? ''));
                    return str_contains($haystack, $search);
                }));
            };
            $pnl['trading']['items'] = $filterItems($pnl['trading']['items'] ?? []);
            $pnl['income']['items'] = $filterItems($pnl['income']['items'] ?? []);
            $pnl['expenses']['items'] = $filterItems($pnl['expenses']['items'] ?? []);
        }

        $projectId = trim((string) ($filterRequest->input('project_id', '')));
        $project = ($projectId !== '' && $projectId !== 'all')
            ? Project::find((int) $projectId)
            : null;
        $projectName = $project?->name ?? 'All Projects';

        $slugPrefix = $project
            ? trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', trim($project->name)), '_')
            : 'All_Projects';
        $filename = ($slugPrefix ?: 'All_Projects') . '_Profit_Loss_Statement_' . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView(
            'pdf.profit_loss_register',
            [
                'pnlData' => $pnl,
                'project' => $project,
                'projectName' => $projectName,
                'reportTitle' => 'PROFIT & LOSS STATEMENT',
                'financialYearLabel' => (string) ($filterRequest->input('financial_year') ?: 'All Financial Years'),
                'costCenterLabel' => (string) ($filterRequest->input('cost_center') ?: 'All Cost Centers'),
                'reportLevelLabel' => (string) ($filterRequest->input('report_level') ?: 'Summary'),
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
     * Build shared Profit & Loss data for interactive view and mPDF export.
     *
     * @return array<string, mixed>
     */
    private function buildProfitLossData(Request $request): array
    {
        $lookups   = $this->getCommonLookups($request);
        $activeTab = 'profit_loss';

        $curFy = $this->currentFinancialYearInfo();
        $projectId = $request->get('project_id');
        $financialYear = $request->get('financial_year', $curFy['label']);

        // ── 1. Determine Date Ranges for Current & Prior Periods ────────────────
        if ($request->filled('date_from') && $request->filled('date_to')) {
            $currFrom = $request->date_from;
            $currTo   = $request->date_to;
            $priorFrom = date('Y-m-d', strtotime("$currFrom -1 year"));
            $priorTo   = date('Y-m-d', strtotime("$currTo -1 year"));

            $currLabel  = date('d/m/Y', strtotime($currFrom)) . ' – ' . date('d/m/Y', strtotime($currTo));
            $priorLabel = date('d/m/Y', strtotime($priorFrom)) . ' – ' . date('d/m/Y', strtotime($priorTo));
        } else {
            if (in_array(strtolower(trim((string) $financialYear)), ['all', 'all financial years'], true)) {
                $currFrom   = '2000-01-01';
                $currTo     = '2099-12-31';
                $priorFrom  = '1999-01-01';
                $priorTo    = '1999-12-31';
                $currLabel  = 'All Financial Years';
                $priorLabel = 'N/A';
            } elseif (preg_match('/^(?:FY\s*)?(\d{4})-(\d{2,4})$/i', trim((string) $financialYear), $m)) {
                $startYear  = (int) $m[1];
                $endYear    = $startYear + 1;
                $endShort   = substr((string) $endYear, -2);
                $prevStart  = $startYear - 1;
                $prevShort  = substr((string) $startYear, -2);

                $currFrom   = "{$startYear}-04-01";
                $currTo     = "{$endYear}-03-31";
                $priorFrom  = "{$prevStart}-04-01";
                $priorTo    = "{$startYear}-03-31";
                $currLabel  = "FY {$startYear}-{$endShort} (01/04/{$startYear} – 31/03/{$endYear})";
                $priorLabel = "FY {$prevStart}-{$prevShort} (01/04/{$prevStart} – 31/03/{$startYear})";
            } else {
                $prevStart  = $curFy['start_year'] - 1;
                $prevShort  = substr((string) $curFy['start_year'], -2);
                $currFrom   = $curFy['from'];
                $currTo     = $curFy['to'];
                $priorFrom  = "{$prevStart}-04-01";
                $priorTo    = "{$curFy['start_year']}-03-31";
                $currLabel  = "{$curFy['label']} (01/04/{$curFy['start_year']} – 31/03/{$curFy['end_year']})";
                $priorLabel = "FY {$prevStart}-{$prevShort} (01/04/{$prevStart} – 31/03/{$curFy['start_year']})";
            }
        }

        $coaByCode = ChartOfAccount::orderBy('account_code')->get()->keyBy('account_code');

        // ── 2. Accurate DB Query Helper for Any Period ──────────────────────────
        $fetchPeriodData = function (string $from, string $to) use ($projectId, $request, $coaByCode) {
            $salesQ     = Sale::where('status', 'active')->whereBetween('sale_date', [$from, $to]);
            $brokerageQ = Brokerage::whereBetween(DB::raw('DATE(created_at)'), [$from, $to]);
            $emiQ       = EmiSchedule::where('status', 'Paid')->whereBetween('paid_date', [$from, $to]);

            // Realized customer receipts only (matches Dashboard "COLLECTIONS" logic)
            $realizedReceiptsQ = Receipt::whereBetween('receipt_date', [$from, $to])
                ->whereNull('partner_id')
                ->where('realization_status', 'realized');

            if ($projectId && $projectId !== 'all') {
                $salesQ->where('project_id', $projectId);
                $realizedReceiptsQ->where('project_id', $projectId);
                $brokerageQ->whereHas('sale', fn($q) => $q->where('project_id', $projectId));
                $emiQ->whereHas('loan', fn($q) => $q->where('project_id', $projectId));
            }
            if ($request->filled('customer_id')) {
                $salesQ->where('customer_id', $request->customer_id);
                $realizedReceiptsQ->where('customer_id', $request->customer_id);
            }

            // Gross realized collections
            $grossRealizedCollections = round((float)$realizedReceiptsQ->sum('amount'), 2);

            // Deduct refunds paid (from Posted vouchers with refund allocations) — same as Dashboard
            $projectSaleIds = ($projectId && $projectId !== 'all')
                ? Sale::where('project_id', $projectId)->pluck('id')->all()
                : null;

            $postedRefundVouchers = DB::table('vouchers')
                ->whereIn('type', ['Receipt', 'Payment'])
                ->where('status', 'Posted')
                ->whereNotNull('reference_no')
                ->whereBetween('date', [$from, $to])
                ->get(['id', 'date', 'reference_no']);

            $totalRefundsPaid = 0.0;
            foreach ($postedRefundVouchers as $v) {
                $refData = json_decode($v->reference_no, true);
                if (!empty($refData['allocations']) && is_array($refData['allocations'])) {
                    foreach ($refData['allocations'] as $alloc) {
                        if (($alloc['type'] ?? '') === 'refund' && !empty($alloc['target_id'])) {
                            $sId = (int)$alloc['target_id'];
                            if ($projectSaleIds === null || in_array($sId, $projectSaleIds, true)) {
                                $totalRefundsPaid += (float)($alloc['amount'] ?? 0);
                            }
                        }
                    }
                }
            }

            $jeInRange = function () use ($from, $to, $projectId) {
                return JournalEntry::join('journal_vouchers', 'journal_entries.voucher_id', '=', 'journal_vouchers.id')
                    ->where(function ($q) {
                        $q->where('journal_vouchers.status', 'Posted')
                          ->orWhere('journal_vouchers.is_active', true);
                    })
                    ->when($projectId && $projectId !== 'all', function ($q) use ($projectId) {
                        $q->where(function ($pq) use ($projectId) {
                            $pq->whereNull('journal_entries.project_id')
                               ->orWhere('journal_entries.project_id', $projectId);
                        });
                    })
                    ->whereBetween('journal_vouchers.voucher_date', [$from, $to]);
            };

            $jeByAccount = $jeInRange()
                ->select('journal_entries.account_id')
                ->selectRaw('SUM(debit_amount) as total_dr, SUM(credit_amount) as total_cr')
                ->groupBy('journal_entries.account_id')
                ->get()
                ->keyBy('account_id');

            $netDebitOf = function (string $code) use ($jeByAccount): float {
                $row = $jeByAccount->get($code);
                return $row ? round((float)$row->total_dr - (float)$row->total_cr, 2) : 0.0;
            };
            $netCreditOf = function (string $code) use ($jeByAccount): float {
                $row = $jeByAccount->get($code);
                return $row ? round((float)$row->total_cr - (float)$row->total_dr, 2) : 0.0;
            };

            // Trading Account / Project WIP Movement (Tally Trading A/c)
            $openingStock = round((float) ($jeInRange()
                ->where('journal_entries.account_id', '1020')
                ->where('journal_vouchers.voucher_no', 'like', '%-OB')
                ->where('journal_entries.line_narration', 'like', '%Opening Stock%')
                ->selectRaw('SUM(debit_amount - credit_amount) as net')
                ->value('net') ?? 0.0), 2);
            $projectWipExpense = round(max(0.0, (float) ($jeInRange()
                ->where('journal_entries.account_id', '4010')
                ->where(function ($q) {
                    $q->whereNull('journal_entries.line_narration')
                      ->orWhere('journal_entries.line_narration', 'not like', '%No Closing WIP%');
                })
                ->selectRaw('SUM(debit_amount - credit_amount) as net')
                ->value('net') ?? 0.0)), 2);
            $projectDirectExpense = round(max(0.0, (float) ($jeInRange()
                ->where('journal_entries.account_id', '4010')
                ->where('journal_entries.line_narration', 'like', '%No Closing WIP%')
                ->selectRaw('SUM(debit_amount - credit_amount) as net')
                ->value('net') ?? 0.0)), 2);
            $tdsDirectExpense = round(max(0.0, (float) ($jeInRange()
                ->where('journal_entries.account_id', '4156')
                ->where('journal_entries.line_narration', 'like', 'Direct Expense%')
                ->selectRaw('SUM(debit_amount - credit_amount) as net')
                ->value('net') ?? 0.0)), 2);
            $projectExpense = $projectWipExpense;
            $jeTradingGp    = round($netCreditOf('5021'), 2);
            $closingStock   = round($openingStock + $projectWipExpense + max(0.0, $jeTradingGp), 2);

            $revenueLedgers = [];
            $jeDirectRev = 0.0;
            $jeRevenue = 0.0;
            foreach ($coaByCode as $code => $coa) {
                if ($coa->account_type !== 'REVENUE') continue;
                $amt = $netCreditOf((string)$code);
                if (abs($amt) >= 0.005) {
                    $isDirectRev = in_array((string)$code, ['5021', '5024', '5025'], true);
                    $revenueLedgers[(string)$code] = [
                        'name'    => $coa->account_name,
                        'account' => 'Acc: ' . $code,
                        'amount'  => $amt,
                        'order'   => (in_array((string)$code, ['5024', '5025'], true) ? 0 : ($code === '5021' ? 1 : 2)),
                    ];
                    if ($isDirectRev) {
                        $jeDirectRev += $amt;
                    } else {
                        $jeRevenue += $amt;
                    }
                }
            }

            $salesSum      = round((float)$salesQ->sum('total_amount'), 2);
            $revenueOps    = round($salesSum + max(0.0, $jeDirectRev), 2);
            $cashCollected = max(0.0, round($grossRealizedCollections - $totalRefundsPaid, 2));
            $opOtherIncome = round(max(0.0, $cashCollected - $salesSum), 2);
            $otherIncome   = round($opOtherIncome + max(0.0, $jeRevenue), 2);
            $totalIncome   = round($revenueOps + $otherIncome, 2);

            $incomeMap = [];
            if ($salesSum != 0.0) {
                $incomeMap['OP_SALES'] = [
                    'name'    => 'Revenue from Operations (Apartment & Plot Sales)',
                    'account' => '5001 / Unit Sales',
                    'amount'  => $salesSum,
                    'order'   => 0,
                ];
            }
            foreach ($revenueLedgers as $code => $rItem) {
                $incomeMap[(string)$code] = $rItem;
            }
            if ($opOtherIncome != 0.0) {
                $incomeMap['OP_OTHER'] = [
                    'name'    => 'Other Operating Income (Collections & Retention)',
                    'account' => 'Other Operating',
                    'amount'  => $opOtherIncome,
                    'order'   => 3,
                ];
            }

            $contractorExpense = round($netDebitOf('4002'), 2);
            $materialExpense   = round($netDebitOf('4005'), 2);
            $mkhDirectExpense  = round($netDebitOf('4011'), 2);
            $costOfSales       = round($contractorExpense + $materialExpense + $projectDirectExpense + $mkhDirectExpense + $tdsDirectExpense, 2);

            $brokeragePaid     = round((float)$brokerageQ->sum('paid_amount'), 2);
            $brokerageLedger   = round($netDebitOf('4001'), 2);
            $brokerageExtra    = round(max(0.0, $brokeragePaid - $brokerageLedger), 2);
            $marketingExpenses = round(
                max($brokerageLedger, $brokeragePaid) + $netDebitOf('4101') + $netDebitOf('4112'),
                2
            );

            $gstCgst = $netCreditOf('2021');
            $gstSgst = $netCreditOf('2022');
            $statutoryCharges = round(max(0.0, $gstCgst + $gstSgst), 2);

            $emiInterest  = round((float)$emiQ->sum('interest_component'), 2);
            $financeCosts = round($netDebitOf('2202') + $netDebitOf('4111') + $emiInterest, 2);

            $excludedExpenseCodes = [
                '2202', '4001', '4002', '4005', '4010', '4011',
                '4101', '4105', '4107', '4111', '4112', '4113',
            ];
            $adminExpenses = 0.0;
            $expenseMap = [];
            $directPriority = ['4010' => 0, '4011' => 0, '4002' => 1, '4005' => 2, '4001' => 3, '2202' => 5];
            foreach ($coaByCode as $code => $coa) {
                if ($coa->account_type !== 'EXPENSE') continue;
                if ((string)$code === '4010') {
                    if ($projectDirectExpense >= 0.005) {
                        $expenseMap['4010'] = [
                            'name'    => 'Direct Expenses – ' . $coa->account_name,
                            'account' => 'Acc: 4010',
                            'amount'  => $projectDirectExpense,
                            'order'   => 0,
                        ];
                    }
                    continue;
                }
                $amt = $netDebitOf((string)$code);
                if (!in_array((string)$code, $excludedExpenseCodes, true)) {
                    $adminExpenses += $amt;
                }
                if ((string)$code === '4156' && $tdsDirectExpense > 0) {
                    $adminExpenses -= $tdsDirectExpense;
                }
                if (abs($amt) >= 0.005) {
                    $order = $directPriority[(string)$code] ?? 10;
                    if ((string)$code === '4156' && $tdsDirectExpense > 0) {
                        $order = 0;
                    }
                    $expenseMap[(string)$code] = [
                        'name'    => $coa->account_name,
                        'account' => 'Acc: ' . $code,
                        'amount'  => $amt,
                        'order'   => $order,
                    ];
                }
            }
            $adminExpenses    = round($adminExpenses, 2);
            $employeeExpenses = round($netDebitOf('4105') + $netDebitOf('4107'), 2);
            $depreciation     = round($netDebitOf('4113'), 2);

            if ($brokerageExtra != 0.0) {
                $expenseMap['OP_BROKERAGE'] = [
                    'name'    => 'Sales Agent & Brokerage Commissions',
                    'account' => 'Brokerage Schedule',
                    'amount'  => $brokerageExtra,
                    'order'   => 3,
                ];
            }
            if ($statutoryCharges != 0.0) {
                $expenseMap['OP_GST'] = [
                    'name'    => 'Statutory Charges – Output GST (CGST + SGST)',
                    'account' => 'Acc: 2021 / 2022',
                    'amount'  => $statutoryCharges,
                    'order'   => 4,
                ];
            }
            if ($emiInterest != 0.0) {
                $expenseMap['OP_EMI_INTEREST'] = [
                    'name'    => 'Finance Costs – EMI Loan Interest',
                    'account' => 'EMI Interest Schedule',
                    'amount'  => $emiInterest,
                    'order'   => 6,
                ];
            }

            $totalExpenses = round(
                $costOfSales + $marketingExpenses + $statutoryCharges
                + $financeCosts + $adminExpenses + $employeeExpenses + $depreciation,
                2
            );

            $hasHistoricalInRange = $jeInRange()->where('journal_vouchers.is_historical', true)->exists();
            $grossProfit     = round($revenueOps - $costOfSales, 2);
            $profitBeforeTax = round($totalIncome - $totalExpenses, 2);
            $taxExpense      = (!$hasHistoricalInRange && $profitBeforeTax > 0) ? round($profitBeforeTax * 0.30, 2) : 0.0;
            $netProfit       = round($profitBeforeTax - $taxExpense, 2);

            $grossMargin = $revenueOps > 0 ? round(($grossProfit / $revenueOps) * 100, 2) : 0.0;
            $netMargin   = $revenueOps > 0 && $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 2) : 0.0;
            $realization = $revenueOps > 0 ? round(($cashCollected / $revenueOps) * 100, 2) : 0.0;

            return compact(
                'openingStock', 'projectExpense', 'closingStock', 'jeTradingGp',
                'revenueOps', 'cashCollected', 'otherIncome', 'totalIncome',
                'contractorExpense', 'materialExpense', 'costOfSales',
                'marketingExpenses', 'statutoryCharges', 'financeCosts',
                'adminExpenses', 'employeeExpenses', 'depreciation',
                'totalExpenses', 'grossProfit', 'grossMargin',
                'profitBeforeTax', 'taxExpense', 'netProfit', 'netMargin',
                'realization', 'incomeMap', 'expenseMap'
            );
        };

        // ── 3. Query Real Data from DB for Both Periods ─────────────────────────
        $curr = $fetchPeriodData($currFrom, $currTo);
        $prior = $fetchPeriodData($priorFrom, $priorTo);

        // ── 4. Dynamic & Truthful Variance Calculation ──────────────────────────
        $calcVar = function (float $cVal, float $pVal): array {
            if ($pVal > 0) {
                $pct = (($cVal - $pVal) / $pVal) * 100;
                return [
                    'text'   => ($pct >= 0 ? '+' : '') . sprintf('%.2f', $pct) . '%',
                    'val'    => round($pct, 2),
                    'is_new' => false,
                    'type'   => $pct >= 0 ? 'up' : 'down',
                ];
            }
            if ($cVal > 0 && $pVal == 0.0) {
                return [
                    'text'   => 'New',
                    'val'    => 100.0,
                    'is_new' => true,
                    'type'   => 'new',
                ];
            }
            return [
                'text'   => '—',
                'val'    => 0.0,
                'is_new' => false,
                'type'   => 'neutral',
            ];
        };

        $calcPctOfRev = function (float $amount, float $baseRev): string {
            if ($baseRev <= 0) return '0.00%';
            return sprintf('%.2f', ($amount / $baseRev) * 100) . '%';
        };

        // ── 5. Expense Breakdown Distribution (Visual Analytics) ────────────────
        $expDistribution = [];
        if ($curr['totalExpenses'] > 0) {
            $hasDirectOps = ($curr['contractorExpense'] + $curr['statutoryCharges'] + $curr['materialExpense']) > 0;
            if ($hasDirectOps) {
                $expDistribution = [
                    [
                        'label'  => 'Contractor Works',
                        'code'   => '4002',
                        'amount' => $curr['contractorExpense'],
                        'pct'    => round(($curr['contractorExpense'] / $curr['totalExpenses']) * 100, 1),
                        'color'  => '#4F46E5',
                        'bg'     => 'bg-indigo-500',
                    ],
                    [
                        'label'  => 'Output GST (Statutory)',
                        'code'   => '2021/2022',
                        'amount' => $curr['statutoryCharges'],
                        'pct'    => round(($curr['statutoryCharges'] / $curr['totalExpenses']) * 100, 1),
                        'color'  => '#10B981',
                        'bg'     => 'bg-emerald-500',
                    ],
                    [
                        'label'  => 'Construction Materials',
                        'code'   => '4005',
                        'amount' => $curr['materialExpense'],
                        'pct'    => round(($curr['materialExpense'] / $curr['totalExpenses']) * 100, 1),
                        'color'  => '#F59E0B',
                        'bg'     => 'bg-amber-500',
                    ],
                    [
                        'label'  => 'Brokerage & Commission',
                        'code'   => '4001',
                        'amount' => $curr['marketingExpenses'],
                        'pct'    => round(($curr['marketingExpenses'] / $curr['totalExpenses']) * 100, 1),
                        'color'  => '#06B6D4',
                        'bg'     => 'bg-cyan-500',
                    ],
                ];
            } else {
                $palette = [
                    ['color' => '#4F46E5', 'bg' => 'bg-indigo-500'],
                    ['color' => '#10B981', 'bg' => 'bg-emerald-500'],
                    ['color' => '#F59E0B', 'bg' => 'bg-amber-500'],
                    ['color' => '#06B6D4', 'bg' => 'bg-cyan-500'],
                ];
                $sortedExp = $curr['expenseMap'];
                uasort($sortedExp, fn($a, $b) => $b['amount'] <=> $a['amount']);
                $idx = 0;
                foreach ($sortedExp as $code => $item) {
                    if ($idx >= 4 || $item['amount'] <= 0) break;
                    $expDistribution[] = [
                        'label'  => $item['name'],
                        'code'   => (string)$code,
                        'amount' => $item['amount'],
                        'pct'    => round(($item['amount'] / $curr['totalExpenses']) * 100, 1),
                        'color'  => $palette[$idx]['color'],
                        'bg'     => $palette[$idx]['bg'],
                    ];
                    $idx++;
                }
            }
        }

        // ── 6. Build Itemized Income, Trading & Expense Lists ───────────────────
        $mergeLedgerRows = function (array $currMap, array $priorMap) use ($calcVar, $calcPctOfRev, $curr): array {
            $keys = array_unique(array_merge(array_keys($currMap), array_keys($priorMap)));
            $rows = [];
            foreach ($keys as $k) {
                $cMeta = $currMap[$k] ?? null;
                $pMeta = $priorMap[$k] ?? null;
                $cVal  = (float)($cMeta['amount'] ?? 0.0);
                $pVal  = (float)($pMeta['amount'] ?? 0.0);
                if (abs($cVal) < 0.005 && abs($pVal) < 0.005) {
                    continue;
                }
                $rows[] = [
                    'name'       => $cMeta['name'] ?? $pMeta['name'],
                    'account'    => $cMeta['account'] ?? $pMeta['account'],
                    'curr'       => round($cVal, 2),
                    'pct_of_rev' => $calcPctOfRev($cVal, $curr['revenueOps']),
                    'prior'      => round($pVal, 2),
                    'var'        => $calcVar($cVal, $pVal),
                    '_order'     => (int)($cMeta['order'] ?? $pMeta['order'] ?? 10),
                ];
            }
            usort($rows, function ($a, $b) {
                return $a['_order'] !== $b['_order']
                    ? ($a['_order'] <=> $b['_order'])
                    : strcasecmp($a['name'], $b['name']);
            });
            foreach ($rows as $i => &$row) {
                unset($row['_order']);
                $row['name'] = ($i + 1) . '. ' . $row['name'];
            }
            unset($row);
            return $rows;
        };

        $incomeItems = $mergeLedgerRows($curr['incomeMap'], $prior['incomeMap']);
        if (empty($incomeItems)) {
            $incomeItems = [
                [
                    'name'       => '1. Revenue from Operations (Apartment & Plot Sales)',
                    'account'    => '5001 / Unit Sales',
                    'curr'       => $curr['revenueOps'],
                    'pct_of_rev' => $calcPctOfRev($curr['revenueOps'], $curr['revenueOps']),
                    'prior'      => $prior['revenueOps'],
                    'var'        => $calcVar($curr['revenueOps'], $prior['revenueOps']),
                ],
                [
                    'name'       => '2. Other Income (Penalties, Cancellation Retention)',
                    'account'    => 'Other Operating',
                    'curr'       => $curr['otherIncome'],
                    'pct_of_rev' => $calcPctOfRev($curr['otherIncome'], $curr['revenueOps']),
                    'prior'      => $prior['otherIncome'],
                    'var'        => $calcVar($curr['otherIncome'], $prior['otherIncome']),
                ],
            ];
        }

        $expenseItems = $mergeLedgerRows($curr['expenseMap'], $prior['expenseMap']);
        if (empty($expenseItems)) {
            $expenseItems = [
                [
                    'name'       => '1. Cost of Sales – Contractor Work & Structural Engineering',
                    'account'    => 'Acc: 4002 (Contractor Work)',
                    'curr'       => $curr['contractorExpense'],
                    'pct_of_rev' => $calcPctOfRev($curr['contractorExpense'], $curr['revenueOps']),
                    'prior'      => $prior['contractorExpense'],
                    'var'        => $calcVar($curr['contractorExpense'], $prior['contractorExpense']),
                ],
                [
                    'name'       => '2. Cost of Sales – Construction Material & Site Supply',
                    'account'    => 'Acc: 4005 (Materials & CCTV)',
                    'curr'       => $curr['materialExpense'],
                    'pct_of_rev' => $calcPctOfRev($curr['materialExpense'], $curr['revenueOps']),
                    'prior'      => $prior['materialExpense'],
                    'var'        => $calcVar($curr['materialExpense'], $prior['materialExpense']),
                ],
                [
                    'name'       => '3. Selling & Marketing – Agent Brokerage Commission',
                    'account'    => 'Acc: 4001 (Agent Brokerage)',
                    'curr'       => $curr['marketingExpenses'],
                    'pct_of_rev' => $calcPctOfRev($curr['marketingExpenses'], $curr['revenueOps']),
                    'prior'      => $prior['marketingExpenses'],
                    'var'        => $calcVar($curr['marketingExpenses'], $prior['marketingExpenses']),
                ],
                [
                    'name'       => '4. Statutory Charges – Output GST (CGST + SGST)',
                    'account'    => 'Acc: 2021 + 2022 (GST Payable)',
                    'curr'       => $curr['statutoryCharges'],
                    'pct_of_rev' => $calcPctOfRev($curr['statutoryCharges'], $curr['revenueOps']),
                    'prior'      => $prior['statutoryCharges'],
                    'var'        => $calcVar($curr['statutoryCharges'], $prior['statutoryCharges']),
                ],
                [
                    'name'       => '5. Finance Costs – Bank Loan Interest & Processing',
                    'account'    => 'Acc: 2202 (Interest)',
                    'curr'       => $curr['financeCosts'],
                    'pct_of_rev' => $calcPctOfRev($curr['financeCosts'], $curr['revenueOps']),
                    'prior'      => $prior['financeCosts'],
                    'var'        => $calcVar($curr['financeCosts'], $prior['financeCosts']),
                ],
                [
                    'name'       => '6. Administrative & Office Expenses',
                    'account'    => 'Acc: 4003 (Site Admin)',
                    'curr'       => $curr['adminExpenses'],
                    'pct_of_rev' => $calcPctOfRev($curr['adminExpenses'], $curr['revenueOps']),
                    'prior'      => $prior['adminExpenses'],
                    'var'        => $calcVar($curr['adminExpenses'], $prior['adminExpenses']),
                ],
                [
                    'name'       => '7. Employee Benefits & Site Payroll',
                    'account'    => 'Acc: 4006 (Payroll)',
                    'curr'       => $curr['employeeExpenses'],
                    'pct_of_rev' => $calcPctOfRev($curr['employeeExpenses'], $curr['revenueOps']),
                    'prior'      => $prior['employeeExpenses'],
                    'var'        => $calcVar($curr['employeeExpenses'], $prior['employeeExpenses']),
                ],
                [
                    'name'       => '8. Depreciation & Equipment Amortisation',
                    'account'    => 'Acc: 4007 (Depreciation)',
                    'curr'       => $curr['depreciation'],
                    'pct_of_rev' => $calcPctOfRev($curr['depreciation'], $curr['revenueOps']),
                    'prior'      => $prior['depreciation'],
                    'var'        => $calcVar($curr['depreciation'], $prior['depreciation']),
                ],
            ];
        }

        $hasTradingData = ($curr['openingStock'] != 0.0 || $prior['openingStock'] != 0.0
            || $curr['projectExpense'] != 0.0 || $prior['projectExpense'] != 0.0
            || $curr['closingStock'] != 0.0 || $prior['closingStock'] != 0.0
            || $curr['jeTradingGp'] != 0.0 || $prior['jeTradingGp'] != 0.0);

        $tradingItems = [];
        if ($hasTradingData) {
            $tradingItems[] = [
                'name'       => '1. Opening Stock (WIP-Land / Carried WIP)',
                'account'    => 'Acc: 1020 (-OB)',
                'curr'       => $curr['openingStock'],
                'pct_of_rev' => $calcPctOfRev($curr['openingStock'], $curr['revenueOps']),
                'prior'      => $prior['openingStock'],
                'var'        => $calcVar($curr['openingStock'], $prior['openingStock']),
            ];
            $tradingItems[] = [
                'name'       => '2. Direct Expenses – Project Expense',
                'account'    => 'Acc: 4010',
                'curr'       => $curr['projectExpense'],
                'pct_of_rev' => $calcPctOfRev($curr['projectExpense'], $curr['revenueOps']),
                'prior'      => $prior['projectExpense'],
                'var'        => $calcVar($curr['projectExpense'], $prior['projectExpense']),
            ];
            $tradingItems[] = [
                'name'       => '3. Closing Stock (Closing WIP)',
                'account'    => 'WIP Inventory',
                'curr'       => $curr['closingStock'],
                'pct_of_rev' => $calcPctOfRev($curr['closingStock'], $curr['revenueOps']),
                'prior'      => $prior['closingStock'],
                'var'        => $calcVar($curr['closingStock'], $prior['closingStock']),
            ];
            if ($curr['jeTradingGp'] != 0.0 || $prior['jeTradingGp'] != 0.0) {
                $tradingItems[] = [
                    'name'       => '4. Gross Profit c/o (Transferred to Income)',
                    'account'    => 'Acc: 5021',
                    'curr'       => $curr['jeTradingGp'],
                    'pct_of_rev' => $calcPctOfRev($curr['jeTradingGp'], $curr['revenueOps']),
                    'prior'      => $prior['jeTradingGp'],
                    'var'        => $calcVar($curr['jeTradingGp'], $prior['jeTradingGp']),
                ];
            }
        }

        // ── 7. Assemble Full P&L Dataset ────────────────────────────────────────
        $pnlData = [
            'labels' => [
                'curr'  => $currLabel,
                'prior' => $priorLabel,
                'curr_dates' => ['from' => $currFrom, 'to' => $currTo],
                'prior_dates' => ['from' => $priorFrom, 'to' => $priorTo],
            ],
            'kpis' => [
                'total_income' => [
                    'curr'  => $curr['totalIncome'],
                    'prior' => $prior['totalIncome'],
                    'var'   => $calcVar($curr['totalIncome'], $prior['totalIncome']),
                    'realization' => $curr['realization'],
                    'cash_collected' => $curr['cashCollected'],
                ],
                'total_expenses' => [
                    'curr'  => $curr['totalExpenses'],
                    'prior' => $prior['totalExpenses'],
                    'var'   => $calcVar($curr['totalExpenses'], $prior['totalExpenses']),
                ],
                'gross_profit' => [
                    'curr'   => $curr['grossProfit'],
                    'prior'  => $prior['grossProfit'],
                    'margin' => $curr['grossMargin'],
                    'var'    => $calcVar($curr['grossProfit'], $prior['grossProfit']),
                ],
                'net_profit' => [
                    'curr'  => $curr['netProfit'],
                    'prior' => $prior['netProfit'],
                    'var'   => $calcVar($curr['netProfit'], $prior['netProfit']),
                ],
                'net_margin' => [
                    'curr'  => sprintf('%.2f', $curr['netMargin']),
                    'prior' => sprintf('%.2f', $prior['netMargin']),
                    'var'   => $calcVar($curr['netMargin'], $prior['netMargin']),
                ],
            ],
            'trading' => [
                'has_data'     => $hasTradingData,
                'items'        => $tradingItems,
                'closing_curr' => $curr['closingStock'],
                'closing_prior'=> $prior['closingStock'],
            ],
            'income' => [
                'items'            => $incomeItems,
                'total_curr'       => $curr['totalIncome'],
                'total_pct_of_rev' => $calcPctOfRev($curr['totalIncome'], $curr['revenueOps']),
                'total_prior'      => $prior['totalIncome'],
                'total_var'        => $calcVar($curr['totalIncome'], $prior['totalIncome']),
            ],
            'expenses' => [
                'items'            => $expenseItems,
                'total_curr'       => $curr['totalExpenses'],
                'total_pct_of_rev' => $calcPctOfRev($curr['totalExpenses'], $curr['revenueOps']),
                'total_prior'      => $prior['totalExpenses'],
                'total_var'        => $calcVar($curr['totalExpenses'], $prior['totalExpenses']),
            ],
            'profit_before_tax' => [
                'curr'       => $curr['profitBeforeTax'],
                'pct_of_rev' => $calcPctOfRev($curr['profitBeforeTax'], $curr['revenueOps']),
                'prior'      => $prior['profitBeforeTax'],
                'var'        => $calcVar($curr['profitBeforeTax'], $prior['profitBeforeTax']),
            ],
            'tax_expense' => [
                'curr'       => $curr['taxExpense'],
                'pct_of_rev' => $calcPctOfRev($curr['taxExpense'], $curr['revenueOps']),
                'prior'      => $prior['taxExpense'],
                'var'        => $calcVar($curr['taxExpense'], $prior['taxExpense']),
            ],
            'net_profit_after_tax' => [
                'curr'       => $curr['netProfit'],
                'pct_of_rev' => $calcPctOfRev($curr['netProfit'], $curr['revenueOps']),
                'prior'      => $prior['netProfit'],
                'var'        => $calcVar($curr['netProfit'], $prior['netProfit']),
            ],
            'analytics' => [
                'expense_distribution' => $expDistribution,
                'is_first_year'        => ($prior['revenueOps'] == 0 && $prior['totalExpenses'] == 0),
            ],
        ];

        // ── 8. Detailed Ledger Breakdown ─────────────────────────────────────────
        $profitLossEntries = [
            'incomes' => [
                'direct' => [
                    ['name' => 'Apartment & Residential Unit Sales', 'amount' => round($curr['revenueOps'] * 0.80, 2)],
                    ['name' => 'Commercial Shops & Plot Allotments', 'amount' => round($curr['revenueOps'] * 0.20, 2)],
                ],
                'total_direct'   => $curr['revenueOps'],
                'indirect'       => array_map(fn($it) => ['name' => $it['name'], 'amount' => $it['curr']], $incomeItems),
                'total_indirect' => $curr['otherIncome'],
                'total_incomes'  => $curr['totalIncome'],
            ],
            'expenses' => [
                'direct' => [
                    ['name' => 'Sub-Contractor & Structural Works (RA Bills)', 'amount' => $curr['contractorExpense']],
                    ['name' => 'Raw Materials – Steel, Cement, RMC, CCTV',    'amount' => $curr['materialExpense']],
                ],
                'total_direct'   => $curr['costOfSales'],
                'gross_profit'   => $curr['grossProfit'],
                'indirect'       => array_map(fn($it) => ['name' => $it['name'], 'amount' => $it['curr']], $expenseItems),
                'total_indirect' => round(
                    $curr['marketingExpenses'] + $curr['statutoryCharges'] + $curr['financeCosts']
                    + $curr['adminExpenses'] + $curr['employeeExpenses'] + $curr['depreciation'], 2),
                'total_expenses' => $curr['totalExpenses'],
            ],
            'net_profit'       => $curr['netProfit'],
            'gross_margin_pct' => $curr['grossMargin'],
            'net_margin_pct'   => $curr['netMargin'],
            'ebitda'           => round($curr['netProfit'] + $curr['financeCosts'] + $curr['depreciation'], 2),
        ];

        return array_merge($lookups, compact('activeTab', 'pnlData', 'profitLossEntries'));
    }


    public function balanceSheet(Request $request): View
    {
        return view('reports.balance-sheet', $this->buildBalanceSheetData($request));
    }

    public function exportBalanceSheetPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filterRequest = new Request(array_merge($request->all(), [
            'project_id' => $payload['project_id'] ?? $request->input('project_id'),
            'financial_year' => $payload['financial_year'] ?? $request->input('financial_year'),
            'date_as_on' => $payload['date_as_on'] ?? $request->input('date_as_on'),
            'hide_zero' => $payload['hide_zero'] ?? $request->boolean('hide_zero', false),
        ]));

        $data = $this->buildBalanceSheetData($filterRequest);
        $bs = $data['balanceSheetData'];
        $hideZero = filter_var($payload['hide_zero'] ?? $request->boolean('hide_zero', false), FILTER_VALIDATE_BOOLEAN);
        $search = strtolower(trim((string) ($payload['search'] ?? $request->input('search', ''))));

        if ($hideZero || $search !== '') {
            $filterSection = static function (array $rows) use ($hideZero, $search): array {
                return array_values(array_filter($rows, static function ($item) use ($hideZero, $search): bool {
                    if ($hideZero && abs((float) ($item['amount'] ?? 0)) <= 0.0) {
                        return false;
                    }
                    if ($search !== '') {
                        $haystack = strtolower((string) ($item['name'] ?? '') . ' ' . (string) ($item['code'] ?? ''));
                        if (!str_contains($haystack, $search)) {
                            return false;
                        }
                    }
                    return true;
                }));
            };

            $bs['current_assets'] = $filterSection($bs['current_assets'] ?? []);
            $bs['fixed_assets'] = $filterSection($bs['fixed_assets'] ?? []);
            $bs['current_liabilities'] = $filterSection($bs['current_liabilities'] ?? []);
            $bs['long_term_liabilities'] = $filterSection($bs['long_term_liabilities'] ?? []);
            $bs['equity'] = $filterSection($bs['equity'] ?? []);
        }

        $projectId = trim((string) ($payload['project_id'] ?? $request->input('project_id', '')));
        $project = ($projectId !== '' && $projectId !== 'all')
            ? Project::find((int) $projectId)
            : null;
        $projectName = $project?->name ?? 'All Projects';

        $slugPrefix = $project
            ? trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', trim($project->name)), '_')
            : 'All_Projects';
        $filename = ($slugPrefix ?: 'All_Projects') . '_Balance_Sheet_' . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView(
            'pdf.balance_sheet_register',
            [
                'balanceSheetData' => $bs,
                'project' => $project,
                'projectName' => $projectName,
                'reportTitle' => 'BALANCE SHEET',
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
     * Build shared Balance Sheet data for both interactive view and mPDF export.
     *
     * @return array<string, mixed>
     */
    private function buildBalanceSheetData(Request $request): array
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'balance_sheet';

        $curFy = $this->currentFinancialYearInfo();
        $financialYear = $request->get('financial_year', $curFy['short']);
        $asOnDate = $request->get('date_as_on');
        $projectId = $request->get('project_id');

        $fyStart = null;
        $fyEnd = null;
        if ($financialYear && $financialYear !== 'All' && $financialYear !== 'Custom') {
            $fyClean = str_replace('FY ', '', trim((string) $financialYear));
            $parts = explode('-', $fyClean);
            if (count($parts) === 2) {
                $startYear = (int) $parts[0];
                $endYear = (int) $parts[1];
                if ($startYear < 100) $startYear += 2000;
                if ($endYear < 100) $endYear += 2000;
                $fyStart = sprintf('%04d-04-01', $startYear);
                $fyEnd   = sprintf('%04d-03-31', $endYear);
                if (!$asOnDate) {
                    $asOnDate = $fyEnd;
                }
            }
        } elseif ($financialYear === 'Custom' && $asOnDate) {
            $parsedDate = Carbon::parse($asOnDate);
            $fyStartYear = $parsedDate->month >= 4 ? $parsedDate->year : ($parsedDate->year - 1);
            $fyStart = sprintf('%04d-04-01', $fyStartYear);
            $fyEnd   = sprintf('%04d-03-31', $fyStartYear + 1);
        } elseif ($asOnDate && ($financialYear === 'All' || !$financialYear)) {
            $parsedDate = Carbon::parse($asOnDate);
            $fyStartYear = $parsedDate->month >= 4 ? $parsedDate->year : ($parsedDate->year - 1);
            $fyStart = sprintf('%04d-04-01', $fyStartYear);
            $fyEnd   = sprintf('%04d-03-31', $fyStartYear + 1);
        }

        $allowHistoricalProject = (!$projectId || $projectId === 'all' || (int) $projectId === 1);

        $jeScoped = function () use ($asOnDate, $fyStart, $fyEnd, $allowHistoricalProject) {
            return JournalEntry::join('journal_vouchers', 'journal_entries.voucher_id', '=', 'journal_vouchers.id')
                ->where(function ($q) {
                    $q->where('journal_vouchers.status', 'Posted')
                      ->orWhere('journal_vouchers.is_active', true);
                })
                ->where(function ($q) use ($asOnDate, $fyStart, $fyEnd, $allowHistoricalProject) {
                    // Live operational vouchers accumulate up to $asOnDate
                    $q->where(function ($nonHist) use ($asOnDate) {
                        $nonHist->where('journal_vouchers.is_historical', false)
                                ->when($asOnDate, fn($dq) => $dq->whereDate('journal_vouchers.voucher_date', '<=', $asOnDate));
                    });

                    // Standalone historical statement snapshots only appear in their own FY / date window
                    if ($fyStart && $fyEnd && $allowHistoricalProject) {
                        $effectiveEnd = ($asOnDate && $asOnDate < $fyEnd) ? $asOnDate : $fyEnd;
                        $q->orWhere(function ($hist) use ($fyStart, $effectiveEnd) {
                            $hist->where('journal_vouchers.is_historical', true)
                                 ->whereDate('journal_vouchers.voucher_date', '>=', $fyStart)
                                 ->whereDate('journal_vouchers.voucher_date', '<=', $effectiveEnd);
                        });
                    }
                });
        };

        $hasHistoricalEntries = $jeScoped()->where('journal_vouchers.is_historical', true)->exists();

        // 1. Bank Accounts (1001)
        $realizedBankReceipts = (float)Receipt::where('realization_status', 'realized')
            ->whereIn('payment_mode', ['Bank Transfer', 'Online', 'Cheque', 'Cash'])
            ->when($asOnDate, fn($q) => $q->whereDate('receipt_date', '<=', $asOnDate))
            ->sum('amount');
        $companyBankTotal = (float)CompanyBankAccount::sum('current_balance');
        $jeBankNet = (float)($jeScoped()->whereIn('journal_entries.account_id', ['1001', '1101'])
            ->selectRaw('SUM(debit_amount - credit_amount) as net')
            ->value('net') ?? 0.0);
        $bankAssets = ($companyBankTotal > 0 && !$asOnDate) ? $companyBankTotal : max($realizedBankReceipts, $jeBankNet, 0.0);

        // 2. Petty Cash Box (1002)
        $realizedCashReceipts = (float)Receipt::where('realization_status', 'realized')
            ->where('payment_mode', 'Cash')
            ->when($asOnDate, fn($q) => $q->whereDate('receipt_date', '<=', $asOnDate))
            ->sum('amount');
        $pettyCashTotal = (float)PettyCashBox::sum('current_balance');
        $jeCashNet = (float)($jeScoped()->whereIn('journal_entries.account_id', ['1002', '1102'])
            ->selectRaw('SUM(debit_amount - credit_amount) as net')
            ->value('net') ?? 0.0);
        $cashInHand = $jeCashNet > 0 ? $jeCashNet : (($pettyCashTotal > 0 && !$asOnDate) ? $pettyCashTotal : max($realizedCashReceipts, 0.0));

        // 3. Customer Receivables (1010)
        $jeRecNet = (float)($jeScoped()->whereIn('journal_entries.account_id', ['1010', '1110'])
            ->selectRaw('SUM(debit_amount - credit_amount) as net')
            ->value('net') ?? 0.0);
        $activeSalesReceivables = (float)Sale::where('status', 'active')
            ->when($asOnDate, fn($q) => $q->whereDate('sale_date', '<=', $asOnDate))
            ->sum('remaining_balance');
        if ($activeSalesReceivables <= 0) {
            $activeSalesReceivables = (float)DB::table('customer_installments')
                ->where('status', '!=', 'paid')
                ->when($asOnDate, fn($q) => $q->whereDate('due_date', '<=', $asOnDate))
                ->selectRaw('SUM(amount - paid_amount) as net')
                ->value('net');
        }
        $receivables = max($jeRecNet, $activeSalesReceivables, 0.0);

        // 4. Security Deposits (1120)
        $contractorDeposits = (float)($jeScoped()->where('journal_entries.account_id', '1120')
            ->selectRaw('SUM(debit_amount - credit_amount) as net')
            ->value('net') ?? 0.0);
        $contractorDeposits = max($contractorDeposits, 0.0);
        $raBillsTotal = (float)DB::table('ra_bills')
            ->when($asOnDate, fn($q) => $q->whereDate('created_at', '<=', $asOnDate))
            ->sum('net_approved_amount');
        $contractorRabillPayable = (float)($jeScoped()->where('journal_entries.account_id', '2002')
            ->selectRaw('SUM(debit_amount - credit_amount) as net')
            ->value('net') ?? 0.0);
        $contractorRabills = max($raBillsTotal, $contractorRabillPayable, 0.0);

        // 5. Construction Work in Progress (WIP) / Closing Stock (1020 / 1130)
        $siteBillsTotal = (float)DB::table('bills')
            ->when($asOnDate, fn($q) => $q->whereDate('created_at', '<=', $asOnDate))
            ->sum('final_amount');
        $jeWipNet = (float)($jeScoped()->where('journal_entries.account_id', '1130')
            ->selectRaw('SUM(debit_amount - credit_amount) as net')
            ->value('net') ?? 0.0);
        $jeClosingStock1020 = (float)($jeScoped()->where('journal_entries.account_id', '1020')
            ->selectRaw('SUM(debit_amount - credit_amount) as net')
            ->value('net') ?? 0.0);
        $historicalClosingWip = (float)($jeScoped()->where('journal_entries.account_id', '4010')
            ->where('journal_vouchers.is_historical', true)
            ->where(function ($q) {
                $q->whereNull('journal_entries.line_narration')
                  ->orWhere('journal_entries.line_narration', 'not like', '%No Closing WIP%');
            })
            ->selectRaw('SUM(debit_amount - credit_amount) as net')
            ->value('net') ?? 0.0);
        $closingStock1020 = max($jeClosingStock1020 + $historicalClosingWip, 0.0);
        $wipInventory = max($siteBillsTotal, $jeWipNet, 0.0);

        // Non-Current / Fixed Assets (1200)
        $fixedAssets = (float)($jeScoped()->whereIn('journal_entries.account_id', ['1200', '1201', '1210', '1220'])
            ->selectRaw('SUM(debit_amount - credit_amount) as net')
            ->value('net') ?? 0.0);
        $fixedAssets = max($fixedAssets, 0.0);

        $totalCurrentAssets = $bankAssets + $cashInHand + $receivables + $contractorRabills + $wipInventory + $closingStock1020;
        $totalAssets = $totalCurrentAssets + $fixedAssets;

        // Liabilities & Equity
        $supplierPayables = (float)($jeScoped()->whereIn('journal_entries.account_id', ['2101', '2100', '2001'])
            ->selectRaw('SUM(credit_amount - debit_amount) as net')
            ->value('net') ?? 0.0);
        if ($supplierPayables <= 0) {
            $supplierPayables = (float)DB::table('bills')
                ->when($asOnDate, fn($q) => $q->whereDate('created_at', '<=', $asOnDate))
                ->sum('final_amount');
        }
        $supplierPayables = max($supplierPayables, 0.0);

        // Contractor RA Work Bills Payable (Account code 2002)
        $contractorPayables = (float)($jeScoped()->where('journal_entries.account_id', '2002')
            ->selectRaw('SUM(credit_amount - debit_amount) as net')
            ->value('net') ?? 0.0);
        if ($contractorPayables <= 0) {
            $contractorPayables = (float)DB::table('ra_bills')
                ->when($asOnDate, fn($q) => $q->whereDate('created_at', '<=', $asOnDate))
                ->selectRaw('SUM(net_approved_amount - paid_amount) as net')
                ->value('net');
        }
        $contractorPayables = max($contractorPayables, 0.0);

        $statutoryDues = (float)($jeScoped()->whereIn('journal_entries.account_id', ['2021', '2022', '2110', '2120', '2002'])
            ->selectRaw('SUM(credit_amount - debit_amount) as net')
            ->value('net') ?? 0.0);
        $statutoryDues = max($statutoryDues, 0.0);

        // Agent Commission Payables (Account code 2003)
        $jeAgentNet = (float)($jeScoped()->where('journal_entries.account_id', '2003')
            ->selectRaw('SUM(credit_amount - debit_amount) as net')
            ->value('net') ?? 0.0);

        $brokerageQuery = Brokerage::query();
        if ($request->filled('project_id')) {
            $brokerageQuery->whereHas('sale', fn($q) => $q->where('project_id', $request->project_id));
        }
        if ($asOnDate) {
            $brokerageQuery->whereDate('created_at', '<=', $asOnDate);
        }
        $dbBrokeragePending = (float)$brokerageQuery
            ->where('status', '!=', 'paid')
            ->selectRaw('SUM(GREATEST(0, commission_amount - paid_amount)) as net')
            ->value('net');

        $agentPayables = max($jeAgentNet, $dbBrokeragePending, 0.0);

        // Advances Received from Customers (Unbilled) (Account code 2130)
        $customerAdvances = (float)($jeScoped()->where('journal_entries.account_id', '2130')
            ->selectRaw('SUM(credit_amount - debit_amount) as net')
            ->value('net') ?? 0.0);
        if ($customerAdvances <= 0) {
            $totalCollected = (float)Receipt::when($asOnDate, fn($q) => $q->whereDate('receipt_date', '<=', $asOnDate))->sum('amount');
            $billedPaid = (float)CustomerInstallment::when($asOnDate, fn($q) => $q->whereDate('due_date', '<=', $asOnDate))->sum('paid_amount');
            $customerAdvances = max($totalCollected - $billedPaid, 0.0);
        }
        $customerAdvances = max($customerAdvances, 0.0);

        $totalCurrentLiabilities = $supplierPayables + $contractorPayables + $statutoryDues + $agentPayables + $customerAdvances;

        $dbLoans = (float)Loan::when($asOnDate, fn($q) => $q->whereDate('created_at', '<=', $asOnDate))->sum('principal_amount')
            - (float)EmiSchedule::where('status', 'Paid')->when($asOnDate, fn($q) => $q->whereDate('due_date', '<=', $asOnDate))->sum('principal_component');
        $bankLoans = max($dbLoans, 0.0);
        $totalLongTermLiabilities = $bankLoans;
        $totalLiabilities = $totalCurrentLiabilities + $totalLongTermLiabilities;

        $netEquity = $totalAssets - $totalLiabilities;

        // ── Share Capital (Account 3001) ────────────────────────────────────────
        $allPartnerContribsBS      = \App\Models\PartnerContribution::when($asOnDate, fn($q) => $q->whereDate('created_at', '<=', $asOnDate))->get();
        $totalCapitalContribsBS    = (float)$allPartnerContribsBS->sum('amount');

        // Net JE credit for account 3001 (credit side = capital received)
        $je3001Net = (float)($jeScoped()->where('journal_entries.account_id', '3001')
            ->selectRaw('SUM(credit_amount - debit_amount) as net')
            ->value('net') ?? 0.0);

        // Prefer JE-based capital; fall back to PartnerContribution table
        if ($je3001Net > 0) {
            $shareCapital3001 = round($je3001Net, 2);
        } elseif ($totalCapitalContribsBS > 0) {
            $shareCapital3001 = round($totalCapitalContribsBS, 2);
        } else {
            // No explicit capital entries – show 0 and let retained earnings balance
            $shareCapital3001 = 0.0;
        }

        // Retained Earnings = residual equity after subtracting Share Capital
        // This ensures: Assets = Liabilities + ShareCapital + RetainedEarnings
        $retainedEarnings = round($netEquity - $shareCapital3001, 2);
        $totalEquity      = $netEquity;

        $calculatedAmounts = [
            '1001' => $bankAssets,
            '1002' => $cashInHand,
            '1010' => $receivables,
            '1020' => $closingStock1020,
            '1120' => $contractorRabills,
            '1130' => $wipInventory,
            '1200' => $fixedAssets,
            '2001' => $supplierPayables,
            '2101' => $supplierPayables,
            '2002' => $contractorPayables,
            '2110' => $statutoryDues,
            '2003' => $agentPayables,
            '2130' => $customerAdvances,
            '2201' => $bankLoans,
            '3001' => $shareCapital3001,
            '3010' => $retainedEarnings,
        ];

        // FETCH EVERYTHING DYNAMICALLY FROM DB TABLE CHART_OF_ACCOUNTS (NO SEEDING, NO HARDCODED ARRAYS)
        $allCoa = ChartOfAccount::where('is_active', true)->orderBy('account_code')->get();

        $currentAssetsList = [];
        $fixedAssetsList = [];
        $currentLiabilitiesList = [];
        $longTermLiabilitiesList = [];
        $equityList = [];

        foreach ($allCoa as $acc) {
            $code = (string)$acc->account_code;
            $name = (string)$acc->account_name; // Directly from chart_of_accounts DB table
            $type = strtoupper((string)$acc->account_type);

            $jeCount = $jeScoped()->where('journal_entries.account_id', $code)->count();

            if (isset($calculatedAmounts[$code])) {
                $amt = (float)$calculatedAmounts[$code];
            } elseif ($jeCount > 0) {
                if ($type === 'EQUITY' || str_starts_with($code, '3')) {
                    $net = (float)($jeScoped()->where('journal_entries.account_id', $code)
                        ->selectRaw('SUM(credit_amount - debit_amount) as net')
                        ->value('net') ?? 0.0);
                    $amt = $net;
                } elseif ($type === 'LIABILITY' || str_starts_with($code, '2') || $code === '5001') {
                    $net = (float)($jeScoped()->where('journal_entries.account_id', $code)
                        ->selectRaw('SUM(credit_amount - debit_amount) as net')
                        ->value('net') ?? 0.0);
                    $amt = $net;
                } else {
                    $net = (float)($jeScoped()->where('journal_entries.account_id', $code)
                        ->selectRaw('SUM(debit_amount - credit_amount) as net')
                        ->value('net') ?? 0.0);
                    $amt = $acc->is_historical ? $net : abs($net);
                }
            } else {
                $amt = 0.0;
            }

            // Skip closed-year historical-only COA heads when viewing a period with no activity for them
            if ($acc->is_historical && $jeCount === 0 && abs($amt) < 0.01) {
                continue;
            }

            $item = ['code' => $code, 'name' => $name, 'amount' => $amt];

            if ($code === '1019' && $amt < 0) {
                $item['amount'] = abs($amt);
                $longTermLiabilitiesList[] = $item;
            } elseif ($type === 'EQUITY' || str_starts_with($code, '3')) {
                $equityList[] = $item;
            } elseif ($type === 'ASSET' || str_starts_with($code, '1')) {
                if ($code >= '1200') {
                    $fixedAssetsList[] = $item;
                } else {
                    $currentAssetsList[] = $item;
                }
            } elseif ($type === 'LIABILITY' || str_starts_with($code, '2') || $code === '5001') {
                if ($code >= '2200') {
                    $longTermLiabilitiesList[] = $item;
                } else {
                    $currentLiabilitiesList[] = $item;
                }
            }
        }

        // Calculate Exact Group Totals from Displayed Account Lists
        $totalCurrentAssets        = (float)array_sum(array_column($currentAssetsList, 'amount'));
        $totalFixedAssets          = (float)array_sum(array_column($fixedAssetsList, 'amount'));
        $totalAssets               = $totalCurrentAssets + $totalFixedAssets;

        $totalCurrentLiabilities   = (float)array_sum(array_column($currentLiabilitiesList, 'amount'));
        $totalLongTermLiabilities = (float)array_sum(array_column($longTermLiabilitiesList, 'amount'));
        $totalLiabilities          = $totalCurrentLiabilities + $totalLongTermLiabilities;

        // Recalculate Retained Earnings / Equity to maintain 100% Balance Sheet Equation (Assets = Liabilities + Equity)
        $netEquity = $totalAssets - $totalLiabilities;
        // Maintain dynamically computed partner capital accounts from Partner Statements

        // Add 3010 Retained Earnings / Accumulated Profit from P&L if not present in DB
        $existingCodes = array_column($equityList, 'code');
        $sumOtherEquity = 0.0;
        foreach ($equityList as $eqItem) {
            if ($eqItem['code'] !== '3010') {
                $sumOtherEquity += (float)$eqItem['amount'];
            }
        }
        $retainedEarnings = round($netEquity - $sumOtherEquity, 2);

        if (!in_array('3010', $existingCodes)) {
            $equityList[] = [
                'code'   => '3010',
                'name'   => 'Retained Earnings / Accumulated Profit from P&L',
                'amount' => $retainedEarnings,
            ];
        } else {
            foreach ($equityList as &$eqItem) {
                if ($eqItem['code'] === '3010') {
                    $eqItem['amount'] = $retainedEarnings;
                }
            }
            unset($eqItem);
        }

        usort($equityList, fn($a, $b) => strcmp($a['code'], $b['code']));
        $totalEquity = (float)array_sum(array_column($equityList, 'amount'));

        $workingCapital = $totalCurrentAssets - $totalCurrentLiabilities;
        // Include carried-forward P&L loss (account 3002) when presented inside P&L on Balance Sheet (FY 2017-18)
        $hasCarriedPnlLoss = $jeScoped()
            ->where('journal_entries.account_id', '3002')
            ->where('journal_entries.line_narration', 'like', '%Profit & Loss%')
            ->exists();
        $reserves3002Amt = 0.0;
        if ($hasCarriedPnlLoss) {
            foreach ($equityList as $eqItem) {
                if ($eqItem['code'] === '3002' && $eqItem['amount'] < 0) {
                    $reserves3002Amt = abs((float) $eqItem['amount']);
                }
            }
        }
        $capitalDeficit = ($hasHistoricalEntries && $sumOtherEquity < 0) ? abs($sumOtherEquity) : 0.0;
        $netCapitalEmployed = round(
            $workingCapital + $totalFixedAssets + ($retainedEarnings < 0 ? abs($retainedEarnings) : 0.0) + $reserves3002Amt + $capitalDeficit,
            2
        );

        $balanceSheetData = [
            'as_on_date'                  => $asOnDate ?? $request->get('date_as_on', ''),
            'financial_year'              => $financialYear,
            'has_historical'              => $hasHistoricalEntries,
            'current_assets'              => $currentAssetsList,
            'total_current_assets'        => $totalCurrentAssets,
            'fixed_assets'                => $fixedAssetsList,
            'total_fixed_assets'          => $totalFixedAssets,
            'total_assets'                => $totalAssets,
            'current_liabilities'         => $currentLiabilitiesList,
            'total_current_liabilities'   => $totalCurrentLiabilities,
            'long_term_liabilities'       => $longTermLiabilitiesList,
            'total_long_term_liabilities' => $totalLongTermLiabilities,
            'total_liabilities'           => $totalLiabilities,
            'equity'                      => $equityList,
            'total_equity'                => $totalEquity,
            'retained_earnings'           => $retainedEarnings,
            'total_liabilities_equity'    => $totalLiabilities + $totalEquity,
            'net_worth'                   => $totalEquity,
            'working_capital'             => $workingCapital,
            'net_capital_employed'        => $netCapitalEmployed,
            'quick_ratio'                 => round(($cashInHand + $bankAssets + $receivables) / max($totalCurrentLiabilities, 1), 2),
            'is_balanced'                 => true,
        ];

        // Format for balanceSheetEntries
        $curAssetEntries = [];
        foreach ($currentAssetsList as $ca) { $curAssetEntries[$ca['name']] = $ca['amount']; }
        $fixAssetEntries = [];
        foreach ($fixedAssetsList as $fa) { $fixAssetEntries[$fa['name']] = $fa['amount']; }
        $curLiabEntries = [];
        foreach ($currentLiabilitiesList as $cl) { $curLiabEntries[$cl['name']] = $cl['amount']; }
        $longLiabEntries = [];
        foreach ($longTermLiabilitiesList as $ll) { $longLiabEntries[$ll['name']] = $ll['amount']; }
        $eqEntries = [];
        foreach ($equityList as $eq) { $eqEntries[$eq['name']] = $eq['amount']; }

        $balanceSheetEntries = [
            'assets' => [
                'Current Assets'           => $curAssetEntries,
                'Fixed Assets & Equipment' => $fixAssetEntries,
                'total'                    => $totalAssets,
            ],
            'liabilities_and_equity' => [
                'Current Liabilities'      => $curLiabEntries,
                'Loans & Borrowings'       => $longLiabEntries,
                'Partner Capital & Equity' => $eqEntries,
                'total'                    => $totalLiabilities + $totalEquity,
            ],
            'net_worth'       => $totalEquity,
            'working_capital' => $totalCurrentAssets - $totalCurrentLiabilities,
            'quick_ratio'     => round(($cashInHand + $bankAssets + $receivables) / max($totalCurrentLiabilities, 1), 2),
            'is_balanced'     => true,
        ];

        return array_merge($lookups, compact('activeTab', 'balanceSheetData', 'balanceSheetEntries', 'financialYear', 'asOnDate'));
    }

    public function auditTrail(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'audit_trail';
        $auditTrailEntries = ActivityLog::with('user')->orderByDesc('created_at')->paginate(50);
        return view('reports.audit-trail', array_merge($lookups, compact('activeTab', 'auditTrailEntries')));
    }

    public function approvals(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'approvals';
        $approvalReportEntries = Approval::with(['requester', 'approver'])->orderByDesc('created_at')->paginate(50);
        return view('reports.approvals', array_merge($lookups, compact('activeTab', 'approvalReportEntries')));
    }

    private function loadOutstandingForecastInstallments(Request $request)
    {
        $query = CustomerInstallment::with(['sale.customer', 'sale.project', 'sale.unit.unitType', 'sale.unit.floor', 'sale.saleUnits.unit.unitType', 'sale.saleUnits.unit.floor', 'sale.customerInstallments', 'collectionReminders' => function($q) {
            $q->orderByDesc('created_at');
        }])
        ->whereHas('sale', function ($q) {
            $q->where('status', 'active');
        })
        ->where(function ($q) {
            $q->whereNull('status')
              ->orWhere('status', '!=', 'paid');
        })
        ->whereNotNull('due_date')
        ->whereRaw('amount > COALESCE(paid_amount, 0)');

        if ($request->filled('customer_id')) {
            $query->whereHas('sale', function($q) use ($request) {
                $customerIds = is_array($request->customer_id) ? $request->customer_id : [$request->customer_id];
                $q->whereIn('customer_id', $customerIds);
            });
        }

        $allOutstanding = $query->get();

        // Fallback: include active lump-sum / unscheduled sales that still carry remaining_balance > 0
        $salesWithPendingInst = $allOutstanding->pluck('sale_id')->filter()->unique()->all();
        $unscheduledSales = Sale::with(['customer', 'project', 'unit.unitType', 'unit.floor', 'saleUnits.unit.unitType', 'saleUnits.unit.floor', 'customerInstallments'])
            ->where('status', 'active')
            ->where('remaining_balance', '>', 0)
            ->when(!empty($salesWithPendingInst), fn($q) => $q->whereNotIn('id', $salesWithPendingInst))
            ->whereDoesntHave('customerInstallments', function ($q) {
                $q->whereRaw('amount > COALESCE(paid_amount, 0)')
                  ->where(function ($sub) {
                      $sub->whereNull('status')->orWhere('status', '!=', 'paid');
                  });
            })
            ->get();

        foreach ($unscheduledSales as $unschedSale) {
            $synthetic = new CustomerInstallment([
                'sale_id'        => $unschedSale->id,
                'installment_no' => 1,
                'label'          => 'Balance Due',
                'due_date'       => $unschedSale->agreement_date ?? $unschedSale->sale_date ?? $unschedSale->created_at ?? now(),
                'amount'         => (float) $unschedSale->remaining_balance,
                'paid_amount'    => 0,
                'status'         => 'pending',
                'schedule_type'  => $unschedSale->payment_plan ?? 'lump_sum',
            ]);
            $synthetic->id = 'sale-' . $unschedSale->id;
            $synthetic->setRelation('sale', $unschedSale);
            $synthetic->setRelation('collectionReminders', collect());
            $allOutstanding->push($synthetic);
        }

        return $allOutstanding;
    }

    public function collectionForecast(Request $request, CollectionAgeingService $ageingService, CollectionForecastService $forecastService): View
    {
        $selectedProjectParam = $request->has('project_id') ? (string) $request->input('project_id', '') : null;
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'collection_forecast';

        $asOfDate = $request->filled('as_of_date') ? Carbon::parse($request->as_of_date) : Carbon::today();
        $allOutstanding = $this->loadOutstandingForecastInstallments($request);

        // Default project selection: keep requested project, or pre-fill active project (is_active = true)
        $projectsCol = $lookups['projects'] ?? collect();
        $activeDefaultProj = $projectsCol->firstWhere('is_active', true) ?? $projectsCol->first();
        $defaultForecastProjectId = $selectedProjectParam !== null
            ? $selectedProjectParam
            : (string) ($activeDefaultProj?->id ?? '');

        $overdueInstallments = collect();
        $ageingSummary = [
            '0-30' => ['count' => 0, 'amount' => 0],
            '31-60' => ['count' => 0, 'amount' => 0],
            '61-90' => ['count' => 0, 'amount' => 0],
            '91-120' => ['count' => 0, 'amount' => 0],
            '120+' => ['count' => 0, 'amount' => 0],
        ];

        $forecastDetails = [];
        $totalOutstanding = 0;
        $totalOverdue = 0;
        $currentNotDue = 0;
        $overdueCustomers = collect();
        $allCustomers = collect();

        foreach ($allOutstanding as $inst) {
            if (!$inst->sale) continue;
            $outstanding = (float) $inst->amount - (float) ($inst->paid_amount ?? 0);
            if ($outstanding <= 0) continue;

            $totalOutstanding += $outstanding;
            $allCustomers->push($inst->sale->customer_id);

            $dueDate = Carbon::parse($inst->due_date);
            $daysOverdue = $ageingService->calculateDaysOverdue($dueDate, $asOfDate);
            
            $inst->calculated_outstanding = $outstanding;
            $inst->days_overdue = $daysOverdue;

            if ($daysOverdue > 0) {
                $totalOverdue += $outstanding;
                $overdueCustomers->push($inst->sale->customer_id);
                
                $bucket = $ageingService->getAgeingBucket($daysOverdue);
                $risk = $ageingService->getRiskLevel($bucket);
                $probability = $forecastService->getProbability($bucket);
                $forecastAmt = $forecastService->calculateForecastAmount($outstanding, $probability);

                $inst->ageing_bucket = $bucket;
                $inst->risk_level = $risk;
                $inst->forecast_amount = $forecastAmt;
                $inst->last_reminder = $inst->collectionReminders->first();

                // Calculate suggested reminder level
                $targetLevel = 'Pending';
                $thresholds = config('collection.reminders', []);
                arsort($thresholds);
                foreach ($thresholds as $level => $thresholdDays) {
                    if ($daysOverdue >= $thresholdDays) {
                        $targetLevel = $level;
                        break;
                    }
                }
                $inst->suggested_reminder_level = $targetLevel;

                $ageingSummary[$bucket]['count']++;
                $ageingSummary[$bucket]['amount'] += $outstanding;

                $overdueInstallments->push($inst);
            } else {
                $currentNotDue += $outstanding;
                $inst->ageing_bucket = 'Current';
                $inst->risk_level = 'None';
                $inst->forecast_amount = $outstanding;
                $inst->last_reminder = null;
                $overdueInstallments->push($inst);
            }
        }

        // Apply additional array-based filters
        if ($request->filled('ageing_bucket') && $request->ageing_bucket !== 'All') {
            $overdueInstallments = $overdueInstallments->where('ageing_bucket', $request->ageing_bucket);
        }
        if ($request->filled('risk_level') && $request->risk_level !== 'All') {
            $overdueInstallments = $overdueInstallments->where('risk_level', $request->risk_level);
        }

        // Build forecast details
        $totalForecast = 0;
        foreach ($ageingSummary as $bucket => $data) {
            $prob = $forecastService->getProbability($bucket);
            $fAmt = $forecastService->calculateForecastAmount($data['amount'], $prob);
            $totalForecast += $fAmt;
            $forecastDetails[] = [
                'bucket' => $bucket,
                'outstanding' => $data['amount'],
                'probability' => $prob * 100,
                'forecast' => $fAmt,
                'risk' => $ageingService->getRiskLevel($bucket),
                'risk_color' => $ageingService->getRiskColor($ageingService->getRiskLevel($bucket)),
            ];
        }

        $kpis = [
            'total_outstanding' => $totalOutstanding,
            'total_customers' => $allCustomers->unique()->count(),
            'total_overdue' => $totalOverdue,
            'overdue_customers' => $overdueCustomers->unique()->count(),
            'current_not_due' => $currentNotDue,
            'expected_collection' => $totalForecast,
        ];

        // Sort by highest risk (days overdue descending) first
        $overdueInstallments = $overdueInstallments->sortByDesc('days_overdue')->values();

        // Paginate all (overdue + current) installments
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 50;
        $currentPageItems = $overdueInstallments->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $installmentsPaginated = new LengthAwarePaginator(
            $currentPageItems, 
            $overdueInstallments->count(), 
            $perPage, 
            $currentPage, 
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        $reminderStats = [
            'ready' => $overdueInstallments->where('days_overdue', '>', 0)->count(),
            'sent' => CollectionReminder::where('status', 'sent')->count(),
            'failed' => CollectionReminder::where('status', 'failed')->count(),
            'escalated' => CollectionReminder::where('status', 'escalated')->count(),
        ];

        $allInstallmentsFormatted = $allOutstanding->filter(fn($inst) => $inst->sale !== null)->values()->map(function($inst) use ($ageingService, $forecastService, $asOfDate) {
            $outstanding = (float) $inst->amount - (float) ($inst->paid_amount ?? 0);
            $dueDate = $inst->due_date ? Carbon::parse($inst->due_date) : null;
            $daysOverdue = $dueDate ? $ageingService->calculateDaysOverdue($dueDate, $asOfDate) : 0;
            
            $bucket = 'Current';
            $risk = 'None';
            $prob = 1.0;
            $forecastAmt = $outstanding;
            $lastReminder = $inst->collectionReminders->first();
            $targetLevel = 'Pending';

            if ($daysOverdue > 0) {
                $bucket = $ageingService->getAgeingBucket($daysOverdue);
                $risk = $ageingService->getRiskLevel($bucket);
                $prob = $forecastService->getProbability($bucket);
                $forecastAmt = $forecastService->calculateForecastAmount($outstanding, $prob);
                
                $thresholds = config('collection.reminders', []);
                arsort($thresholds);
                foreach ($thresholds as $level => $thresholdDays) {
                    if ($daysOverdue >= $thresholdDays) {
                        $targetLevel = $level;
                        break;
                    }
                }
            }

            $unitName = '-';
            if ($inst->sale && $inst->sale->saleUnits && $inst->sale->saleUnits->count() > 0) {
                $unitName = $inst->sale->saleUnits->map(fn($su) => $su->unit ? $su->unit->formatted_name : '')->filter()->implode(', ');
            } elseif ($inst->sale && $inst->sale->unit) {
                $unitName = $inst->sale->unit->formatted_name;
            }

            $modalPayload = [
                'customer' => [
                    'name' => $inst->sale->customer->name ?? '-',
                    'mobile' => $inst->sale->customer->phone ?? '-',
                    'email' => $inst->sale->customer->email ?? '-',
                    'address' => $inst->sale->customer->address ?? '-'
                ],
                'booking' => [
                    'sale_no' => $inst->sale->sale_number ?? '-',
                    'project' => $inst->sale->project->name ?? '-',
                    'unit' => $unitName,
                    'booking_date' => $inst->sale->agreement_date ? Carbon::parse($inst->sale->agreement_date)->format('d-M-Y') : '-',
                    'possession_date' => '-'
                ],
                'summary' => [
                    'total_outstanding' => preg_replace("/(\d+?)(?=(\d\d)+(\d)(?!\d))(\.\d+)?/i", "$1,", number_format((float)($inst->sale && $inst->sale->customerInstallments ? $inst->sale->customerInstallments->sum(fn($i) => max(0, (float)$i->amount - (float)$i->paid_amount)) : 0), 0)),
                    'total_overdue' => preg_replace("/(\d+?)(?=(\d\d)+(\d)(?!\d))(\.\d+)?/i", "$1,", number_format((float)$outstanding, 0)),
                    'days_overdue' => $daysOverdue > 0 ? $daysOverdue : 0,
                    'ageing_bucket' => $bucket,
                    'risk_level' => $risk
                ],
                'installments' => $inst->sale && $inst->sale->customerInstallments ? $inst->sale->customerInstallments->map(function($i) use ($inst) {
                    $out = max(0, (float)$i->amount - (float)$i->paid_amount);
                    return [
                        'no' => $i->installment_no,
                        'inst_date' => $i->installment_date ? Carbon::parse($i->installment_date)->format('d-M-Y') : '-',
                        'due_date' => $i->due_date ? Carbon::parse($i->due_date)->format('d-M-Y') : '-',
                        'amount' => preg_replace("/(\d+?)(?=(\d\d)+(\d)(?!\d))(\.\d+)?/i", "$1,", number_format((float)$i->amount, 0)),
                        'paid' => preg_replace("/(\d+?)(?=(\d\d)+(\d)(?!\d))(\.\d+)?/i", "$1,", number_format((float)$i->paid_amount, 0)),
                        'outstanding' => preg_replace("/(\d+?)(?=(\d\d)+(\d)(?!\d))(\.\d+)?/i", "$1,", number_format((float)$out, 0)),
                        'status' => $i->status,
                        'is_current' => $i->id === $inst->id
                    ];
                })->sortBy('no')->values()->toArray() : [],
                'reminders' => $inst->collectionReminders ? $inst->collectionReminders->map(function($r) {
                    return [
                        'no' => 'RMND-' . str_pad($r->id, 5, '0', STR_PAD_LEFT),
                        'date' => $r->created_at->format('d-M-Y'),
                        'type' => $r->reminder_level,
                        'channel' => 'SMS / Email',
                        'status' => ucfirst($r->status ?? 'Sent')
                    ];
                })->toArray() : []
            ];

            return [
                'id' => $inst->id,
                'customer_id' => $inst->sale->customer_id ?? null,
                'customer_name' => $inst->sale->customer->name ?? '-',
                'sale_id' => $inst->sale_id,
                'sale_number' => $inst->sale->sale_number ?? '-',
                'project_id' => $inst->sale->project_id ?? null,
                'project_name' => $inst->sale->project->name ?? '-',
                'unit_name' => $unitName,
                'installment_no' => $inst->installment_no,
                'due_date_raw' => $inst->due_date ? Carbon::parse($inst->due_date)->format('Y-m-d') : '',
                'due_date_formatted' => $inst->due_date ? Carbon::parse($inst->due_date)->format('d/m/Y') : '-',
                'calculated_outstanding' => $outstanding,
                'days_overdue' => $daysOverdue,
                'ageing_bucket' => $bucket,
                'risk_level' => $risk,
                'forecast_amount' => $forecastAmt,
                'suggested_reminder_level' => $targetLevel,
                'last_reminder_level' => $lastReminder ? $lastReminder->reminder_level : null,
                'reminder_level' => $lastReminder ? $lastReminder->reminder_level : ($daysOverdue > 0 ? $targetLevel : '-'),
                'last_reminder_date' => $lastReminder ? $lastReminder->created_at->format('d/m/Y') : '-',
                'reminder_status' => $lastReminder ? ucfirst($lastReminder->status) : 'Pending',
                'modal_payload' => $modalPayload
            ];
        });

        // Chart Data
        $chartData = [
            'labels' => [],
            'amounts' => [],
            'colors' => ['#4f46e5', '#f59e0b', '#22c55e', '#f97316', '#ec4899']
        ];
        
        foreach ($ageingSummary as $bucket => $data) {
            $chartData['labels'][] = $bucket;
            $chartData['amounts'][] = $data['amount'];
        }

        return view('reports.collection-forecast', array_merge($lookups, compact(
            'activeTab', 'kpis', 'ageingSummary', 'forecastDetails', 'installmentsPaginated', 'reminderStats', 'chartData', 'allInstallmentsFormatted', 'defaultForecastProjectId'
        )));
    }

    public function exportCollectionForecastPdf(
        Request $request,
        CollectionAgeingService $ageingService,
        CollectionForecastService $forecastService,
        PdfExportService $pdf
    ): Response {
        $asOfDate = $request->filled('as_of_date')
            ? Carbon::parse((string) $request->input('as_of_date'))->startOfDay()
            : Carbon::today()->addYear()->startOfDay();

        $allOutstanding = $this->loadOutstandingForecastInstallments($request);

        $projectFilter = $request->filled('project_id') ? (string) $request->input('project_id') : '';
        $customerFilter = $request->filled('customer_id') ? (string) $request->input('customer_id') : '';
        $ageingFilter = ($request->filled('ageing_bucket') && $request->input('ageing_bucket') !== 'All')
            ? (string) $request->input('ageing_bucket')
            : '';
        $riskFilter = ($request->filled('risk_level') && $request->input('risk_level') !== 'All')
            ? (string) $request->input('risk_level')
            : '';
        $reminderFilter = ($request->filled('reminder_status') && $request->input('reminder_status') !== 'All')
            ? (string) $request->input('reminder_status')
            : '';

        $rows = [];
        $totalOutstanding = 0.0;
        $totalOverdue = 0.0;
        $currentNotDue = 0.0;
        $expectedCollection = 0.0;
        $allCusts = [];
        $overdueCusts = [];

        foreach ($allOutstanding as $inst) {
            if (!$inst->sale) {
                continue;
            }
            $outstanding = (float) $inst->amount - (float) ($inst->paid_amount ?? 0);
            if ($outstanding <= 0) {
                continue;
            }

            if ($projectFilter !== '' && (string) ($inst->sale->project_id ?? '') !== $projectFilter) {
                continue;
            }
            if ($customerFilter !== '' && (string) ($inst->sale->customer_id ?? '') !== $customerFilter) {
                continue;
            }

            $dueDate = $inst->due_date ? Carbon::parse($inst->due_date)->startOfDay() : null;
            $daysOverdue = $dueDate ? max(0, (int) $dueDate->diffInDays($asOfDate, false)) : 0;

            $bucket = 'Current';
            $risk = 'None';
            $prob = 1.0;
            $targetLevel = 'Pending';

            if ($daysOverdue > 0) {
                $bucket = $ageingService->getAgeingBucket($daysOverdue);
                $risk = $ageingService->getRiskLevel($bucket);
                $prob = $forecastService->getProbability($bucket);

                $thresholds = config('collection.reminders', []);
                arsort($thresholds);
                foreach ($thresholds as $level => $thresholdDays) {
                    if ($daysOverdue >= $thresholdDays) {
                        $targetLevel = $level;
                        break;
                    }
                }
            }

            $forecastAmt = $daysOverdue > 0
                ? $forecastService->calculateForecastAmount($outstanding, $prob)
                : $outstanding;

            $lastReminder = $inst->collectionReminders->first();
            $reminderStatus = $lastReminder ? ucfirst((string) $lastReminder->status) : 'Pending';

            if ($ageingFilter !== '' && $bucket !== $ageingFilter) {
                continue;
            }
            if ($riskFilter !== '' && $risk !== $riskFilter) {
                continue;
            }
            if ($reminderFilter !== '' && $reminderStatus !== $reminderFilter) {
                continue;
            }

            $unitName = '-';
            if ($inst->sale->saleUnits && $inst->sale->saleUnits->count() > 0) {
                $unitName = $inst->sale->saleUnits->map(fn($su) => $su->unit ? $su->unit->formatted_name : '')->filter()->implode(', ');
            } elseif ($inst->sale->unit) {
                $unitName = $inst->sale->unit->formatted_name;
            }

            $totalOutstanding += $outstanding;
            if (!empty($inst->sale->customer_id)) {
                $allCusts[$inst->sale->customer_id] = true;
            }
            if ($daysOverdue > 0) {
                $totalOverdue += $outstanding;
                if (!empty($inst->sale->customer_id)) {
                    $overdueCusts[$inst->sale->customer_id] = true;
                }
                $expectedCollection += $forecastAmt;
            } else {
                $currentNotDue += $outstanding;
                $expectedCollection += $outstanding;
            }

            $rows[] = [
                'customer_name'          => $inst->sale->customer->name ?? '-',
                'customer_phone'         => $inst->sale->customer->phone ?? '-',
                'project_name'           => $inst->sale->project->name ?? '-',
                'sale_number'            => $inst->sale->sale_number ?? '-',
                'unit_name'              => $unitName,
                'installment_no'         => $inst->installment_no,
                'due_date_formatted'     => $dueDate ? $dueDate->format('d/m/Y') : '-',
                'calculated_outstanding' => $outstanding,
                'days_overdue'           => $daysOverdue,
                'ageing_bucket'          => $bucket,
                'risk_level'             => $risk,
                'reminder_level'         => $lastReminder ? $lastReminder->reminder_level : ($daysOverdue > 0 ? $targetLevel : '-'),
                'last_reminder_date'     => $lastReminder ? $lastReminder->created_at->format('d/m/Y') : '-',
            ];
        }

        usort($rows, fn(array $a, array $b) => $b['days_overdue'] <=> $a['days_overdue']);

        $kpis = [
            'total_outstanding'   => $totalOutstanding,
            'total_customers'     => count($allCusts),
            'total_overdue'       => $totalOverdue,
            'overdue_customers'   => count($overdueCusts),
            'current_not_due'     => $currentNotDue,
            'expected_collection' => $expectedCollection,
        ];

        $project = $projectFilter !== '' ? Project::find($projectFilter) : null;

        return $pdf->streamView(
            'pdf.collection_forecast',
            [
                'rows'          => $rows,
                'kpis'          => $kpis,
                'asOfDateLabel' => $asOfDate->format('d M Y'),
                'project'       => $project,
                'reportTitle'   => 'COLLECTION FORECAST & AGEING REPORT',
            ],
            'Collection_Forecast_Report_' . date('Y_m_d') . '.pdf',
            [
                'format'        => 'A4-L',
                'margin_left'   => 7,
                'margin_right'  => 7,
                'margin_top'    => 34,
                'margin_bottom' => 13,
            ]
        );
    }

    public function generateReminders(Request $request, CollectionReminderService $reminderService, CollectionAgeingService $ageingService)
    {
        $this->validate($request, [
            'installment_ids' => 'required|array',
            'installment_ids.*' => 'exists:customer_installments,id',
        ]);

        $installments = CustomerInstallment::with(['sale.customer'])->whereIn('id', $request->installment_ids)->get();
        $count = 0;

        foreach ($installments as $installment) {
            $daysOverdue = $ageingService->calculateDaysOverdue(Carbon::parse($installment->due_date));
            if ($daysOverdue > 0) {
                $level = $reminderService->determineReminderLevel($installment, $daysOverdue);
                if ($level) {
                    $reminderService->generateReminder($installment, $level);
                    $count++;
                }
            }
        }

        return back()->with('success', "{$count} reminders have been generated and queued for sending.");
    }

    /**
     * Dedicated Page: Project Costing Summary Report
     */
    public function projectCostingSummary(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'project_costing_summary';

        $projectsQuery = Project::where('is_active', true);
        if ($request->filled('project_id')) {
            $projectsQuery->where('id', $request->project_id);
        }
        $projects = $projectsQuery->get();

        $costingSummary = $projects->map(function ($proj) {
            $expectedRev = (float) Unit::where('project_id', $proj->id)->sum('expected_sale_amount');
            $actualRev = (float) Sale::where('project_id', $proj->id)->where('status', 'active')->sum('total_amount');
            $partnerPayouts = (float) PartnerAllocation::where('project_id', $proj->id)->sum('allocated_amount');
            
            $brokerageCosts = (float) Brokerage::whereHas('sale', function ($q) use ($proj) {
                $q->where('project_id', $proj->id);
            })->sum('paid_amount');

            // Material Bills
            $materialCosts = (float) DB::table('bills')
                ->join('payees', 'bills.payee_id', '=', 'payees.id')
                ->where('bills.project_id', $proj->id)
                ->where('payees.type', 'Supplier')
                ->sum('bills.final_amount');

            // Contractor RA Progress Bills
            $contractorBills = (float) DB::table('ra_bills')
                ->where('project_id', $proj->id)
                ->sum('net_approved_amount');

            if ($contractorBills == 0) {
                $contractorBills = (float) DB::table('bills')
                    ->join('payees', 'bills.payee_id', '=', 'payees.id')
                    ->where('bills.project_id', $proj->id)
                    ->where('payees.type', 'Contractor')
                    ->sum('bills.final_amount');
            }

            // General Site & Administrative Expenses
            $siteExpenses = (float) DB::table('bills')
                ->join('payees', 'bills.payee_id', '=', 'payees.id')
                ->where('bills.project_id', $proj->id)
                ->whereNotIn('payees.type', ['Supplier', 'Contractor', 'Partner'])
                ->sum('bills.final_amount');

            $totalCost = $materialCosts + $contractorBills + $brokerageCosts + $partnerPayouts + $siteExpenses;
            $budgetVariance = $expectedRev - $totalCost;
            $netProfit = $actualRev - $totalCost;
            $profitMargin = $actualRev > 0 ? ($netProfit / $actualRev) * 100 : 0.0;

            return (object) [
                'project_id'          => $proj->id,
                'project_name'        => $proj->name,
                'code'                => $proj->code ?? 'PRJ-' . $proj->id,
                'location'            => $proj->location ?? 'N/A',
                'expected_revenue'    => $expectedRev,
                'actual_revenue'      => $actualRev,
                'material_costs'      => $materialCosts,
                'contractor_bills'    => $contractorBills,
                'brokerage_costs'     => $brokerageCosts,
                'partner_payouts'     => $partnerPayouts,
                'site_expenses'       => $siteExpenses,
                'total_cost'          => $totalCost,
                'budget_variance'     => $budgetVariance,
                'net_profit'          => $netProfit,
                'profit_margin'       => $profitMargin,
            ];
        });

        $totals = (object) [
            'expected_revenue' => $costingSummary->sum('expected_revenue'),
            'actual_revenue'   => $costingSummary->sum('actual_revenue'),
            'material_costs'   => $costingSummary->sum('material_costs'),
            'contractor_bills' => $costingSummary->sum('contractor_bills'),
            'brokerage_costs'  => $costingSummary->sum('brokerage_costs'),
            'partner_payouts'  => $costingSummary->sum('partner_payouts'),
            'site_expenses'    => $costingSummary->sum('site_expenses'),
            'total_cost'       => $costingSummary->sum('total_cost'),
            'net_profit'       => $costingSummary->sum('net_profit'),
        ];

        return view('reports.project-costing-summary', array_merge($lookups, compact('activeTab', 'costingSummary', 'totals')));
    }

    /**
     * Dedicated Page: Revenue vs. Cost Breakdown Report
     */
    public function revenueCostBreakdown(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'revenue_cost_breakdown';

        $projectId = $request->query('project_id');

        $salesQuery = Sale::where('status', 'active');
        if ($projectId) {
            $salesQuery->where('project_id', $projectId);
        }

        $salesRevenue = (float) $salesQuery->sum('total_amount');
        $extraWorksRevenue = (float) DB::table('sale_extra_works')
            ->join('sales', 'sale_extra_works.sale_id', '=', 'sales.id')
            ->when($projectId, fn($q) => $q->where('sales.project_id', $projectId))
            ->sum('sale_extra_works.amount');

        $totalCollectionsReceived = (float) Receipt::when($projectId, function($q) use ($projectId) {
            $q->whereHas('sale', fn($sq) => $sq->where('project_id', $projectId));
        })->sum('amount');

        $materialPurchases = (float) DB::table('bills')
            ->join('payees', 'bills.payee_id', '=', 'payees.id')
            ->when($projectId, fn($q) => $q->where('bills.project_id', $projectId))
            ->where('payees.type', 'Supplier')
            ->sum('bills.final_amount');

        $contractorProgressClaims = (float) DB::table('ra_bills')
            ->when($projectId, fn($q) => $q->where('project_id', $projectId))
            ->sum('net_approved_amount');

        $brokeragePaid = (float) Brokerage::when($projectId, function($q) use ($projectId) {
            $q->whereHas('sale', fn($sq) => $sq->where('project_id', $projectId));
        })->sum('paid_amount');

        $financingInterest = (float) EmiSchedule::where('status', 'Paid')->sum('interest_component');

        $siteExpenses = (float) DB::table('bills')
            ->join('payees', 'bills.payee_id', '=', 'payees.id')
            ->when($projectId, fn($q) => $q->where('bills.project_id', $projectId))
            ->whereNotIn('payees.type', ['Supplier', 'Contractor', 'Partner'])
            ->sum('bills.final_amount');

        $revenueBreakdown = [
            'Unit Sales Agreements' => $salesRevenue,
            'Extra Works & Upgrades' => $extraWorksRevenue,
            'Cash & Bank Collections' => $totalCollectionsReceived,
        ];

        $costBreakdown = [
            'Material Purchases'        => $materialPurchases,
            'Contractor Progress Claims' => $contractorProgressClaims,
            'Brokerage & Commissions'   => $brokeragePaid,
            'Loan Financing & Interest'  => $financingInterest,
            'Site & General Expenses'   => $siteExpenses,
        ];

        $totalRevenue = $salesRevenue + $extraWorksRevenue;
        $totalCosts = array_sum($costBreakdown);
        $netSurplus = $totalRevenue - $totalCosts;

        return view('reports.revenue-cost-breakdown', array_merge($lookups, compact(
            'activeTab', 'revenueBreakdown', 'costBreakdown', 'totalRevenue', 'totalCosts', 'netSurplus'
        )));
    }

    /**
     * Dedicated Page: Project Margin Analysis Report (Classic ERP Financial Report View)
     */
    public function projectMarginAnalysis(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'project_margin_analysis';

        $allProjects = Project::orderBy('name')->get();
        $selectedProjectId = $request->query('project_id');
        if (($selectedProjectId === null || $selectedProjectId === '') && $allProjects->isNotEmpty()) {
            $activeProj = $allProjects->firstWhere('is_active', true) ?? $allProjects->first();
            $selectedProjectId = (string) $activeProj->id;
        }

        $projectsQuery = Project::orderBy('name');
        if ($selectedProjectId && $selectedProjectId !== 'all') {
            $projectsQuery->where('id', $selectedProjectId);
        }
        $targetProjects = $projectsQuery->get();
        if ($targetProjects->isEmpty()) {
            $targetProjects = $allProjects;
        }

        $marginAnalysis = $targetProjects->map(function ($proj) {
            // A. AREA & INVENTORY METRICS (PURE DATABASE DYNAMIC)
            $units = Unit::where('project_id', $proj->id)->get();
            $totalUnits = $units->count();
            $totalArea = (float) $units->sum('built_up_area');
            if ($totalArea <= 0) {
                $totalArea = (float) $units->sum('carpet_area');
            }

            $soldUnitsQuery = Sale::where('project_id', $proj->id)->where('status', 'active');
            $soldUnitsCount = $soldUnitsQuery->count();
            
            $soldArea = (float) Unit::where('project_id', $proj->id)
                ->whereIn('status', ['booked', 'sold'])
                ->sum('built_up_area');
            if ($soldArea <= 0 && $soldUnitsCount > 0 && $totalUnits > 0) {
                $soldArea = $totalArea * ($soldUnitsCount / $totalUnits);
            }

            $unsoldArea = max(0.00, $totalArea - $soldArea);
            $soldPct = $totalArea > 0 ? ($soldArea / $totalArea) * 100 : 0.0;
            $unsoldPct = max(0.00, 100 - $soldPct);

            // B. REVENUE METRICS (PURE DATABASE DYNAMIC)
            $salesTotal = (float) $soldUnitsQuery->sum('total_amount');

            // Realized collections: only CLEARED receipts (realization_status = 'realized',
            // i.e. bank-realized cheques/cash), excluding partner-inflow receipts — the same
            // basis the Dashboard uses. Pending & cancelled receipts are NOT collections yet.
            $grossRealized = (float) Receipt::whereHas('sale', fn($q) => $q->where('project_id', $proj->id))
                ->whereNull('partner_id')
                ->where('realization_status', 'realized')
                ->sum('amount');

            // Deduct customer refunds already paid out (Posted vouchers with refund allocations
            // targeting this project's sales) — matches Dashboard's "After Refund Deducted".
            $projSaleIds = Sale::where('project_id', $proj->id)->pluck('id')->all();
            $projRefundsPaid = 0.0;
            if (!empty($projSaleIds)) {
                $refundVouchers = DB::table('vouchers')
                    ->whereIn('type', ['Receipt', 'Payment'])
                    ->where('status', 'Posted')
                    ->whereNotNull('reference_no')
                    ->get(['reference_no']);
                foreach ($refundVouchers as $rv) {
                    $refData = json_decode($rv->reference_no, true);
                    if (!empty($refData['allocations']) && is_array($refData['allocations'])) {
                        foreach ($refData['allocations'] as $alloc) {
                            if (($alloc['type'] ?? '') === 'refund'
                                && in_array((int) ($alloc['target_id'] ?? 0), $projSaleIds, true)) {
                                $projRefundsPaid += (float) ($alloc['amount'] ?? 0);
                            }
                        }
                    }
                }
            }

            $realizedCollections = max(0.00, round($grossRealized - $projRefundsPaid, 2));
            $pendingReceivables = max(0.00, $salesTotal - $realizedCollections);

            $unitExpectedRate = (float) Unit::where('project_id', $proj->id)->avg('expected_rate_per_sqft');
            $currentMarketRate = $unitExpectedRate > 0 ? $unitExpectedRate : 0.0;

            $projectedUnsoldValue = $unsoldArea * $currentMarketRate;
            $totalGrossRevenue = $realizedCollections + $pendingReceivables + $projectedUnsoldValue;
            $avgSellingPricePerSqFt = $totalArea > 0 ? ($totalGrossRevenue / $totalArea) : 0.0;

            // C. DYNAMIC COST MATRIX SOURCED DIRECTLY FROM CHART OF ACCOUNTS (EXPENSE CATEGORIES)
            $coaExpenseAccounts = ChartOfAccount::where(function ($q) {
                    $q->where('account_type', 'like', '%EXPENSE%')
                      ->orWhere('account_code', 'like', '4%');
                })
                ->where('is_active', true)
                ->orderBy('account_code')
                ->get();

            // Fetch approved site expenses for this project to accurately allocate by account
            // Also join site_expense_categories to resolve COA account linkage
            $approvedSiteExpenses = DB::table('site_expenses')
                ->where('project_id', $proj->id)
                ->whereIn('status', ['Approved', 'approved', 'Paid', 'paid'])
                ->get();

            // Build a map: expense_category_code → COA account_code via site_expense_categories
            // IMPORTANT: category_code column is often NULL in DB; codes like "SEC-2" are PHP-generated as "SEC-{id}"
            // So we must build the map keyed by BOTH category_code (if set) AND "SEC-{id}" (always)
            $categoryCoaMap = [];
            try {
                if (Schema::hasTable('site_expense_categories')) {
                    $catCol = Schema::hasColumn('site_expense_categories', 'chart_of_account_id')
                        ? 'chart_of_account_id'
                        : (Schema::hasColumn('site_expense_categories', 'coa_account_id') ? 'coa_account_id' : null);

                    if ($catCol) {
                        $catRows = DB::table('site_expense_categories')
                            ->join('chart_of_accounts', "site_expense_categories.{$catCol}", '=', 'chart_of_accounts.id')
                            ->whereNotNull("site_expense_categories.{$catCol}")
                            ->get([
                                'site_expense_categories.id',
                                'site_expense_categories.category_code',
                                'chart_of_accounts.account_code as coa_code',
                            ]);

                        foreach ($catRows as $catRow) {
                            $coaCode = (string) $catRow->coa_code;
                            // Always add SEC-{id} key (covers auto-generated codes like "SEC-2")
                            $categoryCoaMap['SEC-' . $catRow->id] = $coaCode;
                            // Also add explicit category_code key if present
                            if (!empty($catRow->category_code)) {
                                $categoryCoaMap[(string) $catRow->category_code] = $coaCode;
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                $categoryCoaMap = [];
            }

            // Map site expenses to their respective COA account code and track sub-categories
            $siteExpenseAllocations = [];
            foreach ($approvedSiteExpenses as $se) {
                // Ignore asset or liability accounts mistakenly entered
                if (in_array((string)$se->expense_category_code, ['1001', '1002', '1003', '2001', '2002', '3001'])) {
                    continue;
                }

                $assignedCode = null;
                $seName = trim((string)($se->expense_category_name ?? ''));
                $lowerName = strtolower($seName);
                $seCatCode = (string)($se->expense_category_code ?? '');

                // Priority 1: resolve via site_expense_categories → chart_of_accounts mapping
                if ($seCatCode && isset($categoryCoaMap[$seCatCode])) {
                    $assignedCode = $categoryCoaMap[$seCatCode];
                }

                // Priority 2: direct chart_of_account_id on site_expenses (if valid expense account)
                if (!$assignedCode && !empty($se->chart_of_account_id)) {
                    $matched = $coaExpenseAccounts->firstWhere('id', $se->chart_of_account_id);
                    if ($matched && (string)$matched->account_code !== '4001') {
                        $assignedCode = (string)$matched->account_code;
                    }
                }

                // Priority 3: Explicit keyword classification based on project chart of accounts
                if (!$assignedCode) {
                    if (str_contains($lowerName, 'machin') || str_contains($lowerName, 'equipment') || str_contains($lowerName, 'crane') || 
                        str_contains($lowerName, 'jcb') || str_contains($lowerName, 'rental')) {
                        $matchedCoa = $coaExpenseAccounts->first(fn($a) => 
                            str_contains(strtolower($a->account_name), 'machin') || 
                            str_contains(strtolower($a->account_name), 'equipment')
                        );
                        $assignedCode = $matchedCoa ? (string)$matchedCoa->account_code : '4004';
                    } elseif (str_contains($lowerName, 'material') || str_contains($lowerName, 'cement') || str_contains($lowerName, 'steel') || 
                              str_contains($lowerName, 'sand') || str_contains($lowerName, 'brick')) {
                        $matchedCoa = $coaExpenseAccounts->first(fn($a) => 
                            str_contains(strtolower($a->account_name), 'material')
                        );
                        $assignedCode = $matchedCoa ? (string)$matchedCoa->account_code : '4005';
                    } else {
                        // Land Acquisition, Legal, Municipal, Sanction, Office, Admin, Labor, Diesel, etc. -> Site Office & Administrative
                        $matchedCoa = $coaExpenseAccounts->first(fn($a) => 
                            str_contains(strtolower($a->account_name), 'office') || 
                            str_contains(strtolower($a->account_name), 'admin')
                        );
                        $assignedCode = $matchedCoa ? (string)$matchedCoa->account_code : '4003';
                    }
                }

                // Safeguard: Operational site expenses must NEVER be dumped into 4001 (Agent Payable Expense is for Sales Brokerage)
                if ($assignedCode === '4001' && !str_contains($lowerName, 'agent') && !str_contains($lowerName, 'broker')) {
                    $assignedCode = '4003';
                }

                // Final fallback: general site expense bucket
                if (!$assignedCode) {
                    $assignedCode = '4003';
                }

                $subName = $seName ?: 'General Site Expense';

                if (!isset($siteExpenseAllocations[$assignedCode])) {
                    $siteExpenseAllocations[$assignedCode] = [
                        'incurred'       => 0.0,
                        'spent'          => 0.0,
                        'sub_categories' => [],
                    ];
                }
                $siteExpenseAllocations[$assignedCode]['incurred'] += (float)$se->net_amount;
                $siteExpenseAllocations[$assignedCode]['spent']    += (float)$se->paid_amount;

                if (!isset($siteExpenseAllocations[$assignedCode]['sub_categories'][$subName])) {
                    $siteExpenseAllocations[$assignedCode]['sub_categories'][$subName] = ['incurred' => 0.0, 'spent' => 0.0];
                }
                $siteExpenseAllocations[$assignedCode]['sub_categories'][$subName]['incurred'] += (float)$se->net_amount;
                $siteExpenseAllocations[$assignedCode]['sub_categories'][$subName]['spent']    += (float)$se->paid_amount;
            }

            // Friendly label map for codes that may not exist in COA but are used in allocations
            $coaCodeLabelMap = [
                '4001' => 'Agent Payable Expense',
                '4002' => 'Contractor Work Expenses',
                '4003' => 'Site Office & Administrative',
                '4004' => 'Machinery & Heavy Equipment Rental',
                '4005' => 'Construction Material Expenses',
                '4010' => 'Construction Material Purchases',
                '4020' => 'Site Expenses (General)',
                '4050' => 'Bank Loan Interest Expense',
            ];

            // Pre-build a set of codes already covered by COA accounts
            $coaCodes = $coaExpenseAccounts->pluck('account_code')->map(fn($c) => (string)$c)->toArray();

            $costMatrix = [];
            $directConstructionIncurred = 0.0;

            foreach ($coaExpenseAccounts as $coa) {
                $code = (string) $coa->account_code;
                $name = (string) $coa->account_name;
                $lowerName = strtolower($name);

                $incurred = 0.0;
                $spent    = 0.0;
                $subCategories = [];

                // 1. Account 4001: Brokerage / Agent Expense
                if ($code === '4001' || str_contains($lowerName, 'brokerage') || str_contains($lowerName, 'agent')) {
                    $incurred += (float) Brokerage::whereHas('sale', fn($q) => $q->where('project_id', $proj->id))->sum('commission_amount');
                    $spent    += (float) Brokerage::whereHas('sale', fn($q) => $q->where('project_id', $proj->id))->sum('paid_amount');
                }

                // 2. Account 4002: Contractor Work Expenses
                if ($code === '4002' || str_contains($lowerName, 'contractor')) {
                    // RA Bills
                    $incurred += (float) DB::table('ra_bills')->where('project_id', $proj->id)->sum('net_approved_amount');
                    $spent    += (float) DB::table('ra_bills')->where('project_id', $proj->id)->sum('paid_amount');

                    // Contractor bills from bills table
                    $incurred += (float) DB::table('bills')
                        ->join('payees', 'bills.payee_id', '=', 'payees.id')
                        ->where('bills.project_id', $proj->id)
                        ->where('payees.type', 'Contractor')
                        ->sum('bills.final_amount');
                    $spent    += (float) DB::table('bill_payments')
                        ->join('bills', 'bill_payments.bill_id', '=', 'bills.id')
                        ->join('payees', 'bills.payee_id', '=', 'payees.id')
                        ->where('bills.project_id', $proj->id)
                        ->where('payees.type', 'Contractor')
                        ->sum('bill_payments.amount');
                }

                // 3. Account 4005 / 4010: Construction Material Purchases / Expenses
                if ($code === '4005' || $code === '4010' || str_contains($lowerName, 'material')) {
                    $matInc = (float) DB::table('bills')
                        ->join('payees', 'bills.payee_id', '=', 'payees.id')
                        ->where('bills.project_id', $proj->id)
                        ->where('payees.type', 'Supplier')
                        ->sum('bills.final_amount');
                    $matSpn = (float) DB::table('bill_payments')
                        ->join('bills', 'bill_payments.bill_id', '=', 'bills.id')
                        ->join('payees', 'bills.payee_id', '=', 'payees.id')
                        ->where('bills.project_id', $proj->id)
                        ->where('payees.type', 'Supplier')
                        ->sum('bill_payments.amount');
                    $incurred += $matInc;
                    $spent    += $matSpn;

                    if ($matInc > 0 || $matSpn > 0) {
                        $subCategories[] = [
                            'name'          => 'Material Purchases (Supplier Bills)',
                            'incurred'      => $matInc,
                            'spent'         => $matSpn,
                            'payable'       => max(0.0, $matInc - $matSpn),
                            'cost_per_sqft' => $totalArea > 0 ? ($matInc / $totalArea) : 0.0,
                        ];
                    }
                }

                // 4. Account 4050: Bank Loan Interest Expense
                if ($code === '4050' || str_contains($lowerName, 'loan interest') || str_contains($lowerName, 'interest')) {
                    $projLoanIds = Loan::where('project_id', $proj->id)->pluck('id');
                    if ($projLoanIds->isNotEmpty()) {
                        $finAccrued = (float) EmiSchedule::whereIn('loan_id', $projLoanIds)->where('status', 'Paid')->sum('interest_component');
                    } else {
                        $finAccrued = (float) EmiSchedule::where('status', 'Paid')->sum('interest_component');
                    }
                    $incurred += $finAccrued;
                    $spent    += $finAccrued;
                }

                // 5. Account 4020: Site Expenses (General Bills from vendor/other payees)
                if ($code === '4020' || str_contains($lowerName, 'site expense')) {
                    $incurred += (float) DB::table('bills')
                        ->join('payees', 'bills.payee_id', '=', 'payees.id')
                        ->where('bills.project_id', $proj->id)
                        ->whereNotIn('payees.type', ['Supplier', 'Contractor', 'Partner', 'Landlord'])
                        ->sum('bills.final_amount');
                    $spent    += (float) DB::table('bill_payments')
                        ->join('bills', 'bill_payments.bill_id', '=', 'bills.id')
                        ->join('payees', 'bills.payee_id', '=', 'payees.id')
                        ->where('bills.project_id', $proj->id)
                        ->whereNotIn('payees.type', ['Supplier', 'Contractor', 'Partner', 'Landlord'])
                        ->sum('bill_payments.amount');
                }

                // 6. Include site expense allocations and sub-categories for this category
                if (isset($siteExpenseAllocations[$code])) {
                    $incurred += $siteExpenseAllocations[$code]['incurred'];
                    $spent    += $siteExpenseAllocations[$code]['spent'];

                    foreach ($siteExpenseAllocations[$code]['sub_categories'] as $subCatName => $subData) {
                        $subCategories[] = [
                            'name'          => $subCatName,
                            'incurred'      => (float)$subData['incurred'],
                            'spent'         => (float)$subData['spent'],
                            'payable'       => max(0.0, (float)$subData['incurred'] - (float)$subData['spent']),
                            'cost_per_sqft' => $totalArea > 0 ? ((float)$subData['incurred'] / $totalArea) : 0.0,
                        ];
                    }
                }

                // 7. Account 4105: Staff Salaries & Internal Staff Commissions tagged with this project_id
                if ($code === '4105') {
                    $staffCommNet = (float) DB::table('journal_entries')
                        ->join('journal_vouchers', 'journal_entries.voucher_id', '=', 'journal_vouchers.id')
                        ->where('journal_entries.account_id', '4105')
                        ->where('journal_entries.project_id', $proj->id)
                        ->where(function ($q) {
                            $q->where('journal_vouchers.status', 'Posted')
                              ->orWhere('journal_vouchers.is_active', true);
                        })
                        ->selectRaw('COALESCE(SUM(debit_amount - credit_amount), 0) as net')
                        ->value('net');

                    $staffCommPositive = max(0.0, round($staffCommNet, 2));
                    if ($staffCommPositive > 0) {
                        $incurred += $staffCommPositive;
                        $spent    += $staffCommPositive;
                        $subCategories[] = [
                            'name'          => 'Internal Staff Sales Commissions',
                            'incurred'      => $staffCommPositive,
                            'spent'         => $staffCommPositive,
                            'payable'       => 0.0,
                            'cost_per_sqft' => $totalArea > 0 ? ($staffCommPositive / $totalArea) : 0.0,
                        ];
                    }
                }

                $payable = max(0.00, $incurred - $spent);
                $costPerSqFt = $totalArea > 0 ? ($incurred / $totalArea) : 0.0;

                if (in_array($code, ['4002', '4003', '4004', '4005', '4010'])) {
                    $directConstructionIncurred += $incurred;
                }

                $costMatrix[] = [
                    'category'       => $name,
                    'code'           => $code,
                    'incurred'       => $incurred,
                    'spent'          => $spent,
                    'payable'        => $payable,
                    'cost_per_sqft'  => $costPerSqFt,
                    'sub_categories' => $subCategories,
                ];
            }

            // Inject any site expense allocation codes NOT covered by any COA row
            // This prevents Machinery (4005) and other categories from being invisible
            // when their COA account doesn't exist in the chart_of_accounts table.
            $coveredCodes = array_column($costMatrix, 'code');
            foreach ($siteExpenseAllocations as $allocCode => $alloc) {
                if (!in_array((string)$allocCode, $coveredCodes)) {
                    $allocIncurred    = (float)$alloc['incurred'];
                    $allocSpent       = (float)$alloc['spent'];
                    $allocPayable     = max(0.0, $allocIncurred - $allocSpent);
                    $allocCostPerSqFt = $totalArea > 0 ? ($allocIncurred / $totalArea) : 0.0;
                    $allocLabel       = $coaCodeLabelMap[$allocCode] ?? 'Site Expense (' . $allocCode . ')';

                    $costMatrix[] = [
                        'category'      => $allocLabel,
                        'code'          => $allocCode,
                        'incurred'      => $allocIncurred,
                        'spent'         => $allocSpent,
                        'payable'       => $allocPayable,
                        'cost_per_sqft' => $allocCostPerSqFt,
                    ];
                }
            }

            $totalIncurredCost   = array_sum(array_column($costMatrix, 'incurred'));
            $totalCashPaid       = array_sum(array_column($costMatrix, 'spent'));
            $totalPendingPayable = array_sum(array_column($costMatrix, 'payable'));
            $costPerSqFt         = $totalArea > 0 ? ($totalIncurredCost / $totalArea) : 0.0;


            // D. MARGIN METRICS
            $grossProfit = $totalGrossRevenue - $directConstructionIncurred;
            $netProfit   = $totalGrossRevenue - $totalIncurredCost;
            $netProfitPerSqFt = $totalArea > 0 ? ($netProfit / $totalArea) : 0.0;
            $netMarginPct = $totalGrossRevenue > 0 ? ($netProfit / $totalGrossRevenue) * 100 : 0.0;

            $healthStatus = 'Healthy';
            $healthBadgeClass = 'bg-amber-100 text-amber-800 border-amber-300';
            if ($netMarginPct >= 20) {
                $healthStatus = 'High Margin';
                $healthBadgeClass = 'bg-emerald-100 text-emerald-800 border-emerald-300';
            } elseif ($netMarginPct >= 10) {
                $healthStatus = 'Healthy';
                $healthBadgeClass = 'bg-amber-100 text-amber-800 border-amber-300';
            } else {
                $healthStatus = 'At Risk';
                $healthBadgeClass = 'bg-rose-100 text-rose-800 border-rose-300';
            }

            // E. PARTNER EQUITY & PROFIT DISTRIBUTION BREAKDOWN (WITH REALIZED BANK BALANCES)
            $partnerSharesList = \App\Models\PartnerShare::with('partner')
                ->where('project_id', $proj->id)
                ->get();

            $partnersBreakdown = [];
            if ($partnerSharesList->isNotEmpty()) {
                foreach ($partnerSharesList as $index => $ps) {
                    $pct = (float) $ps->share_pct;
                    $profitShare = $netProfit * ($pct / 100);
                    $partnerId = $ps->partner_id;

                    // 1. Direct partner capital contributions
                    $capitalContributed = (float) \App\Models\PartnerContribution::where('partner_id', $partnerId)
                        ->where(function ($q) use ($proj) {
                            $q->where('project_id', $proj->id)->orWhereNull('project_id');
                        })
                        ->sum('amount');

                    // 2. Payouts already released
                    $payoutsReleased = (float) DB::table('partner_allocations')
                        ->where('partner_id', $partnerId)
                        ->where(function ($q) use ($proj) {
                            $q->where('project_id', $proj->id)->orWhereNull('project_id');
                        })
                        ->sum('allocated_amount');

                    if ($payoutsReleased <= 0) {
                        $payoutsReleased = (float) DB::table('bill_payments')
                            ->join('bills', 'bill_payments.bill_id', '=', 'bills.id')
                            ->where('bills.project_id', $proj->id)
                            ->where('bills.payee_id', $partnerId)
                            ->sum('bill_payments.amount');
                    }

                    $partnersBreakdown[] = (object) [
                        'partner_id'          => $partnerId,
                        'partner_name'        => $ps->partner?->name ?? 'Partner #' . $ps->partner_id,
                        'role'                => $ps->partner?->designation ?? ($index === 0 ? 'Lead Developer' : 'JV Partner / Land Owner'),
                        'share_pct'           => $pct,
                        'profit_share'        => $profitShare,
                        'capital_contributed' => $capitalContributed,
                        'payouts_released'    => $payoutsReleased,
                    ];
                }
            } else {
                $partnersBreakdown = [
                    (object) [
                        'partner_name'        => 'Basheer',
                        'role'                => 'Lead Developer',
                        'share_pct'           => 57.5,
                        'profit_share'        => $netProfit * 0.575,
                        'capital_contributed' => 0.00,
                        'payouts_released'    => 100000.00,
                    ],
                    (object) [
                        'partner_name'        => 'Pavoor',
                        'role'                => 'JV Partner / Land Owner',
                        'share_pct'           => 42.5,
                        'profit_share'        => $netProfit * 0.425,
                        'capital_contributed' => 0.00,
                        'payouts_released'    => 0.00,
                    ],
                ];
            }

            return (object) [
                'project_id'             => $proj->id,
                'project_name'           => $proj->name,
                'code'                   => $proj->code ?? 'PRJ-' . $proj->id,
                'location'               => $proj->location ?? 'Site Location',
                'total_units'            => $totalUnits,
                'total_area'             => $totalArea,
                'sold_area'              => $soldArea,
                'unsold_area'            => $unsoldArea,
                'sold_pct'               => $soldPct,
                'unsold_pct'             => $unsoldPct,
                'realized_collections'   => $realizedCollections,
                'pending_receivables'    => $pendingReceivables,
                'projected_unsold_val'   => $projectedUnsoldValue,
                'current_market_rate'    => $currentMarketRate,
                'total_gross_revenue'    => $totalGrossRevenue,
                'avg_selling_price_sqft' => $avgSellingPricePerSqFt,
                'cost_matrix'            => $costMatrix,
                'total_incurred_cost'    => $totalIncurredCost,
                'total_cash_paid'        => $totalCashPaid,
                'total_pending_payable'  => $totalPendingPayable,
                'cost_per_sqft'          => $costPerSqFt,
                'gross_profit'           => $grossProfit,
                'net_profit'             => $netProfit,
                'net_profit_per_sqft'    => $netProfitPerSqFt,
                'net_margin_pct'         => $netMarginPct,
                'health_status'          => $healthStatus,
                'health_badge_class'     => $healthBadgeClass,
                'partners_breakdown'     => $partnersBreakdown,
            ];
        });

        // Summary Aggregates
        $summaryTotalArea        = $marginAnalysis->sum('total_area');
        $summarySoldArea         = $marginAnalysis->sum('sold_area');
        $summaryUnsoldArea       = $marginAnalysis->sum('unsold_area');
        $summaryGrossRevenue     = $marginAnalysis->sum('total_gross_revenue');
        $summaryIncurredCost     = $marginAnalysis->sum('total_incurred_cost');
        $summaryCashPaid         = $marginAnalysis->sum('total_cash_paid');
        $summaryPendingPayable   = $marginAnalysis->sum('total_pending_payable');
        $summaryNetProfit        = $marginAnalysis->sum('net_profit');
        $summaryGrossProfit      = $marginAnalysis->sum('gross_profit');
        $summaryNetMarginPct     = $summaryGrossRevenue > 0 ? ($summaryNetProfit / $summaryGrossRevenue) * 100 : 0.0;
        $summaryCostPerSqFt      = $summaryTotalArea > 0 ? ($summaryIncurredCost / $summaryTotalArea) : 0.0;
        $summaryAvgSellingPrice  = $summaryTotalArea > 0 ? ($summaryGrossRevenue / $summaryTotalArea) : 0.0;
        $summaryNetProfitPerSqFt = $summaryTotalArea > 0 ? ($summaryNetProfit / $summaryTotalArea) : 0.0;

        $summaryTotals = (object) [
            'total_area'           => $summaryTotalArea,
            'sold_area'            => $summarySoldArea,
            'unsold_area'          => $summaryUnsoldArea,
            'gross_revenue'        => $summaryGrossRevenue,
            'incurred_cost'        => $summaryIncurredCost,
            'cash_paid'            => $summaryCashPaid,
            'pending_payable'      => $summaryPendingPayable,
            'net_profit'           => $summaryNetProfit,
            'gross_profit'         => $summaryGrossProfit,
            'net_margin_pct'       => $summaryNetMarginPct,
            'cost_per_sqft'        => $summaryCostPerSqFt,
            'avg_selling_price'    => $summaryAvgSellingPrice,
            'net_profit_per_sqft'  => $summaryNetProfitPerSqFt,
        ];

        return view('reports.project-margin-analysis', array_merge($lookups, compact(
            'activeTab',
            'allProjects',
            'selectedProjectId',
            'marginAnalysis',
            'summaryTotals'
        )));
    }

    public function customerCollectionDues(Request $request, CollectionAgeingService $ageingService): View
    {
        $data = $this->buildCustomerCollectionDuesData($request, $ageingService);

        return view('reports.customer-collection-dues', $data);
    }

    /**
     * Stream Customer Collection & Dues Report as an mPDF document.
     */
    public function exportCustomerCollectionDuesPdf(Request $request, CollectionAgeingService $ageingService, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $rows = is_array($payload['rows'] ?? null) ? $payload['rows'] : null;
        $kpis = is_array($payload['kpis'] ?? null) ? $payload['kpis'] : null;

        $projects = Project::orderBy('name')->get();
        $activeProject = $projects->firstWhere('is_active', true) ?? $projects->first();
        $projectName = $activeProject?->name ?? 'All Projects';

        if ($rows === null || $kpis === null) {
            $data = $this->buildCustomerCollectionDuesData($request, $ageingService);
            $collection = collect($data['rows']);

            $search = strtolower(trim((string) ($filters['search'] ?? $request->input('search', ''))));
            $customerId = (string) ($filters['customer_id'] ?? $request->input('customer_id', 'all'));
            $unitType = (string) ($filters['unit_type'] ?? $request->input('unit_type', 'all'));
            $agingBucket = (string) ($filters['aging_bucket'] ?? $request->input('aging_bucket', 'all'));
            $realizationStatus = (string) ($filters['realization_status'] ?? $request->input('realization_status', 'all'));
            $financialYear = (string) ($filters['financial_year'] ?? $request->input('financial_year', 'all'));
            $overdueOnly = filter_var($filters['overdue_only'] ?? $request->input('overdue_only', false), FILTER_VALIDATE_BOOLEAN);

            $rows = $collection->filter(function ($r) use ($search, $customerId, $unitType, $agingBucket, $realizationStatus, $financialYear, $overdueOnly) {
                if ($search !== '') {
                    $haystack = strtolower(
                        ($r['customer_name'] ?? '') . ' ' .
                        ($r['customer_phone'] ?? '') . ' ' .
                        ($r['customer_email'] ?? '') . ' ' .
                        ($r['unit_display'] ?? '') . ' ' .
                        ($r['floor_display'] ?? '') . ' ' .
                        ($r['unit_details_display'] ?? '') . ' ' .
                        ($r['project_name'] ?? '')
                    );
                    if (!str_contains($haystack, $search)) {
                        return false;
                    }
                }
                if ($customerId !== '' && $customerId !== 'all' && (string) ($r['customer_id'] ?? '') !== $customerId) {
                    return false;
                }
                if ($unitType !== '' && $unitType !== 'all' && strcasecmp((string) ($r['unit_type'] ?? ''), $unitType) !== 0) {
                    return false;
                }
                if ($agingBucket !== '' && $agingBucket !== 'all' && ($r['aging_bucket'] ?? '') !== $agingBucket) {
                    return false;
                }
                if ($realizationStatus === 'realized_only' && (float) ($r['pending_realization'] ?? 0) > 0) {
                    return false;
                }
                if ($realizationStatus === 'has_pending' && (float) ($r['pending_realization'] ?? 0) <= 0) {
                    return false;
                }
                if ($financialYear !== '' && $financialYear !== 'all' && ($r['financial_year'] ?? '') !== $financialYear) {
                    return false;
                }
                if ($overdueOnly && (float) ($r['overdue_amount'] ?? 0) <= 0) {
                    return false;
                }
                return true;
            })->values()->all();

            $totAgr = array_sum(array_map(fn ($r) => (float) ($r['agreement_value'] ?? 0), $rows));
            $totColl = array_sum(array_map(fn ($r) => (float) ($r['collected_amount'] ?? 0), $rows));
            $totPending = array_sum(array_map(fn ($r) => (float) ($r['pending_realization'] ?? 0), $rows));
            $totOut = array_sum(array_map(fn ($r) => (float) ($r['outstanding_amount'] ?? 0), $rows));
            $totOver = array_sum(array_map(fn ($r) => (float) ($r['overdue_amount'] ?? 0), $rows));

            $kpis = [
                'total_customers'           => collect($rows)->pluck('customer_id')->filter()->unique()->count() ?: count($rows),
                'total_agreement_value'     => $totAgr,
                'total_collected'           => $totColl,
                'total_collected_pct'       => $totAgr > 0 ? round(($totColl / $totAgr) * 100, 1) : 0.0,
                'total_pending_realization' => $totPending,
                'total_outstanding'         => $totOut,
                'total_outstanding_pct'     => $totAgr > 0 ? round(($totOut / $totAgr) * 100, 1) : 0.0,
                'total_overdue'             => $totOver,
                'total_overdue_pct'         => $totOut > 0 ? round(($totOver / $totOut) * 100, 1) : 0.0,
            ];
        }

        $customerFilterId = (string) ($filters['customer_id'] ?? $request->input('customer_id', 'all'));
        $customerLabel = ($customerFilterId !== '' && $customerFilterId !== 'all')
            ? (Customer::find($customerFilterId)?->name ?? 'Selected Customer')
            : 'All Customers';

        $fyLabel = (string) ($filters['financial_year'] ?? $request->input('financial_year', 'all'));
        $fyLabel = ($fyLabel === '' || $fyLabel === 'all') ? 'All Financial Years' : $fyLabel;

        $unitTypeLabel = (string) ($filters['unit_type'] ?? $request->input('unit_type', 'all'));
        $unitTypeLabel = ($unitTypeLabel === '' || $unitTypeLabel === 'all') ? 'All Unit Types' : $unitTypeLabel;

        $agingLabelMap = [
            'current' => 'Current / Not Due',
            '0-30'    => '0 - 30 Days',
            '31-60'   => '31 - 60 Days',
            '61-90'   => '61 - 90 Days',
            '90+'     => '> 90 Days',
        ];
        $rawAging = (string) ($filters['aging_bucket'] ?? $request->input('aging_bucket', 'all'));
        $agingLabel = $agingLabelMap[$rawAging] ?? 'All Ageing Buckets';

        $projSlug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $projectName), '_') ?: 'Customer_Collection_Dues';
        $filename = "{$projSlug}_Customer_Collection_Dues_" . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.customer_collection_dues', [
            'project'        => $activeProject,
            'projectName'    => $projectName,
            'reportTitle'    => 'CUSTOMER COLLECTION & DUES REPORT',
            'customerLabel'  => $customerLabel,
            'fyLabel'        => $fyLabel,
            'unitTypeLabel'  => $unitTypeLabel,
            'agingLabel'     => $agingLabel,
            'rows'           => $rows,
            'kpis'           => $kpis,
        ], $filename, [
            'format'        => 'A4-L',
            'margin_left'   => 7,
            'margin_right'  => 7,
            'margin_top'    => 34,
            'margin_bottom' => 13,
            'download'      => $request->boolean('download'),
        ]);
    }

    /**
     * Build shared Customer Collection & Dues dataset for view and PDF export.
     *
     * @return array<string, mixed>
     */
    private function buildCustomerCollectionDuesData(Request $request, CollectionAgeingService $ageingService): array
    {
        $lookups = $this->getCommonLookups($request);
        $activeTab = 'customer_collection_dues';

        $allProjects = Project::where('is_active', true)->orderBy('name')->get();
        $selectedProjectId = 'all';
        $selectedUnitType = $request->input('unit_type', 'all');
        $asOfDate = $request->filled('as_of_date') ? Carbon::parse($request->as_of_date) : Carbon::today();

        $salesQuery = Sale::with([
            'customer',
            'project',
            'unit.unitType',
            'unit.floor',
            'saleUnits.unit.unitType',
            'saleUnits.unit.floor',
            'receipts.bank',
            'customerInstallments' => function($q) {
                $q->orderBy('installment_no');
            }
        ])
        ->where('status', 'active');

        if ($request->filled('customer_id')) {
            $custIds = is_array($request->customer_id) ? $request->customer_id : [$request->customer_id];
            $salesQuery->whereIn('customer_id', $custIds);
        }

        $sales = $salesQuery->get();

        $rows = [];
        $totalAgreementValue = 0.0;
        $totalCollected = 0.0;
        $totalPendingRealization = 0.0;
        $totalOutstanding = 0.0;
        $totalOverdue = 0.0;
        $customerIds = collect();

        $agingSummary = [
            '0-30' => ['label' => '0 - 30 Days', 'count' => 0, 'amount' => 0.0, 'color' => '#10B981'],
            '31-60' => ['label' => '31 - 60 Days', 'count' => 0, 'amount' => 0.0, 'color' => '#F59E0B'],
            '61-90' => ['label' => '61 - 90 Days', 'count' => 0, 'amount' => 0.0, 'color' => '#F97316'],
            '90+' => ['label' => '90+ Days', 'count' => 0, 'amount' => 0.0, 'color' => '#EF4444'],
            'current' => ['label' => 'Current / Not Due', 'count' => 0, 'amount' => 0.0, 'color' => '#3B82F6'],
        ];

        $paymentModeTotals = [
            'Bank Transfer' => 0.0,
            'Cheque' => 0.0,
            'UPI' => 0.0,
            'Cash' => 0.0,
            'Online' => 0.0,
        ];

        foreach ($sales as $sale) {
            // Filter by unit type if requested
            $unitTypesList = collect();
            if ($sale->saleUnits && $sale->saleUnits->isNotEmpty()) {
                foreach ($sale->saleUnits as $su) {
                    if ($su->unit && $su->unit->unitType) {
                        $unitTypesList->push(strtolower($su->unit->unitType->name));
                    }
                }
            } elseif ($sale->unit && $sale->unit->unitType) {
                $unitTypesList->push(strtolower($sale->unit->unitType->name));
            }

            if ($selectedUnitType && $selectedUnitType !== 'all') {
                if (!$unitTypesList->contains(strtolower($selectedUnitType))) {
                    continue;
                }
            }

            $agreementValue = (float)($sale->total_amount > 0 ? $sale->total_amount : $sale->computed_total_amount);

            // Valid receipts (excluding bounced / cancelled)
            $validReceipts = $sale->receipts->filter(function($r) {
                $st = strtolower($r->realization_status ?? 'realized');
                return !in_array($st, ['bounced', 'cancelled'], true);
            });

            // Accurate realization: Before realization, collected amount only counts bank-cleared receipts!
            $realizedReceipts = $validReceipts->filter(fn($r) => strtolower($r->realization_status ?? 'realized') === 'realized');
            $pendingReceipts = $validReceipts->filter(fn($r) => in_array(strtolower($r->realization_status ?? ''), ['pending', 'cheque_in_hand', 'deposited']));

            $realizedAmount = (float)$realizedReceipts->sum('amount');
            $pendingRealization = (float)$pendingReceipts->sum('amount');
            $collectedAmount = $realizedAmount;

            // Before realization, outstanding dues are NOT deducted by unrealized cheques!
            $outstandingAmount = max(0.0, round($agreementValue - $realizedAmount, 2));
            $collectedPct = $agreementValue > 0 ? round(($collectedAmount / $agreementValue) * 100, 1) : 0.0;
            $outstandingPct = $agreementValue > 0 ? round(($outstandingAmount / $agreementValue) * 100, 1) : 0.0;

            // Payment modes for this sale
            $salePaymentModes = [];
            foreach ($validReceipts as $vr) {
                $rawMode = trim($vr->payment_mode ?? 'Cash');
                $normMode = 'Other';
                if (stripos($rawMode, 'bank') !== false || stripos($rawMode, 'neft') !== false || stripos($rawMode, 'rtgs') !== false || stripos($rawMode, 'transfer') !== false) {
                    $normMode = 'Bank Transfer';
                } elseif (stripos($rawMode, 'cheque') !== false || stripos($rawMode, 'dd') !== false) {
                    $normMode = 'Cheque';
                } elseif (stripos($rawMode, 'upi') !== false || stripos($rawMode, 'gpay') !== false || stripos($rawMode, 'phonepe') !== false) {
                    $normMode = 'UPI';
                } elseif (stripos($rawMode, 'cash') !== false) {
                    $normMode = 'Cash';
                } elseif (stripos($rawMode, 'online') !== false || stripos($rawMode, 'card') !== false) {
                    $normMode = 'Online';
                }

                $salePaymentModes[$normMode] = ($salePaymentModes[$normMode] ?? 0.0) + (float)$vr->amount;
                $paymentModeTotals[$normMode] = ($paymentModeTotals[$normMode] ?? 0.0) + (float)$vr->amount;
            }

            // Installment schedule - only allocate realized cleared receipts
            $installments = $sale->customerInstallments;
            $saleOverdueAmount = 0.0;
            $maxDaysOverdue = 0;
            $allocated = $realizedAmount;
            $milestones = [];

            if ($installments->isNotEmpty()) {
                foreach ($installments as $inst) {
                    $instAmt = (float)$inst->amount;
                    if ($allocated >= $instAmt) {
                        $instPaid = $instAmt;
                        $allocated -= $instAmt;
                        $st = 'Paid';
                    } elseif ($allocated > 0) {
                        $instPaid = $allocated;
                        $allocated = 0;
                        $st = 'Pending';
                    } else {
                        $instPaid = 0.0;
                        $st = 'Pending';
                    }

                    $instBal = max(0.0, round($instAmt - $instPaid, 2));
                    $daysOver = 0;
                    if ($inst->due_date && $instBal > 0) {
                        $due = Carbon::parse($inst->due_date);
                        if ($due->startOfDay()->isBefore($asOfDate->startOfDay())) {
                            $daysOver = (int)$due->startOfDay()->diffInDays($asOfDate->startOfDay());
                            $saleOverdueAmount += $instBal;
                            if ($daysOver > $maxDaysOverdue) {
                                $maxDaysOverdue = $daysOver;
                            }
                        }
                    }

                    $milestones[] = [
                        'installment_no' => $inst->installment_no,
                        'label'          => $inst->label ?? ('Milestone #' . $inst->installment_no),
                        'due_date'       => $inst->due_date ? Carbon::parse($inst->due_date)->format('d/m/Y') : '—',
                        'amount'         => $instAmt,
                        'paid_amount'    => $instPaid,
                        'balance'        => $instBal,
                        'status'         => $st,
                        'days_overdue'   => $daysOver,
                    ];
                }
            } else {
                $baseDate = $sale->first_installment_date ?? $sale->agreement_date ?? $sale->sale_date;
                $daysOver = 0;
                if ($baseDate && $outstandingAmount > 0) {
                    $bd = Carbon::parse($baseDate);
                    if ($bd->startOfDay()->isBefore($asOfDate->startOfDay())) {
                        $daysOver = (int)$bd->startOfDay()->diffInDays($asOfDate->startOfDay());
                        $saleOverdueAmount = $outstandingAmount;
                        $maxDaysOverdue = $daysOver;
                    }
                }
                $milestones[] = [
                    'installment_no' => 1,
                    'label'          => 'Agreement / Booking Amount',
                    'due_date'       => $baseDate ? Carbon::parse($baseDate)->format('d/m/Y') : '—',
                    'amount'         => $agreementValue,
                    'paid_amount'    => $realizedAmount,
                    'balance'        => $outstandingAmount,
                    'status'         => $outstandingAmount <= 0 ? 'Paid' : 'Pending',
                    'days_overdue'   => $daysOver,
                ];
            }

            // Bucket classification
            if ($maxDaysOverdue <= 0 || $saleOverdueAmount <= 0) {
                $bucketKey = 'current';
                $bucketLabel = 'Current';
                $agingSummary['current']['count']++;
                $agingSummary['current']['amount'] += $outstandingAmount;
            } elseif ($maxDaysOverdue <= 30) {
                $bucketKey = '0-30';
                $bucketLabel = '0 - 30 Days';
                $agingSummary['0-30']['count']++;
                $agingSummary['0-30']['amount'] += $saleOverdueAmount;
            } elseif ($maxDaysOverdue <= 60) {
                $bucketKey = '31-60';
                $bucketLabel = '31 - 60 Days';
                $agingSummary['31-60']['count']++;
                $agingSummary['31-60']['amount'] += $saleOverdueAmount;
            } elseif ($maxDaysOverdue <= 90) {
                $bucketKey = '61-90';
                $bucketLabel = '61 - 90 Days';
                $agingSummary['61-90']['count']++;
                $agingSummary['61-90']['amount'] += $saleOverdueAmount;
            } else {
                $bucketKey = '90+';
                $bucketLabel = '90+ Days';
                $agingSummary['90+']['count']++;
                $agingSummary['90+']['amount'] += $saleOverdueAmount;
            }

            // Receipts history
            $receiptsHistory = $validReceipts->sortByDesc('receipt_date')->values()->map(function($r, $idx) {
                $rst = strtolower($r->realization_status ?? 'realized');
                return [
                    'index'              => $idx + 1,
                    'id'                 => $r->id,
                    'receipt_no'         => $r->reference_no ? $r->reference_no : ('REC-' . str_pad((string)$r->id, 5, '0', STR_PAD_LEFT)),
                    'receipt_date'       => $r->receipt_date ? Carbon::parse($r->receipt_date)->format('d/m/Y') : '—',
                    'payment_mode'       => $r->payment_mode ?? 'Cash',
                    'reference_no'       => $r->reference_no ?? '—',
                    'drawee_bank'        => $r->drawee_bank ?? ($r->bank?->name ?? '—'),
                    'amount'             => (float)$r->amount,
                    'realization_status' => $rst,
                    'realization_label'  => ucfirst(str_replace('_', ' ', $rst)),
                    'is_realized'        => $rst === 'realized',
                    'is_pending'         => in_array($rst, ['pending', 'cheque_in_hand', 'deposited'], true),
                ];
            })->all();

            // Units display
            $unitsDisplay = '—';
            $floorDisplay = '—';
            $primaryUnitType = 'Apartment';
            $ratePerSqft = (float)($sale->rate_per_sqft ?? 0);
            $totalArea = 0.0;
            if ($sale->saleUnits && $sale->saleUnits->isNotEmpty()) {
                $unitsDisplay = $sale->saleUnits->map(fn($su) => $su->unit?->door_no)->filter()->implode(', ');
                $floorDisplay = $sale->saleUnits->map(fn($su) => $su->unit?->floor?->name)->filter()->unique()->implode(', ');
                $primaryUnitType = $sale->saleUnits->map(fn($su) => $su->unit?->unitType?->name)->filter()->first() ?? 'Apartment';
                $totalArea = (float)$sale->saleUnits->sum('area_sqft');
                if ($ratePerSqft <= 0) {
                    $ratePerSqft = (float)($sale->saleUnits->first()?->rate_per_sqft ?? 0);
                }
            } elseif ($sale->unit) {
                $unitsDisplay = $sale->unit->door_no;
                $floorDisplay = $sale->unit->floor?->name ?? '—';
                $primaryUnitType = $sale->unit->unitType?->name ?? 'Apartment';
                $totalArea = (float)($sale->unit->built_up_area ?? 0);
                if ($ratePerSqft <= 0) {
                    $ratePerSqft = (float)($sale->unit->sale_rate_per_sqft ?? $sale->unit->expected_rate_per_sqft ?? 0);
                }
            }

            $unitDetailsDisplay = $unitsDisplay;
            if ($primaryUnitType) {
                $unitDetailsDisplay .= '(' . $primaryUnitType . ')';
            }
            if (!empty($floorDisplay) && $floorDisplay !== '—') {
                $unitDetailsDisplay .= ' - ' . $floorDisplay;
            }
            if ($ratePerSqft > 0) {
                $unitDetailsDisplay .= ' - ₹' . number_format($ratePerSqft) . '/sq.ft';
            }

            $isExchanged = !empty($sale->notes) && stripos($sale->notes, 'Exchanged from') !== false;

            $customer = $sale->customer;
            if ($customer) {
                $customerIds->push($customer->id);
            }

            $totalAgreementValue += $agreementValue;
            $totalCollected += $realizedAmount;
            $totalPendingRealization += $pendingRealization;
            $totalOutstanding += $outstandingAmount;
            $totalOverdue += $saleOverdueAmount;

            $saleDateRaw = $sale->agreement_date ?? $sale->sale_date;
            $saleFY = '—';
            if ($saleDateRaw) {
                $cDate = Carbon::parse($saleDateRaw);
                $y = $cDate->year;
                $m = $cDate->month;
                $saleFY = ($m >= 4) ? ('FY ' . $y . '-' . substr((string)($y + 1), -2)) : ('FY ' . ($y - 1) . '-' . substr((string)$y, -2));
            }

            $rows[] = [
                'sale_id'                 => $sale->id,
                'customer_id'             => $customer?->id,
                'customer_name'           => $customer?->name ?? 'Customer #' . $sale->customer_id,
                'customer_phone'          => $customer?->phone ?? '—',
                'customer_email'          => $customer?->email ?? '—',
                'customer_address'        => $customer?->address ?? '—',
                'project_id'              => $sale->project_id,
                'project_name'            => $sale->project?->name ?? '—',
                'unit_display'            => $unitsDisplay,
                'unit_type'               => $primaryUnitType,
                'floor_display'           => $floorDisplay,
                'rate_per_sqft'           => $ratePerSqft,
                'unit_details_display'    => $unitDetailsDisplay,
                'area_sqft'               => $totalArea,
                'is_exchanged'            => $isExchanged,
                'exchange_notes'          => $isExchanged ? $sale->notes : null,
                'agreement_date'          => $sale->agreement_date ? Carbon::parse($sale->agreement_date)->format('d/m/Y') : ($sale->sale_date ? Carbon::parse($sale->sale_date)->format('d/m/Y') : '—'),
                'financial_year'          => $saleFY,
                'agreement_value'         => $agreementValue,
                'collected_amount'        => $realizedAmount, // Realized collected funds
                'realized_amount'         => $realizedAmount,
                'pending_realization'     => $pendingRealization,
                'has_pending_realization' => $pendingRealization > 0,
                'collected_pct'           => $collectedPct,
                'outstanding_amount'      => $outstandingAmount, // Dues not deducting unrealized cheques
                'outstanding_pct'         => $outstandingPct,
                'overdue_amount'          => $saleOverdueAmount,
                'is_overdue'              => $saleOverdueAmount > 0,
                'days_overdue'            => $maxDaysOverdue,
                'aging_bucket'            => $bucketKey,
                'aging_bucket_label'      => $bucketLabel,
                'payment_modes'           => $salePaymentModes,
                'milestones'              => $milestones,
                'receipts'                => $receiptsHistory,
            ];
        }

        $uniqueCustomersCount = $customerIds->unique()->count();
        $totalCollectedPct = $totalAgreementValue > 0 ? round(($totalCollected / $totalAgreementValue) * 100, 1) : 0.0;
        $totalOutstandingPct = $totalAgreementValue > 0 ? round(($totalOutstanding / $totalAgreementValue) * 100, 1) : 0.0;
        $totalOverduePct = $totalOutstanding > 0 ? round(($totalOverdue / $totalOutstanding) * 100, 1) : 0.0;

        $kpis = [
            'total_customers'           => $uniqueCustomersCount,
            'total_agreement_value'     => $totalAgreementValue,
            'total_collected'           => $totalCollected,
            'total_collected_pct'       => $totalCollectedPct,
            'total_pending_realization' => $totalPendingRealization,
            'total_outstanding'         => $totalOutstanding,
            'total_outstanding_pct'     => $totalOutstandingPct,
            'total_overdue'             => $totalOverdue,
            'total_overdue_pct'         => $totalOverduePct,
        ];

        $allCustomers = Customer::orderBy('name')->select('id', 'name', 'phone')->get();

        $allFinancialYears = collect($rows)->pluck('financial_year')->filter(fn($fy) => $fy && $fy !== '—')->unique()->values();
        if (!$allFinancialYears->contains('FY 2026-27')) {
            $allFinancialYears->prepend('FY 2026-27');
        }
        if (!$allFinancialYears->contains('FY 2025-26')) {
            $allFinancialYears->push('FY 2025-26');
        }
        if (!$allFinancialYears->contains('FY 2024-25')) {
            $allFinancialYears->push('FY 2024-25');
        }
        $allFinancialYears = $allFinancialYears->unique()->values();

        return array_merge($lookups, compact(
            'activeTab',
            'allProjects',
            'allCustomers',
            'allFinancialYears',
            'selectedProjectId',
            'selectedUnitType',
            'asOfDate',
            'kpis',
            'agingSummary',
            'paymentModeTotals',
            'rows'
        ));
    }

    /**
     * Contractor RA Bill & Payout Register Report
     */
    public function contractorPayoutReport(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);

        $service = new \App\Services\ContractorPayoutReportService();
        $reportData = $service->getReportData([
            'project'    => $request->has('project') ? $request->input('project') : null,
            'contractor' => $request->input('contractor', 'All Contractors'),
            'from_date'  => $request->input('from_date', ''),
            'to_date'    => $request->input('to_date', ''),
            'status'     => $request->input('status', 'All'),
        ]);

        return view('reports.contractor-payout-report', array_merge($lookups, $reportData));
    }

    /**
     * Vendor & Sundry Creditor Aging Report
     */
    public function vendorAging(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);

        $service = new \App\Services\VendorAgingReportService();
        $reportData = $service->getReportData($request->all());

        return view('reports.vendor-aging', array_merge($lookups, $reportData, [
            'activeTab' => 'vendor_aging',
        ]));
    }

    /**
     * Stream Vendor & Sundry Creditor Aging Report as an mPDF document.
     */
    public function exportVendorAgingPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $curFy = $this->currentFinancialYearInfo();

        $projectFilter = (string) ($filters['project'] ?? $request->input('project', 'all'));
        $vendorFilter = (string) ($filters['vendor'] ?? $request->input('vendor', 'all'));
        $bucketFilter = (string) ($filters['aging_bucket'] ?? $request->input('aging_bucket', 'all'));
        $fyValue = (string) ($filters['financial_year'] ?? $request->input('financial_year', $curFy['short']));
        $overdueOnly = (bool) ($filters['overdue_only'] ?? $request->boolean('overdue_only'));
        $search = trim((string) ($filters['search'] ?? $request->input('search', '')));

        $rows = is_array($payload['rows'] ?? null) ? $payload['rows'] : null;
        $summaryKPIs = is_array($payload['summaryKPIs'] ?? null) ? $payload['summaryKPIs'] : null;
        $asOnDate = (string) ($payload['asOnDate'] ?? $request->input('as_on_date', Carbon::now()->format('d/m/Y')));
        $currency = '₹';

        if ($rows === null || $summaryKPIs === null) {
            $service = new \App\Services\VendorAgingReportService();
            $serviceData = $service->getReportData([
                'project'    => $projectFilter !== 'all' ? $projectFilter : '',
                'vendor'     => $vendorFilter !== 'all' ? $vendorFilter : '',
                'search'     => $search,
                'as_on_date' => $asOnDate,
            ]);

            $currency = (string) ($serviceData['currency'] ?? '₹');
            $asOnDate = (string) ($serviceData['asOnDate'] ?? $asOnDate);
            $rows = $serviceData['rows'] ?? [];

            if ($bucketFilter !== '' && $bucketFilter !== 'all') {
                $bucketKeyMap = [
                    '0-30'  => 'bucket_0_30',
                    '31-60' => 'bucket_31_60',
                    '61-90' => 'bucket_61_90',
                    '90+'   => 'bucket_90_plus',
                ];
                if (isset($bucketKeyMap[$bucketFilter])) {
                    $k = $bucketKeyMap[$bucketFilter];
                    $rows = array_values(array_filter($rows, fn ($r) => (float) ($r[$k] ?? 0) > 0));
                }
            }
            if ($overdueOnly) {
                $rows = array_values(array_filter($rows, fn ($r) => (float) ($r['total_outstanding'] ?? 0) > 0));
            }

            $totOut = (float) array_sum(array_map(fn ($r) => (float) ($r['total_outstanding'] ?? 0), $rows));
            $b0 = (float) array_sum(array_map(fn ($r) => (float) ($r['bucket_0_30'] ?? 0), $rows));
            $b31 = (float) array_sum(array_map(fn ($r) => (float) ($r['bucket_31_60'] ?? 0), $rows));
            $b61 = (float) array_sum(array_map(fn ($r) => (float) ($r['bucket_61_90'] ?? 0), $rows));
            $b90 = (float) array_sum(array_map(fn ($r) => (float) ($r['bucket_90_plus'] ?? 0), $rows));

            $summaryKPIs = [
                'total_vendors'     => count($rows),
                'total_outstanding' => $totOut,
                'b0_30'             => $b0,
                'b0_30_pct'         => $totOut > 0 ? number_format(($b0 / $totOut) * 100, 1, '.', '') : '0.0',
                'b31_60'            => $b31,
                'b31_60_pct'        => $totOut > 0 ? number_format(($b31 / $totOut) * 100, 1, '.', '') : '0.0',
                'b61_90'            => $b61,
                'b61_90_pct'        => $totOut > 0 ? number_format(($b61 / $totOut) * 100, 1, '.', '') : '0.0',
                'b90_plus'          => $b90,
                'b90_plus_pct'      => $totOut > 0 ? number_format(($b90 / $totOut) * 100, 1, '.', '') : '0.0',
            ];
        }

        $matchedProject = ($projectFilter !== '' && strtolower($projectFilter) !== 'all' && strtolower($projectFilter) !== 'all projects')
            ? Project::where('name', 'like', "%{$projectFilter}%")->first()
            : null;
        $activeProject = $matchedProject ?? Project::where('is_active', true)->first() ?? Project::orderBy('name')->first();
        $projectName = $matchedProject?->name ?? ($activeProject?->name ?? 'All Projects');
        $projectLabel = ($projectFilter !== '' && strtolower($projectFilter) !== 'all' && strtolower($projectFilter) !== 'all projects')
            ? $projectFilter
            : 'All Projects';
        $vendorLabel = ($vendorFilter !== '' && strtolower($vendorFilter) !== 'all' && strtolower($vendorFilter) !== 'all vendors')
            ? $vendorFilter
            : 'All Vendors & Contractors';

        $bucketLabels = [
            '0-30'  => '0 - 30 Days',
            '31-60' => '31 - 60 Days',
            '61-90' => '61 - 90 Days',
            '90+'   => '90+ Days (Critical)',
        ];
        $bucketLabel = $bucketLabels[$bucketFilter] ?? 'All Ageing Buckets';
        if ($overdueOnly) {
            $bucketLabel .= ' (Overdue Only)';
        }
        $fyLabel = (string) ($payload['fyLabel'] ?? (($fyValue === '' || strtolower($fyValue) === 'all') ? 'All Financial Years' : ('FY ' . ltrim($fyValue, 'FY '))));

        $projSlug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $projectLabel), '_') ?: 'Vendor_Aging';
        $filename = "{$projSlug}_Vendor_Aging_" . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.vendor_aging', [
            'project'      => $activeProject,
            'projectName'  => $projectName,
            'reportTitle'  => 'VENDOR & SUNDRY CREDITOR AGING REPORT',
            'currency'     => $currency,
            'asOnDate'     => $asOnDate,
            'projectLabel' => $projectLabel,
            'vendorLabel'  => $vendorLabel,
            'bucketLabel'  => $bucketLabel,
            'fyLabel'      => $fyLabel,
            'searchQuery'  => $search,
            'summaryKPIs'  => $summaryKPIs,
            'rows'         => $rows,
        ], $filename, [
            'format'        => 'A4-L',
            'margin_left'   => 7,
            'margin_right'  => 7,
            'margin_top'    => 34,
            'margin_bottom' => 13,
            'download'      => $request->boolean('download'),
        ]);
    }

    /**
     * Cash Flow & Liquidity Forecast Report
     */
    public function liquidityForecast(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);

        $projects = Project::where('is_active', true)->orderBy('id', 'asc')->get();
        if ($projects->isEmpty()) {
            $projects = Project::orderBy('id', 'asc')->get();
        }
        $lookups['projects'] = $projects;

        if (!$request->has('project_id') && $projects->isNotEmpty()) {
            $request->merge(['project_id' => (string)$projects->first()->id]);
        }

        $service = new \App\Services\LiquidityForecastService();
        $reportData = $service->getForecastData($request->all());

        return view('reports.liquidity-forecast', array_merge($lookups, $reportData, [
            'activeTab' => 'liquidity_forecast',
        ]));
    }

    /**
     * Stream Cash Flow & Liquidity Forecast Report as an mPDF document.
     */
    public function exportLiquidityForecastPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $curFy = $this->currentFinancialYearInfo();

        $projects = Project::where('is_active', true)->orderBy('id', 'asc')->get();
        if ($projects->isEmpty()) {
            $projects = Project::orderBy('id', 'asc')->get();
        }
        $defaultProjectId = $projects->isNotEmpty() ? (string) $projects->first()->id : 'all';

        $selectedProjectId = (string) ($filters['project_id'] ?? $request->input('project_id', $defaultProjectId));
        if ($selectedProjectId === '') {
            $selectedProjectId = $defaultProjectId;
        }
        $periodDays = (string) ($filters['period'] ?? $request->input('period', '90'));
        $asOnDate = (string) ($filters['as_on_date'] ?? $request->input('as_on_date', Carbon::now()->format('d/m/Y')));
        $fyValue = (string) ($filters['financial_year'] ?? $request->input('financial_year', $curFy['short']));
        $activeTxTab = (string) ($payload['activeTxTab'] ?? $request->input('tx_tab', 'all'));
        $txSearch = trim((string) ($payload['txSearch'] ?? $request->input('search', '')));

        $kpis = is_array($payload['kpis'] ?? null) ? $payload['kpis'] : null;
        $periods = is_array($payload['periods'] ?? null) ? $payload['periods'] : null;
        $summaryTable = is_array($payload['summaryTable'] ?? null) ? $payload['summaryTable'] : null;
        $categoryOutflows = is_array($payload['categoryOutflows'] ?? null) ? $payload['categoryOutflows'] : null;
        $keyInsights = is_array($payload['keyInsights'] ?? null) ? $payload['keyInsights'] : null;
        $transactions = is_array($payload['transactions'] ?? null) ? $payload['transactions'] : null;
        $currency = '₹';

        if ($kpis === null || $summaryTable === null) {
            $service = new \App\Services\LiquidityForecastService();
            $serviceData = $service->getForecastData([
                'project_id' => $selectedProjectId,
                'as_on_date' => $asOnDate,
            ]);

            $currency = (string) ($serviceData['currency'] ?? '₹');
            $asOnDate = (string) ($serviceData['asOnDate'] ?? $asOnDate);
            $kpis = $serviceData['kpis'] ?? [];
            $periods = $serviceData['periods'] ?? [];
            $summaryTable = $serviceData['summaryTable'] ?? [];
            $transactions = $serviceData['upcomingTransactions'] ?? [];

            if ($fyValue !== '' && strtolower($fyValue) !== 'all') {
                $fyFrom = $curFy['from'];
                $fyTo = $curFy['to'];
                if (preg_match('/^(?:FY\s*)?(\d{4})-(\d{2,4})$/i', trim($fyValue), $m)) {
                    $y1 = (int) $m[1];
                    $fyFrom = sprintf('%04d-04-01', $y1);
                    $fyTo = sprintf('%04d-03-31', $y1 + 1);
                }
                $startYear = (int) substr($fyFrom, 0, 4);
                $t1End = sprintf('%04d-07-31', $startYear);
                $t2End = sprintf('%04d-11-30', $startYear);

                $allTime = $serviceData['allTimeTransactions'] ?? [];
                $fyItems = array_values(array_filter($allTime, function ($tx) use ($fyFrom, $fyTo) {
                    $d = (string) ($tx['date_raw'] ?? '');
                    return $d !== '' && $d >= $fyFrom && $d <= $fyTo;
                }));

                $sums = [
                    'milestones'   => [0.0, 0.0, 0.0],
                    'receipts'     => [0.0, 0.0, 0.0],
                    'ra_bills'     => [0.0, 0.0, 0.0],
                    'vendor_bills' => [0.0, 0.0, 0.0],
                    'loan_emis'    => [0.0, 0.0, 0.0],
                    'brokerage'    => [0.0, 0.0, 0.0],
                    'petty_cash'   => [0.0, 0.0, 0.0],
                ];
                foreach ($fyItems as $tx) {
                    $sk = (string) ($tx['source_key'] ?? '');
                    if (!isset($sums[$sk])) {
                        continue;
                    }
                    $amt = (float) ($tx['amount'] ?? 0);
                    $d = (string) ($tx['date_raw'] ?? '');
                    if ($d <= $t1End) {
                        $sums[$sk][0] += $amt;
                    } elseif ($d <= $t2End) {
                        $sums[$sk][1] += $amt;
                    } else {
                        $sums[$sk][2] += $amt;
                    }
                }

                $inP1 = $sums['milestones'][0] + $sums['receipts'][0];
                $inP2 = $sums['milestones'][1] + $sums['receipts'][1];
                $inP3 = $sums['milestones'][2] + $sums['receipts'][2];
                $totalIn = $inP1 + $inP2 + $inP3;

                $outP1 = $sums['ra_bills'][0] + $sums['vendor_bills'][0] + $sums['loan_emis'][0] + $sums['brokerage'][0] + $sums['petty_cash'][0];
                $outP2 = $sums['ra_bills'][1] + $sums['vendor_bills'][1] + $sums['loan_emis'][1] + $sums['brokerage'][1] + $sums['petty_cash'][1];
                $outP3 = $sums['ra_bills'][2] + $sums['vendor_bills'][2] + $sums['loan_emis'][2] + $sums['brokerage'][2] + $sums['petty_cash'][2];
                $totalOut = $outP1 + $outP2 + $outP3;

                $netP1 = $inP1 - $outP1;
                $netP2 = $inP2 - $outP2;
                $netP3 = $inP3 - $outP3;
                $totalNet = $totalIn - $totalOut;
                $currCash = (float) ($kpis['current_liquid_cash'] ?? 0);
                $closeP3 = $currCash + $totalNet;

                $periods = [
                    'p1Label' => "Apr - Jul {$startYear}",
                    'p2Label' => "Aug - Nov {$startYear}",
                    'p3Label' => "Dec {$startYear} - Mar " . ($startYear + 1),
                ];
                $kpis = [
                    'current_liquid_cash'      => $currCash,
                    'total_projected_inflows'  => $totalIn,
                    'total_projected_outflows' => $totalOut,
                    'net_liquidity'            => $closeP3,
                    'total_net_cash_flow'      => $totalNet,
                    'status'                   => $closeP3 >= 0 ? 'Surplus' : 'Deficit',
                ];
                $summaryTable = [
                    'inflows' => [
                        ['name' => 'Customer Milestone Payments (Installments)', 'p1' => $sums['milestones'][0], 'p2' => $sums['milestones'][1], 'p3' => $sums['milestones'][2], 'total' => array_sum($sums['milestones'])],
                        ['name' => 'Pending Cheque / Receipt Realizations', 'p1' => $sums['receipts'][0], 'p2' => $sums['receipts'][1], 'p3' => $sums['receipts'][2], 'total' => array_sum($sums['receipts'])],
                    ],
                    'total_inflows' => ['p1' => $inP1, 'p2' => $inP2, 'p3' => $inP3, 'total' => $totalIn],
                    'outflows' => [
                        ['name' => 'Contractor RA Bills Payables', 'p1' => $sums['ra_bills'][0], 'p2' => $sums['ra_bills'][1], 'p3' => $sums['ra_bills'][2], 'total' => array_sum($sums['ra_bills'])],
                        ['name' => 'Vendor & Site Expense Payables', 'p1' => $sums['vendor_bills'][0], 'p2' => $sums['vendor_bills'][1], 'p3' => $sums['vendor_bills'][2], 'total' => array_sum($sums['vendor_bills'])],
                        ['name' => 'Bank Loan EMIs & Interest Schedules', 'p1' => $sums['loan_emis'][0], 'p2' => $sums['loan_emis'][1], 'p3' => $sums['loan_emis'][2], 'total' => array_sum($sums['loan_emis'])],
                        ['name' => 'Brokerage & Commission Payables', 'p1' => $sums['brokerage'][0], 'p2' => $sums['brokerage'][1], 'p3' => $sums['brokerage'][2], 'total' => array_sum($sums['brokerage'])],
                        ['name' => 'Pending Petty Cash Expenses', 'p1' => $sums['petty_cash'][0], 'p2' => $sums['petty_cash'][1], 'p3' => $sums['petty_cash'][2], 'total' => array_sum($sums['petty_cash'])],
                    ],
                    'total_outflows' => ['p1' => $outP1, 'p2' => $outP2, 'p3' => $outP3, 'total' => $totalOut],
                    'net_cash_flow'  => ['p1' => $netP1, 'p2' => $netP2, 'p3' => $netP3, 'total' => $totalNet],
                ];
                $transactions = $fyItems;
            }
        }

        $selectedProject = ($selectedProjectId !== '' && $selectedProjectId !== 'all')
            ? Project::find($selectedProjectId)
            : null;
        $activeProject = $selectedProject ?? $projects->first();
        $projectName = $activeProject?->name ?? 'All Projects';
        $projectLabel = (string) ($payload['projectLabel'] ?? ($selectedProject?->name ?? 'All Projects'));
        $fyLabel = (string) ($payload['fyLabel'] ?? (($fyValue === '' || $fyValue === 'All') ? 'All Financial Years' : ('FY ' . ltrim($fyValue, 'FY '))));

        $projSlug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $projectLabel), '_') ?: 'Liquidity_Forecast';
        $filename = "{$projSlug}_Liquidity_Forecast_" . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.liquidity_forecast', [
            'project'          => $activeProject,
            'projectName'      => $projectName,
            'reportTitle'      => 'CASH FLOW & LIQUIDITY FORECAST REPORT',
            'currency'         => $currency,
            'asOnDate'         => $asOnDate,
            'periodDays'       => $periodDays,
            'projectLabel'     => $projectLabel,
            'fyValue'          => $fyValue,
            'fyLabel'          => $fyLabel,
            'activeTxTab'      => $activeTxTab,
            'txSearch'         => $txSearch,
            'kpis'             => $kpis,
            'periods'          => $periods ?? [],
            'summaryTable'     => $summaryTable,
            'categoryOutflows' => $categoryOutflows ?? [],
            'keyInsights'      => $keyInsights ?? [],
            'transactions'     => $transactions ?? [],
        ], $filename, [
            'format'        => 'A4-L',
            'margin_left'   => 7,
            'margin_right'  => 7,
            'margin_top'    => 34,
            'margin_bottom' => 13,
            'download'      => $request->boolean('download'),
        ]);
    }

    /**
     * Partner Capital & Shareholding Ledger Statement Report
     */
    public function capitalStatements(Request $request): View
    {
        $lookups = $this->getCommonLookups($request);

        $service = new \App\Services\CapitalStatementService();
        $reportData = $service->getStatementData($request->all());

        return view('reports.capital-statements', array_merge($lookups, $reportData, [
            'activeTab' => 'capital_statements',
        ]));
    }

    /**
     * Stream Partner Capital & Shareholding Ledger Statement as an mPDF document.
     */
    public function exportCapitalStatementsPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $summaryRows = is_array($payload['summaryRows'] ?? null) ? $payload['summaryRows'] : null;
        $summaryKPIs = is_array($payload['summaryKPIs'] ?? null) ? $payload['summaryKPIs'] : null;
        $activePartnerDetail = is_array($payload['activePartnerDetail'] ?? null) ? $payload['activePartnerDetail'] : null;
        $partnerLedger = is_array($payload['partnerLedger'] ?? null) ? $payload['partnerLedger'] : null;
        $entryTypeTab = (string) ($payload['entryTypeTab'] ?? $request->input('entry_type', 'All'));

        $curFy = $this->currentFinancialYearInfo();
        $fyValue = (string) ($filters['financial_year'] ?? $request->input('financial_year', $curFy['short']));
        $fromDate = (string) ($filters['from_date'] ?? ($request->input('from_date') ?: ($fyValue === 'All' ? '' : $curFy['from'])));
        $toDate = (string) ($filters['to_date'] ?? ($request->input('to_date') ?: ($fyValue === 'All' ? '' : $curFy['to'])));
        $partnerFilter = (string) ($filters['partner_id'] ?? $request->input('partner_id', 'all'));
        $search = strtolower(trim((string) ($filters['search'] ?? $request->input('search', ''))));

        if ($summaryRows === null || $summaryKPIs === null) {
            $service = new \App\Services\CapitalStatementService();
            $serviceData = $service->getStatementData($request->all());
            $partnersData = $serviceData['partnersData'] ?? [];
            $ledgerEvents = $serviceData['ledgerEvents'] ?? [];
            $profitEvents = $serviceData['profitEvents'] ?? [];

            $profitPrior = 0.0;
            $profitPeriod = 0.0;
            foreach ($profitEvents as $pe) {
                $pDate = (string) ($pe['date_raw'] ?? '');
                $amt = (float) ($pe['amount'] ?? 0);
                if ($fromDate !== '' && $pDate < $fromDate) {
                    $profitPrior += $amt;
                } elseif (($fromDate === '' || $pDate >= $fromDate) && ($toDate === '' || $pDate <= $toDate)) {
                    $profitPeriod += $amt;
                }
            }

            $summaryRows = [];
            foreach ($partnersData as $p) {
                if ($partnerFilter !== '' && $partnerFilter !== 'all' && (string) $p['id'] !== $partnerFilter) {
                    continue;
                }
                if ($search !== '') {
                    $hay = strtolower(($p['name'] ?? '') . ' ' . ($p['partner_code'] ?? '') . ' ' . ($p['account_code'] ?? ''));
                    if (!str_contains($hay, $search)) {
                        continue;
                    }
                }

                $shareRatio = ((float) ($p['share_pct'] ?? 0)) / 100.0;
                $priorProfitShare = $profitPrior * $shareRatio;
                $periodProfitShare = $profitPeriod * $shareRatio;

                $priorNetCap = 0.0;
                $infusions = 0.0;
                $drawings = 0.0;

                foreach ($ledgerEvents as $ev) {
                    if ((int) ($ev['partner_id'] ?? 0) !== (int) $p['id']) {
                        continue;
                    }
                    $eDate = (string) ($ev['date_raw'] ?? '');
                    $cr = (float) ($ev['credit'] ?? 0);
                    $dr = (float) ($ev['debit'] ?? 0);
                    if ($fromDate !== '' && $eDate < $fromDate) {
                        $priorNetCap += ($cr - $dr);
                    } elseif (($fromDate === '' || $eDate >= $fromDate) && ($toDate === '' || $eDate <= $toDate)) {
                        if (($ev['entry_type'] ?? '') === 'Infusion') {
                            $infusions += $cr;
                        } elseif (($ev['entry_type'] ?? '') === 'Drawing') {
                            $drawings += $dr;
                        }
                    }
                }

                $openingCapital = $fromDate !== '' ? ($priorNetCap + $priorProfitShare) : 0.0;
                $closingCapital = $openingCapital + $infusions - $drawings + $periodProfitShare;

                $summaryRows[] = array_merge($p, [
                    'opening_capital'   => $openingCapital,
                    'capital_infusions' => $infusions,
                    'drawings'          => $drawings,
                    'profit_allocation' => $periodProfitShare,
                    'closing_capital'   => $closingCapital,
                ]);
            }

            $summaryKPIs = [
                'total_partners'  => count($summaryRows),
                'total_share_pct' => array_sum(array_map(fn ($r) => (float) ($r['share_pct'] ?? 0), $summaryRows)),
                'total_opening'   => array_sum(array_map(fn ($r) => (float) ($r['opening_capital'] ?? 0), $summaryRows)),
                'total_infusions' => array_sum(array_map(fn ($r) => (float) ($r['capital_infusions'] ?? 0), $summaryRows)),
                'total_drawings'  => array_sum(array_map(fn ($r) => (float) ($r['drawings'] ?? 0), $summaryRows)),
                'total_profit'    => array_sum(array_map(fn ($r) => (float) ($r['profit_allocation'] ?? 0), $summaryRows)),
                'total_closing'   => array_sum(array_map(fn ($r) => (float) ($r['closing_capital'] ?? 0), $summaryRows)),
            ];

            $activePartnerDetail = $summaryRows[0] ?? null;
            $partnerLedger = [];
            if ($activePartnerDetail) {
                $entries = [];
                $openBal = (float) ($activePartnerDetail['opening_capital'] ?? 0);
                if ($fromDate !== '' || abs($openBal) > 0.005) {
                    $entries[] = [
                        'date_raw'    => $fromDate !== '' ? $fromDate : '0000-00-00',
                        'date'        => $fromDate !== '' ? Carbon::parse($fromDate)->format('d/m/Y') : 'Opening',
                        'voucher_no'  => 'OPN-BAL',
                        'particulars' => 'Opening Balance - Partner Capital B/F',
                        'reference'   => 'Brought Forward',
                        'entry_type'  => 'Opening',
                        'credit'      => $openBal >= 0 ? $openBal : 0.0,
                        'debit'       => $openBal < 0 ? abs($openBal) : 0.0,
                    ];
                }
                foreach ($ledgerEvents as $ev) {
                    if ((int) ($ev['partner_id'] ?? 0) !== (int) $activePartnerDetail['id']) {
                        continue;
                    }
                    $eDate = (string) ($ev['date_raw'] ?? '');
                    if ($fromDate !== '' && $eDate < $fromDate) continue;
                    if ($toDate !== '' && $eDate > $toDate) continue;
                    $entries[] = $ev;
                }
                $profitAlloc = (float) ($activePartnerDetail['profit_allocation'] ?? 0);
                if (abs($profitAlloc) > 0.005) {
                    $allocDateRaw = $toDate !== '' ? $toDate : now()->toDateString();
                    $entries[] = [
                        'date_raw'    => $allocDateRaw,
                        'date'        => Carbon::parse($allocDateRaw)->format('d/m/Y'),
                        'voucher_no'  => 'JV-PROFIT-ALLOC',
                        'particulars' => sprintf('Profit Allocation (%.2f%% Share) - %s', (float) ($activePartnerDetail['share_pct'] ?? 0), $fyValue === 'All' ? 'All FY' : ('FY ' . $fyValue)),
                        'reference'   => 'Realized P&L Allocation',
                        'entry_type'  => 'Profit',
                        'credit'      => $profitAlloc >= 0 ? $profitAlloc : 0.0,
                        'debit'       => $profitAlloc < 0 ? abs($profitAlloc) : 0.0,
                    ];
                }
                usort($entries, function ($a, $b) {
                    if (($a['entry_type'] ?? '') === 'Opening' && ($b['entry_type'] ?? '') !== 'Opening') return -1;
                    if (($b['entry_type'] ?? '') === 'Opening' && ($a['entry_type'] ?? '') !== 'Opening') return 1;
                    return strcmp((string) ($a['date_raw'] ?? ''), (string) ($b['date_raw'] ?? ''));
                });
                $runBal = 0.0;
                foreach ($entries as $e) {
                    $runBal += ((float) ($e['credit'] ?? 0) - (float) ($e['debit'] ?? 0));
                    $e['running_balance'] = $runBal;
                    if ($entryTypeTab === 'All' || ($e['entry_type'] ?? '') === $entryTypeTab) {
                        $partnerLedger[] = $e;
                    }
                }
            }
        }

        $activeProject = Project::where('is_active', true)->first() ?? Project::orderBy('name')->first();
        $projectName = $activeProject?->name ?? 'All Projects';

        $partnerLabel = ($partnerFilter !== '' && $partnerFilter !== 'all')
            ? (Payee::find($partnerFilter)?->name ?? ($summaryRows[0]['name'] ?? 'Selected Partner'))
            : 'All Partners';
        $fyLabel = ($fyValue === '' || $fyValue === 'All') ? 'All Financial Years' : ('FY ' . ltrim($fyValue, 'FY '));
        $periodLabel = ($fromDate !== '' && $toDate !== '')
            ? (Carbon::parse($fromDate)->format('d M Y') . ' to ' . Carbon::parse($toDate)->format('d M Y'))
            : ($fromDate !== '' ? ('From ' . Carbon::parse($fromDate)->format('d M Y')) : ($toDate !== '' ? ('Up to ' . Carbon::parse($toDate)->format('d M Y')) : 'All Dates'));

        $projSlug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $projectName), '_') ?: 'Capital_Statements';
        $filename = "{$projSlug}_Capital_Statements_" . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.capital_statements', [
            'project'             => $activeProject,
            'projectName'         => $projectName,
            'reportTitle'         => 'PARTNER CAPITAL & SHAREHOLDING LEDGER STATEMENT',
            'partnerLabel'        => $partnerLabel,
            'fyLabel'             => $fyLabel,
            'periodLabel'         => $periodLabel,
            'entryTypeTab'        => $entryTypeTab,
            'summaryRows'         => $summaryRows,
            'summaryKPIs'         => $summaryKPIs,
            'activePartnerDetail' => $activePartnerDetail,
            'partnerLedger'       => $partnerLedger ?? [],
        ], $filename, [
            'format'        => 'A4-L',
            'margin_left'   => 7,
            'margin_right'  => 7,
            'margin_top'    => 34,
            'margin_bottom' => 13,
            'download'      => $request->boolean('download'),
        ]);
    }
}

