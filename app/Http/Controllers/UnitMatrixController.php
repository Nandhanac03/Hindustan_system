<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\Floor;
use App\Models\Unit;
use App\Models\UnitType;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\PdfExportService;
use Illuminate\Http\Response;

class UnitMatrixController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildMatrixData($request);

        return view('unit-matrix.index', $data);
    }

    public function exportPdf(Request $request, PdfExportService $pdf): Response
    {
        $data = $this->buildMatrixData($request);
        /** @var Project|null $project */
        $project = $data['project'];
        $floorMatrix = $data['floorMatrix'];
        $parkingRows = $data['parkingRows'];
        $selectedStatus = strtolower(trim((string) ($data['selectedStatus'] ?? '')));
        if ($selectedStatus === 'all') {
            $selectedStatus = '';
        }

        // Compute summary totals across all floor + parking units (matching index.blade.php)
        $totalUnitsCount = 0;
        $availableCount = 0;
        $blockedCount = 0;
        $soldCount = 0;
        $bookedCount = 0;
        $parkingCount = 0;
        $parkingSoldCount = 0;

        foreach ($floorMatrix as $row) {
            foreach ($row['columns'] as $u) {
                if (!$u) {
                    continue;
                }
                $totalUnitsCount++;
                $st = strtolower((string) $u->status);
                if ($st === 'sold') {
                    $soldCount++;
                } elseif ($st === 'blocked') {
                    $blockedCount++;
                } elseif ($st === 'available') {
                    $availableCount++;
                } elseif ($st === 'booked') {
                    $bookedCount++;
                }
            }
        }

        foreach ($parkingRows as $pRow) {
            foreach ($pRow['units'] as $pUnit) {
                $parkingCount++;
                $totalUnitsCount++;
                $pst = strtolower((string) $pUnit->status);
                if ($pst === 'sold') {
                    $soldCount++;
                    $parkingSoldCount++;
                } elseif ($pst === 'blocked') {
                    $blockedCount++;
                } elseif ($pst === 'available') {
                    $availableCount++;
                } elseif ($pst === 'booked') {
                    $bookedCount++;
                }
            }
        }

        // Build combined visual matrix rows in exact UI order
        $reversedFloors = array_reverse($floorMatrix);
        $validParking = [];
        foreach ($parkingRows as $pRow) {
            if ($pRow['units']->count() === 0) {
                continue;
            }
            $validParking[] = [
                'display_name' => $pRow['floor']->name,
                'floor_number' => $pRow['floor']->floor_number ?? 0,
                'is_parking_row' => true,
                'units' => collect($pRow['units'])->sortBy('door_no', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            ];
        }
        usort($validParking, fn ($a, $b) => $a['floor_number'] <=> $b['floor_number']);

        $combinedFloors = [];
        $hasAddedParking = false;
        foreach ($reversedFloors as $row) {
            $unitsCol = collect($row['columns'])->filter()->values();
            $firstUnit = $unitsCol->first();
            $isParkingFloor = $firstUnit && (
                ($firstUnit->unitType && stripos($firstUnit->unitType->name, 'park') !== false)
                || stripos((string) $firstUnit->door_no, 'P') === 0
            );

            $combinedFloors[] = [
                'display_name' => $row['display_name'],
                'floor_number' => $row['floor']->floor_number ?? 0,
                'is_parking_row' => $isParkingFloor,
                'units' => $unitsCol,
            ];

            if (strtolower(trim((string) $row['display_name'])) === 'floor 3') {
                foreach ($validParking as $vp) {
                    $combinedFloors[] = $vp;
                }
                $hasAddedParking = true;
            }
        }
        if (!$hasAddedParking && !empty($validParking)) {
            $combinedFloors = array_merge($combinedFloors, $validParking);
        }

        $maxGridCols = 0;
        foreach ($combinedFloors as $cf) {
            $cnt = $cf['units']->count();
            if ($cnt > $maxGridCols) {
                $maxGridCols = $cnt;
            }
        }

        // Detailed units list (filtered by status & customer filter if active)
        $detailUnits = collect($data['allUnits'])
            ->filter(function ($u) use ($selectedStatus) {
                if ($selectedStatus === '') {
                    return true;
                }
                return strtolower((string) $u->status) === $selectedStatus;
            })
            ->sortBy([
                fn ($a, $b) => ($a->floor?->floor_number ?? 0) <=> ($b->floor?->floor_number ?? 0),
                fn ($a, $b) => strnatcasecmp((string) $a->door_no, (string) $b->door_no),
            ])
            ->values();

        $projectName = $project?->name ?? 'All Projects';
        $statusLabel = $selectedStatus !== '' ? ucfirst($selectedStatus) : 'All Statuses';
        $reportTitle = $selectedStatus !== ''
            ? ('UNIT MATRIX & AVAILABILITY — ' . strtoupper($selectedStatus))
            : 'UNIT MATRIX & AVAILABILITY REPORT';

        $projSlug = preg_replace('/[^A-Za-z0-9]+/', '_', $projectName);
        $projSlug = trim((string) $projSlug, '_') ?: 'Units';
        $statusSlug = $selectedStatus !== '' ? ('_' . ucfirst($selectedStatus)) : '';
        $filename = "{$projSlug}_Unit_Matrix{$statusSlug}_" . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.units_matrix', [
            'project' => $project,
            'projectName' => $projectName,
            'reportTitle' => $reportTitle,
            'selectedStatus' => $selectedStatus,
            'statusLabel' => $statusLabel,
            'selectedCustomerNames' => $data['selectedCustomerNames'],
            'combinedFloors' => $combinedFloors,
            'maxGridCols' => $maxGridCols,
            'detailUnits' => $detailUnits,
            'summaryCounts' => [
                'total' => $totalUnitsCount,
                'available' => $availableCount,
                'blocked' => $blockedCount,
                'sold' => $soldCount,
                'booked' => $bookedCount,
                'parking' => $parkingCount,
                'parking_sold' => $parkingSoldCount,
            ],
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
     * Build shared matrix data for both the /units-matrix view and PDF export.
     *
     * @return array<string, mixed>
     */
    private function buildMatrixData(Request $request): array
    {
        $projects = Project::orderBy('name')->get();
        $selectedProjectId = $request->input('project', $request->input('project_id', Project::where('is_active', true)->value('id') ?? ($projects->first()?->id)));

        $project = Project::find($selectedProjectId) ?? $projects->first();

        $floors = $project ? Floor::where('project_id', $project->id)->orderBy('floor_number')->get() : collect();
        $unitTypes = UnitType::where('is_active', true)
            ->where(function ($q) use ($project) {
                if ($project) {
                    $q->whereNull('project_id')->orWhere('project_id', $project->id);
                } else {
                    $q->whereNull('project_id');
                }
            })
            ->get();
        $customers = Customer::orderBy('name')->get();

        $selectedStatus = $request->input('status');

        $floorMatrix = [];
        $parkingRows = [];
        $matrixColumns = [];

        $selectedCustomerId = $request->input('customer_id');
        $selectedCustomerIds = is_array($selectedCustomerId) ? array_filter($selectedCustomerId) : ($selectedCustomerId ? [$selectedCustomerId] : []);
        $selectedCustomerNames = !empty($selectedCustomerIds)
            ? $customers->whereIn('id', $selectedCustomerIds)->pluck('name')->values()->all()
            : [];

        if ($project) {
            $matrixFloors = Floor::where('project_id', $project->id)
                ->orderBy('floor_number', 'desc')
                ->with(['units' => function($q) use ($selectedCustomerIds) {
                    $q->with(['booking', 'unitType', 'sale.customer', 'saleUnits.sale.customer'])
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
                }])
                ->get();

            $allUnitsQuery = Unit::with(['floor', 'unitType', 'booking', 'sale.customer', 'saleUnits.sale.customer'])
                ->where('project_id', $project->id);

            if (!empty($selectedCustomerIds)) {
                $allUnitsQuery->where(function ($uq) use ($selectedCustomerIds) {
                    $uq->whereHas('sale', function ($sq) use ($selectedCustomerIds) {
                        $sq->whereIn('customer_id', $selectedCustomerIds)
                           ->where('status', 'active');
                    })->orWhereHas('saleUnits.sale', function ($sq) use ($selectedCustomerIds) {
                        $sq->whereIn('customer_id', $selectedCustomerIds)
                           ->where('status', 'active');
                    });
                });
            }

            $allUnits = $allUnitsQuery
                ->orderBy('floor_id')
                ->orderBy('door_no')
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

            $salesList = Sale::with([
                'customer', 
                'unit.unitType', 
                'unit.floor', 
                'project', 
                'broker', 
                'saleUnits.unit.unitType', 
                'saleUnits.unit.floor',
                'extraWorks'
            ])
            ->where('project_id', $project->id)
            ->where('status', 'active')
            ->when(!empty($selectedCustomerIds), fn($q) => $q->whereIn('customer_id', $selectedCustomerIds))
            ->orderByDesc('sale_date')
            ->get();
        } else {
            $allUnits = collect();
            $salesList = collect();
        }

        return compact(
            'project',
            'projects',
            'floorMatrix',
            'parkingRows',
            'matrixColumns',
            'floors',
            'unitTypes',
            'customers',
            'salesList',
            'allUnits',
            'selectedStatus',
            'selectedCustomerNames'
        );
    }
}
