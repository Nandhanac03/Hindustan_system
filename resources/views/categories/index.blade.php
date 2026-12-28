<x-erp-layout title="Category Master">
<script>
function categoryMasterComponent() {
    return {
        openAddModal: false,
        openEditModal: false,
        openDeleteModal: false,
        openViewModal: false,
        search: '',
        filterStatus: '',
        statusFilterOpen: false,
        addCategory: { category: '', chart_of_account_id: '', status: 'active' },
        viewCategory: { id: null, category: '', chart_of_account_id: '', coa_code: '', coa_name: '', status: 'active', created_at: '' },
        editCategory: { id: null, category: '', chart_of_account_id: '', status: 'active' },
        deleteCategory: { id: null, category: '' },
        coaAccounts: {{ Js::from($coaAccounts->map(fn($c) => ['id' => (string)$c->id, 'code' => $c->account_code, 'name' => $c->account_name, 'label' => $c->account_code . ' — ' . $c->account_name])->values()) }},
        addCoaOpen: false,
        addCoaSearch: '',
        addCoaPopStyle: '',
        addStatusOpen: false,
        addStatusPopStyle: '',
        editCoaOpen: false,
        editCoaSearch: '',
        editCoaPopStyle: '',
        editStatusOpen: false,
        editStatusPopStyle: '',
        categories: @json($categoriesArray),
        calcModalDropdownPos(el, maxH = 220) {
            if (!el) return '';
            const rect = el.getBoundingClientRect();
            const spaceBelow = Math.max(100, window.innerHeight - rect.bottom - 12);
            const height = Math.min(maxH, spaceBelow);
            return `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; right: auto; width: ${rect.width}px; max-height: ${height}px; margin-top: 0; z-index: 100005;`;
        },
        closeModalDropdowns() {
            this.addCoaOpen = false;
            this.addStatusOpen = false;
            this.editCoaOpen = false;
            this.editStatusOpen = false;
        },
        getCoaLabel(id) {
            if (!id) return '-- Select Parent COA Account --';
            const found = this.coaAccounts.find(c => String(c.id) === String(id));
            return found ? found.label : '-- Select Parent COA Account --';
        },
        filterCoaList(q) {
            const s = (q || '').trim().toLowerCase();
            if (!s) return this.coaAccounts;
            return this.coaAccounts.filter(c => c.label.toLowerCase().includes(s));
        },
        getStatusLabel() {
            if (!this.filterStatus) return 'All Statuses';
            return this.filterStatus.toLowerCase() === 'active' ? 'Active' : 'Inactive';
        },
        selectStatus(s) {
            this.filterStatus = s;
            this.statusFilterOpen = false;
        },
        get filteredCategories() {

            return this.categories.filter(c => {

                const searchLower = this.search.toLowerCase().trim();
                const matchesSearch = !searchLower || 
                    (c.category && c.category.toLowerCase().includes(searchLower)) || 
                    (c.coa_code && c.coa_code.toLowerCase().includes(searchLower)) ||
                    (c.coa_name && c.coa_name.toLowerCase().includes(searchLower));
                const matchesStatus = !this.filterStatus || String(c.status).toLowerCase() === String(this.filterStatus).toLowerCase();
                return matchesSearch && matchesStatus;
            });
        },
        initAdd() {
            this.closeModalDropdowns();
            this.addCoaSearch = '';
            this.addCategory = { category: '', chart_of_account_id: '', status: 'active' };
            this.openAddModal = true;
        },
        resetFilters() {
            this.search = '';
            this.filterStatus = '';
            this.statusFilterOpen = false;
        },
        initView(cat) {
            this.viewCategory = { ...cat };
            this.openViewModal = true;
        },
        initEdit(cat) {
            this.closeModalDropdowns();
            this.editCoaSearch = '';
            this.editCategory = { 
                ...cat,
                chart_of_account_id: cat.chart_of_account_id ? String(cat.chart_of_account_id) : '',
                status: cat.status ? String(cat.status).toLowerCase() : 'active'
            };
            this.openEditModal = true;
        },
        initDelete(cat) {
            this.deleteCategory = { ...cat };
            this.openDeleteModal = true;
        }
    };
}
</script>

