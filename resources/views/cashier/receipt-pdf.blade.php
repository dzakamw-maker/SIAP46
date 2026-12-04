<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Transaksi #{{ $transaction->transaction_number ?? $transaction->id }}</title>
    <style>
        @page {
            margin: 10pt 10pt;
        }
        body {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 8pt;
            color: #0f172a;
            line-height: 1.38;
            margin: 0;
            padding: 0;
        }
        .center {
            text-align: center;
        }
        .right {
            text-align: right;
        }
        .bold {
            font-weight: bold;
        }
        .header {
            padding-bottom: 6pt;
            border-bottom: 1pt dashed #475569;
            margin-bottom: 7pt;
        }
        .brand {
            font-size: 9.5pt;
            font-weight: bold;
            color: #005e6a;
            letter-spacing: 0.3pt;
        }
        .brand-accent {
            color: #f15a23;
        }
        .sub {
            font-size: 7pt;
            color: #334155;
        }
        .section {
            padding-bottom: 6pt;
            border-bottom: 1pt dashed #64748b;
            margin-bottom: 7pt;
        }
        table.meta {
            width: 100%;
            border-collapse: collapse;
        }
        table.meta td {
            padding: 1.5pt 0;
            vertical-align: top;
            font-size: 7.5pt;
        }
        table.meta td.label {
            width: 40%;
            color: #475569;
        }
        table.meta td.val {
            width: 60%;
            text-align: right;
            font-weight: bold;
            word-break: break-word;
        }
        .total-row td {
            padding-top: 4pt;
            border-top: 1pt solid #0f172a;
            font-size: 8.5pt;
            font-weight: bold;
            color: #005e6a;
        }
        .status-box {
            margin: 6pt 0;
            padding: 4pt;
            border: 1pt solid #005e6a;
            text-align: center;
            font-weight: bold;
            font-size: 8pt;
            color: #005e6a;
            background-color: #f0fdfa;
        }
        .notes {
            margin-top: 4pt;
            font-size: 7pt;
            color: #334155;
            word-break: break-word;
        }
        .footer {
            margin-top: 8pt;
            text-align: center;
            font-size: 6.8pt;
            color: #475569;
        }
    </style>
</head>
<body>
    @php
        $trxDate = $transaction->transaction_date?->format('d/m/Y') ?? $transaction->created_at?->format('d/m/Y') ?? now()->format('d/m/Y');
        $trxTime = $transaction->created_at?->format('H:i') ?? now()->format('H:i');
        $refCode = 'BNI46-'.($transaction->transaction_date?->format('Ymd') ?? now()->format('Ymd')).'-'.str_pad((string) ($transaction->transaction_number ?? $transaction->id), 3, '0', STR_PAD_LEFT);
    @endphp

    <div class="header center">
        <div class="brand">*** MITRA RESMI AGEN46 BNI ***</div>
        <div class="bold" style="font-size: 8.5pt; margin-top: 2pt;">SIAP<span class="brand-accent">46</span> • UNIT MINI BANK SEKOLAH</div>
        <div class="sub">Business Center Lt. 1 • ID AGEN: 46-SMK-JKT-01</div>
    </div>

    <div class="section">
        <table class="meta">
            <tr>
                <td class="label">No. Trx</td>
                <td class="val">#{{ $transaction->transaction_number ?? $transaction->id }}</td>
            </tr>
            <tr>
                <td class="label">No. Reff</td>
                <td class="val">{{ $refCode }}</td>
            </tr>
            <tr>
                <td class="label">Tanggal</td>
                <td class="val">{{ $trxDate }} {{ $trxTime }} WIB</td>
            </tr>
            <tr>
                <td class="label">Petugas</td>
                <td class="val">{{ $transaction->cashier?->full_name ?? 'Kasir' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <table class="meta">
            <tr>
                <td class="label">Layanan</td>
                <td class="val">{{ $transaction->transactionType?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nasabah</td>
                <td class="val">{{ $transaction->customer?->customer_name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">No. Rek / ID</td>
                <td class="val">{{ $transaction->customer?->customer_identifier ?? '-' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <table class="meta">
            <tr>
                <td class="label">Nominal</td>
                <td class="val">Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="label">Biaya Admin</td>
                <td class="val">Rp {{ number_format((float) $transaction->admin_fee, 0, ',', '.') }}</td>
            </tr>
            <tr class="total-row">
                <td class="label" style="color: #005e6a;">TOTAL BAYAR</td>
                <td class="val">Rp {{ number_format((float) $transaction->total_payment, 0, ',', '.') }}</td>
            </tr>
            @if($transaction->cash_received !== null)
                <tr>
                    <td class="label">Uang Dibayar</td>
                    <td class="val">Rp {{ number_format((float) $transaction->cash_received, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td class="label">Kembalian</td>
                    <td class="val">Rp {{ number_format((float) ($transaction->change_amount ?? 0), 0, ',', '.') }}</td>
                </tr>
            @endif
        </table>

        @if(! empty($transaction->notes))
            <div class="notes">
                <span class="bold">Catatan:</span> {{ $transaction->notes }}
            </div>
        @endif
    </div>

    <div class="status-box">
        STATUS: BERHASIL / LUNAS
    </div>

    <div class="footer">
        <div>Terima kasih telah bertransaksi di Loket Agen BNI 46 Sekolah.</div>
        <div>Simpan struk PDF ini sebagai bukti transaksi yang sah.</div>
    </div>
</body>
</html>
