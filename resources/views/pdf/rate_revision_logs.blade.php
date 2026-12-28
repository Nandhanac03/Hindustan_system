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
    table.erp-pdf-table thead th {
        font-size: 5.9pt;
        padding: 4.5px 2.5px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.4pt;
        padding: 4px 2.5px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.8pt;
        padding: 5px 2.5px;
        border-color: #047857;
        white-space: nowrap;
    }
    .amt-cell {
        white-space: nowrap;
    }
    .sub-note {
        font-size: 5.6pt;
        color: #64748B;
        margin-top: 1px;
    }
</style>
@endpush

@section('content')
    @php
        $entries = $logs ?? [];
        $fmtRate = fn(float $v): string => abs($v - round($v)) < 0.005
            ? number_format(round($v), 0)
            : number_format($v, 2);
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="33.33%">
                <div class="kpi-lbl">Total Revisions</div>
                <div class="kpi-val" style="color: #17365D;">{{ $totalRevisions ?? 0 }} Logs</div>
            </td>
            <td width="33.33%">
                <div class="kpi-lbl">Revised Units</div>
                <div class="kpi-val" style="color: #047857;">{{ $activeUnits ?? 0 }} Units</div>
            </td>
            <td width="33.34%">
                <div class="kpi-lbl">Last Revision</div>
                <div class="kpi-val" style="color: #B45309;">{{ $lastRevisionDate ?? 'Never' }}</div>
            </td>
        </tr>
    </table>

    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="4%">SL</th>
                <th width="13.5%">PROJECT / UNIT</th>
                <th width="8.5%">FLOOR</th>
                <th width="8.5%">UNIT TYPE</th>
                <th width="10%">OLD RATE / SQFT</th>
                <th width="10%">NEW RATE / SQFT</th>
                <th width="10%">RATE CHANGE</th>
                <th width="8.5%">EFFECTIVE DATE</th>
                <th width="12%">CHANGED BY</th>
                <th width="15%">REASON</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $idx => $row)
                @php
                    $prev = (float) ($row['previous_rate'] ?? 0);
                    $curr = (float) ($row['rate'] ?? 0);
                    $diff = (float) ($row['rate_diff'] ?? 0);
                    $diffColor = $diff > 0 ? '#047857' : ($diff < 0 ? '#B91C1C' : '#64748B');
                    $diffStr = $diff > 0 ? ('+₹' . $fmtRate($diff)) : ($diff < 0 ? ('-₹' . $fmtRate(abs($diff))) : '₹0');
                @endphp
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="text-left">
                        <div class="font-bold" style="color: #17365D;">{{ $row['door_no'] ?? '—' }}</div>
                        @if(!empty($row['project_name']) && $row['project_name'] !== '—')
                            <div class="sub-note">{{ $row['project_name'] }}</div>
                        @endif
                    </td>
                    <td class="text-center">{{ $row['floor_name'] ?? '—' }}</td>
                    <td class="text-center">{{ $row['unit_type_name'] ?? '—' }}</td>
                    <td class="text-right amt-cell">{{ $prev > 0 ? ('₹' . $fmtRate($prev)) : '—' }}</td>
                    <td class="text-right font-bold amt-cell" style="color: #0F172A;">&#8377;{{ $fmtRate($curr) }}</td>
                    <td class="text-right font-bold amt-cell" style="color: {{ $diffColor }};">{{ $diffStr }}</td>
                    <td class="text-center">{{ $row['effective_from'] ?? '—' }}</td>
                    <td class="text-left">
                        <div class="font-bold">{{ $row['user_name'] ?? 'System' }}</div>
                        @if(!empty($row['user_role']))
                            <div class="sub-note">{{ strtoupper((string) $row['user_role']) }}</div>
                        @endif
                    </td>
                    <td class="text-left">{{ $row['reason'] ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 16px; color: #64748B;">
                        No rate revision logs found for the selected filter criteria.
                    </td>
                </tr>
            @endforelse

            @php
                $totPrev = (float) ($totalPreviousRate ?? 0);
                $totNew = (float) ($totalNewRate ?? 0);
                $totChange = (float) ($totalRateChange ?? 0);
                $totChangeStr = $totChange > 0 ? ('+₹' . $fmtRate($totChange)) : ($totChange < 0 ? ('-₹' . $fmtRate(abs($totChange))) : '₹0');
            @endphp
            <tr class="totals-row">
                <td colspan="4" class="text-center">GRAND TOTALS ({{ count($entries) }} {{ count($entries) === 1 ? 'Log' : 'Logs' }})</td>
                <td class="text-right">&#8377;{{ $fmtRate($totPrev) }}</td>
                <td class="text-right">&#8377;{{ $fmtRate($totNew) }}</td>
                <td class="text-right">{{ $totChangeStr }}</td>
                <td colspan="3"></td>
            </tr>
        </tbody>
    </table>
@endsection
