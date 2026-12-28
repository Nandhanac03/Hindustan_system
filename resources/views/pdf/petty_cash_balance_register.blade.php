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
        $entries = $transactions ?? collect([]);
        $entryCount = is_countable($entries) ? count($entries) : 0;
        $fmtAmt = fn (float $v): string => abs($v - round($v)) < 0.005
            ? number_format(round($v), 0)
            : number_format($v, 2);
        $fmtSigned = function (float $v) use ($fmtAmt): string {
            $prefix = $v < 0 ? '-' : '';
            return $prefix . '&#8377;' . $fmtAmt(abs($v));
        };
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="25%">
                <div class="kpi-lbl">Opening Balance</div>
                <div class="kpi-val" style="color: #17365D;">{!! $fmtSigned((float) ($openingBalance ?? 0)) !!}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Total Cash In</div>
                <div class="kpi-val" style="color: #047857;">&#8377;{{ $fmtAmt((float) ($cashIn ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Total Cash Out</div>
                <div class="kpi-val" style="color: #B91C1C;">&#8377;{{ $fmtAmt((float) ($cashOut ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Closing Balance</div>
                <div class="kpi-val" style="color: #8A7522;">{!! $fmtSigned((float) ($closingBalance ?? 0)) !!}</div>
            </td>
        </tr>
    </table>

    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="4%">SL NO</th>
                <th width="9%">DATE</th>
                <th width="14%">VOUCHER NO.</th>
                <th width="29%">TYPE / PARTICULARS</th>
                <th width="11%">CASH IN (&#8377;)</th>
                <th width="11%">CASH OUT (&#8377;)</th>
                <th width="11%">BALANCE (&#8377;)</th>
                <th width="11%">REFERENCE</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $index => $txn)
                @php
                    $vCashIn = (float) ($txn->cash_in ?? 0);
                    $vCashOut = (float) ($txn->cash_out ?? 0);
                    $vBalance = (float) ($txn->balance ?? 0);
                    $refVal = ($txn->reference && $txn->reference !== 'N/A') ? $txn->reference : '—';
                @endphp
                <tr>
                    <td class="text-center font-bold">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $txn->date_formatted ?? $txn->date ?? '—' }}</td>
                    <td class="text-left font-bold" style="color: #17365D;">{{ $txn->voucher_number ?? '—' }}</td>
                    <td class="text-left font-bold">{{ $txn->type_label ?? '—' }}</td>
                    <td class="text-right amt-cell font-bold" style="color: {{ $vCashIn > 0 ? '#047857' : '#64748B' }};">
                        {!! $vCashIn > 0 ? '&#8377;' . $fmtAmt($vCashIn) : '—' !!}
                    </td>
                    <td class="text-right amt-cell font-bold" style="color: {{ $vCashOut > 0 ? '#B91C1C' : '#64748B' }};">
                        {!! $vCashOut > 0 ? '&#8377;' . $fmtAmt($vCashOut) : '—' !!}
                    </td>
                    <td class="text-right amt-cell font-bold" style="color: {{ $vBalance < 0 ? '#B91C1C' : '#0F172A' }};">
                        {!! $fmtSigned($vBalance) !!}
                    </td>
                    <td class="text-left">{{ $refVal }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty-state">No petty cash transactions found matching the selected criteria.</td>
                </tr>
            @endforelse

            @if($entryCount > 0)
                <tr class="totals-row">
                    <td colspan="4" class="text-right">
                        TOTAL SUMMARY ({{ $entryCount }} {{ $entryCount === 1 ? 'ENTRY' : 'ENTRIES' }})
                    </td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($cashIn ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($cashOut ?? 0)) }}</td>
                    <td class="text-right amt-cell">{!! $fmtSigned((float) ($closingBalance ?? 0)) !!}</td>
                    <td class="text-center">—</td>
                </tr>
            @endif
        </tbody>
    </table>
@endsection
