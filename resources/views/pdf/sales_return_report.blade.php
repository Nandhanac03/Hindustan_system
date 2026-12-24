@extends('pdf.layouts.common')

@push('styles')
<style>
    table.erp-pdf-table thead th {
        font-size: 6.3pt;
        padding: 5px 3px;
        line-height: 1.25;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.8pt;
        padding: 4.5px 3px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 7pt;
        padding: 6px 3px;
        border-color: #047857;
    }
</style>
@endpush

@section('content')
    @php
        $records = $rows ?? collect();
        $totalContract = 0.0;
        $totalPaid = 0.0;
        $totalFee = 0.0;
        $totalRefund = 0.0;
        $totalPendingPayable = 0.0;
        $totalPendingReceivable = 0.0;
    @endphp

    @if(count($records) === 0)
        <div class="empty-state">
            No cancelled or returned sales found for the selected filter criteria.
        </div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="4.5%">SL NO</th>
                    <th width="11.5%">REF CODE NO.</th>
                    <th width="14.5%">CUSTOMER</th>
                    <th width="16.5%">UNIT DETAILS</th>
                    <th width="10.5%">CONTRACT VALUE (₹)</th>
                    <th width="10.0%">PAID AMOUNT (₹)</th>
                    <th width="9.5%">CANCELLATION FEE (₹)</th>
                    <th width="9.5%">REFUND AMOUNT (₹)</th>
                    <th width="13.5%">PAYABLE / RECEIVABLE</th>
                </tr>
            </thead>
            <tbody>
                @foreach($records as $index => $ret)
                    @php
                        $contractVal = (float) ($ret->total_amount ?? 0);
                        $paidVal = (float) ($ret->total_paid ?? 0);
                        $feeVal = (float) ($ret->cancellation_fee ?? 0);
                        $refPaid = (float) ($ret->refund_paid ?? 0);
                        $refBalance = (float) ($ret->refund_amount ?? 0);
                        $refLiability = $refBalance + $refPaid;

                        $totalContract += $contractVal;
                        $totalPaid += $paidVal;
                        $totalFee += $feeVal;
                        $totalRefund += $refLiability;

                        if ($refLiability > 0) {
                            $totalPendingPayable += max(0, $refBalance);
                        } else {
                            $totalPendingReceivable += max(0, $feeVal - $paidVal);
                        }

                        $unitDetails = '—';
                        if ($ret->saleUnits && $ret->saleUnits->isNotEmpty()) {
                            $unitDetails = $ret->saleUnits->map(fn($su) => $su->unit?->formatted_name)->filter()->implode(', ');
                        }
                        if (empty($unitDetails) || $unitDetails === '—') {
                            $unitDetails = $ret->unit?->formatted_name ?: ($ret->unit?->door_no ?? '—');
                        }
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $index + 1 }}</td>
                        <td class="text-center font-bold" style="color: #991B1B;">{{ $ret->sale_number ?? '—' }}</td>
                        <td class="text-left font-bold" style="color: #0F172A;">{{ $ret->customer?->name ?? '—' }}</td>
                        <td class="text-left">{{ $unitDetails }}</td>
                        <td class="text-right font-bold">₹{{ number_format($contractVal, 2) }}</td>
                        <td class="text-right font-bold" style="color: #047857;">₹{{ number_format($paidVal, 2) }}</td>
                        <td class="text-right font-bold" style="color: #DC2626;">₹{{ number_format($feeVal, 2) }}</td>
                        <td class="text-right font-bold" style="color: #047857;">₹{{ number_format($refLiability, 2) }}</td>
                        <td class="text-left">
                            @if($refLiability > 0)
                                <div class="font-bold" style="color: #EA580C;">Payable (₹{{ number_format($refBalance, 2) }})</div>
                                <div style="font-size: 5.8pt; color: #475569; margin-top: 1px;">
                                    Paid: ₹{{ number_format($refPaid, 2) }} / Total: ₹{{ number_format($refLiability, 2) }}
                                </div>
                            @else
                                <div class="font-bold" style="color: #0F766E;">Receivable (₹{{ number_format(max(0, $feeVal - $paidVal), 2) }})</div>
                            @endif
                        </td>
                    </tr>
                @endforeach

                <tr class="totals-row">
                    <td colspan="4" class="text-center">TOTAL CANCELLATION LEDGER ({{ count($records) }} RECORDS)</td>
                    <td class="text-right">₹{{ number_format($totalContract, 2) }}</td>
                    <td class="text-right">₹{{ number_format($totalPaid, 2) }}</td>
                    <td class="text-right">₹{{ number_format($totalFee, 2) }}</td>
                    <td class="text-right">₹{{ number_format($totalRefund, 2) }}</td>
                    <td class="text-left" style="font-size: 6.2pt;">
                        @if($totalPendingPayable > 0)
                            <div>Payable: ₹{{ number_format($totalPendingPayable, 2) }}</div>
                        @endif
                        @if($totalPendingReceivable > 0)
                            <div>Receivable: ₹{{ number_format($totalPendingReceivable, 2) }}</div>
                        @endif
                        @if($totalPendingPayable <= 0 && $totalPendingReceivable <= 0)
                            —
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
