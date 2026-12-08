@extends('layouts.cashier')

@section('page_title', 'Rekap Harian (End of Day)')

@section('cashier_content')
<div class="max-w-3xl mx-auto">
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
            <span>Gagal mengirim laporan EOD:</span>
        </div>
        <ul class="list-disc list-inside space-y-1 text-xs text-red-600 dark:text-red-400 ml-7">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @if($recap && $recap->verified_by)
    <div class="mb-6 p-4 rounded-xl bg-ws-muted dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-slate-800 dark:text-stone-200 text-sm flex items-start gap-3 shadow-sm">
        <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
        </svg>
        <div>
            <span class="font-semibold block">Laporan EOD Hari Ini Terverifikasi &amp; Terkunci</span>
            <span class="text-xs text-slate-600 dark:text-stone-400">
                Disetujui oleh {{ $recap->verifiedBy?->full_name ?? 'Guru Pembimbing' }}. Data EOD dan transaksi hari ini sudah dikunci permanen dan tidak dapat diubah lagi.
            </span>
        </div>
    </div>
    @elseif($recap && $recap->is_closed && $recap->needs_eod_update)
    <div class="mb-6 p-4 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/25 text-amber-900 dark:text-amber-200 text-sm flex items-start gap-3 shadow-sm">
        <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <div>
            <div class="flex items-center gap-2">
                <span class="font-semibold block">Ada Transaksi / Perubahan Baru Setelah EOD Terakhir</span>
                <x-eod-update-info :summary="$pendingEodSummary ?? null" align="left" />
            </div>
            <span class="text-xs text-amber-700 dark:text-amber-300">
                Laporan EOD sebelumnya sudah dikirim oleh {{ $recap->recordedBy?->full_name ?? 'Kasir' }}, namun terdapat transaksi atau perubahan saldo baru hari ini. Silakan periksa kembali fisik uang/saldo dan klik <strong>Perbarui Laporan EOD</strong>.
            </span>
        </div>
    </div>
    @elseif($recap && $recap->is_closed)
    <div class="mb-6 p-4 rounded-xl bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/25 text-blue-800 dark:text-blue-200 text-sm flex items-start gap-3 shadow-sm">
        <svg class="w-5 h-5 text-blue-600 dark:text-blue-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <div>
            <span class="font-semibold block">Laporan EOD Hari Ini Sudah Terkirim</span>
            <span class="text-xs text-blue-600 dark:text-blue-300">
                Dikirim oleh {{ $recap->recordedBy?->full_name ?? 'Kasir' }} • Status: 
                <strong>Menunggu Verifikasi Guru</strong>.
                Tombol kirim dinonaktifkan untuk semua kasir dan akan aktif kembali otomatis jika ada transaksi baru, atau gunakan tombol <strong>Revisi Data</strong> untuk koreksi salah ketik.
            </span>
        </div>
    </div>
    @endif

    @php
        $isEodLocked = $recap && $recap->verified_by !== null;
        $isReadOnlyShift = ! ($hasActiveShift ?? false);
        $needsUpdate = ! $isEodLocked && ! $isReadOnlyShift && $recap && $recap->is_closed && $recap->needs_eod_update;
        $isWaitingNoChanges = ! $isEodLocked && ! $isReadOnlyShift && $recap && $recap->is_closed && ! $recap->needs_eod_update;
        $isFormDisabled = $isEodLocked || $isReadOnlyShift || $isWaitingNoChanges;
        $useSavedActualValues = $recap && $recap->is_closed && ! $recap->needs_eod_update;
    @endphp

    @if(! $isEodLocked && $isReadOnlyShift)
    <div class="mb-6 p-4 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/25 text-amber-900 dark:text-amber-200 text-sm flex items-start gap-3 shadow-sm">
        <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
        </svg>
        <div>
            <span class="font-semibold block">Mode Read-Only (Shift Tidak Aktif)</span>
            <span class="text-xs text-amber-700 dark:text-amber-300">Anda belum mencatat presensi masuk atau sudah presensi pulang hari ini, sehingga tidak dapat mengirim atau mengubah laporan EOD.</span>
        </div>
    </div>
    @endif

    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-ws-border dark:border-ws-dark-border bg-ws-muted dark:bg-ws-dark-muted flex items-center justify-between">
            <div>
                <h3 class="font-semibold text-[#111111] dark:text-[#F8EEE8] text-lg">Buat Laporan Rekap Harian</h3>
                <p class="text-sm text-stone-500 dark:text-stone-400">Form ini diisi oleh kasir pada akhir shift untuk rekonsiliasi uang fisik dan saldo BNI.</p>
            </div>
            @if($hasOpeningBalance)
                <span class="text-xs text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200 dark:border-emerald-500/30 px-3 py-1 rounded-full font-medium">
                    Loket Dibuka: Rp {{ number_format($recap->opening_bni_balance, 0, ',', '.') }}
                </span>
            @endif
        </div>
        <div class="p-6">
            <form action="{{ route('kasir.eod.store') }}" method="POST">
                @csrf
                <input type="hidden" name="is_revision" id="eod_is_revision" value="0">
                <div class="mb-4">
                    <label class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">Tanggal Rekap</label>
                    <input type="date" value="{{ date('Y-m-d') }}" readonly class="bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border text-gray-900 dark:text-stone-300 text-sm rounded-lg block w-full p-2.5 cursor-not-allowed">
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">Sisa Saldo BNI Sistem (Otomatis)</label>
                        <input type="text" readonly value="Rp {{ number_format($bniBalanceSystem, 0, ',', '.') }}" class="bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border text-gray-900 dark:text-stone-300 font-semibold text-sm rounded-lg block w-full p-2.5 cursor-not-allowed">
                        <span class="text-xs text-stone-400 dark:text-stone-500 mt-1 block">Hasil mutasi transaksi harian loket kasir</span>
                    </div>
                    <div>
                        <label for="actual_bni_balance" class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">Sisa Saldo BNI Aktual (Sesuai mutasi rekening) <span class="text-red-500">*</span></label>
                        <input type="text" inputmode="numeric" data-thousand-format name="actual_bni_balance" id="actual_bni_balance" required {{ $isFormDisabled ? 'disabled' : '' }} value="{{ old('actual_bni_balance', (int) round((float) ($useSavedActualValues ? ($recap->bni_balance_remaining ?? $bniBalanceSystem) : $bniBalanceSystem))) }}" class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 font-mono font-medium disabled:opacity-60 disabled:cursor-not-allowed" placeholder="Masukkan saldo akhir di m-banking">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">Estimasi Uang Tunai Sistem (Otomatis)</label>
                        <input type="text" readonly value="Rp {{ number_format($cashInSystem, 0, ',', '.') }}" class="bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border text-gray-900 dark:text-stone-300 font-semibold text-sm rounded-lg block w-full p-2.5 cursor-not-allowed">
                        <span class="text-xs text-stone-400 dark:text-stone-500 mt-1 block">Hasil mutasi kas harian di laci loket</span>
                    </div>
                    <div>
                        <label for="actual_cash_amount" class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">Total Uang Tunai Fisik (Rp) <span class="text-red-500">*</span></label>
                        <input type="text" inputmode="numeric" data-thousand-format name="actual_cash_amount" id="actual_cash_amount" required {{ $isFormDisabled ? 'disabled' : '' }} value="{{ old('actual_cash_amount', (int) round((float) ($useSavedActualValues ? ($recap->cash_amount ?? $cashInSystem) : $cashInSystem))) }}" class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 font-mono font-medium disabled:opacity-60 disabled:cursor-not-allowed" placeholder="Hitung total uang fisik di laci">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">Sisa Stok Materai Sistem (Otomatis)</label>
                        <input type="text" readonly value="{{ $stampsStock }} pcs" class="bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border text-gray-900 dark:text-stone-300 font-semibold text-sm rounded-lg block w-full p-2.5 cursor-not-allowed">
                        <span class="text-xs text-stone-400 dark:text-stone-500 mt-1 block">Valuasi modal @ Rp {{ number_format($stampCostPrice ?? 10000, 0, ',', '.') }}/pcs</span>
                    </div>
                    <div>
                        <label for="actual_stamp_count" class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">Sisa Materai Fisik (pcs) <span class="text-red-500">*</span></label>
                        <input type="text" inputmode="numeric" data-thousand-format name="actual_stamp_count" id="actual_stamp_count" required {{ $isFormDisabled ? 'disabled' : '' }} value="{{ old('actual_stamp_count', (int) round((float) ($useSavedActualValues ? ($recap->stamp_remaining_value ?? $stampsStock) : $stampsStock))) }}" class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 font-mono font-medium disabled:opacity-60 disabled:cursor-not-allowed" placeholder="Hitung jumlah lembar materai">
                    </div>
                </div>

                <div class="mb-6">
                    <label for="notes" class="block mb-2 text-sm font-medium text-stone-700 dark:text-stone-300">Catatan Khusus (Jika ada selisih atau kendala)</label>
                    <textarea name="notes" id="notes" {{ $isFormDisabled ? 'disabled' : '' }} class="bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 text-sm rounded-lg focus:ring-editorial-orange focus:border-editorial-orange block w-full p-2.5 disabled:opacity-60 disabled:cursor-not-allowed" rows="3" placeholder="Tuliskan catatan selisih kas fisik vs sistem atau kendala transaksi...">{{ old('notes', $recap?->notes) }}</textarea>
                </div>

                <div class="p-4 bg-yellow-50 dark:bg-amber-500/10 rounded-lg border border-yellow-200 dark:border-amber-500/25 mb-6 flex items-start">
                    <svg class="w-5 h-5 text-yellow-600 dark:text-amber-400 mr-2 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <p class="text-sm text-yellow-800 dark:text-amber-200">
                        Pastikan semua data yang diinput sudah sesuai dengan fisik sebenarnya. Data rekap harian yang di-submit akan diverifikasi oleh Guru Pembimbing.
                    </p>
                </div>

                <div class="flex justify-end gap-3">
                    <a href="{{ route('kasir.dashboard') }}" class="text-stone-600 dark:text-stone-200 bg-ws-muted dark:bg-ws-dark-muted hover:bg-stone-200/70 dark:hover:bg-[#352c27] border border-ws-border dark:border-ws-dark-border font-medium rounded-lg text-sm px-5 py-2.5 text-center transition-colors">
                        Kembali ke Dashboard
                    </a>
                    @if($isEodLocked)
                        <button type="button" disabled class="text-slate-400 dark:text-stone-500 bg-ws-muted dark:bg-ws-dark-muted font-medium rounded-lg text-sm px-5 py-2.5 text-center cursor-not-allowed">
                            Terkunci (Sudah Diverifikasi)
                        </button>
                    @elseif($isReadOnlyShift)
                        <button type="button" disabled class="text-slate-400 dark:text-stone-500 bg-ws-muted dark:bg-ws-dark-muted font-medium rounded-lg text-sm px-5 py-2.5 text-center cursor-not-allowed">
                            Mode Read-Only
                        </button>
                    @elseif($isWaitingNoChanges)
                        <button type="button" id="eodRevisionBtn" onclick="enableEodRevision()" class="text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-500/10 hover:bg-amber-100 dark:hover:bg-amber-500/20 border border-amber-300 dark:border-amber-500/30 font-medium rounded-lg text-sm px-4 py-2.5 text-center transition-colors cursor-pointer">
                            Revisi Data
                        </button>
                        <button type="submit" id="eodSubmitBtn" disabled class="text-slate-400 dark:text-stone-500 bg-ws-muted dark:bg-ws-dark-muted font-medium rounded-lg text-sm px-5 py-2.5 text-center cursor-not-allowed">
                            Laporan EOD Sudah Terkirim
                        </button>
                    @else
                        <button type="submit" class="text-white bg-editorial-orange hover:bg-editorial-orange-dark focus:ring-4 focus:outline-none focus:ring-orange-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center shadow-sm cursor-pointer">
                            {{ $needsUpdate ? 'Perbarui Laporan EOD' : 'Kirim Laporan EOD' }}
                        </button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

@if($isWaitingNoChanges)
<script>
    function enableEodRevision() {
        const fieldIds = ['actual_bni_balance', 'actual_cash_amount', 'actual_stamp_count', 'notes'];
        fieldIds.forEach((id) => {
            const el = document.getElementById(id);
            if (el) {
                el.disabled = false;
            }
        });

        const revInput = document.getElementById('eod_is_revision');
        if (revInput) {
            revInput.value = '1';
        }

        const revBtn = document.getElementById('eodRevisionBtn');
        if (revBtn) {
            revBtn.classList.add('hidden');
        }

        const submitBtn = document.getElementById('eodSubmitBtn');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.className = 'text-white bg-editorial-orange hover:bg-editorial-orange-dark focus:ring-4 focus:outline-none focus:ring-orange-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center shadow-sm cursor-pointer';
            submitBtn.textContent = 'Simpan Revisi EOD';
        }

        document.getElementById('actual_bni_balance')?.focus();
    }
</script>
@endif
@endsection
