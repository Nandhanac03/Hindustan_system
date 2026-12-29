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
        padding: 5px 6px;
        text-align: center;
    }
    .kpi-lbl {
        font-size: 5.9pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 8.8pt;
        font-weight: bold;
        margin-top: 2px;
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
        margin-bottom: 8px;
    }
    table.erp-pdf-table thead th {
        font-size: 6pt;
        padding: 5px 3.5px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.5pt;
        padding: 4.5px 3.5px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.9pt;
        padding: 5.5px 4px;
        border-color: #047857;
        white-space: nowrap;
    }
    .amt-cell {
        white-space: nowrap;
    }
    .disclaimer-box {
        margin-top: 6px;
        padding: 5px 8px;
        border: 0.6pt solid #E2E8F0;
        background-color: #FFFBEB;
        font-size: 6.5pt;
        color: #78350F;
    }
</style>
@endpush

@section('content')
    @php
        $s = is_array($stats ?? null) ? $stats : [];
        $rows = $entries ?? collect([]);
        $rowCount = is_countable($rows) ? count($rows) : 0;
        $fmtAmt = fn (float $v): string => number_format($v, 2);

        $totTaxable = (float) $rows->sum('taxable_value');
        $totTax = (float) $rows->sum('total_tax');
        $totGrand = (float) $rows->sum('grand_total');
    @endphp

    <table class="meta-strip">
        <tr>
            <td width="25%">
                <span class="meta-lbl">Financial Year:</span>
                <span class="meta-val">{{ $fyLabel ?? '—' }}</span>
            </td>
            <td width="25%">
                <span class="meta-lbl">Period:</span>
                <span class="meta-val">{{ $dateRangeLabel ?? '—' }}</span>
            </td>
            <td width="25%">
                <span class="meta-lbl">Filing Period:</span>
                <span class="meta-val">{{ $filingPeriod ?? '—' }}</span>
            </td>
            <td width="25%">
                <span class="meta-lbl">Scope / View:</span>
                <span class="meta-val">{{ $sectionLabel ?? 'All Sections' }}{{ ($sectionLabel ?? '') !== ($tabLabel ?? '') && !empty($tabLabel) ? ' — ' . $tabLabel : '' }}</span>
            </td>
        </tr>
    </table>

    <table class="kpi-strip">
        <tr>
            <td width="20%">
                <div class="kpi-lbl">Total Sales (Taxable)</div>
                <div class="kpi-val" style="color: #17365D;">&#8377;{{ $fmtAmt((float) ($s['total_taxable_sales'] ?? 0)) }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Output Tax (Liability)</div>
                <div class="kpi-val" style="color: #047857;">&#8377;{{ $fmtAmt((float) ($s['output_tax'] ?? 0)) }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Input Tax Credit (ITC)</div>
                <div class="kpi-val" style="color: #6B21A8;">&#8377;{{ $fmtAmt((float) ($s['input_tax'] ?? 0)) }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Net GST Payable</div>
                <div class="kpi-val" style="color: #B45309;">&#8377;{{ $fmtAmt((float) ($s['net_payable'] ?? 0)) }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Effective Tax Rate</div>
                <div class="kpi-val" style="color: #0E7490;">{{ number_format((float) ($s['effective_tax_rate'] ?? 0), 2) }}%</div>
            </td>
        </tr>
    </table>

    @if(($activeTabKey ?? 'summary') === 'summary')
        <div class="sec-title">Statutory Breakdown by Tax Category</div>
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="36%" class="text-left" style="padding-left: 6px;">REVENUE SOURCE / TAX NATURE</th>
                    <th width="16%" class="text-right" style="padding-right: 6px;">TAXABLE VALUE (&#8377;)</th>
                    <th width="16%" class="text-right" style="padding-right: 6px;">CGST (&#8377;)</th>
                    <th width="16%" class="text-right" style="padding-right: 6px;">SGST (&#8377;)</th>
                    <th width="16%" class="text-right" style="padding-right: 6px;">TOTAL TAX (&#8377;)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-left font-bold">Sales &amp; Unit Bookings</td>
                    <td class="text-right amt-cell font-bold">&#8377;{{ $fmtAmt((float) ($s['sales_taxable'] ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($s['sales_cgst'] ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($s['sales_sgst'] ?? 0)) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #8A7522;">&#8377;{{ $fmtAmt((float) ($s['sales_tax'] ?? 0)) }}</td>
                </tr>
                <tr class="alt-row">
                    <td class="text-left font-bold">Custom Alterations / Extra Works</td>
                    <td class="text-right amt-cell font-bold">&#8377;{{ $fmtAmt((float) ($s['extra_taxable'] ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($s['extra_cgst'] ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($s['extra_sgst'] ?? 0)) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #8A7522;">&#8377;{{ $fmtAmt((float) ($s['extra_tax'] ?? 0)) }}</td>
                </tr>
                @if(((float) ($s['inter_taxable'] ?? 0)) > 0 || ((float) ($s['total_igst'] ?? 0)) > 0)
                    <tr>
                        <td class="text-left font-bold">Inter-State (IGST)</td>
                        <td class="text-right amt-cell font-bold">&#8377;{{ $fmtAmt((float) ($s['inter_taxable'] ?? 0)) }}</td>
                        <td class="text-right amt-cell" style="color: #94A3B8;">&#8377;0.00</td>
                        <td class="text-right amt-cell" style="color: #94A3B8;">&#8377;0.00</td>
                        <td class="text-right amt-cell font-bold" style="color: #8A7522;">&#8377;{{ $fmtAmt((float) ($s['total_igst'] ?? 0)) }}</td>
                    </tr>
                @endif
                <tr class="totals-row">
                    <td class="text-left" style="padding-left: 6px;">TOTAL OUTPUT GST SUMMARY</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($s['total_taxable_sales'] ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($s['total_cgst'] ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($s['total_sgst'] ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($s['output_tax'] ?? 0)) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="sec-title">GST Transaction Register ({{ ($activeTabKey ?? 'summary') !== 'summary' ? (($tabLabel ?? '') . ' — ') : '' }}{{ $rowCount }} {{ $rowCount === 1 ? 'Entry' : 'Entries' }})</div>
    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="4%">SL</th>
                <th width="14%">TAX NATURE / SECTION</th>
                <th width="13%">INVOICE NO</th>
                <th width="8.5%">DATE</th>
                <th width="21%">CUSTOMER / ENTITY</th>
                <th width="12.5%">TAXABLE BASE (&#8377;)</th>
                <th width="6.5%">GST (%)</th>
                <th width="9.5%">GST AMOUNT (&#8377;)</th>
                <th width="11%">INVOICE TOTAL (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $row)
                @php
                    $isOutput = ($row->tax_nature ?? 'output') === 'output';
                    $badgeClass = $isOutput ? 'badge-active' : 'badge-exchanged';
                @endphp
                <tr class="{{ $idx % 2 === 1 ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="text-left">
                        <span class="badge {{ $badgeClass }}">{{ strtoupper((string) ($row->type ?? 'GST')) }}</span>
                    </td>
                    <td class="text-left font-bold" style="color: #17365D;">{{ $row->invoice_number ?? 'N/A' }}</td>
                    <td class="text-center">{{ $row->date ?? '—' }}</td>
                    <td class="text-left font-bold">{{ $row->entity_name ?? ($row->customer_name ?? 'N/A') }}</td>
                    <td class="text-right amt-cell font-bold">&#8377;{{ $fmtAmt((float) ($row->taxable_value ?? 0)) }}</td>
                    <td class="text-center font-bold" style="color: #8A7522;">{{ number_format((float) ($row->gst_rate ?? 0), 2) }}%</td>
                    <td class="text-right amt-cell font-bold" style="color: #8A7522;">&#8377;{{ $fmtAmt((float) ($row->total_tax ?? 0)) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #0F172A;">&#8377;{{ $fmtAmt((float) ($row->grand_total ?? 0)) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty-state">No GST tax transaction records found matching the selected filters.</td>
                </tr>
            @endforelse

            @if($rowCount > 0)
                <tr class="totals-row">
                    <td colspan="5" class="text-right">TOTAL ({{ $rowCount }} {{ $rowCount === 1 ? 'ENTRY' : 'ENTRIES' }})</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt($totTaxable) }}</td>
                    <td class="text-center">—</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt($totTax) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt($totGrand) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="disclaimer-box">
        <strong>Note:</strong> This report is for information purpose only and should not be considered as final GST return.
    </div>
@endsection
