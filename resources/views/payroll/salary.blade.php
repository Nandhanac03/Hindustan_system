<x-erp-layout title="Process Salary">
@php
    $employeesMapData = $employees->keyBy('id')->map(function ($e) {
        $compAllow = (float) $e->salaryComponents->where('type', 'allowance')->sum('calculated_amount');
        $compDed = (float) $e->salaryComponents->where('type', 'deduction')->sum('calculated_amount');
        $isMarketing = (bool) ($e->employeeType && ($e->employeeType->is_commission_eligible || $e->employeeType->code === 'marketing'));
        return [
            'allowances' => $compAllow > 0 ? $compAllow : (float) ($e->allowances ?? 0),
            'deductions' => $compDed > 0 ? $compDed : (float) ($e->deductions ?? 0),
            'is_marketing' => $isMarketing,
            'commission_type' => $e->commission_type ?: 'percentage',
            'commission_rate' => (float) ($e->commission_rate ?? 0),
        ];
    });

    $salaryDetailsMap = [];
    $salaryRecordsById = [];
    $salaryTableRows = [];
    foreach ($salaries as $s) {
        $salaryRecordsById[$s->id] = $s->toArray();
        $emp = $s->employee;
        $salaryTableRows[] = [
            'id' => $s->id,
            'project_name' => $s->project?->name ?? '—',
            'head_name' => $s->salaryHead?->name ?? $s->payroll_month,
            'employee_name' => $emp?->name ?? 'Employee',
            'employee_code' => $emp?->employee_id ?? '',
            'designation' => $emp?->designation ?: 'Staff',
            'gross_salary' => (float) $s->gross_salary,
            'sales_commission' => (float) ($s->sales_commission ?? 0),
            'deductions' => (float) $s->deductions,
            'net_salary' => (float) $s->net_salary,
            'status' => $s->status,
            'bank_name' => $s->companyBankAccount?->bank_name ?? '',
            'can_pay' => $s->status !== 'Paid' && (float) $s->net_salary > 0,
            'delete_url' => route('payroll.salary.destroy', $s->id),
        ];
        $allowComps = $emp ? $emp->salaryComponents->where('type', 'allowance')->values() : collect();
        $dedComps = $emp ? $emp->salaryComponents->where('type', 'deduction')->values() : collect();

        $earnings = [];
        if ($allowComps->isNotEmpty()) {
            foreach ($allowComps as $ac) {
                $earnings[] = [
                    'name' => $ac->name,
                    'percent' => $ac->calculation_type === 'Percentage' ? number_format((float)$ac->configured_value, 2) . '%' : null,
                    'amount' => (float) $ac->calculated_amount,
                ];
            }
        } else {
            if ((float) $s->basic_salary > 0) {
                $earnings[] = ['name' => 'Basic Salary', 'percent' => null, 'amount' => (float) $s->basic_salary];
            }
            $earnings[] = ['name' => 'Allowances', 'percent' => null, 'amount' => (float) $s->allowances];
        }
        if ((float) $s->overtime_pay > 0) {
            $earnings[] = ['name' => 'Overtime Pay', 'percent' => null, 'amount' => (float) $s->overtime_pay];
        }
        if ((float) ($s->sales_commission ?? 0) > 0) {
            $commLabel = $s->commissions->map(function ($c) {
                $door = $c->unit?->door_no ?: 'Unit';
                $rule = $c->commission_type === 'fixed'
                    ? ('Fixed ₹' . number_format((float) $c->commission_rate, 0))
                    : (number_format((float) $c->commission_rate, 2) . '%');
                $pct = number_format((float) $c->payout_percentage, 0) . '%';
                return "{$door} @ {$rule} ({$pct})";
            })->implode(', ');
            $earnings[] = [
                'name' => 'Sales Commission / Incentive' . ($commLabel !== '' ? ' (' . $commLabel . ')' : ''),
                'percent' => null,
                'amount' => (float) $s->sales_commission,
            ];
        }

        $deductionsList = [];
        $lopAmt = (float) ($s->lop_amount ?? 0);
        if ($dedComps->isNotEmpty()) {
            foreach ($dedComps as $dc) {
                $deductionsList[] = [
                    'name' => $dc->name,
                    'percent' => $dc->calculation_type === 'Percentage' ? number_format((float)$dc->configured_value, 2) . '%' : null,
                    'amount' => (float) $dc->calculated_amount,
                ];
            }
            if ($lopAmt > 0) {
                $deductionsList[] = ['name' => 'LOP Deduction', 'percent' => null, 'amount' => $lopAmt];
            }
        } elseif ($lopAmt > 0) {
            $deductionsList[] = ['name' => 'LOP Deduction', 'percent' => null, 'amount' => $lopAmt];
            $otherDed = round(max(0, (float) $s->deductions - $lopAmt), 2);
            if ($otherDed > 0) {
                $deductionsList[] = ['name' => 'Deductions', 'percent' => null, 'amount' => $otherDed];
            }
        } else {
            $deductionsList[] = ['name' => 'Deductions', 'percent' => null, 'amount' => (float) $s->deductions];
        }

        $salaryDetailsMap[$s->id] = [
            'id' => $s->id,
            'project_name' => $s->project?->name ?? '—',
            'employee_name' => $emp?->name ?? 'Employee',
            'employee_code' => $emp?->employee_id ?? 'N/A',
            'designation' => $emp?->designation ?: 'Staff',
            'head_name' => $s->salaryHead?->name ?? $s->payroll_month,
            'status' => $s->status,
            'total_earnings' => (float) $s->gross_salary,
            'total_deductions' => (float) $s->deductions,
            'net_salary' => (float) $s->net_salary,
            'earnings' => $earnings,
            'deductions' => $deductionsList,
            'include_sales_commission' => (bool) ($s->include_sales_commission ?? false),
            'sales_commission' => (float) ($s->sales_commission ?? 0),
        ];
    }
    $headsNameMap = $heads->pluck('name', 'id');
    $defaultAddHeadId = (string) old('salary_head_id', ($headId && $headId !== 'all') ? $headId : '');
    $defaultAddMonth = (string) old('payroll_month', $defaultAddHeadId !== '' ? ($headsNameMap[$defaultAddHeadId] ?? '') : '');
    $salaryAddInit = [
        'openAdd' => (bool) session('open_add_salary', false) || $errors->has('project_id') || $errors->has('employee_id'),
        'warning' => (string) (session('warning') ?? ''),
        'project_id' => (string) old('project_id', $defaultProjectId ?? ''),
        'salary_head_id' => $defaultAddHeadId,
        'payroll_month' => $defaultAddMonth,
        'employee_id' => (string) old('employee_id', ''),
        'allowances' => old('allowances', 0),
        'overtime_pay' => old('overtime_pay', 0),
        'deductions' => old('deductions', 0),
        'status' => (string) old('status', 'Pending'),
    ];
    $projectsListData = $projects->map(fn($p) => [
        'id' => (string) $p->id,
        'name' => $p->name,
        'is_active' => (bool) $p->is_active,
    ])->values();
    $salaryFilterInit = [
        'project_id' => (string) ($projectFilter ?? ($defaultProjectId ?: 'all')),
        'head_id' => (string) ($headId ?: 'all'),
        'status' => (string) ($statusFilter ?: 'all'),
        'default_project_id' => (string) ($defaultProjectId ?? 'all'),
    ];
    $salaryPermissionsData = [
        'edit' => auth()->user()->hasModulePermission('payroll.salary', 'edit'),
        'delete' => auth()->user()->hasModulePermission('payroll.salary', 'delete'),
    ];
@endphp
<script>
    window.__salaryEmployeesMap = @json($employeesMapData);
    window.__salaryDetailsMap = @json($salaryDetailsMap);
    window.__salaryRecordsById = @json($salaryRecordsById);
    window.__salaryTableRows = @json($salaryTableRows);
    window.__salaryPermissions = @json($salaryPermissionsData);
    window.__salaryHeadsMap = @json($headsNameMap);
    window.__salaryAddInit = @json($salaryAddInit);
    window.__salaryProjectsList = @json($projectsListData);
    window.__salaryFilterInit = @json($salaryFilterInit);
    window.__salaryExistingRefs = @json($existingReferenceNos ?? []);
    window.__salaryPayRefError = @json($errors->first('payment_reference') ?? '');
