<x-erp-layout title="Partner Management" headerTitle="Partner Management & Accounts">

<div class="max-w-[1800px] mx-auto space-y-6" x-data="partnerManagementApp()" x-init="init()">

    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="min-w-0 flex-1">
            <h1 class="text-lg font-bold text-slate-900 tracking-tight uppercase">Partner Management</h1>
            <p class="text-xs text-slate-500 mt-1">Manage project partners, configure capital/collections share percentages, and track capital accounts & statements.</p>
        </div>

        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 shrink-0">
            @if(isset($projects) && $projects->count() > 0)
                <div class="relative min-w-[240px]" x-data="{ open: false, search: '' }" @click.outside="open = false">
                    <button type="button"
                            @click="open = !open; if (open) { $nextTick(() => $refs.topPartnerProjSearch?.focus()); }"
                            class="erp-dropdown-trigger w-full h-[38px] bg-white border border-slate-200/90 hover:border-[#a38c29]/60 shadow-xs"
                            :class="open ? 'active ring-2 ring-[#a38c29]/25 border-[#a38c29]' : ''">
                        <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                            <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <span class="truncate text-xs font-extrabold uppercase tracking-wide text-slate-900">
                                {{ $dashboardProject ? $dashboardProject->name : 'Select Project' }}
                            </span>
                            @if($dashboardProject && $dashboardProject->is_active)
                                <span class="px-1.5 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[9px] font-black uppercase tracking-wider shrink-0">Active</span>
                            @endif
                        </div>
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0 ml-2 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="open" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="erp-dropdown-popover right-0 min-w-[280px] z-50">
                        <div class="p-2 border-b border-slate-100">
                            <input type="text" x-ref="topPartnerProjSearch" x-model="search" placeholder="Search project..."
                                   @keydown.escape="open = false"
                                   class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:border-[#a38c29] focus:outline-none">
                        </div>
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                            @foreach($projects as $p)
                                <a href="{{ route('partners.index', ['project_id' => $p->id]) }}"
                                   x-show="!search || {{ \Illuminate\Support\Js::from(strtolower($p->name)) }}.includes(search.toLowerCase())"
                                   class="erp-dropdown-option flex items-center justify-between gap-2 {{ ($dashboardProject && $dashboardProject->id == $p->id) ? 'selected' : '' }}">
                                    <span class="truncate font-bold text-xs">{{ $p->name }}</span>
                                    <span class="flex items-center gap-1.5 shrink-0">
                                        @if($p->is_active)
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-black uppercase">Active</span>
                                        @endif
                                        @if($dashboardProject && $dashboardProject->id == $p->id)
                                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        @endif
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
            <div x-data="{ open: false }" class="shrink-0">
                <button @click="open = true" 
                        class="h-[38px] inline-flex items-center gap-2 rounded-xl bg-[#a38c29] hover:bg-[#8e7a23] px-4 text-xs font-bold uppercase tracking-wide text-white shadow-md transition-all duration-200 hover:shadow-lg hover:-translate-y-0.5 cursor-pointer shrink-0 whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Register Partner</span>
                </button>

                {{-- Register Modal --}}
                <div x-show="open" 
                     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40"
                     style="display: none;">
                 <div @click.away="open = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-md flex flex-col relative z-10 animate-fade-in-up">
                    <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-4 border-b border-primary-500/10 rounded-t-2xl shrink-0">
                        <div class="absolute -top-12 -right-12 w-48 h-48 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                        <div class="relative z-10 flex items-center justify-between">
                            <h3 class="text-sm font-bold text-white uppercase tracking-wide">Register New Partner</h3>
                            <button @click="open = false" class="text-slate-400 hover:text-white transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>
                    
                    <div class="p-6">
                      <form action="{{ route('partners.store') }}" method="POST" class="space-y-4" x-data="{ errors: {}, name: '', regProjOpen: false, regProjId: '{{ $dashboardProject ? (string) $dashboardProject->id : (string) ($projects->first()?->id ?? '') }}', submitPartner(e) { if(!this.name || !String(this.name).trim()){ e.preventDefault(); this.errors = { name: ['The partner name field is required.'] }; return false; } } }" @submit="submitPartner($event)" novalidate>
                          @csrf
                          <div class="space-y-1.5">
                              <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wide block">Partner / Firm Name <span class="text-rose-500">*</span></label>
                              <input type="text" name="name" x-model="name" required placeholder="e.g. John Doe & Sons"
                                     :class="errors.name ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'erp-input'"
                                     class="w-full px-3 py-2.5 erp-input">
                              <template x-if="errors.name"><p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors.name) ? errors.name[0] : errors.name"></p></template>
                          </div>

                          <div class="grid grid-cols-2 gap-3">
                              <div class="space-y-1.5">
                                  <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wide block">Phone</label>
                                  <input type="text" name="phone" placeholder="+91 9876543210"
                                         class="w-full px-3 py-2.5 erp-input">
                              </div>
                              <div class="space-y-1.5">
                                  <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wide block">Email</label>
                                  <input type="email" name="email" placeholder="partner@email.com"
                                         class="w-full px-3 py-2.5 erp-input">
                              </div>
                          </div>

                          <div class="space-y-1.5 relative" @click.outside="regProjOpen = false">
                              <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wide block">Assign to Project</label>
                              <input type="hidden" name="project_id" :value="regProjId">
                              <button type="button"
                                      @click="regProjOpen = !regProjOpen"
                                      class="erp-dropdown-trigger w-full"
                                      :class="regProjOpen ? 'active' : ''">
                                  <div class="flex items-center gap-2 truncate min-w-0 flex-1">
                                      <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                      </svg>
                                      <span class="truncate text-xs font-bold text-slate-800" x-text="getProjectLabel(regProjId, '— No project assignment —')"></span>
                                  </div>
                                  <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="regProjOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                  </svg>
                              </button>

                              <div x-show="regProjOpen" x-cloak
                                   x-transition:enter="transition ease-out duration-150"
                                   x-transition:enter-start="opacity-0 translate-y-1"
                                   x-transition:enter-end="opacity-100 translate-y-0"
                                   x-transition:leave="transition ease-in duration-100"
                                   x-transition:leave-start="opacity-100 translate-y-0"
                                   x-transition:leave-end="opacity-0 translate-y-1"
                                   class="erp-dropdown-popover w-full z-[70]"
                                   style="display: none;">
                                  <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                      <div @click="regProjId = ''; regProjOpen = false"
                                           class="erp-dropdown-option"
                                           :class="!regProjId ? 'selected-all' : ''">
                                          <span>— No project assignment —</span>
                                      </div>
                                      <template x-for="proj in projects" :key="'reg_p_' + proj.id">
                                          <div @click="regProjId = String(proj.id); regProjOpen = false"
                                               class="erp-dropdown-option"
                                               :class="String(regProjId) === String(proj.id) ? 'selected' : ''">
                                              <span class="truncate" x-text="proj.name"></span>
                                              <span x-show="proj.is_active" class="text-[10px] text-emerald-600 font-bold shrink-0 ml-2">Active</span>
                                          </div>
                                      </template>
                                  </div>
                              </div>
                          </div>

                          <div class="space-y-1.5">
                              <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wide block">Initial Share % (0–100)</label>
                              <input type="number" name="share_pct" min="0" max="100" step="0.01" placeholder="e.g. 50"
                                     class="w-full px-3 py-2.5 erp-input">
                          </div>

                          <div class="pt-4 flex justify-end gap-2">
                              <button type="button" @click="open = false" 
                                      class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-550 text-xs font-bold rounded-xl transition uppercase tracking-wide">
                                  Cancel
                              </button>
                              <button type="submit" 
                                      class="px-4 py-2 bg-[#a38c29] hover:bg-[#8d7923] text-white text-xs font-bold rounded-xl transition uppercase tracking-wide shadow-md">
                                  Save Partner
                              </button>
                          </div>
                      </form>
                    </div>
                 </div>
            </div>
        </div>
    </div>
