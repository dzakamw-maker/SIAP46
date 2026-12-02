@extends('admin.exports.layout')

@section('report_body')
    <table class="kpi-table">
        <tr>
            <td class="kpi-card">
                <div class="kpi-label">Stok Saat Ini</div>
                <div class="kpi-value">{{ number_format($currentStock, 0, ',', '.') }} Pcs</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Total Restock Masuk</div>
                <div class="kpi-value">+{{ number_format($totalPurchased, 0, ',', '.') }} Pcs</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Total Terjual Keluar</div>
                <div class="kpi-value">-{{ number_format($totalSold, 0, ',', '.') }} Pcs</div>
            </td>
            <td class="kpi-card accent">
                <div class="kpi-label">Estimasi Laba Materai</div>
                <div class="kpi-value">Rp {{ number_format($estimatedProfit, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 14%;">Jenis Mutasi</th>
                <th style="width: 9%;" class="text-right">Masuk</th>
                <th style="width: 9%;" class="text-right">Keluar</th>
                <th style="width: 10%;" class="text-right">Sisa Stok</th>
                <th style="width: 12%;" class="text-right">Nominal</th>
                <th style="width: 12%;">Petugas</th>
                <th style="width: 19%;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $idx => $rec)
                @php
                    $isRestock = (int) $rec->quantity_purchased > 0;
                    $isSale = (int) $rec->quantity_sold > 0;
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $rec->record_date?->format('d/m/Y') ?? '-' }}</td>
                    <td>
                        @if($isRestock)
                            <span class="badge badge-success">Restock Masuk</span>
                        @elseif($isSale)
                            <span class="badge badge-pending">Penjualan</span>
                        @else
                            <span class="badge">Penyesuaian</span>
                        @endif
                    </td>
                    <td class="text-right">{{ $isRestock ? '+'.number_format((int) $rec->quantity_purchased, 0, ',', '.') : '-' }}</td>
                    <td class="text-right">{{ $isSale ? '-'.number_format((int) $rec->quantity_sold, 0, ',', '.') : '-' }}</td>
                    <td class="text-right"><strong>{{ number_format((int) $rec->remaining_stock, 0, ',', '.') }}</strong></td>
                    <td class="text-right">Rp {{ number_format((float) $rec->amount, 0, ',', '.') }}</td>
                    <td>{{ $rec->cashier?->full_name ?? 'Sistem' }}</td>
                    <td>{{ $rec->notes ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center">Tidak ada data mutasi materai pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if($records->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="3" class="text-right">TOTAL PERGERAKAN</td>
                    <td class="text-right">+{{ number_format($totalPurchased, 0, ',', '.') }}</td>
                    <td class="text-right">-{{ number_format($totalSold, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($currentStock, 0, ',', '.') }} pcs</td>
                    <td class="text-right">Rp {{ number_format($totalSaleRevenue, 0, ',', '.') }}</td>
                    <td colspan="2" class="muted">Belanja Restock: Rp {{ number_format($totalRestockCost, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>
@endsection
