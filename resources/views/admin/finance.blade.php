@extends('layouts.admin')

@section('page_title', 'Laporan Keuangan & Mutasi Modal')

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

@if(session('error'))
<div class="mb-4 p-4 rounded-xl bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/25 text-red-700 dark:text-red-300 text-sm">
    {{ session('error') }}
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
    $hasActiveFilter = !empty($startDate) || !empty($endDate);
@endphp

<!-- Filter & Export -->
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <form id="financeFilterForm" method="GET" action="{{ route('admin.finance') }}" class="flex flex-wrap items-end gap-2">
        <div>
            <label for="financeStartDate" class="block text-[11px] font-medium text-gray-500 dark:text-zinc-400 mb-1">Dari Tanggal</label>
            <input type="date" id="financeStartDate" name="start_date" value="{{ $startDate ?? '' }}"
                class="py-2 px-3 text-sm bg-white dark:bg-zinc-900 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 shadow-sm">
        </div>
        <div>
            <label for="financeEndDate" class="block text-[11px] font-medium text-gray-500 dark:text-zinc-400 mb-1">Sampai Tanggal</label>
            <input type="date" id="financeEndDate" name="end_date" value="{{ $endDate ?? '' }}"
                class="py-2 px-3 text-sm bg-white dark:bg-zinc-900 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 shadow-sm">
        </div>
        <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
            Filter Periode
        </button>
        @if($hasActiveFilter)
            <a href="{{ route('admin.finance') }}" class="text-xs text-red-600 dark:text-red-400 hover:underline font-medium inline-flex items-center gap-1 px-2 py-2.5">
                Reset
            </a>
        @endif
    </form>

    <x-export-buttons
        form-id="financeFilterForm"
        :excel-url="route('admin.finance.export', ['format' => 'excel'] + request()->except('page'))"
        :pdf-url="route('admin.finance.export', ['format' => 'pdf'] + request()->except('page'))"
    />
</div>

<!-- KPI Ringkasan Keuangan -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-6">
    <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm p-5 border border-gray-100 dark:border-zinc-800">
        <p class="text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Total Laba Bersih ({{ $periodLabel }})</p>
        <h3 class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 font-mono">
            Rp {{ number_format($summary['net_profit'], 0, ',', '.') }}
        </h3>
        <p class="text-[11px] text-gray-400 dark:text-zinc-500 mt-1">Fee Agen + Margin Penjualan Materai</p>
    </div>

    <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm p-5 border border-gray-100 dark:border-zinc-800">
        <p class="text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Fee Agen (Pendapatan Jasa)</p>
        <h3 class="text-2xl font-bold text-teal-600 dark:text-teal-400 font-mono">
            Rp {{ number_format($summary['total_agent_fee'], 0, ',', '.') }}
        </h3>
        <p class="text-[11px] text-gray-400 dark:text-zinc-500 mt-1">
            Tarif Admin: Rp {{ number_format($summary['total_admin_fee'], 0, ',', '.') }} • {{ number_format($summary['total_transactions'], 0, ',', '.') }} trx
        </p>
    </div>

    <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm p-5 border border-gray-100 dark:border-zinc-800">
        <p class="text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Margin Penjualan Materai</p>
        <h3 class="text-2xl font-bold text-orange-600 dark:text-orange-400 font-mono">
            Rp {{ number_format($summary['materai_profit'], 0, ',', '.') }}
        </h3>
        <p class="text-[11px] text-gray-400 dark:text-zinc-500 mt-1">
            Terjual {{ $summary['materai_qty_sold'] }} pcs (Omzet Rp {{ number_format($summary['materai_revenue'], 0, ',', '.') }})
        </p>
    </div>

    <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm p-5 border border-gray-100 dark:border-zinc-800">
        <p class="text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Belanja Restock Materai</p>
        <h3 class="text-2xl font-bold text-gray-800 dark:text-zinc-100 font-mono">
            Rp {{ number_format($summary['restock_cost'], 0, ',', '.') }}
        </h3>
        <p class="text-[11px] text-gray-400 dark:text-zinc-500 mt-1">
            {{ $summary['restock_qty'] }} pcs restock • HPP terjual Rp {{ number_format($summary['materai_cogs'], 0, ',', '.') }}
        </p>
    </div>
</div>

