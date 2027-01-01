<?php
namespace App\Http\Controllers;
use App\Models\Sale;
use App\Models\SaleUnit;
use App\Models\SaleStatusLog;
use App\Models\Receipt;
use App\Models\Brokerage;
use App\Models\Broker;
use App\Models\Employee;
use App\Models\MarketingUnitAssignment;
use App\Models\Project;
use App\Models\Unit;
use App\Models\Customer;
use App\Models\Partner;
use App\Models\CustomerInstallment;
use App\Models\Bank;
use App\Models\UnitType;
use App\Models\PaymentMode;
use App\Models\JournalVoucher;
use App\Models\JournalEntry;
use App\Models\ChartOfAccount;
use App\Models\VoucherType;
use App\Models\CompanyBankAccount;
use App\Models\LockInPeriod;
use App\Models\Voucher;
use App\Services\PdfExportService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
class SalesController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $projectsList = Project::orderBy('name')->get();
        if (!$request->ajax() && !$request->wantsJson() && !$request->has('project_id') && !$request->filled('project_id') && $projectsList->isNotEmpty()) {
            $defaultProject = $projectsList->firstWhere('is_active', true) ?? $projectsList->first();
            $request->merge(['project_id' => (string) $defaultProject->id]);
        }

        if ($request->wantsJson() || $request->ajax()) {
            $query = $this->buildSalesQuery($request);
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
                                'payment_mode'   => $refData['payment_mode'] ?? null,
                                'reference_no'   => $refData['reference_no'] ?? null,
                                'bank_name'      => $bank ? $bank->bank_name . ($bank->account_number ? ' (' . $bank->account_number . ')' : '') : null,
                                'remarks'        => $refData['remarks'] ?? null,
                                'processed_by'   => $v->created_by ? ($userNames[$v->created_by] ?? null) : null,
                            ];
                        }
                    }
                }
            }

            $sales = $query->orderByDesc('created_at')->get()->map(function ($sale) use ($refundsPaidBySale, $refundPaymentsBySale) {
                $sale->refund_paid = $refundsPaidBySale[$sale->id] ?? 0.00;
                $sale->refund_payments = $refundPaymentsBySale[$sale->id] ?? [];
                $sale->setAttribute('edit_restriction', $this->getFinancialEditRestriction($sale));
                return $sale;
            });

            $existingRefs = [];
            foreach ($postedVouchers as $v) {
                $rawRef = trim((string) ($v->reference_no ?? ''));
                $refData = json_decode($rawRef, true);
                if (is_array($refData)) {
                    $innerRef = trim((string) ($refData['reference_no'] ?? ''));
                    if ($innerRef !== '') {
                        $norm = strtolower($innerRef);
                        $existingRefs[$norm] = $norm;
                    }
                } elseif ($rawRef !== '') {
                    $norm = strtolower($rawRef);
                    $existingRefs[$norm] = $norm;
                }
            }
            $receiptRefs = DB::table('receipts')
                ->whereNotNull('reference_no')
                ->where('reference_no', '!=', '')
                ->pluck('reference_no');
            foreach ($receiptRefs as $rRef) {
                $t = trim((string) $rRef);
                if ($t !== '') {
                    $norm = strtolower($t);
                    $existingRefs[$norm] = $norm;
                }
            }

            return response()->json([
                'sales' => $sales,
                'existing_reference_nos' => array_values($existingRefs),
            ]);
        }

        $financialYear = $request->input('financial_year');
        $dateFrom = $request->input('date_from') ?: $request->input('from_date');
        $dateTo = $request->input('date_to') ?: $request->input('to_date');
        $selectedProjectId = $request->project_id ?: ($projectsList->first()?->id ?? null);
        $selectedProject = $selectedProjectId ? Project::find($selectedProjectId) : $projectsList->first();

        $salesListQuery = Sale::with([
            'customer', 
            'unit.unitType', 
            'unit.floor', 
            'project', 
            'broker', 
            'marketingEmployee:id,employee_id,name,designation',
            'saleUnits.unit.unitType', 
            'saleUnits.unit.floor',
            'saleUnits.marketingEmployee:id,employee_id,name,designation',
            'extraWorks',
            'receipts',
            'customerInstallments'
        ])->where('status', 'active');

        if ($selectedProject) {
            $salesListQuery->where('project_id', $selectedProject->id);
        }

        if ($financialYear && $financialYear !== 'All' && $financialYear !== 'Custom') {
            $fyClean = str_replace('FY ', '', $financialYear);
            $parts = explode('-', $fyClean);
            if (count($parts) === 2) {
                $startYear = (int)$parts[0];
                $endYear = (int)$parts[1];
                if ($startYear < 100) $startYear += 2000;
                if ($endYear < 100) $endYear += 2000;
                $salesListQuery->whereDate('sale_date', '>=', sprintf('%04d-04-01', $startYear))
                               ->whereDate('sale_date', '<=', sprintf('%04d-03-31', $endYear));
            }
        } elseif ($dateFrom || $dateTo) {
            if ($dateFrom) $salesListQuery->whereDate('sale_date', '>=', $dateFrom);
            if ($dateTo) $salesListQuery->whereDate('sale_date', '<=', $dateTo);
        }

        $salesList = $salesListQuery->orderByDesc('sale_date')->get();

        return view('sales.index', [
            'projects' => $projectsList,
            'project' => $selectedProject,
            'salesList' => $salesList,
            'initialSalesData' => [],
            'customers' => Customer::orderBy('name')->get(),
            'brokers' => Broker::orderBy('name')->get(),
            'bankAccounts' => Bank::where('status', 'active')->orderBy('bank_name')->get(),
            'companyBankAccounts' => CompanyBankAccount::where('status', 'active')->orderBy('bank_name')->get(),
            'unitTypes' => UnitType::where('is_active', true)->orderBy('name')->get(),
            'paymentModes' => PaymentMode::where('status', 'active')->orderBy('name')->get(),
            'marketingEmployees' => $this->getMarketingEmployees(),
        ]);
    }
    private function buildSalesQuery(Request $request)
    {
        $query = Sale::with([
            'project',
            'unit.unitType',
            'unit.floor',
            'customer',
            'broker',
            'marketingEmployee:id,employee_id,name,designation',
            'receipts',
            'customerInstallments',
            'saleUnits.unit.floor',
            'saleUnits.unit.unitType',
            'saleUnits.marketingEmployee:id,employee_id,name,designation',
            'extraWorks',
            'statusLogs',
        ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('sale_number', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $isReturnExchange = in_array($request->tab, ['exchange', 'sale-return', 'returns', 'cancellations']);
        if ($request->filled('project_id') && !$isReturnExchange) {
            $query->where('project_id', $request->project_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->where('status', '!=', 'inactive');
        }

        $financialYear = $request->input('financial_year');
        $dateFrom = $request->input('date_from') ?: $request->input('from_date');
        $dateTo = $request->input('date_to') ?: $request->input('to_date');

        if ($financialYear && $financialYear !== 'All' && $financialYear !== 'Custom') {
            $fyClean = str_replace('FY ', '', $financialYear);
            $parts = explode('-', $fyClean);
            if (count($parts) === 2) {
                $startYear = (int) $parts[0];
                $endYear = (int) $parts[1];
                if ($startYear < 100) $startYear += 2000;
                if ($endYear < 100) $endYear += 2000;
                $query->whereDate('sale_date', '>=', sprintf('%04d-04-01', $startYear))
                      ->whereDate('sale_date', '<=', sprintf('%04d-03-31', $endYear));
            }
        } elseif ($dateFrom || $dateTo) {
            if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
                $dateTo = $dateFrom;
            }
            if ($dateFrom) {
                $query->whereDate('sale_date', '>=', $dateFrom);
            }
            if ($dateTo) {
                $query->whereDate('sale_date', '<=', $dateTo);
            }
        }

        return $query;
    }

    public function exportPdf(Request $request, PdfExportService $pdf): Response
    {
        $salesQuery = $this->buildSalesQuery($request);
        if (!$request->filled('status')) {
            // Match Sale Report Excel's active-sales scope when no status filter is chosen
            $salesQuery->where('status', 'active');
        }
        $salesList = $salesQuery->orderByDesc('sale_date')->get();

        $project = $request->filled('project_id') ? Project::find($request->project_id) : null;
        $projectName = $project?->name ?? 'All Projects';

        $filterParts = [];
        if ($request->filled('status')) {
            $filterParts[] = 'Status: ' . ucfirst((string) $request->status);
        }
        $fy = (string) $request->input('financial_year', '');
        $from = (string) ($request->input('date_from') ?: $request->input('from_date') ?: '');
        $to = (string) ($request->input('date_to') ?: $request->input('to_date') ?: '');
        if ($fy !== '' && $fy !== 'All' && $fy !== 'Custom') {
            $filterParts[] = 'Period: FY ' . str_replace('FY ', '', $fy);
        } elseif ($from !== '' || $to !== '') {
            $filterParts[] = 'Period: ' . ($from ?: 'Start') . ' to ' . ($to ?: 'Present');
        }
        if ($request->filled('search')) {
            $filterParts[] = 'Search: ' . $request->search;
        }
        $filterParts[] = 'Total Sales: ' . $salesList->count();

        $projSlug = preg_replace('/[^A-Za-z0-9]+/', '_', $projectName);
        $projSlug = trim((string) $projSlug, '_') ?: 'All_Projects';
        $filename = "{$projSlug}_Sale_Report_" . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.sales_register', [
            'salesList' => $salesList,
            'project' => $project,
            'reportTitle' => 'SALE REPORT',
            'projectName' => $project?->name ?? 'All Projects',
            'filterSummary' => implode('  |  ', $filterParts),
        ], $filename, [
            'format' => 'A3-L',
            'margin_left' => 6,
            'margin_right' => 6,
            'margin_top' => 34,
            'margin_bottom' => 12,
            'download' => $request->boolean('download'),
        ]);
    }

    public function downloadSalePdf(int $id, Request $request, PdfExportService $pdf): Response
    {
        $sale = Sale::with([
            'project',
            'unit.unitType',
            'unit.floor',
            'customer',
            'broker',
            'saleUnits.unit.floor',
            'saleUnits.unit.unitType',
            'extraWorks',
            'receipts',
            'customerInstallments',
        ])->findOrFail($id);

        $projectName = $sale->project?->name ?? 'Project';
        $saleSlug = preg_replace('/[^A-Za-z0-9\-]+/', '_', (string) ($sale->sale_number ?: 'Sale_' . $sale->id));
        $saleSlug = trim((string) $saleSlug, '_') ?: ('Sale_' . $sale->id);
        $filename = "{$saleSlug}_Sale_Statement_" . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.sale_detail', [
            'sale' => $sale,
            'project' => $sale->project,
            'reportTitle' => 'SALE STATEMENT',
            'projectName' => $projectName,
            'filterSummary' => 'Sale No: ' . $sale->sale_number . '  |  Customer: ' . ($sale->customer?->name ?? 'N/A'),
        ], $filename, [
            'format' => 'A4',
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 34,
            'margin_bottom' => 13,
            'download' => $request->boolean('inline') ? false : true,
        ]);
    }

    public function salesExcelTable(Request $request): View
    {
        $projectId = $request->project_id ?: $request->project;
        $project = $projectId ? Project::find($projectId) : Project::first();

        $query = Sale::with([
            'customer', 
            'unit.unitType', 
            'unit.floor', 
            'project', 
            'broker', 
            'marketingEmployee:id,employee_id,name,designation',
            'saleUnits.unit.unitType', 
            'saleUnits.unit.floor',
            'saleUnits.marketingEmployee:id,employee_id,name,designation',
            'extraWorks',
            'receipts',
            'customerInstallments'
        ])->where('status', 'active');

        if ($project) {
            $query->where('project_id', $project->id);
        }

        $financialYear = $request->input('financial_year');
        $dateFrom = $request->input('date_from') ?: $request->input('from_date');
        $dateTo = $request->input('date_to') ?: $request->input('to_date');

        if ($financialYear && $financialYear !== 'All' && $financialYear !== 'Custom') {
            $fyClean = str_replace('FY ', '', $financialYear);
            $parts = explode('-', $fyClean);
            if (count($parts) === 2) {
                $startYear = (int)$parts[0];
                $endYear = (int)$parts[1];
                if ($startYear < 100) $startYear += 2000;
                if ($endYear < 100) $endYear += 2000;
                $query->whereDate('sale_date', '>=', sprintf('%04d-04-01', $startYear))
                      ->whereDate('sale_date', '<=', sprintf('%04d-03-31', $endYear));
            }
        } elseif ($dateFrom || $dateTo) {
            if ($dateFrom) $query->whereDate('sale_date', '>=', $dateFrom);
            if ($dateTo) $query->whereDate('sale_date', '<=', $dateTo);
        }

        $salesList = $query->orderByDesc('sale_date')->get();

        return view('partials.sales_excel_table', [
            'project' => $project,
            'salesList' => $salesList
        ]);
    }
    public function availableUnits(int $projectId): JsonResponse
    {
        $unitModels = Unit::where('project_id', $projectId)
            ->where('status', 'available')
            ->where('is_active', true)
            ->with(['floor', 'unitType'])
            ->get()
            ->sortBy([
                fn($a, $b) => ($a->floor?->floor_number ?? 0) <=> ($b->floor?->floor_number ?? 0),
                fn($a, $b) => strnatcmp($a->door_no ?? '', $b->door_no ?? ''),
            ])
            ->values();

        $assignmentsByUnit = MarketingUnitAssignment::with('employee:id,employee_id,name,designation,commission_type,commission_rate')
            ->whereIn('unit_id', $unitModels->pluck('id'))
            ->get()
            ->keyBy('unit_id');

        $units = $unitModels
            ->map(function ($unit) use ($assignmentsByUnit) {
                $assignment = $assignmentsByUnit->get($unit->id);
                return [
                    'id'                        => $unit->id,
                    'door_no'                   => $unit->door_no,
                    'floor_name'                => $unit->floor?->name ?? '',
                    'floor_number'              => (int)($unit->floor?->floor_number ?? 0),
                    'built_up_area'             => $unit->built_up_area,
                    'expected_rate_per_sqft'    => $unit->expected_rate_per_sqft,
                    'expected_sale_amount'      => $unit->expected_sale_amount,
                    'unit_type_id'              => $unit->unit_type_id,
                    'unit_type_name'            => $unit->unitType?->name ?? '',
                    'unit_type_category'        => $unit->unitType?->category ?? '',
                    'gst_behavior'              => $unit->gst_behavior ?? 'none',
                    'marketing_employee_id'     => $assignment?->employee_id,
                    'marketing_employee_name'   => $assignment?->employee?->name,
                    'marketing_employee_code'   => $assignment?->employee?->employee_id,
                    'marketing_commission_type' => $assignment?->commission_type,
                    'marketing_commission_rate' => $assignment ? (float) $assignment->commission_rate : null,
                ];
            })
            ->values();
        $unitTypes = UnitType::where('project_id', $projectId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'category']);

        return response()->json([
            'units'     => $units,
            'unitTypes' => $unitTypes
        ]);
    }
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_id'             => ['required', 'exists:projects,id'],
            'customer_id'            => ['required', 'exists:customers,id'],
            'agreement_date'         => ['required', 'date'],
            'registration_date'      => ['nullable', 'date'],
            'broker_involved'        => ['nullable', 'boolean'],
            'broker_id'              => ['nullable', 'required_if:broker_involved,true', 'exists:brokers,id'],
            'brokerage_status'       => ['nullable', Rule::in(['pending', 'partial', 'paid'])],
            'initial_payment_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_mode'           => ['nullable', 'string'],
            'reference_no'           => ['nullable', 'string'],
            'bank_id'                => ['nullable', 'exists:banks,id'],
            'initial_payment_date'   => ['nullable', 'date'],
            'payment_plan'           => ['required', Rule::in(['lump_sum', 'emi'])],
            'emi_installment_count'  => ['nullable', 'required_if:payment_plan,emi', 'integer', 'min:1'],
            'emi_frequency'          => ['nullable', 'required_if:payment_plan,emi', Rule::in(['monthly', 'quarterly'])],
            'first_installment_date' => ['nullable', 'required_if:payment_plan,emi', 'date'],
            'notes'                  => ['nullable', 'string'],
            'units'                  => ['required', 'array', 'min:1'],
            'units.*.unit_id'        => ['required', 'exists:hindustan_units,id'],
            'units.*.wing'           => ['nullable', 'string'],
            'units.*.rate_per_sqft'  => ['nullable', 'numeric', 'min:0'],
            'units.*.sale_rate_per_sqft' => ['nullable', 'numeric', 'min:0'],
            'units.*.sale_amount'    => ['required', 'numeric', 'min:0'],
            'units.*.gst_percentage' => ['nullable', 'numeric', 'min:0'],
            'units.*.gst_amount'     => ['nullable', 'numeric', 'min:0'],
            'units.*.marketing_employee_id'     => ['nullable', 'integer', 'exists:employees,id'],
            'units.*.marketing_commission_type' => ['nullable', Rule::in(['percentage', 'fixed'])],
            'units.*.marketing_commission_rate' => ['nullable', 'numeric', 'min:0'],
            'broker_involved'        => ['nullable', 'boolean'],
            'broker_id'              => ['nullable', 'required_if:broker_involved,true', 'exists:brokers,id'],
            'brokerage_type'         => ['nullable', Rule::in(['percentage', 'fixed'])],
            'brokerage_value'        => ['nullable', 'numeric', 'min:0'],
            'brokerage_status'       => ['nullable', Rule::in(['pending', 'paid'])],
            'extra_works'            => ['nullable', 'array'],
            'extra_works.*.description' => ['required', 'string'],
            'extra_works.*.amount'      => ['required', 'numeric', 'min:0'],
            'extra_works.*.gst_type'    => ['required', Rule::in(['exclusive', 'inclusive', 'none'])],
            'extra_works.*.gst_percentage' => ['nullable', 'numeric', 'min:0'],
            'broker_involved'        => ['nullable', 'boolean'],
            'broker_id'              => ['nullable', 'required_if:broker_involved,true', 'exists:brokers,id'],
            'brokerage_type'         => ['nullable', Rule::in(['percentage', 'fixed'])],
            'brokerage_value'        => ['nullable', 'numeric', 'min:0'],
            'brokerage_status'       => ['nullable', Rule::in(['pending', 'paid'])],
            'final_discount'         => ['nullable', 'numeric', 'min:0'],
            'extra_works'            => ['nullable', 'array'],
            'extra_works.*.description' => ['required', 'string'],
            'extra_works.*.amount'      => ['required', 'numeric', 'min:0'],
            'extra_works.*.gst_type'    => ['required', Rule::in(['exclusive', 'inclusive', 'none'])],
            'extra_works.*.gst_percentage' => ['required', 'numeric', 'min:0'],
        ]);

        return DB::transaction(function () use ($validated) {
            LockInPeriod::assertDateUnlocked($validated['agreement_date'], 'Sale Booking', 'financial');
            if (!empty($validated['initial_payment_date']) && (float) ($validated['initial_payment_amount'] ?? 0) > 0) {
                LockInPeriod::assertDateUnlocked($validated['initial_payment_date'], 'Initial Receipt', 'financial');
            }
            $unitsData = $validated['units'];
            // Compute aggregated totals
            $totalSaleAmount = 0.0;
            $totalGstAmount = 0.0;
            $totalBaseAmount = 0.0;
            $totalContractAmount = 0.0;
            $totalBrokerageAmount = 0.0;
            $processedUnits = [];
            $extraWorksData = $validated['extra_works'] ?? [];
            $processedExtraWorks = [];
            foreach ($extraWorksData as $ewItem) {
                $ewAmount = (float)$ewItem['amount'];
                $ewGstPct = isset($ewItem['gst_percentage']) && $ewItem['gst_percentage'] !== '' ? (float)$ewItem['gst_percentage'] : 0.0;
                $ewGstType = $ewItem['gst_type'] ?? 'none';
                $ewGstAmount = 0.0;
                $ewLineTotal = 0.0;
                if ($ewGstType === 'exclusive') {
                    $ewGstAmount = round($ewAmount * ($ewGstPct / 100), 2);
                    $ewLineTotal = round($ewAmount + $ewGstAmount, 2);
                } elseif ($ewGstType === 'inclusive') {
                    $base = $ewAmount / (1 + ($ewGstPct / 100));
                    $ewGstAmount = round($ewAmount - $base, 2);
                    $ewLineTotal = round($ewAmount, 2);
                    $ewAmount = round($base, 2);
                } else {
                    $ewGstAmount = 0.0;
                    $ewLineTotal = round($ewAmount, 2);
                }
                $processedExtraWorks[] = [
                    'description' => $ewItem['description'],
                    'amount' => $ewAmount,
                    'gst_type' => $ewGstType,
                    'gst_percentage' => $ewGstPct,
                    'gst_amount' => $ewGstAmount,
                    'line_total' => $ewLineTotal,
                ];
                $totalSaleAmount += $ewAmount;
                $totalGstAmount += $ewGstAmount;
                $totalBaseAmount += $ewAmount;
                $totalContractAmount += $ewLineTotal;
            }
            foreach ($unitsData as $item) {
                $unitModel = Unit::findOrFail($item['unit_id']);
                $area = (float)$unitModel->built_up_area ?: 1.0;
                $isUnitParking = $unitModel->unitType && (strtolower($unitModel->unitType->name) === 'parking' || strtolower($unitModel->unitType->category) === 'parking');
                $expectedRate = (float)($item['rate_per_sqft'] ?? $item['expected_rate_per_sqft'] ?? $unitModel->expected_rate_per_sqft ?? 0.0);
                $saleRate = (float)($item['sale_rate_per_sqft'] ?? $item['rate_per_sqft'] ?? 0.0);
                $rate = $isUnitParking ? 0.0 : ($saleRate > 0 ? $saleRate : $expectedRate);
                $amount = (float)$item['sale_amount'];
                $inputGstPct = isset($item['gst_percentage']) && $item['gst_percentage'] !== '' ? (float)$item['gst_percentage'] : null;
                $inputGstAmount = isset($item['gst_amount']) && $item['gst_amount'] !== '' ? (float)$item['gst_amount'] : null;

                $gstAmount = 0.0;
                $gstPct = 0.0;

                if ($inputGstAmount !== null && $inputGstAmount > 0) {
                    $gstAmount = round($inputGstAmount, 2);
                    $gstPct = $amount > 0 ? round(($gstAmount / $amount) * 100, 4) : 0.0;
                } elseif ($inputGstPct !== null && $inputGstPct > 0 && $amount > 0) {
                    $gstPct = $inputGstPct;
                    $gstAmount = round($amount * ($gstPct / 100), 2);
                }

                $baseAmount = $amount;
                $lineTotal = round($amount + $gstAmount, 2);
                $gstType = ($gstAmount > 0 || $gstPct > 0) ? 'exclusive' : 'none';
                $unitAssignment = MarketingUnitAssignment::where('unit_id', $item['unit_id'])->first();
                $mktEmpId = array_key_exists('marketing_employee_id', $item)
                    ? (!empty($item['marketing_employee_id']) ? (int) $item['marketing_employee_id'] : null)
                    : ($unitAssignment ? (int) $unitAssignment->employee_id : null);
                $mktCommission = $this->resolveUnitMarketingCommission($mktEmpId, $unitAssignment, $item, $baseAmount);

                $processedUnits[] = [
                    'unit_id' => $item['unit_id'],
                    'wing' => $item['wing'] ?? null,
                    'rate_per_sqft' => $rate,
                    'expected_rate_per_sqft' => $expectedRate,
                    'area_sqft' => $area,
                    'base_amount' => $baseAmount,
                    'gst_type' => $gstType,
                    'gst_percentage' => $gstPct,
                    'gst_amount' => $gstAmount,
                    'line_total' => $lineTotal,
                    'brokerage_type' => null,
                    'brokerage_value' => null,
                    'brokerage_amount' => 0.0,
                    'marketing_employee_id' => $mktCommission['employee_id'],
                    'marketing_commission_type' => $mktCommission['commission_type'],
                    'marketing_commission_rate' => $mktCommission['commission_rate'],
                    'marketing_commission_amount' => $mktCommission['commission_amount'],
                    'marketing_commission_locked' => true,
                    'marketing_commission_locked_at' => now(),
                ];
                $totalSaleAmount += $amount;
                $totalGstAmount += $gstAmount;
                $totalBaseAmount += $baseAmount;
                $totalContractAmount += $lineTotal;
            }
            $finalDiscount = isset($validated['final_discount']) ? (float)$validated['final_discount'] : 0.0;
            $finalContractAmount = max(0, round($totalContractAmount - $finalDiscount, 2));
            $brokerInvolved = (bool)($validated['broker_involved'] ?? false);
            $initialPayment = (float)($validated['initial_payment_amount'] ?? 0);
            $bookingLockedAt = now();
            $assignedMktRows = collect($processedUnits)->filter(fn ($pu) => !empty($pu['marketing_employee_id']));
            $distinctMktEmpIds = $assignedMktRows->pluck('marketing_employee_id')->unique()->values();
            $totalMarketingCommission = round((float) $assignedMktRows->sum('marketing_commission_amount'), 2);
            $saleMktEmpId = $distinctMktEmpIds->count() === 1 ? (int) $distinctMktEmpIds->first() : ($distinctMktEmpIds->first() ? (int) $distinctMktEmpIds->first() : null);
            $saleMktType = ($distinctMktEmpIds->count() === 1 && $assignedMktRows->pluck('marketing_commission_type')->unique()->count() === 1)
                ? $assignedMktRows->first()['marketing_commission_type']
                : null;
            $saleMktRate = ($distinctMktEmpIds->count() === 1 && $assignedMktRows->pluck('marketing_commission_rate')->unique()->count() === 1)
                ? $assignedMktRows->first()['marketing_commission_rate']
                : null;
            // Populating first unit's info in main table to prevent backward compatibility issues
            $firstLine = $processedUnits[0];
            $sale = Sale::create([
                'sale_number'            => $this->generateSaleNumber($validated['project_id'], $firstLine['unit_id'], $validated['customer_id']),
                'project_id'             => $validated['project_id'],
                'unit_id'                => $firstLine['unit_id'], // fallback
                'customer_id'            => $validated['customer_id'],
                'broker_id'              => $brokerInvolved ? ($validated['broker_id'] ?? null) : null,
                'marketing_employee_id'          => $saleMktEmpId,
                'marketing_commission_type'      => $saleMktType,
                'marketing_commission_rate'      => $saleMktRate,
                'marketing_commission_amount'    => $totalMarketingCommission,
                'marketing_commission_locked'    => true,
                'marketing_commission_locked_at' => $bookingLockedAt,
                'rate_per_sqft'          => $firstLine['rate_per_sqft'],
                'sale_amount'            => $totalSaleAmount,
                'gst_applicable'         => $totalGstAmount > 0,
                'gst_type'               => $firstLine['gst_type'],
                'gst_percentage'         => $totalGstAmount > 0 ? 18 : null,
                'gst_amount'             => $totalGstAmount,
                'base_amount'            => $totalBaseAmount,
                'total_amount'           => $finalContractAmount,
                'final_discount'         => $finalDiscount,
                'sale_date'              => $validated['agreement_date'],
                'agreement_date'         => $validated['agreement_date'],
                'registration_date'      => $validated['registration_date'] ?? null,
                'status'                 => 'active',
                'broker_involved'        => $brokerInvolved,
                'payment_plan'           => $validated['payment_plan'],
                'emi_type'               => $validated['payment_plan'] === 'emi' ? 'equal' : null,
                'emi_installment_count'  => $validated['emi_installment_count'] ?? null,
                'emi_frequency'          => $validated['emi_frequency'] ?? null,
                'first_installment_date' => $validated['first_installment_date'] ?? null,
                'initial_payment'        => $initialPayment,
                'payment_mode'           => $validated['payment_mode'] ?? null,
                'reference_no'           => $validated['reference_no'] ?? null,
                'remaining_balance'      => round($finalContractAmount - $initialPayment, 2),
                'notes'                  => $validated['notes'] ?? null,
                'created_by'             => auth()->id(),
                'bank_id'                => $validated['bank_id'] ?? null,
            ]);
            // Save extra works
            foreach ($processedExtraWorks as $ew) {
                $sale->extraWorks()->create($ew);
            }
            // Save individual units & update status
            foreach ($processedUnits as $pUnit) {
                $suData = $pUnit;
                unset($suData['expected_rate_per_sqft']);
                $su = SaleUnit::create(array_merge($suData, ['sale_id' => $sale->id]));
                $unitModel = Unit::findOrFail($pUnit['unit_id']);
                $isUnitParking = $unitModel->unitType && (strtolower($unitModel->unitType->name) === 'parking' || strtolower($unitModel->unitType->category) === 'parking');

                $inputExpectedRate = (float)($pUnit['expected_rate_per_sqft'] ?? 0.0);
                if (!$isUnitParking && $inputExpectedRate > 0 && abs($inputExpectedRate - (float)$unitModel->expected_rate_per_sqft) > 0.001) {
                    $rateService = resolve(\App\Services\UnitRateService::class);
                    $rateService->updateRate($unitModel, $inputExpectedRate, now()->toDateString(), 'Edited during sale booking');
                    $unitModel->refresh();
                }

                $unitDifference = (float)$unitModel->expected_sale_amount - (float)$pUnit['line_total'];
                $unitModel->update([
                    'status'             => 'sold',
                    'sale_rate_per_sqft' => $pUnit['rate_per_sqft'],
                    'sale_amount'        => $pUnit['line_total'],
                    'difference'         => $unitDifference,
                    'gst_behavior'       => $pUnit['gst_type'],
                    'gst_amount'         => $pUnit['gst_amount'],
                ]);
            }
            // Create global brokerage mapping if broker involved
            if ($brokerInvolved) {
                $unitsBaseSum = 0.0;
                foreach ($unitsData as $u) {
                    $unitsBaseSum += (float)$u['sale_amount'];
                }
                $bVal = (float)($validated['brokerage_value'] ?? 0);
                $bType = $validated['brokerage_type'] ?? 'percentage';
                $brokerageAmount = 0.0;
                if ($bType === 'percentage') {
                    $brokerageAmount = round($unitsBaseSum * ($bVal / 100), 2);
                } else {
                    $brokerageAmount = round($bVal, 2);
                }
                Brokerage::create([
                    'sale_id'            => $sale->id,
                    'broker_id'          => $validated['broker_id'],
                    'commission_type'    => $bType,
                    'commission_percent' => $bType === 'percentage' ? $bVal : null,
                    'commission_amount'  => $brokerageAmount,
                    'paid_amount'        => 0,
                    'status'             => $validated['brokerage_status'] ?? 'pending',
                    'remarks'            => 'Overall brokerage commission',
                ]);
            }
            SaleStatusLog::create([
                'sale_id'      => $sale->id,
                'from_status'  => null,
                'to_status'    => 'active',
                'event_type'   => 'created',
                'performed_by' => auth()->id(),
            ]);

            // Create Double Entry Accounting Postings in journal_vouchers & journal_entries
            try {
                $requiredAccounts = [
                    '1010' => ['name' => 'Customer Receivable', 'type' => 'ASSET'],
                    // '5010' => ['name' => 'Apartment Sales Revenue', 'type' => 'REVENUE'],
                    '2021' => ['name' => 'Output CGST Payable (2.5%)', 'type' => 'LIABILITY'],
                    '2022' => ['name' => 'Output SGST Payable (2.5%)', 'type' => 'LIABILITY'],
                    '4001' => ['name' => 'Agent Payable Expense', 'type' => 'EXPENSE'],
                    '2003' => ['name' => 'Agent Payable Liability', 'type' => 'LIABILITY'],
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
                    ['code' => 'SALES_BOOKING'],
                    [
                        'name'        => 'Sales Booking Voucher',
                        'prefix'      => 'JV-SB',
                        'description' => 'Generated on unit booking agreement',
                        'is_active'   => true,
                    ]
                );

                $customerModel = Customer::find($validated['customer_id']);
                $unitModelFirst = Unit::find($firstLine['unit_id']);
                $brokerModel = ($brokerInvolved && !empty($validated['broker_id'])) ? Broker::find($validated['broker_id']) : null;

                $narrStr = 'Booking ' . ($customerModel ? $customerModel->name : 'Customer') . ($unitModelFirst ? ' Unit ' . $unitModelFirst->door_no : '') . ($brokerModel ? ' with Agent ' . $brokerModel->name : '');

                $journalVoucher = JournalVoucher::create([
                    'voucher_no'      => 'JV-SB-' . date('Y') . '-' . str_pad((string)$sale->id, 4, '0', STR_PAD_LEFT),
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => $validated['agreement_date'],
                    'reference_id'    => $sale->id,
                    'narration'       => $narrStr,
                    'is_active'       => true,
                ]);

                // 1. Customer Receivable (Debit total receivable)
                if ($finalContractAmount > 0) {
                    JournalEntry::create([
                        'voucher_id'     => $journalVoucher->id,
                        'account_id'     => '1010',
                        'debit_amount'   => $finalContractAmount,
                        'credit_amount'  => 0.00,
                        'entity_type'    => 'CUSTOMER',
                        'entity_id'      => $validated['customer_id'],
                        'line_narration' => 'Customer Receivable (' . ($customerModel ? $customerModel->name : '') . ')',
                    ]);
                }

                // 2. Sales Revenue (Credit base sale amount)
                // if ($totalBaseAmount > 0) {
                //     JournalEntry::create([
                //         'voucher_id'     => $journalVoucher->id,
                //         'account_id'     => '5010',
                //         'debit_amount'   => 0.00,
                //         'credit_amount'  => $totalBaseAmount,
                //         'entity_type'    => null,
                //         'entity_id'      => null,
                //         'line_narration' => 'Apartment Sales Revenue',
                //     ]);
                // }

                // 3. Output CGST & SGST (Credit tax amounts)
                if ($totalGstAmount > 0) {
                    $cgstAmt = round($totalGstAmount / 2, 2);
                    $sgstAmt = round($totalGstAmount - $cgstAmt, 2);

                    JournalEntry::create([
                        'voucher_id'     => $journalVoucher->id,
                        'account_id'     => '2021',
                        'debit_amount'   => 0.00,
                        'credit_amount'  => $cgstAmt,
                        'entity_type'    => null,
                        'entity_id'      => null,
                        'line_narration' => 'Output CGST Payable',
                    ]);

                    JournalEntry::create([
                        'voucher_id'     => $journalVoucher->id,
                        'account_id'     => '2022',
                        'debit_amount'   => 0.00,
                        'credit_amount'  => $sgstAmt,
                        'entity_type'    => null,
                        'entity_id'      => null,
                        'line_narration' => 'Output SGST Payable',
                    ]);
                }

                // 4. Brokerage Expense & Liability (Debit expense & credit agent liability if broker involved)
                if ($brokerInvolved && isset($brokerageAmount) && $brokerageAmount > 0) {
                    JournalEntry::create([
                        'voucher_id'     => $journalVoucher->id,
                        'account_id'     => '4001',
                        'debit_amount'   => $brokerageAmount,
                        'credit_amount'  => 0.00,
                        'line_narration' => 'Agent Payable Expense',
                    ]);

                    JournalEntry::create([
                        'voucher_id'     => $journalVoucher->id,
                        'account_id'     => '2003',
                        'debit_amount'   => 0.00,
                        'credit_amount'  => $brokerageAmount,
                        'entity_type'    => 'AGENT',
                        'entity_id'      => $validated['broker_id'],
                        'line_narration' => 'Agent Payable Liability (' . ($brokerModel ? $brokerModel->name : '') . ')',
                    ]);
                }
            } catch (\App\Exceptions\LockInPeriodException $e) {
                throw $e;
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Journal Voucher Creation Error on Sale #' . $sale->id . ': ' . $e->getMessage());
            }
            // Create initial payment receipt
            if ($initialPayment > 0) {
                $receipt = Receipt::create([
                    'sale_id'      => $sale->id,
                    'customer_id'  => $validated['customer_id'],
                    'project_id'   => $validated['project_id'],
                    'unit_id'      => $firstLine['unit_id'],
                    'receipt_date' => $validated['initial_payment_date'] ?? $validated['agreement_date'],
                    'amount'       => $initialPayment,
                    'payment_mode' => $validated['payment_mode'] ?? 'cash',
                    'reference_no' => $validated['reference_no'] ?? null,
                    'bank_id'      => $validated['bank_id'] ?? null,
                    'remarks'      => 'Initial payment at sale creation',
                    'created_by'   => auth()->id(),
                ]);
                // Receipt::allocateToPartners($receipt);
            }
            $this->syncDefaultEmiSchedule($sale);
            \App\Models\CustomerInstallment::allocatePaymentStatusForSale($sale->id);
            return response()->json(['sale' => $sale->load(['receipts', 'brokerage', 'marketingEmployee:id,employee_id,name,designation', 'saleUnits.marketingEmployee:id,employee_id,name,designation'])], 201);
        });
    }
    public function show(int $id): JsonResponse
    {
        $sale = Sale::with(['project', 'unit.floor', 'unit.unitType', 'customer', 'broker', 'marketingEmployee:id,employee_id,name,designation', 'statusLogs', 'receipts', 'customerInstallments', 'brokerage', 'saleUnits.unit.floor', 'saleUnits.unit.unitType', 'saleUnits.marketingEmployee:id,employee_id,name,designation', 'extraWorks'])->findOrFail($id);
        $sale->status_logs = $sale->statusLogs;
        $sale->setAttribute('edit_restriction', $this->getFinancialEditRestriction($sale));
        return response()->json(['sale' => $sale]);
    }
    public function update(Request $request, int $id): JsonResponse
    {
        $sale = Sale::with(['customerInstallments', 'receipts', 'brokerage', 'saleUnits.unit.floor', 'unit.floor', 'extraWorks'])->findOrFail($id);
        if ($sale->is_locked) {
            return response()->json([
                'message' => 'This sale is locked by Super Admin. Unlock it first to make changes.',
            ], 423);
        }
        LockInPeriod::assertDateUnlocked($sale->sale_date ?? $sale->agreement_date ?? $sale->created_at, 'Sale Edit', 'financial');

        $restriction = $this->getFinancialEditRestriction($sale);
        if ($restriction['is_restricted']) {
            if ($this->detectRestrictedFinancialChanges($sale, $request->all())) {
                return response()->json([
                    'message'          => $restriction['message'],
                    'errors'           => [
                        'financial_lock' => [$restriction['message']],
                    ],
                    'edit_restriction' => $restriction,
                ], 422);
            }

            $metaValidated = $request->validate([
                'registration_date' => ['nullable', 'date'],
                'notes'             => ['nullable', 'string'],
            ]);

            $sale->update([
                'registration_date' => !empty($metaValidated['registration_date']) ? $metaValidated['registration_date'] : null,
                'notes'             => $metaValidated['notes'] ?? null,
            ]);

            $freshSale = $sale->fresh(['project', 'unit.floor', 'unit.unitType', 'customer', 'broker', 'marketingEmployee:id,employee_id,name,designation', 'receipts', 'customerInstallments', 'brokerage', 'saleUnits.unit.floor', 'saleUnits.unit.unitType', 'saleUnits.marketingEmployee:id,employee_id,name,designation', 'extraWorks']);
            $freshSale->setAttribute('edit_restriction', $this->getFinancialEditRestriction($freshSale));

            return response()->json(['sale' => $freshSale], 200);
        }

        $validated = $request->validate([
            'sale_date'              => ['required', 'date'],
            'registration_date'      => ['nullable', 'date'],
            'initial_payment_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_mode'           => ['nullable', 'string'],
            'reference_no'           => ['nullable', 'string'],
            'bank_id'                => ['nullable', 'exists:banks,id'],
            'initial_payment_date'   => ['nullable', 'date'],
            'payment_plan'           => ['required', Rule::in(['lump_sum', 'emi'])],
            'emi_installment_count'  => ['nullable', 'required_if:payment_plan,emi', 'integer', 'min:1'],
            'emi_frequency'          => ['nullable', 'required_if:payment_plan,emi', Rule::in(['monthly', 'quarterly'])],
            'first_installment_date' => ['nullable', 'required_if:payment_plan,emi', 'date'],
            'notes'                  => ['nullable', 'string'],
            'units'                  => ['required', 'array', 'min:1'],
            'units.*.unit_id'        => ['required', 'exists:hindustan_units,id'],
            'units.*.wing'           => ['nullable', 'string'],
            'units.*.rate_per_sqft'  => ['nullable', 'numeric', 'min:0'],
            'units.*.sale_rate_per_sqft' => ['nullable', 'numeric', 'min:0'],
            'units.*.sale_amount'    => ['required', 'numeric', 'min:0'],
            'units.*.gst_percentage' => ['nullable', 'numeric', 'min:0'],
            'units.*.gst_amount'     => ['nullable', 'numeric', 'min:0'],
            'units.*.marketing_employee_id'     => ['nullable', 'integer', 'exists:employees,id'],
            'units.*.marketing_commission_type' => ['nullable', Rule::in(['percentage', 'fixed'])],
            'units.*.marketing_commission_rate' => ['nullable', 'numeric', 'min:0'],
            'broker_involved'        => ['nullable', 'boolean'],
            'broker_id'              => ['nullable', 'required_if:broker_involved,true', 'exists:brokers,id'],
            'brokerage_type'         => ['nullable', Rule::in(['percentage', 'fixed'])],
            'brokerage_value'        => ['nullable', 'numeric', 'min:0'],
            'brokerage_status'       => ['nullable', Rule::in(['pending', 'partial', 'payable', 'paid'])],
            'final_discount'         => ['nullable', 'numeric', 'min:0'],
            'extra_works'            => ['nullable', 'array'],
            'extra_works.*.description' => ['required', 'string'],
            'extra_works.*.amount'      => ['required', 'numeric', 'min:0'],
            'extra_works.*.gst_type'    => ['required', Rule::in(['exclusive', 'inclusive', 'none'])],
            'extra_works.*.gst_percentage' => ['nullable', 'numeric', 'min:0'],
        ]);
        return DB::transaction(function () use ($validated, $sale) {
            LockInPeriod::assertDateUnlocked($validated['sale_date'], 'Sale Date', 'financial');
            $unitsData = $validated['units'];
            // Compute aggregated totals
            $totalSaleAmount = 0.0;
            $totalGstAmount = 0.0;
            $totalBaseAmount = 0.0;
            $totalContractAmount = 0.0;
            $extraWorksData = $validated['extra_works'] ?? [];
            $processedExtraWorks = [];
            foreach ($extraWorksData as $ewItem) {
                $ewAmount = (float)$ewItem['amount'];
                $ewGstPct = isset($ewItem['gst_percentage']) && $ewItem['gst_percentage'] !== '' ? (float)$ewItem['gst_percentage'] : 0.0;
                $ewGstType = $ewItem['gst_type'] ?? 'none';
                $ewGstAmount = 0.0;
                $ewLineTotal = 0.0;
                if ($ewGstType === 'exclusive') {
                    $ewGstAmount = round($ewAmount * ($ewGstPct / 100), 2);
                    $ewLineTotal = round($ewAmount + $ewGstAmount, 2);
                } elseif ($ewGstType === 'inclusive') {
                    $base = $ewAmount / (1 + ($ewGstPct / 100));
                    $ewGstAmount = round($ewAmount - $base, 2);
                    $ewLineTotal = round($ewAmount, 2);
                    $ewAmount = round($base, 2);
                } else {
                    $ewGstAmount = 0.0;
                    $ewLineTotal = round($ewAmount, 2);
                }
                $processedExtraWorks[] = [
                    'description' => $ewItem['description'],
                    'amount' => $ewAmount,
                    'gst_type' => $ewGstType,
                    'gst_percentage' => $ewGstPct,
                    'gst_amount' => $ewGstAmount,
                    'line_total' => $ewLineTotal,
                ];
                $totalSaleAmount += $ewAmount;
                $totalGstAmount += $ewGstAmount;
                $totalBaseAmount += $ewAmount;
                $totalContractAmount += $ewLineTotal;
            }
            $submittedUnitIds = collect($unitsData)->pluck('unit_id')->toArray();
            // Set removed units back to available
            $oldUnitIds = $sale->saleUnits()->pluck('unit_id')->toArray();
            $removedUnitIds = array_diff($oldUnitIds, $submittedUnitIds);
            if (!empty($removedUnitIds)) {
                Unit::whereIn('id', $removedUnitIds)->update([
                    'status'             => 'available',
                    'sale_rate_per_sqft' => null,
                    'sale_amount'        => null,
                    'difference'         => null,
                    'gst_behavior'       => 'none',
                    'gst_amount'         => 0.00,
                ]);
                $sale->saleUnits()->whereIn('unit_id', $removedUnitIds)->delete();
            }
            $processedUnits = [];
            foreach ($unitsData as $item) {
                $unitModel = Unit::findOrFail($item['unit_id']);
                $area = (float)$unitModel->built_up_area ?: 1.0;
                $isUnitParking = $unitModel->unitType && (strtolower($unitModel->unitType->name) === 'parking' || strtolower($unitModel->unitType->category) === 'parking');
                $expectedRate = (float)($item['rate_per_sqft'] ?? $item['expected_rate_per_sqft'] ?? $unitModel->expected_rate_per_sqft ?? 0.0);
                $saleRate = (float)($item['sale_rate_per_sqft'] ?? $item['rate_per_sqft'] ?? 0.0);
                $rate = $isUnitParking ? 0.0 : ($saleRate > 0 ? $saleRate : $expectedRate);
                $amount = (float)$item['sale_amount'];
                $inputGstPct = isset($item['gst_percentage']) && $item['gst_percentage'] !== '' ? (float)$item['gst_percentage'] : null;
                $inputGstAmount = isset($item['gst_amount']) && $item['gst_amount'] !== '' ? (float)$item['gst_amount'] : null;

                $gstAmount = 0.0;
                $gstPct = 0.0;

                if ($inputGstAmount !== null && $inputGstAmount > 0) {
                    $gstAmount = round($inputGstAmount, 2);
                    $gstPct = $amount > 0 ? round(($gstAmount / $amount) * 100, 4) : 0.0;
                } elseif ($inputGstPct !== null && $inputGstPct > 0 && $amount > 0) {
                    $gstPct = $inputGstPct;
                    $gstAmount = round($amount * ($gstPct / 100), 2);
                }

                $baseAmount = $amount;
                $lineTotal = round($amount + $gstAmount, 2);
                $gstType = ($gstAmount > 0 || $gstPct > 0) ? 'exclusive' : 'none';
                $processedUnits[] = [
                    'unit_id' => $item['unit_id'],
                    'wing' => $item['wing'] ?? null,
                    'rate_per_sqft' => $rate,
                    'expected_rate_per_sqft' => $expectedRate,
                    'area_sqft' => $area,
                    'base_amount' => $baseAmount,
                    'gst_type' => $gstType,
                    'gst_percentage' => $gstPct,
                    'gst_amount' => $gstAmount,
                    'line_total' => $lineTotal,
                ];
                $totalSaleAmount += $amount;
                $totalGstAmount += $gstAmount;
                $totalBaseAmount += $baseAmount;
                $totalContractAmount += $lineTotal;
            }
            $finalDiscount = isset($validated['final_discount']) ? (float)$validated['final_discount'] : 0.0;
            $finalContractAmount = max(0, round($totalContractAmount - $finalDiscount, 2));
            $brokerInvolved = (bool)($validated['broker_involved'] ?? false);
            $initialPayment = (float)($validated['initial_payment_amount'] ?? 0);
            // Populating first unit's info in main table to prevent backward compatibility issues
            $firstLine = $processedUnits[0];
            $sale->update([
                'unit_id'                => $firstLine['unit_id'], // fallback
                'broker_id'              => $brokerInvolved ? ($validated['broker_id'] ?? null) : null,
                'rate_per_sqft'          => $firstLine['rate_per_sqft'],
                'sale_amount'            => $totalSaleAmount,
                'gst_applicable'         => $totalGstAmount > 0,
                'gst_type'               => $firstLine['gst_type'],
                'gst_percentage'         => $totalGstAmount > 0 ? 18 : null,
                'gst_amount'             => $totalGstAmount,
                'base_amount'            => $totalBaseAmount,
                'total_amount'           => $finalContractAmount,
                'final_discount'         => $finalDiscount,
                'sale_date'              => $validated['sale_date'],
                'agreement_date'         => $validated['sale_date'],
                'registration_date'      => $validated['registration_date'] ?? null,
                'broker_involved'        => $brokerInvolved,
                'payment_plan'           => $validated['payment_plan'],
                'emi_type'               => $validated['payment_plan'] === 'emi' ? 'equal' : null,
                'emi_installment_count'  => $validated['emi_installment_count'] ?? null,
                'emi_frequency'          => $validated['emi_frequency'] ?? null,
                'first_installment_date' => $validated['first_installment_date'] ?? null,
                'initial_payment'        => $initialPayment,
                'payment_mode'           => $validated['payment_mode'] ?? null,
                'reference_no'           => $validated['reference_no'] ?? null,
                'notes'                  => $validated['notes'] ?? null,
                'bank_id'                => $validated['bank_id'] ?? null,
            ]);
            // Sync extra works
            $sale->extraWorks()->delete();
            foreach ($processedExtraWorks as $ew) {
                $sale->extraWorks()->create($ew);
            }
            // Save/update individual units & update status
            foreach ($processedUnits as $pUnit) {
                $suData = $pUnit;
                unset($suData['expected_rate_per_sqft']);
                $su = $sale->saleUnits()->updateOrCreate(
                    ['unit_id' => $pUnit['unit_id']],
                    $suData
                );
                $unitModel = Unit::findOrFail($pUnit['unit_id']);
                $isUnitParking = $unitModel->unitType && (strtolower($unitModel->unitType->name) === 'parking' || strtolower($unitModel->unitType->category) === 'parking');

                $inputExpectedRate = (float)($pUnit['expected_rate_per_sqft'] ?? 0.0);
                if (!$isUnitParking && $inputExpectedRate > 0 && abs($inputExpectedRate - (float)$unitModel->expected_rate_per_sqft) > 0.001) {
                    $rateService = resolve(\App\Services\UnitRateService::class);
                    $rateService->updateRate($unitModel, $inputExpectedRate, now()->toDateString(), 'Edited during sale booking');
                    $unitModel->refresh();
                }

                $unitDifference = (float)$unitModel->expected_sale_amount - (float)$pUnit['line_total'];
                $unitModel->update([
                    'status'             => 'sold',
                    'sale_rate_per_sqft' => $pUnit['rate_per_sqft'],
                    'sale_amount'        => $pUnit['line_total'],
                    'difference'         => $unitDifference,
                    'gst_behavior'       => $pUnit['gst_type'],
                    'gst_amount'         => $pUnit['gst_amount'],
                ]);
            }
            // Sync overall brokerage
            if ($brokerInvolved) {
                $unitsBaseSum = 0.0;
                foreach ($unitsData as $u) {
                    $unitsBaseSum += (float)$u['sale_amount'];
                }
                $bVal = (float)($validated['brokerage_value'] ?? 0);
                $bType = $validated['brokerage_type'] ?? 'percentage';
                $brokerageAmount = 0.0;
                if ($bType === 'percentage') {
                    $brokerageAmount = round($unitsBaseSum * ($bVal / 100), 2);
                } else {
                    $brokerageAmount = round($bVal, 2);
                }
                $sale->brokerage()->updateOrCreate(
                    ['sale_id' => $sale->id],
                    [
                        'broker_id'          => $validated['broker_id'],
                        'commission_type'    => $bType,
                        'commission_percent' => $bType === 'percentage' ? $bVal : null,
                        'commission_amount'  => $brokerageAmount,
                        'paid_amount'        => 0,
                        'status'             => $validated['brokerage_status'] ?? 'pending',
                        'remarks'            => 'Updated overall commission',
                    ]
                );
            } else {
                $sale->brokerage()->delete();
            }
            // Sync initial payment receipt
            $receipt = $sale->receipts()->where('remarks', 'Initial payment at sale creation')->first();
            if ($initialPayment > 0) {
                if ($receipt) {
                    $receipt->update([
                        'amount'       => $initialPayment,
                        'payment_mode' => $validated['payment_mode'] ?? 'Cash',
                        'reference_no' => $validated['reference_no'] ?? null,
                        'bank_id'      => $validated['bank_id'] ?? null,
                        'receipt_date' => $validated['initial_payment_date'] ?? $validated['sale_date'],
                    ]);
                } else {
                    $sale->receipts()->create([
                        'customer_id'  => $sale->customer_id,
                        'project_id'   => $sale->project_id,
                        'unit_id'      => $sale->unit_id,
                        'receipt_date' => $validated['initial_payment_date'] ?? $validated['sale_date'],
                        'amount'       => $initialPayment,
                        'payment_mode' => $validated['payment_mode'] ?? 'Cash',
                        'reference_no' => $validated['reference_no'] ?? null,
                        'bank_id'      => $validated['bank_id'] ?? null,
                        'remarks'      => 'Initial payment at sale creation',
                        'created_by'   => auth()->id(),
                    ]);
                }
            } else {
                if ($receipt) {
                    $receipt->delete();
                }
            }
            $sale->update([
                'remaining_balance' => round($sale->total_amount - $sale->receipts()->sum('amount'), 2),
            ]);
            // Sync/regenerate EMI schedules if plan is EMI
            $this->syncDefaultEmiSchedule($sale);
            \App\Models\CustomerInstallment::allocatePaymentStatusForSale($sale->id);
            return response()->json(['sale' => $sale->load(['receipts', 'brokerage', 'marketingEmployee:id,employee_id,name,designation', 'saleUnits.marketingEmployee:id,employee_id,name,designation'])], 200);
        });
    }
    public function addReceipt(Request $request, int $id): JsonResponse
    {
        $sale = Sale::findOrFail($id);
        if ($sale->is_locked) {
            return response()->json([
                'message' => 'This sale is locked by Super Admin. Unlock it first to make changes.',
            ], 423);
        }
        $validated = $request->validate([
            'amount'       => ['required', 'numeric', 'min:0.01'],
            'receipt_date' => ['required', 'date'],
            'payment_mode' => ['required', 'string'],
            'reference_no' => ['nullable', 'string'],
            'bank_id'    => ['nullable', 'exists:banks,id'],
            'remarks'      => ['nullable', 'string'],
        ]);
        LockInPeriod::assertDateUnlocked($validated['receipt_date'], 'Customer Receipt', 'financial');
        $receipt = Receipt::create([
            'sale_id'      => $sale->id,
            'customer_id'  => $sale->customer_id,
            'project_id'   => $sale->project_id,
            'unit_id'      => $sale->unit_id,
            'receipt_date' => $validated['receipt_date'],
            'amount'       => $validated['amount'],
            'payment_mode' => $validated['payment_mode'],
            'reference_no' => $validated['reference_no'] ?? null,
            'bank_id'      => $validated['bank_id'] ?? null,
            'remarks'      => $validated['remarks'] ?? null,
            'created_by'   => auth()->id(),
        ]);
        // Receipt::allocateToPartners($receipt);
        $sale->update([
            'remaining_balance' => round($sale->total_amount - $sale->receipts()->sum('amount'), 2),
        ]);
        CustomerInstallment::allocatePaymentStatusForSale($sale->id);
        return response()->json(['receipt' => $receipt, 'sale' => $sale->fresh(['receipts', 'brokerage'])], 201);
    }
    public function changeStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status'                   => ['required', Rule::in(['cancelled', 'returned', 'exchanged', 'resale', 'inactive'])],
            'reason'                   => ['required', 'string'],
            'cancellation_fee'         => ['nullable', 'numeric', 'min:0'],
            'additional_refund_amount' => ['nullable', 'numeric', 'min:0'],
            'refund_amount'            => ['nullable', 'numeric', 'min:0'],
            'revert_unsold'          => ['nullable', 'boolean'],
            'new_unit_id'            => ['nullable', 'exists:hindustan_units,id'],
            'exchanged_unit_ids'     => ['nullable', 'array'],
            'exchanged_unit_ids.*'   => ['nullable', 'integer'],
            'carry_forward'          => ['nullable', 'boolean'],
            'payment_plan'           => ['nullable', Rule::in(['lump_sum', 'emi'])],
            'emi_type'               => ['nullable', Rule::in(['equal', 'milestone'])],
            'emi_installment_count'  => ['nullable', 'integer', 'min:1'],
            'emi_frequency'          => ['nullable', Rule::in(['monthly', 'quarterly'])],
            'first_installment_date' => ['nullable', 'date'],
            'initial_payment_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_mode'           => ['nullable', 'string'],
            'reference_no'           => ['nullable', 'string'],
            'bank_id'                => ['nullable', 'exists:banks,id'],
            'initial_payment_date'   => ['nullable', 'date'],
            'agreed_sale_amount'     => ['nullable', 'numeric', 'min:0'],
            'sale_rate'              => ['nullable', 'numeric', 'min:0'],
            'sale_rate_per_sqft'     => ['nullable', 'numeric', 'min:0'],
            'expected_rate_per_sqft' => ['nullable', 'numeric', 'min:0'],
            'expected_rate'          => ['nullable', 'numeric', 'min:0'],
            'expected_sale_amount'   => ['nullable', 'numeric', 'min:0'],
            'gst_type'               => ['nullable', Rule::in(['none', 'exclusive', 'inclusive'])],
            'gst_percentage'         => ['nullable', 'numeric', 'min:0'],
            'gst_amount'             => ['nullable', 'numeric', 'min:0'],
        ]);
        $sale = Sale::with(['saleUnits.unit.unitType'])->findOrFail($id);
        if ($sale->is_locked) {
            return response()->json([
                'message' => 'This sale is locked by Super Admin. Unlock it first to make changes.',
            ], 423);
        }
        LockInPeriod::assertDateUnlocked($sale->sale_date ?? $sale->agreement_date ?? $sale->created_at, 'Sale Status / Cancellation', 'financial');
        $fromStatus = $sale->status;
        if ($validated['status'] === 'returned' && $fromStatus !== 'cancelled') {
            return response()->json([
                'message' => 'Sales Return can only be processed for cancelled sales.',
                'errors' => [
                    'status' => ['Sales Return can only be processed for cancelled sales.']
                ]
            ], 422);
        }
        if ($validated['status'] === 'exchanged') {
            $newUnitId = $validated['new_unit_id'];
            if (!$newUnitId) {
                return response()->json([
                    'message' => 'Target Unit is required for unit exchange.',
                    'errors' => ['new_unit_id' => ['Target Unit is required for unit exchange.']]
                ], 422);
            }
            $newUnit = Unit::findOrFail($newUnitId);
            if ($newUnit->status !== 'available') {
                return response()->json([
                    'message' => 'Target Unit is not available for exchange.',
                    'errors' => ['new_unit_id' => ['Target Unit is not available for exchange.']]
                ], 422);
            }
            // Build rich archive snapshot of the old unit & sale BEFORE modifications
            $oldUnitSnapshot = $this->buildSaleSnapshot($sale->id, [
                'exchange_meta' => [
                    'target_unit_id'    => $newUnit->id,
                    'target_door_no'    => $newUnit->door_no,
                    'carry_forward'     => !empty($validated['carry_forward']),
                    'exchange_reason'   => $validated['reason'],
                    'exchanged_at'      => now()->toDateTimeString(),
                    'exchanged_by_user' => auth()->user()?->name ?? 'System',
                ],
            ]);

            $sale->update([
                'status' => 'exchanged',
                'cancellation_reason' => $validated['reason'],
                'cancelled_at' => now(),
            ]);
            // Determine if the target unit is a parking unit
            $newUnitIsParking = false;
            if ($newUnit->unitType) {
                $newCat = strtolower($newUnit->unitType->category ?? '');
                $newName = strtolower($newUnit->unitType->name ?? '');
                if ($newCat === 'parking' || $newName === 'parking') {
                    $newUnitIsParking = true;
                }
            }

            // Determine which units of the old sale are being exchanged vs kept:
            // By default, ALL units in the old sale are exchanged (released to available inventory).
            // If the user explicitly excluded any unit from exchanged_unit_ids, that unit is kept & carried forward.
            $submittedExchanged = $request->input('exchanged_unit_ids');
            if (is_array($submittedExchanged)) {
                $exchangedUnitIds = array_map('intval', $submittedExchanged);
            } else {
                $exchangedUnitIds = $sale->saleUnits->pluck('unit_id')->map(fn($id) => (int)$id)->all();
            }

            // Unexchanged units that will remain with the customer & carry forward
            $carriedSaleUnits = $sale->saleUnits->filter(function ($su) use ($exchangedUnitIds) {
                return !in_array((int)$su->unit_id, $exchangedUnitIds, true);
            });

            // Free up all units that are being exchanged (set status = available in inventory)
            foreach ($sale->saleUnits as $su) {
                if (in_array((int)$su->unit_id, $exchangedUnitIds, true)) {
                    Unit::where('id', $su->unit_id)->update([
                        'status'             => 'available',
                        'sale_rate_per_sqft' => null,
                        'sale_amount'        => null,
                        'difference'         => null,
                        'gst_behavior'       => 'none',
                        'gst_amount'         => 0.00,
                    ]);
                }
            }
            $inputExpectedRate = isset($validated['expected_rate_per_sqft']) 
                ? (float)$validated['expected_rate_per_sqft'] 
                : (isset($validated['expected_rate']) ? (float)$validated['expected_rate'] : null);
            $inputExpectedSaleAmount = isset($validated['expected_sale_amount']) ? (float)$validated['expected_sale_amount'] : null;

            if (!$newUnitIsParking && $inputExpectedRate !== null && $inputExpectedRate > 0 && abs($inputExpectedRate - (float)$newUnit->expected_rate_per_sqft) > 0.001) {
                $rateService = resolve(\App\Services\UnitRateService::class);
                $rateService->updateRate($newUnit, $inputExpectedRate, now()->toDateString(), 'Edited during sale exchange');
                $newUnit->refresh();
            } elseif ($newUnitIsParking && $inputExpectedSaleAmount !== null && $inputExpectedSaleAmount > 0 && abs($inputExpectedSaleAmount - (float)$newUnit->expected_sale_amount) > 0.001) {
                $rateService = resolve(\App\Services\UnitRateService::class);
                $rateService->updateRate($newUnit, $inputExpectedSaleAmount, now()->toDateString(), 'Edited during sale exchange');
                $newUnit->refresh();
            }

            $newAmount = isset($validated['agreed_sale_amount']) ? (float)$validated['agreed_sale_amount'] : (float)$newUnit->expected_sale_amount;
            $newRate = isset($validated['sale_rate']) ? (float)$validated['sale_rate'] : (isset($validated['sale_rate_per_sqft']) ? (float)$validated['sale_rate_per_sqft'] : (float)$newUnit->expected_rate_per_sqft);
            $gstPct = isset($validated['gst_percentage']) && $validated['gst_percentage'] !== '' && $validated['gst_percentage'] !== null ? (float)$validated['gst_percentage'] : null;
            $gstAmtInput = isset($validated['gst_amount']) && $validated['gst_amount'] !== '' && $validated['gst_amount'] !== null ? (float)$validated['gst_amount'] : null;
            $gstType = $validated['gst_type'] ?? (($gstPct > 0 || $gstAmtInput > 0) ? 'exclusive' : 'none');
            if ($gstType !== 'inclusive') {
                $gstType = ($gstPct > 0 || $gstAmtInput > 0) ? 'exclusive' : 'none';
            }

            $gstAmount = 0.0;
            if ($gstType === 'exclusive') {
                if ($gstAmtInput !== null) {
                    $gstAmount = $gstAmtInput;
                } elseif ($gstPct !== null && $gstPct > 0) {
                    $gstAmount = round($newAmount * ($gstPct / 100), 2);
                }
            } elseif ($gstType === 'inclusive') {
                $gstAmount = $gstAmtInput !== null ? $gstAmtInput : ($gstPct !== null ? round($newAmount - ($newAmount / (1 + ($gstPct / 100))), 2) : 0.0);
            }
            $baseAmount = $gstType === 'inclusive' ? round($newAmount - $gstAmount, 2) : $newAmount;
            $totalAmount = $gstType === 'exclusive' ? round($newAmount + $gstAmount, 2) : ($gstType === 'inclusive' ? round($newAmount - $gstAmount, 2) : $newAmount);

            $finalSaleAmount = $newAmount;
            $finalBaseAmount = $baseAmount;
            $finalGstAmount = $gstAmount;
            $finalTotalAmount = $totalAmount;

            foreach ($carriedSaleUnits as $csu) {
                $finalSaleAmount += (float)$csu->base_amount;
                $finalBaseAmount += (float)$csu->base_amount;
                $finalGstAmount += (float)$csu->gst_amount;
                $finalTotalAmount += (float)$csu->line_total;
            }
            
            $paymentPlan = $validated['payment_plan'] ?? $sale->payment_plan ?? 'lump_sum';
            $emiType = $validated['emi_type'] ?? $sale->emi_type ?? 'equal';
            $emiCount = isset($validated['emi_installment_count']) ? (int)$validated['emi_installment_count'] : ($sale->emi_installment_count ?? 12);
            $emiFreq = $validated['emi_frequency'] ?? $sale->emi_frequency ?? 'monthly';
            $firstDate = !empty($validated['first_installment_date']) ? \Carbon\Carbon::parse($validated['first_installment_date']) : null;

            $newSale = Sale::create([
                'sale_number'            => $this->generateSaleNumber($newUnit->project_id, $newUnit->id, $sale->customer_id),
                'project_id'             => $newUnit->project_id,
                'unit_id'                => $newUnit->id,
                'customer_id'            => $sale->customer_id,
                'broker_id'              => $sale->broker_id,
                'rate_per_sqft'          => $newRate,
                'sale_amount'            => $finalSaleAmount,
                'gst_applicable'         => $gstType !== 'none' || $carriedSaleUnits->contains(fn($csu) => (float)$csu->gst_amount > 0),
                'gst_type'               => $gstType,
                'gst_percentage'         => $gstType !== 'none' ? 18 : null,
                'gst_amount'             => $finalGstAmount,
                'base_amount'            => $finalBaseAmount,
                'total_amount'           => $finalTotalAmount,
                'sale_date'              => now(),
                'agreement_date'         => now(),
                'status'                 => 'active',
                'broker_involved'        => $sale->broker_involved,
                'payment_plan'           => $paymentPlan,
                'emi_type'               => $emiType,
                'emi_installment_count'  => $emiCount,
                'emi_frequency'          => $emiFreq,
                'first_installment_date' => $firstDate,
                'remaining_balance'      => $finalTotalAmount,
                'notes'                  => 'Exchanged from sale ' . $sale->sale_number . '. ' . $validated['reason'],
                'created_by'             => auth()->id(),
            ]);
            
            \App\Models\SaleUnit::create([
                'sale_id'          => $newSale->id,
                'unit_id'          => $newUnit->id,
                'wing'             => null,
                'rate_per_sqft'    => $newRate,
                'area_sqft'        => (float)$newUnit->built_up_area ?: 1.0,
                'base_amount'      => $baseAmount,
                'gst_type'         => $gstType,
                'gst_percentage'   => $gstType !== 'none' ? 18 : 0,
                'gst_amount'       => $gstAmount,
                'line_total'       => $totalAmount,
                'brokerage_type'   => null,
                'brokerage_value'  => null,
                'brokerage_amount' => 0.0,
            ]);

            foreach ($carriedSaleUnits as $csu) {
                \App\Models\SaleUnit::create([
                    'sale_id'          => $newSale->id,
                    'unit_id'          => $csu->unit_id,
                    'wing'             => $csu->wing,
                    'rate_per_sqft'    => $csu->rate_per_sqft,
                    'area_sqft'        => $csu->area_sqft,
                    'base_amount'      => $csu->base_amount,
                    'gst_type'         => $csu->gst_type,
                    'gst_percentage'   => $csu->gst_percentage,
                    'gst_amount'       => $csu->gst_amount,
                    'line_total'       => $csu->line_total,
                    'brokerage_type'   => $csu->brokerage_type,
                    'brokerage_value'  => $csu->brokerage_value,
                    'brokerage_amount' => $csu->brokerage_amount,
                ]);
            }

            // Create initial payment receipt if provided
            $initialPayment = (float)($validated['initial_payment_amount'] ?? 0);
            if ($initialPayment > 0) {
                Receipt::create([
                    'sale_id'      => $newSale->id,
                    'customer_id'  => $newSale->customer_id,
                    'project_id'   => $newSale->project_id,
                    'unit_id'      => $newSale->unit_id,
                    'receipt_date' => $validated['initial_payment_date'] ?? now()->toDateString(),
                    'amount'       => $initialPayment,
                    'payment_mode' => $validated['payment_mode'] ?? 'Cash',
                    'reference_no' => $validated['reference_no'] ?? null,
                    'bank_id'      => $validated['bank_id'] ?? null,
                    'remarks'      => 'Initial payment at sale creation',
                    'created_by'   => auth()->id(),
                ]);
            }

            if (!empty($validated['carry_forward'])) {
                // Rename old initial payment remark to avoid conflict with the new initial payment
                Receipt::where('sale_id', $sale->id)
                    ->where('remarks', 'Initial payment at sale creation')
                    ->update(['remarks' => 'Initial payment from previous booking (' . $sale->sale_number . ')']);

                Receipt::where('sale_id', $sale->id)->update([
                    'sale_id' => $newSale->id,
                    'project_id' => $newUnit->project_id,
                    'unit_id' => $newUnit->id,
                ]);
                $sale->update(['remaining_balance' => $sale->total_amount - $sale->receipts()->sum('amount')]);
                $newSale->update(['remaining_balance' => $finalTotalAmount - $newSale->receipts()->sum('amount')]);
            } else {
                if ($initialPayment > 0) {
                    $newSale->update(['remaining_balance' => round($finalTotalAmount - $initialPayment, 2)]);
                }
            }
            $newUnitDifference = (float)$newUnit->expected_sale_amount - $newAmount;
            $newUnit->update([
                'status'             => 'sold',
                'sale_rate_per_sqft' => $newRate,
                'sale_amount'        => $newAmount,
                'difference'         => $newUnitDifference,
                'gst_behavior'       => $gstType,
                'gst_amount'         => $gstAmount,
            ]);
            SaleStatusLog::create([
                'sale_id'       => $sale->id,
                'from_status'   => $fromStatus,
                'to_status'     => 'exchanged',
                'event_type'    => 'exchanged',
                'reason'        => $validated['reason'],
                'snapshot_data' => $oldUnitSnapshot,
                'performed_by'  => auth()->id(),
            ]);
            \App\Models\CustomerInstallment::where('sale_id', $sale->id)->delete();
            $this->syncDefaultEmiSchedule($newSale);
            \App\Models\CustomerInstallment::allocatePaymentStatusForSale($newSale->id);
            // Build rich snapshot of the new unit & sale AFTER modifications and installment sync
            $newUnitSnapshot = $this->buildSaleSnapshot($newSale->id);
            SaleStatusLog::create([
                'sale_id'       => $newSale->id,
                'from_status'   => null,
                'to_status'     => 'active',
                'event_type'    => 'created',
                'reason'        => 'Created via unit exchange from sale ' . $sale->sale_number,
                'snapshot_data' => $newUnitSnapshot,
                'performed_by'  => auth()->id(),
            ]);
            return response()->json(['sale' => $newSale->load(['receipts', 'brokerage', 'unit.floor', 'project', 'customer', 'statusLogs'])]);
        }
        // Build rich snapshot of the unit & sale BEFORE cancellation/returns/resales
        $snapshotData = $this->buildSaleSnapshot($sale->id);

        // sales.refund_amount holds the REMAINING refund balance. When (re-)setting the
        // approved liability here, subtract any payouts already made so a re-save after
        // partial refunds does not reset the balance back to the full liability.
        $newRefundLiability = in_array($validated['status'], ['cancelled', 'returned', 'inactive']) ? (float) ($validated['refund_amount'] ?? 0.00) : null;
        if ($newRefundLiability !== null && $newRefundLiability > 0) {
            $paidRefs = DB::table('vouchers')
                ->where('status', 'Posted')
                ->whereNotNull('reference_no')
                ->pluck('reference_no');
            $alreadyPaidForSale = 0.0;
            foreach ($paidRefs as $refNo) {
                $refData = json_decode($refNo, true);
                if (!empty($refData['allocations']) && is_array($refData['allocations'])) {
                    foreach ($refData['allocations'] as $alloc) {
                        if (($alloc['type'] ?? '') === 'refund' && (int) ($alloc['target_id'] ?? 0) === (int) $sale->id) {
                            $alreadyPaidForSale += (float) ($alloc['amount'] ?? 0);
                        }
                    }
                }
            }
            $newRefundLiability = max(0.0, $newRefundLiability - $alreadyPaidForSale);
        }

        $sale->update([
            'status'                   => $validated['status'],
            'cancellation_reason'      => in_array($validated['status'], ['cancelled', 'returned', 'inactive']) ? $validated['reason'] : $sale->cancellation_reason,
            'cancelled_at'             => in_array($validated['status'], ['cancelled', 'returned', 'inactive']) ? now() : $sale->cancelled_at,
            'is_resale'                => $validated['status'] === 'resale' ? true : $sale->is_resale,
            'cancellation_fee'         => in_array($validated['status'], ['cancelled', 'returned', 'inactive']) ? ($validated['cancellation_fee'] ?? 0.00) : $sale->cancellation_fee,
            'additional_refund_amount' => in_array($validated['status'], ['cancelled', 'returned', 'inactive']) ? ($validated['additional_refund_amount'] ?? 0.00) : $sale->additional_refund_amount,
            'refund_amount'            => $newRefundLiability ?? $sale->refund_amount,
        ]);
        $shouldFreeUnit = in_array($validated['status'], ['cancelled', 'returned', 'resale', 'inactive']);
        if ($shouldFreeUnit) {
            foreach ($sale->saleUnits as $su) {
                Unit::where('id', $su->unit_id)->update([
                    'status'             => 'available',
                    'sale_rate_per_sqft' => null,
                    'sale_amount'        => null,
                    'difference'         => null,
                    'gst_behavior'       => 'none',
                    'gst_amount'         => 0.00,
                ]);
            }
            \App\Models\CustomerInstallment::where('sale_id', $sale->id)->delete();
        }
        SaleStatusLog::create([
            'sale_id'      => $sale->id,
            'from_status'  => $fromStatus,
            'to_status'    => $validated['status'],
            'event_type'   => $validated['status'],
            'reason'       => $validated['reason'],
            'snapshot_data'=> $snapshotData,
            'performed_by' => auth()->id(),
        ]);
        return response()->json(['sale' => $sale->load(['receipts', 'brokerage', 'unit.floor', 'project', 'customer'])]);
    }
    private function buildSaleSnapshot(int $saleId, array $extraMeta = []): array
    {
        $saleFull = Sale::with(['unit.unitType', 'unit.floor', 'project', 'customer', 'receipts', 'saleUnits.unit.unitType', 'saleUnits.unit.floor'])->findOrFail($saleId);
        $installments = \App\Models\CustomerInstallment::where('sale_id', $saleId)->orderBy('installment_no')->get();

        $snapshot = [
            'old_sale' => [
                'id'                     => $saleFull->id,
                'sale_number'            => $saleFull->sale_number,
                'sale_date'              => $saleFull->sale_date ? \Carbon\Carbon::parse($saleFull->sale_date)->format('Y-m-d') : null,
                'agreement_date'         => $saleFull->agreement_date ? \Carbon\Carbon::parse($saleFull->agreement_date)->format('Y-m-d') : null,
                'status'                 => $saleFull->status,
                'payment_plan'           => $saleFull->payment_plan,
                'emi_type'               => $saleFull->emi_type,
                'emi_installment_count'  => $saleFull->emi_installment_count,
                'emi_frequency'          => $saleFull->emi_frequency,
                'first_installment_date' => $saleFull->first_installment_date ? \Carbon\Carbon::parse($saleFull->first_installment_date)->format('Y-m-d') : null,
                'rate_per_sqft'          => (float)$saleFull->rate_per_sqft,
                'sale_amount'            => (float)$saleFull->sale_amount,
                'gst_type'               => $saleFull->gst_type,
                'gst_amount'             => (float)$saleFull->gst_amount,
                'base_amount'            => (float)$saleFull->base_amount,
                'total_amount'           => (float)$saleFull->total_amount,
                'remaining_balance'      => (float)$saleFull->remaining_balance,
                'total_paid'             => (float)$saleFull->receipts->sum('amount'),
            ],
            'old_unit' => [
                'id'                   => $saleFull->unit?->id,
                'door_no'              => $saleFull->unit?->door_no,
                'floor_name'           => $saleFull->unit?->floor?->name,
                'unit_type_name'       => $saleFull->unit?->unitType?->name,
                'built_up_area'        => (float)($saleFull->unit?->built_up_area ?? 0),
                'expected_sale_amount' => (float)($saleFull->unit?->expected_sale_amount ?? 0),
            ],
            'old_units' => $saleFull->saleUnits->map(function ($su) {
                return [
                    'id'                   => $su->unit?->id,
                    'door_no'              => $su->unit?->door_no,
                    'floor_name'           => $su->unit?->floor?->name,
                    'unit_type_name'       => $su->unit?->unitType?->name,
                    'built_up_area'        => (float)($su->unit?->built_up_area ?? 0),
                    'expected_sale_amount' => (float)($su->unit?->expected_sale_amount ?? 0),
                ];
            })->values()->toArray(),
            'customer' => [
                'id'    => $saleFull->customer?->id,
                'name'  => $saleFull->customer?->name,
                'phone' => $saleFull->customer?->phone,
            ],
            'project' => [
                'id'   => $saleFull->project?->id,
                'name' => $saleFull->project?->name,
            ],
            'receipts' => $saleFull->receipts->map(function ($r) {
                return [
                    'id'             => $r->id,
                    'receipt_number' => $r->receipt_number,
                    'receipt_date'   => $r->receipt_date ? \Carbon\Carbon::parse($r->receipt_date)->format('Y-m-d') : null,
                    'amount'         => (float)$r->amount,
                    'payment_mode'   => $r->payment_mode,
                    'reference_no'   => $r->reference_no,
                    'status'         => $r->status ?? 'posted',
                ];
            })->values()->toArray(),
            'installments' => $installments->map(function ($inst) {
                return [
                    'id'             => $inst->id,
                    'installment_no' => $inst->installment_no,
                    'label'          => $inst->label,
                    'due_date'       => $inst->due_date ? \Carbon\Carbon::parse($inst->due_date)->format('Y-m-d') : null,
                    'amount'         => (float)$inst->amount,
                    'status'         => $inst->status,
                    'schedule_type'  => $inst->schedule_type,
                ];
            })->values()->toArray(),
        ];

        return array_merge($snapshot, $extraMeta);
    }
    private function syncDefaultEmiSchedule(Sale $sale, array $milestones = []): void
    {
        CustomerInstallment::where('sale_id', $sale->id)->delete();
        if ($sale->payment_plan !== 'emi') {
            return;
        }
        $totalAmount = (float)$sale->total_amount;
        $remaining = (float)$sale->remaining_balance;
        $downPayment = round($totalAmount - $remaining, 2);
        $startDate = \Carbon\Carbon::parse($sale->agreement_date ?? $sale->sale_date ?? now());
        if ($downPayment > 0) {
            CustomerInstallment::create([
                'sale_id'        => $sale->id,
                'installment_no' => 0,
                'label'          => 'Down Payment',
                'due_date'       => $startDate->toDateString(),
                'amount'         => $downPayment,
                'paid_amount'    => $downPayment,
                'status'         => 'paid',
                'schedule_type'  => 'fixed_emi',
            ]);
        }
        if ($sale->emi_type === 'equal') {
            $numEmi = (int)$sale->emi_installment_count;
            if ($numEmi <= 0) {
                return;
            }
            $emiAmount = round($remaining / $numEmi, 2);
            $firstDateVal = $sale->first_installment_date ? \Carbon\Carbon::parse($sale->first_installment_date) : $startDate->copy()->addMonth();
            for ($i = 1; $i <= $numEmi; $i++) {
                $due = $firstDateVal->copy();
                if ($i > 1) {
                    if ($sale->emi_frequency === 'quarterly') {
                        $due->addMonths(($i - 1) * 3);
                    } else {
                        $due->addMonths($i - 1);
                    }
                }
                $amt = ($i === $numEmi)
                    ? round($remaining - ($emiAmount * ($numEmi - 1)), 2)
                    : $emiAmount;
                if ($amt > 0) {
                    CustomerInstallment::create([
                        'sale_id'        => $sale->id,
                        'installment_no' => $i,
                        'label'          => "EMI {$i}",
                        'due_date'       => $due->toDateString(),
                        'amount'         => $amt,
                        'status'         => 'pending',
                        'schedule_type'  => 'fixed_emi',
                    ]);
                }
            }
        } elseif ($sale->emi_type === 'milestone') {
            $numMilestones = count($milestones);
            if ($numMilestones === 0) {
                return;
            }
            $cumulativeAllocated = 0.0;
            for ($i = 0; $i < $numMilestones; $i++) {
                $m = $milestones[$i];
                $pct = (float)$m['percentage'];
                $due = \Carbon\Carbon::parse($m['due_date']);
                if ($i === $numMilestones - 1) {
                    $amt = round($remaining - $cumulativeAllocated, 2);
                } else {
                    $amt = round($remaining * ($pct / 100.0), 2);
                    $cumulativeAllocated += $amt;
                }
                if ($amt > 0) {
                    CustomerInstallment::create([
                        'sale_id'        => $sale->id,
                        'installment_no' => $i + 1,
                        'label'          => $m['label'],
                        'due_date'       => $due->toDateString(),
                        'amount'         => $amt,
                        'status'         => 'pending',
                        'schedule_type'  => 'milestone_clp',
                    ]);
                }
            }
        }
    }

    protected function generateSaleNumber($projectId, $unitId, $customerId): string
    {
        $project = Project::find($projectId);
        $projectCode = 'PRJ';
        if ($project) {
            if (!empty($project->code)) {
                $projectCode = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', $project->code));
            } else {
                $words = explode(' ', trim($project->name));
                if (count($words) >= 2) {
                    $projectCode = strtoupper(substr($words[0], 0, 3) . '-' . sprintf('%02d', $project->id));
                } else {
                    $projectCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $project->name), 0, 4));
                }
            }
        }

        $unit = Unit::with('unitType')->find($unitId);
        $unitTypeName = 'FLAT';
        $doorNo = '00';
        if ($unit) {
            if ($unit->unitType) {
                $rawName  = strtolower($unit->unitType->name ?? '');
                $category = strtolower($unit->unitType->category ?? '');

                if (str_contains($rawName, 'park') || $category === 'parking') {
                    $unitTypeName = 'PA';
                } elseif (str_contains($rawName, 'apart')) {
                    $unitTypeName = 'AP';
                } elseif (str_contains($rawName, 'flat') || str_contains($rawName, 'bhk')) {
                    $unitTypeName = 'FL';
                } elseif (str_contains($rawName, 'shop')) {
                    $unitTypeName = 'SH';
                } elseif (str_contains($rawName, 'office')) {
                    $unitTypeName = 'OF';
                } else {
                    $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $unit->unitType->name));
                    $unitTypeName = (strlen($clean) > 5) ? substr($clean, 0, 5) : $clean;
                }
            }
            if (!empty($unit->door_no)) {
                $doorNo = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', $unit->door_no));
            }
        }

        $customer = Customer::find($customerId);
        $custSnippet = 'CUST';
        if ($customer && !empty($customer->name)) {
            $cleanName = strtoupper(preg_replace('/[^A-Za-z]/', '', $customer->name));
            if (strlen($cleanName) >= 4) {
                $custSnippet = substr($cleanName, 0, 4);
            } elseif (strlen($cleanName) > 0) {
                $custSnippet = $cleanName;
            }
        }

        $baseSaleNo = "{$projectCode}-{$unitTypeName}-{$doorNo}-{$custSnippet}";

        $saleNo = $baseSaleNo;
        $counter = 1;
        while (Sale::where('sale_number', $saleNo)->exists()) {
            $saleNo = "{$baseSaleNo}-{$counter}";
            $counter++;
        }

        return $saleNo;
    }

    public function processCustomerRefund(Request $request, int|string $id): JsonResponse
    {
        $validated = $request->validate([
            'company_bank_account_id' => 'required|exists:company_bank_accounts,id',
            'refund_amount'           => 'required|numeric|min:0.01',
            'payment_mode'            => 'required|string',
            'reference_no'            => 'nullable|string|max:100',
            'refund_date'             => 'nullable|date',
            'remarks'                 => 'nullable|string|max:500',
        ]);

        $sale = Sale::with(['customer', 'unit', 'project'])->findOrFail($id);

        $trimmedRefInput = trim((string) ($validated['reference_no'] ?? ''));
        if ($trimmedRefInput !== '') {
            $normalizedRefInput = strtolower($trimmedRefInput);
            $duplicateRefFound = DB::table('receipts')
                ->whereNotNull('reference_no')
                ->whereRaw('LOWER(TRIM(reference_no)) = ?', [$normalizedRefInput])
                ->exists();

            if (!$duplicateRefFound) {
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
                        if ($inner !== '' && strtolower($inner) === $normalizedRefInput) {
                            $duplicateRefFound = true;
                            break;
                        }
                    } elseif (strtolower($raw) === $normalizedRefInput) {
                        $duplicateRefFound = true;
                        break;
                    }
                }
            }

            if ($duplicateRefFound) {
                return response()->json([
                    'success' => false,
                    'message' => 'This UTR / Reference No. already exists.',
                    'errors'  => [
                        'reference_no' => ['This reference number already exists.'],
                    ],
                ], 422);
            }
        }

        $refundDateInput = $validated['refund_date'] ?? date('Y-m-d');
        LockInPeriod::assertDateUnlocked($refundDateInput, 'Customer Refund', 'financial');
        LockInPeriod::assertDateUnlocked($sale->sale_date ?? $sale->agreement_date ?? $sale->created_at, 'Customer Refund on Locked Sale', 'financial');

        try {
            DB::transaction(function () use ($sale, $validated, $request) {
                $amount = (float) $validated['refund_amount'];
                $companyBankId = (int) $validated['company_bank_account_id'];
                $paymentMode = $validated['payment_mode'];
                $referenceNo = $validated['reference_no'] ?? null;
                $refundDate = $validated['refund_date'] ?? date('Y-m-d');
                $remarks = $validated['remarks'] ?? '';
                $systemId = $sale->system_id ?? 1;
                $isHistorical = $request->boolean('is_historical');

                // 1. Lock & Update Company Bank Account Balance (skip for historical entries)
                // NOTE: sales.refund_amount holds the REMAINING refund balance still payable.
                // It is set to the full liability at cancellation and reduced by every
                // payout below (step 5). Payouts are also tracked via PY-REF-*
                // voucher allocations (refund_paid); never increment this column.
                // Guard against paying more than the remaining balance refund instead.
                $paidIntake = (float) Receipt::where('sale_id', $sale->id)->sum('amount');
                $refundDue = max(0.0, $paidIntake - (float) ($sale->cancellation_fee ?? 0) + (float) ($sale->additional_refund_amount ?? 0));
                $alreadyPaid = 0.0;
                $postedRefs = DB::table('vouchers')
                    ->where('status', 'Posted')
                    ->whereNotNull('reference_no')
                    ->pluck('reference_no');
                foreach ($postedRefs as $refNo) {
                    $refData = json_decode($refNo, true);
                    if (!empty($refData['allocations']) && is_array($refData['allocations'])) {
                        foreach ($refData['allocations'] as $alloc) {
                            if (($alloc['type'] ?? '') === 'refund' && (int) ($alloc['target_id'] ?? 0) === (int) $sale->id) {
                                $alreadyPaid += (float) ($alloc['amount'] ?? 0);
                            }
                        }
                    }
                }
                $remainingRefund = $refundDue - $alreadyPaid;
                if ($remainingRefund <= 0.009) {
                    throw new \Exception('This return has already been fully refunded. No additional refund can be processed.');
                }
                if ($amount - $remainingRefund > 0.01) {
                    throw new \Exception('Refund amount (Rs. ' . number_format($amount, 2) . ') exceeds the remaining balance refund (Rs. ' . number_format(max(0.0, $remainingRefund), 2) . ').');
                }

                $companyBank = CompanyBankAccount::lockForUpdate()->find($companyBankId);
                if ($companyBank) {
                    $currentBal = (float) ($companyBank->current_balance ?? $companyBank->opening_balance ?? 0);
                    if (!$isHistorical) {
                        if ($amount > $currentBal) {
                            $accDisplayName = $companyBank->bank_name . ($companyBank->account_number ? ' ' . $companyBank->account_number : '');
                            throw new \Exception('Insufficient Bank Funds! Payout amount (Rs. ' . number_format($amount, 2) . ') exceeds available balance in ' . $accDisplayName . ' (Rs. ' . number_format($currentBal, 2) . ').');
                        }
                        $companyBank->current_balance = $currentBal - $amount;
                        $companyBank->save();
                    }
                }

                // 2. Build Reference Allocation JSON for refund tracking
                $refNoJson = json_encode([
                    'allocations' => [
                        [
                            'type'      => 'refund',
                            'target_id' => $sale->id,
                            'amount'    => $amount,
                        ]
                    ],
                    'payment_mode' => $paymentMode,
                    'reference_no' => $referenceNo,
                    'refund_date'  => $refundDate,
                    'company_bank_account_id' => $companyBankId,
                    'remarks' => $remarks
                ]);

                // 3. Create Voucher Record (Payment type)
                $voucherNumber = 'PY-REF-' . date('Ymd-His') . '-' . rand(100, 999);
                $voucher = Voucher::create([
                    'system_id'               => $systemId,
                    'company_bank_account_id' => $companyBankId,
                    'voucher_number'          => $voucherNumber,
                    'type'                    => 'Payment',
                    'date'                    => $refundDate,
                    'reference_no'            => $refNoJson,
                    'narration'               => 'Customer Refund for cancellation on Unit ' . ($sale->unit?->door_no ?? '') . ' (' . ($sale->customer?->name ?? 'Customer') . ') — ' . $paymentMode . ($referenceNo ? ' [Ref: ' . $referenceNo . ']' : '') . ($remarks ? ' (' . $remarks . ')' : '') . ($isHistorical ? ' [Historical]' : ''),
                    'created_by'              => auth()->id() ?? 1,
                    'status'                  => 'Posted',
                ]);

                // Fetch or create corresponding Accounts for VoucherLine foreign key
                $customerAccCode = 'CUST-REC-' . $sale->customer_id;
                $customerAccount = \App\Models\Account::firstOrCreate(
                    ['system_id' => $systemId, 'code' => $customerAccCode],
                    ['name' => 'Customer Receivable - ' . ($sale->customer?->name ?? 'Customer'), 'type' => 'Asset', 'is_active' => true]
                );

                $bankAccCode = 'BANK-' . $companyBankId;
                $bankAccount = \App\Models\Account::firstOrCreate(
                    ['system_id' => $systemId, 'code' => $bankAccCode],
                    ['name' => ($companyBank ? $companyBank->bank_name . ' (' . ($companyBank->account_number ?? '') . ')' : 'Bank Account'), 'type' => 'Asset', 'is_active' => true]
                );

                // Create Voucher Lines for Treasury & Financial Ledger
                \App\Models\VoucherLine::create([
                    'voucher_id'     => $voucher->id,
                    'account_id'     => $customerAccount->id,
                    'debit'          => $amount,
                    'credit'         => 0.00,
                    'line_narration' => 'Customer Refund Payout to ' . ($sale->customer?->name ?? 'Customer'),
                ]);

                \App\Models\VoucherLine::create([
                    'voucher_id'     => $voucher->id,
                    'account_id'     => $bankAccount->id,
                    'debit'          => 0.00,
                    'credit'         => $amount,
                    'line_narration' => ($companyBank ? $companyBank->bank_name : 'Bank Account') . ' Payout',
                ]);

                // 4. Double-Entry Accounting: Ensure VoucherType (CUSTOMER_REFUND) & ChartOfAccounts ('1001', '1010')
                $voucherType = VoucherType::firstOrCreate(
                    ['code' => 'CUSTOMER_REFUND'],
                    [
                        'name'        => 'Customer Refund Voucher',
                        'prefix'      => 'JV-RF',
                        'description' => 'Generated on booking cancellation / refund issue',
                        'is_active'   => true,
                    ]
                );
                $allBankNames = CompanyBankAccount::pluck('bank_name')->filter()->unique()->implode(' / ');
                $bankAccountName = 'Bank Balances (' . ($allBankNames ?: 'Karnataka Bank / HDFC Escrow') . ')';
                $requiredAccounts = [
                '1001' => ['name' => 'Bank Balances', 'type' => 'ASSET'],
                '1010' => ['name' => 'Customer Receivables', 'type' => 'ASSET']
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

                // Generate Journal Voucher Header (journal_vouchers)
                $jvNo = 'JV-RF-' . date('Y') . '-' . str_pad((string)$sale->id, 4, '0', STR_PAD_LEFT);
                $counter = 1;
                while (JournalVoucher::where('voucher_no', $jvNo)->exists()) {
                    $jvNo = 'JV-RF-' . date('Y') . '-' . str_pad((string)$sale->id, 4, '0', STR_PAD_LEFT) . '-' . $counter;
                    $counter++;
                }

                $journalVoucher = JournalVoucher::create([
                    'voucher_no'      => $jvNo,
                    'voucher_type_id' => $voucherType->id,
                    'voucher_date'    => date('Y-m-d'),
                    'reference_id'    => $sale->id,
                    'narration'       => 'Booking Cancellation refund to ' . ($sale->customer?->name ?? 'Customer') . ($remarks ? ' (' . $remarks . ')' : ''),
                    'is_active'       => true,
                ]);

                // Double Entries (journal_entries)
                // 1. Debit Customer Receivables (Liability Cleared / Account '1010')
                JournalEntry::create([
                    'voucher_id'     => $journalVoucher->id,
                    'account_id'     => '1010',
                    'debit_amount'   => $amount,
                    'credit_amount'  => 0.00,
                    'entity_type'    => 'CUSTOMER',
                    'entity_id'      => $sale->customer_id,
                    'line_narration' => 'Customer Receivables (Liability Cleared)',
                ]);

                // 2. Credit Source Bank Account (Bank Asset Decreases / Account '1001')
                JournalEntry::create([
                    'voucher_id'     => $journalVoucher->id,
                    'account_id'     => '1001',
                    'debit_amount'   => 0.00,
                    'credit_amount'  => $amount,
                    'entity_type'    => 'BANK',
                    'entity_id'      => $companyBankId,
                    'line_narration' => ($companyBank ? $companyBank->bank_name : 'Karnataka Bank Account') . ' (Bank Asset Decreases)',
                ]);

                // 5. Reduce the Sale's remaining refund balance by the paid amount,
                // so sales.refund_amount in the DB always holds the balance still payable.
                $existingRefund = (float) ($sale->refund_amount ?? 0);
                $sale->refund_amount = max(0.0, $existingRefund - $amount);
                $sale->save();

                // 6. Log Sale Status Event
                SaleStatusLog::create([
                    'sale_id'       => $sale->id,
                    'from_status'   => $sale->status,
                    'to_status'     => $sale->status,
                    'event_type'    => 'refund_processed',
                    'reason'        => 'Processed customer refund of ₹' . number_format($amount, 2) . ' via ' . $paymentMode . ($companyBank ? ' (' . $companyBank->bank_name . ')' : ''),
                    'performed_by'  => auth()->id(),
                    'snapshot_data' => [
                        'refund_amount' => $amount,
                        'payment_mode' => $paymentMode,
                        'company_bank_account' => $companyBank?->bank_name,
                        'journal_voucher_no' => $journalVoucher->voucher_no,
                        'remarks' => $remarks,
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Customer refund processed successfully.',
            ]);
        } catch (\App\Exceptions\LockInPeriodException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error'   => 'Failed to process refund: ' . $e->getMessage(),
            ], 422);
        }
    }

    public function toggleLock(Request $request, int $id): JsonResponse
    {
        if (!auth()->user()?->hasRole('Super Admin')) {
            return response()->json([
                'message' => 'Only Super Admin can lock or unlock individual sales.',
            ], 403);
        }

        $sale = Sale::findOrFail($id);
        $nextLocked = !$sale->is_locked;
        $sale->is_locked = $nextLocked;
        $sale->locked_by = $nextLocked ? auth()->id() : null;
        $sale->locked_at = $nextLocked ? now() : null;
        $sale->save();

        return response()->json([
            'sale'    => $sale->fresh(),
            'message' => $nextLocked
                ? "Sale {$sale->sale_number} has been locked."
                : "Sale {$sale->sale_number} has been unlocked.",
        ]);
    }

    private function getFinancialEditRestriction(Sale $sale): array
    {
        $sale->loadMissing(['customerInstallments', 'receipts', 'saleUnits.unit.floor', 'unit.floor']);

        $emiCount = $sale->customerInstallments->count();
        $hasEmiGenerated = $emiCount > 0;

        $validReceipts = $sale->receipts->filter(function ($r) {
            $status = strtolower((string) ($r->realization_status ?? ''));
            return !in_array($status, ['bounced', 'cancelled'], true) && (float) $r->amount > 0;
        });

        $receiptsCount = $validReceipts->count();
        $totalPaid = round((float) $validReceipts->sum('amount'), 2);
        $hasPaymentProceeded = $receiptsCount > 0 && $totalPaid > 0;

        $unitNames = [];
        if ($sale->saleUnits && $sale->saleUnits->isNotEmpty()) {
            foreach ($sale->saleUnits as $su) {
                if ($su->unit) {
                    $door = trim((string) $su->unit->door_no);
                    $floor = trim((string) ($su->unit->floor?->name ?? ''));
                    if ($door !== '') {
                        $unitNames[] = $floor !== '' ? "{$door} ({$floor})" : $door;
                    }
                }
            }
        } elseif ($sale->unit) {
            $door = trim((string) $sale->unit->door_no);
            $floor = trim((string) ($sale->unit->floor?->name ?? ''));
            if ($door !== '') {
                $unitNames[] = $floor !== '' ? "{$door} ({$floor})" : $door;
            }
        }

        $unitNames = array_values(array_unique($unitNames));
        $unitLabel = !empty($unitNames) ? implode(', ', $unitNames) : ($sale->sale_number ?: ('Sale #' . $sale->id));

        $reasons = [];
        if ($hasEmiGenerated) {
            $reasons[] = "EMI schedule has been generated ({$emiCount} installment" . ($emiCount === 1 ? '' : 's') . ')';
        }
        if ($hasPaymentProceeded) {
            $reasons[] = 'payment has already proceeded (₹' . number_format($totalPaid, 2) . " across {$receiptsCount} receipt" . ($receiptsCount === 1 ? '' : 's') . ')';
        }

        $isRestricted = $hasEmiGenerated || $hasPaymentProceeded;
        $message = $isRestricted
            ? "Cannot edit amount, units, or payment/EMI entries for Unit(s): {$unitLabel} because " . implode(' and ', $reasons) . '.'
            : null;

        return [
            'is_restricted'         => $isRestricted,
            'has_emi_generated'     => $hasEmiGenerated,
            'emi_count'             => $emiCount,
            'has_payment_proceeded' => $hasPaymentProceeded,
            'receipts_count'        => $receiptsCount,
            'total_paid'            => $totalPaid,
            'unit_names'            => $unitNames,
            'unit_label'            => $unitLabel,
            'message'               => $message,
        ];
    }

    private function detectRestrictedFinancialChanges(Sale $sale, array $payload): bool
    {
        if (array_key_exists('sale_date', $payload)) {
            $existingSaleDate = $sale->sale_date ? $sale->sale_date->format('Y-m-d') : '';
            $submittedSaleDate = !empty($payload['sale_date'])
                ? \Carbon\Carbon::parse($payload['sale_date'])->format('Y-m-d')
                : '';
            if ($existingSaleDate !== $submittedSaleDate) {
                return true;
            }
        }

        if (array_key_exists('payment_plan', $payload)) {
            $existingPlan = $sale->payment_plan ?: 'lump_sum';
            if ($existingPlan !== (string) $payload['payment_plan']) {
                return true;
            }
            if ($existingPlan === 'emi') {
                if (array_key_exists('emi_installment_count', $payload)
                    && (int) ($sale->emi_installment_count ?? 12) !== (int) $payload['emi_installment_count']) {
                    return true;
                }
                if (array_key_exists('emi_frequency', $payload)
                    && ($sale->emi_frequency ?: 'monthly') !== (string) ($payload['emi_frequency'] ?: 'monthly')) {
                    return true;
                }
                if (!empty($sale->first_installment_date) && array_key_exists('first_installment_date', $payload)) {
                    $existingFirst = \Carbon\Carbon::parse($sale->first_installment_date)->format('Y-m-d');
                    $submittedFirst = !empty($payload['first_installment_date'])
                        ? \Carbon\Carbon::parse($payload['first_installment_date'])->format('Y-m-d')
                        : '';
                    if ($existingFirst !== $submittedFirst) {
                        return true;
                    }
                }
            }
        }

        if (array_key_exists('final_discount', $payload)
            && abs((float) ($sale->final_discount ?? 0) - (float) ($payload['final_discount'] ?? 0)) > 0.01) {
            return true;
        }

        if (array_key_exists('broker_involved', $payload)) {
            $existingBroker = $sale->brokerage;
            $submittedBrokerInvolved = filter_var($payload['broker_involved'], FILTER_VALIDATE_BOOLEAN);
            if ((bool) $existingBroker !== $submittedBrokerInvolved) {
                return true;
            }
            if ($existingBroker) {
                if ((int) $existingBroker->broker_id !== (int) ($payload['broker_id'] ?? 0)) {
                    return true;
                }
                $existingBType = $existingBroker->commission_type ?: 'percentage';
                if ($existingBType !== (string) ($payload['brokerage_type'] ?? 'percentage')) {
                    return true;
                }
                $existingBVal = $existingBType === 'percentage'
                    ? (float) ($existingBroker->commission_percent ?? 0)
                    : (float) ($existingBroker->commission_amount ?? 0);
                if (abs($existingBVal - (float) ($payload['brokerage_value'] ?? 0)) > 0.01) {
                    return true;
                }
                if (($existingBroker->status ?: 'pending') !== (string) ($payload['brokerage_status'] ?? 'pending')) {
                    return true;
                }
            }
        }

        if (array_key_exists('initial_payment_amount', $payload)) {
            $initialReceipt = $sale->receipts->firstWhere('remarks', 'Initial payment at sale creation');
            $existingInitAmt = $initialReceipt ? (float) $initialReceipt->amount : 0.0;
            $submittedInitAmt = (float) ($payload['initial_payment_amount'] ?? 0);
            if (abs($existingInitAmt - $submittedInitAmt) > 0.01) {
                return true;
            }
            if ($initialReceipt && $existingInitAmt > 0) {
                if (array_key_exists('payment_mode', $payload)
                    && (string) ($initialReceipt->payment_mode ?? '') !== (string) ($payload['payment_mode'] ?? '')) {
                    return true;
                }
                if (array_key_exists('reference_no', $payload)
                    && (string) ($initialReceipt->reference_no ?? '') !== (string) ($payload['reference_no'] ?? '')) {
                    return true;
                }
                if (array_key_exists('bank_id', $payload)
                    && (string) ($initialReceipt->bank_id ?? '') !== (string) ($payload['bank_id'] ?? '')) {
                    return true;
                }
                if (array_key_exists('initial_payment_date', $payload)) {
                    $existingRecDate = $initialReceipt->receipt_date
                        ? \Carbon\Carbon::parse($initialReceipt->receipt_date)->format('Y-m-d')
                        : '';
                    $submittedRecDate = !empty($payload['initial_payment_date'])
                        ? \Carbon\Carbon::parse($payload['initial_payment_date'])->format('Y-m-d')
                        : '';
                    if ($existingRecDate !== $submittedRecDate) {
                        return true;
                    }
                }
            }
        }

        if (array_key_exists('extra_works', $payload)) {
            $submittedExtra = is_array($payload['extra_works']) ? array_values($payload['extra_works']) : [];
            $existingExtra = $sale->extraWorks->values();
            if (count($submittedExtra) !== $existingExtra->count()) {
                return true;
            }
            foreach ($existingExtra as $idx => $ew) {
                $row = $submittedExtra[$idx] ?? null;
                if (!$row) {
                    return true;
                }
                if ((string) $ew->description !== (string) ($row['description'] ?? '')) {
                    return true;
                }
                if ((string) ($ew->gst_type ?? 'none') !== (string) ($row['gst_type'] ?? 'none')) {
                    return true;
                }
                if (abs((float) ($ew->gst_percentage ?? 0) - (float) ($row['gst_percentage'] ?? 0)) > 0.01) {
                    return true;
                }
                $expectedDisplayAmt = ($ew->gst_type === 'inclusive') ? (float) $ew->line_total : (float) $ew->amount;
                if (abs($expectedDisplayAmt - (float) ($row['amount'] ?? 0)) > 0.05) {
                    return true;
                }
            }
        }

        if (array_key_exists('units', $payload)) {
            $submittedUnits = is_array($payload['units']) ? array_values($payload['units']) : [];
            if ($sale->saleUnits->isNotEmpty()) {
                $existingUnits = $sale->saleUnits->values();
                if (count($submittedUnits) !== $existingUnits->count()) {
                    return true;
                }
                foreach ($existingUnits as $idx => $su) {
                    $row = $submittedUnits[$idx] ?? null;
                    if (!$row) {
                        return true;
                    }
                    if ((int) $su->unit_id !== (int) ($row['unit_id'] ?? 0)) {
                        return true;
                    }
                    if (abs((float) $su->base_amount - (float) ($row['sale_amount'] ?? 0)) > 0.05) {
                        return true;
                    }
                    if (abs((float) $su->rate_per_sqft - (float) ($row['sale_rate_per_sqft'] ?? $row['rate_per_sqft'] ?? 0)) > 0.05) {
                        return true;
                    }
                    if (array_key_exists('gst_amount', $row) && $row['gst_amount'] !== '' && $row['gst_amount'] !== null
                        && abs((float) $su->gst_amount - (float) $row['gst_amount']) > 0.05) {
                        return true;
                    }
                    if (array_key_exists('rate_per_sqft', $row) && $su->unit) {
                        $isParking = $su->unit->unitType && (
                            strtolower((string) $su->unit->unitType->name) === 'parking'
                            || strtolower((string) $su->unit->unitType->category) === 'parking'
                        );
                        if (!$isParking && abs((float) $su->unit->expected_rate_per_sqft - (float) $row['rate_per_sqft']) > 0.05) {
                            return true;
                        }
                    }
                }
            } elseif ($sale->unit_id) {
                if (count($submittedUnits) !== 1) {
                    return true;
                }
                $row = $submittedUnits[0] ?? [];
                if ((int) $sale->unit_id !== (int) ($row['unit_id'] ?? 0)) {
                    return true;
                }
                if (abs((float) $sale->sale_amount - (float) ($row['sale_amount'] ?? 0)) > 0.05) {
                    return true;
                }
                if (abs((float) $sale->rate_per_sqft - (float) ($row['sale_rate_per_sqft'] ?? $row['rate_per_sqft'] ?? 0)) > 0.05) {
                    return true;
                }
                if (array_key_exists('gst_amount', $row) && $row['gst_amount'] !== '' && $row['gst_amount'] !== null
                    && abs((float) $sale->gst_amount - (float) $row['gst_amount']) > 0.05) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Fetch active internal marketing staff with their default commission rules.
     */
    private function getMarketingEmployees()
    {
        $user = auth()->user();

        return Employee::with('employeeType:id,code,name,is_commission_eligible')
            ->where('status', 'active')
            ->whereHas('employeeType', function ($q) {
                $q->where('is_commission_eligible', true)
                  ->orWhere('code', 'marketing');
            })
            ->when($user && !$user->hasMultiSystemAccess() && $user->system_id, function ($q) use ($user) {
                $q->where('system_id', $user->system_id);
            })
            ->orderBy('name')
            ->get(['id', 'employee_id', 'name', 'designation', 'employee_type_id', 'commission_type', 'commission_rate'])
            ->map(function (Employee $emp) {
                return [
                    'id'              => (int) $emp->id,
                    'employee_id'     => $emp->employee_id,
                    'name'            => $emp->name,
                    'designation'     => $emp->designation ?: 'Marketing',
                    'commission_type' => in_array($emp->commission_type, ['percentage', 'fixed'], true) ? $emp->commission_type : 'percentage',
                    'commission_rate' => $emp->commission_rate !== null ? (float) $emp->commission_rate : 0.0,
                ];
            })
            ->values();
    }

    /**
     * Calculate internal marketing staff commission for a single booked unit strictly from that unit's sale amount.
     * Completely independent of external agent/brokerage.
     */
    private function resolveUnitMarketingCommission(?int $empId, ?MarketingUnitAssignment $unitAssignment, array $item, float $unitBaseAmount): array
    {
        if (!$empId) {
            return [
                'employee_id'       => null,
                'commission_type'   => null,
                'commission_rate'   => null,
                'commission_amount' => 0.0,
            ];
        }

        $emp = Employee::find($empId);
        if (!$emp) {
            return [
                'employee_id'       => null,
                'commission_type'   => null,
                'commission_rate'   => null,
                'commission_amount' => 0.0,
            ];
        }

        if ($unitAssignment && (int) $unitAssignment->employee_id === $empId) {
            $type = in_array($unitAssignment->commission_type, ['percentage', 'fixed'], true)
                ? $unitAssignment->commission_type
                : 'percentage';
            $rate = round((float) $unitAssignment->commission_rate, 2);
        } else {
            $submittedType = $item['marketing_commission_type'] ?? null;
            $type = in_array($submittedType, ['percentage', 'fixed'], true)
                ? $submittedType
                : (in_array($emp->commission_type, ['percentage', 'fixed'], true) ? $emp->commission_type : 'percentage');

            if (array_key_exists('marketing_commission_rate', $item) && $item['marketing_commission_rate'] !== null && $item['marketing_commission_rate'] !== '') {
                $rate = round((float) $item['marketing_commission_rate'], 2);
            } else {
                $rate = round((float) ($emp->commission_rate ?? 0), 2);
            }
        }

        if ($type === 'percentage') {
            $rate = min(100.0, max(0.0, $rate));
            $amount = round($unitBaseAmount * ($rate / 100), 2);
        } else {
            $rate = max(0.0, $rate);
            $amount = round($rate, 2);
        }

        return [
            'employee_id'       => $emp->id,
            'commission_type'   => $type,
            'commission_rate'   => $rate,
            'commission_amount' => $amount,
        ];
    }
}