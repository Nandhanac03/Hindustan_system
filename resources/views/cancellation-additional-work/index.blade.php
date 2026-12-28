@php
    $cancellationExportList = $cancellationCharges->map(function($charge) {
        $uDisplay = 'N/A';
        if ($charge->saleUnits && $charge->saleUnits->count() > 0) {
            $uDisplay = $charge->saleUnits->map(fn($su) => $su->unit ? $su->unit->formatted_name : '')->filter()->implode(', ');
        } elseif ($charge->unit) {
            $uDisplay = $charge->unit->formatted_name;
        }
        return [
            'id' => $charge->id,
            'project_id' => (string) ($charge->project_id ?? ''),
            'sale_number' => $charge->sale_number ?? 'N/A',
            'customer_name' => $charge->customer->name ?? ($charge->customer_name ?? 'N/A'),
            'unit_display' => $uDisplay,
            'updated_at' => $charge->updated_at ? $charge->updated_at->format('d/m/Y') : 'N/A',
            'cancellation_fee' => (float)($charge->cancellation_fee ?? 0),
            'cancellation_reason' => $charge->cancellation_reason ?? 'Customer Request',
            'status' => $charge->status ?? 'cancelled',
            'search_text' => strtolower(($charge->sale_number ?? '') . ' ' . ($charge->customer->name ?? $charge->customer_name ?? '') . ' ' . $uDisplay . ' ' . ($charge->cancellation_reason ?? '')),
        ];
    });

    $additionalExportList = $additionalWorks->map(function($work) {
        $uDisplay = 'N/A';
        if ($work->sale && $work->sale->saleUnits && $work->sale->saleUnits->count() > 0) {
            $uDisplay = $work->sale->saleUnits->map(fn($su) => $su->unit ? $su->unit->formatted_name : '')->filter()->implode(', ');
        } elseif ($work->sale && $work->sale->unit) {
            $uDisplay = $work->sale->unit->formatted_name;
        }
        return [
            'id' => $work->id,
            'project_id' => (string) ($work->sale?->project_id ?? ''),
            'sale_number' => $work->sale->sale_number ?? 'N/A',
            'customer_name' => $work->sale?->customer?->name ?? ($work->sale?->customer_name ?? 'N/A'),
            'unit_display' => $uDisplay,
            'description' => $work->description ?? 'N/A',
            'amount' => (float)($work->amount ?? 0),
            'created_at' => $work->created_at ? $work->created_at->format('d/m/Y') : 'N/A',
            'sale_status' => $work->sale->status ?? 'active',
            'search_text' => strtolower(($work->sale->sale_number ?? '') . ' ' . ($work->sale?->customer?->name ?? $work->sale?->customer_name ?? '') . ' ' . $uDisplay . ' ' . ($work->description ?? '')),
        ];
    });
@endphp

@php
    $activeProjForBanner = $projects->firstWhere('is_active', true) ?? $projects->first();
    $defaultProjectName = strtoupper($activeProjForBanner?->name ?? 'TABASCO HINDUSTAN INFRA DEVELOPERS PVT. LTD.');
@endphp

<style>
[x-cloak] { display: none !important; }
.modal-backdrop {
    background-color: rgba(15, 23, 42, 0.6) !important;
    backdrop-filter: blur(4px) !important;
    -webkit-backdrop-filter: blur(4px) !important;
}
</style>

