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
        font-size: 6.6pt;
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
    table.kpi-strip {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
    }
    table.kpi-strip td {
        border: 0.6pt solid #CBD5E1;
        background-color: #F8FAFC;
        padding: 4.5px 6px;
        text-align: center;
    }
    .kpi-lbl {
        font-size: 5.8pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 8.6pt;
        font-weight: bold;
        margin-top: 2px;
    }
    .kpi-sub {
        font-size: 5.8pt;
        color: #64748B;
        margin-top: 1px;
    }
    table.erp-pdf-table {
        margin-bottom: 7px;
    }
    table.erp-pdf-table thead th {
        font-size: 6pt;
        padding: 4.5px 3.5px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.4pt;
        padding: 4px 4px;
    }
    table.erp-pdf-table tbody tr.sec-income td {
        background-color: #ECFDF5;
        color: #065F46;
        font-weight: bold;
        font-size: 6.8pt;
        border-top: 0.9pt solid #A7F3D0;
        border-bottom: 0.8pt solid #A7F3D0;
    }
    table.erp-pdf-table tbody tr.sec-expense td {
        background-color: #FEF2F2;
        color: #991B1B;
        font-weight: bold;
        font-size: 6.8pt;
        border-top: 0.9pt solid #FECACA;
        border-bottom: 0.8pt solid #FECACA;
    }
    table.erp-pdf-table tbody tr.sec-trading td {
        background-color: #FEF9E7;
        color: #854D0E;
        font-weight: bold;
        font-size: 6.8pt;
        border-top: 0.9pt solid #FDE68A;
        border-bottom: 0.8pt solid #FDE68A;
    }
    table.erp-pdf-table tbody tr.sub-row td {
        background-color: #FEF9E7;
        font-weight: bold;
        color: #0F172A;
        border-top: 0.8pt solid #D9C46B;
        border-bottom: 0.8pt solid #D9C46B;
    }
    table.erp-pdf-table tbody tr.pbt-row td {
        background-color: #F0FDF4;
        font-weight: bold;
        color: #166534;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 7pt;
        padding: 5.5px 4px;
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
        $pnl = $pnlData ?? [];
        $fmtAmt = fn (float $v): string => number_format($v, 2);

        $totalIncomeCurr = (float) ($pnl['kpis']['total_income']['curr'] ?? 0);
        $totalExpCurr = (float) ($pnl['kpis']['total_expenses']['curr'] ?? 0);
        $grossProfitCurr = (float) ($pnl['kpis']['gross_profit']['curr'] ?? 0);
        $grossMarginPct = (float) ($pnl['kpis']['gross_profit']['margin'] ?? 0);
        $netProfitCurr = (float) ($pnl['kpis']['net_profit']['curr'] ?? 0);
        $netMarginPct = (float) ($pnl['kpis']['net_margin']['curr'] ?? 0);
        $opsRevVal = (float) ($pnl['income']['items'][0]['curr'] ?? 0);
        $cashCollected = (float) ($pnl['kpis']['total_income']['cash_collected'] ?? 0);
        $realizationPct = (float) ($pnl['kpis']['total_income']['realization'] ?? 0);
        $receivablesAmt = max(0.0, $totalIncomeCurr - $cashCollected);
    @endphp

    <table class="meta-strip">
        <tr>
            <td width="22%">
                <span class="meta-lbl">Financial Year:</span>
                <span class="meta-val">{{ $financialYearLabel ?? 'All Financial Years' }}</span>
            </td>
            <td width="30%">
                <span class="meta-lbl">Current Period:</span>
                <span class="meta-val">{{ $pnl['labels']['curr'] ?? 'Current Period' }}</span>
            </td>
            <td width="28%">
                <span class="meta-lbl">Prior Period:</span>
                <span class="meta-val">{{ $pnl['labels']['prior'] ?? 'Prior Period' }}</span>
            </td>
            <td width="20%">
                <span class="meta-lbl">Cost Center / View:</span>
                <span class="meta-val">{{ $costCenterLabel ?? 'All Cost Centers' }} ({{ $reportLevelLabel ?? 'Summary' }})</span>
            </td>
        </tr>
    </table>

    <table class="kpi-strip">
        <tr>
            <td width="20%">
                <div class="kpi-lbl">Total Income</div>
                <div class="kpi-val" style="color: #385B17;">&#8377;{{ $fmtAmt($totalIncomeCurr) }}</div>
                <div class="kpi-sub">{{ number_format($realizationPct, 0) }}% Collected</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Total Expenses</div>
                <div class="kpi-val" style="color: #047857;">&#8377;{{ $fmtAmt($totalExpCurr) }}</div>
                <div class="kpi-sub">{{ $pnl['expenses']['total_pct_of_rev'] ?? '0.00%' }} of Revenue</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Gross Profit</div>
                <div class="kpi-val" style="color: #6D28D9;">&#8377;{{ $fmtAmt($grossProfitCurr) }}</div>
                <div class="kpi-sub">{{ number_format($grossMarginPct, 1) }}% Gross Margin</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Net Profit (After Tax)</div>
                <div class="kpi-val" style="color: {{ $netProfitCurr < 0 ? '#B91C1C' : '#B45309' }};">&#8377;{{ $fmtAmt($netProfitCurr) }}</div>
                <div class="kpi-sub">{{ $netProfitCurr < 0 ? 'Net Loss' : '30% Tax Applied' }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Net Profit Margin</div>
                <div class="kpi-val" style="color: #0F172A;">{{ ($opsRevVal <= 0 && $netProfitCurr < 0) ? 'N/A' : (number_format($netMarginPct, 2) . '%') }}</div>
                <div class="kpi-sub">Cash Collected: &#8377;{{ $fmtAmt($cashCollected) }}</div>
            </td>
        </tr>
    </table>

    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="39%" class="text-left" style="padding-left: 6px;">PARTICULARS &amp; ACCOUNT DETAILS</th>
                <th width="13%">ACCOUNT</th>
                <th width="10%">% OF REVENUE</th>
                <th width="13.5%">{{ strtoupper((string) ($pnl['labels']['curr'] ?? 'CURRENT PERIOD')) }} (&#8377;)</th>
                <th width="13.5%">{{ strtoupper((string) ($pnl['labels']['prior'] ?? 'PRIOR PERIOD')) }} (&#8377;)</th>
                <th width="11%">VARIANCE / TREND</th>
            </tr>
        </thead>
        <tbody>
            @if(!empty($pnl['trading']['has_data']))
                <tr class="sec-trading">
                    <td colspan="3" class="text-left">TRADING ACCOUNT (DIRECT PROJECT COST &amp; WIP INVENTORY)</td>
                    <td colspan="3" class="text-right amt-cell">Closing WIP: &#8377;{{ $fmtAmt((float) ($pnl['trading']['closing_curr'] ?? 0)) }}</td>
                </tr>
                @foreach($pnl['trading']['items'] ?? [] as $tIdx => $item)
                    <tr class="{{ $tIdx % 2 === 1 ? 'alt-row' : '' }}">
                        <td class="text-left" style="padding-left: 12px;">{{ $item['name'] ?? '' }}</td>
                        <td class="text-center" style="color: #475569;">{{ $item['account'] ?? '—' }}</td>
                        <td class="text-right">{{ $item['pct_of_rev'] ?? '0.00%' }}</td>
                        <td class="text-right amt-cell font-bold">&#8377;{{ $fmtAmt((float) ($item['curr'] ?? 0)) }}</td>
                        <td class="text-right amt-cell" style="color: #64748B;">&#8377;{{ $fmtAmt((float) ($item['prior'] ?? 0)) }}</td>
                        <td class="text-center font-bold">{{ $item['var']['text'] ?? '—' }}</td>
                    </tr>
                @endforeach
            @endif

            <tr class="sec-income">
                <td colspan="3" class="text-left">A. INCOME</td>
                <td colspan="3" class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($pnl['income']['total_curr'] ?? 0)) }}</td>
            </tr>
            @foreach($pnl['income']['items'] ?? [] as $iIdx => $item)
                <tr class="{{ $iIdx % 2 === 1 ? 'alt-row' : '' }}">
                    <td class="text-left" style="padding-left: 12px;">{{ $item['name'] ?? '' }}</td>
                    <td class="text-center" style="color: #475569;">{{ $item['account'] ?? '—' }}</td>
                    <td class="text-right">{{ $item['pct_of_rev'] ?? '0.00%' }}</td>
                    <td class="text-right amt-cell font-bold">&#8377;{{ $fmtAmt((float) ($item['curr'] ?? 0)) }}</td>
                    <td class="text-right amt-cell" style="color: #64748B;">&#8377;{{ $fmtAmt((float) ($item['prior'] ?? 0)) }}</td>
                    <td class="text-center font-bold" style="color: {{ ($item['var']['type'] ?? '') === 'down' ? '#B91C1C' : '#047857' }};">{{ $item['var']['text'] ?? '—' }}</td>
                </tr>
            @endforeach
            <tr class="sub-row">
                <td colspan="2" class="text-left" style="color: #1E4D2B;">Total Income (A)</td>
                <td class="text-right" style="color: #1E4D2B;">{{ $pnl['income']['total_pct_of_rev'] ?? '100.00%' }}</td>
                <td class="text-right amt-cell" style="color: #1E4D2B;">&#8377;{{ $fmtAmt((float) ($pnl['income']['total_curr'] ?? 0)) }}</td>
                <td class="text-right amt-cell" style="color: #1E4D2B;">&#8377;{{ $fmtAmt((float) ($pnl['income']['total_prior'] ?? 0)) }}</td>
                <td class="text-center" style="color: #1E4D2B;">{{ $pnl['income']['total_var']['text'] ?? '—' }}</td>
            </tr>

            <tr class="sec-expense">
                <td colspan="3" class="text-left">B. EXPENSES</td>
                <td colspan="3" class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($pnl['expenses']['total_curr'] ?? 0)) }}</td>
            </tr>
            @foreach($pnl['expenses']['items'] ?? [] as $eIdx => $item)
                <tr class="{{ $eIdx % 2 === 1 ? 'alt-row' : '' }}">
                    <td class="text-left" style="padding-left: 12px;">{{ $item['name'] ?? '' }}</td>
                    <td class="text-center" style="color: #475569;">{{ $item['account'] ?? '—' }}</td>
                    <td class="text-right">{{ $item['pct_of_rev'] ?? '0.00%' }}</td>
                    <td class="text-right amt-cell font-bold">&#8377;{{ $fmtAmt((float) ($item['curr'] ?? 0)) }}</td>
                    <td class="text-right amt-cell" style="color: #64748B;">&#8377;{{ $fmtAmt((float) ($item['prior'] ?? 0)) }}</td>
                    <td class="text-center font-bold" style="color: {{ ($item['var']['type'] ?? '') === 'down' ? '#047857' : '#B91C1C' }};">{{ $item['var']['text'] ?? '—' }}</td>
                </tr>
            @endforeach
            <tr class="sub-row">
                <td colspan="2" class="text-left" style="color: #991B1B;">Total Expenses (B)</td>
                <td class="text-right" style="color: #B91C1C;">{{ $pnl['expenses']['total_pct_of_rev'] ?? '0.00%' }}</td>
                <td class="text-right amt-cell" style="color: #B91C1C;">&#8377;{{ $fmtAmt((float) ($pnl['expenses']['total_curr'] ?? 0)) }}</td>
                <td class="text-right amt-cell" style="color: #B91C1C;">&#8377;{{ $fmtAmt((float) ($pnl['expenses']['total_prior'] ?? 0)) }}</td>
                <td class="text-center" style="color: #B91C1C;">{{ $pnl['expenses']['total_var']['text'] ?? '—' }}</td>
            </tr>

            <tr class="pbt-row">
                <td colspan="2" class="text-left">C. Profit Before Tax (A - B)</td>
                <td class="text-right">{{ $pnl['profit_before_tax']['pct_of_rev'] ?? '0.00%' }}</td>
                <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($pnl['profit_before_tax']['curr'] ?? 0)) }}</td>
                <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($pnl['profit_before_tax']['prior'] ?? 0)) }}</td>
                <td class="text-center">{{ $pnl['profit_before_tax']['var']['text'] ?? '—' }}</td>
            </tr>
            <tr>
                <td class="text-left">D. Tax Provision (30% Corporate Tax Estimate)</td>
                <td class="text-center" style="color: #475569;">Statutory Tax</td>
                <td class="text-right">{{ $pnl['tax_expense']['pct_of_rev'] ?? '0.00%' }}</td>
                <td class="text-right amt-cell font-bold">&#8377;{{ $fmtAmt((float) ($pnl['tax_expense']['curr'] ?? 0)) }}</td>
                <td class="text-right amt-cell" style="color: #64748B;">&#8377;{{ $fmtAmt((float) ($pnl['tax_expense']['prior'] ?? 0)) }}</td>
                <td class="text-center">{{ $pnl['tax_expense']['var']['text'] ?? '—' }}</td>
            </tr>
            <tr class="totals-row">
                <td colspan="2" class="text-left">E. NET PROFIT AFTER TAX (C - D)</td>
                <td class="text-right">{{ $pnl['net_profit_after_tax']['pct_of_rev'] ?? '0.00%' }}</td>
                <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($pnl['net_profit_after_tax']['curr'] ?? 0)) }}</td>
                <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($pnl['net_profit_after_tax']['prior'] ?? 0)) }}</td>
                <td class="text-center">{{ $pnl['net_profit_after_tax']['var']['text'] ?? '—' }}</td>
            </tr>
        </tbody>
    </table>

    <table class="meta-strip">
        <tr>
            <td width="33.3%">
                <span class="meta-lbl">Customer Cash Collected:</span>
                <span class="meta-val" style="color: #0F172A;">&#8377;{{ $fmtAmt($cashCollected) }}</span>
            </td>
            <td width="33.3%">
                <span class="meta-lbl">Cash Realization Rate:</span>
                <span class="meta-val" style="color: #047857;">{{ number_format($realizationPct, 1) }}%</span>
            </td>
            <td width="33.4%">
                <span class="meta-lbl">Accounts Receivable:</span>
                <span class="meta-val" style="color: #8A7522;">&#8377;{{ $fmtAmt($receivablesAmt) }}</span>
            </td>
        </tr>
    </table>
@endsection
