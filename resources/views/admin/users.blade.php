@extends('layouts.admin')

@section('page_title', 'Kelola User')

@section('admin_content')
@if(session('error') || $errors->any())
<div class="mb-4 p-4 rounded-xl bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/25 text-red-700 dark:text-red-300 text-sm flex items-center justify-between">
    <div class="flex items-center">
        <svg class="w-5 h-5 mr-3 text-red-500 dark:text-red-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <span>{{ session('error') ?? $errors->first() }}</span>
    </div>
</div>
@endif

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

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <!-- Form Pencarian & Dropdown Filter (Kompak & Pendek) -->
    <form method="GET" action="{{ route('admin.users') }}" id="userFilterForm" class="flex flex-wrap items-center gap-2">
        <!-- Kolom Ketik Search (Pendek / Kompak) -->
        <div class="relative flex items-center" style="width: 210px;">
            <span class="pointer-events-none text-gray-400 flex items-center justify-center" style="position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); width: 1rem; height: 1rem; z-index: 10;">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 1rem; height: 1rem;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </span>
            <input 
                type="text" 
                id="searchUserInput"
                name="search" 
                value="{{ $search ?? '' }}" 
                placeholder="Cari user / NIS..." 
                class="w-full text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal transition-colors shadow-sm"
                style="padding-left: 2.25rem !important; padding-right: 2rem !important; padding-top: 0.5rem; padding-bottom: 0.5rem;"
                autocomplete="off"
            >
            @if(!empty($search))
                <a href="{{ route('admin.users', array_filter(['role' => $selectedRole ?? null, 'status' => $selectedStatus ?? null])) }}" class="text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 flex items-center justify-center" style="position: absolute; right: 0.65rem; top: 50%; transform: translateY(-50%); width: 1rem; height: 1rem; z-index: 10;" title="Hapus teks pencarian">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 0.875rem; height: 0.875rem;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </a>
            @endif
        </div>

        <!-- Dropdown Filter Role (Kompak) -->
        <select 
            name="role" 
            id="roleFilterSelect"
            class="w-auto py-2 pl-3 pr-8 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal transition-colors shadow-sm text-stone-700 dark:text-stone-200 cursor-pointer"
        >
            <option value="">Semua Role</option>
            @foreach($roles as $role)
                <option value="{{ $role->name }}" {{ ($selectedRole ?? '') === $role->name ? 'selected' : '' }}>
                    {{ $role->name }}
                </option>
            @endforeach
        </select>

        <!-- Dropdown Filter Status (Kompak) -->
        <select 
            name="status" 
            id="statusFilterSelect"
            class="w-auto py-2 pl-3 pr-8 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal transition-colors shadow-sm text-stone-700 dark:text-stone-200 cursor-pointer"
        >
            <option value="">Semua Status</option>
            <option value="1" {{ ($selectedStatus ?? '') === '1' ? 'selected' : '' }}>Aktif</option>
            <option value="0" {{ ($selectedStatus ?? '') === '0' ? 'selected' : '' }}>Nonaktif</option>
        </select>

        @if(!empty($search) || !empty($selectedRole) || ($selectedStatus !== null && $selectedStatus !== ''))
            <a href="{{ route('admin.users') }}" class="text-xs text-red-600 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300 hover:underline font-medium inline-flex items-center gap-1 px-2 py-1" title="Reset filter">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                Reset
            </a>
        @endif
    </form>

    <div class="flex flex-wrap items-center gap-2 shrink-0">
        <!-- Tombol Aktifkan Kasir (Filter Angkatan / NIS / Pilih Semua) -->
        @if(($inactiveCashierCount ?? 0) > 0)
        <button
            type="button"
            onclick="openCashierBulkModal('activate')"
            class="w-auto bg-teal-50 dark:bg-teal-500/10 hover:bg-teal-100 dark:hover:bg-teal-500/20 text-teal-800 dark:text-teal-300 border border-teal-200 dark:border-teal-500/30 px-3 py-2 rounded-lg text-sm font-medium inline-flex items-center shadow-sm whitespace-nowrap cursor-pointer transition-colors"
            title="Aktifkan kembali kasir nonaktif terpilih (filter angkatan 3 digit NIS, NIS tertentu, atau pilih semua) ({{ $inactiveCashierCount }} nonaktif)"
        >
            <svg class="w-4 h-4 mr-1.5 text-[#005e6a] dark:text-teal-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Aktifkan Kasir ({{ $inactiveCashierCount }})
        </button>
        @endif

        <!-- Tombol Nonaktifkan Kasir (Filter Angkatan / NIS / Pilih Semua) -->
        @if(($activeCashierCount ?? 0) > 0)
        <button
            type="button"
            onclick="openCashierBulkModal('deactivate')"
            class="w-auto bg-amber-50 dark:bg-amber-500/10 hover:bg-amber-100 dark:hover:bg-amber-500/20 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30 px-3 py-2 rounded-lg text-sm font-medium inline-flex items-center shadow-sm whitespace-nowrap cursor-pointer transition-colors"
            title="Nonaktifkan kasir terpilih (filter angkatan 3 digit NIS, NIS tertentu, atau pilih semua) tanpa menghapus histori transaksi ({{ $activeCashierCount }} aktif)"
        >
            <svg class="w-4 h-4 mr-1.5 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
            </svg>
            Nonaktifkan Kasir ({{ $activeCashierCount }})
        </button>
        @endif

        <!-- Tombol Hapus Kasir (Filter Angkatan / NIS / Pilih Semua) -->
        @if(($cashierCount ?? 0) > 0)
        <button 
            type="button" 
            onclick="openCashierBulkModal('delete')" 
            class="w-auto bg-red-50 dark:bg-red-500/10 hover:bg-red-100 dark:hover:bg-red-500/20 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-500/30 px-3 py-2 rounded-lg text-sm font-medium inline-flex items-center shadow-sm whitespace-nowrap cursor-pointer transition-colors"
            title="Hapus permanen kasir terpilih yang belum memiliki histori transaksi/presensi ({{ $cashierCount }} kasir)"
        >
            <svg class="w-4 h-4 mr-1.5 text-red-600 dark:text-red-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
            Hapus Kasir ({{ $cashierCount }})
        </button>
        @endif

        <!-- Tombol Import Siswa (Excel / CSV) -->
        <button type="button" onclick="openImportModal()" class="w-auto bg-emerald-600 hover:bg-emerald-700 text-white px-3.5 py-2 rounded-lg text-sm font-medium inline-flex items-center shadow-sm whitespace-nowrap cursor-pointer transition-colors">
            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
            </svg>
            Import Siswa
        </button>

        <x-export-buttons
            form-id="userFilterForm"
            :excel-url="route('admin.users.export', ['format' => 'excel'] + request()->except('page'))"
            :pdf-url="route('admin.users.export', ['format' => 'pdf'] + request()->except('page'))"
        />

        <!-- Tombol Tambah User (Kompak / W-Auto) -->
        <a href="{{ route('admin.users.create') }}" class="w-auto bg-bni-teal hover:bg-bni-teal-dark text-white px-4 py-2 rounded-lg text-sm font-medium inline-flex items-center shadow-sm whitespace-nowrap transition-colors">
            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Tambah User Baru
        </a>
    </div>
