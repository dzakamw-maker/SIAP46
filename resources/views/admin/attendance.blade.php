@extends('layouts.admin')

@section('page_title', 'Rekap Presensi')

@section('admin_content')
@if(session('success'))
<div class="mb-4 p-4 rounded-xl bg-green-50 dark:bg-emerald-500/10 border border-green-200 dark:border-emerald-500/25 text-green-700 dark:text-emerald-300 text-sm flex items-center justify-between">
    <div class="flex items-center">
        <svg class="w-5 h-5 mr-3 text-green-500 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
        </svg>
        <span>{{ session('success') }}</span>
    </div>
</div>
@endif

@if($errors->any())
<div class="mb-4 p-4 rounded-xl bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/25 text-red-700 dark:text-red-300 text-sm">
    <ul class="list-disc list-inside space-y-1 text-xs text-red-600 dark:text-red-400">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

@php
    $hasActiveFilter = !empty($startDate) || !empty($endDate) || !empty($selectedCashierId) || !empty($search);
@endphp

<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <form id="attendanceFilterForm" method="GET" action="{{ route('admin.attendance') }}" class="flex flex-wrap items-end gap-2">
        <div>
            <label for="attSearchInput" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Cari Nama / Kelas</label>
            <input
                type="text"
                id="attSearchInput"
                name="search"
                value="{{ $search ?? '' }}"
                placeholder="Nama, NIS, kelas..."
                class="w-44 py-2 px-3 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal shadow-sm"
            >
        </div>

        <div>
            <label for="attStartDate" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Dari Tanggal</label>
            <input
                type="date"
                id="attStartDate"
                name="start_date"
                value="{{ $startDate ?? '' }}"
                class="py-2 px-3 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal shadow-sm"
            >
        </div>

        <div>
            <label for="attEndDate" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Sampai Tanggal</label>
            <input
                type="date"
                id="attEndDate"
                name="end_date"
                value="{{ $endDate ?? '' }}"
                class="py-2 px-3 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal shadow-sm"
            >
        </div>

        <div>
            <label for="attCashierFilter" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Petugas Kasir</label>
            <select
                name="cashier_id"
                id="attCashierFilter"
                class="py-2 pl-3 pr-8 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal shadow-sm text-stone-700 dark:text-stone-200 cursor-pointer"
            >
                <option value="">Semua Petugas</option>
                @foreach($cashiers as $cashier)
                    <option value="{{ $cashier->id }}" {{ ($selectedCashierId ?? null) == $cashier->id ? 'selected' : '' }}>
                        {{ $cashier->full_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="px-4 py-2 bg-bni-teal hover:bg-bni-teal-dark text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
            Filter
        </button>

        @if($hasActiveFilter)
            <a href="{{ route('admin.attendance') }}" class="text-xs text-red-600 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300 hover:underline font-medium inline-flex items-center gap-1 px-2 py-2.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                Reset
            </a>
        @endif
    </form>

    <x-export-buttons
        form-id="attendanceFilterForm"
        :excel-url="route('admin.attendance.export', ['format' => 'excel'] + request()->except('page'))"
        :pdf-url="route('admin.attendance.export', ['format' => 'pdf'] + request()->except('page'))"
    />
</div>

<div class="mb-4 p-4 rounded-xl bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border shadow-sm flex flex-wrap items-center justify-between gap-3">
    <div>
        <h3 class="text-sm font-semibold text-[#111111] dark:text-[#F8EEE8]">Pengaturan Kuota / Target Kasir Harian</h3>
        <p class="text-xs text-stone-500 dark:text-stone-400">Menentukan pembagi indikator kehadiran kasir pada Dashboard Admin (saat ini: <strong>{{ $maxCashiersCount ?? 3 }} siswa</strong>).</p>
    </div>
    <form method="POST" action="{{ route('admin.settings.max-cashiers') }}" class="flex items-center gap-2">
        @csrf
        <label for="max_daily_cashiers" class="text-xs font-medium text-stone-600 dark:text-stone-300">Target Siswa:</label>
        <input type="text" inputmode="numeric" data-thousand-format id="max_daily_cashiers" name="max_daily_cashiers" value="{{ old('max_daily_cashiers', $maxCashiersCount ?? 3) }}" required
            class="w-20 py-1.5 px-2.5 text-sm bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal font-mono text-center">
        <button type="submit" class="px-3.5 py-1.5 bg-bni-teal hover:bg-bni-teal-dark text-white text-xs font-semibold rounded-lg shadow-sm transition-colors cursor-pointer">
            Simpan Kuota
        </button>
    </form>
</div>

@if($hasActiveFilter)
<div class="mb-3 text-xs text-stone-500 dark:text-stone-400 flex flex-wrap items-center justify-between gap-2">
    <span>Menampilkan <strong>{{ $totalAttendances }}</strong> catatan presensi sesuai filter aktif.</span>
    <a href="{{ route('admin.attendance') }}" class="text-[#005e6a] dark:text-teal-400 hover:underline font-medium">Tampilkan Semua</a>
</div>
@endif

<div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
    <div class="p-6">
        <div class="overflow-x-auto">
            <table id="attendanceTable" class="w-full text-sm text-left">
            <thead class="text-xs text-stone-500 dark:text-stone-400 uppercase bg-ws-muted dark:bg-ws-dark-muted">
                <tr>
                    <th class="px-4 py-3 rounded-l-lg">Tanggal</th>
                    <th class="px-4 py-3">Nama Petugas / Kasir</th>
                    <th class="px-4 py-3">Kelas</th>
                    <th class="px-4 py-3">Jam Masuk</th>
                    <th class="px-4 py-3">Jam Pulang</th>
                    <th class="px-4 py-3">Durasi</th>
                    <th class="px-4 py-3">Catatan Siswa</th>
                    <th class="px-4 py-3">Catatan Guru</th>
                    <th class="px-4 py-3 rounded-r-lg">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
        </div>
    </div>
</div>

<!-- Modal Edit Presensi -->
<div id="attendanceEditModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-black/40 dark:bg-black/70 backdrop-blur-sm transition-opacity p-4">
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-xl p-6 max-w-md w-full mx-4 border border-ws-border dark:border-ws-dark-border">
        <div class="flex items-center justify-between pb-3 border-b border-ws-border dark:border-ws-dark-border mb-4">
            <h3 class="text-lg font-semibold text-[#111111] dark:text-[#F8EEE8]">Edit Presensi Kasir</h3>
            <button type="button" onclick="closeAttendanceModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 text-xl leading-none cursor-pointer">&times;</button>
        </div>

        <form id="attendanceEditForm" method="POST" action="">
            @csrf
            @method('PUT')

            <div class="bg-ws-muted dark:bg-ws-dark-muted rounded-lg p-3 text-xs text-stone-600 dark:text-stone-300 space-y-1 mb-4 border border-ws-border dark:border-ws-dark-border">
                <div class="flex justify-between">
                    <span class="text-gray-400">Petugas Kasir:</span>
                    <span id="attModalName" class="font-semibold text-[#111111] dark:text-[#F8EEE8]"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400">Tanggal:</span>
                    <span id="attModalDate" class="font-medium text-[#111111] dark:text-[#F8EEE8]"></span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 mb-4">
                <div>
                    <label for="att_checked_in_time" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Jam Masuk ({{ \App\Models\StaffAttendance::timezoneLabel() }})</label>
                    <input type="time" name="checked_in_time" id="att_checked_in_time" class="w-full text-xs rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2 border font-mono">
                </div>
                <div>
                    <label for="att_checked_out_time" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Jam Pulang ({{ \App\Models\StaffAttendance::timezoneLabel() }})</label>
                    <input type="time" name="checked_out_time" id="att_checked_out_time" class="w-full text-xs rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2 border font-mono">
                </div>
            </div>

            <div class="mb-4">
                <label for="att_student_note" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Catatan Siswa</label>
                <textarea name="student_note" id="att_student_note" rows="2" maxlength="255" class="w-full text-xs rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5 border" placeholder="Catatan shift siswa..."></textarea>
            </div>

            <div class="mb-5">
                <label for="att_teacher_note" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Catatan Guru Pembimbing</label>
                <textarea name="teacher_note" id="att_teacher_note" rows="2" maxlength="255" class="w-full text-xs rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5 border" placeholder="Evaluasi atau catatan guru..."></textarea>
            </div>

            <div class="flex justify-end space-x-2">
                <button type="button" onclick="closeAttendanceModal()" class="px-4 py-2 bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border rounded-lg text-xs font-medium text-stone-700 dark:text-stone-200 hover:bg-stone-200/70 dark:hover:bg-[#352c27] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-bni-teal hover:bg-bni-teal-dark text-white rounded-lg text-xs font-medium shadow-sm transition-colors cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAttendanceModal(id, name, date, checkedInTime, checkedOutTime, studentNote, teacherNote) {
        document.getElementById('attModalName').textContent = name;
        document.getElementById('attModalDate').textContent = date;
        document.getElementById('att_checked_in_time').value = checkedInTime || '';
        document.getElementById('att_checked_out_time').value = checkedOutTime || '';
        document.getElementById('att_student_note').value = studentNote || '';
        document.getElementById('att_teacher_note').value = teacherNote || '';
        document.getElementById('attendanceEditForm').action = '/admin/attendance/' + id;
        document.getElementById('attendanceEditModal').classList.remove('hidden');
    }

    function closeAttendanceModal() {
        document.getElementById('attendanceEditModal').classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('attendanceEditModal');
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    closeAttendanceModal();
                }
            });
        }
    });
