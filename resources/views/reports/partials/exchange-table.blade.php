{{-- Exchange Ledger Table Card --}}
<div class="reports-table-card bg-white rounded-2xl border border-slate-200/90 shadow-md print:border-none print:shadow-none print:mt-4">
    <div class="reports-table-header-box px-6 py-4 bg-slate-50/60 border-b border-slate-200/90 flex items-center justify-between rounded-t-2xl print:px-4 print:py-2.5">
        <div>
            <h4 class="text-xs font-black uppercase tracking-wider text-slate-900">
                Unit Exchange &amp; Transfer Ledger
            </h4>
            <p class="text-[10px] text-slate-500 mt-0.5 font-medium">Verified audit trail of exchanged old units, newly booked replacement units, transferred paid equities, and updated booking statuses.</p>
        </div>
    </div>

    <div class="w-full overflow-x-auto">
        <table id="reportsTable" class="w-full text-xs text-left border-collapse">
            <colgroup class="hidden print:table-column-group">
                <col style="width: 7.5%;" />  {{-- Exchange No. --}}
                <col style="width: 6.5%;" />  {{-- Date --}}
                <col style="width: 14%;" />   {{-- Project --}}
                <col style="width: 14.5%;" /> {{-- Old Unit Details --}}
                <col style="width: 11.5%;" /> {{-- Old Customer --}}
                <col style="width: 14.5%;" /> {{-- New Unit Details --}}
                <col style="width: 11.5%;" /> {{-- New Customer --}}
                <col style="width: 8%;" />    {{-- Equity Applied (Paid) --}}
                <col style="width: 8%;" />    {{-- Contract Value --}}
                <col style="width: 4%;" />    {{-- Status --}}
            </colgroup>
            <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider">
                <tr class="erp-table-header border-b border-white/20">
                    <th rowspan="2" class="px-4 py-3 text-left align-middle border-r border-white/20 whitespace-nowrap">Exchange No.</th>
                    <th rowspan="2" class="px-3 py-3 text-left align-middle border-r border-white/20 whitespace-nowrap">Date</th>
                    <th rowspan="2" class="px-3 py-3 text-left align-middle border-r border-white/20">Project</th>

                    <th colspan="2" class="px-3 py-2 text-center bg-black/20 text-white border-r border-l border-white/20 font-black tracking-wider">
                        Old Unit (Cancelled)
                    </th>

                    <th colspan="2" class="px-3 py-2 text-center bg-black/30 text-white border-r border-white/20 font-black tracking-wider">
                        New Unit (Booked)
                    </th>

                    <th rowspan="2" class="px-3 py-3 text-right align-middle border-r border-white/20 whitespace-nowrap">Equity Applied (Paid)</th>
                    <th rowspan="2" class="px-3 py-3 text-right align-middle border-r border-white/20 whitespace-nowrap">Contract Value</th>
                    <th rowspan="2" class="px-3 py-3 text-center align-middle border-r border-white/20 whitespace-nowrap">Status</th>
                    <th rowspan="2" class="px-3 py-3 text-center align-middle whitespace-nowrap print:hidden">Actions</th>
                </tr>
                <tr class="erp-table-header border-b border-white/20 text-[9.5px]">
                    <th class="px-3 py-1.5 text-left bg-black/20 text-amber-100 border-l border-r border-white/20 font-extrabold uppercase tracking-wider whitespace-nowrap">Unit Details</th>
                    <th class="px-3 py-1.5 text-left bg-black/20 text-amber-100 border-r border-white/20 font-extrabold uppercase tracking-wider whitespace-nowrap">Customer</th>

                    <th class="px-3 py-1.5 text-left bg-black/30 text-amber-100 border-r border-white/20 font-extrabold uppercase tracking-wider whitespace-nowrap">Unit Details</th>
                    <th class="px-3 py-1.5 text-left bg-black/30 text-amber-100 border-r border-white/20 font-extrabold uppercase tracking-wider whitespace-nowrap">Customer</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white font-semibold text-slate-700">
                @forelse($exchangeEntries as $index => $row)
                @php
                    $exLog = $row->statusLogs ? $row->statusLogs->firstWhere('event_type', 'exchanged') : null;
                    $snap = $exLog?->snapshot_data ?? [];
                    $newSale = $row->new_sale ?? null;

                    $formatUnitBlade = function($door, $type = null, $floor = null) {
                        $doorStr = trim((string)($door ?? ''));
                        $typeStr = trim((string)($type ?? ''));
                        $floorStr = trim((string)($floor ?? ''));
                        if ($doorStr === '—') $doorStr = '';
                        if ($floorStr === '—') $floorStr = '';
                        if ($doorStr === '' && $typeStr === '' && $floorStr === '') return '—';
                        if ($floorStr !== '' && is_numeric($floorStr)) $floorStr = 'Floor ' . $floorStr;
                        $res = $doorStr;
                        if ($typeStr !== '') $res .= '(' . $typeStr . ')';
                        if ($floorStr !== '') $res .= ($res !== '' ? ' - ' : '') . $floorStr;
                        return $res ?: '—';
                    };

                    $oldDoor = $snap['old_unit']['door_no'] ?? ($row->unit?->door_no ?? '—');
                    $oldType = $snap['old_unit']['unit_type_name'] ?? ($row->unit?->unitType?->name ?? 'Shop');
                    $oldFloor = $snap['old_unit']['floor_name'] ?? ($row->unit?->floor?->name ?? '—');

                    if (!empty($row->old_unit_details)) {
                        $oldUnitStr = $row->old_unit_details;
                    } elseif ($row->saleUnits && $row->saleUnits->count() > 0) {
                        $oldUnitStr = $row->saleUnits->map(function ($su) use ($formatUnitBlade) {
                            return $formatUnitBlade($su->unit?->door_no, $su->unit?->unitType?->name, $su->unit?->floor?->name);
                        })->filter()->implode(', ');
                    } else {
                        $oldUnitStr = $formatUnitBlade($oldDoor, $oldType, $oldFloor);
                    }

                    if (!empty($row->new_unit_details)) {
                        $newUnitStr = $row->new_unit_details;
                    } else {
                        $newDoor = $newSale?->unit?->door_no ?? ($snap['exchange_meta']['target_door_no'] ?? '—');
                        $newType = $newSale?->unit?->unitType?->name ?? ($newSale?->unit?->type ?? ($snap['exchange_meta']['target_unit_type'] ?? 'Shop'));
                        $newFloor = $newSale?->unit?->floor?->name ?? ($snap['exchange_meta']['target_floor'] ?? '—');
                        $newUnitStr = $formatUnitBlade($newDoor, $newType, $newFloor);
                    }

                    $oldVal = (float)($snap['old_sale']['total_amount'] ?? $row->total_amount ?? 0);
                    $oldDownPayment = (float)($row->old_down_payment ?? 0);
                    $newDownPayment = (float)($row->new_down_payment ?? 0);
                    $paidVal = (float)($row->equity_paid ?? ($oldDownPayment + $newDownPayment));
                    $newVal = (float)($newSale?->total_amount ?? ($row->new_unit_value ?? 0));
                    $netDue = round($newVal - $paidVal, 2);

                    $statusText = 'Fully Settled';
                    if ($netDue > 0) {
                        $statusText = 'PAYABLE BY CUSTOMER';
                    } elseif ($netDue < 0) {
                        $statusText = 'REFUNDABLE TO CUSTOMER';
                    }

                    $archivedMeta = $snap['exchange_meta'] ?? [];
                    $archivedOldSale = $snap['old_sale'] ?? [];
                    $archivedOldUnit = $snap['old_unit'] ?? [];
                    $archivedInstallments = $snap['installments'] ?? [];
                    $archivedReceipts = $snap['receipts'] ?? [];

                    $exchangeModalPayload = [
                        'id' => $row->id,
                        'customer' => [
                            'name' => $row->customer?->name ?? ($snap['customer']['name'] ?? '—'),
                            'phone' => $row->customer?->phone ?? ($snap['customer']['phone'] ?? ''),
                        ],
                        'sale_number' => $row->sale_number,
                        'booking_date' => $row->sale_date ? \Carbon\Carbon::parse($row->sale_date)->format('d M Y') : '',
                        'project' => [
                            'name' => $row->project?->name ?? ($snap['project']['name'] ?? '—'),
                            'code' => $row->project?->code ?? ($snap['project']['code'] ?? ''),
                        ],
                        'unit' => [
                            'door_no' => $oldDoor,
                            'unit_type_name' => $oldType,
                            'floor_name' => $oldFloor,
                        ],
                        'notes' => $archivedMeta['exchange_reason'] ?? ($row->cancellation_reason ?: ($row->notes ?: 'sale')),
                        'old_unit' => [
                            'project_name' => $row->project?->name ?? ($snap['project']['name'] ?? '—'),
                            'unit_details' => $oldUnitStr,
                            'original_value' => $oldVal,
                            'paid_amount' => $oldDownPayment,
                        ],
                        'new_unit' => [
                            'project_name' => $newSale?->project?->name ?? ($row->project?->name ?? '—'),
                            'unit_details' => $newUnitStr,
                            'new_value' => $newVal,
                            'transferred_equity' => $newDownPayment,
                        ],
                        'paid_amount' => $paidVal,
                        'old_down_payment' => $oldDownPayment,
                        'new_down_payment' => $newDownPayment,
                        'net_balance_due' => abs($netDue),
                        'net_due_raw' => $netDue,
                        'status_text' => $statusText,
                        'is_payable' => $netDue > 0,
                        'is_refundable' => $netDue < 0,
                        'has_snapshot' => !empty($snap),
                        'snapshot' => [
                            'archived_at' => $archivedMeta['exchanged_at'] ?? ($row->exchange_date ? \Carbon\Carbon::parse($row->exchange_date)->format('Y-m-d H:i:s') : ''),
                            'old_sale_number' => $archivedOldSale['sale_number'] ?? $row->sale_number,
                            'old_door_no' => $archivedOldUnit['door_no'] ?? $oldDoor,
                            'old_type_and_floor' => trim(($archivedOldUnit['unit_type_name'] ?? $oldType) . ' • ' . ($archivedOldUnit['floor_name'] ?? $oldFloor), ' •'),
                            'old_contract_value' => (float)($archivedOldSale['total_amount'] ?? $oldVal),
                            'total_paid' => $oldDownPayment,
                            'receipts_count' => count($archivedReceipts),
                            'carry_forward' => !empty($archivedMeta['carry_forward']) ? 'YES (EQUITY TRANSFERRED)' : 'No',
                            'processed_by' => $archivedMeta['exchanged_by_user'] ?? 'Owner',
                            'installments' => $archivedInstallments,
                            'receipts' => $archivedReceipts,
                        ]
                    ];
                @endphp
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="hidden" style="display: none;">
                        <script type="application/json" id="exchange-sale-data-{{ $row->id }}">
                            {!! json_encode($exchangeModalPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}
                        </script>
                    </td>

                    <td class="px-4 py-3 font-bold text-primary font-mono text-left whitespace-nowrap">
                        <button type="button" @click.stop="openExchangeModalById({{ $row->id }})"
                                class="text-left font-bold text-primary hover:text-[#a38c29] hover:underline transition-colors inline-flex items-center gap-1.5 cursor-pointer group"
                                title="Click to view full exchange details">
                            <span>{{ $row->exchange_no }}</span>
                            <svg class="w-3 h-3 opacity-40 group-hover:opacity-100 text-[#a38c29] transition-opacity" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </button>
                    </td>

                    <td class="px-3 py-3 text-slate-500 text-left whitespace-nowrap text-[11px] font-sans print-date-col">
                        {{ $row->exchange_date ? \Carbon\Carbon::parse($row->exchange_date)->format('d M Y') : '—' }}
                    </td>

                    <td class="px-3 py-3 text-left text-slate-800 font-bold max-w-[170px] truncate" title="{{ $row->project?->name ?? 'N/A' }}">
                        {{ $row->project?->name ?? '—' }}
                    </td>

                    <td class="px-3 py-3 text-left text-slate-700 bg-amber-50/20 border-l border-slate-100 whitespace-nowrap">
                        {{ $row->old_unit_details ?? '—' }}
                    </td>

                    <td class="px-3 py-3 text-left font-bold text-slate-900 bg-amber-50/20 border-r border-slate-100 whitespace-nowrap">
                        {{ $row->old_customer_name ?? '—' }}
                    </td>

                    <td class="px-3 py-3 text-left text-slate-800 font-semibold bg-emerald-50/15 whitespace-nowrap">
                        {{ $row->new_unit_details ?? '—' }}
                    </td>

                    <td class="px-3 py-3 text-left font-bold text-slate-900 bg-emerald-50/15 border-r border-slate-100 whitespace-nowrap">
                        {{ $row->new_customer_name ?? '—' }}
                    </td>

                    <td class="px-3 py-3 text-right font-mono font-bold text-emerald-700 whitespace-nowrap">
                        <span class="inline-block cursor-help" data-amt-words="{{ (float) ($row->equity_paid ?? $row->transferred_equity ?? 0) }}">₹{{ number_format($row->equity_paid ?? $row->transferred_equity ?? 0, 2) }}</span>
                    </td>

                    <td class="px-3 py-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                        <span class="inline-block cursor-help" data-amt-words="{{ (float) ($row->new_unit_value ?? $row->total_amount ?? 0) }}">₹{{ number_format($row->new_unit_value ?? $row->total_amount ?? 0, 2) }}</span>
                    </td>

                    <td class="px-3 py-3 text-center whitespace-nowrap print-status-col">
                        <span class="px-2.5 py-1 rounded-md text-[9.5px] font-black uppercase bg-blue-50 text-blue-700 border border-blue-200">
                            Exchanged
                        </span>
                    </td>

                    <td class="px-3 py-3 text-center print:hidden whitespace-nowrap">
                        <button type="button" @click.stop="openExchangeModalById({{ $row->id }})"
                                class="w-7 h-7 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29] text-[#a38c29] hover:text-white transition-all inline-flex items-center justify-center shadow-2xs cursor-pointer group"
                                title="View Exchange Details">
                            <svg class="w-3.5 h-3.5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11" class="px-4 py-8 text-center text-slate-400 italic">No unit exchanges registered.</td>
                </tr>
                @endforelse
            </tbody>
            @if($exchangeEntries->total() > 0)
            <tfoot>
                <tr class="bg-slate-100/90 font-black text-slate-900 border-t-2 border-[#a38c29]">
                    <td colspan="7" class="py-3 px-4 text-right uppercase tracking-wider text-[10.5px] text-slate-700 font-bold border-r border-slate-200/40">Grand Totals:</td>
                    <td class="py-3 px-3 text-right font-mono text-xs text-emerald-700 whitespace-nowrap font-black border-r border-slate-200/40">
                        <span class="inline-block cursor-help" data-amt-words="{{ $grandEquityApplied ?? 0 }}">₹{{ number_format($grandEquityApplied ?? 0, 2) }}</span>
                    </td>
                    <td class="py-3 px-3 text-right font-mono text-xs text-slate-900 whitespace-nowrap font-black border-r border-slate-200/40">
                        <span class="inline-block cursor-help" data-amt-words="{{ $grandContractValue ?? 0 }}">₹{{ number_format($grandContractValue ?? 0, 2) }}</span>
                    </td>
                    <td class="py-3 px-3 border-r border-slate-200/40 print:border-none"></td>
                    <td class="py-3 px-3 print:hidden"></td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>

    {{-- Treasury-Style Pagination Footer (Zero Reload AJAX) --}}
    @if($exchangeEntries->total() > 0)
    @php
        $curPage = $exchangeEntries->currentPage();
        $lastPage = $exchangeEntries->lastPage();
        $pageNums = [];
        if ($lastPage <= 7) {
            for ($pi = 1; $pi <= $lastPage; $pi++) { $pageNums[] = $pi; }
        } else {
            if ($curPage <= 4) {
                for ($pi = 1; $pi <= 5; $pi++) { $pageNums[] = $pi; }
                $pageNums[] = '...';
                $pageNums[] = $lastPage;
            } elseif ($curPage >= $lastPage - 3) {
                $pageNums[] = 1;
                $pageNums[] = '...';
                for ($pi = $lastPage - 4; $pi <= $lastPage; $pi++) { $pageNums[] = $pi; }
            } else {
                $pageNums[] = 1;
                $pageNums[] = '...';
                for ($pi = $curPage - 1; $pi <= $curPage + 1; $pi++) { $pageNums[] = $pi; }
                $pageNums[] = '...';
                $pageNums[] = $lastPage;
            }
        }
        $activePerPage = $perPageKey ?? (string) request('per_page', '10');
    @endphp
    <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl print:hidden">
        {{-- Left: Entries Info --}}
        <div class="flex flex-wrap items-center gap-3">
            <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                <span>
                    Showing
                    <span class="font-black text-slate-900 font-mono">{{ $exchangeEntries->firstItem() ?? 0 }}</span>
                    –
                    <span class="font-black text-slate-900 font-mono">{{ $exchangeEntries->lastItem() ?? 0 }}</span>
                    of
                    <span class="font-black text-[#8a7522] font-mono">{{ $exchangeEntries->total() }}</span>
                    exchanges
                </span>
            </div>
        </div>

        {{-- Right: Custom Gold Rows-Per-Page Dropdown + Pill Pagination Controls --}}
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative flex items-center gap-2 text-[11px] font-bold text-slate-600" x-data="{ perPageOpen: false }" @click.outside="perPageOpen = false">
                <span class="text-[10px] uppercase tracking-wider text-slate-400 font-extrabold">Rows</span>
                <button type="button"
                        @click="perPageOpen = !perPageOpen"
                        aria-label="Rows per page"
                        class="h-8 min-w-[82px] px-3 bg-white border rounded-xl text-xs font-extrabold text-slate-800 flex items-center justify-between gap-2 shadow-2xs transition cursor-pointer"
                        :class="perPageOpen ? 'border-[#a38c29] ring-2 ring-[#a38c29]/15 text-[#8a7522]' : 'border-slate-200 hover:border-[#a38c29]/60'">
                    <span class="font-mono">{{ $activePerPage === 'all' ? 'All' : $activePerPage }}</span>
                    <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0" :class="perPageOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="perPageOpen"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                     style="display: none; bottom: calc(100% + 8px); right: 0;"
                     class="absolute w-36 bg-white rounded-2xl border border-[#a38c29]/30 shadow-xl py-1.5 z-50">
                    <div class="px-3 py-1 text-[9px] font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 mb-1">
                        Rows / Page
                    </div>
                    @foreach(['10' => '10 rows', '25' => '25 rows', '50' => '50 rows', '100' => '100 rows', '250' => '250 rows', 'all' => 'All rows'] as $optVal => $optLabel)
                        <button type="button"
                                @click.prevent="perPageOpen = false; exchangeChangePerPage('{{ $optVal }}')"
                                class="w-full px-3 py-2 text-left text-xs flex items-center justify-between transition cursor-pointer {{ (string)$activePerPage === (string)$optVal ? 'bg-amber-50/90 text-[#8a7522] font-black' : 'text-slate-700 font-semibold hover:bg-slate-50' }}">
                            <span>{{ $optLabel }}</span>
                            @if((string)$activePerPage === (string)$optVal)
                                <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="inline-flex items-center gap-1 p-1 bg-white rounded-xl border border-slate-200/90 shadow-2xs">
                @if($exchangeEntries->onFirstPage())
                    <span class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 inline-flex items-center gap-1 opacity-40 cursor-not-allowed">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        <span>Prev</span>
                    </span>
                @else
                    <button type="button" @click.prevent="exchangeGoToPage({{ $curPage - 1 }})"
                            class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        <span>Prev</span>
                    </button>
                @endif

                <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                @foreach($pageNums as $p)
                    @if($p === '...')
                        <span class="px-2 py-1 text-xs text-slate-400 font-bold select-none">...</span>
                    @elseif((int)$p === (int)$curPage)
                        <span class="min-w-[28px] h-7 px-2 rounded-lg text-xs font-mono inline-flex items-center justify-center bg-gradient-to-r from-[#a38c29] to-[#8a7522] text-white font-black shadow-sm shadow-[#a38c29]/30">{{ $p }}</span>
                    @else
                        <button type="button" @click.prevent="exchangeGoToPage({{ $p }})"
                                class="min-w-[28px] h-7 px-2 rounded-lg text-xs font-mono inline-flex items-center justify-center text-slate-600 font-bold hover:bg-amber-50/80 hover:text-[#8a7522] transition cursor-pointer">{{ $p }}</button>
                    @endif
                @endforeach

                <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                @if($exchangeEntries->hasMorePages())
                    <button type="button" @click.prevent="exchangeGoToPage({{ $curPage + 1 }})"
                            class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition cursor-pointer">
                        <span>Next</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </button>
                @else
                    <span class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 inline-flex items-center gap-1 opacity-40 cursor-not-allowed">
                        <span>Next</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </span>
                @endif
            </div>
        </div>
    </div>
    @endif
</div>

<div class="hidden" style="display: none;">
    <table id="exchangeExcelTable" border="1" style="border-collapse: collapse; font-family: 'Calibri', 'Aptos', sans-serif; font-size: 10pt; border: 2.0pt solid #1e293b;">
        <colgroup>
            <col width="60" style="width: 45pt;" />
            <col width="140" style="width: 105pt;" />
            <col width="120" style="width: 90pt;" />
            <col width="220" style="width: 165pt;" />
            <col width="220" style="width: 165pt;" />
            <col width="180" style="width: 135pt;" />
            <col width="220" style="width: 165pt;" />
            <col width="180" style="width: 135pt;" />
            <col width="180" style="width: 135pt;" />
            <col width="180" style="width: 135pt;" />
            <col width="120" style="width: 90pt;" />
        </colgroup>
        <thead>
            <tr height="20" style="height: 20pt;" data-no-border="true">
                <th colspan="11" style="background-color: #ffffff; border: none;"></th>
            </tr>
            <tr height="30" style="height: 30pt;">
                <th colspan="11" bgcolor="#2C3E50" style="background-color: #2C3E50; color: #ffffff; font-weight: bold; font-size: 14pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">
                    {{ strtoupper($projects->firstWhere('id', request('project_id'))?->name ?? ($projects->first()?->name ?? 'ALL PROJECTS')) }} - UNIT EXCHANGE REPORT
                </th>
            </tr>
            <tr height="25" style="height: 25pt;">
                <th colspan="11" bgcolor="#007398" style="background-color: #007398; color: #ffffff; font-weight: bold; font-size: 11pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">
                    Unit Transfer &amp; Exchange Audit
                </th>
            </tr>
            <tr height="25" style="height: 25pt;">
                <th colspan="11" bgcolor="#006039" style="background-color: #006039; color: #ffffff; font-weight: bold; font-size: 11pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">
                    TRANSACTION DETAILS
                </th>
            </tr>
            <tr height="15" style="height: 15pt;" data-no-border="true">
                <th colspan="11" style="background-color: #ffffff; border: none;"></th>
            </tr>
            <tr height="30" style="height: 30pt;">
                <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">SL No</th>
                <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Exchange No.</th>
                <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Date</th>
                <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Project</th>
                <th bgcolor="#8f7a23" style="background-color: #8f7a23; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Old Unit Details</th>
                <th bgcolor="#8f7a23" style="background-color: #8f7a23; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Old Customer</th>
                <th bgcolor="#84711f" style="background-color: #84711f; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">New Unit Details</th>
                <th bgcolor="#84711f" style="background-color: #84711f; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">New Customer</th>
                <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Equity Applied (Paid) (₹)</th>
                <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Contract Value (₹)</th>
                <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Status</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalEquity = 0;
                $totalContract = 0;
            @endphp
            @foreach($exchangeEntries as $index => $row)
                @php
                    $totalEquity += (float)($row->equity_paid ?? $row->transferred_equity ?? 0);
                    $totalContract += (float)($row->new_unit_value ?? $row->total_amount ?? 0);
                    $bgColor = $loop->iteration % 2 == 0 ? '#FFFFFF' : '#F0F8FF';
                @endphp
                <tr height="25" style="height: 25pt;">
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; color: #000000;">{{ $loop->iteration }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; font-weight: bold; color: #000000;">{{ $row->exchange_no }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; mso-number-format:'yyyy-mm-dd'; color: #000000;">{{ $row->exchange_date ? \Carbon\Carbon::parse($row->exchange_date)->format('Y-m-d') : '' }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; color: #000000;">{{ $row->project?->name ?? '—' }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; color: #000000;">{{ $row->old_unit_details ?? '—' }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; font-weight: bold; color: #000000;">{{ $row->old_customer_name ?? '—' }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; color: #000000;">{{ $row->new_unit_details ?? '—' }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; font-weight: bold; color: #000000;">{{ $row->new_customer_name ?? '—' }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; font-weight: bold; mso-number-format:'\#\,\#\#0\.00'; color: #008000;">{{ $row->equity_paid ?? $row->transferred_equity ?? 0 }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; font-weight: bold; mso-number-format:'\#\,\#\#0\.00'; color: #000000;">{{ $row->new_unit_value ?? $row->total_amount ?? 0 }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; font-weight: bold; color: #1d4ed8;">Exchanged</td>
                </tr>
            @endforeach
        </tbody>
        @if(count($exchangeEntries) > 0)
        <tfoot>
            <tr height="36" style="height: 36pt; font-weight: bold; color: #ffffff;">
                <td colspan="8" bgcolor="#2C3E50" style="background-color: #2C3E50; color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #475569; font-size: 13pt; font-family: 'Calibri', 'Aptos', sans-serif;">TOTAL EXCHANGE EQUITY</td>
                <td bgcolor="#2C3E50" style="background-color: #2C3E50; color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #475569; font-size: 13pt; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format:'\#\,\#\#0\.00';">{{ $totalEquity }}</td>
                <td bgcolor="#2C3E50" style="background-color: #2C3E50; color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #475569; font-size: 13pt; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format:'\#\,\#\#0\.00';">{{ $totalContract }}</td>
                <td bgcolor="#2C3E50" style="background-color: #2C3E50; border: 1px solid #475569; font-size: 13pt; font-family: 'Calibri', 'Aptos', sans-serif;"></td>
            </tr>
        </tfoot>
        @endif
    </table>
</div>
