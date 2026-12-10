@extends('admin.exports.layout')

@section('report_body')
    <table class="kpi-table">
        <tr>
            <td class="kpi-card accent">
                <div class="kpi-label">Total Layanan</div>
                <div class="kpi-value">{{ number_format($summary['total'], 0, ',', '.') }} Layanan</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Layanan Aktif</div>
                <div class="kpi-value">{{ number_format($summary['active'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Layanan Nonaktif</div>
                <div class="kpi-value">{{ number_format($summary['inactive'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Harga Jual Materai</div>
                <div class="kpi-value">Rp {{ number_format($stampSellingPrice, 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">No</th>
                <th style="width: 22%;">Nama Layanan</th>
                <th style="width: 15%;">Kode</th>
                <th class="text-right" style="width: 14%;">Tarif Admin</th>
                <th class="text-right" style="width: 12%;">Fee Agen</th>
                <th style="width: 22%;">Keterangan</th>
                <th class="text-center" style="width: 10%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($services as $index => $service)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td><strong>{{ $service->name }}</strong></td>
                    <td class="font-mono">{{ $service->code }}</td>
                    <td class="text-right">
                        @if($service->isMaterai())
                            Rp 0 <span class="muted">(Jual Rp {{ number_format($stampSellingPrice, 0, ',', '.') }})</span>
                        @else
                            Rp {{ number_format((float) $service->default_admin_fee, 0, ',', '.') }}
                        @endif
                    </td>
                    <td class="text-right">
                        @if($service->isMaterai())
                            Rp 0
                        @else
                            Rp {{ number_format((float) $service->default_agent_fee, 0, ',', '.') }}
                        @endif
                    </td>
                    <td>{{ $service->description ?: '-' }}</td>
                    <td class="text-center">
                        @if($service->is_active)
                            <span class="badge badge-success">Aktif</span>
                        @else
                            <span class="badge badge-muted">Nonaktif</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Belum ada layanan transaksi terdaftar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
