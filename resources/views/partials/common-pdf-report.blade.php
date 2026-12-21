{{-- Common Reusable ERP Standard PDF Generator (A4 Header, Footer, Page X of Y, KPI Cards, AutoTable) --}}
<script>
(function () {
    if (window.ErpPdfReport) return;

    function loadScriptOnce(src, checkFn) {
        return new Promise((resolve, reject) => {
            if (checkFn()) {
                resolve();
                return;
            }
            const existing = document.querySelector(`script[src="${src}"]`);
            if (existing) {
                existing.addEventListener('load', () => resolve(), { once: true });
                existing.addEventListener('error', () => reject(new Error('Failed to load ' + src)), { once: true });
                // In case script already finished loading before listener attached
                setTimeout(() => { if (checkFn()) resolve(); }, 300);
                return;
            }
            const s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = () => resolve();
            s.onerror = () => reject(new Error('Failed to load ' + src));
            document.head.appendChild(s);
        });
    }

    async function ensurePdfLibraries() {
        await loadScriptOnce(
            'https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js',
            () => !!(window.jspdf && window.jspdf.jsPDF)
        );
        await loadScriptOnce(
            'https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js',
            () => !!(window.jspdf && window.jspdf.jsPDF && window.jspdf.jsPDF.API && window.jspdf.jsPDF.API.autoTable)
        );
    }

    function escHtml(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    const COMMON_PDF_THEME = {
        organizationName: @js(config('app.name')),
        showHeaderEyebrow: false,
        accentPrimary: [23, 54, 93],
        accentSecondary: [163, 140, 41],
        dividerColor: [203, 213, 225],
        headFillColor: [23, 54, 93],
        headLineColor: [15, 41, 66],
        footFillColor: [11, 59, 46],
        footLineColor: [4, 120, 87],
        altRowFillColor: [248, 250, 252]
    };

    window.ErpPdfReport = {
        async generate(config) {
            await ensurePdfLibraries();

            const { jsPDF } = window.jspdf;
            const orientation = config.orientation === 'portrait' ? 'portrait' : 'landscape';
            const doc = new jsPDF({
                orientation,
                unit: 'mm',
                format: 'a4',
                compress: true
            });

            const pageWidth = doc.internal.pageSize.getWidth();
            const pageHeight = doc.internal.pageSize.getHeight();
            const marginX = config.marginX || 8;
            const contentWidth = pageWidth - marginX * 2;
            const appLabel = String(config.organizationName ?? COMMON_PDF_THEME.organizationName ?? '').trim();
            const projectLabel = String(config.projectName || '').trim();
            const moduleTag = String(config.moduleTag || '').trim();
            const showEyebrow = config.showHeaderEyebrow !== undefined
                ? Boolean(config.showHeaderEyebrow)
                : COMMON_PDF_THEME.showHeaderEyebrow;
            const titleText = String(config.title || 'REPORT').trim();
            const generatedAt = config.generatedAt || (
                new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) +
                ', ' +
                new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true })
            );
            const metaLine = Array.isArray(config.metaItems) && config.metaItems.length
                ? config.metaItems.map(m => `${m.label}: ${m.value}`).join('   |   ')
                : '';
            const leftEyebrow = showEyebrow
                ? [appLabel, moduleTag].filter(Boolean).join('  •  ').toUpperCase()
                : '';
            const dividerY = metaLine ? 24.5 : (leftEyebrow ? 20.0 : 18.2);
            const headerBottomY = dividerY + 2.5;
            const footerTopY = pageHeight - 13;

            const drawPageHeader = () => {
                // Top Navy & Gold accent strip
                doc.setFillColor(...COMMON_PDF_THEME.accentPrimary);
                doc.rect(0, 0, pageWidth, 3.2, 'F');
                doc.setFillColor(...COMMON_PDF_THEME.accentSecondary);
                doc.rect(0, 3.2, pageWidth, 0.8, 'F');

                // Eyebrow module/app tag (left)
                if (leftEyebrow) {
                    doc.setFont('helvetica', 'bold');
                    doc.setFontSize(7.5);
                    doc.setTextColor(163, 140, 41);
                    doc.text(leftEyebrow, marginX, 9.2);
                }

                // Project & Generated date (right)
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(8);
                doc.setTextColor(23, 54, 93);
                if (projectLabel) {
                    doc.text(`Project: ${projectLabel}`, pageWidth - marginX, 9.2, { align: 'right' });
                }

                doc.setFont('helvetica', 'normal');
                doc.setFontSize(7.5);
                doc.setTextColor(100, 116, 139);
                doc.text(`Generated On: ${generatedAt}`, pageWidth - marginX, 14.2, { align: 'right' });

                // Main Report Title (left)
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(12);
                doc.setTextColor(15, 23, 42);
                const fullTitle = projectLabel && !titleText.toUpperCase().includes(projectLabel.toUpperCase())
                    ? `${projectLabel.toUpperCase()} — ${titleText}`
                    : titleText;
                const titleY = leftEyebrow ? 15.2 : 12.8;
                doc.text(fullTitle, marginX, titleY, { maxWidth: contentWidth - 75 });

                // Active filter metadata strip
                if (metaLine) {
                    doc.setFont('helvetica', 'normal');
                    doc.setFontSize(7.5);
                    doc.setTextColor(71, 85, 105);
                    doc.text(metaLine, marginX, 21.8, { maxWidth: contentWidth });
                }

                // Divider rule
                doc.setDrawColor(203, 213, 225);
                doc.setLineWidth(0.35);
                doc.line(marginX, dividerY, pageWidth - marginX, dividerY);
            };

            // Draw KPI Summary Cards on Page 1 if provided
            let tableStartY = headerBottomY;
            const kpiCards = Array.isArray(config.kpiCards) ? config.kpiCards : [];
            if (kpiCards.length > 0) {
                const gap = 3;
                const cardW = (contentWidth - gap * (kpiCards.length - 1)) / kpiCards.length;
                const cardH = 13.5;
                const cardY = 27.5;

                const tonePalette = {
                    neutral: { bg: [248, 250, 252], border: [203, 213, 225], accent: [71, 85, 105], val: [15, 23, 42] },
                    amber:   { bg: [255, 251, 235], border: [252, 211, 77],  accent: [180, 83, 9],   val: [180, 83, 9] },
                    blue:    { bg: [239, 246, 255], border: [147, 197, 253], accent: [30, 64, 175],  val: [30, 58, 138] },
                    emerald: { bg: [236, 253, 245], border: [167, 243, 208], accent: [4, 120, 87],   val: [6, 95, 70] },
                    rose:    { bg: [255, 241, 242], border: [254, 205, 211], accent: [190, 18, 60],  val: [159, 18, 57] }
                };

                kpiCards.forEach((card, idx) => {
                    const x = marginX + idx * (cardW + gap);
                    const pal = tonePalette[card.tone] || tonePalette.neutral;

                    doc.setFillColor(...pal.bg);
                    doc.setDrawColor(...pal.border);
                    doc.setLineWidth(0.3);
                    doc.roundedRect(x, cardY, cardW, cardH, 1.5, 1.5, 'FD');

                    doc.setFillColor(...pal.accent);
                    doc.rect(x, cardY, 1.2, cardH, 'F');

                    doc.setFont('helvetica', 'bold');
                    doc.setFontSize(6.5);
                    doc.setTextColor(...pal.accent);
                    doc.text(String(card.label || '').toUpperCase(), x + 3.2, cardY + 4.8);

                    doc.setFont('helvetica', 'bold');
                    doc.setFontSize(10);
                    doc.setTextColor(...pal.val);
                    doc.text(String(card.value ?? ''), x + 3.2, cardY + 10.6, { maxWidth: cardW - 5 });
                });

                tableStartY = cardY + cardH + 4;
            }

            // Build AutoTable options — lock tableWidth to contentWidth & normalize column widths so it never overflows right edge
            const columns = Array.isArray(config.columns) ? config.columns : [];
            const numericWidths = columns.map(c => (typeof c.width === 'number' && c.width > 0 ? c.width : 0));
            const totalConfiguredWidth = numericWidths.reduce((sum, w) => sum + w, 0);
            const columnStyles = {};
            columns.forEach((col, idx) => {
                const scaledWidth = (totalConfiguredWidth > 0 && numericWidths[idx] > 0)
                    ? (numericWidths[idx] / totalConfiguredWidth) * contentWidth
                    : 'auto';
                const colStyle = {
                    halign: col.align || 'center',
                    cellWidth: scaledWidth,
                    minCellWidth: 4
                };
                if (col.dataKey) {
                    columnStyles[col.dataKey] = colStyle;
                } else {
                    columnStyles[idx] = colStyle;
                }
            });

            doc.autoTable({
                startY: tableStartY,
                tableWidth: contentWidth,
                margin: { top: headerBottomY, right: marginX, bottom: 16, left: marginX },
                columns: columns.map(c => ({ header: c.header, dataKey: c.dataKey })),
                body: Array.isArray(config.rows) ? config.rows : [],
                foot: config.summaryRow ? [config.summaryRow] : undefined,
                showHead: 'everyPage',
                showFoot: 'lastPage',
                theme: 'grid',
                styles: {
                    font: 'helvetica',
                    fontSize: config.fontSize || 6.8,
                    cellPadding: { top: 2.2, right: 1.1, bottom: 2.2, left: 1.1 },
                    lineColor: [203, 213, 225],
                    lineWidth: 0.2,
                    textColor: [15, 23, 42],
                    valign: 'middle',
                    overflow: 'linebreak'
                },
                headStyles: {
                    fillColor: COMMON_PDF_THEME.headFillColor,
                    textColor: [255, 255, 255],
                    fontStyle: 'bold',
                    fontSize: config.headFontSize || 6.0,
                    halign: 'center',
                    valign: 'middle',
                    cellPadding: { top: 2.4, right: 1.0, bottom: 2.4, left: 1.0 },
                    lineColor: COMMON_PDF_THEME.headLineColor,
                    lineWidth: 0.25
                },
                footStyles: {
                    fillColor: COMMON_PDF_THEME.footFillColor,
                    textColor: [255, 255, 255],
                    fontStyle: 'bold',
                    fontSize: config.footFontSize || 6.8,
                    halign: 'center',
                    valign: 'middle',
                    cellPadding: { top: 2.5, right: 1.1, bottom: 2.5, left: 1.1 },
                    lineColor: COMMON_PDF_THEME.footLineColor,
                    lineWidth: 0.25
                },
                alternateRowStyles: {
                    fillColor: COMMON_PDF_THEME.altRowFillColor
                },
                columnStyles,
                didParseCell: typeof config.didParseCell === 'function' ? config.didParseCell : undefined,
                didDrawPage: () => {
                    drawPageHeader();
                }
            });

            if (Array.isArray(config.extraTables) && config.extraTables.length > 0) {
                for (const extra of config.extraTables) {
                    const extraCols = Array.isArray(extra.columns) ? extra.columns : [];
                    const extraRows = Array.isArray(extra.rows) ? extra.rows : [];
                    if (extraCols.length === 0 || extraRows.length === 0) continue;

                    const extraWidths = extraCols.map(c => (typeof c.width === 'number' && c.width > 0 ? c.width : 0));
                    const extraTotalW = extraWidths.reduce((sum, w) => sum + w, 0);
                    const extraColStyles = {};
                    extraCols.forEach((col, idx) => {
                        const scaledW = (extraTotalW > 0 && extraWidths[idx] > 0)
                            ? (extraWidths[idx] / extraTotalW) * contentWidth
                            : 'auto';
                        const styleObj = { halign: col.align || 'center', cellWidth: scaledW, minCellWidth: 4 };
                        if (col.dataKey) extraColStyles[col.dataKey] = styleObj;
                        else extraColStyles[idx] = styleObj;
                    });

                    let nextY = (doc.lastAutoTable ? doc.lastAutoTable.finalY : headerBottomY) + 7;
                    if (nextY > pageHeight - 36) {
                        doc.addPage();
                        drawPageHeader();
                        nextY = headerBottomY;
                    }

                    if (extra.heading) {
                        doc.setFont('helvetica', 'bold');
                        doc.setFontSize(8.5);
                        doc.setTextColor(...COMMON_PDF_THEME.accentPrimary);
                        doc.text(String(extra.heading).toUpperCase(), marginX, nextY);
                        nextY += 2.5;
                    }

                    doc.autoTable({
                        startY: nextY,
                        tableWidth: contentWidth,
                        margin: { top: headerBottomY, right: marginX, bottom: 16, left: marginX },
                        columns: extraCols.map(c => ({ header: c.header, dataKey: c.dataKey })),
                        body: extraRows,
                        foot: extra.summaryRow ? [extra.summaryRow] : undefined,
                        showHead: 'everyPage',
                        showFoot: 'lastPage',
                        theme: 'grid',
                        styles: {
                            font: 'helvetica',
                            fontSize: extra.fontSize || config.fontSize || 6.6,
                            cellPadding: { top: 2.0, right: 1.0, bottom: 2.0, left: 1.0 },
                            lineColor: [203, 213, 225],
                            lineWidth: 0.2,
                            textColor: [15, 23, 42],
                            valign: 'middle',
                            overflow: 'linebreak'
                        },
                        headStyles: {
                            fillColor: COMMON_PDF_THEME.headFillColor,
                            textColor: [255, 255, 255],
                            fontStyle: 'bold',
                            fontSize: extra.headFontSize || config.headFontSize || 6.0,
                            halign: 'center',
                            valign: 'middle',
                            cellPadding: { top: 2.3, right: 1.0, bottom: 2.3, left: 1.0 },
                            lineColor: COMMON_PDF_THEME.headLineColor,
                            lineWidth: 0.25
                        },
                        footStyles: {
                            fillColor: COMMON_PDF_THEME.footFillColor,
                            textColor: [255, 255, 255],
                            fontStyle: 'bold',
                            fontSize: extra.footFontSize || config.footFontSize || 6.6,
                            halign: 'center',
                            valign: 'middle',
                            cellPadding: { top: 2.4, right: 1.0, bottom: 2.4, left: 1.0 },
                            lineColor: COMMON_PDF_THEME.footLineColor,
                            lineWidth: 0.25
                        },
                        alternateRowStyles: {
                            fillColor: COMMON_PDF_THEME.altRowFillColor
                        },
                        columnStyles: extraColStyles,
                        didParseCell: typeof extra.didParseCell === 'function' ? extra.didParseCell : undefined,
                        didDrawPage: () => {
                            drawPageHeader();
                        }
                    });
                }
            }

            // Stamp Page Numbers & Standard Footer across all pages
            const totalPages = doc.internal.getNumberOfPages();
            for (let pageNo = 1; pageNo <= totalPages; pageNo++) {
                doc.setPage(pageNo);

                doc.setDrawColor(203, 213, 225);
                doc.setLineWidth(0.35);
                doc.line(marginX, footerTopY, pageWidth - marginX, footerTopY);

                const footerTextY = footerTopY + 4.8;
                doc.setFont('helvetica', 'normal');
                doc.setFontSize(7.5);
                doc.setTextColor(100, 116, 139);

                const leftFooter = [
                    projectLabel ? `Project: ${projectLabel}` : '',
                    `Generated: ${generatedAt}`
                ].filter(Boolean).join('   |   ');
                doc.text(leftFooter, marginX, footerTextY);

                doc.setFont('helvetica', 'bold');
                doc.setFontSize(8);
                doc.setTextColor(23, 54, 93);
                doc.text(`Page ${pageNo} of ${totalPages}`, pageWidth - marginX, footerTextY, { align: 'right' });
            }

            // Output PDF Blob: open preview tab + trigger download with exact filename
            const baseFilename = String(config.filename || 'Report').replace(/\.pdf$/i, '');
            const pdfFilename = baseFilename + '.pdf';
            const blob = doc.output('blob');
            const blobUrl = URL.createObjectURL(blob);

            const viewerHtml = `<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>${escHtml(pdfFilename)}</title>
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    html, body { height: 100%; overflow: hidden; background: #1e293b; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; }
    .toolbar {
        height: 48px;
        background: #0f172a;
        border-bottom: 1px solid #334155;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 16px;
        color: #f8fafc;
    }
    .toolbar-title { font-size: 13px; font-weight: 700; letter-spacing: 0.02em; display: flex; align-items: center; gap: 8px; }
    .badge { font-size: 10px; font-weight: 800; padding: 2px 8px; border-radius: 999px; background: #a38c29; color: #fff; text-transform: uppercase; }
    .actions { display: flex; align-items: center; gap: 8px; }
    .btn {
        padding: 7px 14px;
        border-radius: 7px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        border: 1px solid #475569;
        background: #1e293b;
        color: #f8fafc;
        text-decoration: none;
    }
    .btn:hover { background: #334155; }
    .btn-primary {
        background: #059669;
        border-color: #10b981;
        color: #ffffff;
    }
    .btn-primary:hover { background: #047857; }
    iframe { width: 100%; height: calc(100% - 48px); border: 0; display: block; }
</style>
</head>
<body>
    <div class="toolbar">
        <div class="toolbar-title">
            <span class="badge">PDF</span>
            <span>${escHtml(pdfFilename)}</span>
        </div>
        <div class="actions">
            <button type="button" class="btn" onclick="window.close()">Close</button>
            <a href="${blobUrl}" download="${escHtml(pdfFilename)}" id="directDownloadLink" class="btn btn-primary">Download PDF</a>
        </div>
    </div>
    <iframe src="${blobUrl}#toolbar=1&navpanes=0&view=FitH"></iframe>
    <scr` + `ipt>
        window.addEventListener('load', function() {
            setTimeout(function() {
                var a = document.getElementById('directDownloadLink');
                if (a) a.click();
            }, 250);
        });
    </scr` + `ipt>
</body>
</html>`;

            const win = window.open('', '_blank');
            if (win) {
                win.document.open();
                win.document.write(viewerHtml);
                win.document.close();
                win.document.title = pdfFilename;
                win.focus();
            } else {
                doc.save(pdfFilename);
            }
        }
    };
})();
</script>
