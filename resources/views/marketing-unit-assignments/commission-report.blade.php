<x-erp-layout title="Staff-wise Unit Assignment & Commission Report">
<script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>
@php
    $reportInit = [
        'projects' => $projects->values(),
        'defaultProjectId' => $defaultProjectId ?: 'all',
        'staffList' => $staffList,
        'unitRecords' => $unitRecords,
    ];
@endphp
<script>
    window.__staffCommReportInit = @json($reportInit);
</script>
<div class="space-y-6 p-4 sm:p-6" style="font-family: 'Plus Jakarta Sans', sans-serif;" x-data="staffCommissionReportApp()" x-init="init()">

    {{-- Page Header --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="px-2.5 py-0.5 rounded-md bg-amber-50 text-[#8a7522] border border-amber-200 text-[10px] font-black uppercase tracking-wider">Staff Commission Report</span>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Staff-wise Unit Assignment &amp; Commission Report</h1>
            <p class="text-xs text-slate-500 font-medium mt-0.5">Track assigned units, sold closures, realized commission earned, payroll payouts, and pending commission balances per marketing staff.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" @click="exportExcel()"
                    class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider rounded-xl transition-all duration-200 flex items-center gap-2 shadow-sm hover:shadow-md cursor-pointer whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>EXPORT EXCEL</span>
            </button>
            <button type="button" @click="exportPdf()"
                    class="px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black uppercase tracking-wider rounded-xl transition-all duration-200 flex items-center gap-2 shadow-sm hover:shadow-md cursor-pointer whitespace-nowrap shrink-0">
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

    {{-- Hidden Form for PDF Export --}}
    <form x-ref="pdfForm" method="POST" action="{{ route('staff-commission-report.export-pdf') }}" target="_blank" class="hidden">
        @csrf
        <input type="hidden" name="payload" :value="pdfPayload">
    </form>

    {{-- 4 KPI Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Card 1: Assigned & Sold Units --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Assigned / Sold Units</span>
                <span class="text-[9px] text-[#8a7522] font-bold bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200 uppercase tracking-wider" x-text="summaryTotals.staff_count + ' Staff'"></span>
            </div>
            <div>
                <div class="text-2xl font-black text-slate-900 font-mono">
                    <span x-text="summaryTotals.assigned_units">0</span>
                    <span class="text-sm font-bold text-slate-400 mx-1">/</span>
                    <span class="text-rose-600" x-text="summaryTotals.sold_units">0</span>
                </div>
                <p class="text-[9px] text-slate-400 mt-1 font-medium">Total Assigned vs Sold Units</p>
            </div>
        </div>

        {{-- Card 2: Commission Earned --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Commission Earned</span>
                <span class="text-[9px] text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200 uppercase tracking-wider">Realized</span>
            </div>
            <div>
                <span class="text-2xl font-black text-emerald-700 font-mono inline-block cursor-help" :data-amt-words="summaryTotals.commission_earned" x-text="formatMoney(summaryTotals.commission_earned)">₹0.00</span>
                <p class="text-[9px] text-slate-400 mt-1 font-medium">Eligible on Sold &amp; Realized Receipts</p>
            </div>
        </div>

        {{-- Card 3: Paid (via Payroll) --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-blue-600 p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Paid (via Payroll)</span>
                <span class="text-[9px] text-blue-700 font-bold bg-blue-50 px-2 py-0.5 rounded-md border border-blue-200 uppercase tracking-wider">Disbursed</span>
            </div>
            <div>
                <span class="text-2xl font-black text-blue-700 font-mono inline-block cursor-help" :data-amt-words="summaryTotals.paid_via_payroll" x-text="formatMoney(summaryTotals.paid_via_payroll)">₹0.00</span>
                <p class="text-[9px] text-slate-400 mt-1 font-medium">
                    <span x-show="summaryTotals.in_pending_payroll > 0" class="text-amber-700 font-bold inline-block cursor-help" :data-amt-words="summaryTotals.in_pending_payroll > 0 ? summaryTotals.in_pending_payroll : ''" x-text="formatMoney(summaryTotals.in_pending_payroll) + ' in Pending Payslips'"></span>
                    <span x-show="summaryTotals.in_pending_payroll <= 0">Released via Payroll Bank Payout</span>
                </p>
            </div>
        </div>

        {{-- Card 4: Pending Balance --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-amber-500 p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Pending Balance</span>
                <span class="text-[9px] text-amber-800 font-bold bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200 uppercase tracking-wider">Payable</span>
            </div>
            <div>
                <span class="text-2xl font-black text-[#8a7522] font-mono inline-block cursor-help" :data-amt-words="summaryTotals.pending_balance" x-text="formatMoney(summaryTotals.pending_balance)">₹0.00</span>
                <p class="text-[9px] text-slate-400 mt-1 font-medium">Commission Earned &minus; Paid (via Payroll)</p>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 flex-1">
            {{-- Search --}}
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input type="text" x-model="search" @input="currentPage = 1" placeholder="Search staff name, code, or door no..."
                       class="w-full erp-search-input placeholder-slate-400">
                <button type="button" x-show="search" @click="search = ''; currentPage = 1" x-cloak
                        class="absolute inset-y-0 right-2 flex items-center text-slate-400 hover:text-rose-600">✕</button>
            </div>

            {{-- Project Filter --}}
            <div class="relative" @click.outside="projectOpen = false">
                <div @click="projectOpen = !projectOpen; empOpen = false; statusOpen = false; if (projectOpen) $nextTick(() => $refs.projSearchInput?.focus())"
                     class="erp-dropdown-trigger cursor-pointer" :class="projectOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate min-w-0 flex-1">
                        <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-3"/></svg>
                        <span class="truncate font-extrabold text-slate-800" x-text="selectedProjectName"></span>
                    </div>
                    <div class="flex items-center gap-1 shrink-0 ml-1">
                        <template x-if="filterProjectId && filterProjectId !== 'all'">
                            <span @click.stop="filterProjectId = 'all'; currentPage = 1" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="All Projects">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </span>
                        </template>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0 transition-transform" :class="projectOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </div>
                <div x-show="projectOpen" x-cloak class="erp-dropdown-popover" style="display: none;">
                    <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0">
                        <input type="text" x-model="projectSearch" x-ref="projSearchInput" placeholder="Search project..."
                               class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs focus:border-[#a38c29] focus:outline-none">
                    </div>
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                        <div @click="filterProjectId = 'all'; projectOpen = false; projectSearch = ''; currentPage = 1"
                             x-show="!projectSearch || 'all projects'.includes(projectSearch.toLowerCase())"
                             class="erp-dropdown-option" :class="filterProjectId === 'all' ? 'selected-all' : ''">
                            <span>All Projects</span>
                        </div>
                        <template x-for="p in filteredProjectsList" :key="'prj-' + p.id">
                            <div @click="filterProjectId = String(p.id); projectOpen = false; projectSearch = ''; currentPage = 1"
                                 class="erp-dropdown-option flex items-center justify-between gap-2" :class="String(filterProjectId) === String(p.id) ? 'selected' : ''">
                                <span class="truncate" x-text="p.name"></span>
                                <template x-if="p.is_active">
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-black uppercase">Active</span>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Marketing Staff Filter --}}
            <div class="relative" @click.outside="empOpen = false">
                <div @click="empOpen = !empOpen; projectOpen = false; statusOpen = false; if (empOpen) $nextTick(() => $refs.empSearchInput?.focus())"
                     class="erp-dropdown-trigger cursor-pointer" :class="empOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate min-w-0 flex-1">
                        <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span class="truncate font-extrabold text-slate-800" x-text="selectedEmployeeName"></span>
                    </div>
                    <div class="flex items-center gap-1 shrink-0 ml-1">
                        <template x-if="filterEmployeeId">
                            <span @click.stop="filterEmployeeId = ''; currentPage = 1" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </span>
                        </template>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0 transition-transform" :class="empOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </div>
                <div x-show="empOpen" x-cloak class="erp-dropdown-popover" style="display: none;">
                    <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0">
                        <input type="text" x-model="empSearch" x-ref="empSearchInput" placeholder="Search marketing staff..."
                               class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs focus:border-[#a38c29] focus:outline-none">
                    </div>
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                        <div @click="filterEmployeeId = ''; empOpen = false; empSearch = ''; currentPage = 1"
                             class="erp-dropdown-option" :class="!filterEmployeeId ? 'selected-all' : ''">
                            <span>All Marketing Staff</span>
                        </div>
                        <template x-for="emp in filteredStaffSelectList" :key="'flt-s-' + emp.id">
                            <div @click="filterEmployeeId = String(emp.id); empOpen = false; empSearch = ''; currentPage = 1"
                                 class="erp-dropdown-option" :class="String(filterEmployeeId) === String(emp.id) ? 'selected' : ''">
                                <span x-text="emp.name + ' (' + emp.employee_id + ')'"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Payout Status Filter --}}
            <div class="relative" @click.outside="statusOpen = false">
                <div @click="statusOpen = !statusOpen; projectOpen = false; empOpen = false"
                     class="erp-dropdown-trigger cursor-pointer" :class="statusOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate">
                        <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h10M7 12h10m-7 5h7"/></svg>
                        <span class="truncate font-extrabold text-slate-800" x-text="selectedStatusLabel"></span>
                    </div>
                    <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0 transition-transform" :class="statusOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <div x-show="statusOpen" x-cloak class="erp-dropdown-popover" style="display: none;">
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                        <div @click="filterStatus = ''; statusOpen = false; currentPage = 1" class="erp-dropdown-option" :class="!filterStatus ? 'selected-all' : ''"><span>All Statuses</span></div>
                        <div @click="filterStatus = 'pending'; statusOpen = false; currentPage = 1" class="erp-dropdown-option" :class="filterStatus === 'pending' ? 'selected' : ''"><span>Has Pending Balance</span></div>
                        <div @click="filterStatus = 'paid'; statusOpen = false; currentPage = 1" class="erp-dropdown-option" :class="filterStatus === 'paid' ? 'selected' : ''"><span>Fully Paid</span></div>
                        <div @click="filterStatus = 'no_closures'; statusOpen = false; currentPage = 1" class="erp-dropdown-option" :class="filterStatus === 'no_closures' ? 'selected' : ''"><span>No Closures Yet</span></div>
                    </div>
                </div>
            </div>
        </div>

        <button type="button" @click="resetFilters()" class="inline-flex items-center justify-center gap-2 rounded-xl theme-btn px-5 h-[38px] text-xs font-extrabold uppercase tracking-wider shrink-0 cursor-pointer">
            <svg class="h-3.5 w-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            <span>Reset Filters</span>
        </button>
    </div>

    {{-- Staff Commission Summary Table Card --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
        <div class="overflow-x-auto rounded-t-2xl">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider">
                    <tr class="erp-table-header border-b border-slate-700">
                        <th class="px-4 py-3.5 text-center w-12">#</th>
                        <th class="px-4 py-3.5">Employee</th>
                        <th class="px-4 py-3.5 text-center">Assigned Units</th>
                        <th class="px-4 py-3.5 text-center">Sold Units</th>
                        <th class="px-4 py-3.5 text-right">Commission Earned (₹)</th>
                        <th class="px-4 py-3.5 text-right">Paid (via Payroll) (₹)</th>
                        <th class="px-4 py-3.5 text-right">Pending Balance (₹)</th>
                        <th class="px-4 py-3.5 text-center w-20">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(row, idx) in paginatedRows" :key="row.employee_id">
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3.5 text-center font-mono font-bold text-slate-400" x-text="((currentPage - 1) * getEffectivePerPage()) + idx + 1"></td>
                            <td class="px-4 py-3.5">
                                <div class="font-extrabold text-slate-900" x-text="row.employee_name"></div>
                                <div class="text-[10px] font-mono text-slate-400" x-text="row.employee_code + ' • ' + row.designation"></div>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-slate-100 text-slate-800 border border-slate-200 font-mono" x-text="row.assigned_units_count"></span>
                                <div class="text-[10px] text-slate-400 mt-0.5 max-w-[200px] mx-auto truncate" x-show="row.assigned_doors_label" x-text="row.assigned_doors_label" :title="row.assigned_doors_label"></div>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold font-mono border"
                                      :class="row.sold_units_count > 0 ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-slate-50 text-slate-400 border-slate-200'"
                                      x-text="row.sold_units_count"></span>
                                <div class="text-[10px] text-slate-500 mt-0.5 max-w-[200px] mx-auto truncate" x-show="row.sold_doors_label" x-text="row.sold_doors_label" :title="row.sold_doors_label"></div>
                            </td>
                            <td class="px-4 py-3.5 text-right font-mono">
                                <div class="font-extrabold text-emerald-700 inline-block cursor-help" :data-amt-words="row.commission_earned" x-text="formatMoney(row.commission_earned)"></div>
                                <div class="text-[9px] text-slate-400" x-show="row.locked_commission > row.commission_earned + 0.01">
                                    Locked: <span class="inline-block cursor-help" :data-amt-words="row.locked_commission" x-text="formatMoney(row.locked_commission)"></span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-right font-mono">
                                <div class="font-extrabold text-blue-700 inline-block cursor-help" :data-amt-words="row.paid_via_payroll" x-text="formatMoney(row.paid_via_payroll)"></div>
                                <div class="text-[9px] text-amber-700 font-bold" x-show="row.in_pending_payroll > 0">
                                    Pending Pay: <span class="inline-block cursor-help" :data-amt-words="row.in_pending_payroll > 0 ? row.in_pending_payroll : ''" x-text="formatMoney(row.in_pending_payroll)"></span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-right font-mono">
                                <span class="font-black inline-block cursor-help" :class="row.pending_balance > 0.01 ? 'text-[#8a7522]' : 'text-emerald-700'" :data-amt-words="row.pending_balance" x-text="formatMoney(row.pending_balance)"></span>
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <button type="button" @click="exportRowPdf(row)"
                                            class="p-2 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white transition inline-flex items-center justify-center shadow-xs cursor-pointer group"
                                            title="Download Individual Staff PDF"
                                            :aria-label="'Download PDF for ' + (row.employee_name || 'Staff')">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                            <polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                            <rect x="3" y="11.5" width="18" height="7.5" rx="1.5" fill="currentColor"/>
                                            <text x="12" y="17" text-anchor="middle" font-size="5.8" font-weight="900" font-family="Arial, Helvetica, sans-serif" class="fill-white group-hover:fill-rose-600">PDF</text>
                                        </svg>
                                    </button>
                                    <button type="button" @click="openDetails(row)"
                                            class="p-2 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29]/20 text-[#a38c29] hover:text-[#8a7522] transition inline-flex items-center justify-center shadow-xs cursor-pointer"
                                            title="View Assigned & Sold Unit Breakdown">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <template x-if="filteredRows.length === 0">
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-slate-400 italic">No marketing staff records match the selected filters.</td>
                        </tr>
                    </template>
                </tbody>
                <tfoot x-show="filteredRows.length > 0" class="bg-slate-50 border-t-2 border-slate-200 font-extrabold text-xs">
                    <tr>
                        <td colspan="2" class="px-4 py-3 text-slate-900 uppercase tracking-wider">TOTAL (<span x-text="summaryTotals.staff_count"></span> STAFF)</td>
                        <td class="px-4 py-3 text-center font-mono text-slate-900" x-text="summaryTotals.assigned_units"></td>
                        <td class="px-4 py-3 text-center font-mono text-rose-700" x-text="summaryTotals.sold_units"></td>
                        <td class="px-4 py-3 text-right font-mono text-emerald-700"><span class="inline-block cursor-help" :data-amt-words="summaryTotals.commission_earned" x-text="formatMoney(summaryTotals.commission_earned)"></span></td>
                        <td class="px-4 py-3 text-right font-mono text-blue-700"><span class="inline-block cursor-help" :data-amt-words="summaryTotals.paid_via_payroll" x-text="formatMoney(summaryTotals.paid_via_payroll)"></span></td>
                        <td class="px-4 py-3 text-right font-mono text-[#8a7522]"><span class="inline-block cursor-help" :data-amt-words="summaryTotals.pending_balance" x-text="formatMoney(summaryTotals.pending_balance)"></span></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- ── Table Pagination (Polished ERP DataTable Bar — Treasury Report style) ── --}}
        <div class="treasury-pagination-bar px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl print:hidden" x-show="filteredRows.length > 0">
            {{-- Left: Entries Info --}}
            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                    <span>
                        Showing
                        <span class="font-black text-slate-900 font-mono" x-text="filteredRows.length > 0 ? ((currentPage - 1) * getEffectivePerPage() + 1) : 0"></span>
                        –
                        <span class="font-black text-slate-900 font-mono" x-text="Math.min(currentPage * getEffectivePerPage(), filteredRows.length)"></span>
                        of
                        <span class="font-black text-[#8a7522] font-mono" x-text="filteredRows.length"></span>
                        staff
                    </span>
                </div>
            </div>

            {{-- Right: Rows-Per-Page Selector (Left of Paginator) + Gold Pill Pagination Controls --}}
            <div class="flex flex-wrap items-center gap-3">
                {{-- Custom Gold Rows-Per-Page Dropdown (Right Beside Prev/Page Pills, Opens Upward) --}}
                <div class="relative flex items-center gap-2 text-[11px] font-bold text-slate-600" @click.outside="perPageOpen = false">
                    <span class="text-[10px] uppercase tracking-wider text-slate-400 font-extrabold">Rows</span>
                    <button type="button"
                            @click="perPageOpen = !perPageOpen"
                            aria-label="Rows per page"
                            class="h-8 min-w-[82px] px-3 bg-white border rounded-xl text-xs font-extrabold text-slate-800 flex items-center justify-between gap-2 shadow-2xs transition cursor-pointer"
                            :class="perPageOpen ? 'border-[#a38c29] ring-2 ring-[#a38c29]/15 text-[#8a7522]' : 'border-slate-200 hover:border-[#a38c29]/60'">
                        <span class="font-mono" x-text="perPage === 'all' ? 'All' : perPage"></span>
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
                        <template x-for="opt in [
                            { value: 10, label: '10 rows' },
                            { value: 25, label: '25 rows' },
                            { value: 50, label: '50 rows' },
                            { value: 100, label: '100 rows' },
                            { value: 250, label: '250 rows' },
                            { value: 'all', label: 'All rows' }
                        ]" :key="String(opt.value)">
                            <button type="button"
                                    @click="perPage = opt.value; currentPage = 1; perPageOpen = false"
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
                    <button type="button" @click="if (currentPage > 1) currentPage--"
                            :disabled="currentPage <= 1"
                            class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        <span>Prev</span>
                    </button>

                    <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                    {{-- Page Numbers --}}
                    <template x-for="(p, idx) in pageNumbers" :key="'scrpg-' + idx + '-' + p">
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

                    <button type="button" @click="if (currentPage < totalPages) currentPage++"
                            :disabled="currentPage >= totalPages"
                            class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                        <span>Next</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- View Staff Unit & Commission Breakdown Modal --}}
    <div x-show="detailModalOpen" x-cloak style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-4xl w-full shadow-2xl overflow-hidden border-0 ring-0 outline-none" @click.outside="detailModalOpen = false">
            <div class="bg-[#2a2415] p-5 text-white flex items-center justify-between border-b border-[#a38c29]/30">
                <div>
                    <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40 mb-1">Unit &amp; Commission Breakdown</span>
                    <h3 class="font-black text-base uppercase tracking-wider text-white">
                        <span x-text="activeDetailRow?.employee_name || ''"></span>
                        <span class="text-[#f3e5ab] font-mono text-xs ml-1" x-text="activeDetailRow ? '(' + activeDetailRow.employee_code + ')' : ''"></span>
                    </h3>
                </div>
                <button type="button" @click="detailModalOpen = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer">✕</button>
            </div>
            <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto text-xs">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                    <div>
                        <span class="block text-[9px] font-bold uppercase text-slate-400">Assigned / Sold</span>
                        <span class="font-mono font-extrabold text-slate-900" x-text="(activeDetailRow?.assigned_units_count || 0) + ' Assigned / ' + (activeDetailRow?.sold_units_count || 0) + ' Sold'"></span>
                    </div>
                    <div>
                        <span class="block text-[9px] font-bold uppercase text-slate-400">Commission Earned</span>
                        <span class="font-mono font-extrabold text-emerald-700 inline-block cursor-help" :data-amt-words="activeDetailRow?.commission_earned || 0" x-text="formatMoney(activeDetailRow?.commission_earned || 0)"></span>
                    </div>
                    <div>
                        <span class="block text-[9px] font-bold uppercase text-slate-400">Paid (via Payroll)</span>
                        <span class="font-mono font-extrabold text-blue-700 inline-block cursor-help" :data-amt-words="activeDetailRow?.paid_via_payroll || 0" x-text="formatMoney(activeDetailRow?.paid_via_payroll || 0)"></span>
                    </div>
                    <div>
                        <span class="block text-[9px] font-bold uppercase text-slate-400">Pending Balance</span>
                        <span class="font-mono font-black text-[#8a7522] inline-block cursor-help" :data-amt-words="activeDetailRow?.pending_balance || 0" x-text="formatMoney(activeDetailRow?.pending_balance || 0)"></span>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left text-[11px] border-collapse">
                        <thead class="bg-slate-100 text-[9px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-2.5 px-3">Project / Unit</th>
                                <th class="py-2.5 px-3 text-center">Status</th>
                                <th class="py-2.5 px-3">Sale / Customer</th>
                                <th class="py-2.5 px-3 text-right">Realized Receipt</th>
                                <th class="py-2.5 px-3 text-center">Percentage</th>
                                <th class="py-2.5 px-3 text-right">Earned</th>
                                <th class="py-2.5 px-3 text-right">Paid (Payroll)</th>
                                <th class="py-2.5 px-3 text-right">Pending Bal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="u in (activeDetailRow?.units || [])" :key="'det-' + u.unit_id">
                                <tr>
                                    <td class="py-2.5 px-3">
                                        <div class="font-extrabold text-slate-900" x-text="u.door_no"></div>
                                        <div class="text-[10px] text-slate-400" x-text="u.project_name + ' • ' + u.floor_name"></div>
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase border"
                                              :class="u.is_sold ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
                                              x-text="u.unit_status"></span>
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <div class="font-semibold text-slate-700" x-text="u.customer_name || '—'"></div>
                                        <div class="text-[10px] font-mono text-slate-400" x-text="u.sale_number || 'Not Sold'"></div>
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono text-slate-700"><span :class="u.is_sold ? 'inline-block cursor-help' : ''" :data-amt-words="u.is_sold ? u.realized_amount : ''" x-text="u.is_sold ? formatMoney(u.realized_amount) : '—'"></span></td>
                                    <td class="py-2.5 px-3 text-center font-mono" x-text="u.commission_type === 'fixed' ? ('Fixed ' + formatMoney(u.commission_rate)) : (Number(u.commission_rate).toFixed(2) + '%')"></td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-700"><span class="inline-block cursor-help" :data-amt-words="u.commission_earned" x-text="formatMoney(u.commission_earned)"></span></td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold text-blue-700"><span class="inline-block cursor-help" :data-amt-words="u.paid_via_payroll" x-text="formatMoney(u.paid_via_payroll)"></span></td>
                                    <td class="py-2.5 px-3 text-right font-mono font-black text-[#8a7522]"><span class="inline-block cursor-help" :data-amt-words="u.pending_balance" x-text="formatMoney(u.pending_balance)"></span></td>
                                </tr>
                            </template>
                            <template x-if="!(activeDetailRow?.units || []).length">
                                <tr>
                                    <td colspan="8" class="py-6 text-center text-slate-400 italic">No unit assignments found for this employee under the active project filter.</td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end items-center gap-2.5">
                    <button type="button" @click="if (activeDetailRow) exportRowPdf(activeDetailRow)" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold uppercase inline-flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Export PDF</span>
                    </button>
                    <button type="button" @click="detailModalOpen = false" class="px-5 py-2 rounded-xl bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-bold uppercase cursor-pointer">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function staffCommissionReportApp() {
    const initData = window.__staffCommReportInit || {};
    return {
        projects: initData.projects || [],
        defaultProjectId: initData.defaultProjectId || 'all',
        staffList: initData.staffList || [],
        unitRecords: initData.unitRecords || [],

        search: '',
        filterProjectId: initData.defaultProjectId || 'all',
        filterEmployeeId: '',
        filterStatus: '',

        projectOpen: false,
        projectSearch: '',
        empOpen: false,
        empSearch: '',
        statusOpen: false,

        currentPage: 1,
        perPage: 10,
        perPageOpen: false,

        detailModalOpen: false,
        activeDetailRow: null,
        pdfPayload: '{}',

        init() {},

        get selectedProjectName() {
            if (!this.filterProjectId || this.filterProjectId === 'all') return 'All Projects';
            const found = (this.projects || []).find(p => String(p.id) === String(this.filterProjectId));
            return found ? found.name : 'All Projects';
        },
        get filteredProjectsList() {
            const q = (this.projectSearch || '').trim().toLowerCase();
            if (!q) return this.projects || [];
            return (this.projects || []).filter(p => (p.name || '').toLowerCase().includes(q));
        },
        get selectedEmployeeName() {
            if (!this.filterEmployeeId) return 'All Marketing Staff';
            const found = (this.staffList || []).find(e => String(e.id) === String(this.filterEmployeeId));
            return found ? found.name : 'All Marketing Staff';
        },
        get filteredStaffSelectList() {
            const q = (this.empSearch || '').trim().toLowerCase();
            if (!q) return this.staffList || [];
            return (this.staffList || []).filter(e =>
                (e.name || '').toLowerCase().includes(q) || (e.employee_id || '').toLowerCase().includes(q)
            );
        },
        get selectedStatusLabel() {
            if (this.filterStatus === 'pending') return 'Has Pending Balance';
            if (this.filterStatus === 'paid') return 'Fully Paid';
            if (this.filterStatus === 'no_closures') return 'No Closures Yet';
            return 'All Statuses';
        },

        resetFilters() {
            this.search = '';
            this.filterProjectId = this.defaultProjectId || 'all';
            this.filterEmployeeId = '';
            this.filterStatus = '';
            this.currentPage = 1;
        },

        get aggregatedRows() {
            const byEmp = {};
            (this.staffList || []).forEach(emp => {
                byEmp[emp.id] = {
                    employee_id: emp.id,
                    employee_code: emp.employee_id,
                    employee_name: emp.name,
                    designation: emp.designation,
                    assigned_units_count: 0,
                    sold_units_count: 0,
                    assigned_doors: [],
                    sold_doors: [],
                    locked_commission: 0,
                    commission_earned: 0,
                    paid_via_payroll: 0,
                    in_pending_payroll: 0,
                    pending_balance: 0,
                    units: [],
                };
            });

            (this.unitRecords || []).forEach(rec => {
                if (this.filterProjectId && this.filterProjectId !== 'all' && String(rec.project_id) !== String(this.filterProjectId)) {
                    return;
                }
                const target = byEmp[rec.employee_id];
                if (!target) return;

                if (rec.is_assigned) {
                    target.assigned_units_count++;
                    target.assigned_doors.push(rec.door_no);
                }
                if (rec.is_sold) {
                    target.sold_units_count++;
                    target.sold_doors.push(rec.door_no);
                }
                target.locked_commission += Number(rec.locked_commission || 0);
                target.commission_earned += Number(rec.commission_earned || 0);
                target.paid_via_payroll += Number(rec.paid_via_payroll || 0);
                target.in_pending_payroll += Number(rec.in_pending_payroll || 0);
                target.pending_balance += Number(rec.pending_balance || 0);
                target.units.push(rec);
            });

            return Object.values(byEmp).map(r => ({
                ...r,
                locked_commission: Math.round(r.locked_commission * 100) / 100,
                commission_earned: Math.round(r.commission_earned * 100) / 100,
                paid_via_payroll: Math.round(r.paid_via_payroll * 100) / 100,
                in_pending_payroll: Math.round(r.in_pending_payroll * 100) / 100,
                pending_balance: Math.round(r.pending_balance * 100) / 100,
                assigned_doors_label: r.assigned_doors.join(', '),
                sold_doors_label: r.sold_doors.join(', '),
            }));
        },

        get filteredRows() {
            const q = (this.search || '').trim().toLowerCase();
            return (this.aggregatedRows || []).filter(row => {
                if (this.filterEmployeeId && String(row.employee_id) !== String(this.filterEmployeeId)) {
                    return false;
                }
                if (this.filterStatus === 'pending' && row.pending_balance <= 0.01) {
                    return false;
                }
                if (this.filterStatus === 'paid' && !(row.commission_earned > 0 && row.pending_balance <= 0.01)) {
                    return false;
                }
                if (this.filterStatus === 'no_closures' && row.sold_units_count > 0) {
                    return false;
                }
                if (q) {
                    const matchName = (row.employee_name || '').toLowerCase().includes(q);
                    const matchCode = (row.employee_code || '').toLowerCase().includes(q);
                    const matchDoors = (row.assigned_doors_label || '').toLowerCase().includes(q)
                        || (row.sold_doors_label || '').toLowerCase().includes(q);
                    if (!matchName && !matchCode && !matchDoors) return false;
                }
                return true;
            });
        },

        get summaryTotals() {
            const rows = this.filteredRows || [];
            return {
                staff_count: rows.length,
                assigned_units: rows.reduce((s, r) => s + r.assigned_units_count, 0),
                sold_units: rows.reduce((s, r) => s + r.sold_units_count, 0),
                commission_earned: Math.round(rows.reduce((s, r) => s + r.commission_earned, 0) * 100) / 100,
                paid_via_payroll: Math.round(rows.reduce((s, r) => s + r.paid_via_payroll, 0) * 100) / 100,
                in_pending_payroll: Math.round(rows.reduce((s, r) => s + r.in_pending_payroll, 0) * 100) / 100,
                pending_balance: Math.round(rows.reduce((s, r) => s + r.pending_balance, 0) * 100) / 100,
            };
        },

        getEffectivePerPage() {
            if (this.perPage === 'all') return Math.max(this.filteredRows.length, 1);
            return Number(this.perPage) || 10;
        },
        get totalPages() {
            return Math.max(1, Math.ceil(this.filteredRows.length / this.getEffectivePerPage()));
        },
        get paginatedRows() {
            const safePage = Math.min(Math.max(1, this.currentPage), this.totalPages);
            const size = this.getEffectivePerPage();
            const start = (safePage - 1) * size;
            return this.filteredRows.slice(start, start + size);
        },
        get pageNumbers() {
            const total = this.totalPages;
            const cur = Math.min(Math.max(1, this.currentPage), total);
            if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
            if (cur <= 4) return [1, 2, 3, 4, 5, '...', total];
            if (cur >= total - 3) return [1, '...', total - 4, total - 3, total - 2, total - 1, total];
            return [1, '...', cur - 1, cur, cur + 1, '...', total];
        },

        openDetails(row) {
            this.activeDetailRow = row;
            this.detailModalOpen = true;
        },

        formatMoney(val) {
            return '₹' + Number((parseFloat(val || 0)).toFixed(2)).toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        },

        exportPdf() {
            const payload = {
                filters: {
                    project_id: this.filterProjectId,
                    project_name: this.selectedProjectName,
                    employee_name: this.selectedEmployeeName,
                },
                rows: this.filteredRows,
                totals: this.summaryTotals,
            };
            this.pdfPayload = JSON.stringify(payload);
            this.$nextTick(() => this.$refs.pdfForm.submit());
        },

        exportRowPdf(row) {
            if (!row) return;
            const payload = {
                mode: 'individual',
                filters: {
                    project_id: this.filterProjectId,
                    project_name: this.selectedProjectName,
                },
                staff: row,
            };
            this.pdfPayload = JSON.stringify(payload);
            this.$nextTick(() => this.$refs.pdfForm.submit());
        },

        async exportExcel() {
            const list = this.filteredRows || [];
            if (!list.length) {
                alert('No staff commission records to export.');
                return;
            }
            const workbook = new ExcelJS.Workbook();
            workbook.creator = 'TABASCO ERP';
            const ws = workbook.addWorksheet('Staff Commission Report');
            ws.columns = [
                { width: 6 },
                { width: 28 },
                { width: 14 },
                { width: 26 },
                { width: 14 },
                { width: 24 },
                { width: 20 },
                { width: 20 },
                { width: 20 },
            ];

            ws.mergeCells('A1:I1');
            const titleCell = ws.getCell('A1');
            titleCell.value = 'STAFF-WISE UNIT ASSIGNMENT & COMMISSION REPORT';
            titleCell.font = { name: 'Calibri', size: 15, bold: true, color: { argb: 'FFFFFFFF' } };
            titleCell.alignment = { horizontal: 'center', vertical: 'middle' };
            titleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2A2415' } };
            ws.getRow(1).height = 30;

            ws.mergeCells('A2:I2');
            const subCell = ws.getCell('A2');
            subCell.value = `Project: ${this.selectedProjectName}  |  Staff: ${this.selectedEmployeeName}  |  Generated: ${new Date().toLocaleDateString('en-IN')}`;
            subCell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF334155' } };
            subCell.alignment = { horizontal: 'center', vertical: 'middle' };
            subCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
            ws.getRow(2).height = 22;

            ws.addRow([]);
            const hdrRow = ws.addRow([
                '#',
                'Employee Name (Code)',
                'Assigned Count',
                'Assigned Units',
                'Sold Count',
                'Sold Units',
                'Commission Earned (INR)',
                'Paid via Payroll (INR)',
                'Pending Balance (INR)',
            ]);
            hdrRow.height = 24;
            hdrRow.eachCell((cell) => {
                cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF17365D' } };
                cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                cell.border = { top: { style: 'thin' }, left: { style: 'thin' }, bottom: { style: 'thin' }, right: { style: 'thin' } };
            });

            list.forEach((row, idx) => {
                const r = ws.addRow([
                    idx + 1,
                    `${row.employee_name} (${row.employee_code})`,
                    row.assigned_units_count,
                    row.assigned_doors_label || '—',
                    row.sold_units_count,
                    row.sold_doors_label || '—',
                    row.commission_earned,
                    row.paid_via_payroll,
                    row.pending_balance,
                ]);
                r.height = 22;
                r.eachCell((cell, colNumber) => {
                    cell.border = { top: { style: 'thin', color: { argb: 'FFCBD5E1' } }, left: { style: 'thin', color: { argb: 'FFCBD5E1' } }, bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } }, right: { style: 'thin', color: { argb: 'FFCBD5E1' } } };
                    cell.alignment = { horizontal: (colNumber === 2 || colNumber === 4 || colNumber === 6) ? 'left' : (colNumber >= 7 ? 'right' : 'center'), vertical: 'middle', wrapText: true };
                    if (colNumber >= 7) {
                        cell.numFormat = '#,##0.00';
                        cell.font = { name: 'Calibri', size: 10, bold: true };
                    }
                });
            });

            const tot = this.summaryTotals;
            const totRow = ws.addRow([
                '',
                `TOTAL (${tot.staff_count} Staff)`,
                tot.assigned_units,
                '',
                tot.sold_units,
                '',
                tot.commission_earned,
                tot.paid_via_payroll,
                tot.pending_balance,
            ]);
            totRow.height = 26;
            totRow.eachCell((cell, colNumber) => {
                cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
                cell.alignment = { horizontal: colNumber >= 7 ? 'right' : 'center', vertical: 'middle' };
                if (colNumber >= 7) cell.numFormat = '#,##0.00';
            });

            // Sheet 2: Unit-wise Breakdown (includes Percentage column matching Individual PDF)
            const unitRows = [];
            list.forEach((staffRow) => {
                (staffRow.units || []).forEach((u) => {
                    unitRows.push({ staff: staffRow, u });
                });
            });
            const wsUnits = workbook.addWorksheet('Unit Breakdown');
            wsUnits.columns = [
                { width: 6 },
                { width: 26 },
                { width: 22 },
                { width: 14 },
                { width: 12 },
                { width: 20 },
                { width: 22 },
                { width: 18 },
                { width: 15 },
                { width: 16 },
                { width: 16 },
                { width: 16 },
            ];
            wsUnits.mergeCells('A1:L1');
            const uTitle = wsUnits.getCell('A1');
            uTitle.value = 'STAFF-WISE UNIT COMMISSION BREAKDOWN';
            uTitle.font = { name: 'Calibri', size: 14, bold: true, color: { argb: 'FFFFFFFF' } };
            uTitle.alignment = { horizontal: 'center', vertical: 'middle' };
            uTitle.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2A2415' } };
            wsUnits.getRow(1).height = 28;

            wsUnits.mergeCells('A2:L2');
            const uSub = wsUnits.getCell('A2');
            uSub.value = `Project: ${this.selectedProjectName}  |  Staff: ${this.selectedEmployeeName}  |  Generated: ${new Date().toLocaleDateString('en-IN')}`;
            uSub.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF334155' } };
            uSub.alignment = { horizontal: 'center', vertical: 'middle' };
            uSub.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
            wsUnits.getRow(2).height = 22;

            wsUnits.addRow([]);
            const uHdr = wsUnits.addRow([
                '#',
                'Employee Name (Code)',
                'Project',
                'Unit / Door No',
                'Status',
                'Sale No',
                'Customer',
                'Realized Receipt (INR)',
                'Percentage',
                'Earned (INR)',
                'Paid via Payroll (INR)',
                'Pending Balance (INR)',
            ]);
            uHdr.height = 24;
            uHdr.eachCell((cell) => {
                cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
                cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF17365D' } };
                cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                cell.border = { top: { style: 'thin' }, left: { style: 'thin' }, bottom: { style: 'thin' }, right: { style: 'thin' } };
            });

            unitRows.forEach(({ staff: s, u }, idx) => {
                const pctLabel = u.commission_type === 'fixed'
                    ? ('Fixed ₹' + Number(u.commission_rate || 0).toFixed(2))
                    : (Number(u.commission_rate || 0).toFixed(2) + '%');
                const ur = wsUnits.addRow([
                    idx + 1,
                    `${s.employee_name} (${s.employee_code})`,
                    u.project_name || '—',
                    u.door_no || '—',
                    u.unit_status || (u.is_sold ? 'Sold' : 'Available'),
                    u.sale_number || 'Not Sold',
                    u.customer_name || '—',
                    u.is_sold ? Number(u.realized_amount || 0) : 0,
                    pctLabel,
                    Number(u.commission_earned || 0),
                    Number(u.paid_via_payroll || 0),
                    Number(u.pending_balance || 0),
                ]);
                ur.height = 20;
                ur.eachCell((cell, colNumber) => {
                    cell.border = { top: { style: 'thin', color: { argb: 'FFCBD5E1' } }, left: { style: 'thin', color: { argb: 'FFCBD5E1' } }, bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } }, right: { style: 'thin', color: { argb: 'FFCBD5E1' } } };
                    cell.alignment = { horizontal: (colNumber === 8 || colNumber >= 10) ? 'right' : (colNumber === 1 || colNumber === 5 || colNumber === 9 ? 'center' : 'left'), vertical: 'middle', wrapText: true };
                    if (colNumber === 8 || colNumber >= 10) {
                        cell.numFormat = '#,##0.00';
                        cell.font = { name: 'Calibri', size: 10, bold: colNumber >= 10 };
                    }
                });
            });

            const buf = await workbook.xlsx.writeBuffer();
            const blob = new Blob([buf], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `Staff_Commission_Report_${new Date().toISOString().slice(0, 10)}.xlsx`;
            a.click();
            URL.revokeObjectURL(url);
        }
    };
}
</script>
@include('partials.amount-words-tooltip')
</x-erp-layout>
