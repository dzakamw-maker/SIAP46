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
            <label for="stampsStartDate" class="block text-[11px] font-medium text-gray-500 dark:text-zinc-400 mb-1">Dari Tanggal</label>
            <input type="date" id="stampsStartDate" name="start_date" value="{{ $startDate ?? '' }}"
                class="py-2 px-3 text-sm bg-white dark:bg-zinc-900 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 shadow-sm">
        </div>
        <div>
            <label for="stampsEndDate" class="block text-[11px] font-medium text-gray-500 dark:text-zinc-400 mb-1">Sampai Tanggal</label>
            <input type="date" id="stampsEndDate" name="end_date" value="{{ $endDate ?? '' }}"
                class="py-2 px-3 text-sm bg-white dark:bg-zinc-900 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 shadow-sm">
        </div>
        <div>
            <label for="stampsMovementType" class="block text-[11px] font-medium text-gray-500 dark:text-zinc-400 mb-1">Jenis Pergerakan</label>
            <select id="stampsMovementType" name="movement_type" onchange="this.form.submit()"
                class="py-2 pl-3 pr-8 text-sm bg-white dark:bg-zinc-900 border border-gray-300 dark:border-zinc-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 text-gray-700 dark:text-zinc-200 cursor-pointer">
                <option value="all" {{ ($movementType ?? 'all') === 'all' ? 'selected' : '' }}>Semua Mutasi</option>
                <option value="restock" {{ ($movementType ?? '') === 'restock' ? 'selected' : '' }}>Restock Masuk</option>
                <option value="sale" {{ ($movementType ?? '') === 'sale' ? 'selected' : '' }}>Penjualan Keluar</option>
                <option value="adjustment" {{ ($movementType ?? '') === 'adjustment' ? 'selected' : '' }}>Penyesuaian / Batal</option>
            </select>
        </div>
        <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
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
    <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm p-5 border border-gray-100 dark:border-zinc-800">
        <div class="flex items-center justify-between gap-2 mb-1">
            <p class="text-xs font-medium text-gray-500 dark:text-zinc-400">Sisa Stok Saat Ini</p>
            @if($currentStock <= 0)
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-red-50 dark:bg-red-500/15 text-red-700 dark:text-red-300 font-medium">Habis</span>
            @elseif($currentStock <= 5)
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 font-medium">Menipis</span>
            @else
                <span class="text-[11px] px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-medium">Tersedia</span>
            @endif
        </div>
        <h3 class="text-2xl font-bold text-gray-800 dark:text-zinc-100">{{ number_format($currentStock, 0, ',', '.') }} pcs</h3>
        <p class="text-[11px] text-gray-400 dark:text-zinc-500 mt-1">
            Modal Rp {{ number_format($stampCostPrice, 0, ',', '.') }} • Jual Rp {{ number_format($stampSellingPrice, 0, ',', '.') }}
        </p>
    </div>

    <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm p-5 border border-gray-100 dark:border-zinc-800">
        <p class="text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Restock Masuk ({{ $periodLabel }})</p>
        <h3 class="text-2xl font-bold text-teal-600 dark:text-teal-400">+{{ number_format($totalPurchased, 0, ',', '.') }} pcs</h3>
        <p class="text-[11px] text-gray-400 dark:text-zinc-500 mt-1">Total Belanja: Rp {{ number_format($totalRestockCost, 0, ',', '.') }}</p>
    </div>

    <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm p-5 border border-gray-100 dark:border-zinc-800">
        <p class="text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Terjual Keluar ({{ $periodLabel }})</p>
        <h3 class="text-2xl font-bold text-orange-600 dark:text-orange-400">-{{ number_format($totalSold, 0, ',', '.') }} pcs</h3>
        <p class="text-[11px] text-gray-400 dark:text-zinc-500 mt-1">Total Omzet: Rp {{ number_format($totalSaleRevenue, 0, ',', '.') }}</p>
    </div>

    <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm p-5 border border-gray-100 dark:border-zinc-800">
        <p class="text-xs font-medium text-gray-500 dark:text-zinc-400 mb-1">Estimasi Laba Materai</p>
        <h3 class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 font-mono">
            Rp {{ number_format($estimatedProfit, 0, ',', '.') }}
        </h3>
        <p class="text-[11px] text-gray-400 dark:text-zinc-500 mt-1">
            Berdasarkan HPP Rp {{ number_format($stampCostPrice, 0, ',', '.') }}/pcs
        </p>
    </div>
