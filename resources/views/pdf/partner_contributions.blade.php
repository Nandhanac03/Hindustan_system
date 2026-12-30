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
        font-size: 5.7pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 8.4pt;
        font-weight: bold;
        margin-top: 2px;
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
        font-size: 5.9pt;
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
        $list = $contributions ?? [];
        $fmtAmt = fn ($v): string => number_format((float) ($v ?? 0), 2);
    @endphp

    <table class="meta-strip">
        <tr>
            <td width="22%">
                <span class="meta-lbl">Project Scope:</span>
                <span class="meta-val">{{ $projectLabel ?? 'All Projects' }}</span>
            </td>
            <td width="20%">
                <span class="meta-lbl">Partner:</span>
                <span class="meta-val">{{ $partnerLabel ?? 'All Partners' }}</span>
            </td>
            <td width="18%">
                <span class="meta-lbl">Financial Year:</span>
                <span class="meta-val">{{ $fyLabel ?? 'All Financial Years' }}</span>
            </td>
            <td width="20%">
                <span class="meta-lbl">Date Period:</span>
                <span class="meta-val">{{ $periodLabel ?? 'All Dates' }}</span>
            </td>
            <td width="20%">
                <span class="meta-lbl">Generated On:</span>
                <span class="meta-val">{{ now('Asia/Kolkata')->format('d M Y, h:i A') }}</span>
            </td>
        </tr>
    </table>

    <table class="kpi-strip">
        <tr>
            <td width="20%">
                <div class="kpi-lbl">Total Entries</div>
                <div class="kpi-val" style="color: #1D4ED8;">{{ count($list) }}</div>
            </td>
            <td width="32%">
                <div class="kpi-lbl">Total Capital Contributed</div>
                <div class="kpi-val" style="color: #047857;">&#8377;{{ $fmtAmt($totalAmount ?? 0) }}</div>
            </td>
            <td width="22%">
                <div class="kpi-lbl">Contributing Partners</div>
                <div class="kpi-val" style="color: #8A7522;">{{ (int) ($uniquePartners ?? 0) }}</div>
            </td>
            <td width="26%">
                <div class="kpi-lbl">Latest Contribution</div>
                <div class="kpi-val" style="color: #0F172A;">{{ $latestDate ?? '—' }}</div>
            </td>
        </tr>
    </table>

    <div class="sec-title">
        Partner Contributions Register ({{ count($list) }} {{ count($list) === 1 ? 'Entry' : 'Entries' }})
        @if(!empty($searchQuery))
            &nbsp;|&nbsp; Search: "{{ $searchQuery }}"
        @endif
    </div>
    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="3.5%" class="text-center">#</th>
                <th width="8.5%" class="text-center">DATE</th>
                <th width="10.5%" class="text-center">PARTNER</th>
                <th width="12.5%" class="text-center">PROJECT</th>
                <th width="11%" class="text-center">AMOUNT (&#8377;)</th>
                <th width="16.5%" class="text-center">BANK ACCOUNT</th>
                <th width="13%" class="text-center">MODE</th>
                <th width="9%" class="text-center">REFERENCE NO.</th>
                <th width="9%" class="text-center">REMARKS</th>
                <th width="6.5%" class="text-center">STATUS</th>
            </tr>
        </thead>
        <tbody>
            @forelse($list as $idx => $item)
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="text-center font-bold">{{ $item['formatted_date'] ?? '—' }}</td>
                    <td class="text-center font-bold" style="color: #0F172A;">{{ $item['partner_name'] ?? '—' }}</td>
                    <td class="text-center">{{ $item['project_name'] ?? '—' }}</td>
                    <td class="text-center amt-cell font-bold" style="color: #047857;">&#8377;{{ $fmtAmt($item['amount'] ?? 0) }}</td>
                    <td class="text-center">{{ $item['bank_name_formatted'] ?? '—' }}</td>
                    <td class="text-center">{{ $item['payment_mode'] ?? '—' }}</td>
                    <td class="text-center font-bold" style="color: #17365D;">{{ $item['reference_no'] ?? '—' }}</td>
                    <td class="text-center">{{ $item['remarks'] ?? '—' }}</td>
                    <td class="text-center"><span class="badge badge-active">{{ strtoupper((string) ($item['status'] ?? 'Posted')) }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="empty-state">No partner contributions match the selected filter criteria.</td>
                </tr>
            @endforelse

            @if(!empty($list))
                <tr class="totals-row">
                    <td colspan="4" class="text-center">TOTAL PARTNER CONTRIBUTIONS ({{ count($list) }} ENTRIES)</td>
                    <td class="text-center amt-cell">&#8377;{{ $fmtAmt($totalAmount ?? 0) }}</td>
                    <td colspan="5"></td>
                </tr>
            @endif
        </tbody>
    </table>
@endsection
