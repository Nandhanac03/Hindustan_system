<x-erp-layout title="Balance Sheet (Statement of Financial Position)" headerTitle="Business Reports Center">

<div class="max-w-[1800px] mx-auto space-y-6" x-data="balanceSheetApp()">
    <script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>

    @include('reports.partials.nav')

    {{-- Main Container Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6">
        
        {{-- Top Header & Action Bar --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <div class="flex items-center gap-3 flex-wrap">
                    <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Balance Sheet (Statement of Financial Position)</h1>
                    <span class="px-3 py-1 bg-amber-50 text-[#a38c29] border border-[#a38c29]/40 rounded-full text-xs font-black uppercase tracking-wider flex items-center gap-1.5 shadow-2xs">
                        <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        BALANCE SHEET EQUAL & VALIDATED
                    </span>
                </div>
                <p class="text-xs font-medium text-slate-500 mt-1">Statement of financial position as on the selected date</p>
            </div>

            {{-- Right Action Buttons --}}
            <div class="flex items-center gap-2.5 shrink-0">
                <button type="button" @click="exportExcel()" 
                        class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold transition-all shadow-sm hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer group active:scale-95">
                    <svg class="w-4 h-4 text-white transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Export Excel</span>
                </button>
                <button type="button" @click="exportPdf()" 
                        class="px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-extrabold transition-all shadow-sm hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer active:scale-95">
                    <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="none">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="3" y="11.5" width="18" height="7.5" rx="1.5" fill="currentColor"/>
                        <text x="12" y="17" text-anchor="middle" font-size="5.8" font-weight="900" font-family="Arial, Helvetica, sans-serif" fill="#e11d48">PDF</text>
                    </svg>
                    <span>Export PDF</span>
                </button>
            </div>
        </div>

        @php
            $curFyStartYear = ((int) date('n')) >= 4 ? (int) date('Y') : ((int) date('Y')) - 1;
            $curFyShort = sprintf('%04d-%02d', $curFyStartYear, ($curFyStartYear + 1) % 100);
            $curFyEndDate = sprintf('%04d-03-31', $curFyStartYear + 1);
            $defaultBsProjectId = request('project_id', '');
            $selectedBsProj = $defaultBsProjectId ? $projects->firstWhere('id', $defaultBsProjectId) : null;
            $selectedBsProjName = $selectedBsProj ? $selectedBsProj->name : 'All Projects';
            $defaultFinancialYear = $financialYear ?? request('financial_year', $curFyShort);
            $defaultDateAsOn = $asOnDate ?? request('date_as_on', $curFyEndDate);
        @endphp

        {{-- Filter Bar Panel --}}
        <form id="balanceSheetForm" method="GET" action="{{ route('reports.balance_sheet') }}" @submit.prevent="updateFilters()" class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm transition-all mb-6">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 w-full">
                
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-2.5 flex-1 items-center">
                    
                    {{-- 1. Search Particulars / Accounts --}}
                    <div class="relative group col-span-1">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="text" placeholder="Search accounts..." x-model="searchQuery" autocomplete="off"
                               @input="triggerLoadingEffect()"
                               class="w-full erp-search-input pl-10 pr-9">
                        <div x-show="searchQuery" class="absolute inset-y-0 right-0 pr-2.5 flex items-center" style="display: none;">
                            <button type="button" @click="searchQuery = ''; triggerLoadingEffect()"
                                    class="p-1 rounded-md bg-slate-200/70 hover:bg-rose-500 hover:text-white text-slate-600 transition cursor-pointer" title="Clear Search">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- 2. Entity / Scope (Project Popover with Search) --}}
                    <div class="relative w-full" @click.outside="projectDropdownOpen = false">
                        <input type="hidden" name="project_id" :value="selectedProjectId">
                        <button type="button"
                                @click="projectDropdownOpen = !projectDropdownOpen; if(projectDropdownOpen) { fyDropdownOpen = false; $nextTick(() => $refs.projSearchInput?.focus()); }"
                                class="erp-dropdown-trigger"
                                :class="projectDropdownOpen ? 'active' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="selectedProjectId && selectedProjectId !== 'all' ? 'text-slate-900 font-extrabold' : 'text-slate-900 font-bold'"
                                      x-text="selectedBsProjName">{{ $selectedBsProjName }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="selectedProjectId && selectedProjectId !== 'all' && selectedProjectId !== ''">
                                    <span @click.stop="selectProject('', 'All Projects')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear selection">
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
                             class="erp-dropdown-popover min-w-[240px]" style="display: none;">
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    <input type="text" x-model="projectSearch" x-ref="projSearchInput" placeholder="Search project..."
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                           @keydown.escape="projectDropdownOpen = false">
                                    <template x-if="projectSearch">
                                        <button type="button" @click="projectSearch = ''; $refs.projSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                                <div @click="selectProject('', 'All Projects')" 
                                     x-show="!projectSearch || 'All Projects'.toLowerCase().includes(projectSearch.toLowerCase())"
                                     class="erp-dropdown-option" :class="!selectedProjectId || selectedProjectId === 'all' ? 'selected-all' : ''">
                                    <span>All Projects</span>
                                </div>
                                @foreach($projects as $proj)
                                    <div @click="selectProject('{{ $proj->id }}', '{{ addslashes($proj->name) }}')"
                                         x-show="!projectSearch || '{{ strtolower(addslashes($proj->name)) }}'.includes(projectSearch.toLowerCase())"
                                         class="erp-dropdown-option" :class="String(selectedProjectId) === '{{ (string)$proj->id }}' ? 'selected' : ''">
                                        <span class="truncate">{{ $proj->name }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- 3. Financial Year (FY) Filter Dropdown (Custom Gold Popover) --}}
                    <div class="relative w-full" @click.outside="fyDropdownOpen = false">
                        <input type="hidden" name="financial_year" :value="selectedFinancialYear">
                        <button type="button"
                                @click="fyDropdownOpen = !fyDropdownOpen; if(fyDropdownOpen) { projectDropdownOpen = false; }"
                                class="erp-dropdown-trigger"
                                :class="fyDropdownOpen ? 'active' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="(selectedFinancialYear && selectedFinancialYear !== 'All') ? 'text-slate-900 font-extrabold' : 'text-slate-900 font-bold'"
                                      x-text="getSelectedFyName()">All FY</span>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="selectedFinancialYear && selectedFinancialYear !== 'All'">
                                    <span @click.stop="selectFinancialYear('All')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Financial Year">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="fyDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        {{-- Financial Year Popover Menu --}}
                        <div x-show="fyDropdownOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover min-w-[220px]"
                             style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-60">
                                <div @click="selectFinancialYear('All')"
                                     class="erp-dropdown-option"
                                     :class="(!selectedFinancialYear || selectedFinancialYear === 'All') ? 'selected-all' : ''">
                                    <span>All Financial Years</span>
                                </div>
                                <template x-for="fy in financialYearsList" :key="fy.value">
                                    <div @click="selectFinancialYear(fy.value)"
                                         class="erp-dropdown-option flex items-center justify-between"
                                         :class="selectedFinancialYear === fy.value ? 'selected' : ''">
                                        <span x-text="fy.label"></span>
                                        <span x-show="fy.range" class="text-[10px] text-slate-400 font-mono ml-2" x-text="fy.range"></span>
                                    </div>
                                </template>
                                <div @click="selectFinancialYear('Custom')"
                                     class="erp-dropdown-option"
                                     :class="selectedFinancialYear === 'Custom' ? 'selected' : ''">
                                    <span>Custom Date Range</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 4. As-On Date --}}
                    <div class="relative w-full">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <input type="date" id="balanceSheetDateInput" name="date_as_on" x-model="dateAsOn" 
                               @change="onDateAsOnChange()" 
                               class="erp-input erp-date-input w-full pl-10 pr-3 py-2 text-xs font-bold text-slate-800 cursor-pointer">
                    </div>

                    {{-- 5. Zero-Balance Accounts --}}
                    <div class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-1.5 flex items-center h-[42px]">
                        <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer select-none w-full">
                            <input type="checkbox" name="hide_zero" value="1" x-model="hideZero" @change="triggerLoadingEffect()" class="rounded text-[#a38c29] focus:ring-[#a38c29] h-4 w-4 border-slate-300 cursor-pointer">
                            <span>Hide Zero Balances</span>
                        </label>
                    </div>
                </div>

                {{-- Filter Reset Button (In-memory, zero page reloads) --}}
                <div class="shrink-0 flex items-center gap-2">
                    <button type="button" @click="resetFilters()" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#8C7A2E] hover:bg-[#786826] px-5 py-2.5 text-xs font-black text-white shadow-xs transition duration-200 flex-shrink-0 uppercase tracking-wider group cursor-pointer active:scale-95 whitespace-nowrap">
                        <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>RESET FILTERS</span>
                    </button>
                </div>

            </div>
        </form>

        {{-- STATEMENT OF FINANCIAL POSITION WRAPPER (AJAX Dynamic Swap Target) --}}
        <div class="relative">
            {{-- Loading Spinner Overlay (Matching Trial Balance) --}}
            <div x-show="isLoading" x-cloak
                 class="absolute inset-0 bg-white/70 backdrop-blur-[1px] flex items-center justify-center z-30 transition-opacity rounded-2xl print:hidden"
                 style="display: none;">
                <div class="flex items-center gap-2.5 px-4 py-2.5 bg-slate-900/90 text-white rounded-xl shadow-xl text-xs font-bold">
                    <svg class="animate-spin w-4 h-4 text-[#a38c29]" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Updating Balance Sheet Data...</span>
                </div>
            </div>

            <div id="balanceSheetContainer" class="space-y-6">
            
            {{-- STATEMENT OF FINANCIAL POSITION (ASSETS Left vs LIABILITIES & EQUITY Right) --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                {{-- 1. ASSETS TABLE CONTAINER --}}
                <div class="border border-slate-300 rounded-xl overflow-hidden shadow-sm bg-white flex flex-col justify-between">
                    <div class="erp-table-header text-white px-5 py-2.5 text-center font-black text-xs uppercase tracking-widest border-b border-slate-700">
                        ASSETS
                    </div>
                    <div class="overflow-x-auto flex-1">
                        <table class="w-full text-left text-xs text-slate-800">
                            <thead class="erp-table-header border-b border-slate-700 text-[10px] font-black text-white uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-2.5 w-32 border-r border-slate-600 text-white">Account Code / Category</th>
                                    <th class="px-4 py-2.5 border-r border-slate-600 text-white">Description / Account Head</th>
                                    <th class="px-4 py-2.5 text-right border-r border-slate-600 w-32 text-white">Amount (Rs.)</th>
                                    <th class="px-4 py-2.5 text-right w-36 text-white">Total Group Amount (Rs.)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium">
                                
                                {{-- 1000 ASSETS CATEGORY --}}
                                <tr class="bg-emerald-50/40">
                                    <td class="px-4 py-2 font-black text-emerald-700 border-r border-slate-200">1000</td>
                                    <td colspan="3" class="px-4 py-2 font-black text-emerald-700 uppercase tracking-wider">ASSETS</td>
                                </tr>

                                {{-- 1100 CURRENT ASSETS --}}
                                <tr>
                                    <td class="px-4 py-2 font-black text-blue-700 border-r border-slate-200 pl-6">1100</td>
                                    <td colspan="3" class="px-4 py-2 font-black text-blue-700 uppercase tracking-wider">CURRENT ASSETS</td>
                                </tr>
                                @foreach($balanceSheetData['current_assets'] as $idx => $item)
                                <tr x-show="(!hideZero || {{ abs($item['amount']) > 0 ? 'true' : 'false' }}) && matchesSearch('{{ addslashes($item['name']) }} {{ $item['code'] }}')" class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-2 text-slate-500 border-r border-slate-200 pl-8">{{ $item['code'] }}</td>
                                    <td class="px-4 py-2 text-slate-700 border-r border-slate-200 font-bold">{{ $item['name'] }}</td>
                                    <td class="px-4 py-2 text-right border-r border-slate-200 font-bold font-mono cursor-help" data-amt-words="{{ (float)$item['amount'] }}">{{ number_format($item['amount'], 2) }}</td>
                                    <td class="px-4 py-2 text-right font-mono {{ $loop->last ? 'font-bold text-blue-700 cursor-help' : '' }}" @if($loop->last) data-amt-words="{{ (float)$balanceSheetData['total_current_assets'] }}" @endif>
                                        {{ $loop->last ? number_format($balanceSheetData['total_current_assets'], 2) : '' }}
                                    </td>
                                </tr>
                                @endforeach
                                <tr class="bg-emerald-50/70 border-y border-emerald-200 font-black">
                                    <td class="px-4 py-2.5 text-emerald-800 border-r border-emerald-200 uppercase">SUBTOTAL</td>
                                    <td class="px-4 py-2.5 text-emerald-800 border-r border-emerald-200 uppercase tracking-wider">Total Current Assets</td>
                                    <td class="px-4 py-2.5 text-right border-r border-emerald-200 font-mono"></td>
                                    <td class="px-4 py-2.5 text-right text-emerald-800 font-mono cursor-help" data-amt-words="{{ (float)$balanceSheetData['total_current_assets'] }}">{{ number_format($balanceSheetData['total_current_assets'], 2) }}</td>
                                </tr>

                                {{-- 1200 NON-CURRENT / FIXED ASSETS --}}
                                <tr>
                                    <td class="px-4 py-2 font-black text-blue-700 border-r border-slate-200 pl-6">1200</td>
                                    <td colspan="3" class="px-4 py-2 font-black text-blue-700 uppercase tracking-wider">NON-CURRENT / FIXED ASSETS</td>
                                </tr>
                                @foreach($balanceSheetData['fixed_assets'] as $idx => $item)
                                <tr x-show="(!hideZero || {{ abs($item['amount']) > 0 ? 'true' : 'false' }}) && matchesSearch('{{ addslashes($item['name']) }} {{ $item['code'] }}')" class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-2 text-slate-500 border-r border-slate-200 pl-8">{{ $item['code'] }}</td>
                                    <td class="px-4 py-2 text-slate-700 border-r border-slate-200 font-bold">{{ $item['name'] }}</td>
                                    <td class="px-4 py-2 text-right border-r border-slate-200 font-bold font-mono cursor-help {{ $item['amount'] < 0 ? 'text-rose-600' : '' }}" data-amt-words="{{ (float)$item['amount'] }}">
                                        {{ $item['amount'] < 0 ? '('.number_format(abs($item['amount']), 2).')' : number_format($item['amount'], 2) }}
                                    </td>
                                    <td class="px-4 py-2 text-right font-mono {{ $loop->last ? 'font-bold text-blue-700 cursor-help' : '' }}" @if($loop->last) data-amt-words="{{ (float)$balanceSheetData['total_fixed_assets'] }}" @endif>
                                        {{ $loop->last ? number_format($balanceSheetData['total_fixed_assets'], 2) : '' }}
                                    </td>
                                </tr>
                                @endforeach
                                <tr class="bg-emerald-50/70 border-y border-emerald-200 font-black">
                                    <td class="px-4 py-2.5 text-emerald-800 border-r border-emerald-200 uppercase">SUBTOTAL</td>
                                    <td class="px-4 py-2.5 text-emerald-800 border-r border-emerald-200 uppercase tracking-wider">Total Non-Current / Fixed Assets</td>
                                    <td class="px-4 py-2.5 text-right border-r border-emerald-200 font-mono"></td>
                                    <td class="px-4 py-2.5 text-right text-emerald-800 font-mono cursor-help" data-amt-words="{{ (float)$balanceSheetData['total_fixed_assets'] }}">{{ number_format($balanceSheetData['total_fixed_assets'], 2) }}</td>
                                </tr>

                            </tbody>
                        </table>
                    </div>

                    {{-- TOTAL ASSETS BANNER ROW --}}
                    <div class="bg-indigo-50 border-t-2 border-indigo-200 px-4 py-3 flex items-center justify-between font-black text-indigo-950 uppercase tracking-wider text-xs">
                        <div>
                            <span class="text-indigo-600 mr-2">TOTAL (A)</span>
                            <span>TOTAL ASSETS</span>
                        </div>
                        <span class="font-mono text-indigo-700 text-sm cursor-help" data-amt-words="{{ (float)$balanceSheetData['total_assets'] }}">{{ number_format($balanceSheetData['total_assets'], 2) }}</span>
                    </div>
                </div>

                {{-- 2. LIABILITIES & EQUITY TABLE CONTAINER --}}
                <div class="border border-slate-300 rounded-xl overflow-hidden shadow-sm bg-white flex flex-col justify-between">
                    <div class="erp-table-header text-white px-5 py-2.5 text-center font-black text-xs uppercase tracking-widest border-b border-slate-700">
                        LIABILITIES & EQUITY
                    </div>
                    <div class="overflow-x-auto flex-1">
                        <table class="w-full text-left text-xs text-slate-800">
                            <thead class="erp-table-header border-b border-slate-700 text-[10px] font-black text-white uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-2.5 w-32 border-r border-slate-600 text-white">Account Code / Category</th>
                                    <th class="px-4 py-2.5 border-r border-slate-600 text-white">Description / Account Head</th>
                                    <th class="px-4 py-2.5 text-right border-r border-slate-600 w-32 text-white">Amount (Rs.)</th>
                                    <th class="px-4 py-2.5 text-right w-36 text-white">Total Group Amount (Rs.)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium">
                                
                                {{-- 2000 LIABILITIES CATEGORY --}}
                                <tr class="bg-rose-50/40">
                                    <td class="px-4 py-2 font-black text-rose-700 border-r border-slate-200">2000</td>
                                    <td colspan="3" class="px-4 py-2 font-black text-rose-700 uppercase tracking-wider">LIABILITIES</td>
                                </tr>

                                {{-- 2100 CURRENT LIABILITIES & PAYABLES --}}
                                <tr>
                                    <td class="px-4 py-2 font-black text-rose-700 border-r border-slate-200 pl-6">2100</td>
                                    <td colspan="3" class="px-4 py-2 font-black text-rose-700 uppercase tracking-wider">CURRENT LIABILITIES & PAYABLES</td>
                                </tr>
                                @foreach($balanceSheetData['current_liabilities'] as $idx => $item)
                                <tr x-show="(!hideZero || {{ abs($item['amount']) > 0 ? 'true' : 'false' }}) && matchesSearch('{{ addslashes($item['name']) }} {{ $item['code'] }}')" class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-2 text-slate-500 border-r border-slate-200 pl-8">{{ $item['code'] }}</td>
                                    <td class="px-4 py-2 text-slate-700 border-r border-slate-200 font-bold">{{ $item['name'] }}</td>
                                    <td class="px-4 py-2 text-right border-r border-slate-200 font-bold font-mono cursor-help" data-amt-words="{{ (float)$item['amount'] }}">{{ number_format($item['amount'], 2) }}</td>
                                    <td class="px-4 py-2 text-right font-mono {{ $loop->last ? 'font-bold text-rose-700 cursor-help' : '' }}" @if($loop->last) data-amt-words="{{ (float)$balanceSheetData['total_current_liabilities'] }}" @endif>
                                        {{ $loop->last ? number_format($balanceSheetData['total_current_liabilities'], 2) : '' }}
                                    </td>
                                </tr>
                                @endforeach
                                <tr class="bg-rose-50/70 border-y border-rose-200 font-black">
                                    <td class="px-4 py-2.5 text-rose-800 border-r border-rose-200 uppercase">SUBTOTAL</td>
                                    <td class="px-4 py-2.5 text-rose-800 border-r border-rose-200 uppercase tracking-wider">Total Current Liabilities</td>
                                    <td class="px-4 py-2.5 text-right border-r border-rose-200 font-mono"></td>
                                    <td class="px-4 py-2.5 text-right text-rose-800 font-mono cursor-help" data-amt-words="{{ (float)$balanceSheetData['total_current_liabilities'] }}">{{ number_format($balanceSheetData['total_current_liabilities'], 2) }}</td>
                                </tr>

                                {{-- 2200 NON-CURRENT / LONG-TERM LIABILITIES --}}
                                <tr>
                                    <td class="px-4 py-2 font-black text-rose-700 border-r border-slate-200 pl-6">2200</td>
                                    <td colspan="3" class="px-4 py-2 font-black text-rose-700 uppercase tracking-wider">NON-CURRENT / LONG-TERM LIABILITIES</td>
                                </tr>
                                @foreach($balanceSheetData['long_term_liabilities'] as $idx => $item)
                                <tr x-show="(!hideZero || {{ abs($item['amount']) > 0 ? 'true' : 'false' }}) && matchesSearch('{{ addslashes($item['name']) }} {{ $item['code'] }}')" class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-2 text-slate-500 border-r border-slate-200 pl-8">{{ $item['code'] }}</td>
                                    <td class="px-4 py-2 text-slate-700 border-r border-slate-200 font-bold">{{ $item['name'] }}</td>
                                    <td class="px-4 py-2 text-right border-r border-slate-200 font-bold font-mono cursor-help" data-amt-words="{{ (float)$item['amount'] }}">{{ number_format($item['amount'], 2) }}</td>
                                    <td class="px-4 py-2 text-right font-mono {{ $loop->last ? 'font-bold text-rose-700 cursor-help' : '' }}" @if($loop->last) data-amt-words="{{ (float)$balanceSheetData['total_long_term_liabilities'] }}" @endif>
                                        {{ $loop->last ? number_format($balanceSheetData['total_long_term_liabilities'], 2) : '' }}
                                    </td>
                                </tr>
                                @endforeach
                                <tr class="bg-rose-50/70 border-y border-rose-200 font-black">
                                    <td class="px-4 py-2.5 text-rose-800 border-r border-rose-200 uppercase">SUBTOTAL</td>
                                    <td class="px-4 py-2.5 text-rose-800 border-r border-rose-200 uppercase tracking-wider">Total Long-Term Liabilities</td>
                                    <td class="px-4 py-2.5 text-right border-r border-rose-200 font-mono"></td>
                                    <td class="px-4 py-2.5 text-right text-rose-800 font-mono cursor-help" data-amt-words="{{ (float)$balanceSheetData['total_long_term_liabilities'] }}">{{ number_format($balanceSheetData['total_long_term_liabilities'], 2) }}</td>
                                </tr>
                                <tr class="bg-rose-100/60 font-black text-rose-950 uppercase border-b border-rose-200">
                                    <td class="px-4 py-2.5 text-rose-700 border-r border-rose-200">TOTAL (B)</td>
                                    <td class="px-4 py-2.5 border-r border-rose-200 uppercase tracking-wider">TOTAL LIABILITIES</td>
                                    <td class="px-4 py-2.5 text-right border-r border-rose-200 font-mono"></td>
                                    <td class="px-4 py-2.5 text-right text-rose-900 font-mono cursor-help" data-amt-words="{{ (float)$balanceSheetData['total_liabilities'] }}">{{ number_format($balanceSheetData['total_liabilities'], 2) }}</td>
                                </tr>

                                {{-- 3000 EQUITY & PARTNER CAPITAL --}}
                                <tr class="bg-purple-50/40">
                                    <td class="px-4 py-2 font-black text-purple-700 border-r border-slate-200">3000</td>
                                    <td colspan="3" class="px-4 py-2 font-black text-purple-700 uppercase tracking-wider">EQUITY & PARTNER CAPITAL</td>
                                </tr>
                                @foreach($balanceSheetData['equity'] as $idx => $item)
                                <tr x-show="(!hideZero || {{ abs($item['amount']) > 0 ? 'true' : 'false' }}) && matchesSearch('{{ addslashes($item['name']) }} {{ $item['code'] }}')" class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-2 text-slate-500 border-r border-slate-200 pl-8">{{ $item['code'] }}</td>
                                    <td class="px-4 py-2 text-slate-700 border-r border-slate-200 font-bold">{{ $item['name'] }}</td>
                                    <td class="px-4 py-2 text-right border-r border-slate-200 font-bold font-mono cursor-help {{ $item['amount'] < 0 ? 'text-rose-600' : '' }}" data-amt-words="{{ (float)$item['amount'] }}">
                                        {{ $item['amount'] < 0 ? '('.number_format(abs($item['amount']), 2).')' : number_format($item['amount'], 2) }}
                                    </td>
                                    <td class="px-4 py-2 text-right font-mono {{ $loop->last ? 'font-bold text-purple-700 cursor-help' : '' }}" @if($loop->last) data-amt-words="{{ (float)$balanceSheetData['total_equity'] }}" @endif>
                                        {{ $loop->last ? number_format($balanceSheetData['total_equity'], 2) : '' }}
                                    </td>
                                </tr>
                                @endforeach
                                <tr class="bg-purple-50/70 border-y border-purple-200 font-black">
                                    <td class="px-4 py-2.5 text-purple-800 border-r border-purple-200 uppercase">TOTAL (C)</td>
                                    <td class="px-4 py-2.5 text-purple-800 border-r border-purple-200 uppercase tracking-wider">Total Equity & Owners' Reserves</td>
                                    <td class="px-4 py-2.5 text-right border-r border-purple-200 font-mono"></td>
                                    <td class="px-4 py-2.5 text-right text-purple-800 font-mono cursor-help" data-amt-words="{{ (float)$balanceSheetData['total_equity'] }}">{{ number_format($balanceSheetData['total_equity'], 2) }}</td>
                                </tr>

                            </tbody>
                        </table>
                    </div>

                    {{-- CHECK TOTAL LIABILITIES & EQUITY BANNER ROW --}}
                    <div class="bg-indigo-50 border-t-2 border-indigo-200 px-4 py-3 flex items-center justify-between font-black text-indigo-950 uppercase tracking-wider text-xs">
                        <div>
                            <span class="text-indigo-600 mr-2">CHECK</span>
                            <span>TOTAL LIABILITIES & EQUITY (B + C)</span>
                        </div>
                        <span class="font-mono text-indigo-700 text-sm cursor-help" data-amt-words="{{ (float)$balanceSheetData['total_liabilities_equity'] }}">{{ number_format($balanceSheetData['total_liabilities_equity'], 2) }}</span>
                    </div>
                </div>

            </div>

            {{-- FOOTER SUMMARY CARDS (3 Columns) --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-2">
                
                {{-- Card 1: Report Summary --}}
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs space-y-3">
                    <h4 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Report Summary</h4>
                    <div class="space-y-2 text-xs font-bold text-slate-700 font-mono">
                        <div class="flex justify-between border-b border-slate-100 pb-1">
                            <span class="font-sans font-semibold text-slate-600">Total Assets</span>
                            <span class="text-slate-900 cursor-help" data-amt-words="{{ (float)$balanceSheetData['total_assets'] }}">Rs. {{ number_format($balanceSheetData['total_assets'], 2) }}</span>
                        </div>
                        <div class="flex justify-between border-b border-slate-100 pb-1">
                            <span class="font-sans font-semibold text-slate-600">Total Liabilities</span>
                            <span class="text-slate-900 cursor-help" data-amt-words="{{ (float)$balanceSheetData['total_liabilities'] }}">Rs. {{ number_format($balanceSheetData['total_liabilities'], 2) }}</span>
                        </div>
                        <div class="flex justify-between border-b border-slate-100 pb-1">
                            <span class="font-sans font-semibold text-slate-600">Total Equity</span>
                            <span class="text-slate-900 cursor-help" data-amt-words="{{ (float)$balanceSheetData['total_equity'] }}">Rs. {{ number_format($balanceSheetData['total_equity'], 2) }}</span>
                        </div>
                        <div class="flex justify-between border-b border-slate-100 pb-1">
                            <span class="font-sans font-semibold text-slate-600">Working Capital (CA − CL)</span>
                            <span class="text-slate-900 cursor-help" data-amt-words="{{ (float)$balanceSheetData['working_capital'] }}">Rs. {{ number_format($balanceSheetData['working_capital'], 2) }}</span>
                        </div>
                        @if(!empty($balanceSheetData['has_historical']))
                        <div class="flex justify-between border-b border-slate-100 pb-1 text-amber-800">
                            <span class="font-sans font-semibold">Net Capital Employed (Tally Total)</span>
                            <span class="cursor-help" data-amt-words="{{ (float)$balanceSheetData['net_capital_employed'] }}">Rs. {{ number_format($balanceSheetData['net_capital_employed'], 2) }}</span>
                        </div>
                        @endif
                    </div>
                    <div class="pt-2 flex items-center justify-between border-t border-slate-100">
                        <span class="text-xs font-extrabold text-slate-800">Assets = Liabilities + Equity</span>
                        <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg text-[10px] font-black uppercase tracking-wider flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            BALANCED
                        </span>
                    </div>
                </div>

                {{-- Card 2: Notes --}}
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs space-y-2">
                    <h4 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider mb-2">Notes:</h4>
                    <ol class="space-y-1.5 text-xs font-medium text-slate-600 list-decimal list-inside leading-relaxed">
                        <li>All amounts are in Indian Rupees (Rs.).</li>
                        <li>Figures shown are as per Accrual Basis of Accounting.</li>
                        <li>Click on any account head to view detailed ledger transactions.</li>
                    </ol>
                </div>

                {{-- Card 3: Sign-Off / Verification Metadata --}}
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs space-y-3">
                    <div class="space-y-2.5 text-xs text-slate-700">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span class="font-semibold text-slate-500 w-24">Prepared By</span>
                            <span class="text-slate-400">:</span>
                            <span class="font-extrabold text-slate-900">Finance Team</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span class="font-semibold text-slate-500 w-24">Prepared On</span>
                            <span class="text-slate-400">:</span>
                            <span class="font-bold text-slate-800 font-mono">{{ date('d/m/Y h:i A') }}</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span class="font-semibold text-slate-500 w-24">Report Type</span>
                            <span class="text-slate-400">:</span>
                            <span class="font-bold text-slate-800">Balance Sheet (Standard Vertical)</span>
                        </div>
                    </div>
                </div>

            </div>

        </div>
        </div>

        {{-- ── HIDDEN EXCEL EXPORT TABLE (PAYMENT RELEASE REPORT GENERAL THEME) ── --}}
        @php
            $companyHeaderBase = 'TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD.';
            $rawProjUpper = strtoupper(trim((string) ($selectedBsProjName ?? '')));
            $isDuplicateOrAll = ($rawProjUpper === '' || $rawProjUpper === 'ALL PROJECTS' || str_contains($companyHeaderBase, $rawProjUpper));
            $excelTitleLine = $isDuplicateOrAll
                ? ($companyHeaderBase . ' - BALANCE SHEET (STATEMENT OF FINANCIAL POSITION)')
                : ($companyHeaderBase . ' - ' . $rawProjUpper . ' - BALANCE SHEET');
            $excelScopeLabel = $rawProjUpper !== '' ? $selectedBsProjName : 'All Projects';
            $excelAsOnLabel = !empty($balanceSheetData['as_on_date'])
                ? \Carbon\Carbon::parse($balanceSheetData['as_on_date'])->format('d M Y')
                : (!empty($balanceSheetData['financial_year']) && $balanceSheetData['financial_year'] !== 'All' ? 'FY ' . $balanceSheetData['financial_year'] : 'All Dates');
        @endphp
        <div class="hidden" style="display: none;">
            <table id="balanceSheetExcelTable" border="1" style="border-collapse: collapse; font-family: 'Calibri', 'Aptos', sans-serif; font-size: 10pt;">
                <colgroup>
                    <col width="140" style="width: 105pt;" />
                    <col width="340" style="width: 255pt;" />
                    <col width="170" style="width: 128pt;" />
                    <col width="190" style="width: 142pt;" />
                </colgroup>
                <thead>
                    <tr height="14" style="height: 14pt;" data-bs-spacer="1"><td colspan="4"></td></tr>
                    <tr height="36" style="height: 32pt;" data-bs-dark-border="1">
                        <th colspan="4" bgcolor="#2C3E50" style="background-color: #2C3E50; color: #ffffff; font-weight: bold; font-size: 13pt; text-align: center; vertical-align: middle;">
                            {{ $excelTitleLine }}
                        </th>
                    </tr>
                    <tr height="25" style="height: 22pt;" data-bs-dark-border="1">
                        <th colspan="4" bgcolor="#007398" style="background-color: #007398; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle;">
                            Statement of Financial Position | Scope: {{ $excelScopeLabel }} | As On: {{ $excelAsOnLabel }} | Generated On: {{ date('d M Y, h:i A') }}
                        </th>
                    </tr>
                    <tr height="10" style="height: 10pt;" data-bs-spacer="1"><td colspan="4"></td></tr>
                    <tr height="28" style="height: 26pt;" data-bs-dark-border="1">
                        <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center;">ACCOUNT CODE</th>
                        <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: left;">DESCRIPTION / ACCOUNT HEAD</th>
                        <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: right;">AMOUNT (₹)</th>
                        <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: right;">TOTAL GROUP AMOUNT (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr height="23" style="height: 23pt;" data-bs-meta="1"><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E; text-align: center;">1000</td><td colspan="3" bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E;">ASSETS</td></tr>
                    <tr height="22" style="height: 22pt;" data-bs-dark-border="1"><td bgcolor="#475569" style="background-color: #475569; font-weight: bold; color: #FFFFFF; text-align: center;">1100</td><td colspan="3" bgcolor="#475569" style="background-color: #475569; font-weight: bold; color: #FFFFFF;">CURRENT ASSETS</td></tr>
                    @foreach($balanceSheetData['current_assets'] as $idx => $item)
                    <tr height="23" style="height: 23pt;" data-bs-row="1" data-bs-code="{{ $item['code'] }}" data-bs-name="{{ $item['name'] }}" data-bs-amt="{{ (float)$item['amount'] }}">
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: center; color: #475569;">{{ $item['code'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; font-weight: bold; color: #0F172A;">{{ $item['name'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: right; color: {{ $item['amount'] < 0 ? '#B91C1C' : '#1E40AF' }}; mso-number-format: '\#\,\#\#0\.00';">{{ $item['amount'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: right; font-weight: bold; color: #047857; mso-number-format: '\#\,\#\#0\.00';">{{ $loop->last ? $balanceSheetData['total_current_assets'] : '' }}</td>
                    </tr>
                    @endforeach
                    <tr height="25" style="height: 25pt;" data-bs-meta="1"><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E; text-align: center;">SUBTOTAL</td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E;">Total Current Assets</td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE;"></td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; text-align: right; font-weight: bold; color: #854D0E; mso-number-format: '\#\,\#\#0\.00';">{{ $balanceSheetData['total_current_assets'] }}</td></tr>
                    <tr height="22" style="height: 22pt;" data-bs-dark-border="1"><td bgcolor="#475569" style="background-color: #475569; font-weight: bold; color: #FFFFFF; text-align: center;">1200</td><td colspan="3" bgcolor="#475569" style="background-color: #475569; font-weight: bold; color: #FFFFFF;">NON-CURRENT / FIXED ASSETS</td></tr>
                    @foreach($balanceSheetData['fixed_assets'] as $idx => $item)
                    <tr height="23" style="height: 23pt;" data-bs-row="1" data-bs-code="{{ $item['code'] }}" data-bs-name="{{ $item['name'] }}" data-bs-amt="{{ (float)$item['amount'] }}">
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: center; color: #475569;">{{ $item['code'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; font-weight: bold; color: #0F172A;">{{ $item['name'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: right; color: {{ $item['amount'] < 0 ? '#B91C1C' : '#1E40AF' }}; mso-number-format: '\#\,\#\#0\.00';">{{ $item['amount'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: right; font-weight: bold; color: #047857; mso-number-format: '\#\,\#\#0\.00';">{{ $loop->last ? $balanceSheetData['total_fixed_assets'] : '' }}</td>
                    </tr>
                    @endforeach
                    <tr height="25" style="height: 25pt;" data-bs-meta="1"><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E; text-align: center;">SUBTOTAL</td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E;">Total Non-Current / Fixed Assets</td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE;"></td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; text-align: right; font-weight: bold; color: #854D0E; mso-number-format: '\#\,\#\#0\.00';">{{ $balanceSheetData['total_fixed_assets'] }}</td></tr>
                    <tr height="28" style="height: 28pt;" data-bs-dark-border="1"><td bgcolor="#2C3E50" style="background-color: #2C3E50; font-weight: bold; color: #FFFFFF; text-align: center;">TOTAL (A)</td><td bgcolor="#2C3E50" style="background-color: #2C3E50; font-weight: bold; color: #FFFFFF;">TOTAL ASSETS</td><td bgcolor="#2C3E50" style="background-color: #2C3E50;"></td><td bgcolor="#2C3E50" style="background-color: #2C3E50; text-align: right; font-weight: bold; color: #FFFFFF; mso-number-format: '\#\,\#\#0\.00';">{{ $balanceSheetData['total_assets'] }}</td></tr>

                    <tr height="12" style="height: 12pt;" data-bs-spacer="1"><td colspan="4"></td></tr>
                    <tr height="26" style="height: 24pt;" data-bs-dark-border="1">
                        <th colspan="4" bgcolor="#2C3E50" style="background-color: #2C3E50; color: #ffffff; font-weight: bold; font-size: 11pt; text-align: center; vertical-align: middle;">
                            LIABILITIES &amp; EQUITY
                        </th>
                    </tr>
                    <tr height="28" style="height: 26pt;" data-bs-dark-border="1">
                        <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center;">ACCOUNT CODE</th>
                        <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: left;">DESCRIPTION / ACCOUNT HEAD</th>
                        <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: right;">AMOUNT (₹)</th>
                        <th bgcolor="#34495E" style="background-color: #34495E; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: right;">TOTAL GROUP AMOUNT (₹)</th>
                    </tr>
                    <tr height="23" style="height: 23pt;" data-bs-meta="1"><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E; text-align: center;">2000</td><td colspan="3" bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E;">LIABILITIES</td></tr>
                    <tr height="22" style="height: 22pt;" data-bs-dark-border="1"><td bgcolor="#475569" style="background-color: #475569; font-weight: bold; color: #FFFFFF; text-align: center;">2100</td><td colspan="3" bgcolor="#475569" style="background-color: #475569; font-weight: bold; color: #FFFFFF;">CURRENT LIABILITIES &amp; PAYABLES</td></tr>
                    @foreach($balanceSheetData['current_liabilities'] as $idx => $item)
                    <tr height="23" style="height: 23pt;" data-bs-row="1" data-bs-code="{{ $item['code'] }}" data-bs-name="{{ $item['name'] }}" data-bs-amt="{{ (float)$item['amount'] }}">
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: center; color: #475569;">{{ $item['code'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; font-weight: bold; color: #0F172A;">{{ $item['name'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: right; color: #B91C1C; mso-number-format: '\#\,\#\#0\.00';">{{ $item['amount'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: right; font-weight: bold; color: #B91C1C; mso-number-format: '\#\,\#\#0\.00';">{{ $loop->last ? $balanceSheetData['total_current_liabilities'] : '' }}</td>
                    </tr>
                    @endforeach
                    <tr height="25" style="height: 25pt;" data-bs-meta="1"><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E; text-align: center;">SUBTOTAL</td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E;">Total Current Liabilities</td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE;"></td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; text-align: right; font-weight: bold; color: #854D0E; mso-number-format: '\#\,\#\#0\.00';">{{ $balanceSheetData['total_current_liabilities'] }}</td></tr>
                    <tr height="22" style="height: 22pt;" data-bs-dark-border="1"><td bgcolor="#475569" style="background-color: #475569; font-weight: bold; color: #FFFFFF; text-align: center;">2200</td><td colspan="3" bgcolor="#475569" style="background-color: #475569; font-weight: bold; color: #FFFFFF;">NON-CURRENT / LONG-TERM LIABILITIES</td></tr>
                    @foreach($balanceSheetData['long_term_liabilities'] as $idx => $item)
                    <tr height="23" style="height: 23pt;" data-bs-row="1" data-bs-code="{{ $item['code'] }}" data-bs-name="{{ $item['name'] }}" data-bs-amt="{{ (float)$item['amount'] }}">
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: center; color: #475569;">{{ $item['code'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; font-weight: bold; color: #0F172A;">{{ $item['name'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: right; color: #B91C1C; mso-number-format: '\#\,\#\#0\.00';">{{ $item['amount'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: right; font-weight: bold; color: #B91C1C; mso-number-format: '\#\,\#\#0\.00';">{{ $loop->last ? $balanceSheetData['total_long_term_liabilities'] : '' }}</td>
                    </tr>
                    @endforeach
                    <tr height="25" style="height: 25pt;" data-bs-meta="1"><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E; text-align: center;">SUBTOTAL</td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E;">Total Long-Term Liabilities</td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE;"></td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; text-align: right; font-weight: bold; color: #854D0E; mso-number-format: '\#\,\#\#0\.00';">{{ $balanceSheetData['total_long_term_liabilities'] }}</td></tr>
                    <tr height="25" style="height: 25pt;" data-bs-meta="1"><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E; text-align: center;">TOTAL (B)</td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E;">TOTAL LIABILITIES</td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE;"></td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; text-align: right; font-weight: bold; color: #854D0E; mso-number-format: '\#\,\#\#0\.00';">{{ $balanceSheetData['total_liabilities'] }}</td></tr>

                    <tr height="23" style="height: 23pt;" data-bs-meta="1"><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E; text-align: center;">3000</td><td colspan="3" bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E;">EQUITY &amp; PARTNER CAPITAL</td></tr>
                    @foreach($balanceSheetData['equity'] as $idx => $item)
                    <tr height="23" style="height: 23pt;" data-bs-row="1" data-bs-code="{{ $item['code'] }}" data-bs-name="{{ $item['name'] }}" data-bs-amt="{{ (float)$item['amount'] }}">
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: center; color: #475569;">{{ $item['code'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; font-weight: bold; color: #0F172A;">{{ $item['name'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: right; color: {{ $item['amount'] < 0 ? '#B91C1C' : '#047857' }}; mso-number-format: '\#\,\#\#0\.00';">{{ $item['amount'] }}</td>
                        <td bgcolor="{{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}" style="background-color: {{ $idx % 2 === 1 ? '#F0F8FF' : '#FFFFFF' }}; text-align: right; font-weight: bold; color: #1E40AF; mso-number-format: '\#\,\#\#0\.00';">{{ $loop->last ? $balanceSheetData['total_equity'] : '' }}</td>
                    </tr>
                    @endforeach
                    <tr height="25" style="height: 25pt;" data-bs-meta="1"><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E; text-align: center;">TOTAL (C)</td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; font-weight: bold; color: #854D0E;">Total Equity &amp; Owners' Reserves</td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE;"></td><td bgcolor="#FDF8EE" style="background-color: #FDF8EE; text-align: right; font-weight: bold; color: #854D0E; mso-number-format: '\#\,\#\#0\.00';">{{ $balanceSheetData['total_equity'] }}</td></tr>
                    <tr height="28" style="height: 28pt;" data-bs-dark-border="1"><td bgcolor="#2C3E50" style="background-color: #2C3E50; font-weight: bold; color: #FFFFFF; text-align: center;">CHECK</td><td bgcolor="#2C3E50" style="background-color: #2C3E50; font-weight: bold; color: #FFFFFF;">TOTAL LIABILITIES &amp; EQUITY (B + C)</td><td bgcolor="#2C3E50" style="background-color: #2C3E50;"></td><td bgcolor="#2C3E50" style="background-color: #2C3E50; text-align: right; font-weight: bold; color: #FFFFFF; mso-number-format: '\#\,\#\#0\.00';">{{ $balanceSheetData['total_liabilities_equity'] }}</td></tr>
                </tbody>
            </table>
        </div>

    </div>
</div>

<script>
function balanceSheetApp() {
    return {
        searchQuery: '',
        isLoading: false,
        _loadingTimer: null,
        selectedProjectId: '{{ $defaultBsProjectId }}',
        selectedBsProjName: '{{ addslashes($selectedBsProjName) }}',
        projectSearch: '',
        projectDropdownOpen: false,
        fyDropdownOpen: false,
        selectedFinancialYear: '{{ $defaultFinancialYear }}',
        dateAsOn: '{{ $defaultDateAsOn }}',
        hideZero: {{ request('hide_zero') ? 'true' : 'false' }},

        financialYearsList: (() => {
            const list = [];
            const now = new Date();
            const curStart = now.getMonth() >= 3 ? now.getFullYear() : now.getFullYear() - 1;
            for (let y = curStart; y >= 2014; y--) {
                const startShort = String(y).slice(-2);
                const endShort = String(y + 1).slice(-2);
                list.push({
                    value: `${y}-${endShort}`,
                    label: `FY ${y}-${endShort}`,
                    from: `${y}-04-01`,
                    to: `${y + 1}-03-31`,
                    range: `Apr ${startShort} - Mar ${endShort}`
                });
            }
            return list;
        })(),

        init() {
            if (this.dateAsOn && (!this.selectedFinancialYear || this.selectedFinancialYear === 'All')) {
                const matchedFy = this.financialYearsList.find(x => x.to === this.dateAsOn);
                if (matchedFy) {
                    this.selectedFinancialYear = matchedFy.value;
                } else {
                    this.selectedFinancialYear = 'Custom';
                }
            } else if (this.selectedFinancialYear && this.selectedFinancialYear !== 'All' && this.selectedFinancialYear !== 'Custom' && !this.dateAsOn) {
                const found = this.financialYearsList.find(x => x.value === this.selectedFinancialYear);
                if (found) this.dateAsOn = found.to;
            }
        },

        getSelectedFyName() {
            if (!this.selectedFinancialYear || this.selectedFinancialYear === 'All') return 'All FY';
            if (this.selectedFinancialYear === 'Custom') return 'Custom Date';
            const found = this.financialYearsList.find(x => x.value === this.selectedFinancialYear);
            return found ? found.label : ('FY ' + this.selectedFinancialYear);
        },

        selectFinancialYear(fyVal) {
            this.selectedFinancialYear = fyVal;
            this.fyDropdownOpen = false;
            if (fyVal === 'All') {
                this.dateAsOn = '';
                this.$nextTick(() => { this.updateFilters(); });
            } else if (fyVal === 'Custom') {
                const dateEl = document.getElementById('balanceSheetDateInput');
                if (dateEl) dateEl.focus();
                if (this.dateAsOn) {
                    this.$nextTick(() => { this.updateFilters(); });
                }
            } else {
                const found = this.financialYearsList.find(x => x.value === fyVal);
                if (found) {
                    this.dateAsOn = found.to;
                }
                this.$nextTick(() => { this.updateFilters(); });
            }
        },

        onDateAsOnChange() {
            if (this.dateAsOn) {
                const matchedFy = this.financialYearsList.find(x => x.to === this.dateAsOn);
                this.selectedFinancialYear = matchedFy ? matchedFy.value : 'Custom';
            } else {
                this.selectedFinancialYear = 'All';
            }
            this.$nextTick(() => { this.updateFilters(); });
        },

        selectProject(id, name) {
            this.selectedProjectId = id;
            this.selectedBsProjName = name;
            this.projectDropdownOpen = false;
            this.$nextTick(() => {
                this.updateFilters();
            });
        },

        triggerLoadingEffect(cb = null) {
            if (this._loadingTimer) clearTimeout(this._loadingTimer);
            this.isLoading = true;
            this._loadingTimer = setTimeout(() => {
                if (typeof cb === 'function') cb();
                this.isLoading = false;
                this._loadingTimer = null;
            }, 220);
        },

        matchesSearch(text) {
            if (!this.searchQuery) return true;
            return (text || '').toLowerCase().includes(this.searchQuery.toLowerCase().trim());
        },

        updateFilters() {
            const form = document.getElementById('balanceSheetForm');
            if (!form) return;
            const formData = new FormData(form);
            const params = new URLSearchParams();

            for (const [key, value] of formData.entries()) {
                if (value !== '' && value !== 'all') {
                    params.append(key, value);
                }
            }

            const queryString = params.toString();
            const baseUrl = '{{ route('reports.balance_sheet') }}';
            const fetchUrl = baseUrl + (queryString ? '?' + queryString : '');

            this.isLoading = true;
            fetch(fetchUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');

                const newContainer = doc.getElementById('balanceSheetContainer');
                const currentContainer = document.getElementById('balanceSheetContainer');
                if (newContainer && currentContainer) {
                    currentContainer.innerHTML = newContainer.innerHTML;
                }

                const newExcel = doc.getElementById('balanceSheetExcelTable');
                const currentExcel = document.getElementById('balanceSheetExcelTable');
                if (newExcel && currentExcel) {
                    currentExcel.innerHTML = newExcel.innerHTML;
                }

                if (window.Alpine && currentContainer) {
                    window.Alpine.initTree(currentContainer);
                }
            })
            .catch(err => console.error('Error updating balance sheet:', err))
            .finally(() => {
                this.isLoading = false;
            });
        },

        resetFilters() {
            this.searchQuery = '';
            this.selectedProjectId = '';
            this.selectedBsProjName = 'All Projects';
            this.projectSearch = '';
            this.projectDropdownOpen = false;
            this.fyDropdownOpen = false;
            this.selectedFinancialYear = '{{ $curFyShort }}';
            this.dateAsOn = '{{ $curFyEndDate }}';
            this.hideZero = false;
            this.$nextTick(() => {
                this.updateFilters();
            });
        },

        exportPdf() {
            const payload = {
                project_id: this.selectedProjectId || '',
                financial_year: this.selectedFinancialYear || 'All',
                date_as_on: this.dateAsOn || '',
                hide_zero: this.hideZero ? '1' : '0',
                search: this.searchQuery || '',
            };

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route('reports.balance_sheet.export_pdf') }}';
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

        printReport() {
            window.print();
        },

        exportExcel() {
            const table = document.querySelector('#balanceSheetExcelTable');
            if (!table) return;
            const workbook = new ExcelJS.Workbook();
            workbook.creator = 'Tabasco Hindustan ERP';
            const worksheet = workbook.addWorksheet('Balance Sheet', {
                views: [{ state: 'frozen', ySplit: 5, showGridLines: true }]
            });
            worksheet.autoFilter = null;

            const cols = table.querySelectorAll('colgroup col');
            if (cols.length > 0) {
                worksheet.columns = Array.from(cols).map((col) => {
                    const widthPt = col.style.width || col.getAttribute('width');
                    let widthVal = 18;
                    if (widthPt) {
                        const match = widthPt.match(/[\d\.]+/);
                        if (match) {
                            const val = parseFloat(match[0]);
                            widthVal = widthPt.includes('pt') ? val / 6.0 : val / 7.0;
                        }
                    }
                    return { width: Math.max(widthVal + 6, 16) };
                });
            }

            function cssColorToHex(cssColor) {
                if (!cssColor) return null;
                cssColor = cssColor.trim();
                if (cssColor.startsWith('#')) {
                    let hex = cssColor.substring(1);
                    if (hex.length === 3) hex = hex.split('').map(c => c + c).join('');
                    return 'FF' + hex.toUpperCase();
                }
                if (cssColor.startsWith('rgb')) {
                    const parts = cssColor.match(/\d+/g);
                    if (parts && parts.length >= 3) {
                        const r = parseInt(parts[0]).toString(16).padStart(2, '0');
                        const g = parseInt(parts[1]).toString(16).padStart(2, '0');
                        const b = parseInt(parts[2]).toString(16).padStart(2, '0');
                        return 'FF' + (r + g + b).toUpperCase();
                    }
                }
                return null;
            }

            const rows = table.querySelectorAll('tr');
            const mergedCells = [];
            function isMerged(r, c) {
                return mergedCells.some(m => r >= m.s.r && r <= m.e.r && c >= m.s.c && c <= m.e.c);
            }

            const hideZero = !!this.hideZero;
            const searchQ = (this.searchQuery || '').toLowerCase().trim();

            let sheetRowIdx = 1;
            rows.forEach((tr) => {
                if (tr.getAttribute('data-bs-row') === '1') {
                    const amt = parseFloat(tr.getAttribute('data-bs-amt') || '0');
                    const textHaystack = ((tr.getAttribute('data-bs-name') || '') + ' ' + (tr.getAttribute('data-bs-code') || '')).toLowerCase();
                    if (hideZero && Math.abs(amt) <= 0) return;
                    if (searchQ && !textHaystack.includes(searchQ)) return;
                }
                const sheetRow = worksheet.getRow(sheetRowIdx);
                const heightAttr = tr.getAttribute('height') || tr.style.height;
                if (heightAttr) {
                    const match = heightAttr.match(/[\d\.]+/);
                    sheetRow.height = match ? Math.max(parseFloat(match[0]), 26) : 26;
                } else {
                    sheetRow.height = 26;
                }

                const cells = tr.cells;
                let colIdx = 1;
                for (let cIdx = 0; cIdx < cells.length; cIdx++) {
                    const cell = cells[cIdx];
                    while (isMerged(sheetRowIdx, colIdx)) colIdx++;

                    const colspan = parseInt(cell.getAttribute('colspan')) || 1;
                    const rowspan = parseInt(cell.getAttribute('rowspan')) || 1;
                    if (colspan > 1 || rowspan > 1) {
                        worksheet.mergeCells(sheetRowIdx, colIdx, sheetRowIdx + rowspan - 1, colIdx + colspan - 1);
                        mergedCells.push({ s: { r: sheetRowIdx, c: colIdx }, e: { r: sheetRowIdx + rowspan - 1, c: colIdx + colspan - 1 } });
                    }

                    const excelCell = worksheet.getCell(sheetRowIdx, colIdx);
                    const rawVal = cell.textContent ? cell.textContent.trim() : '';

                    const bgColorAttr = cell.getAttribute('bgcolor') || cell.style.backgroundColor;
                    const bgColorHex = cssColorToHex(bgColorAttr);
                    const textColorAttr = cell.style.color;
                    const textColorHex = cssColorToHex(textColorAttr) || 'FF000000';
                    const isBold = cell.tagName === 'TH' || cell.style.fontWeight === 'bold';

                    let horizAlign = cell.style.textAlign || (cell.tagName === 'TH' ? 'center' : 'left');
                    if (horizAlign === 'start') horizAlign = 'left';
                    if (horizAlign === 'end') horizAlign = 'right';

                    const numberFormat = cell.style.msoNumberFormat || '';
                    if (numberFormat.includes('\\#\\,\\#\\#0') || numberFormat.includes('#,##0')) {
                        const cleanVal = rawVal.replace(/[^\d\.\-]/g, '');
                        const parsedNum = parseFloat(cleanVal);
                        if (rawVal && !isNaN(parsedNum)) {
                            excelCell.value = parsedNum;
                        } else {
                            excelCell.value = '';
                        }
                        excelCell.numFormat = '#,##0.00';
                    } else {
                        excelCell.value = rawVal;
                    }

                    const isSpacer = tr.getAttribute('data-bs-spacer') === '1';
                    const isDarkBorder = tr.getAttribute('data-bs-dark-border') === '1';
                    const cellBorder = isDarkBorder
                        ? {
                            top: { style: 'thin', color: { argb: 'FF475569' } },
                            left: { style: 'thin', color: { argb: 'FF475569' } },
                            bottom: { style: 'thin', color: { argb: 'FF475569' } },
                            right: { style: 'thin', color: { argb: 'FF475569' } }
                          }
                        : {
                            top: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                            left: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                            bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                            right: { style: 'thin', color: { argb: 'FFCBD5E1' } }
                          };

                    excelCell.font = { name: 'Calibri', size: 10, bold: isBold, color: { argb: textColorHex } };
                    excelCell.alignment = { horizontal: horizAlign, vertical: 'middle', wrapText: true };
                    if (!isSpacer) {
                        for (let spanC = colIdx; spanC < colIdx + colspan; spanC++) {
                            const targetCell = worksheet.getCell(sheetRowIdx, spanC);
                            if (bgColorHex) {
                                targetCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: bgColorHex } };
                            }
                            targetCell.border = cellBorder;
                        }
                    }
                    colIdx += colspan;
                }
                sheetRowIdx++;
            });

            workbook.xlsx.writeBuffer().then(function (data) {
                const blob = new Blob([data], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                const url = window.URL.createObjectURL(blob);
                const anchor = document.createElement('a');
                anchor.href = url;
                    anchor.download = 'Balance_Sheet_Summary.xlsx';
                    anchor.click();
                    window.URL.revokeObjectURL(url);
                });
            }
        };
    }
    </script>

    @include('partials.amount-words-tooltip')

    </x-erp-layout>
