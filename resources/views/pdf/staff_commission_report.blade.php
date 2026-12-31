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
    table.erp-pdf-table thead th {
        font-size: 6.3pt;
        padding: 5px 4px;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.8pt;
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
        $list = $rows ?? [];
        $tot = $totals ?? [];
        $totalAssigned = (int) ($tot['assigned_units'] ?? 0);
        $totalSold = (int) ($tot['sold_units'] ?? 0);
        $totalEarned = (float) ($tot['commission_earned'] ?? 0);
        $totalPaid = (float) ($tot['paid_via_payroll'] ?? 0);
        $totalPending = (float) ($tot['pending_balance'] ?? 0);
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="20%">
                <div class="kpi-lbl">Marketing Staff</div>
                <div class="kpi-val" style="color: #17365D;">{{ count($list) }} Staff</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Assigned / Sold Units</div>
                <div class="kpi-val" style="color: #17365D;">{{ $totalAssigned }} Assigned / {{ $totalSold }} Sold</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Commission Earned</div>
                <div class="kpi-val" style="color: #047857;">₹{{ number_format($totalEarned, 2) }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Paid (via Payroll)</div>
                <div class="kpi-val" style="color: #1D4ED8;">₹{{ number_format($totalPaid, 2) }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Pending Balance</div>
                <div class="kpi-val" style="color: #8A7522;">₹{{ number_format($totalPending, 2) }}</div>
            </td>
        </tr>
    </table>

    @if(empty($list))
        <div class="empty-state">
            No staff unit assignment or commission records found matching the selected filter criteria.
        </div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="4%">SL</th>
                    <th width="19%">EMPLOYEE</th>
                    <th width="16%">ASSIGNED UNITS</th>
                    <th width="15%">SOLD UNITS</th>
                    <th width="13%">COMMISSION EARNED (₹)</th>
                    <th width="13%">PAID (VIA PAYROLL) (₹)</th>
                    <th width="12%">PENDING BALANCE (₹)</th>
                    <th width="8%">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @foreach($list as $idx => $row)
                    @php
                        $assignedCount = (int) ($row['assigned_units_count'] ?? 0);
                        $soldCount = (int) ($row['sold_units_count'] ?? 0);
                        $earned = (float) ($row['commission_earned'] ?? 0);
                        $paid = (float) ($row['paid_via_payroll'] ?? 0);
                        $pending = (float) ($row['pending_balance'] ?? 0);
                        $assignedDoors = trim((string) ($row['assigned_doors_label'] ?? ''));
                        $soldDoors = trim((string) ($row['sold_doors_label'] ?? ''));

                        if ($earned <= 0 && $soldCount === 0) {
                            $statusLabel = 'NO CLOSURES';
                            $badgeCls = 'badge-default';
                        } elseif ($pending <= 0.01 && $earned > 0) {
                            $statusLabel = 'PAID';
                            $badgeCls = 'badge-active';
                        } elseif ($paid > 0 && $pending > 0.01) {
                            $statusLabel = 'PARTIAL';
                            $badgeCls = 'badge-exchanged';
                        } else {
                            $statusLabel = 'PENDING';
                            $badgeCls = 'badge-cancelled';
                        }
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="text-left">
                            <div class="font-bold">{{ $row['employee_name'] ?? '—' }}</div>
                            <div style="font-size: 6pt; color: #64748B;">{{ $row['employee_code'] ?? '' }}{{ !empty($row['designation']) ? ' • ' . $row['designation'] : '' }}</div>
                        </td>
                        <td class="text-left">
                            <span class="font-bold">{{ $assignedCount }}</span>
                            @if($assignedDoors !== '')
                                <span style="font-size: 6pt; color: #475569;"> ({{ $assignedDoors }})</span>
                            @endif
                        </td>
                        <td class="text-left">
                            <span class="font-bold">{{ $soldCount }}</span>
                            @if($soldDoors !== '')
                                <span style="font-size: 6pt; color: #475569;"> ({{ $soldDoors }})</span>
                            @endif
                        </td>
                        <td class="text-right font-bold" style="color: #047857;">₹{{ number_format($earned, 2) }}</td>
                        <td class="text-right font-bold" style="color: #1D4ED8;">₹{{ number_format($paid, 2) }}</td>
                        <td class="text-right font-bold" style="color: #8A7522;">₹{{ number_format($pending, 2) }}</td>
                        <td class="text-center"><span class="badge {{ $badgeCls }}">{{ $statusLabel }}</span></td>
                    </tr>
                @endforeach

                <tr class="totals-row">
                    <td colspan="2" class="text-center">TOTAL ({{ count($list) }} STAFF)</td>
                    <td class="text-center">{{ $totalAssigned }} Units</td>
                    <td class="text-center">{{ $totalSold }} Sold</td>
                    <td class="text-right">₹{{ number_format($totalEarned, 2) }}</td>
                    <td class="text-right">₹{{ number_format($totalPaid, 2) }}</td>
                    <td class="text-right">₹{{ number_format($totalPending, 2) }}</td>
                    <td class="text-center">—</td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
