<x-erp-layout title="Partner Contribution" headerTitle="Partner Contribution">

    {{-- ExcelJS CDN Library for Executive Client-side Excel Export --}}
    <script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>

    <div class="max-w-[1800px] mx-auto space-y-6" x-data="partnerContributionsApp()">
        
        {{-- Flash Notifications --}}
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold uppercase tracking-wide flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>{{ session('success') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900 font-black">✕</button>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold uppercase tracking-wide flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-rose-600 hover:opacity-75 font-black">✕</button>
            </div>
        @endif

        {{-- Top Page Header Card --}}
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-[#a38c29]/10 text-[#a38c29] flex items-center justify-center shrink-0 border border-[#a38c29]/20 shadow-xs">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
                <div>
                    <div class="flex items-center gap-2 text-xs font-semibold text-slate-400 mb-1">
                        <span>Finance</span>
                        <svg class="w-3 h-3 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        <span class="text-[#a38c29] font-bold">Partner Contribution</span>
                    </div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight">Partner Contribution</h1>
                    <p class="text-xs text-slate-500 mt-0.5 font-medium">Record partner contribution made through company bank account</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" @click="exportToExcel()"
                        class="h-[38px] px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold rounded-xl transition-all shadow hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer active:scale-[0.98]">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>EXPORT EXCEL</span>
                </button>
                <button type="button" @click="exportPdf()"
                        class="h-[38px] px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold rounded-xl transition-all shadow hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer active:scale-[0.98]">
                    <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="none">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="3" y="11.5" width="18" height="7.5" rx="1.5" fill="currentColor"/>
                        <text x="12" y="17" text-anchor="middle" font-size="5.8" font-weight="900" font-family="Arial, Helvetica, sans-serif" fill="#e11d48">PDF</text>
                    </svg>
                    <span>EXPORT PDF</span>
                </button>
                <button type="button" @click="openAddContributionModal()"
                    class="inline-flex items-center justify-center gap-2 h-[38px] px-5 py-2 bg-gradient-to-r from-[#a38c29] via-[#947e24] to-[#8a7522] hover:from-[#8a7522] hover:to-[#73611c] text-white rounded-xl text-xs font-black uppercase tracking-wider transition shadow-md border border-[#a38c29]/40 cursor-pointer">
                    <svg class="w-4 h-4 text-white shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    <span>Add Contribution</span>
                </button>
            </div>
        </div>

        {{-- Subtle Warning Toast (Date Range Guard) --}}
        <div x-show="dateToast.open" x-cloak x-transition.opacity
             style="display: none;"
             class="fixed bottom-5 right-5 z-50 px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 shadow-lg text-xs font-bold flex items-center gap-2">
            <span x-text="dateToast.message"></span>
            <button type="button" @click="dateToast.open = false" class="ml-1 text-amber-700 hover:text-amber-950 font-black cursor-pointer">✕</button>
        </div>

        {{-- Ultra-Clean Modern Search & Filter Panel (Live Instant Filter) --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm transition-all erp-filter-card">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 erp-filter-container">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 flex-1">
                    
                    {{-- 1. Live Instant Search Input --}}
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="text" x-model="filters.search" @input="currentPage = 1; triggerLoadingEffect()" placeholder="Search Ref, Remarks, Partner..." autocomplete="off"
                               class="w-full erp-search-input pl-10 pr-9">
                        <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center" x-show="filters.search && filters.search.length > 0" style="display: none;">
                            <button type="button" @click="filters.search = ''; currentPage = 1; triggerLoadingEffect()" class="p-1 rounded-md bg-slate-200/70 hover:bg-rose-500 hover:text-white text-slate-600 transition cursor-pointer" title="Clear Search">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- 2. Project Filter (Custom Popover) --}}
                    <div class="relative w-full" 
                         x-data="{ 
                            open: false, 
                            search: '',
                            getSelectedName() {
                                if (!filters.project_id) return '— All Projects —';
                                const p = projectsList.find(x => String(x.id) === String(filters.project_id));
                                return p ? p.name : '— All Projects —';
                            },
                            getFilteredList() {
                                if (!this.search) return projectsList;
                                const s = this.search.toLowerCase();
                                return projectsList.filter(p => p.name.toLowerCase().includes(s));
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
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10" x-show="projectsList.length > 5">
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

                    {{-- 3. Partner Filter (Custom Popover) --}}
                    <div class="relative w-full" 
                         x-data="{ 
                            open: false, 
                            search: '',
                            getSelectedName() {
                                if (!filters.partner_id) return '— All Partners —';
                                const part = partnersList.find(x => String(x.id) === String(filters.partner_id));
                                return part ? part.name : '— All Partners —';
                            },
                            getFilteredList() {
                                if (!this.search) return partnersList;
                                const s = this.search.toLowerCase();
                                return partnersList.filter(p => p.name.toLowerCase().includes(s));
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
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10" x-show="partnersList.length > 5">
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

                    {{-- 4. Financial Year Filter --}}
                    <div class="relative w-full" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" @click="open = !open" class="erp-dropdown-trigger w-full" :class="open ? 'active' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span x-text="getSelectedFyLabel()"
                                      :class="filters.financial_year && filters.financial_year !== 'All' ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      class="truncate text-xs"></span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="filters.financial_year && filters.financial_year !== 'All'">
                                    <span @click.stop="selectFinancialYear('All'); open = false" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Financial Year">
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
                             class="erp-dropdown-popover w-full" style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-60">
                                <div @click="selectFinancialYear('All'); open = false" class="erp-dropdown-option" :class="filters.financial_year === 'All' || !filters.financial_year ? 'selected-all' : ''">
                                    <span>All Financial Years</span>
                                </div>
                                <template x-for="fy in financialYearsList" :key="fy.value">
                                    <div @click="selectFinancialYear(fy.value); open = false" class="erp-dropdown-option" :class="filters.financial_year === fy.value ? 'selected' : ''">
                                        <span x-text="fy.label"></span>
                                        <span class="text-[10px] text-slate-400 font-mono" x-text="fy.range"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- 5. From Date Filter --}}
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <input type="date" x-model="filters.from_date" @change="onManualDateChange('from')"
                               title="From Date"
                               class="w-full erp-input erp-date-input">
                    </div>

                    {{-- 6. To Date Filter --}}
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <input type="date" x-model="filters.to_date" :min="filters.from_date || null" @change="onManualDateChange('to')"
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

        {{-- Contributions Table Card (Standard ERP Table Header & Layout) --}}
        <div class="relative bg-white rounded-2xl border border-slate-200/80 shadow-sm flex flex-col">
            {{-- Loading Spinner Overlay --}}
            <div x-show="isLoading" x-cloak
                 class="absolute inset-0 bg-white/70 backdrop-blur-[1px] flex items-center justify-center z-30 transition-opacity rounded-2xl print:hidden"
                 style="display: none;">
                <div class="flex items-center gap-2.5 px-4 py-2.5 bg-slate-900/90 text-white rounded-xl shadow-xl text-xs font-bold">
                    <svg class="animate-spin w-4 h-4 text-[#a38c29]" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Updating Partner Contributions...</span>
                </div>
            </div>
            
            <div id="contributions-container" class="overflow-x-auto custom-scrollbar rounded-t-2xl">
                <table id="contributions-table" class="w-full text-left border-collapse text-xs">
                    <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider sticky top-0 z-10">
                        <tr class="erp-table-header border-b border-slate-700 text-center">
                            <th class="py-3 px-3.5 erp-table-header border-r border-slate-600 whitespace-nowrap">DATE</th>
                            <th class="py-3 px-3.5 erp-table-header border-r border-slate-600 text-left whitespace-nowrap">PARTNER</th>
                            <th class="py-3 px-3.5 erp-table-header border-r border-slate-600 text-left whitespace-nowrap">PROJECT</th>
                            <th class="py-3 px-3.5 erp-table-header border-r border-slate-600 text-right whitespace-nowrap">AMOUNT</th>
                            <th class="py-3 px-3.5 erp-table-header border-r border-slate-600 text-left whitespace-nowrap">BANK ACCOUNT</th>
                            <th class="py-3 px-3.5 erp-table-header border-r border-slate-600 text-center whitespace-nowrap">MODE</th>
                            <th class="py-3 px-3.5 erp-table-header border-r border-slate-600 text-left whitespace-nowrap">REFERENCE NO.</th>
                            <th class="py-3 px-3.5 erp-table-header border-r border-slate-600 text-left whitespace-nowrap">REMARKS</th>
                            <th class="py-3 px-3.5 erp-table-header border-r border-slate-600 text-center whitespace-nowrap">STATUS</th>
                            <th class="py-3 px-3.5 erp-table-header text-center whitespace-nowrap">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="contributions-tbody" class="divide-y divide-slate-100 text-slate-700 font-medium">
                        <template x-for="item in paginatedContributions" :key="item.id">
                            <tr class="transition-colors border-b border-slate-200/60">
                                <td class="py-3 px-3 whitespace-nowrap font-bold text-slate-800 text-center" x-text="item.formatted_date"></td>
                                <td class="py-3 px-3 whitespace-nowrap font-bold text-slate-900" x-text="item.partner_name"></td>
                                <td class="py-3 px-3 whitespace-nowrap text-slate-700" x-text="item.project_name"></td>
                                <td class="py-3 px-3 whitespace-nowrap font-black text-slate-900 font-mono"><span class="inline-block cursor-help" :data-amt-words="Number(item.amount ?? String(item.formatted_amount || '0').replace(/,/g, ''))" x-text="'₹ ' + item.formatted_amount"></span></td>
                                <td class="py-3 px-3 whitespace-nowrap text-slate-600 font-medium" x-text="item.bank_name_formatted"></td>
                                <td class="py-3 px-3 whitespace-nowrap text-slate-600 font-semibold" x-text="item.payment_mode"></td>
                                <td class="py-3 px-3 whitespace-nowrap font-mono text-slate-500" x-text="item.reference_no"></td>
                                <td class="py-3 px-3 max-w-xs truncate text-slate-500" :title="item.remarks" x-text="item.remarks"></td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase tracking-wider" x-text="item.status"></span>
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button" 
                                            @click="selectedContribution = item; openViewModal = true;"
                                            class="p-1.5 text-slate-400 hover:text-[#a38c29] hover:bg-[#a38c29]/10 rounded-lg transition" title="View Details">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <template x-if="filteredContributions.length === 0">
                            <tr>
                                <td colspan="10" class="py-12 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <svg class="w-10 h-10 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 01-2-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <p class="font-bold text-slate-600 text-xs uppercase tracking-wider">No partner contributions match selected filters</p>
                                        <p class="text-xs text-slate-400">Try adjusting your filter selection or click Reset Filters.</p>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- ── Table Pagination (Polished ERP DataTable Bar) ── --}}
            <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl" x-show="filteredContributions.length > 0" style="display: none;">
                {{-- Left: Entries Info --}}
                <div class="flex flex-wrap items-center gap-3">
                    <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                        <span>
                            Showing
                            <span class="font-black text-slate-900 font-mono" x-text="filteredContributions.length > 0 ? ((currentPage - 1) * getEffectivePerPage() + 1) : 0"></span>
                            –
                            <span class="font-black text-slate-900 font-mono" x-text="Math.min(currentPage * getEffectivePerPage(), filteredContributions.length)"></span>
                            of
                            <span class="font-black text-[#8a7522] font-mono" x-text="filteredContributions.length"></span>
                            contributions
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
                        <button type="button" @click="prevPage()"
                                :disabled="currentPage <= 1"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                            <span>Prev</span>
                        </button>

                        <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                        <template x-for="(p, pIdx) in getPageNumbers()" :key="'pcpg-' + pIdx + '-' + p">
                            <span>
                                <span x-show="p === '...'" class="px-2 py-1 text-xs text-slate-400 font-bold select-none" x-text="p"></span>
                                <button type="button" x-show="p !== '...'"
                                        @click="goToPage(p)"
                                        x-text="p"
                                        class="min-w-[28px] h-7 px-2 rounded-lg text-xs font-mono transition cursor-pointer"
                                        :class="currentPage === p ? 'bg-gradient-to-r from-[#a38c29] to-[#8a7522] text-white font-black shadow-sm shadow-[#a38c29]/30' : 'text-slate-600 font-bold hover:bg-amber-50/80 hover:text-[#8a7522]'"></button>
                            </span>
                        </template>

                        <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                        <button type="button" @click="nextPage()"
                                :disabled="currentPage >= totalPages"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                            <span>Next</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── ADD PARTNER CONTRIBUTION MODAL ── --}}
        <div x-show="openAddModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.outside="openAddModal = false" class="bg-white rounded-3xl shadow-2xl border-0 w-full max-w-3xl overflow-hidden">
                
                {{-- Modal Header Bar (#232018 Dark Charcoal + Gold Badge Style) --}}
                <div class="bg-[#232018] px-6 py-5 border-0 flex items-center justify-between shrink-0">
                    <div>
                        <span class="text-[#a38c29] text-[10px] font-extrabold uppercase tracking-widest block mb-1">FINANCE & CAPITAL</span>
                        <h2 class="text-base sm:text-lg font-extrabold text-white leading-tight">Add Partner Contribution</h2>
                    </div>
                    <button type="button" @click="openAddModal = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0 text-sm cursor-pointer">✕</button>
                </div>

                {{-- Form Body --}}
                <form method="POST" action="{{ route('partner-contributions.store') }}" @submit="validateContributionForm($event)" class="p-5 space-y-4">
                    @csrf
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        
                        {{-- Left Column: Basic Details (4 Fields) --}}
                        <div class="space-y-3.5">
                            <h3 class="text-xs font-black text-[#a38c29] uppercase tracking-wider border-b border-slate-100 pb-1.5">Basic Details</h3>

                            <div class="relative" @click.outside="modalPartnerOpen = false">
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Partner <span class="text-rose-500">*</span></label>
                                <input type="hidden" name="partner_id" :value="modalForm.partner_id">
                                <button type="button"
                                        @click="modalProjectOpen = false; modalBankDropdownOpen = false; modalPaymentModeOpen = false; modalPartnerOpen = !modalPartnerOpen; if (modalPartnerOpen) { const trg = $el; $nextTick(() => { modalPartnerPopStyle = calcModalDropdownPos(trg, 220); }); }"
                                        class="erp-dropdown-trigger"
                                        :class="modalPartnerOpen ? 'active' : ''"
                                        style="height: auto; padding: 0.5rem 0.75rem; line-height: 1rem; font-size: 0.75rem; background-color: #f6f5f4;">
                                    <span class="truncate font-semibold"
                                          :class="modalForm.partner_id ? 'text-slate-800' : 'text-slate-400'"
                                          x-text="getModalPartnerLabel(modalForm.partner_id)">Select Partner</span>
                                    <svg class="w-4 h-4 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="modalPartnerOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div x-show="modalPartnerOpen" x-cloak :style="modalPartnerPopStyle" class="erp-dropdown-popover" style="display: none;">
                                    <div class="overflow-y-auto divide-y divide-slate-100">
                                        <template x-for="part in partnersList" :key="part.id">
                                            <div @click="modalForm.partner_id = String(part.id); modalPartnerOpen = false;"
                                                 class="erp-dropdown-option"
                                                 :class="String(modalForm.partner_id) === String(part.id) ? 'selected' : ''">
                                                <span class="truncate" x-text="part.name"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div class="relative" @click.outside="modalProjectOpen = false">
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Project <span class="text-rose-500">*</span></label>
                                <input type="hidden" name="project_id" :value="modalForm.project_id">
                                <button type="button"
                                        @click="modalPartnerOpen = false; modalBankDropdownOpen = false; modalPaymentModeOpen = false; modalProjectOpen = !modalProjectOpen; if (modalProjectOpen) { const trg = $el; $nextTick(() => { modalProjectPopStyle = calcModalDropdownPos(trg, 220); }); }"
                                        class="erp-dropdown-trigger"
                                        :class="modalProjectOpen ? 'active' : ''"
                                        style="height: auto; padding: 0.5rem 0.75rem; line-height: 1rem; font-size: 0.75rem; background-color: #f6f5f4;">
                                    <span class="truncate font-semibold"
                                          :class="modalForm.project_id ? 'text-slate-800' : 'text-slate-400'"
                                          x-text="getModalProjectLabel(modalForm.project_id)">Select Project</span>
                                    <svg class="w-4 h-4 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="modalProjectOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div x-show="modalProjectOpen" x-cloak :style="modalProjectPopStyle" class="erp-dropdown-popover" style="display: none;">
                                    <div class="overflow-y-auto divide-y divide-slate-100">
                                        <template x-for="proj in projectsList" :key="proj.id">
                                            <div @click="modalForm.project_id = String(proj.id); modalProjectOpen = false;"
                                                 class="erp-dropdown-option"
                                                 :class="String(modalForm.project_id) === String(proj.id) ? 'selected' : ''">
                                                <span class="truncate" x-text="proj.name"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Contribution Date <span class="text-rose-500">*</span></label>
                                <input type="date" name="contribution_date" x-model="modalForm.contribution_date" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 text-xs font-semibold rounded-xl px-3 py-2 focus:bg-white focus:ring-2 focus:ring-[#a38c29] focus:border-[#a38c29] transition">
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Amount <span class="text-rose-500">*</span></label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 font-black text-xs">₹</span>
                                    <input type="number" step="0.01" name="amount" x-model="modalForm.amount" placeholder="5,00,000" required class="w-full pl-7 bg-slate-50 border border-slate-200 text-slate-900 text-xs rounded-xl px-3 py-2 font-mono font-black focus:bg-white focus:ring-2 focus:ring-[#a38c29] focus:border-[#a38c29] transition">
                                </div>
                            </div>
                        </div>

                        {{-- Right Column: Payment Details (4 Fields) --}}
                        <div class="space-y-3.5">
                            <h3 class="text-xs font-black text-[#a38c29] uppercase tracking-wider border-b border-slate-100 pb-1.5">Payment Details</h3>

                            {{-- Company Bank Account (Searchable Select Box) --}}
                            <div class="relative" @click.outside="modalBankDropdownOpen = false">
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    Company Bank Account <span class="text-rose-500">*</span>
                                </label>
                                
                                {{-- Hidden Input for Form Submission --}}
                                <input type="hidden" name="company_bank_account_id" :value="modalForm.company_bank_account_id" required>

                                {{-- Dropdown Trigger Button --}}
                                <div @click="modalBankDropdownOpen = !modalBankDropdownOpen; if(modalBankDropdownOpen) { modalBankSearch = ''; $nextTick(() => $refs.modalBankSearchInput?.focus()); }"
                                     class="w-full h-9 px-3 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 hover:border-[#a38c29]/60 rounded-xl text-xs font-bold text-slate-800 cursor-pointer flex items-center justify-between transition shadow-2xs">
                                    <template x-if="selectedBankObj">
                                        <div class="flex items-center gap-2 truncate">
                                            <span class="px-2 py-0.5 bg-[#a38c29]/10 text-[#8a7522] rounded font-bold text-[10px]" x-text="selectedBankObj.bank_name"></span>
                                            <span class="font-bold text-slate-800 truncate" x-text="selectedBankObj.account_name || selectedBankObj.bank_name"></span>
                                            <span class="text-slate-500 text-[10px] font-mono shrink-0" x-text="'(A/C: ' + (selectedBankObj.account_number || '—') + ')'"></span>
                                        </div>
                                    </template>
                                    <template x-if="!selectedBankObj">
                                        <span class="text-slate-400 font-medium">Select Company Bank Account...</span>
                                    </template>
                                    <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200 shrink-0" :class="modalBankDropdownOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>

                                {{-- Dropdown Popover List --}}
                                <div x-show="modalBankDropdownOpen" 
                                     x-transition
                                     class="absolute left-0 right-0 z-50 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl overflow-hidden max-h-56 flex flex-col"
                                     style="display: none;">
                                    
                                    {{-- Search Input inside Popover --}}
                                    <div class="p-2 border-b border-slate-100 bg-slate-50 sticky top-0 z-10">
                                        <div class="relative">
                                            <input type="text" 
                                                   x-model="modalBankSearch" 
                                                   x-ref="modalBankSearchInput"
                                                   placeholder="Search bank name, account no, branch..." 
                                                   class="w-full pl-7 pr-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-medium focus:outline-none focus:border-[#a38c29] focus:ring-1 focus:ring-[#a38c29]">
                                            <svg class="w-3 h-3 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        </div>
                                    </div>

                                    {{-- Results List --}}
                                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                        <template x-for="acc in filteredModalBankAccounts" :key="acc.id">
                                            <div @click="selectModalBank(acc.id)"
                                                 class="px-3 py-2 hover:bg-[#a38c29]/5 cursor-pointer flex items-center justify-between text-xs transition-colors"
                                                 :class="modalForm.company_bank_account_id == acc.id ? 'bg-[#a38c29]/10 font-bold' : ''">
                                                <div class="flex flex-col min-w-0 pr-2">
                                                    <div class="flex items-center gap-1.5 truncate">
                                                        <span class="font-bold text-slate-900" x-text="acc.bank_name"></span>
                                                        <span class="text-slate-500 font-medium truncate" x-text="'— ' + (acc.account_name || 'Account')"></span>
                                                    </div>
                                                    <div class="text-[9px] text-slate-400 font-mono mt-0.5 truncate" x-text="'A/C: ' + (acc.account_number || '—') + (acc.branch_name ? ' • ' + acc.branch_name : '')"></div>
                                                </div>
                                                <div class="text-right font-mono shrink-0">
                                                    <div class="text-[8px] text-slate-400 uppercase font-sans font-bold tracking-wider">Current Balance</div>
                                                    <div class="font-bold text-slate-800 text-[11px] inline-block cursor-help" :data-amt-words="Number(acc.balance || 0)" x-text="formatCurrency(acc.balance)"></div>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="filteredModalBankAccounts.length === 0">
                                            <div class="p-3 text-center text-xs text-slate-400 italic">No matching company bank accounts found.</div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div class="relative" @click.outside="modalPaymentModeOpen = false">
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Payment Mode <span class="text-rose-500">*</span></label>
                                <input type="hidden" name="payment_mode_id" :value="modalForm.payment_mode_id">
                                <button type="button"
                                        @click="modalPartnerOpen = false; modalProjectOpen = false; modalBankDropdownOpen = false; modalPaymentModeOpen = !modalPaymentModeOpen; if (modalPaymentModeOpen) { const trg = $el; $nextTick(() => { modalPaymentModePopStyle = calcModalDropdownPos(trg, 210); }); }"
                                        class="erp-dropdown-trigger"
                                        :class="modalPaymentModeOpen ? 'active' : ''"
                                        style="height: auto; padding: 0.5rem 0.75rem; line-height: 1rem; font-size: 0.75rem; background-color: #f6f5f4;">
                                    <span class="truncate font-semibold"
                                          :class="modalForm.payment_mode_id ? 'text-slate-800' : 'text-slate-400'"
                                          x-text="getModalPaymentModeLabel(modalForm.payment_mode_id)">Select Payment Mode</span>
                                    <svg class="w-4 h-4 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="modalPaymentModeOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div x-show="modalPaymentModeOpen" x-cloak :style="modalPaymentModePopStyle" class="erp-dropdown-popover" style="display: none;">
                                    <div class="overflow-y-auto divide-y divide-slate-100">
                                        <template x-for="pm in paymentModesList" :key="pm.id">
                                            <div @click="modalForm.payment_mode_id = String(pm.id); modalPaymentModeOpen = false;"
                                                 class="erp-dropdown-option"
                                                 :class="String(modalForm.payment_mode_id) === String(pm.id) ? 'selected' : ''">
                                                <span class="truncate" x-text="pm.name"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Reference No.</label>
                                <input type="text" name="reference_no" x-model="modalForm.reference_no" @input="validateContributionReference()" @blur="validateContributionReference()" placeholder="e.g. TRX-001256 or CHQ-000789"
                                       :class="refDuplicateError ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20 focus:border-rose-500' : 'border-slate-200 focus:bg-white focus:ring-2 focus:ring-[#a38c29] focus:border-[#a38c29]'"
                                       class="w-full bg-slate-50 border text-slate-800 text-xs font-semibold rounded-xl px-3 py-2 font-mono transition">
                                <p x-show="refDuplicateError" x-text="refDuplicateError" class="text-[11px] font-bold text-rose-600 mt-1" style="display: none;"></p>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Remarks</label>
                                <textarea name="remarks" x-model="modalForm.remarks" rows="1" placeholder="Partner contribution towards project development" class="w-full bg-slate-50 border border-slate-200 text-slate-800 text-xs font-semibold rounded-xl px-3 py-1.5 focus:bg-white focus:ring-2 focus:ring-[#a38c29] focus:border-[#a38c29] transition resize-none"></textarea>
                            </div>

                            <div class="col-span-1 md:col-span-2 mt-1">
                                <label class="flex items-start gap-2 cursor-pointer p-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100/50 transition">
                                    <div class="pt-0.5">
                                        <input type="checkbox" name="is_historical" x-model="modalForm.is_historical" value="1" class="w-4 h-4 text-[#a38c29] bg-white border-slate-300 rounded focus:ring-[#a38c29] focus:ring-2 cursor-pointer">
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">Is Historical <span class="text-slate-400 normal-case font-medium tracking-normal ml-1">(Bypass Bank Balance)</span></span>
                                        <span class="text-[10px] text-slate-500 font-medium">Check this if recording a past transaction. The amount will not be added to the live company bank account balance.</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                    </div>

                    {{-- Live Bank Balance Summary Card (Matching Cheque Realization & Process Clearance UI) --}}
                    <div class="p-3.5 bg-slate-50/90 rounded-2xl border border-slate-200/90 space-y-2 text-xs font-semibold shadow-2xs" x-show="selectedBankObj">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-600 font-bold">Bank Account Balance (<span x-text="selectedBankObj ? (selectedBankObj.bank_name + (selectedBankObj.account_number ? ' ' + selectedBankObj.account_number : '')) : '—'"></span>)</span>
                            <span class="font-mono font-bold text-indigo-600 inline-block cursor-help" :data-amt-words="Number(selectedBankBalance || 0)" x-text="formatCurrency(selectedBankBalance)">₹ 0.00</span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-slate-600 font-bold">Contribution Amount</span>
                            <span class="font-mono font-bold text-emerald-600 inline-block cursor-help" 
                                  :class="modalForm.is_historical ? 'line-through opacity-60 text-slate-400' : ''" 
                                  :data-amt-words="Number(parsedModalAmount || 0)"
                                  x-text="'+ ' + formatCurrency(parsedModalAmount)">+ ₹ 0.00</span>
                        </div>

                        <div class="pt-2 border-t border-slate-200/90 flex items-center justify-between text-xs font-black">
                            <span class="uppercase tracking-wider text-slate-900">BANK BALANCE AFTER CONTRIBUTION</span>
                            <span class="font-mono text-slate-950 text-sm font-black inline-block cursor-help" :data-amt-words="Number(bankBalanceAfterContribution || 0)" x-text="formatCurrency(bankBalanceAfterContribution)">₹ 0.00</span>
                        </div>
                    </div>

                    {{-- Accounting Banner Note --}}
                    <div class="p-3 rounded-xl bg-[#FAF0D7]/60 border border-[#a38c29]/30 flex items-start gap-2.5">
                        <div class="w-5 h-5 rounded-full bg-[#a38c29] text-white flex items-center justify-center shrink-0 text-[11px] font-bold mt-0.5">ℹ</div>
                        <p class="text-[11.5px] text-[#8a7522] leading-relaxed font-semibold">
                            This contribution will be recorded as a debit to the selected company bank account and a credit to the partner's capital / contribution account.
                        </p>
                    </div>

                    {{-- Modal Actions --}}
                    <div class="flex items-center justify-end gap-3 pt-2.5 border-t border-slate-100">
                        <button type="button" @click="openAddModal = false" class="px-5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold uppercase tracking-wider transition cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="px-6 py-2 bg-gradient-to-r from-[#a38c29] to-[#8a7522] hover:from-[#8a7522] hover:to-[#73611c] text-white rounded-xl text-xs font-extrabold uppercase tracking-wider shadow-md transition cursor-pointer">
                            Save
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── VIEW DETAIL MODAL ── --}}
        <div x-show="openViewModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.outside="openViewModal = false" class="bg-white rounded-3xl shadow-2xl border-0 w-full max-w-lg overflow-hidden transform transition-all">
                {{-- Modal Header Bar (#232018 Dark Charcoal + Gold Badge Style) --}}
                <div class="bg-[#232018] px-6 py-5 border-0 flex items-center justify-between shrink-0">
                    <div>
                        <span class="text-[#a38c29] text-[10px] font-extrabold uppercase tracking-widest block mb-1">PARTNER CONTRIBUTION STATEMENT</span>
                        <h2 class="text-base sm:text-lg font-extrabold text-white leading-tight">Contribution Details</h2>
                    </div>
                    <button type="button" @click="openViewModal = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0 text-sm cursor-pointer">✕</button>
                </div>

                <div class="p-6 space-y-4 text-xs" x-show="selectedContribution">
                    <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div>
                            <span class="text-slate-400 font-semibold block uppercase text-[10px]">Date</span>
                            <span class="font-bold text-slate-800 text-sm" x-text="selectedContribution?.formatted_date"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 font-semibold block uppercase text-[10px]">Amount</span>
                            <span class="font-mono font-black text-[#a38c29] text-base inline-block cursor-help" :data-amt-words="Number(selectedContribution?.amount ?? String(selectedContribution?.formatted_amount || '0').replace(/,/g, ''))" x-text="'₹ ' + selectedContribution?.formatted_amount"></span>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500 font-semibold">Partner</span>
                            <span class="font-bold text-slate-800" x-text="selectedContribution?.partner_name"></span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500 font-semibold">Project</span>
                            <span class="font-semibold text-slate-800" x-text="selectedContribution?.project_name"></span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500 font-semibold">Bank Account</span>
                            <span class="font-semibold text-slate-800" x-text="selectedContribution?.bank_name_formatted"></span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500 font-semibold">Payment Mode</span>
                            <span class="font-semibold text-slate-800" x-text="selectedContribution?.payment_mode"></span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500 font-semibold">Reference No.</span>
                            <span class="font-mono font-bold text-slate-800" x-text="selectedContribution?.reference_no"></span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500 font-semibold">Status</span>
                            <span class="inline-flex px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold uppercase text-[10px]" x-text="selectedContribution?.status"></span>
                        </div>
                        <div class="py-1">
                            <span class="text-slate-500 font-semibold block mb-1">Remarks</span>
                            <p class="text-slate-700 italic bg-slate-50 p-2.5 rounded-xl border border-slate-100 font-medium" x-text="selectedContribution?.remarks"></p>
                        </div>
                    </div>
                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end">
                    <button type="button" @click="openViewModal = false" class="px-5 py-2 bg-slate-200 hover:bg-slate-300 text-slate-800 rounded-xl text-xs font-bold uppercase tracking-wider transition">
                        Close
                    </button>
                </div>
        </div>
    </div>

    <script>
        function partnerContributionsApp() {
            const firstProjId = @js(($projects->firstWhere('is_active', true) ?? $projects->first())?->id ?? '');

            return {
                openAddModal: @json($errors->has('reference_no')),
                openViewModal: false,
                selectedContribution: null,
                refDuplicateError: @json($errors->first('reference_no') ?? ''),
                existingReferenceNos: @js($existingReferenceNos ?? []),
                projectsList: @js($projects),
                partnersList: @js($partners),
                paymentModesList: @js($paymentModes),
                modalPartnerOpen: false,
                modalPartnerPopStyle: '',
                modalProjectOpen: false,
                modalProjectPopStyle: '',
                modalPaymentModeOpen: false,
                modalPaymentModePopStyle: '',
                calcModalDropdownPos(el, maxH = 220) {
                    if (!el) return '';
                    const rect = el.getBoundingClientRect();
                    const spaceBelow = Math.max(100, window.innerHeight - rect.bottom - 12);
                    const height = Math.min(maxH, spaceBelow);
                    return `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; right: auto; width: ${rect.width}px; max-height: ${height}px; margin-top: 0; z-index: 100005;`;
                },
                getModalPartnerLabel(id) {
                    if (!id) return 'Select Partner';
                    const found = this.partnersList.find(p => String(p.id) === String(id));
                    return found ? found.name : 'Select Partner';
                },
                getModalProjectLabel(id) {
                    if (!id) return 'Select Project';
                    const found = this.projectsList.find(p => String(p.id) === String(id));
                    return found ? found.name : 'Select Project';
                },
                getModalPaymentModeLabel(id) {
                    if (!id) return 'Select Payment Mode';
                    const found = this.paymentModesList.find(m => String(m.id) === String(id));
                    return found ? found.name : 'Select Payment Mode';
                },
                bankAccountsList: [
                    @foreach($companyBankAccounts as $bank)
                    {
                        id: '{{ $bank->id }}',
                        bank_name: @json($bank->bank_name),
                        account_name: @json($bank->account_name ?? $bank->bank_name),
                        account_number: @json($bank->account_number ?? ''),
                        branch_name: @json($bank->branch_name ?? ''),
                        account_type: @json($bank->account_type ?? 'Current Account'),
                        balance: {{ (float)($bank->current_balance ?? $bank->opening_balance ?? 0) }}
                    },
                    @endforeach
                ],
                modalBankDropdownOpen: false,
                modalBankSearch: '',
                filters: {
                    project_id: firstProjId ? String(firstProjId) : '',
                    partner_id: '',
                    financial_year: 'All',
                    from_date: '',
                    to_date: '',
                    search: ''
                },
                isLoading: false,
                _loadingTimer: null,
                dateToast: { open: false, message: '', timer: null },
                showDateToast(msg) {
                    this.dateToast.message = msg;
                    this.dateToast.open = true;
                    if (this.dateToast.timer) clearTimeout(this.dateToast.timer);
                    this.dateToast.timer = setTimeout(() => { this.dateToast.open = false; }, 3500);
                },
                financialYearsList: (() => {
                    const list = [];
                    for (let y = 2026; y >= 2014; y--) {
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
                getSelectedFyLabel() {
                    if (!this.filters.financial_year || this.filters.financial_year === 'All') return '— All FY —';
                    if (this.filters.financial_year === 'Custom') return 'Custom Date';
                    const found = this.financialYearsList.find(f => f.value === this.filters.financial_year);
                    return found ? found.label : this.filters.financial_year;
                },
                selectFinancialYear(val) {
                    this.filters.financial_year = val || 'All';
                    if (!val || val === 'All') {
                        this.filters.from_date = '';
                        this.filters.to_date = '';
                    } else {
                        const found = this.financialYearsList.find(f => f.value === val);
                        if (found) {
                            this.filters.from_date = found.from;
                            this.filters.to_date = found.to;
                        }
                    }
                    this.currentPage = 1;
                    this.triggerLoadingEffect();
                },
                onManualDateChange(changedField = null) {
                    if (this.filters.from_date && this.filters.to_date && this.filters.to_date < this.filters.from_date) {
                        this.filters.to_date = this.filters.from_date;
                        this.showDateToast('To Date cannot be earlier than From Date. Adjusted to ' + this.filters.to_date + '.');
                    }
                    const matched = this.financialYearsList.find(f => f.from === this.filters.from_date && f.to === this.filters.to_date);
                    if (matched) {
                        this.filters.financial_year = matched.value;
                    } else if (!this.filters.from_date && !this.filters.to_date) {
                        this.filters.financial_year = 'All';
                    } else {
                        this.filters.financial_year = 'Custom';
                    }
                    this.currentPage = 1;
                    this.triggerLoadingEffect();
                },
                modalForm: {
                    partner_id: '',
                    project_id: firstProjId,
                    contribution_date: '{{ date('Y-m-d') }}',
                    amount: '',
                    company_bank_account_id: '',
                    payment_mode_id: @js($paymentModes->firstWhere('code', 'BANK_TRANSFER')?->id ?? $paymentModes->first(fn($m) => str_contains(strtolower($m->name), 'bank transfer'))?->id ?? $paymentModes->first()?->id ?? ''),
                    reference_no: @json(old('reference_no', '')),
                    remarks: @json(old('remarks', ''))
                },
                validateContributionReference() {
                    const raw = String(this.modalForm.reference_no || '').trim();
                    if (!raw) {
                        this.refDuplicateError = '';
                        return true;
                    }
                    const norm = raw.toLowerCase();
                    if (Array.isArray(this.existingReferenceNos) && this.existingReferenceNos.some(r => String(r).toLowerCase() === norm)) {
                        this.refDuplicateError = 'This reference number already exists.';
                        return false;
                    }
                    this.refDuplicateError = '';
                    return true;
                },
                validateContributionForm(event) {
                    if (!this.validateContributionReference()) {
                        event.preventDefault();
                        return false;
                    }
                    return true;
                },
                allContributions: @js($allContributions),
                currentPage: 1,
                perPage: 10,
                perPageDropdownOpen: false,

                getEffectivePerPage() {
                    if (this.perPage === 'all') {
                        return Math.max(this.filteredContributions.length, 1);
                    }
                    const n = parseInt(this.perPage, 10);
                    return (!isNaN(n) && n > 0) ? n : 10;
                },

                get totalPages() {
                    return Math.max(1, Math.ceil(this.filteredContributions.length / this.getEffectivePerPage()));
                },

                get paginatedContributions() {
                    const safePage = Math.min(Math.max(1, this.currentPage), this.totalPages);
                    const size = this.getEffectivePerPage();
                    const start = (safePage - 1) * size;
                    return this.filteredContributions.slice(start, start + size);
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

                nextPage() {
                    if (this.currentPage < this.totalPages) {
                        this.currentPage++;
                    }
                },

                prevPage() {
                    if (this.currentPage > 1) {
                        this.currentPage--;
                    }
                },

                goToPage(p) {
                    if (p >= 1 && p <= this.totalPages) {
                        this.currentPage = p;
                    }
                },

                get filteredModalBankAccounts() {
                    if (!this.modalBankSearch || !this.modalBankSearch.trim()) {
                        return this.bankAccountsList;
                    }
                    const q = this.modalBankSearch.toLowerCase().trim();
                    return this.bankAccountsList.filter(b => 
                        (b.bank_name && b.bank_name.toLowerCase().includes(q)) ||
                        (b.account_name && b.account_name.toLowerCase().includes(q)) ||
                        (b.account_number && String(b.account_number).toLowerCase().includes(q)) ||
                        (b.branch_name && b.branch_name.toLowerCase().includes(q)) ||
                        (b.account_type && b.account_type.toLowerCase().includes(q))
                    );
                },

                get selectedBankObj() {
                    return this.bankAccountsList.find(b => String(b.id) === String(this.modalForm.company_bank_account_id)) || null;
                },

                get selectedBankBalance() {
                    return this.selectedBankObj ? (parseFloat(this.selectedBankObj.balance) || 0) : 0;
                },

                get parsedModalAmount() {
                    return parseFloat(this.modalForm.amount) || 0;
                },

                get bankBalanceAfterContribution() {
                    if (this.modalForm.is_historical) {
                        return this.selectedBankBalance;
                    }
                    return this.selectedBankBalance + this.parsedModalAmount;
                },

                selectModalBank(bankId) {
                    this.modalForm.company_bank_account_id = bankId;
                    this.modalBankDropdownOpen = false;
                    this.modalBankSearch = '';
                },

                formatCurrency(value) {
                    return '₹ ' + new Intl.NumberFormat('en-IN', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }).format(value || 0);
                },

                openAddContributionModal() {
                    const defaultProj = this.filters.project_id || (this.projectsList.length > 0 ? this.projectsList[0].id : '');
                    const defaultPart = this.filters.partner_id || (this.partnersList.length > 0 ? this.partnersList[0].id : '');
                    const defaultBank = this.bankAccountsList.length > 0 ? this.bankAccountsList[0].id : '';
                    
                    const bankTransferMode = this.paymentModesList.find(m => 
                        (m.code && m.code === 'BANK_TRANSFER') || 
                        (m.name && m.name.toLowerCase().includes('bank transfer'))
                    );
                    const defaultModeId = bankTransferMode ? bankTransferMode.id : (this.paymentModesList.length > 0 ? this.paymentModesList[0].id : '');

                    this.modalForm = {
                        partner_id: defaultPart,
                        project_id: defaultProj,
                        contribution_date: new Date().toISOString().split('T')[0],
                        amount: '',
                        company_bank_account_id: defaultBank,
                        payment_mode_id: defaultModeId,
                        reference_no: '',
                        remarks: '',
                        is_historical: false
                    };
                    this.modalBankDropdownOpen = false;
                    this.modalBankSearch = '';
                    this.modalPartnerOpen = false;
                    this.modalProjectOpen = false;
                    this.modalPaymentModeOpen = false;

                    this.refDuplicateError = '';
                    this.openAddModal = true;
                },

                get filteredContributions() {
                    return this.allContributions.filter(item => {
                        if (this.filters.project_id && String(item.project_id) !== String(this.filters.project_id)) {
                            return false;
                        }
                        if (this.filters.partner_id && String(item.partner_id) !== String(this.filters.partner_id)) {
                            return false;
                        }
                        if (this.filters.from_date && item.contribution_date < this.filters.from_date) {
                            return false;
                        }
                        if (this.filters.to_date && item.contribution_date > this.filters.to_date) {
                            return false;
                        }
                        if (this.filters.search) {
                            const q = this.filters.search.toLowerCase();
                            const ref = (item.reference_no || '').toLowerCase();
                            const rem = (item.remarks || '').toLowerCase();
                            const part = (item.partner_name || '').toLowerCase();
                            const proj = (item.project_name || '').toLowerCase();
                            const mode = (item.payment_mode || '').toLowerCase();
                            if (!ref.includes(q) && !rem.includes(q) && !part.includes(q) && !proj.includes(q) && !mode.includes(q)) {
                                return false;
                            }
                        }
                        return true;
                    });
                },

                resetFilters() {
                    this.currentPage = 1;
                    this.filters.project_id = firstProjId ? String(firstProjId) : '';
                    this.filters.partner_id = '';
                    this.filters.financial_year = 'All';
                    this.filters.from_date = '';
                    this.filters.to_date = '';
                    this.filters.search = '';
                    this.triggerLoadingEffect();
                },

                getActiveProjectLabel() {
                    if (!this.filters.project_id) return 'All Projects';
                    const p = this.projectsList.find(x => String(x.id) === String(this.filters.project_id));
                    return p ? p.name : 'All Projects';
                },

                getActivePartnerLabel() {
                    if (!this.filters.partner_id) return 'All Partners';
                    const part = this.partnersList.find(x => String(x.id) === String(this.filters.partner_id));
                    return part ? part.name : 'All Partners';
                },

                getActivePeriodLabel() {
                    if (this.filters.from_date && this.filters.to_date) return `${this.filters.from_date} to ${this.filters.to_date}`;
                    if (this.filters.from_date) return `From ${this.filters.from_date}`;
                    if (this.filters.to_date) return `Up to ${this.filters.to_date}`;
                    return 'All Dates';
                },

                exportPdf() {
                    const rows = this.filteredContributions || [];
                    const payload = {
                        filters: { ...this.filters },
                        projectLabel: this.getActiveProjectLabel(),
                        partnerLabel: this.getActivePartnerLabel(),
                        fyLabel: (!this.filters.financial_year || this.filters.financial_year === 'All') ? 'All Financial Years' : this.getSelectedFyLabel(),
                        periodLabel: this.getActivePeriodLabel(),
                        contributions: rows.map(item => ({
                            formatted_date: item.formatted_date || '—',
                            partner_name: item.partner_name || '—',
                            project_name: item.project_name || '—',
                            amount: Number(item.amount || 0),
                            bank_name_formatted: item.bank_name_formatted || '—',
                            payment_mode: item.payment_mode || '—',
                            reference_no: item.reference_no || '—',
                            remarks: item.remarks || '—',
                            status: item.status || 'Posted',
                        })),
                    };

                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '{{ route('partner-contributions.export-pdf') }}';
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

                async exportToExcel() {
                    if (typeof ExcelJS === 'undefined') {
                        alert('ExcelJS is loading. Please try again.');
                        return;
                    }

                    const rows = this.filteredContributions || [];
                    const projLabel = this.getActiveProjectLabel();
                    const partLabel = this.getActivePartnerLabel();
                    const fyLabel = (!this.filters.financial_year || this.filters.financial_year === 'All') ? 'All Financial Years' : this.getSelectedFyLabel();
                    const periodLabel = this.getActivePeriodLabel();
                    const titlePrefix = projLabel && projLabel !== 'All Projects' ? `${projLabel.toUpperCase()} — ` : '';

                    const workbook = new ExcelJS.Workbook();
                    workbook.creator = 'Tabasco ERP';
                    workbook.created = new Date();

                    const sheet = workbook.addWorksheet('Partner Contributions', {
                        views: [{ state: 'frozen', ySplit: 6, showGridLines: true }]
                    });

                    const slateBorder = {
                        top: { style: 'thin', color: { argb: 'FF475569' } },
                        bottom: { style: 'thin', color: { argb: 'FF475569' } },
                        left: { style: 'thin', color: { argb: 'FF475569' } },
                        right: { style: 'thin', color: { argb: 'FF475569' } }
                    };
                    const dataBorder = {
                        top: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                        bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                        left: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                        right: { style: 'thin', color: { argb: 'FFCBD5E1' } }
                    };
                    const totalBorder = {
                        top: { style: 'medium', color: { argb: 'FF1E293B' } },
                        bottom: { style: 'medium', color: { argb: 'FF1E293B' } },
                        left: { style: 'thin', color: { argb: 'FF475569' } },
                        right: { style: 'thin', color: { argb: 'FF475569' } }
                    };

                    const headers = ['#', 'DATE', 'PARTNER', 'PROJECT', 'AMOUNT (₹)', 'BANK ACCOUNT', 'MODE', 'REFERENCE NO.', 'REMARKS', 'STATUS'];
                    const baseWidths = [8, 16, 22, 24, 22, 36, 36, 22, 28, 14];
                    const maxLens = headers.map((h, idx) => Math.max(baseWidths[idx], String(h).length + 5));
                    rows.forEach((item, i) => {
                        const vals = [
                            String(i + 1),
                            String(item.formatted_date || '—'),
                            String(item.partner_name || '—'),
                            String(item.project_name || '—'),
                            new Intl.NumberFormat('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(item.amount || 0)),
                            String(item.bank_name_formatted || '—'),
                            String(item.payment_mode || '—'),
                            String(item.reference_no || '—'),
                            String(item.remarks || '—'),
                            String((item.status || 'Posted').toUpperCase()),
                        ];
                        vals.forEach((v, idx) => {
                            if (v.length + 7 > maxLens[idx]) {
                                maxLens[idx] = Math.min(65, v.length + 7);
                            }
                        });
                    });

                    sheet.columns = [
                        { key: 'idx', width: maxLens[0] },
                        { key: 'date', width: maxLens[1] },
                        { key: 'partner', width: maxLens[2] },
                        { key: 'project', width: maxLens[3] },
                        { key: 'amount', width: maxLens[4] },
                        { key: 'bank', width: maxLens[5] },
                        { key: 'mode', width: maxLens[6] },
                        { key: 'ref', width: maxLens[7] },
                        { key: 'remarks', width: maxLens[8] },
                        { key: 'status', width: maxLens[9] },
                    ];

                    sheet.mergeCells('A1:J1');
                    sheet.getCell('A1').value = '';
                    sheet.getCell('A1').fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFFFFFF' } };
                    sheet.getRow(1).height = 18;

                    sheet.mergeCells('A2:J2');
                    const titleCell = sheet.getCell('A2');
                    titleCell.value = `${titlePrefix}PARTNER CONTRIBUTIONS REGISTER`;
                    titleCell.font = { name: 'Calibri', size: 15, bold: true, color: { argb: 'FFFFFFFF' } };
                    titleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                    titleCell.alignment = { horizontal: 'center', vertical: 'middle' };
                    sheet.getRow(2).height = 32;
                    sheet.getRow(2).eachCell({ includeEmpty: true }, c => c.border = slateBorder);

                    sheet.mergeCells('A3:J3');
                    const subCell = sheet.getCell('A3');
                    subCell.value = `Project: ${projLabel}   |   Partner: ${partLabel}   |   FY: ${fyLabel}   |   Period: ${periodLabel}   |   Entries: ${rows.length}`;
                    subCell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                    subCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF007398' } };
                    subCell.alignment = { horizontal: 'center', vertical: 'middle' };
                    sheet.getRow(3).height = 24;
                    sheet.getRow(3).eachCell({ includeEmpty: true }, c => c.border = slateBorder);

                    sheet.mergeCells('A4:J4');
                    const secCell = sheet.getCell('A4');
                    secCell.value = 'PARTNER CAPITAL CONTRIBUTION LEDGER DETAILS';
                    secCell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                    secCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF006039' } };
                    secCell.alignment = { horizontal: 'center', vertical: 'middle' };
                    sheet.getRow(4).height = 24;
                    sheet.getRow(4).eachCell({ includeEmpty: true }, c => c.border = slateBorder);

                    sheet.mergeCells('A5:J5');
                    sheet.getCell('A5').value = '';
                    sheet.getCell('A5').fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFFFFFF' } };
                    sheet.getRow(5).height = 14;

                    const hRow = sheet.getRow(6);
                    hRow.values = headers;
                    hRow.height = 32;
                    hRow.eachCell({ includeEmpty: true }, (c) => {
                        c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF34495E' } };
                        c.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                        c.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
                        c.border = slateBorder;
                    });

                    let rIdx = 7;
                    let totalAmt = 0;
                    rows.forEach((item, i) => {
                        const amt = Number(item.amount || 0);
                        totalAmt += amt;
                        const row = sheet.getRow(rIdx);
                        row.values = [
                            i + 1,
                            item.formatted_date || '—',
                            item.partner_name || '—',
                            item.project_name || '—',
                            amt,
                            item.bank_name_formatted || '—',
                            item.payment_mode || '—',
                            item.reference_no || '—',
                            item.remarks || '—',
                            (item.status || 'Posted').toUpperCase(),
                        ];
                        row.height = 25;
                        const rowBg = (i % 2 === 0) ? 'FFF0F8FF' : 'FFFFFFFF';
                        row.eachCell({ includeEmpty: true }, (c, col) => {
                            c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: rowBg } };
                            c.border = dataBorder;
                            c.alignment = { vertical: 'middle', horizontal: 'center', wrapText: col === 9 };
                            c.font = {
                                name: 'Calibri',
                                size: 11,
                                bold: (col === 3 || col === 5),
                                color: { argb: (col === 5 ? 'FF008000' : 'FF1E293B') }
                            };
                            if (col === 5) {
                                c.numFmt = '#,##0.00';
                            }
                        });
                        rIdx++;
                    });

                    const totRow = sheet.getRow(rIdx);
                    totRow.height = 36;
                    sheet.getCell(`A${rIdx}`).value = `TOTAL PARTNER CONTRIBUTIONS (${rows.length} ENTRIES)`;
                    sheet.getCell(`E${rIdx}`).value = totalAmt;
                    sheet.mergeCells(`A${rIdx}:D${rIdx}`);
                    sheet.mergeCells(`F${rIdx}:J${rIdx}`);
                    for (let c = 1; c <= 10; c++) {
                        const cell = totRow.getCell(c);
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                        cell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
                        cell.alignment = { vertical: 'middle', horizontal: 'center' };
                        cell.border = totalBorder;
                        if (c === 5) {
                            cell.numFmt = '#,##0.00';
                        }
                    }

                    const buffer = await workbook.xlsx.writeBuffer();
                    const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'Partner_Contributions_Report.xlsx';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                }
            };
        }
    </script>
    @include('partials.amount-words-tooltip')
</x-erp-layout>
