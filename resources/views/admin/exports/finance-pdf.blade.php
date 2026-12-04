@extends('admin.exports.layout')

@section('report_body')
    <table class="kpi-table">
        <tr>
            <td class="kpi-card">
                <div class="kpi-label">Total Transaksi</div>
                <div class="kpi-value">{{ number_format($summary['total_transactions'], 0, ',', '.') }} Trx</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Pendapatan Fee Agen</div>
                <div class="kpi-value">Rp {{ number_format($summary['total_agent_fee'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Margin Materai ({{ $summary['materai_qty_sold'] }} pcs)</div>
                <div class="kpi-value">Rp {{ number_format($summary['materai_profit'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card accent">
                <div class="kpi-label">Total Laba Bersih</div>
                <div class="kpi-value">Rp {{ number_format($summary['net_profit'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 20%;">Nama Layanan</th>
                <th style="width: 10%;">Kode</th>
                <th style="width: 8%;" class="text-right">Jml Trx</th>
                <th style="width: 7%;" class="text-right">Porsi</th>
                <th style="width: 10%;" class="text-right">Total Nominal</th>
                <th style="width: 10%;" class="text-right">Tarif Admin</th>
                <th style="width: 10%;" class="text-right">Fee Agen</th>
                <th style="width: 10%;" class="text-right">Total Bayar</th>
                <th style="width: 10%;" class="text-right">Estimasi Laba</th>
            </tr>
        </thead>
        <tbody>
            @forelse($breakdown as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $item['name'] }}</strong></td>
                    <td class="font-mono">{{ $item['code'] }}</td>
                    <td class="text-right">{{ number_format($item['transactions_count'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($item['share_pct'], 1) }}%</td>
                    <td class="text-right">Rp {{ number_format($item['total_amount'], 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item['total_admin_fee'], 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item['total_agent_fee'], 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item['total_payment'], 0, ',', '.') }}</td>
                    <td class="text-right"><strong>Rp {{ number_format($item['profit'], 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center">Tidak ada data transaksi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if($breakdown->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="3" class="text-right">TOTAL KESELURUHAN</td>
                    <td class="text-right">{{ number_format($summary['total_transactions'], 0, ',', '.') }}</td>
                    <td class="text-right">100.0%</td>
                    <td class="text-right">Rp {{ number_format($breakdown->sum('total_amount'), 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($summary['total_admin_fee'], 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($summary['total_agent_fee'], 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($breakdown->sum('total_payment'), 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($summary['net_profit'], 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    @if($mutations->isNotEmpty())
        <div style="margin-top: 16px;">
            <strong style="font-size: 11px; color: #005E6A;">Catatan Mutasi Modal Periode Ini ({{ $mutations->count() }} Data)</strong>
        </div>
        <table class="data-table" style="margin-top: 6px;">
            <thead>
                <tr>
                    <th style="width: 12%;">Tanggal</th>
                    <th style="width: 24%;">Jenis Mutasi</th>
                    <th style="width: 14%;" class="text-right">Nominal</th>
                    <th style="width: 14%;" class="text-right">Dampak BNI</th>
                    <th style="width: 14%;" class="text-right">Dampak Kas</th>
                    <th style="width: 22%;">Petugas &amp; Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($mutations as $mut)
                    <tr>
                        <td>{{ $mut->mutation_date?->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ $mut->typeLabel() }}</td>
                        <td class="text-right">Rp {{ number_format((float) $mut->amount, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format((float) $mut->bni_delta, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format((float) $mut->cash_delta, 0, ',', '.') }}</td>
                        <td>
                            {{ $mut->user?->full_name ?? '-' }}
                            @if($mut->notes)
                                <div class="muted">{{ $mut->notes }}</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
