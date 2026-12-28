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
        padding: 4.5px 2.5px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.4pt;
        padding: 4px 2.5px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.9pt;
        padding: 5px 2.5px;
        border-color: #047857;
    }
    .sub-note {
        font-size: 5.6pt;
        color: #64748B;
        margin-top: 1px;
    }
</style>
@endpush

@section('content')
    @php
        $records = $rows ?? collect();
        $sumTotal = 0.0;
        $sumRealized = 0.0;
        $sumPending = 0.0;
        $sumBounced = 0.0;

        foreach ($records as $r) {
            $amt = (float) ($r['amount'] ?? 0);
            $st = (string) ($r['realization_status'] ?? 'pending');
            $sumTotal += $amt;
            if ($st === 'realized') {
                $sumRealized += $amt;
            } elseif (in_array($st, ['pending', 'cheque_in_hand', 'deposited'], true)) {
                $sumPending += $amt;
            } elseif ($st === 'bounced') {
                $sumBounced += $amt;
            }
        }
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="25%">
                <div class="kpi-lbl">Total Registered Receipts</div>
                <div class="kpi-val" style="color: #17365D;">{{ count($records) }} (₹{{ number_format($sumTotal, 2) }})</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Realized Collections</div>
                <div class="kpi-val" style="color: #047857;">₹{{ number_format($sumRealized, 2) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Pending Clearance</div>
                <div class="kpi-val" style="color: #B45309;">₹{{ number_format($sumPending, 2) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Bounced / Dishonored</div>
                <div class="kpi-val" style="color: #B91C1C;">₹{{ number_format($sumBounced, 2) }}</div>
            </td>
        </tr>
    </table>

    @if(count($records) === 0)
        <div class="empty-state">
            No cheque or receipt entries found matching the selected filter criteria.
        </div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="3.5%">SL</th>
                    <th width="9%">RECEIPT NO.</th>
                    <th width="7.5%">DATE</th>
                    <th width="16.5%">CUSTOMER &amp; UNIT</th>
                    <th width="15.5%">COMPANY BANK ACCOUNT</th>
                    <th width="11%">CUSTOMER BANK</th>
                    <th width="10%">PAYMENT MODE</th>
                    <th width="9%">REF / CHEQUE NO.</th>
                    <th width="9.5%">AMOUNT (₹)</th>
                    <th width="8.5%">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @foreach($records as $idx => $r)
                    @php
                        $st = (string) ($r['realization_status'] ?? 'pending');
                        $bCls = $st === 'realized' ? 'badge-active' : ($st === 'bounced' ? 'badge-cancelled' : (in_array($st, ['pending', 'cheque_in_hand', 'deposited'], true) ? 'badge-exchanged' : 'badge-default'));
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="text-center font-bold" style="color: #17365D;">{{ $r['ref'] ?? '—' }}</td>
                        <td class="text-center">{{ $r['date'] ?? '—' }}</td>
                        <td class="text-left">
                            <div class="font-bold" style="color: #0F172A;">{{ $r['customer_name'] ?? 'General Payer' }}</div>
                            @if(!empty($r['unit_floor_info']))
                                <div class="sub-note">{{ $r['unit_floor_info'] }}</div>
                            @endif
                        </td>
                        <td class="text-left">{{ $r['company_bank'] ?? '—Not Assigned—' }}</td>
                        <td class="text-left">{{ $r['customer_bank'] ?? '—' }}</td>
                        <td class="text-center">{{ $r['payment_mode'] ?? 'Cash' }}</td>
                        <td class="text-center font-bold">{{ $r['reference_no'] ?? '—' }}</td>
                        <td class="text-right font-bold" style="color: #0F172A;">₹{{ number_format((float) ($r['amount'] ?? 0), 2) }}</td>
                        <td class="text-center">
                            <span class="badge {{ $bCls }}">{{ $r['status_display_name'] ?? strtoupper($st) }}</span>
                        </td>
                    </tr>
                @endforeach
                <tr class="totals-row">
                    <td colspan="8" class="text-center">TOTAL SUMMARY ({{ count($records) }} {{ count($records) === 1 ? 'Receipt' : 'Receipts' }})</td>
                    <td class="text-right">₹{{ number_format($sumTotal, 2) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
