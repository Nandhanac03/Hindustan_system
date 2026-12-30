<x-erp-layout title="EMI & Interest Payment Release" headerTitle="EMI & Interest Payment Release Directory">

@php
    $loansListData = $loans->map(function($loan) {
        $paymentStatus = 'PAID';
        $statusColor = 'bg-emerald-50 border-emerald-100 text-emerald-700';
        $isOverdue = false;
        $currentEmi = 0;
        $principalComp = 0;
        $interestComp = 0;
        $nextDueDate = null;
        $nextDueDateFormatted = '—';

        if ($loan->status === 'Closed') {
            $paymentStatus = 'CLOSED';
            $statusColor = 'bg-slate-100 border-slate-200 text-slate-500';
        } elseif ($loan->next_emi) {
            $currentEmi = max(0, (float)$loan->next_emi->emi_amount - (float)$loan->next_emi->amount_paid);
            $principalComp = (float)$loan->next_emi->principal_component;
            $interestComp = (float)$loan->next_emi->interest_component;
            $nextDueDate = $loan->next_emi->due_date;
            $dueDate = \Carbon\Carbon::parse($loan->next_emi->due_date);
            $nextDueDateFormatted = $dueDate->format('d M Y');
            
            if ($dueDate->lt(now()->startOfDay())) {
                $paymentStatus = 'OVERDUE';
                $statusColor = 'bg-rose-50 border-rose-100 text-rose-700 animate-pulse';
                $isOverdue = true;
            } else {
                $paymentStatus = 'DUE';
                $statusColor = 'bg-amber-50 border-amber-100 text-amber-700';
            }
        }

        $principalAmount = (float)$loan->principal_amount;
        $paidPrincipal = (float)($loan->paid_principal_to_date ?? 0);
        $repaidPct = $principalAmount > 0 ? min(100, round(($paidPrincipal / $principalAmount) * 100, 1)) : 0;
        $totalEmis = (int)($loan->total_emis_count ?? $loan->tenure_months ?? 0);
        $paidEmis = (int)($loan->paid_emis_count ?? 0);
        $pendingEmis = max(0, $totalEmis - $paidEmis);

        return [
            'id' => $loan->id,
            'loan_account_no' => $loan->loan_account_no ?? '',
            'project_id' => $loan->project_id,
            'project_name' => $loan->project->name ?? '—',
            'project_code' => $loan->project->code ?? '',
            'lender_name' => $loan->lender_name ?? '',
            'principal_amount' => $principalAmount,
            'current_emi' => $currentEmi,
            'principal_component' => $principalComp,
            'interest_component' => $interestComp,
            'next_due_date' => $nextDueDate,
            'next_due_date_formatted' => $nextDueDateFormatted,
            'payment_status' => $paymentStatus,
            'status_color' => $statusColor,
            'status' => $loan->status,
            'is_overdue' => $isOverdue,
            'interest_rate' => (float)$loan->interest_rate,
            'outstanding_balance' => (float)$loan->outstanding_balance,
            'schedule_url' => route('loans.schedule', $loan->id),
            'tenure_months' => (int)$loan->tenure_months,
            'start_date' => $loan->start_date ? \Carbon\Carbon::parse($loan->start_date)->format('d M Y') : '—',
            'start_date_raw' => $loan->start_date ? \Carbon\Carbon::parse($loan->start_date)->format('Y-m-d') : ($loan->created_at ? $loan->created_at->format('Y-m-d') : ''),
            'schedule_type' => $loan->schedule_type === 'reducing_balance' ? 'Reducing Balance' : 'Flat Rate',
            'paid_principal_to_date' => $paidPrincipal,
            'cumulative_interest_paid' => (float)($loan->cumulative_interest_paid ?? 0),
            'base_emi' => (float)($loan->base_emi ?? 0),
            'ledger_account_name' => $loan->ledgerAccount?->name ?? '—',
            'interest_account_name' => $loan->interestAccount?->name ?? '—',
            'next_installment_no' => $loan->next_emi?->installment_no ?? null,
            'total_emis_count' => $totalEmis,
            'paid_emis_count' => $paidEmis,
            'pending_emis_count' => $pendingEmis,
            'repaid_percentage' => $repaidPct,
            'total_prepayments' => (float)($loan->prepayments ? $loan->prepayments->sum('prepayment_amount') : 0),
        ];
    })->values();
@endphp

