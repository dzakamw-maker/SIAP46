@extends('layouts.admin')

@section('page_title', 'Rekap Harian (End of Day)')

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

<div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
    <div class="p-6">
        @php
            $hasActiveFilter = !empty($startDate) || !empty($endDate) || !empty($verificationStatus);
        @endphp

        <div class="mb-5 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div>
                <h3 class="text-lg font-semibold text-[#111111] dark:text-[#F8EEE8]">Laporan Rekonsiliasi Kasir (EOD)</h3>
                <p class="text-sm text-stone-500 dark:text-stone-400 mt-1">Periksa kesesuaian uang tunai di laci, saldo mutasi BNI, dan sisa materai dari kasir siswa.</p>
            </div>
            <x-export-buttons
                form-id="eodFilterForm"
                :excel-url="route('admin.eod.export', ['format' => 'excel'] + request()->except('page'))"
                :pdf-url="route('admin.eod.export', ['format' => 'pdf'] + request()->except('page'))"
            />
        </div>

        <form id="eodFilterForm" method="GET" action="{{ route('admin.eod') }}" class="mb-5 flex flex-wrap items-end gap-2">
            <div>
                <label for="eodStartDate" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Dari Tanggal</label>
                <input
                    type="date"
                    id="eodStartDate"
                    name="start_date"
                    value="{{ $startDate ?? '' }}"
                    class="py-2 px-3 text-sm bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal shadow-sm"
                >
            </div>

            <div>
                <label for="eodEndDate" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Sampai Tanggal</label>
                <input
                    type="date"
                    id="eodEndDate"
                    name="end_date"
                    value="{{ $endDate ?? '' }}"
                    class="py-2 px-3 text-sm bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal shadow-sm"
                >
            </div>

            <div>
                <label for="eodStatusFilter" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Status Verifikasi</label>
                <select
                    name="verification_status"
                    id="eodStatusFilter"
                    class="py-2 pl-3 pr-8 text-sm bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal shadow-sm text-stone-700 dark:text-stone-200 cursor-pointer"
                >
                    <option value="">Semua Status</option>
                    <option value="verified" {{ ($verificationStatus ?? '') === 'verified' ? 'selected' : '' }}>Terverifikasi</option>
                    <option value="pending" {{ ($verificationStatus ?? '') === 'pending' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                </select>
            </div>

            <button type="submit" class="px-4 py-2 bg-bni-teal hover:bg-bni-teal-dark text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
                Filter
            </button>

            @if($hasActiveFilter)
                <a href="{{ route('admin.eod') }}" class="text-xs text-red-600 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300 hover:underline font-medium inline-flex items-center gap-1 px-2 py-2.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    Reset
                </a>
                <span class="text-xs text-stone-500 dark:text-stone-400 ml-auto">
                    Menampilkan <strong>{{ $totalRecaps }}</strong> laporan EOD sesuai filter.
                </span>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table id="eodTable" class="w-full text-sm text-left">
                <thead class="text-xs text-stone-500 dark:text-stone-400 uppercase bg-ws-muted dark:bg-ws-dark-muted">
                    <tr>
                        <th class="px-4 py-3 rounded-l-lg">Tanggal</th>
                        <th class="px-4 py-3">Petugas Kasir</th>
                        <th class="px-4 py-3 text-right">Saldo BNI Aktual</th>
                        <th class="px-4 py-3 text-right">Uang Kas Fisik</th>
                        <th class="px-4 py-3 text-center">Sisa Materai</th>
                        <th class="px-4 py-3">Selisih (Sistem vs Fisik)</th>
                        <th class="px-4 py-3">Catatan Kasir</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center rounded-r-lg">Aksi Guru</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Detail Rekap Harian -->
<div id="detailModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-black/40 dark:bg-black/70 backdrop-blur-sm transition-opacity p-4">
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-xl max-w-4xl w-full max-h-[90vh] flex flex-col border border-ws-border dark:border-ws-dark-border">
        <div class="flex items-center justify-between px-6 py-4 border-b border-ws-border dark:border-ws-dark-border shrink-0">
            <div class="flex items-center gap-3">
                <h3 class="text-lg font-semibold text-[#111111] dark:text-[#F8EEE8]">Detail Rekap Harian — <span id="detailDate">-</span></h3>
                <span id="detailStatusBadge" class="inline-flex items-center text-xs font-medium px-2.5 py-0.5 rounded-full"></span>
            </div>
            <button type="button" onclick="closeDetailModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 text-xl leading-none cursor-pointer">&times;</button>
        </div>

        <div class="p-6 overflow-y-auto space-y-6 flex-1">
            <div id="detailLoading" class="py-12 text-center text-sm text-stone-500 dark:text-stone-400">
                Memuat detail rekap harian...
            </div>

            <div id="detailError" class="hidden p-4 rounded-lg bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/25 text-xs text-red-700 dark:text-red-300">
                Gagal memuat detail rekap harian. Silakan coba lagi.
            </div>

            <div id="detailContent" class="hidden space-y-6">
                <!-- Perubahan Belum Ter-update EOD -->
                <div id="detailPendingEodBox" class="hidden p-4 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/25 text-xs space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold text-amber-900 dark:text-amber-300">Perubahan Belum Ter-update EOD</span>
                        <span id="detailPendingEodCount" class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300 font-medium"></span>
                    </div>
                    <div id="detailPendingEodDeltas" class="grid grid-cols-1 sm:grid-cols-3 gap-2"></div>
                    <ul id="detailPendingEodChanges" class="space-y-1.5 max-h-36 overflow-y-auto"></ul>
                </div>

                <!-- Info Petugas & Saldo Awal -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-ws-muted dark:bg-ws-dark-muted rounded-lg p-3.5 border border-ws-border dark:border-ws-dark-border text-xs space-y-1.5">
                        <div class="font-semibold text-stone-700 dark:text-stone-200 mb-2">Informasi Shift &amp; Petugas</div>
                        <div class="flex justify-between"><span class="text-gray-400">Loket Dibuka Oleh:</span><span id="detailOpenedBy" class="font-medium text-[#111111] dark:text-[#F8EEE8]">-</span></div>
                        <div class="flex justify-between"><span class="text-gray-400">EOD Dikirim Oleh:</span><span id="detailRecordedBy" class="font-medium text-[#111111] dark:text-[#F8EEE8]">-</span></div>
                        <div class="flex justify-between"><span class="text-gray-400">Diverifikasi Oleh:</span><span id="detailVerifiedBy" class="font-medium text-[#111111] dark:text-[#F8EEE8]">-</span></div>
                        <div class="flex justify-between items-start gap-3 pt-1">
                            <span class="text-gray-400 shrink-0">Kasir Berjaga:</span>
                            <div id="detailOnDutyCashiers" class="flex flex-wrap justify-end gap-1 text-right">-</div>
                        </div>
                    </div>
                    <div class="bg-ws-muted dark:bg-ws-dark-muted rounded-lg p-3.5 border border-ws-border dark:border-ws-dark-border text-xs space-y-1.5">
                        <div class="font-semibold text-stone-700 dark:text-stone-200 mb-2">Saldo Awal &amp; Catatan</div>
                        <div class="flex justify-between"><span class="text-gray-400">Saldo Awal BNI:</span><span id="detailOpeningBni" class="font-mono font-medium text-[#111111] dark:text-[#F8EEE8]">-</span></div>
                        <div class="flex justify-between"><span class="text-gray-400">Saldo Awal Kas Laci:</span><span id="detailOpeningCash" class="font-mono font-medium text-[#111111] dark:text-[#F8EEE8]">-</span></div>
                        <div class="flex justify-between gap-4"><span class="text-gray-400 shrink-0">Catatan:</span><span id="detailNotes" class="text-right text-stone-700 dark:text-stone-300">-</span></div>
                        <div class="flex justify-between gap-4"><span class="text-gray-400 shrink-0">Validasi Awal:</span><span id="detailOpeningValidation" class="text-right text-stone-700 dark:text-stone-300">-</span></div>
                    </div>
                </div>

                <!-- Rekonsiliasi Sistem vs Aktual -->
                <div>
                    <h4 class="text-sm font-semibold text-[#111111] dark:text-[#F8EEE8] mb-2">Rekonsiliasi Saldo &amp; Stok (Sistem vs Aktual)</h4>
                    <div class="overflow-x-auto rounded-lg border border-ws-border dark:border-ws-dark-border">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-ws-muted dark:bg-ws-dark-muted text-stone-500 dark:text-stone-400 uppercase">
                                <tr>
                                    <th class="px-3.5 py-2.5">Komponen</th>
                                    <th class="px-3.5 py-2.5 text-right">Hitungan Sistem</th>
                                    <th class="px-3.5 py-2.5 text-right">Input Aktual Kasir</th>
                                    <th class="px-3.5 py-2.5 text-right">Selisih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-ws-border dark:divide-ws-dark-border text-stone-700 dark:text-stone-200">
                                <tr>
                                    <td class="px-3.5 py-2.5 font-medium">Saldo BNI</td>
                                    <td class="px-3.5 py-2.5 text-right font-mono" id="detailSysBni">-</td>
                                    <td class="px-3.5 py-2.5 text-right font-mono font-semibold" id="detailActBni">-</td>
                                    <td class="px-3.5 py-2.5 text-right font-mono font-semibold" id="detailDiffBni">-</td>
                                </tr>
                                <tr>
                                    <td class="px-3.5 py-2.5 font-medium">Uang Tunai (Kas Laci)</td>
                                    <td class="px-3.5 py-2.5 text-right font-mono" id="detailSysCash">-</td>
                                    <td class="px-3.5 py-2.5 text-right font-mono font-semibold" id="detailActCash">-</td>
                                    <td class="px-3.5 py-2.5 text-right font-mono font-semibold" id="detailDiffCash">-</td>
                                </tr>
                                <tr>
                                    <td class="px-3.5 py-2.5 font-medium">Stok Materai</td>
                                    <td class="px-3.5 py-2.5 text-right font-mono" id="detailSysStamp">-</td>
                                    <td class="px-3.5 py-2.5 text-right font-mono font-semibold" id="detailActStamp">-</td>
                                    <td class="px-3.5 py-2.5 text-right font-mono font-semibold" id="detailDiffStamp">-</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Ringkasan & Daftar Transaksi -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <h4 class="text-sm font-semibold text-[#111111] dark:text-[#F8EEE8]">Transaksi Hari Ini (<span id="detailTxCount">0</span>)</h4>
                        <div class="flex flex-wrap gap-3 text-xs">
                            <span class="text-stone-500 dark:text-stone-400">Total Nominal: <strong id="detailTxAmount" class="font-mono text-[#111111] dark:text-[#F8EEE8]">Rp 0</strong></span>
                            <span class="text-stone-500 dark:text-stone-400">Total Biaya Admin: <strong id="detailTxAdmin" class="font-mono text-[#005e6a] dark:text-teal-400">Rp 0</strong></span>
                        </div>
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-ws-border dark:border-ws-dark-border max-h-56">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-ws-muted dark:bg-ws-dark-muted text-stone-500 dark:text-stone-400 uppercase sticky top-0">
                                <tr>
                                    <th class="px-3 py-2">Jam</th>
                                    <th class="px-3 py-2">Layanan</th>
                                    <th class="px-3 py-2">Customer</th>
                                    <th class="px-3 py-2">Kasir</th>
                                    <th class="px-3 py-2 text-right">Nominal</th>
                                    <th class="px-3 py-2 text-right">Admin</th>
                                    <th class="px-3 py-2 text-right">Total Bayar</th>
                                </tr>
                            </thead>
                            <tbody id="detailTxBody" class="divide-y divide-ws-border dark:divide-ws-dark-border text-stone-700 dark:text-stone-200"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Mutasi Saldo & Pergerakan Materai -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <h4 class="text-sm font-semibold text-[#111111] dark:text-[#F8EEE8] mb-2">Mutasi Saldo / Modal (<span id="detailMutCount">0</span>)</h4>
                        <div class="overflow-x-auto rounded-lg border border-ws-border dark:border-ws-dark-border max-h-48">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-ws-muted dark:bg-ws-dark-muted text-stone-500 dark:text-stone-400 uppercase sticky top-0">
                                    <tr>
                                        <th class="px-3 py-2">Jam</th>
                                        <th class="px-3 py-2">Tipe</th>
                                        <th class="px-3 py-2 text-right">BNI</th>
                                        <th class="px-3 py-2 text-right">Kas</th>
                                    </tr>
                                </thead>
                                <tbody id="detailMutBody" class="divide-y divide-ws-border dark:divide-ws-dark-border text-stone-700 dark:text-stone-200"></tbody>
                            </table>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-sm font-semibold text-[#111111] dark:text-[#F8EEE8] mb-2">Pergerakan Materai (<span id="detailStampCount">0</span>)</h4>
                        <div class="overflow-x-auto rounded-lg border border-ws-border dark:border-ws-dark-border max-h-48">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-ws-muted dark:bg-ws-dark-muted text-stone-500 dark:text-stone-400 uppercase sticky top-0">
                                    <tr>
                                        <th class="px-3 py-2">Jam</th>
                                        <th class="px-3 py-2 text-right">Masuk</th>
                                        <th class="px-3 py-2 text-right">Keluar</th>
                                        <th class="px-3 py-2 text-right">Sisa</th>
                                        <th class="px-3 py-2">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody id="detailStampBody" class="divide-y divide-ws-border dark:divide-ws-dark-border text-stone-700 dark:text-stone-200"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="px-6 py-3.5 border-t border-ws-border dark:border-ws-dark-border flex justify-end gap-2 shrink-0">
            <button type="button" id="detailVerifyBtn" class="hidden px-4 py-2 bg-bni-teal hover:bg-bni-teal-dark text-white rounded-lg text-xs font-medium shadow-sm transition-colors cursor-pointer">
                Lanjut Verifikasi
            </button>
            <button type="button" onclick="closeDetailModal()" class="px-4 py-2 bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border rounded-lg text-xs font-medium text-stone-700 dark:text-stone-200 hover:bg-stone-200/70 dark:hover:bg-[#352c27] cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- Modal Verifikasi Rekap Harian -->
<div id="verifyModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-black/40 dark:bg-black/70 backdrop-blur-sm transition-opacity p-4">
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-xl p-6 max-w-lg w-full mx-4 border border-ws-border dark:border-ws-dark-border">
        <div class="flex items-center justify-between pb-3 border-b border-ws-border dark:border-ws-dark-border mb-4">
            <h3 class="text-lg font-semibold text-[#111111] dark:text-[#F8EEE8] flex items-center">
                <svg class="w-5 h-5 text-[#005e6a] dark:text-teal-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Verifikasi Laporan EOD
            </h3>
            <button type="button" onclick="closeVerifyModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 cursor-pointer">&times;</button>
        </div>

        <form id="verifyForm" method="POST" action="">
            @csrf

            <div class="bg-ws-muted dark:bg-ws-dark-muted rounded-lg p-3 text-xs text-stone-600 dark:text-stone-300 space-y-1.5 mb-3 border border-ws-border dark:border-ws-dark-border">
                <div class="flex justify-between">
                    <span class="text-gray-400">Tanggal Rekap:</span>
                    <span id="modalDate" class="font-medium text-[#111111] dark:text-[#F8EEE8]"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400">Petugas Kasir:</span>
                    <span id="modalCashier" class="font-medium text-[#111111] dark:text-[#F8EEE8]"></span>
                </div>
            </div>

            <div class="overflow-hidden rounded-lg border border-ws-border dark:border-ws-dark-border mb-4">
                <table class="w-full text-xs text-left">
                    <thead class="bg-ws-muted dark:bg-ws-dark-muted text-stone-600 dark:text-stone-300">
                        <tr>
                            <th class="px-3 py-2">Komponen</th>
                            <th class="px-3 py-2 text-right">Sistem</th>
                            <th class="px-3 py-2 text-right">Aktual</th>
                            <th class="px-3 py-2 text-right">Selisih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ws-border dark:divide-ws-dark-border text-stone-700 dark:text-stone-200">
                        <tr>
                            <td class="px-3 py-2 font-medium">Saldo BNI</td>
                            <td class="px-3 py-2 text-right font-mono" id="modalSysBalance"></td>
                            <td class="px-3 py-2 text-right font-mono font-semibold" id="modalBalance"></td>
                            <td class="px-3 py-2 text-right font-mono font-semibold" id="modalDiffBalance"></td>
                        </tr>
                        <tr>
                            <td class="px-3 py-2 font-medium">Kas Fisik</td>
                            <td class="px-3 py-2 text-right font-mono" id="modalSysCash"></td>
                            <td class="px-3 py-2 text-right font-mono font-semibold" id="modalCash"></td>
                            <td class="px-3 py-2 text-right font-mono font-semibold" id="modalDiffCash"></td>
                        </tr>
                        <tr>
                            <td class="px-3 py-2 font-medium">Materai</td>
                            <td class="px-3 py-2 text-right font-mono" id="modalSysStamp"></td>
                            <td class="px-3 py-2 text-right font-mono font-semibold" id="modalStamp"></td>
                            <td class="px-3 py-2 text-right font-mono font-semibold" id="modalDiffStamp"></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mb-4">
                <label for="teacher_note" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Catatan Evaluasi Guru (Opsional)</label>
                <textarea name="teacher_note" id="teacher_note" rows="2" class="w-full text-xs rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5 border" placeholder="Contoh: Kas fisik dan saldo klop, kerja bagus."></textarea>
            </div>

            <div class="p-2.5 mb-4 rounded-lg bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/25 text-[11px] text-amber-800 dark:text-amber-300">
                Setelah disetujui, transaksi dan laporan EOD untuk tanggal ini akan dikunci permanen bagi kasir.
            </div>

            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="closeVerifyModal()" class="px-4 py-2 bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border rounded-lg text-xs font-medium text-stone-700 dark:text-stone-200 hover:bg-stone-200/70 dark:hover:bg-[#352c27] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-bni-teal hover:bg-bni-teal-dark text-white rounded-lg text-xs font-medium shadow-sm transition-colors flex items-center cursor-pointer">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Setujui &amp; Verifikasi
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function formatRpValue(num) {
        return 'Rp ' + Math.round(Number(num) || 0).toLocaleString('id-ID');
    }

    function applyDiffCell(el, diffValue, isUnit = false) {
        const val = Number(diffValue) || 0;
        el.classList.remove('text-emerald-600', 'dark:text-emerald-400', 'text-red-600', 'dark:text-red-400', 'text-amber-600', 'dark:text-amber-400');

        if (Math.abs(val) < 0.01) {
            el.textContent = isUnit ? '0 pcs' : 'Rp 0';
            el.classList.add('text-emerald-600', 'dark:text-emerald-400');
            return;
        }

        const sign = val > 0 ? '+' : '-';
        el.textContent = isUnit ? `${sign}${Math.abs(val)} pcs` : `${sign}Rp ${Math.round(Math.abs(val)).toLocaleString('id-ID')}`;
        if (val < 0) {
            el.classList.add('text-red-600', 'dark:text-red-400');
        } else {
            el.classList.add('text-amber-600', 'dark:text-amber-400');
        }
    }

    function openVerifyModal(id, date, cashier, actualBni, sysBni, diffBni, actualCash, sysCash, diffCash, actualStamp, sysStamp, diffStamp) {
        document.getElementById('modalDate').textContent = date;
        document.getElementById('modalCashier').textContent = cashier;

        document.getElementById('modalSysBalance').textContent = formatRpValue(sysBni);
        document.getElementById('modalBalance').textContent = formatRpValue(actualBni);
        applyDiffCell(document.getElementById('modalDiffBalance'), diffBni);

        document.getElementById('modalSysCash').textContent = formatRpValue(sysCash);
        document.getElementById('modalCash').textContent = formatRpValue(actualCash);
        applyDiffCell(document.getElementById('modalDiffCash'), diffCash);

        document.getElementById('modalSysStamp').textContent = `${sysStamp} pcs`;
        document.getElementById('modalStamp').textContent = `${actualStamp} pcs`;
        applyDiffCell(document.getElementById('modalDiffStamp'), diffStamp, true);

        document.getElementById('verifyForm').action = '/admin/eod/' + id + '/verify';
        document.getElementById('verifyModal').classList.remove('hidden');
    }

    function closeVerifyModal() {
        document.getElementById('verifyModal').classList.add('hidden');
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatSignedRp(val) {
        const num = Number(val) || 0;
        if (Math.abs(num) < 0.01) return 'Rp 0';
        const sign = num > 0 ? '+' : '-';
        return `${sign}Rp ${Math.round(Math.abs(num)).toLocaleString('id-ID')}`;
    }

    async function openDetailModal(recapId) {
        const modal = document.getElementById('detailModal');
        const loading = document.getElementById('detailLoading');
        const errorBox = document.getElementById('detailError');
        const content = document.getElementById('detailContent');
        const verifyBtn = document.getElementById('detailVerifyBtn');

        modal.classList.remove('hidden');
        loading.classList.remove('hidden');
        errorBox.classList.add('hidden');
        content.classList.add('hidden');
        verifyBtn.classList.add('hidden');

        try {
            const response = await fetch(`/admin/eod/${recapId}/detail`, {
                headers: { 'Accept': 'application/json' },
            });
            if (!response.ok) throw new Error('Request failed');
            const data = await response.json();

            const { recap, audit, summary, transactions, mutations, stamps, on_duty_cashiers: onDutyCashiers = [], pending_eod_summary: pendingEodSummary = null } = data;
            document.getElementById('detailDate').textContent = recap.recap_date;

            const badge = document.getElementById('detailStatusBadge');
            badge.className = 'inline-flex items-center text-xs font-medium px-2.5 py-0.5 rounded-full';
            if (recap.is_verified) {
                badge.textContent = 'Terverifikasi';
                badge.classList.add('bg-green-100', 'dark:bg-emerald-500/15', 'text-green-800', 'dark:text-emerald-300');
            } else if (recap.is_closed && recap.needs_eod_update) {
                badge.textContent = 'Perlu Update EOD';
                badge.classList.add('bg-orange-100', 'dark:bg-orange-500/15', 'text-orange-800', 'dark:text-orange-300');
            } else if (recap.is_closed) {
                badge.textContent = 'Menunggu Verifikasi';
                badge.classList.add('bg-amber-100', 'dark:bg-amber-500/15', 'text-amber-800', 'dark:text-amber-300');
            } else {
                badge.textContent = 'Loket Aktif (Belum EOD)';
                badge.classList.add('bg-gray-100', 'dark:bg-ws-dark-muted', 'text-gray-600', 'dark:text-stone-300');
            }

            const pendingBox = document.getElementById('detailPendingEodBox');
            if (recap.needs_eod_update && pendingEodSummary) {
                const changes = pendingEodSummary.changes || [];
                const deltas = pendingEodSummary.deltas || {};
                document.getElementById('detailPendingEodCount').textContent = changes.length ? `${changes.length} aktivitas` : 'Perlu cek ulang';

                const deltaKeys = [
                    { key: 'bni', isStamp: false },
                    { key: 'cash', isStamp: false },
                    { key: 'stamp', isStamp: true },
                ];
                document.getElementById('detailPendingEodDeltas').innerHTML = deltaKeys.map(({ key, isStamp }) => {
                    const item = deltas[key];
                    if (!item) return '';
                    const delta = Number(item.delta || 0);
                    const hasChange = isStamp ? delta !== 0 : Math.abs(delta) >= 0.01;
                    const deltaText = isStamp
                        ? (delta === 0 ? '0 pcs' : `${delta > 0 ? '+' : '-'}${Math.abs(delta)} pcs`)
                        : formatSignedRp(delta);
                    const cls = hasChange
                        ? (delta > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400')
                        : 'text-stone-400 dark:text-stone-500';
                    return `<div class="rounded-lg bg-white/80 dark:bg-ws-dark-card/70 border border-amber-100 dark:border-amber-500/20 px-2.5 py-1.5 flex items-center justify-between gap-2">
                        <span class="text-stone-600 dark:text-stone-300">${escapeHtml(item.label)}</span>
                        <span class="font-mono font-semibold ${cls}">${escapeHtml(deltaText)}</span>
                    </div>`;
                }).join('');

                document.getElementById('detailPendingEodChanges').innerHTML = changes.length
                    ? changes.map((c) => `<li class="rounded-lg bg-white/80 dark:bg-ws-dark-card/70 border border-amber-100 dark:border-amber-500/20 px-2.5 py-1.5 flex items-start justify-between gap-2">
                        <div>
                            <div class="font-semibold text-[#111111] dark:text-[#F8EEE8]">${escapeHtml(c.title || 'Perubahan Data')}</div>
                            ${c.detail ? `<div class="text-[11px] text-stone-600 dark:text-stone-300">${escapeHtml(c.detail)}</div>` : ''}
                        </div>
                        <div class="text-right shrink-0 text-[11px] text-stone-400 dark:text-stone-500 font-mono">
                            ${c.time ? escapeHtml(c.time) : ''}
                            ${c.actor ? `<div>${escapeHtml(c.actor)}</div>` : ''}
                        </div>
                    </li>`).join('')
                    : '<li class="text-[11px] text-amber-800 dark:text-amber-300 italic">Terdapat perubahan data setelah EOD terakhir dikirim.</li>';

                pendingBox.classList.remove('hidden');
            } else {
                pendingBox.classList.add('hidden');
            }

            document.getElementById('detailOpenedBy').textContent = recap.opened_by || '-';
            document.getElementById('detailRecordedBy').textContent = recap.recorded_by
                ? `${recap.recorded_by}${recap.recorded_class ? ' (' + recap.recorded_class + ')' : ''}`
                : '-';
            document.getElementById('detailVerifiedBy').textContent = recap.verified_by || '-';
            const onDutyContainer = document.getElementById('detailOnDutyCashiers');
            onDutyContainer.innerHTML = onDutyCashiers.length
                ? onDutyCashiers.map((c) => `<span class="inline-flex items-center px-2 py-0.5 rounded-full bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[11px] font-medium text-stone-700 dark:text-stone-200">${escapeHtml(c.full_name)}${c.class_group ? ` (${escapeHtml(c.class_group)})` : ''}</span>`).join('')
                : '<span class="text-stone-500 dark:text-stone-400">-</span>';

            document.getElementById('detailOpeningBni').textContent = recap.opening_bni_balance !== null ? formatRpValue(recap.opening_bni_balance) : '-';
            document.getElementById('detailOpeningCash').textContent = recap.opening_cash_balance !== null ? formatRpValue(recap.opening_cash_balance) : '-';
            document.getElementById('detailNotes').textContent = recap.notes || '-';
            document.getElementById('detailOpeningValidation').textContent = recap.opening_verified
                ? `Tervalidasi oleh ${recap.opening_verified_by || 'Admin'}${recap.opening_verified_at ? ' (' + recap.opening_verified_at + ')' : ''}`
                : 'Belum divalidasi';

            document.getElementById('detailSysBni').textContent = formatRpValue(audit.system_bni_balance);
            document.getElementById('detailSysCash').textContent = formatRpValue(audit.system_cash_amount);
            document.getElementById('detailSysStamp').textContent = `${audit.system_stamp_count} pcs`;

            if (recap.is_closed) {
                document.getElementById('detailActBni').textContent = formatRpValue(recap.actual_bni_balance ?? 0);
                document.getElementById('detailActCash').textContent = formatRpValue(recap.actual_cash_amount ?? 0);
                document.getElementById('detailActStamp').textContent = `${recap.actual_stamp_count ?? 0} pcs`;
                applyDiffCell(document.getElementById('detailDiffBni'), audit.diff_bni ?? 0);
                applyDiffCell(document.getElementById('detailDiffCash'), audit.diff_cash ?? 0);
                applyDiffCell(document.getElementById('detailDiffStamp'), audit.diff_stamp ?? 0, true);
            } else {
                document.getElementById('detailActBni').textContent = 'Belum EOD';
                document.getElementById('detailActCash').textContent = 'Belum EOD';
                document.getElementById('detailActStamp').textContent = 'Belum EOD';
                ['detailDiffBni', 'detailDiffCash', 'detailDiffStamp'].forEach((id) => {
                    const el = document.getElementById(id);
                    el.textContent = '-';
                    el.className = 'px-3.5 py-2.5 text-right font-mono text-gray-400';
                });
            }

            document.getElementById('detailTxCount').textContent = summary.transaction_count;
            document.getElementById('detailTxAmount').textContent = formatRpValue(summary.total_amount);
            document.getElementById('detailTxAdmin').textContent = formatRpValue(summary.total_admin_fee);

            const txBody = document.getElementById('detailTxBody');
            txBody.innerHTML = transactions.length
                ? transactions.map((tx) => `
                    <tr>
                        <td class="px-3 py-2 font-mono text-stone-500 dark:text-stone-400 whitespace-nowrap">${escapeHtml(tx.time)}</td>
                        <td class="px-3 py-2 font-medium whitespace-nowrap">${escapeHtml(tx.service_name)}</td>
                        <td class="px-3 py-2 whitespace-nowrap">${escapeHtml(tx.customer_name)}</td>
                        <td class="px-3 py-2 whitespace-nowrap">${escapeHtml(tx.cashier_name)}</td>
                        <td class="px-3 py-2 text-right font-mono whitespace-nowrap">${formatRpValue(tx.amount)}</td>
                        <td class="px-3 py-2 text-right font-mono whitespace-nowrap">${formatRpValue(tx.admin_fee)}</td>
                        <td class="px-3 py-2 text-right font-mono font-semibold whitespace-nowrap">${formatRpValue(tx.total_payment)}</td>
                    </tr>`).join('')
                : '<tr><td colspan="7" class="px-3 py-4 text-center text-gray-400">Tidak ada transaksi pada tanggal ini.</td></tr>';

            document.getElementById('detailMutCount').textContent = summary.mutation_count;
            const mutBody = document.getElementById('detailMutBody');
            mutBody.innerHTML = mutations.length
                ? mutations.map((m) => `
                    <tr>
                        <td class="px-3 py-2 font-mono text-stone-500 dark:text-stone-400 whitespace-nowrap">${escapeHtml(m.time)}</td>
                        <td class="px-3 py-2">${escapeHtml(m.type_label)}${m.notes ? `<div class="text-[11px] text-gray-400">${escapeHtml(m.notes)}</div>` : ''}</td>
                        <td class="px-3 py-2 text-right font-mono whitespace-nowrap">${formatSignedRp(m.bni_delta)}</td>
                        <td class="px-3 py-2 text-right font-mono whitespace-nowrap">${formatSignedRp(m.cash_delta)}</td>
                    </tr>`).join('')
                : '<tr><td colspan="4" class="px-3 py-4 text-center text-gray-400">Tidak ada mutasi saldo.</td></tr>';

            document.getElementById('detailStampCount').textContent = summary.stamp_record_count;
            const stampBody = document.getElementById('detailStampBody');
            stampBody.innerHTML = stamps.length
                ? stamps.map((s) => `
                    <tr>
                        <td class="px-3 py-2 font-mono text-stone-500 dark:text-stone-400 whitespace-nowrap">${escapeHtml(s.time)}</td>
                        <td class="px-3 py-2 text-right font-mono text-emerald-600 dark:text-emerald-400">+${s.quantity_purchased}</td>
                        <td class="px-3 py-2 text-right font-mono text-red-600 dark:text-red-400">-${s.quantity_sold}</td>
                        <td class="px-3 py-2 text-right font-mono font-semibold">${s.remaining_stock}</td>
                        <td class="px-3 py-2 text-stone-500 dark:text-stone-400">${escapeHtml(s.notes || '-')}</td>
                    </tr>`).join('')
                : '<tr><td colspan="5" class="px-3 py-4 text-center text-gray-400">Tidak ada pergerakan materai.</td></tr>';

            if (recap.is_closed && !recap.is_verified && !recap.needs_eod_update) {
                verifyBtn.classList.remove('hidden');
                verifyBtn.onclick = () => {
                    closeDetailModal();
                    openVerifyModal(
                        recap.id,
                        recap.recap_date,
                        recap.recorded_by || 'Kasir',
                        recap.actual_bni_balance ?? 0,
                        audit.system_bni_balance ?? 0,
                        audit.diff_bni ?? 0,
                        recap.actual_cash_amount ?? 0,
                        audit.system_cash_amount ?? 0,
                        audit.diff_cash ?? 0,
                        recap.actual_stamp_count ?? 0,
                        audit.system_stamp_count ?? 0,
                        audit.diff_stamp ?? 0,
                    );
                };
            }

            loading.classList.add('hidden');
            content.classList.remove('hidden');
        } catch (err) {
            loading.classList.add('hidden');
            errorBox.classList.remove('hidden');
        }
    }

    function closeDetailModal() {
        document.getElementById('detailModal').classList.add('hidden');
    }
</script>
@endsection

@push('scripts')
<script>
    $(function () {
        const table = window.initAdminDataTable('#eodTable', {
            processing: true,
            serverSide: true,
            searching: false,
            ordering: false,
            ajax: {
                url: '{{ route('admin.eod') }}',
                data: function (d) {
                    d.start_date = $('#eodStartDate').val();
                    d.end_date = $('#eodEndDate').val();
                    d.verification_status = $('#eodStatusFilter').val();
                }
            },
            columns: [
                { data: 'formatted_date', name: 'recap_date', className: 'px-4 py-3 font-medium text-[#111111] dark:text-[#F8EEE8] whitespace-nowrap' },
                { data: 'cashier_info', name: 'cashier_info', className: 'px-4 py-3 whitespace-nowrap' },
                { data: 'bni_balance_label', name: 'bni_balance_remaining', className: 'px-4 py-3 text-right font-medium whitespace-nowrap' },
                { data: 'cash_amount_label', name: 'cash_amount', className: 'px-4 py-3 text-right font-medium text-[#111111] dark:text-[#F8EEE8] whitespace-nowrap' },
                { data: 'stamp_label', name: 'stamp_remaining_value', className: 'px-4 py-3 text-center whitespace-nowrap' },
                { data: 'discrepancy_label', name: 'discrepancy_label', className: 'px-4 py-3 whitespace-nowrap text-xs' },
                { data: 'notes_text', name: 'notes', className: 'px-4 py-3 text-stone-600 dark:text-stone-300 max-w-xs truncate' },
                { data: 'status_badge', name: 'status_badge', className: 'px-4 py-3 text-center whitespace-nowrap' },
                { data: 'action', name: 'action', className: 'px-4 py-3 text-center whitespace-nowrap' }
            ],
            createdRow: function (row) {
                $(row).addClass('border-b dark:border-ws-dark-border hover:bg-ws-muted/60 dark:hover:bg-ws-dark-muted/60 transition-colors');
            }
        });

        $('#eodFilterForm').on('submit', function (e) {
            e.preventDefault();
            table.ajax.reload();
        });

        $('#eodStatusFilter').on('change', function () {
            table.ajax.reload();
        });
    });
</script>
@endpush
