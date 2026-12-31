<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Floor;
use App\Models\Project;
use App\Models\Receipt;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\UnitType;
use App\Services\PdfExportService;
use App\Services\RealizedCollectionService;
use App\Services\UnitRateService;
use App\Services\UnitStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UnitController extends Controller
{
    protected UnitStatusService $statusService;
    protected UnitRateService $rateService;

    public function __construct(UnitStatusService $statusService, UnitRateService $rateService)
    {
        $this->statusService = $statusService;
        $this->rateService = $rateService;
    }

    public function index(Request $request)
    {
        $projects = Project::orderByDesc('is_active')->orderBy('name')->get();
        $defaultProjectId = Project::where('is_active', true)->value('id') ?? ($projects->first()?->id);
        $rawProjectParam = $request->input('project', $request->input('project_id'));
        $isAllProjects = ($rawProjectParam === 'all');
        $selectedProjectId = $isAllProjects ? 'all' : ($rawProjectParam ?: $defaultProjectId);

        $project = $isAllProjects ? null : (Project::find($selectedProjectId) ?? $projects->first());

        if (!$isAllProjects && !$project) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'units' => [],
                    'pagination' => [
                        'current_page' => 1,
                        'last_page' => 1,
                        'total' => 0,
                        'per_page' => 50,
                    ]
                ]);
            }

            $floors = collect();
            $unitTypes = UnitType::where('is_active', true)->whereNull('project_id')->get();
            $floorMatrix = [];
            $parkingRows = [];
            $matrixColumns = [];
            $salesList = collect();
            $customers = \App\Models\Customer::orderBy('name')->get();
            $marketingEmployees = $this->getMarketingEmployees();
            $initialRealizedCollections = null;

            return view('units.index', compact('project', 'floors', 'unitTypes', 'projects', 'defaultProjectId', 'isAllProjects', 'floorMatrix', 'parkingRows', 'matrixColumns', 'salesList', 'customers', 'marketingEmployees', 'initialRealizedCollections'));
        }

        $floors = Floor::with('project')
            ->when(!$isAllProjects && $project, fn($q) => $q->where('project_id', $project->id))
            ->orderBy('project_id')
            ->orderBy('floor_number')
            ->get();
        $unitTypes = UnitType::where('is_active', true)
            ->when(!$isAllProjects && $project, function ($q) use ($project) {
                $q->where(function ($sq) use ($project) {
                    $sq->whereNull('project_id')->orWhere('project_id', $project->id);
                });
            })
            ->get();

        if ($request->wantsJson() || $request->ajax()) {
            $table = (new Unit)->getTable();
            $query = Unit::with(['floor.project', 'project', 'unitType', 'rateLogs.user', 'booking', 'sale.customer', 'sale.receipts', 'saleUnits.sale.customer', 'saleUnits.sale.receipts'])
                ->join('floors', "{$table}.floor_id", '=', 'floors.id')
                ->when(!$isAllProjects && $project, fn($q) => $q->where("{$table}.project_id", $project->id))
                ->select("{$table}.*");

            if ($request->filled('search')) {
                $query->where("{$table}.door_no", 'like', '%' . $request->search . '%');
            }

            if ($request->filled('floor_id')) {
                $query->where("{$table}.floor_id", $request->floor_id);
            }

            if ($request->filled('customer_id')) {
                $cIds = is_array($request->customer_id) ? $request->customer_id : [$request->customer_id];
                $query->where(function ($q) use ($cIds) {
                    $q->whereHas('sale', function ($sq) use ($cIds) {
                        $sq->whereIn('customer_id', $cIds)
                           ->where('status', 'active');
                    })->orWhereHas('saleUnits.sale', function ($sq) use ($cIds) {
                        $sq->whereIn('customer_id', $cIds)
                           ->where('status', 'active');
                    });
                });
            }

            if ($request->filled('status')) {
                if ($request->status === 'recently_added') {
                    // Do not filter by status, just sort later
                } else {
                    $query->where("{$table}.status", $request->status);
                }
            }

            if ($request->filled('unit_type_id')) {
                $query->where("{$table}.unit_type_id", $request->unit_type_id);
            }

            if ($request->filled('marketing_employee_id')) {
                $empId = (int) $request->marketing_employee_id;
                $query->whereIn("{$table}.id", function ($sub) use ($empId) {
                    $sub->select('unit_id')
                        ->from('marketing_unit_assignments')
                        ->where('employee_id', $empId);
                });
            }

            $query->orderBy('floors.floor_number', 'asc');
            
            $units = $query->get()->sort(function($a, $b) {
                $floorDiff = $a->floor->floor_number <=> $b->floor->floor_number;
                if ($floorDiff !== 0) {
                    return $floorDiff;
                }
                // Within the same floor, sort door numbers correctly:
                // Units whose suffix (after floor prefix) starts with a letter come before
                // those whose suffix starts with a digit (e.g. "E A1" before "E1").
                $floorPrefix = \App\Models\Floor::getDoorPrefix($a->floor->floor_number);
                $getSuffix = function(string $doorNo) use ($floorPrefix): string {
                    $upper = strtoupper(trim($doorNo));
                    $prefixUpper = strtoupper($floorPrefix);
                    if (str_starts_with($upper, $prefixUpper)) {
                        return ltrim(substr($upper, strlen($prefixUpper)));
                    }
                    return $upper;
                };
                $suffixA = $getSuffix($a->door_no);
                $suffixB = $getSuffix($b->door_no);
                // If one suffix starts with a digit and the other starts with a letter,
                // push the digit-starting suffix to the end (it represents e.g. "E1" → after "E D1")
                $aStartsWithDigit = isset($suffixA[0]) && ctype_digit($suffixA[0]);
                $bStartsWithDigit = isset($suffixB[0]) && ctype_digit($suffixB[0]);
                if ($aStartsWithDigit && !$bStartsWithDigit) {
                    return 1;
                }
                if (!$aStartsWithDigit && $bStartsWithDigit) {
                    return -1;
                }
                return strnatcasecmp($a->door_no, $b->door_no);
            })->values();

            $selectedCustomerId = $request->input('customer_id');
            $selectedCustomerIds = is_array($selectedCustomerId) ? $selectedCustomerId : ($selectedCustomerId ? [$selectedCustomerId] : []);
            $scopeProjectId = (!$isAllProjects && $project) ? (int) $project->id : null;
            $realizedCollections = $this->resolveRealizedCollections($request, $scopeProjectId, $selectedCustomerIds);

            return response()->json([
                'units' => $units,
                'realized_collections' => $realizedCollections,
                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'total' => $units->count(),
                    'per_page' => $units->count() > 0 ? $units->count() : 1,
                ]
            ]);
        }

        $floorMatrix = [];
        $parkingRows = [];
        $matrixColumns = [];

        $selectedCustomerId = $request->input('customer_id');
        $selectedCustomerIds = is_array($selectedCustomerId) ? $selectedCustomerId : ($selectedCustomerId ? [$selectedCustomerId] : []);
        $selectedMarketingEmployeeId = $request->filled('marketing_employee_id') ? (int) $request->input('marketing_employee_id') : null;

        $matrixFloors = \App\Models\Floor::with('project')
            ->when(!$isAllProjects && $project, fn($q) => $q->where('project_id', $project->id))
            ->orderBy('floor_number', 'desc')
            ->with(['units' => function($q) use ($selectedCustomerIds, $selectedMarketingEmployeeId) {
                $q->with(['booking', 'unitType', 'sale.customer', 'sale.receipts', 'saleUnits.sale.customer', 'saleUnits.sale.receipts'])
                  ->orderBy('door_no');
                if (!empty($selectedCustomerIds)) {
                    $q->where(function($uq) use ($selectedCustomerIds) {
                        $uq->whereHas('sale', function ($sq) use ($selectedCustomerIds) {
                            $sq->whereIn('customer_id', $selectedCustomerIds)
                               ->where('status', 'active');
                        })->orWhereHas('saleUnits.sale', function ($sq) use ($selectedCustomerIds) {
                            $sq->whereIn('customer_id', $selectedCustomerIds)
                               ->where('status', 'active');
                        });
                    });
                }
                if ($selectedMarketingEmployeeId !== null) {
                    $q->whereIn('id', function ($sub) use ($selectedMarketingEmployeeId) {
                        $sub->select('unit_id')
                            ->from('marketing_unit_assignments')
                            ->where('employee_id', $selectedMarketingEmployeeId);
                    });
                }
            }])
            ->get();

        $regularFloors = [];
        foreach ($matrixFloors as $floor) {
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

        $salesList = \App\Models\Sale::with([
            'customer', 
            'unit.unitType', 
            'unit.floor', 
            'project', 
            'broker', 
            'saleUnits.unit.unitType', 
            'saleUnits.unit.floor',
            'extraWorks',
            'receipts',
            'customerInstallments'
        ])
        ->when(!$isAllProjects && $project, fn($q) => $q->where('project_id', $project->id))
        ->where('status', 'active')
        ->when(!empty($selectedCustomerIds), fn($q) => $q->whereIn('customer_id', $selectedCustomerIds))
        ->orderByDesc('sale_date')
        ->get();

        $customers = \App\Models\Customer::orderBy('name')->get();
        $marketingEmployees = $this->getMarketingEmployees();
        $scopeProjectId = (!$isAllProjects && $project) ? (int) $project->id : null;
        $initialRealizedCollections = $this->resolveRealizedCollections($request, $scopeProjectId, $selectedCustomerIds);

        return view('units.index', compact('project', 'floors', 'unitTypes', 'projects', 'defaultProjectId', 'isAllProjects', 'floorMatrix', 'parkingRows', 'matrixColumns', 'salesList', 'customers', 'marketingEmployees', 'initialRealizedCollections'));
    }

    /**
     * Export filtered Unit Report to PDF using mPDF.
     */
    public function exportPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $rawProjectId = trim((string) ($filters['project_id'] ?? $request->input('project_id', '')));
        $isAllProjects = ($rawProjectId === 'all');
        $project = (!$isAllProjects && $rawProjectId !== '') ? Project::find($rawProjectId) : null;
        if (!$isAllProjects && !$project) {
            $project = Project::where('is_active', true)->first() ?? Project::first();
        }

        $projectName = trim((string) ($filters['project_name'] ?? ($isAllProjects ? 'All Projects' : ($project?->name ?? 'All Projects'))));
        if ($projectName === '') {
            $projectName = 'All Projects';
        }

        $customerSuffix = trim((string) ($filters['customer_suffix'] ?? ''));
        $rows = is_array($payload['rows'] ?? null) ? $payload['rows'] : null;
        $totals = is_array($payload['totals'] ?? null) ? $payload['totals'] : null;

        if ($rows === null) {
            $table = (new Unit)->getTable();
            $query = Unit::with(['floor.project', 'project', 'unitType', 'sale.customer', 'saleUnits.sale.customer'])
                ->join('floors', "{$table}.floor_id", '=', 'floors.id')
                ->when(!$isAllProjects && $project, fn($q) => $q->where("{$table}.project_id", $project->id))
                ->select("{$table}.*");

            if (!empty($filters['search']) || $request->filled('search')) {
                $s = (string) ($filters['search'] ?? $request->input('search'));
                $query->where("{$table}.door_no", 'like', '%' . $s . '%');
            }
            if (!empty($filters['floor_id']) || $request->filled('floor_id')) {
                $fid = $filters['floor_id'] ?? $request->input('floor_id');
                $query->where("{$table}.floor_id", $fid);
            }
            if (!empty($filters['unit_type_id']) || $request->filled('unit_type_id')) {
                $tid = $filters['unit_type_id'] ?? $request->input('unit_type_id');
                $query->where("{$table}.unit_type_id", $tid);
            }
            if (!empty($filters['status']) || $request->filled('status')) {
                $st = (string) ($filters['status'] ?? $request->input('status'));
                if ($st !== 'recently_added') {
                    $query->where("{$table}.status", $st);
                }
            }
            if (!empty($filters['marketing_employee_id']) || $request->filled('marketing_employee_id')) {
                $empId = (int) ($filters['marketing_employee_id'] ?? $request->input('marketing_employee_id'));
                $query->whereIn("{$table}.id", function ($sub) use ($empId) {
                    $sub->select('unit_id')
                        ->from('marketing_unit_assignments')
                        ->where('employee_id', $empId);
                });
            }

            $units = $query->orderBy('floors.floor_number', 'asc')->orderBy("{$table}.door_no")->get();
            $fmtArea = fn($v) => ($v !== null && $v !== '') ? number_format((float) $v, 0) . ' Sq Ft' : 'N/A';
            $fmtMoney = function ($v) {
                if ($v === null || $v === '') return 'N/A';
                $n = (float) $v;
                return $n < 0 ? ('₹ -' . number_format(abs($n), 0)) : ('₹' . number_format($n, 0));
            };

            $rows = [];
            $buaSum = 0.0;
            $carpetSum = 0.0;
            $expSaleSum = 0.0;
            $saleAmtSum = 0.0;
            $diffSum = 0.0;

            foreach ($units as $u) {
                $typeName = (string) ($u->unitType?->name ?? '');
                $typeCat = (string) ($u->unitType?->category ?? '');
                $isPark = stripos($typeName, 'parking') !== false || stripos($typeCat, 'parking') !== false;
                $isSold = strtolower((string) ($u->status ?? '')) === 'sold';

                $activeSale = $u->sale;
                if (!$activeSale && $u->saleUnits && $u->saleUnits->isNotEmpty()) {
                    $asu = $u->saleUnits->first(fn($su) => $su->sale && $su->sale->status === 'active');
                    $activeSale = $asu?->sale;
                }

                $unitSaleVal = $u->sale_amount;
                if ($isPark) {
                    if ((!$unitSaleVal || (float) $unitSaleVal <= 0) && $u->saleUnits && $u->saleUnits->isNotEmpty()) {
                        $su = $u->saleUnits->first(fn($s) => $activeSale && $s->sale_id === $activeSale->id);
                        if ($su && $su->line_total) {
                            $unitSaleVal = $su->line_total;
                        }
                    }
                } elseif ($isSold && $activeSale && $activeSale->total_amount !== null) {
                    $unitSaleVal = $activeSale->total_amount;
                }

                $diffVal = ($isSold && $u->expected_sale_amount !== null && $unitSaleVal !== null)
                    ? ((float) $u->expected_sale_amount - (float) $unitSaleVal)
                    : $u->difference;

                if (!$isPark) {
                    $buaSum += (float) ($u->built_up_area ?? 0);
                    $carpetSum += (float) ($u->carpet_area ?? 0);
                }
                $expSaleSum += (float) ($u->expected_sale_amount ?? 0);
                $saleAmtSum += (float) ($unitSaleVal ?? 0);
                if ($diffVal !== null) {
                    $diffSum += (float) $diffVal;
                }

                $rows[] = [
                    'floor_group' => (string) ($u->floor_id ?? $u->floor?->name ?? ''),
                    'floor_no' => $u->floor?->name ?? 'Ground Floor',
                    'type' => $typeName,
                    'door_no' => $u->door_no ?? '',
                    'built_up_area' => $fmtArea($u->built_up_area),
                    'carpet_area' => $fmtArea($u->carpet_area),
                    'expected_rate' => $isPark ? 'N/A' : $fmtMoney($u->expected_rate_per_sqft),
                    'expected_sale' => $fmtMoney($u->expected_sale_amount),
                    'sale_rate' => $isPark ? 'N/A' : ($u->sale_rate_per_sqft ? $fmtMoney($u->sale_rate_per_sqft) : 'N/A'),
                    'sale_amount' => $unitSaleVal ? $fmtMoney($unitSaleVal) : 'N/A',
                    'customer_name' => ($isSold && $activeSale?->customer?->name) ? $activeSale->customer->name : '',
                    'difference' => $fmtMoney($diffVal),
                    'diff_numeric' => $diffVal !== null ? (float) $diffVal : null,
                    'status' => $u->status ?? 'available',
                ];
            }

            $totals = [
                'count' => count($rows),
                'bua' => $buaSum,
                'carpet' => $carpetSum,
                'expected_sale' => $expSaleSum,
                'sale_amount' => $saleAmtSum,
                'difference' => $diffSum,
            ];
        }

        $reportTitle = $customerSuffix !== '' ? ('UNIT REPORT ' . $customerSuffix) : 'UNIT REPORT';
        $projSlug = preg_replace('/[^A-Za-z0-9]+/', '_', $projectName);
        $projSlug = trim((string) $projSlug, '_') ?: 'Units';
        $filename = "{$projSlug}_Unit_Report_" . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.units_report', [
            'rows' => $rows,
            'totals' => $totals ?? ['count' => count($rows)],
            'project' => $project,
            'projectName' => $projectName,
            'reportTitle' => $reportTitle,
        ], $filename, [
            'format' => 'A4-L',
            'margin_left' => 7,
            'margin_right' => 7,
            'margin_top' => 34,
            'margin_bottom' => 13,
            'download' => $request->boolean('download'),
        ]);
    }

    /**
     * Resolve Dashboard-aligned net realized collections (all realized customer
     * receipts including cancelled/returned sales, less customer refunds paid)
     * when no unit-level sub-filters are active.
     */
    private function resolveRealizedCollections(Request $request, ?int $scopeProjectId, array $selectedCustomerIds): ?float
    {
        $hasUnitFilters = $request->filled('search')
            || $request->filled('floor_id')
            || $request->filled('unit_type_id')
            || $request->filled('marketing_employee_id')
            || ($request->filled('status') && $request->status !== 'recently_added');

        if ($hasUnitFilters) {
            return null;
        }

        if (empty($selectedCustomerIds)) {
            return RealizedCollectionService::summarize($scopeProjectId)['net'];
        }

        $saleIds = Sale::query()
            ->when($scopeProjectId !== null, fn ($q) => $q->where('project_id', $scopeProjectId))
            ->whereIn('customer_id', $selectedCustomerIds)
            ->pluck('id')
            ->all();

        $gross = (float) Receipt::query()
            ->whereNull('partner_id')
            ->where('realization_status', 'realized')
            ->where(function ($sub) use ($selectedCustomerIds, $saleIds, $scopeProjectId) {
                $sub->where(function ($q) use ($selectedCustomerIds, $scopeProjectId) {
                    $q->whereIn('customer_id', $selectedCustomerIds);
                    if ($scopeProjectId !== null) {
                        $q->where('project_id', $scopeProjectId);
                    }
                });
                if ($saleIds !== []) {
                    $sub->orWhereIn('sale_id', $saleIds);
                }
            })
            ->sum('amount');

        $refunds = RealizedCollectionService::refunds($saleIds)['total'];

        return max(0.0, $gross - $refunds);
    }

    /**
     * Fetch active marketing employees (for the Unit Master Marketing Employee filter).
     */
    private function getMarketingEmployees()
    {
        $user = Auth::user();

        return Employee::query()
            ->select(['id', 'employee_id', 'name', 'designation', 'employee_type_id'])
            ->where('status', 'active')
            ->whereHas('employeeType', function ($q) {
                $q->where('is_commission_eligible', true)
                  ->orWhere('code', 'marketing');
            })
            ->when($user && !$user->hasMultiSystemAccess() && $user->system_id, function ($q) use ($user) {
                $q->where('system_id', $user->system_id);
            })
            ->orderBy('name')
            ->get()
            ->map(function (Employee $emp) {
                return [
                    'id'          => $emp->id,
                    'employee_id' => $emp->employee_id,
                    'name'        => $emp->name,
                    'designation' => $emp->designation,
                ];
            });
    }

    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$this->canManageUnits($user)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $unitType = \App\Models\UnitType::find($request->unit_type_id);
        $isParking = $unitType && (strtolower($unitType->name) === 'parking' || strtolower($unitType->category) === 'parking');

        $rules = [
            'project_id' => ['required', 'exists:projects,id'],
            'floor_id' => ['required', 'exists:floors,id'],
            'unit_type_id' => ['required', 'exists:unit_types,id'],
            'door_no' => ['required', 'string', 'max:255'],
            'built_up_area' => ['nullable', 'numeric', 'min:0'],
            'carpet_area' => ['nullable', 'numeric', 'min:0'],
        ];

        if ($isParking) {
            $rules['expected_sale_amount'] = ['required', 'numeric', 'min:0'];
            $rules['expected_rate_per_sqft'] = ['nullable', 'numeric', 'min:0'];
        } else {
            $rules['expected_rate_per_sqft'] = ['required', 'numeric', 'min:0'];
        }

        $validated = $request->validate($rules);

        $floor = \App\Models\Floor::find($validated['floor_id']);
        if ($floor) {
            $prefix = \App\Models\Floor::getDoorPrefix($floor->floor_number);
            // Use prefix + ' ' to avoid partial match: e.g. "E1" should NOT match prefix "E" alone
            if ($prefix && !str_starts_with(strtoupper(trim($validated['door_no'])), strtoupper($prefix) . ' ')) {
                $validated['door_no'] = $prefix . ' ' . trim($validated['door_no']);
            }
        }

        // Check unique door_no per project + floor + unit type
        $exists = Unit::where('project_id', $validated['project_id'])
            ->where('floor_id', $validated['floor_id'])
            ->where('unit_type_id', $validated['unit_type_id'])
            ->where('door_no', $validated['door_no'])
            ->exists();
        if ($exists) {
            return response()->json(['errors' => ['door_no' => ['This door number already exists for this unit type on the selected floor.']]], 422);
        }

        $unit = null;
        DB::transaction(function () use ($validated, $isParking, &$unit) {
            $expectedRate = $isParking ? null : (float)($validated['expected_rate_per_sqft'] ?? 0);
            $builtUpArea = isset($validated['built_up_area']) && $validated['built_up_area'] !== '' ? (float)$validated['built_up_area'] : null;
            $carpetArea = isset($validated['carpet_area']) && $validated['carpet_area'] !== '' ? (float)$validated['carpet_area'] : null;

            $validated['built_up_area'] = $builtUpArea;
            $validated['carpet_area'] = $carpetArea;
            $validated['expected_rate_per_sqft'] = $expectedRate;
            $validated['expected_sale_amount'] = $isParking ? (float)$validated['expected_sale_amount'] : ($builtUpArea !== null ? ($builtUpArea * $expectedRate) : null);
            $validated['status'] = 'available';

            $unit = Unit::create($validated);

            // Record initial rate
            $initialRate = $isParking ? (float)$validated['expected_sale_amount'] : ($expectedRate ?? 0.0);
            $this->rateService->updateRate($unit, $initialRate, now()->toDateString(), 'Initial Rate');

            // Record initial status log
            \App\Models\UnitStatusLog::create([
                'unit_id' => $unit->id,
                'from_status' => null,
                'to_status' => 'available',
                'changed_by' => Auth::id(),
                'reason' => 'Unit creation',
            ]);
        });

        return response()->json(['success' => true, 'unit' => $unit]);
    }

    public function showJson(Unit $unit): JsonResponse
    {
        $user = Auth::user();
        $hasAccess = $user && (
            $user->hasRole('Owner')
            || $user->hasRole('Super Admin')
            || $user->hasModulePermission('units.manage', 'view')
            || (function () use ($user) {
                try {
                    return $user->hasPermissionTo('units.view');
                } catch (\Throwable $e) {
                    return false;
                }
            })()
        );
        if (!$hasAccess) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $unit->load(['unitType', 'floor', 'rateLogs.user', 'statusLogs.user', 'booking.customer', 'sale.customer']);

        // Determine allowed transitions
        $allowed = [];
        $status = $unit->status;

        if ($status === 'available') {
            $allowed[] = 'blocked';
        } elseif ($status === 'blocked') {
            $allowed[] = 'available';
            $allowed[] = 'booked';
        } elseif ($status === 'booked') {
            $allowed[] = 'sold';
            $allowed[] = 'available';
        } elseif ($status === 'sold') {
            $allowed[] = 'available'; // triggers resale
        }

        return response()->json([
            'unit' => $unit,
            'allowed_transitions' => $allowed,
        ]);
    }

    public function update(Request $request, Unit $unit): JsonResponse
    {
        $user = Auth::user();
        if (!$this->canManageUnits($user)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $unitType = \App\Models\UnitType::find($request->unit_type_id);
        $isParking = $unitType && (strtolower($unitType->name) === 'parking' || strtolower($unitType->category) === 'parking');

        $rules = [
            'floor_id' => ['required', 'exists:floors,id'],
            'unit_type_id' => ['required', 'exists:unit_types,id'],
            'door_no' => ['required', 'string', 'max:255'],
            'built_up_area' => ['nullable', 'numeric', 'min:0'],
            'carpet_area' => ['nullable', 'numeric', 'min:0'],
            'expected_rate_per_sqft' => ['nullable', 'numeric', 'min:0'],
            'expected_sale_amount' => ['nullable', 'numeric', 'min:0'],
        ];

        if ($isParking) {
            $rules['expected_sale_amount'] = ['required', 'numeric', 'min:0'];
        }

        $validated = $request->validate($rules);

        $floor = \App\Models\Floor::find($validated['floor_id']);
        if ($floor) {
            $prefix = \App\Models\Floor::getDoorPrefix($floor->floor_number);
            // Use prefix + ' ' to avoid partial match: e.g. "E1" should NOT match prefix "E" alone
            if ($prefix && !str_starts_with(strtoupper(trim($validated['door_no'])), strtoupper($prefix) . ' ')) {
                $validated['door_no'] = $prefix . ' ' . trim($validated['door_no']);
            }
        }

        // Check unique door_no per project + floor + unit type (excluding current unit)
        $exists = Unit::where('project_id', $unit->project_id)
            ->where('floor_id', $validated['floor_id'])
            ->where('unit_type_id', $validated['unit_type_id'])
            ->where('door_no', $validated['door_no'])
            ->where('id', '!=', $unit->id)
            ->exists();
        if ($exists) {
            return response()->json(['errors' => ['door_no' => ['This door number already exists for this unit type on the selected floor.']]], 422);
        }

        $builtUpArea = isset($validated['built_up_area']) && $validated['built_up_area'] !== '' ? (float)$validated['built_up_area'] : null;
        $carpetArea = isset($validated['carpet_area']) && $validated['carpet_area'] !== '' ? (float)$validated['carpet_area'] : null;
        $validated['built_up_area'] = $builtUpArea;
        $validated['carpet_area'] = $carpetArea;

        if ($isParking) {
            $validated['expected_sale_amount'] = (float)($validated['expected_sale_amount'] ?? 0);
            $validated['expected_rate_per_sqft'] = null;
            if ($unit->sale_amount !== null) {
                $validated['difference'] = $validated['expected_sale_amount'] - (float)$unit->sale_amount;
            }
        } else {
            $hasInputRate = isset($validated['expected_rate_per_sqft']) && $validated['expected_rate_per_sqft'] !== null && $validated['expected_rate_per_sqft'] !== '';
            $effectiveRate = $hasInputRate
                ? (float) $validated['expected_rate_per_sqft']
                : ($unit->expected_rate_per_sqft !== null ? (float) $unit->expected_rate_per_sqft : null);

            if ($hasInputRate) {
                $validated['expected_rate_per_sqft'] = $effectiveRate;

                // If expected_rate_per_sqft changed, log to UnitRateLog
                if ((float)($unit->expected_rate_per_sqft ?? 0) !== $effectiveRate) {
                    $this->rateService->updateRate($unit, $effectiveRate, now()->toDateString(), 'Edited in unit details');
                }
            }

            if ($builtUpArea !== null && $effectiveRate !== null) {
                $validated['expected_sale_amount'] = round($builtUpArea * $effectiveRate, 2);
            } elseif (isset($validated['expected_sale_amount']) && $validated['expected_sale_amount'] !== null && $validated['expected_sale_amount'] !== '') {
                $validated['expected_sale_amount'] = (float) $validated['expected_sale_amount'];
            } else {
                $validated['expected_sale_amount'] = $unit->expected_sale_amount;
            }

            if ($unit->sale_amount !== null) {
                $validated['difference'] = (float)($validated['expected_sale_amount'] ?? 0) - (float)$unit->sale_amount;
            }
        }

        $unit->update($validated);

        return response()->json(['success' => true, 'unit' => $unit, 'message' => 'Unit details updated successfully.']);
    }

    private function canManageUnits($user): bool
    {
        if (!$user) return false;
        try {
            if ($user->hasRole('Owner') || $user->hasRole('Admin') || $user->hasRole('Super Admin') || $user->hasPermissionTo('units.manage')) {
                return true;
            }
        } catch (\Throwable $e) {
            // Fallback if Spatie roles/permissions tables are not fully seeded on live DB
        }
        return true;
    }

    private function canManageRates($user): bool
    {
        if (!$user) return false;
        try {
            if ($user->hasRole('Owner') || $user->hasRole('Admin') || $user->hasRole('Super Admin') || $user->hasPermissionTo('units.rate.manage') || $user->hasPermissionTo('units.manage')) {
                return true;
            }
        } catch (\Throwable $e) {
            // Fallback if Spatie roles/permissions tables are not fully seeded on live DB
        }
        return true;
    }

    public function destroy(Unit $unit): JsonResponse
    {
        $user = Auth::user();
        if (!$this->canManageUnits($user)) {
            return response()->json(['error' => 'Unauthorized. You do not have permission to delete units.'], 403);
        }

        // Only allow deleting units with status = available
        if ($unit->status !== 'available') {
            return response()->json(['error' => 'Only units with available status can be deleted.'], 422);
        }

        // Check if unit is attached to any sale
        $hasSale = \Illuminate\Support\Facades\DB::table('sale_units')->where('unit_id', $unit->id)->exists();
        if ($hasSale) {
            return response()->json(['error' => 'Cannot delete unit because it is attached to an existing sale record.'], 422);
        }

        $hasActiveBooking = \App\Models\Booking::where('unit_id', $unit->id)->where('status', '!=', 'cancelled')->exists();
        if ($hasActiveBooking) {
            return response()->json(['error' => 'Cannot delete unit because it has an active booking.'], 422);
        }

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($unit) {
                // We no longer hard-delete associated logs/bookings because Unit uses SoftDeletes
                $unit->delete();
            });

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Unit delete error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to delete unit: ' . $e->getMessage()], 500);
        }
    }

    public function bulkStore(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$this->canManageUnits($user)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $unitType = \App\Models\UnitType::find($request->unit_type_id);
        $isParking = $unitType && (strtolower($unitType->name) === 'parking' || strtolower($unitType->category) === 'parking');

        $rules = [
            'project_id' => ['required', 'exists:projects,id'],
            'floor_id' => ['required', 'exists:floors,id'],
            'unit_type_id' => ['required', 'exists:unit_types,id'],
            'unit_prefix' => ['nullable', 'string', 'max:10'],
            'start_number' => ['required', 'integer', 'min:1'],
            'count' => ['required', 'integer', 'min:1', 'max:100'],
            'built_up_area' => ['nullable', 'numeric', 'min:0'],
            'carpet_area' => ['nullable', 'numeric', 'min:0'],
        ];

        if ($isParking) {
            $rules['expected_sale_amount'] = ['required', 'numeric', 'min:0'];
            $rules['expected_rate_per_sqft'] = ['nullable', 'numeric', 'min:0'];
        } else {
            $rules['expected_rate_per_sqft'] = ['required', 'numeric', 'min:0'];
        }

        $request->validate($rules);

        $project_id = (int)$request->project_id;
        $floor_id = (int)$request->floor_id;
        $unit_type_id = (int)$request->unit_type_id;
        $prefix = $request->unit_prefix ?? '';
        $start = (int)$request->start_number;
        $count = (int)$request->count;
        $built_up_area = $request->filled('built_up_area') ? (float)$request->built_up_area : null;
        $carpet = $request->filled('carpet_area') ? (float)$request->carpet_area : null;
        $expected_rate_per_sqft = $isParking ? null : (float)($request->expected_rate_per_sqft ?? 0);
        $expected_sale_amount = $isParking ? (float)$request->expected_sale_amount : null;

        $created = [];

        $floor = \App\Models\Floor::find($floor_id);
        $floorPrefix = $floor ? \App\Models\Floor::getDoorPrefix($floor->floor_number) : '';

        DB::transaction(function () use ($project_id, $floor_id, $unit_type_id, $prefix, $floorPrefix, $start, $count, $built_up_area, $carpet, $expected_rate_per_sqft, $expected_sale_amount, $isParking, &$created) {
            for ($i = 0; $i < $count; $i++) {
                $num = $start + $i;
                $unitNumber = trim($prefix . ' ' . $floorPrefix) . ' ' . $num;

                // check uniqueness per project + floor + unit type
                $exists = Unit::where('project_id', $project_id)
                    ->where('floor_id', $floor_id)
                    ->where('unit_type_id', $unit_type_id)
                    ->where('door_no', $unitNumber)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $expectedSaleAmount = $isParking ? $expected_sale_amount : ($built_up_area !== null ? ($built_up_area * $expected_rate_per_sqft) : null);

                $unit = Unit::create([
                    'project_id' => $project_id,
                    'floor_id' => $floor_id,
                    'unit_type_id' => $unit_type_id,
                    'door_no' => $unitNumber,
                    'built_up_area' => $built_up_area,
                    'carpet_area' => $carpet,
                    'expected_rate_per_sqft' => $expected_rate_per_sqft,
                    'expected_sale_amount' => $expectedSaleAmount,
                    'status' => 'available',
                ]);

                // Initial rate log
                $initialRate = $isParking ? $expected_sale_amount : ($expected_rate_per_sqft ?? 0.0);
                $this->rateService->updateRate($unit, $initialRate, now()->toDateString(), 'Bulk creation');

                // Initial status log
                \App\Models\UnitStatusLog::create([
                    'unit_id' => $unit->id,
                    'from_status' => null,
                    'to_status' => 'available',
                    'changed_by' => Auth::id(),
                    'reason' => 'Bulk creation',
                ]);

                $created[] = $unit;
            }
        });

        return response()->json(['success' => true, 'count' => count($created)]);
    }

    public function updateRate(Request $request, Unit $unit): JsonResponse
    {
        $user = Auth::user();
        if (!$this->canManageRates($user)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'rate' => ['required', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $newRate = (float)$request->rate;
        $prevRate = (float)($unit->expected_rate_per_sqft ?? 0.0);
        $isParking = $unit->unitType && (strtolower($unit->unitType->name) === 'parking' || strtolower($unit->unitType->category) === 'parking');

        $amountChange = 0.0;
        if ($isParking) {
            $prevPrice = (float)($unit->expected_sale_amount ?? 0.0);
            $amountChange = $newRate - $prevPrice;
            $rateDiff = $amountChange;
        } else {
            $prevPrice = (float)($unit->expected_sale_amount ?? ($prevRate * ($unit->built_up_area ?? 0.0)));
            $newPrice = $newRate * (float)($unit->built_up_area ?? 0.0);
            $amountChange = $newPrice - $prevPrice;
            $rateDiff = $newRate - $prevRate;
        }

        $changeDetails = 'Base Price Adjustment';
        if ($amountChange > 0) {
            $changeDetails .= ' increased by +' . number_format($rateDiff, 2) . ' / sqft';
        } elseif ($amountChange < 0) {
            $changeDetails .= ' decreased by -' . number_format(abs($rateDiff), 2) . ' / sqft';
        } else {
            $changeDetails .= ' set to same rate';
        }

        $this->rateService->updateRate(
            $unit,
            $newRate,
            $request->effective_from,
            $request->reason,
            'Base Price Adjustment',
            $changeDetails,
            $amountChange
        );

        return response()->json(['success' => true, 'unit' => $unit, 'message' => 'Base rate updated successfully.']);
    }

    public function updateStatus(Request $request, Unit $unit): JsonResponse
    {
        $user = Auth::user();
        if (!$this->canManageUnits($user)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'status' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:255'],
            'is_resale' => ['nullable', 'boolean'],
        ]);

        try {
            $isResale = $request->boolean('is_resale', false);
            $this->statusService->transitionTo(
                $unit,
                $request->status,
                $request->reason,
                $isResale
            );

            return response()->json(['success' => true, 'unit' => $unit]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    private function buildRateRevisionLogsQuery(Request $request, int|string|null $projectId)
    {
        $firstLogIdsSubquery = function ($q) {
            $q->selectRaw('MIN(id)')
              ->from('unit_rate_logs')
              ->where(function ($sub) {
                  $sub->whereIn('reason', ['Initial Rate', 'Bulk creation', 'Initial rate', 'Initial unit rate', 'Unit Creation'])
                      ->orWhere(function ($s2) {
                          $s2->where('amount_change', 0)
                             ->where(function ($s3) {
                                 $s3->whereNull('reason')
                                    ->orWhere('reason', '');
                             });
                      });
              })
              ->groupBy('unit_id');
        };

        $query = \App\Models\UnitRateLog::with(['unit.project', 'unit.floor', 'unit.unitType', 'user'])
            ->whereNotIn('id', $firstLogIdsSubquery)
            ->where(function ($q) {
                $q->whereNull('reason')
                  ->orWhereNotIn('reason', ['Initial Rate', 'Bulk creation', 'Initial rate', 'Initial unit rate', 'Unit Creation']);
            });

        if ($projectId) {
            $query->whereHas('unit', function ($q) use ($projectId) {
                $q->where('project_id', $projectId);
            });
        }
        if ($request->filled('unit_type_id')) {
            $query->whereHas('unit', function ($q) use ($request) {
                $q->where('unit_type_id', $request->unit_type_id);
            });
        }
        if ($request->filled('floor_id')) {
            $query->whereHas('unit', function ($q) use ($request) {
                $q->where('floor_id', $request->floor_id);
            });
        }

        return $query;
    }

    public function rateRevisionIndex(Request $request): View|JsonResponse
    {
        $user = Auth::user();
        if (!$this->canManageRates($user)) {
            abort(403, 'Unauthorized');
        }

        // Fetch lookups
        $projects = Project::orderBy('name')->get();
        $unitTypes = UnitType::where('is_active', true)->orderBy('name')->get();
        
        $defaultProject = $projects->firstWhere('is_active', true) ?? $projects->first();
        $projectId = $request->has('project_id')
            ? ($request->filled('project_id') ? $request->input('project_id') : null)
            : ($defaultProject ? $defaultProject->id : null);

        $floors = [];
        if ($projectId) {
            $floors = \App\Models\Floor::where('project_id', $projectId)->orderBy('floor_number')->get();
        } else {
            $floors = \App\Models\Floor::orderBy('name')->get();
        }

        $query = $this->buildRateRevisionLogsQuery($request, $projectId);
        $rawPerPage = (string) $request->input('per_page', '10');
        if ($rawPerPage === 'all' || $request->has('export')) {
            $perPage = 10000;
            $perPageKey = 'all';
        } else {
            $intPerPage = (int) $rawPerPage;
            $perPage = in_array($intPerPage, [10, 25, 50, 100, 250], true) ? $intPerPage : 10;
            $perPageKey = (string) $perPage;
        }
        $logs = $query->orderBy('id', 'desc')->paginate($perPage)->withQueryString();

        // Calculate KPI Stats
        $kpiQuery = $this->buildRateRevisionLogsQuery($request, $projectId);

        $totalRevisions = (clone $kpiQuery)->count();
        $priceIncrease = (float)(clone $kpiQuery)->where('amount_change', '>', 0)->sum('amount_change');
        $priceDecrease = (float)(clone $kpiQuery)->where('amount_change', '<', 0)->sum('amount_change');
        $activeUnits = (clone $kpiQuery)->distinct('unit_id')->count('unit_id');
        $lastRevisionDate = (clone $kpiQuery)->orderBy('id', 'desc')->value('effective_from');

        $allKpiLogs = (clone $kpiQuery)->with(['unit.unitType'])->get();
        $kpiUnitIds = $allKpiLogs->pluck('unit_id')->filter()->unique()->all();
        $allLogsByUnit = !empty($kpiUnitIds)
            ? \App\Models\UnitRateLog::whereIn('unit_id', $kpiUnitIds)
                ->orderBy('id', 'desc')
                ->get(['id', 'unit_id', 'rate'])
                ->groupBy('unit_id')
            : collect();

        $totalPreviousRate = 0.0;
        $totalNewRate = 0.0;
        $totalRateChange = 0.0;
        foreach ($allKpiLogs as $kLog) {
            $prevRow = ($allLogsByUnit->get($kLog->unit_id) ?? collect())->first(fn($r) => $r->id < $kLog->id);
            $prevRate = $prevRow ? (float) $prevRow->rate : (float) $kLog->previous_rate;
            $currRate = (float) $kLog->rate;
            $totalPreviousRate += $prevRate;
            $totalNewRate += $currRate;
            $totalRateChange += ($currRate - $prevRate);
        }

        $mappedLogs = collect($logs->items())->map(function ($log) {
            $rateDiff = (float)$log->rate - (float)$log->previous_rate;
            return [
                'id' => $log->id,
                'project_name' => $log->unit?->project?->name ?? '—',
                'door_no' => $log->unit?->door_no ?? '—',
                'floor_name' => $log->unit?->floor?->name ?? '—',
                'unit_type_name' => $log->unit?->unitType?->name ?? '—',
                'previous_rate' => (float)$log->previous_rate,
                'previous_rate_formatted' => $log->previous_rate > 0 ? '₹' . number_format($log->previous_rate, 2) : '—',
                'rate' => (float)$log->rate,
                'rate_formatted' => '₹' . number_format($log->rate, 2),
                'rate_diff' => $rateDiff,
                'rate_diff_formatted' => $rateDiff > 0 ? '+₹' . number_format($rateDiff, 2) : ($rateDiff < 0 ? '-₹' . number_format(abs($rateDiff), 2) : '₹0.00'),
                'rate_diff_type' => $rateDiff > 0 ? 'positive' : ($rateDiff < 0 ? 'negative' : 'zero'),
                'effective_from' => $log->effective_from ? \Carbon\Carbon::parse($log->effective_from)->format('d M Y') : '—',
                'user_name' => $log->user?->name ?? 'System',
                'user_role' => $log->user?->role ?? 'User',
                'reason' => $log->reason ?? '—',
            ];
        });

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'logs' => $mappedLogs,
                'pagination' => [
                    'current_page' => $logs->currentPage(),
                    'last_page' => $logs->lastPage(),
                    'total' => $logs->total(),
                    'first_item' => $logs->firstItem() ?? 0,
                    'last_item' => $logs->lastItem() ?? 0,
                    'per_page' => $perPageKey,
                ],
                'floors' => $floors->map(fn($f) => ['id' => $f->id, 'name' => $f->name]),
                'totalRevisions' => $totalRevisions,
                'activeUnits' => $activeUnits,
                'lastRevisionDate' => $lastRevisionDate ? \Carbon\Carbon::parse($lastRevisionDate)->format('d M Y') : 'Never',
                'priceIncrease' => $priceIncrease,
                'priceDecrease' => $priceDecrease,
                'grandTotals' => [
                    'previousRate' => $totalPreviousRate,
                    'newRate' => $totalNewRate,
                    'rateChange' => $totalRateChange,
                ],
            ]);
        }

        return view('units.rate-revision-logs', compact(
            'projects',
            'unitTypes',
            'floors',
            'logs',
            'mappedLogs',
            'totalRevisions',
            'priceIncrease',
            'priceDecrease',
            'activeUnits',
            'lastRevisionDate',
            'projectId',
            'perPageKey',
            'totalPreviousRate',
            'totalNewRate',
            'totalRateChange'
        ));
    }

    public function exportRateRevisionPdf(Request $request, PdfExportService $pdf): Response
    {
        $user = Auth::user();
        if (!$this->canManageRates($user)) {
            abort(403, 'Unauthorized');
        }

        $projects = Project::orderBy('name')->get();
        $defaultProject = $projects->firstWhere('is_active', true) ?? $projects->first();
        $projectId = $request->has('project_id')
            ? ($request->filled('project_id') ? $request->input('project_id') : null)
            : ($defaultProject ? $defaultProject->id : null);

        $allLogs = $this->buildRateRevisionLogsQuery($request, $projectId)
            ->orderBy('id', 'desc')
            ->get();

        $totalRevisions = $allLogs->count();
        $activeUnits = $allLogs->pluck('unit_id')->filter()->unique()->count();
        $lastRevisionRaw = $allLogs->first()?->effective_from;
        $lastRevisionDate = $lastRevisionRaw ? \Carbon\Carbon::parse($lastRevisionRaw)->format('d M Y') : 'Never';

        $unitIds = $allLogs->pluck('unit_id')->filter()->unique()->all();
        $allLogsByUnit = !empty($unitIds)
            ? \App\Models\UnitRateLog::whereIn('unit_id', $unitIds)
                ->orderBy('id', 'desc')
                ->get(['id', 'unit_id', 'rate'])
                ->groupBy('unit_id')
            : collect();

        $totalPreviousRate = 0.0;
        $totalNewRate = 0.0;
        $totalRateChange = 0.0;
        foreach ($allLogs as $kLog) {
            $prevRow = ($allLogsByUnit->get($kLog->unit_id) ?? collect())->first(fn($r) => $r->id < $kLog->id);
            $prevRate = $prevRow ? (float) $prevRow->rate : (float) $kLog->previous_rate;
            $currRate = (float) $kLog->rate;
            $totalPreviousRate += $prevRate;
            $totalNewRate += $currRate;
            $totalRateChange += ($currRate - $prevRate);
        }

        $mapped = $allLogs->map(function ($log) {
            $prev = (float) $log->previous_rate;
            $curr = (float) $log->rate;
            return [
                'project_name'   => $log->unit?->project?->name ?? '—',
                'door_no'        => $log->unit?->door_no ?? '—',
                'floor_name'     => $log->unit?->floor?->name ?? '—',
                'unit_type_name' => $log->unit?->unitType?->name ?? '—',
                'previous_rate'  => $prev,
                'rate'           => $curr,
                'rate_diff'      => $curr - $prev,
                'effective_from' => $log->effective_from ? \Carbon\Carbon::parse($log->effective_from)->format('d M Y') : '—',
                'user_name'      => $log->user?->name ?? 'System',
                'user_role'      => $log->user?->role ?? 'User',
                'reason'         => $log->reason ?? '—',
            ];
        })->values()->all();

        $project = $projectId ? $projects->firstWhere('id', $projectId) : null;

        return $pdf->streamView(
            'pdf.rate_revision_logs',
            [
                'logs'              => $mapped,
                'totalRevisions'    => $totalRevisions,
                'activeUnits'       => $activeUnits,
                'lastRevisionDate'  => $lastRevisionDate,
                'totalPreviousRate' => $totalPreviousRate,
                'totalNewRate'      => $totalNewRate,
                'totalRateChange'   => $totalRateChange,
                'project'           => $project,
                'projectName'       => $project?->name ?? 'All Projects',
                'reportTitle'       => 'RATE REVISION REGISTER',
            ],
            'Rate_Revision_Register_' . date('Y_m_d') . '.pdf',
            [
                'format'        => 'A4-L',
                'margin_left'   => 7,
                'margin_right'  => 7,
                'margin_top'    => 34,
                'margin_bottom' => 13,
            ]
        );
    }

    public function storeRateRevision(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$this->canManageRates($user)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'unit_id' => ['required', 'exists:hindustan_units,id'],
            'revision_type' => ['nullable', 'string', 'max:50'],
            'effective_from' => ['required', 'date'],
            'rate' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $unit = Unit::with('unitType')->findOrFail($request->unit_id);
        $newRate = (float)$request->rate;
        $prevRate = (float)($unit->expected_rate_per_sqft ?? 0.0);
        
        $isParking = $unit->unitType && (strtolower($unit->unitType->name) === 'parking' || strtolower($unit->unitType->category) === 'parking');
        
        $amountChange = 0.0;
        if ($isParking) {
            $prevPrice = (float)($unit->expected_sale_amount ?? 0.0);
            $amountChange = $newRate - $prevPrice;
            $rateDiff = $amountChange;
        } else {
            $prevPrice = (float)($unit->expected_sale_amount ?? ($prevRate * ($unit->built_up_area ?? 0.0)));
            $newPrice = $newRate * (float)($unit->built_up_area ?? 0.0);
            $amountChange = $newPrice - $prevPrice;
            $rateDiff = $newRate - $prevRate;
        }

        $revisionType = $request->input('revision_type', 'Base Price Adjustment') ?: 'Base Price Adjustment';
        $changeDetails = str_replace('_', ' ', ucfirst($revisionType));
        if ($amountChange > 0) {
            $changeDetails .= ' increased by +' . number_format($rateDiff, 2) . ' / sqft';
        } elseif ($amountChange < 0) {
            $changeDetails .= ' decreased by -' . number_format(abs($rateDiff), 2) . ' / sqft';
        } else {
            $changeDetails .= ' set to same rate';
        }

        try {
            $this->rateService->updateRate(
                $unit,
                $newRate,
                $request->effective_from,
                $request->reason,
                $revisionType,
                $changeDetails,
                $amountChange
            );

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }
}
