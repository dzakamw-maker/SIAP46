@extends('layouts.admin')

@section('page_title', 'Hapus User')

@section('admin_content')
<div class="mb-4 flex">
    <a href="{{ route('admin.users') }}" class="text-stone-500 dark:text-stone-400 hover:text-gray-700 dark:hover:text-zinc-200 flex items-center text-sm font-medium">
        &larr; Kembali ke Daftar User
    </a>
</div>

<div class="bg-ws-card dark:bg-ws-dark-card rounded-xl shadow-sm border border-ws-border dark:border-ws-dark-border overflow-hidden max-w-2xl">
    <div class="p-6">
        <div class="flex items-start space-x-4 mb-6">
            <div class="shrink-0 w-12 h-12 rounded-full bg-red-100 dark:bg-red-500/15 flex items-center justify-center">
                <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <div>
                <h3 class="text-lg font-semibold text-[#111111] dark:text-[#F8EEE8]">Konfirmasi Hapus User</h3>
                <p class="text-sm text-stone-500 dark:text-stone-400 mt-1">
                    Apakah Anda yakin ingin menghapus user ini? Tindakan ini tidak dapat dibatalkan dan seluruh hak akses user akan dihapus.
                </p>
            </div>
        </div>

        <!-- Detail User yang akan dihapus -->
        <div class="bg-ws-muted dark:bg-ws-dark-muted rounded-lg p-4 border border-ws-border dark:border-ws-dark-border space-y-3 mb-6">
            <div class="flex justify-between items-center text-sm py-1 border-b border-ws-border/60 dark:border-ws-dark-border">
                <span class="text-stone-500 dark:text-stone-400 font-medium">Nama Lengkap</span>
                <span class="text-[#111111] dark:text-[#F8EEE8] font-semibold">{{ $user->full_name }}</span>
            </div>
            <div class="flex justify-between items-center text-sm py-1 border-b border-ws-border/60 dark:border-ws-dark-border">
                <span class="text-stone-500 dark:text-stone-400 font-medium">Username</span>
                <span class="text-[#111111] dark:text-[#F8EEE8]">{{ $user->username }}</span>
            </div>
            <div class="flex justify-between items-center text-sm py-1 border-b border-ws-border/60 dark:border-ws-dark-border">
                <span class="text-stone-500 dark:text-stone-400 font-medium">Role</span>
                @php
                    $roleBadge = ($user->role?->name === 'Admin')
                        ? 'bg-teal-100 text-teal-800 dark:bg-teal-500/15 dark:text-teal-300'
                        : 'bg-orange-100 text-orange-800 dark:bg-orange-500/15 dark:text-orange-300';
                @endphp
                <span class="{{ $roleBadge }} text-xs px-2.5 py-0.5 rounded font-medium">
                    {{ $user->role->name ?? '-' }}
                </span>
            </div>
            <div class="flex justify-between items-center text-sm py-1 border-b border-ws-border/60 dark:border-ws-dark-border">
                <span class="text-stone-500 dark:text-stone-400 font-medium">NIS / Kelas</span>
                <span class="text-[#111111] dark:text-[#F8EEE8]">{{ $user->student_number ? $user->student_number . ' / ' . $user->class_group : '-' }}</span>
            </div>
            <div class="flex justify-between items-center text-sm py-1">
                <span class="text-stone-500 dark:text-stone-400 font-medium">Status</span>
                <span>
                    @if($user->is_active)
                        <span class="text-green-600 dark:text-emerald-300 font-medium text-xs bg-green-50 dark:bg-emerald-500/15 px-2 py-0.5 rounded border border-green-200 dark:border-emerald-500/30">Aktif</span>
                    @else
                        <span class="text-red-600 dark:text-red-300 font-medium text-xs bg-red-50 dark:bg-red-500/15 px-2 py-0.5 rounded border border-red-200 dark:border-red-500/30">Nonaktif</span>
                    @endif
                </span>
            </div>
        </div>

        <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST">
            @csrf
            @method('DELETE')
            
            <div class="flex justify-end space-x-3 pt-2">
                <a href="{{ route('admin.users') }}" class="bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border text-stone-700 dark:text-stone-200 hover:bg-stone-200/70 dark:hover:bg-[#352c27] px-4 py-2 rounded-lg text-sm font-medium">
                    Batal
                </a>
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors shadow-sm cursor-pointer">
                    Ya, Hapus User
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
