<x-erp-layout title="Lock In Period">
<div class="space-y-6 p-4 sm:p-6" style="font-family: 'Plus Jakarta Sans', sans-serif;"
     x-data="lockInPeriodPage({
         initialType: @js(old('lock_type', $activeLock?->lock_type ?? 'financial')),
         initialDate: @js(old('lock_from_date', optional($activeLock?->lock_from_date)->format('Y-m-d') ?? '')),
         initialReason: @js(old('reason', $activeLock?->reason ?? '')),
     })">

    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500">
        <a href="{{ route('dashboard') }}" class="hover:text-[#a38c29] transition flex items-center gap-1">
            <svg class="w-4 h-4 text-[#a38c29]" fill="currentColor" viewBox="0 0 20 20"><path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/></svg>
            <span>Home</span>
        </a>
        <span>/</span>
        <span>Settings</span>
        <span>/</span>
        <span class="text-slate-800 font-bold">Lock In Period</span>
    </nav>

    <!-- Header Banner -->
    <div class="bg-white rounded-2xl shadow-xs border border-slate-200 p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-[#a38c29]/15 border border-[#a38c29]/30 text-[#a38c29] flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-black text-slate-900">Lock In Period</h1>
                <p class="text-xs text-slate-500 font-medium mt-0.5">Set a lock-in period to prevent any changes to financial data on or before the selected date (enforced even for Super Admin; requires Super Admin approval to unlock).</p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            @if($activeLock)
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Lock Active (Up to {{ $activeLock->lock_from_date->format('d-m-Y') }})
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                    <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                    Unlocked
                </span>
            @endif
        </div>
    </div>

    @if (isset($errors) && $errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 text-xs">
            <p class="font-bold mb-1">Please fix the following issues:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Main Configuration + About Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Lock In Period Configuration -->
        <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-[#a38c29]/15 text-[#a38c29] flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                    <h2 class="text-sm font-black text-slate-900">Lock In Period Configuration</h2>
                </div>
                <span class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-600">
                    Super Admin Control
                </span>
            </div>

            @if(!$canConfigureLock)
                <div class="mt-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-start gap-2.5">
                    <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <span>Only <strong>Super Admin</strong> can configure or enable the Lock In Period. You can inspect the current lock status below and submit an unlock request if needed.</span>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.lock-in-period.enable') }}" class="mt-5 space-y-5">
                @csrf

                <!-- Lock In Type -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                    <label class="sm:col-span-4 text-xs font-bold text-slate-700 pt-1">Lock In Type</label>
                    <div class="sm:col-span-8 space-y-2">
                        <div class="flex flex-wrap items-center gap-6">
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-800 cursor-pointer">
                                <input type="radio" name="lock_type" value="financial" x-model="lockType" {{ !$canConfigureLock ? 'disabled' : '' }} class="accent-[#a38c29]">
                                <span>Financial Lock</span>
                            </label>
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-800 cursor-pointer">
                                <input type="radio" name="lock_type" value="all" x-model="lockType" {{ !$canConfigureLock ? 'disabled' : '' }} class="accent-[#a38c29]">
                                <span>All Transactions Lock</span>
                            </label>
                        </div>
                        <p class="text-[11px] text-slate-500" x-text="lockType === 'financial'
                            ? 'Financial Lock will restrict changes in vouchers, payments, receipts, expenses, RA bills, petty cash and ledger entries before Lock From Date.'
                            : 'All Transactions Lock restricts all financial vouchers, payments, receipts, bank transactions, sales, bookings, and Chart of Accounts changes before Lock From Date.'"></p>
                    </div>
                </div>

                <!-- Lock From Date -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                    <label for="lock_from_date" class="sm:col-span-4 text-xs font-bold text-slate-700 pt-2">Lock From Date</label>
                    <div class="sm:col-span-8 space-y-1.5">
                        <input id="lock_from_date" type="date" name="lock_from_date" x-model="lockDate" required {{ !$canConfigureLock ? 'disabled' : '' }}
                               class="w-full sm:w-64 px-3 py-2 text-xs font-semibold text-slate-800 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 disabled:bg-slate-50 disabled:text-slate-500">
                        <p class="text-[11px] text-slate-500">Select the cutoff date. Any entry dated on or before this date will be locked.</p>
                    </div>
                </div>

                <!-- Reason (Optional) -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                    <label for="reason" class="sm:col-span-4 text-xs font-bold text-slate-700 pt-2">Reason (Optional)</label>
                    <div class="sm:col-span-8 space-y-1.5">
                        <textarea id="reason" name="reason" rows="3" x-model="reason" {{ !$canConfigureLock ? 'disabled' : '' }}
                                  placeholder="e.g., Year closing for FY 2025-26"
                                  class="w-full px-3 py-2 text-xs text-slate-800 bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 disabled:bg-slate-50 disabled:text-slate-500"></textarea>
                        <p class="text-[11px] text-slate-500">Enter reason for lock (optional).</p>
                    </div>
                </div>

                <!-- Action Buttons -->
                @if($canConfigureLock)
                    <div class="pt-2 flex flex-wrap items-center gap-3">
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-extrabold uppercase tracking-wider shadow-sm transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            <span>{{ $activeLock ? 'Update & Enable Lock' : 'Enable Lock' }}</span>
                        </button>
                        <button type="button" @click="resetForm()"
                                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold border border-slate-200 transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Reset</span>
                        </button>
                    </div>
                @endif
            </form>
        </div>

        <!-- About Lock In Period -->
        <div class="lg:col-span-5 bg-amber-50/40 rounded-2xl shadow-xs border border-amber-200/70 p-6 flex flex-col justify-between gap-4">
            <div class="space-y-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-[#2a2415] text-[#f3e5ab] flex items-center justify-center text-xs font-black">i</div>
                    <h2 class="text-sm font-black text-slate-900">About Lock In Period</h2>
                </div>
                <p class="text-xs font-semibold text-slate-700">Once enabled, no changes (create, edit, or delete) can be made before the Lock From Date to:</p>
                <ul class="space-y-2.5 text-xs text-slate-700 font-medium">
                    <li class="flex items-center gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] font-black shrink-0">&#10003;</span>
                        <span>Vouchers (Journal, Payment, Receipt)</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] font-black shrink-0">&#10003;</span>
                        <span>Sales &amp; Receipts (and Bookings under All Lock)</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] font-black shrink-0">&#10003;</span>
                        <span>Bank, Petty Cash, RA Bills &amp; Site Expenses</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[10px] font-black shrink-0">&#10003;</span>
                        <span>Reports &amp; Account Heads (for the locked period)</span>
                    </li>
                </ul>
            </div>

            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-amber-500 text-white flex items-center justify-center text-[11px] font-black shrink-0">!</span>
                <span>This lock applies across <strong>all accounts including Super Admin</strong>. To make historical changes, an unlock must be approved by <strong>Super Admin</strong>.</span>
            </div>
        </div>
    </div>

    <!-- Current Lock Status & How It Works -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Current Lock Status -->
        <div class="lg:col-span-6 bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h2 class="text-sm font-black text-slate-900">Current Lock Status</h2>
            </div>

            @if($activeLock)
                <div class="rounded-xl bg-emerald-50/80 border border-emerald-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-black shrink-0 mt-0.5">&#10003;</span>
                        <div class="space-y-1 text-xs">
                            <p class="font-black text-emerald-900 text-sm">Lock is Currently Enabled</p>
                            <p class="text-slate-700"><span class="font-semibold">Lock Type:</span> {{ $activeLock->lock_type === 'all' ? 'All Transactions Lock' : 'Financial Lock' }}</p>
                            <p class="text-slate-700"><span class="font-semibold">Locked From:</span> {{ $activeLock->lock_from_date->format('d-m-Y') }}</p>
                            @if($activeLock->reason)
                                <p class="text-slate-700"><span class="font-semibold">Reason:</span> {{ $activeLock->reason }}</p>
                            @endif
                            <p class="text-[11px] text-slate-500">
                                Enabled by {{ $activeLock->lockedByUser?->name ?? 'System' }} on {{ optional($activeLock->locked_at)->format('d-m-Y h:i A') }}
                            </p>
                        </div>
                    </div>

                    <div class="shrink-0">
                        @if($isSuperAdmin)
                            <button type="button" @click="openDisableModal = true"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                                <span>Disable Lock</span>
                            </button>
                        @else
                            <button type="button" @click="openRequestModal = true"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 text-xs font-bold transition cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                                <span>Request Unlock</span>
                            </button>
                        @endif
                    </div>
                </div>
            @else
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-xs text-slate-600 flex items-center gap-3">
                    <div class="w-7 h-7 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                    </div>
                    <div>
                        <p class="font-bold text-slate-800">No Active Lock In Period</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">All financial periods are currently open for recording and editing.</p>
                    </div>
                </div>
            @endif
        </div>

        <!-- How It Works? -->
        <div class="lg:col-span-6 bg-white rounded-2xl shadow-xs border border-slate-200 p-6">
            <div class="flex items-center gap-2.5 mb-4">
                <div class="w-8 h-8 rounded-lg bg-[#a38c29]/15 text-[#a38c29] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <h2 class="text-sm font-black text-slate-900">How It Works?</h2>
            </div>
            <ol class="space-y-2.5 text-xs text-slate-700">
                <li class="flex items-start gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-[#a38c29] text-white flex items-center justify-center text-[10px] font-black shrink-0">1</span>
                    <span>Set the <strong>Lock From Date</strong>, choose Lock In Type, and provide a reason.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-[#a38c29] text-white flex items-center justify-center text-[10px] font-black shrink-0">2</span>
                    <span>Click on <strong>Enable Lock</strong> (Super Admin only) to lock the period across the ERP.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-[#a38c29] text-white flex items-center justify-center text-[10px] font-black shrink-0">3</span>
                    <span>System restricts changes to financial data before the selected date <strong>even for Super Admin</strong>.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-[#a38c29] text-white flex items-center justify-center text-[10px] font-black shrink-0">4</span>
                    <span>Unlocking requires <strong>Super Admin approval</strong> (via Unlock Request approval or direct Super Admin confirmation).</span>
                </li>
            </ol>
        </div>
    </div>

    <!-- Pending Unlock Approval Queue -->
    <div class="bg-white rounded-2xl shadow-xs border border-slate-200 overflow-hidden">
        <div class="p-5 flex items-center justify-between gap-4 border-b border-slate-100">
            <div>
                <h2 class="text-sm font-black text-slate-900">Unlock Approval Requests (Super Admin Approval Queue)</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">All requests to unlock an active Lock In Period require explicit Super Admin approval.</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $pendingRequests->count() ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                {{ $pendingRequests->count() }} Pending
            </span>
        </div>

        @if($pendingRequests->isEmpty())
            <div class="py-8 text-center text-xs text-slate-400 italic">No pending unlock requests right now.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider">
                        <tr>
                            <th class="px-4 py-3.5 erp-table-header">Requested By</th>
                            <th class="px-4 py-3.5 erp-table-header">Lock Period</th>
                            <th class="px-4 py-3.5 erp-table-header">Unlock Reason</th>
                            <th class="px-4 py-3.5 erp-table-header">Requested At</th>
                            <th class="px-4 py-3.5 erp-table-header text-right">Approval</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($pendingRequests as $req)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-bold text-slate-900">{{ $req->requester?->name ?? 'User #' . $req->requested_by }}</td>
                                <td class="px-4 py-3 text-slate-700 font-semibold">
                                    {{ $req->lockInPeriod?->lock_type === 'all' ? 'All Transactions' : 'Financial' }}
                                    (Before {{ optional($req->lockInPeriod?->lock_from_date)->format('d-m-Y') }})
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $req->request_reason }}</td>
                                <td class="px-4 py-3 font-mono text-slate-500">{{ optional($req->created_at)->format('d-m-Y h:i A') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if($isSuperAdmin)
                                        <div class="inline-flex items-center gap-2">
                                            <button type="button"
                                                    @click="openApproveModal({{ $req->id }}, @js($req->requester?->name ?? 'User'), @js($req->request_reason))"
                                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition cursor-pointer">
                                                Approve &amp; Unlock
                                            </button>
                                            <button type="button"
                                                    @click="openRejectModal({{ $req->id }}, @js($req->requester?->name ?? 'User'), @js($req->request_reason))"
                                                    class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[11px] transition cursor-pointer">
                                                Reject
                                            </button>
                                        </div>
                                    @else
                                        <span class="inline-flex px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 font-bold text-[10px]">
                                            Awaiting Super Admin
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Lock & Unlock Audit History -->
    <div class="bg-white rounded-2xl shadow-xs border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-black text-slate-900">Lock In Period Audit History</h2>
            <span class="text-[11px] font-bold text-slate-500">{{ $history->count() }} Record(s)</span>
        </div>
        @if($history->isEmpty())
            <div class="py-8 text-center text-xs text-slate-400 italic">No lock-in periods have been configured yet.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider">
                        <tr>
                            <th class="px-4 py-3.5 erp-table-header w-12 text-center">#</th>
                            <th class="px-4 py-3.5 erp-table-header">Type</th>
                            <th class="px-4 py-3.5 erp-table-header">Locked Up To</th>
                            <th class="px-4 py-3.5 erp-table-header">Reason</th>
                            <th class="px-4 py-3.5 erp-table-header">Locked By</th>
                            <th class="px-4 py-3.5 erp-table-header text-center">Status</th>
                            <th class="px-4 py-3.5 erp-table-header">Unlocked By (Approval)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($history as $idx => $item)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 text-center text-slate-400 font-bold">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3 font-bold text-slate-900">{{ $item->lock_type === 'all' ? 'All Transactions' : 'Financial Lock' }}</td>
                                <td class="px-4 py-3 font-mono font-bold text-slate-900">{{ $item->lock_from_date->format('d-m-Y') }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $item->reason ?: '—' }}</td>
                                <td class="px-4 py-3 text-slate-700">
                                    <div class="font-semibold">{{ $item->lockedByUser?->name ?? '—' }}</div>
                                    <div class="text-[10px] font-mono text-slate-400">{{ optional($item->locked_at)->format('d-m-Y h:i A') }}</div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if($item->is_active)
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[10px]">Active</span>
                                    @else
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200 font-bold text-[10px]">Unlocked</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-700">
                                    @if($item->unlocked_at)
                                        <div class="font-semibold">{{ $item->unlockedByUser?->name ?? '—' }}</div>
                                        <div class="text-[10px] font-mono text-slate-400">{{ $item->unlocked_at->format('d-m-Y h:i A') }}{{ $item->unlock_reason ? ' — ' . $item->unlock_reason : '' }}</div>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Super Admin Direct Disable Modal -->
    @if($isSuperAdmin && $activeLock)
        <div x-show="openDisableModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.outside="openDisableModal = false" class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-md w-full p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-black text-slate-900">Super Admin Unlock Approval</h3>
                    <button type="button" @click="openDisableModal = false" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
                </div>
                <p class="text-xs text-slate-600">
                    Confirm Super Admin approval to disable the active lock before <strong>{{ $activeLock->lock_from_date->format('d-m-Y') }}</strong>. This action is audited.
                </p>
                <form method="POST" action="{{ route('admin.lock-in-period.disable') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Unlock Approval Reason <span class="text-rose-500">*</span></label>
                        <textarea name="unlock_reason" rows="3" required minlength="3" placeholder="Reason for approving unlock..."
                                  class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:ring-2 focus:ring-rose-500 focus:border-rose-500"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="openDisableModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">Approve &amp; Disable Lock</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Request Unlock Modal (Non-Super Admin) -->
    @if(!$isSuperAdmin && $activeLock)
        <div x-show="openRequestModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.outside="openRequestModal = false" class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-md w-full p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-black text-slate-900">Request Unlock Approval</h3>
                    <button type="button" @click="openRequestModal = false" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
                </div>
                <p class="text-xs text-slate-600">
                    Submit a request to <strong>Super Admin</strong> to unlock transactions before <strong>{{ $activeLock->lock_from_date->format('d-m-Y') }}</strong>.
                </p>
                <form method="POST" action="{{ route('admin.lock-in-period.request-unlock') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Reason for Unlock <span class="text-rose-500">*</span></label>
                        <textarea name="request_reason" rows="3" required minlength="3" placeholder="Explain what adjustment is needed..."
                                  class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="openRequestModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold">Submit for Super Admin Approval</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Approve / Reject Pending Unlock Modal (Super Admin) -->
    @if($isSuperAdmin)
        <div x-show="reviewModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.outside="reviewModalOpen = false" class="bg-white rounded-2xl shadow-xl border border-slate-200 max-w-md w-full p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-black text-slate-900" x-text="reviewMode === 'approve' ? 'Approve Unlock Request' : 'Reject Unlock Request'"></h3>
                    <button type="button" @click="reviewModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
                </div>
                <div class="text-xs text-slate-600 space-y-1 bg-slate-50 p-3 rounded-xl border border-slate-200">
                    <p><span class="font-bold">Requester:</span> <span x-text="reviewRequester"></span></p>
                    <p><span class="font-bold">Request Reason:</span> <span x-text="reviewReason"></span></p>
                </div>
                <form method="POST" :action="reviewActionUrl" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Super Admin Remarks <span x-show="reviewMode === 'reject'" class="text-rose-500">*</span>
                        </label>
                        <textarea name="review_remarks" rows="3" :required="reviewMode === 'reject'"
                                  placeholder="Enter approval/rejection notes..."
                                  class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="reviewModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">Cancel</button>
                        <button type="submit"
                                :class="reviewMode === 'approve' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'"
                                class="px-4 py-2 rounded-xl text-white text-xs font-bold"
                                x-text="reviewMode === 'approve' ? 'Confirm Approve & Unlock' : 'Confirm Reject'"></button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

<script>
function lockInPeriodPage(config) {
    return {
        lockType: config.initialType || 'financial',
        lockDate: config.initialDate || '',
        reason: config.initialReason || '',
        openDisableModal: false,
        openRequestModal: false,
        reviewModalOpen: false,
        reviewMode: 'approve',
        reviewRequester: '',
        reviewReason: '',
        reviewActionUrl: '',

        resetForm() {
            this.lockType = 'financial';
            this.lockDate = '';
            this.reason = '';
        },

        openApproveModal(id, requester, reason) {
            this.reviewMode = 'approve';
            this.reviewRequester = requester;
            this.reviewReason = reason;
            this.reviewActionUrl = @js(url('/admin/lock-in-period/unlock-requests')) + '/' + id + '/approve';
            this.reviewModalOpen = true;
        },

        openRejectModal(id, requester, reason) {
            this.reviewMode = 'reject';
            this.reviewRequester = requester;
            this.reviewReason = reason;
            this.reviewActionUrl = @js(url('/admin/lock-in-period/unlock-requests')) + '/' + id + '/reject';
            this.reviewModalOpen = true;
        }
    };
}
</script>
</x-erp-layout>
