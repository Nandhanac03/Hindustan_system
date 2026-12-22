@extends('pdf.layouts.common')

@push('styles')
<style>
    .sec-banner {
        color: #17365D;
        font-size: 9pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 2px 0 2px 7px;
        border-left: 3px solid #A38C29;
        margin: 8px 0 5px 0;
    }
    table.erp-pdf-table thead th {
        font-size: 6.5pt;
        padding: 5px 3.5px;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.9pt;
        padding: 4.5px 3.5px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        font-size: 7.3pt;
        padding: 5.5px 3.5px;
    }
    .sub-muted {
        font-size: 6.2pt;
        color: #475569;
        font-weight: normal;
        margin-top: 1px;
    }
</style>
@endpush

@section('content')
    @php
        $dirRows = $directoryRows ?? [];
        $dirTotals = $directoryTotals ?? [];
        $txns = $txnRows ?? [];
        $txTotals = $txnTotals ?? [];
    @endphp

    @if(empty($dirRows))
        <div class="empty-state">
            No bank account records available to export for the current filters.
        </div>
    @else
        <div class="sec-banner" style="margin-top: 0;">1. Company Bank Accounts Directory</div>
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="4%">SL</th>
                    <th width="20%">BANK / ACCOUNT DETAILS</th>
                    <th width="13%">ACCOUNT NUMBER</th>
                    <th width="15%">IFSC &amp; BRANCH</th>
                    <th width="13%">REALIZED (₹)</th>
                    <th width="12%">PENDING CHEQUES (₹)</th>
                    <th width="11%">BANK DEBITS (₹)</th>
                    <th width="12%">CURRENT BALANCE (₹)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($dirRows as $r)
                    @php
                        $realCount = (int) ($r['realized_count'] ?? 0);
                        $realAmt = (float) ($r['realized_amt'] ?? 0);
                        $pendCount = (int) ($r['pending_count'] ?? 0);
                        $pendAmt = (float) ($r['pending_amt'] ?? 0);
                        $debitAmt = (float) ($r['debit_amt'] ?? 0);
                        $balAmt = (float) ($r['balance_amt'] ?? 0);
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $r['sl'] ?? $loop->iteration }}</td>
                        <td class="text-left">
                            <div class="font-bold">{{ $r['bank_name'] ?? '' }}</div>
                            @if(!empty($r['account_meta']))
                                <div class="sub-muted">{{ $r['account_meta'] }}</div>
                            @endif
                        </td>
                        <td class="text-center">{{ $r['account_no'] ?? '—' }}</td>
                        <td class="text-center">{{ $r['ifsc_branch'] ?? '—' }}</td>
                        <td class="text-right font-bold" style="color: #047857;">
                            {{ $realCount }} (₹{{ number_format($realAmt, 2) }})
                        </td>
                        <td class="text-right font-bold" style="color: #B45309;">
                            {{ $pendCount }} (₹{{ number_format($pendAmt, 2) }})
                        </td>
                        <td class="text-right font-bold" style="color: #B91C1C;">
                            ₹{{ number_format($debitAmt, 2) }}
                        </td>
                        <td class="text-right font-bold" style="color: #8A7522;">
                            ₹{{ number_format($balAmt, 2) }}
                        </td>
                    </tr>
                @endforeach
                <tr class="totals-row">
                    <td colspan="4" class="text-center">TOTAL BANK ACCOUNTS SUMMARY ({{ count($dirRows) }} {{ count($dirRows) === 1 ? 'Account' : 'Accounts' }})</td>
                    <td class="text-right">₹{{ number_format((float) ($dirTotals['realizedAmt'] ?? 0), 2) }}</td>
                    <td class="text-right">₹{{ number_format((float) ($dirTotals['pendingAmt'] ?? 0), 2) }}</td>
                    <td class="text-right">₹{{ number_format((float) ($dirTotals['debitAmt'] ?? 0), 2) }}</td>
                    <td class="text-right">₹{{ number_format((float) ($dirTotals['balanceAmt'] ?? 0), 2) }}</td>
                </tr>
            </tbody>
        </table>

        @if(!empty($txns))
            <div class="sec-banner" style="margin-top: 12px;">2. Bank Transaction Statement Entries</div>
            <table class="erp-pdf-table">
                <thead>
                    <tr>
                        <th width="4%">SL</th>
                        <th width="11%">BANK ACCOUNT</th>
                        <th width="7.5%">DATE</th>
                        <th width="13.5%">VOUCHER / REF NO.</th>
                        <th width="20%">PARTICULARS / CUSTOMER</th>
                        <th width="11.5%">INSTRUMENT</th>
                        <th width="5.5%">TYPE</th>
                        <th width="9%">CREDIT (₹)</th>
                        <th width="9%">DEBIT (₹)</th>
                        <th width="9%">BALANCE (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($txns as $t)
                        @php
                            $tType = strtoupper((string) ($t['type'] ?? 'CREDIT'));
                            $isDebit = $tType === 'DEBIT';
                            $creditAmt = (float) ($t['credit_amt'] ?? 0);
                            $debitAmt = (float) ($t['debit_amt'] ?? 0);
                            $balAmt = (float) ($t['balance_amt'] ?? 0);
                        @endphp
                        <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                            <td class="text-center font-bold">{{ $t['sl'] ?? $loop->iteration }}</td>
                            <td class="text-left font-bold">{{ $t['bank_name'] ?? '' }}</td>
                            <td class="text-center">{{ $t['date'] ?? '—' }}</td>
                            <td class="text-left">{{ $t['voucher_ref'] ?? '—' }}</td>
                            <td class="text-left">{{ $t['particulars'] ?? '—' }}</td>
                            <td class="text-center">{{ $t['instrument'] ?? '—' }}</td>
                            <td class="text-center font-bold" style="color: {{ $isDebit ? '#B91C1C' : '#047857' }};">{{ $tType }}</td>
                            <td class="text-right font-bold" style="color: #047857;">{{ $creditAmt > 0 ? number_format($creditAmt, 2) : '—' }}</td>
                            <td class="text-right font-bold" style="color: #B91C1C;">{{ $debitAmt > 0 ? number_format($debitAmt, 2) : '—' }}</td>
                            <td class="text-right font-bold">{{ number_format($balAmt, 2) }}</td>
                        </tr>
                    @endforeach
                    <tr class="totals-row">
                        <td colspan="7" class="text-center">TOTAL STATEMENT SUMMARY ({{ count($txns) }} {{ count($txns) === 1 ? 'Entry' : 'Entries' }})</td>
                        <td class="text-right">₹{{ number_format((float) ($txTotals['creditAmt'] ?? 0), 2) }}</td>
                        <td class="text-right">₹{{ number_format((float) ($txTotals['debitAmt'] ?? 0), 2) }}</td>
                        <td class="text-center">—</td>
                    </tr>
                </tbody>
            </table>
        @endif
    @endif
@endsection
