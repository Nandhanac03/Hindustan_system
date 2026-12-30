<x-erp-layout title="Partner Statement & Equity Ledger" headerTitle="Business Reports Center">

<div class="max-w-[1800px] mx-auto space-y-6" x-data="partnerStatementApp()" x-init="init()">

    @include('reports.partials.nav')

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6">
        
        {{-- Header & Reports Export Bar --}}
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Partner Statement & Equity Ledger</h1>
                <p class="text-xs text-slate-500 font-medium mt-1">Track partner profit share, payouts and current balance owed.</p>
            </div>
            
            <div class="flex flex-wrap items-center gap-2.5">
                
                {{-- 1. Combined Export Excel Button --}}
                <button type="button" @click="exportExcel()"
                        class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black uppercase tracking-wider rounded-xl transition-all duration-200 flex items-center gap-2 shadow-sm hover:shadow-md cursor-pointer whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>EXPORT EXCEL</span>
                </button>

                {{-- 2. Export PDF Button --}}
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

                {{-- 3. Record Partner Payout Button --}}
                <button @click="openPayoutModal()" 
                        class="px-4 py-2.5 bg-[#a38c29] hover:bg-[#8e7a23] text-white text-xs font-black uppercase tracking-wider rounded-xl transition-all duration-200 flex items-center gap-2 shadow-md hover:shadow-lg hover:-translate-y-0.5 cursor-pointer whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    <span>Record Partner Payout</span>
                </button>

            </div>
        </div>

        @if(session('success'))
            <div class="p-4 bg-[#a38c29]/10 border border-[#a38c29]/30 rounded-2xl flex items-center justify-between text-[#7c691c] text-xs font-bold shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        {{-- 3 Metric KPI Cards Grid (Clean & Balanced Layout) --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            
            {{-- Card 1: Agreed Equity Share --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#a38c29]/50 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(163,140,41,0.15)] cursor-pointer">
                <div class="flex flex-wrap items-start justify-between gap-2 mb-3 relative z-10">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] border border-[#a38c29]/20 transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Agreed Equity Share</span>
                    </div>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-slate-900 tracking-tight block group-hover:text-[#a38c29] transition-colors duration-300" x-text="agreedProfitShareFormatted">
                        {{ number_format($agreedProfitShare, 1) }}%
                    </span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium">As per Partnership Agreement</p>
                </div>
            </div>

            {{-- Card 2: Total Capital Contributed --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-emerald-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(16,185,129,0.15)] cursor-pointer">
                <div class="flex flex-wrap items-start justify-between gap-2 mb-3 relative z-10">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100/60 transition-all duration-300 group-hover:bg-emerald-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Total Capital Contributed</span>
                    </div>
                </div>
                <div class="relative z-10 mt-1">
                    <span :data-amt-words="totalCapitalContributed ?? 0" class="text-2xl font-black text-emerald-600 font-mono tracking-tight block group-hover:text-emerald-700 transition-colors duration-300 cursor-help" x-text="formatCurrency(totalCapitalContributed)">
                        Rs. {{ number_format($totalCapitalContributed, 0) }}
                    </span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Total capital injected into projects</p>
                </div>
            </div>

            {{-- Card 3: Total Payouts Released --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-rose-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-rose-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(244,63,94,0.15)] cursor-pointer">
                <div class="flex flex-wrap items-start justify-between gap-2 mb-3 relative z-10">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 border border-rose-100/60 transition-all duration-300 group-hover:bg-rose-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Total Payouts Released</span>
                    </div>
                </div>
                <div class="relative z-10 mt-1">
                    <span :data-amt-words="totalPayoutsReleased ?? 0" class="text-2xl font-black text-rose-600 font-mono tracking-tight block group-hover:text-rose-700 transition-colors duration-300 cursor-help" x-text="formatCurrency(totalPayoutsReleased)">
                        Rs. {{ number_format($totalPayoutsReleased, 0) }}
                    </span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Total profit payouts / drawings released to date</p>
                </div>
            </div>

        </div>

        {{-- ── ULTRA-CLEAN MODERN LIGHT SEARCH & FILTER PANEL (NO PAGE REFRESH NEEDED) ── --}}
        <div class="erp-filter-card">
            <div class="erp-filter-container">
                <div class="erp-filter-grid-6">
                    
                    {{-- 1. Live Instant Search Input --}}
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="text" x-model="filters.search" @input="currentPage = 1; triggerLoadingEffect()" placeholder="Search ref, partner, memo..." autocomplete="off"
                               class="w-full erp-search-input pl-10 pr-9">
                        <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center" x-show="filters.search && filters.search.length > 0" style="display: none;">
                            <button type="button" @click="filters.search = ''; currentPage = 1; triggerLoadingEffect()" class="p-1 rounded-md bg-slate-200/70 hover:bg-rose-500 hover:text-white text-slate-600 transition cursor-pointer" title="Clear Search">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- 2. Partner Filter (Custom Popover) --}}
                    <div class="relative w-full" 
                         x-data="{ 
                            open: false, 
                            search: '',
                            getSelectedName() {
                                if (!filters.partner_id) return '— All Partners —';
                                const part = partners.find(x => String(x.id) === String(filters.partner_id));
                                return part ? part.name : '— All Partners —';
                            },
                            getFilteredList() {
                                if (!this.search) return partners;
                                const s = this.search.toLowerCase();
                                return partners.filter(p => p.name.toLowerCase().includes(s));
                            },
                            select(id) {
                                filters.partner_id = id;
                                currentPage = 1;
                                this.open = false;
                                this.search = '';
                                triggerLoadingEffect();
                            },
                            clear() {
                                filters.partner_id = '';
                                currentPage = 1;
                                this.open = false;
                                this.search = '';
                                triggerLoadingEffect();
                            }
                         }" 
                         @click.outside="open = false">
                        <button type="button"
                                @click="open = !open; if(open) { $nextTick(() => $refs.partSearchInput?.focus()); }"
                                class="erp-dropdown-trigger"
                                :class="open ? 'active' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="filters.partner_id ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getSelectedName()">— All Partners —</span>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="filters.partner_id">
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
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10" x-show="partners.length > 5">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    <input type="text" x-model="search" x-ref="partSearchInput" placeholder="Search partner..." 
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                           @keydown.escape="open = false">
                                    <template x-if="search">
                                        <button type="button" @click="search = ''; $refs.partSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>

                            {{-- All Partners Option --}}
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                <div @click="clear()" 
                                     class="erp-dropdown-option"
                                     :class="!filters.partner_id ? 'selected-all' : ''">
                                    <span>— All Partners —</span>
                                </div>
                                <template x-for="p in getFilteredList()" :key="p.id">
                                    <div @click="select(p.id)" 
                                         class="erp-dropdown-option"
                                         :class="String(filters.partner_id) === String(p.id) ? 'selected' : ''">
                                        <span class="truncate" x-text="p.name"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Project Filter (Custom Popover) --}}
                    <div class="relative w-full" 
                         x-data="{ 
                            open: false, 
                            search: '',
                            getSelectedName() {
                                if (!filters.project_id) return '— All Projects —';
                                const proj = projects.find(x => String(x.id) === String(filters.project_id));
                                return proj ? proj.name : '— All Projects —';
                            },
                            getFilteredList() {
                                if (!this.search) return projects;
                                const s = this.search.toLowerCase();
                                return projects.filter(p => p.name.toLowerCase().includes(s));
                            },
                            select(id) {
                                filters.project_id = id;
                                currentPage = 1;
                                this.open = false;
                                this.search = '';
                                triggerLoadingEffect();
                            },
                            clear() {
                                filters.project_id = '';
                                currentPage = 1;
                                this.open = false;
                                this.search = '';
                                triggerLoadingEffect();
                            }
                         }" 
                         @click.outside="open = false">
                        <button type="button"
                                @click="open = !open; if(open) { $nextTick(() => $refs.projSearchInput?.focus()); }"
                                class="erp-dropdown-trigger"
                                :class="open ? 'active' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="filters.project_id ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getSelectedName()">— All Projects —</span>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="filters.project_id">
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
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10" x-show="projects.length > 5">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    <input type="text" x-model="search" x-ref="projSearchInput" placeholder="Search project..." 
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                           @keydown.escape="open = false">
                                    <template x-if="search">
                                        <button type="button" @click="search = ''; $refs.projSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>

                            {{-- All Projects Option --}}
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                <div @click="clear()" 
                                     class="erp-dropdown-option"
                                     :class="!filters.project_id ? 'selected-all' : ''">
                                    <span>— All Projects —</span>
                                </div>
                                <template x-for="p in getFilteredList()" :key="p.id">
                                    <div @click="select(p.id)" 
                                         class="erp-dropdown-option"
                                         :class="String(filters.project_id) === String(p.id) ? 'selected' : ''">
                                        <span class="truncate" x-text="p.name"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- 4. Financial Year / Period Filter (Custom Popover) --}}
                    <div class="relative w-full" 
                         x-data="{ 
                            open: false, 
                            getRangeLabel() {
                                if (filters.date_range === 'this_month') return 'This Month';
                                if (filters.date_range === 'this_quarter') return 'This Quarter';
                                if (filters.date_range === 'custom') return 'Custom Date Range';
                                if (filters.date_range === 'inception' || !filters.date_range || filters.date_range === 'All') return 'All Financial Years';
                                const matched = financialYearsList.find(f => f.value === filters.date_range || f.label === filters.date_range);
                                return matched ? matched.label : filters.date_range;
                            },
                            select(val) {
                                filters.date_range = val;
                                handleDateRangeChange();
                                this.open = false;
                            }
                         }" 
                         @click.outside="open = false">
                        <button type="button" @click="open = !open"
                                class="erp-dropdown-trigger"
                                :class="open ? 'active' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span class="truncate text-xs font-bold text-slate-800" x-text="getRangeLabel()">All Financial Years</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="filters.date_range && filters.date_range !== 'inception' && filters.date_range !== 'All'">
                                    <span @click.stop="select('inception')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Financial Year / Period">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        <div x-show="open" x-cloak class="erp-dropdown-popover">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-60">
                                <div @click="select('inception')" class="erp-dropdown-option" :class="filters.date_range === 'inception' || !filters.date_range || filters.date_range === 'All' ? 'selected-all' : ''">
                                    <span>All Financial Years (Inception)</span>
                                </div>
                                <template x-for="fy in financialYearsList" :key="fy.value">
                                    <div @click="select(fy.value)" class="erp-dropdown-option" :class="filters.date_range === fy.value ? 'selected' : ''">
                                        <span x-text="fy.label"></span>
                                        <span class="text-[10px] text-slate-400 font-mono" x-text="fy.range"></span>
                                    </div>
                                </template>
                                <div @click="select('this_month')" class="erp-dropdown-option" :class="filters.date_range === 'this_month' ? 'selected' : ''">
                                    <span>This Month</span>
                                </div>
                                <div @click="select('this_quarter')" class="erp-dropdown-option" :class="filters.date_range === 'this_quarter' ? 'selected' : ''">
                                    <span>This Quarter</span>
                                </div>
                                <div @click="select('custom')" class="erp-dropdown-option" :class="filters.date_range === 'custom' ? 'selected' : ''">
                                    <span>Custom Date Range</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 5. From Date --}}
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <input type="date" x-model="filters.from_date" @change="onManualDateChange()"
                               title="From Date"
                               class="w-full erp-input erp-date-input">
                    </div>

                    {{-- 6. To Date --}}
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <input type="date" x-model="filters.to_date" @change="onManualDateChange()"
                               title="To Date"
                               class="w-full erp-input erp-date-input">
                    </div>

                </div>

                {{-- Signature Gold RESET FILTERS Button --}}
                <div class="shrink-0 flex items-center">
                    <button type="button" @click="resetFilters()"
                            class="theme-btn h-[38px] px-5 py-2 text-xs font-extrabold flex items-center justify-center gap-2 rounded-xl transition-all shadow-sm shrink-0 uppercase tracking-wider group active:scale-95 cursor-pointer">
                        <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>RESET FILTERS</span>
                    </button>
                </div>

            </div>
        </div>

        {{-- Section A: Partner Payouts & Drawings Statement (Running Ledger) --}}
        <div class="relative bg-white border border-slate-200 rounded-2xl shadow-xs space-y-0">
            {{-- Loading Spinner Overlay --}}
            <div x-show="isLoading" x-cloak
                 class="absolute inset-0 bg-white/70 backdrop-blur-[1px] flex items-center justify-center z-30 transition-opacity rounded-2xl print:hidden"
                 style="display: none;">
                <div class="flex items-center gap-2.5 px-4 py-2.5 bg-slate-900/90 text-white rounded-xl shadow-xl text-xs font-bold">
                    <svg class="animate-spin w-4 h-4 text-[#a38c29]" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Updating Partner Statements...</span>
                </div>
            </div>
            <div class="bg-white px-5 py-3.5 border-b border-slate-200 flex items-center justify-between rounded-t-2xl">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-[#a38c29]/10 text-[#a38c29] flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    </div>
                    <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide">A. Partner Payouts & Drawings Statement</h2>
                </div>
                <span class="text-xs font-bold text-slate-400" x-text="filteredLedger.length + ' payout records found'"></span>
            </div>

            <div class="w-full overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse table-auto">
                    <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider sticky top-0 z-10">
                        <tr class="erp-table-header border-b border-slate-700 text-left">
                            <th class="px-2.5 py-3 erp-table-header border-r border-slate-600 whitespace-nowrap">Date</th>
                            <th class="px-2.5 py-3 erp-table-header border-r border-slate-600 whitespace-nowrap">Partner</th>
                            <th class="px-2.5 py-3 erp-table-header border-r border-slate-600 whitespace-nowrap">Voucher / Ref</th>
                            <th class="px-3 py-3 erp-table-header border-r border-slate-600">Description / Particulars</th>
                            <th class="px-2.5 py-3 erp-table-header border-r border-slate-600 text-center whitespace-nowrap">Payment Mode</th>
                            <th class="px-2.5 py-3 erp-table-header border-r border-slate-600 text-left whitespace-nowrap">Payout Amount<br><span class="text-[9px] font-normal opacity-80">(Debit - Rs.)</span></th>
                            <th class="px-2.5 py-3 erp-table-header border-r border-slate-600 text-left whitespace-nowrap">Cumulative Payout<br><span class="text-[9px] font-normal opacity-80">(Rs.)</span></th>
                            <th class="px-2 py-3 erp-table-header text-center w-20 whitespace-nowrap">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-slate-800">
                        <template x-for="(entry, index) in pagedLedger" :key="index">
                            <tr class="hover:bg-slate-50 transition-colors font-medium">
                                <td class="px-2.5 py-2.5 whitespace-nowrap text-slate-700 font-semibold border-r border-slate-100 text-xs" x-text="formatDate(entry.date)"></td>
                                <td class="px-2.5 py-2.5 font-bold text-slate-900 border-r border-slate-100 whitespace-nowrap text-xs" :title="entry.partner_name" x-text="entry.partner_name"></td>
                                <td class="px-2.5 py-2.5 font-mono text-slate-700 font-bold border-r border-slate-100 whitespace-nowrap text-[11px]" :title="entry.ref_no" x-text="entry.ref_no"></td>
                                <td class="px-3 py-2.5 font-semibold text-slate-800 border-r border-slate-100 text-xs leading-relaxed">
                                    <span class="break-words" x-text="entry.description"></span>
                                </td>
                                <td class="px-2.5 py-2.5 text-center border-r border-slate-100 whitespace-nowrap">
                                    <template x-if="entry.payment_mode">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[9px] font-extrabold tracking-wider uppercase border shadow-2xs"
                                              :class="{
                                                  'bg-emerald-50 text-emerald-700 border-emerald-200': entry.payment_mode === 'Bank Transfer' || (entry.payment_mode && entry.payment_mode.toLowerCase().includes('bank')) || (entry.payment_mode && entry.payment_mode.toLowerCase().includes('transfer')),
                                                  'bg-blue-50 text-blue-700 border-blue-200': entry.payment_mode === 'Cheque',
                                                  'bg-amber-50 text-amber-700 border-amber-200': entry.payment_mode === 'Cash',
                                                  'bg-purple-50 text-purple-700 border-purple-200': entry.payment_mode === 'UPI / Online' || entry.payment_mode === 'Online' || (entry.payment_mode && entry.payment_mode.toLowerCase().includes('upi'))
                                              }"
                                              x-text="entry.payment_mode">
                                        </span>
                                    </template>
                                    <template x-if="!entry.payment_mode">
                                        <span class="text-slate-400 text-[10px]">—</span>
                                    </template>
                                </td>
                                <td :data-amt-words="entry.debit || entry.amount || 0" class="px-2.5 py-2.5 text-left font-mono font-bold text-rose-600 border-r border-slate-100 whitespace-nowrap text-xs cursor-help" x-text="formatCurrency(entry.debit || entry.amount)"></td>
                                <td :data-amt-words="entry.running_balance ?? 0" class="px-2.5 py-2.5 text-left font-mono font-black text-slate-900 border-r border-slate-100 whitespace-nowrap text-xs cursor-help" x-text="formatCurrency(entry.running_balance)"></td>
                                <td class="px-2 py-2.5 text-center whitespace-nowrap" @click.stop>
                                    <div class="inline-flex items-center justify-center gap-1">
                                        {{-- View Transaction Modal Button --}}
                                        <button type="button" 
                                                @click.stop="openViewModal(entry)" 
                                                title="View Payout Details"
                                                class="p-1.5 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29]/20 text-[#a38c29] hover:text-[#8a7522] border border-[#a38c29]/20 hover:border-[#a38c29]/40 transition inline-flex items-center justify-center shadow-2xs cursor-pointer group active:scale-95"
                                                aria-label="View Payout Details">
                                            <svg class="w-3.5 h-3.5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </button>

                                        {{-- PDF / Print Receipt Icon Button (Green Theme Style matching Cheque Receipt Entry) --}}
                                        <button type="button" 
                                                @click="downloadReceiptPdf(entry)" 
                                                title="Download Payout Receipt"
                                                class="p-1.5 rounded-lg bg-[#09876B]/10 hover:bg-[#09876B]/20 text-[#09876B] hover:text-[#076852] border border-[#09876B]/20 hover:border-[#09876B]/40 transition inline-flex items-center justify-center shadow-2xs cursor-pointer group active:scale-95"
                                                aria-label="Download Payout Receipt">
                                            <svg class="w-3.5 h-3.5 text-[#09876B] transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11v6m0 0l-2-2m2 2l2-2"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <tr x-show="filteredLedger.length === 0">
                            <td colspan="8" class="px-5 py-8 text-center text-slate-400 font-semibold text-xs">
                                No payout records found matching the selected filter criteria.
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="bg-[#a38c29]/10 font-black text-slate-900 border-t-2 border-[#a38c29]/30">
                            <td colspan="5" class="px-3 py-2.5 uppercase tracking-wider text-slate-900 border-r border-slate-200 text-xs font-bold">TOTAL PAYOUTS RELEASED</td>
                            <td :data-amt-words="totalDebit ?? 0" class="px-2.5 py-2.5 text-left font-mono text-rose-600 border-r border-slate-200 whitespace-nowrap text-xs font-bold cursor-help" x-text="formatCurrency(totalDebit)"></td>
                            <td :data-amt-words="totalDebit ?? 0" class="px-2.5 py-2.5 text-left font-mono text-slate-900 font-black text-xs border-r border-slate-200 whitespace-nowrap cursor-help" x-text="formatCurrency(totalDebit)"></td>
                            <td class="px-2 py-2.5"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- ── Table Pagination (Polished ERP DataTable Bar) ── --}}
            <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl" x-show="filteredLedger.length > 0" style="display: none;">
                {{-- Left: Entries Info --}}
                <div class="flex flex-wrap items-center gap-3">
                    <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                        <span>
                            Showing
                            <span class="font-black text-slate-900 font-mono" x-text="filteredLedger.length > 0 ? ((currentPage - 1) * getEffectivePerPage() + 1) : 0"></span>
                            –
                            <span class="font-black text-slate-900 font-mono" x-text="Math.min(currentPage * getEffectivePerPage(), filteredLedger.length)"></span>
                            of
                            <span class="font-black text-[#8a7522] font-mono" x-text="filteredLedger.length"></span>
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

                        <template x-for="(p, pIdx) in getPageNumbers()" :key="'psapg-' + pIdx + '-' + p">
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

        {{-- Section B: Project-Wide Equity & Profit Distribution Matrix --}}
        <div class="bg-white border border-slate-200 rounded-2xl shadow-xs space-y-0">
            <div class="bg-white px-5 py-3.5 border-b border-slate-200 flex items-center justify-between rounded-t-2xl">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-[#a38c29]/10 text-[#a38c29] flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wide">B. Project-Wide Equity & Capital Position Matrix</h2>
                </div>
            </div>

            <div class="w-full overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse table-auto">
                    <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider sticky top-0 z-10">
                        <tr class="erp-table-header border-b border-slate-700 text-left">
                            <th class="px-3 py-3 erp-table-header border-r border-slate-600 whitespace-nowrap">Partner Name</th>
                            <th class="px-2 py-3 erp-table-header border-r border-slate-600 text-left whitespace-nowrap">Agreed Share<br><span class="text-[9px] font-normal opacity-80">(%)</span></th>
                            <th class="px-3 py-3 erp-table-header border-r border-slate-600 text-left whitespace-nowrap">Capital Contrib.<br><span class="text-[9px] font-normal opacity-80">(Rs.)</span></th>
                            <th class="px-3 py-3 erp-table-header border-r border-slate-600 text-left whitespace-nowrap">Payouts Released<br><span class="text-[9px] font-normal opacity-80">(Rs.)</span></th>
                            <th class="px-2.5 py-3 erp-table-header text-center whitespace-nowrap w-28">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-slate-800">
                        <template x-for="(pRow, pIdx) in paginatedMatrixList" :key="pRow.id || pIdx">
                            <tr class="hover:bg-slate-50 transition-colors font-medium" :class="filters.partner_id && String(pRow.id) === String(filters.partner_id) ? 'bg-[#a38c29]/5' : ''">
                                <td class="px-3 py-2.5 font-bold text-slate-900 border-r border-slate-100 whitespace-nowrap">
                                    <span x-text="pRow.name"></span>
                                    <span class="text-xs text-slate-500 font-normal" x-text="' (' + Number(pRow.share_pct).toFixed(1) + '%)'"></span>
                                </td>
                                <td class="px-2 py-2.5 text-left font-bold text-slate-900 border-r border-slate-100 whitespace-nowrap text-xs" x-text="Number(pRow.share_pct).toFixed(1) + '%'"></td>
                                <td :data-amt-words="pRow.total_contribs || 0" class="px-3 py-2.5 text-left font-mono font-bold text-emerald-600 border-r border-slate-100 whitespace-nowrap text-xs cursor-help" x-text="formatCurrency(pRow.total_contribs || 0)"></td>
                                <td :data-amt-words="pRow.total_payouts ?? 0" class="px-3 py-2.5 text-left font-mono font-bold text-rose-600 border-r border-slate-100 whitespace-nowrap text-xs cursor-help" x-text="formatCurrency(pRow.total_payouts)"></td>
                                <td class="px-2.5 py-2.5 text-center whitespace-nowrap">
                                    <button type="button" @click="openPayoutModal(pRow.id)" class="px-2.5 py-1 bg-[#a38c29]/10 hover:bg-[#a38c29] text-[#a38c29] hover:text-white font-extrabold text-[10px] uppercase rounded-lg border border-[#a38c29]/30 transition-all cursor-pointer whitespace-nowrap shadow-2xs">
                                        Record Payout
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot>
                        <tr class="bg-[#a38c29]/10 font-black text-slate-900 border-t-2 border-[#a38c29]/30">
                            <td class="px-3 py-2.5 uppercase tracking-wider text-slate-900 border-r border-slate-200 text-xs font-bold">PROJECT TOTALS</td>
                            <td class="px-2 py-2.5 text-left font-mono text-slate-900 border-r border-slate-200 text-xs" x-text="totalMatrixAgreedPct.toFixed(1) + '%'"></td>
                            <td :data-amt-words="totalMatrixContribs ?? 0" class="px-3 py-2.5 text-left font-mono text-emerald-600 border-r border-slate-200 whitespace-nowrap text-xs cursor-help" x-text="formatCurrency(totalMatrixContribs)"></td>
                            <td :data-amt-words="totalMatrixPayouts ?? 0" class="px-3 py-2.5 text-left font-mono text-rose-600 border-r border-slate-200 whitespace-nowrap text-xs cursor-help" x-text="formatCurrency(totalMatrixPayouts)"></td>
                            <td class="px-2.5 py-2.5"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- ── Matrix Pagination (Polished ERP DataTable Bar) ── --}}
            <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl" x-show="filteredMatrixList.length > 0" style="display: none;">
                {{-- Left: Entries Info --}}
                <div class="flex flex-wrap items-center gap-3">
                    <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                        <span>
                            Showing
                            <span class="font-black text-slate-900 font-mono" x-text="filteredMatrixList.length > 0 ? ((matrixPage - 1) * getEffectiveMatrixPerPage() + 1) : 0"></span>
                            –
                            <span class="font-black text-slate-900 font-mono" x-text="Math.min(matrixPage * getEffectiveMatrixPerPage(), filteredMatrixList.length)"></span>
                            of
                            <span class="font-black text-[#8a7522] font-mono" x-text="filteredMatrixList.length"></span>
                            entries
                        </span>
                    </div>
                </div>

                {{-- Right: Rows-Per-Page Selector + Gold Pill Pagination Controls --}}
                <div class="flex flex-wrap items-center gap-3">
                    <div class="relative flex items-center gap-2 text-[11px] font-bold text-slate-600" @click.outside="matrixPerPageDropdownOpen = false">
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-extrabold">Rows</span>
                        <button type="button"
                                @click="matrixPerPageDropdownOpen = !matrixPerPageDropdownOpen"
                                aria-label="Rows per page"
                                class="h-8 min-w-[82px] px-3 bg-white border rounded-xl text-xs font-extrabold text-slate-800 flex items-center justify-between gap-2 shadow-2xs transition cursor-pointer"
                                :class="matrixPerPageDropdownOpen ? 'border-[#a38c29] ring-2 ring-[#a38c29]/15 text-[#8a7522]' : 'border-slate-200 hover:border-[#a38c29]/60'">
                            <span class="font-mono" x-text="matrixPerPage === 'all' ? 'All' : matrixPerPage"></span>
                            <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0" :class="matrixPerPageDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="matrixPerPageDropdownOpen"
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
                                        @click="matrixPerPage = opt.value; matrixPage = 1; matrixPerPageDropdownOpen = false"
                                        class="w-full px-3 py-2 text-left text-xs flex items-center justify-between transition cursor-pointer"
                                        :class="String(matrixPerPage) === String(opt.value) ? 'bg-amber-50/90 text-[#8a7522] font-black' : 'text-slate-700 font-semibold hover:bg-slate-50'">
                                    <span x-text="opt.label"></span>
                                    <svg x-show="String(matrixPerPage) === String(opt.value)" class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="inline-flex items-center gap-1 p-1 bg-white rounded-xl border border-slate-200/90 shadow-2xs">
                        <button type="button" @click="if(matrixPage > 1) matrixPage--"
                                :disabled="matrixPage <= 1"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                            <span>Prev</span>
                        </button>

                        <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                        <template x-for="(p, mIdx) in getMatrixPageNumbers()" :key="'psbpg-' + mIdx + '-' + p">
                            <span>
                                <span x-show="p === '...'" class="px-2 py-1 text-xs text-slate-400 font-bold select-none" x-text="p"></span>
                                <button type="button" x-show="p !== '...'"
                                        @click="matrixPage = p"
                                        x-text="p"
                                        class="min-w-[28px] h-7 px-2 rounded-lg text-xs font-mono transition cursor-pointer"
                                        :class="matrixPage === p ? 'bg-gradient-to-r from-[#a38c29] to-[#8a7522] text-white font-black shadow-sm shadow-[#a38c29]/30' : 'text-slate-600 font-bold hover:bg-amber-50/80 hover:text-[#8a7522]'"></button>
                            </span>
                        </template>

                        <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                        <button type="button" @click="if(matrixPage < matrixTotalPages) matrixPage++"
                                :disabled="matrixPage >= matrixTotalPages"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                            <span>Next</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── RECORD PARTNER PAYOUT MODAL ── --}}
        <div x-show="showPayoutModal" 
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 overflow-y-auto"
             style="display: none;">
            {{-- Smooth Backdrop Fade (clean overlay without blur) --}}
            <div x-show="showPayoutModal"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="showPayoutModal = false"
                 class="absolute inset-0 bg-slate-900/40"></div>

            {{-- Smooth Modal Dialog Float & Scale (no border, clean shadow) --}}
            <div x-show="showPayoutModal"
                 x-transition:enter="ease-out duration-250"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                 class="relative w-full max-w-3xl bg-white rounded-2xl shadow-xl overflow-hidden max-h-[88vh] flex flex-col z-10 my-auto"
                 @click.stop>
                
                {{-- Dark Header --}}
                <div class="bg-[#2a2415] p-5 text-white flex items-center justify-between relative overflow-hidden border-b border-[#a38c29]/30 flex-shrink-0">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40 mb-1">PARTNER PAYOUT SETUP</span>
                        <h2 class="font-black text-base uppercase tracking-wider text-white">Record Partner Payout</h2>
                    </div>
                    <button type="button" @click="showPayoutModal = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer">✕</button>
                </div>

                {{-- Modal Body Form --}}
                <form action="{{ route('reports.partner_statements.payout') }}" method="POST" @submit="handlePayoutSubmit($event)" novalidate class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    <div class="p-5 sm:p-6 space-y-3.5 overflow-y-auto flex-1 min-h-0 custom-scrollbar">
                        
                        {{-- 1. Partner & Project Selection (2 Columns) --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5 relative" @click.outside="modalPartnerOpen = false">
                                <label class="block text-[10px] font-bold uppercase tracking-wider transition-colors" :class="modalErrors.partner_id ? 'text-rose-600' : 'text-slate-700'">
                                    SELECT PARTNER <span class="text-rose-500">*</span>
                                </label>
                                
                                {{-- Hidden Input --}}
                                <input type="hidden" name="partner_id" :value="modalData.partner_id">

                                {{-- Dropdown Trigger Button --}}
                                <div @click="modalPartnerOpen = !modalPartnerOpen; if(modalPartnerOpen) { modalPartnerSearch = ''; $nextTick(() => $refs.modalPartnerSearchInput?.focus()); }"
                                     :class="modalErrors.partner_id ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20' : 'border-slate-200 hover:border-[#a38c29]/60 bg-slate-50 hover:bg-white'"
                                     class="w-full h-10 px-3.5 border rounded-xl text-xs font-bold text-slate-800 cursor-pointer flex items-center justify-between transition shadow-xs">
                                    <template x-if="modalSelectedPartner">
                                        <div class="flex items-center gap-2 truncate">
                                            <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                            <span class="font-bold text-slate-900 truncate" x-text="modalSelectedPartner.name"></span>
                                            <span class="text-slate-500 text-[10px] shrink-0 font-medium" x-text="'(' + (modalSelectedPartner.role || 'Partner') + ')'"></span>
                                        </div>
                                    </template>
                                    <template x-if="!modalSelectedPartner">
                                        <div class="flex items-center gap-2 text-slate-400">
                                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                            <span :class="modalErrors.partner_id ? 'text-rose-400' : 'text-slate-400'" class="font-medium text-xs">-- Choose Partner --</span>
                                        </div>
                                    </template>
                                    <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0" :class="modalPartnerOpen ? 'rotate-180 text-[#a38c29]' : (modalErrors.partner_id ? 'text-rose-400' : 'text-slate-400')" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>
                                <span x-show="modalErrors.partner_id" x-text="modalErrors.partner_id" class="text-[10px] font-bold text-rose-600 mt-1 block"></span>

                                {{-- Searchable Popover List --}}
                                <div x-show="modalPartnerOpen" x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 translate-y-0"
                                     x-transition:leave-end="opacity-0 translate-y-1"
                                     class="erp-dropdown-popover"
                                     style="display: none;">
                                    
                                    <div class="p-2 border-b border-slate-100 bg-slate-50 sticky top-0 z-10">
                                        <div class="relative">
                                            <input type="text" 
                                                   x-model="modalPartnerSearch" 
                                                   x-ref="modalPartnerSearchInput"
                                                   placeholder="Search partner name..." 
                                                   class="w-full pl-7 pr-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-medium focus:outline-none focus:border-[#a38c29] focus:ring-1 focus:ring-[#a38c29]">
                                            <svg class="w-3 h-3 text-[#a38c29] absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        </div>
                                    </div>

                                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                        <template x-for="p in filteredModalPartners" :key="p.id">
                                            <div @click="modalData.partner_id = String(p.id); delete modalErrors.partner_id; modalPartnerOpen = false; modalPartnerSearch = ''"
                                                 class="erp-dropdown-option"
                                                 :class="String(modalData.partner_id) === String(p.id) ? 'selected' : ''">
                                                <div class="flex items-center gap-2 truncate">
                                                    <span class="truncate" x-text="p.name"></span>
                                                    <span class="text-slate-500 font-medium text-[10px] shrink-0" x-text="'(' + (p.role || 'Partner') + ')'"></span>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="filteredModalPartners.length === 0">
                                            <div class="p-3 text-center text-xs text-slate-400 italic">No matching partners found.</div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-1.5 relative" @click.outside="modalProjectOpen = false">
                                <label class="block text-[10px] font-bold uppercase tracking-wider transition-colors" :class="modalErrors.project_id ? 'text-rose-600' : 'text-slate-700'">SELECT PROJECT <span class="text-rose-500">*</span></label>
                                <input type="hidden" name="project_id" :value="modalData.project_id">
                                <button type="button"
                                        @click="modalProjectOpen = !modalProjectOpen; if(modalProjectOpen) { modalProjectSearch = ''; $nextTick(() => $refs.modalProjectSearchInput?.focus()); }"
                                        class="erp-dropdown-trigger"
                                        :class="modalProjectOpen ? 'active' : ''"
                                        :style="modalErrors.project_id ? 'height: 40px; border-color: #fb7185 !important; background-color: rgba(255,241,242,0.5) !important;' : 'height: 40px;'">
                                    <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                        <span class="truncate text-xs font-bold"
                                              :class="modalSelectedProject ? 'text-slate-900' : 'text-slate-400 font-medium'"
                                              x-text="modalSelectedProject ? modalSelectedProject.name : '-- Choose Project --'"></span>
                                    </div>
                                    <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="modalProjectOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <span x-show="modalErrors.project_id" x-text="modalErrors.project_id" class="text-[10px] font-bold text-rose-600 mt-1 block"></span>

                                <div x-show="modalProjectOpen" x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 translate-y-0"
                                     x-transition:leave-end="opacity-0 translate-y-1"
                                     class="erp-dropdown-popover"
                                     style="display: none;">
                                    <div class="p-2 border-b border-slate-100 bg-slate-50 sticky top-0 z-10" x-show="projects && projects.length > 5">
                                        <div class="relative">
                                            <input type="text"
                                                   x-model="modalProjectSearch"
                                                   x-ref="modalProjectSearchInput"
                                                   placeholder="Search project..."
                                                   class="w-full pl-7 pr-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-medium focus:outline-none focus:border-[#a38c29] focus:ring-1 focus:ring-[#a38c29]">
                                            <svg class="w-3 h-3 text-[#a38c29] absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        </div>
                                    </div>
                                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                        <div @click="modalData.project_id = ''; modalProjectOpen = false; modalProjectSearch = ''"
                                             class="erp-dropdown-option"
                                             :class="!modalData.project_id ? 'selected-all' : ''">
                                            <span>-- Choose Project --</span>
                                        </div>
                                        <template x-for="proj in filteredModalProjects" :key="proj.id">
                                            <div @click="modalData.project_id = String(proj.id); delete modalErrors.project_id; modalProjectOpen = false; modalProjectSearch = ''"
                                                 class="erp-dropdown-option"
                                                 :class="String(modalData.project_id) === String(proj.id) ? 'selected' : ''">
                                                <span class="truncate" x-text="proj.name"></span>
                                            </div>
                                        </template>
                                        <template x-if="filteredModalProjects.length === 0">
                                            <div class="p-3 text-center text-xs text-slate-400 italic">No matching projects found.</div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 2. Payment Mode & Pay From Account (2 Columns) --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5 relative" @click.outside="modalPaymentModeOpen = false">
                                <label class="block text-[10px] font-bold uppercase tracking-wider transition-colors" :class="modalErrors.payment_mode ? 'text-rose-600' : 'text-slate-700'">PAYMENT MODE <span class="text-rose-500">*</span></label>
                                <input type="hidden" name="payment_mode" :value="modalData.payment_mode">
                                <button type="button"
                                        @click="modalPaymentModeOpen = !modalPaymentModeOpen"
                                        class="erp-dropdown-trigger"
                                        :class="modalPaymentModeOpen ? 'active' : ''"
                                        :style="modalErrors.payment_mode ? 'height: 40px; border-color: #fb7185 !important; background-color: rgba(255,241,242,0.5) !important;' : 'height: 40px;'">
                                    <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                        <span class="truncate text-xs font-bold"
                                              :class="modalData.payment_mode ? 'text-slate-900' : 'text-slate-400 font-medium'"
                                              x-text="modalData.payment_mode || '-- Choose Payment Mode --'"></span>
                                    </div>
                                    <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="modalPaymentModeOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <span x-show="modalErrors.payment_mode" x-text="modalErrors.payment_mode" class="text-[10px] font-bold text-rose-600 mt-1 block"></span>

                                <div x-show="modalPaymentModeOpen" x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 translate-y-0"
                                     x-transition:leave-end="opacity-0 translate-y-1"
                                     class="erp-dropdown-popover"
                                     style="display: none;">
                                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                                        <div @click="modalData.payment_mode = ''; modalPaymentModeOpen = false"
                                             class="erp-dropdown-option"
                                             :class="!modalData.payment_mode ? 'selected-all' : ''">
                                            <span>-- Choose Payment Mode --</span>
                                        </div>
                                        <template x-for="mode in modalPaymentModeOptions" :key="mode">
                                            <div @click="modalData.payment_mode = mode; delete modalErrors.payment_mode; modalPaymentModeOpen = false"
                                                 class="erp-dropdown-option"
                                                 :class="modalData.payment_mode === mode ? 'selected' : ''">
                                                <span class="truncate" x-text="mode"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-1.5 relative" @click.outside="modalBankOpen = false">
                                <label class="block text-[10px] font-bold uppercase tracking-wider transition-colors" :class="modalErrors.company_bank_account_id ? 'text-rose-600' : 'text-slate-700'">
                                    PAY FROM ACCOUNT <span class="text-rose-500">*</span>
                                </label>
                                
                                {{-- Hidden Input for Form Submission --}}
                                <input type="hidden" name="company_bank_account_id" :value="modalData.company_bank_account_id">

                                {{-- Dropdown Trigger Button --}}
                                <div @click="modalBankOpen = !modalBankOpen; if(modalBankOpen) { modalBankSearch = ''; $nextTick(() => $refs.modalBankSearchInput?.focus()); }"
                                     :class="modalErrors.company_bank_account_id ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20' : 'border-slate-200 hover:border-[#a38c29]/60 bg-slate-50 hover:bg-white'"
                                     class="w-full h-10 px-3.5 border rounded-xl text-xs font-bold text-slate-800 cursor-pointer flex items-center justify-between transition shadow-xs">
                                    <template x-if="modalSelectedBankAccount">
                                        <div class="flex items-center gap-2 truncate">
                                            <span class="px-2 py-0.5 bg-[#a38c29]/10 text-[#8a7522] rounded font-bold text-[10px]" x-text="modalSelectedBankAccount.bank_name"></span>
                                            <span class="font-bold text-slate-800 truncate" x-text="modalSelectedBankAccount.account_name || modalSelectedBankAccount.bank_name"></span>
                                            <span class="text-slate-500 text-[10px] font-mono shrink-0" x-text="'(A/C: ' + (modalSelectedBankAccount.account_number || '—') + ')'"></span>
                                        </div>
                                    </template>
                                    <template x-if="!modalSelectedBankAccount">
                                        <span :class="modalErrors.company_bank_account_id ? 'text-rose-400' : 'text-slate-400'" class="font-medium">Select Company Bank Account...</span>
                                    </template>
                                    <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0" :class="modalBankOpen ? 'rotate-180 text-[#a38c29]' : (modalErrors.company_bank_account_id ? 'text-rose-400' : 'text-slate-400')" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>
                                <span x-show="modalErrors.company_bank_account_id" x-text="modalErrors.company_bank_account_id" class="text-[10px] font-bold text-rose-600 mt-1 block"></span>

                                {{-- Selected Bank Balance in Words Only --}}
                                <div class="mt-1.5 flex items-baseline justify-between gap-2 text-[11px]" x-show="modalSelectedBankAccount">
                                    <span class="text-slate-500 font-medium shrink-0">Selected Bank Balance:</span>
                                    <span class="text-[10.5px] text-[#8a7522] italic font-semibold text-right leading-tight" 
                                          x-text="modalSelectedBankBalanceInWords"></span>
                                </div>

                                {{-- Dropdown Popover List --}}
                                <div x-show="modalBankOpen" x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 translate-y-0"
                                     x-transition:leave-end="opacity-0 translate-y-1"
                                     class="erp-dropdown-popover"
                                     style="display: none;">
                                    
                                    {{-- Search Input inside Popover --}}
                                    <div class="p-2 border-b border-slate-100 bg-slate-50 sticky top-0 z-10">
                                        <div class="relative">
                                            <input type="text" 
                                                   x-model="modalBankSearch" 
                                                   x-ref="modalBankSearchInput"
                                                   placeholder="Search bank name, account no, branch..." 
                                                   class="w-full pl-7 pr-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-medium focus:outline-none focus:border-[#a38c29] focus:ring-1 focus:ring-[#a38c29]">
                                            <svg class="w-3 h-3 text-[#a38c29] absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        </div>
                                    </div>

                                    {{-- Results List --}}
                                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                        <template x-for="acc in filteredModalBankAccounts" :key="acc.id">
                                            <div @click="modalData.company_bank_account_id = String(acc.id); delete modalErrors.company_bank_account_id; modalBankOpen = false; modalBankSearch = ''"
                                                 class="px-3 py-2 hover:bg-[#a38c29]/10 cursor-pointer flex items-center justify-between text-xs transition-colors"
                                                 :class="String(modalData.company_bank_account_id) === String(acc.id) ? 'bg-[#a38c29]/15 border-l-4 border-[#a38c29] font-bold' : ''">
                                                <div class="flex flex-col min-w-0 pr-2">
                                                    <div class="flex items-center gap-1.5 truncate">
                                                        <span class="font-bold text-slate-900" x-text="acc.bank_name"></span>
                                                        <span class="text-slate-500 font-medium truncate" x-text="'— ' + (acc.account_name || 'Account')"></span>
                                                    </div>
                                                    <div class="text-[9px] text-slate-400 font-mono mt-0.5 truncate" x-text="'A/C: ' + (acc.account_number || '—') + (acc.branch_name ? ' • ' + acc.branch_name : '')"></div>
                                                </div>
                                                <div class="text-right font-mono shrink-0">
                                                    <div class="text-[8px] text-slate-400 uppercase font-sans font-bold tracking-wider">Current Balance</div>
                                                    <div :data-amt-words="acc.current_balance !== null && acc.current_balance !== undefined ? acc.current_balance : (acc.opening_balance || 0)" class="font-bold text-slate-800 text-[11px] cursor-help" x-text="formatCurrency(acc.current_balance !== null && acc.current_balance !== undefined ? acc.current_balance : (acc.opening_balance || 0))"></div>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="filteredModalBankAccounts.length === 0">
                                            <div class="p-3 text-center text-xs text-slate-400 italic">No matching company bank accounts found.</div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 3. Payout Amount & Payout Date (2 Columns) --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="block text-[10px] font-bold uppercase tracking-wider transition-colors" :class="modalErrors.allocated_amount ? 'text-rose-600' : 'text-slate-700'">PAYOUT AMOUNT (RS.) <span class="text-rose-500">*</span></label>
                                <input type="number" name="allocated_amount" x-model="modalData.allocated_amount" @input="delete modalErrors.allocated_amount" step="0.01" placeholder="e.g. 50,000"
                                       :class="modalErrors.allocated_amount ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20 focus:border-rose-500 focus:ring-rose-500/20 text-rose-900' : 'border-slate-200 focus:border-[#a38c29] focus:ring-[#a38c29]/20 bg-slate-50 text-slate-900'"
                                       class="w-full px-3.5 py-2.5 hover:bg-white focus:bg-white border rounded-xl text-xs font-bold focus:outline-none transition-all shadow-xs" />
                                <span x-show="modalErrors.allocated_amount" x-text="modalErrors.allocated_amount" class="text-[10px] font-bold text-rose-600 mt-1 block"></span>
                            </div>

                            <div class="space-y-1.5">
                                <label class="block text-[10px] font-bold uppercase tracking-wider transition-colors" :class="modalErrors.date ? 'text-rose-600' : 'text-slate-700'">PAYOUT DATE <span class="text-rose-500">*</span></label>
                                <input type="date" name="date" x-model="modalData.date" @change="delete modalErrors.date"
                                       :class="modalErrors.date ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20 focus:border-rose-500 focus:ring-rose-500/20 text-rose-900' : 'border-slate-200 focus:border-[#a38c29] focus:ring-[#a38c29]/20 bg-slate-50 text-slate-900'"
                                       class="w-full px-3.5 py-2.5 hover:bg-white focus:bg-white border rounded-xl text-xs font-bold focus:outline-none transition-all shadow-xs cursor-pointer" />
                                <span x-show="modalErrors.date" x-text="modalErrors.date" class="text-[10px] font-bold text-rose-600 mt-1 block"></span>
                            </div>
                        </div>

                        {{-- 4. Reference / Narration (Single Line) --}}
                        <div class="space-y-1.5">
                            <label class="block text-[10px] font-bold uppercase tracking-wider transition-colors" :class="modalErrors.remarks ? 'text-rose-600' : 'text-slate-700'">REFERENCE / NARRATION <span class="text-rose-500">*</span></label>
                            <input type="text" name="remarks" x-model="modalData.remarks" @input="delete modalErrors.remarks" placeholder="Partner Profit Payout - Q2 Distribution"
                                   :class="modalErrors.remarks ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20 focus:border-rose-500 focus:ring-rose-500/20 text-rose-900' : 'border-slate-200 focus:border-[#a38c29] focus:ring-[#a38c29]/20 bg-slate-50 text-slate-800'"
                                   class="w-full px-3.5 py-2.5 hover:bg-white focus:bg-white border rounded-xl text-xs font-bold focus:outline-none transition-all shadow-xs" />
                            <span x-show="modalErrors.remarks" x-text="modalErrors.remarks" class="text-[10px] font-bold text-rose-600 mt-1 block"></span>
                        </div>

                        {{-- 4b. Is Historical Checkbox --}}
                        <div>
                            <label class="flex items-start gap-2 cursor-pointer p-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100/50 transition">
                                <div class="pt-0.5">
                                    <input type="checkbox" name="is_historical" x-model="modalData.is_historical" value="1" class="w-4 h-4 text-[#a38c29] bg-white border-slate-300 rounded focus:ring-[#a38c29] focus:ring-2 cursor-pointer">
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">Is Historical <span class="text-slate-400 normal-case font-medium tracking-normal ml-1">(Bypass Bank Balance)</span></span>
                                    <span class="text-[10px] text-slate-500 font-medium">The payout will NOT deduct from the live company bank account balance.</span>
                                </div>
                            </label>
                        </div>

                        {{-- Live Error Banner --}}
                        <template x-if="modalErrorMessage">
                            <div class="p-3.5 bg-rose-50 border border-rose-200 rounded-xl flex items-center gap-3 text-rose-700 text-xs font-bold shadow-xs">
                                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span x-text="modalErrorMessage"></span>
                            </div>
                        </template>

                        {{-- 5. Symmetrical 2-Card Financial Summary Grid --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-1">
                            {{-- Card 1: Bank Balance Summary --}}
                            <div class="bg-white border border-slate-200/90 rounded-xl p-3.5 space-y-2.5 shadow-2xs">
                                <div class="flex items-center justify-between border-b border-slate-200/80 pb-2">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-500">Source Bank Account</span>
                                    <span class="text-[11px] font-bold text-slate-800 truncate max-w-[150px]" x-text="modalSelectedBankAccount ? modalSelectedBankAccount.bank_name : 'Not Selected'"></span>
                                </div>
                                <div class="space-y-1.5 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-600 font-semibold text-[11px]">Current Bank Balance:</span>
                                        <span :data-amt-words="modalSelectedBankBalance ?? 0" class="font-mono font-bold text-blue-600 text-xs cursor-help" x-text="formatCurrency(modalSelectedBankBalance)">Rs. 0</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-600 font-semibold text-[11px]">Payout Deduction:</span>
                                        <span :data-amt-words="modalPayoutAmount ?? 0" class="font-mono font-bold text-xs cursor-help" 
                                              :class="modalData.is_historical ? 'line-through opacity-50 text-slate-400' : 'text-rose-500'" 
                                              x-text="formatCurrency(modalPayoutAmount)">Rs. 0</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/80">
                                        <span class="font-black text-slate-900 uppercase text-[10px] tracking-wider">Bank Balance After:</span>
                                        <span :data-amt-words="modalBankBalanceAfterPayout ?? 0" class="font-mono font-black text-xs cursor-help" :class="modalBankBalanceAfterPayout < 0 ? 'text-rose-600 font-black' : 'text-slate-900'" x-text="formatCurrency(modalBankBalanceAfterPayout)">Rs. 0</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Card 2: Partner Balance Summary --}}
                            <div class="bg-white border border-slate-200/90 rounded-xl p-3.5 space-y-2.5 shadow-2xs">
                                <div class="flex items-center justify-between border-b border-slate-200/80 pb-2">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-500">Partner Equity Account</span>
                                    <span class="text-[11px] font-bold text-slate-800 truncate max-w-[150px]" x-text="selectedPartnerName"></span>
                                </div>
                                <div class="space-y-1.5 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-600 font-semibold text-[11px]">Net Capital Balance:</span>
                                        <span :data-amt-words="modalSelectedPartnerBalance ?? 0" class="font-mono font-bold text-xs cursor-help" :class="modalSelectedPartnerBalance >= 0 ? 'text-emerald-600' : 'text-slate-800'" x-text="formatCurrency(modalSelectedPartnerBalance)">Rs. 0</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-600 font-semibold text-[11px]">Payout Released:</span>
                                        <span :data-amt-words="modalPayoutAmount ?? 0" class="font-mono font-bold text-rose-500 text-xs cursor-help" x-text="formatCurrency(modalPayoutAmount)">Rs. 0</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/80">
                                        <span class="font-black text-slate-900 uppercase text-[10px] tracking-wider">Partner Balance After:</span>
                                        <span :data-amt-words="modalBalanceAfterPayout ?? 0" class="font-mono font-black text-slate-900 text-xs cursor-help" x-text="formatCurrency(modalBalanceAfterPayout)">Rs. 0</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    {{-- Actions Footer --}}
                    <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-end gap-3 bg-slate-50/60 flex-shrink-0">
                        <button type="button" @click="showPayoutModal = false" class="px-5 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-black uppercase rounded-xl transition cursor-pointer">
                            CANCEL
                        </button>
                        <button type="submit"
                                class="px-6 py-2.5 bg-[#a38c29] hover:bg-[#8e7a23] text-white text-xs font-black uppercase tracking-wider rounded-xl transition cursor-pointer shadow-md">
                            CONFIRM & POST PAYOUT
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- VIEW PARTNER TRANSACTION DETAIL MODAL -->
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
                                    PARTNER STATEMENTS
                                </span>
                            </div>
                            <h2 class="text-base sm:text-lg font-black text-white uppercase tracking-wider truncate" x-text="viewEntry?.partner_name || 'Transaction Details'"></h2>
                            <p class="text-slate-300 text-xs mt-0.5 truncate flex items-center gap-1.5 font-medium">
                                <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span x-text="formatDate(viewEntry?.date)"></span>
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <template x-if="Number(viewEntry?.credit || 0) > 0">
                                <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-mono font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 uppercase tracking-wider">
                                    Credit / Profit Share
                                </span>
                            </template>
                            <template x-if="Number(viewEntry?.debit || 0) > 0">
                                <span class="px-2.5 py-1 rounded-lg text-[10.5px] font-mono font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30 uppercase tracking-wider">
                                    Debit / Payout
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

                    {{-- 1. Top 2 KPI Summary Cards (Clean 2-card layout for payout transactions) --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        
                        {{-- Card 1: Payout Released (Debit) --}}
                        <div class="p-4 rounded-xl bg-gradient-to-br from-white via-white to-rose-50/40 border border-rose-200/80 shadow-2xs space-y-1.5 transition-all">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-black uppercase tracking-wider text-slate-600">Payout Released (Debit)</span>
                                <span class="text-[9px] font-extrabold uppercase px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200">
                                    Disbursed
                                </span>
                            </div>
                            <div :data-amt-words="viewEntry?.debit || viewEntry?.amount || 0" class="text-xl sm:text-2xl font-black text-rose-600 font-mono tracking-tight cursor-help" 
                                 x-text="formatCurrency(viewEntry?.debit || viewEntry?.amount)"></div>
                            <p class="text-[10px] text-slate-400 font-medium">Drawings / profit payout released to partner</p>
                        </div>

                        {{-- Card 2: Total Payouts (Running Balance To Date) --}}
                        <div class="p-4 rounded-xl bg-gradient-to-br from-white via-white to-amber-50/40 border border-[#a38c29]/30 shadow-2xs space-y-1.5 transition-all">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-black uppercase tracking-wider text-slate-600">Total Payouts</span>
                                <span class="text-[9px] font-extrabold uppercase px-2 py-0.5 rounded-md bg-amber-50 text-[#7c691c] border border-[#a38c29]/30">
                                    To Date
                                </span>
                            </div>
                            <div :data-amt-words="viewEntry?.running_balance ?? 0" class="text-xl sm:text-2xl font-black text-slate-900 font-mono tracking-tight cursor-help" 
                                 x-text="formatCurrency(viewEntry?.running_balance)"></div>
                            <p class="text-[10px] text-slate-400 font-medium">Total payouts released up to this transaction</p>
                        </div>

                    </div>

                    {{-- 2. Partner Entity & Profile Information Cards --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        
                        {{-- Transaction Identifiers Card --}}
                        <div class="p-4 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-2.5">
                            <p class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider flex items-center gap-1.5 border-b border-slate-100 pb-2">
                                <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span>Partner &amp; Reference</span>
                            </p>
                            <div class="space-y-2 text-xs">
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">Partner Name:</span>
                                    <span class="font-extrabold text-slate-900" x-text="viewEntry?.partner_name || '—'"></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">Reference / Voucher:</span>
                                    <span class="font-mono font-bold text-slate-800 bg-amber-50/80 px-2 py-0.5 rounded border border-[#a38c29]/30" x-text="viewEntry?.ref_no || '—'"></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">Transaction Date:</span>
                                    <span class="font-bold text-slate-800 font-mono" x-text="formatDate(viewEntry?.date)"></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">Payment Mode:</span>
                                    <template x-if="viewEntry?.payment_mode">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[9px] font-extrabold tracking-wider uppercase border shadow-2xs"
                                              :class="{
                                                  'bg-emerald-50 text-emerald-700 border-emerald-200': viewEntry?.payment_mode === 'Bank Transfer',
                                                  'bg-blue-50 text-blue-700 border-blue-200': viewEntry?.payment_mode === 'Cheque',
                                                  'bg-amber-50 text-amber-700 border-amber-200': viewEntry?.payment_mode === 'Cash',
                                                  'bg-purple-50 text-purple-700 border-purple-200': viewEntry?.payment_mode === 'UPI / Online' || viewEntry?.payment_mode === 'Online'
                                              }"
                                              x-text="viewEntry?.payment_mode">
                                        </span>
                                    </template>
                                    <template x-if="!viewEntry?.payment_mode">
                                        <span class="text-slate-400 italic">Not Specified</span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- Financial Classification Card --}}
                        <div class="p-4 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-2.5">
                            <p class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider flex items-center gap-1.5 border-b border-slate-100 pb-2">
                                <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 01-2-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>Ledger Impact Summary</span>
                            </p>
                            <div class="space-y-2 text-xs">
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">Transaction Type:</span>
                                    <span class="font-extrabold text-xs" 
                                          :class="Number(viewEntry?.credit || 0) > 0 ? 'text-emerald-700' : 'text-rose-700'"
                                          x-text="Number(viewEntry?.credit || 0) > 0 ? 'Profit Share Allocated (Credit)' : 'Partner Payout Released (Debit)'"></span>
                                </div>
                                <template x-if="Number(viewEntry?.credit || 0) > 0">
                                    <div class="flex justify-between items-center">
                                        <span class="text-slate-400 text-[10px] uppercase font-bold">Credit Amount:</span>
                                        <span :data-amt-words="viewEntry?.credit ?? 0" class="font-mono font-bold text-emerald-600 cursor-help" x-text="formatCurrency(viewEntry?.credit)"></span>
                                    </div>
                                </template>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">Disbursed Amount (Debit):</span>
                                    <span :data-amt-words="viewEntry?.debit || viewEntry?.amount || 0" class="font-mono font-bold text-rose-600 cursor-help" x-text="formatCurrency(viewEntry?.debit || viewEntry?.amount)"></span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">Entry Classification:</span>
                                    <span class="font-bold text-slate-700">Direct Partner Drawings</span>
                                </div>
                                <div class="flex justify-between items-center pt-1 border-t border-slate-100">
                                    <span class="text-slate-900 text-[10px] uppercase font-black">Total Payouts (To Date):</span>
                                    <span :data-amt-words="viewEntry?.running_balance ?? 0" class="font-mono font-black text-slate-900 cursor-help" x-text="formatCurrency(viewEntry?.running_balance)"></span>
                                </div>
                            </div>
                        </div>

                    </div>

                    {{-- 3. Description Memo Box --}}
                    <div class="p-4 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-2">
                        <span class="text-slate-500 text-[10px] uppercase font-bold tracking-wider flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                            <span>Description &amp; Transaction Details Memo</span>
                        </span>
                        <p class="text-slate-800 font-semibold leading-relaxed bg-slate-50 p-3 rounded-lg border border-slate-100 text-[11px]" 
                           x-text="viewEntry?.description || 'No description memo specified for this transaction.'"></p>
                    </div>

                </div>

                {{-- Modal Fixed Footer --}}
                <div class="px-6 py-3.5 border-t border-slate-200 flex items-center justify-between bg-slate-100 flex-shrink-0">
                    <div>
                        <button type="button" 
                                @click="downloadReceiptPdf(viewEntry)"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#09876B]/15 hover:bg-[#09876B] text-[#09876B] hover:text-white rounded-xl font-extrabold text-xs transition-all duration-150 shadow-2xs group border border-[#09876B]/30 cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-[#09876B] group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11v6m0 0l-2-2m2 2l2-2"/>
                            </svg>
                            <span>Download Receipt Voucher</span>
                        </button>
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
</div>

<script>
function partnerStatementApp() {
    return {
        isLoading: false,
        _loadingTimer: null,
        showPayoutModal: false,
        showViewModal: false,
        viewEntry: null,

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

        triggerLoadingEffect() {
            this.isLoading = true;
            if (this._loadingTimer) {
                clearTimeout(this._loadingTimer);
            }
            this._loadingTimer = setTimeout(() => {
                this.isLoading = false;
            }, 220);
        },

        openViewModal(entry) {
            this.viewEntry = entry;
            this.showViewModal = true;
        },

        closeViewModal() {
            this.showViewModal = false;
            this.viewEntry = null;
        },

        filters: {
            partner_id: '{{ request('partner_id', '') }}',
            project_id: '{{ request('project_id', ($projects->firstWhere('is_active', true) ?? $projects->first())?->id ?? '') }}',
            date_range: '{{ $dateRange ?? request('date_range', ((int) date('n')) >= 4 ? sprintf('%04d-%02d', date('Y'), ((int) date('Y') + 1) % 100) : sprintf('%04d-%02d', (int) date('Y') - 1, ((int) date('Y')) % 100)) }}',
            from_date: '{{ $dateFrom ?? '' }}',
            to_date: '{{ $dateTo ?? '' }}',
            search: '{{ request('search', '') }}',
        },
        perPage: 10,
        currentPage: 1,
        perPageDropdownOpen: false,
        matrixPerPage: 10,
        matrixPage: 1,
        matrixPerPageDropdownOpen: false,

        rawLedger: @json($runningLedger) || [],
        matrixList: @json($matrixPartners) || [],

        partners: @json($partners) || [],
        projects: @json($projects) || [],
        bankAccounts: @json($bankAccounts) || [],
        companyBankAccounts: @json($companyBankAccounts ?? []) || [],
        paymentModes: @json($paymentModes ?? []) || [],

        modalPartnerOpen: false,
        modalPartnerSearch: '',

        get filteredModalPartners() {
            const list = this.partners || [];
            if (!this.modalPartnerSearch || !this.modalPartnerSearch.trim()) {
                return list;
            }
            const q = this.modalPartnerSearch.toLowerCase().trim();
            return list.filter(p => 
                (p.name && p.name.toLowerCase().includes(q)) ||
                (p.role && p.role.toLowerCase().includes(q))
            );
        },

        get modalSelectedPartner() {
            if (!this.modalData.partner_id) return null;
            return this.partners.find(p => String(p.id) === String(this.modalData.partner_id)) || null;
        },

        modalBankOpen: false,
        modalBankSearch: '',
        modalProjectOpen: false,
        modalProjectSearch: '',
        modalPaymentModeOpen: false,

        get filteredModalProjects() {
            const list = this.projects || [];
            if (!this.modalProjectSearch || !this.modalProjectSearch.trim()) {
                return list;
            }
            const q = this.modalProjectSearch.toLowerCase().trim();
            return list.filter(p => p.name && p.name.toLowerCase().includes(q));
        },

        get modalSelectedProject() {
            if (!this.modalData.project_id) return null;
            return (this.projects || []).find(p => String(p.id) === String(this.modalData.project_id)) || null;
        },

        get modalPaymentModeOptions() {
            if (this.paymentModes && this.paymentModes.length > 0) {
                return this.paymentModes.map(pm => pm.name);
            }
            return ['Cash', 'Cheque', 'Bank Transfer (NEFT / RTGS / IMPS)', 'UPI / Online Payment'];
        },

        get filteredModalBankAccounts() {
            const accounts = this.companyBankAccounts || [];
            if (!this.modalBankSearch || !this.modalBankSearch.trim()) {
                return accounts;
            }
            const q = this.modalBankSearch.toLowerCase().trim();
            return accounts.filter(b => 
                (b.bank_name && b.bank_name.toLowerCase().includes(q)) ||
                (b.account_name && b.account_name.toLowerCase().includes(q)) ||
                (b.account_number && b.account_number.toLowerCase().includes(q)) ||
                (b.branch_name && b.branch_name.toLowerCase().includes(q))
            );
        },

        modalErrors: {},

        modalData: {
            partner_id: '',
            project_id: '',
            payment_mode: 'Bank Transfer (NEFT / RTGS / IMPS)',
            company_bank_account_id: '',
            allocated_amount: '',
            date: '{{ date('Y-m-d') }}',
            remarks: '',
            is_historical: false
        },

        openPayoutModal(partnerId = null, projectId = null) {
            this.modalErrors = {};
            this.modalPartnerOpen = false;
            this.modalPartnerSearch = '';
            this.modalBankOpen = false;
            this.modalBankSearch = '';
            this.modalProjectOpen = false;
            this.modalProjectSearch = '';
            this.modalPaymentModeOpen = false;
            this.modalData.partner_id = partnerId ? String(partnerId) : '';
            this.modalData.project_id = projectId ? String(projectId) : (this.filters.project_id ? String(this.filters.project_id) : (this.projects[0] ? String(this.projects[0].id) : ''));
            
            const bankTransferMode = (this.paymentModes || []).find(pm => pm.name && pm.name.toLowerCase().includes('bank transfer'))
                                 || (this.paymentModes || []).find(pm => pm.name && pm.name.toLowerCase().includes('transfer'));
            this.modalData.payment_mode = bankTransferMode ? bankTransferMode.name : ((this.paymentModes && this.paymentModes[0]) ? this.paymentModes[0].name : 'Bank Transfer (NEFT / RTGS / IMPS)');

            this.modalData.company_bank_account_id = '';
            this.modalData.allocated_amount = '';
            this.modalData.date = new Date().toISOString().split('T')[0];
            this.modalData.remarks = '';
            this.modalData.is_historical = false;
            this.showPayoutModal = true;
        },

        handlePayoutSubmit(event) {
            this.modalErrors = {};
            let hasError = false;

            if (!this.modalData.partner_id) {
                this.modalErrors.partner_id = 'Please select a partner';
                hasError = true;
            }
            if (!this.modalData.project_id) {
                this.modalErrors.project_id = 'Please select a project';
                hasError = true;
            }
            if (!this.modalData.payment_mode) {
                this.modalErrors.payment_mode = 'Please choose a payment mode';
                hasError = true;
            }
            if (!this.modalData.company_bank_account_id) {
                this.modalErrors.company_bank_account_id = 'Please select a company bank account';
                hasError = true;
            }
            const amount = parseFloat(this.modalData.allocated_amount);
            if (!this.modalData.allocated_amount || isNaN(amount) || amount <= 0) {
                this.modalErrors.allocated_amount = 'Please enter a valid payout amount greater than ₹0.00';
                hasError = true;
            } else if (!this.modalData.is_historical && this.isBankInsufficient) {
                this.modalErrors.allocated_amount = `Payout amount exceeds available bank balance (${this.formatCurrency(this.modalSelectedBankBalance)})`;
                hasError = true;
            }

            if (!this.modalData.date) {
                this.modalErrors.date = 'Payout date is required';
                hasError = true;
            }
            if (!this.modalData.remarks || !this.modalData.remarks.trim()) {
                this.modalErrors.remarks = 'Reference or narration is required';
                hasError = true;
            }

            if (hasError) {
                event.preventDefault();
                return false;
            }
        },

        get selectedPartnerName() {
            if (!this.modalData.partner_id) return 'Not Selected';
            const p = this.partners.find(m => String(m.id) === String(this.modalData.partner_id));
            return p ? p.name : 'Partner';
        },

        get modalSelectedPartnerBalance() {
            if (!this.modalData.partner_id) return 0;
            const p = this.matrixList.find(m => String(m.id) === String(this.modalData.partner_id));
            if (p) {
                return Number(p.total_payouts !== undefined ? p.total_payouts : (p.net_balance || 0));
            }
            const partner = this.partners.find(m => String(m.id) === String(this.modalData.partner_id));
            return partner ? Number(partner.total_allocated || partner.balance || 0) : 0;
        },

        get modalSelectedBankAccount() {
            if (!this.modalData.company_bank_account_id) return null;
            return this.companyBankAccounts.find(b => String(b.id) === String(this.modalData.company_bank_account_id)) || null;
        },

        get modalSelectedBankBalance() {
            const b = this.modalSelectedBankAccount;
            if (!b) return 0;
            return Number(b.current_balance !== null && b.current_balance !== undefined ? b.current_balance : (b.opening_balance || 0));
        },

        get modalSelectedBankBalanceInWords() {
            if (!this.modalSelectedBankAccount) return '';
            const bal = this.modalSelectedBankBalance;
            if (typeof window.convertNumberToWords === 'function') {
                return window.convertNumberToWords(bal);
            }
            return '';
        },

        get modalBankBalanceAfterPayout() {
            if (this.modalData.is_historical) return this.modalSelectedBankBalance;
            return this.modalSelectedBankBalance - this.modalPayoutAmount;
        },

        get modalPayoutAmount() {
            return Number(this.modalData.allocated_amount || 0);
        },

        get modalBalanceAfterPayout() {
            return this.modalSelectedPartnerBalance + this.modalPayoutAmount;
        },

        get isBankInsufficient() {
            if (!this.modalSelectedBankAccount) return false;
            return this.modalPayoutAmount > 0 && this.modalPayoutAmount > this.modalSelectedBankBalance;
        },

        get isPartnerInsufficient() {
            return false;
        },

        get modalErrorMessage() {
            if (this.isBankInsufficient && !this.modalData.is_historical) {
                return `Insufficient Bank Funds! Payout amount (${this.formatCurrency(this.modalPayoutAmount)}) exceeds available balance in ${this.modalSelectedBankAccount?.bank_name || 'selected bank'} (${this.formatCurrency(this.modalSelectedBankBalance)}).`;
            }
            return '';
        },

        init() {
            // Live reactive initialization
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('open_payout_modal') === '1' || urlParams.get('open_payout') === '1' || urlParams.get('payout') === '1') {
                const pId = urlParams.get('partner_id') || this.filters.partner_id || '';
                this.openPayoutModal(pId);
            }
        },

        get filteredLedger() {
            let list = this.rawLedger;

            if (this.filters.partner_id) {
                list = list.filter(r => String(r.partner_id) === String(this.filters.partner_id));
            }

            if (this.filters.from_date) {
                list = list.filter(r => r.date >= this.filters.from_date);
            }

            if (this.filters.to_date) {
                list = list.filter(r => r.date <= this.filters.to_date);
            }

            if (this.filters.search && this.filters.search.trim()) {
                const q = this.filters.search.toLowerCase().trim();
                list = list.filter(r => 
                    (r.partner_name && String(r.partner_name).toLowerCase().includes(q)) ||
                    (r.ref_no && String(r.ref_no).toLowerCase().includes(q)) ||
                    (r.description && String(r.description).toLowerCase().includes(q)) ||
                    (r.date && String(r.date).toLowerCase().includes(q)) ||
                    (r.payment_mode && String(r.payment_mode).toLowerCase().includes(q))
                );
            }

            // Recalculate running cumulative payout live
            let cum = 0;
            return list.map(item => {
                cum += Number(item.debit || item.amount || 0);
                return {
                    ...item,
                    running_balance: cum
                };
            });
        },

        getEffectivePerPage() {
            if (this.perPage === 'all') {
                return Math.max(this.filteredLedger.length, 1);
            }
            const n = parseInt(this.perPage, 10);
            return (!isNaN(n) && n > 0) ? n : 10;
        },

        get pagedLedger() {
            const safePage = Math.min(Math.max(1, this.currentPage), this.totalPages);
            const size = this.getEffectivePerPage();
            const start = (safePage - 1) * size;
            return this.filteredLedger.slice(start, start + size);
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.filteredLedger.length / this.getEffectivePerPage()));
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

        get totalDebit() {
            return this.filteredLedger.reduce((sum, r) => sum + Number(r.debit || r.amount || 0), 0);
        },

        get totalPayoutsReleased() {
            return this.totalDebit;
        },

        get totalCapitalContributed() {
            if (this.filters.partner_id) {
                const p = this.matrixList.find(m => String(m.id) === String(this.filters.partner_id));
                return p ? Number(p.total_contribs || 0) : 0;
            }
            return this.matrixList.reduce((sum, p) => sum + Number(p.total_contribs || 0), 0);
        },

        get netCapitalBalance() {
            return this.totalCapitalContributed - this.totalPayoutsReleased;
        },

        get netCapitalPositionTitle() {
            return this.netCapitalBalance < 0 ? 'Net Drawings Disbursed' : 'Net Capital Balance';
        },

        get netCapitalPositionSubtitle() {
            return this.netCapitalBalance < 0 ? 'Total payouts disbursed in excess of capital' : 'Capital Contributed − Payouts Released';
        },

        get netCapitalPositionBadge() {
            return this.netCapitalBalance < 0 ? 'Net Drawings' : 'Capital Surplus';
        },

        get totalCredit() {
            return this.totalCapitalContributed;
        },

        get totalRunningBalance() {
            return this.netCapitalBalance;
        },

        get agreedProfitShareFormatted() {
            if (this.filters.partner_id) {
                const p = this.matrixList.find(m => String(m.id) === String(this.filters.partner_id));
                if (p) return Number(p.share_pct).toFixed(1) + '%';
            }
            return Number(this.totalMatrixAgreedPct || 0).toFixed(1) + '%';
        },

        get filteredMatrixList() {
            let list = this.matrixList;
            if (this.filters.partner_id) {
                list = list.filter(p => String(p.id) === String(this.filters.partner_id));
            }
            if (this.filters.search && this.filters.search.trim()) {
                const q = this.filters.search.toLowerCase().trim();
                list = list.filter(p => 
                    (p.name && String(p.name).toLowerCase().includes(q)) ||
                    (p.role && String(p.role).toLowerCase().includes(q))
                );
            }
            return list;
        },

        getEffectiveMatrixPerPage() {
            if (this.matrixPerPage === 'all') {
                return Math.max(this.filteredMatrixList.length, 1);
            }
            const n = parseInt(this.matrixPerPage, 10);
            return (!isNaN(n) && n > 0) ? n : 10;
        },

        get matrixTotalPages() {
            return Math.max(1, Math.ceil(this.filteredMatrixList.length / this.getEffectiveMatrixPerPage()));
        },

        get paginatedMatrixList() {
            const safePage = Math.min(Math.max(1, this.matrixPage), this.matrixTotalPages);
            const size = this.getEffectiveMatrixPerPage();
            const start = (safePage - 1) * size;
            return this.filteredMatrixList.slice(start, start + size);
        },

        getMatrixPageNumbers() {
            const total = this.matrixTotalPages;
            const cur = Math.min(Math.max(1, this.matrixPage), total);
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

        get totalMatrixAgreedPct() {
            return this.filteredMatrixList.reduce((sum, p) => sum + Number(p.share_pct || 0), 0);
        },

        get totalMatrixContribs() {
            return this.filteredMatrixList.reduce((sum, p) => sum + Number(p.total_contribs || 0), 0);
        },

        get totalMatrixAllocated() {
            return 0;
        },

        get totalMatrixPayouts() {
            return this.filteredMatrixList.reduce((sum, p) => sum + Number(p.total_payouts || 0), 0);
        },

        handleDateRangeChange() {
            const now = new Date();
            const y = now.getFullYear();
            const m = now.getMonth();

            if (this.filters.date_range === 'this_month') {
                const start = new Date(y, m, 1);
                const end = new Date(y, m + 1, 0);
                this.filters.from_date = start.toISOString().split('T')[0];
                this.filters.to_date = end.toISOString().split('T')[0];
            } else if (this.filters.date_range === 'this_quarter') {
                const q = Math.floor(m / 3);
                const start = new Date(y, q * 3, 1);
                const end = new Date(y, q * 3 + 3, 0);
                this.filters.from_date = start.toISOString().split('T')[0];
                this.filters.to_date = end.toISOString().split('T')[0];
            } else if (this.filters.date_range === 'this_fy') {
                const fyStartYear = m >= 3 ? y : y - 1;
                this.filters.from_date = `${fyStartYear}-04-01`;
                this.filters.to_date = `${fyStartYear + 1}-03-31`;
            } else if (this.filters.date_range === 'inception' || this.filters.date_range === 'All') {
                this.filters.from_date = '';
                this.filters.to_date = '';
            } else {
                const found = this.financialYearsList.find(f => f.value === this.filters.date_range || f.label === this.filters.date_range);
                if (found) {
                    this.filters.date_range = found.value;
                    this.filters.from_date = found.from;
                    this.filters.to_date = found.to;
                }
            }
            this.currentPage = 1;
            this.matrixPage = 1;
            this.triggerLoadingEffect();
        },

        onManualDateChange() {
            const matched = this.financialYearsList.find(f => f.from === this.filters.from_date && f.to === this.filters.to_date);
            if (matched) {
                this.filters.date_range = matched.value;
            } else if (!this.filters.from_date && !this.filters.to_date) {
                this.filters.date_range = 'inception';
            } else {
                this.filters.date_range = 'custom';
            }
            this.currentPage = 1;
            this.matrixPage = 1;
            this.triggerLoadingEffect();
        },

        resetFilters() {
            const now = new Date();
            const fyStart = now.getMonth() >= 3 ? now.getFullYear() : now.getFullYear() - 1;
            this.filters.partner_id = '';
            this.filters.project_id = '{{ ($projects->firstWhere('is_active', true) ?? $projects->first())?->id ?? '' }}';
            this.filters.date_range = `${fyStart}-${String(fyStart + 1).slice(-2)}`;
            this.filters.from_date = `${fyStart}-04-01`;
            this.filters.to_date = `${fyStart + 1}-03-31`;
            this.filters.search = '';
            this.currentPage = 1;
            this.matrixPage = 1;
            this.triggerLoadingEffect();
        },

        formatCurrency(num) {
            const val = Math.abs(Number(num || 0));
            return 'Rs. ' + Math.round(val).toLocaleString('en-IN');
        },

        formatDate(d) {
            if (!d) return '-';
            const dt = new Date(d);
            if (isNaN(dt.getTime())) return d;
            const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            const day = String(dt.getDate()).padStart(2, '0');
            const month = months[dt.getMonth()];
            const year = dt.getFullYear();
            return `${day}-${month}-${year}`;
        },

        downloadReceiptPdf(receipt) {
            if (!receipt) return;

            const escapeHtml = (str) => {
                if (!str) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            };

            const isCredit = Number(receipt.credit || 0) > 0;
            const amountNum = isCredit ? Number(receipt.credit || 0) : Number(receipt.debit || 0);
            const amountFormatted = '₹' + amountNum.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            let amountWords = typeof window.convertNumberToWords === 'function' ? window.convertNumberToWords(amountNum) : '';
            if (amountWords) {
                amountWords = amountWords.trim();
                if (amountWords.toLowerCase().endsWith('only')) {
                    amountWords = amountWords.slice(0, -4).trim();
                }
                amountWords = amountWords.charAt(0).toUpperCase() + amountWords.slice(1) + ' Only';
            }

            const pObj = (this.partners || []).find(p => String(p.id) === String(receipt.partner_id || '')) || 
                         (this.matrixList || []).find(p => String(p.id) === String(receipt.partner_id || ''));
            const partnerName = escapeHtml(receipt.partner_name || (pObj ? pObj.name : 'Partner'));
            const partnerPhone = escapeHtml((pObj && (pObj.phone || pObj.mobile)) ? (pObj.phone || pObj.mobile) : '—');
            const partnerRole = escapeHtml((pObj && pObj.role) ? pObj.role : (isCredit ? 'Profit Share' : 'Partner Equity'));
            
            const projObj = (this.projects || []).find(pj => String(pj.id) === String(this.filters.project_id || '')) || 
                            (this.projects && this.projects[0] ? this.projects[0] : null);
            const projectName = escapeHtml(projObj ? projObj.name : 'Tabasco Hindustan Infra Developers Pvt. Ltd.');
            const projectCompany = 'TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD.';

            const cBank = (this.companyBankAccounts || []).find(b => String(b.id) === String(this.modalData?.company_bank_account_id || '')) || 
                          (this.companyBankAccounts && this.companyBankAccounts[0] ? this.companyBankAccounts[0] : null);
            const bankName = escapeHtml(cBank ? (cBank.bank_name + (cBank.account_number ? ' (' + cBank.account_number + ')' : '')) : (receipt.company_bank_account_name || 'General Account'));

            const refNo = escapeHtml(receipt.ref_no || 'VOUCHER');
            const dateVal = typeof this.formatDate === 'function' ? this.formatDate(receipt.date) : escapeHtml(receipt.date || '—');
            const payMode = escapeHtml(receipt.payment_mode || (isCredit ? 'Profit Allocation (JV)' : 'Bank Transfer'));
            const description = escapeHtml(receipt.description || (isCredit ? 'Profit Share Allocation' : 'Partner Payout Disbursement'));

            const printWin = window.open('', '_blank', 'width=940,height=960,top=30,left=100');
            if (!printWin) {
                alert('Please allow popups to preview and download the receipt PDF.');
                return;
            }

            const html = `<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt — ${refNo}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@500;600;700;800&display=swap" rel="stylesheet">
    ` + '<scr' + 'ipt src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></scr' + 'ipt>' + `
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
            color: #1e293b;
            padding: 24px 16px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .mono { font-family: 'JetBrains Mono', monospace; }

        /* Top Page Navigation Bar */
        .top-nav {
            max-width: 860px;
            margin: 0 auto 16px auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .nav-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .nav-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
            color: #334155;
        }
        .nav-title {
            font-size: 19px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.2;
            letter-spacing: -0.3px;
        }
        .nav-sub {
            font-size: 11.5px;
            color: #64748b;
            font-weight: 500;
            margin-top: 2px;
        }
        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-download {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: #a38c29;
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
            padding: 9px 18px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(163, 140, 41, 0.25);
            transition: all 0.2s ease;
        }
        .btn-download:hover {
            background: #8e7921;
            transform: translateY(-1px);
        }
        .btn-download:disabled {
            opacity: 0.75;
            cursor: not-allowed;
        }
        .btn-close {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ffffff;
            color: #334155;
            font-size: 12px;
            font-weight: 700;
            padding: 9px 16px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .btn-close:hover {
            background: #f1f5f9;
        }

        /* White Receipt Sheet Card */
        .receipt-card {
            max-width: 860px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 18px;
            border: 1.5px solid #e2dcd0;
            padding: 0;
            overflow: hidden;
            box-shadow: 0 6px 24px -4px rgba(15, 23, 42, 0.08);
        }

        /* Sleek Slate Header Banner - Flush with top and side corners */
        .company-hero {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            border-radius: 0;
            padding: 22px 28px;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0;
            border-bottom: 1.5px solid #334155;
        }
        .hero-left {
            display: flex;
            align-items: center;
            max-width: 65%;
        }
        .company-name {
            font-size: 15.5px;
            font-weight: 900;
            color: #ffffff;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            line-height: 1.35;
        }
        .hero-right {
            text-align: right;
        }
        .receipt-pill-title {
            font-size: 15px;
            font-weight: 900;
            color: #e2b855;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .receipt-no-row {
            margin-top: 4px;
            font-size: 12.5px;
        }
        .no-lbl {
            color: #94a3b8;
            font-weight: 500;
            margin-right: 6px;
        }
        .no-val {
            color: #ffffff;
            font-weight: 900;
            font-size: 14.5px;
        }

        /* Inner Receipt Padding Container */
        .receipt-body {
            padding: 22px 24px;
        }

        /* 3 Metadata Horizontal Strip */
        .meta-strip {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            background: #fcfbf8;
            border: 1.5px solid #ebe5d8;
            border-radius: 14px;
            padding: 12px 18px;
            margin-bottom: 18px;
        }
        .meta-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .meta-icon-circle {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 15px;
        }
        .meta-label {
            font-size: 8.5px;
            font-weight: 800;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: block;
            margin-bottom: 2px;
        }
        .meta-value {
            font-size: 12.5px;
            font-weight: 800;
            color: #0f172a;
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* 2 Column Details Grid */
        .grid-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 18px;
        }
        .detail-box {
            border: 1.5px solid #ebe5d8;
            border-radius: 14px;
            overflow: hidden;
            background: #ffffff;
        }
        .box-head {
            background: #fcfbf8;
            padding: 10px 16px;
            font-size: 11.5px;
            font-weight: 800;
            color: #8c733e;
            border-bottom: 1.5px solid #ebe5d8;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .box-body {
            padding: 8px 16px;
        }
        .field-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #f6f2ea;
            font-size: 11.5px;
        }
        .field-row:last-child {
            border-bottom: none;
        }
        .f-lbl {
            color: #64748b;
            font-weight: 600;
            font-size: 11px;
        }
        .f-val {
            color: #0f172a;
            font-weight: 800;
            text-align: right;
            max-width: 62%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Metallic Golden Amount Received Banner */
        .amount-banner {
            background: linear-gradient(135deg, #dfb858 0%, #fae69e 45%, #d1a038 100%);
            border: 1.5px solid #c99b32;
            border-radius: 14px;
            padding: 16px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0;
            box-shadow: 0 4px 12px rgba(184, 138, 37, 0.18);
        }
        .amount-left {
            display: flex;
            align-items: center;
            gap: 14px;
            flex: 1;
        }
        .coin-badge {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: radial-gradient(circle at 35% 30%, #fff2a8, #d4af37 45%, #96741b 85%, #634d10 100%);
            border: 1.5px solid #ffea88;
            box-shadow: 0 4px 8px rgba(150, 116, 27, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .coin-inner {
            font-size: 21px;
            font-weight: 900;
            color: #4a3809;
            text-shadow: 0 1px 1px rgba(255, 255, 255, 0.8), 0 -1px 1px rgba(0, 0, 0, 0.4);
        }
        .amt-words-lbl {
            font-size: 10px;
            font-weight: 900;
            color: #45340e;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .amt-words-val {
            font-size: 12.5px;
            font-weight: 800;
            color: #1c1505;
            font-style: italic;
            margin-top: 2px;
            line-height: 1.35;
        }
        .amount-divider {
            width: 1.5px;
            height: 42px;
            background: #a98020;
            margin: 0 20px;
            flex-shrink: 0;
        }
        .amount-right {
            text-align: right;
            flex-shrink: 0;
        }
        .amt-total-lbl {
            font-size: 10px;
            font-weight: 900;
            color: #45340e;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .amt-total-val {
            font-size: 25px;
            font-weight: 900;
            color: #110e05;
            margin-top: 2px;
            letter-spacing: -0.5px;
        }

        /* Print Media Styling */
        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm;
            }
            body {
                background: #ffffff;
                padding: 0;
            }
            .top-nav {
                display: none !important;
            }
            .receipt-card {
                box-shadow: none;
                border: 1.5px solid #ebe5d8;
                border-radius: 14px;
                max-width: 100%;
                padding: 0;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class="top-nav">
        <div class="nav-left">
            <div class="nav-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0f172a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
            </div>
            <div>
                <h1 class="nav-title">Payment Receipt</h1>
                <p class="nav-sub">View and manage partner statement receipt details</p>
            </div>
        </div>
        <div class="nav-actions">
            <button onclick="downloadDirectPdf()" class="btn-download">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                <span>Download PDF</span>
            </button>
            <button onclick="window.close()" class="btn-close">
                ✕ Close
            </button>
        </div>
    </div>

    <div class="receipt-card">
        <div class="company-hero">
            <div class="hero-left">
                <div class="company-name">${projectCompany}</div>
            </div>

            <div class="hero-right">
                <div class="receipt-pill-title">PAYMENT RECEIPT</div>
                <div class="receipt-no-row">
                    <span class="no-lbl">Receipt No.</span>
                    <span class="no-val mono">${refNo}</span>
                </div>
            </div>
        </div>

        <div class="receipt-body">
            <div class="meta-strip">
                <div class="meta-cell">
                    <div class="meta-icon-circle" style="background:#ecfdf5; color:#059669;">
                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"/></svg>
                    </div>
                    <div>
                        <span class="meta-label">RECEIPT NUMBER</span>
                        <span class="meta-value mono">${refNo}</span>
                    </div>
                </div>
                <div class="meta-cell">
                    <div class="meta-icon-circle" style="background:#fff1f2; color:#f43f5e;">
                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/></svg>
                    </div>
                    <div>
                        <span class="meta-label">RECEIPT DATE</span>
                        <span class="meta-value">${dateVal}</span>
                    </div>
                </div>
                <div class="meta-cell">
                    <div class="meta-icon-circle" style="background:#fffbeb; color:#d97706;">
                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path d="M4 4a2 2 0 00-2 2v1h16V6a2 2 0 00-2-2H4z"/><path fill-rule="evenodd" d="M18 9H2v5a2 2 0 002 2h12a2 2 0 002-2V9zM4 13a1 1 0 011-1h1a1 1 0 110 2H5a1 1 0 01-1-1zm5-1a1 1 0 100 2h1a1 1 0 100-2H9z" clip-rule="evenodd"/></svg>
                    </div>
                    <div>
                        <span class="meta-label">PAYMENT MODE</span>
                        <span class="meta-value">${payMode}</span>
                    </div>
                </div>
            </div>

            <div class="grid-details">
                <div class="detail-box">
                    <div class="box-head">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#8c733e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        <span>Customer &amp; Property Details</span>
                    </div>
                    <div class="box-body">
                        <div class="field-row">
                            <span class="f-lbl">Received From</span>
                            <span class="f-val">${partnerName}</span>
                        </div>
                        <div class="field-row">
                            <span class="f-lbl">Contact Number</span>
                            <span class="f-val">${partnerPhone}</span>
                        </div>
                        <div class="field-row">
                            <span class="f-lbl">Project / Site</span>
                            <span class="f-val">${projectName}</span>
                        </div>
                        <div class="field-row">
                            <span class="f-lbl">Unit / Door No</span>
                            <span class="f-val">${partnerRole}</span>
                        </div>
                    </div>
                </div>

                <div class="detail-box">
                    <div class="box-head">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#8c733e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="21" x2="21" y2="21"></line><line x1="3" y1="10" x2="21" y2="10"></line><polyline points="5 10 12 3 19 10"></polyline><line x1="6" y1="10" x2="6" y2="21"></line><line x1="10" y1="10" x2="10" y2="21"></line><line x1="14" y1="10" x2="14" y2="21"></line><line x1="18" y1="10" x2="18" y2="21"></line></svg>
                        <span>Payment &amp; Banking Information</span>
                    </div>
                    <div class="box-body">
                        <div class="field-row">
                            <span class="f-lbl">Company Bank A/C</span>
                            <span class="f-val">${bankName}</span>
                        </div>
                        <div class="field-row">
                            <span class="f-lbl">Cheque / Ref / UTR</span>
                            <span class="f-val mono">${refNo}</span>
                        </div>
                        <div class="field-row">
                            <span class="f-lbl">Transaction Particulars</span>
                            <span class="f-val">${description}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="amount-banner">
                <div class="amount-left">
                    <div class="coin-badge">
                        <div class="coin-inner">₹</div>
                    </div>
                    <div>
                        <div class="amt-words-lbl">Amount Received (in Words)</div>
                        <div class="amt-words-val">${amountWords || '—'}</div>
                    </div>
                </div>
                <div class="amount-divider"></div>
                <div class="amount-right">
                    <div class="amt-total-lbl">Total Received</div>
                    <div class="amt-total-val mono">${amountFormatted}</div>
                </div>
            </div>
        </div>
    </div>

    ` + '<scr' + 'ipt>' + `
    function downloadDirectPdf() {
        const element = document.querySelector('.receipt-card');
        const btn = document.querySelector('.btn-download');
        if (!element) return;

        const originalContent = btn.innerHTML;
        btn.innerHTML = '<span>⏳ Downloading...</span>';
        btn.disabled = true;

        const opt = {
            margin: [8, 8, 8, 8],
            filename: 'Payment_Receipt_${refNo}.pdf',
            image: { type: 'jpeg', quality: 0.98 },
            html2canvas: { scale: 2, useCORS: true, logging: false },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
        };

        if (typeof html2pdf !== 'undefined') {
            html2pdf().set(opt).from(element).save().then(() => {
                btn.innerHTML = '<span>✓ Downloaded</span>';
                setTimeout(() => {
                    btn.innerHTML = originalContent;
                    btn.disabled = false;
                }, 2500);
            }).catch(err => {
                console.error('PDF Error:', err);
                btn.innerHTML = originalContent;
                btn.disabled = false;
            });
        } else {
            btn.innerHTML = originalContent;
            btn.disabled = false;
            alert('PDF generator is loading. Please try again.');
        }
    }
    ` + '</scr' + 'ipt>' + `
</body>
</html>`;

            printWin.document.open();
            printWin.document.write(html);
            printWin.document.close();
        },

        printReport(title) {
            window.print();
        },

        exportPdf() {
            const agreedPct = this.filters.partner_id
                ? Number((this.matrixList.find(m => String(m.id) === String(this.filters.partner_id))?.share_pct) || 0)
                : Number(this.totalMatrixAgreedPct || 0);

            const payload = {
                filters: {
                    partner_id: this.filters.partner_id || '',
                    project_id: this.filters.project_id || '',
                    date_range: this.filters.date_range || '',
                    from_date: this.filters.from_date || '',
                    to_date: this.filters.to_date || '',
                    search: this.filters.search || ''
                },
                kpis: {
                    agreed_share_pct: agreedPct,
                    capital_contributed: Number(this.totalCapitalContributed || 0),
                    payouts_released: Number(this.totalPayoutsReleased || 0)
                },
                ledgerRows: (this.filteredLedger || []).map(r => ({
                    date: r.date || '',
                    partner_name: r.partner_name || '',
                    ref_no: r.ref_no || '',
                    description: r.description || '',
                    payment_mode: r.payment_mode || '',
                    amount: Number(r.debit || r.amount || 0),
                    running_balance: Number(r.running_balance || 0)
                })),
                matrixRows: (this.filteredMatrixList || []).map(m => ({
                    name: m.name || '',
                    role: m.role || '',
                    share_pct: Number(m.share_pct || 0),
                    total_contribs: Number(m.total_contribs || 0),
                    total_payouts: Number(m.total_payouts || 0)
                }))
            };

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route('reports.partner_statements.export_pdf') }}';
            form.target = '_blank';
            form.style.display = 'none';

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = document.getElementsByName('csrf-token')[0]?.getAttribute('content') || '{{ csrf_token() }}';
            form.appendChild(csrfInput);

            const payloadInput = document.createElement('input');
            payloadInput.type = 'hidden';
            payloadInput.name = 'payload';
            payloadInput.value = JSON.stringify(payload);
            form.appendChild(payloadInput);

            document.body.appendChild(form);
            form.submit();
            setTimeout(() => form.remove(), 500);
        },

        async exportExcel() {
            if (typeof window.ExcelJS === 'undefined') {
                alert('Excel export library is still loading. Please try again.');
                return;
            }

            const workbook = new window.ExcelJS.Workbook();
            workbook.creator = 'Hindustan Real Estate ERP';
            workbook.created = new Date();

            const projObj = (this.projects || []).find(p => String(p.id) === String(this.filters.project_id || ''))
                         || (this.projects || []).find(p => p.is_active)
                         || (this.projects || [])[0]
                         || null;
            const projectLabel = projObj ? projObj.name : 'All Projects';
            const partObj = this.filters.partner_id
                ? (this.partners || []).find(p => String(p.id) === String(this.filters.partner_id))
                : null;
            const partnerLabel = partObj ? partObj.name : 'All Partners';
            const periodLabel = (this.filters.from_date && this.filters.to_date)
                ? `${this.formatDate(this.filters.from_date)} to ${this.formatDate(this.filters.to_date)}`
                : (this.filters.date_range && this.filters.date_range !== 'inception' ? this.filters.date_range : 'All Financial Years');
            const nowStr = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })
                + ', ' + new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });

            const ledgerRows = this.filteredLedger || [];
            const matrixRows = this.filteredMatrixList || [];
            const agreedPct = this.filters.partner_id
                ? Number((this.matrixList.find(m => String(m.id) === String(this.filters.partner_id))?.share_pct) || 0)
                : Number(this.totalMatrixAgreedPct || 0);
            const totalContrib = Number(this.totalCapitalContributed || 0);
            const totalPayout = Number(this.totalPayoutsReleased || 0);

            const thinBorder = {
                top: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                left: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                right: { style: 'thin', color: { argb: 'FFCBD5E1' } }
            };
            const headerBorder = {
                top: { style: 'thin', color: { argb: 'FF1E293B' } },
                left: { style: 'thin', color: { argb: 'FF1E293B' } },
                bottom: { style: 'medium', color: { argb: 'FF0F172A' } },
                right: { style: 'thin', color: { argb: 'FF1E293B' } }
            };
            const styleBanner = (ws, colCount, titleText, subText) => {
                const lastCol = ws.getColumn(colCount).letter;
                ws.mergeCells(`A1:${lastCol}1`);
                const r1 = ws.getRow(1);
                r1.height = 38;
                const c1 = ws.getCell('A1');
                c1.value = titleText;
                c1.font = { name: 'Calibri', size: 15, bold: true, color: { argb: 'FFFFFFFF' } };
                c1.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= colCount; c++) {
                    ws.getCell(1, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF17365D' } };
                    ws.getCell(1, c).border = headerBorder;
                }

                ws.mergeCells(`A2:${lastCol}2`);
                const r2 = ws.getRow(2);
                r2.height = 24;
                const c2 = ws.getCell('A2');
                c2.value = subText;
                c2.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                c2.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= colCount; c++) {
                    ws.getCell(2, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF007398' } };
                    ws.getCell(2, c).border = headerBorder;
                }
            };
            const styleTableHeader = (row, colCount) => {
                row.height = 28;
                for (let c = 1; c <= colCount; c++) {
                    const cell = row.getCell(c);
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF17365D' } };
                    cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                    cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                    cell.border = headerBorder;
                }
            };
            const styleFooterRow = (row, colCount) => {
                row.height = 30;
                for (let c = 1; c <= colCount; c++) {
                    const cell = row.getCell(c);
                    cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF17365D' } };
                    cell.font = { name: 'Calibri', size: 12, bold: true, color: { argb: 'FFFFFFFF' } };
                    cell.border = headerBorder;
                }
            };

            const buildLedgerSheet = (sheetName, titleText, subText, withKpis, footerLabel) => {
                const ws = workbook.addWorksheet(sheetName);
                ws.columns = [
                    { width: 9 },
                    { width: 15 },
                    { width: 24 },
                    { width: 24 },
                    { width: 38 },
                    { width: 24 },
                    { width: 20 },
                    { width: 22 }
                ];
                styleBanner(ws, 8, titleText, subText);

                let headerRowIdx = 4;
                if (withKpis) {
                    ws.mergeCells('A3:B3');
                    ws.getCell('A3').value = 'Agreed Equity Share (%)';
                    ws.getCell('C3').value = `${agreedPct.toFixed(1)}%`;
                    ws.mergeCells('D3:E3');
                    ws.getCell('D3').value = 'Total Capital Contributed';
                    ws.getCell('F3').value = totalContrib;
                    ws.getCell('F3').numFmt = '₹#,##0';
                    ws.getCell('G3').value = 'Total Payouts Released';
                    ws.getCell('H3').value = totalPayout;
                    ws.getCell('H3').numFmt = '₹#,##0';
                    ws.getRow(3).height = 24;
                    for (let c = 1; c <= 8; c++) {
                        const cell = ws.getCell(3, c);
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: [3, 6, 8].includes(c) ? 'FFFFFFFF' : 'FFF8FAFC' } };
                        cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: c === 8 ? 'FFB91C1C' : (c === 6 ? 'FF047857' : 'FF17365D') } };
                        cell.alignment = { horizontal: [3, 6, 8].includes(c) ? 'right' : 'left', vertical: 'middle' };
                        cell.border = thinBorder;
                    }
                    ws.getRow(4).height = 10;
                    headerRowIdx = 5;
                } else {
                    ws.getRow(3).height = 10;
                }

                const hRow = ws.getRow(headerRowIdx);
                hRow.values = ['SL NO', 'DATE', 'PARTNER NAME', 'VOUCHER / REF NO', 'DESCRIPTION / PARTICULARS', 'PAYMENT MODE', 'PAYOUT AMOUNT (₹)', 'CUMULATIVE PAYOUT (₹)'];
                styleTableHeader(hRow, 8);

                let rIdx = headerRowIdx + 1;
                ledgerRows.forEach((entry, idx) => {
                    const row = ws.getRow(rIdx++);
                    const amt = Number(entry.debit || entry.amount || 0);
                    const cum = Number(entry.running_balance || 0);
                    row.values = [
                        idx + 1,
                        this.formatDate(entry.date),
                        entry.partner_name || '—',
                        entry.ref_no || '—',
                        entry.description || '—',
                        entry.payment_mode || '—',
                        amt,
                        cum
                    ];
                    row.height = 24;
                    for (let c = 1; c <= 8; c++) {
                        const cell = row.getCell(c);
                        cell.font = { name: 'Calibri', size: 10.5, bold: [3, 7, 8].includes(c), color: { argb: c === 7 ? 'FFB91C1C' : 'FF1E293B' } };
                        cell.alignment = { horizontal: [1, 2, 6].includes(c) ? 'center' : ([7, 8].includes(c) ? 'right' : 'left'), vertical: 'middle', wrapText: true };
                        if (idx % 2 === 1) cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
                        cell.border = thinBorder;
                        if (c === 7 || c === 8) cell.numFmt = '₹#,##0';
                    }
                });

                ws.mergeCells(`A${rIdx}:F${rIdx}`);
                const fRow = ws.getRow(rIdx);
                fRow.getCell(1).value = footerLabel;
                fRow.getCell(7).value = totalPayout;
                fRow.getCell(8).value = totalPayout;
                styleFooterRow(fRow, 8);
                fRow.getCell(1).alignment = { horizontal: 'right', vertical: 'middle' };
                fRow.getCell(7).alignment = { horizontal: 'right', vertical: 'middle' };
                fRow.getCell(8).alignment = { horizontal: 'right', vertical: 'middle' };
                fRow.getCell(7).numFmt = '₹#,##0';
                fRow.getCell(8).numFmt = '₹#,##0';
            };

            // ── SHEET 1: Partner Statement ──
            buildLedgerSheet(
                'Partner Statement',
                `${projectLabel.toUpperCase()} — PARTNER STATEMENT & EQUITY LEDGER`,
                `Partner: ${partnerLabel}  |  Period: ${periodLabel}  |  Generated On: ${nowStr}`,
                true,
                'TOTAL PAYOUTS RELEASED'
            );

            // ── SHEET 2: Profit Sharing Summary ──
            const ws2 = workbook.addWorksheet('Profit Sharing Summary');
            ws2.columns = [
                { width: 9 },
                { width: 28 },
                { width: 26 },
                { width: 18 },
                { width: 24 },
                { width: 24 },
                { width: 24 }
            ];
            styleBanner(
                ws2,
                7,
                `${projectLabel.toUpperCase()} — PROFIT SHARING & EQUITY POSITION SUMMARY`,
                `Partner: ${partnerLabel}  |  Generated On: ${nowStr}`
            );
            ws2.getRow(3).height = 10;

            const h2 = ws2.getRow(4);
            h2.values = ['SL NO', 'PARTNER NAME', 'ROLE / DESIGNATION', 'AGREED SHARE (%)', 'CAPITAL CONTRIBUTED (₹)', 'PAYOUTS RELEASED (₹)', 'NET CAPITAL POSITION (₹)'];
            styleTableHeader(h2, 7);

            let rIdx2 = 5;
            matrixRows.forEach((pRow, idx) => {
                const row = ws2.getRow(rIdx2++);
                const pct = Number(pRow.share_pct || 0);
                const contrib = Number(pRow.total_contribs || 0);
                const payout = Number(pRow.total_payouts || 0);
                const netBal = contrib - payout;
                row.values = [
                    idx + 1,
                    pRow.name || '—',
                    pRow.role || 'Partner',
                    `${pct.toFixed(1)}%`,
                    contrib,
                    payout,
                    netBal
                ];
                row.height = 24;
                for (let c = 1; c <= 7; c++) {
                    const cell = row.getCell(c);
                    cell.font = { name: 'Calibri', size: 10.5, bold: [2, 4, 5, 6, 7].includes(c), color: { argb: c === 5 ? 'FF047857' : (c === 6 ? 'FFB91C1C' : 'FF1E293B') } };
                    cell.alignment = { horizontal: [1, 4].includes(c) ? 'center' : (c >= 5 ? 'right' : 'left'), vertical: 'middle', wrapText: true };
                    if (idx % 2 === 1) cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF8FAFC' } };
                    cell.border = thinBorder;
                    if (c >= 5) cell.numFmt = '₹#,##0';
                }
            });

            ws2.mergeCells(`A${rIdx2}:C${rIdx2}`);
            const f2 = ws2.getRow(rIdx2);
            const mContribSum = Number(this.totalMatrixContribs || 0);
            const mPayoutSum = Number(this.totalMatrixPayouts || 0);
            f2.getCell(1).value = 'PROJECT TOTALS';
            f2.getCell(4).value = `${Number(this.totalMatrixAgreedPct || 0).toFixed(1)}%`;
            f2.getCell(5).value = mContribSum;
            f2.getCell(6).value = mPayoutSum;
            f2.getCell(7).value = mContribSum - mPayoutSum;
            styleFooterRow(f2, 7);
            f2.getCell(1).alignment = { horizontal: 'right', vertical: 'middle' };
            f2.getCell(4).alignment = { horizontal: 'center', vertical: 'middle' };
            for (let c = 5; c <= 7; c++) {
                f2.getCell(c).alignment = { horizontal: 'right', vertical: 'middle' };
                f2.getCell(c).numFmt = '₹#,##0';
            }

            // ── SHEET 3: Distribution History Log ──
            buildLedgerSheet(
                'Distribution History Log',
                `${projectLabel.toUpperCase()} — PAYOUT DISTRIBUTION HISTORY LOG`,
                `Partner: ${partnerLabel}  |  Period: ${periodLabel}  |  Generated On: ${nowStr}`,
                false,
                'TOTAL DISTRIBUTION LOG SUMMARY'
            );

            const buffer = await workbook.xlsx.writeBuffer();
            const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
            const url = window.URL.createObjectURL(blob);
            const anchor = document.createElement('a');
            anchor.href = url;
            anchor.download = 'Partner_Statements_Report.xlsx';
            anchor.click();
            window.URL.revokeObjectURL(url);
        }
    }
}
</script>

