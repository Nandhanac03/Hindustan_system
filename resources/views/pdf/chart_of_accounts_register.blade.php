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
    table.erp-pdf-table thead th {
        font-size: 6.4pt;
        padding: 5px 4px;
        background-color: #A38C29;
        border-color: #8A7522;
    }
    table.erp-pdf-table tbody td {
        font-size: 6.8pt;
        padding: 4.5px 4px;
    }
    table.erp-pdf-table tbody tr.totals-row td {
        background-color: #0B3B2E;
        color: #FFFFFF;
        font-size: 7pt;
        padding: 5.5px 4px;
        border-color: #047857;
        white-space: nowrap;
    }
</style>
@endpush

@section('content')
    @php
        $entries = is_array($rows ?? null) ? $rows : collect($rows ?? [])->toArray();
        $entryCount = count($entries);
    @endphp

    <table class="kpi-strip">
        <tr>
            <td width="16.66%">
                <div class="kpi-lbl">Total Accounts</div>
                <div class="kpi-val" style="color: #17365D;">{{ $entryCount }}</div>
            </td>
            <td width="16.67%">
                <div class="kpi-lbl">Assets</div>
                <div class="kpi-val" style="color: #1D4ED8;">{{ (int) ($typeCounts['ASSET'] ?? 0) }}</div>
            </td>
            <td width="16.67%">
                <div class="kpi-lbl">Liabilities</div>
                <div class="kpi-val" style="color: #B45309;">{{ (int) ($typeCounts['LIABILITY'] ?? 0) }}</div>
            </td>
            <td width="16.67%">
                <div class="kpi-lbl">Revenue</div>
                <div class="kpi-val" style="color: #047857;">{{ (int) ($typeCounts['REVENUE'] ?? 0) }}</div>
            </td>
            <td width="16.67%">
                <div class="kpi-lbl">Expenses</div>
                <div class="kpi-val" style="color: #B91C1C;">{{ (int) ($typeCounts['EXPENSE'] ?? 0) }}</div>
            </td>
            <td width="16.66%">
                <div class="kpi-lbl">Equity</div>
                <div class="kpi-val" style="color: #7E22CE;">{{ (int) ($typeCounts['EQUITY'] ?? 0) }}</div>
            </td>
        </tr>
    </table>

    <table class="erp-pdf-table">
        <thead>
            <tr>
                <th width="6%">SL NO</th>
                <th width="14%">ACCOUNT CODE</th>
                <th width="40%">ACCOUNT NAME</th>
                <th width="14%">ACCOUNT TYPE</th>
                <th width="12%">STATUS</th>
                <th width="14%">LOCK STATUS</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $index => $acc)
                @php
                    $accType = strtoupper((string) ($acc['account_type'] ?? 'ASSET'));
                    $isActive = (bool) ($acc['is_active'] ?? true);
                    $isLocked = (bool) ($acc['is_locked'] ?? false);

                    $typeStyle = match ($accType) {
                        'ASSET' => 'background-color:#DBEAFE;color:#1D4ED8;',
                        'LIABILITY' => 'background-color:#FEF3C7;color:#B45309;',
                        'REVENUE' => 'background-color:#DCFCE7;color:#047857;',
                        'EXPENSE' => 'background-color:#FEE2E2;color:#B91C1C;',
                        'EQUITY' => 'background-color:#F3E8FF;color:#7E22CE;',
                        default => 'background-color:#F1F5F9;color:#475569;',
                    };
                @endphp
                <tr class="{{ $index % 2 === 1 ? 'alt-row' : '' }}">
                    <td class="text-center font-bold">{{ $index + 1 }}</td>
                    <td class="text-center font-bold" style="color: #8A7522;">{{ $acc['account_code'] ?? '—' }}</td>
                    <td class="text-left font-bold" style="color: #0F172A;">{{ $acc['account_name'] ?? '—' }}</td>
                    <td class="text-center">
                        <span class="badge" style="{{ $typeStyle }}">{{ $accType }}</span>
                    </td>
                    <td class="text-center">
                        <span class="badge {{ $isActive ? 'badge-active' : 'badge-default' }}">{{ $isActive ? 'ACTIVE' : 'INACTIVE' }}</span>
                    </td>
                    <td class="text-center" style="color: {{ $isLocked ? '#B45309' : '#334155' }}; font-weight: {{ $isLocked ? 'bold' : 'normal' }};">
                        {{ $isLocked ? 'Historical (Locked)' : 'Editable' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="empty-state">No Chart of Accounts records found matching the selected filters.</td>
                </tr>
            @endforelse

            @if($entryCount > 0)
                <tr class="totals-row">
                    <td colspan="6" class="text-center">
                        TOTAL CHART OF ACCOUNTS HEADS: {{ $entryCount }} {{ $entryCount === 1 ? 'ACCOUNT' : 'ACCOUNTS' }}
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
@endsection
