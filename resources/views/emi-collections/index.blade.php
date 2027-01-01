<x-erp-layout title="EMI Collections" headerTitle="EMI Collections Directory">

<div class="max-w-[1800px] mx-auto space-y-4" x-data="emiApp()" x-init="init()">



    {{-- Top Stats Cards with Animated Hover Effects --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        {{-- Card 1: Total Contract Value --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#a38c29]/50 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(163,140,41,0.15)] cursor-pointer">
            <div class="flex flex-wrap xl:flex-nowrap items-start xl:items-center justify-between gap-2 mb-4 relative z-10">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] border border-[#a38c29]/20 transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Total Contract Value</span>
                </div>
                <span class="text-[9px] text-slate-600 font-bold bg-slate-50 px-2 py-0.5 rounded-md border border-slate-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-[#a38c29]/50 group-hover:text-[#a38c29] group-hover:bg-[#a38c29]/5">
                    {{ $totalSales }} Accounts
                </span>
            </div>
            
            <div class="relative z-10 mt-2">
                <span class="text-2xl font-black text-slate-900 font-mono tracking-tight block group-hover:text-[#a38c29] transition-colors duration-300"><span class="inline-block cursor-help" data-amt-words="{{ (float)$totalContractValue }}">₹{{ number_format($totalContractValue, 2) }}</span></span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Total sales value committed across active units</p>
            </div>
        </div>

        {{-- Card 2: Total Collected / Paid --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-emerald-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(16,185,129,0.15)] cursor-pointer">
            <div class="flex flex-wrap xl:flex-nowrap items-start xl:items-center justify-between gap-2 mb-4 relative z-10">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100/60 transition-all duration-300 group-hover:bg-emerald-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Total Collected</span>
                </div>
                <span class="text-[9px] text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-emerald-300 group-hover:bg-emerald-100/60">
                    {{ number_format($totalContractValue > 0 ? ($totalPaidSales / $totalContractValue) * 100 : 0, 1) }}% Realized
                </span>
            </div>
            
            <div class="relative z-10 mt-2">
                <span class="text-2xl font-black text-emerald-600 font-mono tracking-tight block group-hover:text-emerald-700 transition-colors duration-300"><span class="inline-block cursor-help" data-amt-words="{{ (float)$totalPaidSales }}">₹{{ number_format($totalPaidSales, 2) }}</span></span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Realized Collections
                    @if($totalRefundsPaid > 0)
                        <span class="text-rose-400">(After <span class="inline-block cursor-help" data-amt-words="{{ (float)$totalRefundsPaid }}">₹{{ number_format($totalRefundsPaid, 2) }}</span> Refund Deducted)</span>
                    @endif
                </p>
            </div>
        </div>

        {{-- Card 3: Total Outstanding Balance --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-rose-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-rose-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(244,63,94,0.15)] cursor-pointer">
            <div class="flex flex-wrap xl:flex-nowrap items-start xl:items-center justify-between gap-2 mb-4 relative z-10">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 border border-rose-100/60 transition-all duration-300 group-hover:bg-rose-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Outstanding Balance</span>
                </div>
                <span class="text-[9px] text-rose-700 font-bold bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-rose-300 group-hover:bg-rose-100/60">
                    {{ $pendingPaymentsCount }} Pending
                </span>
            </div>
            
            <div class="relative z-10 mt-2">
                <span class="text-2xl font-black text-rose-600 font-mono tracking-tight block group-hover:text-rose-700 transition-colors duration-300"><span class="inline-block cursor-help" data-amt-words="{{ (float)$totalOutstanding }}">₹{{ number_format($totalOutstanding, 2) }}</span></span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Pending balance across milestone & EMI schedules</p>
            </div>
        </div>
    </div>

    <!-- ── ULTRA-CLEAN MODERN LIGHT SEARCH & FILTER PANEL ── -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm transition-all mb-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 w-full">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 flex-1">

                {{-- 1. Customer Filter (Search & Select) --}}
                <div class="relative"
                     x-data="{
                         open: false,
                         search: '',
                         customerList: @js($customers->map(fn($c) => ['id' => (string)$c->id, 'name' => $c->name, 'phone' => $c->phone ?? ''])),
                         get selectedCustomer() {
                             return this.customerList.find(c => c.id == filters.customer_id);
                         },
                         get filteredCustomers() {
                             const q = (this.search || '').toLowerCase().trim();
                             if (!q) return this.customerList;
                             return this.customerList.filter(c => 
                                 (c.name && c.name.toLowerCase().includes(q)) || 
                                 (c.phone && c.phone.includes(q))
                             );
                         },
                         select(id) {
                             filters.customer_id = id;
                             currentPage = 1;
                             this.open = false;
                             this.search = '';
                         },
                         clear() {
                             filters.customer_id = '';
                             currentPage = 1;
                             this.open = false;
                             this.search = '';
                         }
                     }"
                     @click.outside="open = false">

                    <button type="button"
                            @click="open = !open; if (open) { $nextTick(() => $refs.customerSearchInput?.focus()); }"
                            class="w-full h-[38px] px-3.5 bg-slate-50 hover:bg-white focus:bg-white border border-slate-250 hover:border-[#a38c29]/60 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl text-xs flex items-center justify-between transition-all cursor-pointer text-left shadow-2xs text-slate-800">
                        
                        <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                            <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span class="truncate text-xs font-bold"
                                  :class="selectedCustomer ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                  x-text="selectedCustomer ? selectedCustomer.name : 'All Customers'">All Customers</span>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0 ml-2">
                            <template x-if="selectedCustomer">
                                <span @click.stop="clear()" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </span>
                            </template>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </button>

                    <div x-show="open" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-1"
                         class="absolute left-0 top-full mt-1.5 w-full min-w-[240px] bg-white border border-slate-200/90 shadow-2xl rounded-2xl overflow-hidden max-h-72 flex flex-col z-[100]"
                         style="display: none;">
                        
                        {{-- Search Input inside Popover --}}
                        <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                            <div class="relative">
                                <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                <input type="text"
                                       x-model="search"
                                       x-ref="customerSearchInput"
                                       placeholder="Type to search customer..."
                                       @keydown.escape="open = false"
                                       class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium">
                                <template x-if="search">
                                    <button type="button" @click="search = ''; $refs.customerSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                </template>
                            </div>
                        </div>

                        {{-- All Customers Option --}}
                        <button type="button" @click="clear()"
                                class="w-full px-3.5 py-2 text-left text-xs font-bold text-slate-500 hover:bg-amber-50/50 hover:text-[#8a7522] border-b border-slate-100 flex items-center gap-2 transition cursor-pointer"
                                :class="!filters.customer_id ? 'bg-[#a38c29]/10 text-[#8a7522] font-black' : ''">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            <span>— All Customers —</span>
                        </button>

                        {{-- Options List --}}
                        <div class="overflow-y-auto flex-1 p-1 space-y-0.5 max-h-52">
                            <template x-for="c in filteredCustomers" :key="c.id">
                                <button type="button"
                                        @click="select(c.id)"
                                        :class="filters.customer_id == c.id ? 'bg-[#a38c29]/15 text-[#8a7522] font-black' : 'hover:bg-slate-50 text-slate-700'"
                                        class="w-full px-2.5 py-1.5 text-left text-xs rounded-xl transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer font-medium">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <div :class="filters.customer_id == c.id ? 'bg-[#a38c29] text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-[#a38c29]/10 group-hover:text-[#a38c29]'"
                                             class="w-5 h-5 rounded-full font-bold text-[9px] flex items-center justify-center shrink-0 transition-colors"
                                             x-text="(c.name || '?').charAt(0).toUpperCase()">
                                        </div>
                                        <span class="truncate text-xs" :class="filters.customer_id == c.id ? 'text-[#8a7522] font-bold' : 'text-slate-800'" x-text="c.name"></span>
                                    </div>
                                    <span class="text-[10px] text-slate-400 font-mono shrink-0" x-show="c.phone" x-text="c.phone"></span>
                                </button>
                            </template>
                            <div x-show="filteredCustomers.length === 0" class="py-4 text-center text-slate-400 text-xs">
                                No customers found
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Project Filter --}}
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" @click.outside="open = false"
                            class="erp-dropdown-trigger"
                            :class="open ? 'active' : ''">
                        <div class="flex items-center gap-2 truncate">
                            <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <span class="truncate" x-text="filters.project_id ? ($el.closest('[x-data]').querySelector(`[data-val='${filters.project_id}']`)?.innerText || 'Selected Project') : 'All Projects'">All Projects</span>
                        </div>
                        <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="open" x-cloak
                         class="erp-dropdown-popover">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                            <div @click="filters.project_id = ''; currentPage = 1; open = false" data-val=""
                                 class="erp-dropdown-option"
                                 :class="!filters.project_id ? 'selected-all' : ''">
                                <span>All Projects</span>
                            </div>
                            @foreach($projects as $p)
                                <div @click="filters.project_id = '{{ $p->id }}'; currentPage = 1; open = false" data-val="{{ $p->id }}"
                                     class="erp-dropdown-option"
                                     :class="filters.project_id == '{{ $p->id }}' ? 'selected' : ''">
                                    <span>{{ $p->name }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- 3. Payment Plan Filter --}}
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" @click.outside="open = false"
                            class="erp-dropdown-trigger"
                            :class="open ? 'active' : ''">
                        <div class="flex items-center gap-2 truncate">
                            <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                            <span class="truncate" x-text="filters.payment_plan ? (filters.payment_plan === 'emi' ? 'EMI Plan' : 'Lump Sum') : 'All Payment Plans'">All Payment Plans</span>
                        </div>
                        <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="open" x-cloak
                         class="erp-dropdown-popover">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                            <div @click="filters.payment_plan = ''; currentPage = 1; open = false"
                                 class="erp-dropdown-option"
                                 :class="!filters.payment_plan ? 'selected-all' : ''">
                                <span>All Payment Plans</span>
                            </div>
                            <div @click="filters.payment_plan = 'emi'; currentPage = 1; open = false"
                                 class="erp-dropdown-option"
                                 :class="filters.payment_plan === 'emi' ? 'selected' : ''">
                                <span>EMI Plan</span>
                            </div>
                            <div @click="filters.payment_plan = 'lump_sum'; currentPage = 1; open = false"
                                 class="erp-dropdown-option"
                                 :class="filters.payment_plan === 'lump_sum' ? 'selected' : ''">
                                <span>Lump Sum</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 4. Balance Status Filter --}}
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" @click.outside="open = false"
                            class="erp-dropdown-trigger"
                            :class="open ? 'active' : ''">
                        <div class="flex items-center gap-2 truncate">
                            <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h10M7 12h10m-7 5h7"/></svg>
                            <span class="truncate" x-text="filters.balance_status ? (filters.balance_status === 'pending' ? 'Pending Balance' : 'Fully Paid') : 'All Balances'">All Balances</span>
                        </div>
                        <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="open" x-cloak
                         class="erp-dropdown-popover">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                            <div @click="filters.balance_status = ''; currentPage = 1; open = false"
                                 class="erp-dropdown-option"
                                 :class="!filters.balance_status ? 'selected-all' : ''">
                                <span>All Balances</span>
                            </div>
                            <div @click="filters.balance_status = 'pending'; currentPage = 1; open = false"
                                 class="erp-dropdown-option"
                                 :class="filters.balance_status === 'pending' ? 'selected' : ''">
                                <span>Pending Balance</span>
                            </div>
                            <div @click="filters.balance_status = 'paid'; currentPage = 1; open = false"
                                 class="erp-dropdown-option"
                                 :class="filters.balance_status === 'paid' ? 'selected' : ''">
                                <span>Fully Paid</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Reset Filters Button --}}
            <button type="button" @click="resetFilters()"
                    class="theme-btn h-[38px] px-5 py-2 text-xs font-extrabold flex items-center justify-center gap-2 rounded-xl transition-all shadow-sm flex-shrink-0 uppercase tracking-wider group active:scale-95 cursor-pointer">
                <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>RESET FILTERS</span>
            </button>
        </div>
    </div>

    {{-- Customer EMI Directory Table (Full Width) --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm flex flex-col w-full">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-200/80 rounded-t-2xl flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-1.5 h-8 bg-[#a38c29] rounded-full shrink-0"></div>
                <div>
                    <h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">Customer EMI Directory</h2>
                    <p class="text-[11px] text-slate-500 font-semibold mt-0.5">Directory of all active customers with outstanding schedules and payment logs.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-[10px] font-bold px-3 py-1 bg-white border border-slate-200 text-slate-700 rounded-full shadow-2xs"
                      x-text="filteredSales.length + ' Active Accounts'">
                </span>
            </div>
        </div>

        <div class="overflow-x-auto flex-1">
            <table class="w-full text-xs text-left border-collapse">
                <thead class="erp-table-header">
                    <tr class="text-white font-extrabold text-[9.5px] uppercase tracking-widest border-b border-[#3e3a35]">
                        <th class="px-5 py-3.5 text-white">Booking No.</th>
                        <th class="px-5 py-3.5 text-white">Customer</th>
                        <th class="px-5 py-3.5 text-white">Project & Unit</th>
                        <th class="px-5 py-3.5 text-right text-white">Contract Value</th>
                        <th class="px-5 py-3.5 text-right text-white">Total Paid</th>
                        <th class="px-5 py-3.5 text-right text-white">Outstanding</th>
                        <th class="px-5 py-3.5 text-center w-[170px] text-white">Actions</th>
                    </tr>
                </thead>
                <template x-for="sale in paginatedSales" :key="sale.id">
                    <tbody class="divide-y divide-slate-100 border-b border-slate-100">
                        <tr @click="selectedSaleId = (selectedSaleId == sale.id ? '' : sale.id)" 
                            class="cursor-pointer transition-colors" 
                            :class="selectedSaleId == sale.id ? 'bg-[#a38c29]/10 hover:bg-[#a38c29]/15' : 'hover:bg-slate-50'">
                            <td class="px-5 py-3.5 font-bold text-[#a38c29]">
                                <a :href="'{{ url('emi-collections/ledger') }}/' + sale.id" class="hover:underline" @click.stop x-text="sale.sale_number"></a>
                                <template x-if="sale.payment_plan === 'emi'">
                                    <div class="mt-0.5">
                                        <span class="text-[8.5px] font-bold px-1.5 py-0.5 bg-purple-50 text-purple-700 border border-purple-150 rounded"
                                              x-text="(sale.emi_installment_count || 12) + ' ' + (sale.emi_frequency ? (sale.emi_frequency.charAt(0).toUpperCase() + sale.emi_frequency.slice(1)) : 'Monthly')">
                                        </span>
                                    </div>
                                </template>
                                <template x-if="sale.payment_plan !== 'emi'">
                                    <div class="mt-0.5">
                                        <span class="text-[8.5px] font-bold px-1.5 py-0.5 bg-slate-100 text-slate-600 border border-slate-200 rounded">
                                            Lump Sum
                                        </span>
                                    </div>
                                </template>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-slate-900" x-text="sale.customer_name"></div>
                                <div class="text-[10px] text-slate-400 font-medium" x-text="sale.customer_phone"></div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-800" x-text="sale.project_name"></div>
                                <span class="text-[9px] bg-slate-100 border border-slate-200 px-1.5 py-0.5 rounded text-slate-600 font-mono font-bold mt-0.5 inline-block"
                                      x-text="'Unit: ' + sale.unit_text">
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-extrabold text-slate-900 font-mono text-right"><span class="inline-block cursor-help" :data-amt-words="Number(sale.total_amount || 0)" x-text="'₹' + Number(sale.total_amount).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></td>
                            <td class="px-5 py-3.5 font-extrabold text-emerald-600 font-mono text-right"><span class="inline-block cursor-help" :data-amt-words="Number(sale.total_paid || 0)" x-text="'₹' + Number(sale.total_paid).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></td>
                            <td class="px-5 py-3.5 font-extrabold text-rose-600 font-mono text-right"><span class="inline-block cursor-help" :data-amt-words="Number(sale.remaining_balance || 0)" x-text="'₹' + Number(sale.remaining_balance).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></td>
                            <td class="px-5 py-3.5 text-center" @click.stop>
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button"
                                            @click="openCollectModal({ id: sale.id, outstanding: sale.remaining_balance, customer_name: sale.customer_name, door_no: sale.unit_text, next_due_amount: sale.next_due_amount, total_amount: sale.total_amount, project_name: sale.project_name })"
                                            class="px-3 py-1.5 bg-gradient-to-r from-[#a38c29] to-[#8a7522] hover:from-[#8a7522] hover:to-[#73611b] active:scale-95 text-white text-[10px] font-extrabold rounded-lg transition shadow-2xs hover:shadow uppercase tracking-wider cursor-pointer">
                                        Collect
                                    </button>
                                    <a :href="'{{ url('emi-collections/ledger') }}/' + sale.id"
                                       class="px-2.5 py-1.5 bg-white border border-slate-250 hover:border-[#a38c29] text-slate-700 hover:text-[#a38c29] text-[10px] font-bold rounded-lg transition uppercase tracking-wider flex items-center gap-0.5 shadow-2xs hover:bg-slate-50">
                                        <span>EMI</span>
                                        <span>&rarr;</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <tr x-show="selectedSaleId == sale.id" style="display: none;" x-transition>
                            <td colspan="7" class="p-0 border-b border-slate-100 bg-slate-50/50">
                                <div class="px-6 py-4 pl-12 border-l-4 border-[#a38c29]">
                                    <h4 class="text-xs font-bold text-slate-800 uppercase tracking-widest mb-3">Payment Logs</h4>
                                    <template x-if="sale.receipts && sale.receipts.length > 0">
                                        <table class="w-full text-left text-[11px] bg-white rounded-lg border border-slate-200 overflow-hidden shadow-sm">
                                            <thead>
                                                <tr class="erp-table-header text-white font-extrabold text-[9px] uppercase tracking-widest border-b border-[#3e3a35]">
                                                    <th class="px-4 py-2.5 text-white">Receipt Date</th>
                                                    <th class="px-4 py-2.5 text-white">Payment Mode</th>
                                                    <th class="px-4 py-2.5 text-white">Ref / Chq</th>
                                                    <th class="px-4 py-2.5 text-white">Bank Name</th>
                                                    <th class="px-4 py-2.5 text-right text-white">Amount</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                <template x-for="(rc, idx) in sale.receipts" :key="idx">
                                                    <tr class="hover:bg-slate-50/80 transition-colors">
                                                        <td class="px-4 py-2 text-slate-700 font-mono font-medium" x-text="rc.receipt_date"></td>
                                                        <td class="px-4 py-2 text-slate-700" x-text="rc.payment_mode"></td>
                                                        <td class="px-4 py-2 text-slate-500 font-mono" x-text="rc.reference_no"></td>
                                                        <td class="px-4 py-2 text-slate-500" x-text="rc.bank_name"></td>
                                                        <td class="px-4 py-2 text-emerald-600 font-extrabold font-mono text-right"><span class="inline-block cursor-help" :data-amt-words="Number(rc.amount || 0)" x-text="'₹' + Number(rc.amount).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </template>
                                    <template x-if="!sale.receipts || sale.receipts.length === 0">
                                        <p class="text-xs text-slate-400 italic bg-white p-3 border border-slate-200 rounded-lg">No payments recorded yet.</p>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </template>
                <tbody x-show="filteredSales.length === 0">
                    <tr>
                        <td colspan="7" class="px-6 py-10 text-center text-slate-400 italic">No customer accounts match your filters.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- ── Table Pagination (Polished ERP DataTable Bar — Treasury Report style) ── --}}
        <div class="treasury-pagination-bar px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl print:hidden" x-show="filteredSales.length > 0">
            {{-- Left: Entries Info --}}
            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                    <span>
                        Showing
                        <span class="font-black text-slate-900 font-mono" x-text="filteredSales.length > 0 ? ((currentPage - 1) * getEffectivePerPage() + 1) : 0"></span>
                        –
                        <span class="font-black text-slate-900 font-mono" x-text="Math.min(currentPage * getEffectivePerPage(), filteredSales.length)"></span>
                        of
                        <span class="font-black text-[#8a7522] font-mono" x-text="filteredSales.length"></span>
                        sales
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
                    <button type="button" @click="if (currentPage > 1) currentPage--"
                            :disabled="currentPage <= 1"
                            class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        <span>Prev</span>
                    </button>

                    <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                    <template x-for="(p, idx) in getPageNumbers()" :key="'emipg-' + idx + '-' + p">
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

    {{-- Toast Notification --}}
    <div x-show="toast.open" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 transform translate-y-2"
         x-transition:enter-end="opacity-100 transform translate-y-0"
         x-transition:leave="transition ease-in duration-250"
         x-transition:leave-start="opacity-100 transform translate-y-0"
         x-transition:leave-end="opacity-0 transform translate-y-2"
         class="fixed bottom-5 right-5 z-50 p-4 rounded-xl shadow-lg border text-xs font-bold uppercase tracking-wide flex items-center gap-2"
         :class="toast.type === 'success' ? 'bg-emerald-50 border-emerald-250 text-emerald-800' : 'bg-rose-50 border-rose-250 text-rose-800'"
         style="display: none;">
        <span x-text="toast.message"></span>
        <button @click="toast.open = false" class="ml-2 hover:opacity-75">✕</button>
    </div>

    {{-- COLLECTION RECEIPT Modal --}}
    <template x-teleport="body">
        <div x-show="modal.open" 
             class="fixed inset-0 top-0 left-0 w-screen h-screen z-[99999] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm overflow-y-auto" 
             style="display: none;" 
             x-transition.opacity>
            <div class="w-full max-w-4xl bg-slate-950 rounded-3xl shadow-2xl overflow-hidden border border-slate-800/80 transform transition-all my-auto" @click.away="closeCollectModal()">
                {{-- Header --}}
                <div class="bg-gradient-to-r from-slate-950 via-[#2a2415] to-slate-950 px-7 py-5 text-white flex items-center justify-between relative overflow-hidden rounded-t-3xl">
                    <div class="flex items-center gap-3 relative z-10">
                        <div class="w-10 h-10 rounded-xl bg-[#a38c29]/20 text-[#f3e5ab] flex items-center justify-center text-lg font-black shadow-inner border border-[#a38c29]/30">
                            ₹
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40">EMI & PAYMENTS</span>
                                <span class="text-[10px] text-slate-400 font-semibold">Payment Intake</span>
                            </div>
                            <h3 class="font-black text-base uppercase tracking-wider text-white mt-0.5">Collection Receipt Entry</h3>
                        </div>
                    </div>
                    <button type="button" @click="closeCollectModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-sm transition cursor-pointer relative z-10">✕</button>
                </div>
                
                <form @submit.prevent="submitCollection()" novalidate class="flex flex-col bg-white rounded-b-3xl">
                    <div class="p-6 md:p-7 space-y-4 max-h-[78vh] overflow-y-auto font-sans text-xs bg-white">
                        {{-- Active Sale / Customer Searchable Select Field --}}
                        <div class="space-y-1.5 relative" @click.outside="modalSaleDropdownOpen = false">
                            <label class="text-[10px] font-bold text-slate-700 uppercase tracking-wider flex items-center justify-between">
                                <span>Active Sale / Customer <span class="text-rose-500">*</span></span>
                                <span x-show="form.booking_id" class="text-[9px] font-semibold text-emerald-600 flex items-center gap-1" style="display: none;">
                                    <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    Selected
                                </span>
                            </label>

                            {{-- Dropdown Trigger Button --}}
                            <button type="button" 
                                    @click="modalSaleDropdownOpen = !modalSaleDropdownOpen; if(modalSaleDropdownOpen) { modalSaleSearch = ''; $nextTick(() => $refs.modalSaleSearchInput?.focus()); }"
                                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:ring-2 focus:ring-[#a38c29] focus:outline-none rounded-xl text-xs font-bold transition-all shadow-xs flex items-center justify-between gap-2 cursor-pointer text-left"
                                    :class="errors.booking_id ? 'border-rose-500 bg-rose-50/20 ring-2 ring-rose-500/20' : (form.booking_id ? 'bg-amber-50/30 border-[#a38c29]/50 text-slate-900' : 'text-slate-400')">
                                
                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                    <div class="w-6 h-6 rounded-lg bg-[#a38c29]/15 text-[#a38c29] flex items-center justify-center shrink-0">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                    </div>
                                    <template x-if="form.booking_id && selectedModalSaleDisplay">
                                        <span class="truncate text-slate-900 font-bold" x-text="selectedModalSaleDisplay"></span>
                                    </template>
                                    <template x-if="!form.booking_id">
                                        <span class="text-slate-400 font-medium">-- Search & Choose Active Customer & Sale --</span>
                                    </template>
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <template x-if="form.booking_id">
                                        <span @click.stop="clearModalSale()" class="p-1 rounded-md hover:bg-rose-100 text-slate-400 hover:text-rose-600 transition cursor-pointer" title="Clear selection">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </span>
                                    </template>
                                    <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="modalSaleDropdownOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>
                            </button>

                            <template x-if="errors.booking_id">
                                <span class="text-[10px] text-rose-600 font-bold block mt-1" x-text="Array.isArray(errors.booking_id) ? errors.booking_id[0] : errors.booking_id"></span>
                            </template>

                            {{-- Dropdown Popover List --}}
                            <div x-show="modalSaleDropdownOpen" 
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 translate-y-1 scale-98"
                                 class="absolute left-0 right-0 z-50 mt-1 bg-white border border-slate-200 rounded-2xl shadow-2xl overflow-hidden max-h-72 flex flex-col"
                                 style="display: none;">
                                
                                {{-- Search Input inside Popover --}}
                                <div class="p-2.5 bg-slate-50/90 border-b border-slate-100 sticky top-0 z-10">
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        </div>
                                        <input type="text" 
                                               x-model="modalSaleSearch" 
                                               @input="modalSaleSearch = $event.target.value"
                                               x-ref="modalSaleSearchInput"
                                               placeholder="Type customer name, sale no, unit, or phone..." 
                                               class="w-full pl-9 pr-3.5 py-2 text-xs font-semibold bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#a38c29] focus:border-[#a38c29] placeholder:text-slate-400">
                                    </div>
                                </div>

                                {{-- Results List --}}
                                <div class="overflow-y-auto p-1.5 space-y-1 divide-y divide-slate-100 max-h-56">
                                    <template x-for="s in filteredModalSales" :key="s.id">
                                        <div @click="selectModalSale(s)"
                                             class="p-2.5 rounded-xl cursor-pointer transition-all flex items-center justify-between gap-3 text-left"
                                             :class="form.booking_id == s.id ? 'bg-[#a38c29]/15 border border-[#a38c29]/40' : 'hover:bg-slate-50 border border-transparent'">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2">
                                                    <strong class="text-slate-900 font-black text-xs truncate" x-text="s.customer ? s.customer.name : 'Unknown Customer'"></strong>
                                                    <span class="inline-block px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[9px] font-bold" x-text="s.sale_number"></span>
                                                </div>
                                                <div class="text-[10px] text-slate-500 font-medium truncate mt-0.5">
                                                    <span x-text="s.project ? s.project.name : '—'"></span>
                                                    <template x-if="s.unit && s.unit.door_no">
                                                        <span x-text="' · Unit ' + s.unit.door_no"></span>
                                                    </template>
                                                    <template x-if="s.customer && (s.customer.phone || s.customer.phone_number)">
                                                        <span class="text-slate-400" x-text="' · 📞 ' + (s.customer.phone || s.customer.phone_number)"></span>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="text-right shrink-0">
                                                <span class="text-[9px] uppercase font-bold text-slate-400 block">Due Bal</span>
                                                <strong class="text-rose-600 font-mono font-bold text-xs inline-block cursor-help" :data-amt-words="Number(s.remaining_balance || 0)" x-text="'₹' + Number(s.remaining_balance || 0).toLocaleString('en-IN')"></strong>
                                            </div>
                                        </div>
                                    </template>

                                    <div x-show="filteredModalSales.length === 0" class="py-6 px-4 text-center text-slate-400 text-xs font-semibold">
                                        <svg class="w-7 h-7 mx-auto text-slate-300 mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        <span>No active sales or customers found matching your search.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Info Box (Horizontal 3-column summary) --}}
                        <div x-show="form.booking_id && form.project_name" class="p-4 bg-gradient-to-r from-amber-50/80 via-white to-amber-50/80 rounded-2xl border border-amber-200/70 shadow-xs" x-transition>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs font-semibold">
                                <div class="bg-white/80 p-2.5 rounded-xl border border-amber-100">
                                    <span class="text-[10px] uppercase font-extrabold text-slate-400 block mb-0.5">Project / Unit</span>
                                    <strong class="text-slate-900 font-bold text-xs" x-text="form.project_name + ' · Unit ' + form.unit_number"></strong>
                                </div>
                                <div class="bg-white/80 p-2.5 rounded-xl border border-amber-100">
                                    <span class="text-[10px] uppercase font-extrabold text-slate-400 block mb-0.5">Total Contract Value</span>
                                    <strong class="text-slate-900 font-mono font-bold text-xs inline-block cursor-help" :data-amt-words="Number(form.total_amount || 0)" x-text="'₹' + Number(form.total_amount).toLocaleString('en-IN')"></strong>
                                </div>
                                <div class="bg-white/80 p-2.5 rounded-xl border border-rose-100">
                                    <span class="text-[10px] uppercase font-extrabold text-rose-500 block mb-0.5">Remaining Balance</span>
                                    <strong class="text-rose-600 font-mono font-bold text-xs inline-block cursor-help" :data-amt-words="Number(form.outstanding || 0)" x-text="'₹' + Number(form.outstanding).toLocaleString('en-IN')"></strong>
                                </div>
                            </div>
                        </div>

                        {{-- Row 2: Action Type (33.3% width) & Payment Mode (66.7% width) --}}
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 pt-1">
                            {{-- Action Type (4 cols = 33.3%) --}}
                            <div class="md:col-span-4 space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-700 uppercase tracking-wider block">Action Type <span class="text-rose-500">*</span></label>
                                <div class="grid grid-cols-2 gap-1.5">
                                    <button type="button" @click="form.collection_type = 'regular'" 
                                            :class="form.collection_type === 'regular' ? 'bg-[#a38c29] text-white border-[#a38c29] shadow-sm' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-[#a38c29]/40'" 
                                            class="px-2 py-2.5 border rounded-xl text-[11px] font-black uppercase tracking-wider transition-all cursor-pointer text-center">Regular</button>
                                    <button type="button" @click="form.collection_type = 'prepayment'" 
                                            :class="form.collection_type === 'prepayment' ? 'bg-[#a38c29] text-white border-[#a38c29] shadow-sm' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-[#a38c29]/40'" 
                                            class="px-2 py-2.5 border rounded-xl text-[11px] font-black uppercase tracking-wider transition-all cursor-pointer text-center">Prepayment</button>
                                </div>
                            </div>

                            {{-- Payment Mode (8 cols = 66.7%) --}}
                            <div class="md:col-span-8 space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-700 uppercase tracking-wider block">Payment Mode <span class="text-rose-500">*</span></label>
                                @php
                                    $modesList = $paymentModes ?? \App\Models\PaymentMode::where('status', 'active')->orderBy('name')->get();
                                @endphp
                                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false">
                                    <button type="button"
                                            @click="open = !open"
                                            :class="open ? 'active' : ''"
                                            :style="open ? 'height: 38px; min-height: 38px; background-color: #ffffff !important;' : (errors.payment_mode ? 'height: 38px; min-height: 38px; border-color: #f43f5e !important; background-color: rgba(255, 241, 242, 0.25) !important;' : 'height: 38px; min-height: 38px; background-color: #f8fafc !important; border-color: #e2e8f0 !important;')"
                                            class="erp-dropdown-trigger w-full rounded-xl text-xs shadow-xs">
                                        <span class="truncate font-bold"
                                              :class="form.payment_mode ? 'text-slate-900' : 'text-slate-400 font-medium'"
                                              x-text="form.payment_mode || '-- Select Payment Mode --'"></span>
                                        <svg class="w-4 h-4 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div x-show="open"
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0 scale-95"
                                         x-transition:enter-end="opacity-100 scale-100"
                                         x-transition:leave="transition ease-in duration-100"
                                         x-transition:leave-start="opacity-100 scale-100"
                                         x-transition:leave-end="opacity-0 scale-95"
                                         class="erp-dropdown-popover w-full top-full z-[120]"
                                         style="display: none;">
                                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                                            <button type="button"
                                                    @click="form.payment_mode = ''; open = false;"
                                                    class="erp-dropdown-option w-full text-left"
                                                    :class="!form.payment_mode ? 'selected-all' : ''">
                                                <span>-- Select Payment Mode --</span>
                                            </button>
                                            @foreach($modesList as $pm)
                                                <button type="button"
                                                        @click="form.payment_mode = @js($pm->name); open = false; if(errors.payment_mode) delete errors.payment_mode;"
                                                        class="erp-dropdown-option w-full text-left flex items-center justify-between gap-2"
                                                        :class="form.payment_mode === @js($pm->name) ? 'selected' : ''">
                                                    <span class="truncate">{{ $pm->name }}</span>
                                                    <svg x-show="form.payment_mode === @js($pm->name)" class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                <template x-if="errors.payment_mode">
                                    <span class="text-[10px] text-rose-600 font-bold block mt-1" x-text="Array.isArray(errors.payment_mode) ? errors.payment_mode[0] : errors.payment_mode"></span>
                                </template>
                            </div>
                        </div>

                        {{-- Prepayment Options --}}
                        <div class="space-y-1.5" x-show="form.collection_type === 'prepayment'" x-cloak x-transition>
                            <label class="text-[10px] font-bold text-slate-700 uppercase tracking-wider block">Prepayment Option <span class="text-rose-500">*</span></label>
                            <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false">
                                <button type="button"
                                        @click="open = !open"
                                        :class="open ? 'active' : ''"
                                        :style="open ? 'height: 38px; min-height: 38px; background-color: #ffffff !important;' : (errors.prepayment_option ? 'height: 38px; min-height: 38px; border-color: #f43f5e !important; background-color: rgba(255, 241, 242, 0.25) !important;' : 'height: 38px; min-height: 38px; background-color: #f8fafc !important; border-color: #e2e8f0 !important;')"
                                        class="erp-dropdown-trigger w-full rounded-xl text-xs shadow-xs">
                                    <span class="truncate font-bold text-slate-900"
                                          x-text="form.prepayment_option === 'reduce_emi' ? 'Reduce EMI amount (keep tenure the same)' : 'Reduce Tenure (keep monthly EMI the same)'"></span>
                                    <svg class="w-4 h-4 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div x-show="open"
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 scale-95"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 scale-100"
                                     x-transition:leave-end="opacity-0 scale-95"
                                     class="erp-dropdown-popover w-full top-full z-[120]"
                                     style="display: none;">
                                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                        @foreach(['reduce_emi' => 'Reduce EMI amount (keep tenure the same)', 'reduce_tenure' => 'Reduce Tenure (keep monthly EMI the same)'] as $optVal => $optLabel)
                                            <button type="button"
                                                    @click="form.prepayment_option = '{{ $optVal }}'; open = false; if(errors.prepayment_option) delete errors.prepayment_option;"
                                                    class="erp-dropdown-option w-full text-left flex items-center justify-between gap-2"
                                                    :class="form.prepayment_option === '{{ $optVal }}' ? 'selected' : ''">
                                                <span class="truncate">{{ $optLabel }}</span>
                                                <svg x-show="form.prepayment_option === '{{ $optVal }}'" class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                </svg>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <template x-if="errors.prepayment_option">
                                <span class="text-[10px] text-rose-600 font-bold block mt-1" x-text="Array.isArray(errors.prepayment_option) ? errors.prepayment_option[0] : errors.prepayment_option"></span>
                            </template>
                        </div>

                        {{-- Row 3: Amount, Date, and Reference (3 Columns) --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-700 uppercase tracking-wider block">Amount (₹) <span class="text-rose-500">*</span></label>
                                <input type="number" step="0.01" x-model.number="form.amount" min="1"
                                       @input="validateAmount(); if(window.updateAmountInWordsForInput) window.updateAmountInWordsForInput($el);"
                                       placeholder="0"
                                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:ring-2 focus:ring-[#a38c29] focus:outline-none rounded-xl text-xs font-bold text-slate-900 transition-all shadow-xs"
                                       :class="(errors.amount || isAmountExceedingBalance) ? 'border-rose-500 bg-rose-50/20 ring-2 ring-rose-500/20' : ''">
                                <template x-if="errors.amount">
                                    <span class="text-[10px] text-rose-600 font-bold block mt-1" x-text="Array.isArray(errors.amount) ? errors.amount[0] : errors.amount"></span>
                                </template>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-700 uppercase tracking-wider block">Receipt Date <span class="text-rose-500">*</span></label>
                                <input type="date" x-model="form.receipt_date"
                                       @input="if(errors.receipt_date) delete errors.receipt_date;"
                                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:ring-2 focus:ring-[#a38c29] focus:outline-none rounded-xl text-xs font-bold text-slate-900 transition-all shadow-xs"
                                       :class="errors.receipt_date ? 'border-rose-500 bg-rose-50/20 ring-2 ring-rose-500/20' : ''">
                                <template x-if="errors.receipt_date">
                                    <span class="text-[10px] text-rose-600 font-bold block mt-1" x-text="Array.isArray(errors.receipt_date) ? errors.receipt_date[0] : errors.receipt_date"></span>
                                </template>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-700 uppercase tracking-wider block">Ref / Cheque / UTR No. <span class="text-rose-500">*</span></label>
                                <input type="text" x-model="form.reference_no" placeholder="Enter Ref / Cheque / UTR No..."
                                       @input="validateReferenceNo()" @blur="validateReferenceNo()"
                                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:ring-2 focus:ring-[#a38c29] focus:outline-none rounded-xl text-xs font-bold text-slate-900 transition-all shadow-xs"
                                       :class="errors.reference_no ? 'border-rose-500 bg-rose-50/20 ring-2 ring-rose-500/20' : ''">
                                <template x-if="errors.reference_no">
                                    <span class="text-[10px] text-rose-600 font-bold block mt-1" x-text="Array.isArray(errors.reference_no) ? errors.reference_no[0] : errors.reference_no"></span>
                                </template>
                            </div>
                        </div>

                        {{-- Row 4: Bank Name & Remarks (2 Columns) --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-700 uppercase tracking-wider block">Bank Name</label>
                                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false">
                                    <button type="button"
                                            @click="open = !open"
                                            :class="open ? 'active' : ''"
                                            :style="open ? 'height: 38px; min-height: 38px; background-color: #ffffff !important;' : 'height: 38px; min-height: 38px; background-color: #f8fafc !important; border-color: #e2e8f0 !important;'"
                                            class="erp-dropdown-trigger w-full rounded-xl text-xs shadow-xs">
                                        <span class="truncate font-bold"
                                              :class="form.bank_id ? 'text-slate-900' : 'text-slate-500 font-semibold'"
                                              x-text="(() => { const list = [ @foreach($banks as $bank) { id: '{{ $bank->id }}', name: @js($bank->bank_name) }, @endforeach ]; const found = list.find(b => String(b.id) === String(form.bank_id)); return found ? found.name : '-- Optional / Select Bank --'; })()"></span>
                                        <svg class="w-4 h-4 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div x-show="open"
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0 scale-95"
                                         x-transition:enter-end="opacity-100 scale-100"
                                         x-transition:leave="transition ease-in duration-100"
                                         x-transition:leave-start="opacity-100 scale-100"
                                         x-transition:leave-end="opacity-0 scale-95"
                                         class="erp-dropdown-popover w-full z-[120]"
                                         style="display: none; top: auto; bottom: 100%; margin-top: 0; margin-bottom: 0.375rem;">
                                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                                            <button type="button"
                                                    @click="form.bank_id = ''; open = false;"
                                                    class="erp-dropdown-option w-full text-left"
                                                    :class="!form.bank_id ? 'selected-all' : ''">
                                                <span>-- Optional / Select Bank --</span>
                                            </button>
                                            @foreach($banks as $bank)
                                                <button type="button"
                                                        @click="form.bank_id = '{{ $bank->id }}'; open = false;"
                                                        class="erp-dropdown-option w-full text-left flex items-center justify-between gap-2"
                                                        :class="String(form.bank_id) === '{{ $bank->id }}' ? 'selected' : ''">
                                                    <span class="truncate">{{ $bank->bank_name }}</span>
                                                    <svg x-show="String(form.bank_id) === '{{ $bank->id }}'" class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-700 uppercase tracking-wider block">Remarks / Notes</label>
                                <input type="text" x-model="form.remarks" placeholder="Optional notes regarding this receipt..."
                                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:ring-2 focus:ring-[#a38c29] focus:outline-none rounded-xl text-xs font-semibold text-slate-900 transition-all shadow-xs">
                            </div>
                        </div>
                    </div>

                    <div class="px-7 py-4 border-t border-slate-100 flex items-center justify-end gap-3 bg-slate-50">
                        <button type="button" @click="closeCollectModal()" class="px-5 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold uppercase rounded-xl transition cursor-pointer">
                            CANCEL
                        </button>
                        <button type="submit"
                                :disabled="isAmountExceedingBalance"
                                :class="isAmountExceedingBalance ? 'opacity-50 cursor-not-allowed bg-slate-400 border-slate-400' : 'bg-gradient-to-r from-[#a38c29] to-[#8a7522] hover:from-[#8a7522] hover:to-[#73611c] cursor-pointer shadow-md shadow-[#a38c29]/25'"
                                class="px-6 py-2.5 text-white text-xs font-black uppercase tracking-wider rounded-xl transition flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>COLLECT RECEIPT</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

</div>

<script>
function emiApp() {
    return {
        modal: {
            open: false
        },
        form: {
            booking_id: '',
            amount: '',
            payment_mode: 'Cash',
            receipt_date: new Date().toISOString().split('T')[0],
            reference_no: '',
            bank_id: '',
            remarks: '',
            customer_name: '',
            unit_number: '',
            outstanding: 0,
            project_name: '',
            total_amount: 0,
            collection_type: 'regular',
            prepayment_option: 'reduce_tenure',
            reschedule_option: 'extend_tenure',
            reschedule_reason: '',
            new_count: 12,
            shift_months: 1,
        },
        toast: {
            open: false,
            message: '',
            type: 'success'
        },
        errors: {},
        get isAmountExceedingBalance() {
            if (!this.form.booking_id) return false;
            const entered = parseFloat(this.form.amount);
            if (isNaN(entered) || entered <= 0) return false;
            const maxAllowed = Math.round((parseFloat(this.form.outstanding) || 0) * 100) / 100;
            return entered > maxAllowed;
        },
        validateAmount() {
            const entered = parseFloat(this.form.amount);
            if (!this.form.booking_id) {
                if (this.errors && this.errors.amount) {
                    delete this.errors.amount;
                }
                return;
            }

            const maxAllowed = Math.round((parseFloat(this.form.outstanding) || 0) * 100) / 100;

            if (!isNaN(entered) && entered > maxAllowed) {
                const formattedEntered = Number(entered).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const formattedMax = Number(maxAllowed).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                this.errors.amount = [`Payment (₹${formattedEntered}) exceeds remaining balance (₹${formattedMax}).`];
            } else {
                if (this.errors && this.errors.amount) {
                    delete this.errors.amount;
                }
            }
        },

        allSales: @json($allSalesFormatted ?? []),
        filters: {
            customer_id: '',
            project_id: '{{ ($projects->firstWhere('is_active', true) ?? $projects->first())?->id ?? '' }}',
            payment_plan: '',
            balance_status: ''
        },
        currentPage: 1,
        perPage: 10,
        perPageDropdownOpen: false,

        get filteredSales() {
            let list = this.allSales || [];
            if (this.filters.customer_id) {
                list = list.filter(s => s.customer_id == this.filters.customer_id);
            }
            if (this.filters.project_id) {
                list = list.filter(s => s.project_id == this.filters.project_id);
            }
            if (this.filters.payment_plan) {
                const pp = this.filters.payment_plan.toLowerCase();
                list = list.filter(s => (s.payment_plan || '').toLowerCase() === pp);
            }
            if (this.filters.balance_status) {
                if (this.filters.balance_status === 'pending') {
                    list = list.filter(s => Number(s.remaining_balance) > 0);
                } else if (this.filters.balance_status === 'paid') {
                    list = list.filter(s => Number(s.remaining_balance) <= 0);
                }
            }
            return list;
        },

        getEffectivePerPage() {
            if (this.perPage === 'all') return Math.max(this.filteredSales.length, 1);
            return Number(this.perPage) || 10;
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.filteredSales.length / this.getEffectivePerPage()));
        },

        get paginatedSales() {
            const total = this.totalPages;
            if (this.currentPage > total) {
                this.currentPage = total;
            }
            const size = this.getEffectivePerPage();
            const start = (Math.max(1, this.currentPage) - 1) * size;
            return this.filteredSales.slice(start, start + size);
        },

        getPageNumbers() {
            const total = this.totalPages;
            const cur = Math.min(Math.max(1, this.currentPage), total);
            if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
            if (cur <= 4) return [1, 2, 3, 4, 5, '...', total];
            if (cur >= total - 3) return [1, '...', total - 4, total - 3, total - 2, total - 1, total];
            return [1, '...', cur - 1, cur, cur + 1, '...', total];
        },

        resetFilters() {
            this.filters.customer_id = '';
            this.filters.project_id = '{{ $projects->first()?->id ?? '' }}';
            this.filters.payment_plan = '';
            this.filters.balance_status = '';
            this.currentPage = 1;
        },

        existingReferenceNos: @json($existingReferenceNos ?? []),
        activeSales: @json($activeSales),
        validateReferenceNo() {
            const raw = String(this.form.reference_no || '').trim();
            if (!raw) {
                delete this.errors.reference_no;
                return true;
            }
            const norm = raw.toLowerCase();
            if (Array.isArray(this.existingReferenceNos) && this.existingReferenceNos.includes(norm)) {
                this.errors.reference_no = ['This reference number already exists.'];
                return false;
            }
            delete this.errors.reference_no;
            return true;
        },
        selectedSaleId: '',
        selectedSale: null,
        modalSaleSearch: '',
        modalSaleDropdownOpen: false,

        get filteredModalSales() {
            const rawQuery = (this.modalSaleSearch || '').toString().trim();
            if (!rawQuery) {
                return this.activeSales;
            }
            const q = rawQuery.toLowerCase();
            
            return this.activeSales.filter(s => {
                if (!s) return false;
                const customerName = (s.customer && s.customer.name) ? String(s.customer.name).toLowerCase() : '';
                const customerPhone = s.customer ? String(s.customer.phone || s.customer.phone_number || s.customer.mobile || '').toLowerCase() : '';
                const saleNo = s.sale_number ? String(s.sale_number).toLowerCase() : '';
                const unitDoor = (s.unit && s.unit.door_no) ? String(s.unit.door_no).toLowerCase() : '';
                const saleUnits = (s.sale_units && s.sale_units.length) 
                    ? s.sale_units.map(su => (su.unit && su.unit.door_no) ? String(su.unit.door_no).toLowerCase() : '').join(' ')
                    : '';
                const projectName = (s.project && s.project.name) ? String(s.project.name).toLowerCase() : '';

                // Primary matching: Customer Name, Phone, Sale Number, Unit Number
                const matchesPrimary = customerName.includes(q) || 
                                       customerPhone.includes(q) || 
                                       saleNo.includes(q) || 
                                       unitDoor.includes(q) ||
                                       saleUnits.includes(q);

                // Project name matching only when query is 3+ letters (avoids matching all sales on common letters like 'a', 'e', 't', 'o')
                const matchesProject = q.length >= 3 && projectName.includes(q);

                return matchesPrimary || matchesProject;
            }).sort((a, b) => {
                const nameA = (a.customer && a.customer.name) ? String(a.customer.name).toLowerCase() : '';
                const nameB = (b.customer && b.customer.name) ? String(b.customer.name).toLowerCase() : '';
                const aStarts = nameA.startsWith(q);
                const bStarts = nameB.startsWith(q);
                if (aStarts && !bStarts) return -1;
                if (!aStarts && bStarts) return 1;
                return 0;
            });
        },

        get selectedModalSaleDisplay() {
            if (!this.form.booking_id) return '';
            const s = this.activeSales.find(s => s.id == this.form.booking_id);
            if (!s) return '';
            const cust = s.customer ? s.customer.name : 'Unknown Customer';
            const saleNo = s.sale_number || '';
            const proj = s.project ? s.project.name : '';
            return `${cust} — ${saleNo} (${proj})`;
        },

        selectModalSale(sale) {
            this.form.booking_id = sale ? sale.id : '';
            this.onModalSaleSelect();
            if (this.errors.booking_id) delete this.errors.booking_id;
            this.modalSaleDropdownOpen = false;
            this.modalSaleSearch = '';
        },

        clearModalSale() {
            this.form.booking_id = '';
            this.onModalSaleSelect();
            this.modalSaleSearch = '';
            this.modalSaleDropdownOpen = false;
        },

        init() {
            @if(request()->has('open_collect') || request()->has('collect'))
                const targetSaleId = '{{ request('booking_id') ?? request('sale_id') ?? '' }}';
                if (targetSaleId) {
                    const sale = this.activeSales.find(s => s.id == targetSaleId);
                    if (sale) {
                        this.openCollectModal({
                            id: sale.id,
                            outstanding: sale.remaining_balance,
                            customer_name: sale.customer ? sale.customer.name : '-',
                            door_no: sale.sale_units && sale.sale_units.length ? sale.sale_units.map(su => su.unit ? su.unit.door_no.split(',')[0].trim() : '').join(', ') : (sale.unit ? sale.unit.door_no.split(',')[0].trim() : 'No Unit')
                        });
                    } else {
                        this.openCollectModal();
                    }
                } else {
                    this.openCollectModal();
                }
            @endif
        },

        onSaleSelect() {
            this.selectedSale = this.activeSales.find(s => s.id == this.selectedSaleId) || null;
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
            return this.formatUnitDisplay(sale.unit);
        },

        onModalSaleSelect() {
            const sale = (this.allSales && this.allSales.find(s => s.id == this.form.booking_id)) || (this.activeSales && this.activeSales.find(s => s.id == this.form.booking_id));
            if (sale) {
                this.form.customer_name = sale.customer ? sale.customer.name : (sale.customer_name || '-');
                this.form.unit_number = sale.unit ? (sale.unit.door_no || sale.unit_text) : (sale.unit_text || 'No Unit');
                this.form.outstanding = sale.remaining_balance ?? 0;
                this.form.project_name = sale.project ? sale.project.name : (sale.project_name || '');
                this.form.total_amount = sale.total_amount ?? 0;
                this.form.amount = '';
            } else {
                this.form.customer_name = '';
                this.form.unit_number = '';
                this.form.outstanding = 0;
                this.form.project_name = '';
                this.form.total_amount = 0;
                this.form.amount = '';
            }
            this.validateAmount();
        },

        openCollectModal(item) {
            this.errors = {};
            if (item && item.id) {
                this.form.booking_id = item.id;
                this.form.customer_name = item.customer_name || '';
                this.form.unit_number = item.door_no || '';
                this.form.outstanding = item.outstanding ?? 0;
                this.form.project_name = item.project_name || '';
                this.form.total_amount = item.total_amount ?? 0;
                
                const sale = (this.allSales && this.allSales.find(s => s.id == item.id)) || (this.activeSales && this.activeSales.find(s => s.id == item.id));
                if (sale) {
                    if (!this.form.project_name) this.form.project_name = sale.project ? sale.project.name : (sale.project_name || '');
                    if (!this.form.total_amount) this.form.total_amount = sale.total_amount ?? 0;
                    if (!this.form.customer_name) this.form.customer_name = sale.customer ? sale.customer.name : (sale.customer_name || '');
                    if (!this.form.unit_number) this.form.unit_number = sale.unit ? (sale.unit.door_no || sale.unit_text) : (sale.unit_text || '');
                    if (!this.form.outstanding) this.form.outstanding = sale.remaining_balance ?? item.outstanding ?? 0;
                }
            } else {
                this.form.booking_id = '';
                this.form.customer_name = '';
                this.form.unit_number = '';
                this.form.outstanding = 0;
                this.form.project_name = '';
                this.form.total_amount = 0;
            }

            this.form.amount = '';
            this.form.payment_mode = '{{ ($paymentModes ?? \App\Models\PaymentMode::where('status', 'active')->orderBy('name')->get())->first()?->name ?? 'Cash' }}';
            this.form.receipt_date = new Date().toISOString().split('T')[0];
            this.form.reference_no = '';
            this.form.bank_id = '';
            this.form.remarks = '';
            this.form.collection_type = 'regular';
            this.form.prepayment_option = 'reduce_emi';
            this.form.reschedule_option = 'extend_tenure';
            this.form.reschedule_reason = '';
            this.modalSaleSearch = '';
            this.modalSaleDropdownOpen = false;
            this.modal.open = true;
        },

        closeCollectModal() {
            this.modal.open = false;
            this.modalSaleDropdownOpen = false;
            this.modalSaleSearch = '';
            if (window.location.search.includes('open_receipt') || window.location.search.includes('open_collect')) {
                history.replaceState(null, '', window.location.pathname);
            }
        },

        submitCollection() {
            this.errors = {};
            let hasError = false;

            if (!this.form.booking_id) {
                this.errors.booking_id = ['please select active sale'];
                hasError = true;
            }

            if (this.isAmountExceedingBalance) {
                this.validateAmount();
                return;
            }

            if (this.form.collection_type !== 'reschedule') {
                if (this.form.amount === '' || this.form.amount === null || this.form.amount === undefined || parseFloat(this.form.amount) <= 0 || isNaN(parseFloat(this.form.amount))) {
                    this.errors.amount = ['please enter amount'];
                    hasError = true;
                }
                if (!this.form.payment_mode) {
                    this.errors.payment_mode = ['please select payment mode'];
                    hasError = true;
                }
                if (!this.form.receipt_date) {
                    this.errors.receipt_date = ['please select receipt date'];
                    hasError = true;
                }
                if (!this.form.reference_no || !this.form.reference_no.toString().trim()) {
                    this.errors.reference_no = ['please enter ref / cheque / utr no'];
                    hasError = true;
                } else if (!this.validateReferenceNo()) {
                    hasError = true;
                }
            } else {
                if (!this.form.reschedule_reason) {
                    this.errors.reschedule_reason = ['please enter reschedule reason'];
                    hasError = true;
                }
            }

            if (hasError) {
                return;
            }
            
            fetch('{{ route('emi-collections.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    booking_id: this.form.booking_id,
                    amount: this.form.amount,
                    payment_mode: this.form.payment_mode,
                    receipt_date: this.form.receipt_date,
                    reference_no: this.form.reference_no,
                    bank_id: this.form.bank_id,
                    remarks: this.form.remarks,
                    collection_type: this.form.collection_type,
                    prepayment_option: this.form.prepayment_option,
                    reschedule_option: this.form.reschedule_option,
                    reschedule_reason: this.form.reschedule_reason,
                    new_count: this.form.new_count,
                    shift_months: this.form.shift_months
                })
            })
            .then(res => res.json().then(data => ({ ok: res.ok, status: res.status, data })))
            .then(({ ok, status, data }) => {
                if (ok && data.success) {
                    this.showToast(data.message, 'success');
                    this.closeCollectModal();
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                } else if (data.errors) {
                    this.errors = data.errors;
                } else if (data.error || data.message) {
                    const errMsg = data.error || data.message;
                    if (errMsg.toLowerCase().includes('exceeds remaining balance')) {
                        this.errors.amount = [errMsg];
                    } else {
                        this.showToast(errMsg, 'error');
                    }
                }
            })
            .catch(err => {
                console.error(err);
                this.showToast('Something went wrong. Please try again.', 'error');
            });
        },

        showToast(message, type = 'success') {
            this.toast.message = message;
            this.toast.type = type;
            this.toast.open = true;
            setTimeout(() => {
                this.toast.open = false;
            }, 3000);
        },

        amountInWords(amount) {
            if (!amount || isNaN(amount) || parseFloat(amount) <= 0) return '';
            const num = Math.floor(parseFloat(amount));
            const paise = Math.round((parseFloat(amount) - num) * 100);

            const units = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
                           'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
            const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

            function convert(n) {
                if (n < 20) return units[n];
                if (n < 100) return tens[Math.floor(n / 10)] + (n % 10 ? ' ' + units[n % 10] : '');
                if (n < 1000) return units[Math.floor(n / 100)] + ' Hundred' + (n % 100 ? ' ' + convert(n % 100) : '');
                if (n < 100000) return convert(Math.floor(n / 1000)) + ' Thousand' + (n % 1000 ? ' ' + convert(n % 1000) : '');
                if (n < 10000000) return convert(Math.floor(n / 100000)) + ' Lakh' + (n % 100000 ? ' ' + convert(n % 100000) : '');
                return convert(Math.floor(n / 10000000)) + ' Crore' + (n % 10000000 ? ' ' + convert(n % 10000000) : '');
            }

            let words = convert(num);
            if (!words) return '';
            let result = 'IN WORDS: ' + words.toUpperCase() + ' RUPEES';
            if (paise > 0) {
                result += ' AND ' + convert(paise).toUpperCase() + ' PAISE';
            }
            result += ' ONLY';
            return result;
        }
    };
}
</script>

@include('partials.amount-words-tooltip')

</x-erp-layout>
