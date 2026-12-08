@extends('layouts.app')

@section('content')
<div class="flex h-screen overflow-hidden bg-ws-canvas dark:bg-ws-dark-canvas transition-colors duration-200">
    <!-- Mobile Sidebar Backdrop -->
    <div data-sidebar-backdrop onclick="window.toggleSidebar && window.toggleSidebar(false)" aria-hidden="true" class="fixed inset-0 z-30 bg-black/40 dark:bg-black/60 backdrop-blur-[1px] opacity-0 invisible pointer-events-none transition-all duration-200 md:hidden"></div>

    <!-- Sidebar -->
    <aside id="appSidebar" data-sidebar class="w-64 shrink-0 bg-[#005e6a] dark:bg-[#004750] text-white flex flex-col border-r border-transparent dark:border-teal-900/60 transition-all duration-200 ease-in-out">
        <div data-sidebar-header class="h-16 px-4 flex items-center justify-between md:justify-center border-b border-teal-700 dark:border-white/10 shrink-0">
            <a href="{{ url('/') }}" data-sidebar-tooltip="Agen BNI Admin" aria-label="Agen BNI Admin" class="flex items-center justify-center">
                <h1 data-sidebar-expanded-only class="text-xl font-bold whitespace-nowrap">Agen BNI Admin</h1>
                <span data-sidebar-collapsed-only aria-hidden="true" class="hidden items-center justify-center w-9 h-9 rounded-lg bg-teal-900/80 dark:bg-white/15 text-sm font-bold tracking-tight text-white border border-teal-600/60 dark:border-white/20">46</span>
            </a>
            <button type="button" onclick="window.toggleSidebar && window.toggleSidebar(false)" aria-label="Tutup Sidebar" title="Tutup Sidebar" class="md:hidden p-1.5 rounded-lg text-teal-100 hover:text-white hover:bg-teal-700 dark:hover:bg-white/10 transition-colors cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        @php
            $navFolders = [
                [
                    'key' => 'laporan-keuangan',
                    'label' => 'Laporan & Keuangan',
                    'paths' => [
                        'M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z',
                        'M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z',
                    ],
                    'items' => [
                        [
                            'label' => 'Laporan Transaksi',
                            'url' => route('admin.transactions'),
                            'active' => request()->routeIs('admin.transactions'),
                            'paths' => ['M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                        ],
                        [
                            'label' => 'Laporan Keuangan',
                            'url' => route('admin.finance'),
                            'active' => request()->routeIs('admin.finance*'),
                            'paths' => ['M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                        ],
                        [
                            'label' => 'Rekap Harian (EOD)',
                            'url' => route('admin.eod'),
                            'active' => request()->routeIs('admin.eod*'),
                            'paths' => ['M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
                        ],
                    ],
                ],
                [
                    'key' => 'operasional',
                    'label' => 'Operasional',
                    'paths' => ['M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                    'items' => [
                        [
                            'label' => 'Stok Materai',
                            'url' => route('admin.stamps'),
                            'active' => request()->routeIs('admin.stamps*'),
                            'paths' => ['M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
                        ],
                        [
                            'label' => 'Rekap Presensi',
                            'url' => route('admin.attendance'),
                            'active' => request()->routeIs('admin.attendance'),
                            'paths' => ['M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
                        ],
                    ],
                ],
                [
                    'key' => 'master-data',
                    'label' => 'Master Data',
                    'paths' => ['M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4'],
                    'items' => [
                        [
                            'label' => 'Layanan & Tarif',
                            'url' => route('admin.services'),
                            'active' => request()->routeIs('admin.services*'),
                            'paths' => ['M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
                        ],
                        [
                            'label' => 'Kelola Nasabah',
                            'url' => route('admin.customers'),
                            'active' => request()->routeIs('admin.customers*'),
                            'paths' => ['M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
                        ],
                        [
                            'label' => 'Kelola User',
                            'url' => route('admin.users'),
                            'active' => request()->routeIs('admin.users*'),
                            'paths' => [
                                'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z',
                                'M15 12a3 3 0 11-6 0 3 3 0 016 0z',
                            ],
                        ],
                    ],
                ],
            ];
        @endphp
        <nav id="adminSidebarNav" data-sidebar-nav class="flex-1 px-3 py-5 space-y-1.5 overflow-y-auto overflow-x-hidden">
            <a href="{{ url('/') }}" data-sidebar-item data-sidebar-tooltip="Dashboard" aria-label="Dashboard" class="flex items-center px-3 py-2.5 {{ request()->is('/') || request()->routeIs('admin.dashboard') ? 'bg-teal-900 dark:bg-white/15 text-white dark:ring-1 dark:ring-white/20' : 'hover:bg-teal-700 dark:hover:bg-white/10' }} rounded-lg transition-colors">
                <svg data-sidebar-icon class="w-5 h-5 mr-2.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                <span data-sidebar-label class="truncate">Dashboard</span>
            </a>

            @foreach($navFolders as $folder)
                @php
                    $isFolderActive = collect($folder['items'])->contains('active', true);
                @endphp
                <div>
                    <button
                        type="button"
                        data-sidebar-item
                        data-sidebar-tooltip="{{ $folder['label'] }}"
                        aria-label="{{ $folder['label'] }}"
                        data-folder-toggle="{{ $folder['key'] }}"
                        aria-expanded="{{ $isFolderActive ? 'true' : 'false' }}"
                        aria-controls="sidebar-folder-{{ $folder['key'] }}"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-semibold transition-colors cursor-pointer {{ $isFolderActive ? 'bg-teal-900/50 dark:bg-white/10 text-white' : 'text-teal-50/90 hover:bg-teal-700/80 hover:text-white dark:hover:bg-white/10' }}"
                    >
                        <span class="flex items-center min-w-0">
                            <svg data-sidebar-icon class="w-5 h-5 mr-2.5 shrink-0 text-teal-200 dark:text-teal-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                @foreach($folder['paths'] as $path)
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $path }}"></path>
                                @endforeach
                            </svg>
                            <span data-sidebar-label class="truncate">{{ $folder['label'] }}</span>
                        </span>
                        <svg data-folder-chevron class="w-4 h-4 ml-2 shrink-0 text-teal-200/80 transition-transform duration-150 {{ $isFolderActive ? 'rotate-90' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </button>

                    <div
                        id="sidebar-folder-{{ $folder['key'] }}"
                        data-folder-panel="{{ $folder['key'] }}"
                        data-folder-active="{{ $isFolderActive ? 'true' : 'false' }}"
                        class="mt-1 ml-3.5 pl-2.5 border-l-2 border-teal-400/50 dark:border-white/25 space-y-1 {{ $isFolderActive ? '' : 'hidden' }}"
                    >
                        @foreach($folder['items'] as $item)
                            <a
                                href="{{ $item['url'] }}"
                                data-sidebar-item
                                data-sidebar-tooltip="{{ $item['label'] }}"
                                aria-label="{{ $item['label'] }}"
                                class="flex items-center px-3 py-2 text-sm rounded-lg transition-colors {{ $item['active'] ? 'bg-teal-900 dark:bg-white/15 text-white font-medium dark:ring-1 dark:ring-white/20' : 'text-teal-100 hover:bg-teal-700 hover:text-white dark:hover:bg-white/10' }}"
                            >
                                <svg data-sidebar-icon class="w-4 h-4 mr-2.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    @foreach($item['paths'] as $path)
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $path }}"></path>
                                    @endforeach
                                </svg>
                                <span data-sidebar-label class="truncate">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>
        <script>
            (function () {
                const storageKey = 'siap46-admin-sidebar-folders';
                const nav = document.getElementById('adminSidebarNav');
                if (!nav) return;

                function readState() {
                    try {
                        const raw = localStorage.getItem(storageKey);
                        if (!raw) return {};
                        const parsed = JSON.parse(raw);
                        return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
                    } catch (e) {
                        return {};
                    }
                }

                function saveState(state) {
                    try {
                        localStorage.setItem(storageKey, JSON.stringify(state));
                    } catch (e) {}
                }

                function setFolderOpen(key, open) {
                    const btn = nav.querySelector('[data-folder-toggle="' + key + '"]');
                    const panel = nav.querySelector('[data-folder-panel="' + key + '"]');
                    if (!btn || !panel) return;

                    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                    panel.classList.toggle('hidden', !open);

                    const chevron = btn.querySelector('[data-folder-chevron]');
                    if (chevron) chevron.classList.toggle('rotate-90', open);
                }

                const state = readState();

                nav.querySelectorAll('[data-folder-panel]').forEach(function (panel) {
                    const key = panel.getAttribute('data-folder-panel');
                    const isActive = panel.getAttribute('data-folder-active') === 'true';
                    setFolderOpen(key, isActive || state[key] === true);
                });

                nav.querySelectorAll('[data-folder-toggle]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const key = btn.getAttribute('data-folder-toggle');
                        const nextOpen = btn.getAttribute('aria-expanded') !== 'true';
                        setFolderOpen(key, nextOpen);
                        state[key] = nextOpen;
                        saveState(state);
                    });
                });
            })();
        </script>
        <div data-sidebar-footer class="p-4 border-t border-teal-700 dark:border-white/10 space-y-1 shrink-0">
            <a href="{{ route('admin.password') }}" data-sidebar-item data-sidebar-tooltip="Ganti Password" aria-label="Ganti Password" class="flex items-center px-4 py-2 {{ request()->routeIs('admin.password*') ? 'bg-teal-900 dark:bg-white/15 text-white' : 'hover:bg-teal-700 dark:hover:bg-white/10' }} rounded transition-colors text-sm w-full">
                <svg data-sidebar-icon class="w-4 h-4 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                <span data-sidebar-label class="truncate">Ganti Password</span>
            </a>
            <button type="button" onclick="document.getElementById('logoutModal').classList.remove('hidden')" data-sidebar-item data-sidebar-tooltip="Logout" aria-label="Logout" class="flex items-center px-4 py-2 hover:bg-teal-700 dark:hover:bg-white/10 rounded transition-colors text-sm w-full text-left cursor-pointer">
                <svg data-sidebar-icon class="w-4 h-4 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                <span data-sidebar-label class="truncate">Logout</span>
            </button>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 min-w-0 flex flex-col overflow-hidden">
        <header class="h-16 bg-ws-card dark:bg-ws-dark-card border-b border-ws-border dark:border-ws-dark-border flex items-center px-4 sm:px-6 justify-between gap-3 shrink-0 transition-colors duration-200">
            <div class="flex items-center gap-3 min-w-0">
                <x-sidebar-toggle class="p-2 shrink-0" />
                <h2 class="font-display text-2xl font-extrabold uppercase tracking-tight text-[#111111] dark:text-[#F8EEE8] truncate">@yield('page_title', 'Dashboard')</h2>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <x-theme-toggle class="p-2" />
                <span class="hidden sm:inline text-sm font-medium text-stone-600 dark:text-stone-300">Halo, {{ auth()->user()->full_name }}</span>
                <img class="h-8 w-8 rounded-full bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border" src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->full_name) }}&background=005e6a&color=fff" alt="Profile">
            </div>
        </header>
        
        <div class="flex-1 overflow-auto p-6">
            @yield('admin_content')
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
            <h3 class="text-lg font-bold text-[#111111] dark:text-[#F8EEE8] mb-2">Konfirmasi Logout</h3>
            <p class="text-sm text-stone-500 dark:text-stone-400 mb-6">Apakah Anda yakin ingin keluar dari aplikasi?</p>
            <div class="flex justify-center space-x-3">
                <button type="button" onclick="document.getElementById('logoutModal').classList.add('hidden')" class="px-4 py-2 bg-ws-muted dark:bg-ws-dark-muted border border-ws-border dark:border-ws-dark-border rounded-lg text-sm font-medium text-stone-700 dark:text-stone-200 hover:bg-stone-200/70 dark:hover:bg-[#352c27] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-bni-teal cursor-pointer">
                    Batal
                </button>
                <form action="{{ route('logout') }}" method="POST" class="inline-block">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-red-600 border border-transparent rounded-lg text-sm font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 cursor-pointer">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/2.2.2/css/dataTables.dataTables.min.css">
