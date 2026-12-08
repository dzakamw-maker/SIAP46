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
        data-pdf-export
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
<div
    id="pdf-approver-modal"
    class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="pdf-approver-modal-title"
>
    <div class="w-full max-w-md rounded-2xl bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border shadow-2xl overflow-hidden">
        <form id="pdf-approver-form" class="p-5 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 id="pdf-approver-modal-title" class="text-base font-bold text-[#111111] dark:text-[#F8EEE8]">
                        Cetak Laporan PDF
                    </h3>
                    <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">
                        Masukkan nama penanda tangan pada bagian <strong>Mengetahui / Memverifikasi</strong>.
                    </p>
                </div>
                <button
                    type="button"
                    data-pdf-modal-close
                    class="text-stone-400 hover:text-stone-700 dark:hover:text-[#F8EEE8] rounded-lg p-1 transition-colors"
                    aria-label="Tutup"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div>
                <label for="pdf-approver-name-input" class="block text-sm font-medium text-stone-700 dark:text-stone-300 mb-1.5">
                    Nama Yang Mengetahui
                </label>
                <input
                    id="pdf-approver-name-input"
                    type="text"
                    maxlength="100"
                    placeholder="Guru Pembimbing / Administrator"
                    class="w-full rounded-lg border border-ws-border dark:border-ws-dark-border bg-ws-muted/60 dark:bg-ws-dark-canvas px-3 py-2 text-sm text-[#111111] dark:text-[#F8EEE8] placeholder-stone-400 dark:placeholder-stone-500 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20 focus:outline-none"
                />
                <p class="mt-1.5 text-xs text-stone-500 dark:text-stone-400">
                    Opsional. Jika dikosongkan, akan menggunakan <em>Guru Pembimbing / Administrator</em>.
                </p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button
                    type="button"
                    data-pdf-modal-close
                    class="px-3.5 py-2 rounded-lg border border-ws-border dark:border-ws-dark-border bg-ws-muted dark:bg-ws-dark-muted text-sm font-medium text-stone-700 dark:text-stone-200 hover:bg-stone-200/70 dark:hover:bg-[#352c27] transition-colors"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="inline-flex items-center px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-medium shadow-sm transition-colors"
                >
                    Download PDF
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const STORAGE_KEY = 'siap46_pdf_approver_name';
        const modal = document.getElementById('pdf-approver-modal');
        const form = document.getElementById('pdf-approver-form');
        const input = document.getElementById('pdf-approver-name-input');
        let pendingPdfUrl = null;

        function buildExportUrl(link) {
            const url = new URL(link.href, window.location.origin);
            const formId = link.getAttribute('data-export-form');
            if (!formId) {
                return url;
            }
            const filterForm = document.getElementById(formId);
            if (!filterForm) {
                return url;
            }
            url.search = '';
            for (const [key, value] of new FormData(filterForm).entries()) {
                if (typeof value === 'string' && value.trim() !== '') {
                    url.searchParams.set(key, value.trim());
                }
            }
            return url;
        }

        function closeModal() {
            if (!modal) {
                return;
            }
            modal.classList.add('hidden');
            pendingPdfUrl = null;
        }

        function openModal(targetUrl) {
            if (!modal || !input) {
                window.location.href = targetUrl.toString();
                return;
            }
            pendingPdfUrl = targetUrl;
            try {
                input.value = localStorage.getItem(STORAGE_KEY) || '';
            } catch (_) {
                input.value = '';
            }
            modal.classList.remove('hidden');
            input.focus();
            input.select();
        }

        document.addEventListener('click', function (event) {
            const pdfLink = event.target.closest('a[data-pdf-export]');
            if (pdfLink) {
                event.preventDefault();
                openModal(buildExportUrl(pdfLink));
                return;
            }

            const exportLink = event.target.closest('a[data-export-form]');
            if (exportLink) {
                exportLink.href = buildExportUrl(exportLink).toString();
                return;
            }

            if (event.target.closest('[data-pdf-modal-close]') || event.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });

        if (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                if (!pendingPdfUrl) {
                    closeModal();
                    return;
                }

                const name = input ? input.value.trim() : '';
                try {
                    if (name !== '') {
                        localStorage.setItem(STORAGE_KEY, name);
                    } else {
                        localStorage.removeItem(STORAGE_KEY);
                    }
                } catch (_) {
                    // Ignore storage errors in restricted browsing modes.
                }

                const finalUrl = new URL(pendingPdfUrl.toString());
                if (name !== '') {
                    finalUrl.searchParams.set('approver_name', name);
                } else {
                    finalUrl.searchParams.delete('approver_name');
                }

                closeModal();
                window.location.href = finalUrl.toString();
            });
        }
    })();
</script>
@endonce
