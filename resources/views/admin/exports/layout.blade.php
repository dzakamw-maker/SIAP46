<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle }}</title>
    <style>
        @page {
            margin: 14mm 12mm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9.5px;
            color: #1e293b;
            line-height: 1.4;
        }
        .header-bar {
            border-bottom: 3px solid #005e6a;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .brand-row {
            width: 100%;
            border-collapse: collapse;
        }
        .brand-title {
            font-size: 16px;
            font-weight: bold;
            color: #005e6a;
            letter-spacing: 0.3px;
        }
        .brand-accent {
            color: #f15a23;
        }
        .brand-subtitle {
            font-size: 9px;
            color: #475569;
            margin-top: 2px;
        }
        .report-title-cell {
            text-align: right;
            vertical-align: bottom;
        }
        .report-title {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
        }
        .report-badge {
            display: inline-block;
            background-color: #e6f1f2;
            color: #005e6a;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
            margin-top: 2px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .meta-table td {
            padding: 4px 8px;
            font-size: 8.5px;
            border-bottom: 1px solid #e2e8f0;
        }
        .meta-label {
            width: 110px;
            font-weight: bold;
            color: #334155;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 0 10px 0;
            table-layout: fixed;
        }
        .kpi-card {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 3px solid #005e6a;
            padding: 6px 8px;
            vertical-align: top;
        }
        .kpi-card.accent {
            border-left-color: #f15a23;
        }
        .kpi-label {
            font-size: 7.5px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
        }
        .kpi-value {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            table-layout: fixed;
            word-wrap: break-word;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table th {
            background-color: #005e6a;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: bold;
            text-align: left;
            padding: 6px 6px;
            border: 1px solid #004750;
        }
        table.data-table td {
            padding: 5px 6px;
            font-size: 8.5px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        table.data-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        table.data-table tbody tr {
            page-break-inside: avoid;
        }
        table.data-table tfoot td {
            background-color: #e6f1f2;
            font-weight: bold;
            color: #0f172a;
            border: 1px solid #94a3b8;
            padding: 6px;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .font-mono {
            font-family: 'DejaVu Sans Mono', monospace;
        }
        .muted {
            color: #64748b;
            font-size: 7.5px;
        }
        .badge-success {
            display: inline-block;
            background-color: #dcfce7;
            color: #166534;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 7.5px;
            font-weight: bold;
        }
        .badge-pending {
            display: inline-block;
            background-color: #fef3c7;
            color: #92400e;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 7.5px;
            font-weight: bold;
        }
        .signature-block {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            page-break-inside: avoid;
        }
        .signature-cell {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 8.5px;
        }
        .signature-space {
            height: 48px;
        }
        .signature-line {
            display: inline-block;
            min-width: 160px;
            border-top: 1px solid #334155;
            padding-top: 3px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header-bar">
        <table class="brand-row">
            <tr>
                <td style="width: 58%; vertical-align: bottom;">
                    <div class="brand-title">SIAP<span class="brand-accent">46</span> — Mitra Agen BNI 46 Sekolah</div>
                    <div class="brand-subtitle">Unit Mini Bank &amp; Loket Kasir Sekolah • Teaching Factory Kejuruan Akuntansi</div>
                </td>
                <td class="report-title-cell" style="width: 42%;">
                    <div class="report-title">{{ $reportTitle }}</div>
                    <div class="report-badge">DOKUMEN LAPORAN RESMI</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-table">
        @foreach($metadata as $label => $value)
            <tr>
                <td class="meta-label">{{ $label }}</td>
                <td>: {{ $value }}</td>
            </tr>
        @endforeach
    </table>

    @yield('report_body')

    <table class="signature-block">
        <tr>
            <td class="signature-cell">
                <div>Petugas Pencetak,</div>
                <div class="signature-space"></div>
                <div class="signature-line">{{ auth()->user()?->full_name ?? 'Administrator' }}</div>
                <div class="muted">Tanggal Cetak: {{ now()->format('d/m/Y') }}</div>
            </td>
            <td class="signature-cell">
                <div>Mengetahui / Memverifikasi,</div>
                <div class="signature-space"></div>
                <div class="signature-line">{{ filled($approverName ?? null) ? $approverName : 'Guru Pembimbing / Administrator' }}</div>
                <div class="muted">Agen BNI 46 Sekolah</div>
            </td>
        </tr>
    </table>
</body>
</html>
