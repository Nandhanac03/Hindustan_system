@extends('pdf.layouts.common')

@push('styles')
<style>
    .sec-heading {
        color: #17365D;
        font-size: 8.5pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 2px 0 2px 7px;
        border-left: 3px solid #A38C29;
        margin: 8px 0 4px 0;
    }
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
        font-size: 6.3pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 9pt;
        font-weight: bold;
        margin-top: 2px;
    }
    table.cat-grid {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
    }
    table.cat-grid td.cat-box {
        vertical-align: top;
        padding: 0;
    }
    table.erp-pdf-table thead th {
        font-size: 6pt;
        padding: 4.5px 3px;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.4pt;
        padding: 4px 3px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        font-size: 6.9pt;
        padding: 5px 3px;
    }
</style>
@endpush

@section('content')
    @php
        $txns = $transactions ?? [];
        $tot = $totals ?? [];
        $inCats = $inflowCategories ?? [];
        $outCats = $outflowCategories ?? [];
        $netCash = (float) ($tot['net'] ?? 0);
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="25%">
                <div class="kpi-lbl">Total Cash Inflow ({{ (int) ($tot['inflowCount'] ?? 0) }} Credits)</div>
                <div class="kpi-val" style="color: #047857;">₹{{ number_format((float) ($tot['inflow'] ?? 0), 2) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Total Cash Outflow ({{ (int) ($tot['outflowCount'] ?? 0) }} Debits)</div>
                <div class="kpi-val" style="color: #B91C1C;">₹{{ number_format((float) ($tot['outflow'] ?? 0), 2) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Net Cash Flow ({{ $netCash >= 0 ? 'Surplus' : 'Deficit' }})</div>
                <div class="kpi-val" style="color: {{ $netCash >= 0 ? '#17365D' : '#B91C1C' }};">₹{{ number_format($netCash, 2) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Company Bank Balance</div>
                <div class="kpi-val" style="color: #8A7522;">₹{{ number_format((float) ($tot['bankBalance'] ?? 0), 2) }}</div>
            </td>
        </tr>
    </table>

    @if(!empty($inCats) || !empty($outCats))
        <table class="cat-grid">
            <tr>
                <td width="49%" class="cat-box">
                    <div class="sec-heading" style="margin-top: 0;">Inflow Sources Breakdown</div>
                    <table class="erp-pdf-table">
                        <thead>
                            <tr>
                                <th width="68%" class="text-left">Source Category</th>
                                <th width="32%" class="text-right">Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($inCats as $pair)
                                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                                    <td class="text-left font-bold">{{ $pair[0] ?? '—' }}</td>
                                    <td class="text-right font-bold" style="color: #047857;">₹{{ number_format((float) ($pair[1] ?? 0), 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center" style="color: #64748B;">No inflows recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
                <td width="2%"></td>
                <td width="49%" class="cat-box">
                    <div class="sec-heading" style="margin-top: 0;">Outflow Uses Breakdown</div>
                    <table class="erp-pdf-table">
                        <thead>
                            <tr>
                                <th width="68%" class="text-left">Outflow Category</th>
                                <th width="32%" class="text-right">Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($outCats as $pair)
                                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                                    <td class="text-left font-bold">{{ $pair[0] ?? '—' }}</td>
                                    <td class="text-right font-bold" style="color: #B91C1C;">₹{{ number_format((float) ($pair[1] ?? 0), 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center" style="color: #64748B;">No outflows recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>
    @endif

    <div class="sec-heading">Cash Flow Transactions Statement</div>
    @if(empty($txns))
        <div class="empty-state">
            No bank transactions match your selected criteria.
        </div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="3%">SL</th>
                    <th width="6.5%">DATE</th>
                    <th width="8.5%">VOUCHER NO</th>
                    <th width="9%">BANK ACCOUNT</th>
                    <th width="5.5%">A/C NO</th>
                    <th width="12%">COUNTERPARTY / PAYEE</th>
                    <th width="9.5%">CATEGORY</th>
                    <th width="5.5%">TYPE</th>
                    <th width="9.5%">PAYMENT MODE</th>
                    <th width="11.5%">NARRATION</th>
                    <th width="6.5%">INFLOW (₹)</th>
                    <th width="6.5%">OUTFLOW (₹)</th>
                    <th width="6.5%">RUNNING BAL (₹)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($txns as $idx => $t)
                    @php
                        $flow = strtolower((string) ($t['flow_type'] ?? 'outflow'));
                        $isInflow = $flow === 'inflow';
                        $inAmt = (float) ($t['inflow_amount'] ?? 0);
                        $outAmt = (float) ($t['outflow_amount'] ?? 0);
                        $runBal = (float) ($t['running_balance'] ?? 0);
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="text-center">{{ $t['date_formatted'] ?? '—' }}</td>
                        <td class="text-left font-bold" style="color: #17365D;">{{ $t['voucher_no'] ?? '—' }}</td>
                        <td class="text-left">{{ $t['bank_name'] ?? '—' }}</td>
                        <td class="text-center">{{ !empty($t['account_last4']) ? '••' . $t['account_last4'] : '—' }}</td>
                        <td class="text-left font-bold">{{ $t['counterparty'] ?? '—' }}</td>
                        <td class="text-left">{{ $t['category'] ?? '—' }}</td>
                        <td class="text-center font-bold" style="color: {{ $isInflow ? '#047857' : '#B91C1C' }};">{{ $isInflow ? 'INFLOW' : 'OUTFLOW' }}</td>
                        <td class="text-left">{{ $t['payment_mode_label'] ?? ($t['payment_mode'] ?? '—') }}</td>
                        <td class="text-left">{{ $t['narration'] ?? '—' }}</td>
                        <td class="text-right font-bold" style="color: #047857;">{{ $inAmt > 0 ? number_format($inAmt, 2) : '—' }}</td>
                        <td class="text-right font-bold" style="color: #B91C1C;">{{ $outAmt > 0 ? number_format($outAmt, 2) : '—' }}</td>
                        <td class="text-right font-bold" style="color: {{ $runBal >= 0 ? '#0F172A' : '#B91C1C' }};">{{ number_format($runBal, 2) }}</td>
                    </tr>
                @endforeach
                <tr class="totals-row">
                    <td colspan="10" class="text-center">TOTAL CLOSING SUMMARY ({{ count($txns) }} {{ count($txns) === 1 ? 'Transaction' : 'Transactions' }})</td>
                    <td class="text-right">₹{{ number_format((float) ($tot['inflow'] ?? 0), 2) }}</td>
                    <td class="text-right">₹{{ number_format((float) ($tot['outflow'] ?? 0), 2) }}</td>
                    <td class="text-right">Net: ₹{{ number_format($netCash, 2) }}</td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
