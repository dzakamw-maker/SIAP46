@extends('admin.exports.layout')

@section('report_body')
    <table class="kpi-table">
        <tr>
            <td class="kpi-card">
                <div class="kpi-label">Total Transaksi</div>
                <div class="kpi-value">{{ number_format($summary['count'], 0, ',', '.') }} Trx</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Total Nominal</div>
                <div class="kpi-value">Rp {{ number_format($summary['total_amount'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Total Biaya Admin</div>
                <div class="kpi-value">Rp {{ number_format($summary['total_admin_fee'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card accent">
                <div class="kpi-label">Total Pembayaran</div>
                <div class="kpi-value">Rp {{ number_format($summary['total_payment'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">No. Trx</th>
                <th style="width: 7%;">Tanggal</th>
                <th style="width: 13%;">Nasabah</th>
                <th style="width: 10%;">ID / Rekening</th>
                <th style="width: 11%;">Jenis Transaksi</th>
                <th style="width: 9%;">Kasir</th>
                <th class="text-right" style="width: 9%;">Nominal</th>
                <th class="text-right" style="width: 7%;">Admin</th>
                <th class="text-right" style="width: 9%;">Total Bayar</th>
                <th class="text-right" style="width: 7%;">Dibayar</th>
                <th class="text-right" style="width: 6%;">Kembali</th>
                <th class="text-right" style="width: 7%;">Saldo BNI</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $trx)
                <tr>
                    <td><strong>#{{ $trx->transaction_number }}</strong></td>
                    <td>{{ $trx->transaction_date?->format('d/m/Y') ?? '-' }}</td>
                    <td>
                        {{ $trx->customer?->customer_name ?? '-' }}
                        @if($trx->notes)
                            <div class="muted">Cat: {{ $trx->notes }}</div>
                        @endif
                    </td>
                    <td class="font-mono">{{ $trx->customer?->customer_identifier ?? '-' }}</td>
                    <td>{{ $trx->transactionType?->name ?? '-' }}</td>
                    <td>{{ $trx->cashier?->full_name ?? '-' }}</td>
                    <td class="text-right">Rp {{ number_format((float) $trx->amount, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format((float) $trx->admin_fee, 0, ',', '.') }}</td>
                    <td class="text-right"><strong>Rp {{ number_format((float) $trx->total_payment, 0, ',', '.') }}</strong></td>
                    <td class="text-right">{{ $trx->cash_received !== null ? 'Rp '.number_format((float) $trx->cash_received, 0, ',', '.') : '-' }}</td>
                    <td class="text-right">{{ $trx->change_amount !== null ? 'Rp '.number_format((float) $trx->change_amount, 0, ',', '.') : '-' }}</td>
                    <td class="text-right">
                        {{ $trx->bni_balance_after !== null ? 'Rp '.number_format((float) $trx->bni_balance_after, 0, ',', '.') : '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" class="text-center">Tidak ada data transaksi yang sesuai dengan filter.</td>
                </tr>
            @endforelse
        </tbody>
        @if($transactions->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="6" class="text-right">TOTAL ({{ number_format($summary['count'], 0, ',', '.') }} Transaksi)</td>
                    <td class="text-right">Rp {{ number_format($summary['total_amount'], 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($summary['total_admin_fee'], 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($summary['total_payment'], 0, ',', '.') }}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            </tfoot>
        @endif
    </table>
@endsection
