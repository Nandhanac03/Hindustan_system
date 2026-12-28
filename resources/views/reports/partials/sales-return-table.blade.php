{{-- Sales Cancellation Table Card --}}
<div class="reports-table-card bg-white rounded-2xl border border-slate-200/90 shadow-md print:border-none print:shadow-none">
    <div class="px-6 py-4 bg-slate-50/60 border-b border-slate-200/90 flex items-center justify-between rounded-t-2xl print:px-4 print:py-2.5">
        <div>
            <h4 class="text-xs font-black uppercase tracking-wider text-slate-900">
                Chronological Sales Cancellation &amp; Refund Ledger
            </h4>
            <p class="text-[10px] text-slate-500 mt-0.5 font-medium">Verified audit trail of cancelled or returned units, cancellation fees, and refund liabilities.</p>
        </div>
    </div>

    <div class="w-full overflow-x-auto">
        <table id="reportsTable" class="w-full text-xs text-left border-collapse">
            <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider">
                <tr class="erp-table-header border-b border-slate-700">
                    <th class="px-4 py-3 text-white font-extrabold text-center w-12">SL No</th>
                    <th class="px-4 py-3 text-white font-extrabold whitespace-nowrap">Ref Code No.</th>
                    <th class="px-4 py-3 text-white font-extrabold">Customer</th>
                    <th class="px-4 py-3 text-white font-extrabold">Unit Details</th>
                    <th class="px-4 py-3 text-white font-extrabold text-right">Contract Value</th>
                    <th class="px-4 py-3 text-white font-extrabold text-right">Paid Amount</th>
                    <th class="px-4 py-3 text-white font-extrabold text-right">Cancellation Fee</th>
                    <th class="px-4 py-3 text-white font-extrabold">Payable / Receivable</th>
                    <th class="px-4 py-3 text-white font-extrabold text-center print:hidden w-24">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-655 font-mono">
                @forelse($salesReturns as $index => $ret)
                @php
                    $cancelLog = $ret->statusLogs->first(fn($l) => in_array($l->event_type, ['cancellation', 'return']));
                    $cancelledByName = $cancelLog?->performedBy?->name ?? 'Authorized Administrator';
                    $cancelledLogReason = $cancelLog?->reason ?? null;

                    $approvedRefundAmount = (float)$ret->refund_amount + (float)($ret->refund_paid ?? 0);
                    $runningDisbursed = 0;
                    $refundPaymentsWithLedger = array_map(function($rp, $idx) use (&$runningDisbursed, $approvedRefundAmount) {
                        $amt = (float)($rp['amount'] ?? 0);
                        $runningDisbursed += $amt;
                        $rp['sl'] = $idx + 1;
                        $rp['cumulative'] = $runningDisbursed;
                        $rp['balance'] = max(0, $approvedRefundAmount - $runningDisbursed);
                        return $rp;
                    }, $ret->refund_payments ?? [], array_keys($ret->refund_payments ?? []));

                    $unitDisplay = '—';
                    if ($ret->saleUnits && $ret->saleUnits->isNotEmpty()) {
                        $unitDisplay = $ret->saleUnits->map(fn($su) => $su->unit?->formatted_name)->filter()->implode(', ');
                    }
                    if (empty($unitDisplay) || $unitDisplay === '—') {
                        $unitDisplay = $ret->unit?->formatted_name ?: ($ret->unit?->door_no ?? '—');
                    }

                    $saleModalPayload = [
                        'id' => $ret->id,
                        'sale_number' => $ret->sale_number,
                        'status' => $ret->status,
                        'sale_date' => $ret->sale_date ? $ret->sale_date->format('d M Y') : ($ret->agreement_date ? $ret->agreement_date->format('d M Y') : '—'),
                        'agreement_date' => $ret->agreement_date ? $ret->agreement_date->format('d M Y') : '—',
                        'cancelled_at' => $ret->cancelled_at ? \Carbon\Carbon::parse($ret->cancelled_at)->format('d M Y, h:i A') : ($ret->updated_at ? $ret->updated_at->format('d M Y, h:i A') : '—'),
                        'cancelled_by' => $cancelledByName,
                        'cancellation_reason' => $ret->cancellation_reason ?: ($cancelledLogReason ?: 'Customer Cancellation Request'),
                        'notes' => $ret->notes ?: ($ret->remarks ?: '—'),
                        'contract_value' => (float)$ret->total_amount,
                        'base_amount' => (float)($ret->base_amount ?? $ret->sale_amount ?? 0),
                        'gst_percentage' => (float)($ret->gst_percentage ?? 0),
                        'gst_amount' => (float)($ret->gst_amount ?? 0),
                        'rate_per_sqft' => (float)($ret->rate_per_sqft ?? 0),
                        'total_paid' => (float)($ret->total_paid ?? 0),
                        'cancellation_fee' => (float)($ret->cancellation_fee ?? 0),
                        'additional_refund_amount' => (float)($ret->additional_refund_amount ?? 0),
                        'refund_amount' => (float)$ret->refund_amount + (float)($ret->refund_paid ?? 0),
                        'refund_paid' => (float)($ret->refund_paid ?? 0),
                        'refund_balance' => max(0, (float)$ret->refund_amount),
                        'payment_plan' => $ret->payment_plan ?: '—',
                        'customer' => [
                            'name' => $ret->customer?->name ?? '—',
                            'phone' => $ret->customer?->phone ?? '—',
                            'email' => $ret->customer?->email ?? '—',
                            'address' => $ret->customer?->address ?? '—',
                        ],
                        'project' => [
                            'name' => $ret->project?->name ?? '—',
                            'code' => $ret->project?->code ?? '—',
                            'location' => $ret->project?->location ?? '—',
                            'city' => $ret->project?->city ?? '—',
                        ],
                        'unit' => [
                            'door_no' => $ret->unit?->door_no ?? '—',
                            'floor' => $ret->unit?->floor?->name ?? '—',
                            'type' => $ret->unit?->unitType?->name ?? '—',
                            'category' => $ret->unit?->unitType?->category ?? '—',
                            'built_up_area' => $ret->unit?->built_up_area ?? 0,
                            'carpet_area' => $ret->unit?->carpet_area ?? 0,
                            'formatted_name' => $unitDisplay,
                        ],
                        'broker' => $ret->broker ? [
                            'name' => $ret->broker->name,
                            'phone' => $ret->broker->phone ?? '—',
                        ] : null,
                        'receipts' => $ret->receipts->map(function($rc) {
                            return [
                                'id' => $rc->id,
                                'receipt_date' => $rc->receipt_date ? $rc->receipt_date->format('d M Y') : '—',
                                'amount' => (float)$rc->amount,
                                'payment_mode' => $rc->payment_mode ?? '—',
                                'reference_no' => $rc->reference_no ?? '—',
                                'bank_name' => $rc->bank?->bank_name ?? ($rc->companyBankAccount?->bank_name ?? '—'),
                                'status' => $rc->realization_status_label ?? ($rc->realization_status ?? 'Realized'),
                            ];
                        })->values()->all(),
                        'refund_payments' => $refundPaymentsWithLedger,
                    ];
                @endphp
                <tr class="hover:bg-rose-50/10 transition-colors duration-150 font-medium text-xs print:text-[9.5px]">
                    <td class="hidden" style="display: none;">
                        <script type="application/json" id="cancel-sale-data-{{ $ret->id }}">
                            {!! json_encode($saleModalPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}
                        </script>
                    </td>

                    <td class="px-4 py-3 text-center font-bold text-slate-400 print:text-slate-700">{{ ($salesReturns->currentPage() - 1) * $salesReturns->perPage() + $index + 1 }}</td>
                    <td class="px-4 py-3 font-bold text-rose-700 whitespace-nowrap">
                        <button type="button" @click.stop="openCancelModalById({{ $ret->id }})"
                                class="text-left font-bold text-rose-700 hover:text-[#a38c29] hover:underline transition-colors inline-flex items-center gap-1.5 cursor-pointer group"
                                title="Click to view full cancellation details">
                            <span>{{ $ret->sale_number }}</span>
                            <svg class="w-3 h-3 opacity-40 group-hover:opacity-100 text-[#a38c29] transition-opacity" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </button>
                    </td>
                    <td class="px-4 py-3 font-sans text-slate-800 font-bold whitespace-nowrap">{{ $ret->customer?->name ?? '—' }}</td>
                    <td class="px-4 py-3 font-sans text-slate-800 font-semibold whitespace-nowrap">{{ $unitDisplay }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap"><span class="inline-block cursor-help" data-amt-words="{{ (float) $ret->total_amount }}">₹{{ number_format($ret->total_amount, 2) }}</span></td>
                    <td class="px-4 py-3 text-right text-emerald-600 font-bold whitespace-nowrap"><span class="inline-block cursor-help" data-amt-words="{{ (float) ($ret->total_paid ?? 0) }}">₹{{ number_format($ret->total_paid ?? 0.00, 2) }}</span></td>
                    <td class="px-4 py-3 text-right text-rose-600 font-bold whitespace-nowrap"><span class="inline-block cursor-help" data-amt-words="{{ (float) $ret->cancellation_fee }}">₹{{ number_format($ret->cancellation_fee, 2) }}</span></td>
                    @php
                        $refPaid = (float)($ret->refund_paid ?? 0);
                        $refLiability = (float)$ret->refund_amount + $refPaid;
                    @endphp
                    @if($refLiability > 0)
                    <td class="px-4 py-3 whitespace-nowrap">
                        <span class="text-orange-600 font-bold inline-block cursor-help" data-amt-words="{{ (float) $ret->refund_amount }}">Payable (₹{{ number_format($ret->refund_amount, 2) }})</span>
                        <span class="text-[10px] text-slate-500 font-semibold block">
                            Paid: <span class="cursor-help" data-amt-words="{{ $refPaid }}">₹{{ number_format($refPaid, 2) }}</span> / Total: <span class="cursor-help" data-amt-words="{{ $refLiability }}">₹{{ number_format($refLiability, 2) }}</span>
                        </span>
                    </td>
                    @else
                    <td class="px-4 py-3 whitespace-nowrap">
                        <span class="text-teal-600 font-bold inline-block cursor-help" data-amt-words="{{ (float) max(0, (float)$ret->cancellation_fee - (float)($ret->total_paid ?? 0)) }}">Receivable (₹{{ number_format(max(0, (float)$ret->cancellation_fee - (float)($ret->total_paid ?? 0)), 2) }})</span>
                    </td>
                    @endif
                    <td class="px-4 py-3 text-center print:hidden whitespace-nowrap">
                        <button type="button" @click.stop="openCancelModalById({{ $ret->id }})"
                                class="w-7 h-7 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29] text-[#a38c29] hover:text-white transition-all inline-flex items-center justify-center shadow-2xs"
                                title="View Cancellation &amp; Refund Report">
                            <svg class="w-3.5 h-3.5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="px-5 py-12 text-center text-slate-400 italic">No cancelled or returned sales found.</td>
                </tr>
                @endforelse
            </tbody>
            @if($salesReturns->total() > 0)
            <tfoot>
                <tr class="bg-slate-100/90 font-black text-slate-900 border-t-2 border-[#a38c29]">
                    <td colspan="4" class="py-3 px-4 text-right uppercase tracking-wider text-[10.5px] text-slate-700 font-bold border-r border-slate-200/40">Grand Totals:</td>
                    <td class="py-3 px-4 text-right font-mono text-xs text-slate-900 whitespace-nowrap font-black border-r border-slate-200/40">
                        <span class="inline-block cursor-help" data-amt-words="{{ $grandContractValue ?? 0 }}">₹{{ number_format($grandContractValue ?? 0, 2) }}</span>
                    </td>
                    <td class="py-3 px-4 text-right font-mono text-xs text-emerald-700 whitespace-nowrap font-black border-r border-slate-200/40">
                        <span class="inline-block cursor-help" data-amt-words="{{ $grandPaidAmount ?? 0 }}">₹{{ number_format($grandPaidAmount ?? 0, 2) }}</span>
                    </td>
                    <td class="py-3 px-4 text-right font-mono text-xs text-rose-700 whitespace-nowrap font-black border-r border-slate-200/40">
                        <span class="inline-block cursor-help" data-amt-words="{{ $grandCancellationFee ?? 0 }}">₹{{ number_format($grandCancellationFee ?? 0, 2) }}</span>
                    </td>
                    <td class="py-3 px-4 text-left font-mono text-xs whitespace-nowrap font-black border-r border-slate-200/40 print:border-none">
                        <div class="text-orange-700 font-extrabold cursor-help" data-amt-words="{{ $grandRefundPayable ?? 0 }}">
                            Payable: ₹{{ number_format($grandRefundPayable ?? 0, 2) }}
                        </div>
                        <div class="text-[10px] text-slate-500 font-semibold font-sans mt-0.5">
                            Paid: ₹{{ number_format($grandRefundPaid ?? 0, 2) }} / Total: ₹{{ number_format($grandRefundLiability ?? 0, 2) }}
                        </div>
                        @if(($grandReceivable ?? 0) > 0)
                            <div class="text-[10px] text-teal-700 font-bold mt-0.5">
                                Receivable: ₹{{ number_format($grandReceivable, 2) }}
                            </div>
                        @endif
                    </td>
                    <td class="py-3 px-4 print:hidden"></td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>

    {{-- Treasury-Style Pagination Footer (Zero Reload AJAX) --}}
    @if($salesReturns->total() > 0)
    @php
        $curPage = $salesReturns->currentPage();
        $lastPage = $salesReturns->lastPage();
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
                    <span class="font-black text-slate-900 font-mono">{{ $salesReturns->firstItem() ?? 0 }}</span>
                    –
                    <span class="font-black text-slate-900 font-mono">{{ $salesReturns->lastItem() ?? 0 }}</span>
                    of
                    <span class="font-black text-[#8a7522] font-mono">{{ $salesReturns->total() }}</span>
                    cancellations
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
                                @click.prevent="perPageOpen = false; salesReturnChangePerPage('{{ $optVal }}')"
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
                @if($salesReturns->onFirstPage())
                    <span class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 inline-flex items-center gap-1 opacity-40 cursor-not-allowed">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        <span>Prev</span>
                    </span>
                @else
                    <button type="button" @click.prevent="salesReturnGoToPage({{ $curPage - 1 }})"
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
                        <button type="button" @click.prevent="salesReturnGoToPage({{ $p }})"
                                class="min-w-[28px] h-7 px-2 rounded-lg text-xs font-mono inline-flex items-center justify-center text-slate-600 font-bold hover:bg-amber-50/80 hover:text-[#8a7522] transition cursor-pointer">{{ $p }}</button>
                    @endif
                @endforeach

                <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                @if($salesReturns->hasMorePages())
                    <button type="button" @click.prevent="salesReturnGoToPage({{ $curPage + 1 }})"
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
    <table id="saleReturnExcelTable" border="1" style="border-collapse: collapse; font-family: 'Calibri', 'Aptos', sans-serif; font-size: 10pt; border: 2.0pt solid #1e293b;">
        <colgroup>
            <col width="140" style="width: 105pt;" />  {{-- Ref Code No. --}}
            <col width="260" style="width: 195pt;" />  {{-- Customer Entity --}}
            <col width="300" style="width: 225pt;" />  {{-- Returned Property Unit --}}
            <col width="160" style="width: 120pt;" />  {{-- Contract Value --}}
            <col width="160" style="width: 120pt;" />  {{-- Paid Amount --}}
            <col width="160" style="width: 120pt;" />  {{-- Cancellation Fee --}}
            <col width="160" style="width: 120pt;" />  {{-- Refund Amount --}}
        </colgroup>
        <thead>
            <tr height="20" style="height: 20pt;" data-no-border="true">
                <th colspan="7" style="background-color: #ffffff; border: none;"></th>
            </tr>
            <tr height="30" style="height: 30pt;">
                <th colspan="7" bgcolor="#2C3E50" style="background-color: #2C3E50; color: #ffffff; font-weight: bold; font-size: 14pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">
                    {{ strtoupper($projects->firstWhere('id', request('project_id'))?->name ?? ($projects->first()?->name ?? 'ALL PROJECTS')) }} - SALES CANCEL REPORT
                </th>
            </tr>
            <tr height="25" style="height: 25pt;">
                <th colspan="7" bgcolor="#007398" style="background-color: #007398; color: #ffffff; font-weight: bold; font-size: 11pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">
                    Cancellation &amp; Refund Audit Trail
                </th>
            </tr>
            <tr height="25" style="height: 25pt;">
                <th colspan="7" bgcolor="#006039" style="background-color: #006039; color: #ffffff; font-weight: bold; font-size: 11pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">
                    LEDGER DETAILS
                </th>
            </tr>
            <tr height="15" style="height: 15pt;" data-no-border="true">
                <th colspan="7" style="background-color: #ffffff; border: none;"></th>
            </tr>
            <tr height="30" style="height: 30pt;">
                <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Ref Code No.</th>
                <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Customer Entity</th>
                <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Returned Property Unit</th>
                <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Contract Value (₹)</th>
                <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Paid Amount (₹)</th>
                <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Cancellation Fee (₹)</th>
                <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Refund Amount (₹)</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalContract = 0;
                $totalPaid = 0;
                $totalFee = 0;
                $totalRefund = 0;
            @endphp
            @foreach($salesReturns as $index => $ret)
                @php
                    $totalContract += (float)$ret->total_amount;
                    $totalPaid += (float)($ret->total_paid ?? 0);
                    $totalFee += (float)$ret->cancellation_fee;
                    $totalRefund += (float)$ret->refund_amount + (float)($ret->refund_paid ?? 0);
                    $bgColor = $loop->iteration % 2 == 0 ? '#FFFFFF' : '#F0F8FF';
                    $unitDetails = '—';
                    if ($ret->saleUnits && $ret->saleUnits->isNotEmpty()) {
                        $unitDetails = $ret->saleUnits->map(fn($su) => $su->unit?->formatted_name)->filter()->implode(', ');
                    }
                    if (empty($unitDetails) || $unitDetails === '—') {
                        $unitDetails = $ret->unit?->formatted_name ?: ($ret->unit?->door_no ?? '—');
                    }
                @endphp
                <tr height="25" style="height: 25pt;">
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; font-weight: bold; color: #000000; mso-number-format:'\@';">{{ $ret->sale_number }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; font-weight: bold; color: #000000;">{{ $ret->customer?->name ?? '—' }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; color: #000000;">{{ $unitDetails }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; font-weight: bold; mso-number-format:'\#\,\#\#0\.00'; color: #000000;">{{ $ret->total_amount }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; font-weight: bold; mso-number-format:'\#\,\#\#0\.00'; color: #008000;">{{ $ret->total_paid ?? 0.00 }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; font-weight: bold; mso-number-format:'\#\,\#\#0\.00'; color: #000000;">{{ $ret->cancellation_fee }}</td>
                    <td bgcolor="{{ $bgColor }}" style="background-color: {{ $bgColor }}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; font-weight: bold; mso-number-format:'\#\,\#\#0\.00'; color: #008000;">{{ (float)$ret->refund_amount + (float)($ret->refund_paid ?? 0) }}</td>
                </tr>
            @endforeach
        </tbody>
        @if(count($salesReturns) > 0)
        <tfoot>
            <tr height="36" style="height: 36pt; font-weight: bold; color: #ffffff;">
                <td colspan="3" bgcolor="#2C3E50" style="background-color: #2C3E50; color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #475569; font-size: 13pt; font-family: 'Calibri', 'Aptos', sans-serif;">TOTAL CANCELLATION LEDGER</td>
                <td bgcolor="#2C3E50" style="background-color: #2C3E50; color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #475569; font-size: 13pt; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format:'\#\,\#\#0\.00';">{{ $totalContract }}</td>
                <td bgcolor="#2C3E50" style="background-color: #2C3E50; color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #475569; font-size: 13pt; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format:'\#\,\#\#0\.00';">{{ $totalPaid }}</td>
                <td bgcolor="#2C3E50" style="background-color: #2C3E50; color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #475569; font-size: 13pt; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format:'\#\,\#\#0\.00';">{{ $totalFee }}</td>
                <td bgcolor="#2C3E50" style="background-color: #2C3E50; color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #475569; font-size: 13pt; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format:'\#\,\#\#0\.00';">{{ $totalRefund }}</td>
            </tr>
        </tfoot>
        @endif
    </table>
</div>
