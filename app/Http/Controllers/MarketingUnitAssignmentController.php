<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\MarketingUnitAssignment;
use App\Models\Project;
use App\Models\System;
use App\Models\Unit;
use App\Services\PdfExportService;
use App\Services\SalesCommissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MarketingUnitAssignmentController extends Controller
{
    private function resolveSystemId(): int
    {
        $user = Auth::user();
        if ($user && $user->system_id) {
            return (int) $user->system_id;
        }
        return (int) (System::where('is_active', true)->value('id') ?? 1);
    }

    public function index(Request $request): View
    {
        $projects = Project::orderBy('name')->get(['id', 'name', 'is_active']);
        $activeProject = $projects->firstWhere('is_active', true) ?? $projects->first();
        $defaultProjectId = (string) ($activeProject?->id ?? '');

        $assignedByUnit = MarketingUnitAssignment::with('employee:id,employee_id,name')
            ->get()
            ->keyBy('unit_id');

        $availableUnits = Unit::with(['project:id,name', 'floor:id,name', 'unitType:id,name'])
            ->where('status', 'available')
            ->orderBy('door_no')
            ->get()
            ->map(function (Unit $unit) use ($assignedByUnit) {
                $existing = $assignedByUnit->get($unit->id);
                return [
                    'id' => (int) $unit->id,
                    'project_id' => (string) $unit->project_id,
                    'project_name' => $unit->project?->name ?? '—',
                    'door_no' => $unit->door_no,
                    'formatted_name' => $unit->formatted_name ?: $unit->door_no,
                    'unit_type' => $unit->unitType?->name ?? 'Unit',
                    'floor_name' => $unit->floor?->name ?? '—',
                    'expected_sale_amount' => (float) ($unit->expected_sale_amount ?? 0),
                    'built_up_area' => (float) ($unit->built_up_area ?? 0),
                    'is_assigned' => $existing !== null,
                    'assigned_to_name' => $existing?->employee?->name,
                    'assigned_to_code' => $existing?->employee?->employee_id,
                ];
            })
            ->values();

        $user = Auth::user();
        $empQuery = Employee::with('employeeType:id,code,name,is_commission_eligible')
            ->where('status', 'active')
            ->whereHas('employeeType', function ($q) {
                $q->where('is_commission_eligible', true)
                  ->orWhere('code', 'marketing');
            });

        if ($user && !$user->hasMultiSystemAccess() && $user->system_id) {
            $empQuery->where('system_id', $user->system_id);
        }

        $marketingEmployees = $empQuery->orderBy('name')
            ->get()
            ->map(function (Employee $emp) {
                return [
                    'id' => (int) $emp->id,
                    'employee_id' => $emp->employee_id,
                    'name' => $emp->name,
                    'designation' => $emp->designation ?: 'Marketing',
                    'phone' => $emp->phone ?: '',
                    'commission_type' => in_array($emp->commission_type, ['percentage', 'fixed'], true) ? $emp->commission_type : 'percentage',
                    'commission_rate' => $emp->commission_rate !== null ? (float) $emp->commission_rate : null,
                ];
            })
            ->values();

        $assignmentsQuery = MarketingUnitAssignment::with([
            'project:id,name',
            'unit.floor:id,name',
            'unit.unitType:id,name',
            'employee:id,employee_id,name,designation,phone',
            'assignedByUser:id,name',
        ])->orderByDesc('id');

        if ($user && !$user->hasMultiSystemAccess() && $user->system_id) {
            $assignmentsQuery->where(function ($q) use ($user) {
                $q->where('system_id', $user->system_id)->orWhereNull('system_id');
            });
        }

        $assignmentsCollection = $assignmentsQuery->get();
        $eligibilityByUnit = SalesCommissionService::getEligibilitySummaryByUnitIds(
            $assignmentsCollection->pluck('unit_id')->filter()->unique()->values()->all()
        );

        $assignments = $assignmentsCollection
            ->map(function (MarketingUnitAssignment $row) use ($eligibilityByUnit) {
                $rawStatus = strtolower((string) ($row->unit?->status ?? 'available'));
                $normalizedStatus = $rawStatus === 'available' ? 'available' : 'sold';
                $elig = $eligibilityByUnit->get((int) $row->unit_id, [
                    'eligibility_status' => $normalizedStatus === 'available' ? 'Awaiting Sale' : 'Awaiting Payment',
                    'earned_eligible_amount' => 0.0,
                    'paid_amount' => 0.0,
                    'available_balance_amount' => 0.0,
                ]);

                return [
                    'id' => (int) $row->id,
                    'project_id' => (string) $row->project_id,
                    'project_name' => $row->project?->name ?? '—',
                    'unit_id' => (int) $row->unit_id,
                    'unit_door_no' => $row->unit?->door_no ?? '—',
                    'unit_formatted_name' => $row->unit?->formatted_name ?: ($row->unit?->door_no ?? '—'),
                    'unit_expected_amount' => (float) ($row->unit?->expected_sale_amount ?? 0),
                    'unit_raw_status' => $rawStatus,
                    'unit_status' => $normalizedStatus,
                    'payout_eligibility_status' => $elig['eligibility_status'],
                    'earned_eligible_amount' => (float) $elig['earned_eligible_amount'],
                    'paid_amount' => (float) $elig['paid_amount'],
                    'available_balance_amount' => (float) $elig['available_balance_amount'],
                    'employee_id' => (int) $row->employee_id,
                    'employee_code' => $row->employee?->employee_id ?? '—',
                    'employee_name' => $row->employee?->name ?? '—',
                    'employee_designation' => $row->employee?->designation ?? 'Marketing',
                    'commission_type' => $row->commission_type ?: 'percentage',
                    'commission_rate' => (float) $row->commission_rate,
                    'remarks' => $row->remarks ?? '',
                    'assigned_by_name' => $row->assignedByUser?->name ?? 'System',
                    'created_at_formatted' => $row->created_at ? $row->created_at->format('d/m/Y') : '—',
                ];
            })
            ->values();

        return view('marketing-unit-assignments.index', [
            'projects' => $projects,
            'defaultProjectId' => $defaultProjectId,
            'availableUnits' => $availableUnits,
            'marketingEmployees' => $marketingEmployees,
            'assignments' => $assignments,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => 'required|integer|exists:projects,id',
            'unit_ids' => 'required|array|min:1',
            'unit_ids.*' => 'required|integer|exists:hindustan_units,id',
            'employee_id' => 'required|integer|exists:employees,id',
            'commission_type' => 'required|in:percentage,fixed',
            'commission_rate' => 'required|numeric|min:0',
            'remarks' => 'nullable|string|max:500',
        ]);

        if ($validated['commission_type'] === 'percentage' && (float) $validated['commission_rate'] > 100) {
            return back()->withErrors(['commission_rate' => 'Percentage commission cannot exceed 100%.'])->withInput();
        }

        $employee = Employee::with('employeeType')->findOrFail((int) $validated['employee_id']);
        $isMarketing = $employee->employeeType && ($employee->employeeType->is_commission_eligible || $employee->employeeType->code === 'marketing');
        if (!$isMarketing) {
            return back()->withErrors(['employee_id' => 'Selected employee is not a Marketing staff member.'])->withInput();
        }

        $projectId = (int) $validated['project_id'];
        $unitIds = array_values(array_unique(array_map('intval', $validated['unit_ids'])));

        $validUnits = Unit::where('project_id', $projectId)
            ->where('status', 'available')
            ->whereIn('id', $unitIds)
            ->pluck('id')
            ->all();

        if (count($validUnits) !== count($unitIds)) {
            return back()->withErrors(['unit_ids' => 'All selected units must belong to the chosen project and be currently Available.'])->withInput();
        }

        $existingAssignments = MarketingUnitAssignment::with([
            'unit.floor:id,name',
            'unit.unitType:id,name',
            'employee:id,employee_id,name',
        ])
            ->whereIn('unit_id', $unitIds)
            ->get();

        if ($existingAssignments->isNotEmpty()) {
            $conflicts = $existingAssignments->map(function (MarketingUnitAssignment $row) {
                $uName = $row->unit?->formatted_name ?: ($row->unit?->door_no ?? ('Unit #' . $row->unit_id));
                $eName = $row->employee?->name ?? 'another staff member';
                return "{$uName} (already assigned to {$eName})";
            })->implode(', ');

            return back()
                ->withErrors(['unit_ids' => "Already assigned unit(s) cannot be assigned to another staff: {$conflicts}."])
                ->withInput();
        }

        $systemId = $this->resolveSystemId();
        $userId = Auth::id();
        $rate = round((float) $validated['commission_rate'], 2);

        DB::transaction(function () use ($validUnits, $projectId, $employee, $validated, $rate, $systemId, $userId, $request) {
            foreach ($validUnits as $unitId) {
                MarketingUnitAssignment::updateOrCreate(
                    [
                        'unit_id' => $unitId,
                        'employee_id' => $employee->id,
                    ],
                    [
                        'system_id' => $systemId,
                        'project_id' => $projectId,
                        'commission_type' => $validated['commission_type'],
                        'commission_rate' => $rate,
                        'remarks' => $request->input('remarks'),
                        'assigned_by' => $userId,
                    ]
                );
            }
        });

        $count = count($validUnits);
        return redirect()->route('marketing-unit-assignments.index')
            ->with('status', "{$count} unit assignment(s) saved for {$employee->name}.");
    }

    public function update(Request $request, MarketingUnitAssignment $assignment): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'commission_type' => 'required|in:percentage,fixed',
            'commission_rate' => 'required|numeric|min:0',
            'remarks' => 'nullable|string|max:500',
        ]);

        if ($validated['commission_type'] === 'percentage' && (float) $validated['commission_rate'] > 100) {
            return back()->withErrors(['commission_rate' => 'Percentage commission cannot exceed 100%.'])->withInput();
        }

        $employee = Employee::with('employeeType')->findOrFail((int) $validated['employee_id']);
        $isMarketing = $employee->employeeType && ($employee->employeeType->is_commission_eligible || $employee->employeeType->code === 'marketing');
        if (!$isMarketing) {
            return back()->withErrors(['employee_id' => 'Selected employee is not a Marketing staff member.'])->withInput();
        }

        $duplicate = MarketingUnitAssignment::where('unit_id', $assignment->unit_id)
            ->where('id', '!=', $assignment->id)
            ->exists();
        if ($duplicate) {
            return back()->withErrors(['employee_id' => 'This unit already has another staff assignment record.'])->withInput();
        }

        $assignment->update([
            'employee_id' => $employee->id,
            'commission_type' => $validated['commission_type'],
            'commission_rate' => round((float) $validated['commission_rate'], 2),
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return redirect()->route('marketing-unit-assignments.index')
            ->with('status', 'Unit assignment commission rule updated.');
    }

    public function destroy(MarketingUnitAssignment $assignment): RedirectResponse
    {
        $assignment->loadMissing('unit');
        $rawStatus = strtolower((string) ($assignment->unit?->status ?? 'available'));
        if ($rawStatus !== 'available') {
            return redirect()->route('marketing-unit-assignments.index')
                ->withErrors(['delete' => 'Sold units cannot be deleted from marketing unit assignments.'])
                ->with('error', 'Sold units cannot be deleted from marketing unit assignments.');
        }

        $assignment->delete();

        return redirect()->route('marketing-unit-assignments.index')
            ->with('status', 'Unit assignment removed.');
    }

    public function commissionReport(Request $request): View
    {
        $projects = Project::orderBy('name')->get(['id', 'name', 'is_active']);
        $activeProject = $projects->firstWhere('is_active', true) ?? $projects->first();
        $defaultProjectId = (string) ($activeProject?->id ?? '');

        $user = Auth::user();
        $restrictSystem = (bool) ($user && !$user->hasMultiSystemAccess() && $user->system_id);
        $systemId = $user && $user->system_id ? (int) $user->system_id : null;

        $reportData = SalesCommissionService::getStaffCommissionReportData($systemId, $restrictSystem);

        return view('marketing-unit-assignments.commission-report', [
            'projects' => $projects,
            'defaultProjectId' => $defaultProjectId,
            'staffList' => $reportData['staff'],
            'unitRecords' => $reportData['unit_records'],
        ]);
    }

    public function exportCommissionReportPdf(Request $request, PdfExportService $pdf): Response
    {
        $rawPayload = (string) $request->input('payload', '{}');
        $payload = json_decode($rawPayload, true);
        if (!is_array($payload)) {
            $payload = [];
        }

        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $projectId = trim((string) ($filters['project_id'] ?? ''));
        $project = ($projectId !== '' && $projectId !== 'all')
            ? Project::find($projectId)
            : null;

        $projectName = trim((string) ($filters['project_name'] ?? $project?->name ?? 'All Projects'));
        if ($projectName === '') {
            $projectName = 'All Projects';
        }

        if (($payload['mode'] ?? '') === 'individual' && is_array($payload['staff'] ?? null)) {
            $staff = $payload['staff'];
            $empName = trim((string) ($staff['employee_name'] ?? 'Staff'));
            if ($empName === '') {
                $empName = 'Staff';
            }
            $empCode = trim((string) ($staff['employee_code'] ?? ''));

            $reportTitle = 'STAFF COMMISSION REPORT — ' . strtoupper($empName);
            $filterSummary = 'Project: ' . $projectName . '  |  Staff: ' . $empName . ($empCode !== '' ? ' (' . $empCode . ')' : '');

            $slugBase = preg_replace('/[^A-Za-z0-9]+/', '_', $projectName . '_' . $empName) . '_Commission_Report';
            $slugBase = trim((string) $slugBase, '_') ?: 'Staff_Individual_Commission_Report';
            $filename = $slugBase . '_' . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

            return $pdf->streamView('pdf.staff_commission_individual_report', [
                'staff' => $staff,
                'project' => $project,
                'projectName' => $projectName,
                'reportTitle' => $reportTitle,
                'filterSummary' => $filterSummary,
            ], $filename, [
                'format' => 'A4-L',
                'margin_left' => 8,
                'margin_right' => 8,
                'margin_top' => 34,
                'margin_bottom' => 13,
                'download' => $request->boolean('inline') ? false : true,
            ]);
        }

        $staffFilterName = trim((string) ($filters['employee_name'] ?? 'All Marketing Staff'));
        if ($staffFilterName === '') {
            $staffFilterName = 'All Marketing Staff';
        }

        $rows = is_array($payload['rows'] ?? null) ? $payload['rows'] : [];
        $totals = is_array($payload['totals'] ?? null) ? $payload['totals'] : [];

        $reportTitle = 'STAFF-WISE UNIT ASSIGNMENT & COMMISSION REPORT';
        $filterSummary = 'Project: ' . $projectName . '  |  Staff: ' . $staffFilterName;

        $slugBase = preg_replace('/[^A-Za-z0-9]+/', '_', $projectName) . '_Staff_Commission_Report';
        $slugBase = trim((string) $slugBase, '_') ?: 'Staff_Commission_Report';
        $filename = $slugBase . '_' . now('Asia/Kolkata')->format('Y-m-d') . '.pdf';

        return $pdf->streamView('pdf.staff_commission_report', [
            'rows' => $rows,
            'totals' => $totals,
            'project' => $project,
            'projectName' => $projectName,
            'reportTitle' => $reportTitle,
            'filterSummary' => $filterSummary,
        ], $filename, [
            'format' => 'A4-L',
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 34,
            'margin_bottom' => 13,
            'download' => $request->boolean('inline') ? false : true,
        ]);
    }
}
