@php
    $isReturnExchange = request('tab') === 'returns' || request('tab') === 'cancellations' || request('tab') === 'exchange' || request('tab') === 'sale-return';
    $pageTitle = request('tab') === 'exchange' ? 'Unit Exchange Operations' : (request('tab') === 'cancellations' ? 'Sales Cancellations' : (request('tab') === 'sale-return' ? 'Sales Return / Cancellation' : ($isReturnExchange ? 'Sales Returns' : 'Sales Register')));
@endphp
<x-erp-layout :title="$pageTitle" :headerTitle="$pageTitle">
<div class="max-w-[1800px] mx-auto space-y-6" x-data="salesApp()">
    {{-- Server-side flash success modal trigger --}}
    @if(session('status') || session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (window.showSuccessModal) {
                    window.showSuccessModal(
                        'Success!',
                        'Done',
                        '{{ addslashes(session('status') ?? session('success')) }}',
                        'The action was completed successfully.'
                    );
                }
            });
        </script>
    @endif

    {{-- Toast Notification --}}
    <div x-show="toast.open"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 transform translate-y-2 scale-95"
         x-transition:enter-end="opacity-100 transform translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 transform translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 transform translate-y-2 scale-95"
         class="fixed bottom-5 right-5 z-[999999] px-5 py-3.5 rounded-2xl shadow-2xl flex items-center gap-3 text-xs font-bold uppercase tracking-wider border backdrop-blur-md"
         :class="toast.type === 'success' ? 'bg-emerald-600 text-white border-emerald-500 shadow-emerald-500/25' : (toast.type === 'warning' ? 'bg-amber-600 text-white border-amber-500 shadow-amber-500/25' : 'bg-rose-600 text-white border-rose-500 shadow-rose-500/25')"
         style="display: none;">
        <template x-if="toast.type === 'success'">
            <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
        </template>
        <template x-if="toast.type !== 'success'">
            <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </template>
        <span x-text="toast.message"></span>
        <button type="button" @click="toast.open = false" class="ml-2 hover:opacity-75 focus:outline-none text-white font-bold">✕</button>
    </div>
    @if($isReturnExchange)
        @include('sales.return_exchange_operations')
    @else
    {{-- Ultra-Clean Modern Light Search & Filter Panel --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 transition-all">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3 flex-1">
            {{-- Pro Light Search Input --}}
            <div class="relative group">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-[#a38c29] group-focus-within:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text" placeholder="Sale No / Customer..." 
                       x-model="filters.search" @input.debounce.300ms="fetchSales()"
                       class="w-full erp-search-input placeholder-slate-400">
                
                {{-- Clear Button --}}
                <div class="absolute inset-y-0 right-0 pr-2 flex items-center">
                    <button type="button" x-show="filters.search" @click="filters.search = ''; fetchSales()"
                            class="p-1 rounded-md bg-slate-200/70 hover:bg-rose-500 hover:text-white text-slate-600 transition" title="Clear Search">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            {{-- Project Filter (Custom Gold Popover) --}}
            <div class="relative" @click.outside="projectDropdownOpen = false">
                <div @click="projectDropdownOpen = !projectDropdownOpen; statusDropdownOpen = false; fyDropdownOpen = false;"
                     class="erp-dropdown-trigger"
                     :class="projectDropdownOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate">
                        <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <span class="truncate font-extrabold text-slate-800" x-text="selectedFilterProjectName"></span>
                    </div>
                    <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="projectDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>

                {{-- Project Popover Menu (Golden theme) --}}
                <div x-show="projectDropdownOpen" x-transition
                     class="erp-dropdown-popover"
                     style="display: none;">
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                        <div @click="filters.project_id = ''; projectDropdownOpen = false; fetchSales()"
                             class="erp-dropdown-option"
                             :class="!filters.project_id ? 'selected-all' : ''">
                            <span>All Projects</span>
                        </div>
                        @foreach($projects as $project)
                            <div @click="filters.project_id = '{{ $project->id }}'; projectDropdownOpen = false; fetchSales()"
                                 class="erp-dropdown-option"
                                 :class="String(filters.project_id) === '{{ $project->id }}' ? 'selected' : ''">
                                <span>{{ $project->name }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Status Filter (Custom Gold Popover) --}}
            <div class="relative" @click.outside="statusDropdownOpen = false">
                <div @click="statusDropdownOpen = !statusDropdownOpen; projectDropdownOpen = false; fyDropdownOpen = false;"
                     class="erp-dropdown-trigger"
                     :class="statusDropdownOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate">
                        <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="truncate font-extrabold text-slate-800" x-text="selectedFilterStatusName"></span>
                    </div>
                    <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="statusDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>

                {{-- Status Popover Menu (Golden theme) --}}
                <div x-show="statusDropdownOpen" x-transition
                     class="erp-dropdown-popover"
                     style="display: none;">
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                        <div @click="filters.status = ''; statusDropdownOpen = false; fetchSales()"
                             class="erp-dropdown-option"
                             :class="!filters.status ? 'selected-all' : ''">
                            <span>All Statuses</span>
                        </div>
                        <template x-for="st in [
                            { id: 'active', name: 'Active' },
                            { id: 'cancelled', name: 'Cancelled' },
                            { id: 'returned', name: 'Returned' },
                            { id: 'exchanged', name: 'Exchanged' },
                            { id: 'resale', name: 'Resale' },
                            { id: 'inactive', name: 'Inactive' }
                        ]" :key="st.id">
                            <div @click="filters.status = st.id; statusDropdownOpen = false; fetchSales()"
                                 class="erp-dropdown-option"
                                 :class="filters.status === st.id ? 'selected' : ''">
                                <span x-text="st.name"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Financial Year (FY) Filter Dropdown (Custom Gold Popover with Search) --}}
            <div class="relative" @click.outside="fyDropdownOpen = false">
                <div @click="fyDropdownOpen = !fyDropdownOpen; projectDropdownOpen = false; statusDropdownOpen = false; if(fyDropdownOpen) { $nextTick(() => $refs.fySearchInput?.focus()); }"
                     class="erp-dropdown-trigger"
                     :class="fyDropdownOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate flex-1 min-w-0">
                        <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span class="truncate font-extrabold text-slate-800" x-text="getSelectedFyName()">All FY</span>
                    </div>
                    <div class="flex items-center gap-1 shrink-0 ml-1">
                        <template x-if="filters.financial_year && filters.financial_year !== 'All'">
                            <span @click.stop="selectFinancialYear('All')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Financial Year">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </span>
                        </template>
                        <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="fyDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>
                </div>

                {{-- Financial Year Popover Menu with Sticky Search --}}
                <div x-show="fyDropdownOpen" x-transition
                     class="erp-dropdown-popover min-w-[220px]"
                     style="display: none;">
                    <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                        <div class="relative">
                            <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" x-model="fySearch" x-ref="fySearchInput" placeholder="Search financial year..."
                                   class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                   @keydown.escape="fyDropdownOpen = false">
                            <template x-if="fySearch">
                                <button type="button" @click="fySearch = ''; $refs.fySearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                            </template>
                        </div>
                    </div>
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                        <div @click="selectFinancialYear('All')"
                             x-show="!fySearch || 'all financial years'.includes(fySearch.toLowerCase()) || 'all fy'.includes(fySearch.toLowerCase())"
                             class="erp-dropdown-option"
                             :class="(!filters.financial_year || filters.financial_year === 'All') ? 'selected-all' : ''">
                            <span>All Financial Years</span>
                        </div>
                        <template x-for="fy in filteredFinancialYears" :key="fy.value">
                            <div @click="selectFinancialYear(fy.value)"
                                 class="erp-dropdown-option flex items-center justify-between"
                                 :class="filters.financial_year === fy.value ? 'selected' : ''">
                                <span x-text="fy.label"></span>
                                <span x-show="fy.range" class="text-[10px] text-slate-400 font-mono ml-2" x-text="fy.range"></span>
                            </div>
                        </template>
                        <div @click="selectFinancialYear('Custom')"
                             x-show="!fySearch || 'custom date range'.includes(fySearch.toLowerCase()) || 'custom'.includes(fySearch.toLowerCase())"
                             class="erp-dropdown-option"
                             :class="filters.financial_year === 'Custom' ? 'selected' : ''">
                            <span>Custom Date Range</span>
                        </div>
                        <div x-show="fySearch && filteredFinancialYears.length === 0 && !'all financial years'.includes(fySearch.toLowerCase()) && !'custom date range'.includes(fySearch.toLowerCase())"
                             class="p-3 text-center text-xs text-slate-400">
                            No matching financial years
                        </div>
                    </div>
                </div>
            </div>

            {{-- Date From --}}
            <input type="date" id="salesDateFromInput" x-model="filters.date_from"
                   @change="submitCustomDates('from')"
                   title="From Date"
                   class="w-full erp-filter-input">

            {{-- Date To --}}
            <input type="date" id="salesDateToInput" x-model="filters.date_to"
                   :min="filters.date_from || null"
                   @change="submitCustomDates('to')"
                   title="To Date"
                   class="w-full erp-filter-input">
        </div>

        <div class="flex items-center gap-2 flex-shrink-0">
            <button @click="resetFilters()"
                    class="inline-flex items-center justify-center gap-2 rounded-xl theme-btn px-5 h-[38px] text-xs font-extrabold uppercase tracking-wider group active:scale-95">
                <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Reset</span>
            </button>
            <button @click="exportSalesReport()" type="button"
                    class="h-[38px] px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white text-xs font-bold rounded-xl transition shadow hover:shadow-md flex items-center gap-1.5 uppercase tracking-wider cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Sale Report</span>
            </button>

            <button @click="exportUnitsExcel()" type="button"
                    class="h-[38px] px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white text-xs font-bold rounded-xl transition shadow hover:shadow-md flex items-center gap-1.5 uppercase tracking-wider cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Unit Report</span>
            </button>

            <button @click="exportSalesPdf()" type="button"
                    class="h-[38px] px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 active:scale-95 text-white text-xs font-bold rounded-xl transition shadow hover:shadow-md flex items-center gap-1.5 uppercase tracking-wider cursor-pointer">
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

    {{-- Filter-Reactive Summary Bar (Matching Unit Master Summary Style) --}}
    <div class="bg-gradient-to-r from-[#FAF8F2] to-white border border-[#EFECE1] shadow-sm rounded-3xl py-6 px-8 space-y-5">
        {{-- Row 1: Units, Sales & Collections (3 Aligned Columns, Summary Title Removed) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
            <!-- Total Sale Units -->
            <div class="flex items-start gap-3">
                <span class="w-5 h-5 rounded-lg bg-rose-600 shadow-sm shrink-0 mt-0.5"></span>
                <div class="min-w-0">
                    <span class="block text-[9px] text-slate-500 font-bold uppercase tracking-wider">Total Sale Units</span>
                    <span id="salesSummaryTotalUnits"
                          class="block text-slate-800 font-black text-lg font-mono whitespace-nowrap mt-0.5"
                          x-text="salesSummary.totalSaleUnits">0</span>
                    <span id="salesSummaryUnitsBreakdown"
                          class="block font-bold font-mono text-slate-500 whitespace-nowrap mt-0.5"
                          style="font-size: 11px;"
                          x-text="'(' + salesSummary.soldNonParkingUnits + (salesSummary.soldNonParkingUnits === 1 ? ' Unit' : ' Units') + ' · ' + salesSummary.soldParkingUnits + ' Parking)'">(0 Units · 0 Parking)</span>
                </div>
            </div>

            <!-- Total Sales -->
            <div class="flex items-start gap-3 md:pl-5 md:border-l md:border-slate-200">
                <span class="w-5 h-5 rounded-lg bg-emerald-500 shadow-sm shrink-0 mt-0.5"></span>
                <div class="min-w-0">
                    <span class="block text-[9px] text-slate-500 font-bold uppercase tracking-wider">Total Sales</span>
                    <span id="salesSummaryTotalSales"
                          class="inline-block text-slate-800 font-black text-lg font-mono whitespace-nowrap mt-0.5 cursor-help"
                          :data-amt-words="salesSummary.totalSales"
                          x-text="formatSummaryCurrency(salesSummary.totalSales)">₹0.00</span>
                    <span id="salesSummaryBookingsCount"
                          class="block font-bold font-mono text-emerald-700 whitespace-nowrap mt-0.5"
                          style="font-size: 11px;"
                          x-text="'(' + salesSummary.bookingsCount + (salesSummary.bookingsCount === 1 ? ' Booking' : ' Bookings') + ')'">(0 Bookings)</span>
                </div>
            </div>

            <!-- Collections -->
            <div class="flex items-start gap-3 md:pl-5 md:border-l md:border-slate-200">
                <span class="w-5 h-5 rounded-lg shadow-sm shrink-0 mt-0.5" style="background-color: #a38c29;"></span>
                <div class="min-w-0">
                    <span class="block text-[9px] text-slate-500 font-bold uppercase tracking-wider">Collections</span>
                    <span id="salesSummaryTotalCollections"
                          class="inline-block text-slate-800 font-black text-lg font-mono whitespace-nowrap mt-0.5 cursor-help"
                          :data-amt-words="salesSummary.totalCollections"
                          x-text="formatSummaryCurrency(salesSummary.totalCollections)">₹0.00</span>
                    <span class="block font-bold font-mono text-slate-500 mt-0.5"
                          style="font-size: 11px;"
                          :title="'Gross Realized: ' + formatSummaryCurrency(salesSummary.grossRealized) + ' - Refund Paid: ' + formatSummaryCurrency(salesSummary.totalRefundsPaid)">
                        (Realized Collections<span id="salesSummaryRefundNote" x-show="salesSummary.totalRefundsPaid > 0" x-cloak class="text-rose-600" x-text="' · After ' + formatSummaryCurrency(salesSummary.totalRefundsPaid) + ' Refund'"></span>)
                    </span>
                </div>
            </div>
        </div>

        {{-- Row 2: Area Summary Row (Aligned to Columns 1 & 2) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-5 border-t border-[#EFECE1] items-start">
            <!-- Built Up Area (In Sq Ft) -->
            <div class="flex items-center gap-3">
                <span class="w-5 h-5 rounded-lg bg-indigo-500 shadow-sm shrink-0"></span>
                <div class="min-w-0">
                    <span class="block text-[9px] text-slate-500 font-bold uppercase tracking-wider">Built Up Area (In Sq Ft)</span>
                    <span id="salesSummaryBuiltUp"
                          class="block text-slate-800 font-black text-lg font-mono whitespace-nowrap mt-0.5"
                          x-text="(Math.round(salesSummary.totalBuiltUpSqFt * 100) / 100).toLocaleString('en-US', { maximumFractionDigits: 2 }) + ' Sq Ft'">0 Sq Ft</span>
                </div>
            </div>

            <!-- Carpet Area (In Sq Ft) -->
            <div class="flex items-center gap-3 md:pl-5 md:border-l md:border-slate-200">
                <span class="w-5 h-5 rounded-lg bg-emerald-500 shadow-sm shrink-0"></span>
                <div class="min-w-0">
                    <span class="block text-[9px] text-slate-500 font-bold uppercase tracking-wider">Carpet Area (In Sq Ft)</span>
                    <span id="salesSummaryCarpet"
                          class="block text-slate-800 font-black text-lg font-mono whitespace-nowrap mt-0.5"
                          x-text="(Math.round(salesSummary.totalCarpetSqFt * 100) / 100).toLocaleString('en-US', { maximumFractionDigits: 2 }) + ' Sq Ft'">0 Sq Ft</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Sales Table --}}
    <div class="relative bg-white rounded-2xl border border-slate-200/80 shadow-sm flex flex-col">
        {{-- Table Loading State Overlay (Matching Trial Balance) --}}
        <div x-show="isLoading" x-cloak
             class="absolute inset-0 bg-white/70 backdrop-blur-[1px] flex items-center justify-center z-30 transition-opacity"
             style="display: none;">
            <div class="flex items-center gap-2.5 px-4 py-2.5 bg-slate-900/90 text-white rounded-xl shadow-xl text-xs font-bold">
                <svg class="animate-spin w-4 h-4 text-[#a38c29]" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Loading Sales Records...</span>
            </div>
        </div>
        <div class="overflow-x-auto rounded-t-2xl">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="sales-desk-table-header">
                    <tr class="sales-desk-table-header text-white border-b text-center font-bold uppercase tracking-wider text-[10px]">
                        <th class="px-4 py-3.5 text-white font-extrabold border-b sales-desk-table-header">Sale No</th>
                        <th class="px-4 py-3.5 text-left text-white font-extrabold border-b sales-desk-table-header">Project / Unit</th>
                        <th class="px-4 py-3.5 text-white font-extrabold border-b sales-desk-table-header">Customer</th>
                        <th class="px-4 py-3.5 text-white font-extrabold border-b sales-desk-table-header">Broker</th>
                        <th class="px-4 py-3.5 text-white font-extrabold border-b sales-desk-table-header">Sale Amount</th>
                        <th class="px-4 py-3.5 text-white font-extrabold border-b sales-desk-table-header">GST</th>
                        <th class="px-4 py-3.5 text-white font-extrabold border-b sales-desk-table-header">Total</th>
                        <th class="px-4 py-3.5 text-white font-extrabold border-b sales-desk-table-header">Sale Date</th>
                        <th class="px-4 py-3.5 text-white font-extrabold border-b sales-desk-table-header">Status</th>
                        <th class="px-4 py-3.5 text-white font-extrabold border-b sales-desk-table-header text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    <template x-for="sale in paginatedSales()" :key="sale.id">
                        <tr class="hover:bg-slate-50/50 transition-colors text-center text-xs font-semibold text-slate-700">
                            <td class="px-4 py-4 font-bold border-b border-slate-100">
                                <a href="#" @click.prevent="openViewModal(sale.id)" class="text-[#09876B] hover:text-[#076852] hover:underline transition-colors cursor-pointer" x-text="sale.sale_number"></a>
                            </td>
                            <td class="px-4 py-4 text-left border-b border-slate-100">
                                <div class="font-bold text-slate-800" x-text="sale.project ? sale.project.name : 'N/A'"></div>
                                <div class="text-[10px] text-slate-400 mt-0.5" x-text="formatSaleUnits(sale)"></div>
                            </td>
                            <td class="px-4 py-4 text-slate-600 border-b border-slate-100" x-text="sale.customer ? sale.customer.name : 'N/A'"></td>
                            <td class="px-4 py-4 text-slate-500 border-b border-slate-100" x-text="sale.broker ? sale.broker.name : '—'"></td>
                            <td class="px-4 py-4 font-bold text-slate-900 border-b border-slate-100">
                                <span class="inline-block cursor-help"
                                      :data-amt-words="sale.sale_amount"
                                      x-text="'₹' + Number(sale.sale_amount).toLocaleString()"></span>
                            </td>
                            <td class="px-4 py-4 border-b border-slate-100">
                                <span x-show="sale.gst_amount > 0"
                                      class="inline-block cursor-help"
                                      :data-amt-words="sale.gst_amount > 0 ? sale.gst_amount : ''"
                                      x-text="'₹' + Number(sale.gst_amount).toLocaleString()"></span>
                                <span x-show="!sale.gst_amount || sale.gst_amount == 0" class="text-slate-400">N/A</span>
                            </td>
                            <td class="px-4 py-4 font-bold text-emerald-700 border-b border-slate-100">
                                <span class="inline-block cursor-help"
                                      :data-amt-words="sale.total_amount"
                                      x-text="'₹' + Number(sale.total_amount).toLocaleString()"></span>
                            </td>
                            <td class="px-4 py-4 text-slate-500 border-b border-slate-100" x-text="formatDate(sale.sale_date)"></td>
                            <td class="px-4 py-4 border-b border-slate-100">
                                <span class="badge-pill" :class="getStatusBadgeClass(sale.status)" x-text="sale.status"></span>
                            </td>
                            <td class="px-4 py-4 text-right border-b border-slate-100">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a :href="`{{ url('emi-collections/ledger') }}/${sale.id}`" class="p-2 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-600 hover:text-indigo-800 transition inline-flex items-center justify-center shadow-sm" title="EMI & Collection Ledger">
                                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </a>
                                    <a :href="`{{ url('sales') }}/${sale.id}/pdf`"
                                       class="p-2 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white transition inline-flex items-center justify-center shadow-sm group"
                                       :aria-label="'Download PDF for ' + (sale.sale_number || 'Sale')">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                            <polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                            <rect x="3" y="11.5" width="18" height="7.5" rx="1.5" fill="currentColor"/>
                                            <text x="12" y="17" text-anchor="middle" font-size="5.8" font-weight="900" font-family="Arial, Helvetica, sans-serif" class="fill-white group-hover:fill-rose-600">PDF</text>
                                        </svg>
                                    </a>
                                    <button @click="openViewModal(sale.id)" class="p-2 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29]/20 text-[#a38c29] hover:text-[#8a7522] transition inline-flex items-center justify-center shadow-sm" title="View Sale">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                    <button x-show="!isSaleLocked(sale) && !['cancelled', 'exchanged', 'inactive'].includes((sale.status || '').toLowerCase())" @click="openEditModal(sale.id)" class="p-2 rounded-lg bg-[#09876B]/10 hover:bg-[#09876B]/20 text-[#09876B] hover:text-[#076852] transition inline-flex items-center justify-center shadow-sm" :title="(sale.edit_restriction && sale.edit_restriction.is_restricted) ? ('Edit Restricted — ' + (sale.edit_restriction.unit_label || 'Unit') + ' (EMI / Payment Recorded)') : 'Edit Sale'">
                                        <svg class="w-4 h-4 text-[#09876B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>
                                    <button x-show="!isSaleLocked(sale) && !['cancelled', 'exchanged', 'inactive', 'returned'].includes((sale.status || '').toLowerCase())" @click="deactivateSale(sale)" class="p-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 hover:text-rose-800 transition inline-flex items-center justify-center shadow-sm" title="Deactivate Sale">
                                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                    @if(auth()->user()?->hasRole('Super Admin'))
                                        <button @click="toggleSaleLock(sale)"
                                                :class="sale.is_locked ? 'bg-amber-100 hover:bg-amber-200 text-amber-800 border border-amber-300' : 'bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900'"
                                                class="p-2 rounded-lg transition inline-flex items-center justify-center shadow-sm"
                                                :title="sale.is_locked ? 'Unlock Sale (Super Admin)' : 'Lock Sale (Super Admin)'">
                                            <svg x-show="sale.is_locked" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                            <svg x-show="!sale.is_locked" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                                        </button>
                                        <span x-show="!sale.is_locked && isSaleLocked(sale)" x-cloak class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold" title="Locked under Lock In Period">
                                            🔒 Locked
                                        </span>
                                    @else
                                        <span x-show="isSaleLocked(sale)" x-cloak class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold" title="Locked">
                                            🔒 Locked
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="isLoading && sales.length === 0">
                        <td colspan="10" class="px-4 py-16 text-center">&nbsp;</td>
                    </tr>
                    <tr x-show="!isLoading && hasLoaded && sales.length === 0" x-cloak style="display: none;">
                        <td colspan="10" class="px-4 py-8 text-center text-slate-400 italic">No sales records found.</td>
                    </tr>
                </tbody>
                <tfoot x-show="sales.length > 0">
                    <tr class="bg-slate-100/90 font-black text-slate-900 border-t-2 border-[#a38c29]">
                        <td colspan="4" class="py-3 px-4 text-right uppercase tracking-wider text-[10.5px] text-slate-700 font-bold border-r border-slate-200/40">TOTAL:</td>
                        <td class="py-3 px-4 text-center font-mono text-xs text-slate-900 whitespace-nowrap font-black border-r border-slate-200/40">
                            <span class="inline-block cursor-help"
                                  :data-amt-words="salesTableTotals.saleAmount"
                                  x-text="'₹' + Number(salesTableTotals.saleAmount || 0).toLocaleString(undefined, { maximumFractionDigits: 2 })"></span>
                        </td>
                        <td class="py-3 px-4 text-center font-mono text-xs text-slate-800 whitespace-nowrap font-black border-r border-slate-200/40">
                            <span class="inline-block cursor-help"
                                  :data-amt-words="salesTableTotals.gstAmount > 0 ? salesTableTotals.gstAmount : ''"
                                  x-text="'₹' + Number(salesTableTotals.gstAmount || 0).toLocaleString(undefined, { maximumFractionDigits: 2 })"></span>
                        </td>
                        <td class="py-3 px-4 text-center font-mono text-xs text-emerald-800 whitespace-nowrap font-black border-r border-slate-200/40">
                            <span class="inline-block cursor-help"
                                  :data-amt-words="salesTableTotals.totalAmount"
                                  x-text="'₹' + Number(salesTableTotals.totalAmount || 0).toLocaleString(undefined, { maximumFractionDigits: 2 })"></span>
                        </td>
                        <td colspan="3" class="py-3 px-4"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Sales Register Table Pagination (Matched to Treasury Report Layout) --}}
        <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl" x-show="sales.length > 0">
            {{-- Left: Entries Info --}}
            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                    <span>
                        Showing
                        <span class="font-black text-slate-900 font-mono" x-text="sales.length > 0 ? ((currentPage - 1) * getEffectivePerPage() + 1) : 0"></span>
                        –
                        <span class="font-black text-slate-900 font-mono" x-text="Math.min(currentPage * getEffectivePerPage(), sales.length)"></span>
                        of
                        <span class="font-black text-[#8a7522] font-mono" x-text="sales.length"></span>
                        sales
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

                    {{-- Page Numbers --}}
                    <template x-for="(p, idx) in getPageNumbers()" :key="'pg-' + idx + '-' + p">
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

    {{-- Modals Wrapper to prevent space-y-6 margin inheritance --}}
    <div>

    {{-- ═══════════════════════════════════════════
         CUSTOM DELETE UNIT CONFIRMATION MODAL
    ═══════════════════════════════════════════ --}}
    <div x-show="confirmDeleteUnitModal.open" 
         @click.stop
         class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-none" 
         style="display: none;" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95">
        <div class="w-full max-w-md bg-white rounded-2xl overflow-hidden shadow-2xl flex flex-col" @click.stop>
            {{-- Dark Header matching screenshot --}}
            <div class="bg-[#1c1716] px-6 py-4 text-white flex items-center justify-between">
                <div class="space-y-1">
                    <span class="px-2.5 py-0.5 rounded-md bg-rose-500/20 text-rose-400 text-[10px] font-extrabold uppercase tracking-widest inline-block">WARNING</span>
                </div>
                <button type="button" @click.stop="confirmDeleteUnitModal.open = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0">✕</button>
            </div>
            
            {{-- Body matching screenshot --}}
            <div class="p-6 space-y-4 text-slate-700 text-xs">
                <p class="font-bold text-slate-900 text-sm">
                    Are you sure you want to remove unit <span class="font-black text-rose-600 font-mono text-base" x-text="confirmDeleteUnitModal.doorNo"></span>?
                </p>

                <template x-if="confirmDeleteUnitModal.hasEmis || confirmDeleteUnitModal.isEmiPlan || confirmDeleteUnitModal.hasReceipts">
                    <div class="p-3.5 bg-amber-50/80 border border-amber-200 rounded-2xl space-y-1.5 text-amber-900 shadow-2xs">
                        <p class="font-extrabold uppercase tracking-wider text-[10px] text-amber-800 flex items-center gap-1.5">
                            <span>⚠️ Impact on Active Sale Contract</span>
                        </p>
                        <ul class="list-disc list-inside space-y-1 text-[11px] text-slate-700 font-medium leading-relaxed">
                            <template x-if="confirmDeleteUnitModal.hasEmis || confirmDeleteUnitModal.isEmiPlan">
                                <li>EMI payment schedules / installments have already been created for this sale.</li>
                            </template>
                            <template x-if="confirmDeleteUnitModal.hasReceipts">
                                <li>Payment receipts have already been generated for this sale.</li>
                            </template>
                            <li>Removing this unit will automatically recalculate total contract amounts.</li>
                        </ul>
                    </div>
                </template>
            </div>

            {{-- Footer matching screenshot --}}
            <!-- <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3 rounded-b-3xl">
                <button type="button" @click.stop="confirmDeleteUnitModal.open = false" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold rounded-xl text-xs uppercase tracking-wider transition cursor-pointer">
                    CANCEL
                </button>
                <button type="button" @click.stop="confirmExecuteDeleteUnit()" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-extrabold rounded-xl text-xs uppercase tracking-wider shadow-md hover:shadow-lg transition cursor-pointer">
                    CONFIRM REMOVE
                </button>
            </div> -->
        </div>
    </div>

    {{-- ═══════════════════════════════════════════
         CUSTOM DEACTIVATE CONFIRMATION MODAL
    ═══════════════════════════════════════════ --}}
    <div x-show="confirmDeactivateModal.open" 
          @click.stop
          class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-none" 
          style="display: none;" 
          x-transition:enter="transition ease-out duration-200"
          x-transition:enter-start="opacity-0 scale-95"
          x-transition:enter-end="opacity-100 scale-100"
          x-transition:leave="transition ease-in duration-150"
          x-transition:leave-start="opacity-100 scale-100"
          x-transition:leave-end="opacity-0 scale-95">
        <div class="w-full max-w-md bg-white rounded-2xl overflow-hidden shadow-2xl flex flex-col" @click.stop>
            {{-- Dark Header matching screenshot --}}
            <div class="bg-[#1c1716] px-6 py-4 text-white flex items-center justify-between">
                <div class="space-y-1">
                    <span class="px-2.5 py-0.5 rounded-md bg-rose-500/20 text-rose-400 text-[10px] font-extrabold uppercase tracking-widest inline-block">WARNING</span>
                </div>
                <button type="button" @click.stop="confirmDeactivateModal.open = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0">✕</button>
            </div>
            
            {{-- Body matching screenshot --}}
            <div class="p-6 space-y-4 text-slate-700 text-xs">
                <p class="font-bold text-slate-900 text-sm">
                    Are you sure you want to deactivate sale <span class="font-black text-rose-600 font-mono text-base" x-text="confirmDeactivateModal.saleNumber"></span>?
                </p>

                <div class="p-3.5 bg-amber-50/80 border border-amber-200 rounded-2xl space-y-1.5 text-amber-900 shadow-2xs">
                    <p class="font-extrabold uppercase tracking-wider text-[10px] text-amber-800 flex items-center gap-1.5">
                        <span>⚠️ Impact on Active Sale Contract</span>
                    </p>
                    <ul class="list-disc list-inside space-y-1 text-[11px] text-slate-700 font-medium leading-relaxed">
                        <template x-if="confirmDeactivateModal.hasEmis">
                            <li>EMI payment schedules / installments have already been created for this sale.</li>
                        </template>
                        <template x-if="confirmDeactivateModal.hasReceipts">
                            <li>Payment receipts have already been generated for this sale.</li>
                        </template>
                        <li>Deactivating this sale will release the unit <span class="font-bold font-mono text-slate-900" x-text="confirmDeactivateModal.doorNo"></span> back to available.</li>
                    </ul>
                </div>
            </div>

            {{-- Footer matching screenshot --}}
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3 rounded-b-3xl">
                <button type="button" @click.stop="confirmDeactivateModal.open = false" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold rounded-xl text-xs uppercase tracking-wider transition cursor-pointer">
                    CANCEL
                </button>
                <button type="button" @click.stop="confirmExecuteDeactivate()" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-extrabold rounded-xl text-xs uppercase tracking-wider shadow-md hover:shadow-lg transition cursor-pointer">
                    CONFIRM DEACTIVATE
                </button>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════
         ADD SALE MODAL (Redesigned)
    ═══════════════════════════════════════════ --}}
    <div x-show="modals.add.open" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-none" style="display: none;" x-transition.opacity>
        <div class="w-full max-w-4xl bg-white rounded-2xl shadow-2xl overflow-hidden animate-fade-in-up modal-widthincrease" @click.away="if (!modals.quickCustomer.open && !modals.quickBroker.open && !confirmDeleteUnitModal.open) closeAddModal()">
            {{-- Header --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 px-6 py-6 border-b border-primary-500/10">
                <div class="absolute -top-12 -right-12 w-48 h-48 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                            <span class="px-2 py-0.5 rounded bg-primary/20 text-primary text-[9px] font-bold uppercase tracking-widest whitespace-nowrap">Sale Registry</span>
                            <span class="px-2 py-0.5 rounded bg-[#a38c29]/20 text-[#d9bf3b] text-[9px] font-bold uppercase tracking-widest whitespace-nowrap">New Agreement</span>
                        </div>
                        <h2 class="text-lg font-extrabold text-white tracking-tight mt-1">Add New Sale <span class="text-xs font-normal text-slate-450 font-sans">(Multi-Unit Contract)</span></h2>
                    </div>
                    <button type="button" @click="closeAddModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0">✕</button>
                </div>
            </div>
            <form @submit.prevent="submitAddSale()">
                <div class="p-6 space-y-6 max-h-[75vh] overflow-y-auto font-sans text-xs bg-slate-50/50" x-ref="addModalScroll">
                    {{-- ═══ Sticky Fixed Top Calculation Summary Bar ═══ --}}
                    <div class="sticky top-0 z-30 -mt-6 -mx-6 mb-4 px-6 py-3 bg-slate-900/95 backdrop-blur-md border-b border-slate-700/80 shadow-lg mt-2">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-[10px] font-extrabold text-[#d9bf3b] uppercase tracking-widest flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#d9bf3b]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m-6 4h6m-6 4h6M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>Live Calculation Summary</span>
                            </span>
                            <div class="flex items-center gap-2">
                                <template x-if="Number(forms.add.final_discount || 0) > 0">
                                    <span class="text-xs font-bold text-rose-400 bg-rose-950/80 border border-rose-500/40 px-2 py-0.5 rounded-lg font-mono shadow-xs" x-text="'Discount: −₹' + Number(forms.add.final_discount || 0).toLocaleString()"></span>
                                </template>
                                <span class="text-sm font-black text-amber-300 font-mono" x-text="'Contract Total: ₹' + Number(forms.add.total_contract_value || 0).toLocaleString()"></span>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2">
                            <!-- 1. Total Sale Amount -->
                            <div class="bg-slate-800/90 border border-slate-700/70 rounded-xl p-2 flex flex-col justify-between shadow-2xs">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider truncate">Total Sale Amount</span>
                                <span class="font-black text-white text-base sm:text-lg lg:text-xl font-mono mt-1" x-text="'₹' + Number(forms.add.unit_base_amount || 0).toLocaleString()"></span>
                            </div>
                            <!-- 2. Difference Amount -->
                            <div class="bg-slate-800/90 border border-slate-700/70 rounded-xl p-2 flex flex-col justify-between shadow-2xs">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider truncate">Difference Amount</span>
                                <span class="font-black text-base sm:text-lg lg:text-xl font-mono mt-1"
                                      :class="getTotalDifference('add') > 0 ? 'text-emerald-400' : (getTotalDifference('add') < 0 ? 'text-rose-400' : 'text-slate-400')"
                                      x-text="(getTotalDifference('add') >= 0 ? '₹' : '-₹') + Math.abs(getTotalDifference('add')).toLocaleString()"></span>
                            </div>
                            <!-- 2. GST Amount -->
                            <div class="bg-slate-800/90 border border-slate-700/70 rounded-xl p-2 flex flex-col justify-between shadow-2xs">
                                <span class="text-[9px] font-bold text-amber-400/90 uppercase tracking-wider truncate">GST Amount</span>
                                <span class="font-black text-amber-400 text-base sm:text-lg lg:text-xl font-mono mt-1" x-text="'₹' + Number(forms.add.unit_gst_amount || 0).toLocaleString()"></span>
                            </div>
                            <!-- 3. Parking Amount -->
                            <div class="bg-slate-800/90 border border-slate-700/70 rounded-xl p-2 flex flex-col justify-between shadow-2xs">
                                <span class="text-[9px] font-bold text-sky-400/90 uppercase tracking-wider truncate">Parking Amount</span>
                                <span class="font-black text-sky-400 text-base sm:text-lg lg:text-xl font-mono mt-1" x-text="'₹' + Number(forms.add.parking_base_amount || 0).toLocaleString()"></span>
                            </div>
                            <!-- 4. Parking GST -->
                            <div class="bg-slate-800/90 border border-slate-700/70 rounded-xl p-2 flex flex-col justify-between shadow-2xs">
                                <span class="text-[9px] font-bold text-sky-300/90 uppercase tracking-wider truncate">Parking GST</span>
                                <span class="font-black text-sky-300 text-base sm:text-lg lg:text-xl font-mono mt-1" x-text="'₹' + Number(forms.add.parking_gst_amount || 0).toLocaleString()"></span>
                            </div>
                            <!-- 5. Additional Amount -->
                            <div class="bg-slate-800/90 border border-slate-700/70 rounded-xl p-2 flex flex-col justify-between shadow-2xs">
                                <span class="text-[9px] font-bold text-teal-400/90 uppercase tracking-wider truncate">Additional Amount</span>
                                <span class="font-black text-teal-400 text-base sm:text-lg lg:text-xl font-mono mt-1" x-text="'₹' + Number(forms.add.extra_base_amount || 0).toLocaleString()"></span>
                            </div>
                            <!-- 6. Additional GST -->
                            <div class="bg-slate-800/90 border border-slate-700/70 rounded-xl p-2 flex flex-col justify-between shadow-2xs">
                                <span class="text-[9px] font-bold text-teal-300/90 uppercase tracking-wider truncate">Additional GST</span>
                                <span class="font-black text-teal-300 text-base sm:text-lg lg:text-xl font-mono mt-1" x-text="'₹' + Number(forms.add.extra_gst_amount || 0).toLocaleString()"></span>
                            </div>
                            <!-- 7. Total Contract Value -->
                            <div class="col-span-2 sm:col-span-4 lg:col-span-1 bg-gradient-to-r from-amber-500/20 via-yellow-500/25 to-amber-500/20 border border-amber-400/60 rounded-xl p-2 flex flex-col justify-between shadow-xs">
                                <div class="flex items-center justify-between">
                                    <span class="text-[9px] font-black text-[#d9bf3b] uppercase tracking-widest truncate">Contract Value</span>
                                    <template x-if="Number(forms.add.final_discount || 0) > 0">
                                        <span class="text-[8px] font-bold text-rose-400 font-mono" x-text="'−₹' + Number(forms.add.final_discount || 0).toLocaleString()"></span>
                                    </template>
                                </div>
                                <span class="font-black text-[#d9bf3b] text-base sm:text-lg lg:text-xl font-mono mt-1" x-text="'₹' + Number(forms.add.total_contract_value || 0).toLocaleString()"></span>
                            </div>
                        </div>
                    </div>
                    {{-- ── Section 1 — Basics ── --}}
                    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2 flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>📋 Basic Information</span>
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                            <div class="space-y-1.5 relative" x-data="{ open: false }" @click.outside="open = false">
                                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Project *</label>
                                <button type="button"
                                        @click="open = !open"
                                        class="erp-dropdown-trigger h-9"
                                        :class="open ? 'active' : (errors.project_id ? 'ring-2 ring-rose-500/30 bg-rose-50/30' : '')">
                                    <span class="truncate font-bold" :class="forms.add.project_id ? 'text-slate-800' : 'text-slate-400'" x-text="getAddProjectName()"></span>
                                    <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div x-show="open" x-transition
                                     class="erp-dropdown-popover z-50"
                                     style="display: none; z-index: 70; min-width: 100%;">
                                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                        <div @click="forms.add.project_id = ''; loadUnitsForProject('add'); open = false"
                                             class="erp-dropdown-option"
                                             :class="!forms.add.project_id ? 'selected-all' : ''">
                                            <span>Select Project...</span>
                                        </div>
                                        @foreach($projects as $project)
                                            <div @click="forms.add.project_id = '{{ $project->id }}'; loadUnitsForProject('add'); open = false"
                                                 class="erp-dropdown-option"
                                                 :class="String(forms.add.project_id) === '{{ $project->id }}' ? 'selected' : ''">
                                                <span>{{ $project->name }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <template x-if="errors.project_id"><p class="text-[10px] text-rose-600 font-semibold" x-text="Array.isArray(errors.project_id) ? errors.project_id[0] : errors.project_id"></p></template>
                            </div>
                            <div class="space-y-1.5 relative" x-data="{ open: false, search: '' }" @click.outside="open = false">
                                 <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Customer *</label>
                                 <div class="flex gap-2">
                                     <div class="relative flex-1">
                                         <!-- Main Selector Button -->
                                         <button type="button" 
                                                 @click="open = !open; if (open) { $nextTick(() => $refs.customerSearchInput?.focus()); }"
                                                 :class="errors.customer_id ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : (open ? 'border-primary ring-4 ring-primary/10 bg-white shadow-sm' : 'border-slate-250 bg-white hover:bg-slate-50 hover:border-slate-300')"
                                                 class="w-full h-9 px-2.5 py-1.5 border rounded-xl text-xs flex items-center justify-between transition-all cursor-pointer text-left shadow-sm">
                                             <template x-if="getSelectedCustomer()">
                                                 <div class="flex items-center gap-2 overflow-hidden min-w-0">
                                                     <div class="w-5 h-5 rounded-full bg-primary/10 text-primary font-bold text-[10px] flex items-center justify-center shrink-0" x-text="getSelectedCustomer().name.charAt(0).toUpperCase()"></div>
                                                     <span class="font-extrabold text-slate-800 truncate" x-text="getSelectedCustomer().name"></span>
                                                     <span class="text-xs font-bold text-slate-300 font-mono shrink-0" x-show="getSelectedCustomer().phone" x-text="'(' + getSelectedCustomer().phone + ')'"></span>
                                                 </div>
                                             </template>
                                             <template x-if="!getSelectedCustomer()">
                                                 <span class="text-slate-400 font-medium">— Select Customer —</span>
                                             </template>
                                             <div class="flex items-center gap-1 shrink-0 ml-1">
                                                 <template x-if="getSelectedCustomer()">
                                                     <span @click.stop="selectCustomer(null); search = '';" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear customer">
                                                         <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                     </span>
                                                 </template>
                                                 <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180 text-primary' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                             </div>
                                         </button>

                                         <!-- Dropdown Menu -->
                                         <div x-show="open"
                                              x-transition:enter="transition ease-out duration-200"
                                              x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                                              x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                              x-transition:leave="transition ease-in duration-150"
                                              x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                              x-transition:leave-end="opacity-0 translate-y-1 scale-98"
                                              class="absolute left-0 top-full mt-1.5 w-80 bg-white border border-slate-200/90 shadow-2xl rounded-2xl overflow-hidden max-h-80 flex flex-col z-50"
                                              style="display: none;">
                                             
                                             <!-- Search Input Header -->
                                             <div class="p-2 bg-slate-50/80 border-b border-slate-100 sticky top-0 z-10 backdrop-blur-xs">
                                                 <div class="relative">
                                                     <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                                     <input type="text"
                                                            x-model="search"
                                                            x-ref="customerSearchInput"
                                                            placeholder="Type name or phone number..."
                                                            @keydown.escape="open = false"
                                                            class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium">
                                                     <template x-if="search">
                                                         <button type="button" @click="search = ''" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                                     </template>
                                                 </div>
                                             </div>

                                             <!-- Clear Option -->
                                             <button type="button" @click="selectCustomer(null); open = false; search = ''"
                                                     class="w-full px-3.5 py-1.5 text-left text-[11px] font-bold text-slate-400 hover:bg-slate-50 border-b border-slate-100 flex items-center gap-1.5 transition">
                                                 <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                 <span>Clear Selected Customer</span>
                                             </button>

                                             <!-- Customer List Options -->
                                             <div class="overflow-y-auto flex-1 p-1.5 space-y-1">
                                                 <template x-for="customer in getFilteredCustomersList(search)" :key="customer.id">
                                                     <button type="button"
                                                             @click="selectCustomer(customer); open = false; search = ''"
                                                             :class="forms.add.customer_id == customer.id ? 'bg-primary/10 border-primary/20 text-primary shadow-xs' : 'hover:bg-slate-50 border-transparent text-slate-700'"
                                                             class="w-full p-2 text-left text-xs rounded-xl border transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer">
                                                         <div class="flex items-center gap-2.5 min-w-0">
                                                             <div :class="forms.add.customer_id == customer.id ? 'bg-primary text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-primary/10 group-hover:text-primary'"
                                                                  class="w-7 h-7 rounded-full font-bold text-xs flex items-center justify-center shrink-0 transition-colors"
                                                                  x-text="(customer.name || '?').charAt(0).toUpperCase()"></div>
                                                             <div class="min-w-0">
                                                                 <p class="font-bold text-xs truncate leading-snug" :class="forms.add.customer_id == customer.id ? 'text-primary' : 'text-slate-800'" x-text="customer.name"></p>
                                                                 <div class="flex items-center gap-2 text-xs font-bold text-slate-300 font-mono mt-0.5" x-show="customer.phone">
                                                                     <span class="flex items-center gap-1">
                                                                         <svg class="w-2.5 h-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                                                         <span x-text="customer.phone"></span>
                                                                     </span>
                                                                 </div>
                                                             </div>
                                                         </div>
                                                         <template x-if="forms.add.customer_id == customer.id">
                                                             <svg class="w-4 h-4 text-primary shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                         </template>
                                                     </button>
                                                 </template>
                                                 <!-- Empty State -->
                                                 <div x-show="getFilteredCustomersList(search).length === 0"
                                                      class="py-6 px-4 text-center">
                                                     <p class="text-xs text-slate-400 italic">No matching customers found</p>
                                                     <button type="button" @click="open = false; openQuickAddCustomer()" class="mt-2 text-[11px] text-primary font-bold hover:underline uppercase tracking-wider">+ Add New Customer</button>
                                                 </div>
                                             </div>
                                         </div>
                                     </div>
                                     <button type="button" @click="openQuickAddCustomer()"
                                             title="Quick Add Customer"
                                             class="flex-shrink-0 w-9 h-9 flex items-center justify-center border border-slate-300 rounded-xl text-slate-500 hover:border-primary hover:text-primary hover:bg-primary/5 transition shadow-xs">
                                         <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                     </button>
                                 </div>
                                 <template x-if="errors.customer_id"><p class="text-[10px] text-rose-600 font-semibold" x-text="Array.isArray(errors.customer_id) ? errors.customer_id[0] : errors.customer_id"></p></template>
                             </div>
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Agreement Date *</label>
                                <input type="date" x-model="forms.add.agreement_date"
                                       :class="errors.agreement_date ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-250 bg-slate-50'"
                                       class="w-full h-9 px-3 py-1.5 border focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all">
                                <template x-if="errors.agreement_date"><p class="text-[10px] text-rose-600 font-semibold" x-text="Array.isArray(errors.agreement_date) ? errors.agreement_date[0] : errors.agreement_date"></p></template>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Registration Date</label>
                                <input type="date" x-model="forms.add.registration_date"
                                       class="w-full h-9 px-3 py-1.5 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all">
                            </div>
                        </div>
                    </div>
                    {{-- ── Section 2 — Repeatable Units / Line Items ── --}}
                    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5"/></svg>
                                <span>🏢 Booked Inventory / Units</span>
                            </p>
                            <button type="button" @click="addUnitRow()"
                                    class="px-2.5 py-1 bg-primary hover:bg-primary-700 text-white font-bold rounded-lg text-[10px] uppercase tracking-wider transition shadow-sm">
                                + Add Unit Row
                            </button>
                        </div>
                        <div class="space-y-4">
                            <template x-for="(row, index) in forms.add.units" :key="index">
                                <div class="p-4 bg-slate-50/50 border border-slate-200/60 rounded-xl space-y-3 relative" :x-ref="'unitRow_' + index">
                                    <button type="button" @click="removeUnitRow(index)" x-show="forms.add.units.length > 1"
                                            class="absolute top-2 right-2 text-rose-500 hover:text-rose-700 font-bold text-[10px] uppercase tracking-wider">✕ Remove</button>
                                    
                                    <!-- Row 1: Unit, Built Up Area, Expected Rate/Sqft, Sale Rate/Sqft (4 columns) -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-start">
                                        <div class="space-y-1.5">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Unit *</label>
                                            <div class="relative" x-data="{ open: false, search: '' }" @click.outside="open = false">
                                                 <button type="button" 
                                                         @click="open = !open; if (open) { $nextTick(() => $refs.unitSearchInput?.focus()); }"
                                                         :disabled="!forms.add.project_id"
                                                         :class="errors['units.' + index + '.unit_id'] ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : (open ? 'border-primary ring-4 ring-primary/10 bg-white shadow-sm' : 'border-slate-250 bg-white hover:bg-slate-50 hover:border-slate-300')"
                                                         class="w-full h-9 px-2.5 py-1.5 border rounded-xl text-xs flex items-center justify-between transition-all cursor-pointer text-left shadow-sm disabled:opacity-50">
                                                     <template x-if="row.unit_id && availableUnits.add.find(u => u.id == row.unit_id)">
                                                         <div class="flex items-center gap-2 overflow-hidden min-w-0">
                                                             <span class="font-extrabold text-slate-800 truncate text-xs" x-text="availableUnits.add.find(u => u.id == row.unit_id).door_no"></span>
                                                             <span class="text-xs font-bold text-slate-300 font-mono shrink-0" x-text="'(' + availableUnits.add.find(u => u.id == row.unit_id).floor_name + ')'"></span>
                                                         </div>
                                                     </template>
                                                     <template x-if="!row.unit_id || !availableUnits.add.find(u => u.id == row.unit_id)">
                                                         <span class="text-slate-400 font-medium">— Select Unit —</span>
                                                     </template>
                                                     <div class="flex items-center gap-1 shrink-0 ml-1">
                                                         <template x-if="row.unit_id">
                                                             <span @click.stop="row.unit_id = ''; onRowUnitSelect(index, 'add'); search = '';" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear unit">
                                                                 <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                             </span>
                                                         </template>
                                                         <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180 text-primary' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                                     </div>
                                                 </button>

                                                 <!-- Dropdown Menu -->
                                                 <div x-show="open"
                                                      x-transition:enter="transition ease-out duration-200"
                                                      x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                                                      x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                                      x-transition:leave="transition ease-in duration-150"
                                                      x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                                      x-transition:leave-end="opacity-0 translate-y-1 scale-98"
                                                      class="absolute left-0 top-full mt-1.5 w-80 bg-white border border-slate-200/90 shadow-2xl rounded-2xl overflow-hidden max-h-80 flex flex-col z-50"
                                                      style="display: none;">
                                                     
                                                     <!-- Search Input Header -->
                                                     <div class="p-2 bg-slate-50/80 border-b border-slate-100 sticky top-0 z-10 backdrop-blur-xs">
                                                         <div class="relative">
                                                             <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                                             <input type="text"
                                                                    x-model="search"
                                                                    x-ref="unitSearchInput"
                                                                    placeholder="Type floor, door no, or unit type..."
                                                                    @keydown.escape="open = false"
                                                                    class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium">
                                                             <template x-if="search">
                                                                 <button type="button" @click="search = ''" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                                             </template>
                                                         </div>
                                                     </div>

                                                     <!-- Clear Option -->
                                                     <button type="button" @click="row.unit_id = ''; onRowUnitSelect(index, 'add'); open = false; search = ''"
                                                             class="w-full px-3.5 py-1.5 text-left text-[11px] font-bold text-slate-400 hover:bg-slate-50 border-b border-slate-100 flex items-center gap-1.5 transition">
                                                         <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                         <span>Clear Selected Unit</span>
                                                     </button>

                                                     <!-- Unit List Options -->
                                                     <div class="overflow-y-auto flex-1 p-1.5 space-y-1">
                                                         <template x-for="unit in getFilteredUnits('add', search)" :key="unit.id">
                                                             <button type="button"
                                                                     @click="row.unit_id = unit.id; onRowUnitSelect(index, 'add'); open = false; search = ''"
                                                                     :disabled="forms.add.units.some((r, i) => i !== index && r.unit_id == unit.id)"
                                                                     :class="row.unit_id == unit.id ? 'bg-primary/10 border-primary/20 text-primary shadow-xs' : 'hover:bg-slate-50 border-transparent text-slate-700'"
                                                                     class="w-full px-3 py-2 text-left text-xs rounded-xl border transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                                                                 <div class="flex items-center gap-2 min-w-0">
                                                                     <span class="font-extrabold text-xs truncate" :class="row.unit_id == unit.id ? 'text-primary' : 'text-slate-800'" x-text="unit.door_no"></span>
                                                                     <span class="text-[9px] px-1.5 py-0.5 rounded font-bold uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200/80 shrink-0"
                                                                           x-text="unit.unit_type_name || 'Unit'"></span>
                                                                     <template x-if="unit.marketing_employee_name">
                                                                         <span class="text-[9px] px-1.5 py-0.5 rounded font-bold bg-amber-50 text-amber-800 border border-amber-200 truncate max-w-[115px]"
                                                                               :title="'Assigned Staff: ' + unit.marketing_employee_name"
                                                                               x-text="'Staff: ' + unit.marketing_employee_name"></span>
                                                                     </template>
                                                                 </div>
                                                                 <div class="flex items-center gap-2 shrink-0">
                                                                     <span class="text-xs font-bold text-slate-300 font-mono" x-text="unit.floor_name"></span>
                                                                     <template x-if="forms.add.units.some((r, i) => i !== index && r.unit_id == unit.id)">
                                                                         <span class="text-[9px] font-bold text-rose-500 uppercase tracking-wider bg-rose-50 px-1.5 py-0.5 rounded border border-rose-200 shrink-0">Selected</span>
                                                                     </template>
                                                                     <template x-if="row.unit_id == unit.id">
                                                                         <svg class="w-4 h-4 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                                     </template>
                                                                 </div>
                                                             </button>
                                                         </template>
                                                         <!-- Empty State -->
                                                         <div x-show="getFilteredUnits('add', search).length === 0"
                                                              class="py-6 px-4 text-center text-xs text-slate-400 italic">
                                                             No matching units found
                                                         </div>
                                                     </div>
                                                 </div>
                                            </div>
                                            <template x-if="errors['units.' + index + '.unit_id']">
                                                <p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors['units.' + index + '.unit_id']) ? errors['units.' + index + '.unit_id'][0] : errors['units.' + index + '.unit_id']"></p>
                                            </template>
                                        </div>
                                        <div class="space-y-1.5">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Built Up Area (Sq Ft)</label>
                                            <div class="w-full px-2.5 py-1.5 bg-slate-100 border border-slate-200 rounded-xl text-xs text-slate-600 font-bold h-9 flex items-center shadow-inner">
                                                <span x-text="onGetRowArea(index) + ' Sq Ft'"></span>
                                            </div>
                                        </div>
                                        <div x-show="!isRowParking(index, 'add')" class="space-y-1.5">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Expected Rate/Sqft *</label>
                                            <input type="number" step="0.01" x-model="row.rate_per_sqft" placeholder="Expected rate"
                                                   class="w-full h-9 px-2.5 py-1.5 bg-white border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm">
                                        </div>
                                        <div x-show="!isRowParking(index, 'add')" class="space-y-1">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Sale Rate/Sqft *</label>
                                            <input type="number" step="0.01" x-model="row.sale_rate_per_sqft" @input="onRowSaleRateChange(index)" placeholder="Sale rate"
                                                   class="w-full h-9 px-2.5 py-1.5 bg-white border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm">
                                            <div class="text-xs sm:text-sm font-extrabold font-mono flex items-center gap-1.5 pt-0.5"
                                                 :class="getRowDifference(index, 'add') > 0 ? 'text-emerald-600' : (getRowDifference(index, 'add') < 0 ? 'text-rose-600' : 'text-slate-500')">
                                                <span class="text-[9px] uppercase tracking-wider text-slate-400 font-bold">Diff:</span>
                                                <span x-text="(getRowDifference(index, 'add') >= 0 ? '₹' : '-₹') + Math.abs(getRowDifference(index, 'add')).toLocaleString()"></span>
                                            </div>
                                        </div>
                                        <div x-show="isRowParking(index, 'add')" class="space-y-1.5 lg:col-span-2">
                                            <label class="text-[10px] font-bold text-amber-700 uppercase tracking-wider block">Expected Sale Amount (Parking) *</label>
                                            <div class="relative rounded-xl shadow-sm h-9">
                                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                                    <span class="text-slate-400 font-bold text-xs">₹</span>
                                                </div>
                                                <input type="number" step="0.01" x-model="row.expected_sale_amount" @input="row.sale_amount = row.expected_sale_amount; recalculateRowGst(index, 'add')" placeholder="Enter parking expected sale amount"
                                                       class="block w-full h-full pl-7 pr-3 py-1.5 border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary bg-amber-50/30 rounded-xl text-xs focus:outline-none transition-all font-mono font-bold text-slate-800 placeholder-slate-400">
                                            </div>
                                        </div>
                                        
                                    </div>
                                    
                                    <!-- Row 2: Agreed Sale Amount, GST %, GST Amount, Total Payable (4 columns) -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-start pt-3 border-t border-slate-200/50">
                                        <div class="space-y-1.5">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Agreed Sale Amount *</label>
                                            <div class="relative rounded-xl shadow-sm h-9">
                                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                                    <span class="text-slate-400 font-bold text-xs">₹</span>
                                                </div>
                                                <input type="number" step="0.01" x-model="row.sale_amount" @input="onRowSaleAmountChange(index)" placeholder="0.00"
                                                       :class="errors['units.' + index + '.sale_amount'] ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 focus:ring-2 focus:ring-[#a38c29]/20 focus:border-[#a38c29] bg-slate-50/50 focus:bg-white'"
                                                       class="block w-full h-full pl-7 pr-3 py-1.5 border rounded-xl text-xs focus:outline-none transition-all font-mono font-bold text-slate-800 placeholder-slate-400">
                                            </div>
                                            <template x-if="errors['units.' + index + '.sale_amount']">
                                                <p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors['units.' + index + '.sale_amount']) ? errors['units.' + index + '.sale_amount'][0] : errors['units.' + index + '.sale_amount']"></p>
                                            </template>
                                        </div>
                                        <div class="space-y-1.5">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">GST Percentage (%)</label>
                                            <input type="number" step="0.01" x-model="row.gst_percentage" @input="recalculateRowGst(index)" placeholder="e.g. 18"
                                                   class="w-full h-9 px-2.5 py-1.5 bg-white border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm">
                                        </div>
                                        <div class="space-y-1.5">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">GST Amount (₹)</label>
                                            <div class="relative h-9 rounded-xl shadow-sm">
                                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                                    <span class="text-slate-400 font-bold text-xs">₹</span>
                                                </div>
                                                <input type="number" step="0.01" x-model="row.gst_amount" @input="recalculateRowGstFromAmount(index)" placeholder="0.00"
                                                       class="block w-full h-full pl-7 pr-3 py-1.5 border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary bg-white rounded-xl text-xs focus:outline-none transition-all font-mono font-bold text-slate-800 placeholder-slate-400">
                                            </div>
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Payable</label>
                                            <p class="font-black text-indigo-700 text-lg sm:text-xl font-mono pt-0.5 h-9 flex items-center" x-text="'₹' + Number(row.total_amount || 0).toLocaleString()"></p>
                                        </div>
                                    </div>
                                    <!-- Row 3: Assigned Marketing Staff (Auto-Populated from Unit Assignment, Manual Override Allowed) -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-start pt-3 border-t border-amber-200/70 bg-amber-50/40 -mx-4 -mb-4 px-4 py-3 rounded-b-xl">
                                        <div class="space-y-1.5">
                                            <div class="flex items-center justify-between gap-1">
                                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Assigned Marketing Staff</label>
                                                <template x-if="row.unit_id && row.marketing_employee_id && !row.marketing_is_override">
                                                    <span class="text-[8px] font-extrabold uppercase tracking-wider px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-200">Auto</span>
                                                </template>
                                                <template x-if="row.marketing_employee_id && row.marketing_is_override">
                                                    <span class="text-[8px] font-extrabold uppercase tracking-wider px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-200">Override</span>
                                                </template>
                                            </div>
                                            <div class="relative" x-data="{ open: false, search: '' }" @click.outside="open = false">
                                                <button type="button"
                                                        @click="open = !open; if (open) { $nextTick(() => $refs['addMktSearch_' + index]?.focus()); }"
                                                        class="erp-dropdown-trigger h-9 bg-white"
                                                        :class="open ? 'active' : ''">
                                                    <span class="truncate font-bold" :class="row.marketing_employee_id ? 'text-slate-800' : 'text-slate-400'" x-text="getMarketingStaffLabel(row.marketing_employee_id)"></span>
                                                    <div class="flex items-center gap-1 shrink-0 ml-1">
                                                        <template x-if="row.marketing_employee_id">
                                                            <span @click.stop="onRowMarketingEmployeeSelect(index, '', 'add'); search = '';" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Marketing Staff">
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                            </span>
                                                        </template>
                                                        <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                        </svg>
                                                    </div>
                                                </button>
                                                <div x-show="open" x-transition
                                                     class="erp-dropdown-popover z-50"
                                                     style="display: none; z-index: 70; min-width: 100%;">
                                                    <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                                                        <input type="text" x-model="search" :x-ref="'addMktSearch_' + index" placeholder="Search marketing staff..."
                                                               @keydown.escape="open = false"
                                                               class="w-full px-2.5 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] rounded-lg text-xs focus:outline-none">
                                                    </div>
                                                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                                        <div @click="onRowMarketingEmployeeSelect(index, '', 'add'); open = false; search = ''"
                                                             x-show="!search"
                                                             class="erp-dropdown-option"
                                                             :class="!row.marketing_employee_id ? 'selected-all' : ''">
                                                            <span>— No Marketing Staff —</span>
                                                        </div>
                                                        <template x-for="emp in getFilteredMarketingStaffList(search)" :key="emp.id">
                                                            <div @click="onRowMarketingEmployeeSelect(index, emp.id, 'add'); open = false; search = ''"
                                                                 class="erp-dropdown-option flex items-center justify-between gap-2"
                                                                 :class="String(row.marketing_employee_id) === String(emp.id) ? 'selected' : ''">
                                                                <div class="min-w-0">
                                                                    <div class="truncate font-semibold" x-text="emp.name"></div>
                                                                    <div class="text-[10px] text-slate-400 truncate" x-text="[emp.employee_id, emp.commission_type === 'fixed' ? ('Fixed ₹' + Number(emp.commission_rate || 0).toLocaleString()) : (Number(emp.commission_rate || 0) + '%')].filter(Boolean).join(' • ')"></div>
                                                                </div>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="space-y-1.5">
                                            <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Commission Rule</label>
                                            <div class="w-full h-9 px-2.5 bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-700 flex items-center justify-between shadow-xs"
                                                 x-show="row.marketing_employee_id && !row.marketing_is_override">
                                                <span x-text="row.marketing_commission_type === 'fixed' ? ('Fixed ₹' + Number(row.marketing_commission_rate || 0).toLocaleString()) : (Number(row.marketing_commission_rate || 0) + '% of Unit Sale')"></span>
                                                <span class="text-[9px] font-extrabold text-amber-700 uppercase">Unit Rule</span>
                                            </div>
                                            <div class="flex gap-1.5" x-show="row.marketing_employee_id && row.marketing_is_override">
                                                <select x-model="row.marketing_commission_type" @change="recalculateAllTotals('add')"
                                                        class="h-9 px-2 bg-white border border-slate-250 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-primary">
                                                    <option value="percentage">%</option>
                                                    <option value="fixed">₹</option>
                                                </select>
                                                <input type="number" step="0.01" min="0" :max="row.marketing_commission_type === 'percentage' ? 100 : null"
                                                       x-model="row.marketing_commission_rate" @input="recalculateAllTotals('add')"
                                                       placeholder="Rate"
                                                       class="w-full h-9 px-2.5 bg-white border border-slate-250 rounded-xl text-xs font-mono font-bold text-slate-800 focus:outline-none focus:border-primary">
                                            </div>
                                            <div class="w-full h-9 px-2.5 bg-slate-100 border border-slate-200 rounded-xl text-xs text-slate-400 italic flex items-center"
                                                 x-show="!row.marketing_employee_id">
                                                <span>No rule applied</span>
                                            </div>
                                        </div>
                                        <div class="space-y-1.5">
                                            <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Related Unit Sale</label>
                                            <div class="w-full h-9 px-2.5 bg-slate-100 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-700 flex items-center">
                                                <span x-text="'₹' + Number(row.sale_amount || 0).toLocaleString()"></span>
                                            </div>
                                        </div>
                                        <div class="space-y-1.5">
                                            <div class="flex items-center justify-between gap-1">
                                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Staff Commission</label>
                                                <span class="text-[8px] font-extrabold text-slate-600 uppercase tracking-wider">🔒 Locks on Save</span>
                                            </div>
                                            <div class="w-full h-9 px-2.5 bg-white border border-amber-300 rounded-xl text-xs font-mono font-extrabold text-amber-800 flex items-center justify-between shadow-xs">
                                                <span x-text="'₹' + Number(row.marketing_commission_amount || 0).toLocaleString()"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end pt-2 border-t border-slate-200/50" x-show="forms.add.broker_involved && row.broker_involved">
                                        <div class="space-y-1.5 relative" x-data="{ open: false }" @click.outside="open = false">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Brokerage Type</label>
                                            <button type="button"
                                                    @click="open = !open"
                                                    class="erp-dropdown-trigger h-9"
                                                    :class="open ? 'active' : ''">
                                                <span class="truncate font-bold text-slate-800" x-text="row.brokerage_type === 'fixed' ? 'Fixed (₹)' : 'Percentage (%)'"></span>
                                                <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                </svg>
                                            </button>
                                            <div x-show="open" x-transition
                                                 class="erp-dropdown-popover z-50"
                                                 style="display: none; z-index: 70; min-width: 100%;">
                                                <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                                    <div @click="row.brokerage_type = 'percentage'; recalculateRowBrokerage(index); open = false"
                                                         class="erp-dropdown-option"
                                                         :class="row.brokerage_type === 'percentage' ? 'selected' : ''">
                                                        <span>Percentage (%)</span>
                                                    </div>
                                                    <div @click="row.brokerage_type = 'fixed'; recalculateRowBrokerage(index); open = false"
                                                         class="erp-dropdown-option"
                                                         :class="row.brokerage_type === 'fixed' ? 'selected' : ''">
                                                        <span>Fixed (₹)</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="space-y-1.5">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Brokerage Value</label>
                                            <input type="number" step="0.01" x-model="row.brokerage_value" @input="recalculateRowBrokerage(index)" placeholder="Value"
                                                   class="w-full px-2.5 py-1.5 bg-white border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary rounded-xl text-xs focus:outline-none transition-all">
                                        </div>
                                        <div class="text-xs">
                                            <p class="text-[9px] text-slate-400 font-bold uppercase tracking-wider">Brokerage Amount</p>
                                            <p class="font-bold text-slate-800 mt-1 font-mono" x-text="'₹' + Number(row.brokerage_amount || 0).toLocaleString()"></p>
                                        </div>
                                        <div></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                    {{-- ── Section 3 — Broker / Commission ── --}}
                    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                        <label class="flex items-center gap-2 border-b border-slate-100 pb-2 cursor-pointer">
                            <input type="checkbox" x-model="forms.add.broker_involved" class="rounded text-primary focus:ring-primary/20">
                            <span class="text-[10px] font-bold text-slate-800 uppercase tracking-widest flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                <span>💼 Broker / Commission Details</span>
                            </span>
                        </label>
                        <div x-show="forms.add.broker_involved" class="space-y-4" x-transition>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-start">
                                <div class="space-y-1.5">
                                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Broker</label>
                                    <div class="flex gap-2">
                                        <div class="relative flex-1 min-w-0" x-data="{ open: false, search: '' }" @click.outside="open = false">
                                            <button type="button"
                                                    @click="open = !open; if (open) { $nextTick(() => $refs.addBrokerSearch?.focus()); }"
                                                    class="erp-dropdown-trigger h-9"
                                                    :class="open ? 'active' : (errors.broker_id ? 'ring-2 ring-rose-500/30 bg-rose-50/30' : '')">
                                                <span class="truncate font-bold" :class="forms.add.broker_id ? 'text-slate-800' : 'text-slate-400'" x-text="getAddBrokerName()"></span>
                                                <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                </svg>
                                            </button>
                                            <div x-show="open" x-transition
                                                 class="erp-dropdown-popover z-50"
                                                 style="display: none; z-index: 70; min-width: 100%;">
                                                <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                                                    <input type="text" x-model="search" x-ref="addBrokerSearch" placeholder="Search broker..."
                                                           @keydown.escape="open = false"
                                                           class="w-full px-2.5 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] rounded-lg text-xs focus:outline-none">
                                                </div>
                                                <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                                    <div @click="forms.add.broker_id = ''; onBrokerSelect('add'); open = false; search = ''"
                                                         x-show="!search"
                                                         class="erp-dropdown-option"
                                                         :class="!forms.add.broker_id ? 'selected-all' : ''">
                                                        <span>— Select Broker —</span>
                                                    </div>
                                                    <template x-for="b in brokerList.filter(br => !search || (br.name || '').toLowerCase().includes(search.toLowerCase()))" :key="b.id">
                                                        <div @click="forms.add.broker_id = b.id; onBrokerSelect('add'); open = false; search = ''"
                                                             class="erp-dropdown-option"
                                                             :class="String(forms.add.broker_id) === String(b.id) ? 'selected' : ''">
                                                            <span x-text="b.name"></span>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button" @click="openQuickAddBroker('add')"
                                                title="Quick Add Broker"
                                                class="flex-shrink-0 w-9 h-9 flex items-center justify-center border border-slate-300 rounded-xl text-slate-500 hover:border-primary hover:text-primary hover:bg-primary/5 transition shadow-xs">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                        </button>
                                    </div>
                                    <template x-if="errors.broker_id"><p class="text-[10px] text-rose-600 font-semibold" x-text="Array.isArray(errors.broker_id) ? errors.broker_id[0] : errors.broker_id"></p></template>
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Brokerage Type</label>
                                    <div class="flex items-center gap-4 h-9 px-3 bg-slate-50 border border-slate-250 rounded-xl shadow-sm">
                                        <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 cursor-pointer">
                                            <input type="radio" value="percentage" x-model="forms.add.brokerage_type" @change="onBrokerageTypeChange('add')" class="text-primary focus:ring-primary/20">
                                            <span>Percentage (%)</span>
                                        </label>
                                        <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 cursor-pointer">
                                            <input type="radio" value="fixed" x-model="forms.add.brokerage_type" @change="onBrokerageTypeChange('add')" class="text-primary focus:ring-primary/20">
                                            <span>Fixed (₹)</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Brokerage Value</label>
                                    <input type="number" step="any" min="0" :max="forms.add.brokerage_type === 'percentage' ? 100 : null" x-model="forms.add.brokerage_value" @input="recalculateAllTotals('add')" :placeholder="forms.add.brokerage_type === 'fixed' ? 'Enter fixed amount (₹)' : 'e.g. 2 for 2%'"
                                           class="w-full h-9 px-3 py-1.5 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all font-mono shadow-sm">
                                </div>
                                <div class="space-y-1.5">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Brokerage Amount</p>
                                    <div class="w-full h-9 px-3 bg-slate-100/90 border border-slate-250 rounded-xl font-bold text-slate-900 font-mono text-xs flex items-center shadow-sm" x-text="'₹' + Number(forms.add.brokerage_amount || 0).toLocaleString()"></div>
                                </div>
                                <div class="space-y-1.5 relative" x-data="{ open: false }" @click.outside="open = false">
                                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Brokerage Status</label>
                                    <button type="button"
                                            @click="open = !open"
                                            class="erp-dropdown-trigger h-9"
                                            :class="open ? 'active' : ''">
                                        <span class="truncate font-bold text-slate-800" x-text="forms.add.brokerage_status === 'paid' ? 'Paid' : 'Pending'"></span>
                                        <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div x-show="open" x-transition
                                         class="erp-dropdown-popover z-50"
                                         style="display: none; z-index: 70; min-width: 100%;">
                                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                            <div @click="forms.add.brokerage_status = 'pending'; open = false"
                                                 class="erp-dropdown-option"
                                                 :class="forms.add.brokerage_status === 'pending' ? 'selected' : ''">
                                                <span>Pending</span>
                                            </div>
                                            <div @click="forms.add.brokerage_status = 'paid'; open = false"
                                                 class="erp-dropdown-option"
                                                 :class="forms.add.brokerage_status === 'paid' ? 'selected' : ''">
                                                <span>Paid</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    {{-- ── Section 3B — Internal Marketing Staff Commission (Completely Separate from External Agent/Broker) ── --}}
                    <div class="bg-white p-5 rounded-xl border border-amber-200/90 shadow-sm space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-2">
                            <span class="text-[10px] font-bold text-slate-800 uppercase tracking-widest flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span>🧑‍💼 Internal Marketing Staff Commission</span>
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[9px] font-extrabold uppercase tracking-wider">🔒 Locked on Booking • Separate from Broker</span>
                        </div>
                        <p class="text-[11px] text-slate-500 font-medium">
                            Calculated solely from each unit's Agreed Sale Amount using the unit assignment rule (or overridden staff rule). External Agent/Broker commission does not affect Marketing Staff commission.
                        </p>
                        <div class="overflow-x-auto" x-show="forms.add.units.some(u => u.marketing_employee_id)">
                            <table class="w-full text-left text-[11px] border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-200 text-[9px] font-bold text-slate-400 uppercase tracking-wider">
                                        <th class="py-2 px-2">Unit</th>
                                        <th class="py-2 px-2">Marketing Staff</th>
                                        <th class="py-2 px-2">Rule</th>
                                        <th class="py-2 px-2 text-right">Unit Sale Amount</th>
                                        <th class="py-2 px-2 text-right">Locked Commission</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                                    <template x-for="(uRow, uIdx) in forms.add.units" :key="'mkt_add_' + uIdx">
                                        <tr x-show="uRow.marketing_employee_id">
                                            <td class="py-2 px-2 font-bold text-slate-800" x-text="(availableUnits.add.find(u => u.id == uRow.unit_id)?.door_no) || ('Unit #' + (uIdx + 1))"></td>
                                            <td class="py-2 px-2" x-text="getMarketingStaffLabel(uRow.marketing_employee_id)"></td>
                                            <td class="py-2 px-2" x-text="uRow.marketing_commission_type === 'fixed' ? ('Fixed ₹' + Number(uRow.marketing_commission_rate || 0).toLocaleString()) : (Number(uRow.marketing_commission_rate || 0) + '%')"></td>
                                            <td class="py-2 px-2 text-right font-mono" x-text="'₹' + Number(uRow.sale_amount || 0).toLocaleString()"></td>
                                            <td class="py-2 px-2 text-right font-mono font-extrabold text-amber-800" x-text="'₹' + Number(uRow.marketing_commission_amount || 0).toLocaleString()"></td>
                                        </tr>
                                    </template>
                                </tbody>
                                <tfoot>
                                    <tr class="border-t border-amber-200 bg-amber-50/60 font-extrabold text-slate-900">
                                        <td colspan="4" class="py-2 px-2 text-right uppercase text-[10px] tracking-wider">Total Internal Marketing Commission (Locked on Save)</td>
                                        <td class="py-2 px-2 text-right font-mono text-amber-900" x-text="'₹' + Number(forms.add.marketing_commission_amount || 0).toLocaleString()"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <div x-show="!forms.add.units.some(u => u.marketing_employee_id)" class="text-[11px] text-slate-400 italic py-1">
                            No internal marketing staff assigned on the selected unit(s).
                        </div>
                    </div>
                    {{-- ── Custom Alterations / Extra Work (add) ── --}}
                    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span>🛠️ Custom Alterations / Extra Work</span>
                            </p>
                            <button type="button" @click="addExtraWorkRow('add')"
                                    class="px-2.5 py-1 bg-primary hover:bg-primary-700 text-white font-bold rounded-lg text-[10px] uppercase tracking-wider transition shadow-sm">
                                + Add Extra Work
                            </button>
                        </div>
                        <div class="space-y-4">
                            <template x-for="(row, index) in forms.add.extra_works" :key="index">
                                <div class="p-4 bg-slate-50/50 border border-slate-200/60 rounded-xl space-y-3 relative">
                                    <button type="button" @click="removeExtraWorkRow(index, 'add')"
                                            class="absolute top-2 right-2 text-rose-500 hover:text-rose-700 font-bold text-[10px] uppercase tracking-wider">✕ Remove</button>
                                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-start">
                                        <div class="space-y-1.5 sm:col-span-2">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Description / Work Details *</label>
                                            <input type="text" x-model="row.description" placeholder="e.g. Flooring Upgrade, Custom Fittings"
                                                   class="w-full px-2.5 py-1.5 bg-white border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm">
                                        </div>
                                        <div class="space-y-1.5">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Amount (₹) *</label>
                                            <input type="number" step="0.01" x-model="row.amount" @input="recalculateExtraWorkRowGst(index, 'add')" placeholder="Enter amount"
                                                   class="w-full px-2.5 py-1.5 bg-white border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary rounded-xl text-xs focus:outline-none transition-all font-mono shadow-sm">
                                        </div>
                                        <div class="space-y-1.5 relative" x-data="{ open: false }" @click.outside="open = false">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">GST Type</label>
                                            <button type="button"
                                                    @click="open = !open"
                                                    class="erp-dropdown-trigger h-9"
                                                    :class="open ? 'active' : ''">
                                                <span class="truncate font-bold text-slate-800" x-text="row.gst_type === 'exclusive' ? 'Exclusive' : (row.gst_type === 'inclusive' ? 'Inclusive' : 'None')"></span>
                                                <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                </svg>
                                            </button>
                                            <div x-show="open" x-transition
                                                 class="erp-dropdown-popover z-50"
                                                 style="display: none; z-index: 70; min-width: 100%;">
                                                <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                                    <div @click="row.gst_type = 'none'; recalculateExtraWorkRowGst(index, 'add'); open = false"
                                                         class="erp-dropdown-option"
                                                         :class="row.gst_type === 'none' ? 'selected' : ''">
                                                        <span>None</span>
                                                    </div>
                                                    <div @click="row.gst_type = 'exclusive'; recalculateExtraWorkRowGst(index, 'add'); open = false"
                                                         class="erp-dropdown-option"
                                                         :class="row.gst_type === 'exclusive' ? 'selected' : ''">
                                                        <span>Exclusive</span>
                                                    </div>
                                                    <div @click="row.gst_type = 'inclusive'; recalculateExtraWorkRowGst(index, 'add'); open = false"
                                                         class="erp-dropdown-option"
                                                         :class="row.gst_type === 'inclusive' ? 'selected' : ''">
                                                        <span>Inclusive</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end pt-2 border-t border-slate-200/50">
                                        <div class="space-y-1.5 sm:col-span-1" x-show="row.gst_type !== 'none'">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">GST (%)</label>
                                            <input type="number" step="0.01" x-model="row.gst_percentage" @input="recalculateExtraWorkRowGst(index, 'add')" placeholder="18"
                                                   class="w-full px-2.5 py-1.5 bg-white border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm">
                                        </div>
                                        <div class="space-y-1.5 sm:col-span-1" x-show="row.gst_type !== 'none'">
                                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block font-bold text-emerald-800">GST Amount</p>
                                            <p class="font-bold text-slate-900 leading-9 font-mono text-xs" x-text="'₹' + Number(row.gst_amount || 0).toLocaleString()"></p>
                                        </div>
                                        <div class="space-y-1 ml-auto text-right" :class="row.gst_type !== 'none' ? 'sm:col-span-2' : 'sm:col-span-4'">
                                            <p class="text-xs font-bold text-emerald-800 uppercase tracking-wider block">Total Payable</p>
                                            <p class="font-black text-emerald-800 text-lg sm:text-xl font-mono pt-0.5" x-text="'₹' + Number(row.line_total || 0).toLocaleString()"></p>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                    {{-- Aggregated Contract Summary --}}
                    <div class="bg-gradient-to-br from-slate-900 via-slate-850 to-slate-800 border border-slate-800 rounded-xl p-5 relative overflow-hidden shadow-md space-y-3">
                        <div class="absolute -top-12 -left-12 w-32 h-32 bg-[#a38c29]/10 rounded-full blur-2xl pointer-events-none"></div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-center text-white relative z-10">
                            <div class="border-b md:border-b-0 md:border-r border-slate-700/50 pb-3 md:pb-0 md:pr-4">
                                <span class="text-[9px] text-slate-400 font-bold uppercase tracking-wider">Total Sale Amount</span>
                                <span class="font-extrabold text-white text-base mt-1 block font-mono" x-text="'₹' + Number(forms.add.base_amount || 0).toLocaleString()"></span>
                            </div>
                            <div class="border-b md:border-b-0 md:border-r border-slate-700/50 pb-3 md:pb-0 md:pr-4">
                                <span class="text-[9px] text-slate-400 font-bold uppercase tracking-wider">Total GST Amount</span>
                                <span class="font-extrabold text-white text-base mt-1 block font-mono" x-text="'₹' + Number(forms.add.gst_amount || 0).toLocaleString()"></span>
                            </div>
                            <div>
                                <span class="text-[9px] text-slate-400 font-bold uppercase tracking-wider">Total Contract Value</span>
                                <span class="font-extrabold text-[#d9bf3b] text-lg mt-1 block font-mono" x-text="'₹' + Number(forms.add.total_amount || 0).toLocaleString()"></span>
                            </div>
                        </div>
                        <template x-if="forms.add.total_amount && parseFloat(forms.add.total_amount) > 0">
                            <div class="relative z-10 pt-2.5 border-t border-slate-700/60 text-center">
                                <span class="text-xs font-bold text-slate-200 capitalize tracking-wide ml-1" x-text="numberToWords(forms.add.total_amount)"></span>
                            </div>
                        </template>
                    </div>
                    {{-- ── Section 6 — Final Discount ── --}}
                    <div class="bg-white p-5 rounded-xl border border-rose-200/80 shadow-sm space-y-4">
                        <p class="text-[10px] font-bold text-rose-750 uppercase tracking-widest border-b border-rose-100 pb-2 flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                            <span>🏷️ Final Discount (Applied to Total Contract Value)</span>
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-start">
                            {{-- Discount Amount Input --}}
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Discount Amount(₹)</label>
                                <input type="number" step="0.01" min="0" x-model="forms.add.final_discount"
                                       @input="recalculateAllTotals('add')"
                                       @focus="if(parseFloat(forms.add.final_discount) === 0 || forms.add.final_discount === '0' || !forms.add.final_discount) forms.add.final_discount = ''"
                                       @blur="if(forms.add.final_discount === '' || forms.add.final_discount === null || forms.add.final_discount === undefined) { forms.add.final_discount = 0; recalculateAllTotals('add'); }"
                                       placeholder="e.g. 50000"
                                       class="w-full h-9 px-3 py-1.5 bg-rose-50/50 border border-rose-200 focus:bg-white focus:ring-4 focus:ring-rose-400/10 focus:border-rose-400 rounded-xl text-xs focus:outline-none transition-all font-mono shadow-sm">
                                <template x-if="parseFloat(forms.add.final_discount) > 0">
                                    <div class="amount-in-words-label text-[10px] text-amber-800 font-extrabold capitalize mt-1.5 px-2.5 py-1 rounded-lg bg-amber-50/90 border border-amber-200/80 tracking-wide transition-all leading-snug break-words block w-full shadow-xs" x-text="numberToWords(forms.add.final_discount)"></div>
                                </template>
                                
                                <template x-if="!(parseFloat(forms.add.final_discount) > 0)">
                                    <p class="text-[9px] text-slate-400">Enter 0 for no discount</p>
                                </template>
                            </div>
                            {{-- Gross Contract Value --}}
                            <div class="space-y-1.5">
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Gross Contract Value</p>
                                <div class="w-full h-9 px-3 bg-slate-100/90 border border-slate-250 rounded-xl font-bold text-slate-700 font-mono text-xs flex items-center shadow-sm" x-text="'₹' + Number(forms.add.total_amount || 0).toLocaleString()"></div>
                                <template x-if="parseFloat(forms.add.total_amount) > 0">
                                    <div class="amount-in-words-label text-[10px] text-amber-800 font-extrabold capitalize mt-1.5 px-2.5 py-1 rounded-lg bg-amber-50/90 border border-amber-200/80 tracking-wide transition-all leading-snug break-words block w-full shadow-xs" x-text="numberToWords(forms.add.total_amount)"></div>
                                </template>
                            </div>
                            {{-- Final Contract Value (After Discount) --}}
                            <div class="space-y-1.5">
                                <p class="text-[10px] font-black text-rose-600 uppercase tracking-wider">Final Contract Value (After Discount)</p>
                                <div class="w-full h-9 px-3 bg-amber-50 border border-amber-300 rounded-xl font-black text-amber-700 font-mono text-xs flex items-center shadow-sm" x-text="'₹' + Number(forms.add.total_contract_value || 0).toLocaleString()"></div>
                                <template x-if="parseFloat(forms.add.total_contract_value) > 0">
                                    <div class="amount-in-words-label text-[10px] text-amber-800 font-extrabold capitalize mt-1.5 px-2.5 py-1 rounded-lg bg-amber-50/90 border border-amber-200/80 tracking-wide transition-all leading-snug break-words block w-full shadow-xs" x-text="numberToWords(forms.add.total_contract_value)"></div>
                                </template>
                            </div>
                        </div>
                    </div>
                    {{-- ── Section 4 — Initial Payment ── --}}
                    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2 flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>💼 Initial Payment Details</span>
                        </p>
                        
                        <div class="flex flex-col md:flex-row gap-5 items-start bg-slate-50/50 border border-slate-200/60 rounded-xl p-4 shadow-sm">
                            <div class="space-y-1.5 flex-1 w-full min-w-0">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Initial Payment Amount & %</label>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <input type="number" step="0.01" min="0" x-model="forms.add.initial_payment_amount" @input="updateInitialPaymentFromAmount('add', $event)" placeholder="Amount (₹)"
                                               :class="{'border-rose-500 ring-2 ring-rose-500/20 text-rose-700 bg-rose-50/20': forms.add.total_amount > 0 && (parseFloat(forms.add.initial_payment_amount) || 0) > parseFloat(forms.add.total_amount)}"
                                               class="w-full px-3 py-2 bg-white border border-slate-200 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm font-mono">
                                    </div>
                                    <div>
                                        <input type="number" step="0.01" min="0" max="100" x-model="forms.add.initial_payment_percentage" @input="updateInitialPaymentFromPercentage('add', $event)" placeholder="Percentage (%)"
                                               :class="{'border-rose-500 ring-2 ring-rose-500/20 text-rose-700 bg-rose-50/20': (parseFloat(forms.add.initial_payment_percentage) || 0) > 100}"
                                               class="w-full px-3 py-2 bg-white border border-slate-200 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm font-mono">
                                    </div>
                                </div>
                                <p x-show="!((parseFloat(forms.add.total_amount) > 0 && (parseFloat(forms.add.initial_payment_amount) || 0) > parseFloat(forms.add.total_amount)) || (parseFloat(forms.add.initial_payment_percentage) || 0) > 100)"
                                   class="text-[9px] text-slate-400 font-medium">Enter amount or percentage (0 if none)</p>
                                <p x-show="(parseFloat(forms.add.total_amount) > 0 && (parseFloat(forms.add.initial_payment_amount) || 0) > parseFloat(forms.add.total_amount)) || (parseFloat(forms.add.initial_payment_percentage) || 0) > 100"
                                   class="text-[10px] font-semibold text-rose-600 mt-1 flex items-center gap-1" x-cloak>
                                    <svg class="w-3.5 h-3.5 flex-shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Initial payment cannot exceed Total Contract Value. Please enter a lesser amount.</span>
                                </p>
                            </div>
                            <div class="space-y-1.5 w-full md:w-40 shrink-0 relative" x-data="{ open: false }" @click.outside="open = false">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Payment Mode</label>
                                <button type="button"
                                        @click="open = !open"
                                        class="erp-dropdown-trigger h-9"
                                        :class="open ? 'active' : ''">
                                    <span class="truncate font-bold text-slate-800" x-text="forms.add.payment_mode || 'Select Mode'"></span>
                                    <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div x-show="open" x-transition
                                     class="erp-dropdown-popover z-50"
                                     style="display: none; z-index: 70; min-width: 185px;">
                                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                        @if(isset($paymentModes) && count($paymentModes) > 0)
                                            @foreach($paymentModes as $pm)
                                                <div @click="forms.add.payment_mode = {{ \Illuminate\Support\Js::from($pm->name) }}; open = false"
                                                     class="erp-dropdown-option"
                                                     :class="forms.add.payment_mode === {{ \Illuminate\Support\Js::from($pm->name) }} ? 'selected' : ''">
                                                    <span>{{ $pm->name }}</span>
                                                </div>
                                            @endforeach
                                        @else
                                            @foreach(['Cash', 'Bank Transfer', 'Cheque', 'UPI', 'Credit Card'] as $pmName)
                                                <div @click="forms.add.payment_mode = '{{ $pmName }}'; open = false"
                                                     class="erp-dropdown-option"
                                                     :class="forms.add.payment_mode === '{{ $pmName }}' ? 'selected' : ''">
                                                    <span>{{ $pmName }}</span>
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="space-y-1.5 w-full md:w-40 shrink-0">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Payment Date</label>
                                <input type="date" x-model="forms.add.initial_payment_date"
                                       class="w-full px-3 py-2 bg-white border border-slate-200 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm">
                            </div>
                        </div>

                        <div x-show="['Bank Transfer', 'Cheque', 'UPI'].includes(forms.add.payment_mode)" class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-3 bg-slate-50/50 border border-slate-200/60 rounded-xl p-4 shadow-sm" x-transition>
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block" x-text="forms.add.payment_mode === 'UPI' ? 'UPI Number / Transaction ID' : 'Reference / Cheque No'"></label>
                                <input type="text" x-model="forms.add.reference_no" :placeholder="forms.add.payment_mode === 'UPI' ? 'Enter UPI Number or Ref ID' : 'e.g. UTR / Cheque number'"
                                       class="w-full px-3 py-2 bg-white border border-slate-200 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm">
                            </div>
                            <div class="space-y-1.5 relative" x-data="{ open: false }" @click.outside="open = false">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Bank Name</label>
                                <button type="button"
                                        @click="open = !open"
                                        class="erp-dropdown-trigger h-9"
                                        :class="open ? 'active' : ''">
                                    <span class="truncate font-bold" :class="forms.add.bank_id ? 'text-slate-800' : 'text-slate-400'" x-text="getAddBankName()"></span>
                                    <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div x-show="open" x-transition
                                     class="erp-dropdown-popover z-50"
                                     style="display: none; z-index: 70; min-width: 100%;">
                                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                        <div @click="forms.add.bank_id = ''; open = false"
                                             class="erp-dropdown-option"
                                             :class="!forms.add.bank_id ? 'selected-all' : ''">
                                            <span>Select Bank Account</span>
                                        </div>
                                        <template x-for="bank in bankAccountsList" :key="bank.id">
                                            <div @click="forms.add.bank_id = bank.id; open = false"
                                                 class="erp-dropdown-option"
                                                 :class="String(forms.add.bank_id) === String(bank.id) ? 'selected' : ''">
                                                <span x-text="bank.name"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    {{-- ── Section 5 — Balance & Payment Plan ── --}}
                    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2 flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            <span>📊 Balance & Payment Plan</span>
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="bg-slate-55/30 border border-slate-200/85 rounded-xl p-4 flex flex-col justify-center shadow-inner">
                                <span class="text-[9px] text-slate-400 font-bold uppercase tracking-wider">Remaining Balance</span>
                                <span class="text-xl font-extrabold text-primary mt-1 block font-mono" x-text="'₹' + Number(forms.add.remaining_balance || 0).toLocaleString()"></span>
                            </div>
                            <div class="space-y-3 md:col-span-2">
                                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Payment Plan</label>
                                <div class="flex items-center gap-4 h-9">
                                    <label class="flex items-center gap-1.5 text-xs font-semibold cursor-pointer">
                                        <input type="radio" value="lump_sum" x-model="forms.add.payment_plan" class="text-primary focus:ring-primary/20">
                                        <span>Lump Sum (Full payment)</span>
                                    </label>
                                    <label class="flex items-center gap-1.5 text-xs font-semibold cursor-pointer">
                                        <input type="radio" value="emi" x-model="forms.add.payment_plan" class="text-primary focus:ring-primary/20">
                                        <span>EMI / Installment Plan</span>
                                    </label>
                                </div>
                                <div x-show="forms.add.payment_plan === 'emi'" class="mt-4 space-y-4" x-transition>
                                    {{-- Equal Installments Fields --}}
                                    <div class="grid grid-cols-3 gap-3 border border-slate-200/60 p-3 rounded-xl bg-slate-50/50">
                                        <div class="space-y-1">
                                            <label class="text-[9px] font-bold text-slate-400 uppercase block">No. of Installments</label>
                                            <input type="number" x-model="forms.add.emi_installment_count" min="1" placeholder="e.g. 12"
                                                   class="w-full px-2.5 py-1.5 bg-white border border-slate-250 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary shadow-sm">
                                        </div>
                                        <div class="space-y-1 relative" x-data="{ open: false }" @click.outside="open = false">
                                            <label class="text-[9px] font-bold text-slate-400 uppercase block">Frequency</label>
                                            <button type="button"
                                                    @click="open = !open"
                                                    class="erp-dropdown-trigger h-8"
                                                    :class="open ? 'active' : ''">
                                                <span class="truncate font-bold text-slate-800" x-text="forms.add.emi_frequency ? (forms.add.emi_frequency.charAt(0).toUpperCase() + forms.add.emi_frequency.slice(1)) : 'Monthly'"></span>
                                                <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                </svg>
                                            </button>
                                            <div x-show="open" x-transition
                                                 class="erp-dropdown-popover z-50"
                                                 style="display: none; z-index: 70; min-width: 100%;">
                                                <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                                    <div @click="forms.add.emi_frequency = 'monthly'; open = false"
                                                         class="erp-dropdown-option"
                                                         :class="forms.add.emi_frequency === 'monthly' ? 'selected' : ''">
                                                        <span>Monthly</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[9px] font-bold text-slate-400 uppercase block">First Installment Date</label>
                                            <input type="date" x-model="forms.add.first_installment_date"
                                                   class="w-full px-2.5 py-1.5 bg-white border border-slate-250 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary shadow-sm">
                                        </div>
                                    </div>
                                    {{-- Live Preview Block --}}
                                    <div class="bg-indigo-50/30 border border-indigo-100/50 rounded-xl p-3 space-y-2">
                                        <p class="text-[9px] font-bold text-indigo-800 uppercase tracking-widest">📝 Live Schedule Preview</p>
                                        <div class="max-h-48 overflow-y-auto space-y-1.5 pr-1 text-[11px] font-semibold text-slate-700">
                                            <template x-for="(preview, pIdx) in getEmiPreview()" :key="pIdx">
                                                <div class="flex justify-between items-center py-1 border-b border-indigo-100/30">
                                                    <span x-text="preview.label"></span>
                                                    <div class="flex gap-4">
                                                        <span class="text-slate-400 font-mono text-[10px]" x-text="preview.due_date"></span>
                                                        <span class="font-bold text-indigo-700 font-mono" x-text="'₹' + Number(preview.amount).toLocaleString()"></span>
                                                    </div>
                                                </div>
                                            </template>
                                            <template x-if="getEmiPreview().length === 0">
                                                <p class="text-[10px] text-slate-455 italic py-1 text-center">No schedule preview available. Fill EMI parameters.</p>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    {{-- ── Section 7 — Remarks ── --}}
                    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2 flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                            <span>💬 Remarks / Notes</span>
                        </p>
                        <textarea x-model="forms.add.notes" rows="3" placeholder="Optional remarks or notes..."
                                  class="w-full px-3 py-2 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all resize-none shadow-sm"></textarea>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-slate-200 flex items-center justify-end gap-2 bg-slate-50">
                    <button type="button" @click="closeAddModal()" class="px-4 py-2 border border-slate-250 hover:bg-slate-100 text-slate-650 text-xs font-bold rounded-xl transition uppercase tracking-wider">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-primary hover:bg-primary-700 text-white text-xs font-bold rounded-xl transition uppercase tracking-wider shadow-md">Create Sale</button>
                </div>
            </form>
        </div>
    </div>
    {{-- ═══════════════════════════════════════════
         QUICK ADD CUSTOMER MODAL (nested)
    ═══════════════════════════════════════════ --}}
    <div x-show="modals.quickCustomer.open" @click.self.stop="modals.quickCustomer.open = false" class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-none" style="display: none;" x-transition.opacity>
        <div class="w-full max-w-sm bg-white rounded-2xl shadow-xl overflow-hidden animate-fade-in-up" @click.stop>
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-widest">Quick Add Customer</h3>
                <button @click="modals.quickCustomer.open = false" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>
            <form @submit.prevent="submitQuickCustomer()">
                <div class="p-6 space-y-3">
                    <div>
                        <input type="text" x-model="quickCustomer.name" placeholder="Full Name"
                               :class="quickCustomerErrors.name ? 'border-rose-500 bg-rose-50/30 ring-2 ring-rose-500/20' : 'border-slate-250'"
                               class="w-full px-3 py-2 bg-slate-50 border rounded-xl text-xs focus:outline-none focus:ring-4 focus:ring-primary/10 focus:border-primary transition-all">
                        <template x-if="quickCustomerErrors.name"><p class="text-[10px] text-rose-600 font-semibold mt-1 pl-1" x-text="quickCustomerErrors.name[0]"></p></template>
                    </div>
                    <div>
                        <input type="email" x-model="quickCustomer.email" placeholder="Email"
                               :class="quickCustomerErrors.email ? 'border-rose-500 bg-rose-50/30 ring-2 ring-rose-500/20' : 'border-slate-250'"
                               class="w-full px-3 py-2 bg-slate-50 border rounded-xl text-xs focus:outline-none focus:ring-4 focus:ring-primary/10 focus:border-primary transition-all">
                        <template x-if="quickCustomerErrors.email"><p class="text-[10px] text-rose-600 font-semibold mt-1 pl-1" x-text="quickCustomerErrors.email[0]"></p></template>
                    </div>
                    <div>
                        <input type="text" x-model="quickCustomer.phone" placeholder="Phone"
                               :class="quickCustomerErrors.phone ? 'border-rose-500 bg-rose-50/30 ring-2 ring-rose-500/20' : 'border-slate-250'"
                               class="w-full px-3 py-2 bg-slate-50 border rounded-xl text-xs focus:outline-none focus:ring-4 focus:ring-primary/10 focus:border-primary transition-all">
                        <template x-if="quickCustomerErrors.phone"><p class="text-[10px] text-rose-600 font-semibold mt-1 pl-1" x-text="quickCustomerErrors.phone[0]"></p></template>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-slate-100 flex justify-end gap-2 bg-slate-50">
                    <button type="button" @click="modals.quickCustomer.open = false" class="px-4 py-2 border border-slate-200 text-slate-650 text-xs font-bold rounded-xl uppercase">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-primary hover:bg-primary-700 text-white text-xs font-bold rounded-xl uppercase">Add & Select</button>
                </div>
            </form>
        </div>
    </div>
    {{-- ═══════════════════════════════════════════
         QUICK ADD BROKER MODAL (nested)
    ═══════════════════════════════════════════ --}}
    <div x-show="modals.quickBroker.open" @click.self.stop="modals.quickBroker.open = false" class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-none" style="display: none;" x-transition.opacity>
        <div class="w-full max-w-sm bg-white rounded-2xl shadow-xl overflow-hidden animate-fade-in-up" @click.stop>
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-widest">Quick Add Broker</h3>
                <button @click="modals.quickBroker.open = false" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>
            <form @submit.prevent="submitQuickBroker()">
                <div class="p-6 space-y-3">
                    <div>
                        <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Broker / Agency Name *</label>
                        <input type="text" x-model="quickBroker.name" placeholder="e.g. Apex Realty Brokers"
                               :class="quickBrokerErrors.name ? 'border-rose-500 bg-rose-50/30 ring-2 ring-rose-500/20' : 'border-slate-250'"
                               class="w-full px-3 py-2 bg-slate-50 border rounded-xl text-xs focus:outline-none focus:ring-4 focus:ring-primary/10 focus:border-primary transition-all">
                        <template x-if="quickBrokerErrors.name"><p class="text-[10px] text-rose-600 font-semibold mt-1 pl-1" x-text="Array.isArray(quickBrokerErrors.name) ? quickBrokerErrors.name[0] : quickBrokerErrors.name"></p></template>
                    </div>
                    <div>
                        <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block mb-1">Default Commission % *</label>
                        <div class="relative">
                            <input type="number" step="0.01" min="0.01" max="100.00" x-model="quickBroker.default_commission_pct" placeholder="2.00"
                                   :class="quickBrokerErrors.default_commission_pct ? 'border-rose-500 bg-rose-50/30 ring-2 ring-rose-500/20' : 'border-slate-250'"
                                   class="w-full px-3 py-2 bg-slate-50 border rounded-xl text-xs pr-8 font-mono focus:outline-none focus:ring-4 focus:ring-primary/10 focus:border-primary transition-all">
                            <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs font-bold">%</span>
                        </div>
                        <template x-if="quickBrokerErrors.default_commission_pct"><p class="text-[10px] text-rose-600 font-semibold mt-1 pl-1" x-text="Array.isArray(quickBrokerErrors.default_commission_pct) ? quickBrokerErrors.default_commission_pct[0] : quickBrokerErrors.default_commission_pct"></p></template>
                    </div>
                    <div class="p-2.5 bg-amber-50/80 border border-amber-200/80 rounded-xl text-[10px] text-amber-900">
                        <p class="font-medium">A linked liability ledger account will be created automatically for tracking commissions payable.</p>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-slate-100 flex justify-end gap-2 bg-slate-50">
                    <button type="button" @click="modals.quickBroker.open = false" class="px-4 py-2 border border-slate-200 text-slate-650 text-xs font-bold rounded-xl uppercase">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-primary hover:bg-primary-700 text-white text-xs font-bold rounded-xl uppercase">Add & Select</button>
                </div>
            </form>
        </div>
    </div>
    {{-- ═══════════════════════════════════════════
         EDIT SALE MODAL (legacy single-unit fields kept for backward-compatible edits)
    ═══════════════════════════════════════════ --}}
    <div x-show="modals.edit.open" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-none" style="display: none;" x-transition.opacity>
        <div class="w-full max-w-4xl bg-white rounded-2xl shadow-2xl overflow-hidden animate-fade-in-up modal-widthincrease" @click.away="if (!modals.quickCustomer.open && !modals.quickBroker.open && !confirmDeleteUnitModal.open) closeEditModal()">
            {{-- Header --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 px-6 py-6 border-b border-[#a38c29]/20">
                <div class="absolute -top-12 -right-12 w-48 h-48 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                            <span class="px-2 py-0.5 rounded bg-[#a38c29]/20 text-[#d9bf3b] text-[9px] font-bold uppercase tracking-widest whitespace-nowrap">Contract Editing</span>
                            <span class="px-2 py-0.5 rounded bg-[#a38c29]/20 text-[#d9bf3b] text-[9px] font-bold uppercase tracking-widest whitespace-nowrap">Edit Mode</span>
                        </div>
                        <h2 class="text-lg font-extrabold text-white tracking-tight mt-1">Edit Sale — <span class="text-[#d9bf3b] font-mono" x-text="activeSale.sale_number"></span></h2>
                    </div>
                    <button type="button" @click="closeEditModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0">✕</button>
                </div>
            </div>
            <form @submit.prevent="submitEditSale()">
                <div x-ref="editModalScroll" class="p-6 space-y-6 max-h-[75vh] overflow-y-auto font-sans text-xs bg-slate-50/50">
                    {{-- ═══ Sticky Fixed Top Calculation Summary Bar ═══ --}}
                    <div class="sticky top-0 z-30 -mt-6 -mx-6 mb-4 px-6 py-3 bg-slate-900/95 backdrop-blur-md border-b border-slate-700/80 shadow-lg mt-2">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-[10px] font-extrabold text-[#d9bf3b] uppercase tracking-widest flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#d9bf3b]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m-6 4h6m-6 4h6M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>Live Calculation Summary</span>
                            </span>
                            <div class="flex items-center gap-2">
                                <template x-if="Number(forms.edit.final_discount || 0) > 0">
                                    <span class="text-xs font-bold text-rose-400 bg-rose-950/80 border border-rose-500/40 px-2 py-0.5 rounded-lg font-mono shadow-xs" x-text="'Discount: −₹' + Number(forms.edit.final_discount || 0).toLocaleString()"></span>
                                </template>
                                <span class="text-sm font-black text-amber-300 font-mono" x-text="'Contract Total: ₹' + Number(forms.edit.total_contract_value || 0).toLocaleString()"></span>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2">
                            <!-- 1. Total Sale Amount -->
                            <div class="bg-slate-800/90 border border-slate-700/70 rounded-xl p-2 flex flex-col justify-between shadow-2xs">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider truncate">Total Sale Amount</span>
                                <span class="font-black text-white text-base sm:text-lg lg:text-xl font-mono mt-1" x-text="'₹' + Number(forms.edit.unit_base_amount || 0).toLocaleString()"></span>
                            </div>
                            <!-- 2. Difference Amount -->
                            <div class="bg-slate-800/90 border border-slate-700/70 rounded-xl p-2 flex flex-col justify-between shadow-2xs">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider truncate">Difference Amount</span>
                                <span class="font-black text-base sm:text-lg lg:text-xl font-mono mt-1"
                                      :class="getTotalDifference('edit') > 0 ? 'text-emerald-400' : (getTotalDifference('edit') < 0 ? 'text-rose-400' : 'text-slate-400')"
                                      x-text="(getTotalDifference('edit') >= 0 ? '₹' : '-₹') + Math.abs(getTotalDifference('edit')).toLocaleString()"></span>
                            </div>
                            <!-- 2. GST Amount -->
                            <div class="bg-slate-800/90 border border-slate-700/70 rounded-xl p-2 flex flex-col justify-between shadow-2xs">
                                <span class="text-[9px] font-bold text-amber-400/90 uppercase tracking-wider truncate">GST Amount</span>
                                <span class="font-black text-amber-400 text-base sm:text-lg lg:text-xl font-mono mt-1" x-text="'₹' + Number(forms.edit.unit_gst_amount || 0).toLocaleString()"></span>
                            </div>
                            <!-- 3. Parking Amount -->
                            <div class="bg-slate-800/90 border border-slate-700/70 rounded-xl p-2 flex flex-col justify-between shadow-2xs">
                                <span class="text-[9px] font-bold text-sky-400/90 uppercase tracking-wider truncate">Parking Amount</span>
                                <span class="font-black text-sky-400 text-base sm:text-lg lg:text-xl font-mono mt-1" x-text="'₹' + Number(forms.edit.parking_base_amount || 0).toLocaleString()"></span>
                            </div>
                            <!-- 4. Parking GST -->
                            <div class="bg-slate-800/90 border border-slate-700/70 rounded-xl p-2 flex flex-col justify-between shadow-2xs">
                                <span class="text-[9px] font-bold text-sky-300/90 uppercase tracking-wider truncate">Parking GST</span>
                                <span class="font-black text-sky-300 text-base sm:text-lg lg:text-xl font-mono mt-1" x-text="'₹' + Number(forms.edit.parking_gst_amount || 0).toLocaleString()"></span>
                            </div>
                            <!-- 5. Additional Amount -->
                            <div class="bg-slate-800/90 border border-slate-700/70 rounded-xl p-2 flex flex-col justify-between shadow-2xs">
                                <span class="text-[9px] font-bold text-teal-400/90 uppercase tracking-wider truncate">Additional Amount</span>
                                <span class="font-black text-teal-400 text-base sm:text-lg lg:text-xl font-mono mt-1" x-text="'₹' + Number(forms.edit.extra_base_amount || 0).toLocaleString()"></span>
                            </div>
                            <!-- 6. Additional GST -->
                            <div class="bg-slate-800/90 border border-slate-700/70 rounded-xl p-2 flex flex-col justify-between shadow-2xs">
                                <span class="text-[9px] font-bold text-teal-300/90 uppercase tracking-wider truncate">Additional GST</span>
                                <span class="font-black text-teal-300 text-base sm:text-lg lg:text-xl font-mono mt-1" x-text="'₹' + Number(forms.edit.extra_gst_amount || 0).toLocaleString()"></span>
                            </div>
                            <!-- 7. Total Contract Value -->
                            <div class="col-span-2 sm:col-span-4 lg:col-span-1 bg-gradient-to-r from-amber-500/20 via-yellow-500/25 to-amber-500/20 border border-amber-400/60 rounded-xl p-2 flex flex-col justify-between shadow-xs">
                                <div class="flex items-center justify-between">
                                    <span class="text-[9px] font-black text-[#d9bf3b] uppercase tracking-widest truncate">Contract Value</span>
                                    <template x-if="Number(forms.edit.final_discount || 0) > 0">
                                        <span class="text-[8px] font-bold text-rose-400 font-mono" x-text="'−₹' + Number(forms.edit.final_discount || 0).toLocaleString()"></span>
                                    </template>
                                </div>
                                <span class="font-black text-[#d9bf3b] text-base sm:text-lg lg:text-xl font-mono mt-1" x-text="'₹' + Number(forms.edit.total_contract_value || 0).toLocaleString()"></span>
                            </div>
                        </div>
                    </div>
                    {{-- ── Validation Alert Banner (EMI Generated / Payment Proceeded) ── --}}
                    <div x-show="isEditFinanciallyRestricted || (errors.financial_lock && errors.financial_lock.length)" x-cloak
                         class="p-4 rounded-xl bg-rose-50 border-2 border-rose-300 shadow-sm flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </div>
                        <div class="space-y-1 flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[10px] font-black uppercase tracking-widest text-rose-700">Sale Edit Validation — Financial & Unit Entries Locked</span>
                                <template x-if="activeSale.edit_restriction && activeSale.edit_restriction.unit_label">
                                    <span class="px-2 py-0.5 rounded bg-rose-600 text-white text-[10px] font-bold font-mono" x-text="'Unit(s): ' + activeSale.edit_restriction.unit_label"></span>
                                </template>
                            </div>
                            <p class="text-xs font-bold text-rose-900 leading-relaxed"
                               x-text="(errors.financial_lock && errors.financial_lock.length) ? (Array.isArray(errors.financial_lock) ? errors.financial_lock[0] : errors.financial_lock) : editRestrictionMessage"></p>
                            <p class="text-[11px] font-medium text-rose-700">
                                Unit selection, rates, sale amounts, GST, extra work, brokerage, initial payment, EMI/payment plan, and discount cannot be modified. Only Registration Date and Remarks / Notes may be updated.
                            </p>
                        </div>
                    </div>
                    {{-- ── Section 1 — Basics (Read-Only) ── --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        {{-- Project Card --}}
                        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm flex gap-3">
                            <div class="w-8 h-8 rounded-lg bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] flex-shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5"/></svg>
                            </div>
                            <div>
                                <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Project Name</span>
                                <strong class="text-slate-800 text-xs block mt-1" x-text="activeSale.project ? activeSale.project.name : '—'"></strong>
                            </div>
                        </div>
                        {{-- Unit Card --}}
                        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm flex gap-3">
                            <div class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600 flex-shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                            </div>
                            <div>
                                <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Unit & Floor</span>
                                <strong class="text-slate-800 text-xs block mt-1" x-text="activeSale.sale_units && activeSale.sale_units.length ? activeSale.sale_units.map(su => su.unit ? su.unit.door_no : '').join(', ') : (activeSale.unit ? activeSale.unit.door_no + ' — ' + (activeSale.unit.floor ? activeSale.unit.floor.name : '') : '—')"></strong>
                            </div>
                        </div>
                        {{-- Customer Card --}}
                        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm flex gap-3">
                            <div class="w-8 h-8 rounded-lg bg-emerald-50 flex items-center justify-center text-emerald-600 flex-shrink-0 shadow-2xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            </div>
                            <div class="overflow-hidden">
                                <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Customer Details</span>
                                <strong class="text-slate-800 text-xs block mt-1 truncate" x-text="activeSale.customer ? activeSale.customer.name : '—'"></strong>
                            </div>
                        </div>
                    </div>
                    {{-- ── Section 2 — Booked Inventory / Units ── --}}
                    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5"/></svg>
                                <span>🏢 Booked Inventory / Units</span>
                            </p>
                            <div class="flex items-center gap-2">
                                <span x-show="isEditFinanciallyRestricted" x-cloak class="px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-bold text-[10px] uppercase tracking-wider">
                                    🔒 Locked (<span x-text="activeSale.edit_restriction?.unit_label || 'Unit'"></span>)
                                </span>
                                <button type="button" @click="addUnitRow('edit')" x-show="!isEditFinanciallyRestricted"
                                        class="px-2.5 py-1 bg-primary hover:bg-primary-700 text-white font-bold rounded-lg text-[10px] uppercase tracking-wider transition shadow-sm">
                                    + Add Unit Row
                                </button>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <template x-for="(row, index) in forms.edit.units" :key="index">
                                <div class="p-4 bg-slate-50/50 border border-slate-200/60 rounded-xl space-y-3 relative">
                                    <button type="button" @click="removeUnitRow(index, 'edit')" x-show="forms.edit.units.length > 1 && !isEditFinanciallyRestricted"
                                            class="absolute top-2 right-2 text-rose-500 hover:text-rose-700 font-bold text-[10px] uppercase tracking-wider">✕ Remove</button>
                                     <!-- Single row: 5 fields (Unit, Built Up Area, Agreed Sale Amount, Expected Rate/Sqft, Sale Rate/Sqft) -->
                                     <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-start">
                                         <div class="space-y-1.5">
                                             <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Unit *</label>
                                             <div class="relative" x-data="{ open: false, search: '' }" @click.outside="open = false">
                                                 <!-- Trigger Button -->
                                                 <button type="button" 
                                                         @click="if (!isEditFinanciallyRestricted) { open = !open; if (open) { $nextTick(() => $refs.unitEditSearchInput?.focus()); } }" 
                                                         :disabled="!forms.edit.project_id || isEditFinanciallyRestricted"
                                                         :class="isEditFinanciallyRestricted ? 'border-slate-200 bg-slate-100 text-slate-500 cursor-not-allowed' : (open ? 'border-primary ring-4 ring-primary/10 bg-white shadow-sm cursor-pointer' : 'border-slate-250 bg-white hover:bg-slate-50 hover:border-slate-300 cursor-pointer')"
                                                         class="w-full px-2.5 py-1.5 border rounded-xl text-xs focus:outline-none transition-all disabled:opacity-70 text-left flex justify-between items-center h-9 shadow-sm">
                                                     <template x-if="row.unit_id && availableUnits.edit.find(u => u.id == row.unit_id)">
                                                         <div class="flex items-center gap-2 overflow-hidden min-w-0">
                                                             <span class="font-extrabold text-slate-800 truncate text-xs" x-text="availableUnits.edit.find(u => u.id == row.unit_id).door_no"></span>
                                                             <span class="text-xs font-bold text-slate-300 font-mono shrink-0" x-text="'(' + availableUnits.edit.find(u => u.id == row.unit_id).floor_name + ')'"></span>
                                                         </div>
                                                     </template>
                                                     <template x-if="!row.unit_id || !availableUnits.edit.find(u => u.id == row.unit_id)">
                                                         <span class="text-slate-400 font-medium">— Select Unit —</span>
                                                     </template>
                                                     <div class="flex items-center gap-1 shrink-0 ml-1">
                                                         <template x-if="row.unit_id && !isEditFinanciallyRestricted">
                                                             <span @click.stop="row.unit_id = ''; onRowUnitSelect(index, 'edit'); search = '';" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear unit">
                                                                 <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                             </span>
                                                         </template>
                                                         <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180 text-primary' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                                     </div>
                                                 </button>

                                                 <!-- Dropdown Menu -->
                                                 <div x-show="open" 
                                                      x-transition:enter="transition ease-out duration-200"
                                                      x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                                                      x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                                      x-transition:leave="transition ease-in duration-150"
                                                      x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                                      x-transition:leave-end="opacity-0 translate-y-1 scale-98"
                                                      class="absolute z-50 left-0 top-full mt-1.5 w-80 bg-white border border-slate-200/90 shadow-2xl rounded-2xl overflow-hidden max-h-80 flex flex-col"
                                                      style="display: none;">
                                                     
                                                     <!-- Search Input Header -->
                                                     <div class="p-2 bg-slate-50/80 border-b border-slate-100 sticky top-0 z-10 backdrop-blur-xs">
                                                         <div class="relative">
                                                             <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                                             <input type="text"
                                                                    x-model="search"
                                                                    x-ref="unitEditSearchInput"
                                                                    placeholder="Type floor, door no, or unit type..."
                                                                    @keydown.escape="open = false"
                                                                    class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium">
                                                             <template x-if="search">
                                                                 <button type="button" @click="search = ''" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                                             </template>
                                                         </div>
                                                     </div>

                                                     <!-- Clear Option -->
                                                     <button type="button" @click="row.unit_id = ''; onRowUnitSelect(index, 'edit'); open = false; search = ''"
                                                             class="w-full px-3.5 py-1.5 text-left text-[11px] font-bold text-slate-400 hover:bg-slate-50 border-b border-slate-100 flex items-center gap-1.5 transition">
                                                         <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                         <span>Clear Selected Unit</span>
                                                     </button>

                                                     <!-- Unit List Options -->
                                                     <div class="overflow-y-auto flex-1 p-1.5 space-y-1">
                                                         <template x-for="unit in getFilteredUnits('edit', search)" :key="unit.id">
                                                             <button type="button"
                                                                     @click="row.unit_id = unit.id; onRowUnitSelect(index, 'edit'); open = false; search = ''"
                                                                     :disabled="forms.edit.units.some((r, i) => i !== index && r.unit_id == unit.id)"
                                                                     :class="row.unit_id == unit.id ? 'bg-primary/10 border-primary/20 text-primary shadow-xs' : 'hover:bg-slate-50 border-transparent text-slate-700'"
                                                                     class="w-full px-3 py-2 text-left text-xs rounded-xl border transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                                                                 <div class="flex items-center gap-2 min-w-0">
                                                                     <span class="font-extrabold text-xs truncate" :class="row.unit_id == unit.id ? 'text-primary' : 'text-slate-800'" x-text="unit.door_no"></span>
                                                                     <span class="text-[9px] px-1.5 py-0.5 rounded font-bold uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200/80 shrink-0"
                                                                           x-text="unit.unit_type_name || 'Unit'"></span>
                                                                     <template x-if="unit.marketing_employee_name">
                                                                         <span class="text-[9px] px-1.5 py-0.5 rounded font-bold bg-amber-50 text-amber-800 border border-amber-200 truncate max-w-[115px]"
                                                                               :title="'Assigned Staff: ' + unit.marketing_employee_name"
                                                                               x-text="'Staff: ' + unit.marketing_employee_name"></span>
                                                                     </template>
                                                                 </div>
                                                                 <div class="flex items-center gap-2 shrink-0">
                                                                     <span class="text-xs font-bold text-slate-300 font-mono" x-text="unit.floor_name"></span>
                                                                     <template x-if="forms.edit.units.some((r, i) => i !== index && r.unit_id == unit.id)">
                                                                         <span class="text-[9px] font-bold text-rose-500 uppercase tracking-wider bg-rose-50 px-1.5 py-0.5 rounded border border-rose-200 shrink-0">Selected</span>
                                                                     </template>
                                                                     <template x-if="row.unit_id == unit.id">
                                                                         <svg class="w-4 h-4 text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                                     </template>
                                                                 </div>
                                                             </button>
                                                         </template>
                                                         <!-- Empty State -->
                                                         <div x-show="getFilteredUnits('edit', search).length === 0"
                                                              class="py-6 px-4 text-center text-xs text-slate-400 italic">
                                                             No matching units found
                                                         </div>
                                                     </div>
                                                 </div>
                                             </div>
                                         </div>
                                         <div class="space-y-1.5">
                                             <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Built Up Area (Sq Ft)</label>
                                             <div class="w-full px-2.5 py-1.5 bg-slate-100 border border-slate-200 rounded-xl text-xs text-slate-650 font-bold h-9 flex items-center shadow-inner">
                                                 <span x-text="onGetRowArea(index, 'edit') + ' Sq Ft'"></span>
                                             </div>
                                         </div>
                                         <div x-show="!isRowParking(index, 'edit')" class="space-y-1.5">
                                             <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Expected Rate/Sqft *</label>
                                             <input type="number" step="0.01" x-model="row.rate_per_sqft" :disabled="isEditFinanciallyRestricted" placeholder="Expected rate"
                                                    class="w-full h-9 px-2.5 py-1.5 bg-white border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                         </div>
                                          <div x-show="!isRowParking(index, 'edit')" class="space-y-1">
                                              <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Sale Rate/Sqft *</label>
                                              <input type="number" step="0.01" x-model="row.sale_rate_per_sqft" @input="onRowSaleRateChange(index, 'edit')" :disabled="isEditFinanciallyRestricted" placeholder="Sale rate"
                                                     class="w-full h-9 px-2.5 py-1.5 bg-white border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                              <div class="text-xs sm:text-sm font-extrabold font-mono flex items-center gap-1.5 pt-0.5"
                                                   :class="getRowDifference(index, 'edit') > 0 ? 'text-emerald-600' : (getRowDifference(index, 'edit') < 0 ? 'text-rose-600' : 'text-slate-500')">
                                                  <span class="text-[9px] uppercase tracking-wider text-slate-400 font-bold">Diff:</span>
                                                  <span x-text="(getRowDifference(index, 'edit') >= 0 ? '₹' : '-₹') + Math.abs(getRowDifference(index, 'edit')).toLocaleString()"></span>
                                              </div>
                                           </div>
                                                                        <div x-show="isRowParking(index, 'edit')" class="space-y-1.5 lg:col-span-2">
                                              <label class="text-[10px] font-bold text-amber-700 uppercase tracking-wider block">Expected Sale Amount (Parking) *</label>
                                              <div class="relative h-9 rounded-xl shadow-sm">
                                                  <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                                      <span class="text-slate-400 font-bold text-xs">₹</span>
                                                  </div>
                                                  <input type="number" step="0.01" x-model="row.expected_sale_amount" @input="row.sale_amount = row.expected_sale_amount; recalculateRowGst(index, 'edit')" :disabled="isEditFinanciallyRestricted" placeholder="Enter parking expected sale amount"
                                                         class="block w-full h-full pl-7 pr-3 py-1.5 border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary bg-amber-50/30 rounded-xl text-xs focus:outline-none transition-all font-mono font-bold text-slate-800 placeholder-slate-400 disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                              </div>
                                          </div>
                                      </div>
                                     <!-- Third row: GST and Payable calculations -->
                                     <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-start pt-3 border-t border-slate-200/50">
                                         <div class="space-y-1.5">
                                             <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Agreed Sale Amount *</label>
                                             <div class="relative rounded-xl shadow-sm h-9">
                                                 <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                                     <span class="text-slate-400 font-bold text-xs">₹</span>
                                                 </div>
                                                 <input type="number" step="0.01" x-model="row.sale_amount" @input="onRowSaleAmountChange(index, 'edit')" :disabled="isEditFinanciallyRestricted" placeholder="0.00"
                                                        class="block w-full h-full pl-7 pr-3 py-1.5 border border-slate-200 focus:ring-2 focus:ring-[#a38c29]/20 focus:border-[#a38c29] bg-slate-50/50 focus:bg-white rounded-xl text-xs focus:outline-none transition-all font-mono font-bold text-slate-800 placeholder-slate-400 disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                             </div>
                                         </div>
                                         <div class="space-y-1.5">
                                             <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">GST Percentage (%)</label>
                                             <input type="number" step="0.01" x-model="row.gst_percentage" @input="recalculateRowGst(index, 'edit')" :disabled="isEditFinanciallyRestricted" placeholder="e.g. 18"
                                                    class="w-full h-9 px-2.5 py-1.5 bg-white border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                         </div>
                                         <div class="space-y-1.5">
                                             <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">GST Amount (₹)</label>
                                             <div class="relative h-9 rounded-xl shadow-sm">
                                                 <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                                     <span class="text-slate-400 font-bold text-xs">₹</span>
                                                 </div>
                                                 <input type="number" step="0.01" x-model="row.gst_amount" @input="recalculateRowGstFromAmount(index, 'edit')" :disabled="isEditFinanciallyRestricted" placeholder="0.00"
                                                        class="block w-full h-full pl-7 pr-3 py-1.5 border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary bg-white rounded-xl text-xs focus:outline-none transition-all font-mono font-bold text-slate-800 placeholder-slate-400 disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                             </div>
                                         </div>
                                         <div class="space-y-1">
                                             <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Payable</label>
                                             <p class="font-black text-emerald-800 text-lg sm:text-xl font-mono pt-0.5 h-9 flex items-center" x-text="'₹' + Number(row.total_amount || 0).toLocaleString()"></p>
                                         </div>
                                     </div>
                                     <!-- Locked Marketing Staff Attribution (Read-only in Edit) -->
                                     <div x-show="row.marketing_employee_id || Number(row.marketing_commission_amount || 0) > 0"
                                          class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-center pt-3 border-t border-amber-200/70 bg-amber-50/40 -mx-4 -mb-4 px-4 py-3 rounded-b-xl">
                                         <div>
                                             <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Assigned Marketing Staff</span>
                                             <span class="text-xs font-extrabold text-slate-800 mt-0.5 block" x-text="row.marketing_employee_name || getMarketingStaffLabel(row.marketing_employee_id)"></span>
                                         </div>
                                         <div>
                                             <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Commission Rule</span>
                                             <span class="text-xs font-bold text-slate-700 mt-0.5 block" x-text="row.marketing_commission_type === 'fixed' ? ('Fixed ₹' + Number(row.marketing_commission_rate || 0).toLocaleString()) : (Number(row.marketing_commission_rate || 0) + '% of Unit Sale')"></span>
                                         </div>
                                         <div>
                                             <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Related Unit Sale</span>
                                             <span class="text-xs font-mono font-bold text-slate-700 mt-0.5 block" x-text="'₹' + Number(row.sale_amount || 0).toLocaleString()"></span>
                                         </div>
                                         <div>
                                             <span class="text-[9px] font-bold text-amber-800 uppercase tracking-wider block">🔒 Locked Commission</span>
                                             <span class="text-xs font-mono font-extrabold text-amber-900 mt-0.5 block" x-text="'₹' + Number(row.marketing_commission_amount || 0).toLocaleString()"></span>
                                         </div>
                                     </div>
                                </div>
                            </template>
                        </div>
                    </div>
                    {{-- ── Custom Alterations / Extra Work (edit) ── --}}
                    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span>🛠️ Custom Alterations / Extra Work</span>
                            </p>
                            <button type="button" @click="addExtraWorkRow('edit')" x-show="!isEditFinanciallyRestricted"
                                    class="px-2.5 py-1 bg-primary hover:bg-primary-700 text-white font-bold rounded-lg text-[10px] uppercase tracking-wider transition shadow-sm">
                                + Add Extra Work
                            </button>
                        </div>
                        <div class="space-y-4">
                            <template x-for="(row, index) in forms.edit.extra_works" :key="index">
                                <div class="p-4 bg-slate-50/50 border border-slate-200/60 rounded-xl space-y-3 relative">
                                    <button type="button" @click="removeExtraWorkRow(index, 'edit')" x-show="!isEditFinanciallyRestricted"
                                            class="absolute top-2 right-2 text-rose-500 hover:text-rose-700 font-bold text-[10px] uppercase tracking-wider">✕ Remove</button>
                                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-start">
                                        <div class="space-y-1.5 sm:col-span-2">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Description / Work Details *</label>
                                            <input type="text" x-model="row.description" :disabled="isEditFinanciallyRestricted" placeholder="e.g. Flooring Upgrade, Custom Fittings"
                                                   class="w-full px-2.5 py-1.5 bg-white border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                        </div>
                                        <div class="space-y-1.5">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Amount (₹) *</label>
                                            <input type="number" step="0.01" x-model="row.amount" @input="recalculateExtraWorkRowGst(index, 'edit')" :disabled="isEditFinanciallyRestricted" placeholder="Enter amount"
                                                   class="w-full px-2.5 py-1.5 bg-white border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary rounded-xl text-xs focus:outline-none transition-all font-mono shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                        </div>
                                        <div class="space-y-1.5">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">GST Type</label>
                                            <select x-model="row.gst_type" @change="recalculateExtraWorkRowGst(index, 'edit')" :disabled="isEditFinanciallyRestricted"
                                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                                <option value="none">None</option>
                                                <option value="exclusive">Exclusive</option>
                                                <option value="inclusive">Inclusive</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end pt-2 border-t border-slate-200/50">
                                        <div class="space-y-1.5 sm:col-span-1" x-show="row.gst_type !== 'none'">
                                            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">GST (%)</label>
                                            <input type="number" step="0.01" x-model="row.gst_percentage" @input="recalculateExtraWorkRowGst(index, 'edit')" :disabled="isEditFinanciallyRestricted" placeholder="18"
                                                   class="w-full px-2.5 py-1.5 bg-white border border-slate-250 focus:ring-2 focus:ring-primary/20 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                        </div>
                                        <div class="space-y-1.5 sm:col-span-1" x-show="row.gst_type !== 'none'">
                                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block font-bold text-emerald-800">GST Amount</p>
                                            <p class="font-bold text-slate-900 leading-9 font-mono text-xs" x-text="'₹' + Number(row.gst_amount || 0).toLocaleString()"></p>
                                        </div>
                                        <div class="space-y-1 ml-auto text-right" :class="row.gst_type !== 'none' ? 'sm:col-span-2' : 'sm:col-span-4'">
                                            <p class="text-xs font-bold text-emerald-800 uppercase tracking-wider block">Total Payable</p>
                                            <p class="font-black text-emerald-800 text-lg sm:text-xl font-mono pt-0.5" x-text="'₹' + Number(row.line_total || 0).toLocaleString()"></p>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                    {{-- ── Section 3 — Pricing & Contract Totals Summary ── --}}
                    <div class="bg-gradient-to-br from-slate-900 via-slate-850 to-slate-800 border border-slate-800 rounded-xl p-5 relative overflow-hidden shadow-md space-y-3">
                        <div class="absolute -top-12 -left-12 w-32 h-32 bg-[#09876B]/10 rounded-full blur-2xl pointer-events-none"></div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-center text-white relative z-10">
                            <div class="border-b md:border-b-0 md:border-r border-slate-700/50 pb-3 md:pb-0 md:pr-4">
                                <span class="text-[9px] text-slate-400 font-bold uppercase tracking-wider">Total Sale Amount</span>
                                <span class="font-extrabold text-white text-base mt-1 block font-mono" x-text="'₹' + Number(forms.edit.base_amount || 0).toLocaleString()"></span>
                            </div>
                            <div class="border-b md:border-b-0 md:border-r border-slate-700/50 pb-3 md:pb-0 md:pr-4">
                                <span class="text-[9px] text-slate-400 font-bold uppercase tracking-wider">Total GST Amount</span>
                                <span class="font-extrabold text-white text-base mt-1 block font-mono" x-text="'₹' + Number(forms.edit.gst_amount || 0).toLocaleString()"></span>
                            </div>
                            <div>
                                <span class="text-[9px] text-slate-400 font-bold uppercase tracking-wider">Total Contract Value</span>
                                <span class="font-extrabold text-[#d9bf3b] text-lg mt-1 block font-mono" x-text="'₹' + Number(forms.edit.total_amount || 0).toLocaleString()"></span>
                            </div>
                        </div>
                        <template x-if="forms.edit.total_amount && parseFloat(forms.edit.total_amount) > 0">
                            <div class="relative z-10 pt-2.5 border-t border-slate-700/60 text-center">
                                <span class="text-xs font-bold text-slate-200 capitalize tracking-wide ml-1" x-text="numberToWords(forms.edit.total_amount)"></span>
                            </div>
                        </template>
                    </div>
                    {{-- ── Section 3 — Broker / Commission ── --}}
                    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                        <label class="flex items-center gap-2 border-b border-slate-100 pb-2" :class="isEditFinanciallyRestricted ? 'cursor-not-allowed opacity-75' : 'cursor-pointer'">
                            <input type="checkbox" x-model="forms.edit.broker_involved" :disabled="isEditFinanciallyRestricted" class="rounded text-primary focus:ring-primary/20 disabled:cursor-not-allowed">
                            <span class="text-[10px] font-bold text-slate-800 uppercase tracking-widest flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                <span>💼 Broker / Commission Details</span>
                            </span>
                        </label>
                        <div x-show="forms.edit.broker_involved" class="space-y-4" x-transition>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-start">
                                <div class="space-y-1.5">
                                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Broker</label>
                                    <div class="flex gap-2">
                                        <select x-model="forms.edit.broker_id" @change="onBrokerSelect('edit')" :disabled="isEditFinanciallyRestricted"
                                                class="flex-1 min-w-0 w-full h-9 px-3 py-1.5 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                            <option value="">— Select Broker —</option>
                                            <template x-for="b in brokerList" :key="b.id">
                                                <option :value="b.id" x-text="b.name"></option>
                                            </template>
                                        </select>
                                        <button type="button" @click="openQuickAddBroker('edit')" x-show="!isEditFinanciallyRestricted"
                                                title="Quick Add Broker"
                                                class="flex-shrink-0 w-9 h-9 flex items-center justify-center border border-slate-300 rounded-xl text-slate-500 hover:border-primary hover:text-primary hover:bg-primary/5 transition shadow-xs">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                        </button>
                                    </div>
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Brokerage Type</label>
                                    <div class="flex items-center gap-4 h-9 px-3 bg-slate-50 border border-slate-250 rounded-xl shadow-sm">
                                        <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-700" :class="isEditFinanciallyRestricted ? 'cursor-not-allowed opacity-70' : 'cursor-pointer'">
                                            <input type="radio" value="percentage" x-model="forms.edit.brokerage_type" @change="onBrokerageTypeChange('edit')" :disabled="isEditFinanciallyRestricted" class="text-primary focus:ring-primary/20">
                                            <span>Percentage (%)</span>
                                        </label>
                                        <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-700" :class="isEditFinanciallyRestricted ? 'cursor-not-allowed opacity-70' : 'cursor-pointer'">
                                            <input type="radio" value="fixed" x-model="forms.edit.brokerage_type" @change="onBrokerageTypeChange('edit')" :disabled="isEditFinanciallyRestricted" class="text-primary focus:ring-primary/20">
                                            <span>Fixed (₹)</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Brokerage Value</label>
                                    <input type="number" step="any" min="0" :max="forms.edit.brokerage_type === 'percentage' ? 100 : null" x-model="forms.edit.brokerage_value" @input="recalculateBrokerage('edit')" :disabled="isEditFinanciallyRestricted"
                                           :placeholder="forms.edit.brokerage_type === 'fixed' ? 'Enter fixed amount (₹)' : 'e.g. 2 for 2%'"
                                           class="w-full h-9 px-3 py-1.5 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all font-mono shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                </div>
                                <div class="space-y-1.5">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Brokerage Amount</p>
                                    <div class="w-full h-9 px-3 bg-slate-100/90 border border-slate-250 rounded-xl font-bold text-slate-900 font-mono text-xs flex items-center shadow-sm" x-text="'₹' + Number(forms.edit.brokerage_amount || 0).toLocaleString()"></div>
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Brokerage Status</label>
                                    <select x-model="forms.edit.brokerage_status" :disabled="isEditFinanciallyRestricted"
                                            class="w-full h-9 px-3 py-1.5 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                        <option value="pending">Pending</option>
                                        <option value="partial">Partial</option>
                                        <option value="payable">Payable</option>
                                        <option value="paid">Paid</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    {{-- ── Section 3B — Internal Marketing Staff Commission (Locked, Separate from Broker) ── --}}
                    <div class="bg-white p-5 rounded-xl border border-amber-200/90 shadow-sm space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-100 pb-2">
                            <span class="text-[10px] font-bold text-slate-800 uppercase tracking-widest flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span>🧑‍💼 Internal Marketing Staff Commission</span>
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-200 text-[9px] font-extrabold uppercase tracking-wider">🔒 Locked Upon Booking</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4" x-show="Number(forms.edit.marketing_commission_amount || 0) > 0 || forms.edit.marketing_employee_id">
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Primary Marketing Staff</span>
                                <span class="text-xs font-extrabold text-slate-800 mt-1 block" x-text="activeSale.marketing_employee ? activeSale.marketing_employee.name : (forms.edit.marketing_employee_id ? getMarketingStaffLabel(forms.edit.marketing_employee_id) : 'Multiple / Per Unit')"></span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Rule</span>
                                <span class="text-xs font-bold text-slate-700 mt-1 block" x-text="forms.edit.marketing_commission_type ? (forms.edit.marketing_commission_type === 'fixed' ? ('Fixed ₹' + Number(forms.edit.marketing_commission_rate || 0).toLocaleString()) : (Number(forms.edit.marketing_commission_rate || 0) + '% of Unit Sale')) : 'Per Booked Unit'"></span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-amber-800 uppercase tracking-wider block">Total Locked Staff Commission</span>
                                <span class="text-sm font-mono font-black text-amber-900 mt-1 block" x-text="'₹' + Number(forms.edit.marketing_commission_amount || 0).toLocaleString()"></span>
                            </div>
                        </div>
                        <div x-show="!(Number(forms.edit.marketing_commission_amount || 0) > 0 || forms.edit.marketing_employee_id)" class="text-[11px] text-slate-400 italic">
                            No internal marketing staff commission locked on this sale.
                        </div>
                    </div>
                    {{-- ── Section 4 — Dates ── --}}
                    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2 flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>📅 Agreement & Registration Dates</span>
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Agreement / Sale Date *</label>
                                <input type="date" x-model="forms.edit.sale_date" :disabled="isEditFinanciallyRestricted"
                                       class="w-full px-3 py-2 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Registration Date</label>
                                <input type="date" x-model="forms.edit.registration_date"
                                       class="w-full px-3 py-2 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm">
                            </div>
                        </div>
                    </div>
                    {{-- ── Section 5 — Initial Payment ── --}}
                    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2 flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>💼 Initial Payment Details</span>
                        </p>
                        
                        <div class="flex flex-col md:flex-row gap-5 items-start bg-slate-50/50 border border-slate-200/60 rounded-xl p-4 shadow-sm">
                            <div class="space-y-1.5 flex-1 w-full min-w-0">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Initial Payment Amount & %</label>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <input type="number" step="0.01" min="0" x-model="forms.edit.initial_payment_amount" @input="updateInitialPaymentFromAmount('edit', $event)" :disabled="isEditFinanciallyRestricted" placeholder="Amount (₹)"
                                               :class="{'border-rose-500 ring-2 ring-rose-500/20 text-rose-700 bg-rose-50/20': forms.edit.total_amount > 0 && (parseFloat(forms.edit.initial_payment_amount) || 0) > parseFloat(forms.edit.total_amount)}"
                                               class="w-full px-3 py-2 bg-white border border-slate-200 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm font-mono disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                    </div>
                                    <div>
                                        <input type="number" step="0.01" min="0" max="100" x-model="forms.edit.initial_payment_percentage" @input="updateInitialPaymentFromPercentage('edit', $event)" :disabled="isEditFinanciallyRestricted" placeholder="Percentage (%)"
                                               :class="{'border-rose-500 ring-2 ring-rose-500/20 text-rose-700 bg-rose-50/20': (parseFloat(forms.edit.initial_payment_percentage) || 0) > 100}"
                                               class="w-full px-3 py-2 bg-white border border-slate-200 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm font-mono disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                    </div>
                                </div>
                                <p x-show="!((parseFloat(forms.edit.total_amount) > 0 && (parseFloat(forms.edit.initial_payment_amount) || 0) > parseFloat(forms.edit.total_amount)) || (parseFloat(forms.edit.initial_payment_percentage) || 0) > 100)"
                                   class="text-[9px] text-slate-400 font-medium">Enter amount or percentage (0 if none)</p>
                                <p x-show="(parseFloat(forms.edit.total_amount) > 0 && (parseFloat(forms.edit.initial_payment_amount) || 0) > parseFloat(forms.edit.total_amount)) || (parseFloat(forms.edit.initial_payment_percentage) || 0) > 100"
                                   class="text-[10px] font-semibold text-rose-600 mt-1 flex items-center gap-1" x-cloak>
                                    <svg class="w-3.5 h-3.5 flex-shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Initial payment cannot exceed Total Contract Value. Please enter a lesser amount.</span>
                                </p>
                            </div>
                            <div class="space-y-1.5 w-full md:w-40">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Payment Mode</label>
                                <select x-model="forms.edit.payment_mode" :disabled="isEditFinanciallyRestricted"
                                        class="w-full px-3 py-2 bg-white border border-slate-200 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                    @if(isset($paymentModes) && count($paymentModes) > 0)
                                        @foreach($paymentModes as $pm)
                                            <option value="{{ $pm->name }}">{{ $pm->name }}</option>
                                        @endforeach
                                    @else
                                        <option value="Cash">Cash</option>
                                        <option value="Bank Transfer">Bank Transfer</option>
                                        <option value="Cheque">Cheque</option>
                                        <option value="UPI">UPI</option>
                                        <option value="Credit Card">Credit Card</option>
                                    @endif
                                </select>
                            </div>
                            <div class="space-y-1.5 w-full md:w-40 shrink-0">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Payment Date</label>
                                <input type="date" x-model="forms.edit.initial_payment_date" :disabled="isEditFinanciallyRestricted"
                                       class="w-full px-3 py-2 bg-white border border-slate-200 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                            </div>
                        </div>

                        <div x-show="['Bank Transfer', 'Cheque', 'UPI'].includes(forms.edit.payment_mode)" class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-3 bg-slate-50/50 border border-slate-200/60 rounded-xl p-4 shadow-sm" x-transition>
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block" x-text="forms.edit.payment_mode === 'UPI' ? 'UPI Number / Transaction ID' : 'Reference / Cheque No'"></label>
                                <input type="text" x-model="forms.edit.reference_no" :disabled="isEditFinanciallyRestricted" :placeholder="forms.edit.payment_mode === 'UPI' ? 'Enter UPI Number or Ref ID' : 'e.g. UTR / Cheque number'"
                                       class="w-full px-3 py-2 bg-white border border-slate-200 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Bank Name</label>
                                <select x-model="forms.edit.bank_id" :disabled="isEditFinanciallyRestricted"
                                        class="w-full px-3 py-2 bg-white border border-slate-200 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                    <option value="">Select Bank Account</option>
                                    <template x-for="bank in bankAccountsList" :key="bank.id">
                                        <option :value="bank.id" x-text="bank.name"></option>
                                    </template>
                                </select>
                            </div>
                        </div>
                    </div>
                    {{-- ── Section 6 — Balance & Payment Plan ── --}}
                    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2 flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            <span>📊 Balance & Payment Plan</span>
                        </p>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="bg-slate-55/30 border border-slate-200/85 rounded-xl p-4 flex flex-col justify-center shadow-inner">
                                <span class="text-[9px] text-slate-400 font-bold uppercase tracking-wider">Remaining Balance</span>
                                <span class="text-xl font-extrabold text-primary mt-1 block font-mono" x-text="'₹' + Number(forms.edit.remaining_balance || 0).toLocaleString()"></span>
                            </div>
                            <div class="space-y-3 md:col-span-2">
                                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Payment Plan</label>
                                <div class="flex items-center gap-4 h-9">
                                    <label class="flex items-center gap-1.5 text-xs font-semibold" :class="isEditFinanciallyRestricted ? 'cursor-not-allowed opacity-70' : 'cursor-pointer'">
                                        <input type="radio" value="lump_sum" x-model="forms.edit.payment_plan" :disabled="isEditFinanciallyRestricted" class="text-primary focus:ring-primary/20">
                                        <span>Lump Sum (Full payment)</span>
                                    </label>
                                    <label class="flex items-center gap-1.5 text-xs font-semibold" :class="isEditFinanciallyRestricted ? 'cursor-not-allowed opacity-70' : 'cursor-pointer'">
                                        <input type="radio" value="emi" x-model="forms.edit.payment_plan" :disabled="isEditFinanciallyRestricted" class="text-primary focus:ring-primary/20">
                                        <span>EMI / Installment Plan</span>
                                    </label>
                                </div>
                                <div x-show="forms.edit.payment_plan === 'emi'" class="mt-4 space-y-4" x-transition>
                                    {{-- Equal Installments Fields --}}
                                    <div class="grid grid-cols-3 gap-3 border border-slate-200/60 p-3 rounded-xl bg-slate-50/50">
                                        <div class="space-y-1">
                                            <label class="text-[9px] font-bold text-slate-400 uppercase block">No. of Installments</label>
                                            <input type="number" x-model="forms.edit.emi_installment_count" :disabled="isEditFinanciallyRestricted" min="1" placeholder="e.g. 12"
                                                   class="w-full px-2.5 py-1.5 bg-white border border-slate-250 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[9px] font-bold text-slate-400 uppercase block">Frequency</label>
                                            <select x-model="forms.edit.emi_frequency" :disabled="isEditFinanciallyRestricted"
                                                    class="w-full px-2.5 py-1.5 bg-white border border-slate-250 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                                <option value="monthly">Monthly</option>
                                            </select>
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[9px] font-bold text-slate-400 uppercase block">First Installment Date</label>
                                            <input type="date" x-model="forms.edit.first_installment_date" :disabled="isEditFinanciallyRestricted"
                                                   class="w-full px-2.5 py-1.5 bg-white border border-slate-250 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary shadow-sm disabled:bg-slate-100 disabled:text-slate-500 disabled:cursor-not-allowed">
                                        </div>
                                    </div>
                                    {{-- Live Preview Block --}}
                                    <div class="bg-indigo-50/30 border border-indigo-100/50 rounded-xl p-3 space-y-2">
                                        <p class="text-[9px] font-bold text-indigo-800 uppercase tracking-widest">📝 Live Schedule Preview</p>
                                        <div class="max-h-48 overflow-y-auto space-y-1.5 pr-1 text-[11px] font-semibold text-slate-700">
                                            <template x-for="(preview, pIdx) in getEmiPreview('edit')" :key="pIdx">
                                                <div class="flex justify-between items-center py-1 border-b border-indigo-100/30">
                                                    <span x-text="preview.label"></span>
                                                    <div class="flex gap-4">
                                                        <span class="text-slate-400 font-mono text-[10px]" x-text="preview.due_date"></span>
                                                        <span class="font-bold text-indigo-700 font-mono" x-text="'₹' + Number(preview.amount).toLocaleString()"></span>
                                                    </div>
                                                </div>
                                            </template>
                                            <template x-if="getEmiPreview('edit').length === 0">
                                                <p class="text-[10px] text-slate-455 italic py-1 text-center">No schedule preview available. Fill EMI parameters.</p>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    {{-- ── Section 7 — Final Discount ── --}}
                    <div class="bg-white p-5 rounded-xl border border-rose-200/80 shadow-sm space-y-4">
                        <p class="text-[10px] font-bold text-rose-750 uppercase tracking-widest border-b border-rose-100 pb-2 flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                            <span>🏷️ Final Discount (Applied to Total Contract Value)</span>
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-start">
                            {{-- Discount Amount Input --}}
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Discount Amount (₹)</label>
                                <input type="number" step="0.01" min="0" x-model="forms.edit.final_discount" :disabled="isEditFinanciallyRestricted"
                                       @input="recalculateAllTotals('edit')"
                                       @focus="if(parseFloat(forms.edit.final_discount) === 0 || forms.edit.final_discount === '0' || !forms.edit.final_discount) forms.edit.final_discount = ''"
                                       @blur="if(forms.edit.final_discount === '' || forms.edit.final_discount === null || forms.edit.final_discount === undefined) { forms.edit.final_discount = 0; recalculateAllTotals('edit'); }"
                                       placeholder="e.g. 50000"
                                       class="w-full h-9 px-3 py-1.5 bg-rose-50/50 border border-rose-200 focus:bg-white focus:ring-4 focus:ring-rose-400/10 focus:border-rose-400 rounded-xl text-xs focus:outline-none transition-all font-mono shadow-sm disabled:bg-slate-100 disabled:border-slate-200 disabled:text-slate-500 disabled:cursor-not-allowed">
                                <template x-if="parseFloat(forms.edit.final_discount) > 0">
                                    <div class="amount-in-words-label text-[10px] text-amber-800 font-extrabold capitalize mt-1.5 px-2.5 py-1 rounded-lg bg-amber-50/90 border border-amber-200/80 tracking-wide transition-all leading-snug break-words block w-full shadow-xs" x-text="numberToWords(forms.edit.final_discount)"></div>
                                </template>
                                <template x-if="!(parseFloat(forms.edit.final_discount) > 0)">
                                    <p class="text-[9px] text-slate-400">Enter 0 for no discount</p>
                                </template>
                            </div>
                            {{-- Gross Contract Value --}}
                            <div class="space-y-1.5">
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Gross Contract Value</p>
                                <div class="w-full h-9 px-3 bg-slate-100/90 border border-slate-250 rounded-xl font-bold text-slate-700 font-mono text-xs flex items-center shadow-sm" x-text="'₹' + Number(forms.edit.total_amount || 0).toLocaleString()"></div>
                                <template x-if="parseFloat(forms.edit.total_amount) > 0">
                                    <div class="amount-in-words-label text-[10px] text-amber-800 font-extrabold capitalize mt-1.5 px-2.5 py-1 rounded-lg bg-amber-50/90 border border-amber-200/80 tracking-wide transition-all leading-snug break-words block w-full shadow-xs" x-text="numberToWords(forms.edit.total_amount)"></div>
                                </template>
                            </div>
                            {{-- Final Contract Value (After Discount) --}}
                            <div class="space-y-1.5">
                                <p class="text-[10px] font-black text-rose-600 uppercase tracking-wider">Final Contract Value (After Discount)</p>
                                <div class="w-full h-9 px-3 bg-amber-50 border border-amber-300 rounded-xl font-black text-amber-700 font-mono text-xs flex items-center shadow-sm" x-text="'₹' + Number(forms.edit.total_contract_value || 0).toLocaleString()"></div>
                                <template x-if="parseFloat(forms.edit.total_contract_value) > 0">
                                    <div class="amount-in-words-label text-[10px] text-amber-800 font-extrabold capitalize mt-1.5 px-2.5 py-1 rounded-lg bg-amber-50/90 border border-amber-200/80 tracking-wide transition-all leading-snug break-words block w-full shadow-xs" x-text="numberToWords(forms.edit.total_contract_value)"></div>
                                </template>
                            </div>
                        </div>
                    </div>
                    {{-- ── Section 8 — Remarks ── --}}
                    <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2 flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                            <span>💬 Remarks / Notes</span>
                        </p>
                        <textarea x-model="forms.edit.notes" rows="3" placeholder="Optional remarks or notes..."
                                  class="w-full px-3 py-2 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-primary/10 focus:border-primary rounded-xl text-xs focus:outline-none transition-all resize-none shadow-sm"></textarea>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50">
                    <div class="text-[11px] font-semibold text-rose-700" x-show="isEditFinanciallyRestricted" x-cloak>
                        🔒 Unit & amount fields locked (<span x-text="activeSale.edit_restriction?.unit_label || 'Unit'"></span>) — only Registration Date & Notes can be updated.
                    </div>
                    <div class="flex items-center justify-end gap-2 ml-auto">
                        <button type="button" @click="closeEditModal()" class="px-4 py-2 border border-slate-250 hover:bg-slate-100 text-slate-650 text-xs font-bold rounded-xl transition uppercase tracking-wider">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#a38c29] hover:bg-[#8e7a23] text-white text-xs font-bold shadow-md shadow-[#a38c29]/20 uppercase transition tracking-wider">Save Changes</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    {{-- ═══════════════════════════════════════════
         VIEW SALE MODAL (read-only)
    ═══════════════════════════════════════════ --}}
    <div x-show="modals.view.open" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-none" style="display: none;" x-transition.opacity>
        <div class="w-full max-w-4xl bg-white rounded-2xl shadow-2xl overflow-hidden animate-fade-in-up" @click.away="closeViewModal()">
            {{-- Header --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 px-6 py-6 border-b border-primary-500/10">
                <div class="absolute -top-12 -right-12 w-48 h-48 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                            <span class="px-2 py-0.5 rounded bg-[#a38c29]/20 text-[#d9bf3b] text-[9px] font-bold uppercase tracking-widest whitespace-nowrap">Agreement Details</span>
                            <span class="badge-pill text-[9px] whitespace-nowrap" :class="getStatusBadgeClass(activeSale.status)" x-text="activeSale.status"></span>
                        </div>
                        <h2 class="text-xl font-extrabold text-white tracking-tight truncate break-all" x-text="activeSale.sale_number"></h2>
                    </div>
                    <button @click="closeViewModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0">✕</button>
                </div>
            </div>
            {{-- Scrollable Container --}}
            <div class="p-6 space-y-6 max-h-[70vh] overflow-y-auto font-sans text-xs bg-slate-50/50">
                {{-- Row 1: Sale Profile --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    {{-- Project Card --}}
                    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm flex gap-3">
                        <div class="w-8 h-8 rounded-lg bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5"/></svg>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Project Name</span>
                            <strong class="text-slate-800 text-xs block mt-1" x-text="activeSale.project ? activeSale.project.name : '—'"></strong>
                        </div>
                    </div>
                    {{-- Unit Card --}}
                    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm flex gap-3">
                        <div class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600 flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Unit & Floor</span>
                            <strong class="text-slate-800 text-xs block mt-1" x-text="activeSale.sale_units && activeSale.sale_units.length ? activeSale.sale_units.map(su => su.unit ? su.unit.door_no : '').join(', ') : (activeSale.unit ? activeSale.unit.door_no + ' — ' + (activeSale.unit.floor ? activeSale.unit.floor.name : '') : '—')"></strong>
                        </div>
                    </div>
                    {{-- Customer Card --}}
                    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm flex gap-3">
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 flex items-center justify-center text-emerald-600 flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                        <div class="overflow-hidden">
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Customer Details</span>
                            <strong class="text-slate-800 text-xs block mt-1 truncate" x-text="activeSale.customer ? activeSale.customer.name : '—'"></strong>
                            <span class="text-slate-450 text-[10px] block mt-0.5 truncate" x-text="activeSale.customer ? activeSale.customer.phone : ''"></span>
                        </div>
                    </div>
                </div>
                {{-- Multi Unit Details Table --}}
                <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-3" x-show="activeSale.sale_units && activeSale.sale_units.length > 0">
                    <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2">🏢 Booked Inventory / Units</p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-[11px] border-collapse min-w-[500px]">
                            <thead>
                                <tr class="border-b border-slate-200 text-slate-400 font-bold uppercase tracking-wider text-[9px]">
                                    <th class="py-2 px-2">Unit</th>
                                    <th class="py-2 px-2">Floor</th>
                                    <th class="py-2 px-2">Area (Sq.Ft)</th>
                                    <th class="py-2 px-2">Rate/Sq.Ft</th>
                                    <th class="py-2 px-2">GST</th>
                                    <th class="py-2 px-2 text-right">Line Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                                <template x-for="su in activeSale.sale_units" :key="su.id">
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <td class="py-2 px-2 font-bold text-indigo-700" x-text="su.unit ? su.unit.door_no : '—'"></td>
                                        <td class="py-2 px-2" x-text="su.unit && su.unit.floor ? su.unit.floor.name : '—'"></td>
                                        <td class="py-2 px-2 font-mono" x-text="Number(su.area_sqft).toLocaleString()"></td>
                                        <td class="py-2 px-2 font-mono"><span class="inline-block cursor-help" :data-amt-words="su.rate_per_sqft" x-text="'₹' + Number(su.rate_per_sqft).toLocaleString()"></span></td>
                                        <td class="py-2 px-2 whitespace-nowrap"><span :class="su.gst_type !== 'none' && su.gst_amount > 0 ? 'inline-block cursor-help' : ''" :data-amt-words="su.gst_type !== 'none' && su.gst_amount > 0 ? su.gst_amount : ''" x-text="su.gst_type !== 'none' ? '₹' + Number(su.gst_amount).toLocaleString() + ' (' + su.gst_type + ')' : 'None'"></span></td>
                                        <td class="py-2 px-2 text-right font-mono text-slate-900"><span class="inline-block cursor-help" :data-amt-words="su.line_total" x-text="'₹' + Number(su.line_total).toLocaleString()"></span></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
                {{-- Row 1.5: Extra Works Details --}}
                <template x-if="activeSale.extra_works && activeSale.extra_works.length > 0">
                    <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
                        <div class="p-4 border-b border-slate-100 bg-slate-55/30">
                            <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest">🛠️ Custom Alterations / Extra Work Details</p>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead>
                                    <tr class="bg-slate-50/50 text-[9px] font-bold text-slate-455 uppercase tracking-wider border-b border-slate-100">
                                        <th class="px-4 py-3">Description</th>
                                        <th class="px-4 py-3 text-right">Amount</th>
                                        <th class="px-4 py-3">GST Type</th>
                                        <th class="px-4 py-3">GST (%)</th>
                                        <th class="px-4 py-3 text-right">GST Amount</th>
                                        <th class="px-4 py-3 text-right font-bold text-emerald-800">Total Payable</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                                    <template x-for="ew in activeSale.extra_works" :key="ew.id">
                                        <tr class="hover:bg-slate-55/40 transition-colors">
                                            <td class="px-4 py-3 font-bold text-slate-900" x-text="ew.description"></td>
                                            <td class="px-4 py-3 text-right font-mono"><span class="inline-block cursor-help" :data-amt-words="ew.amount" x-text="'₹' + Number(ew.amount).toLocaleString()"></span></td>
                                            <td class="px-4 py-3 uppercase" x-text="ew.gst_type"></td>
                                            <td class="px-4 py-3" x-text="ew.gst_percentage + '%'"></td>
                                            <td class="px-4 py-3 text-right font-mono"><span :class="ew.gst_amount > 0 ? 'inline-block cursor-help' : ''" :data-amt-words="ew.gst_amount > 0 ? ew.gst_amount : ''" x-text="'₹' + Number(ew.gst_amount).toLocaleString()"></span></td>
                                            <td class="px-4 py-3 text-right font-mono text-emerald-800 font-bold"><span class="inline-block cursor-help" :data-amt-words="ew.line_total" x-text="'₹' + Number(ew.line_total).toLocaleString()"></span></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>
                {{-- Row 2: Financial Summary Card --}}
                <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                    <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2">💰 Pricing & GST Breakdown</p>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Agreed Rate / Sqft</span>
                            <span class="font-extrabold text-slate-850 text-sm mt-1 inline-block font-mono" :class="activeSale.rate_per_sqft > 0 ? 'cursor-help' : ''" :data-amt-words="activeSale.rate_per_sqft > 0 ? activeSale.rate_per_sqft : ''" x-text="activeSale.rate_per_sqft > 0 ? '₹' + Number(activeSale.rate_per_sqft).toLocaleString() : '₹0 (Flat Price)'"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Total Base Amount</span>
                            <span class="font-bold text-slate-800 text-sm mt-1 inline-block font-mono" :class="activeSale.base_amount ? 'cursor-help' : ''" :data-amt-words="activeSale.base_amount || ''" x-text="activeSale.base_amount ? '₹' + Number(activeSale.base_amount).toLocaleString() : '—'"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Total GST Amount</span>
                            <span class="font-bold text-slate-800 text-sm mt-1 inline-block" :class="activeSale.gst_amount > 0 ? 'cursor-help' : ''" :data-amt-words="activeSale.gst_amount > 0 ? activeSale.gst_amount : ''" x-text="activeSale.gst_amount > 0 ? '₹' + Number(activeSale.gst_amount || 0).toLocaleString() : 'None / Excluded'"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Total Contract Value</span>
                            <span class="font-extrabold text-[#a38c29] text-base mt-1 inline-block font-mono cursor-help" :data-amt-words="activeSale.total_amount || 0" x-text="'₹' + Number(activeSale.total_amount || 0).toLocaleString()"></span>
                        </div>
                        <template x-if="Number(activeSale.final_discount || 0) > 0">
                            <div>
                                <span class="text-[9px] text-rose-500 font-bold uppercase block tracking-wider">Final Discount</span>
                                <span class="font-extrabold text-rose-600 text-sm mt-1 inline-block font-mono cursor-help" :data-amt-words="activeSale.final_discount || 0" x-text="'−₹' + Number(activeSale.final_discount || 0).toLocaleString()"></span>
                            </div>
                        </template>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 pt-4 border-t border-slate-100 bg-slate-50/50 -mx-5 -mb-5 p-5 rounded-b-xl">
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Agreement Date</span>
                            <span class="font-bold text-slate-800 mt-1 block" x-text="formatDate(activeSale.sale_date)"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Registration Date</span>
                            <span class="font-bold text-slate-800 mt-1 block" x-text="formatDate(activeSale.registration_date)"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Selected Plan</span>
                            <span class="font-extrabold text-indigo-600 mt-1 block uppercase" x-text="activeSale.payment_plan === 'emi' ? 'EMI (' + (activeSale.emi_installment_count || 12) + '-Mo ' + (activeSale.emi_frequency || 'Monthly') + ')' : 'Lump Sum'"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-455 font-bold uppercase block tracking-wider">Remaining Balance</span>
                            <span class="font-extrabold text-sm mt-1 inline-block font-mono cursor-help" :class="activeSale.remaining_balance > 0 ? 'text-rose-600' : 'text-emerald-700'" :data-amt-words="activeSale.remaining_balance ?? 0" x-text="'₹' + Number(activeSale.remaining_balance || 0).toLocaleString()"></span>
                        </div>
                    </div>
                </div>
                {{-- Row 3: Receipts Ledger --}}
                <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-55/30">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest">💳 Collection Receipts History</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="bg-slate-50/50 text-[9px] font-bold text-slate-450 uppercase tracking-wider border-b border-slate-100">
                                    <th class="px-4 py-3">Receipt No</th>
                                    <th class="px-4 py-3">Date</th>
                                    <th class="px-4 py-3">Payment Mode</th>
                                    <th class="px-4 py-3 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="r in activeSale.receipts" :key="r.id">
                                    <tr class="hover:bg-slate-50/40 transition-colors">
                                        <td class="px-4 py-3 font-bold text-slate-900" x-text="'REC-' + String(r.id).padStart(5, '0') + (r.reference_no ? ' (' + r.reference_no + ')' : '')"></td>
                                        <td class="px-4 py-3 text-slate-500" x-text="formatDate(r.receipt_date)"></td>
                                        <td class="px-4 py-3 text-slate-500 uppercase" x-text="r.payment_mode"></td>
                                        <td class="px-4 py-3 text-right font-extrabold text-emerald-700 font-mono"><span class="inline-block cursor-help" :data-amt-words="r.amount" x-text="'₹' + Number(r.amount).toLocaleString()"></span></td>
                                    </tr>
                                </template>
                                <template x-if="!activeSale.receipts || activeSale.receipts.length === 0">
                                    <tr>
                                        <td colspan="4" class="px-4 py-6 text-center text-slate-400 italic bg-white">No receipts recorded for this sale.</td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
                {{-- Row 4: Broker details --}}
                <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm">
                    <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2 mb-3">💼 Broker & Commission Details</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4" x-show="activeSale.brokerage">
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Broker Name</span>
                            <span class="font-bold text-slate-800 mt-1 block" x-text="activeSale.broker ? activeSale.broker.name : '—'"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Commission Structure</span>
                            <span class="font-bold text-slate-855 mt-1 block" x-text="activeSale.brokerage ? (activeSale.brokerage.commission_type === 'percentage' ? activeSale.brokerage.commission_percent + '% of Sale Price' : 'Fixed Commission') : '—'"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-455 font-bold uppercase block tracking-wider">Payout Amount / Status</span>
                            <div class="flex items-center gap-1.5 mt-1">
                                <span class="font-extrabold text-slate-900 font-mono" :class="activeSale.brokerage ? 'inline-block cursor-help' : ''" :data-amt-words="activeSale.brokerage ? activeSale.brokerage.commission_amount : ''" x-text="activeSale.brokerage ? '₹' + Number(activeSale.brokerage.commission_amount).toLocaleString() : '—'"></span>
                                <span class="px-2 py-0.5 rounded-full text-[8px] font-bold uppercase tracking-wider inline-block"
                                      :class="activeSale.brokerage && activeSale.brokerage.status === 'paid' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200'"
                                      x-text="activeSale.brokerage ? activeSale.brokerage.status : ''"></span>
                            </div>
                        </div>
                    </div>
                    <div x-show="!activeSale.brokerage" class="text-slate-400 italic text-[11px] py-1">
                        No broker was associated with this transaction (Direct Sale).
                    </div>
                </div>
                {{-- Row 4B: Internal Marketing Staff Commission (Completely Separate from Broker) --}}
                <div class="bg-white p-4 rounded-xl border border-amber-200/80 shadow-sm space-y-3">
                    <div class="flex items-center justify-between border-b border-amber-100 pb-2">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest">🧑‍💼 Internal Marketing Staff & Locked Commission</p>
                        <template x-if="activeSale.marketing_commission_locked">
                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[9px] font-extrabold uppercase tracking-wider">🔒 Locked Upon Booking</span>
                        </template>
                    </div>
                    <template x-if="(activeSale.sale_units && activeSale.sale_units.some(su => su.marketing_employee_id)) || activeSale.marketing_employee_id">
                        <div class="space-y-3">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-[11px] border-collapse">
                                    <thead>
                                        <tr class="border-b border-slate-200 text-[9px] font-bold text-slate-400 uppercase tracking-wider">
                                            <th class="py-1.5 px-2">Unit</th>
                                            <th class="py-1.5 px-2">Marketing Staff</th>
                                            <th class="py-1.5 px-2">Rule</th>
                                            <th class="py-1.5 px-2 text-right">Unit Sale Basis</th>
                                            <th class="py-1.5 px-2 text-right">Locked Commission</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                                        <template x-for="su in (activeSale.sale_units || [])" :key="'view_mkt_' + su.id">
                                            <tr x-show="su.marketing_employee_id">
                                                <td class="py-1.5 px-2 font-bold text-slate-800" x-text="su.unit ? su.unit.door_no : '—'"></td>
                                                <td class="py-1.5 px-2" x-text="su.marketing_employee ? (su.marketing_employee.name + (su.marketing_employee.employee_id ? ' (' + su.marketing_employee.employee_id + ')' : '')) : '—'"></td>
                                                <td class="py-1.5 px-2" x-text="su.marketing_commission_type === 'fixed' ? ('Fixed ₹' + Number(su.marketing_commission_rate || 0).toLocaleString()) : (Number(su.marketing_commission_rate || 0) + '% of Unit Sale')"></td>
                                                <td class="py-1.5 px-2 text-right font-mono" x-text="'₹' + Number(su.base_amount || 0).toLocaleString()"></td>
                                                <td class="py-1.5 px-2 text-right font-mono font-extrabold text-amber-800" x-text="'₹' + Number(su.marketing_commission_amount || 0).toLocaleString()"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                    <tfoot>
                                        <tr class="border-t border-amber-200 bg-amber-50/60 font-extrabold text-slate-900">
                                            <td colspan="4" class="py-2 px-2 text-right text-[10px] uppercase tracking-wider">Total Locked Marketing Commission</td>
                                            <td class="py-2 px-2 text-right font-mono text-amber-900" x-text="'₹' + Number(activeSale.marketing_commission_amount || 0).toLocaleString()"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </template>
                    <div x-show="!(activeSale.sale_units && activeSale.sale_units.some(su => su.marketing_employee_id)) && !activeSale.marketing_employee_id" class="text-slate-400 italic text-[11px] py-1">
                        No internal marketing staff assigned on this booking.
                    </div>
                </div>
                {{-- Row 5: Logs & Remarks --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Transition logs --}}
                    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm space-y-2.5">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2 flex items-center justify-between">
                            <span>📜 Transition History Logs</span>
                            <span class="text-[9px] font-bold text-slate-400 font-mono" x-text="(activeSale.status_logs ? activeSale.status_logs.length : 0) + ' Logs'"></span>
                        </p>
                        <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                            <template x-for="log in activeSale.status_logs" :key="log.id">
                                <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200/60 text-[10px] space-y-1.5" x-data="{ openSnap: false }">
                                    <div class="flex justify-between items-center">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-bold text-slate-800 uppercase tracking-wide" x-text="(log.from_status || 'created') + ' → ' + log.to_status"></span>
                                            <template x-if="log.snapshot_data">
                                                <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 text-[8px] font-extrabold uppercase">Archived Log</span>
                                            </template>
                                        </div>
                                        <span class="text-slate-400 font-mono text-[9px]" x-text="formatDate(log.created_at)"></span>
                                    </div>
                                    <p class="text-slate-600 italic font-sans" x-text="log.reason || 'No narrative provided'"></p>

                                    {{-- Archived Unit Snapshot Viewer --}}
                                    <template x-if="log.snapshot_data">
                                        <div class="mt-2 pt-2 border-t border-slate-200/80">
                                            <button type="button" @click="openSnap = !openSnap"
                                                    class="text-[9px] font-extrabold text-blue-600 hover:text-blue-800 uppercase tracking-wider flex items-center gap-1 cursor-pointer">
                                                <span x-text="openSnap ? 'Hide Archived Unit Log' : '📦 View Archived Unit Log Snapshot'"></span>
                                                <svg class="w-3 h-3 transition-transform" :class="openSnap ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                            </button>

                                            <div x-show="openSnap" class="mt-2 p-2.5 bg-white rounded-lg border border-blue-200 space-y-2 text-[10px] font-sans">
                                                <div class="grid grid-cols-2 gap-2 border-b border-slate-100 pb-1.5">
                                                    <div>
                                                        <span class="text-slate-400 font-bold block text-[8px] uppercase">Old Unit</span>
                                                        <span class="font-extrabold text-slate-800" x-text="log.snapshot_data.old_unit ? log.snapshot_data.old_unit.door_no : 'N/A'"></span>
                                                        <span class="text-slate-500 text-[9px]" x-text="log.snapshot_data.old_unit && log.snapshot_data.old_unit.floor_name ? ' (' + log.snapshot_data.old_unit.floor_name + ')' : ''"></span>
                                                    </div>
                                                    <div>
                                                        <span class="text-slate-400 font-bold block text-[8px] uppercase">Old Sale No</span>
                                                        <span class="font-extrabold text-slate-800 font-mono" x-text="log.snapshot_data.old_sale ? log.snapshot_data.old_sale.sale_number : 'N/A'"></span>
                                                    </div>
                                                </div>

                                                <div class="grid grid-cols-3 gap-1 bg-slate-50 p-1.5 rounded-md text-center font-mono">
                                                    <div>
                                                        <span class="text-[7px] text-slate-400 font-bold uppercase block">Contract Value</span>
                                                        <span class="font-bold text-slate-800" x-text="log.snapshot_data.old_sale ? fmt(log.snapshot_data.old_sale.total_amount) : '₹0'"></span>
                                                    </div>
                                                    <div>
                                                        <span class="text-[7px] text-slate-400 font-bold uppercase block">Total Paid</span>
                                                        <span class="font-bold text-emerald-700" x-text="log.snapshot_data.old_sale ? fmt(log.snapshot_data.old_sale.total_paid) : '₹0'"></span>
                                                    </div>
                                                    <div>
                                                        <span class="text-[7px] text-slate-400 font-bold uppercase block">Balance</span>
                                                        <span class="font-bold text-slate-700" x-text="log.snapshot_data.old_sale ? fmt(log.snapshot_data.old_sale.remaining_balance) : '₹0'"></span>
                                                    </div>
                                                </div>

                                                <div class="flex justify-between items-center text-[9px] text-slate-500 pt-1 font-semibold">
                                                    <span>Receipts Recorded: <strong class="text-slate-800 font-mono" x-text="log.snapshot_data.receipts ? log.snapshot_data.receipts.length : 0"></strong></span>
                                                    <span>EMI Schedule Count: <strong class="text-slate-800 font-mono" x-text="log.snapshot_data.installments ? log.snapshot_data.installments.length : 0"></strong></span>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                            <template x-if="!activeSale.status_logs || activeSale.status_logs.length === 0">
                                <p class="text-xs text-slate-400 italic py-2">No transition history logged for this agreement.</p>
                            </template>
                        </div>
                    </div>
                    {{-- Remarks --}}
                    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm flex flex-col">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2">💬 Agreement Notes & Remarks</p>
                        <div class="flex-1 mt-3">
                            <p class="text-slate-650 font-sans text-xs bg-slate-50 p-3 rounded-lg border border-slate-200/80 h-full min-h-[80px]" x-text="activeSale.notes || 'No remarks recorded for this agreement.'"></p>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Footer --}}
            <div class="px-6 py-4 border-t border-slate-200 flex items-center justify-between bg-slate-50">
                <a :href="'{{ url('/emi-collections/ledger') }}/' + activeSale.id" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition uppercase tracking-wider shadow-md inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>EMI & Collection Ledger</span>
                </a>
                <button @click="closeViewModal()" class="px-4 py-2 bg-primary hover:bg-primary-700 text-white text-xs font-bold rounded-xl transition uppercase tracking-wider shadow-md">Close</button>
            </div>
        </div>
    </div>
    @endif

    </div>

    <div id="salesExcelContainer" class="hidden" style="display: none;">
        @include('partials.sales_excel_table', ['salesList' => $salesList ?? collect(), 'project' => $project ?? null])
    </div>

</div>
{{-- ═══════════════════════════════════════════
     ALPINE.JS LOGIC
═══════════════════════════════════════════ --}}
<script>
function salesApp() {
    return {
        isSaleLocked(sale) {
            if (!sale) return false;
            if (Boolean(sale.is_locked)) return true;
            if (typeof window.isErpDateLocked !== 'function') return false;
            return window.isErpDateLocked(sale.sale_date || sale.agreement_date || sale.created_at, 'financial');
        },
        get isEditFinanciallyRestricted() {
            return Boolean(this.activeSale?.edit_restriction?.is_restricted);
        },
        get editRestrictionMessage() {
            return this.activeSale?.edit_restriction?.message || '';
        },
        originalEditMeta: { registration_date: '', notes: '' },
        async toggleSaleLock(sale) {
            if (!sale || !sale.id) return;
            try {
                const res = await fetch(`{{ url('sales') }}/${sale.id}/toggle-lock`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    }
                });
                const data = await res.json();
                if (!res.ok) {
                    this.showToast(data.message || 'Failed to update sale lock status.', 'error');
                    return;
                }
                if (data.sale) {
                    sale.is_locked = Boolean(data.sale.is_locked);
                    sale.locked_by = data.sale.locked_by ?? null;
                    sale.locked_at = data.sale.locked_at ?? null;
                } else {
                    sale.is_locked = !Boolean(sale.is_locked);
                }
                const msg = data.message || (sale.is_locked ? 'Sale locked.' : 'Sale unlocked.');
                if (window.showSuccessModal) {
                    window.showSuccessModal(
                        sale.is_locked ? 'Sale Locked!' : 'Sale Unlocked!',
                        sale.is_locked ? 'Locked' : 'Unlocked',
                        sale.is_locked ? 'This sale is now locked by Super Admin.' : 'This sale is now unlocked for modifications.',
                        msg
                    );
                } else {
                    this.showToast(msg, 'success');
                }
            } catch (e) {
                this.showToast('Network error while updating sale lock.', 'error');
            }
        },
        exportSalesReport() {
            if (typeof window.exportSalesReport === 'function') {
                window.exportSalesReport();
            }
        },
        exportUnitsExcel() {
            if (typeof window.exportUnitsExcel === 'function') {
                window.exportUnitsExcel();
            }
        },
        exportSalesPdf() {
            const params = new URLSearchParams();
            if (this.filters.search) params.set('search', this.filters.search);
            if (this.filters.project_id) params.set('project_id', this.filters.project_id);
            if (this.filters.status) params.set('status', this.filters.status);
            if (this.filters.financial_year) params.set('financial_year', this.filters.financial_year);
            if (this.filters.date_from) params.set('date_from', this.filters.date_from);
            if (this.filters.date_to) params.set('date_to', this.filters.date_to);
            const qs = params.toString();
            const url = `{{ route('sales.export-pdf') }}` + (qs ? `?${qs}` : '');
            window.open(url, '_blank');
        },
        sales: [],
        existingReferenceNos: [],
        currentPage: 1,
        perPage: 10,
        perPageDropdownOpen: false,
        isLoading: true,
        hasLoaded: false,
        projectDropdownOpen: false,
        statusDropdownOpen: false,
        fyDropdownOpen: false,
        fySearch: '',
        projectsList: @js($projects->map(fn($p) => ['id' => $p->id, 'name' => $p->name])),
        filters: { search: '', project_id: '{{ request('project_id') ?: (($projects->firstWhere('is_active', true) ?? $projects->first())?->id ?? '') }}', status: '', financial_year: '', date_from: '', date_to: '' },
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
        get filteredFinancialYears() {
            if (!this.fySearch || !this.fySearch.trim()) return this.financialYearsList;
            const q = this.fySearch.toLowerCase().trim();
            return this.financialYearsList.filter(fy => 
                fy.label.toLowerCase().includes(q) || 
                fy.value.toLowerCase().includes(q) || 
                (fy.range && fy.range.toLowerCase().includes(q))
            );
        },
        getSelectedFyName() {
            if (!this.filters.financial_year || this.filters.financial_year === 'All') return 'All FY';
            if (this.filters.financial_year === 'Custom') return 'Custom Date';
            const found = this.financialYearsList.find(x => x.value === this.filters.financial_year);
            return found ? found.label : ('FY ' + this.filters.financial_year);
        },
        selectFinancialYear(fyVal) {
            this.filters.financial_year = fyVal;
            this.fyDropdownOpen = false;
            if (fyVal === 'All') {
                this.filters.date_from = '';
                this.filters.date_to = '';
                this.fetchSales();
            } else if (fyVal === 'Custom') {
                const fromEl = document.getElementById('salesDateFromInput');
                if (fromEl) fromEl.focus();
            } else {
                const found = this.financialYearsList.find(x => x.value === fyVal);
                if (found) {
                    this.filters.date_from = found.from;
                    this.filters.date_to = found.to;
                    this.fetchSales();
                }
            }
        },
        submitCustomDates(changedField = null) {
            if (this.filters.date_from && this.filters.date_to && this.filters.date_to < this.filters.date_from) {
                if (changedField === 'from') {
                    this.filters.date_to = this.filters.date_from;
                } else {
                    this.filters.date_to = this.filters.date_from;
                }
                this.showToast('To Date cannot be earlier than From Date. Adjusted to ' + this.filters.date_to + '.', 'warning');
            }
            if (this.filters.date_from && this.filters.date_to) {
                const matched = this.financialYearsList.find(x => x.from === this.filters.date_from && x.to === this.filters.date_to);
                this.filters.financial_year = matched ? matched.value : 'Custom';
            } else if (this.filters.date_from || this.filters.date_to) {
                this.filters.financial_year = 'Custom';
            } else {
                this.filters.financial_year = 'All';
            }
            this.fetchSales();
        },
        get selectedFilterProjectName() {
            if (!this.filters.project_id) return 'All Projects';
            const found = this.projectsList?.find(p => String(p.id) === String(this.filters.project_id));
            return found ? found.name : 'All Projects';
        },
        get selectedFilterStatusName() {
            if (!this.filters.status) return 'All Statuses';
            const map = { active: 'Active', cancelled: 'Cancelled', returned: 'Returned', exchanged: 'Exchanged', resale: 'Resale', inactive: 'Inactive' };
            return map[this.filters.status] || (this.filters.status.charAt(0).toUpperCase() + this.filters.status.slice(1));
        },
        getAddProjectName() {
            if (!this.forms?.add?.project_id) return 'Select Project...';
            const found = (this.projectsList || []).find(p => String(p.id) === String(this.forms.add.project_id));
            return found ? found.name : 'Select Project...';
        },
        getAddBrokerName() {
            if (!this.forms?.add?.broker_id) return '— Select Broker —';
            const found = (this.brokerList || []).find(b => String(b.id) === String(this.forms.add.broker_id));
            return found ? found.name : '— Select Broker —';
        },
        getAddBankName() {
            if (!this.forms?.add?.bank_id) return 'Select Bank Account';
            const found = (this.bankAccountsList || []).find(b => String(b.id) === String(this.forms.add.bank_id));
            return found ? found.name : 'Select Bank Account';
        },
        modals: { add: { open: false }, edit: { open: false }, view: { open: false }, quickCustomer: { open: false }, quickBroker: { open: false } },
        confirmDeleteUnitModal: { open: false, index: null, mode: 'add', doorNo: '', hasEmis: false, hasReceipts: false, isEmiPlan: false },
        confirmDeactivateModal: { open: false, saleId: null, saleNumber: '', doorNo: '', hasEmis: false, hasReceipts: false },
        availableUnits: { add: [], edit: [] },
        selectedUnit: { add: null, edit: null },
        customerList: @js($customers->map(function($c) { return ['id' => $c->id, 'name' => $c->name, 'email' => $c->email, 'phone' => $c->phone]; })),
        brokerList: @js($brokers->map(function($b) { return ['id' => $b->id, 'name' => $b->name, 'default_commission_pct' => $b->default_commission_pct ?? null]; })),
        marketingEmployeesList: @js($marketingEmployees ?? []),
        bankAccountsList: @js($bankAccounts->map(function($ba) { return ['id' => $ba->id, 'name' => $ba->bank_name]; })),
        quickCustomer: { name: '', email: '', phone: '' },
        quickCustomerErrors: {},
        customerSearch: '',
        customerDropdownOpen: false,
        quickBroker: { name: '', default_commission_pct: '2.00' },
        quickBrokerErrors: {},
        quickBrokerMode: 'add',
        forms: {
            add: {
                project_id: '{{ request('project_id') ?: ($projects->first()?->id ?? '') }}', customer_id: '', broker_id: '',
                agreement_date: new Date().toISOString().split('T')[0], registration_date: '',
                gst_amount: 0, base_amount: '', total_amount: '', final_discount: 0,
                broker_involved: false, brokerage_amount: 0, brokerage_status: 'pending',
                brokerage_type: 'percentage', brokerage_value: '',
                marketing_commission_amount: 0,
                initial_payment_amount: 0, initial_payment_percentage: '', payment_mode: 'Cash', reference_no: '', bank_id: '', initial_payment_date: new Date().toISOString().split('T')[0],
                payment_plan: 'lump_sum', emi_type: 'equal', emi_installment_count: 12, emi_frequency: 'monthly', first_installment_date: (() => { const d = new Date(); const day = d.getDate(); d.setMonth(d.getMonth() + 1); if (d.getDate() !== day) d.setDate(0); return d.toISOString().split('T')[0]; })(), milestones: [], remaining_balance: 0,
                notes: '',
                units: [],
                extra_works: []
            },
            edit: {
                project_id: '', sale_amount: '', sale_date: '', gst_type: 'none',
                gst_percentage: '', gst_amount: 0, base_amount: '', total_amount: '', final_discount: 0, notes: '',
                payment_plan: 'lump_sum', emi_installment_count: 12, emi_frequency: 'monthly', first_installment_date: (() => { const d = new Date(); const day = d.getDate(); d.setMonth(d.getMonth() + 1); if (d.getDate() !== day) d.setDate(0); return d.toISOString().split('T')[0]; })(),
                broker_involved: false, brokerage_amount: 0, brokerage_status: 'pending',
                brokerage_type: 'percentage', brokerage_value: '', broker_id: '',
                marketing_employee_id: '', marketing_commission_type: '', marketing_commission_rate: '', marketing_commission_amount: 0, marketing_commission_locked: false,
                units: [],
                extra_works: []
            }
        },
        activeSale: {},
        statusChange: { pending: false, targetStatus: '', reason: '' },
        errors: {},
        toast: { open: false, message: '', type: 'success' },
        // Return & Exchange State
        returnFilters: { search: '', project_id: '{{ request('project_id') ?: (($projects->firstWhere('is_active', true) ?? $projects->first())?->id ?? '') }}', type: '', status: '{{ request('tab') === 'cancellations' ? 'cancelled' : (request('tab') === 'returns' ? 'returned' : '') }}' },
        returnCurrentPage: 1,
        returnPerPage: 10,
        returnPerPageDropdownOpen: false,
        exchangeFilters: { search: '', project_id: '{{ request('project_id') ?: (($projects->firstWhere('is_active', true) ?? $projects->first())?->id ?? '') }}', type: '', status: '' },
        exchangeCurrentPage: 1,
        exchangePerPage: 10,
        exchangePerPageDropdownOpen: false,
        selectedReturnSale: null,
        targetReturnStatus: '',
        selectedExchangeSale: null,
        returnForm: { date: new Date().toISOString().split('T')[0], cancellation_fee: '', additional_refund_amount: '', reason: 'Customer Request', detailed_reason: '', refund_mode: 'Bank Transfer', cheque_number: '', refund_remarks: '', revert_unsold: true },
        returnFormErrors: {},
        exchangeForm: { new_project_id: '{{ request('project_id') ?: (($projects->firstWhere('is_active', true) ?? $projects->first())?->id ?? '') }}', new_unit_type: '', new_unit_id: '', new_unit_value: 0, equity_applied: 0, carry_forward: true, reason: '', payment_plan: 'emi', emi_type: 'equal', emi_installment_count: 12, emi_frequency: 'monthly', first_installment_date: (function() { const d = new Date(); d.setMonth(d.getMonth() + 1); return d.toISOString().split('T')[0]; })(), initial_payment_amount: 0, initial_payment_percentage: '', payment_mode: 'Cash', initial_payment_date: new Date().toISOString().split('T')[0], reference_no: '', bank_id: '' },
        exchangeAvailableUnits: [],
        exchangeUnitTypes: [],
        exchangeSelectedUnit: null,
        openNewReturnModal: false,
        newReturnStep: 1,
        newReturnSaleId: '',
        newReturnSale: null,
        isEditReturn: false,
        isCancellationTab: {{ (request('tab') === 'cancellations' || request('tab') === 'sale-return') ? 'true' : 'false' }},
        openNewExchangeModal: false,
        newExchangeStep: 1,
        newExchangeSaleId: '',
        openViewExchangeModal: false,
        viewExchangeSale: null,
        companyBankAccountsList: @js(($companyBankAccounts ?? \App\Models\CompanyBankAccount::where('status', 'active')->orderBy('bank_name')->get())->map(function($ba) { return ['id' => $ba->id, 'bank_name' => $ba->bank_name, 'account_name' => $ba->account_name, 'account_number' => $ba->account_number, 'account_type' => $ba->account_type, 'ifsc_code' => $ba->ifsc_code, 'current_balance' => (float)($ba->current_balance ?? 0)]; })),
        paymentModesList: @js(($paymentModes ?? \App\Models\PaymentMode::where('status', 'active')->orderBy('name')->get())->map(function($pm) { return ['id' => $pm->id, 'name' => $pm->name]; })),
        openCustomerRefundModal: false,
        refundModalSale: null,
        openRefundLedgerModal: false,
        refundLedgerSaleId: null,
        customerRefundForm: { 
            company_bank_account_id: '', 
            refund_amount: 0, 
            payment_mode: 'Bank Transfer', 
            reference_no: '', 
            refund_date: new Date().toISOString().split('T')[0], 
            remarks: 'Customer refund processed as per cancellation agreement.', 
            is_historical: false 
        },
        customerRefundFormErrors: {},
        isSubmittingRefund: false,
        bankSearch: '',
        bankDropdownOpen: false,
        init() {
            this.fetchSales();
            this.$watch('returnFilters', () => {
                this.returnCurrentPage = 1;
            }, { deep: true });
            this.$watch('exchangeFilters', () => {
                this.exchangeCurrentPage = 1;
            }, { deep: true });
            const urlParams = new URLSearchParams(window.location.search);
            const viewSaleId = urlParams.get('view_sale_id');
            if (viewSaleId) {
                this.openViewModal(viewSaleId);
            }
            const action = urlParams.get('action');
            if (action === 'add') {
                this.openAddModal();
            }
            const autoSaleId = urlParams.get('sale_id');
            if (autoSaleId && urlParams.get('tab') === 'exchange') {
                let checkExist = setInterval(() => {
                    if (this.sales && this.sales.length > 0) {
                        const foundSale = this.sales.find(s => s.id == autoSaleId);
                        if (foundSale) {
                            this.selectExchangeSale(foundSale);
                            clearInterval(checkExist);
                        }
                    }
                }, 100);
                setTimeout(() => clearInterval(checkExist), 3000);
            }
        },
        fmt(value) {
            return '₹' + Number(value || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        formatDate(val) {
            if (!val) return '—';
            try {
                const clean = val.replace('Z', '').split('T')[0];
                const parts = clean.split('-');
                if (parts.length === 3) {
                    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                    const yr = parts[0];
                    const mo = months[parseInt(parts[1], 10) - 1];
                    const dy = parts[2];
                    return `${dy} ${mo} ${yr}`;
                }
                return clean;
            } catch(e) {
                return val.split('T')[0];
            }
        },
        formatUnitDisplay(unit) {
            if (!unit) return '';
            let door = (unit.door_no || '').split(',')[0].trim();
            let type = '';
            if (unit.unit_type && unit.unit_type.name) {
                let tName = unit.unit_type.name.toLowerCase();
                if (tName === 'flat') {
                    type = 'Apartment';
                } else if (tName.includes('parking')) {
                    type = 'Parking';
                } else {
                    type = tName.charAt(0).toUpperCase() + tName.slice(1);
                }
            }
            let floor = '';
            if (unit.floor && unit.floor.name) {
                let fName = unit.floor.name.trim();
                if (/^(floor|fl)\b/i.test(fName)) {
                    floor = fName.replace(/^(floor|fl)\b/i, 'Floor');
                } else if (!isNaN(fName)) {
                    floor = 'Floor ' + fName;
                } else {
                    floor = fName.charAt(0).toUpperCase() + fName.slice(1);
                }
            }
            let typeStr = type ? `(${type})` : '';
            let floorStr = floor ? ` - ${floor}` : '';
            return `${door}${typeStr}${floorStr}`;
        },
        formatSaleUnits(sale) {
            if (!sale) return '';
            if (sale.sale_units && sale.sale_units.length) {
                return sale.sale_units.map(su => this.formatUnitDisplay(su.unit)).filter(Boolean).join(', ');
            }
            if (sale.status_logs && sale.status_logs.length) {
                const exLog = sale.status_logs.find(l => l.event_type === 'exchanged');
                if (exLog && exLog.snapshot_data && exLog.snapshot_data.old_units && exLog.snapshot_data.old_units.length) {
                    return exLog.snapshot_data.old_units.map(u => {
                        let door = u.door_no || '';
                        let type = u.unit_type_name ? `(${u.unit_type_name})` : '';
                        let floor = u.floor_name ? ` - ${u.floor_name}` : '';
                        return `${door}${type}${floor}`.trim();
                    }).filter(Boolean).join(', ');
                }
            }
            return this.formatUnitDisplay(sale.unit);
        },
        fetchSales() {
            this.isLoading = true;
            let params = new URLSearchParams();
            params.append('tab', '{{ request('tab') }}');
            Object.entries(this.filters).forEach(([key, val]) => { if (val) params.append(key, val); });
            fetch('{{ route('sales.index') }}?' + params.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => { 
                this.sales = data.sales; 
                if (Array.isArray(data.existing_reference_nos)) {
                    this.existingReferenceNos = data.existing_reference_nos;
                }
                this.currentPage = 1;
                this.$nextTick(() => {
                    this.renderExchangeChart();
                });
            })
            .catch(err => { console.error(err); this.showToast('Failed to fetch sales.', 'error'); })
            .finally(() => {
                this.isLoading = false;
                this.hasLoaded = true;
            });
        },
        getEffectivePerPage() {
            if (this.perPage === 'all') {
                return Math.max((this.sales || []).length, 1);
            }
            return Number(this.perPage) || 10;
        },
        paginatedSales() {
            const perPage = this.getEffectivePerPage();
            const currentPage = this.currentPage || 1;
            const start = (currentPage - 1) * perPage;
            return (this.sales || []).slice(start, start + perPage);
        },
        get salesTableTotals() {
            const list = this.sales || [];
            let saleAmount = 0;
            let gstAmount = 0;
            let totalAmount = 0;
            list.forEach(s => {
                saleAmount += Number(s.sale_amount || 0);
                gstAmount += Number(s.gst_amount || 0);
                totalAmount += Number(s.total_amount || 0);
            });
            return { saleAmount, gstAmount, totalAmount };
        },
        get salesSummary() {
            const list = this.sales || [];
            const hasStatusFilter = Boolean(this.filters && this.filters.status);
            let totalSales = 0;
            let totalSaleUnits = 0;
            let soldNonParkingUnits = 0;
            let soldParkingUnits = 0;
            let totalBuiltUpSqFt = 0;
            let totalCarpetSqFt = 0;
            let bookingsCount = 0;
            let grossRealized = 0;
            let totalRefundsPaid = 0;

            const isParkingUnitObj = (u) => {
                if (!u) return false;
                const ut = u.unit_type || {};
                const name = (ut.name || '').toLowerCase();
                const cat = (ut.category || '').toLowerCase();
                return name.includes('park') || cat === 'parking';
            };

            list.forEach(s => {
                const st = (s.status || '').toLowerCase();
                if (hasStatusFilter || st === 'active') {
                    totalSales += Number(s.total_amount || 0);
                    bookingsCount++;

                    let saleBuiltUp = 0;
                    let saleCarpet = 0;
                    let saleUnitsCount = 0;
                    let saleNonParking = 0;
                    let saleParking = 0;

                    if (Array.isArray(s.sale_units) && s.sale_units.length > 0) {
                        s.sale_units.forEach(su => {
                            saleUnitsCount++;
                            if (isParkingUnitObj(su.unit)) {
                                saleParking++;
                            } else {
                                saleNonParking++;
                                saleBuiltUp += Number((su.unit ? su.unit.built_up_area : 0) || su.area_sqft || 0);
                                saleCarpet += Number(su.unit ? su.unit.carpet_area : 0);
                            }
                        });
                    } else if (s.unit) {
                        saleUnitsCount = 1;
                        if (isParkingUnitObj(s.unit)) {
                            saleParking = 1;
                        } else {
                            saleNonParking = 1;
                            saleBuiltUp = Number(s.unit.built_up_area || 0);
                            saleCarpet = Number(s.unit.carpet_area || 0);
                        }
                    }
                    totalSaleUnits += saleUnitsCount;
                    soldNonParkingUnits += saleNonParking;
                    soldParkingUnits += saleParking;
                    totalBuiltUpSqFt += saleBuiltUp;
                    totalCarpetSqFt += saleCarpet;
                }
                if (Array.isArray(s.receipts)) {
                    s.receipts.forEach(r => {
                        if ((r.partner_id === null || r.partner_id === undefined) && (r.realization_status || '').toLowerCase() === 'realized') {
                            grossRealized += Number(r.amount || 0);
                        }
                    });
                }
                totalRefundsPaid += Number(s.refund_paid || 0);
            });

            const totalCollections = Math.max(0, grossRealized - totalRefundsPaid);
            return {
                totalSales,
                totalSaleUnits,
                soldNonParkingUnits,
                soldParkingUnits,
                totalBuiltUpSqFt,
                totalCarpetSqFt,
                bookingsCount,
                grossRealized,
                totalRefundsPaid,
                totalCollections,
            };
        },
        formatSummaryCurrency(amount) {
            const val = Number(amount || 0);
            return '₹' + val.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        getTotalPages() {
            const perPage = this.getEffectivePerPage();
            return Math.ceil((this.sales || []).length / perPage) || 1;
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
        resetFilters() {
            this.filters = { search: '', project_id: '', status: '', financial_year: '', date_from: '', date_to: '' };
            this.fySearch = '';
            this.fetchSales();
        },
        getStatusBadgeClass(status) {
            switch (status) {
                case 'active': return 'bg-emerald-50 text-emerald-700 border border-emerald-100';
                case 'cancelled': return 'bg-rose-50 text-rose-700 border border-rose-100';
                case 'returned': return 'bg-amber-50 text-amber-700 border border-amber-100';
                case 'exchanged': return 'bg-blue-50 text-blue-700 border border-blue-105';
                case 'resale': return 'bg-primary-50 text-primary-700 border border-primary-100';
                case 'inactive': return 'bg-slate-100 text-slate-600 border border-slate-200';
                default: return 'bg-slate-50 text-slate-700 border border-slate-200';
            }
        },
        deactivateSale(sale) {
            if (this.isSaleLocked(sale)) {
                this.showToast('This sale is inside an active Lock In Period and cannot be modified.', 'error');
                return;
            }
            const hasEmis = (sale.payment_plan === 'emi') || (sale.emi_installment_count > 0);
            const hasReceipts = (sale.receipts && sale.receipts.length > 0);
            const doorNo = sale.unit ? sale.unit.door_no : (sale.sale_units && sale.sale_units[0] ? sale.sale_units[0].unit.door_no : 'Unknown Unit');
            
            this.confirmDeactivateModal = {
                open: true,
                saleId: sale.id,
                saleNumber: sale.sale_number,
                doorNo: doorNo,
                hasEmis: hasEmis,
                hasReceipts: hasReceipts
            };
        },
        confirmExecuteDeactivate() {
            const saleId = this.confirmDeactivateModal.saleId;
            fetch(`{{ url('sales') }}/${saleId}/status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    status: 'inactive',
                    reason: 'Deactivated by user request'
                })
            })
            .then(res => {
                if (res.ok) {
                    this.showToast('Sale deactivated successfully.');
                    this.confirmDeactivateModal.open = false;
                    this.fetchSales();
                } else {
                    res.json().then(data => {
                        this.showToast(data.message || 'Failed to deactivate sale.', 'error');
                    });
                }
            })
            .catch(err => {
                this.showToast('An error occurred.', 'error');
            });
        },
        showToast(message, type = 'success') {
            this.toast.message = message;
            this.toast.type = type;
            this.toast.open = true;
            if (this.toastTimeout) clearTimeout(this.toastTimeout);
            this.toastTimeout = setTimeout(() => { this.toast.open = false; }, 4000);
        },
        getPaidTillDate(sale) {
            if (!sale) return 0;
            if (sale.status === 'exchanged') {
                const snap = this.getExchangeSnapshot(sale);
                if (snap && snap.old_sale && snap.old_sale.total_paid !== undefined && snap.old_sale.total_paid !== null) {
                    return Number(snap.old_sale.total_paid);
                }
            }
            const receiptsSum = sale.receipts ? sale.receipts.filter(r => !r.partner_id).reduce((sum, r) => sum + Number(r.amount), 0) : 0;
            return receiptsSum;
        },
        selectReturnSale(sale, targetStatus) {
            this.selectedReturnSale = sale;
            this.targetReturnStatus = targetStatus;
            this.returnForm.cancellation_fee = (sale.cancellation_fee !== null && sale.cancellation_fee !== undefined) 
                ? Number(sale.cancellation_fee) 
                : '';
            this.returnForm.additional_refund_amount = (sale.additional_refund_amount !== null && sale.additional_refund_amount !== undefined && Number(sale.additional_refund_amount) > 0)
                ? Number(sale.additional_refund_amount)
                : '';
            this.returnForm.reason = sale.cancellation_reason || '';
            this.returnForm.date = sale.cancelled_at 
                ? new Date(sale.cancelled_at).toISOString().split('T')[0] 
                : new Date().toISOString().split('T')[0];
            this.returnForm.revert_unsold = true;
        },
        calculateApprovedRefund(sale) {
            const paid = this.getPaidTillDate(sale);
            let fee = Number(this.returnForm.cancellation_fee) || 0;
            let additional = Number(this.returnForm.additional_refund_amount) || 0;
            return Math.max(0, paid - fee + additional);
        },
        submitReturnRefund() {
            if (!this.returnForm.reason) {
                this.showToast('Reason is required.', 'error');
                return;
            }
            const approvedRefund = this.calculateApprovedRefund(this.selectedReturnSale);
            fetch(`{{ url('sales') }}/${this.selectedReturnSale.id}/status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    status: this.targetReturnStatus,
                    reason: this.returnForm.reason,
                    detailed_reason: this.returnForm.detailed_reason,
                    cancellation_fee: this.returnForm.cancellation_fee,
                    additional_refund_amount: this.returnForm.additional_refund_amount,
                    refund_amount: approvedRefund,
                    refund_mode: this.returnForm.refund_mode,
                    refund_remarks: this.returnForm.refund_remarks,
                    revert_unsold: this.returnForm.revert_unsold
                })
            })
            .then(async res => {
                let data = await res.json();
                if (!res.ok) {
                    this.showToast(data.error || data.message || 'Failed to process.', 'error');
                } else {
                    const msgTitle = this.targetReturnStatus === 'cancelled' ? 'Sale Cancelled!' : 'Sale Returned!';
                    const msgBadge = this.targetReturnStatus === 'cancelled' ? 'Sale Cancelled' : 'Sale Returned';
                    const msgSub = this.targetReturnStatus === 'cancelled' ? 'The sale has been successfully cancelled.' : 'The sale return has been processed successfully.';
                    const msgTxt = this.targetReturnStatus === 'cancelled' ? 'Sale cancelled successfully.' : 'Sales return processed successfully.';
                    
                    if (window.showSuccessModal) {
                        window.showSuccessModal(msgTitle, msgBadge, msgSub, msgTxt);
                    } else {
                        this.showToast(msgTxt);
                    }
                    this.selectedReturnSale = null;
                    this.fetchSales();
                }
            })
            .catch(err => { console.error(err); this.showToast('Network error.', 'error'); });
        },
        getRefundPaid(sale) {
            if (!sale) return 0;
            return Number(sale.refund_paid || 0);
        },
        getRefundDue(sale) {
            if (!sale) return 0;
            const paidIntake = this.getPaidTillDate(sale);
            const fee = Number(sale.cancellation_fee || 0);
            const additional = Number(sale.additional_refund_amount || 0);
            return Math.max(0, paidIntake - fee + additional);
        },
        getRemainingRefund(sale) {
            if (!sale) return 0;
            const due = this.getRefundDue(sale);
            const paid = this.getRefundPaid(sale);
            return Math.max(0, due - paid);
        },
        getRefundPayments(sale) {
            if (!sale || !Array.isArray(sale.refund_payments)) return [];
            return sale.refund_payments;
        },
        // Ledger rows with running totals: refunded so far and balance still payable
        getRefundLedgerRows(sale) {
            if (!sale) return [];
            const total = this.getRefundDue(sale);
            let running = 0;
            return this.getRefundPayments(sale).map((p, i) => {
                const amount = Number(p.amount || 0);
                running += amount;
                return {
                    ...p,
                    sl: i + 1,
                    amount: amount,
                    cumulative: running,
                    balance: Math.max(0, total - running)
                };
            });
        },
        get refundLedgerSale() {
            if (!this.refundLedgerSaleId) return null;
            return this.sales.find(s => s.id === this.refundLedgerSaleId) || null;
        },
        openRefundLedger(sale) {
            this.refundLedgerSaleId = sale.id;
            this.openRefundLedgerModal = true;
        },
        getRefundStatus(sale) {
            if (!sale) return 'Pending';
            const due = this.getRefundDue(sale);
            const paid = this.getRefundPaid(sale);
            if (due <= 0) return 'Completed';
            if (paid >= due - 0.01) return 'Completed';
            if (paid > 0) return 'Partially Refunded';
            return 'Pending';
        },
        fmtIndian(value) {
            let num = Number(value || 0);
            if (isNaN(num)) return '₹0.00';
            return '₹' + num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        getPaidTillDate(sale) {
            if (!sale) return 0;
            if (sale.total_paid != null) return Number(sale.total_paid);
            if (sale.receipts && Array.isArray(sale.receipts)) {
                return sale.receipts.filter(r => !r.partner_id).reduce((sum, r) => sum + Number(r.amount || 0), 0);
            }
            return Number(sale.paid_amount || 0);
        },
        calculateApprovedRefund(sale) {
            const paid = this.getPaidTillDate(sale);
            const fee = Number(this.returnForm.cancellation_fee) || 0;
            const additional = Number(this.returnForm.additional_refund_amount) || 0;
            return Math.max(0, paid - fee + additional);
        },
        getExchangeStats() {
            let salesList = this.sales.filter(s => s.status === 'exchanged');
            if (this.exchangeFilters && this.exchangeFilters.project_id) {
                salesList = salesList.filter(s => s.project_id == this.exchangeFilters.project_id);
            }
            let totalExchanges = salesList.length;
            let totalDiff = 0;
            let payableByCustomer = 0;
            let refundableToCustomer = 0;
            let completedExchanges = salesList.filter(s => s.status === 'exchanged').length;
            salesList.forEach(sale => {
                const newVal = typeof this.getNewUnitValue === 'function' ? this.getNewUnitValue(sale) : 0;
                const oldVal = parseFloat(sale.total_amount || 0);
                const diff = newVal - oldVal;
                totalDiff += Math.abs(diff);
                if (diff > 0) {
                    payableByCustomer += diff;
                } else if (diff < 0) {
                    refundableToCustomer += Math.abs(diff);
                }
            });
            return { totalExchanges, totalDiff, payableByCustomer, refundableToCustomer, completedExchanges };
        },
        getReturnStats() {
            let salesList = this.sales.filter(s => s.status === 'cancelled' || s.status === 'returned');
            if (this.returnFilters && this.returnFilters.project_id) {
                salesList = salesList.filter(s => s.project_id == this.returnFilters.project_id);
            }
            let totalReturns = salesList.length;
            let returnAmount = salesList.reduce((sum, s) => sum + parseFloat(s.total_amount || 0), 0);
            let payableToCustomer = 0;
            let receivableFromCustomer = 0;
            salesList.forEach(s => {
                let remaining = this.getRemainingRefund(s);
                let paidIntake = this.getPaidTillDate(s);
                let fee = parseFloat(s.cancellation_fee || 0);
                if (s.status === 'returned') {
                    payableToCustomer += remaining;
                    receivableFromCustomer += fee;
                } else {
                    if (paidIntake > fee) {
                        payableToCustomer += remaining;
                    } else {
                        receivableFromCustomer += (fee - paidIntake);
                    }
                }
            });
            return { totalReturns, returnAmount, payableToCustomer, receivableFromCustomer };
        },
        getSelectedBankAccount() {
            if (!this.customerRefundForm || !this.customerRefundForm.company_bank_account_id) return null;
            return this.companyBankAccountsList.find(acc => acc.id == this.customerRefundForm.company_bank_account_id) || null;
        },
        get filteredCompanyBankAccounts() {
            if (!this.bankSearch || !this.bankSearch.trim()) {
                return this.companyBankAccountsList;
            }
            const q = this.bankSearch.toLowerCase().trim();
            return this.companyBankAccountsList.filter(b => 
                (b.bank_name && b.bank_name.toLowerCase().includes(q)) ||
                (b.account_name && b.account_name.toLowerCase().includes(q)) ||
                (b.account_number && b.account_number.toLowerCase().includes(q)) ||
                (b.account_type && b.account_type.toLowerCase().includes(q)) ||
                (b.ifsc_code && b.ifsc_code.toLowerCase().includes(q))
            );
        },
        selectCompanyBank(bankId) {
            this.customerRefundForm.company_bank_account_id = bankId;
            this.bankDropdownOpen = false;
            this.bankSearch = '';
        },
        get selectedBankBalance() {
            const b = this.getSelectedBankAccount();
            return b ? (parseFloat(b.current_balance) || 0) : 0;
        },
        numberToWords(val) {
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
        },
        get selectedBankBalanceInWords() {
            return this.numberToWords(this.selectedBankBalance);
        },
        get refundAmountInWordsText() {
            return this.numberToWords(this.customerRefundForm.refund_amount || 0);
        },
        openCustomerRefund(sale) {
            this.refundModalSale = sale;
            this.bankSearch = '';
            this.bankDropdownOpen = false;
            let remaining = this.getRemainingRefund(sale);
            let defaultAccount = this.companyBankAccountsList.length > 0 ? this.companyBankAccountsList[0].id : '';
            let defaultMode = this.paymentModesList.length > 0 ? this.paymentModesList[0].name : 'Bank Transfer';
            this.customerRefundForm = {
                company_bank_account_id: defaultAccount,
                refund_amount: '',
                payment_mode: defaultMode,
                reference_no: '',
                refund_date: new Date().toISOString().split('T')[0],
                remarks: 'Customer refund processed as per cancellation agreement.',
                is_historical: false
            };
            this.customerRefundFormErrors = {};
            this.openCustomerRefundModal = true;
        },
        validateRefundAmount() {
            if (!this.refundModalSale) return;
            const remaining = this.getRemainingRefund(this.refundModalSale);
            const val = this.customerRefundForm.refund_amount;
            const entered = Number(val || 0);

            if (remaining <= 0.009) {
                this.customerRefundFormErrors.refund_amount = 'This return is already fully refunded (Balance: ₹0.00). No further refund can be paid.';
                return;
            }

            if (!val || entered <= 0) {
                this.customerRefundFormErrors.refund_amount = 'Please enter a valid refund amount.';
                return;
            }

            if (entered > remaining + 0.009) {
                this.customerRefundFormErrors.refund_amount = `Refund amount (${this.fmt(entered)}) exceeds the balance refund payable (${this.fmt(remaining)}).`;
                return;
            }

            let selectedBank = this.getSelectedBankAccount();
            if (selectedBank && !this.customerRefundForm.is_historical && entered > Number(selectedBank.current_balance || 0)) {
                let availBal = Number(selectedBank.current_balance || 0);
                let bankName = selectedBank.bank_name + (selectedBank.account_number ? ' ' + selectedBank.account_number : '');
                this.customerRefundFormErrors.refund_amount = `Insufficient Bank Funds! Payout amount (${this.fmt(entered)}) exceeds available balance in ${bankName} (${this.fmt(availBal)}).`;
                return;
            }

            delete this.customerRefundFormErrors.refund_amount;
        },
        validateRefundReference() {
            const raw = String(this.customerRefundForm.reference_no || '').trim();
            if (!raw) {
                delete this.customerRefundFormErrors.reference_no;
                return true;
            }
            const norm = raw.toLowerCase();
            const dupInExisting = Array.isArray(this.existingReferenceNos) && this.existingReferenceNos.includes(norm);
            const ledgerRows = this.refundModalSale ? (this.getRefundLedgerRows(this.refundModalSale) || []) : [];
            const dupInSale = ledgerRows.some(r => String(r.reference_no || '').trim().toLowerCase() === norm);
            if (dupInExisting || dupInSale) {
                this.customerRefundFormErrors.reference_no = 'This reference number already exists.';
                return false;
            }
            delete this.customerRefundFormErrors.reference_no;
            return true;
        },
        submitCustomerRefund() {
            this.customerRefundFormErrors = {};
            if (!this.customerRefundForm.company_bank_account_id) {
                this.customerRefundFormErrors.company_bank_account_id = 'Please select a company bank account.';
            }
            if (!this.customerRefundForm.refund_amount || Number(this.customerRefundForm.refund_amount) <= 0) {
                this.customerRefundFormErrors.refund_amount = 'Please enter a valid refund amount.';
            }
            this.validateRefundReference();
            let selectedBank = this.getSelectedBankAccount();
            if (selectedBank && !this.customerRefundForm.is_historical && Number(this.customerRefundForm.refund_amount || 0) > Number(selectedBank.current_balance || 0)) {
                let reqAmt = Number(this.customerRefundForm.refund_amount || 0);
                let availBal = Number(selectedBank.current_balance || 0);
                let bankName = selectedBank.bank_name + (selectedBank.account_number ? ' ' + selectedBank.account_number : '');
                let errMsg = `Insufficient Bank Funds! Payout amount (${this.fmt(reqAmt)}) exceeds available balance in ${bankName} (${this.fmt(availBal)}).`;
                this.customerRefundFormErrors.refund_amount = errMsg;
                this.showToast(errMsg, 'error');
                return;
            }
            const remainingRefund = this.getRemainingRefund(this.refundModalSale);
            if (remainingRefund <= 0.009) {
                const errMsg = 'This return has already been fully refunded. Balance refund payable is ₹0.00.';
                this.customerRefundFormErrors.refund_amount = errMsg;
                this.showToast(errMsg, 'error');
                return;
            }
            if (Number(this.customerRefundForm.refund_amount || 0) > remainingRefund + 0.009) {
                const errMsg = `Refund amount (${this.fmt(Number(this.customerRefundForm.refund_amount))}) exceeds the balance refund payable (${this.fmt(remainingRefund)}).`;
                this.customerRefundFormErrors.refund_amount = errMsg;
                this.showToast(errMsg, 'error');
                return;
            }
            if (Object.keys(this.customerRefundFormErrors).length > 0) return;

            this.isSubmittingRefund = true;
            fetch(`{{ url('sales') }}/${this.refundModalSale.id}/customer-refund`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(this.customerRefundForm)
            })
            .then(async res => {
                let data = await res.json().catch(() => ({}));
                this.isSubmittingRefund = false;
                if (!res.ok || !data.success) {
                    if (data.errors && typeof data.errors === 'object') {
                        Object.entries(data.errors).forEach(([field, msgs]) => {
                            const msg = Array.isArray(msgs) ? msgs[0] : msgs;
                            if (msg) this.customerRefundFormErrors[field] = msg;
                        });
                    }
                    if (Object.keys(this.customerRefundFormErrors).length === 0) {
                        this.showToast(data.error || data.message || 'Failed to process customer refund.', 'error');
                    }
                } else {
                    const submittedRef = String(this.customerRefundForm.reference_no || '').trim().toLowerCase();
                    if (submittedRef && Array.isArray(this.existingReferenceNos) && !this.existingReferenceNos.includes(submittedRef)) {
                        this.existingReferenceNos.push(submittedRef);
                    }
                    const successMsg = data.message || 'Customer refund processed successfully.';
                    this.showToast(successMsg, 'success');
                    if (typeof window.showSuccessModal === 'function') {
                        window.showSuccessModal(
                            'Refund Processed!',
                            'Customer Refund',
                            'Customer refund payment has been recorded and voucher generated.',
                            successMsg
                        );
                    }
                    let selectedBank = this.getSelectedBankAccount();
                    if (selectedBank && !this.customerRefundForm.is_historical) {
                        selectedBank.current_balance = Math.max(0, Number(selectedBank.current_balance || 0) - Number(this.customerRefundForm.refund_amount || 0));
                    }
                    this.openCustomerRefundModal = false;
                    this.refundModalSale = null;
                    this.fetchSales();
                }
            })
            .catch(err => {
                this.isSubmittingRefund = false;
                console.error(err);
                this.showToast('Network error processing customer refund.', 'error');
            });
        },
        getExchangeStats() {
            let salesList = this.sales.filter(s => s.status === 'exchanged');
            if (this.exchangeFilters && this.exchangeFilters.project_id) {
                salesList = salesList.filter(s => s.project_id == this.exchangeFilters.project_id);
            }
            let totalExchanges = salesList.length;
            let totalDiff = 0;
            let payableByCustomer = 0;
            let refundableToCustomer = 0;
            let completedExchanges = salesList.filter(s => s.status === 'exchanged').length;
            salesList.forEach(sale => {
                const netDue = this.getExchangeNetDue(sale);
                totalDiff += Math.abs(netDue);
                if (netDue > 0) {
                    payableByCustomer += netDue;
                } else if (netDue < 0) {
                    refundableToCustomer += Math.abs(netDue);
                }
            });
            return { totalExchanges, totalDiff, payableByCustomer, refundableToCustomer, completedExchanges };
        },
        getNewUnit(sale) {
            if (!sale) return null;
            if (sale.replacement_sale) return sale.replacement_sale;
            if (sale.new_sale) return sale.new_sale;
            if (!sale.sale_number) return null;
            return this.sales.find(s => s.notes && (s.notes.includes('Exchanged from sale ' + sale.sale_number) || s.notes.includes('Exchanged from ' + sale.sale_number)));
        },
        getOldUnitDoorNo(sale) {
            if (!sale) return '—';
            return this.formatSaleUnits(sale) || (sale.unit ? this.formatUnitDisplay(sale.unit) : '—');
        },
        getNewUnitDoorNo(sale) {
            if (!sale || sale.status !== 'exchanged') return '—';
            const newSale = this.getNewUnit(sale);
            if (!newSale) return '—';
            if (newSale.sale_units && newSale.sale_units.length) return this.formatSaleUnits(newSale);
            return newSale.unit ? this.formatUnitDisplay(newSale.unit) : '—';
        },
        getNewUnitValue(sale) {
            if (!sale || sale.status !== 'exchanged') return 0;
            const newSale = this.getNewUnit(sale);
            return newSale ? parseFloat(newSale.total_amount || 0) : 0;
        },
        getOldUnitValue(sale) {
            if (!sale) return 0;
            const snap = this.getExchangeSnapshot(sale);
            if (snap && snap.old_sale && snap.old_sale.total_amount) {
                return parseFloat(snap.old_sale.total_amount);
            }
            return parseFloat(sale.total_amount || 0);
        },
        getOldUnitPaidAmount(sale) {
            if (!sale) return 0;
            const snap = this.getExchangeSnapshot(sale);
            if (snap && snap.old_sale && snap.old_sale.total_paid !== undefined && snap.old_sale.total_paid !== null) {
                return parseFloat(snap.old_sale.total_paid);
            }
            // If receipts exist on old sale
            if (sale.receipts && sale.receipts.length > 0) {
                return sale.receipts.filter(r => !r.partner_id).reduce((sum, r) => sum + Number(r.amount), 0);
            }
            return 0;
        },
        getNewUnitDirectPaidAmount(sale) {
            if (!sale || sale.status !== 'exchanged') return 0;
            const newSale = this.getNewUnit(sale);
            if (!newSale || !newSale.receipts) return 0;
            // Old paid amount equity carried forward
            const oldPaid = this.getOldUnitPaidAmount(sale);
            // Receipts directly recorded on new sale (exclude carried forward receipt if marked)
            const newSaleDirectReceipts = newSale.receipts.filter(r => !r.partner_id && !(r.remarks && r.remarks.includes('Initial payment from previous booking')));
            if (newSaleDirectReceipts.length > 0) {
                return newSaleDirectReceipts.reduce((sum, r) => sum + Number(r.amount), 0);
            }
            // Fallback: total receipts on new sale minus oldPaid (if old receipt was re-assigned to new sale)
            const allNewReceipts = newSale.receipts.filter(r => !r.partner_id).reduce((sum, r) => sum + Number(r.amount), 0);
            return Math.max(0, allNewReceipts - oldPaid);
        },
        getTotalExchangePaidAmount(sale) {
            if (!sale) return 0;
            const oldPaid = this.getOldUnitPaidAmount(sale);
            const newPaid = this.getNewUnitDirectPaidAmount(sale);
            return Math.round((oldPaid + newPaid) * 100) / 100;
        },
        getExchangeNetDue(sale) {
            if (!sale || sale.status !== 'exchanged') return 0;
            const newVal = this.getNewUnitValue(sale);
            const totalPaid = this.getTotalExchangePaidAmount(sale);
            return Math.round((newVal - totalPaid) * 100) / 100;
        },
        getExchangeStatusText(sale) {
            if (!sale || sale.status !== 'exchanged') return '—';
            const netDue = this.getExchangeNetDue(sale);
            if (netDue > 0) return 'Payable by Customer';
            if (netDue < 0) return 'Refundable to Customer';
            return 'Fully Settled';
        },
        getDifferenceAmount(sale) {
            if (!sale || sale.status !== 'exchanged') return 0;
            const newVal = this.getNewUnitValue(sale);
            const oldVal = this.getOldUnitValue(sale);
            return Math.round(Math.abs(newVal - oldVal) * 100) / 100;
        },
        getUnitsDisplay(sale) {
            if (!sale) return 'N/A';
            const formatUnit = (u) => {
                let typeStr = 'Shop';
                if (u.unit_type) {
                    typeStr = typeof u.unit_type === 'object' ? (u.unit_type.name || u.unit_type.title || 'Shop') : String(u.unit_type);
                }
                let floorStr = 'Floor';
                if (u.floor_name) {
                    floorStr = u.floor_name;
                } else if (u.floor) {
                    floorStr = typeof u.floor === 'object' ? (u.floor.name || u.floor.title || 'Floor') : String(u.floor);
                }
                return `${u.door_no}(${typeStr}) - ${floorStr}`;
            };
            if (sale.units && sale.units.length > 0) {
                return sale.units.map(formatUnit).join(', ');
            }
            if (sale.unit) {
                return formatUnit(sale.unit);
            }
            return 'N/A';
        },
        selectNewReturnSale() {
            let sale = this.sales.find(s => s.id == this.newReturnSaleId);
            if (!sale) {
                this.showToast('Please select a sale first.', 'error');
                return;
            }
            this.newReturnSale = sale;
            this.newReturnStep = 2;
            this.returnForm.date = new Date().toISOString().split('T')[0];
            this.returnForm.cancellation_fee = '';
            this.returnForm.additional_refund_amount = '';
            this.returnForm.reason = 'Customer Request';
            this.returnForm.detailed_reason = '';
            this.returnForm.refund_mode = 'Bank Transfer';
            this.returnForm.refund_remarks = 'Refund will be processed within 7 working days.';
            this.returnForm.revert_unsold = true;
        },
        isSaleExchangeEligible(sale) {
            if (!sale || sale.status !== 'active') return false;
            const saleUnits = sale.sale_units || [];
            if (saleUnits.length <= 1) return true;
            
            let mainUnitCount = 0;
            saleUnits.forEach(su => {
                const cat = (su.unit?.unit_type?.category || '').toLowerCase();
                const name = (su.unit?.unit_type?.name || '').toLowerCase();
                const isParking = cat === 'parking' || name.includes('parking') || name.includes('car park') || cat === 'ancillary';
                if (!isParking) {
                    mainUnitCount++;
                }
            });

            return mainUnitCount <= 1;
        },
        selectNewExchangeSale() {
            let sale = this.sales.find(s => s.id == this.newExchangeSaleId);
            if (!sale) {
                this.showToast('Please select a sale first.', 'error');
                return;
            }
            if (sale.status !== 'active') {
                this.showToast('Only active sales can be exchanged.', 'error');
                return;
            }
            if (!this.isSaleExchangeEligible(sale)) {
                this.showToast('Exchange is not allowed for sales with multiple main units (e.g. Apartment + Shop).', 'error');
                return;
            }
            this.selectExchangeSale(sale);
            this.newExchangeStep = 2;
        },
        submitNewReturn() {
            if (!this.returnForm.reason) {
                this.showToast('Reason is required.', 'error');
                return;
            }
            const approvedRefund = this.calculateApprovedRefund(this.newReturnSale);
            fetch(`{{ url('sales') }}/${this.newReturnSale.id}/status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    status: 'cancelled',
                    reason: this.returnForm.reason,
                    detailed_reason: this.returnForm.detailed_reason,
                    cancellation_fee: this.returnForm.cancellation_fee,
                    additional_refund_amount: this.returnForm.additional_refund_amount,
                    refund_amount: approvedRefund,
                    refund_mode: this.returnForm.refund_mode,
                    refund_remarks: this.returnForm.refund_remarks,
                    cheque_number: this.returnForm.cheque_number,
                    reference_no: this.returnForm.cheque_number,
                    revert_unsold: this.returnForm.revert_unsold
                })
            })
            .then(async res => {
                let data = await res.json();
                if (!res.ok) {
                    this.showToast(data.error || data.message || 'Failed to process.', 'error');
                } else {
                    if (window.showSuccessModal) {
                        window.showSuccessModal('Sale Cancelled!', 'Sale Cancelled', 'The sale has been successfully cancelled.', 'Sales return/cancellation processed successfully.');
                    } else {
                        this.showToast('Sales return/cancellation processed successfully.');
                    }
                    this.openNewReturnModal = false;
                    this.newReturnSaleId = '';
                    this.newReturnSale = null;
                    this.fetchSales();
                }
            })
            .catch(err => { console.error(err); this.showToast('Network error.', 'error'); });
        },
        getPaidTillDate(sale) {
            if (!sale) return 0;
            const receiptsSum = sale.receipts ? sale.receipts.filter(r => !r.partner_id).reduce((sum, r) => sum + Number(r.amount), 0) : 0;
            if (receiptsSum > 0) {
                return receiptsSum;
            }
            if (sale.paid_amount !== undefined && sale.paid_amount !== null && Number(sale.paid_amount) > 0) {
                return Number(sale.paid_amount);
            }
            if (sale.total_paid !== undefined && sale.total_paid !== null && Number(sale.total_paid) > 0) {
                return Number(sale.total_paid);
            }
            if (sale.initial_payment !== undefined && sale.initial_payment !== null && Number(sale.initial_payment) > 0) {
                return Number(sale.initial_payment);
            }
            const snap = this.getExchangeSnapshot(sale);
            if (snap && snap.old_sale && snap.old_sale.total_paid !== undefined && snap.old_sale.total_paid !== null) {
                return Number(snap.old_sale.total_paid);
            }
            return 0;
        },
        selectExchangeSale(sale) {
            this.selectedExchangeSale = sale;
            this.exchangeForm.new_project_id = sale.project_id || '';
            this.exchangeForm.new_unit_type = '';
            this.exchangeForm.new_unit_id = '';
            this.exchangeForm.new_unit_value = 0;
            this.exchangeForm.built_up_area = '';
            this.exchangeForm.expected_rate = 0;
            this.exchangeForm.sale_rate = 0;
            this.exchangeForm.agreed_sale_amount = 0;
            this.exchangeForm.gst_percentage = '';
            this.exchangeForm.gst_amount = 0;
            this.exchangeForm.equity_applied = this.getPaidTillDate(sale);
            this.exchangeForm.carry_forward = true;
            this.exchangeForm.reason = '';
            this.exchangeForm.payment_plan = sale.payment_plan || 'emi';
            this.exchangeForm.emi_type = sale.emi_type || 'equal';
            this.exchangeForm.emi_installment_count = this.calculateDifferentialDue() <= 0 ? 0 : (sale.emi_installment_count || 12);
            this.exchangeForm.emi_frequency = sale.emi_frequency || 'monthly';
            this.exchangeForm.initial_payment_amount = 0;
            this.exchangeForm.initial_payment_percentage = '';
            this.exchangeForm.payment_mode = 'Cash';
            this.exchangeForm.initial_payment_date = new Date().toISOString().split('T')[0];
            this.exchangeForm.reference_no = '';
            this.exchangeForm.bank_id = '';
            const defaultDate = new Date();
            defaultDate.setMonth(defaultDate.getMonth() + 1);
            this.exchangeForm.first_installment_date = sale.first_installment_date ? (sale.first_installment_date.split('T')[0]) : defaultDate.toISOString().split('T')[0];
            this.exchangeAvailableUnits = [];
            this.exchangeSelectedUnit = null;
            if (sale.project_id) {
                this.loadExchangeUnits();
            }
        },
        getExchangeSnapshot(sale) {
            if (!sale || !sale.status_logs) return null;
            const log = sale.status_logs.find(l => l.snapshot_data && (l.event_type === 'exchanged' || l.event_type === 'created'));
            return log ? log.snapshot_data : null;
        },
        getExchangeEmiPreview() {
            if (this.exchangeForm.payment_plan !== 'emi') return [];
            if (this.calculateDifferentialDue() <= 0) return [];
            const newVal = parseFloat(this.exchangeForm.new_unit_value || 0);
            const equity = parseFloat(this.exchangeForm.equity_applied || 0);
            const initPay = parseFloat(this.exchangeForm.initial_payment_amount || 0);
            const netDue = Math.max(0, Math.round((newVal - equity - initPay) * 100) / 100);
            const count = parseInt(this.exchangeForm.emi_installment_count) || 1;
            if (count <= 0 || netDue <= 0) return [];
            const emiAmt = Math.floor((netDue / count) * 100) / 100;
            const lastEmiAmt = Math.round((netDue - (emiAmt * (count - 1))) * 100) / 100;
            
            const list = [];
            let baseDateStr = this.exchangeForm.first_installment_date || new Date().toISOString().split('T')[0];
            let baseDate = new Date(baseDateStr + 'T00:00:00');
            if (isNaN(baseDate.getTime())) baseDate = new Date();

            for (let i = 1; i <= count; i++) {
                let dueDate = new Date(baseDate);
                if (i > 1) {
                    if (this.exchangeForm.emi_frequency === 'quarterly') {
                        dueDate.setMonth(dueDate.getMonth() + (i - 1) * 3);
                    } else {
                        dueDate.setMonth(dueDate.getMonth() + (i - 1));
                    }
                }
                const year = dueDate.getFullYear();
                const month = String(dueDate.getMonth() + 1).padStart(2, '0');
                const day = String(dueDate.getDate()).padStart(2, '0');
                list.push({
                    installment_no: i,
                    label: 'EMI ' + i,
                    due_date: `${year}-${month}-${day}`,
                    amount: i === count ? lastEmiAmt : emiAmt
                });
            }
            return list;
        },
        getFilteredExchangeAvailableUnits() {
            if (!this.exchangeForm.new_project_id) return [];
            let units = this.exchangeAvailableUnits;
            if (this.exchangeForm.new_unit_type) {
                const typeId = this.exchangeForm.new_unit_type;
                units = units.filter(unit => unit.unit_type_id == typeId);
            }
            return units;
        },
        loadExchangeUnits() {
            const projId = this.exchangeForm.new_project_id;
            this.exchangeAvailableUnits = [];
            this.exchangeUnitTypes = [];
            this.exchangeForm.new_unit_type = '';
            this.exchangeForm.new_unit_id = '';
            this.exchangeForm.new_unit_value = 0;
            this.exchangeForm.built_up_area = '';
            this.exchangeForm.expected_rate = 0;
            this.exchangeForm.expected_rate_per_sqft = 0;
            this.exchangeForm.sale_rate = 0;
            this.exchangeForm.sale_rate_per_sqft = 0;
            this.exchangeForm.agreed_sale_amount = 0;
            this.exchangeForm.gst_percentage = '';
            this.exchangeForm.gst_amount = 0;
            if (!projId) return;
            fetch(`{{ url('sales/available-units') }}/${projId}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => { 
                this.exchangeAvailableUnits = data.units || [];
                this.exchangeUnitTypes = data.unitTypes || [];
            })
            .catch(err => console.error(err));
        },
        isTargetUnitParking() {
            if (!this.exchangeSelectedUnit) return false;
            const u = this.exchangeSelectedUnit;
            const cat = (u.unit_type_category || u.unit_type?.category || u.category || '').toLowerCase();
            const name = (u.unit_type_name || u.unit_type?.name || u.name || '').toLowerCase();
            const door = (u.door_no || u.unit_no || '').toLowerCase();
            return cat === 'parking' || name.includes('parking') || door.includes('slot') || door.includes('parking');
        },
        onExchangeUnitSelect() {
            const unit = this.exchangeAvailableUnits.find(u => u.id == this.exchangeForm.new_unit_id);
            this.exchangeSelectedUnit = unit;
            if (unit) {
                const isParking = this.isTargetUnitParking();
                if (isParking) {
                    let parkingAmt = unit.expected_sale_amount || unit.price || unit.expected_rate || unit.total_amount || unit.amount || 0;
                    this.exchangeForm.built_up_area = 0;
                    this.exchangeForm.expected_sale_amount = parkingAmt;
                    this.exchangeForm.expected_rate = 0;
                    this.exchangeForm.expected_rate_per_sqft = 0;
                    this.exchangeForm.sale_rate = 0;
                    this.exchangeForm.sale_rate_per_sqft = 0;
                    this.exchangeForm.agreed_sale_amount = parkingAmt;
                } else {
                    this.exchangeForm.built_up_area = unit.built_up_area || unit.area || 0;
                    let expRate = unit.expected_rate || unit.rate_per_sqft || unit.expected_rate_per_sqft || 0;
                    if (expRate === 0 && unit.expected_sale_amount && this.exchangeForm.built_up_area > 0) {
                        expRate = Math.round((unit.expected_sale_amount / this.exchangeForm.built_up_area) * 100) / 100;
                    }
                    this.exchangeForm.expected_rate = expRate;
                    this.exchangeForm.expected_rate_per_sqft = expRate;
                    this.exchangeForm.sale_rate = expRate;
                    this.exchangeForm.sale_rate_per_sqft = expRate;
                }
                
                let gstType = unit.gst_behavior || (this.selectedExchangeSale?.gst_type || 'exclusive');
                this.exchangeForm.gst_type = (gstType === 'none' || gstType === 'inclusive') ? gstType : 'exclusive';
                if (this.exchangeForm.gst_type === 'none') {
                    this.exchangeForm.gst_percentage = '';
                } else if (this.exchangeForm.gst_percentage === '' || this.exchangeForm.gst_percentage === undefined) {
                    this.exchangeForm.gst_percentage = '';
                }

                this.calculateExchangeAmounts(isParking ? 'agreed_amount' : 'rate');
            } else {
                this.exchangeForm.built_up_area = '';
                this.exchangeForm.expected_sale_amount = 0;
                this.exchangeForm.expected_rate = 0;
                this.exchangeForm.expected_rate_per_sqft = 0;
                this.exchangeForm.sale_rate = 0;
                this.exchangeForm.sale_rate_per_sqft = 0;
                this.exchangeForm.agreed_sale_amount = 0;
                this.exchangeForm.gst_type = 'exclusive';
                this.exchangeForm.gst_percentage = '';
                this.exchangeForm.gst_amount = 0;
                this.exchangeForm.new_unit_value = 0;
                
                if (this.exchangeForm.initial_payment_percentage !== '' && this.exchangeForm.initial_payment_percentage !== undefined) {
                    this.updateExchangeInitialPaymentFromPercentage();
                } else {
                    this.updateExchangeInitialPaymentFromAmount();
                }
            }
        },
        calculateExchangeAmounts(source = 'rate') {
            const form = this.exchangeForm;
            let area = parseFloat(form.built_up_area) || 0;

            if (source === 'rate') {
                let saleRate = parseFloat(form.sale_rate_per_sqft || form.sale_rate) || 0;
                form.sale_rate = saleRate;
                form.sale_rate_per_sqft = saleRate;
                let agreedAmount = Math.round(area * saleRate * 100) / 100;
                form.agreed_sale_amount = agreedAmount;
            } else if (source === 'agreed_amount') {
                let agreedAmount = parseFloat(form.agreed_sale_amount) || 0;
                if (area > 0) {
                    let calculatedRate = Math.round((agreedAmount / area) * 100) / 100;
                    form.sale_rate = calculatedRate;
                    form.sale_rate_per_sqft = calculatedRate;
                }
            }

            let agreedAmount = parseFloat(form.agreed_sale_amount) || 0;
            const pctStr = (form.gst_percentage !== null && form.gst_percentage !== undefined) ? String(form.gst_percentage).trim() : '';
            const gstAmtStr = (form.gst_amount !== null && form.gst_amount !== undefined) ? String(form.gst_amount).trim() : '';

            if (source === 'gst_amount') {
                let gstAmt = parseFloat(form.gst_amount) || 0;
                if (gstAmtStr !== '' && gstAmt > 0 && agreedAmount > 0) {
                    form.gst_percentage = Math.round((gstAmt / agreedAmount * 100) * 100) / 100;
                    form.gst_type = 'exclusive';
                } else if (gstAmtStr === '' || gstAmt === 0) {
                    form.gst_percentage = '';
                    form.gst_amount = '';
                    form.gst_type = 'none';
                }
            } else {
                // source === 'gst_percentage', 'rate', 'agreed_amount', etc.
                let gstPct = parseFloat(form.gst_percentage) || 0;
                if (pctStr !== '' && gstPct > 0 && agreedAmount > 0) {
                    let gstAmt = Math.round(agreedAmount * (gstPct / 100) * 100) / 100;
                    form.gst_amount = gstAmt;
                    form.gst_type = 'exclusive';
                } else if (pctStr === '' || gstPct === 0) {
                    form.gst_amount = '';
                    form.gst_percentage = (pctStr === '' || gstPct === 0) ? '' : form.gst_percentage;
                    form.gst_type = 'none';
                }
            }

            let effectiveGstAmt = parseFloat(form.gst_amount) || 0;
            form.new_unit_value = Math.round((agreedAmount + effectiveGstAmt) * 100) / 100;

            if (this.calculateDifferentialDue() <= 0) {
                form.emi_installment_count = 0;
            } else if (!form.emi_installment_count || form.emi_installment_count === 0) {
                form.emi_installment_count = this.selectedExchangeSale?.emi_installment_count || 12;
            }

            if (form.initial_payment_percentage !== '' && form.initial_payment_percentage !== undefined) {
                this.updateExchangeInitialPaymentFromPercentage();
            } else {
                this.updateExchangeInitialPaymentFromAmount();
            }
        },
        getExchangeDifference() {
            const form = this.exchangeForm;
            const area = parseFloat(form.built_up_area) || 0;
            const expectedRate = parseFloat(form.expected_rate_per_sqft || form.expected_rate) || 0;
            const expectedAmt = Math.round(expectedRate * area * 100) / 100;
            const agreedAmt = parseFloat(form.agreed_sale_amount) || 0;
            return Math.round((agreedAmt - expectedAmt) * 100) / 100;
        },
        getExchangeEmiPreview() {
            if (this.exchangeForm.payment_plan !== 'emi') return [];
            if (this.calculateDifferentialDue() <= 0) return [];
            const newVal = parseFloat(this.exchangeForm.new_unit_value || 0);
            const equity = parseFloat(this.exchangeForm.equity_applied || 0);
            const initPay = parseFloat(this.exchangeForm.initial_payment_amount || 0);
            const netDue = Math.max(0, Math.round((newVal - equity - initPay) * 100) / 100);
            const count = parseInt(this.exchangeForm.emi_installment_count) || 1;
            if (count <= 0 || netDue <= 0) return [];
            const emiAmt = Math.floor((netDue / count) * 100) / 100;
            const lastEmiAmt = Math.round((netDue - (emiAmt * (count - 1))) * 100) / 100;
            
            const list = [];
            let baseDateStr = this.exchangeForm.first_installment_date || new Date().toISOString().split('T')[0];
            let baseDate = new Date(baseDateStr + 'T00:00:00');
            if (isNaN(baseDate.getTime())) baseDate = new Date();

            for (let i = 1; i <= count; i++) {
                let dueDate = new Date(baseDate);
                if (i > 1) {
                    if (this.exchangeForm.emi_frequency === 'quarterly') {
                        dueDate.setMonth(dueDate.getMonth() + (i - 1) * 3);
                    } else {
                        dueDate.setMonth(dueDate.getMonth() + (i - 1));
                    }
                }
                const year = dueDate.getFullYear();
                const month = String(dueDate.getMonth() + 1).padStart(2, '0');
                const day = String(dueDate.getDate()).padStart(2, '0');
                list.push({
                    installment_no: i,
                    label: 'EMI ' + i,
                    due_date: `${year}-${month}-${day}`,
                    amount: i === count ? lastEmiAmt : emiAmt
                });
            }
            return list;
        },
        updateExchangeInitialPaymentFromPercentage() {
            const form = this.exchangeForm;
            const total = parseFloat(form.new_unit_value) || 0;
            const pct = parseFloat(form.initial_payment_percentage) || 0;
            form.initial_payment_amount = Math.round((total * pct / 100) * 100) / 100;
        },
        updateExchangeInitialPaymentFromAmount() {
            const form = this.exchangeForm;
            const total = parseFloat(form.new_unit_value) || 0;
            const paid = parseFloat(form.initial_payment_amount) || 0;
            if (total > 0) {
                form.initial_payment_percentage = Math.round((paid / total * 100) * 100) / 100;
            } else {
                form.initial_payment_percentage = '';
            }
        },
        calculateDifferentialDue() {
            return Math.round((parseFloat(this.exchangeForm.new_unit_value || 0) - parseFloat(this.exchangeForm.equity_applied || 0)) * 100) / 100;
        },
        submitExchangePlan() {
            this.errors = {};
            let hasError = false;

            if (!this.exchangeForm.new_project_id) {
                this.errors.new_project_id = ['Please select a target project.'];
                hasError = true;
            }
            if (!this.exchangeForm.new_unit_id) {
                this.errors.new_unit_id = ['Please select a target available unit.'];
                hasError = true;
            }
            const isParking = this.isTargetUnitParking();
            if (!isParking) {
                const saleRateVal = parseFloat(this.exchangeForm.sale_rate_per_sqft || this.exchangeForm.sale_rate) || 0;
                if (saleRateVal <= 0) {
                    this.errors.sale_rate = ['Please enter a valid Sale Rate per SqFt.'];
                    hasError = true;
                }
            }
            const agreedAmountVal = parseFloat(this.exchangeForm.agreed_sale_amount) || 0;
            if (agreedAmountVal <= 0) {
                this.errors.agreed_sale_amount = ['Agreed Sale Amount must be greater than 0.'];
                hasError = true;
            }
            if (!this.exchangeForm.reason) {
                this.errors.reason = ['Please enter exchange reason / notes.'];
                hasError = true;
            }

            const netDue = Math.round((parseFloat(this.exchangeForm.new_unit_value || 0) - parseFloat(this.exchangeForm.equity_applied || 0)) * 100) / 100;

            if (netDue > 0 && this.exchangeForm.payment_plan === 'emi' && !this.exchangeForm.first_installment_date) {
                this.errors.first_installment_date = ['First installment date is required for EMI plan.'];
                hasError = true;
            }

            const initialPayment = parseFloat(this.exchangeForm.initial_payment_amount) || 0;
            if (netDue <= 0) {
                if (initialPayment > 0) {
                    this.errors.initial_payment_amount = ['Customer equity fully covers the new unit value. Initial payment is not required.'];
                    hasError = true;
                }
            } else {
                if (initialPayment > netDue) {
                    this.errors.initial_payment_amount = ['Initial payment cannot exceed the remaining balance due (' + this.fmt(netDue) + ').'];
                    hasError = true;
                }
            }

            if (hasError) {
                this.showToast('Please fill all required fields highlighted below.', 'error');
                this.$nextTick(() => {
                    const scrollContainer = this.$refs.newExchangeModalScroll || this.$refs.exchangeModalScroll;
                    if (scrollContainer) {
                        scrollContainer.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                    const firstErrInput = document.querySelector('.border-rose-500');
                    if (firstErrInput) {
                        firstErrInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        if (typeof firstErrInput.focus === 'function') firstErrInput.focus();
                    }
                });
                return;
            }

            const effectivePaymentPlan = netDue <= 0 ? 'lump_sum' : (this.exchangeForm.payment_plan || 'lump_sum');
            const effectiveEmiCount = netDue <= 0 ? null : (parseInt(this.exchangeForm.emi_installment_count) || null);
            const effectiveFirstInstallmentDate = netDue <= 0 ? null : (this.exchangeForm.first_installment_date || null);

            fetch(`{{ url('sales') }}/${this.selectedExchangeSale.id}/status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    status: 'exchanged',
                    new_unit_id: this.exchangeForm.new_unit_id,
                    expected_rate_per_sqft: this.exchangeForm.expected_rate_per_sqft || this.exchangeForm.expected_rate,
                    expected_sale_amount: this.exchangeForm.expected_sale_amount,
                    sale_rate: this.exchangeForm.sale_rate_per_sqft || this.exchangeForm.sale_rate,
                    sale_rate_per_sqft: this.exchangeForm.sale_rate_per_sqft || this.exchangeForm.sale_rate,
                    agreed_sale_amount: this.exchangeForm.agreed_sale_amount,
                    gst_type: this.exchangeForm.gst_type || 'none',
                    gst_percentage: this.exchangeForm.gst_percentage,
                    gst_amount: this.exchangeForm.gst_amount,
                    carry_forward: true,
                    reason: this.exchangeForm.reason,
                    payment_plan: effectivePaymentPlan,
                    emi_type: this.exchangeForm.emi_type,
                    emi_installment_count: effectiveEmiCount,
                    emi_frequency: this.exchangeForm.emi_frequency,
                    first_installment_date: effectiveFirstInstallmentDate,
                    initial_payment_amount: this.exchangeForm.initial_payment_amount,
                    payment_mode: this.exchangeForm.payment_mode,
                    reference_no: this.exchangeForm.reference_no,
                    bank_id: this.exchangeForm.bank_id,
                    initial_payment_date: this.exchangeForm.initial_payment_date,
                })
            })
            .then(async res => {
                let data = await res.json();
                if (res.status === 422) {
                    this.errors = data.errors || {};
                    this.showToast('Please resolve validation errors.', 'error');
                    this.$nextTick(() => {
                        if (this.$refs.exchangeModalScroll) {
                            this.$refs.exchangeModalScroll.scrollTo({ top: 0, behavior: 'smooth' });
                        }
                        const firstErrInput = document.querySelector('[x-ref="exchangeModalScroll"] .border-rose-500');
                        if (firstErrInput) {
                            firstErrInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            if (typeof firstErrInput.focus === 'function') firstErrInput.focus();
                        }
                    });
                }
                else if (!res.ok) {
                    this.showToast(data.error || data.message || 'Failed to process exchange.', 'error');
                } else {
                    if (window.showSuccessModal) {
                        window.showSuccessModal('Exchange Processed!', 'Unit Exchanged', 'The unit exchange was completed successfully.', 'Unit exchange processed successfully.');
                    } else {
                        this.showToast('Unit exchange processed successfully.');
                    }
                    this.selectedExchangeSale = null;
                    this.openNewExchangeModal = false;
                    this.fetchSales();
                }
            })
            .catch(err => { console.error(err); this.showToast('Network error.', 'error'); });
        },
        filteredReturnSales() {
            return this.sales.filter(sale => {
                if (sale.status === 'exchanged') return false;
                if (this.returnFilters.search) {
                    const q = this.returnFilters.search.toLowerCase().trim();
                    if (q) {
                        const cust = sale.customer ? (sale.customer.name || '').toLowerCase() : '';
                        const door = sale.unit ? (sale.unit.door_no || '').toLowerCase() : '';
                        const unitFormatted = sale.unit ? this.formatUnitDisplay(sale.unit).toLowerCase() : '';
                        const unitsDisp = this.getUnitsDisplay ? this.getUnitsDisplay(sale).toLowerCase() : '';
                        
                        let unitMatch = door.includes(q) || unitFormatted.includes(q) || unitsDisp.includes(q);
                        if (!unitMatch && sale.sale_units && sale.sale_units.length) {
                            unitMatch = sale.sale_units.some(su => su.unit && (((su.unit.door_no || '').toLowerCase().includes(q)) || ((su.unit.name || '').toLowerCase().includes(q))));
                        }
                        if (!unitMatch && sale.units && sale.units.length) {
                            unitMatch = sale.units.some(u => (((u.door_no || '').toLowerCase().includes(q)) || ((u.name || '').toLowerCase().includes(q))));
                        }

                        const retYear = new Date(sale.cancelled_at || sale.updated_at).getFullYear();
                        const retNo = ('ret-' + retYear + '-' + String(sale.id).padStart(3, '0')).toLowerCase();
                        const retMatch = retNo.includes(q);

                        if (!cust.includes(q) && !unitMatch && !retMatch) return false;
                    }
                }
                if (this.returnFilters.project_id && sale.project_id != this.returnFilters.project_id) return false;
                if (this.returnFilters.type) {
                    const filterVal = String(this.returnFilters.type);
                    const unitTypeId = sale.unit ? (sale.unit.unit_type_id || (sale.unit.unit_type ? sale.unit.unit_type.id : null)) : null;
                    const unitTypeName = sale.unit && sale.unit.unit_type ? (sale.unit.unit_type.name || '').toLowerCase() : '';
                    
                    let isMatch = (unitTypeId && String(unitTypeId) === filterVal) ||
                                  (unitTypeName && unitTypeName === filterVal.toLowerCase());

                    if (!isMatch && sale.sale_units && sale.sale_units.length) {
                        isMatch = sale.sale_units.some(su => {
                            const suTypeId = su.unit ? (su.unit.unit_type_id || (su.unit.unit_type ? su.unit.unit_type.id : null)) : null;
                            const suTypeName = su.unit && su.unit.unit_type ? (su.unit.unit_type.name || '').toLowerCase() : '';
                            return (suTypeId && String(suTypeId) === filterVal) ||
                                   (suTypeName && suTypeName === filterVal.toLowerCase());
                        });
                    }

                    if (!isMatch) {
                        const door = sale.unit ? (sale.unit.door_no || '').toLowerCase() : '';
                        const fLower = filterVal.toLowerCase();
                        if (fLower === 'flat' && !door.includes('shop') && !door.includes('office') && !door.includes('comm')) isMatch = true;
                        if (fLower === 'shop' && (door.includes('shop') || door.includes('office') || door.includes('comm'))) isMatch = true;
                    }

                    if (!isMatch) return false;
                }
                if (this.returnFilters.status) {
                    if (sale.status !== this.returnFilters.status) return false;
                } else {
                    const allowed = ('{{ request('tab') }}' === 'sale-return' || '{{ request('tab') }}' === 'returns') ? ['cancelled', 'returned'] : ['active', 'cancelled', 'returned'];
                    if (!allowed.includes(sale.status)) return false;
                }
                return true;
            });
        },
        getEffectiveReturnPerPage() {
            if (this.returnPerPage === 'all') {
                return Math.max(this.filteredReturnSales().length, 1);
            }
            return Number(this.returnPerPage) || 10;
        },
        paginatedReturnSales() {
            const perPage = this.getEffectiveReturnPerPage();
            const filtered = this.filteredReturnSales();
            const start = (this.returnCurrentPage - 1) * perPage;
            return filtered.slice(start, start + perPage);
        },
        getReturnTotalPages() {
            return Math.ceil(this.filteredReturnSales().length / this.getEffectiveReturnPerPage()) || 1;
        },
        getReturnPageNumbers() {
            const totalPages = this.getReturnTotalPages();
            const current = this.returnCurrentPage;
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
        isSaleEligibleForExchange(sale) {
            if (!sale) return false;
            // 0 or 1 unit sales are eligible
            if (!sale.sale_units || sale.sale_units.length <= 1) {
                return true;
            }
            // Exactly 2 units are eligible if one is a parking space and the other is an apartment or shop
            if (sale.sale_units.length === 2) {
                const u1 = sale.sale_units[0].unit;
                const u2 = sale.sale_units[1].unit;
                if (u1 && u2) {
                    const isParking1 = (u1.unit_type?.category || '').toLowerCase() === 'parking' || (u1.unit_type?.name || '').toLowerCase() === 'parking';
                    const isParking2 = (u2.unit_type?.category || '').toLowerCase() === 'parking' || (u2.unit_type?.name || '').toLowerCase() === 'parking';
                    if ((isParking1 && !isParking2) || (!isParking1 && isParking2)) {
                        return true;
                    }
                }
            }
            return false;
        },
        filteredExchangeSales() {
            return this.sales.filter(sale => {
                if (!this.isSaleEligibleForExchange(sale)) return false;

                if (this.exchangeFilters.search) {
                    const q = this.exchangeFilters.search.toLowerCase().trim();
                    if (q) {
                        const cust = sale.customer ? (sale.customer.name || '').toLowerCase() : '';
                        const door = sale.unit ? (sale.unit.door_no || '').toLowerCase() : '';
                        const unitFormatted = sale.unit ? this.formatUnitDisplay(sale.unit).toLowerCase() : '';
                        const unitsDisp = this.getUnitsDisplay ? this.getUnitsDisplay(sale).toLowerCase() : '';
                        
                        let unitMatch = door.includes(q) || unitFormatted.includes(q) || unitsDisp.includes(q);
                        if (!unitMatch && sale.sale_units && sale.sale_units.length) {
                            unitMatch = sale.sale_units.some(su => su.unit && (((su.unit.door_no || '').toLowerCase().includes(q)) || ((su.unit.name || '').toLowerCase().includes(q))));
                        }
                        if (!unitMatch && sale.units && sale.units.length) {
                            unitMatch = sale.units.some(u => (((u.door_no || '').toLowerCase().includes(q)) || ((u.name || '').toLowerCase().includes(q))));
                        }

                        if (!cust.includes(q) && !unitMatch) return false;
                    }
                }
                if (this.exchangeFilters.project_id && sale.project_id != this.exchangeFilters.project_id) return false;
                if (this.exchangeFilters.type) {
                    const door = sale.unit ? sale.unit.door_no.toLowerCase() : '';
                    const type = this.exchangeFilters.type.toLowerCase();
                    if (type === 'flat' && (door.includes('shop') || door.includes('office') || door.includes('comm'))) return false;
                    if (type === 'shop' && !(door.includes('shop') || door.includes('office') || door.includes('comm'))) return false;
                }
                if (this.exchangeFilters.status) {
                    if (sale.status !== this.exchangeFilters.status) return false;
                } else {
                    if (sale.status !== 'exchanged') return false;
                }
                return true;
            });
        },
        getEffectiveExchangePerPage() {
            if (this.exchangePerPage === 'all') {
                return Math.max(this.filteredExchangeSales().length, 1);
            }
            return Number(this.exchangePerPage) || 10;
        },
        paginatedExchangeSales() {
            const perPage = this.getEffectiveExchangePerPage();
            const filtered = this.filteredExchangeSales();
            const start = (this.exchangeCurrentPage - 1) * perPage;
            return filtered.slice(start, start + perPage);
        },
        getExchangeTotalPages() {
            return Math.ceil(this.filteredExchangeSales().length / this.getEffectiveExchangePerPage()) || 1;
        },
        getExchangePageNumbers() {
            const totalPages = this.getExchangeTotalPages();
            const current = this.exchangeCurrentPage;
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
        renderExchangeChart() {
            const chartEl = document.querySelector("#returnsExchangesChart");
            if (!chartEl) return;
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const returnsData = Array(12).fill(0);
            const exchangesData = Array(12).fill(0);
            this.sales.forEach(sale => {
                if (!sale.sale_date) return;
                const date = new Date(sale.sale_date);
                const m = date.getMonth();
                if (sale.status === 'returned' || sale.status === 'cancelled') {
                    returnsData[m]++;
                } else if (sale.status === 'exchanged') {
                    exchangesData[m]++;
                }
            });
            const sumReturns = returnsData.reduce((a,b)=>a+b, 0);
            const sumExchanges = exchangesData.reduce((a,b)=>a+b, 0);
            if (sumReturns === 0 && sumExchanges === 0) {
                returnsData[5] = 2; returnsData[6] = 5; returnsData[7] = 4; returnsData[8] = 3;
                exchangesData[5] = 4; exchangesData[6] = 8; exchangesData[7] = 6; exchangesData[8] = 5;
            }
            const options = {
                series: [
                    { name: 'Returns', data: returnsData },
                    { name: 'Exchanges', data: exchangesData }
                ],
                chart: { type: 'bar', height: 180, toolbar: { show: false } },
                colors: ['#3b82f6', '#f97316'],
                plotOptions: { bar: { horizontal: false, columnWidth: '45%', borderRadius: 3 } },
                dataLabels: { enabled: false },
                xaxis: { categories: months },
                yaxis: { title: { text: 'Count' } },
                fill: { opacity: 0.95 },
                legend: { position: 'top', horizontalAlign: 'right' }
            };
            chartEl.innerHTML = '';
            const chart = new ApexCharts(chartEl, options);
            chart.render();
        },
        getEmiPreview(mode = 'add') {
            const preview = [];
            const remaining = parseFloat(this.forms[mode].remaining_balance) || 0;
            if (remaining <= 0 || this.forms[mode].payment_plan !== 'emi') {
                return preview;
            }
            const count = parseInt(this.forms[mode].emi_installment_count) || 0;
            if (count <= 0) return preview;
            const emiAmt = Math.round((remaining / count) * 100) / 100;
            const freq = this.forms[mode].emi_frequency || 'monthly';
            const firstDate = this.forms[mode].first_installment_date ? new Date(this.forms[mode].first_installment_date) : new Date();
            for (let i = 1; i <= count; i++) {
                const d = new Date(firstDate);
                if (i > 1) {
                    if (freq === 'quarterly') {
                        d.setMonth(d.getMonth() + (i - 1) * 3);
                    } else {
                        d.setMonth(d.getMonth() + (i - 1));
                    }
                }
                const amt = (i === count) ? (Math.round((remaining - (emiAmt * (count - 1))) * 100) / 100) : emiAmt;
                preview.push({
                    label: `EMI ${i}`,
                    due_date: d.toISOString().split('T')[0],
                    amount: amt
                });
            }
            return preview;
        },
        addUnitRow(mode = 'add') {
            this.forms[mode].units.push({
                id: null,
                unit_id: '', wing: '', rate_per_sqft: '', sale_rate_per_sqft: '', sale_amount: '', gst_type: 'exclusive', gst_percentage: '',
                gst_amount: 0, base_amount: 0, total_amount: 0,
                marketing_employee_id: '', marketing_commission_type: 'percentage', marketing_commission_rate: '', marketing_commission_amount: 0, marketing_is_override: false
            });
            this.recalculateAllTotals(mode);
        },
        removeUnitRow(index, mode = 'add') {
            if (mode === 'edit' && this.isEditFinanciallyRestricted) {
                this.showToast(this.editRestrictionMessage || 'Cannot remove units when EMI schedule or payments exist.', 'error');
                return;
            }
            if (this.forms[mode].units.length <= 1) {
                this.showToast('At least one unit row is required in the sale contract.', 'error');
                return;
            }

            const row = this.forms[mode].units[index];
            const isExistingSavedUnit = mode === 'edit' && row && row.id && (this.activeSale?.sale_units || []).some(su => su.id == row.id);

            // If it's a newly added unsaved row (e.g. user clicked + ADD UNIT ROW), remove directly without popup
            if (!isExistingSavedUnit) {
                this.forms[mode].units.splice(index, 1);
                this.recalculateAllTotals(mode);
                return;
            }

            // For existing saved units in edit mode, show the custom warning confirmation modal
            let doorNo = 'Unit #' + (index + 1);
            if (row && row.unit_id) {
                const u = (this.availableUnits[mode] || []).find(unit => unit.id == row.unit_id);
                if (u && u.door_no) {
                    doorNo = u.door_no;
                } else if (mode === 'edit' && this.activeSale) {
                    const activeSU = (this.activeSale.sale_units || []).find(su => su.unit_id == row.unit_id);
                    doorNo = activeSU?.unit?.door_no || this.activeSale.unit?.door_no || doorNo;
                }
            }

            this.confirmDeleteUnitModal = {
                open: true,
                index: index,
                mode: mode,
                doorNo: doorNo,
                hasEmis: (mode === 'edit' && this.activeSale && ((this.activeSale.customer_installments && this.activeSale.customer_installments.length > 0) || (this.activeSale.emis && this.activeSale.emis.length > 0))),
                hasReceipts: (mode === 'edit' && this.activeSale && this.activeSale.receipts && this.activeSale.receipts.length > 0),
                isEmiPlan: (mode === 'edit' && this.forms.edit.payment_plan === 'emi')
            };
        },
        confirmExecuteDeleteUnit() {
            const { index, mode } = this.confirmDeleteUnitModal;
            if (index !== null && index !== undefined && this.forms[mode]?.units) {
                this.forms[mode].units.splice(index, 1);
                this.recalculateAllTotals(mode);
                if (mode === 'edit') {
                    this.showToast('Unit row removed. Please review contract totals & EMI schedule.', 'warning');
                } else {
                    this.showToast('Unit row removed.', 'info');
                }
            }
            this.confirmDeleteUnitModal.open = false;
        },
        isRowParking(index, mode = 'add') {
            const row = this.forms[mode].units[index];
            if (!row || !row.unit_id) return false;
            const unit = (this.availableUnits[mode] || []).find(u => u.id == row.unit_id);
            if (!unit) {
                if (mode === 'edit' && this.activeSale) {
                    const activeSU = (this.activeSale.sale_units || []).find(su => su.unit_id == row.unit_id);
                    const uObj = activeSU?.unit || (this.activeSale.unit_id == row.unit_id ? this.activeSale.unit : null);
                    if (uObj) {
                        return (uObj.unit_type?.name || '').toLowerCase() === 'parking'
                            || (uObj.unit_type?.category || '').toLowerCase() === 'parking';
                    }
                }
                return false;
            }
            return (unit.unit_type_name || '').toLowerCase() === 'parking'
                || (unit.unit_type_category || '').toLowerCase() === 'parking';
        },
        onRowUnitSelect(index, mode = 'add') {
            const row = this.forms[mode].units[index];
            const unit = this.availableUnits[mode].find(u => u.id == row.unit_id);
            if (unit) {
                const isParking = this.isRowParking(index, mode);
                if (isParking) {
                    row.rate_per_sqft = 0;
                    row.sale_rate_per_sqft = 0;
                    row.expected_sale_amount = unit.expected_sale_amount || '';
                    row.sale_amount = unit.expected_sale_amount || '';
                    this.recalculateRowGst(index, mode);
                } else {
                    row.rate_per_sqft = unit.expected_rate_per_sqft || '';
                    row.sale_rate_per_sqft = unit.expected_rate_per_sqft || '';
                    row.expected_sale_amount = unit.expected_sale_amount || '';
                    
                    const area = parseFloat(unit.built_up_area) || 0;
                    const rate = parseFloat(row.sale_rate_per_sqft) || 0;
                    if (rate > 0 && area > 0) {
                        row.sale_amount = Math.round(rate * area * 100) / 100;
                    } else if (unit.expected_sale_amount) {
                        row.sale_amount = parseFloat(unit.expected_sale_amount) || '';
                        if (area > 0 && row.sale_amount) {
                            row.sale_rate_per_sqft = Math.round((row.sale_amount / area) * 100) / 100;
                        }
                    }
                    this.recalculateRowGst(index, mode);
                }
                this.applyUnitMarketingAssignment(index, mode);
            } else {
                // Cleared selection — reset row fields
                row.rate_per_sqft = '';
                row.sale_rate_per_sqft = '';
                row.expected_sale_amount = '';
                row.sale_amount   = '';
                row.gst_amount    = 0;
                row.base_amount   = 0;
                row.total_amount  = 0;
                row.marketing_employee_id = '';
                row.marketing_commission_type = 'percentage';
                row.marketing_commission_rate = '';
                row.marketing_commission_amount = 0;
                row.marketing_is_override = false;
                this.recalculateAllTotals(mode);
            }
        },
        getMarketingStaffLabel(empId) {
            if (!empId) return '— No Marketing Staff —';
            const found = (this.marketingEmployeesList || []).find(e => String(e.id) === String(empId));
            return found ? (found.name + (found.employee_id ? ' (' + found.employee_id + ')' : '')) : '— No Marketing Staff —';
        },
        getFilteredMarketingStaffList(search = '') {
            const q = (search || '').toLowerCase().trim();
            const list = this.marketingEmployeesList || [];
            if (!q) return list;
            return list.filter(e =>
                (e.name || '').toLowerCase().includes(q) ||
                (e.employee_id || '').toLowerCase().includes(q)
            );
        },
        applyUnitMarketingAssignment(index, mode = 'add') {
            const row = this.forms[mode]?.units?.[index];
            if (!row) return;
            const unit = (this.availableUnits[mode] || []).find(u => u.id == row.unit_id);
            if (unit && unit.marketing_employee_id) {
                row.marketing_employee_id = String(unit.marketing_employee_id);
                row.marketing_commission_type = unit.marketing_commission_type || 'percentage';
                row.marketing_commission_rate = unit.marketing_commission_rate !== null && unit.marketing_commission_rate !== undefined ? unit.marketing_commission_rate : 0;
                row.marketing_is_override = false;
            } else {
                row.marketing_employee_id = '';
                row.marketing_commission_type = 'percentage';
                row.marketing_commission_rate = '';
                row.marketing_is_override = false;
            }
            this.recalculateRowMarketingCommission(index, mode);
            this.recalculateAllTotals(mode);
        },
        onRowMarketingEmployeeSelect(index, empId, mode = 'add') {
            const row = this.forms[mode]?.units?.[index];
            if (!row) return;
            const nextId = empId ? String(empId) : '';
            row.marketing_employee_id = nextId;
            if (!nextId) {
                row.marketing_commission_type = 'percentage';
                row.marketing_commission_rate = '';
                row.marketing_commission_amount = 0;
                row.marketing_is_override = false;
                this.recalculateAllTotals(mode);
                return;
            }
            const unit = (this.availableUnits[mode] || []).find(u => u.id == row.unit_id);
            if (unit && unit.marketing_employee_id && String(unit.marketing_employee_id) === nextId) {
                row.marketing_commission_type = unit.marketing_commission_type || 'percentage';
                row.marketing_commission_rate = unit.marketing_commission_rate !== null && unit.marketing_commission_rate !== undefined ? unit.marketing_commission_rate : 0;
                row.marketing_is_override = false;
            } else {
                const emp = (this.marketingEmployeesList || []).find(e => String(e.id) === nextId);
                row.marketing_commission_type = emp?.commission_type || 'percentage';
                row.marketing_commission_rate = emp && emp.commission_rate !== null && emp.commission_rate !== undefined ? emp.commission_rate : 0;
                row.marketing_is_override = true;
            }
            this.recalculateRowMarketingCommission(index, mode);
            this.recalculateAllTotals(mode);
        },
        recalculateRowMarketingCommission(index, mode = 'add') {
            const row = this.forms[mode]?.units?.[index];
            if (!row) return 0;
            if (mode === 'edit' && this.activeSale && this.activeSale.marketing_commission_locked) {
                return parseFloat(row.marketing_commission_amount) || 0;
            }
            if (!row.marketing_employee_id) {
                row.marketing_commission_amount = 0;
                return 0;
            }
            const unitBase = parseFloat(row.base_amount || row.sale_amount) || 0;
            const rate = parseFloat(row.marketing_commission_rate) || 0;
            const type = row.marketing_commission_type || 'percentage';
            row.marketing_commission_amount = type === 'fixed'
                ? Math.round(rate * 100) / 100
                : Math.round((unitBase * (rate / 100)) * 100) / 100;
            return row.marketing_commission_amount;
        },
        onGetRowArea(index, mode = 'add') {
            const row = this.forms[mode].units[index];
            if (!row || !row.unit_id) return '—';
            const unit = (this.availableUnits[mode] || []).find(u => u.id == row.unit_id);
            if (!unit) {
                if (mode === 'edit' && this.activeSale) {
                    const activeSU = (this.activeSale.sale_units || []).find(su => su.unit_id == row.unit_id);
                    const uObj = activeSU?.unit || (this.activeSale.unit_id == row.unit_id ? this.activeSale.unit : null);
                    if (uObj) {
                        return uObj.built_up_area || '—';
                    }
                }
                return '—';
            }
            return unit.built_up_area || '—';
        },
        getFilteredUnits(mode, search = '') {
            const s = (search || '').toLowerCase().trim();
            const sortFn = (a, b) => {
                const fA = a.floor_number !== undefined && a.floor_number !== null ? Number(a.floor_number) : 0;
                const fB = b.floor_number !== undefined && b.floor_number !== null ? Number(b.floor_number) : 0;
                if (fA !== fB) return fA - fB;
                return (a.door_no || '').localeCompare(b.door_no || '', undefined, { numeric: true, sensitivity: 'base' });
            };
            const unitsList = (this.availableUnits[mode] || []).slice().sort(sortFn);
            if (!s) return unitsList;

            const sClean = s.replace(/[\s\-_]+/g, '');
            const searchWords = s.split(/\s+/).filter(Boolean);

            return unitsList.filter(u => {
                const doorNo = (u.door_no || '').toLowerCase();
                const doorNoClean = doorNo.replace(/[\s\-_]+/g, '');
                const floorName = (u.floor_name || '').toLowerCase();
                const floorNameClean = floorName.replace(/[\s\-_]+/g, '');
                const typeName = (u.unit_type_name || '').toLowerCase();
                const category = (u.unit_type_category || '').toLowerCase();

                // 1. Direct clean match on door number (e.g., 'g 2' matches 'G 2', 'G-2', 'G2')
                if (sClean && doorNoClean.includes(sClean)) return true;
                if (doorNo.includes(s)) return true;

                // 2. Direct clean match on floor name
                if (sClean && floorNameClean.includes(sClean)) return true;
                if (floorName.includes(s)) return true;

                // 3. Multi-word search: each search word must match
                return searchWords.every(word => {
                    const wClean = word.replace(/[\s\-_]+/g, '');
                    if (!wClean) return true;

                    // Short words (<= 2 chars like 'g' or '2') match only against door_no or floor_name to prevent false matches inside 'parking'
                    if (word.length <= 2) {
                        return doorNoClean.includes(wClean) || doorNo.includes(word) || floorNameClean.includes(wClean) || floorName.includes(word);
                    }

                    const combined = `${doorNo} ${floorName} ${typeName} ${category}`;
                    return combined.includes(word);
                });
            });
        },
        getFloorGroups(mode, search = '') {
            const filtered = this.getFilteredUnits(mode, search);
            const groups = [];
            const map = {};
            filtered.forEach(u => {
                const key = u.floor_name || 'Other';
                if (!map[key]) {
                    map[key] = { floor: key, units: [] };
                    groups.push(map[key]);
                }
                map[key].units.push(u);
            });
            return groups;
        },
        onRowRateChange(index, mode = 'add') {
            // Expected Rate change handler (if user explicitly modifies Expected Rate)
            const row = this.forms[mode].units[index];
            if (!row.sale_rate_per_sqft) {
                row.sale_rate_per_sqft = row.rate_per_sqft;
                this.onRowSaleRateChange(index, mode);
            }
        },
        onRowSaleRateChange(index, mode = 'add') {
            const row = this.forms[mode].units[index];
            const unit = this.availableUnits[mode].find(u => u.id == row.unit_id);
            const rate = parseFloat(row.sale_rate_per_sqft) || 0;
            const area = unit ? parseFloat(unit.built_up_area) || 0 : 0;
            row.sale_amount = Math.round(rate * area * 100) / 100;
            this.recalculateRowGst(index, mode);
        },
        onRowSaleAmountChange(index, mode = 'add') {
            const row = this.forms[mode].units[index];
            const unit = this.availableUnits[mode].find(u => u.id == row.unit_id);
            const amount = parseFloat(row.sale_amount) || 0;
            const area = unit ? parseFloat(unit.built_up_area) || 0 : 0;
            if (area > 0) {
                row.sale_rate_per_sqft = Math.round((amount / area) * 100) / 100;
            }
            this.recalculateRowGst(index, mode);
        },
        recalculateRowGst(index, mode = 'add') {
            const row = this.forms[mode].units[index];
            const entered = parseFloat(row.sale_amount) || 0;
            const pctStr = (row.gst_percentage !== null && row.gst_percentage !== undefined) ? String(row.gst_percentage).trim() : '';
            const pct = parseFloat(row.gst_percentage) || 0;

            if (pctStr !== '' && pct > 0 && entered > 0) {
                const gst = Math.round(entered * (pct / 100) * 100) / 100;
                row.base_amount = entered;
                row.gst_amount = gst;
                row.total_amount = Math.round((entered + gst) * 100) / 100;
                row.gst_type = 'exclusive';
            } else {
                row.base_amount = entered;
                row.gst_percentage = (pctStr === '' || pct === 0) ? '' : row.gst_percentage;
                row.gst_amount = (pctStr === '' || pct === 0) ? '' : (row.gst_amount || '');
                row.total_amount = Math.round((entered + (parseFloat(row.gst_amount) || 0)) * 100) / 100;
                row.gst_type = (row.gst_amount && parseFloat(row.gst_amount) > 0) ? 'exclusive' : 'none';
            }
            this.recalculateAllTotals(mode);
        },
        recalculateRowGstFromAmount(index, mode = 'add') {
            const row = this.forms[mode].units[index];
            const entered = parseFloat(row.sale_amount) || 0;
            const gstAmtStr = (row.gst_amount !== null && row.gst_amount !== undefined) ? String(row.gst_amount).trim() : '';
            const gstAmt = parseFloat(row.gst_amount) || 0;

            if (gstAmtStr !== '' && gstAmt > 0 && entered > 0) {
                row.gst_percentage = Math.round((gstAmt / entered * 100) * 100) / 100;
                row.base_amount = entered;
                row.total_amount = Math.round((entered + gstAmt) * 100) / 100;
                row.gst_type = 'exclusive';
            } else {
                row.gst_percentage = '';
                row.base_amount = entered;
                row.gst_amount = (gstAmtStr === '' || gstAmt === 0) ? '' : row.gst_amount;
                row.total_amount = entered;
                row.gst_type = 'none';
            }
            this.recalculateAllTotals(mode);
        },
        recalculateRowBrokerage(index, mode = 'add') {
            const row = this.forms[mode].units[index];
            const total = parseFloat(row.total_amount) || parseFloat(row.sale_amount) || 0;
            const value = parseFloat(row.brokerage_value) || 0;
            if (!this.forms[mode].broker_involved || !row.broker_involved || !value) {
                row.brokerage_amount = 0;
                return;
            }
            row.brokerage_amount = row.brokerage_type === 'percentage'
                ? Math.round(total * (value / 100) * 100) / 100
                : Math.round(value * 100) / 100;
        },
        addExtraWorkRow(mode = 'add') {
            if (!this.forms[mode].extra_works) {
                this.forms[mode].extra_works = [];
            }
            this.forms[mode].extra_works.push({
                description: '', amount: '', gst_type: 'none', gst_percentage: '', gst_amount: 0, line_total: 0
            });
            this.recalculateAllTotals(mode);
        },
        removeExtraWorkRow(index, mode = 'add') {
            this.forms[mode].extra_works.splice(index, 1);
            this.recalculateAllTotals(mode);
        },
        recalculateExtraWorkRowGst(index, mode = 'add') {
            const row = this.forms[mode].extra_works[index];
            const entered = parseFloat(row.amount) || 0;
            const type = row.gst_type || 'none';
            let pct = parseFloat(row.gst_percentage) || 0;
            let gst = 0;
            let total = 0;

            if (type === 'none') {
                pct = 0;
                row.gst_percentage = 0;
            }

            if (type === 'exclusive') {
                gst = Math.round(entered * (pct / 100) * 100) / 100;
                total = Math.round((entered + gst) * 100) / 100;
            } else if (type === 'inclusive') {
                const base = entered / (1 + (pct / 100));
                gst = Math.round((entered - base) * 100) / 100;
                total = entered;
            } else {
                gst = 0;
                total = entered;
            }
            row.gst_amount = gst;
            row.line_total = total;
            this.recalculateAllTotals(mode);
        },
        recalculateAllTotals(mode = 'add') {
            let unitBase = 0;
            let unitGst = 0;
            let parkingBase = 0;
            let parkingGst = 0;
            let totalBase = 0;
            let totalGst = 0;
            let totalVal = 0;

            let totalMarketingCommission = 0;
            if (this.forms[mode].units) {
                this.forms[mode].units.forEach((row, index) => {
                    const base = parseFloat(row.base_amount || row.sale_amount) || 0;
                    const gst = parseFloat(row.gst_amount) || 0;
                    const total = parseFloat(row.total_amount) || (base + gst);

                    if (this.isRowParking(index, mode)) {
                        parkingBase += base;
                        parkingGst += gst;
                    } else {
                        unitBase += base;
                        unitGst += gst;
                    }
                    totalBase += base;
                    totalGst += gst;
                    totalVal += total;
                    if (mode === 'add' || !(this.activeSale && this.activeSale.marketing_commission_locked)) {
                        totalMarketingCommission += this.recalculateRowMarketingCommission(index, mode);
                    } else {
                        totalMarketingCommission += (parseFloat(row.marketing_commission_amount) || 0);
                    }
                });
            }
            if (mode === 'edit' && this.activeSale && this.activeSale.marketing_commission_locked) {
                this.forms[mode].marketing_commission_amount = parseFloat(this.activeSale.marketing_commission_amount) || Math.round(totalMarketingCommission * 100) / 100;
            } else {
                this.forms[mode].marketing_commission_amount = Math.round(totalMarketingCommission * 100) / 100;
            }

            let extraBase = 0;
            let extraGst = 0;
            let extraVal = 0;
            if (this.forms[mode].extra_works) {
                this.forms[mode].extra_works.forEach((row) => {
                    const line_total = parseFloat(row.line_total) || 0;
                    const gst = parseFloat(row.gst_amount) || 0;
                    const base = line_total > 0 ? (line_total - gst) : (parseFloat(row.amount) || 0);
                    extraBase += base;
                    extraGst += gst;
                    extraVal += (base + gst);
                });
            }

            let totalBrokerage = 0;
            if (this.forms[mode].broker_involved) {
                const bVal = parseFloat(this.forms[mode].brokerage_value) || 0;
                const bType = this.forms[mode].brokerage_type || 'percentage';
                if (bType === 'percentage') {
                    totalBrokerage = totalBase * (bVal / 100);
                } else {
                    totalBrokerage = bVal;
                }
            }

            this.forms[mode].unit_base_amount = Math.round(unitBase * 100) / 100;
            this.forms[mode].unit_gst_amount = Math.round(unitGst * 100) / 100;
            this.forms[mode].parking_base_amount = Math.round(parkingBase * 100) / 100;
            this.forms[mode].parking_gst_amount = Math.round(parkingGst * 100) / 100;
            this.forms[mode].extra_base_amount = Math.round(extraBase * 100) / 100;
            this.forms[mode].extra_gst_amount = Math.round(extraGst * 100) / 100;

            this.forms[mode].base_amount = Math.round((totalBase + extraBase) * 100) / 100;
            this.forms[mode].gst_amount = Math.round((totalGst + extraGst) * 100) / 100;
            const grossVal = Math.round((totalVal + extraVal) * 100) / 100;
            const discount = parseFloat(this.forms[mode].final_discount) || 0;
            this.forms[mode].total_amount = grossVal;
            this.forms[mode].total_contract_value = Math.max(0, Math.round((grossVal - discount) * 100) / 100);
            this.forms[mode].brokerage_amount = Math.round(totalBrokerage * 100) / 100;
            this.forms[mode].sale_amount = Math.round(totalBase * 100) / 100;

            const paid = parseFloat(this.forms[mode].initial_payment_amount) || 0;
            const totalContract = this.forms[mode].total_contract_value || 0;
            this.forms[mode].remaining_balance = Math.max(0, Math.round((totalContract - paid) * 100) / 100);
            if (totalContract > 0) {
                this.forms[mode].initial_payment_percentage = Math.round((paid / totalContract * 100) * 100) / 100;
            }
        },
        loadUnitsForProject(mode) {
            const projectId = this.forms[mode].project_id;
            this.availableUnits[mode] = [];
            this.selectedUnit[mode] = null;
            this.forms[mode].unit_id = '';
            if (!projectId) return;
            fetch(`{{ url('sales/available-units') }}/${projectId}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => { this.availableUnits[mode] = data.units; })
            .catch(err => console.error(err));
        },
        onUnitSelect(mode) {
            const unit = this.availableUnits[mode].find(u => u.id == this.forms[mode].unit_id);
            this.selectedUnit[mode] = unit || null;
            if (unit) {
                const isParking = (unit.unit_type_name || '').toLowerCase() === 'parking' || (unit.unit_type_category || '').toLowerCase() === 'parking';
                if (isParking) {
                    this.forms[mode].rate_per_sqft = 0;
                    this.forms[mode].sale_amount = unit.expected_sale_amount || '';
                    this.recalculateGst(mode);
                    this.recalculateBrokerage(mode);
                } else {
                    this.forms[mode].rate_per_sqft = unit.expected_rate_per_sqft || '';
                    this.onRateChange(mode);
                }
            }
        },
        onRateChange(mode) {
            const unit = this.selectedUnit[mode];
            const rate = parseFloat(this.forms[mode].rate_per_sqft) || 0;
            const area = unit ? parseFloat(unit.built_up_area) || 0 : 0;
            this.forms[mode].sale_amount = Math.round(rate * area * 100) / 100;
            this.recalculateGst(mode);
            this.recalculateBrokerage(mode);
        },
        saleDifference(mode) {
            const unit = this.selectedUnit[mode];
            const expected = unit ? parseFloat(unit.expected_sale_amount) || 0 : 0;
            const agreed = parseFloat(this.forms[mode].sale_amount) || 0;
            return Math.round((agreed - expected) * 100) / 100;
        },
        getRowDifference(index, mode = 'add') {
            const row = (this.forms[mode].units || [])[index];
            if (!row) return 0;
            
            let expectedAmt = 0;
            if (this.isRowParking(index, mode)) {
                expectedAmt = parseFloat(row.expected_sale_amount) || 0;
            } else {
                const unit = (this.availableUnits[mode] || []).find(u => u.id == row.unit_id);
                const area = unit ? (parseFloat(unit.built_up_area) || 0) : (parseFloat(row.built_up_area) || 0);
                const expectedRate = parseFloat(row.rate_per_sqft) || 0;
                expectedAmt = Math.round(expectedRate * area * 100) / 100;
            }
            
            const agreedAmt = parseFloat(row.sale_amount) || 0;
            return Math.round((agreedAmt - expectedAmt) * 100) / 100;
        },
        getTotalDifference(mode = 'add') {
            let totalDiff = 0;
            (this.forms[mode].units || []).forEach((row, index) => {
                totalDiff += this.getRowDifference(index, mode);
            });
            return Math.round(totalDiff * 100) / 100;
        },
        recalculateBrokerage(mode) {
            this.recalculateAllTotals(mode);
        },
        onBrokerSelect(mode) {
            const form = this.forms[mode];
            const broker = this.brokerList.find(b => b.id == form.broker_id);
            if (broker && form.brokerage_type === 'percentage' && broker.default_commission_pct !== null) {
                form.brokerage_value = broker.default_commission_pct;
            }
            this.recalculateBrokerage(mode);
        },
        onBrokerageTypeChange(mode) {
            const form = this.forms[mode];
            if (form.brokerage_type === 'percentage') {
                const broker = this.brokerList.find(b => b.id == form.broker_id);
                form.brokerage_value = (broker && broker.default_commission_pct !== null) ? broker.default_commission_pct : '';
            } else {
                form.brokerage_value = '';
            }
            this.recalculateBrokerage(mode);
        },
        recalculateBalance(mode) {
            const form = this.forms[mode];
            const total = parseFloat(form.total_amount) || parseFloat(form.sale_amount) || 0;
            if (form.initial_payment_percentage !== '' && form.initial_payment_percentage !== undefined) {
                const pct = parseFloat(form.initial_payment_percentage) || 0;
                form.initial_payment_amount = Math.round((total * pct / 100) * 100) / 100;
            }
            const paid = parseFloat(form.initial_payment_amount) || 0;
            form.remaining_balance = Math.max(0, Math.round((total - paid) * 100) / 100);
        },
        updateInitialPaymentFromPercentage(mode, event = null) {
            const form = this.forms[mode];
            const total = parseFloat(form.total_amount) || parseFloat(form.sale_amount) || 0;
            const pct = parseFloat(form.initial_payment_percentage) || 0;

            form.initial_payment_amount = Math.round((total * pct / 100) * 100) / 100;
            const paid = parseFloat(form.initial_payment_amount) || 0;
            form.remaining_balance = Math.max(0, Math.round((total - paid) * 100) / 100);
        },
        updateInitialPaymentFromAmount(mode, event = null) {
            const form = this.forms[mode];
            const total = parseFloat(form.total_amount) || parseFloat(form.sale_amount) || 0;
            const paid = parseFloat(form.initial_payment_amount) || 0;

            if (total > 0) {
                form.initial_payment_percentage = Math.round((paid / total * 100) * 100) / 100;
            } else {
                form.initial_payment_percentage = '';
            }
            form.remaining_balance = Math.max(0, Math.round((total - paid) * 100) / 100);
        },
        openQuickAddCustomer() {
            this.quickCustomer = { name: '', email: '', phone: '' };
            this.quickCustomerErrors = {};
            this.modals.quickCustomer.open = true;
        },
        submitQuickCustomer() {
            fetch('{{ route('customers.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(this.quickCustomer)
            })
            .then(async res => {
                let data = await res.json();
                if (res.status === 422) {
                    this.quickCustomerErrors = data.errors || {};
                } else if (!res.ok) {
                    this.showToast(data.error || 'Failed to add customer.', 'error');
                } else {
                    this.customerList.push({ id: data.customer.id, name: data.customer.name, email: data.customer.email, phone: data.customer.phone });
                    this.forms.add.customer_id = data.customer.id;
                    this.modals.quickCustomer.open = false;
                    this.showToast('Customer added and selected.');
                }
            })
            .catch(err => { console.error(err); this.showToast('Network error.', 'error'); });
        },
        openQuickAddBroker(mode = 'add') {
            this.quickBrokerMode = mode;
            this.quickBroker = { name: '', default_commission_pct: '2.00' };
            this.quickBrokerErrors = {};
            this.modals.quickBroker.open = true;
        },
        submitQuickBroker() {
            fetch('{{ route('brokers.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(this.quickBroker)
            })
            .then(async res => {
                let data = await res.json();
                if (res.status === 422) {
                    this.quickBrokerErrors = data.errors || {};
                } else if (!res.ok) {
                    this.showToast(data.message || data.error || 'Failed to add broker.', 'error');
                } else {
                    const newBroker = {
                        id: data.broker.id,
                        name: data.broker.name,
                        default_commission_pct: data.broker.default_commission_pct !== undefined ? data.broker.default_commission_pct : Number(this.quickBroker.default_commission_pct)
                    };
                    this.brokerList.push(newBroker);
                    const mode = this.quickBrokerMode || 'add';
                    this.forms[mode].broker_id = newBroker.id;
                    this.onBrokerSelect(mode);
                    this.modals.quickBroker.open = false;
                    this.showToast('Broker added and selected.');
                }
            })
            .catch(err => { console.error(err); this.showToast('Network error.', 'error'); });
        },
        getFilteredCustomersList(search = '') {
            const q = (search || '').toLowerCase().trim();
            if (!q) return this.customerList;
            return this.customerList.filter(c => 
                (c.name && c.name.toLowerCase().includes(q)) || 
                (c.phone && c.phone.toLowerCase().includes(q))
            );
        },
        getSelectedCustomer() {
            if (!this.forms.add || !this.forms.add.customer_id) return null;
            return this.customerList.find(c => c.id == this.forms.add.customer_id) || null;
        },
        selectCustomer(customer) {
            if (this.forms.add) {
                this.forms.add.customer_id = customer ? customer.id : '';
            }
            this.customerDropdownOpen = false;
            this.customerSearch = '';
        },
        recalculateGst(mode) {
            const form = this.forms[mode];
            const entered = parseFloat(form.sale_amount) || 0;
            if (form.gst_type === 'exclusive') {
                const gst = Math.round(entered * 0.18 * 100) / 100;
                form.base_amount = entered;
                form.gst_amount = gst;
                form.total_amount = Math.round((entered + gst) * 100) / 100;
            } else if (form.gst_type === 'inclusive') {
                const gst = Math.round(entered * 18 / 118 * 100) / 100;
                form.base_amount = Math.round((entered - gst) * 100) / 100;
                form.gst_amount = gst;
                form.total_amount = entered;
            } else {
                form.base_amount = entered;
                form.gst_amount = 0;
                form.total_amount = entered;
            }
            this.recalculateBrokerage(mode);
            this.recalculateBalance(mode);
        },
        openAddModal() {
            this.errors = {};
            this.availableUnits.add = [];
            this.selectedUnit.add = null;
            this.forms.add = {
                project_id: '{{ request('project_id') }}', customer_id: '', broker_id: '',
                agreement_date: new Date().toISOString().split('T')[0], registration_date: '',
                gst_amount: 0, base_amount: '', total_amount: '', final_discount: 0,
                broker_involved: false, brokerage_amount: 0, brokerage_status: 'pending',
                brokerage_type: 'percentage', brokerage_value: '',
                marketing_commission_amount: 0,
                initial_payment_amount: 0, initial_payment_percentage: '', payment_mode: 'Cash', reference_no: '', bank_id: '', initial_payment_date: new Date().toISOString().split('T')[0],
                payment_plan: 'lump_sum', emi_type: 'equal', emi_installment_count: 12, emi_frequency: 'monthly', first_installment_date: (() => { const d = new Date(); const day = d.getDate(); d.setMonth(d.getMonth() + 1); if (d.getDate() !== day) d.setDate(0); return d.toISOString().split('T')[0]; })(), milestones: [], remaining_balance: 0,
                notes: '',
                units: [],
                extra_works: []
            };
            this.addUnitRow();
            this.modals.add.open = true;
            if (this.forms.add.project_id) {
                this.loadUnitsForProject('add');
            }
        },
        closeAddModal() { this.modals.add.open = false; },
        submitAddSale() {
            this.errors = {};
            let hasError = false;

            const paidAdd = parseFloat(this.forms.add.initial_payment_amount) || 0;
            const totalAdd = parseFloat(this.forms.add.total_contract_value) || parseFloat(this.forms.add.total_amount) || parseFloat(this.forms.add.sale_amount) || 0;
            if (totalAdd > 0 && paidAdd > totalAdd) {
                this.showToast('Initial payment cannot exceed Total Contract Value. Please enter a lesser amount.', 'error');
                hasError = true;
            }

            if (!this.forms.add.project_id) {
                this.errors.project_id = ['The project field is required.'];
                hasError = true;
            }
            if (!this.forms.add.customer_id) {
                this.errors.customer_id = ['Please select a customer.'];
                hasError = true;
            }
            if (!this.forms.add.agreement_date) {
                this.errors.agreement_date = ['Please enter agreement date.'];
                hasError = true;
            }
            if (!this.forms.add.units || this.forms.add.units.length === 0) {
                this.showToast('Please add at least one unit row.', 'error');
                hasError = true;
            } else {
                this.forms.add.units.forEach((u, idx) => {
                    if (!u.unit_id) {
                        this.errors['units.' + idx + '.unit_id'] = ['Please select a unit.'];
                        hasError = true;
                    }
                    if (!u.sale_amount || parseFloat(u.sale_amount) <= 0) {
                        this.errors['units.' + idx + '.sale_amount'] = ['Please enter agreed sale amount.'];
                        hasError = true;
                    }
                });
            }

            if (hasError) {
                this.showToast('Please fill all required fields highlighted below.', 'error');
                this.$nextTick(() => {
                    if (this.$refs.addModalScroll) {
                        this.$refs.addModalScroll.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                    const firstErrInput = document.querySelector('[x-ref="addModalScroll"] .border-rose-500');
                    if (firstErrInput) {
                        firstErrInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        if (typeof firstErrInput.focus === 'function') firstErrInput.focus();
                    }
                });
                return;
            }

            fetch('{{ route('sales.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(this.forms.add)
            })
            .then(async res => {
                let data = await res.json();
                if (res.status === 422) { 
                    this.errors = data.errors || {}; 
                    this.showToast('Please resolve validation errors.', 'error');
                    this.$nextTick(() => {
                        if (this.$refs.addModalScroll) {
                            this.$refs.addModalScroll.scrollTo({ top: 0, behavior: 'smooth' });
                        }
                        const firstErrInput = document.querySelector('[x-ref="addModalScroll"] .border-rose-500');
                        if (firstErrInput) {
                            firstErrInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            if (typeof firstErrInput.focus === 'function') firstErrInput.focus();
                        }
                    });
                }
                else if (!res.ok) { this.showToast(data.error || 'Server error.', 'error'); }
                else { 
                    if (window.showSuccessModal) {
                        window.showSuccessModal('Sale Created!', 'New Sale Booked', 'The sale contract has been created successfully.', 'Sale recorded successfully.');
                    } else {
                        this.showToast('Sale recorded successfully.'); 
                    }
                    this.closeAddModal(); 
                    this.fetchSales(); 
                }
            })
            .catch(err => { console.error(err); this.showToast('Network error.', 'error'); });
        },
        openEditModal(saleId) {
            const existingRow = (this.sales || []).find(s => Number(s.id) === Number(saleId));
            if (existingRow && this.isSaleLocked(existingRow)) {
                this.showToast('This sale is inside an active Lock In Period and cannot be edited.', 'error');
                return;
            }
            this.errors = {};
            fetch(`{{ url('sales') }}/${saleId}/json`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                if (this.isSaleLocked(data.sale)) {
                    this.showToast('This sale is inside an active Lock In Period and cannot be edited.', 'error');
                    return;
                }
                this.activeSale = data.sale;
                this.selectedUnit.edit = this.activeSale.unit ? {
                    id: this.activeSale.unit.id,
                    door_no: this.activeSale.unit.door_no,
                    floor_name: this.activeSale.unit.floor ? this.activeSale.unit.floor.name : '',
                    built_up_area: this.activeSale.unit.built_up_area,
                    expected_rate_per_sqft: this.activeSale.unit.expected_rate_per_sqft,
                    expected_sale_amount: this.activeSale.unit.expected_sale_amount,
                    unit_type_name: this.activeSale.unit.unit_type ? this.activeSale.unit.unit_type.name : '',
                    unit_type_category: this.activeSale.unit.unit_type ? this.activeSale.unit.unit_type.category : ''
                } : null;
                const initialReceipt = this.activeSale.receipts ? this.activeSale.receipts.find(r => r.remarks === 'Initial payment at sale creation') : null;
                this.forms.edit = {
                    project_id: this.activeSale.project_id,
                    unit_id: this.activeSale.unit_id,
                    customer_id: this.activeSale.customer_id,
                    sale_date: this.activeSale.sale_date ? this.activeSale.sale_date.split('T')[0] : '',
                    agreement_date: this.activeSale.sale_date ? this.activeSale.sale_date.split('T')[0] : '',
                    registration_date: this.activeSale.registration_date ? this.activeSale.registration_date.split('T')[0] : '',
                    rate_per_sqft: this.activeSale.rate_per_sqft || '',
                    sale_amount: this.activeSale.sale_amount,
                    gst_type: this.activeSale.gst_type || 'none',
                    gst_percentage: this.activeSale.gst_percentage || '',
                    gst_amount: this.activeSale.gst_amount,
                    base_amount: this.activeSale.base_amount,
                    total_amount: this.activeSale.total_amount,
                    final_discount: parseFloat(this.activeSale.final_discount) || 0,
                    broker_involved: this.activeSale.brokerage ? true : false,
                    broker_id: this.activeSale.brokerage ? this.activeSale.brokerage.broker_id : '',
                    brokerage_type: this.activeSale.brokerage ? this.activeSale.brokerage.commission_type : 'percentage',
                    brokerage_value: this.activeSale.brokerage ? (this.activeSale.brokerage.commission_type === 'percentage' ? this.activeSale.brokerage.commission_percent : this.activeSale.brokerage.commission_amount) : '',
                    brokerage_amount: this.activeSale.brokerage ? this.activeSale.brokerage.commission_amount : 0,
                    brokerage_status: this.activeSale.brokerage ? this.activeSale.brokerage.status : 'pending',
                    marketing_employee_id: this.activeSale.marketing_employee_id || '',
                    marketing_commission_type: this.activeSale.marketing_commission_type || '',
                    marketing_commission_rate: this.activeSale.marketing_commission_rate ?? '',
                    marketing_commission_amount: this.activeSale.marketing_commission_amount || 0,
                    marketing_commission_locked: !!this.activeSale.marketing_commission_locked,
                    initial_payment_amount: initialReceipt ? initialReceipt.amount : 0,
                    initial_payment_percentage: (initialReceipt && this.activeSale.total_amount > 0) ? Math.round((parseFloat(initialReceipt.amount) / parseFloat(this.activeSale.total_amount) * 100) * 100) / 100 : '',
                    payment_mode: initialReceipt ? initialReceipt.payment_mode : 'Cash',
                    reference_no: initialReceipt ? initialReceipt.reference_no || '' : '',
                    bank_id: initialReceipt ? initialReceipt.bank_id || '' : '',
                    initial_payment_date: initialReceipt ? (initialReceipt.receipt_date ? initialReceipt.receipt_date.split('T')[0] : '') : '',
                    payment_plan: this.activeSale.payment_plan || 'lump_sum',
                    emi_installment_count: this.activeSale.emi_installment_count || 12,
                    emi_frequency: this.activeSale.emi_frequency || 'monthly',
                    first_installment_date: this.activeSale.first_installment_date ? this.activeSale.first_installment_date.split('T')[0] : (() => { const d = new Date(); const day = d.getDate(); d.setMonth(d.getMonth() + 1); if (d.getDate() !== day) d.setDate(0); return d.toISOString().split('T')[0]; })(),
                    remaining_balance: this.activeSale.remaining_balance || 0,
                    notes: this.activeSale.notes,
                    units: []
                };
                // Populate existing extra works
                if (this.activeSale.extra_works && this.activeSale.extra_works.length > 0) {
                    this.forms.edit.extra_works = this.activeSale.extra_works.map(ew => {
                        const isInclusive = ew.gst_type === 'inclusive';
                        const displayAmt = isInclusive ? parseFloat(ew.line_total) : parseFloat(ew.amount);
                        return {
                            description: ew.description,
                            amount: displayAmt,
                            gst_type: ew.gst_type || 'none',
                            gst_percentage: ew.gst_percentage,
                            gst_amount: ew.gst_amount,
                            line_total: ew.line_total
                        };
                    });
                } else {
                    this.forms.edit.extra_works = [];
                }
                // Populate existing units
                if (this.activeSale.sale_units && this.activeSale.sale_units.length > 0) {
                    this.forms.edit.units = this.activeSale.sale_units.map(su => {
                        return {
                            id: su.id,
                            unit_id: su.unit_id,
                            wing: su.wing || '',
                            rate_per_sqft: su.unit ? su.unit.expected_rate_per_sqft : su.rate_per_sqft,
                            sale_rate_per_sqft: su.rate_per_sqft,
                            expected_sale_amount: su.unit ? su.unit.expected_sale_amount : su.base_amount,
                            sale_amount: su.base_amount,
                            gst_type: su.gst_type,
                            gst_percentage: su.gst_percentage,
                            gst_amount: su.gst_amount,
                            base_amount: su.base_amount,
                            total_amount: su.line_total,
                            broker_involved: parseFloat(su.brokerage_amount) > 0,
                            brokerage_type: su.brokerage_type || 'percentage',
                            brokerage_value: su.brokerage_value || '',
                            brokerage_amount: su.brokerage_amount || 0,
                            marketing_employee_id: su.marketing_employee_id || '',
                            marketing_employee_name: su.marketing_employee ? su.marketing_employee.name : '',
                            marketing_commission_type: su.marketing_commission_type || 'percentage',
                            marketing_commission_rate: su.marketing_commission_rate ?? '',
                            marketing_commission_amount: su.marketing_commission_amount || 0,
                            marketing_commission_locked: !!su.marketing_commission_locked
                        };
                    });
                } else if (this.activeSale.unit_id) {
                    this.forms.edit.units.push({
                        id: null,
                        unit_id: this.activeSale.unit_id,
                        wing: '',
                        rate_per_sqft: this.activeSale.unit ? this.activeSale.unit.expected_rate_per_sqft : this.activeSale.rate_per_sqft,
                        sale_rate_per_sqft: this.activeSale.rate_per_sqft,
                        expected_sale_amount: this.activeSale.unit ? this.activeSale.unit.expected_sale_amount : this.activeSale.sale_amount,
                        sale_amount: this.activeSale.sale_amount,
                        gst_type: this.activeSale.gst_applicable ? 'exclusive' : 'none',
                        gst_percentage: this.activeSale.gst_applicable ? (this.activeSale.gst_percentage || '') : 0,
                        gst_amount: this.activeSale.gst_amount || 0,
                        base_amount: this.activeSale.base_amount || this.activeSale.sale_amount,
                        total_amount: this.activeSale.total_amount || this.activeSale.sale_amount,
                        broker_involved: this.activeSale.brokerage ? true : false,
                        brokerage_type: this.activeSale.brokerage ? this.activeSale.brokerage.commission_type : 'percentage',
                        brokerage_value: this.activeSale.brokerage ? (this.activeSale.brokerage.commission_type === 'percentage' ? this.activeSale.brokerage.commission_percent : this.activeSale.brokerage.commission_amount) : '',
                        brokerage_amount: this.activeSale.brokerage ? this.activeSale.brokerage.commission_amount : 0
                    });
                }
                // Calculate live summary totals immediately upon opening edit modal
                this.recalculateAllTotals('edit');

                // Pre-populate already booked units immediately so locked unit label never flickers before async fetch completes
                this.availableUnits.edit = [];
                this.forms.edit.units.forEach(u => {
                    if (u.unit_id && !this.availableUnits.edit.some(au => au.id == u.unit_id)) {
                        const activeSU = this.activeSale.sale_units?.find(su => su.unit_id == u.unit_id);
                        const unitObj = activeSU?.unit || this.activeSale.unit;
                        this.availableUnits.edit.push({
                            id: u.unit_id,
                            door_no: unitObj?.door_no || 'Current Unit',
                            floor_name: unitObj?.floor?.name || '',
                            floor_number: (unitObj?.floor?.floor_number !== undefined && unitObj?.floor?.floor_number !== null) ? Number(unitObj.floor.floor_number) : 0,
                            built_up_area: unitObj?.built_up_area || 0,
                            expected_rate_per_sqft: unitObj?.expected_rate_per_sqft || 0,
                            expected_sale_amount: unitObj?.expected_sale_amount || 0,
                            unit_type_name: unitObj?.unit_type?.name || '',
                            unit_type_category: unitObj?.unit_type?.category || ''
                        });
                    }
                });

                // Load available units for project
                if (this.forms.edit.project_id) {
                    const projectId = this.forms.edit.project_id;
                    fetch(`{{ url('sales/available-units') }}/${projectId}`, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    })
                    .then(res => res.json())
                    .then(data => { 
                        this.availableUnits.edit = data.units;
                        // Include already booked units for this sale in available units options
                        this.forms.edit.units.forEach(u => {
                            if (u.unit_id && !this.availableUnits.edit.some(au => au.id == u.unit_id)) {
                                const activeSU = this.activeSale.sale_units?.find(su => su.unit_id == u.unit_id);
                                const unitObj = activeSU?.unit || this.activeSale.unit;
                                
                                const door_no = unitObj?.door_no || 'Current Unit';
                                const floor_name = unitObj?.floor?.name || '';
                                const built_up_area = unitObj?.built_up_area || 0;
                                const expected_rate_per_sqft = unitObj?.expected_rate_per_sqft || 0;
                                const expected_sale_amount = unitObj?.expected_sale_amount || 0;
                                const unit_type_name = unitObj?.unit_type?.name || '';
                                const unit_type_category = unitObj?.unit_type?.category || '';
                                
                                const floor_number = (unitObj?.floor?.floor_number !== undefined && unitObj?.floor?.floor_number !== null) ? Number(unitObj.floor.floor_number) : 0;
                                
                                this.availableUnits.edit.push({
                                    id: u.unit_id,
                                    door_no: door_no,
                                    floor_name: floor_name,
                                    floor_number: floor_number,
                                    built_up_area: built_up_area,
                                    expected_rate_per_sqft: expected_rate_per_sqft,
                                    expected_sale_amount: expected_sale_amount,
                                    unit_type_name: unit_type_name,
                                    unit_type_category: unit_type_category
                                });
                            }
                        });
                        this.availableUnits.edit.sort((a, b) => {
                            const fA = a.floor_number !== undefined ? Number(a.floor_number) : 0;
                            const fB = b.floor_number !== undefined ? Number(b.floor_number) : 0;
                            if (fA !== fB) return fA - fB;
                            return (a.door_no || '').localeCompare(b.door_no || '', undefined, { numeric: true, sensitivity: 'base' });
                        });
                        this.recalculateAllTotals('edit');
                    })
                    .catch(err => console.error(err));
                }
                this.modals.edit.open = true;
                this.originalEditMeta = {
                    registration_date: this.forms.edit.registration_date || '',
                    notes: this.forms.edit.notes || ''
                };
                if (this.isEditFinanciallyRestricted) {
                    this.errors = { financial_lock: [this.editRestrictionMessage] };
                }
            })
            .catch(err => { console.error(err); this.showToast('Failed to load sale.', 'error'); });
        },
        closeEditModal() { this.modals.edit.open = false; this.statusChange.pending = false; this.errors = {}; },
        submitEditSale() {
            if (this.isEditFinanciallyRestricted) {
                const regDate = this.forms.edit.registration_date || '';
                const notes = this.forms.edit.notes || '';
                if (regDate === this.originalEditMeta.registration_date && notes === this.originalEditMeta.notes) {
                    this.errors = { financial_lock: [this.editRestrictionMessage] };
                    this.$refs.editModalScroll?.scrollTo({ top: 0, behavior: 'smooth' });
                    return;
                }
            }
            const paidEdit = parseFloat(this.forms.edit.initial_payment_amount) || 0;
            const totalEdit = parseFloat(this.forms.edit.total_contract_value) || parseFloat(this.forms.edit.total_amount) || parseFloat(this.forms.edit.sale_amount) || 0;
            if (totalEdit > 0 && paidEdit > totalEdit) {
                this.showToast('Initial payment cannot exceed Total Contract Value. Please enter a lesser amount.', 'error');
                return;
            }
            fetch(`{{ url('sales') }}/${this.activeSale.id}/update`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(this.forms.edit)
            })
            .then(async res => {
                let data = await res.json();
                if (res.status === 422) {
                    this.errors = data.errors || {};
                    const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    const errMsg = firstErr || data.message || 'Validation failed.';
                    this.showToast(errMsg, 'error');
                    this.$refs.editModalScroll?.scrollTo({ top: 0, behavior: 'smooth' });
                }
                else if (!res.ok) { this.showToast(data.message || data.error || 'Server error.', 'error'); }
                else { 
                    if (window.showSuccessModal) {
                        window.showSuccessModal('Sale Updated!', 'Sale Saved', 'The sale details have been updated successfully.', 'Sale record updated successfully.');
                    } else {
                        this.showToast('Sale updated successfully.');
                    }
                    this.fetchSales(); this.closeEditModal(); 
                }
            })
            .catch(err => { console.error(err); this.showToast('Network error.', 'error'); });
        },
        promptStatusChange(targetStatus) {
            this.statusChange = { pending: true, targetStatus, reason: '' };
        },
        confirmStatusChange() {
            if (!this.statusChange.reason) {
                this.showToast('A reason is required.', 'error');
                return;
            }
            fetch(`{{ url('sales') }}/${this.activeSale.id}/status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ status: this.statusChange.targetStatus, reason: this.statusChange.reason })
            })
            .then(async res => {
                let data = await res.json();
                if (!res.ok) { this.showToast(data.error || 'Failed to update status.', 'error'); }
                else {
                    if (window.showSuccessModal) {
                        window.showSuccessModal('Sale Status Updated!', 'Status Modified', 'The sale status has been updated successfully.', `Sale marked as ${this.statusChange.targetStatus}.`);
                    } else {
                        this.showToast(`Sale marked as ${this.statusChange.targetStatus}.`);
                    }
                    this.statusChange.pending = false;
                    this.fetchSales();
                    this.openEditModal(this.activeSale.id);
                }
            })
            .catch(err => { console.error(err); this.showToast('Network error.', 'error'); });
        },
        openViewModal(saleId) {
            fetch(`{{ url('sales') }}/${saleId}/json`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => { this.activeSale = data.sale; this.modals.view.open = true; })
            .catch(err => { console.error(err); this.showToast('Failed to load sale.', 'error'); });
        },
        closeViewModal() { this.modals.view.open = false; },
        numberToWords(num) {
            if (!num || isNaN(num) || parseFloat(num) <= 0) return '';
            if (typeof window.convertNumberToWords === 'function') {
                return window.convertNumberToWords(num);
            }
            return '';
        }
    };
}
window.salesApp = salesApp;
window.fmtIndian = function(value) {
    let num = Number(value || 0);
    if (isNaN(num)) return '₹0.00';
    return '₹' + num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};
</script>

<script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>
<script>
    let isExportingUnits = false;

    function buildUnitsWorksheet(workbook, sheetName, bannerTitle, sheetUnits, appData) {
        if (!sheetUnits || sheetUnits.length === 0) return;

        // Sanitize sheet name for Excel rules (max 31 chars, no special chars)
        const safeSheetName = (sheetName || 'Units').replace(/[\\/?*:[\]]/g, '').trim().substring(0, 31) || 'Units';

        const worksheet = workbook.addWorksheet(safeSheetName, {
            views: [{ showGridLines: true }]
        });

        // 12 Column Definitions (Without Actions column)
        worksheet.columns = [
            { header: 'FLOOR', key: 'floor', width: 15 },
            { header: 'FLOOR NO.', key: 'floor_no', width: 16 },
            { header: 'TYPE', key: 'type', width: 14 },
            { header: 'DOOR NO', key: 'door_no', width: 14 },
            { header: 'BUILT UP AREA (IN SQ FT)', key: 'built_up_area', width: 22 },
            { header: 'CARPET AREA (IN SQ FT)', key: 'carpet_area', width: 22 },
            { header: '₹ EXPECTED / SQ.FT', key: 'expected_rate', width: 20 },
            { header: '₹ EXPECTED SALE', key: 'expected_sale', width: 22 },
            { header: '₹ SALE PER SQ.FT', key: 'sale_rate', width: 20 },
            { header: '₹ SALE AMOUNT', key: 'sale_amount', width: 26 },
            { header: 'DIFFERENCE', key: 'difference', width: 18 },
            { header: 'STATUS', key: 'status', width: 16 }
        ];

        // 1. Top Title Banner Row (Row 1) - Center Aligned
        worksheet.spliceRows(1, 0, []); // Insert row 1
        
        worksheet.mergeCells('A1:L1');
        const titleCell = worksheet.getCell('A1');
        titleCell.value = bannerTitle;
        titleCell.font = { name: 'Calibri', size: 14, bold: true, color: { argb: 'FFFFFFFF' } };
        titleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
        titleCell.alignment = { horizontal: 'center', vertical: 'middle' };
        worksheet.getRow(1).height = 36;

        ['A1','B1','C1','D1','E1','F1','G1','H1','I1','J1','K1','L1'].forEach(cellCoord => {
            const c = worksheet.getCell(cellCoord);
            c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
        });

        // 2. Table Header Row (Row 2) - Brand Gold
        const headerRow = worksheet.getRow(2);
        headerRow.height = 30;
        headerRow.values = [
            'FLOOR',
            'FLOOR NO.',
            'TYPE',
            'DOOR NO',
            'BUILT UP AREA (IN SQ FT)',
            'CARPET AREA (IN SQ FT)',
            '₹ EXPECTED / SQ.FT',
            '₹ EXPECTED SALE',
            '₹ SALE PER SQ.FT',
            '₹ SALE AMOUNT',
            'DIFFERENCE',
            'STATUS'
        ];

        for (let col = 1; col <= 12; col++) {
            const cell = headerRow.getCell(col);
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFA38C29' } };
            cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
            cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
            cell.border = {
                top: { style: 'thin', color: { argb: 'FF8A7522' } },
                bottom: { style: 'medium', color: { argb: 'FF8A7522' } },
                left: { style: 'thin', color: { argb: 'FF8A7522' } },
                right: { style: 'thin', color: { argb: 'FF8A7522' } }
            };
        }

        // Helpers
        const fmtNum = (v) => v != null && v !== '' ? Number(v).toLocaleString('en-IN') : 'N/A';
        const fmtMoney = (v) => {
            if (v == null || v === '') return 'N/A';
            const num = Number(v);
            if (isNaN(num)) return v;
            if (num < 0) {
                return '₹ -' + Math.abs(num).toLocaleString('en-IN');
            }
            return '₹' + num.toLocaleString('en-IN');
        };
        const fmtArea = (v) => v != null && v !== '' ? Number(v).toLocaleString('en-IN') + ' Sq Ft' : 'N/A';

        // Group units by floor
        let groups = [];
        let currentFloorId = null;
        let currentGroup = null;
        for (let unit of sheetUnits) {
            let floorId = unit.floor ? unit.floor.id : (unit.floor_id || 'default');
            let floorName = unit.floor ? unit.floor.name : (unit.floor_name || 'Ground Floor');
            if (floorId !== currentFloorId) {
                currentFloorId = floorId;
                currentGroup = {
                    floor_id: floorId,
                    floor_name: floorName,
                    units: []
                };
                groups.push(currentGroup);
            }
            currentGroup.units.push(unit);
        }

        // 3. Populate Data Rows Floor-by-Floor
        let currentRowIdx = 3;

        groups.forEach((group) => {
            const startRow = currentRowIdx;
            const endRow = currentRowIdx + group.units.length - 1;
            const floorDisplayName = (group.floor_name || 'Floor').toUpperCase();

            group.units.forEach((unit, uIdx) => {
                const row = worksheet.getRow(currentRowIdx);
                const isParkingUnit = unit.unit_type && (
                    (unit.unit_type.name || '').toLowerCase() === 'parking' || 
                    (unit.unit_type.category || '').toLowerCase() === 'parking'
                );

                const floorName = unit.floor ? unit.floor.name : group.floor_name;
                const unitTypeName = unit.unit_type ? unit.unit_type.name : '';
                const doorNo = unit.door_no || '';
                const builtUpArea = fmtArea(unit.built_up_area);
                const carpetArea = fmtArea(unit.carpet_area);
                const expRate = isParkingUnit ? 'N/A' : fmtMoney(unit.expected_rate_per_sqft);
                const expSale = fmtMoney(unit.expected_sale_amount);
                const saleRate = isParkingUnit ? 'N/A' : (unit.sale_rate_per_sqft ? fmtMoney(unit.sale_rate_per_sqft) : 'N/A');

                let activeSale = null;
                if (appData && typeof appData.getUnitActiveSale === 'function') {
                    activeSale = appData.getUnitActiveSale(unit);
                } else if (unit.sale) {
                    activeSale = unit.sale;
                } else if (unit.sale_units && unit.sale_units.length > 0) {
                    const asu = unit.sale_units.find(su => su.sale && su.sale.status === 'active');
                    if (asu) activeSale = asu.sale;
                }

                let unitSaleVal = unit.sale_amount;
                if (isParkingUnit) {
                    if ((!unitSaleVal || Number(unitSaleVal) <= 0) && unit.sale_units && unit.sale_units.length > 0) {
                        const su = unit.sale_units.find(s => activeSale && s.sale_id === activeSale.id);
                        if (su && su.line_total) unitSaleVal = su.line_total;
                    }
                } else if (unit.status === 'sold' && activeSale && activeSale.total_amount != null) {
                    unitSaleVal = activeSale.total_amount;
                }
                const totalContractVal = unitSaleVal;
                let saleAmount = totalContractVal ? fmtMoney(totalContractVal) : 'N/A';
                const isSold = (unit.status || '').toLowerCase() === 'sold';
                let customerLabel = '';
                if (isSold && activeSale && activeSale.customer && activeSale.customer.name) {
                    customerLabel = '\nSOLD TO: ' + activeSale.customer.name.toUpperCase();
                    saleAmount += customerLabel;
                }

                const diffVal = (isSold && unit.expected_sale_amount != null && totalContractVal != null) ? (Number(unit.expected_sale_amount) - Number(totalContractVal)) : unit.difference;
                const diff = fmtMoney(diffVal);
                const rawStatus = (unit.status || 'available').toLowerCase();
                const statusDisplay = rawStatus.charAt(0).toUpperCase() + rawStatus.slice(1);

                row.values = [
                    uIdx === 0 ? floorDisplayName : '', // Col 1: Floor
                    floorName,                          // Col 2: Floor No.
                    unitTypeName,                       // Col 3: Type
                    doorNo,                             // Col 4: Door No
                    builtUpArea,                        // Col 5: Built Up Area
                    carpetArea,                         // Col 6: Carpet Area
                    expRate,                            // Col 7: Expected / Sq.Ft
                    expSale,                            // Col 8: Expected Sale
                    saleRate,                           // Col 9: Sale Per Sq.Ft
                    saleAmount,                         // Col 10: Sale Amount
                    diff,                               // Col 11: Difference
                    statusDisplay                       // Col 12: Status
                ];

                row.height = isSold && customerLabel ? 38 : 28;
                const isLastInFloor = uIdx === group.units.length - 1;

                // Style Columns B to L (Cols 2 to 12)
                for (let col = 2; col <= 12; col++) {
                    const cell = row.getCell(col);
                    cell.font = { name: 'Calibri', size: 10, color: { argb: 'FF1E293B' } };
                    cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                    
                    cell.border = {
                        top: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                        bottom: { style: isLastInFloor ? 'medium' : 'thin', color: isLastInFloor ? { argb: 'FFA38C29' } : { argb: 'FFE2E8F0' } },
                        left: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                        right: { style: 'thin', color: { argb: 'FFE2E8F0' } }
                    };

                    // Subtle alternating row tint
                    if (uIdx % 2 === 1) {
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFBFBFA' } };
                    }

                    // Door No Bold
                    if (col === 4) {
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF0F172A' } };
                    }

                    // Expected Sale Bold Emerald
                    if (col === 8) {
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF047857' } };
                    }

                    // Sale Amount
                    if (col === 10) {
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: isSold ? { argb: 'FF047857' } : { argb: 'FF64748B' } };
                    }

                    // Difference styling (highlight negative difference if any)
                    if (col === 11) {
                        const numDiff = Number(unit.difference);
                        if (!isNaN(numDiff) && numDiff < 0) {
                            cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFDC2626' } };
                        }
                    }

                    // Status Badge Color
                    if (col === 12) {
                        if (rawStatus === 'sold') {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFEE2E2' } };
                            cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FFBE123C' } };
                        } else if (rawStatus === 'available') {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFDCFCE7' } };
                            cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FF047857' } };
                        } else if (rawStatus === 'blocked') {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFEF3C7' } };
                            cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FFB45309' } };
                        } else if (rawStatus === 'booked') {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE0E7FF' } };
                            cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FF4338CA' } };
                        }
                    }
                }

                currentRowIdx++;
            });

            // Merge Column A for Floor with Smart Orientation & Warm Gold Styling
            if (endRow >= startRow) {
                if (endRow > startRow) {
                    worksheet.mergeCells(startRow, 1, endRow, 1);
                }
                const floorCell = worksheet.getCell(startRow, 1);
                floorCell.value = floorDisplayName;
                floorCell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF1E293B' } };
                floorCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF6F1DF' } };

                const useVerticalRotation = group.units.length >= 3;
                floorCell.alignment = {
                    vertical: 'middle',
                    horizontal: 'center',
                    textRotation: useVerticalRotation ? 90 : 0,
                    wrapText: true
                };

                for (let r = startRow; r <= endRow; r++) {
                    const c = worksheet.getCell(r, 1);
                    c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF6F1DF' } };
                    c.border = {
                        top: r === startRow ? { style: 'medium', color: { argb: 'FFA38C29' } } : { style: 'thin', color: { argb: 'FFE6DEC8' } },
                        bottom: r === endRow ? { style: 'medium', color: { argb: 'FFA38C29' } } : { style: 'thin', color: { argb: 'FFE6DEC8' } },
                        left: { style: 'medium', color: { argb: 'FFA38C29' } },
                        right: { style: 'medium', color: { argb: 'FFA38C29' } }
                    };
                }
            }
        });

        // 4. Bottom Footer Banner Row (Row N+1)
        const footerRowIdx = currentRowIdx;
        worksheet.mergeCells(`A${footerRowIdx}:L${footerRowIdx}`);
        const footLeft = worksheet.getCell(`A${footerRowIdx}`);
        footLeft.value = `Total Units: ${sheetUnits.length}`;
        footLeft.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
        footLeft.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
        footLeft.alignment = { horizontal: 'center', vertical: 'middle' };
        worksheet.getRow(footerRowIdx).height = 32;

        ['A','B','C','D','E','F','G','H','I','J','K','L'].forEach(c => {
            const cell = worksheet.getCell(`${c}${footerRowIdx}`);
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
        });
    }

    async function exportUnitsExcel() {
        if (isExportingUnits) return;
        isExportingUnits = true;

        try {
            let appData = null;
            try {
                const rootEl = document.querySelector('[x-data*="salesApp"]');
                if (rootEl && window.Alpine) {
                    appData = window.Alpine.$data(rootEl);
                }
            } catch (e) {
                console.warn('Alpine $data retrieval:', e);
            }

            const projectId = appData?.filters?.project_id || '';
            const projectNameUpper = (appData?.selectedFilterProjectName || 'PROJECT').toUpperCase();
            const filename = `Unit_Report.xlsx`;

            // Fetch units for current project from API
            const url = projectId ? `{{ url('units') }}?project=${projectId}` : `{{ url('units') }}`;
            const res = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const data = await res.json();
            const units = Array.isArray(data.units) ? data.units : [];

            if (units.length === 0) {
                alert("No units available to export for this project.");
                return;
            }

            // Create workbook
            const workbook = new ExcelJS.Workbook();
            workbook.creator = 'Hindustan ERP';
            workbook.lastModifiedBy = 'Hindustan ERP';
            workbook.created = new Date();
            workbook.modified = new Date();

            // 1. Primary Sheet: All Units Master
            buildUnitsWorksheet(
                workbook,
                'All Units',
                `${projectNameUpper} - UNIT REPORT`,
                units,
                appData
            );

            // 2. Unit Type Wise Breakup Sheets (e.g. Shop, Apartment, Parking)
            const typeMap = {};
            units.forEach(unit => {
                const typeName = unit.unit_type ? unit.unit_type.name : 'Other';
                if (!typeMap[typeName]) {
                    typeMap[typeName] = [];
                }
                typeMap[typeName].push(unit);
            });

            // Generate a dedicated tab for each Unit Type
            Object.keys(typeMap).forEach(typeName => {
                const typeUnits = typeMap[typeName];
                const sheetTitle = `${projectNameUpper} - ${typeName.toUpperCase()} REPORT`;
                buildUnitsWorksheet(
                    workbook,
                    typeName,
                    sheetTitle,
                    typeUnits,
                    appData
                );
            });

            // Write workbook and download
            const buffer = await workbook.xlsx.writeBuffer();
            const blob = new Blob([buffer], { type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" });
            const blobUrl = window.URL.createObjectURL(blob);
            const anchor = document.createElement("a");
            anchor.href = blobUrl;
            anchor.download = filename;
            anchor.click();
            window.URL.revokeObjectURL(blobUrl);
        } catch (err) {
            console.error('Export units error:', err);
            alert("Failed to export unit report.");
        } finally {
            setTimeout(() => {
                isExportingUnits = false;
            }, 1000);
        }
    }

    let isExportingSales = false;

    async function exportSalesReport() {
        if (isExportingSales) return;
        isExportingSales = true;

        try {
            let appData = null;
            try {
                const rootEl = document.querySelector('[x-data*="salesApp"]');
                if (rootEl && window.Alpine) {
                    appData = window.Alpine.$data(rootEl);
                }
            } catch (e) {
                console.warn('Alpine $data retrieval:', e);
            }

            const projectId = appData?.filters?.project_id || '';
            const projectNameUpper = (appData?.selectedFilterProjectName || 'PROJECT').toUpperCase();
            const filename = `Sale_Report.xlsx`;

            // Always ensure the table has the fresh data for the selected project
            try {
                const tableUrl = projectId ? `{{ route('sales.excel-table') }}?project_id=${projectId}` : `{{ route('sales.excel-table') }}`;
                const res = await fetch(tableUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (res.ok) {
                    const html = await res.text();
                    const container = document.getElementById('salesExcelContainer');
                    if (container) {
                        container.innerHTML = html;
                    }
                }
            } catch (fetchErr) {
                console.warn('Could not refresh sales excel table via API:', fetchErr);
            }

            const table = document.querySelector("#salesExcelTable");
            if (!table) {
                alert("No sale report table available to export.");
                return;
            }

            // Create workbook and worksheet
            const workbook = new ExcelJS.Workbook();
            const sheetName = 'Sale Report';
            const worksheet = workbook.addWorksheet(sheetName);

            // Configure views and page setups
            worksheet.views = [{ state: 'frozen', xSplit: 2, ySplit: 3, activePane: 'bottomRight' }];
            worksheet.pageSetup = {
                paperSize: 8, // A3
                orientation: 'landscape',
                fitToPage: true,
                fitToWidth: 1,
                fitToHeight: 0
            };
            worksheet.pageSetup.printTitles = '1:3';

            // Set column widths from colgroup/cols
            const cols = table.querySelectorAll("colgroup col");
            if (cols.length > 0) {
                worksheet.columns = Array.from(cols).map((col) => {
                    const widthPt = col.style.width || col.getAttribute("width");
                    let widthVal = 15;
                    if (widthPt) {
                        const match = widthPt.match(/[\d\.]+/);
                        if (match) {
                            const val = parseFloat(match[0]);
                            if (widthPt.includes("pt")) {
                                widthVal = val / 6.5;
                            } else {
                                widthVal = val / 7.5;
                            }
                        }
                    }
                    return { width: Math.max(widthVal, 8) };
                });
            }

            // Helper to convert CSS color to Hex
            function cssColorToHex(cssColor) {
                if (!cssColor) return null;
                cssColor = cssColor.trim();
                if (cssColor.startsWith('#')) {
                    let hex = cssColor.substring(1);
                    if (hex.length === 3) {
                        hex = hex.split('').map(c => c + c).join('');
                    }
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
                const nameMap = {
                    'white': 'FFFFFFFF',
                    'black': 'FF000000',
                    'red': 'FFFF0000',
                    'green': 'FF00FF00',
                    'blue': 'FF0000FF'
                };
                return nameMap[cssColor.toLowerCase()] || null;
            }

            // Parse grid rows and cells
            const rows = table.querySelectorAll("tr");
            const mergedCells = [];

            function isMerged(r, c) {
                return mergedCells.some(m => r >= m.s.r && r <= m.e.r && c >= m.s.c && c <= m.e.c);
            }

            rows.forEach((tr, rIdx) => {
                const sheetRow = worksheet.getRow(rIdx + 1);
                
                const heightAttr = tr.getAttribute("height") || tr.style.height;
                if (heightAttr) {
                    const match = heightAttr.match(/[\d\.]+/);
                    if (match) {
                        sheetRow.height = parseFloat(match[0]);
                    }
                }

                const cells = tr.cells;
                let colIdx = 1;

                for (let cIdx = 0; cIdx < cells.length; cIdx++) {
                    const cell = cells[cIdx];

                    while (isMerged(rIdx + 1, colIdx)) {
                        colIdx++;
                    }

                    const colspan = parseInt(cell.getAttribute("colspan")) || 1;
                    const rowspan = parseInt(cell.getAttribute("rowspan")) || 1;

                    if (colspan > 1 || rowspan > 1) {
                        worksheet.mergeCells(rIdx + 1, colIdx, rIdx + rowspan, colIdx + colspan - 1);
                        mergedCells.push({
                            s: { r: rIdx + 1, c: colIdx },
                            e: { r: rIdx + rowspan, c: colIdx + colspan - 1 }
                        });
                    }

                    const excelCell = worksheet.getCell(rIdx + 1, colIdx);
                    const rawVal = cell.textContent ? cell.textContent.trim() : '';

                    const bgColorAttr = cell.getAttribute("bgcolor") || cell.style.backgroundColor;
                    const bgColorHex = cssColorToHex(bgColorAttr);
                    
                    const textColorAttr = cell.style.color;
                    const textColorHex = cssColorToHex(textColorAttr) || 'FF000000';

                    const isBold = cell.tagName === 'TH' || cell.style.fontWeight === 'bold';
                    const fontSizeMatch = (cell.style.fontSize || '').match(/[\d\.]+/);
                    const fontSize = fontSizeMatch ? parseFloat(fontSizeMatch[0]) : 10;

                    let horizAlign = cell.style.textAlign || 'center';
                    if (horizAlign === 'start') horizAlign = 'center';
                    if (horizAlign === 'end') horizAlign = 'center';

                    let vertAlign = cell.style.verticalAlign || 'middle';
                    const numberFormat = cell.style.msoNumberFormat || '';
                    
                    if (numberFormat.includes('dd-mmm-yyyy') || numberFormat.includes('dd\\-mmm\\-yyyy')) {
                        if (rawVal && /^\d{4}-\d{2}-\d{2}$/.test(rawVal)) {
                            excelCell.value = new Date(rawVal);
                        } else {
                            excelCell.value = rawVal;
                        }
                        excelCell.numFormat = 'dd-mmm-yyyy';
                    } else if (numberFormat.includes('0\\.0%') || numberFormat.includes('0.0%')) {
                        const parsedFloat = parseFloat(rawVal);
                        if (!isNaN(parsedFloat)) {
                            excelCell.value = parsedFloat;
                        } else {
                            excelCell.value = rawVal;
                        }
                        excelCell.numFormat = '0.0%';
                    } else if (numberFormat.includes('\\#\\,\\#\\#0') || numberFormat.includes('#,##0')) {
                        const cleanVal = rawVal.replace(/[^\d\.\-]/g, '');
                        const parsedNum = parseFloat(cleanVal);
                        if (rawVal && !isNaN(parsedNum)) {
                            excelCell.value = parsedNum;
                        } else {
                            excelCell.value = '';
                        }
                        excelCell.numFormat = '#,##0';
                    } else {
                        if (rawVal && /^\-?\d+(\.\d+)?$/.test(rawVal)) {
                            excelCell.value = parseFloat(rawVal);
                        } else {
                            excelCell.value = rawVal;
                        }
                    }

                    excelCell.font = {
                        name: 'Calibri',
                        size: fontSize,
                        bold: isBold,
                        color: { argb: textColorHex }
                    };

                    if (bgColorHex) {
                        excelCell.fill = {
                            type: 'pattern',
                            pattern: 'solid',
                            fgColor: { argb: bgColorHex }
                        };
                    }

                    excelCell.alignment = {
                        horizontal: horizAlign || 'center',
                        vertical: vertAlign,
                        wrapText: true
                    };

                    excelCell.border = {
                        top: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                        left: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                        bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                        right: { style: 'thin', color: { argb: 'FFCBD5E1' } }
                    };

                    colIdx += colspan;
                }
            });

            // Write workbook and download
            const data = await workbook.xlsx.writeBuffer();
            const blob = new Blob([data], { type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" });
            const url = window.URL.createObjectURL(blob);
            const anchor = document.createElement("a");
            anchor.href = url;
            anchor.download = filename;
            anchor.click();
            window.URL.revokeObjectURL(url);
        } catch (err) {
            console.error('Export sales error:', err);
            alert("Failed to export sales report.");
        } finally {
            setTimeout(() => { isExportingSales = false; }, 1000);
        }
    }

    // Export aliases
    window.exportSalesReport = exportSalesReport;
    window.exportCurrentTable = exportSalesReport;
    window.exportUnitsExcel = exportUnitsExcel;
</script>
@include('partials.amount-words-tooltip')
</x-erp-layout>
