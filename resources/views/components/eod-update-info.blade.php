@props([
    'summary' => null,
    'align' => 'right',
])

@if($summary)
    @php
        $changes = $summary['changes'] ?? [];
        $deltas = $summary['deltas'] ?? [];
        $formatSignedRp = static function (float $val): string {
            if (abs($val) < 0.01) {
                return 'Rp 0';
            }

            return ($val > 0 ? '+' : '-').'Rp '.number_format(abs($val), 0, ',', '.');
        };
        $formatSignedQty = static function (int $val): string {
            if ($val === 0) {
                return '0 pcs';
            }

            return ($val > 0 ? '+' : '-').abs($val).' pcs';
        };
    @endphp

    <span class="relative inline-flex items-center" data-eod-popover-root data-align="{{ $align }}" data-pinned="false">
        <button
            type="button"
            data-eod-popover-trigger
            aria-label="Lihat detail perubahan yang belum ter-update EOD"
            aria-expanded="false"
            class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-amber-200/80 hover:bg-amber-300 dark:bg-amber-500/30 dark:hover:bg-amber-500/45 text-amber-900 dark:text-amber-200 transition-colors cursor-pointer focus:outline-none focus:ring-2 focus:ring-amber-400"
        >
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </button>

        <div
            data-eod-popover-panel
            role="dialog"
            aria-label="Detail perubahan belum ter-update EOD"
            class="hidden fixed z-50 w-[28rem] sm:w-[34rem] max-w-[calc(100vw-1.5rem)] rounded-2xl bg-ws-card dark:bg-ws-dark-card border border-amber-300/70 dark:border-amber-500/30 shadow-2xl p-4 sm:p-5 text-left text-[13px] text-stone-700 dark:text-stone-200"
        >
            <div class="flex items-center justify-between gap-3 pb-3 mb-3.5 border-b border-ws-border dark:border-ws-dark-border">
                <span class="text-sm font-semibold text-amber-900 dark:text-amber-300">Perubahan Belum Ter-update EOD</span>
                <span class="text-xs px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300 font-medium whitespace-nowrap">
                    {{ count($changes) > 0 ? count($changes).' aktivitas' : 'Perlu cek ulang' }}
                </span>
            </div>

            <!-- Ringkasan Selisih Posisi Sistem -->
            <div class="mb-4">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-400 dark:text-stone-500 mb-2">
                    Perubahan Posisi Sistem (Sejak EOD Terakhir)
                </div>
                <div class="space-y-2 bg-ws-muted/70 dark:bg-ws-dark-muted rounded-xl p-3 border border-ws-border dark:border-ws-dark-border">
                    @foreach(['bni', 'cash', 'stamp'] as $key)
                        @php
                            $item = $deltas[$key] ?? null;
                            if (! $item) {
                                continue;
                            }
                            $delta = $item['delta'];
                            $isStamp = $key === 'stamp';
                            $hasChange = $isStamp ? $delta !== 0 : abs((float) $delta) >= 0.01;
                            $deltaText = $isStamp ? $formatSignedQty((int) $delta) : $formatSignedRp((float) $delta);
                            $prevText = $isStamp ? number_format((int) $item['previous'], 0, ',', '.').' pcs' : 'Rp '.number_format((float) $item['previous'], 0, ',', '.');
                            $currText = $isStamp ? number_format((int) $item['current'], 0, ',', '.').' pcs' : 'Rp '.number_format((float) $item['current'], 0, ',', '.');
                        @endphp
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-3">
                            <span class="font-medium text-stone-600 dark:text-stone-300 whitespace-nowrap">{{ $item['label'] }}</span>
                            <div class="flex flex-wrap items-center sm:justify-end gap-1.5 font-mono text-xs sm:text-[13px]">
                                @if($hasChange)
                                    <span class="text-stone-400 dark:text-stone-500 whitespace-nowrap">{{ $prevText }}</span>
                                    <span class="text-stone-400 dark:text-stone-500">&rarr;</span>
                                    <span class="font-semibold text-[#111111] dark:text-[#F8EEE8] whitespace-nowrap">{{ $currText }}</span>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-xs font-semibold whitespace-nowrap {{ $delta > 0 ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-red-50 dark:bg-red-500/15 text-red-700 dark:text-red-300' }}">
                                        {{ $deltaText }}
                                    </span>
                                @else
                                    <span class="text-stone-400 dark:text-stone-500 whitespace-nowrap">Tidak berubah</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Daftar Aktivitas -->
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-400 dark:text-stone-500 mb-2">
                    Rincian Aktivitas Baru
                </div>
                @if(count($changes) > 0)
                    <ul class="space-y-2 max-h-56 overflow-y-auto pr-1">
                        @foreach($changes as $change)
                            <li class="p-2.5 rounded-xl bg-amber-50/70 dark:bg-amber-500/10 border border-amber-100 dark:border-amber-500/20">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-[#111111] dark:text-[#F8EEE8]">{{ $change['title'] ?? 'Perubahan Data' }}</span>
                                    @if(! empty($change['time']))
                                        <span class="text-xs font-mono text-stone-400 dark:text-stone-400 shrink-0">{{ $change['time'] }}</span>
                                    @endif
                                </div>
                                @if(! empty($change['detail']))
                                    <div class="text-xs text-stone-600 dark:text-stone-300 mt-0.5">{{ $change['detail'] }}</div>
                                @endif
                                @if(! empty($change['actor']))
                                    <div class="text-[11px] text-stone-400 dark:text-stone-500 mt-0.5">Oleh: {{ $change['actor'] }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-xs text-stone-500 dark:text-stone-400 italic leading-relaxed">
                        Terdapat perubahan data setelah EOD terakhir dikirim. Silakan periksa kembali fisik uang/saldo dan perbarui laporan EOD.
                    </p>
                @endif
            </div>
        </div>
    </span>

    @once
        <script>
            (() => {
                if (window.__eodPopoverInitialized) return;
                window.__eodPopoverInitialized = true;

                const positionPanel = (root, trigger, panel) => {
                    const rect = trigger.getBoundingClientRect();
                    const panelWidth = panel.offsetWidth || 544;
                    const panelHeight = panel.offsetHeight || 220;
                    const align = root.dataset.align || 'right';
                    const margin = 12;

                    let left = align === 'left' ? rect.left : rect.right - panelWidth;
                    left = Math.max(margin, Math.min(left, window.innerWidth - panelWidth - margin));

                    let top = rect.bottom + 8;
                    if (top + panelHeight > window.innerHeight - margin && rect.top - panelHeight - 8 > margin) {
                        top = rect.top - panelHeight - 8;
                    }

                    panel.style.left = `${left}px`;
                    panel.style.top = `${top}px`;
                };

                const openPanel = (root) => {
                    const trigger = root.querySelector('[data-eod-popover-trigger]');
                    const panel = root.querySelector('[data-eod-popover-panel]');
                    if (!trigger || !panel) return;
                    panel.classList.remove('hidden');
                    trigger.setAttribute('aria-expanded', 'true');
                    positionPanel(root, trigger, panel);
                };

                const closePanel = (root, force = false) => {
                    if (!force && root.dataset.pinned === 'true') return;
                    const trigger = root.querySelector('[data-eod-popover-trigger]');
                    const panel = root.querySelector('[data-eod-popover-panel]');
                    if (!trigger || !panel) return;
                    panel.classList.add('hidden');
                    trigger.setAttribute('aria-expanded', 'false');
                    if (force) {
                        root.dataset.pinned = 'false';
                    }
                };

                const closeAll = (exceptRoot = null) => {
                    document.querySelectorAll('[data-eod-popover-root]').forEach((root) => {
                        if (root !== exceptRoot) {
                            closePanel(root, true);
                        }
                    });
                };

                document.addEventListener('mouseover', (event) => {
                    const root = event.target.closest('[data-eod-popover-root]');
                    if (root) {
                        openPanel(root);
                    }
                });

                document.addEventListener('mouseout', (event) => {
                    const root = event.target.closest('[data-eod-popover-root]');
                    if (root && !root.contains(event.relatedTarget)) {
                        closePanel(root, false);
                    }
                });

                document.addEventListener('focusin', (event) => {
                    const root = event.target.closest('[data-eod-popover-root]');
                    if (root) {
                        openPanel(root);
                    }
                });

                document.addEventListener('focusout', (event) => {
                    const root = event.target.closest('[data-eod-popover-root]');
                    if (root && !root.contains(event.relatedTarget)) {
                        closePanel(root, false);
                    }
                });

                document.addEventListener('click', (event) => {
                    const trigger = event.target.closest('[data-eod-popover-trigger]');
                    if (trigger) {
                        event.preventDefault();
                        event.stopPropagation();
                        const root = trigger.closest('[data-eod-popover-root]');
                        const isPinned = root.dataset.pinned === 'true';
                        closeAll(root);
                        if (isPinned) {
                            closePanel(root, true);
                        } else {
                            root.dataset.pinned = 'true';
                            openPanel(root);
                        }
                        return;
                    }

                    if (!event.target.closest('[data-eod-popover-panel]')) {
                        closeAll();
                    }
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        closeAll();
                    }
                });

                window.addEventListener('scroll', () => closeAll(), { passive: true });
                window.addEventListener('resize', () => closeAll());
            })();
        </script>
    @endonce
@endif