</script>
<div class="space-y-6 p-4 sm:p-6" style="font-family: 'Plus Jakarta Sans', sans-serif;" x-data="{
    openAdd: Boolean((window.__salaryAddInit || {}).openAdd),
    openEdit: false,
    openView: false,
    openPay: false,
    openDeleteModal: false,
    existingReferenceNos: window.__salaryExistingRefs || [],
    payRefDuplicateError: window.__salaryPayRefError || '',
    deleteAction: '',
    deleteName: '',
    search: '',
    projectFilterDropdownOpen: false,
    projectFilterSearch: '',
    headFilterDropdownOpen: false,
    statusFilterDropdownOpen: false,
    projectsList: window.__salaryProjectsList || [],
    defaultProjectId: (window.__salaryFilterInit || {}).default_project_id || 'all',
    filters: {
        project_id: (window.__salaryFilterInit || {}).project_id || 'all',
        head_id: (window.__salaryFilterInit || {}).head_id || 'all',
        status: (window.__salaryFilterInit || {}).status || 'all'
    },
    get selectedFilterProjectName() {
        if (!this.filters.project_id || this.filters.project_id === 'all') return 'All Projects';
        const found = (this.projectsList || []).find(p => String(p.id) === String(this.filters.project_id));
        return found ? found.name : 'All Projects';
    },
    getFilteredFilterProjects(q) {
        const list = this.projectsList || [];
        const term = (q || '').trim().toLowerCase();
        if (!term) return list;
        return list.filter(p => (p.name || '').toLowerCase().includes(term));
    },
    selectFilterProject(val) {
        this.filters.project_id = String(val);
        this.projectFilterDropdownOpen = false;
        this.projectFilterSearch = '';
        this.$nextTick(() => this.$refs.filterForm?.submit());
    },
    get selectedFilterHeadName() {
        if (!this.filters.head_id || this.filters.head_id === 'all') return 'All Payroll Heads';
        return (this.headsMap || {})[this.filters.head_id] || 'All Payroll Heads';
    },
    selectFilterHead(val) {
        this.filters.head_id = String(val);
        this.headFilterDropdownOpen = false;
        this.$nextTick(() => this.$refs.filterForm?.submit());
    },
    get selectedFilterStatusName() {
        if (!this.filters.status || this.filters.status === 'all') return 'All Statuses';
        return this.filters.status;
    },
    selectFilterStatus(val) {
        this.filters.status = String(val);
        this.statusFilterDropdownOpen = false;
        this.$nextTick(() => this.$refs.filterForm?.submit());
    },
    resetFilters() {
        this.search = '';
        this.projectFilterSearch = '';
        this.filters.project_id = this.defaultProjectId || 'all';
        this.filters.head_id = 'all';
        this.filters.status = 'all';
        window.location.href = '{{ route('payroll.salary.index') }}';
    },
    employeesMap: window.__salaryEmployeesMap || {},
    detailsMap: window.__salaryDetailsMap || {},
    recordsById: window.__salaryRecordsById || {},
    headsMap: window.__salaryHeadsMap || {},
    addWarning: (window.__salaryAddInit || {}).warning || '',
    viewItem: { project_name: '', employee_name: '', employee_code: '', designation: '', head_name: '', status: '', total_earnings: 0, total_deductions: 0, net_salary: 0, earnings: [], deductions: [] },
    addCommLoading: false,
    addCommData: { employee: null, units: [], summary: { total_locked: 0, total_earned_eligible: 0, total_previously_paid: 0, total_available_balance: 0, eligible_units_count: 0, pending_realization_count: 0 }, month_salary_check: { exists: false, has_paid_salary: false, has_pending_salary: false, this_month_commission_paid: 0, configured_allowances: 0, configured_deductions: 0, already_allowances: 0, already_deductions: 0, already_net_salary: 0, balance_allowances: 0, balance_deductions: 0, balance_salary_net: 0, records: [] } },
    addForm: {
        project_id: (window.__salaryAddInit || {}).project_id || '{{ $defaultProjectId ?? '' }}',
        salary_head_id: (window.__salaryAddInit || {}).salary_head_id || '',
        payroll_month: (window.__salaryAddInit || {}).payroll_month || '',
        employee_id: (window.__salaryAddInit || {}).employee_id || '',
        allowances: (window.__salaryAddInit || {}).allowances ?? 0,
        overtime_pay: (window.__salaryAddInit || {}).overtime_pay ?? 0,
        include_sales_commission: false,
        deductions: (window.__salaryAddInit || {}).deductions ?? 0,
        status: (window.__salaryAddInit || {}).status || 'Pending'
    },
    onSelectHead() {
        const headName = this.headsMap[this.addForm.salary_head_id];
        if (headName) {
            this.addForm.payroll_month = headName;
            this.addWarning = '';
        } else {
            this.addForm.payroll_month = '';
        }
        if (this.addForm.employee_id) {
            this.fetchAddEligibleCommissions();
        }
    },
    get isPayMonthMissing() {
        return !(this.addForm.payroll_month || '').trim() && !(this.addForm.salary_head_id || '').toString().trim();
    },
    handleAddSubmit(e) {
        if (this.isPayMonthMissing) {
            e.preventDefault();
            this.addWarning = 'Payroll month is missing. Please select a Payroll Head or enter a Payroll Month before creating the salary.';
            this.$nextTick(() => {
                if (this.$refs.payrollMonthInput) {
                    this.$refs.payrollMonthInput.focus();
                }
            });
            return false;
        }
        this.addWarning = '';
        return true;
    },
    onSelectEmployee() {
        const emp = this.employeesMap[this.addForm.employee_id];
        if (emp) {
            this.addForm.allowances = emp.allowances;
            this.addForm.deductions = emp.deductions;
        } else {
            this.addForm.allowances = 0;
            this.addForm.deductions = 0;
        }
        this.addForm.include_sales_commission = false;
        this.fetchAddEligibleCommissions();
    },
    restoreBaseSalaryForAdd() {
        const emp = this.employeesMap[this.addForm.employee_id];
        if (emp) {
            this.addForm.allowances = emp.allowances;
            this.addForm.deductions = emp.deductions;
        }
    },
    fetchAddEligibleCommissions() {
        if (!this.addForm.employee_id) {
            this.addCommData = { employee: null, units: [], summary: { total_locked: 0, total_earned_eligible: 0, total_previously_paid: 0, total_available_balance: 0, eligible_units_count: 0, pending_realization_count: 0 }, month_salary_check: { exists: false, has_paid_salary: false, has_pending_salary: false, this_month_commission_paid: 0, configured_allowances: 0, configured_deductions: 0, already_allowances: 0, already_deductions: 0, already_net_salary: 0, balance_allowances: 0, balance_deductions: 0, balance_salary_net: 0, records: [] } };
            return;
        }
        this.addCommLoading = true;
        const params = new URLSearchParams({
            employee_id: this.addForm.employee_id,
            salary_head_id: this.addForm.salary_head_id || '',
            payroll_month: this.addForm.payroll_month || ''
        });
        fetch(`{{ route('payroll.salary.eligible-commissions') }}?${params.toString()}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => {
            this.addCommData = data || this.addCommData;
            if (data?.month_salary_check?.exists) {
                this.addForm.allowances = Number(data.month_salary_check.balance_allowances ?? 0);
                this.addForm.deductions = Number(data.month_salary_check.balance_deductions ?? 0);
            }
        })
        .catch(err => console.error('Commission fetch error:', err))
        .finally(() => { this.addCommLoading = false; });
    },
    calcUnitPayout(u) {
        if (!u || !u.eligible_to_pay || !u.selected) return 0;
        const avail = parseFloat(u.available_balance_amount || 0);
        const pct = Math.min(100, Math.max(0, parseFloat(u.payout_percentage || 0)));
        return Math.min(avail, Math.round((avail * (pct / 100)) * 100) / 100);
    },
    calcUnitBalanceAfter(u) {
        const avail = parseFloat(u?.available_balance_amount || 0);
        return Math.max(0, Math.round((avail - this.calcUnitPayout(u)) * 100) / 100);
    },
    get addCommissionTotal() {
        if (!this.addForm.include_sales_commission) return 0;
        return (this.addCommData.units || []).reduce((sum, u) => sum + this.calcUnitPayout(u), 0);
    },
    get addCommissionBalanceAfterTotal() {
        if (!this.addForm.include_sales_commission) {
            return Number(this.addCommData?.summary?.total_available_balance || 0);
        }
        return (this.addCommData.units || []).reduce((sum, u) => sum + (u.eligible_to_pay ? this.calcUnitBalanceAfter(u) : 0), 0);
    },
    get addGrossPreview() {
        return Math.max(0, parseFloat(this.addForm.allowances || 0) + parseFloat(this.addForm.overtime_pay || 0) + parseFloat(this.addCommissionTotal || 0));
    },
    get addNetPreview() {
        return Math.max(0, this.addGrossPreview - parseFloat(this.addForm.deductions || 0)).toFixed(2);
    },
    editCommLoading: false,
    editCommData: { employee: null, units: [], summary: { total_locked: 0, total_earned_eligible: 0, total_previously_paid: 0, total_available_balance: 0, eligible_units_count: 0, pending_realization_count: 0 }, month_salary_check: { exists: false, has_paid_salary: false, has_pending_salary: false, this_month_commission_paid: 0, records: [] } },
    editItem: { id: null, project_id: '{{ $defaultProjectId ?? '' }}', employee_id: null, salary_head_id: null, payroll_month: '', employee_name: '', working_days: 26, present_days: 26, leave_days: 0, overtime_hours: 0, basic_salary: 0, hra: 0, allowances: 0, overtime_pay: 0, include_sales_commission: false, sales_commission: 0, deductions: 0, payment_date: '', payment_mode: 'Bank Transfer', status: 'Pending', remarks: '' },
    payItem: { id: null, employee_name: '', employee_code: '', head_name: '', net_salary: 0, lop_amount: 0, company_bank_account_id: '{{ $bankAccounts->first()?->id ?? '' }}', payment_date: '{{ now()->toDateString() }}', payment_mode: 'Bank Transfer', payment_reference: '', remarks: '' },
    initView(id) {
        if (this.detailsMap[id]) {
            this.viewItem = this.detailsMap[id];
            this.openView = true;
        }
    },
    initPay(id) {
        const d = this.detailsMap[id];
        if (d) {
            this.payItem = {
                id: d.id,
                employee_name: d.employee_name,
                employee_code: d.employee_code,
                head_name: d.head_name,
                net_salary: d.net_salary,
                lop_amount: 0,
                company_bank_account_id: '{{ $bankAccounts->first()?->id ?? '' }}',
                payment_date: '{{ now()->toDateString() }}',
                payment_mode: 'Bank Transfer',
                payment_reference: '',
                remarks: ''
            };
            this.payRefDuplicateError = '';
            this.openPay = true;
        }
    },
    validatePayReference() {
        const raw = String(this.payItem.payment_reference || '').trim();
        if (!raw) {
            this.payRefDuplicateError = '';
            return true;
        }
        const norm = raw.toLowerCase();
        if (Array.isArray(this.existingReferenceNos) && this.existingReferenceNos.some(r => String(r).toLowerCase() === norm)) {
            this.payRefDuplicateError = 'This reference number already exists.';
            return false;
        }
        this.payRefDuplicateError = '';
        return true;
    },
    validatePayForm(event) {
        if (!this.validatePayReference()) {
            event.preventDefault();
            return false;
        }
        return true;
    },
    initEdit(item) {
        this.editItem = {
            id: item.id,
            project_id: item.project_id ? String(item.project_id) : '{{ $defaultProjectId ?? '' }}',
            employee_id: item.employee_id || null,
            salary_head_id: item.salary_head_id || null,
            payroll_month: item.payroll_month || '',
            employee_name: item.employee ? item.employee.name : '',
            working_days: item.working_days || 26,
            present_days: item.present_days || 26,
            leave_days: item.leave_days || 0,
            overtime_hours: item.overtime_hours || 0,
            basic_salary: item.basic_salary || 0,
            hra: item.hra || 0,
            allowances: item.allowances || 0,
            overtime_pay: item.overtime_pay || 0,
            include_sales_commission: Boolean(item.include_sales_commission || Number(item.sales_commission || 0) > 0),
            sales_commission: Number(item.sales_commission || 0),
            deductions: item.deductions || 0,
            payment_date: item.payment_date ? String(item.payment_date).substring(0, 10) : '',
            payment_mode: item.payment_mode || 'Bank Transfer',
            status: item.status || 'Pending',
            remarks: item.remarks || ''
        };
        this.openEdit = true;
        this.fetchEditEligibleCommissions();
    },
    fetchEditEligibleCommissions() {
        if (!this.editItem.employee_id) return;
        this.editCommLoading = true;
        const params = new URLSearchParams({
            employee_id: this.editItem.employee_id,
            salary_head_id: this.editItem.salary_head_id || '',
            payroll_month: this.editItem.payroll_month || '',
            exclude_salary_id: this.editItem.id || ''
        });
        fetch(`{{ route('payroll.salary.eligible-commissions') }}?${params.toString()}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(data => { this.editCommData = data || this.editCommData; })
        .catch(err => console.error('Edit commission fetch error:', err))
        .finally(() => { this.editCommLoading = false; });
    },
    get editCommissionTotal() {
        if (this.editItem.status === 'Paid') return Number(this.editItem.sales_commission || 0);
        if (!this.editItem.include_sales_commission) return 0;
        return (this.editCommData.units || []).reduce((sum, u) => sum + this.calcUnitPayout(u), 0);
    },
    get editNetPreview() {
        const gross = parseFloat(this.editItem.basic_salary || 0) + parseFloat(this.editItem.hra || 0) + parseFloat(this.editItem.allowances || 0) + parseFloat(this.editItem.overtime_pay || 0) + parseFloat(this.editCommissionTotal || 0);
        return Math.max(0, gross - parseFloat(this.editItem.deductions || 0)).toFixed(2);
    },
    openDeleteConfirm(actionUrl, name) {
        this.deleteAction = actionUrl;
        this.deleteName = name || 'this salary record';
        this.openDeleteModal = true;
    },
    tableRows: window.__salaryTableRows || [],
    permissions: window.__salaryPermissions || { edit: false, delete: false },
    currentPage: 1,
    perPage: 10,
    perPageDropdownOpen: false,
    get filteredSalaryRows() {
        const q = (this.search || '').trim().toLowerCase();
        if (!q) return this.tableRows || [];
        return (this.tableRows || []).filter(r =>
            (r.employee_name || '').toLowerCase().includes(q) ||
            (r.employee_code || '').toLowerCase().includes(q)
        );
    },
    getEffectivePerPage() {
        if (this.perPage === 'all') return Math.max((this.filteredSalaryRows || []).length, 1);
        return Number(this.perPage) || 10;
    },
    getTotalPages() {
        return Math.max(1, Math.ceil((this.filteredSalaryRows || []).length / this.getEffectivePerPage()));
    },
    getPaginatedRows() {
        const rows = this.filteredSalaryRows || [];
        const total = this.getTotalPages();
        const safePage = Math.min(Math.max(1, this.currentPage), total);
        const size = this.getEffectivePerPage();
        const start = (safePage - 1) * size;
        return rows.slice(start, start + size);
    },
    getPageNumbers() {
        const total = this.getTotalPages();
        const cur = Math.min(Math.max(1, this.currentPage), total);
        if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
        if (cur <= 4) return [1, 2, 3, 4, 5, '...', total];
        if (cur >= total - 3) return [1, '...', total - 4, total - 3, total - 2, total - 1, total];
        return [1, '...', cur - 1, cur, cur + 1, '...', total];
    },
    matchesSearch(name, code) {
        const q = (this.search || '').trim().toLowerCase();
        if (!q) return true;
        return (name || '').toLowerCase().includes(q) || (code || '').toLowerCase().includes(q);
    },
    formatMoney(val) {
        return '₹' + Number(parseFloat(val || 0).toFixed(2)).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
}">
    {{-- Page Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl shadow-xs border border-slate-200">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Process Salary</h1>
            <p class="text-xs text-slate-500 font-medium mt-0.5">Process employee monthly salaries, earnings, deductions, and payment status</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(auth()->user()->hasModulePermission('payroll.salary', 'create'))
            <button type="button" @click="openAdd = true" class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-sm transition cursor-pointer">
                <span>+ Add Salary</span>
            </button>
            @endif
        </div>
    </div>

    @if(session('status'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-bold">{{ session('status') }}</div>
    @endif
    @if(session('warning'))
        <div class="p-4 bg-amber-50 border border-amber-300 text-amber-800 rounded-xl text-xs font-bold flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            <span>{{ session('warning') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-bold">{{ $errors->first() }}</div>
    @endif

    {{-- CV / Summary KPI Cards (Customer Ledger KPI Card Style) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Card 1: Total Employees --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between relative overflow-hidden group hover:border-[#a38c29]/50 transition-all duration-300 hover:-translate-y-1.5 cursor-default h-full">
            <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-amber-50 flex items-center justify-center text-[#a38c29] border border-amber-200/60 transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Total Employees</span>
                </div>
                <span class="shrink-0 whitespace-nowrap text-[9px] text-[#8a7522] font-bold bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200 uppercase tracking-wider shadow-sm">
                    {{ $paidCount }} Paid
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-slate-900 font-mono tracking-tight block group-hover:text-[#a38c29] transition-colors duration-300">
                    {{ $salaries->count() }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Employees Processed</p>
            </div>
        </div>

        {{-- Card 2: Total Earnings --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-blue-600 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-blue-300 transition-all duration-300 hover:-translate-y-1.5 cursor-default h-full">
            <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-blue-50 flex items-center justify-center text-blue-600 border border-blue-100/60 transition-all duration-300 group-hover:bg-blue-600 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Total Earnings</span>
                </div>
                <span class="shrink-0 whitespace-nowrap text-[9px] text-blue-700 font-bold bg-blue-50 px-2 py-0.5 rounded-md border border-blue-200 uppercase tracking-wider shadow-sm">
                    Gross
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-slate-900 font-mono tracking-tight block group-hover:text-blue-600 transition-colors duration-300">
                    ₹{{ number_format($totalGross, 2) }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Gross Salary Obligation</p>
            </div>
        </div>

        {{-- Card 3: Total Deductions --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-rose-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-rose-300 transition-all duration-300 hover:-translate-y-1.5 cursor-default h-full">
            <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-rose-50 flex items-center justify-center text-rose-600 border border-rose-100/60 transition-all duration-300 group-hover:bg-rose-600 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Total Deductions</span>
                </div>
                <span class="shrink-0 whitespace-nowrap text-[9px] text-rose-700 font-bold bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200 uppercase tracking-wider shadow-sm">
                    Deducted
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-rose-600 font-mono tracking-tight block">
                    ₹{{ number_format($totalDeductions, 2) }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">All Statutory &amp; Other</p>
            </div>
        </div>

        {{-- Card 4: Net Payable --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 flex flex-col justify-between relative overflow-hidden group hover:border-emerald-200 transition-all duration-300 hover:-translate-y-1.5 cursor-default h-full">
            <div class="flex items-center justify-between gap-2 mb-4 relative z-10 min-w-0">
                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 border border-emerald-100/60 transition-all duration-300 group-hover:bg-emerald-600 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider truncate">Net Payable</span>
                </div>
                <span class="shrink-0 whitespace-nowrap text-[9px] text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200 uppercase tracking-wider shadow-sm">
                    Net Pay
                </span>
            </div>
            <div class="relative z-10 mt-1">
                <span class="text-2xl font-black text-emerald-700 font-mono tracking-tight block">
                    ₹{{ number_format($totalNet, 2) }}
                </span>
                <p class="text-[9px] text-slate-400 mt-1.5 font-medium">Earnings &minus; Deductions</p>
            </div>
        </div>
    </div>

    {{-- Ultra-Clean Modern Light Search & Filter Panel (Unit Master Design) --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm transition-all">
        <form x-ref="filterForm" method="GET" action="{{ route('payroll.salary.index') }}" class="hidden">
            <input type="hidden" name="project_id" :value="filters.project_id">
            <input type="hidden" name="head_id" :value="filters.head_id">
            <input type="hidden" name="status" :value="filters.status">
        </form>

        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 flex-1">
                {{-- Pro Light Search Input --}}
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="w-4 h-4 text-[#a38c29] group-focus-within:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" placeholder="Search employee name or code..."
                           x-model="search"
                           @input="currentPage = 1"
                           class="w-full erp-search-input placeholder-slate-400">
                    <div class="absolute inset-y-0 right-0 pr-2 flex items-center">
                        <button type="button" x-show="search" @click="search = ''" x-cloak
                                class="p-1 rounded-md bg-slate-200/70 hover:bg-rose-500 hover:text-white text-slate-600 transition" title="Clear Search">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Project Filter (Custom Searchable Gold Popover, Default Active Project) --}}
                <div class="relative" @click.outside="projectFilterDropdownOpen = false">
                    <div @click="projectFilterDropdownOpen = !projectFilterDropdownOpen; headFilterDropdownOpen = false; statusFilterDropdownOpen = false; if (projectFilterDropdownOpen) { $nextTick(() => $refs.filterProjectSearchInput?.focus()); }"
                         class="erp-dropdown-trigger"
                         :class="projectFilterDropdownOpen ? 'active' : ''">
                        <div class="flex items-center gap-2 truncate min-w-0 flex-1">
                            <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-3"/>
                            </svg>
                            <span class="truncate font-extrabold text-slate-800" x-text="selectedFilterProjectName"></span>
                        </div>
                        <div class="flex items-center gap-1 shrink-0 ml-1">
                            <template x-if="filters.project_id && filters.project_id !== 'all'">
                                <span @click.stop="selectFilterProject('all')" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Show all projects">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </span>
                            </template>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="projectFilterDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                    </div>

                    <div x-show="projectFilterDropdownOpen" x-transition
                         class="erp-dropdown-popover"
                         style="display: none;">
                        <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 z-10">
                            <div class="relative">
                                <svg class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <input type="text" x-model="projectFilterSearch" x-ref="filterProjectSearchInput" placeholder="Search project..."
                                       class="w-full pl-8 pr-7 py-1.5 bg-white border border-slate-200 focus:border-[#a38c29] focus:ring-2 focus:ring-[#a38c29]/10 rounded-xl text-xs focus:outline-none transition-all placeholder:text-slate-400 font-medium"
                                       @keydown.escape="projectFilterDropdownOpen = false">
                                <template x-if="projectFilterSearch">
                                    <button type="button" @click="projectFilterSearch = ''; $refs.filterProjectSearchInput?.focus()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">✕</button>
                                </template>
                            </div>
                        </div>
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                            <div @click="selectFilterProject('all')"
                                 x-show="!projectFilterSearch || 'all projects'.includes(projectFilterSearch.toLowerCase())"
                                 class="erp-dropdown-option flex items-center justify-between gap-2"
                                 :class="filters.project_id === 'all' ? 'selected-all' : ''">
                                <span>All Projects</span>
                                <span class="text-[10px] text-slate-400 font-normal" x-text="'(' + (projectsList ? projectsList.length : 0) + ')'"></span>
                            </div>
                            <template x-for="proj in getFilteredFilterProjects(projectFilterSearch)" :key="proj.id">
                                <div @click="selectFilterProject(proj.id)"
                                     class="erp-dropdown-option flex items-center justify-between gap-2"
                                     :class="String(filters.project_id) === String(proj.id) ? 'selected' : ''">
                                    <span class="truncate" x-text="proj.name"></span>
                                    <span class="flex items-center gap-1.5 shrink-0">
                                        <template x-if="proj.is_active">
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-black uppercase">Active</span>
                                        </template>
                                    </span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Payroll Head Filter (Custom Gold Popover) --}}
                <div class="relative" @click.outside="headFilterDropdownOpen = false">
                    <div @click="headFilterDropdownOpen = !headFilterDropdownOpen; projectFilterDropdownOpen = false; statusFilterDropdownOpen = false;"
                         class="erp-dropdown-trigger"
                         :class="headFilterDropdownOpen ? 'active' : ''">
                        <div class="flex items-center gap-2 truncate">
                            <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span class="truncate font-extrabold text-slate-800" x-text="selectedFilterHeadName"></span>
                        </div>
                        <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="headFilterDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>

                    <div x-show="headFilterDropdownOpen" x-transition
                         class="erp-dropdown-popover"
                         style="display: none;">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                            <div @click="selectFilterHead('all')"
                                 class="erp-dropdown-option"
                                 :class="!filters.head_id || filters.head_id === 'all' ? 'selected-all' : ''">
                                <span>All Payroll Heads</span>
                            </div>
                            @foreach($heads as $h)
                                <div @click="selectFilterHead('{{ $h->id }}')"
                                     class="erp-dropdown-option"
                                     :class="String(filters.head_id) === '{{ $h->id }}' ? 'selected' : ''">
                                    <span>{{ $h->name }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Status Filter (Custom Gold Popover) --}}
                <div class="relative" @click.outside="statusFilterDropdownOpen = false">
                    <div @click="statusFilterDropdownOpen = !statusFilterDropdownOpen; projectFilterDropdownOpen = false; headFilterDropdownOpen = false;"
                         class="erp-dropdown-trigger"
                         :class="statusFilterDropdownOpen ? 'active' : ''">
                        <div class="flex items-center gap-2 truncate">
                            <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h10M7 12h10m-7 5h7"/>
                            </svg>
                            <span class="truncate font-extrabold text-slate-800" x-text="selectedFilterStatusName"></span>
                        </div>
                        <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="statusFilterDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>

                    <div x-show="statusFilterDropdownOpen" x-transition
                         class="erp-dropdown-popover"
                         style="display: none;">
                        <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                            <div @click="selectFilterStatus('all')"
                                 class="erp-dropdown-option"
                                 :class="!filters.status || filters.status === 'all' ? 'selected-all' : ''">
                                <span>All Statuses</span>
                            </div>
                            <div @click="selectFilterStatus('Pending')"
                                 class="erp-dropdown-option"
                                 :class="filters.status === 'Pending' ? 'selected' : ''">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                    <span>Pending</span>
                                </div>
                            </div>
                            <div @click="selectFilterStatus('Processed')"
                                 class="erp-dropdown-option"
                                 :class="filters.status === 'Processed' ? 'selected' : ''">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                    <span>Processed</span>
                                </div>
                            </div>
                            <div @click="selectFilterStatus('Paid')"
                                 class="erp-dropdown-option"
                                 :class="filters.status === 'Paid' ? 'selected' : ''">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <span>Paid</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Reset Filters Button --}}
            <button type="button" @click="resetFilters()"
                    class="inline-flex items-center justify-center gap-2 rounded-xl theme-btn px-5 h-[38px] text-xs font-extrabold uppercase tracking-wider group active:scale-95 shrink-0 cursor-pointer">
                <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Reset Filters</span>
            </button>
        </div>
    </div>

    {{-- Employees Salary Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs">
        <div class="overflow-x-auto rounded-t-2xl">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider">
                    <tr>
                        <th class="px-4 py-3.5 erp-table-header w-12 text-center">#</th>
                        <th class="px-4 py-3.5 erp-table-header">Project</th>
                        <th class="px-4 py-3.5 erp-table-header">Payroll Head</th>
                        <th class="px-4 py-3.5 erp-table-header">Employee</th>
                        <th class="px-4 py-3.5 erp-table-header text-right">Total Earnings (₹)</th>
                        <th class="px-4 py-3.5 erp-table-header text-right">Deductions (₹)</th>
                        <th class="px-4 py-3.5 erp-table-header text-right">Net Salary (₹)</th>
                        <th class="px-4 py-3.5 erp-table-header text-center">Status</th>
                        <th class="px-4 py-3.5 erp-table-header text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <template x-for="(row, rIdx) in getPaginatedRows()" :key="'sal-' + row.id">
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 text-center text-slate-400 font-bold" x-text="((Math.min(Math.max(1, currentPage), getTotalPages()) - 1) * getEffectivePerPage()) + rIdx + 1"></td>
                            <td class="px-4 py-3 font-semibold text-slate-700" x-text="row.project_name"></td>
                            <td class="px-4 py-3 font-semibold text-slate-700" x-text="row.head_name"></td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900" x-text="row.employee_name"></div>
                                <div class="text-[10px] font-mono text-slate-400" x-text="(row.employee_code || '') + ' • ' + (row.designation || 'Staff')"></div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-emerald-700">
                                <div x-text="formatMoney(row.gross_salary)"></div>
                                <div x-show="Number(row.sales_commission || 0) > 0" class="text-[9px] font-bold text-amber-700 mt-0.5" x-text="'+ Comm: ' + formatMoney(row.sales_commission)"></div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-rose-600" x-text="'-' + formatMoney(row.deductions)"></td>
                            <td class="px-4 py-3 text-right font-mono font-extrabold text-slate-900" x-text="formatMoney(row.net_salary)"></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                      :class="row.status === 'Paid' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : (row.status === 'Processed' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-amber-50 text-amber-700 border border-amber-200')"
                                      x-text="row.status"></span>
                                <div x-show="row.status === 'Paid' && row.bank_name" class="text-[9px] text-slate-400 font-semibold mt-0.5 truncate max-w-[140px] mx-auto" :title="row.bank_name" x-text="row.bank_name"></div>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button type="button" x-show="row.can_pay && permissions.edit" @click="initPay(row.id)" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-extrabold uppercase tracking-wider transition inline-flex items-center gap-1 shadow-xs cursor-pointer" title="Pay Salary via Company Bank Account">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                        <span>Pay</span>
                                    </button>
                                    <button type="button" @click="initView(row.id)" class="p-2 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29]/20 text-[#a38c29] hover:text-[#8a7522] transition inline-flex items-center justify-center shadow-xs cursor-pointer" title="View Salary Breakdown">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                    <button type="button" x-show="permissions.edit" @click="if (recordsById[row.id]) initEdit(recordsById[row.id])" class="p-2 rounded-lg bg-[#09876B]/10 hover:bg-[#09876B]/20 text-[#09876B] hover:text-[#076852] transition inline-flex items-center justify-center shadow-xs cursor-pointer" title="Edit Salary">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>
                                    <button type="button" x-show="permissions.delete" @click="openDeleteConfirm(row.delete_url, row.employee_name)" class="p-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 hover:text-rose-700 transition inline-flex items-center justify-center shadow-xs cursor-pointer" title="Delete Salary">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <template x-if="filteredSalaryRows.length === 0">
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-slate-400 italic">No salary records found.</td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- ── Table Pagination (Polished ERP DataTable Bar — Treasury Report style) ── --}}
        <div class="treasury-pagination-bar px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl print:hidden" x-show="filteredSalaryRows.length > 0">
            {{-- Left: Entries Info --}}
            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                    <span>
                        Showing
                        <span class="font-black text-slate-900 font-mono" x-text="filteredSalaryRows.length > 0 ? ((currentPage - 1) * getEffectivePerPage() + 1) : 0"></span>
                        –
                        <span class="font-black text-slate-900 font-mono" x-text="Math.min(currentPage * getEffectivePerPage(), filteredSalaryRows.length)"></span>
                        of
                        <span class="font-black text-[#8a7522] font-mono" x-text="filteredSalaryRows.length"></span>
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
                    <button type="button" @click="if (currentPage > 1) currentPage--"
                            :disabled="currentPage <= 1"
                            class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        <span>Prev</span>
                    </button>

                    <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>

                    <template x-for="(p, idx) in getPageNumbers()" :key="'salpg-' + idx + '-' + p">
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

                    <button type="button" @click="if (currentPage < getTotalPages()) currentPage++"
                            :disabled="currentPage >= getTotalPages()"
                            class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed disabled:hover:bg-transparent cursor-pointer">
                        <span>Next</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- View Salary Details Modal --}}
    <div x-show="openView" x-cloak style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden border-0 ring-0 outline-none" @click.outside="openView = false">
            <div class="bg-[#2a2415] p-5 text-white flex items-center justify-between border-b border-[#a38c29]/30">
                <div>
                    <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40 mb-1" x-text="viewItem.head_name"></span>
                    <h3 class="font-black text-sm uppercase tracking-wider text-white">
                        <span x-text="viewItem.employee_name"></span>
                        <span class="text-[#f3e5ab] font-mono text-xs ml-1" x-text="'(' + viewItem.employee_code + ')'"></span>
                    </h3>
                    <p class="text-[11px] text-white/70 mt-0.5" x-text="viewItem.designation"></p>
                </div>
                <button type="button" @click="openView = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer">✕</button>
            </div>
            <div class="p-6 space-y-4 text-xs font-sans max-h-[75vh] overflow-y-auto">
                {{-- EARNINGS --}}
                <div class="rounded-xl border border-emerald-200/80 overflow-hidden">
                    <div class="px-3.5 py-2 bg-emerald-50/70 border-b border-emerald-200/70 flex items-center justify-between">
                        <span class="text-[10px] font-black uppercase tracking-wider text-emerald-800 flex items-center gap-1.5">
                            <span>&uarr;</span>
                            <span>Earnings</span>
                        </span>
                        <span class="text-[10px] font-bold uppercase text-emerald-700">Amount</span>
                    </div>
                    <div class="divide-y divide-slate-100 bg-white">
                        <template x-for="(e, idx) in viewItem.earnings" :key="idx">
                            <div class="px-3.5 py-2 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-slate-800" x-text="e.name"></span>
                                    <template x-if="e.percent">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700" x-text="e.percent"></span>
                                    </template>
                                </div>
                                <span class="font-mono font-bold text-slate-800" x-text="formatMoney(e.amount)"></span>
                            </div>
                        </template>
                    </div>
                    <div class="px-3.5 py-2 bg-emerald-50/80 border-t border-emerald-200/70 flex items-center justify-between font-extrabold text-emerald-800">
                        <span class="text-[10px] uppercase tracking-wider">Total Earnings</span>
                        <span class="font-mono" x-text="formatMoney(viewItem.total_earnings)"></span>
                    </div>
                </div>

                {{-- DEDUCTIONS --}}
                <div class="rounded-xl border border-rose-200/80 overflow-hidden">
                    <div class="px-3.5 py-2 bg-rose-50/70 border-b border-rose-200/70 flex items-center justify-between">
                        <span class="text-[10px] font-black uppercase tracking-wider text-rose-800 flex items-center gap-1.5">
                            <span>&darr;</span>
                            <span>Deductions</span>
                        </span>
                        <span class="text-[10px] font-bold uppercase text-rose-700">Amount</span>
                    </div>
                    <div class="divide-y divide-slate-100 bg-white">
                        <template x-for="(d, idx) in viewItem.deductions" :key="idx">
                            <div class="px-3.5 py-2 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-slate-800" x-text="d.name"></span>
                                    <template x-if="d.percent">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700" x-text="d.percent"></span>
                                    </template>
                                </div>
                                <span class="font-mono font-bold text-rose-600" x-text="formatMoney(d.amount)"></span>
                            </div>
                        </template>
                    </div>
                    <div class="px-3.5 py-2 bg-rose-50/80 border-t border-rose-200/70 flex items-center justify-between font-extrabold text-rose-800">
                        <span class="text-[10px] uppercase tracking-wider">Total Deductions</span>
                        <span class="font-mono" x-text="formatMoney(viewItem.total_deductions)"></span>
                    </div>
                </div>

                {{-- Net Summary --}}
                <div class="rounded-xl border border-slate-200 overflow-hidden">
                    <div class="px-4 py-2 bg-slate-50 flex items-center justify-between border-b border-slate-200/70">
                        <span class="font-semibold text-slate-600">Total Earnings</span>
                        <span class="font-mono font-bold text-slate-800" x-text="formatMoney(viewItem.total_earnings)"></span>
                    </div>
                    <div class="px-4 py-2 bg-slate-50 flex items-center justify-between border-b border-slate-200/70">
                        <span class="font-semibold text-slate-600">Total Deductions</span>
                        <span class="font-mono font-bold text-rose-600" x-text="'-' + formatMoney(viewItem.total_deductions)"></span>
                    </div>
                    <div class="px-4 py-3 bg-[#2a2415] text-white flex items-center justify-between">
                        <span class="font-black uppercase tracking-wider text-xs">Net Salary</span>
                        <span class="font-mono font-black text-sm text-[#f3e5ab]" x-text="formatMoney(viewItem.net_salary)"></span>
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="button" @click="openView = false" class="px-5 py-2 rounded-xl bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-bold uppercase cursor-pointer">Close</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Add Salary Modal --}}
    <div x-show="openAdd" x-cloak style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
        <div class="w-full max-w-4xl max-h-[90vh] bg-white rounded-2xl shadow-2xl overflow-hidden border-0 ring-0 outline-none flex flex-col" @click.outside="openAdd = false">
            <div class="bg-[#2a2415] px-6 py-4 text-white flex items-center justify-between border-b border-[#a38c29]/30 shrink-0">
                <h3 class="font-black text-sm uppercase tracking-wider text-white">Add Employee Salary</h3>
                <button type="button" @click="openAdd = false" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer">✕</button>
            </div>
            <form action="{{ route('payroll.salary.store') }}" method="POST" @submit="handleAddSubmit($event)" class="flex flex-col flex-1 min-h-0 overflow-hidden text-xs font-sans">
                @csrf
                <input type="hidden" name="basic_salary" value="0">
                <div class="p-5 sm:p-6 space-y-4 overflow-y-auto flex-1 min-h-0">
                <div x-show="addWarning || isPayMonthMissing" x-cloak class="p-3 bg-amber-50 border border-amber-300 text-amber-800 rounded-xl text-xs font-semibold flex items-start gap-2">
                    <svg class="w-4 h-4 shrink-0 text-amber-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    <div>
                        <span class="font-extrabold uppercase tracking-wider text-[10px] text-amber-700 block">Warning</span>
                        <span x-text="addWarning || 'Payroll month is missing. Please select a Payroll Head or enter a Payroll Month before creating the salary.'"></span>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Project *</label>
                        <select name="project_id" required x-model="addForm.project_id" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-900">
                            <option value="">-- Select Project --</option>
                            @foreach($projects as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}{{ $p->is_active ? ' (Active)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('project_id')
                            <p class="mt-1 text-[10px] font-bold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Payroll Head</label>
                        <select name="salary_head_id" x-model="addForm.salary_head_id" @change="onSelectHead()" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-900">
                            <option value="">-- Standalone --</option>
                            @foreach($heads as $h)
                                <option value="{{ $h->id }}">{{ $h->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Payroll Month *</label>
                        <input type="text" name="payroll_month" x-ref="payrollMonthInput" x-model="addForm.payroll_month" @input.debounce.300ms="if (addForm.payroll_month.trim()) addWarning = ''; fetchAddEligibleCommissions();" placeholder="e.g. November 2026" class="w-full px-3 py-2 text-xs rounded-xl border bg-slate-50 font-semibold text-slate-900" :class="(addWarning || isPayMonthMissing) ? 'border-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-300' : 'border-slate-200'">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Employee *</label>
                        <select name="employee_id" required x-model="addForm.employee_id" @change="onSelectEmployee()" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-900">
                            <option value="">Select Employee...</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->employee_id }})</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Monthly Salary & Commission Balance Check Banner --}}
                    <template x-if="addForm.employee_id && addCommData.month_salary_check && addCommData.month_salary_check.exists">
                        <div class="sm:col-span-2 p-3.5 rounded-xl border border-blue-200 bg-blue-50/70 text-blue-900 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[10px] font-black uppercase tracking-wider text-blue-800">Monthly Salary &amp; Commission Check</span>
                                <span class="text-[10px] font-mono font-bold text-blue-700" x-text="'Commission Already Paid This Month: ' + formatMoney(addCommData.month_salary_check.this_month_commission_paid || 0)"></span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-[11px] bg-white/80 rounded-lg border border-blue-100 p-2.5">
                                <div>
                                    <span class="block text-[9px] font-bold uppercase text-slate-400">Monthly Salary</span>
                                    <span class="font-mono font-extrabold text-slate-800" x-text="formatMoney(addCommData.month_salary_check.configured_allowances || 0)"></span>
                                </div>
                                <div>
                                    <span class="block text-[9px] font-bold uppercase text-slate-400">Already Entered This Month</span>
                                    <span class="font-mono font-extrabold text-rose-600" x-text="'- ' + formatMoney(addCommData.month_salary_check.already_allowances || 0)"></span>
                                </div>
                                <div>
                                    <span class="block text-[9px] font-bold uppercase text-slate-400">Balance Salary Payable</span>
                                    <span class="font-mono font-black text-emerald-700" x-text="formatMoney(addCommData.month_salary_check.balance_salary_net || 0)"></span>
                                </div>
                            </div>
                            <div class="text-[10px] font-semibold text-blue-800">
                                Already recorded salary/commission for this month has been deducted so Net Salary shows only the remaining balance.
                            </div>
                        </div>
                    </template>

                    {{-- Sales Commission / Incentive Checkbox & Eligible Units Breakdown --}}
                    <div x-show="addForm.employee_id" class="sm:col-span-2 rounded-xl border border-amber-200 bg-amber-50/40 p-3.5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                <input type="checkbox" name="include_sales_commission" value="1" x-model="addForm.include_sales_commission"
                                       class="w-4 h-4 rounded border-amber-400 text-[#a38c29] focus:ring-[#a38c29]/30 cursor-pointer">
                                <span class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Include Sales Commission / Incentive</span>
                            </label>
                            <div class="flex items-center gap-2">
                                <span x-show="addCommLoading" class="text-[10px] text-amber-700 font-bold">Checking units...</span>
                                <span class="px-2 py-0.5 rounded-md bg-white border border-amber-200 font-mono text-[11px] font-extrabold text-amber-800"
                                      x-text="'Eligible Bal: ' + formatMoney(addCommData.summary?.total_available_balance || 0)"></span>
                            </div>
                        </div>

                        <div x-show="addForm.include_sales_commission" x-transition class="space-y-2.5">
                            <template x-if="(addCommData.units || []).length === 0">
                                <p class="text-[11px] text-slate-500 italic bg-white p-2.5 rounded-lg border border-slate-200">
                                    No Sold units are assigned to this employee yet.
                                </p>
                            </template>

                            <template x-if="(addCommData.units || []).length > 0">
                                <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                                    <table class="w-full text-[11px] text-left border-collapse">
                                        <thead class="bg-slate-100 text-[9px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                            <tr>
                                                <th class="py-2 px-2 w-7 text-center">Use</th>
                                                <th class="py-2 px-2">Sold Unit / Customer</th>
                                                <th class="py-2 px-2">Payment &amp; Cheque Status</th>
                                                <th class="py-2 px-2 text-right">Eligible &amp; Balance</th>
                                                <th class="py-2 px-2 text-center w-24">Payout %</th>
                                                <th class="py-2 px-2 text-right">Pay Now</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <template x-for="(u, uIdx) in addCommData.units" :key="'add_cu_' + u.sale_unit_id">
                                                <tr :class="u.eligible_to_pay ? 'bg-white' : 'bg-slate-50/70 opacity-75'">
                                                    <td class="py-2 px-2 text-center align-top">
                                                        <input type="hidden" :name="`commission_units[${uIdx}][sale_unit_id]`" :value="u.sale_unit_id">
                                                        <input type="hidden" :name="`commission_units[${uIdx}][selected]`" :value="(u.eligible_to_pay && u.selected) ? '1' : '0'">
                                                        <input type="hidden" :name="`commission_units[${uIdx}][payout_percentage]`" :value="u.payout_percentage">
                                                        <input type="checkbox" x-model="u.selected" :disabled="!u.eligible_to_pay"
                                                               class="rounded border-slate-300 text-[#a38c29] focus:ring-[#a38c29]/30 cursor-pointer disabled:cursor-not-allowed">
                                                    </td>
                                                    <td class="py-2 px-2 align-top">
                                                        <div class="font-extrabold text-slate-900" x-text="u.door_no + ' (' + u.project_name + ')'"></div>
                                                        <div class="text-[10px] text-slate-500" x-text="u.customer_name + ' • ' + u.sale_number"></div>
                                                        <div class="text-[10px] font-mono text-slate-500" x-text="'Rule: ' + (u.commission_type === 'fixed' ? ('Fixed ' + formatMoney(u.commission_rate)) : (Number(u.commission_rate).toFixed(2) + '%'))"></div>
                                                    </td>
                                                    <td class="py-2 px-2 align-top space-y-1">
                                                        <div class="font-mono font-bold text-emerald-700" x-text="'Realized: ' + formatMoney(u.unit_realized_amount)"></div>
                                                        <template x-if="u.pending_cheque_amount > 0">
                                                            <div class="text-[9px] font-bold text-amber-700" x-text="'Pending Cheque: ' + formatMoney(u.pending_cheque_amount)"></div>
                                                        </template>
                                                        <template x-if="u.bounced_cheque_amount > 0">
                                                            <div class="text-[9px] font-bold text-rose-600" x-text="'Bounced: ' + formatMoney(u.bounced_cheque_amount)"></div>
                                                        </template>
                                                        <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase border"
                                                              :class="u.eligibility_status === 'Eligible for Payout' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (u.eligibility_status.startsWith('Paid') ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-amber-50 text-amber-700 border-amber-200')"
                                                              x-text="u.eligibility_status"></span>
                                                    </td>
                                                    <td class="py-2 px-2 text-right font-mono align-top">
                                                        <div class="text-[10px] text-slate-500" x-text="'Earned: ' + formatMoney(u.earned_eligible_amount)"></div>
                                                        <div class="text-[10px] text-slate-500" x-text="'Paid: ' + formatMoney(u.previously_paid_amount)"></div>
                                                        <div class="font-extrabold text-slate-900" x-text="'Bal: ' + formatMoney(u.available_balance_amount)"></div>
                                                    </td>
                                                    <td class="py-2 px-2 text-center align-top">
                                                        <input type="number" step="0.01" min="0" max="100" x-model="u.payout_percentage"
                                                               :disabled="!u.eligible_to_pay || !u.selected"
                                                               class="w-16 px-1.5 py-1 text-center font-mono font-bold border border-slate-200 rounded-lg text-[11px] bg-slate-50 disabled:opacity-50">
                                                    </td>
                                                    <td class="py-2 px-2 text-right font-mono align-top">
                                                        <div class="font-extrabold text-emerald-700" x-text="formatMoney(calcUnitPayout(u))"></div>
                                                        <div class="text-[9px] text-slate-400" x-text="'Bal After: ' + formatMoney(calcUnitBalanceAfter(u))"></div>
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                        <tfoot class="bg-amber-50/70 border-t border-amber-200 font-extrabold text-[11px]">
                                            <tr>
                                                <td colspan="4" class="py-2 px-2 text-right uppercase text-[10px] text-slate-700">Sales Commission / Incentive (This Payslip)</td>
                                                <td class="py-2 px-2 text-center font-mono text-slate-500 text-[10px]" x-text="'Bal: ' + formatMoney(addCommissionBalanceAfterTotal)"></td>
                                                <td class="py-2 px-2 text-right font-mono text-emerald-800" x-text="formatMoney(addCommissionTotal)"></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Allowances / Earnings (₹)</label>
                        <input type="number" step="0.01" min="0" name="allowances" x-model="addForm.allowances" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-bold font-mono text-slate-900">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Overtime Pay (₹)</label>
                        <input type="number" step="0.01" min="0" name="overtime_pay" x-model="addForm.overtime_pay" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-bold font-mono text-slate-900">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Deductions (₹)</label>
                        <input type="number" step="0.01" min="0" name="deductions" x-model="addForm.deductions" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-bold font-mono text-slate-900">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Status *</label>
                        <select name="status" x-model="addForm.status" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-900">
                            <option value="Pending">Pending</option>
                            <option value="Processed">Processed</option>
                            <option value="Paid">Paid</option>
                        </select>
                    </div>

                    {{-- Split Salary Calculation Summary Card (Matching Refund Calculation Card Style) --}}
                    <div class="sm:col-span-2 bg-white rounded-2xl overflow-hidden shadow-2xs"
                         style="background-color: #ffffff; border: 1px solid #cbd5e1; border-radius: 16px;">
                        <div class="px-4 py-2.5 flex items-center gap-2.5 font-bold text-xs sm:text-sm tracking-wide text-white erp-table-header"
                             style="background-color: #534E47 !important; color: #ffffff !important;">
                            <svg class="w-4 h-4 text-amber-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            <span>Salary Calculation</span>
                        </div>
                        <div class="p-4 sm:p-5 space-y-2.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-700">Salary / Allowances (Earnings)</span>
                                <span class="font-mono font-bold text-slate-900 text-sm inline-block cursor-help"
                                      :data-amt-words="Number(addForm.allowances || 0)"
                                      x-text="formatMoney(parseFloat(addForm.allowances || 0))"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-700">Commission / Incentive</span>
                                <span class="font-mono font-bold text-sm inline-block cursor-help"
                                      :data-amt-words="Number(addCommissionTotal || 0)"
                                      :class="Number(addCommissionTotal || 0) > 0 ? 'text-emerald-600' : 'text-slate-900'"
                                      x-text="Number(addCommissionTotal || 0) > 0 ? '+ ' + formatMoney(addCommissionTotal) : '₹0.00'"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-700">Extra Amount (Overtime Pay)</span>
                                <span class="font-mono font-bold text-sm inline-block cursor-help"
                                      :data-amt-words="Number(addForm.overtime_pay || 0)"
                                      :class="parseFloat(addForm.overtime_pay || 0) > 0 ? 'text-emerald-600' : 'text-slate-900'"
                                      x-text="parseFloat(addForm.overtime_pay || 0) > 0 ? '+ ' + formatMoney(parseFloat(addForm.overtime_pay || 0)) : '₹0.00'"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs pt-2 border-t border-slate-100">
                                <span class="font-semibold text-slate-800">Total Gross Salary</span>
                                <span class="font-mono font-bold text-slate-900 text-sm inline-block cursor-help"
                                      :data-amt-words="addGrossPreview"
                                      x-text="formatMoney(addGrossPreview)"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-700">Deductions</span>
                                <span class="font-mono font-bold text-sm inline-block cursor-help"
                                      :data-amt-words="Number(addForm.deductions || 0)"
                                      :class="parseFloat(addForm.deductions || 0) > 0 ? 'text-rose-600' : 'text-slate-900'"
                                      x-text="parseFloat(addForm.deductions || 0) > 0 ? '- ' + formatMoney(parseFloat(addForm.deductions || 0)) : '₹0.00'"></span>
                            </div>
                            <div class="rounded-xl px-4 py-2.5 mt-1 flex items-center justify-between"
                                 style="background-color: #ecfdf5 !important; border: 1px solid #6ee7b7 !important; color: #065f46 !important;">
                                <span class="text-xs font-extrabold text-emerald-950">Net Salary Payable</span>
                                <span class="text-sm font-black font-mono text-emerald-700 inline-block cursor-help"
                                      :data-amt-words="Number(addNetPreview || 0)"
                                      x-text="formatMoney(Number(addNetPreview || 0))"></span>
                            </div>
                        </div>
                    </div>
                </div>
                </div>
                <div class="shrink-0 flex flex-wrap items-center justify-between gap-2 px-6 py-4 border-t border-slate-100 bg-white">
                    <div class="text-xs font-bold text-slate-600">
                        Net Salary: <span class="font-mono font-extrabold text-emerald-700" x-text="formatMoney(Number(addNetPreview || 0))"></span>
                        <span x-show="parseFloat(addForm.allowances || 0) > 0 || addCommissionTotal > 0 || parseFloat(addForm.overtime_pay || 0) > 0"
                              class="text-[10px] text-slate-500 ml-1 font-mono"
                              x-text="'(Salary: ' + formatMoney(parseFloat(addForm.allowances || 0)) + ' + Comm: ' + formatMoney(addCommissionTotal) + ' + Extra: ' + formatMoney(parseFloat(addForm.overtime_pay || 0)) + (parseFloat(addForm.deductions || 0) > 0 ? (' - Ded: ' + formatMoney(parseFloat(addForm.deductions || 0))) : '') + ')'"></span>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="openAdd = false" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-bold uppercase cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-bold uppercase cursor-pointer">Save Salary</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Salary Modal --}}
    <div x-show="openEdit" x-cloak style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl overflow-hidden border-0 ring-0 outline-none" @click.outside="openEdit = false">
            <div class="bg-[#2a2415] p-5 text-white flex items-center justify-between border-b border-[#a38c29]/30">
                <h3 class="font-black text-sm uppercase tracking-wider text-white">Edit Salary — <span x-text="editItem.employee_name"></span></h3>
                <button type="button" @click="openEdit = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer">✕</button>
            </div>
            <form :action="'{{ url('/payroll/salary') }}/' + editItem.id + '/update'" method="POST" class="p-6 space-y-4 text-xs font-sans max-h-[85vh] overflow-y-auto">
                @csrf
                <input type="hidden" name="basic_salary" :value="editItem.basic_salary">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2">
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Project *</label>
                        <select name="project_id" required x-model="editItem.project_id" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-900">
                            <option value="">-- Select Project --</option>
                            @foreach($projects as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}{{ $p->is_active ? ' (Active)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Sales Commission / Incentive in Edit Modal --}}
                    <div class="sm:col-span-2 rounded-xl border border-amber-200 bg-amber-50/40 p-3.5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="inline-flex items-center gap-2 select-none" :class="editItem.status === 'Paid' ? 'opacity-75 cursor-not-allowed' : 'cursor-pointer'">
                                <input type="checkbox" name="include_sales_commission" value="1" x-model="editItem.include_sales_commission"
                                       :disabled="editItem.status === 'Paid'"
                                       class="w-4 h-4 rounded border-amber-400 text-[#a38c29] focus:ring-[#a38c29]/30">
                                <span class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Include Sales Commission / Incentive</span>
                            </label>
                            <span class="px-2 py-0.5 rounded-md bg-white border border-amber-200 font-mono text-[11px] font-extrabold text-amber-800"
                                  x-text="editItem.status === 'Paid' ? ('Paid: ' + formatMoney(editItem.sales_commission)) : ('Eligible Bal: ' + formatMoney(editCommData.summary?.total_available_balance || 0))"></span>
                        </div>

                        <div x-show="editItem.include_sales_commission && editItem.status !== 'Paid'" x-transition class="space-y-2.5">
                            <template x-if="(editCommData.units || []).length === 0">
                                <p class="text-[11px] text-slate-500 italic bg-white p-2.5 rounded-lg border border-slate-200">No Sold units assigned to this employee.</p>
                            </template>
                            <template x-if="(editCommData.units || []).length > 0">
                                <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                                    <table class="w-full text-[11px] text-left border-collapse">
                                        <thead class="bg-slate-100 text-[9px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                            <tr>
                                                <th class="py-2 px-2 w-7 text-center">Use</th>
                                                <th class="py-2 px-2">Sold Unit / Customer</th>
                                                <th class="py-2 px-2">Payment &amp; Cheque Status</th>
                                                <th class="py-2 px-2 text-right">Eligible &amp; Balance</th>
                                                <th class="py-2 px-2 text-center w-24">Payout %</th>
                                                <th class="py-2 px-2 text-right">Pay Now</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <template x-for="(u, uIdx) in editCommData.units" :key="'edit_cu_' + u.sale_unit_id">
                                                <tr :class="u.eligible_to_pay ? 'bg-white' : 'bg-slate-50/70 opacity-75'">
                                                    <td class="py-2 px-2 text-center align-top">
                                                        <input type="hidden" :name="`commission_units[${uIdx}][sale_unit_id]`" :value="u.sale_unit_id">
                                                        <input type="hidden" :name="`commission_units[${uIdx}][selected]`" :value="(u.eligible_to_pay && u.selected) ? '1' : '0'">
                                                        <input type="hidden" :name="`commission_units[${uIdx}][payout_percentage]`" :value="u.payout_percentage">
                                                        <input type="checkbox" x-model="u.selected" :disabled="!u.eligible_to_pay"
                                                               class="rounded border-slate-300 text-[#a38c29] focus:ring-[#a38c29]/30 cursor-pointer disabled:cursor-not-allowed">
                                                    </td>
                                                    <td class="py-2 px-2 align-top">
                                                        <div class="font-extrabold text-slate-900" x-text="u.door_no + ' (' + u.project_name + ')'"></div>
                                                        <div class="text-[10px] text-slate-500" x-text="u.customer_name + ' • ' + u.sale_number"></div>
                                                    </td>
                                                    <td class="py-2 px-2 align-top space-y-1">
                                                        <div class="font-mono font-bold text-emerald-700" x-text="'Realized: ' + formatMoney(u.unit_realized_amount)"></div>
                                                        <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase border"
                                                              :class="u.eligibility_status === 'Eligible for Payout' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (u.eligibility_status.startsWith('Paid') ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-amber-50 text-amber-700 border-amber-200')"
                                                              x-text="u.eligibility_status"></span>
                                                    </td>
                                                    <td class="py-2 px-2 text-right font-mono align-top">
                                                        <div class="text-[10px] text-slate-500" x-text="'Earned: ' + formatMoney(u.earned_eligible_amount)"></div>
                                                        <div class="font-extrabold text-slate-900" x-text="'Bal: ' + formatMoney(u.available_balance_amount)"></div>
                                                    </td>
                                                    <td class="py-2 px-2 text-center align-top">
                                                        <input type="number" step="0.01" min="0" max="100" x-model="u.payout_percentage"
                                                               :disabled="!u.eligible_to_pay || !u.selected"
                                                               class="w-16 px-1.5 py-1 text-center font-mono font-bold border border-slate-200 rounded-lg text-[11px] bg-slate-50 disabled:opacity-50">
                                                    </td>
                                                    <td class="py-2 px-2 text-right font-mono align-top">
                                                        <div class="font-extrabold text-emerald-700" x-text="formatMoney(calcUnitPayout(u))"></div>
                                                        <div class="text-[9px] text-slate-400" x-text="'Bal After: ' + formatMoney(calcUnitBalanceAfter(u))"></div>
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Allowances / Earnings (₹)</label>
                        <input type="number" step="0.01" min="0" name="allowances" x-model="editItem.allowances" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-bold font-mono text-slate-900">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Overtime Pay (₹)</label>
                        <input type="number" step="0.01" min="0" name="overtime_pay" x-model="editItem.overtime_pay" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-bold font-mono text-slate-900">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Deductions (₹)</label>
                        <input type="number" step="0.01" min="0" name="deductions" x-model="editItem.deductions" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-bold font-mono text-slate-900">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Status *</label>
                        <select name="status" x-model="editItem.status" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-900">
                            <option value="Pending">Pending</option>
                            <option value="Processed">Processed</option>
                            <option value="Paid">Paid</option>
                        </select>
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
                    <div class="text-xs font-bold text-slate-600">
                        Net Salary Preview: <span class="font-mono font-extrabold text-emerald-700">₹<span x-text="editNetPreview"></span></span>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="openEdit = false" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-bold uppercase cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-bold uppercase cursor-pointer">Update Salary</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Pay Salary Modal --}}
    <div x-show="openPay" x-cloak style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden border-0 ring-0 outline-none" @click.outside="openPay = false">
            <div class="bg-[#2a2415] p-5 text-white flex items-center justify-between border-b border-[#a38c29]/30">
                <div>
                    <span class="inline-block px-2 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40 mb-1">BANK DISBURSEMENT</span>
                    <h3 class="font-black text-sm uppercase tracking-wider text-white">Pay Salary &mdash; <span x-text="payItem.employee_name"></span></h3>
                </div>
                <button type="button" @click="openPay = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer">✕</button>
            </div>
            <form :action="'{{ url('/payroll/salary') }}/' + payItem.id + '/pay'" method="POST" @submit="validatePayForm($event)" class="p-6 space-y-4 text-xs font-sans">
                @csrf
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 flex items-center justify-between">
                    <div>
                        <div class="font-extrabold text-slate-900" x-text="payItem.employee_name"></div>
                        <div class="text-[10px] font-mono text-slate-500"><span x-text="payItem.employee_code"></span> &bull; <span x-text="payItem.head_name"></span></div>
                    </div>
                    <div class="text-right">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Net Payable</div>
                        <div class="text-lg font-black font-mono text-emerald-700" x-text="formatMoney(Math.max(0, Number(payItem.net_salary || 0) - Number(payItem.lop_amount || 0)))"></div>
                        <template x-if="Number(payItem.lop_amount || 0) > 0">
                            <div class="text-[9px] font-mono text-rose-600 font-bold" x-text="'Base ' + formatMoney(payItem.net_salary) + ' - LOP ' + formatMoney(payItem.lop_amount)"></div>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Company Bank Account *</label>
                        <select name="company_bank_account_id" required x-model="payItem.company_bank_account_id" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-900">
                            @forelse($bankAccounts as $ba)
                                <option value="{{ $ba->id }}">
                                    {{ $ba->bank_name }}{{ $ba->account_number ? ' (A/C ' . $ba->account_number . ')' : '' }} &mdash; Bal: ₹{{ number_format((float)$ba->current_balance, 2) }}
                                </option>
                            @empty
                                <option value="">No active company bank accounts found</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">LOP Amount (₹)</label>
                        <input type="number" step="0.01" min="0" :max="payItem.net_salary" name="lop_amount" x-model="payItem.lop_amount" placeholder="0.00" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-bold font-mono text-rose-600">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Payment Date *</label>
                        <input type="date" name="payment_date" required x-model="payItem.payment_date" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-900">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Payment Mode</label>
                        <select name="payment_mode" x-model="payItem.payment_mode" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-900">
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="NEFT">NEFT</option>
                            <option value="RTGS">RTGS</option>
                            <option value="IMPS">IMPS</option>
                            <option value="UPI">UPI</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Reference / UTR No.</label>
                        <input type="text" name="payment_reference" x-model="payItem.payment_reference" @input="validatePayReference()" @blur="validatePayReference()" placeholder="e.g. UTR12345678"
                               :class="payRefDuplicateError ? 'border-rose-400 ring-2 ring-rose-400/20 bg-rose-50/20 focus:border-rose-500' : 'border-slate-200 bg-slate-50'"
                               class="w-full px-3 py-2 text-xs rounded-xl border font-semibold text-slate-900">
                        <p x-show="payRefDuplicateError" x-text="payRefDuplicateError" class="text-[11px] font-bold text-rose-600 mt-1" style="display: none;"></p>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Remarks</label>
                        <input type="text" name="remarks" x-model="payItem.remarks" placeholder="Optional note" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-900">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="openPay = false" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-bold uppercase cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold uppercase tracking-wider cursor-pointer shadow-sm">Confirm &amp; Pay</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Confirmation Modal --}}
    <div x-show="openDeleteModal" x-cloak x-transition.opacity style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-sm w-full shadow-2xl overflow-hidden border-0 ring-0 outline-none transform transition-all" @click.outside="openDeleteModal = false">
            <div class="bg-[#2a2415] p-5 text-white flex items-center justify-between border-b border-[#a38c29]/30">
                <div>
                    <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40 mb-1">CONFIRMATION</span>
                    <h3 class="font-black text-base uppercase tracking-wider text-white">DELETE SALARY</h3>
                </div>
                <button type="button" @click="openDeleteModal = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer">✕</button>
            </div>
            <div class="p-6 space-y-4 text-center font-sans">
                <p class="text-xs font-semibold text-slate-600">Are you sure you want to remove salary for <span class="font-bold text-slate-900" x-text="deleteName"></span>?</p>
                <form :action="deleteAction" method="POST" class="flex justify-center gap-3 pt-2">
                    @csrf
                    <button type="button" @click="openDeleteModal = false" class="px-5 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-black uppercase rounded-xl transition cursor-pointer">CANCEL</button>
                    <button type="submit" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black uppercase tracking-wider rounded-xl transition shadow-md cursor-pointer">CONFIRM DELETE</button>
                </form>
            </div>
        </div>
    </div>
</div>
</x-erp-layout>
