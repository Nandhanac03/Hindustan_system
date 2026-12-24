@extends('pdf.layouts.common')

@push('styles')
<style>
    table.erp-pdf-table thead th {
        font-size: 5.9pt;
        padding: 4.5px 2.5px;
        line-height: 1.2;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.4pt;
        padding: 4px 2.5px;
    }
    table.erp-pdf-table tbody tr.floor-start td {
        border-top: 1.4pt solid #A38C29;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 6.8pt;
        padding: 5.5px 2.5px;
        border-color: #047857;
    }
</style>
@endpush

@section('content')
    @php
        $unitRows = $rows ?? [];
        $tot = $totals ?? [];
        $totalUnits = (int) ($tot['count'] ?? count($unitRows));
        $totalBua = (float) ($tot['bua'] ?? 0);
        $totalCarpet = (float) ($tot['carpet'] ?? 0);
        $totalExpSale = (float) ($tot['expected_sale'] ?? 0);
        $totalSaleAmt = (float) ($tot['sale_amount'] ?? 0);
        $totalDiff = (float) ($tot['difference'] ?? 0);
    @endphp

    @if(empty($unitRows))
        <div class="empty-state">
            No units available for the selected filter criteria.
        </div>
    @else
        <table class="erp-pdf-table">
            <thead>
                <tr>
                    <th width="7.0%">FLOOR</th>
                    <th width="7.5%">FLOOR NO.</th>
                    <th width="6.0%">TYPE</th>
                    <th width="6.5%">DOOR NO</th>
                    <th width="8.5%">BUILT UP AREA (IN SQ FT)</th>
                    <th width="8.5%">CARPET AREA (IN SQ FT)</th>
                    <th width="8.5%">₹ EXPECTED / SQ.FT</th>
                    <th width="10.5%">₹ EXPECTED SALE</th>
                    <th width="8.5%">₹ SALE PER SQ.FT</th>
                    <th width="12.5%">₹ SALE AMOUNT</th>
                    <th width="9.0%">DIFFERENCE</th>
                    <th width="7.0%">STATUS</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $prevFloorKey = null;
                @endphp
                @foreach($unitRows as $idx => $u)
                    @php
                        $floorKey = (string) ($u['floor_group'] ?? $u['floor_no'] ?? '');
                        $isFloorStart = ($floorKey !== $prevFloorKey);
                        $prevFloorKey = $floorKey;

                        $statusRaw = strtolower((string) ($u['status'] ?? 'available'));
                        if ($statusRaw === 'sold') {
                            $badgeCls = 'badge-cancelled';
                        } elseif ($statusRaw === 'available') {
                            $badgeCls = 'badge-active';
                        } elseif ($statusRaw === 'blocked' || $statusRaw === 'booked') {
                            $badgeCls = 'badge-exchanged';
                        } else {
                            $badgeCls = 'badge-default';
                        }
                        $isSold = ($statusRaw === 'sold');
                        $diffNumeric = $u['diff_numeric'] ?? null;
                        $diffColor = ($diffNumeric !== null && (float) $diffNumeric < 0) ? '#DC2626' : '#1E293B';
                    @endphp
                    <tr class="{{ $loop->even ? 'alt-row' : '' }} {{ ($isFloorStart && $idx > 0) ? 'floor-start' : '' }}">
                        <td class="text-center font-bold" style="background-color: #F6F1DF; color: #1E293B;">
                            {{ $isFloorStart ? strtoupper((string) ($u['floor_no'] ?? '')) : '' }}
                        </td>
                        <td class="text-center">{{ $u['floor_no'] ?? '—' }}</td>
                        <td class="text-center">{{ $u['type'] ?? '—' }}</td>
                        <td class="text-center font-bold" style="color: #0F172A;">{{ $u['door_no'] ?? '—' }}</td>
                        <td class="text-center">{{ $u['built_up_area'] ?? 'N/A' }}</td>
                        <td class="text-center">{{ $u['carpet_area'] ?? 'N/A' }}</td>
                        <td class="text-center">{{ $u['expected_rate'] ?? 'N/A' }}</td>
                        <td class="text-center font-bold" style="color: #047857;">{{ $u['expected_sale'] ?? 'N/A' }}</td>
                        <td class="text-center">{{ $u['sale_rate'] ?? 'N/A' }}</td>
                        <td class="text-center font-bold" style="color: {{ $isSold ? '#047857' : '#64748B' }};">
                            {{ $u['sale_amount'] ?? 'N/A' }}
                            @if(!empty($u['customer_name']))
                                <div style="font-size: 5.5pt; color: #065F46; margin-top: 1px;">SOLD TO: {{ strtoupper((string) $u['customer_name']) }}</div>
                            @endif
                        </td>
                        <td class="text-center font-bold" style="color: {{ $diffColor }};">{{ $u['difference'] ?? 'N/A' }}</td>
                        <td class="text-center">
                            <span class="badge {{ $badgeCls }}">{{ ucfirst($statusRaw) }}</span>
                        </td>
                    </tr>
                @endforeach

                <tr class="totals-row">
                    <td colspan="4" class="text-center">TOTAL UNITS: {{ $totalUnits }}</td>
                    <td class="text-center">{{ number_format($totalBua, 0) }} Sq Ft</td>
                    <td class="text-center">{{ number_format($totalCarpet, 0) }} Sq Ft</td>
                    <td></td>
                    <td class="text-center">₹{{ number_format($totalExpSale, 0) }}</td>
                    <td></td>
                    <td class="text-center">₹{{ number_format($totalSaleAmt, 0) }}</td>
                    <td class="text-center">{{ $totalDiff < 0 ? ('₹ -' . number_format(abs($totalDiff), 0)) : ('₹' . number_format($totalDiff, 0)) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @endif
@endsection
