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
    table.erp-pdf-table tbody tr.totals-row td {
        font-size: 6.6pt;
        padding: 5px 2.5px;
    }
</style>
@endpush

@section('content')
    @php
        $rows = $bills ?? [];
        $tot = $totals ?? [];
        $totalGross = (float) ($tot['gross'] ?? 0);
        $totalDeductions = (float) ($tot['deductions'] ?? 0);
        $totalAfterCorr = (float) ($tot['afterCorrection'] ?? 0);
        $totalAdditional = (float) ($tot['additional'] ?? 0);
        $totalNet = (float) ($tot['net'] ?? 0);
        $overdueCount = (int) ($tot['overdueCount'] ?? 0);
    @endphp

    @if(empty($rows))
        <div class="empty-state">
            No RA bill verification records found for the selected filter criteria.
        </div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="2.5%">SL NO</th>
                    <th width="4.8%">RA BILL NO</th>
                    <th width="9.5%">CONTRACTOR NAME</th>
                    <th width="7.2%">SITE PROJECT</th>
                    <th width="5.8%">SUBMIT DATE</th>
                    <th width="6.8%">RA BILL AMOUNT (₹)</th>
                    <th width="6.8%">CORRECTION / DEDUCT. (₹)</th>
                    <th width="6.8%">AFTER CORRECTION (₹)</th>
                    <th width="6.5%">ADDITIONAL AMOUNT (₹)</th>
                    <th width="7.0%">NET RA PAYABLE (₹)</th>
                    <th width="5.8%">DUE DATE</th>
                    <th width="5.8%">VERIFIED DATE</th>
                    <th width="7.5%">VERIFYING ENGINEER</th>
                    <th width="6.8%">BANK</th>
                    <th width="5.7%">SIGN-OFF STATUS</th>
                    <th width="4.7%">OVERDUE (DAYS)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $idx => $bill)
                    @php
                        $gross = (float) ($bill['gross_amount'] ?? 0);
                        $deduct = (float) ($bill['correction_amount'] ?? 0);
                        $afterCorr = (float) ($bill['after_correction'] ?? max(0, $gross - $deduct));
                        $addl = (float) ($bill['additional_amount'] ?? 0);
                        $net = (float) ($bill['net_approved_amount'] ?? 0);
                        $od = (int) ($bill['overdue_days'] ?? 0);
                        $statusLabel = strtoupper((string) ($bill['status_label'] ?? 'SUBMITTED'));
                        $isVerified = $statusLabel === 'VERIFIED';
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="text-center font-bold" style="color: #17365D;">{{ $bill['ra_bill_number'] ?? '—' }}</td>
                        <td class="text-left font-bold">{{ $bill['contractor_name'] ?? '—' }}</td>
                        <td class="text-left">{{ $bill['project_name'] ?? '—' }}</td>
                        <td class="text-center">{{ $bill['submit_date'] ?? '—' }}</td>
                        <td class="text-center font-bold">₹{{ number_format($gross, 2) }}</td>
                        <td class="text-center font-bold" style="color: {{ $deduct > 0 ? '#B91C1C' : '#334155' }};">
                            {{ $deduct > 0 ? ('-₹' . number_format($deduct, 2)) : '₹0.00' }}
                        </td>
                        <td class="text-center font-bold">₹{{ number_format($afterCorr, 2) }}</td>
                        <td class="text-center" style="color: {{ $addl > 0 ? '#92400E' : '#475569' }}; font-weight: {{ $addl > 0 ? 'bold' : 'normal' }};">
                            {{ $addl > 0 ? ('+₹' . number_format($addl, 2)) : '₹0.00' }}
                        </td>
                        <td class="text-center font-bold" style="background-color: #EFF6FF; color: #1E3A8A;">₹{{ number_format($net, 2) }}</td>
                        <td class="text-center">{{ $bill['due_date'] ?? '—' }}</td>
                        <td class="text-center">{{ $bill['verified_date'] ?? '—' }}</td>
                        <td class="text-center">{{ $bill['engineer_name'] ?? '—' }}</td>
                        <td class="text-center">{{ $bill['bank_name'] ?? '—' }}</td>
                        <td class="text-center">
                            <span class="badge {{ $isVerified ? 'badge-active' : 'badge-exchanged' }}">
                                {{ $statusLabel }}
                            </span>
                        </td>
                        <td class="text-center font-bold" style="background-color: {{ $od > 0 ? '#FEE2E2' : 'transparent' }}; color: {{ $od > 0 ? '#B91C1C' : '#047857' }};">
                            {{ $od }}
                        </td>
                    </tr>
                @endforeach

                <tr class="totals-row">
                    <td colspan="5" class="text-center">TOTAL SUMMARY</td>
                    <td class="text-center">₹{{ number_format($totalGross, 2) }}</td>
                    <td class="text-center" style="color: #FEE2E2;">
                        {{ $totalDeductions > 0 ? ('-₹' . number_format($totalDeductions, 2)) : '₹0.00' }}
                    </td>
                    <td class="text-center">₹{{ number_format($totalAfterCorr, 2) }}</td>
                    <td class="text-center">₹{{ number_format($totalAdditional, 2) }}</td>
                    <td class="text-center">₹{{ number_format($totalNet, 2) }}</td>
                    <td colspan="5"></td>
                    <td class="text-center">{{ $overdueCount }} Overdue</td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
