@props(['label' => false])

<button
    type="button"
    data-theme-toggle
    onclick="window.toggleTheme && window.toggleTheme()"
    aria-label="Ganti ke Mode Gelap"
    title="Ganti ke Mode Gelap"
    aria-pressed="false"
    {{ $attributes->merge([
        'class' => 'inline-flex items-center justify-center gap-2 rounded-xl border border-ws-border bg-ws-muted/80 text-stone-700 hover:text-[#111111] hover:bg-ws-muted dark:border-ws-dark-border dark:bg-ws-dark-muted dark:text-stone-300 dark:hover:text-[#F8EEE8] dark:hover:bg-[#352c27] transition-colors cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#FF5400]/35 dark:focus:ring-teal-400/40',
    ]) }}
>
    <svg class="w-4 h-4 dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
    </svg>
    <svg class="w-4 h-4 hidden dark:block text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
    </svg>
    @if($label)
        <span class="text-xs font-semibold dark:hidden">Gelap</span>
        <span class="text-xs font-semibold hidden dark:inline">Terang</span>
    @endif
</button>
