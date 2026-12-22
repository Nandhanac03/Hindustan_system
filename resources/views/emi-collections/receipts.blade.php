<x-erp-layout title="Receipts Entry" headerTitle="Collection Receipts Register">

<div class="max-w-[1800px] mx-auto space-y-2.5" x-data="receiptsApp()">

    {{-- Summary KPIs with Animated Hover Effects --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        {{-- Card 1: Total Collected --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 shadow-sm hover:border-emerald-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(16,185,129,0.15)] group relative overflow-hidden flex items-center justify-between cursor-pointer">
            <div>
                <span class="text-[9px] font-extrabold text-slate-400 uppercase tracking-widest block">Total Collected</span>
                <span class="text-2xl font-black text-slate-900 mt-1 block font-mono tracking-tight">
                    ₹{{ number_format($recentReceipts->sum('amount'), 0) }}
                </span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600 group-hover:text-white transition-all duration-300 scale-100 group-hover:scale-110 flex items-center justify-center shrink-0 shadow-2xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            </div>
        </div>

        {{-- Card 2: Cheque Collections --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 border-l-[6px] border-l-amber-500 p-5 shadow-sm hover:border-amber-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(245,158,11,0.15)] group relative overflow-hidden flex items-center justify-between cursor-pointer">
            <div>
                <span class="text-[9px] font-extrabold text-slate-400 uppercase tracking-widest block">Cheque Collections</span>
                <span class="text-2xl font-black text-slate-900 mt-1 block font-mono tracking-tight">
                    ₹{{ number_format($recentReceipts->where('payment_mode','Cheque')->sum('amount'), 0) }}
                </span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 group-hover:bg-amber-500 group-hover:text-white transition-all duration-300 scale-100 group-hover:scale-110 flex items-center justify-center shrink-0 shadow-2xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 01-2-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
        </div>

        {{-- Card 3: Online / UPI --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 shadow-sm hover:border-[#a38c29]/50 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(163,140,41,0.15)] group relative overflow-hidden flex items-center justify-between cursor-pointer">
            <div>
                <span class="text-[9px] font-extrabold text-slate-400 uppercase tracking-widest block">Online / UPI</span>
                <span class="text-2xl font-black text-slate-900 mt-1 block font-mono tracking-tight">
                    ₹{{ number_format($recentReceipts->where('payment_mode','Online')->sum('amount'), 0) }}
                </span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-[#a38c29]/10 text-[#a38c29] group-hover:bg-[#a38c29] group-hover:text-white transition-all duration-300 scale-100 group-hover:scale-110 flex items-center justify-center shrink-0 shadow-2xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </div>
        </div>

        {{-- Card 4: Cash Collected --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 border-l-[6px] border-l-slate-800 p-5 shadow-sm hover:border-slate-500 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(30,41,59,0.15)] group relative overflow-hidden flex items-center justify-between cursor-pointer">
            <div>
                <span class="text-[9px] font-extrabold text-slate-400 uppercase tracking-widest block">Cash Collected</span>
                <span class="text-2xl font-black text-slate-900 mt-1 block font-mono tracking-tight">
                    ₹{{ number_format($recentReceipts->where('payment_mode','Cash')->sum('amount'), 0) }}
                </span>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 group-hover:bg-slate-800 group-hover:text-white transition-all duration-300 scale-100 group-hover:scale-110 flex items-center justify-center shrink-0 shadow-2xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
        </div>
    </div>  </div>

    {{-- Main Workspace --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4" style="margin-top: 20px;">

        {{-- Left: Add Receipt Form (links to Sale) --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-5 h-fit">
            <div>
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-widest">Receipt Collection</h3>
                <p class="text-[11px] text-slate-400 mt-0.5 font-medium">Collections must be linked to an active Sale. Select the Sale first.</p>
            </div>

            <form @submit.prevent="submitReceipt()" class="space-y-4" novalidate>

                {{-- Select Active Sale --}}
                <div class="space-y-1.5">
                    <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wide block">Active Sale <span class="text-rose-500">*</span></label>
                    <select x-model="form.sale_id" @change="updateSaleDetail(); if(errors.sale_id) delete errors.sale_id;"
                            class="w-full pl-3 pr-8 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:ring-2 focus:ring-primary/20 rounded-xl text-xs text-slate-700 cursor-pointer focus:outline-none transition-all text-ellipsis overflow-hidden whitespace-nowrap"
                            :class="errors.sale_id ? 'border-rose-500 bg-rose-50/20' : ''">
                        <option value="">-- Select Sale --</option>
                        @foreach($sales as $sale)
                        <option value="{{ $sale->id }}"
                                data-remaining="{{ $sale->remaining_balance }}"
                                data-total="{{ $sale->total_amount }}"
                                data-unit="{{ $sale->unit?->door_no ?? '—' }}"
                                data-project="{{ $sale->project?->name ?? '—' }}"
                                data-customer="{{ $sale->customer?->name ?? '—' }}"
                                data-salenum="{{ $sale->sale_number }}">
                            {{ $sale->customer?->name ?? '—' }} — {{ $sale->sale_number }} ({{ $sale->project?->name ?? '—' }})
                        </option>
                        @endforeach
                    </select>
                    <template x-if="errors.sale_id">
                        <span class="text-[10px] text-rose-500 font-bold block mt-1" x-text="Array.isArray(errors.sale_id) ? errors.sale_id[0] : errors.sale_id"></span>
                    </template>
                </div>

                {{-- Sale Info Card --}}
                <div x-show="selectedSale" class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1 text-[11px] font-semibold text-slate-600" x-transition>
                    <div class="flex justify-between">
                        <span>Project / Unit:</span>
                        <strong class="text-slate-900" x-text="(selectedSale?.project ?? '') + ' / Unit ' + (selectedSale?.unit ?? '')"></strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Sale Total:</span>
                        <strong class="text-slate-700 font-mono" x-text="'₹' + Number(selectedSale?.total ?? 0).toLocaleString('en-IN')"></strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Remaining Balance:</span>
                        <strong class="text-rose-600 font-mono" x-text="'₹' + Number(selectedSale?.remaining ?? 0).toLocaleString('en-IN')"></strong>
                    </div>
                </div>

                {{-- Amount & Date --}}
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wide block">Amount (₹) <span class="text-rose-500">*</span></label>
                        <input type="number" x-model.number="form.amount" min="0.01" step="0.01"
                               @input="if(errors.amount) delete errors.amount;"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:ring-2 focus:ring-primary/20 rounded-xl text-xs font-bold focus:outline-none transition-all"
                               :class="errors.amount ? 'border-rose-500 bg-rose-50/20' : ''">
                        <template x-if="errors.amount">
                            <span class="text-[10px] text-rose-500 font-bold block mt-1" x-text="Array.isArray(errors.amount) ? errors.amount[0] : errors.amount"></span>
                        </template>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wide block">Receipt Date <span class="text-rose-500">*</span></label>
                        <input type="date" x-model="form.receipt_date"
                               @input="if(errors.receipt_date) delete errors.receipt_date;"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:ring-2 focus:ring-primary/20 rounded-xl text-xs focus:outline-none transition-all"
                               :class="errors.receipt_date ? 'border-rose-500 bg-rose-50/20' : ''">
                        <template x-if="errors.receipt_date">
                            <span class="text-[10px] text-rose-500 font-bold block mt-1" x-text="Array.isArray(errors.receipt_date) ? errors.receipt_date[0] : errors.receipt_date"></span>
                        </template>
                    </div>
                </div>

                {{-- Intake Mode Field (4 modes) --}}
                <div class="space-y-1.5">
                    <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wide block">Payment Mode <span class="text-rose-500">*</span></label>
                    <div class="grid grid-cols-2 gap-1.5">
                        @foreach(['Cash','Cheque','Bank Transfer','Online'] as $mode)
                        <button type="button" @click="form.payment_mode = '{{ $mode }}'; if(errors.payment_mode) delete errors.payment_mode;"
                                :class="form.payment_mode === '{{ $mode }}' ? 'bg-[#a38c29] text-white border-[#a38c29] shadow-xs' : 'bg-slate-50 text-slate-600 border-slate-200/90 hover:border-[#a38c29]/40 hover:text-slate-900'"
                                class="px-3 py-2 border rounded-xl text-[10px] font-extrabold uppercase tracking-wider transition-all cursor-pointer">
                            {{ $mode }}
                        </button>
                        @endforeach
                    </div>
                    <template x-if="errors.payment_mode">
                        <span class="text-[10px] text-rose-500 font-bold block mt-1" x-text="Array.isArray(errors.payment_mode) ? errors.payment_mode[0] : errors.payment_mode"></span>
                    </template>
                </div>

                {{-- Reference & Bank --}}
                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wide block">Ref / Cheque No. <span class="text-rose-500">*</span></label>
                        <input type="text" x-model="form.reference_no" placeholder="Enter Ref / Cheque No."
                               @input="if(errors.reference_no) delete errors.reference_no;"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:ring-2 focus:ring-primary/20 rounded-xl text-xs focus:outline-none transition-all"
                               :class="errors.reference_no ? 'border-rose-500 bg-rose-50/20' : ''">
                        <template x-if="errors.reference_no">
                            <span class="text-[10px] text-rose-500 font-bold block mt-1" x-text="Array.isArray(errors.reference_no) ? errors.reference_no[0] : errors.reference_no"></span>
                        </template>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wide block">Bank Name</label>
                        <select x-model="form.bank_name"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:ring-2 focus:ring-primary/20 rounded-xl text-xs text-slate-700 cursor-pointer focus:outline-none transition-all">
                            <option value="">-- Optional --</option>
                            @foreach($banks as $bank)
                                <option value="{{ $bank->bank_name }}">{{ $bank->bank_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Remarks --}}
                <div class="space-y-1.5">
                    <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wide block">Remarks</label>
                    <textarea x-model="form.remarks" rows="2"
                              class="w-full px-3 py-2 bg-slate-50 border border-slate-200 focus:bg-white focus:ring-2 focus:ring-primary/20 rounded-xl text-xs focus:outline-none transition-all resize-none"></textarea>
                </div>

                {{-- Error / Success --}}
                <div x-show="error" class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-[11px] text-rose-700 font-semibold" x-text="error" x-transition></div>
                <div x-show="success" class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-[11px] text-emerald-700 font-semibold" x-text="success" x-transition></div>

                {{-- Submit --}}
                <button type="submit" :disabled="submitting"
                        class="w-full py-3.5 bg-[#a38c29] hover:bg-[#8e7a23] active:scale-[0.99] text-white text-xs font-black rounded-xl transition-all shadow-sm hover:shadow disabled:opacity-50 disabled:cursor-not-allowed uppercase tracking-wider flex items-center justify-center gap-2 cursor-pointer">
                    <svg x-show="submitting" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                    <span x-text="submitting ? 'Recording...' : 'Collect Receipt'"></span>
                </button>

                {{-- Link to Sales module --}}
                <p class="text-[10px] text-slate-400 text-center">
                    To register a new sale, go to
                    <a href="{{ route('sales.index') }}" class="text-primary font-bold hover:underline">Sales Module &rarr;</a>
                </p>
            </form>
        </div>

        {{-- Right: Recent Receipts --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col h-fit">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-200/80 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-1.5 h-8 bg-[#a38c29] rounded-full shrink-0"></div>
                    <div>
                        <h3 class="text-xs font-black text-slate-900 uppercase tracking-widest">Recent Receipts</h3>
                        <p class="text-[10px] text-slate-500 font-semibold mt-0.5">Latest receipt collections — linked to Sale records.</p>
                    </div>
                </div>
                <a href="{{ route('emi-collections.cash-book') }}" class="px-3 py-1.5 bg-white hover:bg-slate-50 border border-slate-200/90 text-[10px] font-extrabold text-[#a38c29] hover:text-[#8e7a23] rounded-xl transition-all shadow-xs uppercase tracking-wide">View Full Cash Book →</a>
            </div>

            <div class="overflow-x-auto overflow-y-auto max-h-[550px] flex-1">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="erp-table-header sticky top-0 z-10">
                        <tr class="text-white font-extrabold text-[9.5px] uppercase tracking-widest border-b border-[#3e3a35] shadow-xs">
                            <th class="px-5 py-3.5 text-white">Sale No.</th>
                            <th class="px-5 py-3.5 text-white">Customer</th>
                            <th class="px-5 py-3.5 text-white">Project / Unit</th>
                            <th class="px-5 py-3.5 text-right text-white">Amount</th>
                            <th class="px-5 py-3.5 text-center text-white">Mode</th>
                            <th class="px-5 py-3.5 text-white">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentReceipts as $receipt)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-5 py-3 font-bold text-primary font-mono text-[10px]">{{ $receipt->sale?->sale_number ?? '—' }}</td>
                            <td class="px-5 py-3">
                                <div class="font-semibold text-slate-800">{{ $receipt->customer?->name ?? '—' }}</div>
                                <div class="text-[9px] text-slate-400">{{ $receipt->customer?->phone ?? '' }}</div>
                            </td>
                            <td class="px-5 py-3">
                                <div class="font-semibold text-slate-700">{{ $receipt->sale?->project?->name ?? '—' }}</div>
                                <div class="text-[9px] text-slate-400">Unit: {{ $receipt->sale?->unit?->door_no ?? '—' }}</div>
                            </td>
                            <td class="px-5 py-3 text-right font-bold text-slate-900 font-mono">₹{{ number_format($receipt->amount, 2) }}</td>
                            <td class="px-5 py-3">
                                @php
                                    $modeColors = ['Cash'=>'bg-emerald-50 text-emerald-700','Cheque'=>'bg-amber-50 text-amber-700','Bank Transfer'=>'bg-blue-50 text-blue-700','Online'=>'bg-primary-50 text-primary-700'];
                                    $activeCheque = $receipt->cheques->where('status', '!=', 'REPLACED')->sortByDesc('id')->first() ?? $receipt->cheques->sortByDesc('id')->first();
                                    $replacedCount = $receipt->cheques->where('status', 'REPLACED')->count();
                                @endphp
                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded {{ $modeColors[$receipt->payment_mode] ?? 'bg-slate-100 text-slate-600' }}">{{ $receipt->payment_mode }}</span>
                                @if($activeCheque)
                                    <div class="text-[9px] text-slate-500 mt-1 font-mono">
                                        Chq: <strong class="text-slate-700">{{ $activeCheque->cheque_no }}</strong>
                                        <span class="px-1 py-0.2 rounded bg-slate-100 text-slate-600 font-sans">{{ $activeCheque->status }}</span>
                                    </div>
                                @endif
                                @if($replacedCount > 0)
                                    <div class="text-[8.5px] font-bold text-indigo-700 mt-0.5">↻ {{ $replacedCount }} Replaced</div>
                                @endif
                                @if($receipt->partner)
                                <div class="text-[9px] font-bold text-primary-700 mt-1">Via: {{ $receipt->partner->name }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-500 text-[10px]">{{ $receipt->receipt_date?->format('d M Y') ?? '—' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-slate-400 italic">No receipts found. Use the form on the left to record the first collection.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function receiptsApp() {
    return {
        form: {
            sale_id:      '',
            amount:       '',
            receipt_date: new Date().toISOString().split('T')[0],
            payment_mode: 'Cash',
            reference_no: '',
            bank_name:    '',
            remarks:      '',
        },
        selectedSale: null,
        submitting: false,
        error: '',
        errors: {},
        success: '',
        init() {
            const urlParams = new URLSearchParams(window.location.search);
            const saleIdParam = urlParams.get('sale_id');
            if (saleIdParam) {
                this.form.sale_id = saleIdParam;
                this.updateSaleDetail();
            }
        },
        updateSaleDetail() {
            if (!this.form.sale_id) {
                this.selectedSale = null;
                this.form.amount = '';
                return;
            }
            const sel = document.querySelector(`select[x-model="form.sale_id"] option[value="${this.form.sale_id}"]`);
            if (sel && sel.dataset) {
                this.selectedSale = {
                    remaining: sel.dataset.remaining || '0',
                    total:     sel.dataset.total || '0',
                    unit:      sel.dataset.unit || '—',
                    project:   sel.dataset.project || '—',
                    customer:  sel.dataset.customer || '—',
                    salenum:   sel.dataset.salenum || '',
                };
                this.form.amount = '';
            } else {
                this.selectedSale = null;
                this.form.amount = '';
            }
        },

        async submitReceipt() {
            this.error = '';
            this.success = '';
            this.errors = {};
            let hasError = false;

            if (!this.form.sale_id) {
                this.errors.sale_id = ['please select active sale'];
                hasError = true;
            }
            if (this.form.amount === '' || this.form.amount === null || this.form.amount === undefined || parseFloat(this.form.amount) <= 0 || isNaN(parseFloat(this.form.amount))) {
                this.errors.amount = ['please enter amount'];
                hasError = true;
            }
            if (!this.form.receipt_date) {
                this.errors.receipt_date = ['please select receipt date'];
                hasError = true;
            }
            if (!this.form.payment_mode) {
                this.errors.payment_mode = ['please select payment mode'];
                hasError = true;
            }
            if (!this.form.reference_no || !this.form.reference_no.toString().trim()) {
                this.errors.reference_no = ['please enter ref / cheque no'];
                hasError = true;
            }

            if (hasError) {
                return;
            }

            this.submitting = true;
            try {
                const res = await fetch('{{ route('emi-collections.store') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ ...this.form, _token: '{{ csrf_token() }}' }),
                });
                const json = await res.json();
                if (res.ok && json.success) {
                    this.success = 'Receipt recorded successfully!';
                    this.form.sale_id = '';
                    this.form.amount  = '';
                    this.selectedSale = null;
                    setTimeout(() => window.location.reload(), 1400);
                } else if (json.errors) {
                    this.errors = json.errors;
                } else {
                    this.error = json.error || json.message || 'An error occurred.';
                }
            } catch(e) {
                this.error = 'Request failed: ' + e.message;
            } finally {
                this.submitting = false;
            }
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
    }
}
</script>

</x-erp-layout>
