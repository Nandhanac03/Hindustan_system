@extends('pdf.layouts.common')

@push('styles')
<style>
    table.erp-pdf-table thead th {
        font-size: 5.5pt;
        padding: 4.5px 2px;
        line-height: 1.2;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.0pt;
        padding: 4px 2px;
    }
    table.erp-pdf-table tbody tr.sub-row td {
        background-color: #FAFAF8;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        font-size: 6.1pt;
        padding: 5px 2px;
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
        $totalGross = (float) ($tot['totalGross'] ?? 0);
        $totalCorrection = (float) ($tot['totalCorrection'] ?? 0);
        $totalNet = (float) ($tot['totalNet'] ?? 0);
        $totalPaid = (float) ($tot['totalPaid'] ?? 0);
        $totalBal = (float) ($tot['totalBal'] ?? 0);
        $overdueCount = (int) ($tot['overdueCount'] ?? 0);
        $fmtAmt = fn(float $v): string => abs($v - round($v)) < 0.005
            ? number_format(round($v), 0)
            : number_format($v, 2);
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
                        <td class="text-center font-bold amt-cell">{{ $isSub ? '' : ('₹' . $fmtAmt($gross)) }}</td>
                        <td class="text-center">{{ $isSub ? '' : ($row['verified_date'] ?? '—') }}</td>
                        <td class="text-center font-bold amt-cell" style="color: #B91C1C;">{{ $isSub ? '' : ($corr > 0 ? ('-₹' . $fmtAmt($corr)) : '₹0') }}</td>
                        <td class="text-center font-bold amt-cell" style="color: #1E40AF;">{{ $isSub ? '' : ('₹' . $fmtAmt($afterCorr)) }}</td>
                        <td class="text-center">{{ $isSub ? '' : ($row['due_date'] ?? '—') }}</td>
                        <td class="text-center">{{ $row['cheque_date'] ?? '—' }}</td>
                        <td class="text-center font-bold">{{ $row['cheque_no'] ?? '—' }}</td>
                        <td class="text-center font-bold amt-cell" style="color: #047857;">&#8377;{{ $fmtAmt($paid) }}</td>
                        <td class="text-center font-bold amt-cell" style="color: {{ $bal > 0.001 ? '#B91C1C' : '#047857' }};">&#8377;{{ $fmtAmt($bal) }}</td>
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
                    <td class="text-center">&#8377;{{ $fmtAmt($totalGross) }}</td>
                    <td></td>
                    <td class="text-center" style="color: #FEE2E2;">
                        {{ $totalCorrection > 0 ? ('-₹' . $fmtAmt($totalCorrection)) : '₹0' }}
                    </td>
                    <td class="text-center">&#8377;{{ $fmtAmt($totalNet) }}</td>
                    <td colspan="3"></td>
                    <td class="text-center">&#8377;{{ $fmtAmt($totalPaid) }}</td>
                    <td class="text-center">&#8377;{{ $fmtAmt($totalBal) }}</td>
                    <td></td>
                    <td class="text-center" style="font-size: 5.5pt;">{{ $overdueCount }} OD</td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
