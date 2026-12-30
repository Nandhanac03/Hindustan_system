<x-erp-layout title="GST & Tax Statutory Executive Ledger" headerTitle="Business Reports Center">

@php
    $curFyStartYear = ((int) date('n')) >= 4 ? (int) date('Y') : ((int) date('Y')) - 1;
    $curFyShort = sprintf('%04d-%02d', $curFyStartYear, ($curFyStartYear + 1) % 100);
    $curFyFrom = sprintf('%04d-04-01', $curFyStartYear);
    $curFyTo = sprintf('%04d-03-31', $curFyStartYear + 1);
@endphp
<script>
function gstReportApp() {
    return {
        tab: 'summary',
        isLoading: false,
        _loadingTimer: null,
        currentPage: 1,
        perPage: 10,
        perPageDropdownOpen: false,
        init() {
            this.$watch('tab', () => { this.currentPage = 1; });
            this.$watch('filters.search', () => { this.currentPage = 1; });
            this.$watch('filters.project_id', () => { this.currentPage = 1; });
            this.$watch('filters.date_from', () => { this.currentPage = 1; });
            this.$watch('filters.date_to', () => { this.currentPage = 1; });
            this.$watch('filters.section', () => { this.currentPage = 1; });
        },
        filters: {
            search: '',
            project_id: '{{ $defaultProjectId ?? '' }}',
            fy: '{{ request('fy', $curFyShort) }}',
            date_from: '{{ request('date_from', $curFyFrom) }}',
            date_to: '{{ request('date_to', $curFyTo) }}',
            filing_period: '{{ request('filing_period', 'August - 2026') }}',
            section: '{{ request('section', 'all') }}'
        },
        projectsList: @json(($projects ?? collect())->map(fn($p) => ['id' => (string)$p->id, 'name' => $p->name, 'is_active' => (bool)($p->is_active ?? false)])->values()),
        getSelectedProjectLabel() {
            if (!this.filters.project_id) return 'All Projects';
            const found = (this.projectsList || []).find(p => String(p.id) === String(this.filters.project_id));
            return found ? found.name : 'All Projects';
        },
        selectProject(id) {
            this.filters.project_id = id ? String(id) : '';
            this.triggerLoadingEffect();
        },
        financialYearsList: (() => {
            const list = [];
            const now = new Date();
            const curStart = now.getMonth() >= 3 ? now.getFullYear() : now.getFullYear() - 1;
            for (let y = curStart; y >= 2014; y--) {
                const startShort = String(y).slice(-2);
                const endShort = String(y + 1).slice(-2);
                list.push({
                    value: `${y}-${endShort}`,
                    label: `FY ${y}-${endShort}`,
                    from: `${y}-04-01`,
                    to: `${y + 1}-03-31`,
                    range: `Apr ${startShort} - Mar ${endShort}`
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
        getSelectedFyLabel() {
            if (!this.filters.fy || this.filters.fy === 'All') return 'All Financial Years';
            if (this.filters.fy === 'Custom') return 'Custom Date Range';
            const found = this.financialYearsList.find(f => f.value === this.filters.fy || f.label === this.filters.fy);
            return found ? found.label : ('FY ' + this.filters.fy);
        },
        selectFinancialYear(val) {
            this.filters.fy = val || 'All';
            if (!val || val === 'All') {
                this.filters.date_from = '';
                this.filters.date_to = '';
            } else {
                const found = this.financialYearsList.find(f => f.value === val || f.label === val);
                if (found) {
                    this.filters.fy = found.value;
                    this.filters.date_from = found.from;
                    this.filters.date_to = found.to;
                }
            }
            this.triggerLoadingEffect();
        },
        onManualDateChange() {
            const matched = this.financialYearsList.find(f => f.from === this.filters.date_from && f.to === this.filters.date_to);
            if (matched) {
                this.filters.fy = matched.value;
            } else if (!this.filters.date_from && !this.filters.date_to) {
                this.filters.fy = 'All';
            } else {
                this.filters.fy = 'Custom';
            }
            this.triggerLoadingEffect();
        },
        allEntries: @json(($allGstReportEntries ?? $gstReportEntries)->values()),
        
        get filteredEntries() {
            let entries = this.allEntries || [];
            if (this.filters.project_id) {
                entries = entries.filter(e => String(e.project_id ?? '') === String(this.filters.project_id));
            }
            if (this.filters.section && this.filters.section !== 'all') {
                entries = entries.filter(e => e.section_code === this.filters.section);
            }
            if (this.filters.search) {
                const q = this.filters.search.toLowerCase().trim();
                entries = entries.filter(e => 
                    (e.invoice_number && e.invoice_number.toLowerCase().includes(q)) ||
                    (e.entity_name && e.entity_name.toLowerCase().includes(q)) ||
                    (e.customer_name && e.customer_name.toLowerCase().includes(q)) ||
                    (e.project_name && e.project_name.toLowerCase().includes(q)) ||
                    (e.type && e.type.toLowerCase().includes(q)) ||
                    (e.hsn_sac && e.hsn_sac.toLowerCase().includes(q))
                );
            }
            if (this.filters.date_from) {
                entries = entries.filter(e => e.raw_date >= this.filters.date_from);
            }
            if (this.filters.date_to) {
                entries = entries.filter(e => e.raw_date <= this.filters.date_to);
            }
            return entries;
        },
        get outputEntries() {
            return this.filteredEntries.filter(e => e.tax_nature === 'output');
        },
        get inputEntries() {
            return this.filteredEntries.filter(e => e.tax_nature === 'input');
        },
        get totalTaxableSales() {
            return this.outputEntries.reduce((sum, e) => sum + (parseFloat(e.taxable_value) || 0), 0);
        },
        get outputTax() {
            return this.outputEntries.reduce((sum, e) => sum + (parseFloat(e.total_tax) || 0), 0);
        },
        get inputTax() {
            return this.inputEntries.reduce((sum, e) => sum + (parseFloat(e.total_tax) || 0), 0);
        },
        get netPayable() {
            return Math.max(0, this.outputTax - this.inputTax);
        },
        get effectiveTaxRate() {
            return this.totalTaxableSales > 0 ? ((this.outputTax / this.totalTaxableSales) * 100).toFixed(2) : '0.00';
        },
        get totalCgst() {
            return this.outputEntries.reduce((sum, e) => sum + (parseFloat(e.cgst) || 0), 0);
        },
        get totalSgst() {
            return this.outputEntries.reduce((sum, e) => sum + (parseFloat(e.sgst) || 0), 0);
        },
        get totalIgst() {
            return this.outputEntries.reduce((sum, e) => sum + (parseFloat(e.igst) || 0), 0);
        },
        get intraTaxable() {
            return this.outputEntries.filter(e => (parseFloat(e.igst) || 0) === 0).reduce((sum, e) => sum + (parseFloat(e.taxable_value) || 0), 0);
        },
        get interTaxable() {
            return this.outputEntries.filter(e => (parseFloat(e.igst) || 0) > 0).reduce((sum, e) => sum + (parseFloat(e.taxable_value) || 0), 0);
        },
        get salesTaxable() {
            return this.outputEntries.filter(e => e.section_code === 'sales').reduce((sum, e) => sum + (parseFloat(e.taxable_value) || 0), 0);
        },
        get salesCgst() {
            return this.outputEntries.filter(e => e.section_code === 'sales').reduce((sum, e) => sum + (parseFloat(e.cgst) || 0), 0);
        },
        get salesSgst() {
            return this.outputEntries.filter(e => e.section_code === 'sales').reduce((sum, e) => sum + (parseFloat(e.sgst) || 0), 0);
        },
        get salesTax() {
            return this.outputEntries.filter(e => e.section_code === 'sales').reduce((sum, e) => sum + (parseFloat(e.total_tax) || 0), 0);
        },
        get extraWorksTaxable() {
            return this.outputEntries.filter(e => e.section_code === 'extra_works').reduce((sum, e) => sum + (parseFloat(e.taxable_value) || 0), 0);
        },
        get extraWorksCgst() {
            return this.outputEntries.filter(e => e.section_code === 'extra_works').reduce((sum, e) => sum + (parseFloat(e.cgst) || 0), 0);
        },
        get extraWorksSgst() {
            return this.outputEntries.filter(e => e.section_code === 'extra_works').reduce((sum, e) => sum + (parseFloat(e.sgst) || 0), 0);
        },
        get extraWorksTax() {
            return this.outputEntries.filter(e => e.section_code === 'extra_works').reduce((sum, e) => sum + (parseFloat(e.total_tax) || 0), 0);
        },
        get tabFilteredEntries() {
            if (this.tab === 'output') return this.outputEntries;
            if (this.tab === 'extra_works') return this.outputEntries.filter(e => e.section_code === 'extra_works');
            if (this.tab === 'itc') return this.inputEntries;
            if (this.tab === 'liability') return this.outputEntries;
            return this.filteredEntries;
        },
        getEffectivePerPage() {
            if (this.perPage === 'all') {
                return Math.max(this.tabFilteredEntries.length, 1);
            }
            const n = parseInt(this.perPage, 10);
            return (!isNaN(n) && n > 0) ? n : 10;
        },
        getTotalPages() {
            return Math.max(1, Math.ceil(this.tabFilteredEntries.length / this.getEffectivePerPage()));
        },
        get paginatedTabEntries() {
            const totalPages = this.getTotalPages();
            const safePage = Math.min(Math.max(1, this.currentPage), totalPages);
            const size = this.getEffectivePerPage();
            const start = (safePage - 1) * size;
            return this.tabFilteredEntries.slice(start, start + size);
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
        resetFilters() {
            this.filters.search = '';
            this.filters.project_id = '{{ $defaultProjectId ?? '' }}';
            this.filters.fy = '{{ $curFyShort }}';
            this.filters.date_from = '{{ $curFyFrom }}';
            this.filters.date_to = '{{ $curFyTo }}';
            this.filters.filing_period = 'August - 2026';
            this.filters.section = 'all';
            this.currentPage = 1;
            this.triggerLoadingEffect();
        },
        formatCurrency(val) {
            if (val === null || val === undefined || isNaN(val)) return '0.00';
            return Number(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        formatNumber(val) {
            if (val === null || val === undefined || isNaN(val)) return '0.00';
            return Number(val).toFixed(2);
        },
        exportCurrentTable() {
            if (typeof reportsApp === 'function') {
                const rApp = reportsApp();
                rApp.activeTab = 'gst_report';
                rApp.exportCurrentTable();
            }
        },
        exportPdf() {
            const payload = {
                project_id: this.filters.project_id || '',
                fy: this.filters.fy || 'All',
                date_from: this.filters.date_from || '',
                date_to: this.filters.date_to || '',
                filing_period: this.filters.filing_period || '',
                section: this.filters.section || 'all',
                search: this.filters.search || '',
                tab: this.tab || 'summary',
            };

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route('reports.gst_report.export_pdf') }}';
            form.target = '_blank';
            form.style.display = 'none';

            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = '_token';
            tokenInput.value = document.getElementsByName('csrf-token')[0]?.getAttribute('content') || '{{ csrf_token() }}';
            form.appendChild(tokenInput);

            const payloadInput = document.createElement('input');
            payloadInput.type = 'hidden';
            payloadInput.name = 'payload';
            payloadInput.value = JSON.stringify(payload);
            form.appendChild(payloadInput);

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        }
    };
}
</script>

<div class="max-w-[1800px] mx-auto space-y-6" x-data="gstReportApp()">

    @include('reports.partials.nav')

    {{-- 1. Main Header & Action Bar --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200/90 shadow-2xs">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-2xl bg-[#a38c29]/15 text-[#a38c29] flex items-center justify-center text-xl shrink-0 shadow-2xs border border-[#a38c29]/30">
                <svg class="w-6 h-6 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                    GST & Tax Report
                </h1>
                <p class="text-xs text-slate-500 font-medium">View and analyze GST liability, input tax credit and statutory tax summary.</p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="button" @click="exportCurrentTable()" class="h-[42px] px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold rounded-xl transition-all shadow flex items-center gap-2 uppercase tracking-wider cursor-pointer">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export Payables
            </button>
            <button type="button" @click="exportPdf()" class="h-[42px] px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold rounded-xl transition-all shadow flex items-center gap-2 uppercase tracking-wider cursor-pointer active:scale-95">
                <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="none">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    <polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    <rect x="3" y="11.5" width="18" height="7.5" rx="1.5" fill="currentColor"/>
                    <text x="12" y="17" text-anchor="middle" font-size="5.8" font-weight="900" font-family="Arial, Helvetica, sans-serif" fill="#e11d48">PDF</text>
                </svg>
                <span>Export PDF</span>
            </button>
        </div>
    </div>

    {{-- 2. Top 5 Metric Cards (Positioned above filter card) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        {{-- Card 1: Total Sales (Taxable) --}}
        <div class="bg-gradient-to-br from-white via-white to-blue-50/40 p-4 rounded-2xl border border-slate-200/90 border-l-4 border-l-blue-500 shadow-2xs space-y-2 hover:-translate-y-1 hover:shadow-md transition-all duration-200 cursor-default group">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Total Sales (Taxable)</span>
                <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 shadow-2xs border border-blue-100 group-hover:scale-105 transition-transform">
                    <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                </div>
            </div>
            <div>
                <div class="text-base lg:text-lg font-black text-slate-900 truncate font-mono cursor-help inline-block"
                     :data-amt-words="totalTaxableSales">
                    ₹<span x-text="formatCurrency(totalTaxableSales)">{{ number_format($gstStats['total_taxable_sales'] ?? $gstStats['total_taxable'], 2) }}</span>
                </div>
                <span class="text-[10px] font-semibold text-slate-400 block">Taxable Value</span>
            </div>
        </div>

        {{-- Card 2: Output Tax (Liability) --}}
        <div class="bg-gradient-to-br from-white via-white to-emerald-50/40 p-4 rounded-2xl border border-slate-200/90 border-l-4 border-l-emerald-500 shadow-2xs space-y-2 hover:-translate-y-1 hover:shadow-md transition-all duration-200 cursor-default group">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Output Tax (Liability)</span>
                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 shadow-2xs border border-emerald-100 group-hover:scale-105 transition-transform">
                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                </div>
            </div>
            <div>
                <div class="text-base lg:text-lg font-black text-emerald-600 truncate font-mono cursor-help inline-block"
                     :data-amt-words="outputTax">
                    ₹<span x-text="formatCurrency(outputTax)">{{ number_format($gstStats['output_tax'] ?? 0, 2) }}</span>
                </div>
                <span class="text-[10px] font-semibold text-slate-400 block">Total GST Payable</span>
            </div>
        </div>

        {{-- Card 3: Input Tax Credit (ITC) --}}
        <div class="bg-gradient-to-br from-white via-white to-purple-50/40 p-4 rounded-2xl border border-slate-200/90 border-l-4 border-l-purple-500 shadow-2xs space-y-2 hover:-translate-y-1 hover:shadow-md transition-all duration-200 cursor-default group">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Input Tax Credit (ITC)</span>
                <div class="w-7 h-7 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center shrink-0 shadow-2xs border border-purple-100 group-hover:scale-105 transition-transform">
                    <svg class="w-3.5 h-3.5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                </div>
            </div>
            <div>
                <div class="text-base lg:text-lg font-black text-purple-600 truncate font-mono cursor-help inline-block"
                     :data-amt-words="inputTax">
                    ₹<span x-text="formatCurrency(inputTax)">{{ number_format($gstStats['input_tax'] ?? 0, 2) }}</span>
                </div>
                <span class="text-[10px] font-semibold text-slate-400 block">Total ITC Available</span>
            </div>
        </div>

        {{-- Card 4: Net GST Payable --}}
        <div class="bg-gradient-to-br from-white via-white to-amber-50/40 p-4 rounded-2xl border border-slate-200/90 border-l-4 border-l-[#a38c29] shadow-2xs space-y-2 hover:-translate-y-1 hover:shadow-md transition-all duration-200 cursor-default group">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Net GST Payable</span>
                <div class="w-7 h-7 rounded-lg bg-amber-50 text-[#a38c29] flex items-center justify-center text-xs shrink-0 shadow-2xs font-black border border-amber-200/60 group-hover:scale-105 transition-transform">
                    ₹
                </div>
            </div>
            <div>
                <div class="text-base lg:text-lg font-black text-amber-800 truncate font-mono cursor-help inline-block"
                     :data-amt-words="netPayable">
                    ₹<span x-text="formatCurrency(netPayable)">{{ number_format($gstStats['net_payable'] ?? 0, 2) }}</span>
                </div>
                <span class="text-[10px] font-semibold text-slate-400 block">Liability - ITC</span>
            </div>
        </div>

        {{-- Card 5: Effective Tax Rate --}}
        <div class="bg-gradient-to-br from-white via-white to-cyan-50/40 p-4 rounded-2xl border border-slate-200/90 border-l-4 border-l-cyan-500 shadow-2xs space-y-2 hover:-translate-y-1 hover:shadow-md transition-all duration-200 cursor-default group">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Effective Tax Rate</span>
                <div class="w-7 h-7 rounded-lg bg-cyan-50 text-cyan-600 flex items-center justify-center text-xs shrink-0 shadow-2xs font-black border border-cyan-100 group-hover:scale-105 transition-transform">
                    %
                </div>
            </div>
            <div>
                <div class="text-base lg:text-lg font-black text-cyan-700 truncate font-mono">
                    <span x-text="effectiveTaxRate">{{ number_format($gstStats['effective_tax_rate'] ?? 18.01, 2) }}</span>%
                </div>
                <span class="text-[10px] font-semibold text-slate-400 block">On Taxable Sales</span>
            </div>
        </div>
    </div>

    {{-- 3. Ultra-Clean Modern Search & Filter Panel (ERP Global Design System) --}}
    <style>
        @media (min-width: 1280px) {
            .gst-filter-grid {
                grid-template-columns: repeat(7, minmax(0, 1fr));
            }
        }
    </style>
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3 transition-all">
        <div class="gst-filter-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 xl:grid-cols-7 gap-2.5 flex-1 min-w-0">
            {{-- Search Input --}}
            <div class="relative group col-span-1 sm:col-span-2 lg:col-span-1 xl:col-span-1 min-w-0">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <input type="text" placeholder="Search Invoice, Customer, Entity..." autocomplete="off"
                       x-model="filters.search" @input="triggerLoadingEffect()"
                       class="w-full erp-search-input pl-10 pr-9">
                
                {{-- Clear Button --}}
                <div class="absolute inset-y-0 right-0 pr-2.5 flex items-center">
                    <button type="button" x-show="filters.search" @click="filters.search = ''; triggerLoadingEffect()" style="display: none;"
                            class="p-1 rounded-md bg-slate-200/70 hover:bg-rose-500 hover:text-white text-slate-600 transition cursor-pointer" title="Clear Search">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            {{-- Project Filter --}}
            <div class="relative w-full min-w-0" x-data="{ open: false }" @click.outside="open = false">
                <button type="button" @click="open = !open" class="erp-dropdown-trigger w-full" :class="open ? 'active' : ''">
                    <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <span x-text="getSelectedProjectLabel()" class="truncate text-xs font-bold text-slate-900"></span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0 ml-2">
                        <template x-if="filters.project_id">
                            <span @click.stop="selectProject(''); open = false" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Project">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </span>
                        </template>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </button>

                <div x-show="open" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-1"
                     class="erp-dropdown-popover w-full" style="display: none;">
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-60">
                        <div @click="selectProject(''); open = false" class="erp-dropdown-option" :class="!filters.project_id ? 'selected-all' : ''">
                            <span>All Projects</span>
                        </div>
                        <template x-for="proj in projectsList" :key="proj.id">
                            <div @click="selectProject(proj.id); open = false" class="erp-dropdown-option" :class="String(filters.project_id) === String(proj.id) ? 'selected' : ''">
                                <span x-text="proj.name" class="truncate"></span>
                                <span x-show="proj.is_active" class="text-[10px] text-emerald-600 font-bold shrink-0 ml-2">Active</span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Financial Year Filter --}}
            <div class="relative w-full min-w-0" x-data="{ open: false }" @click.outside="open = false">
                <button type="button" @click="open = !open" class="erp-dropdown-trigger w-full" :class="open ? 'active' : ''">
                    <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span x-text="getSelectedFyLabel()" class="truncate text-xs font-bold text-slate-900"></span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0 ml-2">
                        <template x-if="filters.fy && filters.fy !== 'All'">
                            <span @click.stop="selectFinancialYear('All'); open = false" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Financial Year">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </span>
                        </template>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </button>

                <div x-show="open" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-1"
                     class="erp-dropdown-popover w-full" style="display: none;">
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-60">
                        <div @click="selectFinancialYear('All'); open = false" class="erp-dropdown-option" :class="filters.fy === 'All' || !filters.fy ? 'selected-all' : ''">
                            <span>All Financial Years</span>
                        </div>
                        <template x-for="fy in financialYearsList" :key="fy.value">
                            <div @click="selectFinancialYear(fy.value); open = false" class="erp-dropdown-option" :class="filters.fy === fy.value ? 'selected' : ''">
                                <span x-text="fy.label"></span>
                                <span class="text-[10px] text-slate-400 font-mono" x-text="fy.range"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- From Date --}}
            <div class="relative min-w-0">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
                <input type="date" x-model="filters.date_from" @change="onManualDateChange()"
                       class="w-full erp-input erp-date-input">
            </div>

            {{-- To Date --}}
            <div class="relative min-w-0">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
                <input type="date" x-model="filters.date_to" @change="onManualDateChange()"
                       class="w-full erp-input erp-date-input">
            </div>

            {{-- Return Filing Period Filter --}}
            <div class="relative w-full min-w-0" x-data="{
                open: false,
                selectOption(val) {
                    filters.filing_period = val;
                    this.open = false;
                    triggerLoadingEffect();
                }
            }" @click.outside="open = false">
                <button type="button" @click="open = !open" class="erp-dropdown-trigger w-full" :class="open ? 'active' : ''">
                    <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span x-text="filters.filing_period || 'All Filing Periods'" class="truncate text-xs font-bold text-slate-900"></span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0 ml-2">
                        <template x-if="filters.filing_period">
                            <span @click.stop="filters.filing_period = ''; open = false; triggerLoadingEffect()" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear selection">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </span>
                        </template>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </button>

                <div x-show="open" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-1"
                     class="erp-dropdown-popover w-full" style="display: none;">
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                        <div @click="selectOption('')" class="erp-dropdown-option" :class="!filters.filing_period ? 'selected-all' : ''">
                            <span>All Filing Periods</span>
                        </div>
                        <div @click="selectOption('August - 2026')" class="erp-dropdown-option" :class="filters.filing_period === 'August - 2026' ? 'selected' : ''">
                            <span>August - 2026</span>
                        </div>
                        <div @click="selectOption('July - 2026')" class="erp-dropdown-option" :class="filters.filing_period === 'July - 2026' ? 'selected' : ''">
                            <span>July - 2026</span>
                        </div>
                        <div @click="selectOption('June - 2026')" class="erp-dropdown-option" :class="filters.filing_period === 'June - 2026' ? 'selected' : ''">
                            <span>June - 2026</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Report Type Filter --}}
            <div class="relative w-full min-w-0" x-data="{
                open: false,
                getLabel() {
                    if (filters.section === 'sales') return 'Output Tax (Sales)';
                    if (filters.section === 'suppliers') return 'Input Tax Credit (ITC)';
                    if (filters.section === 'extra_works') return 'Extra Works';
                    return 'Summary (All Sections)';
                },
                selectOption(val) {
                    filters.section = val;
                    this.open = false;
                    triggerLoadingEffect();
                }
            }" @click.outside="open = false">
                <button type="button" @click="open = !open" class="erp-dropdown-trigger w-full" :class="open ? 'active' : ''">
                    <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        <span x-text="getLabel()" class="truncate text-xs font-bold text-slate-900"></span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0 ml-2">
                        <template x-if="filters.section && filters.section !== 'all'">
                            <span @click.stop="filters.section = 'all'; open = false; triggerLoadingEffect()" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear selection">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </span>
                        </template>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </div>
                </button>

                <div x-show="open" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-1"
                     class="erp-dropdown-popover w-full" style="display: none;">
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                        <div @click="selectOption('all')" class="erp-dropdown-option" :class="filters.section === 'all' || !filters.section ? 'selected-all' : ''">
                            <span>Summary (All Sections)</span>
                        </div>
                        <div @click="selectOption('sales')" class="erp-dropdown-option" :class="filters.section === 'sales' ? 'selected' : ''">
                            <span>Output Tax (Sales)</span>
                        </div>
                        <div @click="selectOption('suppliers')" class="erp-dropdown-option" :class="filters.section === 'suppliers' ? 'selected' : ''">
                            <span>Input Tax Credit (ITC)</span>
                        </div>
                        <div @click="selectOption('extra_works')" class="erp-dropdown-option" :class="filters.section === 'extra_works' ? 'selected' : ''">
                            <span>Extra Works</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Reset Filters Button --}}
        <button type="button" @click="resetFilters()"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#8C7A2E] hover:bg-[#786826] px-4 py-2.5 text-xs font-black text-white shadow-xs transition duration-200 flex-shrink-0 uppercase tracking-wider group cursor-pointer active:scale-95 whitespace-nowrap">
            <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            <span>RESET FILTERS</span>
        </button>
    </div>

    {{-- 4. GST Details Section (Interactive Sub-Tabs & Instant Data Display Table) --}}
    <div class="relative bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-6 space-y-5">
        {{-- Loading Spinner Overlay --}}
        <div x-show="isLoading" x-cloak
             class="absolute inset-0 bg-white/70 backdrop-blur-[1px] flex items-center justify-center z-30 transition-opacity rounded-2xl print:hidden"
             style="display: none;">
            <div class="flex items-center gap-2.5 px-4 py-2.5 bg-slate-900/90 text-white rounded-xl shadow-xl text-xs font-bold">
                <svg class="animate-spin w-4 h-4 text-[#a38c29]" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Updating GST Report Data...</span>
            </div>
        </div>
        <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">GST Details</h3>

        {{-- Tab Navigation Header Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200/80 pb-3">
            <div class="inline-flex items-center p-1.5 bg-slate-100/90 rounded-2xl border border-slate-200/80 gap-1 text-xs font-bold shadow-inner">
                <button type="button" @click="tab = 'summary'" 
                    :class="tab === 'summary' 
                        ? 'bg-gradient-to-r from-[#a38c29] via-[#b89635] to-[#a38c29] text-white shadow-sm font-black' 
                        : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'"
                    class="px-4 py-2 rounded-xl transition-all duration-200 flex items-center gap-2 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    Summary
                </button>
                <button type="button" @click="tab = 'output'" 
                    :class="tab === 'output' 
                        ? 'bg-gradient-to-r from-[#a38c29] via-[#b89635] to-[#a38c29] text-white shadow-sm font-black' 
                        : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'"
                    class="px-4 py-2 rounded-xl transition-all duration-200 flex items-center gap-2 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                    Output Tax (All)
                </button>
                <button type="button" @click="tab = 'extra_works'" 
                    :class="tab === 'extra_works' 
                        ? 'bg-gradient-to-r from-[#a38c29] via-[#b89635] to-[#a38c29] text-white shadow-sm font-black' 
                        : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'"
                    class="px-4 py-2 rounded-xl transition-all duration-200 flex items-center gap-2 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Extra Works
                </button>
                <!-- <button type="button" @click="tab = 'itc'" 
                    :class="tab === 'itc' 
                        ? 'bg-gradient-to-r from-[#a38c29] via-[#b89635] to-[#a38c29] text-white shadow-sm font-black' 
                        : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'"
                    class="px-4 py-2 rounded-xl transition-all duration-200 flex items-center gap-2 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                    Input Tax Credit
                </button> -->
                <button type="button" @click="tab = 'liability'" 
                    :class="tab === 'liability' 
                        ? 'bg-gradient-to-r from-[#a38c29] via-[#b89635] to-[#a38c29] text-white shadow-sm font-black' 
                        : 'text-slate-600 hover:text-slate-900 hover:bg-white/60'"
                    class="px-4 py-2 rounded-xl transition-all duration-200 flex items-center gap-2 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Tax Liability
                </button>
            </div>
            <div class="text-xs font-semibold text-slate-400 hidden sm:block">
                Showing statutory breakdown by tax category
            </div>
        </div>

        {{-- Tab 1: Summary Table --}}
        <div x-show="tab === 'summary'" class="overflow-x-auto rounded-xl border border-slate-200 shadow-2xs">
            <table class="w-full text-xs text-left">
                <thead>
                    <tr class="erp-table-header text-white border-b-2 border-slate-700 text-[10px] font-black uppercase tracking-widest shadow-xs">
                        <th class="px-5 py-3.5 text-white font-extrabold">Revenue Source / Tax Nature</th>
                        <th class="px-5 py-3.5 text-right text-white font-extrabold">Taxable Value (₹)</th>
                        <th class="px-5 py-3.5 text-right text-white font-extrabold">CGST (₹)</th>
                        <th class="px-5 py-3.5 text-right text-white font-extrabold">SGST (₹)</th>
                        <th class="px-5 py-3.5 text-right text-white font-extrabold">Total Tax (₹)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700 bg-white">
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-3.5 font-bold text-slate-900 flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                            <span>Sales & Unit Bookings</span>
                        </td>
                        <td class="px-5 py-3.5 text-right font-mono font-bold text-slate-900 cursor-help" :data-amt-words="salesTaxable">₹<span x-text="formatCurrency(salesTaxable)"></span></td>
                        <td class="px-5 py-3.5 text-right font-mono cursor-help" :data-amt-words="salesCgst">₹<span x-text="formatCurrency(salesCgst)"></span></td>
                        <td class="px-5 py-3.5 text-right font-mono cursor-help" :data-amt-words="salesSgst">₹<span x-text="formatCurrency(salesSgst)"></span></td>
                        <td class="px-5 py-3.5 text-right font-mono font-bold text-slate-900 cursor-help" :data-amt-words="salesTax">₹<span x-text="formatCurrency(salesTax)"></span></td>
                    </tr>
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-3.5 font-bold text-slate-900 flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#a38c29]"></span>
                            <span>Custom Alterations / Extra Works</span>
                        </td>
                        <td class="px-5 py-3.5 text-right font-mono font-bold text-slate-900 cursor-help" :data-amt-words="extraWorksTaxable">₹<span x-text="formatCurrency(extraWorksTaxable)"></span></td>
                        <td class="px-5 py-3.5 text-right font-mono cursor-help" :data-amt-words="extraWorksCgst">₹<span x-text="formatCurrency(extraWorksCgst)"></span></td>
                        <td class="px-5 py-3.5 text-right font-mono cursor-help" :data-amt-words="extraWorksSgst">₹<span x-text="formatCurrency(extraWorksSgst)"></span></td>
                        <td class="px-5 py-3.5 text-right font-mono font-bold text-slate-900 cursor-help" :data-amt-words="extraWorksTax">₹<span x-text="formatCurrency(extraWorksTax)"></span></td>
                    </tr>
                    <tr x-show="interTaxable > 0 || totalIgst > 0" class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-5 py-3.5 font-bold text-slate-900 flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                            <span>Inter-State (IGST)</span>
                        </td>
                        <td class="px-5 py-3.5 text-right font-mono font-bold text-slate-900 cursor-help" :data-amt-words="interTaxable">₹<span x-text="formatCurrency(interTaxable)"></span></td>
                        <td class="px-5 py-3.5 text-right font-mono text-slate-400 cursor-help" data-amt-words="0">0.00</td>
                        <td class="px-5 py-3.5 text-right font-mono text-slate-400 cursor-help" data-amt-words="0">0.00</td>
                        <td class="px-5 py-3.5 text-right font-mono font-bold text-slate-900 cursor-help" :data-amt-words="totalIgst">₹<span x-text="formatCurrency(totalIgst)"></span></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="bg-amber-50/80 border-t-2 border-[#a38c29] font-black text-slate-900 text-xs">
                        <td class="px-5 py-3.5 uppercase">Total</td>
                        <td class="px-5 py-3.5 text-right font-mono cursor-help" :data-amt-words="totalTaxableSales">₹<span x-text="formatCurrency(totalTaxableSales)">{{ number_format($gstStats['total_taxable_sales'] ?? $gstStats['total_taxable'], 2) }}</span></td>
                        <td class="px-5 py-3.5 text-right font-mono cursor-help" :data-amt-words="totalCgst">₹<span x-text="formatCurrency(totalCgst)">{{ number_format($gstStats['total_cgst'] ?? 0, 2) }}</span></td>
                        <td class="px-5 py-3.5 text-right font-mono cursor-help" :data-amt-words="totalSgst">₹<span x-text="formatCurrency(totalSgst)">{{ number_format($gstStats['total_sgst'] ?? 0, 2) }}</span></td>
                        <td class="px-5 py-3.5 text-right font-mono text-[#a38c29] text-sm cursor-help" :data-amt-words="outputTax">₹<span x-text="formatCurrency(outputTax)">{{ number_format($gstStats['output_tax'] ?? 0, 2) }}</span></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Tab 2, 3, 4: Detailed Transactions Log --}}
        <div x-show="tab !== 'summary'" class="bg-white rounded-2xl border border-slate-200 shadow-2xs">
            <div class="overflow-x-auto rounded-t-2xl">
                <table id="reportsTable" class="w-full text-xs text-left">
                    <thead>
                        <tr class="erp-table-header text-white border-b-2 border-slate-700 text-[10px] font-black uppercase tracking-widest shadow-xs">
                            <th class="px-4 py-3 text-white font-extrabold">Tax Nature / Section</th>
                            <th class="px-4 py-3 text-white font-extrabold">Invoice No</th>
                            <th class="px-4 py-3 text-center text-white font-extrabold">Date</th>
                            <th class="px-4 py-3 text-white font-extrabold">Customer / Entity</th>
                            <th class="px-4 py-3 text-right text-white font-extrabold">Taxable Base (₹)</th>
                            <th class="px-4 py-3 text-center text-white font-extrabold">GST (%)</th>
                            <th class="px-4 py-3 text-right text-white font-extrabold">GST Amount (₹)</th>
                            <th class="px-4 py-3 text-right text-white font-extrabold">Invoice Total (₹)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-mono text-slate-700 bg-white">
                        <template x-for="row in paginatedTabEntries" :key="row.id">
                            <tr class="hover:bg-slate-50 transition-colors font-medium">
                                <td class="px-4 py-2.5 font-sans">
                                    <span :class="row.tax_nature === 'output' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-purple-50 text-purple-700 border border-purple-200'" class="px-2.5 py-0.5 rounded text-[9px] font-black uppercase inline-block" x-text="row.type || 'GST'"></span>
                                </td>
                                <td class="px-4 py-2.5 font-bold text-slate-900" x-text="row.invoice_number || 'N/A'"></td>
                                <td class="px-4 py-2.5 text-center text-slate-500" x-text="row.date || ''"></td>
                                <td class="px-4 py-2.5 font-sans font-bold text-slate-900" x-text="row.entity_name || row.customer_name || 'N/A'"></td>
                                <td class="px-4 py-2.5 text-right font-bold text-slate-900 cursor-help" :data-amt-words="row.taxable_value" x-text="'₹' + formatCurrency(row.taxable_value)"></td>
                                <td class="px-4 py-2.5 text-center font-bold text-[#a38c29]" x-text="formatNumber(row.gst_rate) + '%'"></td>
                                <td class="px-4 py-2.5 text-right font-bold text-[#a38c29] cursor-help" :data-amt-words="row.total_tax" x-text="'₹' + formatCurrency(row.total_tax)"></td>
                                <td class="px-4 py-2.5 text-right font-bold text-slate-900 cursor-help" :data-amt-words="row.grand_total" x-text="'₹' + formatCurrency(row.grand_total)"></td>
                            </tr>
                        </template>
                        <tr x-show="tabFilteredEntries.length === 0">
                            <td colspan="8" class="px-6 py-10 text-center text-slate-400 italic">No GST tax transaction records found.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- ── Table Pagination (Polished ERP DataTable Bar) ── --}}
            <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl print:hidden" x-show="tabFilteredEntries.length > 0" style="display: none;">
                {{-- Left: Entries Info --}}
                <div class="flex flex-wrap items-center gap-3">
                    <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                        <span>
                            Showing
                            <span class="font-black text-slate-900 font-mono" x-text="tabFilteredEntries.length > 0 ? ((currentPage - 1) * getEffectivePerPage() + 1) : 0"></span>
                            –
                            <span class="font-black text-slate-900 font-mono" x-text="Math.min(currentPage * getEffectivePerPage(), tabFilteredEntries.length)"></span>
                            of
                            <span class="font-black text-[#8a7522] font-mono" x-text="tabFilteredEntries.length"></span>
                            entries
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

                        <template x-for="(p, idx) in getPageNumbers()" :key="'gstpg-' + idx + '-' + p">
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

        {{-- Notice Disclaimer Footer --}}
        <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 pt-2">
            <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>This report is for information purpose only and should not be considered as final GST return.</span>
        </div>
    </div>

