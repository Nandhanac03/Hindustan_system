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
        font-size: 5.9pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 8.8pt;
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
        padding: 4.5px 3px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.4pt;
        padding: 4px 3px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.8pt;
        padding: 5px 3.5px;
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
        $loanRows = $loans ?? collect([]);
        $dueTodayRows = $emiDueToday ?? collect([]);
        $dueMonthRows = $emiDueThisMonth ?? collect([]);
        $historyRows = $paymentHistory ?? collect([]);
        $fmtAmt = fn (float $v): string => number_format($v, 2);

        $sumSanctioned = (float) $loanRows->sum('principal_amount');
        $sumOutstanding = (float) $loanRows->sum('outstanding_balance');
        $sumRepaid = (float) $loanRows->sum(fn ($l) => (float) ($l->pdf_paid_principal ?? max(0.0, (float) $l->principal_amount - (float) $l->outstanding_balance)));

        $histPrincipal = (float) $historyRows->sum('principal_component');
        $histInterest = (float) $historyRows->sum('interest_component');
        $histPaid = (float) $historyRows->sum(fn ($p) => (float) ($p->amount_paid > 0 ? $p->amount_paid : $p->emi_amount));
    @endphp

    <table class="meta-strip">
        <tr>
            <td width="25%">
                <span class="meta-lbl">Project Scope:</span>
                <span class="meta-val">{{ $projectName ?? 'All Projects' }}</span>
            </td>
            <td width="25%">
                <span class="meta-lbl">Lending Bank:</span>
                <span class="meta-val">{{ $lenderFilter ?? 'All Lending Banks' }}</span>
            </td>
            <td width="25%">
                <span class="meta-lbl">Financial Year:</span>
                <span class="meta-val">{{ $fyLabel ?? 'All Financial Years' }}</span>
            </td>
            <td width="25%">
                <span class="meta-lbl">Status Filter:</span>
                <span class="meta-val">{{ $statusFilter ?? 'All Statuses' }}</span>
            </td>
        </tr>
    </table>

    <table class="kpi-strip">
        <tr>
            <td width="25%">
                <div class="kpi-lbl">Total Sanctioned Principal</div>
                <div class="kpi-val" style="color: #0D9488;">&#8377;{{ $fmtAmt((float) ($totalLoansAmount ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Principal Repaid</div>
                <div class="kpi-val" style="color: #047857;">&#8377;{{ $fmtAmt((float) ($totalPaidPrincipal ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Outstanding Principal</div>
                <div class="kpi-val" style="color: #B91C1C;">&#8377;{{ $fmtAmt((float) ($totalOutstanding ?? 0)) }}</div>
            </td>
            <td width="25%">
                <div class="kpi-lbl">Interest Paid To Date</div>
                <div class="kpi-val" style="color: #8A7522;">&#8377;{{ $fmtAmt((float) ($totalInterestPaid ?? 0)) }}</div>
            </td>
        </tr>
    </table>

    <div class="sec-title">Active Bank Loans Summary ({{ count($loanRows) }} {{ count($loanRows) === 1 ? 'Loan' : 'Loans' }})</div>
    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="4%">SL</th>
                <th width="13%">LOAN ACCOUNT NO.</th>
                <th width="14%">LENDING BANK</th>
                <th width="14%">PROJECT</th>
                <th width="14%">SANCTIONED PRINCIPAL (&#8377;)</th>
                <th width="13%">PRINCIPAL REPAID (&#8377;)</th>
                <th width="13%">OUTSTANDING BALANCE (&#8377;)</th>
                <th width="6%">RATE</th>
                <th width="9%">STATUS</th>
            </tr>
        </thead>
        <tbody>
            @forelse($loanRows as $idx => $loan)
                @php
                    $repaid = (float) ($loan->pdf_paid_principal ?? max(0.0, (float) $loan->principal_amount - (float) $loan->outstanding_balance));
                    $stLower = strtolower((string) ($loan->status ?? 'active'));
                    $stBadge = $stLower === 'active' ? 'badge-active' : ($stLower === 'closed' ? 'badge-default' : 'badge-exchanged');
                @endphp
                <tr class="{{ $idx % 2 === 1 ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="text-left font-bold" style="color: #17365D;">{{ $loan->loan_account_no ?? '—' }}</td>
                    <td class="text-left font-bold">{{ $loan->lender_name ?? '—' }}</td>
                    <td class="text-left">{{ $loan->project?->name ?? '—' }}</td>
                    <td class="text-right amt-cell font-bold">&#8377;{{ $fmtAmt((float) ($loan->principal_amount ?? 0)) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #047857;">&#8377;{{ $fmtAmt($repaid) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #B91C1C;">&#8377;{{ $fmtAmt((float) ($loan->outstanding_balance ?? 0)) }}</td>
                    <td class="text-center">{{ number_format((float) ($loan->interest_rate ?? 0), 2) }}%</td>
                    <td class="text-center">
                        <span class="badge {{ $stBadge }}">{{ strtoupper((string) ($loan->status ?? 'Active')) }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty-state">No bank loans found matching the selected criteria.</td>
                </tr>
            @endforelse

            @if(count($loanRows) > 0)
                <tr class="totals-row">
                    <td colspan="4" class="text-right">TOTAL SUMMARY ({{ count($loanRows) }})</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt($sumSanctioned) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt($sumRepaid) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt($sumOutstanding) }}</td>
                    <td colspan="2" class="text-center">—</td>
                </tr>
            @endif
        </tbody>
    </table>

    @if(count($dueTodayRows) > 0 || count($dueMonthRows) > 0)
        <div class="sec-title">Upcoming EMI Dues (Today: {{ count($dueTodayRows) }} &bull; This Month: {{ count($dueMonthRows) }})</div>
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="5%">SL</th>
                    <th width="14%">ALERT WINDOW</th>
                    <th width="18%">LOAN ACCOUNT NO.</th>
                    <th width="23%">LENDING BANK</th>
                    <th width="14%">DUE DATE</th>
                    <th width="16%">DUE AMOUNT (&#8377;)</th>
                    <th width="10%">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $combinedDues = collect();
                    foreach ($dueTodayRows as $d) {
                        $combinedDues->push(['window' => 'DUE TODAY', 'row' => $d]);
                    }
                    foreach ($dueMonthRows as $d) {
                        if (!$dueTodayRows->contains('id', $d->id)) {
                            $combinedDues->push(['window' => 'DUE THIS MONTH', 'row' => $d]);
                        }
                    }
                    $dueTotalAmt = (float) $combinedDues->sum(fn ($item) => max(0.0, (float) $item['row']->emi_amount - (float) $item['row']->amount_paid));
                @endphp
                @foreach($combinedDues as $dIdx => $dueWrap)
                    @php
                        $d = $dueWrap['row'];
                        $dueAmt = max(0.0, (float) $d->emi_amount - (float) $d->amount_paid);
                    @endphp
                    <tr class="{{ $dIdx % 2 === 1 ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $dIdx + 1 }}</td>
                        <td class="text-center">
                            <span class="badge {{ $dueWrap['window'] === 'DUE TODAY' ? 'badge-cancelled' : 'badge-exchanged' }}">{{ $dueWrap['window'] }}</span>
                        </td>
                        <td class="text-left font-bold" style="color: #17365D;">{{ $d->loan?->loan_account_no ?? '—' }}</td>
                        <td class="text-left font-bold">{{ $d->loan?->lender_name ?? '—' }}</td>
                        <td class="text-center">{{ $d->due_date ? \Carbon\Carbon::parse($d->due_date)->format('d M Y') : '—' }}</td>
                        <td class="text-right amt-cell font-bold" style="color: #B91C1C;">&#8377;{{ $fmtAmt($dueAmt) }}</td>
                        <td class="text-center">{{ strtoupper((string) ($d->status ?? 'Due')) }}</td>
                    </tr>
                @endforeach
                @if($combinedDues->count() > 0)
                    <tr class="totals-row">
                        <td colspan="5" class="text-right">TOTAL UPCOMING DUES ({{ $combinedDues->count() }})</td>
                        <td class="text-right amt-cell">&#8377;{{ $fmtAmt($dueTotalAmt) }}</td>
                        <td class="text-center">—</td>
                    </tr>
                @endif
            </tbody>
        </table>
    @endif

    <div class="sec-title">Settled Loan EMI Payment History ({{ count($historyRows) }} {{ count($historyRows) === 1 ? 'Record' : 'Records' }})</div>
    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="4%">SL</th>
                <th width="12%">LOAN ACCOUNT NO.</th>
                <th width="15%">LENDING BANK</th>
                <th width="13%">PROJECT</th>
                <th width="8%">INST NO.</th>
                <th width="9%">DUE DATE</th>
                <th width="9%">PAID DATE</th>
                <th width="10%">PRINCIPAL (&#8377;)</th>
                <th width="9%">INTEREST (&#8377;)</th>
                <th width="11%">TOTAL PAID (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($historyRows as $hIdx => $p)
                @php
                    $princ = (float) ($p->principal_component ?? 0);
                    $intr = (float) ($p->interest_component ?? 0);
                    $paid = (float) (($p->amount_paid ?? 0) > 0 ? $p->amount_paid : $p->emi_amount);
                @endphp
                <tr class="{{ $hIdx % 2 === 1 ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $hIdx + 1 }}</td>
                    <td class="text-left font-bold" style="color: #17365D;">{{ $p->loan?->loan_account_no ?? '—' }}</td>
                    <td class="text-left font-bold">{{ $p->loan?->lender_name ?? '—' }}</td>
                    <td class="text-left">{{ $p->loan?->project?->name ?? '—' }}</td>
                    <td class="text-center font-bold">Inst #{{ $p->installment_no }}</td>
                    <td class="text-center">{{ $p->due_date ? \Carbon\Carbon::parse($p->due_date)->format('d M Y') : '—' }}</td>
                    <td class="text-center font-bold">{{ $p->paid_date ? \Carbon\Carbon::parse($p->paid_date)->format('d M Y') : ($p->updated_at ? $p->updated_at->format('d M Y') : '—') }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #047857;">&#8377;{{ $fmtAmt($princ) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #8A7522;">&#8377;{{ $fmtAmt($intr) }}</td>
                    <td class="text-right amt-cell font-bold">&#8377;{{ $fmtAmt($paid) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="empty-state">No settled EMI payment history records found matching the selected filters.</td>
                </tr>
            @endforelse

            @if(count($historyRows) > 0)
                <tr class="totals-row">
                    <td colspan="7" class="text-right">TOTAL SETTLED ({{ count($historyRows) }})</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt($histPrincipal) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt($histInterest) }}</td>
                    <td class="text-right amt-cell">&#8377;{{ $fmtAmt($histPaid) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
@endsection
