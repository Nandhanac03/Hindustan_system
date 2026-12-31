<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Employee;
use App\Models\MarketingUnitAssignment;
use App\Models\PayrollSalary;
use App\Models\PayrollSalaryCommission;
use App\Models\SaleUnit;
use Illuminate\Support\Collection;

class SalesCommissionService
{
    /**
     * Build eligible & tracked sales commission rows for a given employee,
     * checking Sold unit status, realized customer payments/cheques,
     * previously paid amounts, and existing monthly salary entries.
     */
    public static function forEmployee(
        int $employeeId,
        ?int $salaryHeadId = null,
        ?string $payrollMonth = null,
        ?int $excludeSalaryId = null
    ): array {
        $employee = Employee::with(['employeeType:id,code,name,is_commission_eligible', 'salaryComponents'])
            ->find($employeeId);

        if (!$employee) {
            return [
                'employee' => null,
                'units' => [],
                'summary' => [
                    'total_locked' => 0.0,
                    'total_earned_eligible' => 0.0,
                    'total_previously_paid' => 0.0,
                    'total_available_balance' => 0.0,
                    'eligible_units_count' => 0,
                    'pending_realization_count' => 0,
                ],
                'month_salary_check' => [
                    'exists' => false,
                    'has_paid_salary' => false,
                    'has_pending_salary' => false,
                    'this_month_commission_paid' => 0.0,
                    'records' => [],
                ],
            ];
        }

        $saleUnits = SaleUnit::query()
            ->with([
                'unit:id,door_no,floor_id,project_id,unit_type_id,status,expected_sale_amount',
                'unit.floor:id,name',
                'unit.unitType:id,name',
                'sale:id,sale_number,project_id,customer_id,sale_date,agreement_date,total_amount,base_amount,status',
                'sale.project:id,name',
                'sale.customer:id,name,phone',
                'sale.saleUnits:id,sale_id,base_amount,line_total',
                'sale.receipts:id,sale_id,partner_id,amount,payment_mode,realization_status,receipt_date,realized_at',
            ])
            ->where('marketing_employee_id', $employeeId)
            ->whereHas('sale', fn ($q) => $q->where('status', 'active'))
            ->whereHas('unit', fn ($q) => $q->where('status', 'sold'))
            ->orderByDesc('id')
            ->get();

        $saleIds = $saleUnits->pluck('sale_id')->filter()->unique()->values()->all();
        $refundsBySale = [];
        foreach ($saleIds as $sId) {
            $refundsBySale[(int) $sId] = (float) RealizedCollectionService::refunds([(int) $sId])['total'];
        }

        $existingPaidBySaleUnit = PayrollSalaryCommission::query()
            ->where('employee_id', $employeeId)
            ->when($excludeSalaryId !== null && $excludeSalaryId > 0, fn ($q) => $q->where('payroll_salary_id', '!=', $excludeSalaryId))
            ->get()
            ->groupBy('sale_unit_id');

        $currentSalaryRows = ($excludeSalaryId !== null && $excludeSalaryId > 0)
            ? PayrollSalaryCommission::query()
                ->where('payroll_salary_id', $excludeSalaryId)
                ->get()
                ->keyBy('sale_unit_id')
            : collect();

        $rows = [];
        $totalLocked = 0.0;
        $totalEarned = 0.0;
        $totalPrevPaid = 0.0;
        $totalAvailable = 0.0;
        $eligibleCount = 0;
        $pendingRealizationCount = 0;

        foreach ($saleUnits as $su) {
            $sale = $su->sale;
            $unit = $su->unit;
            if (!$sale || !$unit) {
                continue;
            }

            $customerReceipts = $sale->receipts->whereNull('partner_id');
            $grossRealized = (float) $customerReceipts
                ->filter(fn ($r) => strtolower((string) ($r->realization_status ?? '')) === 'realized')
                ->sum('amount');
            $saleRefund = $refundsBySale[(int) $sale->id] ?? 0.0;
            $saleNetRealized = max(0.0, round($grossRealized - $saleRefund, 2));

            $pendingChequeAmt = (float) $customerReceipts
                ->filter(fn ($r) => in_array(strtolower((string) ($r->realization_status ?? '')), ['pending', 'cheque_in_hand', 'deposited'], true))
                ->sum('amount');
            $bouncedChequeAmt = (float) $customerReceipts
                ->filter(fn ($r) => strtolower((string) ($r->realization_status ?? '')) === 'bounced')
                ->sum('amount');

            $saleTotal = (float) ($sale->total_amount > 0 ? $sale->total_amount : $sale->saleUnits->sum('line_total'));
            $realizedRatio = $saleTotal > 0 ? min(1.0, $saleNetRealized / $saleTotal) : 0.0;

            $unitSaleBase = (float) ($su->base_amount ?? 0);
            $unitRealizedAmount = round($unitSaleBase * $realizedRatio, 2);

            $commType = in_array($su->marketing_commission_type, ['percentage', 'fixed'], true)
                ? $su->marketing_commission_type
                : 'percentage';
            $commRate = round((float) ($su->marketing_commission_rate ?? 0), 2);
            $lockedComm = round((float) ($su->marketing_commission_amount ?? 0), 2);
            if ($lockedComm <= 0 && $commRate > 0) {
                $lockedComm = $commType === 'fixed'
                    ? $commRate
                    : round($unitSaleBase * ($commRate / 100), 2);
            }

            $earnedEligible = 0.0;
            if ($unitRealizedAmount > 0 && $lockedComm > 0) {
                if ($commType === 'fixed') {
                    $earnedEligible = min($lockedComm, round($lockedComm * $realizedRatio, 2));
                } else {
                    $earnedEligible = min($lockedComm, round($unitRealizedAmount * ($commRate / 100), 2));
                }
            }

            $prevRows = $existingPaidBySaleUnit->get($su->id, collect());
            $prevPaid = round((float) $prevRows->sum('paid_amount'), 2);
            $availableBalance = max(0.0, round($earnedEligible - $prevPaid, 2));
            $remainingLockedTotal = max(0.0, round($lockedComm - $prevPaid, 2));
            $eligibleToPay = $availableBalance > 0.009;

            if ($eligibleToPay) {
                $eligibilityStatus = 'Eligible for Payout';
                $eligibleCount++;
            } elseif ($lockedComm > 0 && $prevPaid >= ($lockedComm - 0.01)) {
                $eligibilityStatus = 'Paid in Full';
            } elseif ($earnedEligible > 0 && $prevPaid >= ($earnedEligible - 0.01)) {
                $eligibilityStatus = 'Paid on Realized';
            } elseif ($pendingChequeAmt > 0) {
                $eligibilityStatus = 'Pending Cheque Realization';
                $pendingRealizationCount++;
            } else {
                $eligibilityStatus = 'Awaiting Customer Payment';
                $pendingRealizationCount++;
            }

            $currentRow = $currentSalaryRows->get($su->id);
            $defaultPct = $currentRow
                ? round((float) $currentRow->payout_percentage, 2)
                : 100.0;

            $totalLocked += $lockedComm;
            $totalEarned += $earnedEligible;
            $totalPrevPaid += $prevPaid;
            $totalAvailable += $availableBalance;

            $rows[] = [
                'sale_unit_id' => (int) $su->id,
                'sale_id' => (int) $sale->id,
                'sale_number' => $sale->sale_number,
                'sale_date' => $sale->sale_date ? $sale->sale_date->format('d M Y') : ($sale->agreement_date ? $sale->agreement_date->format('d M Y') : '—'),
                'unit_id' => (int) $unit->id,
                'door_no' => $unit->door_no,
                'floor_name' => $unit->floor?->name ?? '—',
                'project_name' => $sale->project?->name ?? '—',
                'customer_name' => $sale->customer?->name ?? 'Customer',
                'unit_status' => $unit->status,
                'sale_status' => $sale->status,
                'unit_sale_amount' => $unitSaleBase,
                'sale_total_amount' => $saleTotal,
                'sale_net_realized' => $saleNetRealized,
                'unit_realized_amount' => $unitRealizedAmount,
                'pending_cheque_amount' => round($pendingChequeAmt, 2),
                'bounced_cheque_amount' => round($bouncedChequeAmt, 2),
                'realized_percent' => round($realizedRatio * 100, 1),
                'commission_type' => $commType,
                'commission_rate' => $commRate,
                'locked_commission_amount' => $lockedComm,
                'earned_eligible_amount' => $earnedEligible,
                'previously_paid_amount' => $prevPaid,
                'available_balance_amount' => $availableBalance,
                'remaining_locked_total' => $remainingLockedTotal,
                'eligible_to_pay' => $eligibleToPay,
                'eligibility_status' => $eligibilityStatus,
                'selected' => $currentRow ? true : $eligibleToPay,
                'payout_percentage' => $defaultPct,
                'current_paid_amount' => $currentRow ? round((float) $currentRow->paid_amount, 2) : ($eligibleToPay ? $availableBalance : 0.0),
            ];
        }

        // Check if this employee already has a salary record for the selected Payroll Head / Payroll Month
        $monthSalaryCheck = self::checkEmployeeMonthSalary($employeeId, $salaryHeadId, $payrollMonth, $excludeSalaryId);

        return [
            'employee' => [
                'id' => (int) $employee->id,
                'employee_id' => $employee->employee_id,
                'name' => $employee->name,
                'is_marketing' => (bool) ($employee->employeeType && ($employee->employeeType->is_commission_eligible || $employee->employeeType->code === 'marketing')),
                'commission_type' => $employee->commission_type ?: 'percentage',
                'commission_rate' => (float) ($employee->commission_rate ?? 0),
            ],
            'units' => $rows,
            'summary' => [
                'total_locked' => round($totalLocked, 2),
                'total_earned_eligible' => round($totalEarned, 2),
                'total_previously_paid' => round($totalPrevPaid, 2),
                'total_available_balance' => round($totalAvailable, 2),
                'eligible_units_count' => $eligibleCount,
                'pending_realization_count' => $pendingRealizationCount,
            ],
            'month_salary_check' => $monthSalaryCheck,
        ];
    }

