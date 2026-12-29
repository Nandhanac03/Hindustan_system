@extends('pdf.layouts.common')

@push('styles')
<style>
    table.meta-strip {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 5px;
    }
    table.meta-strip td {
        border: 0.6pt solid #CBD5E1;
        background-color: #FFFFFF;
        padding: 3.5px 7px;
        font-size: 6.7pt;
        color: #334155;
    }
    .meta-lbl {
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
        font-size: 6pt;
    }
    .meta-val {
        font-weight: bold;
        color: #0F172A;
    }
    table.kpi-strip {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 6px;
    }
    table.kpi-strip td {
        border: 0.6pt solid #CBD5E1;
        background-color: #F8FAFC;
        padding: 4px 6px;
        text-align: center;
    }
    .kpi-lbl {
        font-size: 5.8pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 8.5pt;
        font-weight: bold;
        margin-top: 1.5px;
    }
    .sec-title {
        font-size: 7.3pt;
        font-weight: bold;
        color: #17365D;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin: 5px 0 3px 0;
        padding-bottom: 2px;
        border-bottom: 1pt solid #A38C29;
    }
    table.erp-pdf-table {
        margin-bottom: 6px;
    }
    table.erp-pdf-table thead th {
        font-size: 5.9pt;
        padding: 4.5px 3.5px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.4pt;
        padding: 3.4px 3.5px;
    }
    table.erp-pdf-table tbody tr.paid-row {
        background-color: #F0FDF4;
    }
    table.erp-pdf-table tbody tr.urgent-row {
        background-color: #FEF2F2;
    }
    table.erp-pdf-table tbody tr.partial-row {
        background-color: #FFFBEB;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.9pt;
        padding: 5.5px 4px;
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
        $rows = $schedules ?? collect([]);
        $rowCount = is_countable($rows) ? count($rows) : 0;
        $prepays = $prepayments ?? collect([]);
        $fmtAmt = fn (float $v): string => number_format($v, 2);
        $today = \Carbon\Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();
        $scheduleTypeLabel = strtoupper(str_replace('_', ' ', (string) ($loan->schedule_type ?? 'reducing_balance')));
        $startDateLabel = $loan->start_date ? \Carbon\Carbon::parse($loan->start_date)->format('d M Y') : '—';
    @endphp

    <table class="meta-strip">
        <tr>
            <td width="25%">
                <span class="meta-lbl">Loan Account No:</span>
                <span class="meta-val">{{ $loan->loan_account_no ?? '—' }}</span>
            </td>
            <td width="25%">
                <span class="meta-lbl">Lender Bank:</span>
                <span class="meta-val">{{ $loan->lender_name ?? '—' }}</span>
            </td>
            <td width="25%">
                <span class="meta-lbl">Project:</span>
                <span class="meta-val">{{ $loan->project?->name ?? 'All Projects' }}</span>
            </td>
            <td width="25%">
                <span class="meta-lbl">Start Date / Status:</span>
                <span class="meta-val">{{ $startDateLabel }} ({{ strtoupper((string) ($loan->status ?? 'Active')) }})</span>
            </td>
        </tr>
    </table>

    <table class="kpi-strip">
        <tr>
            <td width="25%">
                <div class="kpi-lbl">Principal Amount</div>
                <div class="kpi-val" style="color: #8A7522;">&#8377;{{ $fmtAmt((float) ($loan->principal_amount ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Outstanding Balance</div>
                <div class="kpi-val" style="color: #B91C1C;">&#8377;{{ $fmtAmt((float) ($loan->outstanding_balance ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Interest Rate (P.A.)</div>
                <div class="kpi-val" style="color: #047857;">{{ number_format((float) ($loan->interest_rate ?? 0), 2) }}%</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Tenure / Schedule Type</div>
                <div class="kpi-val" style="color: #17365D;">{{ (int) ($loan->tenure_months ?? 0) }} Mo ({{ $scheduleTypeLabel }})</div>
            </td>
        </tr>
    </table>

    <div class="sec-title">Repayment Installment Ledger ({{ $rowCount }} {{ $rowCount === 1 ? 'Installment' : 'Installments' }})</div>
    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="6%">INST NO</th>
                <th width="10%">DUE DATE</th>
                <th width="14%">PRINCIPAL COMPONENT (&#8377;)</th>
                <th width="14%">INTEREST COMPONENT (&#8377;)</th>
                <th width="14%">EMI AMOUNT (&#8377;)</th>
                <th width="12%">AMOUNT PAID (&#8377;)</th>
                <th width="12%">BALANCE DUE (&#8377;)</th>
                <th width="10%">PAID DATE</th>
                <th width="8%">STATUS</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $inst)
                @php
                    $amtPaid = (float) ($inst->amount_paid ?? 0);
                    $emiAmount = (float) ($inst->emi_amount ?? 0);
                    $balance = max(0.0, $emiAmount - $amtPaid);
                    $isPaid = ($inst->status ?? '') === 'Paid';
                    $isPartial = !$isPaid && $amtPaid > 0;
                    $dueDt = $inst->due_date ? \Carbon\Carbon::parse($inst->due_date) : null;
                    $isOverdue = $dueDt && !$isPaid && $dueDt->lt($today);
                    $isDueThisMonth = $dueDt && !$isPaid && $dueDt->between($monthStart, $monthEnd);
                    $isUrgent = ($isOverdue || $isDueThisMonth) && ($loan->status ?? '') === 'Active';

                    $rowClass = $isPaid
                        ? 'paid-row'
                        : ($isUrgent ? 'urgent-row' : ($isPartial ? 'partial-row' : ($idx % 2 === 1 ? 'alt-row' : '')));

                    if ($isPaid) {
                        $badgeClass = 'badge-active';
                        $statusLabel = 'PAID';
                    } elseif ($isOverdue) {
                        $badgeClass = 'badge-cancelled';
                        $statusLabel = 'OVERDUE';
                    } elseif ($isDueThisMonth) {
                        $badgeClass = 'badge-cancelled';
                        $statusLabel = 'DUE NOW';
                    } elseif ($isPartial) {
                        $badgeClass = 'badge-exchanged';
                        $statusLabel = 'PARTIAL';
                    } else {
                        $badgeClass = 'badge-default';
                        $statusLabel = 'DUE';
                    }
                @endphp
                <tr class="{{ $rowClass }}">
                    <td class="text-center font-bold">{{ $inst->installment_no }}</td>
                    <td class="text-center {{ $isUrgent ? 'font-bold' : '' }}" style="{{ $isUrgent ? 'color: #B91C1C;' : '' }}">
                        {{ $dueDt ? $dueDt->format('d M Y') : '—' }}
                    </td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($inst->principal_component ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($inst->interest_component ?? 0)) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: {{ $isUrgent ? '#B91C1C' : '#0F172A' }};">&#8377;{{ $fmtAmt($emiAmount) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: {{ $amtPaid > 0 ? '#047857' : '#64748B' }};">&#8377;{{ $fmtAmt($amtPaid) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: {{ $balance > 0 ? '#B91C1C' : '#64748B' }};">&#8377;{{ $fmtAmt($balance) }}</td>
                    <td class="text-center">{{ $inst->paid_date ? \Carbon\Carbon::parse($inst->paid_date)->format('d M Y') : '—' }}</td>
                    <td class="text-center">
                        <span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty-state">No repayment schedule entries found for this loan.</td>
                </tr>
            @endforelse

            @if($rowCount > 0)
                <tr class="totals-row">
                    <td colspan="2" class="text-right">TOTAL SUMMARY ({{ $rowCount }})</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($totalPrincipal ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($totalInterest ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($totalEmi ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($totalPaid ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($totalBalance ?? 0)) }}</td>
                    <td colspan="2" class="text-center">—</td>
                </tr>
            @endif
        </tbody>
    </table>

    @if(count($prepays) > 0)
        <div class="sec-title">Prepayment &amp; Rescheduling History</div>
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="16%">DATE</th>
                    <th width="22%">PREPAYMENT AMOUNT (&#8377;)</th>
                    <th width="22%">PREVIOUS OUTSTANDING (&#8377;)</th>
                    <th width="22%">NEW OUTSTANDING (&#8377;)</th>
                    <th width="18%">RESCHEDULE MODE</th>
                </tr>
            </thead>
            <tbody>
                @foreach($prepays as $pIdx => $log)
                    <tr class="{{ $pIdx % 2 === 1 ? 'alt-row' : '' }}">
                        <td class="text-center">{{ $log->prepayment_date ? \Carbon\Carbon::parse($log->prepayment_date)->format('d M Y') : '—' }}</td>
                        <td class="text-right amt-cell font-bold" style="color: #047857;">&#8377;{{ $fmtAmt((float) ($log->prepayment_amount ?? 0)) }}</td>
                        <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($log->previous_outstanding ?? 0)) }}</td>
                        <td class="text-right amt-cell font-bold" style="color: #B91C1C;">&#8377;{{ $fmtAmt((float) ($log->new_outstanding ?? 0)) }}</td>
                        <td class="text-center font-bold">{{ ($log->reschedule_option ?? '') === 'reduce_emi' ? 'REDUCE EMI' : 'REDUCE TENURE' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
