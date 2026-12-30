@extends('layouts.erp')

@section('title', 'Daily Site Expenses - Hindustan Real Estate ERP')

@section('content')
<div class="p-6 h-full overflow-y-auto" x-data="dailySiteExpenses()">
    <div class="w-full space-y-6">
        <!-- Flash & Error Notifications -->
        @if(session('status') || session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold uppercase tracking-wide flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ session('status') ?? session('success') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-emerald-800 hover:opacity-75 font-black text-sm">✕</button>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold uppercase tracking-wide flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-rose-600 hover:opacity-75 font-black text-sm">✕</button>
            </div>
        @endif

        <!-- Breadcrumb & Top Action Header (Identical to Contractor Master Format) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="text-xs font-bold text-slate-400 tracking-wide uppercase flex items-center gap-2">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-600 transition">Home</a>
                <span class="text-slate-300">›</span>
                <span>Petty Cash & Site Expense</span>
                <span class="text-slate-300">›</span>
                <span class="text-[#a38c29] font-black">Daily Site Expenses</span>
            </div>

            <div class="flex items-center gap-2.5 self-start sm:self-auto">
                <button type="button" @click="exportExcel()" :disabled="isExporting" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-2.5 text-xs font-extrabold text-white shadow-md transition-all duration-200 uppercase tracking-wider cursor-pointer disabled:opacity-60">
                    <svg x-show="!isExporting" class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <svg x-show="isExporting" class="w-4 h-4 text-white animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span x-text="isExporting ? 'Exporting...' : 'Excel Report'">Excel Report</span>
                </button>
                <button type="button" @click="exportPdf()" class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 hover:bg-rose-700 px-4 py-2.5 text-xs font-extrabold text-white shadow-md transition-all duration-200 uppercase tracking-wider cursor-pointer">
                    <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="none">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="3" y="11.5" width="18" height="7.5" rx="1.5" fill="currentColor"/>
                        <text x="12" y="17" text-anchor="middle" font-size="5.8" font-weight="900" font-family="Arial, Helvetica, sans-serif" fill="#e11d48">PDF</text>
                    </svg>
                    <span>EXPORT PDF</span>
                </button>
                <button type="button" @click="openExpenseModal()" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#a38c29] hover:bg-[#8a741f] px-5 py-2.5 text-xs font-extrabold text-white shadow-md shadow-[#a38c29]/20 transition-all duration-200 flex-shrink-0 uppercase tracking-wider cursor-pointer">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    <span> New Expense</span>
                </button>
            </div>
        </div>

        <!-- Executive KPI Metric Cards (Matching Standard Executive Reference Format) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Card 1: Total Expenses --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-blue-600 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-blue-300 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(37,99,235,0.15)] cursor-default h-full">
                <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 border border-blue-100/60 transition-all duration-300 group-hover:bg-blue-600 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Total Site Expenses</span>
                    </div>
                    <span class="shrink-0 whitespace-nowrap text-[9px] text-blue-700 font-bold bg-blue-50 px-2 py-0.5 rounded-md border border-blue-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-blue-300 group-hover:bg-blue-100/60">
                        Total
                    </span>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-slate-900 font-mono tracking-tight block group-hover:text-blue-600 transition-colors duration-300">
                        <span class="inline-block cursor-help" :data-amt-words="Number(totalAmountRaw || 0)" x-text="'₹ ' + formattedTotalAmount">
                            ₹ {{ number_format($totalAmount, 2) }}
                        </span>
                    </span>
                    <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Filtered Site Outflow</p>
                </div>
            </div>

            {{-- Card 2: Petty Cash Balance --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-emerald-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(16,185,129,0.15)] cursor-default h-full">
                <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100/60 transition-all duration-300 group-hover:bg-emerald-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Petty Cash Balance</span>
                    </div>
                    <span class="shrink-0 whitespace-nowrap text-[9px] text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-emerald-300 group-hover:bg-emerald-100/60">
                        Available
                    </span>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-emerald-600 font-mono tracking-tight block group-hover:text-emerald-700 transition-colors duration-300">
                        <span class="inline-block cursor-help" :data-amt-words="Number(availableBalance || 0)" x-text="formatCurrency(availableBalance)">
                            ₹ {{ number_format($availableBalance ?? 0, 2) }}
                        </span>
                    </span>
                    <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Current In-Hand Balance</p>
                </div>
            </div>

            {{-- Card 3: Monthly Outflow --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-rose-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-rose-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(244,63,94,0.15)] cursor-default h-full">
                <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 border border-rose-100/60 transition-all duration-300 group-hover:bg-rose-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">This Month Outflow</span>
                    </div>
                    <span class="shrink-0 whitespace-nowrap text-[9px] text-rose-700 font-bold bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-rose-300 group-hover:bg-rose-100/60">
                        Monthly
                    </span>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-rose-600 font-mono tracking-tight block group-hover:text-rose-700 transition-colors duration-300">
                        <span class="inline-block cursor-help" :data-amt-words="Number(thisMonthTotal || 0)" x-text="formatCurrency(thisMonthTotal)">
                            ₹ {{ number_format($thisMonthTotal ?? 0, 2) }}
                        </span>
                    </span>
                    <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Month-to-Date Total</p>
                </div>
            </div>

            {{-- Card 4: Voucher Entries --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#a38c29]/50 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(163,140,41,0.15)] cursor-default h-full">
                <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] border border-[#a38c29]/20 transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 012-2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Voucher Entries</span>
                    </div>
                    <span class="shrink-0 whitespace-nowrap text-[9px] text-slate-600 font-bold bg-slate-50 px-2 py-0.5 rounded-md border border-slate-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-[#a38c29]/50 group-hover:text-[#a38c29] group-hover:bg-[#a38c29]/5">
                        Entries
                    </span>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-slate-900 font-mono tracking-tight block group-hover:text-[#a38c29] transition-colors duration-300" x-text="pagination.total">
                        {{ $expenses->total() }}
                    </span>
                    <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Recorded Vouchers</p>
                </div>
            </div>
        </div>

        {{-- Ultra-Clean Modern Light Search & Filter Panel (Single Row Compact Alignment) --}}
        <style>
            @media (min-width: 1024px) {
                .dse-filter-bar {
                    display: flex !important;
                    flex-wrap: nowrap !important;
                    align-items: center !important;
                    gap: 0.45rem !important;
                }
                .dse-filter-grid {
                    display: grid !important;
                    grid-template-columns: minmax(115px, 1.15fr) minmax(110px, 1fr) minmax(95px, 0.9fr) minmax(105px, 0.92fr) minmax(105px, 0.92fr) minmax(105px, 0.95fr) minmax(90px, 0.82fr) !important;
                    gap: 0.45rem !important;
                    flex: 1 1 0% !important;
                    min-width: 0 !important;
                    align-items: center !important;
                }
            }
            .dse-filter-bar .erp-search-input,
            .dse-filter-bar .erp-dropdown-trigger,
            .dse-filter-bar input[type="date"],
            .dse-filter-bar .dse-reset-btn {
                height: 38px !important;
                min-height: 38px !important;
                padding-top: 0 !important;
                padding-bottom: 0 !important;
                font-size: 11px !important;
                box-sizing: border-box !important;
            }
            .dse-btn-disabled {
                opacity: 0.45 !important;
                cursor: not-allowed !important;
                background-color: #e2e8f0 !important;
                color: #94a3b8 !important;
            }
        </style>
        <div class="dse-filter-bar bg-white rounded-2xl border border-slate-200/90 p-3 shadow-sm flex flex-wrap lg:flex-nowrap items-center justify-between gap-2 transition-all">
            <div class="dse-filter-grid grid grid-cols-1 sm:grid-cols-2 items-center gap-2 flex-1 min-w-0 w-full">
                {{-- Pro Search Input --}}
                <div class="relative group lg:flex-[1.15] min-w-0">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none">
                        <svg class="w-3.5 h-3.5 text-[#a38c29] group-focus-within:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" placeholder="Search Voucher..." 
                           x-model="filters.search" @input.debounce.300ms="fetchExpenses(1)"
                           class="w-full pl-8 pr-7 erp-search-input !text-[11px] !h-[36px]">
                    
                    {{-- Clear Button --}}
                    <div class="absolute inset-y-0 right-0 pr-2 flex items-center">
                        <button type="button" x-show="filters.search" @click="filters.search = ''; fetchExpenses(1)"
                                class="p-0.5 rounded-md bg-slate-200/70 hover:bg-rose-500 hover:text-white text-slate-600 transition" title="Clear Search">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Site / Project Filter (Custom Gold Popover) --}}
                <div class="relative lg:flex-1 min-w-0" @click.outside="projectFilterOpen = false">
                    <button type="button"
                            @click="projectFilterOpen = !projectFilterOpen; if(projectFilterOpen) { fyFilterOpen = false; categoryFilterOpen = false; paymentModeFilterOpen = false; }"
                            class="erp-dropdown-trigger !px-2.5 !h-[36px]"
                            :class="projectFilterOpen ? 'active' : ''">
                        <div class="flex items-center gap-1.5 overflow-hidden min-w-0 flex-1">
                            <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <span class="truncate text-[11px] font-bold"
                                  :class="(filters.project_id && filters.project_id !== 'All') ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                  x-text="getSelectedProjectName()">All Projects</span>
                        </div>

                        <div class="flex items-center gap-1 shrink-0 ml-1">
                            <template x-if="filters.project_id && filters.project_id !== 'All'">
                                <span @click.stop="selectProject('All')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </span>
                            </template>
                            <svg class="w-3 h-3 text-[#a38c29] transition-transform duration-200" :class="projectFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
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
                            <div @click="selectProject('All')"
                                 class="erp-dropdown-option"
                                 :class="(!filters.project_id || filters.project_id === 'All') ? 'selected-all' : ''">
                                <span>All Projects</span>
                            </div>
                            <template x-for="p in projectsList" :key="p.id">
                                <div @click="selectProject(String(p.id))"
                                     class="erp-dropdown-option"
                                     :class="String(filters.project_id) === String(p.id) ? 'selected' : ''">
                                    <span x-text="p.name"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Financial Year (FY) Filter Dropdown (Custom Gold Popover) --}}
                <div class="relative lg:flex-[0.95] min-w-0" @click.outside="fyFilterOpen = false">
                    <button type="button"
                            @click="fyFilterOpen = !fyFilterOpen; if(fyFilterOpen) { projectFilterOpen = false; categoryFilterOpen = false; paymentModeFilterOpen = false; }"
                            class="erp-dropdown-trigger !px-2.5 !h-[36px]"
                            :class="fyFilterOpen ? 'active' : ''">
                        <div class="flex items-center gap-1.5 overflow-hidden min-w-0 flex-1">
                            <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span class="truncate text-[11px] font-bold"
                                  :class="(filters.financial_year && filters.financial_year !== 'All') ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                  x-text="getSelectedFyName()">All FY</span>
                        </div>

                        <div class="flex items-center gap-1 shrink-0 ml-1">
                            <template x-if="filters.financial_year && filters.financial_year !== 'All'">
                                <span @click.stop="selectFinancialYear('All')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear Financial Year">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </span>
                            </template>
                            <svg class="w-3 h-3 text-[#a38c29] transition-transform duration-200" :class="fyFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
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

                {{-- From Date --}}
                <div class="relative lg:flex-[0.9] min-w-0">
                    <input type="date" id="expenseFromDateInput" x-model="filters.from_date" @change="onCustomDateChange()"
                           class="w-full px-2.5 h-[36px] bg-slate-50 hover:bg-white focus:bg-white border border-slate-250 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl text-[11px] font-bold text-slate-800 cursor-pointer focus:outline-none transition-all shadow-2xs">
                </div>

                {{-- To Date --}}
                <div class="relative lg:flex-[0.9] min-w-0">
                    <input type="date" id="expenseToDateInput" x-model="filters.to_date" @change="onCustomDateChange()"
                           class="w-full px-2.5 h-[36px] bg-slate-50 hover:bg-white focus:bg-white border border-slate-250 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl text-[11px] font-bold text-slate-800 cursor-pointer focus:outline-none transition-all shadow-2xs">
                </div>

                {{-- Category Filter (Custom Gold Popover) --}}
                <div class="relative lg:flex-1 min-w-0" @click.outside="categoryFilterOpen = false">
                    <button type="button"
                            @click="categoryFilterOpen = !categoryFilterOpen; if(categoryFilterOpen) { projectFilterOpen = false; fyFilterOpen = false; paymentModeFilterOpen = false; }"
                            class="erp-dropdown-trigger !px-2.5 !h-[36px]"
                            :class="categoryFilterOpen ? 'active' : ''">
                        <div class="flex items-center gap-1.5 overflow-hidden min-w-0 flex-1">
                            <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                            </svg>
                            <span class="truncate text-[11px] font-bold"
                                  :class="(filters.category && filters.category !== 'All') ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                  x-text="getSelectedCategoryName()">All Categories</span>
                        </div>

                        <div class="flex items-center gap-1 shrink-0 ml-1">
                            <template x-if="filters.category && filters.category !== 'All'">
                                <span @click.stop="selectCategory('All')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </span>
                            </template>
                            <svg class="w-3 h-3 text-[#a38c29] transition-transform duration-200" :class="categoryFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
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
                            <div @click="selectCategory('All')"
                                 class="erp-dropdown-option"
                                 :class="(!filters.category || filters.category === 'All') ? 'selected-all' : ''">
                                <span>All Categories</span>
                            </div>
                            @if(isset($masterCategories) && count($masterCategories) > 0)
                                @foreach($masterCategories as $cat)
                                    <div @click="selectCategory('{{ $cat->category }}')"
                                         class="erp-dropdown-option"
                                         :class="filters.category === '{{ $cat->category }}' ? 'selected' : ''">
                                        <span>{{ $cat->category }}</span>
                                    </div>
                                @endforeach
                            @else
                                <template x-for="cat in ['Refreshments', 'Transport', 'Minor Tools', 'Stationery', 'Labour Welfare', 'Electrical Material']" :key="cat">
                                    <div @click="selectCategory(cat)"
                                         class="erp-dropdown-option"
                                         :class="filters.category === cat ? 'selected' : ''">
                                        <span x-text="cat"></span>
                                    </div>
                                </template>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Payment Mode Filter (Custom Gold Popover) --}}
                <div class="relative lg:flex-[0.85] min-w-0" @click.outside="paymentModeFilterOpen = false">
                    <button type="button"
                            @click="paymentModeFilterOpen = !paymentModeFilterOpen; if(paymentModeFilterOpen) { projectFilterOpen = false; fyFilterOpen = false; categoryFilterOpen = false; }"
                            class="erp-dropdown-trigger !px-2.5 !h-[36px]"
                            :class="paymentModeFilterOpen ? 'active' : ''">
                        <div class="flex items-center gap-1.5 overflow-hidden min-w-0 flex-1">
                            <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <span class="truncate text-[11px] font-bold"
                                  :class="(filters.payment_mode && filters.payment_mode !== 'All') ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                  x-text="getSelectedPaymentModeName()">All Modes</span>
                        </div>

                        <div class="flex items-center gap-1 shrink-0 ml-1">
                            <template x-if="filters.payment_mode && filters.payment_mode !== 'All'">
                                <span @click.stop="selectPaymentMode('All')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </span>
                            </template>
                            <svg class="w-3 h-3 text-[#a38c29] transition-transform duration-200" :class="paymentModeFilterOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </button>

                    {{-- Payment Mode Popover Menu --}}
                    <div x-show="paymentModeFilterOpen" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-1"
                         class="erp-dropdown-popover"
                         style="display: none;">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                            <div @click="selectPaymentMode('All')"
                                 class="erp-dropdown-option"
                                 :class="(!filters.payment_mode || filters.payment_mode === 'All') ? 'selected-all' : ''">
                                <span>All Modes</span>
                            </div>
                            <div @click="selectPaymentMode('Cash')"
                                 class="erp-dropdown-option"
                                 :class="filters.payment_mode === 'Cash' ? 'selected' : ''">
                                <span>Cash</span>
                            </div>
                            <div @click="selectPaymentMode('UPI')"
                                 class="erp-dropdown-option"
                                 :class="filters.payment_mode === 'UPI' ? 'selected' : ''">
                                <span>UPI</span>
                            </div>
                            <div @click="selectPaymentMode('Cheque')"
                                 class="erp-dropdown-option"
                                 :class="filters.payment_mode === 'Cheque' ? 'selected' : ''">
                                <span>Cheque</span>
                            </div>
                            <div @click="selectPaymentMode('Bank Transfer')"
                                 class="erp-dropdown-option"
                                 :class="filters.payment_mode === 'Bank Transfer' ? 'selected' : ''">
                                <span>Bank Transfer</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Reset Filters Button --}}
            <button @click="resetFilters()"
                    class="dse-reset-btn inline-flex items-center justify-center gap-1.5 rounded-xl theme-btn px-4 py-2 h-[38px] text-[11px] font-extrabold flex-shrink-0 uppercase tracking-wider group active:scale-95 cursor-pointer whitespace-nowrap">
                <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Reset Filters</span>
            </button>
        </div>

        <!-- Main Content Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200">
            
            <!-- Table -->
            <div class="overflow-x-auto rounded-t-2xl">
                <table class="w-full text-left whitespace-nowrap">
                    <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider">
                        <tr class="erp-table-header border-b border-slate-700">
                            <th class="px-6 py-3 border-r border-slate-600">Date</th>
                            <th class="px-6 py-3 border-r border-slate-600">Voucher No.</th>
                            <th class="px-6 py-3 border-r border-slate-600">Category</th>
                            <th class="px-6 py-3 border-r border-slate-600">Particulars</th>
                            <th class="px-6 py-3 border-r border-slate-600">Payment Mode</th>
                            <th class="px-6 py-3 border-r border-slate-600">Bill No.</th>
                            <th class="px-6 py-3 text-right border-r border-slate-600">Amount (₹)</th>
                            <th class="px-6 py-3 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-for="expense in expensesList" :key="expense.id">
                            <tr class="hover:bg-[#f8f9fa] transition-colors group">
                                <td class="px-6 py-4 text-[12px] font-medium text-gray-600" x-text="expense.formatted_date"></td>
                                <td class="px-6 py-4 text-[12px] font-bold text-[#a38c29]" x-text="expense.voucher_number"></td>
                                <td class="px-6 py-4 text-[12px] font-medium text-gray-700" x-text="expense.category"></td>
                                <td class="px-6 py-4 text-[12px] font-medium text-gray-600 truncate max-w-[200px]" :title="expense.narration" x-text="expense.narration"></td>
                                <td class="px-6 py-4 text-[12px] font-medium text-gray-600" x-text="expense.payment_mode"></td>
                                <td class="px-6 py-4 text-[12px] font-medium text-gray-500" x-text="expense.bill_no || '-'"></td>
                                <td class="px-6 py-4 text-[12px] font-bold text-gray-900 text-right">
                                    <span class="inline-block cursor-help" :data-amt-words="Number(expense.amount || 0)" x-text="expense.amount.toFixed(2)"></span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <button type="button" @click="openViewModal(expense)" class="w-8 h-8 rounded-xl bg-[#f0e8d5] hover:bg-[#e4dac0] text-[#917d23] transition-all inline-flex items-center justify-center cursor-pointer shadow-2xs active:scale-95" title="View Details">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </button>
                                        <button type="button"
                                                :disabled="Boolean(expense.is_historical) || window.isErpDateLocked(expense.transaction_date, 'financial')"
                                                @click="!expense.is_historical && !window.isErpDateLocked(expense.transaction_date, 'financial') && openEditModal(expense)"
                                                class="w-8 h-8 rounded-xl transition-all inline-flex items-center justify-center shadow-2xs"
                                                :class="(expense.is_historical || window.isErpDateLocked(expense.transaction_date, 'financial')) ? 'dse-btn-disabled' : 'bg-[#dce6d5] hover:bg-[#cfdcc3] text-[#0d7a54] cursor-pointer active:scale-95'"
                                                :title="expense.is_historical ? 'Historical entry (Edit disabled)' : (window.isErpDateLocked(expense.transaction_date, 'financial') ? 'Locked by Lock In Period' : 'Edit')">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <template x-if="expensesList.length === 0">
                            <tr>
                                <td colspan="8" class="px-6 py-8 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-12 h-12 text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                        <p class="text-[13px] font-bold text-gray-500">No expenses found</p>
                                        <p class="text-[11px] text-gray-400 mt-1">Adjust your search query or filters.</p>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot x-show="expensesList.length > 0">
                        <tr class="bg-slate-100/90 font-black text-slate-900 border-t-2 border-[#a38c29]">
                            <td colspan="6" class="px-6 py-3 text-right uppercase tracking-wider text-[10.5px] text-slate-700 font-bold border-r border-slate-200/40">Grand Totals:</td>
                            <td class="px-6 py-3 text-right font-mono text-xs text-slate-900 whitespace-nowrap font-black border-r border-slate-200/40">
                                <span class="inline-block cursor-help" :data-amt-words="Number(totalAmountRaw || 0)" x-text="'₹' + formattedTotalAmount"></span>
                            </td>
                            <td class="px-6 py-3"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- ── Table Pagination (Polished ERP DataTable Bar) ── --}}
            <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl" x-show="(pagination.total || 0) > 0" style="display: none;">
                {{-- Left: Entries Info --}}
                <div class="flex flex-wrap items-center gap-3">
                    <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                        <span>
                            Showing
                            <span class="font-black text-slate-900 font-mono" x-text="pagination.from || 0"></span>
                            –
                            <span class="font-black text-slate-900 font-mono" x-text="pagination.to || 0"></span>
                            of
                            <span class="font-black text-[#8a7522] font-mono" x-text="pagination.total || 0"></span>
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
                                        @click="setPerPage(opt.value)"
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
                        <button type="button" @click="if(pagination.current_page > 1) fetchExpenses(pagination.current_page - 1)"
                                :disabled="pagination.current_page <= 1"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                            <span>Prev</span>
                        </button>

                        <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                        <template x-for="(p, pIdx) in getPageNumbers()" :key="'dsepg-' + pIdx + '-' + p">
                            <span>
                                <span x-show="p === '...'" class="px-2 py-1 text-xs text-slate-400 font-bold select-none" x-text="p"></span>
                                <button type="button" x-show="p !== '...'"
                                        @click="fetchExpenses(p)"
                                        x-text="p"
                                        class="min-w-[28px] h-7 px-2 rounded-lg text-xs font-mono transition cursor-pointer"
                                        :class="pagination.current_page === p ? 'bg-gradient-to-r from-[#a38c29] to-[#8a7522] text-white font-black shadow-sm shadow-[#a38c29]/30' : 'text-slate-600 font-bold hover:bg-amber-50/80 hover:text-[#8a7522]'"></button>
                            </span>
                        </template>

                        <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                        <button type="button" @click="if(pagination.current_page < pagination.last_page) fetchExpenses(pagination.current_page + 1)"
                                :disabled="pagination.current_page >= pagination.last_page"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                            <span>Next</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- New Expense Modal -->
        <div x-show="showExpenseModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" aria-labelledby="modal-title" role="dialog" aria-modal="true" x-cloak x-transition.opacity>
            <div class="relative w-full max-w-5xl bg-white rounded-2xl shadow-2xl overflow-hidden max-h-[92vh] flex flex-col my-auto border-0 ring-0 outline-none"
                 @click.away="showExpenseModal = false">
            
            <form id="newExpenseForm" action="{{ route('petty-cash.store-expense') }}" method="POST" enctype="multipart/form-data" novalidate @submit.prevent="submitExpenseForm('save_post')" class="flex flex-col h-full overflow-hidden">
                @csrf
                <input type="hidden" name="submit_action" x-model="submitAction">
                
                <!-- Theme Modal Header -->
                <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-slate-900 to-slate-800 px-6 py-5 flex-shrink-0 border-b border-[#a38c29]/20">
                    <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="relative z-10 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-[#a38c29]/20 border border-[#a38c29]/30 text-[#e6ca65] flex items-center justify-center text-lg shrink-0 shadow-2xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                            </div>
                            <div>
                                <p class="text-[#a38c29] text-[10px] font-black uppercase tracking-widest mb-0.5">Petty Cash Expense Entry</p>
                                <h3 class="text-base font-extrabold text-white">Add New Expense</h3>
                            </div>
                        </div>
                        <button type="button" @click="showExpenseModal = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0 cursor-pointer text-xs font-bold">✕</button>
                    </div>
                </div>

                <div class="flex flex-col md:flex-row flex-1 overflow-y-auto" @scroll.passive="closeModalDropdowns()">
                    <!-- Left Form Column -->
                    <div class="flex-1 p-6 space-y-5">
                        
                        <!-- 1. Expense Classification -->
                        <div class="space-y-3">
                            <div class="flex items-center gap-2 pb-1 border-b border-slate-100">
                                <span class="w-2 h-2 rounded-full bg-[#a38c29]"></span>
                                <h4 class="text-[11px] font-black uppercase tracking-wider text-slate-700">1. Expense Classification</h4>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Voucher No.</label>
                                    <input type="text" name="voucher_number" value="EXP-{{ rand(1000, 9999) }}" readonly class="w-full bg-slate-100 border border-slate-200 rounded-xl px-3.5 h-10 text-xs font-bold font-mono text-slate-700 outline-none cursor-not-allowed shadow-2xs">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Expense Date <span class="text-rose-500">*</span></label>
                                    <input type="date" name="transaction_date" x-model="newExpense.transaction_date" @input="expenseErrors.transaction_date = ''"
                                           :class="expenseErrors.transaction_date ? 'border-rose-400 bg-rose-50/20 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'"
                                           class="w-full bg-white border rounded-xl px-3.5 h-10 text-xs font-semibold text-slate-800 outline-none transition shadow-2xs">
                                    <p x-show="expenseErrors.transaction_date" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="expenseErrors.transaction_date"></span>
                                    </p>
                                    @error('transaction_date') <span class="text-rose-500 text-[10px] mt-1 block font-bold">{{ $message }}</span> @enderror
                                </div>
                                <div class="relative" @click.outside="addProjectOpen = false">
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Project <span class="text-rose-500">*</span></label>
                                    <input type="hidden" name="project_id" :value="newExpense.project_id">
                                    <button type="button"
                                            x-ref="addProjectTrigger"
                                            @click="addCategoryOpen = false; addPaymentModeOpen = false; addProjectOpen = !addProjectOpen; if (addProjectOpen) $nextTick(() => { addProjectPopStyle = calcModalDropdownPos($refs.addProjectTrigger, 220); });"
                                            class="erp-dropdown-trigger"
                                            :class="addProjectOpen ? 'active' : ''"
                                            :style="'height: 2.5rem; padding: 0 0.875rem; font-size: 0.75rem; ' + (expenseErrors.project_id ? 'background-color: #fff1f2; border-color: #fb7185 !important;' : 'background-color: #ffffff;')">
                                        <span class="truncate font-semibold"
                                              :class="newExpense.project_id ? 'text-slate-800' : 'text-slate-400'"
                                              x-text="getModalProjectName(newExpense.project_id)">-- Select Project --</span>
                                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="addProjectOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div x-show="addProjectOpen" x-cloak
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0 translate-y-1"
                                         x-transition:enter-end="opacity-100 translate-y-0"
                                         x-transition:leave="transition ease-in duration-100"
                                         x-transition:leave-start="opacity-100 translate-y-0"
                                         x-transition:leave-end="opacity-0 translate-y-1"
                                         :style="addProjectPopStyle"
                                         class="erp-dropdown-popover"
                                         style="display: none;">
                                        <div class="overflow-y-auto divide-y divide-slate-100">
                                            <template x-for="p in projectsList" :key="p.id">
                                                <div @click="newExpense.project_id = String(p.id); expenseErrors.project_id = ''; addProjectOpen = false;"
                                                     class="erp-dropdown-option"
                                                     :class="String(newExpense.project_id) === String(p.id) ? 'selected' : ''">
                                                    <span class="truncate" x-text="p.name"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                    <p x-show="expenseErrors.project_id" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="expenseErrors.project_id"></span>
                                    </p>
                                    @error('project_id') <span class="text-rose-500 text-[10px] mt-1 block font-bold">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>

                        <!-- 2. Payment & Outflow Amount -->
                        <div class="space-y-3">
                            <div class="flex items-center gap-2 pb-1 border-b border-slate-100">
                                <span class="w-2 h-2 rounded-full bg-[#a38c29]"></span>
                                <h4 class="text-[11px] font-black uppercase tracking-wider text-slate-700">2. Payment & Outflow Details</h4>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div class="relative" @click.outside="addCategoryOpen = false">
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Category <span class="text-rose-500">*</span></label>
                                    <input type="hidden" name="category" :value="newExpense.category">
                                    <button type="button"
                                            x-ref="addCategoryTrigger"
                                            @click="addProjectOpen = false; addPaymentModeOpen = false; addCategoryOpen = !addCategoryOpen; if (addCategoryOpen) $nextTick(() => { addCategoryPopStyle = calcModalDropdownPos($refs.addCategoryTrigger, 220); });"
                                            class="erp-dropdown-trigger"
                                            :class="addCategoryOpen ? 'active' : ''"
                                            :style="'height: 2.5rem; padding: 0 0.875rem; font-size: 0.75rem; ' + (expenseErrors.category ? 'background-color: #fff1f2; border-color: #fb7185 !important;' : 'background-color: #ffffff;')">
                                        <span class="truncate font-semibold"
                                              :class="newExpense.category ? 'text-slate-800' : 'text-slate-400'"
                                              x-text="newExpense.category || '-- Select Category --'">-- Select Category --</span>
                                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="addCategoryOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div x-show="addCategoryOpen" x-cloak
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0 translate-y-1"
                                         x-transition:enter-end="opacity-100 translate-y-0"
                                         x-transition:leave="transition ease-in duration-100"
                                         x-transition:leave-start="opacity-100 translate-y-0"
                                         x-transition:leave-end="opacity-0 translate-y-1"
                                         :style="addCategoryPopStyle"
                                         class="erp-dropdown-popover"
                                         style="display: none;">
                                        <div class="overflow-y-auto divide-y divide-slate-100">
                                            @if(isset($masterCategories) && count($masterCategories) > 0)
                                                @foreach($masterCategories as $cat)
                                                    <div @click="newExpense.category = {{ Js::from($cat->category) }}; expenseErrors.category = ''; addCategoryOpen = false;"
                                                         class="erp-dropdown-option"
                                                         :class="newExpense.category === {{ Js::from($cat->category) }} ? 'selected' : ''">
                                                        <span class="truncate">{{ $cat->category }}</span>
                                                    </div>
                                                @endforeach
                                            @else
                                                @foreach(['Refreshments', 'Transport', 'Minor Tools', 'Stationery', 'Labour Welfare', 'Electrical Material', 'Others'] as $fallbackCat)
                                                    <div @click="newExpense.category = {{ Js::from($fallbackCat) }}; expenseErrors.category = ''; addCategoryOpen = false;"
                                                         class="erp-dropdown-option"
                                                         :class="newExpense.category === {{ Js::from($fallbackCat) }} ? 'selected' : ''">
                                                        <span class="truncate">{{ $fallbackCat }}</span>
                                                    </div>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                    <p x-show="expenseErrors.category" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="expenseErrors.category"></span>
                                    </p>
                                    @error('category') <span class="text-rose-500 text-[10px] mt-1 block font-bold">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Amount (₹) <span class="text-rose-500">*</span></label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none font-bold text-slate-400 text-xs">₹</span>
                                        <input type="number" step="0.01" name="amount" x-model="newExpenseAmount" @input="expenseErrors.amount = ''" placeholder="0.00" 
                                               :class="(expenseErrors.amount || isInsufficient) ? 'border-rose-500 focus:border-rose-500 focus:ring-rose-500/20 bg-rose-50/40 text-rose-900' : 'border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'"
                                               class="w-full bg-white border rounded-xl pl-8 pr-3.5 h-10 text-xs font-black font-mono text-slate-900 outline-none transition shadow-2xs">
                                    </div>
                                    <p x-show="expenseErrors.amount" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="expenseErrors.amount"></span>
                                    </p>
                                    @error('amount') <span class="text-rose-500 text-[10px] mt-1 block font-bold">{{ $message }}</span> @enderror
                                </div>
                                <div class="relative" @click.outside="addPaymentModeOpen = false">
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Payment Mode <span class="text-rose-500">*</span></label>
                                    <input type="hidden" name="payment_mode" :value="newExpense.payment_mode">
                                    <button type="button"
                                            x-ref="addPaymentModeTrigger"
                                            @click="addProjectOpen = false; addCategoryOpen = false; addPaymentModeOpen = !addPaymentModeOpen; if (addPaymentModeOpen) $nextTick(() => { addPaymentModePopStyle = calcModalDropdownPos($refs.addPaymentModeTrigger, 200); });"
                                            class="erp-dropdown-trigger"
                                            :class="addPaymentModeOpen ? 'active' : ''"
                                            :style="'height: 2.5rem; padding: 0 0.875rem; font-size: 0.75rem; ' + (expenseErrors.payment_mode ? 'background-color: #fff1f2; border-color: #fb7185 !important;' : 'background-color: #ffffff;')">
                                        <span class="truncate font-semibold"
                                              :class="newExpense.payment_mode ? 'text-slate-800' : 'text-slate-400'"
                                              x-text="newExpense.payment_mode || '-- Select Mode --'">-- Select Mode --</span>
                                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="addPaymentModeOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div x-show="addPaymentModeOpen" x-cloak
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0 translate-y-1"
                                         x-transition:enter-end="opacity-100 translate-y-0"
                                         x-transition:leave="transition ease-in duration-100"
                                         x-transition:leave-start="opacity-100 translate-y-0"
                                         x-transition:leave-end="opacity-0 translate-y-1"
                                         :style="addPaymentModePopStyle"
                                         class="erp-dropdown-popover"
                                         style="display: none;">
                                        <div class="overflow-y-auto divide-y divide-slate-100">
                                            @foreach($paymentModes as $mode)
                                                <div @click="newExpense.payment_mode = {{ Js::from($mode->name) }}; expenseErrors.payment_mode = ''; addPaymentModeOpen = false;"
                                                     class="erp-dropdown-option"
                                                     :class="newExpense.payment_mode === {{ Js::from($mode->name) }} ? 'selected' : ''">
                                                    <span class="truncate">{{ $mode->name }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <p x-show="expenseErrors.payment_mode" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="expenseErrors.payment_mode"></span>
                                    </p>
                                    @error('payment_mode') <span class="text-rose-500 text-[10px] mt-1 block font-bold">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>

                        <!-- 3. Bill / Invoice & Attachment -->
                        <div class="space-y-3">
                            <div class="flex items-center gap-2 pb-1 border-b border-slate-100">
                                <span class="w-2 h-2 rounded-full bg-[#a38c29]"></span>
                                <h4 class="text-[11px] font-black uppercase tracking-wider text-slate-700">3. Bill / Invoice & Description</h4>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Bill / Invoice No. <span class="text-rose-500">*</span></label>
                                    <input type="text" name="bill_no" x-model="newExpense.bill_no" @input="expenseErrors.bill_no = ''" required placeholder="e.g. INV-2026/09" 
                                           :class="expenseErrors.bill_no ? 'border-rose-400 bg-rose-50/20 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'"
                                           class="w-full bg-white border rounded-xl px-3.5 h-10 text-xs font-semibold text-slate-800 outline-none transition shadow-2xs">
                                    <p x-show="expenseErrors.bill_no" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="expenseErrors.bill_no"></span>
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Bill Date</label>
                                    <input type="date" name="bill_date" value="{{ date('Y-m-d') }}" class="w-full bg-white border border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl px-3.5 h-10 text-xs font-semibold text-slate-800 outline-none transition shadow-2xs">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Attach Receipt / Bill</label>
                                    <div class="relative">
                                        <input type="file" name="attachment" id="attachment" class="opacity-0 absolute inset-0 w-full h-full cursor-pointer z-10" onchange="document.getElementById('file-name').textContent = this.files[0] ? this.files[0].name : 'Choose File...'">
                                        <div class="w-full bg-slate-50 hover:bg-white border border-dashed border-slate-300 hover:border-[#a38c29] rounded-xl px-3 h-10 flex items-center justify-between transition shadow-2xs">
                                            <div class="flex items-center gap-1.5 text-slate-600 truncate mr-1">
                                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                                <span id="file-name" class="text-[11px] font-medium truncate">Choose File...</span>
                                            </div>
                                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider shrink-0 bg-slate-100 px-1.5 py-0.5 rounded">PDF/IMG</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Particulars / Narration <span class="text-rose-500">*</span></label>
                                <textarea name="particulars" rows="2" x-model="newExpense.particulars" @input="expenseErrors.particulars = ''" placeholder="Enter expense details (e.g. Tea & Snacks for Site Team)" 
                                          :class="expenseErrors.particulars ? 'border-rose-400 bg-rose-50/20 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'"
                                          class="w-full bg-white border rounded-xl p-3 text-xs font-medium text-slate-800 outline-none transition shadow-2xs resize-none"></textarea>
                                <p x-show="expenseErrors.particulars" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span x-text="expenseErrors.particulars"></span>
                                </p>
                                @error('particulars') <span class="text-rose-500 text-[10px] mt-1 block font-bold">{{ $message }}</span> @enderror
                            </div>

                            <!-- Is Historical Checkbox -->
                            <div>
                                <label class="flex items-start gap-2.5 cursor-pointer p-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100/50 transition">
                                    <div class="pt-0.5">
                                        <input type="checkbox" name="is_historical" x-model="newExpense.is_historical" value="1" class="w-4 h-4 text-[#a38c29] bg-white border-slate-300 rounded focus:ring-[#a38c29] focus:ring-2 cursor-pointer">
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">Is Historical <span class="text-slate-400 normal-case font-medium tracking-normal ml-1">(Bypass Petty Cash Balance)</span></span>
                                        <span class="text-[10px] text-slate-500 font-medium">Expense voucher is recorded for historical tracking, but the Petty Cash In-Hand Balance will not be deducted.</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Right Sidebar Column -->
                    <div class="w-full md:w-[320px] bg-slate-50/70 border-t md:border-t-0 md:border-l border-slate-200 p-5 flex flex-col justify-between gap-4">
                        <!-- Live Balance & Payout Breakdown Card -->
                        <div class="bg-white rounded-2xl border border-slate-200/90 border-l-[6px] p-4 shadow-2xs relative overflow-hidden transition-all"
                             :class="isInsufficient ? 'border-l-rose-500 ring-2 ring-rose-500/20 bg-rose-50/20' : 'border-l-[#a38c29]'">
                            <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100">
                                <span class="text-[10px] font-black text-slate-700 uppercase tracking-wider">Petty Cash Live Status</span>
                                <span class="px-2 py-0.5 rounded text-[8px] font-black uppercase tracking-wider"
                                      :class="isInsufficient ? 'bg-rose-600 text-white' : 'bg-[#a38c29] text-white'">
                                    <span x-text="newExpense.is_historical ? 'HISTORICAL' : (isInsufficient ? 'EXCEEDED' : 'LIVE')"></span>
                                </span>
                            </div>
                            
                            <div class="space-y-2.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500 font-medium">In-Hand Cash:</span>
                                    <span class="font-bold font-mono text-slate-900 inline-block cursor-help" :data-amt-words="Number(availableBalance || 0)" x-text="formatCurrency(availableBalance)">₹ {{ number_format($availableBalance, 2) }}</span>
                                </div>

                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500 font-medium">Expense Payout:</span>
                                    <span class="font-bold font-mono text-amber-700 inline-block cursor-help" :data-amt-words="Number(parsedAmount || 0)" x-text="formatCurrency(parsedAmount)">₹ 0.00</span>
                                </div>

                                <div class="pt-2 border-t border-slate-200 flex items-center justify-between">
                                    <span class="font-bold text-slate-700">Projected Balance:</span>
                                    <span class="font-mono font-black text-sm inline-block cursor-help"
                                          :class="isInsufficient ? 'text-rose-600' : 'text-emerald-600'"
                                          :data-amt-words="Number(balanceAfterPayout || 0)"
                                          x-text="formatCurrency(balanceAfterPayout)">₹ {{ number_format($availableBalance, 2) }}</span>
                                </div>
                            </div>

                            <!-- Historical Mode Info Banner -->
                            <template x-if="newExpense.is_historical">
                                <div class="mt-3 p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-bold space-y-1 shadow-2xs">
                                    <div class="flex items-center gap-1.5 uppercase font-black tracking-wide text-emerald-900">
                                        <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        <span>Historical Mode Active</span>
                                    </div>
                                    <p class="text-[10px] leading-tight text-emerald-700 font-medium">
                                        Petty cash balance deduction is bypassed for this historical expense entry.
                                    </p>
                                </div>
                            </template>

                            <!-- Live Insufficient Warning Alert -->
                            <template x-if="isInsufficient && !newExpense.is_historical">
                                <div class="mt-3 p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-bold space-y-1 shadow-2xs">
                                    <div class="flex items-center gap-1.5 uppercase font-black tracking-wide text-rose-900">
                                        <svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span>Insufficient Balance!</span>
                                    </div>
                                    <p class="text-[10px] leading-tight text-rose-700 font-medium">
                                        Payout exceeds available petty cash by <strong x-text="formatCurrency(parsedAmount - availableBalance)"></strong>.
                                    </p>
                                </div>
                            </template>

                            <!-- Zero Balance Warning Alert -->
                            <template x-if="availableBalance <= 0 && !newExpense.is_historical">
                                <div class="mt-3 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold space-y-1 shadow-2xs">
                                    <div class="flex items-center gap-1.5 uppercase font-black tracking-wide text-amber-900">
                                        <svg class="w-4 h-4 shrink-0 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span>No Cash Available!</span>
                                    </div>
                                    <p class="text-[10px] leading-tight text-amber-700 font-medium">
                                        Petty cash balance is ₹ 0.00. Please deposit funds, perform Bank Cash Withdrawal, or check "Is Historical".
                                    </p>
                                </div>
                            </template>
                        </div>

                        <!-- Category Summary Card -->
                        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs flex-1 flex flex-col justify-between">
                            <div>
                                <h4 class="text-[10px] font-black uppercase tracking-wider text-slate-700 mb-2.5 flex items-center gap-1.5">
                                    <div class="w-1 h-3.5 bg-[#a38c29] rounded-full"></div>
                                    This Month Outflow by Category
                                </h4>
                                <div class="max-h-36 overflow-y-auto">
                                    <table class="w-full text-xs">
                                        <thead>
                                            <tr class="border-b border-slate-100">
                                                <th class="text-left text-[9px] font-bold text-slate-400 uppercase tracking-wider pb-1.5">Category</th>
                                                <th class="text-right text-[9px] font-bold text-slate-400 uppercase tracking-wider pb-1.5">Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-50 font-sans">
                                            @php $catTotal = 0; @endphp
                                            @foreach($categorySummary as $catName => $catAmount)
                                                @php $catTotal += $catAmount; @endphp
                                                <tr>
                                                    <td class="text-[10px] font-medium text-slate-700 py-1">{{ $catName }}</td>
                                                    <td class="text-[10px] font-bold font-mono text-slate-900 text-right py-1"><span class="inline-block cursor-help" data-amt-words="{{ (float) $catAmount }}">₹ {{ number_format($catAmount, 2) }}</span></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="pt-2 border-t border-slate-200 mt-2 flex items-center justify-between">
                                <span class="text-[10px] font-black text-slate-900 uppercase">Total Outflow</span>
                                <span class="text-xs font-black font-mono text-[#8a7522] inline-block cursor-help" data-amt-words="{{ (float) $catTotal }}">₹ {{ number_format($catTotal, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="bg-slate-50 px-6 py-4 border-t border-slate-200 flex items-center justify-between flex-shrink-0">
                    <button type="button" @click="showExpenseModal = false" class="px-5 py-2.5 text-xs font-extrabold text-slate-600 hover:text-slate-900 bg-white border border-slate-300 hover:bg-slate-100 rounded-xl transition-colors uppercase tracking-wider shadow-2xs cursor-pointer">
                        Cancel
                    </button>
                    <div class="flex items-center gap-3">
                        <button type="button" @click="submitExpenseForm('save_new')" 
                                :disabled="!newExpense.is_historical && (isInsufficient || availableBalance <= 0)"
                                :class="(!newExpense.is_historical && (isInsufficient || availableBalance <= 0)) ? 'opacity-40 cursor-not-allowed bg-slate-100 text-slate-400 border-slate-300' : 'text-[#8a7522] bg-white border border-[#a38c29]/50 hover:bg-[#a38c29]/10'"
                                class="px-5 py-2.5 text-xs font-extrabold rounded-xl transition-all uppercase tracking-wider shadow-2xs cursor-pointer">
                            Save & New
                        </button>
                        <button type="button" @click="submitExpenseForm('save_post')" 
                                :disabled="!newExpense.is_historical && (isInsufficient || availableBalance <= 0)"
                                :class="(!newExpense.is_historical && (isInsufficient || availableBalance <= 0)) ? 'opacity-40 cursor-not-allowed bg-slate-300 border-slate-300 text-slate-500' : 'bg-gradient-to-r from-[#a38c29] to-[#8a7522] hover:from-[#8a7522] hover:to-[#73611b] text-white shadow-md shadow-[#a38c29]/25 hover:shadow-lg active:scale-95'"
                                class="px-6 py-2.5 text-xs font-black rounded-xl transition-all uppercase tracking-wider cursor-pointer">
                            Save & Post
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- View Details Modal -->
    <div x-show="showViewModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" aria-labelledby="modal-title" role="dialog" aria-modal="true" x-cloak x-transition.opacity>
        <div class="relative w-full max-w-2xl bg-white rounded-2xl text-left overflow-hidden shadow-2xl my-auto border-0 ring-0 outline-none"
             @click.away="showViewModal = false">
            
            <!-- Header -->
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 px-6 py-4 border-b border-[#a38c29]/10 rounded-t-2xl">
                <div class="absolute -top-12 -right-12 w-32 h-32 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between gap-4">
                    <div>
                        <span class="px-2 py-0.5 rounded bg-[#a38c29]/20 text-[#d9bf3b] text-[9px] font-bold uppercase tracking-widest whitespace-nowrap">Expense Voucher</span>
                        <h2 class="text-sm font-extrabold text-white uppercase tracking-wider mt-0.5" x-text="selectedExp.voucher_number || 'EXP-0000'"></h2>
                    </div>
                    <button type="button" @click="showViewModal = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0 text-xs cursor-pointer font-bold">✕</button>
                </div>
            </div>

            <template x-if="selectedExp">
                <div class="bg-white rounded-b-2xl">
                    <div class="p-5 space-y-3 bg-slate-50/50 text-xs font-sans">
                        {{-- Card 1: Top Hero Summary (Project, Amount & Created By in 1 Horizontal Card) --}}
                        <div class="p-4 rounded-xl bg-white border border-slate-200/80 shadow-xs grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                            <div class="sm:col-span-5">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Project / Site</span>
                                <span class="text-sm font-extrabold text-slate-900 block truncate" x-text="selectedExp.project_name || 'Site'"></span>
                                <span class="text-[10px] text-slate-500 font-medium block truncate mt-0.5" 
                                      x-text="'Category: ' + (selectedExp.category || 'General')"></span>
                            </div>
                            <div class="sm:col-span-4 sm:border-l sm:border-slate-100 sm:pl-3">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Expense Amount</span>
                                <span class="text-base font-extrabold text-slate-900 font-mono mt-0.5 inline-block cursor-help" :data-amt-words="Number(selectedExp.amount || 0)" x-text="selectedExp.formatted_amount || ('₹ ' + Number(selectedExp.amount || 0).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2}))"></span>
                            </div>
                            <div class="sm:col-span-3 sm:text-right sm:border-l sm:border-slate-100 sm:pl-3">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Recorded By</span>
                                <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase inline-block border bg-amber-50 text-[#8a7522] border-[#a38c29]/30"
                                      x-text="selectedExp.created_by || 'Admin'"></span>
                            </div>
                        </div>

                        {{-- Card 2: 4-Column Metadata Grid --}}
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <div class="p-3 rounded-xl border border-slate-200/80 bg-white shadow-xs">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Expense Date</span>
                                <span class="text-xs font-bold text-slate-800 mt-0.5 block truncate" x-text="selectedExp.formatted_date || selectedExp.transaction_date || '—'"></span>
                            </div>
                            <div class="p-3 rounded-xl border border-slate-200/80 bg-white shadow-xs">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Payment Mode</span>
                                <span class="text-xs font-bold text-slate-800 mt-0.5 block truncate" x-text="selectedExp.payment_mode || 'Cash'"></span>
                            </div>
                            <div class="p-3 rounded-xl border border-slate-200/80 bg-white shadow-xs">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Bill / Ref No</span>
                                <span class="text-xs font-mono font-bold text-slate-800 mt-0.5 block truncate" x-text="selectedExp.bill_no || '—'"></span>
                            </div>
                            <div class="p-3 rounded-xl border border-slate-200/80 bg-white shadow-xs">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Bill Date</span>
                                <span class="text-xs font-bold text-slate-800 mt-0.5 block truncate" x-text="selectedExp.formatted_bill_date || '—'"></span>
                            </div>
                        </div>

                        {{-- Card 3: Remarks Details --}}
                        <div class="p-3 rounded-xl border border-slate-200/80 bg-white shadow-xs">
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Particulars / Narration</span>
                            <span class="text-xs font-medium text-slate-700 mt-0.5 block italic" x-text="selectedExp.particulars || selectedExp.narration || 'No particulars provided'"></span>
                        </div>

                        {{-- Card 4: Attachment (if available) --}}
                        <template x-if="selectedExp.attachment_url">
                            <div class="p-3 bg-amber-50/70 border border-amber-200/80 rounded-xl flex items-center justify-between shadow-xs">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                    <span class="text-xs font-bold text-slate-700 truncate max-w-xs" x-text="selectedExp.attachment_name || 'Attachment File'"></span>
                                </div>
                                <a :href="selectedExp.attachment_url" target="_blank" class="px-3.5 py-1.5 bg-[#a38c29] text-white rounded-lg text-xs font-bold uppercase tracking-wider hover:bg-[#8f7a22] transition shadow-xs flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>View File</span>
                                </a>
                            </div>
                        </template>
                    </div>

                    {{-- Footer --}}
                    <div class="px-6 py-3.5 border-t border-slate-100 flex items-center justify-end bg-slate-50 rounded-b-2xl">
                        <button type="button" @click="showViewModal = false" class="px-5 py-2 border border-slate-200 hover:bg-slate-100 text-slate-600 text-xs font-bold rounded-xl transition uppercase tracking-wide cursor-pointer shadow-2xs">Close</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Edit Expense Modal -->
    <div x-show="showEditModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" aria-labelledby="modal-title" role="dialog" aria-modal="true" x-cloak x-transition.opacity>
        <div class="relative w-full max-w-5xl bg-white rounded-2xl shadow-2xl overflow-hidden max-h-[92vh] flex flex-col my-auto border-0 ring-0 outline-none"
             @click.away="showEditModal = false">
            
            <form :action="updateUrl" method="POST" enctype="multipart/form-data" novalidate @submit.prevent="submitEditForm($event)" class="flex flex-col h-full overflow-hidden">
                @csrf
                @method('PUT')
                <!-- Header -->
                <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-slate-900 to-slate-800 px-6 py-5 flex-shrink-0 border-b border-[#a38c29]/20">
                    <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="relative z-10 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-[#a38c29]/20 border border-[#a38c29]/30 text-[#e6ca65] flex items-center justify-center text-lg shrink-0 shadow-2xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </div>
                            <div>
                                <p class="text-[#a38c29] text-[10px] font-black uppercase tracking-widest mb-0.5" x-text="'VOUCHER: ' + (selectedExp.voucher_number || '')"></p>
                                <h3 class="text-base font-extrabold text-white">Edit Daily Expense</h3>
                            </div>
                        </div>
                        <button type="button" @click="showEditModal = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0 cursor-pointer text-xs font-bold">✕</button>
                    </div>
                </div>

                <div class="flex flex-col md:flex-row flex-1 overflow-y-auto" @scroll.passive="closeModalDropdowns()">
                    <!-- Left Form Column -->
                    <div class="flex-1 p-6 space-y-5">
                        
                        <!-- 1. Expense Classification -->
                        <div class="space-y-3">
                            <div class="flex items-center gap-2 pb-1 border-b border-slate-100">
                                <span class="w-2 h-2 rounded-full bg-[#a38c29]"></span>
                                <h4 class="text-[11px] font-black uppercase tracking-wider text-slate-700">1. Expense Classification</h4>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Voucher No.</label>
                                    <input type="text" :value="selectedExp.voucher_number" readonly class="w-full bg-slate-100 border border-slate-200 rounded-xl px-3.5 h-10 text-xs font-bold font-mono text-slate-700 outline-none cursor-not-allowed shadow-2xs">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Expense Date <span class="text-rose-500">*</span></label>
                                    <input type="date" name="transaction_date" x-model="selectedExp.transaction_date" @input="editErrors.transaction_date = ''"
                                           :class="editErrors.transaction_date ? 'border-rose-400 bg-rose-50/20 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'"
                                           class="w-full bg-white border rounded-xl px-3.5 h-10 text-xs font-semibold text-slate-800 outline-none transition shadow-2xs">
                                    <p x-show="editErrors.transaction_date" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="editErrors.transaction_date"></span>
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Project / Site</label>
                                    <input type="text" :value="selectedExp.project_name || 'Tabasco Hindustan Infra'" readonly class="w-full bg-slate-100 border border-slate-200 rounded-xl px-3.5 h-10 text-xs font-semibold text-slate-700 outline-none cursor-not-allowed shadow-2xs">
                                </div>
                            </div>
                        </div>

                        <!-- 2. Payment & Outflow Details -->
                        <div class="space-y-3">
                            <div class="flex items-center gap-2 pb-1 border-b border-slate-100">
                                <span class="w-2 h-2 rounded-full bg-[#a38c29]"></span>
                                <h4 class="text-[11px] font-black uppercase tracking-wider text-slate-700">2. Payment & Outflow Details</h4>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div class="relative" @click.outside="editCategoryOpen = false">
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Category <span class="text-rose-500">*</span></label>
                                    <input type="hidden" name="category" :value="selectedExp.category">
                                    <button type="button"
                                            x-ref="editCategoryTrigger"
                                            @click="editPaymentModeOpen = false; editCategoryOpen = !editCategoryOpen; if (editCategoryOpen) $nextTick(() => { editCategoryPopStyle = calcModalDropdownPos($refs.editCategoryTrigger, 220); });"
                                            class="erp-dropdown-trigger"
                                            :class="editCategoryOpen ? 'active' : ''"
                                            :style="'height: 2.5rem; padding: 0 0.875rem; font-size: 0.75rem; ' + (editErrors.category ? 'background-color: #fff1f2; border-color: #fb7185 !important;' : 'background-color: #ffffff;')">
                                        <span class="truncate font-semibold"
                                              :class="selectedExp.category ? 'text-slate-800' : 'text-slate-400'"
                                              x-text="selectedExp.category || '-- Select Category --'">-- Select Category --</span>
                                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="editCategoryOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div x-show="editCategoryOpen" x-cloak
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0 translate-y-1"
                                         x-transition:enter-end="opacity-100 translate-y-0"
                                         x-transition:leave="transition ease-in duration-100"
                                         x-transition:leave-start="opacity-100 translate-y-0"
                                         x-transition:leave-end="opacity-0 translate-y-1"
                                         :style="editCategoryPopStyle"
                                         class="erp-dropdown-popover"
                                         style="display: none;">
                                        <div class="overflow-y-auto divide-y divide-slate-100">
                                            @if(isset($masterCategories) && count($masterCategories) > 0)
                                                @foreach($masterCategories as $cat)
                                                    <div @click="selectedExp.category = {{ Js::from($cat->category) }}; editErrors.category = ''; editCategoryOpen = false;"
                                                         class="erp-dropdown-option"
                                                         :class="selectedExp.category === {{ Js::from($cat->category) }} ? 'selected' : ''">
                                                        <span class="truncate">{{ $cat->category }}</span>
                                                    </div>
                                                @endforeach
                                            @else
                                                @foreach(['Refreshments', 'Transport', 'Minor Tools', 'Stationery', 'Labour Welfare', 'Electrical Material', 'Others'] as $fallbackCat)
                                                    <div @click="selectedExp.category = {{ Js::from($fallbackCat) }}; editErrors.category = ''; editCategoryOpen = false;"
                                                         class="erp-dropdown-option"
                                                         :class="selectedExp.category === {{ Js::from($fallbackCat) }} ? 'selected' : ''">
                                                        <span class="truncate">{{ $fallbackCat }}</span>
                                                    </div>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                    <p x-show="editErrors.category" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="editErrors.category"></span>
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Amount (₹) <span class="text-rose-500">*</span></label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none font-bold text-slate-400 text-xs">₹</span>
                                        <input type="number" step="0.01" name="amount" x-model="selectedExp.amount" @input="editErrors.amount = ''" placeholder="0.00" 
                                               :class="(editErrors.amount || isEditInsufficient) ? 'border-rose-500 focus:border-rose-500 focus:ring-rose-500/20 bg-rose-50/40 text-rose-900' : 'border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'"
                                               class="w-full bg-white border rounded-xl pl-8 pr-3.5 h-10 text-xs font-black font-mono text-slate-900 outline-none transition shadow-2xs">
                                    </div>
                                    <p x-show="editErrors.amount" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="editErrors.amount"></span>
                                    </p>
                                </div>
                                <div class="relative" @click.outside="editPaymentModeOpen = false">
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Payment Mode <span class="text-rose-500">*</span></label>
                                    <input type="hidden" name="payment_mode" :value="selectedExp.payment_mode">
                                    <button type="button"
                                            x-ref="editPaymentModeTrigger"
                                            @click="editCategoryOpen = false; editPaymentModeOpen = !editPaymentModeOpen; if (editPaymentModeOpen) $nextTick(() => { editPaymentModePopStyle = calcModalDropdownPos($refs.editPaymentModeTrigger, 200); });"
                                            class="erp-dropdown-trigger"
                                            :class="editPaymentModeOpen ? 'active' : ''"
                                            :style="'height: 2.5rem; padding: 0 0.875rem; font-size: 0.75rem; ' + (editErrors.payment_mode ? 'background-color: #fff1f2; border-color: #fb7185 !important;' : 'background-color: #ffffff;')">
                                        <span class="truncate font-semibold"
                                              :class="selectedExp.payment_mode ? 'text-slate-800' : 'text-slate-400'"
                                              x-text="selectedExp.payment_mode || '-- Select Mode --'">-- Select Mode --</span>
                                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="editPaymentModeOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div x-show="editPaymentModeOpen" x-cloak
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0 translate-y-1"
                                         x-transition:enter-end="opacity-100 translate-y-0"
                                         x-transition:leave="transition ease-in duration-100"
                                         x-transition:leave-start="opacity-100 translate-y-0"
                                         x-transition:leave-end="opacity-0 translate-y-1"
                                         :style="editPaymentModePopStyle"
                                         class="erp-dropdown-popover"
                                         style="display: none;">
                                        <div class="overflow-y-auto divide-y divide-slate-100">
                                            @foreach($paymentModes as $mode)
                                                <div @click="selectedExp.payment_mode = {{ Js::from($mode->name) }}; editErrors.payment_mode = ''; editPaymentModeOpen = false;"
                                                     class="erp-dropdown-option"
                                                     :class="selectedExp.payment_mode === {{ Js::from($mode->name) }} ? 'selected' : ''">
                                                    <span class="truncate">{{ $mode->name }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <p x-show="editErrors.payment_mode" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="editErrors.payment_mode"></span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Bill / Invoice & Description -->
                        <div class="space-y-3">
                            <div class="flex items-center gap-2 pb-1 border-b border-slate-100">
                                <span class="w-2 h-2 rounded-full bg-[#a38c29]"></span>
                                <h4 class="text-[11px] font-black uppercase tracking-wider text-slate-700">3. Bill / Invoice & Description</h4>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Bill / Invoice No. <span class="text-rose-500">*</span></label>
                                    <input type="text" name="bill_no" x-model="selectedExp.bill_no" @input="editErrors.bill_no = ''" required placeholder="e.g. INV-2026/09" 
                                           :class="editErrors.bill_no ? 'border-rose-400 bg-rose-50/20 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'"
                                           class="w-full bg-white border rounded-xl px-3.5 h-10 text-xs font-semibold text-slate-800 outline-none transition shadow-2xs">
                                    <p x-show="editErrors.bill_no" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span x-text="editErrors.bill_no"></span>
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Bill Date</label>
                                    <input type="date" name="bill_date" x-model="selectedExp.bill_date" class="w-full bg-white border border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl px-3.5 h-10 text-xs font-semibold text-slate-800 outline-none transition shadow-2xs">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Replace Receipt (Optional)</label>
                                    <div class="relative">
                                        <input type="file" name="attachment" id="edit-attachment" class="opacity-0 absolute inset-0 w-full h-full cursor-pointer z-10" onchange="document.getElementById('edit-file-name').textContent = this.files[0] ? this.files[0].name : 'Choose File...'">
                                        <div class="w-full bg-slate-50 hover:bg-white border border-dashed border-slate-300 hover:border-[#a38c29] rounded-xl px-3 h-10 flex items-center justify-between transition shadow-2xs">
                                            <div class="flex items-center gap-1.5 text-slate-600 truncate mr-1">
                                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                                <span id="edit-file-name" class="text-[11px] font-medium truncate" x-text="selectedExp.attachment_name || 'Choose File...'"></span>
                                            </div>
                                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider shrink-0 bg-slate-100 px-1.5 py-0.5 rounded">PDF/IMG</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Particulars / Narration <span class="text-rose-500">*</span></label>
                                <textarea name="particulars" rows="2" x-model="selectedExp.particulars" @input="editErrors.particulars = ''" placeholder="Enter expense details..." 
                                          :class="editErrors.particulars ? 'border-rose-400 bg-rose-50/20 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'"
                                          class="w-full bg-white border rounded-xl p-3 text-xs font-medium text-slate-800 outline-none transition shadow-2xs resize-none"></textarea>
                                <p x-show="editErrors.particulars" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span x-text="editErrors.particulars"></span>
                                </p>
                            </div>

                            <!-- Is Historical Checkbox -->
                            <div>
                                <label class="flex items-start gap-2.5 cursor-pointer p-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100/50 transition">
                                    <div class="pt-0.5">
                                        <input type="checkbox" name="is_historical" x-model="selectedExp.is_historical" value="1" class="w-4 h-4 text-[#a38c29] bg-white border-slate-300 rounded focus:ring-[#a38c29] focus:ring-2 cursor-pointer">
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">Is Historical <span class="text-slate-400 normal-case font-medium tracking-normal ml-1">(Bypass Petty Cash Balance)</span></span>
                                        <span class="text-[10px] text-slate-500 font-medium">Expense voucher is recorded for historical tracking, but the Petty Cash In-Hand Balance will not be deducted.</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Right Sidebar Column -->
                    <div class="w-full md:w-[320px] bg-slate-50/70 border-t md:border-t-0 md:border-l border-slate-200 p-5 flex flex-col justify-between gap-4">
                        <!-- Live Calculation Card -->
                        <div class="bg-white rounded-2xl border border-slate-200/90 border-l-[6px] p-4 shadow-2xs relative overflow-hidden transition-all"
                             :class="isEditInsufficient ? 'border-l-rose-500 ring-2 ring-rose-500/20 bg-rose-50/20' : 'border-l-[#a38c29]'">
                            <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100">
                                <span class="text-[10px] font-black text-slate-700 uppercase tracking-wider">Live Payout Update</span>
                                <span class="px-2 py-0.5 rounded text-[8px] font-black uppercase tracking-wider"
                                      :class="isEditInsufficient ? 'bg-rose-600 text-white' : 'bg-[#a38c29] text-white'">
                                    <span x-text="selectedExp.is_historical ? 'HISTORICAL' : (isEditInsufficient ? 'EXCEEDED' : 'LIVE')"></span>
                                </span>
                            </div>

                            <div class="space-y-2.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500 font-medium">Available Balance:</span>
                                    <span class="font-bold font-mono text-slate-900 inline-block cursor-help" :data-amt-words="Number(availableBalance || 0)" x-text="formatCurrency(availableBalance)"></span>
                                </div>
                                <div class="flex items-center justify-between text-slate-600" x-show="!originalEditIsHistorical">
                                    <span class="font-medium">+ Original Amount:</span>
                                    <span class="font-bold font-mono text-slate-700 inline-block cursor-help" :data-amt-words="Number(originalEditAmount || 0)" x-text="formatCurrency(originalEditAmount)"></span>
                                </div>
                                <div class="flex items-center justify-between text-amber-800 font-medium">
                                    <span>= Effective Capacity:</span>
                                    <span class="font-bold font-mono text-amber-900 inline-block cursor-help" :data-amt-words="Number(effectiveEditBalance || 0)" x-text="formatCurrency(effectiveEditBalance)"></span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500 font-medium">Updated Payout:</span>
                                    <span class="font-bold font-mono text-amber-700 inline-block cursor-help" :data-amt-words="Number(parsedEditAmount || 0)" x-text="formatCurrency(parsedEditAmount)"></span>
                                </div>
                                <div class="pt-2 border-t border-slate-200 flex items-center justify-between font-bold">
                                    <span :class="isEditInsufficient ? 'text-rose-700' : 'text-slate-800'">Projected Balance:</span>
                                    <span class="font-mono font-black text-sm inline-block cursor-help"
                                          :class="isEditInsufficient ? 'text-rose-600' : 'text-emerald-600'"
                                          :data-amt-words="Number(balanceAfterEdit || 0)"
                                          x-text="formatCurrency(balanceAfterEdit)"></span>
                                </div>
                            </div>

                            <!-- Historical Mode Info Banner -->
                            <template x-if="selectedExp.is_historical">
                                <div class="mt-3 p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-bold space-y-1 shadow-2xs">
                                    <div class="flex items-center gap-1.5 uppercase font-black tracking-wide text-emerald-900">
                                        <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        <span>Historical Mode Active</span>
                                    </div>
                                    <p class="text-[10px] leading-tight text-emerald-700 font-medium">
                                        Petty cash balance deduction is bypassed for this historical expense entry.
                                    </p>
                                </div>
                            </template>

                            <!-- Insufficient Balance Warning Banner -->
                            <template x-if="isEditInsufficient && !selectedExp.is_historical">
                                <div class="mt-3 p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-bold space-y-1 shadow-2xs">
                                    <div class="flex items-center gap-1.5 uppercase font-black tracking-wide text-rose-900">
                                        <svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span>Insufficient Balance!</span>
                                    </div>
                                    <p class="text-[10px] leading-tight text-rose-700 font-medium">
                                        Updated amount exceeds effective capacity by <strong x-text="formatCurrency(parsedEditAmount - effectiveEditBalance)"></strong>.
                                    </p>
                                </div>
                            </template>
                        </div>

                        <!-- Current File / Expense Info Card -->
                        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs flex-1 flex flex-col justify-between">
                            <div>
                                <h4 class="text-[10px] font-black uppercase tracking-wider text-slate-700 mb-2.5 flex items-center gap-1.5">
                                    <div class="w-1 h-3.5 bg-[#a38c29] rounded-full"></div>
                                    Current Expense Info
                                </h4>
                                <div class="space-y-2 text-xs">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-slate-400 font-bold uppercase">Recorded By:</span>
                                        <span class="font-bold text-slate-800" x-text="selectedExp.created_by || 'Admin'"></span>
                                    </div>
                                    <template x-if="selectedExp.attachment_url">
                                        <div class="pt-2 border-t border-slate-100 mt-2">
                                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">Attached Receipt</span>
                                            <a :href="selectedExp.attachment_url" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#8a7522] hover:underline">
                                                <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                                <span class="truncate max-w-[180px]" x-text="selectedExp.attachment_name || 'View Receipt'"></span>
                                            </a>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="bg-slate-50 px-6 py-4 border-t border-slate-200 flex items-center justify-between flex-shrink-0">
                    <button type="button" @click="showEditModal = false" class="px-5 py-2.5 text-xs font-extrabold text-slate-600 hover:text-slate-900 bg-white border border-slate-300 hover:bg-slate-100 rounded-xl transition uppercase tracking-wider shadow-2xs cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" 
                            :disabled="!selectedExp.is_historical && (isEditInsufficient || effectiveEditBalance <= 0)"
                            :class="(!selectedExp.is_historical && (isEditInsufficient || effectiveEditBalance <= 0)) ? 'opacity-40 cursor-not-allowed bg-slate-300 border-slate-300 text-slate-500' : 'bg-gradient-to-r from-[#a38c29] to-[#8a7522] hover:from-[#8a7522] hover:to-[#73611b] text-white shadow-md shadow-[#a38c29]/25 hover:shadow-lg active:scale-95'"
                            class="px-6 py-2.5 text-xs font-black rounded-xl transition-all uppercase tracking-wider cursor-pointer">
                        Update Expense
                    </button>
                </div>
            </form>
        </div>
    </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>
<script>
function dailySiteExpenses() {
    return {
        isExporting: false,
        showExpenseModal: {{ session('show_expense_modal') || $errors->any() ? 'true' : 'false' }},
        showViewModal: false,
        showEditModal: false,
        showDeleteModal: false,
        selectedExp: {},
        updateUrl: '',
        deleteUrl: '',
        newExpense: {
            transaction_date: '{{ old('transaction_date', date('Y-m-d')) }}',
            project_id: '{{ old('project_id', $projects->first()->id ?? '') }}',
            category: '{{ old('category', (isset($masterCategories) && count($masterCategories) > 0) ? $masterCategories->first()->category : 'Refreshments') }}',
            payment_mode: '{{ old('payment_mode', (isset($paymentModes) && count($paymentModes) > 0) ? $paymentModes->first()->name : 'Cash') }}',
            bill_no: '{{ old('bill_no', '') }}',
            particulars: `{{ old('particulars', '') }}`,
            is_historical: {{ old('is_historical') ? 'true' : 'false' }},
        },
        submitAction: 'save_post',
        newExpenseAmount: '{{ old('amount', '') }}',
        availableBalance: {{ (float)($availableBalance ?? 0) }},
        thisMonthTotal: {{ (float)($thisMonthTotal ?? 0) }},
        totalAmountRaw: {{ (float)($totalAmount ?? 0) }},
        expenseErrors: {
            transaction_date: '',
            project_id: '',
            category: '',
            amount: '',
            payment_mode: '',
            bill_no: '',
            particulars: '',
        },
        editErrors: {
            transaction_date: '',
            category: '',
            payment_mode: '',
            amount: '',
            bill_no: '',
            particulars: '',
        },

        get parsedAmount() {
            const val = parseFloat(this.newExpenseAmount);
            return isNaN(val) ? 0 : val;
        },

        get balanceAfterPayout() {
            return this.newExpense.is_historical ? this.availableBalance : (this.availableBalance - this.parsedAmount);
        },

        get isInsufficient() {
            if (this.newExpense.is_historical) return false;
            return this.parsedAmount > this.availableBalance && this.parsedAmount > 0;
        },

        formatCurrency(val) {
            const num = parseFloat(val) || 0;
            return '₹ ' + num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        filters: {
            search: '',
            project_id: '{{ $selectedProject }}',
            financial_year: '{{ $financialYear ?? 'All' }}',
            from_date: '{{ $fromDate }}',
            to_date: '{{ $toDate }}',
            category: '{{ $category }}',
            payment_mode: '{{ $paymentMode }}'
        },
        projectFilterOpen: false,
        fyFilterOpen: false,
        categoryFilterOpen: false,
        paymentModeFilterOpen: false,
        addProjectOpen: false,
        addCategoryOpen: false,
        addPaymentModeOpen: false,
        editCategoryOpen: false,
        editPaymentModeOpen: false,
        addProjectPopStyle: '',
        addCategoryPopStyle: '',
        addPaymentModePopStyle: '',
        editCategoryPopStyle: '',
        editPaymentModePopStyle: '',
        calcModalDropdownPos(el, maxH = 220) {
            if (!el) return '';
            const rect = el.getBoundingClientRect();
            const spaceBelow = Math.max(110, window.innerHeight - rect.bottom - 12);
            const height = Math.min(maxH, spaceBelow);
            return `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; right: auto; width: ${rect.width}px; max-height: ${height}px; margin-top: 0; z-index: 100005;`;
        },
        closeModalDropdowns() {
            this.addProjectOpen = false;
            this.addCategoryOpen = false;
            this.addPaymentModeOpen = false;
            this.editCategoryOpen = false;
            this.editPaymentModeOpen = false;
        },
        getModalProjectName(id) {
            if (!id) return '-- Select Project --';
            const p = this.projectsList.find(x => String(x.id) === String(id));
            return p ? p.name : '-- Select Project --';
        },
        projectsList: @json($projects),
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
        masterCategoriesList: @json($masterCategories ?? []),
        paymentModesList: ['All', 'Cash', 'UPI', 'Cheque', 'Bank Transfer'],
        getSelectedProjectName() {
            if (!this.filters.project_id || this.filters.project_id === 'All') return 'All Projects';
            const p = this.projectsList.find(x => String(x.id) === String(this.filters.project_id));
            return p ? p.name : 'All Projects';
        },
        getSelectedFyName() {
            if (!this.filters.financial_year || this.filters.financial_year === 'All') return 'All FY';
            if (this.filters.financial_year === 'Custom') return 'Custom Date';
            const found = this.financialYearsList.find(x => x.value === this.filters.financial_year);
            return found ? found.label : ('FY ' + this.filters.financial_year);
        },
        getSelectedCategoryName() {
            if (!this.filters.category || this.filters.category === 'All') return 'All Categories';
            return this.filters.category;
        },
        getSelectedPaymentModeName() {
            if (!this.filters.payment_mode || this.filters.payment_mode === 'All') return 'All Modes';
            return this.filters.payment_mode;
        },
        selectProject(id) {
            this.filters.project_id = id;
            this.projectFilterOpen = false;
            this.fetchExpenses(1);
        },
        selectFinancialYear(fyVal) {
            this.filters.financial_year = fyVal;
            this.fyFilterOpen = false;
            if (fyVal === 'All') {
                this.filters.from_date = '';
                this.filters.to_date = '';
                this.fetchExpenses(1);
            } else if (fyVal === 'Custom') {
                const fromEl = document.getElementById('expenseFromDateInput');
                if (fromEl) fromEl.focus();
                if (this.filters.from_date || this.filters.to_date) {
                    this.fetchExpenses(1);
                }
            } else {
                const found = this.financialYearsList.find(x => x.value === fyVal);
                if (found) {
                    this.filters.from_date = found.from;
                    this.filters.to_date = found.to;
                }
                this.fetchExpenses(1);
            }
        },
        onCustomDateChange() {
            if (this.filters.from_date || this.filters.to_date) {
                const matchedFy = this.financialYearsList.find(
                    x => x.from === this.filters.from_date && x.to === this.filters.to_date
                );
                this.filters.financial_year = matchedFy ? matchedFy.value : 'Custom';
            } else {
                this.filters.financial_year = 'All';
            }
            this.fetchExpenses(1);
        },
        selectCategory(cat) {
            this.filters.category = cat;
            this.categoryFilterOpen = false;
            this.fetchExpenses(1);
        },
        selectPaymentMode(mode) {
            this.filters.payment_mode = mode;
            this.paymentModeFilterOpen = false;
            this.fetchExpenses(1);
        },
        expensesList: [],
        formattedTotalAmount: '{{ number_format($totalAmount, 2) }}',
        perPage: '10',
        perPageDropdownOpen: false,
        pagination: {
            current_page: {{ $expenses->currentPage() }},
            last_page: {{ $expenses->lastPage() }},
            from: {{ $expenses->firstItem() ?? 0 }},
            to: {{ $expenses->lastItem() ?? 0 }},
            total: {{ $expenses->total() }}
        },
        setPerPage(val) {
            this.perPage = String(val);
            this.perPageDropdownOpen = false;
            this.fetchExpenses(1);
        },
        getPageNumbers() {
            const total = Math.max(1, parseInt(this.pagination.last_page || 1, 10));
            const cur = Math.min(Math.max(1, parseInt(this.pagination.current_page || 1, 10)), total);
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

        init() {
            this.expensesList = {!! json_encode(collect($expenses->items())->map(function($e) use ($category, $selectedProject, $siteName) {
                $catName = $e->category?->category ?? (($category && $category !== 'All' && !is_numeric($category)) ? $category : (explode('-', $e->narration)[0] ?? 'General'));
                $parts = explode('-', $e->narration);
                $particularsText = count($parts) > 1 ? trim(implode('-', array_slice($parts, 1))) : $e->narration;
                return [
                    'id' => $e->id,
                    'voucher_number' => $e->voucher_number,
                    'transaction_date' => \Carbon\Carbon::parse($e->transaction_date)->format('Y-m-d'),
                    'formatted_date' => \Carbon\Carbon::parse($e->transaction_date)->format('d-M-Y'),
                    'project_id' => $e->pettyCashBox?->project_id ?? $selectedProject,
                    'project_name' => $e->pettyCashBox?->project?->name ?? $siteName ?? 'Site',
                    'category_id' => $e->category_id,
                    'category' => trim($catName),
                    'particulars' => trim($particularsText),
                    'narration' => $e->narration,
                    'payment_mode' => $e->payment_mode ?? 'Cash',
                    'bill_no' => $e->reference_no ?? '',
                    'bill_date' => $e->bill_date ? \Carbon\Carbon::parse($e->bill_date)->format('Y-m-d') : '',
                    'formatted_bill_date' => $e->bill_date ? \Carbon\Carbon::parse($e->bill_date)->format('d-M-Y') : '',
                    'amount' => (float)$e->cash_out,
                    'formatted_amount' => '₹ ' . number_format($e->cash_out, 2),
                    'attachment_url' => $e->attachment_path ? asset($e->attachment_path) : '',
                    'attachment_name' => $e->attachment_path ? basename($e->attachment_path) : '',
                    'created_by' => $e->creator?->name ?? 'System Admin',
                    'is_historical' => (bool)($e->is_historical ?? false),
                ];
            })) !!};
        },

        openExpenseModal() {
            this.closeModalDropdowns();
            this.expenseErrors = {
                transaction_date: '',
                project_id: '',
                category: '',
                amount: '',
                payment_mode: '',
                bill_no: '',
                particulars: '',
            };
            this.showExpenseModal = true;
        },

        submitExpenseForm(action) {
            this.submitAction = action;
            this.expenseErrors = {
                transaction_date: '',
                project_id: '',
                category: '',
                amount: '',
                payment_mode: '',
                bill_no: '',
                particulars: '',
            };
            let hasError = false;

            if (!this.newExpense.transaction_date) {
                this.expenseErrors.transaction_date = 'Expense date is required.';
                hasError = true;
            }
            if (!this.newExpense.project_id) {
                this.expenseErrors.project_id = 'Please select a project.';
                hasError = true;
            }
            if (!this.newExpense.category) {
                this.expenseErrors.category = 'Please select a category.';
                hasError = true;
            }
            const amt = parseFloat(this.newExpenseAmount);
            if (!this.newExpenseAmount || isNaN(amt) || amt <= 0) {
                this.expenseErrors.amount = 'Please enter an expense amount.';
                hasError = true;
            } else if (!this.newExpense.is_historical && this.isInsufficient) {
                this.expenseErrors.amount = 'Amount exceeds available petty cash balance.';
                hasError = true;
            }
            if (!this.newExpense.payment_mode) {
                this.expenseErrors.payment_mode = 'Please select a payment mode.';
                hasError = true;
            }
            if (!this.newExpense.bill_no || !this.newExpense.bill_no.trim()) {
                this.expenseErrors.bill_no = 'Bill / Invoice No. is required.';
                hasError = true;
            }
            if (!this.newExpense.particulars || !this.newExpense.particulars.trim()) {
                this.expenseErrors.particulars = 'Please enter particulars / narration.';
                hasError = true;
            }

            if (hasError) {
                return false;
            }

            document.getElementById('newExpenseForm').submit();
        },

        fetchExpenses(page = 1) {
            let params = new URLSearchParams();
            params.append('page', page);
            params.append('per_page', this.perPage || '10');
            if (this.filters.project_id) params.append('project_id', this.filters.project_id);
            if (this.filters.financial_year) params.append('financial_year', this.filters.financial_year);
            if (this.filters.from_date) params.append('from_date', this.filters.from_date);
            if (this.filters.to_date) params.append('to_date', this.filters.to_date);
            if (this.filters.category) params.append('category', this.filters.category);
            if (this.filters.payment_mode) params.append('payment_mode', this.filters.payment_mode);
            if (this.filters.search) params.append('search', this.filters.search);

            fetch('{{ route('petty-cash.daily-site-expenses') }}?' + params.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                this.expensesList = data.expenses;
                this.formattedTotalAmount = data.totalAmount;
                this.totalAmountRaw = data.totalAmountRaw;
                this.availableBalance = data.availableBalance;
                this.thisMonthTotal = data.thisMonthTotal;
                this.pagination = data.pagination;
            })
            .catch(err => {
                console.error('Error fetching expenses:', err);
            });
        },

        resetFilters() {
            this.filters.search = '';
            this.filters.project_id = '{{ $projects->first()->id ?? '' }}';
            this.filters.financial_year = 'All';
            this.filters.from_date = '';
            this.filters.to_date = '';
            this.filters.category = 'All';
            this.filters.payment_mode = 'All';
            this.fetchExpenses(1);
        },

        originalEditAmount: 0,
        originalEditIsHistorical: false,

        get parsedEditAmount() {
            const val = parseFloat(this.selectedExp.amount);
            return isNaN(val) ? 0 : val;
        },

        get effectiveEditBalance() {
            return this.originalEditIsHistorical ? this.availableBalance : (this.availableBalance + this.originalEditAmount);
        },

        get balanceAfterEdit() {
            return this.selectedExp.is_historical ? this.effectiveEditBalance : (this.effectiveEditBalance - this.parsedEditAmount);
        },

        get isEditInsufficient() {
            if (this.selectedExp.is_historical) return false;
            return this.parsedEditAmount > this.effectiveEditBalance && this.parsedEditAmount > 0;
        },

        openViewModal(exp) {
            this.selectedExp = exp;
            this.showViewModal = true;
        },

        openEditModal(exp) {
            if (exp && exp.is_historical) return;
            this.closeModalDropdowns();
            this.selectedExp = Object.assign({ is_historical: false }, exp, { is_historical: Boolean(exp.is_historical) });
            this.originalEditAmount = parseFloat(exp.amount) || 0;
            this.originalEditIsHistorical = Boolean(exp.is_historical);
            this.updateUrl = '{{ url('petty-cash/daily-site-expenses') }}/' + exp.id;
            this.editErrors = {
                transaction_date: '',
                category: '',
                payment_mode: '',
                amount: '',
                bill_no: '',
                particulars: '',
            };
            this.showEditModal = true;
        },

        submitEditForm(event) {
            this.editErrors = {
                transaction_date: '',
                category: '',
                payment_mode: '',
                amount: '',
                bill_no: '',
                particulars: '',
            };
            let hasError = false;

            if (!this.selectedExp.transaction_date) {
                this.editErrors.transaction_date = 'Date is required.';
                hasError = true;
            }
            if (!this.selectedExp.category) {
                this.editErrors.category = 'Please select a category.';
                hasError = true;
            }
            if (!this.selectedExp.payment_mode) {
                this.editErrors.payment_mode = 'Please select a payment mode.';
                hasError = true;
            }
            const amt = parseFloat(this.selectedExp.amount);
            if (!this.selectedExp.amount || isNaN(amt) || amt <= 0) {
                this.editErrors.amount = 'Please enter an amount.';
                hasError = true;
            } else if (!this.selectedExp.is_historical && this.isEditInsufficient) {
                this.editErrors.amount = 'Amount exceeds effective available petty cash.';
                hasError = true;
            }
            if (!this.selectedExp.bill_no || !this.selectedExp.bill_no.trim()) {
                this.editErrors.bill_no = 'Bill / Invoice No. is required.';
                hasError = true;
            }
            if (!this.selectedExp.particulars || !this.selectedExp.particulars.trim()) {
                this.editErrors.particulars = 'Please enter particulars.';
                hasError = true;
            }

            if (hasError) {
                return false;
            }

            event.target.submit();
        },

        openDeleteModal(exp) {
            if (exp && exp.is_historical) return;
            this.selectedExp = exp;
            this.deleteUrl = '{{ url('petty-cash/daily-site-expenses') }}/' + exp.id;
            this.showDeleteModal = true;
        },

        exportPdf() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route('petty-cash.daily-site-expenses.export-pdf') }}';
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
            addField('project_id', this.filters.project_id ?? '');
            addField('financial_year', this.filters.financial_year ?? 'All');
            addField('from_date', this.filters.from_date ?? '');
            addField('to_date', this.filters.to_date ?? '');
            addField('category', this.filters.category ?? 'All');
            addField('payment_mode', this.filters.payment_mode ?? 'All');
            addField('search', this.filters.search ?? '');

            document.body.appendChild(form);
            form.submit();
            setTimeout(() => form.remove(), 500);
        },

        async exportExcel() {
            if (this.isExporting) return;

            if (typeof ExcelJS === 'undefined') {
                alert('Excel library is still loading. Please wait a few seconds and try again.');
                return;
            }

            this.isExporting = true;

            try {
                // 1. Fetch all expenses matching current filters
                let params = new URLSearchParams();
                if (this.filters.project_id) params.append('project_id', this.filters.project_id);
                if (this.filters.financial_year) params.append('financial_year', this.filters.financial_year);
                if (this.filters.from_date) params.append('from_date', this.filters.from_date);
                if (this.filters.to_date) params.append('to_date', this.filters.to_date);
                if (this.filters.category) params.append('category', this.filters.category);
                if (this.filters.payment_mode) params.append('payment_mode', this.filters.payment_mode);
                if (this.filters.search) params.append('search', this.filters.search);
                params.append('export', '1');

                const res = await fetch('{{ route('petty-cash.daily-site-expenses') }}?' + params.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                const data = await res.json();
                const list = (data.expenses && data.expenses.length > 0) ? data.expenses : this.expensesList;

                if (!list || list.length === 0) {
                    alert('No expenses found matching the current filters to export.');
                    this.isExporting = false;
                    return;
                }

                const totalExpenseAmount = parseFloat(data.totalAmountRaw ?? this.totalAmountRaw ?? 0);
                const availableBalanceVal = parseFloat(data.availableBalance ?? this.availableBalance ?? 0);
                const thisMonthTotalVal = parseFloat(data.thisMonthTotal ?? this.thisMonthTotal ?? 0);
                const voucherCountVal = data.totalCount ?? this.pagination.total ?? list.length;

                // 2. Initialize Workbook & Sheet
                const workbook = new ExcelJS.Workbook();
                workbook.creator = 'Hindustan Real Estate & Infrastructure ERP';
                workbook.created = new Date();

                const worksheet = workbook.addWorksheet('Daily Site Expenses', {
                    views: [{ showGridLines: true }]
                });

                // Determine active selected project name for header title
                let activeProjName = '';
                if (this.filters && this.filters.project_id) {
                    const projSelect = document.querySelector('select[x-model="filters.project_id"]') || document.querySelector('select[name="project_id"]');
                    if (projSelect && projSelect.selectedIndex >= 0) {
                        const opt = projSelect.options[projSelect.selectedIndex];
                        if (opt && opt.value && opt.text && opt.text.trim().toLowerCase() !== 'all projects' && opt.text.trim().toLowerCase() !== 'all sites') {
                            activeProjName = opt.text.trim().toUpperCase();
                        }
                    }
                }
                if (!activeProjName) {
                    const projSelect = document.querySelector('select[x-model="filters.project_id"]') || document.querySelector('select[name="project_id"]');
                    if (projSelect && projSelect.options.length > 0) {
                        for (let i = 0; i < projSelect.options.length; i++) {
                            if (projSelect.options[i].value && projSelect.options[i].text.trim().toLowerCase() !== 'all projects' && projSelect.options[i].text.trim().toLowerCase() !== 'all sites') {
                                activeProjName = projSelect.options[i].text.trim().toUpperCase();
                                break;
                            }
                        }
                    }
                }
                if (!activeProjName) {
                    activeProjName = 'SITE PROJECT';
                }

                const reportTitleText = activeProjName + ' - DAILY SITE EXPENSES REGISTER';

                // Column definitions
                worksheet.columns = [
                    { key: 'sl', width: 9 },         // A: SL NO
                    { key: 'date', width: 16 },       // B: DATE
                    { key: 'voucher', width: 22 },    // C: VOUCHER NO
                    { key: 'project', width: 34 },    // D: PROJECT / SITE
                    { key: 'category', width: 24 },   // E: CATEGORY
                    { key: 'particulars', width: 44 },// F: PARTICULARS
                    { key: 'mode', width: 18 },       // G: PAYMENT MODE
                    { key: 'bill_no', width: 20 },    // H: BILL / REF NO
                    { key: 'amount', width: 22 }      // I: AMOUNT (₹)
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
                worksheet.getRow(1).height = 16;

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
                cellA3.value = `Comprehensive Daily Site Outflow & Petty Cash Expenses | Generated On: ${nowStr}`;
                cellA3.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                cellA3.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= 9; c++) {
                    worksheet.getCell(3, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF007398' } };
                    worksheet.getCell(3, c).border = headerBorder;
                }

                // Row 4: Section Banner (Deep Green #006039)
                worksheet.mergeCells('A4:I4');
                const row4 = worksheet.getRow(4);
                row4.height = 25;
                const cellA4 = worksheet.getCell('A4');
                cellA4.value = 'EXPENSE SUMMARY & PETTY CASH KPI';
                cellA4.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                cellA4.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= 9; c++) {
                    worksheet.getCell(4, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF006039' } };
                    worksheet.getCell(4, c).border = headerBorder;
                }

                // Row 5: Spacer
                worksheet.addRow([]);
                worksheet.getRow(5).height = 14;

                // Row 6: KPI Summary Row 1
                worksheet.mergeCells('A6:B6');
                worksheet.mergeCells('C6:D6');
                worksheet.mergeCells('E6:F6');
                worksheet.mergeCells('G6:I6');
                const row6 = worksheet.getRow(6);
                row6.height = 30;

                const cellA6 = worksheet.getCell('A6');
                cellA6.value = 'TOTAL SITE EXPENSES:';
                cellA6.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF334155' } };
                cellA6.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                const cellC6 = worksheet.getCell('C6');
                cellC6.value = totalExpenseAmount;
                cellC6.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                cellC6.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FF0F172A' } };
                cellC6.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                for (let c = 1; c <= 4; c++) {
                    worksheet.getCell(6, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF1F5F9' } };
                    worksheet.getCell(6, c).border = thinBorder;
                }

                const cellE6 = worksheet.getCell('E6');
                cellE6.value = 'PETTY CASH BALANCE:';
                cellE6.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF047857' } };
                cellE6.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                const cellG6 = worksheet.getCell('G6');
                cellG6.value = availableBalanceVal;
                cellG6.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                cellG6.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FF047857' } };
                cellG6.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                for (let c = 5; c <= 9; c++) {
                    worksheet.getCell(6, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFECFDF5' } };
                    worksheet.getCell(6, c).border = thinBorder;
                }

                // Row 7: KPI Summary Row 2
                worksheet.mergeCells('A7:B7');
                worksheet.mergeCells('C7:D7');
                worksheet.mergeCells('E7:F7');
                worksheet.mergeCells('G7:I7');
                const row7 = worksheet.getRow(7);
                row7.height = 30;

                const cellA7 = worksheet.getCell('A7');
                cellA7.value = 'THIS MONTH OUTFLOW:';
                cellA7.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFBE123C' } };
                cellA7.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                const cellC7 = worksheet.getCell('C7');
                cellC7.value = thisMonthTotalVal;
                cellC7.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                cellC7.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFBE123C' } };
                cellC7.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                for (let c = 1; c <= 4; c++) {
                    worksheet.getCell(7, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFFF1F2' } };
                    worksheet.getCell(7, c).border = thinBorder;
                }

                const cellE7 = worksheet.getCell('E7');
                cellE7.value = 'TOTAL VOUCHER ENTRIES:';
                cellE7.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFB45309' } };
                cellE7.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                const cellG7 = worksheet.getCell('G7');
                cellG7.value = `${voucherCountVal} Vouchers`;
                cellG7.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFB45309' } };
                cellG7.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                for (let c = 5; c <= 9; c++) {
                    worksheet.getCell(7, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFEF3C7' } };
                    worksheet.getCell(7, c).border = thinBorder;
                }

                // Row 8: Spacer
                worksheet.addRow([]);
                worksheet.getRow(8).height = 14;

                // Row 9: Table Header Row
                const headerTitles = ['SL NO', 'DATE', 'VOUCHER NO.', 'PROJECT / SITE', 'CATEGORY', 'PARTICULARS / PURPOSE', 'PAYMENT MODE', 'BILL / REF NO.', 'AMOUNT (₹)'];
                const row9 = worksheet.addRow(headerTitles);
                row9.height = 30;
                for (let c = 1; c <= 9; c++) {
                    const hCell = worksheet.getCell(9, c);
                    hCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF34495E' } };
                    hCell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                    hCell.border = headerBorder;
                    hCell.alignment = {
                        horizontal: 'center',
                        vertical: 'middle',
                        wrapText: true
                    };
                }

                // Data Rows
                let dataGrandTotal = 0;
                list.forEach((exp, idx) => {
                    const rowNum = 10 + idx;
                    const isEven = idx % 2 === 0;
                    const rowBg = isEven ? 'FFFFFFFF' : 'FFF0F8FF';
                    const amt = parseFloat(exp.amount) || 0;
                    dataGrandTotal += amt;

                    const row = worksheet.addRow([
                        idx + 1,
                        exp.formatted_date || '',
                        exp.voucher_number || '',
                        exp.project_name || '',
                        exp.category || '',
                        exp.particulars || '',
                        exp.payment_mode || '',
                        exp.bill_no || '—',
                        amt
                    ]);
                    row.height = 25;

                    for (let c = 1; c <= 9; c++) {
                        const cell = worksheet.getCell(rowNum, c);
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: rowBg } };
                        cell.border = thinBorder;
                        cell.font = {
                            name: 'Calibri',
                            size: 10,
                            bold: (c === 1 || c === 3 || c === 5 || c === 9),
                            color: { argb: (c === 3 ? 'FF1E40AF' : 'FF000000') }
                        };
                        cell.alignment = {
                            horizontal: 'center',
                            vertical: 'middle',
                            wrapText: true
                        };
                        if (c === 9) {
                            cell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                        }
                    }
                });

                // Total Summary Row
                const totalRowNum = 10 + list.length;
                worksheet.mergeCells(`A${totalRowNum}:H${totalRowNum}`);
                const totalRow = worksheet.getRow(totalRowNum);
                totalRow.height = 36;

                const labelCell = worksheet.getCell(`A${totalRowNum}`);
                labelCell.value = 'TOTAL SUMMARY';
                labelCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                labelCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                for (let c = 1; c <= 8; c++) {
                    worksheet.getCell(totalRowNum, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                    worksheet.getCell(totalRowNum, c).border = headerBorder;
                }

                const sumCell = worksheet.getCell(`I${totalRowNum}`);
                sumCell.value = totalExpenseAmount > 0 ? totalExpenseAmount : dataGrandTotal;
                sumCell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                sumCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                sumCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                sumCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                sumCell.border = headerBorder;

                // Save & Download XLSX
                const buffer = await workbook.xlsx.writeBuffer();
                const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                const url = window.URL.createObjectURL(blob);
                const anchor = document.createElement('a');
                anchor.href = url;
                anchor.download = 'daily-site-expenses-report.xlsx';
                anchor.click();
                window.URL.revokeObjectURL(url);

            } catch (err) {
                console.error('Error generating Excel report:', err);
                alert('An error occurred while generating the Excel report.');
            } finally {
                this.isExporting = false;
            }
        }
    };
}
</script>
@include('partials.amount-words-tooltip')
@endsection
