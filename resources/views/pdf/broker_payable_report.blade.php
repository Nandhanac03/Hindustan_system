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
        font-size: 6.3pt;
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
        font-size: 6.1pt;
        padding: 4.5px 3px;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.5pt;
        padding: 4px 3px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        font-size: 7pt;
        padding: 5px 3px;
    }
</style>
@endpush

@section('content')
    @php
        $rows = $entries ?? [];
        $tot = $totals ?? [];
        $totalCredit = (float) ($tot['credit'] ?? 0);
        $totalDebit = (float) ($tot['debit'] ?? 0);
        $netBalance = (float) ($tot['netBalance'] ?? ($totalCredit - $totalDebit));
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="25%">
                <div class="kpi-lbl">Registered Brokers / Entries</div>
                <div class="kpi-val" style="color: #17365D;">{{ (int) ($tot['brokersCount'] ?? 0) }} Brokers ({{ count($rows) }} Entries)</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Earned Commission Share</div>
                <div class="kpi-val" style="color: #047857;">₹{{ number_format($totalCredit, 2) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Total Payouts Released</div>
                <div class="kpi-val" style="color: #B91C1C;">₹{{ number_format($totalDebit, 2) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Current Net Payable Balance</div>
                <div class="kpi-val" style="color: #8A7522;">₹{{ number_format($netBalance, 2) }}</div>
            </td>
        </tr>
    </table>

    @if(empty($rows))
        <div class="empty-state">
            No broker statement entries found matching the selected filter criteria.
        </div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="3.5%">SL</th>
                    <th width="8.5%">TRANSACTION DATE</th>
                    <th width="13%">BROKER NAME</th>
                    <th width="11%">REF / VOUCHER NO.</th>
                    <th width="22%">DESCRIPTION / PARTICULARS</th>
                    <th width="11%">PAYMENT MODE</th>
                    <th width="9%">COMMISSION ALLOCATED (₹)</th>
                    <th width="8%">PAYOUT RELEASED (₹)</th>
                    <th width="8.5%">RUNNING BALANCE (₹)</th>
                    <th width="5.5%">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $idx => $entry)
                    @php
                        $credit = (float) ($entry['credit'] ?? 0);
                        $debit = (float) ($entry['debit'] ?? 0);
                        $runBal = (float) ($entry['running_balance'] ?? 0);
                        $statusKey = strtolower((string) ($entry['status'] ?? 'pending'));
                        if ($statusKey === 'paid' || $debit > 0) {
                            $statusLabel = 'PAID';
                            $badgeCls = 'badge-active';
                        } elseif ($statusKey === 'partial') {
                            $statusLabel = 'PARTIAL';
                            $badgeCls = 'badge-exchanged';
                        } elseif ($credit > 0) {
                            $statusLabel = 'ALLOCATED';
                            $badgeCls = 'badge-default';
                        } else {
                            $statusLabel = 'PENDING';
                            $badgeCls = 'badge-cancelled';
                        }
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="text-center">{{ $entry['date_formatted'] ?? '—' }}</td>
                        <td class="text-left font-bold">{{ $entry['broker_name'] ?? '—' }}</td>
                        <td class="text-left font-bold" style="color: #17365D;">{{ $entry['ref_no'] ?? '—' }}</td>
                        <td class="text-left">{{ $entry['description'] ?? '—' }}</td>
                        <td class="text-center">{{ $entry['payment_mode'] ?? '—' }}</td>
                        <td class="text-right font-bold" style="color: #047857;">{{ $credit > 0 ? '₹' . number_format($credit, 2) : '—' }}</td>
                        <td class="text-right font-bold" style="color: #B91C1C;">{{ $debit > 0 ? '₹' . number_format($debit, 2) : '—' }}</td>
                        <td class="text-right font-bold">₹{{ number_format($runBal, 2) }}</td>
                        <td class="text-center"><span class="badge {{ $badgeCls }}">{{ $statusLabel }}</span></td>
                    </tr>
                @endforeach

                <tr class="totals-row">
                    <td colspan="6" class="text-center">TOTAL SUMMARY ({{ count($rows) }} {{ count($rows) === 1 ? 'ENTRY' : 'ENTRIES' }})</td>
                    <td class="text-right">₹{{ number_format($totalCredit, 2) }}</td>
                    <td class="text-right">₹{{ number_format($totalDebit, 2) }}</td>
                    <td class="text-right">₹{{ number_format($netBalance, 2) }}</td>
                    <td class="text-center">—</td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
