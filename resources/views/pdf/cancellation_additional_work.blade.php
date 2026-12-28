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
        font-size: 6.4pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 9.5pt;
        font-weight: bold;
        margin-top: 2px;
    }
    table.erp-pdf-table thead th {
        font-size: 6.3pt;
        padding: 5px 3.5px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.9pt;
        padding: 4.5px 3.5px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 7.3pt;
        padding: 5.5px 3.5px;
        border-color: #047857;
    }
</style>
@endpush

@section('content')
    @php
        $records = $rows ?? collect();
        $isAdditional = (($tab ?? 'cancellation') === 'additional');
        $totalAmount = 0.0;
        foreach ($records as $r) {
            $totalAmount += $isAdditional ? (float) ($r['amount'] ?? 0) : (float) ($r['cancellation_fee'] ?? 0);
        }
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="34%">
                <div class="kpi-lbl">{{ $isAdditional ? 'Report Category' : 'Report Category' }}</div>
                <div class="kpi-val" style="color: #17365D;">{{ $isAdditional ? 'Additional Work Orders' : 'Cancellation Charges' }}</div>
            </td>
            <td width="33%">
                <div class="kpi-lbl">{{ $isAdditional ? 'Total Work Orders' : 'Total Cancelled Bookings' }}</div>
                <div class="kpi-val" style="color: #8A7522;">{{ count($records) }} {{ count($records) === 1 ? 'Record' : 'Records' }}</div>
            </td>
            <td width="33%">
                <div class="kpi-lbl">{{ $isAdditional ? 'Total Additional Work Amount' : 'Total Cancellation Charges' }}</div>
                <div class="kpi-val" style="color: {{ $isAdditional ? '#047857' : '#B91C1C' }};">₹{{ number_format($totalAmount, 2) }}</div>
            </td>
        </tr>
    </table>

    @if(count($records) === 0)
        <div class="empty-state">
            No {{ $isAdditional ? 'additional work records' : 'cancellation charges' }} found for the selected filter criteria.
        </div>
    @elseif($isAdditional)
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="4%">SL NO</th>
                    <th width="13%">SALE BOOKING NO.</th>
                    <th width="15%">CUSTOMER NAME</th>
                    <th width="20%">UNIT NO.</th>
                    <th width="23%">WORK DESCRIPTION</th>
                    <th width="10%">AMOUNT (₹)</th>
                    <th width="8%">WORK DATE</th>
                    <th width="7%">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @foreach($records as $index => $row)
                    @php
                        $amt = (float) ($row['amount'] ?? 0);
                        $st = strtolower((string) ($row['status'] ?? 'active'));
                        $bCls = $st === 'active' ? 'badge-active' : ($st === 'cancelled' ? 'badge-cancelled' : 'badge-default');
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $index + 1 }}</td>
                        <td class="text-center font-bold" style="color: #17365D;">{{ $row['sale_number'] ?? 'N/A' }}</td>
                        <td class="text-left font-bold" style="color: #0F172A;">{{ $row['customer_name'] ?? 'N/A' }}</td>
                        <td class="text-left">{{ $row['unit_display'] ?? 'N/A' }}</td>
                        <td class="text-left">{{ $row['description'] ?? 'N/A' }}</td>
                        <td class="text-right font-bold" style="color: #8A7522;">₹{{ number_format($amt, 2) }}</td>
                        <td class="text-center" style="color: #475569;">{{ $row['created_at'] ?? 'N/A' }}</td>
                        <td class="text-center"><span class="badge {{ $bCls }}">{{ strtoupper($st) }}</span></td>
                    </tr>
                @endforeach
                <tr class="totals-row">
                    <td colspan="5" class="text-center">TOTAL WORK ORDERS: {{ count($records) }}</td>
                    <td class="text-right">₹{{ number_format($totalAmount, 2) }}</td>
                    <td colspan="2"></td>
                </tr>
            </tbody>
        </table>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="4%">SL NO</th>
                    <th width="13%">SALE BOOKING NO.</th>
                    <th width="15%">CUSTOMER NAME</th>
                    <th width="21%">UNIT</th>
                    <th width="10%">CANCELLATION DATE</th>
                    <th width="11%">CANCELLATION FEE (₹)</th>
                    <th width="18%">REASON</th>
                    <th width="8%">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @foreach($records as $index => $row)
                    @php
                        $fee = (float) ($row['cancellation_fee'] ?? 0);
                        $st = strtolower((string) ($row['status'] ?? 'cancelled'));
                        $bCls = $st === 'cancelled' ? 'badge-cancelled' : ($st === 'active' ? 'badge-active' : 'badge-default');
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $index + 1 }}</td>
                        <td class="text-center font-bold" style="color: #17365D;">{{ $row['sale_number'] ?? 'N/A' }}</td>
                        <td class="text-left font-bold" style="color: #0F172A;">{{ $row['customer_name'] ?? 'N/A' }}</td>
                        <td class="text-left">{{ $row['unit_display'] ?? 'N/A' }}</td>
                        <td class="text-center" style="color: #475569;">{{ $row['updated_at'] ?? 'N/A' }}</td>
                        <td class="text-right font-bold" style="color: #B91C1C;">₹{{ number_format($fee, 2) }}</td>
                        <td class="text-left">{{ $row['cancellation_reason'] ?? 'Customer Request' }}</td>
                        <td class="text-center"><span class="badge {{ $bCls }}">{{ strtoupper($st) }}</span></td>
                    </tr>
                @endforeach
                <tr class="totals-row">
                    <td colspan="5" class="text-center">TOTAL CANCELLED BOOKINGS: {{ count($records) }}</td>
                    <td class="text-right">₹{{ number_format($totalAmount, 2) }}</td>
                    <td colspan="2"></td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
