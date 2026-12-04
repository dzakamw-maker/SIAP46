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
<div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm border border-gray-100 dark:border-zinc-800 overflow-hidden mb-6">
    <div class="p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-zinc-100">Tambah Layanan Transaksi Baru</h3>
                <p class="text-xs text-gray-500 dark:text-zinc-400 mt-0.5">Tarif default otomatis terkunci di loket kasir dan tersinkron ke simulasi biaya beranda publik.</p>
            </div>
            <a href="{{ route('admin.eod') }}" class="text-xs font-medium text-teal-600 dark:text-teal-400 hover:underline shrink-0">
                Harga Jual Materai (Rp {{ number_format($stampSellingPrice, 0, ',', '.') }}) diatur di menu EOD &rarr;
            </a>
        </div>

        <form method="POST" action="{{ route('admin.services.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
            @csrf
            <div class="lg:col-span-2">
                <label for="new_service_name" class="block text-xs font-medium text-gray-700 dark:text-zinc-300 mb-1">Nama Layanan <span class="text-red-500">*</span></label>
                <input type="text" name="name" id="new_service_name" value="{{ old('name') }}" required placeholder="Contoh: TOPUP- OVO" class="w-full text-sm rounded-lg bg-white dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5">
            </div>
            <div>
                <label for="new_service_fee" class="block text-xs font-medium text-gray-700 dark:text-zinc-300 mb-1">Tarif Admin (Rp) <span class="text-red-500">*</span></label>
                <input type="text" inputmode="numeric" data-thousand-format name="default_admin_fee" id="new_service_fee" value="{{ old('default_admin_fee', $defaultAdminFee) }}" required class="w-full text-sm rounded-lg bg-white dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5 font-mono">
            </div>
            <div>
                <label for="new_service_agent_fee" class="block text-xs font-medium text-gray-700 dark:text-zinc-300 mb-1">Fee (Rp) <span class="text-red-500">*</span></label>
                <input type="text" inputmode="numeric" data-thousand-format name="default_agent_fee" id="new_service_agent_fee" value="{{ old('default_agent_fee', $defaultAgentFee) }}" required class="w-full text-sm rounded-lg bg-white dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5 font-mono">
            </div>
            <div>
                <label for="new_service_status" class="block text-xs font-medium text-gray-700 dark:text-zinc-300 mb-1">Status</label>
                <select name="is_active" id="new_service_status" class="w-full text-sm rounded-lg bg-white dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5">
                    <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>Aktif</option>
                    <option value="0" {{ old('is_active') === '0' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>
            <div>
                <button type="submit" class="w-full px-4 py-2.5 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-sm font-medium shadow-sm transition-colors cursor-pointer">
                    + Tambah Layanan
                </button>
            </div>
            <div class="sm:col-span-2 lg:col-span-6">
                <label for="new_service_desc" class="block text-xs font-medium text-gray-700 dark:text-zinc-300 mb-1">Keterangan / Petunjuk Singkat <span class="text-gray-400 font-normal">(Opsional, tampil di simulasi publik)</span></label>
                <input type="text" name="description" id="new_service_desc" value="{{ old('description') }}" maxlength="255" placeholder="Contoh: Sebutkan nomor HP akun e-wallet yang terdaftar." class="w-full text-sm rounded-lg bg-white dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5">
            </div>
        </form>
    </div>
</div>

<!-- Tabel Master Layanan & Tarif -->
<div class="bg-white dark:bg-zinc-900 rounded-xl shadow-sm border border-gray-100 dark:border-zinc-800 overflow-hidden">
    <div class="p-6">
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-zinc-100">Daftar Layanan &amp; Tarif Resmi Loket</h3>
                <p class="text-sm text-gray-500 dark:text-zinc-400">Hanya Admin yang dapat mengubah tarif biaya admin. Layanan nonaktif otomatis disembunyikan di POS kasir dan beranda.</p>
            </div>
            <span class="text-xs font-semibold px-3 py-1 rounded-full bg-teal-50 dark:bg-teal-500/15 text-teal-700 dark:text-teal-300 border border-teal-200 dark:border-teal-500/30 shrink-0">
                {{ $services->count() }} Layanan Terdaftar
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-gray-500 dark:text-zinc-400 uppercase bg-gray-50 dark:bg-zinc-800/70">
                    <tr>
                        <th class="px-4 py-3 rounded-l-lg">Nama Layanan</th>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3 text-right">Tarif Admin</th>
                        <th class="px-4 py-3 text-right">Fee</th>
                        <th class="px-4 py-3">Keterangan</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center rounded-r-lg">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($services as $service)
                    @php
                        $isMaterai = $service->isMaterai();
                    @endphp
                    <tr class="border-b dark:border-zinc-800 hover:bg-gray-50 dark:hover:bg-zinc-800/50 transition-colors">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-zinc-100">
                            {{ $service->name }}
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-500 dark:text-zinc-400">
                            {{ $service->code }}
                        </td>
                        <td class="px-4 py-3 text-right font-semibold text-gray-800 dark:text-zinc-100 whitespace-nowrap">
                            @if($isMaterai)
                                <span class="text-xs font-normal text-gray-500 dark:text-zinc-400">Rp 0 (Jual Rp {{ number_format($stampSellingPrice, 0, ',', '.') }})</span>
                            @else
                                Rp {{ number_format((float) $service->default_admin_fee, 0, ',', '.') }}
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-semibold text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                            @if($isMaterai)
                                <span class="text-xs font-normal text-gray-500 dark:text-zinc-400">Rp 0</span>
                            @else
                                Rp {{ number_format((float) $service->default_agent_fee, 0, ',', '.') }}
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600 dark:text-zinc-300 max-w-xs truncate" title="{{ $service->description }}">
                            {{ $service->description ?: '-' }}
                        </td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            @if($service->is_active)
                                <span class="inline-flex items-center text-xs font-medium bg-green-100 dark:bg-emerald-500/15 text-green-800 dark:text-emerald-300 px-2.5 py-0.5 rounded-full">
                                    Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center text-xs font-medium bg-gray-100 dark:bg-zinc-800 text-gray-600 dark:text-zinc-400 px-2.5 py-0.5 rounded-full">
                                    Nonaktif
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button
                                    type="button"
                                    onclick='openServiceModal(@json($service->id), @json($service->name), @json((float) $service->default_admin_fee), @json((float) $service->default_agent_fee), @json($service->description ?? ""), @json((bool) $service->is_active), @json($isMaterai))'
                                    class="text-xs text-teal-700 dark:text-teal-300 bg-teal-50 dark:bg-teal-500/15 hover:bg-teal-100 dark:hover:bg-teal-500/25 border border-teal-200 dark:border-teal-500/30 px-3 py-1 rounded-md font-medium transition-colors cursor-pointer"
                                >
                                    Edit Tarif
                                </button>
                                <form method="POST" action="{{ route('admin.services.destroy', $service) }}" onsubmit="return confirm('Yakin ingin menghapus layanan {{ addslashes($service->name) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="text-xs text-red-700 dark:text-red-300 bg-red-50 dark:bg-red-500/15 hover:bg-red-100 dark:hover:bg-red-500/25 border border-red-200 dark:border-red-500/30 px-2.5 py-1 rounded-md font-medium transition-colors cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500 dark:text-zinc-500">Belum ada jenis layanan terdaftar.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Edit Layanan & Tarif -->
<div id="editServiceModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-black/40 dark:bg-black/70 backdrop-blur-sm transition-opacity p-4">
    <div class="bg-white dark:bg-zinc-900 rounded-xl shadow-xl p-6 max-w-md w-full mx-4 border border-transparent dark:border-zinc-800">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-zinc-800 mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-zinc-100">Edit Layanan &amp; Tarif</h3>
            <button type="button" onclick="closeServiceModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-zinc-200 text-xl leading-none cursor-pointer">&times;</button>
        </div>

        <form id="editServiceForm" method="POST" action="">
            @csrf
            @method('PUT')

            <div class="space-y-4 mb-5">
                <div>
                    <label for="edit_service_name" class="block text-xs font-medium text-gray-700 dark:text-zinc-300 mb-1">Nama Layanan <span class="text-red-500">*</span></label>
                    <input type="text" name="name" id="edit_service_name" required class="w-full text-sm rounded-lg bg-white dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="edit_service_fee" class="block text-xs font-medium text-gray-700 dark:text-zinc-300 mb-1">Tarif Admin (Rp) <span class="text-red-500">*</span></label>
                        <input type="text" inputmode="numeric" data-thousand-format name="default_admin_fee" id="edit_service_fee" required class="w-full text-sm rounded-lg bg-white dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5 font-mono">
                    </div>
                    <div>
                        <label for="edit_service_agent_fee" class="block text-xs font-medium text-gray-700 dark:text-zinc-300 mb-1">Fee (Rp) <span class="text-red-500">*</span></label>
                        <input type="text" inputmode="numeric" data-thousand-format name="default_agent_fee" id="edit_service_agent_fee" required class="w-full text-sm rounded-lg bg-white dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5 font-mono">
                    </div>
                </div>
                <p id="edit_materai_note" class="hidden text-[11px] text-amber-600 dark:text-amber-400 -mt-2">
                    Khusus layanan Materai, biaya admin dan fee selalu Rp 0; harga jual mengikuti pengaturan Harga Materai di menu EOD.
                </p>

                <div>
                    <label for="edit_service_desc" class="block text-xs font-medium text-gray-700 dark:text-zinc-300 mb-1">Keterangan / Petunjuk Singkat</label>
                    <input type="text" name="description" id="edit_service_desc" maxlength="255" class="w-full text-sm rounded-lg bg-white dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5">
                </div>

                <div>
                    <label for="edit_service_status" class="block text-xs font-medium text-gray-700 dark:text-zinc-300 mb-1">Status Layanan</label>
                    <select name="is_active" id="edit_service_status" class="w-full text-sm rounded-lg bg-white dark:bg-zinc-950/60 border border-gray-300 dark:border-zinc-700 text-gray-900 dark:text-zinc-100 shadow-sm focus:border-teal-500 focus:ring-teal-500 p-2.5">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeServiceModal()" class="px-4 py-2 bg-white dark:bg-zinc-800 border border-gray-300 dark:border-zinc-700 rounded-lg text-xs font-medium text-gray-700 dark:text-zinc-200 hover:bg-gray-50 dark:hover:bg-zinc-700 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-xs font-medium shadow-sm transition-colors cursor-pointer">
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
            input.classList.toggle('dark:bg-zinc-800', Boolean(isMaterai));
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