<!-- Rekap Pendapatan per Layanan -->
<div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm border border-gray-100 dark:border-zinc-800 overflow-hidden mb-6">
    <div class="px-6 py-4 border-b border-gray-100 dark:border-zinc-800 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="font-semibold text-gray-800 dark:text-zinc-100">Rekap Pendapatan per Jenis Layanan</h3>
            <p class="text-xs text-gray-500 dark:text-zinc-400">Periode: {{ $periodLabel }}</p>
        </div>
        <span class="text-xs px-2.5 py-1 rounded-full bg-teal-50 dark:bg-teal-500/15 text-teal-700 dark:text-teal-300 font-medium">
            {{ $breakdown->count() }} Jenis Layanan
        </span>
    </div>

    <div class="p-6 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs text-gray-500 dark:text-zinc-400 uppercase bg-gray-50 dark:bg-zinc-800/70">
                <tr>
                    <th class="px-4 py-3 rounded-l-lg">Layanan</th>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3 text-right">Jml Trx</th>
                    <th class="px-4 py-3 text-right">Porsi</th>
                    <th class="px-4 py-3 text-right">Total Nominal</th>
                    <th class="px-4 py-3 text-right">Tarif Admin</th>
                    <th class="px-4 py-3 text-right">Fee Agen</th>
                    <th class="px-4 py-3 text-right">Total Pembayaran</th>
                    <th class="px-4 py-3 text-right rounded-r-lg">Estimasi Laba</th>
                </tr>
            </thead>
            <tbody>
                @forelse($breakdown as $item)
                    <tr class="border-b dark:border-zinc-800 hover:bg-gray-50 dark:hover:bg-zinc-800/50 transition-colors">
                        <td class="px-4 py-3 font-medium text-gray-800 dark:text-zinc-100">{{ $item['name'] }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-500 dark:text-zinc-400">{{ $item['code'] }}</td>
                        <td class="px-4 py-3 text-right font-semibold text-gray-800 dark:text-zinc-100">{{ number_format($item['transactions_count'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right text-gray-500 dark:text-zinc-400">{{ number_format($item['share_pct'], 1) }}%</td>
                        <td class="px-4 py-3 text-right font-mono text-gray-800 dark:text-zinc-100">Rp {{ number_format($item['total_amount'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono text-gray-700 dark:text-zinc-300">Rp {{ number_format($item['total_admin_fee'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono text-teal-700 dark:text-teal-300">Rp {{ number_format($item['total_agent_fee'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono text-gray-800 dark:text-zinc-100">Rp {{ number_format($item['total_payment'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400">Rp {{ number_format($item['profit'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-sm text-gray-400 dark:text-zinc-500">
                            Belum ada transaksi pada periode yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($breakdown->isNotEmpty())
                <tfoot class="bg-gray-50 dark:bg-zinc-800/70 font-bold text-gray-800 dark:text-zinc-100">
                    <tr>
                        <td colspan="2" class="px-4 py-3 rounded-l-lg">TOTAL KESELURUHAN</td>
                        <td class="px-4 py-3 text-right">{{ number_format($breakdownTotals['transactions_count'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right">100.0%</td>
                        <td class="px-4 py-3 text-right font-mono">Rp {{ number_format($breakdownTotals['total_amount'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono">Rp {{ number_format($breakdownTotals['total_admin_fee'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono text-teal-700 dark:text-teal-300">Rp {{ number_format($breakdownTotals['total_agent_fee'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono">Rp {{ number_format($breakdownTotals['total_payment'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono text-emerald-600 dark:text-emerald-400 rounded-r-lg">Rp {{ number_format($breakdownTotals['profit'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

<!-- Mutasi Modal Tengah Hari -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Tambah Mutasi Modal -->
    <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm border border-gray-100 dark:border-zinc-800 p-6">
        <h3 class="font-semibold text-gray-800 dark:text-zinc-100 mb-1">Catat Mutasi Modal</h3>
        <p class="text-xs text-gray-500 dark:text-zinc-400 mb-4">Catat top-up rekening BNI atau perpindahan kas laci oleh Admin.</p>

        <form id="adminMutationForm" method="POST" action="{{ route('admin.mutations.store') }}" class="space-y-4">
            @csrf
            <div>
                <label for="mutation_date" class="block text-xs font-semibold text-gray-700 dark:text-zinc-300 mb-1">Tanggal Mutasi</label>
                <input type="date" id="mutation_date" name="mutation_date" value="{{ old('mutation_date', today()->toDateString()) }}" required
                    class="w-full py-2 px-3 text-sm bg-gray-50 dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>

            <div>
                <div class="flex items-center gap-1.5 mb-1">
                    <label for="admin_mutation_type" class="block text-xs font-semibold text-gray-700 dark:text-zinc-300">Jenis Mutasi</label>
                    <x-mutation-type-info :types="$mutationTypes" select-id="admin_mutation_type" accent="teal" />
                    <div id="adminMutationImpactBadges" class="ml-auto flex items-center gap-1"></div>
                </div>
                <select id="admin_mutation_type" name="type" required
                    class="w-full py-2 px-3 text-sm bg-gray-50 dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
                    @foreach($mutationTypes as $key => $meta)
                        <option value="{{ $key }}" data-bni-sign="{{ $meta['bni_sign'] }}" data-cash-sign="{{ $meta['cash_sign'] }}" data-requires-notes="{{ \App\Models\BalanceMutation::requiresNotes($key) ? '1' : '0' }}" {{ old('type') === $key ? 'selected' : '' }}>{{ $meta['label'] }} ({{ \App\Models\BalanceMutation::impactTag($key) }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="admin_mutation_amount" class="block text-xs font-semibold text-gray-700 dark:text-zinc-300 mb-1">Nominal (Rp)</label>
                <input type="text" inputmode="numeric" data-thousand-format id="admin_mutation_amount" name="amount" value="{{ old('amount') }}" required placeholder="Contoh: 1.000.000"
                    class="w-full py-2 px-3 text-sm bg-gray-50 dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 font-mono">
            </div>

            <div>
                <label for="admin_mutation_notes" class="block text-xs font-semibold text-gray-700 dark:text-zinc-300 mb-1">
                    Catatan <span id="adminMutationNotesBadge" class="text-xs font-normal text-gray-500 dark:text-zinc-400">(Opsional)</span>
                </label>
                <input type="text" id="admin_mutation_notes" name="notes" maxlength="255" value="{{ old('notes') }}" placeholder="Misal: Setoran kas siang ke Agen BNI"
                    class="w-full py-2 px-3 text-sm bg-gray-50 dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>

            <p id="adminMutationHint" class="text-xs font-medium text-amber-600 dark:text-amber-400 min-h-4"></p>

            <button type="submit" id="submitAdminMutationBtn" disabled class="w-full py-2.5 px-4 bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-teal-600">
                Simpan Mutasi Modal
            </button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof window.initMutationFormGuard === 'function') {
                window.initMutationFormGuard({
                    formId: 'adminMutationForm',
                    dateInputId: 'mutation_date',
                    todayDate: @json($todayDate),
                    typeSelectId: 'admin_mutation_type',
                    amountInputId: 'admin_mutation_amount',
                    notesInputId: 'admin_mutation_notes',
                    notesBadgeId: 'adminMutationNotesBadge',
                    submitBtnId: 'submitAdminMutationBtn',
                    hintId: 'adminMutationHint',
                    impactBadgesId: 'adminMutationImpactBadges',
                    liveBniBalance: @json($todayBniBalance),
                    liveCashBalance: @json($todayCashBalance),
                });
            }
        });
    </script>

    <!-- Tabel Riwayat Mutasi Modal -->
    <div class="lg:col-span-2 bg-white dark:bg-zinc-900 rounded-xl shadow-sm border border-gray-100 dark:border-zinc-800 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-zinc-800 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-semibold text-gray-800 dark:text-zinc-100">Riwayat Mutasi Modal ({{ $mutationSummary['count'] }} Catatan)</h3>
                <p class="text-xs text-gray-500 dark:text-zinc-400">
                    Net BNI: <strong class="font-mono">{{ $mutationSummary['net_bni_delta'] >= 0 ? '+' : '' }}Rp {{ number_format($mutationSummary['net_bni_delta'], 0, ',', '.') }}</strong> •
                    Net Kas: <strong class="font-mono">{{ $mutationSummary['net_cash_delta'] >= 0 ? '+' : '' }}Rp {{ number_format($mutationSummary['net_cash_delta'], 0, ',', '.') }}</strong>
                </p>
            </div>
        </div>

        <div class="p-6 overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-gray-500 dark:text-zinc-400 uppercase bg-gray-50 dark:bg-zinc-800/70">
                    <tr>
                        <th class="px-4 py-3 rounded-l-lg">Tanggal</th>
                        <th class="px-4 py-3">Jenis Mutasi</th>
                        <th class="px-4 py-3 text-right">Dampak BNI</th>
                        <th class="px-4 py-3 text-right">Dampak Kas</th>
                        <th class="px-4 py-3">Petugas</th>
                        <th class="px-4 py-3 rounded-r-lg text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($mutations as $mut)
                        <tr class="border-b dark:border-zinc-800 hover:bg-gray-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <td class="px-4 py-3 whitespace-nowrap text-gray-700 dark:text-zinc-300">
                                {{ $mut->mutation_date?->format('d/m/Y') ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-medium text-gray-800 dark:text-zinc-100 block">{{ $mut->typeLabel() }}</span>
                                @if($mut->notes)
                                    <span class="text-xs text-gray-400 dark:text-zinc-500">{{ $mut->notes }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-medium {{ $mut->bni_delta > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($mut->bni_delta < 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-400 dark:text-zinc-500') }}">
                                {{ $mut->bni_delta > 0 ? '+' : '' }}Rp {{ number_format((float) $mut->bni_delta, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-medium {{ $mut->cash_delta > 0 ? 'text-emerald-600 dark:text-emerald-400' : ($mut->cash_delta < 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-400 dark:text-zinc-500') }}">
                                {{ $mut->cash_delta > 0 ? '+' : '' }}Rp {{ number_format((float) $mut->cash_delta, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600 dark:text-zinc-300">
                                {{ $mut->user?->full_name ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('admin.mutations.destroy', $mut->id) }}" onsubmit="return confirm('Hapus catatan mutasi modal ini? Saldo harian akan otomatis dihitung ulang.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-red-600 dark:text-red-400 hover:underline cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-400 dark:text-zinc-500">
                                Belum ada catatan mutasi modal pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="mt-4">
                {{ $mutations->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
