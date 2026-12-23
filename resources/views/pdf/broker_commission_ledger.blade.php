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
        font-size: 6.6pt;
        padding: 4px 3px;
    }
    table.erp-pdf-table tbody tr.sub-banner td {
        background-color: #FDF8EE;
        color: #854D0E;
        font-weight: bold;
        font-size: 6.2pt;
        padding: 3.5px 5px;
        border: 0.6pt solid #CBD5E1;
        text-align: left;
    }
    table.erp-pdf-table tbody tr.sub-head td {
        background-color: #475569;
        color: #FFFFFF;
        font-weight: bold;
        font-size: 5.8pt;
        padding: 3px 3px;
        border: 0.6pt solid #94A3B8;
        text-align: center;
    }
    table.erp-pdf-table tbody tr.sub-row td {
        background-color: #F8FAFC;
        color: #334155;
        font-size: 6.1pt;
        padding: 3px 3px;
        border: 0.6pt solid #CBD5E1;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        font-size: 7pt;
        padding: 5px 3px;
    }
</style>
@endpush

@section('content')
    @php
        $dealRows = $deals ?? [];
        $tot = $totals ?? [];
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="25%">
                <div class="kpi-lbl">Total Commission Accrued</div>
                <div class="kpi-val" style="color: #1E3A8A;">₹{{ number_format((float) ($tot['commission'] ?? 0), 2) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Total Disbursements Released</div>
                <div class="kpi-val" style="color: #047857;">₹{{ number_format((float) ($tot['paid'] ?? 0), 2) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Outstanding Ledger Balance</div>
                <div class="kpi-val" style="color: #B91C1C;">₹{{ number_format((float) ($tot['balance'] ?? 0), 2) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Filtered Deals &amp; Net Sale Value</div>
                <div class="kpi-val" style="color: #8A7522;">{{ count($dealRows) }} {{ count($dealRows) === 1 ? 'Deal' : 'Deals' }} (₹{{ number_format((float) ($tot['saleValue'] ?? 0), 2) }})</div>
            </td>
        </tr>
    </table>

    @if(empty($dealRows))
        <div class="empty-state">
            No brokerage deals found matching the selected filter criteria.
        </div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="3.5%">SL</th>
                    <th width="10.5%">BOOKING / SALE NO.</th>
                    <th width="7.5%">BOOKING DATE</th>
                    <th width="12%">BROKER NAME</th>
                    <th width="12%">CUSTOMER NAME</th>
                    <th width="8.5%">UNIT / DOOR NO.</th>
                    <th width="10.5%">NET SALE VALUE (₹)</th>
                    <th width="10%">COMMISSION ACCRUED (₹)</th>
                    <th width="9%">PAID AMOUNT (₹)</th>
                    <th width="9%">BALANCE DUE (₹)</th>
                    <th width="7.5%">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @foreach($dealRows as $idx => $deal)
                    @php
                        $saleVal = (float) ($deal['net_sale_value'] ?? 0);
                        $commVal = (float) ($deal['commission_amount'] ?? 0);
                        $paidVal = (float) ($deal['paid_amount'] ?? 0);
                        $balVal = (float) ($deal['balance_due'] ?? 0);
                        $statusRaw = strtolower((string) ($deal['status'] ?? 'pending'));
                        if ($statusRaw === 'paid' || ($commVal > 0 && $paidVal >= $commVal)) {
                            $statusLabel = 'PAID OUT';
                            $badgeCls = 'badge-active';
                        } elseif ($statusRaw === 'partial' || $paidVal > 0) {
                            $statusLabel = 'PARTIAL';
                            $badgeCls = 'badge-exchanged';
                        } else {
                            $statusLabel = 'PENDING';
                            $badgeCls = 'badge-cancelled';
                        }
                        $entries = is_array($deal['entries'] ?? null) ? $deal['entries'] : [];
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="text-left font-bold" style="color: #17365D;">{{ $deal['sale_number'] ?? '—' }}</td>
                        <td class="text-center">{{ $deal['sale_date_formatted'] ?? ($deal['sale_date'] ?? '—') }}</td>
                        <td class="text-left font-bold">{{ $deal['broker_name'] ?? '—' }}</td>
                        <td class="text-left">{{ $deal['customer_name'] ?? '—' }}</td>
                        <td class="text-center">{{ !empty($deal['unit_name']) ? ('Unit: ' . $deal['unit_name']) : '—' }}</td>
                        <td class="text-right font-bold">₹{{ number_format($saleVal, 2) }}</td>
                        <td class="text-right font-bold" style="color: #047857;">₹{{ number_format($commVal, 2) }}</td>
                        <td class="text-right font-bold" style="color: #1E40AF;">₹{{ number_format($paidVal, 2) }}</td>
                        <td class="text-right font-bold" style="color: {{ $balVal > 0 ? '#B91C1C' : '#047857' }};">₹{{ number_format($balVal, 2) }}</td>
                        <td class="text-center"><span class="badge {{ $badgeCls }}">{{ $statusLabel }}</span></td>
                    </tr>

                    @if(!empty($entries))
                        <tr class="sub-banner">
                            <td></td>
                            <td colspan="10">
                                Detailed Transaction Log — Sale #{{ $deal['sale_number'] ?? '' }} ({{ $deal['broker_name'] ?? '' }})
                                [Accrued: ₹{{ number_format($commVal, 2) }} | Disbursed: ₹{{ number_format($paidVal, 2) }} | Balance: ₹{{ number_format($balVal, 2) }}]
                            </td>
                        </tr>
                        <tr class="sub-head">
                            <td></td>
                            <td>DATE</td>
                            <td>EVENT TYPE</td>
                            <td>REF / VOUCHER NO.</td>
                            <td colspan="2">PARTICULARS / EVENT DETAILS</td>
                            <td>SOURCE / BANK</td>
                            <td>CLAIM (₹)</td>
                            <td>PAID (₹)</td>
                            <td>RUNNING BAL (₹)</td>
                            <td>MODE</td>
                        </tr>
                        @foreach($entries as $eItem)
                            @php
                                $claimAmt = (float) ($eItem['net_approved'] ?? 0);
                                $payAmt = (float) ($eItem['paid_amount'] ?? 0);
                                $runBal = (float) ($eItem['running_balance'] ?? 0);
                                $isClaim = strtoupper((string) ($eItem['type'] ?? '')) === 'CLAIM';
                            @endphp
                            <tr class="sub-row">
                                <td></td>
                                <td class="text-center">{{ $eItem['date_formatted'] ?? ($eItem['date'] ?? '—') }}</td>
                                <td class="text-center font-bold">{{ $isClaim ? 'Commission Allocated' : 'Payment Released' }}</td>
                                <td class="text-center">{{ $eItem['ref_no'] ?? '—' }}</td>
                                <td colspan="2" class="text-left">{{ $eItem['particulars_clean'] ?? ($eItem['particulars'] ?? '—') }}</td>
                                <td class="text-center">{{ $eItem['company_bank_account_name'] ?? '—' }}</td>
                                <td class="text-right font-bold" style="color: #047857;">{{ $claimAmt > 0 ? '₹' . number_format($claimAmt, 2) : '—' }}</td>
                                <td class="text-right font-bold" style="color: #1E40AF;">{{ $payAmt > 0 ? '₹' . number_format($payAmt, 2) : '—' }}</td>
                                <td class="text-right font-bold" style="color: #B91C1C;">₹{{ number_format(abs($runBal), 2) }}</td>
                                <td class="text-center">{{ $eItem['payment_mode'] ?? ($isClaim ? 'Commission Credit' : 'Payment') }}</td>
                            </tr>
                        @endforeach
                    @endif
                @endforeach

                <tr class="totals-row">
                    <td colspan="6" class="text-center">TOTAL SUMMARY ({{ count($dealRows) }} {{ count($dealRows) === 1 ? 'DEAL' : 'DEALS' }})</td>
                    <td class="text-right">₹{{ number_format((float) ($tot['saleValue'] ?? 0), 2) }}</td>
                    <td class="text-right">₹{{ number_format((float) ($tot['commission'] ?? 0), 2) }}</td>
                    <td class="text-right">₹{{ number_format((float) ($tot['paid'] ?? 0), 2) }}</td>
                    <td class="text-right">₹{{ number_format((float) ($tot['balance'] ?? 0), 2) }}</td>
                    <td class="text-center">—</td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