<style>
    .dt-container {
        font-size: 0.875rem;
        color: #292524;
    }
    .dark .dt-container {
        color: #f8eee8;
    }
    .dt-container .dt-search input,
    .dt-container .dt-length select {
        border: 1px solid #d6ccc4;
        border-radius: 0.5rem;
        padding: 0.375rem 0.625rem;
        font-size: 0.875rem;
        background-color: #f8eee8;
        color: #111111;
        outline: none;
    }
    .dark .dt-container .dt-search input,
    .dark .dt-container .dt-length select {
        border-color: #332a24;
        background-color: #14110f;
        color: #f8eee8;
    }
    .dt-container .dt-length select {
        min-width: 4.25rem;
    }
    .dt-container .dt-search input:focus,
    .dt-container .dt-length select:focus {
        border-color: #005e6a;
        box-shadow: 0 0 0 2px rgba(0, 94, 106, 0.22);
    }
    .dt-container table.dataTable {
        border-collapse: collapse !important;
        width: 100% !important;
    }
    .dt-container table.dataTable thead th,
    .dt-container table.dataTable tfoot th,
    .dt-container table.dataTable th.dt-type-numeric,
    .dt-container table.dataTable td.dt-type-numeric,
    .dt-container table.dataTable th.dt-type-date,
    .dt-container table.dataTable td.dt-type-date {
        text-align: inherit;
    }
    .dt-container table.dataTable th.text-left,
    .dt-container table.dataTable td.text-left {
        text-align: left;
    }
    .dt-container table.dataTable th.text-center,
    .dt-container table.dataTable td.text-center {
        text-align: center;
    }
    .dt-container table.dataTable th.text-right,
    .dt-container table.dataTable td.text-right {
        text-align: right;
    }
    .dt-container table.dataTable thead > tr > th,
    .dt-container table.dataTable thead > tr > td,
    .dt-container table.dataTable tbody > tr > th,
    .dt-container table.dataTable tbody > tr > td,
    .dt-container table.dataTable tfoot > tr > th,
    .dt-container table.dataTable tfoot > tr > td {
        padding: 0.75rem 1rem;
    }
    .dt-container table.dataTable thead th {
        border-bottom: 1px solid #e5dcd5 !important;
    }
    .dark .dt-container table.dataTable thead th {
        border-bottom-color: #332a24 !important;
    }
    .dt-container table.dataTable tbody tr {
        background-color: transparent !important;
    }
    .dt-container table.dataTable tbody td {
        border-bottom: 1px solid #efe7e0;
    }
    .dark .dt-container table.dataTable tbody td {
        border-bottom-color: #29221e;
    }
    .dt-container .dt-paging .dt-paging-button {
        border-radius: 0.5rem !important;
        border: 1px solid transparent !important;
        padding: 0.3rem 0.7rem !important;
        margin: 0 2px !important;
        color: #44403c !important;
    }
    .dark .dt-container .dt-paging .dt-paging-button {
        color: #d6ccc4 !important;
    }
    .dt-container .dt-paging .dt-paging-button.current,
    .dt-container .dt-paging .dt-paging-button.current:hover {
        background: #005e6a !important;
        color: #ffffff !important;
        border-color: #005e6a !important;
    }
    .dt-container .dt-paging .dt-paging-button:hover:not(.disabled):not(.current) {
        background: #f8eee8 !important;
        color: #111111 !important;
    }
    .dark .dt-container .dt-paging .dt-paging-button:hover:not(.disabled):not(.current) {
        background: #29221e !important;
        color: #f8eee8 !important;
    }
    .dt-container .dt-info,
    .dt-container .dt-length label,
    .dt-container .dt-search label {
        font-size: 0.75rem;
        color: #78716c;
    }
    .dark .dt-container .dt-info,
    .dark .dt-container .dt-length label,
    .dark .dt-container .dt-search label {
        color: #a8a29e;
    }
</style>
@endpush

@prepend('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.2.2/js/dataTables.min.js"></script>
<script>
    window.dtIndonesianLang = {
        search: 'Cari:',
        lengthMenu: 'Tampilkan _MENU_ data',
        info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
        infoEmpty: 'Menampilkan 0 dari 0 data',
        infoFiltered: '(disaring dari _MAX_ total data)',
        zeroRecords: 'Tidak ada data yang sesuai',
        emptyTable: 'Belum ada data tersedia',
        processing: 'Memuat data...',
        paginate: {
            first: 'Awal',
            last: 'Akhir',
            next: 'Berikutnya',
            previous: 'Sebelumnya'
        }
    };

    window.initAdminDataTable = function (selector, options) {
        const defaults = {
            language: window.dtIndonesianLang,
            pageLength: 15,
            lengthMenu: [[10, 15, 20, 25, 50, 100], [10, 15, 20, 25, 50, 100]],
            responsive: false,
            autoWidth: false,
        };
        return $(selector).DataTable(Object.assign({}, defaults, options || {}));
    };
</script>
@endprepend