</div>


    {{-- Feedback messages --}}
    @if(session('status'))
        <div class="p-4 bg-emerald-50 border border-emerald-150 rounded-xl text-xs font-bold text-emerald-800 uppercase tracking-wide flex items-center justify-between shadow-2xs">
            <span>{{ session('status') }}</span>
            <button onclick="this.parentElement.remove()" class="hover:opacity-75">✕</button>
        </div>
    @endif
    @if(session('success'))
        <div class="p-4 bg-[#a38c29]/10 border border-[#a38c29]/30 rounded-2xl flex items-center justify-between text-[#7c691c] text-xs font-bold shadow-2xs">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="hover:opacity-75">✕</button>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-rose-50 border border-rose-200 rounded-2xl flex items-center justify-between text-rose-700 text-xs font-bold shadow-2xs">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="hover:opacity-75">✕</button>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
        {{-- Partners List --}}
        <div x-data="{ selectedPartner: null }" class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col h-full">
            <div class="p-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                <div>
                    <h2 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Registered Partners & Distributions</h2>
                    <p class="text-[10px] text-slate-400 mt-0.5">Flexible drawings and capital independent of customer billing</p>
                </div>
            </div>
            
            <div class="p-5 flex-1 bg-slate-50/30">
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-2 gap-5">
                    @forelse($partners as $partner)
                        <div class="bg-gradient-to-br from-white via-amber-50/10 to-amber-50/30 rounded-2xl border border-amber-200/50 border-t-4 border-t-[#a38c29] shadow-md hover:shadow-xl hover:-translate-y-1 hover:border-amber-300 transition-all duration-300 p-5 relative overflow-hidden flex flex-col group">
                            <!-- Card Header: Partner Name & Actions -->
                            <div class="flex justify-between items-start mb-4">
                                <div>
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#a38c29]/20 to-[#b89635]/10 text-[#a38c29] flex items-center justify-center font-black text-xs shadow-inner">
                                            {{ strtoupper(substr($partner->name, 0, 2)) }}
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-black text-slate-800 uppercase tracking-wide">{{ $partner->name }}</h3>
                                            <p class="text-[10px] font-mono text-slate-500 mt-0.5 font-bold tracking-widest">A/C: {{ $partner->linkedAccount->code ?? 'N/A' }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex gap-2 opacity-100 transition-opacity">
                                    <button @click.prevent="selectedPartner = {{ $partner->id }}" title="View Partner Profile" class="w-8 h-8 rounded-xl bg-[#a38c29]/10 hover:bg-[#a38c29] text-[#a38c29] hover:text-white transition flex items-center justify-center shadow-xs">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Financial Metrics: Total Payouts Received & Capital Invested -->
                            <div class="space-y-2.5 mb-5 flex-1">
                                <div class="bg-gradient-to-br from-emerald-50/70 via-emerald-50/20 to-white p-3.5 rounded-xl border border-emerald-100/90 shadow-2xs">
                                    <p class="text-[9px] uppercase font-extrabold text-emerald-600/90 tracking-widest mb-1 flex items-center gap-1">
                                        <svg class="w-3 h-3 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 11l5-5m0 0l5 5m-5-5v12"/></svg>
                                        Total Payouts Received
                                    </p>
                                    <p class="text-base font-black text-emerald-800 font-mono">
                                        <span class="inline-block cursor-help" data-amt-words="{{ (float) $partner->total_allocated }}">₹{{ number_format($partner->total_allocated, 2) }}</span>
                                    </p>
                                </div>

                                <div class="flex items-center justify-between px-3 py-2 bg-slate-50/80 rounded-xl border border-slate-100 text-[10px]">
                                    <span class="font-bold text-slate-500 uppercase tracking-wide">Capital Contributed</span>
                                    <span class="font-black font-mono text-slate-800 cursor-help" data-amt-words="{{ (float) $partner->total_contributed }}">₹{{ number_format($partner->total_contributed, 2) }}</span>
                                </div>
                            </div>
                            
                            <!-- Bottom Bar: Equity Share & Record Payout Action -->
                            <div class="pt-3.5 flex items-center justify-between mt-auto erp-table-header bg-[#534E47] border-t border-[#443f38] -mx-5 -mb-5 px-5 py-3 shadow-inner">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-[#e5c963]"></span>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-white">Equity Share:</span>
                                    <span class="text-xs font-black font-mono text-[#f7e49a]">
                                        {{ number_format($partner->equity_share_pct, 1) }}%
                                    </span>
                                </div>
                                <button type="button" @click="openPayoutModal({{ $partner->id }}, {{ $dashboardProject?->id ?? 'null' }})" 
                                        class="px-2.5 py-1.5 bg-[#a38c29] hover:bg-[#8d7923] text-white text-[10px] font-black uppercase tracking-wider rounded-lg transition-all shadow-xs flex items-center gap-1 cursor-pointer">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    Record Payout
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-1 md:col-span-2 xl:col-span-2 text-center py-16 bg-white rounded-3xl border border-slate-200/80 border-dashed">
                            <div class="w-16 h-16 bg-slate-50 border border-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-sm">
                                <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            </div>
                            <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider mb-2">No Partners Registered</h3>
                            <p class="text-xs text-slate-500 font-medium max-w-sm mx-auto leading-relaxed">You haven't added any partners yet. Use the "Register Partner" button to get started.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Partner Modals (placed outside overflow-x-auto to prevent clipping) --}}
            @foreach($partners as $partner)
                <div x-show="selectedPartner === {{ $partner->id }}" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/60 transition-opacity text-left" style="display: none;">
                    <div @click.away="selectedPartner = null" class="bg-white rounded-2xl shadow-2xl w-full max-w-lg text-left animate-fade-in-up flex flex-col">
                        <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-4 border-b border-primary-500/10 rounded-t-2xl shrink-0">
                            <div class="absolute -top-12 -right-12 w-48 h-48 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                            <div class="relative z-10 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center text-white">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    </div>
                                    <h3 class="text-sm font-bold text-white uppercase tracking-wide">Partner Profile</h3>
                                </div>
                                <button @click="selectedPartner = null" class="text-slate-400 hover:text-white transition">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="p-6 space-y-5">
                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-150 flex items-center justify-between">
                                <div>
                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Partner / Firm Name</span>
                                    <span class="text-base font-extrabold text-slate-900">{{ $partner->name }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Linked Account</span>
                                    <span class="text-xs font-mono font-bold text-slate-600 bg-white border border-slate-200 px-2 py-0.5 rounded">{{ $partner->linkedAccount->code ?? 'N/A' }}</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-3">
                                <div class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-200/60 text-center">
                                    <span class="text-[9px] font-bold text-emerald-800 uppercase block tracking-wider">Total Disbursed</span>
                                    <span class="text-xs font-bold font-mono text-emerald-900 mt-1 inline-block cursor-help" data-amt-words="{{ (float) $partner->total_allocated }}">₹{{ number_format($partner->total_allocated, 2) }}</span>
                                </div>
                                <div class="p-3.5 rounded-xl bg-amber-50/60 border border-amber-200/60 text-center">
                                    <span class="text-[9px] font-bold text-amber-800 uppercase block tracking-wider">Capital Invested</span>
                                    <span class="text-xs font-bold font-mono text-amber-900 mt-1 inline-block cursor-help" data-amt-words="{{ (float) $partner->total_contributed }}">₹{{ number_format($partner->total_contributed, 2) }}</span>
                                </div>
                                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-center">
                                    <span class="text-[9px] font-bold text-slate-700 uppercase block tracking-wider">Equity Share</span>
                                    <span class="text-xs font-bold font-mono mt-1 block text-slate-800">{{ number_format($partner->equity_share_pct, 1) }}%</span>
                                </div>
                            </div>
                        </div>

                        <div class="p-6 pt-0 flex justify-between items-center">
                            <button type="button" @click="selectedPartner = null" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-bold rounded-xl transition uppercase tracking-wide">Close</button>
                            <a href="{{ url('/reports/partner-statements?partner_id=' . $partner->id) }}" class="px-5 py-2 bg-[#a38c29] hover:bg-[#8d7923] text-white text-xs font-bold rounded-xl transition uppercase tracking-wide shadow-md inline-flex items-center gap-1.5">
                                <span>View Statement Ledger</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Projects Share Settings Side Panel --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-5 flex flex-col h-full bg-gradient-to-br from-white to-slate-50">
            <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#a38c29]/20 to-[#a38c29]/5 text-[#a38c29] flex items-center justify-center shadow-inner">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>
                </div>
                <div>
                    <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider">Project Equity Shares</h3>
                    <p class="text-[9px] font-bold text-slate-400 mt-0.5 tracking-wide">Partner equity & profit share ratios</p>
                </div>
            </div>

            <div class="space-y-3 flex-1 overflow-y-auto pr-1 custom-scrollbar">
                @forelse($projects as $project)
                    <div class="p-4 bg-white border border-slate-150 rounded-2xl shadow-2xs hover:shadow-md hover:border-[#a38c29]/30 transition-all flex items-start justify-between group" x-data="{ shareModal: false }">
                        <div class="flex-1 pr-4">
                            <div class="font-black text-slate-900 text-xs uppercase tracking-wide flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                {{ $project->name }}
                            </div>
                            <div class="flex flex-wrap gap-1.5 mt-2.5">
                                @forelse($project->partnerShares as $s)
                                    <span class="inline-flex items-center gap-1.5 bg-slate-50 border border-slate-200 px-2 py-1 rounded-lg text-[9px] text-slate-600 transition-colors hover:bg-amber-50 hover:border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#a38c29]"></span>
                                        <span class="font-semibold">{{ $s->partner->name }}</span>
                                        <span class="font-mono font-black text-[#a38c29]">{{ number_format((float)$s->share_pct, 1) }}%</span>
                                    </span>
                                @empty
                                    <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400 italic bg-slate-50 px-2 py-1 rounded-lg border border-slate-100">No shares defined</span>
                                @endforelse
                            </div>
                        </div>
                        
                        <button @click.prevent="shareModal = true" title="Configure Project Shares" class="w-8 h-8 rounded-xl bg-slate-100 group-hover:bg-[#a38c29] text-slate-500 group-hover:text-white transition-all flex items-center justify-center shrink-0 shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </button>
                        
                        {{-- Settings Modal --}}
                        <div x-show="shareModal" x-cloak class="fixed inset-0 z-[110] flex items-center justify-center bg-slate-900/60 transition-opacity" style="display: none;">
                            <div @click.away="shareModal = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl flex flex-col relative animate-fade-in-up" x-data="{
                                total: 0,
                                init() { this.calculateTotal(); },
                                calculateTotal() {
                                    let sum = 0;
                                    this.$el.querySelectorAll('.share-input-{{ $project->id }}').forEach(input => {
                                        sum += parseFloat(input.value) || 0;
                                    });
                                    this.total = sum;
                                }
                            }">
                                <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-4 border-b border-primary-500/10 rounded-t-2xl shrink-0">
                                    <div class="absolute -top-12 -right-12 w-48 h-48 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                                    <div class="relative z-10 flex items-center justify-between">
                                        <div>
                                            <h3 class="text-sm font-bold text-white uppercase tracking-wide">Configure Shares - {{ $project->name }}</h3>
                                            <p class="text-[11px] text-slate-300 mt-0.5">Assign collection share percentages to partners for this project.</p>
                                        </div>
                                        <button @click="shareModal = false" class="text-slate-400 hover:text-white transition">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="p-6 space-y-5">
                                
                                <form action="{{ route('partners.shares.update', $project->id) }}" method="POST" class="space-y-6">
                                    @csrf
                                    
                                    <div class="space-y-3 max-h-[60vh] overflow-y-auto pr-2">
                                        @forelse($partners as $partner)
                                            @php
                                                $existingShare = $project->partnerShares->firstWhere('partner_id', $partner->id);
                                            @endphp
                                            <div class="flex items-center justify-between p-3 bg-slate-50/50 border border-slate-150 rounded-xl">
                                                <div>
                                                    <div class="font-bold text-slate-900 text-xs">{{ $partner->name }}</div>
                                                    <div class="text-[9px] text-slate-400 font-mono mt-0.5">A/C: {{ $partner->linkedAccount->code ?? 'N/A' }}</div>
                                                </div>

                                                <div class="flex items-center gap-2 w-32">
                                                    <input type="number" 
                                                           step="0.01" 
                                                           min="0" 
                                                           max="100" 
                                                           name="shares[{{ $partner->id }}]" 
                                                           value="{{ old('shares.' . $partner->id, $existingShare ? $existingShare->share_pct : '0') }}"
                                                           x-on:input="calculateTotal()"
                                                           class="share-input-{{ $project->id }} w-full px-3 py-2 bg-white border border-slate-250 focus:ring-2 focus:ring-[#a38c29]/20 focus:border-[#a38c29] rounded-xl text-xs font-bold text-slate-800 text-right focus:outline-none transition-all">
                                                    <span class="text-xs font-bold text-slate-500">%</span>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="text-center py-8 text-slate-450 italic">No partners registered yet.</div>
                                        @endforelse
                                    </div>
                                    
                                    <div class="p-4 bg-slate-50 rounded-xl flex items-center justify-between">
                                        <span class="text-xs font-bold text-slate-600 uppercase">Total Allocated Shares</span>
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-sm font-bold font-mono" 
                                                  x-text="total.toFixed(2)"
                                                  x-bind:class="total > 100 ? 'text-rose-600' : (total === 100 ? 'text-emerald-700' : 'text-[#a38c29]')">0.00</span>
                                            <span class="text-xs font-bold text-slate-500">% / 100.00%</span>
                                        </div>
                                    </div>
                                    
                                    <div class="pt-3 flex justify-end items-center gap-2 border-t border-slate-100">
                                        <button type="button" @click="shareModal = false" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-bold rounded-xl transition uppercase tracking-wide">Cancel</button>
                                        <button type="submit" 
                                                x-bind:disabled="total > 100"
                                                x-bind:class="total > 100 ? 'opacity-50 cursor-not-allowed' : ''"
                                                class="px-4 py-2 bg-[#a38c29] hover:bg-[#8d7923] text-white text-xs font-bold rounded-xl transition uppercase tracking-wide shadow-md">
                                            Save Shares
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    </div> <!-- Closing flex row for project -->
                @empty
                    <div class="text-center py-6 text-slate-450 italic">No active projects found.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ── RECORD PARTNER PAYOUT MODAL (IDENTICAL TO PARTNER STATEMENTS) ── --}}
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
                            <div x-show="modalPartnerOpen" 
                                 x-transition
                                 class="absolute left-0 right-0 z-50 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl overflow-hidden max-h-56 flex flex-col"
                                 style="display: none;">
                                
                                <div class="p-2 border-b border-slate-100 bg-slate-50 sticky top-0 z-10">
                                    <div class="relative">
                                        <input type="text" 
                                               x-model="modalPartnerSearch" 
                                               x-ref="modalPartnerSearchInput"
                                               placeholder="Search partner name..." 
                                               class="w-full pl-7 pr-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-medium focus:outline-none focus:border-[#a38c29] focus:ring-1 focus:ring-[#a38c29]">
                                        <svg class="w-3 h-3 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    </div>
                                </div>

                                <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                    <template x-for="p in filteredModalPartners" :key="p.id">
                                        <div @click="modalData.partner_id = String(p.id); delete modalErrors.partner_id; modalPartnerOpen = false; modalPartnerSearch = ''"
                                             class="px-3 py-2.5 hover:bg-[#a38c29]/5 cursor-pointer flex items-center justify-between text-xs transition-colors"
                                             :class="String(modalData.partner_id) === String(p.id) ? 'bg-[#a38c29]/10 font-bold' : ''">
                                            <div class="flex items-center gap-2 truncate">
                                                <span class="font-bold text-slate-900" x-text="p.name"></span>
                                                <span class="text-slate-500 font-medium text-[10px]" x-text="'(' + (p.role || 'Partner') + ')'"></span>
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
                                    @click="modalProjectOpen = !modalProjectOpen; modalPartnerOpen = false; modalPaymentModeOpen = false; modalBankOpen = false"
                                    class="erp-dropdown-trigger w-full"
                                    :class="modalProjectOpen ? 'active' : ''"
                                    :style="modalErrors.project_id ? 'height: 40px; border-color: #f43f5e !important; background-color: rgba(255,241,242,0.4) !important;' : 'height: 40px;'">
                                <div class="flex items-center gap-2 truncate min-w-0 flex-1">
                                    <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                    <span class="truncate text-xs font-bold"
                                          :class="modalData.project_id ? 'text-slate-800' : 'text-slate-400 font-medium'"
                                          x-text="getProjectLabel(modalData.project_id, '-- Choose Project --')"></span>
                                </div>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="modalProjectOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <span x-show="modalErrors.project_id" x-text="modalErrors.project_id" class="text-[10px] font-bold text-rose-600 mt-1 block"></span>

                            <div x-show="modalProjectOpen" x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 translate-y-1"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 translate-y-1"
                                 class="erp-dropdown-popover w-full z-[70]"
                                 style="display: none;">
                                <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                    <div @click="modalData.project_id = ''; modalProjectOpen = false"
                                         class="erp-dropdown-option"
                                         :class="!modalData.project_id ? 'selected-all' : ''">
                                        <span>-- Choose Project --</span>
                                    </div>
                                    <template x-for="proj in projects" :key="'payout_p_' + proj.id">
                                        <div @click="modalData.project_id = String(proj.id); delete modalErrors.project_id; modalProjectOpen = false"
                                             class="erp-dropdown-option"
                                             :class="String(modalData.project_id) === String(proj.id) ? 'selected' : ''">
                                            <span class="truncate" x-text="proj.name"></span>
                                            <span x-show="proj.is_active" class="text-[10px] text-emerald-600 font-bold shrink-0 ml-2">Active</span>
                                        </div>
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
                                    @click="modalPaymentModeOpen = !modalPaymentModeOpen; modalPartnerOpen = false; modalProjectOpen = false; modalBankOpen = false"
                                    class="erp-dropdown-trigger w-full"
                                    :class="modalPaymentModeOpen ? 'active' : ''"
                                    :style="modalErrors.payment_mode ? 'height: 40px; border-color: #f43f5e !important; background-color: rgba(255,241,242,0.4) !important;' : 'height: 40px;'">
                                <span class="truncate text-xs font-bold"
                                      :class="modalData.payment_mode ? 'text-slate-800' : 'text-slate-400 font-medium'"
                                      x-text="modalData.payment_mode || '-- Choose Payment Mode --'"></span>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="modalPaymentModeOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <span x-show="modalErrors.payment_mode" x-text="modalErrors.payment_mode" class="text-[10px] font-bold text-rose-600 mt-1 block"></span>

                            <div x-show="modalPaymentModeOpen" x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 translate-y-1"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0"
                                 x-transition:leave-end="opacity-0 translate-y-1"
                                 class="erp-dropdown-popover w-full z-[70]"
                                 style="display: none;">
                                <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                    <div @click="modalData.payment_mode = ''; modalPaymentModeOpen = false"
                                         class="erp-dropdown-option"
                                         :class="!modalData.payment_mode ? 'selected-all' : ''">
                                        <span>-- Choose Payment Mode --</span>
                                    </div>
                                    @if(isset($paymentModes) && count($paymentModes) > 0)
                                        @foreach($paymentModes as $pm)
                                            <div @click="modalData.payment_mode = {{ \Illuminate\Support\Js::from($pm->name) }}; delete modalErrors.payment_mode; modalPaymentModeOpen = false"
                                                 class="erp-dropdown-option"
                                                 :class="modalData.payment_mode === {{ \Illuminate\Support\Js::from($pm->name) }} ? 'selected' : ''">
                                                <span class="truncate">{{ $pm->name }}</span>
                                            </div>
                                        @endforeach
                                    @else
                                        @foreach(['Cash', 'Cheque', 'Bank Transfer (NEFT / RTGS / IMPS)', 'UPI / Online Payment'] as $pmName)
                                            <div @click="modalData.payment_mode = {{ \Illuminate\Support\Js::from($pmName) }}; delete modalErrors.payment_mode; modalPaymentModeOpen = false"
                                                 class="erp-dropdown-option"
                                                 :class="modalData.payment_mode === {{ \Illuminate\Support\Js::from($pmName) }} ? 'selected' : ''">
                                                <span class="truncate">{{ $pmName }}</span>
                                            </div>
                                        @endforeach
                                    @endif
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
                            <div x-show="modalBankOpen" 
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
                                        <div @click="modalData.company_bank_account_id = String(acc.id); delete modalErrors.company_bank_account_id; modalBankOpen = false; modalBankSearch = ''"
                                             class="px-3 py-2 hover:bg-[#a38c29]/5 cursor-pointer flex items-center justify-between text-xs transition-colors"
                                             :class="String(modalData.company_bank_account_id) === String(acc.id) ? 'bg-[#a38c29]/10 font-bold' : ''">
                                            <div class="flex flex-col min-w-0 pr-2">
                                                <div class="flex items-center gap-1.5 truncate">
                                                    <span class="font-bold text-slate-900" x-text="acc.bank_name"></span>
                                                    <span class="text-slate-500 font-medium truncate" x-text="'— ' + (acc.account_name || 'Account')"></span>
                                                </div>
                                                <div class="text-[9px] text-slate-400 font-mono mt-0.5 truncate" x-text="'A/C: ' + (acc.account_number || '—') + (acc.branch_name ? ' • ' + acc.branch_name : '')"></div>
                                            </div>
                                            <div class="text-right font-mono shrink-0">
                                                <div class="text-[8px] text-slate-400 uppercase font-sans font-bold tracking-wider">Current Balance</div>
                                                <div class="font-bold text-slate-800 text-[11px] cursor-help" :data-amt-words="acc.current_balance !== null && acc.current_balance !== undefined ? acc.current_balance : (acc.opening_balance || 0)" x-text="formatCurrency(acc.current_balance !== null && acc.current_balance !== undefined ? acc.current_balance : (acc.opening_balance || 0))"></div>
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
                                <!-- <span class="text-[10px] text-slate-500 font-medium">Check this if recording a past transaction. The payout will NOT deduct from the live company bank account balance.</span> -->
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
                                    <span class="font-mono font-bold text-blue-600 text-xs cursor-help" :data-amt-words="modalSelectedBankBalance" x-text="formatCurrency(modalSelectedBankBalance)">Rs. 0</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-600 font-semibold text-[11px]">Payout Deduction:</span>
                                    <span class="font-mono font-bold text-xs cursor-help" 
                                          :data-amt-words="modalPayoutAmount"
                                          :class="modalData.is_historical ? 'line-through opacity-50 text-slate-400' : 'text-rose-500'" 
                                          x-text="formatCurrency(modalPayoutAmount)">Rs. 0</span>
                                </div>
                                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/80">
                                    <span class="font-black text-slate-900 uppercase text-[10px] tracking-wider">Bank Balance After:</span>
                                    <span class="font-mono font-black text-xs cursor-help" :data-amt-words="modalBankBalanceAfterPayout" :class="modalBankBalanceAfterPayout < 0 ? 'text-rose-600 font-black' : 'text-slate-900'" x-text="formatCurrency(modalBankBalanceAfterPayout)">Rs. 0</span>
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
                                    <span class="text-slate-600 font-semibold text-[11px]">Available Partner Balance:</span>
                                    <span class="font-mono font-bold text-emerald-600 text-xs cursor-help" :data-amt-words="modalSelectedPartnerBalance" x-text="formatCurrency(modalSelectedPartnerBalance)">Rs. 0</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-600 font-semibold text-[11px]">Payout Released:</span>
                                    <span class="font-mono font-bold text-rose-500 text-xs cursor-help" :data-amt-words="modalPayoutAmount" x-text="formatCurrency(modalPayoutAmount)">Rs. 0</span>
                                </div>
                                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/80">
                                    <span class="font-black text-slate-900 uppercase text-[10px] tracking-wider">Partner Balance After:</span>
                                    <span class="font-mono font-black text-slate-900 text-xs cursor-help" :data-amt-words="modalBalanceAfterPayout" x-text="formatCurrency(modalBalanceAfterPayout)">Rs. 0</span>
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

    <!-- TABASCO HINDUSTAN INFRA - EXECUTIVE OVERVIEW DASHBOARD -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

    <div class="mt-12 bg-[#FCFAF6] border border-[#EAE3CD] rounded-3xl p-6 lg:p-8 space-y-8 shadow-sm text-slate-800" style="font-family: 'Outfit', sans-serif;" x-data="{ hoveredUnit: null, hoveredEl: null }">
        
        <!-- Header Banner -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between border-b border-[#EAE3CD] pb-4 gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#a38c29]/10 border border-[#a38c29]/30 flex items-center justify-center text-[#a38c29] shadow-sm">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-[#7E6A1B] uppercase tracking-wider">{{ $dashboardProject ? ($dashboardProject->name . ' - Executive Overview') : 'Project Executive Overview' }}</h2>
                    <p class="text-[10px] text-slate-500 font-medium">Real-time Project Performance & Property Allocation Matrix</p>
                </div>
            </div>
            
            @if($dashboardProject)
                <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-[#EAE3CD] shadow-2xs">
                    <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span class="text-xs font-extrabold uppercase tracking-wide text-slate-900">{{ $dashboardProject->name }}</span>
                    @if($dashboardProject->is_active)
                        <span class="px-1.5 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[9px] font-black uppercase tracking-wider">Active</span>
                    @endif
                </div>
            @endif
        </div>

        <!-- Project Profile Card -->
        @if($dashboardProject)
        <div class="bg-white border border-[#EFECE1] rounded-2xl p-4 shadow-sm flex flex-col lg:flex-row gap-6 items-stretch" x-data="{ editProjectModal: false, imagePreview: null }">
            <div class="w-full lg:w-[300px] h-[240px] rounded-xl overflow-hidden shadow-sm border border-slate-150 flex-shrink-0 bg-slate-100 relative">
                <img src="{{ $dashboardProject->display_image }}" 
                     onerror="this.onerror=null;this.src='{{ asset('img/default-project.jpg') }}';" 
                     alt="Project Image" 
                     class="w-full h-full object-cover">
                <div class="absolute top-3 right-3 bg-emerald-600 text-white text-[10px] font-black px-2.5 py-1 rounded-md uppercase tracking-widest shadow-sm">
                    {{ $dashboardProject->status }}
                </div>
            </div>
            
            <div class="flex-1 flex flex-col justify-between py-1">
                <div class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div>
                            <h3 class="text-xl font-black text-slate-900 leading-tight uppercase tracking-wide">{{ $dashboardProject->name }}</h3>
                            <div class="flex items-center gap-1.5 text-slate-500 mt-1.5">
                                <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span class="text-sm font-semibold text-slate-500">{{ $dashboardProject->location }}, {{ $dashboardProject->city }}, {{ $dashboardProject->state_or_emirate }}, India</span>
                            </div>
                        </div>
                        <button @click="editProjectModal = true" class="inline-flex items-center gap-1.5 rounded-xl border border-[#a38c29]/50 hover:bg-[#a38c29]/5 px-4 py-2 text-xs font-bold text-[#7E6A1B] uppercase tracking-wider transition shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            Edit Project
                        </button>
                    </div>
                    
                    <div class="text-[13px] text-slate-900 font-medium leading-relaxed">
                        {!! $dashboardProject->description !!}
                    </div>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 mt-auto">
                    <div class="bg-[#FAF8F2] border border-[#EFECE1] rounded-xl p-4 flex flex-col justify-center">
                        <span class="text-[10px] font-black text-slate-700 uppercase tracking-widest mb-1">Total Floors/Units</span>
                        <span class="text-sm font-bold text-slate-900 uppercase">{{ $dashboardProject->total_floors }} Floors / {{ $floors->flatMap->units->count() }} Units</span>
                    </div>
                    <div class="bg-[#FAF8F2] border border-[#EFECE1] rounded-xl p-4 flex flex-col justify-center">
                        <span class="text-[10px] font-black text-slate-700 uppercase tracking-widest mb-1">Start Date</span>
                        <span class="text-sm font-bold text-slate-900 uppercase">{{ $dashboardProject->start_date ? \Carbon\Carbon::parse($dashboardProject->start_date)->format('d-M-Y') : 'N/A' }}</span>
                    </div>
                    <div class="bg-[#FAF8F2] border border-[#EFECE1] rounded-xl p-4 flex flex-col justify-center">
                        <span class="text-[10px] font-black text-slate-700 uppercase tracking-widest mb-1">Target Completion</span>
                        <span class="text-sm font-bold text-slate-900 uppercase">{{ $dashboardProject->expected_completion_date ? \Carbon\Carbon::parse($dashboardProject->expected_completion_date)->format('d-M-Y') : 'N/A' }}</span>
                    </div>
                </div>
            </div>

            {{-- ═══════════════════════ EDIT PROJECT MODAL ═══════════════════════ --}}
            <div x-show="editProjectModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display: none;" x-transition.opacity>
                {{-- Backdrop --}}
                <div x-show="editProjectModal"
                     x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                     @click="editProjectModal = false"
                     class="absolute inset-0 bg-slate-900/60"></div>

                {{-- Modal panel --}}
                <div x-show="editProjectModal"
                     x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                     class="relative bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-hidden flex flex-col"
                     @click.stop>
                    
                    {{-- Header --}}
                    <div class="relative overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 px-6 py-5 border-b border-[#a38c29]/10 flex-shrink-0">
                        <div class="absolute -top-12 -right-12 w-32 h-32 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                        <div class="relative z-10 flex items-center justify-between gap-4">
                            <div>
                                <span class="px-2 py-0.5 rounded bg-[#a38c29]/20 text-[#d9bf3b] text-[9px] font-bold uppercase tracking-widest whitespace-nowrap">Project Portfolio</span>
                                <h2 class="text-sm font-extrabold text-white uppercase tracking-wider mt-1">Edit Project Specifications</h2>
                            </div>
                            <button type="button" @click="editProjectModal = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0 text-xs">✕</button>
                        </div>
                    </div>

                    <form action="{{ route('projects.update', $dashboardProject->id) }}" method="POST" enctype="multipart/form-data" class="flex-1 flex flex-col min-h-0">
                        @csrf
                        @method('PUT')
            @php
                $projectImage = $dashboardProject->display_image;
            @endphp
                        
                        <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto font-sans text-xs bg-slate-50/50 flex-1">
                            <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                                <!-- Name, Code & Total Floors -->
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                    <div class="md:col-span-2 space-y-1.5">
                                        <label for="edit_name_partner" class="text-[10px] font-bold text-slate-455 uppercase tracking-widest block">Project Name</label>
                                        <input id="edit_name_partner" 
                                               type="text" 
                                               name="name" 
                                               value="{{ old('name', $dashboardProject->name) }}"
                                               required 
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] rounded-xl text-xs text-slate-800 font-semibold focus:outline-none transition shadow-sm" />
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="edit_code_partner" class="text-[10px] font-bold text-slate-455 uppercase tracking-widest block">Project Code</label>
                                        <input id="edit_code_partner" 
                                               type="text" 
                                               name="code" 
                                               value="{{ old('code', $dashboardProject->code) }}"
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] rounded-xl text-xs text-slate-800 font-semibold uppercase focus:outline-none transition shadow-sm" />
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="edit_total_floors_partner" class="text-[10px] font-bold text-slate-455 uppercase tracking-widest block">Total Floors</label>
                                        <input id="edit_total_floors_partner" 
                                               type="number" 
                                               name="total_floors" 
                                               value="{{ old('total_floors', $dashboardProject->total_floors) }}"
                                               readonly
                                               class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl text-xs text-slate-500 font-semibold focus:outline-none cursor-not-allowed shadow-sm" />
                                    </div>
                                </div>

                                <!-- Location & City -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="space-y-1.5">
                                        <label for="edit_location_partner" class="text-[10px] font-bold text-slate-455 uppercase tracking-widest block">Address / Location</label>
                                        <input id="edit_location_partner" 
                                               type="text" 
                                               name="location" 
                                               value="{{ old('location', $dashboardProject->location) }}"
                                               required 
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] rounded-xl text-xs text-slate-800 font-semibold focus:outline-none transition shadow-sm" />
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="edit_city_partner" class="text-[10px] font-bold text-slate-455 uppercase tracking-widest block">City</label>
                                        <input id="edit_city_partner" 
                                               type="text" 
                                               name="city" 
                                               value="{{ old('city', $dashboardProject->city) }}"
                                               required 
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] rounded-xl text-xs text-slate-800 font-semibold focus:outline-none transition shadow-sm" />
                                    </div>
                                </div>

                                <!-- State & Country -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="space-y-1.5">
                                        <label for="edit_state_or_emirate_partner" class="text-[10px] font-bold text-slate-455 uppercase tracking-widest block">State / Emirate</label>
                                        <input id="edit_state_or_emirate_partner" 
                                               type="text" 
                                               name="state_or_emirate" 
                                               value="{{ old('state_or_emirate', $dashboardProject->state_or_emirate) }}"
                                               required 
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] rounded-xl text-xs text-slate-800 font-semibold focus:outline-none transition shadow-sm" />
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="edit_country_partner" class="text-[10px] font-bold text-slate-455 uppercase tracking-widest block">Country</label>
                                        <input id="edit_country_partner" 
                                               type="text" 
                                               name="country" 
                                               value="{{ old('country', $dashboardProject->country) }}"
                                               required 
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] rounded-xl text-xs text-slate-800 font-semibold focus:outline-none transition shadow-sm" />
                                    </div>
                                </div>

                                <!-- Dates & Status -->
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="space-y-1.5">
                                        <label for="edit_start_date_partner" class="text-[10px] font-bold text-slate-455 uppercase tracking-widest block">Start Date</label>
                                        <input id="edit_start_date_partner" 
                                               type="date" 
                                               name="start_date" 
                                               value="{{ old('start_date', $dashboardProject->start_date ? \Carbon\Carbon::parse($dashboardProject->start_date)->format('Y-m-d') : '') }}"
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] rounded-xl text-xs text-slate-800 font-semibold focus:outline-none transition shadow-sm cursor-pointer" />
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="edit_expected_completion_date_partner" class="text-[10px] font-bold text-slate-455 uppercase tracking-widest block">Expected Completion</label>
                                        <input id="edit_expected_completion_date_partner" 
                                               type="date" 
                                               name="expected_completion_date" 
                                               value="{{ old('expected_completion_date', $dashboardProject->expected_completion_date ? \Carbon\Carbon::parse($dashboardProject->expected_completion_date)->format('Y-m-d') : '') }}"
                                               class="w-full px-3 py-2 bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] rounded-xl text-xs text-slate-800 font-semibold focus:outline-none transition shadow-sm cursor-pointer" />
                                    </div>

                                    <div class="space-y-1.5 relative" x-data="{ projStatusOpen: false, projStatus: '{{ old('status', $dashboardProject->status) }}', statusMap: { planning: 'Planning', ongoing: 'Ongoing', completed: 'Completed', on_hold: 'On Hold' } }" @click.outside="projStatusOpen = false">
                                        <label class="text-[10px] font-bold text-slate-455 uppercase tracking-widest block">Project Status</label>
                                        <input type="hidden" name="status" :value="projStatus">
                                        <button type="button"
                                                @click="projStatusOpen = !projStatusOpen"
                                                class="erp-dropdown-trigger w-full"
                                                :class="projStatusOpen ? 'active' : ''"
                                                style="height: 36px;">
                                            <span class="truncate text-xs font-semibold text-slate-800" x-text="statusMap[projStatus] || 'Planning'"></span>
                                            <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0 ml-2" :class="projStatusOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                            </svg>
                                        </button>

                                        <div x-show="projStatusOpen" x-cloak
                                             x-transition:enter="transition ease-out duration-150"
                                             x-transition:enter-start="opacity-0 translate-y-1"
                                             x-transition:enter-end="opacity-100 translate-y-0"
                                             x-transition:leave="transition ease-in duration-100"
                                             x-transition:leave-start="opacity-100 translate-y-0"
                                             x-transition:leave-end="opacity-0 translate-y-1"
                                             class="erp-dropdown-popover w-full z-[80]"
                                             style="display: none;">
                                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                                                <template x-for="[val, label] in Object.entries(statusMap)" :key="'partner_proj_st_' + val">
                                                    <div @click="projStatus = val; projStatusOpen = false"
                                                         class="erp-dropdown-option"
                                                         :class="projStatus === val ? 'selected' : ''">
                                                        <span x-text="label"></span>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Description -->
                                <div class="space-y-1.5">
                                    <label for="ck_units_project_description_partner" class="text-[10px] font-bold text-slate-455 uppercase tracking-widest block">Description / Specifications</label>
                                    <textarea id="ck_units_project_description_partner" 
                                              name="description" 
                                              rows="4" 
                                              placeholder="Enter detailed project specifications, structural details, amenities & notes..."
                                              class="ck-editor-field w-full bg-slate-50 border border-slate-250 focus:bg-white focus:ring-4 focus:ring-[#a38c29]/10 focus:border-[#a38c29] rounded-xl text-xs text-slate-800 px-4 py-2 focus:outline-none transition resize-none shadow-sm font-semibold">{{ old('description', $dashboardProject->description) }}</textarea>
                                </div>

                                <!-- Image Upload -->
                                <div class="space-y-1.5">
                                    <label class="text-[10px] font-bold text-slate-455 uppercase tracking-widest block">Project Cover Image</label>
                                    <div class="flex items-center gap-4 bg-slate-50 border border-slate-250 rounded-xl p-4 shadow-sm">
                                        <div class="w-16 h-16 rounded-lg overflow-hidden border border-slate-200 bg-slate-100 flex-shrink-0 relative">
                                            <img x-show="!imagePreview" src="{{ $projectImage }}" class="w-full h-full object-cover" alt="Project image">
                                            <img x-show="imagePreview" :src="imagePreview" class="w-full h-full object-cover" x-cloak>
                                        </div>
                                        <div class="flex-1 space-y-1">
                                            <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-2 bg-primary/10 hover:bg-primary/20 text-primary text-xs font-semibold rounded-xl transition shadow-sm">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M14 8h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                Choose File
                                                <input type="file" name="image" accept="image/*" class="hidden" @change="const file = $event.target.files[0]; if (file) imagePreview = URL.createObjectURL(file);">
                                            </label>
                                            <p class="text-[9px] text-slate-400">Upload a new image to replace the current one. Max size: 2MB.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="px-6 py-4 border-t border-slate-200 flex items-center justify-end gap-2 bg-slate-50 flex-shrink-0">
                            <button type="button" @click="editProjectModal = false" class="px-4 py-2 border border-slate-250 hover:bg-slate-100 text-slate-655 text-xs font-bold rounded-xl transition uppercase tracking-wider">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2 rounded-xl bg-[#a38c29] hover:bg-[#8e7a23] text-white text-xs font-bold shadow-md uppercase transition tracking-wider">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        @endif

        <!-- COLLECTIONS & COMMISSION OVERVIEW ROW -->
        <div class="flex flex-col lg:flex-row gap-6 items-stretch w-full">
            
            <!-- Left Side: Registered Partners -->
            <div class="w-full lg:w-1/2 flex flex-col h-full">
                <!-- Partner Balances Chart Card -->
                <div class="bg-white border border-[#EFECE1] rounded-3xl p-6 shadow-lg text-slate-800 flex flex-col h-full min-h-[350px]">
                    <div class="border-b border-slate-100 pb-3">
                        <h3 class="text-xs font-extrabold text-[#0B1E36] uppercase tracking-wider">Registered Partners</h3>
                        <p class="text-[10px] text-slate-400 font-medium mt-1">Total collected and net balance by partner</p>
                    </div>
                    
                    <div class="pt-4 flex-1 flex flex-col relative w-full h-full min-h-[250px]">
                        <div id="partnerBalancesChart" class="w-full absolute inset-0"></div>
                    </div>
                </div>
            </div>
            
            <!-- Right Side: Repayments Alerts -->
            <div class="w-full lg:w-1/2 relative min-h-[350px]">
                <!-- Bank Loan EMI Repayment Notifications Card -->
                <div class="absolute inset-0 bg-white border border-[#EFECE1] rounded-3xl p-6 shadow-lg text-slate-800 space-y-4 flex flex-col">
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                        <div class="w-8 h-8 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                        </div>
                        <h3 class="text-xs font-extrabold text-[#0B1E36] uppercase tracking-wider">Bank Loan EMI Repayment Notifications</h3>
                    </div>
                    
                    <div class="space-y-3 flex-1 overflow-y-auto pr-2 custom-scrollbar">
                        @if(isset($bankEmiAlerts) && $bankEmiAlerts->isNotEmpty())
                            @php
                                $bankColors = ['bg-rose-700', 'bg-indigo-700', 'bg-emerald-700', 'bg-amber-600', 'bg-purple-700', 'bg-teal-700', 'bg-blue-800'];
                            @endphp
                            @foreach($bankEmiAlerts as $alert)
                                <div class="p-3 bg-slate-50 border border-slate-150 rounded-2xl flex items-center justify-between shadow-sm">
                                    <div class="flex items-center gap-3">
                                        <!-- Bank Mini Logo/Placeholder Box -->
                                        <div class="w-9 h-9 rounded-xl {{ $bankColors[$loop->index % count($bankColors)] }} text-white flex items-center justify-center font-bold text-[10px] shrink-0 uppercase">
                                            {{ substr($alert->provider, 0, 2) }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-900 text-xs">{{ $alert->provider }}</div>
                                            <div class="text-[9px] mt-0.5 font-bold uppercase text-rose-600">
                                                Due Today
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right flex flex-col items-end gap-1">
                                        <span class="font-mono font-bold text-slate-900 text-xs cursor-help" data-amt-words="{{ (float) $alert->amount }}">₹{{ number_format($alert->amount, 2) }}</span>
                                        <a href="{{ $alert->loan_id ? route('loans.schedule', $alert->loan_id) : route('loans.index') }}" class="px-2 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 text-[9px] font-bold uppercase rounded border border-amber-250 transition tracking-wider">
                                            Pay Now
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="p-3 bg-emerald-50/20 border border-emerald-100 rounded-2xl flex items-center gap-2 text-emerald-800">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span class="text-[10px] font-bold uppercase tracking-wider">All EMI payments up-to-date for {{ Carbon\Carbon::now()->format('F Y') }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        </div>

        <!-- FLOOR MATRIX GRID -->
        <div class="bg-gradient-to-br from-white to-slate-50/80 border border-slate-200/80 rounded-3xl p-6 shadow-md shadow-slate-200/30 space-y-6 relative"
             @mousemove="mouseX = $event.clientX; mouseY = $event.clientY"
             x-data="{
                 panelOpen: false,
                 unit: null,
                 allowedTransitions: [],
                 loading: false,
                 activeTab: 'details',
                 hoveredUnit: null,
                 hoveredEl: null,
                 mouseX: 0,
                 mouseY: 0,
                 fetchUnit(unitId) {
                     this.loading = true;
                     this.panelOpen = true;
                     this.activeTab = 'details';
                     fetch(`{{ url('units') }}/${unitId}/json`)
                         .then(res => {
                             if (!res.ok) throw new Error('Unauthorized');
                             return res.json();
                         })
                         .then(data => {
                             this.unit = data.unit;
                             this.allowedTransitions = data.allowed_transitions;
                             this.loading = false;
                         })
                         .catch(err => {
                             console.error(err);
                             this.loading = false;
                             this.panelOpen = false;
                             alert('Error loading unit details or permission denied.');
                         });
                 }
             }">
            
            <!-- Header with Title and Legend -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 pb-4">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-[#a38c29]/15 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-[#a38c29]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                        </svg>
                    </div>
                    <h3 class="text-sm font-black text-slate-900 uppercase tracking-widest">Floor Matrix – Unit Availability</h3>
                </div>
                
                <!-- Status Legends -->
                <div class="flex flex-wrap items-center gap-3 sm:gap-5 text-[9px] font-black uppercase tracking-wider text-slate-600">
                    <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded-md bg-emerald-500 shadow-sm border border-emerald-600"></span> Available</span>
                    <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded-md bg-amber-500 shadow-sm border border-amber-600"></span> Blocked</span>
                    <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded-md bg-rose-600 shadow-sm border border-rose-700"></span> Sold</span>
                    <span class="flex items-center gap-1.5"><span class="w-4 h-4 rounded-md bg-[#0B1E36] shadow-sm border border-slate-800"></span> Parking</span>
                </div>
            </div>

            @php
                // Count units per column (door_no) across all floor rows
                $colCounts = [];
                foreach ($matrixColumns as $doorNo) {
                    $colCounts[$doorNo] = 0;
                }
                foreach ($floorMatrix as $row) {
                    foreach ($row['columns'] as $doorNo => $unit) {
                        if ($unit !== null) {
                            $colCounts[$doorNo] = ($colCounts[$doorNo] ?? 0) + 1;
                        }
                    }
                }

                // Summary aggregates
                $totalUnitsCount = 0;
                $availableCount = 0;
                $blockedCount = 0;
                $soldCount = 0;
                $parkingCount = 0;
                $parkingSoldCount = 0;
                $parkingAvailableCount = 0;
                $parkingBlockedCount = 0;

                foreach ($floorMatrix as $row) {
                    foreach ($row['columns'] as $u) {
                        if ($u) {
                            $totalUnitsCount++;
                            $st = strtolower($u->status);
                            if ($st === 'sold') $soldCount++;
                            elseif ($st === 'blocked') $blockedCount++;
                            elseif ($st === 'available') $availableCount++;
                        }
                    }
                }
                
                if (!empty($parkingRows)) {
                    foreach ($parkingRows as $pRow) {
                        foreach ($pRow['units'] as $pUnit) {
                            $parkingCount++;
                            $totalUnitsCount++;
                            $pst = strtolower($pUnit->status);
                            if ($pst === 'sold') {
                                $soldCount++;
                                $parkingSoldCount++;
                            } elseif ($pst === 'blocked') {
                                $blockedCount++;
                                $parkingBlockedCount++;
                            } elseif ($pst === 'available') {
                                $availableCount++;
                                $parkingAvailableCount++;
                            }
                        }
                    }
                }
            @endphp

            @if(empty($matrixColumns) && empty($parkingRows))
                <!-- Empty State -->
                <div class="flex flex-col items-center justify-center py-16 text-center">
                    <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center mb-4">
                        <svg class="w-7 h-7 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">No unit data available</p>
                    <p class="text-[10px] text-slate-400 mt-1">Add floors and units to see the property matrix.</p>
                </div>
            @else
                <!-- Calculate Max Columns needed -->
                @php
                    $maxFloorUnits = 0;
                    foreach ($floorMatrix as $row) {
                        $count = collect($row['columns'])->filter()->count();
                        if ($count > $maxFloorUnits) $maxFloorUnits = $count;
                    }
                    $maxParkingUnits = empty($parkingRows) ? 0 : collect($parkingRows)->max(fn($p) => $p['units']->count());
                    $totalGridCols = max($maxFloorUnits, $maxParkingUnits);
                @endphp

                <!-- Table Matrix Container -->
                <div class="overflow-x-auto relative rounded-2xl border border-slate-200/80 shadow-[0_2px_12px_-4px_rgba(0,0,0,0.05)] bg-white">
                    <table class="border-collapse w-full" style="min-width: max-content;">
                        <thead>
                            <tr class="border-b border-[#a38c29]/30 bg-[#a38c29] text-[10px] font-black text-white uppercase tracking-widest shadow-[0_1px_2px_0_rgba(0,0,0,0.02)]">
                                <!-- Floor label column -->
                                <th class="p-3.5 text-left sticky left-0 bg-[#a38c29] backdrop-blur-md z-10 min-w-[130px] border-r border-[#a38c29]/30 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.05)]">
                                    Floor / Unit
                                </th>
                                <!-- Dynamic Unit Column Headers -->
                                @for($i = 1; $i <= $totalGridCols; $i++)
                                    <th class="p-3.5 text-center min-w-[90px]">
                                        <span class="block text-white/90">{{ $i }}</span>
                                    </th>
                                @endfor
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white/40">
                            @php
                                $reversedFloors = array_reverse($floorMatrix);
                                $combinedFloors = [];
                                
                                $validParking = [];
                                foreach($parkingRows as $pRow) {
                                    if ($pRow['units']->count() == 0) continue;
                                    
                                    $dName = $pRow['floor']->name;
                                    
                                    $validParking[] = [
                                        'display_name' => $dName,
                                        'floor_number' => $pRow['floor']->floor_number ?? 0,
                                        'is_parking_row' => true,
                                        'columns' => collect($pRow['units'])->sortBy('door_no', SORT_NATURAL | SORT_FLAG_CASE)->values()->all()
                                    ];
                                }
                                
                                // Sort parking rows in ascending order
                                usort($validParking, function($a, $b) {
                                    return $a['floor_number'] <=> $b['floor_number'];
                                });
                                
                                foreach($reversedFloors as $row) {
                                    $row['is_parking_row'] = false;
                                    $combinedFloors[] = $row;
                                    if (strtolower(trim($row['display_name'])) === 'floor 3') {
                                        foreach($validParking as $vp) {
                                            $combinedFloors[] = $vp;
                                        }
                                    }
                                }
                                
                                $hasAddedParking = false;
                                foreach($combinedFloors as $cf) {
                                    if(isset($cf['is_parking_row']) && $cf['is_parking_row']) {
                                        $hasAddedParking = true;
                                    }
                                }
                                if (!$hasAddedParking) {
                                    $combinedFloors = array_merge($combinedFloors, $validParking);
                                }
                            @endphp

                            <!-- Combined Floor Rows -->
                            @foreach ($combinedFloors as $row)
                                @php
                                    $isParkingRow = $row['is_parking_row'] ?? false;
                                    $validUnits = collect($row['columns'])->filter()->values();
                                    
                                    $isParkingFloor = $isParkingRow;
                                    if (!$isParkingFloor) {
                                        $firstUnit = $validUnits->first();
                                        if ($firstUnit) {
                                            $isParkingFloor = ($firstUnit->unitType && stripos($firstUnit->unitType->name, 'park') !== false) 
                                                              || stripos($firstUnit->door_no, 'P') === 0;
                                        }
                                    }
                                @endphp
                                <tr class="hover:bg-[#a38c29]/5 transition-colors duration-200 group">
                                    <!-- Floor Label -->
                                    <td class="p-3.5 sticky left-0 bg-white/95 group-hover:bg-[#FAF8F2] backdrop-blur-md z-10 border-l-2 border-l-[#a38c29] border-r-2 border-r-[#a38c29] border-b-2 border-b-[#a38c29]/20 shadow-[2px_0_5px_-2px_rgba(0,0,0,0.05)] transition-colors duration-200">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-xl bg-[#a38c29]/15 text-[#a38c29] flex items-center justify-center shrink-0 border border-[#a38c29]/20">
                                                @if($isParkingFloor)
                                                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 16a2 2 0 11-4 0 2 2 0 014 0zm12 0a2 2 0 11-4 0 2 2 0 014 0zM4 16h-.5A1.5 1.5 0 012 14.5v-2c0-.5.2-1 .5-1.3l2-3.4A3 3 0 017 6.5h10a3 3 0 012.5 1.3l2 3.4c.3.3.5.8.5 1.3v2a1.5 1.5 0 01-1.5 1.5H20m-4-10v3m-8-3v3m12 1.5H4" />
                                                    </svg>
                                                @else
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                                    </svg>
                                                @endif
                                            </div>
                                            <div>
                                                <span class="block text-[10px] font-black text-slate-800 uppercase tracking-wide">{{ $row['display_name'] }}</span>
                                                <span class="block text-[9px] text-slate-400 font-bold mt-0.5">{{ collect($row['columns'])->filter()->count() }} {{ $isParkingRow ? 'Slot(s)' : 'Unit(s)' }}</span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Unit Cells -->
                                    @for ($i = 0; $i < $totalGridCols; $i++)
                                        <td class="p-2.5">
                                            @if ($i < $validUnits->count())
                                                @php $unit = $validUnits[$i]; @endphp
                                                
                                                @if ($isParkingRow)
                                                    @php 
                                                        $pStatus = strtolower($unit->status);
                                                        $isSold = ($pStatus === 'sold');
                                                        $isBlocked = ($pStatus === 'blocked');
                                                    @endphp
                                                    <div @mouseenter="hoveredUnit = { door_no: '{{ addslashes($unit->door_no) }}', floor: '{{ addslashes($row['display_name']) }}', area: 'Car Parking Space', status: '{{ ucfirst($unit->status) }}', price: '₹{{ number_format($unit->expected_sale_amount ?? 300000) }}', customer: '{{ $isSold && $unit->sale && $unit->sale->customer ? addslashes($unit->sale->customer->name) : '' }}' }; hoveredEl = $el"
                                                         @mouseleave="hoveredUnit = null"
                                                         @click="fetchUnit({{ $unit->id }})"
                                                         class="w-full min-w-[85px] py-2 px-2 flex flex-col items-center justify-center rounded-xl shadow-[0_2px_4px_-1px_rgba(0,0,0,0.05)] border border-transparent transition-all hover:-translate-y-1 hover:shadow-md cursor-pointer duration-200
                                                         @if($isSold) bg-rose-600 text-white shadow-rose-200/50 hover:shadow-rose-300/50 hover:border-rose-400
                                                         @elseif($isBlocked) bg-amber-500 text-white shadow-amber-200/50 hover:shadow-amber-300/50 hover:border-amber-400
                                                         @else bg-[#0B1E36] text-white shadow-slate-300/50 hover:shadow-slate-400/50 hover:border-slate-500 @endif">
                                                        <span class="text-[11px] font-black uppercase font-sans tracking-wide leading-tight drop-shadow-sm">{{ $unit->door_no }}</span>
                                                        <span class="text-[8.5px] font-bold mt-1 font-mono leading-none opacity-90 drop-shadow-sm">Parking</span>
                                                    </div>
                                                @else
                                                    @php
                                                        $status = strtolower($unit->status);
                                                        $isSold     = in_array($status, ['sold']);
                                                        $isBlocked  = ($status === 'blocked');
                                                        $isParkingUnit = ($unit->unitType && stripos($unit->unitType->name, 'park') !== false) || stripos($unit->door_no, 'P') === 0;
                                                    @endphp
                                                    <div @mouseenter="hoveredUnit = { door_no: '{{ addslashes($unit->door_no) }}', floor: '{{ addslashes($row['display_name']) }}', area: '{{ $unit->built_up_area ? $unit->built_up_area.' sq.ft' : 'N/A' }}', status: '{{ ucfirst($unit->status) }}', price: '₹{{ number_format($unit->expected_sale_amount ?? 0) }}', customer: '{{ $isSold && $unit->sale && $unit->sale->customer ? addslashes($unit->sale->customer->name) : '' }}' }; hoveredEl = $el"
                                                         @mouseleave="hoveredUnit = null"
                                                         @click="fetchUnit({{ $unit->id }})"
                                                         class="w-full min-w-[85px] py-2 px-2 flex flex-col items-center justify-center rounded-xl shadow-[0_2px_6px_-2px_rgba(0,0,0,0.1)] border border-transparent transition-all hover:-translate-y-1 hover:shadow-lg hover:shadow-indigo-200/40 cursor-pointer duration-200
                                                         @if ($isSold) bg-rose-600 text-white shadow-rose-200/50 hover:shadow-rose-300/50 hover:border-rose-400
                                                         @elseif ($isBlocked) bg-amber-500 text-white shadow-amber-200/50 hover:shadow-amber-300/50 hover:border-amber-400
                                                         @elseif ($isParkingUnit) bg-[#0B1E36] text-white shadow-slate-300/50 hover:shadow-slate-400/50 hover:border-slate-500
                                                         @else bg-emerald-500 text-white shadow-emerald-200/50 hover:shadow-emerald-300/50 hover:border-emerald-400 @endif">

                                                        <span class="text-[11px] font-black uppercase font-sans tracking-wide leading-tight drop-shadow-sm">
                                                            {{ $unit->door_no }}
                                                        </span>
                                                        <span class="text-[8.5px] font-bold mt-1 font-mono leading-none opacity-90 drop-shadow-sm">
                                                            {{ $unit->built_up_area ? number_format((float)$unit->built_up_area, 2) . ' Sq.ft' : 'N/A' }}
                                                        </span>
                                                    </div>
                                                @endif
                                            @else
                                                <div class="w-full min-w-[85px] h-12 border-2 border-dashed border-slate-100/80 rounded-xl bg-slate-50/30"></div>
                                            @endif
                                        </td>
                                    @endfor
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Hover Tooltip -->
                <div class="fixed z-[150] bg-white border border-[#EAE3CD] rounded-2xl shadow-2xl p-4 w-[260px] pointer-events-none space-y-2"
                     :style="`display: ${hoveredUnit ? 'block' : 'none'}; left: ${Math.max(10, Math.min(mouseX - 130, window.innerWidth - 270))}px; top: ${mouseY - 15}px; transform: translateY(-100%);`">

                    <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                        <div>
                            <span class="text-[8px] text-slate-400 font-bold uppercase tracking-wider block" x-text="hoveredUnit?.floor"></span>
                            <span class="text-xs font-black text-slate-800 uppercase tracking-wider" x-text="hoveredUnit?.door_no"></span>
                        </div>
                        <span class="text-[8px] font-black text-white px-2 py-0.5 rounded-full uppercase tracking-wider shadow-sm"
                              :class="{'bg-rose-600': hoveredUnit?.status === 'Sold', 'bg-blue-500': hoveredUnit?.status === 'Booked', 'bg-amber-500': hoveredUnit?.status === 'Blocked', 'bg-emerald-500': hoveredUnit?.status === 'Available', 'bg-slate-700': hoveredUnit?.status === 'Reserved'}"
                              x-text="hoveredUnit?.status"></span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-[9px] font-semibold text-slate-500 uppercase tracking-wider">
                        <div>
                            <span class="block text-[8px] text-slate-400 font-bold">Built Up Area</span>
                            <span class="text-slate-800 font-extrabold" x-text="hoveredUnit?.area"></span>
                        </div>
                        <div>
                            <span class="block text-[8px] text-slate-400 font-bold">Expected Sale</span>
                            <span class="text-[#a38c29] font-extrabold font-mono" x-text="hoveredUnit?.price"></span>
                        </div>
                        <div class="col-span-2" x-show="hoveredUnit?.customer">
                            <span class="block text-[8px] text-slate-400 font-bold">Sold To</span>
                            <span class="text-emerald-700 font-extrabold uppercase tracking-widest" x-text="hoveredUnit?.customer"></span>
                        </div>
                    </div>
                </div>

                <!-- Footer Summary Bar matching the design -->
                <div class="grid grid-cols-2 sm:grid-cols-6 gap-6 py-6 px-8 bg-gradient-to-r from-[#FAF8F2] to-white border border-[#EFECE1] shadow-sm rounded-3xl items-center">
                    
                    <!-- Summary Icon Column -->
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-[#FAF0D7] text-[#9C6D3B] flex items-center justify-center shadow-sm border border-[#EFECE1]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16m-7 6h7"/>
                            </svg>
                        </div>
                        <span class="font-extrabold text-[#0B1E36] text-sm uppercase tracking-widest">Summary</span>
                    </div>

                    <!-- Total Units -->
                    <div class="pl-2 border-l border-slate-200">
                        <span class="block text-[9px] text-slate-500 font-bold uppercase tracking-wider">Total Units</span>
                        <span class="text-slate-800 font-black text-xl font-mono mt-0.5 block">{{ $totalUnitsCount }}</span>
                    </div>

                    <!-- Available -->
                    <div class="flex items-center gap-3 pl-2 border-l border-slate-200">
                        <span class="w-5 h-5 rounded-lg bg-emerald-500 shadow-sm shrink-0"></span>
                        <div>
                            <span class="block text-[9px] text-slate-500 font-bold uppercase tracking-wider">Available</span>
                            <span class="text-slate-800 font-black text-xl font-mono mt-0.5 block">{{ $availableCount }}</span>
                        </div>
                    </div>

                    <!-- Pending / Blocked -->
                    <div class="flex items-center gap-3 pl-2 border-l border-slate-200">
                        <span class="w-5 h-5 rounded-lg bg-amber-500 shadow-sm shrink-0"></span>
                        <div>
                            <span class="block text-[9px] text-slate-500 font-bold uppercase tracking-wider">Blocked</span>
                            <span class="text-slate-800 font-black text-xl font-mono mt-0.5 block">{{ $blockedCount }}</span>
                        </div>
                    </div>

                    <!-- Sold -->
                    <div class="flex items-center gap-3 pl-2 border-l border-slate-200">
                        <span class="w-5 h-5 rounded-lg bg-rose-600 shadow-sm shrink-0"></span>
                        <div>
                            <span class="block text-[9px] text-slate-500 font-bold uppercase tracking-wider">Sold</span>
                            <span class="text-slate-800 font-black text-xl font-mono mt-0.5 block">{{ $soldCount }}</span>
                        </div>
                    </div>

                    <!-- Parking -->
                    <div class="flex items-center gap-3 pl-2 border-l border-slate-200">
                        <span class="w-5 h-5 rounded-lg bg-[#0B1E36] shadow-sm shrink-0"></span>
                        <div>
                            <span class="block text-[9px] text-slate-500 font-bold uppercase tracking-wider">Parking</span>
                            <div class="flex items-baseline gap-1.5 mt-0.5">
                                <span class="text-slate-800 font-black text-xl font-mono block">{{ $parkingCount }}</span>
                                <span class="text-[9px] text-slate-400 font-bold font-mono">({{ $parkingSoldCount }} sold)</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
            
            <!-- Dynamic Drawer Slide-Over Panel -->
            <div x-show="panelOpen" 
                 class="fixed inset-0 z-[120] overflow-hidden" 
                 style="display: none;"
                 @keydown.window.escape="panelOpen = false">
                <div class="absolute inset-0 overflow-hidden">
                    <!-- Overlay Backdrop -->
                    <div x-show="panelOpen" 
                         x-transition:enter="ease-in-out duration-300"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="ease-in-out duration-300"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         @click="panelOpen = false" 
                         class="absolute inset-0 bg-slate-900/60 transition-opacity"></div>

                    <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-10">
                        <div x-show="panelOpen" 
                             x-transition:enter="transform transition ease-in-out duration-350"
                             x-transition:enter-start="translate-x-full"
                             x-transition:enter-end="translate-x-0"
                             x-transition:leave="transform transition ease-in-out duration-350"
                             x-transition:leave-start="translate-x-0"
                             x-transition:leave-end="translate-x-full"
                             class="pointer-events-auto w-screen max-w-md">
                            
                            <div class="flex h-full flex-col overflow-y-scroll bg-white shadow-2xl border-l border-slate-200">
                                
                                <!-- Header Info -->
                                <div class="bg-slate-950 p-6 text-white border-b border-slate-900">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <span class="text-[9px] font-bold text-indigo-300 bg-indigo-950 px-2 py-0.5 rounded uppercase" 
                                                  x-text="unit && unit.unit_type ? unit.unit_type.name : ''"></span>
                                            <h2 class="text-sm font-bold tracking-tight uppercase" x-text="unit ? 'Unit ' + unit.door_no : ''"></h2>
                                        </div>
                                        <button @click="panelOpen = false" class="text-slate-400 hover:text-white rounded-lg transition-colors p-1.5">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                        </button>
                                    </div>

                                    <div class="mt-4 flex items-center justify-between text-xs text-slate-400 font-medium">
                                        <span>Floor: <strong class="text-white" x-text="unit && unit.floor ? unit.floor.name : ''"></strong></span>
                                        <span>Status: 
                                            <span class="ml-1 uppercase text-[9px] font-bold px-2 py-0.5 rounded"
                                                  :class="{
                                                      'bg-emerald-950 text-emerald-400 border border-emerald-800': unit && unit.status === 'available',
                                                      'bg-amber-950 text-amber-400 border border-amber-800': unit && unit.status === 'blocked',
                                                      'bg-blue-950 text-blue-400 border border-blue-800': unit && unit.status === 'booked',
                                                      'bg-rose-950 text-rose-400 border border-rose-800': unit && unit.status === 'sold',
                                                      'bg-slate-900 text-slate-400 border border-slate-800': unit && (unit.status === 'on_hold' || unit.status === 'parking')
                                                  }"
                                                  x-text="unit ? unit.status : ''"></span>
                                        </span>
                                    </div>
                                </div>

                                <!-- Drawer Navigation Tabs -->
                                <div class="flex border-b border-slate-200 text-xs font-bold uppercase tracking-wider text-center">
                                    <button @click="activeTab = 'details'" 
                                            :class="activeTab === 'details' ? 'border-[#a38c29] text-[#a38c29] border-b-2' : 'text-slate-500 hover:text-slate-800'"
                                            class="flex-1 py-3 transition">Details</button>
                                    <button @click="activeTab = 'rates'" 
                                            :class="activeTab === 'rates' ? 'border-[#a38c29] text-[#a38c29] border-b-2' : 'text-slate-500 hover:text-slate-800'"
                                            class="flex-1 py-3 transition">Rate Logs</button>
                                    <button @click="activeTab = 'status'" 
                                            :class="activeTab === 'status' ? 'border-[#a38c29] text-[#a38c29] border-b-2' : 'text-slate-500 hover:text-slate-800'"
                                            class="flex-1 py-3 transition">Status Logs</button>
                                </div>

                                <!-- Content Body -->
                                <div class="flex-1 p-6 overflow-y-auto space-y-6">
                                    
                                    <!-- Loading Spinner -->
                                    <div x-show="loading" class="flex flex-col items-center justify-center py-12 space-y-2">
                                        <div class="animate-spin rounded-full h-8 w-8 border-2 border-[#a38c29] border-t-transparent"></div>
                                        <span class="text-xs text-slate-400 font-bold uppercase tracking-wider">Loading details...</span>
                                    </div>

                                    <div x-show="!loading && unit">
                                        
                                        <!-- TAB 1: DETAILS -->
                                        <div x-show="activeTab === 'details'" class="space-y-6">
                                            <!-- Specs Matrix Card -->
                                            <div class="bg-slate-50 border border-slate-200/60 rounded-xl p-4 space-y-3 text-xs">
                                                <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Specifications</h4>
                                                <div class="grid grid-cols-2 gap-4">
                                                    <div>
                                                        <span class="text-slate-450 font-medium block">BUA Area</span>
                                                        <strong class="text-slate-850" x-text="unit && unit.built_up_area ? unit.built_up_area + ' Sq Ft' : 'N/A'"></strong>
                                                    </div>
                                                    <div>
                                                        <span class="text-slate-455 font-medium block">Carpet Area</span>
                                                        <strong class="text-slate-850" x-text="unit && unit.carpet_area ? unit.carpet_area + ' Sq Ft' : 'N/A'"></strong>
                                                    </div>
                                                    <div class="col-span-2 border-t border-slate-200/60 pt-2 grid grid-cols-2 gap-4">
                                                        <div>
                                                            <span class="text-slate-455 font-medium block">Expected Rate</span>
                                                            <strong class="text-slate-850 inline-block cursor-help" :data-amt-words="unit ? (unit.expected_rate_per_sqft || 0) : ''" x-text="unit ? '₹' + Number(unit.expected_rate_per_sqft || 0).toLocaleString('en-US') : ''"></strong>
                                                        </div>
                                                        <div>
                                                            <span class="text-slate-455 font-medium block">Expected Sale</span>
                                                            <strong class="text-emerald-700 inline-block cursor-help" :data-amt-words="unit ? (unit.expected_sale_amount || 0) : ''" x-text="unit ? '₹' + Number(unit.expected_sale_amount || 0).toLocaleString('en-US') : ''"></strong>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Sale Details (Shown if unit is sold) -->
                                            <div x-show="unit?.status === 'sold'" class="bg-emerald-50/50 border border-emerald-100 rounded-xl p-4 space-y-3 text-xs">
                                                <div class="flex items-center justify-between border-b border-emerald-100 pb-1.5">
                                                    <h4 class="text-[10px] font-extrabold text-emerald-800 uppercase tracking-widest">Sale Information</h4>
                                                    <span x-show="unit?.sale" class="text-[9px] font-bold text-emerald-700 bg-emerald-100 px-1.5 py-0.5 rounded" x-text="unit?.sale ? unit.sale.sale_number : ''"></span>
                                                </div>
                                                <div class="grid grid-cols-2 gap-3.5">
                                                    <div class="col-span-2">
                                                        <span class="text-emerald-650 block font-medium">Customer / Sold To</span>
                                                        <strong class="text-slate-800 font-extrabold" x-text="unit?.sale && unit.sale.customer ? unit.sale.customer.name : '-'"></strong>
                                                    </div>
                                                    <div x-show="unit?.sale && unit.sale.sale_date">
                                                        <span class="text-emerald-650 block font-medium">Sale Date</span>
                                                        <strong class="text-slate-800 font-extrabold" x-text="unit?.sale ? new Date(unit.sale.sale_date).toLocaleDateString() : 'N/A'"></strong>
                                                    </div>
                                                    <div>
                                                        <span class="text-emerald-650 block font-medium">Sale Area (BUA)</span>
                                                        <strong class="text-slate-800 font-extrabold" x-text="unit?.built_up_area ? unit.built_up_area + ' Sq Ft' : 'N/A'"></strong>
                                                    </div>
                                                    <div>
                                                        <span class="text-emerald-650 block font-medium">Expected Rate / Sq Ft</span>
                                                        <strong class="text-slate-850 font-extrabold inline-block cursor-help" :data-amt-words="unit ? (unit.expected_rate_per_sqft || 0) : ''" x-text="unit ? '₹' + Number(unit.expected_rate_per_sqft || 0).toLocaleString('en-US') : ''"></strong>
                                                    </div>
                                                    <div>
                                                        <span class="text-emerald-650 block font-medium">Sale Rate / Sq Ft</span>
                                                        <strong class="text-slate-800 font-extrabold inline-block cursor-help" :data-amt-words="unit ? (unit.sale_rate_per_sqft || (unit.sale ? unit.sale.rate_per_sqft : 0)) : ''" x-text="unit ? '₹' + Number(unit.sale_rate_per_sqft || (unit.sale ? unit.sale.rate_per_sqft : 0)).toLocaleString('en-US') : ''"></strong>
                                                    </div>
                                                    <div>
                                                        <span class="text-emerald-650 block font-medium">Expected Price</span>
                                                        <strong class="text-slate-850 font-extrabold inline-block cursor-help" :data-amt-words="unit ? (unit.expected_sale_amount || 0) : ''" x-text="unit ? '₹' + Number(unit.expected_sale_amount || 0).toLocaleString('en-US') : ''"></strong>
                                                    </div>
                                                    <div>
                                                        <span class="text-emerald-650 block font-medium">Actual Sale Price</span>
                                                        <strong class="text-emerald-800 font-extrabold inline-block cursor-help" :data-amt-words="unit ? (unit.sale_amount || (unit.sale ? unit.sale.sale_amount : 0)) : ''" x-text="unit ? '₹' + Number(unit.sale_amount || (unit.sale ? unit.sale.sale_amount : 0)).toLocaleString('en-US') : ''"></strong>
                                                    </div>
                                                    <div class="col-span-2 bg-rose-50 border border-rose-100 rounded-lg p-2.5">
                                                        <span class="text-rose-600 block font-bold text-[9px] uppercase tracking-wider">Shortfall / Difference</span>
                                                        <strong class="text-rose-750 font-extrabold text-sm inline-block cursor-help" :data-amt-words="unit ? (unit.difference || 0) : ''" x-text="unit ? '₹' + Number(unit.difference || 0).toLocaleString('en-US') : ''"></strong>
                                                    </div>
                                                    <div x-show="unit?.sale">
                                                        <span class="text-emerald-650 block font-medium">Total Amount (Tax Inc.)</span>
                                                        <strong class="text-emerald-850 font-extrabold inline-block cursor-help" :data-amt-words="unit?.sale ? (unit.sale.total_amount || 0) : ''" x-text="unit?.sale ? '₹' + Number(unit.sale.total_amount || 0).toLocaleString('en-US') : ''"></strong>
                                                    </div>
                                                    <div x-show="unit?.sale">
                                                        <span class="text-emerald-650 block font-medium">Remaining Bal.</span>
                                                        <strong class="text-rose-750 font-extrabold inline-block cursor-help" :data-amt-words="unit?.sale ? (unit.sale.remaining_balance || 0) : ''" x-text="unit?.sale ? '₹' + Number(unit.sale.remaining_balance || 0).toLocaleString('en-US') : ''"></strong>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Booking Details (Shown if unit is booked and has linked booking information) -->
                                            <div x-show="unit?.status === 'booked' && unit?.booking" class="bg-blue-50/50 border border-blue-100 rounded-xl p-4 space-y-3 text-xs">
                                                <div class="flex items-center justify-between border-b border-blue-100 pb-1.5">
                                                    <h4 class="text-[10px] font-extrabold text-blue-800 uppercase tracking-widest">Booking Information</h4>
                                                    <span class="text-[9px] font-bold text-blue-700 bg-blue-100 px-1.5 py-0.5 rounded" x-text="unit?.booking ? unit.booking.booking_number : ''"></span>
                                                </div>
                                                <div class="grid grid-cols-2 gap-3.5">
                                                    <div class="col-span-2">
                                                        <span class="text-blue-650 block font-medium">Customer</span>
                                                        <strong class="text-slate-800 font-extrabold" x-text="unit?.booking && unit.booking.customer ? unit.booking.customer.name : '-'"></strong>
                                                    </div>
                                                    <div>
                                                        <span class="text-blue-650 block font-medium">Booking Date</span>
                                                        <strong class="text-slate-800 font-extrabold" x-text="unit?.booking && unit.booking.agreement_date ? new Date(unit.booking.agreement_date).toLocaleDateString() : 'N/A'"></strong>
                                                    </div>
                                                    <div>
                                                        <span class="text-blue-650 block font-medium">Booking Amount</span>
                                                        <strong class="text-blue-850 font-extrabold inline-block cursor-help" :data-amt-words="unit?.booking ? (unit.booking.amount || 0) : ''" x-text="unit?.booking ? '₹' + Number(unit.booking.amount || 0).toLocaleString('en-US') : ''"></strong>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- TAB 2: RATE HISTORY -->
                                        <div x-show="activeTab === 'rates'" class="space-y-4">
                                            <h4 class="text-[10px] font-bold text-slate-450 uppercase tracking-widest mb-2">Pricing History Logs (Append-Only)</h4>
                                            <div class="relative pl-6 border-l border-slate-200 space-y-4">
                                                <template x-for="log in unit?.rate_logs" :key="log.id">
                                                    <div class="relative">
                                                        <!-- Icon indicator -->
                                                        <span class="absolute -left-[30px] top-0.5 bg-indigo-100 text-indigo-700 border-2 border-white rounded-full w-4 h-4 flex items-center justify-center">
                                                            <span class="w-1.5 h-1.5 bg-[#a38c29] rounded-full"></span>
                                                        </span>
                                                        <div class="text-xs">
                                                            <div class="flex items-center justify-between font-semibold text-slate-900">
                                                                <span class="cursor-help" :data-amt-words="log.rate || 0" x-text="'₹' + Number(log.rate).toLocaleString('en-US')"></span>
                                                                <span class="text-[10px] text-slate-400 font-medium" x-text="log.effective_from ? new Date(log.effective_from).toLocaleDateString() : 'N/A'"></span>
                                                            </div>
                                                            <p class="text-slate-500 font-medium mt-1" x-text="log.reason ?? 'No reason provided'"></p>
                                                            <div class="text-[10px] text-slate-400 mt-0.5">
                                                                Updated by: <span class="font-bold text-slate-650" x-text="log.user ? log.user.name : 'System'"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>

                                        <!-- TAB 3: STATUS HISTORY -->
                                        <div x-show="activeTab === 'status'" class="space-y-4">
                                            <h4 class="text-[10px] font-bold text-slate-455 uppercase tracking-widest mb-2">Status Change Logs (Append-Only)</h4>
                                            <div class="relative pl-6 border-l border-slate-200 space-y-4">
                                                <template x-for="log in unit?.status_logs" :key="log.id">
                                                    <div class="relative">
                                                        <!-- Icon indicator -->
                                                        <span class="absolute -left-[30px] top-0.5 bg-slate-100 border-2 border-white rounded-full w-4 h-4 flex items-center justify-center">
                                                            <span class="w-1.5 h-1.5 bg-slate-500 rounded-full"></span>
                                                        </span>
                                                        <div class="text-xs">
                                                            <div class="flex items-center gap-2 font-bold uppercase text-[9px]">
                                                                <span class="text-slate-450" x-text="log.from_status ? log.from_status : 'NEW'"></span>
                                                                <span class="text-slate-400">&rarr;</span>
                                                                <span class="text-slate-800" x-text="log.to_status"></span>
                                                            </div>
                                                            <p class="text-slate-500 font-medium mt-1" x-text="log.reason ?? 'No reason provided'"></p>
                                                            <div class="flex justify-between items-center text-[10px] text-slate-400 mt-1">
                                                                <span x-text="log.user ? 'Changed by: ' + log.user.name : 'Changed by: System'"></span>
                                                                <span x-text="new Date(log.created_at).toLocaleDateString()"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>















    <script>
        document.addEventListener("DOMContentLoaded", function() {
            @php
                $partnerNames = $partners->pluck('name')->toArray();
                $totalPayoutsData = $partners->pluck('total_allocated')->toArray();
                $totalCapitalData = $partners->pluck('total_contributed')->toArray();
            @endphp
            var options = {
                series: [{
                    name: 'Total Payouts Received',
                    data: {!! json_encode($totalPayoutsData) !!}
                }, {
                    name: 'Capital Contributed',
                    data: {!! json_encode($totalCapitalData) !!}
                }],
                chart: {
                    type: 'bar',
                    height: '100%',
                    fontFamily: 'Outfit, sans-serif',
                    toolbar: { show: false }
                },
                plotOptions: {
                    bar: {
                        horizontal: false,
                        columnWidth: '60%',
                        endingShape: 'rounded',
                        borderRadius: 3
                    },
                },
                dataLabels: {
                    enabled: false
                },
                stroke: {
                    show: true,
                    width: 2,
                    colors: ['transparent']
                },
                colors: ['#10b981', '#d97706'],
                xaxis: {
                    categories: {!! json_encode($partnerNames) !!},
                    labels: {
                        style: {
                            colors: '#64748b',
                            fontSize: '11px',
                            fontWeight: 600
                        }
                    },
                    axisBorder: {
                        show: false
                    },
                    axisTicks: {
                        show: false
                    }
                },
                yaxis: {
                    labels: {
                        style: {
                            colors: '#64748b',
                            fontSize: '10px',
                            fontWeight: 600
                        },
                        formatter: function (val) {
                            if (val >= 10000000) {
                                return "₹" + (val / 10000000).toFixed(1) + "Cr";
                            } else if (val >= 100000) {
                                return "₹" + (val / 100000).toFixed(1) + "L";
                            }
                            return "₹" + val.toLocaleString('en-IN');
                        }
                    }
                },
                fill: {
                    opacity: 1
                },
                legend: {
                    position: 'top',
                    horizontalAlign: 'left',
                    fontSize: '11px',
                    fontWeight: 700,
                    labels: { colors: '#0f172a' },
                    markers: {
                        width: 10,
                        height: 10,
                        radius: 2
                    }
                },
                grid: {
                    borderColor: '#f1f5f9',
                    strokeDashArray: 4,
                },
                tooltip: {
                    theme: 'light',
                    y: {
                        formatter: function (val) {
                            return "₹ " + val.toLocaleString('en-IN')
                        }
                    }
                }
            };

            if (document.querySelector("#partnerBalancesChart")) {
                var chart = new ApexCharts(document.querySelector("#partnerBalancesChart"), options);
                chart.render();
            }
        });

        function partnerManagementApp() {
            return {
                showPayoutModal: false,
                modalPartnerOpen: false,
                modalPartnerSearch: '',
                modalProjectOpen: false,
                modalPaymentModeOpen: false,
                modalBankOpen: false,
                modalBankSearch: '',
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

                partners: @json($partners) || [],
                projects: @json($projects) || [],
                companyBankAccounts: @json($companyBankAccounts ?? []) || [],
                paymentModes: @json($paymentModes ?? []) || [],
                matrixList: @json($matrixPartners ?? []) || [],

                init() {
                    const urlParams = new URLSearchParams(window.location.search);
                    if (urlParams.get('open_payout_modal') === '1' || urlParams.get('open_payout') === '1' || urlParams.get('payout') === '1') {
                        const pId = urlParams.get('partner_id') || '';
                        this.openPayoutModal(pId);
                    }
                },

                getProjectLabel(id, fallback = '-- Choose Project --') {
                    if (!id) return fallback;
                    const found = (this.projects || []).find(p => String(p.id) === String(id));
                    return found ? found.name : fallback;
                },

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

                get modalPayoutAmount() {
                    return Number(this.modalData.allocated_amount || 0);
                },

                get modalBankBalanceAfterPayout() {
                    if (this.modalData.is_historical) return this.modalSelectedBankBalance;
                    return this.modalSelectedBankBalance - this.modalPayoutAmount;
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
                    if (this.isPartnerInsufficient) {
                        return `Payout amount (${this.formatCurrency(this.modalPayoutAmount)}) exceeds available partner balance (${this.formatCurrency(this.modalSelectedPartnerBalance)}).`;
                    }
                    return '';
                },

                openPayoutModal(partnerId = null, projectId = null) {
                    this.modalErrors = {};
                    this.modalPartnerOpen = false;
                    this.modalPartnerSearch = '';
                    this.modalProjectOpen = false;
                    this.modalPaymentModeOpen = false;
                    this.modalBankOpen = false;
                    this.modalBankSearch = '';
                    this.modalData.partner_id = partnerId ? String(partnerId) : '';
                    this.modalData.project_id = projectId ? String(projectId) : ((this.projects && this.projects[0]) ? String(this.projects[0].id) : '');
                    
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
                    } else if (this.isPartnerInsufficient) {
                        this.modalErrors.allocated_amount = `Payout amount exceeds available partner balance (${this.formatCurrency(this.modalSelectedPartnerBalance)})`;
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

                formatCurrency(num) {
                    const val = Math.abs(Number(num || 0));
                    return 'Rs. ' + Math.round(val).toLocaleString('en-IN');
                }
            };
        }
    </script>
@include('partials.amount-words-tooltip')

</x-erp-layout>
