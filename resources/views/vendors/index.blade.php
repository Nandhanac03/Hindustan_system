<x-erp-layout title="Vendor Master - HindustanERP" headerTitle="Masters > Vendor Master">

    <div class="max-w-[1800px] mx-auto space-y-6" x-data="vendorMasterApp()">

        <!-- Breadcrumb & Top Action Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="text-xs font-bold text-slate-400 tracking-wide uppercase flex items-center gap-2">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-600 transition">Home</a>
                <span class="text-slate-300">›</span>
                <span>Site Expense Management</span>
                <span class="text-slate-300">›</span>
                <span class="text-[#a38c29] font-black">Vendor Master</span>
            </div>

            <div class="flex items-center gap-2.5 self-start sm:self-auto">
                <a href="{{ route('site-expenses.index') }}" 
                   class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-100 hover:bg-slate-200 px-4 py-2.5 text-xs font-bold text-slate-700 transition flex-shrink-0 uppercase tracking-wider">
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>Site Expenses</span>
                </a>
                <button type="button" @click="openAddModalFunc()"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#a38c29] hover:bg-[#8a741f] px-5 py-2.5 text-xs font-extrabold text-white shadow-md shadow-[#a38c29]/20 transition-all duration-200 flex-shrink-0 uppercase tracking-wider cursor-pointer">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                    <span>Add Vendor</span>
                </button>
            </div>
        </div>

        <!-- Flash & Error Notifications -->
        @if(session('status') || session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-250 text-emerald-800 text-xs font-bold uppercase tracking-wide flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ session('status') ?? session('success') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-emerald-800 hover:opacity-75 font-black text-sm">✕</button>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold uppercase tracking-wide flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-rose-600 hover:opacity-75 font-black text-sm">✕</button>
            </div>
        @endif

        {{-- Validation errors are handled directly within the modal to prevent page disruption --}}


        <!-- Executive KPI Summary Cards (Exact Match to Picture 2 Style & Matched Ash Color) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Card 1: Total Vendors --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#a38c29]/50 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(163,140,41,0.15)] cursor-default">
                <div class="flex items-center justify-between mb-3 relative z-10">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 shrink-0 rounded-full bg-amber-50 flex items-center justify-center text-[#a38c29] border border-amber-200/60 transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">TOTAL VENDORS</span>
                    </div>
                    <span class="text-[9px] text-amber-700 font-bold bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200 uppercase tracking-wider">All</span>
                </div>
                
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-slate-900 font-mono tracking-tight block group-hover:text-slate-800 transition-colors duration-300" x-text="filteredVendors().length"></span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Registered Procurement Vendors</p>
                </div>
            </div>

            {{-- Card 2: Active Vendors --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-blue-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-blue-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(59,130,246,0.15)] cursor-default">
                <div class="flex items-center justify-between mb-3 relative z-10">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 shrink-0 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 border border-blue-100/60 transition-all duration-300 group-hover:bg-blue-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">ACTIVE VENDORS</span>
                    </div>
                    <span class="text-[9px] text-blue-700 font-bold bg-blue-50 px-2 py-0.5 rounded-md border border-blue-200 uppercase tracking-wider">Active</span>
                </div>
                
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-blue-600 font-mono tracking-tight block group-hover:text-blue-700 transition-colors duration-300" x-text="getActiveVendorsCount()"></span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Ready for Site Expense Tagging</p>
                </div>
            </div>

            {{-- Card 3: GST Registered --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-emerald-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(16,185,129,0.15)] cursor-default">
                <div class="flex items-center justify-between mb-3 relative z-10">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 shrink-0 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100/60 transition-all duration-300 group-hover:bg-emerald-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">GST REGISTERED</span>
                    </div>
                    <span class="text-[9px] text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200 uppercase tracking-wider">Verified</span>
                </div>
                
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-emerald-600 font-mono tracking-tight block group-hover:text-emerald-700 transition-colors duration-300" x-text="getGstVendorsCount()"></span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium" x-text="getGstPercentage() + '% Tax Compliant'"></p>
                </div>
            </div>

            {{-- Card 4: Total Expense Billed --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-rose-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-rose-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(244,63,94,0.15)] cursor-default">
                <div class="flex items-center justify-between mb-3 relative z-10">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 shrink-0 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 border border-rose-100/60 transition-all duration-300 group-hover:bg-rose-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">TOTAL BILLED</span>
                    </div>
                    <span class="text-[9px] text-rose-700 font-bold bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200 uppercase tracking-wider">Amount</span>
                </div>
                
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-rose-600 font-mono tracking-tight block group-hover:text-rose-700 transition-colors duration-300"><span class="inline-block cursor-help" :data-amt-words="Number(getTotalBilledAmount() || 0)" x-text="'₹' + numberFormat(getTotalBilledAmount())"></span></span>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Site Expenses Billed</p>
                </div>
            </div>
        </div>

        {{-- Search & Filter Panel (1 Row, Instant Live Filtering without Page Reload, Picture 2 Matched Reset Button) --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm transition-all">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 w-full">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 flex-1 w-full">
                    
                    {{-- 1. Searchable Vendor Select Dropdown (4 cols) --}}
                    <div class="relative sm:col-span-4" @click.outside="openVendorDropdown = false">
                        <button type="button" @click="openVendorDropdown = !openVendorDropdown; if(openVendorDropdown) { gstStatusOpen = false; $nextTick(() => $refs.vendorSearchInput?.focus()); }" 
                                class="erp-dropdown-trigger"
                                :class="openVendorDropdown ? 'active' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                <span class="truncate text-xs font-bold" :class="selectedVendorId ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'" x-text="getSelectedVendorLabel()"></span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="selectedVendorId">
                                    <span @click.stop="selectedVendorId = ''; vendorDropdownSearch = '';" 
                                          class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" 
                                          title="Clear vendor selection">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="{ 'rotate-180': openVendorDropdown }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </div>
                        </button>

                        <!-- Searchable Dropdown Menu -->
                        <div x-show="openVendorDropdown" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover p-2 space-y-2" 
                             style="display: none;">
                            
                            <div class="relative group">
                                <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none">
                                    <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                </div>
                                <input x-ref="vendorSearchInput" 
                                       type="text" 
                                       x-model="vendorDropdownSearch" 
                                       placeholder="Type vendor name, code, contact to search..." 
                                       class="w-full pl-8 pr-7 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#a38c29] focus:bg-white transition"
                                       @keydown.escape="openVendorDropdown = false">
                                <template x-if="vendorDropdownSearch">
                                    <button type="button" @click="vendorDropdownSearch = ''; $refs.vendorSearchInput.focus();" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs font-bold cursor-pointer">✕</button>
                                </template>
                            </div>

                            <div class="max-h-60 overflow-y-auto space-y-1 text-xs font-semibold divide-y divide-slate-100">
                                {{-- All Vendors Option --}}
                                <div @click="selectedVendorId = ''; openVendorDropdown = false; vendorDropdownSearch = '';" 
                                     class="erp-dropdown-option"
                                     :class="!selectedVendorId ? 'selected-all' : ''">
                                    <span>All Vendors</span>
                                    <span class="text-[10px] text-slate-400 font-mono" x-text="'(' + (allVendors ? allVendors.length : 0) + ')'"></span>
                                </div>
                                
                                {{-- Filtered Vendor List Items --}}
                                <template x-for="v in getFilteredVendorsList(vendorDropdownSearch)" :key="v.id">
                                    <div @click="selectedVendorId = v.id; openVendorDropdown = false; vendorDropdownSearch = '';" 
                                         class="erp-dropdown-option justify-between"
                                         :class="selectedVendorId == v.id ? 'selected' : ''">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 truncate">
                                                <template x-if="v.vendor_code">
                                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono font-bold text-slate-600 shrink-0" x-text="v.vendor_code"></span>
                                                </template>
                                                <span class="truncate font-bold text-slate-800" x-text="v.name"></span>
                                            </div>
                                            <div class="flex items-center gap-2 text-[10px] text-slate-400 font-normal mt-0.5">
                                                <span x-show="v.contact_person" x-text="v.contact_person"></span>
                                                <span x-show="v.phone" x-text="v.phone"></span>
                                            </div>
                                        </div>
                                        <div class="text-right shrink-0 flex flex-col items-end">
                                            <template x-if="v.gstin">
                                                <span class="text-[9px] font-mono text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200/60" x-text="v.gstin"></span>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                                
                                <div x-show="getFilteredVendorsList(vendorDropdownSearch).length === 0" class="px-3 py-4 text-center text-slate-400 text-xs italic">
                                    No vendors found matching "<span class="font-bold text-slate-600" x-text="vendorDropdownSearch"></span>"
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. General Keyword Search (5 cols) --}}
                    <div class="relative group sm:col-span-5">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                            <svg class="w-4 h-4 text-[#a38c29] group-focus-within:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="text" x-model="searchQuery" placeholder="Search Vendor Name, Code, Phone, GSTIN, PAN..."
                               class="w-full pl-10 pr-10 erp-search-input">
                        <template x-if="searchQuery">
                            <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center">
                                <button type="button" @click="searchQuery = ''"
                                       class="p-1 rounded-md bg-slate-200/70 hover:bg-rose-500 hover:text-white text-slate-600 transition cursor-pointer" title="Clear Search">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </template>
                    </div>

                    {{-- 3. GST Status Filter (Custom Gold Popover - 3 cols) --}}
                    <div class="relative w-full sm:col-span-3" @click.outside="gstStatusOpen = false">
                        <button type="button"
                                @click="gstStatusOpen = !gstStatusOpen; if(gstStatusOpen) { openVendorDropdown = false; }"
                                class="erp-dropdown-trigger"
                                :class="gstStatusOpen ? 'active' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                                <span class="truncate text-xs font-bold"
                                      :class="gstStatus ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getGstStatusLabel()">All GST Status</span>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="gstStatus">
                                    <span @click.stop="selectGstStatus('')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="gstStatusOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        {{-- GST Status Popover Menu --}}
                        <div x-show="gstStatusOpen" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover"
                             style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                <div @click="selectGstStatus('')"
                                     class="erp-dropdown-option"
                                     :class="!gstStatus ? 'selected-all' : ''">
                                    <span>All GST Status</span>
                                </div>
                                <div @click="selectGstStatus('with_gst')"
                                     class="erp-dropdown-option"
                                     :class="gstStatus === 'with_gst' ? 'selected' : ''">
                                    <span>With GSTIN Only</span>
                                </div>
                                <div @click="selectGstStatus('without_gst')"
                                     class="erp-dropdown-option"
                                     :class="gstStatus === 'without_gst' ? 'selected' : ''">
                                    <span>Without GSTIN</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Single Unified Reset Filters Button (Picture 2 Signature Gold Gradient) --}}
                <button type="button" @click="resetFilters()"
                   class="inline-flex items-center justify-center gap-2 rounded-xl theme-btn px-5 h-[38px] text-xs font-extrabold flex-shrink-0 uppercase tracking-wider group active:scale-95 cursor-pointer whitespace-nowrap">
                    <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>RESET FILTERS</span>
                </button>
            </div>
        </div>

        <!-- Master Table Card -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col">
            {{-- Table Header Box (Exact Picture 2 Corporate Standard) --}}
            <div class="px-6 py-4 bg-slate-50/60 border-b border-slate-200/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-[#a38c29]/10 text-[#a38c29] border border-[#a38c29]/20 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xs font-black text-slate-900 uppercase tracking-widest">Registered Vendors Directory</h2>
                        <p class="text-[11px] text-slate-500 font-medium mt-0.5 flex items-center gap-1.5 flex-wrap">
                            <span>Showing <strong class="text-slate-800 font-bold" x-text="filteredVendors().length"></strong> vendors</span>
                            <span x-show="selectedVendorId">for <strong class="text-[#8a7522] font-bold" x-text="getSelectedVendorName()"></strong></span>
                            <span x-show="!selectedVendorId">across <strong class="text-slate-700 font-bold">all registered vendors</strong></span>
                            <span x-show="gstStatus === 'with_gst'">with <strong class="text-[#8a7522] font-bold">verified GSTIN</strong></span>
                            <span x-show="gstStatus === 'without_gst'">without <strong class="text-slate-700 font-bold">GST registration</strong></span>
                            <span x-show="searchQuery">matching "<span class="font-bold text-slate-800" x-text="searchQuery"></span>"</span>
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 self-end sm:self-auto">
                    <span class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Filtered Count:</span>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-slate-50 border border-slate-200 text-slate-800 shadow-2xs"
                          x-text="filteredVendors().length + ' Entries'">
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto custom-scrollbar">
                <table id="vendors-master-table" class="w-full text-xs text-left border-collapse min-w-[1100px]">
                    <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider">
                        <tr class="erp-table-header border-b border-slate-700 text-left">
                            <th class="px-5 py-3.5 border-r border-slate-600 whitespace-nowrap w-14 text-center">SL NO</th>
                            <th class="px-5 py-3.5 border-r border-slate-600 whitespace-nowrap">VENDOR CODE</th>
                            <th class="px-5 py-3.5 border-r border-slate-600 whitespace-nowrap">VENDOR / FIRM NAME</th>
                            <th class="px-5 py-3.5 border-r border-slate-600 whitespace-nowrap">TAX IDENTIFIERS (GST / PAN)</th>
                            <th class="px-5 py-3.5 border-r border-slate-600 whitespace-nowrap">CONTACT DETAILS</th>
                            <th class="px-5 py-3.5 border-r border-slate-600 whitespace-nowrap">BANKING DETAILS</th>
                            <th class="px-5 py-3.5 border-r border-slate-600 whitespace-nowrap text-center">EXPENSES BILLED</th>
                            <th class="px-5 py-3.5 text-center w-24">ACTION</th>
                        </tr>
                    </thead>
                    <tbody id="vendors-master-tbody" class="divide-y divide-slate-100 font-medium text-slate-700">
                        <template x-for="(vendor, index) in filteredVendors()" :key="vendor.id">
                            <tr class="transition hover:bg-[#faf7eb]">
                                <td class="px-5 py-4 font-bold text-slate-400 text-center" x-text="index + 1"></td>

                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[10px] font-mono font-bold bg-amber-50 text-[#7a671b] border border-amber-200/80" x-text="vendor.vendor_code">
                                    </span>
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-[#a38c29] text-white flex items-center justify-center font-black text-xs shrink-0 shadow-xs"
                                             x-text="(vendor.name || '').substring(0, 2).toUpperCase()">
                                        </div>
                                        <div>
                                            <strong class="text-slate-900 font-extrabold text-xs block uppercase" x-text="vendor.name"></strong>
                                            <span class="text-[10px] text-slate-400 font-bold block" x-text="vendor.contact_person || 'REGISTERED VENDOR'"></span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="space-y-0.5 text-[11px]">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-[9px] font-bold text-slate-400 uppercase w-7">GST:</span>
                                            <template x-if="vendor.gstin">
                                                <span class="font-mono font-bold text-slate-800 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200" x-text="vendor.gstin"></span>
                                            </template>
                                            <template x-if="!vendor.gstin">
                                                <span class="text-slate-400 italic">Unregistered</span>
                                            </template>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-[9px] font-bold text-slate-400 uppercase w-7">PAN:</span>
                                            <template x-if="vendor.pan">
                                                <span class="font-mono font-bold text-slate-800 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200" x-text="vendor.pan"></span>
                                            </template>
                                            <template x-if="!vendor.pan">
                                                <span class="text-slate-400 italic">N/A</span>
                                            </template>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="space-y-1 text-xs">
                                        <div class="flex items-center gap-1.5 font-bold text-slate-800" x-show="vendor.phone">
                                            <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                            <span x-text="vendor.phone"></span>
                                        </div>
                                        <div class="flex items-center gap-1.5 text-slate-500 font-semibold" x-show="vendor.email">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                            <span x-text="vendor.email"></span>
                                        </div>
                                        <span class="text-slate-400 italic" x-show="!vendor.phone && !vendor.email">No contact specified</span>
                                    </div>
                                </td>

                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="space-y-0.5 text-xs">
                                        <div class="font-bold text-slate-800" x-show="vendor.bank_name" x-text="vendor.bank_name"></div>
                                        <div class="font-mono text-[10px] text-slate-500" x-show="vendor.bank_name" x-text="'A/c: ' + (vendor.account_number || '—')"></div>
                                        <span class="text-slate-400 italic" x-show="!vendor.bank_name">No bank specified</span>
                                    </div>
                                </td>

                                <td class="px-5 py-4 text-center">
                                    <div class="inline-flex flex-col items-center justify-center p-2 bg-slate-50 border border-slate-200/80 rounded-xl min-w-[90px]">
                                        <span class="text-[10px] font-black text-slate-900 font-mono" x-text="(vendor.site_expenses_count || 0) + ' Expenses'"></span>
                                        <span class="text-[9px] font-mono font-bold text-slate-500 inline-block cursor-help" :data-amt-words="Number(vendor.total_billed || 0)" x-text="'₹' + numberFormat(vendor.total_billed || 0)"></span>
                                    </div>
                                </td>

                                <td class="px-5 py-4 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <!-- View Modal Button (Icon Only) -->
                                        <button type="button" @click="openViewModalFunc(vendor)"
                                                class="p-2 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29]/20 text-[#a38c29] hover:text-[#8a7522] transition inline-flex items-center justify-center shadow-sm cursor-pointer group active:scale-95" 
                                                title="View Vendor Details">
                                            <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </button>
                                        
                                        <!-- Edit Modal Button (Icon Only) -->
                                        <button type="button" @click="openEditModalFunc(vendor)" 
                                                class="p-2 rounded-lg bg-[#09876B]/10 hover:bg-[#09876B]/20 text-[#09876B] hover:text-[#076852] transition inline-flex items-center justify-center shadow-sm cursor-pointer group active:scale-95" 
                                                title="Edit Vendor">
                                            <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="filteredVendors().length === 0">
                            <td colspan="8" class="px-6 py-12 text-center text-slate-400 italic">
                                No registered vendors found matching the filter criteria.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- 1. ADD / EDIT VENDOR POPUP MODAL (WIDER & COMPACT HEIGHT) -->
        <!-- ========================================== -->
        <div x-show="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs" style="display: none;" x-transition.opacity>
            <div @click.away="showModal = false" class="bg-white rounded-2xl shadow-2xl overflow-hidden w-full max-w-4xl flex flex-col my-auto max-h-[92vh]">
                
                {{-- Executive Dark Gradient Header Matching Contractor Master --}}
                <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-slate-800 to-[#2c281b] px-6 py-4 flex-shrink-0 border-b border-amber-500/20">
                    <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="relative z-10 flex items-center justify-between">
                        <div>
                            <p class="text-[#a38c29] text-[10px] font-black uppercase tracking-widest mb-0.5">
                                TABASCO HINDUSTAN VENDOR MASTER
                            </p>
                            <h2 class="text-base sm:text-lg font-black text-white uppercase tracking-wider" x-text="isEdit ? 'Edit Vendor Details' : 'Add New Vendor'"></h2>
                        </div>
                        <button type="button" @click="showModal = false" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-slate-300 hover:text-white flex items-center justify-center transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Form Body --}}
                <form x-ref="vendorForm"
                      :action="isEdit ? ('{{ url('/vendors') }}/' + currentVendor?.id) : '{{ route('vendors.store') }}'" 
                      method="POST" 
                      novalidate
                      @submit.prevent="submitVendorForm($event)"
                      class="flex flex-col flex-1 overflow-hidden">
                    @csrf
                    <template x-if="isEdit">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    {{-- Server Error Alert Box inside Modal --}}
                    <div x-show="Object.keys(serverErrors).length > 0" x-cloak class="mx-6 mt-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between shadow-2xs">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Please check and correct the highlighted fields below.</span>
                        </div>
                        <button type="button" @click="serverErrors = {}" class="text-rose-500 hover:text-rose-700 font-bold cursor-pointer">✕</button>
                    </div>

                    <div class="p-5 sm:p-6 overflow-y-auto font-sans text-xs bg-slate-50/50 flex-1 space-y-4" @scroll.passive="modalStatusOpen = false">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            
                            <!-- ── LEFT COLUMN: Basic & Contact Details ── -->
                            <div class="bg-white rounded-xl p-4 border border-slate-200/90 shadow-2xs space-y-3">
                                <div class="flex items-center gap-2 pb-2 border-b border-slate-100 text-slate-800 font-extrabold text-[10.5px] uppercase tracking-wider">
                                    <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                    <span>General &amp; Contact Information</span>
                                </div>

                                <!-- Vendor / Business Name -->
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">Vendor / Business Name <span class="text-rose-500 font-bold">*</span></label>
                                    <input type="text" name="name" x-model="form.name" required placeholder="e.g. Apex Hardware & Cement Supplies"
                                           class="w-full px-3 py-2 bg-slate-50 border rounded-xl text-xs font-bold text-slate-900 outline-none transition"
                                           :class="(hasAttemptedSubmit && !form.name) || serverErrors.name ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/40 focus:border-[#a38c29]'">
                                    <p x-show="hasAttemptedSubmit && !form.name" class="mt-1 text-[10px] font-bold text-rose-600">The vendor name is required.</p>
                                    <template x-if="serverErrors.name">
                                        <p class="mt-1 text-[10px] font-bold text-rose-600" x-text="serverErrors.name[0]"></p>
                                    </template>
                                </div>

                                <!-- Contact Person & Phone Number -->
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">Contact Person</label>
                                        <input type="text" name="contact_person" x-model="form.contact_person" placeholder="e.g. Ramesh Kumar"
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/40 focus:border-[#a38c29] outline-none transition">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">Phone Number</label>
                                        <input type="text" name="phone" x-model="form.phone" placeholder="e.g. 9876543210"
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-semibold text-slate-900 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/40 focus:border-[#a38c29] outline-none transition">
                                    </div>
                                </div>

                                <!-- Email Address & Status -->
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">Email Address</label>
                                        <input type="email" name="email" x-model="form.email" placeholder="e.g. vendor@domain.com"
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/40 focus:border-[#a38c29] outline-none transition">
                                    </div>
                                    <div class="relative" @click.outside="modalStatusOpen = false">
                                        <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">Vendor Status</label>
                                        <input type="hidden" name="is_active" :value="form.is_active">
                                        <button type="button"
                                                @click="modalStatusOpen = !modalStatusOpen; if (modalStatusOpen) { const trg = $el; $nextTick(() => { modalStatusPopStyle = calcModalDropdownPos(trg, 140); }); }"
                                                class="erp-dropdown-trigger"
                                                :class="modalStatusOpen ? 'active' : ''"
                                                style="height: auto; padding: 0.5rem 0.75rem; line-height: 1rem; font-size: 0.75rem; background-color: #f6f5f4;">
                                            <span class="truncate font-bold text-slate-900" x-text="Number(form.is_active) === 1 ? 'Active' : 'Inactive'">Active</span>
                                            <svg class="w-4 h-4 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="modalStatusOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                        <div x-show="modalStatusOpen" x-cloak :style="modalStatusPopStyle" class="erp-dropdown-popover" style="display: none;">
                                            <div class="overflow-y-auto divide-y divide-slate-100">
                                                <div @click="form.is_active = 1; modalStatusOpen = false;"
                                                     class="erp-dropdown-option"
                                                     :class="Number(form.is_active) === 1 ? 'selected' : ''">
                                                    <span>Active</span>
                                                </div>
                                                <div @click="form.is_active = 0; modalStatusOpen = false;"
                                                     class="erp-dropdown-option"
                                                     :class="Number(form.is_active) === 0 ? 'selected' : ''">
                                                    <span>Inactive</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Office Address -->
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">Office Address</label>
                                    <textarea name="address" x-model="form.address" rows="2" placeholder="Street, City, Postal Code..."
                                              class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/40 focus:border-[#a38c29] outline-none transition resize-none"></textarea>
                                </div>
                            </div>

                            <!-- ── RIGHT COLUMN: Tax Identifiers & Banking Details ── -->
                            <div class="bg-white rounded-xl p-4 border border-slate-200/90 shadow-2xs space-y-3">
                                <div class="flex items-center gap-2 pb-2 border-b border-slate-100 text-slate-800 font-extrabold text-[10.5px] uppercase tracking-wider">
                                    <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                    <span>Tax Identifiers &amp; Banking</span>
                                </div>

                                <!-- GSTIN Number & PAN Number -->
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider">GSTIN Number</label>
                                            <span class="text-[9px] font-mono font-bold px-1.5 py-0.2 rounded"
                                                  :class="form.gstin.length === 15 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : (form.gstin.length > 0 ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'text-slate-400')"
                                                  x-text="form.gstin.length > 0 ? (form.gstin.length + '/15' + (form.gstin.length === 15 ? ' ✓' : '')) : '15 chars'"></span>
                                        </div>
                                        <input type="text" name="gstin" x-model="form.gstin" 
                                               @input="handleGstinInput($event)"
                                               @blur="gstinTouched = true"
                                               placeholder="33AABCB1234C1Z5" maxlength="15"
                                               class="w-full px-3 py-2 bg-slate-50 border rounded-xl text-xs font-mono font-bold text-slate-900 outline-none transition uppercase"
                                               :class="(isGstinInvalid() || serverErrors.gstin) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/20' : (form.gstin.length === 15 ? 'border-emerald-500 ring-1 ring-emerald-500/20 bg-emerald-50/10' : 'border-slate-200 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/40 focus:border-[#a38c29]')">
                                        
                                        <!-- GSTIN 15-Digit Validation Alert inside Modal -->
                                        <p x-show="isGstinInvalid()" class="mt-1 text-[10px] font-bold text-rose-600 flex items-center gap-1">
                                            <svg class="w-3 h-3 text-rose-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                            <span>GSTIN must be exactly 15 characters (currently <span x-text="form.gstin.length"></span>/15).</span>
                                        </p>
                                        <template x-if="serverErrors.gstin">
                                            <p class="mt-1 text-[10px] font-bold text-rose-600 flex items-center gap-1" x-text="serverErrors.gstin[0]"></p>
                                        </template>
                                    </div>

                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider">PAN Number</label>
                                            <span class="text-[9px] font-mono text-slate-400">10 chars</span>
                                        </div>
                                        <input type="text" name="pan" x-model="form.pan" 
                                               @input="form.pan = ($event.target.value || '').toUpperCase().replace(/[^A-Z0-9]/g, '')"
                                               placeholder="AABCB1234C" maxlength="10"
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-900 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/40 focus:border-[#a38c29] outline-none transition uppercase">
                                    </div>
                                </div>

                                <!-- Bank Name & Account Number -->
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">Bank Name</label>
                                        <input type="text" name="bank_name" x-model="form.bank_name" placeholder="e.g. State Bank of India"
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/40 focus:border-[#a38c29] outline-none transition">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">Account Number</label>
                                        <input type="text" name="account_number" x-model="form.account_number" placeholder="e.g. 10023456789"
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-900 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/40 focus:border-[#a38c29] outline-none transition">
                                    </div>
                                </div>

                                <!-- IFSC Code & Branch Name -->
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">IFSC Code</label>
                                        <input type="text" name="ifsc_code" x-model="form.ifsc_code" 
                                               @input="form.ifsc_code = ($event.target.value || '').toUpperCase().replace(/[^A-Z0-9]/g, '')"
                                               placeholder="e.g. SBIN0001234" maxlength="11"
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold uppercase text-slate-900 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/40 focus:border-[#a38c29] outline-none transition">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">Branch Name</label>
                                        <input type="text" name="branch" x-model="form.branch" placeholder="e.g. MG Road Branch"
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/40 focus:border-[#a38c29] outline-none transition">
                                    </div>
                                </div>

                            </div>

                        </div>

                    </div>

                    {{-- Modal Fixed Footer --}}
                    <div class="px-6 py-3.5 border-t border-slate-200 flex items-center justify-end gap-3 bg-slate-100 flex-shrink-0">
                        <button type="button" @click="showModal = false" class="px-5 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-extrabold rounded-xl uppercase transition cursor-pointer">CANCEL</button>
                        <button type="submit" :disabled="isSubmitting"
                                class="px-6 py-2 bg-[#a38c29] hover:bg-[#8a741f] text-white text-xs font-extrabold rounded-xl uppercase transition shadow-md cursor-pointer flex items-center gap-2 active:scale-95 disabled:opacity-50">
                            <svg x-show="isSubmitting" class="w-3.5 h-3.5 animate-spin text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            <span x-text="isSubmitting ? 'SAVING...' : (isEdit ? 'UPDATE VENDOR' : 'SAVE VENDOR')"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- 2. VIEW VENDOR DETAIL POPUP MODAL -->
        <!-- ========================================== -->
        <div x-show="showViewModal" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs" style="display: none;"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">
            <div @click.away="showViewModal = false"
                 class="bg-white rounded-2xl shadow-2xl overflow-hidden w-full max-w-2xl flex flex-col my-auto max-h-[92vh]"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">
                
                {{-- Header --}}
                <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-slate-800 to-[#2c281b] px-6 py-4 flex-shrink-0 border-b border-amber-500/20">
                    <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="relative z-10 flex items-center justify-between">
                        <div>
                            <p class="text-[#a38c29] text-[10px] font-bold uppercase tracking-widest mb-0.5">VENDOR PROFILE</p>
                            <h2 class="text-base font-extrabold text-white uppercase tracking-wider" x-text="viewVendor?.name || 'Vendor Details'"></h2>
                            <p class="text-slate-400 text-[10px] font-mono mt-0.5" x-text="viewVendor?.vendor_code || ''"></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <template x-if="viewVendor?.is_active">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 uppercase tracking-wider">Active</span>
                            </template>
                            <template x-if="!viewVendor?.is_active">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30 uppercase tracking-wider">Inactive</span>
                            </template>
                            <button type="button" @click="showViewModal = false" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-slate-300 hover:text-white flex items-center justify-center transition cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Body --}}
                <div class="p-5 sm:p-6 space-y-3.5 max-h-[75vh] overflow-y-auto bg-slate-50/50 text-xs flex-1">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        {{-- Contact Info --}}
                        <div class="p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-2">
                            <p class="text-[10px] font-extrabold text-slate-600 uppercase tracking-wider mb-1 flex items-center gap-1.5 border-b border-slate-100 pb-1.5">
                                <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span>Contact Details</span>
                            </p>
                            <div class="space-y-1.5">
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">Contact Person:</span>
                                    <span class="font-bold text-slate-800" x-text="viewVendor?.contact_person || '—'"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">Phone:</span>
                                    <span class="font-bold text-slate-800 font-mono" x-text="viewVendor?.phone || '—'"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">Email:</span>
                                    <span class="font-semibold text-slate-800 truncate max-w-[170px]" x-text="viewVendor?.email || '—'"></span>
                                </div>
                                <div class="pt-1 border-t border-slate-100" x-show="viewVendor?.address">
                                    <span class="text-slate-400 text-[9.5px] uppercase font-bold block mb-0.5">Address:</span>
                                    <p class="text-slate-700 text-[11px] font-medium leading-relaxed" x-text="viewVendor?.address"></p>
                                </div>
                            </div>
                        </div>

                        {{-- Tax Info & Banking --}}
                        <div class="p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-2">
                            <p class="text-[10px] font-extrabold text-slate-600 uppercase tracking-wider mb-1 flex items-center gap-1.5 border-b border-slate-100 pb-1.5">
                                <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                <span>Tax Identifiers &amp; Bank</span>
                            </p>
                            <div class="space-y-1.5">
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">GSTIN:</span>
                                    <template x-if="viewVendor?.gstin">
                                        <span class="font-mono font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200" x-text="viewVendor?.gstin"></span>
                                    </template>
                                    <template x-if="!viewVendor?.gstin">
                                        <span class="text-slate-400 italic">Unregistered</span>
                                    </template>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">PAN:</span>
                                    <span class="font-mono font-bold text-slate-700" x-text="viewVendor?.pan || '—'"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">Bank:</span>
                                    <span class="font-bold text-slate-800 truncate max-w-[170px]" x-text="viewVendor?.bank_name || '—'"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">A/C No:</span>
                                    <span class="font-mono font-bold text-slate-800" x-text="viewVendor?.account_number || '—'"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-400 text-[10px] uppercase font-bold">IFSC &amp; Branch:</span>
                                    <span class="font-mono font-bold text-slate-700 text-[11px]" x-text="(viewVendor?.ifsc_code || '—') + (viewVendor?.branch ? ' (' + viewVendor.branch + ')' : '')"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Billing Summary (White & Theme Color Light Shade) --}}
                    <div class="p-3.5 rounded-xl bg-gradient-to-r from-amber-50/80 via-white to-amber-50/40 border border-[#a38c29]/30 shadow-2xs flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-[#a38c29]/10 border border-[#a38c29]/25 flex items-center justify-center text-[#a38c29] shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <div>
                                <p class="text-[10px] font-extrabold text-[#8a7522] uppercase tracking-wider mb-0.5">Total Expenses Billed</p>
                                <p class="text-lg font-black text-slate-900 font-mono leading-tight"><span class="inline-block cursor-help" :data-amt-words="Number(viewVendor?.total_billed || 0)" x-text="'₹ ' + numberFormat(viewVendor?.total_billed || 0)"></span></p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider mb-0.5">Expense Count</p>
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#a38c29]/10 text-[#8a7522] border border-[#a38c29]/25 text-xs font-black font-mono" x-text="(viewVendor?.site_expenses_count || 0) + ' Bills'"></span>
                        </div>
                    </div>

                </div>

                {{-- Footer --}}
                <div class="px-6 py-3.5 border-t border-slate-200 flex items-center justify-between bg-slate-100 flex-shrink-0">
                    <button type="button" @click="openEditModalFunc(viewVendor); showViewModal = false" class="px-5 py-2 bg-[#a38c29] hover:bg-[#8a741f] text-white text-xs font-extrabold rounded-xl uppercase transition shadow-md cursor-pointer flex items-center gap-2">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Edit Vendor</span>
                    </button>
                    <button type="button" @click="showViewModal = false" class="px-5 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-extrabold rounded-xl uppercase transition cursor-pointer">CLOSE</button>
                </div>
            </div>
        </div>

    </div>

    <script>
        function vendorMasterApp() {
            return {
                showModal: {{ $errors->any() ? 'true' : 'false' }},
                showViewModal: false,
                viewVendor: null,
                isEdit: {{ old('_method') === 'PUT' ? 'true' : 'false' }},
                currentVendor: null,
                selectedVendorId: '',
                openVendorDropdown: false,
                vendorDropdownSearch: '',
                searchQuery: '',
                gstStatus: '',
                gstStatusOpen: false,
                allVendors: @json($vendors ?? []),
                isLoading: false,
                isSubmitting: false,
                hasAttemptedSubmit: {{ $errors->any() ? 'true' : 'false' }},
                gstinTouched: false,
                serverErrors: @json($errors->toArray()),

                selectGstStatus(status) {
                    this.gstStatus = status;
                    this.gstStatusOpen = false;
                },
                getGstStatusLabel() {
                    if (this.gstStatus === 'with_gst') return 'With GSTIN Only';
                    if (this.gstStatus === 'without_gst') return 'Without GSTIN';
                    return 'All GST Status';
                },
                modalStatusOpen: false,
                modalStatusPopStyle: '',
                calcModalDropdownPos(el, maxH = 140) {
                    if (!el) return '';
                    const rect = el.getBoundingClientRect();
                    const spaceBelow = Math.max(100, window.innerHeight - rect.bottom - 12);
                    const height = Math.min(maxH, spaceBelow);
                    return `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; right: auto; width: ${rect.width}px; max-height: ${height}px; margin-top: 0; z-index: 100005;`;
                },

                form: {
                    name: '{{ old('name', '') }}',
                    contact_person: '{{ old('contact_person', '') }}',
                    phone: '{{ old('phone', '') }}',
                    email: '{{ old('email', '') }}',
                    gstin: '{{ old('gstin', '') }}',
                    pan: '{{ old('pan', '') }}',
                    address: '{{ old('address', '') }}',
                    bank_name: '{{ old('bank_name', '') }}',
                    account_number: '{{ old('account_number', '') }}',
                    ifsc_code: '{{ old('ifsc_code', '') }}',
                    branch: '{{ old('branch', '') }}',
                    is_active: {{ old('is_active', 1) }}
                },

                handleGstinInput(e) {
                    let val = (e.target.value || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
                    this.form.gstin = val;
                    // Auto-extract PAN if PAN field is empty and GSTIN has at least 12 characters
                    if (!this.form.pan && val.length >= 12) {
                        const panCandidate = val.substring(2, 12);
                        if (/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/.test(panCandidate)) {
                            this.form.pan = panCandidate;
                        }
                    }
                    if (this.serverErrors.gstin) {
                        delete this.serverErrors.gstin;
                    }
                },

                isGstinInvalid() {
                    if (this.serverErrors && this.serverErrors.gstin) return true;
                    if (this.hasAttemptedSubmit || this.gstinTouched) {
                        if (this.form.gstin && this.form.gstin.trim().length > 0 && this.form.gstin.trim().length !== 15) {
                            return true;
                        }
                    }
                    return false;
                },

                validateVendor() {
                    this.hasAttemptedSubmit = true;
                    this.serverErrors = {};

                    let isValid = true;
                    if (!this.form.name || !this.form.name.trim()) {
                        isValid = false;
                    }
                    if (this.form.gstin && this.form.gstin.trim().length !== 15) {
                        isValid = false;
                    }
                    return isValid;
                },

                async submitVendorForm(event) {
                    this.hasAttemptedSubmit = true;
                    this.serverErrors = {};

                    if (!this.validateVendor()) {
                        return false;
                    }

                    this.isSubmitting = true;
                    const formEl = this.$refs.vendorForm;
                    const url = this.isEdit && this.currentVendor ? `{{ url('/vendors') }}/${this.currentVendor.id}` : `{{ route('vendors.store') }}`;
                    const formData = new FormData(formEl);

                    try {
                        const response = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
                            },
                            body: formData
                        });

                        if (response.status === 422) {
                            const data = await response.json();
                            this.serverErrors = data.errors || {};
                            this.isSubmitting = false;
                            return;
                        }

                        if (!response.ok) {
                            const errorText = await response.text();
                            console.error('Server error:', errorText);
                            alert('An unexpected error occurred while saving the vendor. Please try again.');
                            this.isSubmitting = false;
                            return;
                        }

                        const data = await response.json().catch(() => ({}));

                        // Close Add/Edit vendor modal immediately
                        this.showModal = false;

                        // Trigger the professional success modal toast (exact match to broker registration)
                        if (window.showSuccessModal) {
                            const title = this.isEdit ? 'Vendor Updated!' : 'Vendor Registered!';
                            const badge = this.isEdit ? 'Vendor Profile Modified' : 'Vendor Profile Created';
                            const subtitle = this.isEdit ? 'Vendor profile updated successfully.' : 'Vendor profile registered successfully.';
                            const text = data.message || (this.isEdit ? 'Vendor profile updated successfully.' : 'Vendor profile registered successfully with linked liability ledger account.');
                            window.showSuccessModal(title, badge, subtitle, text);
                        }

                        // Smoothly refresh page data after showing the toast
                        setTimeout(() => {
                            window.location.reload();
                        }, 1200);
                    } catch (err) {
                        console.error('Submit error:', err);
                        formEl.submit();
                    } finally {
                        this.isSubmitting = false;
                    }
                },

                getSelectedVendorName() {
                    if (!this.selectedVendorId) return 'All Vendors';
                    const v = this.allVendors.find(x => x.id == this.selectedVendorId);
                    return v ? v.name : 'All Vendors';
                },

                getSelectedVendorLabel() {
                    if (!this.selectedVendorId) return 'Search & Select Vendor...';
                    const v = this.allVendors.find(x => x.id == this.selectedVendorId);
                    if (!v) return 'Search & Select Vendor...';
                    return (v.vendor_code ? v.vendor_code + ' ' : '') + v.name;
                },

                getFilteredVendorsList(search = '') {
                    if (!this.allVendors || !Array.isArray(this.allVendors)) return [];
                    if (!search || search.trim() === '') return this.allVendors;
                    const q = search.toLowerCase().trim();
                    return this.allVendors.filter(v =>
                        (v.name && v.name.toLowerCase().includes(q)) ||
                        (v.vendor_code && v.vendor_code.toLowerCase().includes(q)) ||
                        (v.contact_person && v.contact_person.toLowerCase().includes(q)) ||
                        (v.phone && v.phone.toLowerCase().includes(q)) ||
                        (v.gstin && v.gstin.toLowerCase().includes(q))
                    );
                },

                filteredVendors() {
                    let list = this.allVendors;
                    if (this.selectedVendorId) {
                        list = list.filter(v => v.id == this.selectedVendorId);
                    }
                    if (this.searchQuery) {
                        const q = this.searchQuery.toLowerCase().trim();
                        list = list.filter(v =>
                            (v.name && v.name.toLowerCase().includes(q)) ||
                            (v.vendor_code && v.vendor_code.toLowerCase().includes(q)) ||
                            (v.contact_person && v.contact_person.toLowerCase().includes(q)) ||
                            (v.phone && v.phone.toLowerCase().includes(q)) ||
                            (v.gstin && v.gstin.toLowerCase().includes(q)) ||
                            (v.pan && v.pan.toLowerCase().includes(q)) ||
                            (v.email && v.email.toLowerCase().includes(q)) ||
                            (v.bank_name && v.bank_name.toLowerCase().includes(q))
                        );
                    }
                    if (this.gstStatus === 'with_gst') {
                        list = list.filter(v => v.gstin && v.gstin.trim() !== '');
                    } else if (this.gstStatus === 'without_gst') {
                        list = list.filter(v => !v.gstin || v.gstin.trim() === '');
                    }
                    return list;
                },

                resetFilters() {
                    this.selectedVendorId = '';
                    this.searchQuery = '';
                    this.gstStatus = '';
                    this.vendorDropdownSearch = '';
                    this.openVendorDropdown = false;
                    this.gstStatusOpen = false;
                },

                getActiveVendorsCount() {
                    return this.filteredVendors().filter(v => v.is_active).length;
                },

                getGstVendorsCount() {
                    return this.filteredVendors().filter(v => v.gstin && v.gstin.trim() !== '').length;
                },

                getGstPercentage() {
                    const total = this.filteredVendors().length;
                    if (total === 0) return 0;
                    return Math.round((this.getGstVendorsCount() / total) * 100);
                },

                getTotalBilledAmount() {
                    return this.filteredVendors().reduce((acc, v) => acc + (parseFloat(v.total_billed) || 0), 0);
                },

                numberFormat(val) {
                    return (Math.abs(parseFloat(val)) || 0).toLocaleString('en-IN', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                },

                async fetchVendorsAjax() {
                    this.isLoading = true;
                    try {
                        const params = new URLSearchParams();
                        if (this.searchQuery) params.append('search', this.searchQuery);
                        if (this.gstStatus) params.append('gst_status', this.gstStatus);
                        const res = await fetch(`{{ route('vendors.index') }}?` + params.toString(), {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        const data = await res.json();
                        if (data && data.vendors) {
                            this.allVendors = data.vendors;
                        }
                    } catch (e) {
                        console.error('AJAX fetch error:', e);
                    } finally {
                        this.isLoading = false;
                    }
                },

                openAddModalFunc() {
                    this.modalStatusOpen = false;
                    this.hasAttemptedSubmit = false;
                    this.gstinTouched = false;
                    this.serverErrors = {};
                    this.isEdit = false;
                    this.currentVendor = null;
                    this.form = {
                        name: '',
                        contact_person: '',
                        phone: '',
                        email: '',
                        gstin: '',
                        pan: '',
                        address: '',
                        bank_name: '',
                        account_number: '',
                        ifsc_code: '',
                        branch: '',
                        is_active: 1
                    };
                    this.showModal = true;
                },

                openEditModalFunc(vendor) {
                    this.modalStatusOpen = false;
                    this.hasAttemptedSubmit = false;
                    this.gstinTouched = false;
                    this.serverErrors = {};
                    this.isEdit = true;
                    this.currentVendor = vendor;
                    this.form = {
                        name: vendor.name || '',
                        contact_person: vendor.contact_person || '',
                        phone: vendor.phone || '',
                        email: vendor.email || '',
                        gstin: vendor.gstin || '',
                        pan: vendor.pan || '',
                        address: vendor.address || '',
                        bank_name: vendor.bank_name || '',
                        account_number: vendor.account_number || '',
                        ifsc_code: vendor.ifsc_code || '',
                        branch: vendor.branch || '',
                        is_active: vendor.is_active ? 1 : 0
                    };
                    this.showModal = true;
                },

                openViewModalFunc(vendor) {
                    this.viewVendor = vendor;
                    this.showViewModal = true;
                }
            };
        }
    </script>
    @include('partials.amount-words-tooltip')
</x-erp-layout>
