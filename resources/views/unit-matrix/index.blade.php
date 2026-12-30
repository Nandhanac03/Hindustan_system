<x-erp-layout title="Unit Matrix / Availability Grid" headerTitle="Unit Matrix & Availability">



@php
    // Summary aggregates
    $totalUnitsCount = 0;
    $availableCount = 0;
    $blockedCount = 0;
    $soldCount = 0;
    $bookedCount = 0;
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
                elseif ($st === 'booked') $bookedCount++;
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
                } elseif ($pst === 'booked') {
                    $bookedCount++;
                }
            }
        }
    }
@endphp

<script>
window.getUnitActiveSale = function(unit) {
    if (!unit) return null;
    if (unit.sale) return unit.sale;
    if (unit.sale_units && unit.sale_units.length > 0) {
        const activeSaleUnit = unit.sale_units.find(su => su.sale && su.sale.status === 'active');
        if (activeSaleUnit && activeSaleUnit.sale) {
            return activeSaleUnit.sale;
        }
    }
    return null;
};

window.getStatusBadgeClass = function(status) {
    switch((status || '').toLowerCase()) {
        case 'available': return 'bg-emerald-50 text-emerald-700 border border-emerald-100';
        case 'blocked': return 'bg-amber-50 text-amber-700 border border-amber-100';
        case 'booked': return 'bg-indigo-50 text-indigo-700 border border-indigo-100';
        case 'sold': return 'bg-rose-50 text-rose-700 border border-rose-100';
        default: return 'bg-slate-50 text-slate-700 border border-slate-200';
    }
};

