@props(['excelUrl', 'pdfUrl', 'formId' => null])

<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2 shrink-0']) }}>
    <a
        href="{{ $excelUrl }}"
        @if($formId) data-export-form="{{ $formId }}" @endif
        class="inline-flex items-center px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium shadow-sm whitespace-nowrap transition-colors"
    >
        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        Export Excel
    </a>

    <a
        href="{{ $pdfUrl }}"
        @if($formId) data-export-form="{{ $formId }}" @endif
        class="inline-flex items-center px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-sm font-medium shadow-sm whitespace-nowrap transition-colors"
    >
        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
        </svg>
        Export PDF
    </a>
</div>

@once
<script>
    document.addEventListener('click', function (event) {
        const link = event.target.closest('a[data-export-form]');
        if (!link) {
            return;
        }
        const form = document.getElementById(link.getAttribute('data-export-form'));
        if (!form) {
            return;
        }
        const url = new URL(link.href, window.location.origin);
        url.search = '';
        for (const [key, value] of new FormData(form).entries()) {
            if (typeof value === 'string' && value.trim() !== '') {
                url.searchParams.set(key, value.trim());
            }
        }
        link.href = url.toString();
    });
</script>
@endonce