    /**
     * Check whether an employee already has salary entries for the given Payroll Head or Month.
     */
    public static function checkEmployeeMonthSalary(
        int $employeeId,
        ?int $salaryHeadId = null,
        ?string $payrollMonth = null,
        ?int $excludeSalaryId = null
    ): array {
        $monthTrimmed = trim((string) ($payrollMonth ?? ''));
        if ((!$salaryHeadId || $salaryHeadId <= 0) && $monthTrimmed === '') {
            return [
                'exists' => false,
                'has_paid_salary' => false,
                'has_pending_salary' => false,
                'this_month_commission_paid' => 0.0,
                'configured_allowances' => 0.0,
                'configured_deductions' => 0.0,
                'already_allowances' => 0.0,
                'already_deductions' => 0.0,
                'already_net_salary' => 0.0,
                'balance_allowances' => 0.0,
                'balance_deductions' => 0.0,
                'balance_salary_net' => 0.0,
                'records' => [],
            ];
        }

        $emp = Employee::with('salaryComponents')->find($employeeId);
        $compAllow = $emp ? (float) $emp->salaryComponents->where('type', 'allowance')->sum('calculated_amount') : 0.0;
        $compDed = $emp ? (float) $emp->salaryComponents->where('type', 'deduction')->sum('calculated_amount') : 0.0;
        $configuredAllowances = $compAllow > 0 ? round($compAllow, 2) : round((float) ($emp?->allowances ?? 0), 2);
        $configuredDeductions = $compDed > 0 ? round($compDed, 2) : round((float) ($emp?->deductions ?? 0), 2);

        $query = PayrollSalary::query()
            ->with('salaryHead:id,name')
            ->where('employee_id', $employeeId)
            ->when($excludeSalaryId !== null && $excludeSalaryId > 0, fn ($q) => $q->where('id', '!=', $excludeSalaryId))
            ->where(function ($q) use ($salaryHeadId, $monthTrimmed) {
                if ($salaryHeadId && $salaryHeadId > 0) {
                    $q->where('salary_head_id', $salaryHeadId);
                }
                if ($monthTrimmed !== '') {
                    $method = ($salaryHeadId && $salaryHeadId > 0) ? 'orWhereRaw' : 'whereRaw';
                    $q->{$method}('LOWER(TRIM(COALESCE(payroll_month, ""))) = ?', [strtolower($monthTrimmed)]);
                }
            })
            ->orderByDesc('id')
            ->get();

        $hasPaidSalary = $query->contains(fn ($r) => strtolower((string) $r->status) === 'paid');
        $hasPendingSalary = $query->contains(fn ($r) => strtolower((string) $r->status) !== 'paid');
        $thisMonthCommission = round((float) $query->sum('sales_commission'), 2);
        $alreadyAllowances = round((float) $query->sum(fn ($r) => (float) $r->basic_salary + (float) $r->hra + (float) $r->allowances), 2);
        $alreadyDeductions = round((float) $query->sum('deductions'), 2);
        $alreadyNetSalary = round((float) $query->sum('net_salary'), 2);

        $balanceAllowances = max(0.0, round($configuredAllowances - $alreadyAllowances, 2));
        $balanceDeductions = max(0.0, round($configuredDeductions - $alreadyDeductions, 2));
        $balanceSalaryNet = max(0.0, round($balanceAllowances - $balanceDeductions, 2));

        return [
            'exists' => $query->isNotEmpty(),
            'has_paid_salary' => $hasPaidSalary,
            'has_pending_salary' => $hasPendingSalary,
            'this_month_commission_paid' => $thisMonthCommission,
            'configured_allowances' => $configuredAllowances,
            'configured_deductions' => $configuredDeductions,
            'already_allowances' => $alreadyAllowances,
            'already_deductions' => $alreadyDeductions,
            'already_net_salary' => $alreadyNetSalary,
            'balance_allowances' => $balanceAllowances,
            'balance_deductions' => $balanceDeductions,
            'balance_salary_net' => $balanceSalaryNet,
            'records' => $query->map(fn ($r) => [
                'id' => (int) $r->id,
                'payroll_month' => $r->salaryHead?->name ?: $r->payroll_month,
                'status' => $r->status,
                'allowances' => (float) $r->allowances,
                'sales_commission' => (float) ($r->sales_commission ?? 0),
                'net_salary' => (float) $r->net_salary,
            ])->values()->all(),
        ];
    }

