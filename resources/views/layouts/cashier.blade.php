@extends('layouts.app')

@section('content')
<div class="flex h-screen overflow-hidden bg-ws-canvas dark:bg-ws-dark-canvas transition-colors duration-200">
    <!-- Mobile Sidebar Backdrop -->
    <div data-sidebar-backdrop onclick="window.toggleSidebar && window.toggleSidebar(false)" aria-hidden="true" class="fixed inset-0 z-30 bg-black/40 dark:bg-black/60 backdrop-blur-[1px] opacity-0 invisible pointer-events-none transition-all duration-200 md:hidden"></div>

    <!-- Sidebar -->
    <aside id="appSidebar" data-sidebar class="w-64 shrink-0 bg-[#FF5400] dark:bg-[#B83B00] text-white flex flex-col shadow-lg md:z-10 dark:border-r dark:border-orange-950/60 transition-all duration-200 ease-in-out">
        <div data-sidebar-header class="h-16 px-4 flex items-center justify-between md:justify-center border-b border-white/20 dark:border-white/10 shrink-0">
            <a href="{{ url('/') }}" data-sidebar-tooltip="Kasir Agen BNI" aria-label="Kasir Agen BNI" class="flex items-center justify-center">
                <h1 class="text-xl font-bold flex items-center text-white whitespace-nowrap">
                    <svg data-sidebar-icon class="w-6 h-6 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    <span data-sidebar-label>Kasir Agen BNI</span>
                </h1>
            </a>
            <button type="button" onclick="window.toggleSidebar && window.toggleSidebar(false)" aria-label="Tutup Sidebar" title="Tutup Sidebar" class="md:hidden p-1.5 rounded-lg text-orange-100 hover:text-white hover:bg-orange-500 dark:hover:bg-white/10 transition-colors cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <div data-sidebar-cashier-box class="p-4 bg-[#D94600] dark:bg-[#993000]/80 dark:border-b dark:border-white/10 shrink-0">
            <div data-sidebar-expanded-only>
                <p class="text-xs text-orange-100">Kasir Aktif</p>
                <p class="font-medium truncate">{{ auth()->user()->full_name }}</p>
            </div>
            <div
                data-sidebar-collapsed-only
                data-sidebar-tooltip="Kasir Aktif: {{ auth()->user()->full_name }}"
                aria-label="Kasir Aktif: {{ auth()->user()->full_name }}"
                tabindex="0"
                class="hidden items-center justify-center w-9 h-9 mx-auto rounded-full bg-[#111111]/25 dark:bg-white/15 text-sm font-bold text-white border border-white/30 dark:border-white/20"
            >
                {{ mb_strtoupper(mb_substr(trim(auth()->user()->full_name), 0, 1)) ?: 'K' }}
            </div>
        </div>
        @php
            $cashierNavItems = [
                [
                    'label' => 'Input Transaksi',
                    'url' => url('/'),
                    'active' => request()->is('/') || request()->routeIs('kasir.dashboard'),
                    'path' => 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z',
                ],
                [
                    'label' => 'Riwayat Transaksi',
                    'url' => route('kasir.transactions'),
                    'active' => request()->routeIs('kasir.transactions'),
                    'path' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                ],
                [
                    'label' => 'Restock Materai',
                    'url' => route('kasir.stamps'),
                    'active' => request()->routeIs('kasir.stamps'),
                    'path' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
                ],
                [
                    'label' => 'Rekap Harian (EOD)',
                    'url' => route('kasir.eod'),
                    'active' => request()->routeIs('kasir.eod'),
                    'path' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
                ],
                [
                    'label' => 'Ganti Password',
                    'url' => route('kasir.password'),
                    'active' => request()->routeIs('kasir.password*'),
                    'path' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
                ],
            ];
        @endphp
        <nav data-sidebar-nav class="flex-1 px-4 py-4 space-y-2 overflow-y-auto overflow-x-hidden">
            @foreach($cashierNavItems as $item)
                <a
                    href="{{ $item['url'] }}"
                    data-sidebar-item
                    data-sidebar-tooltip="{{ $item['label'] }}"
                    aria-label="{{ $item['label'] }}"
                    class="flex items-center px-4 py-3 {{ $item['active'] ? 'bg-[#FCF7F4] text-[#FF5400] dark:bg-white/20 dark:text-white dark:ring-1 dark:ring-white/25' : 'text-white hover:bg-white/15 dark:hover:bg-white/10' }} rounded-lg font-medium shadow-sm transition-colors"
                >
                    <svg data-sidebar-icon class="w-5 h-5 mr-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['path'] }}"></path></svg>
                    <span data-sidebar-label class="truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
        <div data-sidebar-footer class="p-4 shrink-0">
            <button type="button" onclick="document.getElementById('logoutModal').classList.remove('hidden')" data-sidebar-item data-sidebar-tooltip="Keluar / Tutup Shift" aria-label="Keluar / Tutup Shift" class="flex items-center justify-center px-4 py-2 bg-[#111111]/25 hover:bg-[#111111]/40 dark:bg-black/25 dark:hover:bg-black/40 text-white rounded-lg transition-colors text-sm w-full cursor-pointer">
                <svg data-sidebar-icon class="w-4 h-4 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                <span data-sidebar-label class="truncate">Keluar / Tutup Shift</span>
            </button>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 min-w-0 flex flex-col overflow-hidden relative">
        <header class="h-16 bg-ws-card dark:bg-ws-dark-card border-b border-ws-border dark:border-ws-dark-border flex items-center px-4 sm:px-6 justify-between gap-3 shadow-sm z-0 shrink-0 transition-colors duration-200">
            <div class="flex items-center gap-3 min-w-0">
                <x-sidebar-toggle class="p-2 shrink-0" />
                <h2 class="font-display text-2xl font-extrabold uppercase tracking-tight text-[#111111] dark:text-[#F8EEE8] truncate">@yield('page_title', 'Workspace Kasir')</h2>
            </div>
            <div class="flex items-center space-x-3 sm:space-x-4 shrink-0">
                <x-theme-toggle class="p-2" />
                <div class="text-right hidden sm:block">
                    <p class="text-xs text-stone-500 dark:text-stone-400">Tanggal</p>
                    <p class="text-sm font-semibold text-[#111111] dark:text-[#F8EEE8]">{{ date('d F Y') }}</p>
                </div>
            </div>
        </header>
        
        <div class="flex-1 overflow-auto p-6">
            @yield('cashier_content')
        </div>
    </main>
</div>

<!-- Logout Modal -->
<div id="logoutModal" class="fixed inset-0 z-50 flex items-center justify-center hidden bg-black/40 dark:bg-black/70 backdrop-blur-sm transition-opacity">
    <div class="bg-ws-card dark:bg-ws-dark-card rounded-2xl shadow-lg p-6 max-w-sm w-full mx-4 border border-ws-border dark:border-ws-dark-border">
        <div class="text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 dark:bg-red-500/15 mb-4">
                <svg class="h-6 w-6 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                </svg>
            </div>
            <h3 class="text-lg font-bold text-[#111111] dark:text-[#F8EEE8] mb-2">Konfirmasi Keluar</h3>
            <p class="text-sm text-stone-500 dark:text-stone-400 mb-6">Apakah Anda yakin ingin keluar dan menutup shift kasir?</p>
            <div class="flex justify-center space-x-3">
                <button type="button" onclick="document.getElementById('logoutModal').classList.add('hidden')" class="px-4 py-2 bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border rounded-lg text-sm font-medium text-stone-700 dark:text-stone-200 hover:bg-stone-200/70 dark:hover:bg-[#352c27] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-editorial-orange cursor-pointer">
                    Batal
                </button>
                <form action="{{ route('logout') }}" method="POST" class="inline-block">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-red-600 border border-transparent rounded-lg text-sm font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
