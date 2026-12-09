@props([
    'mode' => 'responsive',
    'variant' => 'dark',
    'accent' => 'indigo',
    'storageKey' => 'sissma1le_display_zoom_mode',
    'showFullscreen' => true,
    'controls' => true,
])

@php
    $labelAccentClass = match ($accent) {
        'teal' => $variant === 'dark' ? 'text-teal-300' : 'text-teal-600 dark:text-teal-400',
        'emerald' => $variant === 'dark' ? 'text-emerald-300' : 'text-emerald-600 dark:text-emerald-400',
        'rose' => $variant === 'dark' ? 'text-rose-300' : 'text-rose-600 dark:text-rose-400',
        default => $variant === 'dark' ? 'text-indigo-300' : 'text-indigo-600 dark:text-indigo-400',
    };

    $btnClass = $variant === 'dark'
        ? 'inline-flex items-center gap-1 px-2 sm:px-2.5 py-1.5 rounded-xl border border-slate-700/80 bg-slate-800/90 hover:border-teal-400/70 text-slate-200 hover:text-white transition text-[11px] font-bold cursor-pointer active:scale-95 shrink-0 whitespace-nowrap shadow-xs'
        : 'inline-flex items-center gap-1 px-2 sm:px-2.5 py-1.5 rounded-xl border border-slate-200/80 dark:border-slate-700/80 bg-slate-100/80 dark:bg-slate-800/80 hover:border-indigo-400 text-slate-700 dark:text-slate-200 transition text-[11px] font-bold cursor-pointer active:scale-95 shrink-0 whitespace-nowrap shadow-xs';

    $fsBtnClass = $variant === 'dark'
        ? 'inline-flex items-center justify-center p-1.5 sm:p-2 rounded-xl border border-slate-700/80 bg-slate-800/90 hover:border-teal-400/70 text-slate-300 hover:text-white transition cursor-pointer shrink-0 shadow-xs'
        : 'inline-flex items-center justify-center p-1.5 sm:p-2 rounded-xl border border-slate-200/70 dark:border-slate-700/80 bg-slate-100/80 dark:bg-slate-800/80 hover:border-indigo-400 text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-400 transition cursor-pointer shrink-0 shadow-xs';
@endphp

@if($controls)
    <div class="inline-flex items-center gap-1 sm:gap-1.5 shrink-0" data-auto-scale-controls>
        <button type="button"
                data-auto-scale-toggle
                onclick="window.__sisAutoScaler && window.__sisAutoScaler.cycle()"
                aria-label="Skala Tampilan Otomatis"
                title="Skala Tampilan Otomatis Menyesuaikan Perangkat (Klik: Auto / 85% / 95% / 100% / 115% / 130% / 145%)"
                class="{{ $btnClass }}">
            <span class="text-xs leading-none">📐</span>
            <span data-auto-scale-label class="font-mono text-[10px] sm:text-[11px] font-extrabold {{ $labelAccentClass }} whitespace-nowrap">Auto</span>
        </button>

        @if($showFullscreen)
            <button type="button"
                    data-auto-scale-fs-toggle
                    onclick="window.__sisAutoScaler && window.__sisAutoScaler.toggleFullscreen()"
                    aria-label="Layar Penuh"
                    title="Layar Penuh / Mode Kios &amp; Proyektor (F11)"
                    class="{{ $fsBtnClass }}">
                <svg data-auto-scale-fs-expand class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                </svg>
                <svg data-auto-scale-fs-compress class="hidden w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 14h6m0 0v6m0-6l-7 7m17-7h-6m0 0v6m0-6l7 7M10 4v6m0 0H4m6 0L3 3m14 7h6m-6 0V4m0 6l7-7"/>
                </svg>
            </button>
        @endif
    </div>
@endif

