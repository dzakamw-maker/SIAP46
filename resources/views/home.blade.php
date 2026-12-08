@extends('layouts.app')

@section('title', 'SIAP46 | Platform Kasir & Mini Bank Mitra Agen BNI 46 Sekolah')

@section('content')
@php
    $activeTypes = $transactionTypes ?? collect();
    $setorFee = (int) ($activeTypes->firstWhere('code', 'setor_tunai_bni')?->default_admin_fee ?? 2500);
    $ewalletFee = (int) ($activeTypes->firstWhere('code', 'topup_dana')?->default_admin_fee ?? 2000);
    $plnTokenFee = (int) ($activeTypes->firstWhere('code', 'pln_prepaid')?->default_admin_fee ?? 3000);
    $tagihanFee = (int) ($activeTypes->firstWhere('code', 'bpjs')?->default_admin_fee ?? 2500);
    $sppFee = (int) ($activeTypes->firstWhere('code', 'bayar_spp')?->default_admin_fee ?? 2500);
@endphp
<div class="min-h-screen flex flex-col bg-[#F8EEE8] dark:bg-[#14110F] text-[#111111] dark:text-[#F8EEE8] font-sans selection:bg-[#FF5400] selection:text-white antialiased transition-colors duration-200 overflow-x-clip">

    <!-- Top Announcement Strip -->
    <div class="bg-[#111111] text-[#F8EEE8] text-[11px] py-2 px-4 border-b border-[#111111] dark:border-[#F8EEE8]/15">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row justify-between items-center gap-1.5">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#005e6a] text-white">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#FF5400] mr-1.5 animate-pulse"></span>
                    Mitra Resmi Agen46 BNI
                </span>
                <span class="text-[#F8EEE8]/90 font-medium">Unit Mini Bank &amp; Loket Kasir Sekolah • Business Center Lantai 1</span>
            </div>
            <div class="flex items-center gap-3 text-[#F8EEE8]/75">
                <span>Senin–Jumat: <strong class="text-white">07.30 - 15.30 WIB</strong></span>
                <span class="hidden md:inline text-[#FF5400]">•</span>
                <span class="hidden md:inline font-semibold text-[#F8EEE8]">Teaching Factory Akuntansi</span>
            </div>
        </div>
    </div>

    <!-- Editorial Pill Navigation Header -->
    <header class="sticky top-0 z-40 bg-[#F8EEE8]/90 dark:bg-[#14110F]/90 backdrop-blur-md border-b border-[#111111]/10 dark:border-[#F8EEE8]/10 transition-colors duration-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20 gap-4">

                <!-- Left Pill Nav (Desktop) -->
                <nav class="hidden lg:flex items-center gap-1.5">
                    <a href="#beranda" class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#FCF7F4] dark:bg-[#1E1916] border border-[#111111]/12 dark:border-[#F8EEE8]/15 hover:border-[#FF5400] hover:text-[#FF5400] transition-colors">Beranda</a>
                    <a href="#dashboard" class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#FCF7F4] dark:bg-[#1E1916] border border-[#111111]/12 dark:border-[#F8EEE8]/15 hover:border-[#FF5400] hover:text-[#FF5400] transition-colors">Demo POS</a>
                    <a href="#layanan" class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#FCF7F4] dark:bg-[#1E1916] border border-[#111111]/12 dark:border-[#F8EEE8]/15 hover:border-[#FF5400] hover:text-[#FF5400] transition-colors">Daftar Layanan</a>
                    <a href="#tarif" class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#FCF7F4] dark:bg-[#1E1916] border border-[#111111]/12 dark:border-[#F8EEE8]/15 hover:border-[#FF5400] hover:text-[#FF5400] transition-colors">Tarif</a>
                    <a href="#simulasi" class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#FCF7F4] dark:bg-[#1E1916] border border-[#111111]/12 dark:border-[#F8EEE8]/15 hover:border-[#FF5400] hover:text-[#FF5400] transition-colors">Simulasi</a>
                    <a href="#faq" class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#FCF7F4] dark:bg-[#1E1916] border border-[#111111]/12 dark:border-[#F8EEE8]/15 hover:border-[#FF5400] hover:text-[#FF5400] transition-colors">FAQ</a>
                </nav>

                <!-- Center Brand Wordmark -->
                <a href="{{ route('home') }}" class="flex items-center gap-1.5 group shrink-0">
                    <span class="font-display text-3xl font-extrabold tracking-tight uppercase text-[#111111] dark:text-[#F8EEE8]">
                        SIAP<span class="text-[#FF5400]">46</span>
                    </span>
                </a>

                <!-- Right Controls + Signature Pill CTA -->
                <div class="flex items-center gap-2.5 sm:gap-3">
                    <div class="hidden xl:block text-right text-[11px] leading-tight text-[#111111]/70 dark:text-[#F8EEE8]/70 mr-1">
                        <div class="font-bold text-[#111111] dark:text-[#F8EEE8]">Senin–Jumat</div>
                        <div>07.30 – 15.30</div>
                    </div>

                    <x-theme-toggle class="p-2.5 rounded-full border-[#111111]/15 bg-[#FCF7F4] text-[#111111] hover:bg-white dark:bg-[#1E1916] dark:border-[#F8EEE8]/15 dark:text-[#F8EEE8]" />

                    @auth
                        @if(auth()->user()->role && auth()->user()->role->name === 'Admin')
                            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 pl-4 pr-1.5 py-1.5 rounded-full text-xs sm:text-sm font-bold bg-[#111111] text-[#F8EEE8] dark:bg-[#F8EEE8] dark:text-[#111111] hover:bg-[#FF5400] dark:hover:bg-[#FF5400] dark:hover:text-white transition-all group">
                                <span>Panel Admin</span>
                                <span class="w-7 h-7 rounded-full bg-[#FF5400] text-white group-hover:bg-[#111111] flex items-center justify-center transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 17L17 7M17 7H8M17 7v9" /></svg>
                                </span>
                            </a>
                        @elseif(auth()->user()->role && auth()->user()->role->name === 'Kasir')
                            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 pl-4 pr-1.5 py-1.5 rounded-full text-xs sm:text-sm font-bold bg-[#111111] text-[#F8EEE8] dark:bg-[#F8EEE8] dark:text-[#111111] hover:bg-[#FF5400] dark:hover:bg-[#FF5400] dark:hover:text-white transition-all group">
                                <span>Panel Kasir</span>
                                <span class="w-7 h-7 rounded-full bg-[#FF5400] text-white group-hover:bg-[#111111] flex items-center justify-center transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 17L17 7M17 7H8M17 7v9" /></svg>
                                </span>
                            </a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-2.5 pl-4 pr-1.5 py-1.5 rounded-full text-xs sm:text-sm font-bold bg-[#111111] text-[#F8EEE8] dark:bg-[#F8EEE8] dark:text-[#111111] hover:bg-[#FF5400] dark:hover:bg-[#FF5400] dark:hover:text-white transition-all group">
                            <span>Login Petugas</span>
                            <span class="w-7 h-7 rounded-full bg-[#FF5400] text-white group-hover:bg-[#111111] flex items-center justify-center transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 17L17 7M17 7H8M17 7v9" /></svg>
                            </span>
                        </a>
                    @endauth

                    <!-- Mobile Menu Button -->
                    <button type="button" onclick="document.getElementById('mobileMenu').classList.toggle('hidden')" class="lg:hidden p-2 text-[#111111] dark:text-[#F8EEE8] rounded-full border border-[#111111]/15 dark:border-[#F8EEE8]/15 bg-[#FCF7F4] dark:bg-[#1E1916] focus:outline-none cursor-pointer" aria-label="Menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>

            </div>
        </div>

        <!-- Mobile Navigation Menu -->
        <div id="mobileMenu" class="hidden lg:hidden border-t border-[#111111]/10 dark:border-[#F8EEE8]/10 bg-[#FCF7F4] dark:bg-[#1E1916] px-4 pt-3 pb-5 space-y-1.5">
            <a href="#beranda" onclick="document.getElementById('mobileMenu').classList.add('hidden')" class="block px-3.5 py-2 rounded-xl text-sm font-semibold hover:bg-[#FF5400]/10 hover:text-[#FF5400]">Beranda</a>
            <a href="#dashboard" onclick="document.getElementById('mobileMenu').classList.add('hidden')" class="block px-3.5 py-2 rounded-xl text-sm font-semibold hover:bg-[#FF5400]/10 hover:text-[#FF5400]">Demo POS</a>
            <a href="#layanan" onclick="document.getElementById('mobileMenu').classList.add('hidden')" class="block px-3.5 py-2 rounded-xl text-sm font-semibold hover:bg-[#FF5400]/10 hover:text-[#FF5400]">Daftar Layanan</a>
            <a href="#fitur" onclick="document.getElementById('mobileMenu').classList.add('hidden')" class="block px-3.5 py-2 rounded-xl text-sm font-semibold hover:bg-[#FF5400]/10 hover:text-[#FF5400]">Fitur Sistem</a>
            <a href="#tarif" onclick="document.getElementById('mobileMenu').classList.add('hidden')" class="block px-3.5 py-2 rounded-xl text-sm font-semibold hover:bg-[#FF5400]/10 hover:text-[#FF5400]">Tarif Biaya</a>
            <a href="#simulasi" onclick="document.getElementById('mobileMenu').classList.add('hidden')" class="block px-3.5 py-2 rounded-xl text-sm font-semibold hover:bg-[#FF5400]/10 hover:text-[#FF5400]">Simulasi</a>
            <a href="#faq" onclick="document.getElementById('mobileMenu').classList.add('hidden')" class="block px-3.5 py-2 rounded-xl text-sm font-semibold hover:bg-[#FF5400]/10 hover:text-[#FF5400]">FAQ</a>
        </div>
    </header>

    <!-- SECTION 1: HERO EDITORIAL & FLOWING RIBBON -->
    <section id="beranda" class="relative pt-12 pb-20 lg:pt-16 lg:pb-24 overflow-hidden">

        <!-- Flowing Organic Orange Ribbon SVG Backdrop -->
        <svg class="pointer-events-none absolute -right-24 top-28 w-[520px] sm:w-[680px] lg:w-[820px] h-auto text-[#FF5400] opacity-90 dark:opacity-80" viewBox="0 0 800 720" fill="none" aria-hidden="true">
            <path d="M 790 60 C 620 40, 560 210, 680 260 C 770 298, 760 150, 640 165 C 480 185, 420 380, 460 510 C 490 610, 340 690, 120 650 C 40 635, -20 690, -40 720" stroke="currentColor" stroke-width="26" stroke-linecap="round" />
        </svg>

        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Editorial Headline Block with Overlapping Black Sticker Badges -->
            <div class="relative text-center lg:text-left max-w-5xl mx-auto">
                <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-[#005e6a] text-white text-[11px] font-bold uppercase tracking-wider mb-5">
                    <span class="w-2 h-2 rounded-full bg-[#FF5400]"></span>
                    <span>Mitra Resmi Agen46 PT Bank Negara Indonesia (Persero) Tbk</span>
                </div>

                <h1 class="font-display font-extrabold uppercase text-[#FF5400] text-5xl sm:text-7xl lg:text-[5.5rem] leading-[0.9] tracking-tight relative">
                    <span class="block">KASIR &amp; MINI BANK</span>
                    <span class="relative inline-block">
                        AGEN BNI 46
                        <span class="hidden sm:inline-block absolute -top-2 -right-20 md:-right-28 px-3 py-1 rounded-full bg-[#111111] dark:bg-[#F8EEE8] text-[#F8EEE8] dark:text-[#111111] font-sans text-[11px] font-bold normal-case tracking-normal -rotate-3 shadow-md">
                            Teaching Factory
                        </span>
                    </span>
                    <span class="block relative">
                        <span class="relative inline-block">
                            SEKOLAH
                            <span class="hidden sm:inline-block absolute -bottom-1 -left-4 sm:left-auto sm:-right-32 px-3 py-1 rounded-full bg-[#111111] dark:bg-[#F8EEE8] text-[#F8EEE8] dark:text-[#111111] font-sans text-[11px] font-bold normal-case tracking-normal rotate-2 shadow-md">
                                Akurat &amp; Terstandar
                            </span>
                        </span>
                    </span>
                </h1>

                <!-- Mobile Sticker Pills -->
                <div class="flex sm:hidden flex-wrap justify-center gap-2 mt-4">
                    <span class="px-3 py-1 rounded-full bg-[#111111] dark:bg-[#F8EEE8] text-[#F8EEE8] dark:text-[#111111] text-[11px] font-bold -rotate-2">Teaching Factory</span>
                    <span class="px-3 py-1 rounded-full bg-[#111111] dark:bg-[#F8EEE8] text-[#F8EEE8] dark:text-[#111111] text-[11px] font-bold rotate-2">Akurat &amp; Terstandar</span>
                </div>
            </div>

            <!-- Illustration + Editorial Intro Split -->
            <div class="mt-10 lg:mt-6 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center max-w-5xl mx-auto">

                <!-- Custom Line-Art Editorial SVG Illustration (Cashier & Banking Terminal) -->
                <div class="lg:col-span-6 flex justify-center lg:justify-start">
                    <div class="relative w-full max-w-md">
                        <svg viewBox="0 0 460 320" class="w-full h-auto drop-shadow-[6px_8px_0px_rgba(17,17,17,0.9)] dark:drop-shadow-[6px_8px_0px_rgba(255,84,0,0.45)]" fill="none" aria-label="Ilustrasi editorial petugas kasir dan terminal Agen BNI 46 sekolah">
                            <!-- Orange Dynamic Accent Splash -->
                            <path d="M46 190 C30 135, 78 96, 130 112 C166 123, 186 78, 232 94 C272 108, 286 164, 248 205 Z" fill="#FF5400" />

                            <!-- Loket Counter Card -->
                            <rect x="64" y="176" width="332" height="106" rx="18" class="fill-[#FCF7F4] dark:fill-[#1E1916] stroke-[#111111] dark:stroke-[#F8EEE8]" stroke-width="3.5" />
                            <line x1="64" y1="208" x2="396" y2="208" class="stroke-[#111111] dark:stroke-[#F8EEE8]" stroke-width="3" />

                            <!-- Cashier Student Character Left -->
                            <circle cx="152" cy="116" r="34" class="fill-[#F8EEE8] dark:fill-[#2B2420] stroke-[#111111] dark:stroke-[#F8EEE8]" stroke-width="3.5" />
                            <!-- Hair / Glasses -->
                            <path d="M120 112 C122 82, 168 74, 184 98 C166 96, 146 104, 120 112 Z" class="fill-[#111111] dark:fill-[#FF5400]" />
                            <rect x="131" y="109" width="18" height="12" rx="4" class="fill-[#111111] dark:fill-[#F8EEE8]" />
                            <rect x="155" y="109" width="18" height="12" rx="4" class="fill-[#111111] dark:fill-[#F8EEE8]" />
                            <line x1="149" y1="114" x2="155" y2="114" class="stroke-[#111111] dark:stroke-[#F8EEE8]" stroke-width="3" />
                            <path d="M145 133 Q153 139 161 132" class="stroke-[#111111] dark:stroke-[#F8EEE8]" stroke-width="2.5" stroke-linecap="round" />
                            <!-- Shoulders / Uniform -->
                            <path d="M108 176 C112 152, 192 152, 196 176" fill="#005e6a" class="stroke-[#111111] dark:stroke-[#F8EEE8]" stroke-width="3.5" />

                            <!-- EDC / POS Terminal Right -->
                            <rect x="242" y="102" width="108" height="90" rx="12" fill="#111111" class="stroke-[#111111] dark:stroke-[#F8EEE8]" stroke-width="3" />
                            <rect x="253" y="114" width="86" height="42" rx="6" fill="#FF5400" />
                            <text x="296" y="139" text-anchor="middle" fill="#FFFFFF" font-size="13" font-weight="800" font-family="sans-serif">SIAP46 POS</text>
                            <rect x="256" y="164" width="38" height="10" rx="4" fill="#F8EEE8" />
                            <circle cx="328" cy="169" r="6" fill="#005e6a" />

                            <!-- Receipt Paper Popping Out -->
                            <path d="M276 62 H318 V102 H276 Z" class="fill-white dark:fill-[#F8EEE8] stroke-[#111111]" stroke-width="3" />
                            <line x1="284" y1="74" x2="310" y2="74" stroke="#FF5400" stroke-width="3" stroke-linecap="round" />
                            <line x1="284" y1="84" x2="306" y2="84" stroke="#111111" stroke-width="2.5" stroke-linecap="round" />

                            <!-- Counter Details -->
                            <rect x="86" y="226" width="128" height="36" rx="8" fill="#FF5400" class="stroke-[#111111] dark:stroke-[#F8EEE8]" stroke-width="2.5" />
                            <text x="150" y="249" text-anchor="middle" fill="#FFFFFF" font-size="13" font-weight="800" font-family="sans-serif">LOKET AGEN46</text>
                            <rect x="230" y="228" width="144" height="14" rx="5" class="fill-[#111111]/12 dark:fill-[#F8EEE8]/15" />
                            <rect x="230" y="248" width="96" height="12" rx="5" fill="#005e6a" />
                        </svg>
                    </div>
                </div>

                <!-- Right Editorial Copy & Action Pills -->
                <div class="lg:col-span-6 space-y-6 text-center lg:text-left">
                    <div class="space-y-3">
                        <span class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-[#FF5400]">Our Mission • Unit Mini Bank Sekolah</span>
                        <p class="text-lg sm:text-xl font-bold leading-snug text-[#111111] dark:text-[#F8EEE8]">
                            Kelola transaksi perbankan siswa, setor &amp; tarik tunai BNI, transfer, pembayaran tagihan, top-up e-wallet, dan tutup buku harian (EOD) secara akurat.
                        </p>
                        <p class="text-sm text-[#111111]/70 dark:text-[#F8EEE8]/70 leading-relaxed">
                            Dibangun untuk operasional Teaching Factory Kejuruan Akuntansi sesuai standar prosedur layanan Agen BNI 46 dengan pembukuan kas fisik yang presisi.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-center lg:items-start justify-center lg:justify-start gap-3">
                        <a href="{{ route('login') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-3 pl-6 pr-2 py-2.5 rounded-full text-sm font-bold bg-[#FF5400] hover:bg-[#d94600] text-white shadow-[4px_4px_0px_#111111] dark:shadow-[4px_4px_0px_#F8EEE8] transition-all hover:-translate-y-0.5 group">
                            <span>Akses Kasir Agen46</span>
                            <span class="w-8 h-8 rounded-full bg-[#111111] text-white flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                            </span>
                        </a>
                        <a href="#layanan" class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-3 rounded-full text-sm font-bold text-[#111111] dark:text-[#F8EEE8] bg-[#FCF7F4] dark:bg-[#1E1916] hover:bg-white dark:hover:bg-[#29221E] border-2 border-[#111111] dark:border-[#F8EEE8]/40 transition-colors">
                            Daftar Layanan &amp; Tarif
                        </a>
                    </div>
                </div>
            </div>

            <!-- High-Fidelity Desktop Dashboard Preview (Editorial Framed POS) -->
            <div id="dashboard" class="mt-16 sm:mt-20">
                <div class="rounded-3xl border-2 border-[#111111] dark:border-[#F8EEE8]/25 bg-[#FCF7F4] dark:bg-[#1E1916] shadow-[10px_10px_0px_#111111] dark:shadow-[10px_10px_0px_#FF5400] overflow-hidden text-left">

                    <!-- Terminal Window Header -->
                    <div class="bg-[#111111] text-[#F8EEE8] px-4 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-[#FF5400]"></span>
                            <span class="w-3 h-3 rounded-full bg-[#F8EEE8]/40"></span>
                            <span class="w-3 h-3 rounded-full bg-[#005e6a]"></span>
                            <span class="ml-2 text-xs font-bold font-mono text-[#F8EEE8]">bni-agen46.pos/terminal-01</span>
                        </div>
                        <div class="text-[11px] font-semibold flex items-center gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#005e6a] text-white">ID: 46-SMK-JKT</span>
                            <span class="text-[#F8EEE8]/75">Petugas: Siswa Piket Kasir</span>
                        </div>
                    </div>

                    <!-- Dashboard Interior Body -->
                    <div class="p-5 sm:p-7 space-y-6 bg-[#F8EEE8]/65 dark:bg-[#14110F]/80">

                        <!-- Top 4 Summary Metric Cards -->
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="p-4 rounded-2xl bg-[#FCF7F4] dark:bg-[#1E1916] border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 relative overflow-hidden">
                                <div class="absolute top-0 left-0 right-0 h-1.5 bg-[#005e6a]"></div>
                                <div class="text-xs text-[#111111]/65 dark:text-[#F8EEE8]/65 font-semibold">Jam Kerja Operasional</div>
                                <div class="font-display text-3xl font-extrabold text-[#111111] dark:text-[#F8EEE8] mt-1">07.30 - 15.30</div>
                                <div class="text-[11px] text-[#005e6a] dark:text-teal-400 mt-1 font-bold">Senin - Jumat (WIB)</div>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#FCF7F4] dark:bg-[#1E1916] border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 relative overflow-hidden">
                                <div class="absolute top-0 left-0 right-0 h-1.5 bg-[#005e6a]"></div>
                                <div class="text-xs text-[#111111]/65 dark:text-[#F8EEE8]/65 font-semibold">Kas Masuk (Setoran BNI)</div>
                                <div class="font-display text-3xl font-extrabold text-[#111111] dark:text-[#F8EEE8] mt-1">Rp 2.850.000</div>
                                <div class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-1 font-bold">Uang Tunai Laci Kasir</div>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#FCF7F4] dark:bg-[#1E1916] border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 relative overflow-hidden">
                                <div class="absolute top-0 left-0 right-0 h-1.5 bg-[#FF5400]"></div>
                                <div class="text-xs text-[#111111]/65 dark:text-[#F8EEE8]/65 font-semibold">Kas Keluar (Tarik Tunai)</div>
                                <div class="font-display text-3xl font-extrabold text-[#111111] dark:text-[#F8EEE8] mt-1">Rp 900.000</div>
                                <div class="text-[11px] text-[#FF5400] mt-1 font-bold">Debit EDC BNI</div>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#FF5400] text-white border-2 border-[#111111] dark:border-[#FF5400] relative overflow-hidden">
                                <div class="text-xs text-white/85 font-semibold">Status Rekonsiliasi (EOD)</div>
                                <div class="font-display text-3xl font-extrabold text-white mt-1 uppercase">Seimbang</div>
                                <div class="text-[11px] text-white mt-1 font-bold">Selisih: Rp 0 (Cocok)</div>
                            </div>
                        </div>

                        <!-- Split Panel: Chart + Shift Schedule -->
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                            <div class="lg:col-span-7 bg-[#FCF7F4] dark:bg-[#1E1916] p-5 rounded-2xl border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 space-y-4">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <h4 class="text-sm font-bold text-[#111111] dark:text-[#F8EEE8]">Grafik Kepadatan Jam Operasional</h4>
                                        <p class="text-xs text-[#111111]/65 dark:text-[#F8EEE8]/65">Tingkat kunjungan siswa tertinggi terjadi saat jam istirahat sekolah</p>
                                    </div>
                                    <span class="text-[11px] font-bold px-3 py-1 rounded-full bg-[#111111] text-[#F8EEE8] dark:bg-[#FF5400] dark:text-white shrink-0">Real-Time</span>
                                </div>

                                <div class="pt-3">
                                    <svg class="w-full h-44" viewBox="0 0 500 160" fill="none">
                                        <path stroke="#FF5400" d="M 0,130 C 50,130 90,70 140,70 C 190,70 190,95 235,95 C 280,95 295,35 340,35 C 385,35 420,75 500,75" stroke-width="3.5" fill="none" />
                                        <path d="M 0,130 C 50,130 90,70 140,70 C 190,70 190,95 235,95 C 280,95 295,35 340,35 C 385,35 420,75 500,75 L 500,160 L 0,160 Z" fill="url(#editorialChartGradient)" opacity="0.2" />
                                        <defs>
                                            <linearGradient id="editorialChartGradient" x1="0" y1="0" x2="0" y2="1">
                                                <stop offset="0%" stop-color="#FF5400" />
                                                <stop offset="100%" stop-color="#FF5400" stop-opacity="0" />
                                            </linearGradient>
                                        </defs>
                                        <circle class="stroke-[#111111] dark:stroke-[#F8EEE8]" cx="140" cy="70" r="5.5" fill="#005e6a" stroke-width="2.5" />
                                        <circle class="stroke-[#111111] dark:stroke-[#F8EEE8]" cx="340" cy="35" r="6.5" fill="#FF5400" stroke-width="2.5" />
                                        <circle class="stroke-[#111111] dark:stroke-[#F8EEE8]" cx="500" cy="75" r="5.5" fill="#111111" stroke-width="2.5" />
                                    </svg>
                                    <div class="flex flex-wrap justify-between gap-2 text-[11px] text-[#111111]/65 dark:text-[#F8EEE8]/65 pt-2 border-t border-[#111111]/10 dark:border-[#F8EEE8]/10 font-semibold">
                                        <span>07.00 (Buka)</span>
                                        <span class="font-bold text-[#005e6a] dark:text-teal-400">09.45 (Istirahat 1)</span>
                                        <span class="font-bold text-[#FF5400]">12.00 (Puncak Istirahat 2)</span>
                                        <span>15.00 (EOD)</span>
                                    </div>
                                </div>
                            </div>

                            <div class="lg:col-span-5 bg-[#FCF7F4] dark:bg-[#1E1916] p-5 rounded-2xl border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 space-y-3">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-sm font-bold text-[#111111] dark:text-[#F8EEE8]">Jadwal Jam Kerja Loket</h4>
                                    <span class="text-xs text-[#005e6a] dark:text-teal-400 font-bold">Senin - Jumat</span>
                                </div>

                                <div class="space-y-2.5 text-xs">
                                    <div class="p-3 rounded-xl bg-[#F8EEE8] dark:bg-[#14110F] border border-[#111111]/12 dark:border-[#F8EEE8]/15 flex items-center justify-between gap-2">
                                        <div>
                                            <div class="font-bold text-[#111111] dark:text-[#F8EEE8]">Sesi Pagi (Sebelum Masuk)</div>
                                            <div class="text-[11px] text-[#111111]/65 dark:text-[#F8EEE8]/65">Buka laci kasir &amp; layanan awal siswa</div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="font-bold text-[#005e6a] dark:text-teal-400">07.30 - 09.45</div>
                                            <span class="text-[10px] text-emerald-700 dark:text-emerald-400 font-bold">Aktif</span>
                                        </div>
                                    </div>

                                    <div class="p-3 rounded-xl bg-[#FF5400]/10 dark:bg-[#FF5400]/15 border border-[#FF5400]/30 flex items-center justify-between gap-2">
                                        <div>
                                            <div class="font-bold text-[#111111] dark:text-[#F8EEE8]">Sesi Istirahat 1 &amp; 2 (Puncak)</div>
                                            <div class="text-[11px] text-[#111111]/70 dark:text-[#F8EEE8]/70">Waktu utama transaksi siswa &amp; guru</div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="font-bold text-[#111111] dark:text-[#F8EEE8]">09.45 - 13.00</div>
                                            <span class="text-[10px] text-[#FF5400] font-extrabold uppercase">Padat</span>
                                        </div>
                                    </div>

                                    <div class="p-3 rounded-xl bg-[#F8EEE8] dark:bg-[#14110F] border border-[#111111]/12 dark:border-[#F8EEE8]/15 flex items-center justify-between gap-2">
                                        <div>
                                            <div class="font-bold text-[#111111] dark:text-[#F8EEE8]">Sesi Sore &amp; Tutup Buku (EOD)</div>
                                            <div class="text-[11px] text-[#111111]/65 dark:text-[#F8EEE8]/65">Hitung kas fisik &amp; verifikasi guru</div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="font-bold text-[#111111] dark:text-[#F8EEE8]">13.00 - 15.30</div>
                                            <span class="text-[10px] text-[#111111]/60 dark:text-[#F8EEE8]/60 font-bold">Rekap</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>

                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- SECTION 2: SERVICE TICKER / STRIP -->
    <section class="py-10 border-y-2 border-[#111111]/10 dark:border-[#F8EEE8]/10 bg-[#FCF7F4] dark:bg-[#1E1916]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-5">
            <p class="text-[11px] font-extrabold uppercase tracking-[0.18em] text-[#111111]/60 dark:text-[#F8EEE8]/60">
                Melayani Negeri, Kebanggaan Bangsa • Jaringan Layanan Resmi Agen BNI 46
            </p>
            <div class="flex flex-wrap items-center justify-center gap-4 sm:gap-8 text-sm font-bold">
                <span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-[#FF5400]"></span> Bank BNI (Agen46)</span>
                <span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-[#005e6a]"></span> PLN Listrik</span>
                <span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-[#FF5400]"></span> BPJS Kesehatan</span>
                <span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-[#005e6a]"></span> DANA &amp; ShopeePay</span>
                <span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-[#FF5400]"></span> GoPay &amp; OVO</span>
                <span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-[#005e6a]"></span> Bea Meterai 10rb</span>
                <span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full bg-[#FF5400]"></span> Pulsa All Operator</span>
            </div>
        </div>
    </section>

    <!-- SECTION 3: BOLD ORANGE TRANSPARENCY & ESTIMATION BANNER -->
    <section class="py-16">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-[#FF5400] text-white p-8 sm:p-12 text-center space-y-6 border-2 border-[#111111] shadow-[8px_8px_0px_#111111] dark:shadow-[8px_8px_0px_#F8EEE8] relative overflow-hidden">

                <!-- Subtle Ribbon Motif -->
                <svg class="pointer-events-none absolute inset-0 w-full h-full opacity-15" viewBox="0 0 900 320" fill="none" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M-40 260 C120 40, 260 320, 440 140 C600 -20, 740 280, 940 70" stroke="#FFFFFF" stroke-width="24" stroke-linecap="round" />
                </svg>

                <div class="relative space-y-2">
                    <span class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider bg-[#111111] text-[#F8EEE8] px-3.5 py-1 rounded-full">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#FF5400]"></span>
                        Pencarian Cepat Tarif Loket Agen46
                    </span>
                    <h2 class="font-display text-4xl sm:text-5xl font-extrabold uppercase tracking-tight text-white">Transparansi Tarif &amp; Simulasi Transaksi</h2>
                    <p class="text-white/90 text-sm max-w-lg mx-auto">
                        Cek estimasi biaya administrasi perbankan BNI dan pembayaran tagihan sebelum bertransaksi di loket sekolah.
                    </p>
                </div>

                <div class="relative flex justify-center">
                    <a href="#simulasi" class="inline-flex items-center gap-3 pl-6 pr-2 py-2.5 rounded-full text-sm font-bold text-[#F8EEE8] bg-[#111111] hover:bg-black shadow-md transition-transform hover:-translate-y-0.5">
                        <span>Buka Kalkulator Simulasi Biaya</span>
                        <span class="w-8 h-8 rounded-full bg-[#FF5400] text-white flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                        </span>
                    </a>
                </div>

                <div class="relative pt-2 flex flex-wrap items-center justify-center gap-2 text-xs">
                    <span class="text-white/80 font-semibold">Layanan Populer:</span>
                    <span class="bg-white text-[#111111] px-3 py-1 rounded-full font-bold">Setor Tunai BNI (Rp {{ number_format($setorFee, 0, ',', '.') }})</span>
                    <span class="bg-white/15 backdrop-blur-xs px-3 py-1 rounded-full border border-white/25 text-white font-semibold">Top Up DANA (Rp {{ number_format($ewalletFee, 0, ',', '.') }})</span>
                    <span class="bg-white/15 backdrop-blur-xs px-3 py-1 rounded-full border border-white/25 text-white font-semibold">Token PLN (Rp {{ number_format($plnTokenFee, 0, ',', '.') }})</span>
                    <span class="bg-white/15 backdrop-blur-xs px-3 py-1 rounded-full border border-white/25 text-white font-semibold">Bayar SPP (Rp {{ number_format($sppFee, 0, ',', '.') }})</span>
                    <span class="bg-white/15 backdrop-blur-xs px-3 py-1 rounded-full border border-white/25 text-white font-semibold">Materai (Rp {{ number_format($stampSellingPrice ?? 11000, 0, ',', '.') }})</span>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 4: ALTERNATING EDITORIAL FEATURE ROWS -->
    <section id="fitur" class="py-20 border-t border-[#111111]/10 dark:border-[#F8EEE8]/10 bg-[#FCF7F4] dark:bg-[#1E1916]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-20">

            <div class="text-center max-w-2xl mx-auto space-y-3">
                <span class="inline-block text-[11px] font-extrabold uppercase tracking-wider text-white bg-[#005e6a] px-3.5 py-1 rounded-full">Standar Industri Perbankan</span>
                <h2 class="font-display text-4xl sm:text-5xl font-extrabold uppercase tracking-tight text-[#111111] dark:text-[#F8EEE8]">Operasional Mini Bank Sekolah yang Handal</h2>
                <p class="text-[#111111]/70 dark:text-[#F8EEE8]/70 text-sm sm:text-base">Memadukan ketertiban akuntansi perbankan BNI dengan antarmuka kasir Teaching Factory yang cepat dan mudah dipahami.</p>
            </div>

            <!-- Row 1 -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-6 space-y-4 text-left">
                    <span class="inline-block px-3 py-1 rounded-full bg-[#111111] text-[#F8EEE8] dark:bg-[#F8EEE8] dark:text-[#111111] text-[11px] font-bold uppercase tracking-wider">01 // Layanan Terpadu Agen46</span>
                    <h3 class="font-display text-3xl sm:text-4xl font-extrabold uppercase text-[#111111] dark:text-[#F8EEE8]">Multi-Channel POS Kasir Terstandar</h3>
                    <p class="text-[#111111]/75 dark:text-[#F8EEE8]/75 text-sm leading-relaxed">
                        Mendukung input kilat seluruh spektrum layanan Agen46: setor tunai ke rekening BNI, transfer bank, tarik tunai kartu debit, pengisian e-wallet, dan pembelian token listrik dalam satu antarmuka kasir cepat.
                    </p>
                    <div class="pt-1 text-xs font-bold text-[#FF5400] flex items-center gap-2">
                        <span>Pencatatan instan dengan validasi nomor rekening</span> &rarr;
                    </div>
                </div>
                <div class="lg:col-span-6 bg-[#F8EEE8] dark:bg-[#14110F] p-6 rounded-3xl border-2 border-[#111111]/15 dark:border-[#F8EEE8]/15 text-left space-y-3">
                    <div class="flex items-center justify-between text-xs font-bold text-[#111111]/60 dark:text-[#F8EEE8]/60 uppercase">
                        <span>Simulasi Input Kasir</span>
                        <span class="text-[#005e6a] dark:text-teal-400">Mitra Agen46</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#FCF7F4] dark:bg-[#1E1916] border border-[#111111]/12 dark:border-[#F8EEE8]/15 space-y-2 text-xs">
                        <div class="flex justify-between font-bold">
                            <span>Layanan: Setor Tunai Rekening BNI</span>
                            <span>Rp 250.000</span>
                        </div>
                        <div class="flex justify-between text-[#111111]/65 dark:text-[#F8EEE8]/65">
                            <span>Biaya Admin Resmi Loket:</span>
                            <span>Rp 2.500</span>
                        </div>
                        <div class="pt-2 border-t border-[#111111]/12 dark:border-[#F8EEE8]/15 flex justify-between font-black text-sm">
                            <span>Total Diterima Kasir:</span>
                            <span class="text-[#FF5400]">Rp 252.500</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 2 -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-6 lg:order-1 bg-[#F8EEE8] dark:bg-[#14110F] p-6 rounded-3xl border-2 border-[#111111]/15 dark:border-[#F8EEE8]/15 text-left space-y-3">
                    <div class="flex items-center justify-between text-xs font-bold text-[#111111]/60 dark:text-[#F8EEE8]/60 uppercase">
                        <span>Struk PDF Standar Agen46</span>
                        <span class="text-[#FF5400] font-bold">Format 80mm</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#FCF7F4] dark:bg-[#1E1916] border border-[#111111]/12 dark:border-[#F8EEE8]/15 space-y-1 font-mono text-[11px]">
                        <div class="text-center font-bold border-b border-dashed border-[#111111]/25 dark:border-[#F8EEE8]/25 pb-2 mb-2">
                            *** MITRA RESMI AGEN46 BNI ***<br>
                            UNIT MINI BANK SEKOLAH<br>
                            <span class="text-[10px] opacity-65">ID AGEN: 46-SMK-JKT-01</span>
                        </div>
                        <div class="flex justify-between"><span>No. Reff:</span><span>BNI-2026-88129</span></div>
                        <div class="flex justify-between"><span>Tanggal:</span><span>01/10/2026 10:14</span></div>
                        <div class="flex justify-between"><span>Layanan:</span><span>Setor Tunai BNI</span></div>
                        <div class="flex justify-between"><span>Petugas:</span><span>Kasir Siswa (Shift 1)</span></div>
                        <div class="flex justify-between font-bold text-[#005e6a] dark:text-teal-400 pt-2 border-t border-dashed border-[#111111]/25 dark:border-[#F8EEE8]/25 mt-2">
                            <span>STATUS:</span><span>BERHASIL / LUNAS</span>
                        </div>
                    </div>
                </div>
                <div class="lg:col-span-6 lg:order-2 space-y-4 text-left">
                    <span class="inline-block px-3 py-1 rounded-full bg-[#111111] text-[#F8EEE8] dark:bg-[#F8EEE8] dark:text-[#111111] text-[11px] font-bold uppercase tracking-wider">02 // Bukti Sah Industri</span>
                    <h3 class="font-display text-3xl sm:text-4xl font-extrabold uppercase text-[#111111] dark:text-[#F8EEE8]">Unduh Bukti Struk PDF Agen46</h3>
                    <p class="text-[#111111]/75 dark:text-[#F8EEE8]/75 text-sm leading-relaxed">
                        Setiap transaksi yang berhasil langsung dilengkapi unduhan struk PDF 80mm berformat perbankan dengan identitas Agen BNI 46 sekolah, nomor transaksi unik, dan rincian pembayaran untuk dicetak atau dibagikan sebagai bukti sah bagi siswa maupun guru.
                    </p>
                    <div class="pt-1 text-xs font-bold text-[#FF5400] flex items-center gap-2">
                        <span>Memenuhi standar audit transaksi keuangan</span> &rarr;
                    </div>
                </div>
            </div>

            <!-- Row 3 -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-6 space-y-4 text-left">
                    <span class="inline-block px-3 py-1 rounded-full bg-[#111111] text-[#F8EEE8] dark:bg-[#F8EEE8] dark:text-[#111111] text-[11px] font-bold uppercase tracking-wider">03 // Rekonsiliasi &amp; Audit</span>
                    <h3 class="font-display text-3xl sm:text-4xl font-extrabold uppercase text-[#111111] dark:text-[#F8EEE8]">Tutup Buku Harian (End of Day / EOD)</h3>
                    <p class="text-[#111111]/75 dark:text-[#F8EEE8]/75 text-sm leading-relaxed">
                        Memastikan perputaran uang kas laci fisik selalu cocok 100% dengan mutasi sistem. Di akhir shift, siswa merekap fisik uang kas dan Guru Pembimbing melakukan verifikasi serta persetujuan resmi.
                    </p>
                    <div class="pt-1 text-xs font-bold text-[#FF5400] flex items-center gap-2">
                        <span>Pencegahan selisih kas dan pembiasaan etika perbankan</span> &rarr;
                    </div>
                </div>
                <div class="lg:col-span-6 bg-[#F8EEE8] dark:bg-[#14110F] p-6 rounded-3xl border-2 border-[#111111]/15 dark:border-[#F8EEE8]/15 text-left space-y-3">
                    <div class="flex items-center justify-between text-xs font-bold text-[#111111]/60 dark:text-[#F8EEE8]/60 uppercase">
                        <span>Verifikasi EOD Pembimbing</span>
                        <span class="text-emerald-700 dark:text-emerald-400">Seimbang</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-[#FCF7F4] dark:bg-[#1E1916] border border-[#111111]/12 dark:border-[#F8EEE8]/15 space-y-2 text-xs">
                        <div class="flex justify-between items-center pb-2 border-b border-[#111111]/10 dark:border-[#F8EEE8]/10">
                            <span class="opacity-70">Saldo Pembukuan Sistem:</span>
                            <span class="font-bold">Rp 1.650.000</span>
                        </div>
                        <div class="flex justify-between items-center pb-2 border-b border-[#111111]/10 dark:border-[#F8EEE8]/10">
                            <span class="opacity-70">Uang Fisik Laci Dihitung:</span>
                            <span class="font-bold">Rp 1.650.000</span>
                        </div>
                        <div class="flex justify-between items-center font-bold pt-1">
                            <span>Status Selisih Kas:</span>
                            <span class="text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/70 px-2.5 py-0.5 rounded-full border border-emerald-200 dark:border-emerald-800/60 text-[11px]">✓ Rp 0 (Disetujui Guru)</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- SECTION 5: DAFTAR LAYANAN KATALOG -->
    <section id="layanan" class="py-20 border-t border-[#111111]/10 dark:border-[#F8EEE8]/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="text-center max-w-2xl mx-auto mb-14 space-y-3">
                <span class="inline-block text-[11px] font-extrabold uppercase tracking-wider text-white bg-[#FF5400] px-3.5 py-1 rounded-full">Katalog Lengkap</span>
                <h2 class="font-display text-4xl sm:text-5xl font-extrabold uppercase tracking-tight text-[#111111] dark:text-[#F8EEE8]">Daftar Layanan Transaksi Sekolah</h2>
                <p class="text-[#111111]/70 dark:text-[#F8EEE8]/70 text-sm">Layanan perbankan Agen BNI 46 dan pembayaran tagihan resmi siap dilayani di loket sekolah.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 text-left">

                <div class="p-7 rounded-3xl bg-[#FCF7F4] dark:bg-[#1E1916] border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 hover:border-[#FF5400] transition-colors space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-[#111111] text-[#F8EEE8] dark:bg-[#FF5400] dark:text-white flex items-center justify-center font-display text-xl font-extrabold">01</div>
                    <h4 class="font-bold text-lg">Setor &amp; Tarik Tunai BNI</h4>
                    <p class="text-xs text-[#111111]/70 dark:text-[#F8EEE8]/70 leading-relaxed">Setor uang tabungan siswa ke rekening BNI atau tarik tunai via kartu debit resmi tanpa perlu keluar gerbang sekolah.</p>
                </div>

                <div class="p-7 rounded-3xl bg-[#FCF7F4] dark:bg-[#1E1916] border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 hover:border-[#FF5400] transition-colors space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-[#111111] text-[#F8EEE8] dark:bg-[#FF5400] dark:text-white flex items-center justify-center font-display text-xl font-extrabold">02</div>
                    <h4 class="font-bold text-lg">Transfer Antar Bank</h4>
                    <p class="text-xs text-[#111111]/70 dark:text-[#F8EEE8]/70 leading-relaxed">Kirim uang langsung ke bank lain (BCA, BRI, Mandiri, BSI) secara real-time melalui jaringan interbank BNI.</p>
                </div>

                <div class="p-7 rounded-3xl bg-[#FCF7F4] dark:bg-[#1E1916] border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 hover:border-[#FF5400] transition-colors space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-[#111111] text-[#F8EEE8] dark:bg-[#FF5400] dark:text-white flex items-center justify-center font-display text-xl font-extrabold">03</div>
                    <h4 class="font-bold text-lg">Top-Up Dompet Digital</h4>
                    <p class="text-xs text-[#111111]/70 dark:text-[#F8EEE8]/70 leading-relaxed">Pengisian saldo DANA, ShopeePay, GoPay, dan OVO cepat cukup sebutkan nomor HP terdaftar.</p>
                </div>

                <div class="p-7 rounded-3xl bg-[#FCF7F4] dark:bg-[#1E1916] border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 hover:border-[#FF5400] transition-colors space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-[#111111] text-[#F8EEE8] dark:bg-[#FF5400] dark:text-white flex items-center justify-center font-display text-xl font-extrabold">04</div>
                    <h4 class="font-bold text-lg">Token Listrik &amp; PLN</h4>
                    <p class="text-xs text-[#111111]/70 dark:text-[#F8EEE8]/70 leading-relaxed">Beli token listrik PLN prabayar (20rb s/d 1jt) atau pelunasan tagihan listrik pascabayar keluarga.</p>
                </div>

                <div class="p-7 rounded-3xl bg-[#FCF7F4] dark:bg-[#1E1916] border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 hover:border-[#FF5400] transition-colors space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-[#111111] text-[#F8EEE8] dark:bg-[#FF5400] dark:text-white flex items-center justify-center font-display text-xl font-extrabold">05</div>
                    <h4 class="font-bold text-lg">BPJS &amp; Tagihan Utilitas</h4>
                    <p class="text-xs text-[#111111]/70 dark:text-[#F8EEE8]/70 leading-relaxed">Pembayaran iuran BPJS Kesehatan dan tagihan air PDAM tepat waktu untuk kemudahan warga sekolah.</p>
                </div>

                <div class="p-7 rounded-3xl bg-[#FCF7F4] dark:bg-[#1E1916] border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 hover:border-[#FF5400] transition-colors space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-[#005e6a] text-white flex items-center justify-center font-display text-xl font-extrabold">06</div>
                    <h4 class="font-bold text-lg">Bayar SPP &amp; Bea Meterai Rp {{ number_format($stampSellingPrice ?? 11000, 0, ',', '.') }}</h4>
                    <p class="text-xs text-[#111111]/70 dark:text-[#F8EEE8]/70 leading-relaxed">Pembayaran SPP siswa melalui Virtual Account BNI (98844565 + NIS) dan penyediaan materai fisik resmi untuk berkas PKL maupun administrasi.</p>
                </div>

            </div>

        </div>
    </section>

    <!-- SECTION 6: PRICING / TARIF 3-CARD -->
    <section id="tarif" class="py-20 border-t border-[#111111]/10 dark:border-[#F8EEE8]/10 bg-[#FCF7F4] dark:bg-[#1E1916]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-4 mb-14">
            <span class="inline-block text-[11px] font-extrabold uppercase tracking-wider text-[#F8EEE8] bg-[#111111] dark:bg-[#F8EEE8] dark:text-[#111111] px-3.5 py-1 rounded-full">Biaya Administrasi Resmi</span>
            <h2 class="font-display text-4xl sm:text-5xl font-extrabold uppercase tracking-tight text-[#111111] dark:text-[#F8EEE8]">Tarif Layanan Bersahabat &amp; Transparan</h2>
            <p class="text-[#111111]/70 dark:text-[#F8EEE8]/70 text-sm max-w-xl mx-auto">Tarif resmi standar Agen BNI 46 tanpa biaya tersembunyi untuk seluruh siswa dan guru.</p>
        </div>

        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-7 items-stretch text-left">

                <!-- Card 1: Featured Bold Orange Card -->
                <div class="rounded-3xl p-8 bg-[#FF5400] text-white border-2 border-[#111111] shadow-[8px_8px_0px_#111111] dark:shadow-[8px_8px_0px_#F8EEE8] flex flex-col justify-between space-y-6">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase text-white/85">Kategori 01</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-[#111111] text-[#F8EEE8]">RESMI AGEN46</span>
                        </div>
                        <h4 class="text-xl font-bold text-white">Layanan Perbankan BNI</h4>
                        <div class="flex items-baseline gap-1.5">
                            <span class="font-display text-5xl font-extrabold text-white">Rp {{ number_format($setorFee, 0, ',', '.') }}</span>
                            <span class="text-xs text-white/85">/ transaksi</span>
                        </div>
                        <p class="text-xs text-white/90 leading-relaxed">Setor tunai ke rekening BNI atau tarik tunai via kartu debit resmi.</p>

                        <div class="pt-4 border-t border-white/25 space-y-2.5 text-xs text-white">
                            <div class="flex items-center gap-2"><span class="font-black">✓</span> Setor Tunai Rekening BNI</div>
                            <div class="flex items-center gap-2"><span class="font-black">✓</span> Tarik Tunai Kartu Debit BNI</div>
                            <div class="flex items-center gap-2"><span class="font-black">✓</span> Cetak Struk Bukti PDF</div>
                        </div>
                    </div>
                    <a href="#simulasi" class="w-full py-3 rounded-full text-center text-xs font-bold text-[#111111] bg-white hover:bg-[#F8EEE8] transition-colors">
                        Simulasi Transaksi
                    </a>
                </div>

                <!-- Card 2 -->
                <div class="rounded-3xl p-8 bg-[#F8EEE8] dark:bg-[#14110F] border-2 border-[#111111]/15 dark:border-[#F8EEE8]/15 flex flex-col justify-between space-y-6">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase opacity-60">Kategori 02</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#005e6a] text-white">POPULER</span>
                        </div>
                        <h4 class="text-xl font-bold">Dompet Digital &amp; E-Wallet</h4>
                        <div class="flex items-baseline gap-1.5">
                            <span class="font-display text-5xl font-extrabold">Rp {{ number_format($ewalletFee, 0, ',', '.') }}</span>
                            <span class="text-xs opacity-60">/ transaksi</span>
                        </div>
                        <p class="text-xs opacity-75 leading-relaxed">Top-up saldo DANA, ShopeePay, GoPay, dan pulsa semua operator masuk seketika.</p>

                        <div class="pt-4 border-t border-[#111111]/10 dark:border-[#F8EEE8]/10 space-y-2.5 text-xs opacity-85">
                            <div class="flex items-center gap-2"><span class="text-[#005e6a] dark:text-teal-400 font-black">✓</span> DANA, ShopeePay, GoPay</div>
                            <div class="flex items-center gap-2"><span class="text-[#005e6a] dark:text-teal-400 font-black">✓</span> Pulsa Semua Operator Seluler</div>
                            <div class="flex items-center gap-2"><span class="text-[#005e6a] dark:text-teal-400 font-black">✓</span> Saldo Masuk Hitungan Detik</div>
                        </div>
                    </div>
                    <a href="#simulasi" class="w-full py-3 rounded-full text-center text-xs font-bold bg-[#111111] text-[#F8EEE8] dark:bg-[#F8EEE8] dark:text-[#111111] hover:bg-[#FF5400] dark:hover:bg-[#FF5400] dark:hover:text-white transition-colors">
                        Simulasi Transaksi
                    </a>
                </div>

                <!-- Card 3 -->
                <div class="rounded-3xl p-8 bg-[#F8EEE8] dark:bg-[#14110F] border-2 border-[#111111]/15 dark:border-[#F8EEE8]/15 flex flex-col justify-between space-y-6">
                    <div class="space-y-4">
                        <div class="text-xs font-bold uppercase opacity-60">Kategori 03</div>
                        <h4 class="text-xl font-bold">Tagihan, SPP &amp; Materai</h4>
                        <div class="flex items-baseline gap-1.5 flex-wrap">
                            <span class="font-display text-5xl font-extrabold">Rp {{ number_format($tagihanFee, 0, ',', '.') }}</span>
                            <span class="text-xs opacity-60">+ Materai {{ number_format($stampSellingPrice ?? 11000, 0, ',', '.') }}</span>
                        </div>
                        <p class="text-xs opacity-75 leading-relaxed">Pembayaran tagihan PLN, BPJS, PDAM, SPP sekolah, dan pembelian materai.</p>

                        <div class="pt-4 border-t border-[#111111]/10 dark:border-[#F8EEE8]/10 space-y-2.5 text-xs opacity-85">
                            <div class="flex items-center gap-2"><span class="text-[#005e6a] dark:text-teal-400 font-black">✓</span> Token PLN, BPJS &amp; Bayar SPP</div>
                            <div class="flex items-center gap-2"><span class="text-[#005e6a] dark:text-teal-400 font-black">✓</span> Tarif Resmi Terkelola Admin</div>
                            <div class="flex items-center gap-2"><span class="text-[#005e6a] dark:text-teal-400 font-black">✓</span> Materai Resmi Rp {{ number_format($stampSellingPrice ?? 11000, 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <a href="#simulasi" class="w-full py-3 rounded-full text-center text-xs font-bold bg-[#111111] text-[#F8EEE8] dark:bg-[#F8EEE8] dark:text-[#111111] hover:bg-[#FF5400] dark:hover:bg-[#FF5400] dark:hover:text-white transition-colors">
                        Simulasi Transaksi
                    </a>
                </div>

            </div>
        </div>
    </section>

    <!-- SECTION 7: INTERACTIVE FEE SIMULATOR -->
    <section id="simulasi" class="py-20 border-t border-[#111111]/10 dark:border-[#F8EEE8]/10">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="text-center space-y-2 mb-12">
                <span class="inline-block text-[11px] font-extrabold uppercase tracking-wider text-white bg-[#005e6a] px-3.5 py-1 rounded-full">Kalkulator Interaktif</span>
                <h2 class="font-display text-4xl sm:text-5xl font-extrabold uppercase tracking-tight text-[#111111] dark:text-[#F8EEE8]">Simulasi Biaya &amp; Total Bayar</h2>
                <p class="text-[#111111]/70 dark:text-[#F8EEE8]/70 text-sm">Hitung estimasi total yang perlu disiapkan sebelum datang ke loket Agen BNI 46 sekolah.</p>
            </div>

            <div class="bg-[#FCF7F4] dark:bg-[#1E1916] rounded-3xl p-6 sm:p-8 border-2 border-[#111111] dark:border-[#F8EEE8]/25 shadow-[8px_8px_0px_#111111] dark:shadow-[8px_8px_0px_#FF5400]">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-center text-left">

                    <div class="space-y-5">
                        <div>
                            <label for="serviceType" class="block text-xs font-bold uppercase tracking-wider mb-2">Pilih Layanan</label>
                            <select id="serviceType" onchange="updateSimulation()" class="w-full bg-[#F8EEE8] dark:bg-[#14110F] border-2 border-[#111111]/15 dark:border-[#F8EEE8]/20 text-sm rounded-xl focus:ring-[#FF5400] focus:border-[#FF5400] block p-3.5 font-semibold">
                                @forelse($activeTypes as $serviceType)
                                    @php
                                        $isMateraiType = $serviceType->isMaterai();
                                        $isTarikType = $serviceType->isTarikTunai();
                                        $isSppType = $serviceType->isSpp();
                                        $defaultNote = $serviceType->description ?: match (true) {
                                            $isMateraiType => 'Harga materai di loket Rp '.number_format($stampSellingPrice ?? 11000, 0, ',', '.').' / keping.',
                                            $isTarikType => 'Tarik tunai lewat mesin EDC menggunakan kartu debit BNI Anda.',
                                            $isSppType => 'Pembayaran SPP sekolah via VA BNI (98844565 + NIS). Sebutkan NIS siswa.',
                                            default => 'Layanan resmi Agen46 Sekolah. Siapkan identitas tujuan dan nominal transaksi.',
                                        };
                                    @endphp
                                    <option
                                        value="{{ $serviceType->code }}"
                                        data-fee="{{ $isMateraiType ? 0 : (int) $serviceType->default_admin_fee }}"
                                        data-note="{{ $defaultNote }}"
                                        @if($isMateraiType) data-price="{{ $stampSellingPrice ?? 11000 }}" @endif
                                    >
                                        {{ $serviceType->name }}
                                    </option>
                                @empty
                                    <option value="setor_tunai_bni" data-fee="2500" data-note="Layanan resmi Agen46. Bawa uang tunai & sebutkan nomor rekening BNI tujuan.">Setor Tunai BNI</option>
                                    <option value="materai" data-fee="0" data-price="{{ $stampSellingPrice ?? 11000 }}" data-note="Harga materai di loket Rp {{ number_format($stampSellingPrice ?? 11000, 0, ',', '.') }} / keping.">Materai</option>
                                @endforelse
                            </select>
                        </div>

                        <div>
                            <label for="simAmount" class="block text-xs font-bold uppercase tracking-wider mb-2">Nominal Uang Transaksi (Rp)</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center opacity-55 font-bold text-sm">Rp</span>
                                <input type="text" inputmode="numeric" data-thousand-format id="simAmount" value="50000" oninput="updateSimulation()" class="w-full bg-[#F8EEE8] dark:bg-[#14110F] border-2 border-[#111111]/15 dark:border-[#F8EEE8]/20 text-sm rounded-xl focus:ring-[#FF5400] focus:border-[#FF5400] block pl-10 p-3.5 font-bold" placeholder="50.000">
                            </div>
                        </div>
                    </div>

                    <!-- Live Calculation Card -->
                    <div class="bg-[#F8EEE8] dark:bg-[#14110F] p-6 rounded-2xl border-2 border-[#111111]/15 dark:border-[#F8EEE8]/20 space-y-4">
                        <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider">
                            <span class="text-[#005e6a] dark:text-teal-400">Kalkulasi Pembayaran</span>
                            <span class="text-[#FF5400]">Loket Agen46</span>
                        </div>

                        <div class="space-y-2.5 text-sm">
                            <div class="flex justify-between items-center opacity-80">
                                <span>Nominal Layanan:</span>
                                <span id="resAmount" class="font-semibold">Rp 50.000</span>
                            </div>
                            <div class="flex justify-between items-center opacity-80">
                                <span>Biaya Admin Loket:</span>
                                <span id="resFee" class="font-bold text-[#005e6a] dark:text-teal-400">Rp 2.500</span>
                            </div>
                            <div class="pt-3 border-t border-[#111111]/12 dark:border-[#F8EEE8]/15 flex justify-between items-center text-base">
                                <span class="font-bold">Total Dibayarkan:</span>
                                <span id="resTotal" class="font-display text-3xl font-extrabold text-[#FF5400]">Rp 52.500</span>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-[#FCF7F4] dark:bg-[#1E1916] border border-[#111111]/10 dark:border-[#F8EEE8]/15 text-xs">
                            <span class="font-bold text-[#005e6a] dark:text-teal-400 block mb-0.5">Petunjuk Transaksi:</span>
                            <p id="resNote" class="opacity-80 leading-relaxed">
                                Layanan resmi Agen46. Bawa uang tunai pas &amp; sebutkan nomor rekening tujuan ke petugas loket.
                            </p>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </section>

    <!-- SECTION 8: FAQ ACCORDION -->
    <section id="faq" class="py-20 border-t border-[#111111]/10 dark:border-[#F8EEE8]/10 bg-[#FCF7F4] dark:bg-[#1E1916]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12 text-center">

            <div class="space-y-2">
                <span class="inline-block text-[11px] font-extrabold uppercase tracking-wider text-[#F8EEE8] bg-[#111111] dark:bg-[#F8EEE8] dark:text-[#111111] px-3.5 py-1 rounded-full">FAQ</span>
                <h2 class="font-display text-4xl sm:text-5xl font-extrabold uppercase tracking-tight">Frequently Asked Questions</h2>
                <p class="opacity-70 text-sm">Pertanyaan umum seputar loket kemitraan Agen BNI 46 dan sistem SIAP46.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-left">
                <details class="group rounded-2xl bg-[#F8EEE8] dark:bg-[#14110F] border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 p-5 [&_summary::-webkit-details-marker]:hidden" open>
                    <summary class="flex items-center justify-between cursor-pointer font-bold text-sm">
                        <span>Apa itu loket Mitra Agen BNI 46 di sekolah?</span>
                        <span class="ml-4 shrink-0 rounded-full bg-[#111111] text-[#F8EEE8] dark:bg-[#FF5400] dark:text-white p-1.5 group-open:-rotate-180 transition-transform">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                        </span>
                    </summary>
                    <p class="mt-3 text-xs opacity-75 leading-relaxed">
                        Loket Agen46 adalah kemitraan resmi dengan PT Bank Negara Indonesia (Persero) Tbk untuk menghadirkan layanan perbankan langsung di sekolah. Dikelola oleh siswa kejuruan sebagai sarana praktik kerja nyata (Teaching Factory) dengan pengawasan guru.
                    </p>
                </details>

                <details class="group rounded-2xl bg-[#F8EEE8] dark:bg-[#14110F] border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 p-5 [&_summary::-webkit-details-marker]:hidden">
                    <summary class="flex items-center justify-between cursor-pointer font-bold text-sm">
                        <span>Apakah siswa non-nasabah BNI bisa bertransaksi?</span>
                        <span class="ml-4 shrink-0 rounded-full bg-[#111111] text-[#F8EEE8] dark:bg-[#FF5400] dark:text-white p-1.5 group-open:-rotate-180 transition-transform">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                        </span>
                    </summary>
                    <p class="mt-3 text-xs opacity-75 leading-relaxed">
                        Tentu saja bisa! Seluruh transaksi seperti pembayaran token PLN, iuran BPJS, top-up e-wallet (DANA, ShopeePay, GoPay), pulsa, dan pembelian meterai dapat dilayani langsung dengan pembayaran tunai (cash).
                    </p>
                </details>

                <details class="group rounded-2xl bg-[#F8EEE8] dark:bg-[#14110F] border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 p-5 [&_summary::-webkit-details-marker]:hidden">
                    <summary class="flex items-center justify-between cursor-pointer font-bold text-sm">
                        <span>Apakah setiap transaksi langsung mendapatkan bukti struk?</span>
                        <span class="ml-4 shrink-0 rounded-full bg-[#111111] text-[#F8EEE8] dark:bg-[#FF5400] dark:text-white p-1.5 group-open:-rotate-180 transition-transform">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                        </span>
                    </summary>
                    <p class="mt-3 text-xs opacity-75 leading-relaxed">
                        Ya. Setelah transaksi diproses, kasir langsung memperoleh tombol unduh Struk PDF berformat 80mm (serta akses unduh ulang di riwayat transaksi hari ini) berisi identitas Agen46, nomor transaksi, waktu transaksi, dan rincian nominal pembayaran.
                    </p>
                </details>

                <details class="group rounded-2xl bg-[#F8EEE8] dark:bg-[#14110F] border-2 border-[#111111]/12 dark:border-[#F8EEE8]/15 p-5 [&_summary::-webkit-details-marker]:hidden">
                    <summary class="flex items-center justify-between cursor-pointer font-bold text-sm">
                        <span>Kapan waktu operasional loket di sekolah?</span>
                        <span class="ml-4 shrink-0 rounded-full bg-[#111111] text-[#F8EEE8] dark:bg-[#FF5400] dark:text-white p-1.5 group-open:-rotate-180 transition-transform">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                        </span>
                    </summary>
                    <p class="mt-3 text-xs opacity-75 leading-relaxed">
                        Loket beroperasi Senin - Jumat pukul 07.30 - 15.30 WIB di Business Center Lantai 1. Siswa dapat bertransaksi sebelum pelajaran dimulai, saat istirahat 1 &amp; 2, atau setelah jam pulang sekolah.
                    </p>
                </details>
            </div>

        </div>
    </section>

    <!-- SECTION 9: SIGNATURE FULL-BLEED ORANGE FOOTER (TWO 26 STYLE) -->
    <footer class="relative bg-[#FF5400] text-[#F8EEE8] pt-16 pb-6 overflow-hidden border-t-2 border-[#111111]">

        <!-- Subtle Background Squiggle Pattern -->
        <svg class="pointer-events-none absolute inset-0 w-full h-full opacity-12" viewBox="0 0 1200 500" fill="none" preserveAspectRatio="none" aria-hidden="true">
            <path d="M-40 160 C120 40, 220 260, 380 120 C520 0, 620 280, 780 140 C920 10, 1040 240, 1240 100" stroke="#FFFFFF" stroke-width="22" stroke-linecap="round" />
            <path d="M140 340 C280 220, 420 440, 580 300 C720 180, 880 420, 1120 260" stroke="#FFFFFF" stroke-width="18" stroke-linecap="round" />
        </svg>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-10 text-left">

                <!-- Left Headline & CTA -->
                <div class="md:col-span-5 space-y-5">
                    <h3 class="font-display text-4xl sm:text-5xl font-extrabold uppercase leading-[0.95] text-white">
                        Catat sekali.<br>Rekonsiliasi tepat.
                    </h3>
                    <div>
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-3 pl-5 pr-1.5 py-1.5 rounded-full text-xs font-bold bg-[#111111] text-[#F8EEE8] hover:bg-black transition-colors">
                            <span>Masuk Sistem Kasir</span>
                            <span class="w-7 h-7 rounded-full bg-[#FF5400] text-white flex items-center justify-center">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 17L17 7M17 7H8M17 7v9" /></svg>
                            </span>
                        </a>
                    </div>
                    <div class="text-xs text-white/85 space-y-0.5 pt-2">
                        <div class="uppercase tracking-wider text-[10px] font-bold text-white/70">Unit Teaching Factory</div>
                        <div class="font-semibold">Business Center Lantai 1 • Mitra Resmi Agen46 BNI</div>
                    </div>
                </div>

                <!-- Menu Columns -->
                <div class="md:col-span-3 space-y-6">
                    <div>
                        <h5 class="text-[11px] font-bold uppercase tracking-wider text-white/75 mb-3">Navigasi Utama</h5>
                        <ul class="space-y-2 text-xs font-semibold text-white">
                            <li><a href="#beranda" class="hover:underline">Beranda</a></li>
                            <li><a href="#dashboard" class="hover:underline">Demo Antarmuka POS</a></li>
                            <li><a href="#layanan" class="hover:underline">Daftar Layanan</a></li>
                            <li><a href="#fitur" class="hover:underline">Fitur Sistem</a></li>
                        </ul>
                    </div>
                </div>

                <div class="md:col-span-2 space-y-6">
                    <div>
                        <h5 class="text-[11px] font-bold uppercase tracking-wider text-white/75 mb-3">Operasional</h5>
                        <ul class="space-y-2 text-xs font-semibold text-white">
                            <li><a href="#tarif" class="hover:underline">Tarif Biaya Layanan</a></li>
                            <li><a href="#simulasi" class="hover:underline">Simulasi Biaya</a></li>
                            <li><a href="#faq" class="hover:underline">FAQ</a></li>
                        </ul>
                    </div>
                </div>

                <div class="md:col-span-2 space-y-6">
                    <div>
                        <h5 class="text-[11px] font-bold uppercase tracking-wider text-white/75 mb-3">Jam Loket</h5>
                        <ul class="space-y-2 text-xs font-semibold text-white">
                            <li>Senin – Jumat</li>
                            <li>07.30 – 15.30 WIB</li>
                            <li class="text-white/80 font-normal">Khusus Petugas &amp; Pembimbing</li>
                        </ul>
                    </div>
                </div>

            </div>

            <div class="pt-4 border-t border-white/25 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 text-[11px] text-white/85">
                <span>&copy; {{ date('Y') }} SIAP46 • Kemitraan Agen46 PT Bank Negara Indonesia (Persero) Tbk.</span>
                <span class="font-semibold">Teal #005e6a (Identitas BNI) • Oranye #FF5400 &amp; Krem #F8EEE8</span>
            </div>

            <!-- Giant Brand Wordmark -->
            <div class="select-none overflow-hidden pt-2">
                <div class="font-display font-extrabold uppercase tracking-tighter text-[#F8EEE8] text-[22vw] sm:text-[17vw] lg:text-[14rem] leading-[0.78] text-center">
                    SIAP46
                </div>
            </div>
        </div>
    </footer>

</div>

<!-- Interactive Calculator Script -->
<script>
function formatRupiah(num) {
    return 'Rp ' + Number(num).toLocaleString('id-ID');
}

function updateSimulation() {
    const select = document.getElementById('serviceType');
    if (!select) return;
    const selectedOption = select.options[select.selectedIndex];
    const fee = parseInt(selectedOption.getAttribute('data-fee') || '0', 10);
    const fixedPrice = selectedOption.getAttribute('data-price');
    const note = selectedOption.getAttribute('data-note') || '';

    const amountInput = document.getElementById('simAmount');
    let amount = window.parseThousand ? window.parseThousand(amountInput.value) : (parseInt(String(amountInput.value || '0').replace(/\D+/g, ''), 10) || 0);

    if (fixedPrice) {
        amount = parseInt(fixedPrice, 10);
        amountInput.value = window.formatThousand ? window.formatThousand(fixedPrice) : fixedPrice;
        amountInput.setAttribute('disabled', 'disabled');
    } else {
        amountInput.removeAttribute('disabled');
    }

    const total = amount + fee;

    document.getElementById('resAmount').textContent = formatRupiah(amount);
    document.getElementById('resFee').textContent = fee > 0 ? formatRupiah(fee) : 'Gratis';
    document.getElementById('resTotal').textContent = formatRupiah(total);
    document.getElementById('resNote').textContent = note;
}

document.addEventListener('DOMContentLoaded', function() {
    updateSimulation();
});
</script>
@endsection
