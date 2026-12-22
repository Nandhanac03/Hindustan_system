<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle ?? 'Report' }}</title>
    <style>
        body {
            font-family: dejavusans, sans-serif;
            font-size: 8pt;
            color: #1E293B;
            margin: 0;
            padding: 0;
        }
        table.erp-pdf-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        table.erp-pdf-table thead th {
            background-color: #17365D;
            color: #FFFFFF;
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 5px 4px;
            border: 1px solid #0F2942;
            text-align: center;
            vertical-align: middle;
        }
        table.erp-pdf-table tbody td {
            padding: 4.5px 4px;
            border: 1px solid #CBD5E1;
            font-size: 7.2pt;
            vertical-align: middle;
            word-wrap: break-word;
        }
        table.erp-pdf-table tbody tr.alt-row {
            background-color: #F8FAFC;
        }
        table.erp-pdf-table tbody tr.totals-row td {
            background-color: #0B3B2E;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 7.5pt;
            padding: 5.5px 4px;
            border: 1px solid #047857;
        }
        .text-left { text-align: left !important; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .font-bold { font-weight: bold; }
        .badge {
            display: inline-block;
            padding: 1.5px 5px;
            border-radius: 3px;
            font-size: 6.5pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-active { background-color: #DCFCE7; color: #166534; }
        .badge-cancelled, .badge-returned { background-color: #FEE2E2; color: #991B1B; }
        .badge-exchanged, .badge-resale { background-color: #FEF3C7; color: #92400E; }
        .badge-default { background-color: #F1F5F9; color: #475569; }
        .empty-state {
            text-align: center;
            padding: 22px;
            color: #64748B;
            font-size: 9pt;
            border: 1px solid #CBD5E1;
            background-color: #F8FAFC;
        }
    </style>
    @stack('styles')
</head>
<body>
    @yield('content')
</body>
</html>
