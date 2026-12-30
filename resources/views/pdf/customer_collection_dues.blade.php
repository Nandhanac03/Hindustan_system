@extends('pdf.layouts.common')

@push('styles')
<style>
    table.meta-strip {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 6px;
    }
    table.meta-strip td {
        border: 0.6pt solid #CBD5E1;
        background-color: #FFFFFF;
        padding: 4px 7px;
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
        margin-bottom: 8px;
    }
    table.kpi-strip td {
        border: 0.6pt solid #CBD5E1;
        background-color: #F8FAFC;
        padding: 5px 6px;
        text-align: center;
    }
    .kpi-lbl {
        font-size: 5.8pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 8.6pt;
        font-weight: bold;
        margin-top: 2px;
    }
    .kpi-sub {
        font-size: 5.6pt;
        color: #64748B;
        margin-top: 1px;
    }
    table.erp-pdf-table thead th {
        font-size: 5.8pt;
        padding: 4.5px 2.5px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.3pt;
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
        $duesRows = $rows ?? [];
        $kpi = $kpis ?? [];
        $fmtAmt = fn (float $v): string => abs($v - round($v)) < 0.005
            ? number_format(round($v), 0)
            : number_format($v, 2);

        $totAgr = (float) ($kpi['total_agreement_value'] ?? 0);
        $totColl = (float) ($kpi['total_collected'] ?? 0);
        $totPend = (float) ($kpi['total_pending_realization'] ?? 0);
        $totOut = (float) ($kpi['total_outstanding'] ?? 0);
        $totOver = (float) ($kpi['total_overdue'] ?? 0);
    @endphp

    <table class="meta-strip">
        <tr>
            <td width="25%">
                <span class="meta-lbl">Customer Scope:</span>
                <span class="meta-val">{{ $customerLabel ?? 'All Customers' }}</span>
            </td>
            <td width="25%">
                <span class="meta-lbl">Financial Year:</span>
                <span class="meta-val">{{ $fyLabel ?? 'All Financial Years' }}</span>
            </td>
            <td width="28%">
                <span class="meta-lbl">Unit / Risk:</span>
                <span class="meta-val">{{ $unitTypeLabel ?? 'All Unit Types' }} · {{ $agingLabel ?? 'All Ageing Buckets' }}</span>
            </td>
            <td width="22%">
                <span class="meta-lbl">Generated On:</span>
                <span class="meta-val">{{ now('Asia/Kolkata')->format('d M Y, h:i A') }}</span>
            </td>
        </tr>
    </table>

    <table class="kpi-strip">
        <tr>
            <td width="20%">
                <div class="kpi-lbl">Agreement Value ({{ (int) ($kpi['total_customers'] ?? count($duesRows)) }} Cust.)</div>
                <div class="kpi-val" style="color: #1E3A8A;">&#8377;{{ $fmtAmt($totAgr) }}</div>
                <div class="kpi-sub">Total Contract Value</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Realized Collected</div>
                <div class="kpi-val" style="color: #047857;">&#8377;{{ $fmtAmt($totColl) }}</div>
                <div class="kpi-sub">{{ $kpi['total_collected_pct'] ?? 0 }}% Cleared</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Pending Realization</div>
                <div class="kpi-val" style="color: #B45309;">&#8377;{{ $fmtAmt($totPend) }}</div>
                <div class="kpi-sub">Uncleared / In-Transit</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Outstanding Dues</div>
                <div class="kpi-val" style="color: #BE123C;">&#8377;{{ $fmtAmt($totOut) }}</div>
                <div class="kpi-sub">{{ $kpi['total_outstanding_pct'] ?? 0 }}% Remaining</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Total Overdue</div>
                <div class="kpi-val" style="color: #6D28D9;">&#8377;{{ $fmtAmt($totOver) }}</div>
                <div class="kpi-sub">{{ $kpi['total_overdue_pct'] ?? 0 }}% Delinquent</div>
            </td>
        </tr>
    </table>

    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="3.5%">#</th>
                <th width="16.5%">CUSTOMER DETAILS</th>
                <th width="20.5%">UNIT DETAILS</th>
                <th width="12.5%">AGREEMENT VALUE (&#8377;)</th>
                <th width="13.5%">COLLECTED AMOUNT (&#8377;)</th>
                <th width="12.0%">OUTSTANDING DUES (&#8377;)</th>
                <th width="11.0%">OVERDUE (&#8377;)</th>
                <th width="10.5%">AGING RISK</th>
            </tr>
        </thead>
        <tbody>
            @forelse($duesRows as $idx => $r)
                @php
                    $agr = (float) ($r['agreement_value'] ?? 0);
                    $coll = (float) ($r['collected_amount'] ?? 0);
                    $pend = (float) ($r['pending_realization'] ?? 0);
                    $out = (float) ($r['outstanding_amount'] ?? 0);
                    $over = (float) ($r['overdue_amount'] ?? 0);
                    $bucket = (string) ($r['aging_bucket'] ?? 'current');
                    $bucketLbl = (string) ($r['aging_bucket_label'] ?? 'Current');

                    if ($bucket === '90+') {
                        $badgeCls = 'badge-cancelled';
                    } elseif ($bucket === '31-60' || $bucket === '61-90') {
                        $badgeCls = 'badge-exchanged';
                    } elseif ($bucket === '0-30') {
                        $badgeCls = 'badge-active';
                    } else {
                        $badgeCls = 'badge-default';
                    }

                    $unitDesc = (string) ($r['unit_details_display'] ?? ($r['unit_display'] ?? '—'));
                @endphp
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="text-left">
                        <div class="font-bold" style="color: #0F172A;">{{ $r['customer_name'] ?? '—' }}</div>
                        @if(!empty($r['customer_phone']) && $r['customer_phone'] !== '—')
                            <div style="font-size: 5.5pt; color: #64748B;">Ph: {{ $r['customer_phone'] }}</div>
                        @endif
                    </td>
                    <td class="text-left">
                        {{ $unitDesc }}
                        @if(!empty($r['is_exchanged']))
                            <span style="font-size: 5.3pt; font-weight: bold; color: #B45309;">[EXCHANGED]</span>
                        @endif
                    </td>
                    <td class="text-right amt-cell font-bold" style="color: #0F172A;">&#8377;{{ $fmtAmt($agr) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #047857;">
                        &#8377;{{ $fmtAmt($coll) }}
                        <div style="font-size: 5.4pt; color: #64748B;">{{ $r['collected_pct'] ?? 0 }}%@if($pend > 0) · Pend: &#8377;{{ $fmtAmt($pend) }}@endif</div>
                    </td>
                    <td class="text-right amt-cell font-bold" style="color: #BE123C;">
                        &#8377;{{ $fmtAmt($out) }}
                        <div style="font-size: 5.4pt; color: #64748B;">{{ $r['outstanding_pct'] ?? 0 }}%</div>
                    </td>
                    <td class="text-right amt-cell font-bold" style="color: {{ $over > 0 ? '#6D28D9' : '#64748B' }};">
                        {!! $over > 0 ? ('&#8377;' . $fmtAmt($over)) : '—' !!}
                        @if(!empty($r['days_overdue']) && (int) $r['days_overdue'] > 0)
                            <div style="font-size: 5.4pt; color: #BE123C;">{{ (int) $r['days_overdue'] }} Days</div>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="badge {{ $badgeCls }}">{{ strtoupper($bucketLbl) }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty-state">No customer collection records found matching the selected criteria.</td>
                </tr>
            @endforelse

            @if(!empty($duesRows))
                <tr class="totals-row">
                    <td colspan="3" class="text-right">
                        TOTAL COLLECTION &amp; DUES SUMMARY ({{ count($duesRows) }} {{ count($duesRows) === 1 ? 'RECORD' : 'RECORDS' }})
                    </td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt($totAgr) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt($totColl) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt($totOut) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt($totOver) }}</td>
                    <td class="text-center">—</td>
                </tr>
            @endif
        </tbody>
    </table>
@endsection
