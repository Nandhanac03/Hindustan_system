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
        padding: 5px 7px;
        text-align: center;
    }
    .kpi-lbl {
        font-size: 6.1pt;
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
        padding: 4.5px 3px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.4pt;
        padding: 4px 3px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.8pt;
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
        $entries = $expenses ?? collect([]);
        $entryCount = is_countable($entries) ? count($entries) : 0;
        $fmtAmt = fn (float $v): string => abs($v - round($v)) < 0.005
            ? number_format(round($v), 0)
            : number_format($v, 2);

        $periodLabel = 'All Dates';
        if (!empty($fromDate) && !empty($toDate)) {
            $periodLabel = \Carbon\Carbon::parse($fromDate)->format('d M Y') . ' to ' . \Carbon\Carbon::parse($toDate)->format('d M Y');
        } elseif (!empty($fromDate)) {
            $periodLabel = 'From ' . \Carbon\Carbon::parse($fromDate)->format('d M Y');
        } elseif (!empty($toDate)) {
            $periodLabel = 'Up to ' . \Carbon\Carbon::parse($toDate)->format('d M Y');
        } elseif (!empty($financialYear) && $financialYear !== 'All') {
            $periodLabel = 'FY ' . $financialYear;
        }
    @endphp

    <table class="meta-strip">
        <tr>
            <td width="27%">
                <span class="meta-lbl">Site / Project:</span>
                <span class="meta-val">{{ $projectName ?? 'All Sites' }}</span>
            </td>
            <td width="27%">
                <span class="meta-lbl">Period:</span>
                <span class="meta-val">{{ $periodLabel }}</span>
            </td>
            <td width="26%">
                <span class="meta-lbl">Category / Mode:</span>
                <span class="meta-val">{{ $categoryLabel ?? 'All Categories' }} · {{ $paymentModeLabel ?? 'All Modes' }}</span>
            </td>
            <td width="20%">
                <span class="meta-lbl">Generated On:</span>
                <span class="meta-val">{{ now('Asia/Kolkata')->format('d M Y, h:i A') }}</span>
            </td>
        </tr>
    </table>

    <table class="kpi-strip">
        <tr>
            <td width="25%">
                <div class="kpi-lbl">Total Site Expenses</div>
                <div class="kpi-val" style="color: #1D4ED8;">&#8377;{{ $fmtAmt((float) ($totalAmount ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Petty Cash Balance</div>
                <div class="kpi-val" style="color: #047857;">&#8377;{{ $fmtAmt((float) ($availableBalance ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">This Month Outflow</div>
                <div class="kpi-val" style="color: #B91C1C;">&#8377;{{ $fmtAmt((float) ($thisMonthTotal ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Voucher Entries</div>
                <div class="kpi-val" style="color: #8A7522;">{{ $entryCount }}</div>
            </td>
        </tr>
    </table>

    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="4%">SL NO</th>
                <th width="9%">DATE</th>
                <th width="13%">VOUCHER NO.</th>
                <th width="13%">PROJECT / SITE</th>
                <th width="13%">CATEGORY</th>
                <th width="21%">PARTICULARS</th>
                <th width="9%">PAYMENT MODE</th>
                <th width="8%">BILL NO.</th>
                <th width="10%">AMOUNT (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $index => $exp)
                @php
                    $amt = (float) ($exp['amount'] ?? 0);
                    $billNo = trim((string) ($exp['bill_no'] ?? ''));
                @endphp
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $exp['formatted_date'] ?? '—' }}</td>
                    <td class="text-left font-bold" style="color: #8A7522;">{{ $exp['voucher_number'] ?? '—' }}</td>
                    <td class="text-left">{{ $exp['project_name'] ?? '—' }}</td>
                    <td class="text-left font-bold">{{ $exp['category'] ?? '—' }}</td>
                    <td class="text-left">{{ $exp['particulars'] ?: ($exp['narration'] ?? '—') }}</td>
                    <td class="text-center">{{ $exp['payment_mode'] ?? 'Cash' }}</td>
                    <td class="text-left">{{ $billNo !== '' ? $billNo : '—' }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #0F172A;">&#8377;{{ $fmtAmt($amt) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty-state">No daily site expenses found matching the selected criteria.</td>
                </tr>
            @endforelse

            @if($entryCount > 0)
                <tr class="totals-row">
                    <td colspan="8" class="text-right">
                        TOTAL SUMMARY ({{ $entryCount }} {{ $entryCount === 1 ? 'VOUCHER' : 'VOUCHERS' }})
                    </td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($totalAmount ?? 0)) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
@endsection
