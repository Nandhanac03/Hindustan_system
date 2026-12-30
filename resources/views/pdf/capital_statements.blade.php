@extends('pdf.layouts.common')

@push('styles')
<style>
    table.meta-strip {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 6px;
    }
    table.meta-strip td {
        border: 0.6pt solid #CBD5E1;
        background-color: #FFFFFF;
        padding: 4px 7px;
        font-size: 6.7pt;
        color: #334155;
    }
    .meta-lbl {
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
        font-size: 6pt;
    }
    .meta-val {
        font-weight: bold;
        color: #0F172A;
    }
    table.kpi-strip {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
    }
    table.kpi-strip td {
        border: 0.6pt solid #CBD5E1;
        background-color: #F8FAFC;
        padding: 5px 5px;
        text-align: center;
    }
    .kpi-lbl {
        font-size: 5.7pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 8.3pt;
        font-weight: bold;
        margin-top: 2px;
    }
    .sec-title {
        font-size: 7.4pt;
        font-weight: bold;
        color: #17365D;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin: 8px 0 4px 0;
        padding-bottom: 2px;
        border-bottom: 1pt solid #A38C29;
    }
    table.erp-pdf-table {
        margin-bottom: 8px;
    }
    table.erp-pdf-table thead th {
        font-size: 5.8pt;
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
        font-size: 6.7pt;
        padding: 5px 3px;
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
        $sumRows = $summaryRows ?? [];
        $kpi = $summaryKPIs ?? [];
        $detail = $activePartnerDetail ?? null;
        $ledger = $partnerLedger ?? [];
        $fmtAmt = fn (float $v): string => number_format($v, 2);
    @endphp

    <table class="meta-strip">
        <tr>
            <td width="25%">
                <span class="meta-lbl">Partner Filter:</span>
                <span class="meta-val">{{ $partnerLabel ?? 'All Partners' }}</span>
            </td>
            <td width="23%">
                <span class="meta-lbl">Financial Year:</span>
                <span class="meta-val">{{ $fyLabel ?? 'All Financial Years' }}</span>
            </td>
            <td width="30%">
                <span class="meta-lbl">Statement Period:</span>
                <span class="meta-val">{{ $periodLabel ?? 'All Dates' }}</span>
            </td>
            <td width="22%">
                <span class="meta-lbl">Generated On:</span>
                <span class="meta-val">{{ now('Asia/Kolkata')->format('d M Y, h:i A') }}</span>
            </td>
        </tr>
    </table>

    <table class="kpi-strip">
        <tr>
            <td width="12%">
                <div class="kpi-lbl">Partners</div>
                <div class="kpi-val" style="color: #1D4ED8;">{{ (int) ($kpi['total_partners'] ?? count($sumRows)) }}</div>
            </td>
            <td width="17.6%">
                <div class="kpi-lbl">Opening Capital</div>
                <div class="kpi-val" style="color: #0F172A;">&#8377;{{ $fmtAmt((float) ($kpi['total_opening'] ?? 0)) }}</div>
            </td>
            <td width="17.6%">
                <div class="kpi-lbl">Capital Infusions</div>
                <div class="kpi-val" style="color: #047857;">&#8377;{{ $fmtAmt((float) ($kpi['total_infusions'] ?? 0)) }}</div>
            </td>
            <td width="17.6%">
                <div class="kpi-lbl">Drawings</div>
                <div class="kpi-val" style="color: #BE123C;">&#8377;{{ $fmtAmt((float) ($kpi['total_drawings'] ?? 0)) }}</div>
            </td>
            <td width="17.6%">
                <div class="kpi-lbl">Profit Allocation</div>
                <div class="kpi-val" style="color: {{ (float) ($kpi['total_profit'] ?? 0) >= 0 ? '#047857' : '#BE123C' }};">&#8377;{{ $fmtAmt((float) ($kpi['total_profit'] ?? 0)) }}</div>
            </td>
            <td width="17.6%">
                <div class="kpi-lbl">Closing Capital</div>
                <div class="kpi-val" style="color: #8A7522;">&#8377;{{ $fmtAmt((float) ($kpi['total_closing'] ?? 0)) }}</div>
            </td>
        </tr>
    </table>

    <div class="sec-title">Partner Capital &amp; Shareholding Summary ({{ count($sumRows) }} {{ count($sumRows) === 1 ? 'Partner' : 'Partners' }})</div>
    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="4%">#</th>
                <th width="9%">PARTNER ID</th>
                <th width="19%">PARTNER NAME</th>
                <th width="10%">SHARE (%)</th>
                <th width="11.5%">OPENING CAPITAL (&#8377;)</th>
                <th width="11.5%">INFUSIONS (&#8377;)</th>
                <th width="11.5%">DRAWINGS (&#8377;)</th>
                <th width="11.5%">PROFIT / (LOSS) (&#8377;)</th>
                <th width="12%">CLOSING CAPITAL (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sumRows as $idx => $r)
                @php
                    $prof = (float) ($r['profit_allocation'] ?? 0);
                    $close = (float) ($r['closing_capital'] ?? 0);
                @endphp
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="text-center font-bold" style="color: #334155;">{{ $r['partner_code'] ?? '—' }}</td>
                    <td class="text-left">
                        <div class="font-bold" style="color: #0F172A;">{{ $r['name'] ?? '—' }}</div>
                        <div style="font-size: 5.5pt; color: #64748B;">{{ $r['role'] ?? 'Partner' }}</div>
                    </td>
                    <td class="text-right font-bold">{{ number_format((float) ($r['share_pct'] ?? 0), 2) }}%</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($r['opening_capital'] ?? 0)) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #047857;">&#8377;{{ $fmtAmt((float) ($r['capital_infusions'] ?? 0)) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #BE123C;">&#8377;{{ $fmtAmt((float) ($r['drawings'] ?? 0)) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: {{ $prof >= 0 ? '#047857' : '#BE123C' }};">&#8377;{{ $fmtAmt($prof) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: {{ $close >= 0 ? '#8A7522' : '#BE123C' }};">&#8377;{{ $fmtAmt($close) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty-state">No partners match the selected filter criteria.</td>
                </tr>
            @endforelse

            @if(!empty($sumRows))
                <tr class="totals-row">
                    <td colspan="3" class="text-right">TOTAL ({{ count($sumRows) }} PARTNERS)</td>
                    <td class="text-right">{{ number_format((float) ($kpi['total_share_pct'] ?? 0), 2) }}%</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($kpi['total_opening'] ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($kpi['total_infusions'] ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($kpi['total_drawings'] ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($kpi['total_profit'] ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($kpi['total_closing'] ?? 0)) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    @if(!empty($detail))
        <div class="sec-title">
            Partner Ledger Details &mdash; {{ $detail['name'] ?? '' }} ({{ $detail['partner_code'] ?? '' }})
            @if(!empty($entryTypeTab) && $entryTypeTab !== 'All')
                &nbsp;|&nbsp; Filter: {{ $entryTypeTab }}
            @endif
        </div>
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="9%">DATE</th>
                    <th width="13%">VOUCHER NO.</th>
                    <th width="25%">PARTICULARS / DESCRIPTION</th>
                    <th width="14%">REFERENCE</th>
                    <th width="9%">TYPE</th>
                    <th width="10%">CREDIT (&#8377;)</th>
                    <th width="10%">DEBIT (&#8377;)</th>
                    <th width="10%">RUNNING BAL (&#8377;)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ledger as $ev)
                    @php
                        $cr = (float) ($ev['credit'] ?? 0);
                        $dr = (float) ($ev['debit'] ?? 0);
                        $rb = (float) ($ev['running_balance'] ?? 0);
                        $et = (string) ($ev['entry_type'] ?? '');
                        $badgeCls = $et === 'Infusion' ? 'badge-active' : ($et === 'Drawing' ? 'badge-cancelled' : ($et === 'Profit' ? 'badge-exchanged' : 'badge-default'));
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center">{{ $ev['date'] ?? '—' }}</td>
                        <td class="text-left font-bold" style="color: #17365D;">{{ $ev['voucher_no'] ?? '—' }}</td>
                        <td class="text-left">{{ $ev['particulars'] ?? '—' }}</td>
                        <td class="text-left">{{ $ev['reference'] ?? '—' }}</td>
                        <td class="text-center"><span class="badge {{ $badgeCls }}">{{ strtoupper($et) }}</span></td>
                        <td class="text-right amt-cell font-bold" style="color: {{ $cr > 0 ? '#047857' : '#64748B' }};">
                            {!! $cr > 0 ? ('&#8377;' . $fmtAmt($cr)) : '—' !!}
                        </td>
                        <td class="text-right amt-cell font-bold" style="color: {{ $dr > 0 ? '#BE123C' : '#64748B' }};">
                            {!! $dr > 0 ? ('&#8377;' . $fmtAmt($dr)) : '—' !!}
                        </td>
                        <td class="text-right amt-cell font-bold" style="color: {{ $rb >= 0 ? '#0F172A' : '#BE123C' }};">
                            &#8377;{{ $fmtAmt($rb) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-state">No ledger transactions found for {{ $detail['name'] ?? 'this partner' }}.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif
@endsection
