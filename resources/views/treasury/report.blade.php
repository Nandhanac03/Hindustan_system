<x-erp-layout title="Treasury Cash Flow Report" headerTitle="Bank & Treasury Management">

{{-- ExcelJS Corporate Export Library --}}
<script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>

<style>
/* CRITICAL: @page must be defined at the stylesheet root for Chromium/WebKit to honor landscape mode */
@page {
    size: landscape;
    margin: 0;
}

@media screen {
    .print-exec-header,
    .reports-banner-container.print-exec-banner {
        display: none !important;
    }
}

@media print {
    @page {
        size: landscape;
        margin: 0;
    }
    html, body {
        background: #ffffff !important;
        color: #0f172a !important;
        font-size: 7.5pt !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 6mm 8mm !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* 1. Complete Web Clutter & Sidebar Removal */
    .web-only-workspace,
    .print\:hidden,
    [class*="print:hidden"],
    .treasury-pagination-bar,
    header, nav, aside, footer, button, select, input, 
    .custom-scrollbar::-webkit-scrollbar, [class*="nav"], [class*="sidebar"] {
        display: none !important;
        visibility: hidden !important;
        height: 0 !important;
        max-height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        overflow: hidden !important;
    }

    /* 2. Reset ERP Layout Parent Flex Containers & Left Sidebar Padding */
    div.lg\:pl-72, [class*="lg:pl-72"], [class*="pl-72"] {
        padding-left: 0 !important;
        margin-left: 0 !important;
        width: 100% !important;
        min-height: auto !important;
        height: auto !important;
        display: block !important;
        flex: none !important;
    }
    main, .flex-1.p-6, main.flex-1 {
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        min-height: auto !important;
        height: auto !important;
        display: block !important;
        flex: none !important;
    }
    .max-w-\[1800px\], .max-w-3xl {
        max-width: 100% !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        box-shadow: none !important;
        border: none !important;
    }

    /* 3. Executive Corporate Letterhead Header (Exact Exchange Report Standard) */
    .print-exec-header {
        display: block !important;
        visibility: visible !important;
        width: 100% !important;
        margin-top: 0 !important;
        margin-bottom: 12px !important;
        padding-bottom: 10px !important;
        border-bottom: 2px solid #a38c29 !important;
        page-break-inside: avoid !important;
        page-break-after: avoid !important;
        break-after: avoid !important;
        background: transparent !important;
    }

    /* 4. Top Banner Print Styling (Exact Exchange Report Golden Banner) */
    .reports-banner-container.print-exec-banner {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: space-between !important;
        width: 100% !important;
        margin-top: 0 !important;
        margin-bottom: 12px !important;
        padding: 12px 18px !important;
        border: 1px solid #e6d594 !important;
        border-radius: 10px !important;
        background: #fffdf5 !important;
        page-break-inside: avoid !important;
        page-break-after: avoid !important;
        break-after: avoid !important;
        box-sizing: border-box !important;
    }

    /* 5. Table Container: Completely Transparent Block Flow */
    .treasury-table-card {
        display: block !important;
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        background: transparent !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: visible !important;
        page-break-before: auto !important;
        break-before: auto !important;
        page-break-inside: auto !important;
        break-inside: auto !important;
    }

    .treasury-table-header-box {
        display: block !important;
        padding: 8px 12px !important;
        margin-top: 4px !important;
        margin-bottom: 8px !important;
        background: #f8fafc !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 8px !important;
        page-break-after: avoid !important;
        break-after: avoid !important;
        page-break-inside: avoid !important;
        break-inside: auto !important;
        box-sizing: border-box !important;
    }

    .treasury-table-wrapper,
    .overflow-x-auto {
        display: block !important;
        overflow: visible !important;
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        box-shadow: none !important;
        page-break-before: auto !important;
        break-before: auto !important;
        page-break-inside: auto !important;
        break-inside: auto !important;
    }

    /* 6. Table Formatting: Clean Modern Corporate Styling from Picture 3 */
    table#treasuryReportTable {
        display: table !important;
        width: 100% !important;
        max-width: 100% !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        font-size: 7.2pt !important;
        margin: 0 !important;
        page-break-before: auto !important;
        break-before: auto !important;
        page-break-inside: auto !important;
        break-inside: auto !important;
    }
    table#treasuryReportTable colgroup {
        display: table-column-group !important;
    }
    table#treasuryReportTable thead {
        display: table-header-group !important;
    }
    table#treasuryReportTable thead tr {
        page-break-inside: avoid !important;
        page-break-after: avoid !important;
        break-after: avoid !important;
    }
    table#treasuryReportTable thead th {
        background-color: var(--erp-table-header-bg, #534E47) !important;
        color: #ffffff !important;
        font-size: 6.8pt !important;
        font-weight: 800 !important;
        padding: 7.5px 5px !important;
        border: none !important;
        border-right: 0.5pt solid rgba(255,255,255,0.35) !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        letter-spacing: 0.25px !important;
        text-transform: uppercase !important;
        box-sizing: border-box !important;
    }
    table#treasuryReportTable tbody {
        display: table-row-group !important;
        page-break-inside: auto !important;
        break-inside: auto !important;
    }
    table#treasuryReportTable tbody tr {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    table#treasuryReportTable tbody td {
        padding: 6.5px 5px !important;
        font-size: 7pt !important;
        border: none !important;
        border-bottom: 0.5pt solid #e2e8f0 !important;
        box-sizing: border-box !important;
        vertical-align: middle !important;
        line-height: 1.35 !important;
    }
    table#treasuryReportTable tbody tr:nth-child(even) td {
        background-color: #fbfaf6 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    table#treasuryReportTable tfoot {
        display: table-footer-group !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    table#treasuryReportTable tfoot td {
        padding: 7px 5px !important;
        font-size: 7.2pt !important;
        background-color: #f8fafc !important;
        border-top: 1.5pt solid #a38c29 !important;
        border-bottom: 1.5pt solid #a38c29 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        font-weight: 800 !important;
    }

    /* Reset font size on child elements inside table */
    table#treasuryReportTable td div, 
    table#treasuryReportTable td span {
        font-size: inherit;
    }
    table#treasuryReportTable td .text-\[10px\], 
    table#treasuryReportTable td .text-\[9px\] {
        font-size: 6pt !important;
    }
    table#treasuryReportTable td .rounded-full, 
    table#treasuryReportTable td .rounded {
        font-size: 5.5pt !important;
        padding: 1.5px 4px !important;
        line-height: 1.1 !important;
    }

    /* Allow standard text cells to wrap nicely */
    .whitespace-nowrap:not(.amount-cell):not(th) {
        white-space: normal !important;
    }
    .truncate {
        overflow: visible !important;
        text-overflow: clip !important;
        white-space: normal !important;
    }

    /* Strict formatting for monetary cells */
    .amount-cell, table#treasuryReportTable td.amount-cell {
        white-space: nowrap !important;
        font-size: 7.2pt !important;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
        text-align: right !important;
        letter-spacing: -0.2px !important;
        padding-right: 6px !important;
    }
}

/* Responsive multi-row filter bar on desktop so 7 filters + Reset never overlap */
@media (min-width: 1024px) {
    .trp-filter-bar {
        display: block !important;
        width: 100% !important;
    }
    .trp-filter-grid {
        display: grid !important;
        grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
        gap: 10px !important;
        width: 100% !important;
        min-width: 0 !important;
    }
    .trp-filter-grid .erp-search-input,
    .trp-filter-grid .erp-dropdown-trigger,
    .trp-filter-grid .erp-date-input,
    .trp-filter-grid input[type="date"] {
        height: 38px !important;
        min-height: 38px !important;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
        font-size: 12px !important;
        width: 100% !important;
        min-width: 0 !important;
    }
    .trp-filter-grid .erp-dropdown-trigger {
        padding-left: 12px !important;
        padding-right: 10px !important;
    }
    .trp-filter-grid input[type="date"] {
        padding-left: 12px !important;
        padding-right: 10px !important;
    }
    .trp-reset-btn {
        height: 38px !important;
        min-height: 38px !important;
        width: 100% !important;
        padding: 0 16px !important;
        font-size: 11.5px !important;
        white-space: nowrap !important;
    }
}
</style>