</div>

<!-- Pengaturan Harga Materai -->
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
                <input type="text" inputmode="numeric" data-thousand-format name="stamp_selling_price" id="stamp_selling_price" required value="{{ old('stamp_selling_price', $stampSellingPrice) }}" class="w-full text-sm rounded-lg bg-white dark:bg-zinc-950/60 border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5 border font-mono @error('stamp_selling_price') border-red-500 dark:border-red-500 @enderror">
                @error('stamp_selling_price')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="stamp_cost_price" class="block text-xs font-medium text-gray-700 dark:text-zinc-300 mb-1">Harga Beli / Modal (Rp / pcs)</label>
                <input type="text" inputmode="numeric" data-thousand-format name="stamp_cost_price" id="stamp_cost_price" required value="{{ old('stamp_cost_price', $stampCostPrice) }}" class="w-full text-sm rounded-lg bg-white dark:bg-zinc-950/60 border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5 border font-mono @error('stamp_cost_price') border-red-500 dark:border-red-500 @enderror">
                @error('stamp_cost_price')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
                    Simpan Harga Materai
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Riwayat Mutasi Stok Materai -->
<div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm border border-gray-100 dark:border-zinc-800 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100 dark:border-zinc-800 flex flex-wrap items-center justify-between gap-2">
        <h3 class="font-semibold text-gray-800 dark:text-zinc-100">Log Mutasi &amp; Audit Stok Materai</h3>
        <span class="text-xs text-gray-500 dark:text-zinc-400">Menampilkan {{ $records->total() }} catatan</span>
    </div>

    <div class="p-6 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs text-gray-500 dark:text-zinc-400 uppercase bg-gray-50 dark:bg-zinc-800/70">
                <tr>
                    <th class="px-4 py-3 rounded-l-lg">Tanggal</th>
                    <th class="px-4 py-3">Jenis Mutasi</th>
                    <th class="px-4 py-3 text-right">Masuk</th>
                    <th class="px-4 py-3 text-right">Keluar</th>
                    <th class="px-4 py-3 text-right">Sisa Stok</th>
                    <th class="px-4 py-3 text-right">Nominal</th>
                    <th class="px-4 py-3">Petugas</th>
                    <th class="px-4 py-3 rounded-r-lg">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $rec)
                    @php
                        $isRestock = (int) $rec->quantity_purchased > 0;
                        $isSale = (int) $rec->quantity_sold > 0;
                    @endphp
                    <tr class="border-b dark:border-zinc-800 hover:bg-gray-50 dark:hover:bg-zinc-800/50 transition-colors">
                        <td class="px-4 py-3 whitespace-nowrap text-gray-700 dark:text-zinc-300">
                            {{ $rec->record_date?->format('d/m/Y') ?? '-' }}
                        </td>
                        <td class="px-4 py-3">
                            @if($isRestock)
                                <span class="text-xs px-2.5 py-0.5 rounded-full font-medium bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">Restock Masuk</span>
                            @elseif($isSale)
                                <span class="text-xs px-2.5 py-0.5 rounded-full font-medium bg-orange-100 text-orange-800 dark:bg-orange-500/15 dark:text-orange-300">Penjualan</span>
                            @else
                                <span class="text-xs px-2.5 py-0.5 rounded-full font-medium bg-slate-100 text-slate-800 dark:bg-zinc-800 dark:text-zinc-300">Penyesuaian</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-semibold text-emerald-600 dark:text-emerald-400">
                            {{ $isRestock ? '+'.number_format((int) $rec->quantity_purchased, 0, ',', '.') : '-' }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-semibold text-orange-600 dark:text-orange-400">
                            {{ $isSale ? '-'.number_format((int) $rec->quantity_sold, 0, ',', '.') : '-' }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold text-gray-800 dark:text-zinc-100">
                            {{ number_format((int) $rec->remaining_stock, 0, ',', '.') }} pcs
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-gray-700 dark:text-zinc-300">
                            Rp {{ number_format((float) $rec->amount, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600 dark:text-zinc-300">
                            {{ $rec->cashier?->full_name ?? 'Sistem' }}
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500 dark:text-zinc-400">
                            {{ $rec->notes ?? '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-400 dark:text-zinc-500">
                            Belum ada riwayat mutasi materai yang sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="mt-4">
            {{ $records->links() }}
        </div>
    </div>
</div>
@endsection