<x-erp-layout title="Cancellation Charges & Additional Work" headerTitle="Cancellation Charges & Additional Work">
    <div class="max-w-[1800px] mx-auto space-y-6" x-data="{ 
        activeTab: 'cancellation', 
        search: '', 
        status: '',
        projectId: '{{ $defaultProjectId ?? '' }}',
        init() {
            this.$watch('search', () => { this.cancelPage = 1; this.workPage = 1; });
            this.$watch('status', () => { this.cancelPage = 1; this.workPage = 1; });
            this.$watch('projectId', () => { this.cancelPage = 1; this.workPage = 1; });
        },
        cancelPage: 1,
        cancelPerPage: 10,
        cancelPerPageOpen: false,
        workPage: 1,
        workPerPage: 10,
        workPerPageOpen: false,
        projectsList: {{ Js::from($projects->map(fn($p) => ['id' => (string)$p->id, 'name' => $p->name, 'is_active' => (bool)($p->is_active ?? false)])->values()) }},
        allCancellationData: {{ Js::from($cancellationExportList) }},
        allAdditionalData: {{ Js::from($additionalExportList) }},
        getSelectedProjectLabel() {
            if (!this.projectId) return 'All Projects';
            const found = (this.projectsList || []).find(p => String(p.id) === String(this.projectId));
            return found ? found.name : 'All Projects';
        },
        getSelectedProjectBannerName() {
            if (!this.projectId) return 'ALL PROJECTS';
            const found = (this.projectsList || []).find(p => String(p.id) === String(this.projectId));
            return found && found.name ? found.name.toUpperCase() : '{{ $defaultProjectName }}';
        },
        get filteredCancellationData() {
            const searchLower = (this.search || '').toLowerCase().trim();
            const statusLower = (this.status || '').toLowerCase().trim();
            return (this.allCancellationData || []).filter(item => {
                const matchesProject = !this.projectId || String(item.project_id ?? '') === String(this.projectId);
                const matchesSearch = !searchLower || (item.search_text && item.search_text.includes(searchLower));
                const matchesStatus = !statusLower || (item.status && item.status.toLowerCase() === statusLower);
                return matchesProject && matchesSearch && matchesStatus;
            });
        },
        get filteredAdditionalData() {
            const searchLower = (this.search || '').toLowerCase().trim();
            const statusLower = (this.status || '').toLowerCase().trim();
            return (this.allAdditionalData || []).filter(item => {
                const matchesProject = !this.projectId || String(item.project_id ?? '') === String(this.projectId);
                const matchesSearch = !searchLower || (item.search_text && item.search_text.includes(searchLower));
                const matchesStatus = !statusLower || (item.sale_status && item.sale_status.toLowerCase() === statusLower);
                return matchesProject && matchesSearch && matchesStatus;
            });
        },
        get totalCancellationCharges() {
            return this.filteredCancellationData.reduce((sum, item) => sum + (parseFloat(item.cancellation_fee) || 0), 0);
        },
        get totalAdditionalWork() {
            return this.filteredAdditionalData.reduce((sum, item) => sum + (parseFloat(item.amount) || 0), 0);
        },
        getEffectiveCancelPerPage() {
            if (this.cancelPerPage === 'all') {
                return Math.max(this.filteredCancellationData.length, 1);
            }
            return Number(this.cancelPerPage) || 10;
        },
        get cancelTotalPages() {
            return Math.ceil(this.filteredCancellationData.length / this.getEffectiveCancelPerPage()) || 1;
        },
        get paginatedCancellationData() {
            const per = this.getEffectiveCancelPerPage();
            const start = (this.cancelPage - 1) * per;
            return this.filteredCancellationData.slice(start, start + per);
        },
        getCancelPageNumbers() {
            const totalPages = this.cancelTotalPages;
            const current = this.cancelPage;
            const pages = [];
            if (totalPages <= 7) {
                for (let i = 1; i <= totalPages; i++) pages.push(i);
            } else {
                if (current <= 4) {
                    for (let i = 1; i <= 5; i++) pages.push(i);
                    pages.push('...');
                    pages.push(totalPages);
                } else if (current >= totalPages - 3) {
                    pages.push(1);
                    pages.push('...');
                    for (let i = totalPages - 4; i <= totalPages; i++) pages.push(i);
                } else {
                    pages.push(1);
                    pages.push('...');
                    for (let i = current - 1; i <= current + 1; i++) pages.push(i);
                    pages.push('...');
                    pages.push(totalPages);
                }
            }
            return pages;
        },
        getEffectiveWorkPerPage() {
            if (this.workPerPage === 'all') {
                return Math.max(this.filteredAdditionalData.length, 1);
            }
            return Number(this.workPerPage) || 10;
        },
        get workTotalPages() {
            return Math.ceil(this.filteredAdditionalData.length / this.getEffectiveWorkPerPage()) || 1;
        },
        get paginatedAdditionalData() {
            const per = this.getEffectiveWorkPerPage();
            const start = (this.workPage - 1) * per;
            return this.filteredAdditionalData.slice(start, start + per);
        },
        getWorkPageNumbers() {
            const totalPages = this.workTotalPages;
            const current = this.workPage;
            const pages = [];
            if (totalPages <= 7) {
                for (let i = 1; i <= totalPages; i++) pages.push(i);
            } else {
                if (current <= 4) {
                    for (let i = 1; i <= 5; i++) pages.push(i);
                    pages.push('...');
                    pages.push(totalPages);
                } else if (current >= totalPages - 3) {
                    pages.push(1);
                    pages.push('...');
                    for (let i = totalPages - 4; i <= totalPages; i++) pages.push(i);
                } else {
                    pages.push(1);
                    pages.push('...');
                    for (let i = current - 1; i <= current + 1; i++) pages.push(i);
                    pages.push('...');
                    pages.push(totalPages);
                }
            }
            return pages;
        },
        printReport() { window.print(); },
        exportPdf(type) {
            const tab = (type === 'additional_work' || this.activeTab === 'additional') ? 'additional' : 'cancellation';
            const params = new URLSearchParams();
            params.set('tab', tab);
            if (this.projectId) params.set('project_id', String(this.projectId));
            if (this.search && this.search.trim()) params.set('search', this.search.trim());
            if (this.status && this.status.trim()) params.set('status', this.status.trim());
            window.open('{{ route('cancellation-additional-work.export_pdf') }}?' + params.toString(), '_blank');
        },

        // Cancellation View Modal State
        selectedCancelSale: null,
        showCancelModal: false,
        cancelModalTab: 'dossier',
        openCancelModalById(id) {
            const el = document.getElementById('cancel-sale-data-' + id);
            if (el) {
                try {
                    this.selectedCancelSale = JSON.parse(el.textContent);
                    this.cancelModalTab = 'dossier';
                    this.showCancelModal = true;
                    document.body.style.overflow = 'hidden';
                } catch (e) {
                    console.error('Error parsing cancel sale data:', e);
                }
            }
        },
        closeCancelModal() {
            this.showCancelModal = false;
            this.selectedCancelSale = null;
            this.cancelModalTab = 'dossier';
            document.body.style.overflow = '';
        },

        // Additional Work View Modal State
        selectedWork: null,
        showWorkModal: false,
        openWorkModalById(id) {
            const el = document.getElementById('work-data-' + id);
            if (el) {
                try {
                    this.selectedWork = JSON.parse(el.textContent);
                    this.showWorkModal = true;
                    document.body.style.overflow = 'hidden';
                } catch (e) {
                    console.error('Error parsing work data:', e);
                }
            }
        },
        closeWorkModal() {
            this.showWorkModal = false;
            this.selectedWork = null;
            document.body.style.overflow = '';
        },

        fmtMoney(num) {
            if (num === null || num === undefined || isNaN(num)) return '₹0.00';
            return '₹' + Number(num).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        getCancelRefundStatus(sale) {
            if (!sale) return 'Pending';
            const refundAmount = Number(sale.refund_amount || 0);
            const refundPaid = Number(sale.refund_paid || 0);
            if (refundAmount <= 0) return 'Settled';
            if (refundPaid >= refundAmount) return 'Completed';
            if (refundPaid > 0) return 'Partially Paid';
            return 'Pending';
        },

        async exportExcel(type) {
            const isAdditional = (type === 'additional_work' || this.activeTab === 'additional');
            const workbook = new ExcelJS.Workbook();
            workbook.creator = 'TABASCO ERP';
            workbook.lastModifiedBy = 'TABASCO ERP';
            workbook.created = new Date();
            workbook.modified = new Date();

            const bannerProject = this.getSelectedProjectBannerName();

            if (isAdditional) {
                const filteredData = this.filteredAdditionalData;

                if (filteredData.length === 0) {
                    alert('No additional work records found to export.');
                    return;
                }

                buildAdditionalWorkWorksheet(
                    workbook,
                    'Additional Work',
                    bannerProject + ' - ADDITIONAL WORK',
                    filteredData
                );

                const buffer = await workbook.xlsx.writeBuffer();
                const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'Additional_Work_Report.xlsx';
                a.click();
                window.URL.revokeObjectURL(url);
            } else {
                const filteredData = this.filteredCancellationData;

                if (filteredData.length === 0) {
                    alert('No cancellation charges found to export.');
                    return;
                }

                buildCancellationWorksheet(
                    workbook,
                    'Cancellation Charges',
                    bannerProject + ' - CANCELLATION CHARGES',
                    filteredData
                );

                const buffer = await workbook.xlsx.writeBuffer();
                const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'Cancellation_Charges_Report.xlsx';
                a.click();
                window.URL.revokeObjectURL(url);
            }
        }
    }">
        <script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>

        <script>
        function buildCancellationWorksheet(workbook, sheetName, bannerTitle, dataList) {
            if (!dataList || dataList.length === 0) return;

            const safeSheetName = (sheetName || 'Cancellation Charges').replace(/[\\/?*:[\]]/g, '').trim().substring(0, 31);
            const worksheet = workbook.addWorksheet(safeSheetName, {
                views: [{ showGridLines: true }]
            });

            worksheet.columns = [
                { header: 'SL NO', key: 'sl_no', width: 10 },
                { header: 'SALE BOOKING NO.', key: 'sale_no', width: 26 },
                { header: 'CUSTOMER NAME', key: 'customer', width: 28 },
                { header: 'UNIT PROPERTY', key: 'unit', width: 45 },
                { header: 'CANCELLATION DATE', key: 'date', width: 22 },
                { header: 'CANCELLATION FEE (₹)', key: 'fee', width: 24 },
                { header: 'REASON', key: 'reason', width: 34 },
                { header: 'STATUS', key: 'status', width: 18 }
            ];

            // 1. Top Title Banner Row (Row 1) - Dark Emerald #0B3B2E
            worksheet.spliceRows(1, 0, []);
            worksheet.mergeCells('A1:H1');
            const titleCell = worksheet.getCell('A1');
            titleCell.value = bannerTitle;
            titleCell.font = { name: 'Calibri', size: 14, bold: true, color: { argb: 'FFFFFFFF' } };
            titleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
            titleCell.alignment = { horizontal: 'center', vertical: 'middle' };
            worksheet.getRow(1).height = 36;

            ['A1','B1','C1','D1','E1','F1','G1','H1'].forEach(cellCoord => {
                worksheet.getCell(cellCoord).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
            });

            // 2. Table Header Row (Row 2) - Brand Gold #A38C29
            const headerRow = worksheet.getRow(2);
            headerRow.height = 30;
            headerRow.values = [
                'SL NO',
                'SALE BOOKING NO.',
                'CUSTOMER NAME',
                'UNIT PROPERTY',
                'CANCELLATION DATE',
                'CANCELLATION FEE (₹)',
                'REASON',
                'STATUS'
            ];

            for (let col = 1; col <= 8; col++) {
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

            // 3. Data Rows
            let currentRowIdx = 3;
            let totalFee = 0;

            dataList.forEach((item, idx) => {
                const row = worksheet.getRow(currentRowIdx);
                const feeVal = parseFloat(item.cancellation_fee || 0);
                totalFee += isNaN(feeVal) ? 0 : feeVal;

                const rawStatus = (item.status || 'cancelled').toLowerCase();
                const statusDisplay = rawStatus.toUpperCase();

                row.values = [
                    idx + 1,
                    item.sale_number || 'N/A',
                    item.customer_name || 'N/A',
                    item.unit_display || 'N/A',
                    item.updated_at || 'N/A',
                    feeVal,
                    item.cancellation_reason || 'Customer Request',
                    statusDisplay
                ];

                row.height = 26;
                const isLastRow = idx === dataList.length - 1;

                for (let col = 1; col <= 8; col++) {
                    const cell = row.getCell(col);
                    cell.font = { name: 'Calibri', size: 10, color: { argb: 'FF1E293B' } };
                    cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                    cell.border = {
                        top: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                        bottom: { style: isLastRow ? 'medium' : 'thin', color: isLastRow ? { argb: 'FFA38C29' } : { argb: 'FFE2E8F0' } },
                        left: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                        right: { style: 'thin', color: { argb: 'FFE2E8F0' } }
                    };

                    if (idx % 2 === 1) {
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFBFBFA' } };
                    }

                    if (col === 1) {
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF64748B' } };
                    }
                    if (col === 2) {
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF0F172A' } };
                    }
                    if (col === 6) {
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FFA38C29' } };
                        cell.numFormat = '₹#,##0.00';
                    }
                    if (col === 8) {
                        if (rawStatus === 'cancelled') {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFEE2E2' } };
                            cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FFBE123C' } };
                        } else if (rawStatus === 'active') {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFDCFCE7' } };
                            cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FF047857' } };
                        } else {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE0E7FF' } };
                            cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FF4338CA' } };
                        }
                    }
                }
                currentRowIdx++;
            });

            // 4. Bottom Footer Banner Row (Row N+1) - Dark Emerald #0B3B2E (ALL CAPITAL LETTERS)
            const footerRowIdx = currentRowIdx;
            worksheet.mergeCells(`A${footerRowIdx}:H${footerRowIdx}`);
            const footCell = worksheet.getCell(`A${footerRowIdx}`);
            footCell.value = `TOTAL CANCELLED BOOKINGS: ${dataList.length}   -   TOTAL CANCELLATION FEES: ₹${totalFee.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
            footCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
            footCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
            footCell.alignment = { horizontal: 'center', vertical: 'middle' };
            worksheet.getRow(footerRowIdx).height = 36;

            ['A','B','C','D','E','F','G','H'].forEach(c => {
                worksheet.getCell(`${c}${footerRowIdx}`).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
            });
        }

        function buildAdditionalWorkWorksheet(workbook, sheetName, bannerTitle, dataList) {
            if (!dataList || dataList.length === 0) return;

            const safeSheetName = (sheetName || 'Additional Work').replace(/[\\/?*:[\]]/g, '').trim().substring(0, 31);
            const worksheet = workbook.addWorksheet(safeSheetName, {
                views: [{ showGridLines: true }]
            });

            worksheet.columns = [
                { header: 'SL NO', key: 'sl_no', width: 10 },
                { header: 'SALE BOOKING NO.', key: 'sale_no', width: 26 },
                { header: 'CUSTOMER NAME', key: 'customer', width: 28 },
                { header: 'UNIT NO.', key: 'unit', width: 45 },
                { header: 'WORK DESCRIPTION', key: 'description', width: 38 },
                { header: 'AMOUNT (₹)', key: 'amount', width: 24 },
                { header: 'WORK DATE', key: 'date', width: 22 },
                { header: 'STATUS', key: 'status', width: 18 }
            ];

            // 1. Top Title Banner Row (Row 1) - Dark Emerald #0B3B2E
            worksheet.spliceRows(1, 0, []);
            worksheet.mergeCells('A1:H1');
            const titleCell = worksheet.getCell('A1');
            titleCell.value = bannerTitle;
            titleCell.font = { name: 'Calibri', size: 14, bold: true, color: { argb: 'FFFFFFFF' } };
            titleCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
            titleCell.alignment = { horizontal: 'center', vertical: 'middle' };
            worksheet.getRow(1).height = 36;

            ['A1','B1','C1','D1','E1','F1','G1','H1'].forEach(cellCoord => {
                worksheet.getCell(cellCoord).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
            });

            // 2. Table Header Row (Row 2) - Brand Gold #A38C29
            const headerRow = worksheet.getRow(2);
            headerRow.height = 30;
            headerRow.values = [
                'SL NO',
                'SALE BOOKING NO.',
                'CUSTOMER NAME',
                'UNIT NO.',
                'WORK DESCRIPTION',
                'AMOUNT (₹)',
                'WORK DATE',
                'STATUS'
            ];

            for (let col = 1; col <= 8; col++) {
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

            // 3. Data Rows
            let currentRowIdx = 3;
            let totalAmount = 0;

            dataList.forEach((item, idx) => {
                const row = worksheet.getRow(currentRowIdx);
                const amountVal = parseFloat(item.amount || 0);
                totalAmount += isNaN(amountVal) ? 0 : amountVal;

                const rawStatus = (item.sale_status || 'active').toLowerCase();
                const statusDisplay = rawStatus.toUpperCase();

                row.values = [
                    idx + 1,
                    item.sale_number || 'N/A',
                    item.customer_name || 'N/A',
                    item.unit_display || 'N/A',
                    item.description || 'N/A',
                    amountVal,
                    item.created_at || 'N/A',
                    statusDisplay
                ];

                row.height = 26;
                const isLastRow = idx === dataList.length - 1;

                for (let col = 1; col <= 8; col++) {
                    const cell = row.getCell(col);
                    cell.font = { name: 'Calibri', size: 10, color: { argb: 'FF1E293B' } };
                    cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true };

                    cell.border = {
                        top: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                        bottom: { style: isLastRow ? 'medium' : 'thin', color: isLastRow ? { argb: 'FFA38C29' } : { argb: 'FFE2E8F0' } },
                        left: { style: 'thin', color: { argb: 'FFE2E8F0' } },
                        right: { style: 'thin', color: { argb: 'FFE2E8F0' } }
                    };

                    if (idx % 2 === 1) {
                        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFBFBFA' } };
                    }

                    if (col === 1) {
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF64748B' } };
                    }
                    if (col === 2) {
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF0F172A' } };
                    }
                    if (col === 6) {
                        cell.font = { name: 'Calibri', size: 10, bold: true, color: { argb: 'FF047857' } };
                        cell.numFormat = '₹#,##0.00';
                    }
                    if (col === 8) {
                        if (rawStatus === 'cancelled') {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFEE2E2' } };
                            cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FFBE123C' } };
                        } else if (rawStatus === 'active') {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFDCFCE7' } };
                            cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FF047857' } };
                        } else {
                            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFE0E7FF' } };
                            cell.font = { name: 'Calibri', size: 9.5, bold: true, color: { argb: 'FF4338CA' } };
                        }
                    }
                }
                currentRowIdx++;
            });

            // 4. Bottom Footer Banner Row (Row N+1) - Dark Emerald #0B3B2E (ALL CAPITAL LETTERS)
            const footerRowIdx = currentRowIdx;
            worksheet.mergeCells(`A${footerRowIdx}:H${footerRowIdx}`);
            const footCell = worksheet.getCell(`A${footerRowIdx}`);
            footCell.value = `TOTAL WORK ORDERS: ${dataList.length}   -   TOTAL ADDITIONAL WORK AMOUNT: ₹${totalAmount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
            footCell.font = { name: 'Calibri', size: 13, bold: true, color: { argb: 'FFFFFFFF' } };
            footCell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
            footCell.alignment = { horizontal: 'center', vertical: 'middle' };
            worksheet.getRow(footerRowIdx).height = 36;

            ['A','B','C','D','E','F','G','H'].forEach(c => {
                worksheet.getCell(`${c}${footerRowIdx}`).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF0B3B2E' } };
            });
        }
        </script>
        
        {{-- Header & Breadcrumb (Treasury Style) --}}
        <div class="flex items-center justify-between mb-4">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Cancellation Charges & Additional Work</h1>
                <p class="text-xs text-slate-500 mt-1">Home / Sales & Property / Cancellation & Additional Work</p>
            </div>
        </div>

        {{-- Summary Cards (Treasury Style) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Card 1: Total Cancellation Charges --}}
            <div class="bg-white border-y border-r border-l-4 border-l-[#a38c29] border-slate-200 rounded-xl p-5 shadow-sm relative flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(163,140,41,0.2)] hover:border-r-[#a38c29]/20 hover:border-y-[#a38c29]/20">
                <div class="flex justify-between items-start mb-4 relative z-10">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-full bg-[#a38c29]/10 flex items-center justify-center text-[#a38c29] transition-all duration-300 group-hover:bg-[#a38c29] group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-600">Total Cancellation Charges</span>
                    </div>
                    <!-- <span class="px-2 py-0.5 rounded border border-slate-200 text-[9px] font-bold text-slate-400 uppercase tracking-widest bg-slate-50">Collected</span> -->
                </div>
                <div class="relative z-10">
                    <h3 class="text-2xl font-black text-slate-900 tracking-tight inline-block cursor-help transition-colors duration-300 group-hover:text-[#a38c29]" :data-amt-words="totalCancellationCharges" x-text="fmtMoney(totalCancellationCharges)">₹{{ number_format($cancellationCharges->sum('cancellation_fee'), 2) }}</h3>
                    <p class="text-[10px] font-bold text-slate-400 mt-1">Total Accumulated</p>
                </div>
            </div>
            
            {{-- Card 2: Total Additional Work --}}
            <div class="bg-white border-y border-r border-l-4 border-l-emerald-500 border-slate-200 rounded-xl p-5 shadow-sm relative flex flex-col justify-between group transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_10px_40px_-10px_rgba(16,185,129,0.2)] hover:border-r-emerald-500/20 hover:border-y-emerald-500/20">
                <div class="flex justify-between items-start mb-4 relative z-10">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 transition-all duration-300 group-hover:bg-emerald-500 group-hover:text-white group-hover:shadow-md group-hover:scale-110">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-600">Total Additional Work</span>
                    </div>
                    <!-- <span class="px-2 py-0.5 rounded border border-slate-200 text-[9px] font-bold text-slate-400 uppercase tracking-widest bg-slate-50">Completed</span> -->
                </div>
                <div class="relative z-10">
                    <h3 class="text-2xl font-black text-slate-900 tracking-tight inline-block cursor-help transition-colors duration-300 group-hover:text-emerald-600" :data-amt-words="totalAdditionalWork" x-text="fmtMoney(totalAdditionalWork)">₹{{ number_format($additionalWorks->sum('amount'), 2) }}</h3>
                    <p class="text-[10px] font-bold text-slate-400 mt-1">Total Accumulated</p>
                </div>
            </div>
        </div>

        {{-- Ultra-Clean Modern Light Search & Filter Panel (Zero-Reload Reactive) --}}
        <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-sm transition-all mb-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 w-full">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
                    {{-- Search Input --}}
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[#a38c29]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                        <input type="text" placeholder="Search Customer / Unit / Sale No..." 
                               x-model="search"
                               class="w-full erp-search-input placeholder-slate-400">
                        
                        {{-- Clear Button --}}
                        <div class="absolute inset-y-0 right-0 pr-2 flex items-center">
                            <button type="button" x-show="search" @click="search = ''"
                                    class="p-1 rounded-md bg-slate-200/70 hover:bg-rose-500 hover:text-white text-slate-600 transition cursor-pointer" title="Clear Search">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- Project Filter (Custom Gold Popover, Active Project Default) --}}
                    <div class="relative" x-data="{ projectOpen: false }" @click.outside="projectOpen = false">
                        <div @click="projectOpen = !projectOpen"
                             class="erp-dropdown-trigger"
                             :class="projectOpen ? 'active' : ''">
                            <div class="flex items-center gap-2 truncate flex-1 min-w-0">
                                <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                                <span class="truncate font-extrabold text-slate-800" x-text="getSelectedProjectLabel()"></span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0 ml-2">
                                <template x-if="projectId">
                                    <span @click.stop="projectId = ''; projectOpen = false;" class="p-0.5 text-slate-400 hover:text-rose-600 rounded-full hover:bg-slate-100 transition cursor-pointer" title="Clear Project">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </span>
                                </template>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="projectOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </div>
                        </div>

                        {{-- Project Popover Menu --}}
                        <div x-show="projectOpen" x-transition
                             class="erp-dropdown-popover"
                             style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                                <div @click="projectId = ''; projectOpen = false;"
                                     class="erp-dropdown-option"
                                     :class="!projectId ? 'selected-all' : ''">
                                    <span>All Projects</span>
                                </div>
                                <template x-for="proj in projectsList" :key="proj.id">
                                    <div @click="projectId = proj.id; projectOpen = false;"
                                         class="erp-dropdown-option"
                                         :class="String(projectId) === String(proj.id) ? 'selected' : ''">
                                        <span x-text="proj.name" class="truncate"></span>
                                        <span x-show="proj.is_active" class="text-[10px] text-emerald-600 font-bold shrink-0 ml-2">Active</span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Status Filter (Custom Gold Popover) --}}
                    <div class="relative" x-data="{ statusOpen: false }" @click.outside="statusOpen = false">
                        <div @click="statusOpen = !statusOpen"
                             class="erp-dropdown-trigger"
                             :class="statusOpen ? 'active' : ''">
                            <div class="flex items-center gap-2 truncate">
                                <svg class="w-4 h-4 shrink-0 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h7"/>
                                </svg>
                                <span class="truncate font-extrabold text-slate-800"
                                      x-text="status ? (status.charAt(0).toUpperCase() + status.slice(1)) : 'All Statuses'">
                                </span>
                            </div>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-[#a38c29]" :class="statusOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>

                        {{-- Status Popover Menu --}}
                        <div x-show="statusOpen" x-transition
                             class="erp-dropdown-popover"
                             style="display: none;">
                            <div class="overflow-y-auto divide-y divide-slate-100 max-h-52">
                                <div @click="status = ''; statusOpen = false;"
                                     class="erp-dropdown-option"
                                     :class="!status ? 'selected-all' : ''">
                                    <span>All Statuses</span>
                                </div>
                                <div @click="status = 'active'; statusOpen = false;"
                                     class="erp-dropdown-option"
                                     :class="status === 'active' ? 'selected' : ''">
                                    <span>Active</span>
                                </div>
                                <div @click="status = 'cancelled'; statusOpen = false;"
                                     class="erp-dropdown-option"
                                     :class="status === 'cancelled' ? 'selected' : ''">
                                    <span>Cancelled</span>
                                </div>
                                <div @click="status = 'completed'; statusOpen = false;"
                                     class="erp-dropdown-option"
                                     :class="status === 'completed' ? 'selected' : ''">
                                    <span>Completed</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                {{-- Reset Filters Button --}}
                <button type="button" @click="search = ''; status = ''; projectId = '{{ $defaultProjectId ?? '' }}';"
                        class="inline-flex items-center justify-center gap-2 rounded-xl theme-btn px-5 h-[38px] text-xs font-extrabold uppercase tracking-wider group active:scale-95 cursor-pointer">
                    <svg class="h-3.5 w-3.5 text-white transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>RESET FILTERS</span>
                </button>
            </div>
        </div>

        {{-- Premium Segmented Navigation Tabs & Action Bar (Under Filter) --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3.5 mb-4">
            <div class="bg-white p-1.5 rounded-2xl border border-slate-200/90 shadow-sm inline-flex items-center gap-1.5 max-w-full overflow-x-auto">
                {{-- Tab 1: Cancellation Charges --}}
                <button type="button" @click="activeTab = 'cancellation'" 
                        class="px-5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider transition-all duration-300 flex items-center gap-2.5 cursor-pointer relative group active:scale-95"
                        :class="activeTab === 'cancellation' 
                            ? 'bg-gradient-to-r from-[#a38c29] to-[#8a7522] text-white shadow-md shadow-[#a38c29]/25' 
                            : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80'">
                    <div class="w-5 h-5 rounded-lg flex items-center justify-center transition-colors"
                         :class="activeTab === 'cancellation' ? 'bg-white/20 text-white' : 'bg-slate-200/60 text-slate-500 group-hover:bg-[#a38c29]/10 group-hover:text-[#a38c29]'">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <span>Cancellation Charges</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider transition-colors"
                          :class="activeTab === 'cancellation' ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-[#a38c29]/15 group-hover:text-[#a38c29]'"
                          x-text="filteredCancellationData.length">
                        {{ count($cancellationCharges) }}
                    </span>
                </button>

                {{-- Tab 2: Additional Work --}}
                <button type="button" @click="activeTab = 'additional'" 
                        class="px-5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider transition-all duration-300 flex items-center gap-2.5 cursor-pointer relative group active:scale-95"
                        :class="activeTab === 'additional' 
                            ? 'bg-gradient-to-r from-[#a38c29] to-[#8a7522] text-white shadow-md shadow-[#a38c29]/25' 
                            : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80'">
                    <div class="w-5 h-5 rounded-lg flex items-center justify-center transition-colors"
                         :class="activeTab === 'additional' ? 'bg-white/20 text-white' : 'bg-slate-200/60 text-slate-500 group-hover:bg-[#a38c29]/10 group-hover:text-[#a38c29]'">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    </div>
                    <span>Additional Work</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider transition-colors"
                          :class="activeTab === 'additional' ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-[#a38c29]/15 group-hover:text-[#a38c29]'"
                          x-text="filteredAdditionalData.length">
                        {{ count($additionalWorks) }}
                    </span>
                </button>
            </div>

            {{-- Export Excel & Export PDF Buttons (Same row as tabs) --}}
            <div class="flex items-center gap-2.5 shrink-0">
                <button type="button" 
                        @click="exportExcel(activeTab === 'additional' ? 'additional_work' : 'cancellation_charges')"
                        class="h-[42px] px-5 py-2 bg-emerald-600 hover:bg-emerald-700 active:scale-98 text-white text-xs font-black rounded-xl transition shadow hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer group">
                    <svg class="w-4 h-4 text-white shrink-0 group-hover:translate-y-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Export Excel</span>
                </button>
                <button type="button" 
                        @click="exportPdf(activeTab === 'additional' ? 'additional_work' : 'cancellation_charges')"
                        class="h-[42px] px-5 py-2 bg-rose-600 hover:bg-rose-700 active:scale-98 text-white text-xs font-black rounded-xl transition shadow hover:shadow-md flex items-center gap-2 uppercase tracking-wider cursor-pointer">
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

        {{-- Main Content Area --}}
        
        {{-- Hidden Modal JSON Payloads (always mounted across pagination pages) --}}
        <div class="hidden" style="display: none;">
            @foreach($cancellationCharges as $charge)
                @php
                    $chargeUnitDisplay = 'N/A';
                    if ($charge->saleUnits && $charge->saleUnits->count() > 0) {
                        $chargeUnitDisplay = $charge->saleUnits->map(function($su) {
                            return $su->unit ? $su->unit->formatted_name : '';
                        })->filter()->implode(', ');
                    } elseif ($charge->unit) {
                        $chargeUnitDisplay = $charge->unit->formatted_name;
                    }
                    $cCustomerName = $charge->customer->name ?? $charge->customer_name ?? '';
                    $chargeModalPayload = [
                        'id' => $charge->id,
                        'sale_number' => $charge->sale_number ?? 'N/A',
                        'customer_name' => $cCustomerName ?: 'N/A',
                        'customer_phone' => $charge->customer->phone ?? '—',
                        'customer_email' => $charge->customer->email ?? '—',
                        'customer_address' => $charge->customer->address ?? '—',
                        'unit_display' => $chargeUnitDisplay,
                        'project_name' => $charge->project?->name ?? '—',
                        'cancellation_date' => $charge->updated_at ? $charge->updated_at->format('d/m/Y') : 'N/A',
                        'cancellation_fee' => (float)($charge->cancellation_fee ?? 0),
                        'cancellation_reason' => $charge->cancellation_reason ?: 'Customer Request',
                        'status' => $charge->status ?? 'cancelled',
                        'notes' => $charge->notes ?: ($charge->remarks ?: 'No additional notes provided.'),
                    ];
                @endphp
                <script type="application/json" id="cancel-sale-data-{{ $charge->id }}">
                    {!! json_encode($chargeModalPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}
                </script>
            @endforeach

            @foreach($additionalWorks as $work)
                @php
                    $workUnitDisplay = 'N/A';
                    if ($work->sale && $work->sale->saleUnits && $work->sale->saleUnits->count() > 0) {
                        $workUnitDisplay = $work->sale->saleUnits->map(function($su) {
                            return $su->unit ? $su->unit->formatted_name : '';
                        })->filter()->implode(', ');
                    } elseif ($work->sale && $work->sale->unit) {
                        $workUnitDisplay = $work->sale->unit->formatted_name;
                    }
                    $workModalPayload = [
                        'id' => $work->id,
                        'description' => $work->description ?? '—',
                        'amount' => (float)($work->amount ?? 0),
                        'gst_type' => $work->gst_type ?? 'None',
                        'gst_percentage' => (float)($work->gst_percentage ?? 0),
                        'gst_amount' => (float)($work->gst_amount ?? 0),
                        'line_total' => (float)($work->line_total ?? $work->amount ?? 0),
                        'date' => $work->created_at ? $work->created_at->format('d M Y, h:i A') : '—',
                        'sale_number' => $work->sale?->sale_number ?? '—',
                        'sale_status' => $work->sale?->status ?? 'active',
                        'customer' => [
                            'name' => $work->sale?->customer?->name ?? ($work->sale?->customer_name ?? '—'),
                            'phone' => $work->sale?->customer?->phone ?? '—',
                            'email' => $work->sale?->customer?->email ?? '—',
                            'address' => $work->sale?->customer?->address ?? '—',
                        ],
                        'project' => [
                            'name' => $work->sale?->project?->name ?? '—',
                        ],
                        'unit_display' => $workUnitDisplay,
                    ];
                @endphp
                <script type="application/json" id="work-data-{{ $work->id }}">
                    {!! json_encode($workModalPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}
                </script>
            @endforeach
        </div>

        {{-- Cancellation Charges Table --}}
        <div x-show="activeTab === 'cancellation'" class="bg-white rounded-xl shadow-sm border border-slate-200">
            <div class="px-5 py-4 border-b border-slate-100 rounded-t-xl flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-900 flex items-center gap-2">
                        <div class="w-1 h-4 bg-[#a38c29] rounded-full"></div>
                        Cancellation Charges Directory
                    </h3>
                    <p class="text-[10px] font-bold text-slate-500 mt-1 pl-3">Directory of all cancellation charges for cancelled sales.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-center text-sm text-slate-600">
                    <thead class="erp-table-header text-[10px] font-black text-white uppercase tracking-wider">
                        <tr class="erp-table-header">
                            <th class="px-5 py-3 w-16 text-center">#</th>
                            <th class="px-5 py-3 text-center">Sale Booking No.</th>
                            <th class="px-5 py-3 text-center">Customer Name</th>
                            <th class="px-5 py-3 text-center">Unit</th>
                            <th class="px-5 py-3 text-center">Cancellation Date</th>
                            <th class="px-5 py-3 text-center">Cancellation Fee (₹)</th>
                            <th class="px-5 py-3 text-center">Reason</th>
                            <th class="px-5 py-3 text-center w-28">Status</th>
                            <th class="px-5 py-3 text-center w-24">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(item, idx) in paginatedCancellationData" :key="item.id">
                            <tr class="hover:bg-slate-50 transition group" :data-status="(item.status || '').toLowerCase()">
                                <td class="px-5 py-3 text-center text-xs font-bold text-slate-400" x-text="(cancelPage - 1) * getEffectiveCancelPerPage() + idx + 1"></td>
                                <td class="px-5 py-3 text-center text-xs font-black text-slate-800 uppercase tracking-wide">
                                    <button type="button" @click.stop="openCancelModalById(item.id)" 
                                            class="text-rose-700 hover:text-[#a38c29] hover:underline transition-colors inline-flex items-center gap-1 cursor-pointer font-black"
                                            title="View full cancellation details">
                                        <span x-text="item.sale_number || 'N/A'"></span>
                                        <svg class="w-3 h-3 opacity-40 group-hover:opacity-100 text-[#a38c29] transition-opacity" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </button>
                                </td>
                                <td class="px-5 py-3 text-center text-xs font-bold text-slate-500" x-text="item.customer_name || 'N/A'"></td>
                                <td class="px-5 py-3 text-center text-xs font-bold text-slate-500" x-text="item.unit_display || 'N/A'"></td>
                                <td class="px-5 py-3 text-center text-xs font-bold text-slate-500" x-text="item.updated_at || 'N/A'"></td>
                                <td class="px-5 py-3 text-center text-xs font-black text-[#a38c29]">
                                    <span class="inline-block cursor-help" :data-amt-words="item.cancellation_fee" x-text="fmtMoney(item.cancellation_fee)"></span>
                                </td>
                                <td class="px-5 py-3 text-center text-xs font-bold text-slate-500" x-text="item.cancellation_reason || 'Customer Request'"></td>
                                <td class="px-5 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wide inline-block border"
                                          :class="item.status === 'cancelled'
                                              ? 'bg-rose-50 text-rose-700 border-rose-100'
                                              : (item.status === 'active'
                                                  ? 'bg-emerald-50 text-emerald-700 border-emerald-100'
                                                  : 'bg-blue-50 text-blue-700 border-blue-100')"
                                          x-text="item.status || 'N/A'"></span>
                                </td>
                                <td class="px-5 py-3 text-center whitespace-nowrap">
                                    <button type="button" @click.stop="openCancelModalById(item.id)"
                                            class="w-7 h-7 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29] text-[#a38c29] hover:text-white transition-all inline-flex items-center justify-center shadow-2xs cursor-pointer"
                                            title="View Cancellation Details">
                                        <svg class="w-3.5 h-3.5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="filteredCancellationData.length === 0" style="display: none;">
                            <td colspan="9" class="px-5 py-12 text-center">
                                <div class="text-xs font-bold text-slate-400 uppercase tracking-widest">No cancellation charges found</div>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot x-show="filteredCancellationData.length > 0" style="display: none;">
                        <tr class="bg-slate-100/90 font-black text-slate-900 border-t-2 border-[#a38c29]">
                            <td colspan="5" class="px-5 py-3.5 text-right text-[11px] font-black text-slate-700 uppercase tracking-wider border-r border-slate-200/40">
                                Grand Totals:
                            </td>
                            <td class="px-5 py-3.5 text-center text-xs font-black text-[#a38c29] border-r border-slate-200/40">
                                <span x-text="fmtMoney(totalCancellationCharges)"></span>
                            </td>
                            <td colspan="3" class="px-5 py-3.5"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            {{-- Treasury-style Pagination Controls --}}
            <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 rounded-b-xl flex flex-col sm:flex-row items-center justify-between gap-4">
                {{-- Left: Entry Summary Badge --}}
                <div class="inline-flex items-center px-3 py-1.5 rounded-full bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-600">
                    Showing <span class="mx-1 font-extrabold text-slate-900 tabular-nums" x-text="filteredCancellationData.length > 0 ? ((cancelPage - 1) * getEffectiveCancelPerPage() + 1) : 0"></span> – <span class="mx-1 font-extrabold text-slate-900 tabular-nums" x-text="Math.min(cancelPage * getEffectiveCancelPerPage(), filteredCancellationData.length)"></span> of <span class="mx-1 font-extrabold text-slate-900 tabular-nums" x-text="filteredCancellationData.length"></span> entries
                </div>

                {{-- Right: Rows Selector + Page Buttons --}}
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-2 relative" @click.away="cancelPerPageOpen = false">
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Rows</span>
                        <button type="button"
                                @click="cancelPerPageOpen = !cancelPerPageOpen"
                                class="h-8 px-3 bg-white border border-slate-200/90 hover:border-[#a38c29]/60 rounded-lg text-[11px] font-extrabold text-slate-700 inline-flex items-center gap-2 shadow-2xs transition-all cursor-pointer">
                            <span class="tabular-nums" x-text="cancelPerPage === 'all' ? 'All' : cancelPerPage"></span>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="cancelPerPageOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div x-show="cancelPerPageOpen"
                             style="display: none; bottom: calc(100% + 8px); right: 0;"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                             class="absolute w-36 bg-white rounded-xl border border-slate-200/90 shadow-xl py-1.5 z-50">
                            <div class="px-3 py-1 text-[9px] font-black uppercase tracking-wider text-slate-400 border-b border-slate-100 mb-1">Rows / Page</div>
                            <template x-for="opt in [
                                { value: 10, label: '10 rows' },
                                { value: 25, label: '25 rows' },
                                { value: 50, label: '50 rows' },
                                { value: 100, label: '100 rows' },
                                { value: 250, label: '250 rows' },
                                { value: 'all', label: 'All rows' }
                            ]" :key="opt.value">
                                <button type="button"
                                        @click="cancelPerPage = opt.value; cancelPage = 1; cancelPerPageOpen = false;"
                                        class="w-full px-3 py-1.5 text-left text-[11px] flex items-center justify-between transition-colors cursor-pointer"
                                        :class="String(cancelPerPage) === String(opt.value) ? 'bg-amber-50/90 text-[#a38c29] font-black' : 'text-slate-600 font-semibold hover:bg-slate-50'">
                                    <span x-text="opt.label"></span>
                                    <svg x-show="String(cancelPerPage) === String(opt.value)" class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="inline-flex items-center p-1 bg-white border border-slate-200/90 rounded-xl shadow-2xs gap-0.5">
                        <button type="button"
                                @click="if(cancelPage > 1) cancelPage--"
                                :disabled="cancelPage <= 1"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold transition-all inline-flex items-center gap-1"
                                :class="cancelPage <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 cursor-pointer'">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                            </svg>
                            <span>Prev</span>
                        </button>
                        <div class="inline-flex items-center gap-0.5 px-1 border-x border-slate-100">
                            <template x-for="(p, idx) in getCancelPageNumbers()" :key="idx">
                                <template x-if="p === '...'">
                                    <span class="w-7 h-7 inline-flex items-center justify-center text-[11px] font-bold text-slate-400">...</span>
                                </template>
                                <template x-if="p !== '...'">
                                    <button type="button"
                                            @click="cancelPage = p"
                                            class="min-w-[28px] h-7 px-2 rounded-lg text-[11px] font-extrabold tabular-nums transition-all cursor-pointer"
                                            :class="cancelPage === p ? 'bg-gradient-to-br from-[#a38c29] to-[#8a751f] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                                            x-text="p"></button>
                                </template>
                            </template>
                        </div>
                        <button type="button"
                                @click="if(cancelPage < cancelTotalPages) cancelPage++"
                                :disabled="cancelPage >= cancelTotalPages"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold transition-all inline-flex items-center gap-1"
                                :class="cancelPage >= cancelTotalPages ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 cursor-pointer'">
                            <span>Next</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Additional Work Table --}}
        <div x-show="activeTab === 'additional'" style="display:none;" class="bg-white rounded-xl shadow-sm border border-slate-200">
            <div class="px-5 py-4 border-b border-slate-100 rounded-t-xl flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-900 flex items-center gap-2">
                        <div class="w-1 h-4 bg-[#a38c29] rounded-full"></div>
                        Additional Work Directory
                    </h3>
                    <p class="text-[10px] font-bold text-slate-500 mt-1 pl-3">Directory of all additional work associated with sales.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-center text-sm text-slate-600">
                    <thead class="erp-table-header text-[10px] font-black text-white uppercase tracking-wider">
                        <tr class="erp-table-header">
                            <th class="px-5 py-3 w-16 text-center">#</th>
                            <th class="px-5 py-3 text-center">Sale Booking No.</th>
                            <th class="px-5 py-3 text-center">Customer Name</th>
                            <th class="px-5 py-3 text-center">Unit No.</th>
                            <th class="px-5 py-3 text-center">Work Description</th>
                            <th class="px-5 py-3 text-center">Amount (₹)</th>
                            <th class="px-5 py-3 text-center">Work Date</th>
                            <th class="px-5 py-3 text-center w-28">Status</th>
                            <th class="px-5 py-3 text-center w-24">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(item, idx) in paginatedAdditionalData" :key="item.id">
                            <tr class="hover:bg-slate-50 transition group" :data-status="(item.sale_status || '').toLowerCase()">
                                <td class="px-5 py-3 text-center text-xs font-bold text-slate-400" x-text="(workPage - 1) * getEffectiveWorkPerPage() + idx + 1"></td>
                                <td class="px-5 py-3 text-center text-xs font-black text-slate-800 uppercase tracking-wide">
                                    <button type="button" @click.stop="openWorkModalById(item.id)" 
                                            class="text-slate-800 hover:text-[#a38c29] hover:underline transition-colors inline-flex items-center gap-1 cursor-pointer font-black"
                                            title="View work order details">
                                        <span x-text="item.sale_number || 'N/A'"></span>
                                        <svg class="w-3 h-3 opacity-40 group-hover:opacity-100 text-[#a38c29] transition-opacity" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </button>
                                </td>
                                <td class="px-5 py-3 text-center text-xs font-bold text-slate-500" x-text="item.customer_name || 'N/A'"></td>
                                <td class="px-5 py-3 text-center text-xs font-bold text-slate-500" x-text="item.unit_display || 'N/A'"></td>
                                <td class="px-5 py-3 text-center text-xs font-bold text-slate-500 max-w-xs truncate" :title="item.description" x-text="item.description"></td>
                                <td class="px-5 py-3 text-center text-xs font-black text-[#a38c29]">
                                    <span class="inline-block cursor-help" :data-amt-words="item.amount" x-text="fmtMoney(item.amount)"></span>
                                </td>
                                <td class="px-5 py-3 text-center text-xs font-bold text-slate-500" x-text="item.created_at || 'N/A'"></td>
                                <td class="px-5 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wide inline-block border"
                                          :class="item.sale_status === 'cancelled'
                                              ? 'bg-rose-50 text-rose-700 border-rose-100'
                                              : (item.sale_status === 'active'
                                                  ? 'bg-emerald-50 text-emerald-700 border-emerald-100'
                                                  : 'bg-blue-50 text-blue-700 border-blue-100')"
                                          x-text="item.sale_status || 'N/A'"></span>
                                </td>
                                <td class="px-5 py-3 text-center whitespace-nowrap">
                                    <button type="button" @click.stop="openWorkModalById(item.id)"
                                            class="w-7 h-7 rounded-lg bg-[#a38c29]/10 hover:bg-[#a38c29] text-[#a38c29] hover:text-white transition-all inline-flex items-center justify-center shadow-2xs cursor-pointer"
                                            title="View Work Order Details">
                                        <svg class="w-3.5 h-3.5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="filteredAdditionalData.length === 0" style="display: none;">
                            <td colspan="9" class="px-5 py-12 text-center">
                                <div class="text-xs font-bold text-slate-400 uppercase tracking-widest">No additional work found</div>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot x-show="filteredAdditionalData.length > 0" style="display: none;">
                        <tr class="bg-slate-100/90 font-black text-slate-900 border-t-2 border-[#a38c29]">
                            <td colspan="5" class="px-5 py-3.5 text-right text-[11px] font-black text-slate-700 uppercase tracking-wider border-r border-slate-200/40">
                                Grand Totals:
                            </td>
                            <td class="px-5 py-3.5 text-center text-xs font-black text-[#a38c29] border-r border-slate-200/40">
                                <span x-text="fmtMoney(totalAdditionalWork)"></span>
                            </td>
                            <td colspan="3" class="px-5 py-3.5"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Treasury-style Pagination Controls --}}
            <div class="px-5 py-3.5 border-t border-slate-200/80 bg-gradient-to-r from-slate-50/90 via-white to-amber-50/30 rounded-b-xl flex flex-col sm:flex-row items-center justify-between gap-4">
                {{-- Left: Entry Summary Badge --}}
                <div class="inline-flex items-center px-3 py-1.5 rounded-full bg-white border border-slate-200/90 shadow-2xs text-[11px] font-semibold text-slate-600">
                    Showing <span class="mx-1 font-extrabold text-slate-900 tabular-nums" x-text="filteredAdditionalData.length > 0 ? ((workPage - 1) * getEffectiveWorkPerPage() + 1) : 0"></span> – <span class="mx-1 font-extrabold text-slate-900 tabular-nums" x-text="Math.min(workPage * getEffectiveWorkPerPage(), filteredAdditionalData.length)"></span> of <span class="mx-1 font-extrabold text-slate-900 tabular-nums" x-text="filteredAdditionalData.length"></span> entries
                </div>

                {{-- Right: Rows Selector + Page Buttons --}}
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-2 relative" @click.away="workPerPageOpen = false">
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Rows</span>
                        <button type="button"
                                @click="workPerPageOpen = !workPerPageOpen"
                                class="h-8 px-3 bg-white border border-slate-200/90 hover:border-[#a38c29]/60 rounded-lg text-[11px] font-extrabold text-slate-700 inline-flex items-center gap-2 shadow-2xs transition-all cursor-pointer">
                            <span class="tabular-nums" x-text="workPerPage === 'all' ? 'All' : workPerPage"></span>
                            <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" :class="workPerPageOpen ? 'rotate-180 text-[#a38c29]' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div x-show="workPerPageOpen"
                             style="display: none; bottom: calc(100% + 8px); right: 0;"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                             class="absolute w-36 bg-white rounded-xl border border-slate-200/90 shadow-xl py-1.5 z-50">
                            <div class="px-3 py-1 text-[9px] font-black uppercase tracking-wider text-slate-400 border-b border-slate-100 mb-1">Rows / Page</div>
                            <template x-for="opt in [
                                { value: 10, label: '10 rows' },
                                { value: 25, label: '25 rows' },
                                { value: 50, label: '50 rows' },
                                { value: 100, label: '100 rows' },
                                { value: 250, label: '250 rows' },
                                { value: 'all', label: 'All rows' }
                            ]" :key="opt.value">
                                <button type="button"
                                        @click="workPerPage = opt.value; workPage = 1; workPerPageOpen = false;"
                                        class="w-full px-3 py-1.5 text-left text-[11px] flex items-center justify-between transition-colors cursor-pointer"
                                        :class="String(workPerPage) === String(opt.value) ? 'bg-amber-50/90 text-[#a38c29] font-black' : 'text-slate-600 font-semibold hover:bg-slate-50'">
                                    <span x-text="opt.label"></span>
                                    <svg x-show="String(workPerPage) === String(opt.value)" class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="inline-flex items-center p-1 bg-white border border-slate-200/90 rounded-xl shadow-2xs gap-0.5">
                        <button type="button"
                                @click="if(workPage > 1) workPage--"
                                :disabled="workPage <= 1"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold transition-all inline-flex items-center gap-1"
                                :class="workPage <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 cursor-pointer'">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                            </svg>
                            <span>Prev</span>
                        </button>
                        <div class="inline-flex items-center gap-0.5 px-1 border-x border-slate-100">
                            <template x-for="(p, idx) in getWorkPageNumbers()" :key="idx">
                                <template x-if="p === '...'">
                                    <span class="w-7 h-7 inline-flex items-center justify-center text-[11px] font-bold text-slate-400">...</span>
                                </template>
                                <template x-if="p !== '...'">
                                    <button type="button"
                                            @click="workPage = p"
                                            class="min-w-[28px] h-7 px-2 rounded-lg text-[11px] font-extrabold tabular-nums transition-all cursor-pointer"
                                            :class="workPage === p ? 'bg-gradient-to-br from-[#a38c29] to-[#8a751f] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                                            x-text="p"></button>
                                </template>
                            </template>
                        </div>
                        <button type="button"
                                @click="if(workPage < workTotalPages) workPage++"
                                :disabled="workPage >= workTotalPages"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold transition-all inline-flex items-center gap-1"
                                :class="workPage >= workTotalPages ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 cursor-pointer'">
                            <span>Next</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── CANCELLATION CHARGE VIEW MODAL ── -->
        <div x-show="showCancelModal" 
             x-cloak
             class="fixed inset-0 z-[9999] flex items-center justify-center p-3 sm:p-5 modal-backdrop bg-slate-900/60 print:hidden" 
             style="display: none; background-color: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px);" 
             x-transition.opacity
             @keydown.escape.window="closeCancelModal()">

            <div class="w-full max-w-4xl max-h-[92vh] bg-white rounded-2xl shadow-2xl flex flex-col overflow-hidden animate-fade-in-up" 
                 @click.away="closeCancelModal()">
                
                <!-- Modal Header -->
                <div class="relative overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 px-6 py-4 border-b border-primary-500/10 shrink-0">
                    <div class="absolute -top-12 -right-12 w-48 h-48 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="relative z-10 flex items-center justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <span class="px-2 py-0.5 rounded bg-rose-500/20 text-rose-300 border border-rose-500/30 text-[9px] font-bold uppercase tracking-widest whitespace-nowrap"
                                      x-text="(selectedCancelSale?.status || 'cancelled').toUpperCase()">CANCELLED</span>
                            </div>
                            <h2 class="text-lg font-extrabold text-white tracking-tight uppercase">CANCELLATION CHARGE DETAILS</h2>
                        </div>
                        <button type="button" @click="closeCancelModal()" 
                                class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0 shadow-sm cursor-pointer"
                                title="Close">✕</button>
                    </div>
                </div>

                <!-- Modal Body (Scrollable) -->
                <div class="p-6 overflow-y-auto bg-slate-50/60 space-y-5 flex-1 custom-scrollbar">

                    <!-- Banner Card: Customer Entity, Unit & Cancellation Timeline -->
                    <div class="bg-white rounded-2xl p-5 md:p-6 border border-slate-200/90 shadow-2xs grid grid-cols-1 md:grid-cols-3 gap-6 md:divide-x divide-slate-100">
                        <!-- Customer Entity -->
                        <div class="space-y-2 md:pr-5">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span>CUSTOMER DETAILS</span>
                            </div>
                            <div class="text-sm font-black text-slate-900" x-text="selectedCancelSale?.customer_name || '—'"></div>
                            <div class="text-[11px] text-slate-500 font-medium space-y-1">
                                <div class="flex items-center gap-1.5" x-show="selectedCancelSale?.customer_phone && selectedCancelSale?.customer_phone !== '—'">
                                    <span class="text-slate-400">Phone:</span>
                                    <span class="font-mono font-bold text-slate-700" x-text="selectedCancelSale?.customer_phone"></span>
                                </div>
                                <div class="flex items-center gap-1.5" x-show="selectedCancelSale?.customer_email && selectedCancelSale?.customer_email !== '—'">
                                    <span class="text-slate-400">Email:</span>
                                    <span class="text-slate-700 truncate font-semibold" x-text="selectedCancelSale?.customer_email"></span>
                                </div>
                                <div class="flex items-start gap-1.5 pt-0.5" x-show="selectedCancelSale?.customer_address && selectedCancelSale?.customer_address !== '—'">
                                    <span class="text-slate-400">Address:</span>
                                    <span class="text-slate-700 font-medium leading-tight" x-text="selectedCancelSale?.customer_address"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Property Unit -->
                        <div class="space-y-2 md:px-5 border-t-0">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span>PROPERTY UNIT</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 text-xs font-black font-mono"
                                      x-text="'UNIT: ' + (selectedCancelSale?.unit_display || '—')"></span>
                            </div>
                            <div class="text-[11px] text-slate-500 font-medium space-y-1">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-slate-400">Project:</span>
                                    <span class="font-semibold text-slate-700" x-text="selectedCancelSale?.project_name || '—'"></span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-slate-400">Booking Ref:</span>
                                    <span class="font-bold text-slate-800 uppercase font-mono" x-text="selectedCancelSale?.sale_number || '—'"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Cancellation Timeline & Status -->
                        <div class="space-y-2 md:pl-5 border-t-0">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>CANCELLATION TIMELINE</span>
                            </div>
                            <div class="space-y-1.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500 text-[11px]">Cancellation Date:</span>
                                    <span class="font-bold text-rose-700 font-mono text-[11px]" x-text="selectedCancelSale?.cancellation_date || '—'"></span>
                                </div>
                                <div class="flex items-center justify-between pt-1.5 border-t border-slate-100">
                                    <span class="text-slate-500 text-[11px]">Status:</span>
                                    <span class="px-2 py-0.5 rounded text-[9.5px] font-extrabold uppercase tracking-wide bg-rose-50 text-rose-700 border border-rose-200"
                                          x-text="(selectedCancelSale?.status || 'cancelled').toUpperCase()"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Financial & Cancellation Metric Cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <!-- 1. Cancellation Fee (Key Highlight) -->
                        <div class="bg-white rounded-xl p-4 border border-slate-200/90 shadow-2xs space-y-1 border-l-4 border-l-[#a38c29]">
                            <span class="text-[9px] font-black uppercase tracking-wider text-slate-400 block truncate">CANCELLATION FEE</span>
                            <span class="text-xl font-black font-mono text-[#a38c29] inline-block truncate cursor-help" :data-amt-words="selectedCancelSale?.cancellation_fee || 0" x-text="fmtMoney(selectedCancelSale?.cancellation_fee)">₹0.00</span>
                            <span class="text-[9px] text-slate-400 font-medium block truncate">Fee Charged / Retained</span>
                        </div>

                        <!-- 2. Sale Booking No. -->
                        <div class="bg-white rounded-xl p-4 border border-slate-200/90 shadow-2xs space-y-1 border-l-4 border-l-slate-700">
                            <span class="text-[9px] font-black uppercase tracking-wider text-slate-400 block truncate">SALE BOOKING NO.</span>
                            <span class="text-base font-black font-mono text-slate-900 block truncate" x-text="selectedCancelSale?.sale_number || 'N/A'"></span>
                            <span class="text-[9px] text-slate-400 font-medium block truncate">Original Booking Ref</span>
                        </div>

                        <!-- 3. Record Status -->
                        <div class="bg-white rounded-xl p-4 border border-slate-200/90 shadow-2xs space-y-1 border-l-4 border-l-rose-500">
                            <span class="text-[9px] font-black uppercase tracking-wider text-rose-700 block truncate">STATUS</span>
                            <span class="text-base font-black uppercase text-rose-600 block truncate" x-text="(selectedCancelSale?.status || 'cancelled').toUpperCase()">CANCELLED</span>
                            <span class="text-[9px] text-slate-400 font-medium block truncate">Booking Cancellation</span>
                        </div>
                    </div>

                    <!-- Cancellation Reason & Audit Notes -->
                    <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-2xs space-y-3.5">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center font-bold">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                </div>
                                <h3 class="text-xs font-black uppercase tracking-wider text-slate-900">Cancellation Reason & Details</h3>
                            </div>
                        </div>

                        <div class="space-y-3 text-xs">
                            <div>
                                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block mb-1">Reason for Cancellation</span>
                                <div class="p-3 rounded-xl bg-rose-50/60 border border-rose-100 text-slate-900 font-bold text-sm"
                                     x-text="selectedCancelSale?.cancellation_reason || 'Customer Request'"></div>
                            </div>

                            <div x-show="selectedCancelSale?.notes && selectedCancelSale?.notes !== 'No additional notes provided.'">
                                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 block mb-1">Remarks / Registry Notes</span>
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-700 leading-relaxed font-medium"
                                     x-text="selectedCancelSale?.notes"></div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="px-5 py-3 border-t border-slate-100 bg-white flex items-center justify-end gap-3 shrink-0">
                    <button type="button" @click="closeCancelModal()"
                            class="px-5 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-extrabold uppercase tracking-wider transition shadow-2xs active:scale-95 cursor-pointer">
                        Close
                    </button>
                </div>

            </div>
        </div>

        <!-- ── ADDITIONAL WORK VIEW MODAL ── -->
        <div x-show="showWorkModal" 
             x-cloak
             class="fixed inset-0 z-[9999] flex items-center justify-center p-3 sm:p-5 modal-backdrop bg-slate-900/60 print:hidden" 
             style="display: none; background-color: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px);" 
             x-transition.opacity
             @keydown.escape.window="closeWorkModal()">

            <div class="w-full max-w-4xl max-h-[92vh] bg-white rounded-2xl shadow-2xl flex flex-col overflow-hidden animate-fade-in-up" 
                 @click.away="closeWorkModal()">
                
                <!-- Modal Header -->
                <div class="relative overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-slate-800 px-6 py-3.5 border-b border-primary-500/10 shrink-0">
                    <div class="absolute -top-12 -right-12 w-48 h-48 bg-[#a38c29]/15 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="relative z-10 flex items-center justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                <span class="px-2 py-0.5 rounded bg-[#a38c29]/20 text-[#d4af37] text-[9px] font-bold uppercase tracking-widest whitespace-nowrap">ADDITIONAL WORK</span>
                            </div>
                            <h2 class="text-lg font-extrabold text-white tracking-tight mt-1 uppercase">ADDITIONAL WORK DETAILS</h2>
                        </div>
                        <button type="button" @click="closeWorkModal()" 
                                class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none shrink-0 shadow-sm cursor-pointer"
                                title="Close">✕</button>
                    </div>
                </div>

                <!-- Modal Body (Scrollable) -->
                <div class="p-6 overflow-y-auto bg-slate-50/60 space-y-5 flex-1 custom-scrollbar">

                    <!-- Banner Card: Customer, Property & Order Timeline -->
                    <div class="bg-white rounded-2xl p-5 md:p-6 border border-slate-200/90 shadow-2xs grid grid-cols-1 md:grid-cols-3 gap-6 md:divide-x divide-slate-100">
                        <!-- Customer Entity -->
                        <div class="space-y-2 md:pr-5">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#a38c29]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span>CUSTOMER DETAILS</span>
                            </div>
                            <div class="text-sm font-black text-slate-900" x-text="selectedWork?.customer?.name || '—'"></div>
                            <div class="text-[11px] text-slate-500 font-medium space-y-1">
                                <div class="flex items-center gap-1.5" x-show="selectedWork?.customer?.phone">
                                    <span class="text-slate-400">Phone:</span>
                                    <span class="font-mono font-bold text-slate-700" x-text="selectedWork?.customer?.phone"></span>
                                </div>
                                <div class="flex items-center gap-1.5" x-show="selectedWork?.customer?.email">
                                    <span class="text-slate-400">Email:</span>
                                    <span class="text-slate-700 truncate font-semibold" x-text="selectedWork?.customer?.email"></span>
                                </div>
                                <div class="flex items-start gap-1.5 pt-0.5" x-show="selectedWork?.customer?.address">
                                    <span class="text-slate-400">Address:</span>
                                    <span class="text-slate-700 font-medium leading-tight" x-text="selectedWork?.customer?.address"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Property Unit -->
                        <div class="space-y-2 md:px-5 border-t-0">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span>PROPERTY UNIT</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-black font-mono"
                                      x-text="'UNIT: ' + (selectedWork?.unit_display || '—')"></span>
                            </div>
                            <div class="text-[11px] text-slate-500 font-medium space-y-1">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-slate-400">Project:</span>
                                    <span class="font-semibold text-slate-700" x-text="selectedWork?.project?.name || '—'"></span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-slate-400">Booking Ref:</span>
                                    <span class="font-bold text-slate-800 uppercase" x-text="selectedWork?.sale_number || '—'"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Timeline & Status -->
                        <div class="space-y-2 md:pl-5 border-t-0">
                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>ORDER TIMELINE</span>
                            </div>
                            <div class="space-y-1.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500 text-[11px]">Work Order Date:</span>
                                    <span class="font-bold text-slate-800 text-[11px]" x-text="selectedWork?.date || '—'"></span>
                                </div>
                                <div class="flex items-center justify-between pt-1.5 border-t border-slate-100">
                                    <span class="text-slate-500 text-[11px]">Sale Status:</span>
                                    <span class="px-2 py-0.5 rounded text-[9.5px] font-extrabold uppercase tracking-wide"
                                          :class="{
                                              'bg-emerald-100 text-emerald-800 border border-emerald-300': (selectedWork?.sale_status || '').toLowerCase() === 'active',
                                              'bg-rose-100 text-rose-800 border border-rose-300': (selectedWork?.sale_status || '').toLowerCase() === 'cancelled',
                                              'bg-blue-100 text-blue-800 border border-blue-300': (selectedWork?.sale_status || '').toLowerCase() === 'completed'
                                          }"
                                          x-text="(selectedWork?.sale_status || 'active').toUpperCase()"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Financial Metric Cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="bg-white rounded-xl p-4 border border-slate-200/90 shadow-2xs space-y-1 border-l-4 border-l-[#a38c29]">
                            <span class="text-[9px] font-black uppercase tracking-wider text-slate-400 block truncate">BASE WORK AMOUNT</span>
                            <span class="text-base font-black font-mono text-slate-900 inline-block truncate cursor-help" :data-amt-words="selectedWork?.amount || 0" x-text="fmtMoney(selectedWork?.amount)">₹0.00</span>
                            <span class="text-[9px] text-slate-400 font-medium block truncate">Before Tax</span>
                        </div>

                        <div class="bg-white rounded-xl p-4 border border-slate-200/90 shadow-2xs space-y-1 border-l-4 border-l-blue-500">
                            <span class="text-[9px] font-black uppercase tracking-wider text-blue-700 block truncate">GST TAX</span>
                            <span class="text-base font-black font-mono text-blue-600 inline-block truncate cursor-help" :data-amt-words="selectedWork?.gst_amount || 0" x-text="fmtMoney(selectedWork?.gst_amount) + (selectedWork?.gst_percentage ? ' (' + selectedWork?.gst_percentage + '%)' : '')">₹0.00</span>
                            <span class="text-[9px] text-slate-400 font-medium block truncate" x-text="selectedWork?.gst_type || 'None'"></span>
                        </div>

                        <div class="bg-white rounded-xl p-4 border border-slate-200/90 shadow-2xs space-y-1 border-l-4 border-l-emerald-500">
                            <span class="text-[9px] font-black uppercase tracking-wider text-emerald-700 block truncate">TOTAL WORK VALUE</span>
                            <span class="text-base font-black font-mono text-emerald-600 inline-block truncate cursor-help" :data-amt-words="selectedWork?.line_total || selectedWork?.amount || 0" x-text="fmtMoney(selectedWork?.line_total || selectedWork?.amount)">₹0.00</span>
                            <span class="text-[9px] text-slate-400 font-medium block truncate">Net Work Order Cost</span>
                        </div>
                    </div>

                    <!-- Work Description Panel -->
                    <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-2xs space-y-3.5">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </div>
                                <h3 class="text-xs font-black uppercase tracking-wider text-slate-900">Work Scope & Description</h3>
                            </div>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-800 font-semibold leading-relaxed text-sm whitespace-pre-wrap"
                             x-text="selectedWork?.description || 'No work description provided.'"></div>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="px-4 py-2 border-slate-200/90 bg-white flex items-center justify-end gap-3 shrink-0">
                    <button type="button" @click="closeWorkModal()"
                            class="px-5 py-2.5 rounded-xl border border-slate-250 hover:bg-slate-100 text-slate-700 text-xs font-extrabold uppercase tracking-wider transition shadow-2xs active:scale-95 cursor-pointer">
                        Close
                    </button>
                </div>

            </div>
        </div>

    </div>
@include('partials.amount-words-tooltip')
</x-erp-layout>
