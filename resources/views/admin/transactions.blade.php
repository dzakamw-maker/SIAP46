@extends('layouts.admin')

@section('page_title', 'Laporan Transaksi')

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
<div class="mb-4 p-4 rounded-xl bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/25 text-red-700 dark:text-red-300 text-sm flex items-center justify-between">
    <div class="flex items-center">
        <svg class="w-5 h-5 mr-3 text-red-500 dark:text-red-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <span>{{ session('error') }}</span>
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
    $hasActiveFilter = !empty($startDate) || !empty($endDate) || !empty($selectedTypeId) || !empty($selectedCashierId) || !empty($search);
@endphp

<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <form id="transactionsFilterForm" method="GET" action="{{ route('admin.transactions') }}" class="flex flex-wrap items-end gap-2">
        <div>
            <label for="trxSearchInput" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Cari Nasabah / No. Trx</label>
            <input
                type="text"
                id="trxSearchInput"
                name="search"
                value="{{ $search ?? '' }}"
                placeholder="Nama, ID, atau #1..."
                class="w-44 py-2 px-3 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal shadow-sm"
            >
        </div>

        <div>
            <label for="trxStartDate" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Dari Tanggal</label>
            <input
                type="date"
                id="trxStartDate"
                name="start_date"
                value="{{ $startDate ?? '' }}"
                class="py-2 px-3 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal shadow-sm"
            >
        </div>

        <div>
            <label for="trxEndDate" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Sampai Tanggal</label>
            <input
                type="date"
                id="trxEndDate"
                name="end_date"
                value="{{ $endDate ?? '' }}"
                class="py-2 px-3 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal shadow-sm"
            >
        </div>

        <div>
            <label for="trxTypeFilter" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Jenis Transaksi</label>
            <select
                name="transaction_type_id"
                id="trxTypeFilter"
                class="py-2 pl-3 pr-8 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal shadow-sm text-stone-700 dark:text-stone-200 cursor-pointer"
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
                class="py-2 pl-3 pr-8 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal focus:border-bni-teal shadow-sm text-stone-700 dark:text-stone-200 cursor-pointer"
            >
                <option value="">Semua Kasir</option>
                @foreach($cashiers as $cashier)
                    <option value="{{ $cashier->id }}" {{ ($selectedCashierId ?? null) == $cashier->id ? 'selected' : '' }}>
                        {{ $cashier->full_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="px-4 py-2 bg-bni-teal hover:bg-bni-teal-dark text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
            Filter
        </button>

        @if($hasActiveFilter)
            <a href="{{ route('admin.transactions') }}" class="text-xs text-red-600 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300 hover:underline font-medium inline-flex items-center gap-1 px-2 py-2.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                Reset
            </a>
        @endif
    </form>

    <x-export-buttons
        form-id="transactionsFilterForm"
        :excel-url="route('admin.transactions.export', ['format' => 'excel'] + request()->except('page'))"
        :pdf-url="route('admin.transactions.export', ['format' => 'pdf'] + request()->except('page'))"
    />
</div>

@if($hasActiveFilter)
<div class="mb-3 text-xs text-stone-500 dark:text-stone-400 flex flex-wrap items-center justify-between gap-2">
    <span>Menampilkan <strong>{{ $totalTransactions }}</strong> transaksi sesuai filter aktif.</span>
    <a href="{{ route('admin.transactions') }}" class="text-[#005e6a] dark:text-teal-400 hover:underline font-medium">Tampilkan Semua</a>
</div>
@endif

<div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
    <div class="p-6">
        <div class="overflow-x-auto">
            <table id="transactionsTable" class="w-full text-sm text-left">
            <thead class="text-xs text-stone-500 dark:text-stone-400 uppercase bg-ws-muted dark:bg-ws-dark-muted">
                <tr>
                    <th class="px-4 py-3 whitespace-nowrap rounded-l-lg">No. Trx</th>
                    <th class="px-4 py-3 whitespace-nowrap">Tanggal</th>
                    <th class="px-4 py-3 whitespace-nowrap">Nasabah</th>
                    <th class="px-4 py-3 whitespace-nowrap">Jenis Transaksi</th>
                    <th class="px-4 py-3 whitespace-nowrap">Kasir</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Nominal</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Biaya Admin</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Total</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Dibayar</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Kembalian</th>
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
        const table = window.initAdminDataTable('#transactionsTable', {
            processing: true,
            serverSide: true,
            searching: false,
            ordering: false,
            ajax: {
                url: '{{ route('admin.transactions') }}',
                data: function (d) {
                    d.search = $('#trxSearchInput').val();
                    d.start_date = $('#trxStartDate').val();
                    d.end_date = $('#trxEndDate').val();
                    d.transaction_type_id = $('#trxTypeFilter').val();
                    d.cashier_id = $('#trxCashierFilter').val();
                }
            },
            columns: [
                { data: 'trx_number_label', name: 'transaction_number', className: 'px-4 py-3 whitespace-nowrap' },
                { data: 'formatted_date', name: 'transaction_date', className: 'px-4 py-3 whitespace-nowrap' },
                { data: 'customer_info', name: 'customer_info', className: 'px-4 py-3' },
                { data: 'type_name', name: 'type_name', className: 'px-4 py-3' },
                { data: 'cashier_name', name: 'cashier_name', className: 'px-4 py-3' },
                { data: 'formatted_amount', name: 'amount', className: 'px-4 py-3 text-right whitespace-nowrap' },
                { data: 'formatted_admin_fee', name: 'admin_fee', className: 'px-4 py-3 text-right whitespace-nowrap' },
                { data: 'formatted_total', name: 'total_payment', className: 'px-4 py-3 text-right whitespace-nowrap' },
                { data: 'formatted_cash', name: 'cash_received', className: 'px-4 py-3 text-right whitespace-nowrap' },
                { data: 'formatted_change', name: 'change_amount', className: 'px-4 py-3 text-right whitespace-nowrap' },
                { data: 'action', name: 'action', className: 'px-4 py-3 text-center whitespace-nowrap' }
            ],
            createdRow: function (row) {
                $(row).addClass('border-b dark:border-ws-dark-border hover:bg-ws-muted/60 dark:hover:bg-ws-dark-muted/60 transition-colors');
            }
        });

        $('#transactionsFilterForm').on('submit', function (e) {
            e.preventDefault();
            table.ajax.reload();
        });

        $('#trxTypeFilter, #trxCashierFilter').on('change', function () {
            table.ajax.reload();
        });
    });
</script>
@endpush
