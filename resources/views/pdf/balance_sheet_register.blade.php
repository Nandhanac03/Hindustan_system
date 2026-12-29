@extends('pdf.layouts.common')

@push('styles')
<style>
    table.kpi-strip {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10px;
    }
    table.kpi-strip td {
        border: 0.6pt solid #CBD5E1;
        background-color: #F8FAFC;
        padding: 5px 7px;
        text-align: center;
    }
    .kpi-lbl {
        font-size: 6pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 8.8pt;
        font-weight: bold;
        margin-top: 2px;
    }
    table.erp-pdf-table {
        margin-bottom: 12px;
    }
    table.erp-pdf-table thead tr.section-head th {
        background-color: #1E293B;
        color: #FFFFFF;
        font-size: 7.6pt;
        padding: 5px 6px;
        border-color: #0F172A;
        letter-spacing: 0.6px;
    }
    table.erp-pdf-table thead th {
        font-size: 6.4pt;
        padding: 4.5px 5px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.7pt;
        padding: 4px 5px;
    }
    table.erp-pdf-table tbody tr.cat-row td {
        background-color: #F8FAFC;
        font-weight: bold;
        color: #8A7522;
        font-size: 6.8pt;
    }
    table.erp-pdf-table tbody tr.subcat-row td {
        background-color: #FFFFFF;
        font-weight: bold;
        color: #1E3A8A;
        font-size: 6.7pt;
    }
    table.erp-pdf-table tbody tr.subtotal-row td {
        background-color: #FEF9E7;
        font-weight: bold;
        color: #7C5E1A;
        border-top: 0.8pt solid #D9C46B;
        border-bottom: 0.8pt solid #D9C46B;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 7.2pt;
        padding: 5.5px 5px;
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
        $bs = $balanceSheetData ?? [];
        $fmtAmt = function (float $v): string {
            $neg = $v < -0.004;
            $abs = abs($v);
            $formatted = abs($abs - round($abs)) < 0.005
                ? number_format(round($abs), 0)
                : number_format($abs, 2);
            return $neg ? '(₹' . $formatted . ')' : '₹' . $formatted;
        };
        $asOnLabel = !empty($bs['as_on_date'])
            ? \Carbon\Carbon::parse($bs['as_on_date'])->format('d-M-Y')
            : (!empty($bs['financial_year']) && $bs['financial_year'] !== 'All' ? 'FY ' . $bs['financial_year'] : 'All Dates');
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="20%">
                <div class="kpi-lbl">As On / Period</div>
                <div class="kpi-val" style="color: #8A7522;">{{ $asOnLabel }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Total Assets</div>
                <div class="kpi-val" style="color: #17365D;">{{ $fmtAmt((float) ($bs['total_assets'] ?? 0)) }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Total Liabilities</div>
                <div class="kpi-val" style="color: #B91C1C;">{{ $fmtAmt((float) ($bs['total_liabilities'] ?? 0)) }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Total Equity</div>
                <div class="kpi-val" style="color: #6B21A8;">{{ $fmtAmt((float) ($bs['total_equity'] ?? 0)) }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Working Capital</div>
                <div class="kpi-val" style="color: #047857;">{{ $fmtAmt((float) ($bs['working_capital'] ?? 0)) }}</div>
            </td>
        </tr>
    </table>

    {{-- 1. ASSETS TABLE (FULL WIDTH) --}}
    <table class="erp-pdf-table">
        <thead>
            <tr class="section-head">
                <th colspan="4">ASSETS</th>
            </tr>
            <tr>
                <th width="12%">ACCOUNT CODE</th>
                <th width="50%">DESCRIPTION / ACCOUNT HEAD</th>
                <th width="19%">AMOUNT (&#8377;)</th>
                <th width="19%">TOTAL GROUP AMOUNT (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            <tr class="cat-row">
                <td class="text-center">1000</td>
                <td colspan="3" class="text-left">ASSETS</td>
            </tr>
            <tr class="subcat-row">
                <td class="text-center">1100</td>
                <td colspan="3" class="text-left">CURRENT ASSETS</td>
            </tr>
            @foreach($bs['current_assets'] ?? [] as $item)
                @php $amt = (float) ($item['amount'] ?? 0); @endphp
                <tr class="{{ $loop->index % 2 === 1 ? 'alt-row' : '' }}">
                    <td class="text-center">{{ $item['code'] ?? '' }}</td>
                    <td class="text-left font-bold">{{ $item['name'] ?? '' }}</td>
                    <td class="text-right amt-cell" style="color: {{ $amt < 0 ? '#B91C1C' : '#0F172A' }};">{{ $fmtAmt($amt) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #1D4ED8;">{{ $loop->last ? $fmtAmt((float) ($bs['total_current_assets'] ?? 0)) : '' }}</td>
                </tr>
            @endforeach
            <tr class="subtotal-row">
                <td class="text-center">SUBTOTAL</td>
                <td class="text-left">Total Current Assets</td>
                <td></td>
                <td class="text-right amt-cell">{{ $fmtAmt((float) ($bs['total_current_assets'] ?? 0)) }}</td>
            </tr>

            <tr class="subcat-row">
                <td class="text-center">1200</td>
                <td colspan="3" class="text-left">NON-CURRENT / FIXED ASSETS</td>
            </tr>
            @foreach($bs['fixed_assets'] ?? [] as $item)
                @php $amt = (float) ($item['amount'] ?? 0); @endphp
                <tr class="{{ $loop->index % 2 === 1 ? 'alt-row' : '' }}">
                    <td class="text-center">{{ $item['code'] ?? '' }}</td>
                    <td class="text-left font-bold">{{ $item['name'] ?? '' }}</td>
                    <td class="text-right amt-cell" style="color: {{ $amt < 0 ? '#B91C1C' : '#0F172A' }};">{{ $fmtAmt($amt) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #1D4ED8;">{{ $loop->last ? $fmtAmt((float) ($bs['total_fixed_assets'] ?? 0)) : '' }}</td>
                </tr>
            @endforeach
            <tr class="subtotal-row">
                <td class="text-center">SUBTOTAL</td>
                <td class="text-left">Total Fixed Assets</td>
                <td></td>
                <td class="text-right amt-cell">{{ $fmtAmt((float) ($bs['total_fixed_assets'] ?? 0)) }}</td>
            </tr>

            <tr class="totals-row">
                <td colspan="3" class="text-right">TOTAL (A) &mdash; TOTAL ASSETS</td>
                <td class="text-right amt-cell">{{ $fmtAmt((float) ($bs['total_assets'] ?? 0)) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- 2. LIABILITIES & EQUITY TABLE (FULL WIDTH) --}}
    <table class="erp-pdf-table" style="margin-bottom: 0;">
        <thead>
            <tr class="section-head">
                <th colspan="4">LIABILITIES &amp; EQUITY</th>
            </tr>
            <tr>
                <th width="12%">ACCOUNT CODE</th>
                <th width="50%">DESCRIPTION / ACCOUNT HEAD</th>
                <th width="19%">AMOUNT (&#8377;)</th>
                <th width="19%">TOTAL GROUP AMOUNT (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            <tr class="cat-row">
                <td class="text-center">2000</td>
                <td colspan="3" class="text-left" style="color: #9F1239;">LIABILITIES</td>
            </tr>
            <tr class="subcat-row">
                <td class="text-center" style="color: #B91C1C;">2100</td>
                <td colspan="3" class="text-left" style="color: #B91C1C;">CURRENT LIABILITIES &amp; PAYABLES</td>
            </tr>
            @foreach($bs['current_liabilities'] ?? [] as $item)
                @php $amt = (float) ($item['amount'] ?? 0); @endphp
                <tr class="{{ $loop->index % 2 === 1 ? 'alt-row' : '' }}">
                    <td class="text-center">{{ $item['code'] ?? '' }}</td>
                    <td class="text-left font-bold">{{ $item['name'] ?? '' }}</td>
                    <td class="text-right amt-cell" style="color: {{ $amt < 0 ? '#B91C1C' : '#0F172A' }};">{{ $fmtAmt($amt) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #B91C1C;">{{ $loop->last ? $fmtAmt((float) ($bs['total_current_liabilities'] ?? 0)) : '' }}</td>
                </tr>
            @endforeach
            <tr class="subtotal-row">
                <td class="text-center">SUBTOTAL</td>
                <td class="text-left">Total Current Liabilities</td>
                <td></td>
                <td class="text-right amt-cell">{{ $fmtAmt((float) ($bs['total_current_liabilities'] ?? 0)) }}</td>
            </tr>

            <tr class="subcat-row">
                <td class="text-center" style="color: #B91C1C;">2200</td>
                <td colspan="3" class="text-left" style="color: #B91C1C;">NON-CURRENT / LONG-TERM LIABILITIES</td>
            </tr>
            @foreach($bs['long_term_liabilities'] ?? [] as $item)
                @php $amt = (float) ($item['amount'] ?? 0); @endphp
                <tr class="{{ $loop->index % 2 === 1 ? 'alt-row' : '' }}">
                    <td class="text-center">{{ $item['code'] ?? '' }}</td>
                    <td class="text-left font-bold">{{ $item['name'] ?? '' }}</td>
                    <td class="text-right amt-cell" style="color: {{ $amt < 0 ? '#B91C1C' : '#0F172A' }};">{{ $fmtAmt($amt) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #B91C1C;">{{ $loop->last ? $fmtAmt((float) ($bs['total_long_term_liabilities'] ?? 0)) : '' }}</td>
                </tr>
            @endforeach
            <tr class="subtotal-row">
                <td class="text-center">SUBTOTAL</td>
                <td class="text-left">Total Long-Term Liabilities</td>
                <td></td>
                <td class="text-right amt-cell">{{ $fmtAmt((float) ($bs['total_long_term_liabilities'] ?? 0)) }}</td>
            </tr>
            <tr class="subtotal-row">
                <td class="text-center">TOTAL (B)</td>
                <td class="text-left">TOTAL LIABILITIES</td>
                <td></td>
                <td class="text-right amt-cell">{{ $fmtAmt((float) ($bs['total_liabilities'] ?? 0)) }}</td>
            </tr>

            <tr class="cat-row">
                <td class="text-center" style="color: #6B21A8;">3000</td>
                <td colspan="3" class="text-left" style="color: #6B21A8;">EQUITY &amp; PARTNER CAPITAL</td>
            </tr>
            @foreach($bs['equity'] ?? [] as $item)
                @php $amt = (float) ($item['amount'] ?? 0); @endphp
                <tr class="{{ $loop->index % 2 === 1 ? 'alt-row' : '' }}">
                    <td class="text-center">{{ $item['code'] ?? '' }}</td>
                    <td class="text-left font-bold">{{ $item['name'] ?? '' }}</td>
                    <td class="text-right amt-cell" style="color: {{ $amt < 0 ? '#B91C1C' : '#0F172A' }};">{{ $fmtAmt($amt) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #6B21A8;">{{ $loop->last ? $fmtAmt((float) ($bs['total_equity'] ?? 0)) : '' }}</td>
                </tr>
            @endforeach
            <tr class="subtotal-row">
                <td class="text-center">TOTAL (C)</td>
                <td class="text-left">Total Equity &amp; Reserves</td>
                <td></td>
                <td class="text-right amt-cell">{{ $fmtAmt((float) ($bs['total_equity'] ?? 0)) }}</td>
            </tr>

            <tr class="totals-row">
                <td colspan="3" class="text-right">TOTAL LIABILITIES &amp; EQUITY (B + C)</td>
                <td class="text-right amt-cell">{{ $fmtAmt((float) ($bs['total_liabilities_equity'] ?? 0)) }}</td>
            </tr>
        </tbody>
    </table>
@endsection
