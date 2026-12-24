@extends('pdf.layouts.common')

@push('styles')
<style>
    table.erp-pdf-table thead th {
        font-size: 5.9pt;
        padding: 4.5px 2.5px;
        line-height: 1.25;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table thead th.old-unit-th {
        background-color: #8F7A23;
    }
    table.erp-pdf-table thead th.new-unit-th {
        background-color: #7D6B1D;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.4pt;
        padding: 4px 2.5px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.8pt;
        padding: 5.5px 2.5px;
        border-color: #047857;
    }
</style>
@endpush

@section('content')
    @php
        $records = $rows ?? collect();
        $totalEquity = 0.0;
        $totalContract = 0.0;
    @endphp

    @if(count($records) === 0)
        <div class="empty-state">
            No unit exchanges found for the selected filter criteria.
        </div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="4.0%">SL NO</th>
                    <th width="9.5%">EXCHANGE NO.</th>
                    <th width="7.0%">DATE</th>
                    <th width="11.0%">PROJECT</th>
                    <th width="13.0%" class="old-unit-th">OLD UNIT DETAILS</th>
                    <th width="10.5%" class="old-unit-th">OLD CUSTOMER</th>
                    <th width="13.0%" class="new-unit-th">NEW UNIT DETAILS</th>
                    <th width="10.5%" class="new-unit-th">NEW CUSTOMER</th>
                    <th width="8.0%">EQUITY APPLIED (PAID) (₹)</th>
                    <th width="8.0%">CONTRACT VALUE (₹)</th>
                    <th width="5.5%">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @foreach($records as $index => $row)
                    @php
                        $equityVal = (float) ($row->equity_paid ?? $row->transferred_equity ?? 0);
                        $contractVal = (float) ($row->new_unit_value ?? $row->total_amount ?? 0);
                        $totalEquity += $equityVal;
                        $totalContract += $contractVal;
                        $exDateStr = $row->exchange_date ? \Carbon\Carbon::parse($row->exchange_date)->format('d M Y') : '—';
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $index + 1 }}</td>
                        <td class="text-center font-bold" style="color: #8A7522;">{{ $row->exchange_no ?? '—' }}</td>
                        <td class="text-center" style="color: #475569;">{{ $exDateStr }}</td>
                        <td class="text-left font-bold" style="color: #0F172A;">{{ $row->project?->name ?? '—' }}</td>
                        <td class="text-left" style="background-color: #FEFCE8;">{{ $row->old_unit_details ?? '—' }}</td>
                        <td class="text-left font-bold" style="background-color: #FEFCE8; color: #0F172A;">{{ $row->old_customer_name ?? '—' }}</td>
                        <td class="text-left" style="background-color: #ECFDF5;">{{ $row->new_unit_details ?? '—' }}</td>
                        <td class="text-left font-bold" style="background-color: #ECFDF5; color: #0F172A;">{{ $row->new_customer_name ?? '—' }}</td>
                        <td class="text-right font-bold" style="color: #047857;">₹{{ number_format($equityVal, 2) }}</td>
                        <td class="text-right font-bold" style="color: #0F172A;">₹{{ number_format($contractVal, 2) }}</td>
                        <td class="text-center">
                            <span class="badge badge-exchanged">Exchanged</span>
                        </td>
                    </tr>
                @endforeach

                <tr class="totals-row">
                    <td colspan="8" class="text-center">TOTAL EXCHANGE EQUITY ({{ count($records) }} RECORDS)</td>
                    <td class="text-right">₹{{ number_format($totalEquity, 2) }}</td>
                    <td class="text-right">₹{{ number_format($totalContract, 2) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
