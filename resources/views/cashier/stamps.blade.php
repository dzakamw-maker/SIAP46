@extends('layouts.cashier')

@section('page_title', 'Restock Materai')

@section('cashier_content')
@if(session('success'))
<div class="mb-6 p-4 rounded-xl bg-green-50 dark:bg-emerald-500/10 border border-green-200 dark:border-emerald-500/25 text-green-700 dark:text-emerald-300 text-sm flex items-center justify-between shadow-sm">
    <div class="flex items-center">
        <svg class="w-5 h-5 mr-3 text-green-500 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
        </svg>
        <span class="font-medium">{{ session('success') }}</span>
    </div>
</div>
@endif

@if($errors->any())
<div class="mb-6 p-4 rounded-xl bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/25 text-red-700 dark:text-red-300 text-sm shadow-sm">
    <div class="flex items-center mb-1 font-medium">
        <svg class="w-5 h-5 mr-2 text-red-500 dark:text-red-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <span>Gagal menyimpan restock materai:</span>
    </div>
    <ul class="list-disc list-inside space-y-1 text-xs text-red-600 dark:text-red-400 ml-7">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

@php
    $isTodayEodLocked = $isTodayEodVerified ?? false;
    $isStampFormDisabled = ! ($hasActiveShift ?? false) || $isTodayEodLocked;
@endphp

@if($isTodayEodLocked)
<div class="mb-6 p-4 rounded-xl bg-ws-muted dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-slate-800 dark:text-stone-200 text-sm flex items-start gap-3 shadow-sm">
    <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
    </svg>
    <div>
        <span class="font-semibold block">Laporan EOD Hari Ini Terverifikasi &amp; Terkunci</span>
        <span class="text-xs text-slate-600 dark:text-stone-400">EOD hari ini sudah diverifikasi oleh Guru Pembimbing sehingga restock materai untuk hari ini tidak dapat ditambahkan lagi.</span>
    </div>
</div>
@elseif(! ($hasActiveShift ?? false))
<div class="mb-6 p-4 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/25 text-amber-900 dark:text-amber-200 text-sm flex items-start gap-3 shadow-sm">
    <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
    </svg>
    <div>
        <span class="font-semibold block">Mode Read-Only (Shift Tidak Aktif)</span>
        <span class="text-xs text-amber-700 dark:text-amber-300">Anda belum mencatat presensi masuk atau sudah presensi pulang hari ini, sehingga tidak dapat menambah restock materai.</span>
    </div>
