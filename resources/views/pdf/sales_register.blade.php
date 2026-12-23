@extends('pdf.layouts.common')

@push('styles')
<style>
    table.sales-excel-pdf {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    table.sales-excel-pdf th,
    table.sales-excel-pdf td {
        border: 0.6pt solid #94A3B8;
        padding: 4px 3px;
        text-align: center;
        vertical-align: middle;
        word-wrap: break-word;
    }
    table.sales-excel-pdf thead tr.sec-row th {
        color: #FFFFFF;
        font-size: 7.5pt;
        font-weight: bold;
        padding: 5px 3px;
        border: 0.6pt solid #475569;
    }
    table.sales-excel-pdf thead tr.col-row th {
        color: #FFFFFF;
        font-size: 6.3pt;
        font-weight: bold;
        padding: 5px 2.5px;
        border: 0.6pt solid #475569;
        line-height: 1.2;
    }
    table.sales-excel-pdf tbody td {
        font-size: 6.8pt;
        color: #0F172A;
    }
    table.sales-excel-pdf tbody tr.totals-row td {
        background-color: #17365D;
        color: #FFFFFF;
        font-weight: bold;
        font-size: 7.8pt;
        padding: 6px 3px;
        border: 0.6pt solid #475569;
    }
</style>
@endpush

@section('content')
    @php
        $salesListSafe = $salesList ?? collect();
    @endphp

    @if($salesListSafe->isEmpty())
        <div class="empty-state">
            No sale report records available for the selected filters.
        </div>
    @else
        @php
            $totals = [
                'area' => 0,
                'base_total' => 0,
                'variance' => 0,
                'gst_amount' => 0,
                'parking' => 0,
                'additional' => 0,
                'grand_total' => 0,
                'cheque_value' => 0,
                'cheque_received' => 0,
                'total_received_cheque' => 0,
                'cheque_due' => 0,
                'profit_loss' => 0,
                'overdue_sales' => 0,
            ];
            $globalRowCounter = 0;

            $fmtFlr = function (string $fn): string {
                $c = preg_replace('/[^0-9]/', '', $fn);
                if ($c !== '') {
                    $n = (int) $c;
                    $sfx = in_array($n % 100, [11, 12, 13]) ? 'TH' : (['TH', 'ST', 'ND', 'RD'][$n % 10] ?? 'TH');
                    return $c . $sfx;
                }
                return strtoupper(trim($fn));
            };
        @endphp

        <table class="sales-excel-pdf">
            <thead>
                {{-- Super Section Headers Row (Exact Sale Report Excel sections & colors) --}}
                <tr class="sec-row">
                    <th colspan="7" style="background-color: #334155;">1. UNIT &amp; CUSTOMER INFORMATION</th>
                    <th colspan="4" style="background-color: #0E7490;">2. PRICING &amp; RATE VARIANCE</th>
                    <th colspan="5" style="background-color: #334155;">3. TAXES &amp; ADD-ONS</th>
                    <th colspan="8" style="background-color: #047857;">4. CHEQUE VALUE</th>
                </tr>
                {{-- Main 24 Column Headers --}}
                <tr class="col-row">
                    {{-- Section 1 --}}
                    <th width="2.3%" style="background-color: #334155;">SL NO</th>
                    <th width="6.9%" style="background-color: #334155;">CUSTOMER NAME</th>
                    <th width="4.2%" style="background-color: #334155;">BOOKING DATE</th>
                    <th width="2.7%" style="background-color: #334155;">FLOOR</th>
                    <th width="4.2%" style="background-color: #334155;">UNIT TYPE</th>
                    <th width="4.2%" style="background-color: #334155;">AGREEMENT DATE</th>
                    <th width="3.5%" style="background-color: #334155;">AREA (SQFT)</th>
                    {{-- Section 2 --}}
                    <th width="4.0%" style="background-color: #0E7490;">EXPECTED RATE / SQFT</th>
                    <th width="4.0%" style="background-color: #0E7490;">ACTUAL RATE / SQFT</th>
                    <th width="4.6%" style="background-color: #0E7490;">BASE TOTAL AMOUNT</th>
                    <th width="5.0%" style="background-color: #0E7490;">RATE VARIANCE (DISCOUNT / LOSS)</th>
                    {{-- Section 3 --}}
                    <th width="2.8%" style="background-color: #334155;">GST %</th>
                    <th width="4.2%" style="background-color: #334155;">GST AMOUNT</th>
                    <th width="4.1%" style="background-color: #334155;">PARKING CHARGES</th>
                    <th width="4.1%" style="background-color: #334155;">ADDITIONAL WORK</th>
                    <th width="5.2%" style="background-color: #334155;">TOTAL AMOUNT INCLUDING GST /PARKING/ADDITIONAL</th>
                    {{-- Section 4 --}}
                    <th width="4.8%" style="background-color: #047857;">TOTAL CHEQUE VALUE</th>
                    <th width="4.8%" style="background-color: #047857;">TOTAL RECEIVED CHEQUE</th>
                    <th width="4.2%" style="background-color: #047857;">CHEQUE RECEIPT DATE</th>
                    <th width="4.6%" style="background-color: #047857;">CHEQUE BALANCE DUE</th>
                    <th width="3.2%" style="background-color: #047857;">INSTALMENT</th>
                    <th width="4.4%" style="background-color: #047857;">CHEQUE COLLECTION %</th>
                    <th width="4.5%" style="background-color: #047857;">PROFIT / LOSS</th>
                    <th width="3.5%" style="background-color: #047857;">OVERDUE (DAYS)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($salesListSafe as $sale)
                    @php
                        $bookingDate_ = $sale->sale_date?->format('d-M-Y') ?? '';
                        $agreementDate_ = $sale->agreement_date?->format('d-M-Y') ?? $sale->sale_date?->format('d-M-Y') ?? '';
                        $installmentsCount_ = $sale->emi_installment_count ?? '';
                        $latestChqRcpt_ = $sale->receipts ? $sale->receipts->where('payment_mode', 'Cheque')->sortByDesc('receipt_date')->first() : null;
                        $receiptDate_ = $latestChqRcpt_?->receipt_date?->format('d-M-Y') ?? '';
                        $totalChequeValue_ = (float) $sale->total_amount;
                        $chequeReceived_ = $sale->receipts ? (float) $sale->receipts->where('payment_mode', 'Cheque')->sum('amount') : 0;
                        $totalReceivedCheque_ = $sale->receipts ? (float) $sale->receipts->sum('amount') : 0;
                        $chequeBalanceDue_ = (float) $sale->remaining_balance;
                        $collectionPct_ = $totalChequeValue_ > 0 ? ($totalReceivedCheque_ / $totalChequeValue_) * 100 : 0.00;
                        $additionalWork_ = $sale->extraWorks ? (float) $sale->extraWorks->sum('amount') : 0;

                        $expAmtTotal_ = 0.00;
                        if ($sale->saleUnits) {
                            foreach ($sale->saleUnits as $_su) {
                                $expAmtTotal_ += (float) ($_su->unit?->expected_sale_amount ?? 0);
                            }
                        }
                        if ($expAmtTotal_ == 0) {
                            $expAmtTotal_ = (float) ($sale->unit?->expected_sale_amount ?? 0);
                        }
                        $saleAmount_ = (float) ($sale->sale_amount ?? 0);
                        $profitLoss_ = $saleAmount_ - $expAmtTotal_;

                        $totals['cheque_value'] += $totalChequeValue_;
                        $totals['cheque_received'] += $chequeReceived_;
                        $totals['total_received_cheque'] += $totalReceivedCheque_;
                        $totals['cheque_due'] += $chequeBalanceDue_;
                        $totals['additional'] += $additionalWork_;
                        $totals['profit_loss'] += $profitLoss_;

                        $overdueDays_ = $sale->overdue_days;
                        if ($overdueDays_ > 0) {
                            $totals['overdue_sales']++;
                        }

                        $unitsToRender_ = ($sale->saleUnits && $sale->saleUnits->isNotEmpty())
                            ? $sale->saleUnits->values()
                            : collect([null]);

                        $balanceStyle_ = $chequeBalanceDue_ > 0 ? 'background-color: #FEE2E2; color: #991B1B; font-weight: bold;' : '';
                        if ($collectionPct_ >= 100) {
                            $pctStyle_ = 'background-color: #DCFCE7; color: #166534; font-weight: bold;';
                        } elseif ($collectionPct_ >= 50) {
                            $pctStyle_ = 'background-color: #FEF9C3; color: #854D0E; font-weight: bold;';
                        } else {
                            $pctStyle_ = 'background-color: #FEE2E2; color: #991B1B; font-weight: bold;';
                        }
                        $plStyle_ = $profitLoss_ < 0
                            ? 'color: #991B1B; font-weight: bold;'
                            : ($profitLoss_ > 0 ? 'color: #166534; font-weight: bold;' : '');
                        $overdueStyle_ = $overdueDays_ > 0
                            ? 'background-color: #FEE2E2; color: #991B1B; font-weight: bold;'
                            : 'color: #166534; font-weight: bold;';
                    @endphp

                    @foreach($unitsToRender_ as $suIdx => $su)
                        @php
                            $globalRowCounter++;
                            $isFirst_ = ($suIdx === 0);
                            $isPark_ = ($su
                                ? (str_contains(strtolower($su->unit?->unitType?->name ?? ''), 'parking') || str_contains(strtolower($su->unit?->unitType?->category ?? ''), 'parking'))
                                : (str_contains(strtolower($sale->unit?->unitType?->name ?? ''), 'parking') || str_contains(strtolower($sale->unit?->unitType?->category ?? ''), 'parking')));

                            $floorNm_ = $su ? ($su->unit?->floor?->name ?? '') : ($sale->unit?->floor?->name ?? '');
                            $floorD_ = $floorNm_ ? $fmtFlr($floorNm_) : '';

                            $doorRaw_ = $su
                                ? trim(explode(',', $su->unit?->door_no ?? '')[0])
                                : trim(explode(',', $sale->unit?->door_no ?? '')[0]);
                            $unitD_ = $isPark_ ? $doorRaw_ . ' (Parking)' : $doorRaw_;

                            $suArea_ = $isPark_ ? 0 : ($su ? (float) ($su->area_sqft ?? 0) : (float) ($sale->unit?->area_sqft ?? 0));
                            $suExpR_ = $su ? (float) ($su->unit?->expected_rate_per_sqft ?? 0) : 0;
                            $suActR_ = $su ? (float) ($su->rate_per_sqft ?? 0) : 0;
                            $suBase_ = $su ? (float) ($su->base_amount ?? 0) : 0;
                            $suVar_ = ($suExpR_ - $suActR_) * $suArea_;
                            $suGstP_ = $su ? (float) ($su->gst_percentage ?? 0) : 0;
                            $suGstA_ = $su ? (float) ($su->gst_amount ?? 0) : 0;

                            $suParking_ = $isPark_ ? $suBase_ : 0;
                            $suBaseCol_ = $isPark_ ? 0 : $suBase_;

                            $suAdd_ = $isFirst_ ? $additionalWork_ : 0;
                            $suGrand_ = $suBase_ + $suGstA_ + $suAdd_;

                            $totals['area'] += $suArea_;
                            $totals['base_total'] += $suBaseCol_;
                            $totals['variance'] += $suVar_;
                            $totals['gst_amount'] += $suGstA_;
                            $totals['parking'] += $suParking_;
                            $totals['grand_total'] += $suGrand_;

                            if ($suVar_ > 0) {
                                $varStyle_ = 'background-color: #FEE2E2; color: #991B1B;';
                            } elseif ($suVar_ < 0) {
                                $varStyle_ = 'background-color: #DCFCE7; color: #166534;';
                            } else {
                                $varStyle_ = '';
                            }

                            $rowBg_ = ($globalRowCounter % 2 === 0) ? 'background-color: #F8FAFC;' : 'background-color: #FFFFFF;';
                        @endphp
                        <tr style="{{ $rowBg_ }}">
                            {{-- Section 1 --}}
                            <td style="font-weight: bold;">{{ $globalRowCounter }}</td>
                            <td>{{ strtoupper($sale->customer?->name ?? '') }}</td>
                            <td>{{ $isFirst_ ? $bookingDate_ : '' }}</td>
                            <td>{{ $floorD_ }}</td>
                            <td>{{ $unitD_ }}</td>
                            <td>{{ $isFirst_ ? $agreementDate_ : '' }}</td>
                            <td style="font-weight: bold;">{{ ($suArea_ > 0 && !$isPark_) ? number_format($suArea_, 0) : '' }}</td>

                            {{-- Section 2 --}}
                            <td>{{ ($suExpR_ > 0 && !$isPark_) ? number_format($suExpR_, 0) : '' }}</td>
                            <td>{{ ($suActR_ > 0 && !$isPark_) ? number_format($suActR_, 0) : '' }}</td>
                            <td style="font-weight: bold;">{{ $suBaseCol_ > 0 ? number_format($suBaseCol_, 0) : '' }}</td>
                            <td style="font-weight: bold; {{ $varStyle_ }}">{{ ($suVar_ != 0 && !$isPark_) ? number_format(abs($suVar_), 0) : '' }}</td>

                            {{-- Section 3 --}}
                            <td>{{ $suGstP_ > 0 ? number_format($suGstP_, 2) . '%' : '' }}</td>
                            <td>{{ $suGstA_ > 0 ? number_format($suGstA_, 0) : '' }}</td>
                            <td>{{ $suParking_ > 0 ? number_format($suParking_, 0) : '' }}</td>
                            <td>{{ $suAdd_ > 0 ? number_format($suAdd_, 0) : '' }}</td>
                            <td style="font-weight: bold; background-color: #F1F5F9;">{{ $suGrand_ > 0 ? number_format($suGrand_, 0) : '' }}</td>

                            {{-- Section 4 --}}
                            <td style="font-weight: bold; background-color: #DCFCE7;">{{ $isFirst_ ? number_format($totalChequeValue_, 0) : '' }}</td>
                            <td style="font-weight: bold;">{{ $isFirst_ ? number_format($totalReceivedCheque_, 0) : '' }}</td>
                            <td>{{ $isFirst_ ? $receiptDate_ : '' }}</td>
                            <td style="{{ $isFirst_ ? $balanceStyle_ : '' }}">{{ $isFirst_ ? number_format($chequeBalanceDue_, 0) : '' }}</td>
                            <td>{{ $isFirst_ ? $installmentsCount_ : '' }}</td>
                            <td style="font-weight: bold; {{ $isFirst_ ? $pctStyle_ : '' }}">{{ $isFirst_ ? number_format($collectionPct_, 2) . '%' : '' }}</td>
                            <td style="{{ $isFirst_ ? $plStyle_ : '' }}">{{ $isFirst_ ? ($profitLoss_ != 0 ? number_format(abs($profitLoss_), 0) : '0') : '' }}</td>
                            <td style="{{ $isFirst_ ? $overdueStyle_ : '' }}">{{ $isFirst_ ? $overdueDays_ : '' }}</td>
                        </tr>
                    @endforeach
                @endforeach

                @php
                    $overallCollectionPct = $totals['cheque_value'] > 0 ? ($totals['total_received_cheque'] / $totals['cheque_value'] * 100) : 0.00;
                    $profitLossTotalColor = $totals['profit_loss'] < 0 ? '#FEE2E2' : ($totals['profit_loss'] > 0 ? '#DCFCE7' : '#FFFFFF');
                @endphp
                <tr class="totals-row">
                    <td colspan="6">TOTAL SUMMARY</td>
                    <td>{{ number_format($totals['area'], 0) }}</td>
                    <td colspan="2"></td>
                    <td>{{ number_format($totals['base_total'], 0) }}</td>
                    <td>{{ number_format($totals['variance'], 0) }}</td>
                    <td></td>
                    <td>{{ number_format($totals['gst_amount'], 0) }}</td>
                    <td>{{ number_format($totals['parking'], 0) }}</td>
                    <td>{{ number_format($totals['additional'], 0) }}</td>
                    <td>{{ number_format($totals['grand_total'], 0) }}</td>
                    <td>{{ number_format($totals['cheque_value'], 0) }}</td>
                    <td>{{ number_format($totals['total_received_cheque'], 0) }}</td>
                    <td></td>
                    <td>{{ number_format($totals['cheque_due'], 0) }}</td>
                    <td></td>
                    <td>{{ number_format($overallCollectionPct, 2) }}%</td>
                    <td style="color: {{ $profitLossTotalColor }};">{{ number_format($totals['profit_loss'], 0) }}</td>
                    <td style="font-size: 7.2pt;">{{ $totals['overdue_sales'] }} Overdue</td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
