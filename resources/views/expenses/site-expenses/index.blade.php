@extends('layouts.erp')

@section('title', 'Site Expenses Dashboard')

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
    header, nav, aside, footer, button, select, input, .print\:hidden, [class*="nav"], [class*="sidebar"] {
        display: none !important;
    }
    .print\:block {
        display: block !important;
    }
    .max-w-\[1800px\], .max-w-\[1850px\], .overflow-x-auto {
        max-width: 100% !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        box-shadow: none !important;
        overflow: visible !important;
    }

    /* All 5 Metric Cards in a Single Row in PDF/Print */
    .site-expense-kpi-row {
        display: grid !important;
        grid-template-columns: repeat(5, 1fr) !important;
        gap: 8px !important;
        margin-bottom: 12px !important;
        page-break-inside: avoid !important;
    }
    .site-expense-kpi-row > div {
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
    .site-expense-kpi-row .text-xl {
        font-size: 11pt !important;
        line-height: 1.2 !important;
    }
    .site-expense-kpi-row .text-\[10px\] {
        font-size: 6.5pt !important;
        line-height: 1.1 !important;
    }
    .site-expense-kpi-row .w-7.h-7 {
        width: 20px !important;
        height: 20px !important;
    }
    .site-expense-kpi-row svg, 
    .site-expense-kpi-row i {
        width: 12px !important;
        height: 12px !important;
    }

    table {
        width: 100% !important;
        max-width: 100% !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        font-size: 7.2pt !important;
    }
    thead {
        display: table-header-group !important;
    }
    tr {
        page-break-inside: avoid !important;
    }
    th, td {
        padding: 5px 4px !important;
        word-break: break-word !important;
    }
    th {
        background-color: #534E47 !important;
        color: #ffffff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    td {
        border-bottom: 0.5pt solid #e2e8f0 !important;
    }
    th:last-child, td:last-child {
        display: none !important;
    }
}
</style>

@php
    $modalProjectsForJs = ($projects->isEmpty()
        ? collect([(object)['id' => 1, 'name' => 'Skyline Heights']])
        : $projects
    )->map(fn ($p) => ['id' => (string) $p->id, 'name' => (string) $p->name])->values();

    $modalCategoriesForJs = collect($expenseCategories ?? [])->map(function ($name, $code) {
        return ['code' => (string) $code, 'name' => (string) $name];
    })->values();

    $modalVendorsForJs = ($vendors ?? collect([]))->map(function ($v) {
        $label = $v->name . ' (' . $v->vendor_code . ')' . ($v->gstin ? ' • GST: ' . $v->gstin : '');
        return ['id' => (string) $v->id, 'label' => $label];
    })->values();

    $modalLoansForJs = ($loans ?? collect([]))->map(function ($l) {
        return [
            'id' => (string) $l->id,
            'label' => $l->lender_name . ' — Loan A/C: ' . $l->account_number . ' (Outstanding: ₹' . number_format((float) $l->outstanding_balance, 2) . ')',
        ];
    })->values();

    $modalPaymentModesForJs = collect($paymentModes ?? ['Cheque', 'RTGS', 'NEFT', 'IMPS', 'UPI', 'Cash', 'Net Banking'])
        ->map(function ($pm) {
            return [
                'code' => (string) (is_object($pm) ? ($pm->code ?? $pm->name) : $pm),
                'name' => (string) (is_object($pm) ? ($pm->name ?? $pm->code) : $pm),
            ];
        })->values();
@endphp

