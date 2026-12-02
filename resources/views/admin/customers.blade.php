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
    <form method="GET" action="{{ route('admin.customers') }}" class="flex flex-wrap items-end gap-2">
        <div>
            <label for="custSearch" class="block text-[11px] font-medium text-gray-500 dark:text-zinc-400 mb-1">Cari Nama / ID Rekening</label>
            <input type="text" id="custSearch" name="search" value="{{ $search ?? '' }}" placeholder="Nama atau nomor ID..."
                class="w-52 py-2 px-3 text-sm bg-white dark:bg-zinc-900 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 dark:placeholder-zinc-500 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 shadow-sm">
        </div>

        <div>
            <label for="custType" class="block text-[11px] font-medium text-gray-500 dark:text-zinc-400 mb-1">Jenis Layanan</label>
            <select id="custType" name="transaction_type_id" onchange="this.form.submit()"
                class="py-2 pl-3 pr-8 text-sm bg-white dark:bg-zinc-900 border border-gray-300 dark:border-zinc-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 text-gray-700 dark:text-zinc-200 cursor-pointer">
                <option value="">Semua Layanan</option>
                @foreach($transactionTypes as $type)
                    <option value="{{ $type->id }}" {{ ($selectedTypeId ?? null) == $type->id ? 'selected' : '' }}>
                        {{ $type->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="custDefault" class="block text-[11px] font-medium text-gray-500 dark:text-zinc-400 mb-1">Status Default</label>
            <select id="custDefault" name="is_default" onchange="this.form.submit()"
                class="py-2 pl-3 pr-8 text-sm bg-white dark:bg-zinc-900 border border-gray-300 dark:border-zinc-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 text-gray-700 dark:text-zinc-200 cursor-pointer">
                <option value="" {{ ($defaultFilter ?? '') === '' ? 'selected' : '' }}>Semua</option>
                <option value="1" {{ ($defaultFilter ?? '') === '1' ? 'selected' : '' }}>Identitas Default</option>
                <option value="0" {{ ($defaultFilter ?? '') === '0' ? 'selected' : '' }}>Non-Default</option>
            </select>
        </div>

        <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
            Filter
        </button>

        @if($hasActiveFilter)
            <a href="{{ route('admin.customers') }}" class="text-xs text-red-600 dark:text-red-400 hover:underline font-medium inline-flex items-center gap-1 px-2 py-2.5">
                Reset
            </a>
        @endif
    </form>

    <div class="text-xs text-gray-500 dark:text-zinc-400">
        Total tersimpan: <strong class="text-gray-800 dark:text-zinc-100">{{ $customers->total() }}</strong> nasabah
    </div>
</div>

<!-- Tabel Data Nasabah -->
<div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm border border-gray-100 dark:border-zinc-800 overflow-hidden">
    <div class="p-6 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs text-gray-500 dark:text-zinc-400 uppercase bg-gray-50 dark:bg-zinc-800/70">
                <tr>
                    <th class="px-4 py-3 rounded-l-lg">Nama Nasabah</th>
                    <th class="px-4 py-3">Layanan</th>
                    <th class="px-4 py-3">Nomor / ID Identitas</th>
                    <th class="px-4 py-3">Status Default</th>
                    <th class="px-4 py-3 text-right">Riwayat Trx</th>
                    <th class="px-4 py-3">Terakhir Diedit</th>
                    <th class="px-4 py-3 text-right rounded-r-lg">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                    <tr class="border-b dark:border-zinc-800 hover:bg-gray-50 dark:hover:bg-zinc-800/50 transition-colors">
                        <td class="px-4 py-3 font-medium text-gray-800 dark:text-zinc-100">{{ $customer->customer_name }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600 dark:text-zinc-300">{{ $customer->transactionType?->name ?? '-' }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-700 dark:text-zinc-300">{{ $customer->customer_identifier }}</td>
                        <td class="px-4 py-3">
                            @if($customer->is_default)
                                <span class="text-xs px-2.5 py-0.5 rounded-full font-medium bg-teal-100 text-teal-800 dark:bg-teal-500/15 dark:text-teal-300">Default</span>
                            @else
                                <span class="text-xs px-2.5 py-0.5 rounded-full font-medium bg-gray-100 text-gray-600 dark:bg-zinc-800 dark:text-zinc-400">Reguler</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-semibold text-gray-800 dark:text-zinc-100">{{ $customer->transactions_count }}</td>
                        <td class="px-4 py-3 text-xs text-gray-500 dark:text-zinc-400">
                            {{ $customer->editor?->full_name ?? '-' }}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @php
                                $customerPayload = [
                                    'id' => $customer->id,
                                    'name' => $customer->customer_name,
                                    'identifier' => $customer->customer_identifier,
                                    'type_name' => $customer->transactionType?->name ?? '-',
                                    'is_spp' => $customer->transactionType?->isSpp() ?? false,
                                    'is_default' => (bool) $customer->is_default,
                                    'update_url' => route('admin.customers.update', $customer->id),
                                ];
                            @endphp
                            <div class="inline-flex items-center gap-3">
                                <button type="button"
                                    data-customer="{{ json_encode($customerPayload) }}"
                                    onclick="openCustomerEditModal(JSON.parse(this.dataset.customer))"
                                    class="text-xs font-medium text-teal-600 dark:text-teal-400 hover:underline cursor-pointer">
                                    Edit
                                </button>

                                @if($customer->transactions_count === 0)
                                    <form method="POST" action="{{ route('admin.customers.destroy', $customer->id) }}" onsubmit="return confirm('Hapus identitas nasabah {{ $customer->customer_name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-red-600 dark:text-red-400 hover:underline cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400 dark:text-zinc-600 cursor-not-allowed" title="Tidak dapat dihapus karena masih memiliki riwayat transaksi">
                                        Terkunci
                                    </span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-400 dark:text-zinc-500">
                            Belum ada data nasabah yang sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="mt-4">
            {{ $customers->links() }}
        </div>
    </div>
</div>

<!-- Modal Edit Nasabah -->
<div id="editCustomerModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-black/50 dark:bg-black/75 backdrop-blur-xs transition-opacity p-4">
    <div class="bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-gray-100 dark:border-zinc-800">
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
                <label for="edit_customer_name" class="block text-xs font-semibold text-gray-700 dark:text-zinc-300 mb-1">Nama Nasabah</label>
                <input type="text" id="edit_customer_name" name="customer_name" required maxlength="255"
                    class="w-full py-2 px-3 text-sm bg-gray-50 dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>

            <div>
                <label for="edit_customer_identifier" class="block text-xs font-semibold text-gray-700 dark:text-zinc-300 mb-1">Nomor / ID Identitas</label>
                <input type="text" id="edit_customer_identifier" name="customer_identifier" required maxlength="255"
                    class="w-full py-2 px-3 text-sm bg-gray-50 dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 font-mono">
                <p id="editCustSppHint" class="hidden text-[11px] text-teal-600 dark:text-teal-400 mt-1">
                    Layanan Bayar SPP otomatis memastikan awalan 98844565 bila belum tercantum.
                </p>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-zinc-300 cursor-pointer">
                <input type="checkbox" id="edit_customer_is_default" name="is_default" value="1"
                    class="w-4 h-4 text-teal-600 rounded border-gray-300 dark:border-zinc-700 focus:ring-teal-500">
                <span>Jadikan Identitas Default untuk nama nasabah ini</span>
            </label>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-zinc-800">
                <button type="button" onclick="closeCustomerEditModal()" class="px-4 py-2 text-sm font-medium text-gray-600 dark:text-zinc-300 bg-gray-100 dark:bg-zinc-800 hover:bg-gray-200 dark:hover:bg-zinc-700 rounded-lg transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 rounded-lg shadow-sm transition-colors cursor-pointer">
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
