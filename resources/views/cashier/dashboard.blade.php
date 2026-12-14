@extends('layouts.cashier')

@section('page_title', 'Input Transaksi')

@section('cashier_content')
@if(session('success'))
<div class="mb-6 p-4 rounded-xl bg-green-50 dark:bg-emerald-500/10 border border-green-200 dark:border-emerald-500/25 text-green-700 dark:text-emerald-300 text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
    <div class="flex items-center">
        <svg class="w-5 h-5 mr-3 text-green-500 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
        </svg>
        <span class="font-medium">{{ session('success') }}</span>
    </div>
    @if(session('receipt_transaction_id'))
        <a href="{{ route('kasir.transactions.receipt', session('receipt_transaction_id')) }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors whitespace-nowrap shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            Download Struk PDF
        </a>
    @endif
</div>
@endif

@if($isTodayEodVerified ?? false)
<div class="mb-6 p-4 rounded-xl bg-ws-muted dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-slate-800 dark:text-stone-200 text-sm flex items-start gap-3 shadow-sm">
    <svg class="w-5 h-5 text-slate-600 dark:text-stone-300 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
    </svg>
    <div>
        <span class="font-bold block">Loket Hari Ini Sudah Tutup Buku &amp; Diverifikasi Guru</span>
        <span class="text-xs text-slate-600 dark:text-stone-400">
            Laporan EOD tanggal ini telah disetujui oleh {{ $openingBalance?->verifiedBy?->full_name ?? 'Guru Pembimbing' }}. Input transaksi baru dan revisi EOD terkunci permanen.
        </span>
    </div>
</div>
@endif

@if($errors->any())
<div class="mb-6 p-4 rounded-xl bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/25 text-red-700 dark:text-red-300 text-sm shadow-sm">
    <div class="flex items-center mb-1 font-medium">
        <svg class="w-5 h-5 mr-2 text-red-500 dark:text-red-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <span>Gagal memproses transaksi:</span>
    </div>
    <ul class="list-disc list-inside space-y-1 text-xs text-red-600 dark:text-red-400 ml-7">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

@if(! ($isTodayEodVerified ?? false))
@if($hasOpeningBalance)
@php
    $isLoketClosed = $openingBalance->is_closed ?? false;
@endphp
<!-- Banner Status Loket -->
<div class="mb-4 p-4 rounded-xl {{ $isLoketClosed ? 'bg-ws-muted/80 dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-slate-800 dark:text-stone-200' : 'bg-gradient-to-r from-emerald-500/10 to-teal-500/10 dark:from-emerald-500/10 dark:to-teal-500/10 border border-emerald-200 dark:border-emerald-500/25 text-emerald-900 dark:text-emerald-200' }} text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
    <div class="flex items-center gap-3">
        @if($isLoketClosed)
            <span class="inline-flex rounded-full h-3 w-3 bg-stone-400 dark:bg-stone-500 shrink-0"></span>
        @else
            <span class="relative flex h-3 w-3 shrink-0">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
            </span>
        @endif
        <div>
            <span class="font-bold {{ $isLoketClosed ? 'text-slate-800 dark:text-[#F8EEE8]' : 'text-emerald-800 dark:text-emerald-300' }}">
                {{ $isLoketClosed ? 'Loket Hari Ini Ditutup' : 'Loket Hari Ini Aktif' }}
            </span>
            <span class="text-xs {{ $isLoketClosed ? 'text-slate-600 dark:text-stone-400' : 'text-emerald-700 dark:text-emerald-300/90' }} ml-1">
                • Dibuka oleh: <strong class="font-semibold">{{ $openingBalance->openedBy?->full_name ?? $openingBalance->openedBy?->username ?? 'Kasir' }}</strong>
                • Saldo Awal BNI: <strong class="font-semibold">Rp {{ number_format($openingBalance->opening_bni_balance, 0, ',', '.') }}</strong>
                @if($openingBalance->opening_cash_balance > 0)
                • Kas Laci: <strong class="font-semibold">Rp {{ number_format($openingBalance->opening_cash_balance, 0, ',', '.') }}</strong>
                @endif
            </span>
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-2 text-xs">
        @if($openingBalance->isOpeningVerified())
            <span title="{{ $openingBalance->opening_verification_note ?? '' }}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-semibold bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-500/30">
                Modal Awal Tervalidasi ({{ $openingBalance->openingVerifiedBy?->full_name ?? 'Admin' }})
            </span>
        @else
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full font-semibold bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-500/30">
                Menunggu Validasi Admin
            </span>
        @endif
        @if($openingBalance->is_closed && $openingBalance->needs_eod_update)
            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full font-semibold bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-500/30">
                Perlu Update EOD
                <x-eod-update-info :summary="$pendingEodSummary ?? null" align="right" />
            </span>
        @endif
        <a href="{{ route('kasir.eod') }}" class="font-semibold {{ $isLoketClosed ? 'text-slate-700 dark:text-stone-300 hover:text-slate-900 dark:hover:text-zinc-100' : 'text-emerald-700 dark:text-emerald-300 hover:text-emerald-800 dark:hover:text-emerald-200' }} hover:underline">
            Rekap EOD &rarr;
        </a>
    </div>
</div>
@else
<!-- Banner Peringatan Loket Belum Dibuka -->
<div class="mb-4 p-4 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/25 text-amber-900 dark:text-amber-200 text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
    <div class="flex items-start gap-3">
        <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <div>
            <span class="font-bold text-amber-800 dark:text-amber-300">Loket Kasir Belum Dibuka Hari Ini</span>
            <p class="text-xs text-amber-700 dark:text-amber-200/80 mt-0.5">
                Transaksi belum dapat diproses. Cukup salah satu kasir yang bertugas membuka loket dengan menginput saldo awal Agen BNI pagi ini.
            </p>
        </div>
    </div>
    @if($hasActiveShift ?? false)
        <button type="button" onclick="openOpeningBalanceModal()" class="inline-flex items-center justify-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors whitespace-nowrap cursor-pointer">
            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
            </svg>
            Buka Loket Sekarang
        </button>
    @else
        <span class="inline-flex items-center justify-center px-4 py-2 bg-amber-200/70 dark:bg-amber-500/20 text-amber-900 dark:text-amber-200 text-xs font-semibold rounded-lg whitespace-nowrap cursor-not-allowed">
            Mode Read-Only
        </span>
    @endif
</div>
@endif
@endif

@if($hasAttendance && ($hasCheckedOut ?? false))
<!-- Banner Status Shift Selesai -->
<div class="mb-6 p-4 rounded-xl bg-ws-muted dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-slate-800 dark:text-stone-200 text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
    <div class="flex items-start gap-3">
        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div>
            <span class="font-bold text-slate-900 dark:text-[#F8EEE8]">Shift Kasir Hari Ini Selesai</span>
            <p class="text-xs text-slate-600 dark:text-stone-300 mt-0.5">
                Masuk: <strong>{{ $todayAttendance->formattedCheckInTime() }}</strong>
                • Pulang: <strong>{{ $todayAttendance->formattedCheckOutTime() }}</strong>
                • Durasi: <strong>{{ $todayAttendance->formattedShiftDuration() }}</strong>
                @if(filled($todayAttendance->student_note))
                    • Catatan: <strong>{{ $todayAttendance->student_note }}</strong>
                @endif
            </p>
            <p class="text-[11px] text-slate-500 dark:text-stone-400 mt-0.5">
                Input transaksi baru untuk akun Anda hari ini telah dikunci setelah presensi pulang.
            </p>
        </div>
    </div>
    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30 whitespace-nowrap self-start sm:self-center">
        Sudah Pulang
    </span>
</div>
@elseif($hasAttendance)
<!-- Banner Status Presensi Kasir Aktif -->
<div class="mb-6 p-4 rounded-xl bg-teal-50 dark:bg-teal-500/10 border border-teal-200 dark:border-teal-500/25 text-teal-900 dark:text-teal-200 text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
    <div class="flex items-start gap-3">
        <svg class="w-5 h-5 text-teal-600 dark:text-teal-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div>
            <span class="font-bold text-teal-800 dark:text-teal-300">Presensi Shift Hari Ini Tercatat</span>
            <p class="text-xs text-teal-700 dark:text-teal-200/80 mt-0.5">
                Jam Masuk: <strong>{{ $todayAttendance->formattedCheckInTime() }}</strong>
                @if(filled($todayAttendance->student_note))
                    • Catatan Shift: <strong>{{ $todayAttendance->student_note }}</strong>
                @endif
            </p>
            @if(! empty($checkoutBlockedByEodReason))
                <p class="text-[11px] text-amber-700 dark:text-amber-300 mt-1 font-medium">
                    {{ $checkoutBlockedByEodReason }}
                    <a href="{{ route('kasir.eod') }}" class="underline font-semibold hover:text-amber-800 dark:hover:text-amber-200">Buka Rekap EOD &rarr;</a>
                </p>
            @endif
        </div>
    </div>
    <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="openAttendanceModal()" class="inline-flex items-center justify-center px-3.5 py-1.5 bg-ws-muted dark:bg-ws-dark-muted hover:bg-teal-100 dark:hover:bg-[#352c27] text-teal-700 dark:text-teal-300 border border-teal-200 dark:border-teal-500/30 text-xs font-semibold rounded-lg shadow-2xs transition-colors whitespace-nowrap cursor-pointer">
            Ubah Catatan
        </button>
        @if(! empty($checkoutBlockedByEodReason))
            <button type="button" disabled title="{{ $checkoutBlockedByEodReason }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 bg-amber-600/40 dark:bg-amber-500/25 text-white/80 dark:text-amber-200/60 text-xs font-semibold rounded-lg whitespace-nowrap cursor-not-allowed">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
                Presensi Pulang
            </button>
        @else
            <button type="button" onclick="openCheckoutModal()" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors whitespace-nowrap cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                Presensi Pulang
            </button>
        @endif
    </div>
</div>
@elseif($isTodayEodVerified ?? false)
<!-- Banner Presensi Ditutup karena EOD Terverifikasi -->
<div class="mb-6 p-4 rounded-xl bg-ws-muted dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-slate-800 dark:text-stone-200 text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
    <div class="flex items-start gap-3">
        <svg class="w-5 h-5 text-slate-500 dark:text-stone-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
        </svg>
        <div>
            <span class="font-bold text-slate-900 dark:text-[#F8EEE8]">Presensi Masuk Ditutup (EOD Terverifikasi)</span>
            <p class="text-xs text-slate-600 dark:text-stone-300 mt-0.5">
                Laporan EOD hari ini telah diverifikasi oleh Guru Pembimbing sehingga loket terkunci dan presensi masuk baru tidak lagi dibuka.
            </p>
        </div>
    </div>
    <span class="inline-flex items-center justify-center px-4 py-2 bg-ws-muted dark:bg-ws-dark-muted text-slate-500 dark:text-stone-400 text-xs font-semibold rounded-lg whitespace-nowrap cursor-not-allowed">
        Loket Terkunci
    </span>
</div>
@else
@php
    $isCashierQuotaFull = ($activeCashiersCount ?? 0) >= ($maxDailyCashiers ?? 3);