{{-- ── HIDDEN EXCEL EXPORT TABLES (STYLED TO MATCH SALES REPORT EXCEL DESIGN) ── --}}
<div class="hidden" style="display: none;">

    {{-- 1. PARTNER STATEMENT EXCEL TABLE --}}
    <table id="partnerStatementExcelTable" border="1" style="border-collapse: collapse; font-family: 'Calibri', 'Aptos', sans-serif; font-size: 10pt; border: 2.0pt solid #1e293b;">
        <colgroup>
            <col width="60" style="width: 45pt;" />
            <col width="130" style="width: 98pt;" />
            <col width="180" style="width: 135pt;" />
            <col width="140" style="width: 105pt;" />
            <col width="320" style="width: 240pt;" />
            <col width="160" style="width: 120pt;" />
            <col width="160" style="width: 120pt;" />
            <col width="180" style="width: 135pt;" />
        </colgroup>
        <thead>
            <tr height="45" style="height: 45pt;">
                <th colspan="8" bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 14pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 12px 0; font-family: 'Calibri', 'Aptos', sans-serif;">
                    HINDUSTAN ERP: PARTNER STATEMENT & EQUITY LEDGER REPORT
                </th>
            </tr>
            <tr height="30" style="height: 30pt;">
                <th colspan="8" bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: left; vertical-align: middle; border: 1px solid #475569; padding: 6px 10px; font-family: 'Calibri', 'Aptos', sans-serif;">
                    EXECUTIVE SUMMARY & METRIC KPIS
                </th>
            </tr>
            <tr height="25" style="height: 25pt;">
                <th colspan="2" bgcolor="#f8fafc" style="background-color: #f8fafc; color: #17365D; font-weight: bold; font-size: 9.5pt; text-align: left; vertical-align: middle; border: 1px solid #cbd5e1;">Agreed Profit Share:</th>
                <th colspan="2" bgcolor="#ffffff" style="background-color: #ffffff; color: #17365D; font-weight: bold; font-size: 10pt; text-align: right; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '0.00%';">{{ number_format((float)($agreedProfitShare ?? 0), 2) }}%</th>
                <th colspan="2" bgcolor="#f8fafc" style="background-color: #f8fafc; color: #17365D; font-weight: bold; font-size: 9.5pt; text-align: left; vertical-align: middle; border: 1px solid #cbd5e1;">Earned Profit Share:</th>
                <th colspan="2" bgcolor="#ffffff" style="background-color: #ffffff; color: #17365D; font-weight: bold; font-size: 10pt; text-align: right; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)($earnedProfitShare ?? $totalCredit ?? 0) }}</th>
            </tr>
            <tr height="25" style="height: 25pt;">
                <th colspan="2" bgcolor="#f8fafc" style="background-color: #f8fafc; color: #17365D; font-weight: bold; font-size: 9.5pt; text-align: left; vertical-align: middle; border: 1px solid #cbd5e1;">Total Payouts Released:</th>
                <th colspan="2" bgcolor="#ffffff" style="background-color: #ffffff; color: #17365D; font-weight: bold; font-size: 10pt; text-align: right; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)($totalPayoutsReleased ?? $totalDebit ?? 0) }}</th>
                <th colspan="2" bgcolor="#f8fafc" style="background-color: #f8fafc; color: #17365D; font-weight: bold; font-size: 9.5pt; text-align: left; vertical-align: middle; border: 1px solid #cbd5e1;">Current Net Equity Balance:</th>
                <th colspan="2" bgcolor="#ffffff" style="background-color: #ffffff; color: #17365D; font-weight: bold; font-size: 10pt; text-align: right; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)($currentNetEquityBalance ?? $runningBalance ?? 0) }}</th>
            </tr>
            <tr height="15" style="height: 15pt;"><th colspan="8" bgcolor="#ffffff" style="border: none;"></th></tr>
            <tr height="30" style="height: 30pt;">
                <th colspan="8" bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: left; vertical-align: middle; border: 1px solid #475569; padding: 6px 10px; font-family: 'Calibri', 'Aptos', sans-serif;">
                    A. INDIVIDUAL PARTNER STATEMENT OF ACCOUNT (RUNNING LEDGER)
                </th>
            </tr>
            <tr height="35" style="height: 35pt;">
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">SL NO</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; mso-number-format: 'yyyy\-mm\-dd';">TRANSACTION DATE</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">PARTNER NAME</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">VOUCHER / REF NO</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">DESCRIPTION / TRANSACTION TYPE</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">PROFIT SHARE ALLOCATED (CREDIT)</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">PAYOUT RELEASED (DEBIT)</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">RUNNING PAYABLE BALANCE</th>
            </tr>
        </thead>
        <tbody>
            @foreach($runningLedger as $index => $entry)
                <tr height="24" style="height: 24pt;">
                    <td style="text-align: center; vertical-align: middle; border: 1px solid #cbd5e1;">{{ $index + 1 }}</td>
                    <td style="text-align: center; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: 'yyyy\-mm\-dd';">{{ is_object($entry) ? $entry->date : ($entry['date'] ?? '') }}</td>
                    <td style="text-align: left; font-weight: bold; vertical-align: middle; border: 1px solid #cbd5e1;">{{ is_object($entry) ? $entry->partner_name : ($entry['partner_name'] ?? '') }}</td>
                    <td style="text-align: center; font-family: monospace; vertical-align: middle; border: 1px solid #cbd5e1;">{{ is_object($entry) ? $entry->ref_no : ($entry['ref_no'] ?? '') }}</td>
                    <td style="text-align: left; vertical-align: middle; border: 1px solid #cbd5e1;">{{ (is_object($entry) ? $entry->description : ($entry['description'] ?? '')) . (!empty(is_object($entry) ? ($entry->payment_mode ?? '') : ($entry['payment_mode'] ?? '')) ? ' ('.(is_object($entry) ? $entry->payment_mode : $entry['payment_mode']).')' : '') }}</td>
                    <td style="text-align: right; color: #059669; font-weight: bold; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)(is_object($entry) ? $entry->credit : ($entry['credit'] ?? 0)) }}</td>
                    <td style="text-align: right; color: #e11d48; font-weight: bold; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)(is_object($entry) ? $entry->debit : ($entry['debit'] ?? 0)) }}</td>
                    <td style="text-align: right; font-weight: bold; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)(is_object($entry) ? $entry->running_balance : ($entry['running_balance'] ?? 0)) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr height="28" style="height: 28pt; background-color: #ffffff;">
                <td colspan="5" bgcolor="#ffffff" style="background-color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #cbd5e1;">TOTAL LEDGER BALANCE</td>
                <td bgcolor="#ffffff" style="background-color: #ffffff; font-weight: bold; text-align: right; color: #059669; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)($totalCredit ?? 0) }}</td>
                <td bgcolor="#ffffff" style="background-color: #ffffff; font-weight: bold; text-align: right; color: #e11d48; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)($totalDebit ?? 0) }}</td>
                <td bgcolor="#ffffff" style="background-color: #ffffff; font-weight: bold; text-align: right; color: #17365D; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)($runningBalance ?? 0) }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- 2. PROFIT SHARING SUMMARY EXCEL TABLE --}}
    <table id="profitSharingExcelTable" border="1" style="border-collapse: collapse; font-family: 'Calibri', 'Aptos', sans-serif; font-size: 10pt; border: 2.0pt solid #1e293b;">
        <colgroup>
            <col width="60" style="width: 45pt;" />
            <col width="200" style="width: 150pt;" />
            <col width="180" style="width: 135pt;" />
            <col width="120" style="width: 90pt;" />
            <col width="180" style="width: 135pt;" />
            <col width="180" style="width: 135pt;" />
            <col width="180" style="width: 135pt;" />
        </colgroup>
        <thead>
            <tr height="45" style="height: 45pt;">
                <th colspan="8" bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 14pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 12px 0; font-family: 'Calibri', 'Aptos', sans-serif;">
                    HINDUSTAN ERP: PROJECT PROFIT SHARING & EQUITY DISTRIBUTION SUMMARY
                </th>
            </tr>
            <tr height="35" style="height: 35pt;">
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">SL NO</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">PARTNER NAME</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">ROLE / ENTITY TYPE</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">AGREED SHARE (%)</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">CAPITAL CONTRIBUTIONS</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">TOTAL ALLOCATED NET PROFIT</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">TOTAL PAYOUTS RELEASED</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">CURRENT NET BALANCE OWED</th>
            </tr>
        </thead>
        <tbody>
            @foreach($matrixPartners as $pIdx => $pRow)
                <tr height="25" style="height: 25pt;">
                    <td style="text-align: center; vertical-align: middle; border: 1px solid #cbd5e1;">{{ $pIdx + 1 }}</td>
                    <td style="text-align: left; font-weight: bold; vertical-align: middle; border: 1px solid #cbd5e1;">{{ is_object($pRow) ? $pRow->name : ($pRow['name'] ?? '') }}</td>
                    <td style="text-align: left; vertical-align: middle; border: 1px solid #cbd5e1;">{{ is_object($pRow) ? $pRow->role : ($pRow['role'] ?? '') }}</td>
                    <td style="text-align: center; font-weight: bold; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '0.00%';">{{ number_format((float)(is_object($pRow) ? $pRow->share_pct : ($pRow['share_pct'] ?? 0)), 2) }}%</td>
                    <td style="text-align: right; color: #059669; font-weight: bold; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)(is_object($pRow) ? ($pRow->total_contribs ?? 0) : ($pRow['total_contribs'] ?? 0)) }}</td>
                    <td style="text-align: right; color: #059669; font-weight: bold; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)(is_object($pRow) ? $pRow->total_allocated : ($pRow['total_allocated'] ?? 0)) }}</td>
                    <td style="text-align: right; color: #e11d48; font-weight: bold; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)(is_object($pRow) ? $pRow->total_payouts : ($pRow['total_payouts'] ?? 0)) }}</td>
                    <td style="text-align: right; color: #17365D; font-weight: bold; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)(is_object($pRow) ? $pRow->net_balance : ($pRow['net_balance'] ?? 0)) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr height="28" style="height: 28pt; background-color: #ffffff;">
                <td colspan="3" bgcolor="#ffffff" style="background-color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #cbd5e1;">PROJECT TOTALS</td>
                <td bgcolor="#ffffff" style="background-color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '0.00%';">{{ number_format((float)($totalMatrixAgreedPct ?? 0), 2) }}%</td>
                <td bgcolor="#ffffff" style="background-color: #ffffff; font-weight: bold; text-align: right; color: #059669; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)($totalMatrixContribs ?? 0) }}</td>
                <td bgcolor="#ffffff" style="background-color: #ffffff; font-weight: bold; text-align: right; color: #059669; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)($totalMatrixAllocated ?? 0) }}</td>
                <td bgcolor="#ffffff" style="background-color: #ffffff; font-weight: bold; text-align: right; color: #e11d48; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)($totalMatrixPayouts ?? 0) }}</td>
                <td bgcolor="#ffffff" style="background-color: #ffffff; font-weight: bold; text-align: right; color: #17365D; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)((($totalMatrixContribs ?? 0) + ($totalMatrixAllocated ?? 0)) - ($totalMatrixPayouts ?? 0)) }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- 3. DISTRIBUTION HISTORY LOG EXCEL TABLE --}}
    <table id="distributionHistoryExcelTable" border="1" style="border-collapse: collapse; font-family: 'Calibri', 'Aptos', sans-serif; font-size: 10pt; border: 2.0pt solid #1e293b;">
        <colgroup>
            <col width="60" style="width: 45pt;" />
            <col width="130" style="width: 98pt;" />
            <col width="180" style="width: 135pt;" />
            <col width="150" style="width: 113pt;" />
            <col width="320" style="width: 240pt;" />
            <col width="160" style="width: 120pt;" />
            <col width="160" style="width: 120pt;" />
            <col width="180" style="width: 135pt;" />
        </colgroup>
        <thead>
            <tr height="45" style="height: 45pt;">
                <th colspan="8" bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 14pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 12px 0; font-family: 'Calibri', 'Aptos', sans-serif;">
                    HINDUSTAN ERP: PARTNER PROFIT ALLOCATION & PAYOUT DISTRIBUTION HISTORY LOG
                </th>
            </tr>
            <tr height="35" style="height: 35pt;">
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">SL NO</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; mso-number-format: 'yyyy\-mm\-dd';">DATE</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">PARTNER NAME</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">REF / VOUCHER NO</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">DESCRIPTION</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">ALLOCATED PROFIT (CREDIT)</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">PAYOUT RELEASED (DEBIT)</th>
                <th bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">RUNNING BALANCE</th>
            </tr>
        </thead>
        <tbody>
            @foreach($runningLedger as $index => $entry)
                <tr height="24" style="height: 24pt;">
                    <td style="text-align: center; vertical-align: middle; border: 1px solid #cbd5e1;">{{ $index + 1 }}</td>
                    <td style="text-align: center; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: 'yyyy\-mm\-dd';">{{ is_object($entry) ? $entry->date : ($entry['date'] ?? '') }}</td>
                    <td style="text-align: left; font-weight: bold; vertical-align: middle; border: 1px solid #cbd5e1;">{{ is_object($entry) ? $entry->partner_name : ($entry['partner_name'] ?? '') }}</td>
                    <td style="text-align: center; font-family: monospace; vertical-align: middle; border: 1px solid #cbd5e1;">{{ is_object($entry) ? $entry->ref_no : ($entry['ref_no'] ?? '') }}</td>
                    <td style="text-align: left; vertical-align: middle; border: 1px solid #cbd5e1;">{{ (is_object($entry) ? $entry->description : ($entry['description'] ?? '')) . (!empty(is_object($entry) ? ($entry->payment_mode ?? '') : ($entry['payment_mode'] ?? '')) ? ' ('.(is_object($entry) ? $entry->payment_mode : $entry['payment_mode']).')' : '') }}</td>
                    <td style="text-align: right; color: #059669; font-weight: bold; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)(is_object($entry) ? $entry->credit : ($entry['credit'] ?? 0)) }}</td>
                    <td style="text-align: right; color: #e11d48; font-weight: bold; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)(is_object($entry) ? $entry->debit : ($entry['debit'] ?? 0)) }}</td>
                    <td style="text-align: right; font-weight: bold; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)(is_object($entry) ? $entry->running_balance : ($entry['running_balance'] ?? 0)) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr height="28" style="height: 28pt; background-color: #ffffff;">
                <td colspan="5" bgcolor="#ffffff" style="background-color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #cbd5e1;">TOTAL DISTRIBUTION LOG SUMMARY</td>
                <td bgcolor="#ffffff" style="background-color: #ffffff; font-weight: bold; text-align: right; color: #059669; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)($totalCredit ?? 0) }}</td>
                <td bgcolor="#ffffff" style="background-color: #ffffff; font-weight: bold; text-align: right; color: #e11d48; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)($totalDebit ?? 0) }}</td>
                <td bgcolor="#ffffff" style="background-color: #ffffff; font-weight: bold; text-align: right; color: #17365D; vertical-align: middle; border: 1px solid #cbd5e1; mso-number-format: '\#\,\#\#0\.00';">{{ (float)($runningBalance ?? 0) }}</td>
            </tr>
        </tfoot>
    </table>

</div>

@include('reports.partials.script')

@include('partials.amount-words-tooltip')

</x-erp-layout>
