<x-erp-layout title="Broker Statement & Payout Ledger" headerTitle="Brokerage Reports Center">

{{-- ExcelJS CDN Library for Executive Client-side Excel Export --}}
<script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>

<style>
@media print {
    @page {
        size: landscape;
        margin: 6mm 8mm 6mm 8mm;
    }
    html, body {
        background: #ffffff !important;
        color: #0f172a !important;
        font-size: 8pt !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    header, nav, aside, footer, button, select, input, .print\:hidden, .print-hide, .filter-panel, [class*="nav"], [class*="sidebar"] {
        display: none !important;
    }
    .print\:block {
        display: block !important;
    }

    /* All 4 Metric KPI Cards in a Single Row in PDF/Print */
    .grid.grid-cols-1.sm\:grid-cols-2.lg\:grid-cols-4 {
        display: grid !important;
        grid-template-columns: repeat(4, 1fr) !important;
        gap: 8px !important;
        margin-bottom: 12px !important;
        page-break-inside: avoid !important;
    }
    .grid.grid-cols-1.sm\:grid-cols-2.lg\:grid-cols-4 > div {
        padding: 8px 10px !important;
        border-radius: 10px !important;
        background-color: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        border-left-width: 5px !important;
        box-shadow: none !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .grid.grid-cols-1.sm\:grid-cols-2.lg\:grid-cols-4 .text-2xl {
        font-size: 11pt !important;
        line-height: 1.2 !important;
    }
    .grid.grid-cols-1.sm\:grid-cols-2.lg\:grid-cols-4 .text-\[10px\] {
        font-size: 6.5pt !important;
        line-height: 1.1 !important;
    }

    /* Exact table styling identical to actual theme */
    table {
        width: 100% !important;
        max-width: 100% !important;
        table-layout: auto !important;
        border-collapse: collapse !important;
        font-size: 9pt !important;
    }
    thead {
        display: table-header-group !important;
    }
    thead th {
        font-size: 8.5pt !important;
        font-weight: 800 !important;
        padding: 6px 5px !important;
        letter-spacing: 0.05em !important;
        background-color: #534E47 !important;
        color: #ffffff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    tr {
        page-break-inside: avoid !important;
    }
    tbody tr td {
        font-size: 8.5pt !important;
        padding: 6px 5px !important;
        border-bottom: 0.5pt solid #e2e8f0 !important;
        vertical-align: middle !important;
        line-height: 1.3 !important;
    }

    /* Hide action column in print */
    th:last-child, td:last-child {
        display: none !important;
    }
}

/* Force single-row compact filter bar on desktop */
@media (min-width: 1024px) {
    .bpr-filter-bar {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        gap: 8px !important;
    }
    .bpr-filter-grid {
        display: grid !important;
        grid-template-columns: minmax(135px, 1.15fr) minmax(135px, 1.15fr) minmax(125px, 0.95fr) 128px 128px minmax(140px, 1.15fr) !important;
        gap: 8px !important;
        flex: 1 1 0% !important;
        min-width: 0 !important;
    }
    .bpr-filter-grid .erp-dropdown-trigger,
    .bpr-filter-grid input[type="date"] {
        height: 38px !important;
        min-height: 38px !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        padding-left: 10px !important;
        padding-right: 8px !important;
        font-size: 11.5px !important;
    }
    .bpr-reset-btn {
        height: 38px !important;
        min-height: 38px !important;
        padding: 0 14px !important;
        font-size: 11px !important;
        white-space: nowrap !important;
    }
}
</style>

<div class="max-w-[1800px] mx-auto space-y-6" x-data="brokerPayoutApp()" x-init="init()">

    {{-- ── EXECUTIVE PRINT HEADER (ONLY VISIBLE IN PRINT/PDF) ── --}}
    <div class="print-exec-header hidden print:block mb-5 border-b-2 border-[#a38c29] pb-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-black px-2.5 py-0.5 bg-[#a38c29] text-white rounded uppercase tracking-widest">TABASCO ERP</span>
                    <span class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">Brokerage Reports Center</span>
                </div>
                <h1 class="text-xl font-black text-slate-900 uppercase tracking-tight mt-1">TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD.</h1>
                <h2 class="text-xs font-bold text-[#a38c29] uppercase tracking-wider mt-0.5">BROKER STATEMENT & PAYOUT LEDGER</h2>
            </div>
            <div class="text-right text-[9.5px] text-slate-600 space-y-1">
                <div><span class="font-bold text-slate-400 uppercase">Run Date:</span> <span class="font-mono font-bold text-slate-800">{{ now()->format('d M Y, H:i') }}</span></div>
                <div><span class="font-bold text-slate-400 uppercase">Broker:</span> <span class="font-bold text-[#a38c29]" x-text="selectedFilterBrokerName"></span></div>
                <div><span class="font-bold text-slate-400 uppercase">Project:</span> <span class="font-bold text-slate-800" x-text="selectedFilterProjectName"></span></div>
                <div><span class="font-bold text-slate-400 uppercase">Period:</span> <span class="font-bold text-slate-800" x-text="selectedFilterFyName"></span></div>
                <div><span class="font-bold text-slate-400 uppercase">Total Records:</span> <span class="font-mono font-bold text-slate-800" x-text="filteredLedger.length"></span></div>
            </div>
        </div>
    </div>

    {{-- Top Header & Reports Export Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6">
        
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Broker Statement & Payout Ledger</h1>
                <p class="text-xs text-slate-500 font-medium mt-1">Track broker commission share, payouts released and current net balance owed.</p>
            </div>
            
            <div class="flex flex-wrap items-center gap-2.5">
                {{-- Record Broker Payout Button --}}
                <button @click="openPayoutModal()" 
                        class="h-[38px] px-4 py-2 bg-[#a38c29] hover:bg-[#8e7a23] text-white text-xs font-black uppercase tracking-wider rounded-xl transition-all duration-200 flex items-center gap-2 shadow-md hover:shadow-lg hover:-translate-y-0.5 cursor-pointer whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    <span>Record Broker Payout</span>
                </button>
            </div>
        </div>

        @if(session('status'))
            <div class="p-4 bg-[#a38c29]/10 border border-[#a38c29]/30 rounded-2xl flex items-center justify-between text-[#7c691c] text-xs font-bold shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('status') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="hover:opacity-75">✕</button>
            </div>
        @endif
        @if(session('error'))
            <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl flex items-center justify-between text-rose-800 text-xs font-bold shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="hover:opacity-75">✕</button>
            </div>
        @endif

        {{-- 4 Metric KPI Cards Grid --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            
            {{-- Card 1: Registered Brokers / Commission Info --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#a38c29]/50 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(163,140,41,0.15)] cursor-pointer">
                <div class="flex flex-wrap items-start justify-between gap-2 mb-3 relative z-10">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] border border-[#a38c29]/20 transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">REGISTERED BROKERS</span>
                    </div>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-slate-900 tracking-tight block group-hover:text-[#a38c29] transition-colors duration-300" x-text="filteredBrokersCount + ' Brokers'">
                        {{ count($brokers) }} Brokers
                    </span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Active Broker Network</p>
                </div>
            </div>

            {{-- Card 2: Earned Commission Share --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-emerald-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(16,185,129,0.15)] cursor-pointer">
                <div class="flex flex-wrap items-start justify-between gap-2 mb-3 relative z-10">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100/60 transition-all duration-300 group-hover:bg-emerald-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">EARNED COMMISSION SHARE</span>
                    </div>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-emerald-600 font-mono tracking-tight inline-block group-hover:text-emerald-700 transition-colors duration-300 cursor-help"
                          :data-amt-words="totalCredit"
                          x-text="formatCurrency(totalCredit)">
                        Rs. {{ number_format($totalAccrued + $totalPayable + $totalPaid, 0) }}
                    </span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Total broker commission allocated to date</p>
                </div>
            </div>

            {{-- Card 3: Total Payouts Released --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-rose-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-rose-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(244,63,94,0.15)] cursor-pointer">
                <div class="flex flex-wrap items-start justify-between gap-2 mb-3 relative z-10">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 border border-rose-100/60 transition-all duration-300 group-hover:bg-rose-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">TOTAL PAYOUTS RELEASED</span>
                    </div>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-rose-600 font-mono tracking-tight inline-block group-hover:text-rose-700 transition-colors duration-300 cursor-help"
                          :data-amt-words="totalDebit"
                          x-text="formatCurrency(totalDebit)">
                        Rs. {{ number_format($totalPaid, 0) }}
                    </span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Total commission payouts released to date</p>
                </div>
            </div>

            {{-- Card 4: Current Net Balance Owed --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#a38c29]/50 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(163,140,41,0.15)] cursor-pointer">
                <div class="flex flex-wrap items-start justify-between gap-2 mb-3 relative z-10">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] border border-[#a38c29]/20 transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">CURRENT NET PAYABLE BALANCE</span>
                    </div>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-[#a38c29] font-mono tracking-tight inline-block group-hover:text-[#8e7a23] transition-colors duration-300 cursor-help"
                          :data-amt-words="totalRunningBalance"
                          x-text="formatCurrency(totalRunningBalance)">
                        Rs. {{ number_format($totalAccrued + $totalPayable, 0) }}
                    </span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Earned Commission Share - Payouts Released</p>
                </div>
            </div>

        </div>

        {{-- Search & Filter Panel --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-3 shadow-sm transition-all print:hidden print-hide filter-panel">
            <div class="bpr-filter-bar flex flex-col lg:flex-row lg:items-center justify-between gap-2 w-full">
                
                <div class="bpr-filter-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2 flex-1 min-w-0">
                    
                    {{-- 1. Searchable Broker Filter --}}
                    <div class="relative w-full min-w-0" @click.outside="brokerFilterOpen = false">
                        <button type="button"
                                @click="brokerFilterOpen = !brokerFilterOpen; if(brokerFilterOpen) { projectFilterOpen = false; fyFilterOpen = false; statusFilterOpen = false; brokerFilterSearch = ''; $nextTick(() => $refs.brokerFilterSearchInput?.focus()); }"
                                class="erp-dropdown-trigger"
                                :class="brokerFilterOpen ? 'active' : ''">
                            <div class="flex items-center gap-1.5 overflow-hidden min-w-0 flex-1">
                                <svg class="w-3.5 h-3.5 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="filters.broker_id ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="selectedFilterBrokerName"></span>
                            </div>

                            <div class="flex items-center gap-1 shrink-0 ml-1">
                                <template x-if="filters.broker_id">
                                    <span @click.stop="filters.broker_id = ''; currentPage = 1" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="brokerFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        {{-- Search Popover --}}
                        <div x-show="brokerFilterOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover"
                             style="display: none;">
                            
                            {{-- Search Header --}}
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    <input type="text"
                                           x-model="brokerFilterSearch"
                                           x-ref="brokerFilterSearchInput"
                                           placeholder="Search broker name..."
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                           @keydown.escape="brokerFilterOpen = false">
                                    <template x-if="brokerFilterSearch">
                                        <button type="button" @click="brokerFilterSearch = ''; $refs.brokerFilterSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>

                            {{-- Broker Options List --}}
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                <div @click="filters.broker_id = ''; brokerFilterOpen = false; currentPage = 1"
                                     class="erp-dropdown-option"
                                     :class="!filters.broker_id ? 'selected-all' : ''">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                        <span>All Brokers</span>
                                    </span>
                                    <span class="text-[9.5px] font-medium" :class="!filters.broker_id ? 'text-white/80' : 'text-slate-400'">({{ count($brokers) }} registered)</span>
                                </div>
                                
                                <template x-for="b in filteredSearchableBrokers" :key="b.id">
                                    <div @click="filters.broker_id = String(b.id); brokerFilterOpen = false; currentPage = 1"
                                         class="erp-dropdown-option"
                                         :class="String(filters.broker_id) === String(b.id) ? 'selected' : ''">
                                        <span x-text="b.name"></span>
                                        <span class="px-2 py-0.5 rounded text-[9.5px] font-mono font-black shrink-0 ml-2"
                                              :class="String(filters.broker_id) === String(b.id) ? 'bg-[#a38c29] text-white' : 'bg-[#a38c29]/10 text-[#8a7522]'"
                                              x-text="formatCurrency(b.payable_commission || 0)">
                                        </span>
                                    </div>
                                </template>
                                
                                <div x-show="filteredSearchableBrokers.length === 0" class="px-3.5 py-4 text-center text-slate-400 text-xs italic">
                                    No brokers found matching query
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Project Filter --}}
                    <div class="relative w-full min-w-0" @click.outside="projectFilterOpen = false">
                        <button type="button"
                                @click="projectFilterOpen = !projectFilterOpen; if(projectFilterOpen) { brokerFilterOpen = false; fyFilterOpen = false; statusFilterOpen = false; }"
                                class="erp-dropdown-trigger"
                                :class="projectFilterOpen ? 'active' : ''">
                            <div class="flex items-center gap-1.5 overflow-hidden min-w-0 flex-1">
                                <svg class="w-3.5 h-3.5 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="filters.project_id ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="selectedFilterProjectName"></span>
                            </div>

                            <div class="flex items-center gap-1 shrink-0 ml-1">
                                <template x-if="filters.project_id">
                                    <span @click.stop="filters.project_id = ''; currentPage = 1" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="projectFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        {{-- Project Popover Menu --}}
                        <div x-show="projectFilterOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover"
                             style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                <div @click="filters.project_id = ''; projectFilterOpen = false; currentPage = 1"
                                     class="erp-dropdown-option"
                                     :class="!filters.project_id ? 'selected-all' : ''">
                                    <span>All Projects</span>
                                </div>
                                @foreach($projects as $proj)
                                    <div @click="filters.project_id = '{{ $proj->id }}'; projectFilterOpen = false; currentPage = 1"
                                         class="erp-dropdown-option"
                                         :class="String(filters.project_id) === '{{ $proj->id }}' ? 'selected' : ''">
                                        <span>{{ $proj->name }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- 3. Financial Year (FY) Filter Dropdown --}}
                    <div class="relative w-full min-w-0" @click.outside="fyFilterOpen = false">
                        <button type="button"
                                @click="fyFilterOpen = !fyFilterOpen; if(fyFilterOpen) { brokerFilterOpen = false; projectFilterOpen = false; statusFilterOpen = false; }"
                                class="erp-dropdown-trigger"
                                :class="fyFilterOpen ? 'active' : ''">
                            <div class="flex items-center gap-1.5 overflow-hidden min-w-0 flex-1">
                                <svg class="w-3.5 h-3.5 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="filters.financial_year && filters.financial_year !== 'All' ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="selectedFilterFyName"></span>
                            </div>

                            <div class="flex items-center gap-1 shrink-0 ml-1">
                                <template x-if="filters.financial_year && filters.financial_year !== 'All'">
                                    <span @click.stop="selectFinancialYear('All')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear Financial Year">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="fyFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        {{-- Financial Year Popover Menu --}}
                        <div x-show="fyFilterOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover"
                             style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-60">
                                <div @click="selectFinancialYear('All')"
                                     class="erp-dropdown-option"
                                     :class="filters.financial_year === 'All' ? 'selected-all' : ''">
                                    <span>All Financial Years</span>
                                </div>
                                <template x-for="fy in financialYearsList" :key="fy.value">
                                    <div @click="selectFinancialYear(fy.value)"
                                         class="erp-dropdown-option flex items-center justify-between"
                                         :class="filters.financial_year === fy.value ? 'selected' : ''">
                                        <span x-text="fy.label"></span>
                                        <span x-show="fy.range" class="text-[10px] text-slate-400 font-mono ml-2" x-text="fy.range"></span>
                                    </div>
                                </template>
                                <div @click="selectFinancialYear('custom')"
                                     class="erp-dropdown-option"
                                     :class="filters.financial_year === 'custom' ? 'selected' : ''">
                                    <span>Custom Date Range</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 4. From Date --}}
                    <div class="relative w-full min-w-0">
                        <input type="date"
                               x-model="filters.from_date"
                               @change="onCustomDateChange()"
                               title="From Date"
                               class="w-full h-[38px] px-2.5 bg-slate-50/70 border border-slate-200/90 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:bg-white focus:ring-2 focus:ring-[#a38c29]/15 rounded-xl text-xs font-bold text-slate-700 transition-all focus:outline-none cursor-pointer">
                    </div>

                    {{-- 5. To Date --}}
                    <div class="relative w-full min-w-0">
                        <input type="date"
                               x-model="filters.to_date"
                               @change="onCustomDateChange()"
                               title="To Date"
                               class="w-full h-[38px] px-2.5 bg-slate-50/70 border border-slate-200/90 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:bg-white focus:ring-2 focus:ring-[#a38c29]/15 rounded-xl text-xs font-bold text-slate-700 transition-all focus:outline-none cursor-pointer">
                    </div>

                    {{-- 6. Status Filter --}}
                    <div class="relative w-full min-w-0" @click.outside="statusFilterOpen = false">
                        <button type="button"
                                @click="statusFilterOpen = !statusFilterOpen; if(statusFilterOpen) { brokerFilterOpen = false; projectFilterOpen = false; fyFilterOpen = false; }"
                                class="erp-dropdown-trigger"
                                :class="statusFilterOpen ? 'active' : ''">
                            <div class="flex items-center gap-1.5 overflow-hidden min-w-0 flex-1">
                                <svg class="w-3.5 h-3.5 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="filters.status ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="selectedFilterStatusName"></span>
                            </div>

                            <div class="flex items-center gap-1 shrink-0 ml-1">
                                <template x-if="filters.status">
                                    <span @click.stop="filters.status = ''; currentPage = 1" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="statusFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        {{-- Status Popover Menu --}}
                        <div x-show="statusFilterOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover"
                             style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                <div @click="filters.status = ''; statusFilterOpen = false; currentPage = 1"
                                     class="erp-dropdown-option"
                                     :class="!filters.status ? 'selected-all' : ''">
                                    <span>All Statuses (Pending, Partial, Fully Paid)</span>
                                </div>
                                <div @click="filters.status = 'pending'; statusFilterOpen = false; currentPage = 1"
                                     class="erp-dropdown-option"
                                     :class="filters.status === 'pending' ? 'selected' : ''">
                                    <span>Pending (Unpaid / Payable Share)</span>
                                </div>
                                <div @click="filters.status = 'partial'; statusFilterOpen = false; currentPage = 1"
                                     class="erp-dropdown-option"
                                     :class="filters.status === 'partial' ? 'selected' : ''">
                                    <span>Partially Paid</span>
                                </div>
                                <div @click="filters.status = 'paid'; statusFilterOpen = false; currentPage = 1"
                                     class="erp-dropdown-option"
                                     :class="filters.status === 'paid' ? 'selected' : ''">
                                    <span>Fully Paid / Disbursed</span>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- Reset Filters Button --}}
                <div class="shrink-0 flex items-center">
                    <button type="button" @click="resetFilters()"
                            class="bpr-reset-btn inline-flex items-center justify-center gap-1.5 rounded-xl theme-btn py-2 px-4 h-[38px] text-xs font-extrabold flex-shrink-0 uppercase tracking-wider group active:scale-95 cursor-pointer">
                        <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>RESET FILTERS</span>
                    </button>
                </div>

            </div>
        </div>

        {{-- Section A: Individual Broker Statement of Account (Running Ledger Table) --}}
        <div class="bg-white border border-slate-200 rounded-2xl shadow-xs space-y-0">
            <div class="bg-white px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 rounded-t-2xl">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-[#a38c29]/10 text-[#a38c29] flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    </div>
                    <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide">A. Individual Broker Statement of Account (Running Ledger)</h2>
                    <span class="text-xs font-bold text-slate-400 ml-2" x-text="filteredLedger.length + ' records found'"></span>
                </div>

                {{-- Table Head Export Buttons (Export Excel & Export PDF) --}}
                <div class="flex items-center gap-2.5 print:hidden">
                    <button type="button" @click.stop.prevent="exportToExcel()" 
                            class="h-[36px] px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold rounded-xl transition-all shadow hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer active:scale-[0.98]"
                            title="Export Filtered Broker Statement to Excel">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>EXPORT EXCEL</span>
                    </button>
                    <button type="button" @click.stop.prevent="exportToPdf()" 
                            class="h-[36px] px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold rounded-xl transition-all shadow hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer active:scale-[0.98]">
                        <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="none">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <rect x="3" y="11.5" width="18" height="7.5" rx="1.5" fill="currentColor"/>
                            <text x="12" y="17" text-anchor="middle" font-size="5.8" font-weight="900" font-family="Arial, Helvetica, sans-serif" fill="#e11d48">PDF</text>
                        </svg>
                        <span>EXPORT PDF</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider">
                        <tr class="erp-table-header border-b border-slate-700 text-left">
                            <th class="px-5 py-3.5 text-white font-extrabold border-r border-slate-600 erp-table-header">Transaction Date</th>
                            <th class="px-5 py-3.5 text-white font-extrabold border-r border-slate-600 erp-table-header">Broker Name</th>
                            <th class="px-5 py-3.5 text-white font-extrabold border-r border-slate-600 erp-table-header">Reference / Voucher No.</th>
                            <th class="px-5 py-3.5 text-white font-extrabold border-r border-slate-600 erp-table-header">Description / Transaction Type</th>
                            <th class="px-5 py-3.5 text-right text-emerald-100 font-extrabold border-r border-slate-600 erp-table-header">Commission Share Allocated<br><span class="text-[9px] font-normal text-white/80">(Credit - Rs.)</span></th>
                            <th class="px-5 py-3.5 text-right text-rose-100 font-extrabold border-r border-slate-600 erp-table-header">Payout Released<br><span class="text-[9px] font-normal text-white/80">(Debit - Rs.)</span></th>
                            <th class="px-5 py-3.5 text-right text-white font-extrabold border-r border-slate-600 erp-table-header">Running Payable Balance<br><span class="text-[9px] font-normal text-white/80">(Rs.)</span></th>
                            <th class="px-4 py-3.5 text-center text-white font-extrabold w-28 erp-table-header">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-slate-800">
                        <template x-for="(entry, index) in pagedLedger" :key="index">
                            <tr @click="openViewModal(entry)" class="hover:bg-[#a38c29]/5 cursor-pointer transition-colors font-medium">
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-700 font-semibold border-r border-slate-100" x-text="formatDate(entry.date)"></td>
                                <td class="px-5 py-3.5 font-bold text-slate-900 border-r border-slate-100 whitespace-nowrap" x-text="entry.broker_name"></td>
                                <td class="px-5 py-3.5 font-mono text-slate-700 font-bold border-r border-slate-100" x-text="entry.ref_no"></td>
                                <td class="px-5 py-3.5 font-semibold text-slate-800 border-r border-slate-100">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span x-text="entry.description"></span>
                                        <template x-if="entry.payment_mode">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[9px] font-extrabold tracking-wider uppercase border shadow-2xs"
                                                  :class="{
                                                      'bg-emerald-50 text-emerald-700 border-emerald-200': entry.payment_mode === 'Bank Transfer',
                                                      'bg-blue-50 text-blue-700 border-blue-200': entry.payment_mode === 'Cheque',
                                                      'bg-amber-50 text-amber-700 border-amber-200': entry.payment_mode === 'Cash',
                                                      'bg-purple-50 text-purple-700 border-purple-200': entry.payment_mode === 'UPI / Online' || entry.payment_mode === 'Online'
                                                  }"
                                                  x-text="entry.payment_mode">
                                            </span>
                                        </template>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono font-bold text-emerald-600 border-r border-slate-100 whitespace-nowrap">
                                    <span :class="Number(entry.credit || 0) > 0 ? 'inline-block cursor-help' : ''" :data-amt-words="Number(entry.credit || 0) > 0 ? entry.credit : ''" x-text="formatCurrency(entry.credit)"></span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono font-bold text-rose-600 border-r border-slate-100 whitespace-nowrap">
                                    <span :class="Number(entry.debit || 0) > 0 ? 'inline-block cursor-help' : ''" :data-amt-words="Number(entry.debit || 0) > 0 ? entry.debit : ''" x-text="formatCurrency(entry.debit)"></span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono font-black text-slate-900 border-r border-slate-100 whitespace-nowrap">
                                    <span class="inline-block cursor-help" :data-amt-words="entry.running_balance" x-text="formatCurrency(entry.running_balance)"></span>
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap" @click.stop>
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                    
                                        {{-- PDF / Print Receipt Icon Button (Matching Partner Statements Receipt Column) --}}
                                        <button type="button" 
                                                @click="downloadReceiptPdf(entry)" 
                                                title="Download Receipt"
                                                class="p-2 rounded-lg bg-[#09876B]/10 hover:bg-[#09876B]/20 text-[#09876B] hover:text-[#076852] border border-[#09876B]/20 hover:border-[#09876B]/40 transition inline-flex items-center justify-center shadow-sm cursor-pointer"
                                                aria-label="Download Receipt">
                                            <svg class="w-4 h-4 text-[#09876B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11v6m0 0l-2-2m2 2l2-2"/></svg>
                                        </button>

                                         {{-- View Details Icon Button --}}
                                        <button type="button" 
                                                @click="openViewModal(entry)" 
                                                title="View Details"
                                                class="p-2 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29] text-[#a38c29] hover:text-white border border-[#a38c29]/20 transition inline-flex items-center justify-center shadow-2xs cursor-pointer group"
                                                aria-label="View Details">
                                            <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </button>

                                    </div>
                                </td>
                            </tr>
                        </template>

                        <tr x-show="filteredLedger.length === 0">
                            <td colspan="8" class="px-5 py-8 text-center text-slate-400 font-semibold text-xs">
                                No transactions found matching the selected filter criteria.
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="bg-[#a38c29]/10 font-black text-slate-900 border-t-2 border-[#a38c29]/30">
                            <td colspan="4" class="px-5 py-3.5 uppercase tracking-wider text-slate-900 border-r border-slate-200">TOTALS</td>
                            <td class="px-5 py-3.5 text-right font-mono text-emerald-600 border-r border-slate-200 whitespace-nowrap">
                                <span class="inline-block cursor-help" :data-amt-words="totalCredit" x-text="formatCurrency(totalCredit)"></span>
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono text-rose-600 border-r border-slate-200 whitespace-nowrap">
                                <span class="inline-block cursor-help" :data-amt-words="totalDebit" x-text="formatCurrency(totalDebit)"></span>
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono text-slate-900 font-black text-sm border-r border-slate-200 whitespace-nowrap">
                                <span class="inline-block cursor-help" :data-amt-words="totalRunningBalance" x-text="formatCurrency(totalRunningBalance)"></span>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- ── Table Pagination (Polished ERP DataTable Bar) ── --}}
            <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl print:hidden print-hide" x-show="filteredLedger.length > 0" style="display: none;">
                {{-- Left: Entries Info --}}
                <div class="flex flex-wrap items-center gap-3">
                    <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                        <span>
                            Showing
                            <span class="font-black text-slate-900 font-mono" x-text="filteredLedger.length > 0 ? ((currentPage - 1) * getEffectivePerPage() + 1) : 0"></span>
                            –
                            <span class="font-black text-slate-900 font-mono" x-text="Math.min(currentPage * getEffectivePerPage(), filteredLedger.length)"></span>
                            of
                            <span class="font-black text-[#8a7522] font-mono" x-text="filteredLedger.length"></span>
                            entries
                        </span>
                    </div>
                </div>

                {{-- Right: Rows-Per-Page Selector + Gold Pill Pagination Controls --}}
                <div class="flex flex-wrap items-center gap-3">
                    <div class="relative flex items-center gap-2 text-[11px] font-bold text-slate-600" @click.outside="perPageDropdownOpen = false">
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-extrabold">Rows</span>
                        <button type="button"
                                @click="perPageDropdownOpen = !perPageDropdownOpen"
                                aria-label="Rows per page"
                                class="h-8 min-w-[82px] px-3 bg-white border rounded-xl text-xs font-extrabold text-slate-800 flex items-center justify-between gap-2 shadow-2xs transition cursor-pointer"
                                :class="perPageDropdownOpen ? 'border-[#a38c29] ring-2 ring-[#a38c29]/15 text-[#8a7522]' : 'border-slate-200 hover:border-[#a38c29]/60'">
                            <span class="font-mono" x-text="perPage === 'all' ? 'All' : perPage"></span>
                            <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0" :class="perPageDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="perPageDropdownOpen"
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
                            <template x-for="opt in [
                                { value: 10, label: '10 rows' },
                                { value: 25, label: '25 rows' },
                                { value: 50, label: '50 rows' },
                                { value: 100, label: '100 rows' },
                                { value: 250, label: '250 rows' },
                                { value: 'all', label: 'All rows' }
                            ]" :key="String(opt.value)">
                                <button type="button"
                                        @click="perPage = opt.value; currentPage = 1; perPageDropdownOpen = false"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between transition cursor-pointer"
                                        :class="String(perPage) === String(opt.value) ? 'bg-amber-50/90 text-[#8a7522] font-black' : 'text-slate-700 font-semibold hover:bg-slate-50'">
                                    <span x-text="opt.label"></span>
                                    <svg x-show="String(perPage) === String(opt.value)" class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="inline-flex items-center gap-1 p-1 bg-white rounded-xl border border-slate-200/90 shadow-2xs">
                        <button type="button" @click="if(currentPage > 1) currentPage--"
                                :disabled="currentPage <= 1"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                            <span>Prev</span>
                        </button>

                        <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                        <template x-for="(p, pIdx) in getPageNumbers()" :key="'bprpg-' + pIdx + '-' + p">
                            <span>
                                <span x-show="p === '...'" class="px-2 py-1 text-xs text-slate-400 font-bold select-none" x-text="p"></span>
                                <button type="button" x-show="p !== '...'"
                                        @click="currentPage = p"
                                        x-text="p"
                                        class="min-w-[28px] h-7 px-2 rounded-lg text-xs font-mono transition cursor-pointer"
                                        :class="currentPage === p ? 'bg-gradient-to-r from-[#a38c29] to-[#8a7522] text-white font-black shadow-sm shadow-[#a38c29]/30' : 'text-slate-600 font-bold hover:bg-amber-50/80 hover:text-[#8a7522]'"></button>
                            </span>
                        </template>

                        <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                        <button type="button" @click="if(currentPage < totalPages) currentPage++"
                                :disabled="currentPage >= totalPages"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                            <span>Next</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- Record Broker Payout Modal --}}
    <div x-show="payoutModalOpen" 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm text-left"
         style="display: none; background-color: rgba(15, 23, 42, 0.65) !important; backdrop-filter: blur(4px) !important; -webkit-backdrop-filter: blur(4px) !important;" 
         x-transition.opacity>
        <div class="w-full max-w-4xl bg-white rounded-2xl shadow-2xl overflow-hidden" @click.away="payoutModalOpen = false">
            {{-- Header --}}
            <div class="bg-[#2a2415] px-6 py-4 text-white flex items-center justify-between relative overflow-hidden border-b border-[#a38c29]/30">
                <div>
                    <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40 mb-0.5">BROKER DISBURSEMENT SETUP</span>
                    <h3 class="font-black text-sm sm:text-base uppercase tracking-wider text-white">Record Broker Payout</h3>
                </div>
                <button type="button" @click="payoutModalOpen = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-sm transition cursor-pointer">✕</button>
            </div>

            <form action="{{ route('brokers.payout') }}" method="POST" class="p-6 space-y-4 text-xs font-sans bg-white" @submit="validatePayoutForm($event)" novalidate>
                @csrf
                <input type="hidden" name="broker_id" :value="modalData.broker_id">
                <input type="hidden" name="commission_entry_id" :value="modalData.commission_entry_id">

                {{-- Row 1: Select Broker & Associated Sale (Custom Golden Search & Select Dropdowns) --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- 1. Select Broker (Custom Golden Search & Select) --}}
                    <div class="space-y-1.5 relative" @click.outside="modalBrokerOpen = false">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-700">
                            SELECT BROKER <span class="text-rose-500">*</span>
                        </label>
                        
                        <div @click="modalBrokerOpen = !modalBrokerOpen; if(modalBrokerOpen) { modalBrokerSearch = ''; $nextTick(() => $refs.modalBrokerSearchInput?.focus()); }"
                             class="w-full h-9 px-3 border rounded-xl text-xs font-bold cursor-pointer flex items-center justify-between transition shadow-2xs"
                             :class="modalErrors.broker_id ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20' : (modalBrokerOpen ? 'bg-white border-[#a38c29] ring-2 ring-[#a38c29]/20 text-slate-900' : 'bg-white border-slate-300 hover:border-[#a38c29]/60 text-slate-800')">
                            <div class="flex items-center gap-2 truncate">
                                <template x-if="modalSelectedBroker">
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="font-bold text-slate-900 truncate" x-text="modalSelectedBroker.name"></span>
                                        <span class="px-1.5 py-0.5 rounded bg-[#a38c29]/10 text-[#8a7522] font-mono font-bold text-[9.5px] shrink-0" x-text="'Avail: ' + formatCurrency(modalSelectedBroker.payable_commission || 0)"></span>
                                    </div>
                                </template>
                                <template x-if="!modalSelectedBroker">
                                    <span class="text-slate-400 font-medium">Select Broker...</span>
                                </template>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0" :class="modalBrokerOpen ? 'rotate-180 text-[#a38c29]' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                        <span x-show="modalErrors.broker_id" x-text="modalErrors.broker_id" class="text-[10px] font-bold text-rose-600 mt-1 block"></span>

                        {{-- Broker Search Dropdown Popover --}}
                        <div x-show="modalBrokerOpen" 
                             x-transition
                             class="absolute left-0 right-0 z-50 mt-1 bg-white border-2 border-[#a38c29]/40 rounded-xl shadow-[0_12px_36px_-6px_rgba(163,140,41,0.25)] overflow-hidden max-h-56 flex flex-col"
                             style="display: none;">
                            <div class="p-2 border-b border-[#a38c29]/20 bg-[#a38c29]/10 sticky top-0 z-10">
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-[#a38c29]">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    </div>
                                    <input type="text" 
                                           x-model="modalBrokerSearch" 
                                           x-ref="modalBrokerSearchInput"
                                           placeholder="Search broker name..." 
                                           class="w-full pl-8 pr-3 py-1 bg-white border border-slate-300 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 rounded-lg text-xs font-bold text-slate-900 placeholder:text-slate-400 focus:outline-none">
                                </div>
                            </div>

                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                <template x-for="b in filteredModalBrokers" :key="b.id">
                                    <div @click="selectModalBroker(b.id)"
                                         class="px-3.5 py-2 hover:bg-[#a38c29]/10 cursor-pointer flex items-center justify-between text-xs transition-colors"
                                         :class="String(modalData.broker_id) === String(b.id) ? 'bg-[#a38c29]/15 border-l-4 border-[#a38c29] font-black text-[#7c691c]' : 'text-slate-800'">
                                        <span class="font-bold text-slate-900 truncate" x-text="b.name"></span>
                                        <span class="px-2 py-0.5 rounded font-mono font-black text-[9.5px] shrink-0 ml-2"
                                              :class="String(modalData.broker_id) === String(b.id) ? 'bg-[#a38c29] text-white' : 'bg-[#a38c29]/10 text-[#8a7522]'"
                                              x-text="formatCurrency(b.payable_commission || 0)">
                                        </span>
                                    </div>
                                </template>
                                <div x-show="filteredModalBrokers.length === 0" class="px-3 py-4 text-center text-slate-400 text-xs italic">
                                    No brokers found matching query
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Associated Sale (Custom Golden Search & Select) --}}
                    <div class="space-y-1.5 relative" @click.outside="modalSaleOpen = false">
                        <div class="flex items-center justify-between">
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-700">
                                ASSOCIATED SALE
                            </label>
                            <span class="text-[9.5px] text-slate-400 font-bold" x-show="modalBrokerSales.length > 0" x-text="modalBrokerSales.length + ' deal(s) available'"></span>
                        </div>

                        <div @click="modalSaleOpen = !modalSaleOpen; if(modalSaleOpen) { modalSaleSearch = ''; $nextTick(() => $refs.modalSaleSearchInput?.focus()); }"
                             class="w-full h-9 px-3 border rounded-xl text-xs font-bold cursor-pointer flex items-center justify-between transition shadow-2xs"
                             :class="modalSaleOpen ? 'bg-white border-[#a38c29] ring-2 ring-[#a38c29]/20 text-slate-900' : 'bg-white border-slate-300 hover:border-[#a38c29]/60 text-slate-800'">
                            <div class="flex items-center gap-2 truncate">
                                <template x-if="modalSelectedSale">
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="font-bold text-slate-900 truncate" x-text="modalSelectedSale.sale_number"></span>
                                        <span class="px-1.5 py-0.5 rounded bg-[#a38c29]/10 text-[#8a7522] font-mono font-bold text-[9.5px] shrink-0" x-text="'Unpaid: ' + formatCurrency(modalSelectedSale.remaining)"></span>
                                    </div>
                                </template>
                                <template x-if="!modalSelectedSale && modalData.broker_id">
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="text-slate-800 font-bold truncate">All Deals (Auto-Distribute)</span>
                                        <span class="px-1.5 py-0.5 rounded bg-[#a38c29]/10 text-[#8a7522] font-mono font-bold text-[9.5px] shrink-0" x-text="'Avail: ' + formatCurrency(modalSelectedBrokerBalance)"></span>
                                    </div>
                                </template>
                                <template x-if="!modalSelectedSale && !modalData.broker_id">
                                    <span class="text-slate-400 font-medium truncate">Select Associated Sale (or All Deals)...</span>
                                </template>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0" :class="modalSaleOpen ? 'rotate-180 text-[#a38c29]' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>

                        {{-- Sale Search Dropdown Popover --}}
                        <div x-show="modalSaleOpen" 
                             x-transition
                             class="absolute left-0 right-0 z-50 mt-1 bg-white border-2 border-[#a38c29]/40 rounded-xl shadow-[0_12px_36px_-6px_rgba(163,140,41,0.25)] overflow-hidden max-h-56 flex flex-col"
                             style="display: none;">
                            <div class="p-2 border-b border-[#a38c29]/20 bg-[#a38c29]/10 sticky top-0 z-10">
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-[#a38c29]">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    </div>
                                    <input type="text" 
                                           x-model="modalSaleSearch" 
                                           x-ref="modalSaleSearchInput"
                                           placeholder="Search sale #, broker, unit, customer, project..." 
                                           class="w-full pl-8 pr-3 py-1 bg-white border border-slate-300 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 rounded-lg text-xs font-bold text-slate-900 placeholder:text-slate-400 focus:outline-none">
                                </div>
                            </div>

                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                {{-- Option 1: All Associated Deals (Visible when broker is selected) --}}
                                <template x-if="modalData.broker_id">
                                    <div @click="selectModalSale('')"
                                         class="px-3.5 py-2.5 hover:bg-[#a38c29]/10 cursor-pointer flex items-center justify-between text-xs transition-colors"
                                         :class="!modalData.commission_entry_id ? 'bg-[#a38c29]/15 border-l-4 border-[#a38c29] font-black text-[#7c691c]' : 'text-slate-800 font-bold'">
                                        <div>
                                            <div class="font-extrabold text-slate-900">All Associated Deals</div>
                                            <div class="text-[9.5px] text-slate-400 font-medium">Auto-distribute payout across pending deals</div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded font-mono font-black text-[9.5px] shrink-0 ml-2"
                                              :class="!modalData.commission_entry_id ? 'bg-[#a38c29] text-white' : 'bg-[#a38c29]/10 text-[#8a7522]'"
                                              x-text="formatCurrency(modalSelectedBrokerBalance)">
                                        </span>
                                    </div>
                                </template>

                                {{-- Specific Deals --}}
                                <template x-for="sale in filteredModalSales" :key="sale.id">
                                    <div @click="selectModalSale(sale.id)"
                                         class="px-3.5 py-2 hover:bg-[#a38c29]/10 cursor-pointer flex items-center justify-between text-xs transition-colors"
                                         :class="String(modalData.commission_entry_id) === String(sale.id) ? 'bg-[#a38c29]/15 border-l-4 border-[#a38c29] font-black text-[#7c691c]' : 'text-slate-800'">
                                        <div class="min-w-0 pr-2">
                                            <div class="flex items-center gap-1.5 truncate">
                                                <span class="font-bold text-slate-900 truncate" x-text="sale.sale_number"></span>
                                                <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 font-semibold text-[9px] shrink-0" x-text="sale.broker_name"></span>
                                            </div>
                                            <div class="text-[9.5px] text-slate-500 font-medium truncate mt-0.5" x-text="sale.subDetails || 'Deal'"></div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <span class="px-2 py-0.5 rounded font-mono font-black text-[9.5px] block"
                                                  :class="String(modalData.commission_entry_id) === String(sale.id) ? 'bg-[#a38c29] text-white' : (sale.remaining > 0 ? 'bg-[#a38c29]/10 text-[#8a7522]' : 'bg-slate-100 text-slate-400')"
                                                  x-text="'Unpaid: ' + formatCurrency(sale.remaining)">
                                            </span>
                                        </div>
                                    </div>
                                </template>
                                
                                <div x-show="modalBrokerSales.length > 0 && filteredModalSales.length === 0" class="px-3 py-4 text-center text-slate-400 text-xs italic">
                                    No sales found matching search
                                </div>
                                <div x-show="modalBrokerSales.length === 0" class="px-3 py-4 text-center text-slate-400 text-xs italic">
                                    No commission sales available
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Row 2: Payout Amount & Pay From Account --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Payout Amount --}}
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-700">PAYOUT AMOUNT (₹) <span class="text-rose-500">*</span></label>
                            <span class="text-[10px] text-slate-500 font-bold">
                                Max: <span class="font-mono text-emerald-700" x-text="formatCurrency(modalMaxPayable)"></span>
                            </span>
                        </div>
                        <div class="relative">
                            <span class="absolute left-3 top-2 text-xs font-black text-slate-400">₹</span>
                            <input type="number" step="0.01" min="0.01" :max="modalMaxPayable"
                                   name="amount"
                                   x-model.number="modalData.amount"
                                   @input="delete modalErrors.amount"
                                   data-no-words="true"
                                   :class="modalErrors.amount ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20 focus:border-rose-500' : 'border-slate-300 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 bg-white focus:bg-white'"
                                   class="w-full h-9 pl-7 pr-3 rounded-xl text-xs font-bold text-slate-900 font-mono focus:outline-none transition shadow-2xs border"
                                   placeholder="Enter payout amount...">
                        </div>
                        <span x-show="modalErrors.amount" x-text="modalErrors.amount" class="text-[10px] font-bold text-rose-600 mt-1 block"></span>
                        
                        {{-- Amount in Words Badge (Theme Golden Color) --}}
                        <div x-show="modalPayoutAmountInWords" 
                             class="mt-1 px-2 py-0.5 rounded-lg bg-[#a38c29]/10 border border-[#a38c29]/30 text-[#8a7522] font-extrabold text-[9.5px] capitalize tracking-wide shadow-2xs">
                            <span x-text="modalPayoutAmountInWords"></span>
                        </div>
                    </div>

                    {{-- Pay From Account --}}
                    <div class="space-y-1.5 relative" @click.outside="modalBankOpen = false">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-700">
                            PAY FROM ACCOUNT <span class="text-rose-500">*</span>
                        </label>
                        
                        <input type="hidden" name="company_bank_account_id" :value="modalData.company_bank_account_id">

                        <div @click="modalBankOpen = !modalBankOpen; if(modalBankOpen) { modalBankSearch = ''; $nextTick(() => $refs.modalBankSearchInput?.focus()); }"
                             class="w-full h-9 px-3 border rounded-xl text-xs font-bold text-slate-800 cursor-pointer flex items-center justify-between transition shadow-2xs"
                             :class="modalErrors.company_bank_account_id ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20' : (modalBankOpen ? 'bg-white border-[#a38c29] ring-2 ring-[#a38c29]/20 text-slate-900' : 'bg-white border-slate-300 hover:border-[#a38c29]/60 text-slate-800')">
                            <template x-if="modalSelectedBankAccount">
                                <div class="flex items-center gap-2 truncate">
                                    <span class="px-1.5 py-0.5 bg-[#a38c29]/10 text-[#8a7522] rounded font-bold text-[9px]" x-text="modalSelectedBankAccount.bank_name"></span>
                                    <span class="font-bold text-slate-800 truncate text-[11px]" x-text="modalSelectedBankAccount.account_name || modalSelectedBankAccount.bank_name"></span>
                                    <span class="text-slate-500 text-[9px] font-mono shrink-0" x-text="'(A/C: ' + (modalSelectedBankAccount.account_number || '—') + ')'"></span>
                                </div>
                            </template>
                            <template x-if="!modalSelectedBankAccount">
                                <span class="text-slate-400 font-medium">Select Company Bank Account...</span>
                            </template>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200 shrink-0" :class="modalBankOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                        <span x-show="modalErrors.company_bank_account_id" x-text="modalErrors.company_bank_account_id" class="text-[10px] font-bold text-rose-600 mt-1 block"></span>

                        {{-- Bank Balance in Words --}}
                        <div x-show="modalSelectedBankBalanceInWords" 
                             class="mt-1 px-2 py-0.5 rounded-lg bg-[#a38c29]/10 border border-[#a38c29]/30 text-[#8a7522] font-extrabold text-[9.5px] capitalize tracking-wide shadow-2xs">
                            <span x-text="modalSelectedBankBalanceInWords"></span>
                        </div>

                        {{-- Dropdown List --}}
                        <div x-show="modalBankOpen" 
                             x-transition
                             class="absolute left-0 right-0 z-50 mt-1 bg-white border-2 border-[#a38c29]/40 rounded-xl shadow-[0_12px_36px_-6px_rgba(163,140,41,0.25)] overflow-hidden max-h-56 flex flex-col"
                             style="display: none;">
                            <div class="p-2 border-b border-[#a38c29]/20 bg-[#a38c29]/10 sticky top-0 z-10">
                                <input type="text" 
                                       x-model="modalBankSearch" 
                                       x-ref="modalBankSearchInput"
                                       placeholder="Search bank name, account no..." 
                                       class="w-full pl-3 pr-3 py-1 bg-white border border-slate-300 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 rounded-lg text-xs font-medium focus:outline-none">
                            </div>

                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                <template x-for="acc in filteredModalBankAccounts" :key="acc.id">
                                    <div @click="modalData.company_bank_account_id = String(acc.id); modalBankOpen = false; modalBankSearch = ''"
                                         class="px-3 py-2 hover:bg-[#a38c29]/10 cursor-pointer flex items-center justify-between text-xs transition-colors"
                                         :class="String(modalData.company_bank_account_id) === String(acc.id) ? 'bg-[#a38c29]/15 font-bold border-l-4 border-[#a38c29]' : ''">
                                        <div class="flex flex-col min-w-0 pr-2">
                                            <div class="flex items-center gap-1.5 truncate">
                                                <span class="font-bold text-slate-900" x-text="acc.bank_name"></span>
                                                <span class="text-slate-500 font-medium truncate" x-text="'— ' + (acc.account_name || 'Account')"></span>
                                            </div>
                                            <div class="text-[9px] text-slate-400 font-mono mt-0.5 truncate" x-text="'A/C: ' + (acc.account_number || '—')"></div>
                                        </div>
                                        <div class="text-right font-mono shrink-0">
                                            <div class="text-[8px] text-slate-400 uppercase font-sans font-bold">Balance</div>
                                            <div class="font-bold text-slate-800 text-[11px]" x-text="formatCurrency(acc.current_balance !== null && acc.current_balance !== undefined ? acc.current_balance : (acc.opening_balance || 0))"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Row 3: Payment Mode & Payment Date --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Payment Mode --}}
                    <div class="space-y-1.5"
                         x-data="{
                            open: false,
                            popStyle: '',
                            get options() {
                                if (paymentModes && paymentModes.length > 0) {
                                    return paymentModes.map(pm => pm.name);
                                }
                                return ['Bank Transfer (NEFT / RTGS / IMPS)', 'Cheque', 'UPI / Online Payment', 'Cash'];
                            },
                            toggle() {
                                this.open = !this.open;
                                if (this.open) this.updatePos();
                            },
                            updatePos() {
                                const rect = this.$refs.payoutModeTrigger.getBoundingClientRect();
                                const spaceBelow = window.innerHeight - rect.bottom - 12;
                                const flipAbove = spaceBelow < 150;
                                const maxH = Math.max(120, Math.min(220, flipAbove ? rect.top - 16 : spaceBelow));
                                this.popStyle = flipAbove
                                    ? `position: fixed; top: ${rect.top - 4}px; left: ${rect.left}px; width: ${rect.width}px; max-height: ${maxH}px; transform: translateY(-100%); margin-top: 0; z-index: 9999;`
                                    : `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; width: ${rect.width}px; max-height: ${maxH}px; margin-top: 0; z-index: 9999;`;
                            },
                            choose(modeName) {
                                modalData.payment_mode = modeName;
                                delete modalErrors.payment_mode;
                                this.open = false;
                            }
                         }"
                         @click.outside="open = false"
                         @broker-payout-modal-state.window="open = false"
                         @keydown.escape.window="open = false">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-700">PAYMENT MODE <span class="text-rose-500">*</span></label>
                        <input type="hidden" name="payment_mode" :value="modalData.payment_mode">
                        <button type="button"
                                x-ref="payoutModeTrigger"
                                @click="toggle()"
                                class="erp-dropdown-trigger w-full"
                                :class="open ? 'active' : ''">
                            <span class="truncate text-xs font-bold text-slate-800" x-text="modalData.payment_mode || 'Select Payment Mode'">Select Payment Mode</span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29] shrink-0 ml-2" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="open" x-cloak :style="popStyle" class="erp-dropdown-popover" style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100">
                                <template x-for="modeName in options" :key="modeName">
                                    <div @click="choose(modeName)"
                                         class="erp-dropdown-option"
                                         :class="modalData.payment_mode === modeName ? 'selected' : ''">
                                        <span class="truncate" x-text="modeName"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Payment Date --}}
                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-700">PAYMENT DATE <span class="text-rose-500">*</span></label>
                        <input type="date" name="date" x-model="modalData.date"
                               @input="delete modalErrors.date"
                               :class="modalErrors.date ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20 focus:border-rose-500' : 'border-slate-300 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 bg-white focus:bg-white'"
                               class="w-full px-3 py-2 rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition shadow-2xs border">
                        <span x-show="modalErrors.date" x-text="modalErrors.date" class="text-[10px] font-bold text-rose-600 mt-1 block"></span>
                    </div>
                </div>

                {{-- Row 4: Transaction Ref & Remarks --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-700">TRANSACTION / CHEQUE / UTR NO. <span class="text-rose-500">*</span></label>
                        <input type="text" name="reference_no" x-model="modalData.reference_no"
                               @input="validatePayoutReference()"
                               @blur="validatePayoutReference()"
                               placeholder="e.g. UTR1087349137 or Cheque Ref"
                               :class="modalErrors.reference_no ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20 focus:border-rose-500' : 'border-slate-300 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 bg-white focus:bg-white'"
                               class="w-full px-3 py-2 rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition shadow-2xs border">
                        <span x-show="modalErrors.reference_no" x-text="modalErrors.reference_no" class="text-[10px] font-bold text-rose-600 mt-1 block"></span>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-700">REMARKS / NOTES (OPTIONAL)</label>
                        <input type="text" name="remarks" x-model="modalData.remarks"
                               placeholder="e.g. Commission clearance for sale"
                               class="w-full px-3 py-2 border border-slate-300 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 bg-white focus:bg-white rounded-xl text-xs font-medium text-slate-800 focus:outline-none transition shadow-2xs">
                    </div>
                </div>

                {{-- Is Historical --}}
                <div class="space-y-1.5">
                    <label class="flex items-start gap-2 cursor-pointer p-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100/50 transition w-fit pr-6">
                        <div class="pt-0.5">
                            <input type="checkbox" name="is_historical" x-model="modalData.is_historical" value="1" class="w-4 h-4 text-[#a38c29] bg-white border-slate-300 rounded focus:ring-[#a38c29] focus:ring-2 cursor-pointer">
                        </div>
                        <div class="flex flex-col">
                            <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">Is Historical <span class="text-slate-400 normal-case font-medium tracking-normal ml-1">(Bypass Bank Balance)</span></span>
                            <span class="text-[10px] text-slate-500 font-medium">Voucher will be created but the company bank balance will not be updated.</span>
                        </div>
                    </label>
                </div>

                {{-- Live Error Banner --}}
                <template x-if="modalErrorMessage">
                    <div class="p-3 bg-rose-50 border border-rose-200 rounded-xl flex items-center gap-2.5 text-rose-700 text-xs font-bold shadow-2xs">
                        <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span x-text="modalErrorMessage"></span>
                    </div>
                </template>

                {{-- Live Dynamic Financial Impact Cards --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    
                    {{-- Left Card: Bank Treasury Outflow Impact --}}
                    <div class="bg-gradient-to-br from-slate-50 to-white rounded-xl p-3.5 border border-slate-200/90 shadow-2xs space-y-2.5">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <div class="w-5 h-5 rounded-md bg-[#a38c29]/10 text-[#a38c29] flex items-center justify-center shrink-0">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                </div>
                                <span class="text-[10px] font-black uppercase tracking-wider text-slate-800 truncate">
                                    Bank Treasury Source
                                </span>
                            </div>
                            <template x-if="modalSelectedBankAccount">
                                <span class="px-2 py-0.5 rounded text-[9.5px] font-bold font-mono bg-blue-50 text-blue-700 border border-blue-200/80 shrink-0"
                                      x-text="modalSelectedBankAccount.bank_name">
                                </span>
                            </template>
                        </div>

                        <template x-if="modalSelectedBankAccount">
                            <div class="space-y-2 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10.5px] font-bold text-slate-500">Current Ledger Balance:</span>
                                    <span class="font-mono font-black text-slate-900 text-xs shrink-0 inline-block cursor-help" :data-amt-words="modalSelectedBankBalance" x-text="formatCurrency(modalSelectedBankBalance)"></span>
                                </div>
                                
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10.5px] font-bold text-slate-500">Post-Payout Projected:</span>
                                    <span class="font-mono font-black text-xs shrink-0 inline-block cursor-help" 
                                          :class="modalBankBalanceAfterPayout < 0 ? 'text-rose-600 font-black' : 'text-emerald-700'" 
                                          :data-amt-words="modalBankBalanceAfterPayout"
                                          x-text="formatCurrency(modalBankBalanceAfterPayout)"></span>
                                </div>

                                <div class="pt-1.5 border-t border-slate-100 flex items-center justify-between">
                                    <span class="text-[9.5px] font-bold uppercase tracking-wide text-slate-400">Funds Status</span>
                                    <span class="px-2 py-0.5 rounded text-[9px] font-extrabold uppercase tracking-wider"
                                          :class="modalBankBalanceAfterPayout < 0 ? 'bg-rose-100 text-rose-800' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
                                          x-text="modalBankBalanceAfterPayout < 0 ? 'Insufficient Balance' : 'Sufficient Funds'">
                                    </span>
                                </div>
                            </div>
                        </template>

                        <template x-if="!modalSelectedBankAccount">
                            <div class="py-4 text-center text-slate-400 italic text-[11px]">
                                Select a company bank account to preview treasury impact.
                            </div>
                        </template>
                    </div>

                    {{-- Right Card: Broker Settlement & Balance Impact --}}
                    <div class="bg-gradient-to-br from-slate-50 to-white rounded-xl p-3.5 border border-slate-200/90 shadow-2xs space-y-2.5">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <div class="w-5 h-5 rounded-md bg-[#a38c29]/10 text-[#a38c29] flex items-center justify-center shrink-0">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                </div>
                                <span class="text-[10px] font-black uppercase tracking-wider text-slate-800 truncate"
                                      x-text="modalSelectedSale ? 'Deal Settlement Balance' : 'Broker Payable Balance'">
                                </span>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[9.5px] font-bold uppercase tracking-wider bg-[#a38c29]/10 text-[#8a7522] border border-[#a38c29]/20 shrink-0"
                                  x-text="modalSelectedSale ? 'Specific Deal' : 'All Deals'">
                            </span>
                        </div>

                        <div class="space-y-2 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10.5px] font-bold text-slate-500" x-text="modalSelectedSale ? 'Available Sale Liability:' : 'Available Payable Bal:'"></span>
                                <span class="font-mono font-bold text-emerald-700 text-xs shrink-0 inline-block cursor-help" :data-amt-words="modalMaxPayable" x-text="formatCurrency(modalMaxPayable)"></span>
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10.5px] font-bold text-slate-500">Payout Outflow Amount:</span>
                                <span class="font-mono font-bold text-rose-600 text-xs shrink-0 inline-block cursor-help" :data-amt-words="modalPayoutAmount > 0 ? modalPayoutAmount : ''" x-text="'- ' + formatCurrency(modalPayoutAmount)"></span>
                            </div>

                            <div class="pt-1.5 border-t border-slate-100 flex items-center justify-between gap-2">
                                <span class="text-[10.5px] font-black text-slate-900 uppercase tracking-tight" x-text="modalSelectedSale ? 'Sale Bal After Payout:' : 'Broker Bal After Payout:'"></span>
                                <span class="font-mono font-black text-slate-900 text-xs shrink-0 px-2 py-0.5 rounded bg-slate-100 border border-slate-200/90 inline-block cursor-help" 
                                      :data-amt-words="modalBalanceAfterPayout"
                                      x-text="formatCurrency(modalBalanceAfterPayout)"></span>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- Actions --}}
                <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button" @click="payoutModalOpen = false" 
                            class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-black uppercase rounded-xl transition cursor-pointer">
                        CANCEL
                    </button>
                    <button type="submit" 
                            :disabled="Boolean(modalErrorMessage) || !modalData.broker_id || !modalData.company_bank_account_id"
                            :class="Boolean(modalErrorMessage) || !modalData.broker_id || !modalData.company_bank_account_id ? 'opacity-50 cursor-not-allowed bg-slate-400' : 'bg-[#a38c29] hover:bg-[#8a7522] cursor-pointer shadow-md'"
                            class="px-5 py-2 text-white text-xs font-black uppercase tracking-wider rounded-xl transition inline-flex items-center gap-2">
                        <span>CONFIRM & POST PAYOUT</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── COMPREHENSIVE BROKER TRANSACTION VIEW MODAL ── --}}
    <template x-teleport="body">
        <div x-show="viewModalOpen" 
             class="fixed inset-0 top-0 left-0 w-screen h-screen z-[99999] flex items-center justify-center p-3 sm:p-5 bg-slate-950/60 backdrop-blur-xs" 
             style="display: none;" 
             x-transition.opacity>
            <div class="w-full max-w-4xl max-h-[90vh] bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col border border-slate-800/80 my-auto" 
                 @click.away="viewModalOpen = false">
                
                {{-- 1. Sticky Luxury Modal Header --}}
                <div class="bg-gradient-to-r from-slate-950 via-[#2a2415] to-slate-950 px-6 sm:px-8 py-5 text-white flex items-center justify-between relative overflow-hidden border-b border-slate-800/80 shrink-0">
                    <div class="flex items-center gap-3.5 relative z-10">
                        <div class="w-10 h-10 rounded-xl bg-[#a38c29]/20 text-[#f3e5ab] flex items-center justify-center shadow-inner border border-[#a38c29]/30">
                            <svg class="w-5 h-5 text-[#f3e5ab]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40"
                                      x-text="(selectedLedgerEntry?.entry_type === 'payout' || selectedLedgerEntry?.debit > 0) ? 'BROKER DISBURSEMENT VOUCHER' : 'COMMISSION ALLOCATION SHARE'">
                                </span>
                                <!-- <span class="text-[10px] text-slate-400 font-mono font-semibold" x-text="selectedLedgerEntry?.ref_no || ''"></span> -->
                            </div>
                            <h3 class="font-black text-base uppercase tracking-wider text-white mt-0.5 flex items-center gap-2"
                                x-text="(selectedLedgerEntry?.entry_type === 'payout' || selectedLedgerEntry?.debit > 0) ? 'BROKER PAYOUT DETAILS' : 'COMMISSION TRANSACTION DETAILS'">
                            </h3>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 relative z-10">
                        {{-- Status Badge in Header --}}
                        <template x-if="selectedLedgerEntry">
                            <div>
                                <template x-if="selectedLedgerEntry.entry_type === 'payout' || selectedLedgerEntry.debit > 0">
                                    <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-rose-500/20 text-rose-300 border border-rose-500/30 shadow-2xs">
                                        💸 Payout Released
                                    </span>
                                </template>
                                <template x-if="!(selectedLedgerEntry.entry_type === 'payout' || selectedLedgerEntry.debit > 0)">
                                    <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider border shadow-2xs"
                                          :class="{
                                              'bg-emerald-500/20 text-emerald-300 border-emerald-500/30': selectedLedgerEntry.status === 'paid' || (selectedLedgerEntry.remaining_amount !== undefined && selectedLedgerEntry.remaining_amount <= 0),
                                              'bg-amber-500/20 text-amber-300 border-amber-500/30': selectedLedgerEntry.status === 'partial' || (selectedLedgerEntry.paid_amount > 0 && selectedLedgerEntry.remaining_amount > 0),
                                              'bg-blue-500/20 text-blue-300 border-blue-500/30': selectedLedgerEntry.status === 'pending' || selectedLedgerEntry.status === 'payable'
                                          }"
                                          x-text="selectedLedgerEntry.status === 'paid' || (selectedLedgerEntry.remaining_amount !== undefined && selectedLedgerEntry.remaining_amount <= 0) ? '✓ Fully Cleared' : (selectedLedgerEntry.status === 'partial' ? '⏳ Partially Paid' : '📋 Payable Share')">
                                    </span>
                                </template>
                            </div>
                        </template>
                        <button type="button" @click="viewModalOpen = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-sm transition cursor-pointer" title="Close Modal">✕</button>
                    </div>
                </div>

                {{-- 2. Scrollable Modal Body --}}
                <div class="p-4 sm:p-5 space-y-3 overflow-y-auto flex-1 bg-slate-50 min-h-0">
                    
                    {{-- A. Top 4 Highlight Cards Strip (Matching Common ERP Modal Card Standard) --}}
                    <div class="bg-white border border-slate-200/90 rounded-2xl p-2.5 shadow-2xs">
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
                            
                            {{-- Card 1: Commission Amount / Disbursed Payout --}}
                            <div class="flex items-center gap-2.5 bg-slate-50/80 rounded-xl p-2.5">
                                <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                                     :class="(selectedLedgerEntry?.credit > 0) ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600'">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block leading-tight"
                                          x-text="(selectedLedgerEntry?.credit > 0) ? 'Commission Amount' : 'Disbursed Payout'">
                                    </span>
                                    <span class="text-xs font-bold font-mono truncate inline-block mt-0.5 cursor-help"
                                          :class="(selectedLedgerEntry?.credit > 0) ? 'text-emerald-700 font-extrabold' : 'text-rose-700 font-extrabold'"
                                          :data-amt-words="selectedLedgerEntry?.credit > 0 ? selectedLedgerEntry.credit : (selectedLedgerEntry?.debit || 0)"
                                          x-text="formatCurrency(selectedLedgerEntry?.credit > 0 ? selectedLedgerEntry.credit : selectedLedgerEntry?.debit)">
                                    </span>
                                    <span class="text-[9px] text-slate-500 font-medium block truncate"
                                          x-text="(selectedLedgerEntry?.credit > 0) ? 'Allocated Credit Share' : 'Released Treasury Debit'">
                                    </span>
                                </div>
                            </div>

                            {{-- Card 2: Classification --}}
                            <div class="flex items-center gap-2.5 bg-slate-50/80 rounded-xl p-2.5">
                                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block leading-tight">Classification</span>
                                    <span class="text-slate-800 text-xs font-bold truncate block mt-0.5"
                                          x-text="(selectedLedgerEntry?.credit > 0) ? 'Commission Share' : (selectedLedgerEntry?.payment_mode || 'Bank Transfer')">
                                    </span>
                                    <span class="text-[9px] font-mono text-slate-500 font-medium block truncate"
                                          x-text="selectedLedgerEntry?.ref_no || 'Ref'">
                                    </span>
                                </div>
                            </div>

                            {{-- Card 3: Posting Date --}}
                            <div class="flex items-center gap-2.5 bg-slate-50/80 rounded-xl p-2.5">
                                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block leading-tight">Posting Date</span>
                                    <span class="text-slate-800 font-mono text-xs font-bold truncate block mt-0.5"
                                          x-text="formatDate(selectedLedgerEntry?.date)">
                                    </span>
                                    <span class="text-[9px] text-slate-500 font-medium block truncate">Recorded In Ledger</span>
                                </div>
                            </div>

                            {{-- Card 4: Payable Balance --}}
                            <div class="flex items-center gap-2.5 bg-slate-50/80 rounded-xl p-2.5">
                                <div class="w-8 h-8 rounded-lg bg-amber-50 text-[#a38c29] flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5 5 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5 5 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block leading-tight">Payable Balance</span>
                                    <span class="text-xs font-extrabold font-mono text-[#a38c29] truncate inline-block mt-0.5 cursor-help"
                                          :data-amt-words="selectedLedgerEntry?.running_balance ?? 0"
                                          x-text="formatCurrency(selectedLedgerEntry?.running_balance)">
                                    </span>
                                    <span class="text-[9px] text-slate-500 font-medium block truncate">Balance Owed After Entry</span>
                                </div>
                            </div>

                        </div>
                    </div>

                    {{-- Horizontal Particulars & Narration Bar --}}
                    <div class="bg-white border border-slate-200/90 rounded-xl px-4 py-2.5 text-xs flex items-center justify-between gap-3 shadow-2xs">
                        <div class="flex items-center gap-2 min-w-0 flex-1">
                            <span class="text-[9px] font-extrabold text-slate-400 uppercase tracking-widest shrink-0">NOTES / NARRATION:</span>
                            <span class="text-slate-800 font-semibold truncate text-xs" x-text="selectedLedgerEntry ? (selectedLedgerEntry.description || 'No description recorded.') : '—'"></span>
                        </div>
                        <div class="px-2.5 py-0.5 rounded-lg bg-[#a38c29]/10 border border-[#a38c29]/30 text-[#8a7522] font-extrabold text-[9.5px] capitalize tracking-wide shadow-2xs shrink-0"
                             x-show="selectedLedgerEntry">
                            <span x-text="numberToWords(selectedLedgerEntry?.credit > 0 ? selectedLedgerEntry.credit : selectedLedgerEntry?.debit)"></span>
                        </div>
                    </div>

                    {{-- B. Two-Column Grid: Broker/Account vs Transaction Details --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs font-semibold">
                        
                        {{-- Left Card: Broker & Financial Account Profile --}}
                        <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 shadow-2xs space-y-2.5">
                            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                                <div class="flex items-center gap-1.5 text-xs font-bold text-slate-800 uppercase tracking-wider">
                                    <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                    <span>BROKER PROFILE & ACCOUNT</span>
                                </div>
                                <template x-if="selectedLedgerEntry?.broker_id">
                                    <button type="button" 
                                            @click="filters.broker_id = String(selectedLedgerEntry.broker_id); viewModalOpen = false; currentPage = 1"
                                            class="text-[9.5px] font-extrabold text-[#a38c29] hover:text-[#8a7522] uppercase tracking-wider transition hover:underline cursor-pointer">
                                        Filter Statement →
                                    </button>
                                </template>
                            </div>

                            <div class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-xs">
                                <div>
                                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Broker / Agency Name</span>
                                    <span class="text-xs font-extrabold text-slate-900 block mt-0.5 truncate" x-text="selectedLedgerEntry?.broker_name || '—'"></span>
                                </div>
                                <div>
                                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Default Commission</span>
                                    <span class="inline-block px-1.5 py-0.2 rounded text-[10.5px] bg-[#a38c29]/10 text-[#8a7522] font-mono font-bold mt-0.5" 
                                          x-text="(Number(selectedLedgerEntry?.broker_commission_pct || 0).toFixed(2)) + '%'">
                                    </span>
                                </div>
                                <div>
                                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Reference / Voucher</span>
                                    <span class="font-mono font-bold text-slate-800 text-xs block mt-0.5 truncate" x-text="selectedLedgerEntry?.ref_no || '—'"></span>
                                </div>
                                <div>
                                    <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Account Code</span>
                                    <span class="font-mono font-bold text-slate-700 text-xs block mt-0.5" x-text="selectedLedgerEntry?.linked_account_code || '—'"></span>
                                </div>
                            </div>

                            <div class="p-2.5 bg-slate-50/80 rounded-xl border border-slate-200/80 space-y-1.5 mt-1">
                                <div class="flex justify-between items-center text-xs">
                                    <span class="text-[9.5px] font-bold text-slate-500 uppercase tracking-wider">Linked Ledger Account:</span>
                                    <span class="font-extrabold text-slate-900 text-right truncate max-w-[190px]" x-text="selectedLedgerEntry?.linked_account_name || 'Brokerage Ledger'"></span>
                                </div>
                                <div class="flex justify-between items-center text-xs pt-1 border-t border-slate-200/60">
                                    <span class="text-[9.5px] font-bold text-slate-500 uppercase tracking-wider">Running Broker Balance:</span>
                                    <span class="font-mono font-black text-[#a38c29]" x-text="formatCurrency(selectedLedgerEntry?.running_balance)"></span>
                                </div>
                            </div>
                        </div>

                        {{-- Right Card: Context-Sensitive Details (Commission Deal vs Bank Disbursement) --}}
                        <div class="bg-white rounded-xl border border-slate-200/90 p-3.5 shadow-2xs space-y-2.5">
                            
                            {{-- CASE A: Commission Allocation Details --}}
                            <template x-if="selectedLedgerEntry?.credit > 0">
                                <div class="space-y-2.5">
                                    <div class="flex items-center gap-1.5 text-xs font-bold text-slate-800 uppercase tracking-wider border-b border-slate-100 pb-2">
                                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                        </svg>
                                        <span>ASSOCIATED PROPERTY & DEAL</span>
                                    </div>

                                    <div class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-xs">
                                        <div>
                                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Project</span>
                                            <span class="text-xs font-bold text-slate-900 block mt-0.5 truncate" x-text="selectedLedgerEntry?.project_name || '—'"></span>
                                        </div>
                                        <div>
                                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Unit / Door</span>
                                            <span class="inline-block px-1.5 py-0.2 rounded text-[10.5px] bg-slate-100 font-extrabold border border-slate-200 text-slate-800 mt-0.5" 
                                                  x-text="selectedLedgerEntry?.unit_number ? ('Unit: ' + selectedLedgerEntry.unit_number) : (selectedLedgerEntry?.unit_door || '—')">
                                            </span>
                                        </div>
                                        <div>
                                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Customer Name</span>
                                            <span class="font-bold text-slate-800 text-xs block mt-0.5 truncate" x-text="selectedLedgerEntry?.customer_name || '—'"></span>
                                        </div>
                                        <div>
                                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Sale Agreement Value</span>
                                            <span class="font-mono font-bold text-slate-900 text-xs block mt-0.5" x-text="selectedLedgerEntry?.deal_value ? formatCurrency(selectedLedgerEntry.deal_value) : '—'"></span>
                                        </div>
                                    </div>

                                    {{-- Commission Breakdown Card --}}
                                    <div class="p-2.5 bg-slate-50/80 rounded-xl border border-slate-200/80 space-y-1.5 mt-1">
                                        <div class="flex justify-between items-center text-xs">
                                            <span class="text-[9.5px] font-bold text-slate-500 uppercase tracking-wider">Total Commission Allocated:</span>
                                            <span class="font-mono font-bold text-emerald-700" x-text="formatCurrency(selectedLedgerEntry?.commission_amount || selectedLedgerEntry?.credit)"></span>
                                        </div>
                                        <div class="flex justify-between items-center text-xs">
                                            <span class="text-[9.5px] font-bold text-slate-500 uppercase tracking-wider">Paid Out / Disbursed:</span>
                                            <span class="font-mono font-bold text-rose-600" x-text="formatCurrency(selectedLedgerEntry?.paid_amount || 0)"></span>
                                        </div>
                                        <div class="flex justify-between items-center text-xs pt-1 border-t border-slate-200/60">
                                            <span class="text-[9.5px] font-black text-slate-700 uppercase tracking-wider">Remaining Unpaid Share:</span>
                                            <span class="font-mono font-black text-[#a38c29]" x-text="formatCurrency(selectedLedgerEntry?.remaining_amount !== undefined ? selectedLedgerEntry.remaining_amount : Math.max(0, (selectedLedgerEntry?.credit || 0) - (selectedLedgerEntry?.paid_amount || 0)))"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- CASE B: Payout Disbursement Details --}}
                            <template x-if="!(selectedLedgerEntry?.credit > 0)">
                                <div class="space-y-2.5">
                                    <div class="flex items-center gap-1.5 text-xs font-bold text-slate-800 uppercase tracking-wider border-b border-slate-100 pb-2">
                                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                        </svg>
                                        <span>DISBURSING TREASURY & BANK</span>
                                    </div>

                                    <div class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-xs">
                                        <div>
                                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Company Bank Account</span>
                                            <span class="text-xs font-bold text-slate-900 block mt-0.5 truncate" x-text="selectedLedgerEntry?.company_bank_account_name || 'Source Bank Account'"></span>
                                        </div>
                                        <div>
                                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Bank Account No</span>
                                            <span class="font-mono font-bold text-slate-700 text-xs block mt-0.5 truncate" x-text="selectedLedgerEntry?.company_bank_account_number || '—'"></span>
                                        </div>
                                        <div>
                                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Payment Mode</span>
                                            <span class="font-bold text-slate-800 text-xs block mt-0.5" x-text="selectedLedgerEntry?.payment_mode || 'Bank Transfer'"></span>
                                        </div>
                                        <div>
                                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Reference / Cheque</span>
                                            <span class="font-mono font-bold text-slate-900 text-xs block mt-0.5 truncate" x-text="selectedLedgerEntry?.ref_no || '—'"></span>
                                        </div>
                                    </div>

                                    <div class="p-2.5 bg-slate-50/80 rounded-xl border border-slate-200/80 space-y-1.5 mt-1">
                                        <div class="flex justify-between items-center text-xs" x-show="selectedLedgerEntry?.project_name">
                                            <span class="text-[9.5px] font-bold text-slate-500 uppercase tracking-wider">Associated Project:</span>
                                            <span class="font-bold text-slate-800 truncate max-w-[190px]" x-text="selectedLedgerEntry?.project_name"></span>
                                        </div>
                                        <div class="flex justify-between items-center text-xs pt-0.5">
                                            <span class="text-[9.5px] font-bold text-slate-500 uppercase tracking-wider">Disbursed Amount:</span>
                                            <span class="font-mono font-black text-rose-600 text-sm" x-text="formatCurrency(selectedLedgerEntry?.debit || 0)"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>

                        </div>
                    </div>

                </div>

                {{-- 3. Sticky Modal Footer Action Bar (Always Visible at First View) --}}
                <div class="px-6 sm:px-8 py-4 bg-white border-t border-slate-200/80 flex items-center justify-between shrink-0 shadow-[0_-4px_16px_rgba(0,0,0,0.04)]">
                    <button type="button" @click="viewModalOpen = false" 
                            class="h-10 px-6 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition uppercase cursor-pointer">
                        Close
                    </button>

                    <div class="flex items-center gap-2.5">
                        {{-- Download Receipt Button --}}
                        <button type="button" @click="downloadReceiptPdf(selectedLedgerEntry)"
                                class="h-10 px-5 bg-[#09876B]/10 hover:bg-[#09876B]/20 text-[#09876B] hover:text-[#076852] border border-[#09876B]/30 font-bold rounded-xl text-xs uppercase tracking-wider transition flex items-center gap-2 cursor-pointer shadow-2xs">
                            <svg class="w-4 h-4 text-[#09876B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11v6m0 0l-2-2m2 2l2-2"/></svg>
                            <span>Print / Save Receipt</span>
                        </button>

                        {{-- If it's a commission entry with unpaid amount, allow quick Payout Recording --}}
                        <template x-if="selectedLedgerEntry?.credit > 0 && (selectedLedgerEntry?.remaining_amount > 0 || (selectedLedgerEntry?.status !== 'paid' && !selectedLedgerEntry?.paid_amount))">
                            <button type="button" 
                                    @click="viewModalOpen = false; openPayoutModal(selectedLedgerEntry.broker_id, selectedLedgerEntry.commission_entry_id)"
                                    class="h-10 px-6 bg-[#a38c29] hover:bg-[#8a7522] text-white font-black rounded-xl text-xs uppercase tracking-wider transition shadow-md shadow-[#a38c29]/20 flex items-center gap-2 cursor-pointer active:scale-95">
                                <span>Record Payout for this Deal</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </button>
                        </template>
                    </div>
                </div>

            </div>
        </div>
    </template>

</div>

<script>
function numberToWords(val) {
    let num = Math.floor(parseFloat(val) || 0);
    if (!num || num <= 0) return '';
    const a = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    function toWords(n) {
        if (n < 20) return a[n];
        let digit = n % 10;
        return b[Math.floor(n / 10)] + (digit ? ' ' + a[digit] : '');
    }
    let str = '';
    let crore = Math.floor(num / 10000000);
    num %= 10000000;
    let lakh = Math.floor(num / 100000);
    num %= 100000;
    let thousand = Math.floor(num / 1000);
    num %= 1000;
    let hundred = Math.floor(num / 100);
    let rest = num % 100;
    if (crore > 0) str += toWords(crore) + ' Crore ';
    if (lakh > 0) str += toWords(lakh) + ' Lakh ';
    if (thousand > 0) str += toWords(thousand) + ' Thousand ';
    if (hundred > 0) str += toWords(hundred) + ' Hundred ';
    if (rest > 0) str += (str !== '' ? 'and ' : '') + toWords(rest) + ' ';
    return str.trim() + ' Rupees Only';
}

function brokerPayoutApp() {
    return {
        rawLedger: @json($runningLedger) || [],
        brokers: @json($brokers) || [],
        projects: @json($projects) || [],
        companyBankAccounts: @json($companyBankAccounts) || [],
        paymentModes: @json($paymentModes) || [],
        existingReferenceNos: @json($existingReferenceNos ?? []),

        brokerFilterOpen: false,
        brokerFilterSearch: '',
        projectFilterOpen: false,
        fyFilterOpen: false,
        statusFilterOpen: false,

        filters: {
            broker_id: '',
            project_id: '',
            financial_year: 'All',
            status: '',
            date_range: 'inception',
            from_date: '',
            to_date: ''
        },

        financialYearsList: [
            { value: '2026-27', label: 'FY 2026-27', start: '2026-04-01', end: '2027-03-31', range: 'Apr 26 - Mar 27' },
            { value: '2025-26', label: 'FY 2025-26', start: '2025-04-01', end: '2026-03-31', range: 'Apr 25 - Mar 26' },
            { value: '2024-25', label: 'FY 2024-25', start: '2024-04-01', end: '2025-03-31', range: 'Apr 24 - Mar 25' },
            { value: '2023-24', label: 'FY 2023-24', start: '2023-04-01', end: '2024-03-31', range: 'Apr 23 - Mar 24' },
            { value: '2022-23', label: 'FY 2022-23', start: '2022-04-01', end: '2023-03-31', range: 'Apr 22 - Mar 23' },
            { value: '2021-22', label: 'FY 2021-22', start: '2021-04-01', end: '2022-03-31', range: 'Apr 21 - Mar 22' },
            { value: '2020-21', label: 'FY 2020-21', start: '2020-04-01', end: '2021-03-31', range: 'Apr 20 - Mar 21' },
            { value: '2019-20', label: 'FY 2019-20', start: '2019-04-01', end: '2020-03-31', range: 'Apr 19 - Mar 20' },
            { value: '2018-19', label: 'FY 2018-19', start: '2018-04-01', end: '2019-03-31', range: 'Apr 18 - Mar 19' },
            { value: '2017-18', label: 'FY 2017-18', start: '2017-04-01', end: '2018-03-31', range: 'Apr 17 - Mar 18' },
            { value: '2016-17', label: 'FY 2016-17', start: '2016-04-01', end: '2017-03-31', range: 'Apr 16 - Mar 17' },
            { value: '2015-16', label: 'FY 2015-16', start: '2015-04-01', end: '2016-03-31', range: 'Apr 15 - Mar 16' },
            { value: '2014-15', label: 'FY 2014-15', start: '2014-04-01', end: '2015-03-31', range: 'Apr 14 - Mar 15' }
        ],

        currentPage: 1,
        perPage: 10,
        perPageDropdownOpen: false,

        payoutModalOpen: false,
        viewModalOpen: false,
        selectedLedgerEntry: null,

        openViewModal(entry) {
            this.selectedLedgerEntry = entry;
            this.viewModalOpen = true;
        },

        modalBankOpen: false,
        modalBankSearch: '',
        modalBrokerOpen: false,
        modalBrokerSearch: '',
        modalSaleOpen: false,
        modalSaleSearch: '',
        modalErrors: {
            @if($errors->has('reference_no'))
            reference_no: @json($errors->first('reference_no')),
            @endif
        },
        modalData: {
            broker_id: '',
            commission_entry_id: '',
            company_bank_account_id: '',
            amount: 0,
            payment_mode: 'Bank Transfer (NEFT / RTGS / IMPS)',
            reference_no: '',
            date: new Date().toISOString().split('T')[0],
            remarks: '',
            is_historical: false
        },

        getDefaultPaymentMode() {
            const list = this.paymentModes || [];
            const found = list.find(pm => 
                (pm.code && (pm.code.toUpperCase() === 'BANK_TRANSFER' || pm.code.toUpperCase() === 'BANK')) ||
                (pm.name && pm.name.toLowerCase().includes('bank transfer'))
            );
            return found ? found.name : (list.length > 0 ? list[0].name : 'Bank Transfer (NEFT / RTGS / IMPS)');
        },

        isPrinting: false,

        init() {
            if (this.companyBankAccounts.length > 0) {
                this.modalData.company_bank_account_id = String(this.companyBankAccounts[0].id);
            }
            if (this.projects.length > 0) {
                const activeProj = this.projects.find(p => Boolean(p.is_active)) || this.projects[0];
                this.filters.project_id = String(activeProj.id);
            }
            this.modalData.payment_mode = this.getDefaultPaymentMode();
            window.addEventListener('beforeprint', () => { this.isPrinting = true; });
            window.addEventListener('afterprint', () => { this.isPrinting = false; });
        },

        formatBrokeragesList(brokerages, broker) {
            if (!brokerages || !Array.isArray(brokerages)) return [];
            return brokerages.map(entry => {
                const commAmt = Number(entry.commission_amount || 0);
                const paidAmt = Number(entry.paid_amount || 0);
                const remaining = Math.max(0, commAmt - paidAmt);
                const saleNo = entry.sale?.sale_number || ('Deal #' + entry.id);
                const unitDoor = entry.sale?.unit?.door_no ? `Unit ${entry.sale.unit.door_no}` : '';
                const customerName = entry.sale?.customer?.name || '';
                const projectName = entry.sale?.project?.name || '';
                
                let details = [];
                if (broker && broker.name) details.push(`Broker: ${broker.name}`);
                if (projectName) details.push(projectName);
                if (unitDoor) details.push(unitDoor);
                if (customerName) details.push(customerName);
                const subDetails = details.join(' • ');
                
                let label = `Sale #${saleNo}`;
                if (details.length > 0) {
                    label += ` (${details.join(' - ')})`;
                }
                label += ` — Unpaid: ${this.formatCurrency(remaining)}`;

                return {
                    id: String(entry.id),
                    broker_id: broker ? String(broker.id) : '',
                    broker_name: broker ? broker.name : 'Broker',
                    sale_id: entry.sale_id,
                    sale_number: saleNo,
                    subDetails: subDetails,
                    label: label,
                    commission_amount: commAmt,
                    paid_amount: paidAmt,
                    remaining: remaining,
                    status: entry.status || 'pending'
                };
            });
        },

        get modalBrokerSales() {
            if (this.modalData.broker_id) {
                const b = this.brokers.find(m => String(m.id) === String(this.modalData.broker_id));
                if (!b || !b.brokerages) return [];
                return this.formatBrokeragesList(b.brokerages, b);
            }
            let all = [];
            (this.brokers || []).forEach(b => {
                if (b && b.brokerages && b.brokerages.length > 0) {
                    all = all.concat(this.formatBrokeragesList(b.brokerages, b));
                }
            });
            return all;
        },

        get modalSelectedSale() {
            if (!this.modalData.commission_entry_id) return null;
            return this.modalBrokerSales.find(s => String(s.id) === String(this.modalData.commission_entry_id)) || null;
        },

        get modalSelectedBroker() {
            if (!this.modalData.broker_id) return null;
            return this.brokers.find(m => String(m.id) === String(this.modalData.broker_id)) || null;
        },

        get filteredModalBrokers() {
            const list = this.brokers || [];
            if (!this.modalBrokerSearch || !this.modalBrokerSearch.trim()) return list;
            const q = this.modalBrokerSearch.toLowerCase().trim();
            return list.filter(b => b.name && b.name.toLowerCase().includes(q));
        },

        get filteredModalSales() {
            const list = this.modalBrokerSales || [];
            if (!this.modalSaleSearch || !this.modalSaleSearch.trim()) return list;
            const q = this.modalSaleSearch.toLowerCase().trim();
            return list.filter(s => 
                (s.sale_number && s.sale_number.toLowerCase().includes(q)) ||
                (s.broker_name && s.broker_name.toLowerCase().includes(q)) ||
                (s.label && s.label.toLowerCase().includes(q)) ||
                (s.subDetails && s.subDetails.toLowerCase().includes(q))
            );
        },

        get modalMaxPayable() {
            if (this.modalSelectedSale) {
                return this.modalSelectedSale.remaining;
            }
            return this.modalSelectedBrokerBalance;
        },

        openPayoutModal(brokerId = null, commissionEntryId = null) {
            this.modalErrors = {};
            this.modalBankOpen = false;
            this.modalBankSearch = '';
            this.modalBrokerOpen = false;
            this.modalBrokerSearch = '';
            this.modalSaleOpen = false;
            this.modalSaleSearch = '';
            const firstBankId = (this.companyBankAccounts.length > 0) ? String(this.companyBankAccounts[0].id) : '';
            
            let selectedBroker = null;
            if (brokerId) {
                selectedBroker = this.brokers.find(b => String(b.id) === String(brokerId)) || null;
            }
            if (!selectedBroker && commissionEntryId) {
                for (const b of this.brokers) {
                    if (b.brokerages && b.brokerages.some(entry => String(entry.id) === String(commissionEntryId))) {
                        selectedBroker = b;
                        break;
                    }
                }
            }

            const defaultPayMode = this.getDefaultPaymentMode();

            this.modalErrors = {};
            this.modalData = {
                broker_id: selectedBroker ? String(selectedBroker.id) : '',
                commission_entry_id: commissionEntryId ? String(commissionEntryId) : '',
                company_bank_account_id: firstBankId,
                amount: 0,
                payment_mode: defaultPayMode,
                reference_no: '',
                date: new Date().toISOString().split('T')[0],
                remarks: '',
                is_historical: false
            };

            this.modalData.amount = selectedBroker ? this.modalMaxPayable : 0;
            window.dispatchEvent(new CustomEvent('broker-payout-modal-state'));
            this.payoutModalOpen = true;
        },

        selectModalBroker(brokerId) {
            this.modalData.broker_id = String(brokerId);
            this.modalBrokerOpen = false;
            this.modalBrokerSearch = '';
            this.onModalBrokerChange();
        },

        selectModalSale(saleId) {
            if (!saleId) {
                this.modalData.commission_entry_id = '';
                this.modalSaleOpen = false;
                this.modalSaleSearch = '';
                this.onModalSaleChange();
                return;
            }

            const sale = this.modalBrokerSales.find(s => String(s.id) === String(saleId));
            if (sale) {
                if (sale.broker_id) {
                    this.modalData.broker_id = String(sale.broker_id);
                    delete this.modalErrors.broker_id;
                }
                this.modalData.commission_entry_id = String(sale.id);
                delete this.modalErrors.commission_entry_id;
                this.modalSaleOpen = false;
                this.modalSaleSearch = '';
                this.onModalSaleChange();
            }
        },

        onModalBrokerChange() {
            delete this.modalErrors.broker_id;
            delete this.modalErrors.commission_entry_id;
            delete this.modalErrors.amount;
            this.modalData.commission_entry_id = '';
            this.modalData.amount = this.modalMaxPayable;
        },

        onModalSaleChange() {
            delete this.modalErrors.commission_entry_id;
            delete this.modalErrors.amount;
            this.modalData.amount = this.modalMaxPayable;
        },

        validatePayoutReference() {
            const raw = String(this.modalData.reference_no || '').trim();
            const nextErrors = { ...this.modalErrors };
            if (!raw) {
                delete nextErrors.reference_no;
                this.modalErrors = nextErrors;
                return true;
            }
            const norm = raw.toLowerCase();
            if (Array.isArray(this.existingReferenceNos) && this.existingReferenceNos.some(r => String(r).toLowerCase() === norm)) {
                nextErrors.reference_no = 'This reference number already exists.';
                this.modalErrors = nextErrors;
                return false;
            }
            delete nextErrors.reference_no;
            this.modalErrors = nextErrors;
            return true;
        },

        validatePayoutForm(event) {
            this.modalErrors = {};
            let hasError = false;
            if (!this.modalData.broker_id) {
                this.modalErrors.broker_id = 'Broker selection is required';
                hasError = true;
            }
            if (!this.modalData.company_bank_account_id) {
                this.modalErrors.company_bank_account_id = 'Company bank account selection is required';
                hasError = true;
            }
            if (this.modalData.amount === '' || this.modalData.amount === null || isNaN(Number(this.modalData.amount)) || Number(this.modalData.amount) <= 0) {
                this.modalErrors.amount = 'Valid payout amount is required';
                hasError = true;
            } else if (this.isBankInsufficient) {
                this.modalErrors.amount = 'Payout amount exceeds available bank balance';
                hasError = true;
            } else if (this.isBrokerInsufficient) {
                const targetLabel = this.modalSelectedSale ? "selected sale's unpaid balance" : "available broker balance";
                this.modalErrors.amount = `Payout amount exceeds ${targetLabel}`;
                hasError = true;
            }
            if (!this.modalData.date) {
                this.modalErrors.date = 'Payment date is required';
                hasError = true;
            }
            if (!this.modalData.reference_no || !this.modalData.reference_no.trim()) {
                this.modalErrors.reference_no = 'Transaction / Cheque / UTR number is required';
                hasError = true;
            } else if (!this.validatePayoutReference()) {
                hasError = true;
            }

            if (hasError) {
                event.preventDefault();
                return false;
            }
        },

        get selectedFilterBrokerName() {
            if (!this.filters.broker_id) return 'All Brokers';
            const b = (this.brokers || []).find(m => String(m.id) === String(this.filters.broker_id));
            return b ? b.name : 'All Brokers';
        },

        get selectedFilterProjectName() {
            if (!this.filters.project_id) return 'All Projects';
            const p = (this.projects || []).find(proj => String(proj.id) === String(this.filters.project_id));
            return p ? p.name : 'All Projects';
        },

        get selectedFilterFyName() {
            if (!this.filters.financial_year || this.filters.financial_year === 'All') return 'All FY';
            if (this.filters.financial_year === 'custom') return 'Custom Date Range';
            const found = this.financialYearsList.find(f => f.value === this.filters.financial_year);
            return found ? found.label : ('FY ' + this.filters.financial_year);
        },

        selectFinancialYear(fyVal) {
            this.filters.financial_year = fyVal;
            this.fyFilterOpen = false;
            if (fyVal === 'All') {
                this.filters.from_date = '';
                this.filters.to_date = '';
            } else if (fyVal !== 'custom') {
                const found = this.financialYearsList.find(f => f.value === fyVal);
                if (found) {
                    this.filters.from_date = found.start;
                    this.filters.to_date = found.end;
                }
            }
            this.currentPage = 1;
        },

        onCustomDateChange() {
            if (!this.filters.from_date && !this.filters.to_date) {
                this.filters.financial_year = 'All';
            } else {
                const match = this.financialYearsList.find(f => f.start === this.filters.from_date && f.end === this.filters.to_date);
                this.filters.financial_year = match ? match.value : 'custom';
            }
            this.currentPage = 1;
        },

        get selectedFilterStatusName() {
            if (!this.filters.status) return 'All Statuses (Pending, Partial, Fully Paid)';
            if (this.filters.status === 'pending') return 'Pending (Unpaid / Payable Share)';
            if (this.filters.status === 'partial') return 'Partially Paid';
            if (this.filters.status === 'paid') return 'Fully Paid / Disbursed';
            return 'All Statuses (Pending, Partial, Fully Paid)';
        },

        get filteredSearchableBrokers() {
            const list = this.brokers || [];
            if (!this.brokerFilterSearch || !this.brokerFilterSearch.trim()) return list;
            const q = this.brokerFilterSearch.toLowerCase().trim();
            return list.filter(b => b.name && b.name.toLowerCase().includes(q));
        },

        get selectedBrokerName() {
            if (!this.modalData.broker_id) return 'Not Selected';
            const b = this.brokers.find(m => String(m.id) === String(this.modalData.broker_id));
            return b ? b.name : 'Broker';
        },

        get modalSelectedBrokerBalance() {
            if (!this.modalData.broker_id) return 0;
            const b = this.brokers.find(m => String(m.id) === String(this.modalData.broker_id));
            return b ? Number(b.payable_commission ?? b.available_balance ?? 0) : 0;
        },

        get modalSelectedBankAccount() {
            if (!this.modalData.company_bank_account_id) return null;
            return this.companyBankAccounts.find(b => String(b.id) === String(this.modalData.company_bank_account_id)) || null;
        },

        get modalSelectedBankBalance() {
            const b = this.modalSelectedBankAccount;
            if (!b) return 0;
            return Number(b.current_balance !== null && b.current_balance !== undefined ? b.current_balance : (b.opening_balance || 0));
        },

        get modalSelectedBankBalanceInWords() {
            if (!this.modalSelectedBankAccount) return '';
            return numberToWords(this.modalSelectedBankBalance);
        },

        get modalPayoutAmountInWords() {
            return numberToWords(this.modalData.amount);
        },

        get modalBankBalanceAfterPayout() {
            if (this.modalData.is_historical) {
                return this.modalSelectedBankBalance;
            }
            return this.modalSelectedBankBalance - (Number(this.modalData.amount) || 0);
        },

        get modalPayoutAmount() {
            return Number(this.modalData.amount || 0);
        },

        get modalBalanceAfterPayout() {
            return this.modalMaxPayable - this.modalPayoutAmount;
        },

        get isBankInsufficient() {
            if (this.modalData.is_historical) return false;
            if (!this.modalSelectedBankAccount) return false;
            return this.modalPayoutAmount > 0 && this.modalPayoutAmount > this.modalSelectedBankBalance;
        },

        get isBrokerInsufficient() {
            return this.modalPayoutAmount > 0 && this.modalPayoutAmount > (this.modalMaxPayable + 0.01);
        },

        get modalErrorMessage() {
            if (this.isBankInsufficient) {
                return `Insufficient Bank Funds! Payout amount (${this.formatCurrency(this.modalPayoutAmount)}) exceeds available balance in ${this.modalSelectedBankAccount?.bank_name || 'selected bank'} (${this.formatCurrency(this.modalSelectedBankBalance)}).`;
            }
            if (this.isBrokerInsufficient) {
                const targetLabel = this.modalSelectedSale ? `selected sale's unpaid balance` : `available broker balance`;
                return `Payout amount (${this.formatCurrency(this.modalPayoutAmount)}) exceeds ${targetLabel} (${this.formatCurrency(this.modalMaxPayable)}).`;
            }
            return '';
        },

        get filteredModalBankAccounts() {
            const accounts = this.companyBankAccounts || [];
            if (!this.modalBankSearch || !this.modalBankSearch.trim()) return accounts;
            const q = this.modalBankSearch.toLowerCase().trim();
            return accounts.filter(b => 
                (b.bank_name && b.bank_name.toLowerCase().includes(q)) ||
                (b.account_name && b.account_name.toLowerCase().includes(q)) ||
                (b.account_number && b.account_number.toLowerCase().includes(q))
            );
        },

        get filteredLedger() {
            let list = [...this.rawLedger];

            if (this.filters.broker_id) {
                list = list.filter(r => String(r.broker_id) === String(this.filters.broker_id));
            }

            if (this.filters.project_id) {
                list = list.filter(r => r.project_id && String(r.project_id) === String(this.filters.project_id));
            }

            if (this.filters.status) {
                const st = this.filters.status;
                if (st === 'pending') {
                    list = list.filter(r => (r.status === 'pending' || r.status === 'payable') && Number(r.credit || 0) > 0);
                } else if (st === 'partial') {
                    list = list.filter(r => r.status === 'partial');
                } else if (st === 'paid') {
                    list = list.filter(r => r.status === 'paid' || Number(r.debit || 0) > 0);
                }
            }

            if (this.filters.from_date) {
                list = list.filter(r => r.date >= this.filters.from_date);
            }

            if (this.filters.to_date) {
                list = list.filter(r => r.date <= this.filters.to_date);
            }

            // Chronological sort: Date Ascending, then Credits before Debits, then ID
            list.sort((a, b) => {
                if (a.date !== b.date) return a.date.localeCompare(b.date);
                if (a.credit > 0 && b.debit > 0) return -1;
                if (a.debit > 0 && b.credit > 0) return 1;
                return String(a.id).localeCompare(String(b.id));
            });

            // Running balance per broker
            const brokerBalances = {};
            return list.map(item => {
                const bId = item.broker_id || 'other';
                if (!brokerBalances[bId]) brokerBalances[bId] = 0;
                brokerBalances[bId] += (Number(item.credit || 0) - Number(item.debit || 0));
                return {
                    ...item,
                    running_balance: brokerBalances[bId]
                };
            });
        },

        getEffectivePerPage() {
            if (this.perPage === 'all') {
                return Math.max(this.filteredLedger.length, 1);
            }
            const n = parseInt(this.perPage, 10);
            return (!isNaN(n) && n > 0) ? n : 10;
        },

        get pagedLedger() {
            if (this.isPrinting) {
                return this.filteredLedger;
            }
            const safePage = Math.min(Math.max(1, this.currentPage), this.totalPages);
            const size = this.getEffectivePerPage();
            const start = (safePage - 1) * size;
            return this.filteredLedger.slice(start, start + size);
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.filteredLedger.length / this.getEffectivePerPage()));
        },

        getPageNumbers() {
            const total = this.totalPages;
            const cur = Math.min(Math.max(1, this.currentPage), total);
            if (total <= 7) {
                return Array.from({ length: total }, (_, i) => i + 1);
            }
            if (cur <= 4) {
                return [1, 2, 3, 4, 5, '...', total];
            }
            if (cur >= total - 3) {
                return [1, '...', total - 4, total - 3, total - 2, total - 1, total];
            }
            return [1, '...', cur - 1, cur, cur + 1, '...', total];
        },

        get filteredBrokersCount() {
            const hasDateOrFilter = this.filters.broker_id || this.filters.status || this.filters.from_date || this.filters.to_date || (this.filters.financial_year && this.filters.financial_year !== 'All');
            if (!hasDateOrFilter) {
                return (this.brokers || []).length;
            }
            const uniqueBrokers = new Set(this.filteredLedger.map(r => r.broker_id).filter(Boolean));
            return uniqueBrokers.size;
        },

        get totalCredit() {
            return this.filteredLedger.reduce((sum, r) => sum + Number(r.credit || 0), 0);
        },

        get totalDebit() {
            return this.filteredLedger.reduce((sum, r) => sum + Number(r.debit || 0), 0);
        },

        get totalRunningBalance() {
            return this.totalCredit - this.totalDebit;
        },

        handleDateRangeChange() {
            const now = new Date();
            const y = now.getFullYear();
            const m = now.getMonth();

            if (this.filters.date_range === 'this_month') {
                const start = new Date(y, m, 1);
                const end = new Date(y, m + 1, 0);
                this.filters.from_date = start.toISOString().split('T')[0];
                this.filters.to_date = end.toISOString().split('T')[0];
            } else if (this.filters.date_range === 'this_quarter') {
                const q = Math.floor(m / 3);
                const start = new Date(y, q * 3, 1);
                const end = new Date(y, q * 3 + 3, 0);
                this.filters.from_date = start.toISOString().split('T')[0];
                this.filters.to_date = end.toISOString().split('T')[0];
            } else if (this.filters.date_range === 'this_fy') {
                const fyStartYear = m >= 3 ? y : y - 1;
                this.filters.from_date = `${fyStartYear}-04-01`;
                this.filters.to_date = `${fyStartYear + 1}-03-31`;
            } else if (this.filters.date_range === 'inception') {
                this.filters.from_date = '';
                this.filters.to_date = '';
            }
            this.currentPage = 1;
        },

        resetFilters() {
            this.filters.broker_id = '';
            const activeProj = (this.projects || []).find(p => Boolean(p.is_active)) || this.projects[0] || null;
            this.filters.project_id = activeProj ? String(activeProj.id) : '';
            this.filters.financial_year = 'All';
            this.filters.status = '';
            this.filters.date_range = 'inception';
            this.filters.from_date = '';
            this.filters.to_date = '';
            this.brokerFilterOpen = false;
            this.brokerFilterSearch = '';
            this.projectFilterOpen = false;
            this.fyFilterOpen = false;
            this.statusFilterOpen = false;
            this.currentPage = 1;
        },

        formatCurrency(num) {
            const val = Number(num || 0);
            return 'Rs. ' + Math.abs(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        formatDate(d) {
            if (!d) return '-';
            const dt = new Date(d);
            if (isNaN(dt.getTime())) return d;
            const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            const day = String(dt.getDate()).padStart(2, '0');
            const month = months[dt.getMonth()];
            const year = dt.getFullYear();
            return `${day}-${month}-${year}`;
        },

        downloadReceiptPdf(receipt) {
            if (!receipt) return;

            const escapeHtml = (str) => {
                if (!str) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            };

            const isCredit = Number(receipt.credit || 0) > 0;
            const amountNum = isCredit ? Number(receipt.credit || 0) : Number(receipt.debit || 0);
            const amountFormatted = '₹' + amountNum.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            let amountWords = numberToWords(amountNum);

            const bObj = (this.brokers || []).find(b => String(b.id) === String(receipt.broker_id || ''));
            const brokerName = escapeHtml(receipt.broker_name || (bObj ? bObj.name : 'Broker'));
            
            const bankName = escapeHtml(receipt.company_bank_account_name || 'General Bank Account');
            const refNo = escapeHtml(receipt.ref_no || 'VOUCHER');
            const dateVal = this.formatDate(receipt.date);
            const payMode = escapeHtml(receipt.payment_mode || (isCredit ? 'Commission Allocation' : 'Bank Transfer'));
            const description = escapeHtml(receipt.description || (isCredit ? 'Broker Commission Share Allocation' : 'Broker Payout Release'));

            const printWin = window.open('', '_blank', 'width=940,height=960,top=30,left=100');
            if (!printWin) {
                alert('Please allow popups to preview and download the receipt PDF.');
                return;
            }

            const html = `<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Broker Receipt — ${refNo}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
            color: #1e293b;
            padding: 24px 16px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .mono { font-family: 'JetBrains Mono', monospace; }
        .receipt-card {
            max-width: 860px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 18px;
            border: 1.5px solid #e2dcd0;
            overflow: hidden;
            box-shadow: 0 6px 24px -4px rgba(15, 23, 42, 0.08);
        }
        .company-hero {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            padding: 22px 28px;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1.5px solid #334155;
        }
        .company-name {
            font-size: 15.5px;
            font-weight: 900;
            color: #ffffff;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .receipt-pill-title {
            font-size: 15px;
            font-weight: 900;
            color: #e2b855;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .receipt-body { padding: 22px 24px; }
        .meta-strip {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            background: #fcfbf8;
            border: 1.5px solid #ebe5d8;
            border-radius: 14px;
            padding: 12px 18px;
            margin-bottom: 20px;
        }
        .meta-item { display: flex; flex-direction: column; }
        .meta-label { font-size: 10px; font-weight: 700; color: #8a7522; text-transform: uppercase; letter-spacing: 0.5px; }
        .meta-value { font-size: 13px; font-weight: 800; color: #0f172a; margin-top: 2px; }
        .amount-box {
            background: #fdfbf7;
            border: 2px solid #a38c29;
            border-radius: 14px;
            padding: 18px 24px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .amount-lbl { font-size: 11px; font-weight: 800; color: #8a7522; text-transform: uppercase; }
        .amount-val { font-size: 24px; font-weight: 900; color: #a38c29; font-family: 'JetBrains Mono', monospace; }
        .words-val { font-size: 12px; font-weight: 700; color: #475569; margin-top: 4px; font-style: italic; }
        .table-section { margin-bottom: 24px; }
        .det-table { width: 100%; border-collapse: collapse; }
        .det-table th { background: #1e293b; color: #ffffff; font-size: 10.5px; font-weight: 800; text-transform: uppercase; padding: 10px 14px; text-align: left; }
        .det-table td { padding: 12px 14px; border-bottom: 1px solid #e2e8f0; font-size: 12px; font-weight: 600; }
        .footer-sig { display: grid; grid-template-columns: repeat(2, 1fr); gap: 40px; margin-top: 40px; pt-6; border-top: 1.5px dashed #cbd5e1; }
        .sig-box { text-align: center; }
        .sig-line { border-top: 1.5px solid #94a3b8; margin-top: 40px; margin-bottom: 6px; }
        .sig-title { font-size: 11px; font-weight: 800; color: #475569; text-transform: uppercase; }
    </style>
</head>
<body>
    <div style="max-width: 860px; margin: 0 auto 16px auto; display: flex; justify-content: space-between; align-items: center;">
        <div style="font-size: 18px; font-weight: 800; color: #0f172a;">Broker Payout Voucher</div>
        <button onclick="window.print()" style="background: #a38c29; color: #fff; font-weight: 800; padding: 8px 16px; border-radius: 8px; border: none; cursor: pointer;">PRINT / SAVE PDF</button>
    </div>

    <div class="receipt-card">
        <div class="company-hero">
            <div>
                <div class="company-name">TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD.</div>
                <div style="font-size: 10px; color: #94a3b8; font-weight: 600; margin-top: 2px;">BROKERAGE & COMMISSION MANAGEMENT SYSTEM</div>
            </div>
            <div style="text-align: right;">
                <div class="receipt-pill-title">${isCredit ? 'COMMISSION ALLOCATION RECEIPT' : 'BROKER PAYOUT DISBURSEMENT VOUCHER'}</div>
                <div style="font-size: 12px; color: #ffffff; font-weight: 800; margin-top: 4px;">REF: ${refNo}</div>
            </div>
        </div>

        <div class="receipt-body">
            <div class="meta-strip">
                <div class="meta-item">
                    <span class="meta-label">TRANSACTION DATE</span>
                    <span class="meta-value">${dateVal}</span>
                </div>
                <div class="meta-item">
                    <span class="meta-label">BROKER NAME</span>
                    <span class="meta-value">${brokerName}</span>
                </div>
                <div class="meta-item">
                    <span class="meta-label">PAYMENT METHOD / BANK</span>
                    <span class="meta-value">${payMode} (${bankName})</span>
                </div>
            </div>

            <div class="amount-box">
                <div>
                    <div class="amount-lbl">${isCredit ? 'COMMISSION AMOUNT ALLOCATED' : 'NET PAYOUT AMOUNT RELEASED'}</div>
                    <div class="words-val">${amountWords}</div>
                </div>
                <div class="amount-val">${amountFormatted}</div>
            </div>

            <div class="table-section" style="margin-bottom: 0;">
                <table class="det-table">
                    <thead>
                        <tr>
                            <th>Voucher Ref</th>
                            <th>Description / Particulars</th>
                            <th style="text-align: right;">Amount (Rs.)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="font-family: monospace; font-weight: 700;">${refNo}</td>
                            <td>${description}</td>
                            <td style="text-align: right; font-family: monospace; font-weight: 800; color: ${isCredit ? '#059669' : '#e11d48'};">${amountFormatted}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>`;

            printWin.document.open();
            printWin.document.write(html);
            printWin.document.close();
        },

        exportToPdf() {
            try {
                const list = this.filteredLedger;
                if (!list || list.length === 0) {
                    alert('No transactions available to export for the current filters.');
                    return;
                }

                const entriesPayload = list.map((entry) => ({
                    date_formatted: entry.date ? this.formatDate(entry.date) : '—',
                    broker_name: entry.broker_name || '—',
                    ref_no: entry.ref_no || '—',
                    description: entry.description || '—',
                    payment_mode: entry.payment_mode || '—',
                    credit: parseFloat(entry.credit) || 0,
                    debit: parseFloat(entry.debit) || 0,
                    running_balance: parseFloat(entry.running_balance) || 0,
                    status: entry.status || 'pending'
                }));

                const selectedProjName = (this.filters.project_id && this.selectedFilterProjectName !== 'All Projects')
                    ? this.selectedFilterProjectName
                    : 'All Projects';
                const selectedBrkName = this.filters.broker_id ? this.selectedFilterBrokerName : 'All Brokers';

                const payload = {
                    filters: {
                        project_id: this.filters.project_id || '',
                        project_name: selectedProjName,
                        broker_name: selectedBrkName
                    },
                    totals: {
                        brokersCount: this.filteredBrokersCount || 0,
                        credit: this.totalCredit || 0,
                        debit: this.totalDebit || 0,
                        netBalance: this.totalRunningBalance || 0
                    },
                    entries: entriesPayload
                };

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route('brokers.payable-report.export-pdf') }}';
                form.target = '_blank';
                form.style.display = 'none';

                const tokenInput = document.createElement('input');
                tokenInput.type = 'hidden';
                tokenInput.name = '_token';
                tokenInput.value = document.getElementsByName('csrf-token')[0]?.getAttribute('content') || '{{ csrf_token() }}';
                form.appendChild(tokenInput);

                const payloadInput = document.createElement('input');
                payloadInput.type = 'hidden';
                payloadInput.name = 'payload';
                payloadInput.value = JSON.stringify(payload);
                form.appendChild(payloadInput);

                document.body.appendChild(form);
                form.submit();
                document.body.removeChild(form);
            } catch (err) {
                console.error('Export PDF Error:', err);
                alert('An error occurred while generating the PDF report: ' + err.message);
            }
        },

        async exportToExcel() {
            try {
                if (typeof ExcelJS === 'undefined') {
                    alert('ExcelJS library is still loading. Please wait a moment and try again.');
                    return;
                }

                const list = this.filteredLedger;
                if (!list || list.length === 0) {
                    alert('No transactions available to export for the current filters.');
                    return;
                }

                const selectedBroker = this.selectedFilterBrokerName;
                const isBrokerFiltered = Boolean(this.filters.broker_id && selectedBroker && selectedBroker !== 'All Brokers');

                const selectedProject = this.selectedFilterProjectName;
                const isProjectFiltered = Boolean(this.filters.project_id && selectedProject && selectedProject !== 'All Projects');

                // 1. Initialize Workbook & Worksheet
                const workbook = new ExcelJS.Workbook();
                workbook.creator = 'TABASCO ERP';
                workbook.created = new Date();

                // Worksheet Name: Particular Broker Name if filtered, otherwise 'Broker Statement'
                let sheetName = 'Broker Statement';
                if (isBrokerFiltered) {
                    sheetName = selectedBroker.replace(/[\\/?*[\]:]/g, '').trim().substring(0, 31) || 'Broker Statement';
                }
                const worksheet = workbook.addWorksheet(sheetName, {
                    views: [{ showGridLines: true }]
                });

                // 2. Report Header Titles
                let reportTitleText = 'TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD';
                if (isBrokerFiltered) {
                    const cleanBrk = selectedBroker.toUpperCase();
                    reportTitleText += ' - ' + cleanBrk + ' STATEMENT OF ACCOUNT';
                } else {
                    reportTitleText += ' - BROKER STATEMENT & PAYOUT LEDGER';
                }

                const nowStr = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' + new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
                let subtitleText = `Broker: ${selectedBroker} | Generated On: ${nowStr}`;

                // 3. Column Definitions (10 Columns - Wider for readability, Project removed)
                worksheet.columns = [
                    { key: 'sl', width: 10 },                   // A: SL NO
                    { key: 'date', width: 20 },                 // B: TRANSACTION DATE
                    { key: 'broker', width: 32 },               // C: BROKER NAME
                    { key: 'ref_no', width: 26 },               // D: REFERENCE / VOUCHER NO.
                    { key: 'description', width: 55 },          // E: DESCRIPTION / PARTICULARS
                    { key: 'payment_mode', width: 32 },         // F: PAYMENT MODE
                    { key: 'credit', width: 26 },               // G: COMMISSION ALLOCATED (₹)
                    { key: 'debit', width: 24 },                // H: PAYOUT RELEASED (₹)
                    { key: 'running_balance', width: 26 },      // I: RUNNING BALANCE (₹)
                    { key: 'status', width: 18 }                // J: STATUS
                ];

                const thinBorder = {
                    top: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                    left: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                    bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                    right: { style: 'thin', color: { argb: 'FFCBD5E1' } }
                };

                const headerBorder = {
                    top: { style: 'thin', color: { argb: 'FF475569' } },
                    left: { style: 'thin', color: { argb: 'FF475569' } },
                    bottom: { style: 'thin', color: { argb: 'FF475569' } },
                    right: { style: 'thin', color: { argb: 'FF475569' } }
                };

                // Row 1: Spacer
                worksheet.addRow([]);
                worksheet.getRow(1).height = 14;

                // Row 2: Top Title Banner (Navy Slate #2C3E50)
                worksheet.mergeCells('A2:J2');
                const row2 = worksheet.getRow(2);
                row2.height = 36;
                const cellA2 = worksheet.getCell('A2');
                cellA2.value = reportTitleText;
                cellA2.font = { name: 'Calibri', size: 14, bold: true, color: { argb: 'FFFFFFFF' } };
                cellA2.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= 10; c++) {
                    worksheet.getCell(2, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                    worksheet.getCell(2, c).border = headerBorder;
                }

                // Row 3: Subtitle Banner (Cyan/Ocean Blue #007398)
                worksheet.mergeCells('A3:J3');
                const row3 = worksheet.getRow(3);
                row3.height = 25;
                const cellA3 = worksheet.getCell('A3');
                cellA3.value = subtitleText;
                cellA3.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                cellA3.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= 10; c++) {
                    worksheet.getCell(3, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF007398' } };
                    worksheet.getCell(3, c).border = headerBorder;
                }

                // Row 4: Spacer
                worksheet.addRow([]);
                worksheet.getRow(4).height = 10;

                // Row 5: Table Header Row (Slate #34495E)
                const headerTitles = [
                    'SL NO',
                    'TRANSACTION DATE',
                    'BROKER NAME',
                    'REF / VOUCHER NO.',
                    'DESCRIPTION / PARTICULARS',
                    'PAYMENT MODE',
                    'COMMISSION ALLOCATED (₹)',
                    'PAYOUT RELEASED (₹)',
                    'RUNNING BALANCE (₹)',
                    'STATUS'
                ];
                const row5 = worksheet.addRow(headerTitles);
                row5.height = 30;
                for (let c = 1; c <= 10; c++) {
                    const hCell = worksheet.getCell(5, c);
                    hCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF34495E' } };
                    hCell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                    hCell.border = headerBorder;
                    hCell.alignment = {
                        horizontal: 'center',
                        vertical: 'middle',
                        wrapText: true
                    };
                }

                // Data Rows (Row 6+)
                let totalCredit = 0;
                let totalDebit = 0;
                let currentRowNum = 6;

                list.forEach((entry, idx) => {
                    const isEven = idx % 2 === 0;
                    const rowBg = isEven ? 'FFFFFFFF' : 'FFF0F8FF';

                    const credit = parseFloat(entry.credit) || 0;
                    const debit = parseFloat(entry.debit) || 0;
                    const runningBal = parseFloat(entry.running_balance) || 0;

                    totalCredit += credit;
                    totalDebit += debit;

                    const dateFormatted = entry.date ? this.formatDate(entry.date) : '—';
                    let statusLabel = 'Pending';
                    if (entry.status === 'paid' || debit > 0) {
                        statusLabel = 'Paid';
                    } else if (entry.status === 'partial') {
                        statusLabel = 'Partially Paid';
                    } else if (credit > 0) {
                        statusLabel = 'Allocated';
                    }

                    const mainRowNum = currentRowNum++;
                    worksheet.addRow([
                        idx + 1,
                        dateFormatted,
                        entry.broker_name || '',
                        entry.ref_no || '',
                        entry.description || '',
                        entry.payment_mode || '—',
                        credit,
                        debit,
                        runningBal,
                        statusLabel
                    ]);
                    worksheet.getRow(mainRowNum).height = 25;

                    for (let c = 1; c <= 10; c++) {
                        const cell = worksheet.getCell(mainRowNum, c);
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: rowBg } };
                        cell.border = thinBorder;
                        cell.font = {
                            name: 'Calibri',
                            size: 10,
                            bold: (c === 1 || c === 4 || c === 7 || c === 8 || c === 9 || c === 10),
                            color: {
                                argb: (c === 7 ? 'FF047857' : (c === 8 ? 'FFB91C1C' : (c === 9 ? 'FF0F172A' : 'FF000000')))
                            }
                        };
                        cell.alignment = {
                            horizontal: (c === 5 ? 'left' : 'center'),
                            vertical: 'middle',
                            wrapText: true
                        };
                        if (c === 7 || c === 8 || c === 9) {
                            cell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                        }
                    }
                });

                // Total Summary Row
                const totalRowNum = currentRowNum;
                worksheet.mergeCells(`A${totalRowNum}:F${totalRowNum}`);
                const totalRow = worksheet.getRow(totalRowNum);
                totalRow.height = 36;

                const labelCell = worksheet.getCell(`A${totalRowNum}`);
                labelCell.value = 'TOTAL SUMMARY';
                labelCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                labelCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                for (let c = 1; c <= 6; c++) {
                    worksheet.getCell(totalRowNum, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                    worksheet.getCell(totalRowNum, c).border = headerBorder;
                }

                // Col G (7): Total Commission Allocated
                const credCell = worksheet.getCell(totalRowNum, 7);
                credCell.value = totalCredit;
                credCell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                credCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                credCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                credCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                credCell.border = headerBorder;

                // Col H (8): Total Payout Released
                const debCell = worksheet.getCell(totalRowNum, 8);
                debCell.value = totalDebit;
                debCell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                debCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                debCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                debCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                debCell.border = headerBorder;

                // Col I (9): Total Net Payable Balance
                const netBalCell = worksheet.getCell(totalRowNum, 9);
                netBalCell.value = (totalCredit - totalDebit);
                netBalCell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                netBalCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                netBalCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                netBalCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                netBalCell.border = headerBorder;

                // Col J (10): Blank fill
                const statusCell = worksheet.getCell(totalRowNum, 10);
                statusCell.value = '';
                statusCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                statusCell.border = headerBorder;

                // Download XLSX
                const buffer = await workbook.xlsx.writeBuffer();
                const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                const url = window.URL.createObjectURL(blob);
                const anchor = document.createElement('a');
                anchor.href = url;
                let fileName = 'broker-statement-payout-ledger.xlsx';
                if (isBrokerFiltered) {
                    const safeBroker = selectedBroker.replace(/[/\\?%*:|"<>]/g, '').trim().replace(/\s+/g, '_');
                    fileName = `${safeBroker}_Broker_Statement.xlsx`;
                }
                anchor.download = fileName;
                anchor.click();
                window.URL.revokeObjectURL(url);
            } catch (err) {
                console.error('Excel Export Error:', err);
                alert('An error occurred while generating the Excel report: ' + err.message);
            }
        }
    };
}

window.exportBrokerStatementExcel = function() {
    const el = document.querySelector('[x-data]');
    if (el && el._x_dataStack && el._x_dataStack[0] && typeof el._x_dataStack[0].exportToExcel === 'function') {
        el._x_dataStack[0].exportToExcel();
    }
};
window.exportBrokerStatementPdf = function() {
    const el = document.querySelector('[x-data]');
    if (el && el._x_dataStack && el._x_dataStack[0] && typeof el._x_dataStack[0].exportToPdf === 'function') {
        el._x_dataStack[0].exportToPdf();
    }
};
</script>

@include('partials.amount-words-tooltip')
</x-erp-layout>