@endphp
<!-- Banner Peringatan Wajib Presensi -->
<div class="mb-6 p-4 rounded-xl {{ $isCashierQuotaFull ? 'bg-amber-50 dark:bg-amber-500/10 border-amber-200 dark:border-amber-500/25 text-amber-900 dark:text-amber-200' : 'bg-blue-50 dark:bg-blue-500/10 border-blue-200 dark:border-blue-500/25 text-blue-900 dark:text-blue-200' }} border text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
    <div class="flex items-start gap-3">
        <svg class="w-5 h-5 {{ $isCashierQuotaFull ? 'text-amber-600 dark:text-amber-400' : 'text-blue-600 dark:text-blue-400' }} shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div>
            <span class="font-bold {{ $isCashierQuotaFull ? 'text-amber-800 dark:text-amber-300' : 'text-blue-800 dark:text-blue-300' }}">
                {{ $isCashierQuotaFull ? 'Kuota Kasir Bertugas Saat Ini Penuh' : 'Presensi Shift Anda Belum Tercatat Hari Ini' }}
            </span>
            <p class="text-xs {{ $isCashierQuotaFull ? 'text-amber-700 dark:text-amber-200/80' : 'text-blue-700 dark:text-blue-200/80' }} mt-0.5">
                @if($isCashierQuotaFull)
                    Kasir aktif saat ini: <strong>{{ $activeCashiersCount }}/{{ $maxDailyCashiers }} siswa</strong>. Tunggu salah satu kasir melakukan presensi pulang untuk dapat presensi masuk.
                @else
                    Setiap kasir wajib mencatat presensi jam masuk sebelum dapat memproses transaksi (kasir aktif: <strong>{{ $activeCashiersCount ?? 0 }}/{{ $maxDailyCashiers ?? 3 }} siswa</strong>).
                @endif
            </p>
        </div>
    </div>
    @if($isCashierQuotaFull)
        <span class="inline-flex items-center justify-center px-4 py-2 bg-amber-200/70 dark:bg-amber-500/20 text-amber-900 dark:text-amber-200 text-xs font-semibold rounded-lg whitespace-nowrap cursor-not-allowed">
            Kuota Penuh ({{ $activeCashiersCount }}/{{ $maxDailyCashiers }})
        </span>
    @else
        <button type="button" onclick="openAttendanceModal()" class="inline-flex items-center justify-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors whitespace-nowrap cursor-pointer">
            Catat Presensi Sekarang
        </button>
    @endif
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Input Transaksi -->
    <div class="col-span-2">
        <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
            <div class="px-6 py-4 border-b border-ws-border dark:border-ws-dark-border bg-ws-muted dark:bg-ws-dark-muted flex items-center justify-between">
                <h3 class="font-semibold text-[#111111] dark:text-[#F8EEE8] text-lg">Input Transaksi Baru</h3>
                <span class="text-xs text-gray-500 dark:text-stone-300 bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border px-2.5 py-1 rounded-full font-medium">Loket Kasir</span>
            </div>
            <div class="p-6">
                <form id="transactionForm" action="{{ route('kasir.transactions.store') }}" method="POST" onsubmit="return validateTransaction(event)">
                    @csrf
                    <input type="hidden" name="is_default" id="is_default" value="">
                    
                    @php
                        $selectedTypeId = old('transaction_type_id', request('transaction_type_id', $types->first()?->id));
                        $selectedTypeModel = $types->firstWhere('id', $selectedTypeId) ?? $types->first();
                        $initialIsMaterai = $selectedTypeModel?->isMaterai() ?? false;
                        $initialIsSpp = $selectedTypeModel?->isSpp() ?? false;
                        $initialAdminFee = ($selectedTypeModel && ! $initialIsMaterai) ? (float) ($selectedTypeModel->default_admin_fee ?? 0) : 0;
                    @endphp

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <!-- Jenis Transaksi -->
                        <div id="transactionTypeWrapper" class="relative transition-all {{ $initialIsMaterai ? 'md:col-span-2' : '' }}">
                            <label for="transaction_type_search" class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">Jenis Transaksi</label>
                            <select name="transaction_type_id" id="transaction_type_id" class="hidden" required>
                                @foreach($types as $type)
                                    <option
                                        value="{{ $type->id }}"
                                        data-code="{{ strtolower($type->code) }}"
                                        data-fee="{{ (float) ($type->default_admin_fee ?? 0) }}"
                                        data-tarik="{{ $type->isTarikTunai() ? '1' : '0' }}"
                                        {{ $selectedTypeId == $type->id ? 'selected' : '' }}
                                    >
                                        {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>

                            <div class="relative">
                                <input
                                    type="text"
                                    id="transaction_type_search"
                                    value="{{ $selectedTypeModel?->name ?? '' }}"
                                    autocomplete="off"
                                    role="combobox"
                                    aria-expanded="false"
                                    aria-controls="transaction_type_dropdown"
                                    aria-autocomplete="list"
                                    placeholder="Pilih atau ketik jenis transaksi..."
                                    class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 pr-9 @error('transaction_type_id') border-red-500 @enderror"
                                    required
                                >
                                <button
                                    type="button"
                                    id="transaction_type_toggle"
                                    tabindex="-1"
                                    aria-label="Buka daftar jenis transaksi"
                                    class="absolute inset-y-0 right-0 flex items-center px-2.5 text-stone-500 dark:text-stone-400 hover:text-gray-700 dark:hover:text-zinc-200 cursor-pointer"
                                >
                                    <svg class="w-4 h-4 transition-transform duration-150" id="transaction_type_chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>
                            </div>

                            <div id="transaction_type_dropdown" role="listbox" class="absolute left-0 right-0 z-30 bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border rounded-lg shadow-lg mt-1 hidden max-h-60 overflow-y-auto divide-y divide-ws-border dark:divide-ws-dark-border"></div>

                            @error('transaction_type_id')
                                <p class="text-red-500 dark:text-red-400 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Identitas Customer -->
                        <div class="relative transition-all {{ $initialIsMaterai ? 'hidden' : '' }}" id="customerIdentifierWrapper">
                            <label for="customer_identifier" class="flex items-center mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">
                                <span id="identifierTitle">{{ $initialIsSpp ? 'Identitas Siswa (NIS/NISN)' : 'Identitas Customer' }}</span>
                                <span class="text-xs text-stone-400 dark:text-stone-500 font-normal ml-1" id="identifierHint">{{ $initialIsSpp ? '(Nomor VA: 98844565 + NIS)' : '(No. Rek / No. HP / IDPEL)' }}</span>
                                <span id="defaultBadge" class="hidden ml-2 text-[10px] text-green-700 dark:text-emerald-300 bg-green-50 dark:bg-emerald-500/15 border border-green-200 dark:border-emerald-500/30 px-2 py-0.5 rounded-full font-medium">Default</span>
                            </label>

                            @php
                                $displayIdent = old('customer_identifier');
                                if ($initialIsSpp && $displayIdent && str_starts_with($displayIdent, '98844565')) {
                                    $displayIdent = substr($displayIdent, 8);
                                }
                            @endphp

                            <div class="relative flex rounded-lg">
                                <span id="sppPrefixAddon" class="items-center px-3.5 rounded-l-lg border border-r-0 border-ws-border dark:border-ws-dark-border bg-ws-muted dark:bg-ws-dark-muted text-stone-700 dark:text-stone-200 font-mono text-sm font-bold select-none tracking-wider transition-all {{ $initialIsSpp ? 'inline-flex' : 'hidden' }}" style="{{ $initialIsSpp ? 'display: inline-flex;' : 'display: none !important;' }}">
                                    98844565
                                </span>
                                <input type="text" name="customer_identifier" id="customer_identifier" value="{{ $displayIdent }}" autocomplete="off" class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 transition-all {{ $initialIsSpp ? 'rounded-r-lg font-mono' : 'rounded-lg' }} @error('customer_identifier') border-red-500 @enderror" placeholder="{{ $initialIsSpp ? 'Ketik NIS siswa (contoh: 12511177)...' : 'Ketik nomor / cari identitas...' }}" {{ $initialIsMaterai ? '' : 'required' }}>
                            </div>

                            <div id="identifierSuggestions" role="listbox" class="absolute left-0 right-0 z-30 bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border rounded-lg shadow-lg mt-1 hidden max-h-48 overflow-y-auto divide-y divide-ws-border dark:divide-ws-dark-border"></div>
                            @error('customer_identifier')
                                <p class="text-red-500 dark:text-red-400 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Nama Customer -->
                    <div class="relative mb-4">
                        <label for="customer_name" id="nameLabel" class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">{{ $initialIsSpp ? 'Nama Siswa' : 'Nama Customer' }}</label>
                        <input type="text" name="customer_name" id="customer_name" value="{{ old('customer_name') }}" autocomplete="off" class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 @error('customer_name') border-red-500 @enderror" placeholder="{{ $initialIsSpp ? 'Nama siswa otomatis terisi atau ketik manual...' : 'Nama otomatis terisi atau ketik manual...' }}" required>
                        <div id="nameSuggestions" role="listbox" class="absolute left-0 right-0 z-30 bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border rounded-lg shadow-lg mt-1 hidden max-h-48 overflow-y-auto divide-y divide-ws-border dark:divide-ws-dark-border"></div>
                        @error('customer_name')
                            <p class="text-red-500 dark:text-red-400 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Regular: Nominal Uang & Biaya Admin -->
                    <div id="regularAmountWrapper" class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4 {{ $initialIsMaterai ? 'hidden' : '' }}">
                        <div>
                            <label for="amount" id="amountLabel" class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">{{ $initialIsSpp ? 'Nominal SPP (Rp)' : 'Nominal Uang (Rp)' }}</label>
                            <input type="text" inputmode="numeric" data-thousand-format name="amount" id="amount" value="{{ old('amount') }}" class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 @error('amount') border-red-500 @enderror" placeholder="0" {{ $initialIsMaterai ? '' : 'required' }}>
                            @error('amount')
                                <p class="text-red-500 dark:text-red-400 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="admin_fee" class="flex items-center justify-between mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">
                                <span>Biaya Admin (Rp)</span>
                                <span class="text-[11px] font-medium text-stone-500 dark:text-stone-400 bg-ws-muted dark:bg-ws-dark-muted px-2 py-0.5 rounded">Tarif Admin</span>
                            </label>
                            <input type="text" inputmode="numeric" data-thousand-format name="admin_fee" id="admin_fee" value="{{ $initialAdminFee }}" readonly class="bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border text-stone-700 dark:text-stone-300 font-mono font-medium text-sm rounded-lg block w-full p-2.5 cursor-not-allowed @error('admin_fee') border-red-500 @enderror" placeholder="0">
                            @error('admin_fee')
                                <p class="text-red-500 dark:text-red-400 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Materai: Jumlah Pembelian & Harga Satuan -->
                    <div id="materaiAmountWrapper" class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4 {{ $initialIsMaterai ? '' : 'hidden' }}">
                        <div>
                            <label for="stamp_quantity" class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">
                                <span>Jumlah Pembelian</span>
                                <span class="text-xs text-stone-400 dark:text-stone-500 font-normal ml-1">(pcs)</span>
                            </label>
                            <input type="text" inputmode="numeric" data-thousand-format name="stamp_quantity" id="stamp_quantity" value="{{ old('stamp_quantity') }}" class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 @error('stamp_quantity') border-red-500 @enderror" placeholder="0" {{ $initialIsMaterai ? 'required' : '' }}>
                            @error('stamp_quantity')
                                <p class="text-red-500 dark:text-red-400 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="stamp_price" class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">
                                <span>Harga Jual per pcs (Rp)</span>
                                <span class="text-xs text-orange-600 dark:text-orange-300 bg-orange-50 dark:bg-orange-500/15 border border-orange-200 dark:border-orange-500/30 px-1.5 py-0.5 rounded font-medium ml-1">Default Rp {{ number_format($stampSellingPrice ?? 11000, 0, ',', '.') }}</span>
                            </label>
                            <input type="text" inputmode="numeric" data-thousand-format name="stamp_price" id="stamp_price" value="{{ $stampSellingPrice ?? 11000 }}" readonly class="bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border text-stone-700 dark:text-stone-300 font-mono font-medium text-sm rounded-lg block w-full p-2.5 cursor-not-allowed @error('stamp_price') border-red-500 @enderror" placeholder="{{ $stampSellingPrice ?? 11000 }}">
                            @error('stamp_price')
                                <p class="text-red-500 dark:text-red-400 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Catatan Tambahan (Opsional) -->
                    <div class="mb-4">
                        <label for="notes" class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">Catatan <span class="text-xs text-stone-400 dark:text-stone-500 font-normal">(Opsional)</span></label>
                        <input type="text" name="notes" id="notes" value="{{ old('notes') }}" class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5" placeholder="{{ $initialIsSpp ? 'Contoh: SPP Bulan Oktober / Kelas XI RPL 1' : 'Contoh: Transaksi reguler / transfer via kartu BNI' }}">
                    </div>

                    <!-- Total Pembayaran Banner & Kalkulator Kembalian -->
                    <div class="mb-6 p-4 bg-orange-50 dark:bg-orange-500/10 rounded-xl border border-orange-100 dark:border-orange-500/25 shadow-2xs space-y-4">
                        <div class="flex justify-between items-center">
                            <div>
                                <span class="text-xs text-orange-700 dark:text-orange-300 uppercase tracking-wider font-semibold block">Total Pembayaran Customer</span>
                                <span id="totalSubtitle" class="text-xs text-stone-500 dark:text-stone-400 font-normal">{{ $initialIsMaterai ? '(Jumlah Pembelian × Harga Satuan)' : '(Nominal + Biaya Admin)' }}</span>
                            </div>
                            <span id="totalDisplay" class="font-display text-3xl font-extrabold tracking-tight text-editorial-orange dark:text-orange-400">Rp 0</span>
                        </div>

                        <div class="pt-3 border-t border-orange-200/70 dark:border-orange-500/20 grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="cash_received" class="text-xs font-medium text-stone-700 dark:text-stone-300">Uang Diterima (Rp) <span class="text-[11px] text-gray-400 font-normal">(Opsional)</span></label>
                                    <button type="button" onclick="fillExactCash()" class="text-[11px] font-semibold text-editorial-orange dark:text-orange-400 hover:underline cursor-pointer">Uang Pas</button>
                                </div>
                                <input type="text" inputmode="numeric" data-thousand-format name="cash_received" id="cash_received" value="{{ old('cash_received') }}" placeholder="Contoh: 100.000" class="bg-white dark:bg-ws-dark-canvas/70 border border-orange-200 dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2 font-mono @error('cash_received') border-red-500 @enderror">
                                @error('cash_received') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div class="bg-white/80 dark:bg-ws-dark-card/70 rounded-lg px-3.5 py-2 border border-orange-200/70 dark:border-ws-dark-border flex items-center justify-between">
                                <span id="changeLabel" class="text-xs font-medium text-stone-600 dark:text-stone-300">Kembalian:</span>
                                <span id="changeDisplay" class="text-base font-bold font-mono text-emerald-600 dark:text-emerald-400">Rp 0</span>
                            </div>
                            <p id="changeHelperNote" class="hidden sm:col-span-2 text-[11px] text-amber-700 dark:text-amber-300">
                                Mode Tarik Tunai: serahkan tunai sebesar <strong>Nominal</strong> ke nasabah, kalkulator di atas menghitung kembalian dari <strong>Biaya Admin</strong> yang diterima.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <p id="transactionValidationHint" class="text-xs font-medium text-amber-700 dark:text-amber-300"></p>
                        <div class="flex justify-end space-x-3 shrink-0">
                            <button type="reset" onclick="setTimeout(() => { const cr = document.getElementById('cash_received'); if (cr) cr.value = ''; syncTransactionType(); }, 50)" class="text-stone-600 dark:text-stone-200 bg-ws-muted dark:bg-ws-dark-muted hover:bg-stone-200/70 dark:hover:bg-[#352c27] focus:ring-4 focus:outline-none focus:ring-ws-border dark:focus:ring-ws-dark-border rounded-lg border border-ws-border dark:border-ws-dark-border text-sm font-medium px-5 py-2.5 transition-colors cursor-pointer">
                                Batal
                            </button>
                            @if($isTodayEodVerified ?? false)
                            <button type="button" disabled class="text-slate-400 dark:text-stone-500 bg-ws-muted dark:bg-ws-dark-muted font-medium rounded-lg text-sm px-6 py-2.5 cursor-not-allowed">
                                Loket Terkunci (EOD Terverifikasi)
                            </button>
                            @elseif(! $hasAttendance && ($isCashierQuotaFull ?? false))
                            <button type="button" disabled class="text-amber-800 dark:text-amber-200 bg-amber-100 dark:bg-amber-500/20 font-medium rounded-lg text-sm px-6 py-2.5 cursor-not-allowed">
                                Kuota Kasir Penuh ({{ $activeCashiersCount }}/{{ $maxDailyCashiers }})
                            </button>
                            @elseif(! $hasAttendance)
                            <button type="button" onclick="openAttendanceModal()" class="text-white bg-blue-600 hover:bg-blue-700 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-6 py-2.5 shadow-sm transition-all flex items-center gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                Isi Presensi Dahulu
                            </button>
                            @elseif($hasCheckedOut ?? false)
                            <button type="button" disabled class="text-slate-400 dark:text-stone-500 bg-ws-muted dark:bg-ws-dark-muted font-medium rounded-lg text-sm px-6 py-2.5 cursor-not-allowed">
                                Shift Selesai (Sudah Presensi Pulang)
                            </button>
                            @elseif(! $hasOpeningBalance)
                            <button type="button" onclick="openOpeningBalanceModal()" class="text-white bg-amber-600 hover:bg-amber-700 focus:ring-4 focus:outline-none focus:ring-amber-300 font-medium rounded-lg text-sm px-6 py-2.5 shadow-sm transition-all flex items-center gap-1.5 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                                Buka Loket Dahulu
                            </button>
                            @else
                            <button type="submit" id="submitTransactionBtn" disabled class="text-white bg-editorial-orange hover:bg-editorial-orange-dark focus:ring-4 focus:outline-none focus:ring-orange-300 font-medium rounded-lg text-sm px-6 py-2.5 shadow-sm transition-all hover:scale-[1.01] cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100 disabled:hover:bg-editorial-orange">
                                Proses Transaksi
                            </button>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Info Sidebar & Transaksi Terakhir -->
    <div class="col-span-1 space-y-6">
        <!-- Posisi Saldo Loket (Real-Time) -->
        <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border p-5">
            <div class="flex items-center justify-between gap-2 mb-3">
                <h3 class="text-sm font-medium text-stone-500 dark:text-stone-400">Posisi Saldo Loket (Live)</h3>
                @if(! $hasOpeningBalance)
                    <span class="text-xs text-stone-600 dark:text-stone-300 bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border font-medium px-2 py-0.5 rounded-full">Belum Dibuka</span>
                @elseif(($liveBniBalance ?? 0) <= 0)
                    <span class="text-xs text-red-600 dark:text-red-300 bg-red-50 dark:bg-red-500/15 border border-red-200 dark:border-red-500/30 font-medium px-2 py-0.5 rounded-full">Saldo Kosong</span>
                @elseif(($liveBniBalance ?? 0) < 500000)
                    <span class="text-xs text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-500/15 border border-amber-200 dark:border-amber-500/30 font-medium px-2 py-0.5 rounded-full">Saldo Menipis</span>
                @else
                    <span class="text-xs text-green-600 dark:text-emerald-300 bg-green-50 dark:bg-emerald-500/15 border border-green-200 dark:border-emerald-500/30 font-medium px-2 py-0.5 rounded-full">Aman</span>
                @endif
            </div>

            @if($hasOpeningBalance)
                <div class="space-y-3">
                    <div class="p-3 rounded-lg bg-orange-50/70 dark:bg-orange-500/10 border border-orange-100 dark:border-orange-500/20">
                        <span class="text-[11px] font-medium text-stone-500 dark:text-stone-400 block">Sisa Saldo BNI</span>
                        <span class="font-display text-2xl font-extrabold tracking-tight text-[#111111] dark:text-[#F8EEE8]">
                            Rp {{ number_format($liveBniBalance ?? 0, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="p-3 rounded-lg bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border">
                        <span class="text-[11px] font-medium text-stone-500 dark:text-stone-400 block">Estimasi Kas Laci</span>
                        <span class="font-display text-xl font-extrabold tracking-tight text-[#111111] dark:text-[#F8EEE8]">
                            Rp {{ number_format($liveCashBalance ?? 0, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                @if(! ($isTodayEodVerified ?? false) && ($hasActiveShift ?? false))
                    <button type="button" onclick="openMutationModal()" class="mt-3 w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-orange-700 dark:text-orange-300 bg-orange-50 dark:bg-orange-500/15 hover:bg-orange-100 dark:hover:bg-orange-500/25 border border-orange-200 dark:border-orange-500/30 rounded-lg transition-colors cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                        </svg>
                        Catat Mutasi / Top-Up Modal
                    </button>
                @endif

                @if($todayMutations->isNotEmpty())
                    <div class="mt-4 pt-3 border-t border-ws-border dark:border-ws-dark-border">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-stone-400 dark:text-stone-500 block mb-2">Mutasi Hari Ini ({{ $todayMutations->count() }})</span>
                        <div class="space-y-2 max-h-36 overflow-y-auto">
                            @foreach($todayMutations as $mut)
                                <div class="text-xs flex items-start justify-between gap-2 p-2 rounded-lg bg-ws-muted dark:bg-ws-dark-muted">
                                    <div class="min-w-0">
                                        <span class="font-medium text-stone-700 dark:text-stone-200 block truncate">{{ $mut->typeLabel() }}</span>
                                        <span class="text-[11px] text-stone-400 dark:text-stone-500">{{ $mut->created_at?->format('H:i') }}{{ $mut->notes ? ' • '.$mut->notes : '' }}</span>
                                    </div>
                                    <span class="font-bold font-mono text-editorial-orange dark:text-orange-400 shrink-0">Rp {{ number_format($mut->amount, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @else
                <p class="text-xs text-stone-500 dark:text-stone-400 mb-3">Input saldo awal pembukaan loket terlebih dahulu untuk memantau saldo BNI dan kas laci secara real-time.</p>
                @if($hasActiveShift ?? false)
                    <button type="button" onclick="openOpeningBalanceModal()" class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-editorial-orange hover:bg-editorial-orange-dark rounded-lg transition-colors cursor-pointer">
                        Buka Loket Sekarang
                    </button>
                @else
                    <button type="button" disabled class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-slate-400 dark:text-stone-500 bg-ws-muted dark:bg-ws-dark-muted rounded-lg cursor-not-allowed">
                        Mode Read-Only (Presensi Diperlukan)
                    </button>
                @endif
            @endif
        </div>

        <!-- Status Stok Materai -->
        <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border p-5">
            <h3 class="text-sm font-medium text-stone-500 dark:text-stone-400 mb-1">Status Stok Materai</h3>
            <div class="flex justify-between items-end mb-2">
                <p class="font-display text-3xl font-extrabold tracking-tight text-[#111111] dark:text-[#F8EEE8]">{{ $stampsStock }} <span class="text-sm font-sans font-normal text-stone-500 dark:text-stone-400">pcs</span></p>
                @if($stampsStock <= 0)
                    <span class="text-xs text-red-600 dark:text-red-300 bg-red-50 dark:bg-red-500/15 border border-red-200 dark:border-red-500/30 font-medium px-2 py-0.5 rounded-full">Stok Habis</span>
                @else
                    <span class="text-xs text-green-600 dark:text-emerald-300 bg-green-50 dark:bg-emerald-500/15 border border-green-200 dark:border-emerald-500/30 font-medium px-2 py-0.5 rounded-full">Tersedia</span>
                @endif
            </div>
            <a href="{{ route('kasir.stamps') }}" class="text-xs text-editorial-orange dark:text-orange-400 hover:text-orange-700 dark:hover:text-orange-300 font-medium flex items-center gap-1">
                Restock Materai &rarr;
            </a>
        </div>

        <!-- Transaksi Hari Ini -->
        <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
            <div class="px-5 py-3 border-b border-ws-border dark:border-ws-dark-border bg-ws-muted dark:bg-ws-dark-muted flex justify-between items-center">
                <h3 class="font-semibold text-[#111111] dark:text-[#F8EEE8] text-sm">Riwayat Hari Ini</h3>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-orange-600 dark:text-orange-300 bg-orange-100/60 dark:bg-orange-500/15 px-2 py-0.5 rounded-full">{{ $todayTransactions->count() }} Transaksi</span>
                    <a href="{{ route('kasir.transactions') }}" class="text-xs font-semibold text-editorial-orange dark:text-orange-400 hover:underline">Lihat Semua</a>
                </div>
            </div>
            <div class="divide-y divide-ws-border dark:divide-ws-dark-border max-h-96 overflow-y-auto">
                @forelse($todayTransactions as $tx)
                    <div class="p-3.5 text-xs hover:bg-ws-muted/60 dark:hover:bg-ws-dark-muted/60 transition-colors">
                        <div class="flex justify-between items-start mb-1">
                            <span class="font-bold text-[#111111] dark:text-[#F8EEE8]">#{{ $tx->transaction_number }} • {{ $tx->transactionType?->name }}</span>
                            <span class="font-bold text-editorial-orange dark:text-orange-400">Rp {{ number_format($tx->total_payment, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-stone-500 dark:text-stone-400 text-[11px]">
                            <span class="truncate max-w-[140px]">{{ $tx->customer?->customer_name }} ({{ $tx->customer?->customer_identifier }})</span>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="text-stone-400 dark:text-stone-500">{{ $tx->created_at->format('H:i') }}</span>
                                <a href="{{ route('kasir.transactions.receipt', $tx->id) }}" class="text-editorial-orange dark:text-orange-400 hover:underline font-semibold" title="Download Struk PDF">
                                    Struk PDF
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-sm text-stone-400 dark:text-stone-500">Belum ada transaksi hari ini</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Modal Verifikasi Identitas Default Customer -->
<div id="defaultVerificationModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-black/40 dark:bg-black/75 backdrop-blur-xs transition-opacity p-4">
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-2xl shadow-xl max-w-md w-full overflow-hidden border border-ws-border dark:border-ws-dark-border">
        <div class="p-6">
            <div class="w-12 h-12 rounded-full bg-orange-100 dark:bg-orange-500/15 text-editorial-orange dark:text-orange-400 flex items-center justify-center mx-auto mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </div>
            
            <h3 class="text-lg font-bold text-[#111111] dark:text-[#F8EEE8] text-center">Verifikasi Identitas Customer</h3>
            
            <div class="mt-3 text-center text-sm text-stone-600 dark:text-stone-300 space-y-2">
                <p>
                    Customer <span id="modalCustomerName" class="font-bold text-gray-800 dark:text-white"></span> belum memiliki <strong>identitas default</strong> untuk jenis transaksi ini.
                </p>
                <div class="p-3 bg-ws-muted dark:bg-ws-dark-muted rounded-lg border border-ws-border dark:border-ws-dark-border text-xs flex justify-between items-center">
                    <span class="text-stone-500 dark:text-stone-400">Nomor / Identitas:</span>
                    <span id="modalCustomerIdent" class="font-bold text-editorial-orange dark:text-orange-400 font-mono text-sm"></span>
                </div>
                <p class="text-xs text-gray-500 dark:text-stone-300 leading-relaxed text-left bg-orange-50/60 dark:bg-orange-500/10 p-3 rounded-lg border border-orange-100 dark:border-orange-500/25">
                    💡 <strong>Jadikan Default?</strong><br>
                    • <strong>Ya, Jadikan Default</strong>: Nomor ini akan otomatis disarankan saat nama customer diketik pada transaksi berikutnya.<br>
                    • <strong>Tidak</strong>: Nomor ini hanya dipakai untuk transaksi kali ini (misal kirim uang ke orang lain) dan tidak akan disarankan di pencarian.
                </p>
            </div>

            <div class="mt-6 flex flex-col gap-2">
                <button type="button" id="btnSetDefault" onclick="submitWithDefault('1')" class="w-full bg-editorial-orange hover:bg-editorial-orange-dark text-white font-medium py-2.5 px-4 rounded-xl text-sm shadow-sm transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Ya, Jadikan Identitas Default
                </button>
                <button type="button" id="btnDontSetDefault" onclick="submitWithDefault('0')" class="w-full bg-ws-muted dark:bg-ws-dark-muted hover:bg-stone-200/80 dark:hover:bg-[#352c27] text-stone-700 dark:text-stone-200 font-medium py-2.5 px-4 rounded-xl text-sm border border-ws-border dark:border-ws-dark-border transition-colors cursor-pointer">
                    Tidak (Hanya untuk Transaksi Ini)
                </button>
                <button type="button" id="btnCancelModal" onclick="closeDefaultModal()" class="mt-1 text-xs text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 text-center py-1 cursor-pointer">
                    Batal & Perbaiki Input
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Input Saldo Awal (Buka Loket Hari Ini) -->
<div id="openingBalanceModal" class="fixed inset-0 z-50 flex items-center justify-center {{ $hasOpeningBalance ? 'hidden' : '' }} bg-black/50 dark:bg-black/75 backdrop-blur-xs transition-opacity p-4">
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden border border-ws-border dark:border-ws-dark-border">
        <div class="px-6 py-5 bg-gradient-to-r from-orange-500 to-amber-500 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold">Buka Loket Kasir</h3>
                    <p class="text-xs text-orange-100">Input Saldo Awal Hari Ini ({{ now()->translatedFormat('l, d F Y') }})</p>
                </div>
            </div>
            <button type="button" onclick="closeOpeningBalanceModal()" class="text-white/80 hover:text-white rounded-lg p-1.5 hover:bg-white/10 transition-colors cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="{{ route('kasir.opening-balance.store') }}" method="POST" class="p-6">
            @csrf
            
            <div class="p-3.5 bg-amber-50/80 dark:bg-amber-500/10 rounded-xl border border-amber-200/80 dark:border-amber-500/25 text-xs text-amber-900 dark:text-amber-200 mb-5 flex items-start gap-2.5">
                <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="leading-relaxed">
                    Pengisian saldo awal bersifat <strong>opsional per kasir</strong>: cukup salah satu kasir yang mengisi pagi ini. 
                    Namun transaksi <strong>belum dapat diproses</strong> hingga saldo awal diinput.
                </div>
            </div>

            <div class="space-y-4 mb-6">
                <!-- Saldo Awal Rekening BNI -->
                <div>
                    <label for="opening_bni_balance" class="block mb-1.5 text-sm font-semibold text-gray-800 dark:text-stone-200">
                        Saldo Rekening Agen BNI (Rp) <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-stone-500 dark:text-stone-400 text-sm font-bold">Rp</span>
                        <input type="text" inputmode="numeric" data-thousand-format name="opening_bni_balance" id="opening_bni_balance" required
                            value="{{ old('opening_bni_balance', $suggestedBniBalance > 0 ? (int) round($suggestedBniBalance) : '') }}"
                            placeholder="Contoh: 5.000.000"
                            class="pl-10 bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 font-mono font-medium">
                    </div>
                    @if($suggestedBniBalance > 0)
                        <div class="mt-1.5 flex items-center justify-between text-xs">
                            <span class="text-stone-500 dark:text-stone-400">Sisa saldo hari kemarin: <strong>Rp {{ number_format($suggestedBniBalance, 0, ',', '.') }}</strong></span>
                            <button type="button" onclick="document.getElementById('opening_bni_balance').value = window.formatThousand('{{ (int) round($suggestedBniBalance) }}')" class="text-editorial-orange dark:text-orange-400 hover:text-orange-700 dark:hover:text-orange-300 font-medium hover:underline cursor-pointer">
                                Gunakan Sisa Kemarin
                            </button>
                        </div>
                    @endif
                </div>

                <!-- Kas Tunai Laci -->
                <div>
                    <label for="opening_cash_balance" class="block mb-1.5 text-sm font-semibold text-gray-800 dark:text-stone-200">
                        Uang Kas Tunai di Laci Kasir (Rp) <span class="text-xs font-normal text-stone-500 dark:text-stone-400">(Otomatis ikut sisa kemarin jika dikosongkan)</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-stone-500 dark:text-stone-400 text-sm font-bold">Rp</span>
                        <input type="text" inputmode="numeric" data-thousand-format name="opening_cash_balance" id="opening_cash_balance"
                            value="{{ old('opening_cash_balance', ($suggestedCashBalance ?? 0) > 0 ? (int) round($suggestedCashBalance) : '') }}"
                            placeholder="Contoh: 500.000"
                            class="pl-10 bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 font-mono">
                    </div>
                    @if(($suggestedCashBalance ?? 0) > 0)
                        <div class="mt-1.5 flex items-center justify-between text-xs">
                            <span class="text-stone-500 dark:text-stone-400">Sisa kas hari kemarin: <strong>Rp {{ number_format($suggestedCashBalance, 0, ',', '.') }}</strong></span>
                            <button type="button" onclick="document.getElementById('opening_cash_balance').value = window.formatThousand('{{ (int) round($suggestedCashBalance) }}')" class="text-editorial-orange dark:text-orange-400 hover:text-orange-700 dark:hover:text-orange-300 font-medium hover:underline cursor-pointer">
                                Gunakan Sisa Kemarin
                            </button>
                        </div>
                    @endif
                    <span class="text-[11px] text-stone-400 dark:text-stone-500 mt-1 block">Uang kembalian / modal kas fisik di laci saat loket dibuka. Isi 0 jika laci memang kosong.</span>
                </div>

                <!-- Catatan -->
                <div>
                    <label for="opening_notes" class="block mb-1.5 text-sm font-semibold text-gray-800 dark:text-stone-200">
                        Catatan Pembukaan Loket <span class="text-xs font-normal text-stone-500 dark:text-stone-400">(Opsional)</span>
                    </label>
                    <input type="text" name="notes" id="opening_notes" value="{{ old('notes') }}"
                        placeholder="Contoh: Saldo disesuaikan mutasi pagi jam 07:30"
                        class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5">
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-ws-border dark:border-ws-dark-border">
                <button type="button" onclick="closeOpeningBalanceModal()" class="px-4 py-2 text-sm font-medium text-stone-600 dark:text-stone-300 bg-ws-muted dark:bg-ws-dark-muted hover:bg-stone-200/80 dark:hover:bg-[#352c27] rounded-lg transition-colors cursor-pointer">
                    Nanti Saja
                </button>
                <button type="submit" class="px-5 py-2.5 text-sm font-semibold text-white bg-editorial-orange hover:bg-editorial-orange-dark rounded-lg shadow-sm transition-colors flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Buka Loket & Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Presensi Shift Kasir -->
<div id="attendanceModal" class="fixed inset-0 z-50 flex items-center justify-center {{ ($hasOpeningBalance && ! $hasAttendance && ! ($isCashierQuotaFull ?? false) && ! ($isTodayEodVerified ?? false)) ? '' : 'hidden' }} bg-black/50 dark:bg-black/75 backdrop-blur-xs transition-opacity p-4">
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-ws-border dark:border-ws-dark-border">
        <div class="px-6 py-5 bg-gradient-to-r from-blue-600 to-teal-600 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold">Presensi Shift Kasir</h3>
                    <p class="text-xs text-blue-100">{{ auth()->user()->full_name }} • {{ now()->translatedFormat('d F Y') }}</p>
                </div>
            </div>
            <button type="button" onclick="closeAttendanceModal()" class="text-white/80 hover:text-white rounded-lg p-1.5 hover:bg-white/10 transition-colors cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="{{ route('kasir.attendance.store') }}" method="POST" class="p-6">
            @csrf

            <div class="mb-4 p-4 rounded-xl bg-blue-50 dark:bg-blue-500/10 border border-blue-100 dark:border-blue-500/25 text-center">
                @if(! $hasAttendance)
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-blue-700 dark:text-blue-300 block">Jam Masuk Otomatis ({{ \App\Models\StaffAttendance::timezoneLabel() }})</span>
                    <div class="mt-1 text-3xl font-extrabold font-mono tracking-tight text-blue-950 dark:text-white">
                        <span data-live-clock="time">{{ now()->format('H:i:s') }}</span>
                    </div>
                    <span class="text-[11px] text-blue-700/80 dark:text-blue-200/75 mt-1 block">
                        Jam masuk akan dicatat otomatis oleh server saat Anda menekan Simpan Presensi.
                    </span>
                @else
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-teal-700 dark:text-teal-300 block">Jam Masuk Tercatat</span>
                    <div class="mt-1 text-2xl font-extrabold font-mono tracking-tight text-teal-950 dark:text-white">
                        {{ $todayAttendance->formattedCheckInTime() }}
                    </div>
                    <span class="text-[11px] text-teal-700/80 dark:text-teal-200/75 mt-1 block">
                        Jam masuk tidak berubah saat Anda memperbarui catatan shift.
                    </span>
                @endif
            </div>

            <div class="mb-5">
                <label for="attendance_student_note" class="block mb-1.5 text-sm font-semibold text-gray-800 dark:text-stone-200">
                    Catatan Kehadiran / Shift <span class="text-xs text-stone-400 dark:text-stone-500 font-normal">(Opsional)</span>
                </label>
                <textarea name="student_note" id="attendance_student_note" rows="3" maxlength="255"
                    placeholder="Contoh: Hadir bertugas shift pagi, kondisi loket dan printer siap."
                    class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5">{{ old('student_note', $todayAttendance?->student_note) }}</textarea>
                <span class="text-[11px] text-stone-400 dark:text-stone-500 mt-1 block">Boleh dikosongkan. Wajib mencatat presensi masuk sebelum memproses transaksi hari ini.</span>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-ws-border dark:border-ws-dark-border">
                <button type="button" onclick="closeAttendanceModal()" class="px-4 py-2 text-sm font-medium text-stone-600 dark:text-stone-300 bg-ws-muted dark:bg-ws-dark-muted hover:bg-stone-200/80 dark:hover:bg-[#352c27] rounded-lg transition-colors cursor-pointer">
                    {{ $hasAttendance ? 'Batal' : 'Nanti Saja' }}
                </button>
                <button type="submit" class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition-colors flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Simpan Presensi
                </button>
            </div>
        </form>
    </div>
</div>

@if($hasAttendance && ! ($hasCheckedOut ?? false))
<!-- Modal Konfirmasi Presensi Pulang -->
<div id="checkoutModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-black/50 dark:bg-black/75 backdrop-blur-xs transition-opacity p-4">
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-ws-border dark:border-ws-dark-border">
        <div class="px-6 py-5 bg-gradient-to-r from-amber-600 to-orange-600 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold">Konfirmasi Presensi Pulang</h3>
                    <p class="text-xs text-amber-100">{{ auth()->user()->full_name }} • {{ now()->translatedFormat('d F Y') }}</p>
                </div>
            </div>
            <button type="button" onclick="closeCheckoutModal()" class="text-white/80 hover:text-white rounded-lg p-1.5 hover:bg-white/10 transition-colors cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="{{ route('kasir.attendance.checkout') }}" method="POST" class="p-6">
            @csrf

            <div class="mb-4 grid grid-cols-3 gap-2 text-center">
                <div class="p-2.5 rounded-xl bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border">
                    <span class="text-[10px] uppercase tracking-wider text-stone-500 dark:text-stone-400 block">Jam Masuk</span>
                    <span class="text-sm font-bold font-mono text-[#111111] dark:text-[#F8EEE8] mt-0.5 block">{{ $todayAttendance->formattedCheckInTime(false) }}</span>
                </div>
                <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30">
                    <span class="text-[10px] uppercase tracking-wider text-amber-700 dark:text-amber-300 block">Jam Pulang</span>
                    <span data-live-clock="time" class="text-sm font-bold font-mono text-amber-900 dark:text-amber-200 mt-0.5 block">{{ now()->format('H:i:s') }}</span>
                </div>
                <div class="p-2.5 rounded-xl bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border">
                    <span class="text-[10px] uppercase tracking-wider text-stone-500 dark:text-stone-400 block">Durasi</span>
                    <span id="checkoutDurationPreview" class="text-sm font-bold font-mono text-[#111111] dark:text-[#F8EEE8] mt-0.5 block">-</span>
                </div>
            </div>

            <div class="mb-4 p-3 rounded-lg bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/25 text-xs text-amber-800 dark:text-amber-200">
                <strong>Perhatian:</strong> Setelah mengonfirmasi Presensi Pulang, input transaksi baru untuk akun Anda hari ini akan dikunci.
            </div>

            <div class="mb-5">
                <label for="checkout_student_note" class="block mb-1.5 text-sm font-semibold text-gray-800 dark:text-stone-200">
                    Catatan Akhir Shift <span class="text-xs text-stone-400 dark:text-stone-500 font-normal">(Opsional)</span>
                </label>
                <textarea name="student_note" id="checkout_student_note" rows="2" maxlength="255"
                    placeholder="Contoh: Shift selesai, uang laci dan bukti transaksi diserahterimakan ke shift siang."
                    class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-amber-500 focus:border-amber-500 block w-full p-2.5">{{ old('student_note', $todayAttendance->student_note) }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-ws-border dark:border-ws-dark-border">
                <button type="button" onclick="closeCheckoutModal()" class="px-4 py-2 text-sm font-medium text-stone-600 dark:text-stone-300 bg-ws-muted dark:bg-ws-dark-muted hover:bg-stone-200/80 dark:hover:bg-[#352c27] rounded-lg transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 text-sm font-semibold text-white bg-amber-600 hover:bg-amber-700 rounded-lg shadow-sm transition-colors flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    Konfirmasi Pulang
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- Modal Catat Mutasi Modal -->
<div id="mutationModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-black/50 dark:bg-black/75 backdrop-blur-xs transition-opacity p-4">
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-2xl shadow-2xl max-w-md w-full border border-ws-border dark:border-ws-dark-border">
        <div class="px-6 py-5 rounded-t-2xl bg-gradient-to-r from-orange-600 to-amber-500 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center text-white shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-bold">Catat Mutasi Modal</h3>
                    <p class="text-xs text-orange-100">Penyesuaian saldo BNI atau kas laci di tengah shift</p>
                </div>
            </div>
            <button type="button" onclick="closeMutationModal()" class="text-white/80 hover:text-white rounded-lg p-1.5 hover:bg-white/10 transition-colors cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="cashierMutationForm" action="{{ route('kasir.mutations.store') }}" method="POST" class="p-6 space-y-4">
            @csrf

            <div>
                <div class="flex items-center gap-1.5 mb-1.5">
                    <label for="mutation_type" class="block text-sm font-semibold text-gray-800 dark:text-stone-200">
                        Jenis Mutasi <span class="text-red-500">*</span>
                    </label>
                    <x-mutation-type-info :types="$mutationTypes" select-id="mutation_type" accent="orange" />
                    <div id="cashierMutationImpactBadges" class="ml-auto flex items-center gap-1"></div>
                </div>
                <select name="type" id="mutation_type" required
                    class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5">
                    @foreach($mutationTypes as $typeKey => $typeMeta)
                        <option value="{{ $typeKey }}" data-bni-sign="{{ $typeMeta['bni_sign'] }}" data-cash-sign="{{ $typeMeta['cash_sign'] }}" data-requires-notes="{{ \App\Models\BalanceMutation::requiresNotes($typeKey) ? '1' : '0' }}">{{ $typeMeta['label'] }} ({{ \App\Models\BalanceMutation::impactTag($typeKey) }})</option>
                    @endforeach
                </select>
                <span class="text-[11px] text-stone-400 dark:text-stone-500 mt-1 block">Gunakan "Top-Up Modal Saldo BNI" atau "Setor Kas Laci ke BNI" jika saldo BNI mulai menipis.</span>
            </div>

            <div>
                <label for="mutation_amount" class="block mb-1.5 text-sm font-semibold text-gray-800 dark:text-stone-200">
                    Nominal (Rp) <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-stone-500 dark:text-stone-400 text-sm font-bold">Rp</span>
                    <input type="text" inputmode="numeric" data-thousand-format name="amount" id="mutation_amount" required
                        placeholder="Contoh: 1000000"
                        class="pl-10 bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 font-mono">
                </div>
            </div>

            <div>
                <label for="mutation_notes" class="block mb-1.5 text-sm font-semibold text-gray-800 dark:text-stone-200">
                    Catatan <span id="cashierMutationNotesBadge" class="text-xs font-normal text-stone-500 dark:text-stone-400">(Opsional)</span>
                </label>
                <input type="text" name="notes" id="mutation_notes" maxlength="255"
                    placeholder="Contoh: Top-up modal dari bendahara sekolah"
                    class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5">
            </div>

            <p id="cashierMutationHint" class="text-xs font-medium text-amber-600 dark:text-amber-400 min-h-4"></p>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-ws-border dark:border-ws-dark-border">
                <button type="button" onclick="closeMutationModal()" class="px-4 py-2 text-sm font-medium text-stone-600 dark:text-stone-300 bg-ws-muted dark:bg-ws-dark-muted hover:bg-stone-200/80 dark:hover:bg-[#352c27] rounded-lg transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="submitMutationBtn" disabled class="px-5 py-2.5 text-sm font-semibold text-white bg-editorial-orange hover:bg-editorial-orange-dark rounded-lg shadow-sm transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-orange-600">
                    Simpan Mutasi
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof window.initMutationFormGuard === 'function') {
            window.initMutationFormGuard({
                formId: 'cashierMutationForm',
                typeSelectId: 'mutation_type',
                amountInputId: 'mutation_amount',
                notesInputId: 'mutation_notes',
                notesBadgeId: 'cashierMutationNotesBadge',
                submitBtnId: 'submitMutationBtn',
                hintId: 'cashierMutationHint',
                impactBadgesId: 'cashierMutationImpactBadges',
                liveBniBalance: @json($liveBniBalance),
                liveCashBalance: @json($liveCashBalance),
            });
        }
    });
</script>

<script>
    // 1. Elemen DOM Utama
    const typeSelect = document.getElementById('transaction_type_id');
    const identWrapper = document.getElementById('customerIdentifierWrapper');
    const typeWrapper = document.getElementById('transactionTypeWrapper');
    const identInput = document.getElementById('customer_identifier');
    const nameInput = document.getElementById('customer_name');
    const amountInput = document.getElementById('amount');
    const adminFeeInput = document.getElementById('admin_fee');
    const stampQtyInput = document.getElementById('stamp_quantity');
    const stampPriceInput = document.getElementById('stamp_price');
    const regularAmountWrapper = document.getElementById('regularAmountWrapper');
    const materaiAmountWrapper = document.getElementById('materaiAmountWrapper');
    const totalDisplay = document.getElementById('totalDisplay');
    const totalSubtitle = document.getElementById('totalSubtitle');
    const cashReceivedInput = document.getElementById('cash_received');
    const changeLabel = document.getElementById('changeLabel');
    const changeDisplay = document.getElementById('changeDisplay');
    const changeHelperNote = document.getElementById('changeHelperNote');
    const submitTransactionBtn = document.getElementById('submitTransactionBtn');
    const transactionValidationHint = document.getElementById('transactionValidationHint');
    const stampsStock = {{ (int) $stampsStock }};
    const liveBniBalance = @json($liveBniBalance);

    function formatRupiah(value) {
        return 'Rp ' + Math.round(Number(value || 0)).toLocaleString('id-ID');
    }

    function getTransactionValidationError() {
        const selectedOption = typeSelect && typeSelect.selectedIndex >= 0
            ? typeSelect.options[typeSelect.selectedIndex]
            : null;

        if (!typeSelect || !typeSelect.value || !selectedOption) {
            return 'Pilih jenis transaksi terlebih dahulu.';
        }

        const isMaterai = checkIsMaterai(selectedOption);
        const isTarik = checkIsTarik(selectedOption);
        const customerName = nameInput ? nameInput.value.trim() : '';

        if (isMaterai) {
            if (stampsStock <= 0) {
                return 'Stok materai habis. Silakan lakukan restock terlebih dahulu.';
            }

            const qty = window.parseThousand(stampQtyInput ? stampQtyInput.value : 0);
            if (qty < 1) {
                return 'Masukkan jumlah pembelian materai minimal 1 pcs.';
            }

            if (qty > stampsStock) {
                return `Stok materai tidak mencukupi (sisa ${stampsStock} pcs).`;
            }

            if (!customerName) {
                return 'Lengkapi nama customer terlebih dahulu.';
            }
        } else {
            const ident = identInput ? identInput.value.trim() : '';
            if (!ident || !customerName) {
                return 'Lengkapi identitas dan nama customer/siswa.';
            }

            const amount = window.parseThousand(amountInput ? amountInput.value : 0);
            if (amount <= 0) {
                return 'Masukkan nominal transaksi lebih dari Rp 0.';
            }

            if (!isTarik && liveBniBalance !== null && amount > liveBniBalance) {
                return `Saldo BNI tidak mencukupi (sisa ${formatRupiah(liveBniBalance)}).`;
            }
        }

        if (cashReceivedInput && cashReceivedInput.value.trim() !== '') {
            const due = getDueFromCustomer();
            const received = window.parseThousand(cashReceivedInput.value);
            if (received < due) {
                return `Uang diterima kurang dari tagihan (${formatRupiah(due)}).`;
            }
        }

        return null;
    }

    function updateSubmitButtonState() {
        if (!submitTransactionBtn) return;

        const errorMessage = getTransactionValidationError();
        submitTransactionBtn.disabled = Boolean(errorMessage);

        if (transactionValidationHint) {
            transactionValidationHint.textContent = errorMessage ?? '';
        }
    }

    function checkIsMaterai(option) {
        if (!option) return false;
        const code = (option.getAttribute('data-code') || '').toLowerCase();
        const text = (option.textContent || option.innerText || '').toLowerCase();
        return code.includes('materai') || code.includes('mtr') || text.includes('materai');
    }

    function checkIsSpp(option) {
        if (!option) return false;
        const code = (option.getAttribute('data-code') || '').toLowerCase();
        const text = (option.textContent || option.innerText || '').toLowerCase();
        return code.includes('spp') || text.includes('spp');
    }

    function checkIsTarik(option) {
        if (!option) return false;
        return option.getAttribute('data-tarik') === '1';
    }

    function getDueFromCustomer() {
        const selectedOption = typeSelect ? typeSelect.options[typeSelect.selectedIndex] : null;
        if (checkIsMaterai(selectedOption)) {
            const qty = window.parseThousand(stampQtyInput ? stampQtyInput.value : 0);
            const price = window.parseThousand(stampPriceInput ? stampPriceInput.value : 0);
            return qty * price;
        }
        if (checkIsTarik(selectedOption)) {
            return window.parseThousand(adminFeeInput ? adminFeeInput.value : 0);
        }
        const amount = window.parseThousand(amountInput ? amountInput.value : 0);
        const fee = window.parseThousand(adminFeeInput ? adminFeeInput.value : 0);
        return amount + fee;
    }

    function updateChange() {
        if (!changeDisplay) return;
        const due = getDueFromCustomer();
        const received = window.parseThousand(cashReceivedInput ? cashReceivedInput.value : '');
        const selectedOption = typeSelect ? typeSelect.options[typeSelect.selectedIndex] : null;
        const isTarik = checkIsTarik(selectedOption);

        if (changeHelperNote) {
            changeHelperNote.classList.toggle('hidden', !isTarik);
        }

        changeDisplay.classList.remove('text-emerald-600', 'dark:text-emerald-400', 'text-red-600', 'dark:text-red-400', 'text-gray-500', 'dark:text-stone-400');

        if (!cashReceivedInput || cashReceivedInput.value === '') {
            if (changeLabel) changeLabel.textContent = 'Kembalian:';
            changeDisplay.textContent = 'Rp 0';
            changeDisplay.classList.add('text-gray-500', 'dark:text-stone-400');
            updateSubmitButtonState();
            return;
        }

        const diff = received - due;
        if (diff >= 0) {
            if (changeLabel) changeLabel.textContent = 'Kembalian:';
            changeDisplay.textContent = 'Rp ' + Math.round(diff).toLocaleString('id-ID');
            changeDisplay.classList.add('text-emerald-600', 'dark:text-emerald-400');
        } else {
            if (changeLabel) changeLabel.textContent = 'Uang Kurang:';
            changeDisplay.textContent = 'Rp ' + Math.round(Math.abs(diff)).toLocaleString('id-ID');
            changeDisplay.classList.add('text-red-600', 'dark:text-red-400');
        }

        updateSubmitButtonState();
    }

    window.fillExactCash = function() {
        if (!cashReceivedInput) return;
        const due = getDueFromCustomer();
        cashReceivedInput.value = due > 0 ? window.formatThousand(due) : '0';
        updateChange();
    };

    // 2. Kalkulasi Live Total Pembayaran
    function updateTotal() {
        const selectedOption = typeSelect ? typeSelect.options[typeSelect.selectedIndex] : null;
        const isMaterai = checkIsMaterai(selectedOption);

        if (isMaterai) {
            const qty = window.parseThousand(stampQtyInput ? stampQtyInput.value : 0);
            const price = window.parseThousand(stampPriceInput ? stampPriceInput.value : 0);
            const total = qty * price;
            totalDisplay.textContent = 'Rp ' + total.toLocaleString('id-ID');
            if (totalSubtitle) {
                totalSubtitle.textContent = '(Jumlah Pembelian × Harga Satuan)';
            }
            if (amountInput) {
                amountInput.value = total > 0 ? window.formatThousand(total) : '';
            }
            if (adminFeeInput) {
                adminFeeInput.value = 0;
            }
        } else {
            const amount = window.parseThousand(amountInput.value);
            const fee = window.parseThousand(adminFeeInput.value);
            const total = amount + fee;
            totalDisplay.textContent = 'Rp ' + total.toLocaleString('id-ID');
            if (totalSubtitle) {
                totalSubtitle.textContent = '(Nominal + Biaya Admin)';
            }
        }

        updateChange();
    }

    amountInput.addEventListener('input', updateTotal);
    adminFeeInput.addEventListener('input', updateTotal);
    if (cashReceivedInput) {
        cashReceivedInput.addEventListener('input', updateChange);
    }
    if (stampQtyInput) {
        stampQtyInput.addEventListener('input', updateTotal);
    }
    if (stampPriceInput) {
        stampPriceInput.addEventListener('input', updateTotal);
    }

    // 3. Autocomplete Suggestion Identitas & Nama Customer
    const searchUrl = "{{ route('kasir.customers.search') }}";
    const suggestionActiveIndex = new WeakMap();
    let searchTimer = null;

    function closeSuggestionBox(container) {
        if (!container) return;
        container.classList.add('hidden');
        suggestionActiveIndex.set(container, -1);
    }

    function setSuggestionActiveIndex(container, nextIndex) {
        const items = container.querySelectorAll('[data-suggestion-item]');
        if (items.length === 0) {
            suggestionActiveIndex.set(container, -1);
            return;
        }
        suggestionActiveIndex.set(container, nextIndex);
        items.forEach((el, idx) => {
            const isActive = idx === nextIndex;
            el.classList.toggle('bg-orange-50', isActive);
            el.classList.toggle('dark:bg-orange-500/15', isActive);
            el.setAttribute('aria-selected', isActive ? 'true' : 'false');
            if (isActive) {
                el.scrollIntoView({ block: 'nearest' });
            }
        });
    }

    function bindSuggestionKeyboard(inputEl, containerEl) {
        if (!inputEl || !containerEl) return;
        inputEl.addEventListener('keydown', (e) => {
            if (containerEl.classList.contains('hidden')) return;
            const items = containerEl.querySelectorAll('[data-suggestion-item]');
            if (items.length === 0) return;

            const currentIndex = suggestionActiveIndex.get(containerEl) ?? -1;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                setSuggestionActiveIndex(containerEl, (currentIndex + 1) % items.length);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                const nextIndex = currentIndex <= 0 ? items.length - 1 : currentIndex - 1;
                setSuggestionActiveIndex(containerEl, nextIndex);
            } else if (e.key === 'Enter') {
                if (currentIndex >= 0 && items[currentIndex]) {
                    e.preventDefault();
                    items[currentIndex].click();
                }
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closeSuggestionBox(containerEl);
            } else if (e.key === 'Tab') {
                closeSuggestionBox(containerEl);
            }
        });
    }

    function fetchSuggestions(query, targetInput) {
        clearTimeout(searchTimer);
        const typeId = document.getElementById('transaction_type_id').value;
        const identifierContainer = document.getElementById('identifierSuggestions');
        const nameContainer = document.getElementById('nameSuggestions');
        const container = targetInput === 'identifier' ? identifierContainer : nameContainer;

        const trimmed = (query || '').trim();
        if (!typeId || trimmed.length === 0) {
            container.innerHTML = '';
            closeSuggestionBox(container);
            return;
        }

        searchTimer = setTimeout(() => {
            fetch(`${searchUrl}?transaction_type_id=${typeId}&q=${encodeURIComponent(trimmed)}`)
                .then(res => res.json())
                .then(data => {
                    if (!data || data.length === 0) {
                        container.innerHTML = '';
                        closeSuggestionBox(container);
                        return;
                    }

                    container.innerHTML = '';
                    data.forEach(item => {
                        const div = document.createElement('div');
                        div.setAttribute('role', 'option');
                        div.setAttribute('data-suggestion-item', '1');
                        div.setAttribute('aria-selected', 'false');
                        div.className = 'p-2.5 hover:bg-orange-50 dark:hover:bg-orange-500/15 cursor-pointer text-xs flex justify-between items-center transition-colors';
                        
                        const selectedOption = typeSelect ? typeSelect.options[typeSelect.selectedIndex] : null;
                        const isSpp = checkIsSpp(selectedOption);

                        let identDisplay = item.customer_identifier;
                        if (isSpp && item.customer_identifier.startsWith('98844565')) {
                            identDisplay = `<span class="text-stone-400 dark:text-stone-500 font-mono font-medium">98844565</span><span class="font-bold font-mono text-editorial-orange dark:text-orange-400">${item.customer_identifier.substring(8)}</span>`;
                        } else {
                            identDisplay = `<span class="font-bold text-[#111111] dark:text-[#F8EEE8]">${item.customer_identifier}</span>`;
                        }

                        div.innerHTML = `
                            <div class="flex items-center gap-1">${identDisplay}</div>
                            <span class="text-orange-700 dark:text-orange-300 bg-orange-50 dark:bg-orange-500/15 border border-orange-200 dark:border-orange-500/30 px-2 py-0.5 rounded text-[11px] font-medium">${item.customer_name}</span>
                        `;
                        div.addEventListener('click', () => {
                            let identVal = item.customer_identifier;
                            if (isSpp && identVal.startsWith('98844565')) {
                                identVal = identVal.substring(8);
                            }
                            document.getElementById('customer_identifier').value = identVal;
                            document.getElementById('customer_name').value = item.customer_name;
                            document.getElementById('is_default').value = '1';
                            document.getElementById('defaultBadge').classList.remove('hidden');
                            closeSuggestionBox(identifierContainer);
                            closeSuggestionBox(nameContainer);
                            updateSubmitButtonState();
                        });
                        container.appendChild(div);
                    });
                    suggestionActiveIndex.set(container, -1);
                    container.classList.remove('hidden');
                })
                .catch(() => {
                    container.innerHTML = '';
                    closeSuggestionBox(container);
                });
        }, 200);
    }

    bindSuggestionKeyboard(identInput, document.getElementById('identifierSuggestions'));
    bindSuggestionKeyboard(nameInput, document.getElementById('nameSuggestions'));

    identInput.addEventListener('input', (e) => {
        const selectedOption = typeSelect ? typeSelect.options[typeSelect.selectedIndex] : null;
        const isSpp = checkIsSpp(selectedOption);

        if (isSpp && identInput.value.startsWith('98844565')) {
            identInput.value = identInput.value.substring(8);
        }

        document.getElementById('is_default').value = '';
        document.getElementById('defaultBadge').classList.add('hidden');
        updateSubmitButtonState();
        fetchSuggestions(e.target.value, 'identifier');
    });

    nameInput.addEventListener('input', (e) => {
        document.getElementById('is_default').value = '';
        document.getElementById('defaultBadge').classList.add('hidden');
        updateSubmitButtonState();
        fetchSuggestions(e.target.value, 'name');
    });

    // Tutup dropdown jika klik di luar
    document.addEventListener('click', (e) => {
        if (!e.target.closest('#customer_identifier') && !e.target.closest('#identifierSuggestions')) {
            closeSuggestionBox(document.getElementById('identifierSuggestions'));
        }
        if (!e.target.closest('#customer_name') && !e.target.closest('#nameSuggestions')) {
            closeSuggestionBox(document.getElementById('nameSuggestions'));
        }
    });

    // 4. Toggle Tampilan Jenis Transaksi (Materai vs SPP vs Reguler)
    function syncTransactionType() {
        const selectedOption = typeSelect.options[typeSelect.selectedIndex];
        const isMaterai = checkIsMaterai(selectedOption);
        const isSpp = checkIsSpp(selectedOption);

        const identHint = document.getElementById('identifierHint');
        const identTitle = document.getElementById('identifierTitle');
        const nameLabel = document.getElementById('nameLabel');
        const amountLabel = document.getElementById('amountLabel');
        const notesInput = document.getElementById('notes');

        if (isMaterai) {
            identWrapper.classList.add('hidden');
            typeWrapper.classList.add('md:col-span-2');
            identInput.removeAttribute('required');
            identInput.value = '';

            if (regularAmountWrapper) regularAmountWrapper.classList.add('hidden');
            if (materaiAmountWrapper) materaiAmountWrapper.classList.remove('hidden');

            amountInput.removeAttribute('required');
            if (stampQtyInput) stampQtyInput.setAttribute('required', 'required');

            const sppPrefixAddon = document.getElementById('sppPrefixAddon');
            if (sppPrefixAddon) {
                sppPrefixAddon.classList.add('hidden');
                sppPrefixAddon.classList.remove('inline-flex');
                sppPrefixAddon.style.display = 'none';
            }
        } else {
            identWrapper.classList.remove('hidden');
            typeWrapper.classList.remove('md:col-span-2');
            identInput.setAttribute('required', 'required');

            if (regularAmountWrapper) regularAmountWrapper.classList.remove('hidden');
            if (materaiAmountWrapper) materaiAmountWrapper.classList.add('hidden');

            amountInput.setAttribute('required', 'required');
            if (stampQtyInput) stampQtyInput.removeAttribute('required');

            if (adminFeeInput) {
                adminFeeInput.value = window.formatThousand(selectedOption.getAttribute('data-fee') ?? 0);
            }

            const sppPrefixAddon = document.getElementById('sppPrefixAddon');
            if (isSpp) {
                if (sppPrefixAddon) {
                    sppPrefixAddon.classList.remove('hidden');
                    sppPrefixAddon.classList.add('inline-flex');
                    sppPrefixAddon.style.display = 'inline-flex';
                }
                identInput.classList.remove('rounded-lg');
                identInput.classList.add('rounded-r-lg', 'font-mono');
                if (identTitle) identTitle.textContent = 'Identitas Siswa (NIS/NISN)';
                if (identHint) identHint.textContent = '(Nomor VA: 98844565 + NIS)';
                identInput.placeholder = 'Ketik NIS siswa (contoh: 12511177)...';
                if (nameLabel) nameLabel.textContent = 'Nama Siswa';
                nameInput.placeholder = 'Nama siswa otomatis terisi atau ketik manual...';
                if (amountLabel) amountLabel.textContent = 'Nominal SPP (Rp)';
                if (notesInput && (!notesInput.value || notesInput.value === '')) {
                    notesInput.placeholder = 'Contoh: SPP Bulan Oktober / Kelas XI RPL 1';
                }
                if (identInput.value.startsWith('98844565')) {
                    identInput.value = identInput.value.substring(8);
                }
            } else {
                if (sppPrefixAddon) {
                    sppPrefixAddon.classList.add('hidden');
                    sppPrefixAddon.classList.remove('inline-flex');
                    sppPrefixAddon.style.display = 'none';
                }
                identInput.classList.add('rounded-lg');
                identInput.classList.remove('rounded-r-lg', 'font-mono');
                if (identTitle) identTitle.textContent = 'Identitas Customer';
                if (identHint) identHint.textContent = '(No. Rek / No. HP / IDPEL)';
                identInput.placeholder = 'Ketik nomor / cari identitas...';
                if (nameLabel) nameLabel.textContent = 'Nama Customer';
                nameInput.placeholder = 'Nama otomatis terisi atau ketik manual...';
                if (amountLabel) amountLabel.textContent = 'Nominal Uang (Rp)';
                if (notesInput && (!notesInput.value || notesInput.value === '')) {
                    notesInput.placeholder = 'Contoh: Transaksi reguler / transfer via kartu BNI';
                }
            }
        }

        document.getElementById('is_default').value = '';
        document.getElementById('defaultBadge').classList.add('hidden');
        closeSuggestionBox(document.getElementById('identifierSuggestions'));
        closeSuggestionBox(document.getElementById('nameSuggestions'));

        updateTotal();
    }

    typeSelect.addEventListener('change', syncTransactionType);
    syncTransactionType();

    // 4b. Combobox Jenis Transaksi (Dropdown + Ketik Manual)
    (function initTransactionTypeCombobox() {
        const searchInput = document.getElementById('transaction_type_search');
        const toggleBtn = document.getElementById('transaction_type_toggle');
        const chevronIcon = document.getElementById('transaction_type_chevron');
        const dropdown = document.getElementById('transaction_type_dropdown');
        if (!typeSelect || !searchInput || !dropdown) return;

        const allOptions = Array.from(typeSelect.options).map((opt) => ({
            value: opt.value,
            name: opt.textContent.trim(),
        }));

        let isOpen = false;
        let activeIndex = -1;
        let visibleOptions = [];
        let justFocused = false;

        function getSelectedOptionData() {
            const opt = typeSelect.options[typeSelect.selectedIndex];
            return opt ? { value: opt.value, name: opt.textContent.trim() } : null;
        }

        function syncInputToSelected() {
            const selected = getSelectedOptionData();
            searchInput.value = selected ? selected.name : '';
        }

        function setActiveIndex(nextIndex) {
            activeIndex = nextIndex;
            const items = dropdown.querySelectorAll('[data-combobox-item]');
            items.forEach((el, idx) => {
                const isActive = idx === activeIndex;
                el.classList.toggle('bg-orange-50', isActive);
                el.classList.toggle('dark:bg-orange-500/15', isActive);
                el.classList.toggle('text-orange-700', isActive);
                el.classList.toggle('dark:text-orange-300', isActive);
                el.setAttribute('aria-selected', isActive ? 'true' : 'false');
                if (isActive) {
                    el.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function renderDropdown(filterText) {
            const query = (filterText || '').trim().toLowerCase();
            visibleOptions = query
                ? allOptions.filter((item) => item.name.toLowerCase().includes(query))
                : allOptions.slice();

            dropdown.innerHTML = '';

            if (visibleOptions.length === 0) {
                activeIndex = -1;
                const empty = document.createElement('div');
                empty.className = 'px-3 py-2.5 text-sm text-stone-400 dark:text-stone-500 italic';
                empty.textContent = 'Layanan tidak ditemukan';
                dropdown.appendChild(empty);
                return;
            }

            const currentVal = typeSelect.value;
            let initialActive = query ? 0 : visibleOptions.findIndex((item) => item.value === currentVal);
            if (initialActive < 0) initialActive = 0;

            visibleOptions.forEach((item, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('role', 'option');
                btn.setAttribute('data-combobox-item', item.value);
                const isSelected = item.value === currentVal;
                btn.className = 'w-full text-left px-3 py-2 text-sm text-[#111111] dark:text-[#F8EEE8] hover:bg-orange-50 dark:hover:bg-orange-500/15 flex items-center justify-between transition-colors cursor-pointer';
                btn.textContent = item.name;

                if (isSelected) {
                    const check = document.createElement('span');
                    check.className = 'text-xs font-semibold text-editorial-orange dark:text-orange-400 ml-2';
                    check.textContent = '✓';
                    btn.appendChild(check);
                }

                btn.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    selectOption(item.value);
                });

                dropdown.appendChild(btn);
            });

            setActiveIndex(initialActive);
        }

        function openDropdown(shouldFilter) {
            isOpen = true;
            dropdown.classList.remove('hidden');
            searchInput.setAttribute('aria-expanded', 'true');
            if (chevronIcon) chevronIcon.classList.add('rotate-180');
            renderDropdown(shouldFilter ? searchInput.value : '');
        }

        function closeDropdown(revertIfInvalid) {
            isOpen = false;
            dropdown.classList.add('hidden');
            searchInput.setAttribute('aria-expanded', 'false');
            if (chevronIcon) chevronIcon.classList.remove('rotate-180');
            activeIndex = -1;
            if (revertIfInvalid) {
                syncInputToSelected();
            }
        }

        function selectOption(value) {
            const changed = typeSelect.value !== value;
            typeSelect.value = value;
            syncInputToSelected();
            closeDropdown(false);
            if (changed) {
                typeSelect.dispatchEvent(new Event('change'));
            }
        }

        searchInput.addEventListener('focus', () => {
            justFocused = true;
            searchInput.select();
            openDropdown(false);
        });

        searchInput.addEventListener('mouseup', (e) => {
            if (justFocused) {
                e.preventDefault();
                justFocused = false;
            }
        });

        searchInput.addEventListener('click', () => {
            if (!isOpen) {
                openDropdown(false);
            }
        });

        searchInput.addEventListener('input', () => {
            justFocused = false;
            const hasQuery = searchInput.value.trim().length > 0;
            openDropdown(hasQuery);
        });

        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen) {
                    openDropdown(false);
                } else if (visibleOptions.length > 0) {
                    setActiveIndex((activeIndex + 1) % visibleOptions.length);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen) {
                    openDropdown(false);
                } else if (visibleOptions.length > 0) {
                    setActiveIndex((activeIndex - 1 + visibleOptions.length) % visibleOptions.length);
                }
            } else if (e.key === 'Enter') {
                if (isOpen) {
                    e.preventDefault();
                    if (activeIndex >= 0 && visibleOptions[activeIndex]) {
                        selectOption(visibleOptions[activeIndex].value);
                    }
                }
            } else if (e.key === 'Escape') {
                if (isOpen) {
                    e.preventDefault();
                    closeDropdown(true);
                }
            } else if (e.key === 'Tab') {
                closeDropdown(true);
            }
        });

        searchInput.addEventListener('blur', () => {
            closeDropdown(true);
        });

        if (toggleBtn) {
            toggleBtn.addEventListener('mousedown', (e) => {
                e.preventDefault();
            });
            toggleBtn.addEventListener('click', () => {
                if (isOpen) {
                    closeDropdown(true);
                } else {
                    searchInput.focus();
                }
            });
        }

        typeSelect.addEventListener('change', syncInputToSelected);
        syncInputToSelected();
    })();

    // 5. Validasi Form & Verifikasi Identitas Default
    const checkDefaultUrl = "{{ route('kasir.customers.check-default') }}";
    let isSubmitting = false;

    async function validateTransaction(event) {
        if (isSubmitting) {
            return true;
        }

        const isEodVerified = {{ ($isTodayEodVerified ?? false) ? 'true' : 'false' }};
        if (isEodVerified) {
            alert('Loket hari ini sudah ditutup dan diverifikasi Guru. Transaksi baru tidak dapat diproses.');
            event.preventDefault();
            return false;
        }

        const hasOpening = {{ $hasOpeningBalance ? 'true' : 'false' }};
        if (!hasOpening) {
            alert('Loket kasir belum dibuka untuk hari ini! Silakan masukkan saldo awal terlebih dahulu.');
            openOpeningBalanceModal();
            event.preventDefault();
            return false;
        }

        const hasAttendance = {{ $hasAttendance ? 'true' : 'false' }};
        const isTodayEodVerified = {{ ($isTodayEodVerified ?? false) ? 'true' : 'false' }};
        const isCashierQuotaFull = {{ ($isCashierQuotaFull ?? false) ? 'true' : 'false' }};
        if (!hasAttendance) {
            if (isTodayEodVerified) {
                alert('Loket kasir sudah terkunci karena laporan EOD hari ini telah diverifikasi.');
            } else if (isCashierQuotaFull) {
                alert('Kuota kasir yang sedang bertugas saat ini sudah penuh. Tunggu kasir lain presensi pulang.');
            } else {
                alert('Anda belum mengisi presensi shift hari ini! Silakan catat presensi terlebih dahulu.');
                openAttendanceModal();
            }
            event.preventDefault();
            return false;
        }

        const hasCheckedOut = {{ ($hasCheckedOut ?? false) ? 'true' : 'false' }};
        if (hasCheckedOut) {
            alert('Anda sudah mencatat presensi pulang hari ini. Input transaksi telah dikunci.');
            event.preventDefault();
            return false;
        }

        const selectedOption = typeSelect.options[typeSelect.selectedIndex];
        const isMaterai = checkIsMaterai(selectedOption);
        const isSpp = checkIsSpp(selectedOption);
        const validationError = getTransactionValidationError();

        if (validationError) {
            alert(validationError);
            event.preventDefault();
            return false;
        }

        if (isMaterai) {
            updateTotal();
            isSubmitting = true;
            return true;
        }

        const defaultVal = document.getElementById('is_default').value;
        if (defaultVal !== '') {
            return true;
        }

        event.preventDefault();

        const typeId = typeSelect.value;
        const ident = identInput.value.trim();
        const name = document.getElementById('customer_name').value.trim();

        if (!typeId || !ident || !name) {
            submitTransactionForm();
            return;
        }

        const fullIdent = (isSpp && !ident.startsWith('98844565')) ? ('98844565' + ident) : ident;

        try {
            const res = await fetch(`${checkDefaultUrl}?transaction_type_id=${typeId}&customer_name=${encodeURIComponent(name)}&customer_identifier=${encodeURIComponent(fullIdent)}`);
            const data = await res.json();

            if (data.requires_verification) {
                document.getElementById('modalCustomerName').textContent = name;
                document.getElementById('modalCustomerIdent').textContent = fullIdent;
                document.getElementById('defaultVerificationModal').classList.remove('hidden');
            } else {
                document.getElementById('is_default').value = data.is_current_default ? '1' : '0';
                submitTransactionForm();
            }
        } catch (err) {
            document.getElementById('is_default').value = '0';
            submitTransactionForm();
        }
        return false;
    }

    function submitTransactionForm() {
        const form = document.getElementById('transactionForm');
        window.sanitizeThousandInputs(form);
        isSubmitting = true;
        form.submit();
    }

    // Helper fungsi untuk modal pembukaan loket & saldo awal
    window.openOpeningBalanceModal = function() {
        const modal = document.getElementById('openingBalanceModal');
        if (modal) {
            modal.classList.remove('hidden');
            const input = document.getElementById('opening_bni_balance');
            if (input) setTimeout(() => input.focus(), 100);
        }
    };

    window.closeOpeningBalanceModal = function() {
        const modal = document.getElementById('openingBalanceModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    };

    @if(! $hasOpeningBalance && ($hasActiveShift ?? false))
    document.addEventListener('DOMContentLoaded', function() {
        openOpeningBalanceModal();
    });
    @elseif(! $hasAttendance && ! ($isCashierQuotaFull ?? false) && ! ($isTodayEodVerified ?? false))
    document.addEventListener('DOMContentLoaded', function() {
        openAttendanceModal();
    });
    @endif

    window.openAttendanceModal = function() {
        const modal = document.getElementById('attendanceModal');
        if (modal) {
            modal.classList.remove('hidden');
            const input = document.getElementById('attendance_student_note');
            if (input) setTimeout(() => input.focus(), 100);
        }
    };

    window.closeAttendanceModal = function() {
        const modal = document.getElementById('attendanceModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    };

    window.openCheckoutModal = function() {
        const modal = document.getElementById('checkoutModal');
        if (modal) {
            updateLiveClocks();
            modal.classList.remove('hidden');
        }
    };

    window.closeCheckoutModal = function() {
        const modal = document.getElementById('checkoutModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    };

    const serverNowMs = {{ now()->getTimestampMs() }};
    const clockOffsetMs = serverNowMs - Date.now();
    const checkInMs = {{ $todayAttendance?->checked_in_at?->getTimestampMs() ?? 'null' }};
    const appTimeZone = @json(config('app.timezone', 'Asia/Jakarta'));

    function updateLiveClocks() {
        const currentMs = Date.now() + clockOffsetMs;
        const formattedTime = new Intl.DateTimeFormat('en-GB', {
            timeZone: appTimeZone,
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        }).format(new Date(currentMs));

        document.querySelectorAll('[data-live-clock="time"]').forEach(function(el) {
            el.textContent = formattedTime;
        });

        const durationEl = document.getElementById('checkoutDurationPreview');
        if (durationEl && checkInMs !== null && currentMs >= checkInMs) {
            const totalMinutes = Math.floor((currentMs - checkInMs) / 60000);
            const hours = Math.floor(totalMinutes / 60);
            const minutes = totalMinutes % 60;
            durationEl.textContent = hours > 0 ? `${hours}j ${minutes}m` : `${minutes}m`;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (document.querySelector('[data-live-clock="time"]')) {
            updateLiveClocks();
            setInterval(updateLiveClocks, 1000);
        }

        const openingModal = document.getElementById('openingBalanceModal');
        if (openingModal) {
            openingModal.addEventListener('click', function(e) {
                if (e.target === openingModal) {
                    closeOpeningBalanceModal();
                }
            });
        }

        const attendanceModal = document.getElementById('attendanceModal');
        if (attendanceModal) {
            attendanceModal.addEventListener('click', function(e) {
                if (e.target === attendanceModal) {
                    closeAttendanceModal();
                }
            });
        }

        const checkoutModal = document.getElementById('checkoutModal');
        if (checkoutModal) {
            checkoutModal.addEventListener('click', function(e) {
                if (e.target === checkoutModal) {
                    closeCheckoutModal();
                }
            });
        }

        const mutationModal = document.getElementById('mutationModal');
        if (mutationModal) {
            mutationModal.addEventListener('click', function(e) {
                if (e.target === mutationModal) {
                    closeMutationModal();
                }
            });
        }
    });

    window.openMutationModal = function() {
        const modal = document.getElementById('mutationModal');
        if (modal) {
            modal.classList.remove('hidden');
            const input = document.getElementById('mutation_amount');
            if (input) setTimeout(() => input.focus(), 100);
        }
    };

    window.closeMutationModal = function() {
        const modal = document.getElementById('mutationModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    };

    // Helper fungsi untuk submit modal verifikasi
    window.submitWithDefault = function(val) {
        document.getElementById('is_default').value = val;
        document.getElementById('defaultVerificationModal').classList.add('hidden');
        submitTransactionForm();
    };

    window.closeDefaultModal = function() {
        document.getElementById('defaultVerificationModal').classList.add('hidden');
        document.getElementById('is_default').value = '';
        isSubmitting = false;
    };
</script>
@endsection
