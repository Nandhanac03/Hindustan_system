@extends('layouts.erp')

@section('title', 'Contractor Ledger Statement & Directory')

@section('content')
@php
    $filterProjects = collect($projects ?? []);
    $defaultProject = $filterProjects->firstWhere('is_active', true) ?? $filterProjects->first();
    $defaultProjectId = request()->has('project_id')
        ? (string) request('project_id')
        : ($defaultProject ? (string) $defaultProject->id : '');

    $projectIdByName = $filterProjects->mapWithKeys(function ($p) {
        return [strtolower(trim((string) ($p->name ?? ''))) => (string) $p->id];
    });
    $normalizedLedgerEntries = collect($allLedgerEntries ?? [])->map(function ($entry) use ($projectIdByName) {
        $entryArr = is_array($entry) ? $entry : (array) $entry;
        if (!isset($entryArr['project_id']) || $entryArr['project_id'] === '' || $entryArr['project_id'] === null) {
            $pKey = strtolower(trim((string) ($entryArr['project_name'] ?? '')));
            if ($pKey !== '' && $projectIdByName->has($pKey)) {
                $entryArr['project_id'] = $projectIdByName->get($pKey);
            }
        }
        return $entryArr;
    })->values();
@endphp
{{-- ExcelJS CDN Library for Executive Client-side Excel Export --}}
<script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>

<style>
/* CRITICAL: @page must be defined at the stylesheet root for Chromium/WebKit to honor landscape mode */
@page {
    size: landscape;
    margin: 0;
}

