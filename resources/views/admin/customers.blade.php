@extends('layouts.admin')

@section('page_title', 'Kelola Data Nasabah')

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
    $hasActiveFilter = !empty($search) || !empty($selectedTypeId) || ($defaultFilter ?? '') !== '';
@endphp

<!-- Filter Nasabah -->
<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <form id="customersFilterForm" method="GET" action="{{ route('admin.customers') }}" class="flex flex-wrap items-end gap-2">
        <div>
            <label for="custSearch" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Cari Nama / ID Rekening</label>
            <input type="text" id="custSearch" name="search" value="{{ $search ?? '' }}" placeholder="Nama atau nomor ID..."
                class="w-52 py-2 px-3 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] dark:placeholder-stone-500 rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal shadow-sm">
        </div>

        <div>
            <label for="custType" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Jenis Layanan</label>
            <select id="custType" name="transaction_type_id"
                class="py-2 pl-3 pr-8 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal text-stone-700 dark:text-stone-200 cursor-pointer">
                <option value="">Semua Layanan</option>
                @foreach($transactionTypes as $type)
                    <option value="{{ $type->id }}" {{ ($selectedTypeId ?? null) == $type->id ? 'selected' : '' }}>
                        {{ $type->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="custDefault" class="block text-[11px] font-medium text-stone-500 dark:text-stone-400 mb-1">Status Default</label>
            <select id="custDefault" name="is_default"
                class="py-2 pl-3 pr-8 text-sm bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal text-stone-700 dark:text-stone-200 cursor-pointer">
                <option value="" {{ ($defaultFilter ?? '') === '' ? 'selected' : '' }}>Semua</option>
                <option value="1" {{ ($defaultFilter ?? '') === '1' ? 'selected' : '' }}>Identitas Default</option>
                <option value="0" {{ ($defaultFilter ?? '') === '0' ? 'selected' : '' }}>Non-Default</option>
            </select>
        </div>

        <button type="submit" class="px-4 py-2 bg-bni-teal hover:bg-bni-teal-dark text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
            Filter
        </button>

        @if($hasActiveFilter)
            <a href="{{ route('admin.customers') }}" class="text-xs text-red-600 dark:text-red-400 hover:underline font-medium inline-flex items-center gap-1 px-2 py-2.5">
                Reset
            </a>
        @endif
    </form>

    <div class="flex flex-wrap items-center gap-3">
        <div class="text-xs text-stone-500 dark:text-stone-400">
            Total tersimpan: <strong class="text-[#111111] dark:text-[#F8EEE8]">{{ $totalCustomers }}</strong> nasabah
        </div>
        <x-export-buttons
            form-id="customersFilterForm"
            :excel-url="route('admin.customers.export', ['format' => 'excel'] + request()->except('page'))"
            :pdf-url="route('admin.customers.export', ['format' => 'pdf'] + request()->except('page'))"
        />
    </div>
</div>

<!-- Tabel Data Nasabah -->
<div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
    <div class="p-6 overflow-x-auto">
        <table id="customersTable" class="w-full text-sm text-left">
            <thead class="text-xs text-stone-500 dark:text-stone-400 uppercase bg-ws-muted dark:bg-ws-dark-muted">
                <tr>
                    <th class="px-4 py-3 whitespace-nowrap rounded-l-lg">Nama Nasabah</th>
                    <th class="px-4 py-3 whitespace-nowrap">Layanan</th>
                    <th class="px-4 py-3 whitespace-nowrap">Nomor / ID Identitas</th>
                    <th class="px-4 py-3 whitespace-nowrap">Status Default</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Riwayat Trx</th>
                    <th class="px-4 py-3 whitespace-nowrap">Terakhir Diedit</th>
                    <th class="px-4 py-3 text-center whitespace-nowrap rounded-r-lg">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- Modal Edit Nasabah -->
<div id="editCustomerModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-black/50 dark:bg-black/75 backdrop-blur-xs transition-opacity p-4">
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-ws-border dark:border-ws-dark-border">
        <div class="px-6 py-4 bg-gradient-to-r from-teal-700 to-teal-600 text-white flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold">Edit Data Nasabah</h3>
                <p id="editCustTypeLabel" class="text-xs text-teal-100"></p>
            </div>
            <button type="button" onclick="closeCustomerEditModal()" class="text-white/80 hover:text-white rounded-lg p-1.5 hover:bg-white/10 transition-colors cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="editCustomerForm" method="POST" action="" class="p-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="edit_customer_name" class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Nama Nasabah</label>
                <input type="text" id="edit_customer_name" name="customer_name" required maxlength="255"
                    class="w-full py-2 px-3 text-sm bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal">
            </div>

            <div>
                <label for="edit_customer_identifier" class="block text-xs font-semibold text-stone-700 dark:text-stone-300 mb-1">Nomor / ID Identitas</label>
                <input type="text" id="edit_customer_identifier" name="customer_identifier" required maxlength="255"
                    class="w-full py-2 px-3 text-sm bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] rounded-lg focus:outline-none focus:ring-2 focus:ring-bni-teal font-mono">
                <p id="editCustSppHint" class="hidden text-[11px] text-[#005e6a] dark:text-teal-400 mt-1">
                    Layanan Bayar SPP otomatis memastikan awalan 98844565 bila belum tercantum.
                </p>
            </div>

            <label class="flex items-center gap-2 text-sm text-stone-700 dark:text-stone-300 cursor-pointer">
                <input type="checkbox" id="edit_customer_is_default" name="is_default" value="1"
                    class="w-4 h-4 text-teal-600 rounded border-ws-border dark:border-ws-dark-border focus:ring-teal-500">
                <span>Jadikan Identitas Default untuk nama nasabah ini</span>
            </label>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-ws-border dark:border-ws-dark-border">
                <button type="button" onclick="closeCustomerEditModal()" class="px-4 py-2 text-sm font-medium text-stone-600 dark:text-stone-300 bg-ws-muted dark:bg-ws-dark-muted hover:bg-stone-200/80 dark:hover:bg-[#352c27] rounded-lg transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-bni-teal hover:bg-bni-teal-dark rounded-lg shadow-sm transition-colors cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openCustomerEditModal(data) {
        document.getElementById('editCustomerForm').action = data.update_url;
        document.getElementById('editCustTypeLabel').textContent = 'Layanan: ' + data.type_name;
        document.getElementById('edit_customer_name').value = data.name;
        document.getElementById('edit_customer_identifier').value = data.identifier;
        document.getElementById('edit_customer_is_default').checked = Boolean(data.is_default);
        const sppHint = document.getElementById('editCustSppHint');
        if (sppHint) {
            sppHint.classList.toggle('hidden', !data.is_spp);
        }
        document.getElementById('editCustomerModal').classList.remove('hidden');
    }

    function closeCustomerEditModal() {
        document.getElementById('editCustomerModal').classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('editCustomerModal');
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeCustomerEditModal();
                }
            });
        }
    });
