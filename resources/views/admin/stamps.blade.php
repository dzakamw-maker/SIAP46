@extends('layouts.admin')

@section('page_title', 'Audit Stok & Mutasi Materai')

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
    $hasActiveFilter = !empty($startDate) || !empty($endDate) || ($movementType ?? 'all') !== 'all';
@endphp

<!-- Filter & Export -->
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <form id="stampsFilterForm" method="GET" action="{{ route('admin.stamps') }}" class="flex flex-wrap items-end gap-2">
        <div>
            <label for="stampsStartDate" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Dari Tanggal</label>
            <input type="date" id="stampsStartDate" name="start_date" value="{{ $startDate ?? '' }}"
                class="py-2 px-3 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal shadow-sm">
        </div>
        <div>
            <label for="stampsEndDate" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Sampai Tanggal</label>
            <input type="date" id="stampsEndDate" name="end_date" value="{{ $endDate ?? '' }}"
                class="py-2 px-3 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal shadow-sm">
        </div>
        <div>
            <label for="stampsMovementType" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Jenis Pergerakan</label>
            <select id="stampsMovementType" name="movement_type"
                class="py-2 pl-3 pr-8 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal text-stone-700 dark:text-stone-200 cursor-pointer">
                <option value="all" {{ ($movementType ?? 'all') === 'all' ? 'selected' : '' }}>Semua Mutasi</option>
                <option value="restock" {{ ($movementType ?? '') === 'restock' ? 'selected' : '' }}>Restock Masuk</option>
                <option value="sale" {{ ($movementType ?? '') === 'sale' ? 'selected' : '' }}>Penjualan Keluar</option>
                <option value="adjustment" {{ ($movementType ?? '') === 'adjustment' ? 'selected' : '' }}>Penyesuaian / Batal</option>
            </select>
        </div>
        <button type="submit" class="px-4 py-2 bg-bni-teal hover:bg-bni-teal-dark text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
            Filter
        </button>
        @if($hasActiveFilter)
            <a href="{{ route('admin.stamps') }}" class="text-xs text-red-600 dark:text-red-400 hover:underline font-medium inline-flex items-center gap-1 px-2 py-2.5">
                Reset
            </a>
        @endif
    </form>

    <x-export-buttons
        form-id="stampsFilterForm"
        :excel-url="route('admin.stamps.export', ['format' => 'excel'] + request()->except('page'))"
        :pdf-url="route('admin.stamps.export', ['format' => 'pdf'] + request()->except('page'))"
    />
</div>

<!-- KPI Materai -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-6">
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm p-5 border border-ws-border dark:border-ws-dark-border">
        <div class="flex items-center justify-between gap-2 mb-1">
            <p class="text-xs font-medium text-stone-500 dark:text-stone-400">Sisa Stok Saat Ini</p>
            @if($currentStock <= 0)
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-red-50 dark:bg-red-500/15 text-red-700 dark:text-red-300 font-medium">Habis</span>
            @elseif($currentStock <= 5)
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 font-medium">Menipis</span>
            @else
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-medium">Tersedia</span>
            @endif
        </div>
        <h3 class="font-display text-3xl font-extrabold tracking-tight text-[#111111] dark:text-[#F8EEE8]">{{ number_format($currentStock, 0, ',', '.') }} pcs</h3>
        <p class="text-[11px] text-stone-400 dark:text-stone-500 mt-1">
            Modal Rp {{ number_format($stampCostPrice, 0, ',', '.') }} • Jual Rp {{ number_format($stampSellingPrice, 0, ',', '.') }}
        </p>
    </div>

    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm p-5 border border-ws-border dark:border-ws-dark-border">
        <p class="text-xs font-medium text-stone-500 dark:text-stone-400 mb-1">Restock Masuk ({{ $periodLabel }})</p>
        <h3 class="font-display text-3xl font-extrabold tracking-tight text-[#005e6a] dark:text-teal-400">+{{ number_format($totalPurchased, 0, ',', '.') }} pcs</h3>
        <p class="text-[11px] text-stone-400 dark:text-stone-500 mt-1">Total Belanja: Rp {{ number_format($totalRestockCost, 0, ',', '.') }}</p>
    </div>

    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm p-5 border border-ws-border dark:border-ws-dark-border">
        <p class="text-xs font-medium text-stone-500 dark:text-stone-400 mb-1">Terjual Keluar ({{ $periodLabel }})</p>
        <h3 class="font-display text-3xl font-extrabold tracking-tight text-[#FF5400] dark:text-orange-400">-{{ number_format($totalSold, 0, ',', '.') }} pcs</h3>
        <p class="text-[11px] text-stone-400 dark:text-stone-500 mt-1">Total Omzet: Rp {{ number_format($totalSaleRevenue, 0, ',', '.') }}</p>
    </div>

    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm p-5 border border-ws-border dark:border-ws-dark-border">
        <p class="text-xs font-medium text-stone-500 dark:text-stone-400 mb-1">Estimasi Laba Materai</p>
        <h3 class="font-display text-3xl font-extrabold tracking-tight text-emerald-600 dark:text-emerald-400">
            Rp {{ number_format($estimatedProfit, 0, ',', '.') }}
        </h3>
        <p class="text-[11px] text-stone-400 dark:text-stone-500 mt-1">
            Berdasarkan HPP Rp {{ number_format($stampCostPrice, 0, ',', '.') }}/pcs
        </p>
    </div>
