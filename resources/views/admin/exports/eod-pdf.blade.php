@extends('admin.exports.layout')

@section('report_body')
    <table class="kpi-table">
        <tr>
            <td class="kpi-card">
                <div class="kpi-label">Total Hari Rekap</div>
                <div class="kpi-value">{{ number_format($summary['count'], 0, ',', '.') }} Hari</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Terverifikasi / Menunggu</div>
                <div class="kpi-value">{{ $summary['verified_count'] }} / {{ $summary['pending_count'] }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Posisi Saldo BNI Terbaru</div>
                <div class="kpi-value">Rp {{ number_format($summary['latest_bni_balance'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-card accent">
                <div class="kpi-label">Posisi Kas Fisik Terbaru</div>
                <div class="kpi-value">Rp {{ number_format($summary['latest_cash_amount'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 3%;">No</th>
                <th style="width: 7%;">Tanggal</th>
                <th style="width: 9%;">Dibuka Oleh</th>
                <th class="text-right" style="width: 9%;">Saldo Awal BNI</th>
                <th style="width: 9%;">Kasir EOD</th>
                <th class="text-right" style="width: 9%;">Saldo BNI Aktual</th>
                <th class="text-right" style="width: 9%;">Kas Fisik</th>
                <th class="text-center" style="width: 6%;">Materai</th>
                <th style="width: 15%;">Selisih Audit</th>
                <th class="text-right" style="width: 9%;">Total Valuasi</th>
                <th style="width: 8%;">Status</th>
                <th style="width: 7%;">Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($recaps as $index => $recap)
                @php
                    $audit = $eodAudits[$recap->id] ?? $recap->resolveExpectedAndDiscrepancy();
                    $diffBni = $audit['diff_bni'];
                    $diffCash = $audit['diff_cash'];
                    $diffStamp = $audit['diff_stamp'];
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td><strong>{{ $recap->recap_date?->format('d/m/Y') ?? '-' }}</strong></td>
                    <td>{{ $recap->openedBy?->full_name ?? '-' }}</td>
                    <td class="text-right">
                        {{ $recap->opening_bni_balance !== null ? 'Rp '.number_format((float) $recap->opening_bni_balance, 0, ',', '.') : '-' }}
                    </td>
                    <td>
                        {{ $recap->recordedBy?->full_name ?? ($recap->is_closed ? 'Kasir Umum' : '-') }}
                        @if($recap->recordedBy?->class_group)
                            <div class="muted">{{ $recap->recordedBy->class_group }}</div>
                        @endif
                    </td>
                    <td class="text-right">
                        @if($recap->is_closed)
                            {{ $recap->bni_balance_remaining !== null ? 'Rp '.number_format((float) $recap->bni_balance_remaining, 0, ',', '.') : '-' }}
                        @else
                            Rp {{ number_format((float) ($audit['system_bni_balance'] ?? 0), 0, ',', '.') }}
                            <div class="muted">Estimasi</div>
                        @endif
                    </td>
                    <td class="text-right">
                        @if($recap->is_closed)
                            {{ $recap->cash_amount !== null ? 'Rp '.number_format((float) $recap->cash_amount, 0, ',', '.') : '-' }}
                        @else
                            Rp {{ number_format((float) ($audit['system_cash_amount'] ?? 0), 0, ',', '.') }}
                            <div class="muted">Estimasi</div>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($recap->is_closed)
                            {{ $recap->stamp_remaining_value !== null ? number_format((int) $recap->stamp_remaining_value, 0, ',', '.').' pcs' : '-' }}
                        @else
                            {{ number_format((int) ($audit['system_stamp_count'] ?? 0), 0, ',', '.') }} pcs
                            <div class="muted">Estimasi</div>
                        @endif
                    </td>
                    <td>
                        @if(! $recap->is_closed)
                            <span class="muted">Loket Aktif</span>
                        @elseif(! $audit['has_discrepancy'])
                            <span class="badge-success">Klop (Rp 0)</span>
                        @else
                            @if($diffBni !== null && abs($diffBni) >= 0.01)
                                <div>BNI: {{ $diffBni > 0 ? '+' : '-' }}Rp {{ number_format(abs($diffBni), 0, ',', '.') }}</div>
                            @endif
                            @if($diffCash !== null && abs($diffCash) >= 0.01)
                                <div>Kas: {{ $diffCash > 0 ? '+' : '-' }}Rp {{ number_format(abs($diffCash), 0, ',', '.') }}</div>
                            @endif
                            @if($diffStamp !== null && $diffStamp !== 0)
                                <div>Mtr: {{ $diffStamp > 0 ? '+' : '' }}{{ $diffStamp }} pcs</div>
                            @endif
                        @endif
                    </td>
                    <td class="text-right">
                        {{ $recap->total !== null ? 'Rp '.number_format((float) $recap->total, 0, ',', '.') : '-' }}
                    </td>
                    <td>
                        @if($recap->verified_by)
                            <span class="badge-success">Terverifikasi</span>
                            <div class="muted">oleh {{ $recap->verifiedBy?->full_name ?? 'Guru' }}</div>
                        @elseif($recap->is_closed)
                            <span class="badge-pending">Menunggu</span>
                        @else
                            <span class="muted">Loket Aktif</span>
                        @endif
                    </td>
                    <td>{{ $recap->notes ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" class="text-center">Tidak ada data rekap harian (EOD) yang sesuai dengan filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
