@extends('pdf.layouts.common')

@push('styles')
<style>
    table.meta-strip {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
    }
    table.meta-strip td {
        border: 0.6pt solid #CBD5E1;
        background-color: #F8FAFC;
        padding: 4.5px 7px;
        font-size: 6.7pt;
        color: #334155;
    }
    .meta-lbl {
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
        font-size: 5.9pt;
    }
    .meta-val {
        font-weight: bold;
        color: #0F172A;
    }
    .sec-title {
        font-size: 7.5pt;
        font-weight: bold;
        color: #17365D;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin: 8px 0 4px 0;
        padding-bottom: 2px;
        border-bottom: 1pt solid #A38C29;
    }
    table.erp-pdf-table {
        margin-bottom: 10px;
    }
    table.erp-pdf-table thead th {
        font-size: 6pt;
        padding: 5px 3px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.5pt;
        padding: 4.5px 3px;
    }
    table.erp-pdf-table tbody tr.sec-inflow td {
        background-color: #ECFDF5;
        color: #065F46;
        font-weight: bold;
        font-size: 6.4pt;
        text-transform: uppercase;
        border-color: #A7F3D0;
    }
    table.erp-pdf-table tbody tr.sub-inflow td {
        background-color: #D1FAE5;
        color: #065F46;
        font-weight: bold;
        font-size: 6.7pt;
        border-color: #6EE7B7;
    }
    table.erp-pdf-table tbody tr.sec-outflow td {
        background-color: #FFF1F2;
        color: #9F1239;
        font-weight: bold;
        font-size: 6.4pt;
        text-transform: uppercase;
        border-color: #FECDD3;
    }
    table.erp-pdf-table tbody tr.sub-outflow td {
        background-color: #FFE4E6;
        color: #9F1239;
        font-weight: bold;
        font-size: 6.7pt;
        border-color: #FDA4AF;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.8pt;
        padding: 5.5px 3.5px;
        border-color: #047857;
        white-space: nowrap;
    }
    .amt-cell {
        white-space: nowrap;
    }
</style>
@endpush

