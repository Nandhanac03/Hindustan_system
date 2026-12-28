<x-erp-layout title="Rate Revision Logs" headerTitle="Rate Revision Engine">

{{-- ExcelJS CDN Library for High-Fidelity Client-Side Excel Export --}}
<script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>

<script>
window.rateRevisionInitialData = {
    projectId: '{{ $projectId ?? '' }}',
    unitTypeId: '{{ request('unit_type_id') }}',
    floorId: '{{ request('floor_id') }}',
    projects: @json($projects->map(fn($p) => ['id' => (string)$p->id, 'name' => $p->name])),
    unitTypes: @json($unitTypes->map(fn($t) => ['id' => (string)$t->id, 'name' => $t->name])),
    floors: @json($floors->map(fn($f) => ['id' => (string)$f->id, 'name' => $f->name])),
    logs: @json($mappedLogs),
    pagination: {
        current_page: {{ $logs->currentPage() }},
        last_page: {{ $logs->lastPage() }},
        total: {{ $logs->total() }},
        first_item: {{ $logs->firstItem() ?? 0 }},
        last_item: {{ $logs->lastItem() ?? 0 }},
        per_page: '{{ $perPageKey ?? 10 }}'
    },
    grandTotals: {
        previousRate: {{ (float) ($totalPreviousRate ?? 0) }},
        newRate: {{ (float) ($totalNewRate ?? 0) }},
        rateChange: {{ (float) ($totalRateChange ?? 0) }}
    },
    kpis: {
        totalRevisions: {{ $totalRevisions }},
        activeUnits: {{ $activeUnits }},
        lastRevisionDate: '{{ $lastRevisionDate ? \Carbon\Carbon::parse($lastRevisionDate)->format('d M Y') : 'Never' }}'
    }
};
</script>

