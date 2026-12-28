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
        padding: 5px 8px;
        text-align: center;
    }
    .kpi-lbl {
        font-size: 6.3pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 9.2pt;
        font-weight: bold;
        margin-top: 2px;
    }
    table.erp-pdf-table thead th {
        font-size: 6.1pt;
        padding: 4.5px 3px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.7pt;
        padding: 4px 3px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 7.1pt;
        padding: 5.5px 3px;
        border-color: #047857;
    }
    .sub-note {
        font-size: 5.8pt;
        color: #B45309;
        margin-top: 1px;
    }
</style>
@endpush

@section('content')
    @php
        $records = $customers ?? collect();
        $totalUnits = 0;
        $sumSaleValue = 0.0;
        $sumPaidValue = 0.0;
        $sumPendingValue = 0.0;
        $sumBalanceValue = 0.0;

        foreach ($records as $cust) {
            $u = (int) ($cust->sales_count ?? 0);
            $sale = (float) ($cust->total_purchase ?? 0);
            $paid = (float) ($cust->total_paid ?? 0);
            $pend = (float) ($cust->total_pending ?? 0);
            $bal = max(0.0, $sale - $paid);

            $totalUnits += $u;
            $sumSaleValue += $sale;
            $sumPaidValue += $paid;
            $sumPendingValue += $pend;
            $sumBalanceValue += $bal;
        }
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="25%">
                <div class="kpi-lbl">Total Customers &amp; Units</div>
                <div class="kpi-val" style="color: #17365D;">{{ count($records) }} Customers ({{ $totalUnits }} Units)</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Total Sale Value</div>
                <div class="kpi-val" style="color: #8A7522;">₹{{ number_format($sumSaleValue, 2) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Total Paid (Realized)</div>
                <div class="kpi-val" style="color: #047857;">₹{{ number_format($sumPaidValue, 2) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Outstanding Balance</div>
                <div class="kpi-val" style="color: #B91C1C;">₹{{ number_format($sumBalanceValue, 2) }}</div>
            </td>
        </tr>
    </table>

    @if(count($records) === 0)
        <div class="empty-state">
            No customer records found matching the selected filter criteria.
        </div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="4%">SL NO</th>
                    <th width="14%">CUSTOMER NAME</th>
                    <th width="15%">ADDRESS</th>
                    <th width="15%">EMAIL ADDRESS</th>
                    <th width="9%">PHONE NO.</th>
                    <th width="8%">UNITS PURCHASED</th>
                    <th width="10%">TOTAL SALE VALUE (₹)</th>
                    <th width="10%">TOTAL PAID (₹)</th>
                    <th width="10%">OUTSTANDING BALANCE (₹)</th>
                    <th width="5%">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @foreach($records as $idx => $cust)
                    @php
                        $uCount = (int) ($cust->sales_count ?? 0);
                        $saleVal = (float) ($cust->total_purchase ?? 0);
                        $paidVal = (float) ($cust->total_paid ?? 0);
                        $pendVal = (float) ($cust->total_pending ?? 0);
                        $balVal = max(0.0, $saleVal - $paidVal);
                        $isActive = (bool) ($cust->is_active ?? false);
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="text-left font-bold" style="color: #0F172A;">{{ $cust->name ?? '—' }}</td>
                        <td class="text-left">{{ $cust->address ?: 'No address' }}</td>
                        <td class="text-left">{{ $cust->email ?: '—' }}</td>
                        <td class="text-center">{{ $cust->phone ?: '—' }}</td>
                        <td class="text-center font-bold">{{ $uCount }} Units</td>
                        <td class="text-right font-bold">₹{{ number_format($saleVal, 2) }}</td>
                        <td class="text-right font-bold" style="color: #047857;">
                            ₹{{ number_format($paidVal, 2) }}
                            @if($pendVal > 0)
                                <div class="sub-note">Pending: ₹{{ number_format($pendVal, 2) }}</div>
                            @endif
                        </td>
                        <td class="text-right font-bold" style="color: {{ $balVal > 0 ? '#B91C1C' : '#64748B' }};">
                            ₹{{ number_format($balVal, 2) }}
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $isActive ? 'badge-active' : 'badge-default' }}">{{ $isActive ? 'Active' : 'Inactive' }}</span>
                        </td>
                    </tr>
                @endforeach
                <tr class="totals-row">
                    <td colspan="5" class="text-center">TOTAL SUMMARY ({{ count($records) }} Customers)</td>
                    <td class="text-center">{{ $totalUnits }} Units</td>
                    <td class="text-right">₹{{ number_format($sumSaleValue, 2) }}</td>
                    <td class="text-right">₹{{ number_format($sumPaidValue, 2) }}</td>
                    <td class="text-right">₹{{ number_format($sumBalanceValue, 2) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