</script>
@endsection

@push('scripts')
<script>
    $(function () {
        const table = window.initAdminDataTable('#customersTable', {
            processing: true,
            serverSide: true,
            searching: false,
            ordering: false,
            pageLength: 20,
            ajax: {
                url: '{{ route('admin.customers') }}',
                data: function (d) {
                    d.search = $('#custSearch').val();
                    d.transaction_type_id = $('#custType').val();
                    d.is_default = $('#custDefault').val();
                }
            },
            columns: [
                { data: 'customer_name', name: 'customer_name', className: 'px-4 py-3 font-medium text-[#111111] dark:text-[#F8EEE8]' },
                { data: 'service_name', name: 'service_name', className: 'px-4 py-3 text-xs text-stone-600 dark:text-stone-300' },
                { data: 'customer_identifier', name: 'customer_identifier', className: 'px-4 py-3 font-mono text-xs text-stone-700 dark:text-stone-300' },
                { data: 'status_badge', name: 'is_default', className: 'px-4 py-3 whitespace-nowrap' },
                { data: 'transactions_count', name: 'transactions_count', className: 'px-4 py-3 text-right font-semibold text-[#111111] dark:text-[#F8EEE8] whitespace-nowrap' },
                { data: 'editor_name', name: 'editor_name', className: 'px-4 py-3 text-xs text-stone-500 dark:text-stone-400' },
                { data: 'action', name: 'action', className: 'px-4 py-3 text-center whitespace-nowrap' }
            ],
            createdRow: function (row) {
                $(row).addClass('border-b dark:border-ws-dark-border hover:bg-ws-muted/60 dark:hover:bg-ws-dark-muted/60 transition-colors');
            }
        });

        $('#customersFilterForm').on('submit', function (e) {
            e.preventDefault();
            table.ajax.reload();
        });

        $('#custType, #custDefault').on('change', function () {
            table.ajax.reload();
        });
    });
</script>
@endpush
