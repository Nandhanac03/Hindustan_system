<x-erp-layout title="Internal Contra Transfers - HindustanERP" headerTitle="Financial Accounting Workspace">

<style>
@media print {
    @page {
        size: landscape;
        margin: 10mm 12mm 10mm 12mm;
    }
    html, body {
        background: #ffffff !important;
        color: #0f172a !important;
        font-size: 8.5pt !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .print\:hidden, header, nav, aside, footer, button, select, input, .custom-scrollbar::-webkit-scrollbar, [class*="nav"], [class*="sidebar"] {
        display: none !important;
    }
    .print\:block {
        display: block !important;
    }
    .print\:grid {
        display: grid !important;
    }
    .print\:flex {
        display: flex !important;
    }
    .print\:table {
        display: table !important;
    }
    
    /* Container Reset with proper breathing room */
    .max-w-\[1800px\], .max-w-3xl, .overflow-x-auto {
        max-width: 100% !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        box-shadow: none !important;
        overflow: visible !important;
    }

    /* Executive Print Header with elegant spacing */
    .print-exec-header {
        display: block !important;
        margin-bottom: 16px !important;
        padding-bottom: 12px !important;
        border-bottom: 2px solid #a38c29 !important;
    }

    /* Table Container in Print */
    .print-table-container {
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        overflow: hidden !important;
        margin-top: 8px !important;
    }

    /* Table Formatting & Generous Row Spacing for PDF */
    table {
        width: 100% !important;
        max-width: 100% !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        font-size: 8pt !important;
    }
    thead {
        display: table-header-group !important;
    }
    tr {
        page-break-inside: avoid !important;
    }
    th, td {
        padding: 8.5px 10px !important; /* Comfortable executive padding */
        word-break: break-word !important;
        overflow-wrap: break-word !important;
        line-height: 1.4 !important;
        vertical-align: middle !important;
        box-sizing: border-box !important;
    }
    th {
        background-color: #a38c29 !important;
        color: #ffffff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        font-size: 7.5pt !important;
        font-weight: 800 !important;
        letter-spacing: 0.5px !important;
        text-transform: uppercase !important;
        border-bottom: 2px solid #8a7522 !important;
    }
    td {
        border-bottom: 0.75pt solid #e2e8f0 !important;
        color: #1e293b !important;
    }
    tbody tr:nth-child(even) td {
        background-color: #f8fafc !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
</style>

<div class="max-w-[1800px] mx-auto space-y-6" x-data="contraVoucherWorkspace()">

    <!-- ── EXECUTIVE PRINT HEADER (EXACT EXCHANGE REPORT STYLE - ONLY VISIBLE IN PRINT/PDF) ── -->
    <div class="print-exec-header hidden print:block mb-5 border-b-2 border-[#a38c29] pb-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-black px-2.5 py-0.5 bg-[#a38c29] text-white rounded uppercase tracking-widest">TABASCO ERP</span>
                    <span class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">Treasury & Bank Fund Movements</span>
                </div>
                <h1 class="text-xl font-black text-slate-900 uppercase tracking-tight mt-1">TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD.</h1>
                <h2 class="text-xs font-bold text-[#a38c29] uppercase tracking-wider mt-0.5">INTERNAL CONTRA TRANSFERS & FUND AUDIT REPORT</h2>
            </div>
            <div class="text-right text-[9.5px] text-slate-600 space-y-1">
                <div><span class="font-bold text-slate-400 uppercase">Run Date:</span> <span class="font-mono font-bold text-slate-800">{{ now()->format('d M Y, H:i') }}</span></div>
                <div><span class="font-bold text-slate-400 uppercase">Filtered Bank:</span> <span class="font-mono font-bold text-slate-800" x-text="selectedBankFilter || 'All Bank Accounts'">All Bank Accounts</span></div>
                <div><span class="font-bold text-slate-400 uppercase">Total Vouchers:</span> <span class="font-mono font-bold text-[#a38c29]" x-text="filteredContras.length + ' Records'">15 Records</span></div>
            </div>
        </div>
    </div>

    {{-- Under Development Notice Banner --}}
    <!-- <div class="rounded-2xl bg-gradient-to-r from-red-500/15 via-rose-500/10 to-red-500/15 border-2 border-red-500 p-4 md:p-5 shadow-2xs relative overflow-hidden backdrop-blur-sm">
        <div class="flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl bg-red-600 text-white flex items-center justify-center shrink-0 shadow-md text-xl">
                🚧
            </div>
            <div class="flex-1">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-red-600 text-white">Under Development</span>
                    <span class="flex items-center gap-1.5 text-xs font-bold text-red-700">
                        <span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span>
                        Work In Progress
                    </span>
                </div>
                <h2 class="text-sm md:text-base font-extrabold text-red-950 mt-0.5">
                    We're working on this module. It is not yet ready for use and will be released shortly.
                </h2>
            </div>
        </div>
    </div> -->

    <!-- ── 1. HEADER BAR WITH + ADD CONTRA ENTRY BUTTON ── -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
        <div class="flex items-center gap-3.5">
            <div class="w-11 h-11 bg-slate-900 text-white rounded-xl shadow-2xs flex items-center justify-center shrink-0 border border-slate-800">
                <svg class="w-6 h-6 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                </svg>
            </div>
            <div>
                <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <span>Internal Contra Transfers</span>
                </h1>
                <p class="text-xs font-semibold text-slate-500">Bank-to-Bank Digital Fund Transfers Between Corporate Accounts</p>
            </div>
        </div>

        <div class="flex items-center gap-3 shrink-0">
            <!-- <span class="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs font-mono font-bold flex items-center gap-2">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span>{{ date('d-M-Y') }}</span>
                  <!-- + ADD CONTRA ENTRY BUTTON (OPENS FORM MODAL) -->
            <button type="button" @click="initBankDefaults(); showFormModal = true" class="px-5 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-black uppercase tracking-wider rounded-xl transition shadow-md shadow-[#a38c29]/20 flex items-center gap-2 border border-[#a38c29]/40 cursor-pointer">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4"/></svg>
                <span>ADD CONTRA ENTRY</span>
            </button>
        </div>
    </div>

    @if(session('status'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        <span>{{ session('status') }}</span>
    </div>
    @endif

    @if(session('error') || $errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold space-y-1">
        @if(session('error'))
            <p>{{ session('error') }}</p>
        @endif
        @foreach($errors->all() as $err)
            <p class="flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>{{ $err }}</p>
        @endforeach
    </div>
    @endif

    <!-- ── 2. DEFAULT MAIN PAGE DISPLAY: DIRECTORY TABLE & FILTER CARD ── -->
    <div class="space-y-4">
        
        <!-- TOP FILTER CONTROL CARD (BORDERLESS WITH FLAT GOLD SVG BANK ICON) -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-2xs print:hidden">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                </svg>
                <h3 class="text-xs font-black text-slate-700 uppercase tracking-wider">SELECT BANK ACCOUNT / FILTER FOR CONTRA VOUCHERS</h3>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 flex-1 min-w-0 lg:min-w-[460px]">
                    <!-- SELECT PROJECT FILTER (SEARCHABLE GOLD POPOVER) -->
                    <div class="w-full relative min-w-0" @click.outside="filterProjectOpen = false">
                        <button type="button" @click="filterProjectOpen = !filterProjectOpen; if(filterProjectOpen) { filterBankOpen = false; $nextTick(() => $refs.filterProjectSearchInput?.focus()); }"
                                class="w-full h-11 px-3 bg-slate-50 hover:bg-white border border-slate-200 hover:border-[#a38c29]/60 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#a38c29]/20 focus:border-[#a38c29] transition shadow-2xs cursor-pointer flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 truncate min-w-0">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-3"/>
                                </svg>
                                <span class="truncate" :class="selectedProjectFilter ? 'text-slate-900 font-extrabold' : 'text-slate-600 font-bold'" x-text="getSelectedFilterProjectName()">— All Projects —</span>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <span x-show="selectedProjectFilter" @click.stop="selectFilterProject('')" title="Clear project filter"
                                      class="w-5 h-5 rounded-full bg-slate-200 hover:bg-rose-100 hover:text-rose-600 text-slate-500 flex items-center justify-center text-[10px] transition cursor-pointer">✕</span>
                                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="filterProjectOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </div>
                        </button>

                        <!-- Project Filter Search Popover -->
                        <div x-show="filterProjectOpen" x-transition class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl z-50 overflow-hidden flex flex-col max-h-72" style="display: none;">
                            <div class="p-2 border-b border-slate-100 bg-slate-50 sticky top-0 z-10">
                                <div class="relative flex items-center">
                                    <svg class="w-3.5 h-3.5 text-[#a38c29] absolute left-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    <input type="text" x-ref="filterProjectSearchInput" x-model="filterProjectSearch" placeholder="Search project name..."
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-800 focus:outline-none focus:border-[#a38c29] focus:ring-1 focus:ring-[#a38c29]"
                                           @keydown.escape="filterProjectOpen = false">
                                    <template x-if="filterProjectSearch">
                                        <button type="button" @click="filterProjectSearch = ''; $refs.filterProjectSearchInput?.focus()" class="absolute right-2 text-slate-400 hover:text-slate-600 text-xs">✕</button>
                                    </template>
                                </div>
                            </div>
                            <div class="overflow-y-auto divide-y divide-slate-100">
                                <div @click="selectFilterProject('')"
                                     class="p-2.5 hover:bg-slate-50 cursor-pointer flex items-center justify-between text-xs transition border-l-4"
                                     :class="!selectedProjectFilter ? 'bg-amber-50/60 font-bold border-l-[#a38c29]' : 'border-l-transparent'">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full" :class="!selectedProjectFilter ? 'bg-[#a38c29]' : 'bg-slate-300'"></span>
                                        <span class="font-extrabold text-slate-800">— All Projects —</span>
                                    </div>
                                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider" x-text="'(' + projectsList.length + ')'"></span>
                                </div>

                                <template x-for="proj in filteredFilterProjects" :key="proj.id">
                                    <div @click="selectFilterProject(proj.id)"
                                         class="p-2.5 hover:bg-slate-50 cursor-pointer flex items-center justify-between text-xs transition border-l-4"
                                         :class="String(selectedProjectFilter) === String(proj.id) ? 'bg-amber-50/60 font-bold border-l-[#a38c29]' : 'border-l-transparent'">
                                        <span class="font-bold text-slate-900 truncate pr-2" x-text="proj.name"></span>
                                        <span x-show="proj.is_active" class="text-[9px] px-1.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold shrink-0">Active</span>
                                    </div>
                                </template>
                                <template x-if="filteredFilterProjects.length === 0">
                                    <div class="p-4 text-center text-xs text-slate-400 italic">No matching projects found.</div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- SELECT BANK ACCOUNT FILTER (SEARCH & SELECT WITH BALANCES) -->
                    <div class="w-full relative min-w-0" @click.outside="filterBankOpen = false">
                        <!-- Trigger Button -->
                        <button type="button" @click="filterBankOpen = !filterBankOpen; if(filterBankOpen) { filterProjectOpen = false; $nextTick(() => $refs.filterBankSearchInput?.focus()); }"
                                class="w-full h-11 px-3 bg-slate-50 hover:bg-white border border-slate-200 hover:border-[#a38c29]/60 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#a38c29]/20 focus:border-[#a38c29] transition shadow-2xs cursor-pointer flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 truncate">
                            <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5m3 0h1m-4-8h1m-1-4h1m-5 4h1m-1-4h1m8 8v-4m0 4h-4m4-4h-4"/>
                            </svg>
                            <template x-if="selectedFilterAccount">
                                <div class="flex items-center gap-1.5 truncate">
                                    <span class="px-2 py-0.5 bg-[#a38c29]/15 text-[#8a7522] rounded-md font-bold text-[10px] shrink-0" x-text="selectedFilterAccount.bank_name"></span>
                                    <span class="font-bold text-slate-800 truncate" x-text="selectedFilterAccount.account_name || selectedFilterAccount.bank_name"></span>
                                    <span class="text-slate-500 text-[10px] font-mono shrink-0" :class="selectedFilterAccount.current_balance < 0 ? 'text-rose-600' : ''" x-text="'(₹ ' + numberFormat(selectedFilterAccount.current_balance) + ')'"></span>
                                </div>
                            </template>
                            <template x-if="!selectedFilterAccount">
                                <span class="text-slate-600 font-bold">— All Bank Accounts —</span>
                            </template>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span x-show="selectedBankFilter" @click.stop="selectFilterBank('')" title="Clear bank filter"
                                  class="w-5 h-5 rounded-full bg-slate-200 hover:bg-rose-100 hover:text-rose-600 text-slate-500 flex items-center justify-center text-[10px] transition cursor-pointer">✕</span>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="filterBankOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                    </button>

                    <!-- Filter Search Popover -->
                    <div x-show="filterBankOpen" x-transition class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl z-50 overflow-hidden flex flex-col max-h-72" style="display: none;">
                        <div class="p-2 border-b border-slate-100 bg-slate-50 sticky top-0 z-10">
                            <div class="relative flex items-center">
                                <svg class="w-3.5 h-3.5 text-[#a38c29] absolute left-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <input type="text" x-ref="filterBankSearchInput" x-model="filterBankSearch" placeholder="Search bank name, A/C no, branch..."
                                       class="w-full pl-8 pr-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-800 focus:outline-none focus:border-[#a38c29] focus:ring-1 focus:ring-[#a38c29]">
                            </div>
                        </div>
                        <div class="overflow-y-auto divide-y divide-slate-100">
                            <!-- All Bank Accounts Option -->
                            <div @click="selectFilterBank('')"
                                 class="p-2.5 hover:bg-slate-50 cursor-pointer flex items-center justify-between text-xs transition border-l-4"
                                 :class="!selectedBankFilter ? 'bg-amber-50/60 font-bold border-l-[#a38c29]' : 'border-l-transparent'">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full" :class="!selectedBankFilter ? 'bg-[#a38c29]' : 'bg-slate-300'"></span>
                                    <span class="font-extrabold text-slate-800">— All Bank Accounts —</span>
                                </div>
                                <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Show All</span>
                            </div>

                            <!-- Bank Accounts List -->
                            <template x-for="acc in filteredFilterAccounts" :key="acc.id">
                                <div @click="selectFilterBank(acc)"
                                     class="p-2.5 hover:bg-slate-50 cursor-pointer flex items-center justify-between text-xs transition border-l-4"
                                     :class="(selectedFilterAccount && selectedFilterAccount.id == acc.id) ? 'bg-amber-50/60 font-bold border-l-[#a38c29]' : 'border-l-transparent'">
                                    <div class="flex flex-col min-w-0 pr-2">
                                        <div class="flex items-center gap-1.5 truncate">
                                            <span class="font-bold text-slate-900" x-text="acc.bank_name"></span>
                                            <span class="text-slate-500 font-medium truncate" x-text="'— ' + (acc.account_name || 'Account')"></span>
                                        </div>
                                        <div class="text-[10px] text-slate-400 font-mono mt-0.5" x-text="'A/C: ' + (acc.account_number || '—') + (acc.branch_name ? ' • ' + acc.branch_name : '')"></div>
                                    </div>
                                    <div class="text-right font-mono shrink-0">
                                        <div class="text-[9px] text-slate-400 uppercase font-sans font-bold">Balance</div>
                                        <div :data-amt-words="acc.current_balance || 0" class="font-extrabold text-xs sm:text-sm cursor-help" :class="acc.current_balance < 0 ? 'text-rose-600' : 'text-slate-800'" x-text="'₹ ' + numberFormat(acc.current_balance || 0)"></div>
                                    </div>
                                </div>
                            </template>
                            <template x-if="filteredFilterAccounts.length === 0">
                                <div class="p-4 text-center text-xs text-slate-400 italic">No matching bank accounts found.</div>
                            </template>
                        </div>
                    </div>
                </div>

                    <!-- LIVE SEARCH INPUT BAR (WITH INTEGRATED FLAT GOLD SEARCH ICON) -->
                    <div class="w-full relative flex items-center min-w-0">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="text" x-model="searchQuery" @input="currentPage = 1" placeholder="Search Voucher No., Ref No..."
                               class="w-full h-11 pl-10 pr-3.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 focus:outline-none transition shadow-2xs">
                    </div>
                </div>

                <!-- RESET & ACTION BUTTONS -->
                <div class="w-full lg:w-auto flex flex-wrap sm:flex-nowrap items-center gap-2 shrink-0">
                    <button type="button" @click="resetFilters()"
                            class="flex-1 sm:flex-none h-11 inline-flex items-center justify-center gap-1.5 rounded-xl bg-gradient-to-r from-[#a38c29] to-[#8a7522] hover:from-[#8a7522] hover:to-[#73611b] px-3.5 py-2 text-xs font-black text-white shadow-sm hover:shadow-md transition-all duration-200 uppercase tracking-wider group active:scale-[0.98] shrink-0 cursor-pointer whitespace-nowrap"
                            title="Reset all filters">
                        <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span class="whitespace-nowrap">RESET FILTER</span>
                    </button>

                    <button type="button" @click="exportExcel()" 
                            class="flex-1 sm:flex-none h-11 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-1.5 uppercase tracking-wider cursor-pointer active:scale-[0.98] whitespace-nowrap">
                        <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span class="whitespace-nowrap">EXPORT EXCEL</span>
                    </button>
                    <button type="button" @click="exportPdf()" 
                            class="flex-1 sm:flex-none h-11 px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black rounded-xl transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-1.5 uppercase tracking-wider cursor-pointer active:scale-[0.98] whitespace-nowrap">
                        <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="none">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <rect x="3" y="11.5" width="18" height="7.5" rx="1.5" fill="currentColor"/>
                            <text x="12" y="17" text-anchor="middle" font-size="5.8" font-weight="900" font-family="Arial, Helvetica, sans-serif" fill="#e11d48">PDF</text>
                        </svg>
                        <span class="whitespace-nowrap">EXPORT PDF</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- DIRECTORY TABLE CONTAINER WITH PURE WHITE BANNER HEADER BAR -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs space-y-0 print-table-container">
            
            <!-- WHITE BANNER HEADER BAR -->
            <div class="bg-white text-slate-900 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between rounded-t-2xl print:px-4 print:py-3 print:bg-slate-50">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-900 print:text-sm">ALL CONTRA ENTRIES DIRECTORY</h3>
                    <p class="text-[11px] text-slate-500 font-medium">Overview of digital fund movements and inter-bank transfers across corporate accounts.</p>
                </div>
                <span class="px-3 py-1 rounded-lg bg-amber-50 text-[#a38c29] border border-amber-200/80 text-xs font-mono font-extrabold uppercase tracking-wider shadow-2xs print:border print:border-amber-300" x-text="filteredContras.length + ' CONTRA VOUCHERS'">
                    15 CONTRA VOUCHERS
                </span>
            </div>

            <!-- TABLE CONTENT -->
            <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-left border-collapse text-xs table-auto">
                    <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider sticky top-0 z-10">
                        <tr class="erp-table-header border-b border-slate-700 text-left">
                            <th class="px-4 py-3.5 erp-table-header border-r border-slate-600 text-center w-14 whitespace-nowrap">SL NO</th>
                            <th class="px-4 py-3.5 erp-table-header border-r border-slate-600 whitespace-nowrap">VOUCHER NO.</th>
                            <th class="px-4 py-3.5 erp-table-header border-r border-slate-600 whitespace-nowrap">DATE</th>
                            <th class="px-4 py-3.5 erp-table-header border-r border-slate-600 whitespace-nowrap">FROM ACCOUNT (SOURCE)</th>
                            <th class="px-4 py-3.5 erp-table-header border-r border-slate-600 whitespace-nowrap">TO ACCOUNT (DESTINATION)</th>
                            <th class="px-4 py-3.5 erp-table-header border-r border-slate-600 whitespace-nowrap">MODE / REF NO.</th>
                            <th class="px-4 py-3.5 erp-table-header border-r border-slate-600 text-right whitespace-nowrap">TRANSFER AMOUNT (₹)</th>
                            <th class="px-4 py-3.5 erp-table-header text-center whitespace-nowrap print:hidden">ACTION</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-800 bg-white">
                        <template x-for="(item, index) in (isPrinting ? filteredContras : paginatedContras)" :key="item.id || item.voucher_number">
                            <tr class="hover:bg-amber-50/20 bg-white transition">
                                <td class="px-4 py-3.5 font-mono font-bold text-slate-500" x-text="(currentPage - 1) * getEffectivePerPage() + index + 1"></td>
                                <td class="px-4 py-3.5 font-mono font-bold text-slate-900" x-text="item.voucher_number"></td>
                                <td class="px-4 py-3.5 text-slate-600 font-semibold" x-text="item.date"></td>
                                <td class="px-4 py-3.5 font-bold text-slate-900" x-text="item.from_account"></td>
                                <td class="px-4 py-3.5 font-bold text-slate-900" x-text="item.to_account"></td>
                                <td class="px-4 py-3.5 text-slate-600 font-semibold" x-text="item.reference_no || 'RTGS / UTR8821'"></td>
                                <td :data-amt-words="item.amount || 0" class="px-4 py-3.5 text-right font-mono font-bold text-slate-900 text-sm cursor-help" x-text="'₹ ' + formatCurrency(item.amount)"></td>
                                <td class="px-4 py-3.5 text-center print:hidden">
                                    <button type="button" @click="openSlipModal(item)" title="View Slip" class="w-8 h-8 rounded-xl bg-amber-50 hover:bg-[#a38c29] text-[#a38c29] hover:text-white border border-amber-200/80 transition flex items-center justify-center mx-auto shadow-2xs cursor-pointer group">
                                        <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        </template>

                        <tr x-show="filteredContras.length === 0">
                            <td colspan="8" class="px-4 py-8 text-center text-slate-400 font-bold">
                                <div>No contra voucher records match your search or filter criteria.</div>
                                <button type="button" @click="resetFilters()" class="mt-2 inline-flex items-center gap-1.5 text-xs font-bold text-[#a38c29] hover:underline cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    <span>Click here to reset filters</span>
                                </button>
                            </td>
                        </tr>
                    </tbody>

                    {{-- Table Grand Totals Footer (Live Updates via Alpine) --}}
                    <tfoot x-show="filteredContras.length > 0" style="display: none;">
                        <tr class="bg-slate-100/90 font-black text-slate-900 border-t-2 border-[#a38c29]">
                            <td colspan="6" class="px-4 py-3 text-right uppercase tracking-wider text-[10.5px] text-slate-700 font-bold border-r border-slate-200/40">Grand Totals:</td>
                            <td class="px-4 py-3 text-right font-mono text-sm text-slate-900 whitespace-nowrap font-black border-r border-slate-200/40">
                                <span class="inline-block cursor-help" :data-amt-words="totalTransferAmount" x-text="'₹ ' + formatCurrency(totalTransferAmount)"></span>
                            </td>
                            <td class="px-4 py-3 print:hidden"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- ── Table Pagination (Polished ERP DataTable Bar) ── --}}
            <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl print:hidden" x-show="filteredContras.length > 0" style="display: none;">
                {{-- Left: Entries Info --}}
                <div class="flex flex-wrap items-center gap-3">
                    <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                        <span>
                            Showing
                            <span class="font-black text-slate-900 font-mono" x-text="paginationStart"></span>
                            –
                            <span class="font-black text-slate-900 font-mono" x-text="paginationEnd"></span>
                            of
                            <span class="font-black text-[#8a7522] font-mono" x-text="filteredContras.length"></span>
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

                        <template x-for="(p, pIdx) in getPageNumbers()" :key="'conpg-' + pIdx + '-' + p">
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

    <!-- ── 3. ADD CONTRA ENTRY FORM MODAL (EXACT UNIT SETUP MODAL STYLE) ── -->
    <div x-show="showFormModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity print:hidden"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">
        
        <div class="bg-[#232018] rounded-2xl shadow-2xl max-w-2xl w-full overflow-hidden border-0 flex flex-col max-h-[92vh]"
             @click.away="showFormModal = false">
            
            <!-- MODAL HEADER BAR (EXACT UNIT SETUP MODAL HEADER STYLE: #232018 DARK CHARCOAL + GOLD BADGE) -->
            <div class="bg-[#232018] px-6 py-5 border-b border-[#a38c29]/20 flex items-center justify-between shrink-0">
                <div>
                    <span class="text-[#a38c29] text-[10px] font-extrabold uppercase tracking-widest block mb-1">CONTRA VOUCHER SETUP</span>
                    <h2 class="text-base sm:text-lg font-extrabold text-white leading-tight">Add Contra Entry</h2>
                    <span class="text-slate-400 text-[10px] font-mono mt-0.5 block" x-text="form.voucher_number ? 'Voucher No: ' + form.voucher_number : ''"></span>
                </div>
                <button type="button" @click="showFormModal = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0 text-sm cursor-pointer">✕</button>
            </div>

            <!-- MODAL BODY FORM (PURE WHITE BACKGROUND WITH ROOMY SPACING) -->
            <form action="{{ route('vouchers.contra.store') }}" method="POST" enctype="multipart/form-data" @submit="submitForm($event)" class="flex-1 overflow-y-auto p-6 md:p-7 space-y-5 font-sans text-xs bg-white">
                @csrf
                {{-- Voucher number is generated server-side and passed to Alpine; bind it as hidden input --}}
                <input type="hidden" name="voucher_number" x-model="form.voucher_number">

                <!-- Row 1: Voucher No + Date + Transaction Type -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    {{-- Voucher Number (auto-generated, read-only display) --}}
                    <div>
                        <label class="block text-[10px] font-extrabold text-slate-600 uppercase tracking-widest mb-1.5">Voucher No.</label>
                        <div class="w-full px-3.5 py-2.5 bg-amber-50 border border-amber-200 rounded-xl text-xs font-mono font-black text-[#8a7522] shadow-2xs select-all" x-text="form.voucher_number || '—'"></div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-extrabold uppercase tracking-widest mb-1.5" :class="errors.date ? 'text-rose-500' : 'text-slate-600'">Voucher Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="date" required x-model="form.date" @change="delete errors.date"
                               :class="errors.date ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/20' : 'border-slate-200 focus:bg-white focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] bg-slate-50'"
                               class="w-full px-3.5 py-2.5 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none transition shadow-2xs">
                        <span x-show="errors.date" x-cloak class="text-[10px] font-bold text-rose-500 block mt-1.5" x-text="errors.date"></span>
                    </div>

                    <div class="relative" @click.outside="txnTypeOpen = false">
                        <label class="block text-[10px] font-extrabold text-slate-600 uppercase tracking-widest mb-1.5">Transaction Type <span class="text-rose-500">*</span></label>
                        <input type="hidden" name="transaction_type" :value="transactionType">
                        <button type="button"
                                @click="txnTypeOpen = !txnTypeOpen"
                                class="erp-dropdown-trigger"
                                :class="txnTypeOpen ? 'active' : ''"
                                style="height: 38px;">
                            <span class="truncate text-xs font-semibold text-slate-800" x-text="getTransactionTypeLabel()"></span>
                            <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="txnTypeOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="txnTypeOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover"
                             style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                                <template x-for="opt in transactionTypeOptions" :key="opt.value">
                                    <div @click="transactionType = opt.value; txnTypeOpen = false; onTransactionTypeChange()"
                                         class="erp-dropdown-option"
                                         :class="transactionType === opt.value ? 'selected' : ''">
                                        <span class="truncate" x-text="opt.label"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: From Account & To Account (2 COLS) - Company Bank Accounts Only -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <!-- FROM ACCOUNT (COMPANY BANK ACCOUNT ONLY) -->
                    <div class="relative" @click.outside="fromBankOpen = false">
                        <label class="text-[10px] font-extrabold uppercase tracking-widest block mb-1.5" :class="errors.credit_account_id ? 'text-rose-500' : 'text-slate-600'">
                            From Account (Credit / Source) <span class="text-rose-500">*</span>
                        </label>
                        
                        <input type="hidden" name="credit_account_id" :value="selectedFromAccount?.chart_account_id || selectedFromBankId" required>
                        <input type="hidden" name="credit_bank_id" :value="selectedFromBankId">

                        <!-- Trigger Button -->
                        <div @click="fromBankOpen = !fromBankOpen; if(fromBankOpen) $nextTick(() => $refs.fromBankSearchInput?.focus())"
                             :class="errors.credit_account_id ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/20' : 'border-slate-200 hover:border-[#a38c29]/60 bg-slate-50 hover:bg-white'"
                             class="w-full min-h-[42px] px-3.5 py-2 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] flex items-center justify-between transition shadow-2xs cursor-pointer border">
                            <template x-if="selectedFromAccount">
                                <div class="flex items-center gap-1.5 truncate">
                                    <span class="px-2 py-0.5 bg-[#a38c29]/15 text-[#8a7522] rounded-md font-bold text-[10px] shrink-0" x-text="selectedFromAccount.bank_name"></span>
                                    <span class="font-bold text-slate-800 truncate" x-text="selectedFromAccount.account_name || selectedFromAccount.bank_name"></span>
                                    <span class="text-slate-500 text-[10px] font-mono shrink-0" x-text="'(A/C: ' + (selectedFromAccount.account_number ? '...' + selectedFromAccount.account_number.slice(-4) : '—') + ')'"></span>
                                </div>
                            </template>
                            <template x-if="!selectedFromAccount">
                                <span class="text-slate-400 font-normal">Select Company Bank Account...</span>
                            </template>
                            <svg class="w-4 h-4 text-slate-400 shrink-0 ml-1.5 transition-transform" :class="fromBankOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>

                        {{-- Selected Bank Balance in Words & Live Balance Display --}}
                        <div class="mt-1.5 flex flex-col gap-0.5 text-[11px]" x-show="selectedFromAccount">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 font-medium">Selected Bank Balance:</span>
                                <span :data-amt-words="selectedFromAccount?.current_balance || 0" class="font-extrabold font-mono text-xs cursor-help" :class="selectedFromAccount?.current_balance < 0 ? 'text-rose-600' : 'text-slate-800'" x-text="'₹ ' + numberFormat(selectedFromAccount?.current_balance || 0)"></span>
                            </div>
                            <span class="text-[10px] text-[#8a7522] italic font-semibold text-right leading-tight" 
                                  x-text="numberToWords(selectedFromAccount?.current_balance || 0)"></span>
                        </div>
                        <span x-show="errors.credit_account_id" x-cloak class="text-[10px] font-bold text-rose-500 block mt-1" x-text="errors.credit_account_id"></span>

                        <!-- SEARCH DROPDOWN POPOVER -->
                        <div x-show="fromBankOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover" style="display: none;">
                            <div class="p-2 border-b border-slate-100 bg-slate-50 sticky top-0 z-10">
                                <div class="relative flex items-center">
                                    <input type="text" x-ref="fromBankSearchInput" x-model="fromBankSearch" placeholder="Search bank name, account no, branch..."
                                           class="w-full pl-8 pr-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-800 focus:outline-none focus:border-[#a38c29] focus:ring-1 focus:ring-[#a38c29]">
                                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                </div>
                            </div>
                            <div class="overflow-y-auto divide-y divide-slate-100">
                                <template x-for="acc in filteredFromAccounts" :key="acc.id">
                                    <div @click="selectFromBank(acc)"
                                         class="p-2.5 hover:bg-slate-50 cursor-pointer flex items-center justify-between text-xs transition border-l-4 border-transparent"
                                         :class="selectedFromBankId == acc.id ? 'bg-amber-50/60 font-bold border-l-[#a38c29]' : ''">
                                        <div class="flex flex-col min-w-0 pr-2">
                                            <div class="flex items-center gap-1.5 truncate">
                                                <span class="font-bold text-slate-900" x-text="acc.bank_name"></span>
                                                <span class="text-slate-500 font-medium truncate" x-text="'— ' + (acc.account_name || 'Account')"></span>
                                            </div>
                                            <div class="text-[10px] text-slate-400 font-mono mt-0.5" x-text="'A/C: ' + (acc.account_number || '—') + (acc.branch_name ? ' • ' + acc.branch_name : '')"></div>
                                        </div>
                                        <div class="text-right font-mono shrink-0">
                                            <div class="text-[9px] text-slate-400 uppercase font-sans font-bold">Current Balance</div>
                                            <div :data-amt-words="acc.current_balance || 0" class="font-extrabold text-slate-800 text-xs sm:text-sm cursor-help" :class="acc.current_balance < 0 ? 'text-rose-600' : 'text-slate-800'" x-text="'₹ ' + numberFormat(acc.current_balance || 0)"></div>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="filteredFromAccounts.length === 0">
                                    <div class="p-4 text-center text-xs text-slate-400 italic">No matching company bank accounts found.</div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- TO ACCOUNT (COMPANY BANK ACCOUNT ONLY) -->
                    <div class="relative" @click.outside="toBankOpen = false">
                        <label class="text-[10px] font-extrabold uppercase tracking-widest block mb-1.5" :class="errors.destination_account_id ? 'text-rose-500' : 'text-slate-600'">
                            To Account (Debit / Destination) <span class="text-rose-500">*</span>
                        </label>
                        
                        <input type="hidden" name="destination_account_id" :value="selectedToAccount?.chart_account_id || selectedToBankId" required>
                        <input type="hidden" name="destination_bank_id" :value="selectedToBankId">

                        <!-- Trigger Button -->
                        <div @click="toBankOpen = !toBankOpen; if(toBankOpen) $nextTick(() => $refs.toBankSearchInput?.focus())"
                             :class="errors.destination_account_id ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/20' : 'border-slate-200 hover:border-[#a38c29]/60 bg-slate-50 hover:bg-white'"
                             class="w-full min-h-[42px] px-3.5 py-2 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] flex items-center justify-between transition shadow-2xs cursor-pointer border">
                            <template x-if="selectedToAccount">
                                <div class="flex items-center gap-1.5 truncate">
                                    <span class="px-2 py-0.5 bg-[#a38c29]/15 text-[#8a7522] rounded-md font-bold text-[10px] shrink-0" x-text="selectedToAccount.bank_name"></span>
                                    <span class="font-bold text-slate-800 truncate" x-text="selectedToAccount.account_name || selectedToAccount.bank_name"></span>
                                    <span class="text-slate-500 text-[10px] font-mono shrink-0" x-text="'(A/C: ' + (selectedToAccount.account_number ? '...' + selectedToAccount.account_number.slice(-4) : '—') + ')'"></span>
                                </div>
                            </template>
                            <template x-if="!selectedToAccount">
                                <span class="text-slate-400 font-normal">Select Company Bank Account...</span>
                            </template>
                            <svg class="w-4 h-4 text-slate-400 shrink-0 ml-1.5 transition-transform" :class="toBankOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>

                        {{-- Selected Bank Balance in Words & Live Balance Display --}}
                        <div class="mt-1.5 flex flex-col gap-0.5 text-[11px]" x-show="selectedToAccount">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 font-medium">Selected Bank Balance:</span>
                                <span :data-amt-words="selectedToAccount?.current_balance || 0" class="font-extrabold font-mono text-xs cursor-help" :class="selectedToAccount?.current_balance < 0 ? 'text-rose-600' : 'text-slate-800'" x-text="'₹ ' + numberFormat(selectedToAccount?.current_balance || 0)"></span>
                            </div>
                            <span class="text-[10px] text-[#8a7522] italic font-semibold text-right leading-tight" 
                                  x-text="numberToWords(selectedToAccount?.current_balance || 0)"></span>
                        </div>
                        <span x-show="errors.destination_account_id" x-cloak class="text-[10px] font-bold text-rose-500 block mt-1" x-text="errors.destination_account_id"></span>

                        <!-- SEARCH DROPDOWN POPOVER -->
                        <div x-show="toBankOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover" style="display: none;">
                            <div class="p-2 border-b border-slate-100 bg-slate-50 sticky top-0 z-10">
                                <div class="relative flex items-center">
                                    <input type="text" x-ref="toBankSearchInput" x-model="toBankSearch" placeholder="Search bank name, account no, branch..."
                                           class="w-full pl-8 pr-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-medium text-slate-800 focus:outline-none focus:border-[#a38c29] focus:ring-1 focus:ring-[#a38c29]">
                                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                </div>
                            </div>
                            <div class="overflow-y-auto divide-y divide-slate-100">
                                <template x-for="acc in filteredToAccounts" :key="acc.id">
                                    <div @click="selectToBank(acc)"
                                         class="p-2.5 hover:bg-slate-50 cursor-pointer flex items-center justify-between text-xs transition border-l-4 border-transparent"
                                         :class="selectedToBankId == acc.id ? 'bg-amber-50/60 font-bold border-l-[#a38c29]' : ''">
                                        <div class="flex flex-col min-w-0 pr-2">
                                            <div class="flex items-center gap-1.5 truncate">
                                                <span class="font-bold text-slate-900" x-text="acc.bank_name"></span>
                                                <span class="text-slate-500 font-medium truncate" x-text="'— ' + (acc.account_name || 'Account')"></span>
                                            </div>
                                            <div class="text-[10px] text-slate-400 font-mono mt-0.5" x-text="'A/C: ' + (acc.account_number || '—') + (acc.branch_name ? ' • ' + acc.branch_name : '')"></div>
                                        </div>
                                        <div class="text-right font-mono shrink-0">
                                            <div class="text-[9px] text-slate-400 uppercase font-sans font-bold">Current Balance</div>
                                            <div :data-amt-words="acc.current_balance || 0" class="font-extrabold text-slate-800 text-xs sm:text-sm cursor-help" x-text="'₹ ' + numberFormat(acc.current_balance || 0)"></div>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="filteredToAccounts.length === 0">
                                    <div class="p-4 text-center text-xs text-slate-400 italic">No matching company bank accounts found.</div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 3: Transfer Amount & Payment Mode (2 COLS) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-[10px] font-extrabold uppercase tracking-widest mb-1.5" :class="errors.amount ? 'text-rose-500' : 'text-slate-600'">Transfer Amount (₹) <span class="text-rose-500">*</span></label>
                        <input type="number" name="amount" required min="1" step="1" placeholder="e.g. 25000"
                               x-model.number="form.amount" @input="delete errors.amount"
                               :data-amt-words="form.amount || ''"
                               @keydown="if($event.key === '.' || $event.key === 'e' || $event.key === 'E' || $event.key === '-') $event.preventDefault()"
                               oninput="window.sanitizeAmountInput && window.sanitizeAmountInput(this)"
                               :class="errors.amount ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/20' : 'border-slate-200 focus:bg-white focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] bg-slate-50'"
                               class="w-full px-3.5 py-2.5 rounded-xl text-xs font-mono font-bold text-slate-900 focus:outline-none transition shadow-2xs">
                        <span x-show="errors.amount" x-cloak class="text-[10px] font-bold text-rose-500 block mt-1.5" x-text="errors.amount"></span>
                    </div>

                    <div class="relative" @click.outside="paymentModeOpen = false">
                        <label class="block text-[10px] font-extrabold uppercase tracking-widest mb-1.5" :class="errors.payment_mode ? 'text-rose-500' : 'text-slate-600'">Payment Mode <span class="text-rose-500">*</span></label>
                        <input type="hidden" name="payment_mode" :value="form.payment_mode">
                        <button type="button"
                                @click="paymentModeOpen = !paymentModeOpen"
                                class="erp-dropdown-trigger"
                                :class="paymentModeOpen ? 'active' : ''"
                                :style="errors.payment_mode ? 'height: 38px; border-color: #f43f5e !important; background-color: rgba(255,241,242,0.4) !important;' : 'height: 38px;'">
                            <span class="truncate text-xs font-semibold"
                                  :class="form.payment_mode ? 'text-slate-800' : 'text-slate-400 font-normal'"
                                  x-text="form.payment_mode || '— Select Payment Mode —'"></span>
                            <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="paymentModeOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <span x-show="errors.payment_mode" x-cloak class="text-[10px] font-bold text-rose-500 block mt-1.5" x-text="errors.payment_mode"></span>

                        <div x-show="paymentModeOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover"
                             style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                                <div @click="form.payment_mode = ''; paymentModeOpen = false"
                                     class="erp-dropdown-option"
                                     :class="!form.payment_mode ? 'selected-all' : ''">
                                    <span>— Select Payment Mode —</span>
                                </div>
                                @foreach($paymentModes as $pm)
                                    <div @click="form.payment_mode = {{ \Illuminate\Support\Js::from($pm->name) }}; delete errors.payment_mode; paymentModeOpen = false"
                                         class="erp-dropdown-option"
                                         :class="form.payment_mode === {{ \Illuminate\Support\Js::from($pm->name) }} ? 'selected' : ''">
                                        <span class="truncate">{{ $pm->name }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 4: Reference No & Supporting Document (2 COLS) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-[10px] font-extrabold text-slate-600 uppercase tracking-widest mb-1.5">Reference / UTR No.</label>
                        <input type="text" name="reference_no" placeholder="e.g. UTR8821 or Chq #40012" x-model="form.reference_no"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] rounded-xl text-xs font-semibold text-slate-800 focus:outline-none transition shadow-2xs">
                    </div>

                    <div>
                        <label class="block text-[10px] font-extrabold text-slate-600 uppercase tracking-widest mb-1.5">Supporting Document</label>
                        <div x-show="!fileName" class="border border-dashed border-slate-300 hover:border-[#a38c29] rounded-xl p-2 text-center bg-slate-50/50 flex flex-col items-center justify-center h-[42px] relative transition cursor-pointer">
                            <span class="text-[11px] font-semibold text-slate-600 block">Drag & Drop file or click to upload</span>
                            <input type="file" name="attachment" @change="handleFileChange($event)" class="absolute inset-0 opacity-0 cursor-pointer">
                        </div>

                        <div x-show="fileName" x-cloak class="border border-amber-300 bg-amber-50/80 rounded-xl p-2 flex items-center justify-between h-[42px] shadow-2xs">
                            <div class="flex items-center gap-2 overflow-hidden">
                                <span class="text-xs font-bold text-slate-900 truncate" x-text="fileName"></span>
                                <span class="text-[10px] text-[#7a671b] font-mono" x-text="fileSize"></span>
                            </div>
                            <button type="button" @click="clearFile()" class="p-1 text-rose-600 hover:bg-rose-100 rounded-lg transition">✕</button>
                        </div>
                    </div>
                </div>

                <!-- Row 5: Remarks / Purpose (FULL WIDTH) -->
                <div>
                    <label class="block text-[10px] font-extrabold text-slate-600 uppercase tracking-widest mb-1.5">Remarks / Purpose</label>
                    <textarea name="narration" rows="2" placeholder="e.g. Fund transfer for site payroll release or site cash box replenishment..." x-model="form.narration"
                              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] rounded-xl text-xs font-semibold text-slate-800 placeholder-slate-400 focus:outline-none transition shadow-2xs resize-none"></textarea>
                </div>

                <!-- MODAL FOOTER -->
                <div class="pt-5 border-t border-slate-100 flex items-center justify-end gap-3 shrink-0 bg-white">
                    <button type="button" @click="showFormModal = false" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase rounded-xl transition cursor-pointer">
                        CANCEL
                    </button>
                    <button type="submit" class="px-6 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-extrabold uppercase rounded-xl shadow-md transition cursor-pointer">
                        SAVE & POST ENTRY
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ── 4. CONTRA VOUCHERS SLIP / RECEIPT MODAL ── -->
    <div x-show="showSlipModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity print:hidden"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">
        
        <div id="printable-slip-modal" class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full overflow-hidden border-0 flex flex-col max-h-[90vh]"
             @click.away="closeSlipModal()">
            
            <!-- MODAL HEADER BAR (EXACT UNIT SETUP MODAL HEADER STYLE: #232018 DARK CHARCOAL + GOLD BADGE) -->
            <div class="bg-[#232018] px-6 py-5 border-b border-[#a38c29]/20 flex items-center justify-between shrink-0">
                <div>
                    <span class="text-[#a38c29] text-[10px] font-extrabold uppercase tracking-widest block mb-1">CONTRA VOUCHER SLIP</span>
                    <h2 class="text-base sm:text-lg font-extrabold text-white leading-tight" x-text="activeVoucher.voucher_number || 'JV-CONTRA-045'">JV-CONTRA-045</h2>
                </div>
                <button type="button" @click="closeSlipModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0 text-sm cursor-pointer">✕</button>
            </div>

            <div class="p-5 sm:p-6 overflow-y-auto space-y-4 flex-1 bg-slate-50/60 font-sans text-xs custom-scrollbar">
                <!-- SUMMARY CARDS (NO THEME COLOR, CLEAN NEUTRAL SLATE) -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
                        <span class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider block">Voucher Date</span>
                        <div class="text-xs font-mono font-bold text-slate-900" x-text="activeVoucher.date || '—'">31-Aug-2026</div>
                        <p class="text-[9.5px] text-slate-400 font-medium">Posting date</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
                        <span class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider block">Reference / UTR</span>
                        <div class="text-xs font-mono font-bold text-slate-900 truncate" :title="activeVoucher.reference_no" x-text="activeVoucher.reference_no || '—'">Cheque #40012</div>
                        <p class="text-[9.5px] text-slate-400 font-medium">Instrument / Txn Ref</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
                        <span class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider block">Transfer Amount</span>
                        <div :data-amt-words="activeVoucher.amount || 0" class="text-base font-mono font-black text-slate-900 tracking-tight cursor-help" x-text="'₹ ' + formatCurrency(activeVoucher.amount || 0)">₹ 25,000</div>
                        <p class="text-[9.5px] text-slate-400 font-medium">Total fund movement</p>
                    </div>
                </div>

                <!-- ARRANGE TABLE (CLEAN BORDERS, NO THEME COLOR, PROPER DR/CR STRUCTURE) -->
                <div class="border border-slate-200 rounded-xl overflow-hidden shadow-2xs bg-white">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-slate-800 text-white uppercase text-[10px] font-extrabold tracking-wider border-b border-slate-700">
                            <tr>
                                <th class="px-3.5 py-3 text-center w-14 border-r border-slate-700">Type</th>
                                <th class="px-4 py-3 text-left border-r border-slate-700">Account Head / Ledger</th>
                                <th class="px-4 py-3 text-left w-44 border-r border-slate-700">Transfer Nature</th>
                                <th class="px-4 py-3 text-right w-36 border-r border-slate-700">Debit (₹)</th>
                                <th class="px-4 py-3 text-right w-36">Credit (₹)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-800 bg-white">
                            {{-- DR Row: Destination Account (debit - money in) --}}
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-3.5 py-3 text-center border-r border-slate-100">
                                    <span class="inline-flex items-center justify-center px-2 py-0.5 rounded text-[10px] font-black uppercase bg-emerald-50 text-emerald-800 border border-emerald-300">
                                        DR
                                    </span>
                                </td>
                                <td class="px-4 py-3 border-r border-slate-100">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                                        <span class="font-bold text-slate-900 text-xs" x-text="activeVoucher.to_account || '—'"></span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 border-r border-slate-100">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Destination (Received)
                                    </span>
                                </td>
                                <td :data-amt-words="activeVoucher.amount || 0" class="px-4 py-3 text-right font-mono font-bold text-emerald-700 border-r border-slate-100 text-xs cursor-help"
                                    x-text="activeVoucher.amount ? '₹ ' + formatCurrency(activeVoucher.amount) : '—'">
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-slate-300 text-xs">—</td>
                            </tr>

                            {{-- CR Row: Source Account (credit - money out) --}}
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-3.5 py-3 text-center border-r border-slate-100">
                                    <span class="inline-flex items-center justify-center px-2 py-0.5 rounded text-[10px] font-black uppercase bg-rose-50 text-rose-800 border border-rose-300">
                                        CR
                                    </span>
                                </td>
                                <td class="px-4 py-3 border-r border-slate-100">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                                        <span class="font-bold text-slate-900 text-xs" x-text="activeVoucher.from_account || '—'"></span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 border-r border-slate-100">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Source (Disbursed)
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-slate-300 border-r border-slate-100 text-xs">—</td>
                                <td :data-amt-words="activeVoucher.amount || 0" class="px-4 py-3 text-right font-mono font-bold text-rose-700 text-xs cursor-help"
                                    x-text="activeVoucher.amount ? '₹ ' + formatCurrency(activeVoucher.amount) : '—'">
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-slate-100/90 border-t-2 border-slate-300 text-slate-900 font-bold text-xs">
                            <tr>
                                <td colspan="3" class="px-4 py-2.5 text-right uppercase tracking-wider text-[10px] text-slate-700 font-black border-r border-slate-200">
                                    <div class="flex items-center justify-between">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[9.5px] font-black uppercase bg-emerald-100/80 text-emerald-800 border border-emerald-300">
                                            <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            Double Entry Balanced
                                        </span>
                                        <span>Total:</span>
                                    </div>
                                </td>
                                <td :data-amt-words="activeVoucher.amount || 0" class="px-4 py-2.5 text-right font-mono font-black text-slate-900 border-r border-slate-200 text-xs cursor-help"
                                    x-text="activeVoucher.amount ? '₹ ' + formatCurrency(activeVoucher.amount) : '—'">
                                </td>
                                <td :data-amt-words="activeVoucher.amount || 0" class="px-4 py-2.5 text-right font-mono font-black text-slate-900 text-xs cursor-help"
                                    x-text="activeVoucher.amount ? '₹ ' + formatCurrency(activeVoucher.amount) : '—'">
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- NARRATION / REMARKS MEMO (CLEAN CARD) -->
                <div class="p-3.5 rounded-xl bg-white border border-slate-200 shadow-2xs space-y-1.5">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                        <span>Narration / Particulars Memo</span>
                    </span>
                    <p class="text-xs font-semibold text-slate-800 leading-relaxed bg-slate-50 p-2.5 rounded-lg border border-slate-100" 
                       x-text="activeVoucher.narration || 'No narration memo specified for this contra transfer.'"></p>
                </div>
            </div>

            <!-- MODAL FOOTER (NO THEME COLOR) -->
            <div class="px-6 py-3.5 bg-slate-100 border-t border-slate-200 flex items-center justify-between shrink-0">
                <button type="button" @click="closeSlipModal()" 
                        class="px-5 py-2 border border-slate-300 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase rounded-xl transition cursor-pointer active:scale-95">
                    Close
                </button>
                <button type="button" @click="printVoucherSlip()" 
                        class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-black uppercase rounded-xl transition shadow-2xs flex items-center gap-2 cursor-pointer active:scale-95">
                    <svg class="w-3.5 h-3.5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Print Slip</span>
                </button>
            </div>
        </div>
    </div>

</div>

<!-- ── 5. ALPINE.JS REACTIVE WORKSPACE LOGIC ── -->
<script>
function contraVoucherWorkspace() {
    return {
        transactionType: 'bank_to_bank',
        fileName: '',
        fileSize: '',
        showFormModal: false,
        showSlipModal: false,
        activeVoucher: {},

        // Search, Project, Bank Filter & Pagination State
        @php
            $contraFilterProjects = collect($filterProjects ?? ($projects ?? []));
            $defaultContraProject = $contraFilterProjects->firstWhere('is_active', true) ?? $contraFilterProjects->first();
            $defaultContraProjectId = request()->has('project_id')
                ? (request('project_id') === 'all' ? '' : (string) request('project_id'))
                : ($defaultContraProject ? (string) $defaultContraProject->id : '');
        @endphp
        projectsList: @json($contraFilterProjects->map(fn($p) => ['id' => (string) $p->id, 'name' => $p->name, 'is_active' => (bool) $p->is_active])->values()),
        defaultProjectId: @json($defaultContraProjectId),
        selectedProjectFilter: @json($defaultContraProjectId),
        filterProjectOpen: false,
        filterProjectSearch: '',
        searchQuery: '',
        selectedBankFilter: '',
        filterBankOpen: false,
        filterBankSearch: '',
        currentPage: 1,
        perPage: 10,
        perPageDropdownOpen: false,

        @php
            $formattedContras = [];
            if(isset($recentContras) && count($recentContras) > 0) {
                foreach($recentContras as $v) {
                    $creditLine = $v->lines->firstWhere('credit', '>', 0);
                    $debitLine = $v->lines->firstWhere('debit', '>', 0);
                    $transferAmt = $debitLine?->debit ?? $creditLine?->credit ?? 0;
                    $fromName = $creditLine?->account?->name ?? '—';
                    $toName = $debitLine?->account?->name ?? '—';

                    $vProjId = (string)($v->resolved_project_id ?? '');
                    $vProjName = (string)($v->resolved_project_name ?? '—');
                    if ($vProjId === '' && $v->voucher_number && str_starts_with(strtoupper((string)$v->voucher_number), 'PCON-')) {
                        $pctFallback = \App\Models\PettyCashTransaction::with('pettyCashBox.project')
                            ->where('voucher_id', $v->id)
                            ->orWhere('voucher_number', $v->voucher_number)
                            ->first();
                        if ($pctFallback?->pettyCashBox?->project_id) {
                            $vProjId = (string)$pctFallback->pettyCashBox->project_id;
                            $vProjName = (string)($pctFallback->pettyCashBox->project?->name ?? '—');
                        }
                    }

                    $formattedContras[] = [
                        'id' => $v->id,
                        'voucher_number' => (string)$v->voucher_number,
                        'date' => \Carbon\Carbon::parse($v->date)->format('d-M-Y'),
                        'from_account' => (string)$fromName,
                        'to_account' => (string)$toName,
                        'reference_no' => (string)($v->reference_no ?? '—'),
                        'amount' => (float)$transferAmt,
                        'narration' => (string)($v->narration ?? '—'),
                        'project_id' => $vProjId,
                        'project_name' => $vProjName,
                    ];
                }
            }
        @endphp
        rawRecentContras: {!! json_encode($formattedContras) !!},

        form: {
            date: '{{ date("Y-m-d") }}',
            voucher_number: '{{ $voucherNumber }}',
            destination_account_id: '',
            credit_account_id: '',
            amount: '',
            payment_mode: '',
            reference_no: '',
            project_id: '',
            narration: ''
        },

        selectedFromAccountName: '',
        selectedToAccountName: '',

        // Company Bank Accounts Master
        @php
            $formattedCompanyBanks = [];
            foreach($companyBankAccounts as $b) {
                $formattedCompanyBanks[] = [
                    'id' => $b->id,
                    'chart_account_id' => $b->chart_account_id ?? $b->id,
                    'bank_name' => (string)$b->bank_name,
                    'account_name' => (string)($b->account_name ?? $b->bank_name),
                    'account_number' => (string)($b->account_number ?? ''),
                    'branch_name' => (string)($b->branch_name ?? ''),
                    'current_balance' => (float)($b->current_balance ?? 0),
                ];
            }
        @endphp
        companyBankAccounts: {!! json_encode($formattedCompanyBanks) !!},

        txnTypeOpen: false,
        paymentModeOpen: false,
        transactionTypeOptions: [
            { value: 'bank_to_bank', label: 'Bank to Bank Transfer' },
            { value: 'cash_withdrawal', label: 'Bank Cash Withdrawal (Petty Cash Refill)' },
            { value: 'cash_deposit', label: 'Cash Deposit (Cash Box → Bank Account)' },
        ],
        fromBankOpen: false,
        fromBankSearch: '',
        toBankOpen: false,
        toBankSearch: '',
        selectedFromBankId: '',
        selectedToBankId: '',
        fromAccountBalance: 0,
        toAccountBalance: 0,
        projectName: '',

        getTransactionTypeLabel() {
            const found = this.transactionTypeOptions.find(o => o.value === this.transactionType);
            return found ? found.label : 'Bank to Bank Transfer';
        },

        get filteredFilterProjects() {
            const list = this.projectsList || [];
            if (!this.filterProjectSearch) return list;
            const q = this.filterProjectSearch.toLowerCase().trim();
            return list.filter(p => (p.name || '').toLowerCase().includes(q));
        },

        getSelectedFilterProjectName() {
            if (!this.selectedProjectFilter) return '— All Projects —';
            const found = (this.projectsList || []).find(p => String(p.id) === String(this.selectedProjectFilter));
            return found ? found.name : '— All Projects —';
        },

        selectFilterProject(projId) {
            this.selectedProjectFilter = (projId !== '' && projId !== null && projId !== undefined) ? String(projId) : '';
            this.filterProjectOpen = false;
            this.filterProjectSearch = '';
            this.currentPage = 1;
        },

        get selectedFilterAccount() {
            if (!this.selectedBankFilter) return null;
            const b = this.selectedBankFilter.toLowerCase().trim();
            return this.companyBankAccounts.find(acc => 
                acc.bank_name.toLowerCase() === b ||
                (acc.account_name && acc.account_name.toLowerCase() === b)
            ) || null;
        },

        get filteredFilterAccounts() {
            let list = this.companyBankAccounts;
            if (!this.filterBankSearch) return list;
            const q = this.filterBankSearch.toLowerCase().trim();
            return list.filter(b => 
                (b.bank_name && b.bank_name.toLowerCase().includes(q)) ||
                (b.account_name && b.account_name.toLowerCase().includes(q)) ||
                (b.account_number && b.account_number.toLowerCase().includes(q)) ||
                (b.branch_name && b.branch_name.toLowerCase().includes(q))
            );
        },

        selectFilterBank(acc) {
            if (!acc) {
                this.selectedBankFilter = '';
            } else {
                this.selectedBankFilter = acc.bank_name;
            }
            this.filterBankOpen = false;
            this.filterBankSearch = '';
            this.currentPage = 1;
        },

        initBankDefaults() {
            // No default bank pre-selected — user must choose FROM and TO manually
            this.txnTypeOpen = false;
            this.paymentModeOpen = false;
            this.fromBankOpen = false;
            this.toBankOpen = false;
            this.selectedFromBankId = '';
            this.selectedToBankId = '';
            this.form.credit_account_id = '';
            this.form.destination_account_id = '';
            this.selectedFromAccountName = '';
            this.selectedToAccountName = '';
            this.fromAccountBalance = 0;
            this.toAccountBalance = 0;
            this.errors = {};
        },

        get selectedFromAccount() {
            return this.companyBankAccounts.find(b => b.id == this.selectedFromBankId) || null;
        },

        get selectedToAccount() {
            return this.companyBankAccounts.find(b => b.id == this.selectedToBankId) || null;
        },

        get filteredFromAccounts() {
            let list = this.companyBankAccounts;
            if (!this.fromBankSearch) return list;
            const q = this.fromBankSearch.toLowerCase().trim();
            return list.filter(b => 
                (b.bank_name && b.bank_name.toLowerCase().includes(q)) ||
                (b.account_name && b.account_name.toLowerCase().includes(q)) ||
                (b.account_number && b.account_number.toLowerCase().includes(q)) ||
                (b.branch_name && b.branch_name.toLowerCase().includes(q))
            );
        },

        get filteredToAccounts() {
            // Exclude the currently selected FROM bank from destination list
            let list = this.companyBankAccounts.filter(b => b.id != this.selectedFromBankId);
            if (!this.toBankSearch) return list;
            const q = this.toBankSearch.toLowerCase().trim();
            return list.filter(b => 
                (b.bank_name && b.bank_name.toLowerCase().includes(q)) ||
                (b.account_name && b.account_name.toLowerCase().includes(q)) ||
                (b.account_number && b.account_number.toLowerCase().includes(q)) ||
                (b.branch_name && b.branch_name.toLowerCase().includes(q))
            );
        },

        selectFromBank(acc) {
            this.selectedFromBankId = acc.id;
            this.form.credit_account_id = acc.chart_account_id || acc.id;
            this.selectedFromAccountName = acc.bank_name;
            this.fromAccountBalance = acc.current_balance;
            this.fromBankOpen = false;
            this.fromBankSearch = '';
            delete this.errors.credit_account_id;
            // If TO was same bank, auto-clear it so user must pick a different one
            if (this.selectedToBankId && this.selectedToBankId == acc.id) {
                this.selectedToBankId = '';
                this.form.destination_account_id = '';
                this.selectedToAccountName = '';
                this.toAccountBalance = 0;
            }
            delete this.errors.destination_account_id;
        },

        selectToBank(acc) {
            this.selectedToBankId = acc.id;
            this.form.destination_account_id = acc.chart_account_id || acc.id;
            this.selectedToAccountName = acc.bank_name;
            this.toAccountBalance = acc.current_balance;
            this.toBankOpen = false;
            this.toBankSearch = '';
            delete this.errors.destination_account_id;
            if (this.selectedFromBankId && this.selectedFromBankId == acc.id) {
                this.errors.destination_account_id = 'Source and destination cannot be the same bank account.';
            }
        },

        numberFormat(val) {
            let n = parseFloat(val) || 0;
            return n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        formatCurrency(val) {
            return this.numberFormat(val);
        },

        numberToWords(val) {
            let num = parseFloat(val) || 0;
            if (num === 0) return 'Zero Rupees Only';
            let prefix = '';
            if (num < 0) {
                prefix = '(Negative / Overdraft) ';
                num = Math.abs(num);
            }
            let integerPart = Math.floor(num);
            let decimalPart = Math.round((num - integerPart) * 100);

            const a = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
            const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
            function toWords(n) {
                if (n < 20) return a[n];
                let digit = n % 10;
                return b[Math.floor(n / 10)] + (digit ? ' ' + a[digit] : '');
            }

            let str = '';
            let crore = Math.floor(integerPart / 10000000);
            integerPart %= 10000000;
            let lakh = Math.floor(integerPart / 100000);
            integerPart %= 100000;
            let thousand = Math.floor(integerPart / 1000);
            integerPart %= 1000;
            let hundred = Math.floor(integerPart / 100);
            let rest = integerPart % 100;

            if (crore > 0) str += toWords(crore) + ' Crore ';
            if (lakh > 0) str += toWords(lakh) + ' Lakh ';
            if (thousand > 0) str += toWords(thousand) + ' Thousand ';
            if (hundred > 0) str += toWords(hundred) + ' Hundred ';
            if (rest > 0) str += (str !== '' ? 'and ' : '') + toWords(rest) + ' ';

            let res = str.trim() ? str.trim() + ' Rupees' : '';
            if (decimalPart > 0) {
                let paiseStr = toWords(decimalPart) + ' Paise';
                res = res ? res + ' and ' + paiseStr : paiseStr;
            }
            return prefix + (res ? res + ' Only' : '');
        },

        submitted: false,
        errors: {},

        validateForm() {
            this.submitted = true;
            this.errors = {};
            if (!this.form.date) this.errors.date = 'The voucher date field is required.';
            if (!this.selectedFromBankId) this.errors.credit_account_id = 'Please select a company source bank account.';
            if (!this.selectedToBankId) this.errors.destination_account_id = 'Please select a company destination bank account.';
            if (this.selectedFromBankId && this.selectedToBankId && this.selectedFromBankId === this.selectedToBankId) {
                this.errors.destination_account_id = 'Source and destination cannot be the same bank account.';
            }
            if (!this.form.amount || Number(this.form.amount) <= 0) this.errors.amount = 'The transfer amount field is required.';
            if (this.selectedFromAccount && Number(this.form.amount) > Number(this.selectedFromAccount.current_balance)) {
                this.errors.amount = 'Transfer amount exceeds available balance in source account.';
            }
            if (!this.form.payment_mode) this.errors.payment_mode = 'Please select a payment mode.';
            
            return Object.keys(this.errors).length === 0;
        },

        submitForm(e) {
            if (!this.validateForm()) {
                e.preventDefault();
                return false;
            }
        },

        init() {
            this.initBankDefaults();
            this.onTransactionTypeChange();
            this.$watch('selectedProjectFilter', () => { this.currentPage = 1; });
            this.$watch('searchQuery', () => { this.currentPage = 1; });
            this.$watch('selectedBankFilter', () => { this.currentPage = 1; });
        },

        get filteredContras() {
            let list = this.rawRecentContras;

            if (this.selectedProjectFilter) {
                const targetObj = (this.projectsList || []).find(p => String(p.id) === String(this.selectedProjectFilter));
                const targetName = targetObj ? (targetObj.name || '').trim().toLowerCase() : '';
                list = list.filter(v => {
                    if (v.project_id !== undefined && v.project_id !== null && String(v.project_id) !== '') {
                        return String(v.project_id) === String(this.selectedProjectFilter);
                    }
                    if (!targetName) return false;
                    return ((v.project_name || '').trim().toLowerCase() === targetName) ||
                           ((v.narration || '').toLowerCase().includes(targetName)) ||
                           ((v.reference_no || '').toLowerCase().includes(targetName));
                });
            }

            if (this.searchQuery && this.searchQuery.trim() !== '') {
                const q = this.searchQuery.toLowerCase().trim();
                list = list.filter(v => 
                    (v.voucher_number && v.voucher_number.toLowerCase().includes(q)) ||
                    (v.from_account && v.from_account.toLowerCase().includes(q)) ||
                    (v.to_account && v.to_account.toLowerCase().includes(q)) ||
                    (v.reference_no && v.reference_no.toLowerCase().includes(q)) ||
                    (v.narration && v.narration.toLowerCase().includes(q))
                );
            }

            if (this.selectedBankFilter && this.selectedBankFilter.trim() !== '') {
                const b = this.selectedBankFilter.toLowerCase().trim();
                const bWord = b.split(' ')[0].replace(/[^a-z0-9]/g, '');
                list = list.filter(v => {
                    const fromLower = (v.from_account || '').toLowerCase();
                    const toLower = (v.to_account || '').toLowerCase();
                    return fromLower.includes(b) || toLower.includes(b) ||
                           (bWord.length > 2 && (fromLower.includes(bWord) || toLower.includes(bWord)));
                });
            }

            return list;
        },

        get totalTransferAmount() {
            return this.filteredContras.reduce((sum, v) => sum + (parseFloat(v.amount) || 0), 0);
        },

        getEffectivePerPage() {
            if (this.perPage === 'all') {
                return Math.max(this.filteredContras.length, 1);
            }
            const n = parseInt(this.perPage, 10);
            return (!isNaN(n) && n > 0) ? n : 10;
        },

        get paginatedContras() {
            const safePage = Math.min(Math.max(1, this.currentPage), this.totalPages);
            const size = this.getEffectivePerPage();
            const start = (safePage - 1) * size;
            return this.filteredContras.slice(start, start + size);
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.filteredContras.length / this.getEffectivePerPage()));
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

        get paginationStart() {
            if (this.filteredContras.length === 0) return 0;
            return (this.currentPage - 1) * this.getEffectivePerPage() + 1;
        },

        get paginationEnd() {
            return Math.min(this.currentPage * this.getEffectivePerPage(), this.filteredContras.length);
        },

        resetFilters() {
            this.selectedProjectFilter = this.defaultProjectId;
            this.filterProjectOpen = false;
            this.filterProjectSearch = '';
            this.selectedBankFilter = '';
            this.searchQuery = '';
            this.currentPage = 1;
        },

        onTransactionTypeChange() {
            // Payment mode is chosen by the user from DB-driven dropdown; just reset it when type changes
            this.form.payment_mode = '';
        },

        updateProjectName() {
            const sel = document.querySelector('select[name="project_id"]');
            if (sel && sel.selectedIndex >= 0) {
                this.projectName = sel.options[sel.selectedIndex].text;
            }
        },

        handleFileChange(event) {
            const file = event.target.files[0];
            if (file) {
                this.fileName = file.name;
                this.fileSize = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
            }
        },

        clearFile() {
            this.fileName = '';
            this.fileSize = '';
            const input = document.querySelector('input[type="file"][name="attachment"]');
            if (input) input.value = '';
        },

        openSlipModal(voucherData) {
            this.activeVoucher = voucherData;
            this.showSlipModal = true;
        },

        closeSlipModal() {
            this.showSlipModal = false;
        },

        isPrinting: false,
        printTable() {
            this.isPrinting = true;
            this.$nextTick(() => {
                setTimeout(() => {
                    window.print();
                    setTimeout(() => { this.isPrinting = false; }, 800);
                }, 100);
            });
        },

        exportPdf() {
            const payload = {
                project_id: this.selectedProjectFilter || '',
                bank: this.selectedBankFilter || '',
                search: this.searchQuery || '',
                rows: (this.filteredContras || []).map(v => ({
                    voucher_number: v.voucher_number || '—',
                    date: v.date || '—',
                    from_account: v.from_account || '—',
                    to_account: v.to_account || '—',
                    reference_no: v.reference_no || '—',
                    narration: v.narration || '—',
                    amount: Number(v.amount || 0),
                })),
            };

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route('vouchers.contra.export-pdf') }}';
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
        },

        async exportExcel() {
            if (typeof ExcelJS === 'undefined') {
                alert('ExcelJS library is loading. Please try again in a moment.');
                return;
            }

            const workbook = new ExcelJS.Workbook();
            const worksheet = workbook.addWorksheet('Contra Directory');

            // Freeze top 3 rows for smooth horizontal and vertical scrolling
            worksheet.views = [{ state: 'frozen', xSplit: 2, ySplit: 3, activePane: 'bottomRight' }];
            worksheet.pageSetup = {
                paperSize: 9,
                orientation: 'landscape',
                fitToPage: true,
                fitToWidth: 1,
                fitToHeight: 0
            };

            // Set column widths with adequate padding
            worksheet.columns = [
                { width: 10 }, // SL NO
                { width: 24 }, // VOUCHER NO
                { width: 18 }, // DATE
                { width: 38 }, // FROM ACCOUNT
                { width: 38 }, // TO ACCOUNT
                { width: 22 }, // MODE / REF NO
                { width: 26 }, // TRANSFER AMOUNT
                { width: 45 }  // REMARKS / NARRATION
            ];

            // ── 1. Company Title Banner (Row 1) ──
            worksheet.mergeCells('A1:H1');
            const titleCell = worksheet.getCell('A1');
            titleCell.value = 'TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD.';
            titleCell.font = { name: 'Calibri', size: 14, bold: true, color: { argb: 'FFFFFFFF' } };
            titleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1E5D88' } };
            titleCell.alignment = { horizontal: 'center', vertical: 'middle' };
            worksheet.getRow(1).height = 38;

            // ── 2. Subtitle Banner (Row 2) ──
            worksheet.mergeCells('A2:H2');
            const subTitleCell = worksheet.getCell('A2');
            const todayStr = (new Date()).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).toUpperCase();
            subTitleCell.value = 'INTERNAL CONTRA TRANSFERS DIRECTORY · GENERATED ON ' + todayStr;
            subTitleCell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFF0E6B3' } };
            subTitleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF232018' } };
            subTitleCell.alignment = { horizontal: 'center', vertical: 'middle' };
            worksheet.getRow(2).height = 26;

            // ── 3. Table Column Headers (Row 3) ──
            const headerRow = worksheet.getRow(3);
            headerRow.height = 30;
            const headers = ['SL NO', 'VOUCHER NO.', 'DATE', 'FROM ACCOUNT (SOURCE)', 'TO ACCOUNT (DESTINATION)', 'MODE / REF NO.', 'TRANSFER AMOUNT (RS)', 'REMARKS / NARRATION'];
            headers.forEach((h, i) => {
                const cell = headerRow.getCell(i + 1);
                cell.value = h;
                cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF9C8226' } };
                cell.alignment = {
                    horizontal: i === 0 || i === 1 || i === 2 || i === 5 ? 'center' : (i === 6 ? 'right' : 'left'),
                    vertical: 'middle'
                };
                cell.border = {
                    top: { style: 'thin', color: { argb: 'FF826D1F' } },
                    bottom: { style: 'thin', color: { argb: 'FF826D1F' } },
                    left: { style: 'thin', color: { argb: 'FF826D1F' } },
                    right: { style: 'thin', color: { argb: 'FF826D1F' } }
                };
            });

            // ── 4. Populate Data Rows ──
            const contras = this.filteredContras;
            let totalTransferAmt = 0;

            contras.forEach((v, index) => {
                const rowIndex = index + 4;
                const row = worksheet.getRow(rowIndex);
                row.height = 26;

                const bgHex = (index % 2 === 0) ? 'FFFFFFFF' : 'FFF8FAFC';
                const amt = parseFloat(v.amount || 0);
                totalTransferAmt += amt;

                // SL NO
                const c1 = row.getCell(1);
                c1.value = index + 1;
                c1.alignment = { horizontal: 'center', vertical: 'middle' };
                c1.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF64748B' } };

                // VOUCHER NO
                const c2 = row.getCell(2);
                c2.value = v.voucher_number || '';
                c2.alignment = { horizontal: 'center', vertical: 'middle' };
                c2.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF0F172A' } };

                // DATE
                const c3 = row.getCell(3);
                const rawDate = v.date ? v.date : '';
                if (rawDate && /^\d{4}-\d{2}-\d{2}$/.test(rawDate)) {
                    const [yyyy, mm, dd] = rawDate.split('-');
                    c3.value = new Date(parseInt(yyyy), parseInt(mm) - 1, parseInt(dd));
                } else {
                    c3.value = rawDate;
                }
                c3.numFormat = 'DD-MMM-YYYY';
                c3.alignment = { horizontal: 'center', vertical: 'middle' };
                c3.font = { name: 'Calibri', size: 10, color: { argb: 'FF334155' } };

                // FROM ACCOUNT (Source - Blue text accent)
                const c4 = row.getCell(4);
                c4.value = v.from_account || '—';
                c4.alignment = { horizontal: 'left', vertical: 'middle' };
                c4.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF1E3A8A' } };

                // TO ACCOUNT (Destination - Emerald Green text accent)
                const c5 = row.getCell(5);
                c5.value = v.to_account || '—';
                c5.alignment = { horizontal: 'left', vertical: 'middle' };
                c5.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF065F46' } };

                // REF NO
                const c6 = row.getCell(6);
                c6.value = v.reference_no || 'RTGS / UTR';
                c6.alignment = { horizontal: 'center', vertical: 'middle' };
                c6.font = { name: 'Calibri', size: 10, color: { argb: 'FF475569' } };

                // TRANSFER AMOUNT (Light Blue background fill + Currency Number Format)
                const c7 = row.getCell(7);
                c7.value = amt;
                c7.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                c7.alignment = { horizontal: 'right', vertical: 'middle' };
                c7.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF0F172A' } };

                // NARRATION
                const c8 = row.getCell(8);
                c8.value = v.narration || '';
                c8.alignment = { horizontal: 'left', vertical: 'middle' };
                c8.font = { name: 'Calibri', size: 10, italic: true, color: { argb: 'FF475569' } };

                for (let col = 1; col <= 8; col++) {
                    const c = row.getCell(col);
                    if (col === 7) {
                        c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFEFF6FF' } };
                    } else {
                        c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bgHex } };
                    }
                    c.border = {
                        top: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                        bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                        left: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                        right: { style: 'thin', color: { argb: 'FFCBD5E1' } }
                    };
                }
            });

            // ── 5. Total Register Summary Row ──
            const totalRowIndex = contras.length + 4;
            worksheet.mergeCells(`A${totalRowIndex}:F${totalRowIndex}`);
            
            const totalLabelCell = worksheet.getCell(`A${totalRowIndex}`);
            totalLabelCell.value = 'TOTAL REGISTER SUMMARY (CONTRA TRANSFERS)';
            totalLabelCell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
            totalLabelCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1E5D88' } };
            totalLabelCell.alignment = { horizontal: 'center', vertical: 'middle' };

            const totalAmtCell = worksheet.getCell(`G${totalRowIndex}`);
            totalAmtCell.value = totalTransferAmt;
            totalAmtCell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
            totalAmtCell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FF38BDF8' } };
            totalAmtCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1E5D88' } };
            totalAmtCell.alignment = { horizontal: 'right', vertical: 'middle' };

            const totalCountCell = worksheet.getCell(`H${totalRowIndex}`);
            totalCountCell.value = `${contras.length} Contra Transfers Logged`;
            totalCountCell.font = { name: 'Calibri', size: 9.5, bold: true, italic: true, color: { argb: 'FFFFFFFF' } };
            totalCountCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1E5D88' } };
            totalCountCell.alignment = { horizontal: 'left', vertical: 'middle' };

            const totalRow = worksheet.getRow(totalRowIndex);
            totalRow.height = 32;
            for (let col = 1; col <= 8; col++) {
                totalRow.getCell(col).border = {
                    top: { style: 'thin', color: { argb: 'FF164666' } },
                    bottom: { style: 'thin', color: { argb: 'FF164666' } },
                    left: { style: 'thin', color: { argb: 'FF164666' } },
                    right: { style: 'thin', color: { argb: 'FF164666' } }
                };
            }

            const buffer = await workbook.xlsx.writeBuffer();
            const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            const filename = 'Contra_Vouchers_Directory_' + (new Date().toISOString().split('T')[0]) + '.xlsx';
            
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        },

        printVoucherSlip() {
            window.print();
        },

        formatCurrency(val) {
            return Number(Math.round(val || 0)).toLocaleString('en-IN');
        }
    }
}
</script>

<script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>

@include('partials.amount-words-tooltip')

</x-erp-layout>
