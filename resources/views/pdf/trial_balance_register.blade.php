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
        padding: 5px 6px;
        text-align: center;
    }
    .kpi-lbl {
        font-size: 6pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 8.6pt;
        font-weight: bold;
        margin-top: 2px;
    }
    table.erp-pdf-table thead th {
        font-size: 6pt;
        padding: 5px 3.5px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.4pt;
        padding: 4px 3.5px;
    }
    table.erp-pdf-table tbody tr.group-row td {
        background-color: #FEF9E7;
        font-weight: bold;
        color: #0F172A;
        border-top: 1pt solid #D9C46B;
        border-bottom: 0.8pt solid #D9C46B;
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
        $groups = is_array($groupsData ?? null) ? $groupsData : [];
        $fmtAmt = fn (float $v): string => abs($v - round($v)) < 0.005
            ? number_format(round($v), 0)
            : number_format($v, 2);
        $isDetailed = ($viewMode ?? 'detailed') === 'detailed';
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="20%">
                <div class="kpi-lbl">Financial Period</div>
                <div class="kpi-val" style="color: #17365D; font-size: 7.6pt;">{{ $financialYearLabel ?? '—' }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Total Opening</div>
                <div class="kpi-val" style="color: #0F172A;">&#8377;{{ $fmtAmt((float) ($grandTotalOpening ?? 0)) }} {{ $grandTotalOpeningSide ?? '' }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Total Period Debit</div>
                <div class="kpi-val" style="color: #1D4ED8;">&#8377;{{ $fmtAmt((float) ($grandTotalDebit ?? 0)) }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Total Period Credit</div>
                <div class="kpi-val" style="color: #B45309;">&#8377;{{ $fmtAmt((float) ($grandTotalCredit ?? 0)) }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Audit Status</div>
                @if(!empty($isBalanced))
                    <div class="kpi-val" style="color: #047857;">AUDITED &amp; BALANCED</div>
                @else
                    <div class="kpi-val" style="color: #B91C1C;">VARIANCE: &#8377;{{ $fmtAmt((float) ($diff ?? 0)) }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="11%">ACCOUNT CODE</th>
                <th width="33%">ACCOUNT NAME / GROUP</th>
                <th width="14%">OPENING BALANCE (&#8377;)</th>
                <th width="14%">PERIOD DEBIT (&#8377;)</th>
                <th width="14%">PERIOD CREDIT (&#8377;)</th>
                <th width="14%">CLOSING BALANCE (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($groups as $grp)
                @php
                    $grpAccounts = $grp['accounts'] ?? [];
                @endphp
                <tr class="group-row">
                    <td class="text-center font-bold" style="color: #8A7522;">{{ $grp['code'] ?? '—' }}</td>
                    <td class="text-left font-bold">{{ strtoupper((string) ($grp['name'] ?? '')) }}</td>
                    <td class="text-right amt-cell">
                        &#8377;{{ $fmtAmt((float) ($grp['opening_balance'] ?? 0)) }}
                        <span style="color: {{ ($grp['opening_side'] ?? 'Dr') === 'Dr' ? '#1D4ED8' : '#B91C1C' }};">{{ $grp['opening_side'] ?? 'Dr' }}</span>
                    </td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($grp['period_debit'] ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($grp['period_credit'] ?? 0)) }}</td>
                    <td class="text-right amt-cell" style="color: {{ ($grp['closing_side'] ?? 'Dr') === 'Dr' ? '#1D4ED8' : '#B91C1C' }};">
                        &#8377;{{ $fmtAmt((float) ($grp['closing_balance'] ?? 0)) }} {{ $grp['closing_side'] ?? 'Dr' }}
                    </td>
                </tr>

                @if($isDetailed && !empty($grpAccounts))
                    @foreach($grpAccounts as $idx => $acc)
                        @php
                            $openAmt = abs((float) ($acc['opening_balance'] ?? 0));
                            $drAmt = (float) ($acc['period_debit'] ?? 0);
                            $crAmt = (float) ($acc['period_credit'] ?? 0);
                            $closeAmt = (float) ($acc['closing_balance'] ?? 0);
                        @endphp
                        <tr class="{{ $idx % 2 === 1 ? 'alt-row' : '' }}">
                            <td class="text-center" style="color: #475569;">{{ $acc['code'] ?? '' }}</td>
                            <td class="text-left" style="padding-left: 12px; color: #1E293B;">{{ $acc['name'] ?? '' }}</td>
                            <td class="text-right amt-cell">
                                @if($openAmt > 0)
                                    &#8377;{{ $fmtAmt($openAmt) }}
                                    <span style="color: {{ ($acc['opening_side'] ?? 'Dr') === 'Dr' ? '#1D4ED8' : '#B91C1C' }}; font-weight: bold;">{{ $acc['opening_side'] ?? 'Dr' }}</span>
                                @else
                                    &#8377;0
                                @endif
                            </td>
                            <td class="text-right amt-cell" style="color: {{ $drAmt > 0 ? '#3730A3' : '#94A3B8' }};">
                                {{ $drAmt > 0 ? '₹' . $fmtAmt($drAmt) : '₹0' }}
                            </td>
                            <td class="text-right amt-cell" style="color: {{ $crAmt > 0 ? '#B45309' : '#94A3B8' }};">
                                {{ $crAmt > 0 ? '₹' . $fmtAmt($crAmt) : '₹0' }}
                            </td>
                            <td class="text-right amt-cell font-bold" style="color: {{ $closeAmt > 0 ? (($acc['closing_side'] ?? 'Dr') === 'Dr' ? '#1D4ED8' : '#B91C1C') : '#94A3B8' }};">
                                @if($closeAmt > 0)
                                    &#8377;{{ $fmtAmt($closeAmt) }} {{ $acc['closing_side'] ?? 'Dr' }}
                                @else
                                    &#8377;0
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @endif
            @empty
                <tr>
                    <td colspan="6" class="empty-state">No Trial Balance records found matching the selected filters.</td>
                </tr>
            @endforelse

            @if(!empty($groups))
                <tr class="totals-row">
                    <td colspan="2" class="text-right">GRAND TOTAL</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($grandTotalOpening ?? 0)) }} {{ $grandTotalOpeningSide ?? '' }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($grandTotalDebit ?? 0)) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt((float) ($grandTotalCredit ?? 0)) }}</td>
                    <td class="text-right amt-cell">—</td>
                </tr>
            @endif
        </tbody>
    </table>
@endsection