    /**
     * Authoritatively calculate and persist commission payout lines for a PayrollSalary record.
     * Ensures payouts never exceed realized eligible balance and tracks balance after payout.
     */
    public static function syncForSalary(
        PayrollSalary $salary,
        bool $includeCommission,
        array $selectedUnitsInput = []
    ): float {
        PayrollSalaryCommission::where('payroll_salary_id', $salary->id)->delete();

        if (!$includeCommission) {
            return 0.0;
        }

        $overview = self::forEmployee(
            (int) $salary->employee_id,
            $salary->salary_head_id ? (int) $salary->salary_head_id : null,
            $salary->payroll_month,
            (int) $salary->id
        );

        $availableMap = collect($overview['units'])->keyBy('sale_unit_id');
        if ($availableMap->isEmpty()) {
            return 0.0;
        }

        $inputMap = [];
        foreach ($selectedUnitsInput as $rawRow) {
            if (!is_array($rawRow) || empty($rawRow['sale_unit_id'])) {
                continue;
            }
            $isChecked = filter_var($rawRow['selected'] ?? true, FILTER_VALIDATE_BOOLEAN);
            if (!$isChecked) {
                continue;
            }
            $suId = (int) $rawRow['sale_unit_id'];
            $inputMap[$suId] = $rawRow;
        }

        // If user ticked "Include Sales Commission" without custom unit selection array, pull all eligible units at 100%
        if (empty($inputMap) && empty($selectedUnitsInput)) {
            foreach ($availableMap as $suId => $uRow) {
                if (!empty($uRow['eligible_to_pay'])) {
                    $inputMap[(int) $suId] = ['sale_unit_id' => $suId, 'payout_percentage' => 100, 'selected' => true];
                }
            }
        }

        $totalCommission = 0.0;
        $lineStatus = strtolower((string) $salary->status) === 'paid' ? 'paid' : 'included';

        foreach ($inputMap as $suId => $rawRow) {
            $uRow = $availableMap->get($suId);
            if (!$uRow || empty($uRow['eligible_to_pay'])) {
                continue;
            }

            $avail = (float) $uRow['available_balance_amount'];
            $pct = isset($rawRow['payout_percentage']) && $rawRow['payout_percentage'] !== ''
                ? (float) $rawRow['payout_percentage']
                : 100.0;
            $pct = min(100.0, max(0.0, round($pct, 2)));
            if ($pct <= 0) {
                continue;
            }

            $payAmt = min($avail, round($avail * ($pct / 100), 2));
            if ($payAmt <= 0) {
                continue;
            }
            $balanceAfter = max(0.0, round($avail - $payAmt, 2));

            PayrollSalaryCommission::create([
                'payroll_salary_id' => $salary->id,
                'sale_id' => $uRow['sale_id'],
                'sale_unit_id' => $uRow['sale_unit_id'],
                'unit_id' => $uRow['unit_id'],
                'employee_id' => $salary->employee_id,
                'realized_amount' => $uRow['unit_realized_amount'],
                'commission_type' => $uRow['commission_type'],
                'commission_rate' => $uRow['commission_rate'],
                'eligible_amount' => $uRow['earned_eligible_amount'],
                'previously_paid_amount' => $uRow['previously_paid_amount'],
                'payout_percentage' => $pct,
                'paid_amount' => $payAmt,
                'balance_after' => $balanceAfter,
                'status' => $lineStatus,
            ]);

            $totalCommission += $payAmt;
        }

        return round($totalCommission, 2);
    }

