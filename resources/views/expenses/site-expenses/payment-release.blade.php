@extends('layouts.erp')

@section('title', 'Site Expense Payment Release Desk')

@section('content')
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
    header, nav, aside, footer, button, select, input, .print\:hidden, [class*="nav"], [class*="sidebar"], .erp-filter-card {
        display: none !important;
    }
    .print\:block {
        display: block !important;
    }

    /* All 4 Metric Cards in a Single Row in PDF/Print */
    #dashboard-stats {
        display: grid !important;
        grid-template-columns: repeat(4, 1fr) !important;
        gap: 8px !important;
        margin-bottom: 12px !important;
        page-break-inside: avoid !important;
    }
    #dashboard-stats > div {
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
    #dashboard-stats .text-xl {
        font-size: 11pt !important;
        line-height: 1.2 !important;
    }
    #dashboard-stats .text-\[10px\] {
        font-size: 6.5pt !important;
        line-height: 1.1 !important;
    }
    #dashboard-stats .w-7.h-7 {
        width: 20px !important;
        height: 20px !important;
    }
    #dashboard-stats svg {
        width: 12px !important;
        height: 12px !important;
    }

    #table-container {
        border: none !important;
        box-shadow: none !important;
        border-radius: 0 !important;
    }

    /* Exact table and typography as in the actual page */
    table {
        width: 100% !important;
        max-width: 100% !important;
        table-layout: auto !important;
        border-collapse: collapse !important;
        font-size: 12px !important; /* matches text-xs on page */
    }
    thead {
        display: table-header-group !important;
    }
    thead th {
        font-size: 10px !important; /* matches text-[10px] */
        font-weight: 800 !important;
        padding: 8px 6px !important;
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
        font-size: 12px !important; /* matches text-xs font-semibold on page */
        padding: 8px 6px !important;
        border-bottom: 0.5pt solid #e2e8f0 !important;
        vertical-align: middle !important;
        line-height: 1.35 !important;
    }

    /* Keep font sizes of child elements identical to actual page */
    tbody tr td .text-\[14px\] {
        font-size: 14px !important; /* amounts */
        font-weight: 800 !important;
    }
    tbody tr td .text-xs {
        font-size: 12px !important;
    }
    tbody tr td .text-\[10px\] {
        font-size: 10px !important;
    }
    tbody tr td .text-\[9px\] {
        font-size: 9px !important;
    }
    tbody tr td .font-mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
    }

    /* Keep Voucher Number Badge readable */
    td button[title*="voucher"],
    td button[title*="Voucher"],
    td button:first-child {
        display: inline-block !important;
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
        padding: 2px 6px !important;
        border-radius: 4px !important;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
        font-size: 12px !important;
        font-weight: 800 !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: none !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Hide action column and non-essential buttons in print */
    th:last-child, td:last-child {
        display: none !important;
    }
    button[title*="Toggle Part-by-Part"] {
        display: none !important;
    }
}
</style>

