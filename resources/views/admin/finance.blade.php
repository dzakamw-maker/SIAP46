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
            <label for="financeStartDate" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Dari Tanggal</label>
            <input type="date" id="financeStartDate" name="start_date" value="{{ $startDate ?? '' }}"
                class="py-2 px-3 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal shadow-sm">
        </div>
        <div>
            <label for="financeEndDate" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Sampai Tanggal</label>
            <input type="date" id="financeEndDate" name="end_date" value="{{ $endDate ?? '' }}"
                class="py-2 px-3 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal shadow-sm">
        </div>
        <button type="submit" class="px-4 py-2 bg-bni-teal hover:bg-bni-teal-dark text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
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
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm p-5 border border-ws-border dark:border-ws-dark-border">
        <p class="text-xs font-medium text-stone-500 dark:text-stone-400 mb-1">Total Laba Bersih ({{ $periodLabel }})</p>
        <h3 class="font-display text-3xl font-extrabold tracking-tight text-emerald-600 dark:text-emerald-400">
            Rp {{ number_format($summary['net_profit'], 0, ',', '.') }}
        </h3>
        <p class="text-[11px] text-stone-400 dark:text-stone-500 mt-1">Fee Agen + Margin Penjualan Materai</p>
    </div>

    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm p-5 border border-ws-border dark:border-ws-dark-border">
        <p class="text-xs font-medium text-stone-500 dark:text-stone-400 mb-1">Fee Agen (Pendapatan Jasa)</p>
        <h3 class="font-display text-3xl font-extrabold tracking-tight text-[#005e6a] dark:text-teal-400">
            Rp {{ number_format($summary['total_agent_fee'], 0, ',', '.') }}
        </h3>
        <p class="text-[11px] text-stone-400 dark:text-stone-500 mt-1">
            Tarif Admin: Rp {{ number_format($summary['total_admin_fee'], 0, ',', '.') }} • {{ number_format($summary['total_transactions'], 0, ',', '.') }} trx
        </p>
    </div>

    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm p-5 border border-ws-border dark:border-ws-dark-border">
        <p class="text-xs font-medium text-stone-500 dark:text-stone-400 mb-1">Margin Penjualan Materai</p>
        <h3 class="font-display text-3xl font-extrabold tracking-tight text-[#FF5400] dark:text-orange-400">
            Rp {{ number_format($summary['materai_profit'], 0, ',', '.') }}
        </h3>
        <p class="text-[11px] text-stone-400 dark:text-stone-500 mt-1">
            Terjual {{ $summary['materai_qty_sold'] }} pcs (Omzet Rp {{ number_format($summary['materai_revenue'], 0, ',', '.') }})
        </p>
    </div>

    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm p-5 border border-ws-border dark:border-ws-dark-border">
        <p class="text-xs font-medium text-stone-500 dark:text-stone-400 mb-1">Belanja Restock Materai</p>
        <h3 class="font-display text-3xl font-extrabold tracking-tight text-[#111111] dark:text-[#F8EEE8]">
            Rp {{ number_format($summary['restock_cost'], 0, ',', '.') }}
        </h3>
        <p class="text-[11px] text-stone-400 dark:text-stone-500 mt-1">
            {{ $summary['restock_qty'] }} pcs restock • HPP terjual Rp {{ number_format($summary['materai_cogs'], 0, ',', '.') }}
        </p>
    </div>
</div>