    /**
     * Summarize eligibility status for each assignment row (used on Unit Assignment screen).
     */
    public static function getEligibilitySummaryByUnitIds(array $unitIds): Collection
    {
        if (empty($unitIds)) {
            return collect();
        }

        $saleUnits = SaleUnit::query()
            ->with([
                'sale:id,sale_number,total_amount,status',
                'sale.saleUnits:id,sale_id,line_total',
                'sale.receipts:id,sale_id,partner_id,amount,realization_status',
                'unit:id,status',
            ])
            ->whereIn('unit_id', $unitIds)
            ->whereHas('sale', fn ($q) => $q->where('status', 'active'))
            ->get()
            ->keyBy('unit_id');

        $paidBySaleUnit = PayrollSalaryCommission::query()
            ->whereIn('unit_id', $unitIds)
            ->get()
            ->groupBy('sale_unit_id');

        return collect($unitIds)->mapWithKeys(function ($uId) use ($saleUnits, $paidBySaleUnit) {
            $su = $saleUnits->get($uId);
            if (!$su || !$su->sale || !$su->unit || strtolower((string) $su->unit->status) !== 'sold') {
                return [(int) $uId => [
                    'eligibility_status' => 'Awaiting Sale',
                    'earned_eligible_amount' => 0.0,
                    'paid_amount' => 0.0,
                    'available_balance_amount' => 0.0,
                ]];
            }

            $sale = $su->sale;
            $grossRealized = (float) $sale->receipts
                ->whereNull('partner_id')
                ->filter(fn ($r) => strtolower((string) ($r->realization_status ?? '')) === 'realized')
                ->sum('amount');
            $refunds = (float) RealizedCollectionService::refunds([(int) $sale->id])['total'];
            $netRealized = max(0.0, round($grossRealized - $refunds, 2));

            $pendingAmt = (float) $sale->receipts
                ->whereNull('partner_id')
                ->filter(fn ($r) => in_array(strtolower((string) ($r->realization_status ?? '')), ['pending', 'cheque_in_hand', 'deposited'], true))
                ->sum('amount');

            $saleTotal = (float) ($sale->total_amount > 0 ? $sale->total_amount : $sale->saleUnits->sum('line_total'));
            $ratio = $saleTotal > 0 ? min(1.0, $netRealized / $saleTotal) : 0.0;
            $unitRealized = round((float) $su->base_amount * $ratio, 2);

            $type = $su->marketing_commission_type ?: 'percentage';
            $rate = (float) ($su->marketing_commission_rate ?? 0);
            $locked = (float) ($su->marketing_commission_amount ?? 0);
            $earned = 0.0;
            if ($unitRealized > 0 && $locked > 0) {
                $earned = $type === 'fixed'
                    ? min($locked, round($locked * $ratio, 2))
                    : min($locked, round($unitRealized * ($rate / 100), 2));
            }

            $paid = round((float) $paidBySaleUnit->get($su->id, collect())->sum('paid_amount'), 2);
            $avail = max(0.0, round($earned - $paid, 2));

            if ($avail > 0.009) {
                $status = 'Eligible for Payout';
            } elseif ($locked > 0 && $paid >= $locked - 0.01) {
                $status = 'Paid in Full';
            } elseif ($earned > 0 && $paid >= $earned - 0.01) {
                $status = 'Paid on Realized';
            } elseif ($pendingAmt > 0) {
                $status = 'Pending Realization';
            } else {
                $status = 'Awaiting Payment';
            }

            return [(int) $uId => [
                'eligibility_status' => $status,
                'earned_eligible_amount' => $earned,
                'paid_amount' => $paid,
                'available_balance_amount' => $avail,
            ]];
        });
    }

