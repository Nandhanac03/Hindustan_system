@extends('pdf.layouts.common')

@push('styles')
<style>
    table.erp-pdf-table thead th {
        font-size: 5.7pt;
        padding: 4.5px 2.5px;
        line-height: 1.2;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.2pt;
        padding: 4px 2.5px;
    }
    table.erp-pdf-table tbody tr.sub-row td {
        background-color: #FAFAF8;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        font-size: 6.6pt;
        padding: 5px 2.5px;
    }
</style>
@endpush

@section('content')
    @php
        $entries = $rows ?? [];
        $tot = $totals ?? [];
        $totalGross = (float) ($tot['totalGross'] ?? 0);
        $totalCorrection = (float) ($tot['totalCorrection'] ?? 0);
        $totalNet = (float) ($tot['totalNet'] ?? 0);
        $totalPaid = (float) ($tot['totalPaid'] ?? 0);
        $totalBal = (float) ($tot['totalBal'] ?? 0);
        $overdueCount = (int) ($tot['overdueCount'] ?? 0);
    @endphp

    @if(empty($entries))
        <div class="empty-state">
            No contractor payment release records available for the selected filter criteria.
        </div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="2.8%">SL NO</th>
                    <th width="5.0%">RA BILL NO.</th>
                    <th width="10.2%">CONTRACTOR</th>
                    <th width="6.2%">RA BILL SUBMIT DATE</th>
                    <th width="7.2%">RA BILL AMOUNT (₹)</th>
                    <th width="6.2%">RA BILL VERIFIED DATE</th>
                    <th width="7.0%">CORRECTION OF BILL (₹)</th>
                    <th width="7.4%">RA BILL AFTER CORRECTION (₹)</th>
                    <th width="6.2%">RA BILL DUE DATE</th>
                    <th width="6.2%">CHEQUE DATE</th>
                    <th width="6.4%">CHEQUE NO.</th>
                    <th width="7.2%">PAID AMOUNT (₹)</th>
                    <th width="7.2%">BALANCE DUE (₹)</th>
                    <th width="9.2%">STATUS</th>
                    <th width="5.6%">OVERDUE (DAYS)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($entries as $row)
                    @php
                        $isSub = !empty($row['_isSubRow']);
                        $gross = (float) ($row['gross'] ?? 0);
                        $corr = (float) ($row['correction'] ?? 0);
                        $afterCorr = (float) ($row['after_corr'] ?? 0);
                        $paid = (float) ($row['paid'] ?? 0);
                        $bal = (float) ($row['balance'] ?? 0);
                        $status = (string) ($row['status'] ?? '—');
                        $statusLower = strtolower($status);
                        $od = $isSub ? null : (int) ($row['overdue'] ?? 0);

                        if (str_contains($statusLower, 'clear')) {
                            $badgeCls = 'badge-active';
                        } elseif (str_contains($statusLower, 'partial')) {
                            $badgeCls = 'badge-exchanged';
                        } else {
                            $badgeCls = 'badge-default';
                        }
                    @endphp
                    <tr class="{{ $isSub ? 'sub-row' : ($loop->even ? 'alt-row' : '') }}">
                        <td class="text-center font-bold">{{ $isSub ? '' : ($row['sl'] ?? '') }}</td>
                        <td class="text-center font-bold" style="color: #17365D;">{{ $isSub ? '' : ($row['bill_no'] ?? '—') }}</td>
                        <td class="text-left font-bold">{{ $isSub ? '' : ($row['contractor'] ?? '—') }}</td>
                        <td class="text-center">{{ $isSub ? '' : ($row['submit_date'] ?? '—') }}</td>
                        <td class="text-center font-bold">{{ $isSub ? '' : ('₹' . number_format($gross, 2)) }}</td>
                        <td class="text-center">{{ $isSub ? '' : ($row['verified_date'] ?? '—') }}</td>
                        <td class="text-center font-bold" style="color: #B91C1C;">{{ $isSub ? '' : ($corr > 0 ? ('-₹' . number_format($corr, 2)) : '₹0.00') }}</td>
                        <td class="text-center font-bold" style="color: #1E40AF;">{{ $isSub ? '' : ('₹' . number_format($afterCorr, 2)) }}</td>
                        <td class="text-center">{{ $isSub ? '' : ($row['due_date'] ?? '—') }}</td>
                        <td class="text-center">{{ $row['cheque_date'] ?? '—' }}</td>
                        <td class="text-center font-bold">{{ $row['cheque_no'] ?? '—' }}</td>
                        <td class="text-center font-bold" style="color: #047857;">₹{{ number_format($paid, 2) }}</td>
                        <td class="text-center font-bold" style="color: {{ $bal > 0.001 ? '#B91C1C' : '#047857' }};">₹{{ number_format($bal, 2) }}</td>
                        <td class="text-center">
                            @if($status !== '' && $status !== '—')
                                <span class="badge {{ $badgeCls }}">{{ strtoupper($status) }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="text-center font-bold" style="{{ $od !== null ? ('background-color: ' . ($od > 0 ? '#FEE2E2' : 'transparent') . '; color: ' . ($od > 0 ? '#B91C1C' : '#047857') . ';') : '' }}">
                            {{ $od !== null ? $od : '' }}
                        </td>
                    </tr>
                @endforeach

                <tr class="totals-row">
                    <td colspan="4" class="text-center">TOTAL SUMMARY</td>
                    <td class="text-center">₹{{ number_format($totalGross, 2) }}</td>
                    <td></td>
                    <td class="text-center" style="color: #FEE2E2;">
                        {{ $totalCorrection > 0 ? ('-₹' . number_format($totalCorrection, 2)) : '₹0.00' }}
                    </td>
                    <td class="text-center">₹{{ number_format($totalNet, 2) }}</td>
                    <td colspan="3"></td>
                    <td class="text-center">₹{{ number_format($totalPaid, 2) }}</td>
                    <td class="text-center">₹{{ number_format($totalBal, 2) }}</td>
                    <td></td>
                    <td class="text-center">{{ $overdueCount }} Overdue</td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