</script>

@push('scripts')
<script>
    $(function () {
        const table = window.initAdminDataTable('#attendanceTable', {
            processing: true,
            serverSide: true,
            searching: false,
            ordering: false,
            ajax: {
                url: '{{ route('admin.attendance') }}',
                data: function (d) {
                    d.search = $('#attSearchInput').val();
                    d.start_date = $('#attStartDate').val();
                    d.end_date = $('#attEndDate').val();
                    d.cashier_id = $('#attCashierFilter').val();
                }
            },
            columns: [
                { data: 'formatted_date', name: 'attendance_date', className: 'px-4 py-3 font-medium whitespace-nowrap' },
                { data: 'staff_name', name: 'staff_name', className: 'px-4 py-3' },
                { data: 'class_group', name: 'class_group', className: 'px-4 py-3 whitespace-nowrap' },
                { data: 'check_in', name: 'checked_in_at', className: 'px-4 py-3 font-mono text-xs whitespace-nowrap' },
                { data: 'check_out', name: 'checked_out_at', className: 'px-4 py-3 font-mono text-xs whitespace-nowrap' },
                { data: 'duration', name: 'duration', className: 'px-4 py-3 font-mono text-xs whitespace-nowrap' },
                { data: 'student_note_text', name: 'student_note', className: 'px-4 py-3' },
                { data: 'teacher_note_text', name: 'teacher_note', className: 'px-4 py-3' },
                { data: 'action', name: 'action', className: 'px-4 py-3 whitespace-nowrap' }
            ],
            createdRow: function (row) {
                $(row).addClass('border-b dark:border-ws-dark-border hover:bg-ws-muted/60 dark:hover:bg-ws-dark-muted/60 transition-colors');
            }
        });

        $('#attendanceFilterForm').on('submit', function (e) {
            e.preventDefault();
            table.ajax.reload();
        });

        $('#attCashierFilter').on('change', function () {
            table.ajax.reload();
        });
    });
</script>
@endpush
@endsection
