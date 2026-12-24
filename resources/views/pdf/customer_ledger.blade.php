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
    .customer-banner {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 7px;
    }
    .customer-banner td {
        background-color: #FEFCE8;
        border: 0.8pt solid #A38C29;
        padding: 5px 8px;
        font-size: 7.4pt;
        color: #1E293B;
    }
    .sec-banner {
        color: #17365D;
        font-size: 8.8pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 2px 0 2px 7px;
        border-left: 3px solid #A38C29;
        margin: 9px 0 5px 0;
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
    .sub-note {
        font-size: 5.8pt;
        color: #64748B;
        margin-top: 1px;
    }
</style>
@endpush

@section('content')
    @php
        $custList = $selectedCustomers ?? collect();
        $isSelectedMode = $custList->isNotEmpty();
        $summaryRows = $customerSummaryList ?? collect();
        $ledgerRows = $ledgerEntries ?? collect();
        $instRows = $customerInstallmentsList ?? collect();
        $debTotal = (float) ($totalDebits ?? 0);
        $credTotal = (float) ($totalCredits ?? 0);
        $balTotal = (float) ($closingBalance ?? 0);
        $pendTotal = (float) ($totalPendingCredits ?? 0);
        $refundTotal = (float) ($refundDeductedTotal ?? 0);
    @endphp

    @if($isSelectedMode)
        @php
            $custNames = $custList->pluck('name')->implode(', ');
            $firstCust = $custList->first();
            $realizationPct = $debTotal > 0 ? min(100, round(($credTotal / $debTotal) * 100, 1)) : 0;
        @endphp

        <table class="customer-banner">
            <tr>
                <td width="65%">
                    <strong style="color: #8A7522; text-transform: uppercase;">Customer Account(s):</strong>
                    <strong style="color: #0F172A;">{{ $custNames }}</strong>
                    @if($custList->count() === 1 && (!empty($firstCust->phone) || !empty($firstCust->email)))
                        <span style="color: #64748B;">
                            &nbsp;|&nbsp;
                            {{ $firstCust->phone ? ('Ph: ' . $firstCust->phone) : '' }}
                            {{ ($firstCust->phone && $firstCust->email) ? ' | ' : '' }}
                            {{ $firstCust->email ?: '' }}
                        </span>
                    @endif
                </td>
                <td width="35%" class="text-right">
                    <strong style="color: #8A7522; text-transform: uppercase;">Realization Rate:</strong>
                    <strong style="color: #047857;">{{ $realizationPct }}% Realized</strong>
                </td>
            </tr>
        </table>

        <table class="kpi-strip">
            <tr>
                <td width="25%">
                    <div class="kpi-lbl">Total Sales Agreements</div>
                    <div class="kpi-val" style="color: #1E3A8A;">₹{{ number_format($debTotal, 2) }}</div>
                </td>
                <td width="25%">
                    <div class="kpi-lbl">Total Paid Receipts (Realized)</div>
                    <div class="kpi-val" style="color: #047857;">₹{{ number_format($credTotal, 2) }}</div>
                </td>
                <td width="25%">
                    <div class="kpi-lbl">Net Outstanding (Realized)</div>
                    <div class="kpi-val" style="color: #B91C1C;">₹{{ number_format($balTotal, 2) }}</div>
                </td>
                <td width="25%">
                    <div class="kpi-lbl">{{ $pendTotal > 0 ? 'Pending Realization' : 'Active Contracts' }}</div>
                    <div class="kpi-val" style="color: {{ $pendTotal > 0 ? '#B45309' : '#8A7522' }};">
                        @if($pendTotal > 0)
                            ₹{{ number_format($pendTotal, 2) }}
                        @else
                            {{ count($summaryRows) }} {{ count($summaryRows) === 1 ? 'Agreement' : 'Agreements' }}
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        @if(count($summaryRows) > 0)
            <div class="sec-banner" style="margin-top: 2px;">1. Sale Agreement &amp; Account Summary</div>
            <table class="erp-pdf-table">
                <thead>
                    <tr>
                        <th width="4%">SL</th>
                        <th width="13%">BOOKING / SALE NO.</th>
                        <th width="15%">CUSTOMER NAME</th>
                        <th width="14%">PROJECT</th>
                        <th width="17%">UNIT DETAILS</th>
                        <th width="10%">TOTAL SALE (₹)</th>
                        <th width="10%">REALIZED PAID (₹)</th>
                        <th width="10%">OUTSTANDING (₹)</th>
                        <th width="7%">OVERDUE</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($summaryRows as $idx => $cs)
                        @php
                            $overdueDays = (int) ($cs['max_overdue_days'] ?? 0);
                            $pendingAmt = (float) ($cs['pending_amount'] ?? 0);
                        @endphp
                        <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                            <td class="text-center font-bold">{{ $idx + 1 }}</td>
                            <td class="text-center font-bold" style="color: #17365D;">{{ $cs['sale_number'] ?? '—' }}</td>
                            <td class="text-left font-bold">{{ $cs['customer_name'] ?? '—' }}</td>
                            <td class="text-left">{{ $cs['project'] ?? '—' }}</td>
                            <td class="text-left">{{ $cs['unit_formatted'] ?? ($cs['unit'] ?? '—') }}</td>
                            <td class="text-right font-bold">₹{{ number_format((float) ($cs['total_amount'] ?? 0), 2) }}</td>
                            <td class="text-right font-bold" style="color: #047857;">
                                ₹{{ number_format((float) ($cs['paid_amount'] ?? 0), 2) }}
                                @if($pendingAmt > 0)
                                    <div class="sub-note" style="color: #B45309;">+ ₹{{ number_format($pendingAmt, 2) }} pending</div>
                                @endif
                            </td>
                            <td class="text-right font-bold" style="color: {{ ((float) ($cs['outstanding'] ?? 0)) > 0 ? '#B91C1C' : '#047857' }};">
                                ₹{{ number_format((float) ($cs['outstanding'] ?? 0), 2) }}
                            </td>
                            <td class="text-center font-bold" style="color: {{ $overdueDays > 0 ? '#B91C1C' : '#047857' }};">
                                {{ $overdueDays > 0 ? ($overdueDays . ' d') : '0 d' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="sec-banner">2. Chronological Customer Ledger Statement</div>
        @if(count($ledgerRows) === 0)
            <div class="empty-state">No chronological ledger entries found for the selected customer(s).</div>
        @else
            <table class="erp-pdf-table">
                <thead>
                    <tr>
                        <th width="4%">SL</th>
                        <th width="9%">POSTING DATE</th>
                        @if($custList->count() > 1)
                            <th width="13%">CUSTOMER</th>
                        @endif
                        <th width="12%">VOUCHER / REF NO.</th>
                        <th width="{{ $custList->count() > 1 ? '23%' : '36%' }}">NARRATIVE DESCRIPTION</th>
                        <th width="11%">MODE</th>
                        <th width="9%">DEBIT (DUE) (₹)</th>
                        <th width="9%">CREDIT (RECEIPT) (₹)</th>
                        <th width="10%">RUNNING BALANCE (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ledgerRows as $idx => $row)
                        @php
                            $debit = (float) ($row['debit'] ?? 0);
                            $credit = (float) ($row['credit'] ?? 0);
                            $bal = (float) ($row['balance'] ?? 0);
                            $isPending = !empty($row['is_pending']);
                            $isBounced = !empty($row['is_bounced']);
                        @endphp
                        <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                            <td class="text-center font-bold">{{ $idx + 1 }}</td>
                            <td class="text-center">{{ $row['date'] ?? '—' }}</td>
                            @if($custList->count() > 1)
                                <td class="text-left font-bold">{{ $row['customer_name'] ?? '—' }}</td>
                            @endif
                            <td class="text-center font-bold" style="color: #17365D;">{{ $row['ref_no'] ?? '—' }}</td>
                            <td class="text-left">{{ $row['description'] ?? '—' }}</td>
                            <td class="text-center">{{ $row['payment_mode'] ?? '—' }}</td>
                            <td class="text-right font-bold" style="color: #B91C1C;">{{ $debit > 0 ? ('₹' . number_format($debit, 2)) : '—' }}</td>
                            <td class="text-right font-bold" style="color: {{ $isPending ? '#B45309' : ($isBounced ? '#94A3B8' : '#047857') }};">
                                @if($credit > 0)
                                    ₹{{ number_format($credit, 2) }}
                                    @if($isPending)
                                        <div class="sub-note" style="color: #B45309;">Pending Realization</div>
                                    @elseif($isBounced)
                                        <div class="sub-note" style="color: #B91C1C;">Bounced</div>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-right font-bold">₹{{ number_format($bal, 2) }}</td>
                        </tr>
                    @endforeach
                    <tr class="totals-row">
                        <td colspan="{{ $custList->count() > 1 ? 6 : 5 }}" class="text-center">
                            LEDGER TOTALS ({{ count($ledgerRows) }} {{ count($ledgerRows) === 1 ? 'Entry' : 'Entries' }})
                            @if($refundTotal > 0)
                                &nbsp;|&nbsp; After ₹{{ number_format($refundTotal, 2) }} Refund Deducted
                            @endif
                        </td>
                        <td class="text-right">₹{{ number_format($debTotal, 2) }}</td>
                        <td class="text-right">₹{{ number_format($credTotal, 2) }}</td>
                        <td class="text-right">₹{{ number_format($balTotal, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        @endif

        @if(count($instRows) > 0)
            <div class="sec-banner">3. EMI &amp; Milestone Installment Schedule</div>
            <table class="erp-pdf-table">
                <thead>
                    <tr>
                        <th width="4%">SL</th>
                        <th width="12%">BOOKING NO.</th>
                        <th width="18%">INSTALLMENT / MILESTONE</th>
                        <th width="9%">DUE DATE</th>
                        <th width="12%">PROJECT</th>
                        <th width="7%">UNIT</th>
                        <th width="10%">INSTALLMENT (₹)</th>
                        <th width="10%">PAID (₹)</th>
                        <th width="9%">OUTSTANDING (₹)</th>
                        <th width="9%">STATUS / DELAY</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $instSumAmt = 0.0;
                        $instSumPaid = 0.0;
                        $instSumDue = 0.0;
                        $instOverdueCnt = 0;
                    @endphp
                    @foreach($instRows as $idx => $inst)
                        @php
                            $iAmt = (float) ($inst['amount'] ?? 0);
                            $iPaid = (float) ($inst['paid_amount'] ?? 0);
                            $iDue = (float) ($inst['outstanding'] ?? 0);
                            $oDays = (int) ($inst['overdue_days'] ?? 0);
                            $instSumAmt += $iAmt;
                            $instSumPaid += $iPaid;
                            $instSumDue += $iDue;
                            if ($oDays > 0) $instOverdueCnt++;
                            $stLower = strtolower((string) ($inst['status'] ?? 'pending'));
                            $bCls = $stLower === 'paid' ? 'badge-active' : ($oDays > 0 || $stLower === 'overdue' ? 'badge-cancelled' : 'badge-exchanged');
                        @endphp
                        <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                            <td class="text-center font-bold">{{ $idx + 1 }}</td>
                            <td class="text-center font-bold" style="color: #17365D;">{{ $inst['sale_number'] ?? '—' }}</td>
                            <td class="text-left font-bold">{{ $inst['label'] ?? '—' }}</td>
                            <td class="text-center">{{ $inst['due_date'] ?? '—' }}</td>
                            <td class="text-left">{{ $inst['project'] ?? '—' }}</td>
                            <td class="text-center">{{ $inst['unit'] ?? '—' }}</td>
                            <td class="text-right font-bold">₹{{ number_format($iAmt, 2) }}</td>
                            <td class="text-right font-bold" style="color: #047857;">₹{{ number_format($iPaid, 2) }}</td>
                            <td class="text-right font-bold" style="color: {{ $iDue > 0 ? '#B91C1C' : '#047857' }};">₹{{ number_format($iDue, 2) }}</td>
                            <td class="text-center">
                                <span class="badge {{ $bCls }}">{{ strtoupper($inst['status'] ?? 'PENDING') }}</span>
                                @if($oDays > 0)
                                    <div class="sub-note" style="color: #B91C1C;">{{ $oDays }}d overdue</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr class="totals-row">
                        <td colspan="6" class="text-center">INSTALLMENTS TOTAL ({{ count($instRows) }} Milestones)</td>
                        <td class="text-right">₹{{ number_format($instSumAmt, 2) }}</td>
                        <td class="text-right">₹{{ number_format($instSumPaid, 2) }}</td>
                        <td class="text-right">₹{{ number_format($instSumDue, 2) }}</td>
                        <td class="text-center">{{ $instOverdueCnt }} Overdue</td>
                    </tr>
                </tbody>
            </table>
        @endif
    @else
        {{-- ALL CUSTOMERS MODE --}}
        <table class="kpi-strip">
            <tr>
                <td width="25%">
                    <div class="kpi-lbl">Total Sales Agreements</div>
                    <div class="kpi-val" style="color: #1E3A8A;">₹{{ number_format($debTotal, 2) }}</div>
                </td>
                <td width="25%">
                    <div class="kpi-lbl">Total Collections (Realized)</div>
                    <div class="kpi-val" style="color: #047857;">₹{{ number_format($credTotal, 2) }}</div>
                    @if($refundTotal > 0)
                        <div class="sub-note">After ₹{{ number_format($refundTotal, 2) }} refund deducted</div>
                    @endif
                </td>
                <td width="25%">
                    <div class="kpi-lbl">Net Outstanding Due</div>
                    <div class="kpi-val" style="color: #B91C1C;">₹{{ number_format($balTotal, 2) }}</div>
                </td>
                <td width="25%">
                    <div class="kpi-lbl">Active Customer Accounts</div>
                    <div class="kpi-val" style="color: #8A7522;">{{ count($summaryRows) }} {{ count($summaryRows) === 1 ? 'Account' : 'Accounts' }}</div>
                </td>
            </tr>
        </table>

        @if(count($summaryRows) === 0)
            <div class="empty-state">
                No active customer accounts found for the selected filter criteria.
            </div>
        @else
            <div class="sec-banner" style="margin-top: 2px;">1. All Customers Account Balances Directory</div>
            <table class="erp-pdf-table">
                <thead>
                    <tr>
                        <th width="4%">SL NO</th>
                        <th width="14%">CUSTOMER NAME</th>
                        <th width="9%">PHONE NO.</th>
                        <th width="12%">PROJECT NAME</th>
                        <th width="16%">UNIT NO.</th>
                        <th width="10%">TOTAL SALE (₹)</th>
                        <th width="10%">TOTAL PAID (₹)</th>
                        <th width="10%">OUTSTANDING (₹)</th>
                        <th width="8.5%">LAST PAYMENT</th>
                        <th width="6.5%">OVERDUE (DAYS)</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $sumDirSale = 0.0;
                        $sumDirPaid = 0.0;
                        $sumDirOut = 0.0;
                        $overdueAccountsCount = 0;
                    @endphp
                    @foreach($summaryRows as $idx => $cs)
                        @php
                            $sAmt = (float) ($cs['total_amount'] ?? 0);
                            $pAmt = (float) ($cs['paid_amount'] ?? 0);
                            $oAmt = (float) ($cs['outstanding'] ?? 0);
                            $pendAmt = (float) ($cs['pending_amount'] ?? 0);
                            $oDays = (int) ($cs['max_overdue_days'] ?? 0);
                            $sumDirSale += $sAmt;
                            $sumDirPaid += $pAmt;
                            $sumDirOut += $oAmt;
                            if ($oDays > 0 || (int) ($cs['overdue_emi_count'] ?? 0) > 0) {
                                $overdueAccountsCount++;
                            }
                        @endphp
                        <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                            <td class="text-center font-bold">{{ $idx + 1 }}</td>
                            <td class="text-left font-bold" style="color: #0F172A;">{{ $cs['customer_name'] ?? '—' }}</td>
                            <td class="text-center">{{ $cs['phone'] ?? '—' }}</td>
                            <td class="text-left">{{ $cs['project'] ?? '—' }}</td>
                            <td class="text-left">{{ $cs['unit_formatted'] ?? ($cs['unit'] ?? '—') }}</td>
                            <td class="text-right font-bold">₹{{ number_format($sAmt, 2) }}</td>
                            <td class="text-right font-bold" style="color: #047857;">
                                ₹{{ number_format($pAmt, 2) }}
                                @if($pendAmt > 0)
                                    <div class="sub-note" style="color: #B45309;">Pending: ₹{{ number_format($pendAmt, 2) }}</div>
                                @endif
                            </td>
                            <td class="text-right font-bold" style="color: {{ $oAmt > 0 ? '#B91C1C' : '#047857' }};">₹{{ number_format($oAmt, 2) }}</td>
                            <td class="text-center">{{ $cs['last_payment'] ?? '—' }}</td>
                            <td class="text-center font-bold" style="color: {{ $oDays > 0 ? '#B91C1C' : '#047857' }};">{{ $oDays }}</td>
                        </tr>
                    @endforeach
                    <tr class="totals-row">
                        <td colspan="5" class="text-center">TOTAL SUMMARY ({{ count($summaryRows) }} {{ count($summaryRows) === 1 ? 'Account' : 'Accounts' }})</td>
                        <td class="text-right">₹{{ number_format($sumDirSale, 2) }}</td>
                        <td class="text-right">₹{{ number_format($credTotal, 2) }}</td>
                        <td class="text-right">₹{{ number_format($sumDirOut, 2) }}</td>
                        <td class="text-center">—</td>
                        <td class="text-center">{{ $overdueAccountsCount }} Overdue</td>
                    </tr>
                </tbody>
            </table>

            @if(count($ledgerRows) > 0)
                <div class="sec-banner">2. System-Wide Customer Ledger Transaction Log</div>
                <table class="erp-pdf-table">
                    <thead>
                        <tr>
                            <th width="4%">SL</th>
                            <th width="9%">POSTING DATE</th>
                            <th width="14%">CUSTOMER NAME</th>
                            <th width="13%">VOUCHER / REF NO.</th>
                            <th width="29%">NARRATIVE DESCRIPTION</th>
                            <th width="11%">MODE</th>
                            <th width="10%">DEBIT (AGREEMENT) (₹)</th>
                            <th width="10%">CREDIT (RECEIPT) (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $txSumDebit = 0.0;
                            $txSumCredit = 0.0;
                        @endphp
                        @foreach($ledgerRows as $idx => $row)
                            @php
                                $dAmt = (float) ($row['debit'] ?? 0);
                                $cAmt = (float) ($row['credit'] ?? 0);
                                $isPending = !empty($row['is_pending']);
                                $isBounced = !empty($row['is_bounced']);
                                $txSumDebit += $dAmt;
                                $txSumCredit += !empty($row['is_realized']) ? $cAmt : 0.0;
                            @endphp
                            <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                                <td class="text-center font-bold">{{ $idx + 1 }}</td>
                                <td class="text-center">{{ $row['date'] ?? '—' }}</td>
                                <td class="text-left font-bold">{{ $row['customer_name'] ?? '—' }}</td>
                                <td class="text-center font-bold" style="color: #17365D;">{{ $row['ref_no'] ?? '—' }}</td>
                                <td class="text-left">{{ $row['description'] ?? '—' }}</td>
                                <td class="text-center">{{ $row['payment_mode'] ?? '—' }}</td>
                                <td class="text-right font-bold" style="color: #B91C1C;">{{ $dAmt > 0 ? ('₹' . number_format($dAmt, 2)) : '—' }}</td>
                                <td class="text-right font-bold" style="color: {{ $isPending ? '#B45309' : ($isBounced ? '#94A3B8' : '#047857') }};">
                                    @if($cAmt > 0)
                                        ₹{{ number_format($cAmt, 2) }}
                                        @if($isPending)
                                            <div class="sub-note" style="color: #B45309;">Pending Realization</div>
                                        @elseif($isBounced)
                                            <div class="sub-note" style="color: #B91C1C;">Bounced</div>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr class="totals-row">
                            <td colspan="6" class="text-center">TRANSACTION LOG TOTALS ({{ count($ledgerRows) }} Transactions)</td>
                            <td class="text-right">₹{{ number_format($txSumDebit, 2) }}</td>
                            <td class="text-right">₹{{ number_format($txSumCredit, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            @endif
        @endif
    @endif
@endsection
