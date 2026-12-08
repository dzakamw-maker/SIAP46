<button
    type="button"
    data-sidebar-toggle
    onclick="window.toggleSidebar && window.toggleSidebar()"
    aria-label="Tutup Sidebar"
    title="Tutup Sidebar"
    aria-expanded="true"
    aria-controls="appSidebar"
    {{ $attributes->merge([
        'class' => 'inline-flex items-center justify-center rounded-xl border border-ws-border bg-ws-muted/80 text-stone-700 hover:text-[#111111] hover:bg-ws-muted dark:border-ws-dark-border dark:bg-ws-dark-muted dark:text-stone-300 dark:hover:text-[#F8EEE8] dark:hover:bg-[#352c27] transition-colors cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#005e6a]/40 dark:focus:ring-teal-400/40',
    ]) }}
>
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <rect x="3" y="4" width="18" height="16" rx="2" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 4v16" />
    </svg>
</button>