function unitMatrixApp() {
    return {
        // App states
        projectId: {{ $project ? $project->id : 'null' }},
        unitTypeMap: @js($unitTypes->keyBy('id')->map(fn($t) => ['name' => $t->name, 'category' => $t->category])),
        allUnits: @js($allUnits),
        selectedStatus: '{{ $selectedStatus ?? '' }}',
        editProjectModal: false,
        imagePreview: null,
        units: [],
        pagination: {
            current_page: 1,
            last_page: 1,
            total: 0,
            per_page: 50
        },
        customerList: @js($customers->map(function($c) { return ['id' => $c->id, 'name' => $c->name, 'phone' => $c->phone, 'email' => $c->email]; })),
        localSelectedIds: @js(is_array(request('customer_id')) ? request('customer_id') : (request('customer_id') ? [request('customer_id')] : [])),
        filters: {
            search: '',
            floor_id: '',
            unit_type_id: '',
            status: ''
        },
        permissions: {
            manage: {{ auth()->user()->can('units.manage') ? 'true' : 'false' }},
            rateManage: {{ auth()->user()->can('units.rate.manage') ? 'true' : 'false' }}
        },
        modals: {
            add: { open: false },
            edit: { open: false },
            bulk: { open: false },
            delete: { open: false },
            view: { open: false },
            rateHistory: { open: false },
            viewSale: { open: false }
        },
        viewTarget: null,
        activeSale: {},
        loadingSaleDetails: false,
        rateHistoryTarget: null,
        rateHistoryLogs: [],
        loadingRateHistory: false,
        forms: {
            add: {
                floor_id: '',
                unit_type_id: '',
                door_no: '',
                built_up_area: '',
                carpet_area: '',
                expected_rate_per_sqft: '',
                expected_sale_amount: ''
            },
            edit: {
                floor_id: '',
                unit_type_id: '',
                door_no: '',
                built_up_area: '',
                carpet_area: '',
                expected_sale_amount: ''
            },
            bulk: {
                floor_id: '',
                unit_type_id: '',
                unit_prefix: '',
                start_number: 1,
                count: 10,
                built_up_area: '',
                carpet_area: '',
                expected_rate_per_sqft: '',
                expected_sale_amount: ''
            },
            status: {
                status: '',
                reason: '',
                is_resale: false
            },
            rate: {
                rate: '',
                effective_from: new Date().toISOString().split('T')[0],
                reason: ''
            }
        },
        activeUnit: {},
        allowedTransitions: [],
        errors: {},
        toast: {
            open: false,
            message: '',
            type: 'success'
        },
        statusError: '',

        getFilteredCustomersList(search = '') {
            const q = (search || '').toLowerCase().trim();
            if (!q) return this.customerList;
            return this.customerList.filter(c => 
                (c.name && c.name.toLowerCase().includes(q)) || 
                (c.phone && c.phone.toLowerCase().includes(q))
            );
        },
        get selectedCustomers() {
            return this.customerList.filter(c => this.localSelectedIds.includes(c.id.toString()));
        },
        toggleCustomer(id) {
            const strId = id.toString();
            const idx = this.localSelectedIds.indexOf(strId);
            if (idx > -1) {
                this.localSelectedIds.splice(idx, 1);
            } else {
                this.localSelectedIds.push(strId);
            }
            this.$nextTick(() => {
                const form = document.getElementById('unitsCustomerFilterForm');
                if (form) form.submit();
            });
        },
        getUnitActiveSale(unit) {
            return window.getUnitActiveSale(unit);
        },

        init() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('status'))       this.filters.status       = urlParams.get('status');
            if (urlParams.get('floor_id'))     this.filters.floor_id     = urlParams.get('floor_id');
            if (urlParams.get('search'))       this.filters.search       = urlParams.get('search');
            if (urlParams.get('unit_type_id')) this.filters.unit_type_id = urlParams.get('unit_type_id');
            this.fetchUnits();
        },

        fetchUnits(page = 1) {
            let params = new URLSearchParams();
            params.append('page', page);
            if (this.projectId) params.append('project_id', this.projectId);
            if (this.filters.search) params.append('search', this.filters.search);
            if (this.filters.floor_id) params.append('floor_id', this.filters.floor_id);
            if (this.filters.unit_type_id) params.append('unit_type_id', this.filters.unit_type_id);
            if (this.filters.status) params.append('status', this.filters.status);
            if (this.localSelectedIds && this.localSelectedIds.length > 0) {
                this.localSelectedIds.forEach(id => {
                    params.append('customer_id[]', id);
                });
            }

            fetch('{{ route('units.index') }}?' + params.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                this.units = data.units || [];
                if(data.pagination) {
                    this.pagination = data.pagination;
                }
            })
            .catch(err => {
                console.error('Error fetching units:', err);
                this.showToast('Failed to fetch units list.', 'error');
            });
        },

        getPageNumbers() {
            let current = this.pagination.current_page;
            let last = this.pagination.last_page;
            let delta = 2;
            let left = current - delta;
            let right = current + delta + 1;
            let range = [];
            let rangeWithDots = [];
            let l;

            for (let i = 1; i <= last; i++) {
                if (i === 1 || i === last || (i >= left && i < right)) {
                    range.push(i);
                }
            }

            for (let i of range) {
                if (l) {
                    if (i - l === 2) {
                        rangeWithDots.push(l + 1);
                    } else if (i - l > 2) {
                        rangeWithDots.push('...');
                    }
                }
                rangeWithDots.push(i);
                l = i;
            }

            return rangeWithDots;
        },

        isParking(typeId) {
            if (!typeId || !this.unitTypeMap[typeId]) return false;
            const info = this.unitTypeMap[typeId];
            return (info.name || '').toLowerCase() === 'parking' || (info.category || '').toLowerCase() === 'parking';
        },

        resetFilters() {
            this.filters.search = '';
            this.filters.floor_id = '';
            this.filters.unit_type_id = '';
            this.filters.status = '';
            this.fetchUnits();
        },

        groupedUnits() {
            let groups = [];
            let currentFloorId = null;
            let currentGroup = null;
            for (let unit of this.units) {
                let floorId = unit.floor ? unit.floor.id : null;
                if (floorId !== currentFloorId) {
                    currentFloorId = floorId;
                    currentGroup = {
                        floor_id: floorId,
                        floor_name: unit.floor ? unit.floor.name : '-',
                        units: []
                    };
                    groups.push(currentGroup);
                }
                currentGroup.units.push(unit);
            }
            return groups;
        },

        getStatusBadgeClass(status) {
            return window.getStatusBadgeClass(status);
        },

        isStatusMatching(unitStatus) {
            if (!this.selectedStatus || this.selectedStatus === 'all' || this.selectedStatus === '') return true;
            return (unitStatus || '').toLowerCase() === this.selectedStatus.toLowerCase();
        },

        exportAvailabilityReport() {
            if (typeof window.exportAvailabilityReport === 'function') {
                window.exportAvailabilityReport();
            }
        },

        exportMatrixPdf() {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route('unit-matrix.export-pdf') }}';
            form.target = '_blank';
            form.style.display = 'none';

            const addField = (name, value) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value ?? '';
                form.appendChild(input);
            };

            addField('_token', document.getElementsByName('csrf-token')[0]?.getAttribute('content') || '{{ csrf_token() }}');
            if (this.projectId) {
                addField('project_id', this.projectId);
            }
            if (this.selectedStatus && this.selectedStatus !== 'all') {
                addField('status', this.selectedStatus);
            }
            if (Array.isArray(this.localSelectedIds) && this.localSelectedIds.length > 0) {
                this.localSelectedIds.forEach(id => addField('customer_id[]', id));
            }

            document.body.appendChild(form);
            form.submit();
            setTimeout(() => form.remove(), 500);
        },

        showToast(message, type = 'success') {
            this.toast.message = message;
            this.toast.type = type;
            this.toast.open = true;
            setTimeout(() => {
                this.toast.open = false;
            }, 3000);
        },

        openAddModal() {
            this.errors = {};
            this.forms.add = {
                floor_id: '',
                unit_type_id: '',
                door_no: '',
                built_up_area: '',
                carpet_area: '',
                expected_rate_per_sqft: ''
            };
            this.modals.add.open = true;
        },
        closeAddModal() {
            this.modals.add.open = false;
        },

        openViewModal(unit) {
            this.viewTarget = unit;
            this.modals.view.open = true;
        },

        openViewSaleModal(saleId) {
            if (!saleId) return;
            this.loadingSaleDetails = true;
            fetch(`{{ url('sales') }}/${saleId}/json`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                this.activeSale = data.sale || data;
                this.modals.viewSale.open = true;
            })
            .catch(err => {
                console.error(err);
                this.showToast('Failed to load sale details.', 'error');
            })
            .finally(() => {
                this.loadingSaleDetails = false;
            });
        },
        closeViewSaleModal() {
            this.modals.viewSale.open = false;
        },
        formatSaleDate(val) {
            if (!val) return '—';
            try {
                const clean = val.replace('Z', '').split('T')[0];
                const parts = clean.split('-');
                if (parts.length === 3) {
                    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                    const yr = parts[0];
                    const mo = months[parseInt(parts[1], 10) - 1];
                    const dy = parts[2];
                    return `${dy} ${mo} ${yr}`;
                }
                return clean;
            } catch(e) {
                return val.split('T')[0];
            }
        },
        fmtSale(value) {
            return '₹' + Number(value || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        openRateHistoryModal(unit) {
            this.rateHistoryTarget = unit;
            this.rateHistoryLogs = unit.rate_logs || [];
            this.modals.rateHistory.open = true;
            this.loadingRateHistory = true;

            fetch(`{{ url('units') }}/${unit.id}/json`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.unit && data.unit.rate_logs) {
                    this.rateHistoryLogs = data.unit.rate_logs;
                }
            })
            .catch(err => {
                console.error(err);
            })
            .finally(() => {
                this.loadingRateHistory = false;
            });
        },

        parseLogDate(log) {
            let raw = log.created_at || log.effective_from;
            if (!raw) return new Date();
            if (typeof raw === 'string' && !raw.includes('Z') && !raw.match(/[+-]\d{2}:?\d{2}$/)) {
                raw = raw.replace(' ', 'T') + 'Z';
            }
            let dt = new Date(raw);
            return isNaN(dt.getTime()) ? new Date() : dt;
        },

        formatDate(log) {
            try {
                const dt = this.parseLogDate(log);
                return new Intl.DateTimeFormat('en-IN', {
                    timeZone: 'Asia/Kolkata',
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: true
                }).format(dt);
            } catch (e) {
                return (log.created_at || log.effective_from || '');
            }
        },

        openEditModal(unitId) {
            this.errors = {};
            this.forms.status = { status: '', reason: '', is_resale: false };
            this.forms.rate = { rate: '', effective_from: new Date().toISOString().split('T')[0], reason: '' };

            fetch(`{{ url('units') }}/${unitId}/json`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    this.showToast(data.error, 'error');
                    return;
                }
                this.activeUnit = data.unit;
                this.allowedTransitions = data.allowed_transitions;

                this.forms.edit = {
                    floor_id: this.activeUnit.floor_id,
                    unit_type_id: this.activeUnit.unit_type_id,
                    door_no: this.activeUnit.door_no,
                    built_up_area: this.activeUnit.built_up_area,
                    carpet_area: this.activeUnit.carpet_area,
                    expected_sale_amount: this.activeUnit.expected_sale_amount
                };

                this.modals.edit.open = true;
            })
            .catch(err => {
                console.error(err);
                this.showToast('Failed to load unit details.', 'error');
            });
        },
        closeEditModal() {
            this.modals.edit.open = false;
        },

        openBulkModal() {
            this.errors = {};
            this.forms.bulk = {
                floor_id: '',
                unit_type_id: '',
                unit_prefix: '',
                start_number: 1,
                count: 10,
                built_up_area: '',
                carpet_area: '',
                expected_rate_per_sqft: '',
                expected_sale_amount: ''
            };
            this.modals.bulk.open = true;
        },
        closeBulkModal() {
            this.modals.bulk.open = false;
        },

        confirmDelete(unit) {
            if (unit.status !== 'available') {
                this.showToast('Only available units can be deleted.', 'error');
                return;
            }
            this.activeUnit = unit;
            this.modals.delete.open = true;
        },
        closeDeleteModal() {
            this.modals.delete.open = false;
        },

        submitAddUnit() {
            let clientErrors = {};
            if (!this.forms.add.floor_id) clientErrors.floor_id = ['The floor field is required.'];
            if (!this.forms.add.unit_type_id) clientErrors.unit_type_id = ['The unit type field is required.'];
            if (!this.forms.add.door_no || !this.forms.add.door_no.trim()) clientErrors.door_no = ['The door number field is required.'];

            const isParking = this.isParking(this.forms.add.unit_type_id);
            if (isParking) {
                if (!this.forms.add.expected_sale_amount && this.forms.add.expected_sale_amount !== 0) {
                    clientErrors.expected_sale_amount = ['The expected sale amount field is required.'];
                }
            } else {
                if (!this.forms.add.expected_rate_per_sqft && this.forms.add.expected_rate_per_sqft !== 0) {
                    clientErrors.expected_rate_per_sqft = ['The expected rate per sq ft field is required.'];
                }
            }

            if (Object.keys(clientErrors).length > 0) {
                this.errors = clientErrors;
                return;
            }

            let payload = {
                project_id: this.projectId,
                ...this.forms.add
            };

            fetch('{{ route('units.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(async res => {
                let data = await res.json();
                if (res.status === 422) {
                    this.errors = data.errors || {};
                } else if (!res.ok) {
                    this.showToast(data.error || 'Server error occurred.', 'error');
                } else {
                    this.showToast('Unit added successfully.');
                    this.closeAddModal();
                    this.resetFilters();
                }
            })
            .catch(err => {
                console.error(err);
                this.showToast('Network error occurred.', 'error');
            });
        },

        submitEditUnit() {
            let clientErrors = {};
            if (!this.forms.edit.floor_id) clientErrors.floor_id = ['The floor field is required.'];
            if (!this.forms.edit.unit_type_id) clientErrors.unit_type_id = ['The unit type field is required.'];
            if (!this.forms.edit.door_no || !this.forms.edit.door_no.trim()) clientErrors.door_no = ['The door number field is required.'];

            const isParking = this.isParking(this.forms.edit.unit_type_id);
            if (isParking) {
                if (!this.forms.edit.expected_sale_amount && this.forms.edit.expected_sale_amount !== 0) {
                    clientErrors.expected_sale_amount = ['The expected sale amount field is required.'];
                }
            }

            if (Object.keys(clientErrors).length > 0) {
                this.errors = clientErrors;
                return;
            }

            let csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            let payload = {
                ...this.forms.edit,
                _token: csrfToken,
                _method: 'PUT'
            };

            fetch(`{{ url('units') }}/${this.activeUnit.id}/update`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(async res => {
                let text = await res.text();
                let data = {};
                try {
                    data = JSON.parse(text);
                } catch(e) {
                    console.error('Non-JSON response:', text);
                }

                if (res.status === 422) {
                    this.errors = data.errors || {};
                } else if (!res.ok) {
                    this.showToast(data.error || data.message || ('Server error when updating unit (HTTP ' + res.status + ').'), 'error');
                } else {
                    this.showToast('Unit details updated successfully.');
                    this.fetchUnits();
                    this.closeEditModal();
                }
            })
            .catch(err => {
                console.error(err);
                this.showToast('Network error occurred.', 'error');
            });
        },

        submitBulkAdd() {
            let clientErrors = {};
            if (!this.forms.bulk.floor_id) clientErrors.floor_id = ['The floor field is required.'];
            if (!this.forms.bulk.unit_type_id) clientErrors.unit_type_id = ['The unit type field is required.'];
            if (!this.forms.bulk.start_number && this.forms.bulk.start_number !== 0) clientErrors.start_number = ['The starting number is required.'];
            if (!this.forms.bulk.count) clientErrors.count = ['The count is required.'];

            const isParking = this.isParking(this.forms.bulk.unit_type_id);
            if (isParking) {
                if (!this.forms.bulk.expected_sale_amount && this.forms.bulk.expected_sale_amount !== 0) {
                    clientErrors.expected_sale_amount = ['The expected sale amount field is required.'];
                }
            } else {
                if (!this.forms.bulk.expected_rate_per_sqft && this.forms.bulk.expected_rate_per_sqft !== 0) {
                    clientErrors.expected_rate_per_sqft = ['The expected rate per sq ft field is required.'];
                }
            }

            if (Object.keys(clientErrors).length > 0) {
                this.errors = clientErrors;
                return;
            }

            let payload = {
                project_id: this.projectId,
                ...this.forms.bulk
            };

            fetch('{{ route('units.bulk-store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(async res => {
                let data = await res.json();
                if (res.status === 422) {
                    this.errors = data.errors || {};
                } else if (!res.ok) {
                    this.showToast(data.error || 'Server error occurred.', 'error');
                } else {
                    this.showToast(`Bulk created ${data.count} units successfully.`);
                    this.closeBulkModal();
                    this.resetFilters();
                }
            })
            .catch(err => {
                console.error(err);
                this.showToast('Network error occurred.', 'error');
            });
        },

        submitDelete() {
            let csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            fetch(`{{ url('units') }}/${this.activeUnit.id}/remove`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    _token: csrfToken
                })
            })
            .then(async res => {
                let text = await res.text();
                let data = {};
                try {
                    data = JSON.parse(text);
                } catch(e) {
                    console.error('Non-JSON response from server:', text);
                }

                if (!res.ok) {
                    this.showToast(data.error || data.message || ('Server error (HTTP ' + res.status + ').'), 'error');
                } else {
                    this.showToast('Unit deleted successfully.');
                    this.closeDeleteModal();
                    this.fetchUnits();
                }
            })
            .catch(err => {
                console.error(err);
                this.showToast('Network error occurred while connecting to server.', 'error');
            });
        },

        transitionStatus(targetState) {
            this.statusError = '';
            let payload = {
                status: targetState,
                reason: this.forms.status.reason,
                is_resale: this.forms.status.is_resale ? 1 : 0
            };

            fetch(`{{ url('units') }}/${this.activeUnit.id}/status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            })
            .then(async res => {
                let data = await res.json();
                if (!res.ok) {
                    this.statusError = data.error || 'Failed to update status.';
                } else {
                    this.statusError = '';
                    this.showToast(`Transitioned status to ${targetState} successfully.`);
                    this.fetchUnits();
                    this.openEditModal(this.activeUnit.id);
                }
            })
            .catch(err => {
                console.error(err);
                this.statusError = 'Network error occurred.';
            });
        },

        submitUpdateRate() {
            fetch(`{{ url('units') }}/${this.activeUnit.id}/rate`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(this.forms.rate)
            })
            .then(async res => {
                let data = await res.json();
                if (!res.ok) {
                    this.showToast(data.error || 'Failed to update base rate.', 'error');
                } else {
                    this.showToast('Base rate updated successfully.');
                    this.fetchUnits();
                    this.closeEditModal();
                }
            })
            .catch(err => {
                console.error(err);
                this.showToast('Network error occurred.', 'error');
            });
        }
    };
}
window.unitsApp = unitMatrixApp;
window.unitMatrixApp = unitMatrixApp;
</script>

<div class="max-w-[1800px] mx-auto space-y-6" x-data="unitMatrixApp()">

    {{-- Notification Toast --}}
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

    {{-- Top Action Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-lg font-bold text-slate-900 tracking-tight uppercase">
                    Project:
                </h1>
                @if(isset($projects) && $projects->count() > 1)
                    <div class="relative min-w-[260px]" x-data="{ open: false, search: '' }" @click.outside="open = false">
                        <button type="button"
                                @click="open = !open; if (open) { $nextTick(() => $refs.matrixProjSearch?.focus()); }"
                                class="erp-dropdown-trigger w-full bg-white border border-slate-200/90 hover:border-[#a38c29]/60 shadow-xs"
                                :class="open ? 'active ring-2 ring-[#a38c29]/25 border-[#a38c29]' : ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <svg class="w-4 h-4 text-[#a38c29] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                <span class="truncate text-xs font-extrabold uppercase tracking-wide text-slate-900">
                                    {{ $project ? $project->name : 'Select Project' }}
                                </span>
                                @if($project && $project->is_active)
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
                             class="erp-dropdown-popover min-w-[280px] z-50">
                            <div class="p-2 border-b border-slate-100">
                                <input type="text" x-ref="matrixProjSearch" x-model="search" placeholder="Search project..."
                                       class="w-full px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:border-[#a38c29] focus:outline-none">
                            </div>
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                                @foreach($projects as $p)
                                    <a href="{{ route('unit-matrix.index', ['project_id' => $p->id]) }}"
                                       x-show="!search || '{{ strtolower(addslashes($p->name)) }}'.includes(search.toLowerCase())"
                                       class="erp-dropdown-option flex items-center justify-between gap-2 {{ ($project && $project->id == $p->id) ? 'selected' : '' }}">
                                        <span class="truncate font-bold text-xs">{{ $p->name }}</span>
                                        <span class="flex items-center gap-1.5 shrink-0">
                                            @if($p->is_active)
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-black uppercase">Active</span>
                                            @endif
                                            @if($project && $project->id == $p->id)
                                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            @endif
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @else
                    <span class="text-primary-700 text-lg font-extrabold uppercase">{{ $project ? $project->name : 'No Project Selected' }}</span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-1">Visual Floor Matrix, Unit Availability, and Allocation Grid for <span class="font-bold text-slate-700">{{ $project->name ?? 'the system' }}</span>.</p>
        </div>
    </div>

    @if(!$project)
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-12 text-center flex flex-col items-center justify-center">
            <div class="w-16 h-16 rounded-2xl bg-[#a38c29]/10 text-[#a38c29] flex items-center justify-center mb-4 shadow-sm">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <h3 class="text-base font-bold text-slate-800 tracking-tight uppercase">No Project Found</h3>
            <p class="text-xs text-slate-500 max-w-md mt-1 mb-6 font-medium">There are currently no active projects configured in the system. Create a project in Project Masters to view unit matrix and availability grid.</p>
            @can('projects.manage')
                <a href="{{ route('projects.index') }}" class="btn-ripple inline-flex items-center gap-2 px-5 py-2.5 bg-[#a38c29] hover:bg-[#8a7522] text-white rounded-xl text-xs font-bold transition shadow-md shadow-[#a38c29]/20 uppercase tracking-wide">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Go to Project Masters
                </a>
            @endcan
        </div>
    @else
    {{-- Filter Units and Excel Report by Status --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm">
        <div class="flex flex-col md:flex-row items-stretch md:items-end justify-between gap-4">
            <div class="flex-1 w-full relative" x-data="{ open: false }" @click.outside="open = false">
                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block mb-1.5 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    FILTER UNITS AND EXCEL REPORT BY STATUS
                </label>
                
                <div class="relative flex-1">
                    <button type="button" 
                            @click="open = !open"
                            :class="open || (selectedStatus && selectedStatus !== 'all' && selectedStatus !== '') ? 'active' : ''"
                            class="erp-dropdown-trigger text-left">
                        
                        <template x-if="selectedStatus && selectedStatus !== 'all' && selectedStatus !== ''">
                            <div class="flex items-center gap-2 overflow-hidden min-w-0 flex-1">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-extrabold uppercase tracking-wide border shadow-2xs"
                                      :class="{
                                          'bg-emerald-50 text-emerald-700 border-emerald-200': selectedStatus === 'available',
                                          'bg-rose-50 text-rose-700 border-rose-200': selectedStatus === 'sold',
                                          'bg-amber-50 text-amber-700 border-amber-200': selectedStatus === 'blocked',
                                          'bg-indigo-50 text-indigo-700 border-indigo-200': selectedStatus === 'booked'
                                      }">
                                    <span class="w-2 h-2 rounded-full"
                                          :class="{
                                              'bg-emerald-500': selectedStatus === 'available',
                                              'bg-rose-500': selectedStatus === 'sold',
                                              'bg-amber-500': selectedStatus === 'blocked',
                                              'bg-indigo-500': selectedStatus === 'booked'
                                          }"></span>
                                    <span x-text="selectedStatus.toUpperCase()"></span>
                                    <button type="button" @click.stop="selectedStatus = ''" class="ml-1 opacity-70 hover:opacity-100 hover:text-rose-600 rounded p-0.5 transition-colors">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </span>
                            </div>
                        </template>

                        <template x-if="!selectedStatus || selectedStatus === 'all' || selectedStatus === ''">
                            <div class="flex items-center gap-1.5 text-slate-500 font-bold px-1">
                                <span>— Filter by Status —</span>
                            </div>
                        </template>

                        <div class="flex items-center gap-1.5 shrink-0 ml-2">
                            <template x-if="selectedStatus && selectedStatus !== 'all' && selectedStatus !== ''">
                                <span @click.stop="selectedStatus = ''" class="p-1 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition" title="Clear status filter">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </span>
                            </template>
                            <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="open ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </div>
                    </button>

                    <div x-show="open"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1 scale-98"
                         class="erp-dropdown-popover w-full top-full max-h-80 z-[100]"
                         style="display: none;">
                        
                        <button type="button" @click="selectedStatus = ''; open = false"
                                class="w-full px-3.5 py-2.5 text-left text-xs font-bold text-slate-600 hover:bg-slate-50 border-b border-slate-100 flex items-center justify-between transition cursor-pointer">
                            <div class="flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                                <span>— All Statuses —</span>
                            </div>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ $totalUnitsCount }} Units</span>
                        </button>

                        <div class="p-1.5 space-y-1">
                            {{-- Available --}}
                            <button type="button"
                                    @click="selectedStatus = 'available'; open = false"
                                    :class="selectedStatus === 'available' ? 'bg-emerald-50 border-emerald-200 text-emerald-800 font-extrabold shadow-2xs' : 'hover:bg-slate-50 border-transparent text-slate-700'"
                                    class="w-full p-2.5 text-left text-xs rounded-xl border transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer font-medium">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-6 h-6 rounded-lg bg-emerald-500 flex items-center justify-center shrink-0 shadow-xs">
                                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                    </div>
                                    <span class="font-bold text-xs uppercase tracking-wide">Available</span>
                                </div>
                                <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">{{ $availableCount }} Units</span>
                            </button>

                            {{-- Sold --}}
                            <button type="button"
                                    @click="selectedStatus = 'sold'; open = false"
                                    :class="selectedStatus === 'sold' ? 'bg-rose-50 border-rose-200 text-rose-800 font-extrabold shadow-2xs' : 'hover:bg-slate-50 border-transparent text-slate-700'"
                                    class="w-full p-2.5 text-left text-xs rounded-xl border transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer font-medium">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-6 h-6 rounded-lg bg-rose-600 flex items-center justify-center shrink-0 shadow-xs">
                                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    </div>
                                    <span class="font-bold text-xs uppercase tracking-wide">Sold</span>
                                </div>
                                <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-rose-100 text-rose-700">{{ $soldCount }} Units</span>
                            </button>

                            {{-- Blocked --}}
                            <button type="button"
                                    @click="selectedStatus = 'blocked'; open = false"
                                    :class="selectedStatus === 'blocked' ? 'bg-amber-50 border-amber-200 text-amber-800 font-extrabold shadow-2xs' : 'hover:bg-slate-50 border-transparent text-slate-700'"
                                    class="w-full p-2.5 text-left text-xs rounded-xl border transition-all duration-150 flex items-center justify-between gap-2 group cursor-pointer font-medium">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-6 h-6 rounded-lg bg-amber-500 flex items-center justify-center shrink-0 shadow-xs">
                                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    </div>
                                    <span class="font-bold text-xs uppercase tracking-wide">Blocked</span>
                                </div>
                                <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700">{{ $blockedCount }} Units</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="flex items-center gap-2.5 shrink-0">
                <button @click="exportAvailabilityReport()" type="button"
                        class="h-[42px] px-4 py-2 bg-emerald-600 hover:bg-emerald-700 active:scale-98 text-white text-xs font-bold rounded-xl transition shadow hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Availability Report
                </button>
                <button @click="exportMatrixPdf()" type="button"
                        class="h-[42px] px-4 py-2 bg-rose-600 hover:bg-rose-700 active:scale-98 text-white text-xs font-bold rounded-xl transition shadow hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer">
                    <svg class="w-4 h-4 text-white shrink-0" viewBox="0 0 24 24" fill="none">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="3" y="11.5" width="18" height="7.5" rx="1.5" fill="currentColor"/>
                        <text x="12" y="17" text-anchor="middle" font-size="5.8" font-weight="900" font-family="Arial, Helvetica, sans-serif" fill="#e11d48">PDF</text>
                    </svg>
                    <span>EXPORT PDF</span>
                </button>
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
                 getUnitActiveSale(unit) {
                     if (!unit) return null;
                     if (unit.sale) return unit.sale;
                     if (unit.sale_units && unit.sale_units.length > 0) {
                         const activeSaleUnit = unit.sale_units.find(su => su.sale && su.sale.status === 'active');
                         if (activeSaleUnit && activeSaleUnit.sale) {
                             return activeSaleUnit.sale;
                         }
                     }
                     return null;
                 },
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
                    <h3 class="text-sm font-black text-slate-900 uppercase tracking-widest">Floor Matrix - Unit Availability</h3>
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
                                                        $pCustName = '';
                                                        if ($isSold) {
                                                            if ($unit->sale && $unit->sale->customer) {
                                                                $pCustName = $unit->sale->customer->name;
                                                            } elseif ($unit->saleUnits && $unit->saleUnits->isNotEmpty()) {
                                                                $activeSaleUnit = $unit->saleUnits->first(function($su) {
                                                                    return $su->sale && $su->sale->status === 'active';
                                                                });
                                                                if ($activeSaleUnit && $activeSaleUnit->sale && $activeSaleUnit->sale->customer) {
                                                                    $pCustName = $activeSaleUnit->sale->customer->name;
                                                                }
                                                            }
                                                        }
                                                    @endphp
                                                    <div @mouseenter="hoveredUnit = { door_no: '{{ addslashes($unit->door_no) }}', floor: '{{ addslashes($row['display_name']) }}', area: 'Car Parking Space', status: '{{ ucfirst($unit->status) }}', price: '₹{{ number_format($unit->expected_sale_amount ?? 300000) }}', customer: '{{ addslashes($pCustName) }}' }; hoveredEl = $el"
                                                         @mouseleave="hoveredUnit = null"
                                                         @click="fetchUnit({{ $unit->id }})"
                                                         :class="selectedStatus && selectedStatus !== 'all' && selectedStatus !== '' && !isStatusMatching('{{ $pStatus }}') ? 'opacity-20 grayscale-[70%] scale-95 pointer-events-none' : 'opacity-100 scale-100'"
                                                         class="w-full min-w-[85px] py-2 px-2 flex flex-col items-center justify-center rounded-xl shadow-[0_2px_4px_-1px_rgba(0,0,0,0.05)] border border-transparent transition-all duration-200 hover:-translate-y-1 hover:shadow-md cursor-pointer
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
                                                        $custName = '';
                                                        if ($isSold) {
                                                            if ($unit->sale && $unit->sale->customer) {
                                                                $custName = $unit->sale->customer->name;
                                                            } elseif ($unit->saleUnits && $unit->saleUnits->isNotEmpty()) {
                                                                $activeSaleUnit = $unit->saleUnits->first(function($su) {
                                                                    return $su->sale && $su->sale->status === 'active';
                                                                });
                                                                if ($activeSaleUnit && $activeSaleUnit->sale && $activeSaleUnit->sale->customer) {
                                                                    $custName = $activeSaleUnit->sale->customer->name;
                                                                }
                                                            }
                                                        }
                                                    @endphp
                                                    <div @mouseenter="hoveredUnit = { door_no: '{{ addslashes($unit->door_no) }}', floor: '{{ addslashes($row['display_name']) }}', area: '{{ $unit->built_up_area ? $unit->built_up_area.' sq.ft' : 'N/A' }}', status: '{{ ucfirst($unit->status) }}', price: '₹{{ number_format($unit->expected_sale_amount ?? 0) }}', customer: '{{ addslashes($custName) }}' }; hoveredEl = $el"
                                                         @mouseleave="hoveredUnit = null"
                                                         @click="fetchUnit({{ $unit->id }})"
                                                         :class="selectedStatus && selectedStatus !== 'all' && selectedStatus !== '' && !isStatusMatching('{{ strtolower($unit->status) }}') ? 'opacity-20 grayscale-[70%] scale-95 pointer-events-none' : 'opacity-100 scale-100'"
                                                         class="w-full min-w-[85px] py-2 px-2 flex flex-col items-center justify-center rounded-xl shadow-[0_2px_6px_-2px_rgba(0,0,0,0.1)] border border-transparent transition-all duration-200 hover:-translate-y-1 hover:shadow-lg hover:shadow-indigo-200/40 cursor-pointer
                                                         @if ($isSold) bg-rose-600 text-white shadow-rose-200/50 hover:shadow-rose-300/50 hover:border-rose-400
                                                         @elseif ($isBlocked) bg-amber-500 text-white shadow-amber-200/50 hover:shadow-amber-300/50 hover:border-amber-400
                                                         @elseif ($isParkingUnit) bg-[#0B1E36] text-white shadow-slate-300/50 hover:shadow-slate-400/50 hover:border-slate-500
                                                         @else bg-emerald-500 text-white shadow-emerald-200/50 hover:shadow-emerald-300/50 hover:border-emerald-400 @endif">

                                                        <span class="text-[11px] font-black uppercase font-sans tracking-wide leading-tight drop-shadow-sm">
                                                            {{ $unit->door_no }}
                                                        </span>
                                                        <span class="text-[8.5px] font-bold mt-1 font-mono leading-none opacity-90 drop-shadow-sm">
                                                            {{ $unit->unitType?->name ? (strtolower($unit->unitType->name) === 'flat' ? 'Apartment' : ucfirst($unit->unitType->name)) : 'N/A' }}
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
                         class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>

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
                                                            <strong class="text-slate-850" x-text="unit ? '\u20B9' + Number(unit.expected_rate_per_sqft || 0).toLocaleString('en-US') : ''"></strong>
                                                        </div>
                                                        <div>
                                                            <span class="text-slate-455 font-medium block">Expected Sale</span>
                                                            <strong class="text-emerald-700" x-text="unit ? '\u20B9' + Number(unit.expected_sale_amount || 0).toLocaleString('en-US') : ''"></strong>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Sale Details (Shown if unit is sold) -->
                                            <div x-show="unit?.status === 'sold'" class="bg-emerald-50/50 border border-emerald-100 rounded-xl p-4 space-y-3 text-xs">
                                                <div class="flex items-center justify-between border-b border-emerald-100 pb-1.5">
                                                    <h4 class="text-[10px] font-extrabold text-emerald-800 uppercase tracking-widest">Sale Information</h4>
                                                    <span x-show="getUnitActiveSale(unit)" class="text-[9px] font-bold text-emerald-700 bg-emerald-100 px-1.5 py-0.5 rounded" x-text="getUnitActiveSale(unit) ? getUnitActiveSale(unit).sale_number : ''"></span>
                                                </div>
                                                <div class="grid grid-cols-2 gap-3.5">
                                                    <div class="col-span-2">
                                                        <span class="text-emerald-650 block font-medium">Customer / Sold To</span>
                                                        <strong class="text-slate-800 font-extrabold" x-text="getUnitActiveSale(unit) && getUnitActiveSale(unit).customer ? getUnitActiveSale(unit).customer.name : '-'"></strong>
                                                    </div>
                                                    <div x-show="getUnitActiveSale(unit) && getUnitActiveSale(unit).sale_date">
                                                        <span class="text-emerald-650 block font-medium">Sale Date</span>
                                                        <strong class="text-slate-800 font-extrabold" x-text="getUnitActiveSale(unit) ? new Date(getUnitActiveSale(unit).sale_date).toLocaleDateString() : 'N/A'"></strong>
                                                    </div>
                                                    <div>
                                                        <span class="text-emerald-650 block font-medium">Sale Area (BUA)</span>
                                                        <strong class="text-slate-800 font-extrabold" x-text="unit?.built_up_area ? unit.built_up_area + ' Sq Ft' : 'N/A'"></strong>
                                                    </div>
                                                    <div>
                                                        <span class="text-emerald-650 block font-medium">Expected Rate / Sq Ft</span>
                                                        <strong class="text-slate-850 font-extrabold" x-text="unit ? '\u20B9' + Number(unit.expected_rate_per_sqft || 0).toLocaleString('en-US') : ''"></strong>
                                                    </div>
                                                    <div>
                                                        <span class="text-emerald-650 block font-medium">Sale Rate / Sq Ft</span>
                                                        <strong class="text-slate-800 font-extrabold" x-text="unit ? '\u20B9' + Number(unit.sale_rate_per_sqft || (getUnitActiveSale(unit) ? getUnitActiveSale(unit).rate_per_sqft : 0)).toLocaleString('en-US') : ''"></strong>
                                                    </div>
                                                    <div>
                                                        <span class="text-emerald-650 block font-medium">Expected Price</span>
                                                        <strong class="text-slate-850 font-extrabold" x-text="unit ? '\u20B9' + Number(unit.expected_sale_amount || 0).toLocaleString('en-US') : ''"></strong>
                                                    </div>
                                                    <div>
                                                        <span class="text-emerald-650 block font-medium">Actual Sale Price</span>
                                                        <strong class="text-emerald-800 font-extrabold" x-text="unit ? '\u20B9' + Number(unit.sale_amount || (getUnitActiveSale(unit) ? getUnitActiveSale(unit).sale_amount : 0)).toLocaleString('en-US') : ''"></strong>
                                                    </div>
                                                    <div class="col-span-2 bg-rose-50 border border-rose-100 rounded-lg p-2.5">
                                                        <span class="text-rose-600 block font-bold text-[9px] uppercase tracking-wider">Shortfall / Difference</span>
                                                        <strong class="text-rose-750 font-extrabold text-sm" x-text="unit ? '\u20B9' + Number(unit.difference || 0).toLocaleString('en-US') : ''"></strong>
                                                    </div>
                                                    <div x-show="getUnitActiveSale(unit)">
                                                        <span class="text-emerald-650 block font-medium">Total Amount (Tax Inc.)</span>
                                                        <strong class="text-emerald-850 font-extrabold" x-text="getUnitActiveSale(unit) ? '\u20B9' + Number(getUnitActiveSale(unit).total_amount || 0).toLocaleString('en-US') : ''"></strong>
                                                    </div>
                                                    <div x-show="getUnitActiveSale(unit)">
                                                        <span class="text-emerald-650 block font-medium">Remaining Bal.</span>
                                                        <strong class="text-rose-750 font-extrabold" x-text="getUnitActiveSale(unit) ? '\u20B9' + Number(getUnitActiveSale(unit).remaining_balance || 0).toLocaleString('en-US') : ''"></strong>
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
                                                        <strong class="text-blue-850 font-extrabold" x-text="unit?.booking ? '\u20B9' + Number(unit.booking.amount || 0).toLocaleString('en-US') : ''"></strong>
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
                                                                <span x-text="'\u20B9' + Number(log.rate).toLocaleString('en-US')"></span>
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
    


    {{-- Modals Wrapper to prevent space-y-6 margin inheritance --}}
    <div>


    {{-- -------------------------------------------
         VIEW UNIT MODAL
    ------------------------------------------- --}}
    <!-- VIEW UNIT MODAL -->
    <div x-show="modals.view.open" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-backdrop" style="display: none;" x-cloak>
        <div class="w-full max-w-lg bg-white rounded-2xl shadow-2xl overflow-hidden max-h-[90vh] flex flex-col animate-fade-in-up" @click.away="modals.view.open = false">
            {{-- Header --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 px-6 py-5 border-b border-[#a38c29]/10 flex-shrink-0">
                <div class="absolute -top-12 -right-12 w-32 h-32 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-[#a38c29]/20 flex items-center justify-center text-[#d9bf3b] shadow-inner shadow-[#a38c29]/30">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        </div>
                        <div>
                            <span class="px-2 py-0.5 rounded bg-[#a38c29]/20 text-[#d9bf3b] text-[9px] font-bold uppercase tracking-widest whitespace-nowrap">View Info</span>
                            <h2 class="text-sm font-extrabold text-white uppercase tracking-wider mt-0.5">Unit Details & Specs</h2>
                        </div>
                    </div>
                    <button type="button" @click="modals.view.open = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0 text-xs">?</button>
                </div>
            </div>

            <div class="p-6 space-y-4">
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-150 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Door / Unit No</span>
                        <span class="text-base font-extrabold text-slate-900" x-text="viewTarget?.door_no"></span>
                    </div>
                    <div class="text-right">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Status</span>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold font-mono uppercase inline-block mt-0.5"
                              :class="getStatusBadgeClass(viewTarget?.status)"
                              x-text="viewTarget?.status"></span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="p-3 rounded-xl border border-slate-200/80 bg-white shadow-2xs">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Floor</span>
                        <span class="text-xs font-bold text-slate-800 mt-0.5 block" x-text="viewTarget?.floor?.name"></span>
                    </div>
                    <div class="p-3 rounded-xl border border-slate-200/80 bg-white shadow-2xs">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Unit Type</span>
                        <span class="text-xs font-bold text-slate-800 mt-0.5 block" x-text="viewTarget?.unit_type?.name"></span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="p-3 rounded-xl border border-slate-200/80 bg-white shadow-2xs">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Built-up Area (BUA)</span>
                        <span class="text-xs font-bold text-slate-800 mt-0.5 block font-mono" x-text="viewTarget?.built_up_area != null ? Number(viewTarget.built_up_area).toLocaleString() + ' Sq Ft' : 'N/A'"></span>
                    </div>
                    <div class="p-3 rounded-xl border border-slate-200/80 bg-white shadow-2xs">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Carpet Area</span>
                        <span class="text-xs font-bold text-slate-800 mt-0.5 block font-mono" x-text="viewTarget?.carpet_area != null ? Number(viewTarget.carpet_area).toLocaleString() + ' Sq Ft' : 'N/A'"></span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="p-3 rounded-xl border border-slate-200/80 bg-white shadow-2xs">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Expected Rate / Sq Ft</span>
                        <span class="text-xs font-bold text-slate-800 mt-0.5 block font-mono" x-text="(viewTarget?.unit_type?.name?.toLowerCase() === 'parking' || viewTarget?.unit_type?.category?.toLowerCase() === 'parking') ? 'N/A' : (viewTarget?.expected_rate_per_sqft != null ? '\u20B9' + Number(viewTarget.expected_rate_per_sqft).toLocaleString() : 'N/A')"></span>
                    </div>
                    <div class="p-3 rounded-xl border border-slate-200/80 bg-white shadow-2xs">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Expected Sale Amount</span>
                        <span class="text-xs font-bold text-emerald-700 mt-0.5 block font-mono" x-text="viewTarget?.expected_sale_amount != null ? '\u20B9' + Number(viewTarget.expected_sale_amount).toLocaleString() : 'N/A'"></span>
                    </div>
                </div>

                <template x-if="viewTarget?.sale_amount || (viewTarget?.gst_behavior && viewTarget?.gst_behavior !== 'none') || viewTarget?.booking">
                    <div class="p-3.5 rounded-xl border border-amber-200/80 bg-amber-50/50 shadow-2xs space-y-2.5 mt-2">
                        <div class="flex items-center justify-between border-b border-amber-200/60 pb-1.5">
                            <span class="text-[10px] font-bold text-amber-800 uppercase tracking-wider">Active Sale & GST Handling</span>
                            <span class="text-[9px] font-mono px-2 py-0.5 rounded-full font-bold uppercase"
                                  :class="viewTarget?.gst_behavior === 'inclusive' ? 'bg-amber-100 text-amber-800' : (viewTarget?.gst_behavior === 'exclusive' ? 'bg-purple-100 text-purple-800' : 'bg-[#a38c29] text-white')"
                                  x-text="viewTarget?.gst_behavior === 'inclusive' ? 'GST Included (18%)' : (viewTarget?.gst_behavior === 'exclusive' ? 'GST Additional (+18%)' : 'No GST')"></span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <span class="text-[9px] text-slate-400 uppercase tracking-wider block font-bold">Sale Rate / Sq Ft</span>
                                <strong class="text-slate-800 font-mono" x-text="(viewTarget?.unit_type?.name?.toLowerCase() === 'parking' || viewTarget?.unit_type?.category?.toLowerCase() === 'parking') ? 'N/A' : (viewTarget?.sale_rate_per_sqft ? '\u20B9' + Number(viewTarget.sale_rate_per_sqft).toLocaleString() : 'N/A')"></strong>
                            </div>
                            <div>
                                <span class="text-[9px] text-slate-400 uppercase tracking-wider block font-bold">Total Sale Value</span>
                                <strong class="text-emerald-700 font-mono" x-text="viewTarget?.sale_amount ? '\u20B9' + Number(viewTarget.sale_amount).toLocaleString() : 'N/A'"></strong>
                            </div>
                            <div class="col-span-2 pt-1 border-t border-amber-200/50 flex justify-between items-center" x-show="viewTarget?.gst_behavior !== 'none'">
                                <span class="text-[9px] text-slate-500 font-bold uppercase tracking-wider">GST Amount Payable (18%)</span>
                                <strong class="text-indigo-700 font-mono text-xs" x-text="viewTarget?.gst_amount ? '\u20B9' + Number(viewTarget.gst_amount).toLocaleString() : '\u20B90.00'"></strong>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <div class="px-6 py-4 border-t border-slate-200 flex items-center justify-end bg-slate-50">
                <button type="button" @click="modals.view.open = false" class="px-4 py-2 border border-slate-250 hover:bg-slate-100 text-slate-655 text-xs font-bold rounded-xl transition uppercase tracking-wider">Close</button>
            </div>
        </div>
    </div>

    {{-- -------------------------------------------
         RATE HISTORY MODAL
    ------------------------------------------- --}}
    <!-- RATE HISTORY MODAL -->
    <div x-show="modals.rateHistory.open" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-backdrop" style="display: none;" x-cloak>
        <div class="w-full max-w-4xl bg-white rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh] animate-fade-in-up" @click.away="modals.rateHistory.open = false">
            {{-- Header --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 px-6 py-5 border-b border-[#a38c29]/10 flex-shrink-0">
                <div class="absolute -top-12 -right-12 w-32 h-32 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-[#a38c29]/20 flex items-center justify-center text-[#d9bf3b] shadow-inner shadow-[#a38c29]/30">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <span class="px-2 py-0.5 rounded bg-[#a38c29]/20 text-[#d9bf3b] text-[9px] font-bold uppercase tracking-widest whitespace-nowrap">Audit Trail</span>
                            <h2 class="text-sm font-extrabold text-white uppercase tracking-wider mt-0.5">Rate Change History Register</h2>
                        </div>
                    </div>
                    <button type="button" @click="modals.rateHistory.open = false" class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0 text-xs">?</button>
                </div>
            </div>

            {{-- Modal Body (Scrollable) --}}
            <div class="p-6 overflow-y-auto flex-grow space-y-5">
                {{-- Top Summary Theme Card --}}
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-50/70 via-white to-amber-50/40 border border-[#a38c29]/30 p-5 shadow-md text-slate-900">
                    {{-- Decorative Background Glows --}}
                    <div class="absolute -top-14 -right-14 w-48 h-48 bg-[#a38c29]/10 rounded-full blur-2xl pointer-events-none"></div>
                    <div class="absolute -bottom-14 -left-14 w-48 h-48 bg-amber-500/10 rounded-full blur-2xl pointer-events-none"></div>

                    <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-[#a38c29]/15 relative z-10">
                        <div class="flex items-center gap-3.5">
                            <div class="min-w-[3rem] min-h-[3rem] px-3.5 py-2 rounded-xl bg-gradient-to-br from-[#a38c29] to-[#8a7522] flex items-center justify-center text-white font-black text-sm md:text-base tracking-tight shadow-md shadow-[#a38c29]/20 border border-[#a38c29]/20 max-w-[220px] break-words text-center leading-tight flex-shrink-0" x-text="rateHistoryTarget?.door_no || 'U'">
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-[9px] font-extrabold uppercase tracking-widest text-[#a38c29] bg-[#a38c29]/10 px-2.5 py-0.5 rounded-full border border-[#a38c29]/30">Unit Profile</span>
                                    <span class="text-xs font-bold text-slate-600" x-show="rateHistoryTarget?.unit_type?.name" x-text="rateHistoryTarget?.unit_type?.name"></span>
                                </div>
                                <h4 class="text-lg font-black tracking-tight text-slate-900 mt-0.5" x-text="'Unit ' + (rateHistoryTarget?.door_no || 'N/A')"></h4>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <div class="px-3 py-1.5 rounded-xl bg-white border border-[#a38c29]/20 shadow-2xs">
                                <span class="text-slate-500 font-medium">Floor:</span>
                                <strong class="text-slate-900 ml-1 font-bold" x-text="rateHistoryTarget?.floor?.name || 'N/A'"></strong>
                            </div>
                            <div class="px-3 py-1.5 rounded-xl bg-white border border-[#a38c29]/20 shadow-2xs" x-show="!isParking(rateHistoryTarget?.unit_type_id)">
                                <span class="text-slate-500 font-medium">Built-up Area:</span>
                                <strong class="text-slate-900 ml-1 font-mono font-bold" x-text="rateHistoryTarget?.built_up_area != null ? Number(rateHistoryTarget.built_up_area).toLocaleString('en-IN', {minimumFractionDigits: 1, maximumFractionDigits: 2}) + ' Sq.Ft' : 'N/A'"></strong>
                            </div>
                        </div>
                    </div>

                    {{-- Bottom Row: Financial / Pricing Metrics --}}
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 pt-4 relative z-10">
                        <div class="p-3 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block">Unit Type</span>
                            <span class="text-xs font-bold text-slate-800 mt-1 block" x-text="rateHistoryTarget?.unit_type?.name || 'Flat'"></span>
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-slate-200/80 shadow-2xs">
                            <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block">Floor Level</span>
                            <span class="text-xs font-bold text-slate-800 mt-1 block" x-text="rateHistoryTarget?.floor?.name || 'N/A'"></span>
                        </div>
                        <div class="p-3 rounded-xl bg-gradient-to-br from-[#a38c29]/15 via-amber-500/10 to-white border border-[#a38c29]/40 shadow-sm">
                            <span class="text-[9px] font-extrabold text-[#a38c29] uppercase tracking-widest block flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#a38c29] animate-pulse"></span>
                                Current Rate
                            </span>
                            <span class="text-sm font-black text-slate-950 mt-1 block font-mono" x-text="rateHistoryTarget?.expected_rate_per_sqft != null ? '\u20B9' + Number(rateHistoryTarget.expected_rate_per_sqft).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + (isParking(rateHistoryTarget?.unit_type_id) ? '' : '/Sq.Ft') : (isParking(rateHistoryTarget?.unit_type_id) ? '\u20B90.00' : '?0.00/Sq.Ft')"></span>
                        </div>
                        <div class="p-3 rounded-xl bg-gradient-to-br from-emerald-500/15 via-emerald-500/10 to-white border border-emerald-500/40 shadow-sm">
                            <span class="text-[9px] font-extrabold text-emerald-700 uppercase tracking-widest block flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Expected Sale Value
                            </span>
                            <span class="text-sm font-black text-slate-950 mt-1 block font-mono tracking-tight" x-text="rateHistoryTarget?.expected_sale_amount != null ? '\u20B9' + Number(rateHistoryTarget.expected_sale_amount).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}) : '\u20B90.00'"></span>
                        </div>
                    </div>
                </div>

                {{-- Loading State --}}
                <div x-show="loadingRateHistory" class="py-12 text-center space-y-3">
                    <div class="inline-block w-8 h-8 border-3 border-[#a38c29] border-t-transparent rounded-full animate-spin"></div>
                    <p class="text-xs font-bold text-slate-500">Fetching latest rate logs and audit trails...</p>
                </div>

                {{-- Empty State --}}
                <div x-show="!loadingRateHistory && (!rateHistoryLogs || rateHistoryLogs.length === 0)" class="py-12 text-center bg-slate-50/50 rounded-2xl border border-dashed border-slate-200">
                    <div class="w-12 h-12 rounded-full bg-[rgb(67,56,212)]/10 text-[rgb(67,56,212)] flex items-center justify-center mx-auto mb-3" style="color: rgb(67 56 212);">
                        <svg class="w-6 h-6" style="color: rgb(67 56 212);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2a10 10 0 100 20 10 10 0 000-20z"/></svg>
                    </div>
                    <h4 class="text-sm font-bold text-slate-700">No Rate Modifications Logged</h4>
                    <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">The rate for this unit has not been modified since its initial setup.</p>
                </div>

                {{-- Table of Rate Changes --}}
                <div x-show="!loadingRateHistory && rateHistoryLogs && rateHistoryLogs.length > 0" class="space-y-2">
                    <div class="flex items-center justify-between px-1">
                        <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                            <span>Rate Change History</span>
                            <span class="px-1.5 py-0.5 rounded-full bg-slate-100 text-[10px] text-slate-600" x-text="rateHistoryLogs.length + ' records'"></span>
                        </h4>
                        <div class="flex items-center gap-3 text-[10px] font-medium text-slate-500">
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> IST (UTC+5:30)</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-500"></span> UAE (UTC+4:00)</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto border border-slate-200 rounded-xl bg-white shadow-2xs">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50/80 border-b border-slate-200 text-[10px] font-bold text-slate-500 uppercase tracking-wider">
                                    <th class="px-3.5 py-3 w-12 text-center">#</th>
                                    <th class="px-4 py-3">Changed At</th>
                                    <th class="px-4 py-3 text-right">Old Rate <span x-show="!isParking(rateHistoryTarget?.unit_type_id)">(?/Sq.Ft)</span></th>
                                    <th class="px-4 py-3 text-right">New Rate <span x-show="!isParking(rateHistoryTarget?.unit_type_id)">(?/Sq.Ft)</span></th>
                                    <th class="px-4 py-3 text-right">Change</th>
                                    <th class="px-4 py-3">Changed By</th>
                                    <th class="px-4 py-3">Reason</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                <template x-for="(log, index) in rateHistoryLogs" :key="log.id || index">
                                    <tr class="hover:bg-slate-50/60 transition-colors">
                                        <td class="px-3.5 py-3 text-center font-bold text-slate-400 font-mono" x-text="index + 1"></td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="font-bold text-slate-800 text-[11px] flex items-center gap-1.5">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 flex-shrink-0"></span>
                                                <span x-text="formatDate(log)"></span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-right font-mono font-medium text-slate-500 whitespace-nowrap"
                                            x-text="log.previous_rate !== undefined && log.previous_rate !== null ? '\u20B9' + Number(log.previous_rate).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}) : '\u20B90.00'">
                                        </td>
                                        <td class="px-4 py-3 text-right font-mono font-extrabold text-slate-900 whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <span x-text="'\u20B9' + Number(log.rate).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})"></span>
                                                <template x-if="index === 0">
                                                    <span class="px-1.5 py-0.5 rounded text-[8px] font-extrabold uppercase bg-emerald-100 text-emerald-800">Current</span>
                                                </template>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap font-mono font-extrabold">
                                            <span class="px-2 py-0.5 rounded-md text-[11px]"
                                                  :class="(Number(log.rate) - Number(log.previous_rate || 0)) >= 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-100' : 'bg-rose-50 text-rose-700 border border-rose-100'"
                                                  x-text="((Number(log.rate) - Number(log.previous_rate || 0)) >= 0 ? '+?' : '-?') + Math.abs(Number(log.rate) - Number(log.previous_rate || 0)).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})">
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <div class="flex items-center gap-2">
                                                <div class="w-6 h-6 rounded-full bg-[#a38c29]/15 text-[#a38c29] flex items-center justify-center font-bold text-[10px] flex-shrink-0"
                                                     x-text="log.user ? log.user.name.charAt(0).toUpperCase() : 'S'"></div>
                                                <div>
                                                    <div class="font-bold text-slate-800 text-xs" x-text="log.user ? log.user.name : (log.changed_by ? 'User #' + log.changed_by : 'User')"></div>
                                                    <div class="text-[10px] text-slate-400" x-text="log.user ? (log.user.email || 'Authorized Role') : 'System / Admin'"></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">
                                            <span class="inline-block px-2.5 py-1 rounded-lg bg-slate-100/80 border border-slate-200/60 text-xs font-medium whitespace-nowrap" x-text="log.reason || 'Initial rate set'"></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="px-6 py-4 border-t border-slate-200 flex items-center justify-end bg-slate-50 flex-shrink-0">
                <button type="button" @click="modals.rateHistory.open = false" class="px-4 py-2 border border-slate-250 hover:bg-slate-100 text-slate-655 text-xs font-bold rounded-xl transition uppercase tracking-wider">Close</button>
            </div>
        </div>
    </div>

    </div>
    
        {{-- -------------------------------------------
         VIEW SALE MODAL (read-only)
    ------------------------------------------- --}}
    <div x-show="modals.viewSale.open" class="fixed inset-0 z-50 flex items-center justify-center p-4 modal-backdrop" style="display: none;" x-transition.opacity>
        <div class="w-full max-w-4xl bg-white rounded-2xl shadow-2xl overflow-hidden animate-fade-in-up" @click.away="closeViewSaleModal()">
            {{-- Header --}}
            <div class="relative overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 px-6 py-6 border-b border-primary-500/10">
                <div class="absolute -top-12 -right-12 w-48 h-48 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                <div class="relative z-10 flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                            <span class="px-2 py-0.5 rounded bg-[#a38c29]/20 text-[#d9bf3b] text-[9px] font-bold uppercase tracking-widest whitespace-nowrap">Agreement Details</span>
                            <span class="badge-pill text-[9px] whitespace-nowrap" :class="getStatusBadgeClass(activeSale.status)" x-text="activeSale.status"></span>
                        </div>
                        <h2 class="text-xl font-extrabold text-white tracking-tight truncate break-all" x-text="activeSale.sale_number"></h2>
                    </div>
                    <button @click="closeViewSaleModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0">?</button>
                </div>
            </div>
            {{-- Scrollable Container --}}
            <div class="p-6 space-y-6 max-h-[70vh] overflow-y-auto font-sans text-xs bg-slate-50/50">
                {{-- Row 1: Sale Profile --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    {{-- Project Card --}}
                    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm flex gap-3">
                        <div class="w-8 h-8 rounded-lg bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5"/></svg>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Project Name</span>
                            <strong class="text-slate-800 text-xs block mt-1" x-text="activeSale.project ? activeSale.project.name : '�'"></strong>
                        </div>
                    </div>
                    {{-- Unit Card --}}
                    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm flex gap-3">
                        <div class="w-8 h-8 rounded-lg bg-indigo-50 flex items-center justify-center text-indigo-600 flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/></svg>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Unit & Floor</span>
                            <strong class="text-slate-800 text-xs block mt-1" x-text="activeSale.sale_units && activeSale.sale_units.length ? activeSale.sale_units.map(su => su.unit ? su.unit.door_no : '').join(', ') : (activeSale.unit ? activeSale.unit.door_no + ' � ' + (activeSale.unit.floor ? activeSale.unit.floor.name : '') : '�')"></strong>
                        </div>
                    </div>
                    {{-- Customer Card --}}
                    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm flex gap-3">
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 flex items-center justify-center text-emerald-600 flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                        <div class="overflow-hidden">
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Customer Details</span>
                            <strong class="text-slate-800 text-xs block mt-1 truncate" x-text="activeSale.customer ? activeSale.customer.name : '�'"></strong>
                            <span class="text-slate-450 text-[10px] block mt-0.5 truncate" x-text="activeSale.customer ? activeSale.customer.phone : ''"></span>
                        </div>
                    </div>
                </div>
                {{-- Multi Unit Details Table --}}
                <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-3" x-show="activeSale.sale_units && activeSale.sale_units.length > 0">
                    <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2">?? Booked Inventory / Units</p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-[11px] border-collapse min-w-[500px]">
                            <thead>
                                <tr class="border-b border-slate-200 text-slate-400 font-bold uppercase tracking-wider text-[9px]">
                                    <th class="py-2 px-2">Unit</th>
                                    <th class="py-2 px-2">Floor</th>
                                    <th class="py-2 px-2">Area (Sq.Ft)</th>
                                    <th class="py-2 px-2">Rate/Sq.Ft</th>
                                    <th class="py-2 px-2">GST</th>
                                    <th class="py-2 px-2 text-right">Line Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                                <template x-for="su in activeSale.sale_units" :key="su.id">
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <td class="py-2 px-2 font-bold text-indigo-700" x-text="su.unit ? su.unit.door_no : '�'"></td>
                                        <td class="py-2 px-2" x-text="su.unit && su.unit.floor ? su.unit.floor.name : '�'"></td>
                                        <td class="py-2 px-2 font-mono" x-text="Number(su.area_sqft).toLocaleString()"></td>
                                        <td class="py-2 px-2 font-mono" x-text="'\u20B9' + Number(su.rate_per_sqft).toLocaleString()"></td>
                                        <td class="py-2 px-2 whitespace-nowrap" x-text="su.gst_type !== 'none' ? '\u20B9' + Number(su.gst_amount).toLocaleString() + ' (' + su.gst_type + ')' : 'None'"></td>
                                        <td class="py-2 px-2 text-right font-mono text-slate-900" x-text="'\u20B9' + Number(su.line_total).toLocaleString()"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
                {{-- Row 1.5: Extra Works Details --}}
                <template x-if="activeSale.extra_works && activeSale.extra_works.length > 0">
                    <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden mb-6">
                        <div class="p-4 border-b border-slate-100 bg-slate-55/30">
                            <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest">??? Custom Alterations / Extra Work Details</p>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead>
                                    <tr class="bg-slate-50/50 text-[9px] font-bold text-slate-455 uppercase tracking-wider border-b border-slate-100">
                                        <th class="px-4 py-3">Description</th>
                                        <th class="px-4 py-3 text-right">Amount</th>
                                        <th class="px-4 py-3">GST Type</th>
                                        <th class="px-4 py-3">GST (%)</th>
                                        <th class="px-4 py-3 text-right">GST Amount</th>
                                        <th class="px-4 py-3 text-right font-bold text-emerald-800">Total Payable</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                                    <template x-for="ew in activeSale.extra_works" :key="ew.id">
                                        <tr class="hover:bg-slate-55/40 transition-colors">
                                            <td class="px-4 py-3 font-bold text-slate-900" x-text="ew.description"></td>
                                            <td class="px-4 py-3 text-right font-mono" x-text="'\u20B9' + Number(ew.amount).toLocaleString()"></td>
                                            <td class="px-4 py-3 uppercase" x-text="ew.gst_type"></td>
                                            <td class="px-4 py-3" x-text="ew.gst_percentage + '%'"></td>
                                            <td class="px-4 py-3 text-right font-mono" x-text="'\u20B9' + Number(ew.gst_amount).toLocaleString()"></td>
                                            <td class="px-4 py-3 text-right font-mono text-emerald-800 font-bold" x-text="'\u20B9' + Number(ew.line_total).toLocaleString()"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </template>
                {{-- Row 2: Financial Summary Card --}}
                <div class="bg-white p-5 rounded-xl border border-slate-200/80 shadow-sm space-y-4">
                    <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2">?? Pricing & GST Breakdown</p>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Agreed Rate / Sqft</span>
                            <span class="font-extrabold text-slate-850 text-sm mt-1 block font-mono" x-text="activeSale.rate_per_sqft > 0 ? '\u20B9' + Number(activeSale.rate_per_sqft).toLocaleString() : '\u20B90 (Flat Price)'"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Total Base Amount</span>
                            <span class="font-bold text-slate-800 text-sm mt-1 block font-mono" x-text="activeSale.base_amount ? '\u20B9' + Number(activeSale.base_amount).toLocaleString() : '�'"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Total GST Amount</span>
                            <span class="font-bold text-slate-800 text-sm mt-1 block" x-text="activeSale.gst_amount > 0 ? '\u20B9' + Number(activeSale.gst_amount || 0).toLocaleString() : 'None / Excluded'"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Total Contract Value</span>
                            <span class="font-extrabold text-[#a38c29] text-base mt-1 block font-mono" x-text="'\u20B9' + Number(activeSale.total_amount || 0).toLocaleString()"></span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 pt-4 border-t border-slate-100 bg-slate-50/50 -mx-5 -mb-5 p-5 rounded-b-xl">
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Agreement Date</span>
                            <span class="font-bold text-slate-800 mt-1 block" x-text="formatSaleDate(activeSale.sale_date)"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Registration Date</span>
                            <span class="font-bold text-slate-800 mt-1 block" x-text="formatSaleDate(activeSale.registration_date)"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Selected Plan</span>
                            <span class="font-extrabold text-indigo-600 mt-1 block uppercase" x-text="activeSale.payment_plan === 'emi' ? 'EMI (' + (activeSale.emi_installment_count || 12) + '-Mo ' + (activeSale.emi_frequency || 'Monthly') + ')' : 'Lump Sum'"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-455 font-bold uppercase block tracking-wider">Remaining Balance</span>
                            <span class="font-extrabold text-sm mt-1 block font-mono" :class="activeSale.remaining_balance > 0 ? 'text-rose-600' : 'text-emerald-700'" x-text="'\u20B9' + Number(activeSale.remaining_balance || 0).toLocaleString()"></span>
                        </div>
                    </div>
                </div>
                {{-- Row 3: Receipts Ledger --}}
                <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="p-4 border-b border-slate-100 bg-slate-55/30">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest">?? Collection Receipts History</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead>
                                <tr class="bg-slate-50/50 text-[9px] font-bold text-slate-450 uppercase tracking-wider border-b border-slate-100">
                                    <th class="px-4 py-3">Receipt No</th>
                                    <th class="px-4 py-3">Date</th>
                                    <th class="px-4 py-3">Payment Mode</th>
                                    <th class="px-4 py-3 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="r in activeSale.receipts" :key="r.id">
                                    <tr class="hover:bg-slate-50/40 transition-colors">
                                        <td class="px-4 py-3 font-bold text-slate-900" x-text="'REC-' + String(r.id).padStart(5, '0') + (r.reference_no ? ' (' + r.reference_no + ')' : '')"></td>
                                        <td class="px-4 py-3 text-slate-500" x-text="formatSaleDate(r.receipt_date)"></td>
                                        <td class="px-4 py-3 text-slate-500 uppercase" x-text="r.payment_mode"></td>
                                        <td class="px-4 py-3 text-right font-extrabold text-emerald-700 font-mono" x-text="'\u20B9' + Number(r.amount).toLocaleString()"></td>
                                    </tr>
                                </template>
                                <template x-if="!activeSale.receipts || activeSale.receipts.length === 0">
                                    <tr>
                                        <td colspan="4" class="px-4 py-6 text-center text-slate-400 italic bg-white">No receipts recorded for this sale.</td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
                {{-- Row 4: Broker details --}}
                <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm">
                    <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2 mb-3">?? Broker & Commission Details</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4" x-show="activeSale.brokerage">
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Broker Name</span>
                            <span class="font-bold text-slate-800 mt-1 block" x-text="activeSale.broker ? activeSale.broker.name : '�'"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-400 font-bold uppercase block tracking-wider">Commission Structure</span>
                            <span class="font-bold text-slate-855 mt-1 block" x-text="activeSale.brokerage ? (activeSale.brokerage.commission_type === 'percentage' ? activeSale.brokerage.commission_percent + '% of Sale Price' : 'Fixed Commission') : '�'"></span>
                        </div>
                        <div>
                            <span class="text-[9px] text-slate-455 font-bold uppercase block tracking-wider">Payout Amount / Status</span>
                            <div class="flex items-center gap-1.5 mt-1">
                                <span class="font-extrabold text-slate-900 font-mono" x-text="activeSale.brokerage ? '\u20B9' + Number(activeSale.brokerage.commission_amount).toLocaleString() : '�'"></span>
                                <span class="px-2 py-0.5 rounded-full text-[8px] font-bold uppercase tracking-wider inline-block"
                                      :class="activeSale.brokerage && activeSale.brokerage.status === 'paid' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200'"
                                      x-text="activeSale.brokerage ? activeSale.brokerage.status : ''"></span>
                            </div>
                        </div>
                    </div>
                    <div x-show="!activeSale.brokerage" class="text-slate-400 italic text-[11px] py-1">
                        No broker was associated with this transaction (Direct Sale).
                    </div>
                </div>
                {{-- Row 5: Logs & Remarks --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Transition logs --}}
                    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm space-y-2.5">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2 flex items-center justify-between">
                            <span>?? Transition History Logs</span>
                            <span class="text-[9px] font-bold text-slate-400 font-mono" x-text="(activeSale.status_logs ? activeSale.status_logs.length : 0) + ' Logs'"></span>
                        </p>
                        <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                            <template x-for="log in activeSale.status_logs" :key="log.id">
                                <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200/60 text-[10px] space-y-1.5" x-data="{ openSnap: false }">
                                    <div class="flex justify-between items-center">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-bold text-slate-800 uppercase tracking-wide" x-text="(log.from_status || 'created') + ' ? ' + log.to_status"></span>
                                            <template x-if="log.snapshot_data">
                                                <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 text-[8px] font-extrabold uppercase">Archived Log</span>
                                            </template>
                                        </div>
                                        <span class="text-slate-400 font-mono text-[9px]" x-text="formatSaleDate(log.created_at)"></span>
                                    </div>
                                    <p class="text-slate-600 italic font-sans" x-text="log.reason || 'No narrative provided'"></p>

                                    {{-- Archived Unit Snapshot Viewer --}}
                                    <template x-if="log.snapshot_data">
                                        <div class="mt-2 pt-2 border-t border-slate-200/80">
                                            <button type="button" @click="openSnap = !openSnap"
                                                    class="text-[9px] font-extrabold text-blue-600 hover:text-blue-800 uppercase tracking-wider flex items-center gap-1 cursor-pointer">
                                                <span x-text="openSnap ? 'Hide Archived Unit Log' : '?? View Archived Unit Log Snapshot'"></span>
                                                <svg class="w-3 h-3 transition-transform" :class="openSnap ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                            </button>

                                            <div x-show="openSnap" class="mt-2 p-2.5 bg-white rounded-lg border border-blue-200 space-y-2 text-[10px] font-sans">
                                                <div class="grid grid-cols-2 gap-2 border-b border-slate-100 pb-1.5">
                                                    <div>
                                                        <span class="text-slate-400 font-bold block text-[8px] uppercase">Old Unit</span>
                                                        <span class="font-extrabold text-slate-800" x-text="log.snapshot_data.old_unit ? log.snapshot_data.old_unit.door_no : 'N/A'"></span>
                                                        <span class="text-slate-500 text-[9px]" x-text="log.snapshot_data.old_unit && log.snapshot_data.old_unit.floor_name ? ' (' + log.snapshot_data.old_unit.floor_name + ')' : ''"></span>
                                                    </div>
                                                    <div>
                                                        <span class="text-slate-400 font-bold block text-[8px] uppercase">Old Sale No</span>
                                                        <span class="font-extrabold text-slate-800 font-mono" x-text="log.snapshot_data.old_sale ? log.snapshot_data.old_sale.sale_number : 'N/A'"></span>
                                                    </div>
                                                </div>

                                                <div class="grid grid-cols-3 gap-1 bg-slate-50 p-1.5 rounded-md text-center font-mono">
                                                    <div>
                                                        <span class="text-[7px] text-slate-400 font-bold uppercase block">Contract Value</span>
                                                        <span class="font-bold text-slate-800" x-text="log.snapshot_data.old_sale ? fmtSale(log.snapshot_data.old_sale.total_amount) : '\u20B90'"></span>
                                                    </div>
                                                    <div>
                                                        <span class="text-[7px] text-slate-400 font-bold uppercase block">Total Paid</span>
                                                        <span class="font-bold text-emerald-700" x-text="log.snapshot_data.old_sale ? fmtSale(log.snapshot_data.old_sale.total_paid) : '\u20B90'"></span>
                                                    </div>
                                                    <div>
                                                        <span class="text-[7px] text-slate-400 font-bold uppercase block">Balance</span>
                                                        <span class="font-bold text-slate-700" x-text="log.snapshot_data.old_sale ? fmtSale(log.snapshot_data.old_sale.remaining_balance) : '\u20B90'"></span>
                                                    </div>
                                                </div>

                                                <div class="flex justify-between items-center text-[9px] text-slate-500 pt-1 font-semibold">
                                                    <span>Receipts Recorded: <strong class="text-slate-800 font-mono" x-text="log.snapshot_data.receipts ? log.snapshot_data.receipts.length : 0"></strong></span>
                                                    <span>EMI Schedule Count: <strong class="text-slate-800 font-mono" x-text="log.snapshot_data.installments ? log.snapshot_data.installments.length : 0"></strong></span>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                            <template x-if="!activeSale.status_logs || activeSale.status_logs.length === 0">
                                <p class="text-xs text-slate-400 italic py-2">No transition history logged for this agreement.</p>
                            </template>
                        </div>
                    </div>
                    {{-- Remarks --}}
                    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-sm flex flex-col">
                        <p class="text-[10px] font-bold text-slate-800 uppercase tracking-widest border-b border-slate-100 pb-2">?? Agreement Notes & Remarks</p>
                        <div class="flex-1 mt-3">
                            <p class="text-slate-650 font-sans text-xs bg-slate-50 p-3 rounded-lg border border-slate-200/80 h-full min-h-[80px]" x-text="activeSale.notes || 'No remarks recorded for this agreement.'"></p>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Footer --}}
            <div class="px-6 py-4 border-t border-slate-200 flex items-center justify-between bg-slate-50">
                <a :href="'{{ url('/emi-collections/ledger') }}/' + activeSale.id" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition uppercase tracking-wider shadow-md inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>EMI & Collection Ledger</span>
                </a>
                <button @click="closeViewSaleModal()" class="px-4 py-2 bg-primary hover:bg-primary-700 text-white text-xs font-bold rounded-xl transition uppercase tracking-wider shadow-md">Close</button>
            </div>
        </div>
    </div>

</div>

<div class="hidden" style="display: none;">
    <table id="salesExcelTable" border="1" style="border-collapse: collapse; font-family: 'Calibri', 'Aptos', sans-serif; font-size: 10pt; border: 2.0pt solid #1e293b;">
        <colgroup>
            {{-- Section 1 --}}
            <col width="60" style="width: 45pt;" />    {{-- SL NO --}}
            <col width="220" style="width: 165pt;" />  {{-- CUSTOMER NAME --}}
            <col width="130" style="width: 98pt;" />   {{-- BOOKING DATE --}}
            <col width="90" style="width: 68pt;" />    {{-- FLOOR --}}
            <col width="110" style="width: 83pt;" />   {{-- UNIT TYPE --}}
            <col width="140" style="width: 105pt;" />  {{-- AGREEMENT DATE --}}
            <col width="110" style="width: 83pt;" />   {{-- AREA (SQFT) --}}
            {{-- Section 2 --}}
            <col width="150" style="width: 113pt;" />  {{-- EXPECTED RATE / SQFT --}}
            <col width="140" style="width: 105pt;" />  {{-- ACTUAL RATE / SQFT --}}
            <col width="150" style="width: 113pt;" />  {{-- BASE TOTAL AMOUNT --}}
            <col width="190" style="width: 143pt;" />  {{-- RATE VARIANCE --}}
            {{-- Section 3 --}}
            <col width="80" style="width: 60pt;" />    {{-- GST % --}}
            <col width="130" style="width: 98pt;" />   {{-- GST AMOUNT --}}
            <col width="140" style="width: 105pt;" />  {{-- PARKING CHARGES --}}
            <col width="140" style="width: 105pt;" />  {{-- ADDITIONAL WORK --}}
            <col width="170" style="width: 128pt;" />  {{-- GRAND TOTAL DEAL PRICE --}}
            {{-- Section 4 --}}
            <col width="160" style="width: 120pt;" />  {{-- TOTAL CHEQUE VALUE --}}
            <col width="160" style="width: 120pt;" />  {{-- TOTAL RECEIVED CHEQUE --}}
            <col width="150" style="width: 113pt;" />  {{-- CHEQUE RECEIPT DATE --}}
            <col width="160" style="width: 120pt;" />  {{-- CHEQUE BALANCE DUE --}}
            <col width="110" style="width: 83pt;" />   {{-- INSTALMENT --}}
            <col width="160" style="width: 120pt;" />  {{-- CHEQUE COLLECTION % --}}
            <col width="160" style="width: 120pt;" />  {{-- PROFIT / LOSS --}}
        </colgroup>
        <thead>
            {{-- Title Header Row (Exact A3 print layout friendly combined 1 row title) --}}
            <tr height="45" style="height: 45pt;">
                <th colspan="23" bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; font-weight: bold; font-size: 14pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 12px 0; font-family: 'Calibri', 'Aptos', sans-serif;">
                    {{ strtoupper($project->name ?? 'PROJECT') }} - SALE REPORT
                </th>
            </tr>
            {{-- Super Section Headers Row with correct requested colors --}}
            <tr height="30" style="height: 30pt;">
                <th colspan="7" bgcolor="#334155" style="background-color: #334155; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 6px 0; font-family: 'Calibri', 'Aptos', sans-serif;">1. UNIT & CUSTOMER INFORMATION</th>
                <th colspan="4" bgcolor="#0e7490" style="background-color: #0e7490; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 6px 0; font-family: 'Calibri', 'Aptos', sans-serif;">2. PRICING & RATE VARIANCE</th>
                <th colspan="5" bgcolor="#334155" style="background-color: #334155; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 6px 0; font-family: 'Calibri', 'Aptos', sans-serif;">3. TAXES & ADD-ONS</th>
                <th colspan="7" bgcolor="#047857" style="background-color: #047857; color: #ffffff; font-weight: bold; font-size: 10pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 6px 0; font-family: 'Calibri', 'Aptos', sans-serif;">4. CHEQUE VALUE</th>
            </tr>
            {{-- Main Column Headers --}}
            <tr height="40" style="height: 40pt;">
                {{-- Section 1 --}}
                <th width="60" bgcolor="#334155" x:autofilter="all" style="background-color: #334155; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 45pt;">SL NO</th>
                <th width="220" bgcolor="#334155" x:autofilter="all" style="background-color: #334155; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 165pt;">CUSTOMER NAME</th>
                <th width="130" bgcolor="#334155" x:autofilter="all" style="background-color: #334155; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 98pt;">BOOKING DATE</th>
                <th width="90" bgcolor="#334155" x:autofilter="all" style="background-color: #334155; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 68pt;">FLOOR</th>
                <th width="110" bgcolor="#334155" x:autofilter="all" style="background-color: #334155; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 83pt;">UNIT TYPE</th>
                <th width="140" bgcolor="#334155" x:autofilter="all" style="background-color: #334155; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 105pt;">AGREEMENT DATE</th>
                <th width="110" bgcolor="#334155" x:autofilter="all" style="background-color: #334155; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 83pt;">AREA (SQFT)</th>
                {{-- Section 2 --}}
                <th width="150" bgcolor="#0e7490" x:autofilter="all" style="background-color: #0e7490; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 113pt;">EXPECTED RATE / SQFT</th>
                <th width="140" bgcolor="#0e7490" x:autofilter="all" style="background-color: #0e7490; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 105pt;">ACTUAL RATE / SQFT</th>
                <th width="150" bgcolor="#0e7490" x:autofilter="all" style="background-color: #0e7490; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 113pt;">BASE TOTAL AMOUNT</th>
                <th width="190" bgcolor="#0e7490" x:autofilter="all" style="background-color: #0e7490; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 143pt;">RATE VARIANCE (DISCOUNT / LOSS)</th>
                {{-- Section 3 --}}
                <th width="80" bgcolor="#334155" x:autofilter="all" style="background-color: #334155; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 60pt;">GST %</th>
                <th width="130" bgcolor="#334155" x:autofilter="all" style="background-color: #334155; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 98pt;">GST AMOUNT</th>
                <th width="140" bgcolor="#334155" x:autofilter="all" style="background-color: #334155; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 105pt;">PARKING CHARGES</th>
                <th width="140" bgcolor="#334155" x:autofilter="all" style="background-color: #334155; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 105pt;">ADDITIONAL WORK</th>
                <th width="170" bgcolor="#334155" x:autofilter="all" style="background-color: #334155; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 128pt;">TOTAL AMOUNT INCLUDING GST /PARKING/ADDITIONAL</th>
                {{-- Section 4 --}}
                <th width="160" bgcolor="#047857" x:autofilter="all" style="background-color: #047857; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 120pt;">TOTAL CHEQUE VALUE</th>
                <th width="160" bgcolor="#047857" x:autofilter="all" style="background-color: #047857; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 120pt;">TOTAL RECEIVED CHEQUE</th>
                <th width="150" bgcolor="#047857" x:autofilter="all" style="background-color: #047857; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 113pt;">CHEQUE RECEIPT DATE</th>
                <th width="160" bgcolor="#047857" x:autofilter="all" style="background-color: #047857; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 120pt;">CHEQUE BALANCE DUE</th>
                <th width="110" bgcolor="#047857" x:autofilter="all" style="background-color: #047857; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 83pt;">INSTALMENT</th>
                <th width="160" bgcolor="#047857" x:autofilter="all" style="background-color: #047857; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 120pt;">CHEQUE COLLECTION %</th>
                <th width="160" bgcolor="#047857" x:autofilter="all" style="background-color: #047857; color: #ffffff; font-weight: bold; font-size: 8.5pt; text-align: center; vertical-align: middle; border: 1px solid #475569; padding: 8px 4px; font-family: 'Calibri', 'Aptos', sans-serif; white-space: normal; mso-wrap-text: true; width: 120pt;">PROFIT / LOSS</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totals = [
                    'area' => 0,
                    'base_total' => 0,
                    'variance' => 0,
                    'gst_amount' => 0,
                    'parking' => 0,
                    'additional' => 0,
                    'grand_total' => 0,
                    'cheque_value' => 0,
                    'cheque_received' => 0,
                    'total_received_cheque' => 0,
                    'cheque_due' => 0,
                    'profit_loss' => 0
                ];
            @endphp
            @foreach($salesList as $sale)
                @php
                    $mainUnit = $sale->saleUnits->filter(fn($su) => !str_contains(strtolower($su->unit?->unitType?->name ?? ''), 'parking'))->first() ?? $sale->saleUnits->first();

                    // Collect non-parking units for floor / unit display
                    $nonParkingUnits = $sale->saleUnits->filter(
                        fn($su) => !str_contains(strtolower($su->unit?->unitType?->name ?? ''), 'parking')
                    );

                    $floorDisplay = $nonParkingUnits->map(fn($su) => $su->unit?->floor?->name)->filter()->unique()->implode(', ') 
                        ?: ($mainUnit?->unit?->floor?->name ?? '—');

                    $unitTypeDisplay = $nonParkingUnits->map(fn($su) => $su->unit?->unitType?->name)->filter()->unique()->implode(', ') 
                        ?: ($mainUnit?->unit?->unitType?->name ?? '—');

                    // 1. UNIT & CUSTOMER INFORMATION
                    $bookingDate = $sale->booking_date ? \Carbon\Carbon::parse($sale->booking_date)->format('Y-m-d') : ($sale->created_at ? $sale->created_at->format('Y-m-d') : '');
                    $agreementDate = $sale->agreement_date ? \Carbon\Carbon::parse($sale->agreement_date)->format('Y-m-d') : ($sale->sale_date ? \Carbon\Carbon::parse($sale->sale_date)->format('Y-m-d') : '');
                    
                    // Calculation of areas and rates across all sale units (apartments, shops, etc.)
                    $areaSqft = (float) $sale->saleUnits->sum(fn($su) => (float) ($su->unit?->built_up_area ?? 0));
                    if ($areaSqft == 0 && $sale->unit) {
                        $areaSqft = (float) ($sale->unit->built_up_area ?? 0);
                    }

                    // 2. PRICING & RATE VARIANCE
                    // Calculate base total from sum of sale units or total_amount
                    $baseTotal = (float) ($sale->total_amount ?? 0);
                    
                    // Expected Rate & Expected Base Total
                    $expectedBaseTotal = 0;
                    foreach ($sale->saleUnits as $su) {
                        $uArea = (float)($su->unit?->built_up_area ?? 0);
                        $uExpRate = (float)($su->unit?->expected_rate_per_sqft ?? 0);
                        $expectedBaseTotal += ($uArea > 0 && $uExpRate > 0) ? ($uArea * $uExpRate) : (float)($su->unit?->expected_sale_amount ?? 0);
                    }
                    if ($expectedBaseTotal == 0 && $sale->unit) {
                        $uArea = (float)($sale->unit->built_up_area ?? 0);
                        $uExpRate = (float)($sale->unit->expected_rate_per_sqft ?? 0);
                        $expectedBaseTotal = ($uArea > 0 && $uExpRate > 0) ? ($uArea * $uExpRate) : (float)($sale->unit->expected_sale_amount ?? 0);
                    }

                    $expectedRate = $areaSqft > 0 ? round($expectedBaseTotal / $areaSqft, 2) : 0;
                    $actualRate = $areaSqft > 0 ? round($baseTotal / $areaSqft, 2) : 0;
                    
                    // Rate variance: Positive = Discount/Loss given, Negative = Sold at Premium
                    $variance = $expectedBaseTotal - $baseTotal;

                    // 3. TAXES & ADD-ONS
                    $gstPercentage = (float) ($sale->gst_rate ?? 0);
                    $gstAmount = (float) ($sale->gst_amount ?? 0);
                    
                    // Parking charges
                    $parkingCharges = (float) $sale->saleUnits
                        ->filter(fn($su) => str_contains(strtolower($su->unit?->unitType?->name ?? ''), 'parking'))
                        ->sum('unit_price');
                        
                    // Additional work amount
                    $additionalWork = (float) ($sale->extraWorks ? $sale->extraWorks->sum('amount') : 0);

                    // Grand Total Deal Price
                    $grandTotalDeal = (float) ($sale->grand_total ?? ($baseTotal + $gstAmount + $additionalWork));

                    // 4. CHEQUE VALUE & TRACKING
                    $totalChequeValue = $grandTotalDeal; // Deal price payable
                    $totalReceivedCheque = (float) ($sale->total_received ?? 0);
                    
                    // Fetch latest cheque receipt date if receipts exist
                    $latestReceipt = $sale->receipts ? $sale->receipts->sortByDesc('receipt_date')->first() : null;
                    $receiptDate = $latestReceipt && $latestReceipt->receipt_date ? \Carbon\Carbon::parse($latestReceipt->receipt_date)->format('Y-m-d') : ($agreementDate ?: $bookingDate);

                    $chequeBalanceDue = (float) ($sale->balance_due ?? max(0, $totalChequeValue - $totalReceivedCheque));
                    $installmentsCount = $sale->installments ? $sale->installments->count() : ($sale->receipts ? $sale->receipts->count() : 1);
                    
                    // Cheque Collection Percentage
                    $collectionPct = $totalChequeValue > 0 ? round(($totalReceivedCheque / $totalChequeValue) * 100, 2) : 0.00;

                    // Profit / Loss (Negative variance = profit, Positive variance = loss discount)
                    $profitLoss = -$variance;
 
                    // Increment totals
                    $totals['area'] += $areaSqft;
                    $totals['base_total'] += $baseTotal;
                    $totals['variance'] += $variance;
                    $totals['gst_amount'] += $gstAmount;
                    $totals['parking'] += $parkingCharges;
                    $totals['additional'] += $additionalWork;
                    $totals['grand_total'] += $grandTotalDeal;
                    $totals['cheque_value'] += $totalChequeValue;
                    $totals['cheque_received'] += $totalReceivedCheque;
                    $totals['total_received_cheque'] += $totalReceivedCheque;
                    $totals['cheque_due'] += $chequeBalanceDue;
                    $totals['profit_loss'] += $profitLoss;
 
                    // Row Zebra striping
                    $rowBg = $loop->iteration % 2 === 0 ? 'background-color: #f8fafc;' : 'background-color: #ffffff;';
 
                    // Conditional highlights for Rate Variance (Discount/Loss = Red, Premium = Green)
                    $varianceStyle = '';
                    if ($variance > 0) {
                        $varianceStyle = 'background-color: #fee2e2; color: #991b1b;';
                    } elseif ($variance < 0) {
                        $varianceStyle = 'background-color: #dcfce7; color: #166534;';
                    }
                    
                    // Conditional highlights for Outstanding Balance (Due > 0 = Red)
                    $balanceStyle = $chequeBalanceDue > 0 ? 'background-color: #fee2e2; color: #991b1b; font-weight: bold;' : '';
                    
                    // Conditional highlights for Collection % (100% = Green, >= 50% = Yellow, < 50% = Red)
                    $pctStyle = '';
                    if ($collectionPct >= 100) {
                        $pctStyle = 'background-color: #dcfce7; color: #166534; font-weight: bold;';
                    } elseif ($collectionPct >= 50) {
                        $pctStyle = 'background-color: #fef9c3; color: #854d0e; font-weight: bold;';
                    } else {
                        $pctStyle = 'background-color: #fee2e2; color: #991b1b; font-weight: bold;';
                    }

                    // Conditional highlights for Profit/Loss (Loss < 0 = Red text, Profit > 0 = Green text)
                    $profitLossStyle = '';
                    if ($profitLoss < 0) {
                        $profitLossStyle = 'color: #991b1b; font-weight: bold;';
                    } elseif ($profitLoss > 0) {
                        $profitLossStyle = 'color: #166534; font-weight: bold;';
                    }
                @endphp
                <tr height="25" style="height: 25pt; text-align: center; vertical-align: middle; {{ $rowBg }}">
                    {{-- Section 1 --}}
                    <td style="border: 0.5pt solid #cbd5e1; font-weight: bold; text-align: center; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\@';">{{ $loop->iteration }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\@';">{{ strtoupper($sale->customer?->name ?? '') }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: 'dd-mmm-yyyy';">{{ $bookingDate }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\@';">{{ $floorDisplay }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\@';">{{ $unitTypeDisplay }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: 'dd-mmm-yyyy';">{{ $agreementDate }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $areaSqft }}</td>
                    
                    {{-- Section 2 --}}
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $expectedRate > 0 ? $expectedRate : '' }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $actualRate > 0 ? $actualRate : '' }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $baseTotal > 0 ? $baseTotal : '' }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-weight: bold; {{ $varianceStyle }} font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $variance != 0 ? abs($variance) : '0' }}</td>
                    
                    {{-- Section 3 --}}
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '0\.0%';">{{ $gstPercentage > 0 ? ($gstPercentage / 100) : '' }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $gstAmount > 0 ? $gstAmount : '' }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $parkingCharges > 0 ? $parkingCharges : '' }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $additionalWork > 0 ? $additionalWork : '' }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-weight: bold; background-color: #f1f5f9; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $grandTotalDeal }}</td>
                    
                    {{-- Section 4 --}}
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-weight: bold; background-color: #dcfce7; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $totalChequeValue }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $totalReceivedCheque }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: 'dd-mmm-yyyy';">{{ $receiptDate }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; {{ $balanceStyle }} font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $chequeBalanceDue }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\@';">{{ $installmentsCount }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; font-weight: bold; text-align: center; {{ $pctStyle }} font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '0\.0%';">{{ $collectionPct / 100 }}</td>
                    <td style="border: 0.5pt solid #cbd5e1; text-align: center; {{ $profitLossStyle }} font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $profitLoss != 0 ? abs($profitLoss) : '0' }}</td>
                </tr>
            @endforeach
 
              <tr height="36" style="height: 36pt; font-weight: bold; color: #ffffff;">
                {{-- Section 1 Totals --}}
                <td colspan="6" bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; text-align: center; border: 0.5pt solid #475569; font-size: 13pt; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif;">TOTAL SUMMARY</td>
                <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; text-align: center; border: 0.5pt solid #475569; font-size: 13pt; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $totals['area'] }}</td>
                {{-- Section 2 Totals --}}
                <td colspan="2" bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; border: 0.5pt solid #475569; font-family: 'Calibri', 'Aptos', sans-serif;"></td>
                <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; text-align: center; border: 0.5pt solid #475569; font-size: 13pt; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $totals['base_total'] }}</td>
                <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; text-align: center; border: 0.5pt solid #475569; font-size: 13pt; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $totals['variance'] }}</td>
                {{-- Section 3 Totals --}}
                <td colspan="2" bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; border: 0.5pt solid #475569; font-family: 'Calibri', 'Aptos', sans-serif;"></td>
                <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; text-align: center; border: 0.5pt solid #475569; font-size: 13pt; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $totals['gst_amount'] }}</td>
                <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; text-align: center; border: 0.5pt solid #475569; font-size: 13pt; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $totals['parking'] }}</td>
                <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; text-align: center; border: 0.5pt solid #475569; font-size: 13pt; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $totals['additional'] }}</td>
                <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; text-align: center; border: 0.5pt solid #475569; font-size: 13pt; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $totals['grand_total'] }}</td>
                {{-- Section 4 Totals --}}
                <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; text-align: center; border: 0.5pt solid #475569; font-size: 13pt; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $totals['cheque_value'] }}</td>
                <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; text-align: center; border: 0.5pt solid #475569; font-size: 13pt; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $totals['total_received_cheque'] }}</td>
                <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; border: 0.5pt solid #475569; font-family: 'Calibri', 'Aptos', sans-serif;"></td>
                <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; text-align: center; border: 0.5pt solid #475569; font-size: 13pt; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $totals['cheque_due'] }}</td>
                <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; border: 0.5pt solid #475569; font-family: 'Calibri', 'Aptos', sans-serif;"></td>
                @php
                    $overallCollectionPct = $totals['cheque_value'] > 0 ? ($totals['total_received_cheque'] / $totals['cheque_value'] * 100) : 0.00;
                    $profitLossTotalStyle = $totals['profit_loss'] < 0 ? 'color: #fee2e2;' : ($totals['profit_loss'] > 0 ? 'color: #dcfce7;' : 'color: #ffffff;');
                @endphp
                <td bgcolor="#17365D" style="background-color: #17365D; color: #ffffff; text-align: center; border: 0.5pt solid #475569; font-size: 13pt; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '0\.0%';">{{ $overallCollectionPct / 100 }}</td>
                <td bgcolor="#17365D" style="background-color: #17365D; {{ $profitLossTotalStyle }} text-align: center; border: 0.5pt solid #475569; font-size: 13pt; font-weight: bold; font-family: 'Calibri', 'Aptos', sans-serif; mso-number-format: '\#\,\#\#0';">{{ $totals['profit_loss'] }}</td>
              </tr>
        </tbody>
    </table>
    @endif
</div>

<script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>
<script>
    let isExportingAvailability = false;



    function buildUnitsWorksheet(workbook, sheetName, bannerTitle, sheetUnits, appData) {
        if (!sheetUnits || sheetUnits.length === 0) return;

        // Sanitize sheet name for Excel rules (max 31 chars, no special chars)
        const safeSheetName = (sheetName || 'Units').replace(/[\\/?*:[\]]/g, '').trim().substring(0, 31) || 'Units';

        const worksheet = workbook.addWorksheet(safeSheetName, {
            views: [{ showGridLines: true }]
        });

        // 12 Column Definitions
        worksheet.columns = [
            { header: 'FLOOR', key: 'floor', width: 15 },
            { header: 'FLOOR NO.', key: 'floor_no', width: 16 },
            { header: 'TYPE', key: 'type', width: 14 },
            { header: 'DOOR NO', key: 'door_no', width: 14 },
            { header: 'BUILT UP AREA (IN SQ FT)', key: 'built_up_area', width: 22 },
            { header: 'CARPET AREA (IN SQ FT)', key: 'carpet_area', width: 22 },
            { header: '₹ EXPECTED / SQ.FT', key: 'expected_rate', width: 20 },
            { header: '₹ EXPECTED SALE', key: 'expected_sale', width: 22 },
            { header: '₹ SALE PER SQ.FT', key: 'sale_rate', width: 20 },
            { header: '₹ SALE AMOUNT', key: 'sale_amount', width: 26 },
            { header: 'DIFFERENCE', key: 'difference', width: 18 },
            { header: 'STATUS', key: 'status', width: 16 }
        ];

        // 1. Top Title Banner Row (Row 1) - Center Aligned
        worksheet.spliceRows(1, 0, []); // Insert row 1
        
        worksheet.mergeCells('A1:L1');
        const titleCell = worksheet.getCell('A1');
        titleCell.value = bannerTitle;
        titleCell.font = { name: 'Calibri', size: 14, bold: true, color: { argb: 'FFFFFFFF' } };
        titleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
        titleCell.alignment = { horizontal: 'center', vertical: 'middle' };
        worksheet.getRow(1).height = 36;

        ['A1','B1','C1','D1','E1','F1','G1','H1','I1','J1','K1','L1'].forEach(cellCoord => {
            const c = worksheet.getCell(cellCoord);
            c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
        });

        // 2. Table Header Row (Row 2) - Brand Gold
        const headerRow = worksheet.getRow(2);
        headerRow.height = 30;
        headerRow.values = [
            'FLOOR',
            'FLOOR NO.',
            'TYPE',
            'DOOR NO',
            'BUILT UP AREA (IN SQ FT)',
            'CARPET AREA (IN SQ FT)',
            '₹ EXPECTED / SQ.FT',
            '₹ EXPECTED SALE',
            '₹ SALE PER SQ.FT',
            '₹ SALE AMOUNT',
            'DIFFERENCE',
            'STATUS'
        ];

        for (let col = 1; col <= 12; col++) {
            const cell = headerRow.getCell(col);
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFA38C29' } };
            cell.font = { name: 'Calibri', size: 11, bold: true, color: { argb: 'FFFFFFFF' } };
            cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
            cell.border = {
                top: { style: 'thin', color: { argb: 'FF8A7522' } },
                bottom: { style: 'medium', color: { argb: 'FF8A7522' } },
                left: { style: 'thin', color: { argb: 'FF8A7522' } },
                right: { style: 'thin', color: { argb: 'FF8A7522' } }
            };
        }

        // Helpers
        const fmtNum = (v) => v != null && v !== '' ? Number(v).toLocaleString('en-IN') : 'N/A';
        const fmtMoney = (v) => {
            if (v == null || v === '') return 'N/A';
            const num = Number(v);
            if (isNaN(num)) return v;
            if (num < 0) {
                return '₹ -' + Math.abs(num).toLocaleString('en-IN');
            }
            return '₹' + num.toLocaleString('en-IN');
        };
        const fmtArea = (v) => v != null && v !== '' ? Number(v).toLocaleString('en-IN') + ' Sq Ft' : 'N/A';

        // Group units by floor
        let groups = [];
        let currentFloorId = null;
        let currentGroup = null;
        for (let unit of sheetUnits) {
            let floorId = unit.floor ? unit.floor.id : (unit.floor_id || 'default');
            let floorName = unit.floor ? unit.floor.name : (unit.floor_name || 'Ground Floor');
            if (floorId !== currentFloorId) {
                currentFloorId = floorId;
                currentGroup = {
                    floor_id: floorId,
                    floor_name: floorName,
                    units: []
                };
                groups.push(currentGroup);
            }
            currentGroup.units.push(unit);
        }

        // 3. Populate Data Rows Floor-by-Floor
        let currentRowIdx = 3;

        groups.forEach((group) => {
            const startRow = currentRowIdx;
            const endRow = currentRowIdx + group.units.length - 1;
            const floorDisplayName = (group.floor_name || 'Floor').toUpperCase();

            group.units.forEach((unit, uIdx) => {
                const row = worksheet.getRow(currentRowIdx);
                const isParkingUnit = unit.unit_type && (
                    (unit.unit_type.name || '').toLowerCase() === 'parking' || 
                    (unit.unit_type.category || '').toLowerCase() === 'parking'
                );

                const floorName = unit.floor ? unit.floor.name : group.floor_name;
                const unitTypeName = unit.unit_type ? unit.unit_type.name : '';
                const doorNo = unit.door_no || '';
                const builtUpArea = fmtArea(unit.built_up_area);
                const carpetArea = fmtArea(unit.carpet_area);
                const expRate = isParkingUnit ? 'N/A' : fmtMoney(unit.expected_rate_per_sqft);
                const expSale = fmtMoney(unit.expected_sale_amount);
                const saleRate = isParkingUnit ? 'N/A' : (unit.sale_rate_per_sqft ? fmtMoney(unit.sale_rate_per_sqft) : 'N/A');

                let saleAmount = unit.sale_amount ? fmtMoney(unit.sale_amount) : 'N/A';
                let activeSale = null;
                if (unit.sale) {
                    activeSale = unit.sale;
                } else if (unit.sale_units && unit.sale_units.length > 0) {
                    const asu = unit.sale_units.find(su => su.sale && su.sale.status === 'active');
                    if (asu) activeSale = asu.sale;
                }

                const isSold = (unit.status || '').toLowerCase() === 'sold';
                let customerLabel = '';
                if (isSold && activeSale && activeSale.customer && activeSale.customer.name) {
                    customerLabel = '\nSOLD TO: ' + activeSale.customer.name.toUpperCase();
                    saleAmount += customerLabel;
                }

                const diff = fmtMoney(unit.difference);
                const rawStatus = (unit.status || 'available').toLowerCase();
                const statusDisplay = rawStatus.charAt(0).toUpperCase() + rawStatus.slice(1);

                row.values = [
                    uIdx === 0 ? floorDisplayName : '', // Col 1: Floor
                    floorName,                          // Col 2: Floor No.
                    unitTypeName,                       // Col 3: Type
                    doorNo,                             // Col 4: Door No
                    builtUpArea,                        // Col 5: Built Up Area
                    carpetArea,                         // Col 6: Carpet Area
                    expRate,                            // Col 7: Expected / Sq.Ft
                    expSale,                            // Col 8: Expected Sale
                    saleRate,                           // Col 9: Sale Per Sq.Ft
                    saleAmount,                         // Col 10: Sale Amount
                    diff,                               // Col 11: Difference
                    statusDisplay                       // Col 12: Status
                ];

                row.height = isSold && customerLabel ? 38 : 28;
                const isLastInFloor = uIdx === group.units.length - 1;

                // Style Columns B to L (Cols 2 to 12)
                for (let col = 2; col <= 12; col++) {
                    const cell = row.getCell(col);
                    cell.font = { name: 'Calibri', size: 10, color: { argb: 'FF1E293B' } };
                    cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };
                    
                    cell.border = {
                        top: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                        bottom: { style: isLastInFloor ? 'medium' : 'thin', color: isLastInFloor ? { argb: 'FFA38C29' } : { argb: 'FFE2E8F0' } },
                        left: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                        right: { style: 'thin', color: { argb: 'FFE2E8F0' } }
                    };

                    // Subtle alternating row tint
                    if (uIdx % 2 === 1) {
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFBFBFA' } };
                    }

                    // Door No Bold
                    if (col === 4) {
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF0F172A' } };
                    }

                    // Expected Sale Bold Emerald
                    if (col === 8) {
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF047857' } };
                    }

                    // Sale Amount
                    if (col === 10) {
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: isSold ? { argb: 'FF047857' } : { argb: 'FF64748B' } };
                    }

                    // Difference styling (highlight negative difference)
                    if (col === 11) {
                        const numDiff = Number(unit.difference);
                        if (!isNaN(numDiff) && numDiff < 0) {
                            cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFDC2626' } };
                        }
                    }

                    // Status Badge Color
                    if (col === 12) {
                        if (rawStatus === 'sold') {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFEE2E2' } };
                            cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FFBE123C' } };
                        } else if (rawStatus === 'available') {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFDCFCE7' } };
                            cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FF047857' } };
                        } else if (rawStatus === 'blocked') {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFEF3C7' } };
                            cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FFB45309' } };
                        } else if (rawStatus === 'booked') {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE0E7FF' } };
                            cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FF4338CA' } };
                        }
                    }
                }

                currentRowIdx++;
            });

            // Merge Column A for Floor with Smart Orientation & Warm Gold Styling
            if (endRow >= startRow) {
                if (endRow > startRow) {
                    worksheet.mergeCells(startRow, 1, endRow, 1);
                }
                const floorCell = worksheet.getCell(startRow, 1);
                floorCell.value = floorDisplayName;
                floorCell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF1E293B' } };
                floorCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF6F1DF' } };
                
                // Use vertical rotation ONLY when height is sufficient (3+ rows), otherwise horizontal wrap
                const useVerticalRotation = group.units.length >= 3;
                floorCell.alignment = {
                    vertical: 'middle',
                    horizontal: 'center',
                    textRotation: useVerticalRotation ? 90 : 0,
                    wrapText: true
                };

                for (let r = startRow; r <= endRow; r++) {
                    const c = worksheet.getCell(r, 1);
                    c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF6F1DF' } };
                    c.border = {
                        top: r === startRow ? { style: 'medium', color: { argb: 'FFA38C29' } } : { style: 'thin', color: { argb: 'FFE6DEC8' } },
                        bottom: r === endRow ? { style: 'medium', color: { argb: 'FFA38C29' } } : { style: 'thin', color: { argb: 'FFE6DEC8' } },
                        left: { style: 'medium', color: { argb: 'FFA38C29' } },
                        right: { style: 'medium', color: { argb: 'FFA38C29' } }
                    };
                }
            }
        });

        // 4. Bottom Footer Banner Row (Row N+1)
        const footerRowIdx = currentRowIdx;
        worksheet.mergeCells(`A${footerRowIdx}:L${footerRowIdx}`);
        const footLeft = worksheet.getCell(`A${footerRowIdx}`);
        footLeft.value = `Total Units: ${sheetUnits.length}`;
        footLeft.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
        footLeft.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
        footLeft.alignment = { horizontal: 'center', vertical: 'middle' };
        worksheet.getRow(footerRowIdx).height = 32;

        ['A','B','C','D','E','F','G','H','I','J','K','L'].forEach(c => {
            const cell = worksheet.getCell(`${c}${footerRowIdx}`);
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
        });
    }

    async function exportAvailabilityReport() {
        if (isExportingAvailability) return;
        isExportingAvailability = true;

        try {
            let appData = null;
            try {
                const rootEl = document.querySelector('[x-data*="unitMatrixApp"]');
                if (rootEl && window.Alpine) {
                    appData = window.Alpine.$data(rootEl);
                }
            } catch (e) {
                console.warn('Alpine $data retrieval:', e);
            }

            let units = (appData && Array.isArray(appData.allUnits) && appData.allUnits.length > 0) ? appData.allUnits : [];
            
            if (units.length === 0) {
                alert("No units available to export.");
                return;
            }

            const activeStatus = appData && appData.selectedStatus && appData.selectedStatus !== 'all' ? appData.selectedStatus.toLowerCase() : '';
            const statusSuffix = activeStatus ? ` — Status: ${activeStatus.toUpperCase()}` : '';
            const statusFilenamePart = activeStatus ? ` - ${activeStatus.toUpperCase()}` : '';
            const filename = `Availability_Report${statusFilenamePart}.xlsx`;

            const projectNameUpper = "{{ addslashes(strtoupper($project->name ?? 'PROJECT')) }}";

            // Create workbook
            const workbook = new ExcelJS.Workbook();
            workbook.creator = 'Hindustan ERP';
            workbook.lastModifiedBy = 'Hindustan ERP';
            workbook.created = new Date();
            workbook.modified = new Date();

            // 1. Master Sheet: All Units
            const mainUnits = activeStatus ? units.filter(u => (u.status || '').toLowerCase() === activeStatus) : units;
            buildUnitsWorksheet(
                workbook,
                activeStatus ? `${activeStatus.charAt(0).toUpperCase() + activeStatus.slice(1)} Units` : 'All Units',
                `${projectNameUpper} - AVAILABILITY REPORT${statusSuffix}`,
                mainUnits,
                appData
            );

            // 2. Status Breakup Sheets: Available, Sold, Blocked (and Booked if present)
            const statuses = ['available', 'sold', 'blocked', 'booked'];
            statuses.forEach(st => {
                const filtered = units.filter(u => (u.status || '').toLowerCase() === st);
                if (filtered.length > 0) {
                    const stName = st.charAt(0).toUpperCase() + st.slice(1);
                    // If we already created this sheet as the first tab when filtered, skip duplicate tab name
                    if (!activeStatus || activeStatus !== st) {
                        const sheetTitle = `${projectNameUpper} - ${st.toUpperCase()} UNITS REPORT`;
                        buildUnitsWorksheet(
                            workbook,
                            stName,
                            sheetTitle,
                            filtered,
                            appData
                        );
                    }
                }
            });

            // Write workbook and trigger download
            const buffer = await workbook.xlsx.writeBuffer();
            const blob = new Blob([buffer], { type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" });
            const url = window.URL.createObjectURL(blob);
            const anchor = document.createElement("a");
            anchor.href = url;
            anchor.download = filename;
            anchor.click();
            window.URL.revokeObjectURL(url);

            if (appData && typeof appData.showToast === 'function') {
                appData.showToast('Availability Report downloaded successfully!', 'success');
            }
        } catch (err) {
            console.error("Availability Report Export Error:", err);
            alert("Error exporting availability report: " + err.message);
        } finally {
            setTimeout(() => {
                isExportingAvailability = false;
            }, 1000);
        }
    }

    function exportCurrentTable() {
        const table = document.querySelector("#salesExcelTable");
        if (!table) {
            alert("No table available to export.");
            return;
        }

        const filename = 'Sale_Report.xlsx';

        // Create workbook and worksheet
        const workbook = new ExcelJS.Workbook();
        workbook.creator = 'Hindustan ERP';
        workbook.lastModifiedBy = 'Hindustan ERP';
        workbook.created = new Date();
        workbook.modified = new Date();

        const sheetName = 'Sale Report';
        const worksheet = workbook.addWorksheet(sheetName);

        // Configure views and page setups
        worksheet.views = [{ state: 'frozen', xSplit: 2, ySplit: 3, activePane: 'bottomRight' }];
        worksheet.pageSetup = {
            paperSize: 8, // A3
            orientation: 'landscape',
            fitToPage: true,
            fitToWidth: 1,
            fitToHeight: 0
        };
        worksheet.pageSetup.printTitles = '1:3';

        // Set column widths from colgroup/cols
        const cols = table.querySelectorAll("colgroup col");
        if (cols.length > 0) {
            worksheet.columns = Array.from(cols).map((col) => {
                const widthPt = col.style.width || col.getAttribute("width");
                let widthVal = 15; // default
                if (widthPt) {
                    const match = widthPt.match(/[\d\.]+/);
                    if (match) {
                        const val = parseFloat(match[0]);
                        if (widthPt.includes("pt")) {
                            widthVal = val / 6.5;
                        } else {
                            widthVal = val / 7.5;
                        }
                    }
                }
                return { width: Math.max(widthVal, 8) };
            });
        }

        // Helper to convert CSS color to Hex
        function cssColorToHex(cssColor) {
            if (!cssColor) return null;
            cssColor = cssColor.trim();
            if (cssColor.startsWith('#')) {
                let hex = cssColor.substring(1);
                if (hex.length === 3) {
                    hex = hex.split('').map(c => c + c).join('');
                }
                return 'FF' + hex.toUpperCase();
            }
            if (cssColor.startsWith('rgb')) {
                const parts = cssColor.match(/\d+/g);
                if (parts && parts.length >= 3) {
                    const r = parseInt(parts[0]).toString(16).padStart(2, '0');
                    const g = parseInt(parts[1]).toString(16).padStart(2, '0');
                    const b = parseInt(parts[2]).toString(16).padStart(2, '0');
                    return 'FF' + (r + g + b).toUpperCase();
                }
            }
            const nameMap = {
                'white': 'FFFFFFFF',
                'black': 'FF000000',
                'red': 'FFFF0000',
                'green': 'FF00FF00',
                'blue': 'FF0000FF'
            };
            return nameMap[cssColor.toLowerCase()] || null;
        }

        // Parse grid rows and cells
        const rows = table.querySelectorAll("tr");
        const mergedCells = [];

        function isMerged(r, c) {
            return mergedCells.some(m => r >= m.s.r && r <= m.e.r && c >= m.s.c && c <= m.e.c);
        }

        rows.forEach((tr, rIdx) => {
            const sheetRow = worksheet.getRow(rIdx + 1);
            
            // Set row height
            const heightAttr = tr.getAttribute("height") || tr.style.height;
            if (heightAttr) {
                const match = heightAttr.match(/[\d\.]+/);
                if (match) {
                    sheetRow.height = parseFloat(match[0]);
                }
            }

            const cells = tr.cells;
            let colIdx = 1;

            for (let cIdx = 0; cIdx < cells.length; cIdx++) {
                const cell = cells[cIdx];

                // Find next free cell column in sheet
                while (isMerged(rIdx + 1, colIdx)) {
                    colIdx++;
                }

                const colspan = parseInt(cell.getAttribute("colspan")) || 1;
                const rowspan = parseInt(cell.getAttribute("rowspan")) || 1;

                if (colspan > 1 || rowspan > 1) {
                    worksheet.mergeCells(rIdx + 1, colIdx, rIdx + rowspan, colIdx + colspan - 1);
                    mergedCells.push({
                        s: { r: rIdx + 1, c: colIdx },
                        e: { r: rIdx + rowspan, c: colIdx + colspan - 1 }
                    });
                }

                const excelCell = worksheet.getCell(rIdx + 1, colIdx);
                const rawVal = cell.textContent ? cell.textContent.trim() : '';

                // Styling extractions (using inline style attributes directly to support hidden table)
                const bgColorAttr = cell.getAttribute("bgcolor") || cell.style.backgroundColor;
                const bgColorHex = cssColorToHex(bgColorAttr);
                
                const textColorAttr = cell.style.color;
                const textColorHex = cssColorToHex(textColorAttr) || 'FF000000';

                const isBold = cell.tagName === 'TH' || cell.style.fontWeight === 'bold';
                const fontSizeMatch = (cell.style.fontSize || '').match(/[\d\.]+/);
                const fontSize = fontSizeMatch ? parseFloat(fontSizeMatch[0]) : 10;

                // Alignments
                let horizAlign = cell.style.textAlign || 'center';
                if (horizAlign === 'start') horizAlign = 'center';
                if (horizAlign === 'end') horizAlign = 'center';

                let vertAlign = cell.style.verticalAlign || 'middle';

                // Formatting detection from custom mso-number-format
                const numberFormat = cell.style.msoNumberFormat || '';
                
                // Populate excelCell value and format
                if (numberFormat.includes('dd-mmm-yyyy') || numberFormat.includes('dd\\-mmm\\-yyyy')) {
                    // Check if valid YYYY-MM-DD
                    if (rawVal && /^\d{4}-\d{2}-\d{2}$/.test(rawVal)) {
                        excelCell.value = new Date(rawVal);
                    } else {
                        excelCell.value = rawVal;
                    }
                    excelCell.numFormat = 'dd-mmm-yyyy';
                } else if (numberFormat.includes('0\\.0%') || numberFormat.includes('0.0%')) {
                    const parsedFloat = parseFloat(rawVal);
                    if (!isNaN(parsedFloat)) {
                        excelCell.value = parsedFloat;
                    } else {
                        excelCell.value = rawVal;
                    }
                    excelCell.numFormat = '0.0%';
                } else if (numberFormat.includes('\\#\\,\\#\\#0') || numberFormat.includes('#,##0')) {
                    const cleanVal = rawVal.replace(/[^\d\.\-]/g, '');
                    const parsedNum = parseFloat(cleanVal);
                    if (rawVal && !isNaN(parsedNum)) {
                        excelCell.value = parsedNum;
                    } else {
                        excelCell.value = '';
                    }
                    excelCell.numFormat = '#,##0';
                } else {
                    // General number parsing if it looks like a clean integer/float
                    if (rawVal && /^\-?\d+(\.\d+)?$/.test(rawVal)) {
                        excelCell.value = parseFloat(rawVal);
                    } else {
                        excelCell.value = rawVal;
                    }
                }

                // Apply formatting styles
                excelCell.font = {
                    name: 'Calibri',
                    size: fontSize,
                    bold: isBold,
                    color: { argb: textColorHex }
                };

                if (bgColorHex) {
                    excelCell.fill = {
                        type: 'pattern',
                        pattern: 'solid',
                        fgColor: { argb: bgColorHex }
                    };
                }

                excelCell.alignment = {
                    horizontal: horizAlign || 'center',
                    vertical: vertAlign,
                    wrapText: true
                };

                // Add thin gray borders
                excelCell.border = {
                    top: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                    left: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                    bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                    right: { style: 'thin', color: { argb: 'FFCBD5E1' } }
                };

                colIdx += colspan;
            }
        });

        // Write workbook and download
        workbook.xlsx.writeBuffer().then(function (data) {
            const blob = new Blob([data], { type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" });
            const url = window.URL.createObjectURL(blob);
            const anchor = document.createElement("a");
            anchor.href = url;
            anchor.download = filename;
            anchor.click();
            window.URL.revokeObjectURL(url);
        });
    }
    window.exportAvailabilityReport = exportAvailabilityReport;
    window.exportCurrentTable = exportCurrentTable;
</script>

</x-erp-layout>








