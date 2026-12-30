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
        margin-bottom: 7px;
    }
    table.kpi-strip td {
        border: 0.6pt solid #CBD5E1;
        background-color: #FAF8F2;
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
        font-size: 9pt;
        font-weight: bold;
        margin-top: 2px;
        color: #0F172A;
    }
    table.legend-strip {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 6px;
    }
    table.legend-strip td {
        font-size: 6.3pt;
        font-weight: bold;
        color: #475569;
        text-transform: uppercase;
        vertical-align: middle;
        padding: 2px 0;
    }
    .legend-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 2px;
    }
    .sec-title {
        font-size: 7.4pt;
        font-weight: bold;
        color: #17365D;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin: 6px 0 4px 0;
        padding-bottom: 2px;
        border-bottom: 1pt solid #A38C29;
    }
    table.matrix-grid {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        margin-bottom: 10px;
    }
    table.matrix-grid thead th {
        background-color: #A38C29;
        color: #FFFFFF;
        font-size: 6.2pt;
        font-weight: bold;
        text-transform: uppercase;
        padding: 4.5px 3px;
        border: 0.7pt solid #8A7522;
        text-align: center;
    }
    table.matrix-grid tbody td {
        border: 0.6pt solid #E2E8F0;
        padding: 3px;
        vertical-align: middle;
        text-align: center;
    }
    table.matrix-grid tbody tr.floor-break td {
        border-top: 1.2pt solid #A38C29;
    }
    .floor-cell {
        background-color: #FAF8F2;
        border-left: 1.5pt solid #A38C29 !important;
        border-right: 1.2pt solid #A38C29 !important;
        text-align: left !important;
        padding: 4px 6px !important;
    }
    .floor-name {
        font-size: 6.7pt;
        font-weight: bold;
        color: #0F172A;
        text-transform: uppercase;
    }
    .floor-meta {
        font-size: 5.7pt;
        color: #64748B;
        font-weight: bold;
        margin-top: 1px;
    }
    table.unit-tile {
        width: 100%;
        border-collapse: collapse;
    }
    table.unit-tile td {
        border: none !important;
        padding: 3.5px 3px !important;
        text-align: center;
        border-radius: 3px;
    }
    .tile-door {
        font-size: 6.6pt;
        font-weight: bold;
        text-transform: uppercase;
        line-height: 1.15;
    }
    .tile-type {
        font-size: 5.5pt;
        font-weight: bold;
        line-height: 1.15;
        margin-top: 1px;
    }
    .tile-sub {
        font-size: 5.1pt;
        line-height: 1.1;
        margin-top: 1px;
    }
    .tile-available { background-color: #10B981; color: #FFFFFF; }
    .tile-blocked { background-color: #F59E0B; color: #FFFFFF; }
    .tile-sold { background-color: #E11D48; color: #FFFFFF; }
    .tile-booked { background-color: #4F46E5; color: #FFFFFF; }
    .tile-parking { background-color: #0B1E36; color: #FFFFFF; }
    .tile-muted { background-color: #F1F5F9; color: #94A3B8; border: 0.6pt dashed #CBD5E1 !important; }
    .tile-empty { background-color: #F8FAFC; color: #CBD5E1; font-size: 6pt; padding: 6px 2px; border: 0.5pt dashed #E2E8F0; }

    table.erp-pdf-table thead th {
        font-size: 5.8pt;
        padding: 4.5px 2.5px;
        line-height: 1.2;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.2pt;
        padding: 4px 2.5px;
    }
    table.erp-pdf-table tbody tr.floor-start td {
        border-top: 1.2pt solid #A38C29;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.6pt;
        padding: 5px 2.5px;
        border-color: #047857;
    }
</style>
@endpush

@section('content')
    @php
        $counts = $summaryCounts ?? [];
        $totalUnits = (int) ($counts['total'] ?? 0);
        $availableCnt = (int) ($counts['available'] ?? 0);
        $blockedCnt = (int) ($counts['blocked'] ?? 0);
        $soldCnt = (int) ($counts['sold'] ?? 0);
        $parkingCnt = (int) ($counts['parking'] ?? 0);
        $parkingSoldCnt = (int) ($counts['parking_sold'] ?? 0);

        $activeFilter = strtolower((string) ($selectedStatus ?? ''));
        $floorsList = $combinedFloors ?? [];
        $colsPerRow = max(1, min((int) ($maxGridCols ?? 0), 10));
        $floorColWidthPct = 15;
        $slotColWidthPct = round((100 - $floorColWidthPct) / $colsPerRow, 2);

        $fmtArea = fn ($v) => ($v !== null && $v !== '') ? number_format((float) $v, 0) . ' Sq Ft' : 'N/A';
        $fmtMoney = function ($v) {
            if ($v === null || $v === '') {
                return 'N/A';
            }
            $n = (float) $v;
            return $n < 0 ? ('₹ -' . number_format(abs($n), 0)) : ('₹' . number_format($n, 0));
        };
    @endphp

    <table class="meta-strip">
        <tr>
            <td width="30%">
                <span class="meta-lbl">Project:</span>
                <span class="meta-val">{{ $projectName ?? 'All Projects' }}</span>
            </td>
            <td width="22%">
                <span class="meta-lbl">Status Filter:</span>
                <span class="meta-val">{{ $statusLabel ?? 'All Statuses' }}</span>
            </td>
            <td width="26%">
                <span class="meta-lbl">Matching Units:</span>
                <span class="meta-val">
                    {{ count($detailUnits ?? []) }}
                    @if(!empty($selectedCustomerNames))
                        ({{ implode(', ', $selectedCustomerNames) }})
                    @endif
                </span>
            </td>
            <td width="22%">
                <span class="meta-lbl">Generated On:</span>
                <span class="meta-val">{{ now('Asia/Kolkata')->format('d M Y, h:i A') }}</span>
            </td>
        </tr>
    </table>

    <table class="kpi-strip">
        <tr>
            <td width="20%">
                <div class="kpi-lbl">Total Units</div>
                <div class="kpi-val" style="color: #0F172A;">{{ $totalUnits }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Available</div>
                <div class="kpi-val" style="color: #047857;">{{ $availableCnt }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Blocked</div>
                <div class="kpi-val" style="color: #B45309;">{{ $blockedCnt }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Sold</div>
                <div class="kpi-val" style="color: #BE123C;">{{ $soldCnt }}</div>
            </td>
            <td width="20%">
                <div class="kpi-lbl">Parking</div>
                <div class="kpi-val" style="color: #0B1E36;">
                    {{ $parkingCnt }}
                    <span style="font-size: 6.5pt; color: #64748B; font-weight: normal;">({{ $parkingSoldCnt }} sold)</span>
                </div>
            </td>
        </tr>
    </table>

    <table class="legend-strip">
        <tr>
            <td width="55%">
                <span class="sec-title" style="border: none; margin: 0; padding: 0;">Floor Matrix — Unit Availability Grid</span>
            </td>
            <td width="45%" class="text-right">
                <span style="color: #047857;">&#9632; AVAILABLE</span>
                &nbsp;&nbsp;
                <span style="color: #D97706;">&#9632; BLOCKED</span>
                &nbsp;&nbsp;
                <span style="color: #E11D48;">&#9632; SOLD</span>
                &nbsp;&nbsp;
                <span style="color: #0B1E36;">&#9632; PARKING</span>
            </td>
        </tr>
    </table>

    @if(empty($floorsList) || ($maxGridCols ?? 0) === 0)
        <div class="empty-state">
            No unit matrix data available for the selected project/filter criteria.
        </div>
    @else
        <table class="matrix-grid">
            <thead>
                <tr>
                    <th width="{{ $floorColWidthPct }}%" class="text-left" style="padding-left: 6px;">Floor / Unit</th>
                    @for($i = 1; $i <= $colsPerRow; $i++)
                        <th width="{{ $slotColWidthPct }}%">{{ $i }}</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @foreach($floorsList as $row)
                    @php
                        $rowUnits = $row['units'] ?? collect();
                        $isParkingRow = (bool) ($row['is_parking_row'] ?? false);
                        $chunks = $rowUnits->isNotEmpty() ? $rowUnits->chunk($colsPerRow) : collect([collect()]);
                    @endphp
                    @foreach($chunks as $chunkIdx => $chunk)
                        <tr class="{{ $chunkIdx === 0 && !$loop->parent->first ? 'floor-break' : '' }}">
                            <td class="floor-cell">
                                <div class="floor-name">
                                    {{ $row['display_name'] }}
                                    @if($chunkIdx > 0)
                                        <span style="font-size: 5.5pt; color: #64748B;">(cont.)</span>
                                    @endif
                                </div>
                                <div class="floor-meta">
                                    {{ $rowUnits->count() }} {{ $isParkingRow ? 'Slot(s)' : 'Unit(s)' }}
                                </div>
                            </td>
                            @php $chunkValues = $chunk->values(); @endphp
                            @for($colIdx = 0; $colIdx < $colsPerRow; $colIdx++)
                                <td>
                                    @if($colIdx < $chunkValues->count())
                                        @php
                                            $unit = $chunkValues[$colIdx];
                                            $uStatus = strtolower((string) ($unit->status ?? 'available'));
                                            $typeName = (string) ($unit->unitType?->name ?? '');
                                            $isParkingUnit = $isParkingRow
                                                || ($typeName !== '' && stripos($typeName, 'park') !== false)
                                                || stripos((string) $unit->door_no, 'P') === 0;

                                            $matchesStatus = ($activeFilter === '' || $uStatus === $activeFilter);

                                            if (!$matchesStatus) {
                                                $tileClass = 'tile-muted';
                                            } elseif ($uStatus === 'sold') {
                                                $tileClass = 'tile-sold';
                                            } elseif ($uStatus === 'blocked') {
                                                $tileClass = 'tile-blocked';
                                            } elseif ($uStatus === 'booked') {
                                                $tileClass = 'tile-booked';
                                            } elseif ($isParkingUnit) {
                                                $tileClass = 'tile-parking';
                                            } else {
                                                $tileClass = 'tile-available';
                                            }

                                            $displayType = $isParkingRow
                                                ? 'Parking'
                                                : ($typeName !== '' ? (strtolower($typeName) === 'flat' ? 'Apartment' : ucfirst($typeName)) : 'N/A');

                                            $custName = '';
                                            if ($uStatus === 'sold') {
                                                $activeSale = $unit->sale;
                                                if (!$activeSale && $unit->saleUnits && $unit->saleUnits->isNotEmpty()) {
                                                    $asu = $unit->saleUnits->first(fn ($su) => $su->sale && $su->sale->status === 'active');
                                                    $activeSale = $asu?->sale;
                                                }
                                                $custName = (string) ($activeSale?->customer?->name ?? '');
                                            }
                                            $subLabel = $custName !== ''
                                                ? \Illuminate\Support\Str::limit(strtoupper($custName), 14, '..')
                                                : ($unit->built_up_area && !$isParkingUnit ? number_format((float) $unit->built_up_area, 0) . ' sq.ft' : ucfirst($uStatus));
                                        @endphp
                                        <table class="unit-tile">
                                            <tr>
                                                <td class="{{ $tileClass }}">
                                                    <div class="tile-door">{{ $unit->door_no }}</div>
                                                    <div class="tile-type">{{ $displayType }}</div>
                                                    <div class="tile-sub">{{ $subLabel }}</div>
                                                </td>
                                            </tr>
                                        </table>
                                    @else
                                        <div class="tile-empty">&mdash;</div>
                                    @endif
                                </td>
                            @endfor
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="sec-title">
        Detailed Unit Availability Schedule ({{ count($detailUnits ?? []) }} {{ count($detailUnits ?? []) === 1 ? 'Unit' : 'Units' }})
    </div>

    @if(empty($detailUnits) || count($detailUnits) === 0)
        <div class="empty-state">
            No units match the selected filter criteria.
        </div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="7.5%">FLOOR</th>
                    <th width="7.5%">FLOOR NO.</th>
                    <th width="6.5%">TYPE</th>
                    <th width="6.5%">DOOR NO</th>
                    <th width="8.5%">BUILT UP AREA</th>
                    <th width="8.0%">CARPET AREA</th>
                    <th width="8.0%">₹ EXPECTED / SQ.FT</th>
                    <th width="10.0%">₹ EXPECTED SALE</th>
                    <th width="8.0%">₹ SALE / SQ.FT</th>
                    <th width="13.5%">₹ SALE AMOUNT</th>
                    <th width="9.0%">DIFFERENCE</th>
                    <th width="7.0%">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $prevFloorKey = null;
                    $buaSum = 0.0;
                    $carpetSum = 0.0;
                    $expSaleSum = 0.0;
                    $saleAmtSum = 0.0;
                    $diffSum = 0.0;
                @endphp
                @foreach($detailUnits as $idx => $u)
                    @php
                        $floorKey = (string) ($u->floor_id ?? $u->floor?->name ?? '');
                        $isFloorStart = ($floorKey !== $prevFloorKey);
                        $prevFloorKey = $floorKey;

                        $typeName = (string) ($u->unitType?->name ?? '');
                        $typeCat = (string) ($u->unitType?->category ?? '');
                        $isPark = stripos($typeName, 'parking') !== false || stripos($typeCat, 'parking') !== false;
                        $statusRaw = strtolower((string) ($u->status ?? 'available'));
                        $isSold = ($statusRaw === 'sold');

                        $activeSale = $u->sale;
                        if (!$activeSale && $u->saleUnits && $u->saleUnits->isNotEmpty()) {
                            $asu = $u->saleUnits->first(fn ($su) => $su->sale && $su->sale->status === 'active');
                            $activeSale = $asu?->sale;
                        }

                        $unitSaleVal = $u->sale_amount;
                        if ($isPark) {
                            if ((!$unitSaleVal || (float) $unitSaleVal <= 0) && $u->saleUnits && $u->saleUnits->isNotEmpty()) {
                                $su = $u->saleUnits->first(fn ($s) => $activeSale && $s->sale_id === $activeSale->id);
                                if ($su && $su->line_total) {
                                    $unitSaleVal = $su->line_total;
                                }
                            }
                        } elseif ($isSold && $activeSale && $activeSale->total_amount !== null) {
                            $unitSaleVal = $activeSale->total_amount;
                        }

                        $diffVal = ($isSold && $u->expected_sale_amount !== null && $unitSaleVal !== null)
                            ? ((float) $u->expected_sale_amount - (float) $unitSaleVal)
                            : $u->difference;

                        if (!$isPark) {
                            $buaSum += (float) ($u->built_up_area ?? 0);
                            $carpetSum += (float) ($u->carpet_area ?? 0);
                        }
                        $expSaleSum += (float) ($u->expected_sale_amount ?? 0);
                        $saleAmtSum += (float) ($unitSaleVal ?? 0);
                        if ($diffVal !== null) {
                            $diffSum += (float) $diffVal;
                        }

                        if ($statusRaw === 'sold') {
                            $badgeCls = 'badge-cancelled';
                        } elseif ($statusRaw === 'available') {
                            $badgeCls = 'badge-active';
                        } elseif ($statusRaw === 'blocked' || $statusRaw === 'booked') {
                            $badgeCls = 'badge-exchanged';
                        } else {
                            $badgeCls = 'badge-default';
                        }
                        $diffColor = ($diffVal !== null && (float) $diffVal < 0) ? '#DC2626' : '#1E293B';
                        $customerName = ($isSold && $activeSale?->customer?->name) ? $activeSale->customer->name : '';
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }} {{ ($isFloorStart && $idx > 0) ? 'floor-start' : '' }}">
                        <td class="text-center font-bold" style="background-color: #F6F1DF; color: #1E293B;">
                            {{ $isFloorStart ? strtoupper((string) ($u->floor?->name ?? '')) : '' }}
                        </td>
                        <td class="text-center">{{ $u->floor?->name ?? 'Ground Floor' }}</td>
                        <td class="text-center">{{ $typeName !== '' ? $typeName : '—' }}</td>
                        <td class="text-center font-bold" style="color: #0F172A;">{{ $u->door_no ?? '—' }}</td>
                        <td class="text-center">{{ $fmtArea($u->built_up_area) }}</td>
                        <td class="text-center">{{ $fmtArea($u->carpet_area) }}</td>
                        <td class="text-center">{{ $isPark ? 'N/A' : $fmtMoney($u->expected_rate_per_sqft) }}</td>
                        <td class="text-center font-bold" style="color: #047857;">{{ $fmtMoney($u->expected_sale_amount) }}</td>
                        <td class="text-center">{{ $isPark ? 'N/A' : ($u->sale_rate_per_sqft ? $fmtMoney($u->sale_rate_per_sqft) : 'N/A') }}</td>
                        <td class="text-center font-bold" style="color: {{ $isSold ? '#047857' : '#64748B' }};">
                            {{ $unitSaleVal ? $fmtMoney($unitSaleVal) : 'N/A' }}
                            @if($customerName !== '')
                                <div style="font-size: 5.3pt; color: #065F46; margin-top: 1px;">SOLD TO: {{ strtoupper($customerName) }}</div>
                            @endif
                        </td>
                        <td class="text-center font-bold" style="color: {{ $diffColor }};">{{ $fmtMoney($diffVal) }}</td>
                        <td class="text-center">
                            <span class="badge {{ $badgeCls }}">{{ ucfirst($statusRaw) }}</span>
                        </td>
                    </tr>
                @endforeach

                <tr class="totals-row">
                    <td colspan="4" class="text-center">TOTAL UNITS: {{ count($detailUnits) }}</td>
                    <td class="text-center">{{ number_format($buaSum, 0) }} Sq Ft</td>
                    <td class="text-center">{{ number_format($carpetSum, 0) }} Sq Ft</td>
                    <td></td>
                    <td class="text-center">₹{{ number_format($expSaleSum, 0) }}</td>
                    <td></td>
                    <td class="text-center">₹{{ number_format($saleAmtSum, 0) }}</td>
                    <td class="text-center">{{ $diffSum < 0 ? ('₹ -' . number_format(abs($diffSum), 0)) : ('₹' . number_format($diffSum, 0)) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
