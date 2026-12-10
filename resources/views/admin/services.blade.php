@extends('layouts.admin')

@section('page_title', 'Layanan & Tarif')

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

<!-- Form Tambah Layanan Baru -->
<div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden mb-6">
    <div class="p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="text-base font-semibold text-[#111111] dark:text-[#F8EEE8]">Tambah Layanan Transaksi Baru</h3>
                <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">Tarif default otomatis terkunci di loket kasir dan tersinkron ke simulasi biaya beranda publik.</p>
            </div>
            <a href="{{ route('admin.eod') }}" class="text-xs font-medium text-[#005e6a] dark:text-teal-400 hover:underline shrink-0">
                Harga Jual Materai (Rp {{ number_format($stampSellingPrice, 0, ',', '.') }}) diatur di menu EOD &rarr;
            </a>
        </div>

        <form method="POST" action="{{ route('admin.services.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
            @csrf
            <div class="lg:col-span-2">
                <label for="new_service_name" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Nama Layanan <span class="text-red-500">*</span></label>
                <input type="text" name="name" id="new_service_name" value="{{ old('name') }}" required placeholder="Contoh: TOPUP- OVO" class="w-full text-sm rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5">
            </div>
            <div>
                <label for="new_service_fee" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Tarif Admin (Rp) <span class="text-red-500">*</span></label>
                <input type="text" inputmode="numeric" data-thousand-format name="default_admin_fee" id="new_service_fee" value="{{ old('default_admin_fee', $defaultAdminFee) }}" required class="w-full text-sm rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5 font-mono">
            </div>
            <div>
                <label for="new_service_agent_fee" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Fee (Rp) <span class="text-red-500">*</span></label>
                <input type="text" inputmode="numeric" data-thousand-format name="default_agent_fee" id="new_service_agent_fee" value="{{ old('default_agent_fee', $defaultAgentFee) }}" required class="w-full text-sm rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5 font-mono">
            </div>
            <div>
                <label for="new_service_status" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Status</label>
                <select name="is_active" id="new_service_status" class="w-full text-sm rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5">
                    <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>Aktif</option>
                    <option value="0" {{ old('is_active') === '0' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>
            <div>
                <button type="submit" class="w-full px-4 py-2.5 bg-bni-teal hover:bg-bni-teal-dark text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
                    + Tambah Layanan
                </button>
            </div>
            <div class="sm:col-span-2 lg:col-span-6">
                <label for="new_service_desc" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Keterangan / Petunjuk Singkat <span class="text-gray-400 font-normal">(Opsional, tampil di simulasi publik)</span></label>
                <input type="text" name="description" id="new_service_desc" value="{{ old('description') }}" maxlength="255" placeholder="Contoh: Sebutkan nomor HP akun e-wallet yang terdaftar." class="w-full text-sm rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5">
            </div>
        </form>
    </div>
</div>

<!-- Tabel Master Layanan & Tarif -->
<div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden">
    <div class="p-6">
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-[#111111] dark:text-[#F8EEE8]">Daftar Layanan &amp; Tarif Resmi Loket</h3>
                <p class="text-sm text-stone-500 dark:text-stone-400">Hanya Admin yang dapat mengubah tarif biaya admin. Layanan nonaktif otomatis disembunyikan di POS kasir dan beranda.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <span class="text-xs font-semibold px-3 py-1 rounded-full bg-teal-50 dark:bg-teal-500/15 text-teal-700 dark:text-teal-300 border border-teal-200 dark:border-teal-500/30 shrink-0">
                    {{ $totalServices }} Layanan Terdaftar
                </span>
                <x-export-buttons
                    :excel-url="route('admin.services.export', ['format' => 'excel'])"
                    :pdf-url="route('admin.services.export', ['format' => 'pdf'])"
                />
            </div>
        </div>

        <div class="overflow-x-auto">
            <table id="servicesTable" class="w-full text-sm text-left">
                <thead class="text-xs text-stone-500 dark:text-stone-400 uppercase bg-ws-muted dark:bg-ws-dark-muted">
                    <tr>
                        <th class="px-4 py-3 whitespace-nowrap rounded-l-lg">Nama Layanan</th>
                        <th class="px-4 py-3 whitespace-nowrap">Kode</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Tarif Admin</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Fee</th>
                        <th class="px-4 py-3 whitespace-nowrap">Keterangan</th>
                        <th class="px-4 py-3 text-center whitespace-nowrap">Status</th>
                        <th class="px-4 py-3 text-center whitespace-nowrap rounded-r-lg">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Edit Layanan & Tarif -->
<div id="editServiceModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-black/40 dark:bg-black/70 backdrop-blur-sm transition-opacity p-4">
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-xl p-6 max-w-md w-full mx-4 border border-ws-border dark:border-ws-dark-border">
        <div class="flex items-center justify-between pb-3 border-b border-ws-border dark:border-ws-dark-border mb-4">
            <h3 class="text-lg font-semibold text-[#111111] dark:text-[#F8EEE8]">Edit Layanan &amp; Tarif</h3>
            <button type="button" onclick="closeServiceModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 text-xl leading-none cursor-pointer">&times;</button>
        </div>

        <form id="editServiceForm" method="POST" action="">
            @csrf
            @method('PUT')

            <div class="space-y-4 mb-5">
                <div>
                    <label for="edit_service_name" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Nama Layanan <span class="text-red-500">*</span></label>
                    <input type="text" name="name" id="edit_service_name" required class="w-full text-sm rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="edit_service_fee" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Tarif Admin (Rp) <span class="text-red-500">*</span></label>
                        <input type="text" inputmode="numeric" data-thousand-format name="default_admin_fee" id="edit_service_fee" required class="w-full text-sm rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5 font-mono">
                    </div>
                    <div>
                        <label for="edit_service_agent_fee" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Fee (Rp) <span class="text-red-500">*</span></label>
                        <input type="text" inputmode="numeric" data-thousand-format name="default_agent_fee" id="edit_service_agent_fee" required class="w-full text-sm rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5 font-mono">
                    </div>
                </div>
                <p id="edit_materai_note" class="hidden text-[11px] text-amber-600 dark:text-amber-400 -mt-2">
                    Khusus layanan Materai, biaya admin dan fee selalu Rp 0; harga jual mengikuti pengaturan Harga Materai di menu EOD.
                </p>

                <div>
                    <label for="edit_service_desc" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Keterangan / Petunjuk Singkat</label>
                    <input type="text" name="description" id="edit_service_desc" maxlength="255" class="w-full text-sm rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5">
                </div>

                <div>
                    <label for="edit_service_status" class="block text-xs font-medium text-stone-700 dark:text-stone-300 mb-1">Status Layanan</label>
                    <select name="is_active" id="edit_service_status" class="w-full text-sm rounded-lg bg-ws-muted/50 dark:bg-ws-dark-canvas border border-ws-border dark:border-ws-dark-border text-[#111111] dark:text-[#F8EEE8] shadow-sm focus:border-bni-teal focus:ring-bni-teal p-2.5">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeServiceModal()" class="px-4 py-2 bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border rounded-lg text-xs font-medium text-stone-700 dark:text-stone-200 hover:bg-stone-200/70 dark:hover:bg-[#352c27] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-bni-teal hover:bg-bni-teal-dark text-white rounded-lg text-xs font-medium shadow-sm transition-colors cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openServiceModal(id, name, fee, agentFee, desc, isActive, isMaterai) {
        const feeInput = document.getElementById('edit_service_fee');
        const agentFeeInput = document.getElementById('edit_service_agent_fee');
        const materaiNote = document.getElementById('edit_materai_note');

        document.getElementById('edit_service_name').value = name;
        feeInput.value = isMaterai ? '0' : window.formatThousand(fee);
        agentFeeInput.value = isMaterai ? '0' : window.formatThousand(agentFee);

        [feeInput, agentFeeInput].forEach((input) => {
            input.readOnly = Boolean(isMaterai);
            input.classList.toggle('bg-gray-100', Boolean(isMaterai));
            input.classList.toggle('dark:bg-ws-dark-muted', Boolean(isMaterai));
        });
        materaiNote.classList.toggle('hidden', !isMaterai);

        document.getElementById('edit_service_desc').value = desc || '';
        document.getElementById('edit_service_status').value = isActive ? '1' : '0';
        document.getElementById('editServiceForm').action = '/admin/services/' + id;
        document.getElementById('editServiceModal').classList.remove('hidden');
    }

    function closeServiceModal() {
        document.getElementById('editServiceModal').classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('editServiceModal');
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    closeServiceModal();
                }
            });
        }
    });