@section('content')
    @php
        $curr = $currency ?? '₹';
        $kpi = $kpis ?? [];
        $per = $periods ?? [];
        $sum = $summaryTable ?? [];
        $inflows = $sum['inflows'] ?? [];
        $outflows = $sum['outflows'] ?? [];
        $totIn = $sum['total_inflows'] ?? [];
        $totOut = $sum['total_outflows'] ?? [];
        $netCf = $sum['net_cash_flow'] ?? [];
        $txList = $transactions ?? [];

        $fmtAmt = fn ($v): string => number_format((float) ($v ?? 0), 2);
        $txGrandTotal = 0.0;
        foreach ($txList as $t) {
            $txGrandTotal += (float) ($t['amount'] ?? 0);
        }
    @endphp

    <table class="meta-strip">
        <tr>
            <td width="19%">
                <span class="meta-lbl">Project Scope:</span>
                <span class="meta-val">{{ $projectLabel ?? 'All Projects' }}</span>
            </td>
            <td width="16%">
                <span class="meta-lbl">As On Date:</span>
                <span class="meta-val">{{ $asOnDate ?? now('Asia/Kolkata')->format('d/m/Y') }}</span>
            </td>
            <td width="16%">
                <span class="meta-lbl">Financial Year:</span>
                <span class="meta-val">{{ $fyLabel ?? 'All Financial Years' }}</span>
            </td>
            <td width="15%">
                <span class="meta-lbl">Horizon:</span>
                <span class="meta-val">Next {{ $periodDays ?? '90' }} Days</span>
            </td>
            <td width="21%">
                <span class="meta-lbl">Current Cash:</span>
                <span class="meta-val" style="color: #047857;">{{ $curr }} {{ $fmtAmt($kpi['current_liquid_cash'] ?? 0) }}</span>
            </td>
            <td width="13%">
                <span class="meta-lbl">Records:</span>
                <span class="meta-val">{{ count($txList) }}</span>
            </td>
        </tr>
    </table>

    {{-- ── SHEET 1 EQUIVALENT: CASH FLOW FORECAST / LIQUIDITY PROJECTION MATRIX ── --}}
    <div class="sec-title">1. Cash Flow Forecast &mdash; Liquidity Projection Matrix ({{ $curr }})</div>
    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="5%">#</th>
                <th width="35%" class="text-left">Description</th>
                <th width="15%">{{ $per['p1Label'] ?? 'Period 1' }}</th>
                <th width="15%">{{ $per['p2Label'] ?? 'Period 2' }}</th>
                <th width="15%">{{ $per['p3Label'] ?? 'Period 3' }}</th>
                <th width="15%">Total ({{ $periodDays ?? '90' }} Days)</th>
            </tr>
        </thead>
        <tbody>
            <tr class="sec-inflow">
                <td class="text-center">+</td>
                <td colspan="5" class="text-left">PROJECTED INFLOWS</td>
            </tr>
            @foreach($inflows as $idx => $inflow)
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="text-left font-bold" style="color: #0F172A;">{{ $inflow['name'] ?? '—' }}</td>
                    <td class="text-right amt-cell">{{ $fmtAmt($inflow['p1'] ?? 0) }}</td>
                    <td class="text-right amt-cell">{{ $fmtAmt($inflow['p2'] ?? 0) }}</td>
                    <td class="text-right amt-cell">{{ $fmtAmt($inflow['p3'] ?? 0) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #047857;">{{ $fmtAmt($inflow['total'] ?? 0) }}</td>
                </tr>
            @endforeach
            <tr class="sub-inflow">
                <td class="text-center"></td>
                <td class="text-left">Total Projected Inflows</td>
                <td class="text-right amt-cell">{{ $fmtAmt($totIn['p1'] ?? 0) }}</td>
                <td class="text-right amt-cell">{{ $fmtAmt($totIn['p2'] ?? 0) }}</td>
                <td class="text-right amt-cell">{{ $fmtAmt($totIn['p3'] ?? 0) }}</td>
                <td class="text-right amt-cell">{{ $fmtAmt($totIn['total'] ?? 0) }}</td>
            </tr>

            <tr class="sec-outflow">
                <td class="text-center">-</td>
                <td colspan="5" class="text-left">PROJECTED OUTFLOWS</td>
            </tr>
            @foreach($outflows as $idx => $outflow)
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="text-left font-bold" style="color: #0F172A;">{{ $outflow['name'] ?? '—' }}</td>
                    <td class="text-right amt-cell">{{ $fmtAmt($outflow['p1'] ?? 0) }}</td>
                    <td class="text-right amt-cell">{{ $fmtAmt($outflow['p2'] ?? 0) }}</td>
                    <td class="text-right amt-cell">{{ $fmtAmt($outflow['p3'] ?? 0) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #BE123C;">{{ $fmtAmt($outflow['total'] ?? 0) }}</td>
                </tr>
            @endforeach
            <tr class="sub-outflow">
                <td class="text-center"></td>
                <td class="text-left">Total Projected Outflows</td>
                <td class="text-right amt-cell">{{ $fmtAmt($totOut['p1'] ?? 0) }}</td>
                <td class="text-right amt-cell">{{ $fmtAmt($totOut['p2'] ?? 0) }}</td>
                <td class="text-right amt-cell">{{ $fmtAmt($totOut['p3'] ?? 0) }}</td>
                <td class="text-right amt-cell">{{ $fmtAmt($totOut['total'] ?? 0) }}</td>
            </tr>

            <tr class="totals-row">
                <td colspan="2" class="text-left">NET PROJECTED CASH FLOW (SURPLUS / DEFICIT)</td>
                <td class="text-right amt-cell">{{ $fmtAmt($netCf['p1'] ?? 0) }}</td>
                <td class="text-right amt-cell">{{ $fmtAmt($netCf['p2'] ?? 0) }}</td>
                <td class="text-right amt-cell">{{ $fmtAmt($netCf['p3'] ?? 0) }}</td>
                <td class="text-right amt-cell">{{ $fmtAmt($netCf['total'] ?? 0) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- ── SHEET 2 EQUIVALENT: UPCOMING KEY TRANSACTIONS / TRANSACTION DETAILS ── --}}
    <div class="sec-title">
        2. Upcoming Key Transactions &mdash; Transaction Details ({{ count($txList) }} {{ count($txList) === 1 ? 'Entry' : 'Entries' }})
        @if(!empty($activeTxTab) && $activeTxTab !== 'all')
            &nbsp;|&nbsp; Type: {{ $activeTxTab }}
        @endif
        @if(!empty($txSearch))
            &nbsp;|&nbsp; Search: "{{ $txSearch }}"
        @endif
    </div>
    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="4%">#</th>
                <th width="8.5%">Date</th>
                <th width="13%">Type</th>
                <th width="12.5%">Reference No.</th>
                <th width="17%">Party Name</th>
                <th width="22%">Description</th>
                <th width="11.5%">Amount ({{ $curr }})</th>
                <th width="11.5%">Category</th>
            </tr>
        </thead>
        <tbody>
            @forelse($txList as $idx => $tx)
                @php
                    $isInflow = ($tx['flow_type'] ?? '') === 'inflow' || str_contains(strtolower((string) ($tx['category'] ?? '')), 'inflow');
                @endphp
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="text-center font-bold">{{ $tx['date'] ?? '—' }}</td>
                    <td class="text-center">
                        <span class="badge {{ $isInflow ? 'badge-active' : 'badge-exchanged' }}">{{ $tx['type'] ?? '—' }}</span>
                    </td>
                    <td class="text-left font-bold" style="color: #17365D;">{{ $tx['ref_no'] ?? '—' }}</td>
                    <td class="text-left font-bold" style="color: #0F172A;">{{ $tx['party_name'] ?? '—' }}</td>
                    <td class="text-left">{{ $tx['description'] ?? '—' }}</td>
                    <td class="text-right amt-cell font-bold" style="color: {{ $isInflow ? '#047857' : '#0F172A' }};">{{ $fmtAmt($tx['amount'] ?? 0) }}</td>
                    <td class="text-center">
                        <span class="badge {{ $isInflow ? 'badge-active' : 'badge-default' }}">{{ strtoupper((string) ($tx['category'] ?? '—')) }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty-state">No upcoming transactions match the selected filter.</td>
                </tr>
            @endforelse

            @if(!empty($txList))
                <tr class="totals-row">
                    <td colspan="6" class="text-right">TOTAL SCHEDULED TRANSACTIONS ({{ count($txList) }} ENTRIES)</td>
                    <td class="text-right amt-cell">{{ $curr }}{{ $fmtAmt($txGrandTotal) }}</td>
                    <td></td>
                </tr>
            @endif
        </tbody>
    </table>
@endsection
