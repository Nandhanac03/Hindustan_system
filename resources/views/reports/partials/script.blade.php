{{-- ApexCharts Library --}}
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
{{-- ExcelJS Library --}}
<script src="https://cdn.jsdelivr.net/npm/exceljs@4.4.0/dist/exceljs.min.js"></script>

<script>
window.exportHtmlTableToExcel = function(table, filename, isSales = false, activeTab = '') {
    if (!table) {
        alert("No table available on this report tab to export.");
        return Promise.resolve();
    }

    const workbook = new ExcelJS.Workbook();
    workbook.creator = 'Hindustan ERP';
    workbook.lastModifiedBy = 'Hindustan ERP';
    workbook.created = new Date();
    workbook.modified = new Date();

    const sheetName = isSales ? 'Sales Booking Master' : (activeTab === 'sales_return' ? 'Sales Cancel Report' : (activeTab === 'exchange_report' ? 'Unit Exchange Report' : 'Report Ledger'));
    const worksheet = workbook.addWorksheet(sheetName);

    worksheet.autoFilter = null;
    if (isSales) {
        worksheet.views = [{ state: 'frozen', xSplit: 2, ySplit: 3, activePane: 'bottomRight' }];
        worksheet.pageSetup = {
            paperSize: 8,
            orientation: 'landscape',
            fitToPage: true,
            fitToWidth: 1,
            fitToHeight: 0
        };
        worksheet.pageSetup.printTitles = '1:3';
    } else {
        worksheet.views = [{ showGridLines: true }];
    }

    const cols = table.querySelectorAll("colgroup col");
    if (cols.length > 0) {
        worksheet.columns = Array.from(cols).map((col) => {
            const widthPt = col.style.width || col.getAttribute("width");
            let widthVal = 18;
            if (widthPt) {
                const match = widthPt.match(/[\d\.]+/);
                if (match) {
                    const val = parseFloat(match[0]);
                    widthVal = widthPt.includes("pt") ? (val / 6.0) : (val / 7.0);
                }
            }
            return { width: Math.max(widthVal + 6, 16) };
        });
    }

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

    const rows = table.querySelectorAll("tr");
    const mergedCells = [];

    function isMerged(r, c) {
        return mergedCells.some(m => r >= m.s.r && r <= m.e.r && c >= m.s.c && c <= m.e.c);
    }

    rows.forEach((tr, rIdx) => {
        const sheetRow = worksheet.getRow(rIdx + 1);
        const heightAttr = tr.getAttribute("height") || tr.style.height;
        if (heightAttr) {
            const match = heightAttr.match(/[\d\.]+/);
            sheetRow.height = match ? Math.max(parseFloat(match[0]), 26) : 26;
        } else {
            sheetRow.height = 26;
        }

        const cells = tr.cells;
        let colIdx = 1;

        for (let cIdx = 0; cIdx < cells.length; cIdx++) {
            const cell = cells[cIdx];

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

            const bgColorAttr = cell.getAttribute("bgcolor") || cell.style.backgroundColor;
            const bgColorHex = cssColorToHex(bgColorAttr);

            const textColorAttr = cell.style.color;
            const textColorHex = cssColorToHex(textColorAttr) || 'FF000000';

            const isBold = cell.tagName === 'TH' || cell.style.fontWeight === 'bold';
            const fontSizeMatch = (cell.style.fontSize || '').match(/[\d\.]+/);
            const fontSize = fontSizeMatch ? parseFloat(fontSizeMatch[0]) : 10;

            let horizAlign = cell.style.textAlign || (cell.tagName === 'TH' ? 'center' : 'left');
            if (horizAlign === 'start') horizAlign = 'left';
            if (horizAlign === 'end') horizAlign = 'right';

            const vertAlign = cell.style.verticalAlign || 'middle';

            const styleAttr = cell.getAttribute("style") || '';
            let numberFormat = cell.getAttribute("data-format") || cell.style.msoNumberFormat || '';
            if (!numberFormat && styleAttr.includes('mso-number-format')) {
                const match = styleAttr.match(/mso-number-format\s*:\s*['"]?([^;'"]+)['"]?/i);
                if (match) {
                    numberFormat = match[1];
                }
            }

            if (numberFormat.includes('\\@') || numberFormat.includes('@') || cell.getAttribute("data-type") === 'text') {
                excelCell.value = rawVal.toString();
                excelCell.numFmt = '@';
            } else if (numberFormat.includes('dd-mmm-yyyy') || numberFormat.includes('dd\\-mmm\\-yyyy')) {
                if (rawVal && /^\d{4}-\d{2}-\d{2}$/.test(rawVal)) {
                    excelCell.value = new Date(rawVal);
                } else {
                    excelCell.value = rawVal;
                }
                excelCell.numFmt = 'dd-mmm-yyyy';
            } else if (numberFormat.includes('0\\.0%') || numberFormat.includes('0.0%')) {
                const parsedFloat = parseFloat(rawVal);
                excelCell.value = !isNaN(parsedFloat) ? parsedFloat : rawVal;
                excelCell.numFmt = '0.0%';
            } else if (numberFormat.includes('₹') || rawVal.startsWith('₹') || (rawVal.includes('₹') && !rawVal.includes(':'))) {
                const cleanVal = rawVal.replace(/[^\d\.\-]/g, '');
                const parsedNum = parseFloat(cleanVal);
                if (rawVal && !isNaN(parsedNum)) {
                    excelCell.value = parsedNum;
                    excelCell.numFmt = '"₹"#,##0.00';
                } else {
                    excelCell.value = rawVal;
                }
            } else if (numberFormat.includes('\\#\\,\\#\\#0') || numberFormat.includes('#,##0')) {
                const cleanVal = rawVal.replace(/[^\d\.\-]/g, '');
                const parsedNum = parseFloat(cleanVal);
                excelCell.value = (rawVal && !isNaN(parsedNum)) ? parsedNum : '';
                excelCell.numFmt = '#,##0.00';
            } else {
                if (rawVal && /^\+?\d{10,12}$/.test(rawVal.trim())) {
                    excelCell.value = rawVal.trim();
                    excelCell.numFmt = '@';
                } else if (rawVal && /^\-?\d+(\.\d+)?$/.test(rawVal)) {
                    excelCell.value = parseFloat(rawVal);
                } else {
                    excelCell.value = rawVal;
                }
            }

            excelCell.font = {
                name: 'Calibri',
                size: fontSize,
                bold: isBold,
                color: { argb: textColorHex }
            };

            let indentVal = 0;
            if (horizAlign === 'left') {
                if (!rawVal.startsWith('HINDUSTAN REAL ESTATE') && !rawVal.startsWith('Comprehensive Accounts') && !rawVal.startsWith('ACCOUNT SUMMARY') && !rawVal.startsWith('LEDGER TRANSACTION')) {
                    indentVal = 1;
                }
            }

            excelCell.alignment = {
                horizontal: horizAlign,
                vertical: vertAlign,
                wrapText: isSales || cell.style.whiteSpace === 'normal',
                indent: indentVal
            };

            const borderDef = (cell.getAttribute("data-no-border") !== "true" && tr.getAttribute("data-no-border") !== "true") ? {
                top: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                left: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } },
                right: { style: 'thin', color: { argb: 'FFCBD5E1' } }
            } : null;

            if (colspan > 1 || rowspan > 1) {
                for (let r = rIdx + 1; r <= rIdx + rowspan; r++) {
                    for (let c = colIdx; c <= colIdx + colspan - 1; c++) {
                        const targetCell = worksheet.getCell(r, c);
                        if (bgColorHex) {
                            targetCell.fill = {
                                type: 'pattern',
                                pattern: 'solid',
                                fgColor: { argb: bgColorHex }
                            };
                        }
                        if (borderDef) {
                            targetCell.border = borderDef;
                        }
                    }
                }
            } else {
                if (bgColorHex) {
                    excelCell.fill = {
                        type: 'pattern',
                        pattern: 'solid',
                        fgColor: { argb: bgColorHex }
                    };
                }
                if (borderDef) {
                    excelCell.border = borderDef;
                }
            }

            colIdx += colspan;
        }
    });

    const colCount = worksheet.columnCount || 10;
    for (let i = 1; i <= colCount; i++) {
        const column = worksheet.getColumn(i);
        let maxLen = 0;
        column.eachCell({ includeEmpty: false }, (cell) => {
            if (!cell.isMerged && cell.value !== null && cell.value !== undefined) {
                const strVal = cell.value.toString();
                if (strVal.length > maxLen && strVal.length < 60) {
                    maxLen = strVal.length;
                }
            }
        });
        const existingWidth = column.width || 0;
        column.width = Math.max(existingWidth, maxLen + 6, 18);
    }

    worksheet.eachRow({ includeEmpty: false }, (sheetRow) => {
        let maxLines = 1;
        sheetRow.eachCell({ includeEmpty: false }, (cell, colNumber) => {
            if (!cell.isMerged && cell.alignment && cell.alignment.wrapText && cell.value !== null && cell.value !== undefined) {
                const colWidth = worksheet.getColumn(colNumber).width || 20;
                const usableCharsPerLine = Math.max(Math.floor(colWidth * 1.05), 14);
                const paragraphs = cell.value.toString().split(/\r?\n/);
                let totalLines = 0;
                paragraphs.forEach((p) => {
                    const words = p.trim().split(/\s+/);
                    if (!words.length || (words.length === 1 && words[0] === '')) {
                        totalLines += 1;
                        return;
                    }
                    let lineLen = 0;
                    let pLines = 1;
                    words.forEach((w) => {
                        if (w.length > usableCharsPerLine) {
                            if (lineLen > 0) { pLines++; lineLen = 0; }
                            pLines += Math.floor((w.length - 1) / usableCharsPerLine);
                            lineLen = w.length % usableCharsPerLine || usableCharsPerLine;
                        } else if (lineLen === 0) {
                            lineLen = w.length;
                        } else if (lineLen + 1 + w.length <= usableCharsPerLine) {
                            lineLen += 1 + w.length;
                        } else {
                            pLines++;
                            lineLen = w.length;
                        }
                    });
                    totalLines += pLines;
                });
                if (totalLines > maxLines) {
                    maxLines = totalLines;
                }
            }
        });
        if (maxLines > 1) {
            const neededHeight = Math.ceil(maxLines * 13.5) + 8;
            sheetRow.height = Math.max(sheetRow.height || 26, neededHeight);
        }
    });

    return workbook.xlsx.writeBuffer().then(function (data) {
        const blob = new Blob([data], { type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" });
        const url = window.URL.createObjectURL(blob);
        const anchor = document.createElement("a");
        anchor.href = url;
        anchor.download = filename;
        anchor.click();
        window.URL.revokeObjectURL(url);
    });
};

function reportsApp() {
    return {
        activeTab: '{{ $activeTab }}',
        tab: 'summary',
        customerList: {!! json_encode(isset($customers) ? $customers->map(function($c) { return ['id' => $c->id, 'name' => $c->name ?? '', 'phone' => $c->phone ?? '', 'email' => $c->email ?? '']; }) : []) !!},
        selectedCustomerId: '{!! is_array(request('customer_id')) ? htmlspecialchars(request('customer_id')[0] ?? '', ENT_QUOTES) : htmlspecialchars(request('customer_id', ''), ENT_QUOTES) !!}',

        getFilteredCustomersList(search = '') {
            const q = (search || '').toLowerCase().trim();
            if (!q) return this.customerList;
            return this.customerList.filter(c => 
                (c.name && c.name.toLowerCase().includes(q)) || 
                (c.phone && c.phone.toLowerCase().includes(q))
            );
        },
        getSelectedCustomer() {
            if (!this.selectedCustomerId) return null;
            return this.customerList.find(c => c.id == this.selectedCustomerId) || null;
        },
        selectCustomer(customer) {
            this.selectedCustomerId = customer ? customer.id : '';
            this.$nextTick(() => {
                const form = document.getElementById('customerLedgerForm') || document.getElementById('salesReportFilterForm');
                if (form) form.submit();
            });
        },

        // Exchange Report Zero-Reload AJAX State & Methods
        exchangePerPage: '{{ $perPageKey ?? (string) request('per_page', '10') }}',
        exchangePage: {{ isset($exchangeEntries) && method_exists($exchangeEntries, 'currentPage') ? $exchangeEntries->currentPage() : 1 }},
        exchangeLoading: false,
        exchangeTotals: {
            equity: {{ (float) ($exchangeChartData['total_equity'] ?? 0) }},
            contract: {{ (float) ($exchangeChartData['total_contract'] ?? 0) }},
            count: {{ isset($exchangeEntries) ? (method_exists($exchangeEntries, 'total') ? $exchangeEntries->total() : $exchangeEntries->count()) : 0 }}
        },
        exchangeChangePerPage(val) {
            this.exchangePerPage = String(val || '10');
            this.exchangeFetch({ page: 1, per_page: this.exchangePerPage });
        },
        exchangeGoToPage(page) {
            const p = Math.max(1, parseInt(page, 10) || 1);
            this.exchangeFetch({ page: p });
        },
        exchangeFetch(overrides = {}) {
            if (this.activeTab !== 'exchange_report') return;
            const form = document.getElementById('exchangeFilterForm');
            const params = form ? new URLSearchParams(new FormData(form)) : new URLSearchParams();

            const targetPage = overrides.page !== undefined ? overrides.page : (this.exchangePage || 1);
            const targetPerPage = overrides.per_page !== undefined ? String(overrides.per_page) : String(this.exchangePerPage || '10');
            params.set('page', String(targetPage));
            params.set('per_page', targetPerPage);

            if (form) {
                let perPageHidden = form.querySelector('input[name="per_page"]');
                if (!perPageHidden) {
                    perPageHidden = document.createElement('input');
                    perPageHidden.type = 'hidden';
                    perPageHidden.name = 'per_page';
                    form.appendChild(perPageHidden);
                }
                perPageHidden.value = targetPerPage;
            }

            this.exchangeLoading = true;
            fetch(`{{ route('reports.exchange_report') }}?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (!data || !data.success) return;
                const container = document.getElementById('exchangeAjaxRegion');
                if (container && data.table_html !== undefined) {
                    container.innerHTML = data.table_html;
                }
                if (data.perPageKey !== undefined) {
                    this.exchangePerPage = String(data.perPageKey);
                }
                if (data.currentPage !== undefined) {
                    this.exchangePage = Number(data.currentPage) || 1;
                }
                if (data.chartData) {
                    const cd = data.chartData;
                    this.exchangeTotals = {
                        equity: Number(cd.total_equity || 0),
                        contract: Number(cd.total_contract || 0),
                        count: Number(data.totalCount ?? cd.total_count ?? 0)
                    };
                    if (window.__exchangeAreaChart) {
                        window.__exchangeAreaChart.updateOptions({
                            xaxis: { categories: cd.months || [] }
                        });
                        window.__exchangeAreaChart.updateSeries([{
                            name: 'Transferred Equity Applied (₹)',
                            data: cd.equities || []
                        }]);
                    }
                }
            })
            .catch(err => console.error('Exchange Report AJAX error:', err))
            .finally(() => {
                this.exchangeLoading = false;
            });
        },

        // Sales Return Zero-Reload AJAX State & Methods
        salesReturnPerPage: '{{ $perPageKey ?? (string) request('per_page', '10') }}',
        salesReturnPage: {{ isset($salesReturns) ? $salesReturns->currentPage() : 1 }},
        salesReturnLoading: false,
        salesReturnTotals: {
            fee: {{ (float) ($salesReturnChartData['total_fee'] ?? 0) }},
            refund: {{ (float) ($salesReturnChartData['total_refund'] ?? 0) }},
            count: {{ isset($salesReturns) ? (method_exists($salesReturns, 'total') ? $salesReturns->total() : $salesReturns->count()) : 0 }}
        },
        salesReturnChangePerPage(val) {
            this.salesReturnPerPage = String(val || '10');
            this.salesReturnFetch({ page: 1, per_page: this.salesReturnPerPage });
        },
        salesReturnGoToPage(page) {
            const p = Math.max(1, parseInt(page, 10) || 1);
            this.salesReturnFetch({ page: p });
        },
        salesReturnFetch(overrides = {}) {
            if (this.activeTab !== 'sales_return') return;
            const form = document.getElementById('salesReturnFilterForm');
            const params = form ? new URLSearchParams(new FormData(form)) : new URLSearchParams();

            const targetPage = overrides.page !== undefined ? overrides.page : (this.salesReturnPage || 1);
            const targetPerPage = overrides.per_page !== undefined ? String(overrides.per_page) : String(this.salesReturnPerPage || '10');
            params.set('page', String(targetPage));
            params.set('per_page', targetPerPage);

            // Sync hidden per_page input inside filter form if present
            if (form) {
                let perPageHidden = form.querySelector('input[name="per_page"]');
                if (!perPageHidden) {
                    perPageHidden = document.createElement('input');
                    perPageHidden.type = 'hidden';
                    perPageHidden.name = 'per_page';
                    form.appendChild(perPageHidden);
                }
                perPageHidden.value = targetPerPage;
            }

            this.salesReturnLoading = true;
            fetch(`{{ route('reports.sales_return') }}?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (!data || !data.success) return;
                const container = document.getElementById('salesReturnAjaxRegion');
                if (container && data.table_html !== undefined) {
                    container.innerHTML = data.table_html;
                }
                if (data.perPageKey !== undefined) {
                    this.salesReturnPerPage = String(data.perPageKey);
                }
                if (data.currentPage !== undefined) {
                    this.salesReturnPage = Number(data.currentPage) || 1;
                }
                if (data.chartData) {
                    const cd = data.chartData;
                    const newFee = Number(cd.total_fee || 0);
                    const newRefund = Number(cd.total_refund || 0);
                    this.salesReturnTotals = {
                        fee: newFee,
                        refund: newRefund,
                        count: Number(data.totalCount ?? cd.total_count ?? 0)
                    };
                    if (window.__salesReturnAreaChart) {
                        window.__salesReturnAreaChart.updateOptions({
                            xaxis: { categories: cd.months || [] }
                        });
                        window.__salesReturnAreaChart.updateSeries([
                            { name: 'Cancellation Fees Retained (₹)', data: cd.fees || [] },
                            { name: 'Refund Amount Payable (₹)', data: cd.refunds || [] }
                        ]);
                    }
                    if (window.__salesReturnDonutChart) {
                        window.__salesReturnDonutChart.updateSeries([newFee, newRefund]);
                    }
                }
            })
            .catch(err => console.error('Sales Return AJAX error:', err))
            .finally(() => {
                this.salesReturnLoading = false;
            });
        },

        // Sales Cancellation View Modal state & methods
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
        openCancelModal(saleData) {
            this.selectedCancelSale = saleData;
            this.cancelModalTab = 'dossier';
            this.showCancelModal = true;
            document.body.style.overflow = 'hidden';
        },
        closeCancelModal() {
            this.showCancelModal = false;
            this.selectedCancelSale = null;
            this.cancelModalTab = 'dossier';
            document.body.style.overflow = '';
        },

        // Unit Exchange View Modal state & methods
        selectedExchangeSale: null,
        showExchangeModal: false,
        openExchangeModalById(id) {
            const el = document.getElementById('exchange-sale-data-' + id);
            if (el) {
                try {
                    this.selectedExchangeSale = JSON.parse(el.textContent);
                    this.showExchangeModal = true;
                    document.body.style.overflow = 'hidden';
                } catch (e) {
                    console.error('Error parsing exchange sale data:', e);
                }
            }
        },
        openExchangeModal(saleData) {
            this.selectedExchangeSale = saleData;
            this.showExchangeModal = true;
            document.body.style.overflow = 'hidden';
        },
        closeExchangeModal() {
            this.showExchangeModal = false;
            this.selectedExchangeSale = null;
            document.body.style.overflow = '';
        },

        // Customer Ledger Account View Modal state & methods
        selectedCustomerSale: null,
        showCustomerModal: false,
        customerModalTab: 'receipts',
        openCustomerModalById(id) {
            const el = document.getElementById('customer-sale-data-' + id);
            if (el) {
                try {
                    this.selectedCustomerSale = JSON.parse(el.textContent);
                    this.customerModalTab = 'receipts';
                    this.showCustomerModal = true;
                    document.body.style.overflow = 'hidden';
                } catch (e) {
                    console.error('Error parsing customer sale data:', e);
                }
            }
        },
        openCustomerModal(saleData) {
            this.selectedCustomerSale = saleData;
            this.customerModalTab = 'receipts';
            this.showCustomerModal = true;
            document.body.style.overflow = 'hidden';
        },
        closeCustomerModal() {
            this.showCustomerModal = false;
            this.selectedCustomerSale = null;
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
        printCancelSlip() {
            if (!this.selectedCancelSale) return;
            const s = this.selectedCancelSale;
            const printWindow = window.open('', '_blank', 'width=950,height=800');
            if (!printWindow) {
                alert('Please allow popups to print cancellation report.');
                return;
            }
            
            const receiptsRows = (s.receipts && s.receipts.length > 0) 
                ? s.receipts.map((r, i) => `
                    <tr>
                        <td style="padding: 6px 10px; border: 1px solid #cbd5e1; text-align: center;">${i + 1}</td>
                        <td style="padding: 6px 10px; border: 1px solid #cbd5e1;">${r.receipt_date || '—'}</td>
                        <td style="padding: 6px 10px; border: 1px solid #cbd5e1;">${r.payment_mode || '—'}</td>
                        <td style="padding: 6px 10px; border: 1px solid #cbd5e1;">${r.reference_no || '—'}</td>
                        <td style="padding: 6px 10px; border: 1px solid #cbd5e1;">${r.bank_name || '—'}</td>
                        <td style="padding: 6px 10px; border: 1px solid #cbd5e1; text-align: right; font-weight: bold;">₹${Number(r.amount).toLocaleString('en-IN', {minimumFractionDigits: 2})}</td>
                    </tr>
                `).join('')
                : '<tr><td colspan="6" style="padding: 10px; border: 1px solid #cbd5e1; text-align: center; color: #64748b; font-style: italic;">No advance receipts recorded.</td></tr>';

            const refundRows = (s.refund_payments && s.refund_payments.length > 0)
                ? s.refund_payments.map((rp, i) => `
                    <tr>
                        <td style="padding: 6px 10px; border: 1px solid #cbd5e1; text-align: center;">${i + 1}</td>
                        <td style="padding: 6px 10px; border: 1px solid #cbd5e1; font-weight: bold; font-family: monospace;">${rp.voucher_number || '—'}</td>
                        <td style="padding: 6px 10px; border: 1px solid #cbd5e1;">${rp.date || '—'}</td>
                        <td style="padding: 6px 10px; border: 1px solid #cbd5e1;">${rp.payment_mode || '—'}</td>
                        <td style="padding: 6px 10px; border: 1px solid #cbd5e1;">${rp.bank_name || '—'}</td>
                        <td style="padding: 6px 10px; border: 1px solid #cbd5e1; text-align: center;">${rp.processed_by || '—'}</td>
                        <td style="padding: 6px 10px; border: 1px solid #cbd5e1; text-align: right; font-weight: bold; color: #0284c7;">₹${Number(rp.amount).toLocaleString('en-IN', {minimumFractionDigits: 2})}</td>
                        <td style="padding: 6px 10px; border: 1px solid #cbd5e1; text-align: right; font-weight: bold; color: #d97706;">₹${Number(rp.balance !== undefined ? rp.balance : Math.max(0, (s.refund_amount || 0) - (rp.cumulative || rp.amount))).toLocaleString('en-IN', {minimumFractionDigits: 2})}</td>
                    </tr>
                `).join('')
                : '<tr><td colspan="8" style="padding: 10px; border: 1px solid #cbd5e1; text-align: center; color: #64748b; font-style: italic;">No refund payout vouchers recorded yet.</td></tr>';

            const netPending = Math.max(0, Number(s.refund_amount || 0) - Number(s.refund_paid || 0));

            const html = `<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Cancellation Report - ${s.sale_number}</title>
    <style>
        @page { size: portrait; margin: 12mm 15mm; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 20px; line-height: 1.4; }
        .header { border-bottom: 2px solid #a38c29; padding-bottom: 12px; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: flex-start; }
        .brand { font-size: 16px; font-weight: 900; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px; }
        .subbrand { font-size: 10px; font-weight: 700; color: #a38c29; text-transform: uppercase; margin-top: 2px; }
        .title { font-size: 14px; font-weight: 800; text-align: center; margin: 12px 0 16px; text-transform: uppercase; letter-spacing: 1px; color: #be123c; border-top: 1px solid #fecdd3; border-bottom: 1px solid #fecdd3; padding: 6px 0; background: #fff1f2; }
        .grid { display: flex; gap: 15px; margin-bottom: 15px; }
        .col { flex: 1; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px; background: #f8fafc; }
        .col-title { font-size: 10px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 8px; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        .field { margin-bottom: 5px; display: flex; justify-content: space-between; font-size: 10.5px; }
        .field span:first-child { color: #64748b; font-weight: 600; }
        .field span:last-child { font-weight: 700; color: #0f172a; }
        .metrics { display: flex; gap: 10px; margin-bottom: 16px; }
        .metric-box { flex: 1; border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 10px; text-align: center; background: #ffffff; }
        .metric-label { font-size: 9px; font-weight: 800; color: #64748b; text-transform: uppercase; }
        .metric-val { font-size: 13px; font-weight: 900; margin-top: 3px; font-family: monospace; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 10px; }
        th { background: #f1f5f9; padding: 6px 10px; border: 1px solid #cbd5e1; font-weight: 800; text-align: left; text-transform: uppercase; font-size: 9px; color: #334155; }
        .section-title { font-size: 11px; font-weight: 800; text-transform: uppercase; margin-top: 15px; margin-bottom: 5px; color: #0f172a; display: flex; justify-content: space-between; }
        .signatures { margin-top: 40px; display: flex; justify-content: space-between; text-align: center; }
        .sig-box { width: 180px; border-top: 1px dashed #94a3b8; padding-top: 6px; font-size: 10px; font-weight: 700; color: #475569; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <div class="brand">Tabasco Hindustan Infra Developers Pvt. Ltd.</div>
            <div class="subbrand">Hindustan Real Estate ERP • Official Audit Certificate</div>
            <div style="font-size: 9.5px; color: #64748b; margin-top: 3px;">Project: <strong>${s.project ? s.project.name : '—'}</strong> (${s.project ? s.project.location : ''})</div>
        </div>
        <div style="text-align: right; font-size: 9.5px;">
            <div><strong>Report No:</strong> ${s.sale_number}</div>
            <div><strong>Date:</strong> ${new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })}</div>
            <div><strong>Status:</strong> <span style="color: #e11d48; font-weight: 800;">${(s.status || 'CANCELLED').toUpperCase()}</span></div>
        </div>
    </div>

    <div class="title">SALES CANCELLATION & REFUND AUDIT STATEMENT</div>

    <div class="metrics">
        <div class="metric-box">
            <div class="metric-label">Contract Value</div>
            <div class="metric-val">₹${Number(s.contract_value).toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
        </div>
        <div class="metric-box" style="border-left: 3px solid #10b981;">
            <div class="metric-label">Paid Amount</div>
            <div class="metric-val" style="color: #059669;">₹${Number(s.total_paid).toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
        </div>
        <div class="metric-box" style="border-left: 3px solid #f43f5e;">
            <div class="metric-label">Cancellation Fee</div>
            <div class="metric-val" style="color: #e11d48;">₹${Number(s.cancellation_fee).toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
        </div>
        ${Number(s.additional_refund_amount || 0) > 0 ? `
        <div class="metric-box" style="border-left: 3px solid #059669;">
            <div class="metric-label">Addl Approved Refund</div>
            <div class="metric-val" style="color: #059669;">+₹${Number(s.additional_refund_amount).toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
        </div>
        ` : ''}
        <div class="metric-box" style="border-left: 3px solid #d97706;">
            <div class="metric-label">Net Refund Payable</div>
            <div class="metric-val" style="color: #d97706;">₹${Number(s.refund_amount).toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
        </div>
        <div class="metric-box" style="border-left: 3px solid #0284c7;">
            <div class="metric-label">Refund Paid</div>
            <div class="metric-val" style="color: #0284c7;">₹${Number(s.refund_paid).toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
        </div>
        <div class="metric-box" style="border-left: 3px solid #ea580c;">
            <div class="metric-label">Pending Refund Due</div>
            <div class="metric-val" style="color: #ea580c;">₹${netPending.toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
        </div>
    </div>

    <div class="grid">
        <div class="col">
            <div class="col-title">Customer Entity Information</div>
            <div class="field"><span>Customer Name:</span> <span>${s.customer ? s.customer.name : '—'}</span></div>
            <div class="field"><span>Contact Phone:</span> <span>${s.customer ? s.customer.phone : '—'}</span></div>
            <div class="field"><span>Email Address:</span> <span>${s.customer ? s.customer.email : '—'}</span></div>
            <div class="field"><span>Address:</span> <span>${s.customer ? (s.customer.address || '—') : '—'}</span></div>
        </div>
        <div class="col">
            <div class="col-title">Returned Unit Specifications</div>
            <div class="field"><span>Project Name:</span> <span>${s.project ? s.project.name : '—'}</span></div>
            <div class="field"><span>Unit / Door No.:</span> <span>${s.unit ? s.unit.door_no : '—'}</span></div>
            <div class="field"><span>Unit Floor / Type:</span> <span>${s.unit ? ((s.unit.floor || '') + ' • ' + (s.unit.type || '')) : '—'}</span></div>
            <div class="field"><span>Built-up Area:</span> <span>${s.unit && s.unit.built_up_area ? s.unit.built_up_area + ' Sq.Ft' : '—'}</span></div>
        </div>
        <div class="col">
            <div class="col-title">Cancellation Audit Details</div>
            <div class="field"><span>Agreement Date:</span> <span>${s.agreement_date || '—'}</span></div>
            <div class="field"><span>Cancellation Date:</span> <span>${s.cancelled_at || '—'}</span></div>
            <div class="field"><span>Executed By:</span> <span>${s.cancelled_by || 'Admin User'}</span></div>
            <div class="field"><span>Primary Reason:</span> <span style="color: #e11d48;">${s.cancellation_reason || '—'}</span></div>
            <div class="field"><span>Remarks / Notes:</span> <span>${s.notes || '—'}</span></div>
        </div>
    </div>

    <div class="section-title">
        <span>1. Customer Advance Receipts (Collected Before Cancellation)</span>
        <span style="font-weight: 700; color: #059669;">Total Receipts: ₹${Number(s.total_paid).toLocaleString('en-IN', {minimumFractionDigits: 2})}</span>
    </div>
    <table>
        <thead>
            <tr>
                <th style="width: 35px; text-align: center;">#</th>
                <th>Receipt Date</th>
                <th>Payment Mode</th>
                <th>Reference No.</th>
                <th>Bank Account</th>
                <th style="text-align: right;">Amount (₹)</th>
            </tr>
        </thead>
        <tbody>
            ${receiptsRows}
        </tbody>
    </table>

    <div class="section-title" style="margin-top: 15px;">
        <span>2. Refund Disbursement Vouchers (Paid Back To Customer)</span>
        <span style="font-weight: 700; color: #0284c7;">Total Disbursed: ₹${Number(s.refund_paid).toLocaleString('en-IN', {minimumFractionDigits: 2})}</span>
    </div>
    <table>
        <thead>
            <tr>
                <th style="width: 35px; text-align: center;">#</th>
                <th>Voucher No.</th>
                <th>Payout Date</th>
                <th>Payment Mode</th>
                <th>Source Bank</th>
                <th style="text-align: center;">Processed By</th>
                <th style="text-align: right;">Amount (₹)</th>
                <th style="text-align: right;">Balance Due (₹)</th>
            </tr>
        </thead>
        <tbody>
            ${refundRows}
        </tbody>
        ${s.refund_payments && s.refund_payments.length > 0 ? `
        <tfoot>
            <tr style="background: #f8fafc; font-weight: bold;">
                <td colspan="6" style="padding: 6px 10px; border: 1px solid #cbd5e1; text-align: right; text-transform: uppercase;">Total Disbursed / Balance Due:</td>
                <td style="padding: 6px 10px; border: 1px solid #cbd5e1; text-align: right; color: #0284c7;">₹${Number(s.refund_paid).toLocaleString('en-IN', {minimumFractionDigits: 2})}</td>
                <td style="padding: 6px 10px; border: 1px solid #cbd5e1; text-align: right; color: #d97706;">₹${netPending.toLocaleString('en-IN', {minimumFractionDigits: 2})}</td>
            </tr>
        </tfoot>
        ` : ''}
    </table>

    <div class="signatures">
        <div class="sig-box">Customer Signature / Acknowledgment</div>
        <div class="sig-box">Accountant / Verified By</div>
        <div class="sig-box">Authorized Signatory / Director</div>
    </div>
</body>
</html>`;
            printWindow.document.write(html);
            printWindow.document.close();
            printWindow.focus();
            setTimeout(() => {
                printWindow.print();
            }, 300);
        },

        init() {
            this.$nextTick(() => {
                this.renderAllCharts();
            });
        },

        printReport() {
            window.print();
        },

        exportCurrentTable(reportType = null) {
            let table = document.querySelector("#reportsTable");
            let filename = 'Report_' + (this.activeTab || 'Statement') + '.xlsx';
            let isSales = false;

            // Detect customer filter for filename
            let customerFilenamePart = '';
            const reqCustIds = {!! json_encode(is_array(request('customer_id')) ? request('customer_id') : (request('customer_id') ? [request('customer_id')] : [])) !!};
            let customerNames = [];
            if (Array.isArray(reqCustIds) && reqCustIds.length > 0 && this.customerList) {
                customerNames = this.customerList
                    .filter(c => reqCustIds.map(String).includes(String(c.id)))
                    .map(c => c.name)
                    .filter(Boolean);
            }
            if (customerNames.length === 0) {
                const checkedCustomerInputs = document.querySelectorAll('input[name="customer_id[]"], input[name="customer_id"]');
                const domCustIds = Array.from(checkedCustomerInputs).map(i => i.value).filter(Boolean);
                if (domCustIds.length > 0 && this.customerList) {
                    customerNames = this.customerList
                        .filter(c => domCustIds.map(String).includes(String(c.id)))
                        .map(c => c.name)
                        .filter(Boolean);
                }
            }
            if (customerNames.length > 0) {
                const joinedNames = customerNames.join(', ').replace(/[\\/?*:[\]]/g, '').trim();
                if (joinedNames) {
                    customerFilenamePart = ` - ${joinedNames}`;
                }
            }

            if (this.activeTab === 'dashboard') {
                const excelTable = document.querySelector("#dashboardExcelTable");
                if (excelTable) {
                    table = excelTable;
                    filename = 'Executive_Dashboard_Analytics_Report.xlsx';
                }
            } else if (this.activeTab === 'partner_statements' || reportType) {
                const type = reportType || 'partner_statement';
                if (type === 'partner_statement') {
                    const excelTable = document.querySelector("#partnerStatementExcelTable");
                    if (excelTable) {
                        table = excelTable;
                        filename = 'Partner_Statement.xlsx';
                    }
                } else if (type === 'profit_sharing_summary') {
                    const excelTable = document.querySelector("#profitSharingExcelTable");
                    if (excelTable) {
                        table = excelTable;
                        filename = 'Profit_Sharing_Summary.xlsx';
                    }
                } else if (type === 'distribution_history_log') {
                    const excelTable = document.querySelector("#distributionHistoryExcelTable");
                    if (excelTable) {
                        table = excelTable;
                        filename = 'Distribution_History_Log.xlsx';
                    }
                } else if (type === 'cancellation_charges') {
                    const excelTable = document.querySelector("#cancellationChargesExcelTable");
                    if (excelTable) {
                        table = excelTable;
                        filename = 'Cancellation_Charges_Report.xlsx';
                    }
                } else if (type === 'additional_work') {
                    const excelTable = document.querySelector("#additionalWorkExcelTable");
                    if (excelTable) {
                        table = excelTable;
                        filename = 'Additional_Work_Report.xlsx';
                    }
                }
            } else if (this.activeTab === 'cancellation' || this.activeTab === 'cancellation_charges') {
                const excelTable = document.querySelector("#cancellationChargesExcelTable");
                if (excelTable) {
                    table = excelTable;
                    filename = 'Cancellation_Charges_Report.xlsx';
                }
            } else if (this.activeTab === 'additional' || this.activeTab === 'additional_work') {
                const excelTable = document.querySelector("#additionalWorkExcelTable");
                if (excelTable) {
                    table = excelTable;
                    filename = 'Additional_Work_Report.xlsx';
                }
            } else if (this.activeTab === 'sales') {
                const excelTable = document.querySelector("#salesExcelTable");
                if (excelTable) {
                    table = excelTable;
                    filename = 'Sales_Booking_Report.xlsx';
                    isSales = true;
                }
            } else if (this.activeTab === 'emi_collections') {
                const excelTable = document.querySelector("#emiExcelTable");
                if (excelTable) {
                    table = excelTable;
                    filename = 'EMI_Collection_Report.xlsx';
                }
            } else if (this.activeTab === 'gst' || this.activeTab === 'gst_report') {
                const excelTable = document.querySelector("#gstExcelTable");
                if (excelTable) {
                    table = excelTable;
                    filename = 'GST_Statutory_Report.xlsx';
                }
            } else if (this.activeTab === 'cash_book') {
                const excelTable = document.querySelector("#cashBookExcelTable");
                if (excelTable) {
                    table = excelTable;
                    filename = 'Cash_Book_Analytics.xlsx';
                }
            } else if (this.activeTab === 'bank_reports') {
                const excelTable = document.querySelector("#bankExcelTable");
                if (excelTable) {
                    table = excelTable;
                    filename = 'Bank_Transaction_Statement.xlsx';
                }
            } else if (this.activeTab === 'sales_return') {
                const excelTable = document.querySelector("#saleReturnExcelTable");
                if (excelTable) {
                    table = excelTable;
                    filename = customerFilenamePart ? `Sales_Cancel_Report${customerFilenamePart}.xlsx` : 'Sales_Cancel_Report.xlsx';
                }
            } else if (this.activeTab === 'exchange_report') {
                const excelTable = document.querySelector("#exchangeExcelTable");
                if (excelTable) {
                    table = excelTable;
                    filename = customerFilenamePart ? `Unit_Exchange_Report${customerFilenamePart}.xlsx` : 'Unit_Exchange_Report.xlsx';
                }
            } else if (this.activeTab === 'loan_schedules') {
                const excelTable = document.querySelector("#loanScheduleExcelTable");
                if (excelTable) {
                    table = excelTable;
                    filename = 'Loan_Schedules_Report.xlsx';
                }
            } else if (this.activeTab === 'supplier_contractor') {
                if (typeof exportContractorExcel === 'function') {
                    exportContractorExcel();
                    return;
                }
                const excelTable = document.querySelector("#contractorExcelTable");
                if (excelTable) {
                    table = excelTable;
                    filename = 'Contractor_Statement_Report.xlsx';
                }
            } else if (this.activeTab === 'customer_ledger' || this.activeTab === 'customer_ledger_statement') {
                const excelTable = document.querySelector("#customerLedgerExcelTable");
                if (excelTable) {
                    table = excelTable;
                    if (customerNames.length === 1) {
                        const cleanCust = customerNames[0].replace(/[^a-zA-Z0-9_\-\s]/g, '').trim().replace(/\s+/g, '_');
                        filename = cleanCust + '_Ledger_Statement.xlsx';
                    } else if (customerNames.length > 1) {
                        filename = 'Customer_Ledger_Statement.xlsx';
                    } else {
                        const custNameBadge = document.querySelector("#customerBadgeName");
                        const rawCustName = custNameBadge ? custNameBadge.innerText.replace(/^Customer:\s*/i, '').trim() : '';
                        if (rawCustName && !rawCustName.includes('Customers Selected') && !rawCustName.includes('All Customers')) {
                            const cleanCust = rawCustName.replace(/[^a-zA-Z0-9_\-\s]/g, '').trim().replace(/\s+/g, '_');
                            filename = cleanCust + '_Ledger_Statement.xlsx';
                        } else {
                            filename = 'Customer_Ledger_Statement.xlsx';
                        }
                    }
                }
            }

            if (!table) {
                alert("No table available on this report tab to export.");
                return;
            }

            window.exportHtmlTableToExcel(table, filename, isSales, this.activeTab);
        },

        renderAllCharts() {
            // Render specific charts depending on the active tab
            
            // 16. DASHBOARD & MIS
            @if($activeTab === 'dashboard')
            if (this.activeTab === 'dashboard') {
                const sold = {{ $dashboardData['sold_units'] ?? 0 }};
                const unsold = {{ $dashboardData['unsold_units'] ?? 0 }};

                if (document.querySelector("#soldUnsoldChart")) {
                    new ApexCharts(document.querySelector("#soldUnsoldChart"), {
                        series: [sold, unsold],
                        labels: ['Sold Units', 'Unsold Units'],
                        chart: { type: 'donut', height: 230, fontFamily: 'Inter, sans-serif' },
                        colors: ['#059669', '#3b82f6'],
                        legend: { position: 'bottom', fontSize: '12px', fontWeight: 600, labels: { colors: '#64748b' } },
                        stroke: { width: 2, colors: ['#ffffff'] },
                        dataLabels: { enabled: true, style: { fontSize: '11px', fontWeight: 'bold' } },
                        plotOptions: {
                            pie: {
                                donut: {
                                    size: '65%',
                                    labels: {
                                        show: true,
                                        total: {
                                            show: true,
                                            label: 'Total Units',
                                            fontSize: '12px',
                                            fontWeight: 700,
                                            color: '#64748b'
                                        },
                                        value: {
                                            color: '#0f172a'
                                        }
                                    }
                                }
                            }
                        }
                    }).render();
                }

                if (document.querySelector("#collectionsExpectedChart")) {
                    new ApexCharts(document.querySelector("#collectionsExpectedChart"), {
                        series: [{
                            name: 'Amount (₹)',
                            data: [{{ $dashboardData['collections'] ?? 0 }}, {{ $dashboardData['outstanding'] ?? 0 }}]
                        }],
                        chart: { type: 'bar', height: 230, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                        colors: ['#10b981', '#f59e0b'],
                        plotOptions: {
                            bar: {
                                columnWidth: '45%',
                                borderRadius: 6,
                                distributed: true
                            }
                        },
                        legend: { show: false },
                        dataLabels: {
                            enabled: true,
                            formatter: function (val) {
                                return '₹' + new Intl.NumberFormat('en-IN').format(val);
                            },
                            style: { fontSize: '10px', fontWeight: 'bold' }
                        },
                        xaxis: {
                            categories: ['Total Collections', 'Outstanding'],
                            labels: { style: { colors: '#64748b', fontSize: '11px', fontWeight: '700' } }
                        },
                        yaxis: {
                            labels: {
                                style: { colors: '#64748b' },
                                formatter: function(val) {
                                    return '₹' + (val / 100000).toFixed(1) + 'L';
                                }
                            }
                        }
                    }).render();
                }

                // Profitability charts
                const projNames = [
                    @foreach($dashboardData['project_profitability'] as $row)
                        '{{ $row['project']->name }}',
                    @endforeach
                ];
                const actRevs = [
                    @foreach($dashboardData['project_profitability'] as $row)
                        {{ $row['actual_revenue'] }},
                    @endforeach
                ];
                const totCosts = [
                    @foreach($dashboardData['project_profitability'] as $row)
                        {{ $row['total_cost'] }},
                    @endforeach
                ];
                new ApexCharts(document.querySelector("#revenueCostChart"), {
                    series: [
                        { name: 'Actual Revenue', data: actRevs },
                        { name: 'Total Cost', data: totCosts }
                    ],
                    chart: { type: 'bar', height: 250, toolbar: { show: false } },
                    colors: ['#10b981', '#ef4444'],
                    plotOptions: { bar: { horizontal: false, columnWidth: '55%', borderRadius: 3 } },
                    xaxis: { categories: projNames }
                }).render();

                const margins = [
                    @foreach($dashboardData['project_profitability'] as $row)
                        {{ $row['margin'] }},
                    @endforeach
                ];
                new ApexCharts(document.querySelector("#profitMarginsChart"), {
                    series: [{ name: 'Profit Margin %', data: margins }],
                    chart: { type: 'line', height: 250, toolbar: { show: false } },
                    colors: ['#a38c29'],
                    stroke: { width: 3, curve: 'smooth' },
                    markers: { size: 4 },
                    yaxis: { labels: { formatter: (v) => v.toFixed(1) + '%' } },
                    xaxis: { categories: projNames }
                }).render();
            }
            @endif

            // 1. AVAILABILITY
            @if($activeTab === 'availability')
            if (this.activeTab === 'availability') {
                new ApexCharts(document.querySelector("#availabilityDistributionChart"), {
                    series: [
                        {{ $inventoryGrid->where('status', 'available')->count() }},
                        {{ $inventoryGrid->where('status', 'sold')->count() }},
                        {{ $inventoryGrid->where('status', 'booked')->count() }},
                        {{ $inventoryGrid->where('status', 'reserved')->count() }}
                    ],
                    labels: ['Available', 'Sold', 'Booked', 'Reserved'],
                    chart: { type: 'donut', height: 200 },
                    colors: ['#10b981', '#ef4444', '#f59e0b', '#3b82f6'],
                    legend: { position: 'bottom' }
                }).render();

                const unitTypeNames = {!! json_encode($groupedSummary->pluck('type')) !!};
                const unitTypeCounts = {!! json_encode($groupedSummary->pluck('nos')) !!};

                new ApexCharts(document.querySelector("#unitTypeDistributionChart"), {
                    series: [{
                        name: 'Units Count',
                        data: unitTypeCounts
                    }],
                    chart: { type: 'bar', height: 200, toolbar: { show: false } },
                    colors: ['#6366f1'],
                    plotOptions: { bar: { columnWidth: '40%', borderRadius: 4 } },
                    xaxis: { categories: unitTypeNames }
                }).render();
            }
            @endif

            // 2. SALES
            @if($activeTab === 'sales')
            if (this.activeTab === 'sales') {
                const sMonths  = {!! json_encode($salesChartData['months'] ?? []) !!};
                const sAmounts = {!! json_encode($salesChartData['amounts'] ?? []) !!};
                const sProjects = {!! json_encode($salesChartData['project_names'] ?? []) !!};
                const sCounts   = {!! json_encode($salesChartData['project_counts'] ?? []) !!};

                const monthlyChartEl = document.querySelector("#monthlySalesTrendChart");
                if (monthlyChartEl) {
                    new ApexCharts(monthlyChartEl, {
                        series: [{
                            name: 'Sales Value (₹)',
                            data: sAmounts
                        }],
                        chart: { type: 'area', height: 220, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                        colors: ['#a38c29'],
                        stroke: { curve: 'smooth', width: 3 },
                        fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
                        xaxis: { categories: sMonths },
                        yaxis: { labels: { formatter: (v) => '₹' + (v >= 10000000 ? (v/10000000).toFixed(1)+'Cr' : (v >= 100000 ? (v/100000).toFixed(1)+'L' : (v/1000).toFixed(0)+'K')) } },
                        tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } }
                    }).render();
                }

                const projectChartEl = document.querySelector("#salesByProjectChart");
                if (projectChartEl) {
                    new ApexCharts(projectChartEl, {
                        series: [{
                            name: 'Active Sales Count',
                            data: sCounts
                        }],
                        chart: { type: 'bar', height: 220, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                        colors: ['#f97316'],
                        plotOptions: { bar: { columnWidth: '45%', borderRadius: 4 } },
                        xaxis: { categories: sProjects.length ? sProjects : ['No Projects'] },
                        tooltip: { y: { formatter: (v) => v + ' Units Sold' } }
                    }).render();
                }
            }
            @endif

            // 3. EMI & COLLECTIONS
            @if($activeTab === 'emi_collections')
            if (this.activeTab === 'emi_collections') {
                const emiMonths  = {!! json_encode($emiChartData['months'] ?? []) !!};
                const emiAmounts = {!! json_encode($emiChartData['amounts'] ?? []) !!};

                new ApexCharts(document.querySelector("#emiOutstandingCollectionChart"), {
                    series: [{{ $emiCollectionsSummary['total_received'] ?? 0 }}, {{ $emiCollectionsSummary['outstanding'] ?? 0 }}],
                    labels: ['Collected', 'Outstanding'],
                    chart: { type: 'donut', height: 200, fontFamily: 'Inter, sans-serif' },
                    colors: ['#10b981', '#f43f5e'],
                    legend: { position: 'bottom', fontSize: '11px', fontWeight: 600 },
                    dataLabels: { formatter: (val) => val.toFixed(1) + '%' },
                    tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } },
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '65%',
                                labels: {
                                    show: true,
                                    total: {
                                        show: true,
                                        label: 'Total Value',
                                        formatter: (w) => '₹' + (w.globals.seriesTotals.reduce((a, b) => a + b, 0) / 100000).toFixed(1) + 'L'
                                    }
                                }
                            }
                        }
                    }
                }).render();

                new ApexCharts(document.querySelector("#emiCollectionTrendChart"), {
                    series: [{
                        name: 'Monthly Collections (₹)',
                        data: emiAmounts
                    }],
                    chart: { type: 'area', height: 200, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                    colors: ['#3b82f6'],
                    stroke: { curve: 'smooth', width: 2.5 },
                    fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
                    xaxis: { categories: emiMonths },
                    yaxis: { labels: { formatter: (v) => '₹' + (v >= 100000 ? (v/100000).toFixed(1)+'L' : (v/1000).toFixed(0)+'K') } },
                    tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } }
                }).render();
            }
            @endif

            // 4. CUSTOMER LEDGER
            @if($activeTab === 'customer_ledger')
            if (this.activeTab === 'customer_ledger' && document.querySelector("#customerPaymentHistoryChart")) {
                const customerCredits = {!! json_encode(($ledgerEntries ?? collect())->where('credit', '>', 0)->pluck('credit')->map(fn($v) => (float)$v)->values()) !!};
                const customerDates   = {!! json_encode(($ledgerEntries ?? collect())->where('credit', '>', 0)->pluck('date')->values()) !!};
                new ApexCharts(document.querySelector("#customerPaymentHistoryChart"), {
                    series: [{
                        name: 'Receipt Payments (₹)',
                        data: customerCredits.length ? customerCredits : [0]
                    }],
                    chart: { type: 'bar', height: 140, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                    colors: ['#10b981'],
                    plotOptions: { bar: { columnWidth: '45%', borderRadius: 3 } },
                    xaxis: { categories: customerDates.length ? customerDates : ['No Payments'] },
                    yaxis: { labels: { formatter: (v) => '₹' + (v >= 100000 ? (v/100000).toFixed(1)+'L' : (v/1000).toFixed(0)+'K') } },
                    tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } }
                }).render();
            }
            @endif

            // 5. CASH BOOK — Partner Analytics Dashboard
            @if($activeTab === 'cash_book')
            if (this.activeTab === 'cash_book') {
                // Monthly collections bar chart
                const cbMonthlyLabels  = {!! json_encode(array_column($cashBookChartData['monthly'], 'label')) !!};
                const cbMonthlyAmounts = {!! json_encode(array_column($cashBookChartData['monthly'], 'amount')) !!};
                new ApexCharts(document.querySelector("#cbMonthlyChart"), {
                    series: [{ name: 'Collections', data: cbMonthlyAmounts }],
                    chart: { type: 'bar', height: 220, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                    colors: ['#a38c29'],
                    plotOptions: { bar: { columnWidth: '55%', borderRadius: 4 } },
                    dataLabels: { enabled: false },
                    xaxis: {
                        categories: cbMonthlyLabels,
                        labels: { style: { fontSize: '9px', fontWeight: 600 } }
                    },
                    yaxis: {
                        labels: {
                            formatter: (v) => '₹' + (v >= 100000 ? (v/100000).toFixed(1)+'L' : (v >= 1000 ? (v/1000).toFixed(0)+'K' : v))
                        }
                    },
                    grid: { borderColor: '#f1f5f9' },
                    tooltip: { y: { formatter: (v) => '₹' + v.toLocaleString('en-IN') } }
                }).render();

                // Payment mode donut
                const cbModeLabels  = {!! json_encode($cashBookChartData['payment_modes']->pluck('payment_mode')->map(fn($m) => $m ?? '-')) !!};
                const cbModeAmounts = {!! json_encode($cashBookChartData['payment_modes']->pluck('total')->map(fn($v) => (float)$v)) !!};
                if (cbModeLabels.length > 0) {
                    new ApexCharts(document.querySelector("#cbPaymentModeChart"), {
                        series: cbModeAmounts,
                        labels: cbModeLabels,
                        chart: { type: 'donut', height: 220, fontFamily: 'Inter, sans-serif' },
                        colors: ['#10b981', '#3b82f6', '#f59e0b', '#8b5cf6', '#f97316'],
                        legend: { position: 'bottom', fontSize: '10px', fontWeight: 600 },
                        dataLabels: { formatter: (val) => val.toFixed(1) + '%' },
                        tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } },
                        plotOptions: {
                            pie: {
                                donut: {
                                    size: '72%',
                                    labels: {
                                        show: true,
                                        name: { fontSize: '10px', fontWeight: 600, color: '#64748b' },
                                        value: { fontSize: '11px', fontWeight: 700, color: '#0f172a' },
                                        total: {
                                            show: true,
                                            label: 'Total',
                                            fontSize: '10px',
                                            fontWeight: 600,
                                            color: '#64748b',
                                            formatter: (w) => {
                                                const total = w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                                if (total >= 10000000) return '₹' + (total / 10000000).toFixed(2) + ' Cr';
                                                if (total >= 100000) return '₹' + (total / 100000).toFixed(2) + ' L';
                                                return '₹' + total.toLocaleString('en-IN');
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }).render();
                }

                // Daily trend line chart (last 30 days)
                const cbDailyLabels  = {!! json_encode(array_column($cashBookChartData['daily'], 'label')) !!};
                const cbDailyAmounts = {!! json_encode(array_column($cashBookChartData['daily'], 'amount')) !!};
                new ApexCharts(document.querySelector("#cbDailyTrendChart"), {
                    series: [{ name: 'Daily Collections', data: cbDailyAmounts }],
                    chart: { type: 'area', height: 200, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                    colors: ['#3b82f6'],
                    stroke: { curve: 'smooth', width: 2 },
                    fill: {
                        type: 'gradient',
                        gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.05, stops: [0, 100] }
                    },
                    dataLabels: { enabled: false },
                    xaxis: {
                        categories: cbDailyLabels,
                        labels: { rotate: -45, style: { fontSize: '8px' }, show: cbDailyLabels.length <= 15 }
                    },
                    yaxis: { labels: { formatter: (v) => '₹' + (v >= 1000 ? (v/1000).toFixed(0)+'K' : v) } },
                    grid: { borderColor: '#f1f5f9' },
                    tooltip: { y: { formatter: (v) => '₹' + v.toLocaleString('en-IN') } }
                }).render();

                // Partner-wise donut chart
                const cbPartnerLabels  = {!! json_encode($cashBookChartData['partner_wise']->map(fn($r) => $r->partner?->name ?? '-')) !!};
                const cbPartnerAmounts = {!! json_encode($cashBookChartData['partner_wise']->pluck('total')->map(fn($v) => (float)$v)) !!};
                if (cbPartnerLabels.length > 0) {
                    new ApexCharts(document.querySelector("#cbPartnerDonutChart"), {
                        series: cbPartnerAmounts,
                        labels: cbPartnerLabels,
                        chart: { type: 'donut', height: 200, fontFamily: 'Inter, sans-serif' },
                        colors: ['#a38c29', '#10b981', '#3b82f6', '#f97316', '#8b5cf6'],
                        legend: { position: 'bottom', fontSize: '10px', fontWeight: 600 },
                        dataLabels: { formatter: (val) => val.toFixed(1) + '%' },
                        tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } },
                        plotOptions: {
                            pie: {
                                donut: {
                                    size: '72%',
                                    labels: {
                                        show: true,
                                        name: { fontSize: '10px', fontWeight: 600, color: '#64748b', offsetY: -2 },
                                        value: { fontSize: '11px', fontWeight: 700, color: '#0f172a', offsetY: 2 },
                                        total: {
                                            show: true,
                                            label: 'Total',
                                            fontSize: '10px',
                                            fontWeight: 600,
                                            color: '#64748b',
                                            formatter: (w) => {
                                                const total = w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                                if (total >= 10000000) return '₹' + (total / 10000000).toFixed(2) + ' Cr';
                                                if (total >= 100000) return '₹' + (total / 100000).toFixed(2) + ' L';
                                                return '₹' + total.toLocaleString('en-IN');
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }).render();
                }

                // Partner comparison bar chart (if multiple partners)
                @if($cashBookChartData['partner_wise']->count() > 1)
                const cbPartnerBarEl = document.querySelector("#cbPartnerBarChart");
                if (cbPartnerBarEl) {
                    new ApexCharts(cbPartnerBarEl, {
                        series: [{ name: 'Total Received', data: cbPartnerAmounts }],
                        chart: { type: 'bar', height: 180, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                        colors: ['#a38c29', '#10b981', '#3b82f6', '#f97316'],
                        plotOptions: { bar: { horizontal: true, borderRadius: 4, dataLabels: { position: 'top' } } },
                        dataLabels: {
                            enabled: true,
                            formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN'),
                            style: { fontSize: '9px', colors: ['#475569'] },
                            offsetX: 5
                        },
                        xaxis: {
                            categories: cbPartnerLabels,
                            labels: { formatter: (v) => '₹' + (v >= 100000 ? (v/100000).toFixed(1)+'L' : (v/1000).toFixed(0)+'K') }
                        },
                        grid: { borderColor: '#f1f5f9' },
                        tooltip: { y: { formatter: (v) => '₹' + v.toLocaleString('en-IN') } }
                    }).render();
                }
                @endif
            }
            @endif

            // 6. BANK REPORTS
            @if($activeTab === 'bank_reports')
            if (this.activeTab === 'bank_reports') {
                const bankMonths  = {!! json_encode($bankChartData['months'] ?? []) !!};
                const bankAmounts = {!! json_encode($bankChartData['amounts'] ?? []) !!};
                new ApexCharts(document.querySelector("#bankTransactionsChart"), {
                    series: [{
                        name: 'Bank Clearances',
                        data: bankAmounts
                    }],
                    chart: { type: 'area', height: 180, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                    colors: ['#3b82f6'],
                    stroke: { curve: 'smooth', width: 2.5 },
                    fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
                    xaxis: { categories: bankMonths },
                    yaxis: { labels: { formatter: (v) => '₹' + (v >= 100000 ? (v/100000).toFixed(1)+'L' : (v/1000).toFixed(0)+'K') } },
                    tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } }
                }).render();
            }
            @endif

            // 7. PARTNER STATEMENTS
            @if($activeTab === 'partner_statements')
            if (this.activeTab === 'partner_statements') {
                const partnerMonths  = {!! json_encode($partnerChartData['months'] ?? []) !!};
                const partnerAmounts = {!! json_encode($partnerChartData['amounts'] ?? []) !!};
                const pLabels = {!! json_encode($partnerChartData['partner_labels'] ?? []) !!};
                const pTotals = {!! json_encode($partnerChartData['partner_totals'] ?? []) !!};

                new ApexCharts(document.querySelector("#partnerStatementsChart"), {
                    series: [{
                        name: 'Capital Outflow Allocated',
                        data: partnerAmounts
                    }],
                    chart: { type: 'bar', height: 210, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                    colors: ['#a38c29'],
                    plotOptions: {
                        bar: {
                            columnWidth: '32%',
                            borderRadius: 6,
                            dataLabels: { position: 'top' }
                        }
                    },
                    dataLabels: {
                        enabled: true,
                        formatter: (v) => v > 0 ? '₹' + (v >= 100000 ? (v/100000).toFixed(1)+'L' : (v/1000).toFixed(0)+'K') : '',
                        offsetY: -20,
                        style: { fontSize: '10px', fontWeight: 700, colors: ['#a38c29'] }
                    },
                    xaxis: {
                        categories: partnerMonths,
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                        labels: { style: { colors: '#64748b', fontSize: '10px', fontWeight: 600 } }
                    },
                    yaxis: {
                        labels: {
                            formatter: (v) => '₹' + (v >= 100000 ? (v/100000).toFixed(1)+'L' : (v >= 1000 ? (v/1000).toFixed(0)+'K' : v)),
                            style: { colors: '#94a3b8', fontSize: '10px' }
                        }
                    },
                    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                    tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } }
                }).render();

                if (pLabels.length > 0 && document.querySelector("#partnerDistributionChart")) {
                    new ApexCharts(document.querySelector("#partnerDistributionChart"), {
                        series: pTotals,
                        labels: pLabels,
                        chart: { type: 'donut', height: 210, fontFamily: 'Inter, sans-serif' },
                        colors: ['#a38c29', '#10b981', '#3b82f6', '#f97316', '#8b5cf6'],
                        legend: { position: 'bottom', fontSize: '10px', fontWeight: 600 },
                        dataLabels: { formatter: (val) => val.toFixed(1) + '%' },
                        tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } },
                        plotOptions: {
                            pie: {
                                donut: {
                                    size: '65%',
                                    labels: {
                                        show: true,
                                        total: {
                                            show: true,
                                            label: 'Total Outflow',
                                            formatter: (w) => '₹' + (w.globals.seriesTotals.reduce((a, b) => a + b, 0) / 100000).toFixed(1) + 'L'
                                        }
                                    }
                                }
                            }
                        }
                    }).render();
                }
            }
            @endif

            // 8. SUPPLIER & CONTRACTOR
            @if($activeTab === 'supplier_contractor')
            if (this.activeTab === 'supplier_contractor' && document.querySelector("#supplierPayablesChart")) {
                const supplierLabels = {!! json_encode($supplierChartData['labels'] ?? []) !!};
                const supplierDues   = {!! json_encode($supplierChartData['dues'] ?? []) !!};
                const supplierPaids  = {!! json_encode($supplierChartData['paids'] ?? []) !!};
                new ApexCharts(document.querySelector("#supplierPayablesChart"), {
                    series: [
                        { name: 'Net Approved Dues', data: supplierDues },
                        { name: 'Paid Amount', data: supplierPaids }
                    ],
                    chart: { 
                        type: 'bar', 
                        height: 200, 
                        toolbar: { show: false }, 
                        fontFamily: 'Inter, sans-serif',
                        animations: { enabled: true, easing: 'easeinout', speed: 600 }
                    },
                    colors: ['#f97316', '#10b981'],
                    dataLabels: { enabled: false },
                    stroke: { show: true, width: 2, colors: ['transparent'] },
                    plotOptions: { 
                        bar: { 
                            horizontal: false,
                            columnWidth: supplierLabels.length <= 2 ? '22%' : (supplierLabels.length <= 5 ? '34%' : '50%'), 
                            borderRadius: 6,
                            borderRadiusApplication: 'end'
                        } 
                    },
                    xaxis: { 
                        categories: supplierLabels.length ? supplierLabels : ['No Contractors'],
                        labels: {
                            style: { colors: '#64748b', fontSize: '11px', fontWeight: 700 }
                        },
                        axisBorder: { show: true, color: '#e2e8f0' }
                    },
                    yaxis: { 
                        labels: { 
                            style: { colors: '#64748b', fontSize: '11px', fontWeight: 600 },
                            formatter: (v) => '₹' + (v >= 10000000 ? (v/10000000).toFixed(2)+'Cr' : (v >= 100000 ? (v/100000).toFixed(1)+'L' : (v/1000).toFixed(0)+'K')) 
                        } 
                    },
                    grid: { 
                        borderColor: '#f1f5f9',
                        strokeDashArray: 4,
                        xaxis: { lines: { show: false } },
                        yaxis: { lines: { show: true } }
                    },
                    tooltip: { 
                        theme: 'dark',
                        y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) } 
                    },
                    legend: {
                        position: 'top',
                        horizontalAlign: 'right',
                        fontSize: '11px',
                        fontWeight: 700,
                        labels: { colors: '#475569' },
                        markers: { radius: 12 }
                    }
                }).render();
            }
            @endif

            // 9. SALES RETURN
            @if($activeTab === 'sales_return')
            if (this.activeTab === 'sales_return') {
                const retMonths  = {!! json_encode($salesReturnChartData['months'] ?? []) !!};
                const retFees    = {!! json_encode($salesReturnChartData['fees'] ?? []) !!};
                const retRefunds = {!! json_encode($salesReturnChartData['refunds'] ?? []) !!};
                const totalFee   = {{ $salesReturnChartData['total_fee'] ?? 0 }};
                const totalRefund = {{ $salesReturnChartData['total_refund'] ?? 0 }};

                if (document.querySelector("#salesReturnChart")) {
                    window.__salesReturnAreaChart = new ApexCharts(document.querySelector("#salesReturnChart"), {
                        series: [
                            { name: 'Cancellation Fees Retained (₹)', data: retFees },
                            { name: 'Refund Amount Payable (₹)', data: retRefunds }
                        ],
                        chart: { 
                            type: 'area', 
                            height: 180, 
                            toolbar: { show: false }, 
                            fontFamily: 'Inter, sans-serif',
                            sparkline: { enabled: false }
                        },
                        colors: ['#ef4444', '#00b074'],
                        stroke: { curve: 'smooth', width: [2.5, 2.5] },
                        fill: { 
                            type: 'gradient', 
                            gradient: { 
                                shadeIntensity: 1, 
                                opacityFrom: 0.35, 
                                opacityTo: 0.03, 
                                stops: [0, 90, 100] 
                            } 
                        },
                        dataLabels: { enabled: false },
                        xaxis: { 
                            categories: retMonths,
                            labels: { show: false },
                            axisBorder: { show: false },
                            axisTicks: { show: false }
                        },
                        yaxis: { 
                            show: false 
                        },
                        legend: { 
                            show: false 
                        },
                        grid: { 
                            show: false,
                            padding: { top: 6, right: 10, bottom: 0, left: 10 }
                        },
                        tooltip: { 
                            y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } 
                        }
                    });
                    window.__salesReturnAreaChart.render();
                }

                if (document.querySelector("#salesReturnDonutChart")) {
                    window.__salesReturnDonutChart = new ApexCharts(document.querySelector("#salesReturnDonutChart"), {
                        series: [totalFee, totalRefund],
                        labels: ['Cancellation Fee Retained', 'Refund Payable'],
                        chart: { 
                            type: 'donut', 
                            height: 180, 
                            fontFamily: 'Inter, sans-serif' 
                        },
                        colors: ['#ef4444', '#00b074'],
                        legend: { 
                            show: false 
                        },
                        dataLabels: { 
                            enabled: true,
                            formatter: (val) => val.toFixed(1) + '%',
                            style: { fontSize: '10px', fontWeight: 'bold', colors: ['#ffffff'] },
                            dropShadow: { enabled: false }
                        },
                        tooltip: { 
                            y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } 
                        },
                        plotOptions: {
                            pie: {
                                donut: {
                                    size: '70%',
                                    labels: {
                                        show: true,
                                        name: {
                                            show: true,
                                            fontSize: '11px',
                                            fontWeight: 600,
                                            color: '#64748b',
                                            offsetY: -3
                                        },
                                        value: {
                                            show: true,
                                            fontSize: '17px',
                                            fontWeight: 800,
                                            color: '#0f172a',
                                            offsetY: 3,
                                            formatter: (val) => {
                                                const total = (window.__salesReturnDonutChart ? (window.__salesReturnDonutChart.w?.globals?.seriesTotals || []).reduce((a, b) => a + b, 0) : (totalFee + totalRefund));
                                                if (total >= 10000000) return '₹' + (total / 10000000).toFixed(1) + 'Cr';
                                                if (total >= 100000) return '₹' + (total / 100000).toFixed(1) + 'L';
                                                if (total >= 1000) return '₹' + (total / 1000).toFixed(1) + 'K';
                                                return '₹' + total.toLocaleString('en-IN');
                                            }
                                        },
                                        total: {
                                            show: true,
                                            label: 'Total Value',
                                            fontSize: '11px',
                                            fontWeight: 600,
                                            color: '#64748b',
                                            formatter: (w) => {
                                                const total = w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                                if (total >= 10000000) return '₹' + (total / 10000000).toFixed(1) + 'Cr';
                                                if (total >= 100000) return '₹' + (total / 100000).toFixed(1) + 'L';
                                                if (total >= 1000) return '₹' + (total / 1000).toFixed(1) + 'K';
                                                return '₹' + total.toLocaleString('en-IN');
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    });
                    window.__salesReturnDonutChart.render();
                }
            }
            @endif

            // 10. EXCHANGE REPORT
            @if($activeTab === 'exchange_report')
            if (this.activeTab === 'exchange_report') {
                const exMonths   = {!! json_encode($exchangeChartData['months'] ?? []) !!};
                const exEquities = {!! json_encode($exchangeChartData['equities'] ?? []) !!};
                if (document.querySelector("#unitExchangesChart")) {
                    window.__exchangeAreaChart = new ApexCharts(document.querySelector("#unitExchangesChart"), {
                        series: [{
                            name: 'Transferred Equity Applied (₹)',
                            data: exEquities
                        }],
                        chart: { 
                            type: 'area', 
                            height: 175, 
                            toolbar: { show: false }, 
                            fontFamily: 'Inter, sans-serif',
                            sparkline: { enabled: false },
                            animations: { enabled: true }
                        },
                        colors: ['#2563eb'],
                        stroke: { curve: 'smooth', width: 2.5 },
                        fill: { 
                            type: 'gradient', 
                            gradient: { 
                                shadeIntensity: 1, 
                                opacityFrom: 0.35, 
                                opacityTo: 0.03, 
                                stops: [0, 90, 100] 
                            } 
                        },
                        dataLabels: { enabled: false },
                        xaxis: { 
                            categories: exMonths,
                            labels: { 
                                show: true,
                                style: {
                                    fontSize: '10px',
                                    fontWeight: 600,
                                    colors: '#64748b'
                                }
                            },
                            axisBorder: { show: false },
                            axisTicks: { show: false }
                        },
                        yaxis: { 
                            show: false 
                        },
                        legend: { 
                            show: false 
                        },
                        grid: { 
                            show: true,
                            borderColor: '#f1f5f9',
                            strokeDashArray: 3,
                            padding: { top: 6, right: 15, bottom: 0, left: 15 }
                        },
                        tooltip: { 
                            y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) } 
                        }
                    });
                    window.__exchangeAreaChart.render();
                }
            }
            @endif

            // 11. PETTY CASH
            @if($activeTab === 'petty_cash')
            if (this.activeTab === 'petty_cash') {
                const pcMonths  = {!! json_encode($pettyCashChartData['months'] ?? []) !!};
                const pcAmounts = {!! json_encode($pettyCashChartData['amounts'] ?? []) !!};
                const pcCustLabels = {!! json_encode($pettyCashChartData['cust_labels'] ?? []) !!};
                const pcCustTotals = {!! json_encode($pettyCashChartData['cust_totals'] ?? []) !!};

                if (pcCustLabels.length > 0 && document.querySelector("#pettyCashCustomerChart")) {
                    new ApexCharts(document.querySelector("#pettyCashCustomerChart"), {
                        series: pcCustTotals,
                        labels: pcCustLabels,
                        chart: { type: 'donut', height: 210, fontFamily: 'Inter, sans-serif' },
                        colors: ['#f59e0b', '#10b981', '#3b82f6', '#8b5cf6', '#a38c29'],
                        legend: { position: 'bottom', fontSize: '10px', fontWeight: 600 },
                        dataLabels: { formatter: (val) => val.toFixed(1) + '%' },
                        tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } },
                        plotOptions: {
                            pie: {
                                donut: {
                                    size: '65%',
                                    labels: {
                                        show: true,
                                        total: {
                                            show: true,
                                            label: 'Total Inflow',
                                            formatter: (w) => '₹' + (w.globals.seriesTotals.reduce((a, b) => a + b, 0) / 100000).toFixed(1) + 'L'
                                        }
                                    }
                                }
                            }
                        }
                    }).render();
                }

                if (document.querySelector("#pettyCashChart")) {
                    new ApexCharts(document.querySelector("#pettyCashChart"), {
                        series: [{
                            name: 'Cash Collections',
                            data: pcAmounts
                        }],
                        chart: { type: 'bar', height: 210, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                        colors: ['#a38c29'],
                        plotOptions: {
                            bar: {
                                columnWidth: '32%',
                                borderRadius: 6,
                                dataLabels: { position: 'top' }
                            }
                        },
                        dataLabels: {
                            enabled: true,
                            formatter: (v) => v > 0 ? '₹' + (v >= 100000 ? (v/100000).toFixed(1)+'L' : (v/1000).toFixed(0)+'K') : '',
                            offsetY: -20,
                            style: { fontSize: '10px', fontWeight: 700, colors: ['#a38c29'] }
                        },
                        xaxis: {
                            categories: pcMonths,
                            axisBorder: { show: false },
                            axisTicks: { show: false },
                            labels: { style: { colors: '#64748b', fontSize: '10px', fontWeight: 600 } }
                        },
                        yaxis: {
                            labels: {
                                formatter: (v) => '₹' + (v >= 100000 ? (v/100000).toFixed(1)+'L' : (v >= 1000 ? (v/1000).toFixed(0)+'K' : v)),
                                style: { colors: '#94a3b8', fontSize: '10px' }
                            }
                        },
                        grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                        tooltip: {
                            y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') }
                        }
                    }).render();
                }
            }
            @endif

            // 12. BANK LOAN EMI
            @if($activeTab === 'loan_schedules')
            if (this.activeTab === 'loan_schedules') {
                const el = document.querySelector("#bankLoanEmiChart");
                if (el) {
                    const lMonths     = {!! json_encode($loanChartData['months'] ?? []) !!};
                    const lPrincipals = {!! json_encode($loanChartData['principals'] ?? []) !!};
                    const lInterests  = {!! json_encode($loanChartData['interests'] ?? []) !!};
                    new ApexCharts(el, {
                        series: [
                            { name: 'Principal Component', data: lPrincipals },
                            { name: 'Interest Component', data: lInterests }
                        ],
                        chart: { type: 'bar', height: 210, stacked: true, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                        colors: ['#3b82f6', '#ef4444'],
                        dataLabels: { enabled: false },
                        plotOptions: { bar: { columnWidth: '30%', borderRadius: 4 } },
                        xaxis: { categories: lMonths },
                        yaxis: { labels: { formatter: (v) => '₹' + (v >= 100000 ? (v/100000).toFixed(1)+'L' : (v >= 1000 ? (v/1000).toFixed(0)+'K' : v)) } },
                        grid: { borderColor: '#f1f5f9' },
                        tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } }
                    }).render();
                }
            }
            @endif

            // 13. TRIAL BALANCE
            @if($activeTab === 'trial_balance')
            if (this.activeTab === 'trial_balance') {
                new ApexCharts(document.querySelector("#trialBalanceChart"), {
                    series: [
                        { name: 'Total Debit', data: [{{ $trialBalanceEntries['grand_total_debit'] ?? 0 }}] },
                        { name: 'Total Credit', data: [{{ $trialBalanceEntries['grand_total_credit'] ?? 0 }}] }
                    ],
                    chart: { type: 'bar', height: 140, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                    colors: ['#3b82f6', '#10b981'],
                    dataLabels: { enabled: false },
                    plotOptions: { bar: { horizontal: true, barHeight: '35%', borderRadius: 4 } },
                    xaxis: { labels: { formatter: (v) => '₹' + (v >= 10000000 ? (v/10000000).toFixed(1)+'Cr' : (v/100000).toFixed(1)+'L') } },
                    grid: { borderColor: '#f1f5f9' },
                    tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } }
                }).render();
            }
            @endif

            // 14. PROFIT & LOSS
            @if($activeTab === 'profit_loss')
            if (this.activeTab === 'profit_loss') {
                const revenue = {{ $profitLossEntries['revenue'] ?? 0 }};
                const cost = {{ ($profitLossEntries['brokerage'] ?? 0) + ($profitLossEntries['financing'] ?? 0) + ($profitLossEntries['site_expenses'] ?? 0) }};
                new ApexCharts(document.querySelector("#profitLossMixChart"), {
                    series: [revenue, cost],
                    labels: ['Revenue', 'Expenses'],
                    chart: { type: 'donut', height: 180 },
                    colors: ['#10b981', '#f43f5e'],
                    legend: { position: 'bottom' }
                }).render();
            }
            @endif





            // 15.5 GST & TAX REPORT
            @if($activeTab === 'gst' || $activeTab === 'gst_report')
            if (this.activeTab === 'gst' || this.activeTab === 'gst_report') {
                const totalCgst = {{ $gstStats['total_cgst'] ?? 0 }};
                const totalSgst = {{ $gstStats['total_sgst'] ?? 0 }};
                const totalIgst = {{ $gstStats['total_igst'] ?? 0 }};
                const outputTax = {{ $gstStats['output_tax'] ?? 0 }};
                const inputTax  = {{ $gstStats['input_tax'] ?? 0 }};

                const trendMonths = {!! json_encode($gstStats['trend_months'] ?? []) !!};
                const outputTrend = {!! json_encode($gstStats['output_trend'] ?? []) !!};
                const inputTrend  = {!! json_encode($gstStats['input_trend'] ?? []) !!};

                const donutSeries = (totalCgst + totalSgst + totalIgst) > 0 ? [totalCgst, totalSgst, totalIgst] : [0, 0, 0];

                // 1. Donut Chart - GST Summary (by Tax Type)
                if (document.querySelector("#gstTaxTypeDonutChart")) {
                    new ApexCharts(document.querySelector("#gstTaxTypeDonutChart"), {
                        series: donutSeries,
                        labels: ['CGST', 'SGST', 'IGST'],
                        chart: { type: 'donut', height: 210, fontFamily: 'Inter, sans-serif' },
                        colors: ['#a38c29', '#10b981', '#3b82f6'],
                        legend: { show: false },
                        dataLabels: { enabled: (totalCgst + totalSgst + totalIgst) > 0, formatter: (val) => val.toFixed(1) + '%' },
                        tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } },
                        plotOptions: {
                            pie: {
                                donut: {
                                    size: '68%',
                                    labels: {
                                        show: true,
                                        total: {
                                            show: true,
                                            label: 'Output Tax',
                                            formatter: () => '₹' + (outputTax >= 100000 ? (outputTax/100000).toFixed(2)+'L' : (outputTax >= 1000 ? (outputTax/1000).toFixed(2)+'K' : outputTax.toFixed(2)))
                                        }
                                    }
                                }
                            }
                        }
                    }).render();
                }

                // 2. Donut Chart - ITC Summary
                if (document.querySelector("#gstItcDonutChart")) {
                    new ApexCharts(document.querySelector("#gstItcDonutChart"), {
                        series: [inputTax, 0],
                        labels: ['ITC Availed', 'ITC Reversed'],
                        chart: { type: 'donut', height: 210, fontFamily: 'Inter, sans-serif' },
                        colors: ['#a38c29', '#64748b'],
                        legend: { show: false },
                        dataLabels: { enabled: inputTax > 0, formatter: (val) => val.toFixed(1) + '%' },
                        tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } },
                        plotOptions: {
                            pie: {
                                donut: {
                                    size: '68%',
                                    labels: {
                                        show: true,
                                        total: {
                                            show: true,
                                            label: 'Total ITC',
                                            formatter: () => '₹' + (inputTax >= 100000 ? (inputTax/100000).toFixed(2)+'L' : (inputTax >= 1000 ? (inputTax/1000).toFixed(2)+'K' : inputTax.toFixed(2)))
                                        }
                                    }
                                }
                            }
                        }
                    }).render();
                }

                // 3. Spline Line Chart - GST Trend (Monthly)
                if (document.querySelector("#gstTrendLineChart")) {
                    new ApexCharts(document.querySelector("#gstTrendLineChart"), {
                        series: [
                            { name: 'Output Tax', data: outputTrend },
                            { name: 'Input Tax Credit', data: inputTrend }
                        ],
                        chart: { type: 'line', height: 210, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
                        colors: ['#a38c29', '#10b981'],
                        stroke: { curve: 'smooth', width: 3 },
                        markers: { size: 4, hover: { size: 6 } },
                        xaxis: { categories: trendMonths, labels: { style: { colors: '#64748b', fontSize: '10px' } } },
                        yaxis: { labels: { formatter: (v) => '₹' + (v >= 100000 ? (v/100000).toFixed(1)+'L' : (v >= 1000 ? (v/1000).toFixed(0)+'K' : v)) } },
                        grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
                        legend: { position: 'top', horizontalAlign: 'right', fontSize: '11px', fontWeight: 600 },
                        tooltip: { y: { formatter: (v) => '₹' + parseFloat(v).toLocaleString('en-IN') } }
                    }).render();
                }
            }
            @endif

            // 16. BALANCE SHEET
            @if($activeTab === 'balance_sheet')
            if (this.activeTab === 'balance_sheet') {
                const assetsSum = {{ $balanceSheetEntries['assets']['total'] ?? 0 }};
                const liabilitiesSum = {{ $balanceSheetEntries['liabilities_and_equity']['total'] ?? 0 }};
                new ApexCharts(document.querySelector("#balanceSheetRatioChart"), {
                    series: [{
                        name: 'Value',
                        data: [assetsSum, liabilitiesSum]
                    }],
                    chart: { type: 'bar', height: 140, toolbar: { show: false } },
                    colors: ['#10b981', '#f43f5e'],
                    plotOptions: { bar: { columnWidth: '50%', borderRadius: 4 } },
                    xaxis: { categories: ['Total Assets', 'Total Liabilities & Equity'] }
                }).render();
            }
            @endif
        }
    };
}
</script>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    .max-w-\[1800px\], .max-w-\[1800px\] * {
        visibility: visible;
    }
    .max-w-\[1800px\] {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    button, input, select, a, .print-hidden, .print\:hidden, [class*="print-hidden"] {
        display: none !important;
    }
}
</style>