<!-- Rekap Pendapatan per Layanan -->
<div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden mb-6">
    <div class="px-6 py-4 border-b border-ws-border dark:border-ws-dark-border flex flex-wrap items-center justify-between gap-2">
        <div>
            <h3 class="font-semibold text-[#111111] dark:text-[#F8EEE8]">Rekap Pendapatan per Jenis Layanan</h3>
            <p class="text-xs text-stone-500 dark:text-stone-400">Periode: {{ $periodLabel }}</p>
        </div>
        <span class="text-xs px-2.5 py-1 rounded-full bg-teal-50 dark:bg-teal-500/15 text-teal-700 dark:text-teal-300 font-medium">
            {{ $breakdown->count() }} Jenis Layanan
        </span>
    </div>

    <div class="p-6 overflow-x-auto">
        <table id="financeBreakdownTable" class="w-full text-sm text-left">
            <thead class="text-xs text-stone-500 dark:text-stone-400 uppercase bg-ws-muted dark:bg-ws-dark-muted">
                <tr>
                    <th class="px-4 py-3 whitespace-nowrap rounded-l-lg">Layanan</th>
                    <th class="px-4 py-3 whitespace-nowrap">Kode</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Jml Trx</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Porsi</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Total Nominal</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Tarif Admin</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Fee Agen</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Total Pembayaran</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap rounded-r-lg">Estimasi Laba</th>
                </tr>
            </thead>
            <tbody></tbody>
            @if($breakdown->isNotEmpty())
                <tfoot class="bg-ws-muted dark:bg-ws-dark-muted font-bold text-[#111111] dark:text-[#F8EEE8]">
                    <tr>
                        <td colspan="2" class="px-4 py-3 whitespace-nowrap rounded-l-lg">TOTAL KESELURUHAN</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">{{ number_format($breakdownTotals['transactions_count'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">100.0%</td>
                        <td class="px-4 py-3 text-right font-mono whitespace-nowrap">Rp {{ number_format($breakdownTotals['total_amount'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono whitespace-nowrap">Rp {{ number_format($breakdownTotals['total_admin_fee'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono whitespace-nowrap text-teal-700 dark:text-teal-300">Rp {{ number_format($breakdownTotals['total_agent_fee'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono whitespace-nowrap">Rp {{ number_format($breakdownTotals['total_payment'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-mono whitespace-nowrap text-emerald-600 dark:text-emerald-400 rounded-r-lg">Rp {{ number_format($breakdownTotals['profit'], 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

<!-- Mutasi Modal Tengah Hari -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Tambah Mutasi Modal -->
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border p-6">
        <h3 class="font-semibold text-[#111111] dark:text-[#F8EEE8] mb-1">Catat Mutasi Modal</h3>
        <p class="text-xs text-stone-500 dark:text-stone-400 mb-4">Catat top-up rekening BNI atau perpindahan kas laci oleh Admin.</p>

        <form id="adminMutationForm" method="POST" action="{{ route('admin.mutations.store') }}" class="space-y-4">
            @csrf
            <div>
                <label for="mutation_date" class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Tanggal Mutasi</label>
                <input type="date" id="mutation_date" name="mutation_date" value="{{ old('mutation_date', today()->toDateString()) }}" required
                    class="w-full py-2 px-3 text-sm bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal">
            </div>

            <div>
                <div class="flex items-center gap-1.5 mb-1">
                    <label for="admin_mutation_type" class="block text-xs font-semibold text-stone-700 dark:text-stone-300">Jenis Mutasi</label>
                    <x-mutation-type-info :types="$mutationTypes" select-id="admin_mutation_type" accent="teal" />
                    <div id="adminMutationImpactBadges" class="ml-auto flex items-center gap-1"></div>
                </div>
                <select id="admin_mutation_type" name="type" required
                    class="w-full py-2 px-3 text-sm bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal">
                    @foreach($mutationTypes as $key => $meta)
                        <option value="{{ $key }}" data-bni-sign="{{ $meta['bni_sign'] }}" data-cash-sign="{{ $meta['cash_sign'] }}" data-requires-notes="{{ \App\Models\BalanceMutation::requiresNotes($key) ? '1' : '0' }}" {{ old('type') === $key ? 'selected' : '' }}>{{ $meta['label'] }} ({{ \App\Models\BalanceMutation::impactTag($key) }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="admin_mutation_amount" class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Nominal (Rp)</label>
                <input type="text" inputmode="numeric" data-thousand-format id="admin_mutation_amount" name="amount" value="{{ old('amount') }}" required placeholder="Contoh: 1.000.000"
                    class="w-full py-2 px-3 text-sm bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal font-mono">
            </div>

            <div>
                <label for="admin_mutation_notes" class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">
                    Catatan <span id="adminMutationNotesBadge" class="text-xs font-normal text-stone-500 dark:text-stone-400">(Opsional)</span>
                </label>
                <input type="text" id="admin_mutation_notes" name="notes" maxlength="255" value="{{ old('notes') }}" placeholder="Misal: Setoran kas siang ke Agen BNI"
                    class="w-full py-2 px-3 text-sm bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal">
            </div>

            <p id="adminMutationHint" class="text-xs font-medium text-amber-600 dark:text-amber-400 min-h-4"></p>

            <button type="submit" id="submitAdminMutationBtn" disabled class="w-full py-2.5 px-4 bg-bni-teal hover:bg-bni-teal-dark text-white text-sm font-semibold rounded-lg shadow-sm transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-teal-600">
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
    <div class="lg:col-span-2 bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
        <div class="px-6 py-4 border-b border-ws-border dark:border-ws-dark-border flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-semibold text-[#111111] dark:text-[#F8EEE8]">Riwayat Mutasi Modal ({{ $mutationSummary['count'] }} Catatan)</h3>
                <p class="text-xs text-stone-500 dark:text-stone-400">
                    Net BNI: <strong class="font-mono">{{ $mutationSummary['net_bni_delta'] >= 0 ? '+' : '' }}Rp {{ number_format($mutationSummary['net_bni_delta'], 0, ',', '.') }}</strong> •
                    Net Kas: <strong class="font-mono">{{ $mutationSummary['net_cash_delta'] >= 0 ? '+' : '' }}Rp {{ number_format($mutationSummary['net_cash_delta'], 0, ',', '.') }}</strong>
                </p>
            </div>
        </div>

        <div class="p-6 overflow-x-auto">
            <table id="financeMutationsTable" class="w-full text-sm text-left">
                <thead class="text-xs text-stone-500 dark:text-stone-400 uppercase bg-ws-muted dark:bg-ws-dark-muted">
                    <tr>
                        <th class="px-4 py-3 whitespace-nowrap rounded-l-lg">Tanggal</th>
                        <th class="px-4 py-3 whitespace-nowrap">Jenis Mutasi</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Dampak BNI</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Dampak Kas</th>
                        <th class="px-4 py-3 whitespace-nowrap">Petugas</th>
                        <th class="px-4 py-3 text-center whitespace-nowrap rounded-r-lg">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        window.initAdminDataTable('#financeBreakdownTable', {
            processing: true,
            serverSide: true,
            paging: false,
            searching: false,
            info: false,
            ordering: false,
            ajax: {
                url: '{{ route('admin.finance') }}',
                data: function (d) {
                    d.table = 'breakdown';
                    d.start_date = $('#financeStartDate').val();
                    d.end_date = $('#financeEndDate').val();
                }
            },
            columns: [
                { data: 'name', name: 'name', className: 'px-4 py-3 font-medium text-[#111111] dark:text-[#F8EEE8]' },
                { data: 'code', name: 'code', className: 'px-4 py-3 font-mono text-xs text-stone-500 dark:text-stone-400' },
                { data: 'formatted_count', name: 'transactions_count', className: 'px-4 py-3 text-right font-semibold text-[#111111] dark:text-[#F8EEE8] whitespace-nowrap' },
                { data: 'formatted_share', name: 'share_pct', className: 'px-4 py-3 text-right text-stone-500 dark:text-stone-400 whitespace-nowrap' },
                { data: 'formatted_amount', name: 'total_amount', className: 'px-4 py-3 text-right font-mono text-[#111111] dark:text-[#F8EEE8] whitespace-nowrap' },
                { data: 'formatted_admin_fee', name: 'total_admin_fee', className: 'px-4 py-3 text-right font-mono text-stone-700 dark:text-stone-300 whitespace-nowrap' },
                { data: 'formatted_agent_fee', name: 'total_agent_fee', className: 'px-4 py-3 text-right font-mono text-teal-700 dark:text-teal-300 whitespace-nowrap' },
                { data: 'formatted_payment', name: 'total_payment', className: 'px-4 py-3 text-right font-mono text-[#111111] dark:text-[#F8EEE8] whitespace-nowrap' },
                { data: 'formatted_profit', name: 'profit', className: 'px-4 py-3 text-right font-mono font-bold text-emerald-600 dark:text-emerald-400 whitespace-nowrap' }
            ],
            createdRow: function (row) {
                $(row).addClass('border-b dark:border-ws-dark-border hover:bg-ws-muted/60 dark:hover:bg-ws-dark-muted/60 transition-colors');
            }
        });

        window.initAdminDataTable('#financeMutationsTable', {
            processing: true,
            serverSide: true,
            searching: false,
            ordering: false,
            pageLength: 5,
            lengthMenu: [[5, 10, 25, 50], [5, 10, 25, 50]],
            ajax: {
                url: '{{ route('admin.finance') }}',
                data: function (d) {
                    d.table = 'mutations';
                    d.start_date = $('#financeStartDate').val();
                    d.end_date = $('#financeEndDate').val();
                }
            },
            columns: [
                { data: 'formatted_date', name: 'mutation_date', className: 'px-4 py-3 whitespace-nowrap text-stone-700 dark:text-stone-300' },
                { data: 'type_info', name: 'type', className: 'px-4 py-3' },
                { data: 'bni_delta_label', name: 'bni_delta', className: 'px-4 py-3 text-right font-mono font-medium whitespace-nowrap' },
                { data: 'cash_delta_label', name: 'cash_delta', className: 'px-4 py-3 text-right font-mono font-medium whitespace-nowrap' },
                { data: 'staff_name', name: 'staff_name', className: 'px-4 py-3 text-xs text-stone-600 dark:text-stone-300' },
                { data: 'action', name: 'action', className: 'px-4 py-3 text-center whitespace-nowrap' }
            ],
            createdRow: function (row) {
                $(row).addClass('border-b dark:border-ws-dark-border hover:bg-ws-muted/60 dark:hover:bg-ws-dark-muted/60 transition-colors');
            }
        });
    });
</script>
@endpush
