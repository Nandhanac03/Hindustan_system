@extends('pdf.layouts.common')

@push('styles')
<style>
    .section-title {
        font-size: 8.5pt;
        font-weight: bold;
        color: #17365D;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        border-left: 3px solid #A38C29;
        padding-left: 6px;
        margin: 10px 0 5px 0;
    }
    table.info-grid {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
    }
    table.info-grid td {
        border: 0.6pt solid #CBD5E1;
        padding: 5px 7px;
        vertical-align: top;
        font-size: 7.6pt;
    }
    .info-lbl {
        font-size: 6.5pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
        display: block;
        margin-bottom: 2px;
    }
    .info-val {
        font-size: 8pt;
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
        padding: 5px 4px;
        text-align: center;
    }
    .kpi-lbl {
        font-size: 6pt;
        font-weight: bold;
        color: #64748B;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 8pt;
        font-weight: bold;
        color: #0F172A;
        margin-top: 2px;
    }
</style>
@endpush

@section('content')
    @php
        $totalReceived = $sale->receipts ? (float) $sale->receipts->sum('amount') : 0.0;
        $extraWorkTotal = $sale->extraWorks ? (float) $sale->extraWorks->sum('amount') : 0.0;
        $totalDeal = (float) ($sale->total_amount ?? 0);
        $balanceDue = (float) ($sale->remaining_balance ?? 0);
        $collectionPct = $totalDeal > 0 ? ($totalReceived / $totalDeal) * 100 : 0.0;
        $statusKey = strtolower((string) ($sale->status ?? 'active'));
        $saleOverdueDays = $sale->overdue_days;
        $badgeClass = match ($statusKey) {
            'active' => 'badge-active',
            'cancelled', 'returned' => 'badge-cancelled',
            'exchanged', 'resale' => 'badge-exchanged',
            default => 'badge-default',
        };
    @endphp

    <div class="section-title" style="margin-top: 0;">Sale &amp; Customer Overview</div>
    <table class="info-grid">
        <tr>
            <td width="25%">
                <span class="info-lbl">Sale No</span>
                <span class="info-val">{{ $sale->sale_number }}</span>
            </td>
            <td width="25%">
                <span class="info-lbl">Booking / Sale Date</span>
                <span class="info-val">{{ $sale->sale_date ? $sale->sale_date->format('d M Y') : '—' }}</span>
            </td>
            <td width="25%">
                <span class="info-lbl">Agreement Date</span>
                <span class="info-val">{{ $sale->agreement_date ? $sale->agreement_date->format('d M Y') : '—' }}</span>
            </td>
            <td width="25%">
                <span class="info-lbl">Status / Plan</span>
                <span class="badge {{ $badgeClass }}">{{ strtoupper($statusKey) }}</span>
                <span style="font-size: 7pt; color: #475569; margin-left: 4px;">
                    {{ strtoupper(str_replace('_', ' ', (string) ($sale->payment_plan ?? 'lump_sum'))) }}
                </span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="info-lbl">Customer Name</span>
                <span class="info-val">{{ $sale->customer?->name ?? 'N/A' }}</span>
            </td>
            <td>
                <span class="info-lbl">Customer Contact</span>
                <span class="info-val">{{ $sale->customer?->phone ?: '—' }}</span>
                @if(!empty($sale->customer?->email))
                    <div style="font-size: 6.8pt; color: #475569;">{{ $sale->customer->email }}</div>
                @endif
            </td>
            <td>
                <span class="info-lbl">Project</span>
                <span class="info-val">{{ $sale->project?->name ?? 'N/A' }}</span>
            </td>
            <td>
                <span class="info-lbl">Broker</span>
                <span class="info-val">{{ $sale->broker?->name ?? 'Direct Sale' }}</span>
            </td>
        </tr>
    </table>

    <table class="kpi-strip">
        <tr>
            <td width="14%">
                <div class="kpi-lbl">Base / Sale Amt</div>
                <div class="kpi-val">₹{{ number_format((float) ($sale->sale_amount ?? 0), 2) }}</div>
            </td>
            <td width="13%">
                <div class="kpi-lbl">GST Amount</div>
                <div class="kpi-val">₹{{ number_format((float) ($sale->gst_amount ?? 0), 2) }}</div>
            </td>
            <td width="13%">
                <div class="kpi-lbl">Additional Work</div>
                <div class="kpi-val">₹{{ number_format($extraWorkTotal, 2) }}</div>
            </td>
            <td width="16%">
                <div class="kpi-lbl">Total Deal Value</div>
                <div class="kpi-val" style="color: #17365D;">₹{{ number_format($totalDeal, 2) }}</div>
            </td>
            <td width="16%">
                <div class="kpi-lbl">Received ({{ number_format($collectionPct, 1) }}%)</div>
                <div class="kpi-val" style="color: #047857;">₹{{ number_format($totalReceived, 2) }}</div>
            </td>
            <td width="16%">
                <div class="kpi-lbl">Balance Due</div>
                <div class="kpi-val" style="color: {{ $balanceDue > 0 ? '#B91C1C' : '#047857' }};">₹{{ number_format($balanceDue, 2) }}</div>
            </td>
            <td width="12%" style="background-color: {{ $saleOverdueDays > 0 ? '#FEF2F2' : '#F8FAFC' }};">
                <div class="kpi-lbl">Overdue (Days)</div>
                <div class="kpi-val" style="color: {{ $saleOverdueDays > 0 ? '#B91C1C' : '#047857' }};">{{ $saleOverdueDays }} {{ $saleOverdueDays === 1 ? 'Day' : 'Days' }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Sold Units &amp; Pricing Breakdown</div>
    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="5%">SL</th>
                <th width="16%">UNIT</th>
                <th width="11%">FLOOR</th>
                <th width="13%">TYPE</th>
                <th width="9%">AREA (SQFT)</th>
                <th width="10%">RATE / SQFT</th>
                <th width="12%">BASE AMT (₹)</th>
                <th width="7%">GST %</th>
                <th width="8%">GST AMT (₹)</th>
                <th width="9%">TOTAL (₹)</th>
            </tr>
        </thead>
        <tbody>
            @php
                $units = ($sale->saleUnits && $sale->saleUnits->isNotEmpty())
                    ? $sale->saleUnits
                    : ($sale->unit ? collect([(object)['unit' => $sale->unit, 'area_sqft' => $sale->unit->area_sqft, 'rate_per_sqft' => $sale->rate_per_sqft, 'base_amount' => $sale->base_amount ?: $sale->sale_amount, 'gst_percentage' => $sale->gst_percentage, 'gst_amount' => $sale->gst_amount, 'line_total' => $sale->total_amount]]) : collect());
                $uBaseSum = 0.0;
                $uGstSum = 0.0;
                $uTotalSum = 0.0;
                $uAreaSum = 0.0;
            @endphp
            @forelse($units as $idx => $su)
                @php
                    $uObj = $su->unit ?? null;
                    $typeName = (string) ($uObj?->unitType?->name ?? 'Unit');
                    $typeCat = strtolower((string) ($uObj?->unitType?->category ?? ''));
                    $isPark = str_contains(strtolower($typeName), 'parking') || str_contains($typeCat, 'parking');
                    $area = $isPark ? 0.0 : (float) ($su->area_sqft ?? $uObj?->area_sqft ?? 0);
                    $rate = $isPark ? 0.0 : (float) ($su->rate_per_sqft ?? 0);
                    $baseAmt = (float) ($su->base_amount ?? 0);
                    $gstPct = (float) ($su->gst_percentage ?? 0);
                    $gstAmt = (float) ($su->gst_amount ?? 0);
                    $lineTotal = (float) ($su->line_total ?? ($baseAmt + $gstAmt));

                    $uAreaSum += $area;
                    $uBaseSum += $baseAmt;
                    $uGstSum += $gstAmt;
                    $uTotalSum += $lineTotal;
                @endphp
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="text-left font-bold">{{ trim(explode(',', $uObj?->door_no ?? '—')[0]) }}</td>
                    <td class="text-center">{{ $uObj?->floor?->name ?? '—' }}</td>
                    <td class="text-center">{{ $typeName }}</td>
                    <td class="text-right">{{ $area > 0 ? number_format($area, 2) : '—' }}</td>
                    <td class="text-right">{{ $rate > 0 ? number_format($rate, 2) : '—' }}</td>
                    <td class="text-right">{{ number_format($baseAmt, 2) }}</td>
                    <td class="text-center">{{ $gstPct > 0 ? number_format($gstPct, 2) . '%' : '0%' }}</td>
                    <td class="text-right">{{ number_format($gstAmt, 2) }}</td>
                    <td class="text-right font-bold">{{ number_format($lineTotal, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="color: #64748B;">No unit rows linked to this sale.</td>
                </tr>
            @endforelse
            @if($units->isNotEmpty())
                <tr class="totals-row">
                    <td colspan="4" class="text-center">UNITS TOTAL</td>
                    <td class="text-right">{{ number_format($uAreaSum, 2) }}</td>
                    <td class="text-center">—</td>
                    <td class="text-right">₹{{ number_format($uBaseSum, 2) }}</td>
                    <td class="text-center">—</td>
                    <td class="text-right">₹{{ number_format($uGstSum, 2) }}</td>
                    <td class="text-right">₹{{ number_format($uTotalSum, 2) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    @if($sale->extraWorks && $sale->extraWorks->isNotEmpty())
        <div class="section-title">Custom Alterations / Additional Work</div>
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="6%">SL</th>
                    <th width="42%">DESCRIPTION</th>
                    <th width="14%">GST TYPE</th>
                    <th width="12%">BASE / WORK AMT (₹)</th>
                    <th width="8%">GST %</th>
                    <th width="9%">GST AMT (₹)</th>
                    <th width="9%">TOTAL (₹)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sale->extraWorks as $idx => $ew)
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="text-left">{{ $ew->description }}</td>
                        <td class="text-center">{{ strtoupper((string) ($ew->gst_type ?? 'none')) }}</td>
                        <td class="text-right">{{ number_format((float) $ew->amount, 2) }}</td>
                        <td class="text-center">{{ (float) ($ew->gst_percentage ?? 0) > 0 ? number_format((float) $ew->gst_percentage, 2) . '%' : '0%' }}</td>
                        <td class="text-right">{{ number_format((float) ($ew->gst_amount ?? 0), 2) }}</td>
                        <td class="text-right font-bold">{{ number_format((float) ($ew->line_total ?? $ew->amount), 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section-title">Receipts &amp; Payment History</div>
    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="6%">SL</th>
                <th width="14%">RECEIPT DATE</th>
                <th width="24%">PAYMENT MODE</th>
                <th width="22%">REFERENCE / CHEQUE NO</th>
                <th width="16%">REALIZATION</th>
                <th width="18%">AMOUNT (₹)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sale->receipts->sortBy('receipt_date')->values() as $idx => $rcpt)
                <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="text-center">{{ $rcpt->receipt_date ? $rcpt->receipt_date->format('d M Y') : '—' }}</td>
                    <td class="text-left">{{ $rcpt->payment_mode ?? '—' }}</td>
                    <td class="text-center">{{ $rcpt->reference_no ?: '—' }}</td>
                    <td class="text-center">{{ strtoupper((string) ($rcpt->realization_status ?? 'cleared')) }}</td>
                    <td class="text-right font-bold" style="color: #047857;">₹{{ number_format((float) $rcpt->amount, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="color: #64748B;">No receipts recorded for this sale.</td>
                </tr>
            @endforelse
            @if($sale->receipts && $sale->receipts->isNotEmpty())
                <tr class="totals-row">
                    <td colspan="5" class="text-center">TOTAL RECEIVED</td>
                    <td class="text-right">₹{{ number_format($totalReceived, 2) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    @if($sale->customerInstallments && $sale->customerInstallments->isNotEmpty())
        <div class="section-title">Installment / Payment Schedule</div>
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="5%">#</th>
                    <th width="24%">MILESTONE / LABEL</th>
                    <th width="13%">DUE DATE</th>
                    <th width="14%">SCHEDULED (₹)</th>
                    <th width="14%">PAID (₹)</th>
                    <th width="12%">BALANCE (₹)</th>
                    <th width="9%">STATUS</th>
                    <th width="9%">OVERDUE (DAYS)</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $instSchedSum = 0.0;
                    $instPaidSum = 0.0;
                    $instBalSum = 0.0;
                    $overdueInstCount = 0;
                    $maxInstOverdueDays = 0;
                @endphp
                @foreach($sale->customerInstallments as $inst)
                    @php
                        $instAmt = (float) $inst->amount;
                        $instPaid = (float) ($inst->paid_amount ?? 0);
                        $instBal = max(0.0, $instAmt - $instPaid);
                        $instOverdueDays = ($statusKey === 'active' && $balanceDue > 0.01) ? $inst->overdue_days : 0;
                        $instStatus = $instOverdueDays > 0 && strtolower((string) ($inst->status ?? 'pending')) === 'pending'
                            ? 'OVERDUE'
                            : strtoupper((string) ($inst->status ?? 'pending'));

                        $instSchedSum += $instAmt;
                        $instPaidSum += $instPaid;
                        $instBalSum += $instBal;
                        if ($instOverdueDays > 0) {
                            $overdueInstCount++;
                            if ($instOverdueDays > $maxInstOverdueDays) {
                                $maxInstOverdueDays = $instOverdueDays;
                            }
                        }
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }}">
                        <td class="text-center font-bold">{{ $inst->installment_no }}</td>
                        <td class="text-left">{{ $inst->label ?: ('Installment #' . $inst->installment_no) }}</td>
                        <td class="text-center">{{ $inst->due_date ? $inst->due_date->format('d M Y') : '—' }}</td>
                        <td class="text-right">{{ number_format($instAmt, 2) }}</td>
                        <td class="text-right" style="color: #047857;">{{ number_format($instPaid, 2) }}</td>
                        <td class="text-right font-bold" style="color: {{ $instBal > 0 ? '#B91C1C' : '#334155' }};">{{ number_format($instBal, 2) }}</td>
                        <td class="text-center font-bold" style="color: {{ $instStatus === 'PAID' ? '#047857' : ($instStatus === 'OVERDUE' ? '#B91C1C' : '#334155') }};">{{ $instStatus }}</td>
                        <td class="text-center font-bold" style="background-color: {{ $instOverdueDays > 0 ? '#FEE2E2' : 'transparent' }}; color: {{ $instOverdueDays > 0 ? '#B91C1C' : '#047857' }};">{{ $instOverdueDays }}</td>
                    </tr>
                @endforeach
                <tr class="totals-row">
                    <td colspan="3" class="text-center">SCHEDULE SUMMARY</td>
                    <td class="text-right">₹{{ number_format($instSchedSum, 2) }}</td>
                    <td class="text-right">₹{{ number_format($instPaidSum, 2) }}</td>
                    <td class="text-right">₹{{ number_format($instBalSum, 2) }}</td>
                    <td class="text-center">—</td>
                    <td class="text-center">{{ $overdueInstCount > 0 ? ($overdueInstCount . ' Overdue') : '0' }}</td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
