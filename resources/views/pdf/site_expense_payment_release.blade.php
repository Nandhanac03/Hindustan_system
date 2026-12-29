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
        font-size: 5.8pt;
        padding: 4.5px 2.5px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.2pt;
        padding: 4px 2.5px;
    }
    table.erp-pdf-table tbody tr.sub-row td {
        background-color: #FFFBEB;
        font-size: 5.8pt;
        color: #334155;
        padding: 3px 3px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.8pt;
        padding: 5px 3px;
        border-color: #047857;
        white-space: nowrap;
    }
    .amt-cell {
        white-space: nowrap;
    }
</style>
@endpush

@section('content')
    @php
        $rows = $entries ?? collect([]);
        $entryCount = is_countable($rows) ? count($rows) : 0;
        $fmtAmt = fn (float $v): string => abs($v - round($v)) < 0.005
            ? number_format(round($v), 0)
            : number_format($v, 2);
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="25%">
                <div class="kpi-lbl">Total Approved Expenses</div>
                <div class="kpi-val" style="color: #17365D;">&#8377;{{ $fmtAmt((float) ($totalApproved ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Total Disbursed (Paid)</div>
                <div class="kpi-val" style="color: #047857;">&#8377;{{ $fmtAmt((float) ($totalPaid ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Pending Disbursement Bal.</div>
                <div class="kpi-val" style="color: #B91C1C;">&#8377;{{ $fmtAmt((float) ($totalBalance ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Ready For Payment</div>
                <div class="kpi-val" style="color: #8A7522;">{{ $readyCount ?? 0 }} Expenses</div>
            </td>
        </tr>
    </table>

    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="3%">SL</th>
                <th width="8%">DATE</th>
                <th width="10%">VOUCHER NO.</th>
                <th width="13%">PROJECT / SITE</th>
                <th width="13%">EXPENSE CATEGORY</th>
                <th width="16%">PAYEE / VENDOR</th>
                <th width="9.5%">NET APPROVED (&#8377;)</th>
                <th width="9.5%">PAID AMOUNT (&#8377;)</th>
                <th width="9.5%">BALANCE DUE (&#8377;)</th>
                <th width="8.5%">STATUS</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $exp)
                @php
                    $net = (float) ($exp['net_amount'] ?? 0);
                    $paid = (float) ($exp['paid_amount'] ?? 0);
                    $bal = (float) ($exp['balance_amount'] ?? 0);
                    $statusStr = (string) ($exp['status'] ?? 'Pending Release');
                    $statusLower = strtolower($statusStr);
                    $badgeClass = 'badge-default';
                    if (str_contains($statusLower, 'cleared')) {
                        $badgeClass = 'badge-active';
                    } elseif (str_contains($statusLower, 'partial')) {
                        $badgeClass = 'badge-exchanged';
                    } elseif (str_contains($statusLower, 'pending')) {
                        $badgeClass = 'badge-cancelled';
                    }
                    $payments = $exp['payments'] ?? [];
                @endphp
                <tr>
                    <td class="text-center font-bold">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $exp['voucher_date'] ?: '—' }}</td>
                    <td class="text-left font-bold" style="color: #17365D;">{{ $exp['voucher_number'] ?? '—' }}</td>
                    <td class="text-left font-bold">{{ $exp['project_name'] ?? '—' }}</td>
                    <td class="text-left">{{ $exp['expense_category_name'] ?? '—' }}</td>
                    <td class="text-left font-bold">{{ $exp['payee_display_name'] ?? '—' }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #1E40AF;">&#8377;{{ $fmtAmt($net) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #047857;">&#8377;{{ $fmtAmt($paid) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: {{ $bal > 0.001 ? '#B91C1C' : '#64748B' }};">&#8377;{{ $fmtAmt($bal) }}</td>
                    <td class="text-center">
                        <span class="badge {{ $badgeClass }}">{{ strtoupper($statusStr) }}</span>
                    </td>
                </tr>

                @foreach($payments as $pay)
                    <tr class="sub-row">
                        <td class="text-center" style="color: #8A7522; font-weight: bold;">↳</td>
                        <td class="text-center">{{ $pay['payment_date'] ?? '—' }}</td>
                        <td class="text-left font-bold" style="color: #8A7522;">{{ $pay['installment_no'] ?? 'Part' }}</td>
                        <td colspan="2" class="text-left">{{ $pay['bank_loan_account'] ?? '—' }}</td>
                        <td colspan="2" class="text-left">{{ $pay['payment_mode_ref'] ?? '—' }}{{ !empty($pay['remarks']) && $pay['remarks'] !== '—' ? ' • ' . $pay['remarks'] : '' }}</td>
                        <td class="text-right amt-cell font-bold" style="color: #047857;">&#8377;{{ $fmtAmt((float) ($pay['paid_amount'] ?? 0)) }}</td>
                        <td colspan="2" class="text-center" style="color: #64748B;">Disbursed</td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="10" class="empty-state">No approved site expenses found matching the selected filters.</td>
                </tr>
            @endforelse

            @if($entryCount > 0)
                <tr class="totals-row">
                    <td colspan="6" class="text-right">
                        TOTAL SUMMARY ({{ $entryCount }} {{ $entryCount === 1 ? 'RECORD' : 'RECORDS' }})
                    </td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($totalApproved ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($totalPaid ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($totalBalance ?? 0)) }}</td>
                    <td class="text-center">—</td>
                </tr>
            @endif
        </tbody>
    </table>
@endsection
