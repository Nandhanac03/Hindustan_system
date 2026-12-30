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
        padding: 5px 5px;
        text-align: center;
        vertical-align: middle;
    }
    .kpi-lbl {
        font-size: 5.7pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 8.2pt;
        font-weight: bold;
        margin-top: 2px;
    }
    .kpi-sub {
        font-size: 5.4pt;
        color: #64748B;
        margin-top: 1.5px;
    }
    .sec-title {
        font-size: 7.4pt;
        font-weight: bold;
        color: #17365D;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin: 8px 0 4px 0;
        padding-bottom: 2px;
        border-bottom: 1pt solid #A38C29;
    }
    table.erp-pdf-table {
        margin-bottom: 8px;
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
        $curr = $currency ?? '₹';
        $kpi = $summaryKPIs ?? [];
        $list = $rows ?? [];
        $fmtAmt = fn ($v): string => number_format((float) ($v ?? 0), 2);
    @endphp

    <table class="meta-strip">
        <tr>
            <td width="22%">
                <span class="meta-lbl">Project Scope:</span>
                <span class="meta-val">{{ $projectLabel ?? 'All Projects' }}</span>
            </td>
            <td width="23%">
                <span class="meta-lbl">Vendor / Payee:</span>
                <span class="meta-val">{{ $vendorLabel ?? 'All Vendors & Contractors' }}</span>
            </td>
            <td width="19%">
                <span class="meta-lbl">Ageing Filter:</span>
                <span class="meta-val">{{ $bucketLabel ?? 'All Ageing Buckets' }}</span>
            </td>
            <td width="16%">
                <span class="meta-lbl">Financial Year:</span>
                <span class="meta-val">{{ $fyLabel ?? 'All Financial Years' }}</span>
            </td>
            <td width="20%">
                <span class="meta-lbl">As On Date:</span>
                <span class="meta-val">{{ $asOnDate ?? now('Asia/Kolkata')->format('d/m/Y') }}</span>
            </td>
        </tr>
    </table>

    <table class="kpi-strip">
        <tr>
            <td width="13%">
                <div class="kpi-lbl">Total Vendors</div>
                <div class="kpi-val" style="color: #1D4ED8;">{{ (int) ($kpi['total_vendors'] ?? count($list)) }}</div>
                <div class="kpi-sub">Active Accounts</div>
            </td>
            <td width="19%">
                <div class="kpi-lbl">Total Outstanding</div>
                <div class="kpi-val" style="color: #8A7522;">{{ $curr }}{{ $fmtAmt($kpi['total_outstanding'] ?? 0) }}</div>
                <div class="kpi-sub">Total Payables Due</div>
            </td>
            <td width="17%">
                <div class="kpi-lbl">0 - 30 Days</div>
                <div class="kpi-val" style="color: #047857;">{{ $curr }}{{ $fmtAmt($kpi['b0_30'] ?? 0) }}</div>
                <div class="kpi-sub">{{ $kpi['b0_30_pct'] ?? '0.0' }}% of Total</div>
            </td>
            <td width="17%">
                <div class="kpi-lbl">31 - 60 Days</div>
                <div class="kpi-val" style="color: #B45309;">{{ $curr }}{{ $fmtAmt($kpi['b31_60'] ?? 0) }}</div>
                <div class="kpi-sub">{{ $kpi['b31_60_pct'] ?? '0.0' }}% of Total</div>
            </td>
            <td width="17%">
                <div class="kpi-lbl">61 - 90 Days</div>
                <div class="kpi-val" style="color: #C2410C;">{{ $curr }}{{ $fmtAmt($kpi['b61_90'] ?? 0) }}</div>
                <div class="kpi-sub">{{ $kpi['b61_90_pct'] ?? '0.0' }}% of Total</div>
            </td>
            <td width="17%">
                <div class="kpi-lbl">90+ Days</div>
                <div class="kpi-val" style="color: #BE123C;">{{ $curr }}{{ $fmtAmt($kpi['b90_plus'] ?? 0) }}</div>
                <div class="kpi-sub">{{ $kpi['b90_plus_pct'] ?? '0.0' }}% Overdue Risk</div>
            </td>
        </tr>
    </table>

    <div class="sec-title">
        Vendor &amp; Contractor Aging Details ({{ count($list) }} {{ count($list) === 1 ? 'Account' : 'Accounts' }})
        @if(!empty($searchQuery))
            &nbsp;|&nbsp; Search: "{{ $searchQuery }}"
        @endif
    </div>
    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="4%">#</th>
                <th width="19%" class="text-left">VENDOR / CONTRACTOR NAME</th>
                <th width="8%">TYPE</th>
                <th width="9%">COMPANY ID</th>
                <th width="11%">TOTAL OUTSTANDING ({{ $curr }})</th>
                <th width="10%">0 - 30 DAYS ({{ $curr }})</th>
                <th width="10%">31 - 60 DAYS ({{ $curr }})</th>
                <th width="10%">61 - 90 DAYS ({{ $curr }})</th>
                <th width="10%">90+ DAYS ({{ $curr }})</th>
                <th width="9%">LAST PAY DATE &amp; REF</th>
            </tr>
        </thead>
        <tbody>
            @forelse($list as $idx => $r)
                @php
                    $type = (string) ($r['type'] ?? 'Vendor');
                    $badgeCls = $type === 'Contractor' ? 'badge-exchanged' : ($type === 'Supplier' ? 'badge-active' : 'badge-default');
                    $b90 = (float) ($r['bucket_90_plus'] ?? 0);
                @endphp
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="text-left">
                        <div class="font-bold" style="color: #0F172A;">{{ $r['name'] ?? '—' }}</div>
                        @if(!empty($r['project']))
                            <div style="font-size: 5.4pt; color: #64748B;">{{ $r['project'] }}</div>
                        @endif
                    </td>
                    <td class="text-center"><span class="badge {{ $badgeCls }}">{{ strtoupper($type) }}</span></td>
                    <td class="text-center font-bold" style="color: #334155;">{{ $r['company_id'] ?? '—' }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #0F172A;">{{ $fmtAmt($r['total_outstanding'] ?? 0) }}</td>
                    <td class="text-right amt-cell" style="color: #047857;">{{ $fmtAmt($r['bucket_0_30'] ?? 0) }}</td>
                    <td class="text-right amt-cell" style="color: #B45309;">{{ $fmtAmt($r['bucket_31_60'] ?? 0) }}</td>
                    <td class="text-right amt-cell" style="color: #C2410C;">{{ $fmtAmt($r['bucket_61_90'] ?? 0) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: {{ $b90 > 0 ? '#BE123C' : '#64748B' }};">{{ $fmtAmt($b90) }}</td>
                    <td class="text-center">
                        <div>{{ $r['last_payment_date'] ?: '—' }}</div>
                        @if(!empty($r['last_payment_ref']) && $r['last_payment_ref'] !== '—')
                            <div style="font-size: 5.4pt; color: #475569;">{{ $r['last_payment_ref'] }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="empty-state">No vendor accounts match the selected filter criteria.</td>
                </tr>
            @endforelse

            @if(!empty($list))
                <tr class="totals-row">
                    <td colspan="4" class="text-right">GRAND TOTAL ({{ count($list) }} VENDORS &amp; CONTRACTORS)</td>
                    <td class="text-right amt-cell">{{ $curr }}{{ $fmtAmt($kpi['total_outstanding'] ?? 0) }}</td>
                    <td class="text-right amt-cell">{{ $curr }}{{ $fmtAmt($kpi['b0_30'] ?? 0) }}</td>
                    <td class="text-right amt-cell">{{ $curr }}{{ $fmtAmt($kpi['b31_60'] ?? 0) }}</td>
                    <td class="text-right amt-cell">{{ $curr }}{{ $fmtAmt($kpi['b61_90'] ?? 0) }}</td>
                    <td class="text-right amt-cell">{{ $curr }}{{ $fmtAmt($kpi['b90_plus'] ?? 0) }}</td>
                    <td></td>
                </tr>
            @endif
        </tbody>
    </table>
@endsection
