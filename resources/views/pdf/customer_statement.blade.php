@extends('pdf.layouts.common')

@push('styles')
<style>
    table.cust-info-box {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 7px;
    }
    table.cust-info-box td {
        border: 0.6pt solid #CBD5E1;
        padding: 4px 7px;
        font-size: 7pt;
        background-color: #FFFFFF;
    }
    table.cust-info-box td.lbl {
        background-color: #FEFCE8;
        font-weight: bold;
        color: #8A7522;
        width: 13%;
        text-transform: uppercase;
        font-size: 6.3pt;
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
    .sec-banner {
        color: #17365D;
        font-size: 8.6pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 2px 0 2px 7px;
        border-left: 3px solid #A38C29;
        margin: 8px 0 4px 0;
    }
    table.erp-pdf-table thead th {
        font-size: 6pt;
        padding: 4.5px 3px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.5pt;
        padding: 4px 3px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.9pt;
        padding: 5px 3px;
        border-color: #047857;
    }
</style>
@endpush

@section('content')
    @php
        $cust = $customer ?? [];
        $props = $properties ?? [];
        $insts = $installments ?? [];
        $txns = $transactions ?? [];

        $totalSales = 0.0;
        $totalExtraWork = 0.0;
        $totalChequePaid = 0.0;
        $totalCashPaid = 0.0;
        $totalReturns = 0.0;
        $totalPendingCheques = 0.0;

        foreach ($txns as $t) {
            if (($t['pending_amount'] ?? 0) > 0) {
                $totalPendingCheques += (float) $t['pending_amount'];
            }
            if (($t['debit'] ?? 0) > 0) {
                if (stripos((string) ($t['description'] ?? ''), 'additional') !== false) {
                    $totalExtraWork += (float) $t['debit'];
                } else {
                    $totalSales += (float) $t['debit'];
                }
            }
            if (($t['credit'] ?? 0) > 0) {
                if (stripos((string) ($t['description'] ?? ''), 'return') !== false) {
                    $totalReturns += (float) $t['credit'];
                } elseif (!empty($t['is_cash'])) {
                    $totalCashPaid += (float) $t['credit'];
                } else {
                    $totalChequePaid += (float) $t['credit'];
                }
            }
        }

        $totalBilled = $totalSales + $totalExtraWork;
        $totalPaidAll = $totalChequePaid + $totalCashPaid;
        $netOutstanding = max(0.0, $totalBilled - ($totalPaidAll + $totalReturns));
    @endphp

    {{-- Customer Details Box --}}
    <table class="cust-info-box">
        <tr>
            <td class="lbl">Customer Name</td>
            <td width="22%" class="font-bold">{{ $cust['name'] ?? 'N/A' }} (ID: {{ $cust['id'] ?? '-' }})</td>
            <td class="lbl">Phone No.</td>
            <td width="18%">{{ $cust['phone'] ?? 'N/A' }}</td>
            <td class="lbl">Status</td>
            <td width="12%" class="text-center">
                <span class="badge {{ !empty($cust['is_active']) ? 'badge-active' : 'badge-default' }}">
                    {{ !empty($cust['is_active']) ? 'ACTIVE' : 'INACTIVE' }}
                </span>
            </td>
        </tr>
        <tr>
            <td class="lbl">Email Address</td>
            <td>{{ $cust['email'] ?? 'N/A' }}</td>
            <td class="lbl">Address</td>
            <td colspan="3">{{ $cust['address'] ?? 'N/A' }}</td>
        </tr>
    </table>

    {{-- Summary KPIs --}}
    <table class="kpi-strip">
        <tr>
            <td width="25%">
                <div class="kpi-lbl">Total Sales &amp; Extra Work</div>
                <div class="kpi-val" style="color: #17365D;">₹{{ number_format($totalBilled, 2) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Total Paid (Realized)</div>
                <div class="kpi-val" style="color: #047857;">₹{{ number_format($totalPaidAll, 2) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">{{ $totalPendingCheques > 0 ? 'Cheques Pending Realization' : 'Returns / Adjustments' }}</div>
                <div class="kpi-val" style="color: {{ $totalPendingCheques > 0 ? '#B45309' : '#64748B' }};">
                    ₹{{ number_format($totalPendingCheques > 0 ? $totalPendingCheques : $totalReturns, 2) }}
                </div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Net Outstanding Payable</div>
                <div class="kpi-val" style="color: {{ $netOutstanding > 0 ? '#B91C1C' : '#047857' }};">₹{{ number_format($netOutstanding, 2) }}</div>
            </td>
        </tr>
    </table>

    {{-- 1. Associated Properties & Sales Directory --}}
    <div class="sec-banner" style="margin-top: 2px;">1. Associated Properties &amp; Sales Directory</div>
    @if(count($props) === 0)
        <div class="empty-state">No property sales recorded for this customer.</div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="4%">#</th>
                    <th width="14%">SALE / BOOKING NO.</th>
                    <th width="16%">PROJECT NAME</th>
                    <th width="22%">BLOCK / DOOR NO.</th>
                    <th width="10%">FLOOR</th>
                    <th width="9%">UNIT TYPE</th>
                    <th width="9%">AGREEMENT DATE</th>
                    <th width="10%">TOTAL VALUE (₹)</th>
                    <th width="6%">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @php $sumPropTotal = 0.0; @endphp
                @foreach($props as $idx => $prop)
                    @php
                        $pAmt = (float) ($prop['total_amount'] ?? 0);
                        $sumPropTotal += $pAmt;
                        $pStatus = strtolower((string) ($prop['status'] ?? 'active'));
                        $bCls = $pStatus === 'active' ? 'badge-active' : ($pStatus === 'cancelled' ? 'badge-cancelled' : ($pStatus === 'exchanged' ? 'badge-exchanged' : 'badge-default'));
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="text-center font-bold" style="color: #17365D;">{{ $prop['sale_number'] ?? 'N/A' }}</td>
                        <td class="text-left font-bold">{{ $prop['project_name'] ?? '—' }}</td>
                        <td class="text-left">{{ $prop['unit_name'] ?? 'N/A' }}</td>
                        <td class="text-center">{{ $prop['floor'] ?? 'N/A' }}</td>
                        <td class="text-center">{{ $prop['unit_type'] ?? 'N/A' }}</td>
                        <td class="text-center">{{ $prop['agreement_date'] ?? 'N/A' }}</td>
                        <td class="text-right font-bold">₹{{ number_format($pAmt, 2) }}</td>
                        <td class="text-center"><span class="badge {{ $bCls }}">{{ strtoupper($prop['status'] ?? 'ACTIVE') }}</span></td>
                    </tr>
                @endforeach
                <tr class="totals-row">
                    <td colspan="7" class="text-center">TOTAL CONSIDERATION VALUE ({{ count($props) }} {{ count($props) === 1 ? 'Property' : 'Properties' }})</td>
                    <td class="text-right">₹{{ number_format($sumPropTotal, 2) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif

    {{-- 2. Paid Installment & Down Payment Schedule --}}
    <div class="sec-banner">2. Customer Installment &amp; Down Payment Schedule</div>
    @if(count($insts) === 0)
        <div class="empty-state">No paid installment or down payment records found.</div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="4%">#</th>
                    <th width="14%">SALE / BOOKING NO.</th>
                    <th width="22%">UNIT / PROPERTY</th>
                    <th width="18%">INSTALLMENT / MILESTONE</th>
                    <th width="10%">PAYMENT / DUE DATE</th>
                    <th width="9%">SCHEDULED (₹)</th>
                    <th width="9%">PAID AMOUNT (₹)</th>
                    <th width="8%">BALANCE DUE (₹)</th>
                    <th width="6%">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $sumInstAmt = 0.0;
                    $sumInstPaid = 0.0;
                    $sumInstBal = 0.0;
                @endphp
                @foreach($insts as $idx => $inst)
                    @php
                        $ia = (float) ($inst['amount'] ?? 0);
                        $ip = (float) ($inst['paid_amount'] ?? 0);
                        $ib = (float) ($inst['balance_amount'] ?? 0);
                        $sumInstAmt += $ia;
                        $sumInstPaid += $ip;
                        $sumInstBal += $ib;
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="text-center font-bold" style="color: #17365D;">{{ $inst['sale_number'] ?? 'N/A' }}</td>
                        <td class="text-left">{{ $inst['unit_name'] ?? 'N/A' }}</td>
                        <td class="text-left font-bold">{{ $inst['label'] ?? 'N/A' }}</td>
                        <td class="text-center">{{ $inst['due_date'] ?? 'N/A' }}</td>
                        <td class="text-right font-bold">₹{{ number_format($ia, 2) }}</td>
                        <td class="text-right font-bold" style="color: #047857;">₹{{ number_format($ip, 2) }}</td>
                        <td class="text-right font-bold" style="color: {{ $ib > 0 ? '#B91C1C' : '#64748B' }};">₹{{ number_format($ib, 2) }}</td>
                        <td class="text-center"><span class="badge badge-active">{{ strtoupper($inst['status'] ?? 'PAID') }}</span></td>
                    </tr>
                @endforeach
                <tr class="totals-row">
                    <td colspan="5" class="text-center">TOTAL INSTALLMENTS SUMMARY ({{ count($insts) }} Records)</td>
                    <td class="text-right">₹{{ number_format($sumInstAmt, 2) }}</td>
                    <td class="text-right">₹{{ number_format($sumInstPaid, 2) }}</td>
                    <td class="text-right">₹{{ number_format($sumInstBal, 2) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif

    {{-- 3. Statement of Account (All Ledger Transactions) --}}
    <div class="sec-banner">3. Statement of Account — All Ledger Transactions</div>
    @if(count($txns) === 0)
        <div class="empty-state">No ledger transactions recorded for this customer.</div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="4%">#</th>
                    <th width="10%">DATE</th>
                    <th width="14%">VOUCHER / REF NO.</th>
                    <th width="30%">DESCRIPTION</th>
                    <th width="12%">PAYMENT TYPE</th>
                    <th width="10%">DEBIT (₹)</th>
                    <th width="10%">CREDIT (₹)</th>
                    <th width="10%">BALANCE (₹)</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $runBal = 0.0;
                    $totDeb = 0.0;
                    $totCred = 0.0;
                @endphp
                @foreach($txns as $idx => $tx)
                    @php
                        $deb = (float) ($tx['debit'] ?? 0);
                        $cred = (float) ($tx['credit'] ?? 0);
                        $totDeb += $deb;
                        $totCred += $cred;
                        $runBal = $runBal + $deb - $cred;
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="text-center">{{ $tx['date_dmy'] ?? ($tx['date'] ?? 'N/A') }}</td>
                        <td class="text-center font-bold" style="color: #17365D;">{{ $tx['v_no'] ?? '—' }}</td>
                        <td class="text-left">{{ $tx['description'] ?? '—' }}</td>
                        <td class="text-center">{{ $tx['payment_type'] ?? 'Cheque' }}</td>
                        <td class="text-right font-bold" style="color: #B91C1C;">{{ $deb > 0 ? ('₹' . number_format($deb, 2)) : '—' }}</td>
                        <td class="text-right font-bold" style="color: #047857;">{{ $cred > 0 ? ('₹' . number_format($cred, 2)) : '—' }}</td>
                        <td class="text-right font-bold">₹{{ number_format($runBal, 2) }}</td>
                    </tr>
                @endforeach
                <tr class="totals-row">
                    <td colspan="5" class="text-center">GRAND TOTAL ({{ count($txns) }} Transactions)</td>
                    <td class="text-right">₹{{ number_format($totDeb, 2) }}</td>
                    <td class="text-right">₹{{ number_format($totCred, 2) }}</td>
                    <td class="text-right">₹{{ number_format($runBal, 2) }}</td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
