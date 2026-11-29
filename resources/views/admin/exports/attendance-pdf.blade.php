@extends('admin.exports.layout')

@section('report_body')
    <table class="kpi-table">
        <tr>
            <td class="kpi-card">
                <div class="kpi-label">Total Kehadiran</div>
                <div class="kpi-value">{{ number_format($summary['count'], 0, ',', '.') }} Catatan</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Petugas Unik</div>
                <div class="kpi-value">{{ number_format($summary['unique_staff'], 0, ',', '.') }} Siswa</div>
            </td>
            <td class="kpi-card accent">
                <div class="kpi-label">Sudah Dinilai Guru</div>
                <div class="kpi-value">{{ number_format($summary['evaluated_count'], 0, ',', '.') }} Catatan</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">No</th>
                <th style="width: 11%;">Tanggal</th>
                <th style="width: 18%;">Nama Petugas / Kasir</th>
                <th style="width: 11%;">NIS</th>
                <th style="width: 11%;">Kelas</th>
                <th style="width: 22%;">Catatan Siswa</th>
                <th style="width: 22%;">Catatan Guru Pembimbing</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attendances as $index => $att)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td><strong>{{ $att->attendance_date?->format('d/m/Y') ?? '-' }}</strong></td>
                    <td>{{ $att->user?->full_name ?? '-' }}</td>
                    <td class="font-mono">{{ $att->user?->student_number ?? '-' }}</td>
                    <td>{{ $att->user?->class_group ?? '-' }}</td>
                    <td>{{ $att->student_note ?? '-' }}</td>
                    <td>{{ $att->teacher_note ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Tidak ada data presensi yang sesuai dengan filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