    /**
     * Fetch normalized per-(employee, unit) records for the Staff-wise Unit Assignment & Commission Report.
     */
    public static function getStaffCommissionReportData(?int $systemId = null, bool $restrictSystem = false): array
    {
        $empQuery = Employee::with('employeeType:id,code,name,is_commission_eligible')
            ->where(function ($q) {
                $q->whereHas('employeeType', function ($tq) {
                    $tq->where('is_commission_eligible', true)
                       ->orWhere('code', 'marketing');
                })
                ->orWhereIn('id', MarketingUnitAssignment::select('employee_id'))
                ->orWhereIn('id', SaleUnit::whereNotNull('marketing_employee_id')->select('marketing_employee_id'))
                ->orWhereIn('id', PayrollSalaryCommission::select('employee_id'));
            });

        if ($restrictSystem && $systemId) {
            $empQuery->where('system_id', $systemId);
        }

        $staffList = $empQuery->orderBy('name')->get()->map(function (Employee $emp) {
            return [
                'id' => (int) $emp->id,
                'employee_id' => $emp->employee_id ?: ('EMP-' . $emp->id),
                'name' => $emp->name,
                'designation' => $emp->designation ?: 'Marketing',
                'status' => strtolower((string) ($emp->status ?? 'active')),
            ];
        })->values();

        $empIds = $staffList->pluck('id')->all();
        if (empty($empIds)) {
            return ['staff' => [], 'unit_records' => []];
        }

        $assignmentsQuery = MarketingUnitAssignment::with([
            'project:id,name',
            'unit:id,project_id,floor_id,unit_type_id,door_no,status,expected_sale_amount,sale_amount',
            'unit.floor:id,name',
        ])->whereIn('employee_id', $empIds);

        if ($restrictSystem && $systemId) {
            $assignmentsQuery->where(fn ($q) => $q->where('system_id', $systemId)->orWhereNull('system_id'));
        }
        $assignments = $assignmentsQuery->get();

        $soldSaleUnits = SaleUnit::with([
            'unit:id,project_id,floor_id,unit_type_id,door_no,status,expected_sale_amount',
            'unit.floor:id,name',
            'sale:id,project_id,customer_id,sale_number,sale_date,agreement_date,total_amount,status',
            'sale.project:id,name',
            'sale.customer:id,name',
            'sale.saleUnits:id,sale_id,line_total',
            'sale.receipts:id,sale_id,partner_id,amount,realization_status',
        ])
            ->whereIn('marketing_employee_id', $empIds)
            ->whereHas('sale', fn ($q) => $q->where('status', 'active'))
            ->whereHas('unit', fn ($q) => $q->where('status', 'sold'))
            ->get();

        $saleIds = $soldSaleUnits->pluck('sale_id')->filter()->unique()->values()->all();
        $refundsBySale = [];
        foreach ($saleIds as $sId) {
            $refundsBySale[(int) $sId] = (float) RealizedCollectionService::refunds([(int) $sId])['total'];
        }

        $commPayouts = PayrollSalaryCommission::with('payrollSalary:id,status,payroll_month,payment_date')
            ->whereIn('employee_id', $empIds)
            ->get();

        $paidByEmpUnit = [];
        foreach ($commPayouts as $cp) {
            $key = $cp->employee_id . '_' . $cp->unit_id;
            if (!isset($paidByEmpUnit[$key])) {
                $paidByEmpUnit[$key] = ['paid' => 0.0, 'pending' => 0.0];
            }
            $isPaid = strtolower((string) ($cp->payrollSalary?->status ?? '')) === 'paid';
            if ($isPaid) {
                $paidByEmpUnit[$key]['paid'] += (float) $cp->paid_amount;
            } else {
                $paidByEmpUnit[$key]['pending'] += (float) $cp->paid_amount;
            }
        }

        $soldByEmpUnit = [];
        foreach ($soldSaleUnits as $su) {
            $key = $su->marketing_employee_id . '_' . $su->unit_id;
            $soldByEmpUnit[$key] = $su;
        }

        $records = [];
        $seenKeys = [];

        $buildRecord = function (
            int $empId,
            int $projectId,
            string $projectName,
            int $unitId,
            string $doorNo,
            string $floorName,
            bool $isAssigned,
            ?MarketingUnitAssignment $assignRow,
            ?SaleUnit $suRow
        ) use ($refundsBySale, $paidByEmpUnit): array {
            $isSold = $suRow !== null && $suRow->sale !== null && $suRow->unit !== null;
            $unitStatus = $isSold ? 'Sold' : 'Available';

            $commType = $suRow
                ? ($suRow->marketing_commission_type ?: 'percentage')
                : ($assignRow?->commission_type ?: 'percentage');
            $commRate = $suRow
                ? round((float) ($suRow->marketing_commission_rate ?? 0), 2)
                : round((float) ($assignRow?->commission_rate ?? 0), 2);

            $realizedAmt = 0.0;
            $unitSaleAmt = 0.0;
            $lockedComm = 0.0;
            $earnedComm = 0.0;
            $saleNumber = null;
            $customerName = null;

            if ($isSold) {
                $sale = $suRow->sale;
                $saleNumber = $sale->sale_number;
                $customerName = $sale->customer?->name ?? 'Customer';
                $unitSaleAmt = round((float) ($suRow->base_amount ?? 0), 2);
                $lockedComm = round((float) ($suRow->marketing_commission_amount ?? 0), 2);

                $grossRealized = (float) $sale->receipts
                    ->whereNull('partner_id')
                    ->filter(fn ($r) => strtolower((string) ($r->realization_status ?? '')) === 'realized')
                    ->sum('amount');
                $refunds = $refundsBySale[(int) $sale->id] ?? 0.0;
                $netRealized = max(0.0, round($grossRealized - $refunds, 2));

                $saleTotal = (float) ($sale->total_amount > 0 ? $sale->total_amount : $sale->saleUnits->sum('line_total'));
                $ratio = $saleTotal > 0 ? min(1.0, $netRealized / $saleTotal) : 0.0;
                $realizedAmt = round($unitSaleAmt * $ratio, 2);

                if ($realizedAmt > 0 && $lockedComm > 0) {
                    $earnedComm = $commType === 'fixed'
                        ? min($lockedComm, round($lockedComm * $ratio, 2))
                        : min($lockedComm, round($realizedAmt * ($commRate / 100), 2));
                }
            } else {
                $unitSaleAmt = round((float) ($assignRow?->unit?->expected_sale_amount ?? 0), 2);
            }

            $pKey = $empId . '_' . $unitId;
            $paidViaPayroll = round((float) ($paidByEmpUnit[$pKey]['paid'] ?? 0.0), 2);
            $inPendingPayroll = round((float) ($paidByEmpUnit[$pKey]['pending'] ?? 0.0), 2);
            $pendingBal = max(0.0, round($earnedComm - $paidViaPayroll, 2));

            return [
                'employee_id' => $empId,
                'project_id' => (string) $projectId,
                'project_name' => $projectName,
                'unit_id' => $unitId,
                'door_no' => $doorNo,
                'floor_name' => $floorName,
                'is_assigned' => $isAssigned,
                'is_sold' => $isSold,
                'unit_status' => $unitStatus,
                'sale_number' => $saleNumber,
                'customer_name' => $customerName,
                'unit_sale_amount' => $unitSaleAmt,
                'realized_amount' => $realizedAmt,
                'commission_type' => $commType,
                'commission_rate' => $commRate,
                'locked_commission' => $lockedComm,
                'commission_earned' => $earnedComm,
                'paid_via_payroll' => $paidViaPayroll,
                'in_pending_payroll' => $inPendingPayroll,
                'pending_balance' => $pendingBal,
            ];
        };

        foreach ($assignments as $a) {
            $u = $a->unit;
            if (!$u) {
                continue;
            }
            $key = $a->employee_id . '_' . $a->unit_id;
            $seenKeys[$key] = true;
            $su = $soldByEmpUnit[$key] ?? null;

            $records[] = $buildRecord(
                (int) $a->employee_id,
                (int) ($a->project_id ?: $u->project_id),
                $a->project?->name ?? 'Project',
                (int) $u->id,
                $u->door_no ?: ('Unit #' . $u->id),
                $u->floor?->name ?? '—',
                true,
                $a,
                $su
            );
        }

        // Also include sold units where staff was manually assigned on the sale without a MarketingUnitAssignment row
        foreach ($soldSaleUnits as $su) {
            $key = $su->marketing_employee_id . '_' . $su->unit_id;
            if (isset($seenKeys[$key]) || !$su->unit || !$su->sale) {
                continue;
            }
            $seenKeys[$key] = true;
            $records[] = $buildRecord(
                (int) $su->marketing_employee_id,
                (int) ($su->sale->project_id ?: $su->unit->project_id),
                $su->sale->project?->name ?? 'Project',
                (int) $su->unit->id,
                $su->unit->door_no ?: ('Unit #' . $su->unit->id),
                $su->unit->floor?->name ?? '—',
                true,
                null,
                $su
            );
        }

        return [
            'staff' => $staffList->all(),
            'unit_records' => $records,
        ];
    }
}
