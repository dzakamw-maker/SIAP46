@extends('layouts.cashier')

@section('page_title', 'Riwayat Transaksi')

@section('cashier_content')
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
    $hasActiveFilter = !empty($startDate) || !empty($endDate) || !empty($selectedTypeId) || !empty($selectedCashierId) || !empty($search);
@endphp

<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <form id="cashierTransactionsFilterForm" method="GET" action="{{ route('kasir.transactions') }}" class="flex flex-wrap items-end gap-2">
        <div>
            <label for="trxSearchInput" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Cari Nasabah / No. Trx</label>
            <input
                type="text"
                id="trxSearchInput"
                name="search"
                value="{{ $search ?? '' }}"
                placeholder="Nama, ID, atau #1..."
                class="w-44 py-2 px-3 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 rounded-lg focus:outline-none focus:ring-2 focus:ring-editorial-orange focus:border-editorial-orange shadow-sm"
            >
        </div>

        <div>
            <label for="trxStartDate" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Dari Tanggal</label>
            <input
                type="date"
                id="trxStartDate"
                name="start_date"
                value="{{ $startDate ?? '' }}"
                class="py-2 px-3 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-editorial-orange focus:border-editorial-orange shadow-sm"
            >
        </div>

        <div>
            <label for="trxEndDate" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Sampai Tanggal</label>
            <input
                type="date"
                id="trxEndDate"
                name="end_date"
                value="{{ $endDate ?? '' }}"
                class="py-2 px-3 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-editorial-orange focus:border-editorial-orange shadow-sm"
            >
        </div>

        <div>
            <label for="trxTypeFilter" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Jenis Transaksi</label>
            <select
                name="transaction_type_id"
                id="trxTypeFilter"
                onchange="this.form.submit()"
                class="py-2 pl-3 pr-8 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border rounded-lg focus:outline-none focus:ring-2 focus:ring-editorial-orange focus:border-editorial-orange shadow-sm text-stone-700 dark:text-stone-200 cursor-pointer"
            >
                <option value="">Semua Jenis</option>
                @foreach($transactionTypes as $type)
                    <option value="{{ $type->id }}" {{ ($selectedTypeId ?? null) == $type->id ? 'selected' : '' }}>
                        {{ $type->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="trxCashierFilter" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Kasir</label>
            <select
                name="cashier_id"
                id="trxCashierFilter"
                onchange="this.form.submit()"
                class="py-2 pl-3 pr-8 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border rounded-lg focus:outline-none focus:ring-2 focus:ring-editorial-orange focus:border-editorial-orange shadow-sm text-stone-700 dark:text-stone-200 cursor-pointer"
            >
                <option value="">Semua Kasir</option>
                @foreach($cashiers as $cashier)
                    <option value="{{ $cashier->id }}" {{ ($selectedCashierId ?? null) == $cashier->id ? 'selected' : '' }}>
                        {{ $cashier->full_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="px-4 py-2 bg-editorial-orange hover:bg-editorial-orange-dark text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
            Filter
        </button>

        @if($hasActiveFilter)
            <a href="{{ route('kasir.transactions') }}" class="text-xs text-red-600 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300 hover:underline font-medium inline-flex items-center gap-1 px-2 py-2.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                Reset
            </a>
        @endif
    </form>

    <x-export-buttons
        form-id="cashierTransactionsFilterForm"
        :excel-url="route('kasir.transactions.export', ['format' => 'excel'] + request()->except('page'))"
        :pdf-url="route('kasir.transactions.export', ['format' => 'pdf'] + request()->except('page'))"
    />
</div>

@if($hasActiveFilter)
<div class="mb-3 text-xs text-stone-500 dark:text-stone-400 flex flex-wrap items-center justify-between gap-2">
    <span>Menampilkan <strong>{{ $transactions->total() }}</strong> transaksi sesuai filter aktif.</span>
    <a href="{{ route('kasir.transactions') }}" class="text-editorial-orange dark:text-orange-400 hover:underline font-medium">Tampilkan Semua</a>
</div>
@endif

<div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
    <div class="p-6">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-stone-500 dark:text-stone-400 uppercase bg-ws-muted dark:bg-ws-dark-muted">
                    <tr>
                        <th class="px-4 py-3 rounded-l-lg">No. Trx</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Nasabah</th>
                        <th class="px-4 py-3">Jenis Transaksi</th>
                        <th class="px-4 py-3">Kasir</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                        <th class="px-4 py-3 text-right">Biaya Admin</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-right">Dibayar</th>
                        <th class="px-4 py-3 text-right">Kembalian</th>
                        <th class="px-4 py-3 text-center rounded-r-lg">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $trx)
                    <tr class="border-b dark:border-ws-dark-border hover:bg-ws-muted/60 dark:hover:bg-ws-dark-muted/60 transition-colors">
                        <td class="px-4 py-3 font-semibold text-stone-700 dark:text-stone-300">#{{ $trx->transaction_number }}</td>
                        <td class="px-4 py-3">{{ $trx->transaction_date->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-[#111111] dark:text-[#F8EEE8]">{{ $trx->customer->customer_name ?? '-' }}</div>
                            <div class="text-xs text-stone-400 dark:text-stone-500 font-mono">{{ $trx->customer->customer_identifier ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $trx->transactionType->name }}</td>
                        <td class="px-4 py-3">{{ $trx->cashier->full_name }}</td>
                        <td class="px-4 py-3 text-right">Rp {{ number_format($trx->amount, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right">Rp {{ number_format($trx->admin_fee, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-bold text-gray-900 dark:text-white">Rp {{ number_format($trx->total_payment, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right">{{ $trx->cash_received !== null ? 'Rp '.number_format($trx->cash_received, 0, ',', '.') : '-' }}</td>
                        <td class="px-4 py-3 text-right">{{ $trx->change_amount !== null ? 'Rp '.number_format($trx->change_amount, 0, ',', '.') : '-' }}</td>
                        <td class="px-4 py-3 text-center">
                            <a href="{{ route('kasir.transactions.receipt', $trx->id) }}" class="inline-flex items-center gap-1.5 text-xs text-editorial-orange dark:text-orange-400 hover:text-orange-800 dark:hover:text-orange-300 bg-orange-50 dark:bg-orange-500/10 hover:bg-orange-100 dark:hover:bg-orange-500/20 border border-orange-200 dark:border-orange-500/30 px-3 py-1 rounded-md font-medium transition-colors" title="Download Struk PDF">
                                Struk PDF
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="11" class="px-4 py-8 text-center text-gray-500 dark:text-stone-500">Belum ada data transaksi</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $transactions->links() }}
        </div>
    </div>
</div>
@endsection
