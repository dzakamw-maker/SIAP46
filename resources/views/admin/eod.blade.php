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

<div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm border border-gray-100 dark:border-zinc-800 overflow-hidden mb-6">
    <div class="p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
            <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-zinc-100">Pengaturan Harga Materai</h3>
                <p class="text-xs text-gray-500 dark:text-zinc-400 mt-0.5">Atur harga jual standar di loket kasir dan harga beli (modal) untuk valuasi aset EOD.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.settings.stamp-prices') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            @csrf
            <div>
                <label for="stamp_selling_price" class="block text-xs font-medium text-gray-700 dark:text-zinc-300 mb-1">Harga Jual Materai (Rp / pcs)</label>
                <input type="text" inputmode="numeric" data-thousand-format name="stamp_selling_price" id="stamp_selling_price" required value="{{ old('stamp_selling_price', $stampSellingPrice) }}" class="w-full text-sm rounded-lg bg-white dark:bg-zinc-950/60 border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5 border font-mono">
            </div>
            <div>
                <label for="stamp_cost_price" class="block text-xs font-medium text-gray-700 dark:text-zinc-300 mb-1">Harga Beli / Modal (Rp / pcs)</label>
                <input type="text" inputmode="numeric" data-thousand-format name="stamp_cost_price" id="stamp_cost_price" required value="{{ old('stamp_cost_price', $stampCostPrice) }}" class="w-full text-sm rounded-lg bg-white dark:bg-zinc-950/60 border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5 border font-mono">
            </div>
            <div>
                <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
                    Simpan Harga Materai
                </button>
            </div>
        </form>
    </div>
</div>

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
                            @if($recap->verified_by)
                                <span class="text-xs text-gray-400 dark:text-zinc-500 italic">Sudah Disetujui</span>
                            @elseif($recap->is_closed)
                                <button type="button" onclick='openVerifyModal(@json($recap->id), @json($recap->recap_date?->format("d/m/Y") ?? "-"), @json($recap->recordedBy->full_name ?? "Kasir"), @json((float) ($recap->bni_balance_remaining ?? 0)), @json((float) ($audit["system_bni_balance"] ?? 0)), @json($diffBni ?? 0), @json((float) ($recap->cash_amount ?? 0)), @json((float) ($audit["system_cash_amount"] ?? 0)), @json($diffCash ?? 0), @json((int) ($recap->stamp_remaining_value ?? 0)), @json((int) ($audit["system_stamp_count"] ?? 0)), @json($diffStamp ?? 0))' class="inline-flex items-center px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-medium rounded-lg transition-colors shadow-sm cursor-pointer">
                                    <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    Verifikasi
                                </button>
                            @else
                                <span class="text-xs text-gray-400 dark:text-zinc-500 italic">Belum Tutup Shift</span>
                            @endif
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
</script>
@endsection
