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
        font-size: 5.9pt;
        padding: 4.5px 2.5px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.4pt;
        padding: 4px 2.5px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.9pt;
        padding: 5px 2.5px;
        border-color: #047857;
    }
    .sub-note {
        font-size: 5.6pt;
        color: #64748B;
        margin-top: 1px;
    }
</style>
@endpush

@section('content')
    <table class="kpi-strip">
        <tr>
            <td width="25%">
                <div class="kpi-lbl">Uncleared Amount</div>
                <div class="kpi-val" style="color: #17365D;">{{ $kpis['pending_count'] }} (&#8377;{{ number_format($kpis['pending_amount'], 2) }})</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">In Clearing</div>
                <div class="kpi-val" style="color: #B45309;">{{ $kpis['in_progress_count'] }} (&#8377;{{ number_format($kpis['in_progress_amount'], 2) }})</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Total Realized</div>
                <div class="kpi-val" style="color: #047857;">{{ $kpis['realized_count'] }} (&#8377;{{ number_format($kpis['realized_amount'], 2) }})</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Bounced Cheques</div>
                <div class="kpi-val" style="color: #B91C1C;">{{ $kpis['bounced_count'] }} (&#8377;{{ number_format($kpis['bounced_amount'], 2) }})</div>
            </td>
        </tr>
    </table>

    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="3.5%">SL</th>
                <th width="10.5%">RECEIPT / CHQ NO.</th>
                <th width="7.5%">RECEIPT DATE</th>
                <th width="7.5%">CHEQUE DATE</th>
                <th width="13%">CUSTOMER &amp; UNIT</th>
                <th width="15.5%">COMPANY BANK ACCOUNT</th>
                <th width="9.5%">CUSTOMER BANK</th>
                <th width="9%">MODE</th>
                <th width="8%">REF / CHQ NO.</th>
                <th width="8.5%">AMOUNT (&#8377;)</th>
                <th width="7.5%">STATUS</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $row)
                @php
                    $statusLower = strtolower((string) ($row['status_display_name'] ?? $row['realization_status'] ?? 'pending'));
                    $badgeClass = 'badge-default';
                    if (str_contains($statusLower, 'realized') || str_contains($statusLower, 'cleared')) {
                        $badgeClass = 'badge-active';
                    } elseif (str_contains($statusLower, 'bounced') || str_contains($statusLower, 'cancel')) {
                        $badgeClass = 'badge-cancelled';
                    } elseif (str_contains($statusLower, 'deposit') || str_contains($statusLower, 'clearing') || str_contains($statusLower, 'hand') || str_contains($statusLower, 'pdc') || str_contains($statusLower, 'pending')) {
                        $badgeClass = 'badge-exchanged';
                    }

                    $unitStr = trim((string) ($row['unit_number'] ?? ''));
                    $unitDisplay = ($unitStr !== '' && $unitStr !== '—')
                        ? (stripos($unitStr, 'unit') === 0 ? $unitStr : 'Unit ' . $unitStr)
                        : '';

                    $compBankName = trim((string) ($row['company_bank_account_name'] ?? ''));
                    $compBankAcc = trim((string) ($row['company_bank_account_number'] ?? ''));
                    $compBankDisplay = ($compBankName !== '' && $compBankName !== '—')
                        ? ($compBankName . ($compBankAcc !== '' ? ' (A/C: ' . $compBankAcc . ')' : ''))
                        : '—Not Assigned—';

                    $custBank = $row['customer_bank'] ?: ($row['drawee_bank'] ?: '—');
                    $refDisplay = !empty($row['bank_reference_no']) ? $row['bank_reference_no'] : ($row['ref'] ?: '—');
                @endphp
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $index + 1 }}</td>
                    <td class="text-center">
                        <div class="font-bold" style="color: #17365D;">{{ $row['cheque_no'] ?: ($row['ref'] ?: '—') }}</div>
                        @if(!empty($row['receipt_no']))
                            <div class="sub-note">{{ $row['receipt_no'] }}</div>
                        @endif
                    </td>
                    <td class="text-center">{{ $row['date_formatted'] ?? '—' }}</td>
                    <td class="text-center">{{ $row['cheque_date_formatted'] ?? '—' }}</td>
                    <td class="text-left">
                        <div class="font-bold">{{ $row['customer_name'] ?? 'General Payer' }}</div>
                        @if($unitDisplay !== '')
                            <div class="sub-note">{{ $unitDisplay }}</div>
                        @endif
                    </td>
                    <td class="text-left">{{ $compBankDisplay }}</td>
                    <td class="text-center">{{ $custBank }}</td>
                    <td class="text-center">{{ $row['payment_mode'] ?? 'Cheque' }}</td>
                    <td class="text-center">{{ $refDisplay }}</td>
                    <td class="text-right font-bold" style="color: #047857;">&#8377;{{ number_format((float) ($row['amount'] ?? 0), 2) }}</td>
                    <td class="text-center">
                        <span class="badge {{ $badgeClass }}">{{ $row['status_display_name'] ?? strtoupper((string) ($row['realization_status'] ?? 'PENDING')) }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center" style="padding: 16px; color: #64748B;">
                        No instruments found matching the selected filters.
                    </td>
                </tr>
            @endforelse

            <tr class="totals-row">
                <td colspan="9" class="text-center">TOTAL SUMMARY ({{ count($rows) }} {{ count($rows) === 1 ? 'Instrument' : 'Instruments' }})</td>
                <td class="text-right">&#8377;{{ number_format($totalAmount, 2) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>
@endsection
