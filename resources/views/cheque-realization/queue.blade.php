<x-erp-layout title="Cheque Clearance Queue" headerTitle="Cheque Clearance Queue">

    {{-- ExcelJS CDN Library for Client-side Excel Export --}}
    <script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>
    <script>
        window.__chequeExistingRefs = @json($existingBankReferences ?? []);
    </script>

    <div class="max-w-[1800px] mx-auto space-y-6" x-data="{
        processModalOpen: false,
        viewModalOpen: false,
        replaceModalOpen: false,
        logsModalOpen: false,
        targetReceipt: null,
        viewReceipt: null,
        replaceReceipt: null,
        logsReceipt: null,
        selectedStatusId: '',
        statusName: '',
        selectedBankId: '',
        remarksText: '',
        penaltyAmountVal: '',
        banks: {{ json_encode($companyBankAccounts->map->only('id', 'bank_name', 'account_name', 'account_number', 'branch_name', 'current_balance', 'opening_balance')) }},
        chequeStatuses: {{ json_encode($chequeStatuses->map->only('id', 'name', 'system_name')) }},
        formAction: '#',
        replaceFormAction: '#',
        replaceForm: {
            new_cheque_no: '',
            new_bank_name: '',
            new_cheque_date: '{{ date('Y-m-d') }}',
            replacement_date: '{{ date('Y-m-d') }}',
            new_status: 'PENDING',
            company_bank_account_id: '',
            installment_id: '',
            reason: ''
        },
        replaceErrors: {},
        
        modalBankOpen: false,
        modalBankSearch: '',

        openViewModal(r) {
            this.viewReceipt = r;
            this.viewModalOpen = true;
        },

        openLogsModal(r) {
            this.logsReceipt = r;
            this.logsModalOpen = true;
        },

        openProcessFromView() {
            let r = this.viewReceipt;
            this.viewModalOpen = false;
            if (r && !r.is_terminal && !r.is_replaced && !r.is_cleared && r.realization_status !== 'realized') {
                this.openProcessModal(r);
            }
        },

        openReplaceFromView() {
            let r = this.viewReceipt;
            this.viewModalOpen = false;
            if (r && r.is_replaceable) {
                this.openReplaceModal(r);
            }
        },

        openReplaceModal(r) {
            if (!r || !r.is_replaceable) return;
            this.replaceReceipt = r;
            const targetId = r.cheque_id || r.id;
            this.replaceFormAction = `{{ url('cheque-realization') }}/${targetId}/replace`;
            const todayStr = '{{ date('Y-m-d') }}';
            const defChqDate = r.reopened_emi_due_date || todayStr;
            const rawOldBank = (r.customer_bank && r.customer_bank !== '—') ? r.customer_bank : ((r.drawee_bank && r.drawee_bank !== '—') ? r.drawee_bank : '');
            const matchedCustomerBank = (this.customerBanksList || []).find(b => String(b).trim().toLowerCase() === String(rawOldBank).trim().toLowerCase()) || '';
            this.replaceForm = {
                new_cheque_no: '',
                new_bank_name: matchedCustomerBank,
                new_cheque_date: defChqDate,
                replacement_date: todayStr,
                new_status: (defChqDate > todayStr) ? 'PDC' : 'PENDING',
                company_bank_account_id: r.company_bank_account_id || (this.banks && this.banks.length > 0 ? this.banks[0].id : ''),
                installment_id: r.reopened_emi_id || r.milestone_id || '',
                reason: ''
            };
            this.replaceErrors = {};
            this.replaceModalOpen = true;
        },

        syncReplacementStatusFromDate() {
            if (this.replaceForm.new_cheque_date && this.replaceForm.replacement_date) {
                this.replaceForm.new_status = (this.replaceForm.new_cheque_date > this.replaceForm.replacement_date) ? 'PDC' : 'PENDING';
            }
        },

        validateAndSubmitReplaceForm(event) {
            this.replaceErrors = {};
            let hasErr = false;
            if (!this.replaceForm.new_cheque_no || !this.replaceForm.new_cheque_no.trim()) {
                this.replaceErrors.new_cheque_no = 'Please enter the New Cheque No.';
                hasErr = true;
            }
            if (!this.replaceForm.new_bank_name || !this.replaceForm.new_bank_name.trim()) {
                this.replaceErrors.new_bank_name = 'Please select the New Bank Name.';
                hasErr = true;
            }
            if (!this.replaceForm.new_cheque_date) {
                this.replaceErrors.new_cheque_date = 'Please select the New Cheque Date.';
                hasErr = true;
            }
            if (!this.replaceForm.replacement_date) {
                this.replaceErrors.replacement_date = 'Please select the Replacement Date.';
                hasErr = true;
            }
            if (!this.replaceForm.reason || !this.replaceForm.reason.trim()) {
                this.replaceErrors.reason = 'Please enter Reason / Remarks.';
                hasErr = true;
            }
            if (hasErr) return false;
            event.target.submit();
        },

        get filteredModalBanks() {
            const list = this.banks || [];
            if (!this.modalBankSearch || !this.modalBankSearch.trim()) return list;
            const q = this.modalBankSearch.toLowerCase().trim();
            return list.filter(b => 
                (b.bank_name && b.bank_name.toLowerCase().includes(q)) ||
                (b.account_name && b.account_name.toLowerCase().includes(q)) ||
                (b.account_number && b.account_number.toLowerCase().includes(q)) ||
                (b.branch_name && b.branch_name.toLowerCase().includes(q))
            );
        },

        get modalSelectedBankObj() {
            if (!this.selectedBankId) return null;
            return this.banks.find(b => String(b.id) === String(this.selectedBankId)) || null;
        },
        
        get selectedBankObj() {
            if (!this.selectedBankId) return null;
            return this.banks.find(b => String(b.id) === String(this.selectedBankId)) || null;
        },

        get selectedBankBalance() {
            const b = this.selectedBankObj;
            if (!b) return 0;
            return Number(b.current_balance !== null && b.current_balance !== undefined ? b.current_balance : (b.opening_balance || 0));
        },

        get receiptAmount() {
            return this.targetReceipt ? Number(this.targetReceipt.amount || 0) : 0;
        },

        get bankBalanceAfterRealization() {
            if (['bounced', 'cancelled'].includes(this.statusName)) {
                return this.selectedBankBalance;
            }
            return this.selectedBankBalance + this.receiptAmount;
        },
        
        projectsList: {{ Js::from(($projects ?? collect())->map(fn($p) => ['id' => (string)$p->id, 'name' => $p->name, 'is_active' => (bool)($p->is_active ?? false)])->values()) }},
        customerBanksList: {{ Js::from(($banks ?? collect())->pluck('bank_name')->values()) }},
        kpiReceiptsList: {{ Js::from($allKpiReceipts ?? []) }},
        allReceipts: {{ json_encode($allReceiptsFormatted) }},
        filters: {
            project_id: '{{ $defaultProjectId ?? '' }}',
            customer_id: '{{ request('customer_id') }}',
            company_bank_account_id: '{{ request('company_bank_account_id') }}',
            status: '{{ request('status') }}',
            payment_mode: '{{ request('payment_mode') }}',
            financial_year: '{{ request('financial_year') }}',
            date_from: '{{ request('date_from') }}',
            date_to: '{{ request('date_to') }}',
        },
        getSelectedProjectName() {
            if (!this.filters.project_id) return 'All Projects';
            const p = (this.projectsList || []).find(pr => String(pr.id) === String(this.filters.project_id));
            return p ? p.name : 'All Projects';
        },
        get kpiScopedReceipts() {
            const list = this.kpiReceiptsList || [];
            if (!this.filters.project_id) return list;
            return list.filter(r => String(r.project_id ?? '') === String(this.filters.project_id));
        },
        get kpiPendingCount() {
            return this.kpiScopedReceipts.filter(r => ['pending', 'cheque_in_hand', 'deposited', 'in_clearing'].includes(String(r.realization_status || '').toLowerCase())).length;
        },
        get kpiPendingAmount() {
            return this.kpiScopedReceipts
                .filter(r => ['pending', 'cheque_in_hand', 'deposited', 'in_clearing'].includes(String(r.realization_status || '').toLowerCase()))
                .reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0);
        },
        get kpiInProgressCount() {
            return this.kpiScopedReceipts.filter(r => ['cheque_in_hand', 'deposited', 'in_clearing'].includes(String(r.realization_status || '').toLowerCase())).length;
        },
        get kpiInProgressAmount() {
            return this.kpiScopedReceipts
                .filter(r => ['cheque_in_hand', 'deposited', 'in_clearing'].includes(String(r.realization_status || '').toLowerCase()))
                .reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0);
        },
        get kpiRealizedCount() {
            return this.kpiScopedReceipts.filter(r => String(r.realization_status || '').toLowerCase() === 'realized').length;
        },
        get kpiRealizedAmount() {
            const gross = this.kpiScopedReceipts
                .filter(r => String(r.realization_status || '').toLowerCase() === 'realized')
                .reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0);
            const refundDeduct = !this.filters.project_id ? {{ (float)($totalRefundsPaid ?? 0) }} : 0;
            return Math.max(0, gross - refundDeduct);
        },
        get kpiBouncedCount() {
            return this.kpiScopedReceipts.filter(r => String(r.realization_status || '').toLowerCase() === 'bounced').length;
        },
        get kpiBouncedAmount() {
            return this.kpiScopedReceipts
                .filter(r => String(r.realization_status || '').toLowerCase() === 'bounced')
                .reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0);
        },
        currentPage: 1,
        perPage: 25,
        isLoading: false,
        _loadingTimer: null,
        fyDropdownOpen: false,
        fySearch: '',
        financialYearsList: [
            { value: '2026-27', label: 'FY 2026-27', from: '2026-04-01', to: '2027-03-31', range: 'Apr 26 - Mar 27' },
            { value: '2025-26', label: 'FY 2025-26', from: '2025-04-01', to: '2026-03-31', range: 'Apr 25 - Mar 26' },
            { value: '2024-25', label: 'FY 2024-25', from: '2024-04-01', to: '2025-03-31', range: 'Apr 24 - Mar 25' },
            { value: '2023-24', label: 'FY 2023-24', from: '2023-04-01', to: '2024-03-31', range: 'Apr 23 - Mar 24' },
            { value: '2022-23', label: 'FY 2022-23', from: '2022-04-01', to: '2023-03-31', range: 'Apr 22 - Mar 23' },
            { value: '2021-22', label: 'FY 2021-22', from: '2021-04-01', to: '2022-03-31', range: 'Apr 21 - Mar 22' },
            { value: '2020-21', label: 'FY 2020-21', from: '2020-04-01', to: '2021-03-31', range: 'Apr 20 - Mar 21' },
            { value: '2019-20', label: 'FY 2019-20', from: '2019-04-01', to: '2020-03-31', range: 'Apr 19 - Mar 20' },
            { value: '2018-19', label: 'FY 2018-19', from: '2018-04-01', to: '2019-03-31', range: 'Apr 18 - Mar 19' },
            { value: '2017-18', label: 'FY 2017-18', from: '2017-04-01', to: '2018-03-31', range: 'Apr 17 - Mar 18' },
            { value: '2016-17', label: 'FY 2016-17', from: '2016-04-01', to: '2017-03-31', range: 'Apr 16 - Mar 17' },
            { value: '2015-16', label: 'FY 2015-16', from: '2015-04-01', to: '2016-03-31', range: 'Apr 15 - Mar 16' },
            { value: '2014-15', label: 'FY 2014-15', from: '2014-04-01', to: '2015-03-31', range: 'Apr 14 - Mar 15' }
        ],
        get filteredFinancialYears() {
            if (!this.fySearch || !this.fySearch.trim()) return this.financialYearsList;
            const q = this.fySearch.toLowerCase().trim();
            return this.financialYearsList.filter(fy => 
                fy.label.toLowerCase().includes(q) || 
                fy.value.toLowerCase().includes(q) || 
                (fy.range && fy.range.toLowerCase().includes(q))
            );
        },
        getSelectedFyName() {
            if (!this.filters.financial_year || this.filters.financial_year === 'All') return 'All FY';
            if (this.filters.financial_year === 'Custom') return 'Custom Date';
            const found = this.financialYearsList.find(x => x.value === this.filters.financial_year);
            return found ? found.label : ('FY ' + this.filters.financial_year);
        },
        selectFinancialYear(fyVal) {
            this.filters.financial_year = fyVal;
            this.fyDropdownOpen = false;
            if (fyVal === 'All') {
                this.filters.date_from = '';
                this.filters.date_to = '';
                this.currentPage = 1;
                this.triggerLoading();
            } else if (fyVal === 'Custom') {
                const fromEl = document.getElementById('queueDateFromInput');
                if (fromEl) fromEl.focus();
            } else {
                const found = this.financialYearsList.find(x => x.value === fyVal);
                if (found) {
                    this.filters.date_from = found.from;
                    this.filters.date_to = found.to;
                    this.currentPage = 1;
                    this.triggerLoading();
                }
            }
        },
        submitCustomDates() {
            if (this.filters.date_from && this.filters.date_to) {
                const matched = this.financialYearsList.find(x => x.from === this.filters.date_from && x.to === this.filters.date_to);
                this.filters.financial_year = matched ? matched.value : 'Custom';
            } else {
                this.filters.financial_year = 'Custom';
            }
            this.currentPage = 1;
            this.triggerLoading();
        },
        triggerLoading(cb = null) {
            if (this._loadingTimer) clearTimeout(this._loadingTimer);
            this.isLoading = true;
            this._loadingTimer = setTimeout(() => {
                if (typeof cb === 'function') cb();
                this.isLoading = false;
                this._loadingTimer = null;
            }, 250);
        },
        
        get filteredReceipts() {
            return this.allReceipts.filter(r => {
                if (this.filters.project_id && String(r.project_id ?? '') !== String(this.filters.project_id)) return false;
                if (this.filters.customer_id && String(r.customer_id) !== String(this.filters.customer_id)) return false;
                if (this.filters.company_bank_account_id && String(r.company_bank_account_id) !== String(this.filters.company_bank_account_id)) return false;
                if (this.filters.status && r.realization_status !== this.filters.status) return false;
                if (this.filters.payment_mode && r.payment_mode !== this.filters.payment_mode) return false;
                if (this.filters.date_from && r.date && r.date < this.filters.date_from) return false;
                if (this.filters.date_to && r.date && r.date > this.filters.date_to) return false;
                return true;
            });
        },
        
        get totalPages() {
            return Math.ceil(this.filteredReceipts.length / this.perPage) || 1;
        },
        
        get paginatedReceipts() {
            const start = (this.currentPage - 1) * this.perPage;
            return this.filteredReceipts.slice(start, start + this.perPage);
        },
        
        formErrors: {
            selectedStatusId: '',
            realization_date: '',
            company_bank_account_id: '',
            bank_reference_no: '',
            remarks: '',
        },
        realizationDateVal: '{{ date('Y-m-d') }}',
        bankRefNoVal: '',
        existingBankReferences: window.__chequeExistingRefs || {},
        validateBankReferenceNo() {
            if (['bounced', 'cancelled'].includes(this.statusName)) {
                this.formErrors.bank_reference_no = '';
                return true;
            }
            const raw = String(this.bankRefNoVal || '').trim();
            if (!raw) {
                this.formErrors.bank_reference_no = '';
                return true;
            }
            const norm = raw.toLowerCase();
            const currentReceiptId = Number(this.targetReceipt?.receipt_id || this.targetReceipt?.id || 0);
            const ownerIds = (this.existingBankReferences && this.existingBankReferences[norm]) || [];
            const dupInGlobal = Array.isArray(ownerIds) && ownerIds.some(oid => Number(oid) !== currentReceiptId);
            const dupInLoaded = Array.isArray(this.allReceipts) && this.allReceipts.some(r =>
                Number(r.receipt_id || r.id || 0) !== currentReceiptId &&
                (
                    String(r.bank_reference_no || '').trim().toLowerCase() === norm ||
                    String(r.cheque_no || '').trim().toLowerCase() === norm
                )
            );
            if (dupInGlobal || dupInLoaded) {
                this.formErrors.bank_reference_no = 'This reference number already exists.';
                return false;
            }
            this.formErrors.bank_reference_no = '';
            return true;
        },
        
        resetFilters() {
            this.filters = {
                project_id: '{{ $defaultProjectId ?? '' }}',
                customer_id: '',
                company_bank_account_id: '',
                status: '',
                payment_mode: '',
                financial_year: '',
                date_from: '',
                date_to: '',
            };
            this.currentPage = 1;
            this.triggerLoading();
        },
        
        openProcessModal(r) { 
            this.targetReceipt = {
                ...r,
                instrument_date: r.cheque_date_formatted || r.date_formatted || 'N/A'
            };
            this.selectedBankId = r.company_bank_account_id || (this.banks && this.banks.length > 0 ? this.banks[0].id : '');
            this.remarksText = r.remarksText || '';
            this.penaltyAmountVal = '';
            this.bankRefNoVal = r.bank_reference_no || '';
            this.realizationDateVal = '{{ date('Y-m-d') }}';
            this.formErrors = {
                selectedStatusId: '',
                realization_date: '',
                company_bank_account_id: '',
                bank_reference_no: '',
                remarks: '',
            };
            
            let statusLower = (r.realization_status || '').replace(/_/g, ' ').toLowerCase();
            let matched = this.chequeStatuses.find(s => s.name.toLowerCase() === statusLower || s.system_name === r.realization_status);
            this.selectedStatusId = matched ? matched.id : '';
            this.modalBankOpen = false;
            this.modalBankSearch = '';
            this.updateStatusName();
            
            this.processModalOpen = true; 
        },
        
        updateStatusName() {
            let status = this.chequeStatuses.find(s => s.id == this.selectedStatusId);
            this.statusName = status ? status.name.toLowerCase() : '';
            
            if(!this.targetReceipt) return;
            
            if(this.statusName === 'realized') {
                this.formAction = `{{ url('cheque-realization') }}/${this.targetReceipt.id}/realize`;
            } else if(this.statusName === 'bounced') {
                this.formAction = `{{ url('cheque-realization') }}/${this.targetReceipt.id}/bounced`;
            } else {
                this.formAction = `{{ url('cheque-realization') }}/${this.targetReceipt.id}/advance-status`;
            }
        },
        
        get mappedNewStatus() {
            const map = {'pending': 'pending', 'cancelled': 'cancelled', 'cheque in hand': 'cheque_in_hand', 'deposited': 'deposited', 'in clearing': 'in_clearing'};
            return map[this.statusName] || '';
        },

        validateAndSubmitProcessForm(event) {
            this.formErrors = {
                selectedStatusId: '',
                realization_date: '',
                company_bank_account_id: '',
                bank_reference_no: '',
                remarks: '',
            };

            let hasError = false;

            if (!this.selectedStatusId) {
                this.formErrors.selectedStatusId = 'Please select a target status.';
                hasError = true;
            }

            if (!this.realizationDateVal) {
                this.formErrors.realization_date = 'Please select the date.';
                hasError = true;
            }

            if (['bounced', 'cancelled'].includes(this.statusName)) {
                if (!this.remarksText || !this.remarksText.trim()) {
                    this.formErrors.remarks = 'Please enter the reason for ' + this.statusName + '.';
                    hasError = true;
                }
            } else {
                if (!this.selectedBankId) {
                    this.formErrors.company_bank_account_id = 'Please fill out this field.';
                    hasError = true;
                }
                if (!this.bankRefNoVal || !this.bankRefNoVal.trim()) {
                    this.formErrors.bank_reference_no = 'Please fill out this field.';
                    hasError = true;
                } else if (!this.validateBankReferenceNo()) {
                    hasError = true;
                }
            }

            if (hasError) {
                return false;
            }

            event.target.submit();
        },

        formatDateForExcel(d) {
            if (!d) return '—';
            const dateObj = new Date(d);
            if (isNaN(dateObj.getTime())) return d;
            return dateObj.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
        },

        exportToPdf() {
            const params = new URLSearchParams();
            const isRealizedTab = '{{ request()->routeIs('cheque-realization.realized') ? '1' : '0' }}' === '1';
            params.set('scope', isRealizedTab ? 'realized' : 'queue');
            if (this.filters.project_id) params.set('project_id', String(this.filters.project_id));
            if (this.filters.customer_id) params.set('customer_id', String(this.filters.customer_id));
            if (this.filters.company_bank_account_id) params.set('company_bank_account_id', String(this.filters.company_bank_account_id));
            if (this.filters.status) params.set('status', String(this.filters.status));
            if (this.filters.payment_mode) params.set('payment_mode', String(this.filters.payment_mode));
            if (this.filters.financial_year) params.set('financial_year', String(this.filters.financial_year));
            if (this.filters.date_from) params.set('date_from', String(this.filters.date_from));
            if (this.filters.date_to) params.set('date_to', String(this.filters.date_to));
            window.open('{{ route('cheque-realization.export_pdf') }}?' + params.toString(), '_blank');
        },

        async exportToExcel() {
            try {
                if (typeof ExcelJS === 'undefined') {
                    alert('ExcelJS library is still loading. Please wait a moment and try again.');
                    return;
                }

                const list = this.filteredReceipts;
                if (!list || list.length === 0) {
                    alert('No instruments available to export for the current filters.');
                    return;
                }

                // 1. Initialize Workbook & Worksheet
                const workbook = new ExcelJS.Workbook();
                workbook.creator = 'TABASCO ERP';
                workbook.created = new Date();

                const isRealizedTab = '{{ request()->routeIs('cheque-realization.realized') ? '1' : '0' }}' === '1';
                const sheetTitle = isRealizedTab ? 'Realized Instruments' : 'Clearance Queue';
                const worksheet = workbook.addWorksheet(sheetTitle, {
                    views: [{ showGridLines: true }]
                });

                // 2. Report Header Titles
                const reportTitleText = isRealizedTab
                    ? 'TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD. - REALIZED INSTRUMENTS REGISTER'
                    : 'TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD. - CHEQUE CLEARANCE QUEUE REGISTER';

                const nowStr = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) + ', ' + new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
                const modeFilterText = this.filters.payment_mode ? this.filters.payment_mode : 'All Modes';
                const statusFilterText = this.filters.status ? this.filters.status.toUpperCase() : (isRealizedTab ? 'REALIZED' : 'AWAITING CLEARANCE');
                const subtitleText = `Scope: ${statusFilterText} | Payment Mode: ${modeFilterText} | Total Instruments: ${list.length} | Generated On: ${nowStr}`;

                // 3. Column Definitions (12 Columns)
                worksheet.columns = [
                    { key: 'sl', width: 10 },                   // A: SL NO
                    { key: 'ref', width: 22 },                  // B: RECEIPT NO.
                    { key: 'receipt_date', width: 18 },         // C: RECEIPT DATE
                    { key: 'cheque_date', width: 18 },          // D: CHEQUE DATE
                    { key: 'customer', width: 32 },             // E: CUSTOMER NAME
                    { key: 'unit', width: 20 },                 // F: UNIT
                    { key: 'company_bank', width: 34 },         // G: COMPANY BANK ACCOUNT
                    { key: 'customer_bank', width: 26 },        // H: CUSTOMER / DRAWEE BANK
                    { key: 'amount', width: 24 },               // I: AMOUNT (₹)
                    { key: 'mode', width: 18 },                 // J: PAYMENT MODE
                    { key: 'status', width: 22 },               // K: CLEARANCE STATUS
                    { key: 'bank_ref', width: 24 }              // L: REF / CHEQUE NO.
                ];

                const thinBorder = {
                    top: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                    left: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                    bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                    right: { style: 'thin', color: { argb: 'FFCBD5E1' } }
                };

                const headerBorder = {
                    top: { style: 'thin', color: { argb: 'FF475569' } },
                    left: { style: 'thin', color: { argb: 'FF475569' } },
                    bottom: { style: 'thin', color: { argb: 'FF475569' } },
                    right: { style: 'thin', color: { argb: 'FF475569' } }
                };

                // Row 1: Spacer
                worksheet.addRow([]);
                worksheet.getRow(1).height = 14;

                // Row 2: Top Title Banner (Navy Slate #2C3E50)
                worksheet.mergeCells('A2:L2');
                const row2 = worksheet.getRow(2);
                row2.height = 36;
                const cellA2 = worksheet.getCell('A2');
                cellA2.value = reportTitleText;
                cellA2.font = { name: 'Calibri', size: 14, bold: true, color: { argb: 'FFFFFFFF' } };
                cellA2.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= 12; c++) {
                    worksheet.getCell(2, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                    worksheet.getCell(2, c).border = headerBorder;
                }

                // Row 3: Subtitle Banner (Cyan/Ocean Blue #007398)
                worksheet.mergeCells('A3:L3');
                const row3 = worksheet.getRow(3);
                row3.height = 25;
                const cellA3 = worksheet.getCell('A3');
                cellA3.value = subtitleText;
                cellA3.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                cellA3.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                for (let c = 1; c <= 12; c++) {
                    worksheet.getCell(3, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF007398' } };
                    worksheet.getCell(3, c).border = headerBorder;
                }

                // Row 4: Spacer
                worksheet.addRow([]);
                worksheet.getRow(4).height = 10;

                // Row 5: Table Header Row (Slate #34495E)
                const headerTitles = [
                    'SL NO',
                    'RECEIPT NO.',
                    'RECEIPT DATE',
                    'CHEQUE DATE',
                    'CUSTOMER NAME',
                    'UNIT',
                    'COMPANY BANK ACCOUNT',
                    'CUSTOMER / DRAWEE BANK',
                    'AMOUNT (₹)',
                    'PAYMENT MODE',
                    'CLEARANCE STATUS',
                    'REF / CHEQUE NO.'
                ];
                const row5 = worksheet.addRow(headerTitles);
                row5.height = 30;
                for (let c = 1; c <= 12; c++) {
                    const hCell = worksheet.getCell(5, c);
                    hCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF34495E' } };
                    hCell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                    hCell.border = headerBorder;
                    hCell.alignment = {
                        horizontal: 'center',
                        vertical: 'middle',
                        wrapText: true
                    };
                }

                // Data Rows (Row 6+)
                let totalAmount = 0;
                let currentRowNum = 6;

                list.forEach((r, idx) => {
                    const isEven = idx % 2 === 0;
                    const rowBg = isEven ? 'FFFFFFFF' : 'FFF0F8FF';

                    const amountNum = parseFloat(r.amount) || 0;
                    totalAmount += amountNum;

                    const receiptDateFormatted = r.date_formatted || this.formatDateForExcel(r.date);
                    const chequeDateFormatted = r.cheque_date_formatted || (r.cheque_date ? this.formatDateForExcel(r.cheque_date) : '—');
                    let unitDisplay = '—';
                    if (r.unit_number && r.unit_number !== '—') {
                        const uStr = String(r.unit_number).trim();
                        unitDisplay = uStr.toLowerCase().startsWith('unit') ? uStr : 'Unit ' + uStr;
                    }
                    
                    const compBankDisplay = r.company_bank_account_name && r.company_bank_account_name !== '—'
                        ? (r.company_bank_account_name + (r.company_bank_account_number ? ' (A/C: ' + r.company_bank_account_number + ')' : ''))
                        : '—Not Assigned—';
                    const custBankDisplay = r.customer_bank || r.drawee_bank || '—';
                    const statusLabel = r.status_display_name || (r.realization_status ? r.realization_status.toUpperCase() : 'PENDING');
                    const refCheque = r.bank_reference_no || r.ref || '—';

                    const mainRowNum = currentRowNum++;
                    worksheet.addRow([
                        idx + 1,
                        r.ref || r.receipt_no || '—',
                        receiptDateFormatted,
                        chequeDateFormatted,
                        r.customer_name || 'General Payer',
                        unitDisplay,
                        compBankDisplay,
                        custBankDisplay,
                        amountNum,
                        r.payment_mode || 'Cheque',
                        statusLabel,
                        refCheque
                    ]);
                    worksheet.getRow(mainRowNum).height = 25;

                    for (let c = 1; c <= 12; c++) {
                        const cell = worksheet.getCell(mainRowNum, c);
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: rowBg } };
                        cell.border = thinBorder;
                        cell.font = {
                            name: 'Calibri',
                            size: 10,
                            bold: (c === 1 || c === 2 || c === 9 || c === 11),
                            color: {
                                argb: (c === 9 ? 'FF047857' : (c === 11 ? (statusLabel.includes('BOUNCED') ? 'FFB91C1C' : 'FF0F172A') : 'FF000000'))
                            }
                        };
                        cell.alignment = {
                            horizontal: 'center',
                            vertical: 'middle',
                            wrapText: true
                        };
                        if (c === 9) {
                            cell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                        }
                    }
                });

                // Total Summary Row
                const totalRowNum = currentRowNum;
                worksheet.mergeCells(`A${totalRowNum}:H${totalRowNum}`);
                const totalRow = worksheet.getRow(totalRowNum);
                totalRow.height = 34;

                const labelCell = worksheet.getCell(`A${totalRowNum}`);
                labelCell.value = `GRAND TOTAL (${list.length} INSTRUMENTS):`;
                labelCell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
                labelCell.alignment = { horizontal: 'center', vertical: 'middle' };
                for (let c = 1; c <= 8; c++) {
                    worksheet.getCell(totalRowNum, c).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                    worksheet.getCell(totalRowNum, c).border = headerBorder;
                }

                // Col I (9): Total Amount
                const totAmtCell = worksheet.getCell(totalRowNum, 9);
                totAmtCell.value = totalAmount;
                totAmtCell.numFormat = '#,##0.00;[Red]-#,##0.00;0.00';
                totAmtCell.font = { name: 'Calibri', size: 12, bold: true, color: { argb: 'FFFFFFFF' } };
                totAmtCell.alignment = { horizontal: 'center', vertical: 'middle' };
                totAmtCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                totAmtCell.border = headerBorder;

                // Col J..L (10..12): Blank fill
                for (let c = 10; c <= 12; c++) {
                    const emptyCell = worksheet.getCell(totalRowNum, c);
                    emptyCell.value = '';
                    emptyCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF2C3E50' } };
                    emptyCell.border = headerBorder;
                }

                // Download XLSX (No date appended to filename as requested)
                const buffer = await workbook.xlsx.writeBuffer();
                const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                const url = window.URL.createObjectURL(blob);
                const anchor = document.createElement('a');
                anchor.href = url;
                anchor.download = isRealizedTab ? 'Realized_Instruments_Register.xlsx' : 'Cheque_Clearance_Queue_Register.xlsx';
                anchor.click();
                window.URL.revokeObjectURL(url);
            } catch (err) {
                console.error('Excel Export Error:', err);
                alert('An error occurred while generating the Excel report: ' + err.message);
            }
        }
    }">

        {{-- Flash Notifications --}}
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold uppercase tracking-wide flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>{{ session('success') }}</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900 font-black">✕</button>
            </div>
        @endif
        @if(session('error'))
            <div x-data="{ showWarningModal: true }" x-show="showWarningModal" 
                 class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs" 
                 style="display: none;" 
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95">
                <div class="w-full max-w-md bg-white rounded-2xl overflow-hidden shadow-2xl flex flex-col" @click.away="showWarningModal = false">
                    <div class="bg-[#1c1716] px-6 py-4 text-white flex items-center justify-between">
                        <div class="space-y-1">
                            <span class="px-2.5 py-0.5 rounded-md bg-rose-500/20 text-rose-400 text-[10px] font-extrabold uppercase tracking-widest inline-block">WARNING</span>
                        </div>
                        <button type="button" @click="showWarningModal = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0">✕</button>
                    </div>
                    
                    <div class="p-6 space-y-5 text-slate-700 text-xs pb-10">
                        <p class="font-bold text-slate-900 text-sm">
                            Cannot process this cheque realization.
                        </p>
                        
                        <div class="p-4 bg-amber-50/80 border border-amber-200 rounded-2xl space-y-2 text-amber-900 shadow-2xs">
                            <p class="font-extrabold uppercase tracking-wider text-[11px] text-amber-800 flex items-center gap-1.5">
                                <span>⚠️ REALIZATION BLOCKED</span>
                            </p>
                            <ul class="list-disc list-inside space-y-1.5 text-[12px] text-slate-700 font-medium leading-relaxed mt-2">
                                <li>{{ session('error') }}</li>
                                <li>Please clear them sequentially to maintain accurate ledger balances.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        @if($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-bold uppercase tracking-wide shadow-xs mb-4">
                <div class="flex items-center gap-2 mb-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Validation Errors:</span>
                </div>
                <ul class="list-disc pl-8 lowercase normal-case text-[11px] font-medium space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ── TOP EXECUTIVE KPI SUMMARY CARDS GRID ── --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Card 1: Uncleared Instruments Amount --}}
            <a href="{{ route('cheque-realization.queue') }}"
               class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#a38c29]/50 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(163,140,41,0.15)] cursor-pointer block h-full">
                <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] border border-[#a38c29]/20 transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Uncleared Amount</span>
                    </div>
                    <span class="shrink-0 whitespace-nowrap text-[9px] text-slate-600 font-bold bg-slate-50 px-2 py-0.5 rounded-md border border-slate-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-[#a38c29]/50 group-hover:text-[#a38c29] group-hover:bg-[#a38c29]/5"
                          x-text="kpiPendingCount + ' Pending'">
                        {{ $totalPendingCount ?? 0 }} Pending
                    </span>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-slate-900 font-mono tracking-tight block group-hover:text-[#a38c29] transition-colors duration-300">
                        <span class="inline-block cursor-help"
                              :data-amt-words="Number(kpiPendingAmount || 0)"
                              x-text="'₹' + Number(kpiPendingAmount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })">
                            ₹{{ number_format($totalPendingAmount ?? 0, 2) }}
                        </span>
                    </span>
                    <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Awaiting deposit & bank realization</p>
                </div>
            </a>

            {{-- Card 2: In Clearing / Deposited --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-amber-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-amber-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(245,158,11,0.15)] cursor-default h-full">
                <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-amber-50 flex items-center justify-center text-amber-600 border border-amber-100/60 transition-all duration-300 group-hover:bg-amber-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">In Clearing</span>
                    </div>
                    <span class="shrink-0 whitespace-nowrap text-[9px] text-amber-700 font-bold bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-amber-300 group-hover:bg-amber-100/60"
                          x-text="kpiInProgressCount + ' In Transit'">
                        {{ $inProgressCount ?? 0 }} In Transit
                    </span>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-amber-600 font-mono tracking-tight block group-hover:text-amber-700 transition-colors duration-300">
                        <span class="inline-block cursor-help"
                              :data-amt-words="Number(kpiInProgressAmount || 0)"
                              x-text="'₹' + Number(kpiInProgressAmount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })">
                            ₹{{ number_format($inProgressAmount ?? 0, 2) }}
                        </span>
                    </span>
                    <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Instruments in hand or sent to bank</p>
                </div>
            </div>

            {{-- Card 3: Total Realized Collections --}}
            <a href="{{ route('cheque-realization.realized') }}"
               class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-emerald-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(16,185,129,0.15)] cursor-pointer block h-full">
                <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100/60 transition-all duration-300 group-hover:bg-emerald-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Total Realized</span>
                    </div>
                    <span class="shrink-0 whitespace-nowrap text-[9px] text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-emerald-300 group-hover:bg-emerald-100/60"
                          x-text="kpiRealizedCount + ' Cleared'">
                        {{ $realizedCount ?? 0 }} Cleared
                    </span>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-emerald-600 font-mono tracking-tight block group-hover:text-emerald-700 transition-colors duration-300">
                        <span class="inline-block cursor-help"
                              :data-amt-words="Number(kpiRealizedAmount || 0)"
                              x-text="'₹' + Number(kpiRealizedAmount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })">
                            ₹{{ number_format($realizedAmount ?? 0, 2) }}
                        </span>
                    </span>
                    <p class="text-[9px] text-slate-400 mt-1.5 font-medium"
                       title="Gross Realized: ₹{{ number_format($grossRealizedAmount ?? $realizedAmount, 2) }} - Refund Paid: ₹{{ number_format($totalRefundsPaid ?? 0, 2) }}">
                        Cleared & credited to company treasury
                        @if(!empty($totalRefundsPaid) && $totalRefundsPaid > 0)
                            <span class="text-rose-600 font-semibold block sm:inline mt-0.5 sm:mt-0">(After <span class="inline-block cursor-help" data-amt-words="{{ (float)$totalRefundsPaid }}">₹{{ number_format($totalRefundsPaid, 2) }}</span> Refund Deducted)</span>
                        @endif
                    </p>
                </div>
            </a>

            {{-- Card 4: Bounced Cheques --}}
            <a href="{{ route('cheque-realization.queue', ['status' => 'bounced']) }}"
               class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-rose-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-rose-200 transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(244,63,94,0.15)] cursor-pointer block h-full">
                <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <div class="w-8 h-8 shrink-0 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 border border-rose-100/60 transition-all duration-300 group-hover:bg-rose-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Bounced Cheques</span>
                    </div>
                    <span class="shrink-0 whitespace-nowrap text-[9px] text-rose-700 font-bold bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200 uppercase tracking-wider shadow-sm transition-all duration-300 group-hover:border-rose-300 group-hover:bg-rose-100/60"
                          x-text="kpiBouncedCount + ' Bounced'">
                        {{ $bouncedCount ?? 0 }} Bounced
                    </span>
                </div>
                <div class="relative z-10 mt-1">
                    <span class="text-2xl font-black text-rose-600 font-mono tracking-tight block group-hover:text-rose-700 transition-colors duration-300">
                        <span class="inline-block cursor-help"
                              :data-amt-words="Number(kpiBouncedAmount || 0)"
                              x-text="'₹' + Number(kpiBouncedAmount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })">
                            ₹{{ number_format($bouncedAmount ?? 0, 2) }}
                        </span>
                    </span>
                    <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Dishonored entries requiring action</p>
                </div>
            </a>
        </div>

        {{-- ── ULTRA-CLEAN MODERN LIGHT SEARCH & FILTER PANEL (ZERO-RELOAD REACTIVE) ── --}}
        <style>
            @media (min-width: 1280px) {
                .queue-filter-grid {
                    grid-template-columns: minmax(130px, 1.35fr) minmax(115px, 1.15fr) minmax(105px, 1fr) minmax(100px, 1fr) minmax(90px, 0.85fr) minmax(105px, 1fr) minmax(105px, 1fr);
                }
            }
        </style>
        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm transition-all">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 w-full">
                <div class="queue-filter-grid grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-7 xl:grid-cols-7 gap-2.5 flex-1 min-w-0">

                    {{-- 0. Project Filter (Active Project Default with Search) --}}
                    <div class="relative min-w-0"
                         x-data="{
                             open: false,
                             search: '',
                             get filteredProjects() {
                                 const q = (this.search || '').toLowerCase().trim();
                                 const list = projectsList || [];
                                 if (!q) return list;
                                 return list.filter(p => p.name && p.name.toLowerCase().includes(q));
                             },
                             selectProj(id) {
                                 filters.project_id = id ? String(id) : '';
                                 currentPage = 1;
                                 this.open = false;
                                 this.search = '';
                                 triggerLoading();
                             }
                         }"
                         @click.outside="open = false">
                        <button type="button" @click="open = !open; if (open) { $nextTick(() => $refs.projectSearchInput?.focus()); }"
                                class="erp-dropdown-trigger w-full"
                                :class="open ? 'active' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span class="truncate text-xs font-bold"
                                      :class="filters.project_id ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="getSelectedProjectName()">All Projects</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0 ml-1">
                                <template x-if="filters.project_id">
                                    <span @click.stop="selectProj('')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Project">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200 shrink-0" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </button>

                        <div x-show="open" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 translate-y-1"
                             class="erp-dropdown-popover min-w-[240px]" style="display: none;">
                            {{-- Search Input inside Project Popover --}}
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    <input type="text"
                                           x-model="search"
                                           x-ref="projectSearchInput"
                                           placeholder="Type to search project..."
                                           @keydown.escape="open = false"
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium">
                                    <template x-if="search">
                                        <button type="button" @click="search = ''; $refs.projectSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>

                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                                <div @click="selectProj('')"
                                     x-show="!search || 'all projects'.includes(search.toLowerCase())"
                                     class="erp-dropdown-option"
                                     :class="!filters.project_id ? 'selected-all' : ''">
                                    <span>All Projects</span>
                                </div>
                                <template x-for="proj in filteredProjects" :key="proj.id">
                                    <div @click="selectProj(proj.id)"
                                         class="erp-dropdown-option flex items-center justify-between gap-2"
                                         :class="String(filters.project_id) === String(proj.id) ? 'selected' : ''">
                                        <span x-text="proj.name" class="truncate"></span>
                                        <span x-show="proj.is_active" class="text-[10px] text-emerald-600 font-bold shrink-0 ml-2">Active</span>
                                    </div>
                                </template>
                                <div x-show="filteredProjects.length === 0 && !'all projects'.includes((search || '').toLowerCase())"
                                     class="py-4 text-center text-slate-400 text-xs">
                                    No projects found
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    {{-- 1. Customer Filter (Search & Select) --}}
                    <div class="relative"
                         x-data="{
                             open: false,
                             search: '',
                             customerList: {{ json_encode($customers->map(fn($c) => ['id' => (string)$c->id, 'name' => $c->name, 'phone' => $c->phone ?? ''])) }},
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
                                 triggerLoading();
                             },
                             clear() {
                                 filters.customer_id = '';
                                 currentPage = 1;
                                 this.open = false;
                                 this.search = '';
                                 triggerLoading();
                             }
                         }"
                         @click.outside="open = false">

                        <button type="button"
                                @click="open = !open; if (open) { $nextTick(() => $refs.customerSearchInput?.focus()); }"
                                class="erp-dropdown-trigger"
                                :class="open ? 'active' : ''">
                            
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
                             class="erp-dropdown-popover"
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

                    {{-- 2. Company Bank Account Filter (Search & Select) --}}
                    <div class="relative"
                         x-data="{
                             open: false,
                             search: '',
                             bankList: {{ json_encode($companyBankAccounts->map(fn($b) => [
                                 'id' => (string)$b->id,
                                 'bank_name' => $b->bank_name,
                                 'account_number' => $b->account_number ?? '',
                                 'account_name' => $b->account_name ?? '',
                                 'display_name' => $b->bank_name . ($b->account_number ? ' (' . $b->account_number . ')' : '')
                             ])) }},
                             get selectedBank() {
                                 return this.bankList.find(b => b.id == filters.company_bank_account_id);
                             },
                             get filteredBanks() {
                                 const q = (this.search || '').toLowerCase().trim();
                                 if (!q) return this.bankList;
                                 return this.bankList.filter(b => 
                                     (b.bank_name && b.bank_name.toLowerCase().includes(q)) || 
                                     (b.account_number && b.account_number.toLowerCase().includes(q)) ||
                                     (b.account_name && b.account_name.toLowerCase().includes(q))
                                 );
                             },
                             select(id) {
                                 filters.company_bank_account_id = id;
                                 currentPage = 1;
                                 this.open = false;
                                 this.search = '';
                                 triggerLoading();
                             },
                             clear() {
                                 filters.company_bank_account_id = '';
                                 currentPage = 1;
                                 this.open = false;
                                 this.search = '';
                                 triggerLoading();
                             }
                         }"
                         @click.outside="open = false">

                        <button type="button"
                                @click="open = !open; if (open) { $nextTick(() => $refs.bankSearchInput?.focus()); }"
                                class="erp-dropdown-trigger"
                                :class="open ? 'active' : ''">
                            
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M4 18h16M6 18v-7m4 7v-7m4 7v-7m4 7v-7M4 10l8-6 8 6"/></svg>
                                <span class="truncate text-xs font-bold"
                                      :class="selectedBank ? 'text-slate-900 font-extrabold' : 'text-slate-500 font-medium'"
                                      x-text="selectedBank ? selectedBank.display_name : 'All Bank Accounts'">All Bank Accounts</span>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="selectedBank">
                                    <span @click.stop="clear()" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear selection">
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
                             class="erp-dropdown-popover"
                             style="display: none;">
                            
                            {{-- Search Input inside Popover --}}
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    <input type="text"
                                           x-model="search"
                                           x-ref="bankSearchInput"
                                           placeholder="Type bank name or account..."
                                           @keydown.escape="open = false"
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium">
                                    <template x-if="search">
                                        <button type="button" @click="search = ''; $refs.bankSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>

                            {{-- All Bank Accounts Option --}}
                            <button type="button" @click="clear()"
                                    class="w-full px-3.5 py-2 text-left text-xs font-bold text-slate-500 hover:bg-amber-50/50 hover:text-[#8a7522] border-b border-slate-100 flex items-center gap-2 transition cursor-pointer"
                                    :class="!filters.company_bank_account_id ? 'bg-[#a38c29]/10 text-[#8a7522] font-black' : ''">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>— All Bank Accounts —</span>
                            </button>

                            {{-- Options List --}}
                            <div class="overflow-y-auto flex-1 p-1 space-y-0.5 max-h-52">
                                <template x-for="b in filteredBanks" :key="b.id">
                                    <button type="button"
                                            @click="select(b.id)"
                                            :class="filters.company_bank_account_id == b.id ? 'bg-[#a38c29]/15 text-[#8a7522] font-black' : 'hover:bg-slate-50 text-slate-700'"
                                            class="w-full px-2.5 py-1.5 text-left text-xs rounded-xl transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer font-medium">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <div :class="filters.company_bank_account_id == b.id ? 'bg-[#a38c29] text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-[#a38c29]/10 group-hover:text-[#a38c29]'"
                                                 class="w-5 h-5 rounded-full font-bold text-[9px] flex items-center justify-center shrink-0 transition-colors"
                                                 x-text="(b.bank_name || '?').charAt(0).toUpperCase()">
                                            </div>
                                            <span class="truncate text-xs" :class="filters.company_bank_account_id == b.id ? 'text-[#8a7522] font-bold' : 'text-slate-800'" x-text="b.display_name"></span>
                                        </div>
                                    </button>
                                </template>
                                <div x-show="filteredBanks.length === 0" class="py-4 text-center text-slate-400 text-xs">
                                    No bank accounts found
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Status Filter (Only on Queue page) --}}
                    @unless(request()->routeIs('cheque-realization.realized'))
                        <div class="relative" x-data="{ open: false }">
                            <button type="button" @click="open = !open" @click.outside="open = false"
                                    class="erp-dropdown-trigger"
                                    :class="open ? 'active' : ''">
                                <div class="flex items-center gap-2 truncate">
                                    <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h10M7 12h10m-7 5h7"/></svg>
                                    <span class="truncate" x-text="filters.status ? (filters.status.replace(/_/g, ' ').toUpperCase()) : 'All Realization Statuses'">All Realization Statuses</span>
                                </div>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" x-cloak
                                 class="erp-dropdown-popover">
                                <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                    <div @click="filters.status = ''; currentPage = 1; open = false; triggerLoading()"
                                         class="erp-dropdown-option"
                                         :class="!filters.status ? 'selected-all' : ''">
                                        <span>All Realization Statuses</span>
                                    </div>
                                    <div @click="filters.status = 'pending'; currentPage = 1; open = false; triggerLoading()"
                                         class="erp-dropdown-option"
                                         :class="filters.status === 'pending' ? 'selected' : ''">
                                        <span>Pending</span>
                                    </div>
                                    <div @click="filters.status = 'pdc'; currentPage = 1; open = false; triggerLoading()"
                                         class="erp-dropdown-option"
                                         :class="filters.status === 'pdc' ? 'selected' : ''">
                                        <span>PDC</span>
                                    </div>
                                    <div @click="filters.status = 'bounced'; currentPage = 1; open = false; triggerLoading()"
                                         class="erp-dropdown-option"
                                         :class="filters.status === 'bounced' ? 'selected' : ''">
                                        <span>Bounced</span>
                                    </div>
                                    <div @click="filters.status = 'replaced'; currentPage = 1; open = false; triggerLoading()"
                                         class="erp-dropdown-option"
                                         :class="filters.status === 'replaced' ? 'selected' : ''">
                                        <span>Replaced</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="relative" x-data="{ open: false }">
                            <button type="button" @click="open = !open" @click.outside="open = false"
                                    class="erp-dropdown-trigger"
                                    :class="open ? 'active' : ''">
                                <div class="flex items-center gap-2 truncate">
                                    <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                    <span class="truncate" x-text="filters.payment_mode || 'All Payment Modes'">All Payment Modes</span>
                                </div>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200 text-[#a38c29]" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="open" x-cloak
                                 class="erp-dropdown-popover">
                                <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                    <div @click="filters.payment_mode = ''; currentPage = 1; open = false; triggerLoading()"
                                         class="erp-dropdown-option"
                                         :class="!filters.payment_mode ? 'selected-all' : ''">
                                        <span>All Payment Modes</span>
                                    </div>
                                    <div @click="filters.payment_mode = 'Cheque'; currentPage = 1; open = false; triggerLoading()"
                                         class="erp-dropdown-option"
                                         :class="filters.payment_mode === 'Cheque' ? 'selected' : ''">
                                        <span>Cheque</span>
                                    </div>
                                    <div @click="filters.payment_mode = 'Bank Transfer'; currentPage = 1; open = false; triggerLoading()"
                                         class="erp-dropdown-option"
                                         :class="filters.payment_mode === 'Bank Transfer' ? 'selected' : ''">
                                        <span>Bank Transfer</span>
                                    </div>
                                    <div @click="filters.payment_mode = 'Online'; currentPage = 1; open = false; triggerLoading()"
                                         class="erp-dropdown-option"
                                         :class="filters.payment_mode === 'Online' ? 'selected' : ''">
                                        <span>Online</span>
                                    </div>
                                    <div @click="filters.payment_mode = 'Cash'; currentPage = 1; open = false; triggerLoading()"
                                         class="erp-dropdown-option"
                                         :class="filters.payment_mode === 'Cash' ? 'selected' : ''">
                                        <span>Cash</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endunless

                    {{-- 4. Financial Year (FY) Filter Dropdown (Custom Gold Popover with Search & Clear) --}}
                    <div class="relative" @click.outside="fyDropdownOpen = false">
                        <div @click="fyDropdownOpen = !fyDropdownOpen; if(fyDropdownOpen) { $nextTick(() => $refs.fySearchInput?.focus()); }"
                             class="erp-dropdown-trigger"
                             :class="fyDropdownOpen ? 'active' : ''">
                            <div class="flex items-center gap-2 truncate flex-1 min-w-0">
                                <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <span class="truncate font-extrabold text-slate-800" x-text="getSelectedFyName()">All FY</span>
                            </div>
                            <div class="flex items-center gap-1 shrink-0 ml-1">
                                <template x-if="filters.financial_year && filters.financial_year !== 'All'">
                                    <span @click.stop="selectFinancialYear('All')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Financial Year">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="fyDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </div>
                        </div>

                        {{-- Financial Year Popover Menu with Sticky Search --}}
                        <div x-show="fyDropdownOpen" x-transition
                             class="erp-dropdown-popover min-w-[220px]"
                             style="display: none;">
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    <input type="text" x-model="fySearch" x-ref="fySearchInput" placeholder="Search financial year..."
                                           class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                           @keydown.escape="fyDropdownOpen = false">
                                    <template x-if="fySearch">
                                        <button type="button" @click="fySearch = ''; $refs.fySearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                    </template>
                                </div>
                            </div>
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                                <div @click="selectFinancialYear('All')"
                                     x-show="!fySearch || 'all financial years'.includes(fySearch.toLowerCase()) || 'all fy'.includes(fySearch.toLowerCase())"
                                     class="erp-dropdown-option"
                                     :class="(!filters.financial_year || filters.financial_year === 'All') ? 'selected-all' : ''">
                                    <span>All Financial Years</span>
                                </div>
                                <template x-for="fy in filteredFinancialYears" :key="fy.value">
                                    <div @click="selectFinancialYear(fy.value)"
                                         class="erp-dropdown-option flex items-center justify-between"
                                         :class="filters.financial_year === fy.value ? 'selected' : ''">
                                        <span x-text="fy.label"></span>
                                        <span x-show="fy.range" class="text-[10px] text-slate-400 font-mono ml-2" x-text="fy.range"></span>
                                    </div>
                                </template>
                                <div @click="selectFinancialYear('Custom')"
                                     x-show="!fySearch || 'custom date range'.includes(fySearch.toLowerCase()) || 'custom'.includes(fySearch.toLowerCase())"
                                     class="erp-dropdown-option"
                                     :class="filters.financial_year === 'Custom' ? 'selected' : ''">
                                    <span>Custom Date Range</span>
                                </div>
                                <div x-show="fySearch && filteredFinancialYears.length === 0 && !'all financial years'.includes(fySearch.toLowerCase()) && !'custom date range'.includes(fySearch.toLowerCase())"
                                     class="p-3 text-center text-xs text-slate-400">
                                    No matching financial years
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 5. Date From --}}
                    <input type="date" id="queueDateFromInput" x-model="filters.date_from" @change="submitCustomDates()"
                           title="From Date"
                           class="w-full min-w-0 erp-search-input">

                    {{-- 6. Date To --}}
                    <input type="date" id="queueDateToInput" x-model="filters.date_to" @change="submitCustomDates()"
                           title="To Date"
                           class="w-full min-w-0 erp-search-input">

                </div>

                {{-- Reset Filters Button --}}
                <button type="button" @click="resetFilters()"
                   class="theme-btn h-[38px] px-4 py-2 text-xs font-extrabold flex items-center justify-center gap-2 rounded-xl transition-all shadow-sm flex-shrink-0 uppercase tracking-wider group active:scale-95 cursor-pointer whitespace-nowrap">
                    <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>RESET FILTERS</span>
                </button>
            </div>
        </div>

        {{-- Status Legend & Action Button --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3 text-xs">
                <span class="font-bold text-slate-500 uppercase tracking-widest text-[10px]">Status Legend:</span>
                <span class="px-2 py-1 rounded-md bg-amber-50 text-amber-600 font-bold border border-amber-200/60 flex items-center gap-1.5"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> Pending</span>
                <span class="px-2 py-1 rounded-md bg-sky-50 text-sky-600 font-bold border border-sky-200/60 flex items-center gap-1.5"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"></path></svg> Cheque in Hand</span>
                <span class="px-2 py-1 rounded-md bg-indigo-50 text-indigo-600 font-bold border border-indigo-200/60 flex items-center gap-1.5"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"></path></svg> Deposited</span>
                <span class="text-slate-400 font-medium ml-2 flex items-center gap-1.5"><span class="text-slate-300">→</span> Mark Realized to credit bank balance</span>
            </div>
            
            <div class="flex items-center">
                @if(request()->routeIs('cheque-realization.realized'))
                    <a href="{{ route('cheque-realization.queue') }}" class="theme-btn px-4 py-2 text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition-colors flex items-center justify-center gap-2 group">
                        <svg class="w-4 h-4 text-white/80 group-hover:text-white group-hover:scale-110 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        View Pending Queue
                    </a>
                @else
                    <a href="{{ route('cheque-realization.realized') }}" class="theme-btn px-4 py-2 text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition-colors flex items-center justify-center gap-2 group">
                        <svg class="w-4 h-4 text-white/80 group-hover:text-white group-hover:scale-110 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        View Realized
                    </a>
                @endif
            </div>
        </div>

        {{-- Main Table matching Receipt Management Table Styling (Original Gold Header & Clean Rows) --}}
        <div class="relative bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
            {{-- Table Loading State Overlay (Matching Trial Balance & Sales) --}}
            <div x-show="isLoading" x-cloak
                 class="absolute inset-0 bg-white/70 backdrop-blur-[1px] flex items-center justify-center z-30 transition-opacity"
                 style="display: none;">
                <div class="flex items-center gap-2.5 px-4 py-2.5 bg-slate-900/90 text-white rounded-xl shadow-xl text-xs font-bold">
                    <svg class="animate-spin w-4 h-4 text-[#a38c29]" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Loading Instruments Queue...</span>
                </div>
            </div>
            <div class="px-6 py-4 bg-slate-50 text-slate-900 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900">
                        {{ request()->routeIs('cheque-realization.realized') ? 'REALIZED INSTRUMENTS' : 'INSTRUMENTS AWAITING CLEARANCE' }}
                    </h3>
                    <p class="text-xs text-slate-500 font-medium mt-0.5" x-text="`Showing ${filteredReceipts.length > 0 ? (currentPage - 1) * perPage + 1 : 0}–${Math.min(currentPage * perPage, filteredReceipts.length)} of ${filteredReceipts.length} instruments`"></p>
                </div>
                <div class="flex items-center gap-3 flex-wrap">
                    {{-- Export Excel Button --}}
                    <button type="button" 
                            @click.stop.prevent="exportToExcel()" 
                            class="h-[36px] px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold rounded-xl transition-all shadow hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer active:scale-[0.98]"
                            title="Export Cheque Realization Queue to Excel">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>EXPORT EXCEL</span>
                    </button>
                    {{-- Export PDF Button (mPDF) --}}
                    <button type="button"
                            @click.stop.prevent="exportToPdf()"
                            class="h-[36px] px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold rounded-xl transition-all shadow hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer active:scale-[0.98]">
                        <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="none">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <rect x="3" y="11.5" width="18" height="7.5" rx="1.5" fill="currentColor"/>
                            <text x="12" y="17" text-anchor="middle" font-size="5.8" font-weight="900" font-family="Arial, Helvetica, sans-serif" fill="#e11d48">PDF</text>
                        </svg>
                        <span>EXPORT PDF</span>
                    </button>
                    <span class="px-3 py-1 rounded-full {{ request()->routeIs('cheque-realization.realized') ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-amber-100 text-amber-800 border-amber-200' }} text-xs font-black border uppercase tracking-wider"
                          x-text="`${filteredReceipts.length} {{ request()->routeIs('cheque-realization.realized') ? 'REALIZED' : 'PENDING' }}`">
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="erp-table-header">
                        <tr class="text-white border-b border-[#3e3a35] text-[11px] font-black uppercase tracking-widest">
                            <th class="px-4 py-3.5 text-white">RECEIPT #</th>
                            <th class="px-4 py-3.5 text-white">DATE</th>
                            <th class="px-4 py-3.5 text-white">CUSTOMER</th>
                            <th class="px-4 py-3.5 text-white">COMPANY BANK ACCOUNT</th>
                            <th class="px-4 py-3.5 text-white">CUSTOMER BANK</th>
                            <th class="px-4 py-3.5 text-right text-white">AMOUNT</th>
                            <th class="px-4 py-3.5 text-center text-white">MODE</th>
                            <th class="px-4 py-3.5 text-center text-white">STATUS</th>
                            <th class="px-4 py-3.5 text-center text-white">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                        <template x-for="receipt in paginatedReceipts" :key="receipt.id">
                            <tr class="hover:bg-slate-50 transition-all duration-150 border-l-4 border-l-amber-500">
                                <td class="px-4 py-3.5 font-mono font-bold text-slate-900">
                                    <div x-text="receipt.cheque_no || receipt.ref"></div>
                                    <div class="text-[10px] font-semibold text-slate-400" x-text="receipt.receipt_no"></div>
                                    <template x-if="receipt.replaces_cheque_no">
                                        <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-amber-50 text-[#8a7522] border border-[#a38c29]/30 text-[9px] font-extrabold"
                                              x-text="'↻ Replaces #' + receipt.replaces_cheque_no"></span>
                                    </template>
                                    <template x-if="receipt.replaced_by_cheque_no">
                                        <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200 text-[9px] font-extrabold"
                                              x-text="'→ Replaced by #' + receipt.replaced_by_cheque_no"></span>
                                    </template>
                                </td>
                                <td class="px-4 py-3.5 text-slate-500 font-medium" x-text="receipt.date_formatted"></td>
                                <td class="px-4 py-3.5 font-bold text-slate-900" x-text="receipt.customer_name"></td>
                                <td class="px-4 py-3.5">
                                    <template x-if="receipt.company_bank_account_name && receipt.company_bank_account_name !== '—'">
                                        <div>
                                            <div class="font-extrabold text-slate-800" x-text="receipt.company_bank_account_name"></div>
                                            <div x-show="receipt.company_bank_account_number" class="text-[10px] text-slate-400 font-mono mt-0.5" x-text="'Acc: ' + receipt.company_bank_account_number"></div>
                                        </div>
                                    </template>
                                    <template x-if="!receipt.company_bank_account_name || receipt.company_bank_account_name === '—'">
                                        <span class="text-slate-400 italic">—Not Assigned—</span>
                                    </template>
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-slate-700" x-text="receipt.customer_bank || receipt.drawee_bank || '—'"></td>
                                <td class="px-4 py-3.5 font-mono font-black text-slate-950 text-right text-sm">
                                    <span class="inline-block cursor-help"
                                          :data-amt-words="Number(receipt.amount || 0)"
                                          x-text="'₹' + Number(receipt.amount).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="px-2.5 py-1 rounded-md text-[10px] font-black uppercase tracking-wider inline-block"
                                          :class="['Cheque', 'CHEQUE', 'DD', 'Demand Draft (DD)'].includes(receipt.payment_mode) ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-blue-100 text-blue-800'"
                                          x-text="receipt.payment_mode">
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="px-2.5 py-1 rounded-full border text-[10px] font-black uppercase tracking-wider inline-block"
                                          :class="receipt.status_badge_classes"
                                          x-text="`${receipt.status_icon} ${receipt.status_display_name}`">
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        @unless(request()->routeIs('cheque-realization.realized'))
                                            <template x-if="window.isErpDateLocked(receipt.receipt_date, 'financial')">
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-black" title="Locked under Lock In Period">🔒 Locked</span>
                                            </template>
                                            <template x-if="!window.isErpDateLocked(receipt.receipt_date, 'financial') && !receipt.is_terminal && !receipt.is_replaced && !receipt.is_cleared">
                                                <button type="button" @click.prevent="openProcessModal(receipt)"
                                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-[#a38c29]/10 hover:bg-[#a38c29] text-[#a38c29] hover:text-white rounded-xl text-xs font-black uppercase tracking-wider transition-all duration-200 border border-[#a38c29]/30 hover:shadow-sm group cursor-pointer"
                                                        title="Process Clearance">
                                                    <span>Process</span>
                                                    <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                                </button>
                                            </template>
                                            <template x-if="!window.isErpDateLocked(receipt.receipt_date, 'financial') && receipt.is_replaceable">
                                                <button type="button" @click.prevent="openReplaceModal(receipt)"
                                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-amber-50 hover:bg-amber-600 text-amber-800 hover:text-white rounded-xl text-[10px] font-black uppercase tracking-wider transition-all duration-200 border border-amber-300 hover:shadow-sm group cursor-pointer"
                                                        title="Replace Cheque (PENDING / PDC / BOUNCED)">
                                                    <span>Replace Cheque</span>
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                </button>
                                            </template>
                                            <template x-if="receipt.is_replaced">
                                                <span class="px-2.5 py-1 rounded-xl bg-purple-50 text-purple-700 border border-purple-200 text-[10px] font-black uppercase tracking-wider">Replaced</span>
                                            </template>
                                        @endunless

                                        {{-- View Details Icon Button --}}
                                        <button type="button" @click.prevent="openViewModal(receipt)"
                                                class="w-8 h-8 rounded-xl bg-[#a38c29]/10 hover:bg-[#a38c29] text-[#a38c29] hover:text-white transition-all inline-flex items-center justify-center shadow-2xs cursor-pointer group"
                                                title="View Cheque Details">
                                            <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </button>

                                        {{-- View Replacement & Clearance Logs Clock Icon Button --}}
                                        <template x-if="(receipt.logs && receipt.logs.length > 0) || (receipt.replacement_chain && receipt.replacement_chain.length > 1) || (receipt.replacement_logs && receipt.replacement_logs.length > 0)">
                                            <button type="button" @click.prevent="openLogsModal(receipt)"
                                                    class="w-8 h-8 rounded-xl bg-amber-50 hover:bg-[#a38c29] text-[#a38c29] hover:text-white border border-[#a38c29]/30 transition-all inline-flex items-center justify-center shadow-2xs cursor-pointer group relative"
                                                    title="View Replacement & Clearance Logs">
                                                <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            </button>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="filteredReceipts.length === 0">
                            <td colspan="9" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <div class="w-16 h-16 bg-emerald-50 rounded-2xl flex items-center justify-center border border-emerald-200">
                                        <svg class="w-8 h-8 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    </div>
                                    <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">All Clear!</h3>
                                    <p class="text-xs text-slate-500 font-medium">No pending cheques awaiting realization. All instruments have been processed.</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Pagination Controls (Zero Reload) --}}
            <div x-show="totalPages > 1" class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
                <div class="text-xs font-semibold text-slate-500">
                    Page <span class="font-black text-slate-800" x-text="currentPage"></span> of <span class="font-black text-slate-800" x-text="totalPages"></span>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="currentPage--; triggerLoading()" :disabled="currentPage === 1"
                            class="px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed transition">
                        ‹ Prev
                    </button>
                    <template x-for="p in totalPages" :key="p">
                        <button type="button" @click="currentPage = p; triggerLoading()"
                                x-show="p === 1 || p === totalPages || Math.abs(p - currentPage) <= 2"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold transition"
                                :class="currentPage === p ? 'bg-[#a38c29] text-white shadow-sm' : 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-100'"
                                x-text="p">
                        </button>
                    </template>
                    <button type="button" @click="currentPage++; triggerLoading()" :disabled="currentPage === totalPages"
                            class="px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed transition">
                        Next ›
                    </button>
                </div>
            </div>
        </div>

        {{-- Unified Process Modal (Matched to Collection Receipt Entry Modal) --}}
        <template x-teleport="body">
            <div x-show="processModalOpen" 
                 class="fixed inset-0 top-0 left-0 w-screen h-screen z-[99999] flex items-center justify-center p-3 sm:p-5 bg-slate-950/60 backdrop-blur-xs" 
                 style="display: none;" 
                 x-transition.opacity>
                <div class="w-full max-w-4xl max-h-[90vh] bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col border border-slate-800/80 my-auto" @click.away="processModalOpen = false">
                    {{-- Header --}}
                    <div class="bg-gradient-to-r from-slate-950 via-[#2a2415] to-slate-950 px-6 sm:px-8 py-4 sm:py-5 text-white flex items-center justify-between relative overflow-hidden border-b border-slate-800/80 shrink-0">
                        <div class="flex items-center gap-3 relative z-10">
                            <div class="w-10 h-10 rounded-xl bg-[#a38c29]/20 text-[#f3e5ab] flex items-center justify-center text-lg font-black shadow-inner border border-[#a38c29]/30">
                                ₹
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40">CHEQUE REALIZATION</span>
                                    
                                </div>
                                <h3 class="font-black text-base uppercase tracking-wider text-white mt-0.5">Process Cheque Clearance</h3>
                            </div>
                        </div>
                        <button type="button" @click="processModalOpen = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-sm transition cursor-pointer relative z-10" title="Close Modal">✕</button>
                    </div>

                    {{-- Form with Scrollable Content and Sticky Footer --}}
                    <form :action="formAction" method="POST" id="processModalForm" novalidate @submit.prevent="validateAndSubmitProcessForm($event)" class="flex flex-col flex-1 min-h-0 bg-white">
                        @csrf
                        
                        {{-- Modal Scrollable Body --}}
                        <div class="p-5 sm:p-6 space-y-4 overflow-y-auto flex-1">
                            
                            {{-- 1. Top Receipt & Cheque Overview Strip (No dot) --}}
                            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs relative overflow-hidden">
                                <div class="flex items-center justify-between pb-3 mb-3.5 border-b border-slate-100">
                                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-700">Cheque & Receipt Details</span>
                                    <span class="px-3 py-1 rounded-full bg-[#a38c29]/10 text-[#8a7522] font-mono text-[11px] font-extrabold border border-[#a38c29]/30" x-text="targetReceipt ? ('Cheque #' + targetReceipt.ref) : ''"></span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
                                    <div class="space-y-1">
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Customer</span>
                                        <span class="text-xs sm:text-sm font-black text-slate-900 block truncate" x-text="targetReceipt ? targetReceipt.customer_name : '—'"></span>
                                    </div>
                                    <div class="space-y-1">
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Receipt Voucher No.</span>
                                        <span class="text-xs font-mono font-bold text-slate-700 block whitespace-nowrap overflow-hidden text-ellipsis" x-text="targetReceipt ? targetReceipt.receipt_no : '—'"></span>
                                    </div>
                                    <div class="space-y-1 sm:text-right">
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Receipt Amount</span>
                                        <span class="text-lg sm:text-xl font-black font-mono text-[#a38c29] block">
                                            <span class="inline-block cursor-help"
                                                  :data-amt-words="targetReceipt ? Number(targetReceipt.amount || 0) : 0"
                                                  x-text="targetReceipt ? '₹' + parseFloat(targetReceipt.amount).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2}) : '₹0.00'"></span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- 2. Realization & Status Action Form Grid (No dot) --}}
                            <div class="pt-1">
                                <div class="mb-3">
                                    <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">
                                        Clearance Details & Actions
                                    </h3>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4 text-xs">
                                    
                                    {{-- Left Column Inputs --}}
                                    <div class="space-y-4">
                                        {{-- Target Status --}}
                                        <div>
                                            <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                                Target Status <span class="text-rose-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <select x-model="selectedStatusId" @change="formErrors.selectedStatusId = ''; updateStatusName()" 
                                                        :class="formErrors.selectedStatusId ? 'border-rose-400 bg-rose-50/20 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 hover:border-slate-300 focus:border-[#a38c29] focus:ring-[#a38c29]/20'"
                                                        class="w-full h-10 pl-3.5 pr-8 bg-white border rounded-xl text-xs font-bold text-slate-800 cursor-pointer focus:outline-none transition shadow-2xs appearance-none">
                                                <option value="">-- Select Status --</option>
                                                <template x-for="s in chequeStatuses" :key="s.id">
                                                    <option :value="s.id" x-text="s.name"></option>
                                                </template>
                                                </select>
                                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-400">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                                </div>
                                            </div>
                                            <p x-show="formErrors.selectedStatusId" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span x-text="formErrors.selectedStatusId"></span>
                                            </p>
                                            <input type="hidden" name="new_status" :value="mappedNewStatus" x-bind:disabled="!mappedNewStatus">
                                        </div>

                                        {{-- Realization / Bounce / Cancelled Date --}}
                                        <div>
                                            <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                                <span x-text="statusName === 'bounced' ? 'Bounce Date' : (statusName === 'cancelled' ? 'Cancelled Date' : 'Realization / Deposit Date')">Realization / Deposit Date</span>
                                                <span class="text-rose-500">*</span>
                                            </label>
                                            <input type="date" name="realization_date" x-model="realizationDateVal" @input="formErrors.realization_date = ''"
                                                   :class="formErrors.realization_date ? 'border-rose-400 bg-rose-50/20 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 hover:border-slate-300 focus:border-[#a38c29] focus:ring-[#a38c29]/20'"
                                                   class="w-full h-10 px-3.5 bg-white border rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition shadow-2xs">
                                            <p x-show="formErrors.realization_date" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span x-text="formErrors.realization_date"></span>
                                            </p>
                                        </div>

                                        {{-- Bank Penalty / Bounce Charges (Optional when Bounced/Cancelled) --}}
                                        <div x-show="['bounced', 'cancelled'].includes(statusName)" style="display: none;">
                                            <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                                Bank Penalty / Bounce Charges (₹) <span class="text-slate-400 font-normal">(Optional)</span>
                                            </label>
                                            <input type="number" step="0.01" min="0" name="penalty_amount" x-model="penaltyAmountVal"
                                                   @input="if(window.updateAmountInWordsForInput) window.updateAmountInWordsForInput($el);"
                                                   placeholder="0.00 (Added to customer EMI due if applicable)"
                                                   class="w-full h-10 px-3.5 bg-white border border-slate-200 hover:border-slate-300 focus:border-[#a38c29] focus:ring-[#a38c29]/20 rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition shadow-2xs">
                                        </div>

                                        {{-- Deposit To Account --}}
                                        <div x-show="!['bounced', 'cancelled'].includes(statusName)" class="space-y-1 relative" @click.outside="modalBankOpen = false">
                                            <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                                Deposit To Company Account <span class="text-rose-500">*</span>
                                            </label>
                                            
                                            {{-- Hidden Input for Form Submission --}}
                                            <input type="hidden" name="company_bank_account_id" :value="selectedBankId" :disabled="['bounced', 'cancelled'].includes(statusName)">

                                            {{-- Dropdown Trigger Button --}}
                                            <div @click="modalBankOpen = !modalBankOpen; if(modalBankOpen) { modalBankSearch = ''; $nextTick(() => $refs.modalBankSearchInput?.focus()); }"
                                                 :class="formErrors.company_bank_account_id ? 'border-rose-400 bg-rose-50/20' : 'border-slate-200 hover:border-[#a38c29]/60'"
                                                 class="w-full h-10 px-3.5 bg-white border rounded-xl text-xs font-bold text-slate-800 cursor-pointer flex items-center justify-between transition shadow-2xs">
                                                <template x-if="modalSelectedBankObj">
                                                    <div class="flex items-center gap-2 truncate">
                                                        <span class="px-2 py-0.5 bg-[#a38c29]/10 text-[#8a7522] rounded font-bold text-[10px]" x-text="modalSelectedBankObj.bank_name"></span>
                                                        <span class="font-bold text-slate-800 truncate" x-text="modalSelectedBankObj.account_name || modalSelectedBankObj.bank_name"></span>
                                                        <span class="text-slate-500 text-[10px] font-mono shrink-0" x-text="'(A/C: ' + (modalSelectedBankObj.account_number || '—') + ')'"></span>
                                                    </div>
                                                </template>
                                                <template x-if="!modalSelectedBankObj">
                                                    <span class="text-slate-400 font-medium">Select Company Bank Account...</span>
                                                </template>
                                                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200 shrink-0" :class="modalBankOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                </svg>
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
                                                    <template x-for="b in filteredModalBanks" :key="b.id">
                                                        <div @click="selectedBankId = String(b.id); formErrors.company_bank_account_id = ''; modalBankOpen = false; modalBankSearch = ''"
                                                             class="px-3 py-2 hover:bg-[#a38c29]/5 cursor-pointer flex items-center justify-between text-xs transition-colors"
                                                             :class="String(selectedBankId) === String(b.id) ? 'bg-[#a38c29]/10 font-bold' : ''">
                                                            <div class="flex flex-col min-w-0 pr-2">
                                                                <div class="flex items-center gap-1.5 truncate">
                                                                    <span class="font-bold text-slate-900" x-text="b.bank_name"></span>
                                                                    <span class="text-slate-500 font-medium truncate" x-text="'— ' + (b.account_name || 'Account')"></span>
                                                                </div>
                                                                <div class="text-[9px] text-slate-400 font-mono mt-0.5 truncate" x-text="'A/C: ' + (b.account_number || '—') + (b.branch_name ? ' • ' + b.branch_name : '')"></div>
                                                            </div>
                                                            <div class="text-right font-mono shrink-0">
                                                                <div class="text-[8px] text-slate-400 uppercase font-sans font-bold tracking-wider">Current Balance</div>
                                                                <div class="font-bold text-slate-800 text-[11px] inline-block cursor-help" :data-amt-words="Number(b.current_balance !== null && b.current_balance !== undefined ? b.current_balance : (b.opening_balance || 0))" x-text="'₹' + Number(b.current_balance !== null && b.current_balance !== undefined ? b.current_balance : (b.opening_balance || 0)).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2})"></div>
                                                            </div>
                                                        </div>
                                                    </template>
                                                    <template x-if="filteredModalBanks.length === 0">
                                                        <div class="p-3 text-center text-xs text-slate-400 italic">No matching company bank accounts found.</div>
                                                    </template>
                                                </div>
                                            </div>

                                            <p x-show="formErrors.company_bank_account_id" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span x-text="formErrors.company_bank_account_id"></span>
                                            </p>
                                        </div>
                                    </div>

                                    {{-- Right Column Inputs --}}
                                    <div class="space-y-4">
                                        {{-- Reference No --}}
                                        <div x-show="!['bounced', 'cancelled'].includes(statusName)">
                                            <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                                Bank Reference / UTR No. <span class="text-rose-500">*</span>
                                            </label>
                                            <input type="text" name="bank_reference_no" x-model="bankRefNoVal" @input="validateBankReferenceNo()" @blur="validateBankReferenceNo()" placeholder="e.g. NEFT/INWARD/5187 or CTS Ref" 
                                                   :class="formErrors.bank_reference_no ? 'border-rose-400 bg-rose-50/20 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 hover:border-slate-300 focus:border-[#a38c29] focus:ring-[#a38c29]/20'"
                                                   class="w-full h-10 px-3.5 bg-white border rounded-xl text-xs font-semibold text-slate-800 focus:outline-none transition shadow-2xs">
                                            <p x-show="formErrors.bank_reference_no" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span x-text="formErrors.bank_reference_no"></span>
                                            </p>
                                        </div>

                                        {{-- Realized By --}}
                                        <div>
                                            <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                                Processed By
                                            </label>
                                            <div class="relative">
                                                <input type="text" value="{{ auth()->user()->name ?? 'Owner' }}" 
                                                       class="w-full h-10 pl-9 pr-3.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 cursor-not-allowed" readonly>
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Remarks / Reason (Exact Same Height h-10 as Left Column) --}}
                                        <div>
                                            <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                                <span x-text="['pending', 'cancelled', 'bounced'].includes(statusName) ? 'Reason for ' + (statusName.charAt(0).toUpperCase() + statusName.slice(1)) : 'Remarks (Optional)'">Remarks</span>
                                                <span x-show="['bounced', 'cancelled'].includes(statusName)" class="text-rose-500">*</span>
                                            </label>
                                            <input type="text" name="remarks" @input="formErrors.remarks = ''"
                                                   :class="formErrors.remarks ? 'border-rose-400 bg-rose-50/20 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 hover:border-slate-300 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/20'"
                                                   class="w-full h-10 px-3.5 bg-white border rounded-xl text-xs font-medium text-slate-800 focus:outline-none transition shadow-2xs" 
                                                   :placeholder="['pending', 'cancelled', 'bounced'].includes(statusName) ? 'Enter reason for ' + statusName + '...' : 'Enter any clearing notes or remarks...'" x-model="remarksText">
                                            <p x-show="formErrors.remarks" x-cloak class="text-rose-600 text-[11px] font-bold mt-1.5 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span x-text="formErrors.remarks"></span>
                                            </p>
                                        </div>
                                    </div>

                                </div>

                                {{-- Modern Treasury Clearance & Bank Balance Impact (Professional Pure White Surface, No Dull Grey) --}}
                                <div x-show="selectedBankId && !['bounced', 'cancelled'].includes(statusName)" 
                                     class="mt-5 grid grid-cols-1 lg:grid-cols-12 gap-4" 
                                     style="display: none;" 
                                     x-transition>
                                    
                                    {{-- Left Box: Selected Company Bank Profile --}}
                                    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs relative overflow-hidden flex flex-col justify-between">
                                        <div class="absolute top-0 left-0 right-0 h-0.5 bg-gradient-to-r from-[#a38c29] to-amber-300"></div>
                                        
                                        <div>
                                            <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100">
                                                <div class="flex items-center gap-2">
                                                    <div class="w-6 h-6 rounded-lg bg-[#a38c29]/10 text-[#a38c29] flex items-center justify-center font-bold text-xs">
                                                        🏦
                                                    </div>
                                                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-800">Company Bank Details</span>
                                                </div>
                                                <span class="px-2 py-0.5 rounded text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                                    Deposit Target
                                                </span>
                                            </div>

                                            <div class="space-y-2.5 text-xs">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Bank</span>
                                                    <span class="font-extrabold text-slate-900" x-text="selectedBankObj?.bank_name || '—'"></span>
                                                </div>
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Account No</span>
                                                    <span class="font-mono font-bold text-slate-800 bg-slate-100 px-2 py-0.5 rounded text-[11px] border border-slate-200/60" x-text="selectedBankObj?.account_number || '—'"></span>
                                                </div>
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Account Name</span>
                                                    <span class="font-semibold text-slate-700 truncate max-w-[190px]" x-text="selectedBankObj?.account_name || '—'"></span>
                                                </div>
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Branch</span>
                                                    <span class="font-medium text-slate-600 truncate max-w-[190px]" x-text="selectedBankObj?.branch_name || '—'"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Right Box: Bank Balance Details & Realization Impact --}}
                                    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-2xs relative overflow-hidden flex flex-col justify-between">
                                        <div class="absolute top-0 left-0 right-0 h-0.5 bg-gradient-to-r from-emerald-500 to-teal-400"></div>

                                        <div>
                                            <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100">
                                                <div class="flex items-center gap-2">
                                                    <div class="w-6 h-6 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-xs">
                                                        📊
                                                    </div>
                                                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-800">Clearance Treasury Impact</span>
                                                </div>
                                                <span class="text-[10px] font-mono text-slate-400" x-text="'A/C: ' + (selectedBankObj?.bank_name || '')"></span>
                                            </div>

                                            <div class="space-y-2 text-xs">
                                                {{-- Current Balance --}}
                                                <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-slate-50/60 border border-slate-100">
                                                    <span class="text-[11px] font-bold text-slate-600">Selected Bank Account Balance (<span x-text="selectedBankObj?.bank_name || 'Bank'"></span>)</span>
                                                    <span class="font-mono font-bold text-slate-800 text-xs sm:text-sm inline-block cursor-help" 
                                                          :data-amt-words="Number(selectedBankBalance || 0)"
                                                          x-text="'₹' + selectedBankBalance.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})">₹0.00</span>
                                                </div>

                                                {{-- Receipt / Cheque Amount --}}
                                                <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-emerald-50/50 border border-emerald-100">
                                                    <span class="text-[11px] font-bold text-emerald-800 flex items-center gap-1.5">
                                                        <span class="w-3.5 h-3.5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[9px] font-black">+</span>
                                                        Receipt / Cheque Amount
                                                    </span>
                                                    <span class="font-mono font-black text-emerald-700 text-xs sm:text-sm inline-block cursor-help" 
                                                          :data-amt-words="Number(receiptAmount || 0)"
                                                          x-text="'+ ₹' + receiptAmount.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})">+ ₹0.00</span>
                                                </div>

                                                {{-- Final Balance After Realization --}}
                                                <div class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-amber-50/90 via-amber-50/40 to-white border border-[#a38c29]/40 shadow-2xs">
                                                    <div class="flex items-center gap-2">
                                                        <span class="w-4 h-4 rounded-full bg-[#a38c29] text-white flex items-center justify-center text-[10px] font-black">=</span>
                                                        <div>
                                                            <span class="text-xs font-black uppercase tracking-wider text-slate-900 block leading-tight">Bank Balance After Realization</span>
                                                            <span class="text-[9px] text-[#8a7522] font-semibold block leading-tight">Post-realization treasury closing</span>
                                                        </div>
                                                    </div>
                                                    <span class="font-mono font-black text-slate-900 text-sm sm:text-base inline-block cursor-help" 
                                                          :data-amt-words="Number(bankBalanceAfterRealization || 0)"
                                                          x-text="'₹' + bankBalanceAfterRealization.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})">₹0.00</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Bounced / Cancelled Alert Banner --}}
                                <div x-show="['bounced', 'cancelled'].includes(statusName)" 
                                     class="mt-5 p-4 rounded-2xl bg-rose-50/40 border border-rose-200 text-xs text-rose-800 flex items-start gap-3" 
                                     style="display: none;" 
                                     x-transition>
                                    <svg class="w-5 h-5 text-rose-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <div>
                                        <span class="font-extrabold uppercase tracking-wide block" x-text="statusName === 'bounced' ? 'Instrument Marked As Bounced — Re-opening Existing EMI Due' : 'Clearance Process Cancelled — Re-opening Existing EMI Due'"></span>
                                        <span class="text-rose-700/90 text-[11px] mt-0.5 block">No new EMI will be created. Instead, the existing installment due will be automatically re-opened and the pending amount restored to Customer Receivable.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 3. Sticky Modal Footer Action Bar (Always Visible at First View) --}}
                        <div class="shrink-0 bg-white border-t border-slate-200/90 px-6 sm:px-8 py-3.5 sm:py-4 flex items-center justify-between z-20 shadow-[0_-4px_16px_rgba(0,0,0,0.04)]">
                            <button type="button" @click="processModalOpen = false" 
                                    class="h-10 px-6 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition flex items-center justify-center cursor-pointer shadow-2xs">
                                ← Back to Queue
                            </button>
                            <button type="submit" 
                                    class="h-10 px-8 bg-gradient-to-r from-[#a38c29] to-[#8a7522] hover:from-[#8a7522] hover:to-[#73611b] text-white rounded-xl text-xs font-black uppercase tracking-wider transition-all duration-200 shadow-md shadow-[#a38c29]/20 hover:shadow-lg active:scale-95 flex items-center justify-center cursor-pointer">
                                SUBMIT
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        {{-- ── COMPREHENSIVE CHEQUE DETAILS VIEW MODAL ── --}}
        <template x-teleport="body">
            <div x-show="viewModalOpen" 
                 class="fixed inset-0 top-0 left-0 w-screen h-screen z-[99999] flex items-center justify-center p-3 sm:p-5 bg-slate-950/60 backdrop-blur-xs" 
                 style="display: none;" 
                 x-transition.opacity>
                <div class="w-full max-w-4xl max-h-[90vh] bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col border border-slate-800/80 my-auto" 
                     @click.away="viewModalOpen = false">
                    
                    {{-- Header --}}
                    <div class="bg-gradient-to-r from-slate-950 via-[#2a2415] to-slate-950 px-6 sm:px-8 py-5 text-white flex items-center justify-between relative overflow-hidden border-b border-slate-800/80 shrink-0">
                        <div class="flex items-center gap-3.5 relative z-10">
                            <div class="w-10 h-10 rounded-xl bg-[#a38c29]/20 text-[#f3e5ab] flex items-center justify-center shadow-inner border border-[#a38c29]/30">
                                <svg class="w-5 h-5 text-[#f3e5ab]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40">INSTRUMENT DETAILS</span>
                                    <!-- <span class="text-[10px] text-slate-400 font-semibold" x-text="viewReceipt?.receipt_no || ''"></span> -->
                                </div>
                                <h3 class="font-black text-base uppercase tracking-wider text-white mt-0.5 flex items-center gap-2">CHEQUE REALIZATION
                                </h3>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 relative z-10">
                            {{-- Status Badge in Header --}}
                            <template x-if="viewReceipt">
                                <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider border shadow-2xs"
                                      :class="viewReceipt.status_badge_classes"
                                      x-text="`${viewReceipt.status_icon} ${viewReceipt.status_display_name}`">
                                </span>
                            </template>
                            <button type="button" @click="viewModalOpen = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-sm transition cursor-pointer" title="Close Modal">✕</button>
                        </div>
                    </div>

                    {{-- Modal Scrollable Body --}}
                    <div class="p-6 sm:p-7 space-y-5 overflow-y-auto flex-1 bg-white">
                        
                        {{-- 1. Top Highlight Cards Strip --}}
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
                            {{-- Amount --}}
                            <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-2xs">
                                <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider block mb-1">Receipt Amount</span>
                                <span class="text-lg sm:text-xl font-mono font-black text-[#a38c29] block">
                                    <span class="inline-block cursor-help"
                                          :data-amt-words="viewReceipt ? Number(viewReceipt.amount || 0) : 0"
                                          x-text="viewReceipt ? ('₹' + Number(viewReceipt.amount).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})) : '₹0.00'"></span>
                                </span>
                            </div>

                            {{-- Payment Mode --}}
                            <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-2xs">
                                <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider block mb-1">Payment Mode</span>
                                <span class="inline-block px-2.5 py-1 rounded-md text-xs font-black uppercase tracking-wider"
                                      :class="['Cheque', 'CHEQUE', 'DD', 'Demand Draft (DD)'].includes(viewReceipt?.payment_mode) ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-blue-100 text-blue-800'"
                                      x-text="viewReceipt?.payment_mode || 'Cheque'">
                                </span>
                            </div>

                            {{-- Cheque Date --}}
                            <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-2xs">
                                <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider block mb-1">Cheque / Inst. Date</span>
                                <span class="text-xs sm:text-sm font-mono font-bold text-slate-900 block" x-text="viewReceipt?.cheque_date_formatted || '—'"></span>
                            </div>

                            {{-- Receipt Date --}}
                            <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-2xs">
                                <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider block mb-1">Receipt Date</span>
                                <span class="text-xs sm:text-sm font-mono font-bold text-slate-900 block" x-text="viewReceipt?.date_formatted || '—'"></span>
                            </div>
                        </div>

                        {{-- 2. Two-Column Grid: Customer/Project vs Banking/Clearing --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            
                            {{-- Card Left: Customer & Project Details --}}
                            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs space-y-4">
                                <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
                                    <div class="w-6 h-6 rounded-lg bg-[#a38c29]/10 text-[#a38c29] flex items-center justify-center font-bold text-xs">
                                        👤
                                    </div>
                                    <h4 class="text-xs font-black uppercase tracking-wider text-slate-800">Customer & Property Details</h4>
                                </div>

                                <div class="space-y-3 text-xs">
                                    <div>
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Customer Name</span>
                                        <span class="text-sm font-extrabold text-slate-900 block mt-0.5" x-text="viewReceipt?.customer_name || '—'"></span>
                                    </div>

                                    <div class="grid grid-cols-2 gap-3 pt-1">
                                        <div>
                                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Contact Phone</span>
                                            <span class="font-mono font-semibold text-slate-700 block mt-0.5" x-text="viewReceipt?.customer_phone || '—'"></span>
                                        </div>
                                        <div>
                                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Email</span>
                                            <span class="font-medium text-slate-700 truncate block mt-0.5" x-text="viewReceipt?.customer_email || '—'"></span>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                                        <div>
                                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Unit</span>
                                            <span class="inline-block px-2 py-0.5 rounded text-[11px] bg-slate-100 font-extrabold border border-slate-200 text-slate-800 mt-0.5" x-text="viewReceipt?.unit_number ? ('Unit: ' + viewReceipt.unit_number) : '—'"></span>
                                        </div>
                                        <div class="pt-2">
                                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Receipt Voucher No</span>
                                            <span class="font-mono font-bold text-slate-700 block mt-0.5" x-text="viewReceipt?.receipt_no || '—'"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Card Right: Bank & Clearing Details --}}
                            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs space-y-4">
                                <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
                                    <div class="w-6 h-6 rounded-lg bg-[#a38c29]/10 text-[#a38c29] flex items-center justify-center font-bold text-xs">
                                        🏦
                                    </div>
                                    <h4 class="text-xs font-black uppercase tracking-wider text-slate-800">Bank & Clearance Information</h4>
                                </div>

                                <div class="space-y-3 text-xs">
                                    <div>
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Customer's Drawee Bank</span>
                                        <span class="text-sm font-bold text-slate-900 block mt-0.5" x-text="viewReceipt?.customer_bank || viewReceipt?.drawee_bank || '—'"></span>
                                    </div>

                                    <div class="p-3.5 bg-white rounded-xl border border-slate-200/90 shadow-2xs space-y-2">
                                        <div class="flex justify-between items-center">
                                            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Deposit Company Bank:</span>
                                            <span class="font-extrabold text-slate-900" x-text="viewReceipt?.company_bank_account_name || '—'"></span>
                                        </div>
                                        <div class="flex justify-between items-center" x-show="viewReceipt?.company_bank_account_number">
                                            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Account No:</span>
                                            <span class="font-mono font-bold text-slate-800" x-text="viewReceipt?.company_bank_account_number || '—'"></span>
                                        </div>
                                        <div class="flex justify-between items-center" x-show="viewReceipt?.company_bank_branch">
                                            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Branch:</span>
                                            <span class="font-medium text-slate-700" x-text="viewReceipt?.company_bank_branch || '—'"></span>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-3 pt-1">
                                        <div>
                                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Bank Ref / UTR No</span>
                                            <span class="font-mono font-bold text-slate-900 block mt-0.5" x-text="viewReceipt?.bank_reference_no || '—'"></span>
                                        </div>
                                        <div>
                                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Realized / Cleared Date</span>
                                            <span class="font-mono font-semibold text-slate-800 block mt-0.5" x-text="viewReceipt?.realized_at || 'Awaiting Realization'"></span>
                                        </div>
                                    </div>

                                    <div x-show="viewReceipt?.realized_by" class="pt-2 border-t border-slate-100">
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Realized By</span>
                                        <span class="font-bold text-slate-700 block mt-0.5" x-text="viewReceipt?.realized_by || '—'"></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 3. Remarks Section --}}
                        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs">
                            <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block mb-1">Remarks & Clearing Notes</span>
                            <p class="text-xs font-medium text-slate-700 leading-relaxed italic" x-text="viewReceipt?.remarks || 'No remarks provided.'"></p>
                        </div>

                        {{-- 4. Status History & Audit Trail --}}
                        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs space-y-3">
                            <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-xs">
                                        ⏱
                                    </div>
                                    <h4 class="text-xs font-black uppercase tracking-wider text-slate-800">Clearance Status History & Audit Trail</h4>
                                </div>
                                <span class="text-[10px] font-bold text-slate-400 uppercase" x-text="`${viewReceipt?.logs ? viewReceipt.logs.length : 0} Transition(s)`"></span>
                            </div>

                            <template x-if="viewReceipt?.logs && viewReceipt.logs.length > 0">
                                <div class="divide-y divide-slate-100">
                                    <template x-for="(log, lIdx) in viewReceipt.logs" :key="log.id || lIdx">
                                        <div class="py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200" x-text="log.old_status"></span>
                                                    <span class="text-slate-400 font-bold">→</span>
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-50 text-[#8a7522] border border-[#a38c29]/30" x-text="log.new_status"></span>
                                                </div>
                                                <span class="text-slate-600 font-medium truncate" x-show="log.remarks && log.remarks !== '—'" x-text="'• ' + log.remarks"></span>
                                            </div>
                                            <div class="flex items-center gap-3 shrink-0 text-slate-400 text-[11px] font-medium sm:text-right pl-4 sm:pl-0">
                                                <span class="font-bold text-slate-700" x-text="log.user_name"></span>
                                                <span>•</span>
                                                <span class="font-mono" x-text="log.date_formatted"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <template x-if="!viewReceipt?.logs || viewReceipt.logs.length === 0">
                                <div class="py-4 text-center text-xs text-slate-400 italic">
                                    No status changes recorded yet. Instrument is awaiting initial clearance.
                                </div>
                            </template>
                        </div>

                        {{-- 5. Cheque Replacement History Chain --}}
                        <template x-if="viewReceipt?.replacement_chain && viewReceipt.replacement_chain.length > 1">
                            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs space-y-3">
                                <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-lg bg-amber-50 text-[#a38c29] flex items-center justify-center font-bold text-xs">
                                            ↻
                                        </div>
                                        <h4 class="text-xs font-black uppercase tracking-wider text-slate-800">Cheque Replacement History Chain</h4>
                                    </div>
                                    <span class="text-[10px] font-bold text-slate-400 uppercase" x-text="viewReceipt.replacement_chain.length + ' Cheque(s) Linked to ' + (viewReceipt.receipt_no || 'Receipt')"></span>
                                </div>
                                <div class="space-y-2">
                                    <template x-for="c in viewReceipt.replacement_chain" :key="c.id">
                                        <div class="p-3 rounded-xl border text-xs flex flex-wrap items-center justify-between gap-2"
                                             :class="c.is_current ? 'bg-amber-50/50 border-[#a38c29]/40' : 'bg-slate-50 border-slate-200'">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="px-1.5 py-0.5 rounded bg-slate-800 text-white text-[9px] font-mono font-bold" x-text="'#' + c.step"></span>
                                                <span class="font-mono font-extrabold text-slate-900" x-text="'Cheque #' + c.cheque_no"></span>
                                                <span class="text-slate-500 font-medium" x-text="'(' + c.bank_name + ' · ' + c.cheque_date_formatted + ')'"></span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider border"
                                                      :class="c.status === 'CLEARED' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (c.status === 'REPLACED' ? 'bg-purple-50 text-purple-700 border-purple-200' : (c.status === 'BOUNCED' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-amber-50 text-amber-800 border-amber-200'))"
                                                      x-text="c.status"></span>
                                                <template x-if="c.replacement_reason">
                                                    <span class="text-[10px] text-slate-500 italic" x-text="'— ' + c.replacement_reason"></span>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                    </div>

                    {{-- Footer Actions --}}
                    <div class="px-6 sm:px-8 py-4 bg-white border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-2 shrink-0">
                        <button type="button" @click="viewModalOpen = false" 
                                class="h-10 px-6 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition uppercase cursor-pointer">
                            Close
                        </button>

                        <div class="flex items-center gap-2 flex-wrap">
                            <template x-if="viewReceipt?.is_replaceable">
                                <button type="button" @click="openReplaceFromView()"
                                        class="h-10 px-5 bg-amber-50 hover:bg-amber-600 text-amber-800 hover:text-white border border-amber-300 font-black rounded-xl text-xs uppercase tracking-wider transition flex items-center gap-2 cursor-pointer active:scale-95">
                                    <span>Replace Cheque</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                </button>
                            </template>

                            <template x-if="!viewReceipt?.is_terminal && !viewReceipt?.is_replaced && !viewReceipt?.is_cleared && viewReceipt?.realization_status !== 'realized'">
                                <button type="button" @click="openProcessFromView()"
                                        class="h-10 px-6 bg-[#a38c29] hover:bg-[#8a7522] text-white font-black rounded-xl text-xs uppercase tracking-wider transition shadow-md shadow-[#a38c29]/20 flex items-center gap-2 cursor-pointer active:scale-95">
                                    <span>Process This Cheque</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                </button>
                            </template>
                        </div>
                    </div>

                </div>
            </div>
        </template>

        {{-- ── REPLACE CHEQUE MODAL (PENDING / PDC / BOUNCED → REPLACED + NEW PENDING/PDC) ── --}}
        <template x-teleport="body">
            <div x-show="replaceModalOpen"
                 class="fixed inset-0 top-0 left-0 w-screen h-screen z-[99999] flex items-center justify-center p-3 sm:p-5 bg-slate-950/60 backdrop-blur-xs"
                 style="display: none;"
                 x-transition.opacity>
                <div class="w-full max-w-3xl max-h-[90vh] bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col border border-slate-800/80 my-auto"
                     @click.away="replaceModalOpen = false">
                    
                    {{-- Header --}}
                    <div class="bg-gradient-to-r from-slate-950 via-[#2a2415] to-slate-950 px-6 sm:px-8 py-4 sm:py-5 text-white flex items-center justify-between relative overflow-hidden border-b border-slate-800/80 shrink-0">
                        <div class="flex items-center gap-3 relative z-10">
                            <div class="w-10 h-10 rounded-xl bg-[#a38c29]/20 text-[#f3e5ab] flex items-center justify-center text-lg font-black shadow-inner border border-[#a38c29]/30">
                                ↻
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40"
                                          x-text="replaceReceipt ? ('REPLACING ' + (replaceReceipt.cheque_status || replaceReceipt.status_display_name) + ' #' + replaceReceipt.ref) : 'CHEQUE REPLACEMENT'"></span>
                                </div>
                                <h3 class="font-black text-base uppercase tracking-wider text-white mt-0.5">Replace Cheque</h3>
                            </div>
                        </div>
                        <button type="button" @click="replaceModalOpen = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-sm transition cursor-pointer relative z-10">✕</button>
                    </div>

                    <form :action="replaceFormAction" method="POST" novalidate @submit.prevent="validateAndSubmitReplaceForm($event)" class="flex flex-col flex-1 min-h-0 bg-white">
                        @csrf
                        <input type="hidden" name="installment_id" :value="replaceForm.installment_id">
                        <input type="hidden" name="new_status" :value="replaceForm.new_status">

                        <div class="p-5 sm:p-6 space-y-4 overflow-y-auto flex-1 text-xs">
                            {{-- Old Cheque Details (Read-Only) --}}
                            <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/90 space-y-3">
                                <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-600">Old Cheque Details (Read-Only)</span>
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider border"
                                          :class="replaceReceipt?.status_badge_classes || 'bg-slate-100 text-slate-700 border-slate-200'"
                                          x-text="replaceReceipt?.cheque_status || replaceReceipt?.status_display_name || '—'"></span>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                                    <div>
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Old Cheque No</span>
                                        <input type="text" readonly :value="replaceReceipt?.cheque_no || replaceReceipt?.ref || '—'"
                                               class="mt-1 w-full h-9 px-3 bg-slate-100 border border-slate-200 rounded-xl text-xs font-mono font-extrabold text-slate-800 cursor-not-allowed">
                                    </div>
                                    <div>
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Old Bank Name</span>
                                        <input type="text" readonly :value="replaceReceipt?.drawee_bank || replaceReceipt?.customer_bank || '—'"
                                               class="mt-1 w-full h-9 px-3 bg-slate-100 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 cursor-not-allowed">
                                    </div>
                                    <div>
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Old Cheque Date</span>
                                        <input type="text" readonly :value="replaceReceipt?.cheque_date_formatted || replaceReceipt?.date_formatted || '—'"
                                               class="mt-1 w-full h-9 px-3 bg-slate-100 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-700 cursor-not-allowed">
                                    </div>
                                    <div>
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Customer</span>
                                        <span class="mt-1 text-xs font-black text-slate-900 block truncate" x-text="replaceReceipt?.customer_name || '—'"></span>
                                    </div>
                                    <div>
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Payment Receipt &amp; Milestone</span>
                                        <span class="mt-1 text-xs font-mono font-bold text-[#a38c29] block truncate" x-text="(replaceReceipt?.receipt_no || '—') + (replaceReceipt?.milestone_label ? ' · ' + replaceReceipt.milestone_label : '')"></span>
                                    </div>
                                    <div class="sm:text-right">
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Amount</span>
                                        <span class="mt-1 text-sm font-mono font-black text-emerald-700 block">
                                            <span class="inline-block cursor-help"
                                                  :data-amt-words="replaceReceipt ? Number(replaceReceipt.amount || 0) : 0"
                                                  x-text="replaceReceipt ? ('₹' + Number(replaceReceipt.amount).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2})) : '₹0.00'"></span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- Capture New Replacement Cheque Fields --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                        New Cheque No <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="new_cheque_no" x-model="replaceForm.new_cheque_no" @input="replaceErrors.new_cheque_no = ''"
                                           placeholder="Enter new Cheque No."
                                           :class="replaceErrors.new_cheque_no ? 'border-rose-400 bg-rose-50/20' : 'border-slate-200 focus:border-[#a38c29]'"
                                           class="w-full h-10 px-3.5 bg-white border rounded-xl text-xs font-mono font-bold text-slate-800 focus:outline-none transition shadow-2xs">
                                    <p x-show="replaceErrors.new_cheque_no" x-cloak class="text-rose-600 text-[11px] font-bold mt-1" x-text="replaceErrors.new_cheque_no"></p>
                                </div>

                                <div>
                                    <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                        New Bank Name <span class="text-rose-500">*</span>
                                    </label>
                                    <select name="new_bank_name" x-model="replaceForm.new_bank_name" @change="replaceErrors.new_bank_name = ''"
                                            :class="replaceErrors.new_bank_name ? 'border-rose-400 bg-rose-50/20' : 'border-slate-200 focus:border-[#a38c29]'"
                                            class="w-full h-10 px-3.5 bg-white border rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition shadow-2xs">
                                        <option value="">-- Select Bank --</option>
                                        @foreach($banks as $cb)
                                            <option value="{{ $cb->bank_name }}">{{ $cb->bank_name }}</option>
                                        @endforeach
                                    </select>
                                    <p x-show="replaceErrors.new_bank_name" x-cloak class="text-rose-600 text-[11px] font-bold mt-1" x-text="replaceErrors.new_bank_name"></p>
                                </div>

                                <div>
                                    <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                        New Cheque Date <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="date" name="new_cheque_date" x-model="replaceForm.new_cheque_date" @input="replaceErrors.new_cheque_date = ''; syncReplacementStatusFromDate()"
                                           :class="replaceErrors.new_cheque_date ? 'border-rose-400 bg-rose-50/20' : 'border-slate-200 focus:border-[#a38c29]'"
                                           class="w-full h-10 px-3.5 bg-white border rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition shadow-2xs">
                                    <p x-show="replaceErrors.new_cheque_date" x-cloak class="text-rose-600 text-[11px] font-bold mt-1" x-text="replaceErrors.new_cheque_date"></p>
                                </div>

                                <div>
                                    <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                        Replacement Date <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="date" name="replacement_date" x-model="replaceForm.replacement_date" @input="replaceErrors.replacement_date = ''; syncReplacementStatusFromDate()"
                                           :class="replaceErrors.replacement_date ? 'border-rose-400 bg-rose-50/20' : 'border-slate-200 focus:border-[#a38c29]'"
                                           class="w-full h-10 px-3.5 bg-white border rounded-xl text-xs font-bold text-slate-800 focus:outline-none transition shadow-2xs">
                                    <p x-show="replaceErrors.replacement_date" x-cloak class="text-rose-600 text-[11px] font-bold mt-1" x-text="replaceErrors.replacement_date"></p>
                                </div>

                                <div>
                                    <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                        New Cheque Status
                                    </label>
                                    <select x-model="replaceForm.new_status"
                                            class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-[#a38c29] transition shadow-2xs">
                                        <option value="PENDING">PENDING</option>
                                        <option value="PDC">PDC (Post-Dated Cheque)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                        Deposit Company Bank Account
                                    </label>
                                    <select name="company_bank_account_id" x-model="replaceForm.company_bank_account_id"
                                            class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-[#a38c29] transition shadow-2xs">
                                        <option value="">-- Select Company Bank Account --</option>
                                        <template x-for="b in banks" :key="b.id">
                                            <option :value="b.id" x-text="b.bank_name + ' (A/C: ' + (b.account_number || '—') + ')'"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-1.5 uppercase tracking-wide text-[10px]">
                                    Reason / Remarks <span class="text-rose-500">*</span>
                                </label>
                                <textarea name="reason" rows="2" x-model="replaceForm.reason" @input="replaceErrors.reason = ''"
                                          placeholder="Reason for replacement (e.g., Signature mismatch, insufficient funds, post-dated reissue)..."
                                          :class="replaceErrors.reason ? 'border-rose-400 bg-rose-50/20' : 'border-slate-200 focus:border-[#a38c29]'"
                                          class="w-full p-3 bg-white border rounded-xl text-xs font-medium text-slate-800 focus:outline-none transition shadow-2xs"></textarea>
                                <p x-show="replaceErrors.reason" x-cloak class="text-rose-600 text-[11px] font-bold mt-1" x-text="replaceErrors.reason"></p>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200 text-amber-900 text-[11px] font-medium leading-relaxed">
                                <strong class="font-black uppercase tracking-wide">Audit &amp; Accounting Guarantee:</strong> Old cheque will be marked <span class="font-mono font-bold">REPLACED</span> and linked to the new <span class="font-mono font-bold" x-text="replaceForm.new_status"></span> cheque on the exact same Payment Receipt &amp; Milestone. No duplicate Payment Receipt is created, and <strong>1001 Bank Balances</strong> is posted only when the new cheque is marked <strong>CLEARED</strong>.
                            </div>
                        </div>

                        <div class="shrink-0 bg-white border-t border-slate-200/90 px-6 sm:px-8 py-3.5 sm:py-4 flex items-center justify-between">
                            <button type="button" @click="replaceModalOpen = false"
                                    class="h-10 px-6 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit"
                                    class="h-10 px-8 bg-gradient-to-r from-[#a38c29] to-[#8a7522] hover:from-[#8a7522] hover:to-[#73611b] text-white rounded-xl text-xs font-black uppercase tracking-wider transition shadow-md cursor-pointer">
                                Confirm Replace Cheque
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        {{-- ── CHEQUE / EMI REPLACEMENT & CLEARANCE LOGS MODAL (CLOCK ICON) ── --}}
        <template x-teleport="body">
            <div x-show="logsModalOpen"
                 class="fixed inset-0 top-0 left-0 w-screen h-screen z-[99999] flex items-center justify-center p-3 sm:p-5 bg-slate-950/60 backdrop-blur-xs"
                 style="display: none;"
                 x-transition.opacity>
                <div class="w-full max-w-2xl max-h-[85vh] bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col border border-slate-800/80 my-auto"
                     @click.away="logsModalOpen = false">
                    
                    {{-- Header --}}
                    <div class="bg-gradient-to-r from-slate-950 via-[#2a2415] to-slate-950 px-6 py-4 text-white flex items-center justify-between border-b border-slate-800/80 shrink-0">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-[#a38c29]/20 text-[#f3e5ab] flex items-center justify-center shadow-inner border border-[#a38c29]/30">
                                <svg class="w-5 h-5 text-[#f3e5ab]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40">AUDIT &amp; REPLACEMENT LOGS</span>
                                    <span class="text-[11px] font-mono font-bold text-amber-300" x-text="logsReceipt ? ('#' + logsReceipt.ref) : ''"></span>
                                </div>
                                <h3 class="font-black text-sm sm:text-base uppercase tracking-wider text-white mt-0.5">
                                    <template x-if="logsReceipt">
                                        <span>
                                            <span x-text="logsReceipt.customer_name"></span> —
                                            <span class="inline-block cursor-help"
                                                  :data-amt-words="Number(logsReceipt.amount || 0)"
                                                  x-text="'₹' + Number(logsReceipt.amount || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})"></span>
                                        </span>
                                    </template>
                                    <template x-if="!logsReceipt">
                                        <span>Instrument Logs</span>
                                    </template>
                                </h3>
                            </div>
                        </div>
                        <button type="button" @click="logsModalOpen = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-sm transition cursor-pointer">✕</button>
                    </div>

                    {{-- Body --}}
                    <div class="p-6 space-y-4 overflow-y-auto flex-1 bg-slate-50/60">
                        {{-- Replacement Chain Summary --}}
                        <template x-if="logsReceipt && logsReceipt.replacement_logs && logsReceipt.replacement_logs.length > 0">
                            <div class="space-y-2.5">
                                <div class="text-[10px] font-black uppercase tracking-widest text-[#8a7522]">Cheque Replacement Audit Trail</div>
                                <template x-for="rl in logsReceipt.replacement_logs" :key="'rl-' + rl.id">
                                    <div class="bg-white rounded-2xl border border-[#a38c29]/30 p-4 shadow-2xs space-y-2">
                                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
                                            <div class="flex items-center gap-2 flex-wrap text-xs">
                                                <span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200 font-mono font-bold" x-text="'Old #' + rl.old_cheque_no + ' (' + rl.old_status + ')'"></span>
                                                <span class="text-slate-400 font-bold">→</span>
                                                <span class="px-2 py-0.5 rounded bg-amber-50 text-[#8a7522] border border-[#a38c29]/40 font-mono font-black" x-text="'New #' + rl.new_cheque_no + ' (' + rl.new_status + ')'"></span>
                                            </div>
                                            <div class="text-[10px] text-slate-500 font-medium">
                                                <span class="font-bold text-slate-700" x-text="rl.performed_by"></span> • <span class="font-mono" x-text="rl.replacement_date"></span>
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px] text-slate-600">
                                            <div>Old Bank / Date: <strong class="text-slate-800" x-text="rl.old_bank_name + ' (' + rl.old_cheque_date + ')'"></strong></div>
                                            <div>New Bank / Date: <strong class="text-slate-800" x-text="rl.new_bank_name + ' (' + rl.new_cheque_date + ')'"></strong></div>
                                        </div>
                                        <p class="text-xs font-semibold text-slate-800" x-text="'Reason: ' + rl.reason"></p>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <template x-if="logsReceipt && logsReceipt.logs && logsReceipt.logs.length > 0">
                            <div class="space-y-3">
                                <div class="text-[10px] font-black uppercase tracking-widest text-slate-500">Clearance Status Transitions</div>
                                <template x-for="(log, idx) in logsReceipt.logs" :key="log.id || idx">
                                    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-2xs space-y-2.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <template x-if="log.is_replacement">
                                                    <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider bg-amber-100 text-[#8a7522] border border-[#a38c29]/40">
                                                        ↻ Replaced Cheque
                                                    </span>
                                                </template>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200" x-text="log.old_status"></span>
                                                <span class="text-slate-400 font-bold text-xs">→</span>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-50 text-[#8a7522] border border-[#a38c29]/30" x-text="log.new_status"></span>
                                            </div>
                                            <div class="flex items-center gap-2 text-[10px] text-slate-500 font-medium">
                                                <span class="font-bold text-slate-700" x-text="log.user_name"></span>
                                                <span>•</span>
                                                <span class="font-mono" x-text="log.date_formatted"></span>
                                            </div>
                                        </div>
                                        <p class="text-xs font-semibold text-slate-800 leading-relaxed" x-text="log.remarks"></p>
                                        <template x-if="log.bank_ref">
                                            <div class="text-[10px] font-mono text-slate-500">
                                                Bank Ref / UTR: <strong class="text-slate-800" x-text="log.bank_ref"></strong>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <template x-if="(!logsReceipt || !logsReceipt.logs || logsReceipt.logs.length === 0) && (!logsReceipt?.replacement_logs || logsReceipt.replacement_logs.length === 0)">
                            <div class="py-10 text-center text-xs text-slate-400 italic bg-white rounded-2xl border border-dashed border-slate-200">
                                No replacement or status logs recorded for this instrument yet.
                            </div>
                        </template>
                    </div>

                    {{-- Footer --}}
                    <div class="px-6 py-3.5 bg-white border-t border-slate-200 flex items-center justify-end shrink-0">
                        <button type="button" @click="logsModalOpen = false"
                                class="h-9 px-5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition uppercase cursor-pointer">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </template>

    </div>

    @include('partials.amount-words-tooltip')

</x-erp-layout>