@once
    <script>
        (function () {
            const MODE = @json($mode);
            const STORAGE_KEY = @json($storageKey);
            const MODES = ['auto', '85', '95', '100', '115', '130', '145'];

            let zoomMode = 'auto';
            try {
                if (typeof localStorage !== 'undefined') {
                    zoomMode = localStorage.getItem(STORAGE_KEY) || 'auto';
                }
            } catch (e) {}

            function computeAutoScale(vw, vh, isFs) {
                if (MODE === 'kiosk') {
                    if (vw < 380) {
                        return 0.85;
                    }
                    if (vw < 640) {
                        return 0.92;
                    }
                    if (vw < 1024) {
                        return (vh <= 560 && vw > vh) ? 0.84 : (vw < 820 ? 0.90 : 0.95);
                    }
                    if (vw < 1440 || (vh < 740 && !isFs)) {
                        return Math.max(0.84, Math.min(0.98, Math.min(vw / 1380, vh / 760)));
                    }
                    if (vw < 1740 && !isFs) {
                        return Math.max(0.95, Math.min(1.04, vh / 860));
                    }
                    const sw = vw / 1480;
                    const sh = vh / 820;
                    return Math.max(1.02, Math.min(Math.min(sw, sh) * (isFs ? 1.05 : 1.0), 1.48));
                }

                if (vw < 380) {
                    return 0.875;
                }
                if (vw < 640) {
                    return 0.94;
                }
                if (vw < 1024) {
                    return (vh <= 540 && vw > vh) ? 0.85 : (vw < 820 ? 0.92 : 0.96);
                }
                if (vw < 1440) {
                    return Math.max(0.88, Math.min(0.98, vw / 1420));
                }
                if (vw < 1740 && !isFs) {
                    return 1.0;
                }
                const scaleW = vw / 1600;
                const scaleH = vh / 860;
                return Math.max(1.04, Math.min(Math.min(scaleW, scaleH) * (isFs ? 1.06 : 1.0), 1.48));
            }

            let currentScale = 1.0;
            let rafId = null;

            function applyImmediate() {
                const vw = window.innerWidth || document.documentElement.clientWidth || 1280;
                const vh = window.innerHeight || document.documentElement.clientHeight || 800;
                const isFs = !!document.fullscreenElement;

                let scale = 1.0;
                if (zoomMode === 'auto') {
                    scale = computeAutoScale(vw, vh, isFs);
                } else {
                    const parsed = parseFloat(zoomMode);
                    scale = Number.isFinite(parsed) && parsed >= 60 ? parsed / 100 : 1.0;
                }

                scale = Math.max(0.80, Math.min(Math.round(scale * 100) / 100, 1.50));
                currentScale = scale;
                document.documentElement.style.fontSize = (16 * scale).toFixed(2) + 'px';

                const pct = Math.round(scale * 100);
                document.querySelectorAll('[data-auto-scale-label]').forEach(function (el) {
                    el.textContent = zoomMode === 'auto'
                        ? (vw >= 1280 ? 'Auto (' + pct + '%)' : 'Auto')
                        : pct + '%';
                });

                document.querySelectorAll('[data-auto-scale-toggle]').forEach(function (btn) {
                    btn.title = zoomMode === 'auto'
                        ? 'Skala Otomatis Aktif: ' + pct + '% (Klik untuk ubah: Auto / 85% / 95% / 100% / 115% / 130% / 145%)'
                        : 'Skala Manual: ' + pct + '% (Klik untuk kembali ke Auto atau pilih ukuran lain)';
                });
            }

            function scheduleApply() {
                if (rafId) {
                    cancelAnimationFrame(rafId);
                }
                rafId = requestAnimationFrame(function () {
                    rafId = null;
                    applyImmediate();
                });
            }

            function syncFullscreenIcons() {
                const isFs = !!document.fullscreenElement;
                document.querySelectorAll('[data-auto-scale-fs-expand]').forEach(function (el) {
                    el.classList.toggle('hidden', isFs);
                });
                document.querySelectorAll('[data-auto-scale-fs-compress]').forEach(function (el) {
                    el.classList.toggle('hidden', !isFs);
                });
            }

            window.__sisAutoScaler = {
                apply: applyImmediate,
                cycle: function () {
                    const idx = MODES.indexOf(zoomMode);
                    zoomMode = MODES[(idx + 1) % MODES.length];
                    try {
                        if (typeof localStorage !== 'undefined') {
                            localStorage.setItem(STORAGE_KEY, zoomMode);
                        }
                    } catch (e) {}
                    applyImmediate();
                },
                toggleFullscreen: function () {
                    if (!document.fullscreenElement) {
                        document.documentElement.requestFullscreen?.().catch(function () {});
                    } else {
                        document.exitFullscreen?.().catch(function () {});
                    }
                },
                getMode: function () { return zoomMode; },
                getScale: function () { return currentScale; },
            };

            // Backwards-compatible aliases if scripts call toggleFullScreen / toggleKioskFullscreen
            if (typeof window.toggleFullScreen !== 'function') {
                window.toggleFullScreen = window.__sisAutoScaler.toggleFullscreen;
            }
            if (typeof window.toggleKioskFullscreen !== 'function') {
                window.toggleKioskFullscreen = window.__sisAutoScaler.toggleFullscreen;
            }

            applyImmediate();
            window.addEventListener('resize', scheduleApply, { passive: true });
            window.addEventListener('orientationchange', function () {
                setTimeout(applyImmediate, 140);
            }, { passive: true });
            document.addEventListener('fullscreenchange', function () {
                syncFullscreenIcons();
                setTimeout(applyImmediate, 100);
            });
            document.addEventListener('DOMContentLoaded', applyImmediate);
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(applyImmediate).catch(function () {});
            }
        })();
    </script>
@endonce
