<x-erp-layout title="Bank & Treasury Management" headerTitle="Bank & Treasury Management">

<div class="max-w-[1800px] mx-auto space-y-6" 
     x-data="{ 
         stats: @js($dashboardPayload),
         bankTransactions: @js($recentTransactions),
         accountsMetrics: @js($dashboardPayload['accountsMetrics'] ?? []),
         expandedBanks: {},
         customerSearch: {},
         viewModalOpen: false,
         selectedTxn: null,
         isLoading: false,
         projectsList: @js(($projects ?? collect())->map(fn($p) => ['id' => (string)$p->id, 'name' => $p->name, 'is_active' => (bool)$p->is_active])->values()),
         contractorsList: @js(($contractors ?? collect())->map(fn($c) => ['id' => (string)$c->id, 'name' => $c->name])->values()),
         vendorsList: @js(($vendors ?? collect())->map(fn($v) => ['id' => (string)$v->id, 'name' => $v->name])->values()),
         selectedProjectId: @js((string)($selectedProjectId ?? '')),
         defaultProjectId: @js((string)($defaultProjectId ?? '')),
         selectedContractorId: @js((string)($selectedContractorId ?? '')),
         selectedVendorId: @js((string)($selectedVendorId ?? '')),
         projectDropdownOpen: false,
         contractorDropdownOpen: false,
         vendorDropdownOpen: false,
         projectSearch: '',
         contractorSearch: '',
         vendorSearch: '',

         formatMoney(val, showPlus = false) {
             const num = Number(val || 0);
             const absFormatted = Math.abs(num).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
             if (num < 0) return '-₹' + absFormatted;
             return (showPlus ? '+₹' : '₹') + absFormatted;
         },

         getAcctMetric(bankId) {
             return this.accountsMetrics[String(bankId)] || this.accountsMetrics[bankId] || {
                 realized_count: 0,
                 gross_realized_sum: 0,
                 realized_sum: 0,
                 refund_sum: 0,
                 pending_count: 0,
                 pending_sum: 0,
                 debit_sum: 0,
                 debit_count: 0,
                 display_balance: 0,
             };
         },

         getSelectedProjectName() {
             if (!this.selectedProjectId) return '— All Projects —';
             const p = (this.projectsList || []).find(x => String(x.id) === String(this.selectedProjectId));
             return p ? p.name : '— All Projects —';
         },

         getFilteredProjectsList() {
             const list = this.projectsList || [];
             const q = (this.projectSearch || '').trim().toLowerCase();
             if (!q) return list;
             return list.filter(p => (p.name || '').toLowerCase().includes(q));
         },

         getSelectedContractorName() {
             if (!this.selectedContractorId) return '— All Contractors —';
             const c = (this.contractorsList || []).find(x => String(x.id) === String(this.selectedContractorId));
             return c ? c.name : '— All Contractors —';
         },

         getFilteredContractorsList() {
             const list = this.contractorsList || [];
             const q = (this.contractorSearch || '').trim().toLowerCase();
             if (!q) return list;
             return list.filter(c => (c.name || '').toLowerCase().includes(q));
         },

         getSelectedVendorName() {
             if (!this.selectedVendorId) return '— All Vendors —';
             const v = (this.vendorsList || []).find(x => String(x.id) === String(this.selectedVendorId));
             return v ? v.name : '— All Vendors —';
         },

         getFilteredVendorsList() {
             const list = this.vendorsList || [];
             const q = (this.vendorSearch || '').trim().toLowerCase();
             if (!q) return list;
             return list.filter(v => (v.name || '').toLowerCase().includes(q));
         },

         fetchDashboardData() {
             this.isLoading = true;
             const params = new URLSearchParams();
             params.set('project_id', this.selectedProjectId ? String(this.selectedProjectId) : 'all');
             if (this.selectedContractorId) params.set('contractor_id', String(this.selectedContractorId));
             if (this.selectedVendorId) params.set('vendor_id', String(this.selectedVendorId));

             fetch('{{ route('treasury.dashboard') }}?' + params.toString(), {
                 headers: {
                     'X-Requested-With': 'XMLHttpRequest',
                     'Accept': 'application/json'
                 }
             })
             .then(res => res.json())
             .then(data => {
                 this.stats = data;
                 this.accountsMetrics = data.accountsMetrics || {};
                 this.bankTransactions = data.recentTransactions || {};
             })
             .catch(err => {
                 console.error('Error loading treasury data:', err);
             })
             .finally(() => {
                 this.isLoading = false;
             });
         },

         selectProject(projId) {
             this.selectedProjectId = (projId !== '' && projId !== null && projId !== undefined) ? String(projId) : '';
             this.projectDropdownOpen = false;
             this.projectSearch = '';
             this.fetchDashboardData();
         },

         selectContractor(contractorId) {
             this.selectedContractorId = (contractorId !== '' && contractorId !== null && contractorId !== undefined) ? String(contractorId) : '';
             this.contractorDropdownOpen = false;
             this.contractorSearch = '';
             this.fetchDashboardData();
         },

         selectVendor(vendorId) {
             this.selectedVendorId = (vendorId !== '' && vendorId !== null && vendorId !== undefined) ? String(vendorId) : '';
             this.vendorDropdownOpen = false;
             this.vendorSearch = '';
             this.fetchDashboardData();
         },

         resetFilters() {
             this.selectedProjectId = this.defaultProjectId || '';
             this.selectedContractorId = '';
             this.selectedVendorId = '';
             this.projectDropdownOpen = false;
             this.contractorDropdownOpen = false;
             this.vendorDropdownOpen = false;
             this.projectSearch = '';
             this.contractorSearch = '';
             this.vendorSearch = '';
             this.fetchDashboardData();
         },

         selectTxn(txn) {
             this.selectedTxn = txn;
             this.viewModalOpen = true;
         },

         isBankExpanded(id) {
             return !!this.expandedBanks[id];
         },

         toggleBank(id) {
             this.expandedBanks = {
                 ...this.expandedBanks,
                 [id]: !this.expandedBanks[id]
             };
         },

         getBankTransactions(bankId) {
             let list = this.bankTransactions[bankId] || [];
             const q = (this.customerSearch[bankId] || '').trim().toLowerCase();

             if (q) {
                 list = list.filter(t => 
                     (t.customer_name && t.customer_name.toLowerCase().includes(q)) ||
                     (t.narration && t.narration.toLowerCase().includes(q)) ||
                     (t.voucher_no && t.voucher_no.toLowerCase().includes(q)) ||
                     (t.remarks && t.remarks.toLowerCase().includes(q)) ||
                     (t.payment_mode && t.payment_mode.toLowerCase().includes(q)) ||
                     (t.bank_ref_no && t.bank_ref_no.toLowerCase().includes(q)) ||
                     (t.cheque_no && t.cheque_no.toLowerCase().includes(q))
                 );
             }
             return list;
         }
     }">

    {{-- Top Header --}}
    <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#a38c29]/20 to-[#a38c29]/5 text-[#8a7522] flex items-center justify-center text-xl shrink-0 shadow-2xs border border-[#a38c29]/30">
                <svg class="w-6 h-6 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-lg font-black text-slate-900 tracking-tight">Bank Accounts & Treasury Management</h1>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 border border-emerald-200">Real-Time Balances</span>
                </div>
                <p class="text-xs text-slate-500 font-medium mt-0.5">Track company bank balances, monitor cleared and pending cheques, and inspect transaction statements for each account.</p>
            </div>
        </div>

        <div x-show="isLoading" x-cloak style="display: none;" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-amber-50 border border-amber-200 text-[#8a7522] text-xs font-bold">
            <svg class="animate-spin w-3.5 h-3.5 text-[#a38c29]" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <span>Updating...</span>
        </div>
    </div>

    {{-- Unit Master-Style Horizontal Filter Bar (No Page Reload / No URL Change) --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
            {{-- Project Dropdown --}}
            <div class="relative min-w-0" @click.outside="projectDropdownOpen = false">
                <button type="button"
                        @click="projectDropdownOpen = !projectDropdownOpen; contractorDropdownOpen = false; vendorDropdownOpen = false; if (projectDropdownOpen) { $nextTick(() => $refs.treasuryProjSearchInput?.focus()); }"
                        class="erp-dropdown-trigger"
                        :class="projectDropdownOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate flex-1 min-w-0">
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-3"/>
                        </svg>
                        <span class="truncate text-xs font-extrabold text-slate-800"
                              x-text="getSelectedProjectName()">— All Projects —</span>
                    </div>
                    <div class="flex items-center gap-1 shrink-0 ml-1">
                        <template x-if="selectedProjectId">
                            <span @click.stop="selectProject('')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Show All Projects">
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
                     class="erp-dropdown-popover"
                     style="display: none;">
                    <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                        <div class="relative">
                            <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" x-model="projectSearch" x-ref="treasuryProjSearchInput" placeholder="Search project..."
                                   class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                   @keydown.escape="projectDropdownOpen = false">
                            <template x-if="projectSearch">
                                <button type="button" @click="projectSearch = ''; $refs.treasuryProjSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                            </template>
                        </div>
                    </div>

                    <button type="button" @click="selectProject('')"
                            class="w-full px-3.5 py-2 text-left text-xs font-bold text-slate-500 hover:bg-amber-50/50 hover:text-[#8a7522] border-b border-slate-100 flex items-center justify-between transition cursor-pointer"
                            :class="!selectedProjectId ? 'bg-[#a38c29]/10 text-[#8a7522] font-black' : ''">
                        <span>— All Projects —</span>
                        <span class="text-[10px] text-slate-400 font-normal" x-text="'(' + (projectsList ? projectsList.length : 0) + ')'"></span>
                    </button>

                    <div class="overflow-y-auto flex-1 p-1 space-y-0.5 max-h-52">
                        <template x-for="proj in getFilteredProjectsList()" :key="proj.id">
                            <button type="button" @click="selectProject(proj.id)"
                                    class="w-full px-2.5 py-1.5 text-left text-xs rounded-xl transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer font-medium"
                                    :class="String(selectedProjectId) === String(proj.id) ? 'bg-[#a38c29]/15 text-[#8a7522] font-black' : 'hover:bg-slate-50 text-slate-700'">
                                <span class="truncate text-xs" :class="String(selectedProjectId) === String(proj.id) ? 'text-[#8a7522] font-bold' : 'text-slate-800'" x-text="proj.name"></span>
                                <span x-show="proj.is_active" class="text-[9px] px-1.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold shrink-0">Active</span>
                            </button>
                        </template>

                        <div x-show="getFilteredProjectsList().length === 0" class="py-4 text-center text-slate-400 text-xs">
                            No projects found
                        </div>
                    </div>
                </div>
            </div>

            {{-- Contractor Dropdown --}}
            <div class="relative min-w-0" @click.outside="contractorDropdownOpen = false">
                <button type="button"
                        @click="contractorDropdownOpen = !contractorDropdownOpen; projectDropdownOpen = false; vendorDropdownOpen = false; if (contractorDropdownOpen) { $nextTick(() => $refs.treasuryContractorSearchInput?.focus()); }"
                        class="erp-dropdown-trigger"
                        :class="contractorDropdownOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate flex-1 min-w-0">
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span class="truncate text-xs font-extrabold text-slate-800"
                              x-text="getSelectedContractorName()">— All Contractors —</span>
                    </div>
                    <div class="flex items-center gap-1 shrink-0 ml-1">
                        <template x-if="selectedContractorId">
                            <span @click.stop="selectContractor('')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Contractor Filter">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </span>
                        </template>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="contractorDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </button>

                <div x-show="contractorDropdownOpen" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-1"
                     class="erp-dropdown-popover"
                     style="display: none;">
                    <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                        <div class="relative">
                            <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" x-model="contractorSearch" x-ref="treasuryContractorSearchInput" placeholder="Search contractor..."
                                   class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                   @keydown.escape="contractorDropdownOpen = false">
                            <template x-if="contractorSearch">
                                <button type="button" @click="contractorSearch = ''; $refs.treasuryContractorSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                            </template>
                        </div>
                    </div>

                    <button type="button" @click="selectContractor('')"
                            class="w-full px-3.5 py-2 text-left text-xs font-bold text-slate-500 hover:bg-amber-50/50 hover:text-[#8a7522] border-b border-slate-100 flex items-center justify-between transition cursor-pointer"
                            :class="!selectedContractorId ? 'bg-[#a38c29]/10 text-[#8a7522] font-black' : ''">
                        <span>— All Contractors —</span>
                        <span class="text-[10px] text-slate-400 font-normal" x-text="'(' + (contractorsList ? contractorsList.length : 0) + ')'"></span>
                    </button>

                    <div class="overflow-y-auto flex-1 p-1 space-y-0.5 max-h-52">
                        <template x-for="c in getFilteredContractorsList()" :key="c.id">
                            <button type="button" @click="selectContractor(c.id)"
                                    class="w-full px-2.5 py-1.5 text-left text-xs rounded-xl transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer font-medium"
                                    :class="String(selectedContractorId) === String(c.id) ? 'bg-[#a38c29]/15 text-[#8a7522] font-black' : 'hover:bg-slate-50 text-slate-700'">
                                <span class="truncate text-xs" :class="String(selectedContractorId) === String(c.id) ? 'text-[#8a7522] font-bold' : 'text-slate-800'" x-text="c.name"></span>
                            </button>
                        </template>

                        <div x-show="getFilteredContractorsList().length === 0" class="py-4 text-center text-slate-400 text-xs">
                            No contractors found
                        </div>
                    </div>
                </div>
            </div>

            {{-- Vendor Dropdown --}}
            <div class="relative min-w-0" @click.outside="vendorDropdownOpen = false">
                <button type="button"
                        @click="vendorDropdownOpen = !vendorDropdownOpen; projectDropdownOpen = false; contractorDropdownOpen = false; if (vendorDropdownOpen) { $nextTick(() => $refs.treasuryVendorSearchInput?.focus()); }"
                        class="erp-dropdown-trigger"
                        :class="vendorDropdownOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate flex-1 min-w-0">
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <span class="truncate text-xs font-extrabold text-slate-800"
                              x-text="getSelectedVendorName()">— All Vendors —</span>
                    </div>
                    <div class="flex items-center gap-1 shrink-0 ml-1">
                        <template x-if="selectedVendorId">
                            <span @click.stop="selectVendor('')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Vendor Filter">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </span>
                        </template>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="vendorDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </button>

                <div x-show="vendorDropdownOpen" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-1"
                     class="erp-dropdown-popover"
                     style="display: none;">
                    <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                        <div class="relative">
                            <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text" x-model="vendorSearch" x-ref="treasuryVendorSearchInput" placeholder="Search vendor..."
                                   class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                   @keydown.escape="vendorDropdownOpen = false">
                            <template x-if="vendorSearch">
                                <button type="button" @click="vendorSearch = ''; $refs.treasuryVendorSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                            </template>
                        </div>
                    </div>

                    <button type="button" @click="selectVendor('')"
                            class="w-full px-3.5 py-2 text-left text-xs font-bold text-slate-500 hover:bg-amber-50/50 hover:text-[#8a7522] border-b border-slate-100 flex items-center justify-between transition cursor-pointer"
                            :class="!selectedVendorId ? 'bg-[#a38c29]/10 text-[#8a7522] font-black' : ''">
                        <span>— All Vendors —</span>
                        <span class="text-[10px] text-slate-400 font-normal" x-text="'(' + (vendorsList ? vendorsList.length : 0) + ')'"></span>
                    </button>

                    <div class="overflow-y-auto flex-1 p-1 space-y-0.5 max-h-52">
                        <template x-for="v in getFilteredVendorsList()" :key="v.id">
                            <button type="button" @click="selectVendor(v.id)"
                                    class="w-full px-2.5 py-1.5 text-left text-xs rounded-xl transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer font-medium"
                                    :class="String(selectedVendorId) === String(v.id) ? 'bg-[#a38c29]/15 text-[#8a7522] font-black' : 'hover:bg-slate-50 text-slate-700'">
                                <span class="truncate text-xs" :class="String(selectedVendorId) === String(v.id) ? 'text-[#8a7522] font-bold' : 'text-slate-800'" x-text="v.name"></span>
                            </button>
                        </template>

                        <div x-show="getFilteredVendorsList().length === 0" class="py-4 text-center text-slate-400 text-xs">
                            No vendors found
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Reset Filters Button (Matching Unit Master) --}}
        <button type="button" @click="resetFilters()"
                class="inline-flex items-center justify-center gap-2 rounded-xl theme-btn px-5 h-[38px] text-xs font-extrabold uppercase tracking-wider group active:scale-95 shrink-0">
            <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            <span>Reset Filters</span>
        </button>
    </div>

    {{-- Flash Success Alert Banner --}}
    @if(session('success'))
        <div class="p-4 bg-emerald-50/90 border-2 border-emerald-300 rounded-2xl text-emerald-950 shadow-sm flex items-center justify-between gap-3 animate-fade-in">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <div>
                    <h4 class="text-xs font-black uppercase tracking-wider text-emerald-900">Realization Successful</h4>
                    <p class="text-xs font-bold text-emerald-800 mt-0.5">{{ session('success') }}</p>
                </div>
            </div>
            <a href="{{ route('cheque-realization.queue') }}" class="px-3.5 py-1.5 bg-white text-emerald-800 border border-emerald-300 hover:bg-emerald-100 rounded-xl text-xs font-black transition shrink-0">
                Process Next Cheque →
            </a>
        </div>
    @endif

    {{-- ── TOP EXECUTIVE KPI SUMMARY CARDS GRID ── --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        {{-- Card 1: Total Realized Collections --}}
        <a :href="'{{ route('cheque-realization.realized') }}' + (selectedProjectId ? ('?project_id=' + encodeURIComponent(selectedProjectId)) : '')"
           class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-indigo-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-indigo-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(99,102,241,0.15)] cursor-pointer block">
            <div class="flex flex-wrap items-start justify-between gap-2 mb-4 relative z-10">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-600 border border-indigo-100/60 transition-all duration-300 group-hover:bg-indigo-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Total Realized</span>
                </div>
                <span class="text-[9px] text-indigo-700 font-bold bg-indigo-50 px-2 py-0.5 rounded-md border border-indigo-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-indigo-300 group-hover:bg-indigo-100/60"
                      x-text="(stats.totalRealizedCount || 0) + ' Cleared'">
                    {{ $totalRealizedCount ?? 0 }} Cleared
                </span>
            </div>
            <div class="relative z-10 mt-1" :title="'Gross Realized: ' + formatMoney(stats.grossRealizedAmount) + ' - Refund Paid: ' + formatMoney(stats.totalRefundsPaid)">
                <span id="treasuryTotalRealizedAmt"
                      class="text-2xl font-black text-indigo-600 font-mono tracking-tight block group-hover:text-indigo-700 transition-colors duration-300"
                      x-text="formatMoney(stats.totalRealizedAmount)">
                    ₹{{ number_format($totalRealizedAmount ?? 0, 2) }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">
                    <span x-text="'Today: +' + formatMoney(stats.todayRealizedAmount) + ' (' + (stats.todayRealizedCount || 0) + ' receipts)'">Today: +₹{{ number_format($todayRealizedAmount ?? 0, 2) }} ({{ $todayRealizedCount }} receipts)</span>
                    <span x-show="Number(stats.totalRefundsPaid || 0) > 0" x-cloak class="text-rose-600 font-semibold block sm:inline mt-0.5 sm:mt-0"
                          x-text="'(After ' + formatMoney(stats.totalRefundsPaid) + ' Refund Deducted)'"></span>
                </p>
            </div>
        </a>

        {{-- Card 2: Total Bank Debits --}}
        <a :href="'{{ route('treasury.report') }}?flow_type=outflow&project_id=' + encodeURIComponent(selectedProjectId ? selectedProjectId : 'all')"
           class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-rose-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-rose-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(244,63,94,0.15)] cursor-pointer block">
            <div class="flex flex-wrap items-start justify-between gap-2 mb-4 relative z-10">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 border border-rose-100/60 transition-all duration-300 group-hover:bg-rose-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Total Bank Debits</span>
                </div>
                <span class="text-[9px] text-rose-700 font-bold bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-rose-300 group-hover:bg-rose-100/60"
                      x-text="(stats.totalDebitCount || 0) + ' Debits'">
                    {{ $totalDebitCount ?? 0 }} Debits
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span id="treasuryTotalDebitsAmt"
                      class="text-2xl font-black text-rose-600 font-mono tracking-tight block group-hover:text-rose-700 transition-colors duration-300"
                      x-text="formatMoney(stats.totalDebitAmount)">
                    ₹{{ number_format($totalDebitAmount ?? 0, 2) }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium"
                   x-text="Number(stats.todayDebitAmount || 0) > 0 ? ('Today: -' + formatMoney(stats.todayDebitAmount) + ' (' + (stats.todayDebitCount || 0) + ' payments)') : 'Total payments & withdrawals across accounts'">
                    Total payments &amp; withdrawals across accounts
                </p>
            </div>
        </a>

        {{-- Card 3: Pending Cheques --}}
        <a :href="'{{ route('cheque-realization.queue') }}' + (selectedProjectId ? ('?project_id=' + encodeURIComponent(selectedProjectId)) : '')"
           class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-amber-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-amber-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(245,158,11,0.15)] cursor-pointer block">
            <div class="flex flex-wrap items-start justify-between gap-2 mb-4 relative z-10">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-amber-50 flex items-center justify-center text-amber-600 border border-amber-100/60 transition-all duration-300 group-hover:bg-amber-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Pending Cheques</span>
                </div>
                <span class="text-[9px] text-amber-700 font-bold bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-amber-300 group-hover:bg-amber-100/60"
                      x-text="(stats.totalPendingCount || 0) + ' Pending'">
                    {{ $totalPendingCount ?? 0 }} Pending
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span id="treasuryTotalPendingAmt"
                      class="text-2xl font-black text-amber-600 font-mono tracking-tight block group-hover:text-amber-700 transition-colors duration-300"
                      x-text="formatMoney(stats.totalPendingAmount)">
                    ₹{{ number_format($totalPendingAmount ?? 0, 2) }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Awaiting deposit &amp; bank realization</p>
            </div>
        </a>

        {{-- Card 4: Total Bank Balance --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#a38c29]/50 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(163,140,41,0.15)] cursor-default">
            <div class="flex flex-wrap items-start justify-between gap-2 mb-4 relative z-10">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] border border-[#a38c29]/20 transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Total Bank Balance</span>
                </div>
                <span class="text-[9px] text-slate-600 font-bold bg-slate-50 px-2 py-0.5 rounded-md border border-slate-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-[#a38c29]/50 group-hover:text-[#a38c29] group-hover:bg-[#a38c29]/5"
                      x-text="(stats.displayAccountsCount || 0) + ((stats.displayAccountsCount || 0) === 1 ? ' Account' : ' Accounts')">
                    {{ $displayAccountsCount ?? $bankAccounts->count() }} {{ ($displayAccountsCount ?? $bankAccounts->count()) === 1 ? 'Account' : 'Accounts' }}
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span id="treasuryTotalBankBalanceAmt"
                      class="text-2xl font-black text-slate-900 font-mono tracking-tight block group-hover:text-[#a38c29] transition-colors duration-300"
                      x-text="formatMoney(stats.totalBalance)">
                    {{ ($totalBalance < 0 ? '-' : '') }}₹{{ number_format(abs($totalBalance), 2) }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium"
                   x-text="stats.selectedProjectId ? 'Project Net Balance (Inflows − Debits)' : 'Across all registered company accounts'">
                    Across all registered company accounts
                </p>
            </div>
        </div>
    </div>

    {{-- Bank Accounts Directory Section --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-[#a38c29]/15 text-[#8a7522] border border-[#a38c29]/30 flex items-center justify-center">
                    <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-900">Company Bank Accounts Directory</h3>
                    <p class="text-[11px] text-slate-500 font-medium">Click on the eye icon to expand and inspect transaction statements for each bank account.</p>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-xs text-left border-collapse table-auto">
                <thead class="erp-table-header text-white uppercase text-[11px] font-extrabold tracking-wider sticky top-0 z-10" style="font-size: 11px;">
                    <tr class="erp-table-header border-b border-slate-700 text-left">
                        <th class="px-5 py-3.5 erp-table-header border-r border-slate-600 text-center w-12 whitespace-nowrap">#</th>
                        <th class="px-5 py-3.5 erp-table-header border-r border-slate-600 whitespace-nowrap">Bank / Account Details</th>
                        <th class="px-5 py-3.5 erp-table-header border-r border-slate-600 whitespace-nowrap">Account Number</th>
                        <th class="px-5 py-3.5 erp-table-header border-r border-slate-600 whitespace-nowrap">IFSC & Branch</th>
                        <th class="px-5 py-3.5 erp-table-header border-r border-slate-600 text-center whitespace-nowrap">Realized Instruments</th>
                        <th class="px-5 py-3.5 erp-table-header border-r border-slate-600 text-center whitespace-nowrap">Pending Cheques</th>
                        <th class="px-5 py-3.5 erp-table-header text-right whitespace-nowrap">Current Balance (₹)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($bankAccounts as $index => $account)
                    <tr class="hover:bg-amber-50/40 transition-colors cursor-pointer"
                        :class="isBankExpanded({{ $account->id }}) ? 'bg-amber-50/50 font-semibold ring-1 ring-inset ring-[#a38c29]/30' : ''"
                        @click="toggleBank({{ $account->id }})">
                        <td class="px-5 py-4 text-center font-bold text-slate-400 text-xs" style="font-size: 13px;">{{ $index + 1 }}</td>
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 shrink-0 rounded-xl bg-[#a38c29] text-white flex items-center justify-center font-black text-xs shadow-sm" style="font-size: 13px;">
                                    {{ substr($account->bank_name, 0, 2) }}
                                </div>
                                <div class="flex flex-col gap-1 items-start">
                                    <div class="font-black text-sm text-slate-900 flex items-center gap-1.5 leading-tight" style="font-size: 14px;">
                                        <span>{{ $account->bank_name }}</span>
                                        @if($account->is_default)
                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-[#a38c29]/15 text-[#8a7522] border border-[#a38c29]/30 tracking-widest" style="font-size: 9px;">Primary</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-500 font-medium leading-tight mb-0.5" style="font-size: 12px;">{{ $account->account_name ?: 'Company Account' }} ({{ $account->account_type ?? 'Current' }})</div>
                                    
                                    <button type="button" @click.stop="toggleBank({{ $account->id }})"
                                            class="px-2.5 py-0.5 bg-[#a38c29]/15 hover:bg-[#a38c29]/30 text-[#7a681d] rounded font-black text-[11px] cursor-pointer inline-flex items-center gap-1 transition shadow-2xs border border-[#a38c29]/40 mt-0.5"
                                            style="font-size: 11px;"
                                            title="Toggle Transaction Statement">
                                        <span x-text="isBankExpanded({{ $account->id }}) ? '▲ Hide Statement' : '▼ ' + getBankTransactions({{ $account->id }}).length + ' Transactions'"></span>
                                    </button>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4 font-mono text-sm text-slate-700 font-bold tracking-wider align-middle" style="font-size: 14px;">
                            {{ $account->account_number ?: '—' }}
                        </td>
                        <td class="px-5 py-4 align-middle">
                            <div class="font-mono text-slate-800 font-bold text-xs" style="font-size: 13px;">{{ $account->ifsc_code ?: '—' }}</div>
                            <div class="text-xs text-slate-400" style="font-size: 12px;">{{ $account->branch_name ?: 'Main Branch' }}</div>
                        </td>
                        <td class="px-5 py-4 text-center align-middle">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-mono font-bold text-xs"
                                  style="font-size: 13px;"
                                  :title="Number(getAcctMetric({{ $account->id }}).refund_sum || 0) > 0 ? ('Gross Realized: ' + formatMoney(getAcctMetric({{ $account->id }}).gross_realized_sum) + ' - Refund Paid: ' + formatMoney(getAcctMetric({{ $account->id }}).refund_sum)) : ''"
                                  x-text="getAcctMetric({{ $account->id }}).realized_count + ' (' + formatMoney(getAcctMetric({{ $account->id }}).realized_sum) + ')'">
                                {{ $account->realized_count }} (₹{{ number_format($account->realized_sum, 2) }})
                            </span>
                            <div x-show="Number(getAcctMetric({{ $account->id }}).refund_sum || 0) > 0"
                                 x-cloak
                                 class="text-[10px] text-rose-600 font-semibold mt-0.5 whitespace-nowrap"
                                 style="font-size: 11px;"
                                 x-text="'(-' + formatMoney(getAcctMetric({{ $account->id }}).refund_sum) + ' Refund)'">
                            </div>
                        </td>
                        <td class="px-5 py-4 text-center align-middle">
                            <template x-if="Number(getAcctMetric({{ $account->id }}).pending_count || 0) > 0">
                                <a :href="'{{ route('cheque-realization.queue', ['bank_account_id' => $account->id]) }}&project_id=' + encodeURIComponent(selectedProjectId ? selectedProjectId : 'all')" 
                                   @click.stop
                                   style="font-size: 13px;"
                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 font-mono font-bold text-xs hover:bg-amber-100 transition">
                                    <span x-text="'⏳ ' + getAcctMetric({{ $account->id }}).pending_count"></span>
                                    <span class="text-amber-600 font-normal" x-text="'(' + Number(getAcctMetric({{ $account->id }}).pending_sum || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ')'"></span>
                                </a>
                            </template>
                            <template x-if="Number(getAcctMetric({{ $account->id }}).pending_count || 0) === 0">
                                <span class="text-slate-400 font-mono text-xs" style="font-size: 13px;">0</span>
                            </template>
                        </td>
                        @php $dispBal = (float) ($account->display_balance ?? $account->current_balance); @endphp
                        <td class="px-5 py-4 text-right font-mono font-black text-base text-[#8a7522] align-middle"
                            style="font-size: 15px;"
                            x-text="formatMoney(getAcctMetric({{ $account->id }}).display_balance)">
                            {{ ($dispBal < 0 ? '-' : '') }}₹{{ number_format(abs($dispBal), 2) }}
                        </td>
                    </tr>

                    {{-- Expanded Bank Transaction Statement Accordion Row --}}
                    <tr x-show="isBankExpanded({{ $account->id }})" x-cloak class="bg-slate-50/60" style="font-size: 11px;">
                        <td colspan="7" class="p-0 border-b border-slate-200">
                            <div class="bg-slate-50/80 p-3.5 sm:p-4 shadow-[inset_0_4px_6px_-4px_rgba(0,0,0,0.05)] border-l-4 border-[#a38c29] rounded-r-xl">
                                
                                {{-- Statement Header Bar (Clean Light Card Header) --}}
                                <div class="px-4 py-2.5 bg-white border-b border-slate-200/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 rounded-t-xl shadow-xs">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-7 h-7 rounded-lg bg-[#a38c29]/10 text-[#a38c29] border border-[#a38c29]/20 flex items-center justify-center shrink-0">
                                            <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h4 class="text-[11px] font-black tracking-widest text-slate-800 uppercase" style="font-size: 11px;">Transaction Statement</h4>
                                                @if($account->is_default)
                                                    <span class="px-1.5 py-0.5 rounded text-[8px] font-black uppercase bg-[#a38c29]/15 text-[#8a7522] border border-[#a38c29]/30" style="font-size: 8px;">Primary</span>
                                                @endif
                                            </div>
                                            <div class="text-[10px] text-slate-500 font-mono flex flex-wrap items-center gap-x-3 gap-y-0.5 mt-0.5" style="font-size: 10px;">
                                                <span>A/C No: <strong class="text-slate-800 font-bold">{{ $account->account_number ?: '—' }}</strong></span>
                                                <span>IFSC: <strong class="text-slate-800 font-bold">{{ $account->ifsc_code ?: '—' }}</strong></span>
                                                <span>Type: <strong class="text-slate-800 font-bold">{{ $account->account_type ?? 'Current' }}</strong></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2.5">
                                        <div class="bg-slate-50 px-3 py-1 rounded-lg border border-slate-200/80 text-right">
                                            <span class="text-[8px] text-slate-400 uppercase tracking-widest block font-extrabold"
                                                  style="font-size: 8px;"
                                                  x-text="stats.selectedProjectId ? 'Project Balance' : 'Ledger Balance'">{{ $selectedProjectId !== '' ? 'Project Balance' : 'Ledger Balance' }}</span>
                                            <span class="text-[11px] font-black text-emerald-600 font-mono"
                                                  style="font-size: 11px;"
                                                  x-text="formatMoney(getAcctMetric({{ $account->id }}).display_balance)">{{ ($dispBal < 0 ? '-' : '') }}₹{{ number_format(abs($dispBal), 2) }}</span>
                                        </div>
                                        <button type="button" 
                                                @click="toggleBank({{ $account->id }})"
                                                class="w-6 h-6 rounded-lg bg-white hover:bg-slate-100 text-slate-400 hover:text-slate-700 border border-slate-200 flex items-center justify-center transition text-xs font-bold shadow-2xs"
                                                title="Close Statement">
                                            ✕
                                        </button>
                                    </div>
                                </div>

                                {{-- Statement Filter / Search by Customer (No Page Reload) --}}
                                <div class="px-4 py-2 bg-white border-b border-slate-200/60 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 shadow-xs">
                                    <div class="flex flex-wrap items-center gap-1.5 text-[10px]" style="font-size: 9px;">
                                        <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200" x-text="getBankTransactions({{ $account->id }}).length + ' Entries'"></span>
                                        <span x-show="Number(getAcctMetric({{ $account->id }}).realized_count || 0) > 0"
                                              x-cloak
                                              class="px-2 py-0.5 rounded text-[9px] bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold tracking-wider uppercase"
                                              x-text="'Realized: ' + formatMoney(getAcctMetric({{ $account->id }}).realized_sum)">
                                        </span>
                                        <span x-show="Number(getAcctMetric({{ $account->id }}).debit_sum || 0) > 0"
                                              x-cloak
                                              class="px-2 py-0.5 rounded text-[9px] bg-rose-50 text-rose-800 border border-rose-200 font-bold tracking-wider uppercase"
                                              x-text="'Debits: ' + formatMoney(getAcctMetric({{ $account->id }}).debit_sum)">
                                        </span>
                                        <span x-show="customerSearch[{{ $account->id }}]" 
                                              class="px-2 py-0.5 rounded text-[9px] bg-amber-50 text-[#8a7522] border border-amber-200 font-bold tracking-wider uppercase">
                                            Filtered
                                        </span>
                                    </div>

                                    {{-- Statement Search Control (Client-Side / No Reload) --}}
                                    <div class="flex items-center gap-2">
                                        {{-- Search Input --}}
                                        <div class="relative w-full sm:w-60">
                                            <svg class="w-3 h-3 absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                            </svg>
                                            <input type="text"
                                                   x-model="customerSearch[{{ $account->id }}]"
                                                   placeholder="Search by loan, customer, narration..."
                                                   style="font-size: 11px;"
                                                   class="w-full pl-7 pr-6 py-1 bg-slate-50 border border-slate-200 focus:border-[#a38c29] focus:bg-white focus:ring-1 focus:ring-[#a38c29]/10 rounded-lg text-[11px] focus:outline-none transition placeholder:text-slate-400 font-medium">
                                            <button type="button" 
                                                    x-show="customerSearch[{{ $account->id }}]" 
                                                    @click="customerSearch[{{ $account->id }}] = ''" 
                                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-[10px] font-bold"
                                                    title="Clear search">✕</button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Statement Table --}}
                                <div class="overflow-x-auto custom-scrollbar bg-white rounded-b-xl border-x border-b border-slate-200/60 shadow-xs">
                                    <table class="w-full text-[10px] text-left border-collapse table-auto" style="font-size: 10.5px;">
                                        <thead class="text-black uppercase text-[9px] font-extrabold tracking-wider sticky top-0 z-10 border-b border-slate-200" style="font-size: 9px; background-color: #E9F2FB; color: #000000;">
                                            <tr class="border-b border-slate-200 text-left text-black">
                                                <th class="px-3 py-2 border-r border-slate-200 text-center w-10 whitespace-nowrap text-black">#</th>
                                                <th class="px-3 py-2 border-r border-slate-200 w-24 whitespace-nowrap text-black">Date</th>
                                                <th class="px-3 py-2 border-r border-slate-200 w-36 whitespace-nowrap text-black">Voucher / Ref No.</th>
                                                <th class="px-3 py-2 border-r border-slate-200 whitespace-nowrap text-black">Particulars / Customer</th>
                                                <th class="px-3 py-2 border-r border-slate-200 w-40 whitespace-nowrap text-black">Instrument</th>
                                                <th class="px-3 py-2 border-r border-slate-200 text-center w-20 whitespace-nowrap text-black">Type</th>
                                                <th class="px-3 py-2 border-r border-slate-200 text-right w-28 whitespace-nowrap text-black">Credit (₹)</th>
                                                <th class="px-3 py-2 border-r border-slate-200 text-right w-28 whitespace-nowrap text-black">Debit (₹)</th>
                                                <th class="px-3 py-2 text-right w-32 whitespace-nowrap text-black">Balance (₹)</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100/80 bg-white" style="font-size: 10.5px;">
                                            <template x-for="(txn, txnIdx) in getBankTransactions({{ $account->id }})" :key="txn.id">
                                                <tr class="hover:bg-amber-50/40 transition-colors cursor-pointer" @click="selectTxn(txn)">
                                                    <td class="px-3 py-2 text-center text-slate-400 font-bold font-mono text-[10px]" style="font-size: 10px;" x-text="txnIdx + 1"></td>
                                                    <td class="px-3 py-2 font-mono text-slate-600 font-semibold text-[10px] whitespace-nowrap" style="font-size: 10px;" x-text="txn.date"></td>
                                                    <td class="px-3 py-2">
                                                        <span class="font-bold text-indigo-700 font-mono text-[10px] block leading-tight" style="font-size: 10.5px;" x-text="txn.voucher_no"></span>
                                                        <div class="text-[9px] text-[#8a7522] font-mono font-medium mt-0.5 inline-flex items-center gap-1" style="font-size: 9px;" x-show="txn.bank_ref_no && txn.bank_ref_no !== '—'">
                                                            <span class="text-slate-400">Ref:</span>
                                                            <span class="bg-amber-50 px-1 py-0.2 rounded border border-amber-200" x-text="txn.bank_ref_no"></span>
                                                        </div>
                                                    </td>
                                                    <td class="px-3 py-2">
                                                        <div class="font-bold text-[10px] text-slate-900 leading-snug" style="font-size: 10.5px;" x-text="txn.customer_name"></div>
                                                        <div class="text-[9px] text-slate-500 font-medium mt-0.5 truncate max-w-sm" style="font-size: 9.5px;" x-show="txn.remarks" x-text="txn.remarks"></div>
                                                    </td>
                                                    <td class="px-3 py-2">
                                                        <div class="flex items-center flex-wrap gap-1">
                                                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-slate-100 text-slate-700 border border-slate-200 shadow-2xs" style="font-size: 8.5px;" x-text="txn.payment_mode"></span>
                                                            <span class="font-mono text-slate-700 font-bold text-[9px] bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200 shadow-2xs" style="font-size: 9px;" x-show="txn.cheque_no && txn.cheque_no !== '—'" x-text="'#' + txn.cheque_no"></span>
                                                        </div>
                                                        <div class="text-[9px] text-slate-400 font-medium mt-0.5" style="font-size: 9px;" x-show="txn.drawee_bank && txn.drawee_bank !== '—'" x-text="'Drawee: ' + txn.drawee_bank"></div>
                                                    </td>
                                                    <td class="px-3 py-2 text-center whitespace-nowrap">
                                                        <span :class="txn.type === 'Debit' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
                                                              style="font-size: 8.5px;"
                                                              class="inline-flex items-center px-2 py-0.5 rounded-full text-[8px] font-black uppercase tracking-wider border shadow-2xs">
                                                            <span x-text="txn.type === 'Debit' ? '▼ Debit' : '▲ Credit'"></span>
                                                        </span>
                                                    </td>
                                                    <td class="px-3 py-2 text-right font-mono font-bold text-emerald-700 text-[10px] whitespace-nowrap" style="font-size: 10.5px;">
                                                        <span x-show="txn.type !== 'Debit'" x-text="'₹' + (Number(txn.amount) || 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span>
                                                        <span x-show="txn.type === 'Debit'" class="text-slate-300 font-normal">—</span>
                                                    </td>
                                                    <td class="px-3 py-2 text-right font-mono font-bold text-rose-600 text-[10px] whitespace-nowrap" style="font-size: 10.5px;">
                                                        <span x-show="txn.type === 'Debit'" x-text="'₹' + (Number(txn.amount) || 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span>
                                                        <span x-show="txn.type !== 'Debit'" class="text-slate-300 font-normal">—</span>
                                                    </td>
                                                    <td class="px-3 py-2 text-right font-mono font-black text-slate-900 text-[10px] whitespace-nowrap"
                                                        style="font-size: 10.5px;"
                                                        x-text="'₹' + (Number(txn.balance) || 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})">
                                                    </td>
                                                </tr>
                                            </template>
                                            <tr x-show="getBankTransactions({{ $account->id }}).length === 0">
                                                <td colspan="9" class="px-5 py-10 text-center text-slate-400 italic font-medium bg-slate-50/50">
                                                    <div class="flex flex-col items-center justify-center gap-1.5">
                                                        <svg class="w-6 h-6 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                        </svg>
                                                        <span>No transaction statement records found matching the search criteria.</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-slate-400 italic font-medium">No company bank accounts configured in the system.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- TRANSACTION VIEW MODAL -->
    <div x-cloak x-show="viewModalOpen" class="fixed inset-0 !m-0 top-0 left-0 right-0 bottom-0 z-[100] overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 print:hidden"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 backdrop-blur-none"
         x-transition:enter-end="opacity-100 backdrop-blur-xs"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 backdrop-blur-xs"
         x-transition:leave-end="opacity-0 backdrop-blur-none">
        
        <div class="relative w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden transform transition-all border-0 ring-0 outline-none flex flex-col max-h-[90vh] my-auto bg-slate-50" 
             @click.away="viewModalOpen = false"
             x-show="viewModalOpen"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-8 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-8 scale-95">
            
            <!-- Header -->
            <div class="relative overflow-hidden rounded-t-2xl bg-gradient-to-br from-slate-900 to-slate-800 px-5 sm:px-6 py-3.5 sm:py-4 flex-shrink-0 border-b border-[#a38c29]/20">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-bold uppercase tracking-widest mb-0.5">
                            Transaction Record
                        </p>
                        <h2 class="text-base sm:text-lg font-extrabold text-white tracking-tight flex items-center gap-2">
                            <span x-text="selectedTxn?.voucher_no || 'N/A'"></span>
                            <span x-show="selectedTxn?.type === 'Credit'" class="px-2 py-0.5 rounded-md text-[9px] font-black bg-emerald-500/20 text-emerald-400 uppercase border border-emerald-500/30 tracking-wider">Credit Inflow</span>
                            <span x-show="selectedTxn?.type === 'Debit'" class="px-2 py-0.5 rounded-md text-[9px] font-black bg-rose-500/20 text-rose-400 uppercase border border-rose-500/30 tracking-wider">Debit Outflow</span>
                        </h2>
                    </div>
                    <button type="button" @click="viewModalOpen = false" class="text-slate-400 hover:text-white transition cursor-pointer p-1 rounded-lg hover:bg-white/10">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <!-- Body -->
            <div class="p-4 sm:p-5 flex flex-col gap-3 overflow-y-auto custom-scrollbar flex-1 bg-white">
                
                <!-- General Information Card -->
                <div class="border border-slate-200/90 rounded-xl overflow-hidden shadow-2xs">
                    <div class="bg-slate-50 px-3.5 py-2.5 border-b border-slate-200/80">
                        <span class="text-[10px] font-extrabold text-slate-600 uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5m3 0h1m-1-4h.01M9 16h.01M9 12h.01M13 12h.01M13 16h.01M17 12h.01M17 16h.01"/></svg>
                            Entity & Transaction Details
                        </span>
                    </div>
                    <div class="p-3.5 bg-white grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-4">
                        <div>
                            <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Customer / Payee</span>
                            <span class="text-xs sm:text-sm font-black text-slate-900 block" x-text="selectedTxn?.customer_name"></span>
                            <span class="text-[10px] text-slate-500 font-medium" x-show="selectedTxn?.customer_phone" x-text="selectedTxn?.customer_phone"></span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Transaction Date</span>
                            <span class="text-xs font-mono font-bold text-slate-800 block" x-text="selectedTxn?.datetime_formatted || selectedTxn?.date"></span>
                        </div>
                        <div class="sm:col-span-2 border-t border-slate-100 pt-3">
                            <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Narration / Particulars</span>
                            <span class="text-xs font-medium text-slate-700 leading-relaxed block" x-text="selectedTxn?.narration"></span>
                        </div>
                        <div class="sm:col-span-2" x-show="selectedTxn?.remarks">
                            <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-0.5">Remarks / Bank Return Memo</span>
                            <span class="text-xs font-medium text-slate-500 leading-relaxed block italic" x-text="selectedTxn?.remarks"></span>
                        </div>
                    </div>
                </div>

                <!-- Instrument Details -->
                <div class="border border-[#a38c29]/30 rounded-xl overflow-hidden shadow-2xs mt-2">
                    <div class="bg-amber-50/50 px-3.5 py-2.5 flex items-center justify-between border-b border-[#a38c29]/20">
                        <span class="text-[10px] font-extrabold text-[#8a7522] uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                            Instrument & Clearing Details
                        </span>
                    </div>
                    <div class="p-3 bg-white grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="border border-slate-200/90 rounded-lg p-2.5 bg-slate-50/30">
                            <div class="flex justify-between items-center mb-1.5">
                                <span class="text-[10px] font-semibold text-slate-500">Payment Mode:</span>
                                <span class="text-xs font-bold text-slate-800" x-text="selectedTxn?.payment_mode"></span>
                            </div>
                            <div class="flex justify-between items-center mb-1.5">
                                <span class="text-[10px] font-semibold text-slate-500">Reference / Cheque:</span>
                                <span class="text-[11px] font-mono font-bold text-indigo-700" x-text="selectedTxn?.cheque_no"></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-[10px] font-semibold text-slate-500">Bank Reference No:</span>
                                <span class="text-[11px] font-mono font-bold text-slate-800" x-text="selectedTxn?.bank_ref_no"></span>
                            </div>
                        </div>

                        <div class="border border-[#a38c29]/20 rounded-lg p-2.5 bg-[#faf8f0] flex flex-col justify-center">
                            <div class="flex justify-between items-center mb-1.5">
                                <span class="text-[10px] font-semibold text-slate-600">Company Bank:</span>
                                <span class="text-[11px] font-bold text-slate-800" x-text="selectedTxn?.bank_name"></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-[10px] font-semibold text-slate-600">Drawee Bank:</span>
                                <span class="text-[11px] font-bold text-slate-800" x-text="selectedTxn?.drawee_bank"></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Realized Amount -->
                    <div class="bg-slate-50 px-3.5 py-3 border-t border-slate-200 flex justify-between items-center">
                        <span class="text-[10px] font-black text-slate-600 uppercase tracking-widest shrink-0">Transaction Value</span>
                        <div class="flex items-center justify-end gap-2 shrink-0">
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider border shrink-0 bg-white" :class="selectedTxn?.type === 'Credit' ? 'text-emerald-700 border-emerald-200' : 'text-rose-700 border-rose-200'" x-text="selectedTxn?.type"></span>
                            <div class="text-sm sm:text-base font-mono font-black whitespace-nowrap" :class="selectedTxn?.type === 'Credit' ? 'text-emerald-700' : 'text-rose-700'" x-text="'₹ ' + Number(selectedTxn?.amount || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})"></div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Footer -->
            <div class="px-6 sm:px-8 py-4 bg-white border-t border-slate-200/80 flex items-center justify-end shrink-0">
                <button type="button" @click="viewModalOpen = false" class="px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold tracking-wider uppercase rounded-xl transition shadow-lg shadow-slate-900/20 active:scale-95">
                    Close
                </button>
            </div>
        </div>
    </div>

</div>

</x-erp-layout>