<div class="space-y-6 p-6" x-data="categoryMasterComponent()">
    <!-- Header Section Card -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <div class="flex items-center gap-3">
                <div class="p-2.5 bg-blue-500/10 text-blue-600 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-slate-900">Category Master</h1>
                    <p class="text-xs text-slate-500 font-medium">Manage Expense &amp; Site Categories, COA Mappings, and Master Statuses</p>
                </div>
            </div>
        </div>
        <div>
            <button @click="initAdd()" class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Add Category</span>
            </button>
        </div>
    </div>

    <!-- Flash Success Message -->
    @if(session('success'))
    <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center justify-between shadow-xs">
        <div class="flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-800 text-xs font-bold">✕</button>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-semibold flex items-center justify-between shadow-xs">
        <div class="flex items-center gap-3">
            <svg class="w-5 h-5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800 text-xs font-bold">✕</button>
    </div>
    @endif

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Total Categories (Gold) -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#a38c29]/50 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(163,140,41,0.15)] cursor-default h-full">
            <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] border border-[#a38c29]/20 transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Total Categories</span>
                </div>
                <span class="shrink-0 whitespace-nowrap text-[9px] text-slate-600 font-bold bg-slate-50 px-2 py-0.5 rounded-md border border-slate-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-[#a38c29]/50 group-hover:text-[#a38c29] group-hover:bg-[#a38c29]/5">
                    {{ $totalCategories }} Master
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-slate-900 font-mono tracking-tight block group-hover:text-[#a38c29] transition-colors duration-300">
                    {{ $totalCategories }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Master Categories</p>
            </div>
        </div>

        <!-- Active Categories (Green) -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-emerald-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(16,185,129,0.15)] cursor-default h-full">
            <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100/60 transition-all duration-300 group-hover:bg-emerald-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Active Categories</span>
                </div>
                <span class="shrink-0 whitespace-nowrap text-[9px] text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-emerald-300 group-hover:bg-emerald-100/60">
                    On Active Status
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-emerald-600 font-mono tracking-tight block group-hover:text-emerald-700 transition-colors duration-300">
                    {{ $activeCategories }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Currently active & operational</p>
            </div>
        </div>

        <!-- Inactive Categories (Slate) -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-slate-400 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-slate-300 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(100,116,139,0.15)] cursor-default h-full">
            <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 border border-slate-200 transition-all duration-300 group-hover:bg-slate-600 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Inactive Categories</span>
                </div>
                <span class="shrink-0 whitespace-nowrap text-[9px] text-slate-600 font-bold bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-slate-300 group-hover:bg-slate-200">
                    Disabled
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-slate-600 font-mono tracking-tight block group-hover:text-slate-800 transition-colors duration-300">
                    {{ $inactiveCategories }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Currently disabled categories</p>
            </div>
        </div>
    </div>

    {{-- Ultra-Clean Modern Light Instant Filter Panel (No Page Reload / No URL Change) --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm transition-all">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1">
                {{-- Search Input with Icon --}}
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                        <svg class="w-4 h-4 text-[#a38c29] group-focus-within:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" x-model="search" placeholder="Search Category Name..." 
                           class="w-full pl-10 pr-10 erp-search-input">
                    <template x-if="search">
                        <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center">
                            <button type="button" @click="search = ''"
                                   class="p-1 rounded-md bg-slate-200/70 hover:bg-rose-500 hover:text-white text-slate-600 transition cursor-pointer" title="Clear Search">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </template>
                </div>

                {{-- Status Filter (Custom Gold Popover) --}}
                <div class="relative w-full" @click.outside="statusFilterOpen = false">
                    <button type="button"
                            @click="statusFilterOpen = !statusFilterOpen"
                            class="erp-dropdown-trigger"
                            :class="statusFilterOpen ? 'active' : ''">
                        <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                            <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="truncate text-xs font-bold"
                                  :class="filterStatus ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                  x-text="getStatusLabel()">All Statuses</span>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0 ml-2">
                            <template x-if="filterStatus">
                                <span @click.stop="selectStatus('')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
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
                            <div @click="selectStatus('')"
                                 class="erp-dropdown-option"
                                 :class="!filterStatus ? 'selected-all' : ''">
                                <span>All Statuses</span>
                            </div>
                            <div @click="selectStatus('active')"
                                 class="erp-dropdown-option"
                                 :class="filterStatus === 'active' ? 'selected' : ''">
                                <span>Active</span>
                            </div>
                            <div @click="selectStatus('inactive')"
                                 class="erp-dropdown-option"
                                 :class="filterStatus === 'inactive' ? 'selected' : ''">
                                <span>Inactive</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Reset Filters Button --}}
            <button type="button" @click="resetFilters()"
               class="inline-flex items-center justify-center gap-2 rounded-xl theme-btn px-5 h-[38px] text-xs font-extrabold flex-shrink-0 uppercase tracking-wider group active:scale-95 cursor-pointer">
                <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Reset Filters</span>
            </button>
        </div>
    </div>

    <!-- Data Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider">
                    <tr class="erp-table-header border-b border-slate-700 text-left">
                        <th class="px-4 py-3.5 w-16 border-r border-slate-600">SL.NO</th>
                        <th class="px-4 py-3.5 border-r border-slate-600">CATEGORY NAME</th>
                        <th class="px-4 py-3.5 border-r border-slate-600">PARENT COA ACCOUNT</th>
                        <th class="px-4 py-3.5 text-center border-r border-slate-600">STATUS</th>
                        <th class="px-4 py-3.5 text-right pr-4">ACTIONS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <template x-for="(cat, index) in filteredCategories" :key="cat.id">
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-4 py-3.5 font-bold font-mono text-slate-700" x-text="index + 1"></td>
                            <td class="px-4 py-3.5 font-semibold text-slate-900" x-text="cat.category"></td>
                            <td class="px-4 py-3.5 font-medium">
                                <template x-if="cat.coa_code">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 bg-[#a38c29]/10 text-[#a38c29] border border-[#a38c29]/30 rounded font-mono font-bold text-[11px]" x-text="cat.coa_code"></span>
                                        <span class="text-slate-800 font-semibold text-[11px]" x-text="cat.coa_name"></span>
                                    </div>
                                </template>
                                <template x-if="!cat.coa_code">
                                    <span class="text-slate-400 italic text-[11px]">Not Mapped</span>
                                </template>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <form :action="'{{ url('/categories') }}/' + cat.id + '/toggle-status'" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" title="Click to toggle status" class="px-2.5 py-1 rounded-full text-[10px] font-extrabold cursor-pointer transition capitalize" :class="String(cat.status).toLowerCase() === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border border-slate-200 hover:bg-slate-200'" x-text="cat.status">
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3.5 text-right pr-4">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button @click="initView(cat)" class="p-2 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29]/20 text-[#a38c29] hover:text-[#8a7522] transition inline-flex items-center justify-center shadow-sm" title="View Details">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                    <button @click="initEdit(cat)" class="p-2 rounded-lg bg-[#09876B]/10 hover:bg-[#09876B]/20 text-[#09876B] hover:text-[#076852] transition inline-flex items-center justify-center shadow-sm" title="Edit Category">
                                        <svg class="w-4 h-4 text-[#09876B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="filteredCategories.length === 0">
                        <td colspan="5" class="px-4 py-8 text-center text-slate-400 font-medium">
                            No Categories found matching your filter criteria.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- View Category Modal -->
    <div x-show="openViewModal" x-cloak x-transition.opacity style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden flex flex-col" @click.outside="openViewModal = false">
            {{-- Dark Header --}}
            <div class="relative overflow-hidden rounded-t-2xl bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-5 flex-shrink-0">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-semibold uppercase tracking-widest mb-1">CATEGORY MASTER</p>
                        <h2 class="text-lg font-extrabold text-white">Category Details</h2>
                    </div>
                    <button type="button" @click="openViewModal = false" class="text-slate-400 hover:text-white transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <div class="p-6 space-y-3.5 text-xs bg-white">
                <div class="flex justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500 font-bold uppercase tracking-wider text-[10px]">CATEGORY ID</span>
                    <span class="font-bold font-mono text-[#a38c29]" x-text="'CAT-' + String(viewCategory.id).padStart(3, '0')"></span>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500 font-bold uppercase tracking-wider text-[10px]">CATEGORY NAME</span>
                    <span class="font-bold text-slate-900" x-text="viewCategory.category"></span>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500 font-bold uppercase tracking-wider text-[10px]">PARENT COA MAPPING</span>
                    <template x-if="viewCategory.coa_code">
                        <div class="text-right">
                            <span class="font-bold font-mono text-[#a38c29]" x-text="viewCategory.coa_code"></span>
                            <span class="text-slate-700 font-semibold ml-1.5" x-text="viewCategory.coa_name"></span>
                        </div>
                    </template>
                    <template x-if="!viewCategory.coa_code">
                        <span class="text-slate-400 italic">Not Mapped</span>
                    </template>
                </div>
                <div class="flex justify-between border-b border-slate-100 pb-2.5">
                    <span class="text-slate-500 font-bold uppercase tracking-wider text-[10px]">STATUS</span>
                    <span class="font-bold capitalize" :class="String(viewCategory.status).toLowerCase() === 'active' ? 'text-emerald-600' : 'text-slate-500'" x-text="viewCategory.status"></span>
                </div>
                <div class="flex justify-between pb-1">
                    <span class="text-slate-500 font-bold uppercase tracking-wider text-[10px]">CREATED AT</span>
                    <span class="font-mono text-slate-700" x-text="viewCategory.created_at"></span>
                </div>
                <div class="pt-4 border-t border-slate-100 text-right">
                    <button type="button" @click="openViewModal = false" class="px-5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition uppercase cursor-pointer">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div x-show="openAddModal" x-cloak x-transition.opacity style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden flex flex-col" @click.outside="openAddModal = false">
            <div class="relative overflow-hidden rounded-t-2xl bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-5 flex-shrink-0">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-semibold uppercase tracking-widest mb-1">MASTER CONFIGURATION</p>
                        <h2 class="text-lg font-extrabold text-white">Add New Category</h2>
                    </div>
                    <button type="button" @click="openAddModal = false" class="text-slate-400 hover:text-white transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <form action="{{ route('categories.store') }}" method="POST" class="p-6 space-y-4 text-xs"
                  @resize.window="closeModalDropdowns()"
                  @keydown.escape.window="closeModalDropdowns()">
                @csrf

                <div class="relative" @click.outside="addCoaOpen = false">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Parent COA Account (COA Mapping)</label>
                    <input type="hidden" name="chart_of_account_id" :value="addCategory.chart_of_account_id">
                    <button type="button"
                            x-ref="addCoaTrigger"
                            @click="addStatusOpen = false; addCoaOpen = !addCoaOpen; if (addCoaOpen) { addCoaSearch = ''; $nextTick(() => { addCoaPopStyle = calcModalDropdownPos($refs.addCoaTrigger, 230); $refs.addCoaSearchInput?.focus(); }); }"
                            class="erp-dropdown-trigger"
                            :class="addCoaOpen ? 'active' : ''">
                        <span class="truncate font-bold"
                              :class="addCategory.chart_of_account_id ? 'text-slate-900' : 'text-slate-500'"
                              x-text="getCoaLabel(addCategory.chart_of_account_id)">-- Select Parent COA Account --</span>
                        <svg class="w-4 h-4 transition-transform duration-200 shrink-0 ml-2" :class="addCoaOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="addCoaOpen" x-cloak :style="addCoaPopStyle" class="erp-dropdown-popover" style="display: none;">
                        <div class="p-2 bg-slate-50/90 border-b border-slate-100 sticky top-0 z-10 shrink-0">
                            <input type="text"
                                   x-model="addCoaSearch"
                                   x-ref="addCoaSearchInput"
                                   placeholder="Search COA code or name..."
                                   @click.stop
                                   class="w-full px-3 py-1.5 text-xs font-semibold bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#a38c29] focus:border-[#a38c29] placeholder:text-slate-400">
                        </div>
                        <div class="overflow-y-auto divide-y divide-slate-100">
                            <div @click="addCategory.chart_of_account_id = ''; addCoaOpen = false; addCoaSearch = '';"
                                 class="erp-dropdown-option"
                                 :class="!addCategory.chart_of_account_id ? 'selected-all' : ''">
                                <span>-- Select Parent COA Account --</span>
                            </div>
                            <template x-for="coa in filterCoaList(addCoaSearch)" :key="'add-' + coa.id">
                                <div @click="addCategory.chart_of_account_id = coa.id; addCoaOpen = false; addCoaSearch = '';"
                                     class="erp-dropdown-option"
                                     :class="String(addCategory.chart_of_account_id) === String(coa.id) ? 'selected' : ''">
                                    <span class="truncate" x-text="coa.label"></span>
                                </div>
                            </template>
                            <div x-show="filterCoaList(addCoaSearch).length === 0" class="py-4 px-3 text-center text-slate-400 text-xs font-semibold">
                                No COA accounts found
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Category Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="category" x-model="addCategory.category" required placeholder="e.g. Refreshments, Transport, Minor Tools..." 
                           class="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-900 outline-none transition shadow-2xs">
                </div>

                <div class="relative" @click.outside="addStatusOpen = false">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Status</label>
                    <input type="hidden" name="status" :value="addCategory.status">
                    <button type="button"
                            x-ref="addStatusTrigger"
                            @click="addCoaOpen = false; addStatusOpen = !addStatusOpen; if (addStatusOpen) $nextTick(() => { addStatusPopStyle = calcModalDropdownPos($refs.addStatusTrigger, 140); });"
                            class="erp-dropdown-trigger"
                            :class="addStatusOpen ? 'active' : ''">
                        <span class="truncate font-bold text-slate-900" x-text="String(addCategory.status).toLowerCase() === 'inactive' ? 'Inactive' : 'Active'">Active</span>
                        <svg class="w-4 h-4 transition-transform duration-200 shrink-0 ml-2" :class="addStatusOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="addStatusOpen" x-cloak :style="addStatusPopStyle" class="erp-dropdown-popover" style="display: none;">
                        <div class="overflow-y-auto divide-y divide-slate-100">
                            <div @click="addCategory.status = 'active'; addStatusOpen = false;"
                                 class="erp-dropdown-option"
                                 :class="String(addCategory.status).toLowerCase() !== 'inactive' ? 'selected' : ''">
                                <span>Active</span>
                            </div>
                            <div @click="addCategory.status = 'inactive'; addStatusOpen = false;"
                                 class="erp-dropdown-option"
                                 :class="String(addCategory.status).toLowerCase() === 'inactive' ? 'selected' : ''">
                                <span>Inactive</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                    <button type="button" @click="openAddModal = false" class="px-5 py-2 text-xs font-extrabold text-slate-600 hover:text-slate-900 bg-white border border-slate-300 hover:bg-slate-100 rounded-xl transition uppercase tracking-wider cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-6 py-2.5 text-xs font-black uppercase text-white bg-gradient-to-r from-[#a38c29] to-[#8a7522] hover:from-[#8a7522] hover:to-[#73611b] rounded-xl transition shadow-md shadow-[#a38c29]/20 cursor-pointer">
                        Save Category
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div x-show="openEditModal" x-cloak x-transition.opacity style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden flex flex-col" @click.outside="openEditModal = false">
            <div class="relative overflow-hidden rounded-t-2xl bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-5 flex-shrink-0">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-semibold uppercase tracking-widest mb-1">EDIT MASTER</p>
                        <h2 class="text-lg font-extrabold text-white">Edit Category Details</h2>
                    </div>
                    <button type="button" @click="openEditModal = false" class="text-slate-400 hover:text-white transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <form :action="'{{ url('/categories') }}/' + editCategory.id" method="POST" class="p-6 space-y-4 text-xs"
                  @resize.window="closeModalDropdowns()"
                  @keydown.escape.window="closeModalDropdowns()">
                @csrf
                <input type="hidden" name="_method" value="PUT">

                <div class="relative" @click.outside="editCoaOpen = false">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Parent COA Account (COA Mapping)</label>
                    <input type="hidden" name="chart_of_account_id" :value="editCategory.chart_of_account_id">
                    <button type="button"
                            x-ref="editCoaTrigger"
                            @click="editStatusOpen = false; editCoaOpen = !editCoaOpen; if (editCoaOpen) { editCoaSearch = ''; $nextTick(() => { editCoaPopStyle = calcModalDropdownPos($refs.editCoaTrigger, 230); $refs.editCoaSearchInput?.focus(); }); }"
                            class="erp-dropdown-trigger"
                            :class="editCoaOpen ? 'active' : ''">
                        <span class="truncate font-bold"
                              :class="editCategory.chart_of_account_id ? 'text-slate-900' : 'text-slate-500'"
                              x-text="getCoaLabel(editCategory.chart_of_account_id)">-- Select Parent COA Account --</span>
                        <svg class="w-4 h-4 transition-transform duration-200 shrink-0 ml-2" :class="editCoaOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="editCoaOpen" x-cloak :style="editCoaPopStyle" class="erp-dropdown-popover" style="display: none;">
                        <div class="p-2 bg-slate-50/90 border-b border-slate-100 sticky top-0 z-10 shrink-0">
                            <input type="text"
                                   x-model="editCoaSearch"
                                   x-ref="editCoaSearchInput"
                                   placeholder="Search COA code or name..."
                                   @click.stop
                                   class="w-full px-3 py-1.5 text-xs font-semibold bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#a38c29] focus:border-[#a38c29] placeholder:text-slate-400">
                        </div>
                        <div class="overflow-y-auto divide-y divide-slate-100">
                            <div @click="editCategory.chart_of_account_id = ''; editCoaOpen = false; editCoaSearch = '';"
                                 class="erp-dropdown-option"
                                 :class="!editCategory.chart_of_account_id ? 'selected-all' : ''">
                                <span>-- Select Parent COA Account --</span>
                            </div>
                            <template x-for="coa in filterCoaList(editCoaSearch)" :key="'edit-' + coa.id">
                                <div @click="editCategory.chart_of_account_id = coa.id; editCoaOpen = false; editCoaSearch = '';"
                                     class="erp-dropdown-option"
                                     :class="String(editCategory.chart_of_account_id) === String(coa.id) ? 'selected' : ''">
                                    <span class="truncate" x-text="coa.label"></span>
                                </div>
                            </template>
                            <div x-show="filterCoaList(editCoaSearch).length === 0" class="py-4 px-3 text-center text-slate-400 text-xs font-semibold">
                                No COA accounts found
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Category Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="category" x-model="editCategory.category" required
                           class="w-full bg-slate-50 hover:bg-white focus:bg-white border border-slate-300 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-900 outline-none transition shadow-2xs">
                </div>

                <div class="relative" @click.outside="editStatusOpen = false">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Status</label>
                    <input type="hidden" name="status" :value="editCategory.status">
                    <button type="button"
                            x-ref="editStatusTrigger"
                            @click="editCoaOpen = false; editStatusOpen = !editStatusOpen; if (editStatusOpen) $nextTick(() => { editStatusPopStyle = calcModalDropdownPos($refs.editStatusTrigger, 140); });"
                            class="erp-dropdown-trigger"
                            :class="editStatusOpen ? 'active' : ''">
                        <span class="truncate font-bold text-slate-900" x-text="String(editCategory.status).toLowerCase() === 'inactive' ? 'Inactive' : 'Active'">Active</span>
                        <svg class="w-4 h-4 transition-transform duration-200 shrink-0 ml-2" :class="editStatusOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="editStatusOpen" x-cloak :style="editStatusPopStyle" class="erp-dropdown-popover" style="display: none;">
                        <div class="overflow-y-auto divide-y divide-slate-100">
                            <div @click="editCategory.status = 'active'; editStatusOpen = false;"
                                 class="erp-dropdown-option"
                                 :class="String(editCategory.status).toLowerCase() !== 'inactive' ? 'selected' : ''">
                                <span>Active</span>
                            </div>
                            <div @click="editCategory.status = 'inactive'; editStatusOpen = false;"
                                 class="erp-dropdown-option"
                                 :class="String(editCategory.status).toLowerCase() === 'inactive' ? 'selected' : ''">
                                <span>Inactive</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                    <button type="button" @click="openEditModal = false" class="px-5 py-2 text-xs font-extrabold text-slate-600 hover:text-slate-900 bg-white border border-slate-300 hover:bg-slate-100 rounded-xl transition uppercase tracking-wider cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-6 py-2.5 text-xs font-black uppercase text-white bg-gradient-to-r from-[#a38c29] to-[#8a7522] hover:from-[#8a7522] hover:to-[#73611b] rounded-xl transition shadow-md shadow-[#a38c29]/20 cursor-pointer">
                        Update Category
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Category Modal -->
    <div x-show="openDeleteModal" x-cloak x-transition.opacity style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl overflow-hidden flex flex-col" @click.outside="openDeleteModal = false">
            <div class="p-6 text-center space-y-4">
                <div class="w-12 h-12 rounded-full bg-rose-100 text-rose-600 mx-auto flex items-center justify-center text-xl font-bold">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <div>
                    <h3 class="text-base font-black text-slate-900">Delete Category</h3>
                    <p class="text-xs text-slate-500 mt-1 font-medium">Are you sure you want to delete <strong class="text-slate-800" x-text="deleteCategory.category"></strong>?</p>
                </div>

                <form :action="'{{ url('/categories') }}/' + deleteCategory.id" method="POST" class="pt-2 flex items-center justify-center gap-3">
                    @csrf
                    <input type="hidden" name="_method" value="DELETE">

                    <button type="button" @click="openDeleteModal = false" class="px-4 py-2 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition uppercase tracking-wider cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 text-xs font-black uppercase text-white bg-rose-600 hover:bg-rose-700 rounded-xl transition shadow-md shadow-rose-600/20 cursor-pointer">
                        Delete Permanently
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
</x-erp-layout>