@media screen {
    .print-exec-header,
    .print-exec-banner {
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

    /* 3. Executive Corporate Letterhead Header */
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

    /* 4. Hide legacy print banner in favor of live 4 KPI cards in a single row */
    .print-exec-banner {
        display: none !important;
    }

    /* All 4 Metric Cards in a Single Row in PDF/Print */
    .contractor-ledger-kpi-row {
        display: grid !important;
        grid-template-columns: repeat(4, 1fr) !important;
        gap: 8px !important;
        margin-bottom: 12px !important;
        page-break-inside: avoid !important;
    }
    .contractor-ledger-kpi-row > div {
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
    .contractor-ledger-kpi-row .text-xl {
        font-size: 11pt !important;
        line-height: 1.2 !important;
    }
    .contractor-ledger-kpi-row .text-\[10px\] {
        font-size: 6.5pt !important;
        line-height: 1.1 !important;
    }
    .contractor-ledger-kpi-row .w-7.h-7 {
        width: 20px !important;
        height: 20px !important;
    }
    .contractor-ledger-kpi-row svg {
        width: 12px !important;
        height: 12px !important;
    }

    /* 5. Table Container */
    .ledger-table-card {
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

    .ledger-table-header-box {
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

    /* 6. Table Formatting (Exact Match with Picture 2) */
    table.ledger-print-table {
        display: table !important;
        width: 100% !important;
        max-width: 100% !important;
        table-layout: auto !important;
        border-collapse: collapse !important;
        font-size: 7.2pt !important;
        margin: 0 !important;
        page-break-before: auto !important;
        break-before: auto !important;
        page-break-inside: auto !important;
        break-inside: auto !important;
    }
    table.ledger-print-table thead {
        display: table-header-group !important;
    }
    table.ledger-print-table thead tr {
        page-break-inside: avoid !important;
        page-break-after: avoid !important;
        break-after: avoid !important;
    }
    table.ledger-print-table thead th {
        background-color: #a38c29 !important;
        color: #ffffff !important;
        font-size: 6.8pt !important;
        font-weight: 800 !important;
        padding: 7px 5px !important;
        border: 0.5pt solid #8a7522 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        letter-spacing: 0.25px !important;
        text-transform: uppercase !important;
        box-sizing: border-box !important;
    }
    table.ledger-print-table tbody {
        display: table-row-group !important;
        page-break-inside: auto !important;
        break-inside: auto !important;
    }
    table.ledger-print-table tbody tr {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    table.ledger-print-table tbody td {
        padding: 5.5px 5px !important;
        font-size: 7pt !important;
        border: 0.5pt solid #e2e8f0 !important;
        box-sizing: border-box !important;
        vertical-align: middle !important;
        line-height: 1.35 !important;
    }
    table.ledger-print-table tbody tr:nth-child(even) td {
        background-color: #F6F3E9 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    table.ledger-print-table tfoot {
        display: table-footer-group !important;
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    table.ledger-print-table tfoot td {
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
    table.ledger-print-table td div, 
    table.ledger-print-table td span {
        font-size: inherit;
    }
    table.ledger-print-table td .text-\[10px\], 
    table.ledger-print-table td .text-\[9px\] {
        font-size: 6pt !important;
    }
    table.ledger-print-table td .rounded-full, 
    table.ledger-print-table td .rounded {
        font-size: 5.5pt !important;
        padding: 1px 3px !important;
        line-height: 1 !important;
    }

    /* Hide Action column in print */
    .col-action, th.col-action, td.col-action {
        display: none !important;
        width: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        border: none !important;
    }
}
</style>

<div x-data="raBillLedger()" class="space-y-6">

    <!-- ── 1. EXECUTIVE PRINT HEADER (EXACT TREASURY REPORT STANDARD) ── -->
    <div class="print-exec-header hidden print:block mb-5 border-b-2 border-[#a38c29] pb-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-black px-2.5 py-0.5 bg-[#a38c29] text-white rounded uppercase tracking-widest">TABASCO ERP</span>
                    <span class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">Corporate Treasury & Risk Management</span>
                </div>
                <h1 class="text-xl font-black text-slate-900 uppercase tracking-tight mt-1">TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD.</h1>
                <h2 class="text-xs font-bold text-[#a38c29] uppercase tracking-wider mt-0.5">COMPANY CONTRACTOR ACCOUNT STATEMENT & CLAIMS LEDGER</h2>
            </div>
            <div class="text-right text-[9.5px] text-slate-600 space-y-1">
                <div><span class="font-bold text-slate-400 uppercase">Run Date:</span> <span class="font-mono font-bold text-slate-800">{{ now()->format('d M Y, H:i') }}</span></div>
                <div><span class="font-bold text-slate-400 uppercase">Contractor Scope:</span> <span class="font-bold text-[#a38c29]" x-text="getSelectedContractorName()"></span></div>
                <div><span class="font-bold text-slate-400 uppercase">Period Filter:</span> <span class="font-mono font-bold text-slate-800" x-text="getSelectedFyName() === 'All FY' ? 'Beginning → Today' : getSelectedFyName()">Beginning &rarr; Today</span></div>
                <div><span class="font-bold text-slate-400 uppercase">Total Records:</span> <span class="font-mono font-bold text-[#a38c29]" x-text="filteredLedgerEntries().length + ' Entries'"></span></div>
            </div>
        </div>
    </div>

    <!-- ── 2. EXECUTIVE FINANCIAL SUMMARY BANNER (EXACT TREASURY REPORT GOLDEN BANNER) ── -->
    <div class="reports-banner-container print-exec-banner hidden print:flex items-center justify-between gap-4 p-4 rounded-xl border border-[#e6d594] bg-[#fffdf5] mb-4">
        <div class="flex items-center gap-3">
            <div class="p-3 bg-[#a38c29]/15 rounded-xl border border-[#a38c29]/30 text-[#8a7522] shadow-2xs shrink-0">
                <svg class="w-5 h-5 text-[#8a7522]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">Contractor Account Statement Ledger</h3>
                    <span class="text-[9px] font-bold text-[#8a7522] uppercase tracking-widest bg-[#a38c29]/15 px-2.5 py-0.5 rounded border border-[#a38c29]/30">Audit Trail</span>
                </div>
                <p class="text-[9.5px] text-slate-600 mt-1 font-medium">Consolidated real-time audit ledger of verified RA bill liabilities, contractor payment disbursements, and running balance.</p>
            </div>
        </div>

        {{-- Right Side: Clean Stat Tiles matching Treasury Report --}}
        <div class="flex items-center gap-2.5 shrink-0">
            <div class="px-3.5 py-2 bg-blue-50 border border-blue-200 rounded-xl text-left">
                <span class="block text-[8px] font-black uppercase tracking-widest text-blue-700">Total Net Claims</span>
                <span class="text-xs font-black text-blue-900 font-mono cursor-help inline-block" :data-amt-words="Number(getLedgerTotals().netClaimed || 0)" x-text="'₹' + numberFormat(getLedgerTotals().netClaimed)"></span>
            </div>
            <div class="px-3.5 py-2 bg-emerald-50 border border-emerald-200 rounded-xl text-left">
                <span class="block text-[8px] font-black uppercase tracking-widest text-emerald-700">Total Disbursed</span>
                <span class="text-xs font-black text-emerald-900 font-mono cursor-help inline-block" :data-amt-words="Number(getLedgerTotals().paid || 0)" x-text="'₹' + numberFormat(getLedgerTotals().paid)"></span>
            </div>
            <div class="px-3.5 py-2 bg-rose-50 border border-rose-200 rounded-xl text-left">
                <span class="block text-[8px] font-black uppercase tracking-widest text-rose-700">Outstanding Balance</span>
                <span class="text-xs font-black text-rose-900 font-mono cursor-help inline-block" :data-amt-words="Math.abs(Number(getLedgerTotals().balance || 0))" x-text="'₹' + numberFormat(getLedgerTotals().balance)"></span>
            </div>
            <div class="px-3.5 py-2 bg-[#a38c29]/10 border border-[#a38c29]/25 rounded-xl text-left">
                <span class="block text-[8px] font-black uppercase tracking-widest text-[#8a7522]">Master Payees</span>
                <span class="text-xs font-black text-[#5c4a10] font-mono">{{ count($contractors) }} Accounts</span>
            </div>
        </div>
    </div>

    <!-- ── 3. WEB-ONLY WORKSPACE (Top Breadcrumb Bar, Alerts, Filter Toolbar, KPI Cards) ── -->
    <div class="web-only-workspace space-y-6 print:hidden">

        <!-- ── TOP BREADCRUMB & HEADER BAR ── -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80">
            <div>
                <nav class="flex items-center gap-2 text-xs font-semibold text-slate-400 mb-1">
                    <a href="/" class="hover:text-slate-600 transition">HOME</a>
                    <span>›</span>
                    <span>CONTRACTOR OPERATIONS</span>
                    <span>›</span>
                    <span class="text-[#a38c29] font-bold">CONTRACTOR LEDGER VIEW</span>
                </nav>
                <h1 class="text-xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                    <svg class="w-6 h-6 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span>Contractor Account Statement Ledger</span>
                    <span class="text-xs bg-[#a38c29]/15 text-[#a38c29] px-2.5 py-0.5 rounded-full font-bold">Account Statement</span>
                </h1>
            </div>

            <div class="flex items-center gap-2.5 print:hidden">

                <a href="{{ route('contractors.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition shadow-2xs uppercase tracking-wider">
                    <span>+ Contractor Master</span>
                </a>
            </div>
        </div>

        <!-- ── SUCCESS & ERROR ALERTS ── -->
        @if(session('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-extrabold flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">✕</button>
            </div>
        @endif
        @if(session('error'))
            <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-extrabold flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700">✕</button>
            </div>
        @endif

        <!-- Toolbar & Filter Header -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/90 shadow-sm transition-all">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 w-full">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-4 gap-3 flex-1 w-full">
                    <!-- Searchable Contractor Select Dropdown -->
                    <div class="relative w-full" x-data="{ open: false, search: '' }" @click.outside="open = false">
                        <button type="button"
                                @click="open = !open; if (open) { $nextTick(() => $refs.contractorSearchInput?.focus()); }" 
                                class="erp-dropdown-trigger"
                                :class="open ? 'active' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="selectedLedgerContractorId ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getSelectedContractorName()"></span>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="selectedLedgerContractorId">
                                    <span @click.stop="selectedLedgerContractorId = ''; search = ''; triggerLoadingEffect();" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear selection">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        <!-- Searchable Dropdown Menu -->
                        <div x-show="open" x-cloak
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
                                    <input type="text" x-model="search" x-ref="contractorSearchInput" placeholder="Type contractor name to filter..." 
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                           @keydown.escape="open = false">
                                    <template x-if="search">
                                        <button type="button" @click="search = ''; $refs.contractorSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>

                            {{-- All Contractors Option --}}
                            <button type="button" @click="selectedLedgerContractorId = ''; open = false; search = ''; triggerLoadingEffect();" 
                                    class="w-full px-3.5 py-2 text-left text-xs font-bold text-slate-500 hover:bg-amber-50/50 hover:text-[#8a7522] border-b border-slate-100 flex items-center justify-between transition cursor-pointer"
                                    :class="!selectedLedgerContractorId ? 'bg-[#a38c29]/10 text-[#8a7522] font-black' : ''">
                                <div class="flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    <span>— All Contractors —</span>
                                </div>
                                <span class="text-[10px] text-slate-400 font-normal" x-text="'(' + (contractorsList ? contractorsList.length : 0) + ')'"></span>
                            </button>
                            
                            {{-- Options List --}}
                            <div class="overflow-y-auto flex-1 p-1 space-y-0.5 max-h-52">
                                <template x-for="cont in getFilteredContractorsList(search)" :key="cont.id">
                                    <button type="button" @click="selectedLedgerContractorId = cont.id; open = false; search = ''; triggerLoadingEffect();" 
                                            class="w-full px-2.5 py-1.5 text-left text-xs rounded-xl transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer font-medium"
                                            :class="selectedLedgerContractorId == cont.id ? 'bg-[#a38c29]/15 text-[#8a7522] font-black' : 'hover:bg-slate-50 text-slate-700'">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <div :class="selectedLedgerContractorId == cont.id ? 'bg-[#a38c29] text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-[#a38c29]/10 group-hover:text-[#a38c29]'"
                                                 class="w-5 h-5 rounded-full font-bold text-[9px] flex items-center justify-center shrink-0 transition-colors"
                                                 x-text="(cont.name || '?').charAt(0).toUpperCase()">
                                            </div>
                                            <span class="truncate text-xs" :class="selectedLedgerContractorId == cont.id ? 'text-[#8a7522] font-bold' : 'text-slate-800'" x-text="cont.name"></span>
                                        </div>
                                        <span class="text-[9px] text-slate-400 font-mono" x-text="cont.gstin || cont.type || ''"></span>
                                    </button>
                                </template>
                                
                                <div x-show="getFilteredContractorsList(search).length === 0" class="py-4 text-center text-slate-400 text-xs">
                                    No contractors found
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Searchable Project Select Dropdown -->
                    <div class="relative w-full" @click.outside="projectDropdownOpen = false">
                        <button type="button"
                                @click="projectDropdownOpen = !projectDropdownOpen; if (projectDropdownOpen) { $nextTick(() => $refs.projectSearchInput?.focus()); }"
                                class="erp-dropdown-trigger"
                                :class="projectDropdownOpen ? 'active' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="selectedProjectId ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getSelectedProjectName()"></span>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="selectedProjectId">
                                    <span @click.stop="selectProject('');" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear project selection">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="projectDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        <!-- Searchable Project Dropdown Menu -->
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
                                    <input type="text" x-model="projectSearch" x-ref="projectSearchInput" placeholder="Type project name to filter..."
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                           @keydown.escape="projectDropdownOpen = false">
                                    <template x-if="projectSearch">
                                        <button type="button" @click="projectSearch = ''; $refs.projectSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>

                            {{-- All Projects Option --}}
                            <button type="button" @click="selectProject('');"
                                    class="w-full px-3.5 py-2 text-left text-xs font-bold text-slate-500 hover:bg-amber-50/50 hover:text-[#8a7522] border-b border-slate-100 flex items-center justify-between transition cursor-pointer"
                                    :class="!selectedProjectId ? 'bg-[#a38c29]/10 text-[#8a7522] font-black' : ''">
                                <div class="flex items-center gap-2">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
                                    <span>— All Projects —</span>
                                </div>
                                <span class="text-[10px] text-slate-400 font-normal" x-text="'(' + (projectsList ? projectsList.length : 0) + ')'"></span>
                            </button>

                            {{-- Project Options List --}}
                            <div class="overflow-y-auto flex-1 p-1 space-y-0.5 max-h-52">
                                <template x-for="proj in getFilteredProjectsList(projectSearch)" :key="proj.id">
                                    <button type="button" @click="selectProject(proj.id);"
                                            class="w-full px-2.5 py-1.5 text-left text-xs rounded-xl transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer font-medium"
                                            :class="String(selectedProjectId) === String(proj.id) ? 'bg-[#a38c29]/15 text-[#8a7522] font-black' : 'hover:bg-slate-50 text-slate-700'">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <div :class="String(selectedProjectId) === String(proj.id) ? 'bg-[#a38c29] text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-[#a38c29]/10 group-hover:text-[#a38c29]'"
                                                 class="w-5 h-5 rounded-full font-bold text-[9px] flex items-center justify-center shrink-0 transition-colors"
                                                 x-text="(proj.name || '?').charAt(0).toUpperCase()">
                                            </div>
                                            <span class="truncate text-xs" :class="String(selectedProjectId) === String(proj.id) ? 'text-[#8a7522] font-bold' : 'text-slate-800'" x-text="proj.name"></span>
                                        </div>
                                        <span x-show="proj.is_active" class="text-[9px] px-1.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold shrink-0">Active</span>
                                    </button>
                                </template>

                                <div x-show="getFilteredProjectsList(projectSearch).length === 0" class="py-4 text-center text-slate-400 text-xs">
                                    No projects found
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Financial Year (FY) Filter Dropdown (Custom Gold Popover) --}}
                    <div class="relative w-full" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button"
                                @click="open = !open"
                                class="erp-dropdown-trigger"
                                :class="open ? 'active' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="(selectedFinancialYear && selectedFinancialYear !== 'All') ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getSelectedFyName()">All FY</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="selectedFinancialYear && selectedFinancialYear !== 'All'">
                                    <span @click.stop="selectFinancialYear('All'); open = false" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Financial Year">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        {{-- Financial Year Popover Menu --}}
                        <div x-show="open" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover min-w-[200px]"
                             style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-60">
                                <div @click="selectFinancialYear('All'); open = false"
                                     class="erp-dropdown-option"
                                     :class="(!selectedFinancialYear || selectedFinancialYear === 'All') ? 'selected-all' : ''">
                                    <span>All Financial Years</span>
                                </div>
                                <template x-for="fy in financialYearsList" :key="fy.value">
                                    <div @click="selectFinancialYear(fy.value); open = false"
                                         class="erp-dropdown-option flex items-center justify-between"
                                         :class="selectedFinancialYear === fy.value ? 'selected' : ''">
                                        <span x-text="fy.label"></span>
                                        <span x-show="fy.range" class="text-[10px] text-slate-400 font-mono ml-2" x-text="fy.range"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Enhanced Search Particulars / Ref # -->
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="text" x-model="ledgerSearchQuery" @input="triggerLoadingEffect()" placeholder="Search bill #, voucher #, project..." autocomplete="off"
                               class="w-full erp-search-input pl-10 pr-9">
                        <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center" x-show="ledgerSearchQuery && ledgerSearchQuery.length > 0" style="display: none;">
                            <button type="button" @click="ledgerSearchQuery = ''; triggerLoadingEffect();" class="p-1 rounded-md bg-slate-200/70 hover:bg-rose-500 hover:text-white text-slate-600 transition cursor-pointer" title="Clear Search">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Reset Filters Button --}}
                <button type="button" @click="resetFilters()"
                        class="inline-flex items-center justify-center gap-2 rounded-xl theme-btn px-5 h-[38px] text-xs font-extrabold flex-shrink-0 uppercase tracking-wider group active:scale-95 cursor-pointer">
                    <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>RESET FILTERS</span>
                </button>
            </div>
        </div>

    </div>

    <!-- Filtered Contractor Ledger KPI Summary (All 4 cards in a row in print & web) -->
    <div class="contractor-ledger-kpi-row grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Total Net Claims Accrued -->
        <div class="bg-white p-5 rounded-2xl border border-y border-r border-l-[6px] border-l-blue-600 border-slate-200/90 shadow-xs flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">TOTAL NET CLAIMS ACCRUED</span>
                <div class="w-7 h-7 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 transition-all duration-300 group-hover:bg-blue-600 group-hover:text-white shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
            </div>
            <div>
                <div class="text-xl font-mono font-black text-blue-900 tracking-tight inline-block cursor-help group-hover:text-blue-800 transition-colors" :data-amt-words="Number(getLedgerTotals().netClaimed || 0)" x-text="'₹' + numberFormat(getLedgerTotals().netClaimed)"></div>
                <div class="text-[10px] text-slate-400 font-bold mt-1.5 pt-1.5 ">Verified RA Bill Liability</div>
            </div>
        </div>

        <!-- Card 2: Total Disbursements Released -->
        <div class="bg-white p-5 rounded-2xl border border-y border-r border-l-[6px] border-l-emerald-600 border-slate-200/90 shadow-xs flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">TOTAL DISBURSEMENTS RELEASED</span>
                <div class="w-7 h-7 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 transition-all duration-300 group-hover:bg-emerald-600 group-hover:text-white shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
            <div>
                <div class="text-xl font-mono font-black text-emerald-800 tracking-tight inline-block cursor-help group-hover:text-emerald-700 transition-colors" :data-amt-words="Number(getLedgerTotals().paid || 0)" x-text="'₹' + numberFormat(getLedgerTotals().paid)"></div>
                <div class="text-[10px] text-slate-400 font-bold mt-1.5 pt-1.5 ">Paid Outflow via Treasury</div>
            </div>
        </div>

        <!-- Card 3: Outstanding Ledger Balance -->
        <div class="bg-white p-5 rounded-2xl border border-y border-r border-l-[6px] border-l-rose-600 border-slate-200/90 shadow-xs flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">OUTSTANDING LEDGER BALANCE</span>
                <div class="w-7 h-7 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 transition-all duration-300 group-hover:bg-rose-600 group-hover:text-white shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5 5 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5 5 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                </div>
            </div>
            <div>
                <div class="text-xl font-mono font-black text-rose-800 tracking-tight inline-block cursor-help group-hover:text-rose-700 transition-colors" :data-amt-words="Math.abs(Number(getLedgerTotals().balance || 0))" x-text="'₹' + numberFormat(getLedgerTotals().balance)"></div>
                <div class="text-[10px] text-slate-400 font-bold mt-1.5 pt-1.5 ">Payable Remaining</div>
            </div>
        </div>

        <!-- Card 4: Registered Contractors -->
        <div class="bg-white p-5 rounded-2xl border border-y border-r border-l-[6px] border-l-[#a38c29] border-slate-200/90 shadow-xs flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">REGISTERED CONTRACTORS</span>
                <div class="w-7 h-7 rounded-full bg-amber-50 flex items-center justify-center text-[#a38c29] transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
            <div>
                <div class="text-xl font-mono font-black text-[#a38c29] tracking-tight group-hover:text-[#8a7522] transition-colors">{{ count($contractors) }} Payees</div>
                <div class="text-[10px] text-slate-400 font-bold mt-1.5 pt-1.5 ">Master Accounts Linked</div>
            </div>
        </div>
    </div>

    <!-- ── 4. CONTRACTOR RUNNING ACCOUNT LEDGER STATEMENT TABLE CARD ── -->
    <div class="relative ledger-table-card bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden mt-6 print:mt-0">
        {{-- Loading Spinner Overlay (Matching Trial Balance & Balance Sheet) --}}
        <div x-show="isLoading" x-cloak
             class="absolute inset-0 bg-white/70 backdrop-blur-[1px] flex items-center justify-center z-30 transition-opacity rounded-2xl print:hidden"
             style="display: none;">
            <div class="flex items-center gap-2.5 px-4 py-2.5 bg-slate-900/90 text-white rounded-xl shadow-xl text-xs font-bold">
                <svg class="animate-spin w-4 h-4 text-[#a38c29]" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Updating Contractor Ledger Data...</span>
            </div>
        </div>
        
        {{-- Table Header Box (Exact Picture 2 Corporate Style) --}}
        <div class="ledger-table-header-box px-6 py-4 bg-slate-50/60 border-b border-slate-200/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-[#a38c29]/10 text-[#a38c29] border border-[#a38c29]/20 flex items-center justify-center shrink-0 print:hidden">
                    <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-xs font-black text-slate-900 uppercase tracking-widest print:text-[8.5pt]">Contractor Inflows & Outflows Detailed Ledger</h2>
                    <p class="text-[11px] text-slate-500 font-medium mt-0.5 flex items-center gap-1.5 flex-wrap print:text-[6.2pt] print:text-slate-600">
                        <span>Showing <strong class="text-slate-800 font-bold" x-text="filteredLedgerEntries().length"></strong> transactions</span>
                        <span x-show="selectedLedgerContractorId">for <strong class="text-[#8a7522] font-bold" x-text="getSelectedContractorName()"></strong></span>
                        <span x-show="!selectedLedgerContractorId">across <strong class="text-slate-700 font-bold">all registered contractors</strong></span>
                        <span x-show="selectedProjectId">· Project: <strong class="text-[#8a7522] font-bold" x-text="getSelectedProjectName()"></strong></span>
                    </p>
                </div>
            </div>

            {{-- Table Head Export Buttons (Export Excel & Export PDF) --}}
            <div class="flex items-center gap-2.5 print:hidden">
                <button type="button" @click.stop.prevent="exportToExcel()" 
                        class="h-[36px] px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold rounded-xl transition-all shadow hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer active:scale-[0.98]"
                        title="Export Filtered Contractor Ledger to Excel">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>EXPORT EXCEL</span>
                </button>
                <button type="button" @click.stop.prevent="exportToPdf()" 
                        class="h-[36px] px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold rounded-xl transition-all shadow hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer active:scale-[0.98]"
                        title="Export / Print Contractor Ledger to PDF">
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
            <table class="ledger-print-table w-full text-left border-collapse">
                <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider">
                    <tr class="erp-table-header border-b border-slate-700 text-left">
                        <th class="py-3 px-4 border-r border-slate-600 erp-table-header">Date</th>
                        <th class="py-3 px-4 border-r border-slate-600 erp-table-header">Description</th>
                        <th class="py-3 px-4 text-right text-blue-100 border-r border-slate-600 erp-table-header">Debit (Claimed)</th>
                        <th class="py-3 px-4 text-right text-emerald-100 border-r border-slate-600 erp-table-header">Credit (Released)</th>
                        <th class="py-3 px-4 text-right text-rose-100 border-r border-slate-600 erp-table-header">Running Balance</th>
                        <th class="py-3 px-4 text-center border-r border-slate-600 col-action print:hidden erp-table-header">Action</th>
                    </tr>
                </thead>
                <template x-for="group in groupedLedger()" :key="group.contractor_id">
                    <tbody class="divide-y divide-slate-100 bg-white text-xs font-semibold text-slate-700">
                        <!-- Group Header Row -->
                        <tr class="transition-colors border-b border-slate-200 bg-slate-50/50 hover:bg-slate-100/70 cursor-pointer" @click="expandedContractor === group.contractor_id ? expandedContractor = null : expandedContractor = group.contractor_id">
                            <td class="px-4 py-3 border-r border-slate-200/40 align-middle" colspan="2">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-[#a38c29] text-white flex items-center justify-center font-bold text-xs shrink-0 shadow-sm"
                                         x-text="(group.contractor_name || 'XX').substring(0, 2).toUpperCase()"></div>
                                    <div class="flex flex-col gap-1.5 items-start">
                                        <div class="font-bold text-slate-900 text-sm leading-tight" x-text="group.contractor_name"></div>
                                        <button type="button" @click.stop="expandedContractor === group.contractor_id ? expandedContractor = null : expandedContractor = group.contractor_id"
                                                class="px-2.5 py-1 bg-[#a38c29]/15 hover:bg-[#a38c29]/30 text-[#7a681d] rounded-md font-bold text-[10px] cursor-pointer inline-flex items-center gap-1 transition shadow-2xs border border-[#a38c29]/40"
                                                title="Toggle Transactions">
                                            <span x-text="expandedContractor === group.contractor_id ? '▲ Hide Log' : '▼ ' + group.entries.length + ' Transactions'"></span>
                                        </button>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-blue-800 font-extrabold border-r border-slate-200/40 align-middle">
                                <span :class="group.netClaimed > 0 ? 'cursor-help' : ''" :data-amt-words="group.netClaimed > 0 ? Number(group.netClaimed) : ''" x-text="group.netClaimed > 0 ? '₹' + numberFormat(group.netClaimed) : '—'"></span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-emerald-700 font-extrabold border-r border-slate-200/40 align-middle">
                                <span :class="group.paid > 0 ? 'cursor-help' : ''" :data-amt-words="group.paid > 0 ? Number(group.paid) : ''" x-text="group.paid > 0 ? '₹' + numberFormat(group.paid) : '—'"></span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs font-black border-r border-slate-200/40 align-middle">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border bg-rose-50 text-rose-700 border-rose-200">
                                    <span class="cursor-help" :data-amt-words="Math.abs(Number(group.balance || 0))" x-text="'₹' + numberFormat(Math.abs(group.balance))"></span>
                                    <span class="text-[10px] font-extrabold uppercase text-rose-500">CR</span>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center col-action print:hidden align-middle">
                                <button type="button" @click.stop="openContractorModal(group)"
                                        class="w-8 h-8 rounded-xl bg-[#a38c29]/10 hover:bg-[#a38c29] text-[#a38c29] hover:text-white transition-all inline-flex items-center justify-center shadow-2xs cursor-pointer group"
                                        title="View Contractor Transaction Details">
                                    <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </button>
                            </td>
                        </tr>
                        
                        <!-- Expanded Log Rows -->
                        <template x-if="expandedContractor === group.contractor_id">
                            <tr>
                                <td colspan="6" class="p-0 border-b border-slate-200">
                                    <div class="bg-slate-50/80 p-4 sm:p-5 shadow-[inset_0_4px_6px_-4px_rgba(0,0,0,0.05)] border-l-4 border-emerald-500 rounded-r-xl">
                                        <h4 class="text-xs font-black text-slate-700 uppercase tracking-widest mb-3 flex items-center gap-2">
                                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            Detailed Transaction Log
                                        </h4>
                                        <div class="overflow-hidden rounded-lg border border-[#c8ddf2] bg-white shadow-sm">
                                            <table class="w-full text-left border-collapse">
                                                <thead class="bg-[#e9f2fb]" style="background-color: #e9f2fb;">
                                                    <tr class="bg-[#e9f2fb] text-slate-800 uppercase text-[10px] font-extrabold tracking-wider border-b border-[#c8ddf2] text-left" style="background-color: #e9f2fb;">
                                                        <th class="px-4 py-2.5 w-28 border-r border-[#c8ddf2] text-slate-800 font-black">Date</th>
                                                        <th class="px-4 py-2.5 border-r border-[#c8ddf2] text-slate-800 font-black">Event Details</th>
                                                        <th class="px-4 py-2.5 text-right w-28 border-r border-[#c8ddf2] text-slate-800 font-black">Debit (Claim)</th>
                                                        <th class="px-4 py-2.5 text-right w-28 border-r border-[#c8ddf2] text-slate-800 font-black">Credit (Paid)</th>
                                                        <th class="px-4 py-2.5 text-right w-32 border-r border-[#c8ddf2] text-slate-800 font-black">Balance Due</th>
                                                        <th class="px-2 py-2.5 text-center w-[85px] whitespace-nowrap text-slate-800 font-black">Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-700">
                                                    <template x-for="(entry, index) in group.entries" :key="index">
                                                        <tr class="hover:bg-slate-50/70 transition-colors" :class="entry.type === 'CLAIM' ? '' : 'bg-emerald-50/20'">
                                                            <td class="px-4 py-3 text-xs font-mono font-bold whitespace-nowrap border-r border-slate-200/50 align-top">
                                                                <div class="font-bold text-slate-700" x-text="entry.date_formatted"></div>
                                                            </td>
                                                            <td class="px-4 py-3 border-r border-slate-200/50 align-top">
                                                                <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                                                                    <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider" 
                                                                          :class="entry.type === 'CLAIM' ? 'bg-[#a38c29]/15 text-[#8a7522] border border-[#a38c29]/20' : 'bg-emerald-100 text-emerald-800 border border-emerald-200'"
                                                                          x-text="entry.type === 'CLAIM' ? 'Verified Claim' : 'Payment Released'"></span>
                                                                    <span class="font-mono text-xs font-bold text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200" x-text="entry.ref_no"></span>
                                                                </div>
                                                                <div class="text-xs font-bold text-slate-800 leading-snug mb-1" x-text="entry.particulars"></div>
                                                                <div class="text-xs text-slate-500 font-semibold" x-text="entry.project_name + (entry.unit_name ? ' — Unit: ' + entry.unit_name : '')"></div>
                                                            </td>
                                                            <td class="px-4 py-3 text-right font-mono text-xs text-blue-700 font-bold border-r border-slate-200/50 align-top">
                                                                <span :class="entry.net_approved > 0 ? 'cursor-help' : ''" :data-amt-words="entry.net_approved > 0 ? Number(entry.net_approved) : ''" x-text="entry.net_approved > 0 ? '₹' + numberFormat(entry.net_approved) : '—'"></span>
                                                            </td>
                                                            <td class="px-4 py-3 text-right font-mono text-xs text-emerald-700 font-bold border-r border-slate-200/50 align-top">
                                                                <span :class="entry.paid_amount > 0 ? 'cursor-help' : ''" :data-amt-words="entry.paid_amount > 0 ? Number(entry.paid_amount) : ''" x-text="entry.paid_amount > 0 ? '₹' + numberFormat(entry.paid_amount) : '—'"></span>
                                                            </td>
                                                            <td class="px-4 py-3 text-right font-mono text-xs font-black border-r border-slate-200/50 align-top" :class="entry.running_balance > 0 ? 'text-rose-700' : 'text-emerald-700'">
                                                                <div class="flex flex-col items-end">
                                                                    <span class="cursor-help" :data-amt-words="Math.abs(Number(entry.running_balance || 0))" x-text="'₹' + numberFormat(Math.abs(entry.running_balance))"></span>
                                                                    <span class="text-[10px] font-bold uppercase text-slate-400 mt-0.5">CR</span>
                                                                </div>
                                                            </td>
                                                            <td class="px-2 py-3 text-center col-action print:hidden align-middle">
                                                                <div class="flex items-center justify-center gap-1.5 flex-nowrap">
                                                                    <!-- View Modal (Eye Icon) - Gold Theme -->
                                                                    <button type="button" @click="openViewModal(entry)" class="p-2 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29]/20 text-[#a38c29] hover:text-[#8a741f] transition inline-flex items-center justify-center shadow-2xs cursor-pointer" title="View Transaction Details">
                                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                                    </button>

                                                                    <!-- Print Voucher Icon - Green Theme for Disbursment -->
                                                                    <template x-if="entry.type === 'DISBURSEMENT'">
                                                                        <a :href="'{{ url('vouchers') }}/' + (entry.voucher_id ? entry.voucher_id : entry.payment_id) + '/payment-voucher-print' + (entry.voucher_id ? '' : '?type=ra_payment')" target="_blank"
                                                                           class="p-2 rounded-lg bg-[#09876B]/10 hover:bg-[#09876B]/20 text-[#09876B] hover:text-[#076852] transition inline-flex items-center justify-center shadow-2xs cursor-pointer" title="Print Payment Voucher">
                                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                                                        </a>
                                                                    </template>
                                                                    
                                                                    <!-- Print Voucher Icon - Gold Theme for Claim -->
                                                                    <template x-if="entry.type === 'CLAIM'">
                                                                        <a :href="'{{ url('vouchers') }}/' + (entry.jv_id || entry.voucher_id || entry.ra_bill_id) + '/payment-voucher-print?type=' + ((entry.jv_id || entry.voucher_id) ? 'jv' : 'ra_bill')" target="_blank"
                                                                           class="p-2 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29]/20 text-[#a38c29] hover:text-[#8a741f] transition inline-flex items-center justify-center shadow-2xs cursor-pointer" title="Print Claim Voucher">
                                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                                        </a>
                                                                    </template>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </template>
                
                <tbody x-show="filteredLedgerEntries().length === 0">
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-400 italic">
                            No ledger transactions found matching the filter criteria.
                        </td>
                    </tr>
                </tbody>

                {{-- Table Grand Totals Footer (Live Updates via Alpine) --}}
                <tfoot x-show="filteredLedgerEntries().length > 0">
                    <tr class="bg-slate-100/90 font-black text-slate-900 border-t-2 border-[#a38c29]">
                        <td colspan="2" class="py-3 px-4 text-right uppercase tracking-wider text-[10px] text-slate-700 font-bold border-r border-slate-200/40">
                            Grand Totals for Selected Range:
                        </td>
                        <td class="py-3 px-4 text-right font-mono text-xs text-blue-900 whitespace-nowrap font-black border-r border-slate-200/40">
                            <span :class="getLedgerTotals().netClaimed > 0 ? 'cursor-help' : ''" :data-amt-words="getLedgerTotals().netClaimed > 0 ? Number(getLedgerTotals().netClaimed) : ''" x-text="getLedgerTotals().netClaimed > 0 ? '₹' + numberFormat(getLedgerTotals().netClaimed) : '—'"></span>
                        </td>
                        <td class="py-3 px-4 text-right font-mono text-xs text-emerald-800 whitespace-nowrap font-black border-r border-slate-200/40">
                            <span :class="getLedgerTotals().paid > 0 ? 'cursor-help' : ''" :data-amt-words="getLedgerTotals().paid > 0 ? Number(getLedgerTotals().paid) : ''" x-text="getLedgerTotals().paid > 0 ? '₹' + numberFormat(getLedgerTotals().paid) : '—'"></span>
                        </td>
                        <td class="py-3 px-4 text-right font-mono text-xs text-rose-900 whitespace-nowrap font-black border-r border-slate-200/40">
                            <span class="cursor-help" :data-amt-words="Math.abs(Number(getLedgerTotals().balance || 0))" x-text="'₹' + numberFormat(Math.abs(getLedgerTotals().balance))"></span>
                        </td>
                        <td class="col-action print:hidden"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- CONTRACTOR TRANSACTIONS STATEMENT MODAL -->
    <div x-cloak x-show="contractorModalOpen" class="fixed inset-0 !m-0 top-0 left-0 right-0 bottom-0 z-[100] overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 print:hidden"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 backdrop-blur-none"
         x-transition:enter-end="opacity-100 backdrop-blur-xs"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 backdrop-blur-xs"
         x-transition:leave-end="opacity-0 backdrop-blur-none">

        <div class="w-full max-w-5xl max-h-[92vh] bg-white rounded-2xl shadow-2xl flex flex-col overflow-hidden animate-fade-in-up my-auto" 
             @click.away="closeContractorModal()"
             x-show="contractorModalOpen"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-8 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-8 scale-95">

            <!-- Modal Header (Matching sales-return view modal style) -->
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 px-6 py-3.5 border-b border-[#a38c29]/20 shrink-0">
                <div class="absolute -top-12 -right-12 w-48 h-48 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="px-2 py-0.5 rounded bg-[#a38c29]/20 text-[#d4af37] text-[9px] font-bold uppercase tracking-widest whitespace-nowrap"
                                  x-text="(selectedContractorGroup?.contractor_info?.type || 'CONTRACTOR').toUpperCase()">CONTRACTOR</span>
                        </div>
                        <h2 class="text-lg font-extrabold text-white tracking-tight uppercase" x-text="selectedContractorGroup?.contractor_name || 'CONTRACTOR DETAILS'">CONTRACTOR DETAILS</h2>
                    </div>
                    <button type="button" @click="closeContractorModal()" 
                            class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0 shadow-sm cursor-pointer"
                            title="Close">✕</button>
                </div>
            </div>

            <!-- Modal Body (Scrollable with slate-50/60 background) -->
            <div class="p-5 sm:p-6 overflow-y-auto bg-slate-50/60 space-y-4 flex-1 custom-scrollbar">

                <!-- Contractor Profile Details Bar -->
                <div class="bg-white border border-slate-200/90 rounded-xl p-3.5 shadow-2xs">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div>
                            <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Contact / Phone</span>
                            <span class="font-bold text-slate-800 font-mono text-[11px]" x-text="selectedContractorGroup?.contractor_info?.phone || '—'"></span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Email Address</span>
                            <span class="font-bold text-slate-800 text-[11px] truncate block" x-text="selectedContractorGroup?.contractor_info?.email || '—'"></span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">GSTIN / PAN</span>
                            <span class="font-mono text-[11px] font-bold text-slate-800 block" x-text="selectedContractorGroup?.contractor_info?.gstin || selectedContractorGroup?.contractor_info?.pan || '—'"></span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Ledger Code / Acc</span>
                            <span class="font-mono text-[11px] font-bold text-[#a38c29] block" x-text="selectedContractorGroup?.contractor_info?.account_code || 'N/A'"></span>
                        </div>
                    </div>
                </div>

                <!-- Financial Ledger KPI Metric Cards (Matching Screenshot Card Style) -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    <!-- 1. Gross Claim Value -->
                    <div class="bg-white rounded-xl p-3.5 border border-slate-200/90 shadow-2xs space-y-1 border-l-4 border-l-slate-700">
                        <span class="text-[9px] font-black uppercase tracking-wider text-slate-400 block truncate">GROSS CLAIM VALUE</span>
                        <span class="text-sm font-black font-mono text-slate-900 inline-block max-w-full truncate cursor-help" :data-amt-words="Number(selectedContractorGroup?.totalGross || selectedContractorGroup?.netClaimed || 0)" x-text="'₹' + numberFormat(selectedContractorGroup?.totalGross || selectedContractorGroup?.netClaimed || 0)">₹0.00</span>
                        <span class="text-[9px] text-slate-400 font-medium block truncate">Total Inward Claims</span>
                    </div>

                    <!-- 2. Total Paid Amount -->
                    <div class="bg-white rounded-xl p-3.5 border border-slate-200/90 shadow-2xs space-y-1 border-l-4 border-l-emerald-500">
                        <span class="text-[9px] font-black uppercase tracking-wider text-emerald-700 block truncate">TOTAL PAID AMOUNT</span>
                        <span class="text-sm font-black font-mono text-emerald-600 inline-block max-w-full truncate cursor-help" :data-amt-words="Number(selectedContractorGroup?.paid || 0)" x-text="'₹' + numberFormat(selectedContractorGroup?.paid || 0)">₹0.00</span>
                        <span class="text-[9px] text-slate-400 font-medium block truncate" x-text="(selectedContractorGroup?.entries?.filter(e => e.type === 'DISBURSEMENT')?.length || 0) + ' Vouchers Paid'"></span>
                    </div>

                    <!-- 3. Deductions / Corrections -->
                    <div class="bg-white rounded-xl p-3.5 border border-slate-200/90 shadow-2xs space-y-1 border-l-4 border-l-rose-500">
                        <span class="text-[9px] font-black uppercase tracking-wider text-rose-700 block truncate">CORRECTIONS / DEDUCT</span>
                        <span class="text-sm font-black font-mono text-rose-600 inline-block max-w-full truncate cursor-help" :data-amt-words="Number(selectedContractorGroup?.totalCorrections || 0)" x-text="'₹' + numberFormat(selectedContractorGroup?.totalCorrections || 0)">₹0.00</span>
                        <span class="text-[9px] text-slate-400 font-medium block truncate">Site Deductions</span>
                    </div>

                    <!-- 4. Approved Net Claim -->
                    <div class="bg-white rounded-xl p-3.5 border border-slate-200/90 shadow-2xs space-y-1 border-l-4 border-l-[#a38c29]">
                        <span class="text-[9px] font-black uppercase tracking-wider text-[#a38c29] block truncate">APPROVED NET CLAIM</span>
                        <span class="text-sm font-black font-mono text-[#a38c29] inline-block max-w-full truncate cursor-help" :data-amt-words="Number(selectedContractorGroup?.netClaimed || 0)" x-text="'₹' + numberFormat(selectedContractorGroup?.netClaimed || 0)">₹0.00</span>
                        <span class="text-[9px] text-slate-400 font-medium block truncate">Approved Liability</span>
                    </div>

                    <!-- 5. Verified RA Claims -->
                    <div class="bg-white rounded-xl p-3.5 border border-slate-200/90 shadow-2xs space-y-1 border-l-4 border-l-emerald-500">
                        <span class="text-[9px] font-black uppercase tracking-wider text-emerald-700 block truncate">VERIFIED RA CLAIMS</span>
                        <span class="text-sm font-black font-mono text-emerald-600 block truncate" x-text="(selectedContractorGroup?.entries?.filter(e => e.type === 'CLAIM')?.length || 0) + ' Claims Logged'"></span>
                        <span class="text-[9px] text-slate-400 font-medium block truncate">Accrued Inward Bills</span>
                    </div>

                    <!-- 6. Pending Balance Due -->
                    <div class="bg-white rounded-xl p-3.5 border border-slate-200/90 shadow-2xs space-y-1 border-l-4 border-l-amber-500">
                        <span class="text-[9px] font-black uppercase tracking-wider text-amber-700 block truncate">PENDING BALANCE DUE</span>
                        <span class="text-sm font-black font-mono text-amber-600 inline-block max-w-full truncate cursor-help" :data-amt-words="Math.abs(Number(selectedContractorGroup?.balance || 0))" x-text="'₹' + numberFormat(Math.abs(selectedContractorGroup?.balance || 0))">₹0.00</span>
                        <span class="text-[9px] text-slate-400 font-medium block truncate">Remaining Payable (CR)</span>
                    </div>
                </div>

                <!-- Detailed Transactions Statement Table -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <div class="w-6 h-6 rounded-md bg-[#a38c29]/15 text-[#8a7522] flex items-center justify-center font-bold text-xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            </div>
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-900">
                                Chronological Transaction Ledger (Claims & Disbursements)
                            </h4>
                        </div>
                        <span class="text-xs font-extrabold text-slate-700 font-mono"
                              x-text="(selectedContractorGroup?.entries?.length || 0) + ' Recorded'"></span>
                    </div>

                    <div class="overflow-x-auto max-h-[380px] custom-scrollbar">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] font-bold tracking-wider border-b border-slate-200 sticky top-0 z-10">
                                <tr>
                                    <th class="py-2.5 px-3 border-r border-slate-200 w-24">Date</th>
                                    <th class="py-2.5 px-3 border-r border-slate-200">Type / Ref No</th>
                                    <th class="py-2.5 px-3 border-r border-slate-200">Particulars & Site</th>
                                    <th class="py-2.5 px-3 text-right border-r border-slate-200 w-28">Debit (Claim)</th>
                                    <th class="py-2.5 px-3 text-right border-r border-slate-200 w-28">Credit (Paid)</th>
                                    <th class="py-2.5 px-3 text-right w-32">Balance Due</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white font-medium text-slate-700">
                                <template x-for="(entry, index) in (selectedContractorGroup?.entries || [])" :key="index">
                                    <tr class="hover:bg-slate-50/80 transition-colors" :class="entry.type === 'CLAIM' ? '' : 'bg-emerald-50/15'">
                                        <td class="py-2.5 px-3 font-mono text-[11px] font-bold text-slate-700 border-r border-slate-100 whitespace-nowrap align-top" x-text="entry.date_formatted"></td>
                                        <td class="py-2.5 px-3 border-r border-slate-100 align-top">
                                            <div class="flex flex-col gap-1">
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase tracking-wider inline-block w-fit"
                                                      :class="entry.type === 'CLAIM' ? 'bg-[#a38c29]/15 text-[#8a7522] border border-[#a38c29]/20' : 'bg-emerald-100 text-emerald-800 border border-emerald-200'"
                                                      x-text="entry.type === 'CLAIM' ? 'Verified Claim' : 'Payment Released'"></span>
                                                <span class="font-mono text-[10px] font-bold text-slate-600" x-text="entry.ref_no"></span>
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-3 border-r border-slate-100 align-top">
                                            <div class="font-bold text-slate-800 leading-snug" x-text="entry.particulars"></div>
                                            <div class="text-[11px] text-slate-500 font-medium mt-0.5" x-text="entry.project_name + (entry.unit_name ? ' — Unit: ' + entry.unit_name : '')"></div>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono text-[11px] font-bold text-blue-700 border-r border-slate-100 align-top">
                                            <span :class="entry.net_approved > 0 ? 'cursor-help' : ''" :data-amt-words="entry.net_approved > 0 ? Number(entry.net_approved) : ''" x-text="entry.net_approved > 0 ? '₹' + numberFormat(entry.net_approved) : '—'"></span>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono text-[11px] font-bold text-emerald-700 border-r border-slate-100 align-top">
                                            <span :class="entry.paid_amount > 0 ? 'cursor-help' : ''" :data-amt-words="entry.paid_amount > 0 ? Number(entry.paid_amount) : ''" x-text="entry.paid_amount > 0 ? '₹' + numberFormat(entry.paid_amount) : '—'"></span>
                                        </td>
                                        <td class="py-2.5 px-3 text-right font-mono text-[11px] font-black align-top"
                                            :class="entry.running_balance > 0 ? 'text-rose-700' : 'text-emerald-700'">
                                            <span class="cursor-help" :data-amt-words="Math.abs(Number(entry.running_balance || 0))" x-text="'₹' + numberFormat(Math.abs(entry.running_balance))"></span>
                                            <span class="text-[9px] font-bold uppercase text-slate-400 ml-0.5">CR</span>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="!selectedContractorGroup?.entries || selectedContractorGroup?.entries?.length === 0">
                                    <td colspan="6" class="py-8 text-center text-slate-400 italic text-xs">
                                        No ledger transactions logged for this contractor.
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot x-show="selectedContractorGroup?.entries && selectedContractorGroup?.entries?.length > 0" class="bg-slate-50/80 border-t border-slate-200 text-xs font-bold">
                                <tr>
                                    <td colspan="3" class="px-4 py-2.5 text-slate-700 uppercase text-[10px] tracking-wider text-right">TOTAL FOR CONTRACTOR</td>
                                    <td class="px-4 py-2.5 text-right font-mono font-black text-blue-700 text-xs">
                                        <span class="cursor-help" :data-amt-words="Number(selectedContractorGroup?.netClaimed || 0)" x-text="'₹' + numberFormat(selectedContractorGroup?.netClaimed || 0)"></span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono font-black text-emerald-700 text-xs">
                                        <span class="cursor-help" :data-amt-words="Number(selectedContractorGroup?.paid || 0)" x-text="'₹' + numberFormat(selectedContractorGroup?.paid || 0)"></span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono font-black text-rose-700 text-xs">
                                        <span class="cursor-help" :data-amt-words="Math.abs(Number(selectedContractorGroup?.balance || 0))" x-text="'₹' + numberFormat(Math.abs(selectedContractorGroup?.balance || 0)) + ' CR'"></span>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

            </div>

            <!-- Sticky Modal Footer -->
            <div class="px-6 py-3 bg-white border-t border-slate-200/80 flex items-center justify-end shrink-0 shadow-2xs">
                <button type="button" @click="closeContractorModal()"
                        class="px-5 py-1.5 border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-bold rounded-xl transition uppercase flex items-center gap-1.5 cursor-pointer shadow-2xs">
                    <span>CLOSE</span>
                </button>
            </div>

        </div>
    </div>

    <!-- VIEW SINGLE TRANSACTION MODAL -->
    <div x-cloak x-show="viewModalOpen" class="fixed inset-0 !m-0 top-0 left-0 right-0 bottom-0 z-[110] overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 print:hidden"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 backdrop-blur-none"
         x-transition:enter-end="opacity-100 backdrop-blur-xs"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 backdrop-blur-xs"
         x-transition:leave-end="opacity-0 backdrop-blur-none">
        
        <div class="relative w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden transform transition-all border-0 ring-0 outline-none flex flex-col max-h-[90vh] my-auto bg-slate-50" 
             @click.away="viewModalOpen = false"
             x-show="viewModalOpen"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-8 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-8 scale-95">
            
            <!-- Header -->
            <div class="relative overflow-hidden rounded-t-2xl bg-gradient-to-br from-slate-900 to-slate-800 px-5 sm:px-6 py-3.5 sm:py-4 flex-shrink-0 border-b border-amber-500/20">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-bold uppercase tracking-widest mb-0.5">
                            Transaction Record
                        </p>
                        <h2 class="text-base sm:text-lg font-extrabold text-white tracking-tight flex items-center gap-2">
                            <span x-text="selectedLedgerEntry?.ref_no || 'N/A'"></span>
                            <span x-show="selectedLedgerEntry?.type === 'CLAIM'" class="px-2 py-0.5 rounded-md text-[9px] font-black bg-[#a38c29]/20 text-[#a38c29] uppercase border border-[#a38c29]/30 tracking-wider">Claim</span>
                            <span x-show="selectedLedgerEntry?.type === 'DISBURSEMENT'" class="px-2 py-0.5 rounded-md text-[9px] font-black bg-emerald-500/20 text-emerald-400 uppercase border border-emerald-500/30 tracking-wider">Release</span>
                        </h2>
                    </div>
                    <button type="button" @click="viewModalOpen = false" class="text-slate-400 hover:text-white transition cursor-pointer p-1 rounded-lg hover:bg-white/10">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <!-- Body -->
            <div class="p-4 sm:p-5 flex flex-col gap-3 overflow-y-auto custom-scrollbar flex-1 bg-white">
                
                <!-- General Information Card -->
                <div class="border border-slate-200/90 rounded-xl overflow-hidden shadow-2xs">
                    <div class="bg-slate-50 px-3.5 py-2.5 border-b border-slate-200/80">
                        <span class="text-[10px] font-extrabold text-slate-600 uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5m3 0h1m-1-4h.01M9 16h.01M9 12h.01M13 12h.01M13 16h.01M17 12h.01M17 16h.01"/></svg>
                            Contract & Project Entity
                        </span>
                    </div>
                    <div class="p-3.5 bg-white grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-4">
                        <div>
                            <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Contractor Name</span>
                            <span class="text-xs sm:text-sm font-black text-slate-900 block" x-text="selectedLedgerEntry?.contractor_name"></span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Project & Unit</span>
                            <span class="text-xs font-bold text-slate-700 block">
                                <span x-text="selectedLedgerEntry?.project_name"></span>
                                <span x-show="selectedLedgerEntry?.unit_name" class="inline-block ml-1.5 px-2 py-0.5 bg-white text-slate-600 rounded text-[9px] font-black border border-slate-200" x-text="'Unit: ' + selectedLedgerEntry?.unit_name"></span>
                            </span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Transaction Date</span>
                            <span class="text-xs font-mono font-bold text-slate-800" x-text="selectedLedgerEntry?.date_formatted"></span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Narration / Description</span>
                            <span class="text-xs font-medium text-slate-700 leading-relaxed block" x-text="selectedLedgerEntry?.particulars"></span>
                        </div>
                    </div>
                </div>

                <!-- Financial Breakdown Card -->
                <div class="border border-[#a38c29]/30 rounded-xl overflow-hidden shadow-2xs mt-2">
                    <div class="bg-amber-50/50 px-3.5 py-2.5 flex items-center justify-between border-b border-[#a38c29]/20">
                        <span class="text-[10px] font-extrabold text-[#8a7522] uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            Financial Breakdown
                        </span>
                    </div>
                    <div class="p-3 bg-white grid grid-cols-1 gap-3" :class="selectedLedgerEntry?.type === 'CLAIM' ? 'sm:grid-cols-2' : ''">
                        
                        <!-- Box 1: Claim Details (Only show if CLAIM) -->
                        <template x-if="selectedLedgerEntry?.type === 'CLAIM'">
                            <div class="border border-slate-200/90 rounded-lg p-2.5 bg-slate-50/30">
                                <h4 class="text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-2 border-b border-slate-100 pb-1.5">Claim Details</h4>
                                <div class="flex justify-between items-center mb-1.5">
                                    <span class="text-[10px] font-semibold text-slate-500">Gross Claim Amount:</span>
                                    <span class="text-xs font-mono font-black text-slate-800 cursor-help" :data-amt-words="Number(selectedLedgerEntry?.gross_amount || 0)" x-text="'₹ ' + numberFormat(selectedLedgerEntry?.gross_amount || 0)"></span>
                                </div>
                                <div class="flex justify-between items-center" x-show="selectedLedgerEntry?.correction_amount > 0">
                                    <span class="text-[10px] font-semibold text-slate-500">Deductions:</span>
                                    <span class="text-xs font-mono font-black text-rose-700 cursor-help" :data-amt-words="Number(selectedLedgerEntry?.correction_amount || 0)" x-text="'-₹ ' + numberFormat(selectedLedgerEntry?.correction_amount || 0)"></span>
                                </div>
                            </div>
                        </template>

                        <!-- Box 2/1: Final Action (Net Accrued or Payment Released) -->
                        <div class="border border-[#a38c29]/20 rounded-lg p-2.5 bg-[#faf8f0]">
                            <h4 class="text-[10px] font-bold text-[#8a7522] uppercase tracking-wider mb-2 border-b border-[#a38c29]/10 pb-1.5" x-text="selectedLedgerEntry?.type === 'CLAIM' ? 'Net Approved' : 'Payment Released'"></h4>
                            
                            <!-- If it's a claim -->
                            <template x-if="selectedLedgerEntry?.type === 'CLAIM'">
                                <div class="flex justify-between items-center h-[26px]">
                                    <span class="text-[10px] font-semibold text-slate-600">Net Claim Accrued:</span>
                                    <span class="text-sm font-mono font-black text-blue-800 cursor-help" :data-amt-words="Number(selectedLedgerEntry?.net_approved || 0)" x-text="'₹ ' + numberFormat(selectedLedgerEntry?.net_approved || 0)"></span>
                                </div>
                            </template>

                            <!-- If it's a payment -->
                            <template x-if="selectedLedgerEntry?.type === 'DISBURSEMENT'">
                                <div class="flex justify-between items-center h-[26px]">
                                    <span class="text-[10px] font-semibold text-slate-600">Amount Released:</span>
                                    <span class="text-sm font-mono font-black text-emerald-700 cursor-help" :data-amt-words="Number(selectedLedgerEntry?.paid_amount || 0)" x-text="'₹ ' + numberFormat(selectedLedgerEntry?.paid_amount || 0)"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Running Balance (Always Show at the bottom of Financial Breakdown) -->
                    <div class="bg-slate-50 px-3.5 py-3 border-t border-slate-200 flex justify-between items-center">
                        <span class="text-[10px] font-black text-slate-600 uppercase tracking-widest shrink-0">Resulting Balance</span>
                        <div class="flex items-center justify-end gap-2 shrink-0">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider border shrink-0 bg-white" :class="(selectedLedgerEntry?.running_balance || 0) > 0 ? 'text-rose-700 border-rose-200' : 'text-emerald-700 border-emerald-200'" x-text="(selectedLedgerEntry?.running_balance || 0) > 0 ? 'Payable (CR)' : 'Settled'"></span>
                            <div class="text-sm sm:text-base font-mono font-black whitespace-nowrap cursor-help" :data-amt-words="Math.abs(Number(selectedLedgerEntry?.running_balance || 0))" :class="(selectedLedgerEntry?.running_balance || 0) > 0 ? 'text-rose-700' : 'text-emerald-700'" x-text="'₹ ' + numberFormat(Math.abs(selectedLedgerEntry?.running_balance || 0))"></div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Footer -->
            <div class="px-6 sm:px-8 py-4 bg-white border-t border-slate-200/80 flex items-center justify-between shrink-0">
                <template x-if="selectedLedgerEntry?.type === 'DISBURSEMENT'">
                    <a :href="'{{ url('vouchers') }}/' + (selectedLedgerEntry?.voucher_id ? selectedLedgerEntry?.voucher_id : selectedLedgerEntry?.payment_id) + '/payment-voucher-print' + (selectedLedgerEntry?.voucher_id ? '' : '?type=ra_payment')" target="_blank"
                       class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-[#a38c29] transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        Print Payment Voucher
                    </a>
                </template>
                <template x-if="selectedLedgerEntry?.type === 'CLAIM'">
                    <a :href="'{{ url('vouchers') }}/' + (selectedLedgerEntry?.jv_id || selectedLedgerEntry?.voucher_id || selectedLedgerEntry?.ra_bill_id) + '/payment-voucher-print?type=' + ((selectedLedgerEntry?.jv_id || selectedLedgerEntry?.voucher_id) ? 'jv' : 'ra_bill')" target="_blank"
                       class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-[#a38c29] transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        Print Claim Voucher
                    </a>
                </template>
                <button type="button" @click="viewModalOpen = false" class="ml-auto px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold tracking-wider uppercase rounded-xl transition shadow-lg shadow-slate-900/20 active:scale-95">
                    Close
                </button>
            </div>
        </div>
    </div>

</div>

<script>
function raBillLedger() {
    return {
        ledgerSearchQuery: '',
        selectedLedgerContractorId: '',
        defaultProjectId: @json($defaultProjectId),
        selectedProjectId: @json($defaultProjectId),
        projectDropdownOpen: false,
        projectSearch: '',
        selectedFinancialYear: 'All',
        isLoading: false,
        _loadingTimer: null,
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
        allLedgerEntries: @json($normalizedLedgerEntries),
        contractorsList: @json($contractors ?? []),
        projectsList: @json($filterProjects->map(fn($p) => ['id' => (string) $p->id, 'name' => $p->name, 'is_active' => (bool) $p->is_active])->values()),
        contractorLedgerSummaries: @json($contractorLedgerSummaries ?? []),
        viewModalOpen: false,
        selectedLedgerEntry: null,
        expandedContractor: null,
        contractorModalOpen: false,
        selectedContractorGroup: null,

        openContractorModal(group) {
            this.selectedContractorGroup = group;
            this.contractorModalOpen = true;
        },

        closeContractorModal() {
            this.contractorModalOpen = false;
            this.selectedContractorGroup = null;
        },

        openViewModal(entry) {
            this.selectedLedgerEntry = entry;
            this.viewModalOpen = true;
        },

        _isPrintingPdf: false,
        printLedger() {
            if (this._isPrintingPdf) return;
            this._isPrintingPdf = true;
            window.print();
            setTimeout(() => {
                this._isPrintingPdf = false;
            }, 1200);
        },

        exportToPdf() {
            try {
                const groups = this.groupedLedger();
                const totals = this.getLedgerTotals();

                const rows = [];
                let dataTotalDebit = 0;
                let dataTotalCredit = 0;
                const entryProjects = [];

                groups.forEach(group => {
                    (group.entries || []).forEach(entry => {
                        const debitAmt = parseFloat(entry.net_approved) || 0;
                        const creditAmt = parseFloat(entry.paid_amount) || 0;
                        const balanceAmt = parseFloat(entry.running_balance) || 0;
                        dataTotalDebit += debitAmt;
                        dataTotalCredit += creditAmt;

                        if (entry.project_name) {
                            entryProjects.push(String(entry.project_name).trim());
                        }

                        let engineerOnly = '';
                        if (entry.engineer_name) {
                            const match = entry.engineer_name.match(/^([^(]+)/);
                            engineerOnly = match ? match[1].trim() : entry.engineer_name.trim();
                        } else if (entry.type === 'CLAIM' && entry.status === 'Verified') {
                            engineerOnly = 'Site Engineer';
                        }

                        rows.push({
                            date: String(entry.date_formatted || entry.date || '—'),
                            contractor: String(entry.contractor_name || group.contractor_name || '—'),
                            type: entry.type === 'CLAIM' ? 'Verified Claim' : 'Payment Released',
                            ref: String(entry.ref_no || '—'),
                            verified_engineer: engineerOnly || '—',
                            debit: debitAmt,
                            credit: creditAmt,
                            balance: balanceAmt
                        });
                    });
                });

                if (rows.length === 0) {
                    alert('No records available to export for the current filters.');
                    return;
                }

                const contractorTitle = (this.getSelectedContractorName() || '').trim();
                const isContractorFiltered = Boolean(this.selectedLedgerContractorId && contractorTitle && contractorTitle !== 'All Contractors');
                const projectTitle = (this.getSelectedProjectName() || '').trim();
                const isProjectFiltered = Boolean(this.selectedProjectId && projectTitle && projectTitle !== 'All Projects');

                const uniqueProjects = [...new Set(entryProjects.filter(Boolean))];
                const headerProjectName = isProjectFiltered
                    ? projectTitle
                    : (uniqueProjects.length === 1 ? uniqueProjects[0] : 'All Projects');

                const summaryDebit = totals.netClaimed > 0 ? totals.netClaimed : dataTotalDebit;
                const summaryCredit = totals.paid > 0 ? totals.paid : dataTotalCredit;
                const summaryBalance = (totals.netClaimed - totals.paid) || (dataTotalDebit - dataTotalCredit);

                const payload = {
                    filters: {
                        project_id: this.selectedProjectId || '',
                        project_name: headerProjectName,
                        contractor_id: this.selectedLedgerContractorId || '',
                        contractor_name: contractorTitle,
                        is_contractor_filtered: isContractorFiltered
                    },
                    rows: rows,
                    totals: {
                        debit: summaryDebit,
                        credit: summaryCredit,
                        balance: summaryBalance
                    }
                };

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route('expenses.ra-bills.ledger.export-pdf') }}';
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

        async exportToExcel() {
            if (typeof ExcelJS === 'undefined') {
                alert('Excel library is still loading. Please wait a few seconds and try again.');
                return;
            }

            try {
                const groups = this.groupedLedger();
                const totals = this.getLedgerTotals();

                // 1. Initialize Workbook & Worksheet
                const workbook = new ExcelJS.Workbook();
                workbook.creator = 'TABASCO ERP';
                workbook.created = new Date();

                const contractorTitle = (this.getSelectedContractorName() || '').trim();
                const isContractorFiltered = Boolean(this.selectedLedgerContractorId && contractorTitle && contractorTitle !== 'All Contractors');
                const projectTitle = (this.getSelectedProjectName() || '').trim();
                const isProjectFiltered = Boolean(this.selectedProjectId && projectTitle && projectTitle !== 'All Projects');

                let sheetName = 'Contractor Ledger';
                if (isContractorFiltered) {
                    sheetName = contractorTitle.replace(/[\\/?*[\]:]/g, '').trim().substring(0, 31) || 'Contractor Ledger';
                }

                const worksheet = workbook.addWorksheet(sheetName, {
                    views: [{ showGridLines: true }]
                });

                // 2. Active Contractor Name for Header
                let reportTitleText = 'TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD';
                if (isProjectFiltered) {
                    reportTitleText += ' - ' + projectTitle.toUpperCase();
                }
                if (isContractorFiltered) {
                    const cleanContractor = contractorTitle.toUpperCase();
                    if (!cleanContractor.includes('TABASCO HINDUSTAN INFRA DEVELOPERS')) {
                        reportTitleText += ' - ' + cleanContractor;
                    }
                    reportTitleText += ' - CONTRACTOR STATEMENT LEDGER';
                } else {
                    reportTitleText += ' - CONTRACTOR LEDGER REPORT';
                }

                // 3. Column Definitions (9 Columns)
                worksheet.columns = [
                    { key: 'sl', width: 9 },                 // A: SL NO
                    { key: 'date', width: 16 },               // B: DATE
                    { key: 'contractor', width: 32 },         // C: CONTRACTOR
                    { key: 'type', width: 20 },               // D: TRANSACTION TYPE
                    { key: 'ref', width: 22 },                // E: REF / VOUCHER NO.
                    { key: 'verified_engineer', width: 28 },  // F: VERIFIED ENGINEER
                    { key: 'debit', width: 22 },              // G: DEBIT / CLAIM (₹)
                    { key: 'credit', width: 22 },             // H: CREDIT / PAID (₹)
                    { key: 'balance', width: 22 }             // I: RUNNING BALANCE (₹)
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
                worksheet.mergeCells('A2:I2');
                const row2 = worksheet.getRow(2);
                row2.height = 36;
                const cellA2 = worksheet.getCell('A2');
                cellA2.value = reportTitleText;
                cellA2.font = { name: 'Calibri', size: 14, bold: true, color: { argb: 'FFFFFFFF' } };
                cellA2.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= 9; c++) {
                    worksheet.getCell(2, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                    worksheet.getCell(2, c).border = headerBorder;
                }

                // Row 3: Subtitle Banner (Cyan/Ocean Blue #007398)
                const nowStr = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' + new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
                worksheet.mergeCells('A3:I3');
                const row3 = worksheet.getRow(3);
                row3.height = 25;
                const cellA3 = worksheet.getCell('A3');
                if (isContractorFiltered) {
                    cellA3.value = `Contractor: ${contractorTitle} | Statement Ledger & Balance Register | Generated On: ${nowStr}`;
                } else {
                    cellA3.value = `Contractor Running Account Statement & Balance Register | Generated On: ${nowStr}`;
                }
                cellA3.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                cellA3.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= 9; c++) {
                    worksheet.getCell(3, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF007398' } };
                    worksheet.getCell(3, c).border = headerBorder;
                }

                // Row 4: Spacer
                worksheet.addRow([]);
                worksheet.getRow(4).height = 10;

                // Row 5: Table Header Row (Slate #34495E)
                const headerTitles = [
                    'SL NO',
                    'DATE',
                    'CONTRACTOR',
                    'TRANSACTION TYPE',
                    'REF / VOUCHER NO.',
                    'VERIFIED ENGINEER',
                    'DEBIT / CLAIM (₹)',
                    'CREDIT / PAID (₹)',
                    'RUNNING BALANCE (₹)'
                ];
                const row5 = worksheet.addRow(headerTitles);
                row5.height = 30;
                for (let c = 1; c <= 9; c++) {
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
                let slNo = 1;
                let dataTotalDebit = 0;
                let dataTotalCredit = 0;

                groups.forEach(group => {
                    (group.entries || []).forEach(entry => {
                        const rowNum = 6 + (slNo - 1);
                        const isEven = (slNo - 1) % 2 === 0;
                        const rowBg = isEven ? 'FFFFFFFF' : 'FFF0F8FF';

                        const debitAmt = parseFloat(entry.net_approved) || 0;
                        const creditAmt = parseFloat(entry.paid_amount) || 0;
                        const balanceAmt = parseFloat(entry.running_balance) || 0;
                        dataTotalDebit += debitAmt;
                        dataTotalCredit += creditAmt;

                        // Extract only engineer name (strip designation in parentheses if present)
                        let engineerOnly = '';
                        if (entry.engineer_name) {
                            const match = entry.engineer_name.match(/^([^(]+)/);
                            engineerOnly = match ? match[1].trim() : entry.engineer_name.trim();
                        } else if (entry.type === 'CLAIM' && entry.status === 'Verified') {
                            engineerOnly = 'Site Engineer';
                        }

                        worksheet.addRow([
                            slNo,
                            entry.date_formatted || entry.date || '',
                            entry.contractor_name || group.contractor_name || '',
                            entry.type === 'CLAIM' ? 'Verified Claim' : 'Payment Released',
                            entry.ref_no || '',
                            engineerOnly,
                            debitAmt,
                            creditAmt,
                            balanceAmt
                        ]);
                        worksheet.getRow(rowNum).height = 25;

                        for (let c = 1; c <= 9; c++) {
                            const cell = worksheet.getCell(rowNum, c);
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: rowBg } };
                            cell.border = thinBorder;
                            cell.font = {
                                name: 'Calibri',
                                size: 10,
                                bold: (c === 1 || c === 3 || c === 4 || c === 7 || c === 8 || c === 9),
                                color: { 
                                    argb: (c === 7 ? 'FF1E40AF' : (c === 8 ? 'FF047857' : (c === 9 ? 'FFB91C1C' : 'FF000000')))
                                }
                            };
                            cell.alignment = {
                                horizontal: 'center',
                                vertical: 'middle',
                                wrapText: true
                            };
                            if (c === 7 || c === 8 || c === 9) {
                                cell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                            }
                        }

                        slNo++;
                    });
                });

                // Total Summary Row
                const totalRowNum = 6 + (slNo - 1);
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

                // Total Debit Cell (Col G / 7)
                const debitCell = worksheet.getCell(totalRowNum, 7);
                debitCell.value = totals.netClaimed > 0 ? totals.netClaimed : dataTotalDebit;
                debitCell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                debitCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                debitCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                debitCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                debitCell.border = headerBorder;

                // Total Credit Cell (Col H / 8)
                const creditCell = worksheet.getCell(totalRowNum, 8);
                creditCell.value = totals.paid > 0 ? totals.paid : dataTotalCredit;
                creditCell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                creditCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                creditCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                creditCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                creditCell.border = headerBorder;

                // Total Balance Cell (Col I / 9)
                const balTotal = (totals.netClaimed - totals.paid) || (dataTotalDebit - dataTotalCredit);
                const balanceCell = worksheet.getCell(totalRowNum, 9);
                balanceCell.value = balTotal;
                balanceCell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                balanceCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                balanceCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                balanceCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                balanceCell.border = headerBorder;

                // Download XLSX
                const buffer = await workbook.xlsx.writeBuffer();
                const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                const url = window.URL.createObjectURL(blob);
                const anchor = document.createElement('a');
                anchor.href = url;
                let fileName = 'contractor-ledger-report.xlsx';
                if (isContractorFiltered) {
                    const safeContractor = contractorTitle.replace(/[/\\?%*:|"<>]/g, '').trim().replace(/\s+/g, '_');
                    fileName = `${safeContractor}_Ledger_Report.xlsx`;
                }
                anchor.download = fileName;
                anchor.click();
                window.URL.revokeObjectURL(url);
            } catch (err) {
                console.error('Export Excel Error:', err);
                alert('An error occurred during Excel export: ' + err.message);
            }
        },

        triggerLoadingEffect() {
            if (this._loadingTimer) clearTimeout(this._loadingTimer);
            this.isLoading = true;
            this._loadingTimer = setTimeout(() => {
                this.isLoading = false;
                this._loadingTimer = null;
            }, 220);
        },

        selectFinancialYear(fyVal) {
            this.selectedFinancialYear = fyVal;
            this.triggerLoadingEffect();
        },

        getSelectedFyName() {
            if (!this.selectedFinancialYear || this.selectedFinancialYear === 'All') return 'All FY';
            const found = this.financialYearsList.find(x => x.value === this.selectedFinancialYear);
            return found ? found.label : ('FY ' + this.selectedFinancialYear);
        },

        resetFilters() {
            this.selectedLedgerContractorId = '';
            this.selectedProjectId = this.defaultProjectId;
            this.projectDropdownOpen = false;
            this.projectSearch = '';
            this.selectedFinancialYear = 'All';
            this.ledgerSearchQuery = '';
            this.expandedContractor = null;
            this.triggerLoadingEffect();
        },

        selectProject(projId) {
            this.selectedProjectId = (projId !== '' && projId !== null && projId !== undefined) ? String(projId) : '';
            this.projectDropdownOpen = false;
            this.projectSearch = '';
            this.expandedContractor = null;
            this.triggerLoadingEffect();
        },

        getSelectedProjectName() {
            if (!this.selectedProjectId) return 'All Projects';
            const p = (this.projectsList || []).find(x => String(x.id) === String(this.selectedProjectId));
            return p ? p.name : 'All Projects';
        },

        getFilteredProjectsList(search = '') {
            const list = this.projectsList || [];
            if (!search) return list;
            const q = search.toLowerCase().trim();
            return list.filter(p => (p.name || '').toLowerCase().includes(q));
        },

        getSelectedContractorName() {
            if (!this.selectedLedgerContractorId) return 'All Contractors';
            const c = this.contractorsList.find(x => x.id == this.selectedLedgerContractorId);
            return c ? c.name : 'All Contractors';
        },

        getFilteredContractorsList(search = '') {
            if (!search) return this.contractorsList;
            const q = search.toLowerCase().trim();
            return this.contractorsList.filter(c => (c.name || '').toLowerCase().includes(q));
        },

        filteredLedgerEntries() {
            let entries = this.allLedgerEntries;
            if (this.selectedProjectId) {
                const projObj = (this.projectsList || []).find(x => String(x.id) === String(this.selectedProjectId));
                const targetName = projObj ? (projObj.name || '').trim().toLowerCase() : '';
                entries = entries.filter(e => {
                    if (e.project_id !== undefined && e.project_id !== null && String(e.project_id) !== '') {
                        return String(e.project_id) === String(this.selectedProjectId);
                    }
                    return targetName !== '' && (e.project_name || '').trim().toLowerCase() === targetName;
                });
            }
            if (this.selectedLedgerContractorId) {
                entries = entries.filter(e => e.contractor_id == this.selectedLedgerContractorId);
            }
            if (this.selectedFinancialYear && this.selectedFinancialYear !== 'All') {
                const fyObj = this.financialYearsList.find(x => x.value === this.selectedFinancialYear);
                if (fyObj) {
                    entries = entries.filter(e => e.date && e.date >= fyObj.from && e.date <= fyObj.to);
                }
            }
            if (this.ledgerSearchQuery) {
                const q = this.ledgerSearchQuery.toLowerCase().trim();
                entries = entries.filter(e =>
                    (e.contractor_name && e.contractor_name.toLowerCase().includes(q)) ||
                    (e.project_name && e.project_name.toLowerCase().includes(q)) ||
                    (e.unit_name && e.unit_name.toLowerCase().includes(q)) ||
                    (e.particulars && e.particulars.toLowerCase().includes(q)) ||
                    (e.engineer_name && e.engineer_name.toLowerCase().includes(q)) ||
                    (e.ra_bill_number && e.ra_bill_number.toLowerCase().includes(q)) ||
                    (e.ref_no && e.ref_no.toLowerCase().includes(q))
                );
            }
            return entries;
        },

        groupedLedger() {
            const entries = this.filteredLedgerEntries();
            const groupsMap = {};
            
            entries.forEach(entry => {
                if (!groupsMap[entry.contractor_id]) {
                    const cInfo = (this.contractorLedgerSummaries || []).find(c => c.id == entry.contractor_id) || 
                                  (this.contractorsList || []).find(c => c.id == entry.contractor_id) || {};
                    groupsMap[entry.contractor_id] = {
                        contractor_id: entry.contractor_id,
                        contractor_name: entry.contractor_name,
                        contractor_info: cInfo,
                        entries: [],
                        totalGross: 0,
                        totalCorrections: 0,
                        netClaimed: 0,
                        paid: 0,
                        balance: 0
                    };
                }
                groupsMap[entry.contractor_id].entries.push(entry);
                groupsMap[entry.contractor_id].totalGross += parseFloat(entry.gross_amount) || 0;
                groupsMap[entry.contractor_id].totalCorrections += parseFloat(entry.correction_amount) || 0;
                groupsMap[entry.contractor_id].netClaimed += parseFloat(entry.net_approved) || 0;
                groupsMap[entry.contractor_id].paid += parseFloat(entry.paid_amount) || 0;
            });

            // Calculate balance per contractor and running balance inside entries
            return Object.values(groupsMap).map(group => {
                group.balance = group.netClaimed - group.paid;
                let running_balance = 0;
                group.entries = group.entries.map(e => {
                    running_balance += (parseFloat(e.net_approved) || 0) - (parseFloat(e.paid_amount) || 0);
                    return {
                        ...e,
                        running_balance: running_balance
                    };
                });
                return group;
            });
        },

        getLedgerTotals() {
            const entries = this.filteredLedgerEntries();
            const gross = entries.reduce((acc, e) => acc + (parseFloat(e.gross_amount) || 0), 0);
            const corrections = entries.reduce((acc, e) => acc + (parseFloat(e.correction_amount) || 0), 0);
            const netClaimed = entries.reduce((acc, e) => acc + (parseFloat(e.net_approved) || 0), 0);
            const paid = entries.reduce((acc, e) => acc + (parseFloat(e.paid_amount) || 0), 0);
            return {
                gross: gross,
                corrections: corrections,
                netClaimed: netClaimed,
                paid: paid,
                balance: netClaimed - paid
            };
        },

        numberFormat(val) {
            return (Math.abs(parseFloat(val)) || 0).toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
    };
}

window.exportContractorLedgerExcel = function() {
    const el = document.querySelector('[x-data]');
    if (el && el._x_dataStack && el._x_dataStack[0] && typeof el._x_dataStack[0].exportToExcel === 'function') {
        el._x_dataStack[0].exportToExcel();
    }
};

window.exportContractorLedgerPdf = function() {
    const el = document.querySelector('[x-data]');
    if (el && el._x_dataStack && el._x_dataStack[0] && typeof el._x_dataStack[0].exportToPdf === 'function') {
        el._x_dataStack[0].exportToPdf();
    }
};
</script>
@include('partials.amount-words-tooltip')
@endsection
