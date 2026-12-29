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
        font-size: 5.7pt;
        padding: 4.5px 2.5px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.1pt;
        padding: 4px 2.5px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.7pt;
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
        $entries = $rows ?? collect([]);
        $entryCount = is_countable($entries) ? count($entries) : 0;
        $fmtAmt = fn (float $v): string => abs($v - round($v)) < 0.005
            ? number_format(round($v), 0)
            : number_format($v, 2);
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="25%">
                <div class="kpi-lbl">Total Site Expenses</div>
                <div class="kpi-val" style="color: #17365D;">&#8377;{{ $fmtAmt((float) ($totalAmount ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Approved / Posted</div>
                <div class="kpi-val" style="color: #047857;">&#8377;{{ $fmtAmt((float) ($approvedAmount ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Pending Approval</div>
                <div class="kpi-val" style="color: #B45309;">&#8377;{{ $fmtAmt((float) ($pendingAmount ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Rejected / Unposted</div>
                <div class="kpi-val" style="color: #B91C1C;">&#8377;{{ $fmtAmt((float) ($unpostedAmount ?? 0)) }}</div>
            </td>
        </tr>
    </table>

    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="3%">SL</th>
                <th width="7%">DATE</th>
                <th width="9%">VOUCHER NO.</th>
                <th width="11%">PROJECT / SITE</th>
                <th width="11%">CATEGORY</th>
                <th width="11%">PAYEE / VENDOR</th>
                <th width="16%">PARTICULARS</th>
                <th width="10.5%">PAYMENT SOURCE</th>
                <th width="7%">MODE</th>
                <th width="6.5%">STATUS</th>
                <th width="8%">AMOUNT (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $index => $exp)
                @php
                    $statusStr = (string) ($exp->status ?? 'Pending');
                    $statusLower = strtolower($statusStr);
                    $badgeClass = 'badge-default';
                    $statusDisplay = $statusStr;
                    if ($statusLower === 'approved' || $statusLower === 'posted') {
                        $badgeClass = 'badge-active';
                    } elseif ($statusLower === 'pending') {
                        $badgeClass = 'badge-exchanged';
                        $statusDisplay = 'Pending';
                    } elseif ($statusLower === 'rejected') {
                        $badgeClass = 'badge-cancelled';
                    }
                    $amt = (float) ($exp->net_amount ?? 0);
                    $dateStr = $exp->voucher_date ? \Carbon\Carbon::parse($exp->voucher_date)->format('d-M-Y') : '—';
                    $particulars = (string) ($exp->narration ?: ($exp->description ?: '—'));
                @endphp
                <tr>
                    <td class="text-center font-bold">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $dateStr }}</td>
                    <td class="text-left font-bold" style="color: #17365D;">{{ $exp->voucher_number ?? '—' }}</td>
                    <td class="text-left font-bold">{{ $exp->project?->name ?? '—' }}</td>
                    <td class="text-left">{{ $exp->expense_category_name ?? '—' }}</td>
                    <td class="text-left font-bold">{{ $exp->payee_display_name ?? '—' }}</td>
                    <td class="text-left">{{ $particulars }}</td>
                    <td class="text-left">{{ $exp->payment_source_display_name ?? '—' }}</td>
                    <td class="text-center">{{ $exp->payment_mode ?? 'Bank Transfer' }}</td>
                    <td class="text-center">
                        <span class="badge {{ $badgeClass }}">{{ strtoupper($statusDisplay) }}</span>
                    </td>
                    <td class="text-right amt-cell font-bold" style="color: #0F172A;">
                        &#8377;{{ $fmtAmt($amt) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="empty-state">No site expense records found matching the selected filters.</td>
                </tr>
            @endforelse

            @if($entryCount > 0)
                <tr class="totals-row">
                    <td colspan="10" class="text-right">
                        TOTAL SUMMARY ({{ $entryCount }} {{ $entryCount === 1 ? 'ENTRY' : 'ENTRIES' }})
                    </td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($totalAmount ?? 0)) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
@endsection
