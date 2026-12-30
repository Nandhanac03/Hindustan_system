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
        padding: 5px 7px;
        text-align: center;
    }
    .kpi-lbl {
        font-size: 6.1pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 9pt;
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
        margin-bottom: 9px;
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
        $ledger = $ledgerRows ?? [];
        $matrix = $matrixRows ?? [];
        $kpi = $kpis ?? [];
        $fmtAmt = fn (float $v): string => 'Rs. ' . number_format(round(abs($v)), 0);
        $fmtDate = function ($d) {
            if (!$d) return '—';
            try {
                return \Carbon\Carbon::parse($d)->format('d-M-Y');
            } catch (\Throwable $e) {
                return (string) $d;
            }
        };

        $agreedSharePct = (float) ($kpi['agreed_share_pct'] ?? 0);
        $capitalContrib = (float) ($kpi['capital_contributed'] ?? 0);
        $payoutsReleased = (float) ($kpi['payouts_released'] ?? 0);

        $totalLedgerPayout = array_sum(array_map(fn ($r) => (float) ($r['amount'] ?? 0), $ledger));
        $totalMatrixShare = array_sum(array_map(fn ($r) => (float) ($r['share_pct'] ?? 0), $matrix));
        $totalMatrixContrib = array_sum(array_map(fn ($r) => (float) ($r['total_contribs'] ?? 0), $matrix));
        $totalMatrixPayout = array_sum(array_map(fn ($r) => (float) ($r['total_payouts'] ?? 0), $matrix));
    @endphp

    <table class="meta-strip">
        <tr>
            <td width="28%">
                <span class="meta-lbl">Project Scope:</span>
                <span class="meta-val">{{ $projectName ?? 'All Projects' }}</span>
            </td>
            <td width="24%">
                <span class="meta-lbl">Partner Filter:</span>
                <span class="meta-val">{{ $partnerLabel ?? 'All Partners' }}</span>
            </td>
            <td width="26%">
                <span class="meta-lbl">Period:</span>
                <span class="meta-val">{{ $periodLabel ?? 'All Financial Years' }}</span>
            </td>
            <td width="22%">
                <span class="meta-lbl">Generated On:</span>
                <span class="meta-val">{{ now('Asia/Kolkata')->format('d M Y, h:i A') }}</span>
            </td>
        </tr>
    </table>

    <table class="kpi-strip">
        <tr>
            <td width="33.33%">
                <div class="kpi-lbl">Agreed Equity Share</div>
                <div class="kpi-val" style="color: #8A7522;">{{ number_format($agreedSharePct, 1) }}%</div>
            </td>
            <td width="33.33%">
                <div class="kpi-lbl">Total Capital Contributed</div>
                <div class="kpi-val" style="color: #047857;">{{ $fmtAmt($capitalContrib) }}</div>
            </td>
            <td width="33.34%">
                <div class="kpi-lbl">Total Payouts Released</div>
                <div class="kpi-val" style="color: #B91C1C;">{{ $fmtAmt($payoutsReleased) }}</div>
            </td>
        </tr>
    </table>

    <div class="sec-title">
        A. Partner Payouts &amp; Drawings Statement ({{ count($ledger) }} {{ count($ledger) === 1 ? 'Record' : 'Records' }})
    </div>
    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="4%">SL NO</th>
                <th width="10%">DATE</th>
                <th width="14%">PARTNER</th>
                <th width="14%">VOUCHER / REF</th>
                <th width="25%">DESCRIPTION / PARTICULARS</th>
                <th width="11%">PAYMENT MODE</th>
                <th width="11%">PAYOUT AMOUNT</th>
                <th width="11%">CUMULATIVE PAYOUT</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ledger as $idx => $entry)
                @php
                    $amt = (float) ($entry['amount'] ?? 0);
                    $cumBal = (float) ($entry['running_balance'] ?? 0);
                    $mode = trim((string) ($entry['payment_mode'] ?? ''));
                @endphp
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="text-center">{{ $fmtDate($entry['date'] ?? null) }}</td>
                    <td class="text-left font-bold" style="color: #0F172A;">{{ $entry['partner_name'] ?? '—' }}</td>
                    <td class="text-left font-bold" style="color: #17365D;">{{ $entry['ref_no'] ?? '—' }}</td>
                    <td class="text-left">{{ $entry['description'] ?? '—' }}</td>
                    <td class="text-center">{{ $mode !== '' ? $mode : '—' }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #B91C1C;">{{ $fmtAmt($amt) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #0F172A;">{{ $fmtAmt($cumBal) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty-state">No payout records found matching the selected filter criteria.</td>
                </tr>
            @endforelse

            @if(!empty($ledger))
                <tr class="totals-row">
                    <td colspan="6" class="text-right">TOTAL PAYOUTS RELEASED</td>
                    <td class="text-right amt-cell">{{ $fmtAmt($totalLedgerPayout) }}</td>
                    <td class="text-right amt-cell">{{ $fmtAmt($totalLedgerPayout) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="sec-title">
        B. Project-Wide Equity &amp; Capital Position Matrix ({{ count($matrix) }} {{ count($matrix) === 1 ? 'Partner' : 'Partners' }})
    </div>
    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="5%">SL NO</th>
                <th width="28%">PARTNER NAME</th>
                <th width="21%">ROLE / DESIGNATION</th>
                <th width="12%">AGREED SHARE (%)</th>
                <th width="17%">CAPITAL CONTRIB.</th>
                <th width="17%">PAYOUTS RELEASED</th>
            </tr>
        </thead>
        <tbody>
            @forelse($matrix as $mIdx => $pRow)
                @php
                    $sPct = (float) ($pRow['share_pct'] ?? 0);
                    $cTot = (float) ($pRow['total_contribs'] ?? 0);
                    $pTot = (float) ($pRow['total_payouts'] ?? 0);
                @endphp
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $mIdx + 1 }}</td>
                    <td class="text-left font-bold" style="color: #0F172A;">
                        {{ $pRow['name'] ?? '—' }}
                        <span style="color: #64748B; font-weight: normal;">({{ number_format($sPct, 1) }}%)</span>
                    </td>
                    <td class="text-left">{{ $pRow['role'] ?? 'Partner' }}</td>
                    <td class="text-center font-bold">{{ number_format($sPct, 1) }}%</td>
                    <td class="text-right amt-cell font-bold" style="color: #047857;">{{ $fmtAmt($cTot) }}</td>
                    <td class="text-right amt-cell font-bold" style="color: #B91C1C;">{{ $fmtAmt($pTot) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-state">No partner matrix entries found.</td>
                </tr>
            @endforelse

            @if(!empty($matrix))
                <tr class="totals-row">
                    <td colspan="3" class="text-right">PROJECT TOTALS</td>
                    <td class="text-center">{{ number_format($totalMatrixShare, 1) }}%</td>
                    <td class="text-right amt-cell">{{ $fmtAmt($totalMatrixContrib) }}</td>
                    <td class="text-right amt-cell">{{ $fmtAmt($totalMatrixPayout) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
@endsection
