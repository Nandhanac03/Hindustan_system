<x-erp-layout title="Chart of Accounts Master">
<script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>
<div class="space-y-6 p-6" x-data="chartOfAccountsMasterData({{ json_encode($allAccounts ?? $accounts ?? []) }})">
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex items-center gap-3">
                <div class="p-2.5 bg-[#a38c29]/10 text-[#a38c29] border border-[#a38c29]/20 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-slate-900">Chart of Accounts Master</h1>
                    <p class="text-xs text-slate-500 font-medium">Manage accounting head categories (Assets, Liabilities, Revenue & Expenses)</p>
                </div>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" @click="exportExcel()" class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Excel</span>
            </button>
            <button type="button" @click="exportPdf()" class="inline-flex items-center gap-2 px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition cursor-pointer">
                <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="none">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    <polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    <rect x="3" y="11.5" width="18" height="7.5" rx="1.5" fill="currentColor"/>
                    <text x="12" y="17" text-anchor="middle" font-size="5.8" font-weight="900" font-family="Arial, Helvetica, sans-serif" fill="#e11d48">PDF</text>
                </svg>
                <span>Export PDF</span>
            </button>
            <button type="button" @click="addAccountType = 'ASSET'; addAccountTypeOpen = false; openAddModal = true" class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Add Account Head</span>
            </button>
        </div>
    </div>

    <!-- Flash Success Message -->
    @if(session('success'))
    <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center gap-3 shadow-xs">
        <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <!-- Executive KPI Metric Cards (Matching Standard Executive Reference Format) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        {{-- Card 1: Total Accounts (Gold) --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#a38c29]/50 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(163,140,41,0.15)] cursor-default h-full">
            <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] border border-[#a38c29]/20 transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Total Accounts</span>
                </div>
                <span class="shrink-0 whitespace-nowrap text-[9px] text-slate-600 font-bold bg-slate-50 px-2 py-0.5 rounded-md border border-slate-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-[#a38c29]/50 group-hover:text-[#a38c29] group-hover:bg-[#a38c29]/5">
                    Accounts
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-slate-900 font-mono tracking-tight block group-hover:text-[#a38c29] transition-colors duration-300">
                    {{ $totalAccounts }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">All Ledger Heads</p>
            </div>
        </div>

        {{-- Card 2: Assets (Blue) --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-blue-600 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-blue-300 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(37,99,235,0.15)] cursor-default h-full">
            <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 border border-blue-100/60 transition-all duration-300 group-hover:bg-blue-600 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5m3 0h1m-4-8h1m-1-4h1m-5 4h1m-1-4h1m8 8v-4m0 4h-4m4-4h-4"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Assets</span>
                </div>
                <span class="shrink-0 whitespace-nowrap text-[9px] text-blue-700 font-bold bg-blue-50 px-2 py-0.5 rounded-md border border-blue-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-blue-300 group-hover:bg-blue-100/60">
                    Asset
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-blue-600 font-mono tracking-tight block group-hover:text-blue-700 transition-colors duration-300">
                    {{ $assetCount }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Current & Fixed Assets</p>
            </div>
        </div>

        {{-- Card 3: Liabilities (Amber) --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-amber-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-amber-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(245,158,11,0.15)] cursor-default h-full">
            <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-amber-50 flex items-center justify-center text-amber-600 border border-amber-100/60 transition-all duration-300 group-hover:bg-amber-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7h6m6 1l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9h-6M6 7H3m15 0h3"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Liabilities</span>
                </div>
                <span class="shrink-0 whitespace-nowrap text-[9px] text-amber-700 font-bold bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-amber-300 group-hover:bg-amber-100/60">
                    Liability
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-amber-600 font-mono tracking-tight block group-hover:text-amber-700 transition-colors duration-300">
                    {{ $liabilityCount }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Current & Long-Term</p>
            </div>
        </div>

        {{-- Card 4: Revenue (Emerald) --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-emerald-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(16,185,129,0.15)] cursor-default h-full">
            <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100/60 transition-all duration-300 group-hover:bg-emerald-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Revenue</span>
                </div>
                <span class="shrink-0 whitespace-nowrap text-[9px] text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-emerald-300 group-hover:bg-emerald-100/60">
                    Revenue
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-emerald-600 font-mono tracking-tight block group-hover:text-emerald-700 transition-colors duration-300">
                    {{ $revenueCount }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Income & Sales Heads</p>
            </div>
        </div>

        {{-- Card 5: Expenses (Rose) --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-rose-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-rose-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(244,63,94,0.15)] cursor-default h-full">
            <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 border border-rose-100/60 transition-all duration-300 group-hover:bg-rose-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 00-2 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Expenses</span>
                </div>
                <span class="shrink-0 whitespace-nowrap text-[9px] text-rose-700 font-bold bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-rose-300 group-hover:bg-rose-100/60">
                    Expense
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-rose-600 font-mono tracking-tight block group-hover:text-rose-700 transition-colors duration-300">
                    {{ $expenseCount }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Direct & Indirect Costs</p>
            </div>
        </div>
    </div>

    {{-- Ultra-Clean Modern Light Search & Filter Panel (Pure Client-Side - Zero Page Reload) --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm transition-all">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 flex-1">
                {{-- Search Input with Icon --}}
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                        <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" x-model="search" placeholder="Search by Code or Account Name..." autocomplete="off"
                           class="w-full erp-search-input pl-10 pr-9">
                    <div x-show="search" class="absolute inset-y-0 right-0 pr-2.5 flex items-center" style="display: none;">
                        <button type="button" @click="search = ''"
                                class="p-1 rounded-md bg-slate-200/70 hover:bg-rose-500 hover:text-white text-slate-600 transition cursor-pointer" title="Clear Search">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Account Type Filter (Custom Gold Popover) --}}
                <div class="relative w-full" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button"
                            @click="open = !open"
                            class="erp-dropdown-trigger"
                            :class="open ? 'active' : ''">
                        <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                            <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5m3 0h1m-4-8h1m-1-4h1m-5 4h1m-1-4h1m8 8v-4m0 4h-4m4-4h-4"/>
                            </svg>
                            <span class="truncate text-xs font-bold"
                                  :class="accountTypeFilter ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                  x-text="accountTypeFilter ? accountTypeFilter : '— All Account Types —'">— All Account Types —</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0 ml-2">
                            <template x-if="accountTypeFilter">
                                <span @click.stop="accountTypeFilter = ''" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear selection">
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
                         class="erp-dropdown-popover" style="display: none;">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                            <div @click="accountTypeFilter = ''; open = false" class="erp-dropdown-option" :class="!accountTypeFilter ? 'selected-all' : ''">
                                <span>— All Account Types —</span>
                            </div>
                            <div @click="accountTypeFilter = 'ASSET'; open = false" class="erp-dropdown-option" :class="accountTypeFilter === 'ASSET' ? 'selected' : ''">
                                <span>Assets (ASSET)</span>
                            </div>
                            <div @click="accountTypeFilter = 'LIABILITY'; open = false" class="erp-dropdown-option" :class="accountTypeFilter === 'LIABILITY' ? 'selected' : ''">
                                <span>Liabilities (LIABILITY)</span>
                            </div>
                            <div @click="accountTypeFilter = 'REVENUE'; open = false" class="erp-dropdown-option" :class="accountTypeFilter === 'REVENUE' ? 'selected' : ''">
                                <span>Revenue (REVENUE)</span>
                            </div>
                            <div @click="accountTypeFilter = 'EXPENSE'; open = false" class="erp-dropdown-option" :class="accountTypeFilter === 'EXPENSE' ? 'selected' : ''">
                                <span>Expenses (EXPENSE)</span>
                            </div>
                            <div @click="accountTypeFilter = 'EQUITY'; open = false" class="erp-dropdown-option" :class="accountTypeFilter === 'EQUITY' ? 'selected' : ''">
                                <span>Equity (EQUITY)</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Status Filter (Custom Gold Popover) --}}
                <div class="relative w-full" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button"
                            @click="open = !open"
                            class="erp-dropdown-trigger"
                            :class="open ? 'active' : ''">
                        <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                            <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h10M7 12h10m-7 5h7"/>
                            </svg>
                            <span class="truncate text-xs font-bold"
                                  :class="statusFilter ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                  x-text="statusFilter === 'active' ? 'Active Accounts' : (statusFilter === 'inactive' ? 'Inactive Accounts' : '— All Statuses —')">— All Statuses —</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0 ml-2">
                            <template x-if="statusFilter">
                                <span @click.stop="statusFilter = ''" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear selection">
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
                         class="erp-dropdown-popover" style="display: none;">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                            <div @click="statusFilter = ''; open = false" class="erp-dropdown-option" :class="!statusFilter ? 'selected-all' : ''">
                                <span>— All Statuses —</span>
                            </div>
                            <div @click="statusFilter = 'active'; open = false" class="erp-dropdown-option" :class="statusFilter === 'active' ? 'selected' : ''">
                                <span>Active Accounts</span>
                            </div>
                            <div @click="statusFilter = 'inactive'; open = false" class="erp-dropdown-option" :class="statusFilter === 'inactive' ? 'selected' : ''">
                                <span>Inactive Accounts</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Reset Filters Button --}}
            <button type="button" @click="resetFilters()"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#a38c29] to-[#8a7522] hover:from-[#8a7522] hover:to-[#73611b] px-6 py-2.5 text-xs font-extrabold text-white shadow-sm shadow-[#a38c29]/30 hover:shadow-md transition-all duration-200 uppercase tracking-wider group active:scale-95 shrink-0 cursor-pointer">
                <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Reset Filters</span>
            </button>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
        <div class="overflow-x-auto rounded-t-2xl">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="erp-table-header bg-[#17365D] text-white border-b border-slate-700 text-[10px] font-black uppercase tracking-wider text-left">
                        <th class="px-4 py-3.5">ACCOUNT CODE</th>
                        <th class="px-4 py-3.5">ACCOUNT NAME</th>
                        <th class="px-4 py-3.5">ACCOUNT TYPE</th>
                        <th class="px-4 py-3.5 text-center">STATUS</th>
                        <th class="px-4 py-3.5 text-right pr-4">ACTIONS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <template x-for="acc in paginatedAccounts" :key="acc.id">
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-4 py-3.5 font-bold font-mono text-[#a38c29]">
                                <span x-text="acc.account_code"></span>
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-slate-900">
                                <span x-text="acc.account_name"></span>
                                <template x-if="acc.is_historical || acc.is_editable === false">
                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200">Historical &bull; Locked</span>
                                </template>
                            </td>
                            <td class="px-4 py-3.5">
                                <template x-if="acc.account_type === 'ASSET'">
                                    <span class="px-2.5 py-1 bg-blue-50 text-blue-700 border border-blue-200 rounded-full font-extrabold text-[10px]">ASSET</span>
                                </template>
                                <template x-if="acc.account_type === 'LIABILITY'">
                                    <span class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-full font-extrabold text-[10px]">LIABILITY</span>
                                </template>
                                <template x-if="acc.account_type === 'REVENUE'">
                                    <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full font-extrabold text-[10px]">REVENUE</span>
                                </template>
                                <template x-if="acc.account_type === 'EXPENSE'">
                                    <span class="px-2.5 py-1 bg-rose-50 text-rose-700 border border-rose-200 rounded-full font-extrabold text-[10px]">EXPENSE</span>
                                </template>
                                <template x-if="acc.account_type === 'EQUITY'">
                                    <span class="px-2.5 py-1 bg-purple-50 text-purple-700 border border-purple-200 rounded-full font-extrabold text-[10px]">EQUITY</span>
                                </template>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <form :action="'/chart-of-accounts/' + acc.id + '/toggle-status'" method="POST" class="inline">
                                    @csrf
                                    <button type="submit"
                                            :disabled="acc.is_historical || acc.is_editable === false"
                                            :title="(acc.is_historical || acc.is_editable === false) ? 'Historical account (Read-only)' : 'Click to toggle status'"
                                            class="px-2.5 py-1 rounded-full text-[10px] font-extrabold transition"
                                            :class="(acc.is_historical || acc.is_editable === false) ? 'opacity-60 cursor-not-allowed bg-emerald-50 text-emerald-700 border border-emerald-200' : (acc.is_active ? 'cursor-pointer bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'cursor-pointer bg-slate-100 text-slate-500 border border-slate-200 hover:bg-slate-200')"
                                            x-text="acc.is_active ? 'Active' : 'Inactive'">
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3.5 text-right pr-4 whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    {{-- View Trigger --}}
                                    <button type="button" @click="initView(acc)" class="p-2 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29]/20 text-[#a38c29] hover:text-[#8a7522] transition inline-flex items-center justify-center shadow-xs cursor-pointer" title="View Details">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>

                                    {{-- Edit Trigger --}}
                                    <button type="button"
                                            :disabled="acc.is_historical || acc.is_editable === false || window.isErpDateLocked(null, 'all')"
                                            @click="!(acc.is_historical || acc.is_editable === false || window.isErpDateLocked(null, 'all')) && initEdit(acc)"
                                            :class="(acc.is_historical || acc.is_editable === false || window.isErpDateLocked(null, 'all')) ? 'opacity-40 cursor-not-allowed bg-slate-100 text-slate-400' : 'bg-[#09876B]/10 hover:bg-[#09876B]/20 text-[#09876B] hover:text-[#076852] cursor-pointer'"
                                            class="p-2 rounded-lg transition inline-flex items-center justify-center shadow-xs"
                                            :title="(acc.is_historical || acc.is_editable === false) ? 'Historical account (Edit disabled)' : (window.isErpDateLocked(null, 'all') ? 'Locked by All Transactions Lock' : 'Edit Account')">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>

                                    {{-- Delete Trigger --}}
                                    <button type="button"
                                            :disabled="acc.is_historical || acc.is_editable === false || window.isErpDateLocked(null, 'all')"
                                            @click="!(acc.is_historical || acc.is_editable === false || window.isErpDateLocked(null, 'all')) && initDelete(acc)"
                                            :class="(acc.is_historical || acc.is_editable === false || window.isErpDateLocked(null, 'all')) ? 'opacity-40 cursor-not-allowed bg-slate-100 text-slate-400' : 'bg-rose-50 hover:bg-rose-100 text-rose-600 hover:text-rose-700 cursor-pointer'"
                                            class="p-2 rounded-lg transition inline-flex items-center justify-center shadow-xs"
                                            :title="(acc.is_historical || acc.is_editable === false) ? 'Historical account (Delete disabled)' : (window.isErpDateLocked(null, 'all') ? 'Locked by All Transactions Lock' : 'Delete Account')">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <template x-if="filteredAccounts.length === 0">
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-400 font-medium italic">
                                No Chart of Accounts found matching the selected filter criteria.
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- ── Table Pagination (Polished ERP DataTable Bar) ── --}}
        <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl" x-show="filteredAccounts.length > 0" style="display: none;">
            {{-- Left: Entries Info --}}
            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                    <span>
                        Showing
                        <span class="font-black text-slate-900 font-mono" x-text="filteredAccounts.length > 0 ? ((currentPage - 1) * getEffectivePerPage() + 1) : 0"></span>
                        –
                        <span class="font-black text-slate-900 font-mono" x-text="Math.min(currentPage * getEffectivePerPage(), filteredAccounts.length)"></span>
                        of
                        <span class="font-black text-[#8a7522] font-mono" x-text="filteredAccounts.length"></span>
                        accounts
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

                    <template x-for="(p, idx) in getPageNumbers()" :key="'coapg-' + idx + '-' + p">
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

    <!-- View Modal -->
    <div x-show="openViewModal" x-cloak x-transition.opacity style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden transform transition-all" @click.outside="openViewModal = false">
            <div class="bg-[#2a2415] p-5 text-white flex items-center justify-between relative overflow-hidden">
                <div>
                    <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40 mb-1">CHART OF ACCOUNTS</span>
                    <h3 class="font-black text-base uppercase tracking-wider text-white">ACCOUNT HEAD DETAILS</h3>
                </div>
                <button type="button" @click="openViewModal = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer">✕</button>
            </div>
            <div class="p-6 space-y-3.5 text-xs">
                <div class="flex justify-between border-b border-slate-100 pb-2">
                    <span class="text-slate-500 font-bold uppercase tracking-wider text-[10px]">ACCOUNT CODE</span>
                    <span class="font-bold font-mono text-[#a38c29] text-sm" x-text="viewAccount.account_code"></span>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2">
                    <span class="text-slate-500 font-bold uppercase tracking-wider text-[10px]">ACCOUNT NAME</span>
                    <span class="font-bold text-slate-900" x-text="viewAccount.account_name"></span>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2">
                    <span class="text-slate-500 font-bold uppercase tracking-wider text-[10px]">ACCOUNT TYPE</span>
                    <span class="font-bold" x-text="viewAccount.account_type"></span>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2">
                    <span class="text-slate-500 font-bold uppercase tracking-wider text-[10px]">ACTIVE STATUS</span>
                    <span class="font-bold" :class="viewAccount.is_active ? 'text-emerald-600' : 'text-slate-500'" x-text="viewAccount.is_active ? 'Active' : 'Inactive'"></span>
                </div>
                <div class="flex justify-end pt-3">
                    <button type="button" @click="openViewModal = false" class="px-5 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-black uppercase tracking-wider rounded-xl transition shadow-md cursor-pointer">CLOSE</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Modal -->
    <div x-show="openAddModal" x-cloak x-transition.opacity style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl" @click.outside="openAddModal = false; addAccountTypeOpen = false">
            <div class="bg-[#2a2415] p-5 text-white flex items-center justify-between relative overflow-hidden rounded-t-2xl">
                <div>
                    <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40 mb-1">CHART OF ACCOUNTS</span>
                    <h3 class="font-black text-base uppercase tracking-wider text-white">ADD ACCOUNT HEAD</h3>
                </div>
                <button type="button" @click="openAddModal = false; addAccountTypeOpen = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer">✕</button>
            </div>
            <form action="{{ route('chart-of-accounts.store') }}" method="POST" class="p-6 space-y-4 text-xs font-sans">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">ACCOUNT CODE <span class="text-rose-500 font-bold">*</span></label>
                    <input type="text" name="account_code" required placeholder="e.g., 1005" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-bold font-mono text-slate-900 focus:bg-white focus:ring-2 focus:ring-[#a38c29] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">ACCOUNT NAME <span class="text-rose-500 font-bold">*</span></label>
                    <input type="text" name="account_name" required placeholder="e.g., Office Reserve Fund" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-900 focus:bg-white focus:ring-2 focus:ring-[#a38c29] focus:outline-none">
                </div>
                <div class="relative" @click.outside="addAccountTypeOpen = false">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">ACCOUNT TYPE <span class="text-rose-500 font-bold">*</span></label>
                    <input type="hidden" name="account_type" :value="addAccountType">
                    <button type="button"
                            @click="addAccountTypeOpen = !addAccountTypeOpen"
                            class="erp-dropdown-trigger"
                            :class="addAccountTypeOpen ? 'active' : ''"
                            style="height: 38px;">
                        <span class="truncate text-xs font-bold text-slate-900" x-text="addAccountType || 'ASSET'"></span>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="addAccountTypeOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="addAccountTypeOpen" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-1"
                         class="erp-dropdown-popover" style="display: none;">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                            <template x-for="tOpt in accountTypeOptions" :key="tOpt">
                                <div @click="addAccountType = tOpt; addAccountTypeOpen = false"
                                     class="erp-dropdown-option"
                                     :class="addAccountType === tOpt ? 'selected' : ''">
                                    <span x-text="tOpt"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="openAddModal = false; addAccountTypeOpen = false" class="px-5 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-black uppercase rounded-xl transition cursor-pointer">CANCEL</button>
                    <button type="submit" class="px-5 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-black uppercase tracking-wider rounded-xl transition shadow-md cursor-pointer">SAVE ACCOUNT</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div x-show="openEditModal" x-cloak x-transition.opacity style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl" @click.outside="openEditModal = false; editAccountTypeOpen = false">
            <div class="bg-[#2a2415] p-5 text-white flex items-center justify-between relative overflow-hidden rounded-t-2xl">
                <div>
                    <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40 mb-1">CHART OF ACCOUNTS</span>
                    <h3 class="font-black text-base uppercase tracking-wider text-white">EDIT ACCOUNT HEAD</h3>
                </div>
                <button type="button" @click="openEditModal = false; editAccountTypeOpen = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer">✕</button>
            </div>
            <form :action="'{{ url('/chart-of-accounts') }}/' + editAccount.id + '/update'" method="POST" class="p-6 space-y-4 text-xs font-sans">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">ACCOUNT CODE <span class="text-rose-500 font-bold">*</span></label>
                    <input type="text" name="account_code" x-model="editAccount.account_code" required class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-bold font-mono text-slate-900 focus:bg-white focus:ring-2 focus:ring-[#a38c29] focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">ACCOUNT NAME <span class="text-rose-500 font-bold">*</span></label>
                    <input type="text" name="account_name" x-model="editAccount.account_name" required class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-900 focus:bg-white focus:ring-2 focus:ring-[#a38c29] focus:outline-none">
                </div>
                <div class="relative" @click.outside="editAccountTypeOpen = false">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">ACCOUNT TYPE <span class="text-rose-500 font-bold">*</span></label>
                    <input type="hidden" name="account_type" :value="editAccount.account_type">
                    <button type="button"
                            @click="editAccountTypeOpen = !editAccountTypeOpen"
                            class="erp-dropdown-trigger"
                            :class="editAccountTypeOpen ? 'active' : ''"
                            style="height: 38px;">
                        <span class="truncate text-xs font-bold text-slate-900" x-text="editAccount.account_type || 'ASSET'"></span>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="editAccountTypeOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="editAccountTypeOpen" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-1"
                         class="erp-dropdown-popover" style="display: none;">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                            <template x-for="tOpt in accountTypeOptions" :key="tOpt">
                                <div @click="editAccount.account_type = tOpt; editAccountTypeOpen = false"
                                     class="erp-dropdown-option"
                                     :class="editAccount.account_type === tOpt ? 'selected' : ''">
                                    <span x-text="tOpt"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="openEditModal = false; editAccountTypeOpen = false" class="px-5 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-black uppercase rounded-xl transition cursor-pointer">CANCEL</button>
                    <button type="submit" class="px-5 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-black uppercase tracking-wider rounded-xl transition shadow-md cursor-pointer">UPDATE ACCOUNT</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Modal -->
    <div x-show="openDeleteModal" x-cloak x-transition.opacity style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-sm w-full shadow-2xl overflow-hidden transform transition-all" @click.outside="openDeleteModal = false">
            <div class="bg-rose-950 p-5 text-white flex items-center justify-between">
                <div>
                    <span class="inline-block px-2.5 py-0.5 bg-rose-900/40 text-rose-200 text-[9px] font-black uppercase tracking-wider rounded border border-rose-800 mb-1">CONFIRMATION</span>
                    <h3 class="font-black text-base uppercase tracking-wider text-white">DELETE ACCOUNT HEAD</h3>
                </div>
                <button type="button" @click="openDeleteModal = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer">✕</button>
            </div>
            <div class="p-6 space-y-4 text-center">
                <p class="text-xs font-semibold text-slate-600">Are you sure you want to delete <span class="font-bold text-slate-900" x-text="deleteAccount.account_name"></span>?</p>
                <form :action="'{{ url('/chart-of-accounts') }}/' + deleteAccount.id + '/delete'" method="POST" class="flex justify-center gap-3 pt-2">
                    @csrf
                    <button type="button" @click="openDeleteModal = false" class="px-5 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-black uppercase rounded-xl transition cursor-pointer">CANCEL</button>
                    <button type="submit" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black uppercase tracking-wider rounded-xl transition shadow-md cursor-pointer">CONFIRM DELETE</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function chartOfAccountsMasterData(initialAccounts) {
    return {
        allAccounts: initialAccounts || [],
        search: '',
        accountTypeFilter: '',
        statusFilter: '',
        currentPage: 1,
        perPage: 10,
        perPageDropdownOpen: false,
        openAddModal: false,
        openEditModal: false,
        openDeleteModal: false,
        openViewModal: false,
        addAccountType: 'ASSET',
        addAccountTypeOpen: false,
        editAccountTypeOpen: false,
        accountTypeOptions: ['ASSET', 'LIABILITY', 'REVENUE', 'EXPENSE', 'EQUITY'],
        viewAccount: { id: null, account_code: '', account_name: '', account_type: 'ASSET', is_active: true },
        editAccount: { id: null, account_code: '', account_name: '', account_type: 'ASSET', is_active: true },
        deleteAccount: { id: null, account_name: '' },

        init() {
            if (window.location.search) {
                window.history.replaceState(null, '', window.location.pathname);
            }
            this.$watch('search', () => { this.currentPage = 1; });
            this.$watch('accountTypeFilter', () => { this.currentPage = 1; });
            this.$watch('statusFilter', () => { this.currentPage = 1; });
        },

        get filteredAccounts() {
            let list = this.allAccounts || [];
            if (this.accountTypeFilter) {
                list = list.filter(a => a.account_type === this.accountTypeFilter);
            }
            if (this.statusFilter) {
                if (this.statusFilter === 'active') {
                    list = list.filter(a => !!a.is_active);
                } else if (this.statusFilter === 'inactive') {
                    list = list.filter(a => !a.is_active);
                }
            }
            if (this.search && this.search.trim() !== '') {
                const q = this.search.trim().toLowerCase();
                list = list.filter(a => {
                    const code = (a.account_code || '').toLowerCase();
                    const name = (a.account_name || '').toLowerCase();
                    const type = (a.account_type || '').toLowerCase();
                    return code.includes(q) || name.includes(q) || type.includes(q);
                });
            }
            return list;
        },

        getEffectivePerPage() {
            if (this.perPage === 'all') {
                return Math.max(this.filteredAccounts.length, 1);
            }
            const n = parseInt(this.perPage, 10);
            return (!isNaN(n) && n > 0) ? n : 10;
        },
        getTotalPages() {
            return Math.max(1, Math.ceil(this.filteredAccounts.length / this.getEffectivePerPage()));
        },
        get paginatedAccounts() {
            const totalPages = this.getTotalPages();
            const safePage = Math.min(Math.max(1, this.currentPage), totalPages);
            const size = this.getEffectivePerPage();
            const start = (safePage - 1) * size;
            return this.filteredAccounts.slice(start, start + size);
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

        initView(acc) {
            this.viewAccount = Object.assign({}, acc);
            this.openViewModal = true;
        },
        initEdit(acc) {
            this.editAccount = Object.assign({}, acc);
            this.editAccountTypeOpen = false;
            this.openEditModal = true;
        },
        initDelete(acc) {
            this.deleteAccount = Object.assign({}, acc);
            this.openDeleteModal = true;
        },
        resetFilters() {
            this.search = '';
            this.accountTypeFilter = '';
            this.statusFilter = '';
            this.currentPage = 1;
        },

        exportPdf() {
            const payload = {
                account_type: this.accountTypeFilter || '',
                status: this.statusFilter || '',
                search: this.search || '',
                rows: (this.filteredAccounts || []).map(acc => ({
                    account_code: acc.account_code || '',
                    account_name: acc.account_name || '',
                    account_type: acc.account_type || 'ASSET',
                    is_active: !!acc.is_active,
                    is_locked: !!(acc.is_historical || acc.is_editable === false),
                })),
            };

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route('chart-of-accounts.export-pdf') }}';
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
            const rows = this.filteredAccounts || [];
            const typeCounts = rows.reduce((acc, item) => {
                const t = (item.account_type || 'OTHER').toUpperCase();
                acc[t] = (acc[t] || 0) + 1;
                return acc;
            }, {});

            const filterParts = [];
            if (this.accountTypeFilter) filterParts.push('Type: ' + this.accountTypeFilter);
            if (this.statusFilter) filterParts.push('Status: ' + this.statusFilter.toUpperCase());
            if (this.search && this.search.trim() !== '') filterParts.push('Search: ' + this.search.trim());
            const filterSummary = filterParts.length > 0 ? filterParts.join(' | ') : 'All Account Heads';

            // Offline fallback to CSV if ExcelJS CDN is unavailable
            if (typeof ExcelJS === 'undefined') {
                const esc = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
                const csvLines = [
                    ['Sl No', 'Account Code', 'Account Name', 'Account Type', 'Status', 'Lock Status', 'Remarks'].map(esc).join(',')
                ];
                rows.forEach((acc, idx) => {
                    const isLocked = !!(acc.is_historical || acc.is_editable === false);
                    csvLines.push([
                        idx + 1,
                        acc.account_code || '',
                        acc.account_name || '',
                        acc.account_type || '',
                        acc.is_active ? 'Active' : 'Inactive',
                        isLocked ? 'Historical (Locked)' : 'Editable',
                        acc.remarks || ''
                    ].map(esc).join(','));
                });
                const blob = new Blob([csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' });
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'Chart_of_Accounts_Master.csv';
                a.click();
                window.URL.revokeObjectURL(url);
                return;
            }

            const workbook = new ExcelJS.Workbook();
            const worksheet = workbook.addWorksheet('Chart of Accounts', {
                views: [{ state: 'frozen', ySplit: 5, showGridLines: true }]
            });

            worksheet.columns = [
                { key: 'sl', width: 9 },
                { key: 'code', width: 16 },
                { key: 'name', width: 42 },
                { key: 'type', width: 16 },
                { key: 'status', width: 14 },
                { key: 'lock', width: 22 },
                { key: 'remarks', width: 38 }
            ];

            // Title Row
            worksheet.mergeCells('A1:G1');
            const titleCell = worksheet.getCell('A1');
            titleCell.value = 'TABASCO HINDUSTAN INFRA DEVELOPERS PVT LTD — CHART OF ACCOUNTS MASTER';
            titleCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
            titleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF17365D' } };
            titleCell.alignment = { horizontal: 'center', vertical: 'middle' };
            worksheet.getRow(1).height = 30;

            // Subtitle / Metadata Row
            worksheet.mergeCells('A2:G2');
            const metaCell = worksheet.getCell('A2');
            metaCell.value = `Filter: ${filterSummary}   |   Total Records: ${rows.length}   |   Generated: ${new Date().toLocaleDateString('en-GB')}`;
            metaCell.font = { name: 'Calibri', size: 10, italic: true, color: { argb: 'FF334155' } };
            metaCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
            metaCell.alignment = { horizontal: 'center', vertical: 'middle' };
            worksheet.getRow(2).height = 22;

            // Category Summary Strip
            worksheet.mergeCells('A3:G3');
            const summaryCell = worksheet.getCell('A3');
            summaryCell.value = `ASSET: ${typeCounts.ASSET || 0}   |   LIABILITY: ${typeCounts.LIABILITY || 0}   |   EQUITY: ${typeCounts.EQUITY || 0}   |   REVENUE: ${typeCounts.REVENUE || 0}   |   EXPENSE: ${typeCounts.EXPENSE || 0}`;
            summaryCell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF7C5E1A' } };
            summaryCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFEFDF5' } };
            summaryCell.alignment = { horizontal: 'center', vertical: 'middle' };
            worksheet.getRow(3).height = 22;

            worksheet.getRow(4).height = 8;

            // Header Row (Row 5)
            const headers = ['Sl No', 'Account Code', 'Account Name', 'Account Type', 'Status', 'Lock Status', 'Remarks'];
            const headerRow = worksheet.getRow(5);
            headerRow.height = 26;
            headers.forEach((text, i) => {
                const c = headerRow.getCell(i + 1);
                c.value = text;
                c.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFFFFFFF' } };
                c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2A2415' } };
                c.alignment = { horizontal: (i === 0 || i === 1 || i === 3 || i === 4) ? 'center' : 'left', vertical: 'middle' };
                c.border = {
                    top: { style: 'thin', color: { argb: 'FF94A3B8' } },
                    left: { style: 'thin', color: { argb: 'FF94A3B8' } },
                    bottom: { style: 'medium', color: { argb: 'FFA38C29' } },
                    right: { style: 'thin', color: { argb: 'FF94A3B8' } }
                };
            });

            const typeColors = {
                ASSET: 'FF1D4ED8',
                LIABILITY: 'FFB45309',
                REVENUE: 'FF047857',
                EXPENSE: 'FFBE123C',
                EQUITY: 'FF7E22CE'
            };

            rows.forEach((acc, idx) => {
                const isLocked = !!(acc.is_historical || acc.is_editable === false);
                const rIdx = idx + 6;
                const row = worksheet.getRow(rIdx);
                row.height = 21;
                const rowBg = idx % 2 === 1 ? 'FFF8FAFC' : 'FFFFFFFF';
                const accType = (acc.account_type || '').toUpperCase();

                const values = [
                    idx + 1,
                    acc.account_code || '',
                    acc.account_name || '',
                    accType,
                    acc.is_active ? 'Active' : 'Inactive',
                    isLocked ? 'Historical (Locked)' : 'Editable',
                    acc.remarks || ''
                ];

                values.forEach((val, cIdx) => {
                    const cell = row.getCell(cIdx + 1);
                    cell.value = val;
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: rowBg } };
                    cell.border = {
                        top: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                        left: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                        bottom: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                        right: { style: 'thin', color: { argb: 'FFE2E8F0' } }
                    };

                    if (cIdx === 0) {
                        cell.alignment = { horizontal: 'center', vertical: 'middle' };
                        cell.font = { name: 'Calibri', size: 10, color: { argb: 'FF475569' } };
                    } else if (cIdx === 1) {
                        cell.alignment = { horizontal: 'center', vertical: 'middle' };
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF8C6D27' } };
                    } else if (cIdx === 3) {
                        cell.alignment = { horizontal: 'center', vertical: 'middle' };
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: typeColors[accType] || 'FF1E293B' } };
                    } else if (cIdx === 4) {
                        cell.alignment = { horizontal: 'center', vertical: 'middle' };
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: acc.is_active ? 'FF047857' : 'FF64748B' } };
                    } else if (cIdx === 5) {
                        cell.alignment = { horizontal: 'left', vertical: 'middle' };
                        cell.font = { name: 'Calibri', size: 10, bold: isLocked, color: { argb: isLocked ? 'FFB45309' : 'FF334155' } };
                    } else {
                        cell.alignment = { horizontal: 'left', vertical: 'middle', wrapText: true };
                        cell.font = { name: 'Calibri', size: 10, color: { argb: 'FF0F172A' } };
                    }
                });
            });

            const buffer = await workbook.xlsx.writeBuffer();
            const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            const url = window.URL.createObjectURL(blob);
            const anchor = document.createElement('a');
            anchor.href = url;
            anchor.download = 'Chart_of_Accounts_Master.xlsx';
            anchor.click();
            window.URL.revokeObjectURL(url);
        }
    };
}
</script>

@include('partials.amount-words-tooltip')

</x-erp-layout>
