@extends('layouts.app')

@section('title', 'Login - Mitra Agen BNI 46 Sekolah')

@section('content')
<div class="relative min-h-screen flex items-center justify-center bg-[#F8EEE8] dark:bg-[#14110F] text-[#111111] dark:text-[#F8EEE8] px-4 py-10 transition-colors duration-200 overflow-hidden">

    <!-- Flowing Organic Ribbon Accent -->
    <svg class="pointer-events-none fixed inset-0 w-full h-full opacity-20 dark:opacity-15" viewBox="0 0 1200 800" fill="none" preserveAspectRatio="none" aria-hidden="true">
        <path d="M-80 620 C160 440, 260 720, 480 540 C680 380, 760 600, 980 280 C1080 140, 1180 160, 1280 90" stroke="#FF5400" stroke-width="26" stroke-linecap="round" />
    </svg>

    <div class="relative max-w-md w-full bg-[#FCF7F4] dark:bg-[#1E1916] rounded-3xl border-2 border-[#111111] dark:border-[#F8EEE8]/25 shadow-[8px_8px_0px_#111111] dark:shadow-[8px_8px_0px_#FF5400] p-8 sm:p-10 overflow-hidden">

        <x-theme-toggle class="absolute top-5 right-5 p-2 rounded-full border-[#111111]/15 bg-[#F8EEE8] text-[#111111] hover:bg-white dark:bg-[#14110F] dark:border-[#F8EEE8]/20 dark:text-[#F8EEE8]" />

        <div class="text-center mb-8">
            <h1 class="font-display text-5xl font-extrabold uppercase tracking-tight text-[#111111] dark:text-[#F8EEE8]">
                SIAP<span class="text-[#FF5400]">46</span>
            </h1>
            <div class="inline-flex items-center gap-1.5 mt-2 px-3 py-1 rounded-full bg-[#005e6a] text-white text-[11px] font-bold uppercase tracking-wider">
                <span class="w-1.5 h-1.5 rounded-full bg-[#FF5400]"></span>
                Mitra Resmi Agen BNI 46
            </div>
            <p class="text-[#111111]/65 dark:text-[#F8EEE8]/65 text-xs font-medium mt-3">Silakan masuk menggunakan akun Anda</p>
        </div>

        <form action="{{ route('login') }}" method="POST">
            @csrf

            @if($errors->any())
                <div class="mb-5 p-3.5 rounded-2xl bg-red-50 dark:bg-red-500/15 border-2 border-red-300 dark:border-red-500/40 text-red-700 dark:text-red-300 text-xs font-semibold">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="mb-4">
                <label for="username" class="block mb-2 text-xs font-bold uppercase tracking-wider text-[#111111] dark:text-[#F8EEE8]">Username</label>
                <input type="text" id="username" name="username" value="{{ old('username') }}" class="bg-[#F8EEE8] dark:bg-[#14110F] border-2 border-[#111111]/15 dark:border-[#F8EEE8]/20 text-[#111111] dark:text-[#F8EEE8] placeholder-[#111111]/40 dark:placeholder-[#F8EEE8]/40 text-sm rounded-xl focus:ring-[#FF5400] focus:border-[#FF5400] block w-full p-3 font-medium transition-colors" placeholder="Masukkan username" required autofocus>
            </div>

            <div class="mb-6">
                <label for="password" class="block mb-2 text-xs font-bold uppercase tracking-wider text-[#111111] dark:text-[#F8EEE8]">Password</label>
                <div class="relative">
                    <input type="password" id="password" name="password" class="bg-[#F8EEE8] dark:bg-[#14110F] border-2 border-[#111111]/15 dark:border-[#F8EEE8]/20 text-[#111111] dark:text-[#F8EEE8] placeholder-[#111111]/40 dark:placeholder-[#F8EEE8]/40 text-sm rounded-xl focus:ring-[#FF5400] focus:border-[#FF5400] block w-full p-3 pr-10 font-medium transition-colors" placeholder="••••••••" required>
                    <button type="button" onclick="const p = document.getElementById('password'); const icon = this.querySelector('svg'); if(p.type === 'password'){ p.type = 'text'; icon.innerHTML = '<path stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'2\' d=\'M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21\'/>'; } else { p.type = 'password'; icon.innerHTML = '<path stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'2\' d=\'M15 12a3 3 0 11-6 0 3 3 0 016 0z\' /><path stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'2\' d=\'M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z\' />'; }" class="absolute inset-y-0 right-0 flex items-center pr-3 text-[#111111]/45 dark:text-[#F8EEE8]/50 hover:text-[#FF5400] focus:outline-none cursor-pointer" aria-label="Tampilkan atau sembunyikan password">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="w-full inline-flex items-center justify-center gap-3 text-white bg-[#FF5400] hover:bg-[#d94600] focus:ring-4 focus:outline-none focus:ring-[#FF5400]/30 font-bold rounded-full text-sm px-6 py-3.5 shadow-[4px_4px_0px_#111111] dark:shadow-[4px_4px_0px_#F8EEE8] transition-all hover:-translate-y-0.5 cursor-pointer">
                <span>Masuk ke Sistem Kasir</span>
                <span class="w-6 h-6 rounded-full bg-[#111111] text-white flex items-center justify-center">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                </span>
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-[#111111]/10 dark:border-[#F8EEE8]/10 text-center">
            <a href="{{ route('home') }}" class="text-xs font-bold text-[#005e6a] hover:text-[#FF5400] dark:text-teal-400 dark:hover:text-[#FF5400] inline-flex items-center gap-1.5 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Kembali ke Beranda
            </a>
        </div>

    </div>
</div>
@endsection