<div x-data="siteExpensesDashboard()" class="max-w-[1800px] mx-auto space-y-6 text-slate-800">

    {{-- ── EXECUTIVE PRINT HEADER (ONLY VISIBLE IN PRINT/PDF) ── --}}
    <div class="print-exec-header hidden print:block mb-5 border-b-2 border-[#a38c29] pb-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-black px-2.5 py-0.5 bg-[#a38c29] text-white rounded uppercase tracking-widest">TABASCO ERP</span>
                    <span class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">Site Expense Management</span>
                </div>
                <h1 class="text-xl font-black text-slate-900 uppercase tracking-tight mt-1">TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD.</h1>
                <h2 class="text-xs font-bold text-[#a38c29] uppercase tracking-wider mt-0.5">SITE EXPENSES REGISTER &amp; SUMMARY REPORT</h2>
            </div>
            <div class="text-right text-[9.5px] text-slate-600 space-y-1">
                <div><span class="font-bold text-slate-400 uppercase">Run Date:</span> <span class="font-mono font-bold text-slate-800">{{ now()->format('d M Y, H:i') }}</span></div>
                <div><span class="font-bold text-slate-400 uppercase">Project:</span> <span class="font-bold text-slate-800" x-text="getProjectFilterLabel()">All Projects</span></div>
                <div><span class="font-bold text-slate-400 uppercase">Status Tab:</span> <span class="font-bold text-[#a38c29] uppercase" x-text="filterStatusTab">All</span></div>
            </div>
        </div>
    </div>

    {{-- Top Flash Messages --}}
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                <span class="font-bold text-xs sm:text-sm">{{ session('success') }}</span>
                @if(session('print_voucher_id'))
                    <a href="{{ url('/vouchers/' . session('print_voucher_id') . '/payment-voucher-print') }}" target="_blank"
                       class="ml-3 px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition inline-flex items-center gap-1 shadow-2xs">
                        <span>🖨 Open Printed Voucher</span>
                    </a>
                @endif
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600"></i>
                <span class="font-bold text-xs sm:text-sm">{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-rose-700 hover:text-rose-900"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
    @endif

    <!-- ── TOP BREADCRUMB & HEADER BAR ── -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80">
        <div>
            <nav class="flex items-center gap-2 text-xs font-semibold text-slate-400 mb-1 uppercase tracking-wide">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-600 transition">HOME</a>
                <span>›</span>
                <span>SITE EXPENSE MANAGEMENT</span>
                <span>›</span>
                <span class="text-[#a38c29] font-bold">SITE EXPENSES DASHBOARD</span>
            </nav>
            <h1 class="text-xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                <svg class="w-6 h-6 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                <span>Site Expenses</span>
                <span class="text-xs bg-emerald-100 text-emerald-800 px-2.5 py-0.5 rounded-full font-bold ml-1">Direct Operational Expenses</span>
            </h1>
        </div>

        <div class="flex items-center gap-2.5 print:hidden">
            <a href="{{ route('site-expenses.payment-release') }}" 
               class="px-4 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300/80 rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-2xs uppercase tracking-wider">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>Payment Release Desk</span>
                @if(isset($readyCount) && $readyCount > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-600 text-white shadow-2xs">{{ $readyCount }}</span>
                @endif
            </a>
            <a href="{{ route('vendors.index') }}" 
               class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-2xs uppercase tracking-wider">
                <i data-lucide="store" class="w-4 h-4 text-[#a38c29]"></i>
                <span>Vendor Master</span>
            </a>
            <button type="button" @click="openCreateModal()"
               class="px-5 py-2 bg-[#a38c29] hover:bg-[#8a741f] text-white rounded-xl text-xs font-black transition flex items-center gap-2 shadow-md shadow-[#a38c29]/20 uppercase tracking-wider cursor-pointer">
                <span>+ Add Site Expense</span>
            </button>
        </div>
    </div>

    {{-- TOP 6 KEY METRIC CARDS ROW (Tabasco ERP Box Style - Icons Placed on Top Right) --}}
    <div class="site-expense-kpi-row grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        
        {{-- Card 1: Total Site Expenses --}}
        <div class="bg-white p-5 rounded-2xl border border-y border-r border-l-[6px] border-l-[#a38c29] border-slate-200/90 shadow-xs flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">TOTAL SITE EXPENSES</span>
                <div class="w-7 h-7 rounded-full bg-amber-50 flex items-center justify-center text-[#a38c29] transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white shrink-0">
                    <i data-lucide="wallet" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <div class="text-xl font-mono font-black text-slate-900 tracking-tight group-hover:text-slate-800 transition-colors"><span class="inline-block cursor-help" data-amt-words="{{ (float) $totalAmount }}">₹ {{ number_format($totalAmount, 0) }}</span></div>
                <div class="flex items-center justify-between mt-1.5 pt-1.5 ">
                    <div class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full flex items-center gap-0.5 border border-emerald-100">
                        <i data-lucide="trending-up" class="w-3 h-3"></i> 12.6%
                    </div>
                    <span class="text-[10px] font-semibold text-slate-400">vs Last Month</span>
                </div>
            </div>
        </div>

        {{-- Card 2: Pending Approval --}}
        <div class="bg-white p-5 rounded-2xl border border-y border-r border-l-[6px] border-l-amber-500 border-slate-200/90 shadow-xs flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">PENDING APPROVAL</span>
                <div class="w-7 h-7 rounded-full bg-amber-50 flex items-center justify-center text-amber-600 transition-all duration-300 group-hover:bg-amber-500 group-hover:text-white shrink-0">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <div class="text-xl font-mono font-black text-amber-600 tracking-tight group-hover:text-amber-700 transition-colors"><span class="inline-block cursor-help" data-amt-words="{{ (float) $pendingAmount }}">₹ {{ number_format($pendingAmount, 0) }}</span></div>
                <div class="text-[10px] text-amber-600 font-bold mt-1.5 pt-1.5 ">9.4% of Total</div>
            </div>
        </div>

        {{-- Card 3: Approved / Posted --}}
        <div class="bg-white p-5 rounded-2xl border border-y border-r border-l-[6px] border-l-emerald-500 border-slate-200/90 shadow-xs flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">APPROVED / POSTED</span>
                <div class="w-7 h-7 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 transition-all duration-300 group-hover:bg-emerald-500 group-hover:text-white shrink-0">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <div class="text-xl font-mono font-black text-emerald-600 tracking-tight group-hover:text-emerald-700 transition-colors"><span class="inline-block cursor-help" data-amt-words="{{ (float) $approvedAmount }}">₹ {{ number_format($approvedAmount, 0) }}</span></div>
                <div class="text-[10px] text-emerald-600 font-bold mt-1.5 pt-1.5 ">84.8% of Total</div>
            </div>
        </div>

        {{-- Card 4: Budget Utilization --}}
        <div class="bg-white p-5 rounded-2xl border border-y border-r border-l-[6px] border-l-[#a38c29] border-slate-200/90 shadow-xs flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">BUDGET UTILIZATION</span>
                <div class="w-7 h-7 rounded-full bg-amber-50 flex items-center justify-center text-[#a38c29] transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white shrink-0">
                    <i data-lucide="target" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <div class="text-xl font-mono font-black text-[#a38c29] tracking-tight">{{ $budgetUtilizationPct }}%</div>
                <div class="mt-1.5 pt-1.5  space-y-1">
                    <div class="w-full bg-slate-100 h-1.5 rounded-full overflow-hidden">
                        <div class="bg-[#a38c29] h-full rounded-full" style="width: {{ min(100, $budgetUtilizationPct) }}%"></div>
                    </div>
                    <div class="text-[10px] font-semibold text-slate-400"><span class="inline-block cursor-help" data-amt-words="7800000">of ₹ 78,00,000</span></div>
                </div>
            </div>
        </div>

        {{-- Card 5: Unposted / Pending --}}
        <div class="bg-white p-5 rounded-2xl border border-y border-r border-l-[6px] border-l-rose-500 border-slate-200/90 shadow-xs flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-md cursor-default">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">UNPOSTED / PENDING</span>
                <div class="w-7 h-7 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 transition-all duration-300 group-hover:bg-rose-500 group-hover:text-white shrink-0">
                    <i data-lucide="disc" class="w-4 h-4"></i>
                </div>
            </div>
            <div>
                <div class="text-xl font-mono font-black text-rose-600 tracking-tight group-hover:text-rose-700 transition-colors"><span class="inline-block cursor-help" data-amt-words="{{ (float) $unpostedAmount }}">₹ {{ number_format($unpostedAmount, 0) }}</span></div>
                <div class="mt-1.5 pt-1.5  space-y-1">
                    <div class="w-full bg-slate-100 h-1.5 rounded-full overflow-hidden">
                        <div class="bg-rose-500 h-full rounded-full" style="width: {{ min(100, $unpostedPct) }}%"></div>
                    </div>
                    <div class="text-[10px] font-semibold text-rose-500">{{ $unpostedPct }}% of Total</div>
                </div>
            </div>
        </div>

    </div>

    {{-- MAIN EXPENSE REGISTER TABLE CARD (FULL WIDTH - NO RIGHT SIDEBAR) --}}
    <div class="w-full space-y-6">

        {{-- EXPENSE REGISTER TABLE CARD --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm text-xs">
            
            {{-- Header Row with Title & Export Buttons --}}
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 rounded-t-2xl">
                <div>
                    <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <div class="w-1 h-4 bg-[#a38c29] rounded-full"></div>
                        <span>Recent Site Expenses</span>
                    </h3>
                    <p class="text-[10.5px] text-slate-400 font-medium mt-0.5 pl-3">Chronological record of site expenditures, vendor payments, and approval status</p>
                </div>

                {{-- Table Head Export Buttons (Export Excel & Export PDF matching payment-release) --}}
                <div class="flex items-center gap-2.5 print:hidden">
                    <button type="button" @click.stop.prevent="exportToExcel()" 
                            class="h-[36px] px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold rounded-xl transition-all shadow hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer active:scale-[0.98]"
                            title="Export Filtered Site Expenses Register to Excel">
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

            {{-- Professional Segmented Pill Tabs Bar (Instant Live Filtering) --}}
            <div class="px-5 py-3 border-b border-slate-100 bg-slate-50/50 flex items-center gap-2 overflow-x-auto">
                <button type="button" @click="filterStatusTab = 'all'; applyExpenseFilters()" 
                   class="px-4 py-2 rounded-xl text-xs font-extrabold transition-all duration-200 whitespace-nowrap flex items-center gap-2 cursor-pointer"
                   :class="filterStatusTab === 'all' ? 'bg-[#a38c29] text-white shadow-sm shadow-[#a38c29]/30' : 'bg-white text-slate-600 hover:text-slate-900 border border-slate-200/80 hover:bg-slate-50'">
                    <span>All</span>
                    <span :class="filterStatusTab === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'" class="text-[10px] px-2 py-0.5 rounded-full font-black">{{ $tabCounts['all'] ?? count($siteExpenses) }}</span>
                </button>
                <button type="button" @click="filterStatusTab = 'draft'; applyExpenseFilters()" 
                   class="px-4 py-2 rounded-xl text-xs font-extrabold transition-all duration-200 whitespace-nowrap flex items-center gap-2 cursor-pointer"
                   :class="filterStatusTab === 'draft' ? 'bg-[#a38c29] text-white shadow-sm shadow-[#a38c29]/30' : 'bg-white text-slate-600 hover:text-slate-900 border border-slate-200/80 hover:bg-slate-50'">
                    <span>Draft</span>
                    <span :class="filterStatusTab === 'draft' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'" class="text-[10px] px-2 py-0.5 rounded-full font-black">{{ $tabCounts['draft'] ?? 0 }}</span>
                </button>
                <button type="button" @click="filterStatusTab = 'pending'; applyExpenseFilters()" 
                   class="px-4 py-2 rounded-xl text-xs font-extrabold transition-all duration-200 whitespace-nowrap flex items-center gap-2 cursor-pointer"
                   :class="filterStatusTab === 'pending' ? 'bg-[#a38c29] text-white shadow-sm shadow-[#a38c29]/30' : 'bg-white text-slate-600 hover:text-slate-900 border border-slate-200/80 hover:bg-slate-50'">
                    <span>Pending Approval</span>
                    <span :class="filterStatusTab === 'pending' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800'" class="text-[10px] px-2 py-0.5 rounded-full font-black">{{ $tabCounts['pending'] ?? 0 }}</span>
                </button>
                <button type="button" @click="filterStatusTab = 'approved'; applyExpenseFilters()" 
                   class="px-4 py-2 rounded-xl text-xs font-extrabold transition-all duration-200 whitespace-nowrap flex items-center gap-2 cursor-pointer"
                   :class="filterStatusTab === 'approved' ? 'bg-[#a38c29] text-white shadow-sm shadow-[#a38c29]/30' : 'bg-white text-slate-600 hover:text-slate-900 border border-slate-200/80 hover:bg-slate-50'">
                    <span>Approved</span>
                    <span :class="filterStatusTab === 'approved' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-800'" class="text-[10px] px-2 py-0.5 rounded-full font-black">{{ $tabCounts['approved'] ?? 0 }}</span>
                </button>
                <button type="button" @click="filterStatusTab = 'rejected'; applyExpenseFilters()" 
                   class="px-4 py-2 rounded-xl text-xs font-extrabold transition-all duration-200 whitespace-nowrap flex items-center gap-2 cursor-pointer"
                   :class="filterStatusTab === 'rejected' ? 'bg-[#a38c29] text-white shadow-sm shadow-[#a38c29]/30' : 'bg-white text-slate-600 hover:text-slate-900 border border-slate-200/80 hover:bg-slate-50'">
                    <span>Rejected</span>
                    <span :class="filterStatusTab === 'rejected' ? 'bg-white/20 text-white' : 'bg-rose-100 text-rose-800'" class="text-[10px] px-2 py-0.5 rounded-full font-black">{{ $tabCounts['rejected'] ?? 0 }}</span>
                </button>
                <button type="button" @click="filterStatusTab = 'posted'; applyExpenseFilters()" 
                   class="px-4 py-2 rounded-xl text-xs font-extrabold transition-all duration-200 whitespace-nowrap flex items-center gap-2 cursor-pointer"
                   :class="filterStatusTab === 'posted' ? 'bg-[#a38c29] text-white shadow-sm shadow-[#a38c29]/30' : 'bg-white text-slate-600 hover:text-slate-900 border border-slate-200/80 hover:bg-slate-50'">
                    <span>Posted</span>
                    <span :class="filterStatusTab === 'posted' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700'" class="text-[10px] px-2 py-0.5 rounded-full font-black">{{ $tabCounts['posted'] ?? 0 }}</span>
                </button>
            </div>

            {{-- Professional Filter Controls Bar (Instant - No Page Reload) --}}
            <form @submit.prevent="applyExpenseFilters()" class="p-4 bg-white border-b border-slate-200/80">
                {{-- Filter Select Dropdowns Grid with Gold Theme Icons Inside Boxes --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    
                    {{-- 1. Project Filter (Custom Gold Popover) --}}
                    <div class="relative w-full" @click.outside="projectFilterOpen = false">
                        <button type="button"
                                @click="projectFilterOpen = !projectFilterOpen; if(projectFilterOpen) { fyFilterOpen = false; categoryFilterOpen = false; sourceFilterOpen = false; modeFilterOpen = false; }"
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
                                @foreach($projects as $proj)
                                    <div @click="selectProjectFilter('{{ $proj->id }}')"
                                         class="erp-dropdown-option"
                                         :class="String(filterProjectId) === '{{ $proj->id }}' ? 'selected' : ''">
                                        <span>{{ $proj->name }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- 2. Financial Year (FY) Filter Dropdown (Custom Gold Popover) --}}
                    <div class="relative w-full" @click.outside="fyFilterOpen = false">
                        <button type="button"
                                @click="fyFilterOpen = !fyFilterOpen; if(fyFilterOpen) { projectFilterOpen = false; categoryFilterOpen = false; sourceFilterOpen = false; modeFilterOpen = false; }"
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

                    {{-- 3. Category Filter (Custom Gold Popover) --}}
                    <div class="relative w-full" @click.outside="categoryFilterOpen = false">
                        <button type="button"
                                @click="categoryFilterOpen = !categoryFilterOpen; if(categoryFilterOpen) { projectFilterOpen = false; fyFilterOpen = false; sourceFilterOpen = false; modeFilterOpen = false; }"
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

                    {{-- 3. Payment Source Filter (Custom Gold Popover) --}}
                    <div class="relative w-full" @click.outside="sourceFilterOpen = false">
                        <button type="button"
                                @click="sourceFilterOpen = !sourceFilterOpen; if(sourceFilterOpen) { projectFilterOpen = false; fyFilterOpen = false; categoryFilterOpen = false; modeFilterOpen = false; }"
                                class="erp-dropdown-trigger"
                                :class="sourceFilterOpen ? 'active' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="filterPaymentSource ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getSourceFilterLabel()">All Sources</span>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="filterPaymentSource">
                                    <span @click.stop="selectSourceFilter('')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="sourceFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        {{-- Source Popover Menu --}}
                        <div x-show="sourceFilterOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover"
                             style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                <div @click="selectSourceFilter('')"
                                     class="erp-dropdown-option"
                                     :class="!filterPaymentSource ? 'selected-all' : ''">
                                    <span>All Sources</span>
                                </div>
                                @foreach($bankAccounts as $bank)
                                    <div @click="selectSourceFilter('{{ $bank->id }}')"
                                         class="erp-dropdown-option"
                                         :class="String(filterPaymentSource) === '{{ $bank->id }}' ? 'selected' : ''">
                                        <span>{{ $bank->bank_name }} {{ $bank->account_name ? '('.$bank->account_name.')' : '' }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- 4. Payment Mode Filter (Custom Gold Popover) --}}
                    <div class="relative w-full" @click.outside="modeFilterOpen = false">
                        <button type="button"
                                @click="modeFilterOpen = !modeFilterOpen; if(modeFilterOpen) { projectFilterOpen = false; fyFilterOpen = false; categoryFilterOpen = false; sourceFilterOpen = false; }"
                                class="erp-dropdown-trigger"
                                :class="modeFilterOpen ? 'active' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="filterPaymentMode ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getModeFilterLabel()">All Modes</span>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="filterPaymentMode">
                                    <span @click.stop="selectModeFilter('')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="modeFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        {{-- Mode Popover Menu --}}
                        <div x-show="modeFilterOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover"
                             style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                <div @click="selectModeFilter('')"
                                     class="erp-dropdown-option"
                                     :class="!filterPaymentMode ? 'selected-all' : ''">
                                    <span>All Modes</span>
                                </div>
                                <div @click="selectModeFilter('Bank Transfer')"
                                     class="erp-dropdown-option"
                                     :class="filterPaymentMode === 'Bank Transfer' ? 'selected' : ''">
                                    <span>Bank Transfer</span>
                                </div>
                                <div @click="selectModeFilter('RTGS / NEFT')"
                                     class="erp-dropdown-option"
                                     :class="filterPaymentMode === 'RTGS / NEFT' ? 'selected' : ''">
                                    <span>RTGS / NEFT</span>
                                </div>
                                <div @click="selectModeFilter('Cheque')"
                                     class="erp-dropdown-option"
                                     :class="filterPaymentMode === 'Cheque' ? 'selected' : ''">
                                    <span>Cheque</span>
                                </div>
                                <div @click="selectModeFilter('UPI')"
                                     class="erp-dropdown-option"
                                     :class="filterPaymentMode === 'UPI' ? 'selected' : ''">
                                    <span>UPI</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 5. Reset Filters Button --}}
                    <div class="flex items-center">
                        <button type="button" @click="resetExpenseFilters()" 
                                class="inline-flex items-center justify-center gap-2 rounded-xl theme-btn px-5 h-[38px] text-xs font-extrabold flex-shrink-0 uppercase tracking-wider group active:scale-95 cursor-pointer whitespace-nowrap w-full">
                            <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span>RESET FILTERS</span>
                        </button>
                    </div>
                </div>
            </form>

            {{-- Table View --}}
            <div class="relative overflow-x-auto min-h-[360px] pb-10">
                {{-- Loading Spinner Overlay (Matching Trial Balance & Balance Sheet) --}}
                <div x-show="isLoading" x-cloak
                     class="absolute inset-0 bg-white/70 backdrop-blur-[1px] flex items-center justify-center z-30 transition-opacity print:hidden"
                     style="display: none;">
                    <div class="flex items-center gap-2.5 px-4 py-2.5 bg-slate-900/90 text-white rounded-xl shadow-xl text-xs font-bold">
                        <svg class="animate-spin w-4 h-4 text-[#a38c29]" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Updating Site Expenses Data...</span>
                    </div>
                </div>

                <table class="w-full text-left text-slate-800 border-collapse">
                    <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider">
                        <tr class="erp-table-header border-b border-slate-700 text-left">
                            <th class="py-3.5 px-4 border-r border-slate-600 text-white whitespace-nowrap">Voucher No.</th>
                            <th class="py-3.5 px-4 border-r border-slate-600 text-white whitespace-nowrap">Date</th>
                            <th class="py-3.5 px-4 border-r border-slate-600 text-white">Project</th>
                            <th class="py-3.5 px-4 border-r border-slate-600 text-white">Expense Category</th>
                            <th class="py-3.5 px-4 border-r border-slate-600 text-white">Payee / Vendor</th>
                            <th class="py-3.5 px-4 border-r border-slate-600 text-right text-white whitespace-nowrap">Amount (₹)</th>
                            <th class="py-3.5 px-4 border-r border-slate-600 text-white">Payment Source</th>
                            <th class="py-3.5 px-4 border-r border-slate-600 text-white whitespace-nowrap">Payment Mode</th>
                            <th class="py-3.5 px-4 border-r border-slate-600 text-white whitespace-nowrap">Status</th>
                            <th class="py-3.5 px-4 text-center text-white uppercase whitespace-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs font-medium">
                        @forelse($siteExpenses as $expense)
                            <tr class="expense-table-row hover:bg-amber-50/20 transition"
                                data-status="{{ strtolower($expense->status) }}"
                                data-voucher-date="{{ $expense->voucher_date ? \Carbon\Carbon::parse($expense->voucher_date)->format('Y-m-d') : '' }}"
                                data-project-id="{{ $expense->project_id }}"
                                data-category-code="{{ $expense->expense_category_code }}"
                                data-category-name="{{ strtolower($expense->expense_category_name) }}"
                                data-payment-source="{{ $expense->company_bank_account_id }}"
                                data-payment-mode="{{ strtolower($expense->payment_mode ?? 'bank transfer') }}"
                                data-search="{{ strtolower($expense->voucher_number . ' ' . $expense->payee_display_name . ' ' . ($expense->project?->name ?? '') . ' ' . $expense->expense_category_name . ' ' . ($expense->transaction_reference_no ?? '') . ' ' . ($expense->payment_source_display_name ?? '')) }}">
                                <td class="py-3 px-4 font-mono font-bold text-[#a38c29] text-[11px] whitespace-nowrap">
                                    {{ $expense->voucher_number }}
                                </td>
                                <td class="py-3 px-4 text-slate-600 font-mono text-[11px] whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($expense->voucher_date)->format('d/m/Y') }}
                                </td>
                                <td class="py-3 px-4 font-bold text-slate-900">
                                    {{ $expense->project?->name ?? '-' }}
                                </td>
                                <td class="py-3 px-4 font-bold text-slate-900">
                                    {{ $expense->expense_category_name }}
                                </td>
                                <td class="py-3 px-4 text-slate-800 font-bold">
                                    {{ $expense->payee_display_name }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono font-black text-slate-950 whitespace-nowrap">
                                    <span class="inline-block cursor-help" data-amt-words="{{ (float) $expense->net_amount }}">₹&nbsp;{{ number_format($expense->net_amount, 0) }}</span>
                                </td>
                                <td class="py-3 px-4 text-slate-600">
                                    {{ $expense->payment_source_display_name }}
                                </td>
                                <td class="py-3 px-4 text-slate-600 whitespace-nowrap">
                                    {{ $expense->payment_mode ?? 'Bank Transfer' }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if($expense->status === 'Approved')
                                        <span class="px-2.5 py-0.5 bg-emerald-100 text-emerald-800 font-bold text-[11px] rounded-md border border-emerald-200 inline-block whitespace-nowrap">
                                            Approved
                                        </span>
                                    @elseif($expense->status === 'Pending')
                                        <span class="px-2.5 py-0.5 bg-amber-100 text-amber-800 font-bold text-[11px] rounded-md border border-amber-200 inline-block whitespace-nowrap">
                                            Pending Approval
                                        </span>
                                    @elseif($expense->status === 'Draft')
                                        <span class="px-2.5 py-0.5 bg-slate-100 text-slate-700 font-bold text-[11px] rounded-md border border-slate-200 inline-block whitespace-nowrap">
                                            Draft
                                        </span>
                                    @elseif($expense->status === 'Posted')
                                        <span class="px-2.5 py-0.5 bg-amber-50 text-[#8a741f] font-bold text-[11px] rounded-md border border-amber-200 inline-block whitespace-nowrap">
                                            Posted
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 bg-rose-100 text-rose-800 font-bold text-[11px] rounded-md border border-rose-200 inline-block whitespace-nowrap">
                                            Rejected
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        @php
                                            $latestPaymentVoucherId = $expense->payments->whereNotNull('voucher_id')->first()?->voucher_id;
                                        @endphp

                                        {{-- View Details --}}
                                        <button type="button" 
                                                @click="openViewModal({
                                                    id: {{ $expense->id }},
                                                    voucher_number: '{{ $expense->voucher_number }}',
                                                    voucher_date: '{{ \Carbon\Carbon::parse($expense->voucher_date)->format('d M Y') }}',
                                                    raw_voucher_date: '{{ \Carbon\Carbon::parse($expense->voucher_date)->format('Y-m-d') }}',
                                                    status: '{{ $expense->status }}',
                                                    project_id: '{{ $expense->project_id ?? '' }}',
                                                    project_name: '{{ addslashes($expense->project?->name ?? '-') }}',
                                                    payee_id: '{{ $expense->payee_id ?? '' }}',
                                                    vendor_id: '{{ $expense->vendor_id ?? '' }}',
                                                    payee_name: '{{ addslashes($expense->payee_display_name) }}',
                                                    payee_type: '{{ ucfirst($expense->payee_type ?? 'registered') }} Payee',
                                                    raw_payee_type: '{{ $expense->payee_type ?? 'registered' }}',
                                                    casual_payee_name: '{{ addslashes($expense->casual_payee_name ?? '') }}',
                                                    expense_category_code: '{{ $expense->expense_category_code ?? '4020' }}',
                                                    category_name: '{{ addslashes($expense->expense_category_name) }}',
                                                    payment_source: '{{ addslashes($expense->payment_source_display_name) }}',
                                                    payment_source_type: '{{ $expense->payment_source_type ?? 'bank' }}',
                                                    company_bank_account_id: '{{ $expense->company_bank_account_id ?? '' }}',
                                                    transaction_ref: '{{ addslashes($expense->transaction_reference_no ?? '') }}',
                                                    bill_date: '{{ $expense->bill_date ? \Carbon\Carbon::parse($expense->bill_date)->format('Y-m-d') : '' }}',
                                                    due_date: '{{ $expense->due_date ? \Carbon\Carbon::parse($expense->due_date)->format('Y-m-d') : '' }}',
                                                    narration: '{{ addslashes($expense->narration ?? '') }}',
                                                    gross_amount: '{{ number_format($expense->gross_amount ?? $expense->net_amount, 2) }}',
                                                    gross_raw: '{{ $expense->gross_amount ?? $expense->net_amount }}',
                                                    net_raw: '{{ $expense->net_amount }}',
                                                    paid_amount: '{{ number_format($expense->paid_amount, 2) }}',
                                                    balance_amount: '{{ number_format($expense->balance_amount, 2) }}',
                                                    raw_balance_amount: {{ (float) $expense->balance_amount }},
                                                    voucher_id: '{{ $latestPaymentVoucherId ?? '' }}',
                                                    gst_rate: {{ (float)($expense->gst_rate ?? 0) }},
                                                    gst_amount: '{{ number_format($expense->gst_amount ?? 0, 2) }}',
                                                    net_amount: '{{ number_format($expense->net_amount, 2) }}',
                                                    attachment_url: '{{ $expense->attachment_path ? Storage::url($expense->attachment_path) : '' }}',
                                                    attachment_name: '{{ $expense->attachment_path ? basename($expense->attachment_path) : '' }}'
                                                })" 
                                                class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-[#a38c29] text-[#a38c29] hover:text-white border border-amber-200/80 transition-all inline-flex items-center justify-center shadow-2xs cursor-pointer active:scale-95" 
                                                title="View Details">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </button>

                                        @php
                                            $expenseLocked = \App\Models\LockInPeriod::isDateLocked($expense->voucher_date, 'financial');
                                        @endphp
                                        @if($expenseLocked)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold" title="Locked under Lock In Period">🔒 Locked</span>
                                        @else
                                        {{-- Edit Expense --}}
                                        <button type="button" 
                                                @click="openEditModal({
                                                    id: {{ $expense->id }},
                                                    voucher_number: '{{ $expense->voucher_number }}',
                                                    voucher_date: '{{ \Carbon\Carbon::parse($expense->voucher_date)->format('Y-m-d') }}',
                                                    status: '{{ $expense->status }}',
                                                    project_id: '{{ $expense->project_id ?? '' }}',
                                                    expense_category_code: '{{ $expense->expense_category_code ?? '4020' }}',
                                                    payment_source_type: '{{ $expense->payment_source_type ?? 'bank' }}',
                                                    company_bank_account_id: '{{ $expense->company_bank_account_id ?? '' }}',
                                                    payee_type: '{{ $expense->payee_type ?? 'registered' }}',
                                                    payee_id: '{{ $expense->payee_id ?? '' }}',
                                                    casual_payee_name: '{{ addslashes($expense->casual_payee_name ?? '') }}',
                                                    transaction_ref: '{{ addslashes($expense->transaction_reference_no ?? '') }}',
                                                    bill_date: '{{ $expense->bill_date ? \Carbon\Carbon::parse($expense->bill_date)->format('Y-m-d') : '' }}',
                                                    due_date: '{{ $expense->due_date ? \Carbon\Carbon::parse($expense->due_date)->format('Y-m-d') : '' }}',
                                                    gross_raw: '{{ $expense->gross_amount ?? $expense->net_amount }}',
                                                    net_raw: '{{ $expense->net_amount }}',
                                                    gst_rate: {{ (float)($expense->gst_rate ?? 0) }},
                                                    narration: '{{ addslashes($expense->narration ?? '') }}',
                                                    attachment_name: '{{ $expense->attachment_path ? basename($expense->attachment_path) : '' }}'
                                                })" 
                                                class="w-7 h-7 rounded-lg bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white border border-blue-200/80 transition-all inline-flex items-center justify-center shadow-2xs cursor-pointer active:scale-95" 
                                                title="Edit Expense">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>

                                        {{-- Print Payment Voucher (if payment exists) --}}
                                        @if($latestPaymentVoucherId)
                                            <a href="{{ url('/vouchers/' . $latestPaymentVoucherId . '/payment-voucher-print') }}" 
                                               target="_blank" 
                                               class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-[#a38c29] text-[#a38c29] hover:text-white border border-amber-200/80 transition-all inline-flex items-center justify-center shadow-2xs cursor-pointer active:scale-95" 
                                               title="Print Payment Voucher (Opens in new tab)">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                            </a>
                                        @endif

                                        @if($expense->status === 'Approved')
                                            @if((float)$expense->balance_amount > 0)
                                                {{-- Quick Release Payment (Opens voucher in new tab & refreshes status) --}}
                                                <button type="button" 
                                                        @click="openDisburseModal({
                                                            id: {{ $expense->id }},
                                                            voucher_number: '{{ $expense->voucher_number }}',
                                                            payee_name: '{{ addslashes($expense->payee_display_name) }}',
                                                            project_name: '{{ addslashes($expense->project?->name ?? '-') }}',
                                                            category_name: '{{ addslashes($expense->expense_category_name) }}',
                                                            net_amount: {{ (float) $expense->net_amount }},
                                                            paid_amount: {{ (float) $expense->paid_amount }},
                                                            balance_amount: {{ (float) $expense->balance_amount }},
                                                            payment_source_type: '{{ $expense->payment_source_type ?? 'bank' }}',
                                                            company_bank_account_id: '{{ $expense->company_bank_account_id ?? ($bankAccounts->first()?->id ?? '') }}',
                                                            loan_id: '{{ $expense->loan_id ?? '' }}'
                                                        })"
                                                        class="w-7 h-7 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-600 hover:text-white border border-emerald-200/80 transition-all inline-flex items-center justify-center shadow-2xs cursor-pointer active:scale-95" 
                                                        title="Release Payment (Opens Voucher in new tab & updates status)">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                                </button>
                                            @endif
                                        @else
                                            {{-- Approve Voucher --}}
                                            <form id="approve-form-{{ $expense->id }}" action="{{ route('site-expenses.approve', $expense->id) }}" method="POST" style="display:none">
                                                @csrf
                                            </form>
                                            <button type="button" 
                                                    @click="openConfirmModal('approve', {{ $expense->id }}, '{{ $expense->voucher_number }}')" 
                                                    class="w-7 h-7 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-600 hover:text-white border border-emerald-200/80 transition-all inline-flex items-center justify-center shadow-2xs cursor-pointer active:scale-95" 
                                                    title="Approve Voucher">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            </button>
                                        @endif

                                        @if($expense->status !== 'Approved')
                                            {{-- Reject Voucher --}}
                                            <form id="reject-form-{{ $expense->id }}" action="{{ route('site-expenses.reject', $expense->id) }}" method="POST" style="display:none">
                                                @csrf
                                            </form>
                                            <button type="button" 
                                                    @click="openConfirmModal('reject', {{ $expense->id }}, '{{ $expense->voucher_number }}')" 
                                                    class="w-7 h-7 rounded-lg bg-amber-50 hover:bg-amber-600 text-amber-600 hover:text-white border border-amber-200/80 transition-all inline-flex items-center justify-center shadow-2xs cursor-pointer active:scale-95" 
                                                    title="Reject Voucher">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            </button>
                                        @endif

                                        {{-- Delete Expense --}}
                                        <form id="delete-form-{{ $expense->id }}" action="{{ route('site-expenses.destroy', $expense->id) }}" method="POST" style="display:none">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                        <button type="button" 
                                                @click="openConfirmModal('delete', {{ $expense->id }}, '{{ $expense->voucher_number }}')" 
                                                class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200/80 transition-all inline-flex items-center justify-center shadow-2xs cursor-pointer active:scale-95" 
                                                title="Delete Expense">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-12 text-center bg-slate-50/50">
                                    <div class="flex flex-col items-center justify-center space-y-3">
                                        <div class="w-12 h-12 rounded-2xl bg-amber-50 text-[#a38c29] border border-amber-200/60 flex items-center justify-center">
                                            <i data-lucide="inbox" class="w-6 h-6"></i>
                                        </div>
                                        <div class="space-y-1">
                                            <p class="text-sm font-bold text-slate-800">No Site Expenses Found</p>
                                            <p class="text-xs text-slate-500">There are no expense records in the database matching your selected status tab or filters.</p>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse

                        {{-- Dynamic Live Filter Empty Row --}}
                        <tr id="no-expenses-row" style="display: none;">
                            <td colspan="10" class="py-14 text-center bg-slate-50/50">
                                <div class="flex flex-col items-center justify-center space-y-3">
                                    <div class="w-12 h-12 rounded-2xl bg-amber-50 text-[#a38c29] border border-amber-200/60 flex items-center justify-center">
                                        <i data-lucide="inbox" class="w-6 h-6"></i>
                                    </div>
                                    <div class="space-y-1">
                                        <p class="text-sm font-bold text-slate-800">No Site Expenses Found</p>
                                        <p class="text-xs text-slate-500">There are no expense records matching your active filters or search.</p>
                                    </div>
                                    <button type="button" @click="resetExpenseFilters()" class="mt-2 px-4 py-2 bg-slate-100 hover:bg-[#a38c29] hover:text-white text-slate-700 rounded-xl text-xs font-bold transition cursor-pointer">
                                        Reset All Filters
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- ── Table Pagination (Polished ERP DataTable Bar) ── --}}
            <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl" x-show="filteredRowCount > 0" style="display: none;">
                {{-- Left: Entries Info --}}
                <div class="flex flex-wrap items-center gap-3">
                    <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                        <span id="showing-entries-text">
                            Showing
                            <span class="font-black text-slate-900 font-mono" x-text="filteredRowCount > 0 ? ((currentPage - 1) * getEffectivePerPage() + 1) : 0"></span>
                            –
                            <span class="font-black text-slate-900 font-mono" x-text="Math.min(currentPage * getEffectivePerPage(), filteredRowCount)"></span>
                            of
                            <span class="font-black text-[#8a7522] font-mono" x-text="filteredRowCount"></span>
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
                                        @click="perPage = opt.value; currentPage = 1; perPageDropdownOpen = false; applyExpenseFilters(false, false)"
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
                        <button type="button" @click="if(currentPage > 1) { currentPage--; applyExpenseFilters(false, false); }"
                                :disabled="currentPage <= 1"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                            <span>Prev</span>
                        </button>

                        <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                        <template x-for="(p, idx) in getPageNumbers()" :key="'sepg-' + idx + '-' + p">
                            <span>
                                <span x-show="p === '...'" class="px-2 py-1 text-xs text-slate-400 font-bold select-none" x-text="p"></span>
                                <button type="button" x-show="p !== '...'"
                                        @click="currentPage = p; applyExpenseFilters(false, false)"
                                        x-text="p"
                                        class="min-w-[28px] h-7 px-2 rounded-lg text-xs font-mono transition cursor-pointer"
                                        :class="currentPage === p ? 'bg-gradient-to-r from-[#a38c29] to-[#8a7522] text-white font-black shadow-sm shadow-[#a38c29]/30' : 'text-slate-600 font-bold hover:bg-amber-50/80 hover:text-[#8a7522]'"></button>
                            </span>
                        </template>

                        <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                        <button type="button" @click="if(currentPage < getTotalPages()) { currentPage++; applyExpenseFilters(false, false); }"
                                :disabled="currentPage >= getTotalPages()"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                            <span>Next</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>
            </div>

        </div>

    </div>

    {{-- PREMIUM EXECUTIVE POPUP MODAL FOR ADD / EDIT SITE EXPENSE --}}
    <div x-show="showCreateModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
        
        {{-- Modal Dialog Container (Flex col with max-height to pin header and footer - Zero White Border) --}}
        <div class="relative w-full max-w-5xl xl:max-w-6xl rounded-2xl shadow-2xl overflow-hidden max-h-[90vh] flex flex-col my-auto bg-slate-900 border-0 ring-0 outline-none"
             @click.away="showCreateModal = false">
            
            {{-- Header (Flush Dark Header - zero white border) --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-5 flex-shrink-0">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-semibold uppercase tracking-widest mb-1">Site Expense Management</p>
                        <h2 class="text-lg font-extrabold text-white" x-text="selectedExpense ? ('Edit Site Expense — ' + (selectedExpense.voucher_number || '')) : 'Add New Site Expense'"></h2>
                    </div>
                    <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-white transition cursor-pointer p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            {{-- Executive Form --}}
            <form id="site-expense-form" 
                  :action="selectedExpense ? ('{{ url('/site-expenses') }}/' + selectedExpense.id) : '{{ route('site-expenses.store') }}'" 
                  method="POST" 
                  enctype="multipart/form-data" 
                  novalidate
                  @submit="if(!validateExpense()) { $event.preventDefault(); }"
                  class="flex flex-col flex-1 min-h-0 overflow-hidden bg-white">
                @csrf
                <template x-if="selectedExpense">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                {{-- Scrollable Form Content (Strictly bounds scrolling so footer stays pinned!) --}}
                <div class="p-4 sm:p-6 space-y-5 text-xs bg-slate-50/40 overflow-y-auto flex-1 max-h-[75vh]" x-ref="expenseModalScroll" @scroll.passive="closeModalDropdowns()">

                    {{-- SECTION 1: PROJECT ASSOCIATION & EXPENSE CATEGORY --}}
                    <div class="p-4 sm:p-5 rounded-2xl bg-white shadow-xs border border-slate-200/80 space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <div class="flex items-center gap-2 text-xs font-extrabold text-slate-900 uppercase tracking-wider">
                                <div class="w-6 h-6 rounded-md bg-amber-50 text-[#a38c29] flex items-center justify-center border border-amber-200/50">
                                    <i data-lucide="building-2" class="w-3.5 h-3.5"></i>
                                </div>
                                <span>1. Project Association & Expense Category</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                            {{-- Project Name (col-6) --}}
                            <div class="relative" @click.outside="modalProjectOpen = false">
                                <label class="block font-bold text-slate-700 mb-1.5 text-xs">Project Name <span class="text-rose-500">*</span></label>
                                <input type="hidden" name="project_id" :value="projectId">
                                <button type="button"
                                        @click="modalCategoryOpen = false; bankOpen = false; modalVendorOpen = false; modalProjectOpen = !modalProjectOpen; if (modalProjectOpen) { const trg = $el; $nextTick(() => { modalProjectPopStyle = calcModalDropdownPos(trg, 220); }); }"
                                        class="erp-dropdown-trigger"
                                        :class="modalProjectOpen ? 'active' : ''"
                                        :style="'height: auto; padding: 0.625rem 0.875rem; line-height: 1rem; font-size: 0.75rem; ' + ((hasAttemptedExpenseSubmit && !projectId) ? 'background-color: rgba(255, 241, 242, 0.4); border-color: #f43f5e !important;' : 'background-color: #ffffff;')">
                                    <span class="truncate font-bold"
                                          :class="projectId ? 'text-slate-900' : 'text-slate-400'"
                                          x-text="getModalProjectLabel(projectId)">-- Select Project --</span>
                                    <svg class="w-4 h-4 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="modalProjectOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div x-show="modalProjectOpen" x-cloak :style="modalProjectPopStyle" class="erp-dropdown-popover" style="display: none;">
                                    <div class="overflow-y-auto divide-y divide-slate-100">
                                        @if($projects->count() !== 1)
                                            <div @click="projectId = ''; modalProjectOpen = false;"
                                                 class="erp-dropdown-option"
                                                 :class="!projectId ? 'selected-all' : ''">
                                                <span>-- Select Project --</span>
                                            </div>
                                        @endif
                                        <template x-for="proj in modalProjectsList" :key="proj.id">
                                            <div @click="projectId = String(proj.id); modalProjectOpen = false;"
                                                 class="erp-dropdown-option"
                                                 :class="String(projectId) === String(proj.id) ? 'selected' : ''">
                                                <span class="truncate" x-text="proj.name"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                                <p x-show="hasAttemptedExpenseSubmit && !projectId" class="mt-1 text-[10px] font-bold text-rose-600">The project field is required.</p>
                            </div>

                            {{-- Site Expense Category (col-6) --}}
                            <div class="relative" @click.outside="modalCategoryOpen = false">
                                <label class="block font-bold text-slate-700 mb-1.5 text-xs">Site Expense Category <span class="text-rose-500">*</span></label>
                                <input type="hidden" name="expense_category_code" :value="expenseCategoryCode">
                                <button type="button"
                                        @click="modalProjectOpen = false; bankOpen = false; modalVendorOpen = false; modalCategoryOpen = !modalCategoryOpen; if (modalCategoryOpen) { modalCategorySearch = ''; const trg = $el; $nextTick(() => { modalCategoryPopStyle = calcModalDropdownPos(trg, 230); $refs.modalCategorySearchInput?.focus(); }); }"
                                        class="erp-dropdown-trigger"
                                        :class="modalCategoryOpen ? 'active' : ''"
                                        :style="'height: auto; padding: 0.625rem 0.875rem; line-height: 1rem; font-size: 0.75rem; ' + ((hasAttemptedExpenseSubmit && !expenseCategoryCode) ? 'background-color: rgba(255, 241, 242, 0.4); border-color: #f43f5e !important;' : 'background-color: #ffffff;')">
                                    <span class="truncate font-bold"
                                          :class="expenseCategoryCode ? 'text-slate-900' : 'text-slate-400'"
                                          x-text="getModalCategoryLabel(expenseCategoryCode)">-- Select Site Expense Category --</span>
                                    <svg class="w-4 h-4 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="modalCategoryOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div x-show="modalCategoryOpen" x-cloak :style="modalCategoryPopStyle" class="erp-dropdown-popover" style="display: none;">
                                    <div class="p-2 bg-slate-50/90 border-b border-slate-100 sticky top-0 z-10 shrink-0">
                                        <input type="text"
                                               x-model="modalCategorySearch"
                                               x-ref="modalCategorySearchInput"
                                               placeholder="Search category..."
                                               class="w-full px-3 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] rounded-lg text-xs font-medium text-slate-800 outline-none">
                                    </div>
                                    <div class="overflow-y-auto divide-y divide-slate-100">
                                        <div @click="expenseCategoryCode = ''; modalCategoryOpen = false;"
                                             class="erp-dropdown-option"
                                             :class="!expenseCategoryCode ? 'selected-all' : ''">
                                            <span>-- Select Site Expense Category --</span>
                                        </div>
                                        <template x-for="cat in filterModalCategories(modalCategorySearch)" :key="cat.code">
                                            <div @click="expenseCategoryCode = String(cat.code); modalCategoryOpen = false;"
                                                 class="erp-dropdown-option"
                                                 :class="String(expenseCategoryCode) === String(cat.code) ? 'selected' : ''">
                                                <span class="truncate" x-text="cat.name"></span>
                                            </div>
                                        </template>
                                        <div x-show="filterModalCategories(modalCategorySearch).length === 0" class="py-3 px-3 text-center text-slate-400 text-xs font-semibold">
                                            No categories found
                                        </div>
                                    </div>
                                </div>
                                <p x-show="hasAttemptedExpenseSubmit && !expenseCategoryCode" class="mt-1 text-[10px] font-bold text-rose-600">The expense category field is required.</p>
                            </div>

                            {{-- Voucher Date (col-6) --}}
                            <div>
                                <label class="block font-bold text-slate-700 mb-1.5 text-xs">Voucher Date <span class="text-rose-500">*</span></label>
                                <input type="date" name="voucher_date" x-model="voucherDate" value="{{ old('voucher_date', date('Y-m-d')) }}" required
                                       class="w-full text-xs font-bold rounded-xl border bg-white py-2.5 px-3.5 text-slate-900 transition shadow-2xs focus:outline-none"
                                       :class="(hasAttemptedExpenseSubmit && !voucherDate) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'">
                                <p x-show="hasAttemptedExpenseSubmit && !voucherDate" class="mt-1 text-[10px] font-bold text-rose-600">The voucher date field is required.</p>
                            </div>

                            {{-- Payment Source Account (col-6) Search & Select Component --}}
                            <div class="relative" @click.outside="bankOpen = false">
                                <input type="hidden" name="payment_source_type" value="bank">
                                <input type="hidden" name="company_bank_account_id" :value="companyBankAccountId" required>
                                <label class="block font-bold text-slate-700 mb-1.5 text-xs">Payment Source Account <span class="text-rose-500">*</span></label>
                                
                                <!-- Trigger Button -->
                                <div @click="bankOpen = !bankOpen; if(bankOpen) $nextTick(() => $refs.payBankSearch?.focus())"
                                     class="w-full min-h-[38px] px-3.5 py-2 border bg-white rounded-xl text-xs font-bold text-slate-800 cursor-pointer flex items-center justify-between transition shadow-2xs"
                                     :class="(hasAttemptedExpenseSubmit && !companyBankAccountId) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29]'">
                                     <template x-if="selectedBankAccount">
                                         <div class="flex items-center gap-2 truncate">
                                             <span class="px-2 py-0.5 bg-[#a38c29]/15 text-[#8a7522] rounded-md font-bold text-[10px]" x-text="selectedBankAccount.bank_name"></span>
                                             <span class="font-bold text-slate-800 truncate" x-text="selectedBankAccount.account_name || selectedBankAccount.bank_name"></span>
                                             <span class="text-slate-500 text-[10px] font-mono shrink-0" x-text="'(A/C: ' + (selectedBankAccount.account_number ? '...' + selectedBankAccount.account_number.slice(-4) : '—') + ')'"></span>
                                         </div>
                                     </template>
                                     <template x-if="!selectedBankAccount">
                                         <span class="text-slate-400 font-normal">Select Company Bank Account...</span>
                                     </template>
                                     <svg class="w-4 h-4 text-slate-400 transition-transform shrink-0 ml-2" :class="bankOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </div>
                                <p x-show="hasAttemptedExpenseSubmit && !companyBankAccountId" class="mt-1 text-[10px] font-bold text-rose-600">The bank account field is required.</p>

                                {{-- Selected Bank Balance in Words Only (matching Loan Payment design) --}}
                                <div class="mt-1.5 flex items-baseline justify-between gap-2 text-[11px]" x-show="selectedBankAccount">
                                    <span class="text-slate-500 font-medium shrink-0">Selected Bank Balance:</span>
                                    <span class="text-[10.5px] text-[#8a7522] italic font-semibold text-right leading-tight" 
                                          x-text="numberToWords(selectedBankAccount?.current_balance || 0)"></span>
                                </div>

                                <!-- Dropdown Search Menu with Account List and Current Balance -->
                                <div x-show="bankOpen" x-transition class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl overflow-hidden max-h-60 flex flex-col" style="display: none;">
                                    <div class="p-2 border-b border-slate-100 bg-slate-50 sticky top-0 z-10">
                                        <div class="relative">
                                            <input type="text" x-ref="payBankSearch" x-model="bankSearch" placeholder="Search bank name, account no, branch..." class="w-full pl-8 pr-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-medium focus:outline-none focus:border-[#a38c29] focus:ring-1 focus:ring-[#a38c29]">
                                            <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        </div>
                                    </div>
                                    <div class="overflow-y-auto divide-y divide-slate-100">
                                        <template x-for="acc in filteredBankAccounts" :key="acc.id">
                                            <div @click="companyBankAccountId = acc.id; bankOpen = false; bankSearch = ''"
                                                 class="px-3.5 py-2.5 hover:bg-[#a38c29]/10 cursor-pointer flex items-center justify-between text-xs transition-colors"
                                                 :class="companyBankAccountId == acc.id ? 'bg-amber-50/60 font-bold border-l-4 border-l-[#a38c29]' : ''">
                                                <div class="flex flex-col min-w-0 pr-2">
                                                    <div class="flex items-center gap-1.5 truncate">
                                                        <span class="font-bold text-slate-900" x-text="acc.bank_name"></span>
                                                        <span class="text-slate-500 font-medium truncate" x-text="'— ' + (acc.account_name || 'Account')"></span>
                                                    </div>
                                                    <div class="text-[10px] text-slate-400 font-mono mt-0.5" x-text="'A/C: ' + (acc.account_number || '—') + (acc.branch_name ? ' • ' + acc.branch_name : '')"></div>
                                                </div>
                                                <div class="text-right font-mono shrink-0">
                                                    <div class="text-[9px] text-slate-400 uppercase font-sans font-bold">Current Balance</div>
                                                    <div class="font-extrabold text-slate-800 text-xs sm:text-sm inline-block cursor-help" :data-amt-words="Number(acc.current_balance || 0)" x-text="'₹ ' + numberFormat(acc.current_balance || 0)"></div>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="filteredBankAccounts.length === 0">
                                            <div class="p-4 text-center text-xs text-slate-400 italic">No matching company bank accounts found.</div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                {{-- SECTION 2: PAYEE & INVOICE REFERENCE --}}
                <div class="p-4 sm:p-5 rounded-2xl bg-white shadow-xs border border-slate-200/80 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <div class="flex items-center gap-2 text-xs font-extrabold text-slate-900 uppercase tracking-wider">
                            <div class="w-6 h-6 rounded-md bg-amber-50 text-[#a38c29] flex items-center justify-center border border-amber-200/50">
                                <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
                            </div>
                            <span>2. Payee & Invoice Reference</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                        {{-- Payee Type Toggle (col-4) --}}
                        <div class="lg:col-span-4">
                            <label class="block font-bold text-slate-700 mb-1.5 text-xs">Payee Type</label>
                            <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200">
                                <label class="flex items-center justify-center gap-1.5 cursor-pointer py-2 px-3 rounded-lg transition text-xs flex-1 text-center font-bold"
                                       :class="payeeType === 'registered' ? 'bg-[#a38c29] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'">
                                    <input type="radio" name="payee_type" value="registered" x-model="payeeType" @change="onPayeeChange()" class="sr-only">
                                    <i data-lucide="store" class="w-3.5 h-3.5"></i>
                                    <span>Registered Vendor</span>
                                </label>

                                <label class="flex items-center justify-center gap-1.5 cursor-pointer py-2 px-3 rounded-lg transition text-xs flex-1 text-center font-bold"
                                       :class="payeeType === 'one_time' ? 'bg-[#a38c29] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'">
                                    <input type="radio" name="payee_type" value="one_time" x-model="payeeType" class="sr-only">
                                    <i data-lucide="user" class="w-3.5 h-3.5"></i>
                                    <span>One-Time Payee</span>
                                </label>
                            </div>
                        </div>

                        {{-- Vendor Selector / One-Time Payee Name (col-8) --}}
                        <div class="lg:col-span-8">
                            <template x-if="payeeType === 'registered'">
                                <div class="relative" @click.outside="modalVendorOpen = false">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label class="font-bold text-slate-700 text-xs">Select Registered Vendor <span class="text-rose-500">*</span></label>
                                        <a href="{{ route('vendors.index') }}" target="_blank" 
                                           class="inline-flex items-center gap-1 text-[11px] font-bold text-[#a38c29] hover:text-[#8a741f] bg-amber-50 hover:bg-amber-100/80 px-2.5 py-0.5 rounded-lg border border-amber-200/60 transition shadow-2xs">
                                            <i data-lucide="plus" class="w-3 h-3"></i>
                                            <span>Add New Vendor in Master</span>
                                        </a>
                                    </div>
                                    <input type="hidden" name="vendor_id" :value="vendorId">
                                    <button type="button"
                                            @click="modalProjectOpen = false; modalCategoryOpen = false; bankOpen = false; modalVendorOpen = !modalVendorOpen; if (modalVendorOpen) { modalVendorSearch = ''; const trg = $el; $nextTick(() => { modalVendorPopStyle = calcModalDropdownPos(trg, 230); }); }"
                                            class="erp-dropdown-trigger"
                                            :class="modalVendorOpen ? 'active' : ''"
                                            :style="'height: auto; padding: 0.625rem 0.875rem; line-height: 1rem; font-size: 0.75rem; ' + ((hasAttemptedExpenseSubmit && payeeType === 'registered' && !vendorId) ? 'background-color: rgba(255, 241, 242, 0.4); border-color: #f43f5e !important;' : 'background-color: #ffffff;')">
                                        <span class="truncate font-bold"
                                              :class="vendorId ? 'text-slate-900' : 'text-slate-400'"
                                              x-text="getModalVendorLabel(vendorId)">-- Select Vendor from Vendor Master --</span>
                                        <svg class="w-4 h-4 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="modalVendorOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div x-show="modalVendorOpen" x-cloak :style="modalVendorPopStyle" class="erp-dropdown-popover" style="display: none;">
                                        <div class="p-2 bg-slate-50/90 border-b border-slate-100 sticky top-0 z-10 shrink-0">
                                            <input type="text"
                                                   x-model="modalVendorSearch"
                                                   placeholder="Search vendor name, code, GST..."
                                                   class="w-full px-3 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] rounded-lg text-xs font-medium text-slate-800 outline-none">
                                        </div>
                                        <div class="overflow-y-auto divide-y divide-slate-100">
                                            <div @click="vendorId = ''; onVendorChange(); modalVendorOpen = false;"
                                                 class="erp-dropdown-option"
                                                 :class="!vendorId ? 'selected-all' : ''">
                                                <span>-- Select Vendor from Vendor Master --</span>
                                            </div>
                                            <template x-for="v in filterModalVendors(modalVendorSearch)" :key="v.id">
                                                <div @click="vendorId = String(v.id); onVendorChange(); modalVendorOpen = false;"
                                                     class="erp-dropdown-option"
                                                     :class="String(vendorId) === String(v.id) ? 'selected' : ''">
                                                    <span class="truncate" x-text="v.label"></span>
                                                </div>
                                            </template>
                                            <div x-show="modalVendorsList.length === 0" class="py-3 px-3 text-center text-slate-400 text-xs italic">
                                                No Vendors registered in Vendor Master yet.
                                            </div>
                                            <div x-show="modalVendorsList.length > 0 && filterModalVendors(modalVendorSearch).length === 0" class="py-3 px-3 text-center text-slate-400 text-xs font-semibold">
                                                No matching vendors found
                                            </div>
                                        </div>
                                    </div>
                                    <p x-show="hasAttemptedExpenseSubmit && payeeType === 'registered' && !vendorId" class="mt-1 text-[10px] font-bold text-rose-600">The vendor field is required.</p>
                                </div>
                            </template>

                            <template x-if="payeeType === 'one_time'">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1.5 text-xs">One-Time Payee Full Name <span class="text-rose-500">*</span></label>
                                    <input type="text" name="casual_payee_name" x-model="casualPayeeName" placeholder="Enter casual payee or recipient name..." :required="payeeType === 'one_time'"
                                           class="w-full text-xs font-bold rounded-xl border bg-white py-2.5 px-3.5 text-slate-900 transition shadow-2xs focus:outline-none"
                                           :class="(hasAttemptedExpenseSubmit && payeeType === 'one_time' && !casualPayeeName) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'">
                                    <p x-show="hasAttemptedExpenseSubmit && payeeType === 'one_time' && !casualPayeeName" class="mt-1 text-[10px] font-bold text-rose-600">The casual payee name is required.</p>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Dynamic Active Vendor Details Card --}}
                    <template x-if="payeeType === 'registered' && selectedVendor">
                        <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200/80 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-[#a38c29] text-white font-mono font-bold text-[10px]" x-text="selectedVendor?.vendor_code"></span>
                                <span class="font-extrabold text-slate-900 text-xs" x-text="selectedVendor?.name"></span>
                            </div>
                            <div class="flex items-center gap-3 text-slate-600 text-[11px] font-medium flex-wrap">
                                <span x-show="selectedVendor?.gstin" class="flex items-center gap-1 font-mono font-bold bg-white px-2 py-0.5 rounded border border-amber-200 text-slate-800">
                                    <span class="text-slate-400 font-sans text-[10px]">GSTIN:</span>
                                    <span x-text="selectedVendor?.gstin"></span>
                                </span>
                                <span x-show="selectedVendor?.phone" class="flex items-center gap-1">
                                    <span class="text-slate-400">Phone:</span>
                                    <span class="font-bold text-slate-800 font-mono" x-text="selectedVendor?.phone"></span>
                                </span>
                                <span x-show="selectedVendor?.bank_name" class="flex items-center gap-1">
                                    <span class="text-slate-400">Bank:</span>
                                    <span class="font-bold text-slate-800" x-text="selectedVendor?.bank_name"></span>
                                </span>
                            </div>
                        </div>
                    </template>

                    {{-- Invoice / Reference Row --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-1">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5 text-xs">Bill / Ref Voucher No. <span class="text-rose-500">*</span></label>
                            <input type="text" name="transaction_reference_no" x-model="transactionRef" placeholder="e.g. JCB/0525/0148" required
                                   class="w-full text-xs font-mono font-bold rounded-xl border bg-white py-2.5 px-3.5 text-slate-900 transition shadow-2xs focus:outline-none"
                                   :class="(hasAttemptedExpenseSubmit && !transactionRef) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'">
                            <p x-show="hasAttemptedExpenseSubmit && !transactionRef" class="mt-1 text-[10px] font-bold text-rose-600">The bill / ref voucher no is required.</p>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5 text-xs">Bill Date</label>
                            <input type="date" name="bill_date" x-model="billDate" class="w-full text-xs font-bold rounded-xl border border-slate-200 bg-white py-2.5 px-3.5 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 text-slate-900 transition shadow-2xs">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5 text-xs">Due Date (Optional)</label>
                            <input type="date" name="due_date" x-model="dueDate" class="w-full text-xs font-bold rounded-xl border border-slate-200 bg-white py-2.5 px-3.5 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 text-slate-900 transition shadow-2xs">
                        </div>
                    </div>
                </div>

                {{-- SECTION 3: FINANCIALS, TAXES & ATTACHMENT --}}
                <div class="p-4 sm:p-5 rounded-2xl bg-white shadow-xs border border-slate-200/80 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <div class="flex items-center gap-2 text-xs font-extrabold text-slate-900 uppercase tracking-wider">
                            <div class="w-6 h-6 rounded-md bg-amber-50 text-[#a38c29] flex items-center justify-center border border-amber-200/50">
                                <i data-lucide="receipt" class="w-3.5 h-3.5"></i>
                            </div>
                            <span>3. Financial Breakdown & Attachment</span>
                        </div>
                        <span class="text-[10px] text-slate-400 font-extrabold uppercase tracking-wider">Auto GST Calculation</span>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                        {{-- Left Side: Base Amount & GST Inputs (col-6) --}}
                        <div class="lg:col-span-6 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1.5 text-xs">Base Amount (₹) <span class="text-rose-500">*</span></label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 font-bold text-xs">₹</span>
                                        <input type="number" step="0.01" name="gross_amount" x-model.number="gross" placeholder="45000.00" required
                                               class="w-full pl-8 pr-3.5 py-2.5 text-xs font-mono font-black text-slate-900 rounded-xl border bg-white focus:outline-none transition shadow-2xs"
                                               :class="(hasAttemptedExpenseSubmit && (!gross || parseFloat(gross) <= 0)) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'">
                                    </div>
                                    <p x-show="hasAttemptedExpenseSubmit && (!gross || parseFloat(gross) <= 0)" class="mt-1 text-[10px] font-bold text-rose-600">The base amount field is required.</p>
                                </div>

                                <div>
                                    <label class="block font-bold text-slate-700 mb-1.5 text-xs">GST Rate (%)</label>
                                    <div class="relative">
                                        <input type="number" step="0.01" min="0" max="100" name="gst_rate" x-model.number="gstPct" placeholder="e.g. 18" class="w-full pr-8 pl-3.5 py-2.5 text-xs font-mono font-black text-slate-900 rounded-xl border border-slate-200 bg-white focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 transition shadow-2xs">
                                        <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 font-bold text-xs">%</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                                        <button type="button" @click="gstPct = 0" class="px-2 py-0.5 rounded-lg text-[10px] font-black border transition cursor-pointer" :class="gstPct === 0 ? 'bg-[#a38c29] text-white border-[#a38c29] shadow-2xs' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200'">0%</button>
                                        <button type="button" @click="gstPct = 5" class="px-2 py-0.5 rounded-lg text-[10px] font-black border transition cursor-pointer" :class="gstPct === 5 ? 'bg-[#a38c29] text-white border-[#a38c29] shadow-2xs' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200'">5%</button>
                                        <button type="button" @click="gstPct = 12" class="px-2 py-0.5 rounded-lg text-[10px] font-black border transition cursor-pointer" :class="gstPct === 12 ? 'bg-[#a38c29] text-white border-[#a38c29] shadow-2xs' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200'">12%</button>
                                        <button type="button" @click="gstPct = 18" class="px-2 py-0.5 rounded-lg text-[10px] font-black border transition cursor-pointer" :class="gstPct === 18 ? 'bg-[#a38c29] text-white border-[#a38c29] shadow-2xs' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200'">18%</button>
                                        <button type="button" @click="gstPct = 28" class="px-2 py-0.5 rounded-lg text-[10px] font-black border transition cursor-pointer" :class="gstPct === 28 ? 'bg-[#a38c29] text-white border-[#a38c29] shadow-2xs' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200'">28%</button>
                                    </div>
                                </div>
                            </div>

                            {{-- Tax Breakdown / GST Amount Text Box Display --}}
                            <div class="grid grid-cols-2 gap-3">
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/90 shadow-2xs">
                                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-1">Calculated GST Amount</span>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-[#a38c29] font-bold text-xs">₹</span>
                                        <input type="text" readonly :value="numberFormat(gstAmount)" class="w-full pl-7 pr-3 py-1.5 text-xs font-mono font-black text-[#a38c29] rounded-lg border border-amber-200 bg-white shadow-2xs cursor-default">
                                    </div>
                                </div>
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/90 shadow-2xs">
                                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-1">Split (CGST + SGST)</span>
                                    <div class="flex items-center justify-between text-[11px] font-mono font-bold text-slate-700 py-1.5 px-2 bg-white rounded-lg border border-slate-200">
                                        <span class="inline-block cursor-help" :data-amt-words="Number((gstAmount / 2) || 0)">C: ₹ <span x-text="numberFormat(gstAmount / 2)"></span></span>
                                        <span class="text-slate-300">|</span>
                                        <span class="inline-block cursor-help" :data-amt-words="Number((gstAmount / 2) || 0)">S: ₹ <span x-text="numberFormat(gstAmount / 2)"></span></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Right Side: Executive Net Payable Card (col-6) --}}
                        <div class="lg:col-span-6">
                            <div class="p-4 rounded-2xl bg-gradient-to-br from-[#2c281b] via-[#3a3524] to-[#1f1c13] text-white border border-[#a38c29]/40 shadow-md space-y-2 relative overflow-hidden">
                                <div class="absolute -top-10 -right-10 w-32 h-32 bg-[#a38c29]/20 rounded-full blur-2xl pointer-events-none"></div>
                                <div class="relative z-10 flex items-center justify-between">
                                    <span class="text-[10px] font-black uppercase tracking-widest text-[#d4af37]">NET TOTAL PAYABLE (GROSS + GST)</span>
                                    <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase bg-[#a38c29]/30 text-amber-200 border border-[#a38c29]/50" x-text="(gstPct !== '' && gstPct !== null ? gstPct : 0) + '% GST Included'"></span>
                                </div>
                                <div class="relative z-10 text-2xl sm:text-3xl font-black font-mono text-white tracking-tight">
                                    <span class="inline-block cursor-help" :data-amt-words="Number(netTotal || 0)" x-text="formatCurrency(netTotal)">₹ 0.00</span>
                                </div>
                                <div class="relative z-10 text-[11px] font-semibold text-amber-200/80 italic line-clamp-1" x-text="inWords(Math.round(netTotal))">
                                    Rupees Zero Only
                                </div>
                                <input type="hidden" name="net_amount" :value="netTotal.toFixed(2)">
                                <input type="hidden" name="total_gst_amount" :value="gstAmount.toFixed(2)">
                                <input type="hidden" name="cgst_amount" :value="(gstAmount / 2).toFixed(2)">
                                <input type="hidden" name="sgst_amount" :value="(gstAmount / 2).toFixed(2)">
                            </div>
                        </div>
                    </div>

                    {{-- Remarks & Attach File Dropzone --}}
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 pt-1 items-start">
                        <div class="lg:col-span-8">
                            <label class="block font-bold text-slate-700 mb-1.5 text-xs">Remarks / Particulars / Work Narration <span class="text-rose-500">*</span></label>
                            <input type="text" name="narration" x-model="narration" placeholder="e.g. JCB rental for excavation work at Block A, site foundation..." required
                                   class="w-full text-xs font-semibold rounded-xl border bg-white py-2.5 px-3.5 text-slate-900 transition shadow-2xs focus:outline-none"
                                   :class="(hasAttemptedExpenseSubmit && !narration) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'">
                            <p x-show="hasAttemptedExpenseSubmit && !narration" class="mt-1 text-[10px] font-bold text-rose-600">Narration / remarks are required.</p>
                        </div>
                        <div class="lg:col-span-4">
                            <label class="block font-bold text-slate-700 mb-1.5 text-xs">Attach Invoice / Bill / Document</label>
                            <div class="py-2.5 px-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 hover:bg-amber-50/40 hover:border-[#a38c29] transition cursor-pointer relative shadow-2xs group flex items-center justify-between">
                                <input type="file" name="attachment" accept=".pdf,.png,.jpg,.jpeg" @change="handleFileUpload($event)" class="absolute inset-0 opacity-0 cursor-pointer w-full h-full z-10">
                                <div class="flex items-center gap-2 min-w-0 flex-1">
                                    <i data-lucide="paperclip" class="w-4 h-4 text-[#a38c29] shrink-0"></i>
                                    <span class="text-xs font-bold text-slate-800 truncate" x-text="fileName || 'Upload PDF / Invoice'">Upload PDF / Invoice</span>
                                </div>
                                <span class="text-[10px] font-bold text-slate-500 bg-slate-200/80 px-2 py-0.5 rounded shrink-0 ml-2" x-text="fileName ? 'Attached' : 'Browse'">Browse</span>
                            </div>
                        </div>
                    </div>
                </div> {{-- End Section 3 --}}

                </div> {{-- End Scrollable Form Content (Strictly bounds scrolling) --}}

                {{-- Executive Pinned Footer - Defaulty displayed while scrolling, right-aligned buttons --}}
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-3 shrink-0">
                    <button type="button" @click="showCreateModal = false" class="px-5 py-2.5 text-xs font-bold text-slate-700 hover:text-slate-900 border border-slate-300 hover:bg-slate-100 rounded-xl transition uppercase tracking-wider cursor-pointer shadow-2xs">
                        Cancel
                    </button>
                    <template x-if="!selectedExpense || selectedExpense.status === 'Draft'">
                        <button type="submit" form="site-expense-form" name="submit_action" value="draft" class="px-5 py-2.5 text-xs font-bold text-[#a38c29] hover:text-[#8a7522] border border-[#a38c29]/50 hover:bg-[#a38c29]/10 rounded-xl transition uppercase tracking-wider cursor-pointer inline-flex items-center gap-1.5 shadow-2xs">
                            <i data-lucide="file-text" class="w-3.5 h-3.5 text-[#a38c29]"></i>
                            <span>Save as Draft</span>
                        </button>
                    </template>
                    <button type="submit" form="site-expense-form" name="submit_action" value="submit" class="px-6 py-2.5 bg-gradient-to-r from-[#a38c29] via-[#947e24] to-[#8a7522] hover:from-[#8a7522] hover:to-[#73611c] text-white text-xs font-black rounded-xl transition-all shadow-md shadow-[#a38c29]/25 hover:shadow-lg hover:shadow-[#a38c29]/35 uppercase tracking-wider cursor-pointer border border-[#a38c29]/40">
                        <span x-text="selectedExpense ? 'Update Site Expense' : 'Add Site Expense'">Add Site Expense</span>
                    </button>
                </div>

            </form>

        </div>
    </div>

    {{-- ULTRA-EXECUTIVE POPUP MODAL FOR VIEWING SITE EXPENSE VOUCHER DETAILS --}}
    <div x-show="showViewModal" 
         x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
        
        {{-- Modal Dialog Container (No bg-white on container to prevent white fringe) --}}
        <div class="relative w-full max-w-5xl xl:max-w-6xl rounded-2xl shadow-2xl overflow-hidden max-h-[92vh] flex flex-col my-auto border-0 ring-0 outline-none"
             @click.away="showViewModal = false">
            
            {{-- Header (Flush Dark Header - zero white border) --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-5 flex-shrink-0">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-semibold uppercase tracking-widest mb-1">Site Expense Management</p>
                        <h2 class="text-lg font-extrabold text-white" x-text="'View Voucher — ' + (selectedExpense?.voucher_number || '')"></h2>
                    </div>
                    <button type="button" @click="showViewModal = false" class="text-slate-400 hover:text-white transition cursor-pointer p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            {{-- Modal Body --}}
            <div class="p-4 sm:p-6 space-y-4 sm:space-y-5 text-xs sm:text-sm bg-white overflow-y-auto flex-1">
                
                {{-- Top Details & Financial Grid --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                    {{-- LEFT COLUMN: VOUCHER DETAILS & JOURNAL POSTING (7 Cols) --}}
                    <div class="lg:col-span-7 space-y-5">
                        
                        {{-- Voucher Details Card --}}
                        <div class="p-4.5 sm:p-5 rounded-2xl bg-white shadow-xs border border-slate-200/80 space-y-3.5">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                                <h4 class="text-xs sm:text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-2">
                                    <i data-lucide="file-check" class="w-4.5 h-4.5 text-[#a38c29]"></i>
                                    Voucher Metadata & Payee
                                </h4>
                                <span x-text="selectedExpense?.status === 'Pending' ? 'Pending Approval' : (selectedExpense?.status || 'Pending')" 
                                      class="px-3.5 py-1 rounded-full text-xs font-black uppercase tracking-wider shadow-2xs"
                                      :class="{
                                          'bg-emerald-100 text-emerald-800 border border-emerald-200': selectedExpense?.status === 'Approved',
                                          'bg-amber-100 text-amber-800 border border-amber-200': selectedExpense?.status === 'Pending',
                                          'bg-slate-100 text-slate-800 border border-slate-200': selectedExpense?.status === 'Draft',
                                          'bg-rose-100 text-rose-800 border border-rose-200': selectedExpense?.status === 'Rejected'
                                      }">
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-y-4 gap-x-6 text-xs sm:text-sm">
                                <div>
                                    <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider block mb-0.5">Voucher Number</span>
                                    <span class="font-mono font-black text-slate-900 block" x-text="selectedExpense?.voucher_number || 'EXP-2026-0003'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider block mb-0.5">Voucher Date</span>
                                    <span class="font-bold text-slate-900 block" x-text="selectedExpense?.voucher_date || '09 Sep 2026'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider block mb-0.5">Project Name</span>
                                    <span class="font-bold text-slate-900 block" x-text="selectedExpense?.project_name || 'Tabasco Hindustan Infra Developers Pvt. Ltd'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider block mb-0.5">Payee Name</span>
                                    <span class="font-black text-slate-900 block" x-text="selectedExpense?.payee_name || 'Basheer'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider block mb-0.5">Payee Type</span>
                                    <span class="font-bold text-blue-600 block" x-text="selectedExpense?.payee_type || 'Registered Payee'"></span>
                                </div>
                                <div class="col-span-2">
                                    <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider block mb-0.5">Expense Category</span>
                                    <span class="font-extrabold text-slate-900 block" x-text="selectedExpense?.category_name || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider block mb-0.5">Payment Source Account</span>
                                    <span class="font-bold text-slate-800 block" x-text="selectedExpense?.payment_source || 'HDFC - A/c 0678'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider block mb-0.5">Transaction Ref / UTR</span>
                                    <span class="font-mono font-bold text-slate-800 block" x-text="selectedExpense?.transaction_ref || 'JCB/0525/0148'"></span>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-slate-100">
                                <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider block mb-1.5">Narration / Particulars</span>
                                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/60 text-slate-700 text-xs leading-relaxed" x-text="selectedExpense?.narration || 'JCB rental for excavation work – Block A (Month of May 2025)'"></div>
                            </div>
                        </div>

                        {{-- Double-Entry Journal Posting Card --}}
                        <div class="p-4.5 sm:p-5 rounded-2xl bg-white shadow-xs border border-slate-200/80 space-y-3.5">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                                <h4 class="text-xs sm:text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-2">
                                    <i data-lucide="book-open" class="w-4.5 h-4.5 text-blue-600"></i>
                                    Double-Entry Journal Posting
                                </h4>
                                <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 text-[10px] font-black rounded-md uppercase tracking-wider border border-emerald-200/60">Auto-Posted</span>
                            </div>

                            <div class="overflow-x-auto rounded-xl border border-slate-100">
                                <table class="w-full text-xs text-left border-collapse">
                                    <thead>
                                        <tr class="bg-slate-100/70 text-slate-600 font-extrabold uppercase text-[10px]">
                                            <th class="py-3 px-4">Particulars Account</th>
                                            <th class="py-3 px-4 text-right">Debit (Dr ₹)</th>
                                            <th class="py-3 px-4 text-right">Credit (Cr ₹)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 font-semibold text-xs">
                                        <tr class="hover:bg-slate-50 transition">
                                            <td class="py-3 px-4 font-bold text-slate-900" x-text="selectedExpense?.category_name || 'Site Expense Account'"></td>
                                            <td class="py-3 px-4 text-right font-mono font-black text-slate-900"><span class="inline-block cursor-help" :data-amt-words="Number(String(selectedExpense?.net_amount || '0').replace(/,/g, ''))" x-text="'₹ ' + (selectedExpense?.net_amount || '531,000.00')"></span></td>
                                            <td class="py-3 px-4 text-right font-mono text-slate-400">-</td>
                                        </tr>
                                        <tr class="hover:bg-slate-50 transition">
                                            <td class="py-3 px-4 font-bold text-slate-900" x-text="selectedExpense?.payment_source || 'Bank / Loan Account'"></td>
                                            <td class="py-3 px-4 text-right font-mono text-slate-400">-</td>
                                            <td class="py-3 px-4 text-right font-mono font-black text-slate-900"><span class="inline-block cursor-help" :data-amt-words="Number(String(selectedExpense?.net_amount || '0').replace(/,/g, ''))" x-text="'₹ ' + (selectedExpense?.net_amount || '531,000.00')"></span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>

                    {{-- RIGHT COLUMN: FINANCIAL BREAKDOWN & ATTACHMENT (5 Cols) --}}
                    <div class="lg:col-span-5 space-y-5">
                        
                        {{-- Financial Breakdown Card --}}
                        <div class="p-4.5 sm:p-5 rounded-2xl bg-white shadow-xs border border-slate-200/80 space-y-3.5">
                            <h4 class="text-xs sm:text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-2 border-b border-slate-100 pb-3">
                                <i data-lucide="calculator" class="w-4.5 h-4.5 text-[#a38c29]"></i>
                                Financial Breakdown
                            </h4>

                            <div class="space-y-3 text-xs sm:text-sm">
                                <div class="flex items-center justify-between text-slate-600">
                                    <span class="font-bold">Gross Amount</span>
                                    <span class="font-mono font-black text-slate-900 text-sm inline-block cursor-help" :data-amt-words="Number(String(selectedExpense?.gross_amount || '0').replace(/,/g, ''))" x-text="'₹ ' + (selectedExpense?.gross_amount || '0.00')"></span>
                                </div>
                                <template x-if="parseFloat(selectedExpense?.gst_amount?.replace(/,/g, '') || 0) > 0">
                                    <div class="flex items-center justify-between text-slate-600">
                                        <span class="font-bold" x-text="'GST Tax Amount' + (selectedExpense?.gst_rate ? ' (' + selectedExpense.gst_rate + '%)' : '')">GST Tax Amount</span>
                                        <span class="font-mono font-bold text-slate-800 inline-block cursor-help" :data-amt-words="Number(String(selectedExpense?.gst_amount || '0').replace(/,/g, ''))" x-text="'₹ ' + selectedExpense.gst_amount"></span>
                                    </div>
                                </template>
                                
                                {{-- Total Net Paid Executive Box --}}
                                <div class="p-3.5 rounded-xl bg-[#a38c29] text-white shadow-md flex items-center justify-between gap-3">
                                    <div>
                                        <span class="text-xs font-black uppercase tracking-wider block opacity-95">Total Net Paid</span>
                                        <span class="text-[10px] opacity-80 font-bold uppercase tracking-wider">Incl. Taxes & Levies</span>
                                    </div>
                                    <span class="font-mono text-lg sm:text-xl font-black text-white shrink-0 inline-block cursor-help" :data-amt-words="Number(String(selectedExpense?.net_amount || '0').replace(/,/g, ''))" x-text="selectedExpense?.net_amount ? ('₹ ' + selectedExpense.net_amount) : '₹ 0.00'"></span>
                                </div>
                            </div>
                        </div>

                        {{-- Attachment Document Card --}}
                        <div class="p-4.5 sm:p-5 rounded-2xl bg-white shadow-xs border border-slate-200/80 space-y-3.5">
                            <h4 class="text-xs sm:text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-2 border-b border-slate-100 pb-3.5">
                                <i data-lucide="paperclip" class="w-4.5 h-4.5 text-blue-600"></i>
                                Attachment Document
                            </h4>

                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-center gap-3 truncate">
                                    <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200/60 text-[#a38c29] flex items-center justify-center shrink-0">
                                        <i data-lucide="file-text" class="w-5 h-5"></i>
                                    </div>
                                    <div class="truncate">
                                        <span class="font-extrabold text-slate-800 text-xs block truncate" x-text="selectedExpense?.attachment_url && selectedExpense?.attachment_url !== '#' ? 'Voucher_Receipt.pdf' : 'Site_Expense_Bill.pdf'">Voucher_Receipt.pdf</span>
                                        <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">PDF Document</span>
                                    </div>
                                </div>
                                <a :href="selectedExpense?.attachment_url || '#'" target="_blank" class="px-4 py-2.5 rounded-xl bg-[#a38c29] hover:bg-[#8a741f] text-white font-black text-xs shrink-0 transition shadow-sm shadow-[#a38c29]/20 flex items-center justify-center gap-1.5 cursor-pointer">
                                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                    <span>View Document</span>
                                </a>
                            </div>
                        </div>

                    </div>

                </div>

            </div>

            {{-- Modal Footer Bar --}}
            <div class="px-6 py-3.5 bg-white flex items-center justify-between shrink-0">
                <span class="text-xs text-slate-400 font-semibold">HindustanERP • Site Expense Management</span>
                <div class="flex items-center gap-2.5">
                    <template x-if="selectedExpense?.voucher_id">
                        <a :href="'{{ url('vouchers') }}/' + selectedExpense.voucher_id + '/payment-voucher-print'" 
                           target="_blank" 
                           class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-[#a38c29] text-white font-bold text-xs uppercase tracking-wide transition cursor-pointer flex items-center gap-1.5 shadow-sm border-0">
                            <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>Print Voucher</span>
                        </a>
                    </template>

                    <template x-if="selectedExpense?.status === 'Approved' && parseFloat(selectedExpense?.raw_balance_amount || 0) > 0">
                        <button type="button" 
                                @click="showViewModal = false; openDisburseModal(selectedExpense)" 
                                class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs uppercase tracking-wide transition cursor-pointer flex items-center gap-1.5 shadow-sm border-0">
                            <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            <span>Release Payment</span>
                        </button>
                    </template>

                    <button type="button" 
                            @click="showViewModal = false; openConfirmModal('reject', selectedExpense?.id, selectedExpense?.voucher_number)" 
                            class="px-3.5 py-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs uppercase tracking-wide transition cursor-pointer flex items-center gap-1.5 border border-rose-200">
                        <i data-lucide="x-circle" class="w-4 h-4 text-rose-600"></i>
                        <span>Reject</span>
                    </button>

                    <template x-if="selectedExpense?.status !== 'Approved'">
                        <button type="button" 
                                @click="showViewModal = false; openConfirmModal('approve', selectedExpense?.id, selectedExpense?.voucher_number)" 
                                class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs uppercase tracking-wide transition cursor-pointer flex items-center gap-1.5 shadow-sm border-0">
                            <i data-lucide="check-circle" class="w-4 h-4 text-white"></i>
                            <span>Approve</span>
                        </button>
                    </template>

                    <button type="button" @click="showViewModal = false; openEditModal(selectedExpense);" class="px-4 py-2 rounded-lg bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-bold transition shadow-lg shadow-[#a38c29]/30 uppercase tracking-wide cursor-pointer flex items-center gap-1.5 border-0">
                        <i data-lucide="pencil" class="w-3.5 h-3.5 text-white"></i>
                        <span>Edit Expense</span>
                    </button>
                    <button type="button" @click="showViewModal = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 rounded-lg transition uppercase tracking-wide cursor-pointer">
                        Close
                    </button>
                </div>
            </div>

        </div>
    </div>

    {{-- ── PAYMENT DISBURSEMENT MODAL (OPENS VOUCHER IN NEW TAB & AUTO-REFRESHES STATUS) ── --}}
    <div x-show="disburseModalOpen" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
        
        <div class="bg-slate-900 rounded-2xl max-w-4xl w-full shadow-2xl overflow-hidden my-auto flex flex-col max-h-[92vh] border-0 ring-0 outline-none" @click.away="disburseModalOpen = false">
            {{-- Dark Header --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-3.5 flex-shrink-0 border-b border-amber-500/20">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-semibold uppercase tracking-widest mb-0.5">Payment Disbursement</p>
                        <h2 class="text-base sm:text-lg font-extrabold text-white">Disburse Site Expense &amp; Print Voucher</h2>
                    </div>
                    <button type="button" @click="disburseModalOpen = false" class="text-slate-400 hover:text-white transition cursor-pointer p-1 rounded-lg hover:bg-white/10">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <form :action="disburseExpense ? ('{{ url('site-expenses') }}/' + disburseExpense.id + '/disburse') : '#'" 
                  method="POST" 
                  target="_blank" 
                  novalidate 
                  @submit="if(!validateDisburse()) { $event.preventDefault(); } else { disburseModalOpen = false; setTimeout(() => window.location.reload(), 1200); }" 
                  class="flex flex-col flex-1 overflow-hidden bg-white">
                @csrf

                <div class="p-5 space-y-3 overflow-y-auto flex-1" @scroll.passive="closeDisburseDropdowns()">
                    <!-- Summary Card -->
                    <div class="p-3 bg-slate-50 border border-slate-200/90 rounded-xl grid grid-cols-3 gap-3 text-center text-xs">
                        <div class="border-r border-slate-200/80 pr-2">
                            <span class="block text-[9.5px] font-bold text-slate-500 uppercase tracking-wider">VOUCHER NO.</span>
                            <span class="text-xs font-mono font-extrabold text-slate-900 mt-0.5 block" x-text="disburseExpense?.voucher_number || ''"></span>
                        </div>
                        <div class="border-r border-slate-200/80 pr-2">
                            <span class="block text-[9.5px] font-bold text-slate-500 uppercase tracking-wider">NET APPROVED</span>
                            <span class="text-xs font-mono font-extrabold text-blue-900 mt-0.5 inline-block cursor-help" :data-amt-words="Number(String(disburseExpense?.net_amount || '0').replace(/,/g, ''))" x-text="disburseExpense ? '₹' + numberFormat(disburseExpense?.net_amount || 0) : ''"></span>
                        </div>
                        <div>
                            <span class="block text-[9.5px] font-bold text-rose-700 uppercase tracking-wider">OUTSTANDING BAL.</span>
                            <span class="text-xs font-mono font-extrabold text-rose-700 mt-0.5 inline-block cursor-help" :data-amt-words="Number(String(disburseExpense?.balance_amount || '0').replace(/,/g, ''))" x-text="disburseExpense ? '₹' + numberFormat(disburseExpense?.balance_amount || 0) : ''"></span>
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
                                        @click="disbursePaidAmount = disburseExpense ? disburseExpense.balance_amount : '';"
                                        class="text-[10px] font-bold text-[#a38c29] hover:underline cursor-pointer">
                                    Pay Full Balance
                                </button>
                            </div>
                            <input type="number" step="0.01" min="0.01" name="paid_amount" x-ref="disbursePaidAmountRef" x-model="disbursePaidAmount" :max="disburseExpense ? disburseExpense.balance_amount : null" placeholder="Enter amount to pay (e.g. 50000)..." required
                                   class="w-full px-3 py-2 border rounded-xl text-xs font-mono font-black text-slate-900 focus:outline-none transition-all shadow-2xs"
                                   :class="(hasAttemptedDisburseSubmit && (!disbursePaidAmount || parseFloat(disbursePaidAmount) <= 0 || (disburseExpense && parseFloat(disbursePaidAmount) > parseFloat(disburseExpense?.balance_amount || 0)))) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'bg-slate-50 hover:bg-white focus:bg-white border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'">
                            <p x-show="hasAttemptedDisburseSubmit && (!disbursePaidAmount || parseFloat(disbursePaidAmount) <= 0)" class="mt-1 text-[10px] font-bold text-rose-600">The amount field is required.</p>
                            <p x-show="disburseExpense && disbursePaidAmount && parseFloat(disbursePaidAmount) > parseFloat(disburseExpense?.balance_amount || 0)" class="mt-1 text-[10px] font-bold text-rose-600">Amount cannot exceed outstanding balance of ₹<span x-text="numberFormat(disburseExpense?.balance_amount || 0)"></span>.</p>
                            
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
                            <input type="hidden" name="payment_source_type" :value="disburseSourceType">
                            <button type="button"
                                    @click="disburseBankOpen = false; disburseLoanOpen = false; disburseModeOpen = false; disburseSourceOpen = !disburseSourceOpen; if (disburseSourceOpen) { const trg = $el; $nextTick(() => { disburseSourcePopStyle = calcModalDropdownPos(trg, 150); }); }"
                                    class="erp-dropdown-trigger"
                                    :class="disburseSourceOpen ? 'active' : ''"
                                    style="height: auto; padding: 0.5rem 0.75rem; line-height: 1rem; font-size: 0.75rem; background-color: #f6f5f4;">
                                <span class="truncate font-bold text-slate-900" x-text="disburseSourceType === 'loan' ? 'Project Bank Loan' : 'Company Bank Account'">Company Bank Account</span>
                                <svg class="w-4 h-4 text-[#a38c29] transition-transform duration-200 shrink-0 ml-1.5" :class="disburseSourceOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="disburseSourceOpen" x-cloak :style="disburseSourcePopStyle" class="erp-dropdown-popover" style="display: none;">
                                <div class="overflow-y-auto divide-y divide-slate-100">
                                    <div @click="disburseSourceType = 'bank'; disburseSourceOpen = false;"
                                         class="erp-dropdown-option"
                                         :class="disburseSourceType === 'bank' ? 'selected' : ''">
                                        <span>Company Bank Account</span>
                                    </div>
                                    <div @click="disburseSourceType = 'loan'; disburseSourceOpen = false;"
                                         class="erp-dropdown-option"
                                         :class="disburseSourceType === 'loan' ? 'selected' : ''">
                                        <span>Project Bank Loan</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div x-show="disburseSourceType === 'bank'" class="relative" @click.outside="disburseBankOpen = false">
                            <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">DISBURSE FROM BANK ACCOUNT <span class="text-rose-500 font-bold">*</span></label>
                            <input type="hidden" name="company_bank_account_id" :value="disburseBankId" :required="disburseSourceType === 'bank'">

                            <!-- Trigger Button -->
                            <div @click="disburseBankOpen = !disburseBankOpen; if(disburseBankOpen) $nextTick(() => $refs.disburseBankSearchRef?.focus())"
                                 class="w-full min-h-[38px] px-3 py-2 border rounded-xl text-xs font-bold text-slate-800 cursor-pointer flex items-center justify-between transition shadow-2xs"
                                 :class="(hasAttemptedDisburseSubmit && disburseSourceType === 'bank' && !disburseBankId) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'bg-slate-50 hover:bg-white border-slate-200 hover:border-[#a38c29]/60'">
                                <template x-if="disburseSelectedAccount">
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="px-2 py-0.5 bg-[#a38c29]/15 text-[#8a7522] rounded-md font-bold text-[10px]" x-text="disburseSelectedAccount.bank_name"></span>
                                        <span class="font-bold text-slate-800 truncate" x-text="disburseSelectedAccount.account_name || disburseSelectedAccount.bank_name"></span>
                                        <span class="text-slate-500 text-[10px] font-mono shrink-0" x-text="'(A/C: ' + (disburseSelectedAccount.account_number || '—') + ')'"></span>
                                    </div>
                                </template>
                                <template x-if="!disburseSelectedAccount">
                                    <span class="text-slate-400 font-normal">Select Company Bank Account...</span>
                                </template>
                                <svg class="w-4 h-4 text-slate-400 transition-transform shrink-0 ml-1.5" :class="disburseBankOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                            <p x-show="hasAttemptedDisburseSubmit && disburseSourceType === 'bank' && !disburseBankId" class="mt-1 text-[10px] font-bold text-rose-600">The bank account field is required.</p>

                            {{-- Selected Bank Balance in Words --}}
                            <div class="mt-1.5 flex items-baseline justify-between gap-2 text-[11px]" x-show="disburseSelectedAccount">
                                <span class="text-slate-500 font-medium shrink-0">Selected Bank Balance:</span>
                                <span class="text-[10.5px] text-[#8a7522] italic font-semibold text-right leading-tight" 
                                      x-text="numberToWords(disburseSelectedAccount?.current_balance || 0)"></span>
                            </div>

                            <!-- Dropdown Search Menu -->
                            <div x-show="disburseBankOpen" x-transition class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl overflow-hidden max-h-56 flex flex-col" style="display: none;">
                                <div class="p-2 border-b border-slate-100 bg-slate-50 sticky top-0 z-10">
                                    <div class="relative">
                                        <input type="text" x-ref="disburseBankSearchRef" x-model="disburseBankSearch" placeholder="Search bank name, account no, branch..." class="w-full pl-7 pr-3 py-1 bg-white border border-slate-200 rounded-lg text-xs font-medium focus:outline-none focus:border-[#a38c29] focus:ring-1 focus:ring-[#a38c29]">
                                        <svg class="w-3 h-3 text-slate-400 absolute left-2 top-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    </div>
                                </div>
                                <div class="overflow-y-auto divide-y divide-slate-100">
                                    <template x-for="acc in filteredDisburseBankAccounts" :key="acc.id">
                                        <div @click="disburseBankId = acc.id; disburseBankOpen = false; disburseBankSearch = ''"
                                             class="px-3 py-2 hover:bg-[#a38c29]/10 cursor-pointer flex items-center justify-between text-xs transition-colors"
                                             :class="disburseBankId == acc.id ? 'bg-[#a38c29]/10 font-bold border-l-4 border-l-[#a38c29]' : ''">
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
                                    <template x-if="filteredDisburseBankAccounts.length === 0">
                                        <div class="p-3 text-center text-xs text-slate-400 italic">No matching company bank accounts found.</div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div x-show="disburseSourceType === 'loan'" style="display: none;" class="relative" @click.outside="disburseLoanOpen = false">
                            <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">SELECT PROJECT LOAN <span class="text-rose-500 font-bold">*</span></label>
                            <input type="hidden" name="loan_id" :value="disburseLoanId">
                            <button type="button"
                                    @click="disburseSourceOpen = false; disburseBankOpen = false; disburseModeOpen = false; disburseLoanOpen = !disburseLoanOpen; if (disburseLoanOpen) { const trg = $el; $nextTick(() => { disburseLoanPopStyle = calcModalDropdownPos(trg, 220); }); }"
                                    class="erp-dropdown-trigger"
                                    :class="disburseLoanOpen ? 'active' : ''"
                                    :style="'height: auto; padding: 0.5rem 0.75rem; line-height: 1rem; font-size: 0.75rem; ' + ((hasAttemptedDisburseSubmit && disburseSourceType === 'loan' && !disburseLoanId) ? 'background-color: rgba(255, 241, 242, 0.4); border-color: #f43f5e !important;' : 'background-color: #f6f5f4;')">
                                <span class="truncate font-bold"
                                      :class="disburseLoanId ? 'text-slate-900' : 'text-slate-400'"
                                      x-text="getDisburseLoanLabel(disburseLoanId)">Select Project Loan</span>
                                <svg class="w-4 h-4 text-[#a38c29] transition-transform duration-200 shrink-0 ml-1.5" :class="disburseLoanOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="disburseLoanOpen" x-cloak :style="disburseLoanPopStyle" class="erp-dropdown-popover" style="display: none;">
                                <div class="overflow-y-auto divide-y divide-slate-100">
                                    <div @click="disburseLoanId = ''; disburseLoanOpen = false;"
                                         class="erp-dropdown-option"
                                         :class="!disburseLoanId ? 'selected-all' : ''">
                                        <span>Select Project Loan</span>
                                    </div>
                                    <template x-for="loan in modalLoansList" :key="loan.id">
                                        <div @click="disburseLoanId = String(loan.id); disburseLoanOpen = false;"
                                             class="erp-dropdown-option"
                                             :class="String(disburseLoanId) === String(loan.id) ? 'selected' : ''">
                                            <span class="truncate" x-text="loan.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <p x-show="hasAttemptedDisburseSubmit && disburseSourceType === 'loan' && !disburseLoanId" class="mt-1 text-[10px] font-bold text-rose-600">The loan account field is required.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3.5">
                        <div class="relative" @click.outside="disburseModeOpen = false">
                            <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">PAYMENT MODE <span class="text-rose-500 font-bold">*</span></label>
                            <input type="hidden" name="payment_mode" :value="disbursePaymentMode">
                            <button type="button"
                                    @click="disburseSourceOpen = false; disburseBankOpen = false; disburseLoanOpen = false; disburseModeOpen = !disburseModeOpen; if (disburseModeOpen) { const trg = $el; $nextTick(() => { disburseModePopStyle = calcModalDropdownPos(trg, 210); }); }"
                                    class="erp-dropdown-trigger"
                                    :class="disburseModeOpen ? 'active' : ''"
                                    :style="'height: auto; padding: 0.5rem 0.75rem; line-height: 1rem; font-size: 0.75rem; ' + ((hasAttemptedDisburseSubmit && !disbursePaymentMode) ? 'background-color: rgba(255, 241, 242, 0.4); border-color: #f43f5e !important;' : 'background-color: #f6f5f4;')">
                                <span class="truncate font-bold"
                                      :class="disbursePaymentMode ? 'text-slate-900' : 'text-slate-400'"
                                      x-text="getDisburseModeLabel(disbursePaymentMode)">Cheque</span>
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
                            <input type="text" name="reference_no" x-model="disburseRefNo" placeholder="e.g. UTR123456789 or Chq #000123" required
                                   class="w-full px-3 py-2 border rounded-xl text-xs font-bold text-slate-900 focus:outline-none transition-all shadow-2xs"
                                   :class="(hasAttemptedDisburseSubmit && !disburseRefNo) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'bg-slate-50 hover:bg-white focus:bg-white border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'">
                            <p x-show="hasAttemptedDisburseSubmit && !disburseRefNo" class="mt-1 text-[10px] font-bold text-rose-600">The reference number field is required.</p>
                        </div>
                    </div>
                    <div>
                        <label class="flex items-start gap-2 cursor-pointer p-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100/50 transition">
                            <div class="pt-0.5">
                                <input type="checkbox" name="is_historical" value="1" class="w-4 h-4 text-[#a38c29] bg-white border-slate-300 rounded focus:ring-[#a38c29] focus:ring-2 cursor-pointer">
                            </div>
                            <div class="flex flex-col">
                                <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">Is Historical <span class="text-slate-400 normal-case font-medium tracking-normal ml-1">(Bypass Bank Balance)</span></span>
                                <span class="text-[10px] text-slate-500 font-medium">Voucher is created but the company bank balance is not updated and it will not reflect on the Treasury.</span>
                            </div>
                        </label>
                    </div>
                    <!-- ── LIVE BANK BALANCE & EXPENSE OUTFLOW ANALYSIS STRIP (WHEN SOURCE IS BANK) ── -->
                    <div x-show="disburseSourceType === 'bank'" class="p-3.5 bg-slate-50 border border-slate-200/90 rounded-2xl shadow-2xs space-y-2.5">
                        <div class="flex items-center justify-between border-b border-slate-200/80 pb-2.5">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                <span class="text-[10px] font-black uppercase tracking-wider text-slate-800">Bank Balance &amp; Expense Outflow Analysis</span>
                            </div>
                            <div>
                                <span x-show="isDisburseBankSufficient()" class="px-2.5 py-1 rounded-full text-[9.5px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300 inline-flex items-center gap-1 shadow-2xs">
                                    <svg class="w-3 h-3 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    <span>Sufficient Bank Balance</span>
                                </span>
                                <span x-show="!isDisburseBankSufficient()" class="px-2.5 py-1 rounded-full text-[9.5px] font-black bg-rose-100 text-rose-800 border border-rose-300 inline-flex items-center gap-1 shadow-2xs">
                                    <svg class="w-3 h-3 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span class="inline-block cursor-help" :data-amt-words="Number(getDisburseShortfall() || 0)">Insufficient Funds: ₹<span x-text="numberFormat(getDisburseShortfall())"></span></span>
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
                                <div class="font-mono font-black text-slate-900 text-xl sm:text-2xl mt-0.5"><span class="inline-block cursor-help" :data-amt-words="Number(getDisburseBankBalance() || 0)" x-text="'₹ ' + numberFormat(getDisburseBankBalance())"></span></div>
                                
                                <div class="mt-3 pt-2.5 border-t border-slate-100 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-600">Post-Payment:</span>
                                        <strong class="font-mono font-black text-base sm:text-lg inline-block cursor-help" :class="getDisbursePostBankBalance() >= 0 ? 'text-emerald-700' : 'text-rose-600'" :data-amt-words="Number(getDisbursePostBankBalance() || 0)" x-text="'₹ ' + numberFormat(getDisbursePostBankBalance())"></strong>
                                    </div>
                                    <div class="flex items-center justify-between text-xs pt-1.5 border-t border-slate-50">
                                        <span class="text-slate-500 font-semibold">Bank:</span>
                                        <span class="font-black text-slate-900 text-xs sm:text-sm" x-text="disburseSelectedAccount?.bank_name || '-'"></span>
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
                                <div class="font-mono font-black text-xl sm:text-2xl mt-0.5" :class="getDisburseRemaining() == 0 ? 'text-emerald-700' : 'text-rose-700'"><span class="inline-block cursor-help" :data-amt-words="Number(getDisburseRemaining() || 0)" x-text="'₹ ' + numberFormat(getDisburseRemaining())"></span></div>
                                
                                <div class="mt-3 pt-2.5 border-t border-slate-100 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-600">Current Due:</span>
                                        <span class="font-mono font-black text-base sm:text-lg text-slate-800 inline-block cursor-help" :data-amt-words="Number(String(disburseExpense?.balance_amount || '0').replace(/,/g, ''))" x-text="'₹ ' + numberFormat(disburseExpense ? disburseExpense.balance_amount : 0)"></span>
                                    </div>
                                    <div class="flex items-center justify-between text-xs pt-1.5 border-t border-slate-50">
                                        <span class="text-slate-500 font-semibold">Voucher:</span>
                                        <span class="font-mono font-black text-slate-900 text-xs sm:text-sm" x-text="disburseExpense ? disburseExpense.voucher_number : '-'"></span>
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

                <!-- Pinned Footer -->
                <div class="p-3.5 px-6 flex items-center justify-end gap-3 border-t border-slate-100 bg-slate-50 flex-shrink-0">
                    <button type="button" @click="disburseModalOpen = false" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-extrabold uppercase rounded-xl transition cursor-pointer">CANCEL</button>
                    <button type="submit" class="px-5 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-extrabold uppercase tracking-wider rounded-xl transition shadow-md shadow-[#a38c29]/20 border border-[#a38c29]/40 cursor-pointer flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>RELEASE PAYMENT &amp; PRINT VOUCHER</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- CUSTOM DESIGNED CONFIRMATION MODAL (REJECT / DELETE / APPROVE) --}}
    <div x-show="showConfirmModal"
         x-cloak
         class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">

        <div class="w-full max-w-md rounded-2xl shadow-2xl overflow-hidden border-0 ring-0 outline-none" @click.away="showConfirmModal = false">

            {{-- Header (Flush Dark Header - zero white border) --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-5 flex-shrink-0">
                <div class="absolute -top-10 -right-10 w-32 h-32 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between gap-4">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-semibold uppercase tracking-widest mb-1" x-text="confirmType === 'approve' ? 'Action Confirmation' : 'Security Verification'"></p>
                        <h2 class="text-base font-extrabold text-white"
                            x-text="confirmType === 'reject' ? 'Reject Voucher' : (confirmType === 'delete' ? 'Delete Site Expense' : 'Approve Voucher')"></h2>
                    </div>
                    <button type="button" @click="showConfirmModal = false" class="text-slate-400 hover:text-white transition cursor-pointer p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            {{-- Simple, Clean, User-Friendly Body --}}
            <div class="p-6 bg-white text-center">
                <template x-if="confirmType === 'approve'">
                    <div class="space-y-3">
                        <p class="text-sm text-slate-700 font-medium">
                            Are you sure you want to approve voucher <strong class="font-mono text-slate-900 bg-slate-100 px-2 py-0.5 rounded" x-text="confirmVoucherNumber"></strong>?
                        </p>
                    </div>
                </template>

                <template x-if="confirmType === 'reject'">
                    <div class="space-y-3">
                        <p class="text-sm text-slate-700 font-medium">
                            Are you sure you want to reject voucher <strong class="font-mono text-slate-900 bg-slate-100 px-2 py-0.5 rounded" x-text="confirmVoucherNumber"></strong>?
                        </p>
                    </div>
                </template>

                <template x-if="confirmType === 'delete'">
                    <div class="space-y-3">
                        <p class="text-sm text-slate-700 font-medium">
                            Are you sure you want to delete voucher <strong class="font-mono text-slate-900 bg-slate-100 px-2 py-0.5 rounded" x-text="confirmVoucherNumber"></strong>?
                        </p>
                    </div>
                </template>
            </div>

            {{-- Footer --}}
            <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-end gap-2.5 bg-white">
                <button type="button" @click="showConfirmModal = false"
                        class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 rounded-lg transition uppercase tracking-wide cursor-pointer bg-white">
                    Cancel
                </button>

                <button x-show="confirmType === 'reject'" type="button"
                        @click="document.getElementById('reject-form-' + confirmExpenseId).submit()"
                        class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-lg transition uppercase tracking-wide shadow-md cursor-pointer border-0">
                    Reject Voucher
                </button>

                <button x-show="confirmType === 'delete'" type="button"
                        @click="document.getElementById('delete-form-' + confirmExpenseId).submit()"
                        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-lg transition uppercase tracking-wide shadow-md cursor-pointer border-0">
                    Delete Voucher
                </button>

                <button x-show="confirmType === 'approve'" type="button"
                        @click="document.getElementById('approve-form-' + confirmExpenseId).submit()"
                        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg transition uppercase tracking-wide shadow-md cursor-pointer border-0">
                    Approve Voucher
                </button>
            </div>

        </div>
    </div>

</div>

<script>
function siteExpensesDashboard() {
    return {
        filterSearch: '{{ request('search', '') }}',
        filterProjectId: '{{ request('project_id', ($projects->firstWhere('is_active', true) ?? $projects->first())?->id ?? '') }}',
        filterFinancialYear: '{{ request('financial_year', 'All') }}',
        filterCategoryCode: '{{ request('category_code', '') }}',
        filterPaymentSource: '{{ request('payment_source', '') }}',
        filterPaymentMode: '{{ request('payment_mode', '') }}',
        filterStatusTab: '{{ request('status', 'all') }}',
        projectFilterOpen: false,
        fyFilterOpen: false,
        categoryFilterOpen: false,
        sourceFilterOpen: false,
        modeFilterOpen: false,
        isLoading: false,
        _loadingTimer: null,
        currentPage: 1,
        perPage: 10,
        perPageDropdownOpen: false,
        filteredRowCount: {{ $siteExpenses->count() }},
        getEffectivePerPage() {
            if (this.perPage === 'all') {
                return Math.max(this.filteredRowCount, 1);
            }
            const n = parseInt(this.perPage, 10);
            return (!isNaN(n) && n > 0) ? n : 10;
        },
        getTotalPages() {
            return Math.max(1, Math.ceil(this.filteredRowCount / this.getEffectivePerPage()));
        },
        getPageNumbers() {
            const total = this.getTotalPages();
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
        projectNames: @json($projects->pluck('name', 'id')),
        categoryNames: @json($expenseCategories),
        bankSourceNames: @json($bankAccounts->mapWithKeys(fn($b) => [$b->id => $b->bank_name . ($b->account_name ? ' ('.$b->account_name.')' : '')])),
        counts: {
            all: {{ $tabCounts['all'] ?? count($siteExpenses) }},
            draft: {{ $tabCounts['draft'] ?? 0 }},
            pending: {{ $tabCounts['pending'] ?? 0 }},
            approved: {{ $tabCounts['approved'] ?? 0 }},
            rejected: {{ $tabCounts['rejected'] ?? 0 }},
            posted: {{ $tabCounts['posted'] ?? 0 }},
        },
        allExpensesList: {!! json_encode($siteExpenses->map(function($exp, $idx) {
            $formattedDate = $exp->voucher_date ? \Carbon\Carbon::parse($exp->voucher_date)->format('d-M-Y') : '—';
            $rawDate = $exp->voucher_date ? \Carbon\Carbon::parse($exp->voucher_date)->format('Y-m-d') : '';
            $projName = $exp->project?->name ?? '—';
            $catName = $exp->expense_category_name ?? '—';
            $particulars = (string)($exp->narration ?: ($exp->description ?: ($exp->payee_display_name ?: '—')));
            $payeeName = (string)($exp->payee_display_name ?? '—');
            $refNo = (string)($exp->transaction_reference_no ?: '—');
            $payMode = (string)($exp->payment_mode ?: 'Bank Transfer');
            $amt = (float)($exp->net_amount ?? 0);

            return [
                'id' => $exp->id,
                'sl' => $idx + 1,
                'voucher_number' => (string)($exp->voucher_number ?? ''),
                'formatted_date' => $formattedDate,
                'voucher_date' => $formattedDate,
                'raw_date' => $rawDate,
                'project_name' => $projName,
                'project' => $projName,
                'project_id' => (string)($exp->project_id ?? ''),
                'category' => $catName,
                'category_name' => $catName,
                'category_code' => (string)($exp->expense_category_code ?? ''),
                'particulars' => $particulars,
                'narration' => $particulars,
                'payee' => $payeeName,
                'amount' => $amt,
                'payment_source' => (string)($exp->payment_source_display_name ?? '—'),
                'payment_source_id' => (string)($exp->company_bank_account_id ?? ''),
                'payment_mode' => $payMode,
                'bill_no' => $refNo,
                'status' => (string)($exp->status ?? 'Draft'),
                'search' => strtolower(($exp->voucher_number ?? '') . ' ' . $payeeName . ' ' . $projName . ' ' . $catName . ' ' . $particulars . ' ' . $refNo)
            ];
        })) !!},

        selectProjectFilter(id) {
            this.filterProjectId = id;
            this.projectFilterOpen = false;
            this.applyExpenseFilters();
        },
        getProjectFilterLabel() {
            if (!this.filterProjectId) return 'All Projects';
            return (this.projectNames && this.projectNames[this.filterProjectId]) ? this.projectNames[this.filterProjectId] : 'Project';
        },

        selectFinancialYear(fyVal) {
            this.filterFinancialYear = fyVal;
            this.fyFilterOpen = false;
            this.applyExpenseFilters();
        },
        getSelectedFyName() {
            if (!this.filterFinancialYear || this.filterFinancialYear === 'All') return 'All FY';
            const found = this.financialYearsList.find(x => x.value === this.filterFinancialYear);
            return found ? found.label : ('FY ' + this.filterFinancialYear);
        },

        selectCategoryFilter(code) {
            this.filterCategoryCode = code;
            this.categoryFilterOpen = false;
            this.applyExpenseFilters();
        },
        getCategoryFilterLabel() {
            if (!this.filterCategoryCode) return 'All Categories';
            return (this.categoryNames && this.categoryNames[this.filterCategoryCode]) ? this.categoryNames[this.filterCategoryCode] : 'Category';
        },

        selectSourceFilter(id) {
            this.filterPaymentSource = id;
            this.sourceFilterOpen = false;
            this.applyExpenseFilters();
        },
        getSourceFilterLabel() {
            if (!this.filterPaymentSource) return 'All Sources';
            return (this.bankSourceNames && this.bankSourceNames[this.filterPaymentSource]) ? this.bankSourceNames[this.filterPaymentSource] : 'Source';
        },

        selectModeFilter(mode) {
            this.filterPaymentMode = mode;
            this.modeFilterOpen = false;
            this.applyExpenseFilters();
        },
        getModeFilterLabel() {
            if (!this.filterPaymentMode) return 'All Modes';
            return this.filterPaymentMode;
        },

        init() {
            this.onPayeeChange();
            if (window.location.hash === '#add-site-expense-form' || window.location.search.includes('create=1')) {
                this.openCreateModal();
            }
            window.addEventListener('hashchange', () => {
                if (window.location.hash === '#add-site-expense-form') {
                    this.openCreateModal();
                }
            });
            this.$nextTick(() => {
                this.applyExpenseFilters(false);
            });
        },

        applyExpenseFilters(showLoading = true, resetPage = true) {
            if (resetPage) {
                this.currentPage = 1;
            }
            const runFilter = () => {
                const search = (this.filterSearch || '').trim().toLowerCase();
                const projId = (this.filterProjectId || '').toString().trim();
                const fyVal = (this.filterFinancialYear || 'All').toString().trim();
                const fyObj = (fyVal && fyVal !== 'All') ? this.financialYearsList.find(x => x.value === fyVal) : null;
                const catCode = (this.filterCategoryCode || '').toString().trim();
                const expectedCatName = (catCode && this.categoryNames && this.categoryNames[catCode]) 
                    ? this.categoryNames[catCode].toLowerCase().trim() 
                    : '';
                const sourceId = (this.filterPaymentSource || '').toString().trim();
                const mode = (this.filterPaymentMode || '').trim().toLowerCase();
                const statusTab = (this.filterStatusTab || 'all').toLowerCase();

                const rows = document.querySelectorAll('.expense-table-row');
                const matchingRows = [];

                rows.forEach(row => {
                    const rowStatus = (row.dataset.status || '').toLowerCase();
                    const rowDate = (row.dataset.voucherDate || '').trim();
                    const rowProj = (row.dataset.projectId || '').toString();
                    const rowCat = (row.dataset.categoryCode || '').toString();
                    const rowCatName = (row.dataset.categoryName || '').toLowerCase().trim();
                    const rowSource = (row.dataset.paymentSource || '').toString();
                    const rowMode = (row.dataset.paymentMode || '').toLowerCase();
                    const rowSearch = (row.dataset.search || '').toLowerCase();

                    let matchesStatus = true;
                    if (statusTab === 'draft') matchesStatus = (rowStatus === 'draft');
                    else if (statusTab === 'pending') matchesStatus = (rowStatus === 'pending');
                    else if (statusTab === 'approved' || statusTab === 'posted') matchesStatus = (rowStatus === 'approved' || rowStatus === 'posted');
                    else if (statusTab === 'rejected') matchesStatus = (rowStatus === 'rejected');

                    const matchesFy = !fyObj || (rowDate && rowDate >= fyObj.from && rowDate <= fyObj.to);
                    const matchesProj = !projId || rowProj === projId || ({{ $projects->count() }} === 1 && !rowProj);
                    const matchesCat = !catCode || (rowCat === catCode && (!expectedCatName || rowCatName === expectedCatName || rowCatName.includes(expectedCatName) || expectedCatName.includes(rowCatName)));
                    const matchesSource = !sourceId || rowSource === sourceId;
                    const matchesMode = !mode || rowMode === mode;
                    const matchesSearch = !search || rowSearch.includes(search);

                    if (matchesStatus && matchesFy && matchesProj && matchesCat && matchesSource && matchesMode && matchesSearch) {
                        matchingRows.push(row);
                    } else {
                        row.style.display = 'none';
                    }
                });

                this.filteredRowCount = matchingRows.length;
                const totalPages = this.getTotalPages();
                if (this.currentPage > totalPages) {
                    this.currentPage = totalPages;
                }
                const size = this.getEffectivePerPage();
                const startIdx = (this.currentPage - 1) * size;
                const endIdx = startIdx + size;

                matchingRows.forEach((row, idx) => {
                    row.style.display = (idx >= startIdx && idx < endIdx) ? '' : 'none';
                });

                const noRows = document.getElementById('no-expenses-row');
                if (noRows) {
                    noRows.style.display = (matchingRows.length === 0 && rows.length > 0) ? '' : 'none';
                }
            };

            if (!showLoading) {
                runFilter();
                return;
            }

            if (this._loadingTimer) clearTimeout(this._loadingTimer);
            this.isLoading = true;
            this._loadingTimer = setTimeout(() => {
                runFilter();
                this.isLoading = false;
                this._loadingTimer = null;
            }, 220);
        },

        resetExpenseFilters() {
            this.filterSearch = '';
            this.filterProjectId = '{{ ($projects->firstWhere('is_active', true) ?? $projects->first())?->id ?? "" }}';
            this.filterFinancialYear = 'All';
            this.filterCategoryCode = '';
            this.filterPaymentSource = '';
            this.filterPaymentMode = '';
            this.filterStatusTab = 'all';
            this.projectFilterOpen = false;
            this.fyFilterOpen = false;
            this.categoryFilterOpen = false;
            this.sourceFilterOpen = false;
            this.modeFilterOpen = false;
            this.applyExpenseFilters();
        },

        showCreateModal: {{ request()->has('create') ? 'true' : 'false' }},
        showViewModal: false,
        selectedExpense: null,
        modalProjectsList: {{ Js::from($modalProjectsForJs) }},
        modalCategoriesList: {{ Js::from($modalCategoriesForJs) }},
        modalVendorsList: {{ Js::from($modalVendorsForJs) }},
        modalLoansList: {{ Js::from($modalLoansForJs) }},
        modalPaymentModesList: {{ Js::from($modalPaymentModesForJs) }},
        modalProjectOpen: false,
        modalProjectPopStyle: '',
        modalCategoryOpen: false,
        modalCategorySearch: '',
        modalCategoryPopStyle: '',
        modalVendorOpen: false,
        modalVendorSearch: '',
        modalVendorPopStyle: '',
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
            this.modalProjectOpen = false;
            this.modalCategoryOpen = false;
            this.modalVendorOpen = false;
            this.bankOpen = false;
        },
        closeDisburseDropdowns() {
            this.disburseSourceOpen = false;
            this.disburseBankOpen = false;
            this.disburseLoanOpen = false;
            this.disburseModeOpen = false;
        },
        getModalProjectLabel(id) {
            if (!id) return '-- Select Project --';
            const found = this.modalProjectsList.find(p => String(p.id) === String(id));
            return found ? found.name : '-- Select Project --';
        },
        getModalCategoryLabel(code) {
            if (!code) return '-- Select Site Expense Category --';
            const found = this.modalCategoriesList.find(c => String(c.code) === String(code));
            return found ? found.name : '-- Select Site Expense Category --';
        },
        filterModalCategories(q) {
            const s = (q || '').trim().toLowerCase();
            if (!s) return this.modalCategoriesList;
            return this.modalCategoriesList.filter(c => c.name.toLowerCase().includes(s) || c.code.toLowerCase().includes(s));
        },
        getModalVendorLabel(id) {
            if (!id) return '-- Select Vendor from Vendor Master --';
            const found = this.modalVendorsList.find(v => String(v.id) === String(id));
            return found ? found.label : '-- Select Vendor from Vendor Master --';
        },
        filterModalVendors(q) {
            const s = (q || '').trim().toLowerCase();
            if (!s) return this.modalVendorsList;
            return this.modalVendorsList.filter(v => v.label.toLowerCase().includes(s));
        },
        getDisburseLoanLabel(id) {
            if (!id) return 'Select Project Loan';
            const found = this.modalLoansList.find(l => String(l.id) === String(id));
            return found ? found.label : 'Select Project Loan';
        },
        getDisburseModeLabel(code) {
            if (!code) return '-- Select Payment Mode --';
            const found = this.modalPaymentModesList.find(m => String(m.code) === String(code));
            return found ? found.name : String(code);
        },
        projectId: '{{ old('project_id', $projects->first()?->id ?? '') }}',
        voucherDate: '{{ old('voucher_date', date('Y-m-d')) }}',
        expenseCategoryCode: '{{ old('expense_category_code', '') }}',
        paymentSourceType: 'bank',
        companyBankAccountId: '{{ old('company_bank_account_id', $bankAccounts->first()?->id ?? '1') }}',
        bankAccountsData: @json($bankAccounts->keyBy('id')),
        bankAccountsList: @json($bankAccounts->values()),
        bankOpen: false,
        bankSearch: '',
        get filteredBankAccounts() {
            const list = this.bankAccountsList || Object.values(this.bankAccountsData || {});
            if (!this.bankSearch) return list;
            const q = this.bankSearch.toLowerCase().trim();
            return list.filter(b => 
                (b.bank_name && b.bank_name.toLowerCase().includes(q)) ||
                (b.account_name && b.account_name.toLowerCase().includes(q)) ||
                (b.account_number && b.account_number.toLowerCase().includes(q)) ||
                (b.branch_name && b.branch_name.toLowerCase().includes(q))
            );
        },
        payeeType: '{{ old('payee_type', 'registered') }}',
        payeeId: '{{ old('payee_id', $payees->first()?->id ?? '') }}',
        payeesData: @json($payees->keyBy('id')),
        vendorId: '{{ old('vendor_id', $vendors->first()?->id ?? '') }}',
        vendorsData: @json($vendors->keyBy('id')),
        casualPayeeName: '{{ old('casual_payee_name', '') }}',
        selectedVendorGstin: '',
        transactionRef: '{{ old('transaction_reference_no', '') }}',
        billDate: '{{ old('bill_date', date('Y-m-d')) }}',
        dueDate: '{{ old('due_date', '') }}',
        gross: '{{ old('gross_amount', '') }}',
        gstPct: '',
        narration: '{{ old('narration', '') }}',
        uploadedFile: null,
        fileName: '',
        fileSize: '',

        showConfirmModal: false,
        confirmType: 'reject',
        confirmExpenseId: null,
        confirmVoucherNumber: '',
        confirmActionUrl: '',
        hasAttemptedExpenseSubmit: false,

        disburseModalOpen: false,
        disburseExpense: null,
        disbursePaymentDate: '{{ date("Y-m-d") }}',
        disbursePaidAmount: '',
        disbursePaymentMode: 'Cheque',
        disburseRefNo: '',
        disburseSourceType: 'bank',
        disburseBankId: '{{ $bankAccounts->first()?->id ?? "" }}',
        disburseLoanId: '',
        disburseBankOpen: false,
        disburseBankSearch: '',
        hasAttemptedDisburseSubmit: false,

        get disburseSelectedAccount() {
            if (!this.disburseBankId) return null;
            return (this.bankAccountsData && this.bankAccountsData[this.disburseBankId]) ? this.bankAccountsData[this.disburseBankId] : null;
        },
        get filteredDisburseBankAccounts() {
            const list = this.bankAccountsList || Object.values(this.bankAccountsData || {});
            if (!this.disburseBankSearch) return list;
            const q = this.disburseBankSearch.toLowerCase().trim();
            return list.filter(b => 
                (b.bank_name && b.bank_name.toLowerCase().includes(q)) ||
                (b.account_name && b.account_name.toLowerCase().includes(q)) ||
                (b.account_number && b.account_number.toLowerCase().includes(q)) ||
                (b.branch_name && b.branch_name.toLowerCase().includes(q))
            );
        },
        openDisburseModal(exp) {
            this.closeDisburseDropdowns();
            this.disburseExpense = exp;
            this.disbursePaidAmount = '';
            this.disbursePaymentDate = '{{ date("Y-m-d") }}';
            this.disbursePaymentMode = 'Cheque';
            this.disburseRefNo = '';
            this.disburseSourceType = (exp && exp.payment_source_type) ? exp.payment_source_type : 'bank';
            this.disburseBankId = (exp && exp.company_bank_account_id) ? exp.company_bank_account_id : '{{ $bankAccounts->first()?->id ?? "" }}';
            this.disburseLoanId = (exp && exp.loan_id) ? exp.loan_id : '';
            this.hasAttemptedDisburseSubmit = false;
            this.disburseModalOpen = true;
            this.$nextTick(() => {
                if (this.$refs.disbursePaidAmountRef) {
                    this.$refs.disbursePaidAmountRef.focus();
                }
            });
        },
        validateDisburse() {
            this.hasAttemptedDisburseSubmit = true;
            if (!this.disbursePaymentDate || !this.disbursePaidAmount || parseFloat(this.disbursePaidAmount) <= 0 || !this.disbursePaymentMode || !this.disburseRefNo) {
                return false;
            }
            if (this.disburseExpense && parseFloat(this.disbursePaidAmount) > parseFloat(this.disburseExpense.balance_amount)) {
                return false;
            }
            if (this.disburseSourceType === 'bank' && !this.disburseBankId) {
                return false;
            }
            if (this.disburseSourceType === 'loan' && !this.disburseLoanId) {
                return false;
            }
            return true;
        },
        getDisburseBankBalance() {
            if (!this.disburseBankId || !this.bankAccountsData || !this.bankAccountsData[this.disburseBankId]) return 0;
            return parseFloat(this.bankAccountsData[this.disburseBankId].current_balance) || 0;
        },
        getDisbursePostBankBalance() {
            const current = this.getDisburseBankBalance();
            const paid = parseFloat(this.disbursePaidAmount) || 0;
            return current - paid;
        },
        isDisburseBankSufficient() {
            if (this.disburseSourceType !== 'bank') return true;
            return this.getDisbursePostBankBalance() >= 0;
        },
        getDisburseRemaining() {
            const bal = parseFloat(this.disburseExpense?.balance_amount || this.disburseExpense?.raw_balance_amount) || 0;
            const paid = parseFloat(this.disbursePaidAmount) || 0;
            return Math.max(0, bal - paid);
        },
        getDisburseShortfall() {
            const paid = parseFloat(this.disbursePaidAmount) || 0;
            const current = this.getDisburseBankBalance();
            return Math.max(0, paid - current);
        },

        validateExpense() {
            this.hasAttemptedExpenseSubmit = true;
            if (!this.projectId || !this.expenseCategoryCode || !this.voucherDate || !this.companyBankAccountId || 
                (this.payeeType === 'registered' && !this.vendorId) || 
                (this.payeeType === 'one_time' && !this.casualPayeeName) || 
                !this.gross || parseFloat(this.gross) <= 0) {
                return false;
            }
            return true;
        },

        openConfirmModal(type, id, voucherNumber) {
            this.confirmType = type;
            this.confirmExpenseId = id;
            this.confirmVoucherNumber = voucherNumber || 'EXP-VOUCHER';
            this.showConfirmModal = true;
        },

        openViewModal(exp) {
            this.selectedExpense = exp;
            this.showViewModal = true;
        },

        openCreateModal() {
            this.closeModalDropdowns();
            this.hasAttemptedExpenseSubmit = false;
            this.selectedExpense = null;
            this.projectId = '{{ $projects->first()?->id ?? '' }}';
            this.voucherDate = '{{ date('Y-m-d') }}';
            this.expenseCategoryCode = '';
            this.payeeType = 'registered';
            this.payeeId = '{{ $payees->first()?->id ?? '' }}';
            this.vendorId = '{{ $vendors->first()?->id ?? '' }}';
            this.casualPayeeName = '';
            this.companyBankAccountId = '{{ $bankAccounts->first()?->id ?? '1' }}';
            this.transactionRef = '';
            this.billDate = '{{ date('Y-m-d') }}';
            this.dueDate = '';
            this.gross = '';
            this.gstPct = '';
            this.narration = '';
            this.uploadedFile = null;
            this.fileName = '';
            this.fileSize = '';
            this.onPayeeChange();
            this.showCreateModal = true;
        },

        openEditModal(exp) {
            this.closeModalDropdowns();
            this.hasAttemptedExpenseSubmit = false;
            this.selectedExpense = exp;
            if (exp.project_id) this.projectId = exp.project_id;
            if (exp.voucher_date || exp.raw_voucher_date) this.voucherDate = exp.voucher_date || exp.raw_voucher_date;
            if (exp.expense_category_code) this.expenseCategoryCode = exp.expense_category_code;
            if (exp.company_bank_account_id) this.companyBankAccountId = exp.company_bank_account_id;
            if (exp.payee_type || exp.raw_payee_type) {
                let pType = (exp.raw_payee_type || exp.payee_type || 'registered').toLowerCase();
                this.payeeType = pType.includes('one') ? 'one_time' : 'registered';
            }
            if (exp.payee_id) this.payeeId = exp.payee_id;
            if (exp.vendor_id) this.vendorId = exp.vendor_id;
            if (exp.casual_payee_name) this.casualPayeeName = exp.casual_payee_name;
            this.transactionRef = (exp.transaction_ref && exp.transaction_ref !== '-') ? exp.transaction_ref : '';
            if (exp.bill_date) this.billDate = exp.bill_date;
            if (exp.due_date) this.dueDate = exp.due_date;
            if (exp.gross_raw !== undefined && exp.gross_raw !== null && exp.gross_raw !== '') {
                this.gross = parseFloat(exp.gross_raw) || 0;
            }
            if (exp.gst_rate !== undefined && exp.gst_rate !== null && exp.gst_rate !== '' && parseFloat(exp.gst_rate) > 0) {
                this.gstPct = parseFloat(exp.gst_rate);
            } else if (exp.net_raw && exp.gross_raw && parseFloat(exp.gross_raw) > 0 && parseFloat(exp.net_raw) > parseFloat(exp.gross_raw)) {
                this.gstPct = Math.round(((parseFloat(exp.net_raw) - parseFloat(exp.gross_raw)) / parseFloat(exp.gross_raw)) * 100);
            } else if (exp.gst_rate !== undefined && exp.gst_rate !== null && exp.gst_rate !== '') {
                this.gstPct = parseFloat(exp.gst_rate) || 0;
            } else {
                this.gstPct = 0;
            }
            this.narration = (exp.narration && exp.narration !== '-') ? exp.narration : '';
            this.fileName = exp.attachment_name || '';
            this.uploadedFile = null;
            this.onPayeeChange();
            this.showCreateModal = true;
        },

        get gstAmount() { 
            return (parseFloat(this.gross) || 0) * (parseFloat(this.gstPct) || 0) / 100; 
        },
        get netTotal() { 
            return (parseFloat(this.gross) || 0) + this.gstAmount; 
        },
        inWords(n) {
            let num = Math.floor(parseFloat(n) || 0);
            if (!num || num <= 0) return 'Rupees Zero Only';
            const a = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
            const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
            function convertChunk(num) {
                if (num < 20) return a[num];
                let digit = num % 10;
                return b[Math.floor(num / 10)] + (digit ? ' ' + a[digit] : '');
            }
            let str = '';
            let crore = Math.floor(num / 10000000);
            num %= 10000000;
            let lakh = Math.floor(num / 100000);
            num %= 100000;
            let thousand = Math.floor(num / 1000);
            num %= 1000;
            let hundred = Math.floor(num / 100);
            num %= 100;
            if (crore) str += convertChunk(crore) + ' Crore ';
            if (lakh) str += convertChunk(lakh) + ' Lakh ';
            if (thousand) str += convertChunk(thousand) + ' Thousand ';
            if (hundred) str += convertChunk(hundred) + ' Hundred ';
            if (num) {
                if (str !== '') str += 'and ';
                str += convertChunk(num) + ' ';
            }
            return str.trim() + ' Rupees Only';
        },
        get amountInWords() {
            return this.inWords(this.netTotal);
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
        onPayeeChange() {
            if (this.payeeType === 'registered' && this.vendorId && this.vendorsData && this.vendorsData[this.vendorId]) {
                let v = this.vendorsData[this.vendorId];
                this.selectedVendorGstin = v.gstin || '';
            } else if (this.payeeType === 'registered' && this.payeeId && this.payeesData && this.payeesData[this.payeeId]) {
                let p = this.payeesData[this.payeeId];
                this.selectedVendorGstin = p.gstin || '';
            }
        },
        get selectedVendor() {
            if (this.payeeType === 'registered' && this.vendorId && this.vendorsData && this.vendorsData[this.vendorId]) {
                return this.vendorsData[this.vendorId];
            }
            return null;
        },
        get selectedBankAccount() {
            if (this.companyBankAccountId && this.bankAccountsData && this.bankAccountsData[this.companyBankAccountId]) {
                return this.bankAccountsData[this.companyBankAccountId];
            }
            return null;
        },
        onVendorChange() {
            this.onPayeeChange();
        },
        handleFileUpload(event) {
            let file = event.target.files[0];
            if (file) {
                this.uploadedFile = file;
                this.fileName = file.name;
                this.fileSize = (file.size / 1024).toFixed(0) + ' KB';
            }
        },
        formatCurrency(val) {
            let n = parseFloat(val) || 0;
            return '₹ ' + n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        getBankBalance() {
            if (!this.selectedBankAccount) return 0;
            return parseFloat(this.selectedBankAccount.current_balance) || 0;
        },
        getPostBankBalance() {
            const current = this.getBankBalance();
            const paid = parseFloat(this.netTotal) || 0;
            return current - paid;
        },
        isBankSufficient() {
            return this.getPostBankBalance() >= 0;
        },
        getShortfall() {
            const paid = parseFloat(this.netTotal) || 0;
            const current = this.getBankBalance();
            return Math.max(0, paid - current);
        },
        numberFormat(val) {
            return (parseFloat(val) || 0).toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        },

        getFilteredExpensesList() {
            const search = (this.filterSearch || '').trim().toLowerCase();
            const projId = (this.filterProjectId || '').toString().trim();
            const fyVal = (this.filterFinancialYear || 'All').toString().trim();
            const fyObj = (fyVal && fyVal !== 'All') ? this.financialYearsList.find(x => x.value === fyVal) : null;
            const catCode = (this.filterCategoryCode || '').toString().trim();
            const expectedCatName = (catCode && this.categoryNames && this.categoryNames[catCode]) 
                ? this.categoryNames[catCode].toLowerCase().trim() 
                : '';
            const sourceId = (this.filterPaymentSource || '').toString().trim();
            const mode = (this.filterPaymentMode || '').trim().toLowerCase();
            const statusTab = (this.filterStatusTab || 'all').toLowerCase();

            return (this.allExpensesList || []).filter(e => {
                let matchesStatus = true;
                const s = (e.status || '').toLowerCase();
                if (statusTab === 'draft') matchesStatus = (s === 'draft');
                else if (statusTab === 'pending') matchesStatus = (s === 'pending');
                else if (statusTab === 'approved' || statusTab === 'posted') matchesStatus = (s === 'approved' || s === 'posted');
                else if (statusTab === 'rejected') matchesStatus = (s === 'rejected');

                const matchesFy = !fyObj || (e.raw_date && e.raw_date >= fyObj.from && e.raw_date <= fyObj.to);
                const matchesProj = !projId || String(e.project_id) === projId;
                const matchesCat = !catCode || String(e.category_code) === catCode || (expectedCatName && (e.category_name || '').toLowerCase().includes(expectedCatName));
                const matchesSource = !sourceId || String(e.payment_source_id) === sourceId;
                const matchesMode = !mode || (e.payment_mode || '').toLowerCase() === mode;
                const matchesSearch = !search || (e.search || '').includes(search);

                return matchesStatus && matchesFy && matchesProj && matchesCat && matchesSource && matchesMode && matchesSearch;
            });
        },

        async exportToExcel() {
            if (typeof ExcelJS === 'undefined') {
                alert('Excel library is still loading. Please wait a few seconds and try again.');
                return;
            }

            try {
                const list = this.getFilteredExpensesList();
                const totalExpenseAmount = list.reduce((acc, x) => acc + (parseFloat(x.amount) || 0), 0);

                // 1. Initialize Workbook & Worksheet
                const workbook = new ExcelJS.Workbook();
                workbook.creator = 'TABASCO ERP';
                workbook.created = new Date();

                const worksheet = workbook.addWorksheet('Site Expense Report', {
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
                reportTitleText += ' - SITE EXPENSE REPORT';

                // 3. Column Definitions (Site Expense Details: A to K)
                worksheet.columns = [
                    { key: 'sl', width: 9 },           // A: SL NO
                    { key: 'date', width: 16 },         // B: DATE
                    { key: 'voucher', width: 22 },      // C: VOUCHER NO.
                    { key: 'project', width: 34 },      // D: PROJECT / SITE
                    { key: 'category', width: 24 },     // E: CATEGORY
                    { key: 'payee', width: 28 },        // F: PAYEE / VENDOR
                    { key: 'particulars', width: 40 },  // G: PARTICULARS / PURPOSE
                    { key: 'source', width: 24 },       // H: PAYMENT SOURCE
                    { key: 'mode', width: 18 },         // I: PAYMENT MODE
                    { key: 'status', width: 16 },       // J: STATUS
                    { key: 'amount', width: 22 }        // K: AMOUNT (₹)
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
                worksheet.mergeCells('A2:K2');
                const row2 = worksheet.getRow(2);
                row2.height = 36;
                const cellA2 = worksheet.getCell('A2');
                cellA2.value = reportTitleText;
                cellA2.font = { name: 'Calibri', size: 14, bold: true, color: { argb: 'FFFFFFFF' } };
                cellA2.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= 11; c++) {
                    worksheet.getCell(2, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                    worksheet.getCell(2, c).border = headerBorder;
                }

                // Row 3: Subtitle Banner (Cyan/Ocean Blue #007398)
                const nowStr = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' + new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
                worksheet.mergeCells('A3:K3');
                const row3 = worksheet.getRow(3);
                row3.height = 25;
                const cellA3 = worksheet.getCell('A3');
                cellA3.value = `Site Expenses Outflow & Operational Register | Generated On: ${nowStr}`;
                cellA3.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                cellA3.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= 11; c++) {
                    worksheet.getCell(3, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF007398' } };
                    worksheet.getCell(3, c).border = headerBorder;
                }

                // Row 4: Spacer
                worksheet.addRow([]);
                worksheet.getRow(4).height = 10;

                // Row 5: Table Header Row (Slate #34495E)
                const headerTitles = ['SL NO', 'DATE', 'VOUCHER NO.', 'PROJECT / SITE', 'CATEGORY', 'PAYEE / VENDOR', 'PARTICULARS / PURPOSE', 'PAYMENT SOURCE', 'PAYMENT MODE', 'STATUS', 'AMOUNT (₹)'];
                const row5 = worksheet.addRow(headerTitles);
                row5.height = 30;
                for (let c = 1; c <= 11; c++) {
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
                let dataGrandTotal = 0;
                list.forEach((exp, idx) => {
                    const rowNum = 6 + idx;
                    const isEven = idx % 2 === 0;
                    const rowBg = isEven ? 'FFFFFFFF' : 'FFF0F8FF';
                    const amt = parseFloat(exp.amount) || 0;
                    dataGrandTotal += amt;

                    worksheet.addRow([
                        idx + 1,
                        exp.formatted_date || exp.voucher_date || '',
                        exp.voucher_number || '',
                        exp.project_name || exp.project || '',
                        exp.category || exp.category_name || '',
                        exp.payee || '',
                        exp.particulars || exp.narration || '',
                        exp.payment_source || '',
                        exp.payment_mode || '',
                        exp.status || '',
                        amt
                    ]);
                    worksheet.getRow(rowNum).height = 25;

                    for (let c = 1; c <= 11; c++) {
                        const cell = worksheet.getCell(rowNum, c);
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: rowBg } };
                        cell.border = thinBorder;
                        cell.font = {
                            name: 'Calibri',
                            size: 10,
                            bold: (c === 1 || c === 3 || c === 5 || c === 10 || c === 11),
                            color: { argb: (c === 3 ? 'FF1E40AF' : 'FF000000') }
                        };
                        cell.alignment = {
                            horizontal: 'center',
                            vertical: 'middle',
                            wrapText: true
                        };
                        if (c === 11) {
                            cell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                        }
                    }
                });

                // Total Summary Row
                const totalRowNum = 6 + list.length;
                worksheet.mergeCells(`A${totalRowNum}:J${totalRowNum}`);
                const totalRow = worksheet.getRow(totalRowNum);
                totalRow.height = 36;

                const labelCell = worksheet.getCell(`A${totalRowNum}`);
                labelCell.value = 'TOTAL SUMMARY';
                labelCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                labelCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                for (let c = 1; c <= 10; c++) {
                    worksheet.getCell(totalRowNum, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                    worksheet.getCell(totalRowNum, c).border = headerBorder;
                }

                const sumCell = worksheet.getCell(`K${totalRowNum}`);
                sumCell.value = totalExpenseAmount > 0 ? totalExpenseAmount : dataGrandTotal;
                sumCell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                sumCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                sumCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                sumCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                sumCell.border = headerBorder;

                // Download XLSX with filename "site expense report.xlsx"
                const buffer = await workbook.xlsx.writeBuffer();
                const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                const url = window.URL.createObjectURL(blob);
                const anchor = document.createElement('a');
                anchor.href = url;
                anchor.download = 'site expense report.xlsx';
                anchor.click();
                window.URL.revokeObjectURL(url);
            } catch (err) {
                console.error('Export Excel Error:', err);
                alert('An error occurred during Excel export: ' + err.message);
            }
        },

        exportToPdf() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route('site-expenses.export-pdf') }}';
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
            if (this.filterCategoryCode) addField('category_code', this.filterCategoryCode);
            if (this.filterPaymentSource) addField('payment_source', this.filterPaymentSource);
            if (this.filterPaymentMode) addField('payment_mode', this.filterPaymentMode);
            if (this.filterStatusTab && this.filterStatusTab !== 'all') addField('status', this.filterStatusTab);
            if (this.filterSearch && this.filterSearch.trim()) addField('search', this.filterSearch.trim());

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        }
    };
}

// Global window fallbacks for direct button clicks
window.exportSiteExpensesExcel = function() {
    const el = document.querySelector('[x-data]');
    if (el && el._x_dataStack && el._x_dataStack[0] && typeof el._x_dataStack[0].exportToExcel === 'function') {
        el._x_dataStack[0].exportToExcel();
    }
};

window.exportSiteExpensesPdf = function() {
    const el = document.querySelector('[x-data]');
    if (el && el._x_dataStack && el._x_dataStack[0] && typeof el._x_dataStack[0].exportToPdf === 'function') {
        el._x_dataStack[0].exportToPdf();
    }
};
</script>
@include('partials.amount-words-tooltip')
@endsection