<div class="max-w-[1800px] mx-auto space-y-6" x-data="rateRevisionApp(window.rateRevisionInitialData)">
    
    {{-- Breadcrumb and Title Row --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-slate-400 uppercase tracking-wider">
            </div>
            <h1 class="text-xl font-black text-slate-900 tracking-tight uppercase mt-1">Rate Revision Logs</h1>
            <p class="text-xs text-slate-500 mt-0.5">Track, audit, and manage all rate and price changes applied to units.</p>
        </div>
    </div>

    {{-- Alert Toast Notification --}}
    <div x-show="toast.open" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 transform translate-y-2"
         x-transition:enter-end="opacity-100 transform translate-y-0"
         x-transition:leave="transition ease-in duration-250"
         x-transition:leave-start="opacity-100 transform translate-y-0"
         x-transition:leave-end="opacity-0 transform translate-y-2"
         class="fixed bottom-5 right-5 z-[200] p-4 rounded-xl shadow-xl border text-xs font-bold uppercase tracking-wide flex items-center gap-2"
         :class="toast.type === 'success' ? 'bg-emerald-50 border-emerald-250 text-emerald-800' : 'bg-rose-50 border-rose-250 text-rose-800'"
         style="display: none;">
        <span x-text="toast.message"></span>
        <button @click="toast.open = false" class="ml-2 hover:opacity-75">✕</button>
    </div>

    {{-- KPI Cards Grid with Animated Hover Effects --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        
        <!-- Card 1: Total Rate Revisions -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#a38c29]/50 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(163,140,41,0.15)] cursor-pointer">
            <div class="flex flex-wrap xl:flex-nowrap items-start xl:items-center justify-between gap-2 mb-4 relative z-10">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] border border-[#a38c29]/20 transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Total Revisions</span>
                </div>
                <span class="text-[9px] text-slate-600 font-bold bg-slate-50 px-2 py-0.5 rounded-md border border-slate-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-[#a38c29]/50 group-hover:text-[#a38c29] group-hover:bg-[#a38c29]/5">
                    Audit Logs
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-slate-900 font-mono tracking-tight block group-hover:text-[#a38c29] transition-colors duration-300">
                    <span x-text="kpis.totalRevisions"></span> <span class="text-base font-sans font-bold text-slate-500">Logs</span>
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Total historical price adjustments tracked</p>
            </div>
        </div>

        <!-- Card 2: Active Revised Units -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-emerald-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(16,185,129,0.15)] cursor-pointer">
            <div class="flex flex-wrap xl:flex-nowrap items-start xl:items-center justify-between gap-2 mb-4 relative z-10">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100/60 transition-all duration-300 group-hover:bg-emerald-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Revised Units</span>
                </div>
                <span class="text-[9px] text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-emerald-300 group-hover:bg-emerald-100/60">
                    Active Units
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-emerald-600 font-mono tracking-tight block group-hover:text-emerald-700 transition-colors duration-300">
                    <span x-text="kpis.activeUnits"></span> <span class="text-base font-sans font-bold text-slate-500">Units</span>
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Distinct units with recorded price changes</p>
            </div>
        </div>

        <!-- Card 3: Last Revision Date -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-amber-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-amber-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(245,158,11,0.15)] cursor-pointer">
            <div class="flex flex-wrap xl:flex-nowrap items-start xl:items-center justify-between gap-2 mb-4 relative z-10">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-amber-50 flex items-center justify-center text-amber-600 border border-amber-100/60 transition-all duration-300 group-hover:bg-amber-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Last Revision</span>
                </div>
                <span class="text-[9px] text-amber-700 font-bold bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-amber-300 group-hover:bg-amber-100/60">
                    Latest Log
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-amber-600 font-mono tracking-tight block group-hover:text-amber-700 transition-colors duration-300" x-text="kpis.lastRevisionDate">
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Date of most recent rate adjustment</p>
            </div>
        </div>

    </div>

    {{-- Ultra-Clean Modern Light Search & Filter Panel --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 transition-all">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3.5 flex-1">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
                {{-- Project Filter (Custom Gold Popover) --}}
                <div class="relative" @click.outside="projectOpen = false">
                    <div @click="projectOpen = !projectOpen; unitTypeOpen = false; floorOpen = false;"
                         class="erp-dropdown-trigger cursor-pointer"
                         :class="projectOpen ? 'active' : ''">
                        <div class="flex items-center gap-2 truncate">
                            <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <span class="truncate font-extrabold text-slate-800" x-text="selectedProjectName"></span>
                        </div>
                        <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="projectOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>

                    {{-- Project Popover Menu --}}
                    <div x-show="projectOpen" x-transition
                         class="erp-dropdown-popover"
                         style="display: none;">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                            <div @click="selectProject('')"
                                 class="erp-dropdown-option cursor-pointer"
                                 :class="!projectId ? 'selected-all' : ''">
                                <span>All Projects</span>
                            </div>
                            <template x-for="p in projects" :key="p.id">
                                <div @click="selectProject(p.id)"
                                     class="erp-dropdown-option cursor-pointer"
                                     :class="String(projectId) === String(p.id) ? 'selected' : ''">
                                    <span x-text="p.name"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Unit Type Filter (Custom Gold Popover) --}}
                <div class="relative" @click.outside="unitTypeOpen = false">
                    <div @click="unitTypeOpen = !unitTypeOpen; projectOpen = false; floorOpen = false;"
                         class="erp-dropdown-trigger cursor-pointer"
                         :class="unitTypeOpen ? 'active' : ''">
                        <div class="flex items-center gap-2 truncate">
                            <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                            </svg>
                            <span class="truncate font-extrabold text-slate-800" x-text="selectedUnitTypeName"></span>
                        </div>
                        <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="unitTypeOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>

                    {{-- Unit Type Popover Menu --}}
                    <div x-show="unitTypeOpen" x-transition
                         class="erp-dropdown-popover"
                         style="display: none;">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                            <div @click="selectUnitType('')"
                                 class="erp-dropdown-option cursor-pointer"
                                 :class="!unitTypeId ? 'selected-all' : ''">
                                <span>All Types</span>
                            </div>
                            <template x-for="ut in unitTypes" :key="ut.id">
                                <div @click="selectUnitType(ut.id)"
                                     class="erp-dropdown-option cursor-pointer"
                                     :class="String(unitTypeId) === String(ut.id) ? 'selected' : ''">
                                    <span x-text="ut.name"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Floor Filter (Custom Gold Popover) --}}
                <div class="relative" @click.outside="floorOpen = false">
                    <div @click="floorOpen = !floorOpen; projectOpen = false; unitTypeOpen = false;"
                         class="erp-dropdown-trigger cursor-pointer"
                         :class="floorOpen ? 'active' : ''">
                        <div class="flex items-center gap-2 truncate">
                            <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5m3 0h1m-4-8h1m-1-4h1m-5 4h1m-1-4h1m8 8v-4m0 4h-4m4-4h-4"/>
                            </svg>
                            <span class="truncate font-extrabold text-slate-800" x-text="selectedFloorName"></span>
                        </div>
                        <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="floorOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>

                    {{-- Floor Popover Menu --}}
                    <div x-show="floorOpen" x-transition
                         class="erp-dropdown-popover"
                         style="display: none;">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                            <div @click="selectFloor('')"
                                 class="erp-dropdown-option cursor-pointer"
                                 :class="!floorId ? 'selected-all' : ''">
                                <span>All Floors</span>
                            </div>
                            <template x-for="fl in floors" :key="fl.id">
                                <div @click="selectFloor(fl.id)"
                                     class="erp-dropdown-option cursor-pointer"
                                     :class="String(floorId) === String(fl.id) ? 'selected' : ''">
                                    <span x-text="fl.name"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Reset Filters Button (Zero Page Refresh) --}}
            <button type="button"
                    @click="resetFilters()"
                    class="inline-flex items-center justify-center gap-2 rounded-xl theme-btn px-5 h-[38px] text-xs font-extrabold uppercase tracking-wider group active:scale-95 cursor-pointer">
                <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Reset Filters</span>
            </button>

            {{-- Export Excel Button (Client-side ExcelJS) --}}
            <button type="button"
                    @click="exportToExcel()"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-5 h-[38px] text-xs font-extrabold uppercase tracking-wider shadow hover:shadow-md transition-all active:scale-95 cursor-pointer"
                    title="Export Rate Revision Register to Excel">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>EXPORT EXCEL</span>
            </button>

            {{-- Export PDF Button (mPDF) --}}
            <button type="button"
                    @click="exportToPdf()"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white px-5 h-[38px] text-xs font-extrabold uppercase tracking-wider shadow hover:shadow-md transition-all active:scale-95 cursor-pointer">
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

    {{-- Revisions Table Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm flex flex-col">
        <div class="overflow-x-auto rounded-t-2xl">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="sales-desk-table-header">
                    <tr class="sales-desk-table-header text-white border-b font-bold uppercase tracking-wider text-[10px] text-center">
                        <th class="px-5 py-3.5 font-black text-left sales-desk-table-header">PROJECT / UNIT</th>
                        <th class="px-5 py-3.5 font-black text-right sales-desk-table-header">OLD RATE / SQFT</th>
                        <th class="px-5 py-3.5 font-black text-right sales-desk-table-header">NEW RATE / SQFT</th>
                        <th class="px-5 py-3.5 font-black text-right sales-desk-table-header">RATE CHANGE</th>
                        <th class="px-5 py-3.5 font-black sales-desk-table-header">EFFECTIVE DATE</th>
                        <th class="px-5 py-3.5 font-black text-left font-sans sales-desk-table-header">CHANGED BY</th>
                        <th class="px-5 py-3.5 font-black text-left sales-desk-table-header">REASON</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-semibold text-slate-700 bg-white text-center">
                    
                    {{-- Loading skeleton / spinner row --}}
                    <template x-if="loadingLogs">
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center text-slate-400 font-bold animate-pulse">
                                <div class="inline-flex items-center gap-2">
                                    <svg class="animate-spin h-5 w-5 text-[#a38c29]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                    </svg>
                                    <span>Loading rate revision logs...</span>
                                </div>
                            </td>
                        </tr>
                    </template>

                    {{-- Empty state --}}
                    <template x-if="!loadingLogs && logs.length === 0">
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center text-slate-400 italic">No rate logs found for the current filter parameters.</td>
                        </tr>
                    </template>

                    {{-- Log rows --}}
                    <template x-if="!loadingLogs">
                        <template x-for="log in logs" :key="log.id">
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-5 py-4 text-left font-sans">
                                    <div class="font-extrabold text-slate-800 truncate max-w-[300px]" :title="log.project_name" x-text="log.project_name"></div>
                                    <div class="text-[10px] text-slate-500 font-semibold mt-0.5" x-text="`${log.door_no} | Floor: ${log.floor_name} | Type: ${log.unit_type_name}`"></div>
                                </td>
                                <td class="px-5 py-4 text-right font-mono font-extrabold text-slate-500">
                                    <span :class="log.previous_rate > 0 ? 'inline-block cursor-help' : 'inline-block'" :data-amt-words="log.previous_rate > 0 ? log.previous_rate : ''" x-text="log.previous_rate_formatted"></span>
                                </td>
                                <td class="px-5 py-4 text-right font-mono font-extrabold text-slate-850">
                                    <span class="inline-block cursor-help" :data-amt-words="log.rate" x-text="log.rate_formatted"></span>
                                </td>
                                <td class="px-5 py-4 text-right font-mono font-extrabold">
                                    <span class="inline-block cursor-help"
                                          :data-amt-words="log.rate_diff"
                                          :class="{
                                              'text-emerald-600': log.rate_diff_type === 'positive',
                                              'text-rose-600': log.rate_diff_type === 'negative',
                                              'text-slate-400': log.rate_diff_type === 'zero'
                                          }" x-text="log.rate_diff_formatted"></span>
                                </td>
                                <td class="px-5 py-4 text-slate-505 font-sans" x-text="log.effective_from"></td>
                                <td class="px-5 py-4 text-left font-sans">
                                    <div class="font-bold text-slate-800" x-text="log.user_name"></div>
                                    <div class="text-[9px] font-bold text-slate-400 uppercase tracking-wide" x-text="log.user_role"></div>
                                </td>
                                <td class="px-5 py-4 text-left font-sans text-slate-500 max-w-[200px] truncate" :title="log.reason" x-text="log.reason"></td>
                            </tr>
                        </template>
                    </template>

                </tbody>

                {{-- Table Grand Totals Footer (Treasury Report Style) --}}
                <tfoot x-show="!loadingLogs && logs.length > 0">
                    <tr class="bg-slate-100/90 font-black text-slate-900 border-t-2 border-[#a38c29]">
                        <td class="py-3 px-5 text-right uppercase tracking-wider text-[10.5px] text-slate-700 font-bold border-r border-slate-200/40">Grand Totals:</td>
                        <td class="py-3 px-5 text-right font-mono text-xs text-slate-700 whitespace-nowrap font-black border-r border-slate-200/40">
                            <span class="inline-block cursor-help"
                                  :data-amt-words="grandTotals.previousRate > 0 ? grandTotals.previousRate : ''"
                                  x-text="formatRateMoney(grandTotals.previousRate)"></span>
                        </td>
                        <td class="py-3 px-5 text-right font-mono text-xs text-slate-900 whitespace-nowrap font-black border-r border-slate-200/40">
                            <span class="inline-block cursor-help"
                                  :data-amt-words="grandTotals.newRate"
                                  x-text="formatRateMoney(grandTotals.newRate)"></span>
                        </td>
                        <td class="py-3 px-5 text-right font-mono text-xs whitespace-nowrap font-black border-r border-slate-200/40"
                            :class="Number(grandTotals.rateChange || 0) > 0 ? 'text-emerald-700' : (Number(grandTotals.rateChange || 0) < 0 ? 'text-rose-700' : 'text-slate-700')">
                            <span class="inline-block cursor-help"
                                  :data-amt-words="Math.abs(Number(grandTotals.rateChange || 0))"
                                  x-text="formatSignedRateMoney(grandTotals.rateChange)"></span>
                        </td>
                        <td colspan="3" class="py-3 px-5"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        {{-- Pagination footer (Matched to Treasury Report Layout) --}}
        <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl" x-show="pagination.total > 0">
            {{-- Left: Entries Info --}}
            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#a38c29]"></span>
                    <span>
                        Showing
                        <span class="font-black text-slate-900 font-mono" x-text="pagination.first_item"></span>
                        –
                        <span class="font-black text-slate-900 font-mono" x-text="pagination.last_item"></span>
                        of
                        <span class="font-black text-[#8a7522] font-mono" x-text="pagination.total"></span>
                        revisions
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
                                    @click="changePerPage(opt.value)"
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
                    <button type="button" @click="goToPage(pagination.current_page - 1)"
                            :disabled="pagination.current_page <= 1"
                            class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        <span>Prev</span>
                    </button>

                    <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                    {{-- Page Numbers --}}
                    <template x-for="(p, idx) in getPageNumbers()" :key="'rpg-' + idx + '-' + p">
                        <span>
                            <span x-show="p === '...'" class="px-2 py-1 text-xs text-slate-400 font-bold select-none" x-text="p"></span>
                            <button type="button" x-show="p !== '...'"
                                    @click="goToPage(p)"
                                    x-text="p"
                                    class="min-w-[28px] h-7 px-2 rounded-lg text-xs font-mono transition cursor-pointer"
                                    :class="pagination.current_page === p ? 'bg-gradient-to-r from-[#a38c29] to-[#8a7522] text-white font-black shadow-sm shadow-[#a38c29]/30' : 'text-slate-600 font-bold hover:bg-amber-50/80 hover:text-[#8a7522]'"></button>
                        </span>
                    </template>

                    <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                    <button type="button" @click="goToPage(pagination.current_page + 1)"
                            :disabled="pagination.current_page >= pagination.last_page"
                            class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                        <span>Next</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL: Create New Rate Revision --}}
    <div x-show="addModalOpen" x-cloak class="fixed inset-0 z-[150] overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" @keydown.escape.window="addModalOpen = false">
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden border border-slate-150 transform transition-all" @click.away="addModalOpen = false">
            
            {{-- Modal Header --}}
            <div class="px-6 py-4 bg-gradient-to-r from-black via-slate-900 to-black text-white flex justify-between items-center border-b border-[#a38c29]/20">
                <div>
                    <span class="inline-block px-2 py-0.5 bg-[#a38c29]/20 text-[#a38c29] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/30 mb-1">Rate Revision Engine</span>
                    <h3 class="font-extrabold text-sm uppercase tracking-wider text-white">Record Rate Update</h3>
                </div>
                <button type="button" @click="addModalOpen = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer">✕</button>
            </div>

            {{-- Modal Form --}}
            <form @submit.prevent="submitAddForm" class="p-6 space-y-4 text-xs font-semibold">
                
                {{-- Project Dropdown --}}
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider">Select Project <span class="text-rose-500">*</span></label>
                    <select x-model="addForm.project_id" @change="onProjectChange" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-[#a38c29] rounded-xl outline-none transition-all cursor-pointer">
                        <option value="">Choose Project...</option>
                        @foreach($projects as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                    <span class="text-[10px] text-rose-500 font-bold block" x-show="errors.project_id" x-text="errors.project_id ? (Array.isArray(errors.project_id) ? errors.project_id[0] : errors.project_id) : ''"></span>
                </div>

                {{-- Unit Dropdown --}}
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider flex justify-between">
                        <span>Select Unit / Property <span class="text-rose-500">*</span></span>
                        <span x-show="loadingUnits" class="text-[9px] text-[#a38c29] animate-pulse lowercase font-bold">Loading units...</span>
                    </label>
                    <select x-model="addForm.unit_id" @change="onUnitChange" :disabled="!addForm.project_id || loadingUnits" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-[#a38c29] rounded-xl outline-none transition-all cursor-pointer disabled:opacity-50">
                        <option value="">Choose Unit...</option>
                        <template x-for="u in projectUnits" :key="u.id">
                            <option :value="u.id" x-text="`${u.door_no} | ${u.unit_type?.name || 'Unit'} | Current Rate: ₹${Number(u.expected_rate_per_sqft || 0).toLocaleString('en-IN')}`"></option>
                        </template>
                    </select>
                    <span class="text-[10px] text-rose-500 font-bold block" x-show="errors.unit_id" x-text="errors.unit_id ? (Array.isArray(errors.unit_id) ? errors.unit_id[0] : errors.unit_id) : ''"></span>
                </div>

                {{-- Unit Info Panel (Reactive) --}}
                <div x-show="selectedUnitDetails" class="p-3 bg-slate-50 border border-slate-200/80 rounded-xl space-y-2" style="display: none;">
                    <div class="grid grid-cols-2 gap-2 text-[10px] text-slate-500 font-bold">
                        <div>BUILT-UP AREA: <span class="text-slate-800" x-text="`${selectedUnitDetails?.built_up_area || 0} sqft`"></span></div>
                        <div>CURRENT RATE/SQFT: <span class="text-slate-800 inline-block cursor-help" :data-amt-words="selectedUnitDetails?.expected_rate_per_sqft || 0" x-text="`₹${Number(selectedUnitDetails?.expected_rate_per_sqft || 0).toLocaleString('en-IN')}`"></span></div>
                        <div>CARPET AREA: <span class="text-slate-800" x-text="`${selectedUnitDetails?.carpet_area || 0} sqft`"></span></div>
                        <div>CURRENT VALUE: <span class="text-slate-800 inline-block cursor-help" :data-amt-words="selectedUnitDetails?.expected_sale_amount || 0" x-text="`₹${Number(selectedUnitDetails?.expected_sale_amount || 0).toLocaleString('en-IN')}`"></span></div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    {{-- New Rate Input --}}
                    <div class="space-y-1">
                        <label class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider">
                            <span x-text="isParkingUnit ? 'New Total Rate (₹)' : 'New Rate / SQFT (₹)'"></span>
                            <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" step="0.01" x-model="addForm.rate" placeholder="Enter new rate..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:border-[#a38c29] rounded-xl outline-none transition-all">
                        <span class="text-[10px] text-rose-500 font-bold block" x-show="errors.rate" x-text="errors.rate ? (Array.isArray(errors.rate) ? errors.rate[0] : errors.rate) : ''"></span>
                    </div>

                    {{-- Effective Date --}}
                    <div class="space-y-1">
                        <label class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider">Effective From <span class="text-rose-500">*</span></label>
                        <input type="date" x-model="addForm.effective_from" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:border-[#a38c29] rounded-xl outline-none transition-all cursor-pointer">
                        <span class="text-[10px] text-rose-500 font-bold block" x-show="errors.effective_from" x-text="errors.effective_from ? (Array.isArray(errors.effective_from) ? errors.effective_from[0] : errors.effective_from) : ''"></span>
                    </div>
                </div>

                {{-- Reason --}}
                <div class="space-y-1">
                    <label class="block text-[10px] font-bold text-slate-700 uppercase tracking-wider">Update Reason / Remarks <span class="text-rose-500">*</span></label>
                    <textarea x-model="addForm.reason" rows="3" placeholder="Explain the rationale for this rate change..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:border-[#a38c29] rounded-xl outline-none transition-all font-medium"></textarea>
                    <span class="text-[10px] text-rose-500 font-bold block" x-show="errors.reason" x-text="errors.reason ? (Array.isArray(errors.reason) ? errors.reason[0] : errors.reason) : ''"></span>
                </div>

                {{-- Submit Buttons --}}
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="button" @click="addModalOpen = false" class="px-5 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-[10px] font-black uppercase rounded-xl transition cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white text-[10px] font-black uppercase rounded-xl transition shadow-md shadow-[#a38c29]/20 cursor-pointer">Save Rate Log</button>
                </div>

            </form>

        </div>
    </div>

</div>

<script>
function rateRevisionApp(config = window.rateRevisionInitialData || {}) {
    return {
        // Dropdown popover states
        projectOpen: false,
        unitTypeOpen: false,
        floorOpen: false,

        // Filters
        projectId: config.projectId ? String(config.projectId) : '',
        unitTypeId: config.unitTypeId ? String(config.unitTypeId) : '',
        floorId: config.floorId ? String(config.floorId) : '',

        // Lookups
        projects: config.projects || [],
        unitTypes: config.unitTypes || [],
        floors: config.floors || [],

        // Table & KPI states
        logs: config.logs || [],
        pagination: config.pagination || { current_page: 1, last_page: 1, total: 0, first_item: 0, last_item: 0, per_page: '10' },
        grandTotals: config.grandTotals || { previousRate: 0, newRate: 0, rateChange: 0 },
        perPage: (config.pagination && config.pagination.per_page) ? config.pagination.per_page : 10,
        perPageDropdownOpen: false,
        kpis: config.kpis || { totalRevisions: 0, activeUnits: 0, lastRevisionDate: 'Never' },
        loadingLogs: false,

        // Modal states
        addModalOpen: false,
        loadingUnits: false,
        projectUnits: [],
        selectedUnitDetails: null,
        isParkingUnit: false,
        errors: {},
        addForm: {
            project_id: '',
            unit_id: '',
            effective_from: '',
            rate: '',
            reason: ''
        },
        toast: {
            open: false,
            message: '',
            type: 'success'
        },

        get selectedProjectName() {
            if (!this.projectId) return 'All Projects';
            const found = this.projects.find(p => String(p.id) === String(this.projectId));
            return found ? found.name : 'All Projects';
        },
        get selectedUnitTypeName() {
            if (!this.unitTypeId) return 'All Types';
            const found = this.unitTypes.find(t => String(t.id) === String(this.unitTypeId));
            return found ? found.name : 'All Types';
        },
        get selectedFloorName() {
            if (!this.floorId) return 'All Floors';
            const found = this.floors.find(f => String(f.id) === String(this.floorId));
            return found ? found.name : 'All Floors';
        },

        selectProject(id) {
            this.projectId = id ? String(id) : '';
            this.projectOpen = false;
            this.floorId = ''; // Reset floor filter when changing project
            this.fetchLogs(1);
        },
        selectUnitType(id) {
            this.unitTypeId = id ? String(id) : '';
            this.unitTypeOpen = false;
            this.fetchLogs(1);
        },
        selectFloor(id) {
            this.floorId = id ? String(id) : '';
            this.floorOpen = false;
            this.fetchLogs(1);
        },
        resetFilters() {
            this.projectId = '';
            this.unitTypeId = '';
            this.floorId = '';
            this.projectOpen = false;
            this.unitTypeOpen = false;
            this.floorOpen = false;
            this.fetchLogs(1);
        },

        exportToPdf() {
            const params = new URLSearchParams();
            params.set('project_id', this.projectId ? String(this.projectId) : '');
            if (this.unitTypeId) params.set('unit_type_id', String(this.unitTypeId));
            if (this.floorId) params.set('floor_id', String(this.floorId));
            window.open('{{ route('rate-revision.export-pdf') }}?' + params.toString(), '_blank');
        },

        async exportToExcel() {
            try {
                if (typeof ExcelJS === 'undefined') {
                    alert('ExcelJS library is loading. Please wait a moment and try again.');
                    return;
                }

                let list = this.logs;
                // If there are more pages than current view, fetch all matching records
                if (this.pagination.total > this.logs.length) {
                    let params = new URLSearchParams();
                    params.append('per_page', 'all');
                    if (this.projectId) params.append('project_id', this.projectId);
                    if (this.unitTypeId) params.append('unit_type_id', this.unitTypeId);
                    if (this.floorId) params.append('floor_id', this.floorId);

                    const res = await fetch(`{{ route('rate-revision.index') }}?${params.toString()}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const data = await res.json();
                    if (data.success && data.logs) {
                        list = data.logs;
                    }
                }

                if (!list || list.length === 0) {
                    alert('No rate revision logs available to export.');
                    return;
                }

                // 1. Initialize Workbook & Worksheet
                const workbook = new ExcelJS.Workbook();
                workbook.creator = 'TABASCO ERP';
                workbook.created = new Date();

                const worksheet = workbook.addWorksheet('Rate Revisions', {
                    views: [{ showGridLines: true }]
                });

                // 2. Report Header Titles
                const reportTitleText = 'TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD. - UNIT RATE REVISION REGISTER';
                const subtitleText = `Project: ${this.selectedProjectName} | Unit Type: ${this.selectedUnitTypeName} | Floor: ${this.selectedFloorName} | Total Records: ${list.length}`;

                // 3. Column Definitions (10 Columns - Project removed, Reason expanded)
                worksheet.columns = [
                    { key: 'sl', width: 8 },             // A: SL NO
                    { key: 'unit', width: 18 },           // B: UNIT
                    { key: 'floor', width: 18 },          // C: FLOOR
                    { key: 'type', width: 18 },           // D: UNIT TYPE
                    { key: 'old_rate', width: 22 },       // E: OLD RATE / SQFT
                    { key: 'new_rate', width: 22 },       // F: NEW RATE / SQFT
                    { key: 'change', width: 20 },         // G: RATE CHANGE
                    { key: 'date', width: 18 },           // H: EFFECTIVE DATE
                    { key: 'user', width: 24 },           // I: CHANGED BY
                    { key: 'reason', width: 45 }          // J: REASON (expanded width)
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

                // Row 2: Title Banner (Navy Slate #2C3E50)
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
                worksheet.mergeCells('A3:J3');
                const row3 = worksheet.getRow(3);
                row3.height = 25;
                const cellA3 = worksheet.getCell('A3');
                cellA3.value = subtitleText;
                cellA3.font = { name: 'Calibri', size: 10.5, bold: true, color: { argb: 'FFFFFFFF' } };
                cellA3.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= 10; c++) {
                    worksheet.getCell(3, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF007398' } };
                    worksheet.getCell(3, c).border = headerBorder;
                }

                // Row 4: Spacer
                worksheet.addRow([]);
                worksheet.getRow(4).height = 10;

                // Row 5: Table Headers (Theme Slate #34495E)
                const headerTitles = [
                    'SL NO',
                    'UNIT',
                    'FLOOR',
                    'UNIT TYPE',
                    'OLD RATE / SQFT (₹)',
                    'NEW RATE / SQFT (₹)',
                    'RATE CHANGE (₹)',
                    'EFFECTIVE DATE',
                    'CHANGED BY',
                    'REASON'
                ];
                const row5 = worksheet.addRow(headerTitles);
                row5.height = 30;
                for (let c = 1; c <= 10; c++) {
                    const hCell = worksheet.getCell(5, c);
                    hCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF34495E' } };
                    hCell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                    hCell.border = headerBorder;
                    hCell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                }

                // Data Rows (Row 6+)
                let currentRowNum = 6;
                list.forEach((log, idx) => {
                    const isEven = idx % 2 === 0;
                    const rowBg = isEven ? 'FFFFFFFF' : 'FFF8FAFC';

                    const oldRate = Number(log.previous_rate || 0);
                    const newRate = Number(log.rate || 0);
                    const rateDiff = Number(log.rate_diff || 0);

                    const mainRowNum = currentRowNum++;
                    worksheet.addRow([
                        idx + 1,
                        log.door_no || '—',
                        log.floor_name || '—',
                        log.unit_type_name || '—',
                        oldRate > 0 ? oldRate : '—',
                        newRate,
                        rateDiff !== 0 ? (rateDiff > 0 ? '+' + rateDiff.toFixed(2) : rateDiff.toFixed(2)) : '0.00',
                        log.effective_from || '—',
                        log.user_name ? (log.user_name + (log.user_role ? ' (' + log.user_role + ')' : '')) : 'System',
                        log.reason || '—'
                    ]);

                    const dataRow = worksheet.getRow(mainRowNum);
                    dataRow.height = 24;

                    for (let c = 1; c <= 10; c++) {
                        const cell = dataRow.getCell(c);
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: rowBg } };
                        cell.border = thinBorder;
                        cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                        cell.font = { name: 'Calibri', size: 10 };

                        // Currency numbers
                        if (c === 5 && typeof cell.value === 'number') {
                            cell.numFmt = '#,##0.00';
                        }
                        if (c === 6 && typeof cell.value === 'number') {
                            cell.numFmt = '#,##0.00';
                            cell.font = { name: 'Calibri', size: 10, bold: true };
                        }
                        if (c === 7) {
                            if (rateDiff > 0) {
                                cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF16A34A' } };
                            } else if (rateDiff < 0) {
                                cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFE11D48' } };
                            }
                        }
                    }
                });

                // Generate Buffer and Download (Filename WITHOUT date)
                const fileName = 'Rate_Revision_Register.xlsx';
                const buffer = await workbook.xlsx.writeBuffer();
                const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = fileName;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                window.URL.revokeObjectURL(url);

            } catch (err) {
                console.error('Error generating Excel export:', err);
                alert('An error occurred while generating the Excel file. Please try again.');
            }
        },
        formatRateMoney(num) {
            const val = Number(num || 0);
            return '₹' + val.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        formatSignedRateMoney(num) {
            const val = Number(num || 0);
            if (val > 0) return '+₹' + val.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            if (val < 0) return '-₹' + Math.abs(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            return '₹0.00';
        },
        changePerPage(val) {
            this.perPage = val;
            this.perPageDropdownOpen = false;
            this.fetchLogs(1);
        },
        goToPage(page) {
            if (page < 1 || page > this.pagination.last_page || page === this.pagination.current_page) return;
            this.fetchLogs(page);
        },
        getPageNumbers() {
            let current = this.pagination.current_page;
            let last = this.pagination.last_page;
            let delta = 2;
            let left = current - delta;
            let right = current + delta + 1;
            let range = [];
            let rangeWithDots = [];
            let l;

            for (let i = 1; i <= last; i++) {
                if (i === 1 || i === last || (i >= left && i < right)) {
                    range.push(i);
                }
            }

            for (let i of range) {
                if (l) {
                    if (i - l === 2) {
                        rangeWithDots.push(l + 1);
                    } else if (i - l > 2) {
                        rangeWithDots.push('...');
                    }
                }
                rangeWithDots.push(i);
                l = i;
            }

            return rangeWithDots;
        },

        fetchLogs(page = 1) {
            this.loadingLogs = true;
            let params = new URLSearchParams();
            params.append('page', page);
            params.append('per_page', this.perPage || 10);
            if (this.projectId) {
                params.append('project_id', this.projectId);
            } else {
                params.append('project_id', '');
            }
            if (this.unitTypeId) {
                params.append('unit_type_id', this.unitTypeId);
            }
            if (this.floorId) {
                params.append('floor_id', this.floorId);
            }

            // Update browser URL without refreshing the page
            const cleanUrl = params.toString() ? `{{ route('rate-revision.index') }}?${params.toString()}` : `{{ route('rate-revision.index') }}`;
            window.history.pushState(null, '', cleanUrl);

            fetch(`{{ route('rate-revision.index') }}?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.logs = data.logs || [];
                    this.pagination = data.pagination || { current_page: 1, last_page: 1, total: 0, first_item: 0, last_item: 0, per_page: '10' };
                    if (data.pagination && data.pagination.per_page) {
                        this.perPage = data.pagination.per_page === 'all' ? 'all' : Number(data.pagination.per_page);
                    }
                    if (data.grandTotals) {
                        this.grandTotals = data.grandTotals;
                    }
                    this.kpis = {
                        totalRevisions: data.totalRevisions || 0,
                        activeUnits: data.activeUnits || 0,
                        lastRevisionDate: data.lastRevisionDate || 'Never'
                    };
                    if (data.floors) {
                        this.floors = data.floors;
                    }
                }
            })
            .catch(err => {
                console.error(err);
                this.showToast('Failed to fetch rate logs.', 'error');
            })
            .finally(() => {
                this.loadingLogs = false;
            });
        },

        showToast(msg, type = 'success') {
            this.toast.message = msg;
            this.toast.type = type;
            this.toast.open = true;
            setTimeout(() => { this.toast.open = false; }, 4000);
        },
        openAddModal() {
            this.errors = {};
            this.addForm = {
                project_id: this.projectId || '{{ $projects->first()->id ?? '' }}',
                unit_id: '',
                effective_from: new Date().toISOString().split('T')[0],
                rate: '',
                reason: ''
            };
            this.projectUnits = [];
            this.selectedUnitDetails = null;
            this.isParkingUnit = false;
            this.addModalOpen = true;
            if (this.addForm.project_id) {
                this.loadUnits(this.addForm.project_id);
            }
        },
        onProjectChange() {
            this.projectUnits = [];
            this.addForm.unit_id = '';
            this.selectedUnitDetails = null;
            this.isParkingUnit = false;
            if (this.addForm.project_id) {
                this.loadUnits(this.addForm.project_id);
            }
        },
        loadUnits(projectId) {
            this.loadingUnits = true;
            fetch(`{{ url('/units') }}?project_id=${projectId}`, {
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                this.projectUnits = data.units || [];
            })
            .catch(err => {
                console.error(err);
                this.showToast('Failed to load project units.', 'error');
            })
            .finally(() => {
                this.loadingUnits = false;
            });
        },
        onUnitChange() {
            this.selectedUnitDetails = null;
            this.isParkingUnit = false;
            if (this.addForm.unit_id) {
                const unit = this.projectUnits.find(u => u.id == this.addForm.unit_id);
                if (unit) {
                    this.selectedUnitDetails = unit;
                    this.addForm.rate = unit.expected_rate_per_sqft || '';
                    const typeName = String(unit.unit_type?.name || '').toLowerCase();
                    const catName = String(unit.unit_type?.category || '').toLowerCase();
                    if (typeName === 'parking' || catName === 'parking') {
                        this.isParkingUnit = true;
                        this.addForm.rate = unit.expected_sale_amount || '';
                    }
                }
            }
        },
        submitAddForm() {
            this.errors = {};
            const payload = {
                ...this.addForm,
                revision_type: 'Base Price Adjustment'
            };
            fetch('{{ route('rate-revision.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(async res => {
                let data = await res.json();
                if (!res.ok) {
                    if (data.errors) {
                        this.errors = data.errors;
                    }
                    this.showToast(data.message || 'Validation error. Please verify input data.', 'error');
                } else {
                    this.showToast('Unit rate revised and logged successfully.');
                    this.addModalOpen = false;
                    this.fetchLogs(1);
                }
            })
            .catch(err => {
                console.error(err);
                this.showToast('Network error occurred.', 'error');
            });
        }
    };
}
</script>
@include('partials.amount-words-tooltip')

</x-erp-layout>
