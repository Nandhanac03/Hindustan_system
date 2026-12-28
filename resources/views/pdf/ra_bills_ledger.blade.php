@extends('pdf.layouts.common')

@push('styles')
<style>
    table.erp-pdf-table thead th {
        font-size: 6.4pt;
        padding: 5px 3px;
        line-height: 1.25;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.8pt;
        padding: 4.5px 3px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        font-size: 7.2pt;
        padding: 5.5px 3px;
        white-space: nowrap;
    }
    .amt-cell {
        white-space: nowrap;
    }
</style>
@endpush

@section('content')
    @php
        $entries = $rows ?? [];
        $tot = $totals ?? [];
        $summaryDebit = (float) ($tot['debit'] ?? 0);
        $summaryCredit = (float) ($tot['credit'] ?? 0);
        $summaryBalance = (float) ($tot['balance'] ?? ($summaryDebit - $summaryCredit));
        $fmtAmt = fn(float $v): string => abs($v - round($v)) < 0.005
            ? number_format(round($v), 0)
            : number_format($v, 2);
    @endphp

    @if(empty($entries))
        <div class="empty-state">
            No contractor ledger records available for the selected filter criteria.
        </div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="4.5%">SL NO</th>
                    <th width="8.5%">DATE</th>
                    <th width="16.5%">CONTRACTOR</th>
                    <th width="10.5%">TRANSACTION TYPE</th>
                    <th width="12.0%">REF / VOUCHER NO.</th>
                    <th width="13.5%">VERIFIED ENGINEER</th>
                    <th width="11.5%">DEBIT / CLAIM (₹)</th>
                    <th width="11.5%">CREDIT / PAID (₹)</th>
                    <th width="11.5%">RUNNING BALANCE (₹)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($entries as $idx => $entry)
                    @php
                        $debit = (float) ($entry['debit'] ?? 0);
                        $credit = (float) ($entry['credit'] ?? 0);
                        $balance = (float) ($entry['balance'] ?? 0);
                        $txType = (string) ($entry['type'] ?? 'Verified Claim');
                        $isClaim = stripos($txType, 'Claim') !== false;
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="text-center">{{ $entry['date'] ?? '—' }}</td>
                        <td class="text-left font-bold">{{ $entry['contractor'] ?? '—' }}</td>
                        <td class="text-center">
                            <span class="badge {{ $isClaim ? 'badge-exchanged' : 'badge-active' }}">
                                {{ $txType }}
                            </span>
                        </td>
                        <td class="text-center font-bold" style="color: #17365D;">{{ $entry['ref'] ?? '—' }}</td>
                        <td class="text-center">{{ $entry['verified_engineer'] ?? '—' }}</td>
                        <td class="text-center font-bold amt-cell" style="color: #1E40AF;">{{ $debit > 0 ? '₹' . $fmtAmt($debit) : '0' }}</td>
                        <td class="text-center font-bold amt-cell" style="color: #047857;">{{ $credit > 0 ? '₹' . $fmtAmt($credit) : '0' }}</td>
                        <td class="text-center font-bold amt-cell" style="color: {{ $balance > 0 ? '#B91C1C' : '#047857' }};">&#8377;{{ $fmtAmt($balance) }}</td>
                    </tr>
                @endforeach

                <tr class="totals-row">
                    <td colspan="6" class="text-center">TOTAL SUMMARY</td>
                    <td class="text-center">&#8377;{{ $fmtAmt($summaryDebit) }}</td>
                    <td class="text-center">&#8377;{{ $fmtAmt($summaryCredit) }}</td>
                    <td class="text-center">&#8377;{{ $fmtAmt($summaryBalance) }}</td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
