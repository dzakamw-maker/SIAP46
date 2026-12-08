@props([
    'types' => [],
    'selectId',
    'accent' => 'orange',
])

@php
    $popoverId = 'mutation-info-popover-' . $selectId;
    $isTeal = $accent === 'teal';
    $triggerActiveClasses = $isTeal
        ? 'text-teal-600 dark:text-teal-400 bg-teal-50 dark:bg-teal-950/50 ring-1 ring-teal-300 dark:ring-teal-700'
        : 'text-orange-600 dark:text-orange-400 bg-orange-50 dark:bg-orange-950/50 ring-1 ring-orange-300 dark:ring-orange-700';
    $triggerHoverClasses = $isTeal
        ? 'hover:text-teal-600 dark:hover:text-teal-400 hover:bg-teal-50 dark:hover:bg-teal-950/40'
        : 'hover:text-orange-600 dark:hover:text-orange-400 hover:bg-orange-50 dark:hover:bg-orange-950/40';
    $itemActiveClasses = $isTeal
        ? 'border-teal-300 dark:border-teal-700 bg-teal-50/70 dark:bg-teal-950/30'
        : 'border-orange-300 dark:border-orange-700 bg-orange-50/70 dark:bg-orange-950/30';
@endphp

<span class="relative inline-flex items-center" data-mutation-info data-select-id="{{ $selectId }}" data-trigger-active-class="{{ $triggerActiveClasses }}" data-item-active-class="{{ $itemActiveClasses }}">
    <button
        type="button"
        data-mutation-info-trigger
        aria-expanded="false"
        aria-controls="{{ $popoverId }}"
        title="Lihat detail perbedaan jenis mutasi"
        class="inline-flex items-center justify-center w-5 h-5 rounded-full text-stone-400 dark:text-stone-500 {{ $triggerHoverClasses }} transition-colors cursor-pointer focus:outline-none"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span class="sr-only">Detail jenis mutasi</span>
    </button>

    <div
        id="{{ $popoverId }}"
        data-mutation-info-popover
        role="region"
        aria-label="Detail pilihan jenis mutasi"
        class="hidden fixed z-[70] w-80 sm:w-96 max-w-[calc(100vw-1rem)] max-h-[70vh] overflow-y-auto rounded-xl bg-ws-card dark:bg-ws-dark-card border border-ws-border dark:border-ws-dark-border shadow-2xl p-3 space-y-2 text-left"
    >
        <div class="flex items-center justify-between gap-2 pb-1.5 border-b border-ws-border dark:border-ws-dark-border">
            <span class="text-[11px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">
                Panduan Jenis Mutasi
            </span>
            <span data-mutation-pin-badge class="hidden text-[10px] font-medium px-1.5 py-0.5 rounded bg-ws-muted dark:bg-ws-dark-muted text-stone-500 dark:text-stone-400">
                Terkunci
            </span>
        </div>

        <div class="space-y-1.5">
            @foreach($types as $typeKey => $meta)
                <div
                    data-mutation-item="{{ $typeKey }}"
                    class="rounded-lg border border-ws-border dark:border-ws-dark-border p-2 transition-colors"
                >
                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                        <span class="text-xs font-semibold text-[#111111] dark:text-[#F8EEE8]">
                            {{ $meta['label'] }}
                        </span>
                        <div class="flex items-center gap-1 shrink-0">
                            @if(($meta['bni_sign'] ?? 0) > 0)
                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300">+BNI</span>
                            @elseif(($meta['bni_sign'] ?? 0) < 0)
                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-red-100 dark:bg-red-950/60 text-red-700 dark:text-red-300">-BNI</span>
                            @endif

                            @if(($meta['cash_sign'] ?? 0) > 0)
                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300">+Kas</span>
                            @elseif(($meta['cash_sign'] ?? 0) < 0)
                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-red-100 dark:bg-red-950/60 text-red-700 dark:text-red-300">-Kas</span>
                            @endif
                        </div>
                    </div>
                    <p class="mt-1 text-[11px] leading-relaxed text-stone-600 dark:text-stone-400">
                        {{ $meta['description'] }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>
</span>

@once
    <script>
        (function () {
            function initMutationTypeInfo() {
                const containers = document.querySelectorAll('[data-mutation-info]');
                if (!containers.length) return;

                containers.forEach((container) => {
                    if (container.dataset.initialized === 'true') return;
                    container.dataset.initialized = 'true';

                    const trigger = container.querySelector('[data-mutation-info-trigger]');
                    const popover = container.querySelector('[data-mutation-info-popover]');
                    const pinBadge = container.querySelector('[data-mutation-pin-badge]');
                    const selectId = container.dataset.selectId;
                    const selectEl = selectId ? document.getElementById(selectId) : null;
                    const triggerActiveClasses = (container.dataset.triggerActiveClass || '').split(' ').filter(Boolean);
                    const itemActiveClasses = (container.dataset.itemActiveClass || '').split(' ').filter(Boolean);

                    let isPinned = false;

                    function syncActiveOption() {
                        if (!selectEl) return;
                        const currentVal = selectEl.value;
                        container.querySelectorAll('[data-mutation-item]').forEach((item) => {
                            const isMatch = item.dataset.mutationItem === currentVal;
                            itemActiveClasses.forEach((cls) => item.classList.toggle(cls, isMatch));
                            item.classList.toggle('border-ws-border', !isMatch);
                            item.classList.toggle('dark:border-ws-dark-border', !isMatch);
                        });
                    }

                    function positionPopover() {
                        const rect = trigger.getBoundingClientRect();
                        const popRect = popover.getBoundingClientRect();
                        const margin = 8;

                        let left = rect.left - 80;
                        left = Math.max(margin, Math.min(left, window.innerWidth - popRect.width - margin));

                        let top = rect.bottom + margin;
                        if (top + popRect.height > window.innerHeight - margin && rect.top - popRect.height - margin >= margin) {
                            top = rect.top - popRect.height - margin;
                        }

                        popover.style.left = `${left}px`;
                        popover.style.top = `${top}px`;
                    }

                    function setOpen(open) {
                        popover.classList.toggle('hidden', !open);
                        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
                        if (open) {
                            syncActiveOption();
                            positionPopover();
                        }
                    }

                    function setPinned(pinned) {
                        isPinned = pinned;
                        triggerActiveClasses.forEach((cls) => trigger.classList.toggle(cls, pinned));
                        if (pinBadge) {
                            pinBadge.classList.toggle('hidden', !pinned);
                        }
                        setOpen(pinned);
                    }

                    trigger.addEventListener('mouseenter', () => {
                        if (!isPinned) {
                            setOpen(true);
                        }
                    });

                    trigger.addEventListener('mouseleave', () => {
                        if (!isPinned) {
                            setOpen(false);
                        }
                    });

                    trigger.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        setPinned(!isPinned);
                    });

                    if (selectEl) {
                        selectEl.addEventListener('change', syncActiveOption);
                    }

                    syncActiveOption();

                    container._closeMutationInfo = () => {
                        if (isPinned) {
                            setPinned(false);
                        } else {
                            setOpen(false);
                        }
                    };
                });

                if (!window.__mutationInfoDocBound) {
                    window.__mutationInfoDocBound = true;
                    document.addEventListener('click', (e) => {
                        document.querySelectorAll('[data-mutation-info]').forEach((container) => {
                            if (!container.contains(e.target)) {
                                container._closeMutationInfo && container._closeMutationInfo();
                            }
                        });
                    });

                    document.addEventListener('keydown', (e) => {
                        if (e.key === 'Escape') {
                            document.querySelectorAll('[data-mutation-info]').forEach((container) => {
                                container._closeMutationInfo && container._closeMutationInfo();
                            });
                        }
                    });
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initMutationTypeInfo);
            } else {
                initMutationTypeInfo();
            }

            window.initMutationFormGuard = function (config) {
                const {
                    formId,
                    dateInputId = null,
                    todayDate = null,
                    typeSelectId,
                    amountInputId,
                    notesInputId = null,
                    notesBadgeId = null,
                    submitBtnId,
                    hintId,
                    impactBadgesId = null,
                    liveBniBalance = null,
                    liveCashBalance = null,
                } = config;

                const form = formId ? document.getElementById(formId) : null;
                const dateInput = dateInputId ? document.getElementById(dateInputId) : null;
                const typeSelect = document.getElementById(typeSelectId);
                const amountInput = document.getElementById(amountInputId);
                const notesInput = notesInputId ? document.getElementById(notesInputId) : null;
                const notesBadgeEl = notesBadgeId ? document.getElementById(notesBadgeId) : null;
                const submitBtn = document.getElementById(submitBtnId);
                const hintEl = document.getElementById(hintId);
                const impactBadgesEl = impactBadgesId ? document.getElementById(impactBadgesId) : null;

                if (!typeSelect || !amountInput || !submitBtn) return;

                const parseNum = (val) => {
                    if (typeof window.parseThousand === 'function') {
                        return window.parseThousand(val);
                    }
                    return Number(String(val || '').replace(/[^\d]/g, '')) || 0;
                };

                const formatRp = (val) => 'Rp ' + Math.round(Number(val || 0)).toLocaleString('id-ID');

                let isSubmitting = false;

                function getErrorMessage() {
                    if (dateInput && !dateInput.value) {
                        return 'Pilih tanggal mutasi terlebih dahulu.';
                    }

                    const selectedOption = typeSelect.selectedIndex >= 0
                        ? typeSelect.options[typeSelect.selectedIndex]
                        : null;

                    if (!typeSelect.value || !selectedOption) {
                        return 'Pilih jenis mutasi terlebih dahulu.';
                    }

                    const amount = parseNum(amountInput.value);
                    if (amount < 1000) {
                        return 'Masukkan nominal mutasi minimal Rp 1.000.';
                    }

                    const shouldCheckLiveBalance = !dateInput || !todayDate || dateInput.value === todayDate;
                    if (shouldCheckLiveBalance) {
                        const bniSign = Number(selectedOption.dataset.bniSign || 0);
                        const cashSign = Number(selectedOption.dataset.cashSign || 0);

                        if (bniSign < 0 && liveBniBalance !== null && amount > Number(liveBniBalance)) {
                            return `Saldo BNI tidak mencukupi (sisa ${formatRp(liveBniBalance)}).`;
                        }

                        if (cashSign < 0 && liveCashBalance !== null && amount > Number(liveCashBalance)) {
                            return `Kas tunai laci tidak mencukupi (sisa ${formatRp(liveCashBalance)}).`;
                        }
                    }

                    const requiresNotes = selectedOption.dataset.requiresNotes === '1';
                    if (requiresNotes && notesInput && notesInput.value.trim() === '') {
                        return 'Catatan wajib diisi untuk jenis mutasi ini.';
                    }

                    return null;
                }

                function syncNotesRequirement() {
                    const selectedOption = typeSelect.selectedIndex >= 0
                        ? typeSelect.options[typeSelect.selectedIndex]
                        : null;
                    const requiresNotes = Boolean(selectedOption && selectedOption.dataset.requiresNotes === '1');

                    if (notesInput) {
                        notesInput.required = requiresNotes;
                    }

                    if (notesBadgeEl) {
                        if (requiresNotes) {
                            notesBadgeEl.textContent = '*';
                            notesBadgeEl.className = 'text-red-500 font-semibold';
                        } else {
                            notesBadgeEl.textContent = '(Opsional)';
                            notesBadgeEl.className = 'text-xs font-normal text-stone-500 dark:text-stone-400';
                        }
                    }
                }

                function renderImpactBadges() {
                    if (!impactBadgesEl) return;
                    const selectedOption = typeSelect.selectedIndex >= 0
                        ? typeSelect.options[typeSelect.selectedIndex]
                        : null;
                    if (!selectedOption) {
                        impactBadgesEl.innerHTML = '';
                        return;
                    }

                    const bniSign = Number(selectedOption.dataset.bniSign || 0);
                    const cashSign = Number(selectedOption.dataset.cashSign || 0);
                    const badges = [];

                    if (bniSign > 0) {
                        badges.push('<span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300">+BNI</span>');
                    } else if (bniSign < 0) {
                        badges.push('<span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-red-100 dark:bg-red-950/60 text-red-700 dark:text-red-300">-BNI</span>');
                    }

                    if (cashSign > 0) {
                        badges.push('<span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300">+Kas</span>');
                    } else if (cashSign < 0) {
                        badges.push('<span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-red-100 dark:bg-red-950/60 text-red-700 dark:text-red-300">-Kas</span>');
                    }

                    impactBadgesEl.innerHTML = badges.join('');
                }

                function updateState() {
                    renderImpactBadges();
                    syncNotesRequirement();
                    if (isSubmitting) return;
                    const error = getErrorMessage();
                    submitBtn.disabled = Boolean(error);
                    if (hintEl) {
                        hintEl.textContent = error ?? '';
                    }
                }

                [dateInput, typeSelect, amountInput, notesInput].filter(Boolean).forEach((el) => {
                    el.addEventListener('input', updateState);
                    el.addEventListener('change', updateState);
                });

                if (form) {
                    form.addEventListener('submit', (e) => {
                        if (isSubmitting || getErrorMessage()) {
                            e.preventDefault();
                            updateState();
                            return;
                        }
                        isSubmitting = true;
                        submitBtn.disabled = true;
                    });
                }

                updateState();
            };
        })();
    </script>
@endonce
