@extends('pdf.layouts.common')

@push('styles')
<style>
    table.kpi-strip {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
    }
    table.kpi-strip td {
        border: 0.6pt solid #CBD5E1;
        background-color: #F8FAFC;
        padding: 5px 7px;
        text-align: center;
    }
    .kpi-lbl {
        font-size: 6.3pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 9pt;
        font-weight: bold;
        margin-top: 2px;
    }
    .staff-banner {
        border: 0.6pt solid #CBD5E1;
        background-color: #F8FAFC;
        padding: 6px 10px;
        margin-bottom: 8px;
        font-size: 7.5pt;
        color: #1E293B;
    }
    table.erp-pdf-table thead th {
        font-size: 6.2pt;
        padding: 5px 4px;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.7pt;
        padding: 4.5px 4px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        font-size: 7.2pt;
        padding: 5.5px 4px;
    }
</style>
@endpush

@section('content')
    @php
        $emp = is_array($staff ?? null) ? $staff : [];
        $units = is_array($emp['units'] ?? null) ? $emp['units'] : [];

        $empName = trim((string) ($emp['employee_name'] ?? '—'));
        $empCode = trim((string) ($emp['employee_code'] ?? ''));
        $designation = trim((string) ($emp['designation'] ?? ''));

        $assignedCount = (int) ($emp['assigned_units_count'] ?? 0);
        $soldCount = (int) ($emp['sold_units_count'] ?? 0);
        $earned = (float) ($emp['commission_earned'] ?? 0);
        $paid = (float) ($emp['paid_via_payroll'] ?? 0);
        $pendingPay = (float) ($emp['in_pending_payroll'] ?? 0);
        $pendingBal = (float) ($emp['pending_balance'] ?? 0);

        $totalRealized = 0.0;
        $totalUnitEarned = 0.0;
        $totalUnitPaid = 0.0;
        $totalUnitPending = 0.0;
        foreach ($units as $u) {
            if (!empty($u['is_sold'])) {
                $totalRealized += (float) ($u['realized_amount'] ?? 0);
            }
            $totalUnitEarned += (float) ($u['commission_earned'] ?? 0);
            $totalUnitPaid += (float) ($u['paid_via_payroll'] ?? 0);
            $totalUnitPending += (float) ($u['pending_balance'] ?? 0);
        }
    @endphp

    <div class="staff-banner">
        <strong>MARKETING STAFF:</strong> {{ $empName }}
        @if($empCode !== '')
            <span style="color: #64748B;">({{ $empCode }})</span>
        @endif
        @if($designation !== '')
            &nbsp;|&nbsp; <strong>DESIGNATION:</strong> {{ $designation }}
        @endif
        &nbsp;|&nbsp; <strong>PROJECT FILTER:</strong> {{ $projectName ?? 'All Projects' }}
        @if($pendingPay > 0)
            &nbsp;|&nbsp; <span style="color: #B45309;"><strong>IN PENDING PAYSLIP:</strong> ₹{{ number_format($pendingPay, 2) }}</span>
        @endif
    </div>

    <table class="kpi-strip">
        <tr>
            <td width="20%">
                <div class="kpi-lbl">Assigned Units</div>
                <div class="kpi-val" style="color: #17365D;">{{ $assignedCount }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Sold Units</div>
                <div class="kpi-val" style="color: #BE123C;">{{ $soldCount }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Commission Earned</div>
                <div class="kpi-val" style="color: #047857;">₹{{ number_format($earned, 2) }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Paid (via Payroll)</div>
                <div class="kpi-val" style="color: #1D4ED8;">₹{{ number_format($paid, 2) }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Pending Balance</div>
                <div class="kpi-val" style="color: #8A7522;">₹{{ number_format($pendingBal, 2) }}</div>
            </td>
        </tr>
    </table>

    @if(empty($units))
        <div class="empty-state">
            No unit assignments found for {{ $empName }} under the active filter criteria.
        </div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="4%">SL</th>
                    <th width="18%">PROJECT / UNIT</th>
                    <th width="8%">STATUS</th>
                    <th width="18%">SALE / CUSTOMER</th>
                    <th width="13%">REALIZED RECEIPT (₹)</th>
                    <th width="11%">PERCENTAGE</th>
                    <th width="10%">EARNED (₹)</th>
                    <th width="9%">PAID (₹)</th>
                    <th width="9%">PENDING BAL (₹)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($units as $idx => $u)
                    @php
                        $isSold = !empty($u['is_sold']);
                        $unitStatus = strtoupper((string) ($u['unit_status'] ?? ($isSold ? 'SOLD' : 'AVAILABLE')));
                        $badgeCls = $isSold ? 'badge-cancelled' : 'badge-active';
                        $commType = (string) ($u['commission_type'] ?? 'percentage');
                        $commRate = (float) ($u['commission_rate'] ?? 0);
                        $ruleLabel = $commType === 'fixed'
                            ? ('Fixed ₹' . number_format($commRate, 2))
                            : (number_format($commRate, 2) . '%');
                        $realizedAmt = (float) ($u['realized_amount'] ?? 0);
                        $uEarned = (float) ($u['commission_earned'] ?? 0);
                        $uPaid = (float) ($u['paid_via_payroll'] ?? 0);
                        $uPending = (float) ($u['pending_balance'] ?? 0);
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="text-left">
                            <div class="font-bold">{{ $u['door_no'] ?? '—' }}</div>
                            <div style="font-size: 6pt; color: #64748B;">{{ $u['project_name'] ?? '' }}{{ !empty($u['floor_name']) ? ' • ' . $u['floor_name'] : '' }}</div>
                        </td>
                        <td class="text-center"><span class="badge {{ $badgeCls }}">{{ $unitStatus }}</span></td>
                        <td class="text-left">
                            <div class="font-bold">{{ !empty($u['customer_name']) ? $u['customer_name'] : '—' }}</div>
                            <div style="font-size: 6pt; color: #64748B;">{{ !empty($u['sale_number']) ? $u['sale_number'] : 'Not Sold' }}</div>
                        </td>
                        <td class="text-right">{{ $isSold ? '₹' . number_format($realizedAmt, 2) : '—' }}</td>
                        <td class="text-center font-bold">{{ $ruleLabel }}</td>
                        <td class="text-right font-bold" style="color: #047857;">₹{{ number_format($uEarned, 2) }}</td>
                        <td class="text-right font-bold" style="color: #1D4ED8;">₹{{ number_format($uPaid, 2) }}</td>
                        <td class="text-right font-bold" style="color: #8A7522;">₹{{ number_format($uPending, 2) }}</td>
                    </tr>
                @endforeach

                <tr class="totals-row">
                    <td colspan="4" class="text-center">TOTAL ({{ count($units) }} UNITS)</td>
                    <td class="text-right">₹{{ number_format($totalRealized, 2) }}</td>
                    <td class="text-center">—</td>
                    <td class="text-right">₹{{ number_format($totalUnitEarned, 2) }}</td>
                    <td class="text-right">₹{{ number_format($totalUnitPaid, 2) }}</td>
                    <td class="text-right">₹{{ number_format($totalUnitPending, 2) }}</td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