</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Form Restock Materai -->
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
        <div class="px-6 py-4 border-b border-ws-border dark:border-ws-dark-border bg-ws-muted dark:bg-ws-dark-muted">
            <h3 class="font-semibold text-[#111111] dark:text-[#F8EEE8] text-lg">Catat Restock Materai Baru</h3>
        </div>
        <div class="p-6">
            <form action="{{ route('kasir.stamps.store') }}" method="POST">
                @csrf
                <div class="mb-4">
                    <label for="record_date" class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">Tanggal <span class="text-red-500">*</span></label>
                    <input type="date" id="record_date" name="record_date" value="{{ old('record_date', date('Y-m-d')) }}" required {{ $isStampFormDisabled ? 'disabled' : '' }} class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 disabled:opacity-60 disabled:cursor-not-allowed">
                </div>
                <div class="mb-4">
                    <label for="quantity_purchased" class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">Jumlah Materai Ditambahkan (pcs) <span class="text-red-500">*</span></label>
                    <input type="text" inputmode="numeric" data-thousand-format id="quantity_purchased" name="quantity_purchased" value="{{ old('quantity_purchased') }}" required {{ $isStampFormDisabled ? 'disabled' : '' }} class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 disabled:opacity-60 disabled:cursor-not-allowed" placeholder="Contoh: 50">
                </div>
                <div class="mb-4">
                    <label for="amount" class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">Total Harga Beli (Rp)</label>
                    <input type="text" inputmode="numeric" data-thousand-format id="amount" name="amount" value="{{ old('amount') }}" {{ $isStampFormDisabled ? 'disabled' : '' }} class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 disabled:opacity-60 disabled:cursor-not-allowed" placeholder="Contoh: 500.000">
                    <span class="text-xs text-stone-400 dark:text-stone-500 mt-1 block">Acuan harga modal saat ini: Rp {{ number_format($stampCostPrice ?? 10000, 0, ',', '.') }} / pcs</span>
                </div>
                <div class="mb-6">
                    <label for="notes" class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">Catatan Tambahan (Opsional)</label>
                    <textarea id="notes" name="notes" {{ $isStampFormDisabled ? 'disabled' : '' }} class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 disabled:opacity-60 disabled:cursor-not-allowed" rows="2" placeholder="Contoh: Pembelian materai di Kantor Pos">{{ old('notes') }}</textarea>
                </div>
                <div class="flex justify-end">
                    @if(! $isStampFormDisabled)
                        <button type="submit" class="text-white bg-editorial-orange hover:bg-editorial-orange-dark focus:ring-4 focus:outline-none focus:ring-orange-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center cursor-pointer transition-colors">Simpan Restock</button>
                    @else
                        <button type="button" disabled class="text-slate-400 dark:text-stone-500 bg-ws-muted dark:bg-ws-dark-muted font-medium rounded-lg text-sm px-5 py-2.5 text-center cursor-not-allowed">{{ $isTodayEodLocked ? 'EOD Terverifikasi' : 'Mode Read-Only' }}</button>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Info Stok Materai -->
    <div class="space-y-6">
        <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border p-6">
            <h3 class="text-sm font-medium text-stone-500 dark:text-stone-400 mb-1">Informasi Stok Materai</h3>
            <div class="flex justify-between items-end mb-4">
                <p class="font-display text-4xl font-extrabold tracking-tight text-[#111111] dark:text-[#F8EEE8]">{{ $stampsStock }} <span class="text-lg font-sans font-normal text-stone-500 dark:text-stone-400">pcs</span></p>
            </div>
        </div>

        <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
            <div class="px-5 py-3 border-b border-ws-border dark:border-ws-dark-border bg-ws-muted dark:bg-ws-dark-muted flex items-center justify-between">
                <h3 class="font-semibold text-[#111111] dark:text-[#F8EEE8]">Riwayat Restock Terbaru</h3>
                <span class="text-xs text-stone-500 dark:text-stone-400 font-medium">{{ count($recentRestocks) }} Catatan</span>
            </div>
            <div class="divide-y divide-ws-border dark:divide-ws-dark-border max-h-96 overflow-y-auto">
                @forelse($recentRestocks as $record)
                    <div class="p-4 flex items-center justify-between hover:bg-ws-muted/60 dark:hover:bg-ws-dark-muted/60 transition-colors">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-100 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300">
                                    +{{ $record->quantity_purchased }} pcs
                                </span>
                                <span class="text-xs text-stone-500 dark:text-stone-400">
                                    {{ \Carbon\Carbon::parse($record->record_date)->translatedFormat('d M Y') }}
                                </span>
                            </div>
                            <p class="text-sm font-medium text-[#111111] dark:text-[#F8EEE8] mt-1">
                                {{ $record->notes ?: 'Restock Materai' }}
                            </p>
                            <p class="text-xs text-stone-500 dark:text-stone-400">
                                Oleh: {{ $record->cashier?->full_name ?? 'Petugas' }}
                            </p>
                        </div>
                        <div class="text-right">
                            @if($record->amount > 0)
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">
                                    Rp {{ number_format($record->amount, 0, ',', '.') }}
                                </p>
                            @endif
                            <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">
                                Sisa: <span class="font-medium text-stone-700 dark:text-stone-200">{{ $record->remaining_stock }} pcs</span>
                            </p>
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-center text-sm text-gray-500 dark:text-stone-500">Belum ada riwayat restock materai</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const qtyInput = document.getElementById('quantity_purchased');
        const amountInput = document.getElementById('amount');
        const unitCost = {{ (int) ($stampCostPrice ?? 10000) }};

        if (!qtyInput || !amountInput) return;

        let isManual = amountInput.value.trim() !== '';

        qtyInput.addEventListener('input', () => {
            if (isManual) return;
            const qty = window.parseThousand(qtyInput.value);
            amountInput.value = qty > 0 ? window.formatThousand(qty * unitCost) : '';
        });

        amountInput.addEventListener('input', () => {
            isManual = amountInput.value.trim() !== '';
        });
    });
</script>
@endsection