</script>
@endsection

@push('scripts')
<script>
    $(function () {
        window.initAdminDataTable('#servicesTable', {
            processing: true,
            serverSide: true,
            ordering: false,
            ajax: '{{ route('admin.services') }}',
            columns: [
                { data: 'name', name: 'name', className: 'px-4 py-3 font-medium text-[#111111] dark:text-[#F8EEE8]' },
                { data: 'code', name: 'code', className: 'px-4 py-3 font-mono text-xs text-stone-500 dark:text-stone-400' },
                { data: 'formatted_admin_fee', name: 'default_admin_fee', className: 'px-4 py-3 text-right font-semibold text-[#111111] dark:text-[#F8EEE8] whitespace-nowrap' },
                { data: 'formatted_agent_fee', name: 'default_agent_fee', className: 'px-4 py-3 text-right font-semibold text-emerald-600 dark:text-emerald-400 whitespace-nowrap' },
                { data: 'description_text', name: 'description', className: 'px-4 py-3 text-xs text-stone-600 dark:text-stone-300 max-w-xs truncate' },
                { data: 'status_badge', name: 'is_active', className: 'px-4 py-3 text-center whitespace-nowrap' },
                { data: 'action', name: 'action', className: 'px-4 py-3 text-center whitespace-nowrap' }
            ],
            createdRow: function (row) {
                $(row).addClass('border-b dark:border-ws-dark-border hover:bg-ws-muted/60 dark:hover:bg-ws-dark-muted/60 transition-colors');
            }
        });
    });
</script>
@endpush