</div>

@php
    $hasActiveFilter = !empty($search) || !empty($selectedRole) || ($selectedStatus !== null && $selectedStatus !== '');
@endphp

@if($hasActiveFilter)
<div class="mb-3 text-xs text-stone-500 dark:text-stone-400 flex flex-wrap items-center justify-between gap-2">
    <span>
        Menampilkan <strong>{{ $totalUsers }}</strong> user
        @if(!empty($search)) dengan kata kunci "<strong class="text-[#111111] dark:text-[#F8EEE8]">{{ $search }}</strong>"@endif
        @if(!empty($selectedRole)) [Role: <strong class="text-[#111111] dark:text-[#F8EEE8]">{{ $selectedRole }}</strong>]@endif
        @if($selectedStatus !== null && $selectedStatus !== '') [Status: <strong class="text-[#111111] dark:text-[#F8EEE8]">{{ $selectedStatus === '1' ? 'Aktif' : 'Nonaktif' }}</strong>]@endif
    </span>
    <a href="{{ route('admin.users') }}" class="text-[#005e6a] dark:text-teal-400 hover:underline font-medium">Tampilkan Semua</a>
</div>
@endif

<div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
    <div class="p-6">
        <div class="overflow-x-auto">
            <table id="usersTable" class="w-full text-sm text-left">
                <thead class="text-xs text-stone-500 dark:text-stone-400 uppercase bg-ws-muted dark:bg-ws-dark-muted">
                    <tr>
                        <th class="px-4 py-3 rounded-l-lg">Nama Lengkap</th>
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">NIS / Kelas</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 rounded-r-lg">Aksi</th>
                    </tr>
                </thead>
                <tbody id="userTableBody"></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Import Siswa (Excel / CSV) -->
<div id="importStudentModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-black/50 dark:bg-black/75 backdrop-blur-xs transition-opacity p-4">
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden border border-ws-border dark:border-ws-dark-border animate-in fade-in duration-200">
        <div class="px-6 py-4 bg-gradient-to-r from-emerald-600 to-teal-600 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold">Import Data Siswa</h3>
                    <p class="text-xs text-emerald-100">Upload file Excel / CSV ke tabel user dengan role Kasir</p>
                </div>
            </div>
            <button type="button" onclick="closeImportModal()" class="text-white/80 hover:text-white rounded-lg p-1.5 hover:bg-white/10 transition-colors cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="{{ route('admin.users.import') }}" method="POST" enctype="multipart/form-data" class="p-6">
            @csrf

            <!-- Template Download & Info Box -->
            <div class="p-3.5 bg-emerald-50 dark:bg-emerald-500/10 rounded-xl border border-emerald-200 dark:border-emerald-500/25 text-xs text-emerald-900 dark:text-emerald-200 mb-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="font-bold flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Format Kolom yang Didukung:
                    </span>
                    <a href="{{ route('admin.users.template') }}" class="font-bold text-emerald-700 dark:text-emerald-300 hover:text-emerald-900 dark:hover:text-emerald-200 underline inline-flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        Download Template (.csv)
                    </a>
                </div>
                <p class="text-stone-600 dark:text-stone-300 leading-relaxed">
                    Pastikan baris pertama berisi header: <strong>Nama Siswa</strong>, <strong>NIS</strong>, <strong>Kelas</strong>, <strong>Username</strong> <em>(opsional)</em>, <strong>Password</strong> <em>(opsional)</em>.
                </p>
                <div class="mt-2 pt-2 border-t border-emerald-200/60 dark:border-emerald-500/20 text-[11px] text-emerald-800 dark:text-emerald-300">
                    💡 <em>Semua siswa yang diimport otomatis mendapat role <strong>Kasir</strong> dan status <strong>Aktif</strong>. Username dan Password awal otomatis menggunakan nomor <strong>NIS</strong> siswa.</em>
                </div>
            </div>

            <!-- Upload File -->
            <div class="mb-4">
                <label for="import_file" class="block mb-2 text-sm font-semibold text-gray-800 dark:text-stone-200">
                    Pilih File Excel / CSV <span class="text-red-500">*</span>
                </label>
                <input type="file" name="file" id="import_file" required accept=".xlsx,.csv,.txt"
                    class="block w-full text-sm text-stone-500 dark:text-stone-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 dark:file:bg-emerald-500/15 file:text-emerald-700 dark:file:text-emerald-300 hover:file:bg-emerald-100 dark:hover:file:bg-emerald-500/25 border border-ws-border dark:border-ws-dark-border rounded-lg cursor-pointer bg-ws-muted/50 dark:bg-ws-dark-canvas focus:outline-none">
                <span class="text-[11px] text-stone-400 dark:text-stone-500 mt-1 block">Mendukung format Microsoft Excel (.xlsx) atau CSV (.csv). Maksimal 5 MB.</span>
            </div>

            <!-- Default Password -->
            <div class="mb-6">
                <label for="default_password" class="block mb-1.5 text-sm font-semibold text-gray-800 dark:text-stone-200">
                    Password Cadangan <span class="text-xs font-normal text-stone-500 dark:text-stone-400">(Hanya digunakan jika baris siswa tidak memiliki NIS)</span>
                </label>
                <input type="text" name="default_password" id="default_password" placeholder="Opsional (minimal 6 karakter)"
                    class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-emerald-500 focus:border-emerald-500 block w-full p-2.5 font-mono">
                <span class="text-[11px] text-stone-400 dark:text-stone-500 mt-1 block">Jika dikosongkan, siswa tanpa NIS akan menggunakan username-nya sebagai password awal.</span>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-ws-border dark:border-ws-dark-border">
                <button type="button" onclick="closeImportModal()" class="px-4 py-2 text-sm font-medium text-stone-600 dark:text-stone-300 bg-ws-muted dark:bg-ws-dark-muted hover:bg-stone-200/80 dark:hover:bg-[#352c27] rounded-lg transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm transition-colors flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    Mulai Import Siswa
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Filter & Aksi Massal Kasir (Nonaktifkan / Hapus) -->
<div id="cashierBulkModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 dark:bg-black/75 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-2xl max-w-2xl w-full shadow-2xl overflow-hidden transform transition-all border border-ws-border dark:border-ws-dark-border">
        <!-- Modal Header -->
        <div id="cashierBulkHeader" class="p-5 border-b flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div id="cashierBulkIconWrap" class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0">
                    <svg id="cashierBulkIconActivate" class="hidden w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <svg id="cashierBulkIconDeactivate" class="hidden w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                    <svg id="cashierBulkIconDelete" class="hidden w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <div>
                    <h3 id="cashierBulkTitle" class="text-base font-bold text-[#111111] dark:text-[#F8EEE8]">Kelola Kasir</h3>
                    <p id="cashierBulkSubtitle" class="text-xs"></p>
                </div>
            </div>
            <button type="button" onclick="closeCashierBulkModal()" class="text-stone-400 hover:text-stone-700 dark:hover:text-[#F8EEE8] p-1 rounded-lg hover:bg-ws-muted dark:hover:bg-ws-dark-muted transition-colors cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Modal Body & Form -->
        <form id="cashierBulkForm" method="POST" action="{{ route('admin.users.deactivate-all-cashiers') }}" class="p-5 sm:p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="cashierBulkMethodInput" value="DELETE" disabled>
            <div id="cashierBulkHiddenInputs"></div>

            <!-- Info / Peringatan Aksi -->
            <div id="cashierBulkNotice" class="p-3 rounded-xl border text-xs flex items-start gap-2">
                <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span id="cashierBulkNoticeText"></span>
            </div>

            <!-- Filter 3 Digit Awal NIS (Angkatan) -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-semibold text-stone-700 dark:text-stone-300">Filter Angkatan (3 Digit Awal NIS)</span>
                    <span id="cashierVisibleCountLabel" class="text-[11px] text-stone-500 dark:text-stone-400"></span>
                </div>
                <div id="cashierPrefixChips" class="flex flex-wrap gap-1.5"></div>
            </div>

            <!-- Cari Nama / NIS Tertentu / Kelas -->
            <div class="relative flex items-center">
                <span class="pointer-events-none text-gray-400 flex items-center justify-center absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input
                    type="text"
                    id="cashierBulkSearch"
                    placeholder="Cari nama, NIS tertentu (pisah koma untuk banyak NIS), atau kelas..."
                    autocomplete="off"
                    class="w-full text-sm bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 rounded-lg pl-9 pr-9 py-2 focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal transition-colors"
                >
                <button
                    type="button"
                    id="clearCashierBulkSearch"
                    class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 p-1 cursor-pointer"
                    title="Hapus kata kunci"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Bar Kontrol Pilih Semua & Counter -->
            <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border rounded-lg text-xs">
                <label class="inline-flex items-center gap-2 font-medium text-stone-700 dark:text-stone-200 cursor-pointer select-none">
                    <input
                        type="checkbox"
                        id="cashierSelectAllVisible"
                        class="w-4 h-4 rounded border-ws-border dark:border-ws-dark-border text-[#005e6a] focus:ring-bni-teal cursor-pointer"
                    >
                    <span id="cashierSelectAllLabel">Pilih semua yang tampil (0)</span>
                </label>

                <div class="flex items-center gap-2.5">
                    <span id="cashierSelectedCountBadge" class="font-semibold text-stone-700 dark:text-stone-200">0 kasir dipilih</span>
                    <button
                        type="button"
                        id="clearCashierSelectionBtn"
                        class="hidden text-red-600 dark:text-red-400 hover:underline font-medium cursor-pointer"
                    >
                        Bersihkan pilihan
                    </button>
                </div>
            </div>

            <!-- Daftar Siswa Kasir -->
            <div id="cashierBulkList" class="max-h-72 overflow-y-auto divide-y divide-ws-border dark:divide-ws-dark-border border border-ws-border dark:border-ws-dark-border rounded-xl bg-ws-card dark:bg-ws-dark-canvas/40"></div>

            <!-- Footer Aksi -->
            <div class="flex items-center justify-between gap-3 pt-4 border-t border-ws-border dark:border-ws-dark-border">
                <span id="cashierBulkFooterHint" class="text-[11px] text-stone-500 dark:text-stone-400">
                    Pilihan tetap tersimpan saat Anda berpindah angkatan atau pencarian.
                </span>
                <div class="flex items-center gap-2.5 shrink-0">
                    <button type="button" onclick="closeCashierBulkModal()" class="px-4 py-2 text-sm font-medium text-stone-600 dark:text-stone-300 bg-ws-muted dark:bg-ws-dark-muted hover:bg-stone-200/80 dark:hover:bg-[#352c27] rounded-lg transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="cashierBulkSubmitBtn" disabled class="px-5 py-2.5 text-sm font-semibold text-white rounded-lg shadow-sm transition-colors flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        <span id="cashierBulkSubmitText">Pilih Kasir</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    const CASHIER_LIST_URL = @json(route('admin.users.cashiers'));
    const CASHIER_BULK_ROUTES = {
        activate: @json(route('admin.users.activate-cashiers')),
        deactivate: @json(route('admin.users.deactivate-all-cashiers')),
        delete: @json(route('admin.users.delete-all-cashiers')),
    };

    window.openImportModal = function() {
        const modal = document.getElementById('importStudentModal');
        if (modal) {
            modal.classList.remove('hidden');
        }
    };

    window.closeImportModal = function() {
        const modal = document.getElementById('importStudentModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    };

    (function () {
        const modal = document.getElementById('cashierBulkModal');
        const form = document.getElementById('cashierBulkForm');
        const methodInput = document.getElementById('cashierBulkMethodInput');
        const hiddenInputs = document.getElementById('cashierBulkHiddenInputs');
        const headerEl = document.getElementById('cashierBulkHeader');
        const iconWrapEl = document.getElementById('cashierBulkIconWrap');
        const iconActivateEl = document.getElementById('cashierBulkIconActivate');
        const iconDeactivateEl = document.getElementById('cashierBulkIconDeactivate');
        const iconDeleteEl = document.getElementById('cashierBulkIconDelete');
        const titleEl = document.getElementById('cashierBulkTitle');
        const subtitleEl = document.getElementById('cashierBulkSubtitle');
        const noticeEl = document.getElementById('cashierBulkNotice');
        const noticeTextEl = document.getElementById('cashierBulkNoticeText');
        const prefixChipsEl = document.getElementById('cashierPrefixChips');
        const visibleCountLabelEl = document.getElementById('cashierVisibleCountLabel');
        const searchInputEl = document.getElementById('cashierBulkSearch');
        const clearSearchBtn = document.getElementById('clearCashierBulkSearch');
        const selectAllCheckbox = document.getElementById('cashierSelectAllVisible');
        const selectAllLabel = document.getElementById('cashierSelectAllLabel');
        const selectedCountBadge = document.getElementById('cashierSelectedCountBadge');
        const clearSelectionBtn = document.getElementById('clearCashierSelectionBtn');
        const listEl = document.getElementById('cashierBulkList');
        const submitBtn = document.getElementById('cashierBulkSubmitBtn');
        const submitTextEl = document.getElementById('cashierBulkSubmitText');

        const MODE_CONFIG = {
            activate: {
                action: CASHIER_BULK_ROUTES.activate,
                method: 'POST',
                title: 'Aktifkan Kasir',
                subtitle: 'Aktifkan kembali kasir nonaktif berdasarkan angkatan (3 digit awal NIS), NIS tertentu, atau pilih semua',
                subtitleClass: 'text-xs text-teal-700 dark:text-teal-300',
                headerClass: 'p-5 border-b bg-teal-50/80 dark:bg-teal-500/10 border-teal-100 dark:border-teal-500/25 flex items-center justify-between',
                iconWrapClass: 'w-10 h-10 rounded-xl bg-teal-100 dark:bg-teal-500/20 text-teal-700 dark:text-teal-300 flex items-center justify-center shrink-0',
                noticeClass: 'p-3 rounded-xl border bg-teal-50 dark:bg-teal-500/10 border-teal-200 dark:border-teal-500/25 text-teal-800 dark:text-teal-200 text-xs flex items-start gap-2',
                noticeText: 'Akun Kasir terpilih yang sebelumnya nonaktif akan diaktifkan kembali sehingga dapat login dan bertugas di loket kasir.',
                submitClass: 'px-5 py-2.5 text-sm font-semibold text-white bg-bni-teal hover:bg-bni-teal-dark rounded-lg shadow-sm transition-colors flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed',
                submitLabel: (count) => count > 0 ? `Aktifkan ${count} Kasir` : 'Pilih Kasir untuk Diaktifkan',
            },
            deactivate: {
                action: CASHIER_BULK_ROUTES.deactivate,
                method: 'POST',
                title: 'Nonaktifkan Kasir',
                subtitle: 'Filter berdasarkan angkatan (3 digit awal NIS), NIS tertentu, atau pilih semua',
                subtitleClass: 'text-xs text-amber-700 dark:text-amber-300',
                headerClass: 'p-5 border-b bg-amber-50/80 dark:bg-amber-500/10 border-amber-100 dark:border-amber-500/25 flex items-center justify-between',
                iconWrapClass: 'w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0',
                noticeClass: 'p-3 rounded-xl border bg-emerald-50 dark:bg-emerald-500/10 border-emerald-200 dark:border-emerald-500/25 text-emerald-800 dark:text-emerald-200 text-xs flex items-start gap-2',
                noticeText: 'Akun Kasir terpilih tidak akan bisa login lagi, namun seluruh histori transaksi, laporan keuangan, presensi shift, dan arsip EOD tetap utuh 100%.',
                submitClass: 'px-5 py-2.5 text-sm font-semibold text-white bg-amber-600 hover:bg-amber-700 rounded-lg shadow-sm transition-colors flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed',
                submitLabel: (count) => count > 0 ? `Nonaktifkan ${count} Kasir` : 'Pilih Kasir untuk Dinonaktifkan',
            },
            delete: {
                action: CASHIER_BULK_ROUTES.delete,
                method: 'DELETE',
                title: 'Hapus Kasir',
                subtitle: 'Tindakan permanen untuk akun kasir yang belum memiliki histori operasional',
                subtitleClass: 'text-xs text-red-600 dark:text-red-400',
                headerClass: 'p-5 border-b bg-red-50/80 dark:bg-red-500/10 border-red-100 dark:border-red-500/25 flex items-center justify-between',
                iconWrapClass: 'w-10 h-10 rounded-xl bg-red-100 dark:bg-red-500/20 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0',
                noticeClass: 'p-3 rounded-xl border bg-amber-50 dark:bg-amber-500/10 border-amber-200 dark:border-amber-500/25 text-amber-800 dark:text-amber-200 text-xs flex items-start gap-2',
                noticeText: 'Penghapusan bersifat permanen dan tidak dapat dibatalkan. Akun dengan badge "Ada Histori" otomatis dikunci agar data transaksi dan audit tidak ikut terhapus — gunakan "Nonaktifkan Kasir" untuk akun tersebut.',
                submitClass: 'px-5 py-2.5 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-lg shadow-sm transition-colors flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed',
                submitLabel: (count) => count > 0 ? `Hapus Permanen ${count} Kasir` : 'Pilih Kasir untuk Dihapus',
            },
        };

        let cashierItems = [];
        let isLoadingItems = false;
        let loadError = '';
        let openRequestId = 0;
        let currentMode = 'deactivate';
        let activePrefix = 'ALL';
        let searchQuery = '';
        const selectedIds = new Set();

        function getModeItems() {
            if (currentMode === 'activate') {
                return cashierItems.filter((item) => !item.is_active);
            }
            if (currentMode === 'deactivate') {
                return cashierItems.filter((item) => item.is_active);
            }
            return cashierItems;
        }

        function isItemSelectable(item) {
            return !(currentMode === 'delete' && item.has_history);
        }

        function matchesPrefix(item) {
            if (activePrefix === 'ALL') return true;
            if (activePrefix === 'NONE') return !item.nis_prefix;
            return item.nis_prefix === activePrefix;
        }

        function matchesSearch(item) {
            const raw = searchQuery.trim().toLowerCase();
            if (!raw) return true;

            const fields = [
                item.full_name || '',
                item.student_number || '',
                item.username || '',
                item.class_group || '',
            ].map((val) => val.toLowerCase());

            if (/[,;\n]/.test(raw)) {
                const tokens = raw.split(/[,;\n]+/).map((t) => t.trim()).filter(Boolean);
                if (tokens.length === 0) return true;
                return tokens.some((token) => fields.some((field) => field.includes(token)));
            }

            return fields.some((field) => field.includes(raw));
        }

        function getFilteredItems() {
            return getModeItems().filter((item) => matchesPrefix(item) && matchesSearch(item));
        }

        function buildPrefixGroups(modeItems) {
            const prefixCounts = new Map();
            let withoutNisCount = 0;

            modeItems.forEach((item) => {
                if (item.nis_prefix) {
                    prefixCounts.set(item.nis_prefix, (prefixCounts.get(item.nis_prefix) || 0) + 1);
                } else {
                    withoutNisCount++;
                }
            });

            const sortedPrefixes = Array.from(prefixCounts.entries()).sort((a, b) => a[0].localeCompare(b[0]));
            const groups = [{ key: 'ALL', label: `Semua (${modeItems.length})` }];

            sortedPrefixes.forEach(([prefix, count]) => {
                groups.push({ key: prefix, label: `Angkatan ${prefix} (${count})` });
            });

            if (withoutNisCount > 0) {
                groups.push({ key: 'NONE', label: `Tanpa NIS (${withoutNisCount})` });
            }

            return groups;
        }

        function renderPrefixChips() {
            prefixChipsEl.textContent = '';
            if (isLoadingItems || loadError) {
                return;
            }

            const modeItems = getModeItems();
            const groups = buildPrefixGroups(modeItems);

            if (!groups.some((g) => g.key === activePrefix)) {
                activePrefix = 'ALL';
            }

            groups.forEach((group) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                const isActive = group.key === activePrefix;
                btn.className = isActive
                    ? 'px-2.5 py-1 rounded-full text-xs font-semibold bg-teal-600 text-white border border-teal-600 shadow-xs cursor-pointer transition-colors'
                    : 'px-2.5 py-1 rounded-full text-xs font-medium bg-ws-muted dark:bg-ws-dark-muted text-stone-700 dark:text-stone-200 border border-ws-border dark:border-ws-dark-border hover:bg-stone-200/70 dark:hover:bg-[#352c27] cursor-pointer transition-colors';
                btn.textContent = group.label;
                btn.addEventListener('click', function () {
                    activePrefix = group.key;
                    renderAll();
                });
                prefixChipsEl.appendChild(btn);
            });
        }

        function createBadge(text, className) {
            const span = document.createElement('span');
            span.className = className;
            span.textContent = text;
            return span;
        }

        function syncSelectionControls(filteredItems) {
            const selectableVisible = filteredItems.filter(isItemSelectable);
            const selectedVisibleCount = selectableVisible.filter((item) => selectedIds.has(item.id)).length;

            selectAllLabel.textContent = `Pilih semua yang tampil (${selectableVisible.length})`;
            selectAllCheckbox.disabled = isLoadingItems || Boolean(loadError) || selectableVisible.length === 0;
            selectAllCheckbox.checked = selectableVisible.length > 0 && selectedVisibleCount === selectableVisible.length;
            selectAllCheckbox.indeterminate = selectedVisibleCount > 0 && selectedVisibleCount < selectableVisible.length;

            const totalSelected = selectedIds.size;
            selectedCountBadge.textContent = `${totalSelected} kasir dipilih`;
            clearSelectionBtn.classList.toggle('hidden', totalSelected === 0);

            const cfg = MODE_CONFIG[currentMode];
            submitBtn.disabled = isLoadingItems || totalSelected === 0;
            submitTextEl.textContent = cfg.submitLabel(totalSelected);

            hiddenInputs.textContent = '';
            selectedIds.forEach((id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'user_ids[]';
                input.value = String(id);
                hiddenInputs.appendChild(input);
            });
        }

        function renderList() {
            listEl.textContent = '';

            if (isLoadingItems) {
                visibleCountLabelEl.textContent = 'Memuat data...';
                const loading = document.createElement('div');
                loading.className = 'px-4 py-8 text-center text-xs text-stone-500 dark:text-stone-400';
                loading.textContent = 'Memuat daftar kasir...';
                listEl.appendChild(loading);
                syncSelectionControls([]);
                return;
            }

            if (loadError) {
                visibleCountLabelEl.textContent = 'Gagal memuat data';
                const errWrap = document.createElement('div');
                errWrap.className = 'px-4 py-8 text-center text-xs text-red-600 dark:text-red-400 space-y-2';

                const errMsg = document.createElement('p');
                errMsg.textContent = loadError;
                errWrap.appendChild(errMsg);

                const retryBtn = document.createElement('button');
                retryBtn.type = 'button';
                retryBtn.className = 'px-3 py-1.5 rounded-lg bg-ws-muted dark:bg-ws-dark-muted text-stone-700 dark:text-stone-200 hover:bg-stone-200/80 dark:hover:bg-[#352c27] font-medium cursor-pointer';
                retryBtn.textContent = 'Muat Ulang';
                retryBtn.addEventListener('click', loadCashierItems);
                errWrap.appendChild(retryBtn);

                listEl.appendChild(errWrap);
                syncSelectionControls([]);
                return;
            }

            const modeItems = getModeItems();
            const filteredItems = getFilteredItems();

            visibleCountLabelEl.textContent = `Menampilkan ${filteredItems.length} dari ${modeItems.length} kasir`;

            if (filteredItems.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'px-4 py-8 text-center text-xs text-stone-500 dark:text-stone-400';
                empty.textContent = 'Tidak ada kasir yang cocok dengan filter angkatan atau pencarian ini.';
                listEl.appendChild(empty);
                syncSelectionControls(filteredItems);
                return;
            }

            filteredItems.forEach((item) => {
                const selectable = isItemSelectable(item);
                const isChecked = selectable && selectedIds.has(item.id);

                const row = document.createElement('label');
                row.className = selectable
                    ? 'flex items-center justify-between gap-3 px-3.5 py-2.5 hover:bg-ws-muted/60 dark:hover:bg-ws-dark-muted/60 transition-colors cursor-pointer'
                    : 'flex items-center justify-between gap-3 px-3.5 py-2.5 bg-gray-50/70 dark:bg-ws-dark-card/60 opacity-75 cursor-not-allowed';

                const left = document.createElement('div');
                left.className = 'flex items-start gap-3 min-w-0';

                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.checked = isChecked;
                checkbox.disabled = !selectable;
                checkbox.className = 'mt-0.5 w-4 h-4 rounded border-ws-border dark:border-ws-dark-border text-[#005e6a] focus:ring-bni-teal shrink-0 disabled:opacity-50';
                checkbox.addEventListener('change', function () {
                    if (!selectable) return;
                    if (checkbox.checked) {
                        selectedIds.add(item.id);
                    } else {
                        selectedIds.delete(item.id);
                    }
                    syncSelectionControls(getFilteredItems());
                });

                const info = document.createElement('div');
                info.className = 'min-w-0';

                const nameLine = document.createElement('div');
                nameLine.className = 'flex flex-wrap items-center gap-1.5';

                const nameEl = document.createElement('span');
                nameEl.className = 'text-sm font-medium text-[#111111] dark:text-[#F8EEE8] truncate';
                nameEl.textContent = item.full_name;
                nameLine.appendChild(nameEl);

                if (currentMode === 'delete') {
                    if (item.is_active) {
                        nameLine.appendChild(createBadge('Aktif', 'text-[10px] px-1.5 py-0.5 rounded font-medium bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'));
                    } else {
                        nameLine.appendChild(createBadge('Nonaktif', 'text-[10px] px-1.5 py-0.5 rounded font-medium bg-gray-100 text-gray-600 dark:bg-ws-dark-muted dark:text-stone-400'));
                    }

                    if (item.has_history) {
                        nameLine.appendChild(createBadge('Ada Histori', 'text-[10px] px-1.5 py-0.5 rounded font-semibold bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300'));
                    }
                }

                const metaLine = document.createElement('div');
                metaLine.className = 'text-xs text-stone-500 dark:text-stone-400 mt-0.5 flex flex-wrap items-center gap-x-2';

                const nisSpan = document.createElement('span');
                nisSpan.className = 'font-mono';
                nisSpan.textContent = 'NIS: ' + (item.student_number || '-');
                metaLine.appendChild(nisSpan);

                const classSpan = document.createElement('span');
                classSpan.textContent = '· Kelas: ' + (item.class_group || '-');
                metaLine.appendChild(classSpan);

                info.appendChild(nameLine);
                info.appendChild(metaLine);
                left.appendChild(checkbox);
                left.appendChild(info);
                row.appendChild(left);

                if (!selectable) {
                    const lockNote = document.createElement('span');
                    lockNote.className = 'text-[11px] text-amber-700 dark:text-amber-300 font-medium shrink-0';
                    lockNote.textContent = 'Terkunci';
                    row.appendChild(lockNote);
                }

                listEl.appendChild(row);
            });

            syncSelectionControls(filteredItems);
        }

        function renderAll() {
            renderPrefixChips();
            renderList();
        }

        function loadCashierItems() {
            const requestId = ++openRequestId;
            isLoadingItems = true;
            loadError = '';
            renderAll();

            fetch(CASHIER_LIST_URL, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            })
                .then((res) => {
                    if (!res.ok) {
                        throw new Error('Gagal memuat daftar kasir.');
                    }
                    return res.json();
                })
                .then((payload) => {
                    if (requestId !== openRequestId) return;
                    cashierItems = Array.isArray(payload.cashiers) ? payload.cashiers : [];
                    isLoadingItems = false;
                    renderAll();
                })
                .catch(() => {
                    if (requestId !== openRequestId) return;
                    isLoadingItems = false;
                    loadError = 'Gagal memuat daftar kasir. Silakan coba lagi.';
                    renderAll();
                });
        }

        window.openCashierBulkModal = function (mode) {
            if (!modal || !MODE_CONFIG[mode]) return;
            currentMode = mode;
            activePrefix = 'ALL';
            searchQuery = '';
            selectedIds.clear();

            const cfg = MODE_CONFIG[mode];
            form.action = cfg.action;
            methodInput.disabled = cfg.method !== 'DELETE';
            headerEl.className = cfg.headerClass;
            iconWrapEl.className = cfg.iconWrapClass;
            iconActivateEl.classList.toggle('hidden', mode !== 'activate');
            iconDeactivateEl.classList.toggle('hidden', mode !== 'deactivate');
            iconDeleteEl.classList.toggle('hidden', mode !== 'delete');
            titleEl.textContent = cfg.title;
            subtitleEl.textContent = cfg.subtitle;
            subtitleEl.className = cfg.subtitleClass;
            noticeEl.className = cfg.noticeClass;
            noticeTextEl.textContent = cfg.noticeText;
            submitBtn.className = cfg.submitClass;

            if (searchInputEl) {
                searchInputEl.value = '';
            }
            if (clearSearchBtn) {
                clearSearchBtn.classList.add('hidden');
            }

            modal.classList.remove('hidden');
            loadCashierItems();
            if (searchInputEl) {
                searchInputEl.focus();
            }
        };

        window.closeCashierBulkModal = function () {
            if (modal) {
                modal.classList.add('hidden');
            }
        };

        if (searchInputEl) {
            searchInputEl.addEventListener('input', function () {
                searchQuery = searchInputEl.value;
                if (clearSearchBtn) {
                    clearSearchBtn.classList.toggle('hidden', searchQuery.trim() === '');
                }
                renderList();
            });
        }

        if (clearSearchBtn && searchInputEl) {
            clearSearchBtn.addEventListener('click', function () {
                searchInputEl.value = '';
                searchQuery = '';
                clearSearchBtn.classList.add('hidden');
                renderList();
                searchInputEl.focus();
            });
        }

        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function () {
                const selectableVisible = getFilteredItems().filter(isItemSelectable);
                if (selectAllCheckbox.checked) {
                    selectableVisible.forEach((item) => selectedIds.add(item.id));
                } else {
                    selectableVisible.forEach((item) => selectedIds.delete(item.id));
                }
                renderList();
            });
        }

        if (clearSelectionBtn) {
            clearSelectionBtn.addEventListener('click', function () {
                selectedIds.clear();
                renderList();
            });
        }

        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    closeCashierBulkModal();
                }
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeCashierBulkModal();
            }
        });
    })();

    document.addEventListener('DOMContentLoaded', function () {
        const importModal = document.getElementById('importStudentModal');
        if (importModal) {
            importModal.addEventListener('click', function(e) {
                if (e.target === importModal) {
                    closeImportModal();
                }
            });
        }

        const searchInput = document.getElementById('searchUserInput');
        const filterForm = document.getElementById('userFilterForm');
        let searchDebounceTimer = null;

        if (searchInput && filterForm) {
            if (searchInput.value.trim() !== '') {
                const len = searchInput.value.length;
                searchInput.focus();
                searchInput.setSelectionRange(len, len);
            }
        }
    });