</div>

<!-- Pengaturan Harga Materai -->
<div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden mb-6">
    <div class="p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
            <div>
                <h3 class="text-base font-semibold text-[#111111] dark:text-[#F8EEE8]">Pengaturan Harga Materai</h3>
                <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">Atur harga jual standar di loket kasir dan harga beli (modal) untuk valuasi aset EOD.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.settings.stamp-prices') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            @csrf
            <div>
                <label for="stamp_selling_price" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Harga Jual Materai (Rp / pcs)</label>
                <input type="text" inputmode="numeric" data-thousand-format name="stamp_selling_price" id="stamp_selling_price" required value="{{ old('stamp_selling_price', $stampSellingPrice) }}" class="w-full text-sm rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5 border font-mono @error('stamp_selling_price') border-red-500 dark:border-red-500 @enderror">
                @error('stamp_selling_price')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="stamp_cost_price" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Harga Beli / Modal (Rp / pcs)</label>
                <input type="text" inputmode="numeric" data-thousand-format name="stamp_cost_price" id="stamp_cost_price" required value="{{ old('stamp_cost_price', $stampCostPrice) }}" class="w-full text-sm rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5 border font-mono @error('stamp_cost_price') border-red-500 dark:border-red-500 @enderror">
                @error('stamp_cost_price')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-bni-teal hover:bg-bni-teal-dark text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
                    Simpan Harga Materai
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Riwayat Mutasi Stok Materai -->
<div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
    <div class="px-6 py-4 border-b border-ws-border dark:border-ws-dark-border flex flex-wrap items-center justify-between gap-2">
        <h3 class="font-semibold text-[#111111] dark:text-[#F8EEE8]">Log Mutasi &amp; Audit Stok Materai</h3>
        <span class="text-xs text-stone-500 dark:text-stone-400">Menampilkan {{ $totalRecords }} catatan</span>
    </div>

    <div class="p-6 overflow-x-auto">
        <table id="stampsTable" class="w-full text-sm text-left">
            <thead class="text-xs text-stone-500 dark:text-stone-400 uppercase bg-ws-muted dark:bg-ws-dark-muted">
                <tr>
                    <th class="px-4 py-3 whitespace-nowrap rounded-l-lg">Tanggal</th>
                    <th class="px-4 py-3 whitespace-nowrap">Jenis Mutasi</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Masuk</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Keluar</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Sisa Stok</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Nominal</th>
                    <th class="px-4 py-3 whitespace-nowrap">Petugas</th>
                    <th class="px-4 py-3 whitespace-nowrap rounded-r-lg">Keterangan</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        const table = window.initAdminDataTable('#stampsTable', {
            processing: true,
            serverSide: true,
            searching: false,
            ordering: false,
            pageLength: 20,
            ajax: {
                url: '{{ route('admin.stamps') }}',
                data: function (d) {
                    d.start_date = $('#stampsStartDate').val();
                    d.end_date = $('#stampsEndDate').val();
                    d.movement_type = $('#stampsMovementType').val();
                }
            },
            columns: [
                { data: 'formatted_date', name: 'record_date', className: 'px-4 py-3 whitespace-nowrap text-stone-700 dark:text-stone-300' },
                { data: 'movement_badge', name: 'movement_badge', className: 'px-4 py-3 whitespace-nowrap' },
                { data: 'qty_in', name: 'quantity_purchased', className: 'px-4 py-3 text-right font-mono font-semibold text-emerald-600 dark:text-emerald-400 whitespace-nowrap' },
                { data: 'qty_out', name: 'quantity_sold', className: 'px-4 py-3 text-right font-mono font-semibold text-orange-600 dark:text-orange-400 whitespace-nowrap' },
                { data: 'stock_label', name: 'remaining_stock', className: 'px-4 py-3 text-right font-mono font-bold text-[#111111] dark:text-[#F8EEE8] whitespace-nowrap' },
                { data: 'formatted_amount', name: 'amount', className: 'px-4 py-3 text-right font-mono text-stone-700 dark:text-stone-300 whitespace-nowrap' },
                { data: 'staff_name', name: 'staff_name', className: 'px-4 py-3 text-xs text-stone-600 dark:text-stone-300' },
                { data: 'notes_text', name: 'notes', className: 'px-4 py-3 text-xs text-stone-500 dark:text-stone-400' }
            ],
            createdRow: function (row) {
                $(row).addClass('border-b dark:border-ws-dark-border hover:bg-ws-muted/60 dark:hover:bg-ws-dark-muted/60 transition-colors');
            }
        });

        $('#stampsFilterForm').on('submit', function (e) {
            e.preventDefault();
            table.ajax.reload();
        });

        $('#stampsMovementType').on('change', function () {
            table.ajax.reload();
        });
    });
</script>
@endpush
