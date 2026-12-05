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

<div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm border border-gray-100 dark:border-zinc-800 overflow-hidden">
    <div class="p-6">
        @php
            $hasActiveFilter = !empty($startDate) || !empty($endDate) || !empty($verificationStatus);
        @endphp

        <div class="mb-5 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-zinc-100">Laporan Rekonsiliasi Kasir (EOD)</h3>
                <p class="text-sm text-gray-500 dark:text-zinc-400 mt-1">Periksa kesesuaian uang tunai di laci, saldo mutasi BNI, dan sisa materai dari kasir siswa.</p>
            </div>
            <x-export-buttons
                form-id="eodFilterForm"
                :excel-url="route('admin.eod.export', ['format' => 'excel'] + request()->except('page'))"
                :pdf-url="route('admin.eod.export', ['format' => 'pdf'] + request()->except('page'))"
            />
        </div>

        <form id="eodFilterForm" method="GET" action="{{ route('admin.eod') }}" class="mb-5 flex flex-wrap items-end gap-2">
            <div>
                <label for="eodStartDate" class="block text-[11px] font-medium text-gray-500 dark:text-zinc-400 mb-1">Dari Tanggal</label>
                <input
                    type="date"
                    id="eodStartDate"
                    name="start_date"
                    value="{{ $startDate ?? '' }}"
                    class="py-2 px-3 text-sm bg-white dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 shadow-sm"
                >
            </div>

            <div>
                <label for="eodEndDate" class="block text-[11px] font-medium text-gray-500 dark:text-zinc-400 mb-1">Sampai Tanggal</label>
                <input
                    type="date"
                    id="eodEndDate"
                    name="end_date"
                    value="{{ $endDate ?? '' }}"
                    class="py-2 px-3 text-sm bg-white dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 shadow-sm"
                >
            </div>

            <div>
                <label for="eodStatusFilter" class="block text-[11px] font-medium text-gray-500 dark:text-zinc-400 mb-1">Status Verifikasi</label>
                <select
                    name="verification_status"
                    id="eodStatusFilter"
                    onchange="this.form.submit()"
                    class="py-2 pl-3 pr-8 text-sm bg-white dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-teal-500 shadow-sm text-gray-700 dark:text-zinc-200 cursor-pointer"
                >
                    <option value="">Semua Status</option>
                    <option value="verified" {{ ($verificationStatus ?? '') === 'verified' ? 'selected' : '' }}>Terverifikasi</option>
                    <option value="pending" {{ ($verificationStatus ?? '') === 'pending' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                </select>
            </div>

            <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
                Filter
            </button>

            @if($hasActiveFilter)
                <a href="{{ route('admin.eod') }}" class="text-xs text-red-600 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300 hover:underline font-medium inline-flex items-center gap-1 px-2 py-2.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    Reset
                </a>
                <span class="text-xs text-gray-500 dark:text-zinc-400 ml-auto">
                    Menampilkan <strong>{{ $recaps->total() }}</strong> laporan EOD sesuai filter.
                </span>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-gray-500 dark:text-zinc-400 uppercase bg-gray-50 dark:bg-zinc-800/70">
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
                <tbody>
                    @forelse($recaps as $recap)
                    @php
                        $audit = $eodAudits[$recap->id] ?? $recap->resolveExpectedAndDiscrepancy();
                        $diffBni = $audit['diff_bni'];
                        $diffCash = $audit['diff_cash'];
                        $diffStamp = $audit['diff_stamp'];
                    @endphp
                    <tr class="border-b dark:border-zinc-800 hover:bg-gray-50 dark:hover:bg-zinc-800/50 transition-colors">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-zinc-100 whitespace-nowrap">
                            {{ $recap->recap_date ? $recap->recap_date->format('d/m/Y') : '-' }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="font-medium text-gray-800 dark:text-zinc-100">{{ $recap->recordedBy->full_name ?? 'Kasir Umum' }}</div>
                            <div class="text-xs text-gray-400 dark:text-zinc-500">{{ $recap->recordedBy->class_group ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3 text-right font-medium whitespace-nowrap">
                            @if($recap->is_closed)
                                Rp {{ number_format($recap->bni_balance_remaining ?? 0, 0, ',', '.') }}
                            @else
                                Rp {{ number_format($audit['system_bni_balance'] ?? 0, 0, ',', '.') }}
                                <div class="text-[11px] font-normal text-gray-400 dark:text-zinc-500">Estimasi Sistem</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-medium text-gray-800 dark:text-zinc-100 whitespace-nowrap">
                            @if($recap->is_closed)
                                Rp {{ number_format($recap->cash_amount ?? 0, 0, ',', '.') }}
                            @else
                                Rp {{ number_format($audit['system_cash_amount'] ?? 0, 0, ',', '.') }}
                                <div class="text-[11px] font-normal text-gray-400 dark:text-zinc-500">Estimasi Sistem</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            @if($recap->is_closed)
                                <span class="bg-gray-100 dark:bg-zinc-800 text-gray-700 dark:text-zinc-300 text-xs px-2.5 py-1 rounded-full font-medium">
                                    {{ (int) ($recap->stamp_remaining_value ?? 0) }} pcs
                                </span>
                            @else
                                <span class="bg-gray-100 dark:bg-zinc-800 text-gray-700 dark:text-zinc-300 text-xs px-2.5 py-1 rounded-full font-medium">
                                    {{ (int) ($audit['system_stamp_count'] ?? 0) }} pcs
                                </span>
                                <div class="text-[11px] text-gray-400 dark:text-zinc-500 mt-0.5">Estimasi Sistem</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-xs">
                            @if(! $recap->is_closed)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-gray-100 dark:bg-zinc-800 text-gray-500 dark:text-zinc-400 font-medium">
                                    Loket Aktif
                                </span>
                            @elseif(! $audit['has_discrepancy'])
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300 font-semibold">
                                    Klop (Rp 0)
                                </span>
                            @else
                                <div class="space-y-0.5 font-mono text-[11px]">
                                    @if($diffBni !== null && abs($diffBni) >= 0.01)
                                        <div class="{{ $diffBni < 0 ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400' }} font-semibold">
                                            BNI: {{ $diffBni > 0 ? '+' : '-' }}Rp {{ number_format(abs($diffBni), 0, ',', '.') }}
                                        </div>
                                    @endif
                                    @if($diffCash !== null && abs($diffCash) >= 0.01)
                                        <div class="{{ $diffCash < 0 ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400' }} font-semibold">
                                            Kas: {{ $diffCash > 0 ? '+' : '-' }}Rp {{ number_format(abs($diffCash), 0, ',', '.') }}
                                        </div>
                                    @endif
                                    @if($diffStamp !== null && $diffStamp !== 0)
                                        <div class="{{ $diffStamp < 0 ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400' }} font-semibold">
                                            Mtr: {{ $diffStamp > 0 ? '+' : '' }}{{ $diffStamp }} pcs
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-zinc-300 max-w-xs truncate" title="{{ $recap->notes }}">
                            {{ $recap->notes ?? '-' }}
                        </td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            @if($recap->verified_by)
                                <span class="inline-flex items-center text-xs font-medium bg-green-100 dark:bg-emerald-500/15 text-green-800 dark:text-emerald-300 px-2.5 py-1 rounded-full">
                                    <svg class="w-3.5 h-3.5 mr-1 text-green-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    Terverifikasi
                                </span>
                                <div class="text-xs text-gray-400 dark:text-zinc-500 mt-0.5">oleh {{ $recap->verifiedBy->full_name ?? 'Guru' }}</div>
                            @elseif($recap->is_closed && $recap->needs_eod_update)
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium bg-orange-100 dark:bg-orange-500/15 text-orange-800 dark:text-orange-300 px-2.5 py-1 rounded-full">
                                    <svg class="w-3.5 h-3.5 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.82A1 1 0 003.75 18h16.5a1 1 0 00.86-1.32l-7.4-12.82a1 1 0 00-1.72 0z"/></svg>
                                    Perlu Update EOD
                                    <x-eod-update-info :summary="$pendingEodSummaries[$recap->id] ?? null" align="right" />
                                </span>
                            @elseif($recap->is_closed)
                                <span class="inline-flex items-center text-xs font-medium bg-amber-100 dark:bg-amber-500/15 text-amber-800 dark:text-amber-300 px-2.5 py-1 rounded-full">
                                    <svg class="w-3.5 h-3.5 mr-1 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Menunggu Verifikasi
                                </span>
                            @else
                                <span class="inline-flex items-center text-xs font-medium bg-gray-100 dark:bg-zinc-800 text-gray-600 dark:text-zinc-300 px-2.5 py-1 rounded-full">
                                    Loket Aktif (Belum EOD)
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" onclick="openDetailModal({{ $recap->id }})" class="inline-flex items-center px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-gray-700 dark:text-zinc-200 text-xs font-medium rounded-lg transition-colors cursor-pointer">
                                    <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    Detail
                                </button>
                                @if($recap->verified_by)
                                    <span class="text-xs text-gray-400 dark:text-zinc-500 italic">Sudah Disetujui</span>
                                @elseif($recap->is_closed && $recap->needs_eod_update)
                                    <span class="text-xs text-orange-600 dark:text-orange-400 font-medium italic">Menunggu Update Kasir</span>
                                @elseif($recap->is_closed)
                                    <button type="button" onclick='openVerifyModal(@json($recap->id), @json($recap->recap_date?->format("d/m/Y") ?? "-"), @json($recap->recordedBy->full_name ?? "Kasir"), @json((float) ($recap->bni_balance_remaining ?? 0)), @json((float) ($audit["system_bni_balance"] ?? 0)), @json($diffBni ?? 0), @json((float) ($recap->cash_amount ?? 0)), @json((float) ($audit["system_cash_amount"] ?? 0)), @json($diffCash ?? 0), @json((int) ($recap->stamp_remaining_value ?? 0)), @json((int) ($audit["system_stamp_count"] ?? 0)), @json($diffStamp ?? 0))' class="inline-flex items-center px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-medium rounded-lg transition-colors shadow-sm cursor-pointer">
                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        Verifikasi
                                    </button>
                                @else
                                    <span class="text-xs text-gray-400 dark:text-zinc-500 italic">Belum Tutup Shift</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-gray-500 dark:text-zinc-500">Belum ada data Rekap Harian (EOD) yang dikirim oleh kasir.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $recaps->links() }}
        </div>
    </div>
</div>

<!-- Modal Detail Rekap Harian -->
<div id="detailModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-black/40 dark:bg-black/70 backdrop-blur-sm transition-opacity p-4">
    <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-xl max-w-4xl w-full max-h-[90vh] flex flex-col border border-transparent dark:border-zinc-800">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-zinc-800 shrink-0">
            <div class="flex items-center gap-3">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-zinc-100">Detail Rekap Harian — <span id="detailDate">-</span></h3>
                <span id="detailStatusBadge" class="inline-flex items-center text-xs font-medium px-2.5 py-0.5 rounded-full"></span>
            </div>
            <button type="button" onclick="closeDetailModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 text-xl leading-none cursor-pointer">&times;</button>
        </div>

        <div class="p-6 overflow-y-auto space-y-6 flex-1">
            <div id="detailLoading" class="py-12 text-center text-sm text-gray-500 dark:text-zinc-400">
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
                    <div class="bg-gray-50 dark:bg-zinc-800/60 rounded-lg p-3.5 border border-gray-100 dark:border-zinc-800 text-xs space-y-1.5">
                        <div class="font-semibold text-gray-700 dark:text-zinc-200 mb-2">Informasi Shift &amp; Petugas</div>
                        <div class="flex justify-between"><span class="text-gray-400">Loket Dibuka Oleh:</span><span id="detailOpenedBy" class="font-medium text-gray-800 dark:text-zinc-100">-</span></div>
                        <div class="flex justify-between"><span class="text-gray-400">EOD Dikirim Oleh:</span><span id="detailRecordedBy" class="font-medium text-gray-800 dark:text-zinc-100">-</span></div>
                        <div class="flex justify-between"><span class="text-gray-400">Diverifikasi Oleh:</span><span id="detailVerifiedBy" class="font-medium text-gray-800 dark:text-zinc-100">-</span></div>
                        <div class="flex justify-between items-start gap-3 pt-1">
                            <span class="text-gray-400 shrink-0">Kasir Berjaga:</span>
                            <div id="detailOnDutyCashiers" class="flex flex-wrap justify-end gap-1 text-right">-</div>
                        </div>
                    </div>
                    <div class="bg-gray-50 dark:bg-zinc-800/60 rounded-lg p-3.5 border border-gray-100 dark:border-zinc-800 text-xs space-y-1.5">
                        <div class="font-semibold text-gray-700 dark:text-zinc-200 mb-2">Saldo Awal &amp; Catatan</div>
                        <div class="flex justify-between"><span class="text-gray-400">Saldo Awal BNI:</span><span id="detailOpeningBni" class="font-mono font-medium text-gray-800 dark:text-zinc-100">-</span></div>
                        <div class="flex justify-between"><span class="text-gray-400">Saldo Awal Kas Laci:</span><span id="detailOpeningCash" class="font-mono font-medium text-gray-800 dark:text-zinc-100">-</span></div>
                        <div class="flex justify-between gap-4"><span class="text-gray-400 shrink-0">Catatan:</span><span id="detailNotes" class="text-right text-gray-700 dark:text-zinc-300">-</span></div>
                    </div>
                </div>

                <!-- Rekonsiliasi Sistem vs Aktual -->
                <div>
                    <h4 class="text-sm font-semibold text-gray-800 dark:text-zinc-100 mb-2">Rekonsiliasi Saldo &amp; Stok (Sistem vs Aktual)</h4>
                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-zinc-800">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-gray-50 dark:bg-zinc-800/70 text-gray-500 dark:text-zinc-400 uppercase">
                                <tr>
                                    <th class="px-3.5 py-2.5">Komponen</th>
                                    <th class="px-3.5 py-2.5 text-right">Hitungan Sistem</th>
                                    <th class="px-3.5 py-2.5 text-right">Input Aktual Kasir</th>
                                    <th class="px-3.5 py-2.5 text-right">Selisih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-zinc-800 text-gray-700 dark:text-zinc-200">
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
                        <h4 class="text-sm font-semibold text-gray-800 dark:text-zinc-100">Transaksi Hari Ini (<span id="detailTxCount">0</span>)</h4>
                        <div class="flex flex-wrap gap-3 text-xs">
                            <span class="text-gray-500 dark:text-zinc-400">Total Nominal: <strong id="detailTxAmount" class="font-mono text-gray-800 dark:text-zinc-100">Rp 0</strong></span>
                            <span class="text-gray-500 dark:text-zinc-400">Total Biaya Admin: <strong id="detailTxAdmin" class="font-mono text-teal-600 dark:text-teal-400">Rp 0</strong></span>
                        </div>
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-zinc-800 max-h-56">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-gray-50 dark:bg-zinc-800/70 text-gray-500 dark:text-zinc-400 uppercase sticky top-0">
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
                            <tbody id="detailTxBody" class="divide-y divide-gray-100 dark:divide-zinc-800 text-gray-700 dark:text-zinc-200"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Mutasi Saldo & Pergerakan Materai -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <h4 class="text-sm font-semibold text-gray-800 dark:text-zinc-100 mb-2">Mutasi Saldo / Modal (<span id="detailMutCount">0</span>)</h4>
                        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-zinc-800 max-h-48">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-gray-50 dark:bg-zinc-800/70 text-gray-500 dark:text-zinc-400 uppercase sticky top-0">
                                    <tr>
                                        <th class="px-3 py-2">Jam</th>
                                        <th class="px-3 py-2">Tipe</th>
                                        <th class="px-3 py-2 text-right">BNI</th>
                                        <th class="px-3 py-2 text-right">Kas</th>
                                    </tr>
                                </thead>
                                <tbody id="detailMutBody" class="divide-y divide-gray-100 dark:divide-zinc-800 text-gray-700 dark:text-zinc-200"></tbody>
                            </table>
                        </div>
                    </div>
                    <div>
                        <h4 class="text-sm font-semibold text-gray-800 dark:text-zinc-100 mb-2">Pergerakan Materai (<span id="detailStampCount">0</span>)</h4>
                        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-zinc-800 max-h-48">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-gray-50 dark:bg-zinc-800/70 text-gray-500 dark:text-zinc-400 uppercase sticky top-0">
                                    <tr>
                                        <th class="px-3 py-2">Jam</th>
                                        <th class="px-3 py-2 text-right">Masuk</th>
                                        <th class="px-3 py-2 text-right">Keluar</th>
                                        <th class="px-3 py-2 text-right">Sisa</th>
                                        <th class="px-3 py-2">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody id="detailStampBody" class="divide-y divide-gray-100 dark:divide-zinc-800 text-gray-700 dark:text-zinc-200"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="px-6 py-3.5 border-t border-gray-100 dark:border-zinc-800 flex justify-end gap-2 shrink-0">
            <button type="button" id="detailVerifyBtn" class="hidden px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-xs font-medium shadow-sm transition-colors cursor-pointer">
                Lanjut Verifikasi
            </button>
            <button type="button" onclick="closeDetailModal()" class="px-4 py-2 bg-white dark:bg-zinc-800 border border-gray-300 dark:border-zinc-700 rounded-lg text-xs font-medium text-gray-700 dark:text-zinc-200 hover:bg-gray-50 dark:hover:bg-zinc-700 cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- Modal Verifikasi Rekap Harian -->
<div id="verifyModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-black/40 dark:bg-black/70 backdrop-blur-sm transition-opacity p-4">
    <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-xl p-6 max-w-lg w-full mx-4 border border-transparent dark:border-zinc-800">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-zinc-800 mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-zinc-100 flex items-center">
                <svg class="w-5 h-5 text-teal-600 dark:text-teal-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Verifikasi Laporan EOD
            </h3>
            <button type="button" onclick="closeVerifyModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 cursor-pointer">&times;</button>
        </div>

        <form id="verifyForm" method="POST" action="">
            @csrf

            <div class="bg-gray-50 dark:bg-zinc-800/70 rounded-lg p-3 text-xs text-gray-600 dark:text-zinc-300 space-y-1.5 mb-3 border border-gray-100 dark:border-zinc-700">
                <div class="flex justify-between">
                    <span class="text-gray-400">Tanggal Rekap:</span>
                    <span id="modalDate" class="font-medium text-gray-800 dark:text-zinc-100"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-400">Petugas Kasir:</span>
                    <span id="modalCashier" class="font-medium text-gray-800 dark:text-zinc-100"></span>
                </div>
            </div>

            <div class="overflow-hidden rounded-lg border border-gray-200 dark:border-zinc-700 mb-4">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-100 dark:bg-zinc-800 text-gray-600 dark:text-zinc-300">
                        <tr>
                            <th class="px-3 py-2">Komponen</th>
                            <th class="px-3 py-2 text-right">Sistem</th>
                            <th class="px-3 py-2 text-right">Aktual</th>
                            <th class="px-3 py-2 text-right">Selisih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-zinc-800 text-gray-700 dark:text-zinc-200">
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
                <label for="teacher_note" class="block text-xs font-medium text-gray-700 dark:text-zinc-300 mb-1">Catatan Evaluasi Guru (Opsional)</label>
                <textarea name="teacher_note" id="teacher_note" rows="2" class="w-full text-xs rounded-lg bg-white dark:bg-zinc-950/60 border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 dark:placeholder-zinc-500 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5 border" placeholder="Contoh: Kas fisik dan saldo klop, kerja bagus."></textarea>
            </div>

            <div class="p-2.5 mb-4 rounded-lg bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/25 text-[11px] text-amber-800 dark:text-amber-300">
                Setelah disetujui, transaksi dan laporan EOD untuk tanggal ini akan dikunci permanen bagi kasir.
            </div>

            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="closeVerifyModal()" class="px-4 py-2 bg-white dark:bg-zinc-800 border border-gray-300 dark:border-zinc-700 rounded-lg text-xs font-medium text-gray-700 dark:text-zinc-200 hover:bg-gray-50 dark:hover:bg-zinc-700 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-xs font-medium shadow-sm transition-colors flex items-center cursor-pointer">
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
                badge.classList.add('bg-gray-100', 'dark:bg-zinc-800', 'text-gray-600', 'dark:text-zinc-300');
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
                        : 'text-gray-400 dark:text-zinc-500';
                    return `<div class="rounded-lg bg-white/80 dark:bg-zinc-900/70 border border-amber-100 dark:border-amber-500/20 px-2.5 py-1.5 flex items-center justify-between gap-2">
                        <span class="text-gray-600 dark:text-zinc-300">${escapeHtml(item.label)}</span>
                        <span class="font-mono font-semibold ${cls}">${escapeHtml(deltaText)}</span>
                    </div>`;
                }).join('');

                document.getElementById('detailPendingEodChanges').innerHTML = changes.length
                    ? changes.map((c) => `<li class="rounded-lg bg-white/80 dark:bg-zinc-900/70 border border-amber-100 dark:border-amber-500/20 px-2.5 py-1.5 flex items-start justify-between gap-2">
                        <div>
                            <div class="font-semibold text-gray-800 dark:text-zinc-100">${escapeHtml(c.title || 'Perubahan Data')}</div>
                            ${c.detail ? `<div class="text-[11px] text-gray-600 dark:text-zinc-300">${escapeHtml(c.detail)}</div>` : ''}
                        </div>
                        <div class="text-right shrink-0 text-[11px] text-gray-400 dark:text-zinc-500 font-mono">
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
                ? onDutyCashiers.map((c) => `<span class="inline-flex items-center px-2 py-0.5 rounded-full bg-white dark:bg-zinc-900 border border-gray-200 dark:border-zinc-700 text-[11px] font-medium text-gray-700 dark:text-zinc-200">${escapeHtml(c.full_name)}${c.class_group ? ` (${escapeHtml(c.class_group)})` : ''}</span>`).join('')
                : '<span class="text-gray-500 dark:text-zinc-400">-</span>';

            document.getElementById('detailOpeningBni').textContent = recap.opening_bni_balance !== null ? formatRpValue(recap.opening_bni_balance) : '-';
            document.getElementById('detailOpeningCash').textContent = recap.opening_cash_balance !== null ? formatRpValue(recap.opening_cash_balance) : '-';
            document.getElementById('detailNotes').textContent = recap.notes || '-';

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
                        <td class="px-3 py-2 font-mono text-gray-500 dark:text-zinc-400 whitespace-nowrap">${escapeHtml(tx.time)}</td>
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
                        <td class="px-3 py-2 font-mono text-gray-500 dark:text-zinc-400 whitespace-nowrap">${escapeHtml(m.time)}</td>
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
                        <td class="px-3 py-2 font-mono text-gray-500 dark:text-zinc-400 whitespace-nowrap">${escapeHtml(s.time)}</td>
                        <td class="px-3 py-2 text-right font-mono text-emerald-600 dark:text-emerald-400">+${s.quantity_purchased}</td>
                        <td class="px-3 py-2 text-right font-mono text-red-600 dark:text-red-400">-${s.quantity_sold}</td>
                        <td class="px-3 py-2 text-right font-mono font-semibold">${s.remaining_stock}</td>
                        <td class="px-3 py-2 text-gray-500 dark:text-zinc-400">${escapeHtml(s.notes || '-')}</td>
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