</script>
@endsection

@push('scripts')
<script>
    $(function () {
        const table = window.initAdminDataTable('#usersTable', {
            processing: true,
            serverSide: true,
            searching: false,
            ordering: false,
            pageLength: 20,
            ajax: {
                url: '{{ route('admin.users') }}',
                data: function (d) {
                    d.search = $('#searchUserInput').val();
                    d.role = $('#roleFilterSelect').val();
                    d.status = $('#statusFilterSelect').val();
                }
            },
            columns: [
                { data: 'full_name_badge', name: 'full_name', className: 'px-4 py-3 font-medium' },
                { data: 'username', name: 'username', className: 'px-4 py-3' },
                { data: 'role_badge', name: 'role', className: 'px-4 py-3' },
                { data: 'student_info', name: 'student_number', className: 'px-4 py-3' },
                { data: 'status_label', name: 'is_active', className: 'px-4 py-3' },
                { data: 'action', name: 'action', className: 'px-4 py-3' }
            ],
            createdRow: function (row) {
                $(row).addClass('user-row border-b dark:border-ws-dark-border hover:bg-ws-muted/60 dark:hover:bg-ws-dark-muted/60 transition-colors');
            }
        });

        let userSearchTimer;
        $('#searchUserInput').on('input', function () {
            clearTimeout(userSearchTimer);
            userSearchTimer = setTimeout(function () {
                table.ajax.reload();
            }, 400);
        });

        $('#roleFilterSelect, #statusFilterSelect').on('change', function () {
            table.ajax.reload();
        });

        $('#userFilterForm').on('submit', function (e) {
            e.preventDefault();
            table.ajax.reload();
        });
    });
</script>
@endpush