<div class="max-w-[1800px] mx-auto space-y-6" x-data="loanApp()">
    {{-- Top Action Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-lg font-bold text-slate-900 tracking-tight uppercase">EMI & Interest Payment Release</h1>
            <p class="text-xs text-slate-500 mt-1">Record monthly EMI payments, principal/interest splits and payoff adjustments.</p>
        </div>

        <div class="flex items-center gap-3">
            <button @click="openInterestLogsModal()" class="inline-flex items-center gap-2 px-3.5 py-2 border border-slate-200 hover:border-[#a38c29]/50 hover:bg-slate-50 text-slate-700 hover:text-[#8a7522] rounded-xl text-xs font-bold transition shadow-sm uppercase tracking-wide cursor-pointer bg-white">
                <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Interest Edit Log
            </button>
            <button @click="openAddModal()" class="inline-flex items-center gap-2 px-4 py-2 bg-[#a38c29] hover:bg-[#8a7522] text-white rounded-xl text-xs font-bold transition shadow-md shadow-[#a38c29]/20 uppercase tracking-wide cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Create Loan Account
            </button>
        </div>
    </div>

    {{-- Alert Toast --}}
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

    {{-- KPI Metrics Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        {{-- Card 1: Total Outstanding --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#a38c29]/40 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(163,140,41,0.15)]">
            <div class="flex flex-wrap xl:flex-nowrap items-start xl:items-center justify-between gap-2 mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] border border-[#a38c29]/20 transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider leading-tight">Total Outstanding</span>
                </div>
                <span class="text-[9px] text-slate-500 font-bold bg-white px-2 py-0.5 rounded-md border border-slate-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-[#a38c29]/40 group-hover:text-[#8a7522] group-hover:bg-[#a38c29]/5">Outstanding</span>
            </div>
            
            <div class="mt-2">
                <span data-amt-words="{{ (float)($totalOutstanding ?? 0) }}"
                      class="text-xl xl:text-2xl font-black text-slate-900 font-mono tracking-tight inline-block cursor-help group-hover:text-[#a38c29] transition-colors duration-300">₹{{ number_format((float)($totalOutstanding ?? 0), 2) }}</span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Across {{ $activeLoansCount ?? 0 }} {{ ($activeLoansCount ?? 0) == 1 ? 'Loan' : 'Loans' }}</p>
            </div>
        </div>

        {{-- Card 2: Active Loans --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#0D9488] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#0D9488]/40 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(13,148,136,0.15)]">
            <div class="flex flex-wrap xl:flex-nowrap items-start xl:items-center justify-between gap-2 mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-[#0D9488]/10 flex items-center justify-center text-[#0D9488] border border-[#0D9488]/20 transition-all duration-300 group-hover:bg-[#0D9488] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider leading-tight">Active Loans</span>
                </div>
                <span class="text-[9px] text-slate-500 font-bold bg-white px-2 py-0.5 rounded-md border border-slate-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-[#0D9488]/40 group-hover:text-[#0D9488] group-hover:bg-[#0D9488]/5">Live</span>
            </div>
            
            <div class="mt-2">
                <span class="text-2xl xl:text-3xl font-black text-slate-800 font-sans tracking-tight block group-hover:text-[#0D9488] transition-colors duration-300">{{ $activeLoansCount ?? 0 }}</span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Total active accounts.</p>
            </div>
        </div>

        {{-- Card 3: Total Principal Paid --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-emerald-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(16,185,129,0.15)]">
            <div class="flex flex-wrap xl:flex-nowrap items-start xl:items-center justify-between gap-2 mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100/60 transition-all duration-300 group-hover:bg-emerald-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider leading-tight">Principal Paid</span>
                </div>
                <span class="text-[9px] text-slate-500 font-bold bg-white px-2 py-0.5 rounded-md border border-slate-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-emerald-300 group-hover:text-emerald-700 group-hover:bg-emerald-50/50">Cleared</span>
            </div>
            
            <div class="mt-2">
                <span data-amt-words="{{ (float)($totalPaidPrincipal ?? 0) }}"
                      class="text-xl xl:text-2xl font-black text-slate-800 font-mono tracking-tight inline-block cursor-help group-hover:text-emerald-700 transition-colors duration-300">₹{{ number_format((float)($totalPaidPrincipal ?? 0), 2) }}</span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Principal repaid.</p>
            </div>
        </div>

        {{-- Card 4: Paid Interest Cost --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-amber-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-amber-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(245,158,11,0.15)]">
            <div class="flex flex-wrap xl:flex-nowrap items-start xl:items-center justify-between gap-2 mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-amber-50 flex items-center justify-center text-amber-600 border border-amber-100/60 transition-all duration-300 group-hover:bg-amber-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider leading-tight">Interest Paid</span>
                </div>
                <span class="text-[9px] text-slate-500 font-bold bg-white px-2 py-0.5 rounded-md border border-slate-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-amber-300 group-hover:text-amber-700 group-hover:bg-amber-50/50">Expense</span>
            </div>
            
            <div class="mt-2">
                <span data-amt-words="{{ (float)($totalPaidInterest ?? 0) }}"
                      class="text-xl xl:text-2xl font-black text-slate-800 font-mono tracking-tight inline-block cursor-help group-hover:text-amber-700 transition-colors duration-300">₹{{ number_format((float)($totalPaidInterest ?? 0), 2) }}</span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Interest paid so far.</p>
            </div>
        </div>
    </div>

    {{-- Pending EMI Alert (Above Filters) --}}
    @if(isset($totalPendingCount) && $totalPendingCount > 0)
        <div x-data="{ showPendingAlert: true }" x-show="showPendingAlert" x-transition class="p-4 rounded-xl bg-amber-50 border border-amber-250 text-amber-800 text-xs font-bold uppercase tracking-wide flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-amber-600 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>
                    @if(isset($overdueCount) && $overdueCount > 0)
                        Attention: <strong class="text-amber-900">{{ $overdueCount }}</strong> EMI payments are overdue and <strong class="text-amber-900">{{ $dueThisMonthCount }}</strong> are due this month — Total <strong class="text-amber-900 cursor-help" data-amt-words="{{ (float)($totalPendingAmount ?? 0) }}">₹{{ number_format($totalPendingAmount, 2) }}</strong>.
                    @else
                        Attention: <strong class="text-amber-900">{{ $totalPendingCount }}</strong> EMI payments are pending this month, totaling <strong class="text-amber-900 cursor-help" data-amt-words="{{ (float)($totalPendingAmount ?? 0) }}">₹{{ number_format($totalPendingAmount, 2) }}</strong>.
                    @endif
                </span>
            </div>
            <button type="button" @click="showPendingAlert = false" class="w-7 h-7 rounded-lg bg-amber-100/80 hover:bg-amber-200 text-amber-800 hover:text-amber-950 flex items-center justify-center font-bold text-sm transition cursor-pointer shrink-0" title="Dismiss Alert">
                ✕
            </button>
        </div>
    @endif

    {{-- Filters (Live In-Memory, Zero Page Reload) --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 py-4 px-4 shadow-xs mb-4 mt-4">
        <div class="flex flex-wrap items-center gap-2.5 text-xs font-semibold w-full">
            
            {{-- Search Account / Loan No --}}
            <div class="relative flex-grow min-w-[200px]">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input type="text" x-model="filters.search" @input="triggerLoadingEffect()" placeholder="Search Account / Loan No / Project / Bank..." class="w-full erp-search-input pl-10 pr-8">
                <template x-if="filters.search">
                    <button type="button" @click="filters.search = ''; triggerLoadingEffect()" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
                </template>
            </div>

            {{-- Lending Bank Search & Select Filter --}}
            <div class="relative flex-grow min-w-[200px]" @click.outside="bankDropdownOpen = false">
                {{-- Trigger Button --}}
                <button type="button" @click="bankDropdownOpen = !bankDropdownOpen; if(bankDropdownOpen) $nextTick(() => $refs.bankSearchInput?.focus())"
                     class="w-full erp-dropdown-trigger" :class="bankDropdownOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate">
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <span class="truncate" :class="filters.lender_name ? 'text-slate-900 font-extrabold' : 'text-slate-600 font-bold'" x-text="selectedBankLabel"></span>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0 ml-2">
                        <template x-if="filters.lender_name">
                            <span @click.stop="selectBank('')" class="text-slate-400 hover:text-rose-600 transition p-0.5 cursor-pointer" title="Clear selection">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </span>
                        </template>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="bankDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </button>

                {{-- Dropdown Search Menu --}}
                <div x-show="bankDropdownOpen" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-1 scale-98"
                     class="erp-dropdown-popover min-w-[240px]" 
                     style="display: none;">
                    
                    {{-- Search Input Header --}}
                    <div class="p-2 border-b border-slate-100 bg-slate-50/90 sticky top-0 z-10">
                        <div class="relative">
                            <input type="text" 
                                   x-ref="bankSearchInput" 
                                   x-model="bankSearch" 
                                   placeholder="Search bank name or IFSC..." 
                                   @keydown.escape="bankDropdownOpen = false"
                                   class="w-full erp-search-input pl-8 pr-7 py-1.5 text-xs">
                            <svg class="w-3.5 h-3.5 text-[#a38c29] absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <template x-if="bankSearch">
                                <button type="button" @click="bankSearch = ''; $refs.bankSearchInput?.focus()" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                            </template>
                        </div>
                    </div>

                    {{-- List of Banks --}}
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-48 text-xs font-semibold">
                        {{-- All Lending Banks Option --}}
                        <div @click="selectBank('')"
                             class="erp-dropdown-option"
                             :class="!filters.lender_name ? 'selected-all' : ''">
                            <span>All Lending Banks</span>
                            <template x-if="!filters.lender_name">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            </template>
                        </div>

                        {{-- Filtered Bank Items --}}
                        <template x-for="b in filteredBanks" :key="b.name">
                            <div @click="selectBank(b.name)"
                                 class="erp-dropdown-option"
                                 :class="filters.lender_name === b.name ? 'selected' : ''">
                                <div class="flex items-center gap-2 truncate">
                                    <span class="truncate" x-text="b.name"></span>
                                    <template x-if="b.ifsc">
                                        <span class="text-[9px] font-mono px-1.5 py-0.5 bg-slate-100 rounded text-slate-500 font-normal" x-text="b.ifsc"></span>
                                    </template>
                                </div>
                                <template x-if="filters.lender_name === b.name">
                                    <svg class="w-4 h-4 text-emerald-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                </template>
                            </div>
                        </template>

                        {{-- Empty State --}}
                        <template x-if="filteredBanks.length === 0">
                            <div class="p-3 text-center text-xs text-slate-400 italic">No matching lending banks found.</div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Associated Project Dropdown --}}
            <div class="relative flex-grow min-w-[200px]" @click.outside="projectDropdownOpen = false">
                {{-- Trigger Button --}}
                <button type="button" @click="projectDropdownOpen = !projectDropdownOpen; if(projectDropdownOpen) $nextTick(() => $refs.projectSearchInput?.focus())"
                     class="w-full erp-dropdown-trigger" :class="projectDropdownOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate">
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        <span class="truncate" :class="filters.project_id ? 'text-slate-900 font-extrabold' : 'text-slate-600 font-bold'" x-text="selectedProjectLabel"></span>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0 ml-2">
                        <template x-if="filters.project_id">
                            <span @click.stop="selectProject('')" class="text-slate-400 hover:text-rose-600 transition p-0.5 cursor-pointer" title="Clear selection">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </span>
                        </template>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="projectDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </button>

                {{-- Dropdown Search Menu --}}
                <div x-show="projectDropdownOpen" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-1 scale-98"
                     class="erp-dropdown-popover min-w-[240px]" 
                     style="display: none;">
                    
                    {{-- Search Input Header --}}
                    <div class="p-2 border-b border-slate-100 bg-slate-50/90 sticky top-0 z-10">
                        <div class="relative">
                            <input type="text" 
                                   x-ref="projectSearchInput" 
                                   x-model="projectSearch" 
                                   placeholder="Search project..." 
                                   @keydown.escape="projectDropdownOpen = false"
                                   class="w-full erp-search-input pl-8 pr-7 py-1.5 text-xs">
                            <svg class="w-3.5 h-3.5 text-[#a38c29] absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <template x-if="projectSearch">
                                <button type="button" @click="projectSearch = ''; $refs.projectSearchInput?.focus()" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                            </template>
                        </div>
                    </div>

                    {{-- List of Projects --}}
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-48 text-xs font-semibold">
                        {{-- All Projects Option --}}
                        <div @click="selectProject('')"
                             class="erp-dropdown-option"
                             :class="!filters.project_id ? 'selected-all' : ''">
                            <span>All Projects</span>
                            <template x-if="!filters.project_id">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            </template>
                        </div>

                        {{-- Filtered Project Items --}}
                        <template x-for="p in filteredProjects" :key="p.id">
                            <div @click="selectProject(p.id)"
                                 class="erp-dropdown-option"
                                 :class="String(filters.project_id) === String(p.id) ? 'selected' : ''">
                                <span class="truncate" x-text="p.name"></span>
                                <template x-if="String(filters.project_id) === String(p.id)">
                                    <svg class="w-4 h-4 text-emerald-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                </template>
                            </div>
                        </template>

                        {{-- Empty State --}}
                        <template x-if="filteredProjects.length === 0">
                            <div class="p-3 text-center text-xs text-slate-400 italic">No matching projects found.</div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Financial Year Dropdown --}}
            <div class="relative flex-grow min-w-[170px]" @click.outside="fyDropdownOpen = false">
                {{-- Trigger Button --}}
                <button type="button" @click="fyDropdownOpen = !fyDropdownOpen; bankDropdownOpen = false; projectDropdownOpen = false; statusDropdownOpen = false;"
                     class="w-full erp-dropdown-trigger" :class="fyDropdownOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate">
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span class="truncate" :class="filters.financial_year && filters.financial_year !== 'All' ? 'text-slate-900 font-extrabold' : 'text-slate-600 font-bold'" x-text="getSelectedFyName()"></span>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0 ml-2">
                        <template x-if="filters.financial_year && filters.financial_year !== 'All'">
                            <span @click.stop="selectFinancialYear('All')" class="text-slate-400 hover:text-rose-600 transition p-0.5 cursor-pointer" title="Clear Financial Year">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </span>
                        </template>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="fyDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </button>

                {{-- Dropdown Menu --}}
                <div x-show="fyDropdownOpen" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-1 scale-98"
                     class="erp-dropdown-popover min-w-[200px]"
                     style="display: none;">

                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-60 text-xs font-semibold">
                        <div @click="selectFinancialYear('All')"
                             class="erp-dropdown-option"
                             :class="filters.financial_year === 'All' ? 'selected-all' : ''">
                            <span>All Financial Years</span>
                            <template x-if="filters.financial_year === 'All'">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            </template>
                        </div>
                        <template x-for="fy in financialYearsList" :key="fy.value">
                            <div @click="selectFinancialYear(fy.value)"
                                 class="erp-dropdown-option"
                                 :class="filters.financial_year === fy.value ? 'selected' : ''">
                                <span x-text="fy.label"></span>
                                <template x-if="filters.financial_year === fy.value">
                                    <svg class="w-4 h-4 text-emerald-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Loan Status Dropdown --}}
            <div class="relative flex-grow min-w-[160px]" @click.outside="statusDropdownOpen = false">
                {{-- Trigger Button --}}
                <button type="button" @click="statusDropdownOpen = !statusDropdownOpen"
                     class="w-full erp-dropdown-trigger" :class="statusDropdownOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate">
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span class="truncate" :class="filters.status ? 'text-slate-900 font-extrabold' : 'text-slate-600 font-bold'" x-text="selectedStatusLabel"></span>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0 ml-2">
                        <template x-if="filters.status">
                            <span @click.stop="selectStatus('')" class="text-slate-400 hover:text-rose-600 transition p-0.5 cursor-pointer" title="Clear selection">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </span>
                        </template>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="statusDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </button>

                {{-- Dropdown Menu --}}
                <div x-show="statusDropdownOpen" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-1 scale-98"
                     class="erp-dropdown-popover min-w-[180px]" 
                     style="display: none;">
                    
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-48 text-xs font-semibold">
                        <div @click="selectStatus('')"
                             class="erp-dropdown-option"
                             :class="!filters.status ? 'selected-all' : ''">
                            <span>All Statuses</span>
                            <template x-if="!filters.status">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            </template>
                        </div>

                        <div @click="selectStatus('Active')"
                             class="erp-dropdown-option"
                             :class="filters.status === 'Active' ? 'selected' : ''">
                            <span>Active</span>
                            <template x-if="filters.status === 'Active'">
                                <svg class="w-4 h-4 text-emerald-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            </template>
                        </div>

                        <div @click="selectStatus('Overdue')"
                             class="erp-dropdown-option"
                             :class="filters.status === 'Overdue' ? 'selected' : ''">
                            <span>Overdue</span>
                            <template x-if="filters.status === 'Overdue'">
                                <svg class="w-4 h-4 text-emerald-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            </template>
                        </div>

                        <div @click="selectStatus('Closed')"
                             class="erp-dropdown-option"
                             :class="filters.status === 'Closed' ? 'selected' : ''">
                            <span>Closed</span>
                            <template x-if="filters.status === 'Closed'">
                                <svg class="w-4 h-4 text-emerald-600 shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Reset Button (Zero Page Reload) --}}
            <div class="flex items-center gap-2 shrink-0">
                <button type="button" @click="resetFilters()" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#8C7A2E] hover:bg-[#786826] px-5 h-[38px] text-xs font-black text-white shadow-xs transition duration-200 uppercase tracking-wider shrink-0 select-none cursor-pointer active:scale-95">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    RESET FILTERS
                </button>
            </div>
        </div>
    </div>

    {{-- Loans List Table Card --}}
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
                <span>Updating Loan Accounts Data...</span>
            </div>
        </div>
        <div class="overflow-x-auto rounded-t-2xl">
            <table id="loans-table" class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="erp-table-header text-white border-b border-slate-700 text-center font-bold uppercase tracking-wider text-[10px]">
                        <th class="px-4 py-3 border border-slate-600/50 sticky top-0 erp-table-header text-white shadow-sm text-center">SL NO</th>
                        <th class="px-4 py-3 border border-slate-600/50 sticky top-0 erp-table-header text-white shadow-sm text-left">LOAN ACCOUNT / PROJECT</th>
                        <th class="px-4 py-3 border border-slate-600/50 sticky top-0 erp-table-header text-white shadow-sm text-center">LENDING BANK</th>
                        <th class="px-4 py-3 border border-slate-600/50 sticky top-0 erp-table-header text-white shadow-sm text-center">LOAN AMOUNT</th>
                        <th class="px-4 py-3 border border-slate-600/50 sticky top-0 erp-table-header text-white shadow-sm text-center">CURRENT EMI</th>
                        <th class="px-4 py-3 border border-slate-600/50 sticky top-0 erp-table-header text-white shadow-sm text-right">PRINCIPAL</th>
                        <th class="px-4 py-3 border border-slate-600/50 sticky top-0 erp-table-header text-white shadow-sm text-right">INTEREST</th>
                        <th class="px-4 py-3 border border-slate-600/50 sticky top-0 erp-table-header text-white shadow-sm text-center">NEXT DUE DATE</th>
                        <th class="px-4 py-3 border border-slate-600/50 sticky top-0 erp-table-header text-white shadow-sm text-center">PAYMENT STATUS</th>
                        <th class="px-4 py-3 border border-slate-600/50 sticky top-0 erp-table-header text-white shadow-sm text-right">ACTIONS</th>
                    </tr>
                </thead>
                <tbody id="loans-tbody" class="divide-y divide-slate-100 text-center font-semibold text-slate-700 bg-white">
                    <template x-for="(loan, idx) in paginatedLoans" :key="loan.id">
                        <tr @click="openViewModal(loan)" 
                            class="transition-colors text-xs cursor-pointer hover:bg-slate-50/80 select-none">
                            <td class="px-4 py-3.5 border font-bold text-slate-400 text-center" x-text="(currentPage - 1) * getEffectivePerPage() + idx + 1"></td>
                            <td class="px-4 py-3.5 border text-left">
                                <div class="font-bold text-slate-900 font-mono" x-text="loan.loan_account_no || '—'"></div>
                                <div class="text-[10px] text-slate-500 font-medium mt-0.5" x-text="loan.project_name || '—'"></div>
                            </td>
                            <td class="px-4 py-3.5 border text-slate-900 font-bold text-center">
                                <div class="inline-flex items-center justify-center px-3 py-1 rounded-full bg-slate-100 border border-slate-200 text-[10px] uppercase tracking-wider shadow-sm" x-text="loan.lender_name">
                                </div>
                            </td>
                            <td class="px-4 py-3.5 border text-right font-mono text-slate-900 font-extrabold">
                                <span class="inline-block cursor-help"
                                      :data-amt-words="loan.principal_amount"
                                      x-text="'₹' + formatCurrency(loan.principal_amount)"></span>
                            </td>
                            <td class="px-4 py-3.5 border text-right font-mono text-slate-900 font-bold">
                                <span :class="loan.current_emi > 0 && loan.status === 'Active' ? 'inline-block cursor-help' : ''"
                                      :data-amt-words="loan.current_emi > 0 && loan.status === 'Active' ? loan.current_emi : ''"
                                      x-text="loan.current_emi > 0 && loan.status === 'Active' ? '₹' + formatCurrency(loan.current_emi) : '—'"></span>
                            </td>
                            <td class="px-4 py-3.5 border text-right font-mono text-slate-600">
                                <span :class="loan.principal_component > 0 && loan.status === 'Active' ? 'inline-block cursor-help' : ''"
                                      :data-amt-words="loan.principal_component > 0 && loan.status === 'Active' ? loan.principal_component : ''"
                                      x-text="loan.principal_component > 0 && loan.status === 'Active' ? '₹' + formatCurrency(loan.principal_component) : '—'"></span>
                            </td>
                            <td class="px-4 py-3.5 border text-right font-mono text-slate-600">
                                <span :class="loan.interest_component > 0 && loan.status === 'Active' ? 'inline-block cursor-help' : ''"
                                      :data-amt-words="loan.interest_component > 0 && loan.status === 'Active' ? loan.interest_component : ''"
                                      x-text="loan.interest_component > 0 && loan.status === 'Active' ? '₹' + formatCurrency(loan.interest_component) : '—'"></span>
                            </td>
                            <td class="px-4 py-3.5 border text-center text-slate-600" x-text="loan.status === 'Active' ? loan.next_due_date_formatted : '—'">
                            </td>
                            <td class="px-4 py-3.5 border text-center">
                                <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-md border text-[10px] font-extrabold uppercase tracking-wider shadow-xs" :class="loan.status_color" x-text="loan.payment_status">
                                </span>
                            </td>
                            <td class="px-4 py-3.5 border text-right pr-4" @click.stop="">
                                <div class="flex items-center justify-end gap-1.5">
                                    
                                    <a :href="loan.schedule_url"
                                       class="px-3 py-1.5 bg-[#a38c29] hover:bg-[#8a7522] text-white rounded-lg text-[10px] font-bold uppercase tracking-wider transition-all shadow-xs active:scale-95 cursor-pointer inline-flex items-center gap-1"
                                       title="Repayment Schedule Ledger">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        Ledger
                                    </a>

                                    <template x-if="loan.status === 'Active' && !window.isErpDateLocked(loan.start_date, 'financial')">
                                        <button @click.stop="openEditInterestModal(loan)" 
                                                class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white transition-all inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider shadow-xs active:scale-95 cursor-pointer" 
                                                title="Edit Interest Rate">
                                            <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                            Interest
                                        </button>
                                    </template>
                                    <template x-if="window.isErpDateLocked(loan.start_date, 'financial')">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold" title="Locked under Lock In Period">🔒 Locked</span>
                                    </template>
                                    
                                    <button @click.stop="openInterestLogsModal(loan.loan_account_no)" 
                                            class="p-1.5 rounded-lg bg-[rgb(67,56,212)]/10 hover:bg-[rgb(67,56,212)]/20 text-[rgb(67,56,212)] hover:text-[#2d249f] border border-[rgb(67,56,212)]/20 transition-all inline-flex items-center justify-center shadow-xs active:scale-95 cursor-pointer" 
                                            title="Interest Edit Log">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </button>
                                    
                                </div>
                            </td>
                        </tr>
                    </template>
                    <template x-if="filteredLoans.length === 0">
                        <tr>
                            <td colspan="10" class="px-6 py-10 text-center text-slate-400 italic">No matching loan records found.</td>
                        </tr>
                    </template>
                </tbody>

                {{-- Table Grand Totals Footer (Live Updates via Alpine) --}}
                <tfoot x-show="filteredLoans.length > 0" style="display: none;">
                    <tr class="bg-slate-100/90 font-black text-slate-900 border-t-2 border-[#a38c29]">
                        <td colspan="3" class="px-4 py-3 text-right uppercase tracking-wider text-[10.5px] text-slate-700 font-bold border-r border-slate-200/40">Grand Totals:</td>
                        <td class="px-4 py-3 text-right font-mono text-xs text-slate-900 whitespace-nowrap font-black border-r border-slate-200/40">
                            <span class="inline-block cursor-help" :data-amt-words="totalLoanAmount" x-text="'₹' + formatCurrency(totalLoanAmount)"></span>
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-xs text-slate-900 whitespace-nowrap font-black border-r border-slate-200/40">
                            <span class="inline-block cursor-help" :data-amt-words="totalCurrentEmi" x-text="'₹' + formatCurrency(totalCurrentEmi)"></span>
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-xs text-slate-700 whitespace-nowrap font-black border-r border-slate-200/40">
                            <span class="inline-block cursor-help" :data-amt-words="totalPrincipalComponent" x-text="'₹' + formatCurrency(totalPrincipalComponent)"></span>
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-xs text-slate-700 whitespace-nowrap font-black border-r border-slate-200/40">
                            <span class="inline-block cursor-help" :data-amt-words="totalInterestComponent" x-text="'₹' + formatCurrency(totalInterestComponent)"></span>
                        </td>
                        <td colspan="3" class="px-4 py-3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- ── Table Pagination (Polished ERP DataTable Bar) ── --}}
        <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl" x-show="filteredLoans.length > 0" style="display: none;">
            {{-- Left: Entries Info --}}
            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                    <span>
                        Showing
                        <span class="font-black text-slate-900 font-mono" x-text="filteredLoans.length > 0 ? ((currentPage - 1) * getEffectivePerPage() + 1) : 0"></span>
                        –
                        <span class="font-black text-slate-900 font-mono" x-text="Math.min(currentPage * getEffectivePerPage(), filteredLoans.length)"></span>
                        of
                        <span class="font-black text-[#8a7522] font-mono" x-text="filteredLoans.length"></span>
                        loans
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

                    <template x-for="(p, idx) in getPageNumbers()" :key="'lnpg-' + idx + '-' + p">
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

    <!-- ========================================== -->
    <!-- VIEW LOAN DETAILS MODAL -->
    <!-- ========================================== -->
    <div x-show="viewModalOpen" 
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60" 
         style="display: none;"
         @click.self="closeViewModal()"
         @keydown.escape.window="closeViewModal()"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        
        <div class="bg-white rounded-2xl sm:rounded-3xl shadow-2xl overflow-hidden w-full max-w-4xl flex flex-col my-auto max-h-[92vh]"
             @click.stop
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            {{-- Executive Dark Header --}}
            <div class="bg-gradient-to-r from-slate-950 via-[#2a2415] to-slate-950 px-6 py-4 text-white flex items-center justify-between relative overflow-hidden shrink-0 border-b border-[#a38c29]/20">
                <div class="flex items-center gap-3 relative z-10 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#a38c29]/20 text-[#f3e5ab] flex items-center justify-center text-base font-black shadow-inner border border-[#a38c29]/40 shrink-0">
                        <svg class="w-5 h-5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 mb-0.5">
                            <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40">
                                COMPANY LOANS
                            </span>
                            <span class="text-xs text-slate-400 font-bold uppercase truncate" x-text="selectedLoan?.lender_name || 'Lending Bank'"></span>
                        </div>
                        <h2 class="text-base sm:text-lg font-black text-white font-mono tracking-tight flex items-center gap-2">
                            <span x-text="selectedLoan?.loan_account_no || 'Loan Account Details'"></span>
                        </h2>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 shrink-0 relative z-10">
                    <template x-if="selectedLoan?.status === 'Active'">
                        <span class="px-3 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">
                            Active Facility
                        </span>
                    </template>
                    <template x-if="selectedLoan?.status === 'Closed'">
                        <span class="px-3 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-slate-500/20 text-slate-300 border border-slate-500/40">
                            Closed / Paid Off
                        </span>
                    </template>
                    <button type="button" @click="closeViewModal()" 
                            class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer" 
                            title="Close Modal">✕</button>
                </div>
            </div>

            {{-- Modal Body (Light theme with gold/amber accents, ZERO black) --}}
            <div class="p-5 sm:p-6 space-y-4 max-h-[75vh] overflow-y-auto bg-slate-50/70 text-xs flex-1 custom-scrollbar">

                {{-- 1. Top 4 KPI Metric Cards --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    
                    {{-- KPI 1: Sanctioned Principal --}}
                    <div class="p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
                        <span class="text-[9.5px] font-extrabold uppercase tracking-wider text-slate-500 block">Sanctioned Principal</span>
                        <div class="text-sm sm:text-base font-black text-slate-900 font-mono tracking-tight inline-block cursor-help"
                             :data-amt-words="selectedLoan?.principal_amount ?? 0"
                             x-text="'₹' + formatCurrency(selectedLoan?.principal_amount || 0)"></div>
                        <p class="text-[9px] text-slate-400 font-medium">Original Borrowed Capital</p>
                    </div>

                    {{-- KPI 2: Current Outstanding --}}
                    <div class="p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
                        <span class="text-[9.5px] font-extrabold uppercase tracking-wider text-slate-500 block">Current Outstanding</span>
                        <div class="text-sm sm:text-base font-black text-rose-600 font-mono tracking-tight inline-block cursor-help"
                             :data-amt-words="selectedLoan?.outstanding_balance ?? 0"
                             x-text="'₹' + formatCurrency(selectedLoan?.outstanding_balance || 0)"></div>
                        <p class="text-[9px] text-slate-400 font-medium">Remaining Loan Balance</p>
                    </div>

                    {{-- KPI 3: Principal Repaid --}}
                    <div class="p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-[9.5px] font-extrabold uppercase tracking-wider text-slate-500 block">Principal Repaid</span>
                            <span class="text-[9px] font-bold text-emerald-600 font-mono" x-text="(selectedLoan?.repaid_percentage || 0) + '%'"></span>
                        </div>
                        <div class="text-sm sm:text-base font-black text-emerald-600 font-mono tracking-tight inline-block cursor-help"
                             :data-amt-words="selectedLoan?.paid_principal_to_date ?? 0"
                             x-text="'₹' + formatCurrency(selectedLoan?.paid_principal_to_date || 0)"></div>
                        <p class="text-[9px] text-slate-400 font-medium">Principal Cleared to Date</p>
                    </div>

                    {{-- KPI 4: Cumulative Interest Paid --}}
                    <div class="p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-1">
                        <span class="text-[9.5px] font-extrabold uppercase tracking-wider text-slate-500 block">Interest Paid</span>
                        <div class="text-sm sm:text-base font-black text-amber-700 font-mono tracking-tight inline-block cursor-help"
                             :data-amt-words="selectedLoan?.cumulative_interest_paid ?? 0"
                             x-text="'₹' + formatCurrency(selectedLoan?.cumulative_interest_paid || 0)"></div>
                        <p class="text-[9px] text-slate-400 font-medium">Total Interest Serviced</p>
                    </div>
                </div>

                {{-- 2. Repayment Progress Bar --}}
                <div class="p-4 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[#a38c29]"></span>
                            <span class="font-extrabold text-slate-700 uppercase tracking-wider text-[10px]">Principal Amortization Progress</span>
                        </div>
                        <span class="font-mono font-bold text-[#8a7522]" x-text="(selectedLoan?.repaid_percentage || 0) + '% Repaid'"></span>
                    </div>
                    <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden border border-slate-200/60 flex">
                        <div class="bg-gradient-to-r from-[#a38c29] to-emerald-500 h-full rounded-full transition-all duration-500"
                             :style="'width: ' + (selectedLoan?.repaid_percentage || 0) + '%'"></div>
                    </div>
                    <div class="flex items-center justify-between text-[10px] text-slate-500 font-semibold pt-0.5">
                        <span x-text="'Installments Cleared: ' + (selectedLoan?.paid_emis_count || 0) + ' / ' + (selectedLoan?.total_emis_count || 0) + ' EMIs'"></span>
                        <span x-text="'Remaining: ' + (selectedLoan?.pending_emis_count || 0) + ' EMIs'"></span>
                    </div>
                </div>

                {{-- 3. Loan Facility Parameters Grid --}}
                <div class="p-4 sm:p-5 rounded-xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">Facility Terms & Accounting Heads</h3>
                        </div>
                        <span class="text-[10px] font-extrabold uppercase px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200" x-text="selectedLoan?.schedule_type || 'Reducing Balance'"></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 pt-1 text-xs">
                        <div class="space-y-1">
                            <span class="text-slate-400 text-[10px] font-bold uppercase tracking-wider block">Project / Venture</span>
                            <span class="font-extrabold text-slate-800 block truncate" x-text="selectedLoan?.project_name || '—'"></span>
                        </div>
                        <div class="space-y-1">
                            <span class="text-slate-400 text-[10px] font-bold uppercase tracking-wider block">Lending Institution</span>
                            <span class="font-extrabold text-slate-800 block truncate" x-text="selectedLoan?.lender_name || '—'"></span>
                        </div>
                        <div class="space-y-1">
                            <span class="text-slate-400 text-[10px] font-bold uppercase tracking-wider block">Annual Interest Rate</span>
                            <span class="font-black font-mono text-[#8a7522] block" x-text="(selectedLoan?.interest_rate || 0) + '% p.a.'"></span>
                        </div>
                        <div class="space-y-1">
                            <span class="text-slate-400 text-[10px] font-bold uppercase tracking-wider block">Loan Tenure</span>
                            <span class="font-bold text-slate-800 block" x-text="(selectedLoan?.tenure_months || 0) + ' Months (' + ((selectedLoan?.tenure_months || 0) / 12).toFixed(1) + ' Years)'"></span>
                        </div>
                        <div class="space-y-1">
                            <span class="text-slate-400 text-[10px] font-bold uppercase tracking-wider block">Disbursement / Start Date</span>
                            <span class="font-bold text-slate-800 block" x-text="selectedLoan?.start_date || '—'"></span>
                        </div>
                        <div class="space-y-1">
                            <span class="text-slate-400 text-[10px] font-bold uppercase tracking-wider block">Base Monthly EMI</span>
                            <span class="font-black font-mono text-slate-900 inline-block cursor-help"
                                  :data-amt-words="selectedLoan?.base_emi ?? 0"
                                  x-text="'₹' + formatCurrency(selectedLoan?.base_emi || 0)"></span>
                        </div>
                        <div class="space-y-1 sm:col-span-2">
                            <span class="text-slate-400 text-[10px] font-bold uppercase tracking-wider block">Loan Principal Liability Ledger</span>
                            <span class="font-semibold text-slate-800 block truncate" x-text="selectedLoan?.ledger_account_name || '—'"></span>
                        </div>
                        <div class="space-y-1">
                            <span class="text-slate-400 text-[10px] font-bold uppercase tracking-wider block">Interest Expense Ledger</span>
                            <span class="font-semibold text-slate-800 block truncate" x-text="selectedLoan?.interest_account_name || '—'"></span>
                        </div>
                    </div>
                </div>

                {{-- 4. Next Upcoming / Active EMI Card --}}
                <div x-show="selectedLoan?.status === 'Active'" class="p-4 rounded-xl bg-amber-50/50 border border-amber-200/80 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping"></span>
                            <h4 class="text-[10.5px] font-black uppercase tracking-wider text-amber-900" x-text="'Upcoming EMI (Installment #' + (selectedLoan?.next_installment_no || '—') + ')'"></h4>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-md text-[10px] font-extrabold uppercase border shadow-2xs" 
                              :class="selectedLoan?.status_color" 
                              x-text="selectedLoan?.payment_status || 'DUE'"></span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-white p-3 rounded-lg border border-amber-200/60">
                        <div>
                            <span class="text-[9px] font-bold uppercase text-slate-400 block">Next Due Date</span>
                            <span class="font-bold text-slate-800 text-xs" x-text="selectedLoan?.next_due_date_formatted || '—'"></span>
                        </div>
                        <div>
                            <span class="text-[9px] font-bold uppercase text-slate-400 block">Total Due EMI</span>
                            <span class="font-black font-mono text-slate-900 text-xs inline-block cursor-help"
                                  :data-amt-words="selectedLoan?.current_emi ?? 0"
                                  x-text="'₹' + formatCurrency(selectedLoan?.current_emi || 0)"></span>
                        </div>
                        <div>
                            <span class="text-[9px] font-bold uppercase text-slate-400 block">Principal Component</span>
                            <span class="font-mono font-bold text-slate-700 text-xs inline-block cursor-help"
                                  :data-amt-words="selectedLoan?.principal_component ?? 0"
                                  x-text="'₹' + formatCurrency(selectedLoan?.principal_component || 0)"></span>
                        </div>
                        <div>
                            <span class="text-[9px] font-bold uppercase text-slate-400 block">Interest Component</span>
                            <span class="font-mono font-bold text-slate-700 text-xs inline-block cursor-help"
                                  :data-amt-words="selectedLoan?.interest_component ?? 0"
                                  x-text="'₹' + formatCurrency(selectedLoan?.interest_component || 0)"></span>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Modal Fixed Footer --}}
            <div class="px-6 py-3.5 border-t border-slate-200 flex items-center justify-between bg-slate-100 flex-shrink-0">
                <div class="flex items-center gap-2">
                    <a :href="selectedLoan?.schedule_url"
                       class="px-4 py-2 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-bold uppercase tracking-wider rounded-xl transition shadow-sm inline-flex items-center gap-1.5 cursor-pointer active:scale-95">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>View Repayment Schedule</span>
                    </a>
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

    {{-- Payoff / Foreclosure Modal --}}
    <div x-show="payoffModalOpen" class="fixed inset-0 flex items-center justify-center p-4" style="display: none; z-index: 99999; background-color: rgba(15, 23, 42, 0.45);" x-transition.opacity>
        <div class="fixed inset-0" @click="payoffModalOpen = false"></div>
        <div class="relative w-full max-w-4xl bg-slate-950 rounded-2xl sm:rounded-3xl shadow-2xl overflow-hidden animate-fade-in-up border-0 ring-0 outline-none my-auto max-h-[96vh] flex flex-col z-10" @click.away="payoffModalOpen = false">
            {{-- Header --}}
            <div class="bg-gradient-to-r from-slate-950 via-[#2a2415] to-slate-950 px-6 py-3.5 text-white flex items-center justify-between relative overflow-hidden shrink-0">
                <div class="flex items-center gap-3 relative z-10">
                    <div class="w-8 h-8 rounded-lg bg-[#a38c29]/20 text-[#f3e5ab] flex items-center justify-center text-sm font-black shadow-inner border border-[#a38c29]/30">
                        ₹
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="inline-block px-2 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[8px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40" x-text="payoffForm.action_type === 'foreclosure' ? 'FULL FORECLOSURE' : 'PRINCIPAL PREPAYMENT'"></span>
                            <span class="text-[9px] text-slate-400 font-semibold" x-text="'Loan A/C: ' + (activePayoffLoan?.loan_account_no || '')"></span>
                        </div>
                        <h3 class="font-black text-sm uppercase tracking-wider text-white mt-0.5" x-text="payoffForm.action_type === 'foreclosure' ? 'Process Full Foreclosure' : 'Principal Prepayment & Payoff'"></h3>
                    </div>
                </div>
                <button type="button" @click="payoffModalOpen = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer relative z-10" title="Close Modal">✕</button>
            </div>

            {{-- Modal Body --}}
            <div class="bg-white rounded-b-2xl sm:rounded-b-3xl p-4 sm:p-5 space-y-3 overflow-y-auto" x-data="{
                payoffBankOpen: false,
                payoffBankSearch: '',
                get filteredAccounts() {
                    const list = companyBankAccounts || [];
                    if (!this.payoffBankSearch) return list;
                    const q = this.payoffBankSearch.toLowerCase();
                    return list.filter(a => 
                        (a.bank_name && a.bank_name.toLowerCase().includes(q)) ||
                        (a.account_name && a.account_name.toLowerCase().includes(q)) ||
                        (a.account_number && a.account_number.toLowerCase().includes(q)) ||
                        (a.branch_name && a.branch_name.toLowerCase().includes(q))
                    );
                },
                get selectedAccount() {
                    return (companyBankAccounts || []).find(a => a.id == payoffForm.bank_account_id) || null;
                },
                get totalOutflow() {
                    return Number(payoffForm.amount || 0) + Number(payoffForm.prepayment_charges || 0);
                }
            }">
                <form @submit.prevent="submitPayoffForm" novalidate>
                    {{-- 1. Top Loan Overview Strip --}}
                    <div class="bg-slate-50/90 rounded-xl p-3 border border-slate-200/80 shadow-2xs mb-3">
                        <div class="flex items-center justify-between pb-1.5 mb-2 border-b border-slate-200/70">
                            <div class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#a38c29]"></span>
                                <span class="text-[9px] font-black uppercase tracking-wider text-slate-600">Active Loan Outstanding Summary</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-[#a38c29]/10 text-[#a38c29] font-mono text-[10px] font-extrabold border border-[#a38c29]/30 shadow-2xs" x-text="activePayoffLoan ? ('Lender: ' + activePayoffLoan.lender_name) : ''"></span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="space-y-0.5">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Project</span>
                                <span class="text-xs font-bold text-slate-800 block truncate" x-text="activePayoffLoan && activePayoffLoan.project ? activePayoffLoan.project.name : '—'"></span>
                            </div>
                            <div class="space-y-0.5">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Sanctioned Principal</span>
                                <span class="text-xs font-mono font-black text-slate-800 inline-block cursor-help"
                                      :data-amt-words="activePayoffLoan ? activePayoffLoan.principal_amount : ''"
                                      x-text="activePayoffLoan ? '₹' + Number(activePayoffLoan.principal_amount).toLocaleString('en-IN', {minimumFractionDigits: 2}) : '—'"></span>
                            </div>
                            <div class="space-y-0.5">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Current Outstanding</span>
                                <span class="text-sm font-black font-mono text-rose-700 inline-block cursor-help"
                                      :data-amt-words="activePayoffLoan ? activePayoffLoan.outstanding_balance : 0"
                                      x-text="activePayoffLoan ? '₹' + Number(activePayoffLoan.outstanding_balance).toLocaleString('en-IN', {minimumFractionDigits: 2}) : '₹0.00'"></span>
                            </div>
                            <div class="space-y-0.5">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Total Net Payout</span>
                                <span class="text-sm font-black font-mono text-[#a38c29] inline-block cursor-help"
                                      :data-amt-words="totalOutflow ?? 0"
                                      x-text="'₹' + Number(totalOutflow).toLocaleString('en-IN', {minimumFractionDigits: 2})"></span>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Payoff / Prepayment Details Form --}}
                    <div>
                        <div class="flex items-center gap-1.5 mb-2.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#a38c29]"></span>
                            <h3 class="text-[11px] font-black text-slate-900 uppercase tracking-wider" x-text="payoffForm.action_type === 'foreclosure' ? 'Foreclosure Parameters' : 'Prepayment Parameters'">
                            </h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-2.5 text-xs">
                            {{-- Left Column --}}
                            <div class="space-y-2.5">
                                {{-- Principal Payoff Amount --}}
                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="block font-bold uppercase tracking-wide text-[9px]" :class="payoffErrors.amount ? 'text-rose-600' : 'text-slate-700'">
                                            <span x-text="payoffForm.action_type === 'foreclosure' ? 'Foreclosure Amount (₹)' : 'Prepayment Principal Amount (₹)'"></span> <span class="text-rose-500">*</span>
                                        </label>
                                        <button type="button" 
                                                x-show="payoffForm.action_type === 'prepayment'"
                                                @click="payoffForm.amount = activeLoan?.outstanding_balance || 0; delete payoffErrors.amount" 
                                                class="text-[9px] font-bold text-[#8a7522] hover:text-[#a38c29] bg-[#a38c29]/10 hover:bg-[#a38c29]/20 px-1.5 py-0.5 rounded transition cursor-pointer"
                                                title="Click to fill full outstanding amount">
                                            Max: ₹<span x-text="activeLoan ? Number(activeLoan.outstanding_balance).toLocaleString('en-IN', {minimumFractionDigits: 2}) : '0.00'"></span>
                                        </button>
                                    </div>
                                    <input type="number" step="any" min="0.01" :max="activeLoan?.outstanding_balance || 0" x-model="payoffForm.amount" :readonly="payoffForm.action_type === 'foreclosure'"
                                           @input="delete payoffErrors.amount; const val = parseFloat(payoffForm.amount); const maxVal = parseFloat(activeLoan?.outstanding_balance || 0); if (payoffForm.action_type === 'prepayment' && !isNaN(val) && val > maxVal) { payoffErrors.amount = 'Amount cannot exceed outstanding balance (₹' + Number(maxVal).toLocaleString('en-IN', {minimumFractionDigits: 2}) + ')'; }"
                                           placeholder="0"
                                           :class="payoffErrors.amount ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20 focus:border-rose-500' : 'border-slate-200 bg-slate-50 hover:bg-white focus:bg-white focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'"
                                           class="w-full h-9 px-3 rounded-xl text-xs font-extrabold text-slate-800 focus:outline-none transition shadow-2xs">
                                    <span x-show="payoffErrors.amount" x-text="payoffErrors.amount" class="text-[10px] font-bold text-rose-600 mt-1 block" style="display: none;"></span>
                                </div>

                                {{-- Payment Date --}}
                                <div>
                                    <label class="block font-bold mb-1 uppercase tracking-wide text-[9px]" :class="payoffErrors.prepayment_date ? 'text-rose-600' : 'text-slate-700'">
                                        Payment Date <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="date" x-model="payoffForm.prepayment_date"
                                           @input="delete payoffErrors.prepayment_date"
                                           :class="payoffErrors.prepayment_date ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20 focus:border-rose-500' : 'border-slate-200 bg-slate-50 hover:bg-white focus:bg-white focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'"
                                           class="w-full h-9 px-3 rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition shadow-2xs">
                                    <span x-show="payoffErrors.prepayment_date" x-text="payoffErrors.prepayment_date" class="text-[10px] font-bold text-rose-600 mt-1 block" style="display: none;"></span>
                                </div>

                                {{-- Paid From Company Bank Account (Search & Select) --}}
                                <div class="relative" @click.outside="payoffBankOpen = false">
                                    <label class="block font-bold mb-1 uppercase tracking-wide text-[9px]" :class="payoffErrors.bank_account_id ? 'text-rose-600' : 'text-slate-700'">
                                        Paid From (Company Bank Account) <span class="text-rose-500">*</span>
                                    </label>
                                    
                                    <div @click="payoffBankOpen = !payoffBankOpen; if(payoffBankOpen) $nextTick(() => $refs.payoffBankSearch?.focus())"
                                         :class="payoffErrors.bank_account_id ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20' : 'border-slate-200 hover:border-slate-300 bg-slate-50 hover:bg-white focus:bg-white'"
                                         class="w-full h-9 px-3 border rounded-xl text-xs font-bold text-slate-800 cursor-pointer flex items-center justify-between transition shadow-2xs">
                                        <template x-if="selectedAccount">
                                            <div class="flex items-center gap-2 truncate">
                                                <span class="px-1.5 py-0.5 bg-[#a38c29]/10 text-[#8a7522] rounded font-bold text-[9px]" x-text="selectedAccount.bank_name"></span>
                                                <span class="font-bold text-slate-800 truncate" x-text="selectedAccount.account_name || selectedAccount.bank_name"></span>
                                                <span class="text-slate-500 text-[10px] font-mono shrink-0" x-text="'(A/C: ' + (selectedAccount.account_number || '—') + ')'"></span>
                                            </div>
                                        </template>
                                        <template x-if="!selectedAccount">
                                            <span class="text-slate-400 font-normal">Select Company Bank Account...</span>
                                        </template>
                                        <svg class="w-3.5 h-3.5 text-slate-400 transition-transform shrink-0" :class="payoffBankOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                    <span x-show="payoffErrors.bank_account_id" x-text="payoffErrors.bank_account_id" class="text-[10px] font-bold text-rose-600 mt-1 block" style="display: none;"></span>

                                    <!-- Dropdown Search Menu -->
                                    <div x-show="payoffBankOpen" x-transition class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-xl overflow-hidden max-h-56 flex flex-col" style="display: none;">
                                        <div class="p-2 border-b border-slate-100 bg-slate-50 sticky top-0">
                                            <div class="relative">
                                                <input type="text" x-ref="payoffBankSearch" x-model="payoffBankSearch" placeholder="Search bank name, account no, branch..." class="w-full pl-7 pr-3 py-1 bg-white border border-slate-200 rounded-lg text-xs font-medium focus:outline-none focus:border-[#a38c29] focus:ring-1 focus:ring-[#a38c29]">
                                                <svg class="w-3 h-3 text-slate-400 absolute left-2 top-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                            </div>
                                        </div>
                                        <div class="overflow-y-auto divide-y divide-slate-100">
                                            <template x-for="acc in filteredAccounts" :key="acc.id">
                                                <div @click="payoffForm.bank_account_id = acc.id; delete payoffErrors.bank_account_id; payoffBankOpen = false; payoffBankSearch = ''"
                                                     class="px-3 py-2 hover:bg-[#a38c29]/5 cursor-pointer flex items-center justify-between text-xs transition-colors"
                                                     :class="payoffForm.bank_account_id == acc.id ? 'bg-[#a38c29]/10 font-bold' : ''">
                                                    <div class="flex flex-col">
                                                        <div class="flex items-center gap-1.5">
                                                            <span class="font-bold text-slate-900" x-text="acc.bank_name"></span>
                                                            <span class="text-slate-500 font-medium" x-text="'— ' + (acc.account_name || 'Account')"></span>
                                                        </div>
                                                        <div class="text-[9px] text-slate-400 font-mono mt-0.5" x-text="'A/C: ' + (acc.account_number || '—') + (acc.branch_name ? ' • ' + acc.branch_name : '')"></div>
                                                    </div>
                                                    <div class="text-right font-mono">
                                                        <div class="text-[8px] text-slate-400 uppercase font-sans">Current Balance</div>
                                                        <div class="font-bold text-slate-800 text-[11px] cursor-help"
                                                             :data-amt-words="acc.current_balance || 0"
                                                             x-text="'₹' + Number(acc.current_balance || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})"></div>
                                                    </div>
                                                </div>
                                            </template>
                                            <template x-if="filteredAccounts.length === 0">
                                                <div class="p-3 text-center text-xs text-slate-400 italic">No matching company bank accounts found.</div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Right Column --}}
                            <div class="space-y-2.5">
                                {{-- Prepayment Charges --}}
                                <div>
                                    <label class="block font-bold mb-1 uppercase tracking-wide text-[9px]" :class="payoffErrors.prepayment_charges ? 'text-rose-600' : 'text-slate-700'">Prepayment / Foreclosure Charges (₹)</label>
                                    <input type="number" step="any" min="0" x-model="payoffForm.prepayment_charges"
                                           @input="delete payoffErrors.prepayment_charges"
                                           placeholder="0"
                                           :class="payoffErrors.prepayment_charges ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20 focus:border-rose-500' : 'border-slate-200 bg-slate-50 hover:bg-white focus:bg-white focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'"
                                           class="w-full h-9 px-3 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none transition shadow-2xs">
                                    <span x-show="payoffErrors.prepayment_charges" x-text="payoffErrors.prepayment_charges" class="text-[10px] font-bold text-rose-600 mt-1 block" style="display: none;"></span>
                                </div>

                                {{-- Transaction / UTR No. --}}
                                <div>
                                    <label class="block font-bold mb-1 uppercase tracking-wide text-[9px]" :class="payoffErrors.reference_no ? 'text-rose-600' : 'text-slate-700'">Transaction / Cheque / UTR No. <span class="text-rose-500">*</span></label>
                                    <input type="text" x-model="payoffForm.reference_no"
                                           @input="delete payoffErrors.reference_no"
                                           placeholder="e.g. UTR1087349137"
                                           :class="payoffErrors.reference_no ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20 focus:border-rose-500' : 'border-slate-200 bg-slate-50 hover:bg-white focus:bg-white focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'"
                                           class="w-full h-9 px-3 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none transition shadow-2xs">
                                    <span x-show="payoffErrors.reference_no" x-text="payoffErrors.reference_no" class="text-[10px] font-bold text-rose-600 mt-1 block" style="display: none;"></span>
                                </div>

                                {{-- Remarks / Reason --}}
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wide text-[9px]">Remarks / Reason</label>
                                    <input type="text" x-model="payoffForm.remarks" placeholder="Optional notes..." class="w-full h-9 px-3 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 hover:border-slate-300 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl text-xs font-medium text-slate-800 focus:outline-none transition shadow-2xs">
                                </div>
                            </div>
                        </div>

                        {{-- Rescheduling Option for prepayment --}}
                        <template x-if="payoffForm.action_type === 'prepayment'">
                            <div class="mt-3 p-2.5 bg-slate-50 rounded-xl border border-slate-200">
                                <label class="block text-[9px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Rescheduling Option *</label>
                                <div class="flex items-center gap-5 text-xs font-semibold text-slate-700">
                                    <label class="flex items-center gap-2 cursor-pointer text-[11px]">
                                        <input type="radio" value="reduce_emi" x-model="payoffForm.reschedule_option" class="text-[#a38c29] focus:ring-[#a38c29]/20">
                                        Reduce monthly installment (EMI), keep tenure same
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer text-[11px]">
                                        <input type="radio" value="reduce_tenure" x-model="payoffForm.reschedule_option" class="text-[#a38c29] focus:ring-[#a38c29]/20">
                                        Reduce outstanding tenure (months), keep EMI same
                                    </label>
                                </div>
                            </div>
                        </template>

                        {{-- 3. Bank Details & Balance Summary Row (2 Horizontal Boxes in 1 Line) --}}
                        <div x-show="selectedAccount" class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-3" style="display: none;" x-transition>
                            {{-- Left Box: Bank Details Card --}}
                            <div class="rounded-xl p-3 bg-slate-50 border border-slate-200/80 shadow-2xs flex flex-col justify-center">
                                <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-[10px]">
                                    <div>
                                        <span class="text-slate-400 font-bold text-[8px] uppercase tracking-wider block">Bank</span>
                                        <span class="font-bold text-slate-800 truncate block" x-text="selectedAccount?.bank_name || '—'"></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400 font-bold text-[8px] uppercase tracking-wider block">Account No</span>
                                        <span class="font-mono font-bold text-slate-800 block" x-text="selectedAccount?.account_number || '—'"></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400 font-bold text-[8px] uppercase tracking-wider block">Account Name</span>
                                        <span class="font-semibold text-slate-700 truncate block" x-text="selectedAccount?.account_name || '—'"></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400 font-bold text-[8px] uppercase tracking-wider block">Branch</span>
                                        <span class="font-semibold text-slate-700 truncate block" x-text="selectedAccount?.branch_name || '—'"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- Right Box: Dynamic Bank Balance Summary Card --}}
                            <div class="bg-slate-50/90 border border-slate-200/90 rounded-xl p-3 space-y-1 shadow-2xs text-[11px] flex flex-col justify-center">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="font-bold text-slate-600">
                                        Selected Bank Account Balance (<span x-text="selectedAccount?.bank_name || 'Bank'"></span>)
                                    </span>
                                    <span class="font-mono font-extrabold text-blue-600 text-xs shrink-0 cursor-help"
                                          :data-amt-words="selectedAccount?.current_balance || 0"
                                          x-text="'₹' + Number(selectedAccount?.current_balance || 0).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2})">₹0.00</span>
                                </div>
                                
                                <div class="flex items-center justify-between gap-3">
                                    <span class="font-bold text-slate-600">Total Payout Outflow</span>
                                    <span class="font-mono font-extrabold text-rose-600 text-xs shrink-0 cursor-help"
                                          :data-amt-words="totalOutflow || 0"
                                          x-text="'- ₹' + Number(totalOutflow).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2})">- ₹0.00</span>
                                </div>

                                <div class="pt-1.5 border-t border-slate-200/80 flex items-center justify-between gap-3">
                                    <span class="font-extrabold text-slate-900 uppercase tracking-wider text-[10px] pr-2">Bank Balance After Payment</span>
                                    <span class="font-mono font-black text-sm shrink-0 cursor-help" 
                                          :data-amt-words="Number(selectedAccount?.current_balance || 0) - Number(totalOutflow)"
                                          :class="(Number(selectedAccount?.current_balance || 0) - Number(totalOutflow)) < 0 ? 'text-rose-600' : 'text-slate-900'"
                                          x-text="'₹' + Number(Number(selectedAccount?.current_balance || 0) - Number(totalOutflow)).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2})">₹0.00</span>
                                </div>
                                <template x-if="(Number(selectedAccount?.current_balance || 0) - Number(totalOutflow)) < 0">
                                    <div class="text-[9px] text-rose-600 font-bold flex items-center gap-1 mt-0.5 bg-rose-100/60 p-1 rounded-md">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span>Warning: Total payout amount exceeds available bank balance.</span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- 4. Footer Action Bar --}}
                    <div class="mt-4 pt-3 flex items-center justify-between border-t border-slate-100">
                        <button type="button" @click="payoffModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 font-bold text-xs uppercase tracking-wider transition cursor-pointer">← Back</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs uppercase tracking-wider transition shadow-md shadow-rose-600/20 active:scale-95 cursor-pointer" x-text="payoffForm.action_type === 'foreclosure' ? 'Foreclose Loan' : 'Post Prepayment'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>    {{-- Prepayment Logs Modal --}}
    <div x-show="logsModalOpen" class="fixed inset-0 flex items-center justify-center p-4" style="display: none; z-index: 99999; background-color: rgba(15, 23, 42, 0.45);" x-transition.opacity>
        <div class="fixed inset-0" @click="logsModalOpen = false"></div>
        <div class="relative w-full max-w-2xl bg-slate-900 rounded-2xl shadow-2xl overflow-hidden border-0 ring-0 outline-none z-10">
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-4">
                <div class="absolute -top-12 -right-12 w-48 h-48 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <h3 class="text-xs font-bold text-white uppercase tracking-widest" x-text="'Prepayment Logs: ' + activeAccountNo"></h3>
                    <button @click="logsModalOpen = false" class="text-slate-400 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <div class="p-6 max-h-[60vh] overflow-y-auto bg-white">
                <table class="w-full text-xs text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-55 border-b border-slate-100 text-center font-bold text-slate-650 uppercase tracking-wider text-[10px]">
                            <th class="px-4 py-2 border">DATE</th>
                            <th class="px-4 py-2 border">PREPAYMENT AMOUNT</th>
                            <th class="px-4 py-2 border">PREVIOUS OUTSTANDING</th>
                            <th class="px-4 py-2 border">NEW OUTSTANDING</th>
                            <th class="px-4 py-2 border">MODE</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 text-center font-semibold text-slate-700">
                        <template x-for="log in activeLogs" :key="log.id">
                            <tr>
                                <td class="px-4 py-3 border font-mono text-slate-600" x-text="new Date(log.prepayment_date).toLocaleDateString('en-IN', {day:'2-digit', month:'short', year:'numeric'})"></td>
                                <td class="px-4 py-3 border font-mono text-emerald-800"><span class="cursor-help" :data-amt-words="log.prepayment_amount" x-text="'₹' + Number(log.prepayment_amount).toLocaleString('en-IN', {minimumFractionDigits: 2})"></span></td>
                                <td class="px-4 py-3 border font-mono text-slate-550"><span class="cursor-help" :data-amt-words="log.previous_outstanding" x-text="'₹' + Number(log.previous_outstanding).toLocaleString('en-IN', {minimumFractionDigits: 2})"></span></td>
                                <td class="px-4 py-3 border font-mono text-rose-700"><span class="cursor-help" :data-amt-words="log.new_outstanding" x-text="'₹' + Number(log.new_outstanding).toLocaleString('en-IN', {minimumFractionDigits: 2})"></span></td>
                                <td class="px-4 py-3 border text-slate-600 uppercase text-[10px]" x-text="log.reschedule_option === 'reduce_emi' ? 'Reduce EMI' : 'Reduce Tenure'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end rounded-b-2xl">
                <button type="button" @click="logsModalOpen = false" class="px-4 py-2 bg-slate-900 text-white rounded-xl text-xs font-bold uppercase tracking-wide hover:bg-slate-800 transition">Close</button>
            </div>
        </div>
    </div>

    {{-- Interest Edit Logs Modal --}}
    <div x-show="interestLogsModalOpen" class="fixed inset-0 flex items-center justify-center p-4" style="display: none; z-index: 99999; background-color: rgba(15, 23, 42, 0.45);" x-transition.opacity>
        <div class="fixed inset-0" @click="interestLogsModalOpen = false"></div>
        <div class="relative w-full max-w-3xl bg-slate-900 rounded-2xl shadow-2xl overflow-hidden animate-fade-in-up border-0 ring-0 outline-none flex flex-col max-h-[85vh] z-10">
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-5 flex-shrink-0">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-semibold uppercase tracking-widest mb-1">Audit Trail</p>
                        <h2 class="text-lg font-extrabold text-white" x-text="activeInterestLogAccount ? 'Interest Modification: ' + activeInterestLogAccount : 'Interest Rate Modification Log'"></h2>
                    </div>
                    <button @click="interestLogsModalOpen = false" class="text-slate-400 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <div class="p-6 overflow-y-auto grow bg-white">
                @if($interestLogs->isEmpty())
                    <div class="py-12 text-center">
                        <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">No interest rate modifications recorded yet.</p>
                    </div>
                @else
                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-55 border-b border-slate-200 text-[10px] font-bold text-slate-500 uppercase tracking-wider">
                                    <th class="px-4 py-3 border-r">Date / Time</th>
                                    <th class="px-4 py-3 border-r">Loan A/C</th>
                                    <th class="px-4 py-3 border-r">Old Rate</th>
                                    <th class="px-4 py-3 border-r">New Rate</th>
                                    <th class="px-4 py-3 border-r">Period</th>
                                    <th class="px-4 py-3">Reason</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs text-slate-700 font-medium">
                                @foreach($interestLogs as $log)
                                    <tr class="hover:bg-slate-50/60 transition-colors" x-show="!activeInterestLogAccount || activeInterestLogAccount === '{{ $log->loan ? $log->loan->loan_account_no : '' }}'">
                                        <td class="px-4 py-3 border-r text-slate-500 font-mono text-[11px] whitespace-nowrap">{{ $log->created_at->format('d M Y, h:i A') }}</td>
                                        <td class="px-4 py-3 border-r font-bold text-slate-900">{{ $log->loan ? $log->loan->loan_account_no : '—' }}</td>
                                        <td class="px-4 py-3 border-r font-mono text-rose-600 font-bold">{{ $log->old_interest_rate }}%</td>
                                        <td class="px-4 py-3 border-r font-mono text-emerald-700 font-bold">{{ $log->new_interest_rate }}%</td>
                                        <td class="px-4 py-3 border-r text-slate-600 capitalize">{{ $log->interest_period }}</td>
                                        <td class="px-4 py-3 text-slate-500 text-[11px]">{{ $log->reason ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end shrink-0 rounded-b-2xl">
                <button type="button" @click="interestLogsModalOpen = false" class="px-4 py-2 bg-slate-200 text-slate-700 hover:bg-slate-300 rounded-xl text-xs font-bold uppercase tracking-wide transition">Close</button>
            </div>
        </div>
    </div>

    {{-- Edit Interest Rate Modal --}}
    <div x-show="editInterestModalOpen" class="fixed inset-0 flex items-center justify-center p-4" style="display: none; z-index: 99999; background-color: rgba(15, 23, 42, 0.45);" x-transition.opacity>
        <div class="fixed inset-0" @click="editInterestModalOpen = false"></div>
        <div class="relative w-full max-w-md bg-slate-900 rounded-2xl shadow-2xl overflow-hidden border-0 ring-0 outline-none z-10">
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-4">
                <div class="absolute -top-12 -right-12 w-48 h-48 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <h3 class="text-xs font-bold text-white uppercase tracking-widest" x-text="editLoan ? 'Edit Interest Rate: A/C ' + editLoan.loan_account_no : 'Edit Interest Rate'"></h3>
                    <button @click="editInterestModalOpen = false" class="text-slate-400 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <form @submit.prevent="submitEditInterestForm" class="bg-white rounded-b-2xl">
                <div class="p-6 space-y-4">
                    <div class="bg-indigo-50 border border-indigo-150 rounded-xl p-3.5 text-xs text-indigo-850">
                        <strong class="font-bold">Important Notice:</strong> Modifying the interest rate will automatically recalculate the interest and principal components for all remaining unpaid installments of this loan.
                    </div>
                    <div>
                        <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block">Lending Bank</span>
                        <strong class="text-xs text-slate-800 font-extrabold" x-text="editLoan.lender_name"></strong>
                    </div>
                    <div>
                        <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block">Current Stored Rate</span>
                        <strong class="text-xs text-slate-800 font-extrabold" x-text="editLoan.interest_rate + '% P.A. (Equivalent)'"></strong>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5 font-sans">New Interest Rate *</label>
                            <input type="number" step="0.01" x-model="editInterestForm.interest_rate" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl text-xs text-slate-800 focus:outline-none transition-all">
                        </div>
                        <div x-data="{
                                open: false,
                                popStyle: '',
                                options: [
                                    { value: 'annual', label: 'Per Annum (Yearly)' },
                                    { value: 'monthly', label: 'Per Month (Monthly)' }
                                ],
                                toggle() {
                                    this.open = !this.open;
                                    if (this.open) this.updatePos();
                                },
                                updatePos() {
                                    const rect = this.$refs.editInterestPeriodTrigger.getBoundingClientRect();
                                    const spaceBelow = window.innerHeight - rect.bottom - 12;
                                    const flipAbove = spaceBelow < 100;
                                    this.popStyle = flipAbove
                                        ? `position: fixed; top: ${rect.top - 4}px; left: ${rect.left}px; width: ${rect.width}px; transform: translateY(-100%); margin-top: 0; z-index: 100010;`
                                        : `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; width: ${rect.width}px; margin-top: 0; z-index: 100010;`;
                                },
                                getLabel() {
                                    const found = this.options.find(o => o.value === editInterestForm.interest_period);
                                    return found ? found.label : 'Per Annum (Yearly)';
                                },
                                choose(val) {
                                    editInterestForm.interest_period = val;
                                    this.open = false;
                                }
                             }"
                             @click.outside="open = false"
                             @loan-edit-interest-modal-state.window="open = false"
                             @keydown.escape.window="open = false">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5 font-sans">Interest Period *</label>
                            <button type="button"
                                    x-ref="editInterestPeriodTrigger"
                                    @click="toggle()"
                                    class="erp-dropdown-trigger w-full"
                                    :class="open ? 'active' : ''">
                                <span class="truncate text-xs font-bold text-slate-800" x-text="getLabel()">Per Annum (Yearly)</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29] shrink-0 ml-2" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" x-cloak :style="popStyle" class="erp-dropdown-popover" style="display: none;">
                                <div class="overflow-y-auto divide-y divide-slate-100">
                                    <template x-for="opt in options" :key="opt.value">
                                        <div @click="choose(opt.value)"
                                             class="erp-dropdown-option"
                                             :class="editInterestForm.interest_period === opt.value ? 'selected' : ''">
                                            <span class="truncate" x-text="opt.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2 rounded-b-2xl">
                    <button type="button" @click="editInterestModalOpen = false" class="px-4 py-2 border border-slate-200 text-slate-600 rounded-xl text-xs font-bold uppercase tracking-wide hover:bg-slate-100 transition">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-[#a38c29] hover:bg-[#8e7a23] text-white rounded-xl text-xs font-bold uppercase tracking-wide transition shadow-md shadow-[#a38c29]/20">Update Interest Rate</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Pay EMI Modal --}}
    <div x-show="payModalOpen" class="fixed inset-0 flex items-center justify-center p-4" style="display: none; z-index: 99999; background-color: rgba(15, 23, 42, 0.45);" x-transition.opacity>
        <div class="fixed inset-0" @click="payModalOpen = false"></div>
        <div class="relative w-full max-w-4xl bg-slate-950 rounded-3xl shadow-2xl overflow-hidden border-0 ring-0 outline-none my-auto max-h-[92vh] flex flex-col z-10" @click.away="payModalOpen = false">
            {{-- Header --}}
            <div class="bg-gradient-to-r from-slate-950 via-[#2a2415] to-slate-950 px-7 py-5 text-white flex items-center justify-between relative overflow-hidden shrink-0">
                <div class="flex items-center gap-3 relative z-10">
                    <div class="w-10 h-10 rounded-xl bg-[#a38c29]/20 text-[#f3e5ab] flex items-center justify-center text-lg font-black shadow-inner border border-[#a38c29]/30">
                        ₹
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40">LOAN REPAYMENT</span>
                            <span class="text-[10px] text-slate-400 font-semibold" x-text="activeInst ? ('Installment #' + activeInst.installment_no) : ''"></span>
                        </div>
                        <h3 class="font-black text-base uppercase tracking-wider text-white mt-0.5" x-text="activeInst ? ('Record Payment: Installment #' + activeInst.installment_no) : 'Record Installment Payment'"></h3>
                    </div>
                </div>
                <button type="button" @click="payModalOpen = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-sm transition cursor-pointer relative z-10" title="Close Modal">✕</button>
            </div>

            {{-- Modal Body --}}
            <div class="bg-white rounded-b-3xl p-6 sm:p-7 space-y-5 overflow-y-auto" x-data="{
                payBankOpen: false,
                payBankSearch: '',
                get filteredAccounts() {
                    const list = companyBankAccounts || [];
                    if (!this.payBankSearch) return list;
                    const q = this.payBankSearch.toLowerCase();
                    return list.filter(a => 
                        (a.bank_name && a.bank_name.toLowerCase().includes(q)) ||
                        (a.account_name && a.account_name.toLowerCase().includes(q)) ||
                        (a.account_number && a.account_number.toLowerCase().includes(q)) ||
                        (a.branch_name && a.branch_name.toLowerCase().includes(q))
                    );
                },
                get selectedAccount() {
                    return (companyBankAccounts || []).find(a => a.id == payForm.bank_account_id) || null;
                },
                get totalOutflow() {
                    return Number(payForm.amount || 0) + Number(payForm.other_charges || 0);
                }
            }">
                <form @submit.prevent="submitPayForm">
                    {{-- 1. Top Installment & Loan Overview Strip --}}
                    <div class="bg-slate-50/90 rounded-2xl p-5 border border-slate-200/80 shadow-2xs mb-5">
                        <div class="flex items-center justify-between pb-3 mb-3.5 border-b border-slate-200/70">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-[#a38c29]"></span>
                                <span class="text-[10px] font-black uppercase tracking-wider text-slate-600">Installment & Loan Breakdown</span>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#a38c29]/10 text-[#a38c29] font-mono text-[11px] font-extrabold border border-[#a38c29]/30 shadow-2xs" x-text="activeInst?.due_date ? ('Due Date: ' + new Date(activeInst.due_date).toLocaleDateString('en-IN', {day:'2-digit', month:'short', year:'numeric'})) : ''"></span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                            <div class="space-y-1">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Principal Component</span>
                                <span class="text-xs font-mono font-black text-slate-800 inline-block cursor-help"
                                      :data-amt-words="activeInst ? activeInst.principal_component : ''"
                                      x-text="activeInst ? '₹' + Number(activeInst.principal_component).toLocaleString('en-IN', {minimumFractionDigits: 2}) : '—'"></span>
                            </div>
                            <div class="space-y-1">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Interest Component</span>
                                <span class="text-xs font-mono font-black text-slate-800 inline-block cursor-help"
                                      :data-amt-words="activeInst ? activeInst.interest_component : ''"
                                      x-text="activeInst ? '₹' + Number(activeInst.interest_component).toLocaleString('en-IN', {minimumFractionDigits: 2}) : '—'"></span>
                            </div>
                            <div class="space-y-1">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Scheduled EMI</span>
                                <span class="text-xs font-mono font-black text-slate-900 inline-block cursor-help"
                                      :data-amt-words="activeInst ? activeInst.emi_amount : ''"
                                      x-text="activeInst ? '₹' + Number(activeInst.emi_amount).toLocaleString('en-IN', {minimumFractionDigits: 2}) : '—'"></span>
                            </div>
                            <div class="space-y-1">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Payment Release</span>
                                <span class="text-base font-black font-mono text-[#a38c29] inline-block cursor-help"
                                      :data-amt-words="totalOutflow || 0"
                                      x-text="'₹' + Number(totalOutflow).toLocaleString('en-IN', {minimumFractionDigits: 2})"></span>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Payment Details & Actions Form Grid --}}
                    <div class="pt-1">
                        <div class="flex items-center gap-2 mb-4">
                            <span class="w-2 h-2 rounded-full bg-[#a38c29]"></span>
                            <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">
                                Payment Details & Bank Selection
                            </h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4 text-xs">
                            {{-- Left Column --}}
                            <div class="space-y-4">
                                {{-- Payment Amount --}}
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">Payment Amount (₹) <span class="text-rose-500">*</span></label>
                                    <input type="number" step="0.01" x-model="payForm.amount" readonly required class="w-full h-10 px-3.5 bg-slate-100/90 border border-slate-200/80 rounded-xl text-xs font-extrabold text-slate-800 cursor-not-allowed">
                                    <p class="text-[10px] text-slate-400 mt-1 italic font-medium">Only option for pay the full emi amount there.</p>
                                </div>

                                {{-- Payment Date --}}
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">Payment Date <span class="text-rose-500">*</span></label>
                                    <input type="date" x-model="payForm.paid_date" required class="w-full h-10 px-3.5 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition shadow-2xs">
                                </div>

                                {{-- Paid From Company Bank Account (Search & Select) --}}
                                <div class="relative" @click.outside="payBankOpen = false">
                                    <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                        Paid From (Company Bank Account) <span class="text-rose-500">*</span>
                                    </label>
                                    
                                    <div @click="payBankOpen = !payBankOpen; if(payBankOpen) $nextTick(() => $refs.payBankSearch?.focus())"
                                         class="w-full h-10 px-3.5 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-xs font-bold text-slate-800 cursor-pointer flex items-center justify-between transition shadow-2xs">
                                        <template x-if="selectedAccount">
                                            <div class="flex items-center gap-2 truncate">
                                                <span class="px-1.5 py-0.5 bg-[#a38c29]/10 text-[#8a7522] rounded font-bold text-[10px]" x-text="selectedAccount.bank_name"></span>
                                                <span class="font-bold text-slate-800 truncate" x-text="selectedAccount.account_name || selectedAccount.bank_name"></span>
                                                <span class="text-slate-500 text-[11px] font-mono shrink-0" x-text="'(A/C: ' + (selectedAccount.account_number || '—') + ')'"></span>
                                            </div>
                                        </template>
                                        <template x-if="!selectedAccount">
                                            <span class="text-slate-400 font-normal">Select Company Bank Account...</span>
                                        </template>
                                        <svg class="w-4 h-4 text-slate-400 transition-transform shrink-0" :class="payBankOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </div>

                                    <!-- Dropdown Search Menu -->
                                    <div x-show="payBankOpen" x-transition class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-2xl shadow-xl overflow-hidden max-h-60 flex flex-col" style="display: none;">
                                        <div class="p-2 border-b border-slate-100 bg-slate-50 sticky top-0">
                                            <div class="relative">
                                                <input type="text" x-ref="payBankSearch" x-model="payBankSearch" placeholder="Search bank name, account no, branch..." class="w-full pl-8 pr-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-medium focus:outline-none focus:border-[#a38c29] focus:ring-1 focus:ring-[#a38c29]">
                                                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                            </div>
                                        </div>
                                        <div class="overflow-y-auto divide-y divide-slate-100">
                                            <template x-for="acc in filteredAccounts" :key="acc.id">
                                                <div @click="payForm.bank_account_id = acc.id; payBankOpen = false; payBankSearch = ''"
                                                     class="px-3.5 py-2.5 hover:bg-[#a38c29]/5 cursor-pointer flex items-center justify-between text-xs transition-colors"
                                                     :class="payForm.bank_account_id == acc.id ? 'bg-[#a38c29]/10 font-bold' : ''">
                                                    <div class="flex flex-col">
                                                        <div class="flex items-center gap-1.5">
                                                            <span class="font-bold text-slate-900" x-text="acc.bank_name"></span>
                                                            <span class="text-slate-500 font-medium" x-text="'— ' + (acc.account_name || 'Account')"></span>
                                                        </div>
                                                        <div class="text-[10px] text-slate-400 font-mono mt-0.5" x-text="'A/C: ' + (acc.account_number || '—') + (acc.branch_name ? ' • ' + acc.branch_name : '')"></div>
                                                    </div>
                                                    <div class="text-right font-mono">
                                                        <div class="text-[9px] text-slate-400 uppercase font-sans">Current Balance</div>
                                                        <div class="font-bold text-slate-800 cursor-help"
                                                             :data-amt-words="acc.current_balance || 0"
                                                             x-text="'₹' + Number(acc.current_balance || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})"></div>
                                                    </div>
                                                </div>
                                            </template>
                                            <template x-if="filteredAccounts.length === 0">
                                                <div class="p-3 text-center text-xs text-slate-400 italic">No matching company bank accounts found.</div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Right Column --}}
                            <div class="space-y-4">
                                {{-- Payment Mode --}}
                                <div x-data="{
                                        open: false,
                                        popStyle: '',
                                        get options() {
                                            if (paymentModes && paymentModes.length > 0) {
                                                return paymentModes.map(pm => pm.name);
                                            }
                                            return ['Bank Transfer (NEFT / RTGS / IMPS)', 'Cheque', 'Cash', 'UPI / Online Payment'];
                                        },
                                        toggle() {
                                            this.open = !this.open;
                                            if (this.open) this.updatePos();
                                        },
                                        updatePos() {
                                            const rect = this.$refs.payModeTrigger.getBoundingClientRect();
                                            const spaceBelow = window.innerHeight - rect.bottom - 12;
                                            const flipAbove = spaceBelow < 140;
                                            const maxH = Math.max(120, Math.min(220, flipAbove ? rect.top - 16 : spaceBelow));
                                            this.popStyle = flipAbove
                                                ? `position: fixed; top: ${rect.top - 4}px; left: ${rect.left}px; width: ${rect.width}px; max-height: ${maxH}px; transform: translateY(-100%); margin-top: 0; z-index: 100010;`
                                                : `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; width: ${rect.width}px; max-height: ${maxH}px; margin-top: 0; z-index: 100010;`;
                                        },
                                        choose(name) {
                                            payForm.payment_mode = name;
                                            this.open = false;
                                        }
                                     }"
                                     @click.outside="open = false"
                                     @loan-pay-modal-state.window="open = false"
                                     @keydown.escape.window="open = false">
                                    <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">Payment Mode <span class="text-rose-500">*</span></label>
                                    <button type="button"
                                            x-ref="payModeTrigger"
                                            @click="toggle()"
                                            class="erp-dropdown-trigger w-full"
                                            :class="open ? 'active' : ''">
                                        <span class="truncate text-xs font-bold text-slate-800" x-text="payForm.payment_mode || 'Select Payment Mode'">Select Payment Mode</span>
                                        <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29] shrink-0 ml-2" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div x-show="open" x-cloak :style="popStyle" class="erp-dropdown-popover" style="display: none;">
                                        <div class="overflow-y-auto divide-y divide-slate-100">
                                            <template x-for="modeName in options" :key="modeName">
                                                <div @click="choose(modeName)"
                                                     class="erp-dropdown-option"
                                                     :class="payForm.payment_mode === modeName ? 'selected' : ''">
                                                    <span class="truncate" x-text="modeName"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                {{-- Transaction / UTR No. --}}
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">Transaction / Cheque / UTR No. <span class="text-rose-500">*</span></label>
                                    <input type="text" x-model="payForm.reference_no" required placeholder="e.g. UTR1087349137" class="w-full h-10 px-3.5 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none transition shadow-2xs">
                                </div>

                                {{-- Other Charges / Bank Penalty --}}
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">Other Charges / Bank Penalty (₹)</label>
                                    <input type="number" step="0.01" min="0" x-model.number="payForm.other_charges" placeholder="0.00" class="w-full h-10 px-3.5 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none transition shadow-2xs">
                                </div>

                                {{-- Remarks / Internal Notes --}}
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">Remarks / Internal Payout Notes</label>
                                    <input type="text" x-model="payForm.remarks" placeholder="Optional notes..." class="w-full h-10 px-3.5 bg-slate-50 hover:bg-white focus:bg-white border border-slate-200 hover:border-slate-300 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl text-xs font-medium text-slate-800 focus:outline-none transition shadow-2xs">
                                </div>
                            </div>
                        </div>

                        {{-- 3. Bank Details & Balance Summary Row (2 Horizontal Boxes in 1 Line) --}}
                        <div x-show="selectedAccount" class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-5" style="display: none;" x-transition>
                            {{-- Left Box: Bank Details Card --}}
                            <div class="rounded-2xl p-4 bg-slate-50 border border-slate-200/80 shadow-2xs flex flex-col justify-center">
                                <div class="grid grid-cols-2 gap-x-4 gap-y-3 text-[11px]">
                                    <div>
                                        <span class="text-slate-400 font-bold text-[9px] uppercase tracking-wider block">Bank</span>
                                        <span class="font-bold text-slate-800 truncate block" x-text="selectedAccount?.bank_name || '—'"></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400 font-bold text-[9px] uppercase tracking-wider block">Account No</span>
                                        <span class="font-mono font-bold text-slate-800 block" x-text="selectedAccount?.account_number || '—'"></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400 font-bold text-[9px] uppercase tracking-wider block">Account Name</span>
                                        <span class="font-semibold text-slate-700 truncate block" x-text="selectedAccount?.account_name || '—'"></span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400 font-bold text-[9px] uppercase tracking-wider block">Branch</span>
                                        <span class="font-semibold text-slate-700 truncate block" x-text="selectedAccount?.branch_name || '—'"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- Right Box: Dynamic Bank Balance Summary Card --}}
                            <div class="bg-slate-50/90 border border-slate-200/90 rounded-2xl p-4 space-y-2 shadow-2xs text-xs flex flex-col justify-center">
                                <div class="flex items-center justify-between gap-3 text-xs">
                                    <span class="font-bold text-slate-600">
                                        Selected Bank Account Balance (<span x-text="selectedAccount?.bank_name || 'Bank'"></span>)
                                    </span>
                                    <span class="font-mono font-extrabold text-blue-600 text-sm shrink-0 cursor-help"
                                          :data-amt-words="selectedAccount?.current_balance || 0"
                                          x-text="'₹' + Number(selectedAccount?.current_balance || 0).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2})">₹0.00</span>
                                </div>
                                
                                <div class="flex items-center justify-between gap-3 text-xs">
                                    <span class="font-bold text-slate-600">EMI Payment Amount</span>
                                    <span class="font-mono font-extrabold text-rose-600 text-sm shrink-0 cursor-help"
                                          :data-amt-words="totalOutflow || 0"
                                          x-text="'- ₹' + Number(totalOutflow).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2})">- ₹0.00</span>
                                </div>

                                <div class="pt-2 border-t border-slate-200/80 flex items-center justify-between gap-3 text-xs">
                                    <span class="font-extrabold text-slate-900 uppercase tracking-wider pr-2">Bank Balance After Payment</span>
                                    <span class="font-mono font-black text-base shrink-0 cursor-help" 
                                          :data-amt-words="Number(selectedAccount?.current_balance || 0) - Number(totalOutflow)"
                                          :class="(Number(selectedAccount?.current_balance || 0) - Number(totalOutflow)) < 0 ? 'text-rose-600' : 'text-slate-900'"
                                          x-text="'₹' + Number(Number(selectedAccount?.current_balance || 0) - Number(totalOutflow)).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2})">₹0.00</span>
                                </div>
                                <template x-if="(Number(selectedAccount?.current_balance || 0) - Number(totalOutflow)) < 0">
                                    <div class="text-[10px] text-rose-600 font-bold flex items-center gap-1 mt-1 bg-rose-100/60 p-1.5 rounded-md">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        <span>Warning: EMI amount exceeds available bank balance.</span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- 4. Footer Action Bar --}}
                    <div class="mt-6 pt-5 flex items-center justify-between border-t border-slate-100">
                        <button type="button" @click="payModalOpen = false" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 font-bold text-xs uppercase tracking-wider transition cursor-pointer">← Back</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs uppercase tracking-wider transition shadow-md shadow-emerald-600/20 active:scale-95 cursor-pointer">Release Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Create Loan Modal --}}
    <div x-show="addModalOpen" class="fixed inset-0 flex items-center justify-center p-4" style="display: none; z-index: 99999; background-color: rgba(15, 23, 42, 0.45);" x-transition.opacity>
        <div class="fixed inset-0" @click="addModalOpen = false"></div>
        <div class="relative w-full max-w-2xl bg-slate-900 rounded-2xl shadow-2xl overflow-hidden border-0 ring-0 outline-none z-10">
            {{-- Dark Header --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-5 flex-shrink-0">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-semibold uppercase tracking-widest mb-1">Loans & Debt Servicing</p>
                        <h2 class="text-lg font-extrabold text-white">Create Loan Account</h2>
                    </div>
                    <button @click="addModalOpen = false" class="text-slate-400 hover:text-white transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <form @submit.prevent="submitAddForm($event)" class="bg-white rounded-b-2xl" novalidate>
                <div class="p-6 grid grid-cols-2 gap-4 max-h-[70vh] overflow-y-auto">
                    <div class="col-span-2"
                         x-data="{
                            open: false,
                            search: '',
                            popStyle: '',
                            toggle() {
                                this.open = !this.open;
                                if (this.open) {
                                    this.updatePos();
                                    this.$nextTick(() => this.$refs.loanAddProjSearch?.focus({ preventScroll: true }));
                                }
                            },
                            updatePos() {
                                const rect = this.$refs.loanAddProjTrigger.getBoundingClientRect();
                                const spaceBelow = window.innerHeight - rect.bottom - 12;
                                const maxH = Math.max(140, Math.min(240, spaceBelow));
                                this.popStyle = `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; width: ${rect.width}px; max-height: ${maxH}px; margin-top: 0; z-index: 100010;`;
                            },
                            getLabel() {
                                if (!addForm.project_id) return 'Select Project...';
                                const p = (projectsList || []).find(x => String(x.id) === String(addForm.project_id));
                                return p ? p.name : 'Select Project...';
                            },
                            getList() {
                                const q = (this.search || '').trim().toLowerCase();
                                if (!q) return projectsList || [];
                                return (projectsList || []).filter(p => (p.name || '').toLowerCase().includes(q));
                            },
                            choose(id) {
                                addForm.project_id = id ? String(id) : '';
                                this.open = false;
                                this.search = '';
                            }
                         }"
                         @click.outside="open = false"
                         @loan-add-modal-state.window="open = false; search = ''"
                         @keydown.escape.window="open = false">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Associated Project <span class="text-rose-500">*</span></label>
                        <button type="button"
                                x-ref="loanAddProjTrigger"
                                @click="toggle()"
                                class="erp-dropdown-trigger w-full"
                                :class="[
                                    open ? 'active' : '',
                                    errors.project_id ? '!border-rose-500 !ring-2 !ring-rose-500/20 !bg-rose-50/30' : ''
                                ]">
                            <span class="truncate text-xs font-bold"
                                  :class="addForm.project_id ? 'text-slate-800' : 'text-slate-400 font-medium'"
                                  x-text="getLabel()">Select Project...</span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29] shrink-0 ml-2" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="open" x-cloak :style="popStyle" class="erp-dropdown-popover" style="display: none;">
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    <input type="text" x-model="search" x-ref="loanAddProjSearch" placeholder="Search project..."
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                           @keydown.escape="open = false">
                                    <template x-if="search">
                                        <button type="button" @click="search = ''; $refs.loanAddProjSearch?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>
                            <div class="overflow-y-auto flex-1 divide-y divide-slate-100">
                                <div @click="choose('')"
                                     class="erp-dropdown-option text-slate-500"
                                     :class="!addForm.project_id ? 'bg-[#a38c29]/10 text-[#8a7522] font-bold' : ''">
                                    <span>Select Project...</span>
                                </div>
                                <template x-for="proj in getList()" :key="proj.id">
                                    <div @click="choose(proj.id)"
                                         class="erp-dropdown-option"
                                         :class="String(addForm.project_id) === String(proj.id) ? 'selected' : ''">
                                        <span class="truncate" x-text="proj.name"></span>
                                        <span x-show="proj.is_active" class="text-[9px] px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold uppercase shrink-0 ml-2">Active</span>
                                    </div>
                                </template>
                                <div x-show="getList().length === 0" class="py-3 text-center text-xs text-slate-400">No projects found</div>
                            </div>
                        </div>
                        <template x-if="errors.project_id"><p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors.project_id) ? errors.project_id[0] : errors.project_id"></p></template>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Loan Account No <span class="text-rose-500">*</span></label>
                        <input type="text" x-model="addForm.loan_account_no" required placeholder="e.g. LN-897937402"
                               :class="errors.loan_account_no ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 bg-slate-50'"
                               class="w-full px-3 py-2 border focus:bg-white focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl text-xs text-slate-800 focus:outline-none transition-all">
                        <template x-if="errors.loan_account_no"><p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors.loan_account_no) ? errors.loan_account_no[0] : errors.loan_account_no"></p></template>
                    </div>

                    <div x-data="{
                            open: false,
                            search: '',
                            popStyle: '',
                            toggle() {
                                this.open = !this.open;
                                if (this.open) {
                                    this.updatePos();
                                    this.$nextTick(() => this.$refs.loanAddBankSearch?.focus({ preventScroll: true }));
                                }
                            },
                            updatePos() {
                                const rect = this.$refs.loanAddBankTrigger.getBoundingClientRect();
                                const spaceBelow = window.innerHeight - rect.bottom - 12;
                                const maxH = Math.max(140, Math.min(240, spaceBelow));
                                this.popStyle = `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; width: ${rect.width}px; max-height: ${maxH}px; margin-top: 0; z-index: 100010;`;
                            },
                            getList() {
                                const q = (this.search || '').trim().toLowerCase();
                                if (!q) return banksList || [];
                                return (banksList || []).filter(b => (b.name || '').toLowerCase().includes(q) || (b.ifsc || '').toLowerCase().includes(q));
                            },
                            choose(name) {
                                addForm.lender_name = name || '';
                                this.open = false;
                                this.search = '';
                            }
                         }"
                         @click.outside="open = false"
                         @loan-add-modal-state.window="open = false; search = ''"
                         @keydown.escape.window="open = false">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Lending Bank <span class="text-rose-500">*</span></label>
                        <button type="button"
                                x-ref="loanAddBankTrigger"
                                @click="toggle()"
                                class="erp-dropdown-trigger w-full"
                                :class="[
                                    open ? 'active' : '',
                                    errors.lender_name ? '!border-rose-500 !ring-2 !ring-rose-500/20 !bg-rose-50/30' : ''
                                ]">
                            <span class="truncate text-xs font-bold"
                                  :class="addForm.lender_name ? 'text-slate-800' : 'text-slate-400 font-medium'"
                                  x-text="addForm.lender_name || 'Select Lending Bank...'">Select Lending Bank...</span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29] shrink-0 ml-2" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="open" x-cloak :style="popStyle" class="erp-dropdown-popover" style="display: none;">
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    <input type="text" x-model="search" x-ref="loanAddBankSearch" placeholder="Search lending bank..."
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                           @keydown.escape="open = false">
                                    <template x-if="search">
                                        <button type="button" @click="search = ''; $refs.loanAddBankSearch?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>
                            <div class="overflow-y-auto flex-1 divide-y divide-slate-100">
                                <div @click="choose('')"
                                     class="erp-dropdown-option text-slate-500"
                                     :class="!addForm.lender_name ? 'bg-[#a38c29]/10 text-[#8a7522] font-bold' : ''">
                                    <span>Select Lending Bank...</span>
                                </div>
                                <template x-for="b in getList()" :key="b.name">
                                    <div @click="choose(b.name)"
                                         class="erp-dropdown-option"
                                         :class="addForm.lender_name === b.name ? 'selected' : ''">
                                        <span class="truncate" x-text="b.name"></span>
                                    </div>
                                </template>
                                <div x-show="getList().length === 0" class="py-3 text-center text-xs text-slate-400">No banks found</div>
                            </div>
                        </div>
                        <template x-if="errors.lender_name"><p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors.lender_name) ? errors.lender_name[0] : errors.lender_name"></p></template>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Total Sanctioned Principal (₹) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" x-model="addForm.principal_amount" required
                               :class="errors.principal_amount ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 bg-slate-50'"
                               class="w-full px-3 py-2 border focus:bg-white focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl text-xs text-slate-800 focus:outline-none transition-all">
                        <template x-if="errors.principal_amount"><p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors.principal_amount) ? errors.principal_amount[0] : errors.principal_amount"></p></template>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Interest Rate <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" x-model="addForm.interest_rate" required placeholder="e.g. 7.50"
                                   :class="errors.interest_rate ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 bg-slate-50'"
                                   class="w-full px-3 py-2 border focus:bg-white focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl text-xs text-slate-800 focus:outline-none transition-all">
                            <template x-if="errors.interest_rate"><p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors.interest_rate) ? errors.interest_rate[0] : errors.interest_rate"></p></template>
                        </div>
                        <div x-data="{
                                open: false,
                                popStyle: '',
                                options: [
                                    { value: 'annual', label: 'Per Annum (Yearly)' },
                                    { value: 'monthly', label: 'Per Month (Monthly)' }
                                ],
                                toggle() {
                                    this.open = !this.open;
                                    if (this.open) this.updatePos();
                                },
                                updatePos() {
                                    const rect = this.$refs.loanAddPeriodTrigger.getBoundingClientRect();
                                    this.popStyle = `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; width: ${rect.width}px; margin-top: 0; z-index: 100010;`;
                                },
                                getLabel() {
                                    const found = this.options.find(o => o.value === addForm.interest_period);
                                    return found ? found.label : 'Per Annum (Yearly)';
                                },
                                choose(val) {
                                    addForm.interest_period = val;
                                    this.open = false;
                                }
                             }"
                             @click.outside="open = false"
                             @loan-add-modal-state.window="open = false"
                             @keydown.escape.window="open = false">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Interest Period <span class="text-rose-500">*</span></label>
                            <button type="button"
                                    x-ref="loanAddPeriodTrigger"
                                    @click="toggle()"
                                    class="erp-dropdown-trigger w-full"
                                    :class="[
                                        open ? 'active' : '',
                                        errors.interest_period ? '!border-rose-500 !ring-2 !ring-rose-500/20 !bg-rose-50/30' : ''
                                    ]">
                                <span class="truncate text-xs font-bold text-slate-800" x-text="getLabel()">Per Annum (Yearly)</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29] shrink-0 ml-2" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" x-cloak :style="popStyle" class="erp-dropdown-popover" style="display: none;">
                                <div class="overflow-y-auto divide-y divide-slate-100">
                                    <template x-for="opt in options" :key="opt.value">
                                        <div @click="choose(opt.value)"
                                             class="erp-dropdown-option"
                                             :class="addForm.interest_period === opt.value ? 'selected' : ''">
                                            <span class="truncate" x-text="opt.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <template x-if="errors.interest_period"><p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors.interest_period) ? errors.interest_period[0] : errors.interest_period"></p></template>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Loan Tenure (Months) <span class="text-rose-500">*</span></label>
                        <input type="number" x-model="addForm.tenure_months" required placeholder="e.g. 120"
                               :class="errors.tenure_months ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 bg-slate-50'"
                               class="w-full px-3 py-2 border focus:bg-white focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl text-xs text-slate-800 focus:outline-none transition-all">
                        <template x-if="errors.tenure_months"><p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors.tenure_months) ? errors.tenure_months[0] : errors.tenure_months"></p></template>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Repayment Start Date <span class="text-rose-500">*</span></label>
                        <input type="date" x-model="addForm.start_date" required
                               :class="errors.start_date ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 bg-slate-50'"
                               class="w-full px-3 py-2 border focus:bg-white focus:ring-2 focus:ring-[#a38c29]/20 rounded-xl text-xs text-slate-800 focus:outline-none transition-all">
                        <template x-if="errors.start_date"><p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors.start_date) ? errors.start_date[0] : errors.start_date"></p></template>
                    </div>

                    <div x-data="{
                            open: false,
                            popStyle: '',
                            options: [
                                { value: 'reducing_balance', label: 'Reducing Balance' },
                                { value: 'flat', label: 'Flat Rate' }
                            ],
                            toggle() {
                                this.open = !this.open;
                                if (this.open) this.updatePos();
                            },
                            updatePos() {
                                const rect = this.$refs.loanAddSchedTrigger.getBoundingClientRect();
                                const spaceBelow = window.innerHeight - rect.bottom - 12;
                                const flipAbove = spaceBelow < 100;
                                this.popStyle = flipAbove
                                    ? `position: fixed; top: ${rect.top - 4}px; left: ${rect.left}px; width: ${rect.width}px; transform: translateY(-100%); margin-top: 0; z-index: 100010;`
                                    : `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; width: ${rect.width}px; margin-top: 0; z-index: 100010;`;
                            },
                            getLabel() {
                                const found = this.options.find(o => o.value === addForm.schedule_type);
                                return found ? found.label : 'Reducing Balance';
                            },
                            choose(val) {
                                addForm.schedule_type = val;
                                this.open = false;
                            }
                         }"
                         @click.outside="open = false"
                         @loan-add-modal-state.window="open = false"
                         @keydown.escape.window="open = false">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Schedule Type <span class="text-rose-500">*</span></label>
                        <button type="button"
                                x-ref="loanAddSchedTrigger"
                                @click="toggle()"
                                class="erp-dropdown-trigger w-full"
                                :class="[
                                    open ? 'active' : '',
                                    errors.schedule_type ? '!border-rose-500 !ring-2 !ring-rose-500/20 !bg-rose-50/30' : ''
                                ]">
                            <span class="truncate text-xs font-bold text-slate-800" x-text="getLabel()">Reducing Balance</span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29] shrink-0 ml-2" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="open" x-cloak :style="popStyle" class="erp-dropdown-popover" style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100">
                                <template x-for="opt in options" :key="opt.value">
                                    <div @click="choose(opt.value)"
                                         class="erp-dropdown-option"
                                         :class="addForm.schedule_type === opt.value ? 'selected' : ''">
                                        <span class="truncate" x-text="opt.label"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <template x-if="errors.schedule_type"><p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors.schedule_type) ? errors.schedule_type[0] : errors.schedule_type"></p></template>
                    </div>

                    <div x-data="{
                            open: false,
                            search: '',
                            popStyle: '',
                            toggle() {
                                this.open = !this.open;
                                if (this.open) {
                                    this.updatePos();
                                    this.$nextTick(() => this.$refs.loanAddAccSearch?.focus({ preventScroll: true }));
                                }
                            },
                            updatePos() {
                                const rect = this.$refs.loanAddAccTrigger.getBoundingClientRect();
                                const spaceBelow = window.innerHeight - rect.bottom - 12;
                                const flipAbove = spaceBelow < 160;
                                const maxH = Math.max(140, Math.min(220, flipAbove ? rect.top - 16 : spaceBelow));
                                this.popStyle = flipAbove
                                    ? `position: fixed; top: ${rect.top - 4}px; left: ${rect.left}px; width: ${rect.width}px; max-height: ${maxH}px; transform: translateY(-100%); margin-top: 0; z-index: 100010;`
                                    : `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; width: ${rect.width}px; max-height: ${maxH}px; margin-top: 0; z-index: 100010;`;
                            },
                            getLabel() {
                                if (!addForm.interest_account_id) return 'Leave empty to auto-create generic interest account...';
                                const acc = (accountsList || []).find(x => String(x.id) === String(addForm.interest_account_id));
                                return acc ? `${acc.name} (${acc.type})` : 'Leave empty to auto-create generic interest account...';
                            },
                            getList() {
                                const q = (this.search || '').trim().toLowerCase();
                                if (!q) return accountsList || [];
                                return (accountsList || []).filter(a => (a.name || '').toLowerCase().includes(q) || (a.type || '').toLowerCase().includes(q));
                            },
                            choose(id) {
                                addForm.interest_account_id = id ? String(id) : '';
                                this.open = false;
                                this.search = '';
                            }
                         }"
                         @click.outside="open = false"
                         @loan-add-modal-state.window="open = false; search = ''"
                         @keydown.escape.window="open = false">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5 flex justify-between">
                            <span>Interest Expense Account</span>
                            <span class="text-[9px] text-slate-400 font-normal normal-case tracking-normal">(Optional)</span>
                        </label>
                        <button type="button"
                                x-ref="loanAddAccTrigger"
                                @click="toggle()"
                                class="erp-dropdown-trigger w-full"
                                :class="open ? 'active' : ''">
                            <span class="truncate text-xs"
                                  :class="addForm.interest_account_id ? 'font-bold text-slate-800' : 'font-medium text-slate-400'"
                                  x-text="getLabel()">Leave empty to auto-create generic interest account...</span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29] shrink-0 ml-2" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="open" x-cloak :style="popStyle" class="erp-dropdown-popover" style="display: none;">
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    <input type="text" x-model="search" x-ref="loanAddAccSearch" placeholder="Search account..."
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                           @keydown.escape="open = false">
                                    <template x-if="search">
                                        <button type="button" @click="search = ''; $refs.loanAddAccSearch?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>
                            <div class="overflow-y-auto flex-1 divide-y divide-slate-100">
                                <div @click="choose('')"
                                     class="erp-dropdown-option text-slate-500"
                                     :class="!addForm.interest_account_id ? 'bg-[#a38c29]/10 text-[#8a7522] font-bold' : ''">
                                    <span class="truncate">Leave empty to auto-create generic interest account...</span>
                                </div>
                                <template x-for="acc in getList()" :key="acc.id">
                                    <div @click="choose(acc.id)"
                                         class="erp-dropdown-option"
                                         :class="String(addForm.interest_account_id) === String(acc.id) ? 'selected' : ''">
                                        <span class="truncate" x-text="`${acc.name} (${acc.type})`"></span>
                                    </div>
                                </template>
                                <div x-show="getList().length === 0" class="py-3 text-center text-xs text-slate-400">No accounts found</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="addModalOpen = false" class="px-4 py-2 border border-slate-200 text-slate-600 rounded-xl text-xs font-bold uppercase tracking-wide hover:bg-slate-100 transition">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-[#a38c29] hover:bg-[#8a7522] text-white rounded-xl text-xs font-bold uppercase tracking-wide transition shadow-md shadow-[#a38c29]/20">Create Loan</button>
                </div>
            </form>
        </div>
    </div>
    
    </div>
</div>

<script>
function loanApp() {
    return {
        allLoans: @js($loansListData),
        banksList: @js($banks->map(fn($b) => ['name' => $b->bank_name, 'ifsc' => $b->ifsc_code ?? ''])->values()),
        projectsList: @js($projects->map(fn($p) => ['id' => $p->id, 'name' => $p->name, 'is_active' => (bool)$p->is_active])->values()),
        accountsList: @js($accounts->map(fn($a) => ['id' => $a->id, 'name' => $a->name, 'type' => strtoupper($a->type)])->values()),
        
        defaultProjectId: @js(($projects->firstWhere('is_active', true) ?? $projects->first())?->id ?? ''),
        
        // Filter states
        filters: {
            search: '',
            lender_name: '',
            project_id: @js(($projects->firstWhere('is_active', true) ?? $projects->first())?->id ?? ''),
            financial_year: 'All',
            status: ''
        },
        
        // Dropdowns state
        bankDropdownOpen: false,
        bankSearch: '',
        
        projectDropdownOpen: false,
        projectSearch: '',
        
        fyDropdownOpen: false,
        statusDropdownOpen: false,
        isLoading: false,
        _loadingTimer: null,
        currentPage: 1,
        perPage: 10,
        perPageDropdownOpen: false,

        init() {
            this.$watch('filters.search', () => { this.currentPage = 1; });
            this.$watch('filters.lender_name', () => { this.currentPage = 1; });
            this.$watch('filters.project_id', () => { this.currentPage = 1; });
            this.$watch('filters.financial_year', () => { this.currentPage = 1; });
            this.$watch('filters.status', () => { this.currentPage = 1; });
        },

        financialYearsList: (() => {
            const list = [];
            for (let y = 2026; y >= 2014; y--) {
                const next = String(y + 1).slice(-2);
                list.push({
                    value: `${y}-${next}`,
                    label: `FY ${y}-${next}`,
                    from: `${y}-04-01`,
                    to: `${y + 1}-03-31`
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
        
        get selectedBankLabel() {
            return this.filters.lender_name || 'All Lending Banks';
        },
        get selectedProjectLabel() {
            if (!this.filters.project_id) return 'All Projects';
            const p = this.projectsList.find(x => String(x.id) === String(this.filters.project_id));
            return p ? p.name : 'All Projects';
        },
        get selectedStatusLabel() {
            return this.filters.status || 'All Statuses';
        },
        getSelectedFyName() {
            if (!this.filters.financial_year || this.filters.financial_year === 'All') {
                return 'All FY';
            }
            const found = this.financialYearsList.find(f => f.value === this.filters.financial_year);
            return found ? found.label : this.filters.financial_year;
        },

        get filteredBanks() {
            if (!this.bankSearch.trim()) return this.banksList;
            const q = this.bankSearch.toLowerCase();
            return this.banksList.filter(b => b.name.toLowerCase().includes(q) || (b.ifsc && b.ifsc.toLowerCase().includes(q)));
        },
        get filteredProjects() {
            if (!this.projectSearch.trim()) return this.projectsList;
            const q = this.projectSearch.toLowerCase();
            return this.projectsList.filter(p => p.name.toLowerCase().includes(q));
        },

        selectBank(name) {
            this.filters.lender_name = name;
            this.bankDropdownOpen = false;
            this.bankSearch = '';
            this.currentPage = 1;
            this.triggerLoadingEffect();
        },
        selectProject(id) {
            this.filters.project_id = id;
            this.projectDropdownOpen = false;
            this.projectSearch = '';
            this.currentPage = 1;
            this.triggerLoadingEffect();
        },
        selectFinancialYear(val) {
            this.filters.financial_year = val || 'All';
            this.fyDropdownOpen = false;
            this.currentPage = 1;
            this.triggerLoadingEffect();
        },
        selectStatus(status) {
            this.filters.status = status;
            this.statusDropdownOpen = false;
            this.currentPage = 1;
            this.triggerLoadingEffect();
        },
        resetFilters() {
            this.filters.search = '';
            this.filters.lender_name = '';
            this.filters.project_id = this.defaultProjectId;
            this.filters.financial_year = 'All';
            this.filters.status = '';
            this.bankSearch = '';
            this.projectSearch = '';
            this.currentPage = 1;
            this.triggerLoadingEffect();
        },

        get filteredLoans() {
            return this.allLoans.filter(loan => {
                if (this.filters.search.trim()) {
                    const q = this.filters.search.toLowerCase().trim();
                    const accMatch = (loan.loan_account_no || '').toLowerCase().includes(q);
                    const projMatch = (loan.project_name || '').toLowerCase().includes(q);
                    const bankMatch = (loan.lender_name || '').toLowerCase().includes(q);
                    if (!accMatch && !projMatch && !bankMatch) return false;
                }

                if (this.filters.lender_name) {
                    if ((loan.lender_name || '').toLowerCase() !== this.filters.lender_name.toLowerCase()) {
                        return false;
                    }
                }

                if (this.filters.project_id) {
                    if (String(loan.project_id) !== String(this.filters.project_id)) {
                        return false;
                    }
                }

                if (this.filters.financial_year && this.filters.financial_year !== 'All') {
                    const fyObj = this.financialYearsList.find(f => f.value === this.filters.financial_year);
                    if (fyObj) {
                        if (!loan.start_date_raw || loan.start_date_raw < fyObj.from || loan.start_date_raw > fyObj.to) {
                            return false;
                        }
                    }
                }

                if (this.filters.status) {
                    if (this.filters.status === 'Overdue') {
                        if (!loan.is_overdue) return false;
                    } else {
                        if (loan.status !== this.filters.status) return false;
                    }
                }

                return true;
            });
        },

        formatCurrency(val) {
            const num = parseFloat(val) || 0;
            return num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        get totalLoanAmount() {
            return this.filteredLoans.reduce((sum, l) => sum + (parseFloat(l.principal_amount) || 0), 0);
        },
        get totalCurrentEmi() {
            return this.filteredLoans.reduce((sum, l) => sum + (l.status === 'Active' ? (parseFloat(l.current_emi) || 0) : 0), 0);
        },
        get totalPrincipalComponent() {
            return this.filteredLoans.reduce((sum, l) => sum + (l.status === 'Active' ? (parseFloat(l.principal_component) || 0) : 0), 0);
        },
        get totalInterestComponent() {
            return this.filteredLoans.reduce((sum, l) => sum + (l.status === 'Active' ? (parseFloat(l.interest_component) || 0) : 0), 0);
        },

        getEffectivePerPage() {
            if (this.perPage === 'all') {
                return Math.max(this.filteredLoans.length, 1);
            }
            const n = parseInt(this.perPage, 10);
            return (!isNaN(n) && n > 0) ? n : 10;
        },
        getTotalPages() {
            return Math.max(1, Math.ceil(this.filteredLoans.length / this.getEffectivePerPage()));
        },
        get paginatedLoans() {
            const totalPages = this.getTotalPages();
            const safePage = Math.min(Math.max(1, this.currentPage), totalPages);
            const size = this.getEffectivePerPage();
            const start = (safePage - 1) * size;
            return this.filteredLoans.slice(start, start + size);
        },
        getPageNumbers() {
            const total = this.getTotalPages();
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

        viewModalOpen: false,
        selectedLoan: null,

        openViewModal(loan) {
            this.selectedLoan = loan;
            this.viewModalOpen = true;
        },

        closeViewModal() {
            this.viewModalOpen = false;
            this.selectedLoan = null;
        },

        companyBankAccounts: {!! json_encode($companyBankAccounts ?? []) !!},
        paymentModes: {!! json_encode($paymentModes ?? []) !!},
        errors: {},
        addModalOpen: false,
        logsModalOpen: false,
        activeLogs: [],
        activeAccountNo: '',
        addForm: {
            project_id: '',
            loan_account_no: '',
            lender_name: '',
            principal_amount: '',
            interest_rate: '',
            interest_period: 'annual',
            tenure_months: '',
            start_date: '',
            schedule_type: 'reducing_balance',
            ledger_account_id: '',
            interest_account_id: ''
        },
        toast: {
            open: false,
            message: '',
            type: 'success'
        },
        payModalOpen: false,
        activeInst: null,
        activeLoan: null,
        payForm: {
            amount: '',
            paid_date: '',
            bank_account_id: ({!! json_encode($companyBankAccounts ?? []) !!}[0]?.id) || '',
            payment_mode: ({!! json_encode($paymentModes ?? []) !!}[0]?.name) || 'Bank Transfer (NEFT / RTGS / IMPS)',
            reference_no: '',
            remarks: '',
            other_charges: 0
        },
        payoffModalOpen: false,
        activePayoffLoan: null,
        payoffErrors: {},
        payoffForm: {
            action_type: 'prepayment',
            amount: '',
            prepayment_charges: '',
            bank_account_id: ({!! json_encode($companyBankAccounts ?? []) !!}[0]?.id) || '',
            prepayment_date: '',
            reschedule_option: 'reduce_emi',
            reference_no: '',
            remarks: ''
        },
        openPayModal(installment, loan) {
            this.activeInst = installment;
            this.activeLoan = loan;
            const defaultPayMode = (this.paymentModes && this.paymentModes.length > 0) ? this.paymentModes[0].name : 'Bank Transfer (NEFT / RTGS / IMPS)';
            this.payForm = {
                amount: (parseFloat(installment.emi_amount) - parseFloat(installment.amount_paid)).toFixed(2),
                paid_date: new Date().toISOString().split('T')[0],
                bank_account_id: (this.companyBankAccounts && this.companyBankAccounts.length > 0) ? this.companyBankAccounts[0].id : '',
                payment_mode: defaultPayMode,
                reference_no: '',
                remarks: '',
                other_charges: 0
            };
            window.dispatchEvent(new CustomEvent('loan-pay-modal-state'));
            this.payModalOpen = true;
        },
        submitPayForm() {
            if (!this.activeLoan || !this.activeInst) return;
            const url = `{{ url('/loans') }}/${this.activeLoan.id}/pay-emi/${this.activeInst.id}`;
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(this.payForm)
            })
            .then(async res => {
                let data = await res.json();
                if (!res.ok) {
                    this.showToast(data.error || 'Failed to submit payment.', 'error');
                } else {
                    this.showToast('EMI Repayment Voucher posted successfully.');
                    this.payModalOpen = false;
                    setTimeout(() => { window.location.reload(); }, 1500);
                }
            })
            .catch(err => {
                console.error(err);
                this.showToast('Network error occurred.', 'error');
            });
        },
        openPayoffModal(loan, type = 'prepayment') {
            this.activePayoffLoan = loan;
            this.payoffErrors = {};
            this.payoffForm = {
                action_type: type,
                amount: type === 'foreclosure' ? parseFloat(loan.outstanding_balance).toFixed(2) : '',
                prepayment_charges: '',
                bank_account_id: (this.companyBankAccounts && this.companyBankAccounts.length > 0) ? this.companyBankAccounts[0].id : '',
                prepayment_date: new Date().toISOString().split('T')[0],
                reschedule_option: 'reduce_emi',
                reference_no: '',
                remarks: ''
            };
            this.payoffModalOpen = true;
        },
        submitPayoffForm() {
            if (!this.activePayoffLoan) return;

            this.payoffErrors = {};
            let hasError = false;

            const amount = parseFloat(this.payoffForm.amount);
            const outstanding = parseFloat(this.activePayoffLoan ? this.activePayoffLoan.outstanding_balance : 0);

            if (!this.payoffForm.amount || isNaN(amount) || amount <= 0) {
                this.payoffErrors.amount = 'Please enter a valid amount greater than ₹0.00';
                hasError = true;
            } else if (amount > outstanding + 0.01) {
                this.payoffErrors.amount = `Amount cannot exceed current outstanding balance (₹${outstanding.toLocaleString('en-IN', {minimumFractionDigits: 2})})`;
                hasError = true;
            }

            if (!this.payoffForm.prepayment_date) {
                this.payoffErrors.prepayment_date = 'Please select payment date';
                hasError = true;
            }

            if (!this.payoffForm.bank_account_id) {
                this.payoffErrors.bank_account_id = 'Please select a company bank account';
                hasError = true;
            }

            if (!this.payoffForm.reference_no || !this.payoffForm.reference_no.trim()) {
                this.payoffErrors.reference_no = 'Transaction / Cheque / UTR number is required';
                hasError = true;
            }

            if (this.payoffForm.prepayment_charges !== '' && this.payoffForm.prepayment_charges !== null && parseFloat(this.payoffForm.prepayment_charges) < 0) {
                this.payoffErrors.prepayment_charges = 'Charges cannot be negative';
                hasError = true;
            }

            if (hasError) {
                this.showToast('Please correct the highlighted form errors.', 'error');
                return;
            }

            const url = `{{ url('/loans') }}/${this.activePayoffLoan.id}/prepay`;
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(this.payoffForm)
            })
            .then(async res => {
                let data = await res.json();
                if (!res.ok) {
                    if (data.errors && typeof data.errors === 'object') {
                        for (const [k, v] of Object.entries(data.errors)) {
                            this.payoffErrors[k] = Array.isArray(v) ? v[0] : v;
                        }
                    }
                    let errMsg = data.error || data.message;
                    this.showToast(errMsg || 'Failed to submit payoff transaction.', 'error');
                } else {
                    this.showToast(this.payoffForm.action_type === 'foreclosure' ? 'Loan accounts fully foreclosed and closed.' : 'Principal prepayment processed successfully.');
                    this.payoffModalOpen = false;
                    setTimeout(() => { window.location.reload(); }, 1200);
                }
            })
            .catch(err => {
                console.error(err);
                this.showToast('Network error occurred.', 'error');
            });
        },
        openAddModal() {
            this.errors = {};
            const activeProjId = '{{ request('project_id') }}' || String(this.defaultProjectId || '');
            this.addForm = {
                project_id: activeProjId,
                loan_account_no: '',
                lender_name: '',
                principal_amount: '',
                interest_rate: '',
                interest_period: 'annual',
                tenure_months: '',
                start_date: '',
                schedule_type: 'reducing_balance',
                ledger_account_id: '',
                interest_account_id: ''
            };
            window.dispatchEvent(new CustomEvent('loan-add-modal-state'));
            this.addModalOpen = true;
        },
        interestLogsModalOpen: false,
        activeInterestLogAccount: null,
        openInterestLogsModal(accountNo = null) {
            this.activeInterestLogAccount = accountNo;
            this.interestLogsModalOpen = true;
        },
        editInterestModalOpen: false,
        editLoan: {},
        editInterestForm: {
            interest_rate: '',
            interest_period: 'annual'
        },
        openEditInterestModal(loan) {
            this.editLoan = loan;
            this.editInterestForm.interest_rate = loan.interest_rate;
            this.editInterestForm.interest_period = 'annual';
            window.dispatchEvent(new CustomEvent('loan-edit-interest-modal-state'));
            this.editInterestModalOpen = true;
        },
        submitEditInterestForm() {
            if (!this.editLoan) return;
            const url = `{{ url('/loans') }}/${this.editLoan.id}/update-interest`;
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(this.editInterestForm)
            })
            .then(async res => {
                let data = await res.json();
                if (!res.ok) {
                    this.showToast(data.message || 'Error updating interest rate.', 'error');
                } else {
                    this.showToast('Interest rate updated and unpaid schedules re-amortized successfully.');
                    this.editInterestModalOpen = false;
                    setTimeout(() => { window.location.reload(); }, 1500);
                }
            })
            .catch(err => {
                console.error(err);
                this.showToast('Network error occurred.', 'error');
            });
        },
        showLogs(logs, accountNo) {
            this.activeLogs = logs;
            this.activeAccountNo = accountNo;
            this.logsModalOpen = true;
        },
        showToast(msg, type = 'success') {
            this.toast.message = msg;
            this.toast.type = type;
            this.toast.open = true;
            setTimeout(() => { this.toast.open = false; }, 4000);
        },
        submitAddForm(e) {
            if (e) e.preventDefault();
            let clientErrors = {};
            if (!this.addForm.project_id) {
                clientErrors.project_id = ['The project field is required.'];
            }
            if (!this.addForm.loan_account_no || !String(this.addForm.loan_account_no).trim()) {
                clientErrors.loan_account_no = ['The loan account number field is required.'];
            }
            if (!this.addForm.lender_name || !String(this.addForm.lender_name).trim()) {
                clientErrors.lender_name = ['The lending bank field is required.'];
            }
            if (!this.addForm.principal_amount) {
                clientErrors.principal_amount = ['The principal amount field is required.'];
            }
            if (!this.addForm.interest_rate) {
                clientErrors.interest_rate = ['The interest rate field is required.'];
            }
            if (!this.addForm.interest_period) {
                clientErrors.interest_period = ['The interest period field is required.'];
            }
            if (!this.addForm.tenure_months) {
                clientErrors.tenure_months = ['The tenure field is required.'];
            }
            if (!this.addForm.start_date) {
                clientErrors.start_date = ['The start date field is required.'];
            }
            if (!this.addForm.schedule_type) {
                clientErrors.schedule_type = ['The schedule type field is required.'];
            }
            if (Object.keys(clientErrors).length > 0) {
                this.errors = clientErrors;
                return;
            }
            this.errors = {};

            fetch('{{ route('loans.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(this.addForm)
            })
            .then(async res => {
                let data = await res.json();
                if (!res.ok) {
                    if (data.errors) {
                        this.errors = data.errors;
                    }
                    this.showToast(data.message || 'Validation error. Please verify input data.', 'error');
                } else {
                    this.showToast('Project loan and repayment schedule created successfully.');
                    this.addModalOpen = false;
                    setTimeout(() => { window.location.reload(); }, 1500);
                }
            })
            .catch(err => {
                console.error(err);
                this.showToast('Network or server error occurred.', 'error');
            });
        }
    }
}
</script>
@include('partials.amount-words-tooltip')
</x-erp-layout>
