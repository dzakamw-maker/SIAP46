@extends('admin.exports.layout')

@section('report_body')
    <table class="kpi-table">
        <tr>
            <td class="kpi-card accent">
                <div class="kpi-label">Total Pengguna</div>
                <div class="kpi-value">{{ number_format($summary['total'], 0, ',', '.') }} User</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Admin</div>
                <div class="kpi-value">{{ number_format($summary['admin'], 0, ',', '.') }} Akun</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Kasir</div>
                <div class="kpi-value">{{ number_format($summary['cashier'], 0, ',', '.') }} Akun</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Aktif / Nonaktif</div>
                <div class="kpi-value">{{ $summary['active'] }} / {{ $summary['inactive'] }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">No</th>
                <th style="width: 27%;">Nama Lengkap</th>
                <th style="width: 20%;">Username</th>
                <th class="text-center" style="width: 10%;">Role</th>
                <th style="width: 14%;">NIS</th>
                <th style="width: 12%;">Kelas</th>
                <th class="text-center" style="width: 12%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($users as $index => $user)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td><strong>{{ $user->full_name }}</strong></td>
                    <td class="font-mono">{{ $user->username }}</td>
                    <td class="text-center">{{ $user->role?->name ?? '-' }}</td>
                    <td class="font-mono">{{ $user->student_number ?: '-' }}</td>
                    <td>{{ $user->class_group ?: '-' }}</td>
                    <td class="text-center">
                        @if($user->is_active)
                            <span class="badge badge-success">Aktif</span>
                        @else
                            <span class="badge badge-danger">Nonaktif</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Tidak ada data pengguna yang sesuai dengan filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
