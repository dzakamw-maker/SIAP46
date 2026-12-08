<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sistem Agen BNI Sekolah')</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=4">
    <link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}?v=4">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=4">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        (function () {
            const storageKey = 'siap46-theme';
            const root = document.documentElement;

            function getPreferredDark() {
                try {
                    const saved = localStorage.getItem(storageKey);
                    if (saved === 'dark') return true;
                    if (saved === 'light') return false;
                } catch (e) {}
                return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            }

            function applyTheme(isDark) {
                root.classList.toggle('dark', isDark);
                root.style.colorScheme = isDark ? 'dark' : 'light';
                document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
                    btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                    btn.setAttribute('title', isDark ? 'Ganti ke Mode Terang' : 'Ganti ke Mode Gelap');
                    btn.setAttribute('aria-label', isDark ? 'Ganti ke Mode Terang' : 'Ganti ke Mode Gelap');
                });
            }

            applyTheme(getPreferredDark());

            window.toggleTheme = function () {
                const nextIsDark = !root.classList.contains('dark');
                try {
                    localStorage.setItem(storageKey, nextIsDark ? 'dark' : 'light');
                } catch (e) {}
                applyTheme(nextIsDark);
            };

            document.addEventListener('DOMContentLoaded', function () {
                applyTheme(root.classList.contains('dark'));
            });

            if (window.matchMedia) {
                window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function (e) {
                    try {
                        if (localStorage.getItem(storageKey)) return;
                    } catch (err) {}
                    applyTheme(e.matches);
                });
            }
        })();

        (function () {
            const storageKey = 'siap46-sidebar';
            const root = document.documentElement;
            const desktopQuery = window.matchMedia ? window.matchMedia('(min-width: 768px)') : null;

            function isDesktop() {
                return desktopQuery ? desktopQuery.matches : window.innerWidth >= 768;
            }

            function getDesktopOpen() {
                try {
                    return localStorage.getItem(storageKey) !== 'closed';
                } catch (e) {
                    return true;
                }
            }

            function isSidebarOpen() {
                return isDesktop()
                    ? !root.classList.contains('sidebar-collapsed')
                    : root.classList.contains('sidebar-mobile-open');
            }

            function isCollapsedRail() {
                return isDesktop() && root.classList.contains('sidebar-collapsed');
            }

            let tooltipEl = null;
            let activeTooltipTarget = null;

            function getTooltipEl() {
                if (tooltipEl) return tooltipEl;
                if (!document.body) return null;

                tooltipEl = document.createElement('div');
                tooltipEl.id = 'sidebarFloatingTooltip';
                tooltipEl.setAttribute('role', 'tooltip');
                tooltipEl.setAttribute('aria-hidden', 'true');
                tooltipEl.className = 'fixed z-50 px-2.5 py-1.5 rounded-lg text-xs font-medium text-[#F8EEE8] bg-[#111111] dark:bg-ws-dark-muted shadow-lg border border-ws-dark-border whitespace-nowrap pointer-events-none opacity-0 invisible transition-opacity duration-100';
                document.body.appendChild(tooltipEl);
                return tooltipEl;
            }

            function hideSidebarTooltip() {
                activeTooltipTarget = null;
                if (!tooltipEl) return;

                tooltipEl.classList.add('opacity-0', 'invisible');
                tooltipEl.classList.remove('opacity-100');
                tooltipEl.setAttribute('aria-hidden', 'true');
            }

            function showSidebarTooltip(target) {
                if (!isCollapsedRail() || !target) return;
                const text = target.getAttribute('data-sidebar-tooltip');
                if (!text) return;
                const el = getTooltipEl();
                if (!el) return;

                activeTooltipTarget = target;
                el.textContent = text;
                const rect = target.getBoundingClientRect();
                const centerY = Math.min(window.innerHeight - 20, Math.max(20, rect.top + rect.height / 2));
                el.style.top = centerY + 'px';
                el.style.left = (rect.right + 10) + 'px';
                el.style.transform = 'translateY(-50%)';
                el.classList.remove('opacity-0', 'invisible');
                el.classList.add('opacity-100');
                el.setAttribute('aria-hidden', 'false');
            }

            function syncSidebarUI() {
                const desktop = isDesktop();
                const open = isSidebarOpen();
                const label = desktop
                    ? (open ? 'Ciutkan Sidebar (Mode Icon)' : 'Perlebar Sidebar')
                    : (open ? 'Tutup Sidebar' : 'Buka Sidebar');

                document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
                    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                    btn.setAttribute('title', label);
                    btn.setAttribute('aria-label', label);
                });

                document.querySelectorAll('[data-sidebar]').forEach(function (aside) {
                    const interactive = desktop || open;
                    aside.setAttribute('aria-hidden', interactive ? 'false' : 'true');
                    aside.inert = !interactive;
                });

                document.querySelectorAll('[data-sidebar-backdrop]').forEach(function (backdrop) {
                    backdrop.setAttribute('aria-hidden', !desktop && open ? 'false' : 'true');
                });

                if (!desktop || open) {
                    hideSidebarTooltip();
                }
            }

            if (!getDesktopOpen()) {
                root.classList.add('sidebar-collapsed');
            }

            window.toggleSidebar = function (forceState) {
                if (isDesktop()) {
                    const nextOpen = typeof forceState === 'boolean'
                        ? forceState
                        : root.classList.contains('sidebar-collapsed');

                    root.classList.toggle('sidebar-collapsed', !nextOpen);
                    try {
                        localStorage.setItem(storageKey, nextOpen ? 'open' : 'closed');
                    } catch (e) {}
                } else {
                    const nextOpen = typeof forceState === 'boolean'
                        ? forceState
                        : !root.classList.contains('sidebar-mobile-open');

                    root.classList.toggle('sidebar-mobile-open', nextOpen);
                }

                syncSidebarUI();
            };

            document.addEventListener('DOMContentLoaded', syncSidebarUI);

            document.addEventListener('mouseover', function (e) {
                const target = e.target instanceof Element ? e.target.closest('[data-sidebar-tooltip]') : null;
                if (!target) {
                    if (activeTooltipTarget) hideSidebarTooltip();
                    return;
                }
                if (target !== activeTooltipTarget) {
                    showSidebarTooltip(target);
                }
            });

            document.addEventListener('mouseout', function (e) {
                if (!activeTooltipTarget) return;
                const related = e.relatedTarget instanceof Element ? e.relatedTarget.closest('[data-sidebar-tooltip]') : null;
                if (related !== activeTooltipTarget) {
                    hideSidebarTooltip();
                }
            });

            document.addEventListener('focusin', function (e) {
                const target = e.target instanceof Element ? e.target.closest('[data-sidebar-tooltip]') : null;
                if (target) {
                    showSidebarTooltip(target);
                }
            });

            document.addEventListener('focusout', function (e) {
                if (!activeTooltipTarget) return;
                const next = e.relatedTarget instanceof Element ? e.relatedTarget.closest('[data-sidebar-tooltip]') : null;
                if (next !== activeTooltipTarget) {
                    hideSidebarTooltip();
                }
            });

            document.addEventListener('scroll', hideSidebarTooltip, { passive: true, capture: true });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !isDesktop() && root.classList.contains('sidebar-mobile-open')) {
                    window.toggleSidebar(false);
                    const toggleBtn = document.querySelector('[data-sidebar-toggle]');
                    if (toggleBtn) toggleBtn.focus();
                }
            });

            if (desktopQuery) {
                desktopQuery.addEventListener('change', function (e) {
                    if (e.matches) {
                        root.classList.remove('sidebar-mobile-open');
                    }
                    syncSidebarUI();
                });
            }
        })();

        (function () {
            const formatThousand = (value) => {
                const digits = String(value ?? '').replace(/\D+/g, '');
                if (!digits) return '';
                return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            };

            const parseThousand = (value) => {
                const digits = String(value ?? '').replace(/\D+/g, '');
                return digits ? Number(digits) : 0;
            };

            const sanitizeThousandInputs = (rootEl) => {
                if (!rootEl) return;
                rootEl.querySelectorAll('input[data-thousand-format]').forEach((input) => {
                    input.value = input.value.replace(/\D+/g, '');
                });
            };

            const applyThousandFormatting = (input) => {
                const raw = input.value;
                if (!raw) return;

                const selStart = input.selectionStart ?? raw.length;
                const digitsBeforeCursor = raw.slice(0, selStart).replace(/\D+/g, '').length;
                const formatted = formatThousand(raw);

                if (formatted === raw) return;
                input.value = formatted;

                if (document.activeElement === input && typeof input.setSelectionRange === 'function') {
                    let pos = 0;
                    let seenDigits = 0;
                    while (pos < formatted.length && seenDigits < digitsBeforeCursor) {
                        if (/\d/.test(formatted[pos])) seenDigits++;
                        pos++;
                    }
                    input.setSelectionRange(pos, pos);
                }
            };

            window.formatThousand = formatThousand;
            window.parseThousand = parseThousand;
            window.sanitizeThousandInputs = sanitizeThousandInputs;

            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('input[data-thousand-format]').forEach((input) => {
                    if (input.value) {
                        const trimmed = input.value.trim();
                        const normalized = /^\d+\.\d{1,2}$/.test(trimmed)
                            ? String(Math.round(Number(trimmed)))
                            : trimmed;
                        input.value = formatThousand(normalized);
                    }
                });
            });

            document.addEventListener('input', (event) => {
                const input = event.target;
                if (input instanceof HTMLInputElement && input.hasAttribute('data-thousand-format')) {
                    applyThousandFormatting(input);
                }
            });

            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (form instanceof HTMLFormElement) {
                    sanitizeThousandInputs(form);
                }
            });
        })();
    </script>
    @vite(['resources/css/app.css'])
    @stack('styles')
</head>
<body class="bg-ws-canvas dark:bg-ws-dark-canvas text-[#111111] dark:text-[#F8EEE8] font-sans antialiased selection:bg-[#FF5400] selection:text-white transition-colors duration-200">

    @yield('content')

    @stack('scripts')
</body>
</html>
