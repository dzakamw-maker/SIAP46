@extends('admin.exports.layout')

@section('report_body')
    <table class="kpi-table">
        <tr>
            <td class="kpi-card accent">
                <div class="kpi-label">Total Nasabah</div>
                <div class="kpi-value">{{ number_format($summary['total'], 0, ',', '.') }} Nasabah</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Identitas Default</div>
                <div class="kpi-value">{{ number_format($summary['default'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Reguler</div>
                <div class="kpi-value">{{ number_format($summary['regular'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Total Riwayat Trx</div>
                <div class="kpi-value">{{ number_format($summary['transactions'], 0, ',', '.') }} Trx</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">No</th>
                <th style="width: 24%;">Nama Nasabah</th>
                <th style="width: 18%;">Layanan</th>
                <th style="width: 21%;">Nomor / ID Identitas</th>
                <th class="text-center" style="width: 10%;">Status</th>
                <th class="text-right" style="width: 9%;">Riwayat Trx</th>
                <th style="width: 13%;">Terakhir Diedit</th>
            </tr>
        </thead>
        <tbody>
            @forelse($customers as $index => $customer)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td><strong>{{ $customer->customer_name }}</strong></td>
                    <td>{{ $customer->transactionType?->name ?? '-' }}</td>
                    <td class="font-mono">{{ $customer->customer_identifier }}</td>
                    <td class="text-center">
                        @if($customer->is_default)
                            <span class="badge badge-success">Default</span>
                        @else
                            <span class="badge badge-muted">Reguler</span>
                        @endif
                    </td>
                    <td class="text-right">{{ number_format((int) $customer->transactions_count, 0, ',', '.') }}</td>
                    <td>{{ $customer->editor?->full_name ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Tidak ada data nasabah yang sesuai dengan filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
