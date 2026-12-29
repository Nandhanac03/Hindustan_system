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
        font-size: 6.2pt;
        padding: 5px 3.5px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.5pt;
        padding: 4.5px 3.5px;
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
        $entries = is_array($rows ?? null) ? $rows : collect($rows ?? [])->toArray();
        $entryCount = count($entries);
        $fmtAmt = fn (float $v): string => abs($v - round($v)) < 0.005
            ? number_format(round($v), 0)
            : number_format($v, 2);
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="33.33%">
                <div class="kpi-lbl">Total Contra Vouchers</div>
                <div class="kpi-val" style="color: #17365D;">{{ $entryCount }} {{ $entryCount === 1 ? 'Transfer' : 'Transfers' }}</div>
            </td>
            <td width="33.33%">
                <div class="kpi-lbl">Total Transfer Volume</div>
                <div class="kpi-val" style="color: #047857;">&#8377;{{ $fmtAmt((float) ($totalAmount ?? 0)) }}</div>
            </td>
            <td width="33.34%">
                <div class="kpi-lbl">Report Scope</div>
                <div class="kpi-val" style="color: #8A7522;">{{ $projectName ?? 'All Projects' }}</div>
            </td>
        </tr>
    </table>

    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="4%">SL</th>
                <th width="13%">VOUCHER NO.</th>
                <th width="9%">DATE</th>
                <th width="19%">FROM ACCOUNT (SOURCE)</th>
                <th width="19%">TO ACCOUNT (DESTINATION)</th>
                <th width="12%">MODE / REF NO.</th>
                <th width="14%">REMARKS / NARRATION</th>
                <th width="10%">AMOUNT (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $index => $row)
                @php
                    $amt = (float) ($row['amount'] ?? 0);
                @endphp
                <tr class="{{ $index % 2 === 1 ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $index + 1 }}</td>
                    <td class="text-left font-bold" style="color: #17365D;">{{ $row['voucher_number'] ?? '—' }}</td>
                    <td class="text-center">{{ $row['date'] ?? '—' }}</td>
                    <td class="text-left font-bold" style="color: #1E3A8A;">{{ $row['from_account'] ?? '—' }}</td>
                    <td class="text-left font-bold" style="color: #065F46;">{{ $row['to_account'] ?? '—' }}</td>
                    <td class="text-center">{{ ($row['reference_no'] ?? '') !== '' ? $row['reference_no'] : '—' }}</td>
                    <td class="text-left">{{ ($row['narration'] ?? '') !== '' ? $row['narration'] : '—' }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #0F172A;">
                        &#8377;{{ $fmtAmt($amt) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty-state">No contra voucher records found matching the selected filters.</td>
                </tr>
            @endforelse

            @if($entryCount > 0)
                <tr class="totals-row">
                    <td colspan="7" class="text-right">
                        TOTAL CONTRA TRANSFERS ({{ $entryCount }} {{ $entryCount === 1 ? 'VOUCHER' : 'VOUCHERS' }})
                    </td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($totalAmount ?? 0)) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
@endsection