<div x-data="siteExpensePaymentRelease()" class="space-y-6">

    {{-- ── EXECUTIVE PRINT HEADER (ONLY VISIBLE IN PRINT/PDF) ── --}}
    <div class="print-exec-header hidden print:block mb-5 border-b-2 border-[#a38c29] pb-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-black px-2.5 py-0.5 bg-[#a38c29] text-white rounded uppercase tracking-widest">TABASCO ERP</span>
                    <span class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">Treasury & Site Disbursements</span>
                </div>
                <h1 class="text-xl font-black text-slate-900 uppercase tracking-tight mt-1">TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD.</h1>
                <h2 class="text-xs font-bold text-[#a38c29] uppercase tracking-wider mt-0.5">SITE EXPENSE TREASURY PAYMENT RELEASE REGISTER</h2>
            </div>
            <div class="text-right text-[9.5px] text-slate-600 space-y-1">
                <div><span class="font-bold text-slate-400 uppercase">Run Date:</span> <span class="font-mono font-bold text-slate-800">{{ now()->format('d M Y, H:i') }}</span></div>
                <div><span class="font-bold text-slate-400 uppercase">Project:</span> <span class="font-bold text-slate-800" x-text="getProjectFilterLabel()">All Projects</span></div>
                <div><span class="font-bold text-slate-400 uppercase">Vendor/Payee:</span> <span class="font-bold text-[#a38c29]" x-text="getVendorFilterLabel()">All Vendors</span></div>
                <div><span class="font-bold text-slate-400 uppercase">Total Records:</span> <span class="font-mono font-bold text-slate-800">{{ $siteExpenses->total() }}</span></div>
            </div>
        </div>
    </div>

    <!-- ── TOP BREADCRUMB & HEADER BAR ── -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80">
        <div>
            <nav class="flex items-center gap-2 text-xs font-semibold text-slate-400 mb-1">
                <a href="/" class="hover:text-slate-600 transition">HOME</a>
                <span>›</span>
                <span>SITE EXPENSE MANAGEMENT</span>
                <span>›</span>
                <span class="text-[#a38c29] font-bold">SITE EXPENSE PAYMENT RELEASE</span>
            </nav>
            <h1 class="text-xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <svg class="w-6 h-6 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>Site Expense Treasury Payment Release Desk</span>
                <span class="text-xs bg-emerald-100 text-emerald-800 px-2.5 py-0.5 rounded-full font-bold">Disbursements & Payment Vouchers</span>
            </h1>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('site-expenses.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-2xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Back to Site Expenses</span>
            </a>
        </div>
    </div>

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
                @if(session('print_voucher_id'))
                    <a href="{{ url('/vouchers/' . session('print_voucher_id') . '/payment-voucher-print') }}" target="_blank"
                       class="ml-3 px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition inline-flex items-center gap-1 shadow-2xs">
                        <span>🖨 Open Printed Voucher</span>
                    </a>
                @endif
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:opacity-75">✕</button>
        </div>
    @endif

    <!-- ── EXECUTIVE TREASURY KPI METRICS BAR (MATCHING CONTRACTOR PAYMENT RELEASE STYLING) ── -->
    <div id="dashboard-stats" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Total Approved Site Expenses -->
        <div class="bg-white p-5 rounded-2xl border border-y border-r border-l-[6px] border-l-blue-500 border-slate-200/90 shadow-xs flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">TOTAL APPROVED SITE EXPENSES</span>
                <div class="w-7 h-7 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 transition-all duration-300 group-hover:bg-blue-500 group-hover:text-white shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div>
                <div class="text-xl font-mono font-black text-blue-900 tracking-tight group-hover:text-blue-800 transition-colors"><span class="inline-block cursor-help" data-amt-words="{{ (float) $totalApproved }}">₹{{ number_format((float) $totalApproved, 2) }}</span></div>
                <div class="text-[10px] text-blue-600 font-bold mt-1.5 pt-1.5 ">Total Approved Site Liability</div>
            </div>
        </div>

        <!-- Card 2: Total Disbursed (Paid) -->
        <div class="bg-white p-5 rounded-2xl border border-y border-r border-l-[6px] border-l-emerald-500 border-slate-200/90 shadow-xs flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">TOTAL DISBURSED (PAID)</span>
                <div class="w-7 h-7 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 transition-all duration-300 group-hover:bg-emerald-500 group-hover:text-white shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
            </div>
            <div>
                <div class="text-xl font-mono font-black text-emerald-800 tracking-tight group-hover:text-emerald-700 transition-colors"><span class="inline-block cursor-help" data-amt-words="{{ (float) $totalPaid }}">₹{{ number_format((float) $totalPaid, 2) }}</span></div>
                <div class="text-[10px] text-emerald-600 font-bold mt-1.5 pt-1.5 ">Corporate Treasury Outflows</div>
            </div>
        </div>

        <!-- Card 3: Pending Disbursement Balances -->
        <div class="bg-white p-5 rounded-2xl border border-y border-r border-l-[6px] border-l-rose-500 border-slate-200/90 shadow-xs flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">PENDING DISBURSEMENT BALANCES</span>
                <div class="w-7 h-7 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 transition-all duration-300 group-hover:bg-rose-500 group-hover:text-white shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div>
                <div class="text-xl font-mono font-black text-rose-800 tracking-tight group-hover:text-rose-700 transition-colors"><span class="inline-block cursor-help" data-amt-words="{{ (float) $totalBalance }}">₹{{ number_format((float) $totalBalance, 2) }}</span></div>
                <div class="text-[10px] text-rose-600 font-bold mt-1.5 pt-1.5 ">Outstanding Balance Remaining</div>
            </div>
        </div>

        <!-- Card 4: Ready For Payment -->
        <div class="bg-white p-5 rounded-2xl border border-y border-r border-l-[6px] border-l-slate-800 border-slate-200/90 shadow-xs flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">READY FOR PAYMENT</span>
                <div class="w-7 h-7 rounded-full bg-slate-100 flex items-center justify-center text-slate-800 transition-all duration-300 group-hover:bg-slate-800 group-hover:text-white shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
            </div>
            <div>
                <div class="text-xl font-mono font-black text-slate-900 tracking-tight group-hover:text-slate-800 transition-colors">{{ $readyCount }} Expenses</div>
                <div class="text-[10px] text-slate-400 font-bold mt-1.5 pt-1.5 ">Approved & Unpaid Vouchers</div>
            </div>
        </div>
    </div>

    <!-- ── ULTRA-CLEAN MODERN LIGHT SEARCH & FILTER PANEL ── -->
    <div class="erp-filter-card mb-6 relative">
        <form method="GET" action="{{ route('site-expenses.payment-release') }}" @submit.prevent="submitSearch" class="erp-filter-container">
            <input type="hidden" name="vendor_id" :value="filterVendorId">
            <input type="hidden" name="project_id" :value="filterProjectId">
            <input type="hidden" name="financial_year" :value="filterFinancialYear">
            <input type="hidden" name="category_code" :value="filterCategoryCode">
            <input type="hidden" name="payment_status" :value="filterPaymentStatus">

            <div class="erp-filter-grid-6">
                
                {{-- 1. Vendor / Payee Filter (Custom Gold Searchable Popover) --}}
                <div class="relative w-full" @click.outside="vendorFilterOpen = false">
                    <button type="button"
                            @click="vendorFilterOpen = !vendorFilterOpen; if(vendorFilterOpen) { projectFilterOpen = false; fyFilterOpen = false; categoryFilterOpen = false; statusFilterOpen = false; }"
                            class="erp-dropdown-trigger"
                            :class="vendorFilterOpen ? 'active' : ''">
                        <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                            <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            <span class="truncate text-xs font-bold"
                                  :class="filterVendorId ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                  x-text="getVendorFilterLabel()">All Vendors / Payees</span>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0 ml-2">
                            <template x-if="filterVendorId">
                                <span @click.stop="selectVendorFilter('')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </span>
                            </template>
                            <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="vendorFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </button>

                    {{-- Vendor Popover Menu --}}
                    <div x-show="vendorFilterOpen" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-1"
                         class="erp-dropdown-popover"
                         style="display: none;">
                        <div class="p-2 border-b border-slate-100 bg-slate-50/50">
                            <input type="text" x-model="vendorSearch" placeholder="Search Vendor..." class="w-full text-xs px-2.5 py-1.5 rounded-lg border border-slate-200 focus:outline-none focus:border-[#a38c29]">
                        </div>
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                            <div @click="selectVendorFilter('')"
                                 class="erp-dropdown-option"
                                 :class="!filterVendorId ? 'selected-all' : ''">
                                <span>All Vendors / Payees</span>
                            </div>
                            @foreach($vendors as $v)
                                <div x-show="!vendorSearch || '{{ strtolower(addslashes($v->name)) }}'.includes(vendorSearch.toLowerCase())"
                                     @click="selectVendorFilter('{{ $v->id }}')"
                                     class="erp-dropdown-option"
                                     :class="String(filterVendorId) === '{{ $v->id }}' ? 'selected' : ''">
                                    <span>{{ $v->name }}</span>
                                </div>
                            @endforeach
                            @foreach($payees as $p)
                                <div x-show="!vendorSearch || '{{ strtolower(addslashes($p->name)) }}'.includes(vendorSearch.toLowerCase())"
                                     @click="selectVendorFilter('{{ $p->id }}')"
                                     class="erp-dropdown-option"
                                     :class="String(filterVendorId) === '{{ $p->id }}' ? 'selected' : ''">
                                    <span>{{ $p->name }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- 2. Project Filter (Custom Gold Popover) --}}
                <div class="relative w-full" @click.outside="projectFilterOpen = false">
                    <button type="button"
                            @click="projectFilterOpen = !projectFilterOpen; if(projectFilterOpen) { vendorFilterOpen = false; fyFilterOpen = false; categoryFilterOpen = false; statusFilterOpen = false; }"
                            class="erp-dropdown-trigger"
                            :class="projectFilterOpen ? 'active' : ''">
                        <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                            <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <span class="truncate text-xs font-bold"
                                  :class="filterProjectId ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                  x-text="getProjectFilterLabel()">All Projects</span>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0 ml-2">
                            <template x-if="filterProjectId">
                                <span @click.stop="selectProjectFilter('')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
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
                            <div @click="selectProjectFilter('')"
                                 class="erp-dropdown-option"
                                 :class="!filterProjectId ? 'selected-all' : ''">
                                <span>All Projects</span>
                            </div>
                            @foreach($projects as $p)
                                <div @click="selectProjectFilter('{{ $p->id }}')"
                                     class="erp-dropdown-option"
                                     :class="String(filterProjectId) === '{{ $p->id }}' ? 'selected' : ''">
                                    <span>{{ $p->name }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- 3. Financial Year (FY) Filter Dropdown (Custom Gold Popover) --}}
                <div class="relative w-full" @click.outside="fyFilterOpen = false">
                    <button type="button"
                            @click="fyFilterOpen = !fyFilterOpen; if(fyFilterOpen) { vendorFilterOpen = false; projectFilterOpen = false; categoryFilterOpen = false; statusFilterOpen = false; }"
                            class="erp-dropdown-trigger"
                            :class="fyFilterOpen ? 'active' : ''">
                        <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                            <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span class="truncate text-xs font-bold"
                                  :class="(filterFinancialYear && filterFinancialYear !== 'All') ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                  x-text="getSelectedFyName()">All FY</span>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0 ml-2">
                            <template x-if="filterFinancialYear && filterFinancialYear !== 'All'">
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
                         class="erp-dropdown-popover min-w-[200px]"
                         style="display: none;">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-60">
                            <div @click="selectFinancialYear('All')"
                                 class="erp-dropdown-option"
                                 :class="(!filterFinancialYear || filterFinancialYear === 'All') ? 'selected-all' : ''">
                                <span>All Financial Years</span>
                            </div>
                            <template x-for="fy in financialYearsList" :key="fy.value">
                                <div @click="selectFinancialYear(fy.value)"
                                     class="erp-dropdown-option flex items-center justify-between"
                                     :class="filterFinancialYear === fy.value ? 'selected' : ''">
                                    <span x-text="fy.label"></span>
                                    <span x-show="fy.range" class="text-[10px] text-slate-400 font-mono ml-2" x-text="fy.range"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- 4. Category Filter (Custom Gold Popover) --}}
                <div class="relative w-full" @click.outside="categoryFilterOpen = false">
                    <button type="button"
                            @click="categoryFilterOpen = !categoryFilterOpen; if(categoryFilterOpen) { vendorFilterOpen = false; projectFilterOpen = false; fyFilterOpen = false; statusFilterOpen = false; }"
                            class="erp-dropdown-trigger"
                            :class="categoryFilterOpen ? 'active' : ''">
                        <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                            <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                            <span class="truncate text-xs font-bold"
                                  :class="filterCategoryCode ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                  x-text="getCategoryFilterLabel()">All Categories</span>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0 ml-2">
                            <template x-if="filterCategoryCode">
                                <span @click.stop="selectCategoryFilter('')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </span>
                            </template>
                            <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="categoryFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </button>

                    {{-- Category Popover Menu --}}
                    <div x-show="categoryFilterOpen" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-1"
                         class="erp-dropdown-popover"
                         style="display: none;">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                            <div @click="selectCategoryFilter('')"
                                 class="erp-dropdown-option"
                                 :class="!filterCategoryCode ? 'selected-all' : ''">
                                <span>All Categories</span>
                            </div>
                            @foreach($expenseCategories as $code => $name)
                                <div @click="selectCategoryFilter('{{ $code }}')"
                                     class="erp-dropdown-option"
                                     :class="filterCategoryCode === '{{ $code }}' ? 'selected' : ''">
                                    <span>{{ $name }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- 5. Status Filter (Custom Gold Popover) --}}
                <div class="relative w-full" @click.outside="statusFilterOpen = false">
                    <button type="button"
                            @click="statusFilterOpen = !statusFilterOpen; if(statusFilterOpen) { vendorFilterOpen = false; projectFilterOpen = false; fyFilterOpen = false; categoryFilterOpen = false; }"
                            class="erp-dropdown-trigger"
                            :class="statusFilterOpen ? 'active' : ''">
                        <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                            <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h10M7 12h10m-7 5h7"/>
                            </svg>
                            <span class="truncate text-xs font-bold"
                                  :class="filterPaymentStatus ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                  x-text="getStatusFilterLabel()">All Payment Statuses</span>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0 ml-2">
                            <template x-if="filterPaymentStatus">
                                <span @click.stop="selectStatusFilter('')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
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
                            <div @click="selectStatusFilter('')"
                                 class="erp-dropdown-option"
                                 :class="!filterPaymentStatus ? 'selected-all' : ''">
                                <span>All Payment Statuses</span>
                            </div>
                            <div @click="selectStatusFilter('pending_disbursement')"
                                 class="erp-dropdown-option"
                                 :class="filterPaymentStatus === 'pending_disbursement' ? 'selected' : ''">
                                <span>Pending Disbursement</span>
                            </div>
                            <div @click="selectStatusFilter('unpaid')"
                                 class="erp-dropdown-option"
                                 :class="filterPaymentStatus === 'unpaid' ? 'selected' : ''">
                                <span>Unpaid</span>
                            </div>
                            <div @click="selectStatusFilter('partially_paid')"
                                 class="erp-dropdown-option"
                                 :class="filterPaymentStatus === 'partially_paid' ? 'selected' : ''">
                                <span>Partially Paid</span>
                            </div>
                            <div @click="selectStatusFilter('paid')"
                                 class="erp-dropdown-option"
                                 :class="filterPaymentStatus === 'paid' ? 'selected' : ''">
                                <span>Cleared</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                {{-- 5. Search Box --}}
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                        <svg class="w-4 h-4 text-[#a38c29] group-focus-within:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" name="search" x-model="searchQuery" @input.debounce.400ms="submitSearch" placeholder="Search Voucher #, Vendor..."
                           class="w-full pl-10 pr-10 erp-search-input">
                    <template x-if="searchQuery">
                        <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center">
                            <button type="button" @click="searchQuery = ''; submitSearch();"
                                   class="p-1 rounded-md bg-slate-200/70 hover:bg-rose-500 hover:text-white text-slate-600 transition cursor-pointer" title="Clear Search">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex gap-2">
                <button type="button" @click="resetFilters()"
                   class="inline-flex items-center justify-center gap-2 rounded-xl theme-btn px-5 h-[38px] text-xs font-extrabold flex-shrink-0 uppercase tracking-wider group active:scale-95 cursor-pointer whitespace-nowrap">
                    <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>RESET FILTERS</span>
                </button>
            </div>
        </form>
    </div>

    <!-- ── PAYMENT DISBURSAL DESK TABLE ── -->
    <div class="relative">
        {{-- Loading Spinner Overlay (Matching Trial Balance & Balance Sheet) --}}
        <div x-show="isLoading" x-cloak
             class="absolute inset-0 bg-white/70 backdrop-blur-[1px] flex items-center justify-center z-30 transition-opacity rounded-2xl print:hidden"
             style="display: none;">
            <div class="flex items-center gap-2.5 px-4 py-2.5 bg-slate-900/90 text-white rounded-xl shadow-xl text-xs font-bold">
                <svg class="animate-spin w-4 h-4 text-[#a38c29]" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Updating Payment Release Data...</span>
            </div>
        </div>

        <div id="table-container" class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3 bg-slate-50/50">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Site Expense Payment Release Register</span>
                <span class="text-[11px] bg-slate-200 text-slate-700 px-2.5 py-0.5 rounded-full font-bold">{{ $siteExpenses->total() }} Records</span>
            </div>

            {{-- Table Head Export Buttons (Export Excel & Export PDF) --}}
            <div class="flex items-center gap-2.5 print:hidden">
                <button type="button" @click.stop.prevent="exportToExcel()" 
                        class="h-[36px] px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold rounded-xl transition-all shadow hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer active:scale-[0.98]"
                        title="Export Filtered Payment Release Register to Excel">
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
            <table class="w-full text-left border-collapse">
                <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider sticky top-0 z-10 shadow-2xs">
                    <tr class="erp-table-header border-b border-slate-700 text-left">
                        <th class="px-3 py-3 border-r border-slate-600 text-left w-[130px]">VOUCHER NO</th>
                        <th class="px-3 py-3 border-r border-slate-600 text-left w-[180px]">PROJECT / FLOOR</th>
                        <th class="px-3 py-3 border-r border-slate-600 text-left w-[140px]">EXPENSE CATEGORY</th>
                        <th class="px-3 py-3 border-r border-slate-600 text-left w-[170px]">PAYEE / VENDOR</th>
                        <th class="px-3 py-3 border-r border-slate-600 text-left w-[120px]">NET APPROVED (₹)</th>
                        <th class="px-3 py-3 border-r border-slate-600 text-left text-emerald-100 w-[120px]">AMOUNT (₹)</th>
                        <th class="px-3 py-3 border-r border-slate-600 text-left text-rose-100 w-[120px]">BALANCE DUE (₹)</th>
                        <th class="px-3 py-3 border-r border-slate-600 text-left w-[110px]">STATUS</th>
                        <th class="px-3 py-3 text-center w-[140px]">ACTION</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                    @forelse($siteExpenses as $expense)
                        @php
                            $bal = (float) $expense->balance_amount;
                            $net = (float) $expense->net_amount;
                            $paid = (float) $expense->paid_amount;
                            $isCleared = ($bal <= 0.001);
                            $paymentsCount = $expense->payments->count();

                            $expenseData = [
                                'id' => $expense->id,
                                'voucher_number' => $expense->voucher_number,
                                'voucher_date' => $expense->voucher_date ? \Carbon\Carbon::parse($expense->voucher_date)->format('d-M-Y') : '—',
                                'project_name' => $expense->project->name ?? 'Global Project',
                                'floor_name' => $expense->floor->name ?? ($expense->tower_block_tag ?: 'General Site'),
                                'expense_category_name' => $expense->expense_category_name ?? '—',
                                'payee_display_name' => $expense->payee_display_name,
                                'payee_type_label' => $expense->vendor_id ? 'Registered Vendor' : ($expense->payee_type === 'registered' ? 'Registered Payee' : 'One-Time Payee'),
                                'vendor_phone' => $expense->vendor->phone ?? ($expense->payee->phone ?? ''),
                                'vendor_pan' => $expense->vendor->pan_number ?? ($expense->payee->pan_number ?? ''),
                                'vendor_gst' => $expense->vendor->gstin ?? ($expense->payee->gst_number ?? ''),
                                'gross_amount' => (float) $expense->gross_amount,
                                'gst_rate' => (float) $expense->gst_rate,
                                'total_gst_amount' => (float) ($expense->total_gst_amount ?: $expense->gst_amount),
                                'net_amount' => $net,
                                'paid_amount' => $paid,
                                'balance_amount' => $bal,
                                'status' => $isCleared ? 'Cleared' : ($paid > 0 ? 'Partially Paid' : 'Pending Release'),
                                'is_cleared' => $isCleared,
                                'payment_source_type' => $expense->payment_source_type ?? 'bank',
                                'payment_source_name' => $expense->payment_source_display_name,
                                'transaction_reference_no' => $expense->transaction_reference_no ?? '—',
                                'narration' => $expense->narration ?? '—',
                                'attachment_path' => $expense->attachment_path ? asset('storage/' . $expense->attachment_path) : null,
                                'attachment_name' => $expense->attachment_path ? basename($expense->attachment_path) : null,
                                'created_by_name' => $expense->creator->name ?? 'System',
                                'created_at' => $expense->created_at ? $expense->created_at->format('d-M-Y H:i') : null,
                                'vendor_id' => $expense->vendor_id ?? '',
                                'payee_id' => $expense->payee_id ?? '',
                                'casual_payee_name' => $expense->casual_payee_name ?? '',
                                'payments' => $expense->payments->map(function($p) {
                                    return [
                                        'id' => $p->id,
                                        'payment_date' => $p->payment_date ? \Carbon\Carbon::parse($p->payment_date)->format('d-M-Y') : '—',
                                        'paid_amount' => (float) $p->paid_amount,
                                        'payment_mode' => $p->payment_mode ?? '—',
                                        'payment_source' => $p->companyBankAccount ? ($p->companyBankAccount->bank_name . ' (' . substr((string)($p->companyBankAccount->account_number ?? ''), -4) . ')') : ($p->loan ? ($p->loan->lender_name) : ucfirst($p->payment_source_type ?? 'Bank')),
                                        'reference_no' => $p->reference_no ?? '—',
                                        'remarks' => $p->remarks ?? '—',
                                    ];
                                })->values()->toArray(),
                            ];
                        @endphp
                        <tbody x-data="{ showHistory: false }" class="border-b border-slate-100">
                            <tr class="hover:bg-slate-50 transition-colors">
                                <!-- Column 1: Voucher No + Date + Part-Paid Accordion Toggle -->
                                <td class="px-3 py-3 text-left align-middle border-r border-slate-200/50 bg-slate-50/50">
                                    <div class="flex flex-col gap-1 items-start">
                                        <button type="button" @click="openViewModal(@js($expenseData))" 
                                                class="inline-block px-2 py-0.5 bg-slate-200/80 hover:bg-[#a38c29]/20 hover:text-[#7a681d] text-slate-900 rounded font-mono font-extrabold text-xs whitespace-nowrap shadow-2xs transition cursor-pointer"
                                                title="Click to view voucher details">
                                            {{ $expense->voucher_number }}
                                        </button>
                                        <div class="text-[10px] text-slate-400 font-bold">{{ \Carbon\Carbon::parse($expense->voucher_date)->format('d/m/Y') }}</div>
                                        @if($paymentsCount > 0)
                                            <button type="button" @click="showHistory = !showHistory"
                                                    class="px-1.5 py-0.5 bg-[#a38c29]/15 hover:bg-[#a38c29]/30 text-[#7a681d] rounded font-black text-[10px] cursor-pointer inline-flex items-center gap-1 transition shadow-2xs border border-[#a38c29]/40"
                                                    title="Toggle Part-by-Part Payment History">
                                                <span x-text="showHistory ? '▲ Hide History' : '▼ ' + {{ $paymentsCount }} + ' Part Paid'"></span>
                                            </button>
                                        @endif
                                    </div>
                                </td>

                                <!-- Column 2: Project / Floor -->
                                <td class="px-3 py-3 align-middle">
                                    <div class="font-black text-slate-900 text-xs leading-tight">{{ $expense->project->name ?? 'Global Project' }}</div>
                                    <div class="text-[10px] text-slate-500 font-semibold mt-0.5 leading-tight">{{ $expense->floor->name ?? ($expense->tower_block_tag ?: 'General Site') }}</div>
                                </td>

                                <!-- Column 3: Expense Category -->
                                <td class="px-3 py-3 align-middle">
                                    <span class="inline-block px-2 py-0.5 rounded bg-slate-100 text-slate-800 text-[10px] font-bold border border-slate-200/60">
                                        {{ $expense->expense_category_name }}
                                    </span>
                                </td>

                                <!-- Column 4: Payee / Vendor -->
                                <td class="px-3 py-3 align-middle">
                                    <div class="font-black text-slate-900 text-xs leading-tight">{{ $expense->payee_display_name }}</div>
                                    <div class="text-[10px] text-slate-400 uppercase font-medium mt-0.5">
                                        {{ $expense->vendor_id ? 'Registered Vendor' : ($expense->payee_type === 'registered' ? 'Registered Payee' : 'One-Time Payee') }}
                                    </div>
                                </td>

                                <!-- Column 5: Net Approved (₹) -->
                                <td class="px-3 py-3 text-left font-mono font-black text-[14px] text-blue-900 bg-blue-50/30 align-middle">
                                    <span class="inline-block cursor-help" data-amt-words="{{ (float) $net }}">₹{{ number_format($net, 2) }}</span>
                                </td>

                                <!-- Column 6: Amount (₹) (Paid Amount) -->
                                <td class="px-3 py-3 text-left font-mono font-bold text-[14px] text-emerald-700 align-middle">
                                    <div><span class="inline-block cursor-help" data-amt-words="{{ (float) $paid }}">₹{{ number_format($paid, 2) }}</span></div>
                                    @if($paymentsCount > 0)
                                        <div class="text-[9px] text-[#7a681d] font-bold">{{ $paymentsCount }} Installment(s)</div>
                                    @endif
                                </td>

                                <!-- Column 7: Balance Due (₹) -->
                                <td class="px-3 py-3 text-left font-mono font-black text-[14px] align-middle {{ $isCleared ? 'text-slate-400' : 'text-rose-700' }}">
                                    <span class="inline-block cursor-help" data-amt-words="{{ (float) $bal }}">₹{{ number_format($bal, 2) }}</span>
                                </td>

                                <!-- Column 8: Status -->
                                <td class="px-3 py-3 text-left whitespace-nowrap align-middle">
                                    @if($isCleared)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-[#ECFDF3] text-[#065F46] border border-[#A7F3D0] inline-flex items-center gap-1 shadow-2xs uppercase tracking-wider">
                                            <svg class="w-2.5 h-2.5 text-[#087443]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            <span>CLEARED</span>
                                        </span>
                                    @elseif($paid > 0)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-blue-50 text-blue-800 border border-blue-200 inline-flex items-center gap-1 shadow-2xs uppercase tracking-wider">
                                            <span>PARTIALLY PAID</span>
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-50 text-amber-900 border border-amber-300 inline-flex items-center gap-1 shadow-2xs uppercase tracking-wider">
                                            <span>PENDING RELEASE</span>
                                        </span>
                                    @endif
                                </td>

                                <!-- Column 9: Action -->
                                <td class="px-3 py-3 text-center whitespace-nowrap align-middle">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <!-- View Details Modal Button -->
                                        <button type="button" @click="openViewModal(@js($expenseData))"
                                                class="w-7 h-7 inline-flex items-center justify-center bg-[#a38c29]/10 text-[#a38c29] hover:bg-[#a38c29] hover:text-white rounded-full transition-colors cursor-pointer group shadow-2xs"
                                                title="View Site Expense Details">
                                            <svg class="w-3.5 h-3.5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </button>

                                        @php
                                            $expensePayLocked = \App\Models\LockInPeriod::isDateLocked($expense->voucher_date, 'financial');
                                        @endphp
                                        @if($expensePayLocked && !$isCleared)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold" title="Locked under Lock In Period">🔒 Locked</span>
                                        @elseif(!$isCleared)
                                            <!-- Disburse Payment Button -->
                                            <button type="button" @click="openDisburseModal({
                                                        id: {{ $expense->id }},
                                                        voucher_number: '{{ addslashes($expense->voucher_number) }}',
                                                        payee_display_name: '{{ addslashes($expense->payee_display_name) }}',
                                                        net_amount: {{ (float) $expense->net_amount }},
                                                        paid_amount: {{ (float) $expense->paid_amount }},
                                                        balance_amount: {{ (float) $expense->balance_amount }},
                                                        payment_source_type: '{{ $expense->payment_source_type ?? 'bank' }}',
                                                        vendor_id: '{{ $expense->vendor_id ?? '' }}',
                                                        payee_id: '{{ $expense->payee_id ?? '' }}',
                                                        casual_payee_name: '{{ addslashes($expense->casual_payee_name ?? '') }}'
                                                    })"
                                                    class="w-7 h-7 inline-flex items-center justify-center bg-emerald-50 text-emerald-600 hover:bg-emerald-600 hover:text-white transition-colors cursor-pointer group shadow-2xs"
                                                    title="Disburse Payment">
                                                <svg class="w-3.5 h-3.5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                            </button>
                                        @else
                                            <span class="w-7 h-7 inline-flex items-center justify-center bg-[#ECFDF3] text-[#065F46] rounded-full shadow-2xs" title="Payment Fully Cleared">
                                                <svg class="w-3.5 h-3.5 text-[#087443]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>

                            <!-- Part-by-Part Payment History Expandable Accordion -->
                            @if($paymentsCount > 0)
                                <tr x-show="showHistory" x-cloak class="bg-amber-50/20 border-b border-[#a38c29]/30" x-transition.opacity>
                                    <td colspan="9" class="p-4">
                                        <div class="bg-white rounded-xl p-4 border border-[#a38c29]/30 shadow-sm space-y-3 text-left">
                                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                                <span class="text-xs font-black text-slate-900 uppercase tracking-wider flex items-center gap-1.5">
                                                    <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                                    <span>PART-BY-PART PAYMENT DISBURSEMENT HISTORY — VOUCHER #{{ $expense->voucher_number }}</span>
                                                </span>
                                                <span class="text-[10.5px] font-bold text-slate-600">Total Outflow Disbursed: <strong class="text-emerald-700 font-mono font-black text-xs inline-block cursor-help" data-amt-words="{{ (float) $paid }}">₹{{ number_format($paid, 2) }}</strong></span>
                                            </div>

                                            <div class="overflow-x-auto">
                                                <table class="w-full text-left border-collapse text-[10.5px]">
                                                    <thead class="erp-table-header text-white text-[9px] font-black uppercase tracking-wider border-b border-slate-700">
                                                        <tr class="erp-table-header text-left">
                                                            <th class="px-3 py-2 border-r border-slate-600">INSTALLMENT #</th>
                                                            <th class="px-3 py-2 border-r border-slate-600">DISBURSEMENT DATE</th>
                                                            <th class="px-3 py-2 border-r border-slate-600">CORPORATE BANK / LOAN ACCOUNT</th>
                                                            <th class="px-3 py-2 border-r border-slate-600">PAYMENT MODE & REF #</th>
                                                            <th class="px-3 py-2 border-r border-slate-600">REMARKS</th>
                                                            <th class="px-3 py-2 border-r border-slate-600 text-right text-emerald-100">DISBURSED AMOUNT (₹)</th>
                                                            <th class="px-3 py-2 text-right">ACTION</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-100 font-semibold text-slate-800">
                                                        @foreach($expense->payments as $index => $pay)
                                                            <tr class="hover:bg-amber-50/30">
                                                                <td class="px-3 py-2 font-black text-slate-800">
                                                                    <span class="px-2 py-0.5 bg-[#a38c29]/15 text-[#a38c29] rounded font-mono text-[9.5px] font-bold">Part {{ $index + 1 }}</span>
                                                                </td>
                                                                <td class="px-3 py-2 font-mono text-slate-900 font-bold">
                                                                    {{ $pay->payment_date ? \Carbon\Carbon::parse($pay->payment_date)->format('d/m/Y') : '—' }}
                                                                </td>
                                                                <td class="px-3 py-2">
                                                                    <div class="font-bold text-slate-900">
                                                                        {{ $pay->companyBankAccount ? $pay->companyBankAccount->bank_name : ($pay->loan ? $pay->loan->lender_name : 'Corporate Bank Account') }}
                                                                    </div>
                                                                    <div class="text-[9px] text-slate-500 font-mono">
                                                                        A/C: {{ $pay->companyBankAccount ? $pay->companyBankAccount->account_number : ($pay->loan ? $pay->loan->account_number : '—') }}
                                                                    </div>
                                                                </td>
                                                                <td class="px-3 py-2">
                                                                    @php
                                                                        $modeRaw = $pay->payment_mode ?? 'Bank Transfer';
                                                                        $modeLabel = str_replace('_', ' ', ucwords(strtolower($modeRaw), '_'));
                                                                    @endphp
                                                                    <span class="px-1.5 py-0.2 rounded bg-blue-100 text-blue-900 text-[8.5px] font-black uppercase">{{ $modeLabel }}</span>
                                                                    <span class="font-mono text-slate-700 font-bold ml-1">{{ $pay->reference_no ?: '—' }}</span>
                                                                </td>
                                                                <td class="px-3 py-2 text-slate-600 text-xs">
                                                                    {{ $pay->remarks ?: '—' }}
                                                                </td>
                                                                <td class="px-3 py-2 text-right font-mono font-black text-emerald-800 bg-emerald-50/30">
                                                                    <span class="inline-block cursor-help" data-amt-words="{{ (float) $pay->paid_amount }}">₹{{ number_format((float)$pay->paid_amount, 2) }}</span>
                                                                </td>
                                                                <td class="px-3 py-2 text-right">
                                                                    @if($pay->voucher_id)
                                                                        <a href="{{ url('/vouchers/' . $pay->voucher_id . '/payment-voucher-print') }}" target="_blank"
                                                                           class="px-2 py-0.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-[9px] font-bold inline-flex items-center gap-1 cursor-pointer shadow-2xs"
                                                                           title="Print Voucher for Part {{ $index + 1 }}">
                                                                            <span>🖨 Print Voucher</span>
                                                                        </a>
                                                                    @else
                                                                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[9px] font-bold border border-emerald-200">Disbursed</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    @empty
                        <tbody>
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-slate-400 italic font-medium">
                                    No Site Expenses found matching the criteria.
                                </td>
                            </tr>
                        </tbody>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($siteExpenses->hasPages())
            <div class="p-4 border-t border-slate-200 bg-slate-50/40">
                {{ $siteExpenses->links() }}
            </div>
        @endif
        <script type="application/json" id="payment-release-export-json">@json($exportExpenses ?? [])</script>
    </div>
    </div>

    <!-- ── MODAL: VIEW SITE EXPENSE DETAILS (COMPACT & FULLY VISIBLE) ── -->
    <div x-show="viewModalOpen" x-cloak class="fixed inset-0 !m-0 top-0 left-0 right-0 bottom-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
        <div class="relative w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden transform transition-all border-0 ring-0 outline-none flex flex-col my-auto bg-white max-h-[92vh]" @click.away="viewModalOpen = false">
            {{-- 1. Executive Header --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-5 sm:px-6 py-3.5 flex-shrink-0 border-b border-amber-500/20">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <div class="flex items-center gap-2 mb-0.5">
                            <span class="text-[#a38c29] text-[9.5px] font-black uppercase tracking-widest">
                                SITE EXPENSE DETAILS
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider border"
                                  :class="{
                                      'bg-[#ECFDF3] text-[#065F46] border-[#A7F3D0]': viewExpenseDetails?.status === 'Cleared',
                                      'bg-blue-50 text-blue-800 border-blue-200': viewExpenseDetails?.status === 'Partially Paid',
                                      'bg-amber-50 text-amber-900 border-amber-300': viewExpenseDetails?.status === 'Pending Release'
                                  }"
                                  x-text="viewExpenseDetails?.status"></span>
                        </div>
                        <h2 class="text-base sm:text-lg font-black text-white tracking-tight" x-text="'Voucher #' + (viewExpenseDetails?.voucher_number || '')"></h2>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="hidden sm:flex items-center gap-1.5 px-3 py-1 rounded-lg text-white/90 text-xs font-mono font-bold border border-white/10 bg-white/10">
                            <svg class="w-3.5 h-3.5 text-[#f3e5ab]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span x-text="viewExpenseDetails?.voucher_date || ''"></span>
                        </div>
                        <button type="button" @click="viewModalOpen = false" class="text-slate-400 hover:text-white transition cursor-pointer p-1 rounded-lg hover:bg-white/10">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            {{-- 2. Compact Body (Fits fully on screen) --}}
            <div class="p-4 sm:p-5 flex-1 overflow-y-auto space-y-3.5 bg-slate-50/50 text-xs">
                
                <!-- 2A. Three Top Financial Metric KPI Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <!-- Net Approved -->
                    <div class="bg-white rounded-xl p-3 border border-slate-200/90 shadow-2xs">
                        <div class="flex items-center justify-between text-slate-500 mb-0.5">
                            <span class="text-[9px] font-extrabold uppercase tracking-wider text-slate-600">NET APPROVED</span>
                            <span class="text-[9px] font-mono text-slate-400" x-text="'GST: ' + (viewExpenseDetails?.gst_rate || 0) + '%'"></span>
                        </div>
                        <span class="text-base sm:text-lg font-black font-mono text-blue-900 inline-block cursor-help leading-tight" :data-amt-words="Number(viewExpenseDetails?.net_amount || 0)" x-text="'₹ ' + numberFormat(viewExpenseDetails?.net_amount || 0)">₹ 0.00</span>
                        <div class="text-[9.5px] text-slate-500 font-medium mt-1 pt-1 border-t border-slate-100 flex justify-between">
                            <span>Gross: <strong class="font-mono text-slate-700 inline-block cursor-help" :data-amt-words="Number(viewExpenseDetails?.gross_amount || 0)" x-text="'₹ ' + numberFormat(viewExpenseDetails?.gross_amount || 0)"></strong></span>
                            <span>Tax: <strong class="font-mono text-slate-700 inline-block cursor-help" :data-amt-words="Number(viewExpenseDetails?.total_gst_amount || 0)" x-text="'₹ ' + numberFormat(viewExpenseDetails?.total_gst_amount || 0)"></strong></span>
                        </div>
                    </div>

                    <!-- Paid / Disbursed -->
                    <div class="bg-white rounded-xl p-3 border border-slate-200/90 shadow-2xs">
                        <div class="flex items-center justify-between text-slate-500 mb-0.5">
                            <span class="text-[9px] font-extrabold uppercase tracking-wider text-slate-600">PAID / DISBURSED</span>
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <span class="text-base sm:text-lg font-black font-mono text-emerald-700 inline-block cursor-help leading-tight" :data-amt-words="Number(viewExpenseDetails?.paid_amount || 0)" x-text="'₹ ' + numberFormat(viewExpenseDetails?.paid_amount || 0)">₹ 0.00</span>
                        <div class="text-[9.5px] text-emerald-700 font-bold mt-1 pt-1 border-t border-slate-100" x-text="(viewExpenseDetails?.payments ? viewExpenseDetails.payments.length : 0) + ' Payment Installment(s)'"></div>
                    </div>

                    <!-- Outstanding Balance Due -->
                    <div class="bg-white rounded-xl p-3 border border-slate-200/90 shadow-2xs">
                        <div class="flex items-center justify-between text-slate-500 mb-0.5">
                            <span class="text-[9px] font-extrabold uppercase tracking-wider" :class="viewExpenseDetails?.is_cleared ? 'text-slate-600' : 'text-rose-700'">BALANCE DUE</span>
                            <template x-if="viewExpenseDetails?.is_cleared">
                                <span class="text-[9px] font-bold text-emerald-600">CLEARED</span>
                            </template>
                        </div>
                        <span class="text-base sm:text-lg font-black font-mono inline-block cursor-help leading-tight"
                              :class="viewExpenseDetails?.is_cleared ? 'text-slate-400' : 'text-rose-700'"
                              :data-amt-words="Number(viewExpenseDetails?.balance_amount || 0)"
                              x-text="'₹ ' + numberFormat(viewExpenseDetails?.balance_amount || 0)">₹ 0.00</span>
                        <div class="text-[9.5px] font-semibold mt-1 pt-1 border-t border-slate-100"
                             :class="viewExpenseDetails?.is_cleared ? 'text-slate-400' : 'text-rose-600'"
                             x-text="viewExpenseDetails?.is_cleared ? 'Zero Outstanding' : 'Ready For Release'"></div>
                    </div>
                </div>

                <!-- 2B. Two Side-by-Side Information Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    
                    <!-- Left: Payee & Scope Details -->
                    <div class="bg-white rounded-xl p-3.5 border border-slate-200/90 shadow-2xs space-y-2.5">
                        <div class="flex items-center gap-1.5 border-b border-slate-100 pb-1.5 text-slate-700 font-extrabold text-[10px] uppercase tracking-wider">
                            <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>Payee &amp; Project Info</span>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-y-2 gap-x-3 text-xs">
                            <div>
                                <span class="block text-[9.5px] font-bold text-slate-400 uppercase">Payee / Vendor</span>
                                <span class="font-extrabold text-slate-900 block truncate" x-text="viewExpenseDetails?.payee_display_name"></span>
                                <span class="text-[9px] text-slate-400 block" x-text="viewExpenseDetails?.payee_type_label"></span>
                            </div>
                            <div>
                                <span class="block text-[9.5px] font-bold text-slate-400 uppercase">Project</span>
                                <span class="font-bold text-slate-800 block truncate" x-text="viewExpenseDetails?.project_name"></span>
                                <span class="text-[9.5px] text-slate-500 block truncate" x-text="viewExpenseDetails?.floor_name"></span>
                            </div>
                            <div>
                                <span class="block text-[9.5px] font-bold text-slate-400 uppercase">Expense Category</span>
                                <span class="inline-block px-2 py-0.5 bg-slate-100 text-slate-800 text-[10.5px] font-bold rounded border border-slate-200 truncate max-w-full" x-text="viewExpenseDetails?.expense_category_name"></span>
                            </div>
                            <div>
                                <span class="block text-[9.5px] font-bold text-slate-400 uppercase">Voucher Date</span>
                                <span class="font-mono font-bold text-slate-800 text-[11px]" x-text="viewExpenseDetails?.voucher_date"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Payment Source & Narration -->
                    <div class="bg-white rounded-xl p-3.5 border border-slate-200/90 shadow-2xs space-y-2.5">
                        <div class="flex items-center gap-1.5 border-b border-slate-100 pb-1.5 text-slate-700 font-extrabold text-[10px] uppercase tracking-wider">
                            <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            <span>Payment Source &amp; Purpose</span>
                        </div>

                        <div class="space-y-2 text-xs">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="block text-[9.5px] font-bold text-slate-400 uppercase">Payment Source</span>
                                    <span class="font-bold text-slate-800 text-[11px]" x-text="viewExpenseDetails?.payment_source_name || 'Bank Account'"></span>
                                </div>
                                <div class="text-right" x-show="viewExpenseDetails?.transaction_reference_no">
                                    <span class="block text-[9.5px] font-bold text-slate-400 uppercase">Ref No</span>
                                    <span class="font-mono text-slate-700 font-bold text-[11px]" x-text="viewExpenseDetails?.transaction_reference_no"></span>
                                </div>
                            </div>

                            <div>
                                <span class="block text-[9.5px] font-bold text-slate-400 uppercase mb-0.5">Narration / Purpose</span>
                                <p class="text-[11px] text-slate-700 bg-slate-50 p-2 rounded-lg border border-slate-200/70 font-medium leading-relaxed max-h-14 overflow-y-auto" x-text="viewExpenseDetails?.narration || 'No narration provided.'"></p>
                            </div>

                            <template x-if="viewExpenseDetails?.attachment_path">
                                <div class="pt-1 border-t border-slate-100 flex items-center justify-between">
                                    <span class="text-[9.5px] font-bold text-slate-400 uppercase">Bill Attachment</span>
                                    <a :href="viewExpenseDetails?.attachment_path" target="_blank"
                                       class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-[#8a7522] border border-[#a38c29]/30 rounded-lg text-[10.5px] font-bold transition">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                        <span class="truncate max-w-[180px]" x-text="viewExpenseDetails?.attachment_name || 'View Bill'"></span>
                                    </a>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

            </div>

            {{-- 3. Dedicated Fixed Footer (Always visible, no scroll required) --}}
            <div class="px-5 sm:px-6 py-3 bg-slate-100 border-t border-slate-200 flex items-center justify-between flex-shrink-0">
                <div>
                    <template x-if="viewExpenseDetails && !viewExpenseDetails.is_cleared">
                        <button type="button" @click="viewModalOpen = false; openDisburseModal(viewExpenseDetails)"
                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold uppercase tracking-wider rounded-xl transition shadow-md shadow-emerald-600/20 cursor-pointer active:scale-95">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            <span>Disburse Payment</span>
                        </button>
                    </template>
                </div>
                <button type="button" @click="viewModalOpen = false" class="px-5 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-extrabold uppercase tracking-wider rounded-xl transition cursor-pointer">
                    CLOSE
                </button>
            </div>
        </div>
    </div>

    <!-- ── MODAL: STAGGERED DISBURSEMENT RELEASE (OPTIMIZED FOR LAPTOP & DESKTOP) ── -->
    <div x-show="disburseModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-slate-900 rounded-2xl max-w-4xl w-full shadow-2xl overflow-hidden my-auto flex flex-col max-h-[92vh] border-0 ring-0 outline-none" @click.away="disburseModalOpen = false">
            {{-- Dark Header --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-3.5 flex-shrink-0 border-b border-amber-500/20">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-semibold uppercase tracking-widest mb-0.5">Payment Disbursement</p>
                        <h2 class="text-base sm:text-lg font-extrabold text-white">Disburse Staggered Site Expense Payment</h2>
                    </div>
                    <button type="button" @click="disburseModalOpen = false" class="text-slate-400 hover:text-white transition cursor-pointer p-1 rounded-lg hover:bg-white/10">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <form :action="selectedExpense ? '{{ url('site-expenses') }}/' + selectedExpense.id + '/disburse' : '#'" method="POST" target="_blank" novalidate @submit="if(!validateDisburse()) { $event.preventDefault(); } else { disburseModalOpen = false; setTimeout(() => window.location.reload(), 1200); }" class="flex flex-col flex-1 overflow-hidden bg-white">
                @csrf

                <div class="p-5 space-y-3 overflow-y-auto flex-1" @scroll.passive="closeModalDropdowns()">
                    <!-- Summary Card -->
                    <div class="p-3 bg-slate-50 border border-slate-200/90 rounded-xl grid grid-cols-3 gap-3 text-center text-xs">
                        <div class="border-r border-slate-200/80 pr-2">
                            <span class="block text-[9.5px] font-bold text-slate-500 uppercase tracking-wider">VOUCHER NO.</span>
                            <span class="text-xs font-mono font-extrabold text-slate-900 mt-0.5 block" x-text="selectedExpense ? selectedExpense.voucher_number : ''"></span>
                        </div>
                        <div class="border-r border-slate-200/80 pr-2">
                            <span class="block text-[9.5px] font-bold text-slate-500 uppercase tracking-wider">NET APPROVED</span>
                            <span class="text-xs font-mono font-extrabold text-blue-900 mt-0.5 inline-block cursor-help" :data-amt-words="Number(selectedExpense?.net_amount || 0)" x-text="selectedExpense ? '₹' + numberFormat(selectedExpense.net_amount) : ''"></span>
                        </div>
                        <div>
                            <span class="block text-[9.5px] font-bold text-rose-700 uppercase tracking-wider">OUTSTANDING BAL.</span>
                            <span class="text-xs font-mono font-extrabold text-rose-700 mt-0.5 inline-block cursor-help" :data-amt-words="Number(selectedExpense?.balance_amount || 0)" x-text="selectedExpense ? '₹' + numberFormat(selectedExpense.balance_amount) : ''"></span>
                        </div>
                        
                    </div>

                    <div class="grid grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">DISBURSEMENT DATE <span class="text-rose-500 font-bold">*</span></label>
                            <input type="date" name="payment_date" x-model="disbursePaymentDate" required
                                   class="w-full px-3 py-2 border rounded-xl text-xs font-bold text-slate-900 focus:outline-none transition-all"
                                   :class="(hasAttemptedDisburseSubmit && !disbursePaymentDate) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'bg-slate-50 border-slate-200 focus:ring-2 focus:ring-emerald-500'">
                            <p x-show="hasAttemptedDisburseSubmit && !disbursePaymentDate" class="mt-1 text-[10px] font-bold text-rose-600">The disbursement date field is required.</p>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider">AMOUNT (₹) <span class="text-rose-500 font-bold">*</span></label>
                                <button type="button" 
                                        @click="disbursePaidAmount = selectedExpense ? selectedExpense.balance_amount : ''; $nextTick(() => { const el = $el.closest('form').querySelector('input[name=\'paid_amount\']'); if(el && window.updateAmountInWordsForInput) window.updateAmountInWordsForInput(el); })"
                                        class="text-[10px] font-bold text-[#a38c29] hover:underline cursor-pointer">
                                    Pay Full Balance
                                </button>
                            </div>
                            <input type="number" step="0.01" min="0.01" name="paid_amount" x-model="disbursePaidAmount" :max="selectedExpense ? selectedExpense.balance_amount : null" placeholder="Enter amount to pay (e.g. 50000)..." required
                                   oninput="window.updateAmountInWordsForInput && window.updateAmountInWordsForInput(this)"
                                   class="w-full px-3 py-2 border rounded-xl text-xs font-mono font-black text-slate-900 focus:outline-none transition-all shadow-2xs"
                                   :class="(hasAttemptedDisburseSubmit && (!disbursePaidAmount || parseFloat(disbursePaidAmount) <= 0 || (selectedExpense && parseFloat(disbursePaidAmount) > parseFloat(selectedExpense?.balance_amount || 0)))) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'bg-slate-50 hover:bg-white focus:bg-white border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'">
                            <p x-show="hasAttemptedDisburseSubmit && (!disbursePaidAmount || parseFloat(disbursePaidAmount) <= 0)" class="mt-1 text-[10px] font-bold text-rose-600">The amount field is required.</p>
                            <p x-show="selectedExpense && disbursePaidAmount && parseFloat(disbursePaidAmount) > parseFloat(selectedExpense.balance_amount)" class="mt-1 text-[10px] font-bold text-rose-600">Amount cannot exceed outstanding balance of ₹<span x-text="numberFormat(selectedExpense?.balance_amount || 0)"></span>.</p>
                            
                            {{-- Amount in Words Under Input Box --}}
                            <div class="amount-in-words-label text-[10px] text-amber-800 font-extrabold capitalize mt-1.5 px-2.5 py-1 rounded-lg bg-amber-50/90 border border-amber-200/80 tracking-wide transition-all leading-snug break-words block w-full shadow-xs"
                                 x-show="disbursePaidAmount && parseFloat(disbursePaidAmount) > 0"
                                 x-text="numberToWords(disbursePaidAmount)">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3.5">
                        <div class="relative" @click.outside="disburseSourceOpen = false">
                            <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">PAYMENT SOURCE <span class="text-rose-500 font-bold">*</span></label>
                            <input type="hidden" name="payment_source_type" :value="sourceType">
                            <button type="button"
                                    @click="bankOpen = false; disburseLoanOpen = false; disburseModeOpen = false; disburseSourceOpen = !disburseSourceOpen; if (disburseSourceOpen) { const trg = $el; $nextTick(() => { disburseSourcePopStyle = calcModalDropdownPos(trg, 150); }); }"
                                    class="erp-dropdown-trigger"
                                    :class="disburseSourceOpen ? 'active' : ''"
                                    style="height: auto; padding: 0.5rem 0.75rem; line-height: 1rem; font-size: 0.75rem; background-color: #f6f5f4;">
                                <span class="truncate font-bold text-slate-900" x-text="sourceType === 'loan' ? 'Project Bank Loan' : 'Company Bank Account'">Company Bank Account</span>
                                <svg class="w-4 h-4 text-[#a38c29] transition-transform duration-200 shrink-0 ml-1.5" :class="disburseSourceOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="disburseSourceOpen" x-cloak :style="disburseSourcePopStyle" class="erp-dropdown-popover" style="display: none;">
                                <div class="overflow-y-auto divide-y divide-slate-100">
                                    <div @click="sourceType = 'bank'; disburseSourceOpen = false;"
                                         class="erp-dropdown-option"
                                         :class="sourceType === 'bank' ? 'selected' : ''">
                                        <span>Company Bank Account</span>
                                    </div>
                                    <div @click="sourceType = 'loan'; disburseSourceOpen = false;"
                                         class="erp-dropdown-option"
                                         :class="sourceType === 'loan' ? 'selected' : ''">
                                        <span>Project Bank Loan</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div x-show="sourceType === 'bank'" class="relative" @click.outside="bankOpen = false">
                            <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">DISBURSE FROM BANK ACCOUNT <span class="text-rose-500 font-bold">*</span></label>
                            <input type="hidden" name="company_bank_account_id" :value="selectedBankId" :required="sourceType === 'bank'">

                            <!-- Trigger Button -->
                            <div @click="bankOpen = !bankOpen; if(bankOpen) $nextTick(() => $refs.payBankSearch?.focus())"
                                 class="w-full min-h-[38px] px-3 py-2 border rounded-xl text-xs font-bold text-slate-800 cursor-pointer flex items-center justify-between transition shadow-2xs"
                                 :class="(hasAttemptedDisburseSubmit && sourceType === 'bank' && !selectedBankId) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'bg-slate-50 hover:bg-white border-slate-200 hover:border-[#a38c29]/60'">
                                <template x-if="selectedAccount">
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="px-2 py-0.5 bg-[#a38c29]/15 text-[#8a7522] rounded-md font-bold text-[10px]" x-text="selectedAccount.bank_name"></span>
                                        <span class="font-bold text-slate-800 truncate" x-text="selectedAccount.account_name || selectedAccount.bank_name"></span>
                                        <span class="text-slate-500 text-[10px] font-mono shrink-0" x-text="'(A/C: ' + (selectedAccount.account_number || '—') + ')'"></span>
                                    </div>
                                </template>
                                <template x-if="!selectedAccount">
                                    <span class="text-slate-400 font-normal">Select Company Bank Account...</span>
                                </template>
                                <svg class="w-4 h-4 text-slate-400 transition-transform shrink-0 ml-1.5" :class="bankOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                            <p x-show="hasAttemptedDisburseSubmit && sourceType === 'bank' && !selectedBankId" class="mt-1 text-[10px] font-bold text-rose-600">The bank account field is required.</p>

                            {{-- Selected Bank Balance in Words Only --}}
                            <div class="mt-1.5 flex items-baseline justify-between gap-2 text-[11px]" x-show="selectedAccount">
                                <span class="text-slate-500 font-medium shrink-0">Selected Bank Balance:</span>
                                <span class="text-[10.5px] text-[#8a7522] italic font-semibold text-right leading-tight" 
                                      x-text="numberToWords(selectedAccount?.current_balance || 0)"></span>
                            </div>

                            <!-- Dropdown Search Menu -->
                            <div x-show="bankOpen" x-transition class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl overflow-hidden max-h-56 flex flex-col" style="display: none;">
                                <div class="p-2 border-b border-slate-100 bg-slate-50 sticky top-0 z-10">
                                    <div class="relative">
                                        <input type="text" x-ref="payBankSearch" x-model="bankSearch" placeholder="Search bank name, account no, branch..." class="w-full pl-7 pr-3 py-1 bg-white border border-slate-200 rounded-lg text-xs font-medium focus:outline-none focus:border-[#a38c29] focus:ring-1 focus:ring-[#a38c29]">
                                        <svg class="w-3 h-3 text-slate-400 absolute left-2 top-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    </div>
                                </div>
                                <div class="overflow-y-auto divide-y divide-slate-100">
                                    <template x-for="acc in filteredBankAccounts" :key="acc.id">
                                        <div @click="selectedBankId = acc.id; bankOpen = false; bankSearch = ''"
                                             class="px-3 py-2 hover:bg-[#a38c29]/10 cursor-pointer flex items-center justify-between text-xs transition-colors"
                                             :class="selectedBankId == acc.id ? 'bg-[#a38c29]/10 font-bold border-l-4 border-l-[#a38c29]' : ''">
                                            <div class="flex flex-col min-w-0 pr-2">
                                                <div class="flex items-center gap-1.5 truncate">
                                                    <span class="font-bold text-slate-900" x-text="acc.bank_name"></span>
                                                    <span class="text-slate-500 font-medium truncate" x-text="'— ' + (acc.account_name || 'Account')"></span>
                                                </div>
                                                <div class="text-[9px] text-slate-400 font-mono mt-0.5" x-text="'A/C: ' + (acc.account_number || '—') + (acc.branch_name ? ' • ' + acc.branch_name : '')"></div>
                                            </div>
                                            <div class="text-right font-mono shrink-0">
                                                <div class="text-[8px] text-slate-400 uppercase font-sans">Current Balance</div>
                                                <div class="font-bold text-slate-800 text-[11px] inline-block cursor-help" :data-amt-words="Number(acc.current_balance || 0)" x-text="'₹ ' + numberFormat(acc.current_balance || 0)"></div>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="filteredBankAccounts.length === 0">
                                        <div class="p-3 text-center text-xs text-slate-400 italic">No matching company bank accounts found.</div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div x-show="sourceType === 'loan'" style="display: none;" class="relative" @click.outside="disburseLoanOpen = false">
                            <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">SELECT PROJECT LOAN <span class="text-rose-500 font-bold">*</span></label>
                            <input type="hidden" name="loan_id" :value="selectedLoanId">
                            <button type="button"
                                    @click="disburseSourceOpen = false; bankOpen = false; disburseModeOpen = false; disburseLoanOpen = !disburseLoanOpen; if (disburseLoanOpen) { const trg = $el; $nextTick(() => { disburseLoanPopStyle = calcModalDropdownPos(trg, 220); }); }"
                                    class="erp-dropdown-trigger"
                                    :class="disburseLoanOpen ? 'active' : ''"
                                    :style="'height: auto; padding: 0.5rem 0.75rem; line-height: 1rem; font-size: 0.75rem; ' + ((hasAttemptedDisburseSubmit && sourceType === 'loan' && !selectedLoanId) ? 'background-color: rgba(255, 241, 242, 0.4); border-color: #f43f5e !important;' : 'background-color: #f6f5f4;')">
                                <span class="truncate font-bold"
                                      :class="selectedLoanId ? 'text-slate-900' : 'text-slate-400'"
                                      x-text="getDisburseLoanLabel(selectedLoanId)">Select Project Loan</span>
                                <svg class="w-4 h-4 text-[#a38c29] transition-transform duration-200 shrink-0 ml-1.5" :class="disburseLoanOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="disburseLoanOpen" x-cloak :style="disburseLoanPopStyle" class="erp-dropdown-popover" style="display: none;">
                                <div class="overflow-y-auto divide-y divide-slate-100">
                                    <div @click="selectedLoanId = ''; disburseLoanOpen = false;"
                                         class="erp-dropdown-option"
                                         :class="!selectedLoanId ? 'selected-all' : ''">
                                        <span>Select Project Loan</span>
                                    </div>
                                    <template x-for="loan in modalLoansList" :key="loan.id">
                                        <div @click="selectedLoanId = String(loan.id); disburseLoanOpen = false;"
                                             class="erp-dropdown-option"
                                             :class="String(selectedLoanId) === String(loan.id) ? 'selected' : ''">
                                            <span class="truncate" x-text="loan.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <p x-show="hasAttemptedDisburseSubmit && sourceType === 'loan' && !selectedLoanId" class="mt-1 text-[10px] font-bold text-rose-600">The loan account field is required.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3.5">
                        <div class="relative" @click.outside="disburseModeOpen = false">
                            <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">PAYMENT MODE <span class="text-rose-500 font-bold">*</span></label>
                            <input type="hidden" name="payment_mode" :value="disbursePaymentMode">
                            <button type="button"
                                    @click="disburseSourceOpen = false; bankOpen = false; disburseLoanOpen = false; disburseModeOpen = !disburseModeOpen; if (disburseModeOpen) { const trg = $el; $nextTick(() => { disburseModePopStyle = calcModalDropdownPos(trg, 210); }); }"
                                    class="erp-dropdown-trigger"
                                    :class="disburseModeOpen ? 'active' : ''"
                                    :style="'height: auto; padding: 0.5rem 0.75rem; line-height: 1rem; font-size: 0.75rem; ' + ((hasAttemptedDisburseSubmit && !disbursePaymentMode) ? 'background-color: rgba(255, 241, 242, 0.4); border-color: #f43f5e !important;' : 'background-color: #f6f5f4;')">
                                <span class="truncate font-bold"
                                      :class="disbursePaymentMode ? 'text-slate-900' : 'text-slate-400'"
                                      x-text="getDisburseModeLabel(disbursePaymentMode)">-- Select Mode --</span>
                                <svg class="w-4 h-4 text-[#a38c29] transition-transform duration-200 shrink-0 ml-1.5" :class="disburseModeOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="disburseModeOpen" x-cloak :style="disburseModePopStyle" class="erp-dropdown-popover" style="display: none;">
                                <div class="overflow-y-auto divide-y divide-slate-100">
                                    <template x-for="pm in modalPaymentModesList" :key="pm.code">
                                        <div @click="disbursePaymentMode = String(pm.code); disburseModeOpen = false;"
                                             class="erp-dropdown-option"
                                             :class="String(disbursePaymentMode) === String(pm.code) ? 'selected' : ''">
                                            <span class="truncate" x-text="pm.name"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <p x-show="hasAttemptedDisburseSubmit && !disbursePaymentMode" class="mt-1 text-[10px] font-bold text-rose-600">The payment mode field is required.</p>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider mb-1">REFERENCE NO (CHEQUE # / UTR #) <span class="text-rose-500 font-bold">*</span></label>
                            <input type="text" name="reference_no" x-model="disburseRefNo" @input="validateDisburseReference()" @blur="validateDisburseReference()" placeholder="e.g. UTR123456789 or Chq #000123" required
                                   class="w-full px-3 py-2 border rounded-xl text-xs font-bold text-slate-900 focus:outline-none transition-all shadow-2xs"
                                   :class="(disburseRefDuplicateError || (hasAttemptedDisburseSubmit && !disburseRefNo)) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'bg-slate-50 hover:bg-white focus:bg-white border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'">
                            <p x-show="disburseRefDuplicateError" x-text="disburseRefDuplicateError" class="mt-1 text-[10px] font-bold text-rose-600" style="display: none;"></p>
                            <p x-show="!disburseRefDuplicateError && hasAttemptedDisburseSubmit && !disburseRefNo" class="mt-1 text-[10px] font-bold text-rose-600">The reference number field is required.</p>
                        </div>
                    </div>

                    <!-- ── LIVE BANK BALANCE & EXPENSE OUTFLOW ANALYSIS STRIP (WHEN SOURCE IS BANK) ── -->
                    <div x-show="sourceType === 'bank'" class="p-3.5 bg-slate-50 border border-slate-200/90 rounded-2xl shadow-2xs space-y-2.5">
                        <div class="flex items-center justify-between border-b border-slate-200/80 pb-2.5">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                <span class="text-[10px] font-black uppercase tracking-wider text-slate-800">Bank Balance &amp; Expense Outflow Analysis</span>
                            </div>
                            <div>
                                <span x-show="isBankSufficient()" class="px-2.5 py-1 rounded-full text-[9.5px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300 inline-flex items-center gap-1 shadow-2xs">
                                    <svg class="w-3 h-3 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    <span>Sufficient Bank Balance</span>
                                </span>
                                <span x-show="!isBankSufficient()" class="px-2.5 py-1 rounded-full text-[9.5px] font-black bg-rose-100 text-rose-800 border border-rose-300 inline-flex items-center gap-1 shadow-2xs">
                                    <svg class="w-3 h-3 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span class="inline-block cursor-help" :data-amt-words="Number(getShortfall() || 0)">Insufficient Funds: ₹<span x-text="numberFormat(getShortfall())"></span></span>
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <!-- 1. Bank Account Balance & Post-Payment Balance -->
                            <div class="p-4 bg-white rounded-xl border border-slate-200/90 shadow-2xs flex flex-col justify-between hover:border-slate-300 transition-all">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="block text-[10px] font-black text-slate-500 uppercase tracking-wider">CURRENT BANK BALANCE</span>
                                    <div class="w-6 h-6 rounded-md bg-blue-50 text-blue-600 flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                    </div>
                                </div>
                                <div class="font-mono font-black text-slate-900 text-xl sm:text-2xl mt-0.5"><span class="inline-block cursor-help" :data-amt-words="Number(getBankBalance() || 0)" x-text="'₹ ' + numberFormat(getBankBalance())"></span></div>
                                
                                <div class="mt-3 pt-2.5 border-t border-slate-100 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-600">Post-Payment:</span>
                                        <strong class="font-mono font-black text-base sm:text-lg inline-block cursor-help" :class="getPostBankBalance() >= 0 ? 'text-emerald-700' : 'text-rose-600'" :data-amt-words="Number(getPostBankBalance() || 0)" x-text="'₹ ' + numberFormat(getPostBankBalance())"></strong>
                                    </div>
                                    <div class="flex items-center justify-between text-xs pt-1.5 border-t border-slate-50">
                                        <span class="text-slate-500 font-semibold">Bank:</span>
                                        <span class="font-black text-slate-900 text-xs sm:text-sm" x-text="getSelectedBankName()"></span>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. This Site Expense Remaining Balance -->
                            <div class="p-4 bg-white rounded-xl border border-slate-200/90 shadow-2xs flex flex-col justify-between hover:border-slate-300 transition-all">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="block text-[10px] font-black text-slate-500 uppercase tracking-wider">REMAINING VOUCHER BALANCE</span>
                                    <div class="w-6 h-6 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </div>
                                </div>
                                <div class="font-mono font-black text-xl sm:text-2xl mt-0.5" :class="getExpenseRemaining() == 0 ? 'text-emerald-700' : 'text-rose-700'"><span class="inline-block cursor-help" :data-amt-words="Number(getExpenseRemaining() || 0)" x-text="'₹ ' + numberFormat(getExpenseRemaining())"></span></div>
                                
                                <div class="mt-3 pt-2.5 border-t border-slate-100 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-600">Current Due:</span>
                                        <span class="font-mono font-black text-base sm:text-lg text-slate-800 inline-block cursor-help" :data-amt-words="Number(selectedExpense?.balance_amount || 0)" x-text="'₹ ' + numberFormat(selectedExpense ? selectedExpense.balance_amount : 0)"></span>
                                    </div>
                                    <div class="flex items-center justify-between text-xs pt-1.5 border-t border-slate-50">
                                        <span class="text-slate-500 font-semibold">Voucher:</span>
                                        <span class="font-mono font-black text-slate-900 text-xs sm:text-sm" x-text="selectedExpense ? selectedExpense.voucher_number : '-'"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">DISBURSEMENT REMARKS / AUDIT NOTES</label>
                        <textarea name="remarks" rows="2" placeholder="e.g. Disbursed against site material delivery inspection..."
                                  class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:ring-2 focus:ring-[#a38c29] focus:outline-none transition-all"></textarea>
                    </div>
                </div>

                <!-- Pinned Footer - Guaranteed Always Visible on All Laptops -->
                <div class="p-3.5 px-6 flex items-center justify-end gap-3 border-t border-slate-100 bg-slate-50 flex-shrink-0">
                    <button type="button" @click="disburseModalOpen = false" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-extrabold uppercase rounded-xl transition cursor-pointer">CANCEL</button>
                    <button type="submit" class="px-5 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-extrabold uppercase tracking-wider rounded-xl transition shadow-md shadow-[#a38c29]/20 border border-[#a38c29]/40 cursor-pointer">
                        RELEASE PAYMENT &amp; PRINT VOUCHER
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ── POPUP ERROR ALERT MODAL ── -->
    <div x-show="openErrorModal" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/75 backdrop-blur-sm flex items-center justify-center p-4"
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">
        <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl overflow-hidden border border-rose-200 p-6 text-center transform transition-all" @click.away="openErrorModal = false">
            <div class="w-14 h-14 rounded-2xl bg-rose-100 text-rose-600 mx-auto flex items-center justify-center mb-4 border border-rose-200 shadow-inner">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <p class="text-[#a38c29] text-[10px] font-black uppercase tracking-widest mb-1">TREASURY ALERT</p>
            <h3 class="text-base font-extrabold text-slate-900 uppercase tracking-wider mb-2">Disbursement Failed</h3>
            <div class="text-xs text-rose-800 font-bold bg-rose-50/90 p-4 rounded-2xl border border-rose-200/80 mb-5 text-center leading-relaxed shadow-xs">
                @if(session('error'))
                    <p>{{ session('error') }}</p>
                @endif
                @if($errors->any())
                    @foreach($errors->all() as $err)
                        <p>{{ $err }}</p>
                    @endforeach
                @endif
            </div>
            <button type="button" @click="openErrorModal = false"
                    class="w-full py-3 bg-slate-900 hover:bg-slate-800 text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-lg transition cursor-pointer">
                CLOSE ALERT &amp; SELECT VALID BANK
            </button>
        </div>
    </div>

</div>

@php
    $prLoansForJs = ($loans ?? collect([]))->map(function ($l) {
        return [
            'id' => (string) $l->id,
            'label' => $l->lender_name . ' — Loan A/C: ' . $l->account_number . ' (Outstanding: ₹' . number_format((float) $l->outstanding_balance, 2) . ')',
        ];
    })->values();

    $prPaymentModesForJs = collect($paymentModes ?? [])->map(function ($pm) {
        return [
            'code' => (string) (is_object($pm) ? ($pm->code ?? $pm->name) : $pm),
            'name' => (string) (is_object($pm) ? ($pm->name ?? $pm->code) : $pm),
        ];
    })->values();
@endphp
<script>
function siteExpensePaymentRelease() {
    const projectNames = @json($projects->pluck('name', 'id'));
    const vendorNames = @json($vendors->pluck('name', 'id'));
    const payeeNames = @json($payees->pluck('name', 'id'));
    const categoryNames = @json($expenseCategories);

    return {
        viewModalOpen: false,
        viewExpenseDetails: null,
        disburseModalOpen: false,
        openErrorModal: {{ ($errors->any() || session('error')) ? 'true' : 'false' }},
        selectedExpense: null,
        sourceType: 'bank',
        selectedBankId: '{{ $companyBankAccounts->first()?->id ?? "" }}',
        selectedLoanId: '',
        disbursePaidAmount: '',
        companyBankAccounts: @json($companyBankAccounts ?? []),
        payeeBalances: @json($payeeBalances ?? []),
        exportExpenses: @json($exportExpenses ?? []),
        _isPrintingPdf: false,
        bankOpen: false,
        bankSearch: '',
        modalLoansList: {{ Js::from($prLoansForJs) }},
        modalPaymentModesList: {{ Js::from($prPaymentModesForJs) }},
        disburseSourceOpen: false,
        disburseSourcePopStyle: '',
        disburseLoanOpen: false,
        disburseLoanPopStyle: '',
        disburseModeOpen: false,
        disburseModePopStyle: '',
        calcModalDropdownPos(el, maxH = 220) {
            if (!el) return '';
            const rect = el.getBoundingClientRect();
            const spaceBelow = Math.max(110, window.innerHeight - rect.bottom - 12);
            const height = Math.min(maxH, spaceBelow);
            return `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; right: auto; width: ${rect.width}px; max-height: ${height}px; margin-top: 0; z-index: 100005;`;
        },
        closeModalDropdowns() {
            this.disburseSourceOpen = false;
            this.bankOpen = false;
            this.disburseLoanOpen = false;
            this.disburseModeOpen = false;
        },
        getDisburseLoanLabel(id) {
            if (!id) return 'Select Project Loan';
            const found = this.modalLoansList.find(l => String(l.id) === String(id));
            return found ? found.label : 'Select Project Loan';
        },
        getDisburseModeLabel(code) {
            if (!code) return '-- Select Mode --';
            const found = this.modalPaymentModesList.find(m => String(m.code) === String(code));
            return found ? found.name : String(code);
        },
        
        filterVendorId: '{{ request('vendor_id', '') }}',
        filterProjectId: '{{ $selectedProjectId ?? "" }}',
        filterFinancialYear: '{{ $financialYear ?? request('financial_year', 'All') }}',
        filterCategoryCode: '{{ request('category_code', '') }}',
        filterPaymentStatus: '{{ request('payment_status', '') }}',
        searchQuery: '{{ request('search', '') }}',

        vendorFilterOpen: false,
        vendorSearch: '',
        projectFilterOpen: false,
        fyFilterOpen: false,
        categoryFilterOpen: false,
        statusFilterOpen: false,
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

        projectNames: projectNames,
        vendorNames: vendorNames,
        payeeNames: payeeNames,
        categoryNames: categoryNames,

        selectVendorFilter(id) {
            this.filterVendorId = id;
            this.vendorFilterOpen = false;
            this.$nextTick(() => this.submitSearch());
        },
        getVendorFilterLabel() {
            if (!this.filterVendorId) return 'All Vendors / Payees';
            return (this.vendorNames && this.vendorNames[this.filterVendorId]) || (this.payeeNames && this.payeeNames[this.filterVendorId]) || 'Vendor / Payee';
        },

        selectProjectFilter(id) {
            this.filterProjectId = id;
            this.projectFilterOpen = false;
            this.$nextTick(() => this.submitSearch());
        },
        getProjectFilterLabel() {
            if (!this.filterProjectId) return 'All Projects';
            return this.projectNames[this.filterProjectId] || 'Project';
        },

        selectFinancialYear(fyVal) {
            this.filterFinancialYear = fyVal;
            this.fyFilterOpen = false;
            this.$nextTick(() => this.submitSearch());
        },
        getSelectedFyName() {
            if (!this.filterFinancialYear || this.filterFinancialYear === 'All') return 'All FY';
            const found = this.financialYearsList.find(x => x.value === this.filterFinancialYear);
            return found ? found.label : ('FY ' + this.filterFinancialYear);
        },

        selectCategoryFilter(code) {
            this.filterCategoryCode = code;
            this.categoryFilterOpen = false;
            this.$nextTick(() => this.submitSearch());
        },
        getCategoryFilterLabel() {
            if (!this.filterCategoryCode) return 'All Categories';
            return (this.categoryNames && this.categoryNames[this.filterCategoryCode]) || 'Category';
        },

        selectStatusFilter(status) {
            this.filterPaymentStatus = status;
            this.statusFilterOpen = false;
            this.$nextTick(() => this.submitSearch());
        },
        getStatusFilterLabel() {
            if (this.filterPaymentStatus === 'pending_disbursement') return 'Pending Disbursement';
            if (this.filterPaymentStatus === 'unpaid') return 'Unpaid';
            if (this.filterPaymentStatus === 'partially_paid') return 'Partially Paid';
            if (this.filterPaymentStatus === 'paid') return 'Cleared';
            return 'All Payment Statuses';
        },

        resetFilters() {
            this.filterVendorId = '';
            this.filterProjectId = '{{ $defaultProjectId ?? "" }}';
            this.filterFinancialYear = 'All';
            this.filterCategoryCode = '';
            this.filterPaymentStatus = '';
            this.searchQuery = '';
            this.vendorFilterOpen = false;
            this.vendorSearch = '';
            this.projectFilterOpen = false;
            this.fyFilterOpen = false;
            this.categoryFilterOpen = false;
            this.statusFilterOpen = false;
            this.$nextTick(() => this.submitSearch());
        },

        init() {
            if (window.location.search) {
                window.history.replaceState({}, '', '{{ route('site-expenses.payment-release') }}');
            }
        },

        isLoading: false,
        hasAttemptedDisburseSubmit: false,
        disbursePaymentDate: '{{ date("Y-m-d") }}',
        disbursePaymentMode: '{!! isset($paymentModes[0]) ? (is_object($paymentModes[0]) ? ($paymentModes[0]->code ?? $paymentModes[0]->name) : $paymentModes[0]) : "" !!}',
        disburseRefNo: '',
        disburseRefDuplicateError: '',
        existingReferenceNos: @json($existingReferenceNos ?? []),

        async submitSearch(event) {
            this.isLoading = true;
            const form = (event && event.target) ? (event.target.closest('form') || document.querySelector('form[action="{{ route('site-expenses.payment-release') }}"]')) : document.querySelector('form[action="{{ route('site-expenses.payment-release') }}"]');
            const url = new URL(form.action);
            const searchParams = new URLSearchParams();

            if (this.filterVendorId) searchParams.append('vendor_id', this.filterVendorId);
            searchParams.append('project_id', this.filterProjectId || '');
            if (this.filterFinancialYear && this.filterFinancialYear !== 'All') searchParams.append('financial_year', this.filterFinancialYear);
            if (this.filterCategoryCode) searchParams.append('category_code', this.filterCategoryCode);
            if (this.filterPaymentStatus) searchParams.append('payment_status', this.filterPaymentStatus);
            if (this.searchQuery && this.searchQuery.trim()) searchParams.append('search', this.searchQuery.trim());

            url.search = searchParams.toString();

            try {
                const response = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const html = await response.text();
                
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                
                // Replace table container
                const newTable = doc.querySelector('#table-container'); 
                const currentTable = document.querySelector('#table-container');
                if (currentTable && newTable) {
                    currentTable.innerHTML = newTable.innerHTML;
                    if (window.Alpine) {
                        Alpine.initTree(currentTable);
                    }
                }

                // Refresh export JSON dataset from new response
                const newExportEl = doc.querySelector('#payment-release-export-json');
                if (newExportEl) {
                    try {
                        this.exportExpenses = JSON.parse(newExportEl.textContent || '[]');
                    } catch (e) {}
                }
                
                // Replace dashboard stats
                const newDashboard = doc.querySelector('#dashboard-stats');
                const currentDashboard = document.querySelector('#dashboard-stats');
                if (currentDashboard && newDashboard) {
                    currentDashboard.innerHTML = newDashboard.innerHTML;
                    if (window.Alpine) {
                        Alpine.initTree(currentDashboard);
                    }
                }

                // Keep URL clean without filter query string
                if (window.location.search) {
                    window.history.replaceState({}, '', '{{ route('site-expenses.payment-release') }}');
                }
            } catch (error) {
                console.error('Filter error', error);
            } finally {
                this.isLoading = false;
            }
        },

        validateDisburseReference() {
            const raw = String(this.disburseRefNo || '').trim();
            if (!raw) {
                this.disburseRefDuplicateError = '';
                return true;
            }
            const norm = raw.toLowerCase();
            if (Array.isArray(this.existingReferenceNos) && this.existingReferenceNos.some(r => String(r).toLowerCase() === norm)) {
                this.disburseRefDuplicateError = 'This reference number already exists.';
                return false;
            }
            this.disburseRefDuplicateError = '';
            return true;
        },

        validateDisburse() {
            this.hasAttemptedDisburseSubmit = true;
            const isRefUnique = this.validateDisburseReference();
            if (!this.disbursePaymentDate || !this.disbursePaidAmount || parseFloat(this.disbursePaidAmount) <= 0 || 
                (this.sourceType === 'bank' && !this.selectedBankId) || 
                (this.sourceType === 'loan' && !this.selectedLoanId) || 
                !this.disbursePaymentMode || !this.disburseRefNo || !isRefUnique) {
                return false;
            }
            if (this.selectedExpense && parseFloat(this.disbursePaidAmount) > parseFloat(this.selectedExpense.balance_amount)) {
                return false;
            }
            return true;
        },

        get selectedAccount() {
            if (!this.selectedBankId) return null;
            return this.companyBankAccounts.find(x => x.id == this.selectedBankId) || null;
        },

        get filteredBankAccounts() {
            if (!this.bankSearch) return this.companyBankAccounts;
            const q = this.bankSearch.toLowerCase().trim();
            return this.companyBankAccounts.filter(b => 
                (b.bank_name && b.bank_name.toLowerCase().includes(q)) ||
                (b.account_name && b.account_name.toLowerCase().includes(q)) ||
                (b.account_number && b.account_number.toLowerCase().includes(q)) ||
                (b.branch_name && b.branch_name.toLowerCase().includes(q))
            );
        },

        openViewModal(expense) {
            this.viewExpenseDetails = expense;
            this.viewModalOpen = true;
        },

        openDisburseModal(expense) {
            this.closeModalDropdowns();
            this.selectedExpense = expense;
            this.sourceType = expense.payment_source_type || 'bank';
            this.disbursePaidAmount = '';
            this.bankOpen = false;
            this.bankSearch = '';
            
            this.hasAttemptedDisburseSubmit = false;
            this.disbursePaymentDate = '{{ date("Y-m-d") }}';
            this.disbursePaymentMode = '{!! isset($paymentModes[0]) ? (is_object($paymentModes[0]) ? ($paymentModes[0]->code ?? $paymentModes[0]->name) : $paymentModes[0]) : "" !!}';
            this.disburseRefNo = '';
            this.disburseRefDuplicateError = '';
            this.selectedLoanId = '';
            
            if (!this.selectedBankId && this.companyBankAccounts.length > 0) {
                this.selectedBankId = this.companyBankAccounts[0].id;
            }
            this.disburseModalOpen = true;

            this.$nextTick(() => {
                const inputEl = document.querySelector('input[name="paid_amount"]');
                if (inputEl && window.updateAmountInWordsForInput) {
                    window.updateAmountInWordsForInput(inputEl);
                }
            });
        },

        numberToWords(val) {
            let num = parseFloat(val) || 0;
            if (num <= 0) return '';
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
            return res ? res + ' Only' : '';
        },

        getSelectedBankName() {
            if (!this.selectedBankId) return '-';
            const b = this.companyBankAccounts.find(x => x.id == this.selectedBankId);
            return b ? (b.bank_name || 'Bank Account') : '-';
        },

        getBankBalance() {
            if (!this.selectedBankId) return 0;
            const b = this.companyBankAccounts.find(x => x.id == this.selectedBankId);
            return b ? parseFloat(b.current_balance) || 0 : 0;
        },

        getPostBankBalance() {
            const current = this.getBankBalance();
            const paid = parseFloat(this.disbursePaidAmount) || 0;
            return current - paid;
        },

        isBankSufficient() {
            if (this.sourceType !== 'bank') return true;
            return this.getPostBankBalance() >= 0;
        },

        getShortfall() {
            const paid = parseFloat(this.disbursePaidAmount) || 0;
            const current = this.getBankBalance();
            return Math.max(0, paid - current);
        },

        getExpenseRemaining() {
            const expenseBal = parseFloat(this.selectedExpense?.balance_amount) || 0;
            const paid = parseFloat(this.disbursePaidAmount) || 0;
            return Math.max(0, expenseBal - paid);
        },

        getPayeeTotalDues() {
            if (!this.selectedExpense) return 0;
            const vId = this.selectedExpense.vendor_id;
            const pId = this.selectedExpense.payee_id;
            const cName = this.selectedExpense.casual_payee_name;

            if (this.payeeBalances) {
                const key = vId ? ('v_' + vId) : (pId ? ('p_' + pId) : ('c_' + cName));
                if (this.payeeBalances[key] !== undefined) {
                    return parseFloat(this.payeeBalances[key]) || 0;
                }
            }
            return parseFloat(this.selectedExpense.balance_amount) || 0;
        },

        getPayeePostDues() {
            const currentTotal = this.getPayeeTotalDues();
            const paid = parseFloat(this.disbursePaidAmount) || 0;
            return Math.max(0, currentTotal - paid);
        },

        numberFormat(val) {
            return (parseFloat(val) || 0).toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        },

        exportToPdf() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route('site-expenses.payment-release.export-pdf') }}';
            form.target = '_blank';
            form.style.display = 'none';

            const addField = (name, value) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value ?? '';
                form.appendChild(input);
            };

            addField('_token', document.getElementsByName('csrf-token')[0]?.getAttribute('content') || '{{ csrf_token() }}');
            addField('project_id', this.filterProjectId || '');
            if (this.filterFinancialYear && this.filterFinancialYear !== 'All') {
                addField('financial_year', this.filterFinancialYear);
            }
            if (this.filterVendorId) addField('vendor_id', this.filterVendorId);
            if (this.filterCategoryCode) addField('category_code', this.filterCategoryCode);
            if (this.filterPaymentStatus) addField('payment_status', this.filterPaymentStatus);
            if (this.searchQuery && this.searchQuery.trim()) addField('search', this.searchQuery.trim());

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        async exportToExcel() {
            if (typeof ExcelJS === 'undefined') {
                alert('Excel library is still loading. Please wait a few seconds and try again.');
                return;
            }

            try {
                const list = this.exportExpenses && this.exportExpenses.length > 0 ? this.exportExpenses : [];
                
                // 1. Initialize Workbook & Worksheet
                const workbook = new ExcelJS.Workbook();
                workbook.creator = 'TABASCO ERP';
                workbook.created = new Date();

                const worksheet = workbook.addWorksheet('Payment Release Report', {
                    views: [{ showGridLines: true }]
                });

                // 2. Active Project Name for Header
                let reportTitleText = 'TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD';
                const projName = (this.getProjectFilterLabel() || '').trim();
                if (projName && projName !== 'All Projects') {
                    const cleanProj = projName.toUpperCase();
                    if (!cleanProj.includes('TABASCO HINDUSTAN INFRA DEVELOPERS')) {
                        reportTitleText += ' - ' + cleanProj;
                    }
                }
                reportTitleText += ' - PAYMENT RELEASE REGISTER';

                // 3. Column Definitions (10 Columns: A to J)
                worksheet.columns = [
                    { key: 'sl', width: 9 },              // A: SL NO
                    { key: 'date', width: 16 },            // B: DATE
                    { key: 'voucher', width: 22 },         // C: VOUCHER NO.
                    { key: 'project', width: 32 },         // D: PROJECT / SITE
                    { key: 'category', width: 24 },        // E: EXPENSE CATEGORY
                    { key: 'payee', width: 28 },           // F: PAYEE / VENDOR
                    { key: 'net', width: 22 },             // G: NET APPROVED (₹)
                    { key: 'paid', width: 22 },            // H: PAID AMOUNT (₹)
                    { key: 'balance', width: 22 },         // I: BALANCE DUE (₹)
                    { key: 'status', width: 18 }           // J: STATUS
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
                const nowStr = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' + new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
                worksheet.mergeCells('A3:J3');
                const row3 = worksheet.getRow(3);
                row3.height = 25;
                const cellA3 = worksheet.getCell('A3');
                cellA3.value = `Site Expense Treasury Payment Release & Disbursement Register | Generated On: ${nowStr}`;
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
                    'DATE',
                    'VOUCHER NO.',
                    'PROJECT / SITE',
                    'EXPENSE CATEGORY',
                    'PAYEE / VENDOR',
                    'NET APPROVED (₹)',
                    'PAID AMOUNT (₹)',
                    'BALANCE DUE (₹)',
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
                let totalNet = 0;
                let totalPaid = 0;
                let totalBal = 0;
                let currentRowNum = 6;

                const subHeaderBorder = {
                    top: { style: 'thin', color: { argb: 'FF94A3B8' } },
                    left: { style: 'thin', color: { argb: 'FF94A3B8' } },
                    bottom: { style: 'thin', color: { argb: 'FF94A3B8' } },
                    right: { style: 'thin', color: { argb: 'FF94A3B8' } }
                };

                list.forEach((exp, idx) => {
                    const isEven = idx % 2 === 0;
                    const rowBg = isEven ? 'FFFFFFFF' : 'FFF0F8FF';

                    const net = parseFloat(exp.net_amount) || 0;
                    const paid = parseFloat(exp.paid_amount) || 0;
                    const bal = parseFloat(exp.balance_amount) || 0;
                    totalNet += net;
                    totalPaid += paid;
                    totalBal += bal;

                    const mainRowNum = currentRowNum++;
                    worksheet.addRow([
                        idx + 1,
                        exp.voucher_date || '',
                        exp.voucher_number || '',
                        exp.project_name || '',
                        exp.expense_category_name || '',
                        exp.payee_display_name || '',
                        net,
                        paid,
                        bal,
                        exp.status || ''
                    ]);
                    worksheet.getRow(mainRowNum).height = 25;

                    for (let c = 1; c <= 10; c++) {
                        const cell = worksheet.getCell(mainRowNum, c);
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: rowBg } };
                        cell.border = thinBorder;
                        cell.font = {
                            name: 'Calibri',
                            size: 10,
                            bold: (c === 1 || c === 3 || c === 7 || c === 8 || c === 9 || c === 10),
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

                    // Expanded Part: Detailed Statement of Amount Paid (Disbursement History)
                    const payments = (Array.isArray(exp.payments) && exp.payments.length > 0) ? exp.payments : null;
                    if (payments && payments.length > 0) {
                        // 1. Sub-banner: Statement Title
                        const bannerRowNum = currentRowNum++;
                        const totalDisbursedFormatted = paid.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        worksheet.addRow([
                            '', // Indent Col A
                            `↳ PART-BY-PART PAYMENT DISBURSEMENT HISTORY — VOUCHER #${exp.voucher_number || ''}  (Total Outflow Disbursed: ₹${totalDisbursedFormatted})`,
                            '', '', '', '', '', '', '', ''
                        ]);
                        worksheet.mergeCells(`B${bannerRowNum}:J${bannerRowNum}`);
                        const bannerRow = worksheet.getRow(bannerRowNum);
                        bannerRow.height = 22;
                        
                        const indentCell = worksheet.getCell(bannerRowNum, 1);
                        indentCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFDF8EE' } };
                        indentCell.border = thinBorder;

                        const bannerCell = worksheet.getCell(bannerRowNum, 2);
                        bannerCell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FF854D0E' } };
                        bannerCell.alignment = { horizontal: 'left', vertical: 'middle', indent: 1 };
                        for (let c = 2; c <= 10; c++) {
                            const cCell = worksheet.getCell(bannerRowNum, c);
                            cCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFDF8EE' } };
                            cCell.border = thinBorder;
                        }

                        // 2. Sub-table Headers
                        const subHeaderRowNum = currentRowNum++;
                        worksheet.addRow([
                            '', // A
                            'INSTALLMENT #',                  // B
                            'DISBURSEMENT DATE',              // C
                            'CORPORATE BANK / LOAN ACCOUNT',  // D
                            'PAYMENT MODE & REF #',           // E
                            'REMARKS',                        // F
                            'DISBURSED AMOUNT (₹)',           // G
                            'CUMULATIVE PAID (₹)',            // H
                            'BALANCE DUE (₹)',                // I
                            'STATUS'                          // J
                        ]);
                        const subHeaderRow = worksheet.getRow(subHeaderRowNum);
                        subHeaderRow.height = 20;

                        const subIndent = worksheet.getCell(subHeaderRowNum, 1);
                        subIndent.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
                        subIndent.border = thinBorder;

                        for (let c = 2; c <= 10; c++) {
                            const shCell = worksheet.getCell(subHeaderRowNum, c);
                            shCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF475569' } };
                            shCell.font = { name: 'Calibri', size: 9, bold: true, color: { argb: 'FFFFFFFF' } };
                            shCell.border = subHeaderBorder;
                            shCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                        }

                        // 3. Sub-table Payment Detail Rows
                        let runningPaid = 0;
                        payments.forEach((pItem, pIdx) => {
                            const payRowNum = currentRowNum++;
                            const pAmount = parseFloat(pItem.paid_amount) || 0;
                            runningPaid += pAmount;

                            let currentBal = Math.max(0, Math.round((net - runningPaid) * 100) / 100);
                            if (pIdx === payments.length - 1 && Math.abs(currentBal - bal) < 0.05) {
                                currentBal = bal;
                            }
                            const currentStatus = (currentBal <= 0.001) ? 'Cleared' : (runningPaid > 0 ? 'Partially Paid' : 'Pending Release');

                            worksheet.addRow([
                                '', // A: Indent
                                pItem.installment_no || `Part ${pIdx + 1}`, // B
                                pItem.payment_date || '—',                  // C
                                pItem.bank_loan_account || '—',             // D
                                pItem.payment_mode_ref || '—',              // E
                                pItem.remarks || '—',                       // F
                                pAmount,                                    // G: Disbursed Amount
                                runningPaid,                                // H: Cumulative Paid
                                currentBal,                                 // I: Balance Due
                                currentStatus                               // J: Status
                            ]);

                            const pRow = worksheet.getRow(payRowNum);
                            pRow.height = 20;

                            const pIndent = worksheet.getCell(payRowNum, 1);
                            pIndent.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
                            pIndent.border = thinBorder;

                            for (let c = 2; c <= 10; c++) {
                                const pCell = worksheet.getCell(payRowNum, c);
                                pCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFFFFFF' } };
                                pCell.border = thinBorder;
                                pCell.font = {
                                    name: 'Calibri',
                                    size: 9,
                                    bold: (c === 2 || c === 7 || c === 8 || c === 9 || c === 10),
                                    color: {
                                        argb: (c === 2 ? 'FFB45309' : (c === 7 ? 'FF047857' : (c === 8 ? 'FF047857' : (c === 9 ? 'FFB91C1C' : 'FF000000'))))
                                    }
                                };
                                pCell.alignment = {
                                    horizontal: (c === 4 ? 'left' : 'center'),
                                    vertical: 'middle',
                                    wrapText: true
                                };
                                if (c === 7 || c === 8 || c === 9) {
                                    pCell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                                }
                            }
                        });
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

                // Col G (7): Net Approved Total
                const netCell = worksheet.getCell(totalRowNum, 7);
                netCell.value = totalNet;
                netCell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                netCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                netCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                netCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                netCell.border = headerBorder;

                // Col H (8): Paid Amount Total
                const paidCell = worksheet.getCell(totalRowNum, 8);
                paidCell.value = totalPaid;
                paidCell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                paidCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                paidCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                paidCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                paidCell.border = headerBorder;

                // Col I (9): Balance Due Total
                const balCell = worksheet.getCell(totalRowNum, 9);
                balCell.value = totalBal;
                balCell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                balCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                balCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                balCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                balCell.border = headerBorder;

                // Col J (10): Status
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
                anchor.download = 'site-expense-payment-release-report.xlsx';
                anchor.click();
                window.URL.revokeObjectURL(url);
            } catch (err) {
                console.error('Export Excel Error:', err);
                alert('An error occurred during Excel export: ' + err.message);
            }
        }
    };
}

window.exportSiteExpenseReleasePdf = function() {
    const el = document.querySelector('[x-data]');
    if (el && el._x_dataStack && el._x_dataStack[0] && typeof el._x_dataStack[0].exportToPdf === 'function') {
        el._x_dataStack[0].exportToPdf();
    }
};

window.exportSiteExpenseReleaseExcel = function() {
    const el = document.querySelector('[x-data]');
    if (el && el._x_dataStack && el._x_dataStack[0] && typeof el._x_dataStack[0].exportToExcel === 'function') {
        el._x_dataStack[0].exportToExcel();
    }
};
</script>
@include('partials.amount-words-tooltip')
@endsection
