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
        font-size: 6.2pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 9pt;
        font-weight: bold;
        margin-top: 2px;
    }
    .kpi-sub {
        font-size: 5.8pt;
        color: #64748B;
        margin-top: 1px;
    }
    table.erp-pdf-table thead th {
        font-size: 5.9pt;
        padding: 4.5px 2.5px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.3pt;
        padding: 4px 2.5px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.9pt;
        padding: 5px 2.5px;
        border-color: #047857;
    }
    .sub-note {
        font-size: 5.6pt;
        color: #64748B;
        margin-top: 1px;
    }
</style>
@endpush

@section('content')
    <table class="kpi-strip">
        <tr>
            <td width="25%">
                <div class="kpi-lbl">Total Outstanding</div>
                <div class="kpi-val" style="color: #17365D;">&#8377;{{ number_format($kpis['total_outstanding'], 2) }}</div>
                <div class="kpi-sub">{{ $kpis['total_customers'] }} Customers</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Total Overdue</div>
                <div class="kpi-val" style="color: #B91C1C;">&#8377;{{ number_format($kpis['total_overdue'], 2) }}</div>
                <div class="kpi-sub">{{ $kpis['overdue_customers'] }} Overdue Customers</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Current / Not Due</div>
                <div class="kpi-val" style="color: #047857;">&#8377;{{ number_format($kpis['current_not_due'], 2) }}</div>
                <div class="kpi-sub">{{ max(0, $kpis['total_customers'] - $kpis['overdue_customers']) }} Customers</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Expected Collection</div>
                <div class="kpi-val" style="color: #1D4ED8;">&#8377;{{ number_format($kpis['expected_collection'], 2) }}</div>
                <div class="kpi-sub">Probability Weighted (As of {{ $asOfDateLabel }})</div>
            </td>
        </tr>
    </table>

    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="3.5%">SL</th>
                <th width="13.5%">CUSTOMER NAME</th>
                <th width="8.5%">PHONE</th>
                <th width="12.5%">PROJECT &amp; SALE NO.</th>
                <th width="14%">UNIT NO</th>
                <th width="7.5%">DUE DATE</th>
                <th width="10.5%">OUTSTANDING (&#8377;)</th>
                <th width="6.5%">OVERDUE</th>
                <th width="8%">AGEING</th>
                <th width="7%">RISK LEVEL</th>
                <th width="8.5%">LAST REMINDER</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $row)
                @php
                    $riskLower = strtolower((string) ($row['risk_level'] ?? 'none'));
                    $riskBadge = 'badge-default';
                    if (in_array($riskLower, ['severe', 'critical', 'high'], true)) {
                        $riskBadge = 'badge-cancelled';
                    } elseif ($riskLower === 'medium') {
                        $riskBadge = 'badge-exchanged';
                    } elseif (in_array($riskLower, ['low', 'none'], true)) {
                        $riskBadge = 'badge-active';
                    }
                    $bucketLabel = $row['ageing_bucket'] === '120+'
                        ? '> 120 Days'
                        : ($row['ageing_bucket'] !== 'Current' ? ($row['ageing_bucket'] . ' Days') : 'Current');
                @endphp
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="text-left font-bold">{{ $row['customer_name'] ?? '—' }}</td>
                    <td class="text-center">{{ $row['customer_phone'] ?? '—' }}</td>
                    <td class="text-left">
                        <div class="font-bold">{{ $row['project_name'] ?? '—' }}</div>
                        @if(!empty($row['sale_number']) && $row['sale_number'] !== '-')
                            <div class="sub-note">{{ $row['sale_number'] }} (Inst #{{ $row['installment_no'] ?? 1 }})</div>
                        @endif
                    </td>
                    <td class="text-left">{{ $row['unit_name'] ?? '—' }}</td>
                    <td class="text-center">{{ $row['due_date_formatted'] ?? '—' }}</td>
                    <td class="text-right font-bold" style="color: #17365D;">&#8377;{{ number_format((float) ($row['calculated_outstanding'] ?? 0), 2) }}</td>
                    <td class="text-center font-bold" style="{{ ($row['days_overdue'] ?? 0) > 0 ? 'color: #B91C1C;' : 'color: #64748B;' }}">
                        {{ ($row['days_overdue'] ?? 0) > 0 ? ($row['days_overdue'] . ' d') : '—' }}
                    </td>
                    <td class="text-center">{{ $bucketLabel }}</td>
                    <td class="text-center">
                        <span class="badge {{ $riskBadge }}">{{ $row['risk_level'] ?? 'None' }}</span>
                    </td>
                    <td class="text-center">
                        <div>{{ $row['last_reminder_date'] !== '-' ? $row['last_reminder_date'] : '—' }}</div>
                        @if(!empty($row['reminder_level']) && $row['reminder_level'] !== '-')
                            <div class="sub-note">{{ $row['reminder_level'] }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center" style="padding: 16px; color: #64748B;">
                        No outstanding installments found matching the selected criteria.
                    </td>
                </tr>
            @endforelse

            <tr class="totals-row">
                <td colspan="6" class="text-center">TOTAL SUMMARY ({{ count($rows) }} {{ count($rows) === 1 ? 'Installment' : 'Installments' }})</td>
                <td class="text-right">&#8377;{{ number_format($kpis['total_outstanding'], 2) }}</td>
                <td colspan="4"></td>
            </tr>
        </tbody>
    </table>
@endsection