{{-- Hidden Excel Export Table (inside gstReportApp scope so exports reflect active filters) --}}
<div class="hidden" style="display: none;">
    <table id="gstExcelTable" border="1" style="border-collapse: collapse; font-family: 'Calibri', 'Aptos', sans-serif; font-size: 10pt; border: 2.0pt solid #1e293b;">
        <colgroup>
            <col width="160" style="width: 120pt;" />
            <col width="140" style="width: 105pt;" />
            <col width="120" style="width: 90pt;" />
            <col width="240" style="width: 180pt;" />
            <col width="140" style="width: 105pt;" />
            <col width="80"  style="width: 60pt;" />
            <col width="140" style="width: 105pt;" />
            <col width="140" style="width: 105pt;" />
        </colgroup>
        <thead>
            <tr height="20" style="height: 20pt;" data-no-border="true">
                <th colspan="8" style="background-color: #ffffff; border: none;"></th>
            </tr>
            <tr height="30" style="height: 30pt;">
                <th colspan="8" bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 14pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">
                    HINDUSTAN ERP : GST & TAX STATUTORY REPORT
                </th>
            </tr>
            <tr height="25" style="height: 25pt;">
                <th colspan="8" bgcolor="#A38C29" style="background-color: #A38C29; color: #ffffff; font-weight: bold; font-size: 11pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">
                    TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD. — STATUTORY AUDIT
                </th>
            </tr>
            <tr height="15" style="height: 15pt;" data-no-border="true">
                <th colspan="8" style="background-color: #ffffff; border: none;"></th>
            </tr>
            <tr height="30" style="height: 30pt;">
                <th bgcolor="#1E293B" style="background-color: #1E293B; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Tax Nature / Section</th>
                <th bgcolor="#1E293B" style="background-color: #1E293B; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Invoice No</th>
                <th bgcolor="#1E293B" style="background-color: #1E293B; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">Date</th>
                <th bgcolor="#1E293B" style="background-color: #1E293B; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: left; vertical-align: middle; border: 1px solid #475569; padding-left: 8px;">Customer / Entity</th>
                <th bgcolor="#1E293B" style="background-color: #1E293B; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: right; vertical-align: middle; border: 1px solid #475569; padding-right: 8px;">Taxable Base (₹)</th>
                <th bgcolor="#1E293B" style="background-color: #1E293B; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569;">GST (%)</th>
                <th bgcolor="#1E293B" style="background-color: #1E293B; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: right; vertical-align: middle; border: 1px solid #475569; padding-right: 8px;">GST Amount (₹)</th>
                <th bgcolor="#1E293B" style="background-color: #1E293B; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: right; vertical-align: middle; border: 1px solid #475569; padding-right: 8px;">Invoice Total (₹)</th>
            </tr>
        </thead>
        <tbody>
            <template x-for="(row, index) in filteredEntries" :key="'excel_' + row.id">
                <tr height="25" style="height: 25pt;">
                    <td :bgcolor="index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'" :style="`background-color: ${index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; color: ${(row.tax_nature || 'output') === 'output' ? '#047857' : '#6B21A8'}; font-weight: bold; mso-number-format: '\\@';`" x-text="row.type || 'GST'"></td>
                    <td :bgcolor="index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'" :style="`background-color: ${index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; font-weight: bold; color: #000000; mso-number-format: '\\@';`" x-text="row.invoice_number || 'N/A'"></td>
                    <td :bgcolor="index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'" :style="`background-color: ${index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; color: #000000; mso-number-format: 'dd-mmm-yyyy';`" x-text="row.date || ''"></td>
                    <td :bgcolor="index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'" :style="`background-color: ${index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'}; text-align: left; vertical-align: middle; border: 0.5pt solid #cbd5e1; padding-left: 8px; font-weight: bold; color: #000000; mso-number-format: '\\@';`" x-text="row.entity_name || row.customer_name || 'N/A'"></td>
                    <td :bgcolor="index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'" :style="`background-color: ${index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'}; text-align: right; vertical-align: middle; border: 0.5pt solid #cbd5e1; padding-right: 8px; font-weight: bold; mso-number-format:'\\#\\,\\#\\#0\\.00'; color: #000000;`" x-text="row.taxable_value ?? 0"></td>
                    <td :bgcolor="index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'" :style="`background-color: ${index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'}; text-align: center; vertical-align: middle; border: 0.5pt solid #cbd5e1; font-weight: bold; mso-number-format:'0\\.0%'; color: #a38c29;`" x-text="(parseFloat(row.gst_rate) || 0) / 100"></td>
                    <td :bgcolor="index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'" :style="`background-color: ${index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'}; text-align: right; vertical-align: middle; border: 0.5pt solid #cbd5e1; padding-right: 8px; font-weight: bold; mso-number-format:'\\#\\,\\#\\#0\\.00'; color: #a38c29;`" x-text="row.total_tax ?? 0"></td>
                    <td :bgcolor="index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'" :style="`background-color: ${index % 2 === 1 ? '#F8FAFC' : '#FFFFFF'}; text-align: right; vertical-align: middle; border: 0.5pt solid #cbd5e1; padding-right: 8px; font-weight: bold; mso-number-format:'\\#\\,\\#\\#0\\.00'; color: #000000;`" x-text="row.grand_total ?? 0"></td>
                </tr>
            </template>
        </tbody>
        <tfoot>
            <template x-if="filteredEntries.length > 0">
                <tr height="30" style="height: 30pt;">
                    <td colspan="4" bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; text-align: left; vertical-align: middle; border: 1px solid #475569; padding-left: 8px; font-size: 11pt;">Total Combined GST Statutory Summary</td>
                    <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; text-align: right; vertical-align: middle; border: 1px solid #475569; padding-right: 8px; font-size: 11pt; mso-number-format:'\#\,\#\#0\.00';" x-text="totalTaxableSales"></td>
                    <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #475569; font-size: 11pt;">—</td>
                    <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; text-align: right; vertical-align: middle; border: 1px solid #475569; padding-right: 8px; font-size: 11pt; mso-number-format:'\#\,\#\#0\.00';" x-text="outputTax"></td>
                    <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; text-align: right; vertical-align: middle; border: 1px solid #475569; padding-right: 8px; font-size: 11pt; mso-number-format:'\#\,\#\#0\.00';" x-text="totalTaxableSales + outputTax"></td>
                </tr>
            </template>
        </tfoot>
    </table>
</div>
</div>

@include('reports.partials.script')
@include('partials.amount-words-tooltip')

</x-erp-layout>
