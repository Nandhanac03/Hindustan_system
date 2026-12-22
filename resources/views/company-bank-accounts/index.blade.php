<x-erp-layout title="Company Bank Account Master" headerTitle="Company Bank Master Directory">

<div class="max-w-[1800px] mx-auto space-y-6" x-data="companyBankApp()">

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="p-4 rounded-xl bg-[#a38c29]/10 border border-[#a38c29]/30 text-[#6b5d1c] text-xs font-bold uppercase tracking-wide flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-[#a38c29] hover:opacity-75">✕</button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold uppercase tracking-wide flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-rose-600 hover:opacity-75">✕</button>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold uppercase tracking-wide">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Summary Executive KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Card 1: Total Liquid Balance (Gold) --}}
        <div class="bg-white rounded-lg border border-gray-200 border-l-4 border-l-[#a38c29] p-4 shadow-sm transition-all duration-300 hover:shadow-md hover:-translate-y-1 hover:border-[#a38c29]/50">
            <p class="text-[11px] font-bold text-[#a38c29] uppercase tracking-wider mb-1">Total Company Liquidity</p>
            <h4 data-amt-words="{{ (float)($totalBalance ?? 0) }}"
                class="text-[22px] font-bold text-[#8a7522] m-0 inline-block cursor-help">₹ {{ number_format($totalBalance ?? 0, 2) }}</h4>
            <p class="text-[10px] text-gray-500 mt-1">Combined balance across active accounts</p>
        </div>

        {{-- Card 2: Total Accounts (Green) --}}
        <div class="bg-white rounded-lg border border-gray-200 border-l-4 border-l-[#10b981] p-4 shadow-sm transition-all duration-300 hover:shadow-md hover:-translate-y-1 hover:border-[#10b981]/30">
            <p class="text-[11px] font-bold text-[#10b981] uppercase tracking-wider mb-1">Company Bank Accounts</p>
            <h4 class="text-[22px] font-bold text-[#10b981] m-0">{{ $totalAccounts ?? 0 }}</h4>
            <p class="text-[10px] text-gray-500 mt-1">{{ $activeAccounts ?? 0 }} Active / {{ ($totalAccounts ?? 0) - ($activeAccounts ?? 0) }} Inactive</p>
        </div>

        {{-- Card 3: Default Primary Account (Slate) --}}
        <div class="bg-white rounded-lg border border-gray-200 border-l-4 border-l-gray-700 p-4 shadow-sm transition-all duration-300 hover:shadow-md hover:-translate-y-1 hover:border-gray-300">
            <p class="text-[11px] font-bold text-gray-700 uppercase tracking-wider mb-1">Primary Operating Bank</p>
            @if(isset($defaultAccount) && $defaultAccount)
                <h4 class="text-[18px] font-bold text-gray-800 m-0 truncate" title="{{ $defaultAccount->bank_name }}">
                    {{ $defaultAccount->bank_name }}
                </h4>
                <p class="text-[10px] font-mono text-gray-500 mt-1 truncate">
                    {{ $defaultAccount->account_number ? 'A/C: ' . $defaultAccount->account_number : 'IFSC: ' . $defaultAccount->ifsc_code }}
                </p>
            @else
                <h4 class="text-[18px] font-bold text-amber-600 m-0">Not Set</h4>
                <p class="text-[10px] text-gray-500 mt-1">Mark an account as default</p>
            @endif
        </div>

        {{-- Card 4: Total Opening Balance / Initial Capital (Indigo/Gold) --}}
        <div class="bg-white rounded-lg border border-gray-200 border-l-4 border-l-[#a38c29] p-4 shadow-sm transition-all duration-300 hover:shadow-md hover:-translate-y-1 hover:border-[#a38c29]/30">
            <p class="text-[11px] font-bold text-[#a38c29] uppercase tracking-wider mb-1">Total Opening Capital</p>
            <h4 data-amt-words="{{ (float)($totalOpeningBalance ?? 0) }}"
                class="text-[22px] font-bold text-[#8a7522] m-0 inline-block cursor-help">₹ {{ number_format($totalOpeningBalance ?? 0, 2) }}</h4>
            <p class="text-[10px] text-gray-500 mt-1">Initial Registered Deposit</p>
        </div>
    </div>

    {{-- Top Action Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-2">
        <div>
            <h1 class="text-lg font-extrabold text-slate-900 tracking-tight uppercase">Company Bank Account Master</h1>
            <p class="text-xs text-slate-500 mt-0.5">Directory of all corporate bank accounts, account numbers, IFSC codes, SWIFT/MICR, and balances.</p>
        </div>

        <div>
            <button @click="openAddModal()" class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white rounded-xl text-xs font-black uppercase tracking-wider transition shadow-md shadow-[#a38c29]/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                <span>Add Bank Account</span>
            </button>
        </div>
    </div>

    {{-- Company Bank Accounts Table Card --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col">
        <style>
            #company-banks-table thead th {
                border-color: #8a7522 !important;
            }
            #company-banks-tbody tr:nth-child(even) {
                background-color: #F6F3E9 !important;
            }
            #company-banks-tbody tr:hover {
                background-color: #ebe5d0 !important;
            }
        </style>
        <div class="overflow-x-auto custom-scrollbar">
            <table id="company-banks-table" class="w-full text-xs text-left">
                <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider sticky top-0 z-10">
                    <tr class="erp-table-header border-b border-slate-700 text-left">
                        <th class="px-3 py-3.5 erp-table-header border-r border-slate-600 text-center w-12 whitespace-nowrap">SL NO</th>
                        <th class="px-4 py-3.5 erp-table-header border-r border-slate-600 text-left whitespace-nowrap">BANK & ACCOUNT NAME</th>
                        <th class="px-4 py-3.5 erp-table-header border-r border-slate-600 text-left whitespace-nowrap">ACCOUNT NO & TYPE</th>
                        <th class="px-4 py-3.5 erp-table-header border-r border-slate-600 text-left whitespace-nowrap">IFSC & BRANCH</th>
                        <th class="px-4 py-3.5 erp-table-header border-r border-slate-600 text-right whitespace-nowrap">CURRENT BALANCE</th>
                        <th class="px-4 py-3.5 erp-table-header border-r border-slate-600 text-center whitespace-nowrap">STATUS</th>
                        <th class="px-4 py-3.5 erp-table-header text-right whitespace-nowrap">ACTIONS</th>
                    </tr>
                </thead>
                <tbody id="company-banks-tbody" class="divide-y divide-[#EAE3CD] text-center">
                    @forelse($accounts as $index => $account)
                        <tr class="hover:bg-[#ebe5d0] transition-colors text-xs font-semibold text-slate-700">
                            <td class="px-3 py-3.5 border font-bold text-slate-400 text-center">{{ $index + 1 }}</td>
                            <td class="px-4 py-3.5 border text-left">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#a38c29] to-[#75631c] flex items-center justify-center text-xs font-bold text-white flex-shrink-0 shadow-sm border border-[#8a7522]">
                                        {{ substr(trim($account->bank_name), 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-extrabold text-slate-900 block text-sm leading-tight">{{ $account->bank_name }}</span>
                                            @if($account->is_default)
                                                <span class="px-1.5 py-0.5 bg-[#a38c29]/15 text-[#a38c29] text-[9px] font-black rounded border border-[#a38c29]/40 uppercase tracking-wider flex items-center gap-0.5">
                                                    ★ PRIMARY
                                                </span>
                                            @endif
                                        </div>
                                        <span class="text-[10px] text-slate-500 font-semibold block mt-0.5">
                                            {{ $account->account_name ?: 'Hindustan System Corporate Account' }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 border text-left">
                                <div class="font-mono text-slate-800 font-bold text-xs">
                                    {{ $account->account_number ?: 'N/A' }}
                                </div>
                                <div class="mt-0.5">
                                    <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200">
                                        {{ $account->account_type ?? 'Current' }} A/C
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 border text-left">
                                <div class="font-mono text-[#a38c29] font-bold uppercase text-xs">
                                    {{ $account->ifsc_code }}
                                </div>
                                <div class="text-[10px] text-slate-500 font-medium truncate max-w-[180px]">
                                    {{ $account->branch_name ?: 'Main Branch' }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 border text-right">
                                <span data-amt-words="{{ (float) ($account->current_balance ?? 0) }}"
                                      class="font-bold text-slate-900 text-sm inline-block cursor-help">
                                    ₹{{ number_format((float) ($account->current_balance ?? 0), 2) }}
                                </span>
                                <br>
                                <span data-amt-words="{{ (float) ($account->opening_balance ?? 0) }}"
                                      class="text-[9px] text-slate-400 font-medium inline-block cursor-help">
                                    Opening: ₹{{ number_format((float) ($account->opening_balance ?? 0), 2) }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 border text-center">
                                <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full border font-extrabold text-[10px] {{ strtolower($account->status) === 'active' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' }}">
                                    {{ ucfirst(strtolower($account->status)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 border text-right pr-4">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button @click="openViewModal({{ json_encode($account) }})" class="p-2 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29]/20 text-[#a38c29] hover:text-[#8a7522] transition inline-flex items-center justify-center shadow-sm" title="View Details">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                    <button @click="openEditModal({{ json_encode($account) }})" class="p-2 rounded-lg bg-[#09876B]/10 hover:bg-[#09876B]/20 text-[#09876B] hover:text-[#076852] transition inline-flex items-center justify-center shadow-sm" title="Edit Bank Account">
                                        <svg class="w-4 h-4 text-[#09876B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400 italic">No company bank records found. Click 'Add Bank Account' to configure corporate banking details.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Company Bank Add Modal --}}
    <div x-show="addModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" style="display: none;" x-transition.opacity>
        <div class="w-full max-w-2xl bg-slate-900 rounded-2xl shadow-2xl overflow-hidden flex flex-col" @click.away="addModalOpen = false">
            {{-- Modal Header: Add Unit Style --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-5 flex-shrink-0">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-semibold uppercase tracking-widest mb-1">Bank Accounts Master</p>
                        <h2 class="text-base sm:text-lg font-extrabold text-white uppercase tracking-wider">Add Company Bank Account</h2>
                    </div>
                    <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-white transition cursor-pointer bg-transparent border-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <div class="p-6 bg-white">
                <form action="{{ route('company-bank-accounts.store') }}" method="POST" @submit="submitAddBank($event)" novalidate class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        {{-- Bank Name --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Bank Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="bank_name" x-model="addForm.bank_name" required placeholder="e.g. HDFC Bank, ICICI Bank, SBI"
                                   :class="errors.bank_name ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 bg-slate-50'"
                                   class="w-full px-3.5 py-2.5 border focus:bg-white focus:ring-2 focus:ring-[#a38c29]/30 focus:border-[#a38c29] rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition-all">
                            <template x-if="errors.bank_name"><p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors.bank_name) ? errors.bank_name[0] : errors.bank_name"></p></template>
                        </div>

                        {{-- Account Holder Name --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Account Holder Name</label>
                            <input type="text" name="account_name" x-model="addForm.account_name" placeholder="e.g. Hindustan Real Estate Pvt Ltd"
                                   class="w-full px-3.5 py-2.5 border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/30 focus:border-[#a38c29] rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition-all">
                        </div>

                        {{-- Account Number --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Account Number</label>
                            <input type="text" name="account_number" x-model="addForm.account_number" placeholder="e.g. 50200012345678"
                                   class="w-full px-3.5 py-2.5 border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/30 focus:border-[#a38c29] rounded-xl text-xs font-mono font-bold text-slate-800 focus:outline-none transition-all">
                        </div>

                        {{-- Account Type --}}
                        <div x-data="{
                                open: false,
                                popStyle: '',
                                options: [
                                    { value: 'Current', label: 'Current Account' },
                                    { value: 'Savings', label: 'Savings Account' },
                                    { value: 'Overdraft', label: 'Overdraft / OD Account' },
                                    { value: 'Escrow', label: 'Escrow Account' },
                                    { value: 'CC', label: 'Cash Credit (CC)' }
                                ],
                                toggle() {
                                    this.open = !this.open;
                                    if (this.open) this.updatePos();
                                },
                                updatePos() {
                                    const rect = this.$refs.addAcctTypeTrigger.getBoundingClientRect();
                                    const spaceBelow = window.innerHeight - rect.bottom - 12;
                                    const flipAbove = spaceBelow < 160;
                                    this.popStyle = flipAbove
                                        ? `position: fixed; top: ${rect.top - 4}px; left: ${rect.left}px; width: ${rect.width}px; transform: translateY(-100%); margin-top: 0; z-index: 9999;`
                                        : `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; width: ${rect.width}px; margin-top: 0; z-index: 9999;`;
                                },
                                getLabel() {
                                    const found = this.options.find(o => o.value === addForm.account_type);
                                    return found ? found.label : 'Current Account';
                                },
                                choose(val) {
                                    addForm.account_type = val;
                                    this.open = false;
                                }
                             }"
                             @click.outside="open = false"
                             @company-bank-modal-state.window="open = false"
                             @keydown.escape.window="open = false">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Account Type <span class="text-rose-500">*</span></label>
                            <input type="hidden" name="account_type" :value="addForm.account_type">
                            <button type="button"
                                    x-ref="addAcctTypeTrigger"
                                    @click="toggle()"
                                    class="erp-dropdown-trigger w-full"
                                    :class="open ? 'active' : ''">
                                <span class="truncate text-xs font-bold text-slate-800" x-text="getLabel()">Current Account</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29] shrink-0 ml-2" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" x-cloak :style="popStyle" class="erp-dropdown-popover" style="display: none;">
                                <div class="overflow-y-auto divide-y divide-slate-100">
                                    <template x-for="opt in options" :key="opt.value">
                                        <div @click="choose(opt.value)"
                                             class="erp-dropdown-option"
                                             :class="addForm.account_type === opt.value ? 'selected' : ''">
                                            <span class="truncate" x-text="opt.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- IFSC Code --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">IFSC Code <span class="text-rose-500">*</span></label>
                            <input type="text" name="ifsc_code" x-model="addForm.ifsc_code" required placeholder="e.g. HDFC0001234"
                                   :class="errors.ifsc_code ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 bg-slate-50'"
                                   class="w-full px-3.5 py-2.5 border focus:bg-white focus:ring-2 focus:ring-[#a38c29]/30 focus:border-[#a38c29] rounded-xl text-xs font-mono font-bold text-slate-800 focus:outline-none transition-all uppercase">
                            <template x-if="errors.ifsc_code"><p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors.ifsc_code) ? errors.ifsc_code[0] : errors.ifsc_code"></p></template>
                        </div>

                        {{-- Branch Name --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Branch Name</label>
                            <input type="text" name="branch_name" x-model="addForm.branch_name" placeholder="e.g. MG Road Branch, Bangalore"
                                   class="w-full px-3.5 py-2.5 border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/30 focus:border-[#a38c29] rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition-all">
                        </div>

                        {{-- UPI ID --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Company UPI ID / VPA</label>
                            <input type="text" name="upi_id" x-model="addForm.upi_id" placeholder="e.g. company@okhdfcbank"
                                   class="w-full px-3.5 py-2.5 border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/30 focus:border-[#a38c29] rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition-all">
                        </div>

                        {{-- Opening Balance --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Opening Balance (₹)</label>
                            <input type="number" step="0.01" min="0" name="opening_balance" x-model="addForm.opening_balance" placeholder="0.00"
                                   class="w-full px-3.5 py-2.5 border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/30 focus:border-[#a38c29] rounded-xl text-xs font-mono font-bold text-slate-800 focus:outline-none transition-all">
                        </div>

                        {{-- Status --}}
                        <div x-data="{
                                open: false,
                                popStyle: '',
                                options: [
                                    { value: 'active', label: 'Active' },
                                    { value: 'inactive', label: 'Inactive' }
                                ],
                                toggle() {
                                    this.open = !this.open;
                                    if (this.open) this.updatePos();
                                },
                                updatePos() {
                                    const rect = this.$refs.addBankStatusTrigger.getBoundingClientRect();
                                    const spaceBelow = window.innerHeight - rect.bottom - 12;
                                    const flipAbove = spaceBelow < 100;
                                    this.popStyle = flipAbove
                                        ? `position: fixed; top: ${rect.top - 4}px; left: ${rect.left}px; width: ${rect.width}px; transform: translateY(-100%); margin-top: 0; z-index: 9999;`
                                        : `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; width: ${rect.width}px; margin-top: 0; z-index: 9999;`;
                                },
                                getLabel() {
                                    const found = this.options.find(o => o.value === addForm.status);
                                    return found ? found.label : 'Active';
                                },
                                choose(val) {
                                    addForm.status = val;
                                    this.open = false;
                                }
                             }"
                             @click.outside="open = false"
                             @company-bank-modal-state.window="open = false"
                             @keydown.escape.window="open = false">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status <span class="text-rose-500">*</span></label>
                            <input type="hidden" name="status" :value="addForm.status">
                            <button type="button"
                                    x-ref="addBankStatusTrigger"
                                    @click="toggle()"
                                    class="erp-dropdown-trigger w-full"
                                    :class="open ? 'active' : ''">
                                <span class="truncate text-xs font-bold text-slate-800" x-text="getLabel()">Active</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29] shrink-0 ml-2" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" x-cloak :style="popStyle" class="erp-dropdown-popover" style="display: none;">
                                <div class="overflow-y-auto divide-y divide-slate-100">
                                    <template x-for="opt in options" :key="opt.value">
                                        <div @click="choose(opt.value)"
                                             class="erp-dropdown-option"
                                             :class="addForm.status === opt.value ? 'selected' : ''">
                                            <span class="truncate" x-text="opt.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- Is Default / Primary --}}
                        <div class="flex items-center gap-2 pt-6">
                            <input type="checkbox" id="add_is_default" name="is_default" value="1" x-model="addForm.is_default"
                                   class="w-4 h-4 text-[#a38c29] focus:ring-[#a38c29] border-slate-300 rounded cursor-pointer">
                            <label for="add_is_default" class="text-xs font-bold text-slate-700 cursor-pointer select-none">Set as Primary / Default Account</label>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button type="button" @click="addModalOpen = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 rounded-lg transition uppercase tracking-wide cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-bold rounded-lg transition shadow-lg shadow-[#a38c29]/30 uppercase tracking-wide cursor-pointer">Save Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Company Bank Edit Modal --}}
    <div x-show="editModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" style="display: none;" x-transition.opacity>
        <div class="w-full max-w-2xl bg-slate-900 rounded-2xl shadow-2xl overflow-hidden flex flex-col" @click.away="editModalOpen = false">
            {{-- Modal Header: Add Unit Style --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-5 flex-shrink-0">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-semibold uppercase tracking-widest mb-1">Bank Accounts Master</p>
                        <h2 class="text-base sm:text-lg font-extrabold text-white uppercase tracking-wider">Edit Company Bank Account</h2>
                    </div>
                    <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-white transition cursor-pointer bg-transparent border-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <div class="p-6 bg-white">
                <form :action="editForm.action" method="POST" @submit="submitEditBank($event)" novalidate class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        {{-- Bank Name --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Bank Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="bank_name" x-model="editForm.bank_name" required
                                   :class="errors.edit_bank_name ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 bg-slate-50'"
                                   class="w-full px-3.5 py-2.5 border focus:bg-white focus:ring-2 focus:ring-[#a38c29]/30 focus:border-[#a38c29] rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition-all">
                            <template x-if="errors.edit_bank_name"><p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors.edit_bank_name) ? errors.edit_bank_name[0] : errors.edit_bank_name"></p></template>
                        </div>

                        {{-- Account Holder Name --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Account Holder Name</label>
                            <input type="text" name="account_name" x-model="editForm.account_name"
                                   class="w-full px-3.5 py-2.5 border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/30 focus:border-[#a38c29] rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition-all">
                        </div>

                        {{-- Account Number --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Account Number</label>
                            <input type="text" name="account_number" x-model="editForm.account_number"
                                   class="w-full px-3.5 py-2.5 border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/30 focus:border-[#a38c29] rounded-xl text-xs font-mono font-bold text-slate-800 focus:outline-none transition-all">
                        </div>

                        {{-- Account Type --}}
                        <div x-data="{
                                open: false,
                                popStyle: '',
                                options: [
                                    { value: 'Current', label: 'Current Account' },
                                    { value: 'Savings', label: 'Savings Account' },
                                    { value: 'Overdraft', label: 'Overdraft / OD Account' },
                                    { value: 'Escrow', label: 'Escrow Account' },
                                    { value: 'CC', label: 'Cash Credit (CC)' }
                                ],
                                toggle() {
                                    this.open = !this.open;
                                    if (this.open) this.updatePos();
                                },
                                updatePos() {
                                    const rect = this.$refs.editAcctTypeTrigger.getBoundingClientRect();
                                    const spaceBelow = window.innerHeight - rect.bottom - 12;
                                    const flipAbove = spaceBelow < 160;
                                    this.popStyle = flipAbove
                                        ? `position: fixed; top: ${rect.top - 4}px; left: ${rect.left}px; width: ${rect.width}px; transform: translateY(-100%); margin-top: 0; z-index: 9999;`
                                        : `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; width: ${rect.width}px; margin-top: 0; z-index: 9999;`;
                                },
                                getLabel() {
                                    const found = this.options.find(o => o.value === editForm.account_type);
                                    return found ? found.label : 'Current Account';
                                },
                                choose(val) {
                                    editForm.account_type = val;
                                    this.open = false;
                                }
                             }"
                             @click.outside="open = false"
                             @company-bank-modal-state.window="open = false"
                             @keydown.escape.window="open = false">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Account Type <span class="text-rose-500">*</span></label>
                            <input type="hidden" name="account_type" :value="editForm.account_type">
                            <button type="button"
                                    x-ref="editAcctTypeTrigger"
                                    @click="toggle()"
                                    class="erp-dropdown-trigger w-full"
                                    :class="open ? 'active' : ''">
                                <span class="truncate text-xs font-bold text-slate-800" x-text="getLabel()">Current Account</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29] shrink-0 ml-2" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" x-cloak :style="popStyle" class="erp-dropdown-popover" style="display: none;">
                                <div class="overflow-y-auto divide-y divide-slate-100">
                                    <template x-for="opt in options" :key="opt.value">
                                        <div @click="choose(opt.value)"
                                             class="erp-dropdown-option"
                                             :class="editForm.account_type === opt.value ? 'selected' : ''">
                                            <span class="truncate" x-text="opt.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- IFSC Code --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">IFSC Code <span class="text-rose-500">*</span></label>
                            <input type="text" name="ifsc_code" x-model="editForm.ifsc_code" required
                                   :class="errors.edit_ifsc_code ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/30' : 'border-slate-200 bg-slate-50'"
                                   class="w-full px-3.5 py-2.5 border focus:bg-white focus:ring-2 focus:ring-[#a38c29]/30 focus:border-[#a38c29] rounded-xl text-xs font-mono font-bold text-slate-800 focus:outline-none transition-all uppercase">
                            <template x-if="errors.edit_ifsc_code"><p class="text-[10px] text-rose-600 font-semibold mt-1" x-text="Array.isArray(errors.edit_ifsc_code) ? errors.edit_ifsc_code[0] : errors.edit_ifsc_code"></p></template>
                        </div>

                        {{-- Branch Name --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Branch Name</label>
                            <input type="text" name="branch_name" x-model="editForm.branch_name"
                                   class="w-full px-3.5 py-2.5 border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/30 focus:border-[#a38c29] rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition-all">
                        </div>

                        {{-- UPI ID --}}
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Company UPI ID / VPA</label>
                            <input type="text" name="upi_id" x-model="editForm.upi_id"
                                   class="w-full px-3.5 py-2.5 border border-slate-200 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-[#a38c29]/30 focus:border-[#a38c29] rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition-all">
                        </div>

                        {{-- Status --}}
                        <div x-data="{
                                open: false,
                                popStyle: '',
                                options: [
                                    { value: 'active', label: 'Active' },
                                    { value: 'inactive', label: 'Inactive' }
                                ],
                                toggle() {
                                    this.open = !this.open;
                                    if (this.open) this.updatePos();
                                },
                                updatePos() {
                                    const rect = this.$refs.editBankStatusTrigger.getBoundingClientRect();
                                    const spaceBelow = window.innerHeight - rect.bottom - 12;
                                    const flipAbove = spaceBelow < 100;
                                    this.popStyle = flipAbove
                                        ? `position: fixed; top: ${rect.top - 4}px; left: ${rect.left}px; width: ${rect.width}px; transform: translateY(-100%); margin-top: 0; z-index: 9999;`
                                        : `position: fixed; top: ${rect.bottom + 4}px; left: ${rect.left}px; width: ${rect.width}px; margin-top: 0; z-index: 9999;`;
                                },
                                getLabel() {
                                    const found = this.options.find(o => o.value === editForm.status);
                                    return found ? found.label : 'Active';
                                },
                                choose(val) {
                                    editForm.status = val;
                                    this.open = false;
                                }
                             }"
                             @click.outside="open = false"
                             @company-bank-modal-state.window="open = false"
                             @keydown.escape.window="open = false">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status <span class="text-rose-500">*</span></label>
                            <input type="hidden" name="status" :value="editForm.status">
                            <button type="button"
                                    x-ref="editBankStatusTrigger"
                                    @click="toggle()"
                                    class="erp-dropdown-trigger w-full"
                                    :class="open ? 'active' : ''">
                                <span class="truncate text-xs font-bold text-slate-800" x-text="getLabel()">Active</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29] shrink-0 ml-2" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" x-cloak :style="popStyle" class="erp-dropdown-popover" style="display: none;">
                                <div class="overflow-y-auto divide-y divide-slate-100">
                                    <template x-for="opt in options" :key="opt.value">
                                        <div @click="choose(opt.value)"
                                             class="erp-dropdown-option"
                                             :class="editForm.status === opt.value ? 'selected' : ''">
                                            <span class="truncate" x-text="opt.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 rounded-lg transition uppercase tracking-wide cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-bold rounded-lg transition shadow-lg shadow-[#a38c29]/30 uppercase tracking-wide cursor-pointer">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- View Details Modal --}}
    <div x-show="viewModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" style="display: none;" x-transition.opacity>
        <div class="w-full max-w-xl bg-slate-900 rounded-2xl shadow-2xl overflow-hidden animate-fade-in-up flex flex-col" @click.away="viewModalOpen = false">
            {{-- Modal Header: Add Unit Style --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-5 flex-shrink-0">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-[#a38c29]/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-[#a38c29] text-[10px] font-semibold uppercase tracking-widest mb-1">Bank Accounts Master</p>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base sm:text-lg font-extrabold text-white uppercase tracking-wider" x-text="viewForm.bank_name"></h2>
                            <template x-if="viewForm.is_default">
                                <span class="px-2 py-0.5 bg-[#a38c29]/20 text-[#e6ca65] text-[9px] font-black rounded uppercase border border-[#a38c29]/40 tracking-wider">PRIMARY</span>
                            </template>
                        </div>
                    </div>
                    <button type="button" @click="viewModalOpen = false" class="text-slate-400 hover:text-white transition cursor-pointer bg-transparent border-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <div class="p-6 bg-white">
                {{-- Account Summary Box: Gold Theme --}}
                <div class="mb-5 p-4 rounded-2xl bg-gradient-to-br from-amber-50/90 via-amber-100/40 to-white border border-amber-200/90 shadow-xs flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-black text-[#a38c29] uppercase tracking-wider block">Current Account Liquidity</span>
                        <span class="text-2xl font-black text-slate-900 inline-block mt-0.5 cursor-help"
                              :data-amt-words="viewForm.current_balance || 0"
                              x-text="'₹' + Number(viewForm.current_balance || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})"></span>
                    </div>
                    <div class="text-right">
                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Account Type</span>
                        <span class="inline-block px-2.5 py-0.5 rounded-md bg-[#a38c29]/15 text-[#8a7522] border border-[#a38c29]/30 text-xs font-black uppercase mt-0.5" x-text="(viewForm.account_type || 'Current') + ' A/C'"></span>
                    </div>
                </div>

                {{-- Key Details Grid --}}
                <div class="grid grid-cols-2 gap-3 text-left">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Account Number</span>
                        <span class="text-xs font-bold font-mono text-slate-900 block mt-0.5" x-text="viewForm.account_number || 'N/A'"></span>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">IFSC Code</span>
                        <span class="text-xs font-bold font-mono text-[#a38c29] block mt-0.5 uppercase" x-text="viewForm.ifsc_code || 'N/A'"></span>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Branch Name</span>
                        <span class="text-xs font-bold text-slate-800 block mt-0.5" x-text="viewForm.branch_name || 'N/A'"></span>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Company UPI ID</span>
                        <span class="text-xs font-bold font-mono text-slate-800 block mt-0.5" x-text="viewForm.upi_id || 'N/A'"></span>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end pt-4 border-t border-slate-100">
                    <button type="button" @click="viewModalOpen = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 rounded-lg transition uppercase tracking-wide cursor-pointer">Close</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Company Bank Delete Modal --}}
    <div x-show="deleteModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" style="display: none;" x-transition.opacity>
        <div class="w-full max-w-md bg-slate-900 rounded-2xl shadow-2xl overflow-hidden animate-fade-in-up flex flex-col" @click.away="deleteModalOpen = false">
            {{-- Modal Header: Add Unit Style --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 to-slate-800 px-6 py-5 flex-shrink-0">
                <div class="absolute -top-10 -right-10 w-40 h-40 bg-rose-500/15 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <p class="text-rose-400 text-[10px] font-semibold uppercase tracking-widest mb-1">Security Verification</p>
                        <h2 class="text-base sm:text-lg font-extrabold text-white uppercase tracking-wider">Delete Bank Account</h2>
                    </div>
                    <button type="button" @click="deleteModalOpen = false" class="text-slate-400 hover:text-white transition cursor-pointer bg-transparent border-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <div class="p-6 bg-white">
                <p class="text-xs text-slate-600 font-medium leading-relaxed mb-4">
                    Are you sure you want to delete <span class="font-bold text-slate-900" x-text="deleteForm.bank_name"></span> (<span class="font-mono font-bold text-rose-600" x-text="deleteForm.ifsc_code"></span>)? This action cannot be undone.
                </p>

                <form :action="deleteForm.action" method="POST">
                    @csrf
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <button type="button" @click="deleteModalOpen = false" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 border border-slate-200 hover:bg-slate-50 rounded-lg transition uppercase tracking-wide cursor-pointer">Cancel</button>
                        <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-lg transition shadow-lg shadow-rose-600/30 uppercase tracking-wide inline-flex items-center gap-1.5 cursor-pointer border-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            Delete Account
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

<script>
function companyBankApp() {
    return {
        errors: {},
        addModalOpen: false,
        editModalOpen: false,
        viewModalOpen: false,
        deleteModalOpen: false,

        addForm: {
            bank_name: '',
            account_name: '',
            account_number: '',
            account_type: 'Current',
            ifsc_code: '',
            branch_name: '',
            swift_code: '',
            micr_code: '',
            opening_balance: '0.00',
            upi_id: '',
            status: 'active',
            is_default: false
        },

        editForm: {
            action: '',
            bank_name: '',
            account_name: '',
            account_number: '',
            account_type: 'Current',
            ifsc_code: '',
            branch_name: '',
            swift_code: '',
            micr_code: '',
            current_balance: '0.00',
            upi_id: '',
            status: 'active',
            is_default: false
        },

        viewForm: {},

        deleteForm: {
            action: '',
            bank_name: '',
            ifsc_code: ''
        },

        openAddModal() {
            this.addForm = {
                bank_name: '',
                account_name: '',
                account_number: '',
                account_type: 'Current',
                ifsc_code: '',
                branch_name: '',
                swift_code: '',
                micr_code: '',
                opening_balance: '0.00',
                upi_id: '',
                status: 'active',
                is_default: false
            };
            this.errors = {};
            window.dispatchEvent(new CustomEvent('company-bank-modal-state'));
            this.addModalOpen = true;
        },

        openEditModal(account) {
            this.editForm = {
                action: `{{ url('/company-bank-accounts') }}/${account.id}`,
                bank_name: account.bank_name || '',
                account_name: account.account_name || '',
                account_number: account.account_number || '',
                account_type: account.account_type || 'Current',
                ifsc_code: account.ifsc_code || '',
                branch_name: account.branch_name || '',
                swift_code: account.swift_code || '',
                micr_code: account.micr_code || '',
                current_balance: account.current_balance || '0.00',
                upi_id: account.upi_id || '',
                status: String(account.status || 'active').toLowerCase(),
                is_default: Boolean(account.is_default)
            };
            this.errors = {};
            window.dispatchEvent(new CustomEvent('company-bank-modal-state'));
            this.editModalOpen = true;
        },

        openViewModal(account) {
            this.viewForm = account;
            this.viewModalOpen = true;
        },

        openDeleteModal(account) {
            this.deleteForm = {
                action: `{{ url('/company-bank-accounts') }}/${account.id}/delete`,
                bank_name: account.bank_name,
                ifsc_code: account.ifsc_code
            };
            this.deleteModalOpen = true;
        },

        submitAddBank(e) {
            let clientErrors = {};
            if (!this.addForm.bank_name || !String(this.addForm.bank_name).trim()) {
                clientErrors.bank_name = ['The bank name field is required.'];
            }
            if (!this.addForm.ifsc_code || !String(this.addForm.ifsc_code).trim()) {
                clientErrors.ifsc_code = ['The IFSC code field is required.'];
            }
            if (Object.keys(clientErrors).length > 0) {
                e.preventDefault();
                this.errors = clientErrors;
                return false;
            }
            this.errors = {};
        },

        submitEditBank(e) {
            let clientErrors = {};
            if (!this.editForm.bank_name || !String(this.editForm.bank_name).trim()) {
                clientErrors.edit_bank_name = ['The bank name field is required.'];
            }
            if (!this.editForm.ifsc_code || !String(this.editForm.ifsc_code).trim()) {
                clientErrors.edit_ifsc_code = ['The IFSC code field is required.'];
            }
            if (Object.keys(clientErrors).length > 0) {
                e.preventDefault();
                this.errors = clientErrors;
                return false;
            }
            this.errors = {};
        }
    }
}
</script>

@include('partials.amount-words-tooltip')
</x-erp-layout>