<div class="max-w-[1800px] mx-auto" 
     x-data="treasuryReportApp()" 
     x-init="$watch('filters', () => { currentPage = 1; }, { deep: true })">

    <!-- ── 1. EXECUTIVE PRINT HEADER (EXACT EXCHANGE REPORT STANDARD) ── -->
    <div class="print-exec-header hidden print:block mb-5 border-b-2 border-[#a38c29] pb-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-black px-2.5 py-0.5 bg-[#a38c29] text-white rounded uppercase tracking-widest">TABASCO ERP</span>
                    <span class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">Corporate Treasury & Risk Management</span>
                </div>
                <h1 class="text-xl font-black text-slate-900 uppercase tracking-tight mt-1">TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD.</h1>
                <h2 class="text-xs font-bold text-[#a38c29] uppercase tracking-wider mt-0.5">COMPANY BANK ACCOUNTS CASH FLOW & TREASURY REPORT</h2>
            </div>
            <div class="text-right text-[9.5px] text-slate-600 space-y-1">
                <div><span class="font-bold text-slate-400 uppercase">Run Date:</span> <span class="font-mono font-bold text-slate-800">{{ now()->format('d M Y, H:i') }}</span></div>
                <div><span class="font-bold text-slate-400 uppercase">Account Scope:</span> <span class="font-bold text-[#a38c29]" x-text="filters.bank_account_id === 'all' ? 'All Company Accounts' : activeBankName"></span></div>
                <div><span class="font-bold text-slate-400 uppercase">Period Filter:</span> <span class="font-mono font-bold text-slate-800" x-text="(filters.date_from || 'Beginning') + ' → ' + (filters.date_to || 'Today')"></span></div>
                <div><span class="font-bold text-slate-400 uppercase">Total Records:</span> <span class="font-mono font-bold text-[#a38c29]" x-text="filteredTransactions.length + ' Entries'"></span></div>
            </div>
        </div>
    </div>

    <!-- ── 2. EXECUTIVE FINANCIAL SUMMARY BANNER (EXACT EXCHANGE REPORT GOLDEN BANNER) ── -->
    <div class="reports-banner-container print-exec-banner hidden print:flex items-center justify-between gap-4 p-4 rounded-xl border border-[#e6d594] bg-[#fffdf5] mb-4">
        <div class="flex items-center gap-3">
            <div class="p-3 bg-[#a38c29]/15 rounded-xl border border-[#a38c29]/30 text-[#8a7522] shadow-2xs shrink-0">
                <svg class="w-5 h-5 text-[#8a7522]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">Treasury Cash Flow Report</h3>
                    <span class="text-[9px] font-bold text-[#8a7522] uppercase tracking-widest bg-[#a38c29]/15 px-2.5 py-0.5 rounded border border-[#a38c29]/30">Audit Trail</span>
                </div>
                <p class="text-[9.5px] text-slate-600 mt-1 font-medium">Consolidated real-time audit ledger of all cash inflows, contractor disbursements, site expenses & contra withdrawals.</p>
            </div>
        </div>

        {{-- Right Side: Clean Stat Tiles matching Exchange Report --}}
        <div class="flex items-center gap-2.5 shrink-0">
            <div class="px-3.5 py-2 bg-emerald-50 border border-emerald-200 rounded-xl text-left">
                <span class="block text-[8px] font-black uppercase tracking-widest text-emerald-700">Total Cash Inflow</span>
                <span class="text-xs font-black text-emerald-900 font-mono" x-text="'₹' + formatMoney(totalInflow)"></span>
            </div>
            <div class="px-3.5 py-2 bg-rose-50 border border-rose-200 rounded-xl text-left">
                <span class="block text-[8px] font-black uppercase tracking-widest text-rose-700">Total Cash Outflow</span>
                <span class="text-xs font-black text-rose-900 font-mono" x-text="'₹' + formatMoney(totalOutflow)"></span>
            </div>
            <div class="px-3.5 py-2 bg-[#a38c29]/10 border border-[#a38c29]/25 rounded-xl text-left">
                <span class="block text-[8px] font-black uppercase tracking-widest text-[#8a7522]">Net Cash Delta</span>
                <span class="text-xs font-black font-mono"
                      :class="netCashFlow >= 0 ? 'text-[#5c4a10]' : 'text-rose-700'"
                      x-text="'₹' + formatMoney(netCashFlow)"></span>
            </div>
            <div class="px-3.5 py-2 bg-slate-100 border border-slate-200 rounded-xl text-left">
                <span class="block text-[8px] font-black uppercase tracking-widest text-slate-600">Company Bank Balance</span>
                <span class="text-xs font-black text-slate-800 font-mono" x-text="'₹' + formatMoney(activeBankBalance)"></span>
            </div>
        </div>
    </div>

    <!-- ── 3. WEB-ONLY WORKSPACE (Top Banner, KPI Cards, Category Breakdown, Filter Toolbar) ── -->
    <div class="web-only-workspace space-y-6">
        {{-- ── 1. Top Executive Page Header Card (Web View Only) ── --}}
        <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200/90 relative overflow-hidden print-header-card print:hidden">
        {{-- Subtle Luxury Gold Ambient Corner Glow --}}
        <div class="absolute -right-20 -top-20 w-72 h-72 bg-gradient-to-br from-[#a38c29]/12 via-[#a38c29]/5 to-transparent rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col xl:flex-row xl:items-center justify-between gap-6">
            
            {{-- Left: Breadcrumb, Emblem, Title & Subtitle --}}
            <div class="flex items-start sm:items-center gap-4">
                {{-- Bank & Treasury Architectural Emblem --}}
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#a38c29]/20 via-[#a38c29]/10 to-[#8a7522]/5 text-[#8a7522] flex items-center justify-center shrink-0 border border-[#a38c29]/30 shadow-xs">
                    <svg class="w-6 h-6 text-[#a38c29]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 21h18M3 10h18M5 10v8m4-8v8m6-8v8m4-8v8M12 3l9 4.5H3L12 3z"/>
                    </svg>
                </div>

                <div>
                    {{-- Clean Professional Breadcrumb --}}
                    <div class="flex items-center gap-2 text-[11px] font-semibold text-slate-400 mb-1.5 flex-wrap">
                        <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                <polyline points="9 22 9 12 15 12 15 22"/>
                            </svg>
                            <span>Finance & Analytics</span>
                        </a>
                        <span class="text-slate-300">/</span>
                        <a href="{{ route('treasury.dashboard') }}" class="hover:text-slate-700 transition">Bank & Treasury Management</a>
                        <span class="text-slate-300">/</span>
                        <span class="text-[#a38c29] font-bold">Treasury Report</span>
                    </div>

                    {{-- Title + Audit Badge --}}
                    <div class="flex items-center gap-3 flex-wrap">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight">Company Bank Accounts Cash Flow Report</h1>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200/90 shadow-2xs">Audit Trail</span>
                    </div>
                </div>
            </div>

            {{-- Right: Metric Snapshot + Action Suite (Print, Excel) --}}
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                
                {{-- Executive Total Bank Balance Tile --}}
                <div class="bg-gradient-to-br from-[#fcfbf8] via-white to-[#F6F3E9]/80 border border-[#a38c29]/30 rounded-2xl p-3 px-4 shadow-2xs flex items-center gap-3.5 hover:border-[#a38c29]/50 transition">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#a38c29]/20 to-[#8a7522]/10 text-[#8a7522] border border-[#a38c29]/30 flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-5 h-5 text-[#8a7522]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest block">Total Bank Balance</span>
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-[#a38c29]/15 text-[#8a7522] border border-[#a38c29]/30"
                                  x-text="filters.bank_account_id === 'all' ? (bankAccounts.length + ' Active') : '1 Selected'">
                            </span>
                        </div>
                        <div class="text-base font-black text-[#73611c] font-mono tracking-tight whitespace-nowrap mt-0.5 inline-block cursor-help"
                             :data-amt-words="activeBankBalance"
                             x-text="'₹' + formatMoney(activeBankBalance)">
                        </div>
                    </div>
                </div>

                {{-- Action Suite Buttons (Exact Exchange Report Style: Emerald Green & Rose Red) --}}
                <div class="flex items-center gap-2.5 flex-wrap print:hidden">
                    {{-- Export Excel Button (Exact Exchange Report Emerald-600 Style) --}}
                    <button type="button" @click="exportToExcel()" :disabled="isExportingExcel"
                            class="h-[42px] px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl transition-all shadow-sm hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer active:scale-[0.98] disabled:opacity-75 disabled:cursor-not-allowed"
                            title="Export Corporate Excel Workbook (.xlsx)">
                        <template x-if="!isExportingExcel">
                            <span class="inline-flex items-center gap-2">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>EXPORT EXCEL</span>
                            </span>
                        </template>
                        <template x-if="isExportingExcel">
                            <span class="inline-flex items-center gap-2">
                                <svg class="w-4 h-4 text-white animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span>GENERATING...</span>
                            </span>
                        </template>
                    </button>

                    {{-- Export PDF Button (mPDF) --}}
                    <button type="button" @click="exportPDF()" 
                            class="h-[42px] px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black rounded-xl transition-all shadow-sm hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer active:scale-[0.98]"
                            title="Export Statement as PDF">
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

        </div>
        </div>

        {{-- ── 2. 4 KPI Summary Cards (Live Updates via Alpine - Web View Only) ── --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 print:hidden">
            
            {{-- Card 1: Total Cash Inflow --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-emerald-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default h-full print-kpi-card">
                <div class="flex items-center justify-between gap-2 mb-3 relative z-10">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100/60 transition-all duration-300 group-hover:bg-emerald-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Total Cash Inflow</span>
                    </div>
                    <span class="text-[9px] text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200 uppercase tracking-wider shadow-sm shrink-0"
                          x-text="inflowCount + ' Credits'">
                    </span>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-emerald-600 font-mono tracking-tight inline-block group-hover:text-emerald-700 transition-colors duration-300 whitespace-nowrap cursor-help"
                          :data-amt-words="totalInflow"
                          x-text="'₹' + formatMoney(totalInflow)">
                    </span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium truncate">Customer collections & bank credits</p>
                </div>
            </div>

            {{-- Card 2: Total Cash Outflow --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-rose-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-rose-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default h-full print-kpi-card">
                <div class="flex items-center justify-between gap-2 mb-3 relative z-10">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 border border-rose-100/60 transition-all duration-300 group-hover:bg-rose-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Total Cash Outflow</span>
                    </div>
                    <span class="text-[9px] text-rose-700 font-bold bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200 uppercase tracking-wider shadow-sm shrink-0"
                          x-text="outflowCount + ' Debits'">
                    </span>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-rose-600 font-mono tracking-tight inline-block group-hover:text-rose-700 transition-colors duration-300 whitespace-nowrap cursor-help"
                          :data-amt-words="totalOutflow"
                          x-text="'₹' + formatMoney(totalOutflow)">
                    </span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium truncate">Contractor, site expense & contra payouts</p>
                </div>
            </div>

            {{-- Card 3: Net Cash Flow --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#a38c29]/50 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default h-full print-kpi-card">
                <div class="flex items-center justify-between gap-2 mb-3 relative z-10">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] border border-[#a38c29]/20 transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Net Cash Flow</span>
                    </div>
                    <span class="text-[9px] font-bold px-2 py-0.5 rounded-md border uppercase tracking-wider shadow-sm shrink-0"
                          :class="netCashFlow >= 0 ? 'text-[#8a7522] bg-[#a38c29]/10 border-[#a38c29]/30' : 'text-rose-700 bg-rose-50 border-rose-200'"
                          x-text="netCashFlow >= 0 ? 'Cash Surplus' : 'Cash Deficit'">
                    </span>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black font-mono tracking-tight inline-block transition-colors duration-300 whitespace-nowrap cursor-help"
                          :class="netCashFlow >= 0 ? 'text-slate-900 group-hover:text-[#a38c29]' : 'text-rose-600 group-hover:text-rose-700'"
                          :data-amt-words="netCashFlow"
                          x-text="'₹' + formatMoney(netCashFlow)">
                    </span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium truncate">Net inflow delta for selected period</p>
                </div>
            </div>

            {{-- Card 4: Closing Bank Balance --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-indigo-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-indigo-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default h-full print-kpi-card">
                <div class="flex items-center justify-between gap-2 mb-3 relative z-10">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-600 border border-indigo-100/60 transition-all duration-300 group-hover:bg-indigo-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Company Bank Balance</span>
                    </div>
                    <span class="text-[9px] text-indigo-700 font-bold bg-indigo-50 px-2 py-0.5 rounded-md border border-indigo-200 uppercase tracking-wider shadow-sm shrink-0"
                          x-text="filters.bank_account_id !== 'all' ? '1 Account' : bankAccounts.length + ' Accounts'">
                    </span>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-indigo-700 font-mono tracking-tight inline-block group-hover:text-indigo-800 transition-colors duration-300 whitespace-nowrap cursor-help"
                          :data-amt-words="activeBankBalance"
                          x-text="'₹' + formatMoney(activeBankBalance)">
                    </span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium truncate"
                       x-text="filters.bank_account_id !== 'all' ? (activeBankName + ' Account') : ('Combined across all ' + bankAccounts.length + ' company accounts')">
                    </p>
                </div>
            </div>

        </div>

        {{-- ── 3. Category Breakdown Section (Live Updates via Alpine) ── --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start print:hidden" x-show="inflowCategories.length > 0 || outflowCategories.length > 0">
            {{-- Inflow Breakdown --}}
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm h-full flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3 border-b border-slate-100 pb-2.5">
                        <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Inflow Sources Breakdown</h3>
                        <span class="text-xs font-mono font-black text-emerald-700 cursor-help" :data-amt-words="totalInflow" x-text="'₹' + formatMoney(totalInflow)"></span>
                    </div>
                    <div class="space-y-2">
                        <template x-for="[catName, catAmt] in inflowCategories" :key="catName">
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 hover:bg-[#F6F3E9] border border-slate-200/70 transition">
                                <span class="text-xs font-bold text-slate-700" x-text="catName"></span>
                                <span class="font-black text-[#8a7522] font-mono text-xs cursor-help" :data-amt-words="catAmt" x-text="'₹' + formatMoney(catAmt)"></span>
                            </div>
                        </template>
                        <template x-if="inflowCategories.length === 0">
                            <div class="p-4 text-center text-xs text-slate-400 italic">No inflows recorded in selected criteria.</div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Outflow Breakdown --}}
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm h-full flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3 border-b border-slate-100 pb-2.5">
                        <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Outflow Uses Breakdown</h3>
                        <span class="text-xs font-mono font-black text-rose-700 cursor-help" :data-amt-words="totalOutflow" x-text="'₹' + formatMoney(totalOutflow)"></span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <template x-for="[catName, catAmt] in outflowCategories" :key="catName">
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 hover:bg-[#F6F3E9] border border-slate-200/70 transition">
                                <span class="text-xs font-bold text-slate-700 truncate pr-2" :title="catName" x-text="catName"></span>
                                <span class="font-black text-rose-700 font-mono text-xs whitespace-nowrap cursor-help" :data-amt-words="catAmt" x-text="'₹' + formatMoney(catAmt)"></span>
                            </div>
                        </template>
                        <template x-if="outflowCategories.length === 0">
                            <div class="p-4 text-center text-xs text-slate-400 italic col-span-2">No outflows recorded in selected criteria.</div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── 4. Standard ERP Filter Bar Directly Above Table ── --}}
        <div class="erp-filter-card print:hidden">
            <div class="erp-filter-container trp-filter-bar">
                <div class="trp-filter-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 items-center gap-2.5 w-full min-w-0">
                    
                    {{-- 1. Live Instant Search Input --}}
                    <div class="relative group min-w-0">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none">
                            <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="text" x-model.debounce.250ms="filters.search" placeholder="Search ref, vendor, contractor, voucher..." autocomplete="off"
                               class="w-full erp-search-input pl-8 pr-7 text-xs">
                        <div class="absolute inset-y-0 right-0 pr-2 flex items-center" x-show="filters.search && filters.search.length > 0" style="display: none;">
                            <button type="button" @click="filters.search = ''" class="p-1 rounded-md bg-slate-200/70 hover:bg-rose-500 hover:text-white text-slate-600 transition cursor-pointer" title="Clear Search">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- 2. Project Filter (Custom Searchable Gold Popover) --}}
                    <div class="relative w-full min-w-0" @click.outside="projectDropdownOpen = false">
                        <button type="button"
                                @click="projectDropdownOpen = !projectDropdownOpen; if (projectDropdownOpen) { contractorDropdownOpen = false; vendorDropdownOpen = false; fyFilterOpen = false; $nextTick(() => $refs.projectSearchInput?.focus()); }"
                                class="erp-dropdown-trigger"
                                :class="projectDropdownOpen ? 'active' : ''">
                            <div class="flex items-center gap-1.5 overflow-hidden min-w-0 flex-1">
                                <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-3"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="filters.project_id ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getSelectedProjectName()">— All Projects —</span>
                            </div>

                            <div class="flex items-center gap-1 shrink-0 ml-1">
                                <template x-if="filters.project_id">
                                    <span @click.stop="selectProject('');" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear project selection">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="projectDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        <div x-show="projectDropdownOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover"
                             style="display: none;">

                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    <input type="text" x-model="projectSearch" x-ref="projectSearchInput" placeholder="Search project..."
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                           @keydown.escape="projectDropdownOpen = false">
                                    <template x-if="projectSearch">
                                        <button type="button" @click="projectSearch = ''; $refs.projectSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>

                            <button type="button" @click="selectProject('');"
                                    class="w-full px-3.5 py-2 text-left text-xs font-bold text-slate-500 hover:bg-amber-50/50 hover:text-[#8a7522] border-b border-slate-100 flex items-center justify-between transition cursor-pointer"
                                    :class="!filters.project_id ? 'bg-[#a38c29]/10 text-[#8a7522] font-black' : ''">
                                <span>— All Projects —</span>
                                <span class="text-[10px] text-slate-400 font-normal" x-text="'(' + (projectsList ? projectsList.length : 0) + ')'"></span>
                            </button>

                            <div class="overflow-y-auto flex-1 p-1 space-y-0.5 max-h-52">
                                <template x-for="proj in getFilteredProjectsList(projectSearch)" :key="proj.id">
                                    <button type="button" @click="selectProject(proj.id);"
                                            class="w-full px-2.5 py-1.5 text-left text-xs rounded-xl transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer font-medium"
                                            :class="String(filters.project_id) === String(proj.id) ? 'bg-[#a38c29]/15 text-[#8a7522] font-black' : 'hover:bg-slate-50 text-slate-700'">
                                        <span class="truncate text-xs" :class="String(filters.project_id) === String(proj.id) ? 'text-[#8a7522] font-bold' : 'text-slate-800'" x-text="proj.name"></span>
                                        <span x-show="proj.is_active" class="text-[9px] px-1.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold shrink-0">Active</span>
                                    </button>
                                </template>

                                <div x-show="getFilteredProjectsList(projectSearch).length === 0" class="py-4 text-center text-slate-400 text-xs">
                                    No projects found
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Bank Account Filter (Custom Popover) --}}
                    <div class="relative w-full min-w-0" 
                         x-data="{ 
                            open: false, 
                            search: '',
                            getSelectedName() {
                                if (!filters.bank_account_id || filters.bank_account_id === 'all') return '— All Bank Accounts —';
                                const b = bankAccounts.find(x => String(x.id) === String(filters.bank_account_id));
                                return b ? (b.bank_name + (b.account_number ? ' (' + b.account_number.slice(-4) + ')' : '')) : '— All Bank Accounts —';
                            },
                            getFilteredBanks() {
                                if (!this.search) return bankAccounts;
                                const s = this.search.toLowerCase();
                                return bankAccounts.filter(b => 
                                    (b.bank_name && b.bank_name.toLowerCase().includes(s)) ||
                                    (b.account_number && b.account_number.toLowerCase().includes(s))
                                );
                            },
                            select(id) {
                                filters.bank_account_id = id;
                                this.open = false;
                                this.search = '';
                            },
                            clear() {
                                filters.bank_account_id = 'all';
                                this.open = false;
                                this.search = '';
                            }
                         }" 
                         @click.outside="open = false">
                        <button type="button"
                                @click="open = !open; if(open) { fyFilterOpen = false; $nextTick(() => $refs.bankSearchInput?.focus()); }"
                                class="erp-dropdown-trigger"
                                :class="open ? 'active' : ''">
                            <div class="flex items-center gap-1.5 overflow-hidden min-w-0 flex-1">
                                <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="filters.bank_account_id && filters.bank_account_id !== 'all' ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getSelectedName()">— All Bank Accounts —</span>
                            </div>

                            <div class="flex items-center gap-1 shrink-0 ml-1">
                                <template x-if="filters.bank_account_id && filters.bank_account_id !== 'all'">
                                    <span @click.stop="clear()" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear selection">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        <div x-show="open" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover" 
                             style="display: none;">
                            
                            {{-- Search Input inside Popover --}}
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10" x-show="bankAccounts.length > 4">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    <input type="text" x-model="search" x-ref="bankSearchInput" placeholder="Search bank..." 
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                           @keydown.escape="open = false">
                                    <template x-if="search">
                                        <button type="button" @click="search = ''; $refs.bankSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>

                            {{-- All Banks Option --}}
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                <div @click="clear()" 
                                     class="erp-dropdown-option"
                                     :class="!filters.bank_account_id || filters.bank_account_id === 'all' ? 'selected-all' : ''">
                                    <span>— All Bank Accounts —</span>
                                </div>
                                <template x-for="b in getFilteredBanks()" :key="b.id">
                                    <div @click="select(String(b.id))" 
                                         class="erp-dropdown-option"
                                         :class="String(filters.bank_account_id) === String(b.id) ? 'selected' : ''">
                                        <div class="flex items-center justify-between w-full">
                                            <span class="truncate font-bold" x-text="b.bank_name + (b.account_number ? ' (' + b.account_number.slice(-4) + ')' : '')"></span>
                                            <span class="text-[10px] text-slate-400 font-mono" x-text="'₹' + formatMoney(b.current_balance)"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- 4. Contractor Filter (Custom Searchable Gold Popover) --}}
                    <div class="relative w-full min-w-0" @click.outside="contractorDropdownOpen = false">
                        <button type="button"
                                @click="contractorDropdownOpen = !contractorDropdownOpen; if (contractorDropdownOpen) { projectDropdownOpen = false; vendorDropdownOpen = false; fyFilterOpen = false; $nextTick(() => $refs.contractorSearchInput?.focus()); }"
                                class="erp-dropdown-trigger"
                                :class="contractorDropdownOpen ? 'active' : ''">
                            <div class="flex items-center gap-1.5 overflow-hidden min-w-0 flex-1">
                                <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="filters.contractor_id ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getSelectedContractorName()">— All Contractors —</span>
                            </div>

                            <div class="flex items-center gap-1 shrink-0 ml-1">
                                <template x-if="filters.contractor_id">
                                    <span @click.stop="selectContractor('');" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear contractor selection">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="contractorDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        <div x-show="contractorDropdownOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover"
                             style="display: none;">

                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    <input type="text" x-model="contractorSearch" x-ref="contractorSearchInput" placeholder="Search contractor..."
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                           @keydown.escape="contractorDropdownOpen = false">
                                    <template x-if="contractorSearch">
                                        <button type="button" @click="contractorSearch = ''; $refs.contractorSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>

                            <button type="button" @click="selectContractor('');"
                                    class="w-full px-3.5 py-2 text-left text-xs font-bold text-slate-500 hover:bg-amber-50/50 hover:text-[#8a7522] border-b border-slate-100 flex items-center justify-between transition cursor-pointer"
                                    :class="!filters.contractor_id ? 'bg-[#a38c29]/10 text-[#8a7522] font-black' : ''">
                                <span>— All Contractors —</span>
                                <span class="text-[10px] text-slate-400 font-normal" x-text="'(' + (contractorsList ? contractorsList.length : 0) + ')'"></span>
                            </button>

                            <div class="overflow-y-auto flex-1 p-1 space-y-0.5 max-h-52">
                                <template x-for="c in getFilteredContractorsList(contractorSearch)" :key="c.id">
                                    <button type="button" @click="selectContractor(c.id);"
                                            class="w-full px-2.5 py-1.5 text-left text-xs rounded-xl transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer font-medium"
                                            :class="String(filters.contractor_id) === String(c.id) ? 'bg-[#a38c29]/15 text-[#8a7522] font-black' : 'hover:bg-slate-50 text-slate-700'">
                                        <span class="truncate text-xs" :class="String(filters.contractor_id) === String(c.id) ? 'text-[#8a7522] font-bold' : 'text-slate-800'" x-text="c.name"></span>
                                    </button>
                                </template>

                                <div x-show="getFilteredContractorsList(contractorSearch).length === 0" class="py-4 text-center text-slate-400 text-xs">
                                    No contractors found
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 5. Vendor Filter (Custom Searchable Gold Popover) --}}
                    <div class="relative w-full min-w-0" @click.outside="vendorDropdownOpen = false">
                        <button type="button"
                                @click="vendorDropdownOpen = !vendorDropdownOpen; if (vendorDropdownOpen) { projectDropdownOpen = false; contractorDropdownOpen = false; fyFilterOpen = false; $nextTick(() => $refs.vendorSearchInput?.focus()); }"
                                class="erp-dropdown-trigger"
                                :class="vendorDropdownOpen ? 'active' : ''">
                            <div class="flex items-center gap-1.5 overflow-hidden min-w-0 flex-1">
                                <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="filters.vendor_id ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getSelectedVendorName()">— All Vendors —</span>
                            </div>

                            <div class="flex items-center gap-1 shrink-0 ml-1">
                                <template x-if="filters.vendor_id">
                                    <span @click.stop="selectVendor('');" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear vendor selection">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="vendorDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        <div x-show="vendorDropdownOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover"
                             style="display: none;">

                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    <input type="text" x-model="vendorSearch" x-ref="vendorSearchInput" placeholder="Search vendor..."
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                           @keydown.escape="vendorDropdownOpen = false">
                                    <template x-if="vendorSearch">
                                        <button type="button" @click="vendorSearch = ''; $refs.vendorSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>

                            <button type="button" @click="selectVendor('');"
                                    class="w-full px-3.5 py-2 text-left text-xs font-bold text-slate-500 hover:bg-amber-50/50 hover:text-[#8a7522] border-b border-slate-100 flex items-center justify-between transition cursor-pointer"
                                    :class="!filters.vendor_id ? 'bg-[#a38c29]/10 text-[#8a7522] font-black' : ''">
                                <span>— All Vendors —</span>
                                <span class="text-[10px] text-slate-400 font-normal" x-text="'(' + (vendorsList ? vendorsList.length : 0) + ')'"></span>
                            </button>

                            <div class="overflow-y-auto flex-1 p-1 space-y-0.5 max-h-52">
                                <template x-for="v in getFilteredVendorsList(vendorSearch)" :key="v.id">
                                    <button type="button" @click="selectVendor(v.id);"
                                            class="w-full px-2.5 py-1.5 text-left text-xs rounded-xl transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer font-medium"
                                            :class="String(filters.vendor_id) === String(v.id) ? 'bg-[#a38c29]/15 text-[#8a7522] font-black' : 'hover:bg-slate-50 text-slate-700'">
                                        <span class="truncate text-xs" :class="String(filters.vendor_id) === String(v.id) ? 'text-[#8a7522] font-bold' : 'text-slate-800'" x-text="v.name"></span>
                                    </button>
                                </template>

                                <div x-show="getFilteredVendorsList(vendorSearch).length === 0" class="py-4 text-center text-slate-400 text-xs">
                                    No vendors found
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 6. Flow Direction Filter (Custom Popover) --}}
                    <div class="relative w-full min-w-0" 
                         x-data="{ 
                            open: false, 
                            getFlowLabel() {
                                if (filters.flow_type === 'inflow') return 'Inflows Only (Credits)';
                                if (filters.flow_type === 'outflow') return 'Outflows Only (Debits)';
                                return '— All Cash Flows —';
                            },
                            select(val) {
                                filters.flow_type = val;
                                this.open = false;
                            }
                         }" 
                         @click.outside="open = false">
                        <button type="button" @click="open = !open; if(open) { fyFilterOpen = false; }"
                                class="erp-dropdown-trigger"
                                :class="open ? 'active' : ''">
                            <div class="flex items-center gap-1.5 overflow-hidden min-w-0 flex-1">
                                <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="filters.flow_type && filters.flow_type !== 'all' ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getFlowLabel()">— All Cash Flows —</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="open" x-cloak class="erp-dropdown-popover">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                <div @click="select('all')" class="erp-dropdown-option" :class="!filters.flow_type || filters.flow_type === 'all' ? 'selected-all' : ''">
                                    <span>— All Cash Flows —</span>
                                </div>
                                <div @click="select('inflow')" class="erp-dropdown-option" :class="filters.flow_type === 'inflow' ? 'selected' : ''">
                                    <span class="text-emerald-700 font-bold">▲ Inflows Only (Credits)</span>
                                </div>
                                <div @click="select('outflow')" class="erp-dropdown-option" :class="filters.flow_type === 'outflow' ? 'selected' : ''">
                                    <span class="text-rose-700 font-bold">▼ Outflows Only (Debits)</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 4. Financial Year (FY) Filter Dropdown (Custom Gold Popover) --}}
                    <div class="relative w-full min-w-0" @click.outside="fyFilterOpen = false">
                        <button type="button"
                                @click="fyFilterOpen = !fyFilterOpen"
                                class="erp-dropdown-trigger"
                                :class="fyFilterOpen ? 'active' : ''">
                            <div class="flex items-center gap-1.5 overflow-hidden min-w-0 flex-1">
                                <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="(filters.financial_year && filters.financial_year !== 'All') ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getSelectedFyName()">All FY</span>
                            </div>

                            <div class="flex items-center gap-1 shrink-0 ml-1">
                                <template x-if="filters.financial_year && filters.financial_year !== 'All'">
                                    <span @click.stop="selectFinancialYear('All')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Financial Year">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0" :class="fyFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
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
                             class="erp-dropdown-popover min-w-[200px]"
                             style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-60">
                                <div @click="selectFinancialYear('All')"
                                     class="erp-dropdown-option"
                                     :class="(!filters.financial_year || filters.financial_year === 'All') ? 'selected-all' : ''">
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
                                <div @click="selectFinancialYear('Custom')"
                                     class="erp-dropdown-option"
                                     :class="filters.financial_year === 'Custom' ? 'selected' : ''">
                                    <span>Custom Date Range</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 5. From Date --}}
                    <div class="relative min-w-0">
                        <input type="date" id="treasuryFromDateInput" x-model="filters.date_from" @change="onCustomDateChange()" title="From Date"
                               class="w-full erp-input erp-date-input">
                    </div>

                    {{-- 6. To Date --}}
                    <div class="relative min-w-0">
                        <input type="date" id="treasuryToDateInput" x-model="filters.date_to" @change="onCustomDateChange()" title="To Date"
                               class="w-full erp-input erp-date-input">
                    </div>

                    {{-- 7. Signature Gold RESET FILTERS Button --}}
                    <div class="min-w-0 flex items-center">
                        <button type="button" @click="resetFilters()"
                                class="trp-reset-btn theme-btn w-full h-[38px] px-4 py-2 text-xs font-extrabold flex items-center justify-center gap-1.5 rounded-xl transition-all shadow-sm uppercase tracking-wider group active:scale-95 cursor-pointer">
                            <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>RESET FILTERS</span>
                        </button>
                    </div>

                </div>

            </div>
        </div>

    </div>

    {{-- ── 4. Comprehensive Transactions Ledger Table Card ── --}}
    <div class="treasury-table-card bg-white rounded-2xl border border-slate-200/80 shadow-sm mt-6 print:mt-0">

        {{-- Table Header Bar (Integrated with Dynamic Showing Info) --}}
        <div class="treasury-table-header-box px-6 py-4 bg-slate-50/60 border-b border-slate-200/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-t-2xl">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-[#a38c29]/10 text-[#a38c29] border border-[#a38c29]/20 flex items-center justify-center shrink-0 print:hidden">
                    <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-xs font-black text-slate-900 uppercase tracking-widest print:text-[8.5pt]">Cash Inflows & Outflows Detailed Ledger</h2>
                    <p class="text-[11px] text-slate-400 font-medium mt-0.5 flex items-center gap-1.5 flex-wrap print:text-[6.2pt] print:text-slate-600">
                        <span>Showing <strong class="text-slate-800 font-bold" x-text="filteredTransactions.length"></strong> transactions</span>
                        <template x-if="filters.bank_account_id !== 'all'">
                            <span>for <strong class="text-[#8a7522] font-bold" x-text="activeBankName"></strong></span>
                        </template>
                        <template x-if="filters.bank_account_id === 'all'">
                            <span>across <strong class="text-slate-700 font-bold">all company accounts</strong></span>
                        </template>
                        <template x-if="filters.project_id">
                            <span>· Project: <strong class="text-[#8a7522] font-bold" x-text="getSelectedProjectName()"></strong></span>
                        </template>
                        <template x-if="filters.contractor_id">
                            <span>· Contractor: <strong class="text-[#8a7522] font-bold" x-text="getSelectedContractorName()"></strong></span>
                        </template>
                        <template x-if="filters.vendor_id">
                            <span>· Vendor: <strong class="text-[#8a7522] font-bold" x-text="getSelectedVendorName()"></strong></span>
                        </template>
                        <template x-if="filters.date_from || filters.date_to">
                            <span>
                                
                                <span>(from <span class="font-semibold text-slate-700" x-text="filters.date_from || 'Beginning'"></span> to <span class="font-semibold text-slate-700" x-text="filters.date_to || 'Today'"></span>)</span>
                            </span>
                        </template>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0 self-end sm:self-auto print:hidden">
                <span class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Filtered Count:</span>
                <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-50 border border-slate-200 text-slate-800 shadow-2xs"
                      x-text="filteredTransactions.length + ' Entries'">
                </span>
            </div>
        </div>

        <div class="w-full overflow-hidden treasury-table-wrapper">
            <table class="w-full text-left border-collapse text-xs table-auto" id="treasuryReportTable">
                <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider sticky top-0 z-10">
                    <tr class="erp-table-header border-b border-slate-700 text-left">
                        <th class="py-3 px-2 erp-table-header border-r border-slate-600 w-10 text-center whitespace-nowrap">#</th>
                        <th class="py-3 px-3 erp-table-header border-r border-slate-600 whitespace-nowrap text-left">Date &amp; Voucher</th>
                        <th class="py-3 px-3 erp-table-header border-r border-slate-600 whitespace-nowrap text-left">Bank Account</th>
                        <th class="py-3 px-3 erp-table-header border-r border-slate-600 text-left">Transaction Particulars</th>
                        <th class="py-3 px-3 erp-table-header border-r border-slate-600 text-right whitespace-nowrap">Inflow (₹)</th>
                        <th class="py-3 px-3 erp-table-header border-r border-slate-600 text-right whitespace-nowrap">Outflow (₹)</th>
                        <th class="py-3 px-3 erp-table-header text-right whitespace-nowrap">Running Bal (₹)</th>
                        <th class="py-3 px-2.5 erp-table-header text-center whitespace-nowrap print:hidden w-14">Action</th>
                    </tr>
                </thead>
                <tbody id="treasuryReportTbody" class="divide-y divide-slate-100 text-slate-700 font-medium">
                    <template x-for="(t, idx) in paginatedTransactions" :key="t.id">
                        <tr class="transition-colors border-b border-slate-200/60 hover:bg-slate-50">
                            {{-- Index --}}
                            <td class="py-2.5 px-2 text-center text-slate-400 font-mono text-[11px] border-r border-slate-200/40"
                                x-text="((currentPage - 1) * getEffectivePerPage()) + idx + 1">
                            </td>

                            {{-- Date & Voucher --}}
                            <td class="py-2.5 px-3 whitespace-nowrap border-r border-slate-200/40">
                                <div class="font-bold text-slate-800 text-xs" x-text="t.date_formatted"></div>
                                <div class="font-mono text-[10px] text-slate-400 font-semibold" x-text="t.voucher_no"></div>
                                <template x-if="cleanReference(t.reference_no, t.voucher_no)">
                                    <div class="text-[9px] text-slate-400 font-mono" x-text="'Ref: ' + cleanReference(t.reference_no, t.voucher_no)"></div>
                                </template>
                            </td>

                            {{-- Bank Account & Mode --}}
                            <td class="py-2.5 px-3 whitespace-nowrap border-r border-slate-200/40">
                                <div class="font-bold text-slate-800 text-xs truncate max-w-[150px]" :title="t.bank_name" x-text="t.bank_name"></div>
                                <div class="text-[10px] text-slate-400 flex items-center gap-1.5 font-medium mt-0.5">
                                    <span class="font-mono font-semibold text-slate-500" x-show="t.account_number" x-text="t.account_number ? ('A/C ' + t.account_number.slice(-4)) : ''"></span>
                                    <span x-show="t.account_number" class="text-slate-300">/</span>
                                    <span class="truncate max-w-[90px]" :title="t.payment_mode" x-text="t.payment_mode"></span>
                                </div>
                            </td>

                            {{-- Particulars, Category, Direction & Narration --}}
                            <td class="py-2.5 px-3 border-r border-slate-200/40">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-bold text-slate-900 text-xs" x-text="t.counterparty"></span>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-bold bg-slate-100 text-slate-600 border border-slate-200/80" x-text="t.category"></span>
                                    <template x-if="t.flow_type === 'inflow'">
                                        <span class="inline-flex items-center px-1.5 py-0.2 rounded-full text-[8.5px] font-black uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">INFLOW</span>
                                    </template>
                                    <template x-if="t.flow_type !== 'inflow'">
                                        <span class="inline-flex items-center px-1.5 py-0.2 rounded-full text-[8.5px] font-black uppercase bg-rose-50 text-rose-700 border border-rose-200">OUTFLOW</span>
                                    </template>
                                </div>
                                <template x-if="t.narration && t.narration !== t.category && t.narration !== t.counterparty">
                                    <div class="text-[10px] text-slate-400 truncate max-w-xs sm:max-w-sm mt-0.5" :title="t.narration" x-text="t.narration"></div>
                                </template>
                            </td>

                            {{-- Inflow Amount --}}
                            <td class="py-2.5 px-3 text-right whitespace-nowrap font-mono font-bold text-xs border-r border-slate-200/40 amount-cell">
                                <span :class="t.inflow_amount > 0 ? 'text-emerald-700 inline-block cursor-help' : 'text-slate-300'"
                                      :data-amt-words="t.inflow_amount > 0 ? t.inflow_amount : ''"
                                      x-text="t.inflow_amount > 0 ? ('₹' + formatMoney(t.inflow_amount)) : ''"></span>
                            </td>

                            {{-- Outflow Amount --}}
                            <td class="py-2.5 px-3 text-right whitespace-nowrap font-mono font-bold text-xs border-r border-slate-200/40 amount-cell">
                                <span :class="t.outflow_amount > 0 ? 'text-rose-700 inline-block cursor-help' : 'text-slate-300'"
                                      :data-amt-words="t.outflow_amount > 0 ? t.outflow_amount : ''"
                                      x-text="t.outflow_amount > 0 ? ('₹' + formatMoney(t.outflow_amount)) : ''"></span>
                            </td>

                            {{-- Running Balance --}}
                            <td class="py-2.5 px-3 text-right whitespace-nowrap font-mono font-extrabold text-xs amount-cell border-r border-slate-200/40 print:border-none">
                                <span class="inline-block cursor-help"
                                      :class="t.running_balance >= 0 ? 'text-slate-900' : 'text-rose-700'"
                                      :data-amt-words="t.running_balance"
                                      x-text="'₹' + formatMoney(t.running_balance)"></span>
                            </td>

                            {{-- Action (View Modal) --}}
                            <td class="py-2.5 px-2.5 text-center whitespace-nowrap print:hidden" @click.stop>
                                <button type="button" 
                                        @click.stop="openViewModal(t)" 
                                        title="View Transaction Details"
                                        class="p-1.5 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29]/20 text-[#a38c29] hover:text-[#8a7522] border border-[#a38c29]/20 hover:border-[#a38c29]/40 transition inline-flex items-center justify-center shadow-2xs cursor-pointer group active:scale-95"
                                        aria-label="View Transaction Details">
                                    <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    </template>

                    <template x-if="filteredTransactions.length === 0">
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-3">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </div>
                                <h3 class="text-sm font-bold text-slate-700">No bank transactions match your criteria</h3>
                                <p class="text-xs text-slate-400 mt-1">Try selecting a different bank account, clearing date filters, or adjusting search keywords.</p>
                                <button type="button" @click="resetFilters()" class="inline-block mt-3 px-4 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                                    Clear All Filters
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>

                {{-- Table Grand Totals Footer (Live Updates via Alpine) --}}
                <tfoot x-show="filteredTransactions.length > 0">
                    <tr class="bg-slate-100/90 font-black text-slate-900 border-t-2 border-[#a38c29]">
                        <td colspan="4" class="py-3 px-3 text-right uppercase tracking-wider text-[10.5px] text-slate-700 font-bold border-r border-slate-200/40">Grand Totals:</td>
                        <td class="py-3 px-3 text-right font-mono text-xs text-emerald-800 whitespace-nowrap font-black border-r border-slate-200/40 amount-cell">
                            <span class="inline-block cursor-help" :data-amt-words="totalInflow" x-text="'₹' + formatMoney(totalInflow)"></span>
                        </td>
                        <td class="py-3 px-3 text-right font-mono text-xs text-rose-800 whitespace-nowrap font-black border-r border-slate-200/40 amount-cell">
                            <span class="inline-block cursor-help" :data-amt-words="totalOutflow" x-text="'₹' + formatMoney(totalOutflow)"></span>
                        </td>
                        <td class="py-3 px-3 text-right font-mono text-xs text-slate-900 whitespace-nowrap font-black amount-cell border-r border-slate-200/40 print:border-none">
                            <span class="inline-block cursor-help" :data-amt-words="netCashFlow" x-text="'Net: ₹' + formatMoney(netCashFlow)"></span>
                        </td>
                        <td class="py-3 px-2.5 print:hidden"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- ── Table Pagination (Polished ERP DataTable Bar) ── --}}
        <div class="treasury-pagination-bar px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl print:hidden" x-show="filteredTransactions.length > 0">
            {{-- Left: Entries Info --}}
            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#a38c29]"></span>
                    <span>
                        Showing
                        <span class="font-black text-slate-900 font-mono" x-text="filteredTransactions.length > 0 ? ((currentPage - 1) * getEffectivePerPage() + 1) : 0"></span>
                        –
                        <span class="font-black text-slate-900 font-mono" x-text="Math.min(currentPage * getEffectivePerPage(), filteredTransactions.length)"></span>
                        of
                        <span class="font-black text-[#8a7522] font-mono" x-text="filteredTransactions.length"></span>
                        transactions
                    </span>
                </div>
            </div>

            {{-- Right: Rows-Per-Page Selector (Left of Paginator) + Gold Pill Pagination Controls --}}
            <div class="flex flex-wrap items-center gap-3">
                {{-- Custom Gold Rows-Per-Page Dropdown (Right Beside Prev/Page Pills, Opens Upward) --}}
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
                         style="display: none;"
                         class="absolute right-0 bottom-full mb-2 w-36 bg-white rounded-2xl border border-[#a38c29]/30 shadow-xl py-1.5 z-40 overflow-hidden">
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

                    {{-- Page Numbers --}}
                    <template x-for="(p, idx) in getPageNumbers()" :key="'tpg-' + idx + '-' + p">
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

                    <button type="button" @click="if(currentPage < getTotalPages()) currentPage++"
                            :disabled="currentPage >= getTotalPages()"
                            class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                        <span>Next</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- VIEW TREASURY TRANSACTION DETAIL MODAL -->
    <!-- ========================================== -->
    <div x-show="showViewModal" 
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs" 
         style="display: none;"
         @click.self="closeViewModal()"
         @keydown.escape.window="closeViewModal()"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden w-full max-w-2xl flex flex-col my-auto max-h-[92vh]"
             @click.stop
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            {{-- Executive Dark Gradient Header --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-slate-800 to-[#2c281b] px-6 py-4 flex-shrink-0 border-b border-amber-500/20">
                <div class="absolute -top-10 -right-10 w-44 h-44 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-[#a38c29] text-[10px] font-black uppercase tracking-widest bg-[#a38c29]/15 px-2 py-0.5 rounded border border-[#a38c29]/30">
                                TREASURY REPORT
                            </span>
                            <!-- <span class="text-slate-400 text-[10px] font-mono" x-show="viewTxn?.voucher_no" x-text="viewTxn?.voucher_no"></span> -->
                        </div>
                        <h2 class="text-base sm:text-lg font-black text-white uppercase tracking-wider truncate" x-text="viewTxn?.counterparty || 'Transaction Particulars'"></h2>
                        <p class="text-slate-300 text-xs mt-0.5 truncate flex items-center gap-1.5 font-medium">
                            <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span x-text="(viewTxn?.datetime_formatted || viewTxn?.date_formatted) + ' • ' + (viewTxn?.bank_name || 'Treasury Bank')"></span>
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <template x-if="viewTxn?.flow_type === 'inflow'">
                            <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-mono font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 uppercase tracking-wider">
                                INFLOW / CREDIT
                            </span>
                        </template>
                        <template x-if="viewTxn?.flow_type !== 'inflow'">
                            <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-mono font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30 uppercase tracking-wider">
                                OUTFLOW / DEBIT
                            </span>
                        </template>
                        <button type="button" @click="closeViewModal()" 
                                class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-slate-300 hover:text-white flex items-center justify-center transition cursor-pointer"
                                title="Close">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Modal Body (Light theme with gold/amber accents) --}}
            <div class="p-5 sm:p-6 space-y-4 max-h-[75vh] overflow-y-auto bg-slate-50/60 text-xs flex-1 custom-scrollbar">

                {{-- 1. Top 3 KPI Summary Cards --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    
                    {{-- KPI 1: Inflow Amount (Credit) --}}
                    <div class="p-3.5 rounded-xl bg-gradient-to-br from-white via-white to-amber-50/40 border border-[#a38c29]/30 shadow-2xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-[9.5px] font-black uppercase tracking-wider text-slate-500">Cash Inflow</span>
                        </div>
                        <div class="text-base sm:text-lg font-black font-mono tracking-tight inline-block"
                             :class="Number(viewTxn?.inflow_amount || 0) > 0 ? 'text-emerald-600 cursor-help' : 'text-slate-400'"
                             :data-amt-words="Number(viewTxn?.inflow_amount || 0) > 0 ? viewTxn?.inflow_amount : ''"
                             x-text="Number(viewTxn?.inflow_amount || 0) > 0 ? ('₹' + formatMoney(viewTxn?.inflow_amount)) : '—'">
                        </div>
                        <p class="text-[9px] text-slate-400 font-medium">Customer credits &amp; collections</p>
                    </div>

                    {{-- KPI 2: Outflow Amount (Debit) --}}
                    <div class="p-3.5 rounded-xl bg-gradient-to-br from-white via-white to-amber-50/40 border border-[#a38c29]/30 shadow-2xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-[9.5px] font-black uppercase tracking-wider text-slate-500">Cash Outflow</span>
                        </div>
                        <div class="text-base sm:text-lg font-black font-mono tracking-tight inline-block"
                             :class="Number(viewTxn?.outflow_amount || 0) > 0 ? 'text-rose-600 cursor-help' : 'text-slate-400'"
                             :data-amt-words="Number(viewTxn?.outflow_amount || 0) > 0 ? viewTxn?.outflow_amount : ''"
                             x-text="Number(viewTxn?.outflow_amount || 0) > 0 ? ('₹' + formatMoney(viewTxn?.outflow_amount)) : '—'">
                        </div>
                        <p class="text-[9px] text-slate-400 font-medium">Disbursements &amp; withdrawals</p>
                    </div>

                    {{-- KPI 3: Running Balance --}}
                    <div class="p-3.5 rounded-xl bg-gradient-to-br from-white via-white to-amber-50/40 border border-[#a38c29]/30 shadow-2xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-[9.5px] font-black uppercase tracking-wider text-slate-500">Running Balance</span>
                        </div>
                        <div class="text-base sm:text-lg font-black font-mono tracking-tight inline-block cursor-help"
                             :class="(viewTxn?.running_balance || 0) >= 0 ? 'text-slate-900' : 'text-rose-600'"
                             :data-amt-words="viewTxn?.running_balance ?? 0"
                             x-text="'₹' + formatMoney(viewTxn?.running_balance || 0)">
                        </div>
                        <p class="text-[9px] text-slate-400 font-medium">Account balance after transaction</p>
                    </div>

                </div>

                {{-- 2. Detail Information Cards --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    
                    {{-- Bank & Settlement Card --}}
                    <div class="p-4 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-2.5">
                        <p class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider flex items-center gap-1.5 border-b border-slate-100 pb-2">
                            <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <span>Bank Account &amp; Settlement</span>
                        </p>
                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between items-center">
                                <span class="text-slate-400 text-[10px] uppercase font-bold">Bank Name:</span>
                                <span class="font-extrabold text-slate-900" x-text="viewTxn?.bank_name || 'Treasury Bank'"></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-400 text-[10px] uppercase font-bold">Account Number:</span>
                                <span class="font-mono font-bold text-slate-800" x-text="viewTxn?.account_number ? ('A/C ' + viewTxn?.account_number) : 'Primary Account'"></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-400 text-[10px] uppercase font-bold">Payment Mode:</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[9px] font-extrabold tracking-wider uppercase border shadow-2xs bg-slate-50 text-slate-700 border-slate-200"
                                      x-text="viewTxn?.payment_mode || 'Bank Transfer'"></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-400 text-[10px] uppercase font-bold">Reference / UTR:</span>
                                <span class="font-mono font-bold text-slate-800 bg-amber-50/80 px-2 py-0.5 rounded border border-[#a38c29]/30"
                                      x-text="cleanReference(viewTxn?.reference_no, viewTxn?.voucher_no) || '—'"></span>
                            </div>
                        </div>
                    </div>

                    {{-- Transaction Particulars Card --}}
                    <div class="p-4 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-2.5">
                        <p class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider flex items-center gap-1.5 border-b border-slate-100 pb-2">
                            <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 01-2-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Accounting Classification</span>
                        </p>
                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between items-center">
                                <span class="text-slate-400 text-[10px] uppercase font-bold">Counterparty / Payee:</span>
                                <span class="font-extrabold text-slate-900 truncate max-w-[180px]" x-text="viewTxn?.counterparty || '—'"></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-400 text-[10px] uppercase font-bold">Category:</span>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-bold bg-slate-100 text-slate-700 border border-slate-200"
                                      x-text="viewTxn?.category || '—'"></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-400 text-[10px] uppercase font-bold">Flow Direction:</span>
                                <span class="font-bold text-xs"
                                      :class="viewTxn?.flow_type === 'inflow' ? 'text-emerald-700' : 'text-rose-700'"
                                      x-text="viewTxn?.flow_type === 'inflow' ? 'Cash Inflow (Credit)' : 'Cash Outflow (Debit)'"></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-400 text-[10px] uppercase font-bold">Voucher No:</span>
                                <span class="font-mono font-bold text-slate-800" x-text="viewTxn?.voucher_no || '—'"></span>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- 3. Narration / Memo Box --}}
                <div class="p-4 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-2">
                    <span class="text-slate-500 text-[10px] uppercase font-bold tracking-wider flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                        <span>Narration &amp; Transaction Details Memo</span>
                    </span>
                    <p class="text-slate-800 font-semibold leading-relaxed bg-slate-50 p-3 rounded-lg border border-slate-100 text-[11px]" 
                       x-text="viewTxn?.narration || 'No description memo specified for this transaction.'"></p>
                </div>

            </div>

            {{-- Modal Fixed Footer --}}
            <div class="px-6 py-3.5 border-t border-slate-200 flex items-center justify-between bg-slate-100 flex-shrink-0">
                <div class="flex items-center gap-2">
                    <template x-if="viewTxn?.voucher_id">
                        <a :href="'{{ url('vouchers') }}/' + viewTxn.voucher_id + '/payment-voucher-print'" 
                           target="_blank"
                           class="px-4 py-2 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-extrabold rounded-xl uppercase transition inline-flex items-center gap-1.5 shadow-sm active:scale-95 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>PRINT VOUCHER</span>
                        </a>
                    </template>
                </div>
                
                <div class="flex items-center gap-2">
                    <button type="button" @click="closeViewModal()" 
                            class="px-5 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-extrabold rounded-xl uppercase transition cursor-pointer active:scale-95">
                        CLOSE
                    </button>
                </div>
            </div>

        </div>
    </div>

</div>

{{-- Treasury Report Alpine.js Reactive App --}}
<script>
function treasuryReportApp() {
    return {
        showViewModal: false,
        viewTxn: null,

        openViewModal(t) {
            this.viewTxn = t;
            this.showViewModal = true;
        },

        closeViewModal() {
            this.showViewModal = false;
            this.viewTxn = null;
        },

        cleanReference(ref, voucherNo = null) {
            if (!ref || ref === '—') return null;
            const s = String(ref).trim();
            if (voucherNo && s === String(voucherNo).trim()) return null;
            if (s.startsWith('{') || s.startsWith('[')) {
                try {
                    const parsed = JSON.parse(s);
                    if (parsed && typeof parsed === 'object') {
                        const clean = parsed.reference_no || parsed.cheque_no || parsed.utr_no;
                        return (clean && clean !== '—' && clean !== voucherNo) ? String(clean).trim() : null;
                    }
                } catch(e) {
                    return null;
                }
                return null;
            }
            return s;
        },

        allTransactions: @js($allTransactions),
        bankAccounts: @js($bankAccounts),
        projectsList: @js(collect($projects ?? [])->map(fn($p) => ['id' => (string) $p->id, 'name' => $p->name, 'is_active' => (bool) $p->is_active])->values()),
        contractorsList: @js(collect($contractors ?? [])->map(fn($c) => ['id' => (string) $c->id, 'name' => $c->name])->values()),
        vendorsList: @js(collect($vendors ?? [])->map(fn($v) => ['id' => (string) $v->id, 'name' => $v->name])->values()),
        defaultProjectId: @js((string) ($defaultProjectId ?? '')),
        projectDropdownOpen: false,
        contractorDropdownOpen: false,
        vendorDropdownOpen: false,
        projectSearch: '',
        contractorSearch: '',
        vendorSearch: '',
        fyFilterOpen: false,
        filters: {
            project_id: @js((string) ($selectedProjectId ?? '')),
            contractor_id: @js((string) ($selectedContractorId ?? '')),
            vendor_id: @js((string) ($selectedVendorId ?? '')),
            bank_account_id: @js((string)$selectedBankId),
            flow_type: @js($flowType),
            financial_year: @js($financialYear ?? 'All'),
            date_from: @js($dateFrom ?? ''),
            date_to: @js($dateTo ?? ''),
            search: @js($search ?? '')
        },
        financialYearsList: [
            { value: '2026-27', label: 'FY 2026-27', from: '2026-04-01', to: '2027-03-31', range: 'Apr 26 - Mar 27' },
            { value: '2025-26', label: 'FY 2025-26', from: '2025-04-01', to: '2026-03-31', range: 'Apr 25 - Mar 26' },
            { value: '2024-25', label: 'FY 2024-25', from: '2024-04-01', to: '2025-03-31', range: 'Apr 24 - Mar 25' },
            { value: '2023-24', label: 'FY 2023-24', from: '2023-04-01', to: '2024-03-31', range: 'Apr 23 - Mar 24' },
            { value: '2022-23', label: 'FY 2022-23', from: '2022-04-01', to: '2023-03-31', range: 'Apr 22 - Mar 23' },
            { value: '2021-22', label: 'FY 2021-22', from: '2021-04-01', to: '2022-03-31', range: 'Apr 21 - Mar 22' },
            { value: '2020-21', label: 'FY 2020-21', from: '2020-04-01', to: '2021-03-31', range: 'Apr 20 - Mar 21' },
            { value: '2019-20', label: 'FY 2019-20', from: '2019-04-01', to: '2020-03-31', range: 'Apr 19 - Mar 20' },
            { value: '2018-19', label: 'FY 2018-19', from: '2018-04-01', to: '2019-03-31', range: 'Apr 18 - Mar 19' },
            { value: '2017-18', label: 'FY 2017-18', from: '2017-04-01', to: '2018-03-31', range: 'Apr 17 - Mar 18' },
            { value: '2016-17', label: 'FY 2016-17', from: '2016-04-01', to: '2017-03-31', range: 'Apr 16 - Mar 17' },
            { value: '2015-16', label: 'FY 2015-16', from: '2015-04-01', to: '2016-03-31', range: 'Apr 15 - Mar 16' },
            { value: '2014-15', label: 'FY 2014-15', from: '2014-04-01', to: '2015-03-31', range: 'Apr 14 - Mar 15' }
        ],
        currentPage: 1,
        perPage: 10,
        perPageDropdownOpen: false,
        isExportingExcel: false,

        getSelectedFyName() {
            if (!this.filters.financial_year || this.filters.financial_year === 'All') return 'All FY';
            if (this.filters.financial_year === 'Custom') return 'Custom Date';
            const found = this.financialYearsList.find(x => x.value === this.filters.financial_year);
            return found ? found.label : ('FY ' + this.filters.financial_year);
        },

        selectFinancialYear(fyVal) {
            this.filters.financial_year = fyVal;
            this.fyFilterOpen = false;
            if (fyVal === 'All') {
                this.filters.date_from = '';
                this.filters.date_to = '';
            } else if (fyVal === 'Custom') {
                const fromEl = document.getElementById('treasuryFromDateInput');
                if (fromEl) fromEl.focus();
            } else {
                const found = this.financialYearsList.find(x => x.value === fyVal);
                if (found) {
                    this.filters.date_from = found.from;
                    this.filters.date_to = found.to;
                }
            }
            this.currentPage = 1;
        },

        onCustomDateChange() {
            if (this.filters.date_from || this.filters.date_to) {
                const matchedFy = this.financialYearsList.find(
                    x => x.from === this.filters.date_from && x.to === this.filters.date_to
                );
                this.filters.financial_year = matchedFy ? matchedFy.value : 'Custom';
            } else {
                this.filters.financial_year = 'All';
            }
            this.currentPage = 1;
        },

        init() {
            if (this.filters.date_from || this.filters.date_to) {
                this.onCustomDateChange();
            }
            window.addEventListener('beforeprint', () => {
                this._prevPerPage = this.perPage;
                this._prevPage = this.currentPage;
                this.perPage = 999999;
                this.currentPage = 1;
            });
            window.addEventListener('afterprint', () => {
                if (this._prevPerPage) {
                    this.perPage = this._prevPerPage;
                    this.currentPage = this._prevPage;
                }
            });
        },

        exportPDF() {
            try {
                let periodLabel = 'All Dates';
                if (this.filters.financial_year && this.filters.financial_year !== 'All' && this.filters.financial_year !== 'Custom') {
                    periodLabel = 'FY ' + this.filters.financial_year;
                } else if (this.filters.date_from || this.filters.date_to) {
                    periodLabel = (this.filters.date_from || 'Start') + ' to ' + (this.filters.date_to || 'Present');
                }

                const rows = (this.filteredTransactions || []).map((t) => {
                    const cleanRef = this.cleanReference(t.reference_no, t.voucher_no);
                    const modeLabel = `${t.payment_mode || ''} ${cleanRef ? '(' + cleanRef + ')' : ''}`.trim() || '—';
                    return {
                        date_formatted: t.date_formatted || '—',
                        voucher_no: t.voucher_no || '—',
                        bank_name: t.bank_name || '—',
                        account_last4: t.account_number ? String(t.account_number).slice(-4) : '',
                        counterparty: t.counterparty || '—',
                        category: t.category || '—',
                        flow_type: t.flow_type || 'outflow',
                        payment_mode_label: modeLabel,
                        narration: t.narration || '—',
                        inflow_amount: parseFloat(t.inflow_amount) || 0,
                        outflow_amount: parseFloat(t.outflow_amount) || 0,
                        running_balance: parseFloat(t.running_balance) || 0
                    };
                });

                const payload = {
                    filters: {
                        project_id: this.filters.project_id || '',
                        project_name: this.getSelectedProjectName(),
                        bank_name: this.activeBankName,
                        contractor_name: this.getSelectedContractorName(),
                        vendor_name: this.getSelectedVendorName(),
                        flow_type: this.filters.flow_type || 'all',
                        period_label: periodLabel
                    },
                    totals: {
                        inflow: this.totalInflow,
                        outflow: this.totalOutflow,
                        net: this.netCashFlow,
                        bankBalance: this.activeBankBalance,
                        inflowCount: this.inflowCount,
                        outflowCount: this.outflowCount
                    },
                    inflowCategories: this.inflowCategories || [],
                    outflowCategories: this.outflowCategories || [],
                    transactions: rows
                };

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route('treasury.report.export-pdf') }}';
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
                alert('An error occurred during PDF export: ' + err.message);
            }
        },

        resetFilters() {
            this.filters.project_id = this.defaultProjectId;
            this.filters.contractor_id = '';
            this.filters.vendor_id = '';
            this.projectDropdownOpen = false;
            this.contractorDropdownOpen = false;
            this.vendorDropdownOpen = false;
            this.projectSearch = '';
            this.contractorSearch = '';
            this.vendorSearch = '';
            this.filters.bank_account_id = 'all';
            this.filters.flow_type = 'all';
            this.filters.financial_year = 'All';
            this.filters.date_from = '';
            this.filters.date_to = '';
            this.filters.search = '';
            this.currentPage = 1;
        },

        selectProject(projId) {
            this.filters.project_id = (projId !== '' && projId !== null && projId !== undefined) ? String(projId) : '';
            this.projectDropdownOpen = false;
            this.projectSearch = '';
            this.currentPage = 1;
        },

        getSelectedProjectName() {
            if (!this.filters.project_id || this.filters.project_id === 'all') return '— All Projects —';
            const p = (this.projectsList || []).find(x => String(x.id) === String(this.filters.project_id));
            return p ? p.name : '— All Projects —';
        },

        getFilteredProjectsList(search = '') {
            const list = this.projectsList || [];
            if (!search) return list;
            const q = search.toLowerCase().trim();
            return list.filter(p => (p.name || '').toLowerCase().includes(q));
        },

        selectContractor(contractorId) {
            this.filters.contractor_id = (contractorId !== '' && contractorId !== null && contractorId !== undefined) ? String(contractorId) : '';
            this.contractorDropdownOpen = false;
            this.contractorSearch = '';
            this.currentPage = 1;
        },

        getSelectedContractorName() {
            if (!this.filters.contractor_id) return '— All Contractors —';
            const c = (this.contractorsList || []).find(x => String(x.id) === String(this.filters.contractor_id));
            return c ? c.name : '— All Contractors —';
        },

        getFilteredContractorsList(search = '') {
            const list = this.contractorsList || [];
            if (!search) return list;
            const q = search.toLowerCase().trim();
            return list.filter(c => (c.name || '').toLowerCase().includes(q));
        },

        selectVendor(vendorId) {
            this.filters.vendor_id = (vendorId !== '' && vendorId !== null && vendorId !== undefined) ? String(vendorId) : '';
            this.vendorDropdownOpen = false;
            this.vendorSearch = '';
            this.currentPage = 1;
        },

        getSelectedVendorName() {
            if (!this.filters.vendor_id) return '— All Vendors —';
            const v = (this.vendorsList || []).find(x => String(x.id) === String(this.filters.vendor_id));
            return v ? v.name : '— All Vendors —';
        },

        getFilteredVendorsList(search = '') {
            const list = this.vendorsList || [];
            if (!search) return list;
            const q = search.toLowerCase().trim();
            return list.filter(v => (v.name || '').toLowerCase().includes(q));
        },

        get filteredTransactions() {
            const pId = this.filters.project_id;
            const pObj = (pId && pId !== 'all') ? (this.projectsList || []).find(x => String(x.id) === String(pId)) : null;
            const targetProjectName = pObj ? (pObj.name || '').trim().toLowerCase() : '';
            const cId = this.filters.contractor_id;
            const vId = this.filters.vendor_id;
            const bId = this.filters.bank_account_id;
            const flow = this.filters.flow_type;
            const from = this.filters.date_from;
            const to = this.filters.date_to;
            const q = (this.filters.search || '').trim().toLowerCase();

            return this.allTransactions.filter(t => {
                if (pId && pId !== 'all') {
                    if (t.project_id !== undefined && t.project_id !== null && String(t.project_id) !== '') {
                        if (String(t.project_id) !== String(pId)) return false;
                    } else if (!targetProjectName || (t.project_name || '').trim().toLowerCase() !== targetProjectName) {
                        return false;
                    }
                }
                if (cId || vId) {
                    const cMatch = cId && t.contractor_id !== undefined && t.contractor_id !== null && String(t.contractor_id) === String(cId);
                    const vMatch = vId && t.vendor_id !== undefined && t.vendor_id !== null && String(t.vendor_id) === String(vId);
                    if (!cMatch && !vMatch) {
                        return false;
                    }
                }
                if (bId && bId !== 'all' && String(t.bank_account_id) !== String(bId)) {
                    return false;
                }
                if (flow && flow !== 'all' && t.flow_type !== flow) {
                    return false;
                }
                if (from && t.date < from) {
                    return false;
                }
                if (to && t.date > to) {
                    return false;
                }
                if (q) {
                    const haystack = (
                        (t.voucher_no || '') + ' ' +
                        (t.counterparty || '') + ' ' +
                        (t.contractor_name || '') + ' ' +
                        (t.vendor_name || '') + ' ' +
                        (t.project_name || '') + ' ' +
                        (t.narration || '') + ' ' +
                        (t.reference_no || '') + ' ' +
                        (t.category || '') + ' ' +
                        (t.bank_name || '') + ' ' +
                        (t.payment_mode || '') + ' ' +
                        (t.date_formatted || '')
                    ).toLowerCase();
                    if (!haystack.includes(q)) {
                        return false;
                    }
                }
                return true;
            });
        },

        get totalInflow() {
            return this.filteredTransactions
                .filter(t => t.flow_type === 'inflow')
                .reduce((sum, t) => sum + (parseFloat(t.inflow_amount) || 0), 0);
        },

        get totalOutflow() {
            return this.filteredTransactions
                .filter(t => t.flow_type === 'outflow')
                .reduce((sum, t) => sum + (parseFloat(t.outflow_amount) || 0), 0);
        },

        get netCashFlow() {
            return this.totalInflow - this.totalOutflow;
        },

        get inflowCount() {
            return this.filteredTransactions.filter(t => t.flow_type === 'inflow').length;
        },

        get outflowCount() {
            return this.filteredTransactions.filter(t => t.flow_type === 'outflow').length;
        },

        get activeBankBalance() {
            if (this.filters.bank_account_id && this.filters.bank_account_id !== 'all') {
                const b = this.bankAccounts.find(acc => String(acc.id) === String(this.filters.bank_account_id));
                return b ? (parseFloat(b.current_balance) || 0) : 0;
            }
            return this.bankAccounts.reduce((sum, b) => sum + (parseFloat(b.current_balance) || 0), 0);
        },

        get activeBankName() {
            if (this.filters.bank_account_id && this.filters.bank_account_id !== 'all') {
                const b = this.bankAccounts.find(acc => String(acc.id) === String(this.filters.bank_account_id));
                return b ? b.bank_name : 'Selected Bank';
            }
            return 'all company accounts';
        },

        get inflowCategories() {
            const map = {};
            this.filteredTransactions.forEach(t => {
                if (t.flow_type === 'inflow') {
                    map[t.category] = (map[t.category] || 0) + (parseFloat(t.inflow_amount) || 0);
                }
            });
            return Object.entries(map).sort((a, b) => b[1] - a[1]);
        },

        get outflowCategories() {
            const map = {};
            this.filteredTransactions.forEach(t => {
                if (t.flow_type === 'outflow') {
                    map[t.category] = (map[t.category] || 0) + (parseFloat(t.outflow_amount) || 0);
                }
            });
            return Object.entries(map).sort((a, b) => b[1] - a[1]);
        },

        getEffectivePerPage() {
            if (this.perPage === 'all') {
                return Math.max((this.filteredTransactions || []).length, 1);
            }
            return Number(this.perPage) || 10;
        },

        getTotalPages() {
            return Math.ceil(this.filteredTransactions.length / this.getEffectivePerPage()) || 1;
        },

        getPageNumbers() {
            const totalPages = this.getTotalPages();
            const current = this.currentPage;
            const pages = [];
            if (totalPages <= 7) {
                for (let i = 1; i <= totalPages; i++) pages.push(i);
            } else {
                if (current <= 4) {
                    for (let i = 1; i <= 5; i++) pages.push(i);
                    pages.push('...');
                    pages.push(totalPages);
                } else if (current >= totalPages - 3) {
                    pages.push(1);
                    pages.push('...');
                    for (let i = totalPages - 4; i <= totalPages; i++) pages.push(i);
                } else {
                    pages.push(1);
                    pages.push('...');
                    for (let i = current - 1; i <= current + 1; i++) pages.push(i);
                    pages.push('...');
                    pages.push(totalPages);
                }
            }
            return pages;
        },

        get paginatedTransactions() {
            const perPage = this.getEffectivePerPage();
            const start = (this.currentPage - 1) * perPage;
            return this.filteredTransactions.slice(start, start + perPage);
        },

        nextPage() {
            if (this.currentPage < this.getTotalPages()) {
                this.currentPage++;
            }
        },

        prevPage() {
            if (this.currentPage > 1) {
                this.currentPage--;
            }
        },

        goToPage(p) {
            if (p >= 1 && p <= this.getTotalPages()) {
                this.currentPage = p;
            }
        },

        formatMoney(num) {
            return new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Math.abs(num || 0));
        },

        exportTableToCSV(filename) {
            let csv = "Index,Date,Bank Account,Account No,Type,Category,Voucher No,Counterparty,Mode,Reference No,Narration,Inflow Amount,Outflow Amount,Running Balance\n";
            this.filteredTransactions.forEach((t, idx) => {
                const row = [
                    idx + 1,
                    `"${(t.date_formatted || '').replace(/"/g, '""')}"`,
                    `"${(t.bank_name || '').replace(/"/g, '""')}"`,
                    `"${(t.account_number || '').replace(/"/g, '""')}"`,
                    `"${(t.flow_type || '').toUpperCase()}"`,
                    `"${(t.category || '').replace(/"/g, '""')}"`,
                    `"${(t.voucher_no || '').replace(/"/g, '""')}"`,
                    `"${(t.counterparty || '').replace(/"/g, '""')}"`,
                    `"${(t.payment_mode || '').replace(/"/g, '""')}"`,
                    `"${(t.reference_no || '').replace(/"/g, '""')}"`,
                    `"${(t.narration || '').replace(/"/g, '""')}"`,
                    t.inflow_amount || 0,
                    t.outflow_amount || 0,
                    t.running_balance || 0
                ];
                csv += row.join(",") + "\n";
            });
            
            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement("a");
            link.href = URL.createObjectURL(blob);
            link.setAttribute("download", filename);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        },

        async exportToExcel() {
            if (typeof ExcelJS === 'undefined') {
                alert('ExcelJS library is loading. Please try again in a moment.');
                return;
            }

            this.isExportingExcel = true;
            try {
                const workbook = new ExcelJS.Workbook();
                workbook.creator = 'Hindustan ERP';
                workbook.lastModifiedBy = 'Hindustan ERP';
                workbook.created = new Date();
                workbook.modified = new Date();

                const worksheet = workbook.addWorksheet('Cash Flow Statement', {
                    views: [{ showGridLines: true }]
                });

                const totalCols = 13;
                worksheet.columns = [
                    { key: 'index', width: 10 },       // Col 1: SL NO
                    { key: 'date', width: 16 },        // Col 2: Date
                    { key: 'voucher', width: 28 },     // Col 3: Voucher No
                    { key: 'bank', width: 30 },        // Col 4: Bank Account
                    { key: 'account_no', width: 20 },   // Col 5: Account No
                    { key: 'counterparty', width: 42 },// Col 6: Counterparty / Payee
                    { key: 'category', width: 30 },    // Col 7: Category
                    { key: 'flow_type', width: 16 },   // Col 8: Direction
                    { key: 'mode_ref', width: 32 },    // Col 9: Payment Mode
                    { key: 'narration', width: 50 },   // Col 10: Narration
                    { key: 'inflow', width: 22 },      // Col 11: Inflow (₹)
                    { key: 'outflow', width: 22 },     // Col 12: Outflow (₹)
                    { key: 'running_bal', width: 22 }, // Col 13: Running Bal (₹)
                ];

                const activeBankLabel = this.filters.bank_account_id === 'all' ? 'ALL COMPANY BANK ACCOUNTS' : (this.activeBankName || 'COMPANY BANK ACCOUNT').toUpperCase();
                const reportTitleText = `${activeBankLabel} - CASH FLOW & TREASURY REPORT`;

                // ── Title Banner Row 1 (#2C3E50) ──
                const row1 = worksheet.getRow(1);
                row1.height = 36;
                worksheet.mergeCells('A1:M1');
                const titleCell = worksheet.getCell('A1');
                titleCell.value = reportTitleText;
                titleCell.font = { name: 'Calibri', size: 14, bold: true, color: { argb: 'FFFFFFFF' } };
                titleCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= totalCols; c++) {
                    const cell = row1.getCell(c);
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                    cell.border = {
                        top: { style: 'thin', color: { argb: 'FF475569' } },
                        bottom: { style: 'thin', color: { argb: 'FF475569' } },
                        left: { style: 'thin', color: { argb: 'FF475569' } },
                        right: { style: 'thin', color: { argb: 'FF475569' } }
                    };
                }

                // ── Subtitle Row 2 (#007398) ──
                const row2 = worksheet.getRow(2);
                row2.height = 26;
                worksheet.mergeCells('A2:M2');
                const subCell = worksheet.getCell('A2');
                const projectLabel = (this.filters.project_id && this.filters.project_id !== 'all') ? this.getSelectedProjectName() : 'All Projects';
                const contractorLabel = this.filters.contractor_id ? this.getSelectedContractorName() : 'All Contractors';
                const vendorLabel = this.filters.vendor_id ? this.getSelectedVendorName() : 'All Vendors';
                const bankLabel = this.filters.bank_account_id === 'all' ? 'All Company Accounts' : this.activeBankName;
                const rangeLabel = (this.filters.date_from || this.filters.date_to) ? `${this.filters.date_from || 'Beginning'} to ${this.filters.date_to || 'Today'}` : 'All Dates';
                subCell.value = `Project: ${projectLabel} | Contractor: ${contractorLabel} | Vendor: ${vendorLabel} | Bank Account: ${bankLabel} | Period: ${rangeLabel} | Generated: ${new Date().toLocaleDateString('en-GB')}`;
                subCell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
                subCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= totalCols; c++) {
                    const cell = row2.getCell(c);
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF007398' } };
                    cell.border = {
                        top: { style: 'thin', color: { argb: 'FF475569' } },
                        bottom: { style: 'thin', color: { argb: 'FF475569' } },
                        left: { style: 'thin', color: { argb: 'FF475569' } },
                        right: { style: 'thin', color: { argb: 'FF475569' } }
                    };
                }

                // ── Section Banner Row 3 (#006039) ──
                const row3 = worksheet.getRow(3);
                row3.height = 26;
                worksheet.mergeCells('A3:M3');
                const bannerCell = worksheet.getCell('A3');
                bannerCell.value = 'TRANSACTION DETAILS & CASH FLOW AUDIT';
                bannerCell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                bannerCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= totalCols; c++) {
                    const cell = row3.getCell(c);
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF006039' } };
                    cell.border = {
                        top: { style: 'thin', color: { argb: 'FF475569' } },
                        bottom: { style: 'thin', color: { argb: 'FF475569' } },
                        left: { style: 'thin', color: { argb: 'FF475569' } },
                        right: { style: 'thin', color: { argb: 'FF475569' } }
                    };
                }

                // ── Spacer Row 4 ──
                worksheet.getRow(4).height = 10;

                // ── Table Header Row 5 (#34495E) ──
                const headerRow = worksheet.getRow(5);
                headerRow.height = 32;
                const headers = ['SL NO', 'Date', 'Voucher No', 'Bank Account', 'Account No', 'Counterparty / Payee', 'Category', 'Direction', 'Payment Mode', 'Narration', 'Inflow (₹)', 'Outflow (₹)', 'Running Bal (₹)'];
                headers.forEach((h, i) => {
                    const cell = headerRow.getCell(i + 1);
                    cell.value = h;
                    cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF34495E' } };
                    cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                    cell.border = {
                        top: { style: 'thin', color: { argb: 'FF475569' } },
                        bottom: { style: 'thin', color: { argb: 'FF475569' } },
                        left: { style: 'thin', color: { argb: 'FF475569' } },
                        right: { style: 'thin', color: { argb: 'FF475569' } }
                    };
                });

                // ── Populate Rows (Starting Row 6) ──
                let currentRowIndex = 6;
                this.filteredTransactions.forEach((t, idx) => {
                    const row = worksheet.getRow(currentRowIndex);
                    row.height = 34;

                    row.getCell(1).value = idx + 1;
                    row.getCell(2).value = t.date_formatted;
                    row.getCell(3).value = t.voucher_no || '-';
                    row.getCell(4).value = t.bank_name || '-';
                    row.getCell(5).value = t.account_number ? `•••• ${t.account_number.slice(-4)}` : '—';
                    row.getCell(6).value = t.counterparty || '-';
                    row.getCell(7).value = t.category || '-';
                    row.getCell(8).value = (t.flow_type || '').toUpperCase() || '-';
                    const exportCleanRef = this.cleanReference(t.reference_no, t.voucher_no);
                    row.getCell(9).value = `${t.payment_mode || ''} ${exportCleanRef ? '(' + exportCleanRef + ')' : ''}`.trim() || '-';
                    row.getCell(10).value = t.narration || '-';
                    row.getCell(11).value = t.inflow_amount || 0;
                    row.getCell(12).value = t.outflow_amount || 0;
                    row.getCell(13).value = t.running_balance || 0;

                    const isEven = (idx % 2 === 1);
                    const rowBg = isEven ? 'FFF8FAFC' : 'FFFFFFFF';

                    for (let c = 1; c <= totalCols; c++) {
                        const cell = row.getCell(c);
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: rowBg } };
                        cell.border = {
                            top: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                            bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                            left: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                            right: { style: 'thin', color: { argb: 'FFCBD5E1' } }
                        };
                        cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                        if (c === 3) {
                            cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF17365D' } };
                        } else if (c >= 11 && c <= 13) {
                            cell.numFmt = '#,##0.00';
                            if (c === 11 && t.inflow_amount > 0) {
                                cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF0B3B2E' } };
                            } else if (c === 12 && t.outflow_amount > 0) {
                                cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFDC2626' } };
                            } else if (c === 13) {
                                cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF17365D' } };
                            }
                        } else {
                            cell.font = { name: 'Calibri', size: 10, color: { argb: 'FF000000' } };
                        }
                    }

                    currentRowIndex++;
                });

                // ── Grand Totals Row (#2C3E50) ──
                const totalsRow = worksheet.getRow(currentRowIndex);
                totalsRow.height = 36;
                worksheet.mergeCells(`A${currentRowIndex}:J${currentRowIndex}`);
                const totLabel = worksheet.getCell(`A${currentRowIndex}`);
                totLabel.value = 'TOTAL CLOSING BALANCE';
                totLabel.font = { name: 'Calibri', size: 12, bold: true, color: { argb: 'FFFFFFFF' } };
                totLabel.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                totalsRow.getCell(11).value = this.totalInflow;
                totalsRow.getCell(11).numFmt = '#,##0.00';
                totalsRow.getCell(11).font = { name: 'Calibri', size: 12, bold: true, color: { argb: 'FFFFFFFF' } };
                totalsRow.getCell(11).alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                totalsRow.getCell(12).value = this.totalOutflow;
                totalsRow.getCell(12).numFmt = '#,##0.00';
                totalsRow.getCell(12).font = { name: 'Calibri', size: 12, bold: true, color: { argb: 'FFFFFFFF' } };
                totalsRow.getCell(12).alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                totalsRow.getCell(13).value = this.netCashFlow;
                totalsRow.getCell(13).numFmt = '#,##0.00';
                totalsRow.getCell(13).font = { name: 'Calibri', size: 12, bold: true, color: { argb: 'FFFFFFFF' } };
                totalsRow.getCell(13).alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                for (let c = 1; c <= totalCols; c++) {
                    const cell = totalsRow.getCell(c);
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                    cell.border = {
                        top: { style: 'thin', color: { argb: 'FF475569' } },
                        bottom: { style: 'thin', color: { argb: 'FF475569' } },
                        left: { style: 'thin', color: { argb: 'FF475569' } },
                        right: { style: 'thin', color: { argb: 'FF475569' } }
                    };
                }

                const buffer = await workbook.xlsx.writeBuffer();
                const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.setAttribute('download', 'treasury-cash-flow-report.xlsx');
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } catch (err) {
                console.error('Excel Export Error:', err);
                alert('An error occurred during Excel export: ' + err.message);
            } finally {
                this.isExportingExcel = false;
            }
        }
    };
}
</script>

@include('partials.amount-words-tooltip')
</x-erp-layout>
