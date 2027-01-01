<x-erp-layout title="Unit Assignment to Marketing Staff" headerTitle="Unit Assignment to Marketing Staff">

<script>
function marketingUnitAssignmentApp() {
    return {
        projects: @json($projects->map(fn($p) => ['id' => (string)$p->id, 'name' => $p->name, 'is_active' => (bool)$p->is_active])->values()),
        defaultProjectId: @json($defaultProjectId),
        availableUnits: @json($availableUnits),
        marketingEmployees: @json($marketingEmployees),
        assignments: @json($assignments),

        // Assignment Builder State (Modal)
        openAssignModal: {{ $errors->has('project_id') || $errors->has('unit_ids') || $errors->has('employee_id') || $errors->has('commission_rate') ? 'true' : 'false' }},
        form: {
            project_id: @json($defaultProjectId),
            unit_ids: [],
            employee_id: '',
            commission_type: 'percentage',
            commission_rate: '',
            remarks: ''
        },
        projectOpen: false,
        projectSearch: '',
        unitsOpen: false,
        unitSearch: '',
        empOpen: false,
        empSearch: '',
        unitValidationMsg: '',

        // Directory Filters
        search: '',
        filterProjectId: @json($defaultProjectId),
        filterEmployeeId: '',
        filterStatus: '',
        filterProjectOpen: false,
        filterEmpOpen: false,
        filterEmpSearch: '',
        filterStatusOpen: false,

        // Pagination
        currentPage: 1,
        perPage: 10,
        perPageOpen: false,

        // Edit & Delete Modals
        openEditModal: false,
        editForm: {
            id: null,
            project_name: '',
            unit_name: '',
            unit_status: 'available',
            employee_id: '',
            commission_type: 'percentage',
            commission_rate: '',
            remarks: ''
        },
        editEmpOpen: false,
        editEmpSearch: '',

        openDeleteModal: false,
        deleteTarget: { id: null, unit_name: '', employee_name: '' },

        get filteredFormProjects() {
            const q = (this.projectSearch || '').toLowerCase().trim();
            if (!q) return this.projects || [];
            return (this.projects || []).filter(p => p.name && p.name.toLowerCase().includes(q));
        },

        get selectedFormProjectName() {
            const p = (this.projects || []).find(item => String(item.id) === String(this.form.project_id));
            return p ? p.name : 'Search & Select Project...';
        },

        get projectAvailableUnits() {
            if (!this.form.project_id) return [];
            return (this.availableUnits || []).filter(u => String(u.project_id) === String(this.form.project_id));
        },

        get filteredProjectUnits() {
            const q = (this.unitSearch || '').toLowerCase().trim();
            const list = this.projectAvailableUnits;
            if (!q) return list;
            return list.filter(u =>
                (u.door_no && u.door_no.toLowerCase().includes(q)) ||
                (u.formatted_name && u.formatted_name.toLowerCase().includes(q)) ||
                (u.unit_type && u.unit_type.toLowerCase().includes(q)) ||
                (u.floor_name && u.floor_name.toLowerCase().includes(q))
            );
        },

        get selectedUnitObjects() {
            const ids = (this.form.unit_ids || []).map(String);
            return this.projectAvailableUnits.filter(u => ids.includes(String(u.id)));
        },

        get filteredFormEmployees() {
            const q = (this.empSearch || '').toLowerCase().trim();
            if (!q) return this.marketingEmployees || [];
            return (this.marketingEmployees || []).filter(e =>
                (e.name && e.name.toLowerCase().includes(q)) ||
                (e.employee_id && e.employee_id.toLowerCase().includes(q)) ||
                (e.designation && e.designation.toLowerCase().includes(q))
            );
        },

        get selectedFormEmployee() {
            return (this.marketingEmployees || []).find(e => String(e.id) === String(this.form.employee_id)) || null;
        },

        selectFormProject(id) {
            this.form.project_id = id ? String(id) : '';
            this.form.unit_ids = [];
            this.unitValidationMsg = '';
            this.projectOpen = false;
            this.projectSearch = '';
        },

        get projectUnassignedCount() {
            return this.projectAvailableUnits.filter(u => !u.is_assigned).length;
        },

        toggleUnitSelection(unitId) {
            const unitObj = this.projectAvailableUnits.find(u => String(u.id) === String(unitId));
            if (unitObj && unitObj.is_assigned) {
                const holder = unitObj.assigned_to_name
                    ? `${unitObj.assigned_to_name}${unitObj.assigned_to_code ? ' (' + unitObj.assigned_to_code + ')' : ''}`
                    : 'another staff member';
                this.unitValidationMsg = `${unitObj.formatted_name} is already assigned to ${holder} and cannot be assigned to another staff.`;
                return;
            }
            this.unitValidationMsg = '';
            const idStr = String(unitId);
            const idx = this.form.unit_ids.indexOf(idStr);
            if (idx > -1) {
                this.form.unit_ids.splice(idx, 1);
            } else {
                this.form.unit_ids.push(idStr);
            }
        },

        isUnitSelected(unitId) {
            return this.form.unit_ids.includes(String(unitId));
        },

        selectAllFilteredUnits() {
            const ids = this.filteredProjectUnits.filter(u => !u.is_assigned).map(u => String(u.id));
            if (ids.length === 0) {
                this.unitValidationMsg = 'All shown units are already assigned to marketing staff.';
                return;
            }
            this.unitValidationMsg = '';
            const merged = new Set([...this.form.unit_ids, ...ids]);
            this.form.unit_ids = Array.from(merged);
        },

        clearSelectedUnits() {
            this.form.unit_ids = [];
            this.unitValidationMsg = '';
        },

        selectFormEmployee(emp) {
            if (!emp) {
                this.form.employee_id = '';
                this.empOpen = false;
                this.empSearch = '';
                return;
            }
            this.form.employee_id = String(emp.id);
            this.form.commission_type = emp.commission_type || 'percentage';
            if (emp.commission_rate !== null && emp.commission_rate !== undefined && emp.commission_rate !== '') {
                this.form.commission_rate = String(emp.commission_rate);
            }
            this.empOpen = false;
            this.empSearch = '';
        },

        get filteredAssignments() {
            const q = (this.search || '').toLowerCase().trim();
            return (this.assignments || []).filter(row => {
                const matchProject = !this.filterProjectId || String(row.project_id) === String(this.filterProjectId);
                const matchEmployee = !this.filterEmployeeId || String(row.employee_id) === String(this.filterEmployeeId);
                const matchStatus = !this.filterStatus || String(row.unit_status) === String(this.filterStatus);
                const matchSearch = !q ||
                    (row.project_name && row.project_name.toLowerCase().includes(q)) ||
                    (row.unit_door_no && row.unit_door_no.toLowerCase().includes(q)) ||
                    (row.unit_formatted_name && row.unit_formatted_name.toLowerCase().includes(q)) ||
                    (row.employee_name && row.employee_name.toLowerCase().includes(q)) ||
                    (row.employee_code && row.employee_code.toLowerCase().includes(q));
                return matchProject && matchEmployee && matchStatus && matchSearch;
            });
        },

        get availableAssignedCount() {
            return this.filteredAssignments.filter(r => r.unit_status === 'available').length;
        },

        get soldAssignedCount() {
            return this.filteredAssignments.filter(r => r.unit_status === 'sold').length;
        },

        getEffectivePerPage() {
            if (this.perPage === 'all') {
                return Math.max(this.filteredAssignments.length, 1);
            }
            return Number(this.perPage) || 10;
        },

        get totalPages() {
            return Math.ceil(this.filteredAssignments.length / this.getEffectivePerPage()) || 1;
        },

        get paginatedAssignments() {
            const per = this.getEffectivePerPage();
            const start = (this.currentPage - 1) * per;
            return this.filteredAssignments.slice(start, start + per);
        },

        getPageNumbers() {
            const total = this.totalPages;
            const current = this.currentPage;
            const pages = [];
            if (total <= 7) {
                for (let i = 1; i <= total; i++) pages.push(i);
            } else if (current <= 4) {
                for (let i = 1; i <= 5; i++) pages.push(i);
                pages.push('...');
                pages.push(total);
            } else if (current >= total - 3) {
                pages.push(1);
                pages.push('...');
                for (let i = total - 4; i <= total; i++) pages.push(i);
            } else {
                pages.push(1);
                pages.push('...');
                for (let i = current - 1; i <= current + 1; i++) pages.push(i);
                pages.push('...');
                pages.push(total);
            }
            return pages;
        },

        get filterProjectLabel() {
            if (!this.filterProjectId) return 'All Projects';
            const found = (this.projects || []).find(p => String(p.id) === String(this.filterProjectId));
            return found ? found.name : 'All Projects';
        },

        get filterEmployeeLabel() {
            if (!this.filterEmployeeId) return 'All Marketing Staff';
            const found = (this.marketingEmployees || []).find(e => String(e.id) === String(this.filterEmployeeId));
            return found ? found.name : 'All Marketing Staff';
        },

        get filterStatusLabel() {
            if (this.filterStatus === 'available') return 'Available';
            if (this.filterStatus === 'sold') return 'Sold';
            return 'All Unit Statuses';
        },

        get filteredEditEmployees() {
            const q = (this.editEmpSearch || '').toLowerCase().trim();
            if (!q) return this.marketingEmployees || [];
            return (this.marketingEmployees || []).filter(e =>
                (e.name && e.name.toLowerCase().includes(q)) ||
                (e.employee_id && e.employee_id.toLowerCase().includes(q))
            );
        },

        get selectedEditEmployeeName() {
            const found = (this.marketingEmployees || []).find(e => String(e.id) === String(this.editForm.employee_id));
            return found ? `${found.name} (${found.employee_id})` : 'Search & Select Employee...';
        },

        resetFilters() {
            this.search = '';
            this.filterProjectId = this.defaultProjectId || '';
            this.filterEmployeeId = '';
            this.filterStatus = '';
            this.currentPage = 1;
        },

        openAssign() {
            this.form = {
                project_id: this.filterProjectId || this.defaultProjectId || '',
                unit_ids: [],
                employee_id: '',
                commission_type: 'percentage',
                commission_rate: '',
                remarks: ''
            };
            this.unitValidationMsg = '';
            this.projectOpen = false;
            this.projectSearch = '';
            this.unitsOpen = false;
            this.unitSearch = '';
            this.empOpen = false;
            this.empSearch = '';
            this.openAssignModal = true;
        },

        openEdit(row) {
            this.editForm = {
                id: row.id,
                project_name: row.project_name,
                unit_name: row.unit_formatted_name,
                unit_status: row.unit_status,
                employee_id: String(row.employee_id),
                commission_type: row.commission_type || 'percentage',
                commission_rate: row.commission_rate,
                remarks: row.remarks || ''
            };
            this.editEmpOpen = false;
            this.editEmpSearch = '';
            this.openEditModal = true;
        },

        openDelete(row) {
            if (!row || row.unit_status !== 'available') {
                return;
            }
            this.deleteTarget = {
                id: row.id,
                unit_name: row.unit_formatted_name,
                employee_name: row.employee_name
            };
            this.openDeleteModal = true;
        },

        formatMoney(val) {
            return Number(val || 0).toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
    };
}
</script>

<div class="max-w-[1800px] mx-auto p-6 space-y-6" x-data="marketingUnitAssignmentApp()">

    {{-- Header --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="p-2.5 bg-[#a38c29]/10 text-[#a38c29] border border-[#a38c29]/20 rounded-xl shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </div>
            <div>
                <span class="inline-block px-2 py-0.5 rounded bg-amber-50 border border-amber-200/80 text-[#8a7522] text-[9px] font-black uppercase tracking-widest mb-0.5">Marketing Allocation</span>
                <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">Unit Assignment to Marketing Staff</h1>
                <p class="text-xs text-slate-500 font-medium">Assign available units by project to internal marketing employees, configure commission rules, and track Available / Sold status.</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('employees.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-extrabold uppercase tracking-wider rounded-xl transition shrink-0">
                <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span>Manage Employees</span>
            </a>
            @if(auth()->user()->hasModulePermission('employees.unit_assignments', 'create'))
            <button type="button" @click="openAssign()" class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                <span>Assign Unit(s)</span>
            </button>
            @endif
        </div>
    </div>

    {{-- Flash / Error Banners --}}
    @if(session('status') || session('success'))
    <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold flex items-center gap-3 shadow-xs">
        <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>{{ session('status') ?? session('success') }}</span>
    </div>
    @endif

    @if ($errors->any())
    <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-semibold shadow-xs">
        <ul class="list-disc list-inside space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- KPI Strip --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-[#a38c29] p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Assigned Units</span>
                <span class="text-[9px] text-[#8a7522] font-bold bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200 uppercase tracking-wider">Total</span>
            </div>
            <div>
                <span class="text-2xl font-black text-slate-900 font-mono" x-text="filteredAssignments.length"></span>
                <p class="text-[9px] text-slate-400 mt-1 font-medium">Marketing Unit Allocations</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-emerald-500 p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Available Units</span>
                <span class="text-[9px] text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200 uppercase tracking-wider">Available</span>
            </div>
            <div>
                <span class="text-2xl font-black text-emerald-600 font-mono" x-text="availableAssignedCount"></span>
                <p class="text-[9px] text-slate-400 mt-1 font-medium">Assigned &amp; Open for Sale</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 border-l-[6px] border-l-rose-500 p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider">Sold Units</span>
                <span class="text-[9px] text-rose-700 font-bold bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200 uppercase tracking-wider">Sold</span>
            </div>
            <div>
                <span class="text-2xl font-black text-rose-600 font-mono" x-text="soldAssignedCount"></span>
                <p class="text-[9px] text-slate-400 mt-1 font-medium">Assigned Units Closed / Sold</p>
            </div>
        </div>
    </div>

    {{-- Assign Units Modal Popup --}}
    @if(auth()->user()->hasModulePermission('employees.unit_assignments', 'create'))
    <div x-show="openAssignModal" x-cloak x-transition.opacity style="display: none;"
         @keydown.escape.window="openAssignModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border-0" @click.outside="openAssignModal = false">
            {{-- Modal Header --}}
            <div class="bg-[#2a2415] p-5 text-white flex items-center justify-between rounded-t-2xl border-b border-[#a38c29]/30">
                <div>
                    <span class="inline-block px-2.5 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40 mb-1">Unit Assignment</span>
                    <h2 class="font-black text-base uppercase tracking-wider text-white">Assign Available Unit(s) to Marketing Employee</h2>
                </div>
                <button type="button" @click="openAssignModal = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer">✕</button>
            </div>

            <form action="{{ route('marketing-unit-assignments.store') }}" method="POST" class="p-6 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="project_id" :value="form.project_id">
                <input type="hidden" name="employee_id" :value="form.employee_id">
                <template x-for="uid in form.unit_ids" :key="'hid-u-' + uid">
                    <input type="hidden" name="unit_ids[]" :value="uid">
                </template>

                <template x-if="marketingEmployees.length === 0">
                    <div class="p-3 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold">
                        No active Marketing employees found — set an employee's type to Marketing in Employees first.
                    </div>
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-start">

                    {{-- Step 1: Project (Search & Select) --}}
                    <div class="sm:col-span-6 relative" @click.outside="projectOpen = false">
                        <label class="block text-[10px] font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">
                            1. Project <span class="text-rose-500">*</span>
                        </label>
                        <button type="button"
                                @click="projectOpen = !projectOpen; unitsOpen = false; empOpen = false; if (projectOpen) { $nextTick(() => $refs.formProjectSearch?.focus()); }"
                                class="erp-dropdown-trigger"
                                :class="projectOpen ? 'active' : ''">
                            <div class="flex items-center gap-2 truncate min-w-0">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span class="truncate font-bold text-slate-900" x-text="selectedFormProjectName"></span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform shrink-0" :class="projectOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="projectOpen" x-cloak class="erp-dropdown-popover z-[100]" style="display: none;">
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0">
                                <input type="text" x-model="projectSearch" x-ref="formProjectSearch" placeholder="Search project..." @keydown.escape.stop="projectOpen = false"
                                       class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs focus:border-[#a38c29] focus:outline-none">
                            </div>
                            <div class="overflow-y-auto p-1.5 space-y-0.5 flex-1">
                                <template x-for="proj in filteredFormProjects" :key="'fp-' + proj.id">
                                    <button type="button" @click="selectFormProject(proj.id)"
                                            :class="String(form.project_id) === String(proj.id) ? 'bg-[#a38c29]/15 text-[#8a7522] font-black' : 'hover:bg-slate-50 text-slate-700 font-semibold'"
                                            class="w-full px-3 py-2 text-left text-xs rounded-xl transition flex items-center justify-between cursor-pointer">
                                        <span class="truncate" x-text="proj.name"></span>
                                        <svg x-show="String(form.project_id) === String(proj.id)" class="w-3.5 h-3.5 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Step 2: Available Unit(s) Multi-Select (Search & Select) --}}
                    <div class="sm:col-span-6 relative" @click.outside="unitsOpen = false">
                        <label class="block text-[10px] font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">
                            2. Available Unit(s) <span class="text-rose-500">*</span>
                            <span class="text-[9px] text-emerald-700 font-bold ml-1" x-text="'(' + projectUnassignedCount + ' unassigned / ' + projectAvailableUnits.length + ' available)'"></span>
                        </label>
                        <button type="button"
                                @click="unitsOpen = !unitsOpen; projectOpen = false; empOpen = false; if (unitsOpen) { $nextTick(() => $refs.formUnitSearch?.focus()); }"
                                class="erp-dropdown-trigger"
                                :class="unitsOpen ? 'active' : ''">
                            <div class="flex items-center gap-2 truncate min-w-0">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                                <span class="truncate"
                                      :class="form.unit_ids.length > 0 ? 'font-bold text-slate-900' : 'font-semibold text-slate-400'"
                                      x-text="form.unit_ids.length > 0 ? (form.unit_ids.length + ' Unit(s) Selected') : 'Search & Select Unit(s)...'"></span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform shrink-0" :class="unitsOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="unitsOpen" x-cloak class="erp-dropdown-popover z-[100]" style="display: none; max-height: 17rem;">
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0 space-y-2">
                                <input type="text" x-model="unitSearch" x-ref="formUnitSearch" placeholder="Search unit door no, floor, type..." @keydown.escape.stop="unitsOpen = false"
                                       class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs focus:border-[#a38c29] focus:outline-none">
                                <div class="flex items-center justify-between text-[10px] px-1">
                                    <button type="button" @click="selectAllFilteredUnits()" class="font-extrabold text-[#a38c29] hover:underline cursor-pointer">Select All Shown</button>
                                    <button type="button" @click="clearSelectedUnits()" class="font-bold text-slate-400 hover:text-rose-600 cursor-pointer">Clear Selected</button>
                                </div>
                            </div>
                            <div class="overflow-y-auto p-1.5 space-y-0.5 flex-1">
                                <template x-for="u in filteredProjectUnits" :key="'au-' + u.id">
                                    <div @click="toggleUnitSelection(u.id)"
                                         :class="u.is_assigned
                                            ? 'bg-slate-100/80 text-slate-400 opacity-75 cursor-not-allowed'
                                            : (isUnitSelected(u.id) ? 'bg-[#a38c29]/15 text-[#8a7522] font-bold cursor-pointer' : 'hover:bg-slate-50 text-slate-700 cursor-pointer')"
                                         class="w-full px-3 py-2 rounded-xl transition flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <input type="checkbox" :checked="isUnitSelected(u.id)" :disabled="u.is_assigned" class="rounded border-slate-300 text-[#a38c29] pointer-events-none shrink-0">
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold truncate" x-text="u.formatted_name"></p>
                                                <p class="text-[10px] text-slate-400 font-mono" x-text="u.expected_sale_amount > 0 ? ('Est: ₹' + formatMoney(u.expected_sale_amount)) : u.unit_type"></p>
                                            </div>
                                        </div>
                                        <template x-if="u.is_assigned">
                                            <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 text-[9px] font-extrabold uppercase shrink-0"
                                                  x-text="'Assigned: ' + (u.assigned_to_name || 'Staff')"></span>
                                        </template>
                                        <template x-if="!u.is_assigned">
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9px] font-extrabold uppercase shrink-0">Available</span>
                                        </template>
                                    </div>
                                </template>
                                <template x-if="filteredProjectUnits.length === 0">
                                    <div class="px-3 py-5 text-center text-[11px] text-slate-400 italic">No available units found for this project.</div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Step 3: Internal Marketing Employee (Search & Select) --}}
                    <div class="sm:col-span-6 relative" @click.outside="empOpen = false">
                        <label class="block text-[10px] font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">
                            3. Marketing Employee <span class="text-rose-500">*</span>
                        </label>
                        <button type="button"
                                @click="empOpen = !empOpen; projectOpen = false; unitsOpen = false; if (empOpen) { $nextTick(() => $refs.formEmpSearch?.focus()); }"
                                class="erp-dropdown-trigger"
                                :class="empOpen ? 'active' : ''">
                            <div class="flex items-center gap-2 truncate min-w-0">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span class="truncate"
                                      :class="selectedFormEmployee ? 'font-bold text-slate-900' : 'font-semibold text-slate-400'"
                                      x-text="selectedFormEmployee ? (selectedFormEmployee.name + ' (' + selectedFormEmployee.employee_id + ')') : 'Search & Select Staff...'"></span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform shrink-0" :class="empOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div x-show="empOpen" x-cloak class="erp-dropdown-popover z-[100]" style="display: none;">
                            <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0">
                                <input type="text" x-model="empSearch" x-ref="formEmpSearch" placeholder="Search name, code, designation..." @keydown.escape.stop="empOpen = false"
                                       class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs focus:border-[#a38c29] focus:outline-none">
                            </div>
                            <div class="overflow-y-auto p-1.5 space-y-0.5 flex-1">
                                <template x-for="emp in filteredFormEmployees" :key="'fe-' + emp.id">
                                    <button type="button" @click="selectFormEmployee(emp)"
                                            :class="String(form.employee_id) === String(emp.id) ? 'bg-[#a38c29]/15 text-[#8a7522] font-black' : 'hover:bg-slate-50 text-slate-700 font-semibold'"
                                            class="w-full px-3 py-2 text-left text-xs rounded-xl transition flex items-center justify-between gap-2 cursor-pointer">
                                        <div class="min-w-0">
                                            <p class="truncate font-bold" x-text="emp.name"></p>
                                            <p class="text-[10px] text-slate-400 font-mono" x-text="emp.employee_id + ' · ' + emp.designation"></p>
                                        </div>
                                        <template x-if="emp.commission_rate !== null && emp.commission_rate !== ''">
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9px] font-mono font-bold shrink-0"
                                                  x-text="emp.commission_type === 'fixed' ? ('₹' + formatMoney(emp.commission_rate)) : (Number(emp.commission_rate).toFixed(2) + '%')"></span>
                                        </template>
                                    </button>
                                </template>
                                <template x-if="filteredFormEmployees.length === 0">
                                    <div class="px-3 py-4 text-center text-[11px] text-slate-400 italic">No active marketing employees found.</div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Step 4: Commission Rule --}}
                    <div class="sm:col-span-3">
                        <label class="block text-[10px] font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">Commission Type <span class="text-rose-500">*</span></label>
                        <select name="commission_type" x-model="form.commission_type" class="erp-select">
                            <option value="percentage">% of Sale Value</option>
                            <option value="fixed">Fixed Amount (₹)</option>
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-[10px] font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">
                            Rate (<span x-text="form.commission_type === 'fixed' ? '₹' : '%'"></span>) <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="number" name="commission_rate" x-model="form.commission_rate" required
                                   step="0.01" min="0" :max="form.commission_type === 'percentage' ? 100 : null"
                                   :placeholder="form.commission_type === 'fixed' ? '5000.00' : '2.50'"
                                   style="padding-right: 2rem;"
                                   class="erp-input font-mono font-bold">
                            <span class="absolute inset-y-0 right-3 flex items-center text-xs font-black text-[#a38c29] pointer-events-none" x-text="form.commission_type === 'fixed' ? '₹' : '%'"></span>
                        </div>
                    </div>
                </div>

                {{-- Inline Already-Assigned Validation Message --}}
                <div x-show="unitValidationMsg" x-cloak style="display: none;"
                     class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-bold flex items-center justify-between gap-2">
                    <span x-text="unitValidationMsg"></span>
                    <button type="button" @click="unitValidationMsg = ''" class="text-rose-500 hover:text-rose-800 font-black cursor-pointer">✕</button>
                </div>

                {{-- Selected Units Preview Chips --}}
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 min-h-[46px] flex flex-wrap items-center gap-1.5">
                    <template x-if="selectedUnitObjects.length === 0">
                        <span class="text-[11px] font-medium text-slate-400 italic">No available units selected yet.</span>
                    </template>
                    <template x-for="su in selectedUnitObjects" :key="'chip-' + su.id">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-[#8a7522] text-[11px] font-bold">
                            <span x-text="su.formatted_name"></span>
                            <button type="button" @click="toggleUnitSelection(su.id)" class="text-amber-700 hover:text-rose-600 font-black cursor-pointer">✕</button>
                        </span>
                    </template>
                </div>

                <div>
                    <label class="block text-[10px] font-extrabold text-slate-600 uppercase tracking-wider mb-1">Remarks (Optional)</label>
                    <input type="text" name="remarks" x-model="form.remarks" placeholder="Optional assignment notes..." class="erp-input">
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="openAssignModal = false" class="px-5 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-black uppercase rounded-xl transition cursor-pointer">Cancel</button>
                    <button type="submit"
                            :disabled="!form.project_id || form.unit_ids.length === 0 || !form.employee_id || form.commission_rate === ''"
                            class="px-5 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] disabled:opacity-45 disabled:cursor-not-allowed text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md transition cursor-pointer">
                        + Save Assignment
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 flex-1">
            {{-- Search --}}
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                    <svg class="w-4 h-4 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input type="text" x-model="search" @input="currentPage = 1" placeholder="Search unit, employee, project..." class="erp-search-input w-full">
            </div>

            {{-- Project Filter --}}
            <div class="relative" @click.outside="filterProjectOpen = false">
                <div @click="filterProjectOpen = !filterProjectOpen; filterEmpOpen = false; filterStatusOpen = false"
                     class="erp-dropdown-trigger cursor-pointer" :class="filterProjectOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate">
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
                        <span class="truncate font-bold text-slate-800" x-text="filterProjectLabel"></span>
                    </div>
                    <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0 transition-transform" :class="filterProjectOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <div x-show="filterProjectOpen" x-cloak class="erp-dropdown-popover" style="display: none;">
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                        <div @click="filterProjectId = ''; filterProjectOpen = false; currentPage = 1" class="erp-dropdown-option cursor-pointer" :class="!filterProjectId ? 'selected-all' : ''"><span>All Projects</span></div>
                        <template x-for="p in projects" :key="'flt-p-' + p.id">
                            <div @click="filterProjectId = String(p.id); filterProjectOpen = false; currentPage = 1" class="erp-dropdown-option cursor-pointer" :class="String(filterProjectId) === String(p.id) ? 'selected' : ''"><span x-text="p.name"></span></div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Marketing Staff Filter (Search & Select) --}}
            <div class="relative" @click.outside="filterEmpOpen = false">
                <div @click="filterEmpOpen = !filterEmpOpen; filterProjectOpen = false; filterStatusOpen = false; if (filterEmpOpen) { $nextTick(() => $refs.fltEmpSearch?.focus()); }"
                     class="erp-dropdown-trigger cursor-pointer" :class="filterEmpOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate">
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span class="truncate font-bold text-slate-800" x-text="filterEmployeeLabel"></span>
                    </div>
                    <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0 transition-transform" :class="filterEmpOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <div x-show="filterEmpOpen" x-cloak class="erp-dropdown-popover" style="display: none;">
                    <div class="p-2 bg-slate-50 border-b border-slate-100 sticky top-0">
                        <input type="text" x-model="filterEmpSearch" x-ref="fltEmpSearch" placeholder="Search staff..." class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs focus:border-[#a38c29] focus:outline-none">
                    </div>
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                        <div @click="filterEmployeeId = ''; filterEmpOpen = false; filterEmpSearch = ''; currentPage = 1" class="erp-dropdown-option cursor-pointer" :class="!filterEmployeeId ? 'selected-all' : ''"><span>All Marketing Staff</span></div>
                        <template x-for="emp in (marketingEmployees || []).filter(e => !filterEmpSearch.trim() || (e.name && e.name.toLowerCase().includes(filterEmpSearch.trim().toLowerCase())))" :key="'flt-e-' + emp.id">
                            <div @click="filterEmployeeId = String(emp.id); filterEmpOpen = false; filterEmpSearch = ''; currentPage = 1" class="erp-dropdown-option cursor-pointer" :class="String(filterEmployeeId) === String(emp.id) ? 'selected' : ''"><span x-text="emp.name + ' (' + emp.employee_id + ')'"></span></div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Unit Status Filter --}}
            <div class="relative" @click.outside="filterStatusOpen = false">
                <div @click="filterStatusOpen = !filterStatusOpen; filterProjectOpen = false; filterEmpOpen = false"
                     class="erp-dropdown-trigger cursor-pointer" :class="filterStatusOpen ? 'active' : ''">
                    <div class="flex items-center gap-2 truncate">
                        <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span class="truncate font-bold text-slate-800" x-text="filterStatusLabel"></span>
                    </div>
                    <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0 transition-transform" :class="filterStatusOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <div x-show="filterStatusOpen" x-cloak class="erp-dropdown-popover" style="display: none;">
                    <div class="overflow-y-auto divide-y divide-slate-100 max-h-48">
                        <div @click="filterStatus = ''; filterStatusOpen = false; currentPage = 1" class="erp-dropdown-option cursor-pointer" :class="!filterStatus ? 'selected-all' : ''"><span>All Unit Statuses</span></div>
                        <div @click="filterStatus = 'available'; filterStatusOpen = false; currentPage = 1" class="erp-dropdown-option cursor-pointer" :class="filterStatus === 'available' ? 'selected' : ''"><span>Available</span></div>
                        <div @click="filterStatus = 'sold'; filterStatusOpen = false; currentPage = 1" class="erp-dropdown-option cursor-pointer" :class="filterStatus === 'sold' ? 'selected' : ''"><span>Sold</span></div>
                    </div>
                </div>
            </div>
        </div>

        <button type="button" @click="resetFilters()" class="inline-flex items-center justify-center gap-2 rounded-xl theme-btn px-5 h-[38px] text-xs font-extrabold uppercase tracking-wider shrink-0 cursor-pointer">
            <svg class="h-3.5 w-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            <span>Reset Filters</span>
        </button>
    </div>

    {{-- Assigned Units Table Card --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
        <div class="px-6 py-4 border-b border-slate-200/80 flex items-center justify-between rounded-t-2xl">
            <div>
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-900">Assigned Units &amp; Live Availability Status</h3>
                <p class="text-[10px] text-slate-500 font-medium mt-0.5">Shows every unit assigned to internal marketing employees along with commission rule and live Available / Sold status.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="erp-table-header text-white uppercase text-[10px] font-extrabold tracking-wider">
                    <tr class="erp-table-header border-b border-slate-700">
                        <th class="px-4 py-3.5 text-center w-14">#</th>
                        <th class="px-4 py-3.5">Project</th>
                        <th class="px-4 py-3.5">Assigned Unit</th>
                        <th class="px-4 py-3.5">Marketing Employee</th>
                        <th class="px-4 py-3.5">Commission Rule</th>
                        <th class="px-4 py-3.5 text-center">Unit Status</th>
                        <th class="px-4 py-3.5 text-center">Assigned Date</th>
                        <th class="px-4 py-3.5 text-right pr-5">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(row, idx) in paginatedAssignments" :key="row.id">
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-4 py-3.5 text-center font-mono font-bold text-slate-400" x-text="((currentPage - 1) * getEffectivePerPage()) + idx + 1"></td>
                            <td class="px-4 py-3.5 font-bold text-slate-700" x-text="row.project_name"></td>
                            <td class="px-4 py-3.5">
                                <div class="font-extrabold text-slate-900" x-text="row.unit_formatted_name"></div>
                                <div class="text-[10px] text-slate-400 font-mono mt-0.5" x-show="row.unit_expected_amount > 0" x-text="'Unit Value: ₹' + formatMoney(row.unit_expected_amount)"></div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900" x-text="row.employee_name"></div>
                                <div class="text-[10px] text-slate-400 font-mono" x-text="row.employee_code + ' · ' + row.employee_designation"></div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg font-mono text-[11px] font-extrabold border"
                                      :class="row.commission_type === 'fixed' ? 'bg-amber-50 text-[#8a7522] border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
                                      x-text="row.commission_type === 'fixed' ? ('₹' + formatMoney(row.commission_rate) + ' Fixed') : (Number(row.commission_rate).toFixed(2) + '% of Sale Value')"></span>
                                <div class="text-[10px] text-slate-400 mt-0.5 truncate max-w-[180px]" x-show="row.remarks" x-text="row.remarks"></div>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider border"
                                      :class="row.unit_status === 'available' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'"
                                      x-text="row.unit_status === 'available' ? 'Available' : 'Sold'"></span>
                                <template x-if="row.unit_status === 'sold' && row.payout_eligibility_status">
                                    <div class="mt-1">
                                        <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase tracking-wider border"
                                              :class="row.payout_eligibility_status === 'Eligible for Payout'
                                                  ? 'bg-emerald-100 text-emerald-800 border-emerald-300'
                                                  : ((row.payout_eligibility_status === 'Paid in Full' || row.payout_eligibility_status === 'Paid on Realized')
                                                      ? 'bg-blue-50 text-blue-700 border-blue-200'
                                                      : 'bg-amber-50 text-amber-800 border-amber-200')"
                                              x-text="row.payout_eligibility_status"></span>
                                    </div>
                                </template>
                            </td>
                            <td class="px-4 py-3.5 text-center font-mono text-slate-500" x-text="row.created_at_formatted"></td>
                            <td class="px-4 py-3.5 text-right pr-5 whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if(auth()->user()->hasModulePermission('employees.unit_assignments', 'edit'))
                                    <button type="button" @click="openEdit(row)" class="p-2 rounded-lg bg-[#09876B]/10 hover:bg-[#09876B]/20 text-[#09876B] transition inline-flex items-center justify-center cursor-pointer" title="Edit Assignment Rule">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>
                                    @endif
                                    @if(auth()->user()->hasModulePermission('employees.unit_assignments', 'delete'))
                                    <button type="button"
                                            @click="if (row.unit_status === 'available') openDelete(row)"
                                            :disabled="row.unit_status !== 'available'"
                                            :class="row.unit_status !== 'available' ? 'bg-slate-100 text-slate-300 opacity-60 cursor-not-allowed' : 'bg-rose-50 hover:bg-rose-100 text-rose-600 cursor-pointer'"
                                            :title="row.unit_status !== 'available' ? 'Sold units cannot be deleted' : 'Remove Assignment'"
                                            class="p-2 rounded-lg transition inline-flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="filteredAssignments.length === 0">
                        <td colspan="8" class="px-6 py-12 text-center text-slate-400 italic">No marketing unit assignments match the current filters.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Treasury-Style Pagination Footer --}}
        <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 flex flex-wrap items-center justify-between gap-3 rounded-b-2xl" x-show="filteredAssignments.length > 0" style="display: none;">
            <div class="inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-500">
                <span>
                    Showing
                    <span class="font-black text-slate-900 font-mono" x-text="filteredAssignments.length > 0 ? ((currentPage - 1) * getEffectivePerPage() + 1) : 0"></span>
                    –
                    <span class="font-black text-slate-900 font-mono" x-text="Math.min(currentPage * getEffectivePerPage(), filteredAssignments.length)"></span>
                    of
                    <span class="font-black text-[#8a7522] font-mono" x-text="filteredAssignments.length"></span>
                    assignments
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="relative flex items-center gap-2 text-[11px] font-bold text-slate-600" @click.outside="perPageOpen = false">
                    <span class="text-[10px] uppercase tracking-wider text-slate-400 font-extrabold">Rows</span>
                    <button type="button" @click="perPageOpen = !perPageOpen"
                            class="h-8 min-w-[82px] px-3 bg-white border rounded-xl text-xs font-extrabold text-slate-800 flex items-center justify-between gap-2 shadow-2xs transition cursor-pointer"
                            :class="perPageOpen ? 'border-[#a38c29] ring-2 ring-[#a38c29]/15 text-[#8a7522]' : 'border-slate-200 hover:border-[#a38c29]/60'">
                        <span class="font-mono" x-text="perPage === 'all' ? 'All' : perPage"></span>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] transition-transform duration-200" :class="perPageOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="perPageOpen" style="display: none; bottom: calc(100% + 8px); right: 0;"
                         class="absolute w-36 bg-white rounded-2xl border border-[#a38c29]/30 shadow-xl py-1.5 z-50">
                        <div class="px-3 py-1 text-[9px] font-black uppercase tracking-widest text-slate-400 border-b border-slate-100 mb-1">Rows / Page</div>
                        <template x-for="opt in [
                            { value: 10, label: '10 rows' },
                            { value: 25, label: '25 rows' },
                            { value: 50, label: '50 rows' },
                            { value: 100, label: '100 rows' },
                            { value: 250, label: '250 rows' },
                            { value: 'all', label: 'All rows' }
                        ]" :key="String(opt.value)">
                            <button type="button" @click="perPage = opt.value; currentPage = 1; perPageOpen = false"
                                    class="w-full px-3 py-2 text-left text-xs flex items-center justify-between transition cursor-pointer"
                                    :class="String(perPage) === String(opt.value) ? 'bg-amber-50/90 text-[#8a7522] font-black' : 'text-slate-700 font-semibold hover:bg-slate-50'">
                                <span x-text="opt.label"></span>
                                <svg x-show="String(perPage) === String(opt.value)" class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="inline-flex items-center gap-1 p-1 bg-white rounded-xl border border-slate-200/90 shadow-2xs">
                    <button type="button" @click="if(currentPage > 1) currentPage--" :disabled="currentPage <= 1"
                            class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                        <span>Prev</span>
                    </button>
                    <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>
                    <template x-for="(p, idx) in getPageNumbers()" :key="'mpg-' + idx + '-' + p">
                        <span>
                            <span x-show="p === '...'" class="px-2 py-1 text-xs text-slate-400 font-bold" x-text="p"></span>
                            <button type="button" x-show="p !== '...'" @click="currentPage = p" x-text="p"
                                    class="min-w-[28px] h-7 px-2 rounded-lg text-xs font-mono transition cursor-pointer"
                                    :class="currentPage === p ? 'bg-gradient-to-r from-[#a38c29] to-[#8a7522] text-white font-black shadow-sm' : 'text-slate-600 font-bold hover:bg-amber-50/80 hover:text-[#8a7522]'"></button>
                        </span>
                    </template>
                    <div class="h-4 w-px bg-slate-200/80 mx-0.5"></div>
                    <button type="button" @click="if(currentPage < totalPages) currentPage++" :disabled="currentPage >= totalPages"
                            class="h-7 px-2.5 rounded-lg text-[11px] font-bold text-slate-600 hover:bg-amber-50/80 hover:text-[#8a7522] inline-flex items-center gap-1 transition disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                        <span>Next</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Edit Commission Rule Modal --}}
    <div x-show="openEditModal" x-cloak x-transition.opacity style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border-0" @click.outside="openEditModal = false">
            <div class="bg-[#2a2415] p-5 text-white flex items-center justify-between rounded-t-2xl border-b border-[#a38c29]/30">
                <div>
                    <span class="inline-block px-2 py-0.5 bg-[#a38c29]/30 text-[#f3e5ab] text-[9px] font-black uppercase tracking-wider rounded border border-[#a38c29]/40 mb-1">Unit Assignment</span>
                    <h3 class="font-black text-base uppercase tracking-wider text-white">Edit Assignment Rule</h3>
                </div>
                <button type="button" @click="openEditModal = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs cursor-pointer">✕</button>
            </div>

            <form :action="'{{ url('/marketing-unit-assignments') }}/' + editForm.id + '/update'" method="POST" class="p-6 space-y-4 text-xs">
                @csrf
                <input type="hidden" name="employee_id" :value="editForm.employee_id">

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase text-slate-400" x-text="editForm.project_name"></p>
                        <p class="font-extrabold text-slate-900 text-xs mt-0.5" x-text="editForm.unit_name"></p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase border"
                          :class="editForm.unit_status === 'available' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'"
                          x-text="editForm.unit_status === 'available' ? 'Available' : 'Sold'"></span>
                </div>

                <div class="relative" @click.outside="editEmpOpen = false">
                    <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">Marketing Employee <span class="text-rose-500">*</span></label>
                    <button type="button" @click="editEmpOpen = !editEmpOpen; if (editEmpOpen) { $nextTick(() => $refs.editEmpSearchInput?.focus()); }"
                            class="erp-dropdown-trigger" :class="editEmpOpen ? 'active' : ''">
                        <span class="truncate" x-text="selectedEditEmployeeName"></span>
                        <svg class="w-3.5 h-3.5 text-[#a38c29] shrink-0" :class="editEmpOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="editEmpOpen" x-cloak class="erp-dropdown-popover z-[100]" style="display: none;">
                        <div class="p-2 bg-slate-50 border-b border-slate-100">
                            <input type="text" x-model="editEmpSearch" x-ref="editEmpSearchInput" placeholder="Search marketing employee..." class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs focus:border-[#a38c29] focus:outline-none">
                        </div>
                        <div class="overflow-y-auto p-1.5 space-y-0.5 flex-1">
                            <template x-for="emp in filteredEditEmployees" :key="'ee-' + emp.id">
                                <button type="button" @click="editForm.employee_id = String(emp.id); editEmpOpen = false; editEmpSearch = '';"
                                        :class="String(editForm.employee_id) === String(emp.id) ? 'bg-[#a38c29]/15 text-[#8a7522] font-black' : 'hover:bg-slate-50 text-slate-700 font-semibold'"
                                        class="w-full px-3 py-2 text-left text-xs rounded-xl transition cursor-pointer" x-text="emp.name + ' (' + emp.employee_id + ')'"></button>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">Commission Basis <span class="text-rose-500">*</span></label>
                        <select name="commission_type" x-model="editForm.commission_type" class="erp-select">
                            <option value="percentage">% of Sale Value</option>
                            <option value="fixed">Fixed Amount (₹)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">Rate (<span x-text="editForm.commission_type === 'fixed' ? '₹' : '%'"></span>) <span class="text-rose-500">*</span></label>
                        <input type="number" name="commission_rate" x-model="editForm.commission_rate" required step="0.01" min="0" :max="editForm.commission_type === 'percentage' ? 100 : null"
                               class="erp-input font-mono font-bold">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-600 uppercase tracking-wider mb-1">Remarks</label>
                    <input type="text" name="remarks" x-model="editForm.remarks" class="erp-input">
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="openEditModal = false" class="px-5 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-black uppercase rounded-xl cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white text-xs font-black uppercase tracking-wider rounded-xl shadow-md cursor-pointer">Update Rule</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Delete Confirmation Modal --}}
    <div x-show="openDeleteModal" x-cloak x-transition.opacity style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl max-w-sm w-full shadow-2xl overflow-hidden" @click.outside="openDeleteModal = false">
            <div class="bg-[#2a2415] p-5 text-white flex items-center justify-between border-b border-[#a38c29]/30">
                <h3 class="font-black text-base uppercase tracking-wider text-white">Remove Assignment</h3>
                <button type="button" @click="openDeleteModal = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold text-xs cursor-pointer">✕</button>
            </div>
            <div class="p-6 space-y-4 text-center text-xs">
                <p class="font-semibold text-slate-600">
                    Remove unit assignment for <span class="font-bold text-slate-900" x-text="deleteTarget.unit_name"></span>
                    (<span class="font-bold text-[#8a7522]" x-text="deleteTarget.employee_name"></span>)?
                </p>
                <form :action="'{{ url('/marketing-unit-assignments') }}/' + deleteTarget.id + '/delete'" method="POST" class="flex justify-center gap-3 pt-2">
                    @csrf
                    <button type="button" @click="openDeleteModal = false" class="px-5 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-800 font-black uppercase rounded-xl cursor-pointer">Cancel</button>
                    <button type="submit" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-black uppercase rounded-xl shadow-md cursor-pointer">Confirm Remove</button>
                </form>
            </div>
        </div>
    </div>

</div>
</x-erp-layout>
